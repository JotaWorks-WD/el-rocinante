<?php
/**
 * 404 Decisions — the admin side (roci-404-log, 8.45.0)
 *
 * Loaded by inc/404-log/404-log.php in the admin only, with the flag. On
 * Insights → 404 log:
 *   - "Mark as okay" and "Move back to To check", on a row or in bulk, and
 *     "Undo" in the notice after marking (roci_404_decide(), called by the
 *     screen's load hook);
 *   - the "Always okay" panel under the table: the rules with a Delete button,
 *     the suggested rules, and the form, which shows what a rule matches
 *     before it can be saved (roci_404_rules_panel());
 *   - the menu badge (roci_404_badge()).
 *
 * Marks check a nonce and roci_insights_capability(), like the log's Delete.
 * Rules need manage_options, like redirects.
 *
 * 1.1.0 (8.46.2): a bulk action on the whole view (roci_all=1, "Select all N in
 * this view"). roci_404_all_ask() keeps the view's rows as they are at that
 * moment, roci_404_all_question() asks on a page of its own, with the number,
 * and roci_404_all_do() does it to those rows and no others.
 *
 * File:    inc/404-log/decisions-admin.php
 * Version: 1.1.0
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// MARK, MOVE BACK, UNDO
// ============================================================

/**
 * roci_404_decide()
 *
 * One row (nonce roci_404_decide_{hash}), bulk (bulk-roci_404_urls) or the
 * notice's Undo (roci_404_undo); then redirects.
 *
 * @param string $action okay | unokay | undo_okay.
 */
function roci_404_decide( $action ) {
    $given  = isset( $_REQUEST['url_hash'] ) ? wp_unslash( $_REQUEST['url_hash'] ) : array(); // phpcs:ignore WordPress.Security -- checked below; each value must be 32 hex characters.
    $hashes = array_values( array_filter( array_map( 'strval', (array) $given ), function ( $h ) {
        return (bool) preg_match( '/^[a-f0-9]{32}$/', $h );
    } ) );

    if ( 'undo_okay' === $action ) {
        check_admin_referer( 'roci_404_undo' );
    } elseif ( is_array( $given ) ) {
        check_admin_referer( 'bulk-roci_404_urls' );
    } else {
        check_admin_referer( 'roci_404_decide_' . ( $hashes ? $hashes[0] : '' ) );
    }

    if ( ! current_user_can( roci_insights_capability() ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'rocinante' ), 403 );
    }

    $back = roci_404_log_back();

    if ( 'undo_okay' === $action ) {
        $undo = 'roci_404_undo_' . get_current_user_id();
        $keys = get_transient( $undo );
        delete_transient( $undo );
        $back = roci_404_moved_back( is_array( $keys ) ? $keys : array(), $back );
    } else {
        $back = roci_404_decided( $action, roci_404_addresses_of( $hashes ), $back );
    }

    wp_safe_redirect( $back );
    exit;
}

/**
 * roci_404_decided()
 *
 * Internal. Marks addresses as okay (and remembers which, for Undo), or moves
 * them back.
 *
 * @param  string                $action    okay | unokay.
 * @param  array<string, string> $addresses address_key => address.
 * @param  string                $back
 * @return string The URL to go back to, with the numbers.
 */
function roci_404_decided( $action, $addresses, $back ) {
    if ( 'okay' !== $action ) {
        return roci_404_moved_back( array_keys( $addresses ), $back );
    }

    $new = roci_404_mark_okay( $addresses );
    set_transient( 'roci_404_undo_' . get_current_user_id(), $new, HOUR_IN_SECONDS );

    return add_query_arg( 'okayed', count( $new ), $back );
}

/**
 * roci_404_addresses_of()
 *
 * Internal. The addresses behind the rows chosen (a marked address the log no
 * longer holds goes by its address key).
 *
 * @param  string[] $hashes
 * @param  array    $f      The dates and kind they were chosen under (8.46.2).
 * @return array<string, string> address_key => address.
 */
function roci_404_addresses_of( $hashes, $f = array() ) {
    $want = array_flip( $hashes );
    $out  = array();

    foreach ( roci_404_rows( $f ) as $row ) {
        if ( isset( $want[ $row['url_hash'] ] ) ) {
            $out[ $row['key'] ] = $row['address'];
        }
    }

    return $out;
}

/**
 * roci_404_moved_back()
 *
 * Internal. Takes the marks off, and counts the addresses a rule still keeps
 * okay.
 *
 * @param  string[] $keys
 * @param  string   $back
 * @return string The URL to go back to, with the numbers.
 */
function roci_404_moved_back( $keys, $back ) {
    roci_404_unmark( $keys );

    $want = array_flip( $keys );
    $kept = array();
    foreach ( roci_404_rows() as $row ) {
        if ( isset( $want[ $row['key'] ] ) && 'okay' === $row['status'] ) {
            $kept[ $row['key'] ] = true;
        }
    }

    return add_query_arg( array( 'moved' => count( $keys ) - count( $kept ), 'kept' => count( $kept ) ), $back );
}

/**
 * roci_404_decision_notice()
 *
 * On the screen: what the last action did, with Undo after marking.
 */
function roci_404_decision_notice() {
    // phpcs:disable WordPress.Security.NonceVerification -- shows numbers, changes nothing.
    $okayed = isset( $_GET['okayed'] ) ? absint( $_GET['okayed'] ) : null;
    $moved  = isset( $_GET['moved'] ) ? absint( $_GET['moved'] ) : null;
    $kept   = isset( $_GET['kept'] ) ? absint( $_GET['kept'] ) : 0;
    // phpcs:enable

    if ( null === $okayed && null === $moved ) {
        return;
    }

    if ( null !== $okayed ) {
        /* translators: %d: number of addresses. */
        $html = esc_html( sprintf( _n( '%d address marked as okay.', '%d addresses marked as okay.', $okayed, 'rocinante' ), $okayed ) );
        if ( $okayed && get_transient( 'roci_404_undo_' . get_current_user_id() ) ) {
            $url   = wp_nonce_url( add_query_arg( 'action', 'undo_okay', remove_query_arg( array( 'okayed', 'moved', 'kept', 'deleted' ) ) ), 'roci_404_undo' );
            $html .= ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Undo', 'rocinante' ) . '</a>';
        }
    } else {
        /* translators: %d: number of addresses. */
        $html = esc_html( sprintf( _n( '%d address moved back to To check.', '%d addresses moved back to To check.', $moved, 'rocinante' ), $moved ) );
        if ( $kept ) {
            /* translators: %d: number of addresses. */
            $html .= ' ' . esc_html( sprintf( _n( '%d is still okay because a rule covers it.', '%d are still okay because a rule covers them.', $kept, 'rocinante' ), $kept ) );
        }
    }

    echo '<div class="notice notice-success is-dismissible"><p>' . $html . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
}


// ============================================================
// THE WHOLE VIEW (8.46.2)
// ============================================================

/**
 * roci_404_all_ask()
 *
 * Internal. A bulk action sent with roci_all=1: keeps the rows of the view on
 * screen (transient roci_404_all_{user}, an hour), then goes to the question.
 * Nothing is changed yet.
 *
 * @param string $do okay | unokay | delete.
 */
function roci_404_all_ask( $do ) {
    check_admin_referer( 'bulk-roci_404_urls' );

    if ( ! current_user_can( roci_insights_capability() ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'rocinante' ), 403 );
    }

    $f    = Roci_404_Log_Table::filters();
    $rows = isset( Roci_404_Log_Table::actions( $f['status'] )[ $do ] ) ? Roci_404_Log_Table::rows( $f ) : array();
    $back = roci_404_log_back();

    if ( 'delete' === $do ) { // An address that is only kept as marked has nothing in the log.
        $rows = array_filter( $rows, function ( $r ) {
            return '' !== $r['last_seen'];
        } );
    }

    if ( $rows ) {
        $id = substr( md5( uniqid( '', true ) ), 0, 12 );
        set_transient( 'roci_404_all_' . get_current_user_id(), array(
            'id'        => $id,
            'do'        => $do,
            'f'         => $f,
            'addresses' => count( array_unique( wp_list_pluck( $rows, 'key' ) ) ),
            'hashes'    => implode( '', wp_list_pluck( $rows, 'url_hash' ) ), // 32 characters each.
        ), HOUR_IN_SECONDS );
        $back = add_query_arg( 'confirm_all', $id, $back );
    }

    wp_safe_redirect( $back );
    exit;
}

/**
 * roci_404_all_asked()
 *
 * Internal. The question kept for this user, when it is the one named.
 *
 * @param  string $id
 * @return array|null
 */
function roci_404_all_asked( $id ) {
    $ask = get_transient( 'roci_404_all_' . get_current_user_id() );

    return is_array( $ask ) && '' !== $id && $id === $ask['id'] ? $ask : null;
}

/**
 * roci_404_all_question()
 *
 * On the screen, in place of the log (?confirm_all=): the question with the
 * number of rows. A question that is over says so, above the log.
 *
 * @return bool Whether it was asked.
 */
function roci_404_all_question() {
    if ( ! isset( $_GET['confirm_all'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- asks, changes nothing.
        return false;
    }

    $ask = roci_404_all_asked( sanitize_key( wp_unslash( $_GET['confirm_all'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
    if ( null === $ask ) {
        echo '<div class="notice notice-warning"><p>' . esc_html__( 'Nothing was changed: that question is no longer open. Select the rows again.', 'rocinante' ) . '</p></div>';
        return false;
    }

    $n     = (int) ( strlen( $ask['hashes'] ) / 32 );
    $f     = $ask['f'];
    $all   = number_format_i18n( $n );
    $back  = remove_query_arg( 'confirm_all' );
    $names = Roci_404_Log_Table::view_names();
    $texts = array(
        'okay'   => array(
            /* translators: %s: number of rows. */
            sprintf( _n( 'Mark %s row as okay?', 'Mark all %s rows as okay?', $n, 'rocinante' ), $all ),
            __( 'You can undo it right after.', 'rocinante' ),
            __( 'Mark as okay', 'rocinante' ),
        ),
        'unokay' => array(
            /* translators: %s: number of rows. */
            sprintf( _n( 'Move %s row back to To check?', 'Move all %s rows back to To check?', $n, 'rocinante' ), $all ),
            __( 'Addresses an “Always okay” rule covers stay okay.', 'rocinante' ),
            __( 'Move back to To check', 'rocinante' ),
        ),
        'delete' => array(
            /* translators: %s: number of rows. */
            sprintf( _n( 'Delete %s row from the log?', 'Delete all %s rows from the log?', $n, 'rocinante' ), $all ),
            __( 'This cannot be undone. Their hits on every day are deleted, whatever dates are chosen. A deleted address returns on its next hit.', 'rocinante' ),
            __( 'Delete', 'rocinante' ),
        ),
    );
    $view = array( $names[ $f['status'] ] );
    if ( '' !== $f['from'] ) {
        /* translators: %s: a date. */
        $view[] = sprintf( __( 'from %s', 'rocinante' ), $f['from'] );
    }
    if ( '' !== $f['to'] ) {
        /* translators: %s: a date. */
        $view[] = sprintf( __( 'to %s', 'rocinante' ), $f['to'] );
    }
    if ( '' !== $f['kind'] ) {
        $view[] = 'suppressed' === $f['kind'] ? __( 'Suppressed archive', 'rocinante' ) : __( '404', 'rocinante' );
    }
    ?>
    <div class="wrap roci-ins">
        <h1><?php echo esc_html( $texts[ $ask['do'] ][0] ); ?></h1>
        <p><?php /* translators: %s: a view of the 404 log and its filters, e.g. "To check, from 2026-12-01". */ echo esc_html( sprintf( __( 'Every row of this view of the 404 log, on all its pages: %s.', 'rocinante' ), implode( ', ', $view ) ) ); ?>
        <?php if ( 'delete' !== $ask['do'] && $ask['addresses'] < $n ) : ?>
            <?php /* translators: %s: number of addresses. */ echo esc_html( sprintf( _n( 'That is %s address: the same address with another query string counts once.', 'That is %s addresses: the same address with another query string counts once.', $ask['addresses'], 'rocinante' ), number_format_i18n( $ask['addresses'] ) ) ); ?>
        <?php endif; ?></p>
        <p><?php echo esc_html( $texts[ $ask['do'] ][1] ); ?></p>
        <form method="post" action="<?php echo esc_url( $back ); ?>">
            <input type="hidden" name="action" value="all_do">
            <input type="hidden" name="all_id" value="<?php echo esc_attr( $ask['id'] ); ?>">
            <?php wp_nonce_field( 'roci_404_all_' . $ask['id'] ); ?>
            <button type="submit" class="button button-primary"><?php echo esc_html( $texts[ $ask['do'] ][2] ); ?></button>
            <a class="button" href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Cancel', 'rocinante' ); ?></a>
        </form>
    </div>
    <?php

    return true;
}

/**
 * roci_404_all_do()
 *
 * Internal. The answer to roci_404_all_question(): the same nonce and
 * capability checks as any bulk action, then the rows that were asked about.
 */
function roci_404_all_do() {
    $id = isset( $_POST['all_id'] ) ? sanitize_key( wp_unslash( $_POST['all_id'] ) ) : '';
    check_admin_referer( 'roci_404_all_' . $id );

    if ( ! current_user_can( roci_insights_capability() ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'rocinante' ), 403 );
    }

    $ask  = roci_404_all_asked( $id );
    $back = roci_404_log_back();

    if ( null === $ask ) {
        $back = add_query_arg( 'confirm_all', 'over', $back );
    } else {
        delete_transient( 'roci_404_all_' . get_current_user_id() );
        $hashes = str_split( $ask['hashes'], 32 );
        if ( 'delete' === $ask['do'] ) {
            $back = add_query_arg( 'deleted', ( new Roci_404_Log_Table() )->delete_hashes( $hashes ), $back );
        } else {
            $back = roci_404_decided( $ask['do'], roci_404_addresses_of( $hashes, $ask['f'] ), $back );
        }
    }

    wp_safe_redirect( $back );
    exit;
}

/**
 * roci_404_select_all_script()
 *
 * On admin_enqueue_scripts: "Select all N in this view" on the 404 log.
 */
function roci_404_select_all_script() {
    $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

    if ( 'roci-insights-404-log' !== $page || ! current_user_can( roci_insights_capability() ) ) {
        return;
    }

    $file = '/dist/js/log-select-all.js';
    wp_enqueue_script( 'roci-log-select-all', get_template_directory_uri() . $file, array( 'wp-a11y' ), filemtime( get_template_directory() . $file ), true );
}
add_action( 'admin_enqueue_scripts', 'roci_404_select_all_script' );


// ============================================================
// RULES
// ============================================================

/**
 * roci_404_rule_action()
 *
 * admin-post roci_404_rule: do = add (rule_type, rule_value), suggested
 * (set) or delete (id).
 */
function roci_404_rule_action() {
    check_admin_referer( 'roci_404_rule' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'rocinante' ), 403 );
    }

    $do    = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
    $error = null;
    $done  = '';

    if ( 'delete' === $do ) {
        $id    = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
        $rules = roci_404_rules();
        if ( roci_404_rule_delete( $id ) ) {
            /* translators: %s: a rule, e.g. "contains /tel:". */
            $done = sprintf( __( 'Rule deleted: %s. The addresses only it covered are back in To check.', 'rocinante' ), roci_404_rule_label( $rules[ $id ] ) );
        }
    } else {
        $sets = roci_404_suggested_rules();
        $set  = isset( $_POST['set'] ) ? sanitize_key( wp_unslash( $_POST['set'] ) ) : '';
        $new  = array( array( 'type' => isset( $_POST['rule_type'] ) ? sanitize_key( wp_unslash( $_POST['rule_type'] ) ) : '', 'value' => isset( $_POST['rule_value'] ) ? sanitize_text_field( wp_unslash( $_POST['rule_value'] ) ) : '' ) );
        if ( 'suggested' === $do ) {
            $new = isset( $sets[ $set ] ) ? $sets[ $set ]['rules'] : array();
        }

        $names = array();
        foreach ( $new as $rule ) {
            $id = roci_404_rule_add( $rule['type'], $rule['value'] );
            if ( is_wp_error( $id ) ) {
                $error = $id;
            } else {
                $names[] = roci_404_rule_label( roci_404_rules()[ $id ] );
            }
        }
        if ( $names ) {
            /* translators: %s: one or more rules, e.g. "contains /tel:". */
            $done = sprintf( __( 'Always okay from now on: %s.', 'rocinante' ), implode( ', ', $names ) );
        }
    }

    if ( $error || '' !== $done ) {
        roci_redirect_notice_set( $error ? 'error' : 'success', trim( $done . ( $error ? ' ' . $error->get_error_message() : '' ) ) );
    }

    wp_safe_redirect( roci_404_log_back() );
    exit;
}
add_action( 'admin_post_roci_404_rule', 'roci_404_rule_action' );

/**
 * roci_404_rule_hits()
 *
 * Internal. The rows of the whole log a rule matches.
 *
 * @param  array $rule
 * @return array[]
 */
function roci_404_rule_hits( $rule ) {
    return array_values( array_filter( roci_404_rows(), function ( $r ) use ( $rule ) {
        return roci_404_rule_matches( $rule, roci_404_address( $r['url'] )['text'], $r['kind'] );
    } ) );
}

/**
 * roci_404_rule_button()
 *
 * Internal. A one-button form for roci_404_rule_action().
 *
 * @param array  $fields
 * @param string $label
 * @param string $about For screen readers.
 * @param string $class
 */
function roci_404_rule_button( $fields, $label, $about = '', $class = 'button button-small' ) {
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="roci-404-form"><input type="hidden" name="action" value="roci_404_rule">';
    wp_nonce_field( 'roci_404_rule' );
    foreach ( $fields as $name => $value ) {
        echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
    }
    echo '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . ( '' !== $about ? '<span class="screen-reader-text">: ' . esc_html( $about ) . '</span>' : '' ) . '</button></form>';
}

/**
 * roci_404_rules_panel()
 *
 * Under the table: the rules, the form with its preview, the suggestions.
 */
function roci_404_rules_panel() {
    if ( ! roci_404_state_ready() || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $rules = roci_404_rules();
    // phpcs:disable WordPress.Security.NonceVerification -- shows a preview, changes nothing.
    $type  = isset( $_GET['rule_type'] ) ? sanitize_key( wp_unslash( $_GET['rule_type'] ) ) : '';
    $value = isset( $_GET['rule_value'] ) ? sanitize_text_field( wp_unslash( $_GET['rule_value'] ) ) : '';
    // phpcs:enable
    $asked = '' !== $type;
    /* translators: %s: number of addresses. */
    $count = function ( $n ) {
        /* translators: %s: number of addresses. */
        return sprintf( _n( '%s address in the log', '%s addresses in the log', $n, 'rocinante' ), number_format_i18n( $n ) );
    };
    ?>
    <section class="roci-ins-panel" id="roci-404-rules" aria-labelledby="roci-404-rules-h">
        <h2 id="roci-404-rules-h"><?php esc_html_e( 'Always okay', 'rocinante' ); ?></h2>
        <p><?php esc_html_e( 'Addresses a rule covers go straight to Okay, now and later. Nothing is deleted from the log. An address still comes back to To check if a page of this site links to it.', 'rocinante' ); ?></p>

        <?php if ( $rules ) : ?>
            <table class="widefat striped">
                <thead><tr><th scope="col"><?php esc_html_e( 'Rule', 'rocinante' ); ?></th><th scope="col"><?php esc_html_e( 'Covers', 'rocinante' ); ?></th><th scope="col"><?php esc_html_e( 'Added', 'rocinante' ); ?></th><th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Delete', 'rocinante' ); ?></span></th></tr></thead>
                <tbody>
                <?php foreach ( $rules as $id => $rule ) : $label = roci_404_rule_label( $rule ); ?>
                    <tr>
                        <th scope="row"><?php echo esc_html( $label ); ?></th>
                        <td><?php echo esc_html( $count( count( roci_404_rule_hits( $rule ) ) ) ); ?></td>
                        <td><?php echo esc_html( wp_date( get_option( 'date_format' ), (int) $rule['created'] ) ); ?></td>
                        <td><?php roci_404_rule_button( array( 'do' => 'delete', 'id' => $id ), __( 'Delete', 'rocinante' ), $label ); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else : ?>
            <p class="roci-ins-empty"><?php esc_html_e( 'No rules yet.', 'rocinante' ); ?></p>
        <?php endif; ?>

        <h3><?php esc_html_e( 'Add a rule', 'rocinante' ); ?></h3>
        <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>#roci-404-rules" class="roci-404-add">
            <input type="hidden" name="page" value="roci-insights-404-log">
            <label for="roci-404-rule-type"><?php esc_html_e( 'The address', 'rocinante' ); ?></label>
            <select id="roci-404-rule-type" name="rule_type">
                <?php foreach ( roci_404_rule_types() as $key => $name ) : ?>
                    <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $type, $key ); ?>><?php echo esc_html( $name ); ?></option>
                <?php endforeach; ?>
            </select>
            <label for="roci-404-rule-value" class="screen-reader-text"><?php esc_html_e( 'Text to look for', 'rocinante' ); ?></label>
            <input type="text" id="roci-404-rule-value" name="rule_value" class="regular-text code" value="<?php echo esc_attr( $value ); ?>" placeholder="/tel:" required>
            <button type="submit" class="button"><?php esc_html_e( 'See what it covers', 'rocinante' ); ?></button>
        </form>

        <?php
        if ( $asked ) {
            $rule = 'suppressed' === $type ? new WP_Error( 'roci_404_rule_type', __( 'Choose contains, starts with or ends with.', 'rocinante' ) ) : roci_404_rule_normalize( $type, $value );
            if ( is_wp_error( $rule ) ) {
                echo '<div class="notice notice-error inline"><p>' . esc_html( $rule->get_error_message() ) . '</p></div>';
            } elseif ( isset( $rules[ roci_404_rule_id( $rule ) ] ) ) {
                echo '<div class="notice notice-info inline"><p>' . esc_html__( 'You already have that rule.', 'rocinante' ) . '</p></div>';
            } else {
                $hits = roci_404_rule_hits( $rule );
                ?>
                <div class="notice notice-info inline">
                    <p><strong><?php echo esc_html( roci_404_rule_label( $rule ) ); ?></strong>: <?php echo esc_html( $count( count( $hits ) ) ); ?></p>
                    <?php if ( $hits ) : ?>
                        <ul class="roci-404-sample">
                            <?php foreach ( array_slice( $hits, 0, 8 ) as $hit ) : ?>
                                <li><code><?php echo esc_html( roci_insights_truncate( $hit['url'], 90 ) ); ?></code></li>
                            <?php endforeach; ?>
                            <?php if ( count( $hits ) > 8 ) : ?>
                                <li><?php /* translators: %s: number of addresses. */ echo esc_html( sprintf( __( 'and %s more', 'rocinante' ), number_format_i18n( count( $hits ) - 8 ) ) ); ?></li>
                            <?php endif; ?>
                        </ul>
                    <?php endif; ?>
                    <?php roci_404_rule_button( array( 'do' => 'add', 'rule_type' => $rule['type'], 'rule_value' => $rule['value'] ), __( 'Save this rule', 'rocinante' ), '', 'button button-primary' ); ?>
                </div>
                <?php
            }
        }

        $offer = array();
        foreach ( roci_404_suggested_rules() as $key => $set ) {
            $hits = array();
            $left = 0;
            foreach ( $set['rules'] as $rule ) {
                $left += isset( $rules[ roci_404_rule_id( $rule ) ] ) ? 0 : 1;
                foreach ( roci_404_rule_hits( $rule ) as $hit ) {
                    $hits[ $hit['url_hash'] ] = true;
                }
            }
            if ( $left ) {
                $offer[ $key ] = array( $set['label'], count( $hits ) );
            }
        }
        ?>
        <?php if ( $offer ) : ?>
            <h3><?php esc_html_e( 'Suggested rules', 'rocinante' ); ?></h3>
            <ul class="roci-ins-top">
                <?php foreach ( $offer as $key => $o ) : ?>
                    <li><span><?php echo esc_html( $o[0] ); ?><br><span class="description"><?php echo esc_html( $count( $o[1] ) ); ?></span></span><?php roci_404_rule_button( array( 'do' => 'suggested', 'set' => $key ), __( 'Turn on', 'rocinante' ), $o[0] ); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <?php
}


// ============================================================
// THE BADGE
// ============================================================

/**
 * roci_404_badge()
 *
 * The count to check for the Insights menu, core's "awaiting" bubble; '' for
 * none. Counted now on the Dashboard and on the log's own screen, where the
 * same number shows on the page.
 *
 * @return string HTML.
 */
function roci_404_badge() {
    global $pagenow;

    $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    $n    = roci_404_to_check_count( 'index.php' === $pagenow || 'roci-insights-404-log' === $page );

    if ( $n < 1 ) {
        return '';
    }

    /* translators: %s: number of addresses. */
    $words = sprintf( _n( '%s missing page to check', '%s missing pages to check', $n, 'rocinante' ), number_format_i18n( $n ) );

    return ' <span class="awaiting-mod count-' . (int) $n . '"><span class="pending-count" aria-hidden="true">' . esc_html( number_format_i18n( $n ) ) . '</span><span class="screen-reader-text">' . esc_html( $words ) . '</span></span>';
}
