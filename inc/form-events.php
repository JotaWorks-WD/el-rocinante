<?php
/**
 * Form events — a GA4 / GTM conversion event when a form is sent (roci-form-events)
 *
 * OPT-IN: loaded only when the child declares
 *
 *     add_theme_support( 'roci-form-events' );
 *
 * (el_rocinante_load_form_events(), functions.php). Without it nothing here
 * runs. With it, dist/js/form-events.js loads on the front end, but only when
 * the parent prints a Google tag (roci_analytics_ids(), inc/analytics.php).
 *
 * THE EVENT: generate_lead (GA4's recommended event for a lead), with
 *   form_id      the form's id
 *   form_name    its label (roci-forms) or title (Gravity Forms)
 *   form_system  "roci" | "gravity"
 *   page_path    the page's path, without the query string
 * Never a field value, an entry id or anything else about the visitor.
 *
 * WHERE IT GOES — one place, never both: gtag( 'event', … ) when the parent
 * prints the GA4 tag, else dataLayer.push( { event: 'generate_lead', … } ) when
 * it prints GTM. GTM then needs a Custom Event trigger on generate_lead and a
 * GA4 event tag; in GA4, mark generate_lead as a key event.
 *
 * ROCI-FORMS. The browser's own success: forms.js fires roci:form-sent after a
 * background submit; a page POST is matched to its ?roci_sent={id} page through
 * sessionStorage, so a reload or a shared link sends nothing. The server says
 * what is a lead (1.0.1, 8.32.1): the reply's `lead`, or on that page roci_ok, the
 * one-time token the browser made for this submit (never a fixed value).
 * A blocked send (honeypot, a roci_forms_verdict block) reads like a success to
 * the visitor but is not one; nor is a held or flagged message.
 *
 * GRAVITY FORMS. The signal is made on the server, where an entry is known to
 * be real: gform_confirmation adds an empty, hidden marker with a one-time id
 * to a text confirmation; the script sends the event when a marker appears in
 * the page, however it got there (a page POST, either AJAX method, a popup).
 * No marker for an empty entry (GF's honeypot) or one marked spam. A same-site
 * page / redirect confirmation carries ?roci_lead= instead, which the script
 * reads and removes from the address; an off-site one cannot be tracked.
 * gform_after_submission is not used (it runs for spam too, and nothing it does
 * reaches the browser), nor is gform_confirmation_loaded (AJAX forms only).
 *
 * CONSENT: the parent has no consent handling. The event follows the Google
 * tag: wherever the tag loads, the event is sent.
 *
 * File:    inc/form-events.php
 * Version: 1.0.1
 * Updated: 2026-12-22
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_form_events_target()
 *
 * Which tag takes the event: 'ga', 'gtm', or '' (no Google tag printed).
 *
 * @return string
 */
function roci_form_events_target() {
    $ids = roci_analytics_ids();

    if ( $ids['load_ga'] ) {
        return 'ga';
    }

    return $ids['load_gtm'] ? 'gtm' : '';
}

/**
 * roci_form_events_name()
 *
 * Internal. A form's name as one line of plain text, at most 100 characters
 * (GA4's limit for a parameter value).
 *
 * @param  mixed $name
 * @return string
 */
function roci_form_events_name( $name ) {
    $name = is_scalar( $name ) ? trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $name ) ) ) : '';

    return preg_match( '/^.{0,100}/us', $name, $m ) ? $m[0] : '';
}

/**
 * roci_form_events_enqueue()
 *
 * On wp_enqueue_scripts: the script and its config, on every front-end page
 * (a form can be in a popup or a widget anywhere). Nothing without a tag.
 */
function roci_form_events_enqueue() {
    $target = roci_form_events_target();

    if ( '' === $target ) {
        return;
    }

    $forms = array();
    if ( function_exists( 'roci_forms_enabled' ) && roci_forms_enabled() ) {
        foreach ( roci_get_forms() as $form ) {
            $forms[ $form['id'] ] = roci_form_events_name( $form['label'] );
        }
    }

    wp_enqueue_script(
        'el-rocinante-form-events',
        get_template_directory_uri() . '/dist/js/form-events.js',
        array(),
        filemtime( get_template_directory() . '/dist/js/form-events.js' ),
        true
    );
    wp_localize_script( 'el-rocinante-form-events', 'rociFormEvents', array(
        'target'  => $target,
        'forms'   => (object) $forms,
        'gravity' => class_exists( 'GFForms' ) ? '1' : '',
    ) );
}
add_action( 'wp_enqueue_scripts', 'roci_form_events_enqueue' );

/**
 * roci_form_events_same_site()
 *
 * Internal. Whether a confirmation's address is on this site: a path from the
 * root, or an http(s) URL on the site's host.
 *
 * @param  string $url
 * @return bool
 */
function roci_form_events_same_site( $url ) {
    if ( preg_match( '#^/(?![/\\\\])#', $url ) ) {
        return true;
    }

    $scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
    $host   = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );

    return in_array( $scheme, array( 'http', 'https' ), true ) && '' !== $host && strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) === $host;
}

/**
 * roci_form_events_gravity()
 *
 * On gform_confirmation, last: mark a real submission's confirmation (see
 * GRAVITY FORMS above).
 *
 * @param  string|array $confirmation The message, or array( 'redirect' => URL ).
 * @param  array        $form
 * @param  array        $entry
 * @return string|array
 */
function roci_form_events_gravity( $confirmation, $form, $entry ) {
    if ( ! is_array( $form ) || ! isset( $form['id'] ) || empty( $entry ) || ! is_array( $entry ) ) {
        return $confirmation;
    }
    if ( isset( $entry['status'] ) && 'active' !== $entry['status'] ) {
        return $confirmation;
    }
    if ( '' === roci_form_events_target() ) {
        return $confirmation;
    }

    $id    = (int) $form['id'];
    $name  = roci_form_events_name( isset( $form['title'] ) ? $form['title'] : '' );
    $token = bin2hex( random_bytes( 8 ) );

    if ( is_array( $confirmation ) ) {
        if ( ! empty( $confirmation['redirect'] ) && is_string( $confirmation['redirect'] ) && roci_form_events_same_site( $confirmation['redirect'] ) ) {
            $confirmation['redirect'] = add_query_arg( 'roci_lead', rawurlencode( $id . '.' . $token . '.' . $name ), $confirmation['redirect'] );
        }
        return $confirmation;
    }

    if ( ! is_string( $confirmation ) ) {
        return $confirmation;
    }

    $marker = sprintf(
        '<span hidden style="display:none" data-roci-form-event="%1$s" data-form-id="%2$d" data-form-name="%3$s"></span>',
        esc_attr( $token ),
        $id,
        esc_attr( $name )
    );

    // Inside Gravity Forms' own wrapper when there is one, so a script that
    // moves only the wrapper into the page takes the marker along.
    $end = strripos( $confirmation, '</div>' );

    return false === $end ? $confirmation . $marker : substr_replace( $confirmation, $marker, $end, 0 );
}
add_filter( 'gform_confirmation', 'roci_form_events_gravity', 999, 3 );
