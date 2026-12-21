<!DOCTYPE html>
<?php
/**
 * Header Template — Site Head & Navigation
 *
 * Outputs the full <head> block including SEO meta, OG tags,
 * Twitter Card, schema JSON-LD, and the primary navigation.
 * Nav output is controlled per child theme via do_action('roci_nav').
 * Site-level business JSON-LD is filterable via apply_filters('roci_schema_data');
 * its @type resolves from roci_business_types() (inc/schema/business-types.php)
 * and is emitted as [ type, "Organization" ] (v2.5.1; a lone "Organization" stays a string;
 * TouristAttraction is paired with "LocalBusiness" instead, v2.6.0),
 * its sameAs comes from roci_social_links() (v2.7.0) and skips the keys
 * apply_filters('roci_schema_sameas_exclude') lists, and
 * its openingHoursSpecification comes from roci_get_business_hours(), filterable
 * via apply_filters('roci_business_hours') (inc/schema/business-hours.php), and
 * its hasMap (v2.8.0) from roci_maps_link_url(), else roci_maps_embed_url(), and
 * its areaServed (v2.9.0) from Business → Areas Served (region, extra regions,
 * country), added before roci_schema_data, so a child changes or removes it there.
 * The BlogPosting's isPartOf (v2.8.0) references the WebSite node's @id, which
 * this file records with roci_website_schema_id() once that node is filtered.
 * hreflang alternates print only for children that opt into multilingual output
 * with add_theme_support('roci-i18n') (v2.12.0; before, every site printed two
 * self-referential ones), and are filterable there via
 * apply_filters('roci_hreflang_alternates').
 *
 * JSON-LD blocks, in order: the per-page pasted schema (roci_schema_json), the
 * site-level business node (Business → name gate), the WebSite node on every
 * page (v2.6.0; filter roci_website_schema), and on a single post (v2.5.0) a
 * BlogPosting + Person @graph (inc/schema/article-schema.php; filters
 * roci_article_schema_post_types, roci_article_author, roci_article_person_node,
 * roci_article_schema), with article:published_time / article:modified_time.
 * FAQPage is no longer printed here (v2.6.0): it prints in the body where the
 * FAQ renders, through jw_faq_schema().
 * Robots (v2.6.0) come from roci_effective_robots() (inc/metabox/metabox-seo-fields.php).
 * twitter:image:alt (v2.8.1) follows twitter:image, with og:image:alt's value.
 * v2.10.0 (El Rocinante 8.12.3): the robots meta prints
 * roci_robots_meta_content() (+ "max-image-preview:large" on an indexable
 * page; filter roci_robots_extra_directives), and og:type is "article" only on
 * roci_is_article_route(), the BlogPosting's own test, else "website" (filter
 * roci_og_type).
 * v2.11.0 (El Rocinante 8.12.4): the whole SEO block (meta through the Article
 * JSON-LD) is skipped while roci_seo_plugin_active() (inc/seo-plugins.php);
 * with no SEO plugin the output is byte-identical to 2.10.0.
 * v2.12.0 (El Rocinante 8.17.1): hreflang only with roci-i18n.
 * v2.13.0 (El Rocinante 8.29.0): numberOfRooms, petsAllowed and
 * amenityFeature print only on a lodging type (roci_business_type_is_lodging()).
 *
 * File:    header.php
 * Version: 2.13.0
 * Updated: 2026-12-21
 *
 * @package ElRocinante
 */
?>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <?php
    // ============================================================
    // SEO — META, OG, TWITTER, SCHEMA
    // ============================================================

    // SEO PLUGIN GUARD (v2.11.0, El Rocinante 8.12.4). Everything from here to
    // wp_head() is SEO output. While an SEO plugin is active
    // (roci_seo_plugin_active(), inc/seo-plugins.php) none of it runs or
    // prints; the plugin owns the <head>. The matching endif sits in the
    // wp_head() tag, so with no plugin the output is byte-identical.
    if ( ! roci_seo_plugin_active() ) :

    // --------------------------------------------------------
    // WHICH POST OWNS THIS <head>
    //
    // Every per-post read below (title, description, canonical, robots, OG,
    // schema) is keyed to $roci_post_id, so it must name the post the URL is
    // actually about.
    //
    // ⚠ get_the_ID() IS WRONG ON THE POSTS PAGE. There the global post is the
    // FIRST POST IN THE LOOP, so the archive used to publish that post's title,
    // canonical and schema as its own. The posts page is a real Page whose ID
    // lives in page_for_posts, so that is what it reads now.
    //
    //   posts page (is_home && ! is_front_page) -> page_for_posts
    //   singular (incl. a static front page)    -> get_queried_object_id()
    //   everything else                         -> 0 — NO post (v7.0.0)
    //
    // ⚠ "EVERYTHING ELSE" OWNS NO POST (v7.0.0). Search, archives (CPT, term,
    // date, author), 404 and a front page that lists posts used to take
    // get_the_ID() — which on a listing route is the FIRST POST IN THE LOOP — so
    // a search page published the first result's title, description,
    // canonical, hreflang, OG and pasted schema as its own. Now $roci_post_id
    // is 0 there and EVERY per-post read below is SKIPPED behind
    // `$roci_post_id ? … : ''`. Passing 0 is not enough on its own:
    // roci_get_field(), get_the_title(), get_permalink() and
    // has_post_thumbnail() all fall back to the global post for an empty ID.
    // Those routes take site defaults and a route-level canonical instead (see
    // CANONICAL). The queried object there can be a TERM, and a term ID must
    // never reach a post-meta lookup. The page_for_posts branch also requires
    // the option to be set.
    //
    // ⚠ The pre_get_document_title filter in functions.php resolves its ID the
    // same way for the <title> tag. Change one, change both.
    // --------------------------------------------------------
    $roci_posts_page_id = (int) get_option( 'page_for_posts' );

    if ( is_home() && ! is_front_page() && $roci_posts_page_id ) {
        $roci_post_id = $roci_posts_page_id;
    } elseif ( is_singular() ) {
        $roci_post_id = get_queried_object_id();
    } else {
        $roci_post_id = 0; // no post owns a listing route — see the note above
    }

    // --------------------------------------------------------
    // META TITLE
    // --------------------------------------------------------
    $roci_meta_title = $roci_post_id ? roci_get_field( 'roci_meta_title', $roci_post_id ) : '';
    $roci_site_name  = roci_setting( 'business', 'name', get_bloginfo( 'name' ) );
    // Keyed to $roci_post_id, not the global post: on the posts page the global
    // is the first post. With no post (a listing route), the document title
    // core builds ("Search Results for …", the archive title) stands in.
    $roci_title      = $roci_meta_title ? $roci_meta_title : ( $roci_post_id ? get_the_title( $roci_post_id ) : wp_get_document_title() );

    // --------------------------------------------------------
    // META DESCRIPTION
    // --------------------------------------------------------
    $roci_meta_desc    = $roci_post_id ? roci_get_field( 'roci_meta_description', $roci_post_id ) : '';
    $roci_default_desc = roci_setting( 'seo', 'default_meta_description' );
    $roci_description  = $roci_meta_desc ? $roci_meta_desc : $roci_default_desc;

    // --------------------------------------------------------
    // OG TITLE / DESCRIPTION
    // Per-page social-share overrides. Both fields are blank by
    // default, so a page with nothing set inherits the SEO title
    // and description silently.
    // Twitter inherits these — there are no separate Twitter fields.
    // --------------------------------------------------------
    $roci_og_title_field = $roci_post_id ? roci_get_field( 'roci_og_title', $roci_post_id ) : '';
    $roci_og_title       = $roci_og_title_field ? $roci_og_title_field : $roci_title;

    $roci_og_desc_field  = $roci_post_id ? roci_get_field( 'roci_og_description', $roci_post_id ) : '';
    $roci_og_description = $roci_og_desc_field ? $roci_og_desc_field : $roci_description;

    // --------------------------------------------------------
    // CANONICAL
    //
    // A post: its field, else its permalink — unchanged. A listing route
    // (v7.0.0) gets a ROUTE canonical, never a post's:
    //   search, 404                    -> none (WP convention; the tag, og:url,
    //                                     twitter:url and the hreflang default
    //                                     are then omitted)
    //   CPT archive                    -> the archive URL
    //   term archive                   -> the term URL
    //   front page that lists posts    -> home_url( '/' )
    //   anything else (a re-enabled date/author archive) -> none
    // Page 2+ of an archive or of the posts page self-canonicalises to its
    // own paged URL (get_pagenum_link, unescaped — esc_url() runs at output).
    // Page 1 of the posts page is unchanged.
    // --------------------------------------------------------
    if ( $roci_post_id ) {
        $roci_canonical_field = roci_get_field( 'roci_canonical', $roci_post_id );
        $roci_canonical       = $roci_canonical_field ? $roci_canonical_field : get_permalink( $roci_post_id );
    } elseif ( is_search() || is_404() ) {
        $roci_canonical = '';
    } elseif ( is_post_type_archive() ) {
        $roci_archive_type = get_query_var( 'post_type' );
        $roci_archive_type = is_array( $roci_archive_type ) ? reset( $roci_archive_type ) : $roci_archive_type;
        $roci_canonical    = $roci_archive_type ? get_post_type_archive_link( $roci_archive_type ) : '';
    } elseif ( is_tax() || is_category() || is_tag() ) {
        $roci_term_link = get_term_link( get_queried_object() );
        $roci_canonical = is_wp_error( $roci_term_link ) ? '' : $roci_term_link;
    } elseif ( is_home() && is_front_page() ) {
        $roci_canonical = home_url( '/' );
    } else {
        $roci_canonical = '';
    }

    $roci_paged = (int) get_query_var( 'paged' );
    if ( $roci_paged > 1 && $roci_canonical && ( is_home() || is_archive() ) ) {
        $roci_canonical = get_pagenum_link( $roci_paged, false );
    }

    // One type from here on: a URL string, or '' for "no canonical".
    $roci_canonical = $roci_canonical ? (string) $roci_canonical : '';

    // --------------------------------------------------------
    // ROBOTS — roci_effective_robots() (inc/metabox/metabox-seo-fields.php)
    //
    // ORDER: per-page field -> search / 404 -> blog_public; the site-wide
    // switch stays LAST. The rule and its reasons live with the helper.
    // (Before v7.0.0 the search page also borrowed the FIRST RESULT's own
    // field; it now owns no post and takes the default before the override.)
    // --------------------------------------------------------
    $roci_robots = roci_effective_robots( $roci_post_id );

    // The printed content (v2.10.0, El Rocinante 8.12.3): + the extra
    // directives ("max-image-preview:large", filter
    // roci_robots_extra_directives) on an indexable value only. A noindex
    // value prints unchanged. $roci_robots itself stays the bare value.
    $roci_robots_content = roci_robots_meta_content( $roci_post_id, $roci_robots );

    // --------------------------------------------------------
    // ARTICLE ROUTE + og:type (v2.10.0, El Rocinante 8.12.3)
    //
    // roci_is_article_route() (inc/schema/article-schema.php) is the ONE test
    // for og:type "article", the article:* times and the BlogPosting node, so
    // the three can never disagree: singular, post type in
    // roci_article_schema_post_types() (default array( 'post' )). Before
    // 8.12.3 og:type used is_single(), so a CPT single (a tour, a charter, a
    // case study) said "article" with no article:* tags and no BlogPosting.
    // Everything else is "website". roci_og_type( $type, $post_id ) has the
    // last word; an empty or non-string return falls back to the default.
    // --------------------------------------------------------
    $roci_is_article = roci_is_article_route();
    $roci_og_type    = apply_filters( 'roci_og_type', $roci_is_article ? 'article' : 'website', $roci_post_id );
    $roci_og_type    = ( is_string( $roci_og_type ) && '' !== trim( $roci_og_type ) ) ? trim( $roci_og_type ) : ( $roci_is_article ? 'article' : 'website' );

    // --------------------------------------------------------
    // OG IMAGE
    // Priority: OG Image field → Featured Image → Site Default
    // --------------------------------------------------------
    $roci_og_image_url    = '';
    $roci_og_image_att_id = 0; // attachment ID of the image that won the URL race (0 = none / site default)

    // 1. OG Image field (Metabox)
    $roci_og_image_field = $roci_post_id ? roci_get_field( 'roci_og_image', $roci_post_id ) : '';
    if ( $roci_og_image_field ) {
        $roci_og_image_ids = array_keys( $roci_og_image_field );
        if ( ! empty( $roci_og_image_ids ) ) {
            $roci_og_image_att_id = $roci_og_image_ids[0];
            $roci_og_image_url    = wp_get_attachment_image_url( $roci_og_image_att_id, 'full' );
        }
    }

    // 2. Featured Image fallback (a post only — has_post_thumbnail( 0 ) would
    //    read the global post, i.e. the first result on a listing route)
    if ( ! $roci_og_image_url && $roci_post_id && has_post_thumbnail( $roci_post_id ) ) {
        $roci_og_image_att_id = get_post_thumbnail_id( $roci_post_id );
        $roci_og_image_url    = get_the_post_thumbnail_url( $roci_post_id, 'full' );
    }

    // 3. Site default fallback (Theme Settings → SEO)
    if ( ! $roci_og_image_url ) {
        $roci_og_image_att_id = 0; // site default is a bare URL — no attachment
        $roci_og_image_url    = roci_setting( 'seo', 'default_og_image' );
    }

    // --------------------------------------------------------
    // OG IMAGE TYPE / WIDTH / HEIGHT — from the real image (v7.0.0)
    //
    // These were hardcoded image/webp, 1200 × 630 whatever the image was. Now:
    //   an attachment (field or featured image) -> its stored mime type, and
    //     the width/height of its 'full' file from attachment metadata (the
    //     file the URL names — a -scaled copy IS 'full');
    //   the site default (a bare URL, no attachment) -> mime from the file
    //     extension, and NO width/height: they cannot be known honestly.
    // A tag whose value cannot be determined is omitted, never guessed.
    // --------------------------------------------------------
    $roci_og_image_type = '';
    $roci_og_image_w    = 0;
    $roci_og_image_h    = 0;

    if ( $roci_og_image_att_id ) {
        $roci_og_image_type = (string) get_post_mime_type( $roci_og_image_att_id );
        $roci_og_image_meta = wp_get_attachment_metadata( $roci_og_image_att_id );
        if ( ! empty( $roci_og_image_meta['width'] ) && ! empty( $roci_og_image_meta['height'] ) ) {
            $roci_og_image_w = (int) $roci_og_image_meta['width'];
            $roci_og_image_h = (int) $roci_og_image_meta['height'];
        }
    } elseif ( $roci_og_image_url ) {
        $roci_og_image_ft   = wp_check_filetype( strtok( $roci_og_image_url, '?' ) );
        $roci_og_image_type = $roci_og_image_ft['type'] ? $roci_og_image_ft['type'] : '';
    }

    // --------------------------------------------------------
    // OG IMAGE ALT
    // Priority: typed field → attachment alt of the winning image
    //           → meta description → meta title
    // --------------------------------------------------------
    $roci_og_image_alt = $roci_post_id ? roci_get_field( 'roci_og_image_alt', $roci_post_id ) : '';

    if ( ! $roci_og_image_alt && $roci_og_image_att_id ) {
        $roci_og_image_alt = get_post_meta( $roci_og_image_att_id, '_wp_attachment_image_alt', true );
    }
    if ( ! $roci_og_image_alt ) {
        $roci_og_image_alt = $roci_description;
    }
    if ( ! $roci_og_image_alt ) {
        $roci_og_image_alt = $roci_title;
    }

    // --------------------------------------------------------
    // SCHEMA JSON-LD — per-page, author-pasted
    //
    // Resolved here, emitted below. The order is read → expand →
    // validate, and it is load-bearing: the stored field may contain
    // {{home}}, which is not valid JSON on its own, so the check runs on
    // the EXPANDED string. Validating the raw field would reject every
    // correctly tokenized paste.
    //
    // Both helpers live in inc/schema/schema-tokens.php — the same pair
    // the SEO Health panel mirrors client-side.
    //
    // A FOURTH STEP, OUTPUT: roci_schema_json_for_output() decodes the HTML
    // entities kses stores in the field (every & is saved as &amp;), so the
    // JSON-LD carries a literal "&", and rewrites "</" to "<\/" so no value
    // can close the script tag. It returns '' on any failure, which is
    // emitted exactly like an invalid paste: skipped with the comment below.
    // --------------------------------------------------------
    $roci_schema          = $roci_post_id ? roci_get_field( 'roci_schema_json', $roci_post_id ) : '';
    $roci_schema_expanded = roci_expand_schema_tokens( $roci_schema );
    $roci_schema_valid    = roci_schema_json_is_valid( $roci_schema );
    $roci_schema_output   = $roci_schema_valid ? roci_schema_json_for_output( $roci_schema_expanded ) : '';

    // --------------------------------------------------------
    // HREFLANG — only with roci-i18n (v2.12.0, El Rocinante 8.17.1)
    //
    // roci-i18n is OPT-IN, and since v2.12.0 hreflang is printed ONLY on a
    // site that declares it. A child that does not call
    // add_theme_support('roci-i18n') prints no hreflang <link> at all. Before
    // 2.12.0 every site printed the two self-referential alternates below (its
    // own locale + x-default, both the canonical), which tell a search engine
    // nothing on a single-language site. The <!-- hreflang --> banner still
    // prints, so the <head> is otherwise byte-identical.
    //
    // On an opted-in site the two self-referential entries are still the
    // DEFAULT the filter receives, exactly as before.
    //
    // The gate is the FLAG, never plugin-presence — installing a multilingual
    // plugin (e.g. Polylang) for any unrelated reason must never alter a
    // non-opted child's <head>. Only an explicit opt-in reaches the filter.
    //
    // An opted-in child hooks roci_hreflang_alternates and returns the real
    // per-language alternates — guarding on the plugin actually being present
    // (e.g. function_exists('pll_the_languages')) so a misconfigured opt-in
    // with the plugin absent falls back to this safe self-referential stub
    // rather than emitting nothing. Returning an empty array defers hreflang
    // entirely to whatever the plugin emits via wp_head().
    //
    // ⚠ CONTRACT (v7.0.0): THE DEFAULT IS EMPTY WHEN THERE IS NO CANONICAL —
    // search and 404 (see CANONICAL). An alternate needs a URL, so on those
    // routes roci_hreflang_alternates receives array() instead of the two
    // self-referential entries (which, before v7.0.0, pointed at the first
    // search result). The filter is still called, so an opted-in child can
    // supply alternates of its own there.
    // --------------------------------------------------------
    $roci_hreflang_default = array();

    if ( '' !== $roci_canonical ) {
        $roci_hreflang_default = array(
            array(
                'hreflang' => str_replace( '_', '-', get_locale() ),
                'href'     => $roci_canonical,
            ),
            array(
                'hreflang' => 'x-default',
                'href'     => $roci_canonical,
            ),
        );
    }

    if ( current_theme_supports( 'roci-i18n' ) ) {
        $roci_hreflang_alternates = apply_filters( 'roci_hreflang_alternates', $roci_hreflang_default );
    } else {
        $roci_hreflang_alternates = array();
    }

    // NO EMPTY content="" (v2.2.1). Below, every tag whose value can come out
    // empty is printed only when that value is non-empty after trim():
    // description, og:title, og:description, og:site_name, og:image:alt,
    // twitter:title, twitter:description, twitter:image:alt. (A listing route with no site-default
    // description used to print <meta name="description" content="">.) The
    // guards sit at column 0 so they print nothing: wherever a value is
    // non-empty the output is byte-identical. Tags that can never be empty —
    // robots (always defaulted), og:type, og:locale — stay unguarded.
    //
    // twitter:card follows the image (v2.2.1): summary_large_image when there
    // is one (the same test that prints twitter:image, so byte-identical
    // there), summary when there is not — a large-image card with no image
    // is a contradiction.
    //
    // twitter:image:alt (v2.8.1) — directly after twitter:image, inside the same
    // image test, with og:image:alt's value and escaping ($roci_og_image_alt,
    // esc_attr()); printed only while that alt is non-empty after trim(), so a
    // card never carries an empty description. No image → neither tag.
    ?>

    <!-- Meta -->
<?php if ( '' !== trim( (string) $roci_description ) ) : ?>
    <meta name="description" content="<?php echo esc_attr( $roci_description ); ?>">
<?php endif; ?>
    <meta name="robots" content="<?php echo esc_attr( $roci_robots_content ); ?>">
<?php if ( '' !== $roci_canonical ) : ?>
    <link rel="canonical" href="<?php echo esc_url( $roci_canonical ); ?>">
<?php endif; ?>

    <!-- hreflang -->
<?php foreach ( $roci_hreflang_alternates as $roci_alt ) : ?>
    <link rel="alternate" hreflang="<?php echo esc_attr( $roci_alt['hreflang'] ); ?>" href="<?php echo esc_url( $roci_alt['href'] ); ?>">
<?php endforeach; ?>

    <!-- Open Graph -->
    <meta property="og:type" content="<?php echo esc_attr( $roci_og_type ); ?>">
<?php if ( '' !== trim( (string) $roci_og_title ) ) : ?>
    <meta property="og:title" content="<?php echo esc_attr( $roci_og_title ); ?>">
<?php endif; ?>
<?php if ( '' !== trim( (string) $roci_og_description ) ) : ?>
    <meta property="og:description" content="<?php echo esc_attr( $roci_og_description ); ?>">
<?php endif; ?>
<?php if ( '' !== $roci_canonical ) : ?>
    <meta property="og:url" content="<?php echo esc_url( $roci_canonical ); ?>">
<?php endif; ?>
<?php if ( '' !== trim( (string) $roci_site_name ) ) : ?>
    <meta property="og:site_name" content="<?php echo esc_attr( $roci_site_name ); ?>">
<?php endif; ?>
    <meta property="og:locale" content="<?php echo esc_attr( get_locale() ); ?>">
    <?php if ( $roci_og_image_url ) : ?>
    <meta property="og:image" content="<?php echo esc_url( $roci_og_image_url ); ?>">
<?php if ( '' !== trim( (string) $roci_og_image_alt ) ) : ?>
    <meta property="og:image:alt" content="<?php echo esc_attr( $roci_og_image_alt ); ?>">
<?php endif; ?>
<?php if ( $roci_og_image_w && $roci_og_image_h ) : ?>
    <meta property="og:image:width" content="<?php echo (int) $roci_og_image_w; ?>">
    <meta property="og:image:height" content="<?php echo (int) $roci_og_image_h; ?>">
<?php endif; ?>
<?php if ( '' !== $roci_og_image_type ) : ?>
    <meta property="og:image:type" content="<?php echo esc_attr( $roci_og_image_type ); ?>">
<?php endif; ?>
    <?php endif; ?>
<?php
// article:published_time / article:modified_time (v2.5.0) — on the same routes
// as the BlogPosting node below (roci_is_article_route(), inc/schema/
// article-schema.php; $roci_is_article, set with og:type above, v2.10.0).
// Modified is always the real post_modified.
$roci_article_times = $roci_is_article ? roci_article_times( get_queried_object_id() ) : array( 'published' => '', 'modified' => '' );
?>
<?php if ( '' !== $roci_article_times['published'] ) : ?>
    <meta property="article:published_time" content="<?php echo esc_attr( $roci_article_times['published'] ); ?>">
<?php endif; ?>
<?php if ( '' !== $roci_article_times['modified'] ) : ?>
    <meta property="article:modified_time" content="<?php echo esc_attr( $roci_article_times['modified'] ); ?>">
<?php endif; ?>

    <!-- Twitter Card -->
    <meta name="twitter:card" content="<?php echo $roci_og_image_url ? 'summary_large_image' : 'summary'; ?>">
<?php if ( '' !== trim( (string) $roci_og_title ) ) : ?>
    <meta name="twitter:title" content="<?php echo esc_attr( $roci_og_title ); ?>">
<?php endif; ?>
<?php if ( '' !== trim( (string) $roci_og_description ) ) : ?>
    <meta name="twitter:description" content="<?php echo esc_attr( $roci_og_description ); ?>">
<?php endif; ?>
<?php if ( '' !== $roci_canonical ) : ?>
    <meta name="twitter:url" content="<?php echo esc_url( $roci_canonical ); ?>">
<?php endif; ?>
    <?php if ( $roci_og_image_url ) : ?>
    <meta name="twitter:image" content="<?php echo esc_url( $roci_og_image_url ); ?>">
<?php if ( '' !== trim( (string) $roci_og_image_alt ) ) : ?>
    <meta name="twitter:image:alt" content="<?php echo esc_attr( $roci_og_image_alt ); ?>">
<?php endif; ?>
    <?php endif; ?>

    <?php if ( $roci_schema ) : ?>
        <?php if ( '' !== $roci_schema_output ) : ?>
    <!-- Schema JSON-LD — Page Level (Metabox) -->
    <script type="application/ld+json">
    <?php echo $roci_schema_output; ?>
    </script>
        <?php else : ?>
    <!-- schema-json invalid, skipped -->
        <?php endif; ?>
    <?php endif; ?>

    <?php
    $roci_biz_name     = roci_setting( 'business', 'name' );
    $roci_biz_phone    = roci_setting( 'business', 'phone' );
    $roci_biz_email    = roci_setting( 'business', 'email' );
    $roci_biz_street   = roci_setting( 'business', 'street' );
    $roci_biz_locality = roci_setting( 'business', 'locality' );
    $roci_biz_region   = roci_setting( 'business', 'region' );
    $roci_biz_postal   = roci_setting( 'business', 'postal' );
    $roci_biz_country  = roci_setting( 'business', 'country' );
    $roci_biz_schema_image = roci_setting( 'business', 'schema_image' );
    $roci_biz_price_range  = roci_setting( 'business', 'price_range' );
    $roci_biz_description  = roci_setting( 'business', 'description' );
    $roci_biz_latitude     = roci_setting( 'business', 'latitude' );
    $roci_biz_longitude    = roci_setting( 'business', 'longitude' );
    $roci_biz_rooms        = roci_setting( 'business', 'numberOfRooms' );
    $roci_biz_pets         = roci_setting( 'business', 'petsAllowed', '0' );

    // array() default, not '': roci_setting() hands back its default for an
    // unset key, and foreach over a string is a fatal. The (array) cast at
    // the loop below is the second belt.
    $roci_biz_amenities    = roci_setting( 'business', 'amenities', array() );

    // Areas Served (v2.9.0, El Rocinante 8.12.0). The extra regions are a
    // LIST (the sanitiser splits the textarea on save), so they take the
    // same array() default as amenities, for the same reason.
    $roci_biz_area_region  = roci_setting( 'business', 'area_served_region' );
    $roci_biz_area_country = roci_setting( 'business', 'area_served_country' );
    $roci_biz_area_extra   = roci_setting( 'business', 'area_served_extra', array() );

    /*
     * @type resolved from the business type map, not hardcoded.
     *
     * inc/schema/business-types.php is the single source; the Business tab
     * and the settings sanitiser read the same function, so a child adding a
     * vertical through roci_business_types gets it here for free.
     *
     * An unset or unrecognised slug falls back to LocalBusiness — what this
     * file emitted before the map existed, so a site that has never opened
     * the Business tab is unchanged.
     */
    $roci_business_type_map = roci_business_types();
    $roci_biz_type          = roci_setting( 'business', 'type', 'general' );
    $roci_schema_type       = isset( $roci_business_type_map[ $roci_biz_type ]['schema'] )
        ? $roci_business_type_map[ $roci_biz_type ]['schema']
        : 'LocalBusiness';

    /*
     * MULTI-TYPED WITH Organization (v2.5.1).
     *
     * The node is emitted as [ "<business type>", "Organization" ], same @id,
     * same properties. LocalBusiness, LodgingBusiness and Restaurant are
     * already Organization subtypes in schema.org, so this asserts nothing new
     * for a parser that walks the hierarchy — but some tools (Ahrefs AI
     * Discoverability among them) only match the literal string
     * "Organization" and otherwise report the site as having no Organization
     * node.
     *
     * THE ONE EXCEPTION, TouristAttraction (v2.6.0): it is a Place, not an
     * Organization, so it is paired with LocalBusiness instead —
     * [ "TouristAttraction", "LocalBusiness" ]. LocalBusiness is both a Place
     * and an Organization subtype, so the node is still an Organization to a
     * parser that walks the hierarchy, and the business properties
     * (telephone, priceRange, openingHoursSpecification) are valid on it.
     *
     * A type that is ALREADY "Organization" stays a single string: never
     * [ "Organization", "Organization" ].
     *
     * Set before roci_schema_data, so a callback receives the array and may
     * still change it, or put a single string back.
     */
    if ( 'Organization' === $roci_schema_type ) {
        $roci_schema_type_out = $roci_schema_type;
    } elseif ( 'TouristAttraction' === $roci_schema_type ) {
        $roci_schema_type_out = array( $roci_schema_type, 'LocalBusiness' );
    } else {
        $roci_schema_type_out = array( $roci_schema_type, 'Organization' );
    }

    /*
     * The field keys THIS type declares — the emit gate for type-specific
     * properties below.
     *
     * Gating on the map rather than on a hardcoded slug matters for two
     * reasons. First, numberOfRooms and petsAllowed are LodgingBusiness
     * properties and are not valid on Restaurant or TouristAttraction, so
     * they must not leak onto another vertical. Second — and this is the
     * case that actually happens — the settings tab deliberately keeps every
     * group submitting even while hidden, so a site that was lodging, filled
     * these in, then switched to Restaurant STILL HAS THOSE VALUES STORED.
     * Without this gate they would keep publishing on the new type.
     *
     * Reading the map here also keeps the render gate and the emit gate on
     * the same source: a child vertical declaring 'numberOfRooms' gets both
     * the input and the emission with no edit to either file.
     */
    $roci_type_fields = isset( $roci_business_type_map[ $roci_biz_type ]['fields'] ) && is_array( $roci_business_type_map[ $roci_biz_type ]['fields'] )
        ? $roci_business_type_map[ $roci_biz_type ]['fields']
        : array();

    /*
     * LODGING ONLY (v2.13.0, El Rocinante 8.29.0). numberOfRooms, petsAllowed
     * and amenityFeature print only on a lodging type
     * (roci_business_type_is_lodging()), even when another type declares the
     * field: a child vertical that borrows the input, or leftover test data,
     * never reaches a tour operator's or a restaurant's node. Removing the
     * three from the declared list here is the whole gate; the emit blocks
     * below are unchanged.
     */
    if ( ! roci_business_type_is_lodging( $roci_biz_type ) ) {
        $roci_type_fields = array_values( array_diff( $roci_type_fields, array( 'numberOfRooms', 'petsAllowed', 'amenities' ) ) );
    }

    /*
     * sameAs — iterated from roci_social_platforms(), not written out.
     *
     * This was eight literal roci_setting() calls, which meant a
     * child-registered platform could never reach the structured data even
     * once saving was fixed — the third of three hardcoded copies of the
     * same list. The getter is now the only source.
     *
     * DECLARATION ORDER IN THE GETTER IS THE EMISSION ORDER HERE. Since
     * El Rocinante 8.7.2 the two business listings lead (google_business,
     * bing_places), then the original eight facebook → tripadvisor in their
     * old order, so a site with neither listing set emits the same sameAs.
     *
     * array_filter() drops platforms with no URL saved; array_values()
     * reindexes so the result encodes as a JSON list rather than an object
     * keyed by the surviving positions.
     *
     * SAVED IS NOT PUBLISHED (v2.3.0). A key listed by
     * roci_schema_sameas_exclude() is skipped: sameAs asserts an identity, and
     * a chat link (WhatsApp, by default) is a contact channel, not a profile.
     * The value stays saved and readable through roci_setting() for the
     * site's own contact links. The same getter drives the Social tab's note,
     * so the two cannot disagree.
     */
    /*
     * v2.7.0 (El Rocinante 8.7.0): read through roci_social_links(), the one
     * social reader. Same order (the platform list), same exclusions
     * (roci_schema_sameas_exclude() is passed as 'exclude', so a child that
     * adds a chat platform there still keeps it out; WhatsApp is also left
     * out by roci_social_links() itself), same values (returned as stored).
     * Byte-identical JSON-LD for every stored http(s) URL. The intended
     * difference: a stored '#' or non-http(s) value no longer reaches sameAs,
     * and a filled Google Business Profile adds one entry at the end.
     */
    $roci_same_as = array_values( wp_list_pluck(
        roci_social_links( array( 'exclude' => roci_schema_sameas_exclude() ) ),
        'url'
    ) );

    if ( $roci_biz_name ) :
        $roci_address_parts = array_filter( [
            'streetAddress'   => $roci_biz_street,
            'addressLocality' => $roci_biz_locality,
            'addressRegion'   => $roci_biz_region,
            'postalCode'      => $roci_biz_postal,
            'addressCountry'  => $roci_biz_country,
        ] );

        $roci_local_schema = [
            '@context'  => 'https://schema.org',
            '@type'     => $roci_schema_type_out,
            '@id'       => home_url( '/#organization' ),
            'name'      => $roci_biz_name,
            'url'       => home_url( '/' ),
            'telephone' => $roci_biz_phone,
            'email'     => $roci_biz_email,
            'sameAs'    => $roci_same_as,
        ];

        // NO EMPTY "sameAs": [] (v2.3.0). The key stays in the base array so
        // the key order is unchanged whenever it has values; with no profile
        // URL saved it is removed, like every other gated key in this block.
        if ( ! $roci_same_as ) {
            unset( $roci_local_schema['sameAs'] );
        }

        /*
         * LOGO — the brand mark, sourced from the Site Icon (favicon).
         *
         * ADDITIVE, NOT A REPLACEMENT FOR image. The two are different
         * assertions and both belong here: image is the business photo,
         * logo is the mark. They emit side by side.
         *
         * SOURCE IS site_icon, DELIBERATELY — NOT custom_logo. Every site in
         * this network uses the same mark for both, and the Site Icon is a
         * PNG while the Site Logo is an SVG. schema.org logo wants a raster
         * the crawler can rely on, and an SVG also resolves unreliably
         * through the image-size pipeline because it carries no dimension
         * metadata. The favicon is the dependable copy of the same mark.
         * The Footer tab's logo_url is a third, unrelated field — not this.
         *
         * Stored as an ATTACHMENT ID, so it resolves to an absolute URL
         * here. No favicon set = id 0 = key omitted, per the idiom below.
         */
        $roci_logo_id  = (int) get_option( 'site_icon', 0 );
        $roci_logo_url = $roci_logo_id ? wp_get_attachment_image_url( $roci_logo_id, 'full' ) : '';

        // SVG FALLBACK (v7.0.0, defensive) — the loader's two-step. Where core
        // cannot resolve an SVG through the image-size pipeline it returns
        // false; the bare attachment URL is then the honest answer. Runs only
        // when the first call fails, so every resolvable image is unchanged.
        if ( $roci_logo_id && ! $roci_logo_url ) {
            $roci_logo_url = wp_get_attachment_url( $roci_logo_id );
        }
        if ( $roci_logo_url ) {
            $roci_local_schema['logo'] = $roci_logo_url;
        }

        // Only emit image when a Schema Image is set (blank = key omitted by design).
        if ( $roci_biz_schema_image ) {
            $roci_local_schema['image'] = $roci_biz_schema_image;
        }

        // Only emit priceRange when set (blank = key omitted).
        if ( $roci_biz_price_range ) {
            $roci_local_schema['priceRange'] = $roci_biz_price_range;
        }

        // Only emit a PostalAddress node when at least one address part is set.
        if ( $roci_address_parts ) {
            $roci_local_schema['address'] = [ '@type' => 'PostalAddress' ] + $roci_address_parts;
        }

        /*
         * GEO — both coordinates or neither.
         *
         * TWO DELIBERATE DEPARTURES FROM THE address PATTERN ABOVE.
         *
         * 1. The guard is '' !== , not truthiness. Latitude 0 is the equator
         *    and longitude 0 is the Greenwich meridian — both valid, both
         *    falsy. Every other field here is a non-empty string, so if(...)
         *    has always been safe; for these two it is not.
         *
         * 2. Both parts are required, where address emits on ANY one part.
         *    A GeoCoordinates node carrying one coordinate is not partial
         *    data, it is wrong data — it points at a real place that is not
         *    this one. Half-populated emits nothing.
         *
         * THE CAST HAPPENS INSIDE THE GUARD, AND THE ORDER MATTERS. The
         * stored value is a numeric STRING so that '' stays distinguishable
         * from '0'; the test is therefore on the string, and only a value
         * that has already passed it is cast. Casting first would turn ''
         * into 0.0 and silently place the site at Null Island.
         *
         * Casting at all is so the JSON-LD carries unquoted numbers —
         * "latitude": 10.4406, not "10.4406". schema.org accepts Number or
         * Text for these, but Number is the conventional form.
         */
        $roci_geo_parts = array();
        if ( '' !== $roci_biz_latitude ) {
            $roci_geo_parts['latitude'] = (float) $roci_biz_latitude;
        }
        if ( '' !== $roci_biz_longitude ) {
            $roci_geo_parts['longitude'] = (float) $roci_biz_longitude;
        }
        if ( 2 === count( $roci_geo_parts ) ) {
            $roci_local_schema['geo'] = [ '@type' => 'GeoCoordinates' ] + $roci_geo_parts;
        }

        /*
         * hasMap (v2.8.0, El Rocinante 8.11.0) — Business → "Open in Google
         * Maps" link (roci_maps_link_url()), else the Map embed URL
         * (roci_maps_embed_url()), else the key is omitted. Both helpers
         * already reject anything that is not an http(s) / Maps-embed URL.
         *
         * A schema.org Place property. Every built-in type is a Place subtype
         * (LocalBusiness, LodgingBusiness, Restaurant, and TouristAttraction
         * paired with LocalBusiness); the one non-Place @type this file knows,
         * a lone "Organization" from a child's roci_business_types entry, is
         * skipped. Any other non-Place child type unsets it in
         * roci_schema_data, as with openingHoursSpecification.
         */
        $roci_has_map = roci_maps_link_url();
        if ( '' === $roci_has_map ) {
            $roci_has_map = roci_maps_embed_url();
        }
        if ( '' !== $roci_has_map && 'Organization' !== $roci_schema_type ) {
            $roci_local_schema['hasMap'] = $roci_has_map;
        }

        // Only emit description when set (blank = key omitted, as above).
        if ( '' !== $roci_biz_description ) {
            $roci_local_schema['description'] = $roci_biz_description;
        }

        /*
         * OPENING HOURS → openingHoursSpecification[] (v2.3.0).
         *
         * UNIVERSAL, NOT GATED BY $roci_type_fields. Every built-in @type is a
         * schema.org Place, where the property is valid. A child mapping a
         * type to a non-Place @type unsets the key in roci_schema_data.
         *
         * Consecutive days with identical hours share one node; closed and
         * unset days are omitted; no open day at all = key omitted (the
         * builder returns array()), never an empty list. Shape, grouping, 24h
         * and overnight rules: inc/schema/business-hours.php.
         */
        $roci_hours_spec = roci_business_hours_spec( roci_get_business_hours() );
        if ( $roci_hours_spec ) {
            $roci_local_schema['openingHoursSpecification'] = $roci_hours_spec;
        }

        /*
         * TYPE-SPECIFIC PROPERTIES — gated on the vertical declaring them.
         *
         * numberOfRooms follows the usual rule: blank omits the key, and the
         * cast to int keeps the JSON numeric ("numberOfRooms": 12, not
         * "12"), same as the coordinates.
         *
         * petsAllowed is the exception in this file — THE ONLY FIELD THAT
         * EMITS UNCONDITIONALLY once its type declares it. It is stored as a
         * definite '1' or '0' because an unchecked checkbox has no blank
         * state to represent, and both answers are real information worth
         * publishing: "pets not allowed" is as useful to a traveller as
         * "pets allowed". It emits a JSON boolean, not a string.
         */
        if ( in_array( 'numberOfRooms', $roci_type_fields, true ) && '' !== $roci_biz_rooms ) {
            $roci_local_schema['numberOfRooms'] = (int) $roci_biz_rooms;
        }

        if ( in_array( 'petsAllowed', $roci_type_fields, true ) ) {
            $roci_local_schema['petsAllowed'] = ( '1' === $roci_biz_pets );
        }

        /*
         * AMENITIES → amenityFeature[], a list of LocationFeatureSpecification.
         *
         * Built first, assigned only if non-empty — the address idiom, and
         * for the same reason: an empty "amenityFeature": [] is worse than
         * an absent key.
         *
         * BLANK VALUE EMITS true, NOT "". schema.org types PropertyValue's
         * value as Boolean|Number|Text, so both forms are valid, and true is
         * the conventional encoding for "this feature is present". An empty
         * string would read as "the value of this feature is the empty
         * string", which is not what a blank field means. This is the second
         * field after petsAllowed where blank does not mean omit.
         *
         * ⚠ array_values() IS NOT DECORATIVE. wp_json_encode() emits a PHP
         * array as a JSON list ONLY when its keys are sequential from zero;
         * any gap makes it an object — {"0":…,"2":…} instead of […] — which
         * is invalid for a schema.org repeated property. The sanitiser
         * already renumbers on save, so this guards the case where stored
         * data predates it or was written by something else.
         */
        if ( in_array( 'amenities', $roci_type_fields, true ) ) {

            $roci_amenity_nodes = array();

            foreach ( (array) $roci_biz_amenities as $roci_amenity ) {

                if ( ! is_array( $roci_amenity ) || empty( $roci_amenity['name'] ) ) {
                    continue;
                }

                $roci_amenity_value = isset( $roci_amenity['value'] ) ? $roci_amenity['value'] : '';

                $roci_amenity_nodes[] = array(
                    '@type' => 'LocationFeatureSpecification',
                    'name'  => $roci_amenity['name'],
                    'value' => ( '' !== $roci_amenity_value ) ? $roci_amenity_value : true,
                );
            }

            if ( $roci_amenity_nodes ) {
                $roci_local_schema['amenityFeature'] = array_values( $roci_amenity_nodes );
            }
        }

        /*
         * areaServed (v2.9.0, El Rocinante 8.12.0) — Business → Areas Served.
         *
         * ORDER: the Region, then each extra region, then the Country.
         * - Each region is an AdministrativeArea, containedInPlace its Country
         *   (that key is omitted when Country is empty).
         * - The Country closes the list as its own Country node.
         * - No towns: the town is already in the address (addressLocality).
         *
         * Only when at least one of the three is filled. With all three empty
         * the key is never set, so the node is byte-identical to 8.11.3.
         *
         * A region repeated (the extra list, or an extra equal to the Region,
         * compared case-insensitively) is published once, first spelling kept.
         * The sanitiser already dedupes on save; this guards data written by
         * anything else.
         *
         * Valid on every @type this file emits: areaServed is an Organization
         * property, and LocalBusiness is an Organization. A child that wants
         * other areas, or none, changes or unsets the key in roci_schema_data.
         */
        $roci_area_country = trim( (string) $roci_biz_area_country );
        $roci_area_names   = array();
        $roci_area_seen    = array();
        foreach ( array_merge( array( $roci_biz_area_region ), is_array( $roci_biz_area_extra ) ? $roci_biz_area_extra : array() ) as $roci_area_name ) {
            $roci_area_name = is_scalar( $roci_area_name ) ? trim( (string) $roci_area_name ) : '';
            if ( '' === $roci_area_name || isset( $roci_area_seen[ strtolower( $roci_area_name ) ] ) ) {
                continue;
            }
            $roci_area_seen[ strtolower( $roci_area_name ) ] = true;
            $roci_area_names[] = $roci_area_name;
        }

        $roci_area_served = array();
        foreach ( $roci_area_names as $roci_area_name ) {
            $roci_area_node = array(
                '@type' => 'AdministrativeArea',
                'name'  => $roci_area_name,
            );
            if ( '' !== $roci_area_country ) {
                $roci_area_node['containedInPlace'] = array(
                    '@type' => 'Country',
                    'name'  => $roci_area_country,
                );
            }
            $roci_area_served[] = $roci_area_node;
        }
        if ( '' !== $roci_area_country ) {
            $roci_area_served[] = array(
                '@type' => 'Country',
                'name'  => $roci_area_country,
            );
        }
        if ( $roci_area_served ) {
            $roci_local_schema['areaServed'] = $roci_area_served;
        }

        /*
         * roci_schema_data — the site-level JSON-LD, filtered before encode.
         *
         * Receives the fully assembled LocalBusiness array: the base keys
         * (@context, @type, @id, name, url, telephone, email, and sameAs when
         * at least one profile URL survives) plus whichever of logo / image /
         * priceRange / address / geo / hasMap / description /
         * openingHoursSpecification, the type-specific properties and
         * areaServed (v2.9.0) survived their gates above. A child
         * may modify it, add to it, or replace it outright — change '@type' to
         * the vertical it actually is (since v2.5.1 it arrives as an array,
         * [ type, 'Organization' ], unless the type is Organization itself;
         * test it with in_array(), never ===), add aggregateRating, swap a value the
         * Business tab cannot express — and return it. Whatever comes back is
         * what gets encoded. openingHoursSpecification is built in since
         * v2.3.0: a child that sets the key here overwrites the parent's (one
         * PHP key, so no duplicate is possible); set hours in one place only.
         *
         * Returning the array unchanged is the default: with no listener
         * this dispatch is transparent and the emitted JSON-LD is identical
         * to what the parent built. Nothing downstream re-reads the
         * settings, so the filter is the last word.
         *
         * This is the only extension point for site-level structured data.
         * Before it existed, a child that needed a different '@type' had to
         * override header.php — which silently drops the whole <head> SEO,
         * OG, Twitter and per-page schema block with it. See CLAUDE.md §5b.
         */
        $roci_local_schema = apply_filters( 'roci_schema_data', $roci_local_schema );

        // SCRIPT-SAFE (v2.2.2), the same rewrite as jw_faq_schema() and
        // roci_schema_json_for_output(). JSON_UNESCAPED_SLASHES leaves "</"
        // as-is, and a Theme Settings value or a roci_schema_data callback
        // could carry a literal </script>, closing the tag early. "<\/" is a
        // valid JSON escape that parses back to the same string, so output is
        // byte-identical for any data without "</".
    ?>
<!-- Schema JSON-LD — Site Level (Theme Settings) -->
<script type="application/ld+json">
<?php echo str_replace( '</', '<\/', wp_json_encode( $roci_local_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) ); ?>
</script>
    <?php endif; ?>

    <?php
    // --------------------------------------------------------
    // SCHEMA JSON-LD — WEBSITE (v2.6.0, El Rocinante 8.4.0)
    //
    // The site itself, on EVERY front-end page, in its own script, whether or
    // not the site-level node above printed. @id is home/#website, the id
    // other nodes (and pasted page schema) point at; name is the og:site_name
    // value, entities decoded for JSON.
    //
    // publisher references home/#organization ONLY when the site-level node
    // printed (the same Business → name gate), so it never points at a node
    // that is not on the page. No SearchAction.
    //
    // roci_website_schema( $data ) has the last word; an empty return prints
    // nothing. Separate from roci_schema_data, whose contract is unchanged.
    // --------------------------------------------------------
    $roci_website_schema = array(
        '@context'   => 'https://schema.org',
        '@type'      => 'WebSite',
        '@id'        => home_url( '/#website' ),
        'url'        => home_url( '/' ),
        'name'       => html_entity_decode( (string) $roci_site_name, ENT_QUOTES, 'UTF-8' ),
        'inLanguage' => get_bloginfo( 'language' ),
    );

    if ( $roci_biz_name ) {
        $roci_website_schema['publisher'] = array( '@id' => home_url( '/#organization' ) );
    }

    $roci_website_schema = apply_filters( 'roci_website_schema', $roci_website_schema );

    // Recorded for the BlogPosting's isPartOf (v2.8.0, El Rocinante 8.11.0):
    // the @id this node prints with, or '' when it prints nothing or has no
    // string @id. The article block below reads it through the same function.
    roci_website_schema_id(
        ( is_array( $roci_website_schema ) && ! empty( $roci_website_schema ) && isset( $roci_website_schema['@id'] ) && is_string( $roci_website_schema['@id'] ) )
            ? $roci_website_schema['@id']
            : ''
    );
    ?>
<?php if ( is_array( $roci_website_schema ) && ! empty( $roci_website_schema ) ) : ?>
<!-- Schema JSON-LD — WebSite -->
<script type="application/ld+json">
<?php echo str_replace( '</', '<\/', wp_json_encode( $roci_website_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) ); ?>
</script>
<?php endif; ?>

    <?php
    // --------------------------------------------------------
    // FAQPage is NOT printed in <head> (v2.6.0, El Rocinante 8.4.0). It prints
    // in the body, where the FAQ renders: jw_faq_schema(), called by the FAQ
    // part (or a child's own FAQ markup) after the questions. A page whose
    // template shows no FAQ therefore publishes none.
    // --------------------------------------------------------

    // --------------------------------------------------------
    // SCHEMA JSON-LD — ARTICLE (v2.5.0, El Rocinante 8.3.0; graph v2.6.0)
    //
    // A BlogPosting node on a single post (roci_is_article_route(): singular,
    // post type in roci_article_schema_post_types(), default 'post'), built by
    // roci_article_schema_json() in inc/schema/article-schema.php: headline,
    // datePublished, dateModified (the real modified time), author (an @id
    // reference to the Person node printed beside it in one @graph, 8.4.0),
    // publisher (a reference to the site-level
    // #organization node when Business → name is set, else an Organization),
    // image (the featured image), mainEntityOfPage (this canonical) and, since
    // v2.8.0, isPartOf (the WebSite node above, only when it printed).
    // roci_article_schema has the last word; false / array() prints nothing.
    //
    // Skipped when the post's own Schema JSON-LD field already declares an
    // Article-family @type, so a pasted node is never doubled.
    // --------------------------------------------------------
    $roci_article_schema = '';

    if ( $roci_is_article && ! roci_schema_has_article_type( $roci_schema_expanded ) ) {
        $roci_article_schema = roci_article_schema_json( get_queried_object_id(), $roci_canonical );
    }
    ?>
<?php if ( '' !== $roci_article_schema ) : ?>
<!-- Schema JSON-LD — Article -->
<script type="application/ld+json">
<?php echo $roci_article_schema; ?>
</script>
<?php endif; ?>

    <?php endif; // roci_seo_plugin_active() — the SEO guard above ?><?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
/*
 * wp_body_open() — standard core hook, added at v1.14.0. It was missing
 * entirely before that, which is a defect in its own right: plugins and
 * children expect it as the first thing inside <body>.
 *
 * The loader overlay attaches here at priority 5 (el_rocinante_render_loader(),
 * functions.php) rather than being called inline, so #loader comes ahead of
 * the fixed #site-header, which would otherwise paint over the overlay.
 *
 * The skip link attaches here too, at priority 1 (el_rocinante_render_skip_link(),
 * functions.php), so it is the FIRST focusable element on the page — ahead of
 * the loader and of anything a plugin or child hooks at 10. Do not move it
 * inline below this call: the loader and plugin output would then precede it.
 */
wp_body_open();
?>

<header id="site-header" class="site-header">
    <?php do_action( 'roci_nav' ); ?>
</header>