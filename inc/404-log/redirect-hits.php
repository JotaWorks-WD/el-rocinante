<?php
/**
 * Redirect Hits — how often each redirect was used (roci-404-log, 8.46.0)
 *
 * PART OF THE 404 LOG MODULE: required by inc/404-log/404-log.php.
 *
 * Until 8.46.0 every hit saved the whole list of redirects again (option
 * roci_redirects), so one added or deleted at that moment could be lost. The
 * counts now live in {prefix}roci_redirect_hits, one row per redirect source,
 * and a hit is one statement (hits = hits + 1). Nothing here writes the list.
 *
 * CARRIED OVER ONCE, when the table is made: the counts the list holds. They
 * stay in the list, unread, so the change itself never writes the list either.
 * Until the table exists (the first visit to wp-admin, or the hourly event)
 * redirects work but hits are not counted, and the old counts are shown.
 *
 * File:    inc/404-log/redirect-hits.php
 * Version: 1.0.0
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** The schema version of the hits table. */
const ROCI_REDIRECT_HITS_DB_VERSION = '1.0.0';

/**
 * roci_redirect_hits_table()
 *
 * @return string
 */
function roci_redirect_hits_table() {
    global $wpdb;

    return $wpdb->prefix . 'roci_redirect_hits';
}

/**
 * roci_redirect_hits_ready()
 *
 * Whether the table exists and has the old counts.
 *
 * @return bool
 */
function roci_redirect_hits_ready() {
    return ROCI_REDIRECT_HITS_DB_VERSION === get_option( 'roci_redirect_hits_db_version' );
}

/**
 * roci_redirect_hits_key()
 *
 * Internal. A source's key: the md5 of its comparison key; '' when the source
 * is not valid.
 *
 * @param  string $source Stored form.
 * @return string
 */
function roci_redirect_hits_key( $source ) {
    $src = roci_redirect_normalize_source( $source );

    return is_wp_error( $src ) ? '' : md5( roci_redirect_key( $src['path'], $src['query'] ) );
}

/**
 * roci_redirect_hits_install()
 *
 * On admin_init, and before the hourly link check: makes the table and brings
 * the counts over. Two requests at once are harmless: the second insert of a
 * source is refused by the unique key, and nothing is counted before the
 * version is stored.
 */
function roci_redirect_hits_install() {
    global $wpdb;

    if ( roci_redirect_hits_ready() ) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $table   = roci_redirect_hits_table();
    $collate = $wpdb->get_charset_collate();

    dbDelta( "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  source_key char(32) NOT NULL,
  hits bigint(20) unsigned NOT NULL DEFAULT 0,
  last_hit bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY source_key (source_key)
) {$collate};" );

    // Not marked as ready unless it is there (a user without CREATE).
    if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        return;
    }

    foreach ( roci_redirects() as $rule ) {
        $key = roci_redirect_hits_key( isset( $rule['source'] ) ? $rule['source'] : '' );
        if ( '' === $key || empty( $rule['hits'] ) ) {
            continue;
        }

        $quiet = $wpdb->suppress_errors( true );
        $ok    = $wpdb->insert( $table, array( 'source_key' => $key, 'hits' => (int) $rule['hits'], 'last_hit' => isset( $rule['last_hit'] ) ? (int) $rule['last_hit'] : 0 ) ); // phpcs:ignore WordPress.DB
        $wpdb->suppress_errors( $quiet );

        if ( ! $ok && ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE source_key = %s", $key ) ) ) { // phpcs:ignore WordPress.DB
            return; // Not carried over: try again next time.
        }
    }

    update_option( 'roci_redirect_hits_db_version', ROCI_REDIRECT_HITS_DB_VERSION, false );
}
add_action( 'admin_init', 'roci_redirect_hits_install', 12 );
add_action( 'roci_404_log_check_links', 'roci_redirect_hits_install', 5 );

/**
 * roci_redirect_hit()
 *
 * Counts one hit, in one statement.
 *
 * @param string $source The rule's source.
 */
function roci_redirect_hit( $source ) {
    global $wpdb;

    $key = roci_redirect_hits_ready() ? roci_redirect_hits_key( $source ) : '';
    if ( '' === $key ) {
        return;
    }

    $table = roci_redirect_hits_table();
    $now   = time();
    $wpdb->query( $wpdb->prepare( "INSERT INTO {$table} (source_key, hits, last_hit) VALUES (%s, 1, %d) ON DUPLICATE KEY UPDATE hits = hits + 1, last_hit = %d", $key, $now, $now ) ); // phpcs:ignore WordPress.DB
}

/**
 * roci_redirect_hits()
 *
 * The counts of some rules.
 *
 * @param  array $rules roci_redirects().
 * @return array<string, array> rule id => array( 'hits' => int, 'last_hit' => int ).
 */
function roci_redirect_hits( $rules ) {
    global $wpdb;

    $ready = roci_redirect_hits_ready();
    $rows  = array();
    $out   = array();

    if ( $ready && $rules ) {
        $table = roci_redirect_hits_table();
        foreach ( (array) $wpdb->get_results( "SELECT source_key, hits, last_hit FROM {$table}", ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB
            $rows[ $row['source_key'] ] = $row;
        }
    }

    foreach ( $rules as $id => $rule ) {
        $key = $ready ? roci_redirect_hits_key( $rule['source'] ) : '';
        $row = $ready ? ( isset( $rows[ $key ] ) ? $rows[ $key ] : array() ) : $rule;

        $out[ $id ] = array(
            'hits'     => isset( $row['hits'] ) ? (int) $row['hits'] : 0,
            'last_hit' => isset( $row['last_hit'] ) ? (int) $row['last_hit'] : 0,
        );
    }

    return $out;
}

/**
 * roci_redirect_hits_forget()
 *
 * Drops the counts of some sources: a redirect was deleted, or a new one
 * starts from 0. Never touches the list.
 *
 * @param string[] $sources
 */
function roci_redirect_hits_forget( $sources ) {
    global $wpdb;

    if ( ! roci_redirect_hits_ready() ) {
        return;
    }

    foreach ( (array) $sources as $source ) {
        $wpdb->delete( roci_redirect_hits_table(), array( 'source_key' => roci_redirect_hits_key( $source ) ) ); // phpcs:ignore WordPress.DB
    }
}
