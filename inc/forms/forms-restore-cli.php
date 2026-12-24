<?php
/**
 * Forms — WP-CLI: repair submissions restored from the trash before 8.42.1
 *
 *   wp roci forms repair-restored [--dry-run]
 *
 * All at once instead of on the daily cleanup (forms-restore.php). It creates nothing, so it
 * needs no --user. Again, it finds nothing to do.
 *
 * File:    inc/forms/forms-restore-cli.php
 * Version: 1.0.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

/**
 * @param string[] $args
 * @param array    $assoc dry-run
 */
function roci_submissions_cli_repair( $args, $assoc ) {
    if ( ! roci_forms_enabled() ) {
        WP_CLI::error( 'The forms are off on this site.' );
    }

    WP_CLI::log( sprintf( 'Restored submissions to repair: %d.', roci_submissions_to_repair() ) );

    if ( ! empty( $assoc['dry-run'] ) ) {
        WP_CLI::success( 'Dry run, nothing was written.' );
        return;
    }

    $done   = 0;
    $failed = 0;
    $last   = 0;
    do {
        $batch   = roci_submissions_repair_batch( $last );
        $done   += $batch['done'];
        $failed += $batch['failed'];
        $last    = $batch['last'];
    } while ( $last );

    if ( $failed ) {
        WP_CLI::error( sprintf( 'Repaired: %1$d. Could not be written: %2$d.', $done, $failed ) );
    }
    WP_CLI::success( sprintf( 'Repaired: %d.', $done ) );
}

WP_CLI::add_command( 'roci forms repair-restored', 'roci_submissions_cli_repair', array(
    'shortdesc' => 'Repair form submissions that were restored from the trash and are missing from the counts.',
    'synopsis'  => array(
        array( 'type' => 'flag', 'name' => 'dry-run', 'optional' => true, 'description' => 'Print the count and write nothing.' ),
    ),
    'longdesc'  => "## EXAMPLES\n\n    wp roci forms repair-restored --dry-run\n    wp roci forms repair-restored",
) );
