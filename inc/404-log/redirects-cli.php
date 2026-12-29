<?php
/**
 * Redirects — WP-CLI commands
 *
 * Required by inc/404-log/404-log.php only under WP-CLI, so only when the
 * child declares roci-404-log. Every command goes through the same functions
 * as Insights → Redirects: roci_redirect_add() with all its guards,
 * roci_redirect_delete() with its page-cache purge.
 *
 *   wp roci redirect add <source> <target> [--type=<301|302>]
 *       Prints the new rule's id; a guard's message and exit 1 on refusal.
 *       When WordPress resolves the old address to a post whose permalink is
 *       elsewhere, a "Note: WordPress resolves this to {permalink}." line
 *       follows (v1.1.0).
 *   wp roci redirect list [--format=<table|json|csv>]
 *       id, source, target, type, hits, last_hit, created.
 *   wp roci redirect delete <id|source>
 *       By id, or by the old address as typed (normalized like a save).
 *
 * WHO. A rule records its creator (get_current_user_id()). Without the global
 * --user flag the commands run as the first administrator (lowest ID), so
 * "created by" matches a save from the admin.
 *
 * 1.2.0 (8.46.0): list reads the hits from their own table. add runs the save
 * guards but, as before, does not ask whether the new address works.
 *
 * File:    inc/404-log/redirects-cli.php
 * Version: 1.2.0
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

/**
 * roci_redirect_cli_user()
 *
 * Internal. Without --user, act as the first administrator.
 */
function roci_redirect_cli_user() {
    if ( get_current_user_id() ) {
        return;
    }

    $ids = get_users( array(
        'role'    => 'administrator',
        'orderby' => 'ID',
        'order'   => 'ASC',
        'number'  => 1,
        'fields'  => 'ID',
    ) );

    if ( $ids ) {
        wp_set_current_user( (int) $ids[0] );
    }
}

/**
 * `wp roci redirect add <source> <target> [--type=<301|302>]`
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_redirect_cli_add( $args, $assoc_args ) {
    roci_redirect_cli_user();

    $type = isset( $assoc_args['type'] ) ? (string) $assoc_args['type'] : '301';
    if ( ! in_array( $type, array( '301', '302' ), true ) ) {
        WP_CLI::error( 'The type must be 301 or 302.' );
    }

    $id = roci_redirect_add( isset( $args[0] ) ? $args[0] : '', isset( $args[1] ) ? $args[1] : '', (int) $type );

    if ( is_wp_error( $id ) ) {
        WP_CLI::error( $id->get_error_message() );
    }

    $rules = roci_redirects();
    WP_CLI::success( sprintf( 'Redirect %s added: %s → %s (%d).', $id, $rules[ $id ]['source'], $rules[ $id ]['target'], $rules[ $id ]['type'] ) );

    $note = roci_redirect_source_note( $rules[ $id ]['source'] );
    if ( '' !== $note ) {
        WP_CLI::log( 'Note: ' . $note );
    }
}

/**
 * `wp roci redirect list [--format=<table|json|csv>]`
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_redirect_cli_list( $args, $assoc_args ) {
    $format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
    $rows   = array();
    $rules  = roci_redirects();
    $hits   = roci_redirect_hits( $rules );

    foreach ( $rules as $id => $rule ) {
        $rows[] = array(
            'id'       => (string) $id,
            'source'   => (string) $rule['source'],
            'target'   => (string) $rule['target'],
            'type'     => (int) $rule['type'],
            'hits'     => $hits[ $id ]['hits'],
            'last_hit' => $hits[ $id ]['last_hit'] ? wp_date( 'Y-m-d H:i:s', $hits[ $id ]['last_hit'] ) : '',
            'created'  => ! empty( $rule['created'] ) ? wp_date( 'Y-m-d H:i:s', (int) $rule['created'] ) : '',
        );
    }

    WP_CLI\Utils\format_items( $format, $rows, array( 'id', 'source', 'target', 'type', 'hits', 'last_hit', 'created' ) );
}

/**
 * `wp roci redirect delete <id|source>`
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_redirect_cli_delete( $args, $assoc_args ) {
    roci_redirect_cli_user();

    $given = isset( $args[0] ) ? trim( (string) $args[0] ) : '';
    $rules = roci_redirects();
    $id    = isset( $rules[ $given ] ) ? $given : '';

    if ( '' === $id ) {
        $src = roci_redirect_normalize_source( $given );
        if ( ! is_wp_error( $src ) ) {
            $key = roci_redirect_key( $src['path'], $src['query'] );
            foreach ( $rules as $rule_id => $rule ) {
                $rule_src = roci_redirect_normalize_source( $rule['source'] );
                if ( ! is_wp_error( $rule_src ) && roci_redirect_key( $rule_src['path'], $rule_src['query'] ) === $key ) {
                    $id = (string) $rule_id;
                    break;
                }
            }
        }
    }

    if ( '' === $id || ! roci_redirect_delete( array( $id ) ) ) {
        WP_CLI::error( sprintf( 'No redirect with the id or old address "%s".', $given ) );
    }

    WP_CLI::success( sprintf( 'Redirect %s deleted: %s → %s.', $id, $rules[ $id ]['source'], $rules[ $id ]['target'] ) );
}

WP_CLI::add_command( 'roci redirect add', 'roci_redirect_cli_add', array(
    'shortdesc' => 'Add a redirect, with the same guards as Insights → Redirects.',
    'synopsis'  => array(
        array( 'type' => 'positional', 'name' => 'source', 'description' => 'The old address: a path, or a full URL on this site.' ),
        array( 'type' => 'positional', 'name' => 'target', 'description' => 'The new address: a path on this site, or an https URL on an allowed host.' ),
        array( 'type' => 'assoc', 'name' => 'type', 'optional' => true, 'default' => '301', 'options' => array( '301', '302' ), 'description' => 'Redirect type.' ),
    ),
) );

WP_CLI::add_command( 'roci redirect list', 'roci_redirect_cli_list', array(
    'shortdesc' => 'List the redirects.',
    'synopsis'  => array(
        array( 'type' => 'assoc', 'name' => 'format', 'optional' => true, 'default' => 'table', 'options' => array( 'table', 'json', 'csv' ), 'description' => 'Output format.' ),
    ),
) );

WP_CLI::add_command( 'roci redirect delete', 'roci_redirect_cli_delete', array(
    'shortdesc' => 'Delete a redirect by id or by its old address (purges the page cache).',
    'synopsis'  => array(
        array( 'type' => 'positional', 'name' => 'target', 'description' => 'The rule id, or the old address.' ),
    ),
) );
