<?php
/**
 * Forms — the forms made in wp-admin: where they are kept
 *
 * One post of the private type roci_form per form (the Forms menu). The
 * registry reads the published ones (roci_forms_admin_definitions()) and cleans
 * them exactly like a form in code; nothing here needs Meta Box.
 *
 * ONE META ROW, _roci_form_definition: the approved exception to the
 * one-row-per-field rule, like _roci_form_values. A form is read, saved, copied
 * and restored as a whole, is never queried by one of its parts, and a revision
 * must hold all of it or none.
 *
 * THE DEFINITION is the array a form in code declares (forms-registry.php), plus
 *   id      the form's id. The post's slug is not used. Empty only in a duplicate
 *   ask_id  (1.3.0) true for a duplicate: a person types its id, it is never made
 *   live    true once it has been published: the id is then fixed
 *   locked  the field ids that have been published: fixed too, because stored
 *           submissions are kept under them
 *   option_names  (1.1.0) field id => name => text of every option it ever published:
 *           the names are fixed too, and a retired one is never given to another text
 * and each field's show_if: its rule, array() without one (8.39.0, forms-registry.php).
 *
 * WHO WINS  a form in code, when both have the same id. The one here can still be
 *           edited, and is not in use while the one in code is there.
 *
 * NOT REACHABLE FROM OUTSIDE  not public, no query var, no REST route, not
 * searchable, so not in the sitemap, llms.txt or IndexNow either.
 *
 * TRASH  is a status set here, not wp_trash_post(): WordPress empties its trash
 * after 30 days, and a form is only deleted by someone who confirmed it.
 *
 * AN ID IS NEVER REUSED once it has submissions: they would show under the new
 * form. roci_forms_retired_ids remembers the ids of deleted forms, because the
 * submissions themselves expire.
 *
 * 1.0.1 (8.37.1) — a version is never lost: WordPress makes no revision of a post's
 * first save, and the list took the newest one for the form as it is now. Every save
 * keeps the version it replaces and the one it stores (roci_form_keep_version()), and
 * roci_form_versions() leaves out what is the same as the form now.
 *
 * 1.1.0 (8.38.0) — option_names; a new form needs an author: WP-CLI without --user
 * would make one that belongs to nobody.
 *
 * 1.2.0 (8.38.2) — ROCI_FORM_GF_META.
 *
 * 1.3.0 (8.38.3) — a draft without an id (a duplicate, ask_id), which cannot be
 * published; an id a form in code has is a problem for any form that does not hold it
 * already, and is not retired when a form made here is deleted.
 *
 * File:    inc/forms/forms-store.php
 * Version: 1.3.1
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** The one meta row. */
const ROCI_FORM_META = '_roci_form_definition';

/** The Gravity Forms id a form was imported from (forms-import-gf.php). Not in a copy. */
const ROCI_FORM_GF_META = '_roci_form_gf_id';


// ============================================================
// THE POST TYPE
// ============================================================

/**
 * roci_forms_editor_capability()
 *
 * Who may make and edit forms. Anyone who can edit a page or a popup can still
 * place one with its shortcode.
 *
 * @return string
 */
function roci_forms_editor_capability() {
    /**
     * @param string $capability Default manage_options. ⚠ A form decides who gets
     *                           the visitors' messages.
     */
    $cap = apply_filters( 'roci_forms_editor_capability', 'manage_options' );

    return is_string( $cap ) && '' !== $cap ? $cap : 'manage_options';
}

/**
 * roci_forms_can_edit()
 *
 * @return bool
 */
function roci_forms_can_edit() {
    return roci_forms_enabled() && current_user_can( roci_forms_editor_capability() );
}

/**
 * roci_register_form_cpt()
 *
 * show_ui is off: WordPress's own list and edit screens know nothing of a form's
 * rules. The screens are in forms-screens.php.
 */
function roci_register_form_cpt() {
    if ( ! roci_forms_enabled() ) {
        return;
    }

    $cap = roci_forms_editor_capability();

    register_post_type( 'roci_form', array(
        'labels'              => array(
            'name'          => __( 'Forms', 'rocinante' ),
            'singular_name' => __( 'Form', 'rocinante' ),
        ),
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'show_ui'             => false,
        'show_in_menu'        => false,
        'show_in_nav_menus'   => false,
        'show_in_admin_bar'   => false,
        'show_in_rest'        => false,
        'supports'            => array( 'title', 'revisions' ),
        'has_archive'         => false,
        'rewrite'             => false,
        'query_var'           => false,
        'can_export'          => true,
        'map_meta_cap'        => true,
        'capabilities'        => array_fill_keys( array(
            'create_posts',
            'edit_posts',
            'edit_others_posts',
            'edit_published_posts',
            'edit_private_posts',
            'publish_posts',
            'read_private_posts',
            'delete_posts',
            'delete_others_posts',
            'delete_published_posts',
            'delete_private_posts',
        ), $cap ),
    ) );

    // WordPress 6.4 keeps meta in revisions; older sites have none of it.
    if ( version_compare( get_bloginfo( 'version' ), '6.4', '>=' ) ) {
        register_post_meta( 'roci_form', ROCI_FORM_META, array(
            'type'              => 'object',
            'single'            => true,
            'show_in_rest'      => false,
            'revisions_enabled' => true,
            'auth_callback'     => 'roci_forms_can_edit',
        ) );
    }
}
add_action( 'init', 'roci_register_form_cpt' );

/** Twenty earlier versions of a form are enough. */
function roci_form_revisions_to_keep( $num ) {
    return $num < 0 ? 20 : min( 20, (int) $num );
}
add_filter( 'wp_roci_form_revisions_to_keep', 'roci_form_revisions_to_keep' );


// ============================================================
// READING
// ============================================================

/**
 * roci_form_definition()
 *
 * A roci_form post's (or its revision's) stored definition, or array(). Its id can be
 * '' (1.3.0: a duplicate nobody has given one yet).
 *
 * @param  int $post_id
 * @return array
 */
function roci_form_definition( $post_id ) {
    $definition = get_post_meta( (int) $post_id, ROCI_FORM_META, true );

    return is_array( $definition ) && isset( $definition['id'], $definition['fields'] ) ? $definition : array();
}

/**
 * roci_forms_admin_posts()
 *
 * (internal) The roci_form posts, oldest first, with their meta in one query.
 *
 * @param  string|string[] $status
 * @return WP_Post[]
 */
function roci_forms_admin_posts( $status = array( 'publish', 'draft', 'trash' ) ) {
    return get_posts( array(
        'post_type'              => 'roci_form',
        'post_status'            => $status,
        'numberposts'            => -1,
        'orderby'                => 'ID',
        'order'                  => 'ASC',
        'update_post_term_cache' => false,
    ) );
}

/**
 * roci_forms_admin_definitions()
 *
 * The published forms, id => definition with its post_id: what the registry adds
 * after the forms in code.
 *
 * @return array<string, array>
 */
function roci_forms_admin_definitions() {
    $out = array();

    foreach ( roci_forms_admin_posts( 'publish' ) as $post ) {
        $definition = roci_form_definition( $post->ID );
        $id         = $definition ? sanitize_key( (string) $definition['id'] ) : '';

        if ( '' !== $id && ! isset( $out[ $id ] ) ) {
            $out[ $id ] = array( 'post_id' => (int) $post->ID ) + $definition;
        }
    }

    return $out;
}

/**
 * roci_forms_admin_labels()
 *
 * (internal) Every form made here that has an id, live or not: id => label.
 *
 * @return array<string, string>
 */
function roci_forms_admin_labels() {
    $out = array();

    foreach ( roci_forms_admin_posts() as $post ) {
        $definition = roci_form_definition( $post->ID );
        if ( $definition && '' !== $definition['id'] ) {
            $out += array( (string) $definition['id'] => (string) $definition['label'] );
        }
    }

    return $out;
}

/**
 * roci_form_from_post()
 *
 * One form made here as readers use it, whatever its status, or null: for the
 * preview and the editor, never for a visitor. Without an id yet, it gets one for the
 * HTML of the preview only.
 *
 * @param  int $post_id
 * @return array|null
 */
function roci_form_from_post( $post_id ) {
    $definition = 'roci_form' === get_post_type( $post_id ) ? roci_form_definition( $post_id ) : array();
    $id         = $definition ? sanitize_key( (string) $definition['id'] ) : '';
    $form       = $definition ? roci_forms_normalise_form( '' !== $id ? $id : 'preview-' . (int) $post_id, $definition ) : null;

    return $form ? array( 'origin' => 'admin', 'post_id' => (int) $post_id ) + $form : null;
}

/**
 * roci_form_in_code()
 *
 * Whether the theme's code has a form with this id (it then wins).
 *
 * @param  string $id
 * @return bool
 */
function roci_form_in_code( $id ) {
    $form = roci_get_form( $id );

    return $form && 'code' === $form['origin'];
}

/**
 * roci_forms_entry_stats()
 *
 * (internal) Per form id, its stored submissions (any status, the trash too) and
 * the time of the newest.
 *
 * @return array<string, array{count: int, last: int}>
 */
function roci_forms_entry_stats() {
    global $wpdb;

    $out = array();

    foreach ( (array) $wpdb->get_results( "SELECT m.meta_value AS form, COUNT(*) AS n, MAX(p.post_date_gmt) AS last FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_roci_form_id' AND p.post_type = 'roci_submission' GROUP BY m.meta_value" ) as $row ) {
        $out[ (string) $row->form ] = array(
            'count' => (int) $row->n,
            'last'  => (int) strtotime( $row->last . ' UTC' ),
        );
    }

    return $out;
}

/**
 * roci_form_entry_count()
 *
 * @param  string $id
 * @return int
 */
function roci_form_entry_count( $id ) {
    $stats = '' !== $id ? roci_forms_entry_stats() : array();

    return isset( $stats[ $id ] ) ? $stats[ $id ]['count'] : 0;
}


// ============================================================
// IDS
// ============================================================

/**
 * roci_forms_id_shape()
 *
 * (internal) Whether a text can be a form's or a field's id: lower-case letters,
 * digits and single - or _ between them, a letter first, 40 characters at most.
 *
 * @param  string $id
 * @return bool
 */
function roci_forms_id_shape( $id ) {
    return strlen( $id ) <= 40 && (bool) preg_match( '/\A[a-z][a-z0-9]*(?:[-_][a-z0-9]+)*\z/', $id );
}

/**
 * roci_form_id_problem()
 *
 * Why a form cannot take an id: 'shape', 'taken' (another form made here, the
 * trash too), 'code' (1.3.0: a form in the theme's code), 'entries' (it has, or had,
 * submissions of a form that is gone), or ''. An id the form already holds is no
 * problem, also when the code has it: the code may have come later.
 *
 * @param  string $id
 * @param  int    $post_id The form asking, 0 for a new one.
 * @return string
 */
function roci_form_id_problem( $id, $post_id = 0 ) {
    if ( ! roci_forms_id_shape( $id ) ) {
        return 'shape';
    }

    $mine = false;
    foreach ( roci_forms_admin_posts() as $post ) {
        $definition = roci_form_definition( $post->ID );
        if ( $definition && $definition['id'] === $id ) {
            if ( (int) $post->ID !== (int) $post_id ) {
                return 'taken';
            }
            $mine = true;
        }
    }

    if ( $mine ) {
        return '';
    }
    if ( roci_form_in_code( $id ) ) {
        return 'code';
    }

    return in_array( $id, (array) get_option( 'roci_forms_retired_ids', array() ), true ) || roci_form_entry_count( $id ) ? 'entries' : '';
}

/**
 * roci_form_free_id()
 *
 * (internal) An id for a new form from a wish: {wish}, {wish}-2 … Not for a
 * duplicate, whose id a person types.
 *
 * @param  string $wish
 * @param  int    $post_id
 * @return string
 */
function roci_form_free_id( $wish, $post_id = 0 ) {
    $wish = trim( preg_replace( '/[^a-z0-9]+/', '-', remove_accents( strtolower( $wish ) ) ), '-' );
    $wish = preg_match( '/\A[a-z]/', $wish ) ? $wish : rtrim( 'form-' . $wish, '-' );
    $wish = rtrim( substr( $wish, 0, 34 ), '-' );

    for ( $n = 1; ; $n++ ) {
        $id = 1 === $n ? $wish : $wish . '-' . $n;
        if ( '' === roci_form_id_problem( $id, $post_id ) ) {
            return $id;
        }
    }
}


/**
 * roci_form_option_names()
 *
 * (1.1.0) Every option a form's fields ever published. A form published before
 * 8.38.0 has no list yet: it starts from the options it has.
 *
 * @param  array $definition Stored, or array().
 * @return array<string, array<string, string>> Field id => name => text.
 */
function roci_form_option_names( $definition ) {
    if ( isset( $definition['option_names'] ) ) {
        return (array) $definition['option_names'];
    }

    $names = array();
    foreach ( ! empty( $definition['live'] ) ? $definition['fields'] : array() as $field ) {
        if ( ! empty( $field['options'] ) ) {
            $names[ $field['id'] ] = (array) $field['options'];
        }
    }

    return $names;
}


// ============================================================
// EARLIER VERSIONS (WordPress 6.4+)
// ============================================================

/**
 * roci_form_keep_version()
 *
 * (internal, 1.0.1) Make a revision of the form as it is stored, unless the newest
 * one already holds it (WordPress checks that).
 *
 * @param int $post_id
 */
function roci_form_keep_version( $post_id ) {
    if ( version_compare( get_bloginfo( 'version' ), '6.4', '>=' ) ) {
        wp_save_post_revision( $post_id );
    }
}

/**
 * (internal, 1.0.1) What the editor would show of a definition, to compare two. Not
 * the form's id: a restore leaves that alone. Admin only, like the editor's model.
 */
function roci_form_version_content( $definition ) {
    return $definition ? array( 'id' => '' ) + roci_form_model( $definition ) : array();
}

/**
 * roci_form_versions()
 *
 * The versions worth going back to, newest first: not the form as it is now, and
 * the same content once.
 *
 * @param  int $post_id
 * @return array[] Each: id (the revision's), time, label, fields (how many).
 */
function roci_form_versions( $post_id ) {
    $seen = array( roci_form_version_content( roci_form_definition( $post_id ) ) );
    $out  = array();

    foreach ( $post_id ? wp_get_post_revisions( $post_id ) : array() as $revision ) {
        $definition = roci_form_definition( $revision->ID );
        $content    = roci_form_version_content( $definition );

        if ( ! $definition || in_array( $content, $seen, true ) ) {
            continue;
        }
        $seen[] = $content;
        $out[]  = array(
            'id'     => (int) $revision->ID,
            'time'   => (int) strtotime( $revision->post_modified_gmt . ' UTC' ),
            'label'  => $definition['label'],
            'fields' => count( $definition['fields'] ),
        );
    }

    return $out;
}


// ============================================================
// WRITING
// ============================================================

/**
 * roci_form_save()
 *
 * Store a definition and its status. The LAST place anything passes before the
 * database, so whatever wrote it, labels and subjects are on one line, and a
 * published form's ids are noted as fixed. The rules a person is told about are
 * the editor's (roci_form_validate()).
 *
 * @param  int    $post_id    0 makes a new form.
 * @param  array  $definition
 * @param  string $status     publish | draft
 * @return int The post ID, 0 when it was not stored (1.1.0: a new form without a
 *             current user is not; WP-CLI needs --user. 1.3.0: nor is a form
 *             published without an id).
 */
function roci_form_save( $post_id, $definition, $status ) {
    if ( ! $post_id && ! get_current_user_id() ) {
        return 0;
    }

    $before = $post_id ? roci_form_definition( $post_id ) : array();
    $status = 'publish' === $status ? 'publish' : 'draft';

    if ( 'publish' === $status && ( ! isset( $definition['id'] ) || '' === $definition['id'] ) && empty( $before['live'] ) ) {
        return 0;
    }
    if ( ! empty( $before['ask_id'] ) ) {
        $definition['ask_id'] = true;
    }

    foreach ( array( 'label', 'submit_label', 'subject', 'reply_window', 'autoreply_subject' ) as $key ) {
        $definition[ $key ] = roci_forms_one_line( isset( $definition[ $key ] ) ? $definition[ $key ] : '' );
    }
    foreach ( $definition['fields'] as $i => $field ) {
        $definition['fields'][ $i ]['label'] = roci_forms_one_line( $field['label'] );
    }
    foreach ( isset( $definition['autoreply_variants'] ) ? $definition['autoreply_variants'] : array() as $i => $variant ) {
        $definition['autoreply_variants'][ $i ]['subject'] = roci_forms_one_line( $variant['subject'] );
    }

    $live                 = ! empty( $before['live'] );
    $definition['live']   = $live || 'publish' === $status;
    $definition['locked'] = isset( $before['locked'] ) ? (array) $before['locked'] : array();
    if ( $live ) {
        $definition['id'] = $before['id'];
    }
    if ( 'publish' === $status ) {
        $definition['locked'] = array_values( array_unique( array_merge( $definition['locked'], wp_list_pluck( $definition['fields'], 'id' ) ) ) );
    }

    $definition['option_names'] = roci_form_option_names( $before );
    foreach ( 'publish' === $status ? $definition['fields'] : array() as $field ) {
        foreach ( isset( $field['options'] ) ? (array) $field['options'] : array() as $name => $text ) {
            $definition['option_names'][ $field['id'] ][ $name ] = $text;
        }
    }

    if ( $before ) {
        roci_form_keep_version( $post_id );
    }

    // meta_input is written before the revision is made, so the revision has it.
    $data = array(
        'post_type'   => 'roci_form',
        'post_title'  => $definition['label'],
        'post_status' => $status,
        'meta_input'  => array( ROCI_FORM_META => $definition ),
    );
    $saved = $post_id
        ? wp_update_post( wp_slash( array( 'ID' => (int) $post_id ) + $data ), true )
        : wp_insert_post( wp_slash( array( 'post_author' => get_current_user_id() ) + $data ), true );

    if ( ! $saved || is_wp_error( $saved ) ) {
        return 0;
    }
    roci_form_keep_version( (int) $saved );

    return (int) $saved;
}

/**
 * roci_form_set_status()
 *
 * (internal) Into the trash, or out of it (as a draft). See TRASH above.
 *
 * @param  int    $post_id
 * @param  string $status trash | draft
 * @return bool
 */
function roci_form_set_status( $post_id, $status ) {
    $done = wp_update_post( array( 'ID' => (int) $post_id, 'post_status' => $status ), true );

    return $done && ! is_wp_error( $done );
}

/**
 * roci_form_retire_id()
 *
 * On before_delete_post, whoever deletes the form: an id with submissions stays
 * taken for good. Not one a form in code has (1.3.0): that form goes on using it.
 *
 * @param int          $post_id
 * @param WP_Post|null $post
 */
function roci_form_retire_id( $post_id, $post = null ) {
    $post       = $post ? $post : get_post( $post_id );
    $definition = $post && 'roci_form' === $post->post_type ? roci_form_definition( $post_id ) : array();

    if ( $definition && ! roci_form_in_code( $definition['id'] ) && roci_form_entry_count( $definition['id'] ) ) {
        $ids   = (array) get_option( 'roci_forms_retired_ids', array() );
        $ids[] = (string) $definition['id'];
        update_option( 'roci_forms_retired_ids', array_values( array_unique( $ids ) ), false );
    }
}
add_action( 'before_delete_post', 'roci_form_retire_id', 10, 2 );

/**
 * roci_form_purge_cache()
 *
 * On save_post_roci_form (a save, the trash and back) and deleted_post: a form is
 * printed in pages the cache holds.
 *
 * @param int          $post_id
 * @param WP_Post|null $post
 */
function roci_form_purge_cache( $post_id, $post = null ) {
    if ( $post && 'roci_form' === $post->post_type ) {
        roci_purge_page_cache( 'forms' );
    }
}
add_action( 'save_post_roci_form', 'roci_form_purge_cache', 10, 2 );
add_action( 'deleted_post', 'roci_form_purge_cache', 10, 2 );
