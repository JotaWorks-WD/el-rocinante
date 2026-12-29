<?php
/**
 * 404 Log — which missing URLs visitors hit, per day (roci-404-log)
 *
 * OPT-IN: loaded only when the child declares
 *
 *     add_theme_support( 'roci-404-log' );
 *
 * (el_rocinante_load_404_log(), functions.php). Without it nothing here runs:
 * no table, no query, no cron event, no menu.
 *
 * WHAT IT RECORDS. One row per URL per day in {prefix}roci_404_log: the
 * request path + query, hits, the last referrer, first / last seen (site
 * time), and kind — '404' for a missing URL, 'suppressed' for an archive
 * inc/archive-suppression.php turned into a 404 (its roci_archive_suppressed
 * action). Logged on template_redirect, front end only; skipped for admin,
 * AJAX, REST, cron and anyone who can manage_options. One query per 404:
 * INSERT … ON DUPLICATE KEY UPDATE on the (day, url_hash) key.
 *
 * ⚠ PAGE CACHE (Breeze/Varnish, LiteSpeed): every 404 response sends
 *   nocache_headers() (8.12.2) and LiteSpeed's litespeed_control_set_nocache
 *   while this module is on, so a repeat 404 is not answered from the page
 *   cache and still reaches PHP to be counted. No per-site 404 TTL setting
 *   needed.
 *
 * SCREEN: Insights → 404 log since 8.10.0 (the menu, summary cards and styles
 * are inc/insights/insights.php's; the old Theme Settings slug roci-404-log
 * redirects there), for roci_insights_capability() — one row per URL, in four
 * views: To check (the default), Redirected, Okay, All (8.45.0,
 * inc/404-log/decisions.php). The whole log unless dates are chosen; filters,
 * sorting, bulk actions (inc/404-log/class-roci-404-log-table.php).
 *
 * RETENTION: a daily cron event, roci_404_log_prune, deletes rows older than
 * roci_404_log_retention_days (default 90).
 *
 * THE TABLE is created / upgraded with dbDelta on admin_init when the stored
 * roci_404_log_db_version differs from ROCI_404_LOG_DB_VERSION. Until then
 * the logger does nothing (no failed inserts on a site no admin has visited).
 *
 * TURNING IT OFF FOR GOOD. Removing the flag stops everything, but leaves the
 * table, the version option and the scheduled event behind. To remove them
 * (server terminal (SSH), in the site's folder):
 *     wp cron event unschedule roci_404_log_prune
 *     wp cron event unschedule roci_404_log_check_links
 *     wp db query "DROP TABLE IF EXISTS $(wp db prefix)roci_404_log, $(wp db prefix)roci_404_okay, $(wp db prefix)roci_404_links, $(wp db prefix)roci_redirect_hits"
 *     wp option delete roci_404_log_db_version roci_404_state_db_version roci_404_rules roci_redirect_hits_db_version
 * An event left scheduled is harmless (no handler is hooked), just untidy.
 *
 * 1.1.1 (El Rocinante 8.12.2): roci_404_log_record() sends nocache_headers()
 * (when headers are not yet sent) before the record step, so the no-cache no
 * longer depends on core's 404 handling or on LiteSpeed's action.
 *
 * 1.2.0 (El Rocinante 8.17.0, F2b): requires inc/404-log/redirects.php (the
 * roci_redirects store + the template_redirect priority 1 handler, which runs
 * before this logger) and, in the admin, redirects-admin.php; the screen
 * shows the "Create redirect" form above the table (roci_redirect_log_panel()).
 *
 * 1.3.0 (El Rocinante 8.21.0, F11): requires inc/404-log/redirects-cli.php
 * under WP-CLI (wp roci redirect add | list | delete).
 *
 * 1.3.1 (8.36.0) — the screen heading carries its ship name (roci_display_label()).
 *
 * 1.4.0 (8.45.0): every row ends in a decision — Redirect or Mark as okay.
 * Requires decisions.php (marks, rules, states), link-check.php (does a page
 * of this site link there) and, in the admin, decisions-admin.php; the logger
 * hands this site's own referrers to roci_404_link_seen().
 *
 * 1.5.0 (8.46.0): Redirect opens on the row (redirects-admin.php,
 * dist/js/redirect-panel.js), with suggestions and a check of the new address
 * (redirect-target.php); the redirects' hits have a table of their own
 * (redirect-hits.php). The site's own check of an address is not logged.
 *
 * 1.6.0 (8.46.2): Screen Options has "Number of items per page" (user option
 * roci_404_log_per_page, 1 to 200); a bulk action can take the whole view.
 *
 * File:    inc/404-log/404-log.php
 * Version: 1.6.0
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** The table's schema version. Bump with any column change; dbDelta upgrades. */
define( 'ROCI_404_LOG_DB_VERSION', '1.0.0' );

// Redirects (8.17.0, F2b): the store and the front-end handler always (with
// the flag); the screens in the admin only.
require_once get_template_directory() . '/inc/404-log/redirects.php';
require_once get_template_directory() . '/inc/404-log/redirect-hits.php';   // 8.46.0.
require_once get_template_directory() . '/inc/404-log/redirect-target.php'; // 8.46.0.
require_once get_template_directory() . '/inc/404-log/decisions.php';  // 8.45.0.
require_once get_template_directory() . '/inc/404-log/link-check.php'; // 8.45.0.
if ( is_admin() ) {
    require_once get_template_directory() . '/inc/404-log/redirects-admin.php';
    require_once get_template_directory() . '/inc/404-log/decisions-admin.php'; // 8.45.0.
}
if ( defined( 'WP_CLI' ) && WP_CLI ) {
    require_once get_template_directory() . '/inc/404-log/redirects-cli.php'; // 8.21.0 (F11).
    require_once get_template_directory() . '/inc/404-log/decisions-cli.php'; // 8.45.0.
}


// ============================================================
// THE TABLE
// ============================================================

/**
 * roci_404_log_table()
 *
 * @return string The table name, with the site's prefix.
 */
function roci_404_log_table() {
    global $wpdb;

    return $wpdb->prefix . 'roci_404_log';
}

/**
 * roci_404_log_schema()
 *
 * The CREATE TABLE statement, in dbDelta's format (two spaces after
 * PRIMARY KEY, one key per line).
 *
 * @return string
 */
function roci_404_log_schema() {
    global $wpdb;

    $table   = roci_404_log_table();
    $collate = $wpdb->get_charset_collate();

    return "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  day date NOT NULL,
  url_hash char(32) NOT NULL,
  url varchar(2000) NOT NULL DEFAULT '',
  kind varchar(20) NOT NULL DEFAULT '404',
  hits int(10) unsigned NOT NULL DEFAULT 1,
  referrer varchar(2000) NOT NULL DEFAULT '',
  first_seen datetime NOT NULL,
  last_seen datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY day_url (day,url_hash),
  KEY day (day)
) {$collate};";
}

/**
 * roci_404_log_install()
 *
 * On admin_init: create or upgrade the table when the stored version is not
 * this file's.
 */
function roci_404_log_install() {
    if ( ROCI_404_LOG_DB_VERSION === get_option( 'roci_404_log_db_version' ) ) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( roci_404_log_schema() );

    update_option( 'roci_404_log_db_version', ROCI_404_LOG_DB_VERSION, false );
}
add_action( 'admin_init', 'roci_404_log_install' );


// ============================================================
// LOGGING
// ============================================================

/**
 * roci_404_log_suppressed()
 *
 * Internal. Whether this request's 404 came from archive suppression. Set by
 * the roci_archive_suppressed action, read by the logger.
 *
 * @param  bool|null $set true to mark the request; null to read.
 * @return bool
 */
function roci_404_log_suppressed( $set = null ) {
    static $suppressed = false;

    if ( true === $set ) {
        $suppressed = true;
    }

    return $suppressed;
}

/**
 * roci_404_log_mark_suppressed()
 *
 * On roci_archive_suppressed.
 */
function roci_404_log_mark_suppressed() {
    roci_404_log_suppressed( true );
}
add_action( 'roci_archive_suppressed', 'roci_404_log_mark_suppressed' );

/**
 * roci_404_log_clip()
 *
 * Internal. A request value as stored: unslashed, control characters
 * removed, at most 2000 characters.
 *
 * @param  string $value
 * @return string
 */
function roci_404_log_clip( $value ) {
    $value = preg_replace( '/[\x00-\x1F\x7F]/', '', wp_unslash( (string) $value ) );

    return substr( $value, 0, 2000 );
}

/**
 * roci_404_log_should_record()
 *
 * Internal. False for anything that is not a visitor's front-end request.
 *
 * @return bool
 */
function roci_404_log_should_record() {
    if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
        return false;
    }
    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
        return false;
    }
    if ( current_user_can( 'manage_options' ) || roci_redirect_checking() ) { // 8.46.0: or our own check of a new address.
        return false;
    }

    return ROCI_404_LOG_DB_VERSION === get_option( 'roci_404_log_db_version' );
}

/**
 * roci_404_log_record()
 *
 * On template_redirect. Sends no-cache headers on every 404, for any page
 * cache (Breeze/Varnish, LiteSpeed), so repeats reach PHP; then counts the
 * hit with one upsert. The referrer kept is the
 * last NON-EMPTY one: a direct visit does not wipe a known source.
 */
function roci_404_log_record() {
    global $wpdb;

    if ( ! is_404() ) {
        return;
    }

    if ( ! headers_sent() ) {
        nocache_headers();
    }
    do_action( 'litespeed_control_set_nocache', 'roci 404 log' );

    if ( ! roci_404_log_should_record() ) {
        return;
    }

    $url = roci_404_log_clip( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- stored as data, escaped on output.

    if ( '' === $url ) {
        return;
    }

    $referrer = roci_404_log_clip( isset( $_SERVER['HTTP_REFERER'] ) ? $_SERVER['HTTP_REFERER'] : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- stored as data, escaped on output.
    $now      = current_time( 'mysql' );
    $table    = roci_404_log_table();

    $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $wpdb->prepare(
            "INSERT INTO {$table} (day, url_hash, url, kind, hits, referrer, first_seen, last_seen)
             VALUES (%s, %s, %s, %s, 1, %s, %s, %s)
             ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = VALUES(last_seen),
             referrer = IF(VALUES(referrer) = '', referrer, VALUES(referrer))",
            current_time( 'Y-m-d' ),
            md5( $url ),
            $url,
            roci_404_log_suppressed() ? 'suppressed' : '404',
            $referrer,
            $now,
            $now
        )
    );

    roci_404_link_seen( $url, $referrer ); // 8.45.0: only lists it; the cron event reads the page.
}
add_action( 'template_redirect', 'roci_404_log_record' );


// ============================================================
// RETENTION
// ============================================================

/**
 * roci_404_log_schedule()
 *
 * On init: the daily prune, scheduled once.
 */
function roci_404_log_schedule() {
    if ( ! wp_next_scheduled( 'roci_404_log_prune' ) ) {
        wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'roci_404_log_prune' );
    }
}
add_action( 'init', 'roci_404_log_schedule' );

/**
 * roci_404_log_prune()
 *
 * Deletes rows whose day is older than roci_404_log_retention_days (90).
 */
function roci_404_log_prune() {
    global $wpdb;

    if ( ROCI_404_LOG_DB_VERSION !== get_option( 'roci_404_log_db_version' ) ) {
        return;
    }

    $days   = max( 1, (int) apply_filters( 'roci_404_log_retention_days', 90 ) );
    $cutoff = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -' . $days . ' days' ) );
    $table  = roci_404_log_table();

    $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE day < %s", $cutoff ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

    roci_404_links_prune( time() - $days * DAY_IN_SECONDS ); // 8.45.0. Okay marks are never pruned.
}
add_action( 'roci_404_log_prune', 'roci_404_log_prune' );


// ============================================================
// ADMIN SCREEN — Insights → 404 log (8.10.0; the menu is insights.php's)
// ============================================================

/**
 * roci_404_log_per_page_save()
 *
 * On set_screen_option_roci_404_log_per_page, which core runs before the
 * screen loads: the number to keep for this user, 200 at most.
 *
 * @param  mixed  $keep   false = do not save.
 * @param  string $option
 * @param  mixed  $value  As typed.
 * @return mixed
 */
function roci_404_log_per_page_save( $keep, $option, $value ) {
    return (int) $value > 0 ? min( 200, (int) $value ) : $keep; // Roci_404_Log_Table::PER_PAGE_MAX, not loaded yet.
}
add_filter( 'set_screen_option_roci_404_log_per_page', 'roci_404_log_per_page_save', 10, 3 );

/**
 * roci_404_log_load()
 *
 * On the screen's load hook (registered by roci_insights_menu()): loads the
 * list table class and handles its actions (nonce + capability), then
 * redirects. 8.45.0: Mark as okay, Move back to To check and Undo join
 * Delete — roci_404_decide() in decisions-admin.php.
 */
function roci_404_log_load() {
    require_once get_template_directory() . '/inc/404-log/class-roci-404-log-table.php';

    $table  = new Roci_404_Log_Table();
    $action = $table->current_action();
    $posted = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];

    if ( 'all_do' === $action ) {
        roci_404_all_do();
    }
    if ( ! empty( $_REQUEST['roci_all'] ) && in_array( $action, array( 'okay', 'unokay', 'delete' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- checked there.
        roci_404_all_ask( $action );
    }
    if ( in_array( $action, array( 'okay', 'unokay', 'undo_okay' ), true ) ) {
        roci_404_decide( $action );
    }
    if ( ! $action && $posted ) {
        // Enter in the page number or a date presses Apply, a POST, with no
        // action chosen: show that page of that view.
        $f = Roci_404_Log_Table::filters( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification -- changes nothing.
        wp_safe_redirect( roci_insights_404_url( array_filter( array(
            'status'    => $f['status'],
            'date_from' => $f['from'],
            'date_to'   => $f['to'],
            'kind'      => $f['kind'],
            'orderby'   => $f['orderby'],
            'order'     => strtolower( $f['order'] ),
            'paged'     => isset( $_POST['paged'] ) ? absint( $_POST['paged'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification
        ) ) ) );
        exit;
    }
    if ( 'delete' !== $action ) {
        add_screen_option( 'per_page', array( 'default' => Roci_404_Log_Table::PER_PAGE, 'option' => 'roci_404_log_per_page' ) );
        return;
    }

    check_admin_referer( 'bulk-roci_404_urls' );

    if ( ! current_user_can( roci_insights_capability() ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'rocinante' ), 403 );
    }

    $deleted = $table->delete_hashes( isset( $_REQUEST['url_hash'] ) ? (array) wp_unslash( $_REQUEST['url_hash'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated in delete_hashes().

    wp_safe_redirect( add_query_arg( 'deleted', (int) $deleted, roci_404_log_back() ) );
    exit;
}

/**
 * roci_404_log_back()
 *
 * Internal. The screen an action came from, without the action. A bulk action
 * is posted to the screen's own address, which core does not accept as a
 * referrer (8.46.2).
 *
 * @return string
 */
function roci_404_log_back() {
    $from = wp_get_referer();

    if ( ! $from && isset( $_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'], $_GET['page'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && 'roci-insights-404-log' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
        $from = wp_unslash( $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- for wp_safe_redirect().
    }

    return remove_query_arg( array( 'action', 'action2', 'url_hash', 'roci_all', 'confirm_all', '_wpnonce', '_wp_http_referer', 'deleted', 'okayed', 'moved', 'kept', 'redirect_hash', 'redirect_to', 'delete_redirect', 'rule_type', 'rule_value' ), $from ? $from : roci_insights_404_url() );
}

/**
 * roci_404_log_screen()
 *
 * The screen: the views, the filter bar, the table, the rules, then summary
 * cards for the chosen dates (hits, unique URLs, suppressed, top referrer
 * domain).
 */
function roci_404_log_screen() {
    if ( ! current_user_can( roci_insights_capability() ) ) {
        return;
    }
    roci_insights_styles();

    if ( roci_404_all_question() ) { // 8.46.2: before a bulk action on the whole view.
        return;
    }

    $table = new Roci_404_Log_Table();
    $table->prepare_items();
    $f     = Roci_404_Log_Table::filters();
    ?>
    <div class="wrap roci-ins">
        <h1><?php echo esc_html( roci_display_label( __( '404 log', 'rocinante' ), 'insights' ) ); ?></h1>
        <?php if ( isset( $_GET['deleted'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
            <div class="notice notice-success is-dismissible"><p>
                <?php
                /* translators: %d: the number of URLs deleted. */
                echo esc_html( sprintf( _n( '%d URL deleted.', '%d URLs deleted.', absint( $_GET['deleted'] ), 'rocinante' ), absint( $_GET['deleted'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
                ?>
            </p></div>
        <?php endif; ?>
        <p><?php echo esc_html( sprintf( /* translators: %d: days. */ __( 'Addresses visitors asked for that do not exist. Give each one a redirect, or mark it as okay: checked, and not a problem. Logged-in administrators are not counted. The log keeps %d days; what you marked as okay stays okay after that.', 'rocinante' ), max( 1, (int) apply_filters( 'roci_404_log_retention_days', 90 ) ) ) ); ?></p>
        <?php roci_404_decision_notice(); // 8.45.0. ?>
        <?php roci_redirect_log_panel(); // 8.17.0: the notice + the "Create redirect" form. ?>
        <?php $table->views(); ?>
        <form method="get">
            <input type="hidden" name="page" value="roci-insights-404-log">
            <input type="hidden" name="status" value="<?php echo esc_attr( $f['status'] ); ?>">
            <input type="hidden" name="orderby" value="<?php echo esc_attr( $f['orderby'] ); ?>">
            <input type="hidden" name="order" value="<?php echo esc_attr( strtolower( $f['order'] ) ); ?>">
            <?php $table->select_all(); // 8.46.2. ?>
            <?php $table->display(); ?>
        </form>
        <?php roci_redirect_panel_template(); // 8.46.0: redirect-panel.js copies it into a row. ?>
        <?php roci_404_rules_panel(); // 8.45.0. ?>
        <h2><?php echo '' === $f['from'] && '' === $f['to'] ? esc_html__( 'The whole log', 'rocinante' ) : esc_html__( 'Summary for the dates chosen', 'rocinante' ); ?></h2>
        <?php echo roci_insights_404_cards( roci_insights_404_summary( '' !== $f['from'] ? $f['from'] : '2000-01-01', '' !== $f['to'] ? $f['to'] : current_time( 'Y-m-d' ) ), true ); // Escaped in the builder. ?>
    </div>
    <?php
}
