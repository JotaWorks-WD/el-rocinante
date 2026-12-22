<?php
/**
 * Display names — the ship names of the parent's features
 *
 * One map: feature key => deck, ship name, plain name. DISPLAY ONLY. Slugs,
 * option keys, hooks, WP-CLI commands, CSS classes and function names never use
 * a ship name, and nothing may match on one: they are translated and can be
 * changed by a filter.
 *
 * SHOWN IN: Systems Check (inc/systems/systems.php), four Theme Settings tab
 * labels, and the headings of the Insights and Popups screens, always beside
 * the plain name. NOT in admin menu titles (WordPress builds the submenu
 * screens' ids from the parent menu's title), widget titles, notices, WP-CLI
 * help, Site Health test labels, or anything a visitor sees.
 *
 * FILTERS
 *   roci_display_names( $names )        change a name; '' drops the ship name
 *   roci_display_names_plain( false )   true: plain names everywhere, no decks
 *
 * Read the map when it is shown, never at file load: its strings are
 * translated, and the text domain loads on after_setup_theme.
 *
 * 1.0.1 (8.36.1) — maintenance mode's ship name is spelled "Dry Dock", like its
 * deck.
 *
 * File:    inc/systems/display-names.php
 * Version: 1.0.1
 * Updated: 2026-12-22
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_display_names()
 *
 * The map, after both filters: key => array( deck, ship, plain ).
 *
 * @return array<string, array{deck: string, ship: string, plain: string}>
 */
function roci_display_names() {
    $bridge = __( 'Bridge', 'rocinante' );
    $comms  = __( 'Comms', 'rocinante' );
    $engine = __( 'Engine Room', 'rocinante' );
    $crew   = __( 'Crew Quarters', 'rocinante' );
    $dock   = __( 'Dry Dock', 'rocinante' );

    $names = array(
        'systems'        => array( $bridge, __( 'Systems Check', 'rocinante' ), __( 'Feature status', 'rocinante' ) ),
        'catch-up'       => array( $bridge, __( 'Pre-flight Checklist', 'rocinante' ), __( 'Versions and requirements', 'rocinante' ) ),
        'topbar'         => array( $bridge, __( 'Masthead', 'rocinante' ), __( 'Top bar', 'rocinante' ) ),
        'forms'          => array( $comms, __( 'Tightbeam', 'rocinante' ), __( 'Forms', 'rocinante' ) ),
        'mail'           => array( $comms, __( 'Comms Array', 'rocinante' ), __( 'Mail', 'rocinante' ) ),
        'mail-failures'  => array( $comms, __( 'Damage Report', 'rocinante' ), __( 'Mail failures', 'rocinante' ) ),
        'antispam'       => array( $comms, __( 'Point Defense', 'rocinante' ), __( 'Spam protection', 'rocinante' ) ),
        'integrations'   => array( $comms, __( 'Uplink', 'rocinante' ), __( 'Google tags and other IDs', 'rocinante' ) ),
        'seo'            => array( $engine, __( 'Transponder', 'rocinante' ), __( 'SEO and schema', 'rocinante' ) ),
        'indexnow'       => array( $engine, __( 'Beacon', 'rocinante' ), __( 'IndexNow', 'rocinante' ) ),
        'redirects'      => array( $engine, __( 'Course Correction', 'rocinante' ), __( 'Redirects', 'rocinante' ) ),
        'hardening'      => array( $engine, __( 'Hull Plating', 'rocinante' ), __( 'Security headers and file editor lock', 'rocinante' ) ),
        'popups'         => array( $crew, __( 'Airlock', 'rocinante' ), __( 'Popups', 'rocinante' ) ),
        'dark-mode'      => array( $crew, __( 'Running Lights', 'rocinante' ), __( 'Light and dark mode', 'rocinante' ) ),
        'text-size'      => array( $crew, __( 'Optics', 'rocinante' ), __( 'Text size', 'rocinante' ) ),
        'directions'     => array( $crew, __( 'Bearing', 'rocinante' ), __( 'Directions link', 'rocinante' ) ),
        'icons'          => array( $crew, __( 'Insignia', 'rocinante' ), __( 'Icons', 'rocinante' ) ),
        'footer-credit'  => array( $crew, __( 'Registry', 'rocinante' ), __( 'Footer credit', 'rocinante' ) ),
        'folders'        => array( __( 'Cargo Hold', 'rocinante' ), __( 'Cargo Hold', 'rocinante' ), __( 'Media folders', 'rocinante' ) ),
        'insights'       => array( __( 'Sensor Deck', 'rocinante' ), __( 'Telemetry', 'rocinante' ), __( 'Insights', 'rocinante' ) ),
        'maintenance'    => array( $dock, $dock, __( 'Maintenance mode', 'rocinante' ) ),
        'standby'        => array( $dock, __( 'Escape Pod', 'rocinante' ), __( 'Standby theme', 'rocinante' ) ),
    );

    foreach ( $names as $key => $name ) {
        $names[ $key ] = array_combine( array( 'deck', 'ship', 'plain' ), $name );
    }

    $out   = $names;
    $given = apply_filters( 'roci_display_names', $names );

    foreach ( is_array( $given ) ? $given : array() as $key => $name ) {
        $base = isset( $names[ $key ] ) ? $names[ $key ] : array( 'deck' => '', 'ship' => '', 'plain' => (string) $key );
        foreach ( $base as $part => $default ) {
            $base[ $part ] = is_array( $name ) && isset( $name[ $part ] ) && is_scalar( $name[ $part ] ) ? trim( (string) $name[ $part ] ) : $default;
        }
        $out[ $key ] = $base;
    }

    if ( true === apply_filters( 'roci_display_names_plain', false ) ) {
        foreach ( $out as $key => $name ) {
            $out[ $key ]['deck'] = '';
            $out[ $key ]['ship'] = '';
        }
    }

    return $out;
}

/**
 * roci_display_name()
 *
 * A feature's ship name, or its plain name when there is none. '' for a key
 * that is not in the map. Escape it on output.
 *
 * @param  string $key
 * @return string
 */
function roci_display_name( $key ) {
    $names = roci_display_names();

    if ( ! isset( $names[ $key ] ) ) {
        return '';
    }

    return '' !== $names[ $key ]['ship'] ? $names[ $key ]['ship'] : $names[ $key ]['plain'];
}

/**
 * roci_display_label()
 *
 * A screen heading or tab label: "Popups · Airlock", plain name first, or the
 * label alone when the feature has no ship name. Escape it on output.
 *
 * @param  string $label The label as it reads today.
 * @param  string $key
 * @return string
 */
function roci_display_label( $label, $key ) {
    $names = roci_display_names();

    return empty( $names[ $key ]['ship'] ) ? (string) $label : $label . ' · ' . $names[ $key ]['ship'];
}
