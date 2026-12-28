<?php
/**
 * Mail log — every email the site sends, and what became of it (v8.44.0)
 *
 * ALWAYS LOADED, like inc/mail/mail.php: no flag. It watches wp_mail(), so it
 * covers the forms module, WordPress itself and any plugin that sends through
 * it. The failures in it are shown by inc/mail/mail-failures.php (notice,
 * widget, wp roci mail-failures); the list is inc/mail/mail-log-screen.php.
 *
 * THE TABLE, {prefix}roci_mail_log, one row per RECIPIENT (to, cc and bcc):
 *   token       32 random hex characters, the same on every row of one email
 *   message_id  the Message-ID (mail.php sets it), without < >, once handed over
 *   type        roci_mail_log_types()
 *   recipient   the address only, lower case
 *   subject, result (roci_mail_log_results()), error
 *   submission  the form submission it belongs to, or 0
 *   sent_at     when the send began; event_at the last change; problem_at when
 *               it became a problem (0 = none). Unix times.
 * NEVER STORED: the message, its headers and attachments. The error and the
 * subject pass roci_mail_scrub() (no SMTP password, the login masked).
 *
 * A ROW'S LIFE: written as 'unfinished' on phpmailer_init, just before the
 * send, then 'sent' or 'failed'. A send that dies half way stays 'unfinished'.
 * With delivery reports on (inc/mail/mail-webhook.php) it then becomes
 * 'delivered', 'delayed', 'bounced', 'invalid', 'blocked', 'complaint' or 'error'.
 * When the server refuses only some recipients PHPMailer still delivers to the
 * others and reports a failure: only the refused ones are marked failed.
 *
 * THE TOKEN goes out in the X-Mailin-custom header, which Brevo hands back in
 * its webhook events. It says nothing about the person or the site; whether an
 * event is this site's own is whether the token is in this table. Another
 * plugin's own X-Mailin-custom is left alone.
 *
 * WHO SENT IT: a sender of the theme passes its type to
 * roci_mail_send_capturing(); anything else is 'wordpress'.
 *
 * CREATED with dbDelta on admin_init, on the first WP-CLI command and by the
 * daily event, whichever comes first (option roci_mail_log_db_version). Until
 * then failures go to the 8.32.0 option roci_mail_failures and are brought in
 * once the table exists. That option is kept for one release as a way back.
 *
 * KEPT: 90 days (filter roci_mail_log_retention_days) and at most
 * ROCI_MAIL_LOG_MAX rows, by the daily event roci_mail_log_prune.
 *
 * A PUSH CHANNEL can be added with the filter roci_mail_alert_channels: a list
 * of callables, each given the problem rows. None by default.
 *
 * WHAT IT CANNOT SEE: what a provider did after accepting the message, unless
 * delivery reports are on, and mail sent without wp_mail(). It needs WordPress 5.9 (wp_mail_succeeded).
 *
 * REMOVE WHAT IT STORED: drop the table; delete the options
 * roci_mail_log_db_version, roci_mail_log_imported, roci_mail_failures_cleared,
 * roci_mail_webhook_last.
 *
 * 1.1.0 (8.44.1) — the results a provider reports, in the totals when there are any.
 *
 * File:    inc/mail/mail-log.php
 * Version: 1.1.0
 * Updated: 2026-12-28
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** The table's schema version. Bump with any column change; dbDelta upgrades. */
const ROCI_MAIL_LOG_DB_VERSION = '1';

/** Rows kept, whatever their age. */
const ROCI_MAIL_LOG_MAX = 20000;


// ============================================================
// THE TABLE
// ============================================================

/** @return string The table's full name. */
function roci_mail_log_table() {
    global $wpdb;

    return $wpdb->prefix . 'roci_mail_log';
}

/**
 * roci_mail_log_ready()
 *
 * Whether the table is there, in this version. Everything asks this first.
 *
 * @return bool
 */
function roci_mail_log_ready() {
    return ROCI_MAIL_LOG_DB_VERSION === get_option( 'roci_mail_log_db_version' );
}

/** @return string The CREATE TABLE statement, in dbDelta's format. */
function roci_mail_log_schema() {
    global $wpdb;

    $table   = roci_mail_log_table();
    $collate = $wpdb->get_charset_collate();

    return "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  token varchar(32) NOT NULL DEFAULT '',
  message_id varchar(255) NOT NULL DEFAULT '',
  type varchar(20) NOT NULL DEFAULT 'wordpress',
  recipient varchar(254) NOT NULL DEFAULT '',
  subject varchar(255) NOT NULL DEFAULT '',
  result varchar(20) NOT NULL DEFAULT 'unfinished',
  error varchar(500) NOT NULL DEFAULT '',
  submission bigint(20) unsigned NOT NULL DEFAULT 0,
  sent_at bigint(20) unsigned NOT NULL DEFAULT 0,
  event_at bigint(20) unsigned NOT NULL DEFAULT 0,
  problem_at bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY token (token),
  KEY message_id (message_id(100)),
  KEY recipient (recipient(100)),
  KEY submission (submission),
  KEY sent_at (sent_at),
  KEY problem_at (problem_at)
) {$collate};";
}

/**
 * roci_mail_log_install()
 *
 * Create or upgrade the table, then bring in the old failures. The version is
 * saved only once the table is really there, so a failed attempt is repeated.
 */
function roci_mail_log_install() {
    global $wpdb;

    if ( ! roci_mail_log_ready() ) {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( roci_mail_log_schema() );

        $table = roci_mail_log_table();
        $found = (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

        if ( strtolower( $found ) !== strtolower( $table ) ) {
            return;
        }

        update_option( 'roci_mail_log_db_version', ROCI_MAIL_LOG_DB_VERSION );
    }

    roci_mail_log_import();
}
add_action( 'admin_init', 'roci_mail_log_install' );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
    add_action( 'wp_loaded', 'roci_mail_log_install' );
}

/**
 * roci_mail_log_import()
 *
 * (internal) The failures in the 8.32.0 option that are not in the table yet:
 * all of them once, and later any recorded there while the table was missing or
 * the site ran an older version. The option itself is not changed.
 */
function roci_mail_log_import() {
    $old  = roci_mail_failures_data();
    $done = (int) get_option( 'roci_mail_log_imported', 0 );

    if ( ! $old['items'] || $old['last_id'] <= $done ) {
        return;
    }

    update_option( 'roci_mail_log_imported', $old['last_id'], false ); // First, so two requests at once do not both do it.

    foreach ( array_reverse( $old['items'] ) as $item ) {
        if ( (int) $item['id'] <= $done ) {
            continue;
        }

        $to     = roci_mail_log_addresses( $item['to'] );
        $notice = __( 'the visitor', 'rocinante' ) === $item['to'];

        roci_mail_log_add( $to ? $to : array( $notice ? '' : $item['to'] ), array(
            'type'       => $notice ? 'notice' : 'wordpress',
            'subject'    => $item['subject'],
            'result'     => $notice ? 'not_sent' : 'failed',
            'error'      => $item['error'],
            'sent_at'    => (int) $item['time'],
            'event_at'   => (int) $item['time'],
            'problem_at' => (int) $item['time'],
        ) );
    }
}


// ============================================================
// WORDS
// ============================================================

/**
 * roci_mail_log_types()
 *
 * What an email was, as slug => label.
 *
 * @return array<string, string>
 */
function roci_mail_log_types() {
    return array(
        'notification' => __( 'Form notification', 'rocinante' ),
        'auto-reply'   => __( 'Auto-reply', 'rocinante' ),
        'held-alert'   => __( 'Held alert', 'rocinante' ),
        'resend'       => __( 'Sent again', 'rocinante' ),
        'test'         => __( 'Test', 'rocinante' ),
        'preview'      => __( 'Auto-reply preview', 'rocinante' ),
        'wordpress'    => __( 'WordPress or plugin', 'rocinante' ),
        'notice'       => __( 'Notice (not an email)', 'rocinante' ),
    );
}

/**
 * roci_mail_log_results()
 *
 * What became of it, as slug => array( label, light of roci_systems_light() ).
 *
 * @return array<string, string[]>
 */
function roci_mail_log_results() {
    return array(
        'sent'       => array( __( 'Sent', 'rocinante' ), 'ready' ),
        'failed'     => array( __( 'Failed', 'rocinante' ), 'attention' ),
        'not_sent'   => array( __( 'Not sent', 'rocinante' ), 'attention' ),
        'unfinished' => array( __( 'Unfinished', 'rocinante' ), 'attention' ),
        // Reported by the email service (mail-webhook.php).
        'delivered'  => array( __( 'Delivered', 'rocinante' ), 'ready' ),
        'delayed'    => array( __( 'Delayed', 'rocinante' ), 'off' ),
        'bounced'    => array( __( 'Bounced', 'rocinante' ), 'attention' ),
        'invalid'    => array( __( 'Invalid address', 'rocinante' ), 'attention' ),
        'blocked'    => array( __( 'Blocked', 'rocinante' ), 'attention' ),
        'complaint'  => array( __( 'Spam complaint', 'rocinante' ), 'attention' ),
        'error'      => array( __( 'Error', 'rocinante' ), 'attention' ),
    );
}

/** @return string A type's label, or the slug when it is unknown. */
function roci_mail_log_type_label( $type ) {
    $types = roci_mail_log_types();

    return isset( $types[ $type ] ) ? $types[ $type ] : (string) $type;
}

/** @return string A result's label, or the slug when it is unknown. */
function roci_mail_log_result_label( $result ) {
    $results = roci_mail_log_results();

    return isset( $results[ $result ] ) ? $results[ $result ][0] : (string) $result;
}

/** @return int Days a row is kept: roci_mail_log_retention_days, 90, at least 1. */
function roci_mail_log_days() {
    return max( 1, (int) apply_filters( 'roci_mail_log_retention_days', 90 ) );
}


// ============================================================
// WRITING
// ============================================================

/**
 * roci_mail_log_addresses()
 *
 * (internal) The addresses in a wp_mail() "to": a string or a list, with or
 * without names. Lower case, no address twice.
 *
 * @param  mixed $to
 * @return string[]
 */
function roci_mail_log_addresses( $to ) {
    $text = is_array( $to ) ? implode( ', ', array_filter( $to, 'is_scalar' ) ) : ( is_scalar( $to ) ? (string) $to : '' );

    preg_match_all( '/[^\s<>,;"\'()]+@[^\s<>,;"\'()]+/', $text, $m );

    return array_values( array_unique( array_map( 'strtolower', $m[0] ) ) );
}

/**
 * roci_mail_log_add()
 *
 * (internal) One row per address, all with the same token.
 *
 * @param  string[] $to  Addresses ('' = none).
 * @param  array    $row The other columns; a token is made when there is none.
 * @return array<int, string> Row id => address, for the rows that were written.
 */
function roci_mail_log_add( $to, $row ) {
    global $wpdb;

    $table = roci_mail_log_table();
    $row  += array(
        'token'      => bin2hex( random_bytes( 16 ) ),
        'message_id' => '',
        'type'       => 'wordpress',
        'subject'    => '',
        'result'     => 'unfinished',
        'error'      => '',
        'submission' => 0,
        'sent_at'    => time(),
        'event_at'   => 0,
        'problem_at' => 0,
    );

    $row['subject'] = roci_mail_log_text( 'subject', $row['subject'], 200 );
    $row['error']   = roci_mail_log_text( 'error', $row['error'], 300 );

    $ids   = array();
    $quiet = $wpdb->suppress_errors( true ); // A log that cannot be written must not print into a page.

    foreach ( $to as $address ) {
        $row['recipient'] = strtolower( roci_mail_log_text( 'recipient', $address, 254 ) );

        if ( $wpdb->insert( $table, $row ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $ids[ (int) $wpdb->insert_id ] = $row['recipient'];
        }
    }

    $wpdb->suppress_errors( $quiet );

    return $ids;
}

/**
 * roci_mail_log_text()
 *
 * (internal) A value for a text column: one plain line, no credentials, and
 * only characters the column can hold ($wpdb refuses the whole row otherwise).
 */
function roci_mail_log_text( $column, $text, $max ) {
    global $wpdb;

    $text = roci_mail_failures_clip( roci_mail_scrub( is_scalar( $text ) ? (string) $text : '' ), $max );

    if ( preg_match( '/[^\x00-\x7F]/', $text ) && method_exists( $wpdb, 'strip_invalid_text_for_column' ) ) {
        $safe = $wpdb->strip_invalid_text_for_column( roci_mail_log_table(), $column, $text );
        $text = is_string( $safe ) ? $safe : '';
    }

    return $text;
}

/**
 * roci_mail_log_update()
 *
 * (internal) Change rows by id.
 *
 * @param int[] $ids
 * @param array $data
 */
function roci_mail_log_update( $ids, $data ) {
    global $wpdb;

    foreach ( $ids as $id ) {
        $wpdb->update( roci_mail_log_table(), $data, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    }
}


// ============================================================
// WATCHING wp_mail()
// ============================================================

/**
 * roci_mail_log_context()
 *
 * (internal) What the next wp_mail() is: set by roci_mail_send_capturing(),
 * taken (and forgotten) by the send it was meant for.
 *
 * @param  array|null $log 'type' and 'submission'; null takes it.
 * @return array
 */
function roci_mail_log_context( $log = null ) {
    static $next = array();

    $was  = $next;
    $next = null === $log ? array() : (array) $log;

    return $was;
}

/**
 * roci_mail_log_sends()
 *
 * (internal) The sends under way, the newest last: one email can be sent from
 * inside another's hooks.
 *
 * @return array[] By reference. Each: log, subject, ids (row id => address), mailer.
 */
function &roci_mail_log_sends() {
    static $sends = array();

    return $sends;
}

/** On wp_mail, first: a send begins, before another plugin can send from here. */
function roci_mail_log_begin( $atts ) {
    if ( roci_mail_log_ready() ) {
        $sends   = &roci_mail_log_sends();
        $sends[] = array( 'log' => roci_mail_log_context(), 'subject' => '', 'ids' => array(), 'mailer' => null );
    }

    return $atts;
}
add_filter( 'wp_mail', 'roci_mail_log_begin', PHP_INT_MIN );

/** On wp_mail, last: its final subject, to know it by when it ends. */
function roci_mail_log_begun( $atts ) {
    $sends = &roci_mail_log_sends();

    if ( $sends ) {
        $sends[ count( $sends ) - 1 ]['subject'] = isset( $atts['subject'] ) ? (string) $atts['subject'] : '';
    }

    return $atts;
}
add_filter( 'wp_mail', 'roci_mail_log_begun', PHP_INT_MAX );

/** On pre_wp_mail, last: another plugin took the message, so WordPress stops here. */
function roci_mail_log_taken( $return ) {
    $sends = &roci_mail_log_sends();
    $last  = end( $sends );

    if ( null !== $return && $last && ! $last['ids'] ) {
        array_pop( $sends );
    }

    return $return;
}
add_filter( 'pre_wp_mail', 'roci_mail_log_taken', PHP_INT_MAX );

/**
 * roci_mail_log_start()
 *
 * On phpmailer_init, last: the rows, as 'unfinished', and the token header.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer
 */
function roci_mail_log_start( $phpmailer ) {
    $sends = &roci_mail_log_sends();
    $at    = count( $sends ) - 1;

    if ( $at < 0 || $sends[ $at ]['ids'] ) {
        return; // Not a wp_mail() we saw begin.
    }

    $to = array();
    foreach ( array( 'getToAddresses', 'getCcAddresses', 'getBccAddresses' ) as $list ) {
        foreach ( $phpmailer->$list() as $address ) {
            $to[] = strtolower( (string) $address[0] );
        }
    }

    if ( ! $to ) {
        return; // PHPMailer is about to refuse it: logged as a failure then.
    }

    $token                   = bin2hex( random_bytes( 16 ) );
    $sends[ $at ]['mailer']  = $phpmailer;
    $sends[ $at ]['ids']     = roci_mail_log_add( array_unique( $to ), array(
        'token'      => $token,
        'subject'    => $phpmailer->Subject,
    ) + roci_mail_log_columns( $sends[ $at ]['log'] ) );

    if ( ! $sends[ $at ]['ids'] ) {
        return;
    }

    foreach ( $phpmailer->getCustomHeaders() as $header ) {
        if ( 'x-mailin-custom' === strtolower( trim( (string) $header[0] ) ) ) {
            return;
        }
    }

    $phpmailer->addCustomHeader( 'X-Mailin-custom', $token );
}
add_action( 'phpmailer_init', 'roci_mail_log_start', PHP_INT_MAX );

/** (internal) The type and submission columns of a sender's $log. */
function roci_mail_log_columns( $log ) {
    return array(
        'type'       => isset( $log['type'], roci_mail_log_types()[ $log['type'] ] ) ? $log['type'] : 'wordpress',
        'submission' => isset( $log['submission'] ) ? max( 0, (int) $log['submission'] ) : 0,
    );
}

/**
 * roci_mail_log_end()
 *
 * (internal) The send that just ended, taken off the list: the newest with
 * this subject. One that died before it stays 'unfinished'.
 *
 * @param  array $mail What wp_mail() reported: to, subject…
 * @return array
 */
function roci_mail_log_end( $mail ) {
    $sends   = &roci_mail_log_sends();
    $subject = isset( $mail['subject'] ) ? (string) $mail['subject'] : '';

    for ( $i = count( $sends ) - 1; $i >= 0; $i-- ) {
        if ( $subject === $sends[ $i ]['subject'] ) {
            $send  = $sends[ $i ];
            $sends = array_slice( $sends, 0, $i );
            return $send;
        }
    }

    return array( 'log' => roci_mail_log_context(), 'ids' => array(), 'mailer' => null );
}

/**
 * roci_mail_log_sent()
 *
 * On wp_mail_succeeded: the message was handed over.
 *
 * @param array $mail to, subject…
 */
function roci_mail_log_sent( $mail ) {
    if ( ! roci_mail_log_ready() ) {
        return;
    }

    $mail = is_array( $mail ) ? $mail : array();
    $send = roci_mail_log_end( $mail );
    $done = array( 'result' => 'sent', 'event_at' => time(), 'message_id' => roci_mail_log_message_id( $send['mailer'] ) );

    if ( $send['ids'] ) {
        roci_mail_log_update( array_keys( $send['ids'] ), $done );
        return;
    }

    // A plugin sent it without PHPMailer, and said so.
    roci_mail_log_add( roci_mail_log_addresses( isset( $mail['to'] ) ? $mail['to'] : '' ), $done + array(
        'subject' => isset( $mail['subject'] ) ? $mail['subject'] : '',
    ) + roci_mail_log_columns( $send['log'] ) );
}
add_action( 'wp_mail_succeeded', 'roci_mail_log_sent' );

/** (internal) The Message-ID PHPMailer gave the last message, without < >. */
function roci_mail_log_message_id( $mailer ) {
    $id = is_object( $mailer ) && method_exists( $mailer, 'getLastMessageID' ) ? (string) $mailer->getLastMessageID() : '';

    return substr( trim( $id, "<> \r\n\t" ), 0, 255 );
}

/**
 * roci_mail_log_failed()
 *
 * The message was not handed over, or not to everybody. Called by
 * roci_mail_failures_record(), which is on wp_mail_failed.
 *
 * @param  WP_Error $error
 * @return bool     False: nothing could be written.
 */
function roci_mail_log_failed( $error ) {
    $info = method_exists( $error, 'get_error_data' ) ? $error->get_error_data() : array();
    $info = is_array( $info ) ? $info : array();
    $text = (string) $error->get_error_message();
    $now  = time();
    $bad  = array( 'result' => 'failed', 'event_at' => $now, 'problem_at' => $now );

    // Our own note, not an email: no send ended.
    if ( method_exists( $error, 'get_error_code' ) && 'roci_autoreply_empty' === $error->get_error_code() ) {
        $ids = roci_mail_log_add( array( '' ), array(
            'type'       => 'notice',
            'subject'    => isset( $info['subject'] ) ? $info['subject'] : '',
            'result'     => 'not_sent',
            'error'      => $text,
            'submission' => isset( $info['submission'] ) ? (int) $info['submission'] : 0,
        ) + $bad );

        roci_mail_log_alert( array_keys( $ids ) );
        return (bool) $ids;
    }

    $send = roci_mail_log_end( $info );

    if ( ! $send['ids'] ) {
        // It failed before PHPMailer started, or another plugin reported it.
        $raw = isset( $info['to'] ) ? $info['to'] : '';
        $to  = roci_mail_log_addresses( $raw );
        $ids = roci_mail_log_add( $to ? $to : array( is_array( $raw ) ? implode( ', ', array_filter( $raw, 'is_scalar' ) ) : $raw ), $bad + array(
            'subject' => isset( $info['subject'] ) ? $info['subject'] : '',
            'error'   => $text,
        ) + roci_mail_log_columns( $send['log'] ) );

        roci_mail_log_alert( array_keys( $ids ) );
        return (bool) $ids;
    }

    // 1 is PHPMailer's STOP_CONTINUE: some recipients were refused, and the
    // message went to any that were not. Every other error stopped the send.
    $code    = isset( $info['phpmailer_exception_code'] ) ? (int) $info['phpmailer_exception_code'] : 0;
    $refused = 1 === $code ? roci_mail_log_refused( $text, $send['ids'] ) : array();
    $failed  = array();

    foreach ( $send['ids'] as $id => $address ) {
        if ( $refused && ! isset( $refused[ $address ] ) ) {
            roci_mail_log_update( array( $id ), array( 'result' => 'sent', 'event_at' => $now, 'message_id' => roci_mail_log_message_id( $send['mailer'] ) ) );
            continue;
        }

        $failed[] = $id;
        roci_mail_log_update( array( $id ), $bad + array( 'error' => roci_mail_log_text( 'error', $refused ? $refused[ $address ] : $text, 300 ) ) );
    }

    roci_mail_log_alert( $failed );

    return true;
}

/**
 * roci_mail_log_refused()
 *
 * (internal) Which of these addresses a "recipients failed" error names, and
 * what the server said about each. PHPMailer writes "address: reply" one after
 * the other, with nothing in between.
 *
 * @param  string   $error
 * @param  string[] $addresses
 * @return array<string, string> Address => reply.
 */
function roci_mail_log_refused( $error, $addresses ) {
    usort( $addresses, function ( $a, $b ) {
        return strlen( $b ) - strlen( $a ); // So "ana@…" is not found inside "mariana@…".
    } );

    $names = implode( '|', array_map( function ( $address ) {
        return preg_quote( $address, '/' );
    }, $addresses ) );

    $parts = preg_split( '/(' . $names . '): /i', $error, -1, PREG_SPLIT_DELIM_CAPTURE );
    $out   = array();

    for ( $i = 1; is_array( $parts ) && $i + 1 < count( $parts ); $i += 2 ) {
        $out[ strtolower( $parts[ $i ] ) ] = trim( $parts[ $i + 1 ] );
    }

    return $out;
}

/**
 * roci_mail_log_alert()
 *
 * (internal) Hand new problems to the channels a site added with
 * roci_mail_alert_channels( array() ): callables that take the rows
 * (roci_mail_log_rows()). None by default. A channel's own failed email does
 * not call the channels again.
 *
 * @param int[] $ids
 */
function roci_mail_log_alert( $ids ) {
    static $busy = false;

    if ( $busy || ! $ids ) {
        return;
    }

    $channels = array_filter( (array) apply_filters( 'roci_mail_alert_channels', array() ), 'is_callable' );

    if ( ! $channels ) {
        return;
    }

    $busy = true;
    try {
        $rows = roci_mail_log_rows( array( 'ids' => $ids ) );
        foreach ( $channels as $channel ) {
            call_user_func( $channel, $rows );
        }
    } finally {
        $busy = false;
    }
}


// ============================================================
// READING
// ============================================================

/**
 * roci_mail_log_where()
 *
 * (internal) The WHERE clause, prepared.
 *
 * @param  array $f Any of: type; result (a slug, or 'problem' for every row
 *                  that is one); since, until (Unix, inclusive); problems_after
 *                  (Unix); search (address or subject); submission; ids.
 * @return string
 */
function roci_mail_log_where( $f ) {
    global $wpdb;

    $sql = 'WHERE 1=1';

    if ( ! empty( $f['type'] ) ) {
        $sql .= $wpdb->prepare( ' AND type = %s', $f['type'] );
    }
    if ( ! empty( $f['result'] ) ) {
        $sql .= 'problem' === $f['result'] ? ' AND problem_at > 0' : $wpdb->prepare( ' AND result = %s', $f['result'] );
    }
    if ( ! empty( $f['since'] ) ) {
        $sql .= $wpdb->prepare( ' AND sent_at >= %d', $f['since'] );
    }
    if ( ! empty( $f['until'] ) ) {
        $sql .= $wpdb->prepare( ' AND sent_at <= %d', $f['until'] );
    }
    if ( isset( $f['problems_after'] ) ) {
        $sql .= $wpdb->prepare( ' AND problem_at > %d', $f['problems_after'] );
    }
    if ( isset( $f['search'] ) && '' !== $f['search'] ) {
        $like = '%' . $wpdb->esc_like( $f['search'] ) . '%';
        $sql .= $wpdb->prepare( ' AND ( recipient LIKE %s OR subject LIKE %s )', $like, $like );
    }
    if ( ! empty( $f['submission'] ) ) {
        $sql .= $wpdb->prepare( ' AND submission = %d', $f['submission'] );
    }
    if ( isset( $f['ids'] ) ) {
        $sql .= ' AND id IN (' . implode( ',', array_map( 'intval', $f['ids'] ? $f['ids'] : array( 0 ) ) ) . ')';
    }

    return $sql;
}

/**
 * roci_mail_log_rows()
 *
 * @param  array  $f      roci_mail_log_where()
 * @param  int    $limit
 * @param  int    $offset
 * @param  string $by     'sent_at' or 'problem_at', newest first.
 * @return array[] The columns, numbers as int.
 */
function roci_mail_log_rows( $f = array(), $limit = 100, $offset = 0, $by = 'sent_at' ) {
    global $wpdb;

    if ( ! roci_mail_log_ready() ) {
        return array();
    }

    $table = roci_mail_log_table();
    $by    = 'problem_at' === $by ? 'problem_at' : 'sent_at';
    $rows  = $wpdb->get_results( "SELECT * FROM {$table} " . roci_mail_log_where( $f ) . " ORDER BY {$by} DESC, id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, ARRAY_A ); // phpcs:ignore WordPress.DB

    return array_map( function ( $row ) {
        foreach ( array( 'id', 'submission', 'sent_at', 'event_at', 'problem_at' ) as $key ) {
            $row[ $key ] = (int) $row[ $key ];
        }
        return $row;
    }, is_array( $rows ) ? $rows : array() );
}

/**
 * roci_mail_log_count()
 *
 * @param  array $f roci_mail_log_where()
 * @return int
 */
function roci_mail_log_count( $f = array() ) {
    global $wpdb;

    if ( ! roci_mail_log_ready() ) {
        return 0;
    }

    $table = roci_mail_log_table();

    return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} " . roci_mail_log_where( $f ) ); // phpcs:ignore WordPress.DB
}

/**
 * roci_mail_log_summary()
 *
 * One line of totals, for wp roci mail-status and the screen.
 *
 * @return string
 */
function roci_mail_log_summary() {
    global $wpdb;

    if ( ! roci_mail_log_ready() ) {
        return __( 'Mail log: not set up yet. It starts when an administrator next opens wp-admin.', 'rocinante' );
    }

    $table = roci_mail_log_table();
    $found = $wpdb->get_results( "SELECT result, COUNT(*) AS n FROM {$table} WHERE type <> 'notice' GROUP BY result", ARRAY_A ); // phpcs:ignore WordPress.DB
    $count = array();

    foreach ( is_array( $found ) ? $found : array() as $row ) {
        $count[ $row['result'] ] = (int) $row['n'];
    }

    $parts = array();
    foreach ( array_keys( array( 'sent' => 0, 'failed' => 0, 'unfinished' => 0 ) + roci_mail_log_results() ) as $result ) {
        if ( isset( $count[ $result ] ) || in_array( $result, array( 'sent', 'failed', 'unfinished' ), true ) ) {
            $parts[] = roci_mail_log_result_label( $result ) . ': ' . number_format_i18n( isset( $count[ $result ] ) ? $count[ $result ] : 0 );
        }
    }

    /* translators: 1: number of days, 2: the totals, e.g. "Sent: 40, Failed: 1". */
    return sprintf( __( 'Mail log, last %1$d days, one per recipient. %2$s.', 'rocinante' ), roci_mail_log_days(), implode( ', ', $parts ) );
}


// ============================================================
// CLEANUP
// ============================================================

/** On init: the daily event. */
function roci_mail_log_schedule() {
    if ( ! wp_next_scheduled( 'roci_mail_log_prune' ) ) {
        wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'roci_mail_log_prune' );
    }
}
add_action( 'init', 'roci_mail_log_schedule' );

/**
 * roci_mail_log_prune()
 *
 * Daily: rows past the retention, then the oldest above ROCI_MAIL_LOG_MAX.
 */
function roci_mail_log_prune() {
    global $wpdb;

    roci_mail_log_install(); // A site nobody logs in to gets its table here.

    if ( ! roci_mail_log_ready() ) {
        return;
    }

    $table = roci_mail_log_table();

    // phpcs:disable WordPress.DB
    $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE sent_at < %d", time() - roci_mail_log_days() * DAY_IN_SECONDS ) );

    $over = (int) $wpdb->get_var( "SELECT id FROM {$table} ORDER BY id DESC LIMIT 1 OFFSET " . (int) ROCI_MAIL_LOG_MAX );
    if ( $over ) {
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id <= %d", $over ) );
    }
    // phpcs:enable
}
add_action( 'roci_mail_log_prune', 'roci_mail_log_prune' );


// ============================================================
// PERSONAL DATA
// ============================================================

/**
 * roci_mail_log_person_where()
 *
 * (internal) The rows about one person: sent to them, or about a submission
 * they made (the notification's subject can hold their name).
 *
 * @param  string $email
 * @return string Prepared, or '' without an address.
 */
function roci_mail_log_person_where( $email ) {
    global $wpdb;

    $email = strtolower( trim( (string) $email ) );

    if ( '' === $email ) {
        return '';
    }

    return $wpdb->prepare(
        "WHERE recipient = %s OR ( submission > 0 AND submission IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_roci_form_email' AND LOWER(meta_value) = %s ) )", // phpcs:ignore WordPress.DB.PreparedSQL
        $email,
        $email
    );
}

/**
 * roci_mail_log_person_rows()
 *
 * (internal) Those rows, one page of 100.
 *
 * @param  string $email
 * @param  int    $page 1-based.
 * @return array[]
 */
function roci_mail_log_person_rows( $email, $page = 1 ) {
    global $wpdb;

    $where = roci_mail_log_ready() ? roci_mail_log_person_where( $email ) : '';

    if ( '' === $where ) {
        return array();
    }

    $table = roci_mail_log_table();
    $rows  = $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY id LIMIT 100 OFFSET " . ( max( 1, (int) $page ) - 1 ) * 100, ARRAY_A ); // phpcs:ignore WordPress.DB

    return is_array( $rows ) ? $rows : array();
}

/**
 * roci_mail_log_person_erase()
 *
 * (internal) Delete those rows.
 *
 * @param  string $email
 * @return int    How many.
 */
function roci_mail_log_person_erase( $email ) {
    global $wpdb;

    $where = roci_mail_log_ready() ? roci_mail_log_person_where( $email ) : '';

    return '' === $where ? 0 : (int) $wpdb->query( 'DELETE FROM ' . roci_mail_log_table() . ' ' . $where ); // phpcs:ignore WordPress.DB
}

/**
 * On deleted_post: a submission takes its rows with it.
 *
 * @param int          $post_id
 * @param WP_Post|null $post
 */
function roci_mail_log_submission_deleted( $post_id, $post = null ) {
    global $wpdb;

    if ( is_object( $post ) && 'roci_submission' === $post->post_type && roci_mail_log_ready() ) {
        $wpdb->delete( roci_mail_log_table(), array( 'submission' => (int) $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    }
}
add_action( 'deleted_post', 'roci_mail_log_submission_deleted', 10, 2 );


// ============================================================
// WP-CLI
// ============================================================

/**
 * `wp roci mail-log [--type=] [--result=] [--since=] [--search=] [--format=<table|json>]`
 *
 * Read only. The table shows the newest 100 and says so; JSON has every row.
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_mail_log_cli( $args, $assoc_args ) {
    $f = array(
        'type'   => isset( $assoc_args['type'] ) ? (string) $assoc_args['type'] : '',
        'result' => isset( $assoc_args['result'] ) ? (string) $assoc_args['result'] : '',
        'search' => isset( $assoc_args['search'] ) ? trim( (string) $assoc_args['search'] ) : '',
    );

    $known = array(
        'type'   => array_keys( roci_mail_log_types() ),
        'result' => array_merge( array( 'problem' ), array_keys( roci_mail_log_results() ) ),
    );

    foreach ( $known as $key => $slugs ) {
        if ( '' !== $f[ $key ] && ! in_array( $f[ $key ], $slugs, true ) ) {
            /* translators: 1: the option's name, 2: the values it takes. */
            WP_CLI::error( sprintf( __( '--%1$s takes one of: %2$s', 'rocinante' ), $key, implode( ', ', $slugs ) ) );
            return;
        }
    }

    if ( isset( $assoc_args['since'] ) ) {
        $since = date_create_immutable( (string) $assoc_args['since'], wp_timezone() );

        if ( ! $since || $since->getTimestamp() > time() ) {
            WP_CLI::error( __( '--since takes a date in the past, e.g. 2026-12-01 or "7 days ago".', 'rocinante' ) );
            return;
        }

        $f['since'] = $since->getTimestamp();
    }

    $json  = isset( $assoc_args['format'] ) && 'json' === $assoc_args['format'];
    $total = roci_mail_log_count( $f );
    $rows  = array_map( function ( $row ) {
        return array(
            'time'       => roci_mail_failures_time( $row['sent_at'] ),
            'type'       => $row['type'],
            'to'         => $row['recipient'],
            'subject'    => $row['subject'],
            'result'     => $row['result'],
            'error'      => $row['error'],
            'submission' => $row['submission'] ? $row['submission'] : '',
            'message_id' => $row['message_id'],
        );
    }, roci_mail_log_rows( $f, $json ? max( 1, $total ) : 100 ) );

    if ( ! $json ) {
        WP_CLI::log( roci_mail_log_summary() );

        if ( ! $rows ) {
            WP_CLI::log( __( 'No emails match.', 'rocinante' ) );
            return;
        }
        if ( $total > count( $rows ) ) {
            /* translators: 1: number shown, 2: number found. */
            WP_CLI::log( sprintf( __( 'The newest %1$d of %2$d. Narrow it with --since, or use --format=json for all of them.', 'rocinante' ), count( $rows ), $total ) );
        }
    }

    $columns = array( 'time', 'type', 'to', 'subject', 'result', 'error', 'submission' );

    WP_CLI\Utils\format_items( $json ? 'json' : 'table', $rows, $json ? array_merge( $columns, array( 'message_id' ) ) : $columns );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
    WP_CLI::add_command( 'roci mail-log', 'roci_mail_log_cli', array(
        'shortdesc' => 'Every email the site sent: time, type, recipient, subject, result.',
        'synopsis'  => array(
            array( 'type' => 'assoc', 'name' => 'type', 'optional' => true, 'description' => 'notification, auto-reply, held-alert, resend, test, preview, wordpress or notice.' ),
            array( 'type' => 'assoc', 'name' => 'result', 'optional' => true, 'description' => 'sent, failed, not_sent, unfinished, delivered, delayed, bounced, invalid, blocked, complaint, error, or problem for every problem.' ),
            array( 'type' => 'assoc', 'name' => 'since', 'optional' => true, 'description' => 'A date, e.g. 2026-12-01 or "7 days ago".' ),
            array( 'type' => 'assoc', 'name' => 'search', 'optional' => true, 'description' => 'Part of an address or a subject.' ),
            array( 'type' => 'assoc', 'name' => 'format', 'optional' => true, 'default' => 'table', 'options' => array( 'table', 'json' ) ),
        ),
    ) );
}
