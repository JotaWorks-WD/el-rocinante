<?php
/**
 * Canonical Redirect — one address per post when a child moves its posts
 *
 * A child that filters post_link (or post_type_link) to move its posts under
 * a base, e.g. /guide/{slug}/, and adds a rewrite rule for that address
 * leaves core's /%postname%/ rule matching the bare /{slug}/ as well. Core's
 * redirect_canonical() fixes ?p= / ?name= requests, hosts and trailing
 * slashes, but never compares a pretty request path with the permalink, so
 * both addresses answer 200. roci_canonical_permalink_redirect() sends a
 * request for a post at any path but its permalink's to the permalink with
 * one 301.
 *
 * Runs on template_redirect priority 9: after maintenance mode (0) and the
 * Insights redirects (1), before core's redirect_canonical() and the 404
 * logger (both 10), so a bare slug without its trailing slash takes one hop
 * here instead of core's slash fix followed by this one.
 *
 * Fires only for a singular post or custom post type whose link filter is in
 * use (post_link for posts, post_type_link for other types) under pretty
 * permalinks. A site that doesn't filter post links never gets it. Pages and
 * attachments are left alone.
 *
 * Kept from the request: /N/ or /page/N/ (a paged post), comment-page-N/, and
 * the query string minus p, name and post_type (which only selected the
 * post). Paths compare percent-decoded, case-insensitive, trailing slash
 * ignored.
 *
 * Left alone: previews, feeds, embeds, the Customizer, REST, AJAX, the admin,
 * anything but GET / HEAD, a post behind a password form, and a post that
 * isn't published.
 *
 * Filter dispatched:
 *   roci_canonical_permalink_redirect( true, $post, $target ) — return false
 *   to switch the redirect off (for every post, or for one post / target).
 *
 * File:    inc/canonical-redirect.php
 * Version: 1.0.0
 * Updated: 2026-12-21
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// TARGET
// ============================================================

/**
 * roci_canonical_permalink_target()
 *
 * The permalink the current request should be sent to, or '' when it should
 * be left alone (already at the permalink, or any of the skips above). Pure
 * apart from the conditional tags it reads, so it can be checked without a
 * redirect.
 *
 * @return string Absolute URL, or ''.
 */
function roci_canonical_permalink_target() {
    if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return '';
    }
    if ( ! is_singular() || is_page() || is_attachment() ) {
        return '';
    }
    if ( is_preview() || is_feed() || is_embed() || is_customize_preview() ) {
        return '';
    }

    $method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only.
    if ( 'GET' !== $method && 'HEAD' !== $method ) {
        return '';
    }

    if ( '' === (string) get_option( 'permalink_structure' ) ) {
        return '';
    }

    $post = get_queried_object();
    if ( ! ( $post instanceof WP_Post ) || 'publish' !== $post->post_status ) {
        return '';
    }
    if ( post_password_required( $post ) ) {
        return '';
    }

    $hook = ( 'post' === $post->post_type ) ? 'post_link' : 'post_type_link';
    if ( ! has_filter( $hook ) ) {
        return '';
    }

    $permalink = get_permalink( $post );
    if ( ! $permalink || false !== strpos( $permalink, '?' ) ) {
        return '';
    }

    $uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared, never output.
    $path = untrailingslashit( (string) wp_parse_url( $uri, PHP_URL_PATH ) );

    // Peel the paging parts off the end of the request, last part first, so
    // the rest compares with the permalink and the parts carry over.
    $suffix = '';
    $cpage  = absint( get_query_var( 'cpage' ) );
    if ( $cpage > 0 && preg_match( '#/comment-page-' . $cpage . '$#i', $path, $m ) ) {
        $suffix = $m[0];
        $path   = substr( $path, 0, -strlen( $m[0] ) );
    }
    $page = max( absint( get_query_var( 'page' ) ), absint( get_query_var( 'paged' ) ) );
    if ( $page > 1 && preg_match( '#/(?:page/)?' . $page . '$#i', $path, $m ) ) {
        $suffix = $m[0] . $suffix;
        $path   = substr( $path, 0, -strlen( $m[0] ) );
    }

    $norm = function ( $p ) {
        return strtolower( untrailingslashit( rawurldecode( (string) $p ) ) );
    };
    if ( $norm( $path ) === $norm( wp_parse_url( $permalink, PHP_URL_PATH ) ) ) {
        return '';
    }

    $target = $permalink;
    if ( '' !== $suffix ) {
        $slash  = ( '/' === substr( $permalink, -1 ) ) ? '/' : '';
        $target = untrailingslashit( $permalink ) . $suffix . $slash;
    }

    $query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
    if ( '' !== $query ) {
        parse_str( $query, $args );
        unset( $args['p'], $args['name'], $args['post_type'] );
        if ( $args ) {
            $target .= '?' . http_build_query( $args );
        }
    }

    if ( false === apply_filters( 'roci_canonical_permalink_redirect', true, $post, $target ) ) {
        return '';
    }

    return $target;
}


// ============================================================
// REDIRECT
// ============================================================

/**
 * roci_canonical_permalink_redirect()
 *
 * template_redirect priority 9: one 301 to roci_canonical_permalink_target()
 * when it names one.
 */
function roci_canonical_permalink_redirect() {
    $target = roci_canonical_permalink_target();
    if ( '' === $target ) {
        return;
    }
    wp_safe_redirect( $target, 301, 'El Rocinante' );
    exit;
}
add_action( 'template_redirect', 'roci_canonical_permalink_redirect', 9 );
