<?php
/**
 * Metabox — SEO Field Group
 *
 * Registers the SEO Settings metabox on pages and posts.
 * Includes target query, meta title/description, canonical,
 * robots, OG image, OG title/description overrides, and
 * conditionally the preview/health panels.
 *
 * Also carries the storage guards for the fields whose stored value
 * MB Pro mangles on its own: the slug field's config-array write, and
 * the HTML-entity encoding on both description textareas.
 *
 * And roci_effective_robots() (v1.6.0): the robots value header.php prints,
 * the roci_robots field after the search / 404 and blog_public overrides.
 *
 * And roci_robots_meta_content() (v1.7.0, El Rocinante 8.12.3): the meta
 * content header.php prints, the effective value + "max-image-preview:large"
 * on an indexable page (filter roci_robots_extra_directives), core's directive
 * lost with the unhooked wp_robots().
 *
 * v1.8.0 (El Rocinante 8.40.0): the Page Slug field always shows the post's real
 * slug, and follows the editor's own slug setting while the screen is open
 * (dist/js/seo-panel.js). Before, it kept an old slug, and saving put it back.
 *
 * File:    inc/metabox/metabox-seo-fields.php
 * Version: 1.8.1
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

// ============================================================
// METABOX — SEO FIELD GROUP
// ============================================================

add_filter( 'rwmb_meta_boxes', function( $meta_boxes ) {

    $show_preview     = roci_setting( 'seo', 'seo_preview', '1' );
    $default_og_image = roci_setting( 'seo', 'default_og_image', '' );

    $fields = array(

        // Target Search Query
        array(
            'id'         => 'roci_target_query',
            'name'       => __( 'Target Search Query', 'rocinante' ),
            'type'       => 'text',
            'desc'       => __( 'The primary search query this page is targeting. Used to verify title, description, and slug alignment.', 'rocinante' ),
            'size'       => 80,
            'attributes' => array(
                'id' => 'roci_target_query',
            ),
        ),

        // Meta Title
        array(
            'id'         => 'roci_meta_title',
            'name'       => __( 'Meta Title', 'rocinante' ),
            'type'       => 'text',
            'desc'       => __( 'Recommended 50-60 characters. Leave blank to use post title.', 'rocinante' ),
            'size'       => 80,
            'attributes' => array(
                'maxlength' => 80,
                'id'        => 'roci_meta_title',
            ),
        ),

        // Meta Description
        array(
            'id'         => 'roci_meta_description',
            'name'       => __( 'Meta Description', 'rocinante' ),
            'type'       => 'textarea',
            'desc'       => __( 'Recommended 120-160 characters.', 'rocinante' ),
            'rows'       => 3,
            'attributes' => array(
                'maxlength' => 160,
                'id'        => 'roci_meta_description',
            ),
        ),

        // Page Slug
        array(
            'id'                => 'roci_slug',
            'name'              => __( 'Page Slug', 'rocinante' ),
            'type'              => 'text',
            'desc'              => __( 'The last part of this page\'s address, the same slug as in the editor\'s own settings: the last change wins. Use lowercase, hyphens only, no spaces.', 'rocinante' ),
            'size'              => 80,
            'sanitize_callback' => 'sanitize_title',
            'attributes'        => array(
                'id' => 'roci_slug',
            ),
        ),

        // Canonical URL
        array(
            'id'         => 'roci_canonical',
            'name'       => __( 'Canonical URL', 'rocinante' ),
            'type'       => 'url',
            'desc'       => __( 'Leave blank to use the default page URL.', 'rocinante' ),
            'attributes' => array(
                'id' => 'roci_canonical',
            ),
        ),

        // Robots
        array(
            'id'      => 'roci_robots',
            'name'    => __( 'Robots', 'rocinante' ),
            'type'    => 'select',
            'options' => array(
                'index, follow'     => 'Index, Follow (default)',
                'noindex, follow'   => 'No Index, Follow',
                'index, nofollow'   => 'Index, No Follow',
                'noindex, nofollow' => 'No Index, No Follow',
            ),
            'std' => 'index, follow',
        ),

        // OG Image
        array(
            'id'               => 'roci_og_image',
            'name'             => __( 'OG Image', 'rocinante' ),
            'type'             => 'image_advanced',
            'desc'             => __( 'Recommended 1200x630px JPEG or PNG. Leave blank to use featured image or site default.', 'rocinante' ),
            'max_file_uploads' => 1,
            'force_delete'     => false,
        ),

        // OG Image Alt Text
        array(
            'id'         => 'roci_og_image_alt',
            'name'       => __( 'OG Image Alt Text', 'rocinante' ),
            'type'       => 'text',
            'desc'       => __( 'Alt text for the social share image. Auto-fills from the image\'s own alt text when available; set manually here for the site-default image.', 'rocinante' ),
            'size'       => 80,
            'attributes' => array(
                'id' => 'roci_og_image_alt',
            ),
        ),

        // OG Title
        array(
            'id'         => 'roci_og_title',
            'name'       => __( 'OG Title', 'rocinante' ),
            'type'       => 'text',
            'desc'       => __( 'Social-share title override. Leave blank to use the Meta Title.', 'rocinante' ),
            'size'       => 80,
            'attributes' => array(
                'id' => 'roci_og_title',
            ),
        ),

        // OG Description
        array(
            'id'         => 'roci_og_description',
            'name'       => __( 'OG Description', 'rocinante' ),
            'type'       => 'textarea',
            'desc'       => __( 'Social-share description override. Leave blank to use the Meta Description.', 'rocinante' ),
            'rows'       => 3,
            'attributes' => array(
                'id' => 'roci_og_description',
            ),
        ),

    );

    // Attach preview and health panels if enabled
    if ( $show_preview ) {
        $fields[] = roci_seo_preview_html( $default_og_image );
        $fields[] = roci_seo_health_html( $default_og_image );
    }

    $meta_boxes[] = array(
        'title'      => __( 'SEO Settings', 'rocinante' ),
        'id'         => 'roci_seo_fields',
        'post_types' => roci_get_seo_post_types(),
        'context'    => 'normal',
        'priority'   => 'high',
        'fields'     => $fields,
    );

    return $meta_boxes;

} );


// ============================================================
// SLUG FIELD — show the current post_name
// ============================================================
//
// Uses the display-time filter (rwmb_{field_id}_field_meta), NOT the
// save-time filter (rwmb_{field_id}_value). The save-time filter has
// an edge case under Gutenberg/REST saves where MB Pro can pass the
// $field configuration array as the value when $_POST[field_id] is
// missing — which, without a type guard, would persist the entire
// serialized field config to wp_postmeta. The display-time filter is
// the correct hook for pre-populating the edit form and cannot write
// to the database by construction.
//
// ⚠ THE POST'S SLUG, NEVER THE STORED META (v1.8.0). roci_save_slug_field()
// writes whatever this field holds to post_name. The meta goes stale as soon as
// the slug is changed anywhere else (Quick Edit, the editor's sidebar), so showing
// it meant the next save put the old slug back. The meta still answers for a post
// that has no slug yet.

add_filter( 'rwmb_roci_slug_field_meta', function( $value, $field, $saved ) {
    $post_id = 0;
    if ( isset( $_GET['post'] ) ) {
        $post_id = absint( $_GET['post'] );
    } elseif ( isset( $GLOBALS['post'] ) && $GLOBALS['post'] instanceof WP_Post ) {
        $post_id = $GLOBALS['post']->ID;
    }

    $post = $post_id ? get_post( $post_id ) : null;

    return $post && $post->post_name ? $post->post_name : $value;
}, 10, 3 );


// ============================================================
// SLUG FIELD — guard the meta write (save-time value filter)
// ============================================================
//
// The display-time filter above was originally chosen to dodge the
// save-time filter, because MB Pro passes the $field CONFIG ARRAY as the
// value on REST/Gutenberg saves where the input is absent — and an
// UNGUARDED save-time filter would let that serialized config persist to
// wp_postmeta. But avoiding the hook left the meta write itself
// unguarded: MB Pro still serializes the config array into the roci_slug
// meta upstream (confirmed via DB — the stored value was the
// "autocomplete...datalist..." config cruft). The is_string() guard in
// roci_save_slug_field() only protects the $_POST read, not the meta.
//
// This filter closes that gap at the actual write point. rwmb_{id}_value
// fires before MB Pro stores the value; is_string() rejects the config
// array fallback so it can never reach wp_postmeta. Verified against the
// Meta Box docs: rwmb_{$field_id}_value fires before save with args
// ( $new, $field, $old, $object_id ) — register 4. See CLAUDE.md 13.1.

add_filter( 'rwmb_roci_slug_value', function( $new, $field, $old, $object_id ) {
    // MB Pro passes the $field CONFIG ARRAY as the value on REST/Gutenberg
    // saves where the input is absent. Reject anything that isn't a real
    // scalar string so the serialized config can never persist to meta.
    if ( ! is_string( $new ) ) {
        return is_string( $old ) ? $old : '';
    }
    $new = trim( $new );
    return sanitize_title( $new );
}, 10, 4 );


// ============================================================
// SLUG FIELD — sync post_name on save
// ============================================================

function roci_save_slug_field( $post_id, $post ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }
    if ( ! in_array( $post->post_type, roci_get_seo_post_types(), true ) ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }
    // Must be present AND a real scalar string. On REST/Gutenberg/no-input
    // saves MB Pro passes the field config ARRAY as the value; is_string()
    // rejects that fallback so it can never reach sanitize_title(). (Fixes
    // the post_name config-array corruption — see CLAUDE.md 13.1.)
    if ( ! isset( $_POST['roci_slug'] ) || ! is_string( $_POST['roci_slug'] ) ) {
        return;
    }

    $raw = trim( wp_unslash( $_POST['roci_slug'] ) );

    // Empty submission means "no override intended" — leave post_name alone
    // rather than nuking an existing slug.
    if ( $raw === '' ) {
        return;
    }

    $new_slug = sanitize_title( $raw );

    if ( ! $new_slug || $new_slug === $post->post_name ) {
        return;
    }

    remove_action( 'save_post', 'roci_save_slug_field', 20 );

    wp_update_post( [
        'ID'        => $post_id,
        'post_name' => $new_slug,
    ] );

    add_action( 'save_post', 'roci_save_slug_field', 20, 2 );
}

add_action( 'save_post', 'roci_save_slug_field', 20, 2 );


// ============================================================
// DESCRIPTION TEXTAREAS — store RAW, escape on OUTPUT
// ============================================================
//
// BOTH DESCRIPTION FIELDS ARE COVERED — roci_meta_description and
// roci_og_description. They are the same field type declared the same
// way, so they carry the same defect; og_description was added at
// v1.5.1 after the meta_description fix at v1.5.0 proved out. The two
// registrations below are deliberately identical line-for-line, and a
// third textarea added to this meta box later wants the same trio.
//
// THE ENCODING IS NOT OURS. Nothing in this theme entity-encodes a
// stored value: a grep of every .php in the parent and both children
// returns zero hits for esc_html(), htmlentities() and
// htmlspecialchars(), neither field carries a sanitize_callback, and no
// rwmb_*_value filter touched either before these. The encoding happens
// inside MB Pro's own save/render pipeline for a textarea — which is
// third-party source we do not patch (CLAUDE.md 14.3), so the fix
// compensates on our side of the boundary.
//
// The symptom: every save adds four characters per ampersand, and the
// growth compounds.
//
//   typed:      Rods & Reels          (12 chars)
//   1st save:   Rods &amp; Reels      (16)
//   2nd save:   Rods &amp;amp; Reels  (20)
//
// A description written near the 160-char cap therefore creeps over it
// and the field stops accepting a re-save. THE FRONT END NEVER SHOWED
// IT: header.php escapes both values with esc_attr() — :136 for
// <meta name="description">, :147 for og:description, which twitter
// inherits — and the browser decodes the entity back, so the rendered
// markup read correctly the whole time while the stored value drifted.
// Output is already correct and is deliberately left alone —
// escape-on-output is the half of the pattern that was never broken.
//
// Three hooks, because the value has to be clean at three moments and
// no single one of them covers the others:
//
//   *_field_meta  — the admin edit form. This is the one that unblocks
//                   the reported symptom: the textarea shows a raw &,
//                   the meta description's 160-char counter in the
//                   health panel counts what the editor actually typed,
//                   and the next save writes the collapsed value back.
//                   It also heals rows already in the DB without waiting
//                   for a migration.
//   *_get_value   — the data layer, so roci_get_field() hands header.php
//                   (and any future consumer) the raw string.
//   *_value       — the save path, so the raw & reaches wp_postmeta.
//
// Registered with one accepted arg where the arity is not verified
// against the Meta Box docs; *_value and *_field_meta keep the arities
// the slug filters above already prove.

/**
 * Decode HTML entities until the string stops changing.
 *
 * ONE PASS IS NOT ENOUGH. html_entity_decode() turns &amp;amp; into
 * &amp;, not into &, so a value that was saved three times still reads
 * back encoded after a single decode. Rows in the wild carry one layer
 * per save, which is why this runs to a fixed point rather than once.
 *
 * The pass cap is a runaway guard, not a limit anyone should reach —
 * ten layers of encoding is far beyond anything observed, and the loop
 * exits on the first unchanged pass in every real case. A value with
 * no entities in it returns after a single no-op pass.
 */
function roci_seo_decode_entities( $value ) {
    if ( ! is_string( $value ) || '' === $value ) {
        return $value;
    }

    $passes = 0;

    do {
        $previous = $value;
        $value    = html_entity_decode( $previous, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $passes++;
    } while ( $value !== $previous && $passes < 10 );

    return $value;
}

// ---- Meta Description ----

// Admin edit form — show the editor what is actually stored.
add_filter( 'rwmb_roci_meta_description_field_meta', function( $value, $field, $saved ) {
    return roci_seo_decode_entities( $value );
}, 10, 3 );

// Data layer — roci_get_field() / rwmb_meta() reads.
add_filter( 'rwmb_roci_meta_description_get_value', function( $value ) {
    return roci_seo_decode_entities( $value );
}, 10, 1 );

// Save path — the raw ampersand must survive to wp_postmeta.
add_filter( 'rwmb_roci_meta_description_value', function( $new, $field, $old, $object_id ) {
    // Same guard the slug field carries above: on REST/Gutenberg saves
    // where the input is absent, MB Pro passes the $field CONFIG ARRAY
    // as the value. Reject anything that is not a real scalar string so
    // the serialized config can never persist to meta.
    if ( ! is_string( $new ) ) {
        return is_string( $old ) ? $old : '';
    }

    // DECODE FIRST, SANITIZE SECOND. sanitize_text_field() leaves a bare
    // & alone, which is exactly what this fix depends on — so decoding
    // ahead of it lets the raw ampersand reach the DB. Reversing the two
    // would sanitize an already-encoded string and store the encoding.
    return sanitize_text_field( roci_seo_decode_entities( $new ) );
}, 10, 4 );


// ============================================================
// ROBOTS — the effective value (v1.6.0)
// ============================================================

/**
 * The robots value a post's <head> publishes, after every override.
 *
 * header.php prints this in <meta name="robots">, through
 * roci_robots_meta_content() (v1.7.0), which appends the extra directives on
 * an indexable value only. THIS function's return is unchanged by them, so a
 * caller comparing it ("noindex" in it?) sees the same value. It lives beside the
 * roci_robots field so the field and the rule that can overrule it are read
 * together, and so code outside the template (IndexNow, say) can ask the same
 * question and get the same answer.
 *
 * ORDER: per-page field -> search / 404 -> blog_public. The site-wide switch
 * must stay LAST.
 *
 *   1. The post's roci_robots field, else "index, follow". $post_id 0 (a
 *      listing route, which owns no post) skips the field and takes the
 *      default — roci_get_field() would otherwise read the global post.
 *   2. SEARCH RESULTS AND 404s ARE NEVER INDEXED -> "noindex, follow". Core
 *      noindexes search through wp_robots_noindex_search(), part of the
 *      wp_robots() chain this theme unhooks. A 404 owns no post and until
 *      v7.8.1 took the "index, follow" default; the 404 status already keeps
 *      it out of the index, so the tag agrees with it. "follow" keeps link
 *      discovery.
 *   3. SITE-WIDE SWITCH WINS. Settings → Reading → "Discourage search engines"
 *      (blog_public = 0) is the staging safety switch -> "noindex, nofollow".
 *      Core implements it ONLY through wp_robots(), which this theme unhooks
 *      (functions.php), so this value must carry it, or a discouraged site
 *      publishes "index". The test and the value match core's own
 *      wp_robots_noindex() -> wp_robots_no_robots().
 *
 * OUTSIDE A FRONT-END REQUEST — the admin, REST, cron, or anything that runs
 * before the main query (the 'wp' action) — there is no search or 404
 * context, so step 2 is skipped and the result is field -> blog_public only.
 * Called after 'wp' on a search or 404 page, step 2 applies to whatever ID is
 * passed, exactly as it does in header.php.
 *
 * @param  int $post_id The post that owns the <head>; 0 for none.
 * @return string       The robots value, e.g. "index, follow".
 */
function roci_effective_robots( $post_id ) {

    $robots = $post_id ? roci_get_field( 'roci_robots', $post_id ) : '';
    $robots = $robots ? $robots : 'index, follow';

    if ( did_action( 'wp' ) && ( is_search() || is_404() ) ) {
        $robots = 'noindex, follow';
    }

    if ( ! get_option( 'blog_public' ) ) {
        $robots = 'noindex, nofollow';
    }

    return $robots;
}

/**
 * The content of <meta name="robots">: the effective value, plus the extra
 * directives when that value is indexable (v1.7.0, El Rocinante 8.12.3).
 *
 * WHY. functions.php unhooks core's wp_robots(), and with it core's
 * wp_robots_max_image_preview_large(), which adds "max-image-preview:large"
 * to every indexable page. Without it Google shows only small image previews
 * in Search and Discover. This puts it back, at output only.
 *
 * INDEXABLE means the value contains "index" and not "noindex"
 * (case-insensitive). A noindex value (search, 404, blog_public = 0, a
 * per-page noindex) is returned UNCHANGED and the filter is not called, so
 * those pages print exactly what 8.12.2 printed.
 *
 * roci_robots_extra_directives( array( 'max-image-preview:large' ), $post_id,
 * $robots ) — the directives appended, each after ", ". Non-string and empty
 * entries are dropped; a directive whose name (the part before ":") is
 * already in the value is skipped, so nothing is doubled or contradicted.
 * An empty array prints the effective value alone, exactly as 8.12.2 did.
 * Not memoized.
 *
 * roci_effective_robots() is NOT changed: IndexNow, llms.txt and anything
 * else that compares it read the bare value.
 *
 * @param  int    $post_id The post that owns the <head>; 0 for none.
 * @param  string $robots  The value from roci_effective_robots( $post_id ).
 * @return string          The meta content.
 */
function roci_robots_meta_content( $post_id, $robots ) {
    $robots = (string) $robots;
    $lower  = strtolower( $robots );

    if ( false !== strpos( $lower, 'noindex' ) || false === strpos( $lower, 'index' ) ) {
        return $robots;
    }

    $extra = apply_filters( 'roci_robots_extra_directives', array( 'max-image-preview:large' ), $post_id, $robots );

    foreach ( (array) $extra as $directive ) {
        $directive = is_string( $directive ) ? trim( $directive ) : '';

        if ( '' === $directive ) {
            continue;
        }

        $name = strtolower( trim( strtok( $directive, ':' ) ) );

        if ( '' !== $name && false !== strpos( strtolower( $robots ), $name ) ) {
            continue;
        }

        $robots .= ', ' . $directive;
    }

    return $robots;
}


// ---- OG Description ----
//
// Identical to the trio above, field name swapped. Kept as a separate
// registration rather than a loop over both ids because that is how the
// slug guards in this file read, and because a loop would hide which
// fields are actually covered from anyone grepping for a field name.

// Admin edit form — show the editor what is actually stored.
add_filter( 'rwmb_roci_og_description_field_meta', function( $value, $field, $saved ) {
    return roci_seo_decode_entities( $value );
}, 10, 3 );

// Data layer — roci_get_field() / rwmb_meta() reads.
add_filter( 'rwmb_roci_og_description_get_value', function( $value ) {
    return roci_seo_decode_entities( $value );
}, 10, 1 );

// Save path — the raw ampersand must survive to wp_postmeta.
add_filter( 'rwmb_roci_og_description_value', function( $new, $field, $old, $object_id ) {
    // Same guard the slug field carries above: on REST/Gutenberg saves
    // where the input is absent, MB Pro passes the $field CONFIG ARRAY
    // as the value. Reject anything that is not a real scalar string so
    // the serialized config can never persist to meta.
    if ( ! is_string( $new ) ) {
        return is_string( $old ) ? $old : '';
    }

    // DECODE FIRST, SANITIZE SECOND. sanitize_text_field() leaves a bare
    // & alone, which is exactly what this fix depends on — so decoding
    // ahead of it lets the raw ampersand reach the DB. Reversing the two
    // would sanitize an already-encoded string and store the encoding.
    return sanitize_text_field( roci_seo_decode_entities( $new ) );
}, 10, 4 );