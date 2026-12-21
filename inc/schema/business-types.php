<?php
/**
 * Business Types — Schema Type Taxonomy
 *
 * Business type taxonomy for the schema system.
 *
 * ONE SOURCE, THREE CONSUMERS: the Business settings tab (renders the type
 * selector + decides which field groups exist), the settings sanitizer
 * (whitelists which keys persist — MUST read this function, not a duplicate,
 * or child-added types render but are silently wiped on save, repeating the
 * roci_social_platforms bug), and header.php schema assembly (resolves @type
 * + emits type-specific fields). Keep these three in agreement via THIS map.
 *
 * Filterable: children may add types via roci_business_types. Any consumer
 * that lists types MUST read this function so the filter reaches all three.
 *
 * 1.1.0 (El Rocinante 8.29.0): roci_business_type_is_lodging() and the
 * roci_lodging_schema_types filter. The lodging-only properties
 * (numberOfRooms, petsAllowed, amenityFeature) print only for a lodging type,
 * even when another type declares the field.
 *
 * File:    inc/schema/business-types.php
 * Version: 1.1.0
 * Updated: 2026-12-21
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * The business type taxonomy.
 *
 * Each entry is keyed by a storage slug — the value saved as
 * roci_business['type'] — and carries three things:
 *
 *   label  Admin-facing name, shown in the type selector. Translated — the map
 *          is only ever built at call time (admin render, schema assembly), so
 *          __() runs long after the text domain is loaded. Never call this
 *          function at file scope, where it would run too early to translate.
 *   schema The schema.org @type the slug resolves to. NOT translatable — these
 *          are schema.org identifiers, and a translated one is an invalid one.
 *          The slug is deliberately not the schema type either: it decouples the
 *          admin vocabulary from schema.org's, so a mapping can change without
 *          a data migration.
 *   fields Type-specific field keys this vertical adds on top of the universal
 *          set. An empty array means the type contributes no extra fields and
 *          differs from the others only by @type.
 *
 * EVERY BUILT-IN schema TYPE IS A schema.org Place, and header.php relies on
 * it: openingHoursSpecification is emitted for every type, ungated, because it
 * is valid on every Place. A child mapping a vertical to a non-Place @type
 * (a plain Organization, say) unsets that key in its
 * roci_schema_data callback.
 *
 * Verticals are generic by design — CLAUDE.md §12.4 forbids client names or
 * client vocabulary in the parent.
 *
 * @return array Map of slug => array( label, schema, fields ).
 */
function roci_business_types() {
    return apply_filters( 'roci_business_types', array(
        'general'    => array( 'label' => __( 'General Business', 'rocinante' ),   'schema' => 'LocalBusiness',     'fields' => array() ),
        'lodging'    => array( 'label' => __( 'Lodging / Rental', 'rocinante' ),   'schema' => 'LodgingBusiness',   'fields' => array( 'numberOfRooms', 'petsAllowed', 'amenities' ) ),
        'tourism'    => array( 'label' => __( 'Tourism / Activity', 'rocinante' ), 'schema' => 'TouristAttraction', 'fields' => array() ),
        'restaurant' => array( 'label' => __( 'Restaurant', 'rocinante' ),         'schema' => 'Restaurant',        'fields' => array() ),
    ) );
}

/**
 * Whether a business type is a lodging type (1.1.0, El Rocinante 8.29.0).
 *
 * A type is lodging when its schema @type is LodgingBusiness or one of its
 * schema.org subtypes (filter roci_lodging_schema_types). Of the built-in
 * types only 'lodging' is.
 *
 * THE GATE FOR THE LODGING-ONLY PROPERTIES: header.php prints numberOfRooms,
 * petsAllowed and amenityFeature only when the type declares the field AND is
 * a lodging type. Declaring the field (roci_business_types) still shows the
 * input on the Business tab; on a non-lodging type the value is kept but never
 * published, so test data or a child vertical that borrows the field can't
 * leak onto a tour operator or a restaurant.
 *
 * @param  string|null $slug A type slug; null reads Business → type.
 * @return bool
 */
function roci_business_type_is_lodging( $slug = null ) {
    if ( null === $slug ) {
        $slug = roci_setting( 'business', 'type', 'general' );
    }

    $types  = roci_business_types();
    $schema = isset( $types[ $slug ]['schema'] ) ? (string) $types[ $slug ]['schema'] : '';

    $lodging = (array) apply_filters( 'roci_lodging_schema_types', array(
        'LodgingBusiness', 'BedAndBreakfast', 'Campground', 'Hostel', 'Hotel', 'Motel', 'Resort', 'VacationRental',
    ) );

    return '' !== $schema && in_array( $schema, $lodging, true );
}
