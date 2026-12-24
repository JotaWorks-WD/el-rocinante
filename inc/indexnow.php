<?php
/**
 * IndexNow — tell search engines the moment a page is published or updated
 *
 * OPT-IN: loaded only when the child declares
 *
 *     add_theme_support( 'roci-indexnow' );
 *
 * (el_rocinante_load_indexnow(), functions.php). Without it nothing here runs.
 *
 * THE KEY (1.2.0). Any IndexNow-spec key: 8–128 characters of A–Z, a–z, 0–9
 * and "-" (roci_indexnow_valid_key()). The first valid source wins:
 *   1. the ROCI_INDEXNOW_KEY constant (wp-config.php);
 *   2. the roci_indexnow_key filter, which receives the stored option value;
 *   3. the stored option roci_indexnow_key (autoload off);
 *   4. a new key, bin2hex( random_bytes( 16 ) ) (32 lowercase hex), generated
 *      the first time one is needed and saved to the option.
 * An invalid constant or filter value is ignored (the next source is tried)
 * and never saved. A supplied key (constant or filter) is never written to the
 * option. A stored 32-hex key from 1.1.x keeps working unchanged.
 *
 * THE KEY FILE /{key}.txt is served from parse_request, priority 0, the
 * llms.txt pattern ($wp->request, no rewrite rule): text/plain, the key
 * exactly, no-cache. Only while blog_public is on, and only for the effective
 * key; any other .txt falls through to WordPress untouched. A physical
 * {key}.txt in the site root is answered by the web server (Nginx) before
 * WordPress loads, so a manual key file keeps working; supply the same key
 * through ROCI_INDEXNOW_KEY so the pings name it.
 *
 * THE GATE (1.3.0, El Rocinante 8.20.0). roci_indexnow_post_is_eligible()
 * runs FIRST, before anything else is read: the post exists, its type is
 * viewable (is_post_type_viewable()), its status is publish, and it has no
 * password. An ineligible post is never queued and never logged — so form
 * submissions (roci_submission, not viewable), drafts, private and
 * password-protected posts leave no trace, even on a public site. The same
 * gate filters the backfill list and the manual triggers.
 *
 * THE PING. wp_after_insert_post queues the post (after the gate); the queue
 * is evaluated on shutdown, after every save in the request — Meta Box fields
 * included — so the robots field read is the one just saved. On shutdown the
 * gate runs again (the status may have changed later in the request), then
 * the checks below, unchanged since 1.2.x. A post is pinged only when:
 *     it is not a revision or an autosave        (else: silent)
 *     its status is publish                      (else: silent)
 *     blog_public is on                          (else: logged "blog_public 0")
 *     maintenance mode is off                    (else: logged "maintenance")
 *     its type is viewable                       (else: logged "not viewable")
 *     it has no password                         (else: logged "password")
 *     roci_effective_robots() has no noindex     (else: logged "noindex")
 *     the URL was not pinged in the last 5 min   (else: logged "debounced")
 * blog_public is tested before the robots, which would otherwise report a
 * discouraged site's every post as "noindex".
 *
 * 1.1.0 (El Rocinante 8.5.0): no pings while maintenance mode is on
 * (roci_maintenance_mode_on(), inc/maintenance-mode.php) — every page
 * answers 503 then, so a ping would only send crawlers to it. Logged
 * "maintenance"; a post saved meanwhile is not re-pinged when it ends.
 *
 * 1.2.0 (El Rocinante 8.12.2): a supplied key — the ROCI_INDEXNOW_KEY
 * constant, then the roci_indexnow_key filter — ahead of the stored option;
 * keys validated to the IndexNow spec (^[A-Za-z0-9-]{8,128}$), not 32 hex
 * only; the key file serves the effective key.
 *
 * ⚠ BLOCK EDITOR: a publish there is two requests — the post (REST), then the
 *   meta boxes. The ping goes out at the end of the first, so a robots value
 *   changed in the same click is read as it was before; the second request's
 *   ping is then "debounced". Set noindex before publishing, or save twice.
 *
 * The request: POST https://api.indexnow.org/indexnow, JSON { host, key,
 * keyLocation, urlList }, non-blocking, 2s timeout. roci_indexnow_urls(
 * $urls, $post_id ) lets a child add related URLs (a listing page, say); the
 * list is de-duplicated and each URL debounced on its own.
 *
 * BATCH SUBMISSIONS (1.3.0). roci_indexnow_submit_urls( $urls, $kind ) is the
 * one blocking sender (kind backfill | manual | ping): one JSON POST per
 * 10,000 URLs, 10s timeout, ONE log entry per request, "{kind} {N} URLs →
 * {HTTP code}". It refuses — no request, a logged reason — while blog_public
 * is 0, Maintenance mode is on, or there is no valid key. The automatic ping
 * above keeps its own non-blocking request and per-URL "sent" entries, so a
 * save never waits on the API.
 *
 * THE URL LIST (1.3.0). roci_indexnow_all_urls(): every URL the core sitemap
 * lists, read in PHP from its providers (no loopback), so the parent's own
 * sitemap filters apply (no users, no category / tag / format archives, the
 * roci_sitemap_post_types allowlist, no noindex entries). Post entries pass
 * the gate; same host only; de-duplicated; filter roci_indexnow_backfill_urls.
 *
 * THE LAUNCH BACKFILL (1.3.0). blog_public 0 → 1 schedules one single event,
 * roci_indexnow_backfill, 60s later (never during the settings save). A public
 * site with no backfill recorded (IndexNow switched on after launch) gets the
 * same event once, from admin_init. The event: Maintenance mode on → tried
 * again in an hour; otherwise the key is ensured, the whole list is submitted
 * (kind "backfill") and the run recorded in roci_indexnow_backfill. A recorded
 * run is never repeated: blog_public 1 → 0 clears the record (and any pending
 * event), so a relaunch submits again.
 *
 * THE LOG: option roci_indexnow_log (autoload off), the last 20 entries,
 * each array( time (site), url, result ); a batch entry has url ''. From the
 * terminal:
 *     wp option get roci_indexnow_log --format=json
 *     wp roci indexnow status
 *
 * Manual triggers (Insights → IndexNow, the "Ping IndexNow" row action) are in
 * inc/indexnow-admin.php; `wp roci indexnow …` in inc/indexnow-cli.php.
 *
 * TURNING IT OFF FOR GOOD. Removing the flag stops pings and the key file.
 * To remove what it stored:
 *     wp cron event unschedule roci_indexnow_backfill
 *     wp option delete roci_indexnow_key roci_indexnow_log roci_indexnow_backfill roci_indexnow_check
 *
 * 1.4.0 (8.43.0): roci_indexnow_last_check() and roci_indexnow_check_now(), the
 * key-file check kept with its time (option roci_indexnow_check) for the
 * Integrations overview and Systems Check.
 *
 * File:    inc/indexnow.php
 * Version: 1.4.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// THE KEY
// ============================================================

/**
 * roci_indexnow_valid_key()
 *
 * Internal. Whether a value is a key the IndexNow spec accepts: a string of
 * 8–128 characters from A–Z, a–z, 0–9 and "-".
 *
 * @param  mixed $key
 * @return bool
 */
function roci_indexnow_valid_key( $key ) {
    return is_string( $key ) && 1 === preg_match( '/^[A-Za-z0-9-]{8,128}$/', $key );
}

/**
 * roci_indexnow_existing_key()
 *
 * Internal. The effective key WITHOUT generating one: the ROCI_INDEXNOW_KEY
 * constant, then the roci_indexnow_key filter (given the stored option value),
 * then the stored option — the first valid one, else ''. Writes nothing.
 *
 * @return string
 */
function roci_indexnow_existing_key() {
    if ( defined( 'ROCI_INDEXNOW_KEY' ) && roci_indexnow_valid_key( ROCI_INDEXNOW_KEY ) ) {
        return ROCI_INDEXNOW_KEY;
    }

    $stored   = get_option( 'roci_indexnow_key', '' );
    $filtered = apply_filters( 'roci_indexnow_key', $stored );

    if ( roci_indexnow_valid_key( $filtered ) ) {
        return $filtered;
    }
    if ( roci_indexnow_valid_key( $stored ) ) {
        return $stored;
    }

    return '';
}

/**
 * roci_indexnow_key()
 *
 * The site's effective key (see THE KEY above). When no source has a valid
 * key, generates one (32 lowercase hex) and saves it to the option. A supplied
 * key — constant or filter — is never written to the option.
 *
 * @return string An IndexNow-spec key.
 */
function roci_indexnow_key() {
    $key = roci_indexnow_existing_key();

    if ( '' === $key ) {
        $key = bin2hex( random_bytes( 16 ) );
        update_option( 'roci_indexnow_key', $key, false );
    }

    return $key;
}

/**
 * roci_indexnow_serve_key()
 *
 * On parse_request, priority 0. Matches only a spec-shaped {key}.txt path
 * before it resolves the key, so other requests cost nothing; serves only the
 * effective key, and never generates one. Anything else falls through.
 *
 * @param WP $wp
 */
function roci_indexnow_serve_key( $wp ) {
    if ( ! isset( $wp->request ) || ! preg_match( '/^([A-Za-z0-9-]{8,128})\.txt$/', (string) $wp->request, $m ) ) {
        return;
    }
    if ( ! get_option( 'blog_public' ) ) {
        return;
    }

    $key = roci_indexnow_existing_key();

    if ( '' === $key || $m[1] !== $key ) {
        return;
    }

    nocache_headers();
    do_action( 'litespeed_control_set_nocache', 'roci indexnow key' );
    status_header( 200 );
    header( 'Content-Type: text/plain; charset=utf-8' );

    echo $m[1]; // The key: A–Z, a–z, 0–9 and "-" only (matched above).
    exit;
}
add_action( 'parse_request', 'roci_indexnow_serve_key', 0 );

/**
 * roci_indexnow_key_file_check()
 *
 * Internal (1.3.0). One HEAD loopback to /{key}.txt: no redirects, 5s, local
 * SSL verification as core's own loopbacks (https_local_ssl_verify). For
 * Insights → IndexNow and `wp roci indexnow status`; never on the front end.
 *
 * @param  string $key
 * @return array { url, code (0 on failure), error }
 */
function roci_indexnow_key_file_check( $key ) {
    $url = home_url( '/' . $key . '.txt' );
    $res = wp_remote_head( $url, array(
        'timeout'     => 5,
        'redirection' => 0,
        'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
    ) );

    return array(
        'url'   => $url,
        'code'  => is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res ),
        'error' => is_wp_error( $res ) ? $res->get_error_message() : '',
    );
}

/** (internal) The key file is served only for a key, on a site search engines may index. */
function roci_indexnow_can_check() {
    return '' !== roci_indexnow_existing_key() && (bool) get_option( 'blog_public' );
}

/**
 * roci_indexnow_check_now()
 *
 * Internal (1.4.0). Ask for the key file and keep the answer: its HTTP code and
 * the time, with a hash of the key so that a new key makes it void. The error
 * text is not kept, because it can carry the address, and so the key.
 *
 * @return array|null { code, time }, or null when there is nothing to ask for.
 */
function roci_indexnow_check_now() {
    if ( ! roci_indexnow_can_check() ) {
        return null;
    }

    $key   = roci_indexnow_existing_key();
    $check = roci_indexnow_key_file_check( $key );

    update_option( 'roci_indexnow_check', array( 'key' => wp_hash( $key ), 'code' => (int) $check['code'], 'time' => time() ), false );

    return roci_indexnow_last_check();
}

/**
 * roci_indexnow_last_check()
 *
 * Internal (1.4.0). The last "Check now" for the key in use, or null. No request.
 *
 * @return array|null { code, time }
 */
function roci_indexnow_last_check() {
    $last = get_option( 'roci_indexnow_check', array() );

    if ( ! is_array( $last ) || ! isset( $last['key'], $last['code'], $last['time'] ) || wp_hash( roci_indexnow_existing_key() ) !== $last['key'] ) {
        return null;
    }

    return array( 'code' => (int) $last['code'], 'time' => (int) $last['time'] );
}


// ============================================================
// THE GATE (1.3.0)
// ============================================================

/**
 * roci_indexnow_ineligible_reason()
 *
 * Why a post can never be sent to IndexNow, or '' when it can: 'no post',
 * 'not viewable' (its type fails is_post_type_viewable(): roci_submission,
 * revisions, any private type), 'not published', 'password'. In that order.
 *
 * @param  int|WP_Post $post
 * @return string
 */
function roci_indexnow_ineligible_reason( $post ) {
    $post = get_post( $post );

    if ( ! $post ) {
        return 'no post';
    }
    if ( ! is_post_type_viewable( $post->post_type ) ) {
        return 'not viewable';
    }
    if ( 'publish' !== $post->post_status ) {
        return 'not published';
    }
    if ( '' !== (string) $post->post_password ) {
        return 'password';
    }

    return '';
}

/**
 * roci_indexnow_post_is_eligible()
 *
 * The gate, run before every other IndexNow check: the post exists, its type
 * is viewable, it is published and it has no password. An ineligible post is
 * never queued, logged, listed or sent.
 *
 * @param  int|WP_Post $post
 * @return bool
 */
function roci_indexnow_post_is_eligible( $post ) {
    return '' === roci_indexnow_ineligible_reason( $post );
}


// ============================================================
// THE QUEUE
// ============================================================

/**
 * roci_indexnow_queue()
 *
 * Internal. The post IDs saved in this request.
 *
 * @param  int|null $add A post ID to add; null to read.
 * @return int[]
 */
function roci_indexnow_queue( $add = null ) {
    static $queue = array();

    if ( null !== $add ) {
        $queue[ (int) $add ] = (int) $add;
    }

    return array_values( $queue );
}

/**
 * roci_indexnow_on_save()
 *
 * On wp_after_insert_post: the gate first (1.3.0) — an ineligible post is
 * not queued; otherwise queue it and decide on shutdown.
 *
 * @param int $post_id
 */
function roci_indexnow_on_save( $post_id ) {
    if ( ! roci_indexnow_post_is_eligible( $post_id ) ) {
        return;
    }

    roci_indexnow_queue( $post_id );
}
add_action( 'wp_after_insert_post', 'roci_indexnow_on_save' );

/**
 * roci_indexnow_flush()
 *
 * On shutdown: evaluate and ping each queued post.
 */
function roci_indexnow_flush() {
    foreach ( roci_indexnow_queue() as $post_id ) {
        roci_indexnow_maybe_ping( $post_id );
    }
}
add_action( 'shutdown', 'roci_indexnow_flush' );


// ============================================================
// THE DECISION AND THE PING
// ============================================================

/**
 * roci_indexnow_log()
 *
 * Appends an entry to roci_indexnow_log, keeping the last 20.
 *
 * @param string $url
 * @param string $result 'sent' or the skip reason.
 */
function roci_indexnow_log( $url, $result ) {
    $log   = get_option( 'roci_indexnow_log', array() );
    $log   = is_array( $log ) ? $log : array();
    $log[] = array(
        'time'   => current_time( 'mysql' ),
        'url'    => (string) $url,
        'result' => (string) $result,
    );

    update_option( 'roci_indexnow_log', array_slice( $log, -20 ), false );
}

/**
 * roci_indexnow_skip_reason()
 *
 * Internal. Why a post must not be pinged: null to ping, '' to skip
 * silently (not a published post), or the reason to log.
 *
 * @param  WP_Post $post
 * @return string|null
 */
function roci_indexnow_skip_reason( $post ) {
    if ( wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) || 'publish' !== $post->post_status ) {
        return '';
    }
    if ( ! get_option( 'blog_public' ) ) {
        return 'blog_public 0';
    }
    if ( function_exists( 'roci_maintenance_mode_on' ) && roci_maintenance_mode_on() ) {
        return 'maintenance';
    }
    if ( ! is_post_type_viewable( $post->post_type ) ) {
        return 'not viewable';
    }
    if ( '' !== (string) $post->post_password ) {
        return 'password';
    }
    if ( false !== strpos( (string) roci_effective_robots( $post->ID ), 'noindex' ) ) {
        return 'noindex';
    }

    return null;
}

/**
 * roci_indexnow_body()
 *
 * The JSON body for a list of URLs.
 *
 * @param  string[] $urls
 * @return string
 */
function roci_indexnow_body( $urls ) {
    $key = roci_indexnow_key();

    return (string) wp_json_encode( array(
        'host'        => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
        'key'         => $key,
        'keyLocation' => home_url( '/' . $key . '.txt' ),
        'urlList'     => array_values( $urls ),
    ), JSON_UNESCAPED_SLASHES );
}

/**
 * roci_indexnow_prepare()
 *
 * Internal (1.3.0: split out of roci_indexnow_maybe_ping(), unchanged). The
 * checks after the gate, for a post that passed it: the skip reason (logged
 * as before), then roci_indexnow_urls and the per-URL debounce (each
 * debounced URL logged). Shared by the automatic ping and the manual ones.
 *
 * @param  WP_Post $post
 * @return array { reason: null|string ('' = silent), send: string[], debounced: string[] }
 */
function roci_indexnow_prepare( $post ) {
    $out       = array( 'reason' => null, 'send' => array(), 'debounced' => array() );
    $permalink = (string) get_permalink( $post );
    $reason    = roci_indexnow_skip_reason( $post );

    if ( null !== $reason ) {
        if ( '' !== $reason ) {
            roci_indexnow_log( $permalink, $reason );
        }
        $out['reason'] = $reason;
        return $out;
    }

    $urls = apply_filters( 'roci_indexnow_urls', array( $permalink ), $post->ID );
    $urls = array_values( array_unique( array_filter( array_map( 'strval', (array) $urls ) ) ) );

    foreach ( $urls as $url ) {
        if ( get_transient( 'roci_indexnow_' . md5( $url ) ) ) {
            roci_indexnow_log( $url, 'debounced' );
            $out['debounced'][] = $url;
        } else {
            $out['send'][] = $url;
        }
    }

    return $out;
}

/**
 * roci_indexnow_maybe_ping()
 *
 * On shutdown, per queued post: the gate, then roci_indexnow_prepare(), then
 * one non-blocking request and a "sent" entry per URL (as since 1.0.0).
 *
 * @param int $post_id
 */
function roci_indexnow_maybe_ping( $post_id ) {
    clean_post_cache( $post_id );
    $post = get_post( $post_id );

    if ( ! $post || ! roci_indexnow_post_is_eligible( $post ) ) {
        return;
    }

    $prep = roci_indexnow_prepare( $post );
    $send = $prep['send'];

    if ( null !== $prep['reason'] || ! $send ) {
        return;
    }

    wp_remote_post( 'https://api.indexnow.org/indexnow', array(
        'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
        'body'     => roci_indexnow_body( $send ),
        'blocking' => false,
        'timeout'  => 2,
    ) );

    foreach ( $send as $url ) {
        set_transient( 'roci_indexnow_' . md5( $url ), 1, 5 * MINUTE_IN_SECONDS );
        roci_indexnow_log( $url, 'sent' );
    }
}


// ============================================================
// BATCH SUBMISSIONS (1.3.0)
// ============================================================

/**
 * roci_indexnow_code_ok()
 *
 * Internal. Whether a submit result is an HTTP 2xx (IndexNow answers 200 or
 * 202 when it accepts a list).
 *
 * @param  int|string $code
 * @return bool
 */
function roci_indexnow_code_ok( $code ) {
    return is_int( $code ) && $code >= 200 && $code < 300;
}

/**
 * roci_indexnow_submit_refusal()
 *
 * Internal. Why nothing may be submitted right now, or '': 'blog_public 0',
 * 'maintenance', 'no key' (no valid key from any source; never generates).
 *
 * @return string
 */
function roci_indexnow_submit_refusal() {
    if ( ! get_option( 'blog_public' ) ) {
        return 'blog_public 0';
    }
    if ( function_exists( 'roci_maintenance_mode_on' ) && roci_maintenance_mode_on() ) {
        return 'maintenance';
    }
    if ( '' === roci_indexnow_existing_key() ) {
        return 'no key';
    }

    return '';
}

/**
 * roci_indexnow_submit_urls()
 *
 * The one blocking sender. POSTs { host, key, keyLocation, urlList } to
 * https://api.indexnow.org/indexnow, 10,000 URLs per request (the API's
 * limit), 10s timeout, and logs ONE entry per request: "{kind} {N} URLs →
 * {code}". Refuses — no request, one logged entry "{kind} refused: {reason}"
 * — per roci_indexnow_submit_refusal(). URLs are taken as given (de-duplicated
 * only); callers pass same-host, eligible URLs.
 *
 * @param  string[] $urls
 * @param  string   $kind backfill | manual | ping
 * @return int|string The HTTP code (the first non-2xx when there were
 *                    several requests), the WP_Error message, the refusal
 *                    reason, or 'no URLs'.
 */
function roci_indexnow_submit_urls( array $urls, $kind ) {
    $kind = in_array( $kind, array( 'backfill', 'manual', 'ping' ), true ) ? $kind : 'manual';
    $urls = array_values( array_unique( array_filter( array_map( 'strval', $urls ) ) ) );

    $refusal = roci_indexnow_submit_refusal();
    if ( '' !== $refusal ) {
        roci_indexnow_log( '', $kind . ' refused: ' . $refusal );
        return $refusal;
    }
    if ( ! $urls ) {
        roci_indexnow_log( '', $kind . ' 0 URLs: nothing to send' );
        return 'no URLs';
    }

    $result = null;

    foreach ( array_chunk( $urls, 10000 ) as $chunk ) {
        $response = wp_remote_post( 'https://api.indexnow.org/indexnow', array(
            'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
            'body'    => roci_indexnow_body( $chunk ),
            'timeout' => 10,
        ) );

        $code = is_wp_error( $response ) ? $response->get_error_message() : (int) wp_remote_retrieve_response_code( $response );

        roci_indexnow_log( '', sprintf( '%s %d URLs → %s', $kind, count( $chunk ), $code ) );

        if ( null === $result || roci_indexnow_code_ok( $result ) ) {
            $result = $code;
        }
    }

    return $result;
}


// ============================================================
// THE URL LIST (1.3.0)
// ============================================================

/**
 * roci_indexnow_same_host()
 *
 * Internal. Whether a URL is on the site's own host (home_url()).
 *
 * @param  string $url
 * @return bool
 */
function roci_indexnow_same_host( $url ) {
    $host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

    return '' !== $host && strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) ) === $host;
}

/**
 * roci_indexnow_sitemap_providers()
 *
 * Internal. The core sitemap's providers: the live server's registry, or —
 * when that is empty (core sitemaps switched off with wp_sitemaps_enabled, as
 * an SEO plugin does, or the server built while blog_public was 0) — the
 * three core providers registered fresh, through wp_sitemaps_add_provider
 * exactly as core registers them, so the parent's filters still apply.
 *
 * @return WP_Sitemaps_Provider[]
 */
function roci_indexnow_sitemap_providers() {
    $providers = array();

    if ( function_exists( 'wp_sitemaps_get_server' ) ) {
        $server    = wp_sitemaps_get_server();
        $providers = $server->registry->get_providers();
    }

    if ( ! $providers && class_exists( 'WP_Sitemaps_Registry' ) ) {
        $registry = new WP_Sitemaps_Registry();
        $registry->add_provider( 'posts', new WP_Sitemaps_Posts() );
        $registry->add_provider( 'taxonomies', new WP_Sitemaps_Taxonomies() );
        $registry->add_provider( 'users', new WP_Sitemaps_Users() );
        $providers = $registry->get_providers();
    }

    return $providers;
}

/**
 * roci_indexnow_all_urls()
 *
 * Every URL the core sitemap would list, built in PHP from its providers
 * (each subtype, each page; no HTTP loopback to wp-sitemap.xml). Post entries
 * go through the gate (wp_sitemaps_posts_entry, only while this runs).
 * Same host only, de-duplicated, in sitemap order. Filter
 * roci_indexnow_backfill_urls( $urls ); its return is cleaned the same way.
 *
 * @return string[]
 */
function roci_indexnow_all_urls() {
    $gate = function ( $entry, $post ) {
        if ( ! roci_indexnow_post_is_eligible( $post ) ) {
            $entry['roci_indexnow_skip'] = true;
        }
        return $entry;
    };

    add_filter( 'wp_sitemaps_posts_entry', $gate, PHP_INT_MAX, 2 );

    $urls = array();

    foreach ( roci_indexnow_sitemap_providers() as $provider ) {
        foreach ( $provider->get_sitemap_type_data() as $type ) {
            for ( $page = 1; $page <= (int) $type['pages']; $page++ ) {
                foreach ( (array) $provider->get_url_list( $page, $type['name'] ) as $entry ) {
                    if ( empty( $entry['roci_indexnow_skip'] ) && ! empty( $entry['loc'] ) ) {
                        $urls[] = (string) $entry['loc'];
                    }
                }
            }
        }
    }

    remove_filter( 'wp_sitemaps_posts_entry', $gate, PHP_INT_MAX );

    $urls = apply_filters( 'roci_indexnow_backfill_urls', $urls );

    return array_values( array_unique( array_filter( array_map( 'strval', (array) $urls ), 'roci_indexnow_same_host' ) ) );
}

/**
 * roci_indexnow_submit_all()
 *
 * Submits roci_indexnow_all_urls() (kind backfill | manual) and, unless it
 * was refused, records the run in roci_indexnow_backfill (autoload off):
 * array( time (Unix), count, code, kind ). A run that found no URLs is
 * recorded too, so it is not retried on every admin load.
 *
 * @param  string $kind backfill | manual
 * @return int|string See roci_indexnow_submit_urls().
 */
function roci_indexnow_submit_all( $kind ) {
    $refused = '' !== roci_indexnow_submit_refusal();
    $urls    = $refused ? array() : roci_indexnow_all_urls();
    $code    = roci_indexnow_submit_urls( $urls, $kind );

    if ( ! $refused ) {
        update_option( 'roci_indexnow_backfill', array(
            'time'  => time(),
            'count' => count( $urls ),
            'code'  => $code,
            'kind'  => $kind,
        ), false );
    }

    return $code;
}


// ============================================================
// THE LAUNCH BACKFILL (1.3.0)
// ============================================================

/**
 * roci_indexnow_schedule_backfill()
 *
 * Internal. One single roci_indexnow_backfill event, $delay seconds out,
 * unless one is already pending.
 *
 * @param  int $delay
 * @return bool Whether an event was scheduled.
 */
function roci_indexnow_schedule_backfill( $delay = 60 ) {
    if ( wp_next_scheduled( 'roci_indexnow_backfill' ) ) {
        return false;
    }

    return true === wp_schedule_single_event( time() + (int) $delay, 'roci_indexnow_backfill' );
}

/**
 * roci_indexnow_on_blog_public()
 *
 * On update_option_blog_public. 0 → 1 (launch): schedule the backfill, 60s
 * out — never run inside the settings save. 1 → 0: clear the record and any
 * pending event, so the next launch submits again.
 *
 * @param mixed $old
 * @param mixed $new
 */
function roci_indexnow_on_blog_public( $old, $new ) {
    $was = (bool) (int) $old;
    $is  = (bool) (int) $new;

    if ( ! $was && $is ) {
        roci_indexnow_schedule_backfill( 60 );
    } elseif ( $was && ! $is ) {
        delete_option( 'roci_indexnow_backfill' );
        wp_clear_scheduled_hook( 'roci_indexnow_backfill' );
    }
}
add_action( 'update_option_blog_public', 'roci_indexnow_on_blog_public', 10, 2 );

/**
 * roci_indexnow_maybe_schedule_backfill()
 *
 * On admin_init: a public site with no run recorded (IndexNow switched on
 * after launch) gets the backfill once. Two option reads when there is
 * nothing to do.
 */
function roci_indexnow_maybe_schedule_backfill() {
    if ( ! get_option( 'blog_public' ) || false !== get_option( 'roci_indexnow_backfill', false ) ) {
        return;
    }

    roci_indexnow_schedule_backfill( 60 );
}
add_action( 'admin_init', 'roci_indexnow_maybe_schedule_backfill' );

/**
 * roci_indexnow_run_backfill()
 *
 * The roci_indexnow_backfill event. Nothing while blog_public is 0 or once a
 * run is recorded; Maintenance mode on → tried again in an hour, no request;
 * otherwise the key is ensured (created as roci_indexnow_key() always has)
 * and the whole list submitted as kind "backfill".
 */
function roci_indexnow_run_backfill() {
    if ( ! get_option( 'blog_public' ) || false !== get_option( 'roci_indexnow_backfill', false ) ) {
        return;
    }
    if ( function_exists( 'roci_maintenance_mode_on' ) && roci_maintenance_mode_on() ) {
        wp_schedule_single_event( time() + HOUR_IN_SECONDS, 'roci_indexnow_backfill' );
        return;
    }

    roci_indexnow_key();
    roci_indexnow_submit_all( 'backfill' );
}
add_action( 'roci_indexnow_backfill', 'roci_indexnow_run_backfill' );


// ============================================================
// MANUAL PINGS (1.3.0) — the row action and `wp roci indexnow ping`
// ============================================================

/**
 * roci_indexnow_ping_post()
 *
 * One post, by hand, through every check the automatic path makes — the gate,
 * the skip reason, roci_indexnow_urls, the per-URL debounce — then a blocking
 * roci_indexnow_submit_urls( …, 'ping' ). Debounce transients are set only on
 * a 2xx, so a failed ping can be retried at once.
 *
 * @param  int|WP_Post $post
 * @return array { status: refused|skipped|debounced|sent, reason, code, sent, debounced }
 */
function roci_indexnow_ping_post( $post ) {
    $out = array( 'status' => 'refused', 'reason' => '', 'code' => '', 'sent' => 0, 'debounced' => 0 );

    $gate = roci_indexnow_ineligible_reason( $post );
    if ( '' !== $gate ) {
        $out['reason'] = $gate;
        return $out;
    }

    $prep             = roci_indexnow_prepare( get_post( $post ) );
    $out['debounced'] = count( $prep['debounced'] );

    if ( null !== $prep['reason'] ) {
        $out['status'] = 'skipped';
        $out['reason'] = $prep['reason'];
        return $out;
    }
    if ( ! $prep['send'] ) {
        $out['status'] = 'debounced';
        return $out;
    }

    $out['status'] = 'sent';
    $out['sent']   = count( $prep['send'] );
    $out['code']   = roci_indexnow_submit_urls( $prep['send'], 'ping' );

    if ( roci_indexnow_code_ok( $out['code'] ) ) {
        foreach ( $prep['send'] as $url ) {
            set_transient( 'roci_indexnow_' . md5( $url ), 1, 5 * MINUTE_IN_SECONDS );
        }
    }

    return $out;
}
