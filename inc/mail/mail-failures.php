<?php
/**
 * Mail failures — the mail that did not go out, and an alert in wp-admin
 * (v8.32.0; read from the mail log since v8.44.0)
 *
 * ALWAYS LOADED, like inc/mail/mail.php: no flag. It listens to WordPress's
 * wp_mail_failed, so it covers everything that sends through wp_mail() — the
 * forms module, a form plugin, password resets. The alert is in the admin and
 * never an email: mail is what is broken.
 *
 * WHERE THEY ARE. In the mail log (inc/mail/mail-log.php): every row with a
 * problem time, for as long as the log keeps it. The old store, the option
 * roci_mail_failures (autoload off: items, last_id, recovered_id, recovered;
 * ROCI_MAIL_FAILURES_MAX entries, ROCI_MAIL_FAILURES_DAYS days), is still
 * written while the table does not exist or cannot be written to. It was copied
 * into the log once and is otherwise left as it was, for one release, so that
 * going back to 8.43.0 finds its list; it keeps emptying itself after 30 days.
 *
 * SEEN. Dismissing the notice is per user (user meta roci_mail_problems_seen);
 * "Mark all as seen" and `wp roci mail-failures --clear` are for everybody
 * (option roci_mail_failures_cleared). Both keep a time and cover the problems
 * up to it, so a later one always shows, even on an older email. Nothing is
 * deleted.
 *
 * WHERE IT SHOWS (manage_options):
 *   an admin notice on every screen, while there are problems this user has not
 *   seen
 *   Dashboard → "Mail failures", while there are problems not marked as seen for
 *   everybody: dismissing the notice does not take it away
 *   Theme Settings → Mail → Mail failures: the last ones
 *   Forms → Mail log: all of them
 *   "Mark all as seen" is on all four
 *   Insights → Overview: a panel (when Insights is loaded)
 *   wp roci mail-status (one line) and
 *   wp roci mail-failures [--format=<table|json|csv>] [--clear]
 *
 * AFTER THE SEND: a message the provider accepted and then bounced, blocked or
 * got a spam complaint for is here too, once delivery reports are set up
 * (inc/mail/mail-webhook.php). Without them only the provider's own log has it.
 *
 * WHAT IT CANNOT SEE: mail sent by a plugin that bypasses wp_mail() without
 * firing wp_mail_failed.
 *
 * PERSONAL DATA: WordPress's export and erase tools find the whole mail log
 * here: rows sent to the address, and rows about that person's submissions.
 *
 * 2.1.0 (8.44.1) — bounces, blocks and spam complaints; loads mail-webhook.php.
 * 2.2.0 (8.44.2) — Mark all as seen on the notice, the widget and the mail log;
 * the widget stays after a dismissal.
 *
 * File:    inc/mail/mail-failures.php
 * Version: 2.2.0
 * Updated: 2026-12-28
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/mail-log.php';
require_once __DIR__ . '/mail-webhook.php';

/** Entries kept in the option, and the most a list here shows. */
const ROCI_MAIL_FAILURES_MAX = 100;

/** Days an entry is kept in the option. */
const ROCI_MAIL_FAILURES_DAYS = 30;


// ============================================================
// THE OLD STORE, UNTIL THE LOG'S TABLE EXISTS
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
 * The newest problems, at most ROCI_MAIL_FAILURES_MAX, newest first.
 *
 * @param  int     $after Only those after this time (Unix).
 * @return array[] Each: id, time (Unix), to, subject, error, and since 2.0.0
 *                 result (roci_mail_log_results()).
 */
function roci_mail_failures( $after = 0 ) {
    if ( ! roci_mail_log_ready() ) {
        return array_values( array_filter( array_map( function ( $item ) {
            return $item + array( 'result' => 'failed' );
        }, roci_mail_failures_data()['items'] ), function ( $item ) use ( $after ) {
            return (int) $item['time'] > $after;
        } ) );
    }

    return array_map( function ( $row ) {
        return array(
            'id'      => $row['id'],
            'time'    => $row['problem_at'],
            'to'      => $row['recipient'],
            'subject' => $row['subject'],
            'error'   => $row['error'],
            'result'  => $row['result'],
        );
    }, roci_mail_log_rows( array( 'problems_after' => (int) $after ), ROCI_MAIL_FAILURES_MAX, 0, 'problem_at' ) );
}

/**
 * roci_mail_failures_count()
 *
 * How many problems there are, all of them.
 *
 * @param  int $after Only those after this time (Unix).
 * @return int
 */
function roci_mail_failures_count( $after = 0 ) {
    return roci_mail_log_ready() ? roci_mail_log_count( array( 'problems_after' => (int) $after ) ) : count( roci_mail_failures( $after ) );
}

/** @return int The time up to which everybody has seen the problems (0 = never). */
function roci_mail_failures_cleared() {
    return (int) get_option( 'roci_mail_failures_cleared', 0 );
}

/**
 * roci_mail_failures_seen()
 *
 * (internal) The time up to which this user has seen them. A dismissal made
 * before 2.0.0 was the id of an entry in the option: its time counts.
 *
 * @return int
 */
function roci_mail_failures_seen() {
    $seen = get_user_meta( get_current_user_id(), 'roci_mail_problems_seen', true );

    if ( ! $seen ) {
        $id = (int) get_user_meta( get_current_user_id(), 'roci_mail_failures_seen', true );

        foreach ( $id ? roci_mail_failures_data()['items'] : array() as $item ) {
            if ( (int) $item['id'] <= $id ) {
                $seen = max( (int) $seen, (int) $item['time'] );
            }
        }

        if ( $seen ) {
            update_user_meta( get_current_user_id(), 'roci_mail_problems_seen', $seen ); // The option empties itself.
        }
    }

    return max( (int) $seen, roci_mail_failures_cleared() );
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
 * Mark every problem so far as seen, for everybody. Nothing is deleted.
 */
function roci_mail_failures_clear() {
    update_option( 'roci_mail_failures_cleared', time(), false );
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
 * On wp_mail_failed: into the mail log, or into the option when there is no
 * table to write to.
 *
 * @param WP_Error $error Its data carries to, subject, message, headers…
 */
function roci_mail_failures_record( $error ) {
    if ( ! is_object( $error ) || ! method_exists( $error, 'get_error_message' ) ) {
        return;
    }

    if ( roci_mail_log_ready() && roci_mail_log_failed( $error ) ) {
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
 * On wp_mail_succeeded (WordPress 5.9+), without the table: the first message
 * to go through after a failure is noted, so the alert can say so. One option
 * read per message sent; a write only on that first one.
 */
function roci_mail_failures_recovered() {
    if ( roci_mail_log_ready() ) {
        return; // The log knows.
    }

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
 * @param  array $last The newest problem, from roci_mail_failures().
 * @return string
 */
function roci_mail_failures_recovery_text( $last ) {
    global $wpdb;

    $data = roci_mail_failures_data();
    $time = $data['recovered_id'] === $data['last_id'] && $data['recovered'] >= (int) $last['time'] ? $data['recovered'] : 0;

    if ( ! $time && roci_mail_log_ready() ) {
        $table = roci_mail_log_table();
        $time  = (int) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB
            "SELECT MIN(sent_at) FROM {$table} WHERE result IN ( 'sent', 'delayed', 'delivered' ) AND ( sent_at > %d OR ( sent_at = %d AND id > %d ) ) AND token <> ( SELECT token FROM {$table} WHERE id = %d )", // phpcs:ignore WordPress.DB.PreparedSQL
            $last['time'],
            $last['time'],
            $last['id'],
            $last['id']
        ) );
    }

    return $time
        /* translators: %s: date and time. */
        ? sprintf( __( 'Mail has gone out since then (%s).', 'rocinante' ), roci_mail_failures_time( $time ) )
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
    $n    = roci_mail_failures_count();
    $days = roci_mail_log_ready() ? roci_mail_log_days() : ROCI_MAIL_FAILURES_DAYS;

    if ( ! $n ) {
        /* translators: %d: number of days. */
        return sprintf( __( 'Mail failures: none in the last %d days.', 'rocinante' ), $days );
    }

    $last = roci_mail_failures()[0];

    /* translators: 1: number of failures, 2: number of days, 3: date and time, 4: the recovery sentence. */
    return sprintf( __( 'Mail failures: %1$d in the last %2$d days, the last at %3$s. %4$s', 'rocinante' ), $n, $days, roci_mail_failures_time( $last['time'] ), roci_mail_failures_recovery_text( $last ) );
}

/**
 * roci_mail_failures_url()
 *
 * Internal. The list: the mail log's problems, or Theme Settings → Mail → Mail
 * failures while there is no log.
 *
 * @return string
 */
function roci_mail_failures_url() {
    return roci_mail_log_ready() ? roci_mail_log_url( array( 'result' => 'problem' ) ) : admin_url( 'admin.php?page=roci-theme-settings&tab=mail#roci-mail-failures' );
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

    $seen  = roci_mail_failures_seen();
    $count = roci_mail_failures_count( $seen );

    if ( ! $count ) {
        return;
    }

    $last    = roci_mail_failures( $seen )[0];
    $to      = '' !== $last['to'] ? $last['to'] : __( 'the visitor', 'rocinante' );
    $dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=roci_mail_failures_dismiss&time=' . (int) $last['time'] ), 'roci_mail_failures_dismiss' );
    ?>
    <div class="notice notice-error roci-mail-failures-notice">
        <p><strong>
            <?php
            /* translators: %s: number of emails. */
            echo esc_html( sprintf( _n( '%s email from this site was not sent, did not arrive or was marked as spam.', '%s emails from this site were not sent, did not arrive or were marked as spam.', $count, 'rocinante' ), number_format_i18n( $count ) ) );
            ?>
        </strong></p>
        <p>
            <?php
            /* translators: 1: date and time, 2: recipient, 3: subject, 4: the error text. */
            echo esc_html( sprintf( __( 'Last: %1$s, to %2$s, "%3$s". Error: %4$s', 'rocinante' ), roci_mail_failures_time( $last['time'] ), $to, $last['subject'], '' !== $last['error'] ? $last['error'] : roci_mail_log_result_label( $last['result'] ) ) );
            ?>
            <?php echo esc_html( roci_mail_failures_recovery_text( $last ) ); ?>
        </p>
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.5em 1em">
            <a href="<?php echo esc_url( roci_mail_failures_url() ); ?>"><?php esc_html_e( 'See the mail failures', 'rocinante' ); ?></a>
            <a href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss until the next failure', 'rocinante' ); ?></a>
            <?php roci_mail_failures_clear_form(); ?>
        </div>
        <p class="description"><?php esc_html_e( 'Dismiss hides this for you only. Mark all as seen clears it for the whole site.', 'rocinante' ); ?></p>
    </div>
    <?php
}
add_action( 'admin_notices', 'roci_mail_failures_notice' );

/**
 * admin-post.php?action=roci_mail_failures_dismiss&time={time} — this user has
 * seen every problem up to that time (one that arrived since still shows).
 */
function roci_mail_failures_handle_dismiss() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You are not allowed to do that.', 'rocinante' ), 403 );
    }

    check_admin_referer( 'roci_mail_failures_dismiss' );

    $time = isset( $_GET['time'] ) ? absint( $_GET['time'] ) : 0;
    update_user_meta( get_current_user_id(), 'roci_mail_problems_seen', min( $time, time() ) );

    $back = wp_get_referer();
    wp_safe_redirect( $back ? $back : admin_url() );
    exit;
}
add_action( 'admin_post_roci_mail_failures_dismiss', 'roci_mail_failures_handle_dismiss' );

/**
 * roci_mail_failures_clear_form()
 *
 * Internal. The "Mark all as seen" button as a form of its own, so never inside
 * another form (the Mail tab, which is one, has its own button).
 *
 * @param string $ask A question to answer first; '' for none.
 */
function roci_mail_failures_clear_form( $ask = '' ) {
    ?>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"<?php echo '' !== $ask ? ' onsubmit="' . esc_attr( 'return window.confirm(' . wp_json_encode( $ask ) . ');' ) . '"' : ''; ?>>
        <input type="hidden" name="action" value="roci_mail_failures_clear">
        <?php wp_nonce_field( 'roci_mail_failures_clear', '_roci_mail_failures_nonce' ); ?>
        <button type="submit" class="button"><?php esc_html_e( 'Mark all as seen', 'rocinante' ); ?></button>
    </form>
    <?php
}

/**
 * admin-post.php?action=roci_mail_failures_clear — every Mark all as seen.
 * Back to the screen it was pressed on.
 */
function roci_mail_failures_handle_clear() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You are not allowed to do that.', 'rocinante' ), 403 );
    }

    check_admin_referer( 'roci_mail_failures_clear', '_roci_mail_failures_nonce' );
    roci_mail_failures_clear();

    // The Mail tab's button goes back to its section, not to the top.
    $back = (string) wp_get_referer();
    wp_safe_redirect( '' !== $back && false === strpos( $back, 'page=roci-theme-settings' ) ? $back : admin_url( 'admin.php?page=roci-theme-settings&tab=mail#roci-mail-failures' ) );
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

    foreach ( array( __( 'Time', 'rocinante' ), __( 'To', 'rocinante' ), __( 'Subject', 'rocinante' ), __( 'Result', 'rocinante' ), __( 'Error', 'rocinante' ) ) as $label ) {
        $html .= '<th scope="col">' . esc_html( $label ) . '</th>';
    }

    $html .= '</tr></thead><tbody>';

    foreach ( $items as $item ) {
        $html .= '<tr><td>' . esc_html( roci_mail_failures_time( $item['time'] ) ) . '</td><td>' . esc_html( $item['to'] ) . '</td><td>' . esc_html( $item['subject'] ) . '</td><td>' . esc_html( roci_mail_log_result_label( $item['result'] ) ) . '</td><td>' . esc_html( $item['error'] ) . '</td></tr>';
    }

    return $html . '</tbody></table></div>';
}

/**
 * roci_mail_failures_section()
 *
 * On roci_mail_tab_extra (inside the Mail tab's form), before the auto-replies.
 */
function roci_mail_failures_section() {
    $items = array_slice( roci_mail_failures(), 0, 5 );
    $new   = roci_mail_failures_count( roci_mail_failures_cleared() );
    ?>
    <h2 class="roci-section-title" id="roci-mail-failures"><?php esc_html_e( 'Mail failures', 'rocinante' ); ?></h2>
    <p class="roci-note"><?php echo esc_html( roci_mail_failures_summary() ); ?></p>
    <p class="roci-note">
        <?php esc_html_e( 'Every message WordPress could not hand over, from any plugin or form; the last five are below. A message that was accepted and then bounced is here only when delivery reports are set up (Theme Settings → Integrations); otherwise check the provider\'s own log.', 'rocinante' ); ?>
        <a href="<?php echo esc_url( roci_mail_log_url() ); ?>"><?php esc_html_e( 'Open the mail log', 'rocinante' ); ?></a>
    </p>
    <?php if ( $items ) : ?>
        <?php echo roci_mail_failures_table( $items ); // Escaped in the builder. ?>
    <?php endif; ?>
    <?php if ( $new ) : ?>
        <?php wp_nonce_field( 'roci_mail_failures_clear', '_roci_mail_failures_nonce', false ); ?>
        <p><button type="submit" class="button" name="action" value="roci_mail_failures_clear" formaction="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" formnovalidate><?php esc_html_e( 'Mark all as seen', 'rocinante' ); ?></button></p>
    <?php endif; ?>
    <?php
}
add_action( 'roci_mail_tab_extra', 'roci_mail_failures_section', 5 );

/**
 * roci_mail_failures_dashboard()
 *
 * On wp_dashboard_setup: the widget (and so its box in Screen Options), only
 * while there are problems not marked as seen for everybody. This user's own
 * dismissal of the notice does not count.
 */
function roci_mail_failures_dashboard() {
    if ( current_user_can( 'manage_options' ) && roci_mail_failures_count( roci_mail_failures_cleared() ) ) {
        wp_add_dashboard_widget( 'roci_mail_failures_widget', __( 'Mail failures', 'rocinante' ), 'roci_mail_failures_widget' );
    }
}
add_action( 'wp_dashboard_setup', 'roci_mail_failures_dashboard' );

/**
 * roci_mail_failures_widget()
 *
 * The summary, the last five not marked as seen, a link to the list and Mark
 * all as seen.
 */
function roci_mail_failures_widget() {
    ?>
    <p><?php echo esc_html( roci_mail_failures_summary() ); ?></p>
    <?php echo roci_mail_failures_table( array_slice( roci_mail_failures( roci_mail_failures_cleared() ), 0, 5 ) ); // Escaped in the builder. ?>
    <p><a href="<?php echo esc_url( roci_mail_failures_url() ); ?>"><?php esc_html_e( 'See the mail failures', 'rocinante' ); ?></a></p>
    <?php roci_mail_failures_clear_form(); ?>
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
 * The exporter: the mail log's rows about this person, 100 a page; without the
 * log, the failures addressed to them.
 *
 * @param  string $email
 * @param  int    $page
 * @return array{data: array[], done: bool}
 */
function roci_mail_failures_export( $email, $page = 1 ) {
    $out = array();

    if ( roci_mail_log_ready() ) {
        $rows = roci_mail_log_person_rows( $email, $page );

        foreach ( $rows as $row ) {
            $out[] = array(
                'group_id'    => 'roci-mail-log',
                'group_label' => __( 'Emails this site sent', 'rocinante' ),
                'item_id'     => 'roci-mail-' . (int) $row['id'],
                'data'        => array(
                    array( 'name' => __( 'Time', 'rocinante' ), 'value' => roci_mail_failures_time( $row['sent_at'] ) ),
                    array( 'name' => __( 'To', 'rocinante' ), 'value' => $row['recipient'] ),
                    array( 'name' => __( 'Subject', 'rocinante' ), 'value' => $row['subject'] ),
                    array( 'name' => __( 'Result', 'rocinante' ), 'value' => roci_mail_log_result_label( $row['result'] ) ),
                ),
            );
        }

        return array( 'data' => $out, 'done' => count( $rows ) < 100 );
    }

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
 * The eraser: removes those rows, and what the old option still has.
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
    $rows = roci_mail_log_person_erase( $email );

    if ( $gone ) {
        $data['items'] = $keep;
        roci_mail_failures_save( $data );
    }

    return array( 'items_removed' => $gone + $rows > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
}

function roci_mail_failures_register_exporter( $exporters ) {
    $exporters['roci-mail-failures'] = array(
        'exporter_friendly_name' => __( 'Mail log', 'rocinante' ),
        'callback'               => 'roci_mail_failures_export',
    );

    return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'roci_mail_failures_register_exporter' );

function roci_mail_failures_register_eraser( $erasers ) {
    $erasers['roci-mail-failures'] = array(
        'eraser_friendly_name' => __( 'Mail log', 'rocinante' ),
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
 * The newest 100. Exit 0 whether or not there are failures. --clear marks them
 * all as seen, for everybody; they stay in the log.
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_mail_failures_cli( $args, $assoc_args ) {
    if ( ! empty( $assoc_args['clear'] ) ) {
        roci_mail_failures_clear();
        WP_CLI::success( __( 'All mail failures are marked as seen. They stay in the mail log.', 'rocinante' ) );
        return;
    }

    $format = isset( $assoc_args['format'] ) ? (string) $assoc_args['format'] : 'table';
    $rows   = array_map( function ( $item ) {
        return array(
            'time'    => roci_mail_failures_time( $item['time'] ),
            'to'      => $item['to'],
            'subject' => $item['subject'],
            'error'   => $item['error'],
            'result'  => $item['result'],
        );
    }, roci_mail_failures() );

    if ( 'table' === $format ) {
        WP_CLI::log( roci_mail_failures_summary() );
        if ( ! $rows ) {
            return;
        }
    }

    WP_CLI\Utils\format_items( $format, $rows, array( 'time', 'to', 'subject', 'error', 'result' ) );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
    WP_CLI::add_command( 'roci mail-failures', 'roci_mail_failures_cli', array(
        'shortdesc' => 'Mail that was not sent, bounced, was blocked or marked as spam: time, recipient, subject, error, result.',
        'synopsis'  => array(
            array( 'type' => 'assoc', 'name' => 'format', 'optional' => true, 'default' => 'table', 'options' => array( 'table', 'json', 'csv' ) ),
            array( 'type' => 'flag', 'name' => 'clear', 'optional' => true, 'description' => 'Mark them all as seen (nothing is deleted).' ),
        ),
    ) );
}
