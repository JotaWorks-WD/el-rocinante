<?php
/**
 * Forms — the editor's rules: what is typed, what is wrong with it, what is saved
 *
 * wp-admin only. The screens are forms-screens.php; the storage forms-store.php.
 *
 * THE MODEL is what the edit screen shows: every value a string, fields and
 * variants under row numbers, options as boxes (see below). It comes from the stored
 * definition (roci_form_model()) or from the POST (roci_form_model_from_post()),
 * so a save that is refused shows exactly what was typed.
 *
 * roci_form_validate() turns a model into a definition, or into errors, each with
 * the control it belongs to. NOTHING IS DROPPED IN SILENCE: what the registry
 * would leave out is an error here. A save with an error stores nothing, so a
 * live form keeps working as it was. The result then goes through the registry's
 * own cleaner, the one the site uses, and anything it still objects to is an error
 * too.
 *
 * AN OPTION IS A BOX (1.1.0): array( name, text ) under a number of its own. The
 * text is what visitors see and all the editor shows; the name is what a submission
 * and a variant refer to, and roci_form_validate_options() gives it. A variant's
 * answers are named by box ("o3"), not by name, because a draft's names can change;
 * "x:Text" is an answer whose box is gone; "1" is a single box that is ticked.
 *
 * A FIELD'S RULE (show_if, 1.4.0) refers to rows and boxes the same way: rule_field is
 * the row number of the field that decides, rule_op is | is_not, rule_values its boxes.
 * So neither a new label, a new text nor a draft's new id breaks it. "gone" is a field
 * that is not in the form. A rule that no longer fits is an error, never forgotten: a
 * field would silently be shown to everybody.
 *
 * ⚠ Text is not run through sanitize_text_field(): it would eat "<" and "%20"
 *   without a word. Everything is escaped where it is printed; control characters
 *   are refused or removed.
 *
 * 1.0.1 (8.37.1) — saving warns about an auto-reply that is written but switched off;
 * a restored version's warnings survive the cache purge.
 *
 * 1.1.0 (8.38.0) — one box per option instead of "value | label" lines; names are
 * fixed at publish and never taken over by a different text.
 *
 * 1.3.0 (8.38.3) — Duplicate, for a form in code too: a draft whose id is empty until
 * a person types one, and which cannot be published before that. It replaces 1.2.0's
 * copy of a form in code under the same id. An id used in code is an error.
 *
 * 1.3.1 (8.38.4) — roci_form_from_code() keeps the id and the name, for wp roci forms
 * import-code; Duplicate makes its copy from that. No change to the editor.
 *
 * 1.4.0 (8.39.0) — a field's rule (above): "Show this field only when…".
 *
 * File:    inc/forms/forms-editor.php
 * Version: 1.4.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// THE FIELD TYPES, AS THE EDITOR OFFERS THEM
// ============================================================

/**
 * roci_form_field_kinds()
 *
 * The "Add field" list: every type of the registry, and two that are a text field
 * with a role. Each: label, type, and the values a new one starts with.
 *
 * @return array<string, array{label: string, type: string, start: array}>
 */
function roci_form_field_kinds() {
    return array(
        'text'       => array( 'label' => __( 'Text, one line', 'rocinante' ), 'type' => 'text', 'start' => array() ),
        'first_name' => array( 'label' => __( 'First name', 'rocinante' ), 'type' => 'text', 'start' => array( 'label' => __( 'First name', 'rocinante' ), 'role' => 'first_name', 'required' => '1', 'width' => 'half' ) ),
        'last_name'  => array( 'label' => __( 'Last name', 'rocinante' ), 'type' => 'text', 'start' => array( 'label' => __( 'Last name', 'rocinante' ), 'role' => 'last_name', 'required' => '1', 'width' => 'half' ) ),
        'email'      => array( 'label' => __( 'Email', 'rocinante' ), 'type' => 'email', 'start' => array( 'label' => __( 'Email', 'rocinante' ), 'role' => 'email', 'required' => '1' ) ),
        'tel'        => array( 'label' => __( 'Phone', 'rocinante' ), 'type' => 'tel', 'start' => array( 'label' => __( 'Phone', 'rocinante' ) ) ),
        'url'        => array( 'label' => __( 'Web address', 'rocinante' ), 'type' => 'url', 'start' => array( 'label' => __( 'Website', 'rocinante' ) ) ),
        'textarea'   => array( 'label' => __( 'Text, several lines', 'rocinante' ), 'type' => 'textarea', 'start' => array() ),
        'select'     => array( 'label' => __( 'Choice from a drop-down list', 'rocinante' ), 'type' => 'select', 'start' => array() ),
        'radio'      => array( 'label' => __( 'One choice, all shown (radio buttons)', 'rocinante' ), 'type' => 'radio', 'start' => array() ),
        'checkbox'   => array( 'label' => __( 'Tick boxes, or one box', 'rocinante' ), 'type' => 'checkbox', 'start' => array() ),
        'date'       => array( 'label' => __( 'Date', 'rocinante' ), 'type' => 'date', 'start' => array() ),
        'number'     => array( 'label' => __( 'Number', 'rocinante' ), 'type' => 'number', 'start' => array() ),
        'hidden'     => array( 'label' => __( 'Hidden: the page it was sent from', 'rocinante' ), 'type' => 'hidden', 'start' => array( 'label' => __( 'Sent from', 'rocinante' ), 'source' => 'page_title' ) ),
    );
}

/**
 * roci_form_type_roles()
 *
 * The roles a type may have, role => label.
 *
 * @param  string $type
 * @return array<string, string>
 */
function roci_form_type_roles( $type ) {
    $roles = array(
        'text'  => array(
            'name'       => __( 'The visitor\'s full name', 'rocinante' ),
            'first_name' => __( 'First name', 'rocinante' ),
            'last_name'  => __( 'Last name', 'rocinante' ),
        ),
        'email' => array( 'email' => __( 'The visitor\'s email (replies go here)', 'rocinante' ) ),
        'url'   => array( 'site' => __( 'The visitor\'s website', 'rocinante' ) ),
    );

    return isset( $roles[ $type ] ) ? $roles[ $type ] : array();
}


// ============================================================
// THE MODEL
// ============================================================

/** (internal) A form's own keys: text on one line, text on several, switches. */
function roci_form_model_keys( $kind ) {
    $keys = array(
        'line'   => array( 'id', 'label', 'submit_label', 'recipient', 'cc', 'bcc', 'subject', 'reply_window', 'autoreply_subject' ),
        'text'   => array( 'success_message', 'autoreply_body' ),
        'switch' => array( 'autoreply_enabled', 'autoreply_entries', 'autoreply_booked_from', 'held_alert' ),
    );

    return $keys[ $kind ];
}

/** (internal) A field's keys that hold one text; its options are beside them. */
function roci_form_model_field_keys() {
    return array( 'orig', 'type', 'id', 'label', 'required', 'help', 'role', 'maxlength', 'min', 'max', 'step', 'source', 'width', 'rule_field', 'rule_op' );
}

/** (internal) A posted value as text: \n line ends, no other control characters. */
function roci_form_model_text( $value ) {
    $value = is_scalar( $value ) ? wp_check_invalid_utf8( (string) $value ) : '';

    return (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', str_replace( array( "\r\n", "\r" ), "\n", $value ) );
}

/** (internal, 1.4.0) The answers ticked in a variant or a rule. */
function roci_form_model_answers( $values ) {
    return array_values( array_filter( array_map( 'trim', array_map( 'roci_form_model_text', (array) $values ) ), 'strlen' ) );
}

/**
 * roci_form_model_from_post()
 *
 * @param  mixed $raw The posted roci_form_def, unslashed.
 * @return array The model.
 */
function roci_form_model_from_post( $raw ) {
    $raw   = is_array( $raw ) ? $raw : array();
    $model = array( 'fields' => array(), 'variants' => array() );

    foreach ( array_merge( roci_form_model_keys( 'line' ), roci_form_model_keys( 'text' ) ) as $key ) {
        $model[ $key ] = trim( roci_form_model_text( isset( $raw[ $key ] ) ? $raw[ $key ] : '' ) );
    }
    foreach ( roci_form_model_keys( 'switch' ) as $key ) {
        $model[ $key ] = empty( $raw[ $key ] ) ? '' : '1';
    }

    foreach ( isset( $raw['fields'] ) && is_array( $raw['fields'] ) ? $raw['fields'] : array() as $n => $row ) {
        foreach ( roci_form_model_field_keys() as $key ) {
            $model['fields'][ absint( $n ) ][ $key ] = trim( roci_form_model_text( is_array( $row ) && isset( $row[ $key ] ) ? $row[ $key ] : '' ) );
        }
        $model['fields'][ absint( $n ) ]['rule_values'] = roci_form_model_answers( is_array( $row ) && isset( $row['rule_values'] ) ? $row['rule_values'] : array() );
        $model['fields'][ absint( $n ) ]['options']     = array();
        foreach ( is_array( $row ) && isset( $row['options'] ) && is_array( $row['options'] ) ? $row['options'] : array() as $k => $option ) {
            foreach ( array( 'name', 'text' ) as $key ) {
                $model['fields'][ absint( $n ) ]['options'][ absint( $k ) ][ $key ] = trim( str_replace( "\n", ' ', roci_form_model_text( is_array( $option ) && isset( $option[ $key ] ) ? $option[ $key ] : '' ) ) );
            }
        }
    }
    foreach ( isset( $raw['variants'] ) && is_array( $raw['variants'] ) ? $raw['variants'] : array() as $n => $row ) {
        $row = is_array( $row ) ? $row : array();
        foreach ( array( 'field', 'subject', 'body', 'success_message' ) as $key ) {
            $model['variants'][ absint( $n ) ][ $key ] = trim( roci_form_model_text( isset( $row[ $key ] ) ? $row[ $key ] : '' ) );
        }
        $model['variants'][ absint( $n ) ]['values'] = roci_form_model_answers( isset( $row['values'] ) ? $row['values'] : array() );
    }

    return $model;
}

/**
 * roci_form_model()
 *
 * A stored definition as the edit screen shows it.
 *
 * @param  array $definition
 * @return array The model.
 */
function roci_form_model( $definition ) {
    $raw   = $definition;
    $rows  = array();
    $boxes = array();
    $n     = 0;
    $named = function ( $on, $names ) use ( &$boxes ) {
        $known = isset( $boxes[ $on ] ) ? $boxes[ $on ] : array( '1' => '1' );
        return array_map( function ( $name ) use ( $known ) {
            return isset( $known[ (string) $name ] ) ? $known[ (string) $name ] : 'x:' . $name;
        }, array_values( (array) $names ) );
    };

    $raw['fields'] = array();
    foreach ( $definition['fields'] as $field ) {
        $options = array();
        $k       = 0;
        foreach ( isset( $field['options'] ) ? (array) $field['options'] : array() as $name => $text ) {
            $options[ ++$k ]                          = array( 'name' => (string) $name, 'text' => $text );
            $boxes[ $field['id'] ][ (string) $name ] = 'o' . $k;
        }
        $rule = array();
        if ( ! empty( $field['show_if']['field'] ) ) { // 1.4.0: it looks at an earlier row.
            $on   = $field['show_if']['field'];
            $op   = isset( $field['show_if']['is_not'] ) ? 'is_not' : 'is';
            $rule = array(
                'rule_field'  => isset( $rows[ $on ] ) ? $rows[ $on ] : 'gone',
                'rule_op'     => $op,
                'rule_values' => $named( $on, isset( $field['show_if'][ $op ] ) ? $field['show_if'][ $op ] : array() ),
            );
        }
        $rows[ $field['id'] ] = ++$n;
        $raw['fields'][ $n ]  = array( 'orig' => $field['id'], 'options' => $options ) + $rule + $field;
    }

    $raw['variants'] = array();
    foreach ( isset( $definition['autoreply_variants'] ) ? $definition['autoreply_variants'] : array() as $i => $variant ) {
        $raw['variants'][ $i + 1 ] = array( 'field' => isset( $rows[ $variant['field'] ] ) ? $rows[ $variant['field'] ] : '', 'values' => $named( $variant['field'], $variant['values'] ) ) + $variant;
    }

    return roci_form_model_from_post( $raw );
}

/**
 * roci_form_new_definition()
 *
 * What a new form starts with: a name, an email and a message.
 *
 * @return array
 */
function roci_form_new_definition() {
    return array(
        'id'     => '',
        'label'  => '',
        'fields' => array(
            array( 'id' => 'name', 'type' => 'text', 'label' => __( 'Your name', 'rocinante' ), 'required' => '1', 'role' => 'name' ),
            array( 'id' => 'email', 'type' => 'email', 'label' => __( 'Email', 'rocinante' ), 'required' => '1', 'role' => 'email' ),
            array( 'id' => 'message', 'type' => 'textarea', 'label' => __( 'Message', 'rocinante' ), 'required' => '1' ),
        ),
    );
}


// ============================================================
// THE RULES
// ============================================================

/**
 * roci_form_validate()
 *
 * @param  array  $model
 * @param  int    $post_id 0 for a new form.
 * @param  bool   $restore 1.1.0: an earlier version, whose options keep their names.
 * @param  string $status 1.3.0: what it is saved as, publish | draft.
 * @return array{definition: array, errors: array[], warnings: string[]} Each error:
 *         at (the control, the end of its id), text.
 */
function roci_form_validate( $model, $post_id = 0, $restore = false, $status = 'draft' ) {
    $saved    = $post_id ? roci_form_definition( $post_id ) : array();
    $locked   = isset( $saved['locked'] ) ? (array) $saved['locked'] : array();
    $errors   = array();
    $warnings = array();
    $err      = function ( $at, $text ) use ( &$errors ) {
        $errors[] = array( 'at' => $at, 'text' => $text );
    };
    $line     = function ( $at, $text, $what ) use ( $err ) {
        if ( false !== strpos( $text, "\n" ) ) {
            /* translators: %s: which text, e.g. "The subject". */
            $err( $at, sprintf( __( '%s must be on one line.', 'rocinante' ), $what ) );
        }
    };

    // ---- the form
    $def = array();
    foreach ( array_merge( roci_form_model_keys( 'line' ), roci_form_model_keys( 'text' ) ) as $key ) {
        $def[ $key ] = $model[ $key ];
    }
    foreach ( roci_form_model_keys( 'switch' ) as $key ) {
        $def[ $key ] = '1' === $model[ $key ];
    }

    if ( '' === $def['label'] ) {
        $err( 'label', __( 'Give the form a name.', 'rocinante' ) );
    }
    $line( 'label', $def['label'], __( 'The form\'s name', 'rocinante' ) );
    $line( 'submit_label', $def['submit_label'], __( 'The button\'s text', 'rocinante' ) );
    $line( 'subject', $def['subject'], __( 'The subject', 'rocinante' ) );
    $line( 'reply_window', $def['reply_window'], __( 'The reply time', 'rocinante' ) );
    $line( 'autoreply_subject', $def['autoreply_subject'], __( 'The auto-reply\'s subject', 'rocinante' ) );

    if ( ! empty( $saved['live'] ) ) {
        if ( '' !== $def['id'] && $def['id'] !== $saved['id'] ) {
            /* translators: %s: the form's id. */
            $err( 'id', sprintf( __( 'The form\'s id stays "%s": it has been published.', 'rocinante' ), $saved['id'] ) );
        }
        $def['id'] = $saved['id'];
    } elseif ( '' === $def['id'] && ! empty( $saved['ask_id'] ) ) {
        // 1.3.0: a duplicate's id is typed, never made.
        if ( 'publish' === $status ) {
            $err( 'id', __( 'Type an id for this form. It is a duplicate, so it needs one of its own before it can be published.', 'rocinante' ) );
        } else {
            $warnings[] = __( 'This form has no id yet. It needs one before it can be published.', 'rocinante' );
        }
    } elseif ( '' === $def['id'] ) {
        $def['id'] = roci_form_free_id( $def['label'], $post_id );
    } else {
        $problems = array(
            'shape'   => __( 'The form\'s id takes small letters, digits, - and _, starts with a letter, and has 40 characters at most.', 'rocinante' ),
            /* translators: %s: the form's id. */
            'taken'   => __( 'Another form, or one in the trash, already has the id "%s".', 'rocinante' ),
            /* translators: %s: the form's id. */
            'code'    => __( 'A form in the theme\'s code already has the id "%s".', 'rocinante' ),
            /* translators: %s: the form's id. */
            'entries' => __( 'The id "%s" has submissions from an earlier form, so it can\'t be used again.', 'rocinante' ),
        );
        $problem  = roci_form_id_problem( $def['id'], $post_id );
        if ( '' !== $problem ) {
            $err( 'id', sprintf( $problems[ $problem ], $def['id'] ) );
        }
    }

    foreach ( array( 'recipient', 'cc', 'bcc' ) as $key ) {
        $bad = array();
        roci_forms_address_list( $def[ $key ], $bad );
        foreach ( $bad as $address ) {
            /* translators: %s: what was typed. */
            $err( $key, sprintf( __( '"%s" is not a valid email address.', 'rocinante' ), $address ) );
        }
    }

    // ---- the fields
    $boxes         = array();
    $def['fields'] = roci_form_validate_fields( $model['fields'], $saved, $locked, $err, $line, $warnings, $boxes, $restore );
    if ( ! $model['fields'] ) {
        $err( 'add', __( 'Add at least one field.', 'rocinante' ) );
    }

    // What the tags and the variants can name.
    $known = array();
    foreach ( $def['fields'] as $n => $field ) {
        $known[ $field['id'] ] = $field + array( 'source' => '' );
    }
    $tags = function ( $at, $text ) use ( $err, $known ) {
        foreach ( roci_forms_unknown_tags( array( 'subject' => $text ), array(), $known ) as $tag ) {
            $err( $at, '{booked_from}' === $tag
                ? __( '{booked_from} needs a hidden field that holds the page\'s title.', 'rocinante' )
                /* translators: %s: a tag such as {field:date}. */
                : sprintf( __( 'No field of this form has the id in %s.', 'rocinante' ), $tag ) );
        }
        foreach ( $known as $id => $field ) {
            if ( false !== strpos( $text, '{field:' . $id . '}' ) && ! roci_form_field_in_tags( $field ) ) {
                /* translators: 1: a tag such as {field:message}, 2: the field's label. */
                $err( $at, sprintf( __( '%1$s can\'t be used: long texts, web addresses and page addresses are never put in a subject or a reply ("%2$s").', 'rocinante' ), '{field:' . $id . '}', $field['label'] ) );
            }
        }
    };
    if ( preg_match( '/\{(?:name|site_name|form_title|reply_window)\}/', $def['subject'], $found ) ) {
        /* translators: %s: a tag such as {name}. */
        $err( 'subject', sprintf( __( '%s works in the auto-reply only. Here, use {field:…} or {booked_from}.', 'rocinante' ), $found[0] ) );
    }
    $tags( 'subject', $def['subject'] );
    $tags( 'autoreply_subject', $def['autoreply_subject'] );
    $tags( 'autoreply_body', $def['autoreply_body'] );

    // ---- the auto-reply
    if ( $def['autoreply_enabled'] && '' === $def['autoreply_subject'] ) {
        $err( 'autoreply_subject', __( 'The auto-reply is on, so it needs a subject.', 'rocinante' ) );
    }
    if ( $def['autoreply_enabled'] && '' === $def['autoreply_body'] ) {
        $err( 'autoreply_body', __( 'The auto-reply is on, so it needs a text.', 'rocinante' ) );
    }

    if ( ! $def['autoreply_enabled'] && '' !== $def['autoreply_subject'] && '' !== $def['autoreply_body'] ) {
        $warnings[] = __( 'The auto-reply has a subject and a text, but it is switched off: visitors don\'t get it.', 'rocinante' ); // 1.0.1
    }

    $def['autoreply_variants'] = array();
    $i                         = 0;
    foreach ( $model['variants'] as $n => $row ) {
        $at    = 'v' . $n . '-';
        $field = isset( $def['fields'][ $row['field'] ] ) ? $def['fields'][ $row['field'] ] : null;
        $i++;

        if ( ! $field || ! in_array( $field['type'], array( 'select', 'radio', 'checkbox' ), true ) ) {
            /* translators: %d: the variant's number. */
            $err( $at . 'field', sprintf( __( 'Variant %d: choose the field that decides.', 'rocinante' ), $i ) );
        }

        // The answers name boxes; the definition names options.
        list( $values, $gone ) = $field ? roci_form_validate_answers( $row['values'], $field, isset( $boxes[ $row['field'] ] ) ? $boxes[ $row['field'] ] : array() ) : array( array(), array() );
        foreach ( $gone as $text ) {
            $err( $at . 'values', '' !== $text
                /* translators: 1: the variant's number, 2: an answer, 3: the field's label. */
                ? sprintf( __( 'Variant %1$d: "%2$s" is not an option of "%3$s".', 'rocinante' ), $i, $text, $field['label'] )
                /* translators: 1: the variant's number, 2: the field's label. */
                : sprintf( __( 'Variant %1$d: an answer you ticked is no longer an option of "%2$s".', 'rocinante' ), $i, $field['label'] ) );
        }
        if ( ! $row['values'] ) {
            /* translators: %d: the variant's number. */
            $err( $at . 'values', sprintf( __( 'Variant %d: choose at least one answer.', 'rocinante' ), $i ) );
        }
        if ( $def['autoreply_enabled'] && '' === $row['subject'] ) {
            /* translators: %d: the variant's number. */
            $err( $at . 'subject', sprintf( __( 'Variant %d: the auto-reply is on, so it needs a subject.', 'rocinante' ), $i ) );
        }
        if ( $def['autoreply_enabled'] && '' === $row['body'] ) {
            /* translators: %d: the variant's number. */
            $err( $at . 'body', sprintf( __( 'Variant %d: the auto-reply is on, so it needs a text.', 'rocinante' ), $i ) );
        }
        /* translators: %d: the variant's number. */
        $line( $at . 'subject', $row['subject'], sprintf( __( 'The subject of variant %d', 'rocinante' ), $i ) );
        $tags( $at . 'subject', $row['subject'] );
        $tags( $at . 'body', $row['body'] );

        $def['autoreply_variants'][] = array(
            'field'           => $field ? $field['id'] : '',
            'values'          => $values,
            'subject'         => $row['subject'],
            'body'            => $row['body'],
            'success_message' => $row['success_message'],
        );
    }

    if ( $def['autoreply_booked_from'] && ! in_array( 'page_title', wp_list_pluck( $known, 'source' ), true ) ) {
        $warnings[] = __( 'The auto-reply is set to show the page\'s title, but no hidden field holds it.', 'rocinante' );
    }

    $def['fields'] = array_values( $def['fields'] );

    // ---- the site's own cleaner has the last word
    if ( ! $errors ) {
        $made = roci_forms_normalise_form( $def['id'], $def );
        foreach ( $made ? $made['notices'] : array( __( 'The form has no usable field.', 'rocinante' ) ) as $notice ) {
            if ( false !== strpos( $notice, 'no required field with role "email"' ) ) {
                $warnings[] = __( 'No required field holds the visitor\'s email. Replies may not reach them, and they get no auto-reply.', 'rocinante' );
            } else {
                $err( 'label', $notice );
            }
        }
    }

    return array( 'definition' => $def, 'errors' => $errors, 'warnings' => $warnings );
}

/**
 * roci_form_validate_answers()
 *
 * (internal, 1.4.0) The ticked answers of a variant or a rule: from boxes to option
 * names.
 *
 * @param  string[] $ticked "o3", "1" or "x:Text".
 * @param  array    $field  The field that decides, as it will be stored.
 * @param  array    $box    Its box number => option name.
 * @return array{0: string[], 1: string[]} The names, and the answers that are gone:
 *         their text, or '' when it is not known.
 */
function roci_form_validate_answers( $ticked, $field, $box ) {
    $options = ! empty( $field['options'] ) ? $field['options'] : array();
    $names   = array();
    $gone    = array();

    foreach ( $ticked as $value ) {
        $text = 0 === strpos( $value, 'x:' ) ? substr( $value, 2 ) : '';
        if ( preg_match( '/\Ao(\d+)\z/', $value, $found ) && isset( $box[ (int) $found[1] ] ) ) {
            $names[] = (string) $box[ (int) $found[1] ];
        } elseif ( '1' === $value && 'checkbox' === $field['type'] && ! $options ) {
            $names[] = '1';
        } elseif ( '' !== $text && in_array( $text, $options, true ) ) {
            $names[] = (string) array_search( $text, $options, true );
        } else {
            $gone[] = $text;
        }
    }

    return array( array_values( array_unique( $names ) ), $gone );
}

/**
 * roci_form_validate_rule()
 *
 * (internal, 1.4.0) A field's rule, from rows and boxes to the stored show_if.
 *
 * @param  int      $n
 * @param  array    $rows   The model's fields.
 * @param  array[]  $fields The fields before this one, row number => definition.
 * @param  array[]  $boxes  Row number => box number => option name.
 * @param  string   $name   The field's label.
 * @param  callable $err
 * @return array show_if, or array() without a rule or with an error.
 */
function roci_form_validate_rule( $n, $rows, $fields, $boxes, $name, $err ) {
    $row = $rows[ $n ];
    $on  = $row['rule_field'];
    $at  = 'f' . $n . '-rule_field';

    if ( '' === $on ) {
        return array();
    }
    if ( 'hidden' === $row['type'] ) {
        /* translators: %s: the field's label. */
        $err( 'f' . $n . '-label', sprintf( __( '"%s" is a hidden field: it takes no rule.', 'rocinante' ), $name ) );
        return array();
    }
    if ( (string) $n === $on ) {
        /* translators: %s: the field's label. */
        $err( $at, sprintf( __( '"%s" can\'t decide about itself. Choose another field.', 'rocinante' ), $name ) );
        return array();
    }
    if ( ! isset( $fields[ $on ] ) && isset( $rows[ $on ] ) ) {
        /* translators: 1: the field's label, 2: the label of the field that decides. */
        $err( $at, sprintf( __( '"%2$s" decides whether "%1$s" is shown, so it has to come before it. Move it up, choose another field, or choose Always show it.', 'rocinante' ), $name, $rows[ $on ]['label'] ) );
        return array();
    }
    if ( ! isset( $fields[ $on ] ) || ! in_array( $fields[ $on ]['type'], array( 'select', 'radio', 'checkbox' ), true ) ) {
        /* translators: %s: the field's label. */
        $err( $at, sprintf( __( 'The field that decides whether "%s" is shown is no longer available. Choose another field, or choose Always show it.', 'rocinante' ), $name ) );
        return array();
    }

    $at                   = 'f' . $n . '-rule_values';
    list( $names, $gone ) = roci_form_validate_answers( $row['rule_values'], $fields[ $on ], isset( $boxes[ $on ] ) ? $boxes[ $on ] : array() );
    foreach ( $gone as $text ) {
        $err( $at, '' !== $text
            /* translators: 1: the field's label, 2: an answer, 3: the label of the field that decides. */
            ? sprintf( __( 'The rule of "%1$s" uses "%2$s", which is no longer an option of "%3$s".', 'rocinante' ), $name, $text, $fields[ $on ]['label'] )
            /* translators: 1: the field's label, 2: the label of the field that decides. */
            : sprintf( __( 'The rule of "%1$s" uses an answer that is no longer an option of "%2$s".', 'rocinante' ), $name, $fields[ $on ]['label'] ) );
    }
    if ( ! $row['rule_values'] ) {
        /* translators: %s: the field's label. */
        $err( $at, sprintf( __( 'Choose at least one answer in the rule of "%s".', 'rocinante' ), $name ) );
    }

    return $names ? array( 'field' => $fields[ $on ]['id'], 'is_not' === $row['rule_op'] ? 'is_not' : 'is' => $names ) : array();
}

/**
 * roci_form_field_in_tags()
 *
 * (internal) Whether a field's answer can be used through {field:id}: the rule of
 * roci_form_field_tags().
 *
 * @param  array $field
 * @return bool
 */
function roci_form_field_in_tags( $field ) {
    return ! in_array( $field['type'], array( 'textarea', 'url' ), true ) && ( 'hidden' !== $field['type'] || 'page_title' === $field['source'] );
}

/**
 * roci_form_validate_fields()
 *
 * (internal) The fields' half of roci_form_validate().
 *
 * @param  array    $rows     The model's fields.
 * @param  array    $saved    The stored definition, or array().
 * @param  string[] $locked   Ids that have been published.
 * @param  callable $err      ( $at, $text )
 * @param  callable $line     ( $at, $text, $what )
 * @param  string[] $warnings By reference.
 * @param  array[]  $boxes    By reference: row number => box number => option name.
 * @param  bool     $restore
 * @return array[] Row number => the field's definition.
 */
function roci_form_validate_fields( $rows, $saved, $locked, $err, $line, &$warnings, &$boxes, $restore ) {
    $fields = array();
    $names  = roci_form_option_names( $saved );
    $before = array();
    $roles  = array();
    $ids    = array_filter( wp_list_pluck( $rows, 'id' ), 'strlen' ); // The typed ones come first.
    $seen   = array();

    foreach ( isset( $saved['fields'] ) ? $saved['fields'] : array() as $field ) {
        $before[ $field['id'] ] = $field;
    }

    foreach ( $rows as $n => $row ) {
        $at   = 'f' . $n . '-';
        $id   = $row['id'];
        $type = $row['type'];
        $name = '' !== $row['label'] ? $row['label'] : $id;

        if ( ! in_array( $type, roci_forms_field_types(), true ) ) {
            $err( 'add', __( 'One field has a type this version doesn\'t know. Remove it and add it again.', 'rocinante' ) );
            continue;
        }

        // Label.
        if ( '' === $row['label'] ) {
            $err( $at . 'label', '' !== $id
                /* translators: %s: the field's id. */
                ? sprintf( __( 'Give the field "%s" a label.', 'rocinante' ), $id )
                : __( 'Give the new field a label.', 'rocinante' ) );
        }
        /* translators: %s: the field's label. */
        $line( $at . 'label', $row['label'], sprintf( __( 'The label "%s"', 'rocinante' ), strtok( $row['label'], "\n" ) ) );

        // Id: fixed once published, else typed, else made from the label.
        if ( '' !== $row['orig'] && in_array( $row['orig'], $locked, true ) ) {
            if ( $id !== $row['orig'] ) {
                /* translators: 1: the field's label, 2: its id. */
                $err( $at . 'id', sprintf( __( '"%1$s" keeps the id "%2$s": it has been published, and submissions are kept under it.', 'rocinante' ), $name, $row['orig'] ) );
            }
        } elseif ( '' === $id ) {
            $id    = roci_form_field_id( $row['label'], $ids );
            $ids[] = $id;
        } elseif ( '' !== roci_forms_reserved_id( $id ) ) {
            /* translators: %s: the field's id. */
            $err( $at . 'id', sprintf( __( 'The id "%s" is reserved. hp, errors, success, intro and ids ending in -help, -error, --group, --rule or --{number} belong to the form itself.', 'rocinante' ), $id ) );
        } elseif ( ! roci_forms_id_shape( $id ) ) {
            /* translators: %s: the field's id. */
            $err( $at . 'id', sprintf( __( 'The id "%s" can\'t be used: small letters, digits, - and _, a letter first, 40 characters at most.', 'rocinante' ), $id ) );
        }
        if ( isset( $seen[ $id ] ) ) {
            /* translators: 1: an id, 2: the label of the field that has it. */
            $err( $at . 'id', sprintf( __( 'The id "%1$s" is already used by "%2$s". Each field needs its own.', 'rocinante' ), $id, $seen[ $id ] ) );
        }
        $seen[ $id ] = $name;

        $field = array( 'id' => $id, 'type' => $type, 'label' => $row['label'] );

        // Role: one field each, on a type that can have it.
        if ( '' !== $row['role'] ) {
            if ( ! array_key_exists( $row['role'], roci_form_type_roles( $type ) ) ) {
                $err( $at . ( roci_form_type_roles( $type ) ? 'role' : 'label' ), 'email' === $row['role']
                    /* translators: %s: the field's label. */
                    ? sprintf( __( '"%s" can\'t hold the visitor\'s email: only an Email field can.', 'rocinante' ), $name )
                    /* translators: %s: the field's label. */
                    : sprintf( __( '"%s" can\'t have that role.', 'rocinante' ), $name ) );
            } elseif ( isset( $roles[ $row['role'] ] ) ) {
                /* translators: 1: the field's label, 2: the other field's label. */
                $err( $at . 'role', sprintf( __( '"%1$s" has the same role as "%2$s". Only one field can have it.', 'rocinante' ), $name, $roles[ $row['role'] ] ) );
            } else {
                $roles[ $row['role'] ] = $name;
            }
            $field['role'] = $row['role'];
        }

        if ( 'hidden' === $type ) {
            $field['source'] = $row['source'];
            if ( ! in_array( $row['source'], array( 'page_title', 'page_url' ), true ) ) {
                /* translators: %s: the field's label. */
                $err( $at . 'source', sprintf( __( 'Choose what "%s" holds.', 'rocinante' ), $name ) );
            }
        } else {
            $field['required'] = '' !== $row['required'];
            $field['help']     = $row['help'];
            $field['width']    = in_array( $row['width'], array( 'half', 'third' ), true ) ? $row['width'] : 'full';
        }

        // Options.
        if ( in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ) {
            $had          = isset( $before[ $row['orig'] ]['options'] ) ? $before[ $row['orig'] ]['options'] : array();
            $published    = isset( $names[ $id ] ) ? $names[ $id ] : array();
            $boxes[ $n ]  = array();
            $options      = roci_form_validate_options( $row, $name, $at, $err, $had, $published, $restore, $boxes[ $n ] );
            if ( $options ) {
                $field['options'] = $options;
            }
            $gone = array_diff_key( array_intersect_key( $had, $published ), $options );
            if ( $gone ) {
                /* translators: 1: the field's label, 2: the options taken out. */
                $warnings[] = sprintf( __( '"%1$s" no longer offers: %2$s. Submissions with that answer are kept. To bring an option back, add it with exactly the same text.', 'rocinante' ), $name, implode( ', ', $gone ) );
            }
        }

        // Limits.
        if ( '' !== $row['maxlength'] && in_array( $type, array( 'text', 'email', 'url', 'tel', 'textarea' ), true ) ) {
            $field['maxlength'] = absint( $row['maxlength'] );
            if ( ! ctype_digit( $row['maxlength'] ) || ! $field['maxlength'] ) {
                /* translators: %s: the field's label. */
                $err( $at . 'maxlength', sprintf( __( 'The longest answer of "%s" is a whole number, 1 or more.', 'rocinante' ), $name ) );
            }
        }
        if ( in_array( $type, array( 'number', 'date' ), true ) ) {
            $field = roci_form_validate_limits( $field, $row, $name, $at, $err );
        }

        $field['show_if'] = roci_form_validate_rule( $n, $rows, $fields, $boxes, $name, $err ); // 1.4.0

        $fields[ $n ] = $field;
    }

    return $fields;
}

/**
 * roci_form_field_id()
 *
 * (internal) A field's id from its label, not among $taken.
 *
 * @param  string   $label
 * @param  string[] $taken
 * @return string
 */
function roci_form_field_id( $label, $taken ) {
    $id = trim( preg_replace( '/[^a-z0-9]+/', '_', strtolower( remove_accents( $label ) ) ), '_' );
    $id = rtrim( substr( preg_match( '/\A[a-z]/', $id ) ? $id : rtrim( 'field_' . $id, '_' ), 0, 34 ), '_' );
    $id = '' !== roci_forms_reserved_id( $id ) ? $id . '_field' : $id;

    for ( $n = 1; ; $n++ ) {
        $try = 1 === $n ? $id : $id . '_' . $n;
        if ( ! in_array( $try, $taken, true ) ) {
            return $try;
        }
    }
}

/**
 * roci_form_validate_options()
 *
 * (internal, 1.1.0: from boxes) A choice's options, name => text. The names:
 *   - an option that has been published keeps its name, whatever its text now says;
 *   - one that has not follows its text, but keeps the name it has while the text
 *     stays the same;
 *   - a new box with exactly the text of a retired option gets that option's name
 *     back; any other text never gets a name that was published;
 *   - a clash gets -2, -3, …
 *
 * @param  array    $row
 * @param  string   $name      The field's label.
 * @param  string   $at        "f3-".
 * @param  callable $err
 * @param  array    $had       The stored field's options, name => text.
 * @param  array    $published Every option it ever published, name => text.
 * @param  bool     $restore   An earlier version: its boxes keep their names.
 * @param  array    $names     By reference: box number => name.
 * @return array<string, string>
 */
function roci_form_validate_options( $row, $name, $at, $err, $had, $published, $restore, &$names ) {
    $texts   = array();
    $taken   = array();
    $options = array();

    foreach ( $row['options'] as $k => $option ) {
        if ( '' === $option['text'] ) {
            if ( '' !== $option['name'] ) {
                /* translators: %s: the field's label. */
                $err( $at . 'o' . $k, sprintf( __( '"%s" has an option without a text. Type one, or remove the option.', 'rocinante' ), $name ) );
            }
            continue; // An empty new box is nothing.
        }
        if ( in_array( $option['text'], $texts, true ) ) {
            /* translators: 1: the field's label, 2: an option's text. */
            $err( $at . 'o' . $k, sprintf( __( '"%1$s" has the option "%2$s" twice.', 'rocinante' ), $name, $option['text'] ) );
        }
        $texts[ $k ] = $option['text'];

        $own = $option['name'];
        if ( '' !== $own && ! isset( $taken[ $own ] ) && ( $restore || ( isset( $had[ $own ] ) && ( isset( $published[ $own ] ) || $had[ $own ] === $option['text'] ) ) ) ) {
            $names[ $k ]   = $own;
            $taken[ $own ] = true;
        }
    }

    foreach ( $texts as $k => $text ) {
        foreach ( isset( $names[ $k ] ) ? array() : $published as $own => $was ) {
            if ( $was === $text && ! isset( $taken[ $own ] ) ) {
                $names[ $k ]   = (string) $own;
                $taken[ $own ] = true;
                break;
            }
        }
    }

    foreach ( $texts as $k => $text ) {
        if ( ! isset( $names[ $k ] ) ) {
            $base = trim( substr( trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( $text ) ) ), '-' ), 0, 60 ), '-' );
            $base = '' !== $base ? $base : 'option'; // No letter or digit WordPress can transliterate.
            $own  = $base;
            for ( $i = 2; isset( $taken[ $own ] ) || isset( $published[ $own ] ); $i++ ) {
                $own = $base . '-' . $i;
            }
            $names[ $k ]   = $own;
            $taken[ $own ] = true;
        }
        $options[ $names[ $k ] ] = $text;
    }

    if ( ! $options && 'checkbox' !== $row['type'] ) {
        /* translators: %s: the field's label. */
        $err( $at . 'options', sprintf( __( '"%s" needs at least one option.', 'rocinante' ), $name ) );
    }

    return $options;
}

/**
 * roci_form_validate_limits()
 *
 * (internal) A number's or a date's lowest, highest and step.
 *
 * @param  array    $field
 * @param  array    $row
 * @param  string   $name
 * @param  string   $at
 * @param  callable $err
 * @return array The field, with them.
 */
function roci_form_validate_limits( $field, $row, $name, $at, $err ) {
    $number = 'number' === $field['type'];

    foreach ( array( 'min', 'max' ) as $key ) {
        if ( '' === $row[ $key ] ) {
            continue;
        }
        $field[ $key ] = $row[ $key ];
        if ( $number ? ! is_numeric( $row[ $key ] ) : ( 'today' !== $row[ $key ] && ! roci_form_is_date( $row[ $key ] ) ) ) {
            $err( $at . $key, $number
                /* translators: %s: the field's label. */
                ? sprintf( __( 'The limits of "%s" are numbers.', 'rocinante' ), $name )
                /* translators: %s: the field's label. */
                : sprintf( __( 'The limits of "%s" are dates like 2027-01-31, or the word today.', 'rocinante' ), $name ) );
            return $field;
        }
    }

    if ( isset( $field['min'], $field['max'] ) && ( $number ? (float) $field['min'] > (float) $field['max'] : ( 'today' !== $field['min'] && 'today' !== $field['max'] && $field['min'] > $field['max'] ) ) ) {
        /* translators: %s: the field's label. */
        $err( $at . 'min', sprintf( __( 'The lowest value of "%s" is above its highest.', 'rocinante' ), $name ) );
    }

    if ( $number && '' !== $row['step'] ) {
        $field['step'] = $row['step'];
        if ( 'any' !== $row['step'] && ! ( is_numeric( $row['step'] ) && (float) $row['step'] > 0 ) ) {
            /* translators: %s: the field's label. */
            $err( $at . 'step', sprintf( __( 'The step of "%s" is a number above 0, or the word any.', 'rocinante' ), $name ) );
        }
    }

    return $field;
}


// ============================================================
// SAVING, AND THE LIST'S ACTIONS
// ============================================================

/**
 * roci_form_editor_state()
 *
 * (internal) What the load step leaves for the screen: post_id, model, errors,
 * warnings.
 *
 * @param  array|null $set
 * @return array|null
 */
function roci_form_editor_state( $set = null ) {
    static $state = null;

    if ( null !== $set ) {
        $state = $set;
    }

    return $state;
}

/** (internal) Stop anyone who may not edit forms. */
function roci_form_require_access() {
    if ( ! roci_forms_can_edit() ) {
        wp_die( esc_html__( 'You are not allowed to edit forms.', 'rocinante' ), 403 );
    }
}

/**
 * roci_form_editor_load()
 *
 * On the edit screen's load hook: save a POST and redirect, or keep what was typed
 * and the errors for the screen.
 */
function roci_form_editor_load() {
    roci_form_require_access();

    $post_id = isset( $_GET['form'] ) ? absint( $_GET['form'] ) : 0;
    if ( $post_id || ! empty( $_GET['code'] ) ) {
        $GLOBALS['title'] = __( 'Edit form', 'rocinante' ); // The page is Add form's.
    }

    if ( $post_id && ( 'roci_form' !== get_post_type( $post_id ) || ! roci_form_definition( $post_id ) ) ) {
        wp_die( esc_html__( 'There is no such form.', 'rocinante' ), 404 );
    }

    if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
        return;
    }

    check_admin_referer( 'roci_form_save_' . $post_id, '_roci_form_nonce' );

    if ( $post_id && 'trash' === get_post_status( $post_id ) ) {
        wp_die( esc_html__( 'This form is in the trash. Restore it first.', 'rocinante' ), 409 );
    }

    $model  = roci_form_model_from_post( isset( $_POST['roci_form_def'] ) ? wp_unslash( $_POST['roci_form_def'] ) : array() );
    $status = isset( $_POST['roci_form_status'] ) && 'publish' === $_POST['roci_form_status'] ? 'publish' : 'draft';
    $result = roci_form_validate( $model, $post_id, false, $status );

    // PHP drops what is over max_input_vars; the last input tells.
    if ( empty( $_POST['roci_form_end'] ) ) {
        $result['errors'][] = array( 'at' => 'add', 'text' => __( 'The server cut this form short (PHP\'s max_input_vars), so nothing was saved. Remove some fields, or ask for a higher limit.', 'rocinante' ) );
    }

    if ( ! $result['errors'] ) {
        $saved = roci_form_save( $post_id, $result['definition'], $status );
        if ( $saved ) {
            set_transient( 'roci_form_note_' . get_current_user_id(), array( 'warnings' => $result['warnings'] ), MINUTE_IN_SECONDS );
            wp_safe_redirect( roci_form_edit_url( $saved, array( 'done' => $status ) ) );
            exit;
        }
        $result['errors'][] = array( 'at' => 'label', 'text' => __( 'WordPress could not save the form. Try again.', 'rocinante' ) );
    }

    roci_form_editor_state( array( 'post_id' => $post_id, 'model' => $model, 'errors' => $result['errors'] ) );
}

/**
 * roci_form_action_url()
 *
 * A nonced link for one of the actions below.
 *
 * @param  string     $do
 * @param  int|string $post_id 1.3.0: for duplicate, also the id of a form in code.
 * @param  array      $args
 * @return string Unescaped.
 */
function roci_form_action_url( $do, $post_id, $args = array() ) {
    return add_query_arg( array(
        'action'   => 'roci_form_action',
        'do'       => $do,
        is_string( $post_id ) ? 'code' : 'form' => $post_id,
        '_wpnonce' => wp_create_nonce( 'roci_form_' . $do . '_' . $post_id ),
    ) + $args, admin_url( 'admin-post.php' ) );
}

/**
 * roci_form_handle_action()
 *
 * admin-post.php?action=roci_form_action&do=…: duplicate (form=, or code= for a form
 * in code) | trash | restore | revert (an earlier version) | delete (a POST, from the
 * screen that asks).
 */
function roci_form_handle_action() {
    roci_form_require_access();

    $do      = isset( $_REQUEST['do'] ) ? sanitize_key( wp_unslash( $_REQUEST['do'] ) ) : '';
    $post_id = isset( $_REQUEST['form'] ) ? absint( $_REQUEST['form'] ) : 0;
    $code    = 'duplicate' === $do && ! $post_id && isset( $_REQUEST['code'] ) ? sanitize_key( wp_unslash( $_REQUEST['code'] ) ) : '';

    check_admin_referer( 'roci_form_' . $do . '_' . ( '' !== $code ? $code : $post_id ) );

    if ( '' !== $code ) {
        roci_form_duplicate_code( $code );
    }

    $definition = 'roci_form' === get_post_type( $post_id ) ? roci_form_definition( $post_id ) : array();
    $status     = $definition ? get_post_status( $post_id ) : '';
    $to         = '';

    if ( ! $definition ) {
        wp_die( esc_html__( 'There is no such form.', 'rocinante' ), 404 );
    }

    switch ( $do ) {
        case 'duplicate':
            $new = roci_form_save( 0, roci_form_copy_of( $definition ), 'draft' );
            $to  = $new ? roci_form_edit_url( $new, array( 'done' => 'copy' ) ) : '';
            break;

        case 'trash':
            $to = 'trash' !== $status && roci_form_set_status( $post_id, 'trash' ) ? roci_forms_tab_url( 'trash' ) : '';
            break;

        case 'restore':
            $to = 'trash' === $status && roci_form_set_status( $post_id, 'draft' ) ? roci_forms_tab_url( 'restore' ) : '';
            break;

        case 'revert':
            $to = roci_form_revert( $post_id, isset( $_REQUEST['version'] ) ? absint( $_REQUEST['version'] ) : 0 );
            break;

        case 'delete':
            $sure = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && ! empty( $_POST['roci_form_sure'] );
            if ( ! $sure ) {
                $to = roci_form_edit_url( $post_id, array( 'view' => 'delete', 'done' => 'unsure' ) );
            } elseif ( 'trash' === $status && wp_delete_post( $post_id, true ) ) {
                $to = roci_forms_tab_url( 'delete' );
            }
            break;
    }

    wp_safe_redirect( '' !== $to ? $to : roci_forms_tab_url( 'failed' ) );
    exit;
}
add_action( 'admin_post_roci_form_action', 'roci_form_handle_action' );

/**
 * roci_form_copy_of()
 *
 * (internal) A definition as a new form: " (copy)" after its name, no id until someone
 * types one, nothing fixed yet. Field ids are the form's own business: copied.
 *
 * @param  array $definition
 * @return array
 */
function roci_form_copy_of( $definition ) {
    unset( $definition['live'], $definition['locked'], $definition['option_names'] );

    /* translators: %s: the form's name. */
    $definition['label']  = sprintf( __( '%s (copy)', 'rocinante' ), $definition['label'] );
    // 1.3.0: an id is unique across all forms, so it is not copied and not made up.
    $definition['id']     = '';
    $definition['ask_id'] = true;

    return $definition;
}

/**
 * roci_form_from_code()
 *
 * (internal, 1.2.0) A form in code as a definition with the same id and name. Duplicate
 * and wp roci forms import-code (1.3.1) start from it.
 *
 * @param  array $form roci_get_form().
 * @return array{definition: array, warnings: string[], errors: string[]} errors: what
 *         the editor would refuse.
 */
function roci_form_from_code( $form ) {
    $usual  = array( 'textarea' => 5000, 'tel' => 40 );
    $unused = array();
    foreach ( $form['fields'] as $id => $field ) {
        $limit = isset( $usual[ $field['type'] ] ) ? $usual[ $field['type'] ] : 200;
        if ( $limit === $field['maxlength'] || ! in_array( $field['type'], array( 'text', 'email', 'url', 'tel', 'textarea' ), true ) ) {
            $form['fields'][ $id ]['maxlength'] = '';
        }
    }

    $result     = roci_form_validate( array( 'id' => '' ) + roci_form_model( $form ), 0, true );
    $definition = array( 'id' => $form['id'] ) + $result['definition'];
    $warnings   = $result['warnings'];

    foreach ( $form['fields'] as $field ) {
        $again = roci_forms_normalise_field( array_diff_key( $field, array( 'autocomplete' => 1 ) ), $unused );
        if ( $again && $again['autocomplete'] !== $field['autocomplete'] ) {
            /* translators: 1: a field's label, 2: an autocomplete token. */
            $warnings[] = sprintf( __( '"%1$s" has autocomplete="%2$s" in code, which a form made here can\'t set.', 'rocinante' ), $field['label'], $field['autocomplete'] );
        }
    }

    return array( 'definition' => $definition, 'warnings' => $warnings, 'errors' => wp_list_pluck( $result['errors'], 'text' ) );
}

/**
 * roci_form_duplicate_code()
 *
 * (internal, 1.3.0) Duplicate, for a form in code. The user and the nonce are checked.
 *
 * @param string $id
 */
function roci_form_duplicate_code( $id ) {
    if ( ! roci_form_in_code( $id ) ) {
        wp_die( esc_html__( 'There is no such form.', 'rocinante' ), 404 );
    }

    $copy     = roci_form_from_code( roci_get_form( $id ) );
    $warnings = $copy['warnings'];
    foreach ( $copy['errors'] as $text ) {
        /* translators: %s: what is wrong. */
        $warnings[] = sprintf( __( 'To fix before you can save: %s', 'rocinante' ), $text );
    }

    $new = roci_form_save( 0, roci_form_copy_of( $copy['definition'] ), 'draft' );
    if ( $new ) {
        set_transient( 'roci_form_note_' . get_current_user_id(), array( 'warnings' => $warnings ), MINUTE_IN_SECONDS );
    }

    wp_safe_redirect( $new ? roci_form_edit_url( $new, array( 'done' => 'copy' ) ) : roci_forms_tab_url( 'failed' ) );
    exit;
}

/**
 * roci_form_revert()
 *
 * (internal) Save an earlier version again, under the same rules as a save. It
 * cannot bring back an old id.
 *
 * @param  int $post_id
 * @param  int $revision_id
 * @return string Where to go, '' when there is no such version.
 */
function roci_form_revert( $post_id, $revision_id ) {
    $revision = $revision_id ? wp_get_post_revision( $revision_id ) : null;
    $old      = $revision && (int) $revision->post_parent === (int) $post_id ? roci_form_definition( $revision_id ) : array();

    if ( ! $old || 'trash' === get_post_status( $post_id ) ) {
        return '';
    }

    $old['id'] = roci_form_definition( $post_id )['id'];
    $result    = roci_form_validate( roci_form_model( $old ), $post_id, true, get_post_status( $post_id ) );

    if ( $result['errors'] ) {
        return roci_form_edit_url( $post_id, array( 'done' => 'revert-failed' ) );
    }

    if ( ! roci_form_save( $post_id, $result['definition'], get_post_status( $post_id ) ) ) {
        return '';
    }

    // After the save: its cache purge can empty the object cache, transients included.
    set_transient( 'roci_form_note_' . get_current_user_id(), array( 'warnings' => $result['warnings'] ), MINUTE_IN_SECONDS );

    return roci_form_edit_url( $post_id, array( 'done' => 'revert' ) );
}
