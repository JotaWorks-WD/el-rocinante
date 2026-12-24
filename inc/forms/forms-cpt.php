<?php
/**
 * Forms — the private submissions CPT (roci_submission) and its admin
 *
 * Every accepted submission is stored here before it is mailed, so a mail
 * failure never loses a message. NO FRONT END: not public, not queryable, no
 * rewrite, no REST, out of search and the sitemaps. Admins only — every
 * capability maps to manage_options — and nobody can "Add new".
 *
 * STORED PER SUBMISSION (and nothing else — no IP, no user agent, no token):
 *   post_title          "{name} — {form label}" (or the email, or the label)
 *   post_date           when it arrived
 *   _roci_form_id       the form's id
 *   _roci_form_values   field id => array( 'label' => …, 'value' => … ), as
 *                       submitted after sanitising
 *   _roci_form_name     } the role-mapped values, ALSO as their own keys, so
 *   _roci_form_email    } the admin list can sort and the privacy exporter /
 *   _roci_form_site     } eraser can match on the email
 *   _roci_form_status   new | read | held (no-JS or flagged, 8.15.0) | spam (8.16.0)
 *   _roci_released      array( time, user ) once released from review (8.16.0)
 *   _roci_spam          array( time, user ) while marked as spam (8.16.0)
 *   _roci_akismet_report array( type spam | ham, result sent | error, time ) —
 *                       the last report to Akismet from review (8.16.0)
 *   _roci_hold_reason   why it is held: no_js (8.13.1; only on no-JS holds)
 *   _roci_verdict       pass | flag (8.15.0; flag = the "held" status)
 *   _roci_verdict_reasons the signal slugs that fired (8.15.0; array, empty
 *                       on a plain pass): no_js, low_score, too_fast, links,
 *                       disallowed, email_domain, akismet
 *   _roci_form_mailed   '1' | '0'  (kept for 8.0.x rows)
 *   _roci_mail_status   sent | failed  (8.1.0) | skipped (8.13.1: held, not mailed)
 *   _roci_mail_error    the wp_mail_failed / PHPMailer text on failure, with
 *                       credentials scrubbed (8.1.0)
 *   _roci_autoreply_status   sent | failed | skipped  (8.2.0)
 *   _roci_autoreply_reason   the error, or why it was skipped
 *   _roci_autoreply_variant  the matched variant index, -1 = the default
 *   _roci_autoreply_at       when it was sent, a Unix time (8.37.1)
 *   _roci_form_source   the page URL it was sent from
 *
 * ⚠ THE ONE SERIALISED VALUE — A REASONED EXCEPTION to parent CLAUDE.md §12.3
 *   (option-per-field, no serialised blobs), approved by the owner
 *   2026-11-03 (decision D12). A submission is an immutable record whose
 *   field set differs per form and per site; one meta row per field would
 *   scatter a single message over a variable number of keys that nothing
 *   queries. Everything that IS queried — form, name, email, site, status —
 *   has its own key above.
 *
 * ADMIN: Forms → Submissions (8.38.2; a menu of its own before). List columns Date · Form ·
 * Name · Email · Site · Status · Mail (8.1.0: Sent / Failed + the error);
 * a Form filter; Date / Form / Status sortable;
 * "Mark as read" row + bulk actions. Opening one marks it read; its screen is
 * a read-only box of label → value (no editor, no title field). Notices: a
 * bot-check key reminder, a missing-recipient warning and (8.1.0) a
 * "no SMTP" warning on these screens.
 *
 * 1.2.0 (8.2.0) — the Mail column and the details box show the visitor's
 * auto-reply status beside the notification's.
 *
 * 1.2.1 (8.13.1) — a held row stores _roci_hold_reason and, when it was not
 * mailed, reads "Held: no JavaScript, not emailed" (Status) and "Not sent
 * (held)" (Mail); one line above the list from roci_forms_blocked: "Blocked
 * since {date}: honeypot {n}, failed security check {n}, rate limited {n}."
 *
 * 1.3.0 (8.14.0) — the "failed security check" total reads antibot_failed
 * (8.13.1's turnstile_failed included); the key reminder names the active
 * provider's constants (Turnstile or reCAPTCHA v3) and is not shown for
 * ROCI_ANTIBOT_PROVIDER "none".
 *
 * 1.4.0 (8.15.0) — every stored row gets _roci_verdict and
 * _roci_verdict_reasons; a flagged row reads "Flagged: sent too fast, 4 links,
 * not emailed" (Status, and the single screen); the blocked line ends
 * " · Flagged {n}." (and names "blocked by a site rule" when that happened).
 *
 * 1.5.0 (8.16.0) — review (forms-review.php): the status `spam`; a Verdict
 * column ("Passed", "Flagged: …", "Spam (flagged: …)"); the Status column the
 * bare status (held reads "Held", was "Held — unverified"); the views All
 * (not spam) | Flagged (held) | Passed | Spam; Release / Mark as spam / Not
 * spam as row and bulk actions; a Review box on the submission's screen;
 * "Reset counters" on the blocked line. Mark as read now only turns a NEW row
 * read (a held or spam row is reviewed instead).
 *
 * 1.6.0 (8.33.0) — a radio, checkbox or date row also stores `display`, how the
 * value reads (option labels, Yes / No, the site's date format); the details box
 * prints it.
 *
 * 1.7.0 (8.37.0) — the Form filter and column also know the forms made in wp-admin
 * that are not live (draft, trash), so their entries can still be found.
 *
 * 1.8.0 (8.38.0) — a drop-down row stores `display` too, always, even when it equals
 * the value: a row without one is older, and only that one may be read with today's
 * form (roci_submission_answer()). Mark as unread (row and bulk), Mark all as read
 * (asks first), unread rows in bold.
 *
 * 1.8.1 (8.38.1) — Mark all as read asks on a page of its own, not in a notice; the
 * single screen hides core's Status and Visibility lines.
 *
 * 1.8.2 (8.38.2) — the list is under the Forms menu. Its address and screen ids are the
 * same: they come from the post type, not from the menu.
 *
 * 1.9.0 (8.39.0) — a field that was not shown (show_if) gets no row in
 * _roci_form_values: not "No", not empty.
 *
 * 1.10.0 (8.41.0) — who may work with submissions is asked in one place
 * (roci_submissions_can()); the Form filter keeps the view; Handled in the Status column.
 *
 * 1.11.0 (8.42.0) — a stored submission gets its search text; the list asks
 * roci_submission_list_args() (forms-search.php) and has From and To instead of the months;
 * no "Mark all as read" while a search or a date narrows it.
 *
 * 1.12.0 (8.44.0) — a submission lists its emails from the mail log, for administrators.
 *
 * File:    inc/forms/forms-cpt.php
 * Version: 1.12.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_submissions_capability()
 *
 * (1.10.0) What it takes to see and work with submissions. The ONE place: the post type,
 * the actions, the widget and the menu number all ask here.
 *
 * @return string
 */
function roci_submissions_capability() {
    return 'manage_options';
}

/**
 * roci_submissions_can()
 *
 * (1.10.0) Whether this person may, for all submissions or for one that exists.
 *
 * @param  int $post_id 0 for submissions as a whole.
 * @return bool
 */
function roci_submissions_can( $post_id = 0 ) {
    if ( ! current_user_can( roci_submissions_capability() ) ) {
        return false;
    }

    return ! $post_id || ( 'roci_submission' === get_post_type( $post_id ) && current_user_can( 'edit_post', $post_id ) );
}

/**
 * roci_submissions_is_admin()
 *
 * (1.11.0) An administrator, whatever roci_submissions_capability() becomes: for what a
 * member of staff may do with their own work only.
 *
 * @return bool
 */
function roci_submissions_is_admin() {
    return current_user_can( 'manage_options' );
}

/**
 * roci_register_submission_cpt()
 */
function roci_register_submission_cpt() {
    if ( ! roci_forms_enabled() ) {
        return;
    }

    $admin = roci_submissions_capability();

    register_post_type( 'roci_submission', array(
        'labels'              => array(
            'name'               => __( 'Form submissions', 'rocinante' ),
            'singular_name'      => __( 'Form submission', 'rocinante' ),
            'menu_name'          => __( 'Submissions', 'rocinante' ),
            'all_items'          => __( 'Submissions', 'rocinante' ), // Its entry in the Forms menu.
            'edit_item'          => __( 'Submission', 'rocinante' ),
            'view_item'          => __( 'View submission', 'rocinante' ),
            'search_items'       => __( 'Search submissions', 'rocinante' ),
            'not_found'          => __( 'No submissions yet.', 'rocinante' ),
            'not_found_in_trash' => __( 'No submissions in the trash.', 'rocinante' ),
        ),
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'show_ui'             => true,
        'show_in_menu'        => 'roci-forms', // 1.8.2: roci_forms_admin_menu().
        'show_in_nav_menus'   => false,
        'show_in_admin_bar'   => false,
        'show_in_rest'        => false,
        'supports'            => false,
        'has_archive'         => false,
        'rewrite'             => false,
        'query_var'           => false,
        'can_export'          => false,
        'map_meta_cap'        => true,
        'capabilities'        => array(
            'create_posts'           => 'do_not_allow',
            'edit_posts'             => $admin,
            'edit_others_posts'      => $admin,
            'edit_published_posts'   => $admin,
            'edit_private_posts'     => $admin,
            'publish_posts'          => $admin,
            'read_private_posts'     => $admin,
            'delete_posts'           => $admin,
            'delete_others_posts'    => $admin,
            'delete_published_posts' => $admin,
            'delete_private_posts'   => $admin,
        ),
    ) );
}
add_action( 'init', 'roci_register_submission_cpt' );

/**
 * roci_store_submission()
 *
 * Store one accepted submission. Returns its ID, or 0 on failure.
 *
 * @param  array  $form
 * @param  array  $values field id => sanitised value
 * @param  bool   $held   Held: flagged, or no security check could run.
 * @param  string $source The page URL.
 * @param  array|null $verdict 8.15.0: roci_form_verdict()'s result, stored as
 *                        _roci_verdict / _roci_verdict_reasons. null (the 8.14.0
 *                        call) = pass, or a no-JS flag when $held.
 * @return int
 */
function roci_store_submission( $form, $values, $held, $source, $verdict = null ) {
    if ( null === $verdict ) {
        $verdict = array(
            'verdict' => $held ? 'flag' : 'pass',
            'reasons' => $held ? array( 'no_js' ) : array(),
        );
    }

    $reasons = array_values( array_map( 'strval', (array) $verdict['reasons'] ) );

    $list = array();
    foreach ( $form['fields'] as $id => $field ) {
        if ( ! empty( $field['skipped'] ) ) {
            continue; // 1.9.0: roci_form_mark_skipped().
        }
        $list[ $id ] = array(
            'label' => $field['label'],
            'value' => isset( $values[ $id ] ) ? (string) $values[ $id ] : '',
        );

        // 8.33.0: a choice or a date also keeps how it read that day, for the
        // admin and the privacy export. 1.8.0: a select too, whenever it is answered.
        if ( in_array( $field['type'], array( 'select', 'radio', 'checkbox', 'date' ), true ) ) {
            $shown = roci_form_display_value( $field, $list[ $id ]['value'] );
            if ( 'select' === $field['type'] ? '' !== $shown : $shown !== $list[ $id ]['value'] ) {
                $list[ $id ]['display'] = $shown;
            }
        }
    }

    $name  = roci_form_role_value( $form, $values, 'name' );
    $email = roci_form_role_value( $form, $values, 'email' );
    $site  = roci_form_role_value( $form, $values, 'site' );

    if ( '' !== $name ) {
        /* translators: 1: sender name, 2: form label. */
        $title = sprintf( __( '%1$s — %2$s', 'rocinante' ), $name, $form['label'] );
    } else {
        $title = '' !== $email ? $email : $form['label'];
    }

    // wp_insert_post() expects slashed data and unslashes it (meta included).
    $post_id = wp_insert_post( wp_slash( array(
        'post_type'   => 'roci_submission',
        'post_status' => 'publish',
        'post_title'  => wp_strip_all_tags( $title ),
        'meta_input'  => array(
            '_roci_form_id'     => $form['id'],
            '_roci_form_values' => $list,
            '_roci_form_name'   => $name,
            '_roci_form_email'  => $email,
            '_roci_form_site'   => $site,
            '_roci_form_status' => $held ? 'held' : 'new',
            '_roci_form_mailed' => '0',
            '_roci_form_source' => esc_url_raw( $source ),
            '_roci_verdict'         => $held ? 'flag' : 'pass', // 8.15.0
            '_roci_verdict_reasons' => $reasons,                // 8.15.0
        ) + ( $held && in_array( 'no_js', $reasons, true ) ? array( '_roci_hold_reason' => 'no_js' ) : array() ), // 8.13.1
    ) ), true );

    if ( is_wp_error( $post_id ) || ! $post_id ) {
        return 0;
    }
    roci_submission_index( (int) $post_id ); // 1.11.0

    return (int) $post_id;
}

/**
 * roci_submission_known_form()
 *
 * (1.8.0) The form with this id, on the site or not (switched off, in the trash),
 * or null: to read an old submission with, never for a visitor.
 *
 * @param  string $id
 * @return array|null
 */
function roci_submission_known_form( $id ) {
    static $known = array();

    if ( ! array_key_exists( $id, $known ) ) {
        $known[ $id ] = roci_get_form( $id );
        foreach ( $known[ $id ] || ! roci_forms_enabled() ? array() : roci_forms_admin_posts() as $post ) {
            $definition = roci_form_definition( $post->ID );
            if ( $definition && $id === (string) $definition['id'] ) {
                $known[ $id ] = roci_form_from_post( $post->ID );
                break;
            }
        }
    }

    return $known[ $id ];
}

/**
 * roci_submission_answer()
 *
 * (1.8.0) A stored answer as people read it: the text of the day it was sent. An
 * older drop-down answer has none: then the form's present text for that option,
 * else the stored value.
 *
 * @param  mixed      $row   One row of _roci_form_values.
 * @param  array|null $field The form's field, when it still has it.
 * @return string
 */
function roci_submission_answer( $row, $field = null ) {
    $value = is_array( $row ) && isset( $row['value'] ) ? (string) $row['value'] : '';

    if ( is_array( $row ) && isset( $row['display'] ) ) {
        return (string) $row['display'];
    }

    return $field && 'select' === $field['type'] && isset( $field['options'][ $value ] ) ? (string) $field['options'][ $value ] : $value;
}

/**
 * roci_submission_statuses()
 *
 * Status value => admin label.
 *
 * @return array<string, string>
 */
function roci_submission_statuses() {
    return array(
        'new'  => __( 'New', 'rocinante' ),
        'read' => __( 'Read', 'rocinante' ),
        'held' => __( 'Held', 'rocinante' ), // 8.16.0: was "Held — unverified"; the Verdict column says why
        'spam' => __( 'Spam', 'rocinante' ), // 8.16.0: marked as spam on review (forms-review.php)
    );
}

/**
 * roci_submission_status_label()
 *
 * (8.13.1) A submission's status as shown in the list and on its screen. A
 * held row with a reason says why, and whether it was mailed:
 * "Held: no JavaScript, not emailed" / "Held: no JavaScript". A held row
 * without a reason (stored before 8.13.1) reads "Held" (8.16.0; it read
 * "Held — unverified" before).
 *
 * @param  int $post_id
 * @return string
 */
function roci_submission_status_label( $post_id ) {
    $statuses = roci_submission_statuses();
    $status   = (string) get_post_meta( $post_id, '_roci_form_status', true );
    $reasons  = get_post_meta( $post_id, '_roci_verdict_reasons', true );

    // 8.15.0 — a flag with reasons other than no_js names them all:
    // "Flagged: sent too fast, 4 links, not emailed".
    if ( 'held' === $status && is_array( $reasons ) && array_diff( $reasons, array( 'no_js' ) ) ) {
        $form   = roci_get_form( (string) get_post_meta( $post_id, '_roci_form_id', true ) );
        $values = array();
        foreach ( (array) get_post_meta( $post_id, '_roci_form_values', true ) as $id => $row ) {
            $values[ $id ] = is_array( $row ) && isset( $row['value'] ) ? (string) $row['value'] : '';
        }
        $text = roci_forms_reasons_text( $reasons, $form, $values );

        return 'skipped' === roci_submission_mail_state( $post_id )['state']
            /* translators: %s: the reasons in plain words. */
            ? sprintf( __( 'Flagged: %s, not emailed', 'rocinante' ), $text )
            /* translators: %s: the reasons in plain words. */
            : sprintf( __( 'Flagged: %s', 'rocinante' ), $text );
    }

    // A flag the roci_forms_verdict filter made with no signal behind it.
    if ( 'held' === $status && is_array( $reasons ) && ! $reasons && 'flag' === get_post_meta( $post_id, '_roci_verdict', true ) ) {
        return __( 'Flagged by a site rule', 'rocinante' );
    }

    if ( 'held' === $status && 'no_js' === get_post_meta( $post_id, '_roci_hold_reason', true ) ) {
        return 'skipped' === roci_submission_mail_state( $post_id )['state']
            ? __( 'Held: no JavaScript, not emailed', 'rocinante' )
            : __( 'Held: no JavaScript', 'rocinante' );
    }

    return isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status;
}


/**
 * roci_submission_verdict_label()
 *
 * (8.16.0) The Verdict column / Review box text: "Passed" (", released" once
 * released from review), "Flagged: sent too fast, 3 links" for a held row (a
 * pre-8.15.0 no-JS hold reads "Flagged: no JavaScript"; no reasons at all,
 * "Flagged"), "Spam (flagged: …)" for spam.
 *
 * @param  int $post_id
 * @return string
 */
function roci_submission_verdict_label( $post_id ) {
    $status  = (string) get_post_meta( $post_id, '_roci_form_status', true );
    $reasons = roci_submission_reasons( $post_id );
    $text    = $reasons ? roci_forms_reasons_text( $reasons, roci_get_form( (string) get_post_meta( $post_id, '_roci_form_id', true ) ), roci_submission_values( $post_id ) ) : '';

    if ( 'spam' === $status ) {
        /* translators: %s: the reasons in plain words. */
        return '' !== $text ? sprintf( __( 'Spam (flagged: %s)', 'rocinante' ), $text ) : __( 'Spam', 'rocinante' );
    }

    if ( 'held' === $status ) {
        /* translators: %s: the reasons in plain words. */
        return '' !== $text ? sprintf( __( 'Flagged: %s', 'rocinante' ), $text ) : __( 'Flagged', 'rocinante' );
    }

    return is_array( get_post_meta( $post_id, '_roci_released', true ) )
        ? __( 'Passed, released', 'rocinante' )
        : __( 'Passed', 'rocinante' );
}


// ------------------------------------------------------------
// The list screen
// ------------------------------------------------------------

/**
 * Columns: Date · Form · Name · Email · Site · Status.
 */
function roci_submission_columns( $columns ) {
    return array(
        'cb'          => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
        'title'       => __( 'Submission', 'rocinante' ),
        'roci_date'   => __( 'Date', 'rocinante' ),
        'roci_form'   => __( 'Form', 'rocinante' ),
        'roci_name'   => __( 'Name', 'rocinante' ),
        'roci_email'  => __( 'Email', 'rocinante' ),
        'roci_site'   => __( 'Site', 'rocinante' ),
        'roci_status'  => __( 'Status', 'rocinante' ),
        'roci_verdict' => __( 'Verdict', 'rocinante' ), // 8.16.0
        'roci_mail'    => __( 'Mail', 'rocinante' ),
    );
}
add_filter( 'manage_roci_submission_posts_columns', 'roci_submission_columns' );

/**
 * roci_submission_mail_state()
 *
 * A submission's notification delivery: array( 'state' => 'sent' | 'failed' |
 * 'skipped' | 'unknown', 'error' => text ). 8.1.0 stores _roci_mail_status;
 * 'skipped' (8.13.1) is a held row deliberately not mailed; an older row
 * falls back to _roci_form_mailed ('1' sent, '0' failed, nothing unknown).
 *
 * @param  int $post_id
 * @return array{state: string, error: string}
 */
function roci_submission_mail_state( $post_id ) {
    $status = (string) get_post_meta( $post_id, '_roci_mail_status', true );
    $error  = (string) get_post_meta( $post_id, '_roci_mail_error', true );

    if ( 'sent' !== $status && 'failed' !== $status && 'skipped' !== $status ) {
        $legacy = (string) get_post_meta( $post_id, '_roci_form_mailed', true );
        $status = '1' === $legacy ? 'sent' : ( '0' === $legacy ? 'failed' : 'unknown' );
    }

    return array( 'state' => $status, 'error' => $error );
}

/**
 * One column's cell.
 */
function roci_submission_column( $column, $post_id ) {
    switch ( $column ) {
        case 'roci_date':
            echo esc_html( get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post_id ) );
            break;

        case 'roci_form':
            $form_id = (string) get_post_meta( $post_id, '_roci_form_id', true );
            $form    = roci_get_form( $form_id );
            $labels  = $form ? array() : roci_forms_admin_labels();
            echo esc_html( $form ? $form['label'] : ( isset( $labels[ $form_id ] ) ? $labels[ $form_id ] : $form_id ) );
            break;

        case 'roci_name':
            echo esc_html( (string) get_post_meta( $post_id, '_roci_form_name', true ) );
            break;

        case 'roci_email':
            $email = (string) get_post_meta( $post_id, '_roci_form_email', true );
            if ( is_email( $email ) ) {
                echo '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
            }
            break;

        case 'roci_site':
            $site = (string) get_post_meta( $post_id, '_roci_form_site', true );
            if ( '' !== $site ) {
                echo '<a href="' . esc_url( $site ) . '" target="_blank" rel="noopener noreferrer nofollow">' . esc_html( preg_replace( '#^https?://#i', '', $site ) ) . '</a>';
            }
            break;

        case 'roci_status':
            // 8.16.0: the bare status; why it is held is in the Verdict column.
            $statuses = roci_submission_statuses();
            $status   = (string) get_post_meta( $post_id, '_roci_form_status', true );
            echo esc_html( isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status );
            if ( is_array( get_post_meta( $post_id, '_roci_handled', true ) ) ) {
                echo '<br>' . esc_html__( 'Handled', 'rocinante' ); // 1.10.0
            }
            break;

        case 'roci_verdict':
            echo esc_html( roci_submission_verdict_label( $post_id ) );
            break;

        case 'roci_mail':
            $mail = roci_submission_mail_state( $post_id );
            echo esc_html__( 'Notification:', 'rocinante' ) . ' ';
            if ( 'sent' === $mail['state'] ) {
                echo '<span style="color:#00712e;">' . esc_html__( 'Sent', 'rocinante' ) . '</span>';
            } elseif ( 'skipped' === $mail['state'] ) {
                echo esc_html__( 'Not sent (held)', 'rocinante' );
            } elseif ( 'failed' === $mail['state'] ) {
                echo '<strong style="color:#b32d2e;">' . esc_html__( 'Failed', 'rocinante' ) . '</strong>';
                if ( '' !== $mail['error'] ) {
                    $short = function_exists( 'mb_strimwidth' ) ? mb_strimwidth( $mail['error'], 0, 90, '…' ) : substr( $mail['error'], 0, 90 );
                    echo '<br><span class="description" title="' . esc_attr( $mail['error'] ) . '">' . esc_html( $short ) . '</span>';
                }
            } else {
                echo '—';
            }

            // 8.2.0 — the visitor's auto-reply.
            $auto   = (string) get_post_meta( $post_id, '_roci_autoreply_status', true );
            $reason = (string) get_post_meta( $post_id, '_roci_autoreply_reason', true );
            if ( '' !== $auto ) {
                $labels = array(
                    'sent'    => '<span style="color:#00712e;">' . esc_html__( 'Sent', 'rocinante' ) . '</span>',
                    'failed'  => '<strong style="color:#b32d2e;">' . esc_html__( 'Failed', 'rocinante' ) . '</strong>',
                    'skipped' => esc_html__( 'Skipped', 'rocinante' ),
                );
                echo '<br>' . esc_html__( 'Auto-reply:', 'rocinante' ) . ' ' . ( isset( $labels[ $auto ] ) ? $labels[ $auto ] : esc_html( $auto ) );
                if ( '' !== $reason ) {
                    $short = function_exists( 'mb_strimwidth' ) ? mb_strimwidth( $reason, 0, 90, '…' ) : substr( $reason, 0, 90 );
                    echo '<br><span class="description" title="' . esc_attr( $reason ) . '">' . esc_html( $short ) . '</span>';
                }
            }
            break;
    }
}
add_action( 'manage_roci_submission_posts_custom_column', 'roci_submission_column', 10, 2 );

/**
 * Sortable: Date, Form, Status.
 */
function roci_submission_sortable( $columns ) {
    $columns['roci_date']   = 'date';
    $columns['roci_form']   = 'roci_form';
    $columns['roci_status'] = 'roci_status';

    return $columns;
}
add_filter( 'manage_edit-roci_submission_sortable_columns', 'roci_submission_sortable' );

/**
 * The Form filter dropdown.
 */
function roci_submission_filter_dropdown( $post_type ) {
    if ( 'roci_submission' !== $post_type ) {
        return;
    }

    $current = isset( $_GET['roci_form'] ) ? sanitize_key( wp_unslash( $_GET['roci_form'] ) ) : '';
    $view    = roci_submission_current_view();
    ?>
    <?php if ( 'all' !== $view ) : // 1.10.0: filtering stays in the view. ?>
        <input type="hidden" name="roci_view" value="<?php echo esc_attr( $view ); ?>">
    <?php endif; ?>
    <label class="screen-reader-text" for="roci-form-filter"><?php esc_html_e( 'Filter by form', 'rocinante' ); ?></label>
    <select name="roci_form" id="roci-form-filter">
        <option value=""><?php esc_html_e( 'All forms', 'rocinante' ); ?></option>
        <?php foreach ( wp_list_pluck( roci_get_forms(), 'label' ) + roci_forms_admin_labels() as $id => $label ) : ?>
            <option value="<?php echo esc_attr( $id ); ?>" <?php selected( $current, (string) $id ); ?>><?php echo esc_html( $label ); ?></option>
        <?php endforeach; ?>
    </select>
    <?php
    roci_submission_date_fields(); // 1.11.0
}
add_action( 'restrict_manage_posts', 'roci_submission_filter_dropdown' );

/**
 * The list query: the filters, the search and the meta sorts.
 *
 * @param WP_Query $query
 */
function roci_submission_list_query( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() || 'roci_submission' !== $query->get( 'post_type' ) ) {
        return;
    }

    // 1.11.0: form, view, search and dates, as the CSV has them (forms-search.php). The
    // filters are a meta_query, so they never collide with a meta sort below. The Trash
    // view lists all. "m" was core's list of months.
    foreach ( roci_submission_list_args( 'trash' === $query->get( 'post_status' ) ? null : roci_submission_current_view() ) as $key => $value ) {
        $query->set( $key, $value );
    }
    $query->set( 'm', '' );

    $orderby = $query->get( 'orderby' );
    if ( 'roci_form' === $orderby || 'roci_status' === $orderby ) {
        $query->set( 'meta_key', 'roci_form' === $orderby ? '_roci_form_id' : '_roci_form_status' );
        $query->set( 'orderby', 'meta_value' );
    }
}
add_action( 'pre_get_posts', 'roci_submission_list_query' );

/**
 * Row actions: drop Quick Edit and View; add Mark as read / unread.
 */
function roci_submission_row_actions( $actions, $post ) {
    if ( 'roci_submission' !== $post->post_type ) {
        return $actions;
    }

    unset( $actions['inline hide-if-no-js'], $actions['view'] );

    $status = (string) get_post_meta( $post->ID, '_roci_form_status', true );

    // Mark as read is for new rows; held and spam rows are reviewed instead.
    if ( 'new' === $status ) {
        $url = wp_nonce_url( admin_url( 'admin-post.php?action=roci_submission_read&post=' . $post->ID ), 'roci_submission_read_' . $post->ID );
        $actions['roci_read'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Mark as read', 'rocinante' ) . '</a>';
    } elseif ( 'read' === $status ) {
        $url = wp_nonce_url( admin_url( 'admin-post.php?action=roci_submission_read&unread=1&post=' . $post->ID ), 'roci_submission_read_' . $post->ID );
        $actions['roci_unread'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Mark as unread', 'rocinante' ) . '</a>';
    }

    // 1.10.0: a mark beside the status (forms-tools.php).
    if ( '' === roci_submission_resend_problem( $post->ID ) ) {
        $do = is_array( get_post_meta( $post->ID, '_roci_handled', true ) ) ? 'unhandled' : 'handled';
        $actions[ 'roci_' . $do ] = '<a href="' . esc_url( roci_submission_tool_url( $do, $post->ID ) ) . '">' . esc_html( 'handled' === $do ? __( 'Mark as handled', 'rocinante' ) : __( 'Mark as not handled', 'rocinante' ) ) . '</a>';
    }

    // 8.16.0: Release / Mark as spam on held rows, Not spam on spam rows.
    foreach ( roci_submission_review_actions() as $action => $def ) {
        if ( $def['from'] === $status ) {
            $actions[ 'roci_' . $action ] = '<a href="' . esc_url( roci_submission_review_url( $action, $post->ID ) ) . '">' . esc_html( $def['label'] ) . '</a>';
        }
    }

    return $actions;
}
add_filter( 'post_row_actions', 'roci_submission_row_actions', 10, 2 );

/**
 * roci_submission_mark()
 *
 * (1.8.0) New → read, or read → new. A held or spam row keeps its status: it is
 * reviewed, not read.
 *
 * @param  int  $post_id
 * @param  bool $read
 * @return bool Whether it changed.
 */
function roci_submission_mark( $post_id, $read ) {
    if ( ( $read ? 'new' : 'read' ) !== get_post_meta( $post_id, '_roci_form_status', true ) ) {
        return false;
    }
    update_post_meta( $post_id, '_roci_form_status', $read ? 'read' : 'new' );

    return true;
}

/**
 * The Mark as read / unread row action (admin-post.php, nonced, admins only).
 */
function roci_submission_mark_read_action() {
    $post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

    check_admin_referer( 'roci_submission_read_' . $post_id );

    if ( ! $post_id || ! roci_submissions_can( $post_id ) ) {
        wp_die( esc_html__( 'You cannot change this submission.', 'rocinante' ) );
    }

    roci_submission_mark( $post_id, empty( $_GET['unread'] ) );

    wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=roci_submission' ) );
    exit;
}
add_action( 'admin_post_roci_submission_read', 'roci_submission_mark_read_action' );

/**
 * Bulk actions: drop Edit; add Mark as read / unread (Move to Trash stays).
 */
function roci_submission_bulk_actions( $actions ) {
    unset( $actions['edit'] );
    $actions['roci_mark_read'] = __( 'Mark as read', 'rocinante' );
    $actions['roci_mark_unread'] = __( 'Mark as unread', 'rocinante' ); // 1.8.0

    // 1.10.0 (handled in forms-tools.php).
    $actions['roci_handled']   = __( 'Mark as handled', 'rocinante' );
    $actions['roci_unhandled'] = __( 'Mark as not handled', 'rocinante' );
    $actions['roci_resend']    = __( 'Resend email', 'rocinante' );

    // 8.16.0 (handled in forms-review.php; each skips rows it does not apply to).
    $actions['roci_release'] = __( 'Release', 'rocinante' );
    $actions['roci_spam']    = __( 'Mark as spam', 'rocinante' );
    $actions['roci_unspam']  = __( 'Not spam', 'rocinante' );

    return $actions;
}
add_filter( 'bulk_actions-edit-roci_submission', 'roci_submission_bulk_actions' );

/**
 * Handle the Mark as read / unread bulk actions (core has checked the nonce).
 */
function roci_submission_handle_bulk( $redirect, $action, $ids ) {
    if ( 'roci_mark_read' !== $action && 'roci_mark_unread' !== $action ) {
        return $redirect;
    }

    foreach ( (array) $ids as $id ) {
        if ( roci_submissions_can( (int) $id ) ) {
            roci_submission_mark( (int) $id, 'roci_mark_read' === $action );
        }
    }

    return $redirect;
}
add_filter( 'handle_bulk_actions-edit-roci_submission', 'roci_submission_handle_bulk', 10, 3 );

/** (internal, 1.8.0) The form the list is filtered to, '' for all. */
function roci_submission_list_form() {
    return isset( $_REQUEST['roci_form'] ) ? sanitize_key( wp_unslash( $_REQUEST['roci_form'] ) ) : '';
}

/**
 * (1.8.0) "Mark all as read" beside the filters, while something is unread. It opens
 * the question on a page of its own (1.8.1), so it works, and asks, without JavaScript.
 * 1.11.0: not while a search or a date narrows the list: it would mark more than is shown.
 *
 * @param string $which top | bottom
 */
function roci_submission_read_all_button( $which ) {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    $form   = roci_submission_list_form();

    if ( 'top' === $which && $screen && 'edit-roci_submission' === $screen->id && ! roci_submission_list_narrowed() && roci_submission_count( 'unread', '' !== $form ? $form : null ) ) {
        echo '<div class="alignleft actions"><a class="button" href="' . esc_url( admin_url( 'admin-post.php?action=roci_submissions_read_all' . ( '' !== $form ? '&roci_form=' . $form : '' ) ) ) . '">' . esc_html__( 'Mark all as read', 'rocinante' ) . '</a></div>';
    }
}
add_action( 'manage_posts_extra_tablenav', 'roci_submission_read_all_button' );

/**
 * roci_submission_unread_ids()
 *
 * (internal, 1.8.0) Unread submissions, newest first.
 *
 * @param  string $form '' for every form.
 * @return int[]
 */
function roci_submission_unread_ids( $form ) {
    return array_map( 'intval', get_posts( array(
        'post_type'        => 'roci_submission',
        'post_status'      => 'publish',
        'numberposts'      => -1,
        'orderby'          => 'ID',
        'order'            => 'DESC',
        'fields'           => 'ids',
        'suppress_filters' => true,
        'meta_query'       => array_merge(
            array( roci_submission_view_meta_query( 'unread' ) ),
            '' !== $form ? array( array( 'key' => '_roci_form_id', 'value' => $form ) ) : array()
        ),
    ) ) );
}

/**
 * roci_submission_read_all_question()
 *
 * (internal, 1.8.1) The question, a page of its own, as core asks before logging out.
 * It was a notice above the list, which is easy to miss and which a plugin may hide.
 *
 * @param string $form '' for every form.
 * @param int[]  $ids  The unread ones, newest first.
 * @param string $back The list.
 */
function roci_submission_read_all_question( $form, $ids, $back ) {
    $known = '' !== $form ? roci_submission_known_form( $form ) : null;
    $n     = count( $ids );
    $ask   = '' !== $form
        /* translators: 1: number of submissions, 2: the form's name. */
        ? sprintf( _n( 'Mark %1$s unread submission of "%2$s" as read?', 'Mark all %1$s unread submissions of "%2$s" as read?', $n, 'rocinante' ), number_format_i18n( $n ), $known ? $known['label'] : $form )
        /* translators: %s: number of submissions. */
        : sprintf( _n( 'Mark %s unread submission as read?', 'Mark all %s unread submissions, of every form, as read?', $n, 'rocinante' ), number_format_i18n( $n ) );

    ob_start();
    ?>
    <h1><?php echo esc_html( $ask ); ?></h1>
    <p><?php esc_html_e( 'Held ones stay as they are.', 'rocinante' ); ?></p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="roci_submissions_read_all">
        <input type="hidden" name="roci_form" value="<?php echo esc_attr( $form ); ?>">
        <input type="hidden" name="upto" value="<?php echo esc_attr( $ids[0] ); ?>">
        <?php wp_nonce_field( 'roci_submissions_read_all' ); ?>
        <button type="submit" class="button"><?php esc_html_e( 'Yes, mark all as read', 'rocinante' ); ?></button>
        <a class="button" href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Cancel', 'rocinante' ); ?></a>
    </form>
    <?php
    wp_die( ob_get_clean(), esc_html__( 'Mark all as read', 'rocinante' ), array( 'response' => 200 ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
}

/**
 * (1.8.0) Mark all as read (admin-post.php, admins only). The button's link (a GET)
 * asks; only the nonced POST from that page changes anything. One that arrived after
 * the question was asked ("upto") stays unread: nobody has seen it.
 */
function roci_submission_read_all_action() {
    if ( ! roci_submissions_can() ) {
        wp_die( esc_html__( 'You cannot change submissions.', 'rocinante' ), 403 );
    }

    $form = roci_submission_list_form();
    $back = admin_url( 'edit.php?post_type=roci_submission' . ( '' !== $form ? '&roci_form=' . $form : '' ) );
    $ids  = roci_submission_unread_ids( $form );

    if ( isset( $_POST['upto'] ) ) {
        check_admin_referer( 'roci_submissions_read_all' );

        foreach ( $ids as $id ) {
            if ( $id <= absint( $_POST['upto'] ) ) {
                roci_submission_mark( $id, true );
            }
        }
    } elseif ( $ids ) {
        roci_submission_read_all_question( $form, $ids, $back );
    }

    wp_safe_redirect( $back );
    exit;
}
add_action( 'admin_post_roci_submissions_read_all', 'roci_submission_read_all_action' );

/** (1.8.0) An unread row is bold, a read one is not; the Status column says it too. */
function roci_submission_row_class( $classes, $class, $post_id ) {
    if ( is_admin() && 'roci_submission' === get_post_type( $post_id ) && 'new' === get_post_meta( $post_id, '_roci_form_status', true ) ) {
        $classes[] = 'roci-unread';
    }

    return $classes;
}
add_filter( 'post_class', 'roci_submission_row_class', 10, 3 );

/** (1.8.0) On admin_head-edit.php. */
function roci_submission_list_style() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

    if ( $screen && 'edit-roci_submission' === $screen->id ) {
        // 1.11.0: the row above the list grows with its filters.
        echo '<style>.post-type-roci_submission .tablenav.top{height:auto;min-height:30px}.post-type-roci_submission .tablenav.top .actions{margin-bottom:6px}.post-type-roci_submission .tablenav.top .actions label:not(.screen-reader-text){float:left;margin:0 6px 0 4px;line-height:30px}.post-type-roci_submission .tablenav.top input[type=date]{float:left;margin-right:6px}.roci-export .description{display:inline-block;max-width:44em;margin-left:4px}.type-roci_submission .column-title strong,.type-roci_submission .row-title{font-weight:400}.type-roci_submission.roci-unread td,.type-roci_submission.roci-unread .column-title strong,.type-roci_submission.roci-unread .row-title{font-weight:700}.type-roci_submission.roci-unread .row-actions{font-weight:400}</style>';
    }
}
add_action( 'admin_head-edit.php', 'roci_submission_list_style' );

/**
 * (1.8.1) On admin_head-post.php: core's Publish box without its Status and Visibility
 * lines. "Published" and "Public" are only how core stores the row; the type has no
 * front end, so they say something that is not true.
 */
function roci_submission_single_style() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

    if ( $screen && 'roci_submission' === $screen->post_type ) {
        echo '<style>#submitdiv .misc-pub-post-status,#submitdiv .misc-pub-visibility{display:none}</style>';
    }
}
add_action( 'admin_head-post.php', 'roci_submission_single_style' );


// ------------------------------------------------------------
// The single screen — read-only
// ------------------------------------------------------------

/**
 * The read-only details box; opening a New submission marks it Read.
 *
 * @param WP_Post $post
 */
function roci_submission_meta_boxes( $post ) {
    add_meta_box( 'roci-submission-details', __( 'Submission', 'rocinante' ), 'roci_submission_details_box', 'roci_submission', 'normal', 'high' );
    add_meta_box( 'roci-submission-review', __( 'Review', 'rocinante' ), 'roci_submission_review_box', 'roci_submission', 'side', 'high' ); // 8.16.0

    if ( 'new' === get_post_meta( $post->ID, '_roci_form_status', true ) ) {
        update_post_meta( $post->ID, '_roci_form_status', 'read' );
    }
}
add_action( 'add_meta_boxes_roci_submission', 'roci_submission_meta_boxes' );

/**
 * The details: label → value (emails and URLs as links), then the form, the
 * page it came from, the status and whether it was mailed. Escaped; nothing
 * here is editable.
 *
 * @param WP_Post $post
 */
function roci_submission_details_box( $post ) {
    $values   = get_post_meta( $post->ID, '_roci_form_values', true );
    $values   = is_array( $values ) ? $values : array();
    $form_id  = (string) get_post_meta( $post->ID, '_roci_form_id', true );
    $form     = roci_submission_known_form( $form_id );
    $status   = (string) get_post_meta( $post->ID, '_roci_form_status', true );
    $source   = (string) get_post_meta( $post->ID, '_roci_form_source', true );
    ?>
    <table class="widefat striped" style="border:0;">
        <tbody>
            <?php foreach ( $values as $id => $row ) : ?>
                <?php
                $value = roci_submission_answer( $row, isset( $form['fields'][ $id ] ) ? $form['fields'][ $id ] : null );
                $label = isset( $row['label'] ) ? (string) $row['label'] : '';
                ?>
                <tr>
                    <th scope="row" style="width:220px;"><?php echo esc_html( $label ); ?></th>
                    <td>
                        <?php if ( is_email( $value ) ) : ?>
                            <a href="<?php echo esc_url( 'mailto:' . $value ); ?>"><?php echo esc_html( $value ); ?></a>
                        <?php elseif ( preg_match( '#^https?://#i', $value ) ) : ?>
                            <a href="<?php echo esc_url( $value ); ?>" target="_blank" rel="noopener noreferrer nofollow"><?php echo esc_html( $value ); ?></a>
                        <?php elseif ( '' === $value ) : ?>
                            —
                        <?php else : ?>
                            <?php echo nl2br( esc_html( $value ) ); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p>
        <strong><?php esc_html_e( 'Form:', 'rocinante' ); ?></strong> <?php echo esc_html( $form ? $form['label'] : $form_id ); ?>
        · <strong><?php esc_html_e( 'Status:', 'rocinante' ); ?></strong> <?php echo esc_html( roci_submission_status_label( $post->ID ) ); ?>
        <?php $mail = roci_submission_mail_state( $post->ID ); ?>
        · <strong><?php esc_html_e( 'Email:', 'rocinante' ); ?></strong> <?php
        $roci_mail_labels = array(
            'sent'    => __( 'sent', 'rocinante' ),
            'failed'  => __( 'failed', 'rocinante' ),
            'skipped' => __( 'not sent (held)', 'rocinante' ),
        );
        echo esc_html( isset( $roci_mail_labels[ $mail['state'] ] ) ? $roci_mail_labels[ $mail['state'] ] : '—' );
        ?>
    </p>
    <?php if ( 'failed' === $mail['state'] && '' !== $mail['error'] ) : ?>
        <p><strong><?php esc_html_e( 'Mail error:', 'rocinante' ); ?></strong> <code><?php echo esc_html( $mail['error'] ); ?></code></p>
        <p class="description"><?php esc_html_e( 'The message is stored here either way. Check Theme Settings → Mail, then send a test email.', 'rocinante' ); ?></p>
    <?php endif; ?>
    <?php
    $auto   = (string) get_post_meta( $post->ID, '_roci_autoreply_status', true );
    $reason = (string) get_post_meta( $post->ID, '_roci_autoreply_reason', true );
    ?>
    <?php if ( '' !== $auto ) : ?>
        <p>
            <strong><?php esc_html_e( 'Auto-reply to the visitor:', 'rocinante' ); ?></strong> <?php echo esc_html( $auto ); ?>
            <?php if ( '' !== $reason ) : ?>— <?php echo esc_html( $reason ); ?><?php endif; ?>
        </p>
    <?php endif; ?>
    <?php
    if ( function_exists( 'roci_mail_log_submission_box' ) ) {
        roci_mail_log_submission_box( $post->ID ); // 1.12.0
    }
    ?>
    <?php if ( '' !== $source ) : ?>
        <p><strong><?php esc_html_e( 'Sent from:', 'rocinante' ); ?></strong> <a href="<?php echo esc_url( $source ); ?>"><?php echo esc_html( $source ); ?></a></p>
    <?php endif; ?>
    <?php if ( 'held' === $status ) : ?>
        <?php $roci_reasons = get_post_meta( $post->ID, '_roci_verdict_reasons', true ); ?>
        <?php if ( is_array( $roci_reasons ) && array_diff( $roci_reasons, array( 'no_js' ) ) ) : // 8.15.0 ?>
            <p><?php echo esc_html( roci_submission_status_label( $post->ID ) ); ?>. <?php esc_html_e( 'It may be spam.', 'rocinante' ); ?></p>
        <?php else : ?>
            <p><?php esc_html_e( 'Held: the visitor\'s browser did not run JavaScript, so the security check could not run. It may be spam.', 'rocinante' ); ?></p>
        <?php endif; ?>
        <?php if ( 'skipped' === $mail['state'] ) : ?>
            <p class="description"><?php esc_html_e( 'Not emailed and no confirmation sent: held submissions are kept here only. Reply from the address above if it is genuine.', 'rocinante' ); ?></p>
        <?php endif; ?>
    <?php endif; ?>
    <?php
}

/**
 * Admin notices on the Submissions screens: the blocked totals; the active
 * bot-check provider has no keys (8.14.0: Turnstile or reCAPTCHA v3; none for
 * "none"); no recipient; PHP mail.
 */
function roci_submission_admin_notices() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

    if ( ! roci_forms_enabled() || ! $screen || 'roci_submission' !== $screen->post_type ) {
        return;
    }

    // 8.13.1: the blocked-attempt totals, one line above the list (list
    // screen only, once anything has been counted).
    if ( 'edit' === $screen->base ) {
        $blocked = roci_forms_blocked();

        if ( $blocked['since'] ) {
            // 8.15.0: "· Flagged n." (stored, held); a site-rule block
            // (roci_forms_verdict) is listed only once one has happened.
            $rule = $blocked['counts']['verdict_blocked']
                /* translators: %s: count. */
                ? sprintf( __( ', blocked by a site rule %s', 'rocinante' ), number_format_i18n( $blocked['counts']['verdict_blocked'] ) )
                : '';
            echo '<div class="notice notice-info inline"><p>' . esc_html( sprintf(
                /* translators: 1: date, 2–4: counts, 5: an optional ", blocked by a site rule n", 6: the flagged count. */
                __( 'Blocked since %1$s: honeypot %2$s, failed security check %3$s, rate limited %4$s%5$s · Flagged %6$s.', 'rocinante' ),
                wp_date( get_option( 'date_format' ), $blocked['since'] ),
                number_format_i18n( $blocked['counts']['honeypot'] ),
                number_format_i18n( $blocked['counts']['antibot_failed'] ),
                number_format_i18n( $blocked['counts']['rate_limited'] ),
                $rule,
                number_format_i18n( $blocked['counts']['flagged'] )
            ) )
                // 8.16.0: zero the totals and restart the date (nonced, manage_options).
                . ( roci_submissions_can() ? ' <a href="' . esc_url( roci_forms_reset_blocked_url() ) . '">' . esc_html__( 'Reset counters', 'rocinante' ) . '</a>' : '' )
                . '</p></div>';
        }
    }

    // 8.14.0: about the active provider; nothing when the site chose "none".
    $bot = roci_antibot();
    if ( 'turnstile' === $bot->id() && ! $bot->is_active() ) {
        echo '<div class="notice notice-warning"><p>' . esc_html__( 'Cloudflare Turnstile is not configured: forms are protected by a honeypot and a rate limit only. Add ROCI_TURNSTILE_SITE_KEY and ROCI_TURNSTILE_SECRET_KEY to wp-config.php.', 'rocinante' ) . '</p></div>';
    } elseif ( 'recaptcha_v3' === $bot->id() && ! $bot->is_active() ) {
        echo '<div class="notice notice-warning"><p>' . esc_html__( 'Google reCAPTCHA v3 is not configured: forms are protected by a honeypot and a rate limit only. Add ROCI_RECAPTCHA_SITE_KEY and ROCI_RECAPTCHA_SECRET_KEY to wp-config.php.', 'rocinante' ) . '</p></div>';
    }

    $missing = array();
    foreach ( roci_get_forms() as $form ) {
        if ( '' === roci_form_recipient_for( $form ) ) {
            $missing[] = $form['label'];
        }
    }

    if ( $missing ) {
        /* translators: %s: comma-separated form labels. */
        echo '<div class="notice notice-error"><p>' . esc_html( sprintf( __( 'No valid email to send these forms to: %s. Submissions are stored but not emailed. Set Theme Settings → Mail → Form notifications to.', 'rocinante' ), implode( ', ', $missing ) ) ) . '</p></div>';
    }

    // 8.1.0: say how mail leaves the site, unless El Rocinante's SMTP or a
    // known SMTP plugin is sending it.
    if ( function_exists( 'roci_mail_state' ) && 'off' === roci_mail_state() ) {
        echo '<div class="notice notice-warning"><p>' . esc_html__( 'Mail is sent by the server\'s default PHP mail, which often lands in spam. Add the ROCI_SMTP_* constants to wp-config.php (Theme Settings → Mail).', 'rocinante' ) . '</p></div>';
    }
}
add_action( 'admin_notices', 'roci_submission_admin_notices' );
