<?php
/**
 * Systems Check — which parent features are on, half set up, or off
 *
 * One list, roci_systems(), shown in three places, grouped by deck:
 *   Site Health → Info   its own "Systems Check" section
 *   the Dashboard        one line in the El Rocinante block, linking there
 *   wp roci systems      a list, or --format=json with code keys and states
 *
 * STATES  ready      on, and everything it needs is there
 *         attention  on, but something is missing or wrong
 *         off        not switched on (not a fault)
 * Always shown as a word, with a coloured dot beside it for the eye only. Maintenance mode is the other way round: on is
 * "attention". A row whose sub-line needs attention needs it too.
 *
 * RULES FOR A ROW
 *   - the flag first, then the module's own check behind function_exists(): a
 *     module's functions exist only with its flag;
 *   - no web request, so the Dashboard stays fast;
 *   - NEVER a value from wp-config.php or a settings field that is a key, a
 *     login, an ID or an address: "present" or "missing", nothing else;
 *   - what the parent cannot see (whether a child prints the top bar) is said,
 *     not guessed.
 *
 * NOT IN IT, by the owner's decision (2026-12-22): the loader, the language
 * links and the tour layout.
 *
 * 1.1.0 (8.36.1) — grouped by deck, a light beside each state. Site Health
 * escapes every label and value, so its API holds plain deck rows and
 * roci_systems_site_health_script() makes them headings and adds the lights.
 * wp roci systems prints a deck line before each group instead of a table.
 *
 * 1.2.0 (8.37.0) — the Forms row: where the forms are made, and what is missing in
 * one (an address, a required email field, an auto-reply's text).
 *
 * 1.2.1 (8.38.2) — the Forms row counts imported forms that are not published yet.
 *
 * 1.2.2 (8.38.3) — wording only: a form whose id the theme's code has is "not in use".
 *
 * 1.2.3 (8.38.4) — and that it is waiting to take over: the check before a form is
 * removed from code.
 *
 * 1.3.0 (8.39.0) — a form with a field rule that cannot be used needs attention, and
 * an email field with a rule is not a required one.
 *
 * 1.4.0 (8.43.0) — Mail, spam protection, IndexNow and Integrations read
 * integrations.php, as the Integrations tab does. No SMTP while forms are on needs
 * attention; so do a Pixel ID that is not digits, a tag loaded twice, a key file
 * that "Check now" could not read, and a child's row with something missing.
 *
 * 1.5.0 (8.44.0) — Mail failures counts every problem in the mail log; it stops
 * needing attention once all are marked as seen.
 *
 * 1.5.1 (8.44.1) — its text covers bounces, blocks and spam complaints.
 *
 * 1.5.2 (8.46.3) — the Pre-flight row names a waiting update the same way on every
 * screen (roci_version_status_parent()), and says when the latest version is not
 * known yet, which is not a fault.
 *
 * 1.5.3 (8.46.4) — the Pre-flight row's words are the Dashboard's and WP-CLI's.
 *
 * File:    inc/systems/systems.php
 * Version: 1.5.3
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// THE ROWS
// ============================================================

/**
 * roci_systems()
 *
 * Every feature, in deck order. 'sub' holds the same shape without 'sub'.
 *
 * @return array[] Each: key, deck, ship, plain, state, text, sub.
 */
function roci_systems() {
    $names = roci_display_names();
    $rows  = array();

    foreach ( array(
        'catch-up', 'topbar',
        'forms', 'mail', 'antispam', 'integrations',
        'seo', 'indexnow', 'redirects', 'hardening',
        'popups', 'dark-mode', 'text-size', 'directions', 'icons', 'footer-credit',
        'folders',
        'insights',
        'maintenance', 'standby',
    ) as $key ) {
        $row = call_user_func( 'roci_systems_' . str_replace( '-', '_', $key ) );
        $sub = array();

        foreach ( isset( $row[2] ) ? $row[2] : array() as $id => $line ) {
            $name  = isset( $names[ $id ] ) ? $names[ $id ] : array( 'ship' => '', 'plain' => '' );
            $sub[] = array(
                'key'   => $id,
                'ship'  => $name['ship'],
                'plain' => isset( $line[2] ) ? $line[2] : $name['plain'],
                'state' => $line[0],
                'text'  => $line[1],
            );
        }

        $states = wp_list_pluck( $sub, 'state' );
        $state  = $row[0];
        if ( '' === $state ) { // Made of its sub-lines only.
            $state = in_array( 'ready', $states, true ) ? 'ready' : 'off';
        }
        if ( in_array( 'attention', $states, true ) ) {
            $state = 'attention';
        }

        $rows[] = array(
            'key'   => $key,
            'deck'  => $names[ $key ]['deck'],
            'ship'  => $names[ $key ]['ship'],
            'plain' => $names[ $key ]['plain'],
            'state' => $state,
            'text'  => $row[1],
            'sub'   => $sub,
        );
    }

    return $rows;
}

/**
 * roci_systems_result()
 *
 * (internal) A row from what is wrong with it: attention with the problems, or
 * ready with $ready.
 *
 * @param  string[] $problems
 * @param  string   $ready
 * @param  array    $sub
 * @return array
 */
function roci_systems_result( $problems, $ready, $sub = array() ) {
    return array( $problems ? 'attention' : 'ready', $problems ? implode( ' ', $problems ) : $ready, $sub );
}

/** (internal) The line for a feature whose flag is not declared. */
function roci_systems_flag_off() {
    return array( 'off', __( 'The child theme has not switched it on.', 'rocinante' ) );
}

/** (internal) The line for a feature the parent cannot see on the page. */
function roci_systems_placed( $flag = '' ) {
    if ( '' !== $flag && ! current_theme_supports( $flag ) ) {
        return roci_systems_flag_off();
    }

    return array( 'ready', __( 'On; shown where the child theme places it.', 'rocinante' ) );
}

/** (internal) "present" or "missing", never the value. */
function roci_systems_present( $value ) {
    return '' !== trim( (string) $value ) ? __( 'present', 'rocinante' ) : __( 'missing', 'rocinante' );
}

// ------------------------------------------------------------------ Bridge ---

/** (internal) Catch-up, versions, Meta Box. */
function roci_systems_catch_up() {
    require_once get_template_directory() . '/inc/version-status.php'; // Admin-only otherwise.

    $status   = roci_catch_up_status();
    $summary  = roci_catch_up_summary( $status ) . '.';
    $parent   = roci_version_status_parent();
    $missing  = roci_requirements_missing();
    $problems = array();

    if ( $missing ) {
        /* translators: %s: plugin names. */
        $problems[] = sprintf( __( 'Missing: %s.', 'rocinante' ), implode( ', ', $missing ) );
    }
    if ( ! roci_catch_up_ready( $status ) ) {
        $problems[] = $summary;
    }
    if ( $parent['update'] ) {
        /* translators: %s: version number. */
        $problems[] = sprintf( __( 'Update available, %s.', 'rocinante' ), $parent['latest'] );
    }

    $row = roci_systems_result( $problems, $summary );
    if ( '' === $parent['latest'] ) { // Information: nothing is wrong yet.
        $row[1] .= ' ' . __( 'Latest version not checked yet.', 'rocinante' );
    }

    return $row;
}

/** (internal) */
function roci_systems_topbar() {
    return roci_systems_placed( 'roci-topbar' );
}

// ------------------------------------------------------------------- Comms ---

/**
 * roci_systems_forms()
 *
 * (internal) What needs attention first, then the information. Counts only: never
 * an address.
 */
function roci_systems_forms() {
    if ( ! roci_forms_enabled() ) {
        return roci_systems_flag_off();
    }

    $forms = roci_get_forms();
    $lost  = 0;
    $mute  = 0;
    $empty = 0;
    $rules = 0;
    foreach ( $forms as $form ) {
        $email  = isset( $form['roles']['email'] ) ? $form['fields'][ $form['roles']['email'] ] : null;
        $lost  += roci_form_recipients( $form ) ? 0 : 1;
        $mute  += $email && roci_forms_always_required( $email ) ? 0 : 1;
        $rules += array_filter( array_column( $form['fields'], 'rule_broken' ) ) ? 1 : 0;
        $empty += roci_forms_empty_replies( $form, $form['autoreply_variants'] ) ? 1 : 0;
    }

    $problems = array();
    if ( ! $forms ) {
        $problems[] = __( 'On, but no form is set up.', 'rocinante' );
    }
    if ( $lost ) {
        /* translators: %d: number of forms. */
        $problems[] = sprintf( _n( '%d form has no valid address to send to.', '%d forms have no valid address to send to.', $lost, 'rocinante' ), $lost );
    }
    if ( $mute ) {
        /* translators: %d: number of forms. */
        $problems[] = sprintf( _n( '%d form has no required email field, so a reply may not reach the visitor.', '%d forms have no required email field, so a reply may not reach the visitor.', $mute, 'rocinante' ), $mute );
    }
    if ( $empty ) {
        /* translators: %d: number of forms. */
        $problems[] = sprintf( _n( '%d form has its auto-reply on without a subject or a text, so it is not sent.', '%d forms have their auto-reply on without a subject or a text, so it is not sent.', $empty, 'rocinante' ), $empty );
    }
    if ( $rules ) {
        /* translators: %d: number of forms. */
        $problems[] = sprintf( _n( '%d form has a field with a rule that can\'t be used, so the field is always shown, and optional.', '%d forms have a field with a rule that can\'t be used, so the field is always shown, and optional.', $rules, 'rocinante' ), $rules );
    }

    /* translators: %d: number of forms. */
    $row     = roci_systems_result( $problems, sprintf( _n( '%d form.', '%d forms.', count( $forms ), 'rocinante' ), count( $forms ) ) );
    $row[1] .= ' ' . implode( ' ', roci_systems_forms_info( $forms ) );

    return $row;
}

/**
 * roci_systems_forms_info()
 *
 * (internal) What the Forms row adds for information: none of it is a fault.
 *
 * @param  array $forms roci_get_forms().
 * @return string[]
 */
function roci_systems_forms_info( $forms ) {
    $made    = array( 'code' => 0, 'admin' => 0 );
    $default = 0;
    $drafts  = 0;
    $waiting = 0;
    $from_gf = 0;
    $quiet   = 0;
    $stats   = roci_forms_entry_stats();
    $since   = time() - 90 * DAY_IN_SECONDS;
    $keeps   = roci_forms_retention_days(); // Deleted sooner, a submission proves nothing.

    foreach ( roci_forms_admin_posts( array( 'publish', 'draft' ) ) as $post ) {
        $definition = roci_form_definition( $post->ID );
        if ( $definition ) {
            $drafts  += 'draft' === $post->post_status ? 1 : 0;
            $from_gf += 'draft' === $post->post_status && empty( $definition['live'] ) && get_post_meta( $post->ID, ROCI_FORM_GF_META, true ) ? 1 : 0;
            $waiting += 'publish' === $post->post_status && roci_form_in_code( $definition['id'] ) ? 1 : 0;
        }
    }
    foreach ( $forms as $id => $form ) {
        $made[ $form['origin'] ]++;
        $default += '' === $form['recipient'] ? 1 : 0;
        $new      = $form['post_id'] && (int) get_post_time( 'U', true, $form['post_id'] ) > $since;
        $quiet   += $new || ( isset( $stats[ $id ] ) && $stats[ $id ]['last'] > $since ) ? 0 : 1;
    }

    /* translators: 1: forms in code, 2: forms made in wp-admin, 3: drafts. */
    $lines = array( sprintf( __( 'In code: %1$d. Made under Forms: %2$d live, %3$d draft.', 'rocinante' ), $made['code'], $made['admin'], $drafts ) );
    if ( $from_gf ) {
        /* translators: %d: number of forms. */
        $lines[] = sprintf( _n( '%d form imported from Gravity Forms is a draft, not published yet.', '%d forms imported from Gravity Forms are drafts, not published yet.', $from_gf, 'rocinante' ), $from_gf );
    }
    if ( $default ) {
        /* translators: %d: number of forms. */
        $lines[] = sprintf( _n( '%d form sends to the site\'s default address.', '%d forms send to the site\'s default address.', $default, 'rocinante' ), $default );
    }
    if ( $waiting ) {
        /* translators: %d: number of forms. */
        $lines[] = sprintf( _n( '%d form made under Forms is not in use, waiting to take over: the theme\'s code has a form with its id.', '%d forms made under Forms are not in use, waiting to take over: the theme\'s code has forms with their ids.', $waiting, 'rocinante' ), $waiting );
    }
    if ( $quiet && ( ! $keeps || $keeps >= 90 ) ) {
        /* translators: %d: number of forms. */
        $lines[] = sprintf( _n( '%d form had no submission in 90 days.', '%d forms had no submission in 90 days.', $quiet, 'rocinante' ), $quiet );
    }

    return $lines;
}

/** (internal) SMTP and the From address, with the failure log as a sub-line. */
function roci_systems_mail() {
    $failures = roci_mail_failures_count();
    $sub      = array( 'mail-failures' => array( 'ready', __( 'No recent failures.', 'rocinante' ) ) );

    if ( $failures ) {
        /* translators: %d: number of messages. */
        $text = sprintf( _n( '%d message was not sent, did not arrive or was marked as spam recently.', '%d messages were not sent, did not arrive or were marked as spam recently.', $failures, 'rocinante' ), $failures );

        // 1.5.0: all of them are counted; once every one is marked as seen they are not a fault.
        $sub['mail-failures'] = roci_mail_failures_count( roci_mail_failures_cleared() )
            ? array( 'attention', $text )
            : array( 'ready', $text . ' ' . __( 'All marked as seen.', 'rocinante' ) );
    }

    $smtp = roci_integrations_smtp();
    if ( 'set' !== $smtp[0] ) {
        return array( roci_integrations_systems_state( $smtp[0] ), $smtp[1], $sub );
    }

    $from = roci_integrations_from_address();

    return roci_systems_result(
        'missing' === $from[0] ? array( $from[1] ) : array(),
        __( 'SMTP is set up, with a From email.', 'rocinante' ),
        $sub
    );
}

/** (internal) Bot check, the built-in checks, Akismet. */
function roci_systems_antispam() {
    if ( ! roci_forms_enabled() ) {
        /* translators: %s: the forms feature's name. */
        return array( 'off', sprintf( __( 'Needs %s.', 'rocinante' ), roci_display_name( 'forms' ) ) );
    }

    $built_in = __( 'Honeypot, rate limit and content checks are on.', 'rocinante' );
    $akismet  = roci_forms_akismet_available() ? __( 'Akismet is on.', 'rocinante' ) : __( 'Akismet is not used.', 'rocinante' );
    $bot      = roci_integrations_bot_check();

    if ( 'unused' === $bot[0] ) { // By choice: not a fault, and the rest is on.
        return array( 'ready', $built_in . ' ' . $bot[1] . ' ' . $akismet );
    }

    return array( roci_integrations_systems_state( $bot[0] ), $bot[1] . ' ' . $built_in . ' ' . $akismet );
}

/** (internal) The IDs on the Integrations tab, its scripts, and a child's rows. */
function roci_systems_integrations() {
    $states  = array();
    $parts   = array();
    $scripts = roci_integrations_custom_scripts();

    foreach ( array( 'ga4' => 'GA4', 'gtm' => 'GTM' ) as $id => $name ) {
        $states[] = roci_integrations_id_state( $id );
        $say      = array( 'set' => __( 'valid', 'rocinante' ), 'check' => __( 'not valid', 'rocinante' ), 'unused' => __( 'missing', 'rocinante' ) );

        /* translators: 1: GA4 or GTM, 2: valid, not valid or missing. */
        $parts[] = sprintf( __( '%1$s ID: %2$s.', 'rocinante' ), $name, $say[ end( $states ) ] );
    }

    $pixel    = roci_integrations_id_state( 'fb-pixel' );
    $states[] = $pixel;
    /* translators: %s: present, missing or not digits only. */
    $parts[]  = sprintf( __( 'Facebook Pixel ID: %s.', 'rocinante' ), 'check' === $pixel ? __( 'not digits only', 'rocinante' ) : roci_systems_present( 'set' === $pixel ? '1' : '' ) );

    if ( 'check' === $scripts[0] ) {
        $states[] = 'check';
        $parts[]  = $scripts[1];
    }
    foreach ( roci_integrations_child_rows() as $row ) {
        $states[] = $row['state'];
        /* translators: 1: a service's name, 2: Set, Missing, Check or Not used. */
        $parts[]  = sprintf( __( '%1$s: %2$s.', 'rocinante' ), $row['label'], roci_integrations_state_label( $row['state'] ) );
    }

    $bad = array_intersect( array( 'missing', 'check' ), $states );

    return array( $bad ? 'attention' : ( in_array( 'set', $states, true ) ? 'ready' : 'off' ), implode( ' ', $parts ) );
}

// ------------------------------------------------------------- Engine Room ---

/** (internal) SEO meta and schema, with llms.txt as a sub-line. */
function roci_systems_seo() {
    $public   = (bool) get_option( 'blog_public' );
    $problems = array();

    if ( ! $public ) {
        $problems[] = __( 'Search engines are asked not to index this site (Settings → Reading).', 'rocinante' );
    }
    if ( roci_seo_plugin_active() ) {
        $problems[] = __( 'An SEO plugin is active, so El Rocinante\'s SEO output is off.', 'rocinante' );
    }
    if ( '' === trim( (string) roci_setting( 'business', 'name' ) ) ) {
        $problems[] = __( 'No business name in Theme Settings → Business, so there is no business schema.', 'rocinante' );
    }

    if ( '1' !== (string) roci_setting( 'seo', 'llms_enabled', '' ) ) {
        $llms = array( 'off', __( 'Switched off in Theme Settings → SEO.', 'rocinante' ) );
    } elseif ( ! roci_llms_txt_enabled() ) {
        $llms = array( 'attention', __( 'On, but not served while the site is hidden from search engines.', 'rocinante' ) );
    } else {
        $llms = array( 'ready', __( 'Served at /llms.txt.', 'rocinante' ) );
    }
    $llms[] = 'llms.txt';

    return roci_systems_result( $problems, __( 'Meta tags and schema are printed.', 'rocinante' ), array( 'llms-txt' => $llms ) );
}

/** (internal) */
function roci_systems_indexnow() {
    $status = roci_integrations_indexnow();

    return array( roci_integrations_systems_state( $status[0] ), $status[1] );
}

/** (internal) Sub-lines only: the redirect rules and the canonical redirect. */
function roci_systems_redirects() {
    if ( current_theme_supports( 'roci-404-log' ) && function_exists( 'roci_redirects' ) ) {
        $count = count( roci_redirects() );
        /* translators: %d: number of redirects. */
        $rules = array( 'ready', sprintf( _n( '%d redirect.', '%d redirects.', $count, 'rocinante' ), $count ) );
    } else {
        $rules = array( 'off', __( 'Needs the 404 log.', 'rocinante' ) );
    }

    return array( '', __( 'Sends old addresses to the right page.', 'rocinante' ), array(
        'redirect-rules'     => array( $rules[0], $rules[1], __( 'Redirect rules', 'rocinante' ) ),
        'canonical-redirect' => array( 'ready', __( 'Always on; acts only when the child theme changes post addresses.', 'rocinante' ), __( 'One address per post', 'rocinante' ) ),
    ) );
}

/** (internal) */
function roci_systems_hardening() {
    $headers = ! ( defined( 'ROCI_SECURITY_HEADERS' ) && ! ROCI_SECURITY_HEADERS ) && array_filter( (array) roci_security_headers() );
    $lock    = true !== apply_filters( 'roci_allow_file_edit', false );
    $text    = ( $headers ? __( 'Security headers: on.', 'rocinante' ) : __( 'Security headers: switched off.', 'rocinante' ) )
        . ' ' . ( $lock ? __( 'File editor lock: on.', 'rocinante' ) : __( 'File editor lock: switched off.', 'rocinante' ) );

    return array( $headers && $lock ? 'ready' : ( $headers || $lock ? 'attention' : 'off' ), $text );
}

// ----------------------------------------------------------- Crew Quarters ---

/** (internal) */
function roci_systems_popups() {
    if ( ! current_theme_supports( 'roci-popups' ) || ! function_exists( 'roci_popups_list' ) ) {
        return roci_systems_flag_off();
    }

    $count    = count( roci_popups_list() );
    $problems = array();
    if ( ! $count ) {
        $problems[] = __( 'On, but no popup is published.', 'rocinante' );
    }
    if ( roci_popup_maker_active() ) {
        $problems[] = __( 'Popup Maker is still active.', 'rocinante' );
    }

    /* translators: %d: number of popups. */
    return roci_systems_result( $problems, sprintf( _n( '%d popup.', '%d popups.', $count, 'rocinante' ), $count ) );
}

/** (internal) */
function roci_systems_dark_mode() {
    if ( current_theme_supports( 'roci-dark-mode' ) && function_exists( 'roci_color_mode' ) && 'off' === roci_color_mode() ) {
        return array( 'off', __( 'Switched off in Theme Settings → Design.', 'rocinante' ) );
    }

    return roci_systems_placed( 'roci-dark-mode' );
}

/** (internal) */
function roci_systems_text_size() {
    return roci_systems_placed( 'roci-text-size' );
}

/** (internal) */
function roci_systems_directions() {
    return '' !== roci_directions_url()
        ? array( 'ready', __( 'Address available.', 'rocinante' ) )
        : array( 'off', __( 'No address in Theme Settings → Business.', 'rocinante' ) );
}

/** (internal) */
function roci_systems_icons() {
    return roci_systems_placed();
}

/** (internal) */
function roci_systems_footer_credit() {
    $credit  = (string) roci_setting( 'footer', 'credit', 'none' );
    $options = roci_footer_credit_options();

    return 'none' !== $credit && isset( $options[ $credit ] )
        ? array( 'ready', $options[ $credit ] . '.' )
        : array( 'off', __( 'Set to None in Theme Settings → Footer.', 'rocinante' ) );
}

// ------------------------------------------- Cargo Hold, Sensor Deck, Dock ---

/** (internal) */
function roci_systems_folders() {
    return array( 'ready', __( 'Always on.', 'rocinante' ) );
}

/** (internal) Sub-lines only: visitor stats, the 404 log, form events. */
function roci_systems_insights() {
    $off    = roci_systems_flag_off();
    $tables = array( 'attention', __( 'On, but its database table is missing. Open any wp-admin screen to create it.', 'rocinante' ) );

    $stats  = $off;
    $log    = $off;
    $events = $off;

    if ( current_theme_supports( 'roci-stats' ) && function_exists( 'roci_stats_ready' ) ) {
        $stats = roci_stats_ready() ? array( 'ready', __( 'Counting visits.', 'rocinante' ) ) : $tables;
    }
    if ( current_theme_supports( 'roci-404-log' ) && function_exists( 'roci_insights_404_ready' ) ) {
        $log = roci_insights_404_ready() ? array( 'ready', __( 'Recording pages that were not found.', 'rocinante' ) ) : $tables;
    }
    if ( current_theme_supports( 'roci-form-events' ) && function_exists( 'roci_form_events_target' ) ) {
        $events = '' !== roci_form_events_target() ? array( 'ready', __( 'Sent to the Google tag.', 'rocinante' ) ) : array( 'attention', __( 'On, but there is no valid GA4 or GTM ID to send to.', 'rocinante' ) );
    }

    return array( '', __( 'What visitors do on the site.', 'rocinante' ), array(
        'stats'       => array( $stats[0], $stats[1], __( 'Visitor stats', 'rocinante' ) ),
        '404-log'     => array( $log[0], $log[1], __( '404 log', 'rocinante' ) ),
        'form-events' => array( $events[0], $events[1], __( 'Form events', 'rocinante' ) ),
    ) );
}

/** (internal) On is the state that needs attention. */
function roci_systems_maintenance() {
    return roci_maintenance_mode_on()
        ? array( 'attention', __( 'On: visitors see the "back soon" page.', 'rocinante' ) )
        : array( 'off', __( 'The site is open.', 'rocinante' ) );
}

/** (internal) */
function roci_systems_standby() {
    $wrong = array();
    foreach ( roci_standby_status() as $row ) {
        if ( 'ok' !== $row['state'] ) {
            $wrong[] = $row['label'];
        }
    }

    if ( ! wp_get_theme( 'roci-standby' )->exists() ) {
        return array( 'off', __( 'roci-standby is not installed.', 'rocinante' ) );
    }

    return $wrong
        /* translators: %s: the parts that need a look. */
        ? array( 'attention', sprintf( __( 'Check in Theme Settings → Maintenance: %s.', 'rocinante' ), implode( ', ', $wrong ) ) )
        : array( 'ready', __( 'Installed and set as the fallback.', 'rocinante' ) );
}


// ============================================================
// SHOWING THEM
// ============================================================

/**
 * roci_systems_state_label()
 *
 * @param  string $state
 * @return string
 */
function roci_systems_state_label( $state ) {
    $labels = array(
        'ready'     => __( 'Ready', 'rocinante' ),
        'attention' => __( 'Needs attention', 'rocinante' ),
        'off'       => __( 'Off', 'rocinante' ),
    );

    return isset( $labels[ $state ] ) ? $labels[ $state ] : (string) $state;
}

/**
 * roci_systems_decks()
 *
 * (internal) The rows by deck, both in the order they come. Rows without a deck
 * (plain names) are first, under ''.
 *
 * @param  array[] $rows
 * @return array<string, array[]>
 */
function roci_systems_decks( $rows ) {
    $decks = array( '' => array() );

    foreach ( $rows as $row ) {
        $decks[ $row['deck'] ][] = $row;
    }

    return array_filter( $decks );
}

/**
 * roci_systems_light()
 *
 * (internal) The dot before a state word. The word says it; the dot is hidden
 * from screen readers. A character, not a background, so forced colours keep it.
 *
 * @param  string $state
 * @return string HTML.
 */
function roci_systems_light( $state ) {
    return '<span class="roci-light roci-light--' . esc_attr( $state ) . '" aria-hidden="true">●</span> ';
}

/**
 * roci_systems_light_css()
 *
 * (internal) The dots' colours under one selector: at least 3:1 on the admin's
 * white, #f6f7f7 (striped rows) and #f0f0f1.
 *
 * @param  string $scope
 * @return string
 */
function roci_systems_light_css( $scope ) {
    return $scope . ' .roci-light--ready{color:#008a20}'
        . $scope . ' .roci-light--attention{color:#b26200}'
        . $scope . ' .roci-light--off{color:#787c82}';
}

/**
 * roci_systems_name()
 *
 * (internal) "Airlock (Popups)", or "Popups" without a ship name.
 *
 * @param  array $row A row or a sub-line.
 * @return string
 */
function roci_systems_name( $row ) {
    /* translators: 1: a feature's ship name, 2: its plain name. */
    return '' !== $row['ship'] ? sprintf( __( '%1$s (%2$s)', 'rocinante' ), $row['ship'], $row['plain'] ) : $row['plain'];
}

/**
 * roci_systems_summary()
 *
 * "14 ready · 2 need attention · 4 off". Sub-lines are not counted.
 *
 * @param  array[] $rows
 * @param  bool    $lights True: HTML, with a light before each number.
 * @return string Escape it on output when $lights is false.
 */
function roci_systems_summary( $rows, $lights = false ) {
    $n = array_count_values( wp_list_pluck( $rows, 'state' ) ) + array( 'ready' => 0, 'attention' => 0, 'off' => 0 );

    $parts = array(
        /* translators: %d: number of features. */
        'ready'     => sprintf( __( '%d ready', 'rocinante' ), $n['ready'] ),
        /* translators: %d: number of features. */
        'attention' => sprintf( _n( '%d needs attention', '%d need attention', $n['attention'], 'rocinante' ), $n['attention'] ),
        /* translators: %d: number of features. */
        'off'       => sprintf( __( '%d off', 'rocinante' ), $n['off'] ),
    );

    if ( $lights ) {
        foreach ( $parts as $state => $text ) {
            $parts[ $state ] = roci_systems_light( $state ) . esc_html( $text );
        }
    }

    return implode( ' · ', $parts );
}

/**
 * roci_systems_url()
 *
 * The section in Site Health → Info. Its #fragment is opened by
 * roci_systems_site_health_script(): core prints the sections closed.
 *
 * @return string
 */
function roci_systems_url() {
    return admin_url( 'site-health.php?tab=debug#health-check-accordion-block-roci-systems' );
}

/**
 * roci_systems_debug_information()
 *
 * On debug_information: the Systems Check section of Site Health → Info, after
 * the El Rocinante one. 'debug' is what "Copy site info" copies; the deck rows
 * are 'private', so they show on the screen and stay out of the copy.
 *
 * @param  array $info
 * @return array
 */
function roci_systems_debug_information( $info ) {
    $rows   = roci_systems();
    $fields = array();
    $lines  = array(); // What each table row is, for the script.

    foreach ( roci_systems_decks( $rows ) as $deck => $group ) {
        if ( '' !== $deck ) {
            $fields[ 'deck_' . $group[0]['key'] ] = array( 'label' => $deck, 'value' => '', 'private' => true );
            $lines[]                              = 'deck';
        }

        foreach ( $group as $row ) {
            $fields[ $row['key'] ] = roci_systems_debug_field( $row );
            $lines[]               = $row['state'];

            foreach ( $row['sub'] as $sub ) {
                $fields[ $row['key'] . '_' . $sub['key'] ] = roci_systems_debug_field( $sub, '— ' );
                $lines[]                                   = 'sub ' . $sub['state'];
            }
        }
    }

    $info['roci-systems'] = array(
        'label'       => roci_display_name( 'systems' ),
        'description' => esc_html( __( 'Which El Rocinante features are on, which need setting up, and which are off.', 'rocinante' ) . ' ' . roci_systems_summary( $rows ) . '.' ),
        'fields'      => $fields,
    );
    $GLOBALS['roci_systems_lines'] = $lines;

    return $info;
}
add_filter( 'debug_information', 'roci_systems_debug_information', 30 );

/**
 * roci_systems_debug_field()
 *
 * (internal) One Site Health field.
 *
 * @param  array  $row    A row or a sub-line.
 * @param  string $before Printed before the name.
 * @return array
 */
function roci_systems_debug_field( $row, $before = '' ) {
    return array(
        'label' => $before . roci_systems_name( $row ),
        /* translators: 1: Ready, Needs attention or Off, 2: one line of detail. */
        'value' => sprintf( __( '%1$s — %2$s', 'rocinante' ), roci_systems_state_label( $row['state'] ), $row['text'] ),
        'debug' => $row['state'] . ': ' . $row['text'],
    );
}

/**
 * roci_systems_site_health_css()
 *
 * On Site Health's head, for this section only.
 */
function roci_systems_site_health_css() {
    $scope = '#health-check-accordion-block-roci-systems';

    echo '<style id="roci-systems-css">' . roci_systems_light_css( $scope ) // Constant strings.
        . $scope . ' h4{margin:12px 0 0;font-size:14px}'
        . $scope . ' .roci-systems-sub>:first-child{padding-left:32px}'
        . '</style>' . "\n";
}
add_action( 'admin_head-site-health.php', 'roci_systems_site_health_css' );

/**
 * roci_systems_site_health_script()
 *
 * On Site Health's footer, once the section has been printed: the deck rows
 * become headings, sub-lines are indented, each state gets its light, and the
 * section opens when the Dashboard links to it. If another plugin has added or
 * removed rows, the section keeps core's plain table. Core opens the sections
 * with JavaScript too, so nobody sees this one without it.
 */
function roci_systems_site_health_script() {
    if ( empty( $GLOBALS['roci_systems_lines'] ) ) {
        return;
    }
    ?>
    <script>
    ( function ( lines ) {
        var id = 'health-check-accordion-block-roci-systems';
        var panel = document.getElementById( id );
        var rows = panel ? panel.querySelectorAll( 'tbody > tr' ) : [];

        if ( rows.length === lines.length ) {
            lines.forEach( function ( line, i ) {
                var row = rows[ i ], cell, part;

                if ( 'deck' === line ) {
                    cell = document.createElement( 'td' );
                    cell.colSpan = 2;
                    part = cell.appendChild( document.createElement( 'h4' ) );
                    part.textContent = row.cells[ 0 ].textContent;
                    row.replaceChildren( cell );
                    return;
                }
                if ( 0 === line.indexOf( 'sub ' ) ) {
                    row.className = 'roci-systems-sub';
                }
                part = document.createElement( 'span' );
                part.className = 'roci-light roci-light--' + line.replace( 'sub ', '' );
                part.setAttribute( 'aria-hidden', 'true' );
                part.textContent = '●';
                row.cells[ 1 ].prepend( part, ' ' );
            } );
        }

        window.addEventListener( 'load', function () {
            var button = '#' + id === window.location.hash && document.querySelector( '[aria-controls="' + id + '"]' );
            if ( button ) {
                if ( 'true' !== button.getAttribute( 'aria-expanded' ) ) {
                    button.click();
                }
                button.focus();
                button.scrollIntoView( { block: 'center' } );
            }
        } );
    } )( <?php echo wp_json_encode( $GLOBALS['roci_systems_lines'] ); ?> );
    </script>
    <?php
}
add_action( 'admin_print_footer_scripts-site-health.php', 'roci_systems_site_health_script' );

/**
 * roci_systems_cli_lines()
 *
 * (internal) What `wp roci systems` prints: a line per deck, then
 * "● Airlock (Popups) — Ready — 1 popup.", sub-lines indented under their row.
 *
 * @param  array[] $rows
 * @param  bool    $color Colour the dot and the state.
 * @return string[]
 */
function roci_systems_cli_lines( $rows, $color ) {
    $paint = function ( $text, $state ) use ( $color ) {
        $codes = array( 'ready' => '%G', 'attention' => '%Y', 'off' => '%w' );

        // Fixed strings only: a "%" in a row's own text must not be read as a code.
        return $color ? WP_CLI::colorize( $codes[ $state ] . str_replace( '%', '%%', $text ) . '%n' ) : $text;
    };
    $line  = function ( $row, $indent ) use ( $paint ) {
        return $indent . $paint( '●', $row['state'] ) . ' ' . roci_systems_name( $row )
            . ' — ' . $paint( roci_systems_state_label( $row['state'] ), $row['state'] ) . ' — ' . $row['text'];
    };
    $out   = array();

    foreach ( roci_systems_decks( $rows ) as $deck => $group ) {
        if ( '' !== $deck ) {
            $out[] = $deck;
        }
        foreach ( $group as $row ) {
            $out[] = $line( $row, '  ' );
            foreach ( $row['sub'] as $sub ) {
                $out[] = $line( $sub, '      ' );
            }
        }
        $out[] = '';
    }
    $out[] = roci_systems_summary( $rows );

    return $out;
}

/**
 * roci_systems_cli()
 *
 * `wp roci systems [--format=<table|json>]`. The JSON is keyed on code keys and
 * states (ready, attention, off); the names in it are for people. Coloured only
 * in a terminal, never into a pipe or a file. Always exits 0: a feature that
 * needs attention is information, not an error.
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_systems_cli( $args, $assoc_args ) {
    $rows = roci_systems();

    if ( isset( $assoc_args['format'] ) && 'json' === $assoc_args['format'] ) {
        WP_CLI::line( wp_json_encode( $rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        return;
    }

    foreach ( roci_systems_cli_lines( $rows, defined( 'STDOUT' ) && stream_isatty( STDOUT ) ) as $line ) {
        WP_CLI::line( $line );
    }
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
    WP_CLI::add_command( 'roci systems', 'roci_systems_cli', array(
        'shortdesc' => 'Which El Rocinante features are ready, need attention, or are off.',
        'synopsis'  => array(
            array(
                'type'        => 'assoc',
                'name'        => 'format',
                'optional'    => true,
                'default'     => 'table',
                'options'     => array( 'table', 'json' ),
                'description' => 'Output format.',
            ),
        ),
    ) );
}
