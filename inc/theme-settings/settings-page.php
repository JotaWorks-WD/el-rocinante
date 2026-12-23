<?php
/**
 * Theme Settings — Page Renderer
 *
 * Outputs the admin settings page shell (tabs, form wrapper,
 * shared styles, AJAX logo script). Tab content is delegated
 * to the individual files in tabs/.
 *
 * 1.3.0 (8.1.0) — the Mail tab (tabs/tab-mail.php).
 * 1.4.0 (8.12.4) — the logo save is awaited before the form posts, bound to
 *                  #roci-settings-form only, skipped when the logo is
 *                  unchanged; a failed save still submits and shows an error
 *                  (inline, and after the redirect via roci_logo_error).
 *
 * 1.5.0 (8.36.0) — the SEO, Integrations and Mail tab labels carry their ship
 *                  name (roci_display_label()); the tab keys are unchanged.
 *
 * 1.6.0 (8.37.0) — roci_settings_tab_saves( true, $tab ): false leaves out the Save
 *                  button, for a tab with nothing to save (Forms).
 *
 * File:    inc/theme-settings/settings-page.php
 * Version: 1.6.0
 * Updated: 2026-12-23
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// SETTINGS PAGE OUTPUT
// ============================================================

/**
 * Render the Theme Settings admin page.
 *
 * Outputs the tab nav, single form wrapper, active tab content,
 * and submit button. Tab content is delegated to tabs/*.
 *
 * Filters dispatched:
 * - roci_settings_tabs — array of tab_id => label pairs; child themes
 *   may add tabs by appending to this array.
 * - roci_settings_tab_saves — false for a tab without a Save button.
 */
function roci_settings_page() {

    $active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'identity';

    $tabs = apply_filters( 'roci_settings_tabs', array(
        'identity'     => __( 'Site Identity', 'rocinante' ),
        'design'       => __( 'Design', 'rocinante' ),
        'business'     => __( 'Business', 'rocinante' ),
        'social'       => __( 'Social', 'rocinante' ),
        'seo'          => roci_display_label( __( 'SEO', 'rocinante' ), 'seo' ),
        'integrations' => roci_display_label( __( 'Integrations', 'rocinante' ), 'integrations' ),
        'mail'         => roci_display_label( __( 'Mail', 'rocinante' ), 'mail' ),
        'footer'       => __( 'Footer', 'rocinante' ),
    ) );

    ?>
    <div class="wrap roci-settings-wrap">

        <h1><?php esc_html_e( 'Theme Settings', 'rocinante' ); ?> <span style="font-size:13px;color:#666;font-weight:400;">El Rocinante</span></h1>

        <style>
            .roci-settings-wrap .nav-tab-wrapper { margin-bottom: 20px; }
            .roci-settings-wrap .roci-tab-content { background: #fff; border: 1px solid #c3c4c7; border-top: none; padding: 24px; }
            .roci-settings-wrap h2.roci-section-title { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #888; border-bottom: 1px solid #f0f0f0; padding-bottom: 8px; margin: 28px 0 16px; }
            .roci-settings-wrap h2.roci-section-title:first-child { margin-top: 0; }
            .roci-settings-wrap .form-table th { width: 220px; }
            .roci-settings-wrap .roci-color-row { display: flex; gap: 24px; flex-wrap: wrap; }
            .roci-settings-wrap .roci-color-field { display: flex; flex-direction: column; gap: 6px; }
            .roci-settings-wrap .roci-color-field label,
            .roci-settings-wrap .roci-color-label { font-size: 12px; color: #555; font-weight: 600; }
            /* Locked colour display — the Design tab's fields are static swatches,
               not pickers. The border is unconditional on purpose: color-white is
               #ffffff on a white admin background and would otherwise render as
               nothing at all. */
            .roci-settings-wrap .roci-swatch { display: block; width: 56px; height: 28px; border-radius: 4px; border: 1px solid #c3c4c7; }
            .roci-settings-wrap .roci-swatch--empty { background: repeating-linear-gradient(45deg, #f6f7f7, #f6f7f7 4px, #e6e7e8 4px, #e6e7e8 8px); border-style: dashed; }
            .roci-settings-wrap .roci-hex { font-family: Consolas, Monaco, monospace; font-size: 12px; color: #50575e; background: none; padding: 0; }
            .roci-settings-wrap .roci-hex--empty { color: #a7aaad; font-style: italic; }
            .roci-settings-wrap .roci-media-wrap { display: flex; align-items: center; gap: 12px; margin-top: 4px; }
            .roci-settings-wrap .roci-media-preview { max-height: 60px; width: auto; border-radius: 4px; border: 1px solid #ddd; display: none; }
            .roci-settings-wrap .roci-media-preview.has-image { display: block; }
            .roci-settings-wrap .button-small { font-size: 12px; }
            .roci-settings-wrap .roci-note { font-size: 12px; color: #888; margin-top: 4px; }
            .roci-settings-wrap .roci-sync-note { font-size: 12px; color: #2271b1; margin-top: 4px; font-style: italic; }
            /* Per-type field groups (Business tab). The hide rule is scoped to
               .is-hidden, which ONLY dist/js/theme-settings.js adds — the base
               .roci-type-group has no hiding, so with JS unavailable every group
               renders visible. Do not add display:none to the base class: the
               groups must stay submittable, and a group hidden before JS runs
               would be a group the admin cannot see but can still wipe. */
            .roci-settings-wrap .roci-type-group.is-hidden { display: none; }
        </style>

        <nav class="nav-tab-wrapper">
            <?php foreach ( $tabs as $tab_id => $tab_label ) : ?>
                <a href="?page=roci-theme-settings&tab=<?php echo esc_attr( $tab_id ); ?>"
                   class="nav-tab <?php echo $active_tab === $tab_id ? 'nav-tab-active' : ''; ?>">
                    <?php echo esc_html( $tab_label ); ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php
        // The logo did not save on the last submit (1.4.0): the script below
        // added roci_logo_error=1 to the form's referer, so options.php
        // redirected back here with it. Display only.
        if ( ! empty( $_GET['roci_logo_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification
        ?>
            <div class="notice notice-error inline roci-logo-error"><p><?php echo esc_html( roci_logo_save_error_text() ); ?></p></div>
        <?php endif; ?>

        <div class="roci-tab-content">
            <form method="post" action="options.php" id="roci-settings-form">
                <?php

                switch ( $active_tab ) :

                    case 'identity':
                        include __DIR__ . '/tabs/tab-identity.php';
                        break;

                    case 'design':
                        include __DIR__ . '/tabs/tab-design.php';
                        break;

                    case 'business':
                        include __DIR__ . '/tabs/tab-business.php';
                        break;

                    case 'social':
                        include __DIR__ . '/tabs/tab-social.php';
                        break;

                    case 'seo':
                        include __DIR__ . '/tabs/tab-seo.php';
                        break;

                    case 'integrations':
                        include __DIR__ . '/tabs/tab-integrations.php';
                        break;

                    case 'mail':
                        include __DIR__ . '/tabs/tab-mail.php';
                        break;

                    case 'footer':
                        include __DIR__ . '/tabs/tab-footer.php';
                        break;

                    default:
                        do_action( 'roci_settings_tab_' . $active_tab );
                        break;

                endswitch;

                if ( apply_filters( 'roci_settings_tab_saves', true, $active_tab ) ) {
                    submit_button( __( 'Save Settings', 'rocinante' ) );
                }
                ?>
            </form>
        </div>

    </div>

    <?php
    /*
     * THE LOGO SAVE (1.4.0, El Rocinante 8.12.4). custom_logo is a theme mod,
     * which options.php cannot write, so it is saved through AJAX
     * (roci_ajax_save_custom_logo(), settings-ajax.php) — and that request has
     * to FINISH before the form posts and the page navigates away. Until 1.3.0
     * it was fire-and-forget on every <form> on the screen, so the navigation
     * could abort it and the logo silently not save.
     *
     * Now, bound to #roci-settings-form only:
     *   - not on the Site Identity tab (no #roci_logo_id), or the logo value is
     *     the one the page loaded with -> the form submits normally, no AJAX;
     *   - the logo changed -> the native submit is stopped, the AJAX save runs
     *     (15 s timeout), then the form is submitted again with the same
     *     submitter (requestSubmit( submitter ), or a hidden copy of the
     *     submitter's name/value + the native submit() where requestSubmit is
     *     missing; form.submit is shadowed by submit_button()'s name="submit");
     *   - the save failed -> the form is STILL submitted (the other settings
     *     save), roci_logo_error=1 rides on _wp_http_referer so options.php
     *     redirects back with it, and the notice above says the logo did not
     *     save. An inline notice also shows at once.
     * Every submit first strips a stale roci_logo_error from the referer, so a
     * fixed save does not repeat the old error.
     */
    ?>
    <script>
    jQuery(function ($) {
        var form = document.getElementById('roci-settings-form');
        var $logo = $('#roci_logo_id');

        if (!form || !$logo.length) {
            return; // Not the Site Identity tab: nothing but the normal submit.
        }

        var initial   = String($logo.val() || '');
        var resubmit  = false;
        var pending   = false;
        var errorText = <?php echo wp_json_encode( roci_logo_save_error_text() ); ?>;

        function setLogoError(failed) {
            var ref = form.querySelector('input[name="_wp_http_referer"]');
            if (!ref) {
                return;
            }
            var value = ref.value.replace(/([?&])roci_logo_error=1(&|$)/, function (m, lead, tail) {
                return tail ? lead : '';
            });
            if (failed) {
                value += (value.indexOf('?') === -1 ? '?' : '&') + 'roci_logo_error=1';
            }
            ref.value = value;
        }

        function submitAgain(submitter) {
            resubmit = true;
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter || null);
                return;
            }
            if (submitter && submitter.name) {
                $('<input type="hidden">').attr('name', submitter.name).val(submitter.value).appendTo(form);
            }
            HTMLFormElement.prototype.submit.call(form);
        }

        $(form).on('submit', function (event) {
            if (resubmit) {
                return; // The submit after the logo save: let it through.
            }

            setLogoError(false);

            if (String($logo.val() || '') === initial) {
                return; // Logo unchanged: normal submit, no AJAX.
            }

            event.preventDefault();

            if (pending) {
                return;
            }
            pending = true;

            var submitter = (event.originalEvent && event.originalEvent.submitter) || null;

            function failed() {
                setLogoError(true);
                $(form).before($('<div class="notice notice-error inline roci-logo-error"><p></p></div>').find('p').text(errorText).end());
                submitAgain(submitter);
            }

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                dataType: 'json',
                timeout: 15000,
                data: {
                    action: 'roci_save_custom_logo',
                    logo_id: $logo.val(),
                    nonce: <?php echo wp_json_encode( wp_create_nonce( 'roci_save_logo' ) ); ?>
                }
            }).done(function (response) {
                if (response && response.success) {
                    submitAgain(submitter);
                } else {
                    failed();
                }
            }).fail(failed);
        });
    });
    </script>

    <?php
}

/**
 * roci_logo_save_error_text()
 *
 * Internal (1.4.0). The one message for a logo that did not save, shown
 * inline at once and again after the redirect.
 *
 * @return string
 */
function roci_logo_save_error_text() {
    return __( 'The logo did not save. Your other settings were submitted; choose the logo again and save.', 'rocinante' );
}