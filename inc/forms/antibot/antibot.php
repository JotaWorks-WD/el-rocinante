<?php
/**
 * Forms — anti-bot providers: selection, the interface, shared helpers
 *
 * The bot check a form runs is ONE provider, chosen in wp-config.php:
 *
 *     define( 'ROCI_ANTIBOT_PROVIDER', 'turnstile' );     // the default
 *     define( 'ROCI_ANTIBOT_PROVIDER', 'recaptcha_v3' );  // Google reCAPTCHA v3
 *     define( 'ROCI_ANTIBOT_PROVIDER', 'none' );          // no bot check
 *
 * Unset (or '') is turnstile, exactly as before 8.14.0 — including "no keys,
 * no check". roci_antibot_provider() reads the constant, runs it through the
 * roci_antibot_provider filter and validates it; an unknown value falls back
 * to turnstile and tells each manage_options user once (admin notice).
 *
 * THE PROVIDERS (one small class each, this folder):
 *   turnstile     Roci_Antibot_Turnstile     ROCI_TURNSTILE_SITE_KEY / _SECRET_KEY
 *   recaptcha_v3  Roci_Antibot_Recaptcha_V3  ROCI_RECAPTCHA_SITE_KEY / _SECRET_KEY,
 *                                            ROCI_RECAPTCHA_THRESHOLD (0.5)
 *   none          Roci_Antibot_None          never active
 *
 * A provider is ACTIVE when its keys are set. Not active (no keys, or none)
 * means no bot check: the honeypot and the rate limit still run, and a no-JS
 * submission is an ordinary one (stored and emailed). Active + no JavaScript
 * = held, not emailed (8.13.1; roci_forms_notify_held opts back in).
 *
 * SHARED RULES for every provider: verify() returns array( 'ok', 'reason',
 * 'score' ); a network error or timeout is a FAIL (fail-closed); the timeout
 * is roci_antibot_timeout( 5, $provider ) and the accepted hostnames
 * roci_antibot_allowed_hostnames( $hosts, $form_id, $provider ). Turnstile's
 * own filters (roci_turnstile_timeout, roci_turnstile_allowed_hostnames) run
 * AFTER the neutral ones, so a hook written for 8.13.1 still has the last word.
 *
 * File:    inc/forms/antibot/antibot.php
 * Version: 1.0.0
 * Updated: 2026-12-10
 *
 * @package ElRocinante
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Roci_Antibot_Provider — what every provider implements.
 */
interface Roci_Antibot_Provider {

    /** @return string The provider id: turnstile | recaptcha_v3 | none. */
    public function id();

    /** @return string The name shown in the admin. */
    public function label();

    /** @return bool Whether its keys are configured (the check runs). */
    public function is_active();

    /** Enqueue the provider's browser script. Called by the form part. */
    public function enqueue();

    /**
     * The markup the form part prints after the honeypot: the widget, or a
     * hidden token field. Already escaped. '' when not active.
     *
     * @param  string $form_id
     * @return string
     */
    public function markup( $form_id );

    /**
     * The token from a submission's (unslashed) parameters, '' when absent.
     *
     * @param  array|null $params The POST body; null reads $_POST.
     * @return string
     */
    public function token_from_request( $params = null );

    /**
     * Ask the provider whether a token is good for this form.
     *
     * @param  string $token
     * @param  string $form_id
     * @return array{ok: bool, reason: string, score: float|null}
     *         reason: '' when ok, else http | status | success | hostname |
     *         action | score | keys.
     */
    public function verify( $token, $form_id );

    /**
     * The visitor's message for a check that could not run ('missing': JS
     * ran but no token came) or did not pass ('failed').
     *
     * @param  string $which missing | failed
     * @return string
     */
    public function message( $which );
}

require_once __DIR__ . '/class-roci-antibot-turnstile.php';
require_once __DIR__ . '/class-roci-antibot-recaptcha-v3.php';
require_once __DIR__ . '/class-roci-antibot-none.php';

/**
 * roci_antibot_providers()
 *
 * The known providers, id => class.
 *
 * @return array<string, string>
 */
function roci_antibot_providers() {
    return array(
        'turnstile'    => 'Roci_Antibot_Turnstile',
        'recaptcha_v3' => 'Roci_Antibot_Recaptcha_V3',
        'none'         => 'Roci_Antibot_None',
    );
}

/**
 * roci_antibot_provider_requested()
 *
 * (internal) The provider asked for, before validation: ROCI_ANTIBOT_PROVIDER
 * (trimmed, lower-case; unset or '' = turnstile) through the
 * roci_antibot_provider filter.
 *
 * @return string
 */
function roci_antibot_provider_requested() {
    $raw = defined( 'ROCI_ANTIBOT_PROVIDER' ) ? strtolower( trim( (string) ROCI_ANTIBOT_PROVIDER ) ) : '';
    $raw = '' === $raw ? 'turnstile' : $raw;

    return strtolower( trim( (string) apply_filters( 'roci_antibot_provider', $raw ) ) );
}

/**
 * roci_antibot_provider()
 *
 * The active provider's id, validated: turnstile | recaptcha_v3 | none. An
 * unknown value (from the constant or the filter) falls back to turnstile;
 * roci_antibot_invalid_notice() tells the admins.
 *
 * @return string
 */
function roci_antibot_provider() {
    $id = roci_antibot_provider_requested();

    return array_key_exists( $id, roci_antibot_providers() ) ? $id : 'turnstile';
}

/**
 * roci_antibot()
 *
 * The active provider object (one instance per provider per request).
 *
 * @return Roci_Antibot_Provider
 */
function roci_antibot() {
    static $instances = array();

    $id = roci_antibot_provider();

    if ( ! isset( $instances[ $id ] ) ) {
        $class            = roci_antibot_providers()[ $id ];
        $instances[ $id ] = new $class();
    }

    return $instances[ $id ];
}

/**
 * roci_antibot_enqueue()
 *
 * The form part's call: the active provider's script, when it is active.
 */
function roci_antibot_enqueue() {
    $bot = roci_antibot();

    if ( $bot->is_active() ) {
        $bot->enqueue();
    }
}

/**
 * roci_antibot_timeout()
 *
 * (internal) Seconds to wait for a provider's verify call: 5, through
 * roci_antibot_timeout( $seconds, $provider ). Turnstile then applies
 * roci_turnstile_timeout. Minimum 1.
 *
 * @param  string $provider
 * @return int
 */
function roci_antibot_timeout( $provider ) {
    return max( 1, (int) apply_filters( 'roci_antibot_timeout', 5, (string) $provider ) );
}

/**
 * roci_antibot_hostnames()
 *
 * (internal) The hostnames a token may have been solved on: the site's host
 * with and without "www.", lower-case, through
 * roci_antibot_allowed_hostnames( $hosts, $form_id, $provider ). Turnstile
 * then applies roci_turnstile_allowed_hostnames.
 *
 * @param  string $provider
 * @param  string $form_id
 * @return string[]
 */
function roci_antibot_hostnames( $provider, $form_id = '' ) {
    $host  = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
    $bare  = 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host;
    $hosts = '' === $bare ? array() : array( $bare, 'www.' . $bare );

    return (array) apply_filters( 'roci_antibot_allowed_hostnames', $hosts, (string) $form_id, (string) $provider );
}

/**
 * roci_antibot_clean_hostnames()
 *
 * (internal) A hostname list trimmed, lower-cased, de-duplicated, blanks out.
 *
 * @param  array $hosts
 * @return string[]
 */
function roci_antibot_clean_hostnames( $hosts ) {
    return array_values( array_unique( array_filter( array_map( function ( $h ) {
        return strtolower( trim( (string) $h ) );
    }, (array) $hosts ), 'strlen' ) ) );
}

/**
 * roci_antibot_siteverify()
 *
 * (internal) POST secret + token (never the visitor's IP, decision D11) to a
 * provider's verify URL and return the decoded JSON, or a failed result:
 * array( 'ok' => false, 'reason' => 'http' | 'status' | 'success' ) when the
 * call fails, times out, is not a 200, or success is not true.
 *
 * @param  string $url
 * @param  string $secret
 * @param  string $token
 * @param  int    $timeout
 * @return array  The body (success true) or a failed verify() result (has 'ok').
 */
function roci_antibot_siteverify( $url, $secret, $token, $timeout ) {
    $response = wp_remote_post( $url, array(
        'timeout' => $timeout,
        'body'    => array(
            'secret'   => $secret,
            'response' => $token,
        ),
    ) );

    if ( is_wp_error( $response ) ) {
        return roci_antibot_result( false, 'http' );
    }

    if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
        return roci_antibot_result( false, 'status' );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( ! is_array( $body ) || empty( $body['success'] ) ) {
        return roci_antibot_result( false, 'success' );
    }

    unset( $body['ok'] );

    return $body;
}

/**
 * roci_antibot_result()
 *
 * (internal) A verify() result.
 *
 * @param  bool       $ok
 * @param  string     $reason
 * @param  float|null $score
 * @return array{ok: bool, reason: string, score: float|null}
 */
function roci_antibot_result( $ok, $reason = '', $score = null ) {
    return array(
        'ok'     => (bool) $ok,
        'reason' => $ok ? '' : (string) $reason,
        'score'  => null === $score ? null : (float) $score,
    );
}

/**
 * roci_antibot_invalid_notice()
 *
 * An unknown provider value: once per manage_options user (per value), a
 * notice that forms fell back to Cloudflare Turnstile. Remembered in the
 * user meta roci_antibot_notice (the value's hash), so it is not repeated on
 * every screen; a different wrong value is shown again.
 */
function roci_antibot_invalid_notice() {
    if ( ! roci_forms_enabled() || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $requested = roci_antibot_provider_requested();

    if ( array_key_exists( $requested, roci_antibot_providers() ) ) {
        return;
    }

    $user_id = get_current_user_id();
    $seen    = md5( $requested );

    if ( get_user_meta( $user_id, 'roci_antibot_notice', true ) === $seen ) {
        return;
    }

    update_user_meta( $user_id, 'roci_antibot_notice', $seen );

    echo '<div class="notice notice-warning"><p>' . esc_html( sprintf(
        /* translators: %s: the unknown provider value. */
        __( 'Forms: the bot-check provider "%s" (ROCI_ANTIBOT_PROVIDER) is not one El Rocinante knows, so forms use Cloudflare Turnstile. Use turnstile, recaptcha_v3 or none. This notice is shown once.', 'rocinante' ),
        $requested
    ) ) . '</p></div>';
}
add_action( 'admin_notices', 'roci_antibot_invalid_notice' );
