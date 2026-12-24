<?php
/**
 * Forms — working with submissions: send again, notes, handled
 *
 * SEND AGAIN  the notification, for one submission (its screen) or up to
 *   ROCI_RESEND_MAX from the list (a page asks first). Built from the stored answers
 *   (roci_submission_form()), "[Resent]" in the subject, the original date on top. To the
 *   form's present recipients with their copies, or to ONE typed address instead of all of
 *   them. A typed address that is not valid sends nothing: it never falls back.
 *   The auto-reply, for one submission only: today's wording, without the 24-hour check;
 *   when it goes out the 24 hours start again.
 *   Refused for a held, spam or trashed submission. roci_form_submitted and the lead events
 *   belong to a visitor's send, so neither happens here.
 *
 * WHAT IS RECORDED  every attempt, one _roci_resend row each: time, user, kind
 *   (notification | autoreply), to, ok, error. A failure changes nothing else, so an earlier
 *   "Sent" stays. A success to the form's own recipients makes the Mail column "Sent".
 *
 * NOTES  one _roci_note row each: time, user, text. Private, but part of what is known about a
 *   person: they are in WordPress's personal-data export (forms-privacy.php) and go with the
 *   submission when it is erased. Never edited, only added and deleted; each time the search
 *   text is written again (forms-search.php).
 *
 * HANDLED  _roci_handled = array( time, user ), absent when not. A mark, NOT a status:
 *   unread, held and the counts know nothing of it. Only for a new or read submission.
 *
 * WHO  roci_submissions_can() (forms-cpt.php), and a nonce on everything that changes or sends.
 *
 * 1.1.0 (8.42.0) — a single note can be deleted, by its author or an administrator, after
 * a page that asks; _roci_note_deleted keeps who and when, never the text.
 *
 * 1.1.1 (8.44.0) — what is sent again tells the mail log so.
 *
 * File:    inc/forms/forms-tools.php
 * Version: 1.1.1
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** How many submissions can be sent again in one go: each email goes out while you wait. */
const ROCI_RESEND_MAX = 20;


// ============================================================
// SEND AGAIN
// ============================================================

/**
 * roci_submission_resend_problem()
 *
 * Why nothing of a submission can be sent again, or ''.
 *
 * @param  int $post_id
 * @return string
 */
function roci_submission_resend_problem( $post_id ) {
    if ( 'publish' !== get_post_status( $post_id ) ) {
        return __( 'It is in the trash.', 'rocinante' );
    }

    switch ( get_post_meta( $post_id, '_roci_form_status', true ) ) {
        case 'held':
            return __( 'It is held: release it first.', 'rocinante' );
        case 'spam':
            return __( 'It is marked as spam.', 'rocinante' );
    }

    return '';
}

/**
 * roci_submission_log_resend()
 *
 * (internal) Record one attempt.
 *
 * @param int    $post_id
 * @param string $kind   notification | autoreply
 * @param string $to
 * @param array  $result ok, error
 */
function roci_submission_log_resend( $post_id, $kind, $to, $result ) {
    add_post_meta( $post_id, '_roci_resend', wp_slash( array(
        'time'  => time(),
        'user'  => get_current_user_id(),
        'kind'  => $kind,
        'to'    => $to,
        'ok'    => (bool) $result['ok'],
        'error' => sanitize_text_field( roci_mail_scrub( $result['error'] ) ),
    ) ) );
}

/**
 * roci_submission_resend()
 *
 * Send a submission's notification again. No capability check of its own.
 *
 * @param  int    $post_id
 * @param  string $address '' for the form's recipients, else the one address it goes to.
 * @return array{ok: bool, sent: bool, error: string} ok false: refused, nothing was tried.
 */
function roci_submission_resend( $post_id, $address = '' ) {
    $post_id = (int) $post_id;
    $address = trim( (string) $address );
    $problem = roci_submission_resend_problem( $post_id );

    if ( '' === $problem && '' !== $address && ! is_email( $address ) ) {
        $problem = __( 'That is not one valid email address.', 'rocinante' );
    }

    if ( '' === $problem ) {
        $form = roci_submission_form( $post_id );
        $mail = roci_form_notification( $form, roci_submission_values( $post_id ), $post_id, false, null, array( 'to' => $address ) );
        if ( ! $mail['to'] ) {
            $problem = roci_form_no_recipient_text( $form );
        }
    }

    if ( '' !== $problem ) {
        return array( 'ok' => false, 'sent' => false, 'error' => $problem );
    }

    $result = roci_mail_send_capturing( 1 === count( $mail['to'] ) ? $mail['to'][0] : $mail['to'], $mail['subject'], $mail['body'], $mail['headers'], array(), array( 'type' => 'resend', 'submission' => $post_id ) );
    roci_submission_log_resend( $post_id, 'notification', implode( ', ', $mail['to'] ), $result );

    if ( $result['ok'] && '' === $address ) {
        roci_form_record_mail( $post_id, true );
        update_post_meta( $post_id, '_roci_form_mailed', '1' );
    }

    return array( 'ok' => true, 'sent' => (bool) $result['ok'], 'error' => (string) $result['error'] );
}

/**
 * roci_submission_autoreply_problem()
 *
 * Why the auto-reply of a submission cannot be sent again, or ''. The 24-hour limit is
 * not one of the reasons.
 *
 * @param  int $post_id
 * @return string
 */
function roci_submission_autoreply_problem( $post_id ) {
    $problem = roci_submission_resend_problem( $post_id );
    if ( '' !== $problem ) {
        return $problem;
    }

    $form   = roci_submission_form( $post_id );
    $values = roci_submission_values( $post_id );
    $pick   = roci_form_autoreply_pick( $form, $values );

    if ( ! empty( $form['gone'] ) ) {
        return __( 'Its form was deleted.', 'rocinante' );
    }
    if ( empty( $form['autoreply_enabled'] ) ) {
        return __( 'The auto-reply is off for this form.', 'rocinante' );
    }
    if ( ! is_email( roci_form_role_value( $form, $values, 'email' ) ) ) {
        return __( 'The visitor gave no valid email address.', 'rocinante' );
    }

    return '' === trim( $pick['subject'] ) || '' === trim( $pick['body'] ) ? __( 'This reply has no subject or no body.', 'rocinante' ) : '';
}

/**
 * roci_submission_resend_autoreply()
 *
 * Send the visitor's auto-reply again, as the form words it today. No capability check of
 * its own.
 *
 * @param  int $post_id
 * @return array{ok: bool, sent: bool, error: string} As roci_submission_resend().
 */
function roci_submission_resend_autoreply( $post_id ) {
    $post_id = (int) $post_id;
    $problem = roci_submission_autoreply_problem( $post_id );

    if ( '' !== $problem ) {
        return array( 'ok' => false, 'sent' => false, 'error' => $problem );
    }

    $form   = roci_submission_form( $post_id );
    $values = roci_submission_values( $post_id );
    $pick   = roci_form_autoreply_pick( $form, $values );
    $email  = roci_form_role_value( $form, $values, 'email' );
    $result = roci_form_autoreply_deliver( $email, roci_form_autoreply_render( $form, $values, $pick['subject'], $pick['body'] ), roci_form_recipient_for( $form, $values ), array( 'type' => 'resend', 'submission' => $post_id ) );

    roci_submission_log_resend( $post_id, 'autoreply', $email, $result );

    if ( $result['ok'] ) {
        set_transient( roci_form_autoreply_rate_key( $email, $form['id'] ), 1, ROCI_AUTOREPLY_WINDOW );
        roci_form_record_autoreply( $post_id, 'sent', '', $pick['variant'] ); // Its time is the 24-hour limit's too.
    }

    return array( 'ok' => true, 'sent' => (bool) $result['ok'], 'error' => (string) $result['error'] );
}


// ============================================================
// NOTES AND HANDLED
// ============================================================

/**
 * roci_submission_notes()
 *
 * @param  int $post_id
 * @return array[] Oldest first. Each: time, user, text.
 */
function roci_submission_notes( $post_id ) {
    return array_values( array_filter( (array) get_post_meta( $post_id, '_roci_note', false ), 'is_array' ) );
}

/**
 * roci_submission_add_note()
 *
 * @param  int    $post_id
 * @param  string $text Plain text, unslashed.
 * @return bool   False for an empty one.
 */
function roci_submission_add_note( $post_id, $text ) {
    $text = trim( sanitize_textarea_field( $text ) );

    if ( '' === $text ) {
        return false;
    }

    if ( ! add_post_meta( $post_id, '_roci_note', wp_slash( array( 'time' => time(), 'user' => get_current_user_id(), 'text' => $text ) ) ) ) {
        return false;
    }
    roci_submission_index( $post_id );

    return true;
}

/** (internal, 1.1.0) What names a note in an address: it has no id of its own. */
function roci_submission_note_key( $note ) {
    return md5( serialize( $note ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- hashed, never read back.
}

/**
 * roci_submission_can_delete_note()
 *
 * (1.1.0) Its author, or an administrator. Whether they may work with the submission at all
 * is roci_submissions_can()'s to say.
 *
 * @param  array $note
 * @return bool
 */
function roci_submission_can_delete_note( $note ) {
    $me = get_current_user_id();

    return ( $me && $me === (int) $note['user'] ) || roci_submissions_is_admin();
}

/**
 * roci_submission_delete_note()
 *
 * (1.1.0) Delete one note and record who did it. No capability check of its own. Two notes
 * alike in time, author and text (a double click) are one here: both go.
 *
 * @param  int   $post_id
 * @param  array $note As roci_submission_notes() gives it.
 * @return bool
 */
function roci_submission_delete_note( $post_id, $note ) {
    if ( ! delete_post_meta( $post_id, '_roci_note', wp_slash( $note ) ) ) {
        return false;
    }
    add_post_meta( $post_id, '_roci_note_deleted', array( 'time' => time(), 'user' => get_current_user_id() ) );
    roci_submission_index( $post_id );

    return true;
}

/**
 * roci_submission_set_handled()
 *
 * @param  int  $post_id
 * @param  bool $handled
 * @return bool Whether it changed. A held, spam or trashed submission never does.
 */
function roci_submission_set_handled( $post_id, $handled ) {
    $is = is_array( get_post_meta( $post_id, '_roci_handled', true ) );

    if ( $is === (bool) $handled || '' !== roci_submission_resend_problem( $post_id ) ) {
        return false;
    }

    if ( $handled ) {
        update_post_meta( $post_id, '_roci_handled', array( 'time' => time(), 'user' => get_current_user_id() ) );
    } else {
        delete_post_meta( $post_id, '_roci_handled' );
    }

    return true;
}


// ============================================================
// THE ACTIONS (admin-post.php and the list's bulk actions)
// ============================================================

/**
 * roci_submission_tool_url()
 *
 * @param  string $do      handled | unhandled
 * @param  int    $post_id
 * @return string Nonced.
 */
function roci_submission_tool_url( $do, $post_id ) {
    return wp_nonce_url( admin_url( 'admin-post.php?action=roci_submission_tool&do=' . $do . '&id=' . (int) $post_id ), 'roci_submission_' . $do . '_' . (int) $post_id );
}

/**
 * (internal) Back to where the action came from, with what to say there.
 *
 * @param string $did
 * @param array  $more
 */
function roci_submission_tool_back( $did, $more = array() ) {
    $back = wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=roci_submission' );
    $args = array( 'roci_tool', 'roci_n', 'roci_failed', 'roci_refused', 'roci_reviewed', 'roci_did', 'roci_unsent' );

    wp_safe_redirect( add_query_arg( array( 'roci_tool' => $did ) + $more, remove_query_arg( $args, $back ) ) );
    exit;
}

/**
 * One submission: a note, handled or not, send again. A note and an email are POSTs.
 */
function roci_submission_tool_action() {
    $do = isset( $_REQUEST['do'] ) ? sanitize_key( wp_unslash( $_REQUEST['do'] ) ) : '';
    $id = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;

    if ( ! in_array( $do, array( 'handled', 'unhandled', 'note', 'resend', 'autoreply' ), true ) ) {
        wp_die( esc_html__( 'Unknown action.', 'rocinante' ) );
    }
    check_admin_referer( 'roci_submission_' . $do . '_' . $id );
    if ( ! roci_submissions_can( $id ) ) {
        wp_die( esc_html__( 'You cannot change this submission.', 'rocinante' ), 403 );
    }

    switch ( $do ) {
        case 'handled':
        case 'unhandled':
            roci_submission_tool_back( $do, array( 'roci_n' => (int) roci_submission_set_handled( $id, 'handled' === $do ) ) );
            break;
        case 'note':
            $text = isset( $_POST['roci_note'] ) && is_string( $_POST['roci_note'] ) ? wp_unslash( $_POST['roci_note'] ) : '';
            roci_submission_tool_back( 'note', array( 'roci_n' => (int) roci_submission_add_note( $id, $text ) ) );
            break;
        case 'resend':
        case 'autoreply':
            if ( ! isset( $_POST['do'] ) ) {
                wp_die( esc_html__( 'Unknown action.', 'rocinante' ) );
            }
            $done = 'resend' === $do ? roci_submission_resend( $id, roci_submission_posted_address() ) : roci_submission_resend_autoreply( $id );
            roci_submission_tool_back( $do, array( 'roci_n' => (int) $done['sent'], 'roci_failed' => (int) ( $done['ok'] && ! $done['sent'] ), 'roci_refused' => (int) ! $done['ok'] ) );
    }
}
add_action( 'admin_post_roci_submission_tool', 'roci_submission_tool_action' );

/**
 * (1.1.0) Delete one note: a GET asks, on a page of its own; only the nonced POST deletes.
 */
function roci_submission_note_delete_action() {
    $id  = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;
    $key = isset( $_REQUEST['note'] ) && is_string( $_REQUEST['note'] ) ? sanitize_key( wp_unslash( $_REQUEST['note'] ) ) : '';

    if ( ! $id || ! roci_submissions_can( $id ) ) {
        wp_die( esc_html__( 'You cannot change this submission.', 'rocinante' ), 403 );
    }

    $back = admin_url( 'post.php?action=edit&post=' . $id );
    $note = null;
    foreach ( roci_submission_notes( $id ) as $one ) {
        if ( roci_submission_note_key( $one ) === $key ) {
            $note = $one;
        }
    }

    if ( ! $note ) { // Deleted already, in another window.
        wp_safe_redirect( add_query_arg( array( 'roci_tool' => 'note_deleted', 'roci_n' => 0 ), $back ) );
        exit;
    }
    if ( ! roci_submission_can_delete_note( $note ) ) {
        wp_die( esc_html__( 'Only its author or an administrator can delete a note.', 'rocinante' ), 403 );
    }

    if ( isset( $_POST['note'] ) ) {
        check_admin_referer( 'roci_submission_note_delete_' . $id );
        wp_safe_redirect( add_query_arg( array( 'roci_tool' => 'note_deleted', 'roci_n' => (int) roci_submission_delete_note( $id, $note ) ), $back ) );
        exit;
    }

    ob_start();
    ?>
    <h1><?php esc_html_e( 'Delete this note?', 'rocinante' ); ?></h1>
    <?php /* translators: 1: date and time, 2: user display name. */ ?>
    <p><strong><?php echo esc_html( roci_submission_by_line( __( '%1$s, %2$s', 'rocinante' ), $note ) ); ?></strong><br><?php echo nl2br( esc_html( $note['text'] ) ); ?></p>
    <p><?php esc_html_e( 'It cannot be brought back. The submission will say who deleted a note, and when.', 'rocinante' ); ?></p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="roci_submission_note_delete">
        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
        <input type="hidden" name="note" value="<?php echo esc_attr( $key ); ?>">
        <?php wp_nonce_field( 'roci_submission_note_delete_' . $id ); ?>
        <button type="submit" class="button"><?php esc_html_e( 'Yes, delete it', 'rocinante' ); ?></button>
        <a class="button" href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Cancel', 'rocinante' ); ?></a>
    </form>
    <?php
    wp_die( ob_get_clean(), esc_html__( 'Delete note', 'rocinante' ), array( 'response' => 200 ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
}
add_action( 'admin_post_roci_submission_note_delete', 'roci_submission_note_delete_action' );

/** (internal) The typed address, as typed: roci_submission_resend() judges it. */
function roci_submission_posted_address() {
    return isset( $_POST['roci_to'] ) && is_string( $_POST['roci_to'] ) ? trim( wp_unslash( $_POST['roci_to'] ) ) : '';
}

/**
 * The bulk actions (core has checked the bulk-posts nonce). Send again only opens the page
 * that asks; it redirects by itself because core drops "action" from the address it is given.
 *
 * @param  string $redirect
 * @param  string $action
 * @param  int[]  $ids
 * @return string
 */
function roci_submission_tools_bulk( $redirect, $action, $ids ) {
    $ids = array_values( array_filter( array_map( 'absint', (array) $ids ), 'roci_submissions_can' ) );

    if ( 'roci_resend' === $action && $ids ) {
        wp_safe_redirect( admin_url( 'admin-post.php?action=roci_submissions_resend&ids=' . implode( ',', array_slice( $ids, 0, ROCI_RESEND_MAX + 1 ) ) ) );
        exit;
    }
    if ( 'roci_handled' !== $action && 'roci_unhandled' !== $action ) {
        return $redirect;
    }

    $n = 0;
    foreach ( $ids as $id ) {
        $n += (int) roci_submission_set_handled( $id, 'roci_handled' === $action );
    }

    return add_query_arg( array( 'roci_tool' => substr( $action, 5 ), 'roci_n' => $n ), remove_query_arg( array( 'roci_tool', 'roci_n', 'roci_failed', 'roci_refused', 'roci_reviewed', 'roci_did', 'roci_unsent' ), $redirect ) );
}
add_filter( 'handle_bulk_actions-edit-roci_submission', 'roci_submission_tools_bulk', 10, 3 );

/**
 * Send several again: a GET asks, on a page of its own; only the nonced POST from it sends.
 */
function roci_submissions_resend_action() {
    if ( ! roci_submissions_can() ) {
        wp_die( esc_html__( 'You cannot change submissions.', 'rocinante' ), 403 );
    }

    $list = admin_url( 'edit.php?post_type=roci_submission' );
    $ids  = isset( $_REQUEST['ids'] ) && is_string( $_REQUEST['ids'] ) ? explode( ',', wp_unslash( $_REQUEST['ids'] ) ) : array();
    $ids  = array_values( array_unique( array_filter( array_map( 'absint', $ids ), 'roci_submissions_can' ) ) );

    if ( ! $ids ) {
        wp_safe_redirect( $list );
        exit;
    }
    if ( count( $ids ) > ROCI_RESEND_MAX ) {
        /* translators: %d: the most that can be sent at once. */
        wp_die( '<h1>' . esc_html( sprintf( __( 'Choose %d submissions at most', 'rocinante' ), ROCI_RESEND_MAX ) ) . '</h1><p>' . esc_html__( 'Nothing was sent.', 'rocinante' ) . '</p><p><a class="button" href="' . esc_url( $list ) . '">' . esc_html__( 'Back to the submissions', 'rocinante' ) . '</a></p>', esc_html__( 'Resend', 'rocinante' ), array( 'response' => 200 ) );
    }

    if ( ! isset( $_POST['ids'] ) ) {
        roci_submissions_resend_question( $ids, $list );
    }

    check_admin_referer( 'roci_submissions_resend' );

    $to = roci_submission_posted_address();
    $n  = array( 'roci_n' => 0, 'roci_failed' => 0, 'roci_refused' => 0 );
    foreach ( $ids as $id ) {
        $done = roci_submission_resend( $id, $to );
        $n[ ! $done['ok'] ? 'roci_refused' : ( $done['sent'] ? 'roci_n' : 'roci_failed' ) ]++;
    }

    wp_safe_redirect( add_query_arg( array( 'roci_tool' => 'resend' ) + $n, $list ) );
    exit;
}
add_action( 'admin_post_roci_submissions_resend', 'roci_submissions_resend_action' );

/**
 * (internal) The page that asks before sending several again. Ends the request.
 *
 * @param int[]  $ids
 * @param string $back
 */
function roci_submissions_resend_question( $ids, $back ) {
    $rows = array();
    $n    = 0;

    foreach ( $ids as $id ) {
        $form = roci_submission_form( $id );
        $to   = implode( ', ', roci_form_recipients( $form, roci_submission_values( $id ) ) );
        $no   = roci_submission_resend_problem( $id );
        $n   += '' === $no ? 1 : 0;

        $post   = get_post( $id );
        /* translators: %s: why it is not sent. */
        $rows[] = '<li>' . esc_html( $post->post_title ) . ': ' . esc_html( '' !== $no ? sprintf( __( 'not sent. %s', 'rocinante' ), $no ) : ( '' !== $to ? $to : roci_form_no_recipient_text( $form ) ) ) . '</li>';
    }

    /* translators: %s: number of submissions. */
    $ask = $n ? sprintf( _n( 'Send %s submission again?', 'Send %s submissions again?', $n, 'rocinante' ), number_format_i18n( $n ) ) : __( 'None of these can be sent again', 'rocinante' );

    ob_start();
    ?>
    <h1><?php echo esc_html( $ask ); ?></h1>
    <ul><?php echo implode( '', $rows ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></ul>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php if ( $n ) : ?>
            <input type="hidden" name="action" value="roci_submissions_resend">
            <input type="hidden" name="ids" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
            <?php wp_nonce_field( 'roci_submissions_resend' ); ?>
            <p>
                <label for="roci-to"><?php esc_html_e( 'Send them all to this address instead (optional)', 'rocinante' ); ?></label><br>
                <input type="email" id="roci-to" name="roci_to" size="40" autocomplete="off">
            </p>
            <button type="submit" class="button"><?php esc_html_e( 'Yes, send again', 'rocinante' ); ?></button>
        <?php endif; ?>
        <a class="button" href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Cancel', 'rocinante' ); ?></a>
    </form>
    <?php
    wp_die( ob_get_clean(), esc_html__( 'Resend', 'rocinante' ), array( 'response' => 200 ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
}

/** What an action did, on the Submissions screens. */
function roci_submission_tool_notice() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

    if ( ! $screen || 'roci_submission' !== $screen->post_type || ! isset( $_GET['roci_tool'] ) ) {
        return;
    }

    $get   = function ( $key ) {
        return isset( $_GET[ $key ] ) ? absint( $_GET[ $key ] ) : 0;
    };
    $n     = $get( 'roci_n' );
    $lines = array();
    $bad   = $get( 'roci_failed' ) || $get( 'roci_refused' );

    switch ( sanitize_key( wp_unslash( $_GET['roci_tool'] ) ) ) {
        case 'handled':
            /* translators: %s: number of submissions. */
            $lines[] = $n ? sprintf( _n( '%s submission marked as handled.', '%s submissions marked as handled.', $n, 'rocinante' ), number_format_i18n( $n ) ) : __( 'Nothing changed: held and spam submissions cannot be marked as handled.', 'rocinante' );
            break;
        case 'unhandled':
            /* translators: %s: number of submissions. */
            $lines[] = $n ? sprintf( _n( '%s submission marked as not handled.', '%s submissions marked as not handled.', $n, 'rocinante' ), number_format_i18n( $n ) ) : __( 'Nothing changed.', 'rocinante' );
            break;
        case 'note':
            $lines[] = $n ? __( 'Note added.', 'rocinante' ) : __( 'The note was empty, so nothing was added.', 'rocinante' );
            break;
        case 'note_deleted':
            $lines[] = $n ? __( 'Note deleted.', 'rocinante' ) : __( 'That note was already gone.', 'rocinante' );
            break;
        case 'resend':
        case 'autoreply':
            if ( $n ) {
                /* translators: %s: number of emails. */
                $lines[] = sprintf( _n( '%s email sent again.', '%s emails sent again.', $n, 'rocinante' ), number_format_i18n( $n ) );
            }
            if ( $get( 'roci_failed' ) ) {
                /* translators: %s: number of emails. */
                $lines[] = sprintf( _n( '%s email could not be sent: see "Sent again" on the submission.', '%s emails could not be sent: see "Sent again" on each submission.', $get( 'roci_failed' ), 'rocinante' ), number_format_i18n( $get( 'roci_failed' ) ) );
            }
            if ( $get( 'roci_refused' ) ) {
                /* translators: %s: number of submissions. */
                $lines[] = sprintf( _n( '%s was not sent: it is held, spam or in the trash, or there is no valid address.', '%s were not sent: they are held, spam or in the trash, or there is no valid address.', $get( 'roci_refused' ), 'rocinante' ), number_format_i18n( $get( 'roci_refused' ) ) );
            }
            break;
    }

    if ( $lines ) {
        echo '<div class="notice ' . ( $n && ! $bad ? 'notice-success' : 'notice-warning' ) . ' is-dismissible"><p>' . esc_html( implode( ' ', $lines ) ) . '</p></div>';
    }
}
add_action( 'admin_notices', 'roci_submission_tool_notice' );


// ============================================================
// THE SUBMISSION'S OWN SCREEN
// ============================================================

/** On add_meta_boxes_roci_submission, after the details and the review box. */
function roci_submission_tool_boxes() {
    add_meta_box( 'roci-submission-notes', __( 'Notes', 'rocinante' ), 'roci_submission_notes_box', 'roci_submission', 'normal' );
    add_meta_box( 'roci-submission-handled', __( 'Handled', 'rocinante' ), 'roci_submission_handled_box', 'roci_submission', 'side' );
    add_meta_box( 'roci-submission-resend', __( 'Send again', 'rocinante' ), 'roci_submission_resend_box', 'roci_submission', 'side' );
}
add_action( 'add_meta_boxes_roci_submission', 'roci_submission_tool_boxes', 11 );

/**
 * The boxes stand inside core's own form, where a form cannot be nested: theirs are printed
 * in the footer, and the fields name them (form="…").
 */
function roci_submission_tool_forms() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    $post   = get_post();

    if ( ! $screen || 'roci_submission' !== $screen->post_type || ! $post || ! roci_submissions_can( $post->ID ) ) {
        return;
    }

    foreach ( array( 'note', 'resend', 'autoreply' ) as $do ) {
        echo '<form method="post" id="' . esc_attr( 'roci-tool-' . $do ) . '" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
            . '<input type="hidden" name="action" value="roci_submission_tool"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="id" value="' . (int) $post->ID . '">';
        wp_nonce_field( 'roci_submission_' . $do . '_' . $post->ID );
        echo '</form>';
    }
}
add_action( 'admin_footer-post.php', 'roci_submission_tool_forms' );

/** @param WP_Post $post */
function roci_submission_notes_box( $post ) {
    foreach ( roci_submission_notes( $post->ID ) as $note ) {
        /* translators: 1: date and time, 2: user display name. */
        $by   = roci_submission_by_line( __( '%1$s, %2$s', 'rocinante' ), $note );
        $link = '';
        if ( roci_submission_can_delete_note( $note ) ) {
            $url = admin_url( 'admin-post.php?action=roci_submission_note_delete&id=' . (int) $post->ID . '&note=' . roci_submission_note_key( $note ) );
            /* translators: %s: when a note was written, and by whom. */
            $link = '<br><a href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( 'Delete the note of %s', 'rocinante' ), $by ) ) . '">' . esc_html__( 'Delete', 'rocinante' ) . '</a>';
        }
        echo '<p><strong>' . esc_html( $by ) . '</strong><br>' . nl2br( esc_html( $note['text'] ) ) . $link . '</p>';
    }
    foreach ( array_filter( (array) get_post_meta( $post->ID, '_roci_note_deleted', false ), 'is_array' ) as $gone ) {
        /* translators: 1: date and time, 2: user display name. */
        echo '<p class="description">' . esc_html( roci_submission_by_line( __( 'A note was deleted %1$s by %2$s.', 'rocinante' ), $gone ) ) . '</p>';
    }
    ?>
    <p>
        <label for="roci-note"><?php esc_html_e( 'Add a private note', 'rocinante' ); ?></label>
        <textarea id="roci-note" name="roci_note" form="roci-tool-note" rows="3" class="large-text" aria-describedby="roci-note-help"></textarea>
    </p>
    <p class="description" id="roci-note-help"><?php esc_html_e( 'Notes can be included if the customer asks for their data.', 'rocinante' ); ?></p>
    <p><button type="submit" form="roci-tool-note" class="button"><?php esc_html_e( 'Add note', 'rocinante' ); ?></button></p>
    <?php
}

/** @param WP_Post $post */
function roci_submission_handled_box( $post ) {
    $mark    = get_post_meta( $post->ID, '_roci_handled', true );
    $problem = roci_submission_resend_problem( $post->ID );

    if ( is_array( $mark ) ) {
        /* translators: 1: date and time, 2: user display name. */
        echo '<p>' . esc_html( roci_submission_by_line( __( 'Handled %1$s by %2$s.', 'rocinante' ), $mark ) ) . '</p>';
    }
    if ( '' !== $problem ) {
        echo '<p>' . esc_html( $problem ) . '</p>';
        return;
    }
    $do = is_array( $mark ) ? 'unhandled' : 'handled';
    echo '<p><a class="button" href="' . esc_url( roci_submission_tool_url( $do, $post->ID ) ) . '">' . esc_html( 'handled' === $do ? __( 'Mark as handled', 'rocinante' ) : __( 'Mark as not handled', 'rocinante' ) ) . '</a></p>';
}

/** @param WP_Post $post */
function roci_submission_resend_box( $post ) {
    $problem = roci_submission_resend_problem( $post->ID );

    if ( '' !== $problem ) {
        echo '<p>' . esc_html( $problem ) . '</p>';
    } else {
        $form  = roci_submission_form( $post->ID );
        $to    = implode( ', ', roci_form_recipients( $form, roci_submission_values( $post->ID ) ) );
        $reply = roci_submission_autoreply_problem( $post->ID );
        ?>
        <p>
            <label for="roci-to"><?php esc_html_e( 'Send your email again to', 'rocinante' ); ?></label>
            <input type="email" id="roci-to" name="roci_to" form="roci-tool-resend" class="widefat" autocomplete="off" aria-describedby="roci-to-help"<?php echo '' === $to ? ' required' : ''; ?>>
        </p>
        <p class="description" id="roci-to-help"><?php
            /* translators: %s: email addresses. */
            echo esc_html( '' !== $to ? sprintf( __( 'Leave it empty for the form\'s own addresses: %s. An address typed here replaces them all.', 'rocinante' ), $to ) : roci_form_no_recipient_text( $form ) );
        ?></p>
        <p><button type="submit" form="roci-tool-resend" class="button"><?php esc_html_e( 'Resend email', 'rocinante' ); ?></button></p>
        <hr>
        <?php if ( '' !== $reply ) : ?>
            <?php /* translators: %s: the reason. */ ?>
            <p><?php echo esc_html( sprintf( __( 'The auto-reply cannot be sent again. %s', 'rocinante' ), $reply ) ); ?></p>
        <?php else : ?>
            <p class="description" id="roci-reply-help"><?php esc_html_e( 'The visitor\'s auto-reply goes out as the form words it today, even if one was sent in the last 24 hours.', 'rocinante' ); ?></p>
            <p><button type="submit" form="roci-tool-autoreply" class="button" aria-describedby="roci-reply-help"><?php esc_html_e( 'Resend auto-reply', 'rocinante' ); ?></button></p>
        <?php endif; ?>
        <?php
    }

    $log = array_reverse( array_filter( (array) get_post_meta( $post->ID, '_roci_resend', false ), 'is_array' ) );
    if ( $log ) {
        echo '<hr><p><strong>' . esc_html__( 'Sent again', 'rocinante' ) . '</strong></p><ul>';
        foreach ( $log as $row ) {
            $what = 'autoreply' === $row['kind'] ? __( 'Auto-reply', 'rocinante' ) : __( 'Your email', 'rocinante' );
            $how  = $row['ok'] ? __( 'sent', 'rocinante' ) : __( 'failed', 'rocinante' ) . ( '' !== $row['error'] ? ' (' . $row['error'] . ')' : '' );
            /* translators: 1: date and time, 2: user display name. */
            echo '<li>' . esc_html( roci_submission_by_line( __( '%1$s, %2$s', 'rocinante' ), $row ) . ': ' . $what . ' → ' . $row['to'] . ': ' . $how ) . '</li>';
        }
        echo '</ul>';
    }
}
