<?php
/**
 * Mail failures — a short log of mail that did not go out, and an alert in
 * wp-admin (v8.32.0)
 *
 * ALWAYS LOADED, like inc/mail/mail.php: no flag. It listens to WordPress's
 * wp_mail_failed, so it covers everything that sends through wp_mail() — the
 * forms module, a form plugin, password resets — and costs nothing while mail
 * works. The alert is in the admin and never an email: mail is what is broken.
 *
 * THE STORE. One option, roci_mail_failures (autoload off):
 *   items         newest first, each array( id, time (Unix), to, subject, error )
 *   last_id       counts up, never reused, so a dismissal knows what it covered
 *   recovered_id  the last_id when a message next went through (0 = not yet)
 *   recovered     when that was (Unix)
 * At most ROCI_MAIL_FAILURES_MAX (100) entries, none older than
 * ROCI_MAIL_FAILURES_DAYS (30): pruned on every write and every admin read, so
 * there is no table and no cron event. The message body, headers and
 * attachments are never stored, and the error passes roci_mail_scrub() (no
 * SMTP password, the login masked).
 *
 * WHERE IT SHOWS (manage_options):
 *   an admin notice on every screen, until dismissed; dismissing is per user
 *   and lasts until the next failure
 *   Dashboard → "Mail failures", only while there are any
 *   Theme Settings → Mail → Mail failures: the list, and Clear
 *   Insights → Overview: a panel (when Insights is loaded)
 *   wp roci mail-status (one line) and
 *   wp roci mail-failures [--format=<table|json|csv>] [--clear]
 *
 * WHAT IT CANNOT SEE: a message the provider accepted and then bounced or
 * blocked (the provider's own log has those), and mail sent by a plugin that
 * bypasses wp_mail() without firing wp_mail_failed.
 *
 * PERSONAL DATA: "to" and the subject can identify a visitor. WordPress's
 * personal-data export and erase tools find entries by recipient address.
 *
 * REMOVE WHAT IT STORED: wp option delete roci_mail_failures
 *
 * File:    inc/mail/mail-failures.php
 * Version: 1.0.0
 * Updated: 2026-12-22
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** Entries kept. */
const ROCI_MAIL_FAILURES_MAX = 100;

/** Days an entry is kept. */
const ROCI_MAIL_FAILURES_DAYS = 30;


// ============================================================
// THE STORE
// ============================================================

/**
 * roci_mail_failures_data()
 *
 * Internal. The option, normalised, without entries past the retention.
 *
 * @return array{items: array[], last_id: int, recovered_id: int, recovered: int}
 */
function roci_mail_failures_data() {
    $raw  = get_option( 'roci_mail_failures', array() );
    $raw  = is_array( $raw ) ? $raw : array();
    $data = array(
        'items'        => isset( $raw['items'] ) && is_array( $raw['items'] ) ? $raw['items'] : array(),
        'last_id'      => isset( $raw['last_id'] ) ? (int) $raw['last_id'] : 0,
        'recovered_id' => isset( $raw['recovered_id'] ) ? (int) $raw['recovered_id'] : 0,
        'recovered'    => isset( $raw['recovered'] ) ? (int) $raw['recovered'] : 0,
    );

    $oldest        = time() - ROCI_MAIL_FAILURES_DAYS * DAY_IN_SECONDS;
    $data['items'] = array_slice( array_values( array_filter( $data['items'], function ( $item ) use ( $oldest ) {
        return is_array( $item ) && isset( $item['id'], $item['time'], $item['to'], $item['subject'], $item['error'] ) && (int) $item['time'] >= $oldest;
    } ) ), 0, ROCI_MAIL_FAILURES_MAX );

    return $data;
}

/**
 * roci_mail_failures_save()
 *
 * Internal.
 *
 * @param array $data
 */
function roci_mail_failures_save( $data ) {
    update_option( 'roci_mail_failures', $data, false );
}

/**
 * roci_mail_failures()
 *
 * The recorded failures, newest first.
 *
 * @return array[] Each: id, time (Unix), to, subject, error.
 */
function roci_mail_failures() {
    return roci_mail_failures_data()['items'];
}

/**
 * roci_mail_failures_prune()
 *
 * On admin_init: write the pruned list back when something expired, so an old
 * address does not stay in the database on a site whose mail has recovered.
 */
function roci_mail_failures_prune() {
    $raw = get_option( 'roci_mail_failures', array() );

    if ( ! is_array( $raw ) || empty( $raw['items'] ) || ! is_array( $raw['items'] ) ) {
        return;
    }

    $data = roci_mail_failures_data();

    if ( count( $data['items'] ) !== count( $raw['items'] ) ) {
        roci_mail_failures_save( $data );
    }
}
add_action( 'admin_init', 'roci_mail_failures_prune' );

/**
 * roci_mail_failures_clear()
 *
 * Empty the list. last_id is kept, so ids never repeat.
 */
function roci_mail_failures_clear() {
    $data          = roci_mail_failures_data();
    $data['items'] = array();

    roci_mail_failures_save( $data );
}

/**
 * roci_mail_failures_clip()
 *
 * Internal. One line of plain text, at most $max characters.
 *
 * @param  mixed $text
 * @param  int   $max
 * @return string
 */
function roci_mail_failures_clip( $text, $max ) {
    $text = is_scalar( $text ) ? sanitize_text_field( wp_strip_all_tags( (string) $text ) ) : '';

    // By character, not byte; a string that is not valid UTF-8 falls back.
    return preg_match( '/^.{0,' . (int) $max . '}/us', $text, $m ) ? $m[0] : substr( $text, 0, (int) $max );
}


// ============================================================
// RECORDING
// ============================================================

/**
 * roci_mail_failures_record()
 *
 * On wp_mail_failed: add an entry.
 *
 * @param WP_Error $error Its data carries to, subject, message, headers…
 */
function roci_mail_failures_record( $error ) {
    if ( ! is_object( $error ) || ! method_exists( $error, 'get_error_message' ) ) {
        return;
    }

    $info = method_exists( $error, 'get_error_data' ) ? $error->get_error_data() : array();
    $info = is_array( $info ) ? $info : array();
    $to   = isset( $info['to'] ) ? $info['to'] : '';
    $to   = is_array( $to ) ? implode( ', ', array_filter( $to, 'is_scalar' ) ) : $to;

    // "Name <a@b.c>" → "Name a@b.c": the tag stripper would eat the address.
    $to = is_scalar( $to ) ? str_replace( array( '<', '>' ), ' ', (string) $to ) : '';

    $data = roci_mail_failures_data();
    $data['last_id']++;

    array_unshift( $data['items'], array(
        'id'      => $data['last_id'],
        'time'    => time(),
        'to'      => roci_mail_failures_clip( $to, 200 ),
        'subject' => roci_mail_failures_clip( isset( $info['subject'] ) ? $info['subject'] : '', 200 ),
        'error'   => roci_mail_failures_clip( roci_mail_scrub( $error->get_error_message() ), 300 ),
    ) );

    $data['items'] = array_slice( $data['items'], 0, ROCI_MAIL_FAILURES_MAX );

    roci_mail_failures_save( $data );
}
add_action( 'wp_mail_failed', 'roci_mail_failures_record' );

/**
 * roci_mail_failures_recovered()
 *
 * On wp_mail_succeeded (WordPress 5.9+): the first message to go through after
 * a failure is noted, so the alert can say so. One option read per message
 * sent; a write only on that first one.
 */
function roci_mail_failures_recovered() {
    $data = roci_mail_failures_data();

    if ( ! $data['items'] || $data['recovered_id'] === $data['last_id'] ) {
        return;
    }

    $data['recovered_id'] = $data['last_id'];
    $data['recovered']    = time();

    roci_mail_failures_save( $data );
}
add_action( 'wp_mail_succeeded', 'roci_mail_failures_recovered' );


// ============================================================
// WORDS
// ============================================================

/**
 * roci_mail_failures_time()
 *
 * Internal. A Unix time in the site's time zone.
 *
 * @param  int $time
 * @return string
 */
function roci_mail_failures_time( $time ) {
    return (string) wp_date( 'Y-m-d H:i', (int) $time );
}

/**
 * roci_mail_failures_recovery_text()
 *
 * Internal. "Mail has gone out since then (…)." or that nothing has.
 *
 * @param  array $data roci_mail_failures_data()
 * @return string
 */
function roci_mail_failures_recovery_text( $data ) {
    return $data['recovered_id'] === $data['last_id'] && $data['recovered']
        /* translators: %s: date and time. */
        ? sprintf( __( 'Mail has gone out since then (%s).', 'rocinante' ), roci_mail_failures_time( $data['recovered'] ) )
        : __( 'No message has gone out since then.', 'rocinante' );
}

/**
 * roci_mail_failures_summary()
 *
 * One plain-text line, for wp roci mail-status, the widget and the panel.
 *
 * @return string
 */
function roci_mail_failures_summary() {
    $data = roci_mail_failures_data();
    $n    = count( $data['items'] );

    if ( ! $n ) {
        /* translators: %d: number of days. */
        return sprintf( __( 'Mail failures: none in the last %d days.', 'rocinante' ), ROCI_MAIL_FAILURES_DAYS );
    }

    /* translators: 1: number of failures, 2: number of days, 3: date and time, 4: the recovery sentence. */
    return sprintf( __( 'Mail failures: %1$d in the last %2$d days, the last at %3$s. %4$s', 'rocinante' ), $n, ROCI_MAIL_FAILURES_DAYS, roci_mail_failures_time( $data['items'][0]['time'] ), roci_mail_failures_recovery_text( $data ) );
}

/**
 * roci_mail_failures_url()
 *
 * Internal. The list: Theme Settings → Mail → Mail failures.
 *
 * @return string
 */
function roci_mail_failures_url() {
    return admin_url( 'admin.php?page=roci-theme-settings&tab=mail#roci-mail-failures' );
}


// ============================================================
// THE ALERT
// ============================================================

/**
 * roci_mail_failures_notice()
 *
 * On admin_notices, every screen: the failures this user has not dismissed.
 */
function roci_mail_failures_notice() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $data = roci_mail_failures_data();
    $seen = (int) get_user_meta( get_current_user_id(), 'roci_mail_failures_seen', true );
    $new  = array_values( array_filter( $data['items'], function ( $item ) use ( $seen ) {
        return (int) $item['id'] > $seen;
    } ) );

    if ( ! $new ) {
        return;
    }

    $last    = $new[0];
    $dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=roci_mail_failures_dismiss&id=' . (int) $last['id'] ), 'roci_mail_failures_dismiss' );
    ?>
    <div class="notice notice-error roci-mail-failures-notice">
        <p><strong>
            <?php
            /* translators: %s: number of emails. */
            echo esc_html( sprintf( _n( '%s email from this site was not sent.', '%s emails from this site were not sent.', count( $new ), 'rocinante' ), number_format_i18n( count( $new ) ) ) );
            ?>
        </strong></p>
        <p>
            <?php
            /* translators: 1: date and time, 2: recipient, 3: subject, 4: the error text. */
            echo esc_html( sprintf( __( 'Last: %1$s, to %2$s, "%3$s". Error: %4$s', 'rocinante' ), roci_mail_failures_time( $last['time'] ), $last['to'], $last['subject'], $last['error'] ) );
            ?>
            <?php echo esc_html( roci_mail_failures_recovery_text( $data ) ); ?>
        </p>
        <p>
            <a href="<?php echo esc_url( roci_mail_failures_url() ); ?>"><?php esc_html_e( 'See the mail failures', 'rocinante' ); ?></a>
            | <a href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss until the next failure', 'rocinante' ); ?></a>
        </p>
    </div>
    <?php
}
add_action( 'admin_notices', 'roci_mail_failures_notice' );

/**
 * admin-post.php?action=roci_mail_failures_dismiss&id={id} — this user has
 * seen everything up to that id (a failure that arrived since still shows).
 */
function roci_mail_failures_handle_dismiss() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You are not allowed to do that.', 'rocinante' ), 403 );
    }

    check_admin_referer( 'roci_mail_failures_dismiss' );

    $id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
    update_user_meta( get_current_user_id(), 'roci_mail_failures_seen', min( $id, roci_mail_failures_data()['last_id'] ) );

    $back = wp_get_referer();
    wp_safe_redirect( $back ? $back : admin_url() );
    exit;
}
add_action( 'admin_post_roci_mail_failures_dismiss', 'roci_mail_failures_handle_dismiss' );

/**
 * admin-post.php?action=roci_mail_failures_clear — the Mail tab's Clear.
 */
function roci_mail_failures_handle_clear() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You are not allowed to do that.', 'rocinante' ), 403 );
    }

    check_admin_referer( 'roci_mail_failures_clear', '_roci_mail_failures_nonce' );
    roci_mail_failures_clear();

    wp_safe_redirect( roci_mail_failures_url() );
    exit;
}
add_action( 'admin_post_roci_mail_failures_clear', 'roci_mail_failures_handle_clear' );


// ============================================================
// THE LIST, THE WIDGET, THE INSIGHTS PANEL
// ============================================================

/**
 * roci_mail_failures_table()
 *
 * Internal. The entries as an escaped HTML table, in a box that scrolls
 * sideways on a narrow screen.
 *
 * @param  array[] $items
 * @return string
 */
function roci_mail_failures_table( $items ) {
    $html = '<div style="overflow-x:auto" tabindex="0" role="region" aria-label="' . esc_attr__( 'Mail failures', 'rocinante' ) . '"><table class="widefat striped"><thead><tr>';

    foreach ( array( __( 'Time', 'rocinante' ), __( 'To', 'rocinante' ), __( 'Subject', 'rocinante' ), __( 'Error', 'rocinante' ) ) as $label ) {
        $html .= '<th scope="col">' . esc_html( $label ) . '</th>';
    }

    $html .= '</tr></thead><tbody>';

    foreach ( $items as $item ) {
        $html .= '<tr><td>' . esc_html( roci_mail_failures_time( $item['time'] ) ) . '</td><td>' . esc_html( $item['to'] ) . '</td><td>' . esc_html( $item['subject'] ) . '</td><td>' . esc_html( $item['error'] ) . '</td></tr>';
    }

    return $html . '</tbody></table></div>';
}

/**
 * roci_mail_failures_section()
 *
 * On roci_mail_tab_extra (inside the Mail tab's form), before the auto-replies.
 */
function roci_mail_failures_section() {
    $items = roci_mail_failures();
    ?>
    <h2 class="roci-section-title" id="roci-mail-failures"><?php esc_html_e( 'Mail failures', 'rocinante' ); ?></h2>
    <p class="roci-note"><?php echo esc_html( roci_mail_failures_summary() ); ?></p>
    <p class="roci-note">
        <?php
        /* translators: 1: number of entries, 2: number of days. */
        echo esc_html( sprintf( __( 'Every message WordPress could not hand over, from any plugin or form. The newest %1$d are kept, for %2$d days. A message the mail provider accepted and then bounced is not here: check the provider\'s own log.', 'rocinante' ), ROCI_MAIL_FAILURES_MAX, ROCI_MAIL_FAILURES_DAYS ) );
        ?>
    </p>
    <?php if ( $items ) : ?>
        <?php echo roci_mail_failures_table( $items ); // Escaped in the builder. ?>
        <?php wp_nonce_field( 'roci_mail_failures_clear', '_roci_mail_failures_nonce', false ); ?>
        <p><button type="submit" class="button" name="action" value="roci_mail_failures_clear" formaction="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" formnovalidate><?php esc_html_e( 'Clear the list', 'rocinante' ); ?></button></p>
    <?php endif; ?>
    <?php
}
add_action( 'roci_mail_tab_extra', 'roci_mail_failures_section', 5 );

/**
 * roci_mail_failures_dashboard()
 *
 * On wp_dashboard_setup: the widget, only while there are failures.
 */
function roci_mail_failures_dashboard() {
    if ( current_user_can( 'manage_options' ) && roci_mail_failures() ) {
        wp_add_dashboard_widget( 'roci_mail_failures_widget', __( 'Mail failures', 'rocinante' ), 'roci_mail_failures_widget' );
    }
}
add_action( 'wp_dashboard_setup', 'roci_mail_failures_dashboard' );

/**
 * roci_mail_failures_widget()
 *
 * The summary, the last five, and a link to the list.
 */
function roci_mail_failures_widget() {
    ?>
    <p><?php echo esc_html( roci_mail_failures_summary() ); ?></p>
    <?php echo roci_mail_failures_table( array_slice( roci_mail_failures(), 0, 5 ) ); // Escaped in the builder. ?>
    <p><a href="<?php echo esc_url( roci_mail_failures_url() ); ?>"><?php esc_html_e( 'See the mail failures', 'rocinante' ); ?></a></p>
    <?php
}

/**
 * roci_mail_failures_overview_panel()
 *
 * Insights → Overview (inc/insights/insights.php prints it, manage_options).
 */
function roci_mail_failures_overview_panel() {
    ?>
    <section class="roci-ins-panel" aria-labelledby="roci-ins-ov-mail">
        <h2 id="roci-ins-ov-mail"><?php esc_html_e( 'Mail', 'rocinante' ); ?></h2>
        <p><?php echo esc_html( roci_mail_failures_summary() ); ?></p>
        <p class="roci-ins-foot"><a href="<?php echo esc_url( roci_mail_failures_url() ); ?>"><?php esc_html_e( 'Open Theme Settings → Mail', 'rocinante' ); ?></a></p>
    </section>
    <?php
}


// ============================================================
// PERSONAL DATA
// ============================================================

/**
 * roci_mail_failures_is_to()
 *
 * Internal. Whether an entry was addressed to this email (whole address, any
 * case; never part of a longer one).
 *
 * @param  array  $item
 * @param  string $email
 * @return bool
 */
function roci_mail_failures_is_to( $item, $email ) {
    $email = strtolower( trim( (string) $email ) );

    return '' !== $email && in_array( $email, preg_split( '/[\s,;]+/', strtolower( (string) $item['to'] ) ), true );
}

/**
 * The exporter: entries addressed to this email.
 *
 * @param  string $email
 * @return array{data: array[], done: bool}
 */
function roci_mail_failures_export( $email ) {
    $out = array();

    foreach ( roci_mail_failures() as $item ) {
        if ( roci_mail_failures_is_to( $item, $email ) ) {
            $out[] = array(
                'group_id'    => 'roci-mail-failures',
                'group_label' => __( 'Emails that were not sent', 'rocinante' ),
                'item_id'     => 'roci-mail-failure-' . (int) $item['id'],
                'data'        => array(
                    array( 'name' => __( 'Time', 'rocinante' ), 'value' => roci_mail_failures_time( $item['time'] ) ),
                    array( 'name' => __( 'To', 'rocinante' ), 'value' => $item['to'] ),
                    array( 'name' => __( 'Subject', 'rocinante' ), 'value' => $item['subject'] ),
                ),
            );
        }
    }

    return array( 'data' => $out, 'done' => true );
}

/**
 * The eraser: removes those entries.
 *
 * @param  string $email
 * @return array
 */
function roci_mail_failures_erase( $email ) {
    $data = roci_mail_failures_data();
    $keep = array_values( array_filter( $data['items'], function ( $item ) use ( $email ) {
        return ! roci_mail_failures_is_to( $item, $email );
    } ) );
    $gone = count( $data['items'] ) - count( $keep );

    if ( $gone ) {
        $data['items'] = $keep;
        roci_mail_failures_save( $data );
    }

    return array( 'items_removed' => $gone > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
}

function roci_mail_failures_register_exporter( $exporters ) {
    $exporters['roci-mail-failures'] = array(
        'exporter_friendly_name' => __( 'Mail failures', 'rocinante' ),
        'callback'               => 'roci_mail_failures_export',
    );

    return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'roci_mail_failures_register_exporter' );

function roci_mail_failures_register_eraser( $erasers ) {
    $erasers['roci-mail-failures'] = array(
        'eraser_friendly_name' => __( 'Mail failures', 'rocinante' ),
        'callback'             => 'roci_mail_failures_erase',
    );

    return $erasers;
}
add_filter( 'wp_privacy_personal_data_erasers', 'roci_mail_failures_register_eraser' );


// ============================================================
// WP-CLI
// ============================================================

/**
 * `wp roci mail-failures [--format=<table|json|csv>] [--clear]`
 *
 * Exit 0 whether or not there are failures.
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_mail_failures_cli( $args, $assoc_args ) {
    if ( ! empty( $assoc_args['clear'] ) ) {
        roci_mail_failures_clear();
        WP_CLI::success( __( 'The mail failure list is empty.', 'rocinante' ) );
        return;
    }

    $format = isset( $assoc_args['format'] ) ? (string) $assoc_args['format'] : 'table';
    $rows   = array_map( function ( $item ) {
        return array(
            'time'    => roci_mail_failures_time( $item['time'] ),
            'to'      => $item['to'],
            'subject' => $item['subject'],
            'error'   => $item['error'],
        );
    }, roci_mail_failures() );

    if ( 'table' === $format ) {
        WP_CLI::log( roci_mail_failures_summary() );
        if ( ! $rows ) {
            return;
        }
    }

    WP_CLI\Utils\format_items( $format, $rows, array( 'time', 'to', 'subject', 'error' ) );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
    WP_CLI::add_command( 'roci mail-failures', 'roci_mail_failures_cli', array(
        'shortdesc' => 'Mail WordPress could not send: time, recipient, subject, error.',
        'synopsis'  => array(
            array( 'type' => 'assoc', 'name' => 'format', 'optional' => true, 'default' => 'table', 'options' => array( 'table', 'json', 'csv' ) ),
            array( 'type' => 'flag', 'name' => 'clear', 'optional' => true, 'description' => 'Empty the list.' ),
        ),
    ) );
}
