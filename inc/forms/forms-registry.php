<?php
/**
 * Forms — the registry: every form of the site, from code and from wp-admin
 *
 * Forms are made in wp-admin → Forms (forms-store.php, 1.5.0), or in code;
 * code wins on a shared id. Both go through roci_forms_normalise_form().
 *
 * IN CODE: a child declares its forms on the roci_forms filter, at FILE SCOPE in its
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
 * textarea 5000, tel 40), width (full | half | third, default full), show_if
 * (1.6.0, below).
 *
 * SHOW_IF (1.6.0, 8.39.0): show this field only when an earlier choice has a given
 * answer. One rule, one operator:
 *
 *   'show_if' => array( 'field' => 'transport', 'is' => array( 'yes' ) )
 *   'show_if' => array( 'field' => 'transport', 'is_not' => array( 'no', 'later' ) )
 *
 * The values are option names; a ticked single box is '1'. `is` holds when the answer
 * is one of them (in a checkbox group: when any ticked one is), `is_not` when none
 * is, so also before anything is answered. The other field comes earlier in the form
 * and is a select, a radio or a checkbox. A field whose condition field is itself not
 * shown is not shown either. THE SERVER DECIDES (roci_form_field_shown()); forms.js
 * only draws the same answer. A field with a rule that cannot be used is always shown
 * and optional, with a notice and rule_broken => true. A hidden field takes no rule.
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
 * 1.5.0 (8.37.0) — published admin forms are merged after the filter; the
 * cleaning of one form is roci_forms_normalise_form(), shared by both. More
 * WP_DEBUG notices, nothing else, for a form in code: a line break in a label or
 * a subject, the email role on another type, a variant value that is not an
 * option, an auto-reply without a subject or a body.
 *
 * 1.6.0 (8.39.0) — show_if, for forms in code and from wp-admin alike. A field without
 * a rule has the same shape as before. An email field with a rule does not count as a
 * required one. Field ids ending in --rule are reserved.
 *
 * File:    inc/forms/forms-registry.php
 * Version: 1.6.0
 * Updated: 2026-12-24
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
 * Every usable form, normalised: the child's (roci_forms), then the published
 * ones from wp-admin whose id is not taken. Memoised per request; array() when
 * the module is off.
 *
 * Each form: label, fields (normalised), submit_label, success_message,
 * recipient, subject, notices (WP_DEBUG messages about dropped fields), origin
 * ('code' | 'admin') and post_id (an admin form's post, else 0).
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

        $made = roci_forms_normalise_form( $id, $form );

        if ( $made ) {
            $forms[ $id ] = $made;
        }
    }

    // 1.5.0: the forms made in wp-admin. Code wins on a shared id.
    if ( function_exists( 'roci_forms_admin_definitions' ) ) {
        foreach ( roci_forms_admin_definitions() as $id => $form ) {
            $made = isset( $forms[ $id ] ) ? null : roci_forms_normalise_form( $id, $form );

            if ( $made ) {
                $forms[ $id ] = array( 'origin' => 'admin', 'post_id' => (int) $form['post_id'] ) + $made;
            }
        }
    }

    return $forms;
}

/**
 * roci_forms_normalise_form()
 *
 * (internal, 1.5.0) One form, from code or from wp-admin, cleaned: the shape every
 * reader uses. null when no field is usable.
 *
 * @param  string $id   Already sanitize_key()'d.
 * @param  array  $form
 * @return array|null
 */
function roci_forms_normalise_form( $id, $form ) {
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

        // 1.6.0: only the fields already read can decide, so a rule never looks ahead
        // and never goes round in a circle.
        if ( ! empty( $field['show_if'] ) ) {
            $problem = roci_forms_rule_problem( $field['show_if'], $field['id'], $fields );
            if ( '' !== $problem ) {
                $field = roci_forms_break_rule( $field, $problem, $notices );
            }
        }

        $fields[ $field['id'] ] = $field;
    }

    if ( ! $fields ) {
        return null;
    }

    // 1.3.0: without a required email field a reply to the notification
    // can go to the site's own address instead of the visitor.
    if ( ! isset( $roles['email'] ) || ! roci_forms_always_required( $fields[ $roles['email'] ] ) ) {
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

    foreach ( roci_forms_soft_notices( $form, $fields, $roles, $variants ) as $notice ) {
        $notices[] = sprintf( 'roci_forms: form "%s": %s', $id, $notice );
    }

    return array(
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
        'origin'          => 'code',
        'post_id'         => 0,
    );
}

/**
 * roci_forms_soft_notices()
 *
 * (internal, 1.5.0) What the form editor refuses but a form in code may still do,
 * for WP_DEBUG only: nothing is changed.
 *
 * @param  array $form     The declared form.
 * @param  array $fields   Normalised.
 * @param  array $roles
 * @param  array $variants Normalised.
 * @return string[]
 */
function roci_forms_soft_notices( $form, $fields, $roles, $variants ) {
    $out   = array();
    $lines = array();

    foreach ( array( 'label', 'submit_label', 'subject', 'autoreply_subject' ) as $key ) {
        $lines[ $key ] = isset( $form[ $key ] ) && is_scalar( $form[ $key ] ) ? trim( (string) $form[ $key ] ) : '';
    }
    foreach ( $fields as $field_id => $field ) {
        $lines[ 'the label of "' . $field_id . '"' ] = $field['label'];
    }
    foreach ( $variants as $i => $variant ) {
        $lines[ 'the subject of variant ' . ( $i + 1 ) ] = $variant['subject'];
    }
    foreach ( $lines as $where => $text ) {
        if ( preg_match( '/[\r\n]/', $text ) ) {
            $out[] = sprintf( '%s contains a line break.', $where );
        }
    }

    if ( isset( $roles['email'] ) && 'email' !== $fields[ $roles['email'] ]['type'] ) {
        $out[] = sprintf( 'the role "email" is on "%s", which is not an email field.', $roles['email'] );
    }

    foreach ( $variants as $i => $variant ) {
        $options = roci_forms_field_answers( $fields[ $variant['field'] ] );
        foreach ( $options ? array_diff( $variant['values'], $options ) : array() as $value ) {
            $out[] = sprintf( 'variant %d uses "%s", which is not an option of "%s".', $i + 1, $value, $variant['field'] );
        }
    }

    foreach ( roci_forms_empty_replies( $form, $variants ) as $which ) {
        $out[] = sprintf( 'the auto-reply is on, but %s has no subject or no body, so it is not sent.', $which );
    }

    return $out;
}

/**
 * roci_forms_field_answers()
 *
 * (internal, 1.6.0) The answers a choice field can have: its option names, or '1' for
 * a single box. array() for a field that is not a choice.
 *
 * @param  array $field Normalised.
 * @return string[]
 */
function roci_forms_field_answers( $field ) {
    if ( $field['options'] ) {
        return array_map( 'strval', array_keys( $field['options'] ) );
    }

    return 'checkbox' === $field['type'] ? array( '1' ) : array();
}

/**
 * roci_forms_always_required()
 *
 * (internal, 1.6.0) Whether every visitor has to fill a field in: required, and not
 * shown to some of them only.
 *
 * @param  array $field Normalised.
 * @return bool
 */
function roci_forms_always_required( $field ) {
    return $field['required'] && empty( $field['show_if'] );
}

/**
 * roci_forms_normalise_rule()
 *
 * (internal, 1.6.0) A declared show_if → array( field, is | is_not ), array() when
 * there is none, or null when it cannot be read. Whether the form has that field is
 * roci_forms_rule_problem()'s.
 *
 * @param  mixed $raw
 * @return array|null
 */
function roci_forms_normalise_rule( $raw ) {
    if ( empty( $raw ) ) {
        return array();
    }

    $field = is_array( $raw ) && isset( $raw['field'] ) && is_scalar( $raw['field'] ) ? sanitize_key( (string) $raw['field'] ) : '';
    $keys  = is_array( $raw ) ? array_values( array_diff( array_keys( $raw ), array( 'field' ) ) ) : array();

    // One operator and nothing beside it: a key of a later version is not guessed at.
    if ( '' === $field || 1 !== count( $keys ) || ! in_array( $keys[0], array( 'is', 'is_not' ), true ) ) {
        return null;
    }

    $values = array();
    foreach ( is_array( $raw[ $keys[0] ] ) ? $raw[ $keys[0] ] : array( $raw[ $keys[0] ] ) as $value ) {
        $value = is_scalar( $value ) ? (string) $value : '';
        if ( '' !== $value && ! in_array( $value, $values, true ) ) {
            $values[] = $value;
        }
    }

    return $values ? array( 'field' => $field, $keys[0] => $values ) : null;
}

/**
 * roci_forms_rule_problem()
 *
 * (internal, 1.6.0) What is wrong with a rule in its form, for WP_DEBUG, or ''.
 *
 * @param  array  $rule    roci_forms_normalise_rule().
 * @param  string $id      The field it is on.
 * @param  array  $earlier The fields before it, normalised.
 * @return string
 */
function roci_forms_rule_problem( $rule, $id, $earlier ) {
    if ( $rule['field'] === (string) $id ) {
        return 'names the field itself';
    }
    if ( ! isset( $earlier[ $rule['field'] ] ) ) {
        return sprintf( 'names "%s", which is not an earlier field of the form', $rule['field'] );
    }

    $answers = roci_forms_field_answers( $earlier[ $rule['field'] ] );
    if ( ! $answers ) {
        return sprintf( 'names "%s", which is not a select, a radio or a checkbox', $rule['field'] );
    }

    $unknown = array_diff( isset( $rule['is'] ) ? $rule['is'] : $rule['is_not'], $answers );

    return $unknown ? sprintf( 'uses "%1$s", which is not an option of "%2$s"', implode( '", "', $unknown ), $rule['field'] ) : '';
}

/**
 * roci_forms_break_rule()
 *
 * (internal, 1.6.0) A field whose rule cannot be used: shown to everybody, and
 * optional, because nobody can say who should have to fill it in.
 *
 * @param  array    $field
 * @param  string   $problem
 * @param  string[] $notices By reference.
 * @return array
 */
function roci_forms_break_rule( $field, $problem, &$notices ) {
    unset( $field['show_if'] );
    $field['required']    = false;
    $field['rule_broken'] = true;

    $notices[] = sprintf( 'roci_forms: field "%1$s": its show_if %2$s. The rule was dropped%3$s.', $field['id'], $problem, 'hidden' === $field['type'] ? '' : ', so the field is always shown, and optional' );

    return $field;
}

/**
 * roci_form_field_shown()
 *
 * (1.6.0) Whether a visitor with these answers is shown a field. Asked in form order:
 * the answers and the skipped fields before it are known.
 *
 * @param  array               $form    Normalised.
 * @param  string              $id
 * @param  array<string,string> $values  The answers so far, cleaned.
 * @param  array<string,bool>  $skipped Field id => true for the ones not shown.
 * @return bool
 */
function roci_form_field_shown( $form, $id, $values, $skipped = array() ) {
    $rule = isset( $form['fields'][ $id ]['show_if'] ) ? $form['fields'][ $id ]['show_if'] : array();

    if ( ! $rule ) {
        return true;
    }
    if ( isset( $skipped[ $rule['field'] ] ) ) {
        return false; // Also with "is not": what nobody asked has no answer.
    }

    $value = isset( $values[ $rule['field'] ] ) ? (string) $values[ $rule['field'] ] : '';
    $given = 'checkbox' === $form['fields'][ $rule['field'] ]['type'] ? explode( ',', $value ) : array( $value );
    $hit   = (bool) array_intersect( $given, isset( $rule['is'] ) ? $rule['is'] : $rule['is_not'] );

    return isset( $rule['is'] ) ? $hit : ! $hit;
}

/**
 * roci_form_rule_text()
 *
 * (1.6.0) A field's rule in words: '"Transport" is "Yes" or "Maybe"'. '' without one.
 *
 * @param  array $form  Normalised.
 * @param  array $field One of its fields.
 * @return string
 */
function roci_form_rule_text( $form, $field ) {
    if ( empty( $field['show_if'] ) ) {
        return '';
    }

    $rule    = $field['show_if'];
    $on      = $form['fields'][ $rule['field'] ];
    $is      = isset( $rule['is'] );
    $options = array();

    if ( ! $on['options'] ) {
        return sprintf( roci_form_string( $is ? 'rule_ticked' : 'rule_not_ticked' ), $on['label'] );
    }
    foreach ( $is ? $rule['is'] : $rule['is_not'] as $name ) {
        $options[] = '"' . $on['options'][ $name ] . '"';
    }

    return sprintf( roci_form_string( $is ? 'rule_is' : 'rule_is_not' ), $on['label'], implode( ' ' . trim( roci_form_string( 'rule_or' ) ) . ' ', $options ) );
}

/**
 * roci_forms_empty_replies()
 *
 * (internal, 1.5.0) The replies of a form with its auto-reply on that cannot be
 * sent, for want of a subject or a body. array() when it is off.
 *
 * @param  array $form
 * @param  array $variants
 * @return string[] 'the default reply', 'variant 1' …
 */
function roci_forms_empty_replies( $form, $variants ) {
    if ( empty( $form['autoreply_enabled'] ) ) {
        return array();
    }

    $out     = array();
    $replies = array( 'the default reply' => array(
        isset( $form['autoreply_subject'] ) ? $form['autoreply_subject'] : '',
        isset( $form['autoreply_body'] ) ? $form['autoreply_body'] : '',
    ) );
    foreach ( $variants as $i => $variant ) {
        $replies[ 'variant ' . ( $i + 1 ) ] = array( $variant['subject'], $variant['body'] );
    }
    foreach ( $replies as $which => $reply ) {
        if ( '' === trim( (string) $reply[0] ) || '' === trim( (string) $reply[1] ) ) {
            $out[] = $which;
        }
    }

    return $out;
}

/**
 * roci_forms_one_line()
 *
 * (1.5.0) A text that must stay on one line (a label, an email subject): line
 * breaks and other control characters become one space. A clean text comes back
 * unchanged.
 *
 * @param  string $text
 * @return string
 */
function roci_forms_one_line( $text ) {
    $text = (string) $text;

    return preg_match( '/[\x00-\x1F\x7F]/', $text ) ? trim( (string) preg_replace( '/\s*[\x00-\x1F\x7F]+\s*/', ' ', $text ) ) : $text;
}

/**
 * roci_forms_reserved_id()
 *
 * (internal, 1.5.0) Whether a field id would repeat an id the form prints itself:
 * 'own' (hp, errors, success, intro, *-help, *-error), 'group' (*--group, *--rule,
 * *--{number}), or ''.
 *
 * @param  string $id
 * @return string
 */
function roci_forms_reserved_id( $id ) {
    if ( in_array( $id, array( 'hp', 'errors', 'success', 'intro' ), true ) || preg_match( '/-(help|error)$/', $id ) ) {
        return 'own';
    }

    return preg_match( '/--(group|rule|\d+)$/', $id ) ? 'group' : '';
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
    if ( 'own' === roci_forms_reserved_id( $id ) ) {
        $notices[] = sprintf( 'roci_forms: field id "%s" is reserved (hp, errors, success, intro, or ending in -help / -error) and the field was dropped.', $id );
        return null;
    }
    // 1.3.0: a radio / checkbox group's own ids ({id}--group, {id}--2 …); 1.6.0:
    // the note of a field with a rule ({id}--rule).
    if ( 'group' === roci_forms_reserved_id( $id ) ) {
        $notices[] = sprintf( 'roci_forms: field id "%s" is reserved (ending in --group, --rule or --{number}) and the field was dropped.', $id );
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

    $made = array(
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

    // 1.6.0: the key is there only on a field that has a rule.
    $rule = roci_forms_normalise_rule( isset( $field['show_if'] ) ? $field['show_if'] : null );
    if ( null === $rule || ( $rule && 'hidden' === $type ) ) {
        return roci_forms_break_rule( $made, null === $rule ? 'is not array( field, is or is_not )' : 'is on a hidden field, which takes none', $notices );
    }

    return $rule ? $made + array( 'show_if' => $rule ) : $made;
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
