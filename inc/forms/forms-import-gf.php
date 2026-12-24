<?php
/**
 * Forms — the Gravity Forms importer: read a form, map it, report, save a draft
 *
 * Shared by `wp roci forms import-gf` (forms-import-gf-cli.php) and Forms → Import
 * from Gravity Forms (forms-import-gf-screen.php), so both say the same.
 *
 * READ ONLY ON GRAVITY FORMS. It reads form settings, through GFAPI while the plugin
 * is active, otherwise from its tables (gf_form + gf_form_meta; rg_form + rg_form_meta
 * before Gravity Forms 2.3). It writes nothing there and never reads an entry. Popup
 * Maker's popups are read too, to name the ones that hold a form.
 *
 * A FORM ARRIVES AS A DRAFT, with an author, so ids and options can still be fixed;
 * publishing fixes them. The Gravity Forms id is kept in ROCI_FORM_GF_META, a row of
 * its own: it survives every save of the form, a duplicate does not get it, and it is
 * how a second run knows the form is already here.
 *
 * THE REPORT is a list of rows, each: state ('ok' | 'check' | 'skip'), from (what it
 * is in Gravity Forms), to (what it became), notes. 'check' is a decision for a
 * person: it was imported in the safest form, or left out. Nothing is dropped without
 * a row or a note.
 *
 * SECRETS. A key or password that someone typed in a form's settings is hidden while
 * the form is read (roci_gf_mask()), so it is neither printed nor stored.
 *
 * CONDITIONAL LOGIC (1.1.0, 8.39.0). A field's logic becomes its rule (show_if) when it
 * is one question about one earlier select, radio or checkbox field that was imported:
 * "is one of" or "is none of" (roci_gf_map_rule()). "Hide" is turned round. Such a field
 * stays required if it was. Any other logic: always shown, optional, and written out in
 * the report, as before; also for sections, pages and HTML blocks, which are left out.
 *
 * File:    inc/forms/forms-import-gf.php
 * Version: 1.1.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// READING GRAVITY FORMS
// ============================================================

/**
 * roci_gf_tables()
 *
 * (internal) The two tables that hold the forms, or array(). The old names only
 * when the new ones are not there, or hold nothing.
 *
 * @return array{form: string, meta: string}|array{}
 */
function roci_gf_tables() {
    global $wpdb;

    foreach ( array( 'gf_form', 'rg_form' ) as $name ) {
        $form = $wpdb->prefix . $name;
        $meta = $form . '_meta';

        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $meta ) ) ) !== $meta
            || $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $form ) ) ) !== $form ) {
            continue;
        }
        if ( $wpdb->get_var( "SELECT form_id FROM {$meta} LIMIT 1" ) ) {
            return array( 'form' => $form, 'meta' => $meta );
        }
    }

    return array();
}

/**
 * roci_gf_available()
 *
 * Whether there is a Gravity Forms form to read. Asked once per request.
 *
 * @return bool
 */
function roci_gf_available() {
    static $is = null;

    if ( null === $is ) {
        $is = (bool) roci_gf_tables();
    }

    return $is;
}

/**
 * roci_gf_forms()
 *
 * The forms of Gravity Forms as arrays, the shape it stores: fields, notifications,
 * confirmations and settings. Switched-off forms too; trashed ones only by id.
 *
 * @param  int $id One form, or 0 for all.
 * @return array<int, array>
 */
function roci_gf_forms( $id = 0 ) {
    global $wpdb;

    $found = array();

    if ( class_exists( 'GFAPI' ) ) {
        $one   = $id ? GFAPI::get_form( $id ) : null;
        $found = $id ? ( $one ? array( $one ) : array() ) : (array) GFAPI::get_forms( null, false );
    } else {
        $tables = roci_gf_tables();
        $rows   = array();
        if ( $tables ) {
            $sql  = "SELECT m.*, f.id AS gf_id, f.title AS gf_title, f.is_active AS gf_active, f.is_trash AS gf_trash FROM {$tables['form']} f INNER JOIN {$tables['meta']} m ON m.form_id = f.id";
            $rows = (array) $wpdb->get_results( $id ? $wpdb->prepare( "{$sql} WHERE f.id = %d", $id ) : "{$sql} WHERE f.is_trash = 0 ORDER BY f.id" );
        }
        foreach ( $rows as $row ) {
            $form = roci_gf_decode( $row->display_meta );
            foreach ( array( 'notifications', 'confirmations' ) as $key ) {
                $kept = isset( $row->$key ) ? roci_gf_decode( $row->$key ) : array();
                if ( $kept ) {
                    $form[ $key ] = $kept;
                }
            }
            $found[] = array( 'id' => (int) $row->gf_id, 'title' => $row->gf_title, 'is_active' => $row->gf_active, 'is_trash' => $row->gf_trash ) + $form;
        }
    }

    $out = array();
    foreach ( $found as $form ) {
        // GFAPI gives field objects; Gravity Forms stores them as this JSON.
        $form = json_decode( (string) wp_json_encode( $form ), true );
        if ( is_array( $form ) && ! empty( $form['id'] ) ) {
            array_walk_recursive( $form, function ( &$value ) {
                $value = is_string( $value ) ? roci_gf_mask( $value ) : $value;
            } );
            $out[ (int) $form['id'] ] = $form;
        }
    }

    return $out;
}

/** (internal) A stored value: JSON, or PHP's own format from old versions. */
function roci_gf_decode( $value ) {
    $value = (string) $value;
    $data  = json_decode( $value, true );

    if ( ! is_array( $data ) && is_serialized( $value ) ) {
        $data = @unserialize( $value, array( 'allowed_classes' => false ) ); // phpcs:ignore
    }

    return is_array( $data ) ? $data : array();
}

/** (internal) A text without the keys and passwords in it. */
function roci_gf_mask( $text ) {
    $hidden = '[' . __( 'hidden', 'rocinante' ) . ']';
    $text   = (string) preg_replace( '/\b(?:xkeysib|xsmtpsib|sk_live|sk_test|rk_live|SG|AIza|key)[-_.]?[A-Za-z0-9][A-Za-z0-9_.\-]{19,}/', $hidden, $text );

    return (string) preg_replace( '/\b((?:api|smtp|secret|access)[ _-]?(?:key|token|password|secret)|password|bearer)(\s*[:=]\s*|\s+(?=[A-Za-z]*\d))["\']?[^\s"\'<>{}]{8,}/i', '$1$2' . $hidden, $text );
}

/**
 * roci_gf_popups()
 *
 * Popup Maker popups by the Gravity Forms form in them. Read once per request; the
 * plugin does not have to be active.
 *
 * @return array<int, string[]> Form id => popup names.
 */
function roci_gf_popups() {
    static $out = null;

    if ( null !== $out ) {
        return $out;
    }

    $out = array();
    foreach ( get_posts( array( 'post_type' => 'popup', 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ), 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $popup ) {
        preg_match_all( '/\[gravityforms?\b[^\]]*?\bid\s*=\s*["\']?(\d+)|<!--\s*wp:gravityforms\/form\s.*?"formId"\s*:\s*"?(\d+)/s', (string) $popup->post_content, $found, PREG_SET_ORDER );
        foreach ( $found as $match ) {
            $id = (int) ( isset( $match[2] ) ? $match[2] : $match[1] );
            /* translators: 1: the popup's name, 2: its ID. */
            $name = sprintf( __( '"%1$s" (popup %2$d)', 'rocinante' ), $popup->post_title, $popup->ID );
            if ( ! isset( $out[ $id ] ) || ! in_array( $name, $out[ $id ], true ) ) {
                $out[ $id ][] = $name;
            }
        }
    }

    return $out;
}

/** (internal) The add-ons with a feed on a form, by name. Their settings are not read. */
function roci_gf_addons( $id ) {
    global $wpdb;

    $table = $wpdb->prefix . 'gf_addon_feed';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
        return array();
    }

    $slugs = wp_list_pluck( (array) $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT addon_slug FROM {$table} WHERE form_id = %d", $id ) ), 'addon_slug' );

    return array_values( array_filter( $slugs, function ( $slug ) {
        return false === stripos( $slug, 'akismet' ); // It has its own line, roci_gf_closing_line().
    } ) );
}


// ============================================================
// SMALL READERS
// ============================================================

/** (internal) A setting as trimmed text. */
function roci_gf_text( $row, $key ) {
    return is_array( $row ) && isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? trim( (string) $row[ $key ] ) : '';
}

/** (internal) A setting that is on: true, 1, "1". */
function roci_gf_on( $row, $key ) {
    return is_array( $row ) && ! empty( $row[ $key ] ) && 'false' !== $row[ $key ];
}

/** (internal) A text of one line, without markup. */
function roci_gf_line( $text ) {
    return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) ) );
}

/**
 * roci_gf_plain()
 *
 * (internal) A message as plain text: a link keeps its address, a paragraph its
 * empty line, a list item its dash.
 *
 * @param  string $html
 * @param  bool   $had  By reference: whether there was markup.
 * @return string
 */
function roci_gf_plain( $html, &$had = false ) {
    $html = str_replace( array( "\r\n", "\r" ), "\n", (string) $html );
    $had  = (bool) preg_match( '/<[a-z!\/][^>]*>/i', $html );

    if ( $had ) {
        $html = (string) preg_replace( '/<(script|style)\b.*?<\/\1>/is', '', $html );
        $html = (string) preg_replace_callback( '/<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is', function ( $m ) {
            $text = trim( wp_strip_all_tags( $m[3] ) );
            $url  = (string) preg_replace( '/^(?:mailto|tel):/i', '', trim( $m[2] ) );
            return '' === $text || $text === $url ? $url : $text . ' (' . $url . ')';
        }, $html );
        $html = (string) preg_replace( '/<br\s*\/?>\n?/i', "\n", $html );
        $html = (string) preg_replace( '/<li\b[^>]*>/i', '- ', $html );
        $html = (string) preg_replace( '/<\/(?:li|tr)>\n?/i', "\n", $html );
        $html = (string) preg_replace( '/<\/(?:p|div|h[1-6]|ul|ol|table|blockquote)>\n*/i', "\n\n", $html );
        $html = (string) preg_replace( '/<[^>]*>/', '', $html );
    }

    $text = str_replace( "\xC2\xA0", ' ', html_entity_decode( $html, ENT_QUOTES, 'UTF-8' ) );
    $text = (string) preg_replace( '/[ \t]+\n/', "\n", $text );

    return trim( (string) preg_replace( '/\n{3,}/', "\n\n", $text ) );
}

/** (internal) The start of a text, for a note. */
function roci_gf_excerpt( $text, $max = 160 ) {
    $text = roci_gf_line( $text );

    return mb_strlen( $text ) > $max ? mb_substr( $text, 0, $max - 1 ) . '…' : $text;
}

/** (internal) Whether a conditional logic object has a rule. */
function roci_gf_has_logic( $logic ) {
    return is_array( $logic ) && ! empty( $logic['rules'] ) && is_array( $logic['rules'] );
}

/**
 * roci_gf_logic_text()
 *
 * (internal) Conditional logic written out: 'show it when all of these are true:
 * "Transport" is "Yes"'.
 *
 * @param  array              $logic
 * @param  array<int, string> $labels Field id => label.
 * @return string
 */
function roci_gf_logic_text( $logic, $labels ) {
    $words = array(
        'is'          => __( 'is', 'rocinante' ),
        'isnot'       => __( 'is not', 'rocinante' ),
        '>'           => __( 'is more than', 'rocinante' ),
        '<'           => __( 'is less than', 'rocinante' ),
        'contains'    => __( 'contains', 'rocinante' ),
        'starts_with' => __( 'starts with', 'rocinante' ),
        'ends_with'   => __( 'ends with', 'rocinante' ),
    );
    $rules = array();

    foreach ( $logic['rules'] as $rule ) {
        $id       = (int) roci_gf_text( $rule, 'fieldId' );
        $operator = roci_gf_text( $rule, 'operator' );
        /* translators: %s: a field's number. */
        $label    = isset( $labels[ $id ] ) ? $labels[ $id ] : sprintf( __( 'field %s', 'rocinante' ), roci_gf_text( $rule, 'fieldId' ) );
        $rules[]  = '"' . $label . '" ' . ( isset( $words[ $operator ] ) ? $words[ $operator ] : $operator ) . ' "' . roci_gf_line( roci_gf_text( $rule, 'value' ) ) . '"';
    }

    $all  = 'any' !== roci_gf_text( $logic, 'logicType' );
    $hide = 'hide' === roci_gf_text( $logic, 'actionType' );
    /* translators: %s: one or more rules, e.g. "Transport" is "Yes". */
    $text = $hide ? __( 'hidden when %s', 'rocinante' ) : __( 'only when %s', 'rocinante' );

    return sprintf( $text, implode( $all ? ' ' . __( 'and', 'rocinante' ) . ' ' : ' ' . __( 'or', 'rocinante' ) . ' ', $rules ) );
}

/**
 * roci_gf_map_rule()
 *
 * (internal, 1.1.0) A field's conditional logic as a rule of ours, or array() when it
 * does not fit. The values are places in the option list; the editor's own rules turn
 * them into option names, as they do the options.
 *
 * @param  array   $logic   With at least one rule.
 * @param  array[] $choices The choice fields imported so far, Gravity Forms field id =>
 *                          array( id, values: its value => places ).
 * @return array{field: string, is?: string[], is_not?: string[]}|array{}
 */
function roci_gf_map_rule( $logic, $choices ) {
    $ids       = array();
    $operators = array();
    $values    = array();

    foreach ( $logic['rules'] as $rule ) {
        $id          = roci_gf_text( $rule, 'fieldId' );
        $value       = roci_gf_text( $rule, 'value' );
        $ids[]       = $id;
        $operators[] = roci_gf_text( $rule, 'operator' );
        if ( ! isset( $choices[ $id ]['values'][ $value ] ) ) {
            return array(); // Another kind of field, a later one, or no choice of it.
        }
        $values = array_merge( $values, $choices[ $id ]['values'][ $value ] );
    }
    if ( 1 !== count( array_unique( $ids ) ) || 1 !== count( array_unique( $operators ) ) || ! in_array( $operators[0], array( 'is', 'isnot' ), true ) ) {
        return array();
    }

    // "A or B" and "not A and not B" are one question; the other two mixes are not.
    if ( count( $ids ) > 1 && ( 'is' === $operators[0] ) !== ( 'any' === roci_gf_text( $logic, 'logicType' ) ) ) {
        return array();
    }
    $is = ( 'is' === $operators[0] ) !== ( 'hide' === roci_gf_text( $logic, 'actionType' ) );

    return array( 'field' => $choices[ $ids[0] ]['id'], $is ? 'is' : 'is_not' => array_values( array_unique( $values ) ) );
}

/** (internal) One row of the report. */
function roci_gf_row( $state, $from, $to = '', $notes = array() ) {
    return array( 'state' => $state, 'from' => $from, 'to' => $to, 'notes' => array_values( array_filter( $notes, 'strlen' ) ) );
}


// ============================================================
// THE FIELDS
// ============================================================

/**
 * roci_gf_map_width()
 *
 * (internal) A column width as ours: the 12-column layout of Gravity Forms 2.5, or
 * the CSS classes used before it.
 *
 * @param  array    $field
 * @param  string[] $notes By reference.
 * @return string full | half | third
 */
function roci_gf_map_width( $field, &$notes ) {
    $span = (int) roci_gf_text( $field, 'layoutGridColumnSpan' );

    if ( ! $span ) {
        if ( preg_match( '/\bgf_(?:left|middle|right)_(half|third)\b/', roci_gf_text( $field, 'cssClass' ), $found ) ) {
            return $found[1];
        }
        return 'full';
    }

    $width = $span >= 8 ? 'full' : ( $span >= 5 ? 'half' : 'third' );
    if ( ! in_array( $span, array( 4, 6, 12 ), true ) ) {
        /* translators: 1: number of columns, 2: full, half or third. */
        $notes[] = sprintf( __( 'its width of %1$d of 12 columns became "%2$s"', 'rocinante' ), $span, $width );
    }

    return $width;
}

/**
 * roci_gf_map_choices()
 *
 * (internal) The choices' texts. Our option names are made from them by the editor's
 * own rule, so a Gravity Forms value is only reported.
 *
 * @param  array    $field
 * @param  string   $type  Ours: select | radio | checkbox.
 * @param  string[] $notes By reference.
 * @return array{0: string[], 1: bool} The texts, and whether a person should look.
 */
function roci_gf_map_choices( $field, $type, &$notes ) {
    $texts   = array();
    $differ  = array();
    $commas  = array();
    $twice   = array();
    $default = array();
    $places  = array();
    $other   = roci_gf_on( $field, 'enableOtherChoice' );

    foreach ( isset( $field['choices'] ) && is_array( $field['choices'] ) ? $field['choices'] : array() as $choice ) {
        $value = roci_gf_text( $choice, 'value' );
        $text  = roci_gf_line( roci_gf_text( $choice, 'text' ) );

        if ( roci_gf_on( $choice, 'isOtherChoice' ) || 'gf_other_choice' === $value ) {
            $other = true;
            continue;
        }
        $text = '' !== $text ? $text : $value;
        if ( '' === $text ) {
            continue;
        }
        if ( '' !== $value && $value !== $text ) {
            /* translators: 1: a choice's text, 2: its value in Gravity Forms. */
            $differ[] = sprintf( __( '"%1$s" (value "%2$s")', 'rocinante' ), $text, $value );
        }
        if ( 'checkbox' === $type && false !== strpos( $value, ',' ) ) {
            $commas[] = '"' . $value . '"';
        }
        if ( roci_gf_on( $choice, 'isSelected' ) ) {
            $default[] = '"' . $text . '"';
        }
        $place = array_search( $text, $texts, true );
        $places[ '' !== $value ? $value : $text ][] = (string) ( false === $place ? count( $texts ) : $place );
        if ( false !== $place ) {
            $twice[] = '"' . $text . '"';
            continue;
        }
        $texts[] = $text;
    }

    if ( $differ ) {
        /* translators: %s: a list of choices. */
        $notes[] = sprintf( __( 'choices whose value is not their text, imported by text: %s', 'rocinante' ), implode( ', ', $differ ) );
    }
    if ( $commas ) {
        /* translators: %s: a list of values. */
        $notes[] = sprintf( __( 'values with a comma, which are not kept: %s', 'rocinante' ), implode( ', ', $commas ) );
    }
    if ( $twice ) {
        /* translators: %s: a list of choices. */
        $notes[] = sprintf( __( 'imported once, because the text is there twice: %s', 'rocinante' ), implode( ', ', $twice ) );
    }
    if ( $default ) {
        /* translators: %s: a list of choices. */
        $notes[] = sprintf( __( 'no longer chosen in advance: %s', 'rocinante' ), implode( ', ', $default ) );
    }
    if ( $other ) {
        $notes[] = __( 'the "Other" choice with a text box is not imported: add an option, or a text field', 'rocinante' );
    }
    $limit = roci_gf_text( $field, 'choiceLimit' );
    if ( 'checkbox' === $type && ! in_array( $limit, array( '', 'unlimited' ), true ) ) {
        $notes[] = __( 'its limit on how many can be ticked is not kept', 'rocinante' );
    }

    return array( $texts, $commas || $twice || $default || $other || ( 'checkbox' === $type && ! in_array( $limit, array( '', 'unlimited' ), true ) ), $places );
}

/**
 * roci_gf_map_name()
 *
 * (internal) A Name field: its visible first and last name, each a field of ours. One
 * field with the full name when it has no parts, or only one of the two.
 *
 * @param  array    $field
 * @param  string   $label
 * @param  string[] $notes By reference.
 * @param  bool     $check By reference.
 * @return array[] Part ('3', '6' or '') => our field, without its id.
 */
function roci_gf_map_name( $field, $label, &$notes, &$check ) {
    $parts = array();
    $lost  = array();

    foreach ( isset( $field['inputs'] ) && is_array( $field['inputs'] ) ? $field['inputs'] : array() as $input ) {
        $part = substr( (string) strrchr( roci_gf_text( $input, 'id' ), '.' ), 1 );
        if ( roci_gf_on( $input, 'isHidden' ) ) {
            continue;
        }
        if ( '3' === $part || '6' === $part ) {
            $own            = roci_gf_line( roci_gf_text( $input, 'customLabel' ) );
            $parts[ $part ] = '' !== $own ? $own : ( '3' === $part ? __( 'First name', 'rocinante' ) : __( 'Last name', 'rocinante' ) );
        } else {
            $own    = roci_gf_line( roci_gf_text( $input, 'customLabel' ) );
            $lost[] = '"' . ( '' !== $own ? $own : roci_gf_line( roci_gf_text( $input, 'label' ) ) ) . '"';
        }
    }

    if ( $lost ) {
        $check = true;
        /* translators: %s: parts of a name, e.g. "Prefix". */
        $notes[] = sprintf( __( 'only first and last name are imported, not %s', 'rocinante' ), implode( ', ', $lost ) );
    }

    if ( count( $parts ) < 2 ) {
        return array( (string) key( $parts ) => array( 'type' => 'text', 'label' => $label, 'role' => 'name' ) );
    }

    return array(
        '3' => array( 'type' => 'text', 'label' => $parts['3'], 'role' => 'first_name', 'width' => 'half' ),
        '6' => array( 'type' => 'text', 'label' => $parts['6'], 'role' => 'last_name', 'width' => 'half' ),
    );
}

/**
 * roci_gf_map_fields()
 *
 * (internal) Every field of a form.
 *
 * @param  array              $gf
 * @param  array<int, string> $labels By reference: field id => label.
 * @return array{fields: array[], ids: array, rows: array[]} ids: Gravity Forms field
 *         id => part ('' for the whole) => our field id.
 */
function roci_gf_map_fields( $gf, &$labels ) {
    $simple = array( 'text' => 'text', 'textarea' => 'textarea', 'email' => 'email', 'website' => 'url', 'phone' => 'tel', 'number' => 'number', 'date' => 'date', 'select' => 'select', 'radio' => 'radio', 'checkbox' => 'checkbox' );
    $kinds  = array(
        'fileupload'  => __( 'file upload', 'rocinante' ),
        'page'        => __( 'page break', 'rocinante' ),
        'section'     => __( 'section heading', 'rocinante' ),
        'html'        => __( 'HTML block', 'rocinante' ),
        'captcha'     => __( 'captcha', 'rocinante' ),
        'multiselect' => __( 'multi-select list', 'rocinante' ),
    );
    $fields = array();
    $ids    = array();
    $rows   = array();
    $taken  = array();
    $roles  = array();
    $labels = array();
    $asked  = array(); // 1.1.0: what a rule can look at, roci_gf_map_rule().
    $gf_all = isset( $gf['fields'] ) && is_array( $gf['fields'] ) ? $gf['fields'] : array();

    foreach ( $gf_all as $field ) {
        $label = roci_gf_line( roci_gf_text( $field, 'label' ) );
        $label = '' !== $label ? $label : roci_gf_line( roci_gf_text( $field, 'adminLabel' ) );
        /* translators: %s: a field's number. */
        $labels[ (int) roci_gf_text( $field, 'id' ) ] = '' !== $label ? $label : sprintf( __( 'Field %s', 'rocinante' ), roci_gf_text( $field, 'id' ) );
    }

    foreach ( $gf_all as $field ) {
        $gf_id  = (int) roci_gf_text( $field, 'id' );
        $gf_typ = strtolower( roci_gf_text( $field, 'type' ) );
        $label  = $labels[ $gf_id ];
        $value  = roci_gf_text( $field, 'defaultValue' );
        $notes  = array();
        $check  = false;
        $extra  = array();
        $parts  = array();
        $places = array();
        $logic  = isset( $field['conditionalLogic'] ) ? $field['conditionalLogic'] : null;
        $logic  = roci_gf_has_logic( $logic ) ? $logic : null;
        /* translators: 1: a field's number, 2: its label, 3: its type in Gravity Forms. */
        $from   = sprintf( __( 'Field %1$d "%2$s" (%3$s)', 'rocinante' ), $gf_id, $label, $gf_typ );
        $unseen = roci_gf_on( $field, 'adminOnly' ) || in_array( roci_gf_text( $field, 'visibility' ), array( 'administrative', 'hidden' ), true );

        // The page it was sent from: a Hidden field, or one that visitors never see.
        if ( 'hidden' === $gf_typ || $unseen ) {
            $source = preg_match( '/\{embed_post:post_title\}/', $value ) ? 'page_title' : ( false !== strpos( $value, '{embed_url}' ) ? 'page_url' : '' );
            if ( '' === $source ) {
                $rows[] = roci_gf_row( 'skip', $from, '', array(
                    'hidden' === $gf_typ ? __( 'a hidden field is imported only when it holds the page\'s title or address', 'rocinante' ) : __( 'visitors don\'t see this field', 'rocinante' ),
                    /* translators: %s: a value. */
                    '' !== $value ? sprintf( __( 'its value: %s', 'rocinante' ), roci_gf_excerpt( $value ) ) : '',
                ) );
                continue;
            }
            if ( ! preg_match( '/\A\{[^{}]+\}\z/', $value ) ) {
                $check = true;
                /* translators: %s: a value. */
                $notes[] = sprintf( __( 'the rest of its value is not kept: %s', 'rocinante' ), roci_gf_excerpt( $value ) );
            }
            $parts['']  = array( 'type' => 'hidden', 'label' => $label, 'source' => $source );
        } else {
            // Multiple Choice and Image Choice are radio buttons or tick boxes inside.
            $type = $gf_typ;
            if ( in_array( $gf_typ, array( 'multi_choice', 'image_choice' ), true ) ) {
                $inner = roci_gf_text( $field, 'inputType' );
                $type  = in_array( $inner, array( 'radio', 'checkbox' ), true ) ? $inner : ( ! empty( $field['inputs'] ) ? 'checkbox' : 'radio' );
                if ( 'image_choice' === $gf_typ ) {
                    $check   = true;
                    $notes[] = __( 'the choices\' pictures are not kept', 'rocinante' );
                }
            }

            $why = '';
            if ( roci_gf_on( $field, 'enableCalculation' ) ) {
                $why = __( 'calculations are not supported', 'rocinante' );
            } elseif ( roci_gf_on( $field, 'enablePasswordInput' ) ) {
                $why = __( 'password fields are not supported', 'rocinante' );
            } elseif ( ! isset( $simple[ $type ] ) && ! in_array( $type, array( 'name', 'consent' ), true ) ) {
                /* translators: %s: a type of field. */
                $why = sprintf( __( 'not supported: %s', 'rocinante' ), isset( $kinds[ $type ] ) ? $kinds[ $type ] : $type );
            } elseif ( isset( $simple[ $type ] ) && in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ) {
                list( $extra['options'], $look, $places ) = roci_gf_map_choices( $field, $type, $notes );
                $check = $check || $look;
                $why   = $extra['options'] ? '' : __( 'it has no choices', 'rocinante' );
            }
            if ( '' !== $why ) {
                if ( $logic ) { // 1.1.0: a section or a page decided about more than itself.
                    $gone = array(
                        /* translators: %s: a rule, e.g. only when "Transport" is "Yes". */
                        'section' => __( 'it was shown %s, with the fields under it; those are always shown now, unless they have a rule of their own', 'rocinante' ),
                        /* translators: %s: a rule, e.g. only when "Transport" is "Yes". */
                        'page'    => __( 'the page after it was shown %s; its fields are always shown now, unless they have a rule of their own', 'rocinante' ),
                    );
                    /* translators: %s: a rule, e.g. only when "Transport" is "Yes". */
                    $notes[] = sprintf( isset( $gone[ $type ] ) ? $gone[ $type ] : __( 'it was shown %s', 'rocinante' ), roci_gf_logic_text( $logic, $labels ) );
                }
                $rows[] = roci_gf_row( 'skip', $from, '', array_merge( array( $why, roci_gf_on( $field, 'isRequired' ) ? __( 'it was required', 'rocinante' ) : '' ), $notes ) );
                continue;
            }

            if ( 'name' === $type ) {
                $parts = roci_gf_map_name( $field, $label, $notes, $check );
            } elseif ( 'consent' === $type ) {
                $box       = roci_gf_line( roci_gf_text( $field, 'checkboxLabel' ) );
                $places    = array( '1' => array( '1' ) );
                $parts[''] = array( 'type' => 'checkbox', 'label' => '' !== $box ? $box : $label );
            } else {
                $parts[''] = array( 'type' => $simple[ $type ], 'label' => $label ) + $extra;
            }

            // What every field shares.
            $rule  = $logic ? roci_gf_map_rule( $logic, $asked ) : array();
            $lost  = $logic && ! $rule;
            $help  = roci_gf_line( roci_gf_text( $field, 'description' ) );
            $width = roci_gf_map_width( $field, $notes );
            $first = true;
            foreach ( $parts as $part => $made ) {
                $parts[ $part ] = $made + array(
                    'required' => roci_gf_on( $field, 'isRequired' ) && ! $lost ? '1' : '',
                    'help'     => $first ? $help : '',
                    'width'    => $width,
                ) + ( $rule ? array( 'show_if' => $rule ) : array() );
                $first = false;
            }
            if ( $rule ) {
                /* translators: %s: a rule, e.g. only when "Transport" is "Yes". */
                $notes[] = sprintf( __( 'still shown %s', 'rocinante' ), roci_gf_logic_text( $logic, $labels ) );
                if ( $asked[ roci_gf_text( $logic['rules'][0], 'fieldId' ) ]['consent'] ) {
                    $check   = true;
                    $notes[] = __( 'that is a consent box: check on a real form that the rule does what it did', 'rocinante' );
                }
            }
            if ( $lost ) {
                $check = true;
                /* translators: %s: a rule, e.g. only when "Transport" is "Yes". */
                $notes[] = sprintf( __( 'was shown %s; it is always shown now, and optional', 'rocinante' ), roci_gf_logic_text( $logic, $labels ) );
            }
            foreach ( array( 'description', 'checkboxLabel' ) as $key ) {
                if ( preg_match( '/<a\b/i', roci_gf_text( $field, $key ) ) ) {
                    $check   = true;
                    $notes[] = __( 'a link in its text is now plain text, without the address', 'rocinante' );
                }
            }

            // Values, placeholders and masks, its own and its parts'.
            $defaults = array( $value );
            $holders  = array( roci_gf_text( $field, 'placeholder' ) );
            foreach ( isset( $field['inputs'] ) && is_array( $field['inputs'] ) ? $field['inputs'] : array() as $input ) {
                if ( ! roci_gf_on( $input, 'isHidden' ) ) {
                    $defaults[] = roci_gf_text( $input, 'defaultValue' );
                    $holders[]  = roci_gf_text( $input, 'placeholder' );
                }
            }
            foreach ( array(
                /* translators: %s: a text. */
                array( $defaults, __( 'its default value is not kept: %s', 'rocinante' ) ),
                /* translators: %s: a text. */
                array( $holders, __( 'its placeholder is not kept (use the help text): %s', 'rocinante' ) ),
            ) as $pair ) {
                $texts = array_filter( $pair[0], 'strlen' );
                if ( $texts ) {
                    $check   = true;
                    $notes[] = sprintf( $pair[1], '"' . implode( '", "', array_map( 'roci_gf_excerpt', $texts ) ) . '"' );
                }
            }
            if ( roci_gf_on( $field, 'inputMask' ) && '' !== roci_gf_text( $field, 'inputMaskValue' ) ) {
                $check = true;
                /* translators: %s: a mask such as 999-999. */
                $notes[] = sprintf( __( 'its input mask is not kept: %s', 'rocinante' ), roci_gf_text( $field, 'inputMaskValue' ) );
            }
            if ( roci_gf_on( $field, 'noDuplicates' ) ) {
                $check   = true;
                $notes[] = __( 'the same answer can be sent twice now', 'rocinante' );
            }

            // By type.
            if ( 'email' === $type && roci_gf_on( $field, 'emailConfirmEnabled' ) ) {
                $notes[] = __( 'the second box to confirm the address is not kept', 'rocinante' );
            }
            if ( in_array( $type, array( 'text', 'textarea' ), true ) && (int) roci_gf_text( $field, 'maxLength' ) > 0 ) {
                $parts['']['maxlength'] = (string) (int) roci_gf_text( $field, 'maxLength' );
            }
            if ( 'number' === $type ) {
                foreach ( array( 'min' => 'rangeMin', 'max' => 'rangeMax' ) as $ours => $theirs ) {
                    $limit = roci_gf_text( $field, $theirs );
                    if ( is_numeric( $limit ) ) {
                        $parts[''][ $ours ] = $limit;
                    } elseif ( '' !== $limit ) {
                        $check = true;
                        /* translators: %s: a limit. */
                        $notes[] = sprintf( __( 'its limit "%s" is not a number we can read', 'rocinante' ), $limit );
                    }
                }
                if ( 'currency' === roci_gf_text( $field, 'numberFormat' ) || preg_match( '/\.\d*[1-9]/', ( isset( $parts['']['min'] ) ? $parts['']['min'] : '' ) . ' ' . ( isset( $parts['']['max'] ) ? $parts['']['max'] : '' ) ) ) {
                    $parts['']['step'] = 'any';
                } else {
                    $notes[] = __( 'it takes whole numbers; set Step to "any" for decimals', 'rocinante' );
                }
            }
            if ( 'date' === $type ) {
                if ( in_array( roci_gf_text( $field, 'dateType' ), array( 'datefield', 'datedropdown' ), true ) ) {
                    $notes[] = __( 'its three boxes are one date field now', 'rocinante' );
                }
                foreach ( $field as $key => $setting ) {
                    if ( ! empty( $setting ) && preg_match( '/limit_?dates|(?:min|max)_?date|date_?(?:min|max)/i', $key ) ) {
                        $check   = true;
                        $notes[] = __( 'its limits on dates are not kept: set Earliest and Latest', 'rocinante' );
                        break;
                    }
                }
            }
        }

        // Roles: the first field of each kind has it.
        foreach ( $parts as $part => $made ) {
            $role = isset( $made['role'] ) ? $made['role'] : ( 'email' === $made['type'] ? 'email' : ( 'url' === $made['type'] ? 'site' : '' ) );
            if ( 'text' === $made['type'] && '' === $role && ! isset( $roles['name'] ) && ! isset( $roles['first_name'] ) && preg_match( '/\A(?:your |full )*name\z/i', $made['label'] ) ) {
                $role    = 'name';
                $notes[] = __( 'taken as the visitor\'s name', 'rocinante' );
            }
            if ( '' !== $role && isset( $roles[ $role ] ) ) {
                $role = '';
            }
            if ( '' !== $role ) {
                $roles[ $role ] = true;
            }

            $id      = roci_form_field_id( $made['label'], $taken );
            $taken[] = $id;
            $ids[ $gf_id ][ (string) $part ] = $id;

            $made['role'] = $role;
            $fields[]     = array( 'id' => $id ) + $made;
        }
        if ( $places ) {
            $asked[ $gf_id ] = array( 'id' => $ids[ $gf_id ][''], 'values' => $places, 'consent' => 'consent' === $type );
        }

        $rows[] = roci_gf_row( $check ? 'check' : 'ok', $from, implode( ' + ', array_map( 'roci_gf_field_text', array_slice( $fields, - count( $parts ) ) ) ), $notes );
    }

    return array( 'fields' => $fields, 'ids' => $ids, 'rows' => $rows );
}

/** (internal) One of our fields in a few words: date "tour_date", required, half. */
function roci_gf_field_text( $field ) {
    $bits = array( $field['type'] . ' "' . $field['id'] . '"' );

    if ( ! empty( $field['required'] ) ) {
        $bits[] = __( 'required', 'rocinante' );
    }
    if ( '' !== $field['role'] ) {
        /* translators: %s: a role such as email. */
        $bits[] = sprintf( __( 'role %s', 'rocinante' ), $field['role'] );
    }
    if ( ! empty( $field['help'] ) ) {
        $bits[] = __( 'help text', 'rocinante' );
    }
    if ( isset( $field['width'] ) && 'full' !== $field['width'] ) {
        $bits[] = $field['width'];
    }
    if ( ! empty( $field['options'] ) ) {
        /* translators: %d: how many options. */
        $bits[] = sprintf( _n( '%d option', '%d options', count( $field['options'] ), 'rocinante' ), count( $field['options'] ) );
    }
    foreach ( array( 'min', 'max', 'step', 'maxlength', 'source' ) as $key ) {
        if ( isset( $field[ $key ] ) && '' !== $field[ $key ] ) {
            $bits[] = $key . ' ' . $field[ $key ];
        }
    }

    return implode( ', ', $bits );
}


// ============================================================
// THE EMAILS AND THE MESSAGE
// ============================================================

/**
 * roci_gf_map_tags()
 *
 * (internal) Merge tags → ours. What has no tag of ours stays as it is, with a note.
 *
 * @param  string   $text
 * @param  string   $for     subject | reply | message (the success message has no tags).
 * @param  array    $made    roci_gf_map_fields().
 * @param  string   $title   The form's name.
 * @param  string[] $notes   By reference.
 * @param  bool     $entries By reference: true when {all_fields} was in it.
 * @return string
 */
function roci_gf_map_tags( $text, $for, $made, $title, &$notes, &$entries = false ) {
    $left  = array();
    $by_id = array();
    foreach ( $made['fields'] as $field ) {
        $by_id[ $field['id'] ] = $field + array( 'source' => '' );
    }

    $text = (string) preg_replace_callback( '/\{([^{}\n]+)\}/', function ( $m ) use ( $for, $made, $by_id, $title, &$left, &$entries ) {
        $tag = trim( $m[1] );

        if ( preg_match( '/\Aall_fields\b/i', $tag ) ) {
            $entries = true;
            return '';
        }
        if ( 'form_title' === $tag ) {
            return 'reply' === $for ? '{form_title}' : $title;
        }
        if ( 'message' !== $for && 'embed_post:post_title' === $tag && in_array( 'page_title', wp_list_pluck( $by_id, 'source' ), true ) ) {
            return '{booked_from}';
        }
        if ( 'message' !== $for && preg_match( '/:(\d+)(?:\.(\d+))?(?::([^:]*))?\z/', $tag, $found ) ) {
            $parts = isset( $made['ids'][ (int) $found[1] ] ) ? $made['ids'][ (int) $found[1] ] : array();
            $part  = isset( $found[2] ) ? $found[2] : '';
            if ( '' !== $part ) {
                $parts = isset( $parts[ $part ] ) ? array( $parts[ $part ] ) : array();
            }
            $usable = array_filter( $parts, function ( $id ) use ( $by_id ) {
                return roci_form_field_in_tags( $by_id[ $id ] );
            } );
            // A modifier asks for something else than the answer (its label, its value).
            if ( $parts && count( $usable ) === count( $parts ) && ( empty( $found[3] ) ) ) {
                return '{field:' . implode( '} {field:', $parts ) . '}';
            }
        }

        $left[ $m[0] ] = $m[0];
        return $m[0];
    }, (string) $text );

    if ( $left ) {
        /* translators: %s: tags such as {ip}. */
        $notes[] = sprintf( __( 'tags we don\'t have, left as plain text, so change or remove them: %s', 'rocinante' ), implode( ' ', $left ) );
    }
    if ( preg_match( '/\[gravityforms?\b/i', $text ) ) {
        $notes[] = __( 'a Gravity Forms shortcode was left as plain text: change or remove it', 'rocinante' );
    }

    return trim( (string) preg_replace( '/\n{3,}/', "\n\n", $text ) );
}

/**
 * roci_gf_map_addresses()
 *
 * (internal) The fixed addresses of a To, Cc or Bcc.
 *
 * @param  string   $list
 * @param  string   $what  "To", "Cc", "Bcc".
 * @param  string[] $notes By reference.
 * @return string "a@…, b@…", or ''.
 */
function roci_gf_map_addresses( $list, $what, &$notes ) {
    $bad  = array();
    $good = roci_forms_address_list( str_replace( ';', ',', $list ), $bad );

    foreach ( $bad as $item ) {
        $notes[] = '{admin_email}' === $item
            /* translators: %s: To, Cc or Bcc. */
            ? sprintf( __( '%s used {admin_email}, WordPress\'s own address. It is left out: an empty "Send to" uses the address in Theme Settings → Mail', 'rocinante' ), $what )
            /* translators: 1: To, Cc or Bcc, 2: what stood there. */
            : sprintf( __( '%1$s: "%2$s" is not a fixed address, so it is left out', 'rocinante' ), $what, $item );
    }

    return implode( ', ', $good );
}

/** (internal) Whether a notification goes to the visitor. */
function roci_gf_to_visitor( $notification, $gf ) {
    $emails = array();
    foreach ( isset( $gf['fields'] ) && is_array( $gf['fields'] ) ? $gf['fields'] : array() as $field ) {
        if ( 'email' === roci_gf_text( $field, 'type' ) ) {
            $emails[] = (int) roci_gf_text( $field, 'id' );
        }
    }

    $to = roci_gf_text( $notification, 'to' );
    if ( 'field' === roci_gf_text( $notification, 'toType' ) ) {
        return true;
    }

    return (bool) preg_match( '/\A\{[^{}]*:(\d+)\}\z/', $to, $found ) && in_array( (int) $found[1], $emails, true );
}

/**
 * roci_gf_map_emails()
 *
 * (internal) The notifications: the first to the business, and the first to the
 * visitor; one without a condition comes before one that has it.
 *
 * @param  array $gf
 * @param  array $made   roci_gf_map_fields().
 * @param  array $labels
 * @param  array $def    By reference: the definition.
 * @return array[] Rows.
 */
function roci_gf_map_emails( $gf, $made, $labels, &$def ) {
    $rows   = array();
    $chosen = array();
    $list   = array_values( array_filter( isset( $gf['notifications'] ) && is_array( $gf['notifications'] ) ? $gf['notifications'] : array(), 'is_array' ) );

    foreach ( array( false, true ) as $with_rule ) {
        foreach ( $list as $i => $n ) {
            $event = roci_gf_text( $n, 'event' );
            $off   = isset( $n['isActive'] ) && ! roci_gf_on( $n, 'isActive' );
            if ( ! $off && in_array( $event, array( '', 'form_submission' ), true ) && $with_rule === roci_gf_has_logic( isset( $n['conditionalLogic'] ) ? $n['conditionalLogic'] : null ) ) {
                $chosen += array( roci_gf_to_visitor( $n, $gf ) ? 'visitor' : 'business' => $i );
            }
        }
    }

    foreach ( $list as $i => $n ) {
        $name  = roci_gf_line( roci_gf_text( $n, 'name' ) );
        /* translators: %s: a notification's name. */
        $from  = sprintf( __( 'Email "%s"', 'rocinante' ), '' !== $name ? $name : $i + 1 );
        $event = roci_gf_text( $n, 'event' );
        $rule  = roci_gf_has_logic( isset( $n['conditionalLogic'] ) ? $n['conditionalLogic'] : null );
        $rule  = $rule ? roci_gf_logic_text( $n['conditionalLogic'], $labels ) : '';
        $notes = array();
        $which = array_search( $i, $chosen, true );

        if ( false === $which ) {
            if ( isset( $n['isActive'] ) && ! roci_gf_on( $n, 'isActive' ) ) {
                $rows[] = roci_gf_row( 'skip', $from, '', array( __( 'switched off in Gravity Forms', 'rocinante' ) ) );
            } elseif ( ! in_array( $event, array( '', 'form_submission' ), true ) ) {
                /* translators: %s: an event such as form_saved. */
                $rows[] = roci_gf_row( 'skip', $from, '', array( sprintf( __( 'sent at another moment (%s), which we don\'t have', 'rocinante' ), $event ) ) );
            } else {
                $to     = roci_gf_to_visitor( $n, $gf );
                $rows[] = roci_gf_row( 'check', $from, '', array(
                    $to ? __( 'an extra email to the visitor, not imported: a form sends one auto-reply, and can choose its text by an answer (Other replies)', 'rocinante' ) : __( 'an extra email to the business, not imported: a form sends one, so add its address to Send to or Cc if it is needed', 'rocinante' ),
                    /* translators: %s: addresses. */
                    ! $to && '' !== roci_gf_text( $n, 'to' ) ? sprintf( __( 'it goes to: %s', 'rocinante' ), roci_gf_text( $n, 'to' ) ) : '',
                    /* translators: %s: a rule. */
                    '' !== $rule ? sprintf( __( 'sent %s', 'rocinante' ), $rule ) : '',
                ) );
            }
            continue;
        }

        $visitor = 'visitor' === $which;
        $check   = false;
        $entries = false;
        $html    = false;
        $body    = roci_gf_plain( isset( $n['message'] ) && is_scalar( $n['message'] ) ? $n['message'] : '', $html );
        $subject = roci_gf_map_tags( roci_gf_line( roci_gf_text( $n, 'subject' ) ), $visitor ? 'reply' : 'subject', $made, $def['label'], $notes );

        if ( $visitor ) {
            $body = roci_gf_map_tags( $body, 'reply', $made, $def['label'], $notes, $entries );

            $def['autoreply_subject'] = $subject;
            $def['autoreply_body']    = $body;
            $def['autoreply_entries'] = $entries;
            $def['autoreply_enabled'] = '' !== $subject && '' !== $body && '' === $rule;
            /* translators: %s: an email subject. */
            $to = sprintf( __( 'the auto-reply, subject "%s"', 'rocinante' ), $subject );

            if ( $entries ) {
                $to .= ', ' . __( 'with the visitor\'s answers under the text, instead of {all_fields}', 'rocinante' );
            }
            if ( $entries && in_array( 'page_title', array_column( $made['fields'], 'source' ), true ) ) {
                $notes[] = __( 'the title of the page is not in that list: tick "Include the title of the page it was sent from" if it should be', 'rocinante' );
            }
            if ( $html ) {
                $notes[] = __( 'the HTML message is plain text now: read it once', 'rocinante' );
            }
            if ( '' !== $rule ) {
                /* translators: %s: a rule. */
                $notes[] = sprintf( __( 'was sent %s; it is switched off until you decide', 'rocinante' ), $rule );
            } elseif ( ! $def['autoreply_enabled'] ) {
                $notes[] = __( 'switched off, because it needs a subject and a text of its own', 'rocinante' );
            }
            $check = (bool) $notes;
        } else {
            // The business email has a subject only: it lists every answer itself.
            $def['subject'] = $subject;

            if ( 'routing' === roci_gf_text( $n, 'toType' ) ) {
                $routes = array();
                foreach ( isset( $n['routing'] ) && is_array( $n['routing'] ) ? $n['routing'] : array() as $route ) {
                    $routes[] = roci_gf_text( $route, 'email' ) . ' ' . roci_gf_logic_text( array( 'logicType' => 'all', 'rules' => array( $route ) ), $labels );
                }
                /* translators: %s: addresses with their rules. */
                $notes[] = sprintf( __( 'the address depended on an answer, so "Send to" is empty and the site\'s own address is used: %s', 'rocinante' ), implode( '; ', $routes ) );
            } else {
                $def['recipient'] = roci_gf_map_addresses( roci_gf_text( $n, 'to' ), __( 'To', 'rocinante' ), $notes );
            }
            $def['cc']  = roci_gf_map_addresses( roci_gf_text( $n, 'cc' ), __( 'Cc', 'rocinante' ), $notes );
            $def['bcc'] = roci_gf_map_addresses( roci_gf_text( $n, 'bcc' ), __( 'Bcc', 'rocinante' ), $notes );

            $to = __( 'the email you get', 'rocinante' );
            foreach ( array( 'recipient' => __( 'to', 'rocinante' ), 'cc' => __( 'cc', 'rocinante' ), 'bcc' => __( 'bcc', 'rocinante' ) ) as $key => $word ) {
                $to .= '' !== $def[ $key ] ? ', ' . $word . ' ' . $def[ $key ] : '';
            }
            /* translators: %s: an email subject. */
            $to .= ', ' . sprintf( __( 'subject "%s"', 'rocinante' ), $subject );

            $rest = trim( (string) preg_replace( '/\{all_fields[^{}]*\}/i', '', $body ) );
            if ( '' !== $rest ) {
                /* translators: %s: the start of a text. */
                $notes[] = sprintf( __( 'its own text is not kept, because this email always lists every answer and has no other text: "%s"', 'rocinante' ), roci_gf_excerpt( $rest, 300 ) );
            }
            if ( '' !== $rule ) {
                /* translators: %s: a rule. */
                $notes[] = sprintf( __( 'was sent %s; it is always sent now', 'rocinante' ), $rule );
            }
            $check = (bool) $notes;
        }

        // Our own From and Reply-To rules apply.
        $sender = array();
        if ( ! in_array( roci_gf_text( $n, 'from' ), array( '', '{admin_email}' ), true ) ) {
            $sender[] = 'From ' . roci_gf_text( $n, 'from' );
        }
        if ( '' !== roci_gf_text( $n, 'fromName' ) ) {
            $sender[] = 'From name ' . roci_gf_text( $n, 'fromName' );
        }
        $reply = roci_gf_text( $n, 'replyTo' );
        if ( '' !== $reply && ( $visitor || ! roci_gf_to_visitor( array( 'to' => $reply ), $gf ) ) ) {
            $sender[] = 'Reply-To ' . $reply;
        }
        if ( $sender ) {
            $check = true;
            /* translators: %s: sender settings. */
            $notes[] = sprintf( __( 'not kept, the site\'s own sender rules apply: %s', 'rocinante' ), implode( ', ', $sender ) );
        }
        if ( roci_gf_on( $n, 'enableAttachments' ) ) {
            $check   = true;
            $notes[] = __( 'attachments are not supported', 'rocinante' );
        }

        $rows[] = roci_gf_row( $check ? 'check' : 'ok', $from, $to, $notes );
    }

    if ( ! isset( $chosen['business'] ) ) {
        $rows[] = roci_gf_row( 'check', __( 'No email to the business', 'rocinante' ), __( 'the email you get, to the address in Theme Settings → Mail', 'rocinante' ), array( __( 'our forms always send one', 'rocinante' ) ) );
    }

    return $rows;
}

/**
 * roci_gf_map_confirmations()
 *
 * (internal) The default confirmation's text → the message after sending.
 *
 * @param  array $gf
 * @param  array $made
 * @param  array $labels
 * @param  array $def    By reference.
 * @return array[] Rows.
 */
function roci_gf_map_confirmations( $gf, $made, $labels, &$def ) {
    $rows = array();
    $list = array_values( array_filter( isset( $gf['confirmations'] ) && is_array( $gf['confirmations'] ) ? $gf['confirmations'] : array(), 'is_array' ) );
    if ( ! $list && isset( $gf['confirmation'] ) && is_array( $gf['confirmation'] ) ) {
        $list = array( $gf['confirmation'] );
    }

    $main = null;
    foreach ( $list as $i => $c ) {
        if ( null === $main || roci_gf_on( $c, 'isDefault' ) ) {
            $main = $i;
        }
    }

    foreach ( $list as $i => $c ) {
        $name  = roci_gf_line( roci_gf_text( $c, 'name' ) );
        /* translators: %s: a confirmation's name. */
        $from  = sprintf( __( 'Confirmation "%s"', 'rocinante' ), '' !== $name ? $name : $i + 1 );
        $type  = roci_gf_text( $c, 'type' );
        $notes = array();

        if ( $i !== $main ) {
            $rule   = roci_gf_has_logic( isset( $c['conditionalLogic'] ) ? $c['conditionalLogic'] : null ) ? roci_gf_logic_text( $c['conditionalLogic'], $labels ) : '';
            $rows[] = roci_gf_row( 'check', $from, '', array(
                __( 'an extra confirmation, not imported: a reply variant can have a message of its own', 'rocinante' ),
                /* translators: %s: a rule. */
                '' !== $rule ? sprintf( __( 'shown %s', 'rocinante' ), $rule ) : '',
            ) );
            continue;
        }
        if ( ! in_array( $type, array( '', 'message' ), true ) ) {
            /* translators: %s: page or redirect. */
            $rows[] = roci_gf_row( 'check', $from, __( 'our short thank-you', 'rocinante' ), array( sprintf( __( 'it opened another page (%s), which we don\'t do: the visitor stays on the page', 'rocinante' ), 'page' === $type ? 'page ' . roci_gf_text( $c, 'pageId' ) : roci_gf_text( $c, 'url' ) ) ) );
            continue;
        }

        $html    = false;
        $entries = false;
        $text    = roci_gf_plain( isset( $c['message'] ) && is_scalar( $c['message'] ) ? $c['message'] : '', $html );
        $def['success_message'] = roci_gf_map_tags( $text, 'message', $made, $def['label'], $notes, $entries );
        if ( $entries ) {
            $notes[] = __( 'the visitor\'s answers are not listed in it', 'rocinante' );
        }
        if ( preg_match( '/<(?:a|img|iframe|script)\b/i', roci_gf_text( $c, 'message' ) ) ) {
            $notes[] = __( 'its links, pictures or scripts are plain text now, or gone', 'rocinante' );
        }
        /* translators: %s: the start of a text. */
        $rows[] = roci_gf_row( $notes ? 'check' : 'ok', $from, sprintf( __( 'the message after sending: "%s"', 'rocinante' ), roci_gf_excerpt( $def['success_message'] ) ), $notes );
    }

    return $rows;
}

/** (internal) The form's own settings that we do not have. */
function roci_gf_map_settings( $gf, $labels ) {
    $rows = array();
    $add  = function ( $state, $from, $note ) use ( &$rows ) {
        $rows[] = roci_gf_row( $state, $from, '', array( $note ) );
    };

    if ( isset( $gf['is_active'] ) && ! roci_gf_on( $gf, 'is_active' ) ) {
        $add( 'check', __( 'Switched off in Gravity Forms', 'rocinante' ), __( 'it is imported all the same', 'rocinante' ) );
    }
    if ( roci_gf_on( $gf, 'is_trash' ) ) {
        $add( 'check', __( 'In Gravity Forms\' trash', 'rocinante' ), __( 'it is imported all the same', 'rocinante' ) );
    }
    if ( '' !== roci_gf_line( roci_gf_text( $gf, 'description' ) ) ) {
        /* translators: %s: the start of a text. */
        $add( 'check', __( 'Form description', 'rocinante' ), sprintf( __( 'not imported, so put it on the page if it is shown there: "%s"', 'rocinante' ), roci_gf_excerpt( roci_gf_text( $gf, 'description' ) ) ) );
    }
    if ( isset( $gf['button']['conditionalLogic'] ) && roci_gf_has_logic( $gf['button']['conditionalLogic'] ) ) {
        /* translators: %s: a rule. */
        $add( 'check', __( 'Send button', 'rocinante' ), sprintf( __( 'was shown %s; it is always shown now', 'rocinante' ), roci_gf_logic_text( $gf['button']['conditionalLogic'], $labels ) ) );
    }
    foreach ( array(
        'scheduleForm' => __( 'Schedule', 'rocinante' ),
        'limitEntries' => __( 'Limit on entries', 'rocinante' ),
        'requireLogin' => __( 'Login required', 'rocinante' ),
    ) as $key => $from ) {
        if ( roci_gf_on( $gf, $key ) ) {
            $add( 'skip', $from, __( 'not supported', 'rocinante' ) );
        }
    }
    if ( isset( $gf['save'] ) && roci_gf_on( $gf['save'], 'enabled' ) ) {
        $add( 'skip', __( 'Save and Continue', 'rocinante' ), __( 'not supported', 'rocinante' ) );
    }
    foreach ( roci_gf_addons( (int) $gf['id'] ) as $slug ) {
        /* translators: %s: an add-on's name. */
        $add( 'skip', sprintf( __( 'Add-on: %s', 'rocinante' ), $slug ), __( 'not imported; its settings were not read', 'rocinante' ) );
    }

    return $rows;
}


// ============================================================
// ONE FORM, START TO END
// ============================================================

/**
 * roci_gf_map()
 *
 * One Gravity Forms form as a definition of ours, and its report. Writes nothing.
 *
 * @param  array    $gf       One of roci_gf_forms().
 * @param  string[] $reserved Ids already given in this run.
 * @return array{definition: array, rows: array[]} definition: array() when no field
 *         can be imported.
 */
function roci_gf_map( $gf, $reserved = array() ) {
    $labels = array();
    $title  = roci_gf_line( roci_gf_text( $gf, 'title' ) );
    $def    = array_fill_keys( array_merge( roci_form_model_keys( 'line' ), roci_form_model_keys( 'text' ) ), '' );
    /* translators: %d: a form's number. */
    $def['label'] = '' !== $title ? $title : sprintf( __( 'Form %d', 'rocinante' ), $gf['id'] );
    $made         = roci_gf_map_fields( $gf, $labels );

    $button              = isset( $gf['button'] ) && is_array( $gf['button'] ) ? $gf['button'] : array();
    $def['submit_label'] = in_array( roci_gf_text( $button, 'type' ), array( '', 'text' ), true ) ? roci_gf_line( roci_gf_text( $button, 'text' ) ) : '';

    $rows = array_merge( $made['rows'], roci_gf_map_emails( $gf, $made, $labels, $def ), roci_gf_map_confirmations( $gf, $made, $labels, $def ), roci_gf_map_settings( $gf, $labels ) );

    if ( ! $made['fields'] ) {
        return array( 'definition' => array(), 'rows' => $rows );
    }

    $def['fields'] = $made['fields'];
    $def['id']     = roci_form_free_id( $def['label'] );
    for ( $base = $def['id'], $n = 2; in_array( $def['id'], $reserved, true ); $n++ ) {
        $def['id'] = roci_form_free_id( substr( $base, 0, 34 ) . '-' . $n );
    }

    // The editor's own rules make the option names and have the last word.
    $result = roci_form_validate( roci_form_model( $def ) );
    foreach ( $result['errors'] as $error ) {
        $rows[] = roci_gf_row( 'check', __( 'To fix before it can be published', 'rocinante' ), '', array( $error['text'] ) );
    }
    foreach ( $result['warnings'] as $warning ) {
        if ( $def['autoreply_subject'] === '' || false === strpos( $warning, __( 'switched off', 'rocinante' ) ) ) {
            $rows[] = roci_gf_row( 'check', __( 'Good to know', 'rocinante' ), '', array( $warning ) );
        }
    }

    return array( 'definition' => $result['definition'], 'rows' => $rows );
}

/**
 * roci_gf_imported()
 *
 * The form that came from a Gravity Forms form, the newest one, the trash included.
 *
 * @param  int $gf_id
 * @return int Post ID, or 0.
 */
function roci_gf_imported( $gf_id ) {
    $found = 0;

    foreach ( roci_forms_admin_posts() as $post ) {
        if ( (int) get_post_meta( $post->ID, ROCI_FORM_GF_META, true ) === (int) $gf_id && roci_form_definition( $post->ID ) ) {
            $found = (int) $post->ID;
        }
    }

    return $found;
}

/**
 * roci_gf_import()
 *
 * One form, or its dry run.
 *
 * @param  array $gf   One of roci_gf_forms().
 * @param  array $args dry (default true), force: a new draft although one is here,
 *                     reserved: ids already given in this run.
 * @return array gf_id, title, result ('dry' | 'made' | 'already' | 'empty' | 'denied' |
 *               'failed'), id (our form's), post_id, rows, popups.
 */
function roci_gf_import( $gf, $args = array() ) {
    $args += array( 'dry' => true, 'force' => false, 'reserved' => array() );
    $gf_id = (int) $gf['id'];
    $out   = array( 'gf_id' => $gf_id, 'title' => roci_gf_line( roci_gf_text( $gf, 'title' ) ), 'result' => 'dry', 'id' => '', 'post_id' => 0, 'rows' => array(), 'popups' => array() );
    $here  = $args['force'] ? 0 : roci_gf_imported( $gf_id );

    if ( $here ) {
        return array( 'result' => 'already', 'id' => roci_form_definition( $here )['id'], 'post_id' => $here ) + $out;
    }

    $map           = roci_gf_map( $gf, $args['reserved'] );
    $popups        = roci_gf_popups();
    $out['rows']   = $map['rows'];
    $out['popups'] = isset( $popups[ $gf_id ] ) ? $popups[ $gf_id ] : array();

    if ( ! $map['definition'] ) {
        return array( 'result' => 'empty' ) + $out;
    }
    $out['id'] = $map['definition']['id'];

    if ( $args['dry'] ) {
        return $out;
    }
    if ( ! get_current_user_id() || ! roci_forms_can_edit() ) {
        return array( 'result' => 'denied' ) + $out;
    }

    $post_id = roci_form_save( 0, $map['definition'], 'draft' );
    if ( ! $post_id ) {
        return array( 'result' => 'failed' ) + $out;
    }
    update_post_meta( $post_id, ROCI_FORM_GF_META, $gf_id );

    return array( 'result' => 'made', 'post_id' => $post_id ) + $out;
}

/**
 * roci_gf_result_text()
 *
 * What happened to one form, in a sentence.
 *
 * @param  array $report roci_gf_import().
 * @return string
 */
function roci_gf_result_text( $report ) {
    $texts = array(
        /* translators: %s: our form's id. */
        'dry'     => __( 'Would become the draft "%s".', 'rocinante' ),
        /* translators: %s: our form's id. */
        'made'    => __( 'Imported as the draft "%s".', 'rocinante' ),
        /* translators: %s: our form's id. */
        'already' => __( 'already imported as %s', 'rocinante' ),
        'empty'   => __( 'Not imported: it has no field we can use.', 'rocinante' ),
        'denied'  => __( 'Not imported: this user may not edit forms.', 'rocinante' ),
        'failed'  => __( 'Not imported: WordPress could not save it.', 'rocinante' ),
    );
    $text  = sprintf( $texts[ $report['result'] ], $report['id'] );

    return 'already' === $report['result'] && 'trash' === get_post_status( $report['post_id'] ) ? $text . ' ' . __( '(in the trash)', 'rocinante' ) : $text;
}

/** (internal) The states of a row, as words. */
function roci_gf_states() {
    return array(
        'ok'    => __( 'Imported', 'rocinante' ),
        'check' => __( 'Check', 'rocinante' ),
        'skip'  => __( 'Left out', 'rocinante' ),
    );
}

/** (internal) The report's last line. */
function roci_gf_closing_line() {
    return __( 'Akismet add-on: not imported', 'rocinante' );
}
