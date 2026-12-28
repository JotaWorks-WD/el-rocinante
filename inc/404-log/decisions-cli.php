<?php
/**
 * 404 log — WP-CLI (roci-404-log, 8.45.0)
 *
 *   wp roci 404-log status          the four counts, and the link check's list
 *   wp roci 404-log check <page>    reads one page of this site exactly as the
 *                                   hourly check does, and says whether it
 *                                   could; changes nothing
 *   wp roci 404-log check           runs the hourly check now
 *
 * "check <page>" is how to tell whether a host's bot check stands between the
 * site and its own pages. It exits 1 when the page could not be read.
 *
 * File:    inc/404-log/decisions-cli.php
 * Version: 1.0.0
 * Updated: 2026-12-28
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

/**
 * `wp roci 404-log status`
 */
function roci_404_cli_status() {
    global $wpdb;

    roci_404_state_install();
    $n = roci_404_counts();
    WP_CLI::log( sprintf( 'To check: %d · Redirected: %d · Okay: %d · All: %d', $n['check'], $n['redirected'], $n['okay'], $n['all'] ) );

    if ( ! roci_404_state_ready() ) {
        WP_CLI::warning( 'The tables for okay marks and link checks could not be created.' );
        return;
    }

    $table = roci_404_links_table();
    $l     = $wpdb->get_row( "SELECT SUM(CASE WHEN due > 0 THEN 1 ELSE 0 END) AS waiting, SUM(CASE WHEN state = 'found' THEN 1 ELSE 0 END) AS found, SUM(CASE WHEN state = 'none' THEN 1 ELSE 0 END) AS absent, SUM(CASE WHEN state = 'failed' THEN 1 ELSE 0 END) AS failed FROM {$table}", ARRAY_A ); // phpcs:ignore WordPress.DB
    WP_CLI::log( sprintf( 'Links from this site: %d waiting · %d real · %d not there · %d could not be checked', $l['waiting'], $l['found'], $l['absent'], $l['failed'] ) );
}

/**
 * `wp roci 404-log check [<page>]`
 *
 * @param array $args
 */
function roci_404_cli_check( $args ) {
    if ( empty( $args[0] ) ) {
        roci_404_state_install();
        $n = roci_404_links_run( max( 1, (int) apply_filters( 'roci_404_log_pages_per_hour', 10 ) ) );
        WP_CLI::success( sprintf( '%d pages: %d links are real, %d are not there, %d could not be checked.', $n['pages'], $n['found'], $n['none'], $n['failed'] ) );
        return;
    }

    $given = (string) $args[0];
    $page  = roci_404_own_page( preg_match( '#^https?://#i', $given ) ? $given : roci_redirect_origin() . '/' . ltrim( $given, '/' ) );
    if ( null === $page ) {
        WP_CLI::error( sprintf( '%s is not a published page of this site.', $given ) );
    }

    $keys = roci_404_page_read( $page['id'] );
    if ( is_wp_error( $keys ) ) {
        WP_CLI::error( sprintf( 'Couldn’t check %s: %s.', $page['path'], $keys->get_error_message() ) );
    }
    WP_CLI::success( sprintf( '%s was read in full: it links to %d addresses of this site.', $page['path'], count( $keys ) ) );
}

WP_CLI::add_command( 'roci 404-log status', 'roci_404_cli_status', array(
    'shortdesc' => 'Count the missing addresses to check, redirected and okay.',
) );

WP_CLI::add_command( 'roci 404-log check', 'roci_404_cli_check', array(
    'shortdesc' => 'Test whether the site can read one of its own pages, or run the hourly link check now.',
    'synopsis'  => array(
        array( 'type' => 'positional', 'name' => 'page', 'optional' => true, 'description' => 'A page of this site, such as /about/. It is only read. Without it, the hourly check runs.' ),
    ),
) );
