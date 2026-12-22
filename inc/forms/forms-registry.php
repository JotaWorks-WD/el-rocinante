<?php
/**
 * Forms — the registry: forms are declared in code by the child
 *
 * A child declares its forms on the roci_forms filter, at FILE SCOPE in its
 * functions.php (the result is memoised per request — a filter added after
 * the first read is ignored, the same trap as the post-type providers):
 *
 *   add_filter( 'roci_forms', function ( $forms ) {
 *       $forms['contact'] = array(
 *           'label'           => 'Contact form',          // admin list + email subject
 *           'fields'          => array(
 *               array( 'id' => 'name',    'type' => 'text',     'label' => 'Your name', 'required' => true, 'role' => 'name' ),
 *               array( 'id' => 'email',   'type' => 'email',    'label' => 'Email',     'required' => true, 'role' => 'email' ),
 *               array( 'id' => 'site',    'type' => 'url',      'label' => 'Website',   'role' => 'site', 'help' => 'If you have one.' ),
 *               array( 'id' => 'topic',   'type' => 'select',   'label' => 'Topic',     'options' => array( 'a' => 'Option A', 'b' => 'Option B' ) ),
 *               array( 'id' => 'message', 'type' => 'textarea', 'label' => 'Message',   'required' => true ),
 *           ),
 *           'submit_label'    => 'Send',
 *           'success_message' => 'Thanks — your message is on its way.',
 *           'recipient'       => '',   // '' → Theme Settings → Mail (8.1.0), …
 *                                      // several: 'a@…, b@…' or an array (8.35.0)
 *           'cc'              => '',   // the same shape; the notification only
 *           'bcc'             => '',
 *           'subject'         => '',   // '' → "[Site] New {label} from {name}";
 *                                      // may use {field:id} and {booked_from} (8.35.0)
 *           'held_alert'      => true, // 8.35.0, default false: a short email when a
 *                                      // submission is held (forms-held-alert.php)
 *           // 8.2.0 — the visitor's confirmation email (forms-autoreply.php):
 *           'autoreply_enabled'  => true,   // default false
 *           'autoreply_subject'  => 'Thanks, {name}',
 *           'autoreply_body'     => "Hi {name},\n\n…",
 *           'reply_window'       => 'one working day',
 *           'autoreply_entries'     => true, // 8.35.0, default false: the visitor's answers
 *           'autoreply_booked_from' => true, // and the page's title (a page_title field)
 *           'autoreply_variants' => array(  // first match wins, else the default
 *               array( 'field' => 'topic', 'values' => array( 'b' ), 'subject' => '…', 'body' => '…', 'success_message' => '…' ),
 *           ),
 *       );
 *       return $forms;
 *   } );
 *
 * FIELD KEYS: id ([a-z0-9_], unique in the form), type (text | email | url |
 * select | textarea, and since 1.3.0 tel | date | number | radio | checkbox |
 * hidden — nothing else), label, required (bool), help, options (value =>
 * label; required for a select and a radio), autocomplete, role (name | email
 * | site | first_name | last_name — feeds the admin columns, the export /
 * erase match and Reply-To; one field per role), maxlength (default 200,
 * textarea 5000, tel 40), width (full | half | third, default full).
 *
 * THE 1.3.0 TYPES (8.33.0). A submitted value is always ONE STRING:
 *   tel       international: digits, spaces, + ( ) - . and 7–15 digits; kept as
 *             typed
 *   date      a native date input; the value is YYYY-MM-DD. min / max: a
 *             YYYY-MM-DD date, or 'today' (the site's timezone)
 *   number    min, max, step (default 1 = whole numbers; 'any' = any decimal)
 *   radio     options, one choice
 *   checkbox  WITH options: any number of them, the value their option values
 *             joined by "," (so an option value may not contain one); required
 *             = at least one. WITHOUT options: a single box (consent), the
 *             value "1" or "", the label beside the box; required = ticked
 *   hidden    source: 'page_title' | 'page_url' — the page the form was sent
 *             from, worked out on the server (roci_form_source_value()). NOT in
 *             the page's markup, and a posted value is ignored
 *
 * FIRST / LAST NAME (1.3.0): two text fields with the roles first_name and
 * last_name are joined wherever the name role is read (the submission's title,
 * the subject, Reply-To, the Name column). A field with the name role wins.
 *
 * Reserved ids (1.1.2): hp, errors, success, intro (1.2.0), and any id
 * ending in -help or -error. They would repeat an id the form part already
 * prints (roci-form-{form}-hp is the honeypot, roci-form-{form}-intro the
 * intro line), so such a field is dropped.
 *
 * REQUIRED / OPTIONAL (8.24.0): the part marks the fields that are NOT
 * required, "(optional)" in the label, and prints "All fields are required
 * unless marked optional." when the form has one. Copy: roci_form_strings.
 *
 * The parent ships NO forms (content-agnostic, parent CLAUDE.md §12.4).
 * An invalid field is dropped, and in WP_DEBUG the form prints a
 * jw_debug_comment() saying why; a form left with no fields is dropped.
 *
 * 1.1.0 (8.2.0) — the auto-reply keys (autoreply_enabled / _subject / _body /
 * _variants, reply_window), normalised; a variant needs a field of the form
 * and at least one value.
 *
 * 1.3.0 (8.33.0) — six field types, the first_name / last_name roles, width;
 * a WP_DEBUG comment when a form has no required field with the email role.
 *
 * 1.4.0 (8.35.0) — recipient, cc and bcc take several addresses
 * (roci_forms_address_list(); an invalid one is dropped with a notice);
 * autoreply_entries, autoreply_booked_from, held_alert; a notice for a tag that
 * names no field of the form.
 *
 * File:    inc/forms/forms-registry.php
 * Version: 1.4.0
 * Updated: 2026-12-22
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_forms_field_types()
 *
 * The supported field types.
 *
 * @return string[]
 */
function roci_forms_field_types() {
    return array( 'text', 'email', 'url', 'select', 'textarea', 'tel', 'date', 'number', 'radio', 'checkbox', 'hidden' );
}

/**
 * roci_get_forms()
 *
 * Every form the child declared, normalised. Memoised per request; array()
 * when the module is off.
 *
 * Each form: label, fields (normalised), submit_label, success_message,
 * recipient, subject, notices (WP_DEBUG messages about dropped fields).
 *
 * @return array<string, array>
 */
function roci_get_forms() {
    static $forms = null;

    if ( null !== $forms ) {
        return $forms;
    }

    // Before after_setup_theme the opt-in cannot be known yet: answer "none"
    // WITHOUT caching it, so a too-early call never freezes the empty list.
    if ( ! did_action( 'after_setup_theme' ) ) {
        return array();
    }

    $forms = array();

    if ( ! roci_forms_enabled() ) {
        return $forms;
    }

    $declared = apply_filters( 'roci_forms', array() );

    foreach ( is_array( $declared ) ? $declared : array() as $id => $form ) {
        $id = sanitize_key( (string) $id );

        if ( '' === $id || ! is_array( $form ) ) {
            continue;
        }

        $notices = array();
        $fields  = array();
        $roles   = array();

        foreach ( isset( $form['fields'] ) && is_array( $form['fields'] ) ? $form['fields'] : array() as $field ) {
            $field = roci_forms_normalise_field( $field, $notices );

            if ( ! $field ) {
                continue;
            }
            if ( isset( $fields[ $field['id'] ] ) ) {
                $notices[] = sprintf( 'roci_forms: field "%s" in form "%s" is declared twice; the second was dropped.', $field['id'], $id );
                continue;
            }
            if ( '' !== $field['role'] ) {
                if ( isset( $roles[ $field['role'] ] ) ) {
                    $notices[] = sprintf( 'roci_forms: role "%s" in form "%s" is already on "%s"; dropped from "%s".', $field['role'], $id, $roles[ $field['role'] ], $field['id'] );
                    $field['role'] = '';
                } else {
                    $roles[ $field['role'] ] = $field['id'];
                }
            }

            $fields[ $field['id'] ] = $field;
        }

        if ( ! $fields ) {
            continue;
        }

        // 1.3.0: without a required email field a reply to the notification
        // can go to the site's own address instead of the visitor.
        if ( ! isset( $roles['email'] ) || ! $fields[ $roles['email'] ]['required'] ) {
            $notices[] = sprintf( 'roci_forms: form "%s" has no required field with role "email": its notification may have no Reply-To, and the visitor may get no confirmation.', $id );
        }

        $label = isset( $form['label'] ) && '' !== trim( (string) $form['label'] ) ? trim( (string) $form['label'] ) : $id;

        // Auto-reply variants (8.2.0): each needs a field of THIS form and at
        // least one value; anything else is dropped with a notice.
        $variants = array();
        foreach ( isset( $form['autoreply_variants'] ) && is_array( $form['autoreply_variants'] ) ? $form['autoreply_variants'] : array() as $variant ) {
            $field  = is_array( $variant ) && isset( $variant['field'] ) ? sanitize_key( (string) $variant['field'] ) : '';
            $values = is_array( $variant ) && isset( $variant['values'] ) ? array_values( array_filter( array_map( 'strval', (array) $variant['values'] ), 'strlen' ) ) : array();

            if ( '' === $field || ! isset( $fields[ $field ] ) || ! $values ) {
                $notices[] = sprintf( 'roci_forms: an auto-reply variant in form "%s" needs a field of the form and at least one value; it was dropped.', $id );
                continue;
            }

            $variants[] = array(
                'field'           => $field,
                'values'          => $values,
                'subject'         => isset( $variant['subject'] ) ? trim( (string) $variant['subject'] ) : '',
                'body'            => isset( $variant['body'] ) ? trim( (string) $variant['body'] ) : '',
                'success_message' => isset( $variant['success_message'] ) ? trim( (string) $variant['success_message'] ) : '',
            );
        }

        // 1.4.0: each address list as "a@…, b@…".
        $addresses = array();
        foreach ( array( 'recipient', 'cc', 'bcc' ) as $key ) {
            $bad               = array();
            $addresses[ $key ] = implode( ', ', roci_forms_address_list( isset( $form[ $key ] ) ? $form[ $key ] : '', $bad ) );
            foreach ( $bad as $address ) {
                $notices[] = sprintf( 'roci_forms: form "%s": "%s" in %s is not a valid email address and was dropped.', $id, $address, $key );
            }
        }

        foreach ( roci_forms_unknown_tags( $form, $variants, $fields ) as $tag ) {
            $notices[] = sprintf( 'roci_forms: form "%s" uses the tag %s, but has no field for it.', $id, $tag );
        }

        $forms[ $id ] = array(
            'id'              => $id,
            'label'           => $label,
            'fields'          => $fields,
            'roles'           => $roles,
            'submit_label'    => isset( $form['submit_label'] ) && '' !== trim( (string) $form['submit_label'] ) ? trim( (string) $form['submit_label'] ) : __( 'Send', 'rocinante' ),
            'success_message' => isset( $form['success_message'] ) && '' !== trim( (string) $form['success_message'] ) ? trim( (string) $form['success_message'] ) : __( 'Thank you — your message has been sent.', 'rocinante' ),
            'recipient'       => $addresses['recipient'],
            'cc'              => $addresses['cc'],
            'bcc'             => $addresses['bcc'],
            'subject'         => isset( $form['subject'] ) ? trim( (string) $form['subject'] ) : '',
            'reply_window'    => isset( $form['reply_window'] ) ? trim( (string) $form['reply_window'] ) : '',
            'autoreply_enabled'  => ! empty( $form['autoreply_enabled'] ),
            'autoreply_subject'  => isset( $form['autoreply_subject'] ) ? trim( (string) $form['autoreply_subject'] ) : '',
            'autoreply_body'     => isset( $form['autoreply_body'] ) ? trim( (string) $form['autoreply_body'] ) : '',
            'autoreply_variants' => $variants,
            'autoreply_entries'     => ! empty( $form['autoreply_entries'] ),
            'autoreply_booked_from' => ! empty( $form['autoreply_booked_from'] ),
            'held_alert'      => ! empty( $form['held_alert'] ),
            'notices'         => $notices,
        );
    }

    return $forms;
}

/**
 * roci_forms_address_list()
 *
 * (1.4.0) Email addresses from a string ("a@…, b@…") or an array: each checked,
 * none twice.
 *
 * @param  mixed    $list
 * @param  string[] $bad  The ones that are not addresses (by reference).
 * @return string[]
 */
function roci_forms_address_list( $list, &$bad = array() ) {
    $good = array();

    foreach ( is_array( $list ) ? $list : array( $list ) as $item ) {
        foreach ( is_scalar( $item ) ? explode( ',', (string) $item ) : array() as $address ) {
            $address = trim( $address );

            if ( '' === $address ) {
                continue;
            }
            if ( is_email( $address ) ) {
                $good += array( strtolower( $address ) => $address );
            } else {
                $bad[] = $address;
            }
        }
    }

    return array_values( $good );
}

/**
 * roci_forms_unknown_tags()
 *
 * (internal, 1.4.0) The {field:…} and {booked_from} tags in a declared form's
 * subjects and bodies that no field of the form can fill.
 *
 * @param  array $form     The declared form.
 * @param  array $variants
 * @param  array $fields
 * @return string[]
 */
function roci_forms_unknown_tags( $form, $variants, $fields ) {
    $text = '';
    foreach ( array( 'subject', 'autoreply_subject', 'autoreply_body' ) as $key ) {
        $text .= isset( $form[ $key ] ) && is_scalar( $form[ $key ] ) ? $form[ $key ] . "\n" : '';
    }
    foreach ( $variants as $variant ) {
        $text .= $variant['subject'] . "\n" . $variant['body'] . "\n";
    }

    preg_match_all( '/\{field:([^{}]*)\}|\{booked_from\}/', $text, $found, PREG_SET_ORDER );

    $unknown = array();
    foreach ( $found as $tag ) {
        $known = isset( $tag[1] ) ? isset( $fields[ $tag[1] ] ) : in_array( 'page_title', wp_list_pluck( $fields, 'source' ), true );
        if ( ! $known ) {
            $unknown[] = $tag[0];
        }
    }

    return array_values( array_unique( $unknown ) );
}

/**
 * roci_get_form()
 *
 * One normalised form, or null.
 *
 * @param  string $id
 * @return array|null
 */
function roci_get_form( $id ) {
    $forms = roci_get_forms();
    $id    = sanitize_key( (string) $id );

    return isset( $forms[ $id ] ) ? $forms[ $id ] : null;
}

/**
 * roci_forms_normalise_field()
 *
 * (internal) One declared field → the normalised shape, or null (with a
 * notice) when it cannot be used.
 *
 * @param  mixed    $field
 * @param  string[] $notices Collected WP_DEBUG notices (by reference).
 * @return array|null
 */
function roci_forms_normalise_field( $field, &$notices ) {
    if ( ! is_array( $field ) ) {
        return null;
    }

    $id   = isset( $field['id'] ) ? sanitize_key( (string) $field['id'] ) : '';
    $type = isset( $field['type'] ) ? (string) $field['type'] : 'text';

    if ( '' === $id ) {
        $notices[] = 'roci_forms: a field has no id and was dropped.';
        return null;
    }
    // 1.1.2 (8.23.3): a field's control is roci-form-{form}-{id}, so an id
    // that equals one of the form's own (hp, errors, success; intro since
    // 1.2.0) or another field's -help / -error id would render a duplicate id.
    if ( in_array( $id, array( 'hp', 'errors', 'success', 'intro' ), true ) || preg_match( '/-(help|error)$/', $id ) ) {
        $notices[] = sprintf( 'roci_forms: field id "%s" is reserved (hp, errors, success, intro, or ending in -help / -error) and the field was dropped.', $id );
        return null;
    }
    // 1.3.0: a radio / checkbox group's own ids ({id}--group, {id}--2 …).
    if ( preg_match( '/--(group|\d+)$/', $id ) ) {
        $notices[] = sprintf( 'roci_forms: field id "%s" is reserved (ending in --group or --{number}) and the field was dropped.', $id );
        return null;
    }
    if ( ! in_array( $type, roci_forms_field_types(), true ) ) {
        $notices[] = sprintf( 'roci_forms: field "%s" has unsupported type "%s" and was dropped.', $id, $type );
        return null;
    }

    $options = array();
    // A checkbox declared without options is a single box (1.3.0).
    if ( in_array( $type, array( 'select', 'radio' ), true ) || ( 'checkbox' === $type && ! empty( $field['options'] ) ) ) {
        foreach ( isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array() as $value => $label ) {
            $value = (string) $value;
            if ( 'checkbox' === $type && false !== strpos( $value, ',' ) ) {
                $notices[] = sprintf( 'roci_forms: checkbox "%s": the option value "%s" contains a comma and was dropped.', $id, $value );
                continue;
            }
            if ( '' !== $value ) {
                $options[ $value ] = (string) $label;
            }
        }
        if ( ! $options ) {
            $notices[] = sprintf( 'roci_forms: %s "%s" has no options and was dropped.', $type, $id );
            return null;
        }
    }

    $source = isset( $field['source'] ) ? (string) $field['source'] : '';
    if ( 'hidden' === $type && ! in_array( $source, array( 'page_title', 'page_url' ), true ) ) {
        $notices[] = sprintf( 'roci_forms: hidden field "%s" needs source "page_title" or "page_url" and was dropped.', $id );
        return null;
    }

    $role = isset( $field['role'] ) ? (string) $field['role'] : '';
    $role = in_array( $role, array( 'name', 'email', 'site', 'first_name', 'last_name' ), true ) ? $role : '';

    $autocomplete = array( 'email' => 'email', 'url' => 'url', 'tel' => 'tel' );
    $name_tokens  = array( 'name' => 'name', 'first_name' => 'given-name', 'last_name' => 'family-name' );
    if ( isset( $name_tokens[ $role ] ) ) {
        $autocomplete['text'] = $name_tokens[ $role ];
    }

    $max = array( 'textarea' => 5000, 'tel' => 40 );
    $max = isset( $max[ $type ] ) ? $max[ $type ] : 200;

    $limits = roci_forms_normalise_limits( $id, $type, $field, $notices );
    $width  = isset( $field['width'] ) ? (string) $field['width'] : 'full';
    if ( ! in_array( $width, array( 'full', 'half', 'third' ), true ) ) {
        $notices[] = sprintf( 'roci_forms: field "%s" has an unknown width "%s"; full is used.', $id, $width );
        $width     = 'full';
    }

    return array(
        'id'           => $id,
        'type'         => $type,
        'label'        => isset( $field['label'] ) && '' !== trim( (string) $field['label'] ) ? trim( (string) $field['label'] ) : $id,
        'required'     => 'hidden' !== $type && ! empty( $field['required'] ),
        'help'         => isset( $field['help'] ) ? trim( (string) $field['help'] ) : '',
        'options'      => $options,
        'autocomplete' => isset( $field['autocomplete'] ) ? sanitize_text_field( (string) $field['autocomplete'] ) : ( isset( $autocomplete[ $type ] ) ? $autocomplete[ $type ] : '' ),
        'role'         => $role,
        'maxlength'    => isset( $field['maxlength'] ) && absint( $field['maxlength'] ) ? absint( $field['maxlength'] ) : $max,
        'min'          => $limits['min'],
        'max'          => $limits['max'],
        'step'         => $limits['step'],
        'source'       => 'hidden' === $type ? $source : '',
        'width'        => $width,
    );
}

/**
 * roci_forms_normalise_limits()
 *
 * (internal, 1.3.0) A number's min / max / step and a date's min / max, as
 * strings ('' = none). An unusable one is dropped with a notice; every other
 * type gets ''.
 *
 * @param  string   $id
 * @param  string   $type
 * @param  array    $field   The declared field.
 * @param  string[] $notices By reference.
 * @return array{min: string, max: string, step: string}
 */
function roci_forms_normalise_limits( $id, $type, $field, &$notices ) {
    $limits = array( 'min' => '', 'max' => '', 'step' => '' );

    if ( ! in_array( $type, array( 'number', 'date' ), true ) ) {
        return $limits;
    }

    foreach ( array( 'min', 'max' ) as $key ) {
        $value = isset( $field[ $key ] ) && is_scalar( $field[ $key ] ) ? trim( (string) $field[ $key ] ) : '';

        if ( '' === $value ) {
            continue;
        }
        if ( 'number' === $type ? is_numeric( $value ) : ( 'today' === $value || roci_form_is_date( $value ) ) ) {
            $limits[ $key ] = $value;
        } else {
            $notices[] = sprintf( 'roci_forms: %s "%s" has an unusable %s "%s"; it was ignored.', $type, $id, $key, $value );
        }
    }

    if ( 'number' === $type ) {
        $step           = isset( $field['step'] ) && is_scalar( $field['step'] ) ? trim( (string) $field['step'] ) : '1';
        $limits['step'] = 'any' === $step || ( is_numeric( $step ) && (float) $step > 0 ) ? $step : '1';
    }

    return $limits;
}

/**
 * roci_form_is_date()
 *
 * (internal, 1.3.0) A real calendar date written YYYY-MM-DD.
 *
 * @param  string $value
 * @return bool
 */
function roci_form_is_date( $value ) {
    return (bool) preg_match( '/\A(\d{4})-(\d{2})-(\d{2})\z/', (string) $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
}
