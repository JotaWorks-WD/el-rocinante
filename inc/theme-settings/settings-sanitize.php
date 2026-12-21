<?php
/**
 * Theme Settings — Sanitize Callbacks
 *
 * ============================================================
 * ⚠⚠ A NEW FIELD GOES INTO ITS TAB'S SANITIZER IN THE SAME COMMIT, ⚠⚠
 * ⚠⚠ OR THE FIRST SAVE OF THAT TAB ERASES IT.                      ⚠⚠
 * ============================================================
 *
 * Every roci_sanitize_{tab}() here REBUILDS ITS OPTION ROW FROM SCRATCH: it
 * starts from an empty $sanitized array, copies in only the keys it names,
 * and its return REPLACES the stored row wholesale (register_setting()'s
 * sanitize_callback, settings-register.php). So:
 *
 *   - a field rendered by a tab (tabs/tab-*.php) but not named in its
 *     sanitizer is DROPPED on every save — silently: no error, no notice, and
 *     the tab still renders the field (empty) the next time;
 *   - a key named here but not rendered by the tab is blanked (or reset to
 *     its default) on every save of that tab.
 *
 * THE PATTERN — one line per key, in the tab's sanitizer, e.g. the Design
 * tab's body font in roci_sanitize_design():
 *
 *     $sanitized['body_font'] = isset( $input['body_font'] ) ? sanitize_text_field( $input['body_font'] ) : '';
 *
 * paired with the input that posts it in tabs/tab-design.php:
 *
 *     <input type="text" name="roci_design[body_font]" …>
 *
 * Adding a field = the tab's input + this line (with the right sanitizer for
 * the type: sanitize_text_field, sanitize_hex_color, esc_url_raw, absint,
 * '1' : '0' for a checkbox …) + a version note below, in ONE commit. A field
 * that renders only sometimes (a flag-gated section) KEEPS the stored value
 * when absent from the POST — see color_mode in roci_sanitize_design().
 *
 * 1.12.0 (8.1.0) — roci_sanitize_mail().
 * 1.13.0 (8.4.0) — roci_sanitize_seo() keeps llms_enabled and llms_override;
 *                  roci_sanitize_design() keeps color_mode.
 * 1.14.0 (8.5.0) — roci_sanitize_seo() keeps maintenance_enabled and
 *                  maintenance_message (inc/maintenance-mode.php).
 * 1.15.0 (8.6.0) — roci_sanitize_business() keeps the new key maps_embed_url
 *                  (a Google embed src only, through
 *                  roci_sanitize_maps_embed_url()); every other key unchanged.
 * 1.16.0 (8.9.0) — roci_sanitize_seo() drops maintenance_enabled /
 *                  maintenance_message (moved); new roci_sanitize_maintenance()
 *                  for the option roci_maintenance (enabled, message).
 * 1.17.0 (8.12.0) — roci_sanitize_business() keeps the three Areas Served
 *                  keys: area_served_region, area_served_country (text) and
 *                  area_served_extra (a list: the textarea split on lines,
 *                  trimmed, blanks dropped, deduped, capped at 20). Every
 *                  other key unchanged.
 * 1.17.1 (8.12.4) — the "same commit or it is erased" warning above; no code
 *                  change.
 * 1.18.0 (8.29.0) — roci_sanitize_business() keeps two new keys for
 *                  roci_directions_url(): plus_code (text) and place_id
 *                  (letters, digits, "-" and "_" only). Every other key
 *                  unchanged.
 *
 * File:    inc/theme-settings/settings-sanitize.php
 * Version: 1.18.0
 * Updated: 2026-12-21
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


function roci_sanitize_design( $input ) {
    /*
     * MUST STAY IN SYNC with $color_groups in tabs/tab-design.php. This loop
     * rebuilds the option from scratch and writes '' for every key it lists,
     * and the return replaces the stored row wholesale — so a key rendered by
     * the tab but missing here is wiped on the first save, and a key listed
     * here but not rendered is blanked on every save.
     *
     * Canonical fifteen, hyphenated to match the $color-* SCSS interface,
     * plus the two parent-only background extras.
     */
    $color_fields = array(
        'color-primary', 'color-primary-light', 'color-primary-dark',
        'color-primary-darker', 'color-primary-pale',
        'color-secondary', 'color-secondary-light', 'color-secondary-dark',
        'color-tertiary', 'color-tertiary-accent',
        'color-accent', 'color-eyebrow',
        'color-white', 'color-black', 'color-grey',
        'background', 'background-alt',
    );
    $sanitized = array();
    foreach ( $color_fields as $field ) {
        $sanitized[ $field ] = isset( $input[ $field ] ) ? sanitize_hex_color( $input[ $field ] ) : '';
    }
    $sanitized['body_font']      = isset( $input['body_font'] )      ? sanitize_text_field( $input['body_font'] )      : '';
    $sanitized['heading_font']   = isset( $input['heading_font'] )   ? sanitize_text_field( $input['heading_font'] )   : '';
    $sanitized['base_font_size'] = isset( $input['base_font_size'] ) ? sanitize_text_field( $input['base_font_size'] ) : '';
    $sanitized['header_style']   = isset( $input['header_style'] )   ? sanitize_text_field( $input['header_style'] )   : 'solid';
    $sanitized['sticky_header']  = isset( $input['sticky_header'] )  ? '1' : '0';
    $sanitized['button_style']   = isset( $input['button_style'] )   ? sanitize_text_field( $input['button_style'] )   : 'rounded';

    // COLOUR MODE (1.13.0, El Rocinante 8.4.0) — off | auto | toggle, default
    // auto. The field renders only on a roci-dark-mode site, so when it is
    // ABSENT from the POST the stored value is KEPT (the forms-section rule in
    // roci_sanitize_integrations()): a site that drops the flag and saves this
    // tab loses nothing. The three keys are listed here, not read from
    // roci_color_modes(), because inc/dark-mode.php is not loaded without the
    // flag.
    $roci_modes = array( 'off', 'auto', 'toggle' );
    if ( isset( $input['color_mode'] ) ) {
        $roci_mode = sanitize_key( $input['color_mode'] );
    } else {
        $roci_stored = get_option( 'roci_design', array() );
        $roci_mode   = is_array( $roci_stored ) && isset( $roci_stored['color_mode'] ) ? (string) $roci_stored['color_mode'] : 'auto';
    }
    $sanitized['color_mode'] = in_array( $roci_mode, $roci_modes, true ) ? $roci_mode : 'auto';

    return $sanitized;
}

function roci_sanitize_business( $input ) {

    /*
     * MUST STAY IN SYNC with tabs/tab-business.php. This function rebuilds the
     * option from scratch and the return replaces the stored row wholesale — a
     * key rendered by the tab but missing here is wiped on the first save, and a
     * key listed here but not rendered is blanked on every save. Same contract
     * roci_sanitize_design() carries.
     */

    /*
     * TYPE — validated against roci_business_types(), NEVER a hardcoded list.
     *
     * Reading the function is what lets a child's roci_business_types filter
     * actually work: a duplicated list here would render a child-added type in
     * the selector and then reject it on save, silently resetting to 'general'.
     * That was precisely the roci_social_platforms bug this file used to carry,
     * where the tab dispatched a filter the sanitiser never consulted. Fixed in
     * v6.9.0 — see the note on roci_sanitize_social() below, which records it.
     *
     * An unknown, unset or empty value resolves to 'general' — the neutral
     * vertical, whose schema type is the LocalBusiness the parent emitted before
     * this map existed. There is no "no type" state.
     */
    $roci_valid_types = array_keys( roci_business_types() );
    $roci_type        = isset( $input['type'] ) ? sanitize_key( $input['type'] ) : '';
    if ( ! in_array( $roci_type, $roci_valid_types, true ) ) {
        $roci_type = 'general';
    }

    /*
     * COORDINATES — stored as a NUMERIC STRING, or '' when absent/invalid.
     *
     * The empty string is load-bearing and must not become 0. Latitude 0 is the
     * equator and longitude 0 is the Greenwich meridian: both are valid, both
     * are falsy, and the emit guard in header.php therefore tests '' !== rather
     * than truthiness. Collapsing "not set" and "zero" into one value here would
     * make that distinction unrecoverable downstream.
     *
     * Out-of-range and non-numeric input is DISCARDED rather than clamped —
     * clamping a typo to 90 would assert a coordinate nobody entered. abs()
     * covers both signs; the ranges are the real ones, not conventions.
     */
    $roci_coord_bounds = array( 'latitude' => 90, 'longitude' => 180 );
    $roci_coords       = array();
    foreach ( $roci_coord_bounds as $roci_coord_key => $roci_coord_max ) {
        $roci_raw = isset( $input[ $roci_coord_key ] ) ? trim( (string) $input[ $roci_coord_key ] ) : '';
        $roci_coords[ $roci_coord_key ] = ( '' !== $roci_raw && is_numeric( $roci_raw ) && abs( floatval( $roci_raw ) ) <= $roci_coord_max )
            ? (string) floatval( $roci_raw )
            : '';
    }

    /*
     * NUMBER OF ROOMS — '' when blank, never 0.
     *
     * Same reasoning as the coordinates: blank and zero must stay
     * distinguishable, so the emit guard can omit the key entirely rather than
     * publish a count nobody entered. Zero rooms is nonsensical for a lodging
     * business, but the pattern is kept consistent rather than special-cased —
     * the next numeric field may well have a meaningful zero.
     *
     * A negative count is DISCARDED, not clamped, matching the coordinates
     * above: clamping -5 to 0 would assert a number the admin did not type.
     * min="0" on the input is a client-side courtesy, not a guarantee.
     */
    $roci_rooms_raw = isset( $input['numberOfRooms'] ) ? trim( (string) $input['numberOfRooms'] ) : '';
    $roci_rooms     = ( '' !== $roci_rooms_raw && is_numeric( $roci_rooms_raw ) && intval( $roci_rooms_raw ) >= 0 )
        ? (string) intval( $roci_rooms_raw )
        : '';

    /*
     * PETS ALLOWED — ABSENCE MEANS FALSE, NOT UNSET.
     *
     * An unchecked checkbox submits NOTHING. There is no petsAllowed key in
     * $_POST at all when the box is clear, so the usual isset()-means-provided
     * reading is exactly backwards here: absence is the user's answer, and the
     * answer is no.
     *
     * Stored as a definite '1' or '0', never ''. This field has no blank state
     * to represent — a checkbox cannot express "unknown" — and that is why it
     * is the one field that always emits rather than being omitted when empty.
     */
    $roci_pets = isset( $input['petsAllowed'] ) ? '1' : '0';

    /*
     * AMENITIES — the one repeatable field, stored as a list of {name, value}.
     *
     * Guard idiom borrowed from roci_sanitize_social()'s 'custom' block below;
     * the row loop is new, because that block is a flat key => scalar map and
     * this is an indexed list that has to drop empties and renumber.
     *
     * TWO PROPERTIES THE APPEND GIVES FOR FREE, both of which matter downstream:
     *
     * 1. A nameless row is dropped. There is no such thing as an amenity with no
     *    name, and clearing the name field is the admin's second way to delete a
     *    row (the first being the Remove button). It also means the hidden
     *    prototype row is harmless even if it ever did submit — its name is
     *    empty, so it is skipped. That is a backstop, NOT a substitute for the
     *    disabled attribute on the prototype's inputs.
     *
     * 2. $arr[] renumbers from zero. The submitted indexes are whatever the
     *    browser sent, with gaps wherever a row was removed. Appending to a
     *    fresh array discards them and produces a sequential list — which is
     *    what wp_json_encode() needs to emit a JSON array rather than an object
     *    keyed "0", "2", "5".
     */
    $roci_amenities = array();
    if ( isset( $input['amenities'] ) && is_array( $input['amenities'] ) ) {
        foreach ( $input['amenities'] as $roci_row ) {

            if ( ! is_array( $roci_row ) ) {
                continue;
            }

            $roci_a_name = isset( $roci_row['name'] ) ? sanitize_text_field( $roci_row['name'] ) : '';

            if ( '' === trim( $roci_a_name ) ) {
                continue;
            }

            $roci_amenities[] = array(
                'name'  => $roci_a_name,
                'value' => isset( $roci_row['value'] ) ? sanitize_text_field( $roci_row['value'] ) : '',
            );
        }
    }

    /*
     * BUSINESS HOURS (v7.5.0) — seven fixed rows, one per day, nested under
     * 'hours' like amenities.
     *
     * The day keys come from roci_business_days(), NEVER a local list of seven
     * (the one-source rule). Always all seven keys, always all three sub-keys.
     *
     * Per day:
     * 1. state is whitelisted against roci_business_hours_states() ('' not set
     *    | open | closed | 24h). Anything else is ''.
     * 2. Times go through roci_sanitize_business_time(): 'HH:MM' 24-hour, or ''.
     *    '24:00' is rejected; a close at midnight is '00:00'.
     * 3. An 'open' row missing a time, or with opens === closes, is DISCARDED to
     *    not set. Quiet discard, the coordinates / rooms precedent: this screen
     *    has no settings-error display, and the tab's note explains the rule.
     * 4. closes < opens is ACCEPTED as overnight (Google's documented form for
     *    hours past midnight: one specification on the opening day).
     * 5. A row that is not 'open' stores both times as ''.
     */
    $roci_hours_input = ( isset( $input['hours'] ) && is_array( $input['hours'] ) ) ? $input['hours'] : array();
    $roci_hours       = array();

    foreach ( array_keys( roci_business_days() ) as $roci_day_key ) {

        $roci_day_row = ( isset( $roci_hours_input[ $roci_day_key ] ) && is_array( $roci_hours_input[ $roci_day_key ] ) ) ? $roci_hours_input[ $roci_day_key ] : array();
        $roci_state   = ( isset( $roci_day_row['state'] ) && is_string( $roci_day_row['state'] ) ) ? sanitize_key( $roci_day_row['state'] ) : '';
        $roci_state   = array_key_exists( $roci_state, roci_business_hours_states() ) ? $roci_state : '';
        $roci_opens   = '';
        $roci_closes  = '';

        if ( 'open' === $roci_state ) {
            $roci_opens  = roci_sanitize_business_time( isset( $roci_day_row['opens'] ) ? $roci_day_row['opens'] : '' );
            $roci_closes = roci_sanitize_business_time( isset( $roci_day_row['closes'] ) ? $roci_day_row['closes'] : '' );

            if ( '' === $roci_opens || '' === $roci_closes || $roci_opens === $roci_closes ) {
                $roci_state  = '';
                $roci_opens  = '';
                $roci_closes = '';
            }
        }

        $roci_hours[ $roci_day_key ] = array(
            'state'  => $roci_state,
            'opens'  => $roci_opens,
            'closes' => $roci_closes,
        );
    }

    /*
     * AREAS SERVED (1.17.0, El Rocinante 8.12.0) — the site-level node's
     * areaServed (header.php builds it). Region and Country are one line each.
     *
     * EXTRA REGIONS are stored as a LIST, not the textarea's string:
     * 1. The raw textarea is split on line breaks BEFORE sanitising.
     *    sanitize_text_field() on the whole string would fold every line into
     *    one.
     * 2. Each line goes through sanitize_text_field(), which also trims it;
     *    an empty line is dropped.
     * 3. Deduped case-insensitively, first spelling kept. A line equal to the
     *    Region is a duplicate too: the Region is already the first area.
     * 4. Capped at 20. A longer list stops at the twentieth kept line.
     * A non-string value (a crafted POST) stores array().
     */
    $roci_area_region = isset( $input['area_served_region'] ) ? sanitize_text_field( $input['area_served_region'] ) : '';
    $roci_area_extra  = array();
    $roci_area_seen   = '' !== $roci_area_region ? array( strtolower( $roci_area_region ) => true ) : array();
    $roci_area_raw    = ( isset( $input['area_served_extra'] ) && is_string( $input['area_served_extra'] ) ) ? $input['area_served_extra'] : '';
    foreach ( preg_split( '/\R/', $roci_area_raw ) as $roci_area_line ) {
        $roci_area_line = sanitize_text_field( $roci_area_line );
        if ( '' === $roci_area_line || isset( $roci_area_seen[ strtolower( $roci_area_line ) ] ) ) {
            continue;
        }
        $roci_area_seen[ strtolower( $roci_area_line ) ] = true;
        $roci_area_extra[] = $roci_area_line;
        if ( 20 === count( $roci_area_extra ) ) {
            break;
        }
    }

    return array(
        'type'     => $roci_type,
        'name'     => isset( $input['name'] )     ? sanitize_text_field( $input['name'] )     : '',
        'description' => isset( $input['description'] ) ? sanitize_textarea_field( $input['description'] ) : '',
        'latitude'    => $roci_coords['latitude'],
        'longitude'   => $roci_coords['longitude'],
        'numberOfRooms' => $roci_rooms,
        'petsAllowed'   => $roci_pets,
        'amenities'     => $roci_amenities,
        'hours'         => $roci_hours,
        'phone'    => isset( $input['phone'] )    ? sanitize_text_field( $input['phone'] )    : '',
        'phone_secondary' => isset( $input['phone_secondary'] ) ? sanitize_text_field( $input['phone_secondary'] ) : '',
        'email'    => isset( $input['email'] )    ? sanitize_email( $input['email'] )         : '',
        'street'   => sanitize_text_field( $input['street'] ?? '' ),
        'locality' => sanitize_text_field( $input['locality'] ?? '' ),
        'region'   => sanitize_text_field( $input['region'] ?? '' ),
        'postal'   => sanitize_text_field( $input['postal'] ?? '' ),
        'country'  => sanitize_text_field( $input['country'] ?? '' ),
        'whatsapp' => isset( $input['whatsapp'] ) ? sanitize_text_field( $input['whatsapp'] ) : '',
        'maps_url' => isset( $input['maps_url'] ) ? esc_url_raw( $input['maps_url'] )         : '',
        'maps_embed_url' => roci_sanitize_maps_embed_url( isset( $input['maps_embed_url'] ) ? $input['maps_embed_url'] : '' ),
        'plus_code'      => isset( $input['plus_code'] ) ? sanitize_text_field( $input['plus_code'] ) : '',
        'place_id'       => isset( $input['place_id'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $input['place_id'] ) : '',
        'schema_image' => isset( $input['schema_image'] ) ? esc_url_raw( $input['schema_image'] )      : '',
        'price_range'  => isset( $input['price_range'] )  ? sanitize_text_field( $input['price_range'] ) : '',
        'area_served_region'  => $roci_area_region,
        'area_served_country' => isset( $input['area_served_country'] ) ? sanitize_text_field( $input['area_served_country'] ) : '',
        'area_served_extra'   => $roci_area_extra,
    );
}

/**
 * roci_sanitize_maps_embed_url()
 *
 * Business → Map embed URL (8.6.0). Accepts the src URL, or the whole
 * <iframe> code Google's "Embed a map" gives (only its src is kept). Stored
 * only when roci_is_maps_embed_url() passes: https://www.google.com/maps/embed…
 * Anything else is REJECTED with a notice and the previously stored value is
 * kept (a typo never wipes a working map). Empty input clears the field.
 *
 * @param  mixed $raw
 * @return string
 */
function roci_sanitize_maps_embed_url( $raw ) {
    $raw = trim( (string) $raw );

    if ( '' === $raw ) {
        return '';
    }

    if ( false !== stripos( $raw, '<iframe' ) && preg_match( '/\ssrc\s*=\s*["\']([^"\']+)["\']/i', $raw, $m ) ) {
        $raw = $m[1];
    }

    $url = trim( html_entity_decode( $raw, ENT_QUOTES, 'UTF-8' ) );

    if ( roci_is_maps_embed_url( $url ) ) {
        return esc_url_raw( $url );
    }

    if ( function_exists( 'add_settings_error' ) ) {
        add_settings_error(
            'roci_business',
            'roci_business_maps_embed_url',
            __( 'Map embed URL was not saved: it must start with https://www.google.com/maps/embed (Google Maps → Share → Embed a map). The previous value is kept.', 'rocinante' )
        );
    }

    $stored = get_option( 'roci_business', array() );

    return ( is_array( $stored ) && isset( $stored['maps_embed_url'] ) && roci_is_maps_embed_url( $stored['maps_embed_url'] ) ) ? (string) $stored['maps_embed_url'] : '';
}

function roci_sanitize_social( $input ) {

    /*
     * WHITELIST FROM roci_social_platforms(), NEVER A LOCAL LIST.
     *
     * This function used to hardcode the same eight platforms the Social tab
     * rendered from a filter it could not see. Because the loop below rebuilds
     * the option row from scratch and the return REPLACES it wholesale, an
     * unlisted key was not merely skipped — its stored value was erased on every
     * save. A child that registered a platform got a working input, typed a URL
     * into it, saved, and watched it blank with no error.
     *
     * Keys only here; the getter's values are admin-facing labels the tab needs
     * and this function does not.
     */
    $platforms = array_keys( roci_social_platforms() );

    $sanitized = array();
    foreach ( $platforms as $platform ) {
        $sanitized[ $platform ] = isset( $input[ $platform ] ) ? esc_url_raw( $input[ $platform ] ) : '';
    }

    return $sanitized;
}

function roci_sanitize_seo( $input ) {
    // REBUILT FROM SCRATCH: a key the SEO tab renders but this list omits is
    // wiped on the next save. The two llms.txt keys (1.13.0, El Rocinante
    // 8.4.0) are listed for that reason. sanitize_textarea_field() keeps the
    // override's line breaks. The Maintenance mode keys (1.14.0) left this
    // option at 1.16.0 (8.9.0): they are roci_maintenance, below.
    return array(
        'default_meta_description' => isset( $input['default_meta_description'] ) ? sanitize_textarea_field( $input['default_meta_description'] ) : '',
        'default_og_image'         => isset( $input['default_og_image'] )         ? esc_url_raw( $input['default_og_image'] )                     : '',
        'seo_preview'              => isset( $input['seo_preview'] )              ? '1'                                                           : '0',
        'llms_enabled'             => ! empty( $input['llms_enabled'] )           ? '1'                                                           : '',
        'llms_override'            => isset( $input['llms_override'] )            ? sanitize_textarea_field( $input['llms_override'] )            : '',
    );
}

/**
 * roci_maintenance — the Maintenance tab (1.16.0, El Rocinante 8.9.0).
 * REBUILT FROM SCRATCH: both keys the tab renders, nothing else.
 * enabled: '1' | ''; message: one line, sanitize_text_field().
 */
function roci_sanitize_maintenance( $input ) {
    $input = is_array( $input ) ? $input : array();

    return array(
        'enabled' => ! empty( $input['enabled'] ) ? '1' : '',
        'message' => isset( $input['message'] ) ? sanitize_text_field( $input['message'] ) : '',
    );
}

function roci_sanitize_integrations( $input ) {
    // These fields output raw <script> verbatim into the head/footer, so an
    // admin with unfiltered_html stores them unfiltered. Lower-privileged
    // users fall back to wp_kses_post() and can never inject scripts.
    $can_raw = current_user_can( 'unfiltered_html' );

    // The Forms section (v1.11.0) renders only on a site that opted in to
    // roci-forms. When it is absent from the POST, KEEP the stored values —
    // unlike the rebuild-from-scratch fields above — so a site that turns
    // forms off and saves this tab loses nothing.
    $stored = get_option( 'roci_integrations', array() );
    $stored = is_array( $stored ) ? $stored : array();

    return array(
        'ga_id'                => isset( $input['ga_id'] )                ? sanitize_text_field( $input['ga_id'] )                : '',
        'gtm_id'               => isset( $input['gtm_id'] )               ? sanitize_text_field( $input['gtm_id'] )               : '',
        'fb_pixel_id'          => isset( $input['fb_pixel_id'] )          ? sanitize_text_field( $input['fb_pixel_id'] )          : '',
        'custom_head_script'   => isset( $input['custom_head_script'] )   ? ( $can_raw ? $input['custom_head_script'] : wp_kses_post( $input['custom_head_script'] ) )   : '',
        'custom_footer_script' => isset( $input['custom_footer_script'] ) ? ( $can_raw ? $input['custom_footer_script'] : wp_kses_post( $input['custom_footer_script'] ) ) : '',
        'forms_recipient'      => isset( $input['forms_recipient'] )      ? sanitize_email( $input['forms_recipient'] )      : ( isset( $stored['forms_recipient'] ) ? sanitize_email( $stored['forms_recipient'] ) : '' ),
        'forms_retention_days' => isset( $input['forms_retention_days'] ) ? (string) absint( $input['forms_retention_days'] ) : ( isset( $stored['forms_retention_days'] ) ? (string) absint( $stored['forms_retention_days'] ) : '' ),
    );
}

/**
 * roci_mail — the Mail tab (8.1.0). from_name: plain text; from_email and
 * recipient: valid addresses or '' (an invalid one is dropped with a notice,
 * never stored half-valid). The SMTP credentials are NOT here: they are
 * wp-config.php constants only (inc/mail/mail.php).
 */
function roci_sanitize_mail( $input ) {
    $input = is_array( $input ) ? $input : array();
    $clean = array(
        'from_name'  => isset( $input['from_name'] ) ? sanitize_text_field( $input['from_name'] ) : '',
        'from_email' => '',
        'recipient'  => '',
    );

    $labels = array(
        'from_email' => __( 'From email', 'rocinante' ),
        'recipient'  => __( 'Form notifications to', 'rocinante' ),
    );

    foreach ( $labels as $key => $label ) {
        $raw = isset( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';

        if ( '' === $raw ) {
            continue;
        }

        $email = sanitize_email( $raw );

        if ( is_email( $email ) ) {
            $clean[ $key ] = $email;
        } elseif ( function_exists( 'add_settings_error' ) ) {
            /* translators: %s: the field label. */
            add_settings_error( 'roci_mail', 'roci_mail_' . $key, sprintf( __( '%s is not a valid email address and was not saved.', 'rocinante' ), $label ) );
        }
    }

    return $clean;
}

function roci_sanitize_footer( $input ) {
    // credit: whitelisted against roci_footer_credit_options() (v1.11.0);
    // anything else, or nothing, is 'none'. credit_follow: '1' or ''.
    $credit = isset( $input['credit'] ) ? sanitize_key( $input['credit'] ) : 'none';

    return array(
        'tagline'       => isset( $input['tagline'] )  ? sanitize_text_field( $input['tagline'] )      : '',
        'blurb'         => isset( $input['blurb'] )    ? sanitize_textarea_field( $input['blurb'] )    : '',
        'logo_url'      => isset( $input['logo_url'] ) ? esc_url_raw( $input['logo_url'] )             : '',
        'credit'        => array_key_exists( $credit, roci_footer_credit_options() ) ? $credit : 'none',
        'credit_follow' => empty( $input['credit_follow'] ) ? '' : '1',
    );
}
