<?php
/**
 * Mail log — its screen, and a submission's own emails
 *
 * wp-admin, manage_options only. Forms → Mail log, or Theme Settings → Mail
 * log on a site without the forms module; the address is the same either way:
 * admin.php?page=roci-mail-log. The list is class-roci-mail-log-table.php, the
 * data inc/mail/mail-log.php.
 *
 * 1.1.0 (8.44.1) — a submission says when the visitor's address may be wrong.
 * 1.2.0 (8.44.2) — how many problems are not seen yet, and Mark all as seen.
 * 1.3.0 (8.46.2) — Screen Options has "Number of items per page" (user option
 * roci_mail_log_per_page, 1 to 200).
 *
 * File:    inc/mail/mail-log-screen.php
 * Version: 1.3.0
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_mail_log_url()
 *
 * @param  array $args Filters: type, result, date_from, date_to, s, submission.
 * @return string Unescaped.
 */
function roci_mail_log_url( $args = array() ) {
    return add_query_arg( array( 'page' => 'roci-mail-log' ) + $args, admin_url( 'admin.php' ) );
}

/** On admin_menu, after Submissions and the import. */
function roci_mail_log_menu() {
    $forms = function_exists( 'roci_forms_enabled' ) && roci_forms_enabled();
    $name  = __( 'Mail log', 'rocinante' );
    $hook  = add_submenu_page( $forms ? 'roci-forms' : 'roci-theme-settings', $name, $name, 'manage_options', 'roci-mail-log', 'roci_mail_log_screen' );

    if ( $hook ) {
        add_action( 'load-' . $hook, 'roci_mail_log_screen_load' );
    }
}
add_action( 'admin_menu', 'roci_mail_log_menu', 20 );

/** Before the screen: the list table's class, and its rows per page in Screen Options. */
function roci_mail_log_screen_load() {
    require_once get_template_directory() . '/inc/mail/class-roci-mail-log-table.php';
    add_screen_option( 'per_page', array( 'default' => Roci_Mail_Log_Table::PER_PAGE, 'option' => 'roci_mail_log_per_page' ) );
}

/**
 * roci_mail_log_per_page_save()
 *
 * On set_screen_option_roci_mail_log_per_page, which core runs before the
 * screen loads: the number to keep for this user, 200 at most.
 *
 * @param  mixed  $keep   false = do not save.
 * @param  string $option
 * @param  mixed  $value  As typed.
 * @return mixed
 */
function roci_mail_log_per_page_save( $keep, $option, $value ) {
    return (int) $value > 0 ? min( 200, (int) $value ) : $keep; // Roci_Mail_Log_Table::PER_PAGE_MAX, not loaded yet.
}
add_filter( 'set_screen_option_roci_mail_log_per_page', 'roci_mail_log_per_page_save', 10, 3 );

/**
 * roci_mail_log_result_html()
 *
 * (internal) A row's result: a dot, the word, and what went wrong.
 *
 * @param  array  $row
 * @param  string $note Added to the word.
 * @return string Escaped.
 */
function roci_mail_log_result_html( $row, $note = '' ) {
    $results = roci_mail_log_results();
    $light   = isset( $results[ $row['result'] ] ) ? $results[ $row['result'] ][1] : 'attention';
    $html    = roci_systems_light( $light ) . esc_html( roci_mail_log_result_label( $row['result'] ) . ( '' !== $note ? ' — ' . $note : '' ) );
    $why     = 'unfinished' === $row['result'] ? __( 'The send stopped half way, or is still going. It may not have arrived.', 'rocinante' ) : $row['error'];

    return '' !== $why ? $html . '<br><span class="description">' . esc_html( $why ) . '</span>' : $html;
}

/**
 * roci_mail_log_unseen_line()
 *
 * (internal) Above the list: the problems not marked as seen, with the button,
 * whatever the filters; or, on "Problems only", that all of them are.
 *
 * @param bool $problems Whether the list shows problems only.
 */
function roci_mail_log_unseen_line( $problems ) {
    $new = roci_mail_failures_count( roci_mail_failures_cleared() );

    if ( $new ) {
        ?>
        <div class="roci-mail-log-unseen" style="display:flex;flex-wrap:wrap;align-items:center;gap:.5em 1em">
            <strong>
                <?php
                /* translators: %s: number of problems. */
                echo esc_html( sprintf( _n( '%s problem not seen yet.', '%s problems not seen yet.', $new, 'rocinante' ), number_format_i18n( $new ) ) );
                ?>
            </strong>
            <?php roci_mail_failures_clear_form( __( 'Mark all mail problems as seen, for the whole site? Nothing is deleted.', 'rocinante' ) ); ?>
        </div>
        <?php
    } elseif ( $problems && roci_mail_failures_count() ) {
        echo '<p><strong>' . esc_html__( 'All problems are marked as seen. They stay in the log.', 'rocinante' ) . '</strong></p>';
    }
}

/** Print the screen. */
function roci_mail_log_screen() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You are not allowed to do that.', 'rocinante' ), 403 );
    }

    require_once get_template_directory() . '/inc/mail/class-roci-mail-log-table.php';

    $plugin = roci_mail_active_smtp_plugin();
    $f      = Roci_Mail_Log_Table::filters();
    $table  = new Roci_Mail_Log_Table();
    $table->prepare_items();
    ?>
    <div class="wrap roci-mail-log">
        <style><?php echo roci_systems_light_css( '.roci-mail-log' ); // Fixed CSS. ?>
            .roci-mail-log .column-sent_at{width:9em}
            .roci-mail-log .column-type,.roci-mail-log .column-submission{width:11em}
            .roci-mail-log .column-recipient,.roci-mail-log .column-result{overflow-wrap:anywhere}
        </style>
        <h1><?php esc_html_e( 'Mail log', 'rocinante' ); ?></h1>

        <?php if ( '' !== $plugin ) : ?>
            <div class="notice notice-info inline"><p>
                <?php
                /* translators: %s: the SMTP plugin's name. */
                echo esc_html( sprintf( __( '%s sends this site\'s mail at the moment, so some emails may be missing here. This log is complete only after the site uses the theme\'s mail.', 'rocinante' ), $plugin ) );
                ?>
            </p></div>
        <?php endif; ?>

        <p><?php echo esc_html( roci_mail_log_summary() ); ?></p>
        <p class="description">
            <?php
            /* translators: %d: number of days. */
            echo esc_html( sprintf( __( 'Every email this site sends, one line per recipient, for %d days. "Sent" means the mail server accepted it; it can still bounce later. "Delivered", "Delayed" and "Bounced" come from the email service, when delivery reports are set up. The text of an email is never kept here.', 'rocinante' ), roci_mail_log_days() ) );
            ?>
        </p>

        <?php if ( $f['submission'] ) : ?>
            <p><strong>
                <?php
                /* translators: %d: the submission's number. */
                echo esc_html( sprintf( __( 'Only the emails about submission %d.', 'rocinante' ), $f['submission'] ) );
                ?>
            </strong></p>
        <?php endif; ?>

        <?php roci_mail_log_unseen_line( 'problem' === $f['result'] ); ?>

        <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
            <input type="hidden" name="page" value="roci-mail-log">
            <?php $table->search_box( __( 'Search address or subject', 'rocinante' ), 'roci-mail-log' ); ?>
            <?php $table->display(); ?>
        </form>
    </div>
    <?php
}

/**
 * roci_mail_log_visitor_note()
 *
 * (internal) For a bounced email to the visitor (the auto-reply, or it sent
 * again): that the address they typed may be wrong. '' for any other row.
 *
 * @param  array $row
 * @return string
 */
function roci_mail_log_visitor_note( $row ) {
    if ( ! in_array( $row['result'], array( 'bounced', 'invalid' ), true ) ) {
        return '';
    }

    $visitor = 'auto-reply' === $row['type']
        || ( 'resend' === $row['type'] && strtolower( trim( (string) get_post_meta( $row['submission'], '_roci_form_email', true ) ) ) === $row['recipient'] );

    return $visitor ? __( 'the visitor\'s address may be wrong', 'rocinante' ) : '';
}

/**
 * roci_mail_log_submission_box()
 *
 * On a submission's screen, under its details (forms-cpt.php): the emails
 * about it, the newest ten.
 *
 * @param int $post_id
 */
function roci_mail_log_submission_box( $post_id ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $rows = roci_mail_log_rows( array( 'submission' => (int) $post_id ), 10 );

    if ( ! $rows ) {
        return;
    }
    ?>
    <div class="roci-mail-log">
        <style><?php echo roci_systems_light_css( '.roci-mail-log' ); // Fixed CSS. ?></style>
        <p><strong><?php esc_html_e( 'Emails about this submission', 'rocinante' ); ?></strong></p>
        <ul>
            <?php foreach ( $rows as $row ) : ?>
                <li>
                    <?php echo esc_html( roci_mail_failures_time( $row['sent_at'] ) . ' · ' . roci_mail_log_type_label( $row['type'] ) . ( '' !== $row['recipient'] ? ' · ' . $row['recipient'] : '' ) ); ?>
                    · <?php echo roci_mail_log_result_html( $row, roci_mail_log_visitor_note( $row ) ); // Escaped in the builder. ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <p><a href="<?php echo esc_url( roci_mail_log_url( array( 'submission' => (int) $post_id ) ) ); ?>"><?php esc_html_e( 'See them in the mail log', 'rocinante' ); ?></a></p>
    </div>
    <?php
}
