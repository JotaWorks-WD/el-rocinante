<?php
/**
 * Top Bar — the opt-in utility bar above the main nav (roci-topbar)
 *
 * Loaded ONLY when the child declares add_theme_support( 'roci-topbar' )
 * (el_rocinante_load_topbar(), functions.php). Without the flag nothing here
 * runs, roci_topbar() returns '' and a site's output is unchanged.
 *
 * One slim row of utilities: WhatsApp, the business email and hours, and the
 * social profiles at the start; an optional centred middle zone; the display
 * buttons (dark mode, text size) and Contact at the end. The parent builds the
 * markup; the child echoes it where it wants (normally first in its roci_nav
 * callback, before its <nav>), skins it, and decides where it shows. The
 * structure-only CSS is components/_topbar.scss in the parent build.
 *
 *   <div class="roci-topbar [roci-topbar--has-middle] [class]">
 *     <div class="roci-topbar__start">
 *       WhatsApp · email · hours · socials list · do_action( 'roci_topbar_start' )
 *     </div>
 *     <div class="roci-topbar__middle">              (only when hooked)
 *       do_action( 'roci_topbar_middle' )
 *     </div>
 *     <div class="roci-topbar__end">
 *       do_action( 'roci_topbar_end' ) · dark-mode toggle · text-size button ·
 *       Contact link
 *     </div>
 *   </div>
 *
 * THE SLOT ORDER IS FIXED: roci_topbar_start fires AFTER the parent's start
 * items, roci_topbar_end BEFORE the parent's end items, and roci_topbar_middle
 * has the middle zone to itself (a weather chip, a notice). DOM order = visual
 * order = tab order.
 *
 * ICONS (v1.1.0, 'icons' => true by default): WhatsApp, email, hours and each
 * social carry roci_icon() (inc/icons.php) before their text. The text is then
 * visually hidden (still the accessible name) unless 'show_labels' is true, or
 * for WhatsApp unless 'whatsapp_label' asks to show it. Hours always show their
 * text: they are not a link, so a hidden text could not be reached by sight.
 * 'icons' => false prints the 8.22.0 text links, byte for byte.
 *
 * ACCESSIBILITY: no landmark role on the bar (it sits inside the header's
 * banner, before the primary nav); the socials are a list named "Social
 * media"; every link's name is its full text, its visible text first (WCAG
 * 2.5.3), external links carry jw_link_atts() and jw_new_tab_note(); icons
 * are aria-hidden; the buttons keep the names their own builders give them.
 * Targets are --target-min (the CSS).
 *
 * 1.1.0 (El Rocinante 8.23.0): icons, 'show_labels', 'whatsapp_label' =>
 * 'number', 'email', 'hours', 'contact_class', the middle zone and its action.
 *
 * 1.1.1 (El Rocinante 8.27.0): the socials <ul> no longer carries
 * role="list" (the 8.4.2 rule: the parent's zero-width list marker keeps the
 * list semantics in Safari, and the validator flags the role as redundant).
 * A child that styled it through [role="list"] selects .roci-topbar__social.
 *
 * File:    inc/topbar.php
 * Version: 1.1.1
 * Updated: 2026-12-19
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
        'icons'          => true,   // bool: an icon before WhatsApp, email, hours and each social
        'show_labels'    => false,  // bool: with icons, show the text too (else it is visually hidden)
        'whatsapp'       => true,   // bool: roci_whatsapp_url(); nothing when it is ''
        'whatsapp_label' => '',     // '' → "WhatsApp" · 'number' → the display number, shown · other text, shown
        'email'          => false,  // bool: Theme Settings → Business → Email, a mailto: link
        'hours'          => false,  // bool | text: the Business hours summary (or this text), plain text
        'socials'        => true,   // bool: roci_social_links()
        'theme_toggle'   => false,  // bool: only with roci-dark-mode (and Colour mode "toggle")
        'text_size'      => false,  // false | 'none' | 'short' | 'short-step': only with roci-text-size
        'contact'        => false,  // false | a URL | true (the Contact page, resolved)
        'contact_label'  => '',     // visible text; '' → "Contact"
        'contact_class'  => '',     // extra classes on the Contact link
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
 * $inner, when given, is the link's already-escaped content in place of
 * esc_html( $text ) (the icon forms, v1.1.0).
 *
 * @param  string      $class
 * @param  string      $url
 * @param  string      $text  Visible text (the accessible name).
 * @param  string|null $inner Escaped inner markup, or null for the text.
 * @return string
 */
function roci_topbar_link( $class, $url, $text, $inner = null ) {
    if ( '' === esc_url( $url ) ) {
        return '';
    }

    $atts = function_exists( 'jw_link_atts' ) ? jw_link_atts( $url ) : '';
    $atts .= function_exists( 'roci_current_atts' ) ? roci_current_atts( $url ) : '';
    $note = function_exists( 'jw_new_tab_note' ) ? jw_new_tab_note( $url ) : '';

    return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . $atts . '>' . ( null === $inner ? esc_html( $text ) : $inner ) . $note . '</a>';
}

/**
 * roci_topbar_content()
 *
 * Internal. An item's inner markup: the icon (when on), then the text, then a
 * screen-reader-only suffix. With icons and $show false, text and suffix are
 * one visually hidden span; otherwise the text is in .roci-topbar__text.
 * Without icons and without a suffix it returns null, which keeps the 8.22.0
 * text-only markup in roci_topbar_link().
 *
 * @param  bool   $icons
 * @param  string $icon   roci_icon() name.
 * @param  string $text   The visible (or hidden) text.
 * @param  bool   $show   Whether the text is shown when there is an icon.
 * @param  string $suffix Screen-reader-only text after it ('' for none).
 * @return string|null
 */
function roci_topbar_content( $icons, $icon, $text, $show, $suffix = '' ) {
    if ( ! $icons ) {
        if ( '' === $suffix ) {
            return null;
        }
        return esc_html( $text ) . '<span class="screen-reader-text">' . esc_html( $suffix ) . '</span>';
    }

    $svg = function_exists( 'roci_icon' ) ? roci_icon( $icon, 'roci-topbar__icon' ) : '';

    if ( ! $show ) {
        return $svg . '<span class="roci-topbar__text screen-reader-text">' . esc_html( $text . $suffix ) . '</span>';
    }

    return $svg . '<span class="roci-topbar__text">' . esc_html( $text ) . '</span>'
        . ( '' === $suffix ? '' : '<span class="screen-reader-text">' . esc_html( $suffix ) . '</span>' );
}

/**
 * roci_topbar_whatsapp_display_number()
 *
 * Internal. The WhatsApp number as people write it: the Business phone
 * (primary, then secondary) whose digits are the WhatsApp number's, else "+"
 * and the digits. '' without a number.
 *
 * @return string
 */
function roci_topbar_whatsapp_display_number() {
    $digits = function_exists( 'roci_whatsapp_number' ) ? (string) roci_whatsapp_number() : '';
    if ( '' === $digits ) {
        return '';
    }

    if ( function_exists( 'roci_phone_number' ) ) {
        foreach ( array( 'primary', 'secondary' ) as $which ) {
            $phone = (string) roci_phone_number( $which );
            if ( '' !== $phone && preg_replace( '/\D+/', '', $phone ) === $digits ) {
                return $phone;
            }
        }
    }

    return '+' . $digits;
}

/**
 * roci_topbar_hours_text()
 *
 * Internal. The Business hours as one line, from the same grouping the schema
 * uses (roci_group_business_hours()): "Mon–Fri 8:00 am – 5:00 pm · Sat 9:00
 * am – 1:00 pm", a 24-hour run as "Open 24 hours", times in the site's time
 * format. '' when no day is open.
 *
 * @return string
 */
function roci_topbar_hours_text() {
    if ( ! function_exists( 'roci_group_business_hours' ) || ! function_exists( 'roci_get_business_hours' ) ) {
        return '';
    }

    $short = array(
        'mon' => __( 'Mon', 'rocinante' ),
        'tue' => __( 'Tue', 'rocinante' ),
        'wed' => __( 'Wed', 'rocinante' ),
        'thu' => __( 'Thu', 'rocinante' ),
        'fri' => __( 'Fri', 'rocinante' ),
        'sat' => __( 'Sat', 'rocinante' ),
        'sun' => __( 'Sun', 'rocinante' ),
    );
    $format = (string) get_option( 'time_format', 'g:i a' );
    $utc    = new DateTimeZone( 'UTC' );
    $parts  = array();

    foreach ( roci_group_business_hours( roci_get_business_hours() ) as $run ) {
        $days  = (array) $run['days'];
        $first = reset( $days );
        $last  = end( $days );
        if ( ! isset( $short[ $first ], $short[ $last ] ) ) {
            continue;
        }
        $label = $first === $last ? $short[ $first ] : $short[ $first ] . '–' . $short[ $last ];

        if ( '24h' === $run['state'] ) {
            $parts[] = $label . ' ' . __( 'Open 24 hours', 'rocinante' );
            continue;
        }

        $opens   = wp_date( $format, strtotime( '1970-01-01 ' . $run['opens'] . ' UTC' ), $utc );
        $closes  = wp_date( $format, strtotime( '1970-01-01 ' . $run['closes'] . ' UTC' ), $utc );
        $parts[] = $label . ' ' . $opens . ' – ' . $closes;
    }

    return implode( ' · ', $parts );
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
 * then the filter roci_topbar_args( $args ). Returns '' when every zone is
 * empty (no item and no slot output).
 *
 * @param  array $args
 * @return string
 */
function roci_topbar_markup( $args = array() ) {
    $args = wp_parse_args( is_array( $args ) ? $args : array(), roci_topbar_defaults() );
    $args = apply_filters( 'roci_topbar_args', $args );
    $args = wp_parse_args( is_array( $args ) ? $args : array(), roci_topbar_defaults() );

    $icons = (bool) $args['icons'];
    $show  = (bool) $args['show_labels'];

    // ---- Start: WhatsApp, email, hours, the socials, then the child's slot --
    $start = '';

    if ( $args['whatsapp'] ) {
        $wa = function_exists( 'roci_whatsapp_url' ) ? roci_whatsapp_url() : '';
        if ( '' !== $wa ) {
            $wa_label = is_string( $args['whatsapp_label'] ) ? trim( $args['whatsapp_label'] ) : '';
            $number   = 'number' === $wa_label ? roci_topbar_whatsapp_display_number() : '';

            if ( '' !== $number ) {
                // The number shown, "on WhatsApp" for screen readers: the visible
                // text starts the accessible name.
                $label = $number;
                $inner = roci_topbar_content( $icons, 'whatsapp', $number, true, ' ' . __( 'on WhatsApp', 'rocinante' ) );
            } else {
                $label = ( '' !== $wa_label && 'number' !== $wa_label ) ? $wa_label : __( 'WhatsApp', 'rocinante' );
                $inner = roci_topbar_content( $icons, 'whatsapp', $label, $show || ( '' !== $wa_label && 'number' !== $wa_label ) );
            }
            $start .= roci_topbar_link( 'roci-topbar__link roci-topbar__whatsapp', $wa, $label, $inner );
        }
    }

    if ( $args['email'] ) {
        $email = function_exists( 'roci_setting' ) ? sanitize_email( (string) roci_setting( 'business', 'email' ) ) : '';
        if ( '' !== $email && is_email( $email ) ) {
            $shown = function_exists( 'antispambot' ) ? antispambot( $email ) : $email;
            $href  = 'mailto:' . ( function_exists( 'antispambot' ) ? antispambot( $email, 1 ) : $email );
            // Hidden: "Email name@example.com"; shown: the address itself.
            $text  = $icons && ! $show ? __( 'Email', 'rocinante' ) . ' ' . $shown : $shown;
            $inner = $icons
                ? roci_icon( 'email', 'roci-topbar__icon' ) . '<span class="roci-topbar__text' . ( $show ? '' : ' screen-reader-text' ) . '">' . wp_kses( $text, array() ) . '</span>'
                : wp_kses( $text, array() );
            $start .= roci_topbar_link( 'roci-topbar__link roci-topbar__email', $href, $email, $inner );
        }
    }

    if ( $args['hours'] ) {
        $hours = is_string( $args['hours'] ) ? trim( $args['hours'] ) : roci_topbar_hours_text();
        if ( '' !== $hours ) {
            // Not a link, so its text is always shown (an icon alone could not
            // be read by sight); "Opening hours:" is for screen readers.
            $start .= '<span class="roci-topbar__hours">'
                . ( $icons && function_exists( 'roci_icon' ) ? roci_icon( 'clock', 'roci-topbar__icon' ) : '' )
                . '<span class="screen-reader-text">' . esc_html__( 'Opening hours:', 'rocinante' ) . ' </span>'
                . '<span class="roci-topbar__text">' . esc_html( $hours ) . '</span>'
                . '</span>';
        }
    }

    if ( $args['socials'] ) {
        $links = function_exists( 'roci_social_links' ) ? roci_social_links() : array();
        $items = '';
        foreach ( (array) $links as $link ) {
            if ( empty( $link['url'] ) || ! isset( $link['label'], $link['network'] ) ) {
                continue;
            }
            $network = (string) $link['network'];
            $icon    = ( $icons && function_exists( 'roci_icon' ) && '' !== roci_icon( $network ) ) ? $network : 'link';
            $items  .= '<li>' . roci_topbar_link(
                'roci-topbar__link roci-topbar__social-link roci-topbar__social-link--' . sanitize_html_class( $network ),
                $link['url'],
                $link['label'],
                roci_topbar_content( $icons, $icon, (string) $link['label'], $show )
            ) . '</li>';
        }
        if ( '' !== $items ) {
            $start .= '<ul class="roci-topbar__social" aria-label="' . esc_attr__( 'Social media', 'rocinante' ) . '">' . $items . '</ul>';
        }
    }

    $start .= roci_topbar_capture( 'roci_topbar_start', $args );

    // ---- Middle: the child's slot alone, printed only when it prints --------
    $middle = roci_topbar_capture( 'roci_topbar_middle', $args );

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
        $label  = is_string( $args['contact_label'] ) && '' !== trim( $args['contact_label'] ) ? trim( $args['contact_label'] ) : __( 'Contact', 'rocinante' );
        $cclass = is_string( $args['contact_class'] ) ? trim( $args['contact_class'] ) : '';
        $end   .= roci_topbar_link( trim( 'roci-topbar__link roci-topbar__contact ' . $cclass ), $contact, $label );
    }

    if ( '' === $start && '' === $middle && '' === $end ) {
        return '';
    }

    $classes = trim( 'roci-topbar ' . ( '' !== $middle ? 'roci-topbar--has-middle ' : '' ) . ( is_string( $args['class'] ) ? $args['class'] : '' ) );

    return '<div class="' . esc_attr( $classes ) . '">'
        . '<div class="roci-topbar__start">' . $start . '</div>'
        . ( '' !== $middle ? '<div class="roci-topbar__middle">' . $middle . '</div>' : '' )
        . '<div class="roci-topbar__end">' . $end . '</div>'
        . '</div>';
}
