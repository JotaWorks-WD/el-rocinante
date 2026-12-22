<?php
/**
 * Redirects — the admin side (roci-404-log, F2b)
 *
 * Loaded by inc/404-log/404-log.php in the admin only, with the flag.
 *
 *   Insights → Redirects (roci-insights-redirects; the submenu is registered
 *   by roci_insights_menu()): the rule list (source, target, type, hits, last
 *   hit, created), Delete as a row action and in bulk, and "Add redirect".
 *
 *   Insights → 404 log: "Create redirect" under each URL opens the same form
 *   above the table (a form cannot sit inside the list table's own form), the
 *   source filled from the log row and read-only, the query string left off.
 *   A URL a rule already covers shows a "Redirected" badge and its target
 *   instead.
 *
 * Every action checks a nonce and manage_options: add (admin-post
 * roci_redirect_add, nonce roci_redirect_add), delete (the screen's load hook:
 * roci_redirect_delete_{id} for one row, bulk-roci_redirects for bulk).
 * Results come back as a one-time notice per user (transient
 * roci_redirect_notice_{user}, 60 s). A rule whose old address WordPress
 * resolves to a post with its permalink elsewhere adds
 * roci_redirect_source_note() to the success notice (v1.1.0).
 *
 * 1.1.1 (8.36.0) — the screen heading carries its ship name (roci_display_label()).
 *
 * File:    inc/404-log/redirects-admin.php
 * Version: 1.1.1
 * Updated: 2026-12-22
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// URLS + NOTICES
// ============================================================

/**
 * roci_redirects_screen_url()
 *
 * Internal. Insights → Redirects, with optional query args.
 *
 * @param  array $args
 * @return string
 */
function roci_redirects_screen_url( $args = array() ) {
    return admin_url( 'admin.php?' . http_build_query( array_merge( array( 'page' => 'roci-insights-redirects' ), $args ) ) );
}

/**
 * roci_redirect_notice_set()
 *
 * Internal. A one-time notice for the current user.
 *
 * @param string $type    success | error
 * @param string $message Plain text.
 * @param array  $input   The form values to refill after an error.
 */
function roci_redirect_notice_set( $type, $message, $input = array() ) {
    set_transient( 'roci_redirect_notice_' . get_current_user_id(), array( 'type' => $type, 'message' => $message, 'input' => $input ), 60 );
}

/**
 * roci_redirect_notice_take()
 *
 * Internal. The current user's notice, once.
 *
 * @return array|null
 */
function roci_redirect_notice_take() {
    $key    = 'roci_redirect_notice_' . get_current_user_id();
    $notice = get_transient( $key );

    if ( ! is_array( $notice ) ) {
        return null;
    }

    delete_transient( $key );

    return $notice;
}


// ============================================================
// THE FORM
// ============================================================

/**
 * roci_redirect_target_choices()
 *
 * Internal. Published pages and posts (every public post type but media) for
 * the target field's suggestions: path from the domain root => title. The
 * 300 most recently modified.
 *
 * @return array<string, string>
 */
function roci_redirect_target_choices() {
    $types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) );
    $posts = get_posts( array(
        'post_type'        => array_values( $types ),
        'post_status'      => 'publish',
        'numberposts'      => 300,
        'orderby'          => 'modified',
        'order'            => 'DESC',
        'suppress_filters' => false,
    ) );

    $out = array();
    foreach ( $posts as $post ) {
        $path = (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH );
        if ( '' !== $path ) {
            $out[ $path ] = get_the_title( $post );
        }
    }

    return $out;
}

/**
 * roci_redirect_form()
 *
 * The add form. With $source (from a 404 log row) the source is shown
 * read-only and sent hidden; without it the source is typed.
 *
 * @param string $source     The log row's path, or ''.
 * @param string $url_hash   The log row's url_hash, or ''.
 * @param array  $input      Values to refill after an error.
 */
function roci_redirect_form( $source = '', $url_hash = '', $input = array() ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $from_log = '' !== $source;
    $target   = isset( $input['target'] ) ? (string) $input['target'] : '';
    $type     = isset( $input['type'] ) && 302 === (int) $input['type'] ? 302 : 301;
    $typed    = isset( $input['source'] ) && ! $from_log ? (string) $input['source'] : '';
    ?>
    <section class="roci-ins-panel roci-redirect-form" id="roci-create-redirect" aria-labelledby="roci-redirect-form-h">
        <h2 id="roci-redirect-form-h"><?php echo $from_log ? esc_html__( 'Create redirect', 'rocinante' ) : esc_html__( 'Add redirect', 'rocinante' ); ?></h2>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="roci_redirect_add">
            <?php wp_nonce_field( 'roci_redirect_add' ); ?>
            <?php if ( $from_log ) : ?>
                <input type="hidden" name="roci_from" value="log">
                <input type="hidden" name="roci_url_hash" value="<?php echo esc_attr( $url_hash ); ?>">
            <?php endif; ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="roci-redirect-source"><?php esc_html_e( 'Old address', 'rocinante' ); ?></label></th>
                    <td>
                        <?php if ( $from_log ) : ?>
                            <input type="text" id="roci-redirect-source" name="roci_source" class="regular-text code" value="<?php echo esc_attr( $source ); ?>" readonly>
                            <p class="description"><?php esc_html_e( 'From the 404 log. Any query string (such as ?utm=…) is left off, so every version of the address redirects.', 'rocinante' ); ?></p>
                        <?php else : ?>
                            <input type="text" id="roci-redirect-source" name="roci_source" class="regular-text code" value="<?php echo esc_attr( $typed ); ?>" placeholder="/old-page" required>
                            <p class="description"><?php esc_html_e( 'A path on this site, such as /old-page. Add a query string only if the rule should match just that query.', 'rocinante' ); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="roci-redirect-target"><?php esc_html_e( 'New address', 'rocinante' ); ?></label></th>
                    <td>
                        <input type="text" id="roci-redirect-target" name="roci_target" class="regular-text code" value="<?php echo esc_attr( $target ); ?>" list="roci-redirect-targets" placeholder="/new-page" autocomplete="off" required<?php echo $from_log ? ' autofocus' : ''; ?>>
                        <datalist id="roci-redirect-targets">
                            <?php foreach ( roci_redirect_target_choices() as $path => $title ) : ?>
                                <option value="<?php echo esc_attr( $path ); ?>"><?php echo esc_html( $title ); ?></option>
                            <?php endforeach; ?>
                        </datalist>
                        <p class="description"><?php esc_html_e( 'Start typing to pick a page or post, or type a path on this site.', 'rocinante' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Type', 'rocinante' ); ?></th>
                    <td>
                        <fieldset>
                            <legend class="screen-reader-text"><?php esc_html_e( 'Type', 'rocinante' ); ?></legend>
                            <label><input type="radio" name="roci_type" value="301" <?php checked( $type, 301 ); ?>> <?php esc_html_e( '301 — moved for good (the usual choice)', 'rocinante' ); ?></label><br>
                            <label><input type="radio" name="roci_type" value="302" <?php checked( $type, 302 ); ?>> <?php esc_html_e( '302 — temporary', 'rocinante' ); ?></label>
                        </fieldset>
                    </td>
                </tr>
            </table>
            <?php submit_button( $from_log ? __( 'Create redirect', 'rocinante' ) : __( 'Add redirect', 'rocinante' ), 'primary', 'submit', false ); ?>
            <?php if ( $from_log ) : ?>
                <a class="button" href="<?php echo esc_url( remove_query_arg( 'redirect_hash' ) ); ?>"><?php esc_html_e( 'Cancel', 'rocinante' ); ?></a>
            <?php endif; ?>
        </form>
    </section>
    <?php
}

/**
 * roci_redirect_add_action()
 *
 * admin-post roci_redirect_add: nonce + manage_options, then
 * roci_redirect_add() (which purges the page cache), a notice, and back to
 * the screen the form was on (the 404 log without its form, or Redirects).
 */
function roci_redirect_add_action() {
    check_admin_referer( 'roci_redirect_add' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'rocinante' ), 403 );
    }

    $source   = isset( $_POST['roci_source'] ) ? sanitize_text_field( wp_unslash( $_POST['roci_source'] ) ) : '';
    $target   = isset( $_POST['roci_target'] ) ? sanitize_text_field( wp_unslash( $_POST['roci_target'] ) ) : '';
    $type     = isset( $_POST['roci_type'] ) ? absint( $_POST['roci_type'] ) : 301;
    $from_log = isset( $_POST['roci_from'] ) && 'log' === $_POST['roci_from'];
    $hash     = isset( $_POST['roci_url_hash'] ) ? sanitize_key( wp_unslash( $_POST['roci_url_hash'] ) ) : '';

    $result = roci_redirect_add( $source, $target, $type );
    $back   = wp_get_referer() ? wp_get_referer() : ( $from_log ? roci_insights_404_url() : roci_redirects_screen_url() );

    if ( is_wp_error( $result ) ) {
        roci_redirect_notice_set( 'error', $result->get_error_message(), array( 'source' => $source, 'target' => $target, 'type' => $type ) );
        wp_safe_redirect( $back . ( $from_log ? '#roci-create-redirect' : '' ) );
        exit;
    }

    $rule = roci_redirects()[ $result ];
    /* translators: 1: old address, 2: new address. */
    $message = sprintf( __( 'Redirect added: %1$s → %2$s.', 'rocinante' ), $rule['source'], $rule['target'] );
    $note    = roci_redirect_source_note( $rule['source'] );
    roci_redirect_notice_set( 'success', '' !== $note ? $message . ' ' . $note : $message );

    wp_safe_redirect( $from_log ? remove_query_arg( 'redirect_hash', $back ) : $back );
    exit;
}
add_action( 'admin_post_roci_redirect_add', 'roci_redirect_add_action' );


// ============================================================
// INSIGHTS → REDIRECTS
// ============================================================

/**
 * roci_redirects_load()
 *
 * On the screen's load hook (registered by roci_insights_menu()): loads the
 * list table and handles Delete — one row (nonce roci_redirect_delete_{id})
 * or bulk (bulk-roci_redirects) — with manage_options, then redirects.
 */
function roci_redirects_load() {
    require_once get_template_directory() . '/inc/404-log/class-roci-redirects-table.php';

    $table  = new Roci_Redirects_Table();
    $action = $table->current_action();

    if ( 'delete' !== $action ) {
        return;
    }

    if ( isset( $_REQUEST['rule'] ) && ! is_array( $_REQUEST['rule'] ) ) {
        $ids = array( sanitize_key( wp_unslash( $_REQUEST['rule'] ) ) );
        check_admin_referer( 'roci_redirect_delete_' . $ids[0] );
    } else {
        check_admin_referer( 'bulk-roci_redirects' );
        $ids = isset( $_REQUEST['rule'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_REQUEST['rule'] ) ) : array();
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'rocinante' ), 403 );
    }

    $deleted = roci_redirect_delete( $ids );

    /* translators: %d: number of redirects. */
    roci_redirect_notice_set( 'success', sprintf( _n( '%d redirect deleted.', '%d redirects deleted.', $deleted, 'rocinante' ), $deleted ) );

    wp_safe_redirect( roci_redirects_screen_url() );
    exit;
}

/**
 * roci_redirects_screen()
 *
 * Insights → Redirects.
 */
function roci_redirects_screen() {
    if ( ! current_user_can( roci_insights_capability() ) ) {
        return;
    }
    roci_insights_styles();

    $table = new Roci_Redirects_Table();
    $table->prepare_items();
    $notice = roci_redirect_notice_take();
    ?>
    <div class="wrap roci-ins">
        <h1><?php echo esc_html( roci_display_label( __( 'Redirects', 'rocinante' ), 'redirects' ) ); ?></h1>
        <?php if ( $notice ) : ?>
            <div class="notice notice-<?php echo 'error' === $notice['type'] ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
        <?php endif; ?>
        <p><?php esc_html_e( 'Old addresses sent on to the right page. Each one is a single hop, matched exactly. Create one from a row of the 404 log, or add one below.', 'rocinante' ); ?></p>
        <form method="post">
            <input type="hidden" name="page" value="roci-insights-redirects">
            <?php $table->display(); ?>
        </form>
        <?php roci_redirect_form( '', '', $notice && 'error' === $notice['type'] ? $notice['input'] : array() ); ?>
    </div>
    <?php
}


// ============================================================
// THE 404 LOG — the form above the table
// ============================================================

/**
 * roci_redirect_log_panel()
 *
 * Called by roci_404_log_screen() above the table: the notice, and — when
 * the request names a log row (?redirect_hash=) that no rule covers yet —
 * the "Create redirect" form with that row's path.
 */
function roci_redirect_log_panel() {
    global $wpdb;

    $notice = roci_redirect_notice_take();
    if ( $notice ) {
        echo '<div class="notice notice-' . ( 'error' === $notice['type'] ? 'error' : 'success' ) . ' is-dismissible"><p>' . esc_html( $notice['message'] ) . '</p></div>';
    }

    $hash = isset( $_GET['redirect_hash'] ) ? sanitize_key( wp_unslash( $_GET['redirect_hash'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- shows a form, changes nothing.

    if ( ! preg_match( '/^[a-f0-9]{32}$/', $hash ) || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $table = roci_404_log_table();
    $url   = (string) $wpdb->get_var( $wpdb->prepare( "SELECT url FROM {$table} WHERE url_hash = %s ORDER BY last_seen DESC LIMIT 1", $hash ) ); // phpcs:ignore WordPress.DB

    if ( '' === $url ) {
        return;
    }

    $src = roci_redirect_normalize_source( (string) wp_parse_url( $url, PHP_URL_PATH ) );
    if ( is_wp_error( $src ) || null !== roci_redirect_match( $src['path'] ) ) {
        return;
    }

    roci_redirect_form( $src['path'], $hash, $notice && 'error' === $notice['type'] ? $notice['input'] : array() );
}
