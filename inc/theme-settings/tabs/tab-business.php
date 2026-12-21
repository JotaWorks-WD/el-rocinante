<?php
/**
 * Theme Settings — Business Tab
 *
 * Included by settings-page.php inside roci_settings_page().
 *
 * 1.10.0 (El Rocinante 8.6.0): maps_url is relabelled "Open in Google Maps
 * link" (key unchanged); new field maps_embed_url, "Map embed URL" (Google
 * embed src only, roci_sanitize_maps_embed_url()); the WhatsApp source rule
 * on the WhatsApp field; settings_errors( 'roci_business' ).
 *
 * 1.10.1 (El Rocinante 8.7.1): a pasted Google embed code is converted to its
 * src in the browser (inline script after the field, paste / change / submit),
 * because a WAF blocks any POST containing "<iframe"; an aria-live status
 * announces the conversion. The server-side extraction stays as the fallback.
 *
 * 1.11.0 (El Rocinante 8.12.0): a new "Areas Served" group after Business
 * Information: Region, Country and Extra regions (keys area_served_region,
 * area_served_country, area_served_extra), kept by roci_sanitize_business()
 * and published as the site-level node's areaServed.
 *
 * 1.12.0 (El Rocinante 8.29.0): two new fields after the map fields, Plus Code
 * (plus_code) and Google place ID (place_id), read by roci_directions_url()
 * for the "Get directions" link. Never published as structured data.
 *
 * File:    inc/theme-settings/tabs/tab-business.php
 * Version: 1.12.0
 * Updated: 2026-12-21
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

settings_fields( 'roci_business_group' );

/*
 * THIS TAB AND roci_sanitize_business() IN settings-sanitize.php MUST STAY IN
 * SYNC. The sanitiser rebuilds the option from scratch on every save and returns
 * it wholesale, so a key rendered here but missing there is SILENTLY WIPED the
 * first time anyone saves this tab — no error, no warning, the field simply
 * empties. A key listed there but not rendered here is blanked on every save for
 * the same reason: an unrendered field submits nothing.
 *
 * Add a field here and add it there, in the same commit. Always.
 */
$business = get_option( 'roci_business', array() );

// A top-level menu page does not print settings errors by itself (the Mail
// tab's precedent). The Map embed URL rejection (8.6.0) reports here.
settings_errors( 'roci_business' );

/*
 * The type map is the single source for the selector below, for the sanitiser's
 * validation, and for header.php's @type resolution. Read the function — never
 * copy the list — so a child's roci_business_types filter reaches all three.
 */
$roci_business_type_map = roci_business_types();
$roci_biz_type          = isset( $business['type'] ) && '' !== $business['type'] ? $business['type'] : 'general';
?>
<h2 class="roci-section-title"><?php esc_html_e( 'Business Type', 'rocinante' ); ?></h2>
<table class="form-table">
    <tr>
        <th><label for="roci_biz_type"><?php esc_html_e( 'Business Type', 'rocinante' ); ?></label></th>
        <td>
            <select name="roci_business[type]" id="roci_biz_type">
                <?php foreach ( $roci_business_type_map as $roci_type_slug => $roci_type_def ) : ?>
                    <option value="<?php echo esc_attr( $roci_type_slug ); ?>" <?php selected( $roci_biz_type, $roci_type_slug ); ?>>
                        <?php echo esc_html( $roci_type_def['label'] ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="roci-note"><?php esc_html_e( 'Sets the schema.org type for this site\'s structured data. Choose the closest match to what the business actually is.', 'rocinante' ); ?></p>
        </td>
    </tr>
</table>

<h2 class="roci-section-title"><?php esc_html_e( 'Business Information', 'rocinante' ); ?></h2>
<table class="form-table">
    <tr>
        <th><label for="roci_biz_name"><?php esc_html_e( 'Business Name', 'rocinante' ); ?></label></th>
        <td><input type="text" name="roci_business[name]" id="roci_biz_name" class="regular-text" value="<?php echo esc_attr( isset( $business['name'] ) ? $business['name'] : '' ); ?>"></td>
    </tr>
    <tr>
        <th><label for="roci_biz_description"><?php esc_html_e( 'Business Description', 'rocinante' ); ?></label></th>
        <td>
            <textarea name="roci_business[description]" id="roci_biz_description" class="large-text" rows="4"><?php echo esc_textarea( isset( $business['description'] ) ? $business['description'] : '' ); ?></textarea>
            <p class="roci-note"><?php esc_html_e( 'Optional. One or two sentences describing the business, used in the structured data. Leave blank to omit.', 'rocinante' ); ?></p>
        </td>
    </tr>
    <tr>
        <th><label for="roci_biz_phone"><?php esc_html_e( 'Primary Phone', 'rocinante' ); ?></label></th>
        <td><input type="text" name="roci_business[phone]" id="roci_biz_phone" class="regular-text" value="<?php echo esc_attr( isset( $business['phone'] ) ? $business['phone'] : '' ); ?>"></td>
    </tr>
    <?php
    /*
     * SECONDARY PHONE (v7.9.0) — display only. The schema's telephone stays the
     * primary 'phone' key alone; this one is never published as structured data.
     * The primary keeps its stored key 'phone' for backwards compatibility.
     */
    ?>
    <tr>
        <th><label for="roci_biz_phone_secondary"><?php esc_html_e( 'Secondary Phone', 'rocinante' ); ?></label></th>
        <td>
            <input type="text" name="roci_business[phone_secondary]" id="roci_biz_phone_secondary" class="regular-text" value="<?php echo esc_attr( isset( $business['phone_secondary'] ) ? $business['phone_secondary'] : '' ); ?>">
            <p class="roci-note"><?php esc_html_e( 'Optional. Shown alongside the primary number where the theme displays contact details.', 'rocinante' ); ?></p>
        </td>
    </tr>
    <tr>
        <th><label for="roci_biz_email"><?php esc_html_e( 'Email Address', 'rocinante' ); ?></label></th>
        <td><input type="email" name="roci_business[email]" id="roci_biz_email" class="regular-text" value="<?php echo esc_attr( isset( $business['email'] ) ? $business['email'] : '' ); ?>"></td>
    </tr>
    <tr>
        <th><label for="roci_biz_street"><?php esc_html_e( 'Street Address', 'rocinante' ); ?></label></th>
        <td><input type="text" name="roci_business[street]" id="roci_biz_street" class="large-text" value="<?php echo esc_attr( isset( $business['street'] ) ? $business['street'] : '' ); ?>"></td>
    </tr>
    <tr>
        <th><label for="roci_biz_locality"><?php esc_html_e( 'City / Locality', 'rocinante' ); ?></label></th>
        <td><input type="text" name="roci_business[locality]" id="roci_biz_locality" class="large-text" value="<?php echo esc_attr( isset( $business['locality'] ) ? $business['locality'] : '' ); ?>"></td>
    </tr>
    <tr>
        <th><label for="roci_biz_region"><?php esc_html_e( 'State / Province / Region', 'rocinante' ); ?></label></th>
        <td><input type="text" name="roci_business[region]" id="roci_biz_region" class="large-text" value="<?php echo esc_attr( isset( $business['region'] ) ? $business['region'] : '' ); ?>"></td>
    </tr>
    <tr>
        <th><label for="roci_biz_postal"><?php esc_html_e( 'Postal Code', 'rocinante' ); ?></label></th>
        <td><input type="text" name="roci_business[postal]" id="roci_biz_postal" class="large-text" value="<?php echo esc_attr( isset( $business['postal'] ) ? $business['postal'] : '' ); ?>"></td>
    </tr>
    <tr>
        <th><label for="roci_biz_country"><?php esc_html_e( 'Country (2-letter ISO, e.g. CR)', 'rocinante' ); ?></label></th>
        <td><input type="text" name="roci_business[country]" id="roci_biz_country" class="large-text" value="<?php echo esc_attr( isset( $business['country'] ) ? $business['country'] : '' ); ?>"></td>
    </tr>
    <tr>
        <th><label for="roci_biz_latitude"><?php esc_html_e( 'Latitude (decimal, e.g. 10.4406)', 'rocinante' ); ?></label></th>
        <td><input type="text" name="roci_business[latitude]" id="roci_biz_latitude" class="regular-text" value="<?php echo esc_attr( isset( $business['latitude'] ) ? $business['latitude'] : '' ); ?>"></td>
    </tr>
    <tr>
        <th><label for="roci_biz_longitude"><?php esc_html_e( 'Longitude (decimal, e.g. -85.7920)', 'rocinante' ); ?></label></th>
        <td>
            <input type="text" name="roci_business[longitude]" id="roci_biz_longitude" class="regular-text" value="<?php echo esc_attr( isset( $business['longitude'] ) ? $business['longitude'] : '' ); ?>">
            <p class="roci-note"><?php esc_html_e( 'Both coordinates are required — a single one emits nothing. Decimal degrees only, not degrees/minutes/seconds. Anything out of range (-90 to 90, -180 to 180) is discarded on save.', 'rocinante' ); ?></p>
        </td>
    </tr>
    <tr>
        <th><label for="roci_biz_whatsapp"><?php esc_html_e( 'WhatsApp Number', 'rocinante' ); ?></label></th>
        <td>
            <input type="text" name="roci_business[whatsapp]" id="roci_biz_whatsapp" class="regular-text" value="<?php echo esc_attr( isset( $business['whatsapp'] ) ? $business['whatsapp'] : '' ); ?>">
            <p class="roci-note"><?php esc_html_e( 'Include country code, no spaces or symbols. e.g. 50688887777', 'rocinante' ); ?></p>
            <p class="roci-note"><?php esc_html_e( 'Business → WhatsApp is the main number; Social → WhatsApp is used only when it\'s empty.', 'rocinante' ); ?></p>
        </td>
    </tr>
    <tr>
        <th><label for="roci_biz_maps"><?php esc_html_e( 'Open in Google Maps link', 'rocinante' ); ?></label></th>
        <td>
            <input type="url" name="roci_business[maps_url]" id="roci_biz_maps" class="large-text" value="<?php echo esc_attr( isset( $business['maps_url'] ) ? $business['maps_url'] : '' ); ?>">
            <p class="roci-note"><?php esc_html_e( 'A link that opens your location in Google Maps (Google Maps → Share → Copy link). Not the embed code: that goes in the next field.', 'rocinante' ); ?></p>
        </td>
    </tr>
    <tr>
        <th><label for="roci_biz_maps_embed"><?php esc_html_e( 'Map embed URL (the iframe src)', 'rocinante' ); ?></label></th>
        <td>
            <input type="text" name="roci_business[maps_embed_url]" id="roci_biz_maps_embed" class="large-text" value="<?php echo esc_attr( isset( $business['maps_embed_url'] ) ? $business['maps_embed_url'] : '' ); ?>">
            <span id="roci_biz_maps_embed_status" class="screen-reader-text" aria-live="polite"></span>
            <p class="roci-note"><?php esc_html_e( 'Paste the embed link, or the whole embed code from Google Maps → Share → Embed a map; it\'s converted to the link automatically.', 'rocinante' ); ?></p>
            <?php
            /*
             * EMBED CODE → LINK, IN THE BROWSER (1.10.1, El Rocinante 8.7.1).
             * A firewall (Wordfence) 403s any POST containing "<iframe" before
             * WordPress runs, so the server-side extraction in
             * roci_sanitize_maps_embed_url() never sees the paste. This swaps a
             * pasted embed code for its src on paste, on change and on submit,
             * so "<iframe" never leaves the browser. No src found → the value is
             * left alone and the server rejects it with its notice. The server
             * extraction stays as the fallback (no WAF, or JS off).
             * Printed only here: this file is included only for the Business tab
             * of Theme Settings. rociEmbedSrc() is tested on its own (8.7.1).
             */
            ?>
            <script>
            ( function () {
                var field = document.getElementById( 'roci_biz_maps_embed' );
                var live  = document.getElementById( 'roci_biz_maps_embed_status' );
                function rociEmbedSrc( v ) {
                    var m = /<iframe/i.test( v ) ? v.match( /\ssrc\s*=\s*(["'])([\s\S]*?)\1/i ) : null;
                    return m ? m[2].replace( /&amp;|&#0*38;/gi, '&' ).trim() : '';
                }
                function convert() {
                    var src = rociEmbedSrc( field.value );
                    if ( ! src ) { return; }
                    field.value = src;
                    if ( live ) { live.textContent = ''; setTimeout( function () { live.textContent = <?php echo wp_json_encode( __( 'Embed code converted to link', 'rocinante' ) ); ?>; }, 50 ); }
                }
                if ( ! field ) { return; }
                field.addEventListener( 'paste', function () { setTimeout( convert, 0 ); } );
                field.addEventListener( 'change', convert );
                if ( field.form ) { field.form.addEventListener( 'submit', convert ); }
            } )();
            </script>
            <p class="roci-note"><?php esc_html_e( 'Only an address starting with https://www.google.com/maps/embed is accepted. Anything else would show an error page inside the map, or load a frame from somewhere else, so it is rejected and the previous value kept.', 'rocinante' ); ?></p>
        </td>
    </tr>
    <?php
    /*
     * DIRECTIONS (1.12.0, El Rocinante 8.29.0) — read by roci_directions_url()
     * only. Neither is published as structured data.
     */
    ?>
    <tr>
        <th><label for="roci_biz_plus_code"><?php esc_html_e( 'Plus Code', 'rocinante' ); ?></label></th>
        <td>
            <input type="text" name="roci_business[plus_code]" id="roci_biz_plus_code" class="regular-text" value="<?php echo esc_attr( isset( $business['plus_code'] ) ? $business['plus_code'] : '' ); ?>">
            <p class="roci-note"><?php esc_html_e( 'Optional, e.g. 849V+R4 (Google Maps → the place → the Plus Code line). Used for "Get directions" when there is no street or city; a short code is paired with the City / Locality above.', 'rocinante' ); ?></p>
        </td>
    </tr>
    <tr>
        <th><label for="roci_biz_place_id"><?php esc_html_e( 'Google place ID', 'rocinante' ); ?></label></th>
        <td>
            <input type="text" name="roci_business[place_id]" id="roci_biz_place_id" class="regular-text" value="<?php echo esc_attr( isset( $business['place_id'] ) ? $business['place_id'] : '' ); ?>">
            <p class="roci-note"><?php esc_html_e( 'Optional, e.g. ChIJ… (from Google\'s Place ID Finder). When set, "Get directions" opens this exact listing.', 'rocinante' ); ?></p>
        </td>
    </tr>
    <?php $roci_biz_schema_img = isset( $business['schema_image'] ) ? $business['schema_image'] : ''; ?>
    <tr>
        <th><label><?php esc_html_e( 'Schema Image (LocalBusiness)', 'rocinante' ); ?></label></th>
        <td>
            <div class="roci-media-wrap">
                <img src="<?php echo esc_url( $roci_biz_schema_img ); ?>" class="roci-media-preview <?php echo $roci_biz_schema_img ? 'has-image' : ''; ?>" id="roci_biz_schema_image_preview">
                <input type="hidden" name="roci_business[schema_image]" id="roci_biz_schema_image" value="<?php echo esc_url( $roci_biz_schema_img ); ?>">
                <button type="button" class="button button-small roci-media-upload" data-target="roci_biz_schema_image" data-preview="roci_biz_schema_image_preview"><?php esc_html_e( 'Select Image', 'rocinante' ); ?></button>
                <?php if ( $roci_biz_schema_img ) : ?>
                    <button type="button" class="button button-small roci-media-remove" data-target="roci_biz_schema_image" data-preview="roci_biz_schema_image_preview"><?php esc_html_e( 'Remove', 'rocinante' ); ?></button>
                <?php endif; ?>
            </div>
            <p class="roci-note"><?php esc_html_e( 'Raster image (PNG/JPG/WebP) for the site\'s LocalBusiness structured data. Recommended for rich results.', 'rocinante' ); ?></p>
        </td>
    </tr>
    <tr>
        <th><label for="roci_biz_price_range"><?php esc_html_e( 'Price Range', 'rocinante' ); ?></label></th>
        <td>
            <input type="text" name="roci_business[price_range]" id="roci_biz_price_range" class="large-text" value="<?php echo esc_attr( isset( $business['price_range'] ) ? $business['price_range'] : '' ); ?>">
            <p class="roci-note"><?php esc_html_e( 'Optional. e.g. $$, $$$, or a range like $150–$400. Leave blank if not applicable.', 'rocinante' ); ?></p>
        </td>
    </tr>
</table>

<?php
/*
 * AREAS SERVED (1.11.0, El Rocinante 8.12.0) — the site-level node's
 * areaServed: each region an AdministrativeArea in the Country, then the
 * Country itself. Separate from the address's State / Province / Region and
 * Country (ISO code) above: those say where the business IS; these say where
 * it SERVES, and the Country here is a name, not a code.
 *
 * Extra regions are stored as a list (roci_sanitize_business() splits the
 * textarea), so they are shown one per line. Read raw from the option like
 * every field on this tab.
 */
$roci_area_extra = ( isset( $business['area_served_extra'] ) && is_array( $business['area_served_extra'] ) ) ? $business['area_served_extra'] : array();
?>
<h2 class="roci-section-title"><?php esc_html_e( 'Areas Served', 'rocinante' ); ?></h2>
<p class="roci-note"><?php esc_html_e( 'Where you serve customers. Leave empty to omit. The town is already in your address.', 'rocinante' ); ?></p>
<table class="form-table">
    <tr>
        <th><label for="roci_biz_area_region"><?php esc_html_e( 'Region', 'rocinante' ); ?></label></th>
        <td>
            <input type="text" name="roci_business[area_served_region]" id="roci_biz_area_region" class="regular-text" value="<?php echo esc_attr( isset( $business['area_served_region'] ) ? $business['area_served_region'] : '' ); ?>">
            <p class="roci-note"><?php esc_html_e( 'e.g. Guanacaste', 'rocinante' ); ?></p>
        </td>
    </tr>
    <tr>
        <th><label for="roci_biz_area_country"><?php esc_html_e( 'Country', 'rocinante' ); ?></label></th>
        <td>
            <input type="text" name="roci_business[area_served_country]" id="roci_biz_area_country" class="regular-text" value="<?php echo esc_attr( isset( $business['area_served_country'] ) ? $business['area_served_country'] : '' ); ?>">
            <p class="roci-note"><?php esc_html_e( 'e.g. Costa Rica. The full name, not the 2-letter code the address uses.', 'rocinante' ); ?></p>
        </td>
    </tr>
    <tr>
        <th><label for="roci_biz_area_extra"><?php esc_html_e( 'Extra regions', 'rocinante' ); ?></label></th>
        <td>
            <textarea name="roci_business[area_served_extra]" id="roci_biz_area_extra" class="large-text" rows="3"><?php echo esc_textarea( implode( "\n", $roci_area_extra ) ); ?></textarea>
            <p class="roci-note"><?php esc_html_e( 'Optional. One per line, all in the same country. Empty lines and repeats are dropped on save; up to 20.', 'rocinante' ); ?></p>
        </td>
    </tr>
</table>

<?php
/*
 * BUSINESS HOURS (v7.5.0) — seven fixed rows, emitted as
 * openingHoursSpecification.
 *
 * UNIVERSAL, NEVER INSIDE A .roci-type-group. Hours apply to every business
 * type, so this table renders and submits on every request regardless of the
 * selected type — the per-type hazard described below does not touch it.
 *
 * Rows come from roci_business_days() and each select's options from
 * roci_business_hours_states() — the same maps the sanitiser whitelists
 * against. Never a local list.
 *
 * A STATE SELECT, NOT A "CLOSED" CHECKBOX. A checkbox has no blank state and an
 * unchecked one submits nothing (the petsAllowed trap); the select's "Not set"
 * is what lets a day publish no property at all.
 *
 * THE TIME INPUTS STAY ENABLED AT EVERY STATE, with no JS toggling. A disabled
 * input does not submit, and hiding by JS is the pattern this file warns
 * against. The sanitiser ignores the times unless the state is Open.
 *
 * type="time" submits 24-hour HH:MM whatever the browser displays, so the
 * sanitiser sees one format; an old browser's text fallback is normalised too.
 *
 * Read from the raw option, not roci_get_business_hours(): the reader applies
 * the roci_business_hours filter, and a child's code-supplied hours must not
 * appear here as if saved, then be written into the option on the next save.
 */
$roci_hours_saved = ( isset( $business['hours'] ) && is_array( $business['hours'] ) ) ? $business['hours'] : array();
$roci_hour_states = roci_business_hours_states();
?>
<h2 class="roci-section-title"><?php esc_html_e( 'Business Hours', 'rocinante' ); ?></h2>
<table class="form-table">
    <?php foreach ( roci_business_days() as $roci_day_key => $roci_day ) :

        $roci_day_row    = ( isset( $roci_hours_saved[ $roci_day_key ] ) && is_array( $roci_hours_saved[ $roci_day_key ] ) ) ? $roci_hours_saved[ $roci_day_key ] : array();
        $roci_day_state  = isset( $roci_day_row['state'] ) ? $roci_day_row['state'] : '';
        $roci_day_opens  = isset( $roci_day_row['opens'] ) ? $roci_day_row['opens'] : '';
        $roci_day_closes = isset( $roci_day_row['closes'] ) ? $roci_day_row['closes'] : '';
        $roci_day_id     = 'roci_biz_hours_' . $roci_day_key;
        $roci_day_name   = 'roci_business[hours][' . $roci_day_key . ']';
        ?>
        <tr>
            <th><label for="<?php echo esc_attr( $roci_day_id . '_state' ); ?>"><?php echo esc_html( $roci_day['label'] ); ?></label></th>
            <td>
                <select name="<?php echo esc_attr( $roci_day_name . '[state]' ); ?>" id="<?php echo esc_attr( $roci_day_id . '_state' ); ?>">
                    <?php foreach ( $roci_hour_states as $roci_state_value => $roci_state_label ) : ?>
                        <option value="<?php echo esc_attr( $roci_state_value ); ?>" <?php selected( $roci_day_state, $roci_state_value ); ?>><?php echo esc_html( $roci_state_label ); ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="<?php echo esc_attr( $roci_day_id . '_opens' ); ?>"><?php esc_html_e( 'Opens', 'rocinante' ); ?></label>
                <input type="time" step="60" name="<?php echo esc_attr( $roci_day_name . '[opens]' ); ?>" id="<?php echo esc_attr( $roci_day_id . '_opens' ); ?>" value="<?php echo esc_attr( $roci_day_opens ); ?>">
                <label for="<?php echo esc_attr( $roci_day_id . '_closes' ); ?>"><?php esc_html_e( 'Closes', 'rocinante' ); ?></label>
                <input type="time" step="60" name="<?php echo esc_attr( $roci_day_name . '[closes]' ); ?>" id="<?php echo esc_attr( $roci_day_id . '_closes' ); ?>" value="<?php echo esc_attr( $roci_day_closes ); ?>">
            </td>
        </tr>
    <?php endforeach; ?>
    <tr>
        <th></th>
        <td>
            <p class="roci-note"><?php esc_html_e( '24-hour clock. The times are used only when a day is set to Open. Closed and Not set both publish nothing for that day. A day set to Open with a missing time, or the same opening and closing time, is discarded on save and comes back as Not set. Closing after midnight is entered as an earlier closing time, e.g. opens 18:00, closes 02:00. Identical consecutive days are grouped automatically.', 'rocinante' ); ?></p>
        </td>
    </tr>
</table>

<?php
/*
 * PER-TYPE FIELD GROUPS — ALWAYS RENDERED, VISIBILITY TOGGLED BY JS ALONE.
 *
 * ⚠ NEVER WRAP THESE IN A PHP CONDITIONAL ON THE SELECTED TYPE. A field that is
 * not rendered is not submitted, and roci_sanitize_business() rebuilds the whole
 * option row from $_POST — so an unrendered field is stored as ''. Rendering
 * only the active type's group would therefore DESTROY every other type's saved
 * values the moment anyone pressed Save, silently, with no error. Switch to
 * Restaurant, save, switch back to Lodging: the lodging fields are gone.
 *
 * Every group is in the DOM on every request and submits on every save.
 * dist/js/theme-settings.js hides the inactive ones by ADDING .is-hidden, and
 * .roci-type-group carries no hiding of its own — so if that script fails to
 * load, every group is visible. That is the safe failure direction: the admin
 * sees fields that do not apply, rather than losing data they cannot see.
 *
 * Only types with a non-empty 'fields' array get a group. general, tourism and
 * restaurant currently declare none, so they render nothing here — correct,
 * since there is nothing to show or hide for them.
 */
foreach ( $roci_business_type_map as $roci_type_slug => $roci_type_def ) :

    if ( empty( $roci_type_def['fields'] ) ) {
        continue;
    }
    ?>
    <div class="roci-type-group" data-type="<?php echo esc_attr( $roci_type_slug ); ?>">

        <h2 class="roci-section-title">
            <?php
            /* translators: %s: business type label, e.g. "Lodging / Rental". */
            printf( esc_html__( '%s Details', 'rocinante' ), esc_html( $roci_type_def['label'] ) );
            ?>
        </h2>

        <?php
        /*
         * FIELDS ARE GATED ON THE MAP'S DECLARATION, NOT ON THE SELECTED TYPE.
         *
         * This is NOT the hazard described above and must not be confused with
         * it. in_array( …, $roci_type_def['fields'] ) asks "does this vertical
         * declare this field", which is a static property of the map — it
         * evaluates identically on every request regardless of what the admin
         * has selected. Every group still renders every field it declares, on
         * every request, and every one of them still submits.
         *
         * The forbidden thing is gating on $roci_biz_type, the SAVED value.
         * That is what would stop a field submitting and let a save blank it.
         *
         * Gating this way also means a child that registers a vertical
         * declaring 'numberOfRooms' gets this input for free, with no edit here.
         */
        ?>
        <table class="form-table">

            <?php if ( in_array( 'numberOfRooms', $roci_type_def['fields'], true ) ) : ?>
            <tr>
                <th><label for="roci_biz_number_of_rooms"><?php esc_html_e( 'Number of Rooms', 'rocinante' ); ?></label></th>
                <td>
                    <input type="number" name="roci_business[numberOfRooms]" id="roci_biz_number_of_rooms" class="small-text" min="0" step="1" value="<?php echo esc_attr( isset( $business['numberOfRooms'] ) ? $business['numberOfRooms'] : '' ); ?>">
                    <p class="roci-note"><?php esc_html_e( 'Number of guest rooms or units. Leave blank to omit — a blank field emits nothing, it does not emit zero.', 'rocinante' ); ?></p>
                </td>
            </tr>
            <?php endif; ?>

            <?php if ( in_array( 'petsAllowed', $roci_type_def['fields'], true ) ) : ?>
            <tr>
                <th><label for="roci_biz_pets_allowed"><?php esc_html_e( 'Pets Allowed', 'rocinante' ); ?></label></th>
                <td>
                    <label>
                        <input type="checkbox" name="roci_business[petsAllowed]" id="roci_biz_pets_allowed" value="1" <?php checked( isset( $business['petsAllowed'] ) ? $business['petsAllowed'] : '0', '1' ); ?>>
                        <?php esc_html_e( 'Pets are allowed', 'rocinante' ); ?>
                    </label>
                    <p class="roci-note"><?php esc_html_e( 'Unlike the other fields, this one always emits: ticked publishes "pets allowed", unticked publishes "pets not allowed". There is no blank state — a checkbox cannot express one.', 'rocinante' ); ?></p>
                </td>
            </tr>
            <?php endif; ?>

        </table>

        <?php
        /*
         * AMENITIES — the one repeatable field, emitted as amenityFeature[].
         *
         * ⚠ DEFAULT TO array(), NOT ''. roci_setting() returns its $default
         * whenever the stored value is '' — and that default is '' unless told
         * otherwise. An unset amenities key would therefore hand back a STRING,
         * and foreach over a string is a fatal. The array() default plus the
         * is_array() belt below is the guard.
         */
        if ( in_array( 'amenities', $roci_type_def['fields'], true ) ) :

            $roci_amenities = roci_setting( 'business', 'amenities', array() );
            if ( ! is_array( $roci_amenities ) ) {
                $roci_amenities = array();
            }

            /*
             * ONE LOOP RENDERS BOTH THE SAVED ROWS AND THE PROTOTYPE.
             *
             * The null sentinel appended below is the hidden template row that
             * JS clones when the admin adds an amenity. Rendering it through the
             * same loop is the point: the row markup exists ONCE, in PHP, so a
             * saved row and a JS-added row cannot drift apart. The alternative —
             * building row HTML from a string inside theme-settings.js — puts
             * the same markup in two languages and is how this pattern rots.
             */
            $roci_amenity_rows   = $roci_amenities;
            $roci_amenity_rows[] = null;
            ?>

            <h2 class="roci-section-title"><?php esc_html_e( 'Amenities', 'rocinante' ); ?></h2>

            <div class="roci-amenities" id="roci-amenities">

                <?php foreach ( $roci_amenity_rows as $roci_row_i => $roci_row ) :

                    $roci_is_template = ( null === $roci_row );

                    // The prototype carries a placeholder index; JS swaps it for
                    // a real one on clone. Saved rows use their real position.
                    $roci_row_index = $roci_is_template ? '__INDEX__' : $roci_row_i;
                    $roci_row_name  = ( ! $roci_is_template && isset( $roci_row['name'] ) )  ? $roci_row['name']  : '';
                    $roci_row_value = ( ! $roci_is_template && isset( $roci_row['value'] ) ) ? $roci_row['value'] : '';
                    ?>
                    <div class="roci-amenity-row<?php echo $roci_is_template ? ' roci-amenity-row--template' : ''; ?>"<?php echo $roci_is_template ? ' style="display:none;"' : ''; ?>>

                        <?php
                        /*
                         * ⚠ THE PROTOTYPE'S INPUTS ARE DISABLED, AND THAT IS
                         * LOAD-BEARING. A disabled input is not submitted, so the
                         * template never posts a literal '__INDEX__' row into the
                         * option. JS strips the attribute on the clone. Removing
                         * `disabled` here would write a junk amenity on every save.
                         */
                        $roci_row_disabled = $roci_is_template ? ' disabled' : '';
                        ?>

                        <input type="text"
                               name="roci_business[amenities][<?php echo esc_attr( $roci_row_index ); ?>][name]"
                               class="regular-text"
                               placeholder="<?php esc_attr_e( 'Name — e.g. Pool', 'rocinante' ); ?>"
                               value="<?php echo esc_attr( $roci_row_name ); ?>"<?php echo $roci_row_disabled; ?>>

                        <input type="text"
                               name="roci_business[amenities][<?php echo esc_attr( $roci_row_index ); ?>][value]"
                               class="regular-text"
                               placeholder="<?php esc_attr_e( 'Value — optional, e.g. heated saltwater', 'rocinante' ); ?>"
                               value="<?php echo esc_attr( $roci_row_value ); ?>"<?php echo $roci_row_disabled; ?>>

                        <?php // type="button" is required — a bare <button> in a form submits it. ?>
                        <button type="button" class="button button-small roci-amenity-remove"><?php esc_html_e( 'Remove', 'rocinante' ); ?></button>

                    </div>
                <?php endforeach; ?>

            </div>

            <p>
                <button type="button" class="button roci-amenity-add"><?php esc_html_e( 'Add Amenity', 'rocinante' ); ?></button>
            </p>

            <p class="roci-note"><?php esc_html_e( 'Name is required; value is optional. A blank value publishes the amenity as simply present. Clear the name or press Remove to drop an amenity — nameless rows are discarded on save.', 'rocinante' ); ?></p>

            <?php
        endif;
        ?>

    </div>
    <?php

endforeach;
?>
