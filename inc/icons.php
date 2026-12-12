<?php
/**
 * Icons — the parent's general icon helper (roci_icon())
 *
 * One small, neutral icon set for components the parent renders (first the
 * utility top bar) and for any child template that wants the same glyphs.
 * Always loaded; it prints nothing by itself.
 *
 *   echo roci_icon( 'whatsapp' );                  // decorative, inherits colour
 *   echo roci_icon( 'email', 'my-class' );         // extra class(es)
 *
 * EVERY ICON IS:
 *   - a 24 × 24 viewBox, stroked in currentColor (fill none, stroke-width 2,
 *     round caps and joins), so it takes the text colour and one CSS rule
 *     sizes them all (Build components/_icons.scss: 1em square);
 *   - decorative: aria-hidden="true" focusable="false", no <title>. The name
 *     lives on the link or button around it (CONVENTIONS → "Icon markup").
 *
 * THE SET: whatsapp, email, clock, phone, link (the fallback for an unknown
 * social network), plus one per roci_social_platforms() key: google_business,
 * bing_places, facebook, instagram, tiktok, youtube, linkedin, twitter (alias
 * x), tripadvisor. Brand icons are simplified single-colour line glyphs, not
 * the brands' official marks.
 *
 * FILTER — roci_icons( $icons ): name => the INNER markup of the <svg> (paths,
 * circles …), drawn on the 24 × 24 grid. The wrapper and its attributes are
 * always the parent's, so a child-added icon is decorative and sized like the
 * rest. A non-array return is ignored; a non-string value counts as unknown.
 * Not memoized.
 *
 * The dark-mode toggle (inc/dark-mode.php) and the blog shortcodes
 * (roci_blog_icon()) keep their own icons, so their markup is unchanged.
 *
 * File:    inc/icons.php
 * Version: 1.0.0
 * Updated: 2026-12-12
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


/**
 * roci_icons()
 *
 * The icon set after the roci_icons filter: name => inner SVG markup.
 *
 * @return array<string, string>
 */
function roci_icons() {
    $icons = array(
        'whatsapp'        => '<path d="M3 21l1.65-4.95a8.5 8.5 0 1 1 3.3 3.3z"/><path d="M9.5 8.5c0 3.3 2.7 6 6 6l1-1.5-2-1-1 1c-1 0-2.5-1.5-2.5-2.5l1-1-1-2z"/>',
        'email'           => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 6l-10 7L2 6"/>',
        'clock'           => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'phone'           => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.8 2z"/>',
        'link'            => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.8 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
        'google_business' => '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12v8h14v-8"/><path d="M10 20v-5h4v5"/>',
        'bing_places'     => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'facebook'        => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'instagram'       => '<rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
        'tiktok'          => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.5 2.5 2.5 4.5 5 5"/>',
        'youtube'         => '<path d="M22.5 6.4a2.8 2.8 0 0 0-1.9-2C18.9 4 12 4 12 4s-6.9 0-8.6.5a2.8 2.8 0 0 0-1.9 1.9A29 29 0 0 0 1 11.8a29 29 0 0 0 .5 5.3A2.8 2.8 0 0 0 3.4 19c1.7.5 8.6.5 8.6.5s6.9 0 8.6-.5a2.8 2.8 0 0 0 1.9-1.9 29 29 0 0 0 .5-5.3 29 29 0 0 0-.5-5.4z"/><path d="M9.8 15l5.7-3.2-5.7-3.3z"/>',
        'linkedin'        => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6z"/><path d="M2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/>',
        'twitter'         => '<path d="M4 4l11.7 16H20L8.3 4z"/><path d="M4 20l6.8-7.4M20 4l-6.8 7.4"/>',
        'tripadvisor'     => '<circle cx="7" cy="13" r="3.5"/><circle cx="17" cy="13" r="3.5"/><path d="M3.5 9.5C6 7 9 6 12 6s6 1 8.5 3.5"/><path d="M7 13h.01M17 13h.01"/>',
    );
    $icons['x'] = $icons['twitter'];

    $filtered = apply_filters( 'roci_icons', $icons );

    return is_array( $filtered ) ? $filtered : $icons;
}

/**
 * roci_icon()
 *
 * One decorative icon as an inline <svg>, or '' for an unknown name.
 *
 * @param  string $name  An icon name from roci_icons().
 * @param  string $class Extra class(es) on the <svg>.
 * @return string
 */
function roci_icon( $name, $class = '' ) {
    $name  = is_string( $name ) ? $name : '';
    $icons = roci_icons();

    if ( '' === $name || ! isset( $icons[ $name ] ) || ! is_string( $icons[ $name ] ) || '' === $icons[ $name ] ) {
        return '';
    }

    $classes = trim( 'roci-icon roci-icon--' . sanitize_html_class( $name ) . ' ' . ( is_string( $class ) ? $class : '' ) );

    return '<svg class="' . esc_attr( $classes ) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24"'
        . ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"'
        . ' aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}
