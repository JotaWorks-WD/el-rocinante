<?php
/**
 * Forms — WP-CLI: add the older submissions to the search
 *
 *   wp roci forms index-submissions [--dry-run]
 *
 * Writes the search text (forms-search.php) of every submission without one, at once instead
 * of ROCI_SUBMISSIONS_BATCH a day. It creates nothing, so it needs no --user. Again, it finds
 * nothing to do.
 *
 * File:    inc/forms/forms-index-cli.php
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
function roci_submissions_cli_index( $args, $assoc ) {
    global $wpdb;

    if ( ! roci_forms_enabled() ) {
        WP_CLI::error( 'The forms are off on this site.' );
    }

    $all  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'roci_submission'" );
    $left = roci_submissions_unindexed();
    WP_CLI::log( sprintf( 'Submissions: %1$d. In the search: %2$d. To add: %3$d.', $all, $all - $left, $left ) );

    if ( ! empty( $assoc['dry-run'] ) ) {
        WP_CLI::success( 'Dry run, nothing was written.' );
        return;
    }

    $done   = 0;
    $failed = 0;
    $last   = 0;
    do {
        $batch   = roci_submissions_index_batch( $last );
        $done   += $batch['done'];
        $failed += $batch['failed'];
        $last    = $batch['last'];
    } while ( $last );

    if ( $failed ) {
        WP_CLI::error( sprintf( 'Added: %1$d. Could not be written: %2$d.', $done, $failed ) );
    }
    WP_CLI::success( sprintf( 'Added: %d.', $done ) );
}

WP_CLI::add_command( 'roci forms index-submissions', 'roci_submissions_cli_index', array(
    'shortdesc' => 'Add the older form submissions to the search on the Submissions screen, all at once.',
    'synopsis'  => array(
        array( 'type' => 'flag', 'name' => 'dry-run', 'optional' => true, 'description' => 'Print the counts and write nothing.' ),
    ),
    'longdesc'  => "## EXAMPLES\n\n    wp roci forms index-submissions --dry-run\n    wp roci forms index-submissions",
) );
