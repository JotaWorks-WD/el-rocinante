<?php
/**
 * Forms — submissions as a CSV file
 *
 * WHAT IS IN IT  exactly what the list shows (roci_submission_list_ids()): form, view, search,
 *   dates. Spam therefore only from the Spam view. The trash has no export.
 *
 * COLUMNS, one form: Date, Status, Handled, Sent from; one per field of the form in its order,
 *   under today's label; "Label (removed)" for an answer whose field is gone; Notes. A field
 *   without a stored row (not shown to the visitor, or added since) is blank. A form that was
 *   deleted has the stored labels, as they are. A choice reads as it did when it was sent.
 *   All forms: Date, Form, Status, Handled, Name, Email, Sent from, Answers ("Label: text; …"),
 *   Notes.
 *
 * SAFE TO OPEN  UTF-8 with a BOM. A cell that starts with = + - @, a tab or a line break gets a
 *   leading apostrophe: a spreadsheet would run it as a formula, and a visitor wrote it.
 *
 * STREAMED  the IDs are read once, so a submission that arrives meanwhile shifts nothing; the
 *   rows go out ROCI_SUBMISSIONS_BATCH at a time. No file is written on the server.
 *
 * WHO  roci_submissions_can(), and a nonce.
 *
 * File:    inc/forms/forms-export.php
 * Version: 1.0.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * "Download CSV" beside the filters, with the list's own form, view, search and dates.
 *
 * @param string $which top | bottom
 */
function roci_submissions_export_button( $which ) {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

    if ( 'top' !== $which || ! $screen || 'edit-roci_submission' !== $screen->id || ! roci_submissions_can() || ( isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'] ) ) {
        return;
    }

    $view = roci_submission_current_view();
    $url  = admin_url( 'admin-post.php?' . http_build_query( array( 'action' => 'roci_submissions_export', 'roci_view' => $view, '_wpnonce' => wp_create_nonce( 'roci_submissions_export' ) ) + roci_submission_list_filter(), '', '&' ) );
    ?>
    <div class="alignleft actions roci-export">
        <a class="button" href="<?php echo esc_url( $url ); ?>" aria-describedby="roci-export-help"><?php esc_html_e( 'Download CSV', 'rocinante' ); ?></a>
        <span class="description" id="roci-export-help"><?php esc_html_e( 'The submissions listed here, on every page. For safety, a value that starts with + (such as +506…), =, - or @ has an apostrophe in front.', 'rocinante' ); ?></span>
    </div>
    <?php
}
add_action( 'manage_posts_extra_tablenav', 'roci_submissions_export_button', 20 );

/** The download (admin-post.php). */
function roci_submissions_export_action() {
    if ( ! roci_submissions_can() ) {
        wp_die( esc_html__( 'You cannot download submissions.', 'rocinante' ), 403 );
    }
    check_admin_referer( 'roci_submissions_export' );

    $ids  = roci_submission_list_ids( roci_submission_current_view() );
    $form = roci_submission_list_form();

    if ( function_exists( 'set_time_limit' ) ) {
        @set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- some hosts forbid it, loudly.
    }
    while ( ob_get_level() ) {
        ob_end_clean(); // Streamed, and nothing a plugin printed may stand in the file.
    }

    nocache_headers();
    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="' . roci_submissions_export_name( $form ) . '"' );
    header( 'X-Content-Type-Options: nosniff' );

    $out = fopen( 'php://output', 'w' );
    roci_submissions_export_write( $out, $ids, $form );
    fclose( $out );
    exit;
}
add_action( 'admin_post_roci_submissions_export', 'roci_submissions_export_action' );

/**
 * roci_submissions_export_name()
 *
 * {form}_{dates}_{today}.csv
 *
 * @param  string $form '' for all.
 * @return string
 */
function roci_submissions_export_name( $form ) {
    list( $from, $to ) = roci_submission_list_dates();

    if ( '' !== $from && '' !== $to ) {
        $dates = $from . '_to_' . $to;
    } elseif ( '' !== $from ) {
        $dates = 'from_' . $from;
    } else {
        $dates = '' !== $to ? 'until_' . $to : 'all-dates';
    }

    return ( '' !== $form ? $form : 'all-forms' ) . '_' . $dates . '_' . wp_date( 'Y-m-d' ) . '.csv';
}

/**
 * roci_submissions_export_write()
 *
 * @param resource $out
 * @param int[]    $ids
 * @param string   $form '' for all forms.
 */
function roci_submissions_export_write( $out, $ids, $form ) {
    $chunks = array_chunk( $ids, ROCI_SUBMISSIONS_BATCH );
    $fields = array(); // Field id => heading, for one form.

    if ( '' !== $form ) {
        $known = roci_submission_known_form( $form );
        foreach ( $known ? $known['fields'] : array() as $id => $field ) {
            $fields[ $id ] = $field['label'];
        }
        // The heading comes first, so the answers without a field are looked for first.
        foreach ( $chunks as $chunk ) {
            update_meta_cache( 'post', $chunk );
            foreach ( $chunk as $post_id ) {
                foreach ( roci_submissions_export_rows( $post_id ) as $id => $row ) {
                    if ( ! isset( $fields[ $id ] ) ) {
                        $label = isset( $row['label'] ) && '' !== $row['label'] ? (string) $row['label'] : (string) $id;
                        /* translators: %s: the label of a field the form no longer has. */
                        $fields[ $id ] = $known ? sprintf( __( '%s (removed)', 'rocinante' ), $label ) : $label;
                    }
                }
            }
            roci_submissions_export_forget();
        }
    }

    $date    = __( 'Date', 'rocinante' );
    $status  = __( 'Status', 'rocinante' );
    $handled = __( 'Handled', 'rocinante' );
    $page    = __( 'Sent from', 'rocinante' );
    $notes   = __( 'Notes', 'rocinante' );

    fwrite( $out, "\xEF\xBB\xBF" );
    roci_submissions_export_line( $out, '' !== $form
        ? array_merge( array( $date, $status, $handled, $page ), array_values( $fields ), array( $notes ) )
        : array( $date, __( 'Form', 'rocinante' ), $status, $handled, __( 'Name', 'rocinante' ), __( 'Email', 'rocinante' ), $page, __( 'Answers', 'rocinante' ), $notes ) );

    foreach ( $chunks as $chunk ) {
        _prime_post_caches( $chunk, false, true );
        foreach ( $chunk as $post_id ) {
            if ( get_post( $post_id ) ) { // Deleted while the file was going out.
                roci_submissions_export_line( $out, roci_submissions_export_cells( $post_id, '' !== $form ? array_keys( $fields ) : null ) );
            }
        }
        roci_submissions_export_forget();
        fflush( $out );
        flush();
    }
}

/** (internal) The rows read so far are not needed again: memory only, never a shared cache. */
function roci_submissions_export_forget() {
    if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_runtime' ) ) {
        wp_cache_flush_runtime();
    }
}

/** (internal) A submission's stored rows, field id => row. */
function roci_submissions_export_rows( $post_id ) {
    return array_filter( (array) get_post_meta( $post_id, '_roci_form_values', true ), 'is_array' );
}

/**
 * roci_submissions_export_cells()
 *
 * One submission.
 *
 * @param  int        $post_id
 * @param  array|null $columns The field ids, or null for all forms.
 * @return string[]
 */
function roci_submissions_export_cells( $post_id, $columns ) {
    $form_id  = (string) get_post_meta( $post_id, '_roci_form_id', true );
    $form     = roci_submission_known_form( $form_id );
    $statuses = roci_submission_statuses();
    $status   = (string) get_post_meta( $post_id, '_roci_form_status', true );
    $status   = isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status;
    $handled  = is_array( get_post_meta( $post_id, '_roci_handled', true ) ) ? __( 'Yes', 'rocinante' ) : __( 'No', 'rocinante' );
    $date     = get_the_date( 'Y-m-d H:i', $post_id );
    $page     = (string) get_post_meta( $post_id, '_roci_form_source', true );
    $rows     = roci_submissions_export_rows( $post_id );
    $answers  = array();

    foreach ( $rows as $id => $row ) {
        $answers[ $id ] = roci_submission_answer( $row, isset( $form['fields'][ $id ] ) ? $form['fields'][ $id ] : null );
    }

    $notes = implode( "\n", array_map( function ( $note ) {
        /* translators: 1: date and time, 2: user display name. */
        return roci_submission_by_line( __( '%1$s, %2$s', 'rocinante' ), $note ) . ': ' . $note['text'];
    }, roci_submission_notes( $post_id ) ) );

    if ( null !== $columns ) {
        $cells = array( $date, $status, $handled, $page );
        foreach ( $columns as $id ) {
            $cells[] = isset( $answers[ $id ] ) ? $answers[ $id ] : '';
        }
        $cells[] = $notes;

        return $cells;
    }

    $text = array();
    foreach ( $answers as $id => $answer ) {
        if ( '' !== $answer ) {
            $text[] = ( isset( $rows[ $id ]['label'] ) ? $rows[ $id ]['label'] : $id ) . ': ' . $answer;
        }
    }

    return array( $date, $form ? $form['label'] : $form_id, $status, $handled, (string) get_post_meta( $post_id, '_roci_form_name', true ), (string) get_post_meta( $post_id, '_roci_form_email', true ), $page, implode( '; ', $text ), $notes );
}

/**
 * (internal) One line of the file, every cell guarded.
 *
 * @param resource $out
 * @param string[] $cells
 */
function roci_submissions_export_line( $out, $cells ) {
    fputcsv( $out, array_map( function ( $cell ) {
        $cell = (string) $cell;
        return '' !== $cell && false !== strpos( "=+-@\t\r\n", $cell[0] ) ? "'" . $cell : $cell;
    }, $cells ), ',', '"', '' );
}
