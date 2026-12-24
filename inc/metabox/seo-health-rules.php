<?php
/**
 * SEO Health — the rules, their limits and their words (v8.40.0)
 *
 * One checklist, two readers: the SEO Health tab on an edit screen, which judges what
 * is typed right now, and `wp roci seo-health`, which judges what is saved.
 *
 *   roci_seo_health_config()  the limits, the common words and every text. The tab gets
 *                             this same array, so no number or sentence exists twice.
 *   roci_seo_health_input()   what the rules read, from the saved post.
 *   roci_seo_health_checks()  the rules.
 *
 * ⚠ dist/js/seo-panel.js REPEATS THE LOGIC of roci_seo_health_checks(), because the tab
 *   answers while someone types. Change the two together; the harness runs both on the
 *   same inputs and compares every verdict and note.
 *
 * VERDICTS: pass, note (worth a look, nothing is broken), fail, warn (this page asks
 * search engines to stay away) and skip (nothing to judge).
 *
 * A FALLBACK IS A NOTE. An empty title, description or share image is not a mistake
 * while something else prints in its place, and the query is looked for in the text that
 * will print. Only a tag that would print nothing at all fails.
 *
 * MATCHING THE QUERY. Both sides are lowercased, lose their accents, and every run of
 * punctuation becomes one space, so "Santa Rosa: Beach Tours" holds the query "santa
 * rosa beach tours". A word may go on ("charter" is found in "charters") but not start
 * in the middle of another.
 *
 * v1.1.0 (8.40.1): JPEG and PNG share images pass, WebP with a word of caution. A missing
 * featured image fails only where a listing shows it (roci_seo_featured_required()); on
 * a page it is a note, and on a noindex page it is not judged.
 *
 * File:    inc/metabox/seo-health-rules.php
 * Version: 1.1.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_seo_health_config()
 *
 * The limits and texts of the checklist, for the rules here and in seo-panel.js.
 *
 * @return array{limits: array<string, int>, common: string[], letters: array<string, string>, text: array<string, string>, label: array<string, string>, section: array<string, string>}
 */
function roci_seo_health_config() {
    return array(
        'limits'  => array(
            'title_min'  => 50,
            'title_low'  => 30,
            'title_max'  => 60,
            'desc_min'   => 120,
            'desc_max'   => 160,
            'og_width'   => 1200,
            'og_height'  => 630,
            'feat_width' => 1200,
        ),
        // Left out of the query for the slug check only.
        'common'  => array(
            'a', 'an', 'the', 'and', 'or', 'of', 'in', 'on', 'at', 'to', 'for', 'with', 'by', 'from',
            'de', 'del', 'la', 'las', 'el', 'los', 'y', 'en', 'con', 'para', 'al',
        ),
        // Letters that are not a plain letter plus an accent.
        'letters' => array( 'ß' => 'ss', 'æ' => 'ae', 'œ' => 'oe', 'ø' => 'o', 'đ' => 'd', 'ð' => 'd', 'þ' => 'th', 'ł' => 'l', 'ı' => 'i' ),
        'section' => array(
            'query'    => __( 'Target Search Query', 'rocinante' ),
            'meta'     => __( 'Meta Tags', 'rocinante' ),
            'slug'     => __( 'Slug', 'rocinante' ),
            'schema'   => __( 'Schema', 'rocinante' ),
            'og'       => __( 'OG Image', 'rocinante' ),
            'featured' => __( 'Featured Image', 'rocinante' ),
        ),
        'label'   => array(
            'noindex'         => __( 'Search engines are asked not to index this page', 'rocinante' ),
            'query'           => __( 'Target Search Query set', 'rocinante' ),
            'query_title'     => __( 'Query in Meta Title', 'rocinante' ),
            'query_desc'      => __( 'Query in Meta Description', 'rocinante' ),
            'query_slug'      => __( 'Query in Slug', 'rocinante' ),
            'title'           => __( 'Meta Title set', 'rocinante' ),
            'title_length'    => __( 'Meta Title length', 'rocinante' ),
            'desc'            => __( 'Meta Description set', 'rocinante' ),
            'desc_length'     => __( 'Meta Description length', 'rocinante' ),
            'canonical'       => __( 'Canonical', 'rocinante' ),
            'slug'            => __( 'Slug readable', 'rocinante' ),
            'slug_auto'       => __( 'Slug not auto-generated', 'rocinante' ),
            'schema'          => __( 'Schema JSON-LD set', 'rocinante' ),
            'schema_valid'    => __( 'Schema JSON-LD valid', 'rocinante' ),
            'schema_repeat'   => __( 'No duplicate of a theme node', 'rocinante' ),
            'og'              => __( 'OG Image set', 'rocinante' ),
            'og_size'         => __( 'OG Image dimensions', 'rocinante' ),
            'og_format'       => __( 'OG Image format', 'rocinante' ),
            'featured'        => __( 'Featured Image set', 'rocinante' ),
            'featured_webp'   => __( 'Featured Image is WebP', 'rocinante' ),
            'featured_size'   => __( 'Featured Image dimensions', 'rocinante' ),
        ),
        'text'    => array(
            'noindex_site'    => __( 'It prints "noindex": Settings → Reading asks search engines to stay away from the whole site.', 'rocinante' ),
            'noindex_page'    => __( 'It prints "noindex", from this page\'s Robots field.', 'rocinante' ),
            'query_none'      => __( 'Not set: the query checks are skipped.', 'rocinante' ),
            'quoted'          => __( '“%1$s”', 'rocinante' ),
            'in_fallback'     => __( 'Checked in the text that prints: “%1$s”.', 'rocinante' ),
            'phrase'          => __( 'The whole phrase is there.', 'rocinante' ),
            'not_together'    => __( 'Every word is there, but not together in this order.', 'rocinante' ),
            'all_words'       => __( 'Every word is there.', 'rocinante' ),
            'some_words'      => __( '%1$s of %2$s words are there. Missing: %3$s.', 'rocinante' ),
            'nothing_prints'  => __( 'No description prints, so there is nothing to check.', 'rocinante' ),
            'front_no_slug'   => __( 'Front page: its address has no slug.', 'rocinante' ),
            'no_slug'         => __( 'No slug yet: it is made from the title.', 'rocinante' ),
            'slug_common'     => __( 'Only common words in the query: nothing to match.', 'rocinante' ),
            'slug_words'      => __( '%1$s of %2$s words are in "%3$s" (%4$s needed).', 'rocinante' ),
            'slug_missing'    => __( '%1$s of %2$s words are in "%3$s" (%4$s needed). Missing: %5$s.', 'rocinante' ),
            'length'          => __( '%1$s characters', 'rocinante' ),
            'title_fallback'  => __( 'Using the post title: “%1$s”', 'rocinante' ),
            'title_long'      => __( '%1$s characters: too long, trim to %2$s.', 'rocinante' ),
            'title_short'     => __( '%1$s characters: short, aim for %2$s-%3$s.', 'rocinante' ),
            'title_room'      => __( '%1$s characters: fine, %2$s-%3$s uses the space best.', 'rocinante' ),
            'good_length'     => __( '%1$s characters: good length.', 'rocinante' ),
            'desc_fallback'   => __( 'Using the site default: “%1$s”', 'rocinante' ),
            'desc_none'       => __( 'Not set, and there is no site default: no description prints.', 'rocinante' ),
            'desc_unset'      => __( 'Set a meta description to check its length.', 'rocinante' ),
            'desc_long'       => __( '%1$s characters: too long, trim to %2$s.', 'rocinante' ),
            'desc_short'      => __( '%1$s characters: short, aim for %2$s-%3$s.', 'rocinante' ),
            'canonical_own'   => __( '%1$s (custom)', 'rocinante' ),
            'canonical_page'  => __( 'Using the page\'s own address.', 'rocinante' ),
            'slug_new'        => __( '%1$s (made from the title)', 'rocinante' ),
            'slug_odd'        => __( 'Uppercase or special characters: %1$s', 'rocinante' ),
            'slug_auto'       => __( 'Looks auto-generated: give it words.', 'rocinante' ),
            'schema_own'      => __( 'The theme prints its own schema for this page.', 'rocinante' ),
            'schema_set'      => __( 'Schema present.', 'rocinante' ),
            'schema_none'     => __( 'No pasted schema to check.', 'rocinante' ),
            'schema_ok'       => __( 'Parses as valid JSON.', 'rocinante' ),
            'schema_bad'      => __( 'It will not print: %1$s', 'rocinante' ),
            'schema_unique'   => __( 'Nothing here repeats what the theme prints.', 'rocinante' ),
            'schema_twice'    => __( 'Duplicate %1$s', 'rocinante' ),
            'schema_remove'   => __( '%1$s Remove the %2$s node from this Schema JSON-LD field.', 'rocinante' ),
            'image_wait'      => __( 'Reading the image…', 'rocinante' ),
            'image_unread'    => __( 'Image %1$s could not be read.', 'rocinante' ),
            'image_unset'     => __( 'Set an image to check this.', 'rocinante' ),
            'og_featured'     => __( 'Using the featured image: %1$s', 'rocinante' ),
            'og_default'      => __( 'Using the site default: %1$s', 'rocinante' ),
            'og_none'         => __( 'Not set, and there is no featured image or site default: a shared link shows no image.', 'rocinante' ),
            'og_size'         => __( '%1$s×%2$s px (at least %3$s×%4$s)', 'rocinante' ),
            'size_unknown'    => __( 'Its size is not known.', 'rocinante' ),
            'webp'            => __( 'WebP confirmed.', 'rocinante' ),
            'not_webp'        => __( 'It is %1$s. WebP loads faster.', 'rocinante' ),
            'format_ok'       => __( '%1$s: every app shows it.', 'rocinante' ),
            'format_webp'     => __( 'Some apps don\'t show WebP previews; JPEG is the safest choice.', 'rocinante' ),
            'format_bad'      => __( 'It is %1$s. Use JPEG or PNG.', 'rocinante' ),
            'featured_none'   => __( 'No featured image set. Listings and shared links show it.', 'rocinante' ),
            'featured_free'   => __( 'No featured image set. It is optional here.', 'rocinante' ),
            'featured_hidden' => __( 'No featured image set. The page prints "noindex", so it needs none.', 'rocinante' ),
            'featured_no'     => __( 'This kind of page has no featured image.', 'rocinante' ),
            'featured_size'   => __( '%1$s×%2$s px', 'rocinante' ),
            'featured_small'  => __( '%1$s×%2$s px: %3$s px wide or more looks sharp everywhere.', 'rocinante' ),
        ),
    );
}

/**
 * roci_seo_health_image()
 *
 * (internal) An attachment as the rules read it. An ID whose file is gone comes back
 * with an empty 'file'.
 *
 * @param  int $id Attachment ID.
 * @return array|null null for no ID.
 */
function roci_seo_health_image( $id ) {
    $id = (int) $id;
    if ( $id < 1 ) {
        return null;
    }

    $url  = (string) wp_get_attachment_url( $id );
    $meta = wp_get_attachment_metadata( $id );

    return array(
        'id'     => $id,
        'file'   => '' === $url ? '' : wp_basename( $url ),
        'url'    => $url,
        'mime'   => (string) get_post_mime_type( $id ),
        'width'  => isset( $meta['width'] ) ? (int) $meta['width'] : 0,
        'height' => isset( $meta['height'] ) ? (int) $meta['height'] : 0,
    );
}

/**
 * roci_seo_featured_required()
 *
 * Whether a post needs a featured image: posts do, and so do custom types that are
 * listed somewhere. LISTED means the type has an archive, or a published page stands at
 * its address (has_archive false with a hand-built landing page, the usual setup here).
 * Pages do not.
 *
 * Filter roci_seo_featured_required( $required, $post ) has the last word, for a type
 * listed at another address.
 *
 * @param  WP_Post $post
 * @return bool
 */
function roci_seo_featured_required( $post ) {
    $required = 'post' === $post->post_type;
    $type     = get_post_type_object( $post->post_type );

    if ( ! $required && 'page' !== $post->post_type && $type && is_post_type_viewable( $type ) ) {
        $slug     = is_array( $type->rewrite ) && ! empty( $type->rewrite['slug'] ) ? (string) $type->rewrite['slug'] : '';
        $landing  = '' === $slug ? null : get_page_by_path( $slug );
        $required = ! empty( $type->has_archive ) || ( $landing && 'publish' === $landing->post_status );
    }

    return (bool) apply_filters( 'roci_seo_featured_required', $required, $post );
}

/**
 * roci_seo_health_title_pattern()
 *
 * (internal) The <title> core builds for a post without a meta title, "{{title}}"
 * standing for the post's own. The same parts, separator and filters as
 * wp_get_document_title(), which only answers for the page being viewed.
 *
 * @param  bool $front The static front page: site name and tagline.
 * @return string
 */
function roci_seo_health_title_pattern( $front ) {
    $site  = get_bloginfo( 'name', 'display' );
    $parts = $front
        ? array( 'title' => $site, 'tagline' => get_bloginfo( 'description', 'display' ) )
        : array( 'title' => '{{title}}', 'site' => $site );
    $sep   = apply_filters( 'document_title_separator', '-' );
    $parts = apply_filters( 'document_title_parts', $parts );
    $text  = implode( " $sep ", array_filter( array_map( 'strval', (array) $parts ), 'strlen' ) );

    return html_entity_decode( wptexturize( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * roci_seo_health_input()
 *
 * Everything the rules read, from the saved post. The tab starts from this and puts
 * what is on the screen over it. Reads only.
 *
 * @param  int $post_id
 * @return array|null null when there is no such post.
 */
function roci_seo_health_input( $post_id ) {
    $post = get_post( $post_id );
    if ( ! $post ) {
        return null;
    }

    $id   = (int) $post->ID;
    $text = function ( $field ) use ( $id ) {
        $value = roci_get_field( $field, $id );
        return is_string( $value ) ? trim( $value ) : ''; // Meta Box can hand back a field's settings.
    };

    $new     = 'auto-draft' === $post->post_status;
    $title   = $new ? '' : html_entity_decode( (string) $post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    $front   = 'page' === get_option( 'show_on_front' ) && $id === (int) get_option( 'page_on_front' );
    $pattern = roci_seo_health_title_pattern( $front );
    $slug    = $new ? '' : (string) $post->post_name;
    $made    = '' === $slug && '' !== $title;
    $public  = (bool) get_option( 'blog_public' );

    return array(
        'query'         => $text( 'roci_target_query' ),
        'title'         => $text( 'roci_meta_title' ),
        'title_printed' => str_replace( '{{title}}', $title, $pattern ),
        'desc'          => $text( 'roci_meta_description' ),
        'desc_default'  => trim( (string) roci_setting( 'seo', 'default_meta_description' ) ),
        'canonical'     => $text( 'roci_canonical' ),
        'slug'          => $made ? sanitize_title( $title ) : $slug,
        'slug_made'     => $made,
        'front'         => $front,
        'robots'        => roci_effective_robots( $id ),
        'public'        => $public,
        'schema'        => $text( 'roci_schema_json' ),
        'theme_nodes'   => roci_schema_duplicate_types( $id ),
        'og'            => roci_seo_health_image( (int) get_post_meta( $id, 'roci_og_image', true ) ),
        'og_default'    => trim( (string) roci_setting( 'seo', 'default_og_image' ) ),
        'has_featured'  => post_type_supports( $post->post_type, 'thumbnail' ),
        'need_featured' => roci_seo_featured_required( $post ),
        'featured'      => roci_seo_health_image( (int) get_post_thumbnail_id( $id ) ),
    );
}

/**
 * (internal) Lowercase, no accents. fold() in seo-panel.js. Without PHP's mbstring only
 * Latin letters change case here.
 */
function roci_seo_health_fold( $text ) {
    static $letters = null;
    if ( null === $letters ) {
        $letters = roci_seo_health_config()['letters'];
    }

    $text = (string) $text;
    $text = strtr( function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text ), $letters );

    if ( class_exists( 'Normalizer' ) ) {
        $plain = Normalizer::normalize( $text, Normalizer::FORM_D );
        $text  = is_string( $plain ) ? $plain : $text;
    } else {
        // Without the intl extension: core's table, minus the currency signs it spells out.
        $text = strtolower( remove_accents( str_replace( array( '€', '£' ), ' ', $text ), 'en_US' ) );
    }

    return (string) preg_replace( '/[\x{0300}-\x{036F}]/u', '', $text );
}

/** (internal) The words of a text, punctuation gone. words() in seo-panel.js. */
function roci_seo_health_words( $text ) {
    return preg_split( '/[^\p{L}\p{N}]+/u', roci_seo_health_fold( $text ), -1, PREG_SPLIT_NO_EMPTY ) ?: array();
}

/** (internal) The words of a slug, a-z and digits only. slugWords() in seo-panel.js. */
function roci_seo_health_slug_words( $text ) {
    return preg_split( '/[^a-z0-9]+/', roci_seo_health_fold( $text ), -1, PREG_SPLIT_NO_EMPTY ) ?: array();
}

/** (internal) One line of text, as it is stored and printed. tidy() in seo-panel.js. */
function roci_seo_health_tidy( $text ) {
    return trim( (string) preg_replace( '/\s+/u', ' ', (string) $text ) );
}

/**
 * roci_seo_health_checks()
 *
 * The rules. checks() in dist/js/seo-panel.js is the same code; change both.
 *
 * @param  array $in roci_seo_health_input().
 * @return array[] Rows, in order: section, key, label, verdict, note.
 */
function roci_seo_health_checks( $in ) {
    $config  = roci_seo_health_config();
    $max     = $config['limits'];
    $rows    = array();
    $section = '';

    $say = function ( $key, ...$values ) use ( $config ) {
        return $values ? vsprintf( $config['text'][ $key ], $values ) : $config['text'][ $key ];
    };
    $add = function ( $key, $verdict, $note = '', $label = '' ) use ( &$rows, &$section, $config ) {
        $rows[] = array(
            'section' => $section,
            'key'     => $key,
            'label'   => '' === $label ? $config['label'][ $key ] : $label,
            'verdict' => $verdict,
            'note'    => $note,
        );
    };
    $length = function ( $text ) {
        return mb_strlen( $text, 'UTF-8' );
    };
    // The query's words that no word of the text starts with.
    $missing = function ( $words, $text ) {
        $hay = ' ' . implode( ' ', roci_seo_health_words( $text ) );
        return array_values( array_filter( $words, function ( $word ) use ( $hay ) {
            return false === strpos( $hay, ' ' . $word );
        } ) );
    };

    $query      = roci_seo_health_tidy( $in['query'] );
    $title      = roci_seo_health_tidy( $in['title'] );
    $desc       = roci_seo_health_tidy( $in['desc'] );
    $title_seen = '' !== $title ? $title : roci_seo_health_tidy( $in['title_printed'] );
    $desc_seen  = '' !== $desc ? $desc : roci_seo_health_tidy( $in['desc_default'] );
    $slug       = (string) $in['slug'];

    // ---- Noindex, before everything else
    $hidden = false !== stripos( $in['robots'], 'noindex' );
    if ( $hidden ) {
        $add( 'noindex', 'warn', $say( $in['public'] ? 'noindex_page' : 'noindex_site' ) );
    }

    // ---- The query
    $section = 'query';
    $phrase  = roci_seo_health_words( $query );
    $words   = array_values( array_unique( $phrase ) );

    if ( ! $words ) {
        $add( 'query', 'skip', $say( 'query_none' ) );
    } else {
        $add( 'query', 'pass', $say( 'quoted', $query ) );

        $from   = '' === $title ? ' ' . $say( 'in_fallback', $title_seen ) : '';
        $absent = $missing( $words, $title_seen );
        if ( false !== strpos( ' ' . implode( ' ', roci_seo_health_words( $title_seen ) ), ' ' . implode( ' ', $phrase ) ) ) {
            $add( 'query_title', 'pass', $say( 'phrase' ) . $from );
        } elseif ( ! $absent ) {
            $add( 'query_title', 'note', $say( 'not_together' ) . $from );
        } else {
            $add( 'query_title', 'fail', $say( 'some_words', count( $words ) - count( $absent ), count( $words ), implode( ', ', $absent ) ) . $from );
        }

        $from   = '' === $desc ? ' ' . $say( 'in_fallback', $desc_seen ) : '';
        $absent = $missing( $words, $desc_seen );
        if ( '' === $desc_seen ) {
            $add( 'query_desc', 'skip', $say( 'nothing_prints' ) );
        } elseif ( ! $absent ) {
            $add( 'query_desc', 'pass', $say( 'all_words' ) . $from );
        } else {
            $found = count( $words ) - count( $absent );
            $add( 'query_desc', $found * 2 >= count( $words ) ? 'note' : 'fail', $say( 'some_words', $found, count( $words ), implode( ', ', $absent ) ) . $from );
        }

        // Whole words, common ones left out; half of them, rounded up (8.29.0).
        $wanted = array_values( array_unique( array_diff( roci_seo_health_slug_words( $query ), $config['common'] ) ) );
        $absent = array_values( array_diff( $wanted, roci_seo_health_slug_words( $slug ) ) );
        $found  = count( $wanted ) - count( $absent );
        $need   = (int) ceil( count( $wanted ) / 2 );
        if ( $in['front'] ) {
            $add( 'query_slug', 'skip', $say( 'front_no_slug' ) );
        } elseif ( '' === $slug ) {
            $add( 'query_slug', 'skip', $say( 'no_slug' ) );
        } elseif ( ! $wanted ) {
            $add( 'query_slug', 'skip', $say( 'slug_common' ) );
        } elseif ( $absent ) {
            $add( 'query_slug', $found >= $need ? 'pass' : 'fail', $say( 'slug_missing', $found, count( $wanted ), $slug, $need, implode( ', ', $absent ) ) );
        } else {
            $add( 'query_slug', 'pass', $say( 'slug_words', $found, count( $wanted ), $slug, $need ) );
        }
    }

    // ---- Meta tags
    $section = 'meta';
    $count   = $length( $title_seen );
    $add( 'title', '' === $title ? 'note' : 'pass', '' === $title ? $say( 'title_fallback', $title_seen ) : $say( 'length', $count ) );
    if ( $count > $max['title_max'] ) {
        $add( 'title_length', '' === $title ? 'note' : 'fail', $say( 'title_long', $count, $max['title_max'] ) );
    } elseif ( $count >= $max['title_min'] ) {
        $add( 'title_length', 'pass', $say( 'good_length', $count ) );
    } else {
        $add( 'title_length', 'note', $say( $count >= $max['title_low'] ? 'title_room' : 'title_short', $count, $max['title_min'], $max['title_max'] ) );
    }

    $count = $length( $desc );
    if ( '' !== $desc ) {
        $add( 'desc', 'pass', $say( 'length', $count ) );
        if ( $count > $max['desc_max'] ) {
            $add( 'desc_length', 'fail', $say( 'desc_long', $count, $max['desc_max'] ) );
        } elseif ( $count >= $max['desc_min'] ) {
            $add( 'desc_length', 'pass', $say( 'good_length', $count ) );
        } else {
            $add( 'desc_length', 'note', $say( 'desc_short', $count, $max['desc_min'], $max['desc_max'] ) );
        }
    } else {
        $add( 'desc', '' === $desc_seen ? 'fail' : 'note', '' === $desc_seen ? $say( 'desc_none' ) : $say( 'desc_fallback', $desc_seen ) );
        $add( 'desc_length', 'skip', $say( 'desc_unset' ) );
    }
    $add( 'canonical', 'note', '' === $in['canonical'] ? $say( 'canonical_page' ) : $say( 'canonical_own', $in['canonical'] ) );

    // ---- Slug
    $section = 'slug';
    if ( '' === $slug ) {
        $add( 'slug', 'skip', $say( 'no_slug' ) );
    } else {
        $clean = 1 === preg_match( '/^[a-z0-9-]+$/D', $slug );
        $auto  = 1 === preg_match( '/^(page-)?[0-9]+$/D', $slug );
        $add( 'slug', $clean ? 'pass' : 'fail', $clean ? ( $in['slug_made'] ? $say( 'slug_new', $slug ) : $slug ) : $say( 'slug_odd', $slug ) );
        $add( 'slug_auto', $auto ? 'fail' : 'pass', $auto ? $say( 'slug_auto' ) : '' );
    }

    // ---- Schema
    $section = 'schema';
    $schema  = trim( (string) $in['schema'] );
    if ( '' === $schema ) {
        $add( 'schema', 'note', $say( 'schema_own' ) );
        $add( 'schema_valid', 'skip', $say( 'schema_none' ) );
    } else {
        $add( 'schema', 'pass', $say( 'schema_set' ) );
        $types = roci_schema_json_node_types( $schema );
        if ( null === $types ) {
            json_decode( roci_expand_schema_tokens( $schema ) );
            $add( 'schema_valid', 'fail', $say( 'schema_bad', json_last_error_msg() ) );
        } else {
            $add( 'schema_valid', 'pass', $say( 'schema_ok' ) );
            $twice = array_values( array_intersect( $types, array_keys( $in['theme_nodes'] ) ) );
            foreach ( $twice as $type ) {
                $add( 'schema_repeat', 'fail', $say( 'schema_remove', $in['theme_nodes'][ $type ], $type ), $say( 'schema_twice', $type ) );
            }
            if ( ! $twice ) {
                $add( 'schema_repeat', 'pass', $say( 'schema_unique' ) );
            }
        }
    }

    // ---- Images. A picture still being read (the tab only) or gone is not judged.
    $state = function ( $image ) use ( $say ) {
        if ( ! empty( $image['wait'] ) ) {
            return $say( 'image_wait' );
        }
        return '' === $image['file'] ? $say( 'image_unread', $image['id'] ) : '';
    };

    $section  = 'og';
    $og       = $in['og'];
    $featured = $in['has_featured'] ? $in['featured'] : null;
    if ( ! $og ) {
        if ( $featured && '' === $state( $featured ) ) {
            $add( 'og', 'note', $say( 'og_featured', $featured['file'] ) );
        } elseif ( $featured && ! empty( $featured['wait'] ) ) {
            $add( 'og', 'skip', $say( 'image_wait' ) );
        } elseif ( '' !== $in['og_default'] ) {
            $add( 'og', 'note', $say( 'og_default', wp_basename( $in['og_default'] ) ) );
        } else {
            $add( 'og', 'fail', $say( 'og_none' ) );
        }
        $add( 'og_size', 'skip', $say( 'image_unset' ) );
        $add( 'og_format', 'skip', $say( 'image_unset' ) );
    } elseif ( '' !== $state( $og ) ) {
        $add( 'og', 'skip', $state( $og ) );
    } else {
        $add( 'og', 'pass', $og['file'] );
        if ( ! $og['width'] || ! $og['height'] ) {
            $add( 'og_size', 'skip', $say( 'size_unknown' ) );
        } else {
            $add( 'og_size', $og['width'] >= $max['og_width'] && $og['height'] >= $max['og_height'] ? 'pass' : 'fail', $say( 'og_size', $og['width'], $og['height'], $max['og_width'], $max['og_height'] ) );
        }
        $safe = array( 'image/jpeg' => 'JPEG', 'image/png' => 'PNG' );
        if ( isset( $safe[ $og['mime'] ] ) ) {
            $add( 'og_format', 'pass', $say( 'format_ok', $safe[ $og['mime'] ] ) );
        } elseif ( 'image/webp' === $og['mime'] ) {
            $add( 'og_format', 'pass', $say( 'format_webp' ) );
        } else {
            $add( 'og_format', 'fail', $say( 'format_bad', $og['mime'] ) );
        }
    }

    $section = 'featured';
    if ( ! $in['has_featured'] ) {
        $add( 'featured', 'skip', $say( 'featured_no' ) );
    } elseif ( ! $featured ) {
        if ( $hidden ) {
            $add( 'featured', 'skip', $say( 'featured_hidden' ) );
        } else {
            $add( 'featured', $in['need_featured'] ? 'fail' : 'note', $say( $in['need_featured'] ? 'featured_none' : 'featured_free' ) );
        }
        $add( 'featured_webp', 'skip', $say( 'image_unset' ) );
        $add( 'featured_size', 'skip', $say( 'image_unset' ) );
    } elseif ( '' !== $state( $featured ) ) {
        $add( 'featured', 'skip', $state( $featured ) );
    } else {
        $add( 'featured', 'pass', $featured['file'] );
        $webp = 'image/webp' === $featured['mime'];
        $add( 'featured_webp', $webp ? 'pass' : 'fail', $webp ? $say( 'webp' ) : $say( 'not_webp', $featured['mime'] ) );
        if ( ! $featured['width'] ) {
            $add( 'featured_size', 'skip', $say( 'size_unknown' ) );
        } elseif ( $featured['width'] >= $max['feat_width'] ) {
            $add( 'featured_size', 'pass', $say( 'featured_size', $featured['width'], $featured['height'] ) );
        } else {
            $add( 'featured_size', 'note', $say( 'featured_small', $featured['width'], $featured['height'], $max['feat_width'] ) );
        }
    }

    return $rows;
}
