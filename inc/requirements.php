<?php
/**
 * Requirements — is the Meta Box set this theme needs active?
 *
 * The parent's per-post fields (SEO, Schema, FAQ, Updated date) and every
 * child's page settings are Meta Box fields. Until 8.23.1 the theme checked
 * only function_exists( 'rwmb_meta' ), so a missing extension failed
 * silently: the FAQ Items group had no editor without MB Group, a child's
 * Pages settings screens vanished without MB Settings Page, and a
 * conditional field always showed without MB Conditional Logic.
 *
 * roci_requirements_missing() lists what is missing (core Meta Box and the
 * three extensions), with a plain label each. It is read only after
 * plugins_loaded, when Meta Box and Meta Box AIO have loaded what they will,
 * and cached for the request.
 *
 * Shown in three places, all admin-only, so the front end is unchanged:
 *   - an error notice on every admin screen for manage_options users while
 *     anything is missing (not dismissible: it is a real fault);
 *   - a Site Health direct test, "El Rocinante requirements": critical
 *     without core Meta Box, recommended when only an extension is missing;
 *   - rows in the "El Rocinante" section of Site Health → Info (the section
 *     inc/catch-up.php adds; created here if it is absent).
 *
 * PRESENCE CHECKS. Core: the rwmb_meta() function, the same test every
 * existing guard uses. Extensions: a class each extension defines, tried in
 * order (roci_requirements_checks()). MB Group is tested by its field class,
 * RWMB_Group_Field: Meta Box resolves a field 'type' to the class
 * RWMB_{Type}_Field, so that class is what makes 'type' => 'group' work. If a
 * future release renames a class, extend the list, or correct the result with
 * the roci_requirements_missing filter.
 *
 * CONFIRMED on a live site (Meta Box 5.15.7, 2026-12-12): MBSP\SettingsPage,
 * RWMB_Group_Field (and RWMB_Group) and MB_Conditional_Logic all exist.
 * MB_Settings_Page does NOT: 1.0.0 tested only that name, so every site
 * reported MB Settings Page as missing. Since 1.0.1 the namespaced class is
 * tested first and the old name is kept as a fallback for older releases.
 *
 * Every existing guard stays: this file only reports.
 *
 * File:    inc/requirements.php
 * Version: 1.0.1
 * Updated: 2026-12-12
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// THE CHECK
// ============================================================

/**
 * What the theme needs, and how to tell each piece is loaded.
 *
 * 'core' => true marks the piece without which nothing Meta Box-based works
 * (Site Health: critical); the rest are extensions (recommended).
 *
 * @return array<string, array{label: string, core: bool, functions: string[], classes: string[]}>
 */
function roci_requirements_checks() {
    return array(
        'meta_box'          => array(
            'label'     => __( 'Meta Box', 'rocinante' ),
            'core'      => true,
            'functions' => array( 'rwmb_meta' ),
            'classes'   => array(),
        ),
        'settings_page'     => array(
            'label'     => __( 'MB Settings Page', 'rocinante' ),
            'core'      => false,
            'functions' => array(),
            'classes'   => array( 'MBSP\\SettingsPage', 'MB_Settings_Page' ),
        ),
        'group'             => array(
            'label'     => __( 'MB Group', 'rocinante' ),
            'core'      => false,
            'functions' => array(),
            'classes'   => array( 'RWMB_Group_Field', 'RWMB_Group' ),
        ),
        'conditional_logic' => array(
            'label'     => __( 'MB Conditional Logic', 'rocinante' ),
            'core'      => false,
            'functions' => array(),
            'classes'   => array( 'MB_Conditional_Logic' ),
        ),
    );
}

/**
 * Whether one requirement is loaded: any of its functions or classes exists.
 *
 * @param  array $check One entry of roci_requirements_checks().
 * @return bool
 */
function roci_requirement_present( $check ) {
    foreach ( $check['functions'] as $function ) {
        if ( function_exists( $function ) ) {
            return true;
        }
    }
    foreach ( $check['classes'] as $class ) {
        if ( class_exists( $class ) ) {
            return true;
        }
    }
    return false;
}

/**
 * The missing pieces, key => plain label. Empty when everything is loaded.
 *
 * Before plugins_loaded the answer would be wrong (Meta Box may not have
 * loaded yet), so it returns an empty list and caches nothing.
 *
 * Filter roci_requirements_missing( $missing, $checks ) corrects the result,
 * e.g. for an extension bundled under another class name.
 *
 * @return array<string, string>
 */
function roci_requirements_missing() {
    static $missing = null;

    if ( null !== $missing ) {
        return $missing;
    }
    if ( ! did_action( 'plugins_loaded' ) ) {
        return array();
    }

    $checks  = roci_requirements_checks();
    $found   = array();
    foreach ( $checks as $key => $check ) {
        if ( ! roci_requirement_present( $check ) ) {
            $found[ $key ] = $check['label'];
        }
    }

    $found   = apply_filters( 'roci_requirements_missing', $found, $checks );
    $missing = is_array( $found ) ? $found : array();

    return $missing;
}

/**
 * Whether core Meta Box itself is among the missing pieces.
 *
 * @param  array $missing roci_requirements_missing().
 * @return bool
 */
function roci_requirements_core_missing( $missing ) {
    $checks = roci_requirements_checks();
    foreach ( array_keys( $missing ) as $key ) {
        if ( ! empty( $checks[ $key ]['core'] ) ) {
            return true;
        }
    }
    return false;
}

/**
 * The fault in one sentence, shared by the notice and Site Health.
 *
 * @param  array $missing roci_requirements_missing().
 * @return string Plain text.
 */
function roci_requirements_message( $missing ) {
    return sprintf(
        /* translators: %s: comma-separated list of missing plugins, e.g. "MB Group, MB Settings Page". */
        __( 'El Rocinante needs Meta Box (or Meta Box AIO) with: %s. Page settings (Theme Settings → Pages), page SEO fields and FAQ fields won\'t work until they\'re active.', 'rocinante' ),
        implode( ', ', $missing )
    );
}


// ============================================================
// ADMIN NOTICE
// ============================================================

/**
 * An error notice on every admin screen, for manage_options users, while
 * anything is missing. Not dismissible.
 */
function roci_requirements_admin_notice() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $missing = roci_requirements_missing();
    if ( ! $missing ) {
        return;
    }

    printf(
        '<div class="notice notice-error roci-requirements-notice"><p>%s <a href="%s">%s</a></p></div>',
        esc_html( roci_requirements_message( $missing ) ),
        esc_url( admin_url( 'plugins.php' ) ),
        esc_html__( 'Go to Plugins', 'rocinante' )
    );
}
add_action( 'admin_notices', 'roci_requirements_admin_notice' );


// ============================================================
// SITE HEALTH
// ============================================================

/**
 * Adds the direct test (site_status_tests).
 *
 * @param  array $tests
 * @return array
 */
function roci_requirements_site_status_tests( $tests ) {
    $tests['direct']['roci_requirements'] = array(
        'label' => __( 'El Rocinante requirements', 'rocinante' ),
        'test'  => 'roci_requirements_site_health_test',
    );
    return $tests;
}
add_filter( 'site_status_tests', 'roci_requirements_site_status_tests' );

/**
 * The Site Health result: good when nothing is missing, critical without
 * core Meta Box, recommended when only an extension is missing.
 *
 * @return array
 */
function roci_requirements_site_health_test() {
    $missing = roci_requirements_missing();

    if ( ! $missing ) {
        $status      = 'good';
        $label       = __( 'El Rocinante has the Meta Box plugins it needs', 'rocinante' );
        $description = __( 'Meta Box and the MB Settings Page, MB Group and MB Conditional Logic extensions are active.', 'rocinante' );
    } else {
        $status      = roci_requirements_core_missing( $missing ) ? 'critical' : 'recommended';
        $label       = 'critical' === $status
            ? __( 'El Rocinante needs Meta Box, which is not active', 'rocinante' )
            : __( 'El Rocinante needs a Meta Box extension that is not active', 'rocinante' );
        $description = roci_requirements_message( $missing );
    }

    return array(
        'label'       => $label,
        'status'      => $status,
        'badge'       => array(
            'label' => __( 'El Rocinante', 'rocinante' ),
            'color' => 'blue',
        ),
        'description' => '<p>' . esc_html( $description ) . '</p>',
        'actions'     => $missing
            ? sprintf( '<p><a href="%s">%s</a></p>', esc_url( admin_url( 'plugins.php' ) ), esc_html__( 'Go to Plugins', 'rocinante' ) )
            : '',
        'test'        => 'roci_requirements',
    );
}

/**
 * Rows in the "El Rocinante" section of Site Health → Info (debug_information,
 * priority 20: after inc/catch-up.php builds the section).
 *
 * @param  array $info
 * @return array
 */
function roci_requirements_debug_information( $info ) {
    if ( ! isset( $info['el-rocinante'] ) ) {
        $info['el-rocinante'] = array(
            'label'  => __( 'El Rocinante', 'rocinante' ),
            'fields' => array(),
        );
    }

    $missing = roci_requirements_missing();

    foreach ( roci_requirements_checks() as $key => $check ) {
        $active = ! isset( $missing[ $key ] );
        $value  = $active ? __( 'Active', 'rocinante' ) : __( 'Missing', 'rocinante' );
        $debug  = $active ? 'active' : 'missing';

        if ( 'meta_box' === $key && $active && defined( 'RWMB_VER' ) ) {
            /* translators: %s: Meta Box version number. */
            $value = sprintf( __( 'Active (%s)', 'rocinante' ), RWMB_VER );
            $debug = 'active ' . RWMB_VER;
        }

        $info['el-rocinante']['fields'][ 'requirement_' . $key ] = array(
            /* translators: %s: plugin name, e.g. "MB Group". */
            'label' => sprintf( __( 'Requires: %s', 'rocinante' ), $check['label'] ),
            'value' => $value,
            'debug' => $debug,
        );
    }

    return $info;
}
add_filter( 'debug_information', 'roci_requirements_debug_information', 20 );
