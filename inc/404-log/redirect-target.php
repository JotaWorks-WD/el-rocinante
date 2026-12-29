<?php
/**
 * Redirect Target — find it, suggest it, check it (roci-404-log, 8.46.0)
 *
 * PART OF THE 404 LOG MODULE: required by inc/404-log/404-log.php.
 *
 * SEARCH. roci_redirect_search() looks through the titles and slugs of every
 * published page, post and public post type, not only the latest.
 *
 * SUGGESTIONS. roci_redirect_suggestions(): up to 3, best first, and none at
 * all unless the first is a strong match. Only shown, never applied. The
 * rules are at roci_redirect_match_score() and roci_redirect_wanted_slug().
 *
 * THE CHECK. roci_redirect_check_target() asks for the new address over the
 * web, as a visitor, before a redirect is saved:
 *   ok      it answers
 *   gone    404 or 410: refused
 *   loop    it leads back to the old address: refused
 *   moved   it redirects: not saved, the last address is offered instead
 *   unsure  no answer, an error code, a bot check: a warning, and only here can
 *           the person save anyway
 *
 * ⚠ AN ANSWER WITH CODE 200 PROVES NOTHING: a host's bot check ("One moment,
 *   please…") can answer that way. So the request carries a signed code, valid
 *   5 minutes, and WordPress answers it with a second one in the X-Roci-Target
 *   header (roci_redirect_check_answer()). An HTML page of this site without
 *   that header is "unsure", whatever it says. The same code keeps the check
 *   out of the 404 log and out of the redirects' counts.
 *
 * 1.0.1 (8.46.1): every save runs the check, also "save anyway", so an address
 * that turns out not to exist is refused whatever is sent. A redirecting
 * address can no longer be saved as typed.
 *
 * 1.0.2 (8.46.2): a new address that this site's own list redirects is "moved"
 * too: its last address is checked and offered.
 *
 * File:    inc/404-log/redirect-target.php
 * Version: 1.0.2
 * Updated: 2026-12-29
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** The score from which a suggestion is a strong match. */
const ROCI_REDIRECT_STRONG = 60;

/** The most redirects followed, and the most seconds spent, in one check. */
const ROCI_REDIRECT_CHECK_HOPS    = 5;
const ROCI_REDIRECT_CHECK_SECONDS = 15;


// ============================================================
// SEARCH
// ============================================================

/**
 * roci_redirect_target_types()
 *
 * Internal. The post types a redirect can point at: public, with pages of
 * their own, not media.
 *
 * @return string[]
 */
function roci_redirect_target_types() {
    return array_values( array_filter( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ), 'is_post_type_viewable' ) );
}

/**
 * roci_redirect_target_item()
 *
 * Internal. A post as an answer: plain text, for JSON or for escaping.
 *
 * @param  int $id
 * @return array|null array( 'title', 'path' ); null without an address.
 */
function roci_redirect_target_item( $id ) {
    $path  = (string) wp_parse_url( (string) get_permalink( $id ), PHP_URL_PATH );
    $query = (string) wp_parse_url( (string) get_permalink( $id ), PHP_URL_QUERY );
    $title = trim( html_entity_decode( wp_strip_all_tags( (string) get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' ) );

    if ( '' === $path ) {
        return null;
    }
    $path .= '' !== $query ? '?' . $query : '';

    return array( 'title' => '' !== $title ? $title : $path, 'path' => $path );
}

/**
 * roci_redirect_search()
 *
 * Published pages, posts and public post types whose title or slug has every
 * word of $term. Titles that start with the whole term come first, then titles
 * that contain it, then the rest by title.
 *
 * @param  string $term
 * @param  int    $limit
 * @return array array( 'total' => int, 'items' => array( title, path )[] ).
 */
function roci_redirect_search( $term, $limit = 20 ) {
    global $wpdb;

    $none  = array( 'total' => 0, 'items' => array() );
    $term  = trim( (string) preg_replace( '/\s+/u', ' ', (string) $term ) );
    $words = array_filter( explode( ' ', $term ), function ( $w ) {
        return (bool) preg_match( '/[\p{L}\p{N}]/u', $w );
    } );
    $types = roci_redirect_target_types();

    if ( ! $words || ! $types ) {
        return $none;
    }

    // WordPress stores "&" in a title as "&amp;".
    $like  = function ( $text ) use ( $wpdb ) {
        return $wpdb->esc_like( str_replace( '&', '&amp;', $text ) );
    };
    $where = $wpdb->prepare( "post_status = 'publish' AND post_password = '' AND post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ')', $types ); // phpcs:ignore WordPress.DB
    foreach ( array_slice( $words, 0, 8 ) as $word ) {
        $where .= $wpdb->prepare( ' AND (post_title LIKE %s OR post_title LIKE %s OR post_name LIKE %s)', '%' . $like( $word ) . '%', '%' . $wpdb->esc_like( $word ) . '%', '%' . $wpdb->esc_like( $word ) . '%' );
    }

    $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE {$where}" ); // phpcs:ignore WordPress.DB
    $order = $wpdb->prepare( 'CASE WHEN post_title LIKE %s THEN 0 WHEN post_title LIKE %s THEN 1 ELSE 2 END', $like( $term ) . '%', '%' . $like( $term ) . '%' );
    $ids   = $total ? $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE {$where} ORDER BY {$order}, post_title ASC, ID ASC LIMIT " . (int) $limit ) : array(); // phpcs:ignore WordPress.DB

    return array( 'total' => $total, 'items' => array_values( array_filter( array_map( function ( $id ) {
        return roci_redirect_target_item( (int) $id );
    }, (array) $ids ) ) ) );
}


// ============================================================
// SUGGESTIONS
// ============================================================

/**
 * roci_redirect_wanted_slug()
 *
 * Internal. The part of a missing address to look for: its last part, decoded,
 * lowercase, without .html / .htm / /index.html and without a trailing
 * /page/2, /feed or /amp. '' when nothing should be suggested:
 *   - any other file (.js, .json, .php, .aspx, .env, .map, .jpg…);
 *   - a part that starts with a dot (/.git/config) or with "wp-";
 *   - an address one of the suggested scanner rules covers, on or off;
 *   - fewer than 3 characters.
 *
 * @param  string $url As logged.
 * @return string
 */
function roci_redirect_wanted_slug( $url ) {
    $text = roci_404_address( $url )['text'];
    if ( false !== strpos( $text, '?' ) ) {
        return ''; // The home address with a query, /?p=123.
    }

    $sets = roci_404_suggested_rules();
    foreach ( isset( $sets['scanners']['rules'] ) ? $sets['scanners']['rules'] : array() as $rule ) {
        if ( roci_404_rule_matches( $rule, $text ) ) {
            return '';
        }
    }

    $text = preg_replace( array( '#/index\.html?$#', '#\.html?$#', '#/(page/\d+|feed|amp)$#' ), '', $text );
    if ( preg_match( '#/(\.|wp-)#', $text ) ) {
        return '';
    }

    $slug = basename( $text );
    if ( preg_match( '/\.(?=[a-z0-9]*[a-z])[a-z0-9]{1,10}$/', $slug ) || strlen( $slug ) < 3 ) {
        return '';
    }

    return $slug;
}

/**
 * roci_redirect_words()
 *
 * Internal. The words that count in a slug or a title: lowercase, no accents,
 * no small words (the, about "us", de, la…), a plural "s" dropped. When only
 * small words are left, they count.
 *
 * @param  string $text
 * @return string[] Unique.
 */
function roci_redirect_words( $text ) {
    $small = array( 'a', 'an', 'and', 'the', 'of', 'for', 'to', 'in', 'on', 'at', 'by', 'with', 'is', 'us', 'our', 'my', 'your', 'we', 'el', 'la', 'los', 'las', 'de', 'del', 'en', 'un', 'una', 'para', 'y' );
    $text  = strtolower( remove_accents( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) ) );
    $words = preg_split( '/[^\p{L}\p{N}]+/u', str_replace( array( "'", '’' ), '', $text ), -1, PREG_SPLIT_NO_EMPTY );
    $words = is_array( $words ) ? $words : array();
    $big   = array_diff( $words, $small );

    return array_values( array_unique( array_map( function ( $w ) {
        return strlen( $w ) > 3 && 's' === substr( $w, -1 ) && 's' !== substr( $w, -2, 1 ) ? substr( $w, 0, -1 ) : $w;
    }, $big ? $big : $words ) ) );
}

/**
 * roci_redirect_near()
 *
 * Internal. Whether two slugs are one slip apart: one letter wrong, missing or
 * extra, or two neighbours swapped (from 5 letters); two slips from 12.
 *
 * @param  string $a
 * @param  string $b
 * @return bool
 */
function roci_redirect_near( $a, $b ) {
    $len = min( strlen( $a ), strlen( $b ) );
    if ( $len < 5 || max( strlen( $a ), strlen( $b ) ) > 200 || abs( strlen( $a ) - strlen( $b ) ) > 2 || preg_replace( '/\D/', '', $a ) !== preg_replace( '/\D/', '', $b ) ) {
        return false; // Different numbers are different pages: /tour-2024, /tour-2025.
    }
    if ( levenshtein( $a, $b ) <= ( $len < 12 ? 1 : 2 ) ) {
        return true;
    }

    $i = strspn( $a ^ $b, "\0" ); // The first place they differ.

    return strlen( $a ) === strlen( $b ) && $i < $len - 1 && $a[ $i ] === $b[ $i + 1 ] && $a[ $i + 1 ] === $b[ $i ] && substr( $a, $i + 2 ) === substr( $b, $i + 2 );
}

/**
 * roci_redirect_match_score()
 *
 * Internal. How well a page fits a missing address:
 *   100    its slug is the same
 *   90     its slug has the same words (/contact-us, /contact/)
 *   85     its title has the same words
 *   80     its slug is one slip away (/contcat, /contact/)
 *   60–75  two or more shared words that are all of the missing address's
 *          words and a third of all the words of both, or 60% of all of them,
 *          in its slug or its title
 *   20–59  a third or more of the words shared: weak, never first
 *   0      no match
 *
 * @param  string $slug  roci_redirect_wanted_slug().
 * @param  array  $words roci_redirect_words( $slug ).
 * @param  string $name  The page's slug, decoded, lowercase.
 * @param  string $title
 * @return array array( score, 'slug' | 'address' | 'title' ).
 */
function roci_redirect_match_score( $slug, $words, $name, $title ) {
    if ( $slug === $name ) {
        return array( 100, 'slug' );
    }

    $best = array( 0, '' );
    foreach ( array( 'address' => $name, 'title' => $title ) as $what => $text ) {
        $have   = roci_redirect_words( $text );
        $shared = count( array_intersect( $words, $have ) );
        if ( ! $shared ) {
            continue;
        }

        $part  = $shared / count( array_unique( array_merge( $words, $have ) ) );
        $score = 0;
        if ( 1.0 === (float) $part ) {
            $score = 'address' === $what ? 90 : 85;
        } elseif ( $shared >= 2 && ( ( count( $words ) === $shared && $part >= 1 / 3 ) || $part >= 0.6 ) ) {
            $score = 60 + (int) round( 15 * $part );
        } elseif ( $part >= 1 / 3 ) {
            $score = 20 + (int) round( 39 * $part );
        }
        if ( $score > $best[0] ) {
            $best = array( $score, $what );
        }
    }

    return $best[0] < 80 && roci_redirect_near( $slug, $name ) ? array( 80, 'address' ) : $best;
}

/**
 * roci_redirect_suggestions()
 *
 * Up to 3 pages a missing address may have meant, best first. On a tie: the
 * one with more of the address's other parts in its own path, then pages
 * before other types, then the oldest. None when the best is not a strong
 * match, or when an "Always okay" rule covers the address. A page that is
 * itself redirected is left out.
 *
 * @param  string $url  As logged.
 * @param  string $kind '404' | 'suppressed'.
 * @return array[] title, path, why ('slug' | 'address' | 'title'), score.
 */
function roci_redirect_suggestions( $url, $kind = '404' ) {
    global $wpdb;

    $slug = roci_redirect_wanted_slug( $url );
    if ( '' === $slug ) {
        return array();
    }

    $text = roci_404_address( $url )['text'];
    foreach ( roci_404_rules() as $rule ) {
        if ( roci_404_rule_matches( $rule, $text, $kind ) ) {
            return array();
        }
    }

    $types = roci_redirect_target_types();
    if ( ! $types ) {
        return array();
    }

    $words = roci_redirect_words( $slug );
    $found = array();
    $posts = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_name, post_title, post_type FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_password = '' AND post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ') ORDER BY ID DESC LIMIT 20000', $types ), ARRAY_A ); // phpcs:ignore WordPress.DB

    foreach ( (array) $posts as $post ) {
        $match = roci_redirect_match_score( $slug, $words, strtolower( rawurldecode( $post['post_name'] ) ), $post['post_title'] );
        if ( $match[0] ) {
            $found[] = array( 'id' => (int) $post['ID'], 'score' => $match[0], 'why' => $match[1], 'page' => 'page' === $post['post_type'] ? 0 : 1 );
        }
    }

    if ( ! $found || max( array_column( $found, 'score' ) ) < ROCI_REDIRECT_STRONG ) {
        return array();
    }

    // Addresses are worked out for the best few only.
    usort( $found, function ( $a, $b ) {
        return array( -$a['score'], $a['page'], $a['id'] ) <=> array( -$b['score'], $b['page'], $b['id'] );
    } );

    $rules = roci_redirects();
    $parts = explode( '/', trim( $text, '/' ) );
    $out   = array();
    foreach ( array_slice( $found, 0, 20 ) as $i => $f ) {
        $item = roci_redirect_target_item( $f['id'] );
        if ( null === $item || roci_404_address( $item['path'] )['text'] === $text || null !== roci_redirect_match( $item['path'], $rules ) ) {
            continue;
        }
        $shared = count( array_intersect( $parts, explode( '/', trim( roci_404_address( $item['path'] )['text'], '/' ) ) ) );
        $out[]  = $item + array( 'why' => $f['why'], 'score' => $f['score'], 'sort' => array( -$f['score'], -$shared, $i ) );
    }

    usort( $out, function ( $a, $b ) {
        return $a['sort'] <=> $b['sort'];
    } );

    if ( ! $out || $out[0]['score'] < ROCI_REDIRECT_STRONG ) {
        return array(); // The strong one was left out.
    }

    return array_map( function ( $o ) {
        unset( $o['sort'] );

        return $o;
    }, array_slice( $out, 0, 3 ) );
}

/**
 * roci_redirect_why_label()
 *
 * Internal. Why a page is suggested, in words.
 *
 * @param  string $why
 * @return string
 */
function roci_redirect_why_label( $why ) {
    if ( 'slug' === $why ) {
        return __( 'same address ending', 'rocinante' );
    }

    return 'title' === $why ? __( 'similar title', 'rocinante' ) : __( 'similar address', 'rocinante' );
}


// ============================================================
// THE PROOF
// ============================================================

/**
 * roci_redirect_check_code()
 *
 * Internal. The signed code for one path and one expiry time.
 *
 * @param  string $what 'ask' | 'answer'.
 * @param  string $path
 * @param  int    $exp
 * @return string
 */
function roci_redirect_check_code( $what, $path, $exp ) {
    return substr( hash_hmac( 'sha256', 'roci-target|' . $what . '|' . roci_redirect_key( roci_redirect_clean_path( $path ) ) . '|' . (int) $exp, wp_salt( 'nonce' ) ), 0, 32 );
}

/**
 * roci_redirect_checking()
 *
 * Whether this request is the site's own check of an address
 * (?roci_target_check=, signed for this path, valid 5 minutes).
 *
 * @return int The code's expiry time; 0 for any other request.
 */
function roci_redirect_checking() {
    if ( ! isset( $_GET['roci_target_check'] ) || ! is_string( $_GET['roci_target_check'] ) || ! preg_match( '/^(\d{10,12})-([a-f0-9]{32})$/', wp_unslash( $_GET['roci_target_check'] ), $m ) ) { // phpcs:ignore WordPress.Security -- a signed code, no action.
        return 0;
    }

    $exp  = (int) $m[1];
    $path = explode( '?', isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', 2 )[0]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only.

    return $exp >= time() && hash_equals( roci_redirect_check_code( 'ask', $path, $exp ), $m[2] ) ? $exp : 0;
}

/**
 * roci_redirect_check_answer()
 *
 * On template_redirect, for the site's own check only: the proof header, and
 * no page cache.
 */
function roci_redirect_check_answer() {
    $exp = roci_redirect_checking();
    if ( ! $exp || headers_sent() ) {
        return;
    }

    if ( ! defined( 'DONOTCACHEPAGE' ) ) {
        define( 'DONOTCACHEPAGE', true );
    }
    nocache_headers();
    header( 'X-Roci-Target: ' . roci_redirect_check_code( 'answer', explode( '?', (string) wp_unslash( $_SERVER['REQUEST_URI'] ), 2 )[0], $exp ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- hashed.
}
add_action( 'template_redirect', 'roci_redirect_check_answer', 2 );


// ============================================================
// THE CHECK
// ============================================================

/**
 * roci_redirect_own_host()
 *
 * Internal. Whether a URL is on this site (www. or not).
 *
 * @param  string $url
 * @return bool
 */
function roci_redirect_own_host( $url ) {
    return roci_redirect_site_host() === strtolower( preg_replace( '/^www\./i', '', (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
}

/**
 * roci_redirect_short()
 *
 * Internal. A URL as shown and stored: path + query on this site, the whole
 * URL elsewhere; without the check's own code.
 *
 * @param  string $url
 * @return string
 */
function roci_redirect_short( $url ) {
    $url = roci_redirect_without_code( $url );
    if ( ! roci_redirect_own_host( $url ) ) {
        return $url;
    }
    $url = preg_replace( '#^[a-z]+://[^/?\#]*#i', '', $url );

    return '' === $url || '/' !== $url[0] ? '/' . $url : $url;
}

/**
 * roci_redirect_request()
 *
 * Internal. One request, redirects not followed.
 *
 * @param  string $url Absolute, no fragment.
 * @return array array( 'state' => ok | gone | next | unsure, 'next' => URL,
 *               'note' => why unsure ).
 */
function roci_redirect_request( $url ) {
    $own  = roci_redirect_own_host( $url );
    $path = (string) wp_parse_url( $url, PHP_URL_PATH );
    $exp  = time() + 5 * MINUTE_IN_SECONDS;
    $args = array(
        'timeout'             => 8,
        'redirection'         => 0,
        'limit_response_size' => 256 * 1024,
    );
    $unsure = function ( $note ) {
        return array( 'state' => 'unsure', 'next' => '', 'note' => $note );
    };

    if ( $own ) {
        $args['sslverify'] = apply_filters( 'https_local_ssl_verify', false );
        $res               = wp_remote_get( $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . 'roci_target_check=' . $exp . '-' . roci_redirect_check_code( 'ask', $path, $exp ), $args );
    } else {
        $res = wp_safe_remote_get( $url, $args );
    }

    if ( is_wp_error( $res ) ) {
        return $unsure( __( 'it did not answer', 'rocinante' ) );
    }

    $header = function ( $name ) use ( $res ) {
        $value = wp_remote_retrieve_header( $res, $name );

        return is_array( $value ) ? (string) end( $value ) : (string) $value;
    };
    $code   = (int) wp_remote_retrieve_response_code( $res );
    $proven = $own && hash_equals( roci_redirect_check_code( 'answer', $path, $exp ), $header( 'x-roci-target' ) );

    if ( ! $proven && preg_match( '/request is being verified|one moment, please|just a moment|checking your browser/i', substr( (string) wp_remote_retrieve_body( $res ), 0, 20000 ) ) ) {
        return $unsure( __( 'a bot check answered instead', 'rocinante' ) );
    }
    if ( 404 === $code || 410 === $code ) {
        return array( 'state' => 'gone', 'next' => '', 'note' => '' );
    }
    if ( in_array( $code, array( 301, 302, 303, 307, 308 ), true ) && '' !== $header( 'location' ) ) {
        return array( 'state' => 'next', 'next' => (string) WP_Http::make_absolute_url( $header( 'location' ), $url ), 'note' => '' );
    }
    if ( 200 !== $code ) {
        /* translators: %d: an HTTP status code. */
        return $unsure( sprintf( __( 'it answered with code %d', 'rocinante' ), $code ) );
    }

    // A file (a PDF, an image) is not served by WordPress, so it has no proof.
    $type = strtolower( $header( 'content-type' ) );
    if ( $own && ! $proven && ( '' === $type || false !== strpos( $type, 'html' ) ) ) {
        return $unsure( __( 'something else answered in its place', 'rocinante' ) );
    }

    return array( 'state' => 'ok', 'next' => '', 'note' => '' );
}

/**
 * roci_redirect_check_target()
 *
 * Asks for the new address, step by step (see the file header).
 *
 * @param  string $source The old address, stored form.
 * @param  string $target The new address, stored form.
 * @return array array( 'state' => ok | gone | loop | moved | unsure, 'final' =>
 *               where it ends, 'note' => why unsure ).
 */
function roci_redirect_check_target( $source, $target ) {
    $hash  = strpos( $target, '#' );
    $mark  = false === $hash ? '' : substr( $target, $hash );
    $first = false === $hash ? $target : substr( $target, 0, $hash );
    $url   = 0 === strpos( $first, '/' ) ? roci_redirect_origin() . $first : $first;
    $rule  = array( array( 'source' => $source ) );
    $start = time();
    $seen  = array();
    $out   = array( 'state' => 'unsure', 'final' => $target, 'note' => __( 'it keeps redirecting', 'rocinante' ) );

    for ( $hop = 0; $hop <= ROCI_REDIRECT_CHECK_HOPS; $hop++ ) {
        $url = preg_replace_callback( '/[^\x21-\x7E]+/', function ( $m ) {
            return rawurlencode( $m[0] );
        }, explode( '#', $url, 2 )[0] );

        if ( isset( $seen[ $url ] ) ) {
            break;
        }
        $seen[ $url ] = true;

        $short = roci_redirect_short( $url );
        $own   = roci_redirect_own_host( $url );
        if ( $hop && $own && null !== roci_redirect_match( $short, $rule ) ) {
            $out = array( 'state' => 'loop', 'final' => $short, 'note' => '' );
            break;
        }

        // Off to a site that is not on the list: known enough, not asked.
        if ( ! $own && ! in_array( strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ), roci_redirect_allowed_hosts(), true ) ) {
            $out = array( 'state' => 'moved', 'final' => $short, 'note' => '' );
            break;
        }
        if ( time() - $start > ROCI_REDIRECT_CHECK_SECONDS ) {
            $out['note'] = __( 'it did not answer', 'rocinante' );
            break;
        }

        $res = roci_redirect_request( $url );
        if ( 'next' === $res['state'] ) {
            $url = roci_redirect_without_code( $res['next'] );
            continue;
        }

        $same = rawurldecode( roci_redirect_short( $first ) ) === rawurldecode( $short );
        $out  = array(
            'state' => 'ok' === $res['state'] && ! $same ? 'moved' : $res['state'],
            'final' => $same ? $target : $short . $mark,
            'note'  => $res['note'],
        );
        break;
    }

    // The answer took time. Forget the list as read before it, so a redirect
    // someone else added or deleted meanwhile is not overwritten.
    wp_cache_delete( 'roci_redirects', 'options' );
    wp_cache_delete( 'notoptions', 'options' );

    return $out;
}

/**
 * roci_redirect_without_code()
 *
 * Internal. A URL without the check's own code, which WordPress passes on when
 * it redirects.
 *
 * @param  string $url Absolute.
 * @return string
 */
function roci_redirect_without_code( $url ) {
    return preg_replace( '/[?&](?=#|$)/', '', preg_replace( '/([?&])roci_target_check=[^&#]*&?/', '$1', $url ) );
}


// ============================================================
// CHECK, THEN SAVE
// ============================================================

/**
 * roci_redirect_try()
 *
 * What both forms do: the save guards, the check, then roci_redirect_add().
 * wp roci redirect add and direct calls of roci_redirect_add() skip the check.
 *
 * @param  string $source As typed.
 * @param  string $target As typed.
 * @param  int    $type   301 | 302.
 * @param  string $accept 'unsure': the person saw that answer for this pair of
 *                        addresses and saves anyway. Ignored when they did not
 *                        (kept 15 minutes per user), and when the check now
 *                        gets an answer.
 * @return array array( 'status' => saved | refused | moved | unsure, 'message',
 *               'id' => the new rule, 'final' => the address offered or '' ).
 */
function roci_redirect_try( $source, $target, $type = 301, $accept = '' ) {
    $answer = function ( $status, $message, $id = '', $final = '' ) {
        return array( 'status' => $status, 'message' => $message, 'id' => $id, 'final' => $final );
    };

    $rule  = roci_redirect_validate( $source, $target, $type );
    $check = null;
    if ( is_wp_error( $rule ) ) {
        // 8.46.2: redirected by this list. The guards then run for the address
        // it ends at, and the answer below offers that one.
        $chain = 'roci_redirect_chain' === $rule->get_error_code() ? $rule->get_error_data() : null;
        $end   = is_array( $chain ) && '' !== $chain['final'] ? roci_redirect_validate( $source, $chain['final'], $type ) : $rule;
        if ( is_wp_error( $end ) ) {
            /* translators: 1: the new address, 2: the old address. */
            return $answer( 'refused', 'roci_redirect_same' === $end->get_error_code() && $end !== $rule ? sprintf( __( '%1$s already sends visitors back to %2$s, so they would go round in circles. Choose another address.', 'rocinante' ), $chain['target'], $chain['final'] ) : $end->get_error_message() );
        }

        $check = roci_redirect_check_target( $end['source'], $end['target'] );
        $rule  = array_merge( $end, array( 'target' => $chain['target'] ) );
        if ( in_array( $check['state'], array( 'ok', 'unsure' ), true ) ) { // When unsure, the box comes once it is chosen.
            $check = array( 'state' => 'moved', 'final' => $end['target'], 'note' => '' );
        }
    }

    $seen = 'roci_redirect_seen_' . get_current_user_id();
    $pair = md5( $rule['source'] . '|' . $rule['target'] );

    $check = null !== $check ? $check : roci_redirect_check_target( $rule['source'], $rule['target'] );
    $known = 'unsure' === $check['state'] && 'unsure' === $accept && get_transient( $seen ) === 'unsure|' . $pair;

    if ( 'ok' !== $check['state'] && ! $known ) {
        if ( 'gone' === $check['state'] ) {
            return $answer( 'refused', $check['final'] === $rule['target']
                /* translators: %s: an address. */
                ? sprintf( __( '%s does not exist either (404). Choose another address.', 'rocinante' ), $rule['target'] )
                /* translators: 1: the address typed, 2: where it leads. */
                : sprintf( __( '%1$s leads to %2$s, which does not exist (404). Choose another address.', 'rocinante' ), $rule['target'], $check['final'] ) );
        }
        if ( 'loop' === $check['state'] ) {
            /* translators: 1: the new address, 2: the old address. */
            return $answer( 'refused', sprintf( __( '%1$s already sends visitors back to %2$s, so they would go round in circles. Choose another address.', 'rocinante' ), $rule['target'], $rule['source'] ) );
        }
        if ( 'moved' === $check['state'] ) {
            $offer = is_wp_error( roci_redirect_validate( $source, $check['final'], $type ) ) || preg_match( '#^/(wp-admin|wp-login\.php)#i', $check['final'] ) ? '' : $check['final'];

            return $answer( 'moved', '' !== $offer
                /* translators: 1: the address typed, 2: where it leads. */
                ? sprintf( __( 'Not saved yet: %1$s sends visitors on to %2$s. Use that address, so they get there in one step.', 'rocinante' ), $rule['target'], $offer )
                /* translators: 1: the address typed, 2: where it leads. */
                : sprintf( __( 'Not saved yet: %1$s sends visitors on to %2$s, which a redirect here cannot point to. Choose another address.', 'rocinante' ), $rule['target'], $check['final'] ), '', $offer );
        }
        if ( 'unsure' === $check['state'] ) {
            set_transient( $seen, 'unsure|' . $pair, 15 * MINUTE_IN_SECONDS );
            /* translators: 1: an address, 2: the reason, e.g. "a bot check answered instead". */
            $message = sprintf( __( 'Not saved yet: couldn’t check %1$s (%2$s). Open it yourself to be sure, then tick the box and save.', 'rocinante' ), $rule['target'], $check['note'] );
            if ( 0 === strpos( $rule['target'], '/' ) && null !== roci_404_own_page( roci_redirect_origin() . $rule['target'] ) ) {
                $message .= ' ' . __( 'WordPress does have a published page there.', 'rocinante' );
            }

            return $answer( 'unsure', $message );
        }
    }

    $id = roci_redirect_add( $source, $target, $type ); // Runs the guards again: the check took time.
    if ( is_wp_error( $id ) ) {
        return $answer( 'refused', $id->get_error_message() );
    }
    delete_transient( $seen );

    /* translators: 1: old address, 2: new address. */
    $message = sprintf( __( 'Redirect added: %1$s → %2$s.', 'rocinante' ), $rule['source'], $rule['target'] );
    $note    = roci_redirect_source_note( $rule['source'] );

    return $answer( 'saved', '' !== $note ? $message . ' ' . $note : $message, $id );
}
