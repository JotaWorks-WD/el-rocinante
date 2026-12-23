<?php
/**
 * Page-Cache Purge — one host-agnostic "clear the whole page cache"
 *
 * WHY IT EXISTS. A setting whose value is printed into every page (the
 * maintenance switch, the colour mode, llms.txt) has to clear the full-page
 * cache when it changes, or visitors keep getting copies cached before the
 * change. Each page-cache plugin has its own purge action, and a purge aimed
 * at the wrong one is a silent no-op: until 8.12.2 the parent fired only
 * LiteSpeed's, which does nothing on a Breeze + Varnish host. Every parent
 * purge now goes through roci_purge_page_cache(), which asks every known page
 * cache in turn. Each do_action() is a no-op where nothing listens, so the
 * call is safe on any host.
 *
 * THE ORDER:
 *   1. litespeed_purge_all                     LiteSpeed Cache, kept for any LiteSpeed host
 *   2. breeze_clear_all_cache                  Breeze's own cache
 *   3. breeze_clear_varnish                    the Varnish layer in front of it
 *   4. roci_purge_page_cache( $context )       this theme's action, for a child or a
 *                                              site mu-plugin to add its own purge
 *
 * The two Breeze action names were verified on Breeze 2.6.6 (Cloudways,
 * 2026-12-10): Breeze registers both as listeners.
 *
 * CONTEXT VALUES the parent passes (a listener may use them to decide, or
 * ignore them):
 *   'maintenance'  Maintenance mode switched on or off (inc/maintenance-mode.php)
 *   'dark-mode'    the colour mode changed (inc/dark-mode.php)
 *   'llms-txt'     Theme Settings → SEO saved (inc/llms-txt.php)
 *   'redirect'     a redirect added or deleted (inc/404-log/redirects.php, 8.17.0)
 *   'forms'        a form saved, trashed or deleted (inc/forms/forms-store.php, 8.37.0)
 *   'all'          the default, for a caller with no more specific reason
 *
 * 1.0.1 (8.17.0): the 'redirect' context listed. Code unchanged.
 * 1.0.3 (8.37.0): the 'forms' context listed. Code unchanged.
 *
 * File:    inc/cache-purge.php
 * Version: 1.0.3
 * Updated: 2026-12-23
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_purge_page_cache()
 *
 * Clears the whole page cache on whatever page cache the host runs: fires the
 * four actions above, in that order.
 *
 * @param string $context Why the purge was asked for; passed to the
 *                        roci_purge_page_cache action. Default 'all'.
 */
function roci_purge_page_cache( string $context = 'all' ) {
    do_action( 'litespeed_purge_all' );
    do_action( 'breeze_clear_all_cache' );
    do_action( 'breeze_clear_varnish' );
    do_action( 'roci_purge_page_cache', $context );
}
