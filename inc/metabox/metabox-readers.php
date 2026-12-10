<?php
/**
 * Metabox — Read Wrappers
 *
 * Provides parent-theme read wrappers for MB Pro data sources. Templates
 * call these wrappers instead of MB Pro's underlying functions directly,
 * giving the codebase one layer of insulation from upstream API changes.
 *
 * Read wrappers in El Rocinante — WHICH TO USE WHEN:
 *
 *   - roci_get_field( $field_id, $object_id )         — postmeta, one post's own
 *                                                       fields (defined in functions.php)
 *   - roci_get_setting_raw( $page, $field, $default ) — a Pages-submenu (MB Pro
 *                                                       Settings Page) field, as
 *                                                       stored. THE per-page reader:
 *                                                       every child aliases it
 *   - roci_setting( $tab, $key, $default )            — a Theme Settings tab
 *                                                       (site-wide: business, SEO,
 *                                                       integrations …)
 *   - roci_get_setting( $page, $field, $default )     — DEPRECATED 8.17.1 (no
 *                                                       callers): the same row as
 *                                                       roci_get_setting_raw(),
 *                                                       hydrated by MB Pro
 *
 * This file houses roci_page_option_prefix(), roci_get_setting() and
 * roci_get_setting_raw(). roci_get_field() and roci_setting() live in their
 * existing locations for backward compatibility and may be consolidated here
 * in a future refactor.
 *
 * 1.3.0 (8.17.1) — roci_get_setting() deprecated (_deprecated_function); the
 * which-to-use list above; the ABSPATH guard.
 *
 * File:    inc/metabox/metabox-readers.php
 * Version: 1.3.0
 * Updated: 2026-12-10
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

// ============================================================
// SETTINGS PAGE — READ WRAPPER
// ============================================================

/**
 * Resolve the option-name prefix for page settings.
 *
 * Returns the string prepended to the page slug when building the
 * wp_options row name for MB Pro Settings Pages. Defaults to the parent
 * theme's own 'roci_page_'. Child themes that register their Settings
 * Pages under a different namespace override via:
 *
 *     add_filter( 'roci_page_option_prefix', function() {
 *         return 'childprefix_page_';
 *     } );
 *
 * @return string
 */
function roci_page_option_prefix() {
    return apply_filters( 'roci_page_option_prefix', 'roci_page_' );
}


/**
 * Read a field value from an MB Pro Settings Page, HYDRATED.
 *
 * ⚠ DEPRECATED since El Rocinante 8.17.1 — it had no callers in the parent
 * or any child. Calling it fires _deprecated_function() (a notice under
 * WP_DEBUG) and otherwise works exactly as before.
 *
 *   USE INSTEAD: roci_get_setting_raw( $page, $field, $default ) — the same
 *   option row as stored (a bare attachment ID, not an image array). That is
 *   what every child reads.
 *
 *   ONLY IF YOU REALLY NEED MB Pro's hydration (an image field as an array,
 *   an expanded clone group) — the behaviour this function had — call
 *   rwmb_meta( $field, array( 'object_type' => 'setting' ),
 *   roci_page_option_prefix() . $page ) behind a function_exists( 'rwmb_meta' )
 *   guard, as the body below does.
 *
 * It was once described as "the canonical API for reading per-page content";
 * it never was in practice — every child reads raw.
 *
 * Option name convention: the wrapper builds the option name via
 * roci_page_option_prefix() — default 'roci_page_' — appended with the
 * page slug. So roci_get_setting( 'home', 'hero_headline' ) reads from
 * 'roci_page_home' by default. Child themes that register MB Pro Settings
 * Pages under a different prefix must override 'roci_page_option_prefix'
 * via add_filter() so their prefix matches their option_name registration.
 *
 * Defensive behavior: if MB Pro is not active (rwmb_meta() does not
 * exist), the wrapper returns $default instead of fataling. This lets
 * templates render gracefully during plugin deactivation or local dev
 * environments where MB Pro may not be installed.
 *
 * Usage:
 *
 *     $headline = roci_get_setting( 'home', 'hero_headline' );
 *     $image    = roci_get_setting( 'home', 'hero_image', 0 );
 *     $tours    = roci_get_setting( 'home', 'featured_tours', array() );
 *
 * For clone groups (repeating field sets), the returned value is an
 * array of arrays, one per clone. Iterate with foreach in the template.
 *
 * @param  string $page    Page slug matching the template filename with the
 *                         'page-' prefix and '.php' extension stripped
 *                         (e.g. 'home', 'charters', 'tours'). HYPHENS ARE
 *                         KEPT, NOT STRIPPED: 'pages/page-tide-weather.php'
 *                         maps to 'tide-weather', which reads the option row
 *                         '{prefix}_page_tide-weather'. Do not lowercase and
 *                         concatenate — see CLAUDE.md section 12.6 and the
 *                         roci_get_setting_raw() docblock below, which has
 *                         always described this parameter correctly.
 * @param  string $field   Field ID within the page's Settings Page,
 *                         matching the 'id' key in the field config.
 * @param  mixed  $default Value to return if the field is empty, null,
 *                         or MB Pro is not active. Default: empty string.
 * @return mixed           The field value, or $default if not set.
 */
function roci_get_setting( $page, $field, $default = '' ) {

    _deprecated_function( __FUNCTION__, '8.17.1', "roci_get_setting_raw() for the stored value, or rwmb_meta( \$field, array( 'object_type' => 'setting' ), roci_page_option_prefix() . \$page ) for MB Pro's hydrated value" );

    // Guard: MB Pro not active. Templates should still render.
    //
    // This stays FIRST, ahead of the validation call below. A missing plugin is
    // an environment condition, not a coding error, so it must not be reported
    // as one — and there is no point validating an identifier on a request that
    // is going to return $default anyway.
    if ( ! function_exists( 'rwmb_meta' ) ) {
        return $default;
    }

    // Diagnostic only — reports an unregistered identifier under WP_DEBUG and
    // returns nothing. The lookup below is unchanged and runs regardless.
    roci_validate_page_identifier( $page, __FUNCTION__ );

    // Build the option name from the filterable prefix (default 'roci_page_').
    // Children override 'roci_page_option_prefix' to supply their namespace.
    $option_name = roci_page_option_prefix() . $page;

    $value = rwmb_meta(
        $field,
        array( 'object_type' => 'setting' ),
        $option_name
    );

    // MB Pro returns empty string, null, or false for unset fields
    // depending on field type. Normalize to $default in all three cases
    // so callers can rely on a single check.
    if ( $value === '' || $value === null || $value === false ) {
        return $default;
    }

    return $value;
}


/**
 * Read a raw field value from an MB Pro Settings Page.
 *
 * Returns the bare stored value exactly as it sits in wp_options — a
 * scalar, attachment ID, or primitive — without routing through
 * rwmb_meta(). This contrasts with roci_get_setting(), which pipes the
 * value through MB Pro's field hydration layer and returns an expanded
 * data structure (e.g. a full image array for image fields, resolved
 * group data for clone groups).
 *
 * WHY TWO READERS
 *
 * MB Pro's rwmb_meta() hydration is convenient when a template needs
 * full image metadata (URL, width, height, alt, etc.) in one call. But
 * many templates — and all child-theme raw readers (each
 * child's own one-line setting alias) — expect a bare attachment ID that they pass to
 * wp_get_attachment_image() or jw_picture() themselves. Passing an
 * already-hydrated array to those functions produces incorrect output.
 * roci_get_setting_raw() is the drop-in replacement for those raw child
 * readers: same get_option() path, same isset() && !== '' empty-value
 * semantics, same result shape. A forking dev should use this reader
 * anywhere the child theme was previously calling its own raw wrapper
 * so the migration is a straight substitution.
 *
 * WHEN TO USE EACH
 *
 *   roci_get_setting_raw() — THE DEFAULT for any Pages-submenu field: a bare
 *                            scalar or attachment ID. Works whether or not
 *                            MB Pro is active; reads directly from wp_options.
 *                            Children alias it (fpp_setting(), rjk_setting()).
 *
 *   roci_setting()         — not this row at all: a Theme Settings tab's
 *                            site-wide value (settings-register.php).
 *
 *   roci_get_setting()     — DEPRECATED 8.17.1. It returned MB Pro's hydrated
 *                            field data (full image arrays, expanded groups);
 *                            for that, call rwmb_meta() as its docblock says.
 *
 * This function shares the 'roci_page_option_prefix' filter with
 * roci_get_setting(), so child-prefix overrides apply automatically —
 * no extra wiring needed in the child.
 *
 * Usage:
 *
 *     $image_id = roci_get_setting_raw( 'home', 'hero_image' );
 *     $headline = roci_get_setting_raw( 'home', 'hero_headline', 'Default text' );
 *
 * Empty-value semantics: returns $default when the field key is absent
 * OR when the stored value is exactly '' (empty string). Does NOT treat
 * null or false as empty — this is intentionally narrower than
 * roci_get_setting()'s broader (=== '' || null || false) check, and
 * matches the behavior of raw get_option-based child readers exactly.
 *
 * @param  string $page    Page slug matching the template filename
 *                         (e.g. 'home', 'charters', 'tours').
 * @param  string $field   Field ID within the page's Settings Page.
 * @param  mixed  $default Value to return if the field is absent or ''.
 *                         Default: empty string.
 * @return mixed           The raw stored value, or $default if not set.
 */
function roci_get_setting_raw( $page, $field, $default = '' ) {

    // Diagnostic only — reports an unregistered identifier under WP_DEBUG and
    // returns nothing. The lookup below is unchanged and runs regardless.
    roci_validate_page_identifier( $page, __FUNCTION__ );

    $option_name = roci_page_option_prefix() . $page;
    $options     = get_option( $option_name, array() );
    return isset( $options[ $field ] ) && $options[ $field ] !== ''
        ? $options[ $field ]
        : $default;
}
