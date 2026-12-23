<?php
/**
 * Forms — the Forms widget on the dashboard
 *
 * wp-admin only, manage_options. One row per form that is on the site (made in
 * wp-admin and published, or in code): its name, unread and total, linked to the
 * Submissions list. A line for submissions held for review, when there are any.
 *
 * NAMES AND NUMBERS ONLY: no visitor's name, no address, no answer. Why an email
 * was not sent is the Mail failures widget's; how a form is set up, Systems Check's.
 *
 * The numbers are roci_submission_count()'s, so they agree with the list and the
 * menu bubble. "Total" is the list's All view: no spam, no trash. A form that is
 * switched off has no row; its submissions are under "All submissions".
 *
 * 1.0.1 (8.38.2) — the empty state names the Forms menu.
 *
 * File:    inc/forms/forms-dashboard.php
 * Version: 1.0.1
 * Updated: 2026-12-23
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** On wp_dashboard_setup. */
function roci_forms_dashboard() {
    if ( roci_forms_enabled() && current_user_can( 'manage_options' ) ) {
        wp_add_dashboard_widget( 'roci_forms_widget', __( 'Forms', 'rocinante' ), 'roci_forms_widget' );
    }
}
add_action( 'wp_dashboard_setup', 'roci_forms_dashboard' );

/**
 * roci_forms_widget_rows()
 *
 * The forms on the site: those with unread submissions first, then by name.
 *
 * @return array[] Each: id, label, unread, total.
 */
function roci_forms_widget_rows() {
    $rows = array();

    foreach ( roci_get_forms() as $id => $form ) {
        $rows[] = array(
            'id'     => (string) $id,
            'label'  => $form['label'],
            'unread' => roci_submission_count( 'unread', (string) $id ),
            'total'  => roci_submission_count( 'all', (string) $id ),
        );
    }

    usort( $rows, function ( $a, $b ) {
        return array( $a['unread'] ? 0 : 1, strtolower( remove_accents( $a['label'] ) ) ) <=> array( $b['unread'] ? 0 : 1, strtolower( remove_accents( $b['label'] ) ) );
    } );

    return $rows;
}

/**
 * (internal) A number that opens its list; 0 opens nothing.
 *
 * @param  int    $n
 * @param  array  $args What the list is filtered to.
 * @param  string $what What is counted, for a screen reader.
 * @return string Escaped.
 */
function roci_forms_widget_number( $n, $args, $what ) {
    if ( ! $n ) {
        return '0';
    }

    return '<a href="' . esc_url( add_query_arg( array( 'post_type' => 'roci_submission' ) + $args, admin_url( 'edit.php' ) ) ) . '">' . esc_html( number_format_i18n( $n ) ) . '<span class="screen-reader-text"> ' . esc_html( $what ) . '</span></a>';
}

/** The widget. */
function roci_forms_widget() {
    $rows = roci_forms_widget_rows();
    $held = roci_submission_count( 'flagged' );
    ?>
    <style>
        .roci-forms-widget { width: 100%; border-collapse: collapse; font-size: 14px; }
        .roci-forms-widget th, .roci-forms-widget td { padding: 8px 0; border-bottom: 1px solid #f0f0f1; text-align: right; font-weight: 400; }
        .roci-forms-widget th:first-child { text-align: left; }
        .roci-forms-widget th + *, .roci-forms-widget td + * { padding-left: 16px; }
        .roci-forms-widget thead th { font-size: 13px; color: #50575e; }
        .roci-forms-widget .is-unread > * { font-weight: 600; }
    </style>
    <?php if ( $rows ) : ?>
        <table class="roci-forms-widget">
            <thead><tr>
                <th scope="col"><?php esc_html_e( 'Form', 'rocinante' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Unread', 'rocinante' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Total', 'rocinante' ); ?></th>
            </tr></thead>
            <tbody>
                <?php foreach ( $rows as $row ) : ?>
                    <tr<?php echo $row['unread'] ? ' class="is-unread"' : ''; ?>>
                        <th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
                        <?php /* translators: %s: the form's name. */ ?>
                        <td><?php echo roci_forms_widget_number( $row['unread'], array( 'roci_form' => $row['id'], 'roci_view' => 'unread' ), sprintf( __( 'unread submissions of %s', 'rocinante' ), $row['label'] ) ); // Escaped there. ?></td>
                        <?php /* translators: %s: the form's name. */ ?>
                        <td><?php echo roci_forms_widget_number( $row['total'], array( 'roci_form' => $row['id'] ), sprintf( __( 'submissions of %s', 'rocinante' ), $row['label'] ) ); // Escaped there. ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else : ?>
        <p><?php esc_html_e( 'No form is on the site yet.', 'rocinante' ); ?> <a href="<?php echo esc_url( roci_forms_tab_url() ); ?>"><?php esc_html_e( 'Make one under Forms', 'rocinante' ); ?></a></p>
    <?php endif; ?>
    <?php if ( $held ) : ?>
        <p><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=roci_submission&roci_view=flagged' ) ); ?>">
            <?php
            /* translators: %s: number of submissions. */
            echo esc_html( sprintf( _n( '%s submission is held for your review', '%s submissions are held for your review', $held, 'rocinante' ), number_format_i18n( $held ) ) );
            ?>
        </a></p>
    <?php endif; ?>
    <p><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=roci_submission' ) ); ?>"><?php esc_html_e( 'All submissions', 'rocinante' ); ?></a></p>
    <?php
}
