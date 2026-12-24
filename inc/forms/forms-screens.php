<?php
/**
 * Forms — the Forms menu, the list, and one form's own screen
 *
 * wp-admin only. THE MENU (1.2.0): Forms → All forms | Add form | Submissions |
 * Import from Gravity Forms. Submissions is the post type's own list
 * (forms-cpt.php), the last one forms-import-gf-screen.php's. Theme Settings →
 * Forms shows the same list, as a shortcut; every link and action leads to the menu's.
 * A form's screen is admin.php?page=roci-form-edit, the page of "Add form". What may be saved
 * and why is forms-editor.php; this file only prints.
 *
 * THE CONTROLS' IDS  roci-fe-{at}, where {at} is what roci_form_validate() names
 * in an error: "label", "f3-id", "v1-subject". So a link in the error summary and
 * its control cannot disagree.
 *
 * ONE RENDERER PER ROW. A field and a variant are printed by
 * roci_form_screen_field() / _variant(), for the page and for the <template>s that
 * dist/js/forms-editor.js copies (row number __n__). Without the script a form can
 * still be edited and saved; adding, removing and moving need it.
 *
 * 1.0.1 (8.37.1) — the reply preview is offered whenever a reply is saved, and a note
 * says so otherwise (it was hidden while the auto-reply was off); earlier versions show
 * their name; what the script gives the focus always has an outline; "|" is explained.
 *
 * 1.1.0 (8.38.0) — a box per option (roci_form_screen_option()), and Paste a list;
 * the options' names are never shown.
 *
 * 1.2.0 (8.38.2) — one Forms menu for everyone who may edit forms.
 *
 * 1.3.0 (8.38.3) — Duplicate on every form, those in code included, instead of Copy to
 * admin; a duplicate's Id is required and starts empty; a form whose id the code has
 * too says that it is not in use.
 *
 * 1.4.0 (8.39.0) — "Show this field only when…" in each field's panel
 * (roci_form_screen_rule()); the read-only screen of a form in code shows its rules.
 *
 * File:    inc/forms/forms-screens.php
 * Version: 1.4.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// WHERE THE SCREENS ARE
// ============================================================

/**
 * roci_forms_tab_url()
 *
 * The list of forms: Forms → All forms (1.2.0; the settings tab before).
 *
 * @param  string $done A key of roci_forms_done_messages(), or ''.
 * @return string Unescaped.
 */
function roci_forms_tab_url( $done = '' ) {
    return add_query_arg( array( 'page' => 'roci-forms' ) + ( '' !== $done ? array( 'done' => $done ) : array() ), admin_url( 'admin.php' ) );
}

/** On roci_settings_tabs: Forms, before Mail (last without a Mail tab). */
function roci_forms_settings_tab( $tabs ) {
    if ( ! roci_forms_can_edit() ) {
        return $tabs;
    }

    $label = roci_display_label( __( 'Forms', 'rocinante' ), 'forms' );
    $out   = array();
    foreach ( is_array( $tabs ) ? $tabs : array() as $slug => $name ) {
        if ( 'mail' === $slug ) {
            $out['forms'] = $label;
        }
        $out[ $slug ] = $name;
    }

    return $out + array( 'forms' => $label );
}
add_filter( 'roci_settings_tabs', 'roci_forms_settings_tab' );

/** On roci_settings_tab_saves: the list has nothing to save. */
function roci_forms_settings_tab_saves( $saves, $tab ) {
    return 'forms' === $tab ? false : $saves;
}
add_filter( 'roci_settings_tab_saves', 'roci_forms_settings_tab_saves', 10, 2 );

/**
 * roci_forms_admin_menu()
 *
 * 1.2.0: the Forms menu. At priority 9, because WordPress adds a post type's list
 * (Submissions) at 10 and the menu must be there by then; that also gives the order.
 * Someone let in by roci_forms_editor_capability sees it without Submissions, which
 * stays for administrators.
 */
function roci_forms_admin_menu() {
    if ( ! roci_forms_enabled() ) {
        return;
    }

    $cap  = roci_forms_editor_capability();
    $name = __( 'Forms', 'rocinante' );

    add_menu_page( $name, $name, $cap, 'roci-forms', 'roci_forms_list_page', 'dashicons-feedback', 26 );
    add_submenu_page( 'roci-forms', $name, __( 'All forms', 'rocinante' ), $cap, 'roci-forms', 'roci_forms_list_page' );

    $hook = add_submenu_page( 'roci-forms', __( 'Add form', 'rocinante' ), __( 'Add form', 'rocinante' ), $cap, 'roci-form-edit', 'roci_form_screen' );
    if ( $hook ) {
        add_action( 'load-' . $hook, 'roci_form_editor_load' );
    }
}
add_action( 'admin_menu', 'roci_forms_admin_menu', 9 );

/** On parent_file: Forms is the open menu on its pages and on the submissions'. */
function roci_forms_parent_file( $file ) {
    global $plugin_page, $typenow;

    return in_array( $plugin_page, array( 'roci-forms', 'roci-form-edit', 'roci-forms-import' ), true ) || 'roci_submission' === $typenow ? 'roci-forms' : $file;
}
add_filter( 'parent_file', 'roci_forms_parent_file' );

/** On submenu_file: a form that exists belongs to All forms, a new one to Add form. */
function roci_forms_submenu_file( $file ) {
    global $plugin_page, $typenow;

    if ( 'roci_submission' === $typenow ) {
        return 'edit.php?post_type=roci_submission';
    }
    if ( 'roci-form-edit' === $plugin_page ) {
        return ! empty( $_GET['form'] ) || ! empty( $_GET['code'] ) ? 'roci-forms' : 'roci-form-edit';
    }

    return $file;
}
add_filter( 'submenu_file', 'roci_forms_submenu_file' );

/** (internal) The script and the words it says. Printed in the footer. */
function roci_forms_admin_script() {
    $file = '/dist/js/forms-editor.js';

    wp_enqueue_script( 'roci-forms-editor', get_template_directory_uri() . $file, array(), filemtime( get_template_directory() . $file ), true );
    wp_localize_script( 'roci-forms-editor', 'rociFormsEditor', array(
        'copy'    => __( 'Copy', 'rocinante' ),
        'copied'  => __( 'Copied', 'rocinante' ),
        /* translators: %s: the field's label. */
        'added'   => __( '%s added.', 'rocinante' ),
        /* translators: %s: the field's label. */
        'removed' => __( '%s removed. Nothing is changed on the site until you save.', 'rocinante' ),
        /* translators: 1: the field's label, 2: its place, 3: how many there are. */
        'moved'   => __( '%1$s moved to place %2$d of %3$d.', 'rocinante' ),
        /* translators: %d: the variant's number. */
        'variant' => __( 'Variant %d', 'rocinante' ),
        'unnamed' => __( 'New field', 'rocinante' ),
        'option'  => __( 'New option', 'rocinante' ),
        /* translators: %d: how many options. */
        'pasted'  => __( '%d options added.', 'rocinante' ),
        'pasted1' => __( '1 option added.', 'rocinante' ),
        'choose'  => __( 'Choose a field', 'rocinante' ),
        'ticked'  => __( 'The box is ticked', 'rocinante' ),
        /* translators: %s: an answer. */
        'gone'    => __( '%s (no longer an option)', 'rocinante' ),
        'noField' => __( 'Choose a field first.', 'rocinante' ),
        'always'  => __( 'Always show it', 'rocinante' ),
        /* translators: %s: a field's label. */
        'goneField' => __( '%s (no longer available)', 'rocinante' ),
        /* translators: %s: the field's label. */
        'sureRemove' => __( 'Remove "%s"? Submissions already stored keep their answers.', 'rocinante' ),
    ) );
}

/** (internal) The screens' styles: reading text 16px, labels and notes 13px. */
function roci_forms_admin_style() {
    ?>
    <style>
        .roci-fe { max-width: 960px; font-size: 14px; }
        .roci-fe h2 { font-size: 18px; margin: 32px 0 12px; }
        .roci-fe-card, .roci-fe-row { background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; padding: 16px 20px; margin: 0 0 16px; min-width: 0; }
        .roci-fe-row > legend { float: left; width: 100%; padding: 0; margin: 0 0 12px; font-size: 16px; font-weight: 600; }
        .roci-fe-row > .roci-fe-grid, .roci-fe-row > .roci-fe-c { clear: both; }
        .roci-fe-kind { font-weight: 400; font-size: 13px; color: #50575e; }
        .roci-fe-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px 20px; margin: 0 0 14px; }
        .roci-fe-c { margin: 0 0 12px; }
        .roci-fe-grid .roci-fe-c { margin: 0; }
        .roci-fe-c > label, .roci-fe-c > .roci-fe-l, .roci-fe-set > legend { display: block; font-size: 14px; font-weight: 600; margin: 0 0 4px; }
        .roci-fe-c input[type="text"], .roci-fe-c select, .roci-fe-c textarea { width: 100%; max-width: none; box-sizing: border-box; font-size: 16px; }
        .roci-fe-c input[readonly] { background: #f6f7f7; }
        .roci-fe-check > label { font-weight: 400; }
        .roci-fe-note { font-size: 13px; line-height: 1.5; color: #50575e; margin: 4px 0 0; }
        .roci-fe-card > .roci-fe-note { margin-bottom: 12px; }
        .roci-fe-err { font-size: 13px; line-height: 1.5; color: #b32d2e; font-weight: 600; margin: 4px 0 0; }
        .roci-fe [aria-invalid="true"] { border-color: #b32d2e; box-shadow: 0 0 0 1px #b32d2e; }
        .roci-fe-set { border: 0; padding: 0; margin: 0 0 12px; }
        .roci-fe-set label { display: block; margin: 0 0 6px; }
        .roci-fe-opt { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 0 0 8px; }
        .roci-fe-opt > input[type="text"] { flex: 1 1 220px; min-width: 0; max-width: none; margin: 0; box-sizing: border-box; font-size: 16px; }
        .roci-fe-opt > .roci-fe-err { flex: 1 0 100%; margin: 0; }
        .roci-fe-paste { margin: 12px 0; padding: 12px; background: #f6f7f7; }
        .roci-fe-paste[hidden] { display: none; }
        .roci-fe-moves { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .roci-fe details > summary { cursor: pointer; font-size: 14px; padding: 6px 0; }
        .roci-fe-summary { border-left: 4px solid #b32d2e; }
        .roci-fe-summary h2 { margin-top: 0; }
        .roci-fe-summary li { font-size: 14px; }
        .roci-fe-tags { list-style: none; margin: 0; padding: 0; }
        .roci-fe-tags li { margin: 0 0 6px; }
        .roci-fe-save { position: sticky; bottom: 0; z-index: 2; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; background: #fff; border: 1px solid #c3c4c7; padding: 12px 20px; }
        .roci-fe :focus-visible, .roci-fe [tabindex="-1"]:focus { outline: 2px solid #2271b1; outline-offset: 2px; }
        .roci-fe legend, .roci-fe input, .roci-fe select, .roci-fe textarea, .roci-fe button, .roci-fe summary { scroll-margin-block: 80px; }
        .roci-fe table.widefat td, .roci-fe table.widefat th { font-size: 14px; }
    </style>
    <?php
}

/** (internal) A text with a Copy button. */
function roci_forms_copy_button( $text ) {
    return '<code>' . esc_html( $text ) . '</code> <button type="button" class="button button-small" data-roci-copy="' . esc_attr( $text ) . '">'
        . esc_html__( 'Copy', 'rocinante' ) . '<span class="screen-reader-text"> ' . esc_html( $text ) . '</span></button>';
}

/** (internal) What a finished action says: key => array( type, text ). */
function roci_forms_done_messages() {
    return array(
        'publish'       => array( 'success', __( 'Saved. The form is live wherever its shortcode is.', 'rocinante' ) ),
        'draft'         => array( 'success', __( 'Saved as a draft. Visitors don\'t see it.', 'rocinante' ) ),
        'copy'          => array( 'success', __( 'This is the copy, as a draft. Type an id for it before you publish it.', 'rocinante' ) ),
        'trash'         => array( 'success', __( 'The form is in the trash and switched off. Its submissions are kept.', 'rocinante' ) ),
        'restore'       => array( 'success', __( 'The form is back, as a draft. Publish it to switch it on.', 'rocinante' ) ),
        'delete'        => array( 'success', __( 'The form is deleted. Its submissions are kept.', 'rocinante' ) ),
        'revert'        => array( 'success', __( 'The earlier version is saved again.', 'rocinante' ) ),
        'revert-failed' => array( 'error', __( 'That version doesn\'t fit today\'s rules or ids, so nothing was changed.', 'rocinante' ) ),
        'unsure'        => array( 'error', __( 'Nothing was deleted: tick the box to confirm.', 'rocinante' ) ),
        'failed'        => array( 'error', __( 'That could not be done. Nothing was changed.', 'rocinante' ) ),
    );
}

/** (internal) The notice for ?done=, with what the last save left for this user. */
function roci_forms_done_notice() {
    $done     = isset( $_GET['done'] ) ? sanitize_key( $_GET['done'] ) : '';
    $messages = roci_forms_done_messages();
    $key      = 'roci_form_note_' . get_current_user_id();
    $note     = '' !== $done ? get_transient( $key ) : false;

    if ( isset( $messages[ $done ] ) ) {
        printf( '<div class="notice notice-%1$s inline" role="status"><p>%2$s</p></div>', esc_attr( $messages[ $done ][0] ), esc_html( $messages[ $done ][1] ) );
    }
    if ( ! is_array( $note ) ) {
        return;
    }

    delete_transient( $key );
    if ( 'reply-preview' === $done && isset( $note['message'] ) ) {
        printf( '<div class="notice notice-%1$s inline" role="status"><p>%2$s</p></div>', empty( $note['ok'] ) ? 'error' : 'success', esc_html( $note['message'] ) );
    }
    foreach ( isset( $note['warnings'] ) ? (array) $note['warnings'] : array() as $text ) {
        printf( '<div class="notice notice-warning inline"><p>%s</p></div>', esc_html( $text ) );
    }
}


// ============================================================
// THE LIST
// ============================================================

/** Forms → All forms. */
function roci_forms_list_page() {
    echo '<div class="wrap"><h1>' . esc_html__( 'Forms', 'rocinante' ) . '</h1>';
    roci_forms_list();
    echo '</div>';
}

/**
 * roci_forms_list()
 *
 * Forms → All forms, and on roci_settings_tab_forms. Links only: there it is printed
 * inside the settings form.
 */
function roci_forms_list() {
    if ( ! roci_forms_can_edit() ) {
        return;
    }

    $stats = roci_forms_entry_stats();
    $code  = array_filter( roci_get_forms(), function ( $form ) {
        return 'code' === $form['origin'];
    } );
    $posts = array( 'on' => array(), 'trash' => array() );
    foreach ( roci_forms_admin_posts() as $post ) {
        $posts[ 'trash' === $post->post_status ? 'trash' : 'on' ][] = $post;
    }

    roci_forms_admin_script();
    roci_forms_admin_style();
    ?>
    <div class="roci-fe">
        <?php roci_forms_done_notice(); ?>
        <p><?php esc_html_e( 'Forms are made here, or in the theme\'s code. When both have the same id, the one in code is used. Put a form in a page or a popup with its shortcode.', 'rocinante' ); ?></p>
        <p><a class="button button-primary" href="<?php echo esc_url( roci_form_edit_url() ); ?>"><?php esc_html_e( 'Add form', 'rocinante' ); ?></a></p>

        <?php if ( ! $code && ! $posts['on'] ) : ?>
            <p><?php esc_html_e( 'No forms yet.', 'rocinante' ); ?></p>
        <?php else : ?>
            <table class="widefat striped">
                <caption class="screen-reader-text"><?php esc_html_e( 'Forms', 'rocinante' ); ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e( 'Form', 'rocinante' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Shortcode', 'rocinante' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Made in', 'rocinante' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Status', 'rocinante' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Submissions', 'rocinante' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    foreach ( $code as $id => $form ) {
                        roci_forms_list_row( (string) $id, $form['label'], 0, 'publish', $stats );
                    }
                    foreach ( $posts['on'] as $post ) {
                        $definition = roci_form_definition( $post->ID );
                        if ( $definition ) {
                            roci_forms_list_row( $definition['id'], $definition['label'], (int) $post->ID, $post->post_status, $stats );
                        }
                    }
                    ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ( $posts['trash'] ) : ?>
            <h2><?php esc_html_e( 'Trash', 'rocinante' ); ?></h2>
            <p><?php esc_html_e( 'Switched off. A form stays here until you restore it or delete it for good.', 'rocinante' ); ?></p>
            <ul>
                <?php
                foreach ( $posts['trash'] as $post ) :
                    $definition = roci_form_definition( $post->ID );
                    $label      = $definition ? $definition['label'] : '';
                    if ( ! $definition ) {
                        continue;
                    }
                    ?>
                    <li>
                        <?php echo esc_html( $label ); ?> <?php echo '' !== $definition['id'] ? '(<code>' . esc_html( $definition['id'] ) . '</code>)' : ''; ?>
                        <a href="<?php echo esc_url( roci_form_action_url( 'restore', $post->ID ) ); ?>"><?php esc_html_e( 'Restore', 'rocinante' ); ?><span class="screen-reader-text"> <?php echo esc_html( $label ); ?></span></a> |
                        <a href="<?php echo esc_url( roci_form_edit_url( $post->ID, array( 'view' => 'delete' ) ) ); ?>"><?php esc_html_e( 'Delete for good…', 'rocinante' ); ?><span class="screen-reader-text"> <?php echo esc_html( $label ); ?></span></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <?php
}
add_action( 'roci_settings_tab_forms', 'roci_forms_list' );

/**
 * roci_forms_list_row()
 *
 * (internal)
 *
 * @param string $id      '' for a duplicate without one yet.
 * @param string $label
 * @param int    $post_id 0 for a form in code.
 * @param string $status
 * @param array  $stats   roci_forms_entry_stats().
 */
function roci_forms_list_row( $id, $label, $post_id, $status, $stats ) {
    $idle  = $post_id && roci_form_in_code( $id );
    $count = '' !== $id && isset( $stats[ $id ] ) ? $stats[ $id ]['count'] : 0;
    $url   = $post_id ? roci_form_edit_url( $post_id ) : roci_form_edit_url( 0, array( 'code' => $id ) );
    ?>
    <tr>
        <th scope="row">
            <a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
            <p class="roci-fe-note">
                <a href="<?php echo esc_url( roci_form_action_url( 'duplicate', $post_id ? $post_id : $id ) ); ?>"><?php esc_html_e( 'Duplicate', 'rocinante' ); ?><span class="screen-reader-text"> <?php echo esc_html( $label ); ?></span></a>
                <?php if ( $post_id ) : ?>
                    |
                    <a href="<?php echo esc_url( roci_form_preview_url( $post_id ) ); ?>"><?php esc_html_e( 'Preview', 'rocinante' ); ?><span class="screen-reader-text"> <?php echo esc_html( $label ); ?></span></a> |
                    <a href="<?php echo esc_url( roci_form_action_url( 'trash', $post_id ) ); ?>"><?php esc_html_e( 'Trash', 'rocinante' ); ?><span class="screen-reader-text"> <?php echo esc_html( $label ); ?></span></a>
                <?php endif; ?>
            </p>
        </th>
        <td><?php echo '' !== $id ? roci_forms_copy_button( '[roci_form id="' . $id . '"]' ) : esc_html__( 'No id yet', 'rocinante' ); // Escaped there. ?></td>
        <td><?php echo esc_html( $post_id ? __( 'Here', 'rocinante' ) : __( 'The theme\'s code', 'rocinante' ) ); ?></td>
        <td><?php echo esc_html( 'publish' !== $status ? __( 'Draft', 'rocinante' ) : ( $idle ? __( 'Not in use', 'rocinante' ) : __( 'Live', 'rocinante' ) ) ); ?></td>
        <td>
            <?php if ( $count && current_user_can( 'manage_options' ) ) : ?>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=roci_submission&roci_form=' . rawurlencode( $id ) ) ); ?>"><?php echo esc_html( number_format_i18n( $count ) ); ?><span class="screen-reader-text"> <?php echo esc_html( $label ); ?></span></a>
            <?php else : ?>
                <?php echo esc_html( number_format_i18n( $count ) ); ?>
            <?php endif; ?>
        </td>
    </tr>
    <?php
}


// ============================================================
// ONE FORM'S SCREEN
// ============================================================

/**
 * roci_form_screen()
 *
 * The page's callback; roci_form_editor_load() has checked the user and the form,
 * and handled a save.
 */
function roci_form_screen() {
    $post_id = isset( $_GET['form'] ) ? absint( $_GET['form'] ) : 0;
    $code    = ! $post_id && isset( $_GET['code'] ) ? roci_get_form( sanitize_key( wp_unslash( $_GET['code'] ) ) ) : null;

    roci_forms_admin_script();
    roci_forms_admin_style();

    echo '<div class="wrap roci-fe">';
    echo '<p><a href="' . esc_url( roci_forms_tab_url() ) . '">← ' . esc_html__( 'All forms', 'rocinante' ) . '</a></p>';

    if ( $code && 'code' === $code['origin'] ) {
        roci_form_screen_code( $code );
    } elseif ( $post_id && 'trash' === get_post_status( $post_id ) ) {
        roci_form_screen_delete( $post_id );
    } else {
        roci_form_screen_edit( $post_id );
    }

    echo '</div>';
}

/** (internal) A form in code: what it has, nothing to change. */
function roci_form_screen_code( $form ) {
    $kinds = wp_list_pluck( roci_form_field_kinds(), 'label', 'type' );
    ?>
    <h1><?php echo esc_html( $form['label'] ); ?></h1>
    <p><?php esc_html_e( 'This form is set in the theme\'s code, so it is changed there.', 'rocinante' ); ?></p>
    <p><a class="button" href="<?php echo esc_url( roci_form_action_url( 'duplicate', $form['id'] ) ); ?>"><?php esc_html_e( 'Duplicate', 'rocinante' ); ?></a></p>
    <p class="roci-fe-note"><?php esc_html_e( 'Makes a separate draft with the same fields and settings. This form stays as it is.', 'rocinante' ); ?></p>
    <p><?php echo roci_forms_copy_button( '[roci_form id="' . $form['id'] . '"]' ); // Escaped there. ?></p>
    <table class="widefat striped">
        <caption class="screen-reader-text"><?php esc_html_e( 'Fields', 'rocinante' ); ?></caption>
        <thead><tr>
            <th scope="col"><?php esc_html_e( 'Field', 'rocinante' ); ?></th>
            <th scope="col"><?php esc_html_e( 'Id', 'rocinante' ); ?></th>
            <th scope="col"><?php esc_html_e( 'Type', 'rocinante' ); ?></th>
            <th scope="col"><?php esc_html_e( 'Required', 'rocinante' ); ?></th>
            <th scope="col"><?php esc_html_e( 'Shown', 'rocinante' ); ?></th>
        </tr></thead>
        <tbody>
            <?php foreach ( $form['fields'] as $field ) : ?>
                <tr>
                    <th scope="row"><?php echo esc_html( $field['label'] ); ?></th>
                    <td><code><?php echo esc_html( $field['id'] ); ?></code></td>
                    <td><?php echo esc_html( 'text' === $field['type'] ? __( 'Text, one line', 'rocinante' ) : $kinds[ $field['type'] ] ); ?></td>
                    <td><?php echo esc_html( $field['required'] ? __( 'Yes', 'rocinante' ) : __( 'No', 'rocinante' ) ); ?></td>
                    <td>
                        <?php
                        if ( ! empty( $field['show_if'] ) ) {
                            /* translators: %s: a rule, e.g. "Transport" is "Yes". */
                            echo esc_html( sprintf( __( 'Only if %s', 'rocinante' ), roci_form_rule_text( $form, $field ) ) );
                        } elseif ( ! empty( $field['rule_broken'] ) ) {
                            esc_html_e( 'Always: its rule can\'t be used, so it was dropped and the field is optional', 'rocinante' );
                        } else {
                            echo esc_html( 'hidden' === $field['type'] ? __( 'Never', 'rocinante' ) : __( 'Always', 'rocinante' ) );
                        }
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}

/** (internal) A form in the trash: restore it, or confirm that it goes for good. */
function roci_form_screen_delete( $post_id ) {
    $definition = roci_form_definition( $post_id );
    $count      = roci_form_entry_count( $definition['id'] );
    $in_code    = roci_form_in_code( $definition['id'] );
    ?>
    <h1>
        <?php
        /* translators: %s: the form's name. */
        echo esc_html( sprintf( __( 'Delete "%s"?', 'rocinante' ), $definition['label'] ) );
        ?>
    </h1>
    <?php roci_forms_done_notice(); ?>
    <p>
        <?php
        echo esc_html( $in_code ? __( 'The theme\'s code has a form with this id. That form, its id and its submissions stay.', 'rocinante' ) : ( $count
            /* translators: 1: number of submissions, 2: the form's id. */
            ? sprintf( _n( 'It has %1$d submission. That is kept, but the id "%2$s" can never be used again.', 'It has %1$d submissions. They are kept, but the id "%2$s" can never be used again.', $count, 'rocinante' ), $count, $definition['id'] )
            : __( 'It has no submissions.', 'rocinante' ) ) );
        ?>
    </p>
    <p><a class="button" href="<?php echo esc_url( roci_form_action_url( 'restore', $post_id ) ); ?>"><?php esc_html_e( 'Restore it instead', 'rocinante' ); ?></a></p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="roci-fe-card">
        <input type="hidden" name="action" value="roci_form_action">
        <input type="hidden" name="do" value="delete">
        <input type="hidden" name="form" value="<?php echo esc_attr( $post_id ); ?>">
        <?php wp_nonce_field( 'roci_form_delete_' . $post_id ); ?>
        <p><label><input type="checkbox" name="roci_form_sure" value="1"> <?php esc_html_e( 'Yes, delete this form for good. This can\'t be undone.', 'rocinante' ); ?></label></p>
        <p><button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete for good', 'rocinante' ); ?></button></p>
    </form>
    <?php
}

/** (internal) The editor. */
function roci_form_screen_edit( $post_id ) {
    $saved  = $post_id ? roci_form_definition( $post_id ) : array();
    $state  = roci_form_editor_state();
    $model  = $state ? $state['model'] : roci_form_model( $saved ? $saved : roci_form_new_definition() );
    $errors = array();
    $live   = $post_id && 'publish' === get_post_status( $post_id );
    $locked = isset( $saved['locked'] ) ? (array) $saved['locked'] : array();
    $n      = 0;

    if ( ! empty( $saved['live'] ) ) {
        $id_note = __( 'Fixed, because the form has been published.', 'rocinante' );
    } elseif ( ! empty( $saved['ask_id'] ) ) {
        $id_note = __( 'This form is a duplicate, and two forms can\'t have the same id, so it starts empty: type a new one. Used in the shortcode. Fixed once the form is published.', 'rocinante' );
    } else {
        $id_note = __( 'Used in the shortcode. Leave it empty to make it from the name. Fixed once the form is published.', 'rocinante' );
    }

    if ( ! $saved && ! $state ) {
        foreach ( $model['fields'] as $row => $field ) {
            $model['fields'][ $row ]['orig'] = '';
        }
    }
    foreach ( $state ? $state['errors'] : array() as $error ) {
        $errors[ $error['at'] ][] = $error['text'];
    }
    ?>
    <h1><?php echo esc_html( $saved ? $saved['label'] : __( 'Add form', 'rocinante' ) ); ?></h1>
    <?php if ( $errors ) : ?>
        <div class="roci-fe-card roci-fe-summary" id="roci-fe-summary" role="alert" tabindex="-1">
            <h2><?php esc_html_e( 'Not saved yet: please fix this first', 'rocinante' ); ?></h2>
            <ul>
                <?php foreach ( $state['errors'] as $error ) : ?>
                    <li><a href="#roci-fe-<?php echo esc_attr( $error['at'] ); ?>"><?php echo esc_html( $error['text'] ); ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
    else :
        roci_forms_done_notice();
    endif;

    if ( $saved && roci_form_in_code( $saved['id'] ) ) :
        ?>
        <div class="notice notice-info inline"><p><?php esc_html_e( 'Not in use: the theme\'s code has a form with this id.', 'rocinante' ); ?></p></div>
    <?php endif; ?>
    <noscript><div class="notice notice-warning inline"><p><?php esc_html_e( 'Adding, removing and moving fields needs JavaScript. Everything else works without it.', 'rocinante' ); ?></p></div></noscript>

    <?php if ( $saved ) : ?>
        <p>
            <?php echo '' !== $saved['id'] ? roci_forms_copy_button( '[roci_form id="' . $saved['id'] . '"]' ) : esc_html__( 'The shortcode is shown here once the form has an id.', 'rocinante' ); // Escaped there. ?>
            <a class="button button-small" href="<?php echo esc_url( roci_form_preview_url( $post_id ) ); ?>"><?php esc_html_e( 'Preview the last saved version', 'rocinante' ); ?></a>
        </p>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( roci_form_edit_url( $post_id ) ); ?>" id="roci-form-editor" novalidate<?php echo $errors ? ' data-unsaved="1"' : ''; ?>>
        <?php wp_nonce_field( 'roci_form_save_' . $post_id, '_roci_form_nonce' ); ?>

        <h2><?php esc_html_e( 'The form', 'rocinante' ); ?></h2>
        <div class="roci-fe-card">
            <div class="roci-fe-grid">
                <?php
                roci_form_control( 'label', __( 'Name', 'rocinante' ), $model, $errors, array( 'note' => __( 'Used in emails and in the list. Visitors don\'t see it on the page.', 'rocinante' ) ) );
                roci_form_control( 'id', __( 'Id', 'rocinante' ), $model, $errors, array(
                    'readonly' => ! empty( $saved['live'] ),
                    'required' => ! empty( $saved['ask_id'] ) && empty( $saved['live'] ),
                    'note'     => $id_note,
                ) );
                roci_form_control( 'submit_label', __( 'Text of the button', 'rocinante' ), $model, $errors, array( 'note' => __( 'Empty: "Send".', 'rocinante' ) ) );
                ?>
            </div>
            <?php roci_form_control( 'success_message', __( 'Message after sending', 'rocinante' ), $model, $errors, array( 'rows' => 3, 'note' => __( 'Shown in place of the form. Empty: a short thank-you.', 'rocinante' ) ) ); ?>
        </div>

        <h2 id="roci-fe-fields-title"><?php esc_html_e( 'Fields', 'rocinante' ); ?></h2>
        <div id="roci-fe-fields" role="group" aria-labelledby="roci-fe-fields-title">
            <?php
            foreach ( $model['fields'] as $row => $field ) {
                roci_form_screen_field( $row, $field, $errors, $locked, $model['fields'] );
                $n = max( $n, $row );
            }
            ?>
        </div>
        <div class="roci-fe-card">
            <div class="roci-fe-c">
                <label for="roci-fe-add"><?php esc_html_e( 'Add a field', 'rocinante' ); ?></label>
                <select id="roci-fe-add"<?php echo roci_form_control_errors_atts( 'add', $errors ); // Escaped there. ?>>
                    <?php foreach ( roci_form_field_kinds() as $kind => $info ) : ?>
                        <option value="<?php echo esc_attr( $kind ); ?>"><?php echo esc_html( $info['label'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php roci_form_control_errors( 'add', $errors ); ?>
            </div>
            <button type="button" class="button" id="roci-fe-add-button"><?php esc_html_e( 'Add field', 'rocinante' ); ?></button>
        </div>

        <h2><?php esc_html_e( 'The email you get', 'rocinante' ); ?></h2>
        <div class="roci-fe-card">
            <div class="roci-fe-grid">
                <?php
                roci_form_control( 'recipient', __( 'Send to', 'rocinante' ), $model, $errors, array( 'note' => __( 'One or more addresses, with commas between them. Empty: the address in Theme Settings → Mail.', 'rocinante' ) ) );
                roci_form_control( 'cc', __( 'Copy to (Cc)', 'rocinante' ), $model, $errors );
                roci_form_control( 'bcc', __( 'Hidden copy to (Bcc)', 'rocinante' ), $model, $errors );
                roci_form_control( 'subject', __( 'Subject', 'rocinante' ), $model, $errors, array( 'note' => __( 'May use {field:…} and {booked_from}. Empty: the form\'s name and who it is from.', 'rocinante' ) ) );
                ?>
            </div>
            <?php roci_form_switch( 'held_alert', __( 'Email me when a submission is held for review', 'rocinante' ), $model ); ?>
        </div>

        <h2><?php esc_html_e( 'The auto-reply to the visitor', 'rocinante' ); ?></h2>
        <div class="roci-fe-card">
            <?php roci_form_switch( 'autoreply_enabled', __( 'Send the visitor an automatic reply', 'rocinante' ), $model ); ?>
            <p class="roci-fe-note"><?php esc_html_e( 'One reply per address, per form, every 24 hours. This is fixed: it also stops anyone using the form to spam someone else.', 'rocinante' ); ?></p>
            <?php
            roci_form_control( 'autoreply_subject', __( 'Subject', 'rocinante' ), $model, $errors );
            roci_form_control( 'autoreply_body', __( 'Text', 'rocinante' ), $model, $errors, array( 'rows' => 10, 'note' => __( 'Plain text. An empty line starts a new paragraph.', 'rocinante' ) ) );
            roci_form_control( 'reply_window', __( 'Reply time', 'rocinante' ), $model, $errors, array( 'note' => __( 'What {reply_window} says, like: one business day.', 'rocinante' ) ) );
            roci_form_switch( 'autoreply_entries', __( 'Add the visitor\'s answers under the text', 'rocinante' ), $model );
            roci_form_switch( 'autoreply_booked_from', __( 'Include the title of the page it was sent from', 'rocinante' ), $model );
            ?>
            <?php if ( $saved && roci_form_has_reply( $saved ) ) : ?>
                <p><a class="button" href="<?php echo esc_url( add_query_arg( array( 'action' => 'roci_mail_preview', 'roci_form_post' => $post_id, '_roci_mail_preview_nonce' => wp_create_nonce( 'roci_mail_preview' ) ), admin_url( 'admin-post.php' ) ) ); ?>"><?php esc_html_e( 'Send me a preview of the last saved reply', 'rocinante' ); ?></a></p>
                <p class="roci-fe-note"><?php esc_html_e( 'It goes to your own address, also while the auto-reply is switched off.', 'rocinante' ); ?></p>
            <?php else : ?>
                <p class="roci-fe-note"><?php esc_html_e( 'Save the form with a subject and a text here, and a button to email yourself a preview appears.', 'rocinante' ); ?></p>
            <?php endif; ?>

            <h3 id="roci-fe-variants-title"><?php esc_html_e( 'Other replies, by answer', 'rocinante' ); ?></h3>
            <p class="roci-fe-note"><?php esc_html_e( 'A variant is used instead of the reply above when a choice field has one of the answers you tick. The first one that matches wins.', 'rocinante' ); ?></p>
            <div id="roci-fe-variants" role="group" aria-labelledby="roci-fe-variants-title">
                <?php
                $v = 0;
                foreach ( $model['variants'] as $row => $variant ) {
                    roci_form_screen_variant( $row, $variant, $model['fields'], $errors );
                    $v = max( $v, $row );
                }
                ?>
            </div>
            <p><button type="button" class="button" id="roci-fe-add-variant"><?php esc_html_e( 'Add variant', 'rocinante' ); ?></button></p>
        </div>

        <h2><?php esc_html_e( 'Tags you can use', 'rocinante' ); ?></h2>
        <div class="roci-fe-card">
            <?php roci_form_screen_tags( $model['fields'] ); ?>
        </div>

        <p class="screen-reader-text" id="roci-fe-live" role="status" aria-live="polite"></p>

        <div class="roci-fe-save">
            <?php if ( $live ) : ?>
                <button type="submit" class="button button-primary" name="roci_form_status" value="publish"><?php esc_html_e( 'Save', 'rocinante' ); ?></button>
                <button type="submit" class="button" name="roci_form_status" value="draft"><?php esc_html_e( 'Save and switch off (draft)', 'rocinante' ); ?></button>
            <?php else : ?>
                <button type="submit" class="button" name="roci_form_status" value="draft"><?php esc_html_e( 'Save draft', 'rocinante' ); ?></button>
                <button type="submit" class="button button-primary" name="roci_form_status" value="publish"><?php esc_html_e( 'Publish', 'rocinante' ); ?></button>
            <?php endif; ?>
            <?php if ( empty( $saved['live'] ) ) : ?>
                <span class="roci-fe-note"><?php esc_html_e( 'Publishing fixes the ids of the form and its fields.', 'rocinante' ); ?></span>
            <?php endif; ?>
        </div>
        <input type="hidden" name="roci_form_end" value="1">
    </form>

    <?php
    foreach ( roci_form_field_kinds() as $kind => $info ) {
        echo '<template id="roci-fe-tpl-' . esc_attr( $kind ) . '">';
        roci_form_screen_field( '__n__', array( 'type' => $info['type'] ) + $info['start'] + array_fill_keys( roci_form_model_field_keys(), '' ) + array( 'options' => in_array( $info['type'], array( 'select', 'radio' ), true ) ? array_fill( 1, 2, array( 'name' => '', 'text' => '' ) ) : array() ), array(), array() );
        echo '</template>';
    }
    echo '<template id="roci-fe-tpl-option">';
    roci_form_screen_option( '__n__', '__o__', array( 'name' => '', 'text' => '' ), array() );
    echo '</template>';
    echo '<template id="roci-fe-tpl-variant">';
    roci_form_screen_variant( '__n__', array( 'field' => '', 'values' => array(), 'subject' => '', 'body' => '', 'success_message' => '' ), array(), array() );
    echo '</template>';

    roci_form_screen_versions( $post_id );
}

/** (internal, 1.0.1) Whether a definition has a reply that could be sent. */
function roci_form_has_reply( $definition ) {
    $definition += array( 'autoreply_subject' => '', 'autoreply_body' => '', 'autoreply_variants' => array() );

    foreach ( array_merge( array( array( 'subject' => $definition['autoreply_subject'], 'body' => $definition['autoreply_body'] ) ), $definition['autoreply_variants'] ) as $reply ) {
        if ( '' !== trim( $reply['subject'] ) && '' !== trim( $reply['body'] ) ) {
            return true;
        }
    }

    return false;
}

/** (internal) The attributes that tie a control to its errors and its note. */
function roci_form_control_errors_atts( $at, $errors, $note = false ) {
    $ids = array_filter( array( $note ? 'roci-fe-' . $at . '-note' : '', isset( $errors[ $at ] ) ? 'roci-fe-' . $at . '-err' : '' ) );

    return ( $ids ? ' aria-describedby="' . esc_attr( implode( ' ', $ids ) ) . '"' : '' ) . ( isset( $errors[ $at ] ) ? ' aria-invalid="true"' : '' );
}

/** (internal) A control's own errors, under it. */
function roci_form_control_errors( $at, $errors ) {
    if ( isset( $errors[ $at ] ) ) {
        echo '<p class="roci-fe-err" id="roci-fe-' . esc_attr( $at ) . '-err">' . esc_html( implode( ' ', $errors[ $at ] ) ) . '</p>';
    }
}

/**
 * roci_form_control()
 *
 * (internal) A labelled text input, textarea or select.
 *
 * @param string $key    The value's key in $values.
 * @param string $label
 * @param array  $values
 * @param array  $errors at => texts.
 * @param array  $args   at (default $key), name (default the form's own), rows
 *                       (a textarea), options (a select), note, readonly,
 *                       required (1.3.0), gone (1.4.0: the option that is kept
 *                       although it can't be chosen any more).
 */
function roci_form_control( $key, $label, $values, $errors, $args = array() ) {
    $args += array( 'at' => $key, 'name' => 'roci_form_def[' . $key . ']', 'rows' => 0, 'options' => null, 'note' => '', 'readonly' => false, 'required' => false, 'gone' => null );
    $id    = 'roci-fe-' . $args['at'];
    $value = isset( $values[ $key ] ) ? $values[ $key ] : '';
    $atts  = ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $args['name'] ) . '" data-key="' . esc_attr( $key ) . '"' . roci_form_control_errors_atts( $args['at'], $errors, '' !== $args['note'] ) . ( $args['readonly'] ? ' readonly' : '' ) . ( $args['required'] ? ' aria-required="true"' : '' );

    echo '<div class="roci-fe-c"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . ( $args['required'] ? ' ' . esc_html__( '(required)', 'rocinante' ) : '' ) . '</label>';
    if ( null !== $args['options'] ) {
        echo '<select' . $atts . '>'; // Escaped above.
        foreach ( $args['options'] as $option => $text ) {
            echo '<option value="' . esc_attr( $option ) . '"' . selected( (string) $value, (string) $option, false ) . ( (string) $args['gone'] === (string) $option && null !== $args['gone'] ? ' data-gone="1"' : '' ) . '>' . esc_html( $text ) . '</option>';
        }
        echo '</select>';
    } elseif ( $args['rows'] ) {
        // The newline is the one HTML drops at the start of a textarea.
        echo '<textarea' . $atts . ' rows="' . (int) $args['rows'] . '">' . "\n" . esc_textarea( $value ) . '</textarea>'; // Escaped above.
    } else {
        echo '<input type="text"' . $atts . ' value="' . esc_attr( $value ) . '" autocomplete="off">'; // Escaped above.
    }
    if ( '' !== $args['note'] ) {
        echo '<p class="roci-fe-note" id="' . esc_attr( $id ) . '-note">' . esc_html( $args['note'] ) . '</p>';
    }
    roci_form_control_errors( $args['at'], $errors );
    echo '</div>';
}

/** (internal) A labelled tick box. */
function roci_form_switch( $key, $label, $values, $at = '', $name = '' ) {
    $at   = '' !== $at ? $at : $key;
    $name = '' !== $name ? $name : 'roci_form_def[' . $key . ']';

    echo '<div class="roci-fe-c roci-fe-check"><label for="roci-fe-' . esc_attr( $at ) . '"><input type="checkbox" id="roci-fe-' . esc_attr( $at ) . '" name="' . esc_attr( $name ) . '" data-key="' . esc_attr( $key ) . '" value="1"' . checked( ! empty( $values[ $key ] ), true, false ) . '> ' . esc_html( $label ) . '</label></div>';
}

/**
 * roci_form_screen_field()
 *
 * (internal) One field's panel.
 *
 * @param int|string $n      Row number, or __n__ in a template.
 * @param array      $field  A row of the model.
 * @param array      $errors
 * @param string[]   $locked
 * @param array      $fields 1.4.0: the model's fields, for the rule.
 */
function roci_form_screen_field( $n, $field, $errors, $locked, $fields = array() ) {
    $type   = $field['type'];
    $fixed  = '' !== $field['orig'] && in_array( $field['orig'], $locked, true );
    $kinds  = roci_form_field_kinds();
    $kind   = isset( $kinds[ $field['role'] ] ) && $kinds[ $field['role'] ]['type'] === $type ? $field['role'] : $type;
    $choice = in_array( $type, array( 'select', 'radio', 'checkbox' ), true );
    $roles  = roci_form_type_roles( $type );
    $args   = function ( $key, $more = array() ) use ( $n ) {
        return $more + array( 'at' => 'f' . $n . '-' . $key, 'name' => 'roci_form_def[fields][' . $n . '][' . $key . ']' );
    };
    $open   = array_filter( array( 'id', 'role', 'maxlength', 'min', 'max', 'step' ), function ( $key ) use ( $errors, $n ) {
        return isset( $errors[ 'f' . $n . '-' . $key ] );
    } );
    ?>
    <fieldset class="roci-fe-row" data-roci-field="<?php echo esc_attr( $n ); ?>" data-type="<?php echo esc_attr( $type ); ?>">
        <legend tabindex="-1"><span data-roci-name><?php echo esc_html( '' !== $field['label'] ? $field['label'] : __( 'New field', 'rocinante' ) ); ?></span> <span class="roci-fe-kind"><?php echo esc_html( isset( $kinds[ $kind ] ) ? $kinds[ $kind ]['label'] : $type ); ?></span></legend>
        <input type="hidden" name="roci_form_def[fields][<?php echo esc_attr( $n ); ?>][type]" value="<?php echo esc_attr( $type ); ?>">
        <input type="hidden" name="roci_form_def[fields][<?php echo esc_attr( $n ); ?>][orig]" value="<?php echo esc_attr( $field['orig'] ); ?>">
        <div class="roci-fe-grid">
            <?php
            roci_form_control( 'label', __( 'Label', 'rocinante' ), $field, $errors, $args( 'label' ) );
            if ( 'hidden' === $type ) {
                roci_form_control( 'source', __( 'What it holds', 'rocinante' ), $field, $errors, $args( 'source', array( 'options' => array(
                    'page_title' => __( 'The page\'s title', 'rocinante' ),
                    'page_url'   => __( 'The page\'s address', 'rocinante' ),
                ) ) ) );
            } else {
                roci_form_control( 'help', __( 'Help text', 'rocinante' ), $field, $errors, $args( 'help' ) );
                roci_form_control( 'width', __( 'Width', 'rocinante' ), $field, $errors, $args( 'width', array( 'options' => array(
                    'full'  => __( 'Full', 'rocinante' ),
                    'half'  => __( 'Half', 'rocinante' ),
                    'third' => __( 'A third', 'rocinante' ),
                ) ) ) );
            }
            ?>
        </div>
        <?php
        if ( 'hidden' !== $type ) {
            roci_form_switch( 'required', __( 'Required', 'rocinante' ), $field, 'f' . $n . '-required', 'roci_form_def[fields][' . $n . '][required]' );
        }
        if ( $choice ) {
            roci_form_screen_options( $n, $field, $errors );
        }
        ?>
        <details<?php echo $open ? ' open' : ''; ?>>
            <summary><?php esc_html_e( 'More settings', 'rocinante' ); ?><span class="screen-reader-text">: <span data-roci-name><?php echo esc_html( '' !== $field['label'] ? $field['label'] : __( 'New field', 'rocinante' ) ); ?></span></span></summary>
            <div class="roci-fe-grid">
                <?php
                roci_form_control( 'id', __( 'Id', 'rocinante' ), $field, $errors, $args( 'id', array(
                    'readonly' => $fixed,
                    'note'     => $fixed ? __( 'Fixed: submissions are kept under it.', 'rocinante' ) : __( 'Leave it empty to make it from the label. Fixed once the form is published.', 'rocinante' ),
                ) ) );
                if ( $roles ) {
                    roci_form_control( 'role', __( 'Role', 'rocinante' ), $field, $errors, $args( 'role', array( 'options' => array( '' => __( 'None', 'rocinante' ) ) + $roles, 'note' => __( 'Tells the emails and the submissions list who wrote.', 'rocinante' ) ) ) );
                }
                if ( in_array( $type, array( 'text', 'email', 'url', 'tel', 'textarea' ), true ) ) {
                    roci_form_control( 'maxlength', __( 'Longest answer, in characters', 'rocinante' ), $field, $errors, $args( 'maxlength', array( 'note' => __( 'Empty: the usual limit.', 'rocinante' ) ) ) );
                }
                if ( in_array( $type, array( 'number', 'date' ), true ) ) {
                    $note = 'date' === $type ? __( 'Like 2027-01-31, or the word today.', 'rocinante' ) : '';
                    roci_form_control( 'min', 'date' === $type ? __( 'Earliest', 'rocinante' ) : __( 'Lowest', 'rocinante' ), $field, $errors, $args( 'min', array( 'note' => $note ) ) );
                    roci_form_control( 'max', 'date' === $type ? __( 'Latest', 'rocinante' ) : __( 'Highest', 'rocinante' ), $field, $errors, $args( 'max', array( 'note' => $note ) ) );
                }
                if ( 'number' === $type ) {
                    roci_form_control( 'step', __( 'Step', 'rocinante' ), $field, $errors, $args( 'step', array( 'note' => __( 'Empty: whole numbers. "any": decimals.', 'rocinante' ) ) ) );
                }
                ?>
            </div>
        </details>
        <?php
        if ( 'hidden' !== $type ) {
            roci_form_screen_rule( $n, $field, $fields, $errors );
        }
        ?>
        <div class="roci-fe-moves">
            <?php foreach ( array( 'up' => __( 'Move up', 'rocinante' ), 'down' => __( 'Move down', 'rocinante' ), 'remove' => __( 'Remove', 'rocinante' ) ) as $do => $text ) : ?>
                <button type="button" class="button button-small" data-roci-do="<?php echo esc_attr( $do ); ?>"><?php echo esc_html( $text ); ?><span class="screen-reader-text">: <span data-roci-name><?php echo esc_html( '' !== $field['label'] ? $field['label'] : __( 'New field', 'rocinante' ) ); ?></span></span></button>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <?php
}

/**
 * roci_form_choice_answers()
 *
 * (internal, 1.4.0) The answers of a choice field by box, as the variants and the rules
 * name them, and the ticked ones that are gone.
 *
 * @param  array|null $field  A row of the model, or null: not there any more.
 * @param  string[]   $ticked
 * @return array<string, string> "o3" => text.
 */
function roci_form_choice_answers( $field, $ticked ) {
    $answers = array();

    if ( $field ) {
        foreach ( $field['options'] as $k => $option ) {
            if ( '' !== $option['text'] ) {
                $answers[ 'o' . $k ] = $option['text'];
            }
        }
        if ( 'checkbox' === $field['type'] && ! $answers ) {
            $answers['1'] = __( 'The box is ticked', 'rocinante' );
        }
    }
    foreach ( $ticked as $value ) {
        if ( ! isset( $answers[ $value ] ) ) {
            /* translators: %s: an answer. */
            $answers[ $value ] = sprintf( __( '%s (no longer an option)', 'rocinante' ), 0 === strpos( $value, 'x:' ) ? substr( $value, 2 ) : __( 'An answer', 'rocinante' ) );
        }
    }

    return $answers;
}

/**
 * roci_form_screen_answers()
 *
 * (internal, 1.4.0) The tick boxes for those answers. The script draws them anew when
 * the field or its options change.
 *
 * @param string   $at      The control's id, after roci-fe-.
 * @param string   $name    The boxes' name.
 * @param string   $legend
 * @param array    $answers roci_form_choice_answers().
 * @param string[] $ticked
 * @param array    $errors
 */
function roci_form_screen_answers( $at, $name, $legend, $answers, $ticked, $errors ) {
    ?>
        <fieldset class="roci-fe-set" id="roci-fe-<?php echo esc_attr( $at ); ?>" tabindex="-1"<?php echo isset( $errors[ $at ] ) ? ' aria-describedby="roci-fe-' . esc_attr( $at ) . '-err"' : ''; ?>>
            <legend><?php echo esc_html( $legend ); ?></legend>
            <div data-roci-answers data-name="<?php echo esc_attr( $name ); ?>">
                <?php if ( ! $answers ) : ?>
                    <p class="roci-fe-note"><?php esc_html_e( 'Choose a field first.', 'rocinante' ); ?></p>
                <?php endif; ?>
                <?php foreach ( $answers as $value => $answer ) : ?>
                    <label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>"<?php checked( in_array( (string) $value, $ticked, true ) ); ?>> <?php echo esc_html( $answer ); ?></label>
                <?php endforeach; ?>
            </div>
            <?php roci_form_control_errors( $at, $errors ); ?>
        </fieldset>
    <?php
}

/**
 * roci_form_screen_rule()
 *
 * (internal, 1.4.0) "Show this field only when…": the field that decides, is or is not,
 * and its answers. Only the choice fields above this one can be chosen. A chosen field
 * that is gone, or below now, stays in the list as "no longer available": the save
 * refuses it, so that a person decides.
 *
 * @param int|string $n
 * @param array      $field  A row of the model.
 * @param array      $fields The model's fields.
 * @param array      $errors
 */
function roci_form_screen_rule( $n, $field, $fields, $errors ) {
    $at      = 'f' . $n . '-';
    $name    = 'roci_form_def[fields][' . $n . ']';
    // A row that is not there any more loses its number: the next new field may get it.
    $on      = '' !== $field['rule_field'] && ! isset( $fields[ $field['rule_field'] ] ) ? 'gone' : $field['rule_field'];
    $field   = array( 'rule_field' => $on ) + $field;
    $ticked  = isset( $field['rule_values'] ) ? $field['rule_values'] : array();
    $choices = array( '' => __( 'Always show it', 'rocinante' ) );
    $gone    = null;
    $open    = '' !== $on || isset( $errors[ $at . 'rule_field' ] ) || isset( $errors[ $at . 'rule_values' ] );

    foreach ( $fields as $row => $other ) {
        if ( (string) $row === (string) $n ) {
            break;
        }
        if ( in_array( $other['type'], array( 'select', 'radio', 'checkbox' ), true ) ) {
            $choices[ $row ] = '' !== $other['label'] ? $other['label'] : __( 'New field', 'rocinante' );
        }
    }
    if ( ! isset( $choices[ $on ] ) ) {
        $gone           = $on;
        /* translators: %s: a field's label. */
        $choices[ $on ] = sprintf( __( '%s (no longer available)', 'rocinante' ), isset( $fields[ $on ] ) && '' !== $fields[ $on ]['label'] ? $fields[ $on ]['label'] : __( 'A field', 'rocinante' ) );
    }
    ?>
        <details data-roci-rule<?php echo $open ? ' open' : ''; ?>>
            <summary><?php esc_html_e( 'Show this field only when…', 'rocinante' ); ?><span class="screen-reader-text">: <span data-roci-name><?php echo esc_html( '' !== $field['label'] ? $field['label'] : __( 'New field', 'rocinante' ) ); ?></span></span></summary>
            <?php
            roci_form_control( 'rule_field', __( 'The field that decides', 'rocinante' ), $field, $errors, array(
                'at'      => $at . 'rule_field',
                'name'    => $name . '[rule_field]',
                'options' => $choices,
                'gone'    => $gone,
                'note'    => __( 'A drop-down list, radio buttons or tick boxes above this field. When this field is not shown, it is never required, and it is left out of the emails and the submission.', 'rocinante' ),
            ) );
            ?>
            <div data-roci-rule-more<?php echo '' === $on ? ' hidden' : ''; ?>>
                <?php
                roci_form_control( 'rule_op', __( 'Show it when the answer', 'rocinante' ), $field, $errors, array(
                    'at'      => $at . 'rule_op',
                    'name'    => $name . '[rule_op]',
                    'options' => array(
                        'is'     => __( 'is one of these', 'rocinante' ),
                        'is_not' => __( 'is none of these (also before anything is chosen)', 'rocinante' ),
                    ),
                ) );
                roci_form_screen_answers( $at . 'rule_values', $name . '[rule_values][]', __( 'Answers', 'rocinante' ), '' !== $on ? roci_form_choice_answers( isset( $fields[ $on ] ) ? $fields[ $on ] : null, $ticked ) : array(), $ticked, $errors );
                ?>
            </div>
        </details>
    <?php
}

/**
 * roci_form_screen_options()
 *
 * (internal, 1.1.0) A choice's options: a box each, and the buttons.
 *
 * @param int|string $n
 * @param array      $field A row of the model.
 * @param array      $errors
 */
function roci_form_screen_options( $n, $field, $errors ) {
    $at   = 'f' . $n . '-options';
    $name = '' !== $field['label'] ? $field['label'] : __( 'New field', 'rocinante' );
    ?>
    <fieldset class="roci-fe-set" id="roci-fe-<?php echo esc_attr( $at ); ?>" tabindex="-1"<?php echo roci_form_control_errors_atts( $at, $errors, true ); // Escaped there. ?>>
        <legend><?php esc_html_e( 'Options', 'rocinante' ); ?></legend>
        <div data-roci-options>
            <?php
            foreach ( $field['options'] as $k => $option ) {
                roci_form_screen_option( $n, $k, $option, $errors );
            }
            ?>
        </div>
        <?php roci_form_control_errors( $at, $errors ); ?>
        <div class="roci-fe-moves">
            <?php foreach ( array( 'add-option' => __( 'Add option', 'rocinante' ), 'paste' => __( 'Paste a list', 'rocinante' ) ) as $do => $text ) : ?>
                <button type="button" class="button" data-roci-do="<?php echo esc_attr( $do ); ?>"<?php echo 'paste' === $do ? ' aria-expanded="false" aria-controls="roci-fe-f' . esc_attr( $n ) . '-paste"' : ''; ?>><?php echo esc_html( $text ); ?><span class="screen-reader-text">: <span data-roci-name><?php echo esc_html( $name ); ?></span></span></button>
            <?php endforeach; ?>
        </div>
        <div class="roci-fe-paste" id="roci-fe-f<?php echo esc_attr( $n ); ?>-paste" hidden>
            <label for="roci-fe-f<?php echo esc_attr( $n ); ?>-list"><?php esc_html_e( 'Your list, one option on each line', 'rocinante' ); ?></label>
            <textarea id="roci-fe-f<?php echo esc_attr( $n ); ?>-list" rows="6" class="large-text"></textarea>
            <div class="roci-fe-moves">
                <button type="button" class="button" data-roci-do="paste-add"><?php esc_html_e( 'Add these options', 'rocinante' ); ?></button>
                <button type="button" class="button" data-roci-do="paste-cancel"><?php esc_html_e( 'Cancel', 'rocinante' ); ?></button>
            </div>
        </div>
        <p class="roci-fe-note" id="roci-fe-<?php echo esc_attr( $at ); ?>-note">
            <?php esc_html_e( 'You can reword an option: it stays the same answer. For a different answer, remove the option and add a new one.', 'rocinante' ); ?>
            <?php echo 'checkbox' === $field['type'] ? esc_html__( 'Without options this is a single box, like "I agree".', 'rocinante' ) : ''; ?>
        </p>
    </fieldset>
    <?php
}

/**
 * roci_form_screen_option()
 *
 * (internal, 1.1.0) One option's box. Its name travels hidden.
 *
 * @param int|string $n
 * @param int|string $k      Box number, or __o__ in the template.
 * @param array      $option name, text
 * @param array      $errors
 */
function roci_form_screen_option( $n, $k, $option, $errors ) {
    $at   = 'f' . $n . '-o' . $k;
    $name = 'roci_form_def[fields][' . $n . '][options][' . $k . ']';
    $text = '' !== $option['text'] ? $option['text'] : __( 'New option', 'rocinante' );
    ?>
    <div class="roci-fe-opt" data-roci-option="<?php echo esc_attr( $k ); ?>">
        <input type="hidden" name="<?php echo esc_attr( $name ); ?>[name]" value="<?php echo esc_attr( $option['name'] ); ?>">
        <label class="screen-reader-text" for="roci-fe-<?php echo esc_attr( $at ); ?>"><?php esc_html_e( 'Option', 'rocinante' ); ?></label>
        <input type="text" id="roci-fe-<?php echo esc_attr( $at ); ?>" name="<?php echo esc_attr( $name ); ?>[text]" data-key="option" value="<?php echo esc_attr( $option['text'] ); ?>" autocomplete="off"<?php echo roci_form_control_errors_atts( $at, $errors ); // Escaped there. ?>>
        <?php foreach ( array( 'up' => __( 'Move up', 'rocinante' ), 'down' => __( 'Move down', 'rocinante' ), 'remove' => __( 'Remove', 'rocinante' ) ) as $do => $label ) : ?>
            <button type="button" class="button button-small" data-roci-do="<?php echo esc_attr( $do ); ?>"><?php echo esc_html( $label ); ?><span class="screen-reader-text">: <span data-roci-option-name><?php echo esc_html( $text ); ?></span></span></button>
        <?php endforeach; ?>
        <?php roci_form_control_errors( $at, $errors ); ?>
    </div>
    <?php
}

/**
 * roci_form_screen_variant()
 *
 * (internal) One auto-reply variant's panel.
 *
 * @param int|string $n
 * @param array      $variant A row of the model.
 * @param array      $fields  The model's fields.
 * @param array      $errors
 */
function roci_form_screen_variant( $n, $variant, $fields, $errors ) {
    $at      = 'v' . $n . '-';
    $name    = 'roci_form_def[variants][' . $n . ']';
    $choices = array( '' => __( 'Choose a field', 'rocinante' ) );

    foreach ( $fields as $row => $field ) {
        if ( in_array( $field['type'], array( 'select', 'radio', 'checkbox' ), true ) ) {
            $choices[ $row ] = '' !== $field['label'] ? $field['label'] : __( 'New field', 'rocinante' );
        }
    }
    $answers = roci_form_choice_answers( isset( $choices[ $variant['field'] ] ) && '' !== $variant['field'] ? $fields[ $variant['field'] ] : null, $variant['values'] );
    ?>
    <fieldset class="roci-fe-row" data-roci-variant="<?php echo esc_attr( $n ); ?>">
        <legend tabindex="-1"><span data-roci-name>
            <?php
            /* translators: %s: the variant's number. */
            echo esc_html( sprintf( __( 'Variant %s', 'rocinante' ), $n ) );
            ?>
        </span></legend>
        <?php roci_form_control( 'field', __( 'The field that decides', 'rocinante' ), $variant, $errors, array( 'at' => $at . 'field', 'name' => $name . '[field]', 'options' => $choices ) ); ?>
        <?php
        roci_form_screen_answers( $at . 'values', $name . '[values][]', __( 'Use this reply when the answer is', 'rocinante' ), $answers, $variant['values'], $errors );
        roci_form_control( 'subject', __( 'Subject', 'rocinante' ), $variant, $errors, array( 'at' => $at . 'subject', 'name' => $name . '[subject]' ) );
        roci_form_control( 'body', __( 'Text', 'rocinante' ), $variant, $errors, array( 'at' => $at . 'body', 'name' => $name . '[body]', 'rows' => 8 ) );
        roci_form_control( 'success_message', __( 'Message after sending', 'rocinante' ), $variant, $errors, array( 'at' => $at . 'success_message', 'name' => $name . '[success_message]', 'rows' => 3, 'note' => __( 'Empty: the form\'s own message.', 'rocinante' ) ) );
        ?>
        <div class="roci-fe-moves">
            <?php foreach ( array( 'up' => __( 'Move up', 'rocinante' ), 'down' => __( 'Move down', 'rocinante' ), 'remove' => __( 'Remove', 'rocinante' ) ) as $do => $text ) : ?>
                <button type="button" class="button button-small" data-roci-do="<?php echo esc_attr( $do ); ?>"><?php echo esc_html( $text ); ?><span class="screen-reader-text">: <span data-roci-name><?php echo esc_html( sprintf( __( 'Variant %s', 'rocinante' ), $n ) ); ?></span></span></button>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <?php
}

/** (internal) The tag helper. The script keeps the fields' own tags up to date. */
function roci_form_screen_tags( $fields ) {
    ?>
    <p><strong><?php esc_html_e( 'In the subject of your email and in the auto-reply', 'rocinante' ); ?></strong></p>
    <ul class="roci-fe-tags">
        <li><?php echo roci_forms_copy_button( '{booked_from}' ); // Escaped there. ?> <?php esc_html_e( 'the title of the page it was sent from (needs a hidden field)', 'rocinante' ); ?></li>
    </ul>
    <ul class="roci-fe-tags" id="roci-fe-field-tags">
        <?php foreach ( $fields as $field ) : ?>
            <?php if ( '' !== $field['id'] && roci_form_field_in_tags( $field ) ) : ?>
                <li><?php echo roci_forms_copy_button( '{field:' . $field['id'] . '}' ); // Escaped there. ?> <?php echo esc_html( $field['label'] ); ?></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
    <p class="roci-fe-note"><?php esc_html_e( '{field:id} is one answer. A new field has its tag once it has an id: type one, or save. Long texts and web addresses can\'t be used.', 'rocinante' ); ?></p>
    <p><strong><?php esc_html_e( 'In the auto-reply only', 'rocinante' ); ?></strong></p>
    <ul class="roci-fe-tags">
        <?php
        foreach ( array(
            '{name}'         => __( 'the visitor\'s first name', 'rocinante' ),
            '{site_name}'    => __( 'the site\'s name', 'rocinante' ),
            '{form_title}'   => __( 'the form\'s name', 'rocinante' ),
            '{reply_window}' => __( 'the reply time set above', 'rocinante' ),
        ) as $tag => $text ) {
            echo '<li>' . roci_forms_copy_button( $tag ) . ' ' . esc_html( $text ) . '</li>'; // Escaped there.
        }
        ?>
    </ul>
    <?php
}

/** (internal) Earlier versions that hold a definition (WordPress 6.4+). */
function roci_form_screen_versions( $post_id ) {
    $versions = roci_form_versions( $post_id );
    if ( ! $versions ) {
        return;
    }
    ?>
    <h2><?php esc_html_e( 'Earlier versions', 'rocinante' ); ?></h2>
    <p class="roci-fe-note"><?php esc_html_e( 'Using one replaces the form as it is now, which is then kept in this list.', 'rocinante' ); ?></p>
    <ul class="roci-fe-card">
        <?php
        foreach ( $versions as $version ) :
            /* translators: 1: date and time, 2: the form's name then, 3: number of fields. */
            $what = sprintf( _n( '%1$s: "%2$s", %3$d field', '%1$s: "%2$s", %3$d fields', $version['fields'], 'rocinante' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $version['time'] ), $version['label'], $version['fields'] );
            ?>
            <li><?php echo esc_html( $what ); ?> <a href="<?php echo esc_url( roci_form_action_url( 'revert', $post_id, array( 'version' => $version['id'] ) ) ); ?>"><?php esc_html_e( 'Use this version', 'rocinante' ); ?><span class="screen-reader-text"> <?php echo esc_html( $what ); ?></span></a></li>
        <?php endforeach; ?>
    </ul>
    <?php
}
