<?php
/**
 * Forms — the submission handler
 *
 * A form posts to ITS OWN PAGE (the action is the current URL), and
 * roci_handle_form_post() picks the POST up on template_redirect — no
 * admin-post.php round trip, and it works with JavaScript off. With
 * JavaScript, forms.js submits in the background instead (8.0.1,
 * forms-rest.php); BOTH paths run roci_process_form_submission(), the steps
 * below, so they cannot drift.
 *
 *   1. form id known?                       no  → an error page, nothing stored (1.11.0)
 *   2. honeypot (roci_website) filled?      yes → silent fake success: nothing stored or
 *                                                 mailed; counted (roci_forms_blocked)
 *   3. fields valid?                        no  → errors
 *   4. rate limit (5 / IP / 10 min, every   hit → form error; counted
 *      form together — 8.13.1)?
 *   5. the bot check — the active provider (8.14.0, inc/forms/antibot/:
 *      Turnstile by default, reCAPTCHA v3, or none), when its keys are set:
 *        token present                      → the provider's verify() (success,
 *                                             hostname, action; reCAPTCHA also the
 *                                             score); fail → form error, counts toward
 *                                             the rate limit and roci_forms_blocked
 *                                             (antibot_failed)
 *        no token, JS ran (roci_js = 1)     → form error (the provider's message)
 *        reCAPTCHA score under the threshold → passes the check, signal low_score
 *                                             (8.15.0; it failed in 8.14.0)
 *        no token, JS ran (roci_js = 1)     → form error (the provider's message)
 *        no token, no JS                    → signal no_js (8.13.1's hold)
 *      not active (no keys, or provider none) → skipped (honeypot + rate limit only;
 *      decision D3) — a no-JS submission is then an ordinary one, stored and mailed
 *   6. the verdict (8.15.0, forms-verdict.php) — the signals no_js, low_score,
 *      too_fast, links, disallowed, email_domain, akismet:
 *        none fired                         → PASS: stored, mailed, auto-replied
 *        any fired                          → FLAG: stored "held", NOT mailed, no
 *                                             auto-reply, counted "flagged"
 *                                             (roci_forms_notify_held to mail it,
 *                                             "[Unverified]" / "[Flagged]")
 *        roci_forms_verdict → block         → silent fake success, nothing stored,
 *                                             counted verdict_blocked
 *   errors → the page renders in THIS POST response with the values and the
 *            messages (roci_forms_request_state()); POST is never page-cached
 *   success → store (forms-cpt.php), mail, count it, roci_form_submitted,
 *            303 → ?roci_sent={id}#roci-form-{id}-success
 *
 * BLOCKS NEVER CHANGE WITH A NEW SIGNAL: only the honeypot, the rate limit and
 * a failed bot check block. A new signal only flags — a real message is never
 * thrown away.
 *
 * NO NONCE (owner decision D4, 2026-11-03). A nonce printed into page-cached
 * HTML goes stale after 12–24 h and breaks the form for every visitor; for an
 * anonymous contact form CSRF has no victim worth protecting, and the bot
 * check's single-use, server-verified token is the anti-automation check. Because the
 * GET markup is identical for everyone, a page with a form needs no
 * page-cache exclusion.
 *
 * ⚠ FIELD NAMES ARE NAMESPACED: roci_fields[{id}], roci_form_id, roci_js,
 *   roci_website. WordPress reads its public query vars from POST too, so a
 *   bare input named "name" or "s" would hijack the request.
 *
 * Filters: roci_form_rate_limit( array( 'count' => 5, 'window' => 600 ), $form_id ),
 * roci_form_recipient( $emails, $form_id, $values ), roci_form_email_subject( $subject,
 * $form_id, $values ); 8.13.1: roci_forms_notify_held( false, $post_id, $form_id ),
 * roci_turnstile_timeout( 5 ), roci_turnstile_allowed_hostnames( $hosts, $form_id );
 * 8.14.0: roci_antibot_provider, roci_antibot_timeout, roci_antibot_allowed_hostnames
 * (inc/forms/antibot/antibot.php); 8.15.0: roci_forms_verdict, roci_forms_min_seconds,
 * roci_forms_max_links, roci_forms_signal_{slug}, roci_forms_dns_lookup
 * (forms-verdict.php).
 * Action: roci_form_submitted( $form_id, $values, $post_id ) — held and flagged
 * submissions included, mailed or not.
 *
 * BLOCKED COUNTERS (8.13.1): the option roci_forms_blocked (autoload off)
 * counts honeypot, antibot_failed (turnstile_failed before 8.14.0) and
 * rate_limited hits, and since 8.15.0 verdict_blocked and flagged — no
 * submission, no IP, no email, only the totals, when counting started and each
 * type's last hit. The Submissions list shows one line from it. Reset: delete
 * the option.
 *
 * TIMING (8.15.0): forms.js sends roci_elapsed_ms, the milliseconds from the
 * form becoming interactive to the submit, on both paths. It is measured in
 * the browser, so a page served from cache hours later is timed from its load.
 *
 * PRIVACY: the provider's siteverify gets the secret and the token only — no
 * remoteip (decision D11). The client IP is used only as a hashed key for the
 * rate limit and expires with the window.
 *
 * 1.1.0 (8.0.1) — the checks moved into roci_process_form_submission(),
 * unchanged, so the REST path can share them; the POST path behaves exactly
 * as in 1.0.0.
 * 1.2.0 (8.1.0) — the recipient resolves through roci_mail_recipient()
 * (Theme Settings → Mail first); the notification goes through
 * roci_mail_send_capturing() and its delivery is stored on the submission
 * (_roci_mail_status / _roci_mail_error).
 *
 * 1.3.0 (8.2.0) — the visitor's auto-reply (forms-autoreply.php), sent only
 * from the 'sent' end of the pipeline; the matched variant rides on the
 * success redirect as roci_v.
 *
 * 1.3.1 (8.13.1) — hardening: a held (no-JS) submission on a site WITH
 * Turnstile keys is stored but not mailed (roci_forms_notify_held); one rate
 * limit per IP across every form, failed Turnstile checks counted toward it,
 * atomic in a persistent object cache; siteverify timeout 5 s and the
 * response's hostname and action checked; the roci_forms_blocked counters.
 *
 * 1.4.0 (8.14.0) — the bot check runs through the active provider
 * (roci_antibot(), inc/forms/antibot/); Turnstile behaves exactly as in
 * 1.3.1. roci_verify_turnstile() and roci_forms_turnstile_hostnames() are
 * wrappers over Roci_Antibot_Turnstile. The counter turnstile_failed is now
 * antibot_failed (the old key is still read).
 *
 * 1.5.0 (8.15.0) — step 6, the verdict (roci_form_verdict()): pass or flag
 * from the signals, the roci_forms_verdict filter may also block; a reCAPTCHA
 * score under the threshold flags instead of failing; the notification names
 * the reasons ("[Flagged]"); the counters gain verdict_blocked and flagged;
 * the page POST reads roci_elapsed_ms.
 *
 * 1.6.0 (8.24.0) — every message comes from roci_form_strings()
 * (forms-render.php, filter roci_form_strings) and no longer repeats the
 * label: a required field left empty says "Fill this in.", a select "Choose
 * one." when its label is a question, else "Choose an option."
 * (roci_form_select_error()); the error summary names the field.
 *
 * 1.7.0 (8.32.1) — the outcome carries `lead`: true only for a submission that
 * passed and was stored; false for one blocked, held or flagged. On the REST
 * reply it is `lead`. On the page POST a lead gets its own one-time token back
 * as roci_ok (form-events.js makes roci_lead_token per submit and accepts only
 * that value, once). Both are for the conversion event only. A blocked send now
 * also picks the auto-reply variant's on-page message, so its success reads the
 * same as a real one's.
 *
 * 1.8.0 (8.33.0) — roci_validate_form() checks tel, date, number, radio and
 * checkbox and fills hidden fields itself from the source page
 * (roci_form_source_value(); a posted value is never read); the name role joins
 * first_name + last_name; the notification prints readable values
 * (roci_form_display_value()).
 *
 * 1.9.0 (8.34.0) — the page POST answers the copy of the form that was sent
 * (roci_form_at, roci_form_copy()): the errors carry it, the success address
 * has it as roci_at. The page's first copy sends none, and nothing changes.
 *
 * 1.9.1 (8.34.1) — Reply-To: the visitor's name goes into the header without
 * quotes of its own (roci_form_header_name()). wp_mail() keeps quotes in a
 * Reply-To name and PHPMailer then quotes the name itself, so mail programs
 * showed \"Ana\".
 *
 * 1.10.0 (8.35.0) — the notification can go to several addresses, with cc and
 * bcc (roci_form_recipients(); the roci_form_recipient filter also gets the
 * values); its subject can use {field:id} and {booked_from}; a held submission
 * of a form with held_alert sends a short alert (forms-held-alert.php).
 *
 * 1.11.0 (8.37.0) — a page POST to a form that does not exist (any more) tells the
 * visitor their message was not sent, instead of rendering the page as if nothing
 * happened; the notification's subject always goes out on one line
 * (roci_forms_one_line()); a POST from a form preview is refused.
 *
 * 1.12.0 (8.39.0) — a field with a rule (show_if) that does not hold is skipped before
 * any check: never required, never validated, whatever was posted for it. Its value is
 * '' (so roci_form_submitted keeps its key) and its field is marked `skipped`
 * (roci_form_mark_skipped()): no line in the notification, no row in the submission.
 * An answer is empty only when nothing is left of it: "0" is an answer.
 *
 * 1.13.0 (8.41.0) — roci_form_notification() builds the business email, so sending one again
 * (forms-tools.php) uses the same; a form that was deleted has no recipient.
 *
 * 1.13.1 (8.44.0) — a notification tells the mail log what it is.
 *
 * File:    inc/forms/forms-handler.php
 * Version: 1.13.1
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_handle_form_post()
 *
 * The POST, on template_redirect (front end only).
 */
function roci_handle_form_post() {
    if ( ! roci_forms_enabled() || ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || empty( $_POST['roci_form_id'] ) ) {
        return;
    }

    $form = roci_get_form( sanitize_key( wp_unslash( $_POST['roci_form_id'] ) ) );

    // Never cache this response, whatever happens next.
    nocache_headers();
    do_action( 'litespeed_control_set_nocache', 'roci-forms: form submission' );

    // 1.11.0: a form in the trash or renamed can still be on a cached page. The
    // page itself may no longer print it, so the answer is a page of its own.
    if ( ! $form || isset( $_GET['roci_form_preview'] ) ) {
        wp_die(
            esc_html( roci_form_string( $form ? 'preview' : 'unavailable' ) ),
            esc_html( roci_form_string( 'not_sent_title' ) ),
            array( 'response' => $form ? 403 : 404, 'back_link' => true )
        );
    }

    $outcome = roci_process_form_submission(
        $form,
        array(
            'fields'  => isset( $_POST['roci_fields'] ) && is_array( $_POST['roci_fields'] ) ? wp_unslash( $_POST['roci_fields'] ) : array(),
            'website' => isset( $_POST['roci_website'] ) ? wp_unslash( $_POST['roci_website'] ) : '',
            'token'      => roci_antibot()->token_from_request( wp_unslash( $_POST ) ),
            'elapsed_ms' => isset( $_POST['roci_elapsed_ms'] ) ? wp_unslash( $_POST['roci_elapsed_ms'] ) : null,
        ),
        ! empty( $_POST['roci_js'] ),
        roci_forms_current_url()
    );

    $at = isset( $_POST['roci_form_at'] ) && is_string( $_POST['roci_form_at'] ) ? sanitize_key( wp_unslash( $_POST['roci_form_at'] ) ) : '';

    if ( 'error' === $outcome['status'] ) {
        $errors          = $outcome['errors'];
        $errors['_form'] = $outcome['notes'];
        roci_forms_request_state( array(
            'form'   => $form['id'],
            'at'     => $at,
            'values' => $outcome['values'],
            'errors' => $errors,
        ) );
        return; // The page renders with the errors, in this POST response.
    }

    // 'sent', or 'spam' (blocked: the same success a person gets).
    // A matched auto-reply variant carries its index (no personal data), so
    // the success page shows that variant's message (8.2.0).
    $args = array( 'roci_sent' => $form['id'] );
    if ( $outcome['variant'] >= 0 ) {
        $args['roci_v'] = $outcome['variant'];
    }
    // 8.32.1: a real lead gets the browser's own one-time token back, for the
    // conversion event (form-events.js). No token (no JavaScript) = nothing.
    $lead_token = isset( $_POST['roci_lead_token'] ) && is_string( $_POST['roci_lead_token'] ) ? $_POST['roci_lead_token'] : '';
    if ( $outcome['lead'] && preg_match( '/\A[a-f0-9]{32}\z/', $lead_token ) ) {
        $args['roci_ok'] = $lead_token;
    }
    if ( '' !== $at ) {
        $args['roci_at'] = $at;
    }

    wp_safe_redirect( add_query_arg( $args, roci_forms_current_url() ) . '#' . roci_form_root_id( $form['id'], $at ) . '-success', 303 );
    exit;
}
add_action( 'template_redirect', 'roci_handle_form_post', 1 );

/**
 * roci_process_form_submission()
 *
 * THE ONE PIPELINE, shared by the page POST (roci_handle_form_post()) and the
 * background submit (forms-rest.php, 8.0.1): honeypot → fields → rate limit →
 * the bot check → store, mail, count, roci_form_submitted. Neither caller checks
 * anything itself, so the two paths cannot drift.
 *
 * @param  array  $form   The normalised form.
 * @param  array  $input  'fields' (roci_fields[], unslashed), 'website' (the
 *                        honeypot), 'token' (the active provider's
 *                        token_from_request(): cf-turnstile-response for
 *                        Turnstile, roci_recaptcha_token for reCAPTCHA v3),
 *                        'elapsed_ms' (8.15.0: roci_elapsed_ms, raw, or null).
 * @param  bool   $js     The browser ran JavaScript (roci_js, or the REST path).
 * @param  string $source The page URL the form was sent from.
 * @return array{status: string, values: array, errors: array, notes: string[], post_id: int, variant: int, lead: bool}
 *         status 'sent' (a pass or a flag) | 'spam' (honeypot, or a roci_forms_verdict
 *         block — report success, nothing stored) | 'error';
 *         variant: the matched auto-reply variant (8.2.0), -1 for the default;
 *         lead (8.32.1): passed and stored — never a blocked, held or flagged one.
 */
function roci_process_form_submission( $form, $input, $js, $source ) {
    $outcome = array(
        'status'  => 'error',
        'values'  => array(),
        'errors'  => array(),
        'notes'   => array(),
        'post_id' => 0,
        'variant' => -1,
        'lead'    => false,
    );

    // 2. Honeypot — a bot gets the same success a person does, and nothing else.
    if ( ! empty( $input['website'] ) ) {
        roci_forms_count_blocked( 'honeypot' );
        $outcome['status'] = 'spam';
        if ( ! empty( $form['autoreply_variants'] ) ) {
            $sent               = roci_validate_form( $form, isset( $input['fields'] ) && is_array( $input['fields'] ) ? $input['fields'] : array(), $source );
            $outcome['variant'] = (int) roci_form_autoreply_pick( $form, $sent['values'] )['variant'];
        }
        return $outcome;
    }

    // 3. Fields.
    $raw    = isset( $input['fields'] ) && is_array( $input['fields'] ) ? $input['fields'] : array();
    $result = roci_validate_form( $form, $raw, $source );
    $errors = $result['errors'];
    $notes  = array();
    $form   = roci_form_mark_skipped( $form, $result['skipped'] ); // 1.12.0

    // 4. Rate limit — one per IP across every form (8.13.1).
    if ( roci_form_rate_limited( $form['id'] ) ) {
        roci_forms_count_blocked( 'rate_limited' );
        $notes[] = roci_form_string( 'rate_limited' );
    }

    // 5. The bot check (8.14.0: the active provider — Turnstile by default)
    // — only once everything else passes, so a token is not spent on a
    // submission that fails anyway. Not active (no keys, or "none") = skipped.
    $no_js     = false;
    $low_score = false;
    $score     = null;
    $bot       = roci_antibot();

    if ( $bot->is_active() && ! $errors && ! $notes ) {
        $token = isset( $input['token'] ) && is_scalar( $input['token'] ) ? sanitize_text_field( (string) $input['token'] ) : '';

        if ( '' !== $token ) {
            $check = $bot->verify( $token, $form['id'] );
            $score = isset( $check['score'] ) ? $check['score'] : null;

            if ( empty( $check['ok'] ) && 'score' === $check['reason'] && null !== $score && roci_forms_signal_on( 'low_score', $form['id'] ) ) {
                // 8.15.0: a score under the threshold FLAGS (every other part
                // of the check passed). A missing score still fails.
                $low_score = true;
            } elseif ( empty( $check['ok'] ) ) {
                // 8.13.1: a failed check uses up the sender's limit too, so
                // spraying tokens runs into it.
                roci_form_rate_count( $form['id'] );
                roci_forms_count_blocked( 'antibot_failed' );
                $notes[] = $bot->message( 'failed' );
            }
        } elseif ( $js ) {
            $notes[] = $bot->message( 'missing' );
        } else {
            $no_js = true; // No JavaScript, so no check could run (decision D2).
        }
    }

    $outcome['values'] = $result['values'];

    if ( $errors || $notes ) {
        $outcome['errors'] = $errors;
        $outcome['notes']  = $notes;
        return $outcome;
    }

    // 6. The verdict (8.15.0, forms-verdict.php): pass or flag from the
    // signals; roci_forms_verdict may also block.
    $verdict = roci_form_verdict( $form, $result['values'], array(
        'no_js'     => $no_js,
        'low_score' => $low_score,
        'score'     => $score,
        'js'        => (bool) $js,
        'elapsed'   => isset( $input['elapsed_ms'] ) ? roci_forms_elapsed_seconds( $input['elapsed_ms'] ) : null,
        'source'    => $source,
    ) );

    if ( 'block' === $verdict['verdict'] ) {
        // A site rule blocked it: not stored, counted, the visitor sees the
        // usual success (like the honeypot), and it uses up the sender's limit.
        roci_forms_count_blocked( 'verdict_blocked' );
        roci_form_rate_count( $form['id'] );
        $outcome['status']  = 'spam';
        $outcome['values']  = array();
        $outcome['variant'] = (int) roci_form_autoreply_pick( $form, $result['values'] )['variant'];
        return $outcome;
    }

    $held    = 'flag' === $verdict['verdict'];
    $post_id = roci_store_submission( $form, $result['values'], $held, $source, $verdict );

    if ( $held ) {
        roci_forms_count_blocked( 'flagged' );
    }

    if ( $post_id ) {
        // 8.13.1 / 8.15.0: a held or flagged submission stays in the admin and
        // is not mailed, unless the site opts back in.
        $notify = ! $held || (bool) apply_filters( 'roci_forms_notify_held', false, (int) $post_id, $form['id'] );

        if ( $notify ) {
            $mailed = roci_send_form_notification( $form, $result['values'], $post_id, $held, $verdict['reasons'] );
            update_post_meta( $post_id, '_roci_form_mailed', $mailed ? '1' : '0' );
        } else {
            roci_form_record_mail_skipped( $post_id );
        }

        // 8.35.0: tell the business it is waiting, unless it was mailed in full.
        if ( $held && ! empty( $form['held_alert'] ) && ! ( $notify && $mailed ) ) {
            roci_form_held_alert( $form, $post_id );
        }
    }

    roci_form_rate_count( $form['id'] );

    // 8.2.0 — the visitor's confirmation, ONLY here: every check passed and
    // the submission is stored (a store failure sends none). The matching
    // reply (variant) also picks the on-page success message.
    $pick = roci_form_autoreply_pick( $form, $result['values'] );
    if ( $post_id ) {
        roci_form_send_autoreply( $form, $result['values'], $post_id, $held, $verdict['reasons'] );
    }

    /**
     * After a submission is stored (and mailed, or not). $post_id is 0 when
     * the store failed.
     */
    do_action( 'roci_form_submitted', $form['id'], $result['values'], (int) $post_id );

    $outcome['status']  = 'sent';
    $outcome['post_id'] = (int) $post_id;
    $outcome['variant'] = (int) $pick['variant'];
    $outcome['lead']    = ! $held && $post_id;

    return $outcome;
}

/**
 * roci_validate_form()
 *
 * Every declared field, read from the posted roci_fields[], sanitised by
 * type and checked: required, maxlength, a valid email, a valid web address
 * (https:// added when the scheme is missing), a select value among its
 * options. Undeclared keys are ignored. 1.8.0: a phone number, a date, a
 * number, a radio and a checkbox too (the rules: forms-registry.php); a hidden
 * field is filled from $source and never read from $raw. Every value is a
 * string.
 *
 * @param  array  $form   The normalised form.
 * @param  array  $raw    roci_fields[] (unslashed).
 * @param  string $source 1.8.0: the page the form was sent from.
 * @return array{values: array<string, string>, errors: array<string, string>, skipped: array<string, bool>}
 *         skipped (1.12.0): the fields whose rule did not hold, id => true. One pass
 *         is enough: a rule only looks at earlier fields.
 */
function roci_validate_form( $form, $raw, $source = '' ) {
    $values  = array();
    $errors  = array();
    $skipped = array();

    foreach ( $form['fields'] as $id => $field ) {
        if ( 'hidden' === $field['type'] ) {
            $values[ $id ] = roci_form_source_value( $field['source'], $source );
            continue;
        }
        if ( ! roci_form_field_shown( $form, $id, $values, $skipped ) ) {
            $values[ $id ]  = '';
            $skipped[ $id ] = true;
            continue;
        }
        if ( 'checkbox' === $field['type'] ) {
            $checked       = roci_validate_checkbox( $field, isset( $raw[ $id ] ) ? $raw[ $id ] : null );
            $values[ $id ] = $checked['value'];
            if ( '' !== $checked['error'] ) {
                $errors[ $id ] = $checked['error'];
            }
            continue;
        }

        $value = isset( $raw[ $id ] ) && is_scalar( $raw[ $id ] ) ? (string) $raw[ $id ] : '';
        $value = 'textarea' === $field['type'] ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );

        $length = function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );

        if ( '' === trim( $value ) ) {
            if ( $field['required'] ) {
                // 1.6.0 (8.24.0): the message no longer repeats the label;
                // the error summary names the field ("{Label}: {message}").
                $errors[ $id ] = in_array( $field['type'], array( 'select', 'radio' ), true )
                    ? roci_form_select_error( $field )
                    : roci_form_string( 'required' );
            }
            $values[ $id ] = '';
            continue;
        }

        if ( $length > $field['maxlength'] ) {
            $errors[ $id ] = sprintf( roci_form_string( 'too_long' ), $field['maxlength'] );
        }

        switch ( $field['type'] ) {
            case 'email':
                if ( ! is_email( $value ) ) {
                    $errors[ $id ] = roci_form_string( 'email' );
                } else {
                    $value = sanitize_email( $value );
                }
                break;

            case 'url':
                $url = preg_match( '#^https?://#i', $value ) ? $value : 'https://' . $value;
                $host = (string) wp_parse_url( $url, PHP_URL_HOST );
                if ( ! filter_var( $url, FILTER_VALIDATE_URL ) || false === strpos( $host, '.' ) ) {
                    $errors[ $id ] = roci_form_string( 'url' );
                } else {
                    $value = esc_url_raw( $url, array( 'http', 'https' ) );
                }
                break;

            case 'tel':
                $value  = trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $value ) );
                $digits = strlen( preg_replace( '/\D/', '', $value ) );
                if ( ! preg_match( '/\A\+?[0-9 ().-]+\z/', $value ) || $digits < 7 || $digits > 15 ) {
                    $errors[ $id ] = roci_form_string( 'tel' );
                }
                break;

            case 'number':
                $error = roci_form_number_error( $field, $value );
                if ( '' !== $error ) {
                    $errors[ $id ] = $error;
                } else {
                    $clean = (string) ( 0 + $value ); // "007" and "5.0" are 7 and 5.
                    $value = false === stripos( $clean, 'e' ) ? $clean : $value;
                }
                break;

            case 'date':
                $min = roci_form_date_limit( $field, 'min' );
                $max = roci_form_date_limit( $field, 'max' );
                if ( ! roci_form_is_date( $value ) ) {
                    $errors[ $id ] = roci_form_string( 'date' );
                } elseif ( '' !== $min && $value < $min ) {
                    $errors[ $id ] = sprintf( roci_form_string( 'date_min' ), roci_form_format_date( $min ) );
                } elseif ( '' !== $max && $value > $max ) {
                    $errors[ $id ] = sprintf( roci_form_string( 'date_max' ), roci_form_format_date( $max ) );
                }
                break;

            case 'radio':
            case 'select':
                if ( ! array_key_exists( $value, $field['options'] ) ) {
                    $errors[ $id ] = roci_form_select_error( $field );
                    $value         = '';
                }
                break;
        }

        $values[ $id ] = $value;
    }

    return array( 'values' => $values, 'errors' => $errors, 'skipped' => $skipped );
}

/**
 * roci_form_mark_skipped()
 *
 * (internal, 1.12.0) The form for ONE submission: its skipped fields marked, which is
 * what roci_store_submission() and roci_send_form_notification() leave out.
 *
 * @param  array              $form
 * @param  array<string,bool> $skipped Field id => true.
 * @return array
 */
function roci_form_mark_skipped( $form, $skipped ) {
    foreach ( array_keys( $skipped ) as $id ) {
        $form['fields'][ $id ]['skipped'] = true;
    }

    return $form;
}

/**
 * roci_validate_checkbox()
 *
 * (internal, 1.8.0) A checkbox field's value and error. A group posts an array:
 * the ticked option values, in the declared order, joined by ","; a value that
 * is not an option is an error. A single box is "1" or "".
 *
 * @param  array $field The normalised field.
 * @param  mixed $raw   roci_fields[{id}], unslashed.
 * @return array{value: string, error: string}
 */
function roci_validate_checkbox( $field, $raw ) {
    $sent = array();
    foreach ( is_array( $raw ) ? $raw : array( $raw ) as $one ) {
        $one = is_scalar( $one ) ? sanitize_text_field( (string) $one ) : '';
        if ( '' !== $one ) {
            $sent[] = $one;
        }
    }

    if ( ! $field['options'] ) {
        return array(
            'value' => $sent ? '1' : '',
            'error' => ! $sent && $field['required'] ? roci_form_string( 'consent_required' ) : '',
        );
    }

    $known = array_values( array_intersect( array_map( 'strval', array_keys( $field['options'] ) ), $sent ) );
    $error = '';

    if ( array_diff( $sent, $known ) ) {
        $error = roci_form_select_error( $field );
    } elseif ( ! $known && $field['required'] ) {
        $error = roci_form_string( 'checkbox_required' );
    }

    return array( 'value' => implode( ',', $known ), 'error' => $error );
}

/**
 * roci_form_number_error()
 *
 * (internal, 1.8.0) What is wrong with a number, or ''. A plain decimal (at
 * most 15 digits before the point), within min and max, on the step counted
 * from min (or 0), as a browser counts it.
 *
 * @param  array  $field
 * @param  string $value Not empty.
 * @return string
 */
function roci_form_number_error( $field, $value ) {
    if ( ! preg_match( '/\A-?\d{1,15}(\.\d{1,10})?\z/', $value ) ) {
        return roci_form_string( 'number' );
    }

    $number = (float) $value;

    if ( '' !== $field['min'] && $number < (float) $field['min'] ) {
        return sprintf( roci_form_string( 'number_min' ), $field['min'] );
    }
    if ( '' !== $field['max'] && $number > (float) $field['max'] ) {
        return sprintf( roci_form_string( 'number_max' ), $field['max'] );
    }
    if ( 'any' !== $field['step'] ) {
        $steps = ( $number - (float) $field['min'] ) / (float) $field['step'];
        if ( abs( $steps - round( $steps ) ) > 0.000001 ) {
            return '1' === $field['step'] ? roci_form_string( 'number_whole' ) : sprintf( roci_form_string( 'number_step' ), $field['step'] );
        }
    }

    return '';
}

/**
 * roci_form_source_value()
 *
 * (internal, 1.8.0) A hidden field's value: the title or the address of the
 * page the form was sent from. The page POST knows its page (the main query).
 * The background submit only has the address the browser names, already limited
 * to this site (roci_forms_rest_source()): it is looked up, and only a
 * published, public page counts. So a sender can at most name another real page
 * of this site, never write text of their own.
 *
 * No such page (an archive, a search): the title is '', the address the
 * source's, without its query string.
 *
 * @param  string $what   page_title | page_url
 * @param  string $source
 * @return string
 */
function roci_form_source_value( $what, $source ) {
    if ( '' === (string) $source ) {
        return '';
    }

    if ( did_action( 'wp' ) ) {
        $post_id = is_singular() || ( is_home() && ! is_front_page() ) ? (int) get_queried_object_id() : 0;
    } else {
        $post_id = (int) url_to_postid( $source );
    }

    $post = $post_id ? get_post( $post_id ) : null;
    $post = $post && 'publish' === $post->post_status && is_post_type_viewable( $post->post_type ) ? $post : null;

    if ( 'page_title' === $what ) {
        return $post ? sanitize_text_field( html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ) ) : '';
    }

    $url = $post ? (string) get_permalink( $post ) : '';

    return esc_url_raw( '' !== $url ? $url : (string) strtok( $source, '?#' ) );
}

/** The object-cache group of the atomic rate-limit counters (8.13.1). */
const ROCI_FORMS_RATE_GROUP = 'roci_forms_rl';

/**
 * roci_form_rate_key()
 *
 * (internal) The rate-limit key for this client: a hash, never the IP. ONE
 * key per IP across every form (8.13.1 — it was per IP and form). '' when no
 * IP can be read (the limit is then skipped).
 *
 * @param  string $form_id Unused since 8.13.1; kept for the signature.
 * @return string
 */
function roci_form_rate_key( $form_id = '' ) {
    $ip = roci_forms_client_ip();

    return '' === $ip ? '' : 'roci_rl_' . md5( wp_hash( $ip ) );
}

/**
 * roci_form_rate_settings()
 *
 * (internal) The limit, through roci_form_rate_limit (decision D14: 5 per 10
 * minutes). The count is shared by every form; $form_id is the form being
 * sent, so a per-form filter sets the limit that form's submit is held to.
 *
 * @param  string $form_id
 * @return array{count: int, window: int}
 */
function roci_form_rate_settings( $form_id ) {
    $limit = apply_filters( 'roci_form_rate_limit', array( 'count' => 5, 'window' => 10 * MINUTE_IN_SECONDS ), $form_id );

    return array(
        'count'  => isset( $limit['count'] ) ? max( 1, (int) $limit['count'] ) : 5,
        'window' => isset( $limit['window'] ) ? max( 60, (int) $limit['window'] ) : 10 * MINUTE_IN_SECONDS,
    );
}

/**
 * roci_form_rate_atomic()
 *
 * (internal) Whether the counter lives in a persistent object cache (Object
 * Cache Pro / Redis on Cloudways). Two paths, one behaviour:
 *
 *   OBJECT CACHE  wp_cache_add( key, 0, group, window ) starts a FIXED window
 *                 (a no-op while the key exists), then wp_cache_incr() adds
 *                 one atomically — concurrent requests cannot both read 4 and
 *                 write 5. Redis keeps the key's expiry on an increment.
 *   TRANSIENT     no persistent cache: the 8.13.0 transient, read then
 *                 written (not atomic), with the window's remaining time as
 *                 its expiry.
 *
 * @return bool
 */
function roci_form_rate_atomic() {
    return function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache();
}

/**
 * roci_form_rate_limited()
 *
 * Whether this client has used up its window. Counted: sent submissions
 * (held ones too) and, since 8.13.1, failed bot checks (any provider). A visitor
 * fixing field errors is never counted, so never locked out.
 *
 * @param  string $form_id
 * @return bool
 */
function roci_form_rate_limited( $form_id ) {
    $key = roci_form_rate_key( $form_id );

    if ( '' === $key ) {
        return false;
    }

    $count = roci_form_rate_settings( $form_id )['count'];

    if ( roci_form_rate_atomic() ) {
        $n = wp_cache_get( $key, ROCI_FORMS_RATE_GROUP );

        return false !== $n && (int) $n >= $count;
    }

    $hit = get_transient( $key );

    return is_array( $hit ) && (int) $hit['n'] >= $count;
}

/**
 * roci_form_rate_count()
 *
 * (internal) Count one hit against this client's window: a sent submission or
 * a failed bot check. A FIXED window from the first hit. See
 * roci_form_rate_atomic() for the two storage paths.
 *
 * @param string $form_id
 */
function roci_form_rate_count( $form_id ) {
    $key = roci_form_rate_key( $form_id );

    if ( '' === $key ) {
        return;
    }

    $limit = roci_form_rate_settings( $form_id );

    if ( roci_form_rate_atomic() ) {
        wp_cache_add( $key, 0, ROCI_FORMS_RATE_GROUP, $limit['window'] );

        if ( false === wp_cache_incr( $key, 1, ROCI_FORMS_RATE_GROUP ) ) {
            // Evicted between the add and the increment: start again at 1.
            wp_cache_set( $key, 1, ROCI_FORMS_RATE_GROUP, $limit['window'] );
        }

        return;
    }

    $hit = get_transient( $key );
    $hit = is_array( $hit ) ? $hit : array( 'n' => 0, 'start' => time() );

    $hit['n']++;
    set_transient( $key, $hit, max( 1, $limit['window'] - ( time() - (int) $hit['start'] ) ) );
}

/**
 * roci_forms_turnstile_hostnames()
 *
 * (internal) The hostnames a Turnstile token may have been solved on: the
 * site's host, with and without "www.", lower-case, through
 * roci_antibot_allowed_hostnames (8.14.0) and then
 * roci_turnstile_allowed_hostnames( $hosts, $form_id ) — add a staging host
 * there, or Cloudflare's test hostname while testing with its test keys.
 * Kept for callers of 8.13.1; the provider class does the work.
 *
 * @param  string $form_id
 * @return string[]
 */
function roci_forms_turnstile_hostnames( $form_id = '' ) {
    return ( new Roci_Antibot_Turnstile() )->hostnames( $form_id );
}

/**
 * roci_verify_turnstile()
 *
 * Cloudflare's server-side check of a Turnstile token, as a bool. Since
 * 8.14.0 a wrapper over Roci_Antibot_Turnstile::verify(), which reads the
 * secret from the constants itself ($secret is kept for the signature). A
 * FAIL (decision D3: an unreachable Cloudflare is a failed check) on a
 * network error or timeout, a non-200, success !== true, a hostname not
 * accepted, or — with a form id — an action other than
 * roci_forms_turnstile_action(). Timeout 5 s (roci_antibot_timeout, then
 * roci_turnstile_timeout).
 *
 * @param  string $token
 * @param  string $secret  Unused since 8.14.0.
 * @param  string $form_id The form the token must have been solved for.
 * @return bool
 */
function roci_verify_turnstile( $token, $secret = '', $form_id = '' ) {
    $check = ( new Roci_Antibot_Turnstile() )->verify( $token, $form_id );

    return ! empty( $check['ok'] );
}

/**
 * roci_forms_blocked_types()
 *
 * (internal) The blocked-attempt counters, type => admin label. 8.14.0:
 * turnstile_failed became the provider-neutral antibot_failed;
 * roci_forms_blocked() still reads the old key.
 *
 * @return array<string, string>
 */
function roci_forms_blocked_types() {
    return array(
        'honeypot'        => __( 'honeypot', 'rocinante' ),
        'antibot_failed'  => __( 'failed security check', 'rocinante' ),
        'rate_limited'    => __( 'rate limited', 'rocinante' ),
        'verdict_blocked' => __( 'blocked by a site rule', 'rocinante' ), // 8.15.0: roci_forms_verdict → block
        'flagged'         => __( 'flagged', 'rocinante' ),               // 8.15.0: stored, held, not emailed
    );
}

/**
 * roci_forms_blocked()
 *
 * The blocked-attempt counters (8.13.1), normalised: array( 'since' => unix
 * time counting started (0 = never), 'counts' => type => int, 'last' => type
 * => unix time of the last hit (0 = none) ). Stored in the option
 * roci_forms_blocked, autoload off. Totals only: no IP, no email, no text.
 *
 * 8.14.0: a stored turnstile_failed (8.13.1) is added into antibot_failed,
 * its last hit kept when later; the next write stores antibot_failed only,
 * so nothing is counted twice and nothing is lost.
 *
 * @return array{since: int, counts: array<string, int>, last: array<string, int>}
 */
function roci_forms_blocked() {
    $stored = get_option( 'roci_forms_blocked', array() );
    $stored = is_array( $stored ) ? $stored : array();
    $data   = array( 'since' => isset( $stored['since'] ) ? (int) $stored['since'] : 0, 'counts' => array(), 'last' => array() );

    foreach ( array_keys( roci_forms_blocked_types() ) as $type ) {
        $data['counts'][ $type ] = isset( $stored['counts'][ $type ] ) ? (int) $stored['counts'][ $type ] : 0;
        $data['last'][ $type ]   = isset( $stored['last'][ $type ] ) ? (int) $stored['last'][ $type ] : 0;
    }

    if ( isset( $stored['counts']['turnstile_failed'] ) ) {
        $data['counts']['antibot_failed'] += (int) $stored['counts']['turnstile_failed'];
    }
    if ( isset( $stored['last']['turnstile_failed'] ) ) {
        $data['last']['antibot_failed'] = max( $data['last']['antibot_failed'], (int) $stored['last']['turnstile_failed'] );
    }

    return $data;
}

/**
 * roci_forms_count_blocked()
 *
 * (internal) Add one to a blocked-attempt counter. The first hit creates the
 * option (autoload off) and starts the "since" date. Read-then-write, so two
 * simultaneous hits may count as one — these are indicative totals.
 *
 * @param string $type honeypot | antibot_failed | rate_limited | verdict_blocked |
 *                     flagged (8.15.0; a flag is stored, but counted here too)
 *                     ('turnstile_failed', 8.13.1's name, counts as antibot_failed)
 */
function roci_forms_count_blocked( $type ) {
    if ( 'turnstile_failed' === $type ) {
        $type = 'antibot_failed';
    }

    if ( ! array_key_exists( $type, roci_forms_blocked_types() ) ) {
        return;
    }

    $exists = false !== get_option( 'roci_forms_blocked', false );
    $data   = roci_forms_blocked();
    $now    = time();

    if ( ! $data['since'] ) {
        $data['since'] = $now;
    }

    $data['counts'][ $type ]++;
    $data['last'][ $type ] = $now;

    if ( $exists ) {
        update_option( 'roci_forms_blocked', $data, false );
    } else {
        add_option( 'roci_forms_blocked', $data, '', false );
    }
}

/**
 * roci_form_role_value()
 *
 * (internal) The submitted value of the field carrying a role, or ''. 1.8.0:
 * with no name-role field, the name is first_name + last_name.
 *
 * @param  array  $form
 * @param  array  $values
 * @param  string $role name | email | site | first_name | last_name
 * @return string
 */
function roci_form_role_value( $form, $values, $role ) {
    if ( 'name' === $role && ! isset( $form['roles']['name'] ) ) {
        return trim( roci_form_role_value( $form, $values, 'first_name' ) . ' ' . roci_form_role_value( $form, $values, 'last_name' ) );
    }

    $id = isset( $form['roles'][ $role ] ) ? $form['roles'][ $role ] : '';

    return ( '' !== $id && isset( $values[ $id ] ) ) ? (string) $values[ $id ] : '';
}

/**
 * roci_form_recipients()
 *
 * (1.10.0) Where a form's notification goes: the form's own recipient (one or
 * several) → roci_mail_recipient() (8.1.0: Theme Settings → Mail → Form
 * notifications to → the 8.0.x Integrations → Forms → Send Submissions To → the
 * Business email → admin_email), then roci_form_recipient. array() when nothing
 * valid is set.
 *
 * 1.13.0: a deleted form ('gone', roci_submission_form()) has only what the filter gives:
 * nobody chose the site's default address for it.
 *
 * @param  array $form
 * @param  array $values field id => value, for the filter.
 * @return string[]
 */
function roci_form_recipients( $form, $values = array() ) {
    $to = implode( ', ', roci_forms_address_list( $form['recipient'] ) );

    if ( '' === $to && empty( $form['gone'] ) ) {
        $to = roci_mail_recipient();
    }

    /**
     * @param string $to      One address, or several separated by ", ". Return
     *                        the same, or an array.
     * @param string $form_id
     * @param array  $values  8.35.0: the submitted values, e.g. to route by an
     *                        answer. array() when there is no submission.
     */
    return roci_forms_address_list( apply_filters( 'roci_form_recipient', $to, $form['id'], $values ) );
}

/**
 * roci_form_recipient_for()
 *
 * (internal) The first of roci_form_recipients(): the auto-reply's Reply-To and
 * the preview's address. '' when there is none.
 *
 * @param  array $form
 * @param  array $values
 * @return string
 */
function roci_form_recipient_for( $form, $values = array() ) {
    $to = roci_form_recipients( $form, $values );

    return $to ? $to[0] : '';
}

/**
 * roci_form_header_name()
 *
 * (internal, 1.9.1) A person's name for an address header, Name <address>.
 * Control characters (CR and LF first of all), double quotes, backslashes and
 * the characters that separate addresses become spaces; apostrophes and accents
 * stay. NOT quoted here: PHPMailer quotes or encodes the name when it needs it.
 *
 * @param  string $name
 * @return string
 */
function roci_form_header_name( $name ) {
    $name = preg_replace( '/[\x00-\x1F\x7F"\\\\<>,;]/', ' ', (string) $name );

    return trim( preg_replace( '/ {2,}/', ' ', $name ) );
}

/**
 * roci_form_no_recipient_text()
 *
 * (1.13.0) Why a form's notification has nowhere to go.
 *
 * @param  array $form
 * @return string
 */
function roci_form_no_recipient_text( $form ) {
    return ! empty( $form['gone'] )
        ? __( 'Its form was deleted, so it has no address: type one under "Send again".', 'rocinante' )
        : __( 'No valid recipient address (Theme Settings → Mail).', 'rocinante' );
}

/**
 * roci_send_form_notification()
 *
 * The plain-text email to the business: every field (1.12.0: that was shown), the page it came from,
 * and a link to the stored submission. Reply-To is the visitor (the email
 * role, re-validated, CR/LF stripped); From stays the SITE's sender (Theme
 * Settings → Mail through the mail module, 8.1.0) — never the visitor's
 * address, which would fail SPF / DMARC.
 *
 * DELIVERY IS RECORDED ON THE SUBMISSION (8.1.0): _roci_mail_status 'sent' |
 * 'failed', and on failure _roci_mail_error — the wp_mail_failed / PHPMailer
 * text (password scrubbed), or "no recipient". The Submissions list shows it.
 * The submission itself is stored before this runs, whatever happens here.
 *
 * @param  array $form
 * @param  array $values
 * @param  int   $post_id
 * @param  bool  $held    Held or flagged (only reached through roci_forms_notify_held).
 * @param  array|null $reasons 8.15.0: the verdict's reason slugs. With no_js
 *                       (or null, the 8.14.0 call) the subject is prefixed
 *                       "[Unverified]" and the no-JavaScript line is added;
 *                       other reasons prefix "[Flagged]" and list them.
 * @return bool  Whether wp_mail() accepted it (false with no valid recipient).
 */
function roci_send_form_notification( $form, $values, $post_id, $held, $reasons = null ) {
    $mail = roci_form_notification( $form, $values, $post_id, $held, $reasons );

    if ( ! $mail['to'] ) {
        roci_form_record_mail( $post_id, false, roci_form_no_recipient_text( $form ) );
        return false;
    }

    $result = roci_mail_send_capturing( 1 === count( $mail['to'] ) ? $mail['to'][0] : $mail['to'], $mail['subject'], $mail['body'], $mail['headers'], array(), array( 'type' => 'notification', 'submission' => $post_id ) );

    roci_form_record_mail( $post_id, $result['ok'], $result['error'] );

    return $result['ok'];
}

/**
 * roci_form_notification()
 *
 * (1.13.0) The email roci_send_form_notification() describes, built and not sent.
 *
 * @param  array      $form
 * @param  array      $values
 * @param  int        $post_id
 * @param  bool       $held
 * @param  array|null $reasons
 * @param  array|null $again   When it is sent again: 'to' => '' for the form's recipients and
 *                             their copies, or the one address that replaces them all.
 * @return array{to: string[], subject: string, body: string, headers: string[]} An empty
 *                             'to': there is nobody to send it to.
 */
function roci_form_notification( $form, $values, $post_id, $held, $reasons = null, $again = null ) {
    $no_js   = $held && ( null === $reasons || in_array( 'no_js', (array) $reasons, true ) );
    $flagged = $held ? array_values( array_diff( (array) $reasons, array( 'no_js' ) ) ) : array();
    $only    = $again && '' !== $again['to'];
    $to      = $only ? array( $again['to'] ) : roci_form_recipients( $form, $values );

    if ( ! $to ) {
        return array( 'to' => array(), 'subject' => '', 'body' => '', 'headers' => array() );
    }

    $site  = wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES );
    $name  = roci_form_role_value( $form, $values, 'name' );
    $email = roci_form_role_value( $form, $values, 'email' );
    $who   = '' !== $name ? $name : ( '' !== $email ? $email : __( 'a visitor', 'rocinante' ) );

    if ( '' !== $form['subject'] ) {
        $subject = roci_form_fill_subject( $form, $values, $form['subject'] );
    } else {
        /* translators: 1: site name, 2: form label, 3: sender name or email. */
        $subject = sprintf( __( '[%1$s] New %2$s from %3$s', 'rocinante' ), $site, $form['label'], $who );
    }

    $subject = (string) apply_filters( 'roci_form_email_subject', $subject, $form['id'], $values );

    if ( $no_js ) {
        $subject = __( '[Unverified]', 'rocinante' ) . ' ' . $subject;
    } elseif ( $flagged ) {
        $subject = __( '[Flagged]', 'rocinante' ) . ' ' . $subject;
    }

    if ( $again ) {
        $subject = __( '[Resent]', 'rocinante' ) . ' ' . $subject;
    }

    $subject = roci_forms_one_line( $subject ); // 1.11.0: with tags or not, whatever the filter returned.

    $lines = array();
    if ( $again ) {
        /* translators: %s: date and time. */
        $lines[] = sprintf( __( 'Sent again. This is not a new message: it first arrived on %s.', 'rocinante' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) get_post_time( 'U', true, $post_id ) ) );
        $lines[] = '';
    }
    foreach ( $form['fields'] as $id => $field ) {
        if ( ! empty( $field['skipped'] ) ) {
            continue;
        }
        $value = roci_form_display_value( $field, isset( $values[ $id ] ) ? $values[ $id ] : '' );
        $value = '' !== $value ? $value : '—';
        $lines[] = 'textarea' === $field['type'] ? $field['label'] . ":\n" . $value . "\n" : $field['label'] . ': ' . $value;
    }

    $lines[] = '';
    $lines[] = '—';
    if ( $no_js ) {
        $lines[] = __( 'Unverified: the visitor\'s browser did not run JavaScript, so the security check could not run. Treat with care.', 'rocinante' );
    }
    if ( $flagged ) {
        /* translators: %s: the reasons in plain words, e.g. "sent too fast, 4 links". */
        $lines[] = sprintf( __( 'Flagged: %s. It may be spam; treat with care.', 'rocinante' ), roci_forms_reasons_text( $flagged, $form, $values ) );
    }
    /* translators: %s: the URL of the page the form was sent from. */
    $lines[] = sprintf( __( 'Sent from: %s', 'rocinante' ), (string) get_post_meta( $post_id, '_roci_form_source', true ) );
    /* translators: %s: the wp-admin URL of the stored submission. */
    $lines[] = sprintf( __( 'Stored at: %s', 'rocinante' ), admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' ) );

    $headers = array( 'Content-Type: text/plain; charset=UTF-8' );

    if ( is_email( $email ) ) {
        $reply_name = roci_form_header_name( $name );
        $headers[]  = 'Reply-To: ' . ( '' !== $reply_name ? $reply_name . ' ' : '' ) . '<' . $email . '>';
    }

    // 1.10.0: copies, never to an address already on the message.
    $seen = array_map( 'strtolower', $to );
    foreach ( $only ? array() : array( 'cc' => 'Cc', 'bcc' => 'Bcc' ) as $key => $header ) {
        foreach ( roci_forms_address_list( isset( $form[ $key ] ) ? $form[ $key ] : '' ) as $address ) {
            if ( ! in_array( strtolower( $address ), $seen, true ) ) {
                $seen[]    = strtolower( $address );
                $headers[] = $header . ': ' . $address;
            }
        }
    }

    return array( 'to' => $to, 'subject' => $subject, 'body' => implode( "\n", $lines ), 'headers' => $headers );
}

/**
 * roci_form_record_mail()
 *
 * (internal) Store a notification's delivery on its submission.
 *
 * @param int    $post_id
 * @param bool   $ok
 * @param string $error   Already scrubbed of credentials.
 */
function roci_form_record_mail( $post_id, $ok, $error = '' ) {
    if ( ! $post_id ) {
        return;
    }

    update_post_meta( $post_id, '_roci_mail_status', $ok ? 'sent' : 'failed' );

    if ( $ok ) {
        delete_post_meta( $post_id, '_roci_mail_error' );
    } else {
        update_post_meta( $post_id, '_roci_mail_error', wp_slash( sanitize_text_field( roci_mail_scrub( $error ) ) ) );
    }
}

/**
 * roci_form_record_mail_skipped()
 *
 * (internal, 8.13.1) A held submission that was deliberately not mailed:
 * _roci_mail_status 'skipped' (the list shows "Not sent (held)"), no error.
 * _roci_form_mailed stays '0' from the insert.
 *
 * @param int $post_id
 */
function roci_form_record_mail_skipped( $post_id ) {
    if ( ! $post_id ) {
        return;
    }

    update_post_meta( $post_id, '_roci_mail_status', 'skipped' );
    delete_post_meta( $post_id, '_roci_mail_error' );
}
