<?php
/**
 * Version status — El Rocinante's state inside the Site Health dashboard widget
 *
 * Loaded in the admin only (functions.php). For users with manage_options
 * the Dashboard shows, under core's "Site Health Status" output:
 *
 *   Parent  the installed version; the latest one from core's update_themes
 *           site transient (no network call); "Update available → x.y.z"
 *           linking to update-core.php when newer.
 *   Child   name, version, El Rocinante Tested (or "not recorded").
 *   Status  "Caught up" (green) or "N releases behind · M with child actions"
 *           (amber), from roci_catch_up_status(), linking to Site Health → Info.
 *
 * and, only when something is behind, a native <details> "View changes":
 *   - parent behind latest: the remote CHANGELOG entries after the installed
 *     version up to the latest, newest first. Fetched ONLY when the user opens
 *     the disclosure (dist/js/version-status.js → admin-ajax
 *     roci_version_changes, nonce + manage_options): one GET of the repo's raw
 *     CHANGELOG.md, cached 12h in the transient roci_version_remote_changelog.
 *     A cached copy without the latest version's heading is fetched again.
 *     On failure: the summary and a link to the repo CHANGELOG. Never on a
 *     Dashboard load. Without JavaScript the disclosure holds that link.
 *   - child behind the installed parent: the local CHANGELOG entries after
 *     El Rocinante Tested, each Child action highlighted, no-action ones
 *     ("None", "None. …": roci_catch_up_is_none(), 1.0.1) dimmed.
 *
 * THE WRAP. On wp_dashboard_setup, priority 999 (after core and plugins):
 * dashboard_site_health is looked up in $wp_meta_boxes['dashboard'] in every
 * context and priority; its callback is kept in the box's args and replaced
 * by roci_version_status_site_health_wrap(), which prints core's output first
 * and then the block. Hidden in Screen Options = the box still renders hidden,
 * so the block hides with it (no fallback). When the box is not registered
 * (no view_site_health_checks — e.g. DISALLOW_FILE_MODS — a plugin removed
 * it, or a core change), a small "El Rocinante" widget shows the same block.
 * Users without manage_options get core's widget untouched.
 *
 * "REFRESH UPDATE CHECK" (1.2.0, 8.46.1). Beside the parent's version, a form
 * that sends what Git Updater's own "Refresh Cache" button sends: a POST to
 * options.php?git_updater_refresh_transients=1 with gu_refresh_cache and a
 * nonce for the action gu_refresh_cache. Git Updater does all of the work; this
 * file only changes where it goes afterwards, and only when the request came
 * from the Dashboard. Not shown without update_themes and manage_options (Git
 * Updater asks for the second), on a multisite (its form differs there), or
 * when that request is not in the active Git Updater's code.
 *
 * MARKDOWN. roci_version_status_markdown(): escape everything first, then
 * convert headings, paragraphs, bold / italic, inline code, lists (one nested
 * level) and links (esc_url with http / https / mailto only, rel="noopener
 * noreferrer"; any other scheme keeps the text and drops the link). No raw
 * HTML passes through.
 *
 * 1.1.0 (8.36.0) — a Systems row: how many features are ready, need attention
 * or are off, linking to the section in Site Health → Info
 * (inc/systems/systems.php).
 *
 * 1.1.1 (8.36.1) — a light before each number in the Systems row.
 *
 * 1.2.1 (8.46.3) — ONE ANSWER ON EVERY SCREEN. Git Updater adds its updates to
 * update_themes only on some screens: the Dashboard, not Site Health. What it
 * says there is kept (site option roci_version_status_latest) and used on the
 * screens where it is silent, so the Dashboard and Systems Check agree. Its
 * "0.0.0", before the first check, reads "not checked yet".
 *
 * File:    inc/version-status.php
 * Version: 1.2.1
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// SOURCES
// ============================================================

/**
 * roci_version_status_changelog_raw_url()
 *
 * Internal. The repo's CHANGELOG.md, raw.
 *
 * @return string
 */
function roci_version_status_changelog_raw_url() {
    return 'https://raw.githubusercontent.com/JotaWorks-WD/el-rocinante/main/CHANGELOG.md';
}

/**
 * roci_version_status_changelog_repo_url()
 *
 * Internal. The repo's CHANGELOG.md, for people.
 *
 * @return string
 */
function roci_version_status_changelog_repo_url() {
    return 'https://github.com/JotaWorks-WD/el-rocinante/blob/main/CHANGELOG.md';
}

/**
 * roci_version_status_latest()
 *
 * Internal. The parent's latest version in an update_themes transient:
 * response[ template ] when an update is offered, else no_update[ template ].
 *
 * @param  mixed $t
 * @return string '' = not known (Git Updater's "0.0.0" too).
 */
function roci_version_status_latest( $t ) {
    $slug = get_template();

    foreach ( array( 'response', 'no_update' ) as $list ) {
        if ( is_object( $t ) && isset( $t->$list ) && is_array( $t->$list ) && isset( $t->{$list}[ $slug ] ) ) {
            $entry  = (array) $t->{$list}[ $slug ];
            $latest = isset( $entry['new_version'] ) ? (string) $entry['new_version'] : '';

            return '0.0.0' === $latest ? '' : $latest;
        }
    }

    return '';
}

/**
 * roci_version_status_git_updater()
 *
 * Internal. Whether Git Updater adds its updates to update_themes in this
 * request. It hooks the transient on the screens it chooses; its own object is
 * looked for on that hook, so its list of screens is not copied here.
 *
 * @return bool|null null = Git Updater is not active.
 */
function roci_version_status_git_updater() {
    global $wp_filter;

    $class = 'Fragen\\Git_Updater\\Theme';
    if ( ! class_exists( $class ) ) {
        return null;
    }

    $hook = isset( $wp_filter['site_transient_update_themes'] ) ? $wp_filter['site_transient_update_themes'] : null;
    foreach ( $hook instanceof WP_Hook ? $hook->callbacks : array() as $callbacks ) {
        foreach ( $callbacks as $callback ) {
            if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof $class ) {
                return true;
            }
        }
    }

    return false;
}

/**
 * roci_version_status_keep()
 *
 * On site_transient_update_themes, after Git Updater (15): keeps the latest
 * version it names, or '' while it does not know. Saved only when it changes.
 *
 * @param  mixed $t
 * @return mixed $t, untouched.
 */
function roci_version_status_keep( $t ) {
    if ( roci_version_status_git_updater() ) {
        $latest = roci_version_status_latest( $t );
        if ( get_site_option( 'roci_version_status_latest' ) !== $latest ) {
            update_site_option( 'roci_version_status_latest', $latest );
        }
    }

    return $t;
}
add_filter( 'site_transient_update_themes', 'roci_version_status_keep', 99 );

/**
 * roci_version_status_parent()
 *
 * The parent's installed and latest versions, from core's update_themes site
 * transient, or what Git Updater last said there when it is silent on this
 * screen. The one source for the Dashboard block and Systems Check. Reads only:
 * no network call.
 *
 * @return array { installed, latest ('' = unknown), update (bool), checked (Unix, 0 = never) }
 */
function roci_version_status_parent() {
    $installed = roci_catch_up_parent_version();
    $t         = get_site_transient( 'update_themes' );
    $latest    = roci_version_status_latest( $t );

    if ( false === roci_version_status_git_updater() ) {
        $kept   = get_site_option( 'roci_version_status_latest' );
        $latest = is_string( $kept ) ? $kept : $latest;
    }

    return array(
        'installed' => $installed,
        'latest'    => $latest,
        'update'    => '' !== $latest && version_compare( $latest, $installed, '>' ),
        'checked'   => is_object( $t ) && isset( $t->last_checked ) ? (int) $t->last_checked : 0,
    );
}

/**
 * roci_version_status_entries()
 *
 * CHANGELOG.md text → entries, newest first: version, date, action (as
 * written, '' without a line), none, body (the entry without its heading and
 * without the Child action line). Same heading rule as roci_catch_up_parse().
 *
 * @param  string $markdown
 * @return array[]
 */
function roci_version_status_entries( $markdown ) {
    $out   = array();
    $parts = preg_split( '/^## \[(\d+\.\d+\.\d+)\]([^\n]*)$/m', str_replace( "\r\n", "\n", (string) $markdown ), -1, PREG_SPLIT_DELIM_CAPTURE );
    $n     = count( $parts );

    for ( $i = 1; $i + 2 < $n; $i += 3 ) {
        $body   = $parts[ $i + 2 ];
        $action = '';

        if ( preg_match( '/^\*\*Child action:\*\*[ \t]*(.+)$/m', $body, $m ) ) {
            $action = trim( $m[1] );
            $body   = str_replace( $m[0], '', $body );
        }

        $out[] = array(
            'version' => $parts[ $i ],
            'date'    => preg_match( '/(\d{4}-\d{2}-\d{2})/', $parts[ $i + 1 ], $d ) ? $d[1] : '',
            'action'  => $action,
            'none'    => roci_catch_up_is_none( $action ),
            'body'    => trim( preg_replace( '/\n---\s*$/', '', $body ) ),
        );
    }

    return $out;
}

/**
 * roci_version_status_remote_markdown()
 *
 * The repo's CHANGELOG.md: the cached copy (transient
 * roci_version_remote_changelog, 12h) when it already has $latest's heading,
 * else ONE GET, cached on success. Called only from the AJAX handler.
 *
 * @param  string $latest
 * @return string|WP_Error
 */
function roci_version_status_remote_markdown( $latest = '' ) {
    $cached = get_transient( 'roci_version_remote_changelog' );

    if ( is_string( $cached ) && '' !== $cached && ( '' === $latest || false !== strpos( $cached, '## [' . $latest . ']' ) ) ) {
        return $cached;
    }

    $res = wp_remote_get( roci_version_status_changelog_raw_url(), array( 'timeout' => 10 ) );

    if ( is_wp_error( $res ) ) {
        return $res;
    }

    $code = (int) wp_remote_retrieve_response_code( $res );
    $body = (string) wp_remote_retrieve_body( $res );

    if ( 200 !== $code || false === strpos( $body, '## [' ) ) {
        /* translators: %d: HTTP status code. */
        return new WP_Error( 'roci_version_fetch', sprintf( __( 'GitHub answered %d.', 'rocinante' ), $code ) );
    }

    set_transient( 'roci_version_remote_changelog', $body, 12 * HOUR_IN_SECONDS );

    return $body;
}


// ============================================================
// MARKDOWN — escape first, then convert
// ============================================================

/**
 * roci_version_status_inline()
 *
 * Internal. One line of Markdown → safe inline HTML: escaped, then code
 * spans, links, bold, italic.
 *
 * @param  string $text
 * @return string
 */
function roci_version_status_inline( $text ) {
    $text  = esc_html( (string) $text );
    $codes = array();

    $text = preg_replace_callback( '/`([^`]+)`/', function ( $m ) use ( &$codes ) {
        $codes[] = '<code>' . $m[1] . '</code>';
        return "\x01" . ( count( $codes ) - 1 ) . "\x01";
    }, $text );

    // The URL may hold one level of balanced parentheses.
    $text = preg_replace_callback( '/\[([^\]]+)\]\(((?:[^()\s]|\([^()\s]*\))+)\)/', function ( $m ) {
        $url = esc_url( html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' ), array( 'http', 'https', 'mailto' ) );
        return '' === $url ? $m[1] : '<a href="' . $url . '" rel="noopener noreferrer">' . $m[1] . '</a>';
    }, $text );

    $text = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text );
    $text = preg_replace( '/(?<![\*\w])\*(?![\s\*])(.+?)(?<![\s\*])\*(?![\*\w])/', '<em>$1</em>', $text );

    return preg_replace_callback( '/\x01(\d+)\x01/', function ( $m ) use ( $codes ) {
        return $codes[ (int) $m[1] ];
    }, $text );
}

/**
 * roci_version_status_markdown()
 *
 * A block of Markdown → safe HTML. Headings (## → h4, ### → h5, deeper →
 * h6, as they sit inside a widget), paragraphs, "- " / "* " / "1. " lists
 * with one nested level (indent 2+), --- dropped. Everything else is a
 * paragraph of escaped text.
 *
 * @param  string $markdown
 * @return string
 */
function roci_version_status_markdown( $markdown ) {
    $lines = explode( "\n", str_replace( "\r\n", "\n", (string) $markdown ) );
    $html  = '';
    $para  = array();
    $list  = array(); // Open list tags, outermost first.

    $flush_para = function () use ( &$para, &$html ) {
        if ( $para ) {
            $html .= '<p>' . roci_version_status_inline( implode( ' ', $para ) ) . '</p>';
            $para  = array();
        }
    };
    $close_lists = function ( $depth = 0 ) use ( &$list, &$html ) {
        while ( count( $list ) > $depth ) {
            $html .= '</li></' . array_pop( $list ) . '>';
        }
    };

    foreach ( $lines as $line ) {
        if ( '' === trim( $line ) || preg_match( '/^\s*(-{3,}|\*{3,})\s*$/', $line ) ) {
            $flush_para();
            $close_lists();
            continue;
        }

        if ( preg_match( '/^(#{1,6})\s+(.*)$/', $line, $m ) ) {
            $flush_para();
            $close_lists();
            $level = min( 6, max( 4, strlen( $m[1] ) + 2 ) );
            $html .= '<h' . $level . '>' . roci_version_status_inline( $m[2] ) . '</h' . $level . '>';
            continue;
        }

        if ( preg_match( '/^(\s*)([-*]|\d+\.)\s+(.*)$/', $line, $m ) ) {
            $flush_para();
            $depth = strlen( str_replace( "\t", '  ', $m[1] ) ) >= 2 ? 2 : 1;
            $tag   = ctype_digit( rtrim( $m[2], '.' ) ) ? 'ol' : 'ul';

            if ( count( $list ) < $depth ) {
                while ( count( $list ) < $depth ) {
                    $html  .= '<' . $tag . '><li>';
                    $list[] = $tag;
                }
            } else {
                $close_lists( $depth );
                $html .= '</li><li>';
            }
            $html .= roci_version_status_inline( $m[3] );
            continue;
        }

        if ( $list && preg_match( '/^\s{2,}\S/', $line ) ) {
            $html .= ' ' . roci_version_status_inline( trim( $line ) ); // A list item's continuation line.
            continue;
        }

        $close_lists();
        $para[] = trim( $line );
    }

    $flush_para();
    $close_lists();

    return $html;
}

/**
 * roci_version_status_entries_html()
 *
 * Internal. Entries as nested <details>: the summary carries the version, the
 * date and the Child action (highlighted; "none" dimmed), the body the entry.
 *
 * @param  array[] $entries roci_version_status_entries() items.
 * @return string
 */
function roci_version_status_entries_html( $entries ) {
    $html = '';

    foreach ( $entries as $e ) {
        $action = '' !== $e['action'] ? $e['action'] : __( '(no Child action line: read the entry)', 'rocinante' );
        $html  .= '<details class="roci-vs__entry' . ( $e['none'] ? ' roci-vs__entry--none' : '' ) . '"><summary>'
            . '<strong>' . esc_html( $e['version'] ) . '</strong>'
            . ( '' !== $e['date'] ? ' <span class="roci-vs__date">' . esc_html( $e['date'] ) . '</span>' : '' )
            . ' <span class="roci-vs__action">' . esc_html__( 'Child action:', 'rocinante' ) . ' ' . roci_version_status_inline( $action ) . '</span>'
            . '</summary><div class="roci-vs__md">' . roci_version_status_markdown( $e['body'] ) . '</div></details>';
    }

    return $html;
}


// ============================================================
// THE BLOCK
// ============================================================

/**
 * roci_version_status_styles()
 *
 * Internal. The block's stylesheet, once per request. Core's admin colours;
 * links and the disclosure follow the admin colour scheme.
 *
 * @return string
 */
function roci_version_status_styles() {
    static $done = false;

    if ( $done ) {
        return '';
    }
    $done = true;

    return '<style id="roci-version-status-css">'
        . '.roci-vs--wrapped{margin-top:12px;padding-top:12px;border-top:1px solid #f0f0f1}'
        . '.roci-vs h3{margin:0 0 8px;font-size:14px}'
        . '.roci-vs__rows{display:grid;grid-template-columns:auto minmax(0,1fr);gap:4px 12px;margin:0}'
        . '.roci-vs__rows dt{font-weight:600;color:#1d2327}'
        . '.roci-vs__rows dd{margin:0;overflow-wrap:anywhere}'
        . '.roci-vs__badge{display:inline-block;padding:0 8px;border:1px solid;border-radius:999px;font-weight:600;line-height:1.7}'
        . '.roci-vs__badge--ok{background:#edfaef;border-color:#00a32a;color:#005c12}'
        . '.roci-vs__badge--warn{background:#fcf9e8;border-color:#dba617;color:#614a00}'
        . roci_systems_light_css( '.roci-vs' )
        . '.roci-vs__refresh{display:inline-block;margin:0 0 0 8px;vertical-align:middle}'
        . '.roci-vs__note{margin:4px 0 0;color:#50575e}'
        . '.roci-vs__changes{margin:10px 0 0}'
        . '.roci-vs__changes>summary{cursor:pointer;color:var(--wp-admin-theme-color,#2271b1);font-weight:600}'
        . '.roci-vs__entry{margin:8px 0;padding:4px 0 4px 8px;border-left:4px solid #dba617}'
        . '.roci-vs__entry>summary{cursor:pointer}'
        . '.roci-vs__entry--none{border-left-color:#c3c4c7;color:#50575e}'
        . '.roci-vs__date{color:#50575e}'
        . '.roci-vs__action{display:block;margin-top:2px;padding:2px 6px;background:#fcf9e8;color:#1d2327}'
        . '.roci-vs__entry--none .roci-vs__action{background:none;padding-left:0;color:#50575e}'
        . '.roci-vs__md{overflow-wrap:anywhere}'
        . '.roci-vs__md h4,.roci-vs__md h5,.roci-vs__md h6{margin:12px 0 4px;font-size:13px}'
        . '.roci-vs__md ul,.roci-vs__md ol{margin:4px 0 4px 18px;list-style:disc}'
        . '.roci-vs__md ol{list-style:decimal}'
        . '.roci-vs summary:focus-visible,.roci-vs a:focus-visible{outline:2px solid var(--wp-admin-theme-color,#2271b1);outline-offset:2px;box-shadow:none}'
        . '</style>';
}

/**
 * roci_version_status_versions_text()
 *
 * Internal. "8.1.0, 8.2.0, 8.2.1" (oldest first), at most five, then "…".
 *
 * @param  string[] $versions Newest first.
 * @return string
 */
function roci_version_status_versions_text( $versions ) {
    $versions = array_reverse( $versions );
    $text     = implode( ', ', array_slice( $versions, 0, 5 ) );

    return count( $versions ) > 5 ? $text . ', …' : $text;
}

/**
 * roci_version_status_block()
 *
 * The block, as HTML. Reads the update_themes transient and
 * roci_catch_up_status() (its parsed CHANGELOG is cached); reads the local
 * CHANGELOG bodies only when the child is behind. No network call.
 *
 * @param  bool $wrapped Printed under core's Site Health output (adds the
 *                       divider and the "El Rocinante" heading).
 * @return string
 */
function roci_version_status_block( $wrapped = true ) {
    $p = roci_version_status_parent();
    $s = roci_catch_up_status();

    $html  = roci_version_status_styles();
    $html .= '<div class="roci-vs' . ( $wrapped ? ' roci-vs--wrapped' : '' ) . '">';
    $html .= $wrapped ? '<h3>' . esc_html__( 'El Rocinante', 'rocinante' ) . '</h3>' : '';
    $html .= '<dl class="roci-vs__rows">';

    // Parent.
    $parent = esc_html( $p['installed'] );
    if ( $p['update'] ) {
        /* translators: %s: version. */
        $parent .= ' · <a href="' . esc_url( admin_url( 'update-core.php' ) ) . '">' . esc_html( sprintf( __( 'Update available → %s', 'rocinante' ), $p['latest'] ) ) . '</a>';
    } elseif ( '' !== $p['latest'] ) {
        $parent .= ' · ' . esc_html__( 'latest', 'rocinante' );
    } else {
        $parent .= ' · ' . esc_html__( 'latest not checked yet', 'rocinante' );
    }
    $html .= '<dt>' . esc_html__( 'Parent', 'rocinante' ) . '</dt><dd>' . $parent . roci_version_status_refresh_form() . '</dd>';

    // Child.
    if ( null === $s['child'] ) {
        $child = esc_html__( 'None (parent only)', 'rocinante' );
    } else {
        $child = esc_html( $s['child'] . ' ' . $s['child_version'] ) . ' · ' . esc_html__( 'El Rocinante Tested', 'rocinante' ) . ' '
            . ( $s['recorded'] ? esc_html( $s['tested'] ) : '<em>' . esc_html__( 'not recorded', 'rocinante' ) . '</em>' );
    }
    $html .= '<dt>' . esc_html__( 'Child', 'rocinante' ) . '</dt><dd>' . $child . '</dd>';

    // Status.
    if ( $s['up_to_date'] ) {
        $status = '<span class="roci-vs__badge roci-vs__badge--ok">' . esc_html__( 'Caught up', 'rocinante' ) . '</span>';
    } else {
        /* translators: %d: number of releases. */
        $text = sprintf( _n( '%d release behind', '%d releases behind', $s['behind'], 'rocinante' ), $s['behind'] )
            /* translators: %d: number of releases with a child action. */
            . ' · ' . sprintf( _n( '%d with child actions', '%d with child actions', $s['pending'], 'rocinante' ), $s['pending'] );
        if ( ! $s['recorded'] ) {
            $text = __( 'Not recorded', 'rocinante' ) . ' · ' . $text;
        }
        $status = '<span class="roci-vs__badge roci-vs__badge--warn">' . esc_html( $text ) . '</span>';
    }
    $status .= ' <a href="' . esc_url( admin_url( 'site-health.php?tab=debug' ) ) . '">' . esc_html__( 'Site Health → Info', 'rocinante' ) . '</a>';
    $html   .= '<dt>' . esc_html__( 'Status', 'rocinante' ) . '</dt><dd>' . $status . '</dd>';

    // Systems (8.36.0).
    $plain = '' === roci_display_names()['systems']['ship'];
    $html .= '<dt>' . ( $plain ? esc_html__( 'Features', 'rocinante' ) : esc_html__( 'Systems', 'rocinante' ) ) . '</dt><dd><a href="' . esc_url( roci_systems_url() ) . '">' . roci_systems_summary( roci_systems(), true ) . '</a></dd>';
    $html   .= '</dl>';

    // View changes: the parent's update (remote, on open).
    if ( $p['update'] ) {
        wp_enqueue_script( 'roci-version-status', get_template_directory_uri() . '/dist/js/version-status.js', array(), roci_catch_up_parent_version(), true );

        /* translators: 1: installed version, 2: latest version. */
        $html .= '<details class="roci-vs__changes" data-roci-vs-remote data-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'roci_version_changes' ) ) . '">'
            . '<summary>' . esc_html( sprintf( __( 'View changes: parent %1$s → %2$s', 'rocinante' ), $p['installed'], $p['latest'] ) ) . '</summary>'
            . '<div class="roci-vs__remote" aria-live="polite"><p><a href="' . esc_url( roci_version_status_changelog_repo_url() ) . '" rel="noopener noreferrer">' . esc_html__( 'Read CHANGELOG.md on GitHub', 'rocinante' ) . '</a></p></div>'
            . '</details>';
    }

    // View changes: the child behind the installed parent (local).
    if ( ! $s['up_to_date'] && $s['releases'] ) {
        $versions = wp_list_pluck( $s['releases'], 'version' );
        $file     = get_template_directory() . '/CHANGELOG.md';
        $entries  = is_readable( $file ) ? roci_version_status_entries( (string) file_get_contents( $file ) ) : array();
        $entries  = array_values( array_filter( $entries, function ( $e ) use ( $versions ) {
            return in_array( $e['version'], $versions, true );
        } ) );
        $cap      = 20;

        /* translators: 1: number of releases, 2: the versions. */
        $summary = sprintf( _n( '%1$d release behind: %2$s', '%1$d releases behind: %2$s', count( $versions ), 'rocinante' ), count( $versions ), roci_version_status_versions_text( $versions ) );

        $html .= '<details class="roci-vs__changes"><summary>' . esc_html__( 'View changes:', 'rocinante' ) . ' ' . esc_html( $summary ) . '</summary>'
            . roci_version_status_entries_html( array_slice( $entries, 0, $cap ) );
        if ( count( $entries ) > $cap ) {
            /* translators: %d: number of older releases. */
            $html .= '<p>' . esc_html( sprintf( __( 'And %d older releases: see Site Health → Info and CHANGELOG.md.', 'rocinante' ), count( $entries ) - $cap ) ) . '</p>';
        }
        $html .= '</details>';
    }

    return $html . '</div>';
}


// ============================================================
// "REFRESH UPDATE CHECK" — Git Updater's own request (8.46.1)
// ============================================================

/**
 * roci_version_status_refresh_found()
 *
 * Internal. Whether Git Updater is active and its Settings class still handles
 * the request the button sends: both names are looked up in its own file.
 *
 * @return bool
 */
function roci_version_status_refresh_found() {
    if ( ! class_exists( 'Fragen\\Git_Updater\\Settings' ) ) {
        return false;
    }

    $file = ( new ReflectionClass( 'Fragen\\Git_Updater\\Settings' ) )->getFileName();
    $code = $file && is_readable( $file ) ? (string) file_get_contents( $file ) : '';

    return false !== strpos( $code, "'gu_refresh_cache'" ) && false !== strpos( $code, "'git_updater_refresh_transients'" );
}

/**
 * roci_version_status_refresh_form()
 *
 * Internal. The button, and after a refresh what to expect; '' when it cannot
 * be used. The nonce field is written by hand: wp_nonce_field() adds an id that
 * the Dashboard already has.
 *
 * @return string
 */
function roci_version_status_refresh_form() {
    if ( is_multisite() || ! current_user_can( 'update_themes' ) || ! current_user_can( 'manage_options' ) || ! roci_version_status_refresh_found() ) {
        return '';
    }

    $html = '<form class="roci-vs__refresh" method="post" action="' . esc_url( admin_url( 'options.php?git_updater_refresh_transients=1' ) ) . '">'
        . '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'gu_refresh_cache' ) ) . '">'
        . wp_referer_field( false )
        . '<button type="submit" class="button button-small" name="gu_refresh_cache" value="Refresh Cache">' . esc_html__( 'Refresh update check', 'rocinante' ) . '</button></form>';

    if ( isset( $_GET['roci_update_check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- only shows a sentence.
        $html .= '<p class="roci-vs__note" role="status">' . esc_html__( 'Git Updater is checking for updates in the background. Reload this page in a few minutes to see the result.', 'rocinante' ) . '</p>';
    }

    return $html;
}

/**
 * roci_version_status_refresh_return()
 *
 * On wp_redirect: Git Updater ends a refresh on its own settings screen. When
 * the request was sent from the Dashboard, go back there. Every other redirect
 * is left as it is.
 *
 * @param  string $location
 * @return string
 */
function roci_version_status_refresh_return( $location ) {
    if ( ! isset( $_POST['gu_refresh_cache'], $_POST['_wpnonce'], $_POST['_wp_http_referer'] )
        || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'gu_refresh_cache' ) ) {
        return $location;
    }

    parse_str( (string) wp_parse_url( $location, PHP_URL_QUERY ), $to );
    $from      = wp_parse_url( esc_url_raw( wp_unslash( $_POST['_wp_http_referer'] ) ), PHP_URL_PATH );
    $dashboard = wp_parse_url( admin_url(), PHP_URL_PATH );

    if ( ! isset( $to['page'], $to['refresh_transients'] ) || 'git-updater' !== $to['page'] || ! in_array( $from, array( $dashboard, $dashboard . 'index.php' ), true ) ) {
        return $location;
    }

    return admin_url( 'index.php?roci_update_check=1' );
}
add_filter( 'wp_redirect', 'roci_version_status_refresh_return' );

/**
 * roci_version_status_removable_args()
 *
 * On removable_query_args: core takes the marker out of the address bar, so a
 * reload no longer shows the sentence.
 *
 * @param  string[] $args
 * @return string[]
 */
function roci_version_status_removable_args( $args ) {
    $args[] = 'roci_update_check';

    return $args;
}
add_filter( 'removable_query_args', 'roci_version_status_removable_args' );


// ============================================================
// THE DASHBOARD
// ============================================================

/**
 * roci_version_status_dashboard()
 *
 * On wp_dashboard_setup, priority 999. manage_options only: wrap
 * dashboard_site_health wherever it sits, else add the fallback widget.
 */
function roci_version_status_dashboard() {
    global $wp_meta_boxes;

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $screen = function_exists( 'get_current_screen' ) && get_current_screen() ? get_current_screen()->id : 'dashboard';

    if ( ! empty( $wp_meta_boxes[ $screen ] ) && is_array( $wp_meta_boxes[ $screen ] ) ) {
        foreach ( $wp_meta_boxes[ $screen ] as $context => $priorities ) {
            foreach ( (array) $priorities as $priority => $boxes ) {
                if ( empty( $boxes['dashboard_site_health'] ) || ! is_array( $boxes['dashboard_site_health'] ) ) {
                    continue;
                }

                $box = &$wp_meta_boxes[ $screen ][ $context ][ $priority ]['dashboard_site_health'];
                if ( 'roci_version_status_site_health_wrap' !== $box['callback'] ) {
                    $box['args']                       = is_array( $box['args'] ) ? $box['args'] : array();
                    $box['args']['roci_core_callback'] = $box['callback'];
                    $box['callback']                   = 'roci_version_status_site_health_wrap';
                }
                unset( $box );
                return;
            }
        }
    }

    wp_add_dashboard_widget( 'roci_version_status', __( 'El Rocinante', 'rocinante' ), 'roci_version_status_widget' );
}
add_action( 'wp_dashboard_setup', 'roci_version_status_dashboard', 999 );

/**
 * roci_version_status_site_health_wrap()
 *
 * The Site Health widget's callback while wrapped: core's output, then ours.
 *
 * @param mixed $object
 * @param array $box
 */
function roci_version_status_site_health_wrap( $object, $box ) {
    $core = isset( $box['args']['roci_core_callback'] ) ? $box['args']['roci_core_callback'] : '';

    if ( is_callable( $core ) ) {
        call_user_func( $core, $object, $box );
    }

    echo roci_version_status_block( true ); // Escaped in the builder.
}

/**
 * roci_version_status_widget()
 *
 * The fallback "El Rocinante" widget.
 */
function roci_version_status_widget() {
    echo roci_version_status_block( false ); // Escaped in the builder.
}


// ============================================================
// "VIEW CHANGES" — the parent's update, on open
// ============================================================

/**
 * roci_version_status_changes_html()
 *
 * Internal. The remote entries after the installed version up to the latest,
 * newest first; on any failure the summary and the repo link.
 *
 * @return string
 */
function roci_version_status_changes_html() {
    $p    = roci_version_status_parent();
    $link = '<p><a href="' . esc_url( roci_version_status_changelog_repo_url() ) . '" rel="noopener noreferrer">' . esc_html__( 'Read CHANGELOG.md on GitHub', 'rocinante' ) . '</a></p>';

    if ( ! $p['update'] ) {
        return '<p>' . esc_html__( 'The parent theme is up to date.', 'rocinante' ) . '</p>';
    }

    /* translators: 1: installed version, 2: latest version. */
    $summary = '<p>' . esc_html( sprintf( __( 'El Rocinante %1$s is installed; %2$s is available.', 'rocinante' ), $p['installed'], $p['latest'] ) ) . '</p>';
    $md      = roci_version_status_remote_markdown( $p['latest'] );

    if ( is_wp_error( $md ) ) {
        return $summary . '<p>' . esc_html__( 'The list of changes could not be loaded.', 'rocinante' ) . ' ' . esc_html( $md->get_error_message() ) . '</p>' . $link;
    }

    $entries = array_values( array_filter( roci_version_status_entries( $md ), function ( $e ) use ( $p ) {
        return version_compare( $e['version'], $p['installed'], '>' ) && version_compare( $e['version'], $p['latest'], '<=' );
    } ) );

    if ( ! $entries ) {
        return $summary . $link;
    }

    return $summary . roci_version_status_entries_html( $entries ) . $link;
}

/**
 * roci_version_status_changes_ajax()
 *
 * admin-ajax roci_version_changes: nonce roci_version_changes +
 * manage_options, then the HTML above as { html }.
 */
function roci_version_status_changes_ajax() {
    if ( ! check_ajax_referer( 'roci_version_changes', 'nonce', false ) || ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => __( 'Not allowed.', 'rocinante' ) ), 403 );
    }

    wp_send_json_success( array( 'html' => roci_version_status_changes_html() ) );
}
add_action( 'wp_ajax_roci_version_changes', 'roci_version_status_changes_ajax' );
