<?php
/**
 * Forms — WP-CLI: move a form from the theme's code into wp-admin
 *
 * Required by forms-loader.php only under WP-CLI. A developer's job, so it has no
 * button.
 *
 *   wp roci forms import-code <id>|--all [--dry-run] --user=<login>
 *
 * THE COPY keeps the form's id and name, its field ids and its options' names, so its
 * submissions, limits and addresses stay its own. It is PUBLISHED AND WAITS: a form in
 * code wins (forms-registry.php) until the child stops declaring it, and from the next
 * request on the copy is used. Nothing has to be saved or purged for that.
 *
 * ⚠ Until then nobody may switch the copy to draft or put it in the trash: the page
 *   would have no form once the code is gone. Systems Check counts the ones waiting.
 *
 * IT REFUSES, and writes nothing, when
 *   - no user, or one who may not edit forms, runs it (a dry run needs none);
 *   - a form made in wp-admin has the id already, the trash included;
 *   - the editor would refuse the form;
 *   - the copy, cleaned by the registry, is not exactly the form in code. What a form
 *     made here cannot hold (a custom autocomplete, say) ends up there.
 *
 * FROZEN: texts the code translates or works out are copied as they read now.
 *
 * File:    inc/forms/forms-import-code-cli.php
 * Version: 1.0.0
 * Updated: 2026-12-23
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

/**
 * roci_code_import_declared()
 *
 * (internal) The forms as the child declares them, before the registry cleans them,
 * and what gettext returned meanwhile.
 *
 * @return array{forms: array<string, array>, texts: array<string, string>} texts:
 *         translation => original.
 */
function roci_code_import_declared() {
    $texts = array();
    $watch = function ( $translation, $text ) use ( &$texts ) {
        $texts[ (string) $translation ] = (string) $text;
        return $translation;
    };

    add_filter( 'gettext', $watch, PHP_INT_MAX, 2 );
    add_filter( 'gettext_with_context', $watch, PHP_INT_MAX, 2 );
    $declared = apply_filters( 'roci_forms', array() );
    remove_filter( 'gettext', $watch, PHP_INT_MAX );
    remove_filter( 'gettext_with_context', $watch, PHP_INT_MAX );

    $forms = array();
    foreach ( is_array( $declared ) ? $declared : array() as $id => $form ) {
        if ( is_array( $form ) ) {
            $forms[ sanitize_key( (string) $id ) ] = $form;
        }
    }

    return array( 'forms' => $forms, 'texts' => $texts );
}

/**
 * roci_code_import_convert()
 *
 * (internal) One form in code as the definition to store, with what stands in the way.
 *
 * @param  array $form     roci_get_form().
 * @param  array $declared The same form as the child wrote it.
 * @return array{definition: array, problems: string[], notes: string[]}
 */
function roci_code_import_convert( $form, $declared ) {
    $made       = roci_form_from_code( $form );
    $definition = $made['definition'];
    $notes      = array_merge( $form['notices'], $made['warnings'] );
    $known      = array( 'label', 'fields', 'submit_label', 'success_message', 'recipient', 'cc', 'bcc', 'subject', 'reply_window', 'autoreply_enabled', 'autoreply_subject', 'autoreply_body', 'autoreply_variants', 'autoreply_entries', 'autoreply_booked_from', 'held_alert' );
    $known_in   = array( 'id', 'type', 'label', 'required', 'help', 'options', 'autocomplete', 'role', 'maxlength', 'min', 'max', 'step', 'source', 'width', 'show_if' );

    // The registry's own words stay its own: empty here, they still follow the language.
    foreach ( array( 'submit_label', 'success_message' ) as $key ) {
        if ( ! isset( $declared[ $key ] ) || '' === trim( (string) $declared[ $key ] ) ) {
            $definition[ $key ] = '';
        }
    }

    foreach ( array_diff( array_keys( $declared ), $known ) as $key ) {
        $notes[] = sprintf( 'The setting "%s" is not one this version knows. It is not copied.', $key );
    }
    foreach ( isset( $declared['fields'] ) && is_array( $declared['fields'] ) ? $declared['fields'] : array() as $field ) {
        $field = is_array( $field ) ? $field : array();
        $id    = isset( $field['id'] ) ? sanitize_key( (string) $field['id'] ) : '';
        foreach ( array_diff( array_keys( $field ), $known_in ) as $key ) {
            $notes[] = sprintf( 'Field "%1$s": the setting "%2$s" is not one this version knows. It is not copied.', $id, $key );
        }
        foreach ( ! empty( $field['show_if'] ) ? $definition['fields'] : array() as $i => $mine ) {
            if ( $mine['id'] === $id ) {
                $definition['fields'][ $i ]['show_if'] = (array) $field['show_if'];
            }
        }
    }

    $problems = $made['errors'];
    if ( ! $problems ) {
        $problems = roci_code_import_differences( $form, roci_forms_normalise_form( $form['id'], $definition ) );
    }

    return array( 'definition' => $definition, 'problems' => $problems, 'notes' => array_values( array_unique( $notes ) ) );
}

/**
 * roci_code_import_differences()
 *
 * (internal) Where two cleaned forms differ, in words. Not where they are made.
 *
 * @param  mixed  $code
 * @param  mixed  $copy
 * @param  string $at
 * @return string[]
 */
function roci_code_import_differences( $code, $copy, $at = '' ) {
    if ( '' === $at ) {
        $not  = array( 'origin' => 1, 'post_id' => 1, 'notices' => 1 );
        $code = array_diff_key( $code, $not );
        $copy = array_diff_key( (array) $copy, $not );
    }
    if ( $code === $copy ) {
        return array();
    }
    if ( ! is_array( $code ) || ! is_array( $copy ) || array_keys( $code ) === array() || array_keys( $copy ) === array() ) {
        return array( sprintf( '%1$s: in code %2$s, in the copy %3$s', $at, wp_json_encode( $code, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), wp_json_encode( $copy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
    }

    $out = array();
    foreach ( array_keys( $code + $copy ) as $key ) {
        $out = array_merge( $out, roci_code_import_differences( isset( $code[ $key ] ) ? $code[ $key ] : null, isset( $copy[ $key ] ) ? $copy[ $key ] : null, '' === $at ? (string) $key : $at . ' → ' . $key ) );
    }

    return $out ? $out : array( $at . ': the order differs' );
}

/** (internal) A form made in wp-admin that has this id, in any status, or null. */
function roci_code_import_here( $id ) {
    foreach ( roci_forms_admin_posts( array( 'publish', 'draft', 'trash', 'pending', 'private', 'future' ) ) as $post ) {
        $definition = roci_form_definition( $post->ID );
        if ( $definition && $id === (string) $definition['id'] ) {
            return $post;
        }
    }

    return null;
}

/** (internal) One setting of the report. A text gettext gave is marked. */
function roci_code_import_line( $name, $value, $texts, $indent = '    ' ) {
    if ( is_bool( $value ) ) {
        $text = $value ? 'yes' : 'no';
    } elseif ( is_array( $value ) ) {
        $text = wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    } else {
        $text = '' === (string) $value ? '(empty)' : str_replace( "\n", "\n" . $indent . '  ', (string) $value );
        if ( '' !== (string) $value && isset( $texts[ (string) $value ] ) ) {
            $text .= $texts[ (string) $value ] === (string) $value ? '  [translatable in code]' : '  [translated in code from "' . $texts[ (string) $value ] . '"]';
        }
    }
    WP_CLI::log( $indent . $name . ': ' . $text );
}

/** (internal) Everything that is stored for one form. */
function roci_code_import_report( $definition, $texts ) {
    foreach ( array( 'label', 'submit_label', 'success_message', 'recipient', 'cc', 'bcc', 'subject', 'reply_window', 'autoreply_enabled', 'autoreply_subject', 'autoreply_body', 'autoreply_entries', 'autoreply_booked_from', 'held_alert' ) as $key ) {
        roci_code_import_line( $key, $definition[ $key ], $texts );
    }
    foreach ( $definition['autoreply_variants'] as $i => $variant ) {
        WP_CLI::log( sprintf( '    variant %d', $i + 1 ) );
        foreach ( $variant as $key => $value ) {
            roci_code_import_line( $key, $value, $texts, '      ' );
        }
    }
    foreach ( $definition['fields'] as $field ) {
        WP_CLI::log( sprintf( '    field "%1$s" (%2$s)', $field['id'], $field['type'] ) );
        foreach ( array_diff_key( $field, array( 'id' => 1, 'type' => 1, 'options' => 1 ) ) as $key => $value ) {
            if ( '' !== $value && array() !== $value ) {
                roci_code_import_line( $key, $value, $texts, '      ' );
            }
        }
        foreach ( isset( $field['options'] ) ? $field['options'] : array() as $name => $text ) {
            roci_code_import_line( 'option ' . $name, $text, $texts, '      ' );
        }
    }
}

/**
 * roci_code_import_one()
 *
 * (internal) Convert, report and, unless it is a dry run, store one form.
 *
 * @param  array $form     roci_get_form().
 * @param  array $declared
 * @param  array $texts    roci_code_import_declared()'s.
 * @param  bool  $dry
 * @return bool False when it was refused.
 */
function roci_code_import_one( $form, $declared, $texts, $dry ) {
    WP_CLI::log( sprintf( 'Form "%1$s" (%2$s)', $form['id'], $form['label'] ) );

    $here = roci_code_import_here( $form['id'] );
    if ( $here ) {
        WP_CLI::log( sprintf( '  REFUSED: a form made in wp-admin has this id already (post %1$d, %2$s). Nothing is ever overwritten.', $here->ID, $here->post_status ) );
        return false;
    }

    $made = roci_code_import_convert( $form, $declared );
    roci_code_import_report( $made['definition'], $texts );
    foreach ( $made['notes'] as $note ) {
        WP_CLI::log( '  Note: ' . $note );
    }
    if ( $made['problems'] ) {
        WP_CLI::log( '  REFUSED: the copy would not be the same form. Change it in code first.' );
        foreach ( $made['problems'] as $problem ) {
            WP_CLI::log( '    - ' . $problem );
        }
        return false;
    }
    if ( $dry ) {
        WP_CLI::log( '  Would be copied: the same as the form in code.' );
        return true;
    }

    $post_id = roci_form_save( 0, $made['definition'], 'publish' );
    if ( ! $post_id ) {
        WP_CLI::log( '  REFUSED: WordPress could not store it.' );
        return false;
    }

    // What the database gives back is what visitors will get.
    $stored   = roci_form_from_post( $post_id );
    $problems = $stored ? roci_code_import_differences( $form, $stored ) : array( 'it cannot be read back' );
    if ( $problems ) {
        roci_form_set_status( $post_id, 'draft' );
        WP_CLI::log( sprintf( '  FAILED: stored as post %d, but not the same as the form in code, so it is a draft. Do not remove the form from code.', $post_id ) );
        foreach ( $problems as $problem ) {
            WP_CLI::log( '    - ' . $problem );
        }
        return false;
    }

    WP_CLI::log( sprintf( '  Copied: post %d, published. Not in use while the form is in code.', $post_id ) );
    return true;
}

/**
 * `wp roci forms import-code`
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_code_cli_import( $args, $assoc_args ) {
    $id  = isset( $args[0] ) ? (string) $args[0] : '';
    $all = ! empty( $assoc_args['all'] );
    $dry = ! empty( $assoc_args['dry-run'] );

    if ( ! roci_forms_enabled() ) {
        WP_CLI::error( 'Forms are off: the child theme does not declare roci-forms.' );
    }
    if ( $all === ( '' !== $id ) ) {
        WP_CLI::error( 'Give the id of one form in code, or --all.' );
    }
    if ( ! $dry && ! roci_forms_can_edit() ) {
        $logins = wp_list_pluck( get_users( array( 'role' => 'administrator', 'fields' => array( 'user_login' ), 'orderby' => 'login' ) ), 'user_login' );
        WP_CLI::error( ( get_current_user_id() ? 'This user may not edit forms.' : 'A form needs an author.' )
            . ' Run with --user=<login>. Administrators: ' . ( $logins ? implode( ', ', $logins ) : 'none' ) . '. A --dry-run needs no user.' );
    }

    $forms = array_filter( roci_get_forms(), function ( $form ) use ( $id, $all ) {
        return 'code' === $form['origin'] && ( $all || $id === $form['id'] );
    } );
    if ( ! $forms ) {
        WP_CLI::error( $all ? 'There are no forms in code.' : sprintf( 'There is no form "%s" in code.', $id ) );
    }

    $declared = roci_code_import_declared();
    $done     = 0;
    foreach ( $forms as $form ) {
        $done += roci_code_import_one( $form, isset( $declared['forms'][ $form['id'] ] ) ? $declared['forms'][ $form['id'] ] : array(), $declared['texts'], $dry ) ? 1 : 0;
        WP_CLI::log( '' );
    }

    WP_CLI::log( sprintf( 'Texts are copied as they read now (%s). What the code translates or works out no longer changes by itself.', get_locale() ) );
    if ( $done && ! $dry ) {
        WP_CLI::log( 'Next: check under Forms that each copy says "Not in use", then remove the form from the child\'s code. Until then, don\'t switch a copy to draft or put it in the trash: the page would have no form.' );
    }

    $refused = count( $forms ) - $done;
    if ( $refused ) {
        WP_CLI::error( sprintf( $dry ? 'Dry run, nothing was written. To copy: %1$d. Refused: %2$d.' : 'Copied: %1$d. Refused: %2$d.', $done, $refused ) );
    }
    WP_CLI::success( sprintf( $dry ? 'Dry run, nothing was written. To copy: %d.' : 'Copied: %d.', $done ) );
}

WP_CLI::add_command( 'roci forms import-code', 'roci_code_cli_import', array(
    'shortdesc' => 'Copy forms from the theme\'s code into wp-admin, with the same id. The one in code stays in use until it is removed there.',
    'synopsis'  => array(
        array( 'type' => 'positional', 'name' => 'id', 'optional' => true, 'description' => 'The id of one form in code.' ),
        array( 'type' => 'flag', 'name' => 'all', 'optional' => true, 'description' => 'Every form in code.' ),
        array( 'type' => 'flag', 'name' => 'dry-run', 'optional' => true, 'description' => 'Print every setting and write nothing. Works without --user.' ),
    ),
    'longdesc'  => "## EXAMPLES\n\n    wp roci forms import-code --all --dry-run\n    wp roci forms import-code contact --user=<login>",
) );
