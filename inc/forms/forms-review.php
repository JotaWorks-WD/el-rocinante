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
 * File:    inc/forms/forms-review.php
 * Version: 1.4.0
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
 * The form a submission came from: the registered one, or — if the site no
 * longer declares it — a stand-in built from the stored labels, so a release
 * can still be mailed (no auto-reply, the default recipient and subject).
 *
 * @param  int $post_id
 * @return array
 */
function roci_submission_form( $post_id ) {
    $form_id = (string) get_post_meta( $post_id, '_roci_form_id', true );
    $form    = roci_get_form( $form_id );

    if ( $form ) {
        // 1.2.0: the answers as they read when they were sent, not as today's form
        // words them.
        $rows = (array) get_post_meta( $post_id, '_roci_form_values', true );
        foreach ( $rows as $id => $row ) {
            if ( isset( $form['fields'][ $id ] ) && is_array( $row ) && isset( $row['display'] ) ) {
                $form['fields'][ $id ]['shown'] = (string) $row['display'];
            }
        }
        // 1.4.0: every field that was shown has a row, an empty one too.
        foreach ( $form['fields'] as $id => $field ) {
            if ( ! empty( $field['show_if'] ) && ! isset( $rows[ $id ] ) ) {
                $form['fields'][ $id ]['skipped'] = true;
            }
        }

        return $form;
    }

    $fields = array();
    foreach ( (array) get_post_meta( $post_id, '_roci_form_values', true ) as $id => $row ) {
        $value         = is_array( $row ) && isset( $row['value'] ) ? (string) $row['value'] : '';
        $fields[ $id ] = array(
            'id'      => (string) $id,
            'type'    => false !== strpos( $value, "\n" ) ? 'textarea' : 'text',
            'label'   => is_array( $row ) && isset( $row['label'] ) ? (string) $row['label'] : (string) $id,
            'role'    => '',
            'options' => array(),
        );

        // 8.33.0: a stored choice or date keeps its readable text.
        if ( is_array( $row ) && isset( $row['display'] ) && '' !== $value ) {
            $fields[ $id ]['type']    = 'radio';
            $fields[ $id ]['options'] = array( $value => (string) $row['display'] );
        }
    }

    // The role values are stored on their own keys: hand them back to the
    // fields whose value matches, so Reply-To and the subject's name work.
    foreach ( array( 'name' => '_roci_form_name', 'email' => '_roci_form_email', 'site' => '_roci_form_site' ) as $role => $key ) {
        $stored = (string) get_post_meta( $post_id, $key, true );
        foreach ( (array) get_post_meta( $post_id, '_roci_form_values', true ) as $id => $row ) {
            if ( '' !== $stored && is_array( $row ) && isset( $row['value'] ) && (string) $row['value'] === $stored && '' === $fields[ $id ]['role'] ) {
                $fields[ $id ]['role'] = $role;
                break;
            }
        }
    }

    // 8.33.0: a first and a last name are stored joined on _roci_form_name.
    $name = (string) get_post_meta( $post_id, '_roci_form_name', true );
    if ( '' !== $name && ! in_array( 'name', wp_list_pluck( $fields, 'role' ), true ) ) {
        $stored = roci_submission_values( $post_id );
        $ids    = array_keys( $stored );
        foreach ( $ids as $i => $id ) {
            if ( isset( $ids[ $i + 1 ] ) && $stored[ $id ] . ' ' . $stored[ $ids[ $i + 1 ] ] === $name ) {
                $fields[ $id ]['role']              = 'first_name';
                $fields[ $ids[ $i + 1 ] ]['role'] = 'last_name';
                break;
            }
        }
    }

    $roles = array();
    foreach ( $fields as $id => $field ) {
        if ( '' !== $field['role'] ) {
            $roles[ $field['role'] ] = $id;
        }
    }

    return array(
        'id'                 => $form_id,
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

    if ( ! $post_id || 'roci_submission' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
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

    if ( ! $post_id || 'roci_submission' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
        wp_die( esc_html__( 'You cannot change this submission.', 'rocinante' ) );
    }

    $done = roci_submission_review_do( $action, $post_id ) ? 1 : 0;

    $back = wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=roci_submission' );
    wp_safe_redirect( add_query_arg( array( 'roci_reviewed' => $done, 'roci_did' => $action ), remove_query_arg( array( 'roci_reviewed', 'roci_did' ), $back ) ) );
    exit;
}
add_action( 'admin_post_roci_submission_review', 'roci_submission_review_action' );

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

    $done = 0;
    foreach ( (array) $ids as $id ) {
        if ( roci_submission_review_do( $map[ $action ], (int) $id ) ) {
            $done++;
        }
    }

    return add_query_arg( array( 'roci_reviewed' => $done, 'roci_did' => $map[ $action ] ), remove_query_arg( array( 'roci_reviewed', 'roci_did' ), $redirect ) );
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
}

/** (internal, 1.2.0) On added / updated / deleted_post_meta: a status changed. */
function roci_submission_counts_on_meta( $meta_id, $post_id, $key ) {
    if ( '_roci_form_status' === $key || '_roci_form_id' === $key ) {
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
 * @return string all | unread | flagged | passed | spam
 */
function roci_submission_current_view() {
    $view = isset( $_GET['roci_view'] ) ? sanitize_key( wp_unslash( $_GET['roci_view'] ) ) : 'all';

    return in_array( $view, array( 'unread', 'flagged', 'passed', 'spam' ), true ) ? $view : 'all';
}

/**
 * The views above the list: All | Unread (1.2.0) | Flagged (held) | Passed | Spam (+ core's
 * Trash link when there is one).
 *
 * @param  array $views
 * @return array
 */
function roci_submission_views( $views ) {
    $trash   = isset( $views['trash'] ) ? $views['trash'] : '';
    $current = isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'] ? '' : roci_submission_current_view();
    $labels  = array(
        'all'     => __( 'All', 'rocinante' ),
        'unread'  => __( 'Unread', 'rocinante' ),
        'flagged' => __( 'Flagged (held)', 'rocinante' ),
        'passed'  => __( 'Passed', 'rocinante' ),
        'spam'    => __( 'Spam', 'rocinante' ),
    );
    $out     = array();

    foreach ( $labels as $view => $label ) {
        $url  = admin_url( 'edit.php?post_type=roci_submission' . ( 'all' === $view ? '' : '&roci_view=' . $view ) );
        $attr = $view === $current ? ' class="current" aria-current="page"' : '';

        $out[ 'roci_' . $view ] = '<a href="' . esc_url( $url ) . '"' . $attr . '>' . esc_html( $label ) . ' <span class="count">(' . esc_html( number_format_i18n( roci_submission_count( $view ) ) ) . ')</span></a>';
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

    if ( ! roci_forms_enabled() || ! current_user_can( 'manage_options' ) || ! is_array( $menu ) ) {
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

    if ( ! current_user_can( 'manage_options' ) ) {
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
