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
 *   Insights → 404 log: "Redirect" on a row opens a panel under it (8.46.0,
 *   dist/js/redirect-panel.js, which copies roci_redirect_panel_template()).
 *   Without JavaScript the same link opens the form above the table (a form
 *   cannot sit inside the list table's own form). Either way the source comes
 *   from the log row and the query string is left off.
 *
 *   "Delete redirect" on a Redirected row asks first: in a dialog, or without
 *   JavaScript above the table (roci_redirect_delete_panel()). Both end in the
 *   Redirects screen's own delete, with its nonce and capability.
 *
 * SAVING (8.46.0). Both forms and the panel go through roci_redirect_try():
 * the save guards, then a check of the new address. An address that does not
 * exist is refused. One that redirects comes back with a button for the final
 * address. Only one that could not be checked comes back with a box to tick
 * (roci_redirect_accept_label()); the usual button then saves it.
 *
 * Every action checks a nonce and manage_options: add (admin-post
 * roci_redirect_add) and the panel's three requests (admin-ajax
 * roci_redirect_open, roci_redirect_search, roci_redirect_save), all with the
 * nonce roci_redirect_add; delete (the screen's load hook:
 * roci_redirect_delete_{id} for one row, bulk-roci_redirects for bulk).
 * Results come back as a one-time notice per user (transient
 * roci_redirect_notice_{user}, 60 s). A rule whose old address WordPress
 * resolves to a post with its permalink elsewhere adds
 * roci_redirect_source_note() to the success notice (v1.1.0).
 *
 * 1.1.1 (8.36.0) — the screen heading carries its ship name (roci_display_label()).
 *
 * 1.2.0 (8.46.0): the panel, the suggestions, the check, Delete redirect. An
 * address with percent codes (/caf%C3%A9/) keeps them when it is posted.
 *
 * 1.2.1 (8.46.1): the box replaces the "Save … anyway" button.
 *
 * File:    inc/404-log/redirects-admin.php
 * Version: 1.2.1
 * Updated: 2026-12-29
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
 * @param string $type    success | warning (8.46.0) | error
 * @param string $message Plain text.
 * @param array  $input   The form values to refill unless it was a success.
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

/**
 * roci_redirect_notice_print()
 *
 * Internal. Prints a notice; returns the values to refill the form with.
 *
 * @param  array|null $notice
 * @return array
 */
function roci_redirect_notice_print( $notice ) {
    if ( ! $notice ) {
        return array();
    }

    $type = in_array( $notice['type'], array( 'error', 'warning' ), true ) ? $notice['type'] : 'success';
    echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $notice['message'] ) . '</p></div>';

    return 'success' !== $type && is_array( $notice['input'] ) ? $notice['input'] : array();
}

/**
 * roci_redirect_posted()
 *
 * Internal. An address from the request, as typed: percent codes kept (which
 * sanitize_text_field() would remove). The normalizers refuse spaces and
 * control characters, and every output is escaped.
 *
 * @param  string $name
 * @return string
 */
function roci_redirect_posted( $name ) {
    // phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- each caller checks its nonce; see above.
    $value = isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? trim( wp_unslash( $_POST[ $name ] ) ) : '';
    // phpcs:enable

    return substr( wp_check_invalid_utf8( $value ), 0, 2000 );
}

/**
 * roci_redirect_log_row()
 *
 * Internal. A log row by its hash: its URL, kind, and the old address a
 * redirect gets (no query string, except on the home address).
 *
 * @param  string $hash
 * @return array|null url, kind, source.
 */
function roci_redirect_log_row( $hash ) {
    global $wpdb;

    if ( ! preg_match( '/^[a-f0-9]{32}$/', (string) $hash ) ) {
        return null;
    }

    $table = roci_404_log_table();
    $row   = $wpdb->get_row( $wpdb->prepare( "SELECT url, kind FROM {$table} WHERE url_hash = %s ORDER BY last_seen DESC LIMIT 1", $hash ), ARRAY_A ); // phpcs:ignore WordPress.DB

    return is_array( $row ) && '' !== (string) $row['url'] ? $row + array( 'source' => roci_404_address( $row['url'] )['address'] ) : null;
}


// ============================================================
// THE FORM
// ============================================================

/**
 * roci_redirect_target_choices()
 *
 * Internal. Published pages and posts (every public post type but media) for
 * the target field's suggestions without JavaScript: path from the domain
 * root => title. The 300 most recently modified. With JavaScript the field
 * searches every title instead (8.46.0).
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
 * @param string $source      The log row's path, or ''.
 * @param string $url_hash    The log row's url_hash, or ''.
 * @param array  $input       Values to refill after an error; 'ask' (8.46.0) =
 *                            the check's answer to decide on: status, final.
 * @param array  $suggestions roci_redirect_suggestions() (8.46.0).
 */
function roci_redirect_form( $source = '', $url_hash = '', $input = array(), $suggestions = array() ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $from_log = '' !== $source;
    $target   = isset( $input['target'] ) ? (string) $input['target'] : '';
    $type     = isset( $input['type'] ) && 302 === (int) $input['type'] ? 302 : 301;
    $typed    = isset( $input['source'] ) && ! $from_log ? (string) $input['source'] : '';
    $ask      = isset( $input['ask'] ) && is_array( $input['ask'] ) ? $input['ask'] : array();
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
                <?php if ( $suggestions ) : ?>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Suggestions', 'rocinante' ); ?></th>
                        <td>
                            <ul>
                                <?php foreach ( $suggestions as $s ) : ?>
                                    <li><a href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( $s['path'] ) ) . '#roci-create-redirect' ); ?>"><?php echo esc_html( $s['title'] ); ?></a> <code><?php echo esc_html( $s['path'] ); ?></code> (<?php echo esc_html( roci_redirect_why_label( $s['why'] ) ); ?>)</li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="description"><?php esc_html_e( 'Choosing one fills in the new address. Nothing is saved yet.', 'rocinante' ); ?></p>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <th scope="row"><label for="roci-redirect-target"><?php esc_html_e( 'New address', 'rocinante' ); ?></label></th>
                    <td>
                        <div class="roci-redirect-combo">
                            <input type="text" id="roci-redirect-target" name="roci_target" class="regular-text code" value="<?php echo esc_attr( $target ); ?>" list="roci-redirect-targets" placeholder="/new-page" autocomplete="off" aria-describedby="roci-redirect-target-d" data-roci-search required<?php echo $from_log ? ' autofocus' : ''; ?>>
                        </div>
                        <datalist id="roci-redirect-targets">
                            <?php foreach ( roci_redirect_target_choices() as $path => $title ) : ?>
                                <option value="<?php echo esc_attr( $path ); ?>"><?php echo esc_html( $title ); ?></option>
                            <?php endforeach; ?>
                        </datalist>
                        <p class="description" id="roci-redirect-target-d"><?php esc_html_e( 'Start typing a title to pick a page or post, or type a path on this site.', 'rocinante' ); ?></p>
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
            <?php if ( $ask && 'unsure' === $ask['status'] ) : ?>
                <div class="roci-redirect-ask">
                    <label class="roci-redirect-accept"><input type="checkbox" name="roci_accept" value="unsure" autocomplete="off"> <span><?php echo esc_html( roci_redirect_accept_label() ); ?></span></label>
                </div>
            <?php endif; ?>
            <?php submit_button( $from_log ? __( 'Create redirect', 'rocinante' ) : __( 'Add redirect', 'rocinante' ), 'primary', 'submit', false ); ?>
            <?php if ( $ask && ! empty( $ask['final'] ) ) : ?>
                <button type="submit" class="button" name="roci_use" value="<?php echo esc_attr( $ask['final'] ); ?>"><?php echo esc_html( roci_redirect_use_label( $ask['final'] ) ); ?></button>
            <?php endif; ?>
            <?php if ( $from_log ) : ?>
                <a class="button" href="<?php echo esc_url( remove_query_arg( array( 'redirect_hash', 'redirect_to' ) ) ); ?>"><?php esc_html_e( 'Cancel', 'rocinante' ); ?></a>
            <?php endif; ?>
        </form>
    </section>
    <?php
}

/**
 * roci_redirect_use_label()
 *
 * Internal. The button that takes the address the check ended at.
 *
 * @param  string $final
 * @return string Plain text.
 */
function roci_redirect_use_label( $final ) {
    /* translators: %s: an address. */
    return sprintf( __( 'Use %s', 'rocinante' ), $final );
}

/**
 * roci_redirect_accept_label()
 *
 * Internal. The box to tick before an address that could not be checked is
 * saved. Never shown for any other answer.
 *
 * @return string Plain text.
 */
function roci_redirect_accept_label() {
    return __( "I understand the new address couldn't be checked; save anyway", 'rocinante' );
}

/**
 * roci_redirect_add_action()
 *
 * admin-post roci_redirect_add: nonce + manage_options, then
 * roci_redirect_try() (guards, check, save), a notice, and back to the screen
 * the form was on (the 404 log without its form, or Redirects).
 */
function roci_redirect_add_action() {
    check_admin_referer( 'roci_redirect_add' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'rocinante' ), 403 );
    }

    $use      = roci_redirect_posted( 'roci_use' );
    $target   = '' !== $use ? $use : roci_redirect_posted( 'roci_target' );
    $type     = isset( $_POST['roci_type'] ) ? absint( $_POST['roci_type'] ) : 301;
    $accept   = isset( $_POST['roci_accept'] ) && '' === $use ? sanitize_key( wp_unslash( $_POST['roci_accept'] ) ) : '';
    $from_log = isset( $_POST['roci_from'] ) && 'log' === $_POST['roci_from'];
    $row      = $from_log ? roci_redirect_log_row( isset( $_POST['roci_url_hash'] ) ? sanitize_key( wp_unslash( $_POST['roci_url_hash'] ) ) : '' ) : null;
    $source   = $row ? $row['source'] : roci_redirect_posted( 'roci_source' );

    $result = roci_redirect_try( $source, $target, $type, $accept );
    $back   = wp_get_referer() ? wp_get_referer() : ( $from_log ? roci_insights_404_url() : roci_redirects_screen_url() );

    if ( 'saved' === $result['status'] ) {
        roci_redirect_notice_set( 'success', $result['message'] );
        wp_safe_redirect( $from_log ? remove_query_arg( array( 'redirect_hash', 'redirect_to' ), $back ) : $back );
        exit;
    }

    $input = array( 'source' => $source, 'target' => $target, 'type' => $type );
    if ( 'refused' !== $result['status'] ) {
        $input['ask'] = array( 'status' => $result['status'], 'final' => $result['final'] );
    }

    roci_redirect_notice_set( 'refused' === $result['status'] ? 'error' : 'warning', $result['message'], $input );
    wp_safe_redirect( $back . ( $from_log ? '#roci-create-redirect' : '' ) );
    exit;
}
add_action( 'admin_post_roci_redirect_add', 'roci_redirect_add_action' );


// ============================================================
// THE PANEL ON THE ROW (8.46.0)
// ============================================================

/**
 * roci_redirect_script()
 *
 * On admin_enqueue_scripts: redirect-panel.js and its words, on the 404 log
 * and Redirects screens, for people who can add redirects.
 */
function roci_redirect_script() {
    $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

    if ( ! in_array( $page, array( 'roci-insights-404-log', 'roci-insights-redirects' ), true ) || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $file = '/dist/js/redirect-panel.js';
    wp_enqueue_script( 'roci-redirect-panel', get_template_directory_uri() . $file, array(), filemtime( get_template_directory() . $file ), true );
    wp_localize_script( 'roci-redirect-panel', 'rociRedirectPanel', array(
        'ajax'     => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'roci_redirect_add' ),
        'checking' => __( 'Checking the new address…', 'rocinante' ),
        'failed'   => __( 'The site did not answer. Try again, or reload the page.', 'rocinante' ),
        'results'  => __( 'Pages and posts', 'rocinante' ),
        /* translators: %s: an address. */
        'chosen'   => __( 'New address: %s. Not saved yet.', 'rocinante' ),
        /* translators: %d: number of suggestions. */
        'offered'  => __( 'Suggestions: %d.', 'rocinante' ),
    ) );
}
add_action( 'admin_enqueue_scripts', 'roci_redirect_script' );

/**
 * roci_redirect_panel_template()
 *
 * Called by roci_404_log_screen() under the table: the panel, inert until the
 * script copies it into a row. Its fields have no names, because the table
 * sits in a form of its own.
 */
function roci_redirect_panel_template() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    ?>
    <template id="roci-redirect-panel">
        <div class="roci-redirect-panel" role="group" aria-labelledby="roci-rp-title">
            <h2 id="roci-rp-title"><?php esc_html_e( 'Create redirect', 'rocinante' ); ?></h2>
            <div class="roci-redirect-field">
                <label for="roci-rp-source"><?php esc_html_e( 'Old address', 'rocinante' ); ?></label>
                <input type="text" id="roci-rp-source" class="code" readonly>
            </div>
            <div class="roci-redirect-suggest" hidden>
                <p id="roci-rp-suggest"><?php esc_html_e( 'Suggestions', 'rocinante' ); ?></p>
                <ul aria-labelledby="roci-rp-suggest"></ul>
            </div>
            <div class="roci-redirect-field">
                <label for="roci-rp-target"><?php esc_html_e( 'New address', 'rocinante' ); ?></label>
                <div class="roci-redirect-combo">
                    <input type="text" id="roci-rp-target" class="code" placeholder="/new-page" autocomplete="off" aria-describedby="roci-rp-help" data-roci-search>
                </div>
                <p class="description" id="roci-rp-help"><?php esc_html_e( 'Start typing a title to pick a page or post, or type a path on this site.', 'rocinante' ); ?></p>
            </div>
            <div class="roci-redirect-field">
                <label for="roci-rp-type"><?php esc_html_e( 'Type', 'rocinante' ); ?></label>
                <select id="roci-rp-type">
                    <option value="301"><?php esc_html_e( '301 — moved for good (the usual choice)', 'rocinante' ); ?></option>
                    <option value="302"><?php esc_html_e( '302 — temporary', 'rocinante' ); ?></option>
                </select>
            </div>
            <div class="roci-redirect-ask" hidden>
                <p id="roci-rp-message"></p>
                <button type="button" class="button" data-roci-do="use" hidden></button>
                <label class="roci-redirect-accept" hidden><input type="checkbox" id="roci-rp-accept" autocomplete="off"> <span><?php echo esc_html( roci_redirect_accept_label() ); ?></span></label>
            </div>
            <button type="button" class="button button-primary" data-roci-do="save"><?php esc_html_e( 'Create redirect', 'rocinante' ); ?></button>
            <button type="button" class="button" data-roci-do="cancel"><?php esc_html_e( 'Cancel', 'rocinante' ); ?></button>
        </div>
    </template>
    <?php
}

/**
 * roci_redirect_ajax_allowed()
 *
 * Internal. The nonce and the capability, for each of the panel's requests;
 * answers 403 and stops without them.
 */
function roci_redirect_ajax_allowed() {
    if ( ! check_ajax_referer( 'roci_redirect_add', 'nonce', false ) ) {
        wp_send_json_error( __( 'This page has been open too long. Reload it and try again.', 'rocinante' ), 403 );
    }
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'You do not have permission to do that.', 'rocinante' ), 403 );
    }
}

/**
 * roci_redirect_ajax_row()
 *
 * Internal. The log row a request is about; answers 404 and stops without one.
 *
 * @return array roci_redirect_log_row().
 */
function roci_redirect_ajax_row() {
    $row = roci_redirect_log_row( isset( $_POST['hash'] ) ? sanitize_key( wp_unslash( $_POST['hash'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification -- checked by the caller.
    if ( null === $row ) {
        wp_send_json_error( __( 'That address is no longer in the log. Reload the page.', 'rocinante' ), 404 );
    }

    return $row;
}

/**
 * roci_redirect_ajax_open()
 *
 * admin-ajax roci_redirect_open: a row's old address and its suggestions.
 */
function roci_redirect_ajax_open() {
    roci_redirect_ajax_allowed();
    $row = roci_redirect_ajax_row();

    wp_send_json_success( array(
        'source'      => $row['source'],
        'suggestions' => array_map( function ( $s ) {
            return array( 'title' => $s['title'], 'path' => $s['path'], 'why' => roci_redirect_why_label( $s['why'] ) );
        }, roci_redirect_suggestions( $row['url'], $row['kind'] ) ),
    ) );
}
add_action( 'wp_ajax_roci_redirect_open', 'roci_redirect_ajax_open' );

/**
 * roci_redirect_ajax_search()
 *
 * admin-ajax roci_redirect_search: pages and posts by title, and what to say.
 */
function roci_redirect_ajax_search() {
    roci_redirect_ajax_allowed();

    $found = roci_redirect_search( roci_redirect_posted( 'term' ) );
    $n     = count( $found['items'] );

    if ( ! $n ) {
        $say = __( 'No title matches. You can still type an address.', 'rocinante' );
    } elseif ( $found['total'] > $n ) {
        /* translators: 1: results shown, 2: results in all. */
        $say = sprintf( __( 'The first %1$s of %2$s results. Type more to narrow them down, or use the arrow keys to choose.', 'rocinante' ), number_format_i18n( $n ), number_format_i18n( $found['total'] ) );
    } else {
        /* translators: %s: number of results. */
        $say = sprintf( _n( '%s result. Use the arrow keys to choose.', '%s results. Use the arrow keys to choose.', $n, 'rocinante' ), number_format_i18n( $n ) );
    }

    wp_send_json_success( array( 'items' => $found['items'], 'say' => $say ) );
}
add_action( 'wp_ajax_roci_redirect_search', 'roci_redirect_ajax_search' );

/**
 * roci_redirect_ajax_save()
 *
 * admin-ajax roci_redirect_save: roci_redirect_try(), and once saved, the new
 * cells of every row on the page the redirect covers, the views' counts and
 * the menu badge.
 */
function roci_redirect_ajax_save() {
    roci_redirect_ajax_allowed();
    $row = roci_redirect_ajax_row();

    // phpcs:disable WordPress.Security.NonceVerification -- checked above.
    $target = roci_redirect_posted( 'target' );
    $type   = isset( $_POST['type'] ) ? absint( $_POST['type'] ) : 301;
    $accept = isset( $_POST['accept'] ) ? sanitize_key( wp_unslash( $_POST['accept'] ) ) : '';
    $shown  = isset( $_POST['rows'] ) ? array_map( 'sanitize_key', array_filter( explode( ',', (string) wp_unslash( $_POST['rows'] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
    // phpcs:enable

    $result = roci_redirect_try( $row['source'], $target, $type, $accept );
    $out    = array( 'status' => $result['status'], 'message' => $result['message'], 'final' => $result['final'], 'use' => '' !== $result['final'] ? roci_redirect_use_label( $result['final'] ) : '' );

    if ( 'saved' === $result['status'] ) {
        require_once get_template_directory() . '/inc/404-log/class-roci-404-log-table.php';

        $back = roci_404_log_back();
        parse_str( (string) wp_parse_url( $back, PHP_URL_QUERY ), $query );

        $out['rows'] = array();
        foreach ( roci_404_rows() as $item ) {
            if ( $result['id'] === $item['redirect'] && in_array( $item['url_hash'], $shown, true ) ) {
                $out['rows'][ $item['url_hash'] ] = array( 'kind' => Roci_404_Log_Table::kind( $item ), 'decision' => Roci_404_Log_Table::decision( $item, $back ) );
            }
        }
        $out['counts'] = array_map( 'number_format_i18n', roci_404_counts( Roci_404_Log_Table::filters( $query ) ) );
        $out['badge']  = roci_404_badge();
    }

    wp_send_json_success( $out );
}
add_action( 'wp_ajax_roci_redirect_save', 'roci_redirect_ajax_save' );


// ============================================================
// DELETE REDIRECT, FROM THE 404 LOG (8.46.0)
// ============================================================

/**
 * roci_redirect_delete_url()
 *
 * Internal. The Redirects screen's own delete, coming back to the 404 log.
 *
 * @param  string $id
 * @return string
 */
function roci_redirect_delete_url( $id ) {
    return wp_nonce_url( roci_redirects_screen_url( array( 'action' => 'delete', 'rule' => $id, 'roci_from' => 'log' ) ), 'roci_redirect_delete_' . $id );
}

/**
 * roci_redirect_delete_question()
 *
 * Internal. What is asked before a redirect is deleted.
 *
 * @param  string $id
 * @return string Plain text; '' when it does not exist.
 */
function roci_redirect_delete_question( $id ) {
    $rules = roci_redirects();

    if ( ! isset( $rules[ $id ] ) ) {
        return '';
    }

    /* translators: 1: old address, 2: new address. */
    return sprintf( __( 'Delete the redirect from %1$s to %2$s? Visitors to the old address will get “page not found” again.', 'rocinante' ), $rules[ $id ]['source'], $rules[ $id ]['target'] );
}

/**
 * roci_redirect_delete_panel()
 *
 * Above the table, without JavaScript (?delete_redirect=): asks first.
 */
function roci_redirect_delete_panel() {
    $id  = isset( $_GET['delete_redirect'] ) ? sanitize_key( wp_unslash( $_GET['delete_redirect'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- asks, changes nothing.
    $ask = '' !== $id && current_user_can( 'manage_options' ) ? roci_redirect_delete_question( $id ) : '';

    if ( '' === $ask ) {
        return;
    }
    ?>
    <div class="notice notice-warning inline" id="roci-delete-redirect">
        <p><?php echo esc_html( $ask ); ?></p>
        <p><a class="button" href="<?php echo esc_url( roci_redirect_delete_url( $id ) ); ?>"><?php esc_html_e( 'Delete redirect', 'rocinante' ); ?></a> <a class="button" href="<?php echo esc_url( remove_query_arg( 'delete_redirect' ) ); ?>"><?php esc_html_e( 'Cancel', 'rocinante' ); ?></a></p>
    </div>
    <?php
}

/**
 * roci_redirect_deleted_message()
 *
 * Internal. Where an address went when its redirect was deleted.
 *
 * @param  string $source
 * @return string Plain text.
 */
function roci_redirect_deleted_message( $source ) {
    $key    = roci_404_address( $source )['key'];
    $states = array();
    foreach ( roci_404_rows() as $row ) {
        if ( $key === $row['key'] ) {
            $states[ $row['status'] ] = true;
        }
    }

    if ( isset( $states['check'] ) ) {
        /* translators: %s: an address. */
        return sprintf( __( 'Redirect deleted. %s is back in To check.', 'rocinante' ), $source );
    }
    if ( isset( $states['okay'] ) ) {
        /* translators: %s: an address. */
        return sprintf( __( 'Redirect deleted. %s is now under Okay, because a rule covers it or it was marked as okay.', 'rocinante' ), $source );
    }

    return __( 'Redirect deleted.', 'rocinante' );
}


// ============================================================
// INSIGHTS → REDIRECTS
// ============================================================

/**
 * roci_redirects_load()
 *
 * On the screen's load hook (registered by roci_insights_menu()): loads the
 * list table and handles Delete — one row (nonce roci_redirect_delete_{id})
 * or bulk (bulk-roci_redirects) — with manage_options, then redirects. With
 * roci_from=log (one row, 8.46.0) back to the 404 log.
 */
function roci_redirects_load() {
    require_once get_template_directory() . '/inc/404-log/class-roci-redirects-table.php';

    $table  = new Roci_Redirects_Table();
    $action = $table->current_action();

    if ( 'delete' !== $action ) {
        return;
    }

    $from_log = false;
    if ( isset( $_REQUEST['rule'] ) && ! is_array( $_REQUEST['rule'] ) ) {
        $ids = array( sanitize_key( wp_unslash( $_REQUEST['rule'] ) ) );
        check_admin_referer( 'roci_redirect_delete_' . $ids[0] );
        $from_log = isset( $_REQUEST['roci_from'] ) && 'log' === $_REQUEST['roci_from'];
    } else {
        check_admin_referer( 'bulk-roci_redirects' );
        $ids = isset( $_REQUEST['rule'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_REQUEST['rule'] ) ) : array();
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'rocinante' ), 403 );
    }

    $rules   = roci_redirects();
    $deleted = roci_redirect_delete( $ids );

    if ( $from_log && $deleted ) {
        roci_redirect_notice_set( 'success', roci_redirect_deleted_message( $rules[ $ids[0] ]['source'] ) );
    } else {
        /* translators: %d: number of redirects. */
        roci_redirect_notice_set( 'success', sprintf( _n( '%d redirect deleted.', '%d redirects deleted.', $deleted, 'rocinante' ), $deleted ) );
    }

    wp_safe_redirect( $from_log ? roci_404_log_back() : roci_redirects_screen_url() );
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
    ?>
    <div class="wrap roci-ins">
        <h1><?php echo esc_html( roci_display_label( __( 'Redirects', 'rocinante' ), 'redirects' ) ); ?></h1>
        <?php $input = roci_redirect_notice_print( roci_redirect_notice_take() ); ?>
        <p><?php esc_html_e( 'Old addresses sent on to the right page. Each one is a single hop, matched exactly. Create one from a row of the 404 log, or add one below.', 'rocinante' ); ?></p>
        <form method="post">
            <input type="hidden" name="page" value="roci-insights-redirects">
            <?php $table->display(); ?>
        </form>
        <?php roci_redirect_form( '', '', $input ); ?>
    </div>
    <?php
}


// ============================================================
// THE 404 LOG — above the table
// ============================================================

/**
 * roci_redirect_log_panel()
 *
 * Called by roci_404_log_screen() above the table: the notice, the question
 * before a delete, and — when the request names a log row (?redirect_hash=)
 * that no rule covers yet — the "Create redirect" form with that row's
 * address, its suggestions and, after choosing one, ?redirect_to= filled in.
 */
function roci_redirect_log_panel() {
    $input = roci_redirect_notice_print( roci_redirect_notice_take() );

    roci_redirect_delete_panel();

    // phpcs:disable WordPress.Security.NonceVerification -- shows a form, changes nothing.
    $hash = isset( $_GET['redirect_hash'] ) ? sanitize_key( wp_unslash( $_GET['redirect_hash'] ) ) : '';
    $to   = isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ? wp_check_invalid_utf8( wp_unslash( $_GET['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- escaped in the form.
    // phpcs:enable

    $row = '' !== $hash && current_user_can( 'manage_options' ) ? roci_redirect_log_row( $hash ) : null;
    if ( null === $row || null !== roci_redirect_match( $row['source'] ) ) {
        return;
    }

    if ( ! $input && '' !== $to ) {
        $input = array( 'target' => $to );
    }

    roci_redirect_form( $row['source'], $hash, $input, roci_redirect_suggestions( $row['url'], $row['kind'] ) );
}
