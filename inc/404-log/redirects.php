<?php
/**
 * Redirects — send a missing URL to the right page (roci-404-log, F2b)
 *
 * PART OF THE 404 LOG MODULE: required by inc/404-log/404-log.php, so it is
 * loaded only when the child declares add_theme_support( 'roci-404-log' ).
 * Without the flag nothing here runs: no option read, no hook, no screen.
 *
 * THE STORE. One option, roci_redirects (autoload off): id => array(
 *   source   path from the domain root, normalised: leading slash, no domain,
 *            no trailing slash (except "/"), no fragment; a query string only
 *            when the rule was given one (then sorted)
 *   target   a same-site path from the domain root, or an absolute https URL
 *            on a host listed by roci_redirect_allowed_hosts (default none)
 *   type     301 (default) | 302
 *   created  time, user   who added it
 * ). The hits are not in it since 8.46.0 (inc/404-log/redirect-hits.php);
 * hits / last_hit in an older rule are left over and no longer read. Only an
 * add or a delete writes the list. Sources compare case-insensitively and percent-decoded.
 *
 * THE HANDLER, roci_redirect_handle(), on template_redirect PRIORITY 1:
 *   - after Maintenance mode (priority 0, which exits for visitors), so a
 *     site in maintenance shows the maintenance page, never a redirect;
 *   - before the 404 logger (priority 10), so a redirected URL is not logged;
 *   - archive suppression runs earlier still (pre_get_posts) — it only marks
 *     the query a 404, so a rule on a suppressed archive URL still redirects.
 * GET and HEAD only (a form POST is never turned into a GET). Exact match:
 * a rule with a query matches that query; otherwise the request's query is
 * ignored. No regex or wildcards. The request's query is not passed on.
 * Same-site targets go through wp_safe_redirect(); an off-site target only
 * while its host is still allowed. No-cache headers, so a deleted rule stops
 * at once and every hit reaches PHP to be counted. Administrators' hits and
 * the site's own check of a new address are not counted.
 *
 * SAVE GUARDS (roci_redirect_validate()): source ≠ target; one hop only (the
 * target may not be a source, the source may not be a target); the source may
 * not be "/", a WordPress URL (wp-admin, wp-login.php, wp-json) or a published
 * post / page's own address; one rule per source; off-site targets refused
 * unless allowed. An address WordPress only RESOLVES to a post whose permalink
 * is elsewhere (a bare slug, a ?p= link) is allowed since v1.1.0, with the note
 * "WordPress resolves this to {permalink}." (roci_redirect_source_note()).
 *
 * A SITE MU-PLUGIN OR PLUGIN that redirects the same URL on init,
 * parse_request or template_redirect priority 0 runs first and wins; one on
 * template_redirect after priority 1 never sees a URL this list redirects.
 * Move such rules into Insights → Redirects at the site's catch-up.
 *
 * Every add and delete purges the page cache: roci_purge_page_cache( 'redirect' ).
 *
 * 1.2.0 (8.45.0): roci_redirect_keys(), so many URLs can be matched without
 * rebuilding the index; an add or a delete tells the 404 log's states
 * (inc/404-log/decisions.php).
 *
 * 1.3.0 (8.46.0): a hit no longer saves the list; roci_redirect_validate()
 * holds the save guards, so they can run before the new address is checked.
 *
 * 1.3.1 (8.46.2): a new address that is itself redirected here is refused with
 * the address it ends at (roci_redirect_end()).
 *
 * File:    inc/404-log/redirects.php
 * Version: 1.3.1
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// THE STORE
// ============================================================

/**
 * roci_redirects()
 *
 * Every rule, id => rule (see the file header).
 *
 * @return array<string, array>
 */
function roci_redirects() {
    $rules = get_option( 'roci_redirects', array() );

    return is_array( $rules ) ? $rules : array();
}

/**
 * roci_redirects_save()
 *
 * Internal. Stores the rules (autoload off).
 *
 * @param array $rules
 */
function roci_redirects_save( $rules ) {
    update_option( 'roci_redirects', $rules, false );
}

/**
 * roci_redirect_site_host()
 *
 * Internal. The site's host, lowercase, without "www.".
 *
 * @return string
 */
function roci_redirect_site_host() {
    return strtolower( preg_replace( '/^www\./i', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
}

/**
 * roci_redirect_origin()
 *
 * Internal. The site's scheme + host (+ port), no path: the base a path from
 * the domain root goes on.
 *
 * @return string
 */
function roci_redirect_origin() {
    $site = wp_parse_url( home_url() );

    return ( isset( $site['scheme'] ) ? $site['scheme'] : 'https' ) . '://' . ( isset( $site['host'] ) ? $site['host'] : '' ) . ( isset( $site['port'] ) ? ':' . $site['port'] : '' );
}

/**
 * roci_redirect_allowed_hosts()
 *
 * Off-site hosts a target may point at: the roci_redirect_allowed_hosts
 * filter (default none), lowercased.
 *
 * @return string[]
 */
function roci_redirect_allowed_hosts() {
    $hosts = apply_filters( 'roci_redirect_allowed_hosts', array() );

    return array_values( array_filter( array_map( function ( $h ) {
        return strtolower( trim( (string) $h ) );
    }, (array) $hosts ) ) );
}

/**
 * roci_redirect_clean_path()
 *
 * Internal. A path as stored: leading slash, repeated slashes collapsed, no
 * trailing slash except "/".
 *
 * @param  string $path
 * @return string
 */
function roci_redirect_clean_path( $path ) {
    $path = '/' . ltrim( (string) $path, '/' );
    $path = preg_replace( '#/{2,}#', '/', $path );

    return '/' === $path ? '/' : rtrim( $path, '/' );
}

/**
 * roci_redirect_clean_query()
 *
 * Internal. A query string with its parameters sorted, so ?b=2&a=1 and
 * ?a=1&b=2 are the same rule; '' for none.
 *
 * @param  string $query
 * @return string
 */
function roci_redirect_clean_query( $query ) {
    $query = ltrim( (string) $query, '?' );

    if ( '' === $query ) {
        return '';
    }

    parse_str( $query, $args );
    ksort( $args );

    return http_build_query( $args );
}

/**
 * roci_redirect_key()
 *
 * Internal. The comparison key for a path (+ query): percent-decoded,
 * lowercase.
 *
 * @param  string $path  Cleaned.
 * @param  string $query Cleaned.
 * @return string
 */
function roci_redirect_key( $path, $query = '' ) {
    $key = strtolower( rawurldecode( $path ) );

    return '' !== $query ? $key . '?' . strtolower( $query ) : $key;
}

/**
 * roci_redirect_normalize_source()
 *
 * A source as typed (a path, or a full URL on this site) → its stored form.
 *
 * @param  string $input
 * @return array|WP_Error array( 'path', 'query', 'source' ) — source is the
 *                        stored string (path + "?query").
 */
function roci_redirect_normalize_source( $input ) {
    $input = trim( (string) $input );

    if ( '' === $input ) {
        return new WP_Error( 'roci_redirect_empty', __( 'Enter the old address.', 'rocinante' ) );
    }
    if ( preg_match( '/[\s\x00-\x1F\x7F]/', $input ) ) {
        return new WP_Error( 'roci_redirect_invalid', __( 'An address cannot contain spaces.', 'rocinante' ) );
    }

    $parts = wp_parse_url( $input );

    if ( false === $parts ) {
        return new WP_Error( 'roci_redirect_invalid', __( 'That old address is not valid.', 'rocinante' ) );
    }
    if ( isset( $parts['host'] ) && strtolower( preg_replace( '/^www\./i', '', $parts['host'] ) ) !== roci_redirect_site_host() ) {
        return new WP_Error( 'roci_redirect_offsite_source', __( 'The old address must be on this site.', 'rocinante' ) );
    }

    $path  = roci_redirect_clean_path( isset( $parts['path'] ) ? $parts['path'] : '/' );
    $query = roci_redirect_clean_query( isset( $parts['query'] ) ? $parts['query'] : '' );

    return array(
        'path'   => $path,
        'query'  => $query,
        'source' => '' !== $query ? $path . '?' . $query : $path,
    );
}

/**
 * roci_redirect_normalize_target()
 *
 * A target as typed → its stored form: a same-site path from the domain root
 * (a full URL on this site, or "new-page" without a slash, become one), or an
 * absolute https URL on an allowed host.
 *
 * @param  string $input
 * @return array|WP_Error array( 'target', 'local' (bool), 'key' ) — key is
 *                        the comparison key of a same-site target, else ''.
 */
function roci_redirect_normalize_target( $input ) {
    $input = trim( (string) $input );

    if ( '' === $input ) {
        return new WP_Error( 'roci_redirect_empty', __( 'Enter the new address.', 'rocinante' ) );
    }
    if ( preg_match( '/[\s\x00-\x1F\x7F]/', $input ) ) {
        return new WP_Error( 'roci_redirect_invalid', __( 'An address cannot contain spaces.', 'rocinante' ) );
    }

    $parts = wp_parse_url( 0 === strpos( $input, '//' ) ? 'https:' . $input : $input );

    if ( false === $parts ) {
        return new WP_Error( 'roci_redirect_invalid', __( 'That new address is not valid.', 'rocinante' ) );
    }

    $host = isset( $parts['host'] ) ? strtolower( $parts['host'] ) : '';

    if ( '' !== $host && preg_replace( '/^www\./', '', $host ) !== roci_redirect_site_host() ) {
        if ( ! isset( $parts['scheme'] ) || 'https' !== strtolower( $parts['scheme'] ) ) {
            return new WP_Error( 'roci_redirect_offsite_target', __( 'An address on another site must start with https://.', 'rocinante' ) );
        }
        if ( ! in_array( $host, roci_redirect_allowed_hosts(), true ) ) {
            /* translators: %s: a host name. */
            return new WP_Error( 'roci_redirect_offsite_target', sprintf( __( 'Redirects to %s are not allowed. Only addresses on this site can be used unless the site allows that host.', 'rocinante' ), $host ) );
        }

        return array( 'target' => esc_url_raw( $input ), 'local' => false, 'key' => '' );
    }

    // Same site: keep the path (trailing slash as typed) and query; drop the
    // fragment-free remainder of a full URL.
    $path   = '/' . ltrim( isset( $parts['path'] ) ? $parts['path'] : '/', '/' );
    $path   = preg_replace( '#/{2,}#', '/', $path );
    $query  = isset( $parts['query'] ) ? (string) $parts['query'] : '';
    $target = $path . ( '' !== $query ? '?' . $query : '' ) . ( isset( $parts['fragment'] ) ? '#' . $parts['fragment'] : '' );

    return array(
        'target' => $target,
        'local'  => true,
        'key'    => roci_redirect_key( roci_redirect_clean_path( $path ), roci_redirect_clean_query( $query ) ),
    );
}

/**
 * roci_redirect_source_resolution()
 *
 * What WordPress makes of a source (v1.1.0): the published post or page that
 * url_to_postid() resolves it to, and whether the source IS that post's own
 * address (its permalink path, compared case-insensitively, percent-decoded,
 * trailing slash ignored; the source's query is not compared). null when it
 * resolves to nothing published.
 *
 * WHY "OWN": url_to_postid() also resolves addresses that are NOT the post's
 * permalink — a bare /{slug}/ when the permalink lives under a parent path, a
 * ?p= link. A rule there hides nothing: the post stays at its permalink, and
 * the rule only decides where the other address goes.
 *
 * @param  string $source Stored form.
 * @return array|null     array( 'id' => int, 'permalink' => string, 'own' => bool ).
 */
function roci_redirect_source_resolution( $source ) {
    $id = url_to_postid( roci_redirect_origin() . $source );

    if ( $id < 1 || 'publish' !== get_post_status( $id ) ) {
        return null;
    }

    $permalink = (string) get_permalink( $id );
    $own_path  = roci_redirect_key( roci_redirect_clean_path( (string) wp_parse_url( $permalink, PHP_URL_PATH ) ) );
    $src_path  = roci_redirect_key( roci_redirect_clean_path( (string) wp_parse_url( $source, PHP_URL_PATH ) ) );

    return array(
        'id'        => (int) $id,
        'permalink' => $permalink,
        'own'       => '' === $permalink || $own_path === $src_path,
    );
}

/**
 * roci_redirect_source_is_content()
 *
 * Whether a source is the OWN address of a published post or page (a rule
 * there would hide it). Since v1.1.0 an address WordPress merely resolves to a
 * post with a different permalink is not (see
 * roci_redirect_source_resolution()).
 *
 * @param  string $source Stored form.
 * @return bool
 */
function roci_redirect_source_is_content( $source ) {
    $res = roci_redirect_source_resolution( $source );

    return null !== $res && $res['own'];
}

/**
 * roci_redirect_source_note()
 *
 * The note for a source WordPress resolves to a post with a different
 * permalink (v1.1.0): "WordPress resolves this to {permalink}." — '' otherwise.
 * Shown when such a rule is added (Insights → Redirects, wp roci redirect add)
 * and beside it in the list.
 *
 * @param  string $source Stored form.
 * @return string Plain text.
 */
function roci_redirect_source_note( $source ) {
    $res = roci_redirect_source_resolution( $source );

    if ( null === $res || $res['own'] ) {
        return '';
    }

    /* translators: %s: the post's permalink. */
    return sprintf( __( 'WordPress resolves this to %s.', 'rocinante' ), $res['permalink'] );
}

/**
 * roci_redirect_validate()
 *
 * A rule as typed → its stored form, after the save guards (8.46.0; until
 * then part of roci_redirect_add()). Saves nothing.
 *
 * @param  string $source As typed.
 * @param  string $target As typed.
 * @param  int    $type   301 | 302 (anything else → 301).
 * @return array|WP_Error id, path, query (the source's), source, target, type.
 */
function roci_redirect_validate( $source, $target, $type = 301 ) {
    $src = roci_redirect_normalize_source( $source );
    if ( is_wp_error( $src ) ) {
        return $src;
    }

    $tgt = roci_redirect_normalize_target( $target );
    if ( is_wp_error( $tgt ) ) {
        return $tgt;
    }

    $key = roci_redirect_key( $src['path'], $src['query'] );

    if ( '/' === $src['path'] && '' === $src['query'] ) {
        return new WP_Error( 'roci_redirect_home', __( 'The home page cannot be redirected.', 'rocinante' ) );
    }
    if ( preg_match( '#^/(wp-admin|wp-login\.php|wp-json)(/|$|\?)#i', $src['source'] ) ) {
        return new WP_Error( 'roci_redirect_core', __( 'WordPress’s own addresses cannot be redirected.', 'rocinante' ) );
    }
    if ( $tgt['local'] && $tgt['key'] === $key ) {
        return new WP_Error( 'roci_redirect_same', __( 'The old and new addresses are the same.', 'rocinante' ) );
    }

    $rules = roci_redirects();

    foreach ( $rules as $rule ) {
        $rule_src = roci_redirect_normalize_source( $rule['source'] );
        $rule_key = is_wp_error( $rule_src ) ? '' : roci_redirect_key( $rule_src['path'], $rule_src['query'] );

        if ( $rule_key === $key ) {
            /* translators: %s: the existing rule's target. */
            return new WP_Error( 'roci_redirect_exists', sprintf( __( 'This address already redirects to %s. Delete that redirect first.', 'rocinante' ), $rule['target'] ) );
        }
        if ( $tgt['local'] && $rule_key === $tgt['key'] ) {
            $end = roci_redirect_end( $tgt['target'], $rules );

            return new WP_Error( 'roci_redirect_chain', '' !== $end
                /* translators: 1: the address typed, 2: where it is redirected to. */
                ? sprintf( __( '%1$s is itself redirected to %2$s. Point to %2$s instead (one hop only).', 'rocinante' ), $tgt['target'], $end )
                : __( 'The new address is itself redirected. Point to its final address instead (one hop only).', 'rocinante' ), array( 'target' => $tgt['target'], 'final' => $end ) );
        }

        $rule_tgt = roci_redirect_normalize_target( $rule['target'] );
        if ( ! is_wp_error( $rule_tgt ) && $rule_tgt['local'] && $rule_tgt['key'] === $key ) {
            return new WP_Error( 'roci_redirect_chain', __( 'Another redirect already sends visitors to this address, so redirecting it would make a chain. Change that redirect instead.', 'rocinante' ) );
        }
    }

    $res = roci_redirect_source_resolution( $src['source'] );
    if ( null !== $res && $res['own'] ) {
        /* translators: %s: the post or page title. */
        return new WP_Error( 'roci_redirect_content', sprintf( __( 'That address is the published page or post "%s". A redirect would hide it. Unpublish it or change its address first.', 'rocinante' ), wp_strip_all_tags( get_the_title( $res['id'] ) ) ) );
    }

    return array(
        'id'     => substr( md5( $key ), 0, 12 ),
        'path'   => $src['path'],
        'query'  => $src['query'],
        'source' => $src['source'],
        'target' => $tgt['target'],
        'type'   => 302 === (int) $type ? 302 : 301,
    );
}

/**
 * roci_redirect_end()
 *
 * Internal (8.46.2). Where this list sends an address in the end. The list has
 * no chains of its own; older or hand-made ones are followed, 10 steps at most.
 * A fragment (#form) stays when the end has none.
 *
 * @param  string $target Stored form.
 * @param  array  $rules
 * @return string Stored form; '' when it goes round in circles.
 */
function roci_redirect_end( $target, $rules ) {
    $keys = roci_redirect_keys( $rules );
    $mark = strpos( $target, '#' );
    $end  = $target;

    for ( $i = 0; $i < 10; $i++ ) {
        $id = 0 === strpos( $end, '/' ) ? roci_redirect_match( $end, $rules, $keys ) : null;
        if ( null === $id ) {
            return $end . ( false !== $mark && false === strpos( $end, '#' ) ? substr( $target, $mark ) : '' );
        }
        $end = (string) $rules[ $id ]['target'];
    }

    return '';
}

/**
 * roci_redirect_add()
 *
 * Adds a rule after the save guards. The new address is not asked for here:
 * roci_redirect_try() does that for the forms (8.46.0).
 *
 * @param  string $source As typed.
 * @param  string $target As typed.
 * @param  int    $type   301 | 302 (anything else → 301).
 * @return string|WP_Error The new rule's id.
 */
function roci_redirect_add( $source, $target, $type = 301 ) {
    $rule = roci_redirect_validate( $source, $target, $type );
    if ( is_wp_error( $rule ) ) {
        return $rule;
    }

    $rules                = roci_redirects();
    $rules[ $rule['id'] ] = array(
        'source'  => $rule['source'],
        'target'  => $rule['target'],
        'type'    => $rule['type'],
        'created' => time(),
        'user'    => get_current_user_id(),
    );

    roci_redirects_save( $rules );
    roci_redirect_hits_forget( array( $rule['source'] ) ); // 8.46.0: a new rule starts from 0.
    roci_404_on_redirect( $rule['path'], $rule['query'] ); // 8.45.0.
    roci_purge_page_cache( 'redirect' );

    return $rule['id'];
}

/**
 * roci_redirect_delete()
 *
 * Deletes rules by id; purges the page cache once when any went.
 *
 * @param  string[] $ids
 * @return int Rules deleted.
 */
function roci_redirect_delete( $ids ) {
    $rules   = roci_redirects();
    $deleted = 0;
    $sources = array();

    foreach ( (array) $ids as $id ) {
        $id = (string) $id;
        if ( isset( $rules[ $id ] ) ) {
            $sources[] = $rules[ $id ]['source'];
            unset( $rules[ $id ] );
            $deleted++;
        }
    }

    if ( $deleted ) {
        roci_redirects_save( $rules );
        roci_redirect_hits_forget( $sources ); // 8.46.0.
        roci_404_state_flush(); // 8.45.0.
        roci_purge_page_cache( 'redirect' );
    }

    return $deleted;
}

/**
 * roci_redirect_keys()
 *
 * Internal (8.45.0). The rules' sources as comparison keys.
 *
 * @param  array $rules
 * @return array<string, string> key => rule id.
 */
function roci_redirect_keys( $rules ) {
    $keys = array();
    foreach ( $rules as $id => $rule ) {
        $src = roci_redirect_normalize_source( isset( $rule['source'] ) ? $rule['source'] : '' );
        if ( ! is_wp_error( $src ) ) {
            $keys[ roci_redirect_key( $src['path'], $src['query'] ) ] = $id;
        }
    }

    return $keys;
}

/**
 * roci_redirect_match()
 *
 * The rule a request URI (path + query, as REQUEST_URI) matches: a rule with
 * the request's exact query first, then the rule for the path alone.
 *
 * @param  string $uri
 * @param  array  $rules Default roci_redirects().
 * @param  array  $keys  roci_redirect_keys( $rules ), when matching many (8.45.0).
 * @return string|null The rule's id.
 */
function roci_redirect_match( $uri, $rules = null, $keys = null ) {
    $rules = null === $rules ? roci_redirects() : $rules;

    if ( ! $rules ) {
        return null;
    }

    $parts = wp_parse_url( (string) $uri );
    $path  = roci_redirect_clean_path( isset( $parts['path'] ) ? $parts['path'] : '/' );
    $query = roci_redirect_clean_query( isset( $parts['query'] ) ? $parts['query'] : '' );
    $want  = '' !== $query ? array( roci_redirect_key( $path, $query ), roci_redirect_key( $path ) ) : array( roci_redirect_key( $path ) );

    $keys = null === $keys ? roci_redirect_keys( $rules ) : $keys;

    foreach ( $want as $key ) {
        if ( isset( $keys[ $key ] ) ) {
            return (string) $keys[ $key ];
        }
    }

    return null;
}

/**
 * roci_redirect_target_url()
 *
 * Internal. A rule's target as an absolute URL, or '' when an off-site
 * target's host is no longer allowed.
 *
 * @param  array $rule
 * @return string
 */
function roci_redirect_target_url( $rule ) {
    $target = (string) $rule['target'];

    if ( 0 === strpos( $target, '/' ) ) {
        return roci_redirect_origin() . $target;
    }

    $host = strtolower( (string) wp_parse_url( $target, PHP_URL_HOST ) );

    return in_array( $host, roci_redirect_allowed_hosts(), true ) ? $target : '';
}


// ============================================================
// THE FRONT END
// ============================================================

/**
 * roci_redirect_handle()
 *
 * On template_redirect, priority 1 (see the file header). Counts the hit
 * (not for administrators), then redirects and exits.
 */
function roci_redirect_handle() {
    if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return;
    }

    $method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
    if ( 'GET' !== $method && 'HEAD' !== $method ) {
        return;
    }

    $rules = roci_redirects();
    if ( ! $rules ) {
        return;
    }

    $id = roci_redirect_match( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', $rules ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared, never output.
    if ( null === $id ) {
        return;
    }

    $rule = $rules[ $id ];
    $url  = roci_redirect_target_url( $rule );
    if ( '' === $url ) {
        return;
    }

    // 8.46.0: one statement on the hits' own table; the list is not written.
    if ( ! current_user_can( 'manage_options' ) && ! roci_redirect_checking() ) {
        roci_redirect_hit( $rule['source'] );
    }

    if ( ! headers_sent() ) {
        nocache_headers();
    }
    do_action( 'litespeed_control_set_nocache', 'roci redirect' );

    $type = 302 === (int) $rule['type'] ? 302 : 301;

    if ( 0 === strpos( (string) $rule['target'], '/' ) ) {
        wp_safe_redirect( $url, $type, 'El Rocinante' );
    } else {
        wp_redirect( $url, $type, 'El Rocinante' ); // phpcs:ignore WordPress.Security.SafeRedirect -- host checked against roci_redirect_allowed_hosts above.
    }
    exit;
}
add_action( 'template_redirect', 'roci_redirect_handle', 1 );
