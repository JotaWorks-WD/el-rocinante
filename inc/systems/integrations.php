<?php
/**
 * Integrations — every outside service, key and ID, in one list
 *
 * roci_integrations_status() feeds the table at the top of Theme Settings →
 * Integrations. The roci_integrations_{service}() functions are the one place
 * a service's state is decided: Systems Check (systems.php) reads them too, so
 * the two screens cannot disagree.
 *
 * STATES  set      everything it needs is there        Systems Check: ready
 *         missing  switched on, but its value is not   attention
 *         check    set, but wrong or incomplete        attention
 *         unused   off, or optional and empty          off
 *
 * RULES
 *   - No web request. The IndexNow key file is asked only by "Check now".
 *   - Never a value: a constant is named, and "set" or "not set" is said.
 *   - Each value is edited in ONE place. This list links there; it has no input.
 *   - THE ROW IDS ARE A CONTRACT (a site's register of keys uses them): ga4, gtm,
 *     fb-pixel, custom-scripts, bot-check, smtp, mail-webhook, from-address,
 *     form-recipient, indexnow, google-business, bing-places, maps. Do not rename one.
 *
 * A CHILD'S ROWS: the filter roci_integrations_rows, given array(). Per id:
 *   label      required
 *   constants  the NAMES of its wp-config.php constants, never their values
 *   required   true: "Missing" when none is set; default false, "Not used"
 *   no_key     true: it needs no key
 *   note       one line of text
 *   url        where it is set up
 *   status     a callable returning array( state, text ), without web requests;
 *              asked once the constants, if any, are all set
 * One of constants, no_key and status is needed. A row with a parent's id, or
 * a wrong shape, is left out with a debug notice. Display only: this tab saves
 * nothing for a child.
 *
 * 1.1.0 (8.44.1) — the row mail-webhook: Brevo's delivery reports.
 * 1.1.1 (8.44.2) — its steps follow Brevo's current menus and names.
 *
 * File:    inc/systems/integrations.php
 * Version: 1.1.1
 * Updated: 2026-12-28
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// STATES AND CONSTANTS
// ============================================================

/** (internal) A state's word. */
function roci_integrations_state_label( $state ) {
    $labels = array(
        'set'     => __( 'Set', 'rocinante' ),
        'missing' => __( 'Missing', 'rocinante' ),
        'check'   => __( 'Check', 'rocinante' ),
        'unused'  => __( 'Not used', 'rocinante' ),
    );

    return isset( $labels[ $state ] ) ? $labels[ $state ] : (string) $state;
}

/** (internal) The same state in Systems Check's words. */
function roci_integrations_systems_state( $state ) {
    $states = array( 'set' => 'ready', 'missing' => 'attention', 'check' => 'attention', 'unused' => 'off' );

    return $states[ $state ];
}

/**
 * roci_integrations_constants()
 *
 * (internal) Which constants have a value. The value itself is never returned.
 *
 * @param  string[] $names
 * @return array<string, bool>
 */
function roci_integrations_constants( $names ) {
    $out = array();

    foreach ( $names as $name ) {
        $value        = defined( $name ) ? constant( $name ) : '';
        $out[ $name ] = is_scalar( $value ) ? '' !== trim( (string) $value ) : ! empty( $value );
    }

    return $out;
}

/**
 * roci_integrations_hint()
 *
 * (internal) "Add X and Y to wp-config.php.", naming the constants not set, or ''.
 *
 * @param  array<string, bool> $constants
 * @return string
 */
function roci_integrations_hint( $constants ) {
    $names = array_keys( $constants, false, true );

    /* translators: %s: one or more constant names. */
    return $names ? sprintf( __( 'To set it, add to wp-config.php: %s.', 'rocinante' ), implode( ', ', $names ) ) : '';
}


// ============================================================
// ONE FUNCTION PER SERVICE: array( state, text )
// ============================================================

/**
 * roci_integrations_id_state()
 *
 * (internal) The three IDs. A Pixel ID that is not only digits is a warning: it
 * is still printed.
 *
 * @param  string $id ga4 | gtm | fb-pixel
 * @return string set | check | unused
 */
function roci_integrations_id_state( $id ) {
    if ( 'fb-pixel' === $id ) {
        $raw   = trim( (string) roci_setting( 'integrations', 'fb_pixel_id' ) );
        $valid = roci_analytics_valid_pixel_id( $raw );
    } else {
        $ids   = roci_analytics_ids();
        $key   = 'ga4' === $id ? 'ga' : 'gtm';
        $raw   = trim( $ids[ $key . '_raw' ] );
        $valid = '' !== $ids[ $key ];
    }

    return $valid ? 'set' : ( '' !== $raw ? 'check' : 'unused' );
}

/** (internal) */
function roci_integrations_ga4() {
    $ids   = roci_analytics_ids();
    $state = roci_integrations_id_state( 'ga4' );
    $text  = array(
        'set'    => $ids['load_ga'] ? __( 'The ID is valid.', 'rocinante' ) : __( 'The ID is valid, but Tag Manager is set, so this tag is not loaded.', 'rocinante' ),
        'check'  => __( 'The ID is not valid, so no tag is loaded.', 'rocinante' ),
        'unused' => __( 'No ID.', 'rocinante' ),
    );

    return array( $state, $text[ $state ] );
}

/** (internal) */
function roci_integrations_gtm() {
    $state = roci_integrations_id_state( 'gtm' );
    $text  = array(
        'set'    => __( 'The ID is valid.', 'rocinante' ),
        'check'  => __( 'The ID is not valid, so Tag Manager is not loaded.', 'rocinante' ),
        'unused' => __( 'No ID.', 'rocinante' ),
    );

    return array( $state, $text[ $state ] );
}

/** (internal) */
function roci_integrations_fb_pixel() {
    $state = roci_integrations_id_state( 'fb-pixel' );
    $text  = array(
        'set'    => __( 'The ID is present.', 'rocinante' ),
        'check'  => __( 'The ID should be digits only. It is still printed as it is.', 'rocinante' ),
        'unused' => __( 'No ID.', 'rocinante' ),
    );

    return array( $state, $text[ $state ] );
}

/** (internal) */
function roci_integrations_custom_scripts() {
    $twice = roci_analytics_script_duplicates();
    $any   = '' !== trim( roci_setting( 'integrations', 'custom_head_script' ) . roci_setting( 'integrations', 'custom_footer_script' ) );

    if ( $twice ) {
        /* translators: %s: Google Analytics, Google Tag Manager, Facebook Pixel. */
        return array( 'check', sprintf( __( 'The custom scripts also load %s, which has an ID above, so visits may be counted twice.', 'rocinante' ), implode( ', ', $twice ) ) );
    }

    return $any ? array( 'set', __( 'Printed on every page.', 'rocinante' ) ) : array( 'unused', __( 'No scripts.', 'rocinante' ) );
}

/** (internal) The constants of the chosen bot check. */
function roci_integrations_bot_constants() {
    $names = array(
        'turnstile'    => array( 'ROCI_TURNSTILE_SITE_KEY', 'ROCI_TURNSTILE_SECRET_KEY' ),
        'recaptcha_v3' => array( 'ROCI_RECAPTCHA_SITE_KEY', 'ROCI_RECAPTCHA_SECRET_KEY' ),
    );
    $id    = roci_antibot_provider();

    return roci_integrations_constants( isset( $names[ $id ] ) ? $names[ $id ] : array() );
}

/** (internal) */
function roci_integrations_bot_check() {
    if ( ! roci_forms_enabled() ) {
        return array( 'unused', __( 'Forms are not switched on.', 'rocinante' ) );
    }
    if ( 'none' === roci_antibot_provider() ) {
        return array( 'unused', __( 'The bot check is switched off by choice.', 'rocinante' ) );
    }

    $bot  = roci_antibot();
    $some = in_array( true, roci_integrations_bot_constants(), true );
    if ( $bot->is_active() ) {
        /* translators: %s: Cloudflare Turnstile or Google reCAPTCHA v3. */
        $out = array( 'set', sprintf( __( '%s keys: present.', 'rocinante' ), $bot->label() ) );
    } elseif ( $some ) {
        /* translators: %s: Cloudflare Turnstile or Google reCAPTCHA v3. */
        $out = array( 'check', sprintf( __( '%s keys: only one of the two is set, so the check is off.', 'rocinante' ), $bot->label() ) );
    } else {
        /* translators: %s: Cloudflare Turnstile or Google reCAPTCHA v3. */
        $out = array( 'missing', sprintf( __( '%s keys: missing.', 'rocinante' ), $bot->label() ) );
    }

    if ( ! array_key_exists( roci_antibot_provider_requested(), roci_antibot_providers() ) ) {
        $out[0]  = 'set' === $out[0] ? 'check' : $out[0];
        $out[1] .= ' ' . __( 'ROCI_ANTIBOT_PROVIDER is not a provider El Rocinante knows, so Turnstile is used.', 'rocinante' );
    }

    return $out;
}

/** (internal) */
function roci_integrations_smtp() {
    $config = roci_mail_config();
    $set    = array_filter( array( $config['host'], $config['user'], $config['pass'] ), 'strlen' );

    switch ( roci_mail_state() ) {
        case 'active':
            return array( 'set', __( 'SMTP is set up.', 'rocinante' ) );

        case 'plugin':
            /* translators: %s: plugin name. */
            return array( 'check', sprintf( __( '%s sends this site\'s mail; deactivate it to use El Rocinante\'s.', 'rocinante' ), roci_mail_active_smtp_plugin() ) );

        case 'disabled':
            return array( 'unused', __( 'ROCI_SMTP_DISABLED is set.', 'rocinante' ) );
    }

    if ( $set ) {
        return array( 'check', __( 'Only some of ROCI_SMTP_HOST, ROCI_SMTP_USER and ROCI_SMTP_PASS are set in wp-config.php.', 'rocinante' ) );
    }

    return roci_forms_enabled()
        ? array( 'missing', __( 'The ROCI_SMTP_* constants are not set, so form emails go out through the server\'s own mail, which often lands in spam.', 'rocinante' ) )
        : array( 'unused', __( 'The ROCI_SMTP_* constants are not set, so the server\'s own mail is used.', 'rocinante' ) );
}

/** (internal) Brevo's delivery reports, inc/mail/mail-webhook.php. */
function roci_integrations_mail_webhook() {
    if ( ! array_filter( roci_integrations_constants( array( 'ROCI_MAIL_WEBHOOK_SECRET' ) ) ) ) {
        return array( 'unused', __( 'Without it, the mail log cannot tell when a message bounces or is blocked.', 'rocinante' ) );
    }
    if ( '' === roci_mail_webhook_secret() ) {
        return array( 'check', __( 'ROCI_MAIL_WEBHOOK_SECRET is shorter than 32 characters, so it is not used.', 'rocinante' ) );
    }

    $last = roci_mail_webhook_last();

    return $last
        /* translators: %s: date and time. */
        ? array( 'set', sprintf( __( 'Last event: %s.', 'rocinante' ), roci_mail_failures_time( $last ) ) )
        : array( 'check', __( 'Set up the webhook in Brevo. No event has arrived yet.', 'rocinante' ) );
}

/** (internal) */
function roci_integrations_from_address() {
    $from = roci_mail_setting( 'from_email' );

    if ( 'active' !== roci_mail_state() ) {
        return array( 'unused', __( 'Used only while El Rocinante\'s SMTP is on.', 'rocinante' ) );
    }
    if ( ! is_email( $from ) ) {
        return array( 'missing', __( 'SMTP is set up, but there is no From email in Theme Settings → Mail.', 'rocinante' ) );
    }

    return array( 'set', roci_mail_domain_matches( $from ) ? __( 'On this site\'s domain.', 'rocinante' ) : __( 'On another domain than this site: it must be verified with the mail provider.', 'rocinante' ) );
}

/** (internal) */
function roci_integrations_form_recipient() {
    if ( ! roci_forms_enabled() ) {
        return array( 'unused', __( 'Forms are not switched on.', 'rocinante' ) );
    }

    return '' !== roci_mail_recipient()
        ? array( 'set', __( 'Used by every form without an address of its own.', 'rocinante' ) )
        : array( 'missing', __( 'No valid address is set anywhere.', 'rocinante' ) );
}

/** (internal) */
function roci_integrations_indexnow() {
    if ( ! current_theme_supports( 'roci-indexnow' ) || ! function_exists( 'roci_indexnow_existing_key' ) ) {
        return array( 'unused', __( 'The child theme has not switched it on.', 'rocinante' ) );
    }

    $key      = roci_indexnow_existing_key();
    $last     = roci_indexnow_last_check();
    $problems = array();

    if ( '' === $key ) {
        $problems[] = __( 'Key: missing. One is made when the first page is sent.', 'rocinante' );
    }
    if ( array_filter( roci_integrations_constants( array( 'ROCI_INDEXNOW_KEY' ) ) ) && ! roci_indexnow_valid_key( ROCI_INDEXNOW_KEY ) ) {
        $problems[] = __( 'ROCI_INDEXNOW_KEY is not a valid key, so it is not used.', 'rocinante' );
    }
    if ( ! get_option( 'blog_public' ) ) {
        $problems[] = __( 'Nothing is sent while the site is hidden from search engines.', 'rocinante' );
    } elseif ( $last && 200 !== $last['code'] ) {
        $problems[] = __( 'The key file could not be read when it was last checked.', 'rocinante' );
    }
    if ( roci_maintenance_mode_on() ) {
        $problems[] = __( 'Nothing is sent while maintenance mode is on.', 'rocinante' );
    }

    return $problems
        ? array( '' === $key ? 'missing' : 'check', implode( ' ', $problems ) )
        : array( 'set', __( 'Key: present. Published pages are sent.', 'rocinante' ) );
}

/** (internal) A listing link on the Social tab. */
function roci_integrations_listing( $key ) {
    return '' !== trim( (string) roci_setting( 'social', $key ) )
        ? array( 'set', __( 'The link is present.', 'rocinante' ) )
        : array( 'unused', __( 'No link.', 'rocinante' ) );
}

/** (internal) The link, the embed and the place ID on the Business tab. */
function roci_integrations_maps() {
    $parts = array();
    $any   = false;
    $bad   = false;

    foreach ( array(
        array( __( 'Link', 'rocinante' ), 'maps_url', roci_maps_link_url() ),
        array( __( 'Embed', 'rocinante' ), 'maps_embed_url', roci_maps_embed_url() ),
        array( __( 'Place ID', 'rocinante' ), 'place_id', (string) roci_setting( 'business', 'place_id' ) ),
    ) as $part ) {
        $stored  = '' !== trim( (string) roci_setting( 'business', $part[1] ) );
        $any     = $any || $stored;
        $wrong   = $stored && '' === trim( $part[2] );
        $bad     = $bad || $wrong;
        /* translators: 1: Link, Embed or Place ID, 2: present, missing or not valid. */
        $parts[] = sprintf( __( '%1$s: %2$s.', 'rocinante' ), $part[0], $wrong ? __( 'not valid', 'rocinante' ) : roci_systems_present( $part[2] ) );
    }

    return array( $bad ? 'check' : ( $any ? 'set' : 'unused' ), implode( ' ', $parts ) );
}


// ============================================================
// THE LIST
// ============================================================

/** (internal) The parent's row ids. A child's row cannot take one. */
function roci_integrations_ids() {
    return array( 'ga4', 'gtm', 'fb-pixel', 'custom-scripts', 'bot-check', 'smtp', 'mail-webhook', 'from-address', 'form-recipient', 'indexnow', 'google-business', 'bing-places', 'maps' );
}

/**
 * roci_integrations_status()
 *
 * Every row: the parent's, in a fixed order, then the child's.
 *
 * @return array<string, array> By id: label, state, text, source (where it is
 *               set), constants (name => has a value), hint, url, child.
 */
function roci_integrations_status() {
    $config = __( 'wp-config.php', 'rocinante' );
    $here   = __( 'This tab', 'rocinante' );
    $tab    = function ( $slug, $field ) {
        return admin_url( 'admin.php?page=roci-theme-settings&tab=' . $slug . '#' . $field );
    };
    $forms  = roci_forms_enabled();
    $bot    = 'none' === roci_antibot_provider() ? '' : roci_antibot()->label();
    $sites  = roci_social_platforms();

    $rows = array(
        'ga4'            => array( __( 'Google Analytics 4', 'rocinante' ), roci_integrations_ga4(), $here, '#roci_ga_id' ),
        'gtm'            => array( __( 'Google Tag Manager', 'rocinante' ), roci_integrations_gtm(), $here, '#roci_gtm_id' ),
        'fb-pixel'       => array( __( 'Facebook Pixel', 'rocinante' ), roci_integrations_fb_pixel(), $here, '#roci_fb_pixel' ),
        'custom-scripts' => array( __( 'Custom scripts', 'rocinante' ), roci_integrations_custom_scripts(), $here, '#roci_custom_head' ),
        /* translators: %s: Cloudflare Turnstile or Google reCAPTCHA v3. */
        'bot-check'      => array( '' !== $bot ? sprintf( __( 'Bot check (%s)', 'rocinante' ), $bot ) : __( 'Bot check', 'rocinante' ), roci_integrations_bot_check(), $config, '', $forms ? roci_integrations_bot_constants() : array() ),
        'smtp'           => array( __( 'Email sending (SMTP)', 'rocinante' ), roci_integrations_smtp(), $config, '', roci_integrations_constants( array( 'ROCI_SMTP_HOST', 'ROCI_SMTP_USER', 'ROCI_SMTP_PASS' ) ) ),
        'mail-webhook'   => array( __( 'Delivery reports (Brevo webhook)', 'rocinante' ), roci_integrations_mail_webhook(), $config, '', roci_integrations_constants( array( 'ROCI_MAIL_WEBHOOK_SECRET' ) ) ),
        'from-address'   => array( __( 'From address', 'rocinante' ), roci_integrations_from_address(), __( 'Mail tab', 'rocinante' ), $tab( 'mail', 'roci_mail_from_email' ) ),
        'form-recipient' => array( __( 'Form notifications to', 'rocinante' ), roci_integrations_form_recipient(), $forms ? roci_integrations_recipient_source() : __( 'Mail tab', 'rocinante' ), $tab( 'mail', 'roci_mail_recipient' ) ),
        'indexnow'       => array( __( 'IndexNow', 'rocinante' ), roci_integrations_indexnow(), roci_integrations_indexnow_source(), function_exists( 'roci_indexnow_screen_url' ) ? roci_indexnow_screen_url() : '' ),
        'google-business' => array( isset( $sites['google_business'] ) ? $sites['google_business'] : __( 'Google Business Profile', 'rocinante' ), roci_integrations_listing( 'google_business' ), __( 'Social tab', 'rocinante' ), $tab( 'social', 'roci_social_google_business' ) ),
        'bing-places'    => array( isset( $sites['bing_places'] ) ? $sites['bing_places'] : __( 'Bing Places for Business', 'rocinante' ), roci_integrations_listing( 'bing_places' ), __( 'Social tab', 'rocinante' ), $tab( 'social', 'roci_social_bing_places' ) ),
        'maps'           => array( __( 'Google Maps', 'rocinante' ), roci_integrations_maps(), __( 'Business tab', 'rocinante' ), $tab( 'business', 'roci_biz_maps' ) ),
    );

    $out = array();
    foreach ( $rows as $id => $row ) {
        $constants  = isset( $row[4] ) ? $row[4] : array();
        $out[ $id ] = array(
            'label'     => $row[0],
            'state'     => $row[1][0],
            'text'      => $row[1][1],
            'source'    => $row[2],
            'constants' => $constants,
            'hint'      => roci_integrations_hint( $constants ),
            'url'       => $row[3],
            'child'     => false,
        );
    }
    if ( 'unused' !== $out['indexnow']['state'] ) {
        $out['indexnow']['hint'] = __( 'Automatic. To use a key of your own, set ROCI_INDEXNOW_KEY in wp-config.php.', 'rocinante' );
    }
    /* translators: 1: a constant's name, 2: a web address. */
    $out['mail-webhook']['hint'] = sprintf( __( 'Add %1$s to wp-config.php, 32 characters or more. Address: %2$s. In Brevo: account name → Integrations → Webhooks → Outbound → Add webhook → Event category: Transactional. Choose token (Bearer) authentication and tick Sent, Delivered, Soft bounce, Hard bounce, Invalid email, Deferred, Complaint (spam), Blocked and Error. Each site needs its own secret and its own webhook.', 'rocinante' ), 'ROCI_MAIL_WEBHOOK_SECRET', roci_mail_webhook_url() );

    return $out + roci_integrations_child_rows();
}

/** (internal) Which setting the form recipient comes from. */
function roci_integrations_recipient_source() {
    $names = array(
        'mail'     => __( 'Mail tab', 'rocinante' ),
        'earlier'  => __( 'An earlier Forms setting (see the Mail tab)', 'rocinante' ),
        'business' => __( 'Business tab, because the Mail tab has none', 'rocinante' ),
        'admin'    => __( 'The site\'s admin email, because the Mail tab has none', 'rocinante' ),
        ''         => __( 'Mail tab', 'rocinante' ),
    );

    return $names[ roci_mail_recipient_source() ];
}

/** (internal) Where the IndexNow key comes from. */
function roci_integrations_indexnow_source() {
    $made = __( 'Made by the site', 'rocinante' );

    if ( ! function_exists( 'roci_indexnow_existing_key' ) ) {
        return $made;
    }

    $key = roci_indexnow_existing_key();
    if ( '' !== $key && defined( 'ROCI_INDEXNOW_KEY' ) && ROCI_INDEXNOW_KEY === $key ) {
        return __( 'wp-config.php', 'rocinante' );
    }

    return '' === $key || get_option( 'roci_indexnow_key', '' ) === $key ? $made : __( 'Child theme', 'rocinante' );
}


// ============================================================
// A CHILD'S ROWS
// ============================================================

/**
 * roci_integrations_child_rows()
 *
 * (internal) The filter's rows, checked, in roci_integrations_status()'s shape.
 *
 * @return array<string, array>
 */
function roci_integrations_child_rows() {
    $given = apply_filters( 'roci_integrations_rows', array() );
    $out   = array();

    foreach ( is_array( $given ) ? $given : array() as $id => $row ) {
        $wrong = roci_integrations_row_error( $id, $row );
        if ( '' !== $wrong ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                // The reason only: a wrong row may hold a key where a name belongs.
                _doing_it_wrong( 'roci_integrations_rows', esc_html( $wrong ), '8.43.0' );
            }
            continue;
        }

        $out[ $id ] = roci_integrations_child_row( $row );
    }

    return $out;
}

/**
 * roci_integrations_row_error()
 *
 * (internal) What is wrong with a child's row, or ''. A constant's name must be
 * capitals with an underscore, so a key passed by mistake is refused, not shown.
 *
 * @param  mixed $id
 * @param  mixed $row
 * @return string
 */
function roci_integrations_row_error( $id, $row ) {
    if ( ! is_string( $id ) || '' === $id || sanitize_key( $id ) !== $id ) {
        return __( 'A row was left out: its id must be lower-case letters, digits, "-" or "_".', 'rocinante' );
    }
    if ( in_array( $id, roci_integrations_ids(), true ) ) {
        /* translators: %s: a row id. */
        return sprintf( __( 'The row "%s" was left out: El Rocinante has a row with that id.', 'rocinante' ), $id );
    }

    $names = is_array( $row ) && isset( $row['constants'] ) ? $row['constants'] : array();
    $ok    = is_array( $row ) && isset( $row['label'] ) && is_string( $row['label'] ) && '' !== trim( $row['label'] )
        && is_array( $names )
        && ( $names || ! empty( $row['no_key'] ) || isset( $row['status'] ) )
        && ( ! isset( $row['status'] ) || is_callable( $row['status'] ) );

    foreach ( $ok ? $names : array() as $name ) {
        $ok = $ok && is_string( $name ) && 1 === preg_match( '/^[A-Z][A-Z0-9]*_[A-Z0-9_]*$/', $name );
    }
    foreach ( array( 'note', 'url' ) as $key ) {
        $ok = $ok && ( ! isset( $row[ $key ] ) || is_string( $row[ $key ] ) );
    }

    /* translators: %s: a row id. */
    return $ok ? '' : sprintf( __( 'The row "%s" was left out: it needs a label, and constant names, no_key or a status callable.', 'rocinante' ), $id );
}

/**
 * roci_integrations_child_row()
 *
 * (internal) One checked row. Whatever its texts say, the value of one of its
 * constants is taken out.
 *
 * @param  array $row
 * @return array
 */
function roci_integrations_child_row( $row ) {
    $constants = roci_integrations_constants( isset( $row['constants'] ) ? array_values( $row['constants'] ) : array() );
    $have      = count( array_filter( $constants ) );
    $text      = '';

    if ( $have === count( $constants ) ) {
        $state = 'set';
        $text  = $constants ? __( 'The key is present.', 'rocinante' ) : ( ! empty( $row['no_key'] ) ? __( 'No key needed.', 'rocinante' ) : '' );
    } elseif ( $have ) {
        $state = 'check';
        $text  = __( 'Only some of its constants are set.', 'rocinante' );
    } else {
        $state = empty( $row['required'] ) ? 'unused' : 'missing';
        $text  = __( 'The key is not set.', 'rocinante' );
    }

    if ( 'set' === $state && isset( $row['status'] ) ) {
        list( $state, $text ) = roci_integrations_child_status( $row['status'] );
    }

    $hide = array();
    foreach ( array_keys( array_filter( $constants ) ) as $name ) {
        $value = constant( $name );
        if ( is_string( $value ) && strlen( trim( $value ) ) > 3 ) {
            $hide[] = trim( $value );
        }
    }
    $clean = function ( $value ) use ( $hide ) {
        return trim( str_replace( $hide, '[hidden]', (string) $value ) );
    };
    $url   = isset( $row['url'] ) ? $row['url'] : '';

    return array(
        'label'     => $clean( $row['label'] ),
        'state'     => $state,
        'text'      => $clean( $text . ' ' . ( isset( $row['note'] ) ? $row['note'] : '' ) ),
        'source'    => $constants ? __( 'wp-config.php', 'rocinante' ) : __( 'Child theme', 'rocinante' ),
        'constants' => $constants,
        'hint'      => roci_integrations_hint( $constants ),
        'url'       => $clean( $url ) === trim( $url ) ? trim( $url ) : '',
        'child'     => true,
    );
}

/**
 * roci_integrations_child_status()
 *
 * (internal) A child's own check: array( state, text ). One that fails, or
 * answers something else, is "Check".
 *
 * @param  callable $status
 * @return array
 */
function roci_integrations_child_status( $status ) {
    try {
        $given = call_user_func( $status );
    } catch ( Throwable $e ) {
        $given = null;
    }

    if ( is_array( $given ) && isset( $given[0] ) && in_array( $given[0], array( 'set', 'missing', 'check', 'unused' ), true ) ) {
        return array( $given[0], isset( $given[1] ) && is_scalar( $given[1] ) ? (string) $given[1] : '' );
    }

    return array( 'check', __( 'Its own check did not give a usable answer.', 'rocinante' ) );
}


// ============================================================
// THE TABLE
// ============================================================

/**
 * roci_integrations_table()
 *
 * Prints the overview. No input and no button: it stands inside the tab's form,
 * where the first button is the one the Enter key presses. "Check now" is a link
 * with a nonce for that reason.
 */
function roci_integrations_table() {
    $marks = array( 'set' => '✓', 'missing' => '✗', 'check' => '!', 'unused' => '—' );
    ?>
    <style>
        .roci-integrations-scroll { overflow-x: auto; }
        .roci-integrations th, .roci-integrations td { vertical-align: top; }
        .roci-integrations p { margin: 4px 0 0; }
        .roci-integrations__state { white-space: nowrap; font-weight: 600; }
        .roci-integrations__mark { display: inline-block; width: 1.2em; }
        .roci-integrations__state--set .roci-integrations__mark { color: #007a1c; }
        .roci-integrations__state--missing .roci-integrations__mark { color: #b32d2e; }
        .roci-integrations__state--check .roci-integrations__mark { color: #9a5500; }
    </style>
    <h2 class="roci-section-title" id="roci-integrations-title"><?php esc_html_e( 'Overview', 'rocinante' ); ?></h2>
    <p class="roci-note" style="margin-bottom:16px;"><?php esc_html_e( 'Every service this site uses, and where each one is set up. Passwords and secret keys are kept in wp-config.php and never shown.', 'rocinante' ); ?></p>
    <div class="roci-integrations-scroll" role="region" aria-labelledby="roci-integrations-title" tabindex="0">
    <table class="widefat striped roci-integrations">
        <thead><tr>
            <th scope="col"><?php esc_html_e( 'Integration', 'rocinante' ); ?></th>
            <th scope="col"><?php esc_html_e( 'Status', 'rocinante' ); ?></th>
            <th scope="col"><?php esc_html_e( 'Where it\'s set', 'rocinante' ); ?></th>
            <th scope="col"><?php esc_html_e( 'Details', 'rocinante' ); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ( roci_integrations_status() as $id => $row ) : ?>
            <tr id="roci-integration-<?php echo esc_attr( $id ); ?>">
                <th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
                <td class="roci-integrations__state roci-integrations__state--<?php echo esc_attr( $row['state'] ); ?>"><span class="roci-integrations__mark" aria-hidden="true"><?php echo esc_html( $marks[ $row['state'] ] ); ?></span> <?php echo esc_html( roci_integrations_state_label( $row['state'] ) ); ?></td>
                <td><?php echo esc_html( $row['source'] ); ?></td>
                <td>
                    <?php echo esc_html( $row['text'] ); ?>
                    <?php foreach ( $row['constants'] as $name => $has ) : ?>
                        <p><span aria-hidden="true"><?php echo $has ? '✓' : '✗'; ?></span> <code><?php echo esc_html( $name ); ?></code> <?php echo $has ? esc_html__( 'set', 'rocinante' ) : esc_html__( 'not set', 'rocinante' ); ?></p>
                    <?php endforeach; ?>
                    <?php if ( '' !== $row['hint'] ) : ?>
                        <p><?php echo esc_html( $row['hint'] ); ?></p>
                    <?php endif; ?>
                    <?php roci_integrations_row_links( $id, $row ); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php
}

/**
 * roci_integrations_row_links()
 *
 * (internal) "Set up →" and, where there is one, the way to test the service.
 *
 * @param string $id
 * @param array  $row
 */
function roci_integrations_row_links( $id, $row ) {
    if ( 'indexnow' === $id && 'unused' !== $row['state'] && function_exists( 'roci_indexnow_check_url' ) ) {
        $last = roci_indexnow_last_check();
        ?>
        <p id="roci-indexnow-check" tabindex="-1"><?php echo esc_html( roci_indexnow_last_check_text( $last ) ); ?></p>
        <?php if ( roci_indexnow_can_check() ) : ?>
            <p><a class="button button-small" href="<?php echo esc_url( roci_indexnow_check_url() ); ?>"><?php esc_html_e( 'Check now', 'rocinante' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(the IndexNow key file)', 'rocinante' ); ?></span></a></p>
        <?php endif;
    }
    if ( 'smtp' === $id && 'set' === $row['state'] ) {
        ?>
        <p><a href="<?php echo esc_url( admin_url( 'admin.php?page=roci-theme-settings&tab=mail#roci_mail_test_to' ) ); ?>"><?php esc_html_e( 'Send a test email', 'rocinante' ); ?> <span aria-hidden="true">→</span></a></p>
        <?php
    }
    if ( 'bot-check' === $id && 'set' === $row['state'] && function_exists( 'roci_forms_tab_url' ) ) {
        ?>
        <p><a href="<?php echo esc_url( roci_forms_tab_url() ); ?>"><?php esc_html_e( 'See your forms; send one from the site to test it', 'rocinante' ); ?> <span aria-hidden="true">→</span></a></p>
        <?php
    }
    if ( '' !== $row['url'] ) {
        ?>
        <p><a href="<?php echo esc_url( $row['url'] ); ?>"><?php esc_html_e( 'Set up', 'rocinante' ); ?><span class="screen-reader-text"> <?php echo esc_html( $row['label'] ); ?></span> <span aria-hidden="true">→</span></a></p>
        <?php
    }
}
