<?php
/**
 * llms.txt — an opt-in /llms.txt built from the site's own pages and posts
 *
 * OFF BY DEFAULT. Theme Settings → SEO → llms.txt ("Serve /llms.txt") turns it
 * on. When on, a request for /llms.txt gets a plain-text Markdown file in the
 * llmstxt.org shape:
 *
 *   # {site name}
 *
 *   > {Business → Description, when set}
 *
 *   ## Pages
 *
 *   - [Title](permalink): meta description
 *
 *   ## Posts
 *   …
 *
 * Or, when "Custom llms.txt" is filled, exactly that text instead.
 *
 * NEVER SERVED WHILE blog_public IS 0 ("Discourage search engines"), the same
 * staging switch the robots meta obeys. A physical llms.txt in the site root
 * always wins: the web server answers it before WordPress loads.
 *
 * NO REWRITE RULE, so there is nothing to flush and nothing to collide with a
 * child's own rewrites. The request is caught on parse_request — see
 * roci_llms_txt_maybe_serve(). Anything else falls through to WordPress,
 * which 404s /llms.txt exactly as before.
 *
 * Filters:
 *   roci_llms_post_types( array( 'page', 'post', …public custom types ) ) —
 *     the sections, in order. Each type gets its own "## {plural label}"
 *     section, from the type's labels->name.
 *   roci_llms_include_post( true, $post_id, $type ) — false leaves one
 *     published, indexable item out (a child's own visibility rule).
 *   roci_llms_max_links( 40 ) — the total number of links across sections.
 *   roci_llms_txt( $text ) — the final text, last word.
 * None is memoized.
 *
 * NOT CACHED. The file is built on every request and sent with no-cache
 * headers, so a saved post shows on the next request; only the Theme
 * Settings → SEO save purges the page cache (in case a cache kept a copy).
 *
 * 1.0.1 (El Rocinante 8.12.2): the SEO-save purge calls
 * roci_purge_page_cache( 'llms-txt' ), a full purge, instead of LiteSpeed's
 * per-URL litespeed_purge_url.
 *
 * 1.1.0 (El Rocinante 8.25.0): public custom post types get their own
 * sections after Pages and Posts (roci_llms_txt_public_types()), in
 * registration order. attachment and roci_submission never appear, whatever
 * the filter returns, nor any type that is not viewable. New filter
 * roci_llms_include_post.
 *
 * File:    inc/llms-txt.php
 * Version: 1.1.0
 * Updated: 2026-12-15
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// THE GATE
// ============================================================

/**
 * roci_llms_txt_enabled()
 *
 * True when the site serves /llms.txt: the setting is on AND search engines
 * are not discouraged.
 *
 * @return bool
 */
function roci_llms_txt_enabled() {
    return '1' === (string) roci_setting( 'seo', 'llms_enabled', '' ) && (bool) get_option( 'blog_public' );
}


// ============================================================
// THE CONTENT
// ============================================================

/**
 * roci_llms_txt_excluded_types()
 *
 * Internal. Types never listed: media files and the forms module's private
 * submissions.
 *
 * @return string[]
 */
function roci_llms_txt_excluded_types() {
    return array( 'attachment', 'roci_submission' );
}

/**
 * roci_llms_txt_public_types()
 *
 * Internal. The custom post types that qualify on their own, in registration
 * order: public, publicly_queryable, viewable (is_post_type_viewable()), not
 * built in, and not excluded. Built-in types other than page and post are
 * never added here.
 *
 * @return string[]
 */
function roci_llms_txt_public_types() {
    $types = array();

    foreach ( get_post_types( array( 'public' => true, '_builtin' => false ), 'objects' ) as $name => $object ) {
        if ( in_array( $name, roci_llms_txt_excluded_types(), true ) ) {
            continue;
        }
        if ( empty( $object->publicly_queryable ) || ! is_post_type_viewable( $object ) ) {
            continue;
        }

        $types[] = (string) $name;
    }

    return $types;
}

/**
 * roci_llms_txt_post_types()
 *
 * Pages, Posts, then every qualifying public custom type, through
 * roci_llms_post_types. Whatever the filter returns, a type is kept only
 * when it exists, is viewable and is not excluded; duplicates are dropped.
 *
 * @return string[] Registered post types to list, in section order.
 */
function roci_llms_txt_post_types() {
    $types = apply_filters( 'roci_llms_post_types', array_merge( array( 'page', 'post' ), roci_llms_txt_public_types() ) );
    $types = is_array( $types ) ? array_values( array_unique( array_filter( $types, 'is_string' ) ) ) : array();
    $out   = array();

    foreach ( $types as $type ) {
        if ( ! post_type_exists( $type ) || in_array( $type, roci_llms_txt_excluded_types(), true ) || ! is_post_type_viewable( $type ) ) {
            continue;
        }

        $out[] = $type;
    }

    return $out;
}

/**
 * roci_llms_txt_clean()
 *
 * Internal. Plain text on one line: tags stripped, entities decoded, every
 * run of whitespace (line breaks included) collapsed to one space.
 *
 * @param  string $text
 * @return string
 */
function roci_llms_txt_clean( $text ) {
    $text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );

    return trim( preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * roci_llms_txt_ids()
 *
 * Internal. One post type's IDs in listing order: published and not
 * password-protected. Pages: the static front page first, then menu_order,
 * then title. Every other type: newest first. Robots are checked by the
 * caller, which stops at the cap.
 *
 * suppress_filters stays on (get_posts()' default), so a child's
 * pre_get_posts — a search tweak, say — never reshapes this list.
 *
 * @param  string $type
 * @return int[]
 */
function roci_llms_txt_ids( $type ) {
    $args = array(
        'post_type'        => $type,
        'post_status'      => 'publish',
        'has_password'     => false,
        'numberposts'      => -1,
        'fields'           => 'ids',
        'no_found_rows'    => true,
    );

    if ( 'page' === $type ) {
        $args['orderby'] = array( 'menu_order' => 'ASC', 'title' => 'ASC' );
    } else {
        $args['orderby'] = 'date';
        $args['order']   = 'DESC';
    }

    $ids = array_map( 'intval', (array) get_posts( $args ) );

    if ( 'page' === $type && 'page' === get_option( 'show_on_front' ) ) {
        $front = (int) get_option( 'page_on_front' );

        if ( $front && in_array( $front, $ids, true ) ) {
            $ids = array_merge( array( $front ), array_values( array_diff( $ids, array( $front ) ) ) );
        }
    }

    return $ids;
}

/**
 * roci_llms_txt_build()
 *
 * The automatic file. A post is listed only when roci_effective_robots() for
 * it contains no "noindex" — called outside the main query, so it is the
 * page's own field, then blog_public.
 *
 * @return string
 */
function roci_llms_txt_build() {
    $name = roci_llms_txt_clean( roci_setting( 'business', 'name', get_bloginfo( 'name' ) ) );
    $desc = roci_llms_txt_clean( roci_setting( 'business', 'description', '' ) );
    $cap  = (int) apply_filters( 'roci_llms_max_links', 40 );

    $out = array( '# ' . $name );

    if ( '' !== $desc ) {
        $out[] = '';
        $out[] = '> ' . $desc;
    }

    $count = 0;

    foreach ( roci_llms_txt_post_types() as $type ) {
        if ( $count >= $cap ) {
            break;
        }

        $lines = array();

        foreach ( roci_llms_txt_ids( $type ) as $id ) {
            if ( $count >= $cap ) {
                break;
            }
            if ( false !== strpos( (string) roci_effective_robots( $id ), 'noindex' ) ) {
                continue;
            }
            if ( ! apply_filters( 'roci_llms_include_post', true, $id, $type ) ) {
                continue;
            }

            $title = roci_llms_txt_clean( get_the_title( $id ) );
            $url   = (string) get_permalink( $id );

            if ( '' === $title || '' === $url ) {
                continue;
            }

            $meta = roci_llms_txt_clean( roci_get_field( 'roci_meta_description', $id ) );

            $lines[] = '- [' . $title . '](' . $url . ')' . ( '' !== $meta ? ': ' . $meta : '' );
            $count++;
        }

        if ( $lines ) {
            $object = get_post_type_object( $type );
            $label  = ( $object && ! empty( $object->labels->name ) ) ? $object->labels->name : $type;

            $out[] = '';
            $out[] = '## ' . roci_llms_txt_clean( $label );
            $out[] = '';
            $out   = array_merge( $out, $lines );
        }
    }

    return implode( "\n", $out ) . "\n";
}

/**
 * roci_llms_txt_text()
 *
 * The text /llms.txt serves: the custom text when set, as-is, else the
 * automatic build — then roci_llms_txt, last word.
 *
 * @return string
 */
function roci_llms_txt_text() {
    $override = (string) roci_setting( 'seo', 'llms_override', '' );
    $text     = '' !== trim( $override ) ? $override : roci_llms_txt_build();

    return (string) apply_filters( 'roci_llms_txt', $text );
}


// ============================================================
// SERVING
// ============================================================

/**
 * roci_llms_txt_maybe_serve()
 *
 * On parse_request, priority 0. $wp->request is the path WordPress has just
 * parsed, relative to the home path, slashes trimmed — so "llms.txt" matches
 * /llms.txt on a root install and /blog/llms.txt on a site whose home is
 * /blog/. It runs before the main query, the template and every wp_head
 * callback, so the file costs one settings read and its own queries.
 *
 * (With plain permalinks there are no rewrite rules, $wp->request stays empty
 * and nothing is served; the server's own 404 answers before WordPress
 * anyway.)
 *
 * @param WP $wp
 */
function roci_llms_txt_maybe_serve( $wp ) {
    if ( ! isset( $wp->request ) || 'llms.txt' !== $wp->request || ! roci_llms_txt_enabled() ) {
        return;
    }

    $text = roci_llms_txt_text();

    // A page cache must never keep a stale copy (the settings save also purges
    // it), and the file itself is not a search result.
    nocache_headers();
    do_action( 'litespeed_control_set_nocache', 'roci llms.txt' );
    status_header( 200 );
    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'X-Robots-Tag: noindex, follow' );

    echo $text; // Plain text, served as text/plain; nothing here is HTML.
    exit;
}
add_action( 'parse_request', 'roci_llms_txt_maybe_serve', 0 );

/**
 * roci_llms_txt_purge()
 *
 * On every save of Theme Settings → SEO: clear the page cache (Breeze/Varnish,
 * LiteSpeed) so no cached /llms.txt outlives the change. A full purge through
 * roci_purge_page_cache( 'llms-txt' ) (inc/cache-purge.php): SEO saves are
 * rare, and not every page cache offers a per-URL purge.
 */
function roci_llms_txt_purge() {
    roci_purge_page_cache( 'llms-txt' );
}
add_action( 'add_option_roci_seo', 'roci_llms_txt_purge' );
add_action( 'update_option_roci_seo', 'roci_llms_txt_purge' );
