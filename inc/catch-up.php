<?php
/**
 * Catch-up — how far a child theme is behind this parent, and what to do
 *
 * A child records the parent version it was last caught up to in its own
 * style.css header:
 *
 *   El Rocinante Tested: 8.19.0
 *
 * The parent reads that header, reads its own CHANGELOG.md, and lists every
 * release since then with the release's "**Child action:**" line. The result
 * shows in Site Health (a status test and an "El Rocinante" Info section) and
 * in WP-CLI (`wp roci catch-up`). There is no dashboard notice: the Site
 * Health widget already reports a recommended item.
 *
 * THE HEADER: registered through extra_theme_headers, read with
 * wp_get_theme()->get( 'El Rocinante Tested' ). It must be X.Y.Z. Missing or
 * anything else counts as "not recorded", and then every release back to
 * 7.4.0 (the first with a Child action line) is listed.
 *
 * THE CHANGELOG CONTRACT: every release entry carries one line,
 * `**Child action:** none` or `**Child action:** <what to do>`. An entry
 * without the line counts as an action (read the entry). The parsed list is
 * cached in a transient keyed on the parent version and the file's mtime, so
 * a deploy or an edit re-parses it.
 *
 * NO ACTION (1.1.0): roci_catch_up_is_none() is the one test, used here and
 * by the Dashboard block (inc/version-status.php). An action that starts with
 * "none" (any case) followed by the end of the line, "." or ":" is no action:
 * "None.", "none", "None:", "None. A note…". Anything else is an action,
 * "Nonetheless, …" included. The text is kept as written either way, so a
 * "None. …" note still shows. (Before 1.1.0 only a bare "none" / "none." was
 * no action, so "None. <note>" was counted as pending.)
 *
 * UP TO DATE: a parent-only site (no child theme), or a child whose header is
 * the parent's version or later.
 *
 * THE WORDS (1.2.0, 8.46.4): roci_catch_up_summary() says whether the child
 * needs changes, not how far it is behind, and roci_catch_up_ready() whether
 * that is fine. Every screen and WP-CLI use these two.
 *
 * File:    inc/catch-up.php
 * Version: 1.2.0
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// THE HEADER
// ============================================================

/**
 * The oldest release that carries a Child action line. "Not recorded" lists
 * every release from here on.
 *
 * @return string
 */
function roci_catch_up_floor() {
    return '7.4.0';
}

/**
 * Registers the child header `El Rocinante Tested` (extra_theme_headers).
 *
 * @param  array $headers
 * @return array
 */
function roci_catch_up_theme_headers( $headers ) {
    $headers   = is_array( $headers ) ? $headers : array();
    $headers[] = 'El Rocinante Tested';
    return array_values( array_unique( $headers ) );
}
add_filter( 'extra_theme_headers', 'roci_catch_up_theme_headers' );

/**
 * The child's `El Rocinante Tested` header as written ('' when absent).
 *
 * Read through WP_Theme. If that theme object was built before this filter
 * was added (its headers cached without the extra one), read the file.
 *
 * @return string
 */
function roci_catch_up_tested_raw() {
    $theme = wp_get_theme();
    $value = $theme->get( 'El Rocinante Tested' );

    if ( ! is_string( $value ) || '' === $value ) {
        $file = $theme->get_stylesheet_directory() . '/style.css';
        if ( is_readable( $file ) ) {
            $data  = get_file_data( $file, array( 'tested' => 'El Rocinante Tested' ) );
            $value = isset( $data['tested'] ) ? $data['tested'] : '';
        }
    }

    return trim( (string) $value );
}

/**
 * Whether a string is a plain X.Y.Z version.
 *
 * @param  string $version
 * @return bool
 */
function roci_catch_up_is_version( $version ) {
    return is_string( $version ) && 1 === preg_match( '/^\d+\.\d+\.\d+$/', $version );
}

/**
 * The parent's version, from its own style.css.
 *
 * @return string
 */
function roci_catch_up_parent_version() {
    return (string) wp_get_theme( get_template() )->get( 'Version' );
}


// ============================================================
// THE CHANGELOG
// ============================================================

/**
 * Whether a Child action line means "nothing to do".
 *
 * True when the text, backticks removed and trimmed, starts with "none" (any
 * case) followed by the end of the text, "." or ":". "None. Optional: …" is
 * no action; "Nonetheless, …", "none (…)" and '' (no line) are actions. The
 * one test behind wp roci catch-up, Site Health and the Dashboard block.
 *
 * @param  string $action The Child action text.
 * @return bool
 */
function roci_catch_up_is_none( $action ) {
    $action = trim( str_replace( '`', '', (string) $action ) );

    return 1 === preg_match( '/^none(?:[.:]|$)/i', $action );
}

/**
 * Parses CHANGELOG.md text into releases, newest first, down to the floor.
 *
 * Each release: version, date ('' when the heading has none), action (the
 * Child action text with Markdown backticks removed; '' when the entry has no
 * line) and none (roci_catch_up_is_none()).
 *
 * @param  string $markdown
 * @return array[]
 */
function roci_catch_up_parse( $markdown ) {
    $releases = array();
    $parts    = preg_split( '/^## \[(\d+\.\d+\.\d+)\]([^\n]*)$/m', (string) $markdown, -1, PREG_SPLIT_DELIM_CAPTURE );

    // $parts: preamble, then ( version, heading tail, body ) triples.
    $n = count( $parts );
    for ( $i = 1; $i + 2 < $n; $i += 3 ) {
        $version = $parts[ $i ];
        if ( version_compare( $version, roci_catch_up_floor(), '<' ) ) {
            break;
        }

        $date = preg_match( '/(\d{4}-\d{2}-\d{2})/', $parts[ $i + 1 ], $d ) ? $d[1] : '';
        $body = $parts[ $i + 2 ];

        $action = '';
        if ( preg_match( '/^\*\*Child action:\*\*[ \t]*(.+)$/m', $body, $m ) ) {
            $action = trim( str_replace( '`', '', $m[1] ) );
        }

        $releases[] = array(
            'version' => $version,
            'date'    => $date,
            'action'  => $action,
            'none'    => roci_catch_up_is_none( $action ),
        );
    }

    return $releases;
}

/**
 * The parent's releases from its CHANGELOG.md, cached.
 *
 * The transient key carries the parent version and the file's mtime, so a
 * deploy or an edit to the file reads it again. An unreadable file gives an
 * empty list (cached too, under mtime 0).
 *
 * @return array[]
 */
function roci_catch_up_releases() {
    $file  = get_template_directory() . '/CHANGELOG.md';
    $mtime = is_readable( $file ) ? (int) filemtime( $file ) : 0;
    $key   = 'roci_catch_up_' . md5( roci_catch_up_parent_version() . '|' . $mtime );

    $cached = get_transient( $key );
    if ( is_array( $cached ) ) {
        return $cached;
    }

    $releases = $mtime ? roci_catch_up_parse( (string) file_get_contents( $file ) ) : array();
    set_transient( $key, $releases, WEEK_IN_SECONDS );

    return $releases;
}


// ============================================================
// THE STATUS
// ============================================================

/**
 * How far the active child theme is behind this parent.
 *
 * @return array {
 *     @type string      $parent_version The parent's version.
 *     @type string|null $child          The child's name; null on a parent-only site.
 *     @type string|null $child_version  The child's own Version; null without a child.
 *     @type string|null $tested         El Rocinante Tested when valid, else null.
 *     @type string      $tested_raw     The header as written ('' when absent).
 *     @type bool        $recorded       Whether a valid header was found.
 *     @type bool        $up_to_date     Parent-only, or tested at the parent's version or later.
 *     @type int         $behind         Releases listed.
 *     @type array[]     $releases       Releases after the tested version (all since the floor when not recorded), newest first.
 *     @type int         $pending        Releases listed whose Child action is not no-action (roci_catch_up_is_none()).
 * }
 */
function roci_catch_up_status() {
    $parent   = roci_catch_up_parent_version();
    $is_child = get_stylesheet() !== get_template();

    $status = array(
        'parent_version' => $parent,
        'child'          => null,
        'child_version'  => null,
        'tested'         => null,
        'tested_raw'     => '',
        'recorded'       => false,
        'up_to_date'     => true,
        'behind'         => 0,
        'releases'       => array(),
        'pending'        => 0,
    );

    if ( ! $is_child ) {
        return $status;
    }

    $theme                   = wp_get_theme();
    $status['child']         = (string) $theme->get( 'Name' );
    $status['child_version'] = (string) $theme->get( 'Version' );
    $status['tested_raw']    = roci_catch_up_tested_raw();

    if ( roci_catch_up_is_version( $status['tested_raw'] ) ) {
        $status['tested']   = $status['tested_raw'];
        $status['recorded'] = true;
    }

    if ( $status['recorded'] && version_compare( $status['tested'], $parent, '>=' ) ) {
        return $status;
    }

    $status['up_to_date'] = false;

    foreach ( roci_catch_up_releases() as $release ) {
        if ( version_compare( $release['version'], $parent, '>' ) ) {
            continue; // A CHANGELOG ahead of the deployed style.css.
        }
        if ( $status['recorded'] && version_compare( $release['version'], $status['tested'], '<=' ) ) {
            continue;
        }
        $status['releases'][] = $release;
        if ( ! $release['none'] ) {
            $status['pending']++;
        }
    }

    $status['behind'] = count( $status['releases'] );

    return $status;
}

/**
 * Whether the child needs nothing: up to date, or only behind releases without
 * a child action. A header that is not recorded is not fine: nobody knows.
 *
 * @param  array $status From roci_catch_up_status().
 * @return bool
 */
function roci_catch_up_ready( $status ) {
    return $status['up_to_date'] || ( $status['recorded'] && 0 === $status['pending'] );
}

/**
 * "8.45.0, 8.46.0": oldest first, at most five, then "…".
 *
 * @param  array[] $releases Newest first, as in a status.
 * @return string
 */
function roci_catch_up_versions_text( $releases ) {
    $versions = array_reverse( array_column( $releases, 'version' ) );

    return implode( ', ', array_slice( $versions, 0, 5 ) ) . ( count( $versions ) > 5 ? '…' : '' );
}

/**
 * One line of plain text summing up a status: whether the child needs changes.
 *
 * The one wording for the Dashboard block, Site Health (the test and the
 * Pre-flight Checklist row) and wp roci catch-up.
 *
 * @param  array $status From roci_catch_up_status().
 * @return string
 */
function roci_catch_up_summary( $status ) {
    if ( null === $status['child'] ) {
        /* translators: %s: parent version. */
        return sprintf( __( 'No child theme is active, so there is nothing to catch up (El Rocinante %s)', 'rocinante' ), $status['parent_version'] );
    }

    if ( $status['up_to_date'] ) {
        /* translators: %s: parent version. */
        return sprintf( __( '✓ No child changes needed. Caught up with El Rocinante %s', 'rocinante' ), $status['parent_version'] );
    }

    $to_do = '';
    if ( $status['pending'] ) {
        $actions = array_filter( $status['releases'], function ( $r ) {
            return ! $r['none'];
        } );

        /* translators: 1: number of changes, 2: the releases that ask for them. */
        $to_do = sprintf( _n( '%1$d child change to do (%2$s)', '%1$d child changes to do (%2$s)', $status['pending'], 'rocinante' ), $status['pending'], roci_catch_up_versions_text( $actions ) );
    }

    if ( ! $status['recorded'] ) {
        $note = '' === $status['tested_raw']
            ? __( 'The child theme has no El Rocinante Tested header.', 'rocinante' )
            /* translators: %s: the header value as written. */
            : sprintf( __( 'The child theme\'s El Rocinante Tested header is not a version ("%s").', 'rocinante' ), $status['tested_raw'] );

        /* translators: 1: number of releases, 2: a version. */
        return $note . ' ' . ( '' !== $to_do ? $to_do : sprintf( _n( '%1$d parent release since %2$s, no child changes in it', '%1$d parent releases since %2$s, no child changes in them', $status['behind'], 'rocinante' ), $status['behind'], roci_catch_up_floor() ) );
    }

    if ( '' !== $to_do ) {
        return $to_do;
    }

    /* translators: 1: number of releases, 2: the version in the child's El Rocinante Tested header. */
    return sprintf( _n( '✓ No child changes needed. %1$d newer parent release since Tested %2$s', '✓ No child changes needed. %1$d newer parent releases since Tested %2$s', $status['behind'], 'rocinante' ), $status['behind'], $status['tested'] );
}


// ============================================================
// SITE HEALTH
// ============================================================

/**
 * Adds the direct test (site_status_tests).
 *
 * @param  array $tests
 * @return array
 */
function roci_catch_up_site_status_tests( $tests ) {
    $tests['direct']['roci_catch_up'] = array(
        'label' => __( 'No child theme changes needed for El Rocinante', 'rocinante' ),
        'test'  => 'roci_catch_up_site_health_test',
    );
    return $tests;
}
add_filter( 'site_status_tests', 'roci_catch_up_site_status_tests' );

/**
 * The Site Health test result.
 *
 * Good: up to date, or behind with no action pending. Recommended: actions
 * pending, or the header is not recorded.
 *
 * @return array
 */
function roci_catch_up_site_health_test() {
    $status = roci_catch_up_status();
    $good   = roci_catch_up_ready( $status );

    if ( $good ) {
        $label = __( 'No child theme changes needed for El Rocinante', 'rocinante' );
    } elseif ( ! $status['recorded'] ) {
        $label = __( 'Child theme has not recorded which El Rocinante version it was caught up to', 'rocinante' );
    } else {
        /* translators: %d: number of pending child actions. */
        $label = sprintf( _n( '%d child theme change to do for El Rocinante', '%d child theme changes to do for El Rocinante', $status['pending'], 'rocinante' ), $status['pending'] );
    }

    $description = '<p>' . esc_html( roci_catch_up_summary( $status ) ) . '</p>';

    $actions = array_values( array_filter( $status['releases'], function ( $r ) {
        return ! $r['none'];
    } ) );

    if ( $actions ) {
        $cap  = 10;
        $list = '';
        foreach ( array_slice( $actions, 0, $cap ) as $r ) {
            $text  = '' !== $r['action'] ? $r['action'] : __( '(no Child action line: read this release in CHANGELOG.md)', 'rocinante' );
            $list .= '<li><strong>' . esc_html( $r['version'] ) . '</strong> → ' . esc_html( $text ) . '</li>';
        }
        if ( count( $actions ) > $cap ) {
            /* translators: %d: number of further actions. */
            $list .= '<li>' . esc_html( sprintf( __( 'and %d more', 'rocinante' ), count( $actions ) - $cap ) ) . '</li>';
        }
        $description .= '<ul>' . $list . '</ul>';
    }

    if ( ! $status['up_to_date'] ) {
        $description .= '<p>' . esc_html__( 'At the end of a catch-up, set El Rocinante Tested in the child theme\'s style.css to the parent version.', 'rocinante' ) . '</p>';
    }

    return array(
        'label'       => $label,
        'status'      => $good ? 'good' : 'recommended',
        'badge'       => array(
            'label' => __( 'El Rocinante', 'rocinante' ),
            'color' => 'blue',
        ),
        'description' => $description,
        'actions'     => sprintf(
            '<p><a href="%s">%s</a></p>',
            esc_url( admin_url( 'site-health.php?tab=debug' ) ),
            esc_html__( 'See the El Rocinante section of Site Health Info', 'rocinante' )
        ),
        'test'        => 'roci_catch_up',
    );
}

/**
 * The "El Rocinante" section of Site Health → Info (debug_information).
 *
 * @param  array $info
 * @return array
 */
function roci_catch_up_debug_information( $info ) {
    $status = roci_catch_up_status();

    if ( null === $status['child'] ) {
        $child  = __( 'None (parent only)', 'rocinante' );
        $tested = __( 'Not applicable', 'rocinante' );
    } else {
        $child  = sprintf( '%s %s', $status['child'], $status['child_version'] );
        $tested = $status['recorded']
            ? $status['tested']
            : ( '' === $status['tested_raw']
                ? __( 'Not recorded', 'rocinante' )
                /* translators: %s: the header value as written. */
                : sprintf( __( 'Not recorded (invalid: "%s")', 'rocinante' ), $status['tested_raw'] ) );
    }

    $info['el-rocinante'] = array(
        'label'  => __( 'El Rocinante', 'rocinante' ),
        'fields' => array(
            'parent_version' => array(
                'label' => __( 'Parent version', 'rocinante' ),
                'value' => $status['parent_version'],
            ),
            'child_theme'    => array(
                'label' => __( 'Child theme', 'rocinante' ),
                'value' => $child,
            ),
            'tested'         => array(
                'label' => __( 'El Rocinante Tested', 'rocinante' ),
                'value' => $tested,
                'debug' => $status['recorded'] ? $status['tested'] : 'not recorded',
            ),
            'behind'         => array(
                'label' => __( 'Newer parent releases', 'rocinante' ),
                'value' => (string) $status['behind'],
            ),
            'pending'        => array(
                'label' => __( 'Child changes to do', 'rocinante' ),
                'value' => (string) $status['pending'],
            ),
        ),
    );

    return $info;
}
add_filter( 'debug_information', 'roci_catch_up_debug_information' );


// ============================================================
// WP-CLI
// ============================================================

/**
 * `wp roci catch-up [--all] [--format=<table|json>]`
 *
 * Prints the summary and, for every release after the tested version, the
 * version, date and child action. Rows whose action is "none" are left out
 * unless --all is given. --format=json prints the status with the same rows.
 * Always exits 0: being behind is information, not an error.
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_catch_up_cli( $args, $assoc_args ) {
    $status = roci_catch_up_status();
    $all    = ! empty( $assoc_args['all'] );
    $format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';

    $rows = array();
    foreach ( $status['releases'] as $r ) {
        if ( $r['none'] && ! $all ) {
            continue;
        }
        $rows[] = array(
            'version'      => $r['version'],
            'date'         => $r['date'],
            'child_action' => '' !== $r['action'] ? $r['action'] : '(no Child action line)',
        );
    }

    if ( 'json' === $format ) {
        $out             = $status;
        $out['summary']  = roci_catch_up_summary( $status );
        $out['releases'] = $rows;
        WP_CLI::line( wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        return;
    }

    WP_CLI::log( roci_catch_up_summary( $status ) );

    if ( $rows ) {
        WP_CLI\Utils\format_items( 'table', $rows, array( 'version', 'date', 'child_action' ) );
    } elseif ( ! $status['up_to_date'] ) {
        WP_CLI::log( __( 'Use --all to list the newer releases.', 'rocinante' ) );
    }
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
    WP_CLI::add_command(
        'roci catch-up',
        'roci_catch_up_cli',
        array(
            'shortdesc' => 'Whether the child theme needs changes for newer El Rocinante releases, and which.',
            'synopsis'  => array(
                array(
                    'type'        => 'flag',
                    'name'        => 'all',
                    'optional'    => true,
                    'description' => 'Also list releases whose child action is "none".',
                ),
                array(
                    'type'        => 'assoc',
                    'name'        => 'format',
                    'optional'    => true,
                    'default'     => 'table',
                    'options'     => array( 'table', 'json' ),
                    'description' => 'Output format.',
                ),
            ),
        )
    );
}
