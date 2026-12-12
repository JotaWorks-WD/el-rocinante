<?php
/**
 * Top Bar — the opt-in utility bar above the main nav (roci-topbar)
 *
 * Loaded ONLY when the child declares add_theme_support( 'roci-topbar' )
 * (el_rocinante_load_topbar(), functions.php). Without the flag nothing here
 * runs, roci_topbar() returns '' and a site's output is unchanged.
 *
 * One slim row of utilities that several children built for themselves:
 * WhatsApp and the social profiles at the start; the display buttons (dark
 * mode, text size) and Contact at the end. The parent builds the markup; the
 * child echoes it where it wants (normally first in its roci_nav callback,
 * before its <nav>), skins it, and decides where it shows. The structure-only
 * CSS is components/_topbar.scss in the parent build.
 *
 *   <div class="roci-topbar [class]">
 *     <div class="roci-topbar__start">
 *       WhatsApp link · socials list · do_action( 'roci_topbar_start' )
 *     </div>
 *     <div class="roci-topbar__end">
 *       do_action( 'roci_topbar_end' ) · dark-mode toggle · text-size button ·
 *       Contact link
 *     </div>
 *   </div>
 *
 * THE SLOT ORDER IS FIXED: roci_topbar_start fires AFTER the parent's start
 * items, roci_topbar_end BEFORE the parent's end items, so a child's own item
 * (a weather chip, an email link) sits in the middle of the bar, between the
 * parent's groups. DOM order = visual order = tab order.
 *
 * ACCESSIBILITY: no landmark role on the bar (it sits inside the header's
 * banner, before the primary nav); the socials are a list named "Social
 * media"; every link names itself in text, external links carry
 * jw_link_atts() and jw_new_tab_note(); the buttons keep the names their own
 * builders give them. Targets are --target-min (the CSS).
 *
 * File:    inc/topbar.php
 * Version: 1.0.0
 * Updated: 2026-12-12
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


/**
 * roci_topbar_defaults()
 *
 * Internal. The args and their defaults.
 *
 * @return array
 */
function roci_topbar_defaults() {
    return array(
        'whatsapp'       => true,   // bool: roci_whatsapp_url(); nothing when it is ''
        'whatsapp_label' => '',     // visible text; '' → "WhatsApp"
        'socials'        => true,   // bool: roci_social_links()
        'theme_toggle'   => false,  // bool: only with roci-dark-mode (and Colour mode "toggle")
        'text_size'      => false,  // false | 'none' | 'short' | 'short-step': only with roci-text-size
        'contact'        => false,  // false | a URL | true (the Contact page, resolved)
        'contact_label'  => '',     // visible text; '' → "Contact"
        'class'          => '',     // extra classes on the bar
    );
}

/**
 * roci_topbar_contact_url()
 *
 * Internal. The 'contact' arg as a URL: a non-empty string is the URL;
 * true resolves the site's Contact page with roci_get_page_url() (the page
 * using pages/page-contact.php, else the published page with the slug
 * "contact"); anything else, or no match, is ''.
 *
 * @param  mixed $contact
 * @return string
 */
function roci_topbar_contact_url( $contact ) {
    if ( true === $contact ) {
        return function_exists( 'roci_get_page_url' ) ? (string) roci_get_page_url( 'pages/page-contact.php', 'contact' ) : '';
    }

    return is_string( $contact ) ? trim( $contact ) : '';
}

/**
 * roci_topbar_link()
 *
 * Internal. One text link: the house link attributes for an external URL
 * (jw_link_atts()) plus its new-tab note, and the current-page state. ''
 * when esc_url() rejects the URL (never an empty href).
 *
 * @param  string $class
 * @param  string $url
 * @param  string $text Visible text (the accessible name).
 * @return string
 */
function roci_topbar_link( $class, $url, $text ) {
    if ( '' === esc_url( $url ) ) {
        return '';
    }

    $atts = function_exists( 'jw_link_atts' ) ? jw_link_atts( $url ) : '';
    $atts .= function_exists( 'roci_current_atts' ) ? roci_current_atts( $url ) : '';
    $note = function_exists( 'jw_new_tab_note' ) ? jw_new_tab_note( $url ) : '';

    return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . $atts . '>' . esc_html( $text ) . $note . '</a>';
}

/**
 * roci_topbar_capture()
 *
 * Internal. Runs an action and returns what its callbacks echoed.
 *
 * @param  string $hook
 * @param  array  $args
 * @return string
 */
function roci_topbar_capture( $hook, $args ) {
    ob_start();
    do_action( $hook, $args );
    return trim( (string) ob_get_clean() );
}

/**
 * roci_topbar_markup()
 *
 * Internal. The bar's markup. A child never calls it: roci_topbar()
 * (functions.php) always exists and delegates here when this file is loaded.
 *
 * $args (all optional; unknown keys are ignored) — roci_topbar_defaults(),
 * then the filter roci_topbar_args( $args ). Returns '' when both zones are
 * empty (no item and no slot output).
 *
 * @param  array $args
 * @return string
 */
function roci_topbar_markup( $args = array() ) {
    $args = wp_parse_args( is_array( $args ) ? $args : array(), roci_topbar_defaults() );
    $args = apply_filters( 'roci_topbar_args', $args );
    $args = wp_parse_args( is_array( $args ) ? $args : array(), roci_topbar_defaults() );

    // ---- Start: WhatsApp, the socials, then the child's slot ----------------
    $start = '';

    if ( $args['whatsapp'] ) {
        $wa = function_exists( 'roci_whatsapp_url' ) ? roci_whatsapp_url() : '';
        if ( '' !== $wa ) {
            $label  = is_string( $args['whatsapp_label'] ) && '' !== trim( $args['whatsapp_label'] ) ? trim( $args['whatsapp_label'] ) : __( 'WhatsApp', 'rocinante' );
            $start .= roci_topbar_link( 'roci-topbar__link roci-topbar__whatsapp', $wa, $label );
        }
    }

    if ( $args['socials'] ) {
        $links = function_exists( 'roci_social_links' ) ? roci_social_links() : array();
        $items = '';
        foreach ( (array) $links as $link ) {
            if ( empty( $link['url'] ) || ! isset( $link['label'], $link['network'] ) ) {
                continue;
            }
            $items .= '<li>' . roci_topbar_link( 'roci-topbar__link roci-topbar__social-link roci-topbar__social-link--' . sanitize_html_class( $link['network'] ), $link['url'], $link['label'] ) . '</li>';
        }
        if ( '' !== $items ) {
            $start .= '<ul class="roci-topbar__social" role="list" aria-label="' . esc_attr__( 'Social media', 'rocinante' ) . '">' . $items . '</ul>';
        }
    }

    $start .= roci_topbar_capture( 'roci_topbar_start', $args );

    // ---- End: the child's slot, the display buttons, Contact ----------------
    $end = roci_topbar_capture( 'roci_topbar_end', $args );

    if ( $args['theme_toggle'] && current_theme_supports( 'roci-dark-mode' ) && function_exists( 'roci_get_theme_toggle' ) ) {
        $end .= roci_get_theme_toggle( 'roci-topbar__tool roci-topbar__theme' );
    }

    if ( in_array( $args['text_size'], array( 'none', 'short', 'short-step' ), true ) && current_theme_supports( 'roci-text-size' ) && function_exists( 'roci_text_size_toggle' ) ) {
        $end .= roci_text_size_toggle( 'roci-topbar__tool roci-topbar__text-size', array( 'visible' => $args['text_size'] ) );
    }

    $contact = roci_topbar_contact_url( $args['contact'] );
    if ( '' !== $contact ) {
        $label = is_string( $args['contact_label'] ) && '' !== trim( $args['contact_label'] ) ? trim( $args['contact_label'] ) : __( 'Contact', 'rocinante' );
        $end  .= roci_topbar_link( 'roci-topbar__link roci-topbar__contact', $contact, $label );
    }

    if ( '' === $start && '' === $end ) {
        return '';
    }

    $classes = trim( 'roci-topbar ' . ( is_string( $args['class'] ) ? $args['class'] : '' ) );

    return '<div class="' . esc_attr( $classes ) . '">'
        . '<div class="roci-topbar__start">' . $start . '</div>'
        . '<div class="roci-topbar__end">' . $end . '</div>'
        . '</div>';
}
