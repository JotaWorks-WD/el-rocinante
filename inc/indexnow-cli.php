<?php
/**
 * IndexNow — WP-CLI commands
 *
 * Loaded with inc/indexnow.php only under WP-CLI, and only when the child
 * declares roci-indexnow (el_rocinante_load_indexnow(), functions.php).
 *
 *   wp roci indexnow submit-all [--yes]
 *       roci_indexnow_submit_all( 'manual' ), the backfill's own function.
 *       Asks for confirmation unless --yes. Errors (exit 1) when refused.
 *   wp roci indexnow ping <url|post-id>
 *       A post ID: roci_indexnow_ping_post() (the gate first; refused with
 *       its reason). A URL: same host only; a URL that resolves to a post is
 *       pinged as that post; any other (home, a term archive) is debounced
 *       per URL and sent as kind "ping".
 *   wp roci indexnow status [--format=<table|json>]
 *       The flag, blog_public, Maintenance mode, the key, the key-file URL and
 *       the HTTP code it answers (one HEAD loopback), the last backfill /
 *       manual run, the last 10 log entries.
 *
 * File:    inc/indexnow-cli.php
 * Version: 1.0.0
 * Updated: 2026-12-12
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

/**
 * `wp roci indexnow submit-all [--yes]`
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_indexnow_cli_submit_all( $args, $assoc_args ) {
    $refusal = roci_indexnow_submit_refusal();
    if ( '' !== $refusal ) {
        roci_indexnow_log( '', 'manual refused: ' . $refusal );
        WP_CLI::error( 'Not submitted: ' . $refusal . '.' );
    }

    $count = count( roci_indexnow_all_urls() );
    WP_CLI::confirm( sprintf( 'Submit %d URLs to IndexNow?', $count ), $assoc_args );

    $code = roci_indexnow_submit_all( 'manual' );
    $run  = get_option( 'roci_indexnow_backfill', array() );
    $sent = is_array( $run ) && isset( $run['count'] ) ? (int) $run['count'] : $count;

    if ( roci_indexnow_code_ok( $code ) ) {
        WP_CLI::success( sprintf( 'manual %d URLs → %s', $sent, $code ) );
    } else {
        WP_CLI::error( sprintf( 'manual %d URLs → %s', $sent, $code ) );
    }
}

/**
 * `wp roci indexnow ping <url|post-id>`
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_indexnow_cli_ping( $args, $assoc_args ) {
    $target  = isset( $args[0] ) ? trim( (string) $args[0] ) : '';
    $post_id = ctype_digit( $target ) ? (int) $target : 0;

    if ( ! $post_id ) {
        if ( ! wp_http_validate_url( $target ) || ! roci_indexnow_same_host( $target ) ) {
            WP_CLI::error( 'Not sent: not a URL on ' . wp_parse_url( home_url(), PHP_URL_HOST ) . '.' );
        }
        $post_id = url_to_postid( $target );
    }

    if ( $post_id ) {
        $out = roci_indexnow_ping_post( $post_id );

        if ( 'sent' === $out['status'] && roci_indexnow_code_ok( $out['code'] ) ) {
            WP_CLI::success( sprintf( 'ping %d URLs → %s (debounced: %d)', $out['sent'], $out['code'], $out['debounced'] ) );
            return;
        }
        if ( 'debounced' === $out['status'] ) {
            WP_CLI::warning( 'Not sent: pinged in the last 5 minutes (debounced).' );
            return;
        }
        WP_CLI::error( 'Not sent: ' . ( 'sent' === $out['status'] ? 'IndexNow answered ' . $out['code'] : $out['reason'] ) . '.' );
    }

    if ( get_transient( 'roci_indexnow_' . md5( $target ) ) ) {
        roci_indexnow_log( $target, 'debounced' );
        WP_CLI::warning( 'Not sent: pinged in the last 5 minutes (debounced).' );
        return;
    }

    $code = roci_indexnow_submit_urls( array( $target ), 'ping' );

    if ( roci_indexnow_code_ok( $code ) ) {
        set_transient( 'roci_indexnow_' . md5( $target ), 1, 5 * MINUTE_IN_SECONDS );
        WP_CLI::success( 'ping 1 URLs → ' . $code );
        return;
    }
    WP_CLI::error( 'Not sent: ' . $code . '.' );
}

/**
 * roci_indexnow_status()
 *
 * Internal. The status `wp roci indexnow status` prints.
 *
 * @return array
 */
function roci_indexnow_status() {
    $key   = roci_indexnow_existing_key();
    $check = '' !== $key ? roci_indexnow_key_file_check( $key ) : null;
    $run = get_option( 'roci_indexnow_backfill', false );
    $log = get_option( 'roci_indexnow_log', array() );

    return array(
        'flag'           => current_theme_supports( 'roci-indexnow' ),
        'blog_public'    => (int) get_option( 'blog_public' ),
        'maintenance'    => function_exists( 'roci_maintenance_mode_on' ) && roci_maintenance_mode_on(),
        'key'            => $key,
        'key_file_url'   => $check ? $check['url'] : '',
        'key_file_code'  => $check ? $check['code'] : 0,
        'key_file_error' => $check ? $check['error'] : '',
        'last_backfill'  => is_array( $run ) ? $run : null,
        'log'            => array_reverse( array_slice( is_array( $log ) ? $log : array(), -10 ) ),
    );
}

/**
 * `wp roci indexnow status [--format=<table|json>]`
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_indexnow_cli_status( $args, $assoc_args ) {
    $s = roci_indexnow_status();

    if ( isset( $assoc_args['format'] ) && 'json' === $assoc_args['format'] ) {
        WP_CLI::line( wp_json_encode( $s, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        return;
    }

    $run = $s['last_backfill'];

    WP_CLI::log( 'flag:          ' . ( $s['flag'] ? 'on' : 'off' ) );
    WP_CLI::log( 'blog_public:   ' . $s['blog_public'] );
    WP_CLI::log( 'maintenance:   ' . ( $s['maintenance'] ? 'on' : 'off' ) );
    WP_CLI::log( 'key:           ' . ( '' !== $s['key'] ? $s['key'] : '(none)' ) );
    WP_CLI::log( 'key file:      ' . ( '' !== $s['key_file_url'] ? $s['key_file_url'] : '(no key)' ) );
    WP_CLI::log( 'key file code: ' . ( $s['key_file_code'] ? $s['key_file_code'] : ( '' !== $s['key_file_error'] ? 'no answer: ' . $s['key_file_error'] : '—' ) ) );
    WP_CLI::log( 'last backfill: ' . ( $run ? sprintf( '%s, %s: %d URLs → %s', $run['kind'], wp_date( 'Y-m-d H:i:s', (int) $run['time'] ), (int) $run['count'], $run['code'] ) : '(none)' ) );

    if ( $s['log'] ) {
        WP_CLI\Utils\format_items( 'table', $s['log'], array( 'time', 'url', 'result' ) );
    } else {
        WP_CLI::log( 'log:           (empty)' );
    }
}

WP_CLI::add_command( 'roci indexnow submit-all', 'roci_indexnow_cli_submit_all', array(
    'shortdesc' => 'Submit every sitemap URL to IndexNow (kind "manual").',
    'synopsis'  => array(
        array(
            'type'        => 'flag',
            'name'        => 'yes',
            'optional'    => true,
            'description' => 'Do not ask for confirmation.',
        ),
    ),
) );

WP_CLI::add_command( 'roci indexnow ping', 'roci_indexnow_cli_ping', array(
    'shortdesc' => 'Ping IndexNow for one post ID or same-host URL, with the automatic checks.',
    'synopsis'  => array(
        array(
            'type'        => 'positional',
            'name'        => 'target',
            'description' => 'A post ID or a URL on this site.',
        ),
    ),
) );

WP_CLI::add_command( 'roci indexnow status', 'roci_indexnow_cli_status', array(
    'shortdesc' => 'IndexNow flag, key, key file, last full submission and log.',
    'synopsis'  => array(
        array(
            'type'        => 'assoc',
            'name'        => 'format',
            'optional'    => true,
            'default'     => 'table',
            'options'     => array( 'table', 'json' ),
            'description' => 'Output format.',
        ),
    ),
) );
