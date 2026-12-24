<?php
/**
 * Forms — privacy: retention, export, erase, policy guide text
 *
 * RETENTION: a daily WP-Cron event, roci_forms_cleanup, PERMANENTLY deletes
 * submissions older than Theme Settings → Integrations → Forms → "Delete
 * Submissions After" (default 730 days, decision D7; 0 keeps them forever).
 * Scheduled only while the module is on; cleared when it is off. On a
 * low-traffic site WP-Cron runs on visits, so a server cron calling
 * wp-cron.php is more punctual.
 *
 * EXPORT / ERASE: registered with WordPress's own privacy tools (Tools →
 * Export Personal Data / Erase Personal Data), matching submissions on the
 * email-role field (_roci_form_email). Erasing deletes the submission
 * outright — a message has no part worth keeping without its sender.
 *
 * POLICY TEXT: a suggested paragraph in Settings → Privacy → the policy
 * guide (wp_add_privacy_policy_content()), so each site's policy can say
 * what the forms store and which bot check runs.
 *
 * 1.1.0 (8.14.0) — the bot-check paragraph follows ROCI_ANTIBOT_PROVIDER:
 * Cloudflare Turnstile (unchanged), Google reCAPTCHA, or none.
 *
 * 1.2.0 (8.15.0) — an Akismet paragraph while Akismet is active with a key
 * (the akismet signal sends each submission to it).
 *
 * 1.3.0 (8.16.0) — the cleanup deletes spam rows after
 * roci_forms_spam_retention_days() (30, filterable), before the site's own
 * retention pass, which is unchanged for every other row; the policy text
 * says so while spam is kept for a shorter time.
 *
 * 1.3.2 (8.33.0) — the export prints a row's `display` when it has one.
 *
 * 1.3.3 (8.38.0) — the export shows an older drop-down answer as text too.
 *
 * 1.4.0 (8.41.0) — the export includes the notes on a submission (forms-tools.php).
 *
 * File:    inc/forms/forms-privacy.php
 * Version: 1.4.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_forms_schedule_cleanup()
 *
 * Keep the daily event in step with the opt-in.
 */
function roci_forms_schedule_cleanup() {
    $next = wp_next_scheduled( 'roci_forms_cleanup' );

    if ( roci_forms_enabled() && ! $next ) {
        wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'roci_forms_cleanup' );
    } elseif ( ! roci_forms_enabled() && $next ) {
        wp_clear_scheduled_hook( 'roci_forms_cleanup' );
    }
}
add_action( 'init', 'roci_forms_schedule_cleanup' );

/**
 * roci_forms_spam_retention_days()
 *
 * (8.16.0) Days a submission marked as spam is kept:
 * roci_forms_spam_retention_days( 30 ). 0 = keep spam (the site's own
 * retention below still applies to it).
 *
 * @return int
 */
function roci_forms_spam_retention_days() {
    return max( 0, (int) apply_filters( 'roci_forms_spam_retention_days', 30 ) );
}

/**
 * roci_forms_cleanup()
 *
 * Delete submissions past the retention period, 200 per run (the rest go on
 * the next run). 0 days = keep everything. 8.16.0: first, spam rows older than
 * roci_forms_spam_retention_days() (30), 200 per run; every other row is
 * untouched by that pass and keeps the site's retention.
 */
function roci_forms_cleanup() {
    if ( ! roci_forms_enabled() ) {
        return;
    }

    $spam_days = roci_forms_spam_retention_days();

    if ( $spam_days ) {
        $spam = get_posts( array(
            'post_type'        => 'roci_submission',
            'post_status'      => 'any',
            'numberposts'      => 200,
            'fields'           => 'ids',
            'suppress_filters' => true,
            'meta_query'       => array(
                array(
                    'key'   => '_roci_form_status',
                    'value' => 'spam',
                ),
            ),
            'date_query'       => array(
                array(
                    'before'    => gmdate( 'Y-m-d H:i:s', time() - $spam_days * DAY_IN_SECONDS ),
                    'column'    => 'post_date_gmt',
                    'inclusive' => true,
                ),
            ),
        ) );

        foreach ( $spam as $id ) {
            wp_delete_post( (int) $id, true );
        }
    }

    $days = roci_forms_retention_days();

    if ( 0 === $days ) {
        return;
    }

    $ids = get_posts( array(
        'post_type'        => 'roci_submission',
        'post_status'      => 'any',
        'numberposts'      => 200,
        'fields'           => 'ids',
        'suppress_filters' => true,
        'date_query'       => array(
            array(
                'before'    => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ),
                'column'    => 'post_date_gmt',
                'inclusive' => true,
            ),
        ),
    ) );

    foreach ( $ids as $id ) {
        wp_delete_post( (int) $id, true );
    }
}
add_action( 'roci_forms_cleanup', 'roci_forms_cleanup' );

/**
 * roci_forms_submissions_for_email()
 *
 * (internal) Submission IDs whose email-role field matches, one page.
 *
 * @param  string $email
 * @param  int    $page  1-based.
 * @return int[]
 */
function roci_forms_submissions_for_email( $email, $page = 1 ) {
    return array_map( 'intval', get_posts( array(
        'post_type'        => 'roci_submission',
        'post_status'      => 'any',
        'numberposts'      => 50,
        'paged'            => max( 1, (int) $page ),
        'fields'           => 'ids',
        'suppress_filters' => true,
        'meta_query'       => array(
            array(
                'key'   => '_roci_form_email',
                'value' => sanitize_email( $email ),
            ),
        ),
    ) ) );
}

/**
 * Register the exporter and the eraser (module on only).
 */
function roci_forms_register_exporter( $exporters ) {
    if ( roci_forms_enabled() ) {
        $exporters['roci-forms'] = array(
            'exporter_friendly_name' => __( 'Form submissions', 'rocinante' ),
            'callback'               => 'roci_forms_export_personal_data',
        );
    }

    return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'roci_forms_register_exporter' );

function roci_forms_register_eraser( $erasers ) {
    if ( roci_forms_enabled() ) {
        $erasers['roci-forms'] = array(
            'eraser_friendly_name' => __( 'Form submissions', 'rocinante' ),
            'callback'             => 'roci_forms_erase_personal_data',
        );
    }

    return $erasers;
}
add_filter( 'wp_privacy_personal_data_erasers', 'roci_forms_register_eraser' );

/**
 * The exporter: every submission sent with this email, as label → value.
 *
 * @param  string $email
 * @param  int    $page
 * @return array{data: array, done: bool}
 */
function roci_forms_export_personal_data( $email, $page = 1 ) {
    $ids  = roci_forms_submissions_for_email( $email, $page );
    $data = array();

    foreach ( $ids as $id ) {
        $values = get_post_meta( $id, '_roci_form_values', true );
        $form   = roci_submission_known_form( (string) get_post_meta( $id, '_roci_form_id', true ) );
        $items  = array(
            array( 'name' => __( 'Date', 'rocinante' ), 'value' => get_the_date( 'c', $id ) ),
            array( 'name' => __( 'Form', 'rocinante' ), 'value' => (string) get_post_meta( $id, '_roci_form_id', true ) ),
        );

        foreach ( is_array( $values ) ? $values : array() as $field => $row ) {
            $items[] = array(
                'name'  => isset( $row['label'] ) ? (string) $row['label'] : '',
                'value' => roci_submission_answer( $row, isset( $form['fields'][ $field ] ) ? $form['fields'][ $field ] : null ), // As it read: 8.33.0, 8.38.0
            );
        }

        foreach ( roci_submission_notes( $id ) as $note ) {
            $items[] = array(
                /* translators: %s: date. */
                'name'  => sprintf( __( 'Our note, %s', 'rocinante' ), wp_date( get_option( 'date_format' ), (int) $note['time'] ) ),
                'value' => (string) $note['text'],
            );
        }

        $data[] = array(
            'group_id'    => 'roci-forms',
            'group_label' => __( 'Form submissions', 'rocinante' ),
            'item_id'     => 'roci-submission-' . $id,
            'data'        => $items,
        );
    }

    return array(
        'data' => $data,
        'done' => count( $ids ) < 50,
    );
}

/**
 * The eraser: deletes every submission sent with this email. Always reads
 * page 1 — the rows it just deleted are gone, so the next batch moves up.
 *
 * @param  string $email
 * @param  int    $page  Unused (see above).
 * @return array{items_removed: bool, items_retained: bool, messages: string[], done: bool}
 */
function roci_forms_erase_personal_data( $email, $page = 1 ) {
    $ids     = roci_forms_submissions_for_email( $email, 1 );
    $removed = false;

    foreach ( $ids as $id ) {
        if ( wp_delete_post( $id, true ) ) {
            $removed = true;
        }
    }

    return array(
        'items_removed'  => $removed,
        'items_retained' => false,
        'messages'       => array(),
        'done'           => count( $ids ) < 50,
    );
}

/**
 * The suggested privacy-policy text (Settings → Privacy → policy guide).
 */
function roci_forms_privacy_policy_text() {
    if ( ! roci_forms_enabled() || ! function_exists( 'wp_add_privacy_policy_content' ) ) {
        return;
    }

    $days = roci_forms_retention_days();

    $text = '<p>' . esc_html__( 'When you send a form on this site, the details you enter (for example your name, email address and message) are stored on this website and emailed to us so we can reply. We do not store your IP address.', 'rocinante' ) . '</p>'
        . roci_forms_privacy_antibot_text()
        . roci_forms_privacy_akismet_text()
        . '<p>' . ( $days
            /* translators: %d: number of days. */
            ? esc_html( sprintf( __( 'Form submissions are deleted automatically after %d days, or sooner on request.', 'rocinante' ), $days ) )
            : esc_html__( 'Form submissions are kept until you ask us to delete them.', 'rocinante' ) )
        . roci_forms_privacy_spam_text( $days ) . '</p>';

    wp_add_privacy_policy_content( __( 'Forms (El Rocinante)', 'rocinante' ), wp_kses_post( $text ) );
}
add_action( 'admin_init', 'roci_forms_privacy_policy_text' );

/**
 * roci_forms_privacy_antibot_text()
 *
 * (internal, 8.14.0) The policy paragraph about the bot check, for the
 * provider selected by ROCI_ANTIBOT_PROVIDER: Turnstile's (unchanged),
 * reCAPTCHA v3's, or none for "none". Named by the selection, keys or not,
 * so the suggested policy matches what the site is set up to run.
 *
 * @return string HTML, escaped.
 */
function roci_forms_privacy_antibot_text() {
    switch ( roci_antibot_provider() ) {
        case 'none':
            return '';

        case 'recaptcha_v3':
            return '<p>' . esc_html__( 'Forms are protected by Google reCAPTCHA, which checks that a real person is sending them. To do this, Google processes technical information from your browser and your use of the page, under Google\'s Privacy Policy and Terms of Service.', 'rocinante' ) . '</p>';

        default:
            return '<p>' . esc_html__( 'Forms are protected by Cloudflare Turnstile, which checks that a real person is sending them. To do this, Cloudflare processes technical information from your browser.', 'rocinante' ) . '</p>';
    }
}

/**
 * roci_forms_privacy_spam_text()
 *
 * (internal, 8.16.0) " Messages marked as spam are deleted after {n} days."
 * when spam is kept for less time than everything else; '' otherwise.
 *
 * @param  int $days The site's retention (0 = forever).
 * @return string Escaped text with a leading space, or ''.
 */
function roci_forms_privacy_spam_text( $days ) {
    $spam = roci_forms_spam_retention_days();

    if ( ! $spam || ( $days && $spam >= $days ) ) {
        return '';
    }

    /* translators: %d: number of days. */
    return ' ' . esc_html( sprintf( _n( 'Messages marked as spam are deleted after %d day.', 'Messages marked as spam are deleted after %d days.', $spam, 'rocinante' ), $spam ) );
}

/**
 * roci_forms_privacy_akismet_text()
 *
 * (internal, 8.15.0) The policy paragraph about Akismet, only while Akismet
 * is active with a key and its signal is on (the forms then send it each
 * submission for a spam check — forms-verdict.php).
 *
 * @return string HTML, escaped.
 */
function roci_forms_privacy_akismet_text() {
    if ( ! roci_forms_akismet_available() || ! roci_forms_signal_on( 'akismet', '' ) ) {
        return '';
    }

    return '<p>' . esc_html__( 'Form submissions are checked for spam by Akismet, a service of Automattic. To do this, your name, email address, website, message, IP address and browser details are sent to Akismet, under Automattic\'s privacy policy.', 'rocinante' ) . '</p>';
}
