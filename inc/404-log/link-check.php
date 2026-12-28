<?php
/**
 * 404 Link Check — does a page of this site really link there? (roci-404-log, 8.45.0)
 *
 * PART OF THE 404 LOG MODULE: required by inc/404-log/404-log.php.
 *
 * A referrer proves nothing: bots often send the site's own address. So when
 * a missing address is asked for with one of this site's published pages as
 * the referrer, the pair (address, page) goes on a list, and an hourly cron
 * event reads the page and looks for the link. A visitor's request only adds
 * the pair; it never reads a page.
 *
 * READING A PAGE. First its own content, inside WordPress: a link found there
 * is proof enough, with no web request. Not finding it there proves nothing,
 * because menus, footers and the pages' own fields are outside the content.
 * So then the page is asked for over the web, as a visitor.
 *
 * ⚠ THE ANSWER HAS TO PROVE IT IS THAT PAGE. A host's bot check can answer
 *   instead, with a page that looks fine. The request carries a signed code,
 *   valid 5 minutes, and WordPress answers it with a second signed code in the
 *   X-Roci-Page header (roci_404_page_answer()). Without that header, a 200
 *   and a closing </html>, the result is "couldn't check", never "no link".
 *
 * RESULTS (table {prefix}roci_404_links, state):
 *   found   the page links to it: the address comes back to To check
 *   none    read in full, no such link
 *   failed  could not be read after 4 tries (at once, then 1, 6 and 24 hours
 *           apart): it comes back too, "Couldn't check /about/"
 *   ''      not checked yet
 *
 * LIMITS. 10 pages an hour (roci_404_log_pages_per_hour), each read once for
 * every address waiting on it; at most 500 pairs waiting. A pair is checked
 * once: again only after the page has been edited, and never once someone
 * marked the address as okay knowing about that page. Links added by
 * JavaScript are not seen.
 *
 * File:    inc/404-log/link-check.php
 * Version: 1.0.0
 * Updated: 2026-12-28
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** The most pairs waiting to be checked. */
const ROCI_404_LINKS_MAX = 500;

/** Hours to wait after the 1st, 2nd and 3rd failed try. After the 4th: failed. */
const ROCI_404_LINKS_WAIT = array( 1, 6, 24 );


// ============================================================
// THE LIST
// ============================================================

/**
 * roci_404_own_page()
 *
 * The published page of this site a referrer names.
 *
 * @param  string $referrer
 * @return array|null array( 'id' => post ID (0 = a home page that lists posts), 'path' ).
 */
function roci_404_own_page( $referrer ) {
    $parts = wp_parse_url( (string) $referrer );

    if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
        return null;
    }
    if ( roci_redirect_site_host() !== strtolower( preg_replace( '/^www\./i', '', $parts['host'] ) ) ) {
        return null;
    }

    $path = isset( $parts['path'] ) ? $parts['path'] : '/';

    if ( roci_redirect_clean_path( $path ) === roci_404_home_path() ) {
        $id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;

        return array( 'id' => $id, 'path' => (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
    }

    $id = (int) url_to_postid( roci_redirect_origin() . $path );

    return roci_404_page_readable( $id ) ? array( 'id' => $id, 'path' => (string) wp_parse_url( get_permalink( $id ), PHP_URL_PATH ) ) : null;
}

/**
 * roci_404_page_readable()
 *
 * Internal. Whether a visitor can open this page: published, no password.
 *
 * @param  int $id 0 = a home page that lists posts.
 * @return bool
 */
function roci_404_page_readable( $id ) {
    if ( 0 === $id ) {
        return false;
    }

    $post = get_post( $id );

    return $post && 'publish' === $post->post_status && 'attachment' !== $post->post_type && '' === (string) $post->post_password;
}

/**
 * roci_404_link_seen()
 *
 * Called by the logger: puts (address, page) on the list when the referrer is
 * a page of this site.
 *
 * @param string $url      The missing URL, as logged.
 * @param string $referrer As logged.
 */
function roci_404_link_seen( $url, $referrer ) {
    global $wpdb;

    if ( '' === $referrer || ! roci_404_state_ready() ) {
        return;
    }

    $page = roci_404_own_page( $referrer );
    $key  = roci_404_address( $url )['key'];

    if ( null === $page || roci_404_address( $page['path'] )['key'] === $key ) {
        return;
    }

    $table = roci_404_links_table();
    $row   = $wpdb->get_row( $wpdb->prepare( "SELECT id, due, checked_at, accepted FROM {$table} WHERE address_key = %s AND page_id = %d", $key, $page['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB
    $now   = time();

    if ( is_array( $row ) ) {
        $set  = array( 'last_ref' => $now );
        $post = $page['id'] ? get_post( $page['id'] ) : null;
        if ( ! (int) $row['due'] && ! (int) $row['accepted'] && $post && strtotime( $post->post_modified_gmt . ' UTC' ) > (int) $row['checked_at'] ) {
            $set += array( 'due' => $now, 'tries' => 0 );
        }
        $wpdb->update( $table, $set, array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB

        return;
    }

    if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE due > 0" ) >= ROCI_404_LINKS_MAX ) { // phpcs:ignore WordPress.DB
        return;
    }

    $quiet = $wpdb->suppress_errors( true ); // Two hits at once: the unique key refuses the second.
    $wpdb->insert( $table, array( 'address_key' => $key, 'page_id' => $page['id'], 'page_path' => substr( $page['path'], 0, 500 ), 'due' => $now, 'last_ref' => $now ) ); // phpcs:ignore WordPress.DB
    $wpdb->suppress_errors( $quiet );
}

/**
 * roci_404_links_backfill()
 *
 * Internal. Once, when the tables are made: the referrers already in the log.
 */
function roci_404_links_backfill() {
    global $wpdb;

    if ( ROCI_404_LOG_DB_VERSION !== get_option( 'roci_404_log_db_version' ) ) {
        return;
    }

    $table = roci_404_log_table();
    $rows  = $wpdb->get_results( $wpdb->prepare( "SELECT url, referrer, MAX(last_seen) AS seen FROM {$table} WHERE referrer LIKE %s GROUP BY url, referrer ORDER BY seen DESC LIMIT %d", '%' . $wpdb->esc_like( roci_redirect_site_host() ) . '%', ROCI_404_LINKS_MAX ), ARRAY_A ); // phpcs:ignore WordPress.DB

    foreach ( (array) $rows as $row ) {
        roci_404_link_seen( $row['url'], $row['referrer'] );
    }
}


// ============================================================
// THE PROOF
// ============================================================

/**
 * roci_404_page_code()
 *
 * Internal. The signed code for one page and one expiry time.
 *
 * @param  string $what 'ask' | 'answer'.
 * @param  int    $id
 * @param  int    $exp
 * @return string
 */
function roci_404_page_code( $what, $id, $exp ) {
    return substr( hash_hmac( 'sha256', 'roci-page|' . $what . '|' . (int) $id . '|' . (int) $exp, wp_salt( 'nonce' ) ), 0, 32 );
}

/**
 * roci_404_page_answer()
 *
 * On template_redirect, for this site's own check only (?roci_page_check=, a
 * signed code valid 5 minutes): answers with the proof header and keeps the
 * page out of the page cache. Any other request passes untouched.
 */
function roci_404_page_answer() {
    if ( ! isset( $_GET['roci_page_check'] ) || ! is_string( $_GET['roci_page_check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- a signed code, no action.
        return;
    }
    if ( ! preg_match( '/^(\d{10,12})-([a-f0-9]{32})$/', wp_unslash( $_GET['roci_page_check'] ), $m ) || headers_sent() ) { // phpcs:ignore WordPress.Security
        return;
    }

    $exp = (int) $m[1];
    if ( is_404() || $exp < time() ) {
        return;
    }

    // From the address, not the query: a shop page is a post type archive to WordPress.
    $uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only looked up.
    $page = roci_404_own_page( roci_redirect_origin() . '/' . ltrim( explode( '?', $uri, 2 )[0], '/' ) );
    if ( null === $page || ! hash_equals( roci_404_page_code( 'ask', $page['id'], $exp ), $m[2] ) ) {
        return;
    }
    $id = $page['id'];

    if ( ! defined( 'DONOTCACHEPAGE' ) ) {
        define( 'DONOTCACHEPAGE', true );
    }
    nocache_headers();
    header( 'X-Roci-Page: ' . roci_404_page_code( 'answer', $id, $exp ) );
}
add_action( 'template_redirect', 'roci_404_page_answer', 2 );


// ============================================================
// READING A PAGE
// ============================================================

/**
 * roci_404_page_read()
 *
 * One of this site's pages over the web, as a visitor. Only a page that
 * proves it is the one asked for counts.
 *
 * @param  int $id 0 = a home page that lists posts.
 * @return array<string, true>|WP_Error The keys of the addresses it links to.
 */
function roci_404_page_read( $id ) {
    if ( ! class_exists( 'DOMDocument' ) ) {
        return new WP_Error( 'roci_404_dom', __( 'the server cannot read HTML (PHP’s DOM extension is missing)', 'rocinante' ) );
    }

    $url = $id ? (string) get_permalink( $id ) : home_url( '/' );
    $exp = time() + 5 * MINUTE_IN_SECONDS;
    $res = wp_remote_get( add_query_arg( 'roci_page_check', $exp . '-' . roci_404_page_code( 'ask', $id, $exp ), $url ), array(
        'timeout'             => 10,
        'redirection'         => 0,
        'limit_response_size' => 3 * 1024 * 1024,
        'sslverify'           => apply_filters( 'https_local_ssl_verify', false ),
        'headers'             => array( 'Accept' => 'text/html' ),
    ) );

    if ( is_wp_error( $res ) ) {
        return new WP_Error( 'roci_404_request', __( 'the page did not answer', 'rocinante' ) );
    }

    $code  = (int) wp_remote_retrieve_response_code( $res );
    $body  = (string) wp_remote_retrieve_body( $res );
    $proof = wp_remote_retrieve_header( $res, 'x-roci-page' );
    $proof = is_array( $proof ) ? (string) end( $proof ) : (string) $proof;

    if ( ! hash_equals( roci_404_page_code( 'answer', $id, $exp ), $proof ) ) {
        if ( preg_match( '/request is being verified|one moment, please|just a moment|checking your browser/i', substr( $body, 0, 20000 ) ) ) {
            return new WP_Error( 'roci_404_bot_check', __( 'a bot check answered instead', 'rocinante' ) );
        }

        /* translators: %d: an HTTP status code. */
        return new WP_Error( 'roci_404_other', sprintf( __( 'something else answered, with code %d', 'rocinante' ), $code ) );
    }
    if ( 200 !== $code ) {
        /* translators: %d: an HTTP status code. */
        return new WP_Error( 'roci_404_code', sprintf( __( 'the page answered with code %d', 'rocinante' ), $code ) );
    }
    if ( false === stripos( $body, '</html>' ) ) {
        return new WP_Error( 'roci_404_cut', __( 'the page came back incomplete', 'rocinante' ) );
    }

    return roci_404_html_links( $body, (string) wp_parse_url( $url, PHP_URL_PATH ) );
}

/**
 * roci_404_html_links()
 *
 * Every address of this site that some HTML links to or loads (href, src,
 * data-src, srcset).
 *
 * @param  string $html
 * @param  string $base The page's path, for relative links.
 * @return array<string, true> address keys.
 */
function roci_404_html_links( $html, $base ) {
    if ( '' === trim( $html ) || ! class_exists( 'DOMDocument' ) ) {
        return array();
    }

    $before = libxml_use_internal_errors( true );
    $doc    = new DOMDocument();
    $doc->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NONET );
    libxml_clear_errors();
    libxml_use_internal_errors( $before );

    $keys = array();
    foreach ( ( new DOMXPath( $doc ) )->query( '//@href | //@src | //@data-src | //@srcset' ) as $attr ) {
        $values = 'srcset' === $attr->nodeName ? preg_split( '/\s+[\d.]+[wx]\s*(?:,\s*|$)|,\s+/', trim( $attr->nodeValue ) ) : array( $attr->nodeValue );
        foreach ( $values as $value ) {
            $url = roci_404_resolve( $value, $base );
            if ( '' !== $url ) {
                $keys[ roci_404_address( $url )['key'] ] = true;
            }
        }
    }

    return $keys;
}

/**
 * roci_404_resolve()
 *
 * A link as a browser follows it → path + query on this site; '' for another
 * site, a tel: / mailto: / javascript: link, or an anchor.
 *
 * @param  string $link
 * @param  string $base The page's path.
 * @return string
 */
function roci_404_resolve( $link, $base ) {
    $link = preg_replace( '/[\t\r\n]/', '', trim( (string) $link ) );
    $link = explode( '#', $link, 2 )[0];

    if ( '' === $link ) {
        return '';
    }

    if ( preg_match( '#^(?:https?:)?//([^/?]*)(.*)$#is', $link, $m ) ) {
        $host = strtolower( preg_replace( array( '/^.*@/', '/:\d+$/', '/^www\./i' ), '', $m[1] ) );
        if ( roci_redirect_site_host() !== $host ) {
            return '';
        }

        return '' === $m[2] || '?' === $m[2][0] ? '/' . $m[2] : $m[2];
    }
    if ( preg_match( '/^[a-z][a-z0-9+.\-]*:/i', $link ) ) {
        return '';
    }

    $base = '' !== $base ? $base : '/';
    if ( '/' === $link[0] ) {
        $path = $link;
    } elseif ( '?' === $link[0] ) {
        return $base . $link;
    } else {
        $path = substr( $base, 0, strrpos( $base, '/' ) + 1 ) . $link;
    }

    $parts = explode( '?', $path, 2 );
    $out   = array();
    foreach ( explode( '/', $parts[0] ) as $bit ) {
        if ( '..' === $bit ) {
            array_pop( $out );
        } elseif ( '.' !== $bit ) {
            $out[] = $bit;
        }
    }

    return '/' . ltrim( implode( '/', $out ), '/' ) . ( isset( $parts[1] ) ? '?' . $parts[1] : '' );
}


// ============================================================
// THE HOURLY CHECK
// ============================================================

/**
 * roci_404_links_schedule()
 *
 * On init: the hourly event, scheduled once.
 */
function roci_404_links_schedule() {
    if ( ! wp_next_scheduled( 'roci_404_log_check_links' ) ) {
        wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'hourly', 'roci_404_log_check_links' );
    }
}
add_action( 'init', 'roci_404_links_schedule' );

/**
 * roci_404_links_cron()
 *
 * The event: makes the tables on a site nobody logs in to, then checks.
 */
function roci_404_links_cron() {
    roci_404_state_install();
    roci_404_links_run( max( 1, (int) apply_filters( 'roci_404_log_pages_per_hour', 10 ) ) );
}
add_action( 'roci_404_log_check_links', 'roci_404_links_cron' );

/**
 * roci_404_links_run()
 *
 * Checks the pages that are due, the longest waiting first. Stops after 45
 * seconds; the rest wait for the next hour.
 *
 * @param  int $max Pages.
 * @return array pages, found, none, failed (tries that could not be made).
 */
function roci_404_links_run( $max ) {
    global $wpdb;

    $n = array( 'pages' => 0, 'found' => 0, 'none' => 0, 'failed' => 0 );
    if ( ! roci_404_state_ready() ) {
        return $n;
    }

    $table = roci_404_links_table();
    $start = time();
    $pages = $wpdb->get_col( $wpdb->prepare( "SELECT page_id FROM {$table} WHERE due > 0 AND due <= %d GROUP BY page_id ORDER BY MIN(due) ASC LIMIT %d", $start, $max ) ); // phpcs:ignore WordPress.DB

    foreach ( (array) $pages as $id ) {
        if ( time() - $start > 45 ) {
            break;
        }
        $id   = (int) $id;
        $home = 0 === $id && 'page' !== get_option( 'show_on_front' );
        if ( ! $home && ! roci_404_page_readable( $id ) ) {
            $wpdb->delete( $table, array( 'page_id' => $id, 'accepted' => 0 ) ); // phpcs:ignore WordPress.DB -- the page is gone, and its links with it.
            $wpdb->update( $table, array( 'due' => 0 ), array( 'page_id' => $id ) ); // phpcs:ignore WordPress.DB
            continue;
        }

        $n['pages']++;
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, address_key, state, tries FROM {$table} WHERE page_id = %d AND due > 0 AND due <= %d", $id, $start ), ARRAY_A ); // phpcs:ignore WordPress.DB
        $rows = roci_404_links_settle( $rows, $id ? roci_404_html_links( (string) get_post( $id )->post_content, (string) wp_parse_url( get_permalink( $id ), PHP_URL_PATH ) ) : array(), false, $n );

        if ( ! $rows ) {
            continue; // Every link was in the page's own content.
        }

        $keys = roci_404_page_read( $id );
        if ( ! is_wp_error( $keys ) ) {
            roci_404_links_settle( $rows, $keys, true, $n );
            continue;
        }

        foreach ( $rows as $row ) {
            $n['failed']++;
            $tries = (int) $row['tries'] + 1;
            $wait  = isset( ROCI_404_LINKS_WAIT[ $tries - 1 ] ) ? ROCI_404_LINKS_WAIT[ $tries - 1 ] : 0;
            $set   = array( 'tries' => $tries, 'due' => $wait ? time() + $wait * HOUR_IN_SECONDS : 0, 'note' => substr( $keys->get_error_message(), 0, 200 ) );
            if ( ! $wait ) {
                $set['checked_at'] = time();
                if ( 'found' !== $row['state'] ) { // A link seen before stays seen.
                    $set['state'] = 'failed';
                }
            }
            $wpdb->update( $table, $set, array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB
        }
    }

    roci_404_state_flush();

    return $n;
}

/**
 * roci_404_links_settle()
 *
 * Internal. Writes the result of a page that was read.
 *
 * @param  array[] $rows
 * @param  array   $keys What the page links to.
 * @param  bool    $all  Whether $keys is the whole page: only then does a
 *                       missing link mean "none".
 * @param  array   $n    Totals, by reference.
 * @return array[] The rows still open.
 */
function roci_404_links_settle( $rows, $keys, $all, &$n ) {
    global $wpdb;

    $open = array();
    foreach ( (array) $rows as $row ) {
        $found = isset( $keys[ $row['address_key'] ] );
        if ( ! $found && ! $all ) {
            $open[] = $row;
            continue;
        }
        $n[ $found ? 'found' : 'none' ]++;
        $wpdb->update( roci_404_links_table(), array( 'state' => $found ? 'found' : 'none', 'note' => '', 'tries' => 0, 'due' => 0, 'checked_at' => time() ), array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB
    }

    return $open;
}

/**
 * roci_404_links_prune()
 *
 * With the log's daily prune: pairs not asked for since the cutoff, except
 * the ones someone accepted.
 *
 * @param int $cutoff Unix time.
 */
function roci_404_links_prune( $cutoff ) {
    global $wpdb;

    if ( roci_404_state_ready() ) {
        $table = roci_404_links_table();
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE accepted = 0 AND last_ref < %d", $cutoff ) ); // phpcs:ignore WordPress.DB
    }
    roci_404_state_flush();
}
