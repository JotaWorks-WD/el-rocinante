<?php
/**
 * Theme Settings — AJAX Handlers
 *
 * 1.2.0 (El Rocinante 8.12.4): the logo save answers wp_send_json_success()
 * (was an empty wp_die()), so the Theme Settings script can tell a saved logo
 * from a failed one before it submits the form. A bad nonce (-1, 403), a
 * missing capability (empty body) or a missing logo_id (success: false) all
 * read as a failure there.
 *
 * File:    inc/theme-settings/settings-ajax.php
 * Version: 1.2.0
 * Updated: 2026-12-10
 *
 * @package ElRocinante
 */

if ( ! defined( 'ABSPATH' ) ) exit;


// ============================================================
// AJAX — SAVE CUSTOM LOGO THEME MOD
// ============================================================

function roci_ajax_save_custom_logo() {
    check_ajax_referer( 'roci_save_logo', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) wp_die();

    if ( ! isset( $_POST['logo_id'] ) ) {
        wp_send_json_error( 'logo_id not provided' );
    }
    $logo_id = absint( $_POST['logo_id'] );
    if ( $logo_id ) {
        set_theme_mod( 'custom_logo', $logo_id );
    } else {
        remove_theme_mod( 'custom_logo' );
    }
    wp_send_json_success( array( 'logo_id' => $logo_id ) );
}
add_action( 'wp_ajax_roci_save_custom_logo', 'roci_ajax_save_custom_logo' );
