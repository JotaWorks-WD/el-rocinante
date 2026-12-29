<?php
/**
 * 404 Decisions — To check, Redirected or Okay (roci-404-log, 8.45.0)
 *
 * PART OF THE 404 LOG MODULE: required by inc/404-log/404-log.php, so it runs
 * only when the child declares add_theme_support( 'roci-404-log' ).
 *
 * Every row of the log is in one of three states, worked out on reading
 * (roci_404_classify()), in this order:
 *   redirected  a rule of roci_redirects covers it. Nothing is stored here, so
 *               deleting the redirect brings the address back.
 *   check       a page of this site links to it (inc/404-log/link-check.php),
 *               or that could not be checked. This beats a mark and a rule.
 *   okay        someone marked it, or a rule covers it.
 *   check       everything else.
 *
 * WHAT IS STORED. Table {prefix}roci_404_okay: one row per ADDRESS marked as
 * okay (address, when, by whom). It is not part of the log, so neither the
 * log's retention nor a cache purge touches it: a mark lasts until it is
 * undone, or the address gets a redirect. Option roci_404_rules (autoload
 * off): id => array( type, value, created, user ).
 *
 * AN ADDRESS is a path without its query string, compared like a redirect's
 * source (percent-decoded, lowercase, no trailing slash). Only the home
 * address keeps its query (/?p=123). roci_404_address().
 *
 * RULES match an address: contains | starts | ends, or "suppressed" (archives
 * the theme hides on purpose). No wildcards, no regex.
 *
 * COUNTS. roci_404_to_check_count() keeps its answer for 10 minutes for the
 * menu badge (transient roci_404_to_check). It is only a copy.
 *
 * 1.1.0 (8.46.0): a redirected row carries its redirect's id; five more
 * scanner paths are suggested. A rule already turned on is not changed.
 *
 * 1.1.1 (8.46.2): marks are written and removed 200 at a time, so a whole view
 * can be marked at once.
 *
 * File:    inc/404-log/decisions.php
 * Version: 1.1.1
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** The schema version of the two decision tables (not the log's). */
const ROCI_404_STATE_DB_VERSION = '1.0.0';

/** The most log URLs read at once, the latest first. */
const ROCI_404_ROWS_MAX = 20000;

/** The most rows one statement writes or removes. */
const ROCI_404_BATCH = 200;


// ============================================================
// TABLES
// ============================================================

/**
 * roci_404_okay_table()
 *
 * @return string
 */
function roci_404_okay_table() {
    global $wpdb;

    return $wpdb->prefix . 'roci_404_okay';
}

/**
 * roci_404_links_table()
 *
 * @return string
 */
function roci_404_links_table() {
    global $wpdb;

    return $wpdb->prefix . 'roci_404_links';
}

/**
 * roci_404_state_ready()
 *
 * Whether both tables exist at this file's version.
 *
 * @return bool
 */
function roci_404_state_ready() {
    return ROCI_404_STATE_DB_VERSION === get_option( 'roci_404_state_db_version' );
}

/**
 * roci_404_state_install()
 *
 * On admin_init, and at the start of the hourly check: creates or upgrades
 * the two tables. Separate from the log's own version, so the log never
 * pauses. The first time, the referrers already in the log are queued.
 */
function roci_404_state_install() {
    global $wpdb;

    if ( roci_404_state_ready() ) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $collate = $wpdb->get_charset_collate();
    $okay    = roci_404_okay_table();
    $links   = roci_404_links_table();
    $first   = false === get_option( 'roci_404_state_db_version' );

    dbDelta( "CREATE TABLE {$okay} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  address_key char(32) NOT NULL,
  address varchar(2000) NOT NULL DEFAULT '',
  set_at bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY address_key (address_key)
) {$collate};" );

    dbDelta( "CREATE TABLE {$links} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  address_key char(32) NOT NULL,
  page_id bigint(20) unsigned NOT NULL DEFAULT 0,
  page_path varchar(500) NOT NULL DEFAULT '',
  state varchar(10) NOT NULL DEFAULT '',
  note varchar(200) NOT NULL DEFAULT '',
  tries int(10) unsigned NOT NULL DEFAULT 0,
  due bigint(20) unsigned NOT NULL DEFAULT 0,
  checked_at bigint(20) unsigned NOT NULL DEFAULT 0,
  last_ref bigint(20) unsigned NOT NULL DEFAULT 0,
  accepted int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY address_page (address_key,page_id),
  KEY due (due)
) {$collate};" );

    // Not marked as ready unless they are there (a user without CREATE).
    foreach ( array( $okay, $links ) as $table ) {
        if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            return;
        }
    }

    update_option( 'roci_404_state_db_version', ROCI_404_STATE_DB_VERSION, false );

    if ( $first ) {
        roci_404_links_backfill();
    }
    roci_404_state_flush();
}
add_action( 'admin_init', 'roci_404_state_install', 11 );


// ============================================================
// ADDRESSES
// ============================================================

/**
 * roci_404_home_path()
 *
 * Internal. The home page's path, cleaned ("/", or "/blog" in a subfolder).
 *
 * @return string
 */
function roci_404_home_path() {
    return roci_redirect_clean_path( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
}

/**
 * roci_404_address()
 *
 * The address a logged URL counts as. Split by hand: wp_parse_url() misreads
 * a path such as /tel:80.
 *
 * @param  string $url Path + query, as logged.
 * @return array array( 'address' => shown, 'text' => compared, 'key' => md5 of text ).
 */
function roci_404_address( $url ) {
    $url   = explode( '#', (string) $url, 2 )[0];
    $parts = explode( '?', $url, 2 );
    $path  = roci_redirect_clean_path( $parts[0] );
    $query = isset( $parts[1] ) && ( '/' === $path || roci_404_home_path() === $path ) ? roci_redirect_clean_query( $parts[1] ) : '';
    $text  = roci_redirect_key( $path, $query );

    return array(
        'address' => '' !== $query ? $path . '?' . $query : $path,
        'text'    => $text,
        'key'     => md5( $text ),
    );
}


// ============================================================
// OKAY MARKS
// ============================================================

/**
 * roci_404_marks()
 *
 * @return array<string, array> address_key => row.
 */
function roci_404_marks() {
    global $wpdb;

    if ( ! roci_404_state_ready() ) {
        return array();
    }

    $table = roci_404_okay_table();
    $out   = array();
    foreach ( (array) $wpdb->get_results( "SELECT address_key, address, set_at, user_id FROM {$table}", ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB
        $out[ $row['address_key'] ] = $row;
    }

    return $out;
}

/**
 * roci_404_mark_okay()
 *
 * Marks addresses as okay. The links already known for them (found, or that
 * could not be checked) are accepted, so the same page does not bring the
 * address back.
 *
 * @param  array<string, string> $addresses address_key => address.
 * @return string[] The keys marked now (not the ones already marked).
 */
function roci_404_mark_okay( $addresses ) {
    global $wpdb;

    if ( ! roci_404_state_ready() ) {
        return array();
    }

    $table = roci_404_okay_table();
    $links = roci_404_links_table();
    $marks = roci_404_marks();
    $user  = get_current_user_id();
    $now   = time();
    $new   = array();

    foreach ( array_chunk( $addresses, ROCI_404_BATCH, true ) as $some ) {
        $add  = array_diff_key( $some, $marks );
        $done = array_intersect_key( $some, $marks );

        $values = array();
        foreach ( $add as $key => $address ) {
            $values[] = $wpdb->prepare( '(%s, %s, %d, %d)', $key, substr( (string) $address, 0, 2000 ), $now, $user );
        }
        if ( $values && $wpdb->query( "INSERT INTO {$table} (address_key, address, set_at, user_id) VALUES " . implode( ', ', $values ) ) ) { // phpcs:ignore WordPress.DB
            $done += $add;
            $new  += $add;
        } else {
            // One of them was refused (marked by someone else just now): each on its own.
            foreach ( $add as $key => $address ) {
                if ( $wpdb->insert( $table, array( 'address_key' => $key, 'address' => substr( (string) $address, 0, 2000 ), 'set_at' => $now, 'user_id' => $user ) ) ) { // phpcs:ignore WordPress.DB
                    $done[ $key ] = $address;
                    $new[ $key ]  = $address;
                }
            }
        }
        if ( ! $done ) {
            continue;
        }

        $where = $wpdb->prepare( 'address_key IN (' . implode( ',', array_fill( 0, count( $done ), '%s' ) ) . ") AND accepted = 0 AND state IN ('found', 'failed')", array_map( 'strval', array_keys( $done ) ) ); // phpcs:ignore WordPress.DB
        $again = $wpdb->get_col( "SELECT DISTINCT address_key FROM {$links} WHERE {$where}" ); // phpcs:ignore WordPress.DB
        if ( $again ) {
            $wpdb->query( "UPDATE {$links} SET accepted = 1, due = 0 WHERE {$where}" ); // phpcs:ignore WordPress.DB
            $new += array_intersect_key( $done, array_flip( $again ) );
        }
    }

    roci_404_state_flush();

    return array_map( 'strval', array_keys( $new ) );
}

/**
 * roci_404_unmark()
 *
 * Takes the mark off addresses, and forgets that their links were accepted.
 *
 * @param  string[] $keys
 * @return int Marks removed.
 */
function roci_404_unmark( $keys ) {
    global $wpdb;

    if ( ! roci_404_state_ready() ) {
        return 0;
    }

    $okay  = roci_404_okay_table();
    $links = roci_404_links_table();
    $n     = 0;
    foreach ( array_chunk( array_map( 'strval', (array) $keys ), ROCI_404_BATCH ) as $some ) {
        $in = $wpdb->prepare( implode( ',', array_fill( 0, count( $some ), '%s' ) ), $some ); // phpcs:ignore WordPress.DB
        $n += (int) $wpdb->query( "DELETE FROM {$okay} WHERE address_key IN ({$in})" ); // phpcs:ignore WordPress.DB
        $wpdb->query( "UPDATE {$links} SET accepted = 0 WHERE address_key IN ({$in})" ); // phpcs:ignore WordPress.DB
    }

    roci_404_state_flush();

    return $n;
}

/**
 * roci_404_on_redirect()
 *
 * Called by roci_redirect_add(): an address that gets a redirect loses its
 * okay mark, so it comes back to To check if the redirect is deleted. A rule
 * for one query string leaves the mark alone.
 *
 * @param string $path
 * @param string $query
 */
function roci_404_on_redirect( $path, $query ) {
    if ( '' === $query ) {
        roci_404_unmark( array( roci_404_address( $path )['key'] ) );
    }
    roci_404_state_flush();
}


// ============================================================
// RULES
// ============================================================

/**
 * roci_404_rules()
 *
 * @return array<string, array> id => type, value, created, user.
 */
function roci_404_rules() {
    $rules = get_option( 'roci_404_rules', array() );

    return is_array( $rules ) ? $rules : array();
}

/**
 * roci_404_rule_types()
 *
 * @return array<string, string> type => label.
 */
function roci_404_rule_types() {
    return array(
        'contains' => __( 'contains', 'rocinante' ),
        'starts'   => __( 'starts with', 'rocinante' ),
        'ends'     => __( 'ends with', 'rocinante' ),
    );
}

/**
 * roci_404_rule_label()
 *
 * @param  array $rule
 * @return string Plain text, e.g. "contains /tel:".
 */
function roci_404_rule_label( $rule ) {
    if ( 'suppressed' === $rule['type'] ) {
        return __( 'archives the theme hides on purpose', 'rocinante' );
    }

    $types = roci_404_rule_types();

    return ( isset( $types[ $rule['type'] ] ) ? $types[ $rule['type'] ] : $rule['type'] ) . ' ' . $rule['value'];
}

/**
 * roci_404_rule_matches()
 *
 * @param  array  $rule
 * @param  string $text roci_404_address()['text'].
 * @param  string $kind '404' | 'suppressed'.
 * @return bool
 */
function roci_404_rule_matches( $rule, $text, $kind = '404' ) {
    if ( 'suppressed' === $rule['type'] ) {
        return 'suppressed' === $kind;
    }

    $value = (string) $rule['value'];
    if ( '' === $value ) {
        return false;
    }
    if ( 'starts' === $rule['type'] ) {
        return 0 === strpos( $text, $value );
    }
    if ( 'ends' === $rule['type'] ) {
        return substr( $text, -strlen( $value ) ) === $value;
    }

    return false !== strpos( $text, $value );
}

/**
 * roci_404_rule_normalize()
 *
 * A rule as typed → its stored form, after the checks: a known type, at
 * least 3 characters besides slashes, and no published page covered.
 *
 * @param  string $type
 * @param  string $value
 * @return array|WP_Error array( 'type', 'value' ).
 */
function roci_404_rule_normalize( $type, $value ) {
    if ( 'suppressed' === $type ) {
        return array( 'type' => 'suppressed', 'value' => '' );
    }
    if ( ! isset( roci_404_rule_types()[ $type ] ) ) {
        return new WP_Error( 'roci_404_rule_type', __( 'Choose contains, starts with or ends with.', 'rocinante' ) );
    }

    $value = strtolower( rawurldecode( trim( (string) $value ) ) );
    $value = preg_replace( '/[\x00-\x1F\x7F]/', '', $value );
    if ( 'starts' === $type && '' !== $value ) {
        $value = '/' . ltrim( $value, '/' );
    }
    if ( strlen( str_replace( '/', '', $value ) ) < 3 ) {
        return new WP_Error( 'roci_404_rule_short', __( 'Use at least 3 characters, so the rule does not cover too much.', 'rocinante' ) );
    }

    $rule = array( 'type' => $type, 'value' => substr( $value, 0, 200 ) );
    $page = roci_404_rule_page( $rule );
    if ( '' !== $page ) {
        /* translators: %s: a page's address. */
        return new WP_Error( 'roci_404_rule_page', sprintf( __( 'That would also cover your own page %s. Make it narrower.', 'rocinante' ), $page ) );
    }

    return $rule;
}

/**
 * roci_404_rule_page()
 *
 * Internal. The first published page or post a rule would cover, tested with
 * and without its trailing slash; '' for none.
 *
 * @param  array $rule
 * @return string Its path.
 */
function roci_404_rule_page( $rule ) {
    $covers = function ( $path ) use ( $rule ) {
        $text = roci_404_address( $path )['text'];

        return roci_404_rule_matches( $rule, $text ) || roci_404_rule_matches( $rule, rtrim( $text, '/' ) . '/' );
    };

    if ( $covers( roci_404_home_path() ) ) {
        return roci_404_home_path();
    }

    $types = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
    $page  = 1;

    do {
        $posts = get_posts( array(
            'post_type'              => $types,
            'post_status'            => 'publish',
            'posts_per_page'         => 500,
            'paged'                  => $page++,
            'orderby'                => 'ID',
            'order'                  => 'ASC',
            'update_post_meta_cache' => false,
        ) );
        foreach ( $posts as $post ) {
            $path = (string) wp_parse_url( (string) get_permalink( $post ), PHP_URL_PATH );
            if ( '' !== $path && $covers( $path ) ) {
                return $path;
            }
        }
    } while ( 500 === count( $posts ) );

    return '';
}

/**
 * roci_404_rule_add()
 *
 * @param  string $type
 * @param  string $value
 * @return string|WP_Error The rule's id. Adding a rule twice is harmless.
 */
function roci_404_rule_add( $type, $value = '' ) {
    $rule = roci_404_rule_normalize( $type, $value );
    if ( is_wp_error( $rule ) ) {
        return $rule;
    }

    $id    = roci_404_rule_id( $rule );
    $rules = roci_404_rules();
    if ( ! isset( $rules[ $id ] ) ) {
        $rules[ $id ] = $rule + array( 'created' => time(), 'user' => get_current_user_id() );
        update_option( 'roci_404_rules', $rules, false );
        roci_404_state_flush();
    }

    return $id;
}

/**
 * roci_404_rule_id()
 *
 * Internal.
 *
 * @param  array $rule
 * @return string
 */
function roci_404_rule_id( $rule ) {
    return substr( md5( $rule['type'] . '|' . $rule['value'] ), 0, 12 );
}

/**
 * roci_404_rule_delete()
 *
 * @param  string $id
 * @return bool
 */
function roci_404_rule_delete( $id ) {
    $rules = roci_404_rules();
    if ( ! isset( $rules[ $id ] ) ) {
        return false;
    }

    unset( $rules[ $id ] );
    update_option( 'roci_404_rules', $rules, false );
    roci_404_state_flush();

    return true;
}

/**
 * roci_404_suggested_rules()
 *
 * Rules on offer, off until someone turns them on. Filter
 * roci_404_suggested_rules.
 *
 * @return array<string, array> key => label, rules (each type, value).
 */
function roci_404_suggested_rules() {
    $contains = function ( $v ) {
        return array( 'type' => 'contains', 'value' => $v );
    };
    $ends = function ( $v ) {
        return array( 'type' => 'ends', 'value' => $v );
    };

    return (array) apply_filters( 'roci_404_suggested_rules', array(
        'links'      => array( 'label' => __( 'Phone and email links read as pages (tel: and mailto:)', 'rocinante' ), 'rules' => array( $contains( '/tel:' ), $contains( '/mailto:' ) ) ),
        'maps'       => array( 'label' => __( 'Developer files (.map)', 'rocinante' ), 'rules' => array( $ends( '.map' ) ) ),
        'well-known' => array( 'label' => __( 'Automatic checks by browsers and services (/.well-known/)', 'rocinante' ), 'rules' => array( array( 'type' => 'starts', 'value' => '/.well-known/' ) ) ),
        'scanners'   => array( 'label' => __( 'Common scanner paths (env.js, env.json, config.js, config.json, runtime-config.js, asset-manifest.json, firebase-config.json, magento_version, login.aspx)', 'rocinante' ), 'rules' => array( $ends( '/env.js' ), $ends( '/config.json' ), $ends( '/magento_version' ), $ends( '/login.aspx' ), $ends( '/config.js' ), $ends( '/runtime-config.js' ), $ends( '/asset-manifest.json' ), $ends( '/env.json' ), $ends( '/firebase-config.json' ) ) ),
        'suppressed' => array( 'label' => __( 'Archives the theme hides on purpose (Suppressed)', 'rocinante' ), 'rules' => array( array( 'type' => 'suppressed', 'value' => '' ) ) ),
    ) );
}

/**
 * roci_404_rule_guess()
 *
 * The rule "Always okay addresses like this" starts from.
 *
 * @param  string $url
 * @return array array( 'type', 'value' ).
 */
function roci_404_rule_guess( $url ) {
    $text = roci_404_address( $url )['text'];

    foreach ( roci_404_suggested_rules() as $set ) {
        foreach ( $set['rules'] as $rule ) {
            if ( 'suppressed' !== $rule['type'] && roci_404_rule_matches( $rule, $text ) ) {
                return $rule;
            }
        }
    }

    $last = '/' . basename( $text );
    if ( false !== strpos( $last, '.' ) ) {
        return array( 'type' => 'ends', 'value' => $last );
    }

    $first = explode( '/', ltrim( $text, '/' ) );

    return array( 'type' => 'starts', 'value' => '/' . $first[0] . ( count( $first ) > 1 ? '/' : '' ) );
}


// ============================================================
// THE STATE OF EACH ROW
// ============================================================

/**
 * roci_404_context()
 *
 * Internal. Everything roci_404_classify() needs, read once.
 *
 * @return array redirects, redirect_keys, rules, marks, links.
 */
function roci_404_context() {
    global $wpdb;

    $redirects = roci_redirects();
    $links     = array();

    if ( roci_404_state_ready() ) {
        $table = roci_404_links_table();
        // 'found' sorts after 'failed', so DESC puts the proven links first.
        foreach ( (array) $wpdb->get_results( "SELECT address_key, page_path, state, note FROM {$table} WHERE accepted = 0 AND state IN ('found', 'failed') ORDER BY state DESC, id ASC", ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB
            $links[ $row['address_key'] ][] = $row;
        }
    }

    return array(
        'redirects'     => $redirects,
        'redirect_keys' => roci_redirect_keys( $redirects ),
        'rules'         => roci_404_rules(),
        'marks'         => roci_404_marks(),
        'links'         => $links,
    );
}

/**
 * roci_404_classify()
 *
 * @param  string $url  As logged.
 * @param  string $kind '404' | 'suppressed'.
 * @param  array  $ctx  roci_404_context().
 * @return array status (check | redirected | okay), address, key, target,
 *               redirect (its id or ''), marked (bool), rule (id or ''), links (rows), back (bool: it
 *               was okay until a link brought it back).
 */
function roci_404_classify( $url, $kind, $ctx ) {
    $a   = roci_404_address( $url );
    $out = array( 'status' => 'check', 'address' => $a['address'], 'key' => $a['key'], 'target' => '', 'redirect' => '', 'marked' => isset( $ctx['marks'][ $a['key'] ] ), 'rule' => '', 'links' => array(), 'back' => false );

    $id = roci_redirect_match( $url, $ctx['redirects'], $ctx['redirect_keys'] );
    if ( null !== $id ) {
        $out['status']   = 'redirected';
        $out['redirect'] = $id;
        $out['target']   = (string) $ctx['redirects'][ $id ]['target'];

        return $out;
    }

    foreach ( $ctx['rules'] as $rule_id => $rule ) {
        if ( roci_404_rule_matches( $rule, $a['text'], $kind ) ) {
            $out['rule'] = (string) $rule_id;
            break;
        }
    }

    $okay = $out['marked'] || '' !== $out['rule'];

    if ( isset( $ctx['links'][ $a['key'] ] ) ) {
        $out['links'] = $ctx['links'][ $a['key'] ];
        $out['back']  = $okay;
    } elseif ( $okay ) {
        $out['status'] = 'okay';
    }

    return $out;
}

/**
 * roci_404_rows()
 *
 * The log's URLs for a date range and kind, each with its state. Read once
 * per request for the same filters.
 *
 * @param  array $f     from, to (Y-m-d or ''), kind ('' | '404' | 'suppressed').
 * @param  bool  $flush Internal: forget what was read.
 * @return array[] url_hash, url, kind, hits, first_seen, last_seen + roci_404_classify().
 */
function roci_404_rows( $f = array(), $flush = false ) {
    global $wpdb;
    static $memo = array();

    if ( $flush ) {
        $memo = array();
        return array();
    }

    $f  = array_merge( array( 'from' => '', 'to' => '', 'kind' => '' ), $f );
    $id = $f['from'] . '|' . $f['to'] . '|' . $f['kind'];

    if ( isset( $memo[ $id ] ) ) {
        return $memo[ $id ];
    }
    if ( ROCI_404_LOG_DB_VERSION !== get_option( 'roci_404_log_db_version' ) ) {
        return array();
    }

    $table = roci_404_log_table();
    $where = 'WHERE 1=1';
    if ( '' !== $f['from'] ) {
        $where .= $wpdb->prepare( ' AND day >= %s', $f['from'] );
    }
    if ( '' !== $f['to'] ) {
        $where .= $wpdb->prepare( ' AND day <= %s', $f['to'] );
    }
    if ( '' !== $f['kind'] ) {
        $where .= $wpdb->prepare( ' AND kind = %s', $f['kind'] );
    }

    $rows = $wpdb->get_results( "SELECT url_hash, MAX(url) AS url, MAX(kind) AS kind, SUM(hits) AS hits, MIN(first_seen) AS first_seen, MAX(last_seen) AS last_seen FROM {$table} {$where} GROUP BY url_hash ORDER BY MAX(last_seen) DESC LIMIT " . ROCI_404_ROWS_MAX, ARRAY_A ); // phpcs:ignore WordPress.DB
    $ctx  = roci_404_context();
    $out  = array();
    $seen = array();

    foreach ( (array) $rows as $row ) {
        $row                 = $row + roci_404_classify( $row['url'], $row['kind'], $ctx );
        $seen[ $row['key'] ] = true;
        $out[]               = $row;
    }

    // Marked addresses the log no longer holds: still listed under Okay, so
    // they can be undone.
    if ( '||' === $id ) {
        foreach ( $ctx['marks'] as $key => $mark ) {
            if ( isset( $seen[ $key ] ) ) {
                continue;
            }
            $state = roci_404_classify( $mark['address'], '404', $ctx );
            if ( 'okay' === $state['status'] ) {
                $out[] = array( 'url_hash' => (string) $key, 'url' => $mark['address'], 'kind' => '404', 'hits' => 0, 'first_seen' => '', 'last_seen' => '' ) + $state;
            }
        }
    }

    $memo[ $id ] = $out;

    return $out;
}

/**
 * roci_404_counts()
 *
 * @param  array $f See roci_404_rows().
 * @return array<string, int> check, redirected, okay, all.
 */
function roci_404_counts( $f = array() ) {
    $n = array( 'check' => 0, 'redirected' => 0, 'okay' => 0, 'all' => 0 );

    foreach ( roci_404_rows( $f ) as $row ) {
        $n[ $row['status'] ]++;
        $n['all']++;
    }

    return $n;
}

/**
 * roci_404_sort()
 *
 * Orders rows: first the ones a page of this site links to, then the ones
 * that came back because a page could not be checked, then by the column.
 *
 * @param  array[] $rows
 * @param  string  $by    hits | last_seen.
 * @param  string  $order ASC | DESC.
 * @return array[]
 */
function roci_404_sort( $rows, $by = 'hits', $order = 'DESC' ) {
    $rank = function ( $r ) {
        if ( 'check' !== $r['status'] || ! $r['links'] ) {
            return 2;
        }
        if ( 'found' === $r['links'][0]['state'] ) {
            return 0;
        }

        return $r['back'] ? 1 : 2;
    };

    usort( $rows, function ( $a, $b ) use ( $rank, $by, $order ) {
        $c = $rank( $a ) <=> $rank( $b );
        if ( 0 !== $c ) {
            return $c;
        }
        $c = 'last_seen' === $by ? strcmp( $a['last_seen'], $b['last_seen'] ) : (int) $a['hits'] <=> (int) $b['hits'];
        $c = 'ASC' === $order ? $c : -$c;

        return 0 !== $c ? $c : strcmp( $a['url_hash'], $b['url_hash'] );
    } );

    return $rows;
}

/**
 * roci_404_to_check()
 *
 * The rows to check in the whole log, the most important first.
 *
 * @return array[]
 */
function roci_404_to_check() {
    return roci_404_sort( array_values( array_filter( roci_404_rows(), function ( $r ) {
        return 'check' === $r['status'];
    } ) ) );
}

/**
 * roci_404_to_check_count()
 *
 * @param  bool $fresh Count now instead of using the 10-minute copy.
 * @return int
 */
function roci_404_to_check_count( $fresh = false ) {
    $kept = $fresh ? false : get_transient( 'roci_404_to_check' );
    if ( false !== $kept ) {
        return (int) $kept;
    }

    $n = roci_404_counts()['check'];
    set_transient( 'roci_404_to_check', $n, 10 * MINUTE_IN_SECONDS );

    return $n;
}

/**
 * roci_404_state_flush()
 *
 * After any change to a mark, a rule, a redirect, a link or the log.
 */
function roci_404_state_flush() {
    roci_404_rows( array(), true );
    delete_transient( 'roci_404_to_check' );
}

/**
 * roci_404_referrer_real()
 *
 * Whether a referrer is a web address (or an app's), not made-up text such as
 * "ghost-rider".
 *
 * @param  string $referrer
 * @return bool
 */
function roci_404_referrer_real( $referrer ) {
    if ( preg_match( '#^(android|ios)-app://[a-z0-9.]+#i', (string) $referrer ) ) {
        return true;
    }
    if ( ! preg_match( '#^https?://#i', (string) $referrer ) ) {
        return false;
    }

    $host = strtolower( (string) wp_parse_url( (string) $referrer, PHP_URL_HOST ) );

    return roci_redirect_site_host() === preg_replace( '/^www\./', '', $host )
        || (bool) preg_match( '/^([a-z0-9_]([a-z0-9_-]*[a-z0-9])?\.)+[a-z0-9-]{2,}$/', $host )
        || false !== filter_var( trim( $host, '[]' ), FILTER_VALIDATE_IP );
}
