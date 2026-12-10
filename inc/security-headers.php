<?php
/**
 * Security Headers — standard browser security headers, sent from PHP
 *
 * Every site on the parent sends these on its front-end pages and on
 * wp-login.php. Defaults (roci_security_headers()):
 *
 *   Referrer-Policy: strict-origin-when-cross-origin
 *     Other sites see only the origin, never the full path or query string;
 *     nothing at all on an HTTPS → HTTP hop.
 *   Permissions-Policy: camera=(), microphone=(), geolocation=(), usb=()
 *     Switches those four browser APIs off for the page and every frame it
 *     embeds (a Google Maps embed loses its "your location" button).
 *   Cross-Origin-Opener-Policy: same-origin-allow-popups
 *     A page opened from another site cannot reach back into this one through
 *     window.opener; popups this site opens keep working.
 *   Content-Security-Policy: frame-ancestors 'self'; base-uri 'self';
 *                            object-src 'none'; upgrade-insecure-requests
 *     Only this site may frame its pages (clickjacking); no <base> pointing
 *     elsewhere; no <object>/<embed> plugins; http:// subresources are
 *     fetched over https://. NOT a script policy: no script-src, so inline
 *     scripts, analytics and embeds are unaffected.
 *   X-Content-Type-Options: nosniff
 *     The browser trusts the declared Content-Type and never guesses a
 *     script or stylesheet out of another file type.
 *
 * HSTS (Strict-Transport-Security) IS DELIBERATELY LEFT OUT. It pins a
 * domain to HTTPS in every browser for months and cannot be taken back from
 * a theme; it belongs at the server or CDN, where the certificate is.
 *
 * OFF SWITCH: define( 'ROCI_SECURITY_HEADERS', false ); in wp-config.php.
 * Undefined (the default) or true = on.
 *
 * FILTER: roci_security_headers( array( name => value ) ). Add a header,
 * change a value, or blank one ('') to stop sending it. Not memoized.
 *
 * SENT WITH replace = true, so a header another sender already set (a
 * temporary mu-plugin, a plugin) is replaced, never duplicated. Then
 * X-Powered-By (PHP's version banner) is removed.
 *
 * WHERE THEY DO NOT REACH:
 *   - Static files served directly by Nginx/Apache (images, CSS, JS, fonts,
 *     a physical robots.txt): PHP never runs for them. Set those at the
 *     server if wanted.
 *   - Requests that answer before send_headers: the REST API, and the
 *     parent's /llms.txt and IndexNow key file (served from parse_request).
 *   - wp-admin (the dashboard sends its own X-Frame-Options).
 *   - roci-standby, a separate theme: while it is the active theme
 *     (WP_DEFAULT_THEME fallback) nothing here runs. The parent's own
 *     Maintenance page does get them (it renders after send_headers).
 *
 * File:    inc/security-headers.php
 * Version: 1.0.0
 * Updated: 2026-12-10
 *
 * @package ElRocinante
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * roci_security_headers()
 *
 * The security headers to send: name => value. Filter roci_security_headers;
 * a header whose value is empty after the filter is not sent.
 *
 * @return array<string,string>
 */
function roci_security_headers() {
    $headers = apply_filters( 'roci_security_headers', array(
        'Referrer-Policy'            => 'strict-origin-when-cross-origin',
        'Permissions-Policy'         => 'camera=(), microphone=(), geolocation=(), usb=()',
        'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
        'Content-Security-Policy'    => "frame-ancestors 'self'; base-uri 'self'; object-src 'none'; upgrade-insecure-requests",
        'X-Content-Type-Options'     => 'nosniff',
    ) );

    return is_array( $headers ) ? $headers : array();
}

/**
 * roci_send_security_headers()
 *
 * On send_headers (front end) and login_init (wp-login.php). Sends every
 * non-empty header from roci_security_headers() with replace = true, then
 * removes X-Powered-By. Does nothing while ROCI_SECURITY_HEADERS is defined
 * and false, or once output has started.
 */
function roci_send_security_headers() {
    if ( defined( 'ROCI_SECURITY_HEADERS' ) && ! ROCI_SECURITY_HEADERS ) {
        return;
    }
    if ( headers_sent() ) {
        return;
    }

    foreach ( roci_security_headers() as $name => $value ) {
        $name  = is_string( $name ) ? trim( $name ) : '';
        $value = is_scalar( $value ) ? trim( (string) $value ) : '';

        // An empty name or value is skipped (a blanked default), and so is
        // anything carrying a line break or a colon in the name: one header
        // per entry, never an injected second one.
        if ( '' === $name || '' === $value || preg_match( '/[\r\n:]/', $name ) || preg_match( '/[\r\n]/', $value ) ) {
            continue;
        }

        header( $name . ': ' . $value, true );
    }

    header_remove( 'X-Powered-By' );
}
add_action( 'send_headers', 'roci_send_security_headers' );
add_action( 'login_init', 'roci_send_security_headers' );
