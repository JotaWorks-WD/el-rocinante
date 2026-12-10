<?php
/**
 * Forms — anti-bot provider: Google reCAPTCHA v3
 *
 * Chosen with define( 'ROCI_ANTIBOT_PROVIDER', 'recaptcha_v3' ). Invisible:
 * no widget, a score from 0.0 (likely a bot) to 1.0 (likely a person).
 *   keys      ROCI_RECAPTCHA_SITE_KEY + ROCI_RECAPTCHA_SECRET_KEY (wp-config.php
 *             only); either missing = not active (honeypot + rate limit only)
 *   threshold ROCI_RECAPTCHA_THRESHOLD, 0.0–1.0, default 0.5; verify() still
 *             reports a score below it as not ok, reason "score" — and since
 *             8.15.0 the pipeline FLAGS that (signal low_score: stored, held,
 *             not emailed) instead of failing it; a missing score still fails
 *   script    el-rocinante-recaptcha: https://www.google.com/recaptcha/api.js
 *             ?render={site key}, deferred, on form pages only
 *   markup    a hidden field, roci_recaptcha_token, carrying the site key and
 *             the action in data attributes; dist/js/forms.js fills it at
 *             SUBMIT time with grecaptcha.execute( key, { action } ) on both
 *             the background (REST) and the page-POST paths (a token lives
 *             two minutes, so it is never fetched on page load)
 *   action    roci_recaptcha_action(): "roci_form_{id}", reduced to reCAPTCHA's
 *             letters, digits, "/" and "_"
 *   verify    siteverify; success, hostname, action and score >= threshold;
 *             a network error or timeout is a fail (fail-closed)
 *   timeout   5 s, roci_antibot_timeout; hostnames roci_antibot_allowed_hostnames
 *
 * Without JavaScript no token can be made: the submission is held, not
 * emailed (the 8.13.1 rule, any active provider).
 *
 * 1.0.1 (8.15.0) — docblock only: what the pipeline now does with a low score.
 *
 * File:    inc/forms/antibot/class-roci-antibot-recaptcha-v3.php
 * Version: 1.0.1
 * Updated: 2026-12-10
 *
 * @package ElRocinante
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Roci_Antibot_Recaptcha_V3
 */
class Roci_Antibot_Recaptcha_V3 implements Roci_Antibot_Provider {

    /** Google's server-side check. */
    const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    /** The hidden token field forms.js fills. */
    const FIELD = 'roci_recaptcha_token';

    /** The threshold when ROCI_RECAPTCHA_THRESHOLD is unset or invalid. */
    const DEFAULT_THRESHOLD = 0.5;

    public function id() {
        return 'recaptcha_v3';
    }

    public function label() {
        return __( 'Google reCAPTCHA v3', 'rocinante' );
    }

    /**
     * The keys, from wp-config.php constants only. Both non-empty, or array().
     *
     * @return array{site: string, secret: string}|array{}
     */
    public function keys() {
        $site   = defined( 'ROCI_RECAPTCHA_SITE_KEY' ) ? trim( (string) ROCI_RECAPTCHA_SITE_KEY ) : '';
        $secret = defined( 'ROCI_RECAPTCHA_SECRET_KEY' ) ? trim( (string) ROCI_RECAPTCHA_SECRET_KEY ) : '';

        return ( '' !== $site && '' !== $secret ) ? array( 'site' => $site, 'secret' => $secret ) : array();
    }

    /**
     * ROCI_RECAPTCHA_THRESHOLD when it is a number from 0 to 1, else 0.5.
     *
     * @return float
     */
    public function threshold() {
        if ( defined( 'ROCI_RECAPTCHA_THRESHOLD' ) && is_numeric( ROCI_RECAPTCHA_THRESHOLD ) ) {
            $t = (float) ROCI_RECAPTCHA_THRESHOLD;

            if ( $t >= 0 && $t <= 1 ) {
                return $t;
            }
        }

        return self::DEFAULT_THRESHOLD;
    }

    public function is_active() {
        return (bool) $this->keys();
    }

    public function enqueue() {
        $keys = $this->keys();

        if ( ! $keys ) {
            return;
        }

        wp_enqueue_script(
            'el-rocinante-recaptcha',
            'https://www.google.com/recaptcha/api.js?render=' . rawurlencode( $keys['site'] ),
            array(),
            null,
            array(
                'in_footer' => true,
                'strategy'  => 'defer',
            )
        );
    }

    /**
     * The hidden token field (forms.js fills it at submit). Printed by the
     * part after eight spaces and followed by four, like Turnstile's widget.
     */
    public function markup( $form_id ) {
        $keys = $this->keys();

        if ( ! $keys ) {
            return '';
        }

        return '<input type="hidden" name="' . esc_attr( self::FIELD ) . '" value="" data-roci-recaptcha="' . esc_attr( $keys['site'] ) . '" data-roci-recaptcha-action="' . esc_attr( roci_recaptcha_action( $form_id ) ) . '">' . "\n";
    }

    public function token_from_request( $params = null ) {
        $params = null === $params ? wp_unslash( $_POST ) : (array) $params;

        return isset( $params[ self::FIELD ] ) && is_scalar( $params[ self::FIELD ] ) ? (string) $params[ self::FIELD ] : '';
    }

    public function verify( $token, $form_id ) {
        $keys = $this->keys();

        if ( ! $keys ) {
            return roci_antibot_result( false, 'keys' );
        }

        $body = roci_antibot_siteverify( self::VERIFY_URL, $keys['secret'], $token, roci_antibot_timeout( 'recaptcha_v3' ) );

        if ( isset( $body['ok'] ) ) {
            return $body; // The call failed or success was not true.
        }

        $score = isset( $body['score'] ) && is_numeric( $body['score'] ) ? (float) $body['score'] : null;

        $hostname = isset( $body['hostname'] ) && is_string( $body['hostname'] ) ? strtolower( $body['hostname'] ) : '';

        if ( '' === $hostname || ! in_array( $hostname, roci_antibot_clean_hostnames( roci_antibot_hostnames( 'recaptcha_v3', $form_id ) ), true ) ) {
            return roci_antibot_result( false, 'hostname', $score );
        }

        $action = isset( $body['action'] ) && is_string( $body['action'] ) ? $body['action'] : '';

        if ( $action !== roci_recaptcha_action( $form_id ) ) {
            return roci_antibot_result( false, 'action', $score );
        }

        if ( null === $score || $score < $this->threshold() ) {
            return roci_antibot_result( false, 'score', $score );
        }

        return roci_antibot_result( true, '', $score );
    }

    public function message( $which ) {
        return 'missing' === $which
            ? __( 'The security check could not run. Please reload the page, then send.', 'rocinante' )
            : __( 'The security check did not pass. Please wait a moment, then send again.', 'rocinante' );
    }
}

/**
 * roci_recaptcha_action()
 *
 * The reCAPTCHA v3 action for a form: "roci_form_{id}", every character
 * other than letters, digits, "/" and "_" turned into "_" (reCAPTCHA's rule).
 * forms.js sends it with grecaptcha.execute(); verify() requires it back.
 *
 * @param  string $form_id
 * @return string
 */
function roci_recaptcha_action( $form_id ) {
    return preg_replace( '#[^A-Za-z0-9/_]#', '_', 'roci_form_' . (string) $form_id );
}
