<?php
/**
 * Forms — anti-bot provider: none
 *
 * define( 'ROCI_ANTIBOT_PROVIDER', 'none' ): no bot check. Never active, so
 * the pipeline runs exactly as on a site without keys — the honeypot, the
 * field checks and the rate limit still run, and a no-JS submission is an
 * ordinary one (stored and emailed, never held). No script, no markup.
 *
 * File:    inc/forms/antibot/class-roci-antibot-none.php
 * Version: 1.0.0
 * Updated: 2026-12-10
 *
 * @package ElRocinante
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Roci_Antibot_None
 */
class Roci_Antibot_None implements Roci_Antibot_Provider {

    public function id() {
        return 'none';
    }

    public function label() {
        return __( 'No bot check', 'rocinante' );
    }

    public function is_active() {
        return false;
    }

    public function enqueue() {}

    public function markup( $form_id ) {
        return '';
    }

    public function token_from_request( $params = null ) {
        return '';
    }

    public function verify( $token, $form_id ) {
        return roci_antibot_result( true );
    }

    public function message( $which ) {
        return '';
    }
}
