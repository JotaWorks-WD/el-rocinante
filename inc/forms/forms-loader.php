<?php
/**
 * Forms (roci-forms) — loader, gate and shared helpers
 *
 * The parent's forms module (v8.0.0). OPT-IN: a child turns it on with
 *
 *     add_theme_support( 'roci-forms' );
 *
 * in its own after_setup_theme callback. Without that call NOTHING runs — no
 * CPT, no shortcode, no assets, no cron, no settings section, no privacy
 * hooks. The files below only DEFINE functions; every hook checks
 * roci_forms_enabled() when it runs.
 *
 * ⚠ WHY THE GATE IS CHECKED AT RUN TIME, NOT HERE. The parent's functions.php
 *   loads after the child's and BEFORE after_setup_theme fires, so at file
 *   load current_theme_supports( 'roci-forms' ) is always false. The
 *   roci-loader and roci-tour-layout gates follow the same rule.
 *
 * THE MODULE, file by file:
 *   forms-loader.php    the gate, the Turnstile key reader, the client IP, the
 *                       Integrations → Forms settings section
 *   antibot/            the bot-check providers (8.14.0): antibot.php
 *                       (ROCI_ANTIBOT_PROVIDER, roci_antibot(), the interface)
 *                       and one class each for turnstile, recaptcha_v3, none
 *   forms-registry.php  the roci_forms filter, then the forms made in wp-admin →
 *                       roci_get_forms() / roci_get_form(); one cleaner for both
 *   forms-store.php     (8.37.0) the roci_form post type: a form made in wp-admin,
 *                       its ids, its trash, the page-cache purge
 *   forms-editor.php    (8.37.0) the editor's rules: posted form → definition or
 *                       errors, saving, duplicate / trash / delete
 *   forms-screens.php   (8.37.0) the Forms menu (8.38.2), the list and the edit screen
 *   forms-dashboard.php (8.38.0) the Forms widget on the dashboard
 *   forms-import-gf.php (8.38.2) Gravity Forms → drafts, with a report; its command
 *                       is forms-import-gf-cli.php, its page forms-import-gf-screen.php
 *   forms-import-code-cli.php (8.38.4) wp roci forms import-code: a form in code →
 *                       a form made in wp-admin with the same id
 *   forms-preview.php   (8.37.0) ?roci_form_preview={post ID}: nothing is sent
 *   forms-render.php    [roci_form id="…"], the part's args, roci_form_classes
 *   forms-handler.php   the POST: honeypot, rate limit, Turnstile, validation,
 *                       store, mail, redirect — roci_process_form_submission(),
 *                       the one pipeline
 *   forms-rest.php      the background submit (8.0.1): POST roci/v1/form/{id},
 *                       the same pipeline, JSON back, never cached
 *   forms-autoreply.php the visitor's confirmation email (8.2.0): per-form
 *                       copy + variants, merge tags, abuse limits, the Mail
 *                       tab preview, `wp roci mail-preview`
 *   forms-cpt.php       the private roci_submission CPT and its admin screens
 *   forms-privacy.php   retention cron, personal-data exporter / eraser, the
 *                       privacy-policy guide text
 *   template-parts/form.php        the markup (override the part, not this)
 *   dist/js/forms.js               enhancement only — the background submit,
 *                                  in-place errors / success, focus, "Sending…"
 *   Build: components/_forms.scss  structural rules under :where(.roci-form)
 *
 * A CHILD:
 *   1. add_theme_support( 'roci-forms' );            (after_setup_theme)
 *   2. makes its forms in wp-admin → Forms, or in code:
 *      add_filter( 'roci_forms', … )                 (file scope — see forms-registry.php)
 *   3. [roci_form id="contact"] where the form goes  (content, or do_shortcode())
 *   4. styles the .roci-form BEM classes; may add its button class through
 *      roci_form_classes
 *   5. on the server: ROCI_TURNSTILE_SITE_KEY + ROCI_TURNSTILE_SECRET_KEY in
 *      wp-config.php (or, 8.14.0, ROCI_ANTIBOT_PROVIDER 'recaptcha_v3' with
 *      ROCI_RECAPTCHA_SITE_KEY + ROCI_RECAPTCHA_SECRET_KEY), working SMTP,
 *      and Theme Settings → Business → Email
 *
 * CACHING: the GET markup carries NO per-visitor value (no nonce, no
 * timestamp; the Turnstile token is made in the browser), POST responses are
 * never page-cached, and the success page (?roci_sent=…) holds no personal
 * data — so a page with a form needs NO page-cache exclusion. Owner decision
 * D4 (2026-11-03): no nonce. See forms-handler.php.
 *
 * 1.1.0 (8.1.0) — the recipient field moved to Theme Settings → Mail; this
 * section now links there (an 8.0.x value is still honoured).
 *
 * 1.2.0 (8.2.0) — requires forms-autoreply.php.
 *
 * 1.2.1 (8.13.1) — roci_forms_turnstile_action(): the widget's action, one
 * source for the markup and the server check. The client IP now keys one
 * rate limit per IP across every form.
 *
 * 1.3.0 (8.14.0) — requires antibot/antibot.php (the provider layer); the
 * settings section names the active provider and its constants
 * (roci_antibot_keys_hint()).
 *
 * 1.4.0 (8.15.0) — requires forms-verdict.php (the pass / flag signals).
 *
 * 1.5.0 (8.16.0) — requires forms-review.php (release, spam, not spam).
 *
 * 1.6.0 (8.35.0) — requires forms-held-alert.php (the held-booking alert).
 *
 * 1.7.0 (8.37.0) — requires the forms made in wp-admin: forms-store.php,
 * forms-preview.php and, in wp-admin only, forms-editor.php and forms-screens.php.
 *
 * 1.8.0 (8.38.0) — in wp-admin, requires forms-dashboard.php (the Forms widget).
 *
 * 1.9.0 (8.38.2) — the Gravity Forms importer; under WP-CLI the editor's rules load too.
 *
 * 1.9.1 (8.38.4) — requires forms-import-code-cli.php under WP-CLI.
 *
 * 1.10.0 (8.41.0) — requires forms-tools.php (send again, notes, handled).
 *
 * 1.11.0 (8.42.0) — requires forms-search.php, forms-export.php and forms-index-cli.php.
 *
 * 1.11.1 (8.42.1) — requires forms-restore.php and forms-restore-cli.php.
 *
 * File:    inc/forms/forms-loader.php
 * Version: 1.11.1
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_forms_enabled()
 *
 * Whether the child has opted in. The ONE place the support string is read.
 * Meaningful from after_setup_theme on (see the file header).
 *
 * @return bool
 */
function roci_forms_enabled() {
    return current_theme_supports( 'roci-forms' );
}

/**
 * roci_forms_turnstile_keys()
 *
 * The Cloudflare Turnstile keys, from wp-config.php constants ONLY —
 * ROCI_TURNSTILE_SITE_KEY and ROCI_TURNSTILE_SECRET_KEY. Never stored in the
 * database, a repo or a setting. Both must be non-empty strings, or the
 * module runs without Turnstile (honeypot + rate limit) and says so in the
 * admin (decision D3).
 *
 * @return array{site: string, secret: string}|array{} Both keys, or array() when not configured.
 */
function roci_forms_turnstile_keys() {
    $site   = defined( 'ROCI_TURNSTILE_SITE_KEY' ) ? trim( (string) ROCI_TURNSTILE_SITE_KEY ) : '';
    $secret = defined( 'ROCI_TURNSTILE_SECRET_KEY' ) ? trim( (string) ROCI_TURNSTILE_SECRET_KEY ) : '';

    return ( '' !== $site && '' !== $secret ) ? array( 'site' => $site, 'secret' => $secret ) : array();
}

/**
 * roci_forms_turnstile_action()
 *
 * The Turnstile widget's action for a form, "roci-form-{id}" (8.13.1). The
 * form part prints it as data-action and roci_verify_turnstile() requires the
 * same value back from Cloudflare, so a token solved for one form (or on
 * another page) is refused for another. Cloudflare allows letters, digits,
 * "-" and "_", at most 32 characters; anything else becomes "-".
 *
 * ⚠ A child that overrides template-parts/form.php must print this value, or
 *   every token from its forms fails the check.
 *
 * @param  string $form_id
 * @return string
 */
function roci_forms_turnstile_action( $form_id ) {
    $action = preg_replace( '/[^A-Za-z0-9_-]/', '-', 'roci-form-' . (string) $form_id );

    return substr( $action, 0, 32 );
}

/**
 * roci_forms_client_ip()
 *
 * The client IP for the rate limit — never stored (it is hashed into the
 * rate-limit key, one per IP across every form, which expires with the
 * window). REMOTE_ADDR by default; Cloudflare's
 * CF-Connecting-IP header only when the site defines ROCI_FORMS_TRUST_CF_IP
 * as true, because the header is client-supplied unless the site really sits
 * behind Cloudflare's proxy (decision D10).
 *
 * @return string A valid IP, or '' when none can be read.
 */
function roci_forms_client_ip() {
    if ( defined( 'ROCI_FORMS_TRUST_CF_IP' ) && ROCI_FORMS_TRUST_CF_IP && ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
        $ip = filter_var( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ), FILTER_VALIDATE_IP );
        if ( $ip ) {
            return $ip;
        }
    }

    $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ), FILTER_VALIDATE_IP ) : false;

    return $ip ? $ip : '';
}

/**
 * roci_forms_retention_days()
 *
 * Theme Settings → Integrations → Forms → retention, in days. 730 by default
 * (decision D7); 0 keeps submissions forever.
 *
 * @return int
 */
function roci_forms_retention_days() {
    $days = roci_setting( 'integrations', 'forms_retention_days', '' );

    return '' === $days ? 730 : absint( $days );
}

/**
 * roci_forms_settings_section()
 *
 * The Forms section at the foot of Theme Settings → Integrations (decision
 * D9), on the tab's roci_integrations_extra action — inside the tab's own
 * form, so its fields save with roci_integrations. Rendered only when the
 * child has opted in; roci_sanitize_integrations() keeps the stored values
 * when the section is absent, so a site that turns forms off loses nothing.
 */
function roci_forms_settings_section() {
    if ( ! roci_forms_enabled() ) {
        return;
    }

    $integrations = get_option( 'roci_integrations', array() );
    $recipient    = isset( $integrations['forms_recipient'] ) ? $integrations['forms_recipient'] : '';
    $bot          = roci_antibot();
    ?>
    <h2 class="roci-section-title"><?php esc_html_e( 'Forms', 'rocinante' ); ?></h2>
    <table class="form-table">
        <tr>
            <th><?php echo esc_html( 'none' === $bot->id() ? __( 'Bot check', 'rocinante' ) : $bot->label() ); ?></th>
            <td>
                <?php if ( 'none' === $bot->id() ) : ?>
                    <strong><?php esc_html_e( 'Off', 'rocinante' ); ?></strong>
                    <p class="roci-note"><?php esc_html_e( 'ROCI_ANTIBOT_PROVIDER is "none": forms are protected by a honeypot and a rate limit only.', 'rocinante' ); ?></p>
                <?php elseif ( $bot->is_active() ) : ?>
                    <strong><?php esc_html_e( 'Configured', 'rocinante' ); ?></strong>
                <?php else : ?>
                    <strong><?php esc_html_e( 'Not configured', 'rocinante' ); ?></strong>
                    <p class="roci-note"><?php echo esc_html( roci_antibot_keys_hint( $bot->id() ) ); ?></p>
                <?php endif; ?>
                <?php if ( 'none' !== $bot->id() ) : ?>
                    <p class="roci-note"><?php esc_html_e( 'The keys live in wp-config.php only and are never shown here.', 'rocinante' ); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th><?php esc_html_e( 'Send Submissions To', 'rocinante' ); ?></th>
            <td>
                <?php
                // 8.1.0: the recipient moved to Theme Settings → Mail. A value
                // saved here in 8.0.x is still honoured after Mail's own field
                // (roci_mail_recipient()) and is kept on save (the sanitiser
                // keeps it when the field is absent).
                $roci_mail_url = admin_url( 'admin.php?page=roci-theme-settings&tab=mail' );
                ?>
                <p><?php esc_html_e( 'Now set in Theme Settings → Mail → Form notifications to.', 'rocinante' ); ?> <a href="<?php echo esc_url( $roci_mail_url ); ?>"><?php esc_html_e( 'Open the Mail tab', 'rocinante' ); ?></a></p>
                <?php if ( '' !== $recipient ) : ?>
                    <p class="roci-note">
                        <?php
                        /* translators: %s: email address saved in an earlier version. */
                        echo esc_html( sprintf( __( 'Saved here earlier, still used while the Mail tab\'s field is empty: %s', 'rocinante' ), $recipient ) );
                        ?>
                    </p>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th><label for="roci_forms_retention_days"><?php esc_html_e( 'Delete Submissions After', 'rocinante' ); ?></label></th>
            <td>
                <input type="number" min="0" step="1" name="roci_integrations[forms_retention_days]" id="roci_forms_retention_days" class="small-text" value="<?php echo esc_attr( roci_forms_retention_days() ); ?>">
                <?php esc_html_e( 'days', 'rocinante' ); ?>
                <p class="roci-note"><?php esc_html_e( 'Older submissions are deleted permanently once a day. 0 keeps them forever. Default 730 (two years).', 'rocinante' ); ?></p>
            </td>
        </tr>
    </table>
    <?php
}
add_action( 'roci_integrations_extra', 'roci_forms_settings_section' );

/**
 * roci_antibot_keys_hint()
 *
 * (internal, 8.14.0) The admin's "not configured" sentence for a provider:
 * which wp-config.php constants turn its check on. Used by the settings
 * section above and the Submissions screen notice.
 *
 * @param  string $provider
 * @return string
 */
function roci_antibot_keys_hint( $provider ) {
    if ( 'recaptcha_v3' === $provider ) {
        return __( 'Forms work, protected by a honeypot and a rate limit only. Add ROCI_RECAPTCHA_SITE_KEY and ROCI_RECAPTCHA_SECRET_KEY to wp-config.php to turn the check on.', 'rocinante' );
    }

    return __( 'Forms work, protected by a honeypot and a rate limit only. Add ROCI_TURNSTILE_SITE_KEY and ROCI_TURNSTILE_SECRET_KEY to wp-config.php to turn the check on.', 'rocinante' );
}

require_once get_template_directory() . '/inc/forms/antibot/antibot.php';
require_once get_template_directory() . '/inc/forms/forms-registry.php';
require_once get_template_directory() . '/inc/forms/forms-store.php';
require_once get_template_directory() . '/inc/forms/forms-preview.php';
require_once get_template_directory() . '/inc/forms/forms-render.php';
require_once get_template_directory() . '/inc/forms/forms-handler.php';
require_once get_template_directory() . '/inc/forms/forms-verdict.php';
require_once get_template_directory() . '/inc/forms/forms-rest.php';
require_once get_template_directory() . '/inc/forms/forms-autoreply.php';
require_once get_template_directory() . '/inc/forms/forms-cpt.php';
require_once get_template_directory() . '/inc/forms/forms-review.php';
require_once get_template_directory() . '/inc/forms/forms-tools.php';
require_once get_template_directory() . '/inc/forms/forms-search.php';
require_once get_template_directory() . '/inc/forms/forms-restore.php';
require_once get_template_directory() . '/inc/forms/forms-held-alert.php';
require_once get_template_directory() . '/inc/forms/forms-privacy.php';

// 1.9.0: the importer makes forms by the editor's rules, from WP-CLI too.
if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
    require_once get_template_directory() . '/inc/forms/forms-editor.php';
    require_once get_template_directory() . '/inc/forms/forms-import-gf.php';
    require_once get_template_directory() . '/inc/forms/forms-import-gf-cli.php';
    require_once get_template_directory() . '/inc/forms/forms-import-code-cli.php';
    require_once get_template_directory() . '/inc/forms/forms-index-cli.php';
    require_once get_template_directory() . '/inc/forms/forms-restore-cli.php';
}

if ( is_admin() ) {
    require_once get_template_directory() . '/inc/forms/forms-screens.php';
    require_once get_template_directory() . '/inc/forms/forms-dashboard.php';
    require_once get_template_directory() . '/inc/forms/forms-export.php';
    require_once get_template_directory() . '/inc/forms/forms-import-gf-screen.php';
}
