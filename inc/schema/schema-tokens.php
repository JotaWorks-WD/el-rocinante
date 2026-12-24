<?php
/**
 * Schema Tokens — {{home}} expansion and JSON-LD validation
 *
 * The per-page schema field (roci_schema_json) is author-pasted free text
 * stored in postmeta. Two things have to happen to it before it can be
 * trusted on a page, and both live here so there is exactly one copy of
 * each: token expansion, and a validity check.
 *
 * ONE SOURCE, TWO CONSUMERS: header.php expands and validates before
 * emitting the block, and the SEO Health panel mirrors the same expansion
 * client-side before parsing. Neither keeps its own copy of the rule.
 *
 * A THIRD STEP, OUTPUT-ONLY (v1.1.0): roci_schema_json_for_output() decodes
 * the HTML entities kses stores in the field (& saved as &amp;) and makes the
 * JSON script-safe. It runs after validation and has no client-side mirror,
 * because it never changes whether a paste is valid.
 *
 * WHY A TOKEN AT ALL. The field is echoed raw, with no URL rewriting
 * anywhere in the path, so a hardcoded domain freezes into the database
 * and survives a launch. {{home}} resolves at render time instead, which
 * means the same paste is correct on staging and on the live domain
 * without a search-replace.
 *
 * DUPLICATE NODES (v1.2.0, El Rocinante 8.27.0). A paste can repeat a node
 * the parent already prints for the same post — a FAQPage beside
 * jw_faq_schema(), a WebSite, the business node — and the page then publishes
 * two. roci_schema_parent_nodes() lists what the parent prints for a post;
 * roci_schema_duplicate_warnings() compares a paste with it. The SEO Health
 * panel shows the same warnings live (dist/js/seo-panel.js mirrors the node walk
 * in roci_schema_json_node_types(); change the two together). A warning never
 * blocks a save, and the paste still prints.
 *
 * v1.3.0 (El Rocinante 8.40.0): roci_schema_duplicate_types() also counts the
 * business node's relatives, so a pasted LocalBusiness is found on a site whose
 * type is LodgingBusiness. roci_schema_parent_nodes() itself is unchanged.
 *
 * File:    inc/schema/schema-tokens.php
 * Version: 1.3.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


/**
 * Expand authoring tokens in a per-page schema string.
 *
 * {{home}} becomes the site URL with NO trailing slash, so the token
 * composes with a path or fragment the way an author expects:
 * {{home}}/#organization → https://example.com/#organization. Leaving the
 * slash on would produce a doubled one.
 *
 * @param  string $json Raw field value, possibly containing tokens.
 * @return string       Expanded string; '' for a non-string input.
 */
function roci_expand_schema_tokens( $json ) {

    if ( ! is_string( $json ) ) {
        return '';
    }

    return str_replace( '{{home}}', untrailingslashit( home_url() ), $json );
}


/**
 * Is a per-page schema string valid JSON once its tokens are expanded?
 *
 * ⚠ THE ORDER IS LOAD-BEARING, AND IT IS THE WHOLE POINT OF THIS
 * FUNCTION. Validation runs on the EXPANDED string, never on the raw
 * field. {{home}} is not valid JSON on its own, so checking the raw value
 * would reject every correctly tokenized paste — the exact case the token
 * exists to serve.
 *
 * Non-strings return false rather than raising: MB Pro passes the field
 * CONFIG ARRAY as a value on some REST/Gutenberg saves (see CLAUDE.md
 * §13.1), and an empty field is simply nothing to validate. Neither is an
 * error condition.
 *
 * @param  string $json Raw field value, possibly containing tokens.
 * @return bool         True when the expanded string parses as JSON.
 */
function roci_schema_json_is_valid( $json ) {

    if ( ! is_string( $json ) || '' === trim( $json ) ) {
        return false;
    }

    json_decode( roci_expand_schema_tokens( $json ) );

    return JSON_ERROR_NONE === json_last_error();
}


/**
 * Make an EXPANDED, VALID per-page schema string safe and literal for output.
 *
 * WHY THIS EXISTS. roci_schema_json is a Meta Box textarea, and Meta Box
 * sanitises textareas with wp_kses_post() on save. kses normalises entities,
 * so every bare & an author types is STORED as &amp; — and header.php echoes
 * the field raw, so JSON-LD shipped "Charters &amp; Tours". JSON-LD is read
 * literally; the entity is wrong data. The stored value (what editors see in
 * the field) is deliberately left alone; this runs at output only.
 *
 * ⚠ ENTITIES ARE DECODED PER STRING VALUE, NOT ACROSS THE RAW TEXT. Decoding
 * the whole string would turn an &quot; inside a JSON string into a bare " and
 * break the JSON, silently dropping a paste that is valid today. Instead the
 * JSON is parsed, each string value is decoded, and the result is re-encoded,
 * so the encoder escapes any decoded quote correctly. Objects are decoded as
 * objects (not assoc arrays) so an empty {} stays {} rather than becoming [].
 *
 * SCRIPT-SAFE. Output sits inside <script type="application/ld+json">. A
 * decoded value could now contain a literal </script>, which would close the
 * tag early. Every "</" is rewritten to "<\/" — a valid JSON escape that
 * parses back to the same string.
 *
 * Re-encoding normalises formatting (pretty-printed, slashes and Unicode
 * unescaped); keys, order and values are otherwise unchanged. The final
 * string is re-checked with json_decode(); any failure returns '', and the
 * caller treats '' exactly like an invalid paste — skipped, as before.
 *
 * @param  string $json Expanded schema string (tokens already replaced).
 * @return string       Output-ready JSON, or '' if it cannot be produced.
 */
function roci_schema_json_for_output( $json ) {

    if ( ! is_string( $json ) || '' === trim( $json ) ) {
        return '';
    }

    $data = json_decode( $json );

    if ( JSON_ERROR_NONE !== json_last_error() ) {
        return '';
    }

    // Recursive walk as a closure, so no second function name is added.
    $decode = function ( $value ) use ( &$decode ) {
        if ( is_string( $value ) ) {
            return html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        }

        if ( is_array( $value ) ) {
            foreach ( $value as $key => $item ) {
                $value[ $key ] = $decode( $item );
            }
            return $value;
        }

        if ( is_object( $value ) ) {
            foreach ( get_object_vars( $value ) as $key => $item ) {
                // An empty-string key cannot be written back as a property.
                if ( '' === $key ) {
                    continue;
                }
                $value->$key = $decode( $item );
            }
            return $value;
        }

        return $value;
    };

    $output = wp_json_encode( $decode( $data ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

    if ( ! is_string( $output ) || '' === $output ) {
        return '';
    }

    $output = str_replace( '</', '<\/', $output );

    json_decode( $output );

    if ( JSON_ERROR_NONE !== json_last_error() ) {
        return '';
    }

    return $output;
}


/**
 * The @type values of a pasted schema's NODES (v1.2.0).
 *
 * A node is the top-level object, each object of a top-level array, and each
 * object in a node's @graph. Nested values (a publisher, an address, an
 * acceptedAnswer) are not nodes and are not counted: a reference such as
 * "publisher": { "@type": "Organization" } is not a second organisation.
 *
 * The SEO Health panel's JS walks the same way (schemaNodeTypes()); change
 * the two together.
 *
 * @param  string $json Raw field value, possibly containing tokens.
 * @return string[]|null The types, unique, in order; null when the expanded
 *                       string is not valid JSON; array() for an empty field.
 */
function roci_schema_json_node_types( $json ) {

    if ( ! is_string( $json ) || '' === trim( $json ) ) {
        return array();
    }

    $data = json_decode( roci_expand_schema_tokens( $json ), true );

    if ( JSON_ERROR_NONE !== json_last_error() ) {
        return null;
    }

    // array_is_list() is PHP 8.1; the theme supports 8.0.
    $is_list = function ( $value ) {
        return is_array( $value ) && array_keys( $value ) === array_keys( array_values( $value ) );
    };

    $types = array();
    $nodes = $is_list( $data ) ? $data : array( $data );

    while ( $nodes ) {
        $node = array_shift( $nodes );

        if ( ! is_array( $node ) || $is_list( $node ) ) {
            continue;
        }

        if ( isset( $node['@type'] ) ) {
            foreach ( (array) $node['@type'] as $type ) {
                if ( is_string( $type ) && '' !== $type ) {
                    $types[] = $type;
                }
            }
        }

        if ( isset( $node['@graph'] ) && is_array( $node['@graph'] ) ) {
            foreach ( $is_list( $node['@graph'] ) ? $node['@graph'] : array( $node['@graph'] ) as $child ) {
                $nodes[] = $child;
            }
        }
    }

    return array_values( array_unique( $types ) );
}


/**
 * The schema nodes the parent itself prints for a post (v1.2.0).
 *
 * @type => why the parent prints it, as one sentence for the warning:
 *
 *   FAQPage    the post has complete FAQ Items (roci_get_faq_items()):
 *              jw_faq_schema() prints it where the FAQ renders.
 *   WebSite    every page (header.php, filter roci_website_schema).
 *   the business node's types, on the FRONT PAGE only, when Theme Settings →
 *              Business → Name is set: the type the Business tab chose
 *              (roci_business_types()) and its pair — Organization, or
 *              LocalBusiness for a TouristAttraction. The node prints on
 *              every page; a second page may describe another business on
 *              purpose, so only the front page is checked.
 *
 * Nothing while an SEO plugin owns the structured data
 * (roci_seo_plugin_active()): the parent prints none of these then.
 * BlogPosting is not listed: the article node already steps aside for a
 * pasted Article-family type (roci_schema_has_article_type()).
 *
 * Filter roci_schema_parent_nodes( $nodes, $post_id ) — a child that prints
 * its own node adds it, so a paste of that node warns too.
 *
 * @param  int $post_id Post ID (0 on a new post: no FAQ, not the front page).
 * @return array<string, string>
 */
function roci_schema_parent_nodes( $post_id ) {

    $post_id = (int) $post_id;
    $nodes   = array();

    if ( function_exists( 'roci_seo_plugin_active' ) && roci_seo_plugin_active() ) {
        return (array) apply_filters( 'roci_schema_parent_nodes', $nodes, $post_id );
    }

    if ( $post_id && function_exists( 'roci_get_faq_items' ) && roci_get_faq_items( $post_id ) ) {
        $nodes['FAQPage'] = __( 'The theme already prints FAQPage for this page from its FAQ Items.', 'rocinante' );
    }

    $nodes['WebSite'] = __( 'The theme already prints the WebSite node on every page.', 'rocinante' );

    if ( $post_id && $post_id === (int) get_option( 'page_on_front' ) && '' !== (string) roci_setting( 'business', 'name' ) ) {
        $map  = function_exists( 'roci_business_types' ) ? roci_business_types() : array();
        $slug = roci_setting( 'business', 'type', 'general' );
        $type = isset( $map[ $slug ]['schema'] ) && is_string( $map[ $slug ]['schema'] ) ? $map[ $slug ]['schema'] : 'LocalBusiness';
        $pair = 'TouristAttraction' === $type ? 'LocalBusiness' : 'Organization';
        $note = __( 'The theme already prints the business node on every page, from Theme Settings → Business.', 'rocinante' );

        $nodes[ $type ] = $note;
        $nodes[ $pair ] = $note;
    }

    $nodes = apply_filters( 'roci_schema_parent_nodes', $nodes, $post_id );

    return is_array( $nodes ) ? $nodes : array();
}


/**
 * The types that repeat something the theme prints for a post, each with the reason
 * (v1.3.0): roci_schema_parent_nodes(), plus the relatives of each business type in it
 * (roci_schema_business_family()). A child's own node, added by the filter, brings its
 * relatives too.
 *
 * @param  int $post_id Post ID.
 * @return array<string, string>
 */
function roci_schema_duplicate_types( $post_id ) {
    $types = roci_schema_parent_nodes( $post_id );

    if ( function_exists( 'roci_schema_business_family' ) ) {
        foreach ( $types as $type => $reason ) {
            $types += array_fill_keys( roci_schema_business_family( (string) $type ), $reason );
        }
    }

    return $types;
}


/**
 * Warnings for a pasted schema that repeats a parent node, or does not parse
 * (v1.2.0). Warn, never block: the caller shows them; nothing is stripped.
 *
 * Invalid JSON returns ONE warning of its own and no duplicate check (there
 * is nothing to compare). Each repeated @type returns one warning naming the
 * node and saying which to remove: the pasted one in this field.
 *
 * @param  string $json    Raw field value, possibly containing tokens.
 * @param  int    $post_id The post the field belongs to.
 * @return string[]        Plain-text messages; array() when there is nothing to say.
 */
function roci_schema_duplicate_warnings( $json, $post_id ) {

    $types = roci_schema_json_node_types( $json );

    if ( null === $types ) {
        return array( __( 'The Schema JSON-LD is not valid JSON, so the theme does not print it. Fix the JSON, or empty the field.', 'rocinante' ) );
    }

    $warnings = array();

    foreach ( roci_schema_duplicate_types( $post_id ) as $type => $reason ) {
        if ( in_array( $type, $types, true ) ) {
            /* translators: 1: why the theme prints the node, 2: the schema type, e.g. FAQPage. */
            $warnings[] = sprintf( __( 'Duplicate %2$s: %1$s Remove the %2$s node from this Schema JSON-LD field.', 'rocinante' ), $reason, $type );
        }
    }

    return $warnings;
}
