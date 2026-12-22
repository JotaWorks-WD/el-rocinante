<?php
/**
 * Forms — the verdict: pass or flag, from layered signals
 *
 * THREE OUTCOMES for a submission (8.15.0):
 *   BLOCK  never stored, counted only — unchanged: the honeypot (silent),
 *          the rate limit, a failed bot check. Run by the pipeline
 *          (forms-handler.php) BEFORE anything here.
 *   FLAG   stored with the "held" status, NOT emailed, no auto-reply
 *          (roci_forms_notify_held mails held and flagged alike), counted
 *          as "flagged". One or more signals fired.
 *   PASS   stored, emailed, auto-replied — no signal fired.
 *
 * THE RULE: a new signal only ever FLAGS, never blocks, so a real message is
 * never thrown away. A site may still turn a verdict into a block — or a flag
 * into a pass — at the end, with roci_forms_verdict.
 *
 * THE SIGNALS (each a reason slug; each with its own on/off filter,
 * roci_forms_signal_{slug}( true, $form_id ), all on by default):
 *   no_js         a bot check is active and the browser ran no JavaScript (8.13.1)
 *   too_fast      sent under roci_forms_min_seconds (3) after the form became
 *                 interactive — measured by forms.js in the browser, load to
 *                 submit, so a cached page and the visitor's clock skew do not
 *                 matter; no measurement (no JS, an old cached forms.js) = no signal
 *   links         more than roci_forms_max_links (2) URLs in the text fields
 *                 (url- and email-type fields are not counted)
 *   disallowed    a field matches Settings → Discussion → Disallowed Comment
 *                 Keys, with core's own matcher (wp_check_comment_disallowed_list())
 *   akismet       Akismet (active, with a key) says spam — comment-check,
 *                 comment_type contact-form; absent or erroring = no signal
 *   email_domain  the email's domain has no MX, A or AAAA record; each answer
 *                 cached 24 h; a DNS error = no signal (not cached)
 *   low_score     reCAPTCHA v3's score is below ROCI_RECAPTCHA_THRESHOLD
 *                 (8.15.0: flags; it failed the check in 8.14.0). Turning the
 *                 signal off restores 8.14.0's fail. Turnstile has no score.
 *
 * STORED (forms-cpt.php): _roci_verdict pass | flag, _roci_verdict_reasons
 * (the slugs, also on a pass the filter promoted), and on a no-JS hold the
 * 8.13.1 _roci_hold_reason no_js.
 *
 * PRIVACY: Akismet receives what the comment-check needs — the IP, the user
 * agent, the page, the name, email, website and the message — and keeps it
 * under Automattic's terms; the privacy-policy text says so while Akismet is
 * active (forms-privacy.php). The DNS lookup sends only the email's domain.
 *
 * 1.1.0 (8.16.0) — roci_forms_akismet_params() (shared by the check and the
 * reports) and roci_forms_akismet_submit(): submit-spam / submit-ham from the
 * Submissions review actions (forms-review.php). The live check is unchanged.
 *
 * 1.1.2 (8.33.0) — hidden fields (filled by the server) are not counted as links,
 * matched against the disallowed keys or sent to Akismet as content; a first and
 * last name are left out of that content, as the name role is.
 *
 * File:    inc/forms/forms-verdict.php
 * Version: 1.1.2
 * Updated: 2026-12-22
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_forms_signals()
 *
 * The signal slugs, in the order they are checked and listed.
 *
 * @return string[]
 */
function roci_forms_signals() {
    return array( 'no_js', 'low_score', 'too_fast', 'links', 'disallowed', 'email_domain', 'akismet' );
}

/**
 * roci_forms_signal_on()
 *
 * Whether a signal runs: roci_forms_signal_{slug}( true, $form_id ).
 *
 * @param  string $slug
 * @param  string $form_id
 * @return bool
 */
function roci_forms_signal_on( $slug, $form_id ) {
    return (bool) apply_filters( "roci_forms_signal_{$slug}", true, (string) $form_id );
}

/**
 * roci_form_verdict()
 *
 * THE ONE PLACE the signals run. Called by roci_process_form_submission()
 * once every block has passed (so a blocked submission costs no lookup).
 *
 * @param  array $form
 * @param  array $values  The validated values.
 * @param  array $context 'no_js' (bool: a bot check is active, no JS ran),
 *                        'low_score' (bool: reCAPTCHA scored under the threshold),
 *                        'score' (float|null), 'js' (bool), 'elapsed' (float
 *                        seconds from interactive to submit, or null),
 *                        'source' (the page URL).
 * @return array{verdict: string, reasons: string[]} verdict pass | flag | block
 */
function roci_form_verdict( $form, $values, $context ) {
    $context = wp_parse_args( $context, array(
        'no_js'     => false,
        'low_score' => false,
        'score'     => null,
        'js'        => false,
        'elapsed'   => null,
        'source'    => '',
    ) );
    $id      = $form['id'];
    $reasons = array();

    if ( $context['no_js'] && roci_forms_signal_on( 'no_js', $id ) ) {
        $reasons[] = 'no_js';
    }

    // The pipeline already checked roci_forms_signal_low_score: with it off, a
    // low score failed the check there instead.
    if ( $context['low_score'] ) {
        $reasons[] = 'low_score';
    }

    if ( null !== $context['elapsed'] && roci_forms_signal_on( 'too_fast', $id ) && $context['elapsed'] < roci_forms_min_seconds( $id ) ) {
        $reasons[] = 'too_fast';
    }

    if ( roci_forms_signal_on( 'links', $id ) && roci_forms_count_links( $form, $values ) > roci_forms_max_links( $id ) ) {
        $reasons[] = 'links';
    }

    if ( roci_forms_signal_on( 'disallowed', $id ) && roci_forms_disallowed_match( $form, $values ) ) {
        $reasons[] = 'disallowed';
    }

    if ( roci_forms_signal_on( 'email_domain', $id ) ) {
        $email = roci_form_role_value( $form, $values, 'email' );

        if ( '' !== $email && false === roci_forms_email_domain_ok( $email ) ) {
            $reasons[] = 'email_domain';
        }
    }

    if ( roci_forms_signal_on( 'akismet', $id ) && 'spam' === roci_forms_akismet_check( $form, $values, $context['source'] ) ) {
        $reasons[] = 'akismet';
    }

    $verdict = $reasons ? 'flag' : 'pass';

    /**
     * The last word on a submission that passed every block. Return 'pass'
     * (stored and emailed), 'flag' (stored, held, not emailed) or 'block'
     * (not stored, counted, the visitor sees the usual success). Anything
     * else keeps the computed verdict.
     *
     * @param string   $verdict pass | flag
     * @param string[] $reasons The signal slugs that fired.
     * @param array    $data    values, js, elapsed, score, source, provider.
     * @param string   $form_id
     */
    $filtered = apply_filters( 'roci_forms_verdict', $verdict, $reasons, array(
        'values'   => $values,
        'js'       => (bool) $context['js'],
        'elapsed'  => $context['elapsed'],
        'score'    => $context['score'],
        'source'   => (string) $context['source'],
        'provider' => roci_antibot_provider(),
    ), $id );

    if ( in_array( $filtered, array( 'pass', 'flag', 'block' ), true ) ) {
        $verdict = $filtered;
    }

    return array(
        'verdict' => $verdict,
        'reasons' => $reasons,
    );
}

/**
 * roci_forms_min_seconds()
 *
 * The too_fast threshold in seconds: roci_forms_min_seconds( 3, $form_id ),
 * never negative.
 *
 * @param  string $form_id
 * @return float
 */
function roci_forms_min_seconds( $form_id ) {
    return max( 0, (float) apply_filters( 'roci_forms_min_seconds', 3, (string) $form_id ) );
}

/**
 * roci_forms_max_links()
 *
 * The most URLs a submission may carry before it is flagged:
 * roci_forms_max_links( 2, $form_id ), never negative.
 *
 * @param  string $form_id
 * @return int
 */
function roci_forms_max_links( $form_id ) {
    return max( 0, (int) apply_filters( 'roci_forms_max_links', 2, (string) $form_id ) );
}

/**
 * roci_forms_elapsed_seconds()
 *
 * (internal) forms.js's measurement (roci_elapsed_ms: milliseconds from the
 * form becoming interactive to the submit, both on the visitor's clock) as
 * seconds, or null when absent or not a sane number.
 *
 * @param  mixed $raw
 * @return float|null
 */
function roci_forms_elapsed_seconds( $raw ) {
    if ( ! is_scalar( $raw ) || '' === trim( (string) $raw ) || ! is_numeric( $raw ) ) {
        return null;
    }

    $ms = (float) $raw;

    return $ms < 0 ? null : $ms / 1000;
}

/**
 * roci_forms_count_links()
 *
 * The URLs (http://, https:// or www.) in a submission's text — every field
 * but url- and email-type ones, which hold one address by design, and hidden
 * ones (8.33.0), which the server fills.
 *
 * @param  array $form
 * @param  array $values
 * @return int
 */
function roci_forms_count_links( $form, $values ) {
    $count = 0;

    foreach ( $form['fields'] as $id => $field ) {
        if ( in_array( $field['type'], array( 'url', 'email', 'hidden' ), true ) || empty( $values[ $id ] ) ) {
            continue;
        }

        $count += (int) preg_match_all( '~(?:https?://|\bwww\.)[^\s<>"\']+~i', (string) $values[ $id ] );
    }

    return $count;
}

/**
 * roci_forms_disallowed_match()
 *
 * Whether any field matches Settings → Discussion → Disallowed Comment Keys,
 * through core's own wp_check_comment_disallowed_list() (the same word-by-
 * word, case-insensitive matching comments get). The name, email and website
 * go in their own slots; every value is in the text. The IP and user agent
 * are passed for matching only, never stored.
 *
 * @param  array $form
 * @param  array $values
 * @return bool
 */
function roci_forms_disallowed_match( $form, $values ) {
    if ( ! function_exists( 'wp_check_comment_disallowed_list' ) ) {
        return false;
    }

    // 8.33.0: a hidden field is the site's own text, not the visitor's.
    foreach ( $form['fields'] as $id => $field ) {
        if ( 'hidden' === $field['type'] ) {
            unset( $values[ $id ] );
        }
    }

    $text = implode( "\n", array_filter( array_map( 'strval', $values ), 'strlen' ) );

    return (bool) wp_check_comment_disallowed_list(
        roci_form_role_value( $form, $values, 'name' ),
        roci_form_role_value( $form, $values, 'email' ),
        roci_form_role_value( $form, $values, 'site' ),
        $text,
        roci_forms_client_ip(),
        isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ), 0, 254 ) : ''
    );
}

/**
 * roci_forms_email_domain_ok()
 *
 * Whether the email's domain can receive mail: an MX record, else an A or
 * AAAA record (the implicit MX). Each answer is cached for 24 hours (the
 * transient roci_dns_{md5 of the domain}); a lookup ERROR is not an answer —
 * it returns null (no signal) and is not cached.
 *
 * @param  string $email
 * @return bool|null true has a mail host, false has none, null unknown.
 */
function roci_forms_email_domain_ok( $email ) {
    $at = strrpos( (string) $email, '@' );

    if ( false === $at ) {
        return null;
    }

    $domain = strtolower( rtrim( substr( $email, $at + 1 ), '.' ) );

    if ( function_exists( 'idn_to_ascii' ) && preg_match( '/[^\x20-\x7e]/', $domain ) ) {
        $ascii  = idn_to_ascii( $domain, 0, defined( 'INTL_IDNA_VARIANT_UTS46' ) ? INTL_IDNA_VARIANT_UTS46 : 0 );
        $domain = $ascii ? $ascii : $domain;
    }

    if ( '' === $domain || false === strpos( $domain, '.' ) ) {
        return null;
    }

    $key    = 'roci_dns_' . md5( $domain );
    $cached = get_transient( $key );

    if ( 'ok' === $cached || 'none' === $cached ) {
        return 'ok' === $cached;
    }

    $answer = 'none';

    foreach ( array( DNS_MX, DNS_A, DNS_AAAA ) as $type ) {
        $records = roci_forms_dns_records( $domain, $type );

        if ( false === $records ) {
            return null; // A DNS error: no signal, nothing cached.
        }

        if ( $records ) {
            $answer = 'ok';
            break;
        }
    }

    set_transient( $key, $answer, DAY_IN_SECONDS );

    return 'ok' === $answer;
}

/**
 * roci_forms_dns_records()
 *
 * (internal) dns_get_record() for one domain and type: an array (empty when
 * the domain or the record does not exist), or false on a lookup error. The
 * pre-filter roci_forms_dns_lookup( null, $domain, $type ) can answer instead
 * (a test, or a site with its own resolver); null lets the lookup run.
 *
 * @param  string $domain
 * @param  int    $type   DNS_MX | DNS_A | DNS_AAAA
 * @return array|false
 */
function roci_forms_dns_records( $domain, $type ) {
    $pre = apply_filters( 'roci_forms_dns_lookup', null, $domain, $type );

    if ( null !== $pre ) {
        return is_array( $pre ) ? $pre : false;
    }

    if ( ! function_exists( 'dns_get_record' ) ) {
        return false;
    }

    $records = @dns_get_record( $domain, $type ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a failed lookup warns; it is handled as false.

    return is_array( $records ) ? $records : false;
}

/**
 * roci_forms_akismet_available()
 *
 * Whether Akismet is active with an API key.
 *
 * @return bool
 */
function roci_forms_akismet_available() {
    return class_exists( 'Akismet' )
        && is_callable( array( 'Akismet', 'get_api_key' ) )
        && is_callable( array( 'Akismet', 'http_post' ) )
        && (bool) Akismet::get_api_key();
}

/**
 * roci_forms_akismet_check()
 *
 * Akismet's comment-check for a submission, comment_type contact-form.
 *
 * @param  array  $form
 * @param  array  $values
 * @param  string $source The page the form was sent from.
 * @return string spam | ham | error | off  (only 'spam' flags)
 */
function roci_forms_akismet_check( $form, $values, $source ) {
    if ( ! roci_forms_akismet_available() ) {
        return 'off';
    }

    $request = roci_forms_akismet_params( $form, $values, $source ) + array(
        'user_ip'    => roci_forms_client_ip(),
        'user_agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '',
        'referrer'   => isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) : '',
    );

    try {
        $response = Akismet::http_post( http_build_query( $request ), 'comment-check' );
    } catch ( \Throwable $e ) {
        return 'error';
    }

    $body = is_array( $response ) && isset( $response[1] ) ? trim( (string) $response[1] ) : '';

    if ( 'true' === $body ) {
        return 'spam';
    }

    return 'false' === $body ? 'ham' : 'error';
}

/**
 * roci_forms_akismet_params()
 *
 * (internal, 8.16.0) The Akismet fields a submission itself supplies — the
 * site, the page, comment_type contact-form, the name / email / website roles
 * in the author slots and every other field as the content. The live
 * comment-check adds the visitor's IP, user agent and referrer; a later
 * submit-spam / submit-ham cannot, because a submission stores none of them.
 *
 * @param  array  $form
 * @param  array  $values
 * @param  string $source
 * @return array<string, string>
 */
function roci_forms_akismet_params( $form, $values, $source ) {
    $text = array();
    foreach ( $form['fields'] as $id => $field ) {
        if ( ! empty( $values[ $id ] ) && 'hidden' !== $field['type'] && ! in_array( $field['role'], array( 'name', 'email', 'site', 'first_name', 'last_name' ), true ) ) {
            $text[] = (string) $values[ $id ];
        }
    }

    return array(
        'blog'                 => home_url( '/' ),
        'blog_lang'            => get_locale(),
        'blog_charset'         => (string) get_option( 'blog_charset' ),
        'permalink'            => (string) $source,
        'comment_type'         => 'contact-form',
        'comment_author'       => roci_form_role_value( $form, $values, 'name' ),
        'comment_author_email' => roci_form_role_value( $form, $values, 'email' ),
        'comment_author_url'   => roci_form_role_value( $form, $values, 'site' ),
        'comment_content'      => implode( "\n\n", $text ),
    );
}

/**
 * roci_forms_akismet_submit()
 *
 * (8.16.0) Teach Akismet from the review screen: submit-spam when a held
 * submission is marked as spam, submit-ham when an Akismet-flagged one is
 * released. NEVER throws and never blocks the action: Akismet absent → 'off',
 * any failure → 'error'.
 *
 * @param  string $type   spam | ham
 * @param  array  $form
 * @param  array  $values
 * @param  string $source
 * @return string sent | error | off
 */
function roci_forms_akismet_submit( $type, $form, $values, $source ) {
    if ( ! roci_forms_akismet_available() || ! in_array( $type, array( 'spam', 'ham' ), true ) ) {
        return 'off';
    }

    try {
        $response = Akismet::http_post( http_build_query( roci_forms_akismet_params( $form, $values, $source ) ), 'submit-' . $type );
    } catch ( \Throwable $e ) {
        return 'error';
    }

    // Akismet answers a submit with a thank-you line; anything else is an error.
    $body = is_array( $response ) && isset( $response[1] ) ? trim( (string) $response[1] ) : '';

    return 0 === stripos( $body, 'Thanks' ) ? 'sent' : 'error';
}

/**
 * roci_forms_reason_labels()
 *
 * The reasons in plain words, for the admin.
 *
 * @return array<string, string>
 */
function roci_forms_reason_labels() {
    return array(
        'no_js'        => __( 'no JavaScript', 'rocinante' ),
        'low_score'    => __( 'low reCAPTCHA score', 'rocinante' ),
        'too_fast'     => __( 'sent too fast', 'rocinante' ),
        'links'        => __( 'too many links', 'rocinante' ),
        'disallowed'   => __( 'disallowed words', 'rocinante' ),
        'email_domain' => __( 'email domain has no mail server', 'rocinante' ),
        'akismet'      => __( 'Akismet: spam', 'rocinante' ),
    );
}

/**
 * roci_forms_reasons_text()
 *
 * The reasons as one plain line, e.g. "sent too fast, 4 links". The link
 * count is re-counted from the stored values when the form is known.
 *
 * @param  string[]   $reasons
 * @param  array|null $form
 * @param  array      $values
 * @return string
 */
function roci_forms_reasons_text( $reasons, $form = null, $values = array() ) {
    $labels = roci_forms_reason_labels();
    $words  = array();

    foreach ( (array) $reasons as $slug ) {
        if ( 'links' === $slug && $form ) {
            $n = roci_forms_count_links( $form, (array) $values );
            /* translators: %d: number of links in the message. */
            $words[] = sprintf( _n( '%d link', '%d links', $n, 'rocinante' ), $n );
            continue;
        }
        $words[] = isset( $labels[ $slug ] ) ? $labels[ $slug ] : (string) $slug;
    }

    return implode( ', ', $words );
}
