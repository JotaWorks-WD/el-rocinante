<?php
/**
 * File Edit Lock — wp-admin's theme and plugin file editors off, always
 *
 * Every site on the parent has the Theme File Editor (Appearance) and the
 * Plugin File Editor (Plugins) switched off. A map_meta_cap filter turns the
 * three capabilities behind them, edit_themes, edit_plugins and edit_files,
 * into array( 'do_not_allow' ), which no user, administrators included, can
 * ever hold. The editor screens disappear from the menus and answer "Sorry,
 * you are not allowed" if opened by URL.
 *
 * WHY: those editors write PHP straight into the live theme and plugins. A
 * stolen administrator login would otherwise be enough to plant code on the
 * server. With them off, changing code needs SFTP or a repo, not a password.
 *
 * WP-CONFIG: works with or without DISALLOW_FILE_EDIT. That constant set to
 * true also disables the editors (core does it first); set to false it does
 * NOT re-open them here, because this filter runs after core's mapping and
 * ignores the constant. There is no Theme Settings field and no option.
 *
 * THE ONLY OVERRIDE is code committed to a repo:
 *
 *   add_filter( 'roci_allow_file_edit', '__return_true' );
 *
 * Then the three capabilities fall back to core's own answer (which still
 * honours DISALLOW_FILE_EDIT true, DISALLOW_FILE_MODS and multisite).
 *
 * UNTOUCHED: every other capability. install_*, update_* and delete_* for
 * themes and plugins keep core's mapping, so core updates, Git Updater and
 * the Maintenance tab's roci-standby installers (manage_options plus
 * wp_is_file_mod_allowed()) work as before.
 *
 * STILL ADD DISALLOW_FILE_EDIT true TO wp-config ON EVERY SITE, as a backup:
 * while the standby theme is active (the WP_DEFAULT_THEME fallback) the
 * parent, and this file with it, does not load.
 *
 * File:    inc/file-edit-lock.php
 * Version: 1.0.0
 * Updated: 2026-12-10
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_file_edit_lock()
 *
 * On map_meta_cap, last: edit_themes, edit_plugins and edit_files map to
 * do_not_allow unless roci_allow_file_edit returns true. Every other
 * capability passes through unchanged.
 *
 * @param  string[] $caps Primitive capabilities core mapped $cap to.
 * @param  string   $cap  The capability being checked.
 * @return string[]
 */
function roci_file_edit_lock( $caps, $cap ) {
    if ( ! in_array( $cap, array( 'edit_themes', 'edit_plugins', 'edit_files' ), true ) ) {
        return $caps;
    }

    if ( true === apply_filters( 'roci_allow_file_edit', false ) ) {
        return $caps;
    }

    return array( 'do_not_allow' );
}
add_filter( 'map_meta_cap', 'roci_file_edit_lock', PHP_INT_MAX, 2 );
