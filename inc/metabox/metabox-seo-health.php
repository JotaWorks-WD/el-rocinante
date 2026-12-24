<?php
/**
 * Metabox — SEO Health tab
 *
 * The checklist beside the Google, Facebook and Twitter previews in the SEO Settings
 * box. The rules and their texts are in seo-health-rules.php; dist/js/seo-panel.js runs
 * them on what is on the screen, saved or not, and draws them with the previews. This
 * file holds the styles and gives the script what the server knows.
 *
 * THE SCRIPT LOADS ON EVERY EDIT SCREEN WITH THE SEO BOX, with the previews switched off
 * in Theme Settings too: it also keeps the Page Slug field and the editor's own slug the
 * same (see "SLUG FIELD" in metabox-seo-fields.php).
 *
 * v1.3.0 (8.27.0): a warning for each pasted node the theme prints itself.
 * v1.4.0 (8.29.0): title length 50-60; the slug check compares words.
 * v2.0.0 (8.40.0): the inline script became seo-panel.js. Images come from the editor's
 * value instead of its sidebar, the slug and the OG image follow every change, fallbacks
 * are notes, and a noindex page says so first.
 *
 * File:    inc/metabox/metabox-seo-health.php
 * Version: 2.0.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

// ============================================================
// SEO HEALTH TAB
// ============================================================

/**
 * roci_seo_health_html()
 *
 * (internal) The tab's styles, as a Meta Box field. Its <div> is in the preview's markup.
 *
 * @param  string $default_og_image Unused; kept for callers.
 * @return array
 */
function roci_seo_health_html( $default_og_image = '' ) {
    return array(
        'type' => 'custom_html',
        'std'  => '
        <style>
            #roci-health-panel { padding: 4px 0; }
            .roci-health-item {
                display: flex;
                align-items: flex-start;
                gap: 10px;
                padding: 8px 0;
                border-bottom: 1px solid #f0f0f0;
                font-size: 13px;
                line-height: 1.4;
            }
            .roci-health-item:last-child { border-bottom: none; }
            .roci-health-icon { font-size: 15px; flex-shrink: 0; margin-top: 1px; }
            .roci-health-label { font-weight: 600; color: #1e1e1e; }
            .roci-health-note { color: #646970; font-size: 12px; margin-top: 2px; overflow-wrap: anywhere; }
            .roci-health-pass { color: #007017; }
            .roci-health-fail { color: #d63638; }
            .roci-health-skip { color: #646970; }
            .roci-health-note-row { color: #2271b1; }
            .roci-health-warn { color: #996800; }
            .roci-health-section {
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #646970;
                padding: 12px 0 4px;
            }
        </style>
        ',
    );
}

/**
 * roci_seo_panel_data()
 *
 * (internal) What seo-panel.js starts from: the rules' limits and texts, and the saved
 * post as the rules read it.
 *
 * @param  WP_Post $post
 * @param  bool    $block The block editor.
 * @return array
 */
function roci_seo_panel_data( $post, $block ) {
    $input = roci_seo_health_input( $post->ID );

    $input['theme_nodes'] = (object) $input['theme_nodes'];

    return array(
        'config'  => roci_seo_health_config(),
        'input'   => $input,
        'title'   => 'auto-draft' === $post->post_status ? '' : html_entity_decode( $post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
        'pattern' => roci_seo_health_title_pattern( $input['front'] ),
        'home'    => untrailingslashit( home_url() ),
        'block'   => (bool) $block,
        'media'   => esc_url_raw( rest_url( 'wp/v2/media/' ) ),
        'nonce'   => wp_create_nonce( 'wp_rest' ),
        'preview' => array(
            'title'    => __( 'Page Title', 'rocinante' ),
            'desc'     => __( 'No meta description set.', 'rocinante' ),
            'no_image' => __( 'No image set', 'rocinante' ),
            'og'       => __( 'Using: OG Image field', 'rocinante' ),
            'featured' => __( 'Using: Featured Image (fallback)', 'rocinante' ),
            'default'  => __( 'Using: Site default OG image (fallback)', 'rocinante' ),
            /* translators: 1: characters used, 2: the limit. */
            'count'    => __( '%1$s / %2$s characters', 'rocinante' ),
        ),
    );
}

/** (internal) The script, on the edit screen of a post type with the SEO box. */
function roci_seo_panel_enqueue( $hook ) {
    $post = get_post();

    if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $post || ! in_array( $post->post_type, roci_get_seo_post_types(), true ) ) {
        return;
    }

    $screen = get_current_screen();
    $block  = $screen && $screen->is_block_editor();
    $file   = '/dist/js/seo-panel.js';

    wp_enqueue_script( 'roci-seo-panel', get_template_directory_uri() . $file, $block ? array( 'wp-data', 'wp-editor' ) : array( 'jquery' ), filemtime( get_template_directory() . $file ), true );
    wp_add_inline_script( 'roci-seo-panel', 'window.rociSeoPanel = ' . wp_json_encode( roci_seo_panel_data( $post, $block ), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'roci_seo_panel_enqueue' );
