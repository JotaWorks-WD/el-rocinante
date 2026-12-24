<?php
/**
 * IndexNow — manual triggers in the admin
 *
 * Loaded with inc/indexnow.php, in the admin only, and only when the child
 * declares roci-indexnow (el_rocinante_load_indexnow(), functions.php).
 * Everything here is nonce + manage_options.
 *
 * INSIGHTS → INDEXNOW (roci-insights-indexnow; the menu entry is added by
 * roci_insights_menu()). The key, the key-file URL and the HTTP code it
 * answers (one wp_remote_head loopback per load; its error text when the
 * loopback fails), the last backfill / manual run, the last 10 log entries,
 * and "Submit all URLs now" (kind "manual", roci_indexnow_submit_all(), the
 * backfill's own function). The button is disabled, with a one-line reason,
 * while blog_public is 0, Maintenance mode is on, there is no key, or the key
 * file does not answer 200 (roci_indexnow_manual_block()); the handler checks
 * the same again.
 *
 * "PING INDEXNOW" ROW ACTION on post list tables (post_row_actions and
 * page_row_actions), only on rows that pass the gate: a viewable type,
 * published, no password. It runs roci_indexnow_ping_post() — the automatic
 * path's checks, the per-URL debounce included — and the notice gives the
 * result code, or says the URL was debounced.
 *
 * 1.0.1 (8.36.0) — the screen heading carries its ship name (roci_display_label()).
 *
 * 1.1.0 (8.43.0) — "Check now" on Theme Settings → Integrations: admin-post
 * roci_indexnow_check, and the last answer as a sentence.
 *
 * File:    inc/indexnow-admin.php
 * Version: 1.1.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// SHARED
// ============================================================

/**
 * roci_indexnow_manual_block()
 *
 * Internal. Why "Submit all URLs now" is unavailable, as one plain line, or
 * ''. In order: blog_public 0, Maintenance mode, no key, key file not 200.
 *
 * @param  array|null $check A roci_indexnow_key_file_check() result already
 *                           made; null to make one when it is needed.
 * @return string
 */
function roci_indexnow_manual_block( $check = null ) {
    if ( ! get_option( 'blog_public' ) ) {
        return __( 'The site asks search engines not to index it (Settings → Reading), so nothing is sent.', 'rocinante' );
    }
    if ( function_exists( 'roci_maintenance_mode_on' ) && roci_maintenance_mode_on() ) {
        return __( 'Maintenance mode is on, so nothing is sent until it is switched off.', 'rocinante' );
    }

    $key = roci_indexnow_existing_key();
    if ( '' === $key ) {
        return __( 'There is no IndexNow key yet. One is created by the first published post or the launch backfill.', 'rocinante' );
    }

    $check = is_array( $check ) ? $check : roci_indexnow_key_file_check( $key );
    if ( 200 !== $check['code'] ) {
        /* translators: %s: the HTTP code or the error text. */
        return sprintf( __( 'The key file does not answer 200 (%s), so search engines could not verify a submission.', 'rocinante' ), $check['code'] ? $check['code'] : $check['error'] );
    }

    return '';
}

/**
 * roci_indexnow_screen_url()
 *
 * Internal. Insights → IndexNow, with optional query args.
 *
 * @param  array $args
 * @return string
 */
function roci_indexnow_screen_url( $args = array() ) {
    return admin_url( 'admin.php?' . http_build_query( array_merge( array( 'page' => 'roci-insights-indexnow' ), $args ) ) );
}

/**
 * roci_indexnow_last_run_text()
 *
 * Internal. The recorded backfill / manual run as one line, or ''.
 *
 * @return string
 */
function roci_indexnow_last_run_text() {
    $run = get_option( 'roci_indexnow_backfill', false );

    if ( ! is_array( $run ) || empty( $run['time'] ) ) {
        return '';
    }

    /* translators: 1: kind (backfill / manual), 2: date and time, 3: number of URLs, 4: HTTP code or error. */
    return sprintf( __( '%1$s, %2$s: %3$s URLs → %4$s', 'rocinante' ), isset( $run['kind'] ) ? $run['kind'] : '', wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $run['time'] ), number_format_i18n( (int) $run['count'] ), (string) $run['code'] );
}


// ============================================================
// INSIGHTS → INDEXNOW
// ============================================================

/**
 * roci_indexnow_screen()
 *
 * The screen. One loopback to the key file per load.
 */
function roci_indexnow_screen() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    if ( function_exists( 'roci_insights_styles' ) ) {
        roci_insights_styles();
    }

    $key   = roci_indexnow_existing_key();
    $check = '' !== $key ? roci_indexnow_key_file_check( $key ) : null;
    $block = roci_indexnow_manual_block( $check );
    $run   = roci_indexnow_last_run_text();
    $log   = get_option( 'roci_indexnow_log', array() );
    $log   = array_reverse( array_slice( is_array( $log ) ? $log : array(), -10 ) );
    $done  = isset( $_GET['roci_indexnow_done'] ) ? sanitize_text_field( wp_unslash( $_GET['roci_indexnow_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- display only.
    ?>
    <div class="wrap roci-ins">
        <h1><?php echo esc_html( roci_display_label( __( 'IndexNow', 'rocinante' ), 'indexnow' ) ); ?></h1>
        <?php if ( '' !== $done ) : ?>
            <div class="notice <?php echo 'blocked' === $done ? 'notice-warning' : ( 'ok' === $done ? 'notice-success' : 'notice-error' ); ?> is-dismissible"><p>
                <?php
                if ( 'blocked' === $done ) {
                    esc_html_e( 'Nothing was sent. The reason is below the button.', 'rocinante' );
                } else {
                    /* translators: %s: the recorded run. */
                    echo esc_html( sprintf( __( 'Submitted: %s', 'rocinante' ), $run ) );
                }
                ?>
            </p></div>
        <?php endif; ?>
        <p><?php esc_html_e( 'IndexNow tells Bing, Yandex and other search engines when a page changes. Published pages are sent automatically; this screen shows what was sent and can send every page again.', 'rocinante' ); ?></p>

        <section class="roci-ins-panel" aria-labelledby="roci-in-key">
            <h2 id="roci-in-key"><?php esc_html_e( 'Key', 'rocinante' ); ?></h2>
            <table class="form-table" role="presentation"><tbody>
                <tr><th scope="row"><?php esc_html_e( 'Key', 'rocinante' ); ?></th><td><?php echo '' !== $key ? '<code>' . esc_html( $key ) . '</code>' : esc_html__( 'None yet', 'rocinante' ); ?></td></tr>
                <?php if ( $check ) : ?>
                    <tr><th scope="row"><?php esc_html_e( 'Key file', 'rocinante' ); ?></th><td><a href="<?php echo esc_url( $check['url'] ); ?>" target="_blank" rel="noopener noreferrer"><code><?php echo esc_html( $check['url'] ); ?></code><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'rocinante' ); ?></span></a></td></tr>
                    <tr><th scope="row"><?php esc_html_e( 'Key file answers', 'rocinante' ); ?></th><td><?php echo $check['code'] ? esc_html( (string) $check['code'] ) : esc_html( sprintf( /* translators: %s: error text. */ __( 'No answer: %s', 'rocinante' ), $check['error'] ) ); ?></td></tr>
                <?php endif; ?>
            </tbody></table>
        </section>

        <section class="roci-ins-panel" aria-labelledby="roci-in-all">
            <h2 id="roci-in-all"><?php esc_html_e( 'Submit every page', 'rocinante' ); ?></h2>
            <p><?php esc_html_e( 'Last full submission:', 'rocinante' ); ?> <?php echo '' !== $run ? esc_html( $run ) : esc_html__( 'none yet', 'rocinante' ); ?></p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="roci_indexnow_submit_all">
                <?php wp_nonce_field( 'roci_indexnow_submit_all' ); ?>
                <button type="submit" class="button button-primary"<?php echo '' !== $block ? ' disabled aria-describedby="roci-in-block"' : ''; ?>><?php esc_html_e( 'Submit all URLs now', 'rocinante' ); ?></button>
                <?php if ( '' !== $block ) : ?>
                    <p id="roci-in-block" class="roci-ins-card__note"><?php echo esc_html( $block ); ?></p>
                <?php endif; ?>
            </form>
        </section>

        <section class="roci-ins-panel" aria-labelledby="roci-in-log">
            <h2 id="roci-in-log"><?php esc_html_e( 'Last 10 log entries', 'rocinante' ); ?></h2>
            <?php if ( $log ) : ?>
                <table class="widefat striped">
                    <thead><tr><th scope="col"><?php esc_html_e( 'Time', 'rocinante' ); ?></th><th scope="col"><?php esc_html_e( 'URL', 'rocinante' ); ?></th><th scope="col"><?php esc_html_e( 'Result', 'rocinante' ); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ( $log as $entry ) : ?>
                        <tr>
                            <td><?php echo esc_html( isset( $entry['time'] ) ? $entry['time'] : '' ); ?></td>
                            <td><?php echo ! empty( $entry['url'] ) ? '<code class="roci-trunc" title="' . esc_attr( $entry['url'] ) . '">' . esc_html( $entry['url'] ) . '</code>' : '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'Batch', 'rocinante' ) . '</span>'; ?></td>
                            <td><?php echo esc_html( isset( $entry['result'] ) ? $entry['result'] : '' ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p class="roci-ins-empty"><?php esc_html_e( 'Nothing logged yet.', 'rocinante' ); ?></p>
            <?php endif; ?>
        </section>
    </div>
    <?php
}

/**
 * roci_indexnow_overview_panel()
 *
 * The IndexNow panel on Insights → Overview: the last full submission and a
 * link. No loopback.
 */
function roci_indexnow_overview_panel() {
    $run = roci_indexnow_last_run_text();
    ?>
    <section class="roci-ins-panel" aria-labelledby="roci-ins-ov-indexnow">
        <h2 id="roci-ins-ov-indexnow"><?php esc_html_e( 'IndexNow', 'rocinante' ); ?></h2>
        <p><?php esc_html_e( 'Last full submission:', 'rocinante' ); ?> <?php echo '' !== $run ? esc_html( $run ) : esc_html__( 'none yet', 'rocinante' ); ?></p>
        <p class="roci-ins-foot"><a href="<?php echo esc_url( roci_indexnow_screen_url() ); ?>"><?php esc_html_e( 'Open IndexNow', 'rocinante' ); ?></a></p>
    </section>
    <?php
}

/**
 * roci_indexnow_submit_all_action()
 *
 * admin-post roci_indexnow_submit_all: nonce + manage_options, the four
 * conditions again (with a fresh loopback), then roci_indexnow_submit_all(
 * 'manual' ). Back to the screen with the outcome.
 */
function roci_indexnow_submit_all_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'rocinante' ), 403 );
    }
    check_admin_referer( 'roci_indexnow_submit_all' );

    if ( '' !== roci_indexnow_manual_block() ) {
        wp_safe_redirect( roci_indexnow_screen_url( array( 'roci_indexnow_done' => 'blocked' ) ) );
        exit;
    }

    $code = roci_indexnow_submit_all( 'manual' );

    wp_safe_redirect( roci_indexnow_screen_url( array( 'roci_indexnow_done' => roci_indexnow_code_ok( $code ) ? 'ok' : 'error' ) ) );
    exit;
}
add_action( 'admin_post_roci_indexnow_submit_all', 'roci_indexnow_submit_all_action' );


// ============================================================
// "CHECK NOW" ON THEME SETTINGS → INTEGRATIONS (1.1.0)
// ============================================================

/** (internal) The "Check now" address, with its nonce. */
function roci_indexnow_check_url() {
    return wp_nonce_url( admin_url( 'admin-post.php?action=roci_indexnow_check' ), 'roci_indexnow_check' );
}

/**
 * roci_indexnow_last_check_text()
 *
 * Internal. The last check as one sentence.
 *
 * @param  array|null $last roci_indexnow_last_check().
 * @return string
 */
function roci_indexnow_last_check_text( $last ) {
    if ( ! get_option( 'blog_public' ) ) {
        return __( 'The key file is not served while the site is hidden from search engines.', 'rocinante' );
    }
    if ( ! $last ) {
        return __( 'Key file: not checked yet.', 'rocinante' );
    }

    $when = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $last['time'] );
    if ( 200 === $last['code'] ) {
        /* translators: %s: date and time. */
        return sprintf( __( 'Key file: answered (checked %s).', 'rocinante' ), $when );
    }

    return $last['code']
        /* translators: 1: HTTP code, 2: date and time. */
        ? sprintf( __( 'Key file: answered with error %1$d (checked %2$s).', 'rocinante' ), $last['code'], $when )
        /* translators: %s: date and time. */
        : sprintf( __( 'Key file: no answer (checked %s).', 'rocinante' ), $when );
}

/**
 * roci_indexnow_check_action()
 *
 * admin-post roci_indexnow_check: manage_options + nonce, one request, then back
 * to the row, where the answer is.
 */
function roci_indexnow_check_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'rocinante' ), 403 );
    }
    check_admin_referer( 'roci_indexnow_check' );

    roci_indexnow_check_now();

    wp_safe_redirect( admin_url( 'admin.php?page=roci-theme-settings&tab=integrations#roci-indexnow-check' ) );
    exit;
}
add_action( 'admin_post_roci_indexnow_check', 'roci_indexnow_check_action' );


// ============================================================
// "PING INDEXNOW" ROW ACTION
// ============================================================

/**
 * roci_indexnow_row_action()
 *
 * On post_row_actions and page_row_actions: "Ping IndexNow", for
 * manage_options, only on rows that pass the gate.
 *
 * @param  array   $actions
 * @param  WP_Post $post
 * @return array
 */
function roci_indexnow_row_action( $actions, $post ) {
    if ( ! current_user_can( 'manage_options' ) || ! roci_indexnow_post_is_eligible( $post ) ) {
        return $actions;
    }

    $url = wp_nonce_url( admin_url( 'admin-post.php?action=roci_indexnow_ping&post=' . (int) $post->ID ), 'roci_indexnow_ping_' . (int) $post->ID );

    $actions['roci_indexnow'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Ping IndexNow', 'rocinante' ) . '</a>';

    return $actions;
}
add_filter( 'post_row_actions', 'roci_indexnow_row_action', 10, 2 );
add_filter( 'page_row_actions', 'roci_indexnow_row_action', 10, 2 );

/**
 * roci_indexnow_ping_action()
 *
 * admin-post roci_indexnow_ping: nonce + manage_options, roci_indexnow_ping_post(),
 * back to the list with the outcome in the query (read by the notice).
 */
function roci_indexnow_ping_action() {
    $post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'rocinante' ), 403 );
    }
    check_admin_referer( 'roci_indexnow_ping_' . $post_id );

    $out  = roci_indexnow_ping_post( $post_id );
    $post = get_post( $post_id );
    $back = wp_get_referer();
    $back = $back ? $back : admin_url( 'edit.php' . ( $post && 'post' !== $post->post_type ? '?post_type=' . $post->post_type : '' ) );

    wp_safe_redirect( add_query_arg( array(
        'roci_indexnow_ping'      => $out['status'],
        'roci_indexnow_code'      => rawurlencode( (string) $out['code'] ),
        'roci_indexnow_reason'    => rawurlencode( (string) $out['reason'] ),
        'roci_indexnow_sent'      => (int) $out['sent'],
        'roci_indexnow_debounced' => (int) $out['debounced'],
    ), remove_query_arg( array( 'roci_indexnow_ping', 'roci_indexnow_code', 'roci_indexnow_reason', 'roci_indexnow_sent', 'roci_indexnow_debounced' ), $back ) ) );
    exit;
}
add_action( 'admin_post_roci_indexnow_ping', 'roci_indexnow_ping_action' );

/**
 * roci_indexnow_ping_notice_text()
 *
 * Internal. The notice for a manual ping result.
 *
 * @param  array $out roci_indexnow_ping_post() shape.
 * @return string Plain text.
 */
function roci_indexnow_ping_notice_text( $out ) {
    switch ( $out['status'] ) {
        case 'sent':
            /* translators: 1: number of URLs, 2: HTTP code or error. */
            $text = sprintf( _n( 'IndexNow: %1$s URL sent → %2$s.', 'IndexNow: %1$s URLs sent → %2$s.', (int) $out['sent'], 'rocinante' ), number_format_i18n( (int) $out['sent'] ), $out['code'] );
            if ( $out['debounced'] ) {
                /* translators: %s: number of URLs. */
                $text .= ' ' . sprintf( _n( '%s more was debounced (pinged in the last 5 minutes).', '%s more were debounced (pinged in the last 5 minutes).', (int) $out['debounced'], 'rocinante' ), number_format_i18n( (int) $out['debounced'] ) );
            }
            return $text;
        case 'debounced':
            return __( 'IndexNow: not sent. This URL was pinged in the last 5 minutes (debounced); try again later.', 'rocinante' );
        default:
            /* translators: %s: the reason, as logged. */
            return sprintf( __( 'IndexNow: not sent (%s).', 'rocinante' ), $out['reason'] );
    }
}

/**
 * roci_indexnow_ping_notice()
 *
 * On admin_notices: the outcome of a row-action ping.
 */
function roci_indexnow_ping_notice() {
    if ( ! isset( $_GET['roci_indexnow_ping'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- display only.
        return;
    }

    // phpcs:disable WordPress.Security.NonceVerification -- display only.
    $out = array(
        'status'    => sanitize_key( wp_unslash( $_GET['roci_indexnow_ping'] ) ),
        'code'      => isset( $_GET['roci_indexnow_code'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['roci_indexnow_code'] ) ) ) : '',
        'reason'    => isset( $_GET['roci_indexnow_reason'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['roci_indexnow_reason'] ) ) ) : '',
        'sent'      => isset( $_GET['roci_indexnow_sent'] ) ? absint( $_GET['roci_indexnow_sent'] ) : 0,
        'debounced' => isset( $_GET['roci_indexnow_debounced'] ) ? absint( $_GET['roci_indexnow_debounced'] ) : 0,
    );
    // phpcs:enable

    $ok    = 'sent' === $out['status'] && ctype_digit( $out['code'] ) && (int) $out['code'] >= 200 && (int) $out['code'] < 300;
    $class = $ok ? 'notice-success' : ( 'sent' === $out['status'] ? 'notice-error' : 'notice-warning' );

    echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( roci_indexnow_ping_notice_text( $out ) ) . '</p></div>';
}
add_action( 'admin_notices', 'roci_indexnow_ping_notice' );

/**
 * roci_indexnow_removable_args()
 *
 * On removable_query_args: the ping outcome args leave the address bar.
 *
 * @param  string[] $args
 * @return string[]
 */
function roci_indexnow_removable_args( $args ) {
    return array_merge( $args, array( 'roci_indexnow_ping', 'roci_indexnow_code', 'roci_indexnow_reason', 'roci_indexnow_sent', 'roci_indexnow_debounced', 'roci_indexnow_done' ) );
}
add_filter( 'removable_query_args', 'roci_indexnow_removable_args' );
