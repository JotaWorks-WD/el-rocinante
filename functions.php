<?php
/**
 * Functions — Core Theme Setup
 *
 * Registers theme support, nav menus, enqueues styles/scripts,
 * loads includes, and outputs analytics/integration scripts.
 *
 * 1.28.0 (8.17.2): el_rocinante_analytics() takes its IDs from
 * roci_analytics_ids() (inc/analytics.php, required here): GTM wins over
 * direct GA, invalid IDs print nothing.
 *
 * 1.29.0 (8.17.3): requires inc/file-edit-lock.php (theme and plugin file
 * editors off; roci_allow_file_edit is the only override).
 *
 * 1.30.0 (8.18.0): the roci-text-size flag — el_rocinante_load_text_size()
 * loads inc/text-size.php; the pre-paint script gains its line and prints its
 * inline style; roci_text_size_toggle() is always defined.
 *
 * 1.31.0 (8.19.0): requires inc/catch-up.php (the El Rocinante Tested child
 * header, the CHANGELOG Child action lines, Site Health and wp roci catch-up).
 *
 * 1.32.0 (8.20.0): el_rocinante_load_indexnow() also requires
 * inc/indexnow-admin.php (admin) and inc/indexnow-cli.php (WP-CLI);
 * el_rocinante_load_insights() also loads Insights for roci-indexnow alone.
 *
 * 1.33.0 (8.21.0): requires inc/version-status.php in the admin (the El
 * Rocinante block inside the Site Health dashboard widget).
 *
 * 1.33.1 (8.21.1): roci_text_size_toggle( $class, $args ) passes $args
 * through (the short visible label, inc/text-size.php 1.1.0).
 *
 * 1.36.0 (8.23.1): requires inc/requirements.php (always loaded): the Meta Box
 * requirements check, its admin notice and Site Health test.
 *
 * 1.35.0 (8.23.0): requires inc/icons.php (roci_icon(), always loaded); the
 * roci_topbar() docblock lists the 8.23.0 args, the middle zone and its slot.
 *
 * 1.34.0 (8.22.0): the opt-in utility top bar — el_rocinante_load_topbar()
 * (roci-topbar) and the always-defined roci_topbar() (inc/topbar.php 1.0.0).
 *
 * 1.36.1 (8.24.0): forms.js's strings (rociForms.sending, .errorPrefix) come
 * from roci_form_strings().
 *
 * 1.37.0 (8.31.0): requires inc/canonical-redirect.php (always loaded): one
 * 301 to the permalink for a post requested at another path, only while a
 * child filters post_link / post_type_link.
 *
 * 1.38.0 (8.32.0): requires inc/mail/mail-failures.php (always loaded: the
 * mail failure log and alert); the roci-form-events flag —
 * el_rocinante_load_form_events() loads inc/form-events.php.
 *
 * 1.39.0 (8.34.0): the roci-popups flag — el_rocinante_load_popups() loads
 * inc/popups/popups.php; roci_popup_link(), roci_popup_needed(),
 * roci_popup_options() and roci_popup_from_old_id(), always defined.
 *
 * 1.40.0 (8.36.0): requires inc/systems/ (always loaded): the display names
 * and Systems Check.
 *
 * 1.41.0 (8.43.0): requires inc/systems/integrations.php (always loaded): the
 * Integrations overview.
 *
 * 1.42.0 (8.44.0): requires inc/mail/mail-log.php and mail-log-screen.php
 * (always loaded): the log of every email the site sends.
 *
 * 1.42.1 (8.44.1): inc/mail/mail-webhook.php, delivery reports, is loaded by
 * mail-failures.php; comments only here.
 *
 * File:    functions.php
 * Version: 1.42.1
 * Updated: 2026-12-28
 *
 * @package ElRocinante
 */


// ============================================================
// THEME SETUP
// ============================================================

function el_rocinante_setup() {

    load_theme_textdomain( 'rocinante', get_template_directory() . '/languages' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'site-icon' );

    add_theme_support( 'custom-logo', array(
        'height'      => 100,
        'width'       => 300,
        'flex-height' => true,
        'flex-width'  => true,
    ) );

    add_theme_support( 'html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ) );

    register_nav_menus( array(
        'footer' => __( 'Footer Navigation', 'rocinante' ),
    ) );

}
add_action( 'after_setup_theme', 'el_rocinante_setup' );


// ============================================================
// LOADER OVERLAY
// ============================================================
//
// OPT-IN, AND INERT BY DEFAULT. The parent ships the markup and the CSS;
// a child turns the feature on with
//
//     add_theme_support( 'roci-loader' );
//
// in its own after_setup_theme callback. Without that call nothing renders
// and nothing is enqueued — a site that does not want a loading screen
// carries no trace of one. This mirrors the roci-tour-layout bundle gate
// (inc/layout-bundles/), which is the precedent for feature opt-in here.
//
// PRIORITY 5, NOT THE DEFAULT 10. The overlay must be the first element in
// the body so the fixed #site-header cannot paint over it, and priority 5
// puts it ahead of anything a plugin or child hooks at 10.
//
// ⚠ THE PARENT SUPPLIES NO DISMISSAL. It renders the overlay and styles it;
// removing it is the child's job: the parent enqueues no front-end
// JavaScript unconditionally (see §8 of CLAUDE.md; its scripts — the FAQ's and
// the forms module's — load only with the part that renders them), and ships
// none for this feature. A child that opts in WITHOUT shipping dismissal JS gets
// an overlay that never goes away. The reference child's dismissal lives in
// its own front-end script.

function el_rocinante_render_loader() {

    if ( ! current_theme_supports( 'roci-loader' ) ) {
        return;
    }

    get_template_part( 'template-parts/loader' );
}
add_action( 'wp_body_open', 'el_rocinante_render_loader', 5 );

// THE LOADER'S CRITICAL CSS, IN <head> (v8.4.1). It used to print inside
// <body>, just above the overlay — a <style> element there is invalid HTML and
// the W3C validator rejects it. Same rules, same values, now printed on
// wp_head at PRIORITY 7, just before the stylesheets (8), so the overlay is
// styled from its first paint exactly as before (earlier, if anything).
//
// ⚠ KEEP IN SYNC WITH components/_loader.scss (Build repo). This is a
// HAND-COPIED DUPLICATE of it (plus base/_base.scss's root size), every selector
// in :where() so it has ZERO specificity: it only fills the gap until the
// external sheet (same values) arrives, and any child override still wins.
// Change a value in the SCSS and change it here, in the same release — nothing
// warns. :where(html){font-size:62.5%} is deliberate: the loader sizes are rem.
// The 8s failsafe's clock starts when this copy first styles the overlay; the
// external sheet's identical declaration does not restart it.
//
// ⚠ THE NO-JS ESCAPE NEEDS ITS EXTRA `html`. In the body it beat the sheet's
// #loader.roci-loader{display:flex} (1,1,0) on source order. In the head it
// comes BEFORE the sheet, so it wins on specificity instead: html
// #loader.roci-loader is (1,1,1). No !important. <noscript> holding a <style>
// is valid inside <head>.
function el_rocinante_loader_head_css() {

    if ( ! current_theme_supports( 'roci-loader' ) ) {
        return;
    }
    ?>
<style id="roci-loader-critical">:where(html){font-size:62.5%}:where(#loader.roci-loader){position:fixed;inset:0;z-index:var(--z-tooltip,700);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2rem;background-color:var(--color-surface,#fff);opacity:1;transition:opacity .4s ease;animation:roci-loader-failsafe .4s ease 8s forwards}@keyframes roci-loader-failsafe{to{opacity:0;visibility:hidden;pointer-events:none}}:where(#loader.roci-loader[hidden]){display:none}:where(#loader.roci-loader.is-dismissed){opacity:0;pointer-events:none}:where(.roci-loader__logo){max-width:18rem;height:auto}:where(.roci-loader__spinner){width:4rem;height:4rem;border:3px solid var(--color-border,#e5e5e5);border-top-color:var(--color-action,#333);border-radius:50%;animation:roci-loader-spin .8s linear infinite}@keyframes roci-loader-spin{to{transform:rotate(360deg)}}@media (prefers-reduced-motion:reduce){:where(#loader.roci-loader){transition:none}:where(.roci-loader__spinner){animation:none}}</style>
<noscript><style id="roci-loader-noscript">html #loader.roci-loader{display:none}</style></noscript>
    <?php
}
add_action( 'wp_head', 'el_rocinante_loader_head_css', 7 );


// ============================================================
// SKIP LINK
// ============================================================
//
// The first focusable element on every page, on every child: header.php is
// the parent's and a child never overrides it. Targets #main-content, the id
// every <main> in the parent and its children carries.
//
// PRIORITY 1 — AHEAD OF THE LOADER (5) AND OF ANY PLUGIN OR CHILD (10). It
// cannot be written inline after wp_body_open() in header.php: the loader
// attaches INSIDE that call, so inline markup would land after it, and after
// any focusable plugin output (a consent banner, say). The link is visually
// hidden and out of flow until focused, so sitting ahead of the overlay
// changes nothing the loader's own priority note protects.
//
// HTML ONLY. The visibility comes from .screen-reader-text and its :focus
// reveal in base/_utilities.scss; no JavaScript is involved.

function el_rocinante_render_skip_link() {
    ?>
<a class="screen-reader-text" href="#main-content"><?php esc_html_e( 'Skip to content', 'rocinante' ); ?></a>
    <?php
}
add_action( 'wp_body_open', 'el_rocinante_render_skip_link', 1 );


// ============================================================
// ENQUEUE STYLES & SCRIPTS
// ============================================================

function el_rocinante_enqueue_assets() {

    wp_enqueue_style(
        'el-rocinante-style',
        get_template_directory_uri() . '/dist/css/style.css',
        array(),
        filemtime( get_template_directory() . '/dist/css/style.css' )
    );

    // THE FAQ SCRIPT (v7.6.0) — REGISTERED, NEVER ENQUEUED
    // HERE. template-parts/faq.php enqueues it only when it renders an
    // accordion, so no other page requests it. FOOTER, so the part (which runs
    // in the body, before wp_footer()) can still enqueue it, and the script
    // runs after the markup it binds. The rule this keeps: the parent enqueues
    // no front-end JavaScript unconditionally (CONVENTIONS hard rules).
    wp_register_script(
        'el-rocinante-faq-accordion',
        get_template_directory_uri() . '/dist/js/faq-accordion.js',
        array(),
        filemtime( get_template_directory() . '/dist/js/faq-accordion.js' ),
        true
    );

    // THE THEME TOGGLE (v8.4.0) — REGISTERED, NEVER ENQUEUED HERE.
    // inc/dark-mode.php enqueues it only on a roci-dark-mode site whose colour
    // mode is "toggle". Footer: it binds to markup already on the page.
    wp_register_script(
        'el-rocinante-theme-toggle',
        get_template_directory_uri() . '/dist/js/theme-toggle.js',
        array(),
        filemtime( get_template_directory() . '/dist/js/theme-toggle.js' ),
        true
    );

    // THE FORMS MODULE'S SCRIPTS (v8.0.0) — registered only when the child
    // opted in to roci-forms, enqueued only by template-parts/form.php when
    // it renders a form. forms.js is enhancement only (the form works without
    // it). Turnstile is Cloudflare's own script, loaded on form pages only and
    // only when the keys are configured (owner decision D13, 2026-11-03).
    if ( roci_forms_enabled() ) {
        wp_register_script(
            'el-rocinante-forms',
            get_template_directory_uri() . '/dist/js/forms.js',
            array(),
            filemtime( get_template_directory() . '/dist/js/forms.js' ),
            true
        );
        // The background submit's endpoint and strings (8.0.1). No nonce:
        // the endpoint is public, and a nonce in cached HTML goes stale (D4).
        // headerSelector (8.0.2): the header forms.js measures for its scroll
        // offset when the site sets no html { scroll-padding-top }.
        wp_localize_script( 'el-rocinante-forms', 'rociForms', array(
            'endpoint'       => esc_url_raw( rest_url( 'roci/v1/form/' ) ),
            // 8.24.0: from roci_form_strings(), the one copy the part and the
            // handler also read (filter roci_form_strings).
            'sending'        => roci_form_string( 'sending' ),
            'errorPrefix'    => roci_form_string( 'error_prefix' ),
            'headerSelector' => (string) apply_filters( 'roci_forms_header_selector', '#site-header, .site-header' ),
        ) );
        wp_register_script(
            'el-rocinante-turnstile',
            'https://challenges.cloudflare.com/turnstile/v0/api.js',
            array(),
            null,
            array(
                'in_footer' => true,
                'strategy'  => 'defer',
            )
        );
    }

}
add_action( 'wp_enqueue_scripts', 'el_rocinante_enqueue_assets' );


// ============================================================
// BODY CLASSES — design setting hooks
// ============================================================

function el_rocinante_body_classes( $classes ) {

    $header_style  = roci_setting( 'design', 'header_style', 'solid' );
    $sticky_header = roci_setting( 'design', 'sticky_header', '0' );

    if ( $header_style === 'transparent' ) {
        $classes[] = 'has-transparent-nav';
    }

    if ( $sticky_header === '1' ) {
        $classes[] = 'has-sticky-nav';
    }

    return $classes;
}
add_filter( 'body_class', 'el_rocinante_body_classes' );

// NO hentry ON THE FRONT END (v8.4.0). Core adds hentry to every post_class()
// output, and hentry is the hAtom microformat: a parser that reads it expects
// entry-title, updated and author markup the parent does not print, and
// reports the entry as broken. The structured data is JSON-LD instead.
//
// Admin is untouched (the list tables and the block editor use post_class()
// too). IDEMPOTENT: a child running the same filter is harmless, since a
// second array_diff() on an array without hentry changes nothing.
function el_rocinante_post_classes( $classes ) {

    if ( is_admin() ) {
        return $classes;
    }

    return array_values( array_diff( (array) $classes, array( 'hentry' ) ) );
}
add_filter( 'post_class', 'el_rocinante_post_classes' );


// ============================================================
// PRE-PAINT SCRIPT — the js class on <html>
// ============================================================
//
// One tiny inline script in <head>, before any stylesheet, that adds the
// class "js" to <html>. CSS uses html.js to arm controls that need
// JavaScript and leaves the no-JS layout standing without it.
//
// ONE STATEMENT PER LINE OF $roci_lines. Anything else that must run before
// first paint is added as a further entry, not a second script tag.
// classList.add() is idempotent, so a child that adds "js" itself as well
// changes nothing.
//
// PRIORITY 1, NEVER 0 — priority 0 is reserved for the hero preload
// (roci_hero_preload()). Stylesheets print at 8, so 1 is still pre-paint.
//
// data-no-optimize="1" asks a page-cache plugin's JS optimiser (Breeze,
// LiteSpeed) not to defer or combine it: a deferred copy runs after paint,
// which defeats the point. wp_head fires
// on the front end only, so this never prints in the admin.

function el_rocinante_pre_paint_script() {

    $roci_lines = array(
        "r.classList.add('js');",
    );

    // Dark mode (v8.4.0): the saved toggle choice, ahead of first paint. The
    // function exists only when the child declares roci-dark-mode, and it
    // returns '' unless the colour mode is "toggle", so every other site's
    // script is byte-identical.
    if ( function_exists( 'roci_dark_mode_pre_paint' ) ) {
        $roci_dark_line = roci_dark_mode_pre_paint();
        if ( '' !== $roci_dark_line ) {
            $roci_lines[] = $roci_dark_line;
        }
    }

    // Text size (v8.18.0): the saved step, ahead of first paint. The function
    // exists only when the child declares roci-text-size, so every other
    // site's script is byte-identical.
    if ( function_exists( 'roci_text_size_pre_paint' ) ) {
        $roci_size_line = roci_text_size_pre_paint();
        if ( '' !== $roci_size_line ) {
            $roci_lines[] = $roci_size_line;
        }
    }

    wp_print_inline_script_tag(
        '(function(d){var r=d.documentElement;' . implode( '', $roci_lines ) . '})(document);',
        array(
            'id'               => 'roci-pre-paint',
            'data-no-optimize' => '1',
        )
    );

    // Text size (v8.18.0): its step root sizes and button rules, once, right
    // after the script, so they apply before first paint.
    if ( function_exists( 'roci_text_size_print_css' ) ) {
        roci_text_size_print_css();
    }
}
add_action( 'wp_head', 'el_rocinante_pre_paint_script', 1 );


// ============================================================
// DARK MODE — opt-in via add_theme_support( 'roci-dark-mode' ) (v8.4.0)
// ============================================================
//
// THE PARENT SHIPS THE MECHANISM, THE CHILD SHIPS THE DARK VALUES. Without
// the flag inc/dark-mode.php is never loaded, so nothing it hooks runs and a
// site's output is unchanged.
//
// Loaded on after_setup_theme at priority 100, not at file scope: a child
// usually declares theme support in its own after_setup_theme callback, which
// has not run while this file loads. 100 is after every callback at the
// default 10. The file's hooks (language_attributes, wp_head,
// wp_enqueue_scripts, the settings save) all fire later than that.

function el_rocinante_load_dark_mode() {

    if ( ! current_theme_supports( 'roci-dark-mode' ) ) {
        return;
    }

    require_once get_template_directory() . '/inc/dark-mode.php';
}
add_action( 'after_setup_theme', 'el_rocinante_load_dark_mode', 100 );

/**
 * roci_get_theme_toggle()
 *
 * The visitor's light / dark toggle button, for a child's nav. ALWAYS
 * DEFINED, so a child may call it unconditionally: it returns '' without the
 * roci-dark-mode flag, and '' unless Theme Settings → Design → Colour mode is
 * "toggle". The markup is built by inc/dark-mode.php.
 *
 * @param  string $class Extra class(es) for the button.
 * @return string
 */
function roci_get_theme_toggle( $class = '' ) {
    return function_exists( 'roci_dark_mode_toggle_markup' ) ? roci_dark_mode_toggle_markup( $class ) : '';
}

/**
 * roci_theme_toggle()
 *
 * Echoes roci_get_theme_toggle(). Nothing without the flag or outside
 * "toggle" mode.
 *
 * @param string $class Extra class(es) for the button.
 */
function roci_theme_toggle( $class = '' ) {
    echo roci_get_theme_toggle( $class ); // Escaped where it is built.
}


// ============================================================
// TEXT SIZE — opt-in via add_theme_support( 'roci-text-size' ) (v8.18.0)
// ============================================================
//
// A visitor button cycling text size 100% → 115% → 130%, remembered in
// localStorage 'roci-text-size'. Without the flag inc/text-size.php is never
// loaded and a site's output is unchanged. Loaded on after_setup_theme at
// priority 100 for the same reason as dark mode above.

function el_rocinante_load_text_size() {

    if ( ! current_theme_supports( 'roci-text-size' ) ) {
        return;
    }

    require_once get_template_directory() . '/inc/text-size.php';
}
add_action( 'after_setup_theme', 'el_rocinante_load_text_size', 100 );

/**
 * roci_text_size_toggle()
 *
 * RETURNS the visitor's text-size button for a child to place (beside its
 * theme toggle, for instance): echo roci_text_size_toggle();. ALWAYS
 * DEFINED, so a child may call it unconditionally: it returns '' without the
 * roci-text-size flag. The markup is built by inc/text-size.php.
 *
 * 8.21.1: $args, passed through. 'visible' => 'none' (default, unchanged
 * markup) | 'short' (a visible "Text size") | 'short-step' ("Text size" /
 * "Text size 115%"); 'short_label' => the short text. The accessible name
 * stays the full wording. Filter roci_text_size_labels rewords both.
 *
 * @param  string $class Extra class(es) for the button.
 * @param  array  $args  'visible', 'short_label'.
 * @return string
 */
function roci_text_size_toggle( $class = '', $args = array() ) {
    return function_exists( 'roci_text_size_toggle_markup' ) ? roci_text_size_toggle_markup( $class, $args ) : '';
}


// ============================================================
// TOP BAR — opt-in via add_theme_support( 'roci-topbar' ) (v8.22.0)
// ============================================================
//
// A slim utility bar above the main nav: WhatsApp and the socials at the
// start, the display buttons and Contact at the end, with two slots for the
// child. Without the flag inc/topbar.php is never loaded and roci_topbar()
// returns ''. Loaded on after_setup_theme at priority 100, as dark mode.

function el_rocinante_load_topbar() {

    if ( ! current_theme_supports( 'roci-topbar' ) ) {
        return;
    }

    require_once get_template_directory() . '/inc/topbar.php';
}
add_action( 'after_setup_theme', 'el_rocinante_load_topbar', 100 );

/**
 * roci_topbar()
 *
 * RETURNS the utility top bar for a child to place, normally first in its
 * roci_nav callback: echo roci_topbar( array( … ) );. ALWAYS DEFINED, so a
 * child may call it unconditionally: it returns '' without the roci-topbar
 * flag. The markup is built by inc/topbar.php.
 *
 * Args (all optional): 'icons' (bool, true), 'show_labels' (bool, false),
 * 'whatsapp' (bool, true), 'whatsapp_label' ('' | 'number' | text), 'email'
 * (bool, false), 'hours' (bool | text, false), 'socials' (bool, true),
 * 'theme_toggle' (bool, false; needs roci-dark-mode), 'text_size' (false |
 * 'none' | 'short' | 'short-step', false; needs roci-text-size), 'contact'
 * (false | URL | true for the Contact page), 'contact_label', 'contact_class',
 * 'class'. Slots: actions roci_topbar_start (after the parent's start items),
 * roci_topbar_middle (its own centred zone, printed only when hooked) and
 * roci_topbar_end (before the parent's end items). Filter: roci_topbar_args.
 *
 * @param  array $args
 * @return string
 */
function roci_topbar( $args = array() ) {
    return function_exists( 'roci_topbar_markup' ) ? roci_topbar_markup( $args ) : '';
}


// ============================================================
// 404 LOG — opt-in via add_theme_support( 'roci-404-log' ) (v8.4.0)
// ============================================================
//
// Inert without the flag: inc/404-log/ is never loaded, so there is no
// table, query, cron event or menu. Loaded at after_setup_theme 100 for the
// same reason as dark mode above.

function el_rocinante_load_404_log() {

    if ( ! current_theme_supports( 'roci-404-log' ) ) {
        return;
    }

    require_once get_template_directory() . '/inc/404-log/404-log.php';
}
add_action( 'after_setup_theme', 'el_rocinante_load_404_log', 100 );


// ============================================================
// VISITOR STATS — opt-in via add_theme_support( 'roci-stats' ) (v8.4.0)
// ============================================================
//
// Inert without the flag: inc/stats/ is never loaded, so there are no
// tables, script, route, widget or cron event. Loaded at after_setup_theme
// 100, like the modules above.

function el_rocinante_load_stats() {

    if ( ! current_theme_supports( 'roci-stats' ) ) {
        return;
    }

    require_once get_template_directory() . '/inc/stats/stats.php';
}
add_action( 'after_setup_theme', 'el_rocinante_load_stats', 100 );


// ============================================================
// INSIGHTS — the admin menu over roci-stats + roci-404-log (v8.10.0)
// + roci-indexnow (v8.20.0)
// ============================================================
//
// Loaded when any of the three flags is declared, after the modules (101).
// Display only: no table, script or cron of its own. Without any of them
// there is no menu, screen or widget.

function el_rocinante_load_insights() {

    if ( ! current_theme_supports( 'roci-stats' ) && ! current_theme_supports( 'roci-404-log' ) && ! current_theme_supports( 'roci-indexnow' ) ) {
        return;
    }

    require_once get_template_directory() . '/inc/insights/insights.php';
}
add_action( 'after_setup_theme', 'el_rocinante_load_insights', 101 );


// ============================================================
// INDEXNOW — opt-in via add_theme_support( 'roci-indexnow' ) (v8.4.0)
// ============================================================
//
// Inert without the flag: inc/indexnow.php is never loaded, so there is no
// key, key file, ping, backfill, Insights screen, row action or command.
// Loaded at after_setup_theme 100, like the modules above. Since v8.20.0 the
// manual triggers load beside it: inc/indexnow-admin.php in the admin,
// inc/indexnow-cli.php under WP-CLI.

function el_rocinante_load_indexnow() {

    if ( ! current_theme_supports( 'roci-indexnow' ) ) {
        return;
    }

    require_once get_template_directory() . '/inc/indexnow.php';

    if ( is_admin() ) {
        require_once get_template_directory() . '/inc/indexnow-admin.php';
    }
    if ( defined( 'WP_CLI' ) && WP_CLI ) {
        require_once get_template_directory() . '/inc/indexnow-cli.php';
    }
}
add_action( 'after_setup_theme', 'el_rocinante_load_indexnow', 100 );


// ============================================================
// FORM EVENTS — opt-in via add_theme_support( 'roci-form-events' ) (v8.32.0)
// ============================================================
//
// Inert without the flag: inc/form-events.php is never loaded, so there is no
// script, no filter on Gravity Forms and no event. Loaded at after_setup_theme
// 100, like the modules above.

function el_rocinante_load_form_events() {

    if ( ! current_theme_supports( 'roci-form-events' ) ) {
        return;
    }

    require_once get_template_directory() . '/inc/form-events.php';
}
add_action( 'after_setup_theme', 'el_rocinante_load_form_events', 100 );


// ============================================================
// POPUPS — opt-in via add_theme_support( 'roci-popups' ) (v8.34.0)
// ============================================================
//
// Native <dialog> popups, edited under Popups in wp-admin or declared on the
// roci_popups filter, opened by a click. Inert without the flag: inc/popups/
// is never loaded, so there is no post type, markup or script. Loaded at
// after_setup_theme 100, like the modules above.

function el_rocinante_load_popups() {

    if ( ! current_theme_supports( 'roci-popups' ) ) {
        return;
    }

    require_once get_template_directory() . '/inc/popups/popups.php';
}
add_action( 'after_setup_theme', 'el_rocinante_load_popups', 100 );

/**
 * roci_popup_link()
 *
 * RETURNS a link that opens a popup, and makes sure the page prints it:
 * echo roci_popup_link( $popup, array( 'label' => 'Book', 'class' => 'btn' ) );
 * ALWAYS DEFINED: '' without the roci-popups flag, and '' when the popup does
 * not exist or is not published, so a button never opens nothing. It works
 * without JavaScript too (the link jumps to the popup).
 *
 * Args: 'label' ('' = the popup's title), 'class', 'after' (the template's own
 * trusted markup after the label, an icon), 'fallback_url' (a plain link when
 * there is no popup).
 *
 * @param  int|string $popup A popup's post ID (what a select stores) or slug.
 * @param  array      $args
 * @return string
 */
function roci_popup_link( $popup, $args = array() ) {
    return function_exists( 'roci_popup_link_markup' ) ? roci_popup_link_markup( $popup, $args ) : '';
}

/**
 * roci_popup_needed()
 *
 * Print this popup on the current page, for a template that writes its own
 * link to #popup-{slug}. Call it before wp_footer.
 *
 * @param  int|string $popup Post ID or slug.
 * @return bool Whether the popup exists.
 */
function roci_popup_needed( $popup ) {
    $popup = function_exists( 'roci_get_popup' ) ? roci_get_popup( $popup ) : null;
    if ( $popup ) {
        roci_popups_queue( $popup['slug'] );
    }

    return (bool) $popup;
}

/**
 * roci_popup_options()
 *
 * Published popups for a select field: post ID => title (slug => title for one
 * declared in code). array() without the flag.
 *
 * @return array<int|string, string>
 */
function roci_popup_options() {
    return function_exists( 'roci_popups_list' ) ? roci_popups_list() : array();
}

/**
 * roci_popup_from_old_id()
 *
 * The popup that replaces a Popup Maker popup, by the ID already stored on the
 * site: a post ID or a slug for roci_popup_link(). 0 when there is none, and
 * while Popup Maker is active (keep printing the old button then).
 *
 * @param  int|string $old_id
 * @return int|string
 */
function roci_popup_from_old_id( $old_id ) {
    $popup = function_exists( 'roci_popup_by_old_id' ) ? roci_popup_by_old_id( $old_id ) : null;

    return $popup ? ( $popup['id'] ? $popup['id'] : $popup['slug'] ) : 0;
}


// ============================================================
// REMOVE WORDPRESS JUNK FROM HEAD
// ============================================================

remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'wp_oembed_add_host_js' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );


// ============================================================
// NO TRAILING SLASH ON CORE'S VOID TAGS IN <head> (v1.23.1, theme 8.4.2)
// ============================================================
//
// Core still writes XHTML-style void tags (`<link … />`, `<meta … />`); the
// W3C validator reports every one ("Trailing slash on void elements has no
// effect"). The page is HTML, so the slash goes — through core's own filters
// where they exist, else by buffering the one core printer and filtering its
// output. Only <link> and <meta> are touched, and only a final " />" / "/>";
// nothing else in the tag changes. A child or plugin that removed one of the
// printers below keeps it removed (the swap checks first).
//
//   stylesheet links           style_loader_tag
//   site icons + msapplication site_icon_meta_tags
//   feed links (+ extra)       feed_links / feed_links_extra, buffered
//   preload + resource hints   wp_preload_resources / wp_resource_hints, buffered

function el_rocinante_void_tag_html( $html ) {
    return preg_replace( '#<(link|meta)\b([^<>]*?)\s*/>#i', '<$1$2>', (string) $html );
}

add_filter( 'style_loader_tag', 'el_rocinante_void_tag_html' );

add_filter( 'site_icon_meta_tags', function( $tags ) {
    return array_map( 'el_rocinante_void_tag_html', (array) $tags );
} );

// On template_redirect, after the child theme and plugins have had their say:
// each printer still hooked at core's priority is swapped for a buffered copy.
function el_rocinante_void_tag_printers() {
    $printers = array(
        'wp_preload_resources' => 1,
        'wp_resource_hints'    => 2,
        'feed_links'           => 2,
        'feed_links_extra'     => 3,
    );

    foreach ( $printers as $printer => $priority ) {
        if ( $priority !== has_action( 'wp_head', $printer ) ) {
            continue;
        }

        remove_action( 'wp_head', $printer, $priority );
        add_action( 'wp_head', function() use ( $printer ) {
            ob_start();
            call_user_func( $printer );
            echo el_rocinante_void_tag_html( ob_get_clean() ); // Core's own escaped markup, only the slash removed.
        }, $priority );
    }
}
add_action( 'template_redirect', 'el_rocinante_void_tag_printers', 100 );


// ============================================================
// REMOVE WORDPRESS DEFAULT SEO OUTPUT — and the SEO plugin guard (v8.12.4)
// ============================================================
//
// roci_seo_plugin_active() (inc/seo-plugins.php): while Yoast, Rank Math,
// SEOPress, AIOSEO or The SEO Framework is loaded, the parent's SEO output is
// switched off and core's head handling is left for the plugin. Without one,
// roci_seo_core_head_unhook() (on 'wp') unhooks core's rel_canonical and
// wp_robots as these two lines used to at file load: header.php's ROBOTS
// block re-applies blog_public = 0 (noindex) — remove neither without the
// other.

require_once get_template_directory() . '/inc/seo-plugins.php';


// ============================================================
// DOCUMENT <title> — override with custom meta title field
// ============================================================

// ⚠ THE POST ID IS RESOLVED EXACTLY AS header.php RESOLVES $roci_post_id (see
// "WHICH POST OWNS THIS <head>" there), and the two must stay in step. With a
// bare get_the_ID() the posts page took the FIRST POST'S meta title as its
// <title>. Posts page -> page_for_posts; singular -> get_queried_object_id();
// everything else -> 0, NO post (v7.0.0): get_the_ID() there is the first
// post in the loop, so a search page took the first result's meta title.
// With 0 the filter returns $title untouched and core builds the title.
// While an SEO plugin is active (v8.12.4) it returns $title untouched too, so
// the plugin owns the <title>.
add_filter( 'pre_get_document_title', function( $title ) {
    if ( roci_seo_plugin_active() ) {
        return $title;
    }

    $posts_page_id = (int) get_option( 'page_for_posts' );

    if ( is_home() && ! is_front_page() && $posts_page_id ) {
        $post_id = $posts_page_id;
    } elseif ( is_singular() ) {
        $post_id = get_queried_object_id();
    } else {
        $post_id = 0;
    }

    if ( ! $post_id ) {
        return $title;
    }
    $meta_title = roci_get_field( 'roci_meta_title', $post_id );
    return $meta_title ? $meta_title : $title;
} );


// ============================================================
// BUSINESS SCHEMA SYSTEM
// ============================================================
//
// Loaded ahead of the settings system because the Business and Social tabs, the
// settings sanitizers and header.php's schema assembly all resolve their lists
// from roci_business_types(), roci_social_platforms() and (v7.5.0)
// roci_business_days() in business-hours.php. Every require in this
// file completes before any template renders or any admin screen is built, so
// the ordering is belt-and-braces rather than load-bearing — but it puts the
// definitions above their consumers, which is how it reads.

require_once get_template_directory() . '/inc/schema/business-types.php';
require_once get_template_directory() . '/inc/schema/social-platforms.php';
require_once get_template_directory() . '/inc/schema/business-hours.php';
require_once get_template_directory() . '/inc/schema/schema-tokens.php';

// BlogPosting JSON-LD + article:* meta on single posts (v8.3.0); printed by
// header.php, filterable (roci_article_schema_post_types, roci_article_author,
// roci_article_schema).
require_once get_template_directory() . '/inc/schema/article-schema.php';


// ============================================================
// THEME SETTINGS PAGE
// ============================================================

require_once get_template_directory() . '/inc/theme-settings/settings-loader.php';


// ============================================================
// PAGES SETTINGS PAGE
// ============================================================

require_once get_template_directory() . '/inc/pages/pages-register.php';


// ============================================================
// PAGE IDENTIFIER REGISTRY
// ============================================================

require_once get_template_directory() . '/inc/pages/page-registry.php';


// ============================================================
// PER-PAGE ASSET LOADER
// ============================================================

require_once get_template_directory() . '/inc/pages/page-assets.php';


// ============================================================
// METABOX FIELD DEFINITIONS
// ============================================================

require_once get_template_directory() . '/inc/metabox/metabox-loader.php';


// ============================================================
// LAYOUT BUNDLES — per-vertical feature bundles (theme-support gated)
// ============================================================

require_once get_template_directory() . '/inc/layout-bundles/layout-bundles.php';


// ============================================================
// FORMS (roci-forms) — opt-in, v8.0.0
// ============================================================
//
// INERT UNLESS THE CHILD DECLARES add_theme_support( 'roci-forms' ). The files
// only define functions; every hook checks roci_forms_enabled() when it runs
// (the opt-in cannot be known at file load — see the loader's header). Forms
// are declared by the child on the roci_forms filter and embedded with
// [roci_form id="…"]. Turnstile keys are wp-config.php constants only.

require_once get_template_directory() . '/inc/forms/forms-loader.php';


// ============================================================
// MAIL — authenticated SMTP for wp_mail(), v8.1.0
// ============================================================
//
// INERT UNTIL wp-config.php DEFINES ROCI_SMTP_HOST, ROCI_SMTP_USER AND
// ROCI_SMTP_PASS (and steps aside for an active SMTP plugin, or for
// ROCI_SMTP_DISABLED). Not opt-in like the forms: every site sends mail. The
// sender and the notification recipient are Theme Settings → Mail; the
// credentials are never in the database. Also `wp roci mail-test` /
// `wp roci mail-status`.

require_once get_template_directory() . '/inc/mail/mail.php';

// The mail log (v8.44.0): every email through wp_mail(), in its own table. Mail
// failures (v8.32.0): the ones that did not go out, with an alert in wp-admin.
// Always loaded, no flag; mail-failures.php loads the log and the webhook
// (v8.44.1), whose route exists only with ROCI_MAIL_WEBHOOK_SECRET.

require_once get_template_directory() . '/inc/mail/mail-failures.php';
require_once get_template_directory() . '/inc/mail/mail-log-screen.php';


// ============================================================
// SITEMAP FILTERS
// ============================================================

require_once get_template_directory() . '/inc/sitemap.php';


// ============================================================
// PAGE-CACHE PURGE — roci_purge_page_cache(), always loaded (v8.12.2)
// ============================================================
//
// One host-agnostic purge (LiteSpeed, Breeze, Varnish, then the
// roci_purge_page_cache action). Loaded before llms.txt and maintenance mode,
// which call it on their option saves.

require_once get_template_directory() . '/inc/cache-purge.php';


// ============================================================
// SECURITY HEADERS — always on, v8.13.0
// ============================================================
//
// Referrer-Policy, Permissions-Policy, Cross-Origin-Opener-Policy, a
// framing / base / object Content-Security-Policy and nosniff on the front
// end and wp-login.php; X-Powered-By removed. No HSTS (server / CDN). Off
// with ROCI_SECURITY_HEADERS false; list filterable (roci_security_headers).

require_once get_template_directory() . '/inc/security-headers.php';


// ============================================================
// FILE EDIT LOCK — always on, v8.17.3
// ============================================================
//
// wp-admin's Theme and Plugin File Editors are off on every site
// (edit_themes / edit_plugins / edit_files → do_not_allow). wp-config's
// DISALLOW_FILE_EDIT false does not re-open them; only the
// roci_allow_file_edit filter in committed code does.

require_once get_template_directory() . '/inc/file-edit-lock.php';


// ============================================================
// CHILD CATCH-UP — always on, v8.19.0
// ============================================================
//
// Reads the child's El Rocinante Tested header and this theme's CHANGELOG.md
// Child action lines: a Site Health status test, an "El Rocinante" section in
// Site Health → Info, and wp roci catch-up.

require_once get_template_directory() . '/inc/catch-up.php';


// ============================================================
// REQUIREMENTS — always on, v8.23.1
// ============================================================
//
// Lists the Meta Box pieces that are missing (core, MB Settings Page, MB
// Group, MB Conditional Logic): an admin notice for manage_options, a Site
// Health test and rows in Site Health → Info. Reports only; every existing
// function_exists( 'rwmb_meta' ) guard stays.

require_once get_template_directory() . '/inc/requirements.php';


// ============================================================
// VERSION STATUS — the Dashboard's El Rocinante block (v8.21.0)
// ============================================================
//
// Admin only. Inside core's Site Health widget for manage_options (else a
// small fallback widget): installed / latest parent, the child's tested
// version, the catch-up status, and "View changes".

if ( is_admin() ) {
    require_once get_template_directory() . '/inc/version-status.php';
}


// ============================================================
// SYSTEMS CHECK — which features are on (v8.36.0)
// ============================================================
//
// The features' display names, and their state in Site Health → Info, the
// Dashboard block and wp roci systems. Prints nothing on the front end.

require_once get_template_directory() . '/inc/systems/display-names.php';
require_once get_template_directory() . '/inc/systems/integrations.php';
require_once get_template_directory() . '/inc/systems/systems.php';


// ============================================================
// LLMS.TXT — opt-in, Theme Settings → SEO (v8.4.0)
// ============================================================

require_once get_template_directory() . '/inc/llms-txt.php';


// ============================================================
// MAINTENANCE MODE — Theme Settings → Maintenance (its own tab since v8.9.0),
// inert while off (v8.5.0)
// ============================================================

require_once get_template_directory() . '/inc/maintenance-mode.php';


// ============================================================
// CANONICAL REDIRECT — one address per post when a child filters
// post_link / post_type_link (v8.31.0)
// ============================================================

require_once get_template_directory() . '/inc/canonical-redirect.php';


// ============================================================
// ARCHIVE SUPPRESSION
// ============================================================

require_once get_template_directory() . '/inc/archive-suppression.php';


// ============================================================
// COMMENT SUPPRESSION
// ============================================================

require_once get_template_directory() . '/inc/comment-suppression.php';


// ============================================================
// HELPER FUNCTIONS — image & video output
// ============================================================

require_once get_template_directory() . '/inc/helpers.php';


// ============================================================
// ICONS — roci_icon(), the parent's general icon helper (v8.23.0)
// ============================================================
//
// Prints nothing by itself. Used by the utility top bar; any child template may
// call it. Filter roci_icons.

require_once get_template_directory() . '/inc/icons.php';


// ============================================================
// LCP PRELOAD — <link rel="preload"> for the page's hero image
// ============================================================
//
// Inert unless a child hooks roci_lcp_image. Must load after helpers.php: it
// builds the preload from jw_picture_sources() / jw_hero_picture_sources(), the
// same functions the hero markup uses, so the two can never disagree.

require_once get_template_directory() . '/inc/lcp-preload.php';


// ============================================================
// BLOG SHORTCODES
// ============================================================

require_once get_template_directory() . '/inc/blog-shortcodes.php';


// ============================================================
// FOLDER SYSTEM
// ============================================================

require_once get_template_directory() . '/inc/folders/folders.php';


// ============================================================
// REST GATE — meta_box and folder term IDs in post responses
// ============================================================

require_once get_template_directory() . '/inc/rest-gate.php';


// ============================================================
// MEDIA ADMIN
// ============================================================

require_once get_template_directory() . '/inc/media/media-used-on.php';
require_once get_template_directory() . '/inc/media/svg-support.php';


// ============================================================
// ADMIN CHROME
// ============================================================

require_once get_template_directory() . '/inc/admin/brand-scheme.php';


// ============================================================
// CUSTOM FIELD WRAPPER (Metabox)
// ============================================================

function roci_get_field( $field_id, $object_id = null ) {
    if ( ! function_exists( 'rwmb_meta' ) ) {
        return '';
    }
    if ( $object_id === null ) {
        $object_id = get_the_ID();
    }
    return rwmb_meta( $field_id, array(), $object_id );
}


// ============================================================
// OUTPUT ANALYTICS & INTEGRATIONS
// ============================================================
//
// GTM WINS OVER DIRECT GA (v8.17.2). Which Google tags print, ID validation,
// the GTM <noscript> (wp_body_open, priority 0) and the Integrations tab's
// notices live in inc/analytics.php — roci_analytics_ids(). With a valid GTM
// ID the direct GA tag below is skipped unless roci_analytics_load_ga_with_gtm
// returns true; an invalid ID prints nothing. The markup below is unchanged,
// so a GA-only site prints exactly what it did in 8.17.1.

require_once get_template_directory() . '/inc/analytics.php';

function el_rocinante_analytics() {

    $roci_analytics = roci_analytics_ids();
    $ga_id       = $roci_analytics['load_ga'] ? $roci_analytics['ga'] : '';
    $gtm_id      = $roci_analytics['load_gtm'] ? $roci_analytics['gtm'] : '';
    $fb_pixel    = roci_setting( 'integrations', 'fb_pixel_id' );
    $head_script = roci_setting( 'integrations', 'custom_head_script' );

    if ( $ga_id ) : ?>
        <!-- Google Analytics -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $ga_id ); ?>"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '<?php echo esc_attr( $ga_id ); ?>');
        </script>
    <?php endif;

    if ( $gtm_id ) : ?>
        <!-- Google Tag Manager -->
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
        new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
        j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
        'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
        })(window,document,'script','dataLayer','<?php echo esc_attr( $gtm_id ); ?>');</script>
    <?php endif;

    if ( $fb_pixel ) : ?>
        <!-- Facebook Pixel -->
        <script>
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
        n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
        document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init','<?php echo esc_attr( $fb_pixel ); ?>');
        fbq('track','PageView');
        </script>
    <?php endif;

    if ( $head_script ) :
        // Intentionally unescaped: roci_sanitize_integrations() stores the value
        // raw only for users with the unfiltered_html capability, and runs
        // wp_kses_post() (which strips <script>) for everyone else. Wrapping
        // this in esc_html() would break the custom-scripts feature for admins.
        echo $head_script;
    endif;

}
add_action( 'wp_head', 'el_rocinante_analytics' );


// ============================================================
// OUTPUT CUSTOM FOOTER SCRIPT
// ============================================================

function el_rocinante_footer_scripts() {
    $footer_script = roci_setting( 'integrations', 'custom_footer_script' );
    if ( $footer_script ) {
        // Intentionally unescaped: roci_sanitize_integrations() stores the value
        // raw only for users with the unfiltered_html capability, and runs
        // wp_kses_post() (which strips <script>) for everyone else. Wrapping
        // this in esc_html() would break the custom-scripts feature for admins.
        echo $footer_script;
    }
}
add_action( 'wp_footer', 'el_rocinante_footer_scripts' );