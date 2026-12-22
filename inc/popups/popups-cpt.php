<?php
/**
 * Popups — the Popups screen: the roci_popup post type and its settings
 *
 * Loaded by popups.php, only with the roci-popups flag.
 *
 * WHO: the page capabilities, so Editors and administrators.
 * NOT PUBLIC: no address of its own, never in search, the sitemap or llms.txt.
 * REST: the block editor needs show_in_rest, and core lets anyone read a
 * published post there, so Roci_REST_Popups_Controller asks for edit rights on
 * every read.
 * THE LINK: #popup-{slug}. The block editor offers no slug field for a type
 * without a public page, so the Link box has one. A slug always fits an HTML
 * id (a title in a non-Latin script would give an encoded one): else p{ID}.
 *
 * Settings are Meta Box fields, one meta row each, roci_popup_{key}; the keys
 * and defaults are roci_popup_settings()'s.
 *
 * 1.0.1 (8.36.0) — the list screen's heading carries its ship name.
 *
 * File:    inc/popups/popups-cpt.php
 * Version: 1.0.1
 * Updated: 2026-12-22
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_register_popup_cpt()
 */
function roci_register_popup_cpt() {
    register_post_type( 'roci_popup', array(
        'labels'                => array(
            'name'               => __( 'Popups', 'rocinante' ),
            'singular_name'      => __( 'Popup', 'rocinante' ),
            'add_new'            => __( 'Add popup', 'rocinante' ),
            'add_new_item'       => __( 'Add popup', 'rocinante' ),
            'edit_item'          => __( 'Edit popup', 'rocinante' ),
            'new_item'           => __( 'New popup', 'rocinante' ),
            'all_items'          => __( 'All popups', 'rocinante' ),
            'search_items'       => __( 'Search popups', 'rocinante' ),
            'not_found'          => __( 'No popups yet.', 'rocinante' ),
            'not_found_in_trash' => __( 'No popups in the trash.', 'rocinante' ),
        ),
        'public'                => false,
        'publicly_queryable'    => false,
        'exclude_from_search'   => true,
        'show_ui'               => true,
        'show_in_menu'          => true,
        'show_in_nav_menus'     => false,
        'show_in_admin_bar'     => false,
        'show_in_rest'          => true,
        'rest_controller_class' => 'Roci_REST_Popups_Controller',
        'menu_icon'             => 'dashicons-admin-comments',
        'menu_position'         => 21,
        'supports'              => array( 'title', 'editor', 'revisions' ),
        'has_archive'           => false,
        'rewrite'               => false,
        'query_var'             => false,
        'capability_type'       => 'page',
        'map_meta_cap'          => true,
    ) );
}
add_action( 'init', 'roci_register_popup_cpt' );

/**
 * roci_popup_list_heading()
 *
 * On load-edit.php: "Popups · Airlock" as the list screen's heading. Changed
 * here, after the admin menu is built, so the menu title, the REST name and
 * every other use of the label stay plain.
 */
function roci_popup_list_heading() {
    $type = isset( $GLOBALS['typenow'] ) && 'roci_popup' === $GLOBALS['typenow'] ? get_post_type_object( 'roci_popup' ) : null;

    if ( $type ) {
        $type->labels->name = roci_display_label( $type->labels->name, 'popups' );
    }
}
add_action( 'load-edit.php', 'roci_popup_list_heading' );

/**
 * Roci_REST_Popups_Controller
 *
 * Core's posts controller; reading takes the right to edit.
 */
class Roci_REST_Popups_Controller extends WP_REST_Posts_Controller {

    /** @return true|WP_Error */
    public function get_items_permissions_check( $request ) {
        if ( ! current_user_can( 'edit_pages' ) ) {
            return new WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'rocinante' ), array( 'status' => rest_authorization_required_code() ) );
        }

        return parent::get_items_permissions_check( $request );
    }

    /** @return true|WP_Error */
    public function get_item_permissions_check( $request ) {
        if ( ! current_user_can( 'edit_post', (int) $request['id'] ) ) {
            return new WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'rocinante' ), array( 'status' => rest_authorization_required_code() ) );
        }

        return parent::get_item_permissions_check( $request );
    }

    /** @return bool */
    public function check_read_permission( $post ) {
        return current_user_can( 'edit_post', $post->ID );
    }
}

// ---------------------------------------------------------------- settings ---

add_filter( 'rwmb_meta_boxes', function ( $meta_boxes ) {
    $meta_boxes[] = array(
        'id'         => 'roci-popup-settings',
        'title'      => __( 'Popup settings', 'rocinante' ),
        'post_types' => array( 'roci_popup' ),
        'context'    => 'normal',
        'fields'     => array(
            array(
                'id'      => 'roci_popup_size',
                'type'    => 'select',
                'name'    => __( 'Size', 'rocinante' ),
                'options' => array(
                    'small'  => __( 'Small', 'rocinante' ),
                    'medium' => __( 'Medium', 'rocinante' ),
                    'large'  => __( 'Large', 'rocinante' ),
                    'full'   => __( 'Full screen', 'rocinante' ),
                ),
                'std'     => 'medium',
            ),
            array(
                'id'      => 'roci_popup_phone',
                'type'    => 'select',
                'name'    => __( 'On phones', 'rocinante' ),
                'options' => array(
                    'sheet'  => __( 'Slides from the bottom edge', 'rocinante' ),
                    'center' => __( 'Centred', 'rocinante' ),
                    'full'   => __( 'Full screen', 'rocinante' ),
                ),
                'std'     => 'sheet',
            ),
            array(
                'id'   => 'roci_popup_close_label',
                'type' => 'text',
                'name' => __( 'Close label', 'rocinante' ),
                'desc' => __( 'What screen readers call the × button. Empty: "Close".', 'rocinante' ),
            ),
            array(
                'id'      => 'roci_popup_backdrop',
                'type'    => 'select',
                'name'    => __( 'Close when clicking outside', 'rocinante' ),
                'options' => array(
                    'yes' => __( 'Yes', 'rocinante' ),
                    'no'  => __( 'No', 'rocinante' ),
                ),
                'std'     => 'yes',
            ),
            array(
                'id'   => 'roci_popup_hide_title',
                'type' => 'checkbox',
                'name' => __( 'Hide the title', 'rocinante' ),
                'desc' => __( 'Screen readers still get it: it is the popup\'s name.', 'rocinante' ),
            ),
            array(
                'id'   => 'roci_popup_old_id',
                'type' => 'number',
                'name' => __( 'Old Popup Maker ID', 'rocinante' ),
                'min'  => 0,
                'desc' => __( 'Only when this replaces a Popup Maker popup. Buttons that opened the old one open this one once Popup Maker is deactivated.', 'rocinante' ),
            ),
        ),
    );

    return $meta_boxes;
} );

// ------------------------------------------------------------ the Link box ---

/**
 * roci_popup_link_box()
 *
 * The side box: the popup's link, its name, and Preview.
 *
 * @param WP_Post $post
 */
function roci_popup_link_box( $post ) {
    $code = roci_code_popups();

    wp_nonce_field( 'roci_popup_slug', 'roci_popup_slug_nonce' );

    if ( '' === $post->post_name ) {
        echo '<p>' . esc_html__( 'Publish the popup, then reload this screen to see its link.', 'rocinante' ) . '</p>';
    } else {
        echo '<p>' . esc_html__( 'Link any button or text to:', 'rocinante' ) . '<br>' . roci_popup_copy_markup( $post->post_name ) . '</p>';
    }
    ?>
    <p>
        <label for="roci_popup_slug"><?php esc_html_e( 'Link name', 'rocinante' ); ?></label>
        <input class="widefat" type="text" id="roci_popup_slug" name="roci_popup_slug" value="<?php echo esc_attr( $post->post_name ); ?>">
        <?php if ( 'publish' === $post->post_status ) : ?>
            <span class="description"><?php esc_html_e( 'Links and buttons already use this name. If you change it, change them too.', 'rocinante' ); ?></span>
        <?php endif; ?>
    </p>
    <?php if ( isset( $code[ $post->post_name ] ) ) : ?>
        <p><strong><?php esc_html_e( 'The theme has its own popup with this name, and visitors get that one. Change the link name to use this one.', 'rocinante' ); ?></strong></p>
    <?php endif; ?>
    <p>
        <a class="button" href="<?php echo esc_url( roci_popup_preview_url( $post->ID ) ); ?>" target="roci-popup-preview"><?php esc_html_e( 'Preview', 'rocinante' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'rocinante' ); ?></span></a>
        <span class="description"><?php esc_html_e( 'Shows the last saved version.', 'rocinante' ); ?></span>
    </p>
    <?php
}
add_action( 'add_meta_boxes_roci_popup', function () {
    add_meta_box( 'roci-popup-link', __( 'Popup link', 'rocinante' ), 'roci_popup_link_box', 'roci_popup', 'side', 'high' );
} );

/**
 * roci_popup_preview_url()
 *
 * @param  int $id
 * @return string
 */
function roci_popup_preview_url( $id ) {
    return add_query_arg( ROCI_POPUP_PREVIEW, (int) $id, home_url( '/' ) );
}

/**
 * roci_popup_copy_markup()
 *
 * (internal) "#popup-{slug}" and its Copy button.
 *
 * @param  string $slug
 * @return string
 */
function roci_popup_copy_markup( $slug ) {
    $link = '#popup-' . $slug;

    return '<code>' . esc_html( $link ) . '</code> <button type="button" class="button button-small" data-roci-copy="' . esc_attr( $link ) . '">'
        . esc_html__( 'Copy', 'rocinante' ) . '<span class="screen-reader-text"> ' . esc_html( $link ) . '</span></button>';
}

/**
 * roci_popup_post_data()
 *
 * The slug on save: the Link box's, when sent; always one that fits an id.
 * Core has made its slug unique before this filter, so a changed one is made
 * unique again here.
 *
 * @param  array $data    Slashed post data.
 * @param  array $postarr
 * @return array
 */
function roci_popup_post_data( $data, $postarr ) {
    if ( 'roci_popup' !== $data['post_type'] ) {
        return $data;
    }

    $id   = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
    $slug = (string) $data['post_name'];

    if ( $id && isset( $_POST['roci_popup_slug'], $_POST['roci_popup_slug_nonce'], $_POST['post_ID'] )
        && $id === (int) $_POST['post_ID']
        && is_string( $_POST['roci_popup_slug'] )
        && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['roci_popup_slug_nonce'] ) ), 'roci_popup_slug' ) ) {
        $sent = sanitize_title( wp_unslash( $_POST['roci_popup_slug'] ) );
        $slug = '' !== $sent ? $sent : $slug;
    }

    if ( '' !== $slug && sanitize_key( $slug ) !== $slug ) {
        $slug = 'p' . ( $id ? $id : time() );
    }
    if ( $slug !== $data['post_name'] ) {
        $data['post_name'] = wp_unique_post_slug( $slug, $id, $data['post_status'], 'roci_popup', 0 );
    }

    return $data;
}
add_filter( 'wp_insert_post_data', 'roci_popup_post_data', 10, 2 );

// ---------------------------------------------------------------- the list ---

add_filter( 'manage_roci_popup_posts_columns', function ( $columns ) {
    $date = isset( $columns['date'] ) ? array( 'date' => $columns['date'] ) : array();
    unset( $columns['date'] );

    return $columns + array( 'roci_popup_link' => __( 'Link', 'rocinante' ) ) + $date;
} );

add_action( 'manage_roci_popup_posts_custom_column', function ( $column, $post_id ) {
    if ( 'roci_popup_link' === $column ) {
        $slug = (string) get_post_field( 'post_name', $post_id );
        echo '' !== $slug ? roci_popup_copy_markup( $slug ) : '—'; // Escaped where it is built.
    }
}, 10, 2 );

// Core offers this list no View link (the type has no page), so Preview.
add_filter( 'page_row_actions', 'roci_popup_row_actions', 10, 2 );
add_filter( 'post_row_actions', 'roci_popup_row_actions', 10, 2 );

/**
 * roci_popup_row_actions()
 *
 * @param  array   $actions
 * @param  WP_Post $post
 * @return array
 */
function roci_popup_row_actions( $actions, $post ) {
    if ( 'roci_popup' === $post->post_type && 'trash' !== $post->post_status && current_user_can( 'edit_post', $post->ID ) ) {
        $actions['roci_popup_preview'] = '<a href="' . esc_url( roci_popup_preview_url( $post->ID ) ) . '">' . esc_html__( 'Preview', 'rocinante' ) . '</a>';
    }

    return $actions;
}

add_action( 'admin_footer', function () {
    $screen = get_current_screen();
    if ( ! $screen || 'roci_popup' !== $screen->post_type ) {
        return;
    }
    wp_print_inline_script_tag( 'document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-roci-copy]");if(!b||!navigator.clipboard){return;}navigator.clipboard.writeText(b.getAttribute("data-roci-copy")).then(function(){var t=b.firstChild,o=t.nodeValue;if(b.dataset.busy){return;}b.dataset.busy="1";t.nodeValue=' . wp_json_encode( __( 'Copied', 'rocinante' ) ) . ';setTimeout(function(){t.nodeValue=o;delete b.dataset.busy;},1500);});});' );
} );
