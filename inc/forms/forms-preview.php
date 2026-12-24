<?php
/**
 * Forms — preview: /?roci_form_preview={post ID}
 *
 * The last saved version of a form made in wp-admin (a draft, or a copy waiting
 * behind a form in code, too), between the site's own header and footer. Only for
 * someone who may edit forms; to anyone else the address is the home page. Never
 * cached, never indexed.
 *
 * NOTHING CAN BE SENT, twice over: the button is disabled and the form does not name
 * itself (roci_form_id), without which forms.js has nowhere to send it, and the
 * handler and the REST route refuse a send from this address.
 *
 * 1.1.0 (8.39.0) — forms.js is loaded for a form with rules (show_if), because a draft
 * can be tried nowhere else. Any other form is previewed without it, as before.
 *
 * File:    inc/forms/forms-preview.php
 * Version: 1.1.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_form_preview_url()
 *
 * @param  int $post_id
 * @return string
 */
function roci_form_preview_url( $post_id ) {
    return add_query_arg( 'roci_form_preview', (int) $post_id, home_url( '/' ) );
}

/**
 * roci_form_preview_markup()
 *
 * The form part's markup, made unable to send.
 *
 * @param  array $form Normalised.
 * @return string
 */
function roci_form_preview_markup( $form ) {
    ob_start();
    get_template_part( 'template-parts/form', null, array(
        'form'     => $form,
        'state'    => 'form',
        'values'   => array(),
        'errors'   => array(),
        'action'   => roci_form_preview_url( $form['post_id'] ),
        'root'     => roci_form_root_id( $form['id'] ),
        'at'       => '',
        'classes'  => roci_get_form_classes( $form['id'] ),
        'site_key' => '',
        'antibot'  => '',
        'provider' => 'none',
    ) );
    $html = ob_get_clean();

    $html = preg_replace( '/<input\b[^>]*\bname="roci_form_id"[^>]*>/', '', $html );

    return preg_replace( '/<button\b(?=[^>]*\btype="submit")/', '<button disabled', $html );
}

/**
 * roci_form_preview()
 *
 * On template_redirect, before the form handler and any page cache.
 */
function roci_form_preview() {
    $id   = isset( $_GET['roci_form_preview'] ) && is_scalar( $_GET['roci_form_preview'] ) ? absint( $_GET['roci_form_preview'] ) : 0;
    $post = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];
    $form = $id && ! $post && roci_forms_can_edit() ? roci_form_from_post( $id ) : null;

    if ( ! $form ) {
        return;
    }

    if ( ! defined( 'DONOTCACHEPAGE' ) ) {
        define( 'DONOTCACHEPAGE', true );
    }
    nocache_headers();
    do_action( 'litespeed_control_set_nocache', 'roci-forms: form preview' );
    header( 'X-Robots-Tag: noindex, nofollow' );

    if ( ! roci_form_has_rules( $form ) ) {
        add_action( 'wp_footer', 'roci_form_preview_no_script', 0 );
    }

    get_header();
    ?>
    <main id="main-content" class="site-main">
        <div style="max-width:760px;margin:0 auto;padding:40px 20px 80px;">
            <p role="note" style="margin:0 0 32px;padding:12px 16px;border:2px solid currentColor;font-size:16px;line-height:1.5;">
                <?php
                /* translators: %s: the form's name. */
                echo esc_html( sprintf( __( 'Preview of "%s", as last saved. Nothing can be sent from here.', 'rocinante' ), $form['label'] ) );
                ?>
                <a href="<?php echo esc_url( roci_form_edit_url( $id ) ); ?>"><?php esc_html_e( 'Back to the form', 'rocinante' ); ?></a>
            </p>
            <?php echo roci_form_preview_markup( $form ); // The form part, escaped there. ?>
        </div>
    </main>
    <?php
    get_footer();
    exit;
}
add_action( 'template_redirect', 'roci_form_preview', 0 );

/** (internal) The part asks for forms.js; a preview without rules has no use for it. */
function roci_form_preview_no_script() {
    wp_dequeue_script( 'el-rocinante-forms' );
}

/**
 * roci_form_edit_url()
 *
 * A form's own screen in wp-admin.
 *
 * @param  int   $post_id 0 for a new form.
 * @param  array $args    More query arguments.
 * @return string Unescaped.
 */
function roci_form_edit_url( $post_id = 0, $args = array() ) {
    return add_query_arg( array( 'page' => 'roci-form-edit', 'form' => (int) $post_id ) + $args, admin_url( 'admin.php' ) );
}
