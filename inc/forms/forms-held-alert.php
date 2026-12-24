<?php
/**
 * Forms — the held-booking alert, v8.35.0
 *
 * A held or flagged submission is stored but not emailed (unless
 * roci_forms_notify_held says so), so a real booking could wait unseen. A form
 * that sets 'held_alert' => true sends its recipient a short email instead:
 * the form, the sender's name, the time, why it was held, and the link to
 * review it. NOTHING else the visitor typed is in it, and the name is cleaned
 * like the customer email's (roci_form_clean_line()).
 *
 * NOT SENT for a blocked send (nothing is stored), nor when the full
 * notification was mailed through roci_forms_notify_held.
 *
 * AT MOST ONE PER FORM PER 15 MINUTES (ROCI_HELD_ALERT_WINDOW). The ones held
 * meanwhile are kept by ID and go out as one alert with their number when the
 * window ends (a single WP-Cron event), or with the next held one, whichever
 * comes first. Those reviewed by then are left out; if none is left, nothing
 * is sent.
 *
 * STATE: the option roci_forms_held_alert, form id => array( 'last' => time,
 * 'ids' => waiting submission IDs ). No personal data.
 *
 * 1.0.1 (8.44.0) — the alert tells the mail log what it is.
 *
 * File:    inc/forms/forms-held-alert.php
 * Version: 1.0.1
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** Seconds between two alerts for the same form. */
const ROCI_HELD_ALERT_WINDOW = 900;

/**
 * roci_form_held_alert()
 *
 * A submission was held: alert now, or keep it for the next alert.
 *
 * @param  array $form
 * @param  int   $post_id
 * @return string sent | failed | waiting
 */
function roci_form_held_alert( $form, $post_id ) {
    $state = get_option( 'roci_forms_held_alert', array() );
    $state = is_array( $state ) ? $state : array();
    $mine  = isset( $state[ $form['id'] ] ) && is_array( $state[ $form['id'] ] ) ? $state[ $form['id'] ] : array();
    $last  = isset( $mine['last'] ) ? (int) $mine['last'] : 0;
    $ids   = isset( $mine['ids'] ) ? array_map( 'intval', (array) $mine['ids'] ) : array();
    $ids[] = (int) $post_id;

    if ( time() - $last >= ROCI_HELD_ALERT_WINDOW ) {
        return roci_form_held_alert_flush( $form, $ids );
    }

    $state[ $form['id'] ] = array( 'last' => $last, 'ids' => array_slice( $ids, -200 ) );
    update_option( 'roci_forms_held_alert', $state, false );

    if ( ! wp_next_scheduled( 'roci_forms_held_alert_due', array( $form['id'] ) ) ) {
        wp_schedule_single_event( $last + ROCI_HELD_ALERT_WINDOW, 'roci_forms_held_alert_due', array( $form['id'] ) );
    }

    return 'waiting';
}

/**
 * roci_form_held_alert_due()
 *
 * The end of a window (WP-Cron): one alert for what is still waiting.
 *
 * @param string $form_id
 */
function roci_form_held_alert_due( $form_id ) {
    $form  = roci_get_form( $form_id );
    $state = get_option( 'roci_forms_held_alert', array() );

    if ( $form && ! empty( $form['held_alert'] ) && ! empty( $state[ $form['id'] ]['ids'] ) ) {
        roci_form_held_alert_flush( $form, array_map( 'intval', (array) $state[ $form['id'] ]['ids'] ) );
    }
}
add_action( 'roci_forms_held_alert_due', 'roci_form_held_alert_due' );

/**
 * roci_form_held_alert_flush()
 *
 * (internal) Send one alert for these submissions and start a new window. An
 * alert that could not be sent keeps its IDs for the next one (the failure is
 * in the mail failure log).
 *
 * @param  array $form
 * @param  int[] $ids Oldest first.
 * @return string sent | failed | none
 */
function roci_form_held_alert_flush( $form, $ids ) {
    $ids = array_values( array_filter( $ids, function ( $id ) {
        return 'held' === get_post_meta( $id, '_roci_form_status', true );
    } ) );

    $ok    = $ids ? roci_form_held_alert_send( $form, $ids ) : true;
    $state = get_option( 'roci_forms_held_alert', array() );
    $state = is_array( $state ) ? $state : array();

    $state[ $form['id'] ] = array( 'last' => time(), 'ids' => $ok ? array() : $ids );
    update_option( 'roci_forms_held_alert', $state, false );
    wp_clear_scheduled_hook( 'roci_forms_held_alert_due', array( $form['id'] ) );

    return ! $ids ? 'none' : ( $ok ? 'sent' : 'failed' );
}

/**
 * roci_form_held_alert_send()
 *
 * (internal) The email: the newest submission's details, and how many more.
 *
 * @param  array $form
 * @param  int[] $ids Oldest first, at least one.
 * @return bool
 */
function roci_form_held_alert_send( $form, $ids ) {
    $post_id = (int) end( $ids );
    $more    = count( $ids ) - 1;
    $values  = roci_submission_values( $post_id );
    $to      = roci_form_recipients( $form, $values );

    if ( ! $to ) {
        return false;
    }

    $why  = roci_forms_reasons_text( roci_submission_reasons( $post_id ), $form, $values );
    $site = wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES );
    $name = roci_form_clean_line( roci_form_role_value( $form, $values, 'name' ) );

    /* translators: 1: site name, 2: form label. */
    $subject = sprintf( __( '[%1$s] Held for review: %2$s', 'rocinante' ), $site, $form['label'] );
    if ( $more ) {
        $subject .= ' (' . count( $ids ) . ')';
    }

    $lines = array(
        __( 'A message was held for review. It may be genuine: it has not been emailed to you, and the sender got no confirmation email.', 'rocinante' ),
        '',
        /* translators: %s: form label. */
        sprintf( __( 'Form: %s', 'rocinante' ), $form['label'] ),
        /* translators: %s: the sender's name. */
        sprintf( __( 'Name: %s', 'rocinante' ), '' !== $name ? $name : '—' ),
        /* translators: %s: date and time. */
        sprintf( __( 'Received: %s', 'rocinante' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) get_post_time( 'U', true, $post_id ) ) ),
        /* translators: %s: the reasons in plain words, e.g. "sent too fast, 4 links". */
        sprintf( __( 'Held because: %s', 'rocinante' ), '' !== $why ? $why : __( 'a rule of this site', 'rocinante' ) ),
        /* translators: %s: the wp-admin URL of the submission. */
        sprintf( __( 'Review it: %s', 'rocinante' ), admin_url( 'post.php?post=' . $post_id . '&action=edit' ) ),
    );

    if ( $more ) {
        $lines[] = '';
        /* translators: 1: number of messages, 2: the wp-admin URL of the held list. */
        $lines[] = sprintf( _n( '%1$d more is waiting: %2$s', '%1$d more are waiting: %2$s', $more, 'rocinante' ), $more, admin_url( 'edit.php?post_type=roci_submission&roci_view=flagged' ) );
    }

    return roci_mail_send_capturing( 1 === count( $to ) ? $to[0] : $to, trim( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $subject ) ), implode( "\n", $lines ), array( 'Content-Type: text/plain; charset=UTF-8' ), array(), array( 'type' => 'held-alert', 'submission' => (int) end( $ids ) ) )['ok'];
}
