<?php
/**
 * 404 Log — the admin list table
 *
 * Loaded only on Insights → 404 log (roci_404_log_load()). One row per
 * URL over the chosen dates: SUM(hits), MIN(first_seen), MAX(last_seen), the
 * kind, and the latest non-empty referrer (a second query for the rows on the
 * page). Filters: date from / to (default the last 7 days, site time) and
 * kind (all / 404 / suppressed). Sortable by hits and last seen; paginated.
 * Bulk "Delete" removes every row of the chosen URLs, all days.
 *
 * DISPLAY (8.10.0): the kind as a text badge, the URL in <code> truncated
 * (full in title), the referrer as its domain (full URL in title), first /
 * last seen as relative time (exact in title), hits right-aligned. Uses
 * inc/insights/insights.php's helpers and styles; the queries are unchanged.
 *
 * 1.2.0 (8.17.0, F2b): under each URL a "Create redirect" row action (opens
 * the form above the table: ?redirect_hash=…#roci-create-redirect,
 * manage_options only); a URL a rule covers — matched as the front-end
 * handler would, query ignored — shows a "Redirected" badge in the Kind
 * column and "Redirected to {target}" instead. Nothing is written to the log
 * table: delete the rule and the row reads as before.
 *
 * 1.3.0 (8.45.0): four views (To check, Redirected, Okay, All), a Decision
 * column with Redirect and Mark as okay, their bulk actions, why an address
 * came back, and "not a real site" for a made-up referrer. No dates chosen
 * now means the whole log. The rows and their states come from
 * roci_404_rows(). Delete is offered under All only.
 *
 * 1.4.0 (8.46.0): Redirect opens a panel on the row (redirect-panel.js; the
 * link still opens the form above the table without it). A redirected row
 * links to its own redirect and has Delete redirect. The two cells that
 * change, decision() and kind(), can be built outside the table.
 *
 * 1.5.0 (8.46.2): rows per page from Screen Options (50, at most 200); "Select
 * all N in this view" (select_all(), dist/js/log-select-all.js). Bulk actions
 * are sent as a POST: 200 ticked rows make too long an address.
 *
 * 1.5.1 (8.46.3): the columns a user unticks in Screen Options stay hidden.
 *
 * File:    inc/404-log/class-roci-404-log-table.php
 * Version: 1.5.1
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Roci_404_Log_Table extends WP_List_Table {

    /** Rows per page: to start with, and at most. The user's own number is in Screen Options. */
    const PER_PAGE     = 50;
    const PER_PAGE_MAX = 200;

    /** Rows in the whole view, on every page. */
    protected $total = 0;

    public function __construct() {
        parent::__construct( array(
            'singular' => 'roci_404_url',
            'plural'   => 'roci_404_urls',
            'ajax'     => false,
        ) );
    }

    // ---- The request's filters ----------------------------------------------

    /**
     * The filters from the request, validated, with defaults.
     *
     * @param  array|null $in The screen's query args (8.46.0); null = $_GET.
     * @return array status ('check' | 'redirected' | 'okay' | 'all'), from, to
     *               (Y-m-d, or '' for no limit), kind ('' | '404' |
     *               'suppressed'), orderby ('hits' | 'last_seen'), order
     *               ('ASC' | 'DESC').
     */
    public static function filters( $in = null ) {
        $in    = null === $in ? $_GET : $in; // phpcs:ignore WordPress.Security.NonceVerification -- read only, each value validated below.
        $view  = isset( $in['status'] ) ? sanitize_key( wp_unslash( $in['status'] ) ) : '';
        $from  = isset( $in['date_from'] ) ? sanitize_text_field( wp_unslash( $in['date_from'] ) ) : '';
        $to    = isset( $in['date_to'] ) ? sanitize_text_field( wp_unslash( $in['date_to'] ) ) : '';
        $kind  = isset( $in['kind'] ) ? sanitize_key( wp_unslash( $in['kind'] ) ) : '';
        $by    = isset( $in['orderby'] ) ? sanitize_key( wp_unslash( $in['orderby'] ) ) : '';
        $order = isset( $in['order'] ) ? strtoupper( sanitize_key( wp_unslash( $in['order'] ) ) ) : '';

        $valid = function ( $d ) {
            return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && checkdate( (int) substr( $d, 5, 2 ), (int) substr( $d, 8, 2 ), (int) substr( $d, 0, 4 ) );
        };

        $to   = $valid( $to ) ? $to : '';
        $from = $valid( $from ) ? $from : '';

        if ( '' !== $to && $from > $to ) {
            list( $from, $to ) = array( $to, $from );
        }

        return array(
            'status'  => in_array( $view, array( 'redirected', 'okay', 'all' ), true ) ? $view : 'check',
            'from'    => $from,
            'to'      => $to,
            'kind'    => in_array( $kind, array( '404', 'suppressed' ), true ) ? $kind : '',
            'orderby' => in_array( $by, array( 'hits', 'last_seen' ), true ) ? $by : 'hits',
            'order'   => 'ASC' === $order ? 'ASC' : 'DESC',
        );
    }

    /**
     * The views' names.
     *
     * @return array<string, string>
     */
    public static function view_names() {
        return array(
            'check'      => __( 'To check', 'rocinante' ),
            'redirected' => __( 'Redirected', 'rocinante' ),
            'okay'       => __( 'Okay', 'rocinante' ),
            'all'        => __( 'All', 'rocinante' ),
        );
    }

    // ---- WP_List_Table ----------------------------------------------------------

    public function get_columns() {
        return array(
            'cb'         => '<input type="checkbox">',
            'kind'       => __( 'Kind', 'rocinante' ),
            'url'        => __( 'URL', 'rocinante' ),
            'referrer'   => __( 'Last referrer', 'rocinante' ),
            'first_seen' => __( 'First seen', 'rocinante' ),
            'last_seen'  => __( 'Last seen', 'rocinante' ),
            'hits'       => __( 'Hits', 'rocinante' ),
            'decision'   => __( 'Decision', 'rocinante' ),
        );
    }

    protected function get_sortable_columns() {
        return array(
            'hits'      => array( 'hits', true ),
            'last_seen' => array( 'last_seen', true ),
        );
    }

    protected function get_default_primary_column_name() {
        return 'url';
    }

    protected function get_bulk_actions() {
        return self::actions( self::filters()['status'] );
    }

    /**
     * The bulk actions of a view. 8.46.2.
     *
     * @param  string $view
     * @return array<string, string>
     */
    public static function actions( $view ) {
        $actions = array();

        if ( roci_404_state_ready() ) {
            if ( in_array( $view, array( 'check', 'all' ), true ) ) {
                $actions['okay'] = __( 'Mark as okay', 'rocinante' );
            }
            if ( in_array( $view, array( 'okay', 'all' ), true ) ) {
                $actions['unokay'] = __( 'Move back to To check', 'rocinante' );
            }
        }
        if ( 'all' === $view ) {
            $actions['delete'] = __( 'Delete', 'rocinante' );
        }

        return $actions;
    }

    /**
     * Core's menu and Apply button; the button sends the form as a POST, while
     * the filters and the page number stay a GET. 8.46.2.
     */
    protected function bulk_actions( $which = '' ) {
        ob_start();
        parent::bulk_actions( $which );
        echo preg_replace( '/<(input|button)(?=[^>]*\btype="submit")/', '<$1 formmethod="post"', (string) ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput -- core's markup.
    }

    /**
     * The line above the table once every row on the page is ticked, when the
     * view has more pages. Hidden until the script shows it. 8.46.2.
     */
    public function select_all() {
        $here = count( $this->items );

        if ( $this->total <= $here || ! $this->get_bulk_actions() ) {
            return;
        }
        ?>
        <div class="roci-404-all" id="roci-404-all" hidden>
            <input type="hidden" name="roci_all" value="1" disabled>
            <?php /* translators: %s: number of rows. */ ?>
            <span data-roci-all="page"><?php echo esc_html( sprintf( _n( 'The %s row on this page is selected.', 'All %s on this page are selected.', $here, 'rocinante' ), number_format_i18n( $here ) ) ); ?></span>
            <?php /* translators: %s: number of rows. */ ?>
            <button type="button" class="button-link" data-roci-all="pick"><?php echo esc_html( sprintf( __( 'Select all %s in this view', 'rocinante' ), number_format_i18n( $this->total ) ) ); ?></button>
            <?php /* translators: %s: number of rows. */ ?>
            <span data-roci-all="view" hidden><?php echo esc_html( sprintf( __( 'All %s in this view are selected.', 'rocinante' ), number_format_i18n( $this->total ) ) ); ?></span>
            <button type="button" class="button-link" data-roci-all="clear" hidden><?php esc_html_e( 'Clear the selection', 'rocinante' ); ?></button>
        </div>
        <?php
    }

    /**
     * To check | Redirected | Okay | All, each with its count for the dates
     * and kind chosen. 8.45.0.
     */
    protected function get_views() {
        $f      = self::filters();
        $counts = roci_404_counts( $f );
        $args   = array_filter( array( 'date_from' => $f['from'], 'date_to' => $f['to'], 'kind' => $f['kind'] ), 'strlen' );
        $views  = array();

        foreach ( self::view_names() as $view => $name ) {
            $views[ $view ] = '<a href="' . esc_url( roci_insights_404_url( array( 'status' => $view ) + $args ) ) . '"' . ( $view === $f['status'] ? ' class="current" aria-current="page"' : '' ) . '>'
                . esc_html( $name ) . ' <span class="count">(' . esc_html( number_format_i18n( $counts[ $view ] ) ) . ')</span></a>';
        }

        return $views;
    }

    public function no_items() {
        $f = self::filters();

        if ( '' !== $f['from'] || '' !== $f['to'] || '' !== $f['kind'] ) {
            esc_html_e( 'Nothing here for these filters.', 'rocinante' );
        } elseif ( 'check' === $f['status'] ) {
            esc_html_e( 'Nothing to check.', 'rocinante' );
        } else {
            esc_html_e( 'Nothing here yet.', 'rocinante' );
        }
    }

    /**
     * Every row of a view, on all its pages. 8.46.2.
     *
     * @param  array $f filters().
     * @return array[]
     */
    public static function rows( $f ) {
        return array_values( array_filter( roci_404_rows( $f ), function ( $r ) use ( $f ) {
            return 'all' === $f['status'] || $r['status'] === $f['status'];
        } ) );
    }

    public function prepare_items() {
        global $wpdb;

        $f     = self::filters();
        $table = roci_404_log_table();
        $rows  = self::rows( $f );
        $total = count( $rows );
        $per   = min( self::PER_PAGE_MAX, $this->get_items_per_page( 'roci_404_log_per_page', self::PER_PAGE ) );
        $paged = min( max( 1, $this->get_pagenum() ), max( 1, (int) ceil( $total / $per ) ) ); // the last page may just have emptied
        $rows  = array_slice( roci_404_sort( $rows, $f['orderby'], $f['order'] ), ( $paged - 1 ) * $per, $per );

        // The latest non-empty referrer per URL, for this page's rows only.
        if ( $rows ) {
            $hashes = wp_list_pluck( $rows, 'url_hash' );
            $in     = implode( ',', array_fill( 0, count( $hashes ), '%s' ) );
            $refs   = $wpdb->get_results( // phpcs:ignore WordPress.DB
                $wpdb->prepare(
                    "SELECT url_hash, referrer FROM {$table} WHERE day BETWEEN %s AND %s AND referrer <> '' AND url_hash IN ({$in}) ORDER BY last_seen ASC", // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders
                    array_merge( array( '' !== $f['from'] ? $f['from'] : '2000-01-01', '' !== $f['to'] ? $f['to'] : '2999-12-31' ), $hashes )
                ),
                ARRAY_A
            );
            $latest = array();
            foreach ( (array) $refs as $ref ) {
                $latest[ $ref['url_hash'] ] = $ref['referrer']; // ascending, so the last write wins
            }
            foreach ( $rows as $i => $row ) {
                $rows[ $i ]['referrer'] = isset( $latest[ $row['url_hash'] ] ) ? $latest[ $row['url_hash'] ] : '';
            }
        }

        $this->items           = $rows;
        $this->total           = $total;
        $this->_column_headers = array( $this->get_columns(), get_hidden_columns( $this->screen ), $this->get_sortable_columns() );
        $this->set_pagination_args( array(
            'total_items' => $total,
            'per_page'    => $per,
        ) );
    }

    /**
     * Deletes every row of the given URLs, 200 URLs at a time.
     *
     * @param  array $hashes url_hash values from the form.
     * @return int           URLs deleted.
     */
    public function delete_hashes( $hashes ) {
        global $wpdb;

        $hashes = array_values( array_filter( array_map( 'strval', (array) $hashes ), function ( $h ) {
            return (bool) preg_match( '/^[a-f0-9]{32}$/', $h );
        } ) );

        if ( ! $hashes ) {
            return 0;
        }

        $table = roci_404_log_table();
        foreach ( array_chunk( $hashes, ROCI_404_BATCH ) as $some ) {
            $in = implode( ',', array_fill( 0, count( $some ), '%s' ) );
            $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE url_hash IN ({$in})", $some ) ); // phpcs:ignore WordPress.DB
        }
        roci_404_state_flush();

        return count( $hashes );
    }

    // ---- Columns ------------------------------------------------------------------

    protected function column_cb( $item ) {
        return '<input type="checkbox" name="url_hash[]" value="' . esc_attr( $item['url_hash'] ) . '">';
    }

    protected function column_url( $item ) {
        // The stored value is REQUEST_URI — path from the domain root + query —
        // so it goes on the site's scheme + host, not on home_url() (which
        // would double a subfolder install's path). Opens in a new tab.
        $site = wp_parse_url( home_url() );
        $href = ( isset( $site['scheme'] ) ? $site['scheme'] : 'https' ) . '://' . ( isset( $site['host'] ) ? $site['host'] : '' ) . ( isset( $site['port'] ) ? ':' . $site['port'] : '' ) . $item['url'];

        // Truncated for the table; the full URL in title and in the new-tab note.
        return self::why( $item ) . '<a href="' . esc_url( $href ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr( $item['url'] ) . '"><code class="roci-trunc">' . esc_html( roci_insights_truncate( $item['url'], 70 ) ) . '</code><span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'rocinante' ) . '</span></a>';
    }

    /**
     * Why a row matters, above its URL: the page that links to it, or the
     * page that could not be checked. 8.45.0.
     *
     * @param  array $item
     * @return string
     */
    protected static function why( $item ) {
        if ( 'check' !== $item['status'] || ! $item['links'] ) {
            return '';
        }

        $first = $item['links'][0];
        $more  = count( array_filter( $item['links'], function ( $l ) use ( $first ) {
            return $l['state'] === $first['state'];
        } ) ) - 1;

        if ( 'found' === $first['state'] ) {
            /* translators: %s: a page's address. */
            $text = sprintf( __( 'Linked from %s', 'rocinante' ), $first['page_path'] );
        } else {
            /* translators: %s: a page's address. */
            $text = sprintf( __( 'Couldn’t check %s', 'rocinante' ), $first['page_path'] );
        }
        if ( $more > 0 ) {
            /* translators: %d: how many more pages. */
            $text .= ' ' . sprintf( _n( 'and %d more page', 'and %d more pages', $more, 'rocinante' ), $more );
        }

        return '<span class="roci-404-why roci-404-why--' . esc_attr( $first['state'] ) . '"><strong>' . esc_html( $text ) . '</strong>'
            . ( 'failed' === $first['state'] && '' !== $first['note'] ? ' (' . esc_html( $first['note'] ) . ')' : '' ) . '</span>';
    }

    /** 8.45.0: the row's actions are the buttons of the Decision column. */
    protected function handle_row_actions( $item, $column_name, $primary ) {
        return $column_name === $primary ? '<button type="button" class="toggle-row"><span class="screen-reader-text">' . esc_html__( 'Show more details', 'rocinante' ) . '</span></button>' : '';
    }

    /**
     * Redirect and Mark as okay, or the decision already made. 8.45.0.
     */
    protected function column_decision( $item ) {
        return self::decision( $item );
    }

    /**
     * The Decision cell. 8.46.0.
     *
     * @param  array       $item A row of roci_404_rows().
     * @param  string|null $from The screen's URL; null = this request's.
     * @return string
     */
    public static function decision( $item, $from = null ) {
        $args = array( 'redirect_hash', 'redirect_to', 'delete_redirect', 'deleted', 'okayed', 'moved', 'kept', 'rule_type', 'rule_value', 'action', 'action2', 'url_hash', '_wpnonce', '_wp_http_referer' );
        $back = null === $from ? remove_query_arg( $args ) : remove_query_arg( $args, $from );

        if ( 'redirected' === $item['status'] ) {
            /* translators: %s: the redirect's target. */
            $html = '<a href="' . esc_url( roci_redirects_screen_url() . '#roci-redirect-' . $item['redirect'] ) . '">' . esc_html( sprintf( __( 'Redirected to %s', 'rocinante' ), $item['target'] ) ) . '</a>';
            if ( current_user_can( 'manage_options' ) ) {
                // The link asks on the page. The script asks in a dialog instead, then goes to data-roci-delete.
                $html .= '<br><a class="roci-404-delete" href="' . esc_url( add_query_arg( 'delete_redirect', $item['redirect'], $back ) . '#roci-delete-redirect' ) . '" data-roci-delete="' . esc_url( roci_redirect_delete_url( $item['redirect'] ) ) . '" data-roci-ask="' . esc_attr( roci_redirect_delete_question( $item['redirect'] ) ) . '">' . esc_html__( 'Delete redirect', 'rocinante' ) . self::about( $item ) . '</a>';
            }

            return $html;
        }

        $act  = function ( $action ) use ( $item, $back ) {
            return wp_nonce_url( add_query_arg( array( 'action' => $action, 'url_hash' => $item['url_hash'] ), $back ), 'roci_404_decide_' . $item['url_hash'] );
        };

        if ( 'okay' === $item['status'] ) {
            if ( ! $item['marked'] ) {
                /* translators: %s: a rule, e.g. "contains /tel:". */
                return '<a href="#roci-404-rules">' . esc_html( sprintf( __( 'Okay by rule: %s', 'rocinante' ), roci_404_rule_label( roci_404_rules()[ $item['rule'] ] ) ) ) . '</a>';
            }

            return '<a class="button button-small" href="' . esc_url( $act( 'unokay' ) ) . '">' . esc_html__( 'Move back to To check', 'rocinante' ) . self::about( $item ) . '</a>';
        }

        $html = '';
        if ( current_user_can( 'manage_options' ) ) {
            $html .= '<a class="button button-small roci-404-redirect" data-roci-hash="' . esc_attr( $item['url_hash'] ) . '" href="' . esc_url( add_query_arg( 'redirect_hash', $item['url_hash'], $back ) . '#roci-create-redirect' ) . '">' . esc_html__( 'Redirect', 'rocinante' ) . self::about( $item ) . '</a> ';
        }
        if ( roci_404_state_ready() ) {
            $html .= '<a class="button button-small" href="' . esc_url( $act( 'okay' ) ) . '">' . esc_html__( 'Mark as okay', 'rocinante' ) . self::about( $item ) . '</a>';
        }
        if ( roci_404_state_ready() && current_user_can( 'manage_options' ) ) {
            $rule  = roci_404_rule_guess( $item['url'] );
            $html .= '<br><a class="roci-404-like" href="' . esc_url( add_query_arg( array( 'rule_type' => $rule['type'], 'rule_value' => rawurlencode( $rule['value'] ) ), $back ) . '#roci-404-rules' ) . '">' . esc_html__( 'Always okay addresses like this', 'rocinante' ) . self::about( $item ) . '</a>';
        }

        return $html;
    }

    /** Internal: ": /the-address" for screen readers, so no two buttons sound the same. */
    protected static function about( $item ) {
        return '<span class="screen-reader-text">: ' . esc_html( $item['url'] ) . '</span>';
    }

    protected function column_kind( $item ) {
        return self::kind( $item );
    }

    /**
     * The Kind cell. 8.46.0.
     *
     * @param  array $item
     * @return string
     */
    public static function kind( $item ) {
        // 8.17.0: a URL a redirect now covers is marked, whatever its kind.
        if ( 'redirected' === $item['status'] ) {
            return '<span class="roci-badge roci-badge--redirected">' . esc_html__( 'Redirected', 'rocinante' ) . '</span>';
        }

        return 'suppressed' === $item['kind']
            ? '<span class="roci-badge roci-badge--suppressed">' . esc_html__( 'Suppressed', 'rocinante' ) . '</span>'
            : '<span class="roci-badge roci-badge--404">' . esc_html__( '404', 'rocinante' ) . '</span>';
    }

    protected function column_referrer( $item ) {
        if ( '' === $item['referrer'] ) {
            return '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'None', 'rocinante' ) . '</span>';
        }

        if ( ! roci_404_referrer_real( $item['referrer'] ) ) { // 8.45.0.
            return '<span class="roci-trunc" title="' . esc_attr( $item['referrer'] ) . '">' . esc_html( roci_insights_truncate( $item['referrer'], 40 ) ) . '</span><br><span class="description">' . esc_html__( 'not a real site', 'rocinante' ) . '</span>';
        }

        $domain = roci_insights_domain( $item['referrer'] );

        return '<span class="roci-trunc" title="' . esc_attr( $item['referrer'] ) . '">' . esc_html( '' !== $domain ? $domain : roci_insights_truncate( $item['referrer'], 40 ) ) . '</span>';
    }

    protected function column_hits( $item ) {
        return esc_html( number_format_i18n( (int) $item['hits'] ) );
    }

    protected function column_first_seen( $item ) {
        return self::when( $item['first_seen'] );
    }

    protected function column_last_seen( $item ) {
        return self::when( $item['last_seen'] );
    }

    /**
     * A site-time datetime as "3 hours ago", the exact date and time in title
     * and inside a <time datetime>.
     *
     * @param  string $mysql Y-m-d H:i:s, site time.
     * @return string
     */
    public static function when( $mysql ) {
        $ts  = strtotime( (string) $mysql );
        $now = strtotime( current_time( 'mysql' ) );

        if ( ! $ts ) {
            return '—';
        }

        $exact = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts );
        /* translators: %s: a time span, e.g. "3 hours". */
        $ago   = $ts <= $now ? sprintf( __( '%s ago', 'rocinante' ), human_time_diff( $ts, $now ) ) : $exact;

        return '<time datetime="' . esc_attr( gmdate( 'Y-m-d\TH:i:s', $ts ) ) . '" title="' . esc_attr( $exact ) . '">' . esc_html( $ago ) . '</time>';
    }

    protected function column_default( $item, $column ) {
        return isset( $item[ $column ] ) ? esc_html( (string) $item[ $column ] ) : '';
    }

    // ---- Filters bar ------------------------------------------------------------------

    protected function extra_tablenav( $which ) {
        if ( 'top' !== $which ) {
            return;
        }

        $f = self::filters();
        ?>
        <fieldset class="alignleft actions roci-ins-filters">
            <legend class="screen-reader-text"><?php esc_html_e( 'Filter the log', 'rocinante' ); ?></legend>
            <label for="roci-404-from"><?php esc_html_e( 'From', 'rocinante' ); ?></label>
            <input type="date" id="roci-404-from" name="date_from" value="<?php echo esc_attr( $f['from'] ); ?>">
            <label for="roci-404-to"><?php esc_html_e( 'To', 'rocinante' ); ?></label>
            <input type="date" id="roci-404-to" name="date_to" value="<?php echo esc_attr( $f['to'] ); ?>">
            <label for="roci-404-kind" class="screen-reader-text"><?php esc_html_e( 'Kind', 'rocinante' ); ?></label>
            <select id="roci-404-kind" name="kind">
                <option value="" <?php selected( $f['kind'], '' ); ?>><?php esc_html_e( 'All kinds', 'rocinante' ); ?></option>
                <option value="404" <?php selected( $f['kind'], '404' ); ?>><?php esc_html_e( '404', 'rocinante' ); ?></option>
                <option value="suppressed" <?php selected( $f['kind'], 'suppressed' ); ?>><?php esc_html_e( 'Suppressed archive', 'rocinante' ); ?></option>
            </select>
            <?php submit_button( __( 'Filter', 'rocinante' ), '', 'filter_action', false ); ?>
        </fieldset>
        <?php
    }
}
