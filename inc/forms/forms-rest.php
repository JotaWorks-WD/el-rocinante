<?php
/**
 * Forms — the background submit: POST /wp-json/roci/v1/form/{id}
 *
 * forms.js (8.0.1) sends a form here with fetch() when JavaScript is
 * available, so a submission never reloads the page; the page POST
 * (forms-handler.php) stays exactly as it was for everyone else and is the
 * fallback whenever this call fails.
 *
 * SAME PIPELINE: roci_process_form_submission() — honeypot, fields, rate
 * limit, the bot check, store, mail, roci_form_submitted. Only the transport
 * differs. The browser ran JavaScript by definition, so a missing token is
 * the provider's "missing" message, never "held".
 *
 * BODY: the form itself as multipart/form-data (new FormData( form )) — the
 * same names as the page POST (roci_fields[…], roci_website, and the active
 * provider's token field: cf-turnstile-response, or roci_recaptcha_token
 * filled by forms.js just before the send, and roci_elapsed_ms, 8.15.0) plus
 * roci_source, the page URL
 * (kept only when it is on this site; else the referer, else the home URL).
 *
 * REPLY (JSON):
 *   200  { ok: true,  form, message, classes: { success: [] }, lead }
 *        — also for a blocked send: the same status and message; only lead
 *        (8.32.1: true = passed and stored) differs, for the conversion event
 *   422  { ok: false, lead: false, form, errors: { field id: message }, notes: [ … ],
 *          summary: "There are 2 problems with your message" }
 *   404  { ok: false, code: "roci_form_unknown", … as a 422, the message in notes }
 *   403  the same, code "roci_form_preview": sent from a form preview
 *
 * PUBLIC AND UNCACHEABLE: no auth (an anonymous contact form; no nonce, like
 * the page POST — decision D4). Every reply sends no-cache headers,
 * X-LiteSpeed-Cache-Control: no-cache and LiteSpeed's
 * litespeed_control_set_nocache, so neither the browser nor the page cache
 * ever stores one. Registered only when the child opted in to roci-forms.
 *
 * 1.1.0 (8.2.0) — the success message is the matched auto-reply variant's
 * success_message when it has one.
 *
 * 1.2.0 (8.14.0) — the token is read by the active anti-bot provider
 * (roci_antibot()->token_from_request()).
 *
 * 1.3.0 (8.15.0) — passes roci_elapsed_ms (forms.js's load-to-submit time) to
 * the pipeline for the too_fast signal. A submission a site rule blocks
 * (roci_forms_verdict) gets the same 200 success as the honeypot.
 *
 * 1.4.0 (8.24.0) — the error reply gains `lines`: field id => the summary
 * line ("{Label}: {message}", roci_form_summary_lines()), so forms.js draws
 * the summary with the page's own text.
 *
 * 1.5.0 (8.32.1) — every submission's reply carries `lead`; a blocked send
 * gets its auto-reply variant's message, as a real one does.
 *
 * 1.5.1 (8.34.0) — the source page also loses roci_at.
 *
 * 1.6.0 (8.37.0) — the reply for an unknown form carries a message, in the shape
 * of a 422, so forms.js shows it in place; a send from a form preview is refused.
 *
 * File:    inc/forms/forms-rest.php
 * Version: 1.6.0
 * Updated: 2026-12-23
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_forms_register_rest()
 *
 * The route, only when roci-forms is on.
 */
function roci_forms_register_rest() {
    if ( ! roci_forms_enabled() ) {
        return;
    }

    register_rest_route( 'roci/v1', '/form/(?P<id>[a-z0-9_-]+)', array(
        'methods'             => 'POST',
        'callback'            => 'roci_forms_rest_submit',
        'permission_callback' => '__return_true',
        'args'                => array(
            'id' => array(
                'sanitize_callback' => 'sanitize_key',
            ),
        ),
    ) );
}
add_action( 'rest_api_init', 'roci_forms_register_rest' );

/**
 * roci_forms_rest_submit()
 *
 * @param  WP_REST_Request $request
 * @return WP_REST_Response
 */
function roci_forms_rest_submit( $request ) {
    nocache_headers();
    do_action( 'litespeed_control_set_nocache', 'roci-forms: background submission' );

    $form = roci_get_form( (string) $request['id'] );

    // The REST server has already unslashed the body params.
    $params  = (array) $request->get_body_params();
    $from    = isset( $params['roci_source'] ) && is_scalar( $params['roci_source'] ) ? (string) $params['roci_source'] : '';
    $preview = false !== strpos( $from, 'roci_form_preview=' );

    if ( ! $form || $preview ) {
        return roci_forms_rest_response( array(
            'ok'      => false,
            'code'    => $form ? 'roci_form_preview' : 'roci_form_unknown',
            'lead'    => false,
            'form'    => sanitize_key( (string) $request['id'] ),
            'errors'  => (object) array(),
            'lines'   => (object) array(),
            'notes'   => array( roci_form_string( $form ? 'preview' : 'unavailable' ) ),
            'summary' => roci_form_string( 'not_sent_title' ),
        ), $form ? 403 : 404 );
    }

    $outcome = roci_process_form_submission(
        $form,
        array(
            'fields'  => isset( $params['roci_fields'] ) && is_array( $params['roci_fields'] ) ? $params['roci_fields'] : array(),
            'website' => isset( $params['roci_website'] ) && is_scalar( $params['roci_website'] ) ? (string) $params['roci_website'] : '',
            'token'      => roci_antibot()->token_from_request( $params ),
            'elapsed_ms' => isset( $params['roci_elapsed_ms'] ) ? $params['roci_elapsed_ms'] : null,
        ),
        true,
        roci_forms_rest_source( $from )
    );

    if ( 'error' === $outcome['status'] ) {
        return roci_forms_rest_response( array(
            'ok'      => false,
            'lead'    => false,
            'form'    => $form['id'],
            'errors'  => (object) $outcome['errors'],
            // 1.4.0 (8.24.0): each field's summary line, "{Label}: {message}",
            // built by the same function as the page's summary.
            'lines'   => (object) roci_form_summary_lines( $form, $outcome['errors'] ),
            'notes'   => array_values( $outcome['notes'] ),
            'summary' => roci_form_errors_title( count( $outcome['errors'] ) + count( $outcome['notes'] ) ),
        ), 422 );
    }

    // 'sent' and 'spam' look identical to the visitor: only `lead` differs.
    $classes = roci_get_form_classes( $form['id'] );

    return roci_forms_rest_response( array(
        'ok'      => true,
        'form'    => $form['id'],
        'message' => roci_form_success_message_for( $form, (int) $outcome['variant'] ),
        'classes' => array( 'success' => array_values( $classes['success'] ) ),
        'lead'    => (bool) $outcome['lead'],
    ), 200 );
}

/**
 * roci_forms_rest_response()
 *
 * (internal) A JSON reply that nothing may cache.
 *
 * @param  array $data
 * @param  int   $status
 * @return WP_REST_Response
 */
function roci_forms_rest_response( $data, $status ) {
    $response = new WP_REST_Response( $data, $status );
    $response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
    $response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );

    return $response;
}

/**
 * roci_forms_rest_source()
 *
 * (internal) The page a background submission came from, for the stored
 * submission and the email: the posted roci_source when it is on this site,
 * else the referer when it is, else the home URL. Fragment and roci_sent
 * removed.
 *
 * @param  string $posted
 * @return string
 */
function roci_forms_rest_source( $posted ) {
    $home = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );

    foreach ( array( $posted, (string) wp_get_raw_referer() ) as $candidate ) {
        $url = esc_url_raw( trim( $candidate ), array( 'http', 'https' ) );

        if ( '' === $url || strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) !== $home ) {
            continue;
        }

        $url = strtok( $url, '#' );

        return remove_query_arg( array( 'roci_sent', 'roci_v', 'roci_ok', 'roci_at' ), $url );
    }

    return home_url( '/' );
}
