<?php
/**
 * SEO Plugin Guard — the theme steps aside when an SEO plugin is active
 *
 * WHY. The parent prints a complete SEO <head> of its own: the title override,
 * meta description, robots, canonical, hreflang, Open Graph, Twitter Card and
 * every JSON-LD node (pasted page schema, the site-level business node,
 * WebSite, BlogPosting + Person), plus FAQPage in the body. An SEO plugin
 * prints the same things, so with one installed every tag and node would
 * appear twice. While one is active, the parent's SEO output is switched off
 * and core's own head handling is left in place for the plugin.
 *
 * DETECTED: any of these constants defined —
 *   WPSEO_VERSION               Yoast SEO
 *   RANK_MATH_VERSION           Rank Math
 *   SEOPRESS_VERSION            SEOPress
 *   AIOSEO_VERSION              All in One SEO
 *   THE_SEO_FRAMEWORK_VERSION   The SEO Framework
 * Filters:
 *   roci_seo_plugins( array( CONSTANT => name ) ) — the list (not an array:
 *     no plugins).
 *   roci_seo_plugin_active( $active, $found ) — the result, last word; a site
 *     forces either way here (true with no plugin, false to keep the theme's
 *     output alongside one).
 * Neither is memoized: every caller asks at call time.
 *
 * SWITCHED OFF WHILE ACTIVE:
 *   header.php           every SEO block between the viewport meta and
 *                        wp_head(): description, robots, canonical, hreflang,
 *                        Open Graph, article:* times, Twitter Card, the pasted
 *                        roci_schema_json, the site-level business node, the
 *                        WebSite node, the BlogPosting + Person @graph
 *   jw_faq_schema()      the FAQPage JSON-LD (inc/helpers.php); the visible FAQ
 *                        still renders
 *   functions.php        the pre_get_document_title override (core and the
 *                        plugin build the <title>)
 *   this file            core's wp_robots and rel_canonical stay hooked
 *                        (roci_seo_core_head_unhook() skips its unhooks)
 *
 * UNTOUCHED: every non-SEO head output (hero preload, pre-paint script, loader
 * CSS, colour-scheme meta, analytics and custom scripts, the void-tag cleanup),
 * the XML sitemap filters (core's sitemap; the plugins replace or disable it),
 * llms.txt and IndexNow (opt-in, they do not collide), and the SEO meta box
 * (its values are simply not printed).
 *
 * With no SEO plugin (and no filter), the output is byte-identical to 8.12.3.
 *
 * NOTICE: for manage_options users, on the Dashboard and Theme Settings, while
 * the guard is on. Dismissed per user (user meta
 * roci_seo_plugin_notice_dismissed) through a nonce'd link.
 *
 * File:    inc/seo-plugins.php
 * Version: 1.0.0
 * Updated: 2026-12-10
 *
 * @package ElRocinante
 */

if ( ! defined( 'ABSPATH' ) ) exit;


// ============================================================
// DETECTION
// ============================================================

/**
 * roci_seo_plugin_active()
 *
 * True while an SEO plugin from the roci_seo_plugins list is loaded (its
 * constant is defined), or when the roci_seo_plugin_active filter says so.
 * While true, the parent prints no SEO output of its own (see the file
 * header).
 *
 * roci_seo_plugins: array( constant a plugin defines when loaded => its
 * name ). A non-array return counts as an empty list.
 * roci_seo_plugin_active: ( $active, $found ), $found the matched
 * constant => name pairs. The last word.
 *
 * @return bool
 */
function roci_seo_plugin_active() {
    $plugins = apply_filters( 'roci_seo_plugins', array(
        'WPSEO_VERSION'             => 'Yoast SEO',
        'RANK_MATH_VERSION'         => 'Rank Math',
        'SEOPRESS_VERSION'          => 'SEOPress',
        'AIOSEO_VERSION'            => 'All in One SEO',
        'THE_SEO_FRAMEWORK_VERSION' => 'The SEO Framework',
    ) );
    $found   = array();

    foreach ( (array) $plugins as $constant => $name ) {
        if ( is_string( $constant ) && '' !== $constant && defined( $constant ) ) {
            $found[ $constant ] = (string) $name;
        }
    }

    return (bool) apply_filters( 'roci_seo_plugin_active', ! empty( $found ), $found );
}


// ============================================================
// CORE'S OWN HEAD OUTPUT
// ============================================================

/**
 * roci_seo_core_head_unhook()
 *
 * On 'wp' (front end, after every plugin and the theme have loaded, before
 * wp_head). Without an SEO plugin: unhooks core's rel_canonical and
 * wp_robots, because header.php prints its own canonical and robots
 * (header.php's robots value re-applies blog_public = 0 — remove neither
 * without the other). With one active: does nothing, so core's handlers stay
 * for the plugin (Yoast, for one, prints its robots through core's wp_robots).
 */
function roci_seo_core_head_unhook() {
    if ( roci_seo_plugin_active() ) {
        return;
    }

    remove_action( 'wp_head', 'rel_canonical' );
    remove_action( 'wp_head', 'wp_robots', 1 );
}
add_action( 'wp', 'roci_seo_core_head_unhook' );


// ============================================================
// ADMIN NOTICE
// ============================================================

/**
 * roci_seo_plugin_notice()
 *
 * On admin_notices: while the guard is on, tells a manage_options user on the
 * Dashboard or Theme Settings that the theme's SEO output is off. Hidden for
 * a user who dismissed it.
 */
function roci_seo_plugin_notice() {
    if ( ! current_user_can( 'manage_options' ) || ! roci_seo_plugin_active() ) {
        return;
    }

    $screen      = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    $on_dash     = $screen && 'dashboard' === $screen->id;
    $on_settings = isset( $_GET['page'] ) && 'roci-theme-settings' === sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification -- display only.

    if ( ! $on_dash && ! $on_settings ) {
        return;
    }
    if ( get_user_meta( get_current_user_id(), 'roci_seo_plugin_notice_dismissed', true ) ) {
        return;
    }

    $dismiss = wp_nonce_url( add_query_arg( 'roci_dismiss_seo_notice', '1' ), 'roci_dismiss_seo_notice' );
    ?>
    <div class="notice notice-warning">
        <p>
            <?php esc_html_e( 'An SEO plugin is active, so El Rocinante\'s SEO output is switched off. Theme Settings → SEO and the page SEO fields are not used while it\'s active.', 'rocinante' ); ?>
            <a href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'rocinante' ); ?></a>
        </p>
    </div>
    <?php
}
add_action( 'admin_notices', 'roci_seo_plugin_notice' );

/**
 * roci_seo_plugin_notice_dismiss()
 *
 * On admin_init: the notice's Dismiss link. Stores the dismissal for the
 * current user, then redirects to the same screen without the query args.
 */
function roci_seo_plugin_notice_dismiss() {
    if ( empty( $_GET['roci_dismiss_seo_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- verified below.
        return;
    }

    check_admin_referer( 'roci_dismiss_seo_notice' );

    if ( current_user_can( 'manage_options' ) ) {
        update_user_meta( get_current_user_id(), 'roci_seo_plugin_notice_dismissed', 1 );
    }

    wp_safe_redirect( remove_query_arg( array( 'roci_dismiss_seo_notice', '_wpnonce' ) ) );
    exit;
}
add_action( 'admin_init', 'roci_seo_plugin_notice_dismiss' );
