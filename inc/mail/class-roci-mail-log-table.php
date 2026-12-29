<?php
/**
 * Mail log — the admin list table
 *
 * Loaded only on the Mail log screen (inc/mail/mail-log-screen.php). One row
 * per recipient, newest first. Filters: type, result, from / to
 * (site time), a submission (?submission=, from its own screen), and a search
 * by address or subject. Read only: no bulk or row actions.
 *
 * 1.1.0 (8.44.2) — a problem not marked as seen says so.
 * 1.2.0 (8.46.2) — rows per page from Screen Options (50, at most 200).
 *
 * File:    inc/mail/class-roci-mail-log-table.php
 * Version: 1.2.0
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Roci_Mail_Log_Table extends WP_List_Table {

    /** Rows per page: to start with, and at most. The user's own number is in Screen Options. */
    const PER_PAGE     = 50;
    const PER_PAGE_MAX = 200;

    public function __construct() {
        parent::__construct( array(
            'singular' => 'roci_mail',
            'plural'   => 'roci_mails',
            'ajax'     => false,
        ) );
    }

    /**
     * The filters from the request, validated.
     *
     * @return array For roci_mail_log_where(), plus from and to (Y-m-d or '').
     */
    public static function filters() {
        // phpcs:disable WordPress.Security.NonceVerification
        $get = function ( $key ) {
            return isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
        };
        // phpcs:enable

        $type   = sanitize_key( $get( 'type' ) );
        $result = sanitize_key( $get( 'result' ) );
        $from   = self::day( $get( 'date_from' ) );
        $to     = self::day( $get( 'date_to' ) );

        if ( $from && $to && $from > $to ) {
            list( $from, $to ) = array( $to, $from );
        }

        return array(
            'type'       => isset( roci_mail_log_types()[ $type ] ) ? $type : '',
            'result'     => 'problem' === $result || isset( roci_mail_log_results()[ $result ] ) ? $result : '',
            'from'       => $from ? $from->format( 'Y-m-d' ) : '',
            'to'         => $to ? $to->format( 'Y-m-d' ) : '',
            'since'      => $from ? $from->getTimestamp() : 0,
            'until'      => $to ? $to->modify( '+1 day' )->getTimestamp() - 1 : 0,
            'search'     => $get( 's' ),
            'submission' => absint( $get( 'submission' ) ),
        );
    }

    /** A Y-m-d as the start of that day in the site's time, or null. */
    protected static function day( $text ) {
        $day = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $text ) ? date_create_immutable( $text . ' 00:00:00', wp_timezone() ) : false;

        return $day && $day->format( 'Y-m-d' ) === $text ? $day : null;
    }

    /** Whether anything narrows the list. */
    public static function filtered() {
        return (bool) array_filter( self::filters() );
    }

    public function get_columns() {
        return array(
            'subject'    => __( 'Subject', 'rocinante' ),
            'recipient'  => __( 'To', 'rocinante' ),
            'result'     => __( 'Result', 'rocinante' ),
            'type'       => __( 'Type', 'rocinante' ),
            'submission' => __( 'Submission', 'rocinante' ),
            'sent_at'    => __( 'Time', 'rocinante' ),
        );
    }

    protected function get_default_primary_column_name() {
        return 'subject';
    }

    public function no_items() {
        if ( self::filtered() ) {
            esc_html_e( 'No emails match.', 'rocinante' );
        } else {
            esc_html_e( 'No email has been sent since the log was set up.', 'rocinante' );
        }
    }

    public function prepare_items() {
        $f     = self::filters();
        $per   = min( self::PER_PAGE_MAX, $this->get_items_per_page( 'roci_mail_log_per_page', self::PER_PAGE ) );
        $total = roci_mail_log_count( $f );
        $paged = min( max( 1, $this->get_pagenum() ), max( 1, (int) ceil( $total / $per ) ) ); // more rows a page can mean fewer pages

        $this->items           = roci_mail_log_rows( $f, $per, ( $paged - 1 ) * $per );
        $this->_column_headers = array( $this->get_columns(), array(), array(), 'subject' );
        $this->set_pagination_args( array(
            'total_items' => $total,
            'per_page'    => $per,
        ) );
    }

    protected function column_subject( $item ) {
        return '' !== $item['subject'] ? esc_html( $item['subject'] ) : esc_html__( '(no subject)', 'rocinante' );
    }

    protected function column_recipient( $item ) {
        return '' !== $item['recipient'] ? esc_html( $item['recipient'] ) : self::none();
    }

    protected function column_result( $item ) {
        $new = $item['problem_at'] > roci_mail_failures_cleared();

        return roci_mail_log_result_html( $item ) . ( $new ? '<br><strong>' . esc_html__( 'Not seen yet', 'rocinante' ) . '</strong>' : '' );
    }

    protected function column_type( $item ) {
        return esc_html( roci_mail_log_type_label( $item['type'] ) );
    }

    protected function column_submission( $item ) {
        $link = $item['submission'] ? get_edit_post_link( $item['submission'] ) : '';

        if ( ! $link ) {
            return self::none();
        }

        /* translators: %d: the submission's number. */
        return '<a href="' . esc_url( $link ) . '">' . esc_html( sprintf( __( 'Submission %d', 'rocinante' ), $item['submission'] ) ) . '</a>';
    }

    protected function column_sent_at( $item ) {
        return esc_html( roci_mail_failures_time( $item['sent_at'] ) );
    }

    protected function column_default( $item, $column ) {
        return '';
    }

    /** An empty cell. */
    protected static function none() {
        return '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'None', 'rocinante' ) . '</span>';
    }

    protected function extra_tablenav( $which ) {
        if ( 'top' !== $which ) {
            return;
        }

        $f       = self::filters();
        $results = array( 'problem' => __( 'Problems only', 'rocinante' ) ) + array_map( function ( $result ) {
            return $result[0];
        }, roci_mail_log_results() );
        ?>
        <fieldset class="alignleft actions">
            <legend class="screen-reader-text"><?php esc_html_e( 'Filter the log', 'rocinante' ); ?></legend>
            <label for="roci-mail-type" class="screen-reader-text"><?php esc_html_e( 'Type', 'rocinante' ); ?></label>
            <select id="roci-mail-type" name="type">
                <option value=""><?php esc_html_e( 'All types', 'rocinante' ); ?></option>
                <?php foreach ( roci_mail_log_types() as $slug => $label ) : ?>
                    <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $f['type'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select>
            <label for="roci-mail-result" class="screen-reader-text"><?php esc_html_e( 'Result', 'rocinante' ); ?></label>
            <select id="roci-mail-result" name="result">
                <option value=""><?php esc_html_e( 'All results', 'rocinante' ); ?></option>
                <?php foreach ( $results as $slug => $label ) : ?>
                    <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $f['result'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select>
            <label for="roci-mail-from"><?php esc_html_e( 'From', 'rocinante' ); ?></label>
            <input type="date" id="roci-mail-from" name="date_from" value="<?php echo esc_attr( $f['from'] ); ?>">
            <label for="roci-mail-to"><?php esc_html_e( 'To', 'rocinante' ); ?></label>
            <input type="date" id="roci-mail-to" name="date_to" value="<?php echo esc_attr( $f['to'] ); ?>">
            <?php if ( $f['submission'] ) : ?>
                <input type="hidden" name="submission" value="<?php echo esc_attr( (string) $f['submission'] ); ?>">
            <?php endif; ?>
            <?php submit_button( __( 'Filter', 'rocinante' ), '', 'filter_action', false ); ?>
            <?php if ( self::filtered() ) : ?>
                <a href="<?php echo esc_url( roci_mail_log_url() ); ?>"><?php esc_html_e( 'Show all', 'rocinante' ); ?></a>
            <?php endif; ?>
        </fieldset>
        <?php
    }
}
