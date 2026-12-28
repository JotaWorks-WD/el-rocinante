<?php
/**
 * Mail webhook — the email service reports what became of a message (v8.44.1)
 *
 * Brevo calls POST /wp-json/roci/v1/mail-events when a message is delivered,
 * delayed, bounced, blocked or marked as spam, and the message's row in the
 * mail log (inc/mail/mail-log.php) is changed to match. Set-up: the README,
 * "Delivery reports from Brevo".
 *
 * ON ONLY with ROCI_MAIL_WEBHOOK_SECRET in wp-config.php, 32 characters or
 * more. Without it (or with a shorter one) the route does not exist.
 *
 * WHO MAY CALL: "Authorization: Bearer <secret>", or ?key=<secret>. ⚠ The
 * second is weaker: web servers write addresses to their logs. Use it only when
 * the header cannot be sent. Brevo does not sign its calls. The secret is never
 * logged, stored or printed.
 *
 * REPLIES. Brevo tries again only after a timeout or a 429:
 *   200  taken, or ignored on purpose (not this site's, or another event)
 *   401  no secret, or a wrong one: answered before the table is read
 *   413  more than ROCI_MAIL_WEBHOOK_MAX_BYTES
 *   429  too many in a minute, or the table cannot be read or written now
 *
 * WHOSE EVENT. Several sites can share one Brevo account, and then each gets
 * the others' events too. One is this site's own only when a row has its
 * recipient and its token (X-Mailin-custom) or, failing that, its Message-ID.
 * Anything else is ignored and leaves nothing behind.
 *
 * ORDER. Brevo gives its events no id, and they can arrive twice or late, so
 * the change is decided by roci_mail_webhook_change(): the same event again
 * changes nothing, and a late one never undoes a later result.
 *
 * STORED: the result, the reason (one line, other people's addresses taken out)
 * and the event's time. NEVER: the event itself, its subject or mirror_link,
 * which is a web copy of the email.
 * The option roci_mail_webhook_last is when the last event of ours arrived.
 *
 * File:    inc/mail/mail-webhook.php
 * Version: 1.0.0
 * Updated: 2026-12-28
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** The largest event read. A real one is one or two kilobytes. */
const ROCI_MAIL_WEBHOOK_MAX_BYTES = 65536;

/** Events taken in a minute, other sites' included. */
const ROCI_MAIL_WEBHOOK_PER_MINUTE = 600;


// ============================================================
// SET-UP
// ============================================================

/** (internal) The secret, or '' when there is none long enough. Never print it. */
function roci_mail_webhook_secret() {
    $secret = defined( 'ROCI_MAIL_WEBHOOK_SECRET' ) ? ROCI_MAIL_WEBHOOK_SECRET : '';

    return is_string( $secret ) && strlen( $secret ) >= 32 ? $secret : '';
}

/** @return string The address to give Brevo, without the secret. Unescaped. */
function roci_mail_webhook_url() {
    return rest_url( 'roci/v1/mail-events' );
}

/** @return int When the last event about this site's mail arrived (Unix), or 0. */
function roci_mail_webhook_last() {
    return (int) get_option( 'roci_mail_webhook_last', 0 );
}

/**
 * roci_mail_webhook_summary()
 *
 * One line for wp roci mail-status.
 *
 * @return string
 */
function roci_mail_webhook_summary() {
    if ( '' === roci_mail_webhook_secret() ) {
        return __( 'Delivery reports: not used (ROCI_MAIL_WEBHOOK_SECRET is not set, or is shorter than 32 characters).', 'rocinante' );
    }

    $last = roci_mail_webhook_last();

    return $last
        /* translators: %s: date and time. */
        ? sprintf( __( 'Delivery reports: last event %s.', 'rocinante' ), roci_mail_failures_time( $last ) )
        : __( 'Delivery reports: no event yet. Set up the webhook in Brevo.', 'rocinante' );
}

/** On rest_api_init: the route, only with a secret, and not in the public index. */
function roci_mail_webhook_register() {
    if ( '' === roci_mail_webhook_secret() ) {
        return;
    }

    register_rest_route( 'roci/v1', '/mail-events', array(
        'methods'             => 'POST',
        'callback'            => 'roci_mail_webhook_receive',
        'permission_callback' => 'roci_mail_webhook_allowed',
        'show_in_index'       => false,
    ) );
}
add_action( 'rest_api_init', 'roci_mail_webhook_register' );


// ============================================================
// ONE CALL
// ============================================================

/**
 * roci_mail_webhook_allowed()
 *
 * The permission callback. Reads nothing from the database.
 *
 * @param  WP_REST_Request $request
 * @return true|WP_Error
 */
function roci_mail_webhook_allowed( $request ) {
    $secret = roci_mail_webhook_secret();
    $query  = $request->get_query_params();
    $given  = array( isset( $query['key'] ) && is_string( $query['key'] ) ? $query['key'] : '' );

    if ( preg_match( '/^Bearer\s+(\S+)\s*$/i', (string) $request->get_header( 'authorization' ), $m ) ) {
        $given[] = $m[1];
    }

    foreach ( $given as $value ) {
        if ( '' !== $secret && hash_equals( $secret, $value ) ) {
            return true;
        }
    }

    return new WP_Error( 'roci_mail_events_auth', __( 'Not allowed.', 'rocinante' ), array( 'status' => 401 ) );
}

/**
 * roci_mail_webhook_receive()
 *
 * @param  WP_REST_Request $request
 * @return WP_REST_Response
 */
function roci_mail_webhook_receive( $request ) {
    nocache_headers();

    $body = (string) $request->get_body();

    if ( strlen( $body ) > ROCI_MAIL_WEBHOOK_MAX_BYTES ) {
        return new WP_REST_Response( array( 'result' => 'too_large' ), 413 );
    }

    try {
        $done = roci_mail_webhook_over_limit() ? 'later' : roci_mail_webhook_event( json_decode( $body, true, 16 ) );
    } catch ( Throwable $e ) {
        $done = 'later'; // Not a 500: Brevo would drop the event.
    }

    return new WP_REST_Response( array( 'result' => $done ), 'later' === $done ? 429 : 200 );
}

/** (internal) Count this call; true when the minute is full. */
function roci_mail_webhook_over_limit() {
    $minute = (int) floor( time() / MINUTE_IN_SECONDS );
    $seen   = get_transient( 'roci_mail_webhook_rate' );
    $n      = is_array( $seen ) && isset( $seen[0], $seen[1] ) && $minute === (int) $seen[0] ? (int) $seen[1] : 0;

    if ( $n >= ROCI_MAIL_WEBHOOK_PER_MINUTE ) {
        return true;
    }

    set_transient( 'roci_mail_webhook_rate', array( $minute, $n + 1 ), 2 * MINUTE_IN_SECONDS );

    return false;
}


// ============================================================
// ONE EVENT
// ============================================================

/**
 * roci_mail_webhook_event()
 *
 * (internal) Take one event.
 *
 * @param  mixed $event The decoded body.
 * @return string updated | unchanged | ignored | later (try again)
 */
function roci_mail_webhook_event( $event ) {
    global $wpdb;

    $event  = is_array( $event ) ? array_change_key_case( $event ) : array();
    $text   = function ( $key ) use ( $event ) {
        return isset( $event[ $key ] ) && is_scalar( $event[ $key ] ) ? trim( (string) $event[ $key ] ) : '';
    };
    $result = roci_mail_webhook_result( strtolower( $text( 'event' ) ), $text( 'reason' ) );

    if ( '' === $result ) {
        return 'ignored';
    }
    if ( ! roci_mail_log_ready() ) {
        return 'later';
    }

    $now   = time();
    $at    = (int) $text( 'ts_event' );
    $at    = $at > 0 && $at <= $now ? $at : $now;
    $quiet = $wpdb->suppress_errors( true );

    try {
        // Two events about one row can arrive together, so the row is changed
        // only if it is still as it was read, and read again when it is not.
        for ( $try = 0; $try < 3; $try++ ) {
            $row = roci_mail_webhook_row( $text( 'x-mailin-custom' ), trim( $text( 'message-id' ), '<> ' ), strtolower( $text( 'email' ) ) );

            if ( null === $row ) {
                return 'later';
            }
            if ( ! $row ) {
                return 'ignored';
            }

            $change = roci_mail_webhook_change( $row, $result, $at, $now );
            $wrote  = 0;

            if ( $change ) {
                $change['error'] = in_array( $result, array( 'sent', 'delivered' ), true ) ? '' : roci_mail_webhook_reason( $text( 'reason' ), $row['recipient'] );
                $wrote           = $wpdb->update( roci_mail_log_table(), $change, array( 'id' => (int) $row['id'], 'result' => $row['result'], 'event_at' => (int) $row['event_at'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            }

            if ( false === $wrote ) {
                return 'later';
            }
            if ( $change && ! $wrote ) {
                continue;
            }

            update_option( 'roci_mail_webhook_last', $now, false );

            if ( $change && $change['problem_at'] && ! (int) $row['problem_at'] ) {
                roci_mail_log_alert( array( (int) $row['id'] ) );
            }

            return $change ? 'updated' : 'unchanged';
        }
    } finally {
        $wpdb->suppress_errors( $quiet );
    }

    return 'later';
}

/**
 * roci_mail_webhook_result()
 *
 * (internal) An event's result, a slug of roci_mail_log_results(), or '' for one
 * we do not follow. Brevo reports a dead address as a soft bounce, so a soft
 * bounce or a delay whose reason starts with a permanent (5xx) code is a bounce.
 *
 * @param  string $event
 * @param  string $reason
 * @return string
 */
function roci_mail_webhook_result( $event, $reason ) {
    $results = array(
        'request'       => 'sent',
        'delivered'     => 'delivered',
        'soft_bounce'   => 'delayed',
        'deferred'      => 'delayed',
        'hard_bounce'   => 'bounced',
        'invalid_email' => 'invalid',
        'blocked'       => 'blocked',
        'spam'          => 'complaint',
        'complaint'     => 'complaint',
        'error'         => 'error',
    );
    $result  = isset( $results[ $event ] ) ? $results[ $event ] : '';

    return 'delayed' === $result && preg_match( '/^5(\d\d(?!\d)|\.\d{1,3}\.\d{1,3})/', $reason ) ? 'bounced' : $result;
}

/**
 * roci_mail_webhook_row()
 *
 * (internal) The row an event is about: by token, else by Message-ID, always
 * with the recipient.
 *
 * @param  string $token
 * @param  string $message_id Without < >.
 * @param  string $email      Lower case.
 * @return array|null Empty: not this site's. Null: the table could not be read.
 */
function roci_mail_webhook_row( $token, $message_id, $email ) {
    global $wpdb;

    $table = roci_mail_log_table();

    foreach ( array( 'token' => $token, 'message_id' => $message_id ) as $column => $value ) {
        if ( ! preg_match( '/^[\x21-\x7E]{1,255}$/', $value ) || ! preg_match( '/^[\x21-\x7E]{1,254}$/', $email ) ) {
            continue;
        }

        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, recipient, result, event_at, problem_at FROM {$table} WHERE {$column} = %s AND recipient = %s ORDER BY id DESC LIMIT 1", $value, $email ), ARRAY_A ); // phpcs:ignore WordPress.DB

        if ( ! is_array( $rows ) || '' !== (string) $wpdb->last_error ) {
            return null;
        }
        if ( $rows ) {
            return $rows[0];
        }
    }

    return array();
}

/**
 * roci_mail_webhook_change()
 *
 * (internal) What an event changes in its row; empty when it changes nothing.
 * A stronger result always wins. An equal one, or "delivered" after a bounce,
 * wins only with a later time. Nothing replaces a spam complaint.
 *
 * problem_at is when we heard of it, not when it happened: "seen" is a time too,
 * and a report that comes late must still be shown.
 *
 * @param  array  $row
 * @param  string $result
 * @param  int    $at  The event's time.
 * @param  int    $now
 * @return array Columns: result, event_at, problem_at.
 */
function roci_mail_webhook_change( $row, $result, $at, $now ) {
    $rank = array( 'delayed' => 1, 'delivered' => 2, 'error' => 3, 'blocked' => 3, 'invalid' => 3, 'bounced' => 3, 'complaint' => 4 );
    $was  = isset( $rank[ $row['result'] ] ) ? $rank[ $row['result'] ] : 0;
    $is   = isset( $rank[ $result ] ) ? $rank[ $result ] : 0;

    if ( ! $is ) { // "request": Brevo has it, whatever our side of the send saw.
        $change = in_array( $row['result'], array( 'unfinished', 'failed' ), true );
    } else {
        $change = $is > $was || ( $at > (int) $row['event_at'] && $was < 4 && $is >= min( $was, 2 ) );
    }

    if ( ! $change ) {
        return array();
    }

    return array(
        'result'     => $result,
        'event_at'   => $at,
        'problem_at' => $is < 3 ? 0 : ( (int) $row['problem_at'] ? (int) $row['problem_at'] : $now ),
    );
}

/** (internal) A reason to store: one line, no address but the row's own. */
function roci_mail_webhook_reason( $reason, $recipient ) {
    $reason = preg_replace_callback( '/[^\s<>,;:"\'()\[\]=]+@[^\s<>,;:"\'()\[\]=]+/', function ( $m ) use ( $recipient ) {
        return strtolower( rtrim( $m[0], '.' ) ) === $recipient ? $m[0] : '***';
    }, $reason );

    // The tag stripper would eat "<ana@example.com>".
    return roci_mail_log_text( 'error', str_replace( array( '<', '>' ), ' ', (string) $reason ), 300 );
}
