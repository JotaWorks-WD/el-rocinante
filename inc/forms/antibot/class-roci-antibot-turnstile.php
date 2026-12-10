<?php
/**
 * Forms — anti-bot provider: Cloudflare Turnstile (the default)
 *
 * The 8.13.1 Turnstile check, moved behind Roci_Antibot_Provider with no
 * change in behaviour:
 *   keys      ROCI_TURNSTILE_SITE_KEY + ROCI_TURNSTILE_SECRET_KEY
 *             (roci_forms_turnstile_keys()); either missing = not active
 *   script    el-rocinante-turnstile (registered in functions.php)
 *   markup    the visible widget, .roci-form__turnstile > .cf-turnstile, with
 *             data-action roci_forms_turnstile_action() ("roci-form-{id}")
 *   token     cf-turnstile-response (the widget's own field; unchanged, so
 *             pages cached before 8.14.0 keep working)
 *   verify    siteverify; success, hostname and (with a form id) action must
 *             match; a network error or timeout is a fail
 *   timeout   5 s: roci_antibot_timeout, then roci_turnstile_timeout
 *   hostnames roci_antibot_allowed_hostnames, then
 *             roci_turnstile_allowed_hostnames
 *
 * File:    inc/forms/antibot/class-roci-antibot-turnstile.php
 * Version: 1.0.0
 * Updated: 2026-12-10
 *
 * @package ElRocinante
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Roci_Antibot_Turnstile
 */
class Roci_Antibot_Turnstile implements Roci_Antibot_Provider {

    /** Cloudflare's server-side check. */
    const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** The widget's token field. */
    const FIELD = 'cf-turnstile-response';

    public function id() {
        return 'turnstile';
    }

    public function label() {
        return __( 'Cloudflare Turnstile', 'rocinante' );
    }

    public function is_active() {
        return (bool) roci_forms_turnstile_keys();
    }

    public function enqueue() {
        wp_enqueue_script( 'el-rocinante-turnstile' );
    }

    /**
     * The widget. The whitespace is the 8.13.1 part's own, so the rendered
     * form is byte-identical: the part prints this after eight spaces and
     * follows it with four.
     */
    public function markup( $form_id ) {
        $keys = roci_forms_turnstile_keys();

        if ( ! $keys ) {
            return '';
        }

        return '<div class="roci-form__turnstile">' . "\n"
            . '            <div class="cf-turnstile" data-sitekey="' . esc_attr( $keys['site'] ) . '" data-action="' . esc_attr( roci_forms_turnstile_action( $form_id ) ) . '"></div>' . "\n"
            . '        </div>' . "\n";
    }

    public function token_from_request( $params = null ) {
        $params = null === $params ? wp_unslash( $_POST ) : (array) $params;

        return isset( $params[ self::FIELD ] ) && is_scalar( $params[ self::FIELD ] ) ? (string) $params[ self::FIELD ] : '';
    }

    public function verify( $token, $form_id ) {
        $keys = roci_forms_turnstile_keys();

        if ( ! $keys ) {
            return roci_antibot_result( false, 'keys' );
        }

        $body = roci_antibot_siteverify( self::VERIFY_URL, $keys['secret'], $token, $this->timeout() );

        if ( isset( $body['ok'] ) ) {
            return $body; // The call failed or success was not true.
        }

        $hostname = isset( $body['hostname'] ) && is_string( $body['hostname'] ) ? strtolower( $body['hostname'] ) : '';

        if ( '' === $hostname || ! in_array( $hostname, $this->hostnames( $form_id ), true ) ) {
            return roci_antibot_result( false, 'hostname' );
        }

        if ( '' !== (string) $form_id ) {
            $action = isset( $body['action'] ) && is_string( $body['action'] ) ? $body['action'] : '';

            if ( $action !== roci_forms_turnstile_action( $form_id ) ) {
                return roci_antibot_result( false, 'action' );
            }
        }

        return roci_antibot_result( true );
    }

    public function message( $which ) {
        return 'missing' === $which
            ? __( 'Please complete the security check, then send.', 'rocinante' )
            : __( 'The security check did not pass. Please complete it again, then send.', 'rocinante' );
    }

    /**
     * Seconds to wait: roci_antibot_timeout, then roci_turnstile_timeout
     * (8.13.1's filter keeps the last word). Minimum 1.
     *
     * @return int
     */
    public function timeout() {
        return max( 1, (int) apply_filters( 'roci_turnstile_timeout', roci_antibot_timeout( 'turnstile' ) ) );
    }

    /**
     * Accepted hostnames: roci_antibot_allowed_hostnames, then
     * roci_turnstile_allowed_hostnames.
     *
     * @param  string $form_id
     * @return string[]
     */
    public function hostnames( $form_id = '' ) {
        $hosts = roci_antibot_hostnames( 'turnstile', $form_id );

        return roci_antibot_clean_hostnames( apply_filters( 'roci_turnstile_allowed_hostnames', $hosts, (string) $form_id ) );
    }
}
