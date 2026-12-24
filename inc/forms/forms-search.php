<?php
/**
 * Forms — finding submissions: the search text, the dates, what the list shows
 *
 * THE SEARCH TEXT  is the submission's post_content: name, email, every answer as it read
 *   when it was sent, the notes, and a digits-only copy of every phone number. Never a
 *   label: "hotel" would find every submission of a form with a Hotel field. WordPress's own
 *   search reads it. It is on one line, without < > [ ]: a visitor wrote it, and nothing may
 *   run it as markup or a shortcode.
 *   Written when a submission is stored and when a note is added or deleted, straight to the
 *   row: wp_update_post() would filter it by the visitor's rights ("&" → "&amp;"), change
 *   the modified date and purge the page cache.
 *   A submission without one is older than 8.42.0. The daily roci_forms_cleanup writes
 *   ROCI_SUBMISSIONS_BATCH of them per run, wp roci forms index-submissions all of them.
 *   Until none is left the search also reads the title (name and form), as it always did.
 *
 * THE LIST  roci_submission_list_args() is what the list shows: form, view, search, dates.
 *   The list, the numbers beside its views and the CSV (forms-export.php) all use it, so they
 *   cannot disagree.
 *
 * File:    inc/forms/forms-search.php
 * Version: 1.0.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** How many submissions are read or written at a time. */
const ROCI_SUBMISSIONS_BATCH = 200;


// ============================================================
// THE SEARCH TEXT
// ============================================================

/**
 * roci_submission_index_text()
 *
 * @param  int $post_id
 * @return string Never '': that is what marks a submission without one.
 */
function roci_submission_index_text( $post_id ) {
    $form  = roci_submission_known_form( (string) get_post_meta( $post_id, '_roci_form_id', true ) );
    $parts = array(
        (string) get_post_meta( $post_id, '_roci_form_name', true ),
        (string) get_post_meta( $post_id, '_roci_form_email', true ),
    );

    foreach ( array_filter( (array) get_post_meta( $post_id, '_roci_form_values', true ), 'is_array' ) as $id => $row ) {
        $parts[] = roci_submission_answer( $row, isset( $form['fields'][ $id ] ) ? $form['fields'][ $id ] : null );
    }
    foreach ( roci_submission_notes( $post_id ) as $note ) {
        $parts[] = (string) $note['text'];
    }

    foreach ( $parts as $part ) {
        if ( preg_match_all( '/\d[\d\s().\-]{4,}\d/', $part, $found ) ) {
            foreach ( $found[0] as $number ) {
                $digits = preg_replace( '/\D/', '', $number );
                if ( strlen( $digits ) >= 6 ) {
                    $parts[] = $digits;
                }
            }
        }
    }

    $parts = array_map( function ( $part ) {
        return trim( preg_replace( '/[ \t\r\n\f\v]+/', ' ', str_replace( array( '<', '>', '[', ']' ), ' ', $part ) ) );
    }, $parts );
    $text  = implode( ' · ', array_unique( array_filter( $parts, 'strlen' ) ) );

    return '' !== $text ? $text : '—';
}

/**
 * roci_submission_index()
 *
 * Write a submission's search text.
 *
 * @param  int $post_id
 * @return bool
 */
function roci_submission_index( $post_id ) {
    global $wpdb;

    $text = roci_submission_index_text( $post_id );
    if ( 'utf8' === $wpdb->get_col_charset( $wpdb->posts, 'post_content' ) ) {
        $text = wp_encode_emoji( $text ); // As core does: an old table holds no emoji.
    }

    if ( false === $wpdb->update( $wpdb->posts, array( 'post_content' => $text ), array( 'ID' => (int) $post_id ), array( '%s' ), array( '%d' ) ) ) {
        return false;
    }

    wp_cache_delete( (int) $post_id, 'posts' );
    wp_cache_set_posts_last_changed(); // Core keeps the results of a search too.

    return true;
}

/**
 * roci_submissions_unindexed()
 *
 * How many submissions have no search text yet, the trash included.
 *
 * @return int
 */
function roci_submissions_unindexed() {
    global $wpdb;

    return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'roci_submission' AND post_content = ''" );
}

/**
 * roci_submissions_index_batch()
 *
 * Write the search text of the next ones without. Asked by ID, so one that cannot be
 * written does not stop the ones after it.
 *
 * @param  int $after Only IDs above this one.
 * @return array{done: int, failed: int, last: int} last 0: there were none.
 */
function roci_submissions_index_batch( $after = 0 ) {
    global $wpdb;

    $ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'roci_submission' AND post_content = '' AND ID > %d ORDER BY ID LIMIT %d",
        $after,
        ROCI_SUBMISSIONS_BATCH
    ) ) );
    $out = array( 'done' => 0, 'failed' => 0, 'last' => $ids ? end( $ids ) : 0 );

    if ( $ids ) {
        update_meta_cache( 'post', $ids );
    }
    foreach ( $ids as $id ) {
        $out[ roci_submission_index( $id ) ? 'done' : 'failed' ]++;
    }

    return $out;
}

/** One batch a day, after the old submissions were deleted. */
function roci_submissions_index_daily() {
    if ( roci_forms_enabled() ) {
        roci_submissions_index_batch();
    }
}
add_action( 'roci_forms_cleanup', 'roci_submissions_index_daily', 20 );


// ============================================================
// WHAT THE LIST SHOWS
// ============================================================

/**
 * roci_submission_list_dates()
 *
 * The dates asked for (roci_from, roci_to), '' for one that is missing or no date. The wrong
 * way round, they are swapped.
 *
 * @return array{0: string, 1: string} YYYY-MM-DD
 */
function roci_submission_list_dates() {
    $dates = array();

    foreach ( array( 'roci_from', 'roci_to' ) as $key ) {
        $date    = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? trim( wp_unslash( $_GET[ $key ] ) ) : '';
        $dates[] = preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/D', $date, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $date : '';
    }

    return '' !== $dates[0] && '' !== $dates[1] && $dates[0] > $dates[1] ? array_reverse( $dates ) : $dates;
}

/** The search as typed, unslashed, '' for none. */
function roci_submission_list_search() {
    return isset( $_GET['s'] ) && is_string( $_GET['s'] ) ? trim( wp_unslash( $_GET['s'] ) ) : '';
}

/** Whether a search or a date narrows the list. */
function roci_submission_list_narrowed() {
    return '' !== roci_submission_list_search() . implode( '', roci_submission_list_dates() );
}

/**
 * roci_submission_list_filter()
 *
 * The form, the search and the dates of the list, for a link that keeps them.
 *
 * @return array<string, string> Raw values, without the empty ones.
 */
function roci_submission_list_filter() {
    list( $from, $to ) = roci_submission_list_dates();

    return array_filter( array(
        'roci_form' => roci_submission_list_form(),
        's'         => roci_submission_list_search(),
        'roci_from' => $from,
        'roci_to'   => $to,
    ), 'strlen' );
}

/**
 * roci_submission_list_args()
 *
 * The WP_Query arguments of the list as the address asks for it.
 *
 * @param  string|null $view A view, or null for no view (the trash lists them all).
 * @return array meta_query, date_query, s (slashed, as WP_Query expects), and search_columns.
 */
function roci_submission_list_args( $view ) {
    $form              = roci_submission_list_form();
    $search            = roci_submission_list_search();
    list( $from, $to ) = roci_submission_list_dates();

    $meta = array();
    if ( '' !== $form ) {
        $meta[] = array( 'key' => '_roci_form_id', 'value' => $form );
    }
    if ( null !== $view ) {
        $meta[] = roci_submission_view_meta_query( $view );
    }

    $dates = array();
    if ( '' !== $from ) {
        $dates['after'] = $from . ' 00:00:00';
    }
    if ( '' !== $to ) {
        $dates['before'] = $to . ' 23:59:59';
    }

    // A phone number, however it is typed: its digits are in the search text.
    if ( preg_match( '/^\+?[\d\s().\-]+$/D', $search ) && strlen( preg_replace( '/\D/', '', $search ) ) >= 6 ) {
        $search = preg_replace( '/\D/', '', $search );
    }

    $args = array(
        'meta_query' => $meta ? array( 'relation' => 'AND' ) + $meta : array(),
        'date_query' => $dates ? array( $dates + array( 'column' => 'post_date', 'inclusive' => true ) ) : array(),
        's'          => wp_slash( $search ),
    );
    if ( '' !== $search && ! roci_submissions_unindexed() ) {
        $args['search_columns'] = array( 'post_content' ); // Not the title: it has the form's name.
    }

    return $args;
}

/**
 * roci_submission_list_ids()
 *
 * Every submission the list shows, on all its pages, newest first.
 *
 * @param  string|null $view   As roci_submission_list_args().
 * @param  string      $status 'any' (without the trash) or 'trash'.
 * @return int[]
 */
function roci_submission_list_ids( $view, $status = 'any' ) {
    return array_map( 'intval', get_posts( array(
        'post_type'        => 'roci_submission',
        'post_status'      => $status,
        'numberposts'      => -1,
        'orderby'          => array( 'date' => 'DESC', 'ID' => 'DESC' ),
        'fields'           => 'ids',
        'suppress_filters' => true,
    ) + roci_submission_list_args( $view ) ) );
}

/** The From and To fields stand in for core's list of months. */
function roci_submission_no_months( $disable, $post_type ) {
    return 'roci_submission' === $post_type ? true : $disable;
}
add_filter( 'disable_months_dropdown', 'roci_submission_no_months', 10, 2 );

/** From and To, beside the Form filter: roci_submission_filter_dropdown() prints them. */
function roci_submission_date_fields() {
    list( $from, $to ) = roci_submission_list_dates();
    ?>
    <label for="roci-from"><?php esc_html_e( 'From', 'rocinante' ); ?></label>
    <input type="date" name="roci_from" id="roci-from" value="<?php echo esc_attr( $from ); ?>">
    <label for="roci-to-date"><?php esc_html_e( 'To', 'rocinante' ); ?></label>
    <input type="date" name="roci_to" id="roci-to-date" value="<?php echo esc_attr( $to ); ?>">
    <?php
}

/** While searching: some submissions can only be found by name yet. */
function roci_submission_search_notice() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

    if ( ! $screen || 'edit-roci_submission' !== $screen->id || '' === roci_submission_list_search() ) {
        return;
    }

    $left = roci_submissions_unindexed();
    if ( $left ) {
        /* translators: 1: number of submissions, 2: how many are added each day. */
        echo '<div class="notice notice-info"><p>' . esc_html( sprintf( _n( '%1$s older submission can only be found by name for now. It is added to the search tonight.', '%1$s older submissions can only be found by name for now. They are added to the search, %2$s a day.', $left, 'rocinante' ), number_format_i18n( $left ), number_format_i18n( ROCI_SUBMISSIONS_BATCH ) ) ) . '</p></div>';
    }
}
add_action( 'admin_notices', 'roci_submission_search_notice' );
