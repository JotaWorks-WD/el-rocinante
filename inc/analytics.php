<?php
/**
 * Analytics — Which Google Tags Load (GTM wins over direct GA)
 *
 * Theme Settings → Integrations stores two IDs in the option roci_integrations:
 * ga_id (Google Analytics 4, "G-…") and gtm_id (Google Tag Manager, "GTM-…").
 * el_rocinante_analytics() (functions.php, wp_head) prints their head tags;
 * this file decides WHICH, validates the IDs, prints GTM's <noscript> and
 * builds the Integrations tab's notices.
 *
 * THE RULE (El Rocinante 8.17.2, cleanup list item 23, decided 2026-12-10):
 *   GA only     → the GA tag, byte-identical to 8.17.1.
 *   GTM only    → the GTM head snippet + the GTM <noscript> iframe, first
 *                 thing in <body> (wp_body_open, priority 0).
 *   Both        → GTM only. The direct GA tag is skipped, because a site that
 *                 also configures GA inside GTM would count every visit
 *                 twice. Filter roci_analytics_load_ga_with_gtm (default
 *                 false) returns true to load both, as before 8.17.2.
 *   Neither     → nothing.
 *   An ID that fails validation counts as NOT SET: it prints nothing and the
 *   Integrations tab says so. So an invalid GTM ID next to a valid GA ID
 *   loads GA (nothing would load otherwise).
 *
 * Logged-in users, administrators included, get the tags exactly as visitors
 * do — unchanged from before 8.17.2. Consent gating is parked (not here).
 *
 * The noscript needs the theme's header.php to call wp_body_open(); the
 * parent's does, and a child that ships its own <body> without it loses only
 * the noscript.
 *
 * 1.1.0 (8.43.0): warnings for a Pixel ID that is not digits only (it is still
 * printed) and for a custom script that loads a tag whose ID field is filled.
 *
 * File:    inc/analytics.php
 * Version: 1.1.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// IDS — read and validate
// ============================================================

/**
 * roci_analytics_valid_ga_id()
 *
 * A Google Analytics 4 measurement ID: "G-" then 4–20 upper-case letters or
 * digits (G-XXXXXXXXXX). Case-sensitive, as Google issues them. Old Universal
 * Analytics IDs (UA-…) do not pass; UA stopped processing data in 2023.
 *
 * @param  mixed $id
 * @return bool
 */
function roci_analytics_valid_ga_id( $id ) {
    return is_string( $id ) && 1 === preg_match( '/^G-[A-Z0-9]{4,20}$/', $id );
}

/**
 * roci_analytics_valid_gtm_id()
 *
 * A Google Tag Manager container ID: "GTM-" then 4–12 upper-case letters or
 * digits (GTM-XXXXXXX). Case-sensitive.
 *
 * @param  mixed $id
 * @return bool
 */
function roci_analytics_valid_gtm_id( $id ) {
    return is_string( $id ) && 1 === preg_match( '/^GTM-[A-Z0-9]{4,12}$/', $id );
}

/**
 * roci_analytics_valid_pixel_id()
 *
 * A Facebook Pixel ID: digits only. A warning, not a gate: the Pixel prints
 * whatever is stored, as it always has.
 *
 * @param  mixed $id
 * @return bool
 */
function roci_analytics_valid_pixel_id( $id ) {
    return is_string( $id ) && 1 === preg_match( '/^[0-9]+$/D', $id );
}

/**
 * roci_analytics_script_duplicates()
 *
 * The tags the Custom Scripts load although their ID field is filled too.
 *
 * @return string[] Names, for a sentence.
 */
function roci_analytics_script_duplicates() {
    $ids     = roci_analytics_ids();
    $scripts = roci_setting( 'integrations', 'custom_head_script' ) . ' ' . roci_setting( 'integrations', 'custom_footer_script' );
    $out     = array();

    foreach ( array(
        array( 'gtag/js', $ids['ga'], __( 'Google Analytics', 'rocinante' ) ),
        array( 'gtm.js', $ids['gtm'], __( 'Google Tag Manager', 'rocinante' ) ),
        array( 'fbevents.js', trim( (string) roci_setting( 'integrations', 'fb_pixel_id' ) ), __( 'Facebook Pixel', 'rocinante' ) ),
    ) as $tag ) {
        if ( '' !== $tag[1] && false !== stripos( $scripts, $tag[0] ) ) {
            $out[] = $tag[2];
        }
    }

    return $out;
}

/**
 * roci_analytics_ids()
 *
 * The two stored IDs and what happens to them. Not cached: two option reads,
 * both from the autoloaded roci_integrations row.
 *
 * @return array {
 *     @type string $ga_raw   As stored ('' when empty).
 *     @type string $gtm_raw  As stored.
 *     @type string $ga       The GA ID when valid, else ''.
 *     @type string $gtm      The GTM ID when valid, else ''.
 *     @type bool   $load_ga  Whether the direct GA tag prints (valid, and no
 *                            valid GTM unless roci_analytics_load_ga_with_gtm).
 *     @type bool   $load_gtm Whether GTM prints (head + noscript).
 * }
 */
function roci_analytics_ids() {
    $ga_raw  = (string) roci_setting( 'integrations', 'ga_id' );
    $gtm_raw = (string) roci_setting( 'integrations', 'gtm_id' );
    $ga      = roci_analytics_valid_ga_id( $ga_raw ) ? $ga_raw : '';
    $gtm     = roci_analytics_valid_gtm_id( $gtm_raw ) ? $gtm_raw : '';

    $load_ga = '' !== $ga;
    if ( $load_ga && '' !== $gtm ) {
        /**
         * Filter: load the direct GA tag even though GTM is set.
         *
         * Default false: with a GTM ID set, GA belongs inside Tag Manager, and
         * loading both double-counts a site that does that. Return true only
         * for a site whose GTM container has no GA tag of its own.
         *
         * @param bool   $load   Default false.
         * @param string $ga_id  The (valid) GA ID.
         * @param string $gtm_id The (valid) GTM ID.
         */
        $load_ga = (bool) apply_filters( 'roci_analytics_load_ga_with_gtm', false, $ga, $gtm );
    }

    return array(
        'ga_raw'   => $ga_raw,
        'gtm_raw'  => $gtm_raw,
        'ga'       => $ga,
        'gtm'      => $gtm,
        'load_ga'  => $load_ga,
        'load_gtm' => '' !== $gtm,
    );
}


// ============================================================
// GTM <noscript> — first thing in <body>
// ============================================================

/**
 * roci_gtm_noscript()
 *
 * Google's GTM <noscript> iframe, on wp_body_open at PRIORITY 0 so it is the
 * first thing in <body>, ahead of the skip link (1) and the loader (5). It is
 * display:none and never focusable, so the skip link is still the first tab
 * stop. Prints only when GTM loads. The title attribute names the frame for
 * validators and assistive tech; the rest is Google's snippet.
 *
 * @return void
 */
function roci_gtm_noscript() {
    $ids = roci_analytics_ids();
    if ( ! $ids['load_gtm'] ) {
        return;
    }
    ?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo esc_attr( $ids['gtm'] ); ?>" height="0" width="0" style="display:none;visibility:hidden" title="Google Tag Manager"></iframe></noscript>
<?php
}
add_action( 'wp_body_open', 'roci_gtm_noscript', 0 );


// ============================================================
// INTEGRATIONS TAB NOTICES
// ============================================================

/**
 * roci_analytics_notices()
 *
 * The warnings the Integrations tab shows above its Analytics fields, for
 * manage_options users only: an invalid GA or GTM ID (it prints nothing), and
 * GA skipped because GTM is set. Returns plain strings; the tab escapes them.
 *
 * @return string[]
 */
function roci_analytics_notices() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return array();
    }
    $ids     = roci_analytics_ids();
    $notices = array();

    if ( '' !== $ids['ga_raw'] && '' === $ids['ga'] ) {
        /* translators: %s: the Google Analytics ID as entered. */
        $notices[] = sprintf( __( 'The Google Analytics ID "%s" isn\'t valid (it should look like G-XXXXXXXXXX), so no Google Analytics tag is printed.', 'rocinante' ), $ids['ga_raw'] );
    }
    if ( '' !== $ids['gtm_raw'] && '' === $ids['gtm'] ) {
        /* translators: %s: the Google Tag Manager ID as entered. */
        $notices[] = sprintf( __( 'The Google Tag Manager ID "%s" isn\'t valid (it should look like GTM-XXXXXXX), so Tag Manager isn\'t loaded.', 'rocinante' ), $ids['gtm_raw'] );
    }
    if ( '' !== $ids['ga'] && '' !== $ids['gtm'] && ! $ids['load_ga'] ) {
        $notices[] = __( 'Google Tag Manager is set, so the separate Google Analytics tag is skipped. Add GA inside Tag Manager instead.', 'rocinante' );
    }
    if ( 'check' === roci_integrations_id_state( 'fb-pixel' ) ) {
        $notices[] = __( 'The Facebook Pixel ID should be digits only. It is still printed as it is; check it in Meta Events Manager.', 'rocinante' );
    }
    foreach ( roci_analytics_script_duplicates() as $name ) {
        /* translators: %s: Google Analytics, Google Tag Manager or Facebook Pixel. */
        $notices[] = sprintf( __( 'The custom scripts below also load %s, and its ID is filled in here, so visits may be counted twice. Keep only one of the two.', 'rocinante' ), $name );
    }

    return $notices;
}
