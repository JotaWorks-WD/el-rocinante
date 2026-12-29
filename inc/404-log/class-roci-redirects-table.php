<?php
/**
 * Redirects — the admin list table
 *
 * Loaded only on Insights → Redirects (roci_redirects_load()). One row per
 * rule from the roci_redirects option: source, target, type, hits, last hit,
 * created (and by whom). Newest first; no paging (the list is short by
 * nature). Delete as a row action (nonce roci_redirect_delete_{id}) and in
 * bulk (bulk-roci_redirects). A rule whose source has since become a
 * published page, or whose off-site host is no longer allowed, says so; one
 * whose source WordPress resolves to a post with its permalink elsewhere
 * shows "WordPress resolves this to {permalink}." (v1.1.0).
 *
 * 1.2.0 (8.46.0): the hits come from their own table; each old address has an
 * id (roci-redirect-{id}) that its row in the 404 log links to.
 *
 * 1.2.1 (8.46.3): the columns a user unticks in Screen Options stay hidden.
 *
 * File:    inc/404-log/class-roci-redirects-table.php
 * Version: 1.2.1
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Roci_Redirects_Table extends WP_List_Table {

    public function __construct() {
        parent::__construct( array(
            'singular' => 'roci_redirect',
            'plural'   => 'roci_redirects',
            'ajax'     => false,
        ) );
    }

    public function get_columns() {
        return array(
            'cb'       => '<input type="checkbox">',
            'source'   => __( 'Old address', 'rocinante' ),
            'target'   => __( 'New address', 'rocinante' ),
            'type'     => __( 'Type', 'rocinante' ),
            'hits'     => __( 'Hits', 'rocinante' ),
            'last_hit' => __( 'Last hit', 'rocinante' ),
            'created'  => __( 'Created', 'rocinante' ),
        );
    }

    protected function get_default_primary_column_name() {
        return 'source';
    }

    protected function get_bulk_actions() {
        return current_user_can( 'manage_options' ) ? array( 'delete' => __( 'Delete', 'rocinante' ) ) : array();
    }

    public function no_items() {
        esc_html_e( 'No redirects yet.', 'rocinante' );
    }

    public function prepare_items() {
        $items = array();
        $rules = roci_redirects();
        $hits  = roci_redirect_hits( $rules );
        foreach ( $rules as $id => $rule ) {
            $items[] = array_merge( $rule, $hits[ $id ], array( 'id' => (string) $id ) );
        }

        usort( $items, function ( $a, $b ) {
            return (int) $b['created'] - (int) $a['created'];
        } );

        $this->items           = $items;
        $this->_column_headers = array( $this->get_columns(), get_hidden_columns( $this->screen ), array() );
    }

    protected function column_cb( $item ) {
        return '<input type="checkbox" name="rule[]" value="' . esc_attr( $item['id'] ) . '">';
    }

    protected function column_source( $item ) {
        $out = '<code id="roci-redirect-' . esc_attr( $item['id'] ) . '">' . esc_html( $item['source'] ) . '</code>';

        $res = roci_redirect_source_resolution( $item['source'] );

        if ( null !== $res && $res['own'] ) {
            $out .= '<br><span class="roci-badge roci-badge--404">' . esc_html__( 'Now a published page: this redirect hides it', 'rocinante' ) . '</span>';
        } elseif ( null !== $res ) {
            $out .= '<br><span class="description">' . esc_html( roci_redirect_source_note( $item['source'] ) ) . '</span>';
        }

        return $out;
    }

    protected function handle_row_actions( $item, $column_name, $primary ) {
        if ( $column_name !== $primary || ! current_user_can( 'manage_options' ) ) {
            return '';
        }

        $url = wp_nonce_url( roci_redirects_screen_url( array( 'action' => 'delete', 'rule' => $item['id'] ) ), 'roci_redirect_delete_' . $item['id'] );

        return $this->row_actions( array(
            /* translators: %s: the old address. */
            'delete' => '<a href="' . esc_url( $url ) . '" class="submitdelete" aria-label="' . esc_attr( sprintf( __( 'Delete the redirect from %s', 'rocinante' ), $item['source'] ) ) . '">' . esc_html__( 'Delete', 'rocinante' ) . '</a>',
        ) );
    }

    protected function column_target( $item ) {
        $out = '<code>' . esc_html( $item['target'] ) . '</code>';

        if ( '' === roci_redirect_target_url( $item ) ) {
            $out .= '<br><span class="roci-badge roci-badge--404">' . esc_html__( 'Not followed: this site no longer allows that host', 'rocinante' ) . '</span>';
        }

        return $out;
    }

    protected function column_type( $item ) {
        return 302 === (int) $item['type'] ? esc_html__( '302 temporary', 'rocinante' ) : esc_html__( '301 permanent', 'rocinante' );
    }

    protected function column_hits( $item ) {
        return esc_html( number_format_i18n( (int) $item['hits'] ) );
    }

    protected function column_last_hit( $item ) {
        return (int) $item['last_hit'] ? self::when( (int) $item['last_hit'] ) : '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'Never', 'rocinante' ) . '</span>';
    }

    protected function column_created( $item ) {
        $user = ! empty( $item['user'] ) ? get_userdata( (int) $item['user'] ) : false;

        return self::when( (int) $item['created'] ) . ( $user ? '<br><span class="description">' . esc_html( $user->display_name ) . '</span>' : '' );
    }

    /**
     * A timestamp as "3 hours ago", the exact date and time in title.
     *
     * @param  int $ts
     * @return string
     */
    public static function when( $ts ) {
        $exact = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts );
        /* translators: %s: a time span, e.g. "3 hours". */
        $ago   = $ts <= time() ? sprintf( __( '%s ago', 'rocinante' ), human_time_diff( $ts, time() ) ) : $exact;

        return '<time datetime="' . esc_attr( gmdate( 'c', $ts ) ) . '" title="' . esc_attr( $exact ) . '">' . esc_html( $ago ) . '</time>';
    }

    protected function column_default( $item, $column ) {
        return isset( $item[ $column ] ) ? esc_html( (string) $item[ $column ] ) : '';
    }
}
