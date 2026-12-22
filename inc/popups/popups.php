<?php
/**
 * Popups — the module (roci-popups): which popups a page prints, and how
 *
 * Loaded only when the child declares add_theme_support( 'roci-popups' )
 * (functions.php, after_setup_theme 100). Without the flag nothing here runs
 * and the child-facing helpers in functions.php return '' / 0 / array().
 *
 * A POPUP is a roci_popup post (Popups in wp-admin, popups-cpt.php) or one the
 * child declares in code, at file scope (read once per request):
 *
 *   add_filter( 'roci_popups', function ( $popups ) {
 *       $popups['enquiry'] = array(
 *           'title'    => 'Send an enquiry',
 *           'content'  => '[roci_form id="enquiry"]',   // blocks, HTML, shortcodes
 *           'settings' => array( 'size' => 'medium' ),  // see roci_popup_settings()
 *       );
 *       return $popups;
 *   } );
 *
 * A code popup wins over a wp-admin one with the same slug.
 *
 * OPENING ONE: any link to #popup-{slug}, any element with
 * data-roci-popup="{slug}", or roci_popup_link() in a template.
 *
 * WHAT A PAGE PRINTS: only popups it can open. roci_popup_link() and
 * roci_popup_needed() ask for one; the_content and jw_wysiwyg_body() are
 * scanned for links. Last word: roci_popups_on_page( $slugs, $post_id ). They
 * are printed in wp_footer, outside the loop, so "the current page" stays the
 * page (a form's hidden page_title field never names the popup).
 *
 * WITHOUT JAVASCRIPT the link jumps to the popup, which shows as a section at
 * the foot of the page (:target, components/_popups.scss); a form in it posts,
 * and the reply prints the popup with the open attribute.
 *
 * MOVING FROM POPUP MAKER: a popup may carry its old Popup Maker ID (old_id).
 * roci_popup_from_old_id() finds it, and old popmake-{id} triggers open it.
 * Both are ignored while Popup Maker is active, so deactivating the plugin is
 * the switch and activating it again is the way back.
 *
 * File:    inc/popups/popups.php
 * Version: 1.0.0
 * Updated: 2026-12-22
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

require_once get_template_directory() . '/inc/popups/popups-cpt.php';

/** The query argument of an editor's preview: the popup's post ID. */
const ROCI_POPUP_PREVIEW = 'roci_popup_preview';

// ------------------------------------------------------------------- data ---

/**
 * roci_popup_settings()
 *
 * A popup's settings with defaults, every value checked.
 *
 *   size         small | medium | large | full           (medium)
 *   phone        sheet | center | full, under 48em       (sheet)
 *   close_label  the close button's name                 ("Close")
 *   backdrop     a click outside closes it               (true)
 *   hide_title   the title is for screen readers only    (false)
 *   old_id       the Popup Maker popup it replaces       (0)
 *
 * @param  array $raw
 * @return array
 */
function roci_popup_settings( $raw ) {
    $raw   = is_array( $raw ) ? $raw : array();
    $size  = isset( $raw['size'] ) ? $raw['size'] : '';
    $phone = isset( $raw['phone'] ) ? $raw['phone'] : '';
    $label = isset( $raw['close_label'] ) && is_scalar( $raw['close_label'] ) ? trim( (string) $raw['close_label'] ) : '';

    return array(
        'size'        => in_array( $size, array( 'small', 'medium', 'large', 'full' ), true ) ? $size : 'medium',
        'phone'       => in_array( $phone, array( 'sheet', 'center', 'full' ), true ) ? $phone : 'sheet',
        'close_label' => '' !== $label ? $label : __( 'Close', 'rocinante' ),
        'backdrop'    => ! isset( $raw['backdrop'] ) || ! in_array( $raw['backdrop'], array( false, 0, '0', 'no' ), true ),
        'hide_title'  => ! empty( $raw['hide_title'] ),
        'old_id'      => isset( $raw['old_id'] ) && is_scalar( $raw['old_id'] ) ? absint( $raw['old_id'] ) : 0,
    );
}

/**
 * roci_code_popups()
 *
 * The popups declared on roci_popups, slug => popup. Read once per request.
 *
 * @return array<string, array>
 */
function roci_code_popups() {
    static $popups = null;

    if ( null !== $popups ) {
        return $popups;
    }

    $popups = array();
    $raw    = apply_filters( 'roci_popups', array() );

    foreach ( is_array( $raw ) ? $raw : array() as $slug => $popup ) {
        $slug = sanitize_key( $slug );
        if ( '' === $slug || ! is_array( $popup ) ) {
            continue;
        }
        $popups[ $slug ] = array(
            'slug'     => $slug,
            'id'       => 0,
            'title'    => isset( $popup['title'] ) ? (string) $popup['title'] : '',
            'content'  => isset( $popup['content'] ) ? (string) $popup['content'] : '',
            'settings' => roci_popup_settings( isset( $popup['settings'] ) ? $popup['settings'] : array() ),
        );
    }

    return $popups;
}

/**
 * roci_popup_from_post()
 *
 * (internal) A roci_popup post as a popup, or null: published, or the one an
 * editor is previewing.
 *
 * @param  WP_Post|null $post
 * @return array|null
 */
function roci_popup_from_post( $post ) {
    if ( ! $post || 'roci_popup' !== $post->post_type ) {
        return null;
    }
    if ( 'publish' !== $post->post_status && (int) $post->ID !== roci_popup_preview_id() ) {
        return null;
    }

    $settings = array();
    foreach ( array( 'size', 'phone', 'close_label', 'backdrop', 'hide_title', 'old_id' ) as $key ) {
        $value = get_post_meta( $post->ID, 'roci_popup_' . $key, true );
        if ( '' !== $value ) {
            $settings[ $key ] = $value;
        }
    }

    $slug = sanitize_key( $post->post_name );

    return array(
        'slug'     => '' !== $slug ? $slug : 'p' . $post->ID, // A draft has no slug yet.
        'id'       => (int) $post->ID,
        'title'    => (string) $post->post_title,
        'content'  => (string) $post->post_content,
        'settings' => roci_popup_settings( $settings ),
    );
}

/**
 * roci_popup_by_slug()
 *
 * @param  string $slug
 * @return array|null
 */
function roci_popup_by_slug( $slug ) {
    $slug = is_scalar( $slug ) ? sanitize_key( $slug ) : '';
    if ( '' === $slug ) {
        return null;
    }

    $code = roci_code_popups();

    return isset( $code[ $slug ] ) ? $code[ $slug ] : roci_popup_from_post( get_page_by_path( $slug, OBJECT, 'roci_popup' ) );
}

/**
 * roci_get_popup()
 *
 * One usable popup by post ID (what a select stores) or slug, else null.
 *
 * @param  int|string $ref
 * @return array|null
 */
function roci_get_popup( $ref ) {
    if ( ! is_scalar( $ref ) || '' === (string) $ref ) {
        return null;
    }

    if ( ctype_digit( (string) $ref ) ) {
        $popup = (int) $ref ? roci_popup_from_post( get_post( (int) $ref ) ) : null;
        if ( $popup ) {
            return roci_popup_by_slug( $popup['slug'] ) ?: $popup; // Code wins on a shared slug.
        }
    }

    return roci_popup_by_slug( (string) $ref );
}

/**
 * roci_popup_preview_id()
 *
 * The popup this editor is previewing (?roci_popup_preview={id}), or 0.
 *
 * @return int
 */
function roci_popup_preview_id() {
    $id = isset( $_GET[ ROCI_POPUP_PREVIEW ] ) && is_scalar( $_GET[ ROCI_POPUP_PREVIEW ] ) ? absint( $_GET[ ROCI_POPUP_PREVIEW ] ) : 0;

    return $id && 'roci_popup' === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ? $id : 0;
}

/**
 * roci_popups_list()
 *
 * Every usable popup's reference => title: the post ID for a wp-admin popup,
 * the slug for one in code. For a select field (roci_popup_options()).
 *
 * @return array<int|string, string>
 */
function roci_popups_list() {
    $code    = roci_code_popups();
    $options = array();

    foreach ( $code as $slug => $popup ) {
        $options[ $slug ] = '' !== $popup['title'] ? $popup['title'] : $slug;
    }
    foreach ( get_posts( array( 'post_type' => 'roci_popup', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
        if ( ! isset( $code[ $post->post_name ] ) ) {
            $options[ $post->ID ] = '' !== $post->post_title ? $post->post_title : $post->post_name;
        }
    }

    return $options;
}

// ----------------------------------------------------------- Popup Maker ---

/**
 * roci_popup_maker_active()
 *
 * Whether Popup Maker still runs the site's old popups.
 *
 * @return bool
 */
function roci_popup_maker_active() {
    return (bool) apply_filters( 'roci_popup_maker_active', class_exists( 'Popup_Maker', false ) || function_exists( 'pum' ) );
}

/**
 * roci_popup_by_old_id()
 *
 * (internal) The popup that replaces a Popup Maker popup; null while Popup
 * Maker is active.
 *
 * @param  int|string $old_id
 * @return array|null
 */
function roci_popup_by_old_id( $old_id ) {
    static $found = array();

    $old_id = is_scalar( $old_id ) ? absint( $old_id ) : 0;
    if ( ! $old_id || roci_popup_maker_active() ) {
        return null;
    }
    if ( array_key_exists( $old_id, $found ) ) {
        return $found[ $old_id ];
    }

    $found[ $old_id ] = null;
    foreach ( roci_code_popups() as $popup ) {
        if ( $old_id === $popup['settings']['old_id'] ) {
            return $found[ $old_id ] = $popup;
        }
    }

    $posts = get_posts( array(
        'post_type'   => 'roci_popup',
        'post_status' => 'publish',
        'numberposts' => 1,
        'orderby'     => 'ID',
        'order'       => 'ASC',
        'meta_key'    => 'roci_popup_old_id',
        'meta_value'  => (string) $old_id,
    ) );

    return $found[ $old_id ] = $posts ? roci_get_popup( $posts[0]->ID ) : null;
}

// ---------------------------------------------------- what this page needs ---

/**
 * roci_popups_queue()
 *
 * (internal) The slugs asked for on this page, in order.
 *
 * @param  string $add
 * @return string[]
 */
function roci_popups_queue( $add = '' ) {
    static $slugs = array();

    if ( '' !== $add && ! in_array( $add, $slugs, true ) ) {
        $slugs[] = $add;
    }

    return $slugs;
}

/**
 * roci_popups_scan()
 *
 * Ask for every popup a piece of HTML links to. Returns the HTML unchanged, so
 * it can sit on a filter.
 *
 * @param  string $html
 * @return string
 */
function roci_popups_scan( $html ) {
    if ( ! is_string( $html ) || is_admin() || ( false === stripos( $html, 'popup' ) && false === strpos( $html, 'popmake-' ) ) ) {
        return $html;
    }

    if ( preg_match_all( '/(?:#popup-|data-roci-popup=["\'])([a-z0-9_-]+)/i', $html, $links ) ) {
        foreach ( array_unique( $links[1] ) as $slug ) {
            $popup = roci_popup_by_slug( $slug );
            if ( $popup ) {
                roci_popups_queue( $popup['slug'] );
            }
        }
    }
    if ( preg_match_all( '/popmake-(\d+)/', $html, $links ) ) {
        foreach ( array_unique( $links[1] ) as $old_id ) {
            $popup = roci_popup_by_old_id( $old_id );
            if ( $popup ) {
                roci_popups_queue( $popup['slug'] );
            }
        }
    }

    return $html;
}
add_filter( 'the_content', 'roci_popups_scan', 99 );

/**
 * roci_popup_link_markup()
 *
 * What roci_popup_link() returns; its docblock has the arguments.
 *
 * @param  int|string $ref
 * @param  array      $args
 * @return string
 */
function roci_popup_link_markup( $ref, $args ) {
    $args  = wp_parse_args( $args, array( 'label' => '', 'class' => '', 'after' => '', 'fallback_url' => '' ) );
    $popup = roci_get_popup( $ref );

    if ( ! $popup && '' === (string) $args['fallback_url'] ) {
        return jw_debug_comment( sprintf( 'roci_popup_link(): no published popup "%s".', is_scalar( $ref ) ? $ref : '' ) );
    }

    if ( $popup ) {
        roci_popups_queue( $popup['slug'] );
    }

    $label = '' !== (string) $args['label'] || ! $popup ? (string) $args['label'] : $popup['title'];

    return '<a' . ( '' !== (string) $args['class'] ? ' class="' . esc_attr( $args['class'] ) . '"' : '' )
        . ' href="' . ( $popup ? '#popup-' . esc_attr( $popup['slug'] ) : esc_url( $args['fallback_url'] ) ) . '">'
        . esc_html( $label ) . $args['after'] . '</a>'; // 'after' is the template's own markup (an icon).
}

// ---------------------------------------------------------------- printing ---

/**
 * roci_popup_context()
 *
 * The slug of the popup being rendered, '' outside one. roci_render_form()
 * reads it to give a form in a popup its own ids.
 *
 * @param  string|null $set
 * @return string
 */
function roci_popup_context( $set = null ) {
    static $slug = '';

    if ( null !== $set ) {
        $slug = (string) $set;
    }

    return $slug;
}

/**
 * roci_popup_content()
 *
 * (internal) A popup's content as HTML: what the_content does to blocks,
 * paragraphs, embeds and shortcodes, without running the_content itself (a
 * theme's or plugin's callbacks there expect the page's own text).
 *
 * @param  array $popup
 * @return string
 */
function roci_popup_content( $popup ) {
    global $wp_embed;

    roci_popup_context( $popup['slug'] );

    $html = $popup['content'];
    if ( $wp_embed instanceof WP_Embed ) {
        $html = $wp_embed->autoembed( $wp_embed->run_shortcode( $html ) );
    }
    $html = has_blocks( $html ) ? do_blocks( $html ) : wpautop( $html );
    $html = do_shortcode( shortcode_unautop( wptexturize( $html ) ) );
    $html = wp_filter_content_tags( $html, 'roci_popup' );
    $html = str_replace( ']]>', ']]&gt;', $html );

    roci_popup_context( '' );

    return roci_popups_scan( $html ); // A popup may link to another one.
}

/**
 * roci_popup_reply_slug()
 *
 * (internal) The popup whose form this request answers (a page POST with
 * errors, or its success address), or ''.
 *
 * @return string
 */
function roci_popup_reply_slug() {
    $at = function_exists( 'roci_forms_request_at' ) ? roci_forms_request_at() : '';

    return 0 === strpos( $at, 'popup-' ) ? preg_replace( '/--\d+$/', '', substr( $at, 6 ) ) : '';
}

/**
 * roci_print_popups()
 *
 * The page's popups, on wp_footer 5: before the footer scripts (20), so a form
 * inside one still gets its script.
 */
function roci_print_popups() {
    $reply   = roci_popup_reply_slug();
    $preview = roci_popup_preview_id();
    $opened  = $preview ? roci_popup_from_post( get_post( $preview ) ) : ( '' !== $reply ? roci_popup_by_slug( $reply ) : null );

    if ( $opened ) {
        roci_popups_queue( $opened['slug'] );
    }

    $done = array();
    $old  = array();

    // Rendering one can ask for another, so read the queue again each round.
    do {
        $todo = apply_filters( 'roci_popups_on_page', roci_popups_queue(), (int) get_queried_object_id() );
        $todo = array_diff( array_map( 'sanitize_key', array_filter( (array) $todo, 'is_string' ) ), $done );

        foreach ( array_unique( $todo ) as $slug ) {
            $done[] = $slug;
            $popup  = $preview && $opened && $opened['slug'] === $slug ? $opened : roci_popup_by_slug( $slug );
            if ( ! $popup ) {
                continue;
            }
            if ( $popup['settings']['old_id'] && ! roci_popup_maker_active() ) {
                $old[ $popup['settings']['old_id'] ] = $slug;
            }
            get_template_part( 'template-parts/popup', null, array(
                'popup'   => $popup,
                'html'    => roci_popup_content( $popup ),
                'open'    => $slug === $reply,
                'preview' => $preview && $opened && $opened['slug'] === $slug,
                'classes' => apply_filters( 'roci_popup_classes', array(
                    'roci-popup',
                    'roci-popup--' . $popup['settings']['size'],
                    'roci-popup--phone-' . $popup['settings']['phone'],
                ), $popup ),
            ) );
        }
    } while ( $todo );

    // Editors get the script everywhere: it marks a link whose popup is missing.
    $editor = current_user_can( 'edit_pages' );
    if ( ! $done && ! $editor ) {
        return;
    }

    wp_enqueue_script( 'el-rocinante-popups', get_template_directory_uri() . '/dist/js/popups.js', array(), filemtime( get_template_directory() . '/dist/js/popups.js' ), true );
    wp_add_inline_script( 'el-rocinante-popups', 'window.rociPopups=' . wp_json_encode( array(
        'old'     => (object) $old,
        'missing' => $editor ? __( 'No published popup has this link. Only editors see this note.', 'rocinante' ) : '',
    ) ) . ';', 'before' );
}
add_action( 'wp_footer', 'roci_print_popups', 5 );
