<?php
/**
 * Forms — reviewing held submissions: release, spam, not spam
 *
 * Since 8.15.0 a flagged (or no-JS) submission is stored "held" and not
 * emailed. This file lets the site owner deal with it from Submissions:
 *
 *   RELEASE      held → read. _roci_verdict becomes pass (the reasons stay, for
 *                the record), _roci_released = array( time, user ), and the
 *                notification is sent NOW through the same builder,
 *                roci_send_form_notification(), without "[Flagged]" /
 *                "[Unverified]". No auto-reply (a late one reads oddly):
 *                roci_forms_release_autoreply( false, $post_id, $form_id ).
 *                An Akismet-flagged one is reported to Akismet as ham.
 *   MARK AS SPAM held → spam. _roci_spam = array( time, user ); out of the menu
 *                count; reported to Akismet as spam when Akismet is active.
 *   NOT SPAM     spam → held (the reasons unchanged); _roci_spam removed.
 *
 * Each is a row action, a bulk action and a button on the submission's own
 * screen. Every path checks a nonce (row / button: roci_submission_{action}_{id};
 * bulk: core's bulk-posts) and edit_post on the submission (manage_options).
 * An Akismet error never stops an action.
 *
 * LIST SCREEN: views All (everything but spam) | Flagged (held) | Passed (new
 * and read) | Spam, with counts; the menu item shows a bubble with the held
 * count (hidden at 0); the "Blocked since…" line gains "Reset counters"
 * (roci_forms_reset_blocked(): the totals to zero, the date to now).
 *
 * SPAM RETENTION: spam rows are deleted after roci_forms_spam_retention_days
 * (30) by the daily roci_forms_cleanup (forms-privacy.php); other rows keep the
 * site's retention.
 *
 * 1.1.0 (8.33.0) — roci_submission_form() keeps `display` values and a joined first
 * and last name for a form that is no longer declared.
 *
 * 1.2.0 (8.38.0) — one cached, grouped count for the menu bubble, the views and the
 * dashboard widget (roci_submission_counts()); the Unread view; a released submission
 * is mailed with the answers as they read when it was sent.
 *
 * 1.3.0 (8.38.2) — the menu bubble counts unread submissions, on Forms and on Forms →
 * Submissions; it was the held ones.
 *
 * 1.4.0 (8.39.0) — a released submission is mailed without the fields that were not
 * shown: they have a rule (show_if) and no stored row.
 *
 * 1.5.0 (8.41.0) — a submission is mailed from its STORED answers (roci_submission_form()):
 * a field deleted since is in the email, one added since is not, labels read as they did.
 * A form that is switched off keeps its own recipients; one that was deleted has none, and
 * the site's default address is no longer used for it. The views keep the Form filter; the
 * Not handled view.
 *
 * 1.6.0 (8.42.0) — the views keep the search and the dates too, with numbers to match.
 *
 * File:    inc/forms/forms-review.php
 * Version: 1.6.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_submission_review_actions()
 *
 * The three review actions: slug => array( from status, label, done message ).
 *
 * @return array<string, array{from: string, label: string}>
 */
function roci_submission_review_actions() {
    return array(
        'release' => array( 'from' => 'held', 'label' => __( 'Release', 'rocinante' ) ),
        'spam'    => array( 'from' => 'held', 'label' => __( 'Mark as spam', 'rocinante' ) ),
        'unspam'  => array( 'from' => 'spam', 'label' => __( 'Not spam', 'rocinante' ) ),
    );
}

/**
 * roci_submission_review_url()
 *
 * The nonced admin-post.php URL for one action on one submission.
 *
 * @param  string $action release | spam | unspam
 * @param  int    $post_id
 * @return string
 */
function roci_submission_review_url( $action, $post_id ) {
    return wp_nonce_url(
        admin_url( 'admin-post.php?action=roci_submission_review&do=' . rawurlencode( $action ) . '&post=' . (int) $post_id ),
        'roci_submission_' . $action . '_' . (int) $post_id
    );
}

/**
 * roci_submission_values()
 *
 * A stored submission's values, field id => value.
 *
 * @param  int $post_id
 * @return array<string, string>
 */
function roci_submission_values( $post_id ) {
    $values = array();

    foreach ( (array) get_post_meta( $post_id, '_roci_form_values', true ) as $id => $row ) {
        $values[ $id ] = is_array( $row ) && isset( $row['value'] ) ? (string) $row['value'] : '';
    }

    return $values;
}

/**
 * roci_submission_form()
 *
 * The form a submission came from, with the fields AS THEY WERE SENT (1.5.0): the stored rows
 * in their order, their labels and their texts. Recipients, subject and auto-reply are
 * today's, also for a form that is switched off or in the trash. A field of today's form
 * without a stored row (added since, or not shown to the visitor) is marked skipped: no email
 * prints it.
 *
 * A form that no longer exists gives a stand-in with 'gone' => true: no recipient, no
 * auto-reply, the id as its name.
 *
 * @param  int $post_id
 * @return array
 */
function roci_submission_form( $post_id ) {
    $form_id = (string) get_post_meta( $post_id, '_roci_form_id', true );
    $known   = roci_submission_known_form( $form_id );
    $today   = $known ? $known['fields'] : array();
    $rows    = array_filter( (array) get_post_meta( $post_id, '_roci_form_values', true ), 'is_array' );
    $fields  = array();

    foreach ( $rows as $id => $row ) {
        $value = isset( $row['value'] ) ? (string) $row['value'] : '';
        $field = isset( $today[ $id ] ) ? $today[ $id ] : array( 'id' => (string) $id, 'type' => 'text', 'options' => array() );

        if ( false !== strpos( $value, "\n" ) ) {
            $field['type'] = 'textarea';
        } elseif ( ! isset( $today[ $id ] ) && isset( $row['display'] ) ) {
            $field['type'] = 'radio'; // 8.33.0: a choice or a date, whichever it was.
        } elseif ( '' !== $value && ! isset( $row['display'] ) && in_array( $field['type'], array( 'select', 'radio', 'checkbox', 'date' ), true ) && ! isset( $field['options'][ $value ] ) ) {
            $field['type'] = 'text'; // It was typed: the field became a choice later.
        }

        $fields[ $id ] = array(
            'label'   => isset( $row['label'] ) ? (string) $row['label'] : (string) $id,
            'role'    => '',
            'show_if' => array(),
            'shown'   => roci_submission_answer( $row, isset( $today[ $id ] ) ? $today[ $id ] : null ),
        ) + $field;
    }

    $roles = roci_submission_roles( $post_id, $known ? $known['roles'] : array() );
    foreach ( $roles as $role => $id ) {
        $fields[ $id ]['role'] = $role;
        if ( 'email' === $role ) {
            $fields[ $id ]['type'] = 'email';
        }
    }

    foreach ( array_diff_key( $today, $fields ) as $id => $field ) {
        $fields[ $id ] = array( 'skipped' => true, 'role' => '' ) + $field;
    }

    if ( $known ) {
        return array( 'fields' => $fields, 'roles' => $roles ) + $known;
    }

    return array(
        'id'                 => $form_id,
        'gone'               => true,
        'label'              => '' !== $form_id ? $form_id : __( 'Form', 'rocinante' ),
        'fields'             => $fields,
        'roles'              => $roles,
        'recipient'          => '',
        'subject'            => '',
        'success_message'    => '',
        'reply_window'       => '',
        'autoreply_enabled'  => false,
        'autoreply_subject'  => '',
        'autoreply_body'     => '',
        'autoreply_variants' => array(),
    );
}

/**
 * roci_submission_roles()
 *
 * (internal, 1.5.0) Which stored answer is the visitor's name, email and site. Their values
 * are stored on their own keys, so the answer that equals one has the role: the field that
 * has it today when it fits, else the first that does. A first and a last name are stored
 * joined.
 *
 * @param  int   $post_id
 * @param  array $today The form's present roles: role => field id.
 * @return array<string, string> role => field id, only of stored answers.
 */
function roci_submission_roles( $post_id, $today ) {
    $values = roci_submission_values( $post_id );
    $ids    = array_keys( $values );
    $roles  = array();
    $name   = (string) get_post_meta( $post_id, '_roci_form_name', true );

    if ( '' !== $name && ! isset( $today['name'] ) && isset( $today['first_name'], $values[ $today['first_name'] ] ) ) {
        $last = isset( $today['last_name'], $values[ $today['last_name'] ] ) ? $today['last_name'] : '';
        if ( $name === trim( $values[ $today['first_name'] ] . ' ' . ( '' !== $last ? $values[ $last ] : '' ) ) ) {
            $roles = array( 'first_name' => $today['first_name'] ) + ( '' !== $last ? array( 'last_name' => $last ) : array() );
        }
    }

    foreach ( array( 'name' => '_roci_form_name', 'email' => '_roci_form_email', 'site' => '_roci_form_site' ) as $role => $key ) {
        $stored = (string) get_post_meta( $post_id, $key, true );
        if ( '' === $stored || ( 'name' === $role && $roles ) ) {
            continue;
        }
        foreach ( isset( $today[ $role ] ) ? array_merge( array( $today[ $role ] ), $ids ) : $ids as $id ) {
            if ( isset( $values[ $id ] ) && $values[ $id ] === $stored && ! in_array( $id, $roles, true ) ) {
                $roles[ $role ] = $id;
                break;
            }
        }
    }

    if ( '' !== $name && ! isset( $roles['name'] ) && ! isset( $roles['first_name'] ) ) {
        foreach ( $ids as $i => $id ) {
            if ( isset( $ids[ $i + 1 ] ) && $values[ $id ] . ' ' . $values[ $ids[ $i + 1 ] ] === $name ) {
                $roles['first_name'] = $id;
                $roles['last_name']  = $ids[ $i + 1 ];
                break;
            }
        }
    }

    return $roles;
}

/**
 * roci_submission_reasons()
 *
 * The reasons a submission was held, as slugs: _roci_verdict_reasons
 * (8.15.0), else a pre-8.15.0 no-JS hold's _roci_hold_reason.
 *
 * @param  int $post_id
 * @return string[]
 */
function roci_submission_reasons( $post_id ) {
    $reasons = get_post_meta( $post_id, '_roci_verdict_reasons', true );

    if ( is_array( $reasons ) ) {
        return array_values( array_map( 'strval', $reasons ) );
    }

    return 'no_js' === get_post_meta( $post_id, '_roci_hold_reason', true ) ? array( 'no_js' ) : array();
}

/**
 * roci_submission_akismet_report()
 *
 * (internal) Report a submission to Akismet and record the outcome on it
 * (_roci_akismet_report = array( type, result, time )). Never fails.
 *
 * @param  int    $post_id
 * @param  string $type spam | ham
 * @return string sent | error | off
 */
function roci_submission_akismet_report( $post_id, $type ) {
    $result = roci_forms_akismet_submit(
        $type,
        roci_submission_form( $post_id ),
        roci_submission_values( $post_id ),
        (string) get_post_meta( $post_id, '_roci_form_source', true )
    );

    if ( 'off' !== $result ) {
        update_post_meta( $post_id, '_roci_akismet_report', array( 'type' => $type, 'result' => $result, 'time' => time() ) );
    }

    return $result;
}

/**
 * roci_submission_release()
 *
 * Release a held submission: verdict pass (reasons kept), status read,
 * _roci_released, the notification mailed now (no "[Flagged]"), no auto-reply
 * unless roci_forms_release_autoreply says so, and ham to Akismet when Akismet
 * flagged it.
 *
 * @param  int $post_id
 * @return array{ok: bool, mailed: bool, autoreply: string, akismet: string}
 */
function roci_submission_release( $post_id ) {
    $post_id = (int) $post_id;
    $result  = array( 'ok' => false, 'mailed' => false, 'autoreply' => '', 'akismet' => '' );

    if ( 'held' !== get_post_meta( $post_id, '_roci_form_status', true ) ) {
        return $result;
    }

    $form    = roci_submission_form( $post_id );
    $values  = roci_submission_values( $post_id );
    $reasons = roci_submission_reasons( $post_id );

    update_post_meta( $post_id, '_roci_verdict', 'pass' );
    update_post_meta( $post_id, '_roci_verdict_reasons', $reasons );
    update_post_meta( $post_id, '_roci_released', array( 'time' => time(), 'user' => get_current_user_id() ) );
    update_post_meta( $post_id, '_roci_form_status', 'read' );

    $mailed = roci_send_form_notification( $form, $values, $post_id, false );
    update_post_meta( $post_id, '_roci_form_mailed', $mailed ? '1' : '0' );

    /**
     * Whether a released submission also gets the visitor's auto-reply. Off by
     * default: it arrives late, after a human review, and reads oddly.
     *
     * @param bool   $send
     * @param int    $post_id
     * @param string $form_id
     */
    if ( apply_filters( 'roci_forms_release_autoreply', false, $post_id, $form['id'] ) ) {
        $result['autoreply'] = roci_form_send_autoreply( $form, $values, $post_id, false );
    }

    if ( in_array( 'akismet', $reasons, true ) ) {
        $result['akismet'] = roci_submission_akismet_report( $post_id, 'ham' );
    }

    $result['ok']     = true;
    $result['mailed'] = (bool) $mailed;

    return $result;
}

/**
 * roci_submission_mark_spam()
 *
 * held → spam (_roci_spam = array( time, user )); submit-spam to Akismet when
 * it is active.
 *
 * @param  int $post_id
 * @return array{ok: bool, akismet: string}
 */
function roci_submission_mark_spam( $post_id ) {
    $post_id = (int) $post_id;

    if ( 'held' !== get_post_meta( $post_id, '_roci_form_status', true ) ) {
        return array( 'ok' => false, 'akismet' => '' );
    }

    update_post_meta( $post_id, '_roci_form_status', 'spam' );
    update_post_meta( $post_id, '_roci_spam', array( 'time' => time(), 'user' => get_current_user_id() ) );

    return array( 'ok' => true, 'akismet' => roci_submission_akismet_report( $post_id, 'spam' ) );
}

/**
 * roci_submission_not_spam()
 *
 * spam → held, the reasons unchanged; _roci_spam removed.
 *
 * @param  int $post_id
 * @return array{ok: bool}
 */
function roci_submission_not_spam( $post_id ) {
    $post_id = (int) $post_id;

    if ( 'spam' !== get_post_meta( $post_id, '_roci_form_status', true ) ) {
        return array( 'ok' => false );
    }

    update_post_meta( $post_id, '_roci_form_status', 'held' );
    delete_post_meta( $post_id, '_roci_spam' );

    return array( 'ok' => true );
}

/**
 * roci_submission_review_do()
 *
 * (internal) Run one action on one submission, after the caller checked the
 * nonce. Checks the capability itself.
 *
 * @param  string $action
 * @param  int    $post_id
 * @return bool   Whether it changed the submission.
 */
function roci_submission_review_do( $action, $post_id ) {
    $post_id = (int) $post_id;

    if ( ! $post_id || ! roci_submissions_can( $post_id ) ) {
        return false;
    }

    switch ( $action ) {
        case 'release':
            $done = roci_submission_release( $post_id );
            break;
        case 'spam':
            $done = roci_submission_mark_spam( $post_id );
            break;
        case 'unspam':
            $done = roci_submission_not_spam( $post_id );
            break;
        default:
            return false;
    }

    return ! empty( $done['ok'] );
}

/**
 * The row action / button handler (admin-post.php, nonced, admins only).
 */
function roci_submission_review_action() {
    $action  = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
    $post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

    if ( ! isset( roci_submission_review_actions()[ $action ] ) ) {
        wp_die( esc_html__( 'Unknown action.', 'rocinante' ) );
    }

    check_admin_referer( 'roci_submission_' . $action . '_' . $post_id );

    if ( ! $post_id || ! roci_submissions_can( $post_id ) ) {
        wp_die( esc_html__( 'You cannot change this submission.', 'rocinante' ) );
    }

    $done = roci_submission_review_do( $action, $post_id ) ? 1 : 0;

    $back = wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=roci_submission' );
    wp_safe_redirect( roci_submission_review_back( $back, $action, $done ? array( $post_id ) : array() ) );
    exit;
}
add_action( 'admin_post_roci_submission_review', 'roci_submission_review_action' );

/**
 * (internal, 1.5.0) Where to go after a review action, with what it did: how many changed
 * and, of the released ones, how many could not be mailed.
 *
 * @param  string $url
 * @param  string $action
 * @param  int[]  $done The submissions it changed.
 * @return string
 */
function roci_submission_review_back( $url, $action, $done ) {
    $unsent = 'release' !== $action ? array() : array_filter( $done, function ( $id ) {
        return 'failed' === roci_submission_mail_state( $id )['state'];
    } );

    return add_query_arg(
        array( 'roci_reviewed' => count( $done ), 'roci_did' => $action ) + ( $unsent ? array( 'roci_unsent' => count( $unsent ) ) : array() ),
        remove_query_arg( array( 'roci_reviewed', 'roci_did', 'roci_unsent', 'roci_tool', 'roci_n', 'roci_failed', 'roci_refused' ), $url )
    );
}

/**
 * The three as bulk actions (core has checked the bulk-posts nonce; the
 * capability is checked per row).
 *
 * @param  string $redirect
 * @param  string $action
 * @param  int[]  $ids
 * @return string
 */
function roci_submission_review_bulk( $redirect, $action, $ids ) {
    $map = array( 'roci_release' => 'release', 'roci_spam' => 'spam', 'roci_unspam' => 'unspam' );

    if ( ! isset( $map[ $action ] ) ) {
        return $redirect;
    }

    $done = array();
    foreach ( (array) $ids as $id ) {
        if ( roci_submission_review_do( $map[ $action ], (int) $id ) ) {
            $done[] = (int) $id;
        }
    }

    return roci_submission_review_back( $redirect, $map[ $action ], $done );
}
add_filter( 'handle_bulk_actions-edit-roci_submission', 'roci_submission_review_bulk', 10, 3 );

/**
 * "{n} submissions released." after an action.
 */
function roci_submission_review_notice() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

    if ( ! $screen || 'roci_submission' !== $screen->post_type || ! isset( $_GET['roci_did'], $_GET['roci_reviewed'] ) ) {
        return;
    }

    $n      = absint( $_GET['roci_reviewed'] );
    $action = sanitize_key( wp_unslash( $_GET['roci_did'] ) );
    $texts  = array(
        /* translators: %s: number of submissions. */
        'release' => _n( '%s submission released and emailed.', '%s submissions released and emailed.', $n, 'rocinante' ),
        /* translators: %s: number of submissions. */
        'spam'    => _n( '%s submission marked as spam.', '%s submissions marked as spam.', $n, 'rocinante' ),
        /* translators: %s: number of submissions. */
        'unspam'  => _n( '%s submission moved back to Flagged.', '%s submissions moved back to Flagged.', $n, 'rocinante' ),
    );

    if ( ! isset( $texts[ $action ] ) ) {
        return;
    }

    $class = $n ? 'notice-success' : 'notice-warning';
    $text  = $n ? sprintf( $texts[ $action ], number_format_i18n( $n ) ) : __( 'Nothing changed: only held submissions can be released or marked as spam, and only spam can be moved back.', 'rocinante' );

    $unsent = isset( $_GET['roci_unsent'] ) ? absint( $_GET['roci_unsent'] ) : 0;
    if ( $unsent && 'release' === $action ) {
        $class = 'notice-warning';
        $text  = sprintf(
            /* translators: 1: number of submissions released, 2: how many of them were not emailed. */
            _n( '%1$s submission released. Not emailed: %2$s. The Mail column says why; "Send again" on the submission can use another address.', '%1$s submissions released. Not emailed: %2$s. The Mail column says why; "Send again" on a submission can use another address.', $n, 'rocinante' ),
            number_format_i18n( $n ),
            number_format_i18n( $unsent )
        );
    }

    echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
}
add_action( 'admin_notices', 'roci_submission_review_notice' );


// ------------------------------------------------------------
// Views, counts and the menu bubble
// ------------------------------------------------------------

/**
 * roci_submission_view_meta_query()
 *
 * The meta_query clause for a view: all (everything but spam), flagged
 * (held), passed (new | read), spam; 1.2.0: unread (new).
 *
 * @param  string $view
 * @return array
 */
function roci_submission_view_meta_query( $view ) {
    switch ( $view ) {
        case 'flagged':
            return array( 'key' => '_roci_form_status', 'value' => 'held' );
        case 'unread':
            return array( 'key' => '_roci_form_status', 'value' => 'new' );
        case 'unhandled': // 1.5.0: passed, without the mark.
            return array(
                'relation' => 'AND',
                array( 'key' => '_roci_form_status', 'value' => array( 'new', 'read' ), 'compare' => 'IN' ),
                array( 'key' => '_roci_handled', 'compare' => 'NOT EXISTS' ),
            );
        case 'passed':
            return array( 'key' => '_roci_form_status', 'value' => array( 'new', 'read' ), 'compare' => 'IN' );
        case 'spam':
            return array( 'key' => '_roci_form_status', 'value' => 'spam' );
        default:
            return array( 'key' => '_roci_form_status', 'value' => 'spam', 'compare' => '!=' );
    }
}

/**
 * roci_submission_counts()
 *
 * (1.2.0) How many submissions each form has in each status, not trashed: ONE
 * grouped query for the menu bubble, the views and the dashboard widget, kept in a
 * transient until something changes (roci_submission_counts_clear()). A cache flush
 * only means counting again.
 *
 * @return array<string, array<string, int>> Form id => status => number.
 */
function roci_submission_counts() {
    global $wpdb;

    $counts = get_transient( 'roci_submission_counts' );

    if ( ! is_array( $counts ) ) {
        $counts = array();
        foreach ( (array) $wpdb->get_results( "SELECT f.meta_value AS form, s.meta_value AS status, COUNT(DISTINCT p.ID) AS n FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} f ON f.post_id = p.ID AND f.meta_key = '_roci_form_id' INNER JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_roci_form_status' WHERE p.post_type = 'roci_submission' AND p.post_status = 'publish' GROUP BY f.meta_value, s.meta_value" ) as $row ) {
            $counts[ (string) $row->form ][ (string) $row->status ] = (int) $row->n;
        }
        set_transient( 'roci_submission_counts', $counts, HOUR_IN_SECONDS );
    }

    return $counts;
}

/** (1.2.0) Count again next time. */
function roci_submission_counts_clear() {
    delete_transient( 'roci_submission_counts' );
    delete_transient( 'roci_submission_handled' );
}

/**
 * roci_submission_unhandled_count()
 *
 * (1.5.0) Submissions in the Not handled view: the passed ones less the marked ones, which
 * are counted by a query of their own, for the list only.
 *
 * @param  string|null $form Of one form only.
 * @return int
 */
function roci_submission_unhandled_count( $form = null ) {
    global $wpdb;

    $handled = get_transient( 'roci_submission_handled' );

    if ( ! is_array( $handled ) ) {
        $handled = array();
        foreach ( (array) $wpdb->get_results( "SELECT f.meta_value AS form, COUNT(DISTINCT p.ID) AS n FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} h ON h.post_id = p.ID AND h.meta_key = '_roci_handled' INNER JOIN {$wpdb->postmeta} f ON f.post_id = p.ID AND f.meta_key = '_roci_form_id' INNER JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_roci_form_status' WHERE p.post_type = 'roci_submission' AND p.post_status = 'publish' AND s.meta_value IN ( 'new', 'read' ) GROUP BY f.meta_value" ) as $row ) {
            $handled[ (string) $row->form ] = (int) $row->n;
        }
        set_transient( 'roci_submission_handled', $handled, HOUR_IN_SECONDS );
    }

    $marked = null === $form ? array_sum( $handled ) : ( isset( $handled[ $form ] ) ? $handled[ $form ] : 0 );

    return max( 0, roci_submission_count( 'passed', $form ) - $marked );
}

/** (internal, 1.2.0) On added / updated / deleted_post_meta: a status changed. */
function roci_submission_counts_on_meta( $meta_id, $post_id, $key ) {
    if ( in_array( $key, array( '_roci_form_status', '_roci_form_id', '_roci_handled' ), true ) ) {
        roci_submission_counts_clear();
    }
}
add_action( 'added_post_meta', 'roci_submission_counts_on_meta', 10, 3 );
add_action( 'updated_post_meta', 'roci_submission_counts_on_meta', 10, 3 );
add_action( 'deleted_post_meta', 'roci_submission_counts_on_meta', 10, 3 );

/** (internal, 1.2.0) On transition_post_status: one arrived, trashed or restored. */
function roci_submission_counts_on_status( $new, $old, $post ) {
    if ( 'roci_submission' === $post->post_type ) {
        roci_submission_counts_clear();
    }
}
add_action( 'transition_post_status', 'roci_submission_counts_on_status', 10, 3 );

/** (internal, 1.2.0) On deleted_post. */
function roci_submission_counts_on_delete( $post_id, $post = null ) {
    if ( $post && 'roci_submission' === $post->post_type ) {
        roci_submission_counts_clear();
    }
}
add_action( 'deleted_post', 'roci_submission_counts_on_delete', 10, 2 );

/**
 * roci_submission_count()
 *
 * Submissions in a view (not trashed).
 *
 * @param  string      $view all | unread | flagged | passed | spam
 * @param  string|null $form 1.2.0: of one form only.
 * @return int
 */
function roci_submission_count( $view, $form = null ) {
    $in     = array( 'unread' => array( 'new' ), 'flagged' => array( 'held' ), 'passed' => array( 'new', 'read' ), 'spam' => array( 'spam' ) );
    $counts = roci_submission_counts();
    $total  = 0;

    if ( null !== $form ) {
        $counts = isset( $counts[ $form ] ) ? array( $counts[ $form ] ) : array();
    }
    foreach ( $counts as $statuses ) {
        foreach ( $statuses as $status => $n ) {
            if ( isset( $in[ $view ] ) ? in_array( $status, $in[ $view ], true ) : 'spam' !== $status ) {
                $total += $n;
            }
        }
    }

    return $total;
}

/**
 * roci_submissions_waiting()
 *
 * Held submissions waiting for review.
 *
 * @return int
 */
function roci_submissions_waiting() {
    return roci_submission_count( 'flagged' );
}

/**
 * roci_submission_current_view()
 *
 * @return string all | unread | unhandled | flagged | passed | spam
 */
function roci_submission_current_view() {
    $view = isset( $_GET['roci_view'] ) ? sanitize_key( wp_unslash( $_GET['roci_view'] ) ) : 'all';

    return in_array( $view, array( 'unread', 'unhandled', 'flagged', 'passed', 'spam' ), true ) ? $view : 'all';
}

/**
 * The views above the list: All | Unread (1.2.0) | Flagged (held) | Passed | Spam (+ core's
 * Trash link when there is one). 1.5.0: Not handled; a list filtered to one form stays
 * filtered, and the numbers are that form's. 1.6.0: a search and dates stay too.
 *
 * @param  array $views
 * @return array
 */
function roci_submission_views( $views ) {
    $trash   = isset( $views['trash'] ) ? $views['trash'] : '';
    $form    = roci_submission_list_form();
    $filter  = roci_submission_list_filter();
    $filter  = $filter ? '&' . http_build_query( $filter, '', '&' ) : '';
    $narrow  = roci_submission_list_narrowed();
    $of      = '' !== $form ? $form : null;
    $current = isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'] ? '' : roci_submission_current_view();
    $labels  = array(
        'all'     => __( 'All', 'rocinante' ),
        'unread'  => __( 'Unread', 'rocinante' ),
        'unhandled' => __( 'Not handled', 'rocinante' ),
        'flagged' => __( 'Flagged (held)', 'rocinante' ),
        'passed'  => __( 'Passed', 'rocinante' ),
        'spam'    => __( 'Spam', 'rocinante' ),
    );
    $out     = array();

    foreach ( $labels as $view => $label ) {
        $url  = admin_url( 'edit.php?post_type=roci_submission' . ( 'all' === $view ? '' : '&roci_view=' . $view ) . $filter );
        if ( $narrow ) {
            $n = count( roci_submission_list_ids( $view ) );
        } else {
            $n = 'unhandled' === $view ? roci_submission_unhandled_count( $of ) : roci_submission_count( $view, $of );
        }
        $attr = $view === $current ? ' class="current" aria-current="page"' : '';

        $out[ 'roci_' . $view ] = '<a href="' . esc_url( $url ) . '"' . $attr . '>' . esc_html( $label ) . ' <span class="count">(' . esc_html( number_format_i18n( $n ) ) . ')</span></a>';
    }

    if ( '' !== $trash && '' !== $filter ) {
        $n     = count( roci_submission_list_ids( null, 'trash' ) );
        $trash = $n || '' === $current ? '<a href="' . esc_url( admin_url( 'edit.php?post_status=trash&post_type=roci_submission' . $filter ) ) . '"' . ( '' === $current ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html__( 'Trash', 'rocinante' ) . ' <span class="count">(' . esc_html( number_format_i18n( $n ) ) . ')</span></a>' : '';
    }
    if ( '' !== $trash ) {
        $out['trash'] = $trash;
    }

    return $out;
}
add_filter( 'views_edit-roci_submission', 'roci_submission_views' );

/**
 * The count of unread submissions on Forms and on Forms → Submissions (none at 0).
 * 1.3.0: it was the held ones. Those are in the Forms widget and the Flagged view.
 */
function roci_submission_menu_bubble() {
    global $menu, $submenu;

    if ( ! roci_forms_enabled() || ! roci_submissions_can() || ! is_array( $menu ) ) {
        return;
    }

    $n = roci_submission_count( 'unread' );

    if ( ! $n ) {
        return;
    }

    $bubble = sprintf(
        ' <span class="awaiting-mod count-%1$d"><span class="pending-count" aria-hidden="true">%2$s</span><span class="screen-reader-text">%3$s</span></span>',
        $n,
        esc_html( number_format_i18n( $n ) ),
        /* translators: %s: number of unread submissions. */
        esc_html( sprintf( _n( '%s unread submission', '%s unread submissions', $n, 'rocinante' ), number_format_i18n( $n ) ) )
    );

    foreach ( $menu as $i => $item ) {
        if ( isset( $item[2] ) && 'roci-forms' === $item[2] ) {
            $menu[ $i ][0] .= $bubble;
        }
    }
    foreach ( isset( $submenu['roci-forms'] ) ? $submenu['roci-forms'] : array() as $i => $item ) {
        if ( 'edit.php?post_type=roci_submission' === $item[2] ) {
            $submenu['roci-forms'][ $i ][0] .= $bubble;
        }
    }
}
add_action( 'admin_menu', 'roci_submission_menu_bubble', 99 );


// ------------------------------------------------------------
// The blocked counters' reset
// ------------------------------------------------------------

/**
 * roci_forms_reset_blocked()
 *
 * Every roci_forms_blocked total to zero, counting restarted now.
 */
function roci_forms_reset_blocked() {
    update_option( 'roci_forms_blocked', array( 'since' => time(), 'counts' => array(), 'last' => array() ), false );
}

/**
 * roci_forms_reset_blocked_url()
 *
 * @return string The nonced "Reset counters" URL.
 */
function roci_forms_reset_blocked_url() {
    return wp_nonce_url( admin_url( 'admin-post.php?action=roci_forms_reset_blocked' ), 'roci_forms_reset_blocked' );
}

/**
 * The Reset counters handler (admin-post.php, nonced, manage_options).
 */
function roci_forms_reset_blocked_action() {
    check_admin_referer( 'roci_forms_reset_blocked' );

    if ( ! roci_submissions_can() ) {
        wp_die( esc_html__( 'You cannot reset these counters.', 'rocinante' ) );
    }

    roci_forms_reset_blocked();

    wp_safe_redirect( admin_url( 'edit.php?post_type=roci_submission' ) );
    exit;
}
add_action( 'admin_post_roci_forms_reset_blocked', 'roci_forms_reset_blocked_action' );


// ------------------------------------------------------------
// The submission's own screen
// ------------------------------------------------------------

/**
 * The Review box (side): the verdict, the reasons, released / spam info and
 * the actions that apply as buttons.
 *
 * @param WP_Post $post
 */
function roci_submission_review_box( $post ) {
    $status   = (string) get_post_meta( $post->ID, '_roci_form_status', true );
    $released = get_post_meta( $post->ID, '_roci_released', true );
    $spam     = get_post_meta( $post->ID, '_roci_spam', true );
    $reasons  = roci_submission_reasons( $post->ID );
    ?>
    <p><strong><?php esc_html_e( 'Verdict:', 'rocinante' ); ?></strong> <?php echo esc_html( roci_submission_verdict_label( $post->ID ) ); ?></p>
    <?php if ( $reasons && 'held' !== $status && 'spam' !== $status ) : ?>
        <p><strong><?php esc_html_e( 'Flagged for:', 'rocinante' ); ?></strong> <?php echo esc_html( roci_forms_reasons_text( $reasons, roci_submission_form( $post->ID ), roci_submission_values( $post->ID ) ) ); ?></p>
    <?php endif; ?>
    <?php if ( is_array( $released ) && ! empty( $released['time'] ) ) : ?>
        <?php /* translators: 1: date and time, 2: user display name. */ ?>
        <p><?php echo esc_html( roci_submission_by_line( __( 'Released %1$s by %2$s.', 'rocinante' ), $released ) ); ?></p>
    <?php endif; ?>
    <?php if ( 'spam' === $status && is_array( $spam ) && ! empty( $spam['time'] ) ) : ?>
        <?php /* translators: 1: date and time, 2: user display name. */ ?>
        <p><?php echo esc_html( roci_submission_by_line( __( 'Marked as spam %1$s by %2$s.', 'rocinante' ), $spam ) ); ?></p>
    <?php endif; ?>
    <p>
        <?php foreach ( roci_submission_review_actions() as $action => $def ) : ?>
            <?php if ( $def['from'] === $status ) : ?>
                <a class="button<?php echo 'release' === $action ? ' button-primary' : ''; ?>" href="<?php echo esc_url( roci_submission_review_url( $action, $post->ID ) ); ?>"><?php echo esc_html( $def['label'] ); ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </p>
    <?php if ( 'held' === $status ) : ?>
        <?php $roci_spam_days = roci_forms_spam_retention_days(); ?>
        <p class="description"><?php
        echo esc_html( $roci_spam_days
            /* translators: %d: number of days. */
            ? sprintf( _n( 'Release sends it to your inbox now (no confirmation to the visitor). Spam is deleted after %d day.', 'Release sends it to your inbox now (no confirmation to the visitor). Spam is deleted after %d days.', $roci_spam_days, 'rocinante' ), $roci_spam_days )
            : __( 'Release sends it to your inbox now (no confirmation to the visitor).', 'rocinante' ) );
        ?></p>
    <?php endif; ?>
    <?php
}

/**
 * roci_submission_by_line()
 *
 * (internal) "Released {date} by {user}." from array( time, user ).
 *
 * @param  string $format %1$s date, %2$s the user's display name.
 * @param  array  $record
 * @return string
 */
function roci_submission_by_line( $format, $record ) {
    $user = ! empty( $record['user'] ) ? get_userdata( (int) $record['user'] ) : false;

    return sprintf(
        $format,
        wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $record['time'] ),
        $user ? $user->display_name : __( 'an unknown user', 'rocinante' )
    );
}
