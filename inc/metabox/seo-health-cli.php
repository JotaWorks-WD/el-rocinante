<?php
/**
 * SEO Health — WP-CLI: the edit screen's checklist, for saved posts (v8.40.0)
 *
 * Required by metabox-loader.php only under WP-CLI.
 *
 *   wp roci seo-health <id>... | --type=<post_type> | --all [--status=<status>|any]
 *                      [--format=table|json]
 *
 * --type and --all take published posts; --status asks for others. IDs are taken as
 * given, whatever their status.
 *
 * The rules are the tab's own (seo-health-rules.php), so a verdict that differs from the
 * tab's means the tab holds something not saved yet. IT WRITES NOTHING.
 *
 * File:    inc/metabox/seo-health-cli.php
 * Version: 1.1.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

/**
 * Shows the SEO Health checklist of saved posts, with what each check read.
 *
 * ## OPTIONS
 *
 * [<id>...]
 * : One or more post IDs.
 *
 * [--type=<post_type>]
 * : Every published post of one type that has the SEO box.
 *
 * [--all]
 * : Every published post of every type that has the SEO box.
 *
 * [--status=<status>]
 * : With --type or --all: publish, future, draft, pending, private, or any for all five.
 * ---
 * default: publish
 * ---
 *
 * [--format=<format>]
 * : table or json.
 * ---
 * default: table
 * options:
 *   - table
 *   - json
 * ---
 *
 * ## EXAMPLES
 *
 *     wp roci seo-health 12 34
 *     wp roci seo-health --type=page --format=json
 *     wp roci seo-health --all --status=any
 *
 * @param  string[] $args
 * @param  array    $assoc_args
 * @return void
 */
function roci_seo_health_cli( $args, $assoc_args ) {
    $types  = roci_get_seo_post_types();
    $type   = isset( $assoc_args['type'] ) ? (string) $assoc_args['type'] : '';
    $all    = ! empty( $assoc_args['all'] );
    $format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';

    if ( 1 !== (int) (bool) $args + (int) ( '' !== $type ) + (int) $all ) {
        WP_CLI::error( 'Give post IDs, or --type=<post_type>, or --all.' );
    }
    if ( ! in_array( $format, array( 'table', 'json' ), true ) ) {
        WP_CLI::error( 'The format must be table or json.' );
    }
    if ( '' !== $type && ! in_array( $type, $types, true ) ) {
        WP_CLI::error( sprintf( '"%s" has no SEO box. These do: %s.', $type, implode( ', ', $types ) ) );
    }
    $statuses = array( 'publish', 'future', 'draft', 'pending', 'private' );
    $status   = isset( $assoc_args['status'] ) ? (string) $assoc_args['status'] : 'publish';
    if ( 'any' !== $status && ! in_array( $status, $statuses, true ) ) {
        WP_CLI::error( sprintf( 'The status must be any, or one of: %s.', implode( ', ', $statuses ) ) );
    }
    if ( ! function_exists( 'rwmb_meta' ) ) {
        WP_CLI::error( 'Meta Box is not active, so the SEO fields cannot be read.' );
    }

    $ids = $args ? array_map( 'absint', $args ) : get_posts( array(
        'post_type'        => '' !== $type ? $type : $types,
        'post_status'      => 'any' === $status ? $statuses : $status,
        'posts_per_page'   => -1,
        'orderby'          => 'ID',
        'order'            => 'ASC',
        'fields'           => 'ids',
        'suppress_filters' => false,
    ) );

    $out     = array();
    $missing = array();
    $none    = array( 'posts' => 0, 'fail' => 0, 'warn' => 0, 'note' => 0, 'pass' => 0, 'skip' => 0 );
    $total   = $none;
    $public  = $none;

    foreach ( $ids as $id ) {
        $post = $id ? get_post( $id ) : null;
        if ( ! $post || ! in_array( $post->post_type, $types, true ) ) {
            $missing[] = $id;
            continue;
        }

        $in     = roci_seo_health_input( $id );
        $checks = roci_seo_health_checks( $in );
        $tally  = array_merge( $none, array( 'posts' => 1 ), array_count_values( array_column( $checks, 'verdict' ) ) );
        foreach ( $tally as $what => $count ) {
            $total[ $what ]  += $count;
            $public[ $what ] += 'publish' === $post->post_status ? $count : 0;
        }

        // What the theme could print is a rule's list, not something this post holds.
        $in['theme_nodes'] = array_keys( $in['theme_nodes'] );

        $out[] = array(
            'id'     => (int) $post->ID,
            'type'   => $post->post_type,
            'status' => $post->post_status,
            'title'  => $post->post_title,
            'inputs' => $in,
            'checks' => $checks,
        );
    }

    if ( 'json' === $format ) {
        WP_CLI::line( wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
    } else {
        foreach ( $out as $post ) {
            WP_CLI::log( sprintf( "\n%d · %s · %s · %s", $post['id'], $post['type'], $post['status'], $post['title'] ) );
            foreach ( array_diff_key( $post['inputs'], array( 'theme_nodes' => 1 ) ) as $key => $value ) {
                WP_CLI::log( sprintf( '  %s: %s', $key, is_string( $value ) ? $value : wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) );
            }
            WP_CLI\Utils\format_items( 'table', array_map( function ( $check ) {
                $check['verdict'] = strtoupper( $check['verdict'] );
                return $check;
            }, $post['checks'] ), array( 'verdict', 'label', 'note' ) );
        }
        WP_CLI::log( vsprintf( "\n%d checked: %d fail, %d warn, %d note, %d pass, %d skipped.", $total ) );
        WP_CLI::log( vsprintf( 'Published only, %d checked: %d fail, %d warn, %d note, %d pass, %d skipped.', $public ) );
    }

    if ( $missing ) {
        WP_CLI::error( sprintf( 'No post with the SEO box: %s.', implode( ', ', $missing ) ) );
    }
}

WP_CLI::add_command( 'roci seo-health', 'roci_seo_health_cli' );
