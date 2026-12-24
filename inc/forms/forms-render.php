<?php
/**
 * Forms — rendering: [roci_form id="…"] and the form part's args
 *
 * The shortcode (registered on init, only when roci-forms is on) renders
 * template-parts/form.php — the markup lives in that PART, so a child that
 * needs different structure overrides the part, never this file. The part
 * receives everything it prints in $args (see roci_render_form()).
 *
 * THE THREE STATES:
 *   'form'  the empty form (GET) — identical for every visitor, so cacheable
 *   'error' the form re-filled with the visitor's values and the errors —
 *           only ever in the POST response (forms-handler.php), never cached
 *   'sent'  the success message — GET ?roci_sent={form id}, after the
 *           handler's 303 redirect; no personal data
 *
 * Classes: roci_form_classes( $classes, $form_id ), slot-based like the
 * parent's search form — 'form', 'submit', 'success'. A dropped slot gets
 * its default back; every class goes through sanitize_html_class().
 *
 * With JavaScript the 'error' and 'sent' states are drawn in place by
 * forms.js from the background submit's JSON (8.0.1, forms-rest.php), using
 * the same classes, ids and strings as the part.
 *
 * 1.1.0 (8.0.1) — roci_form_errors_title(), the summary heading shared with
 * the REST response.
 *
 * 1.2.0 (8.2.0) — the 'sent' state shows a matched auto-reply variant's
 * success_message (?roci_v={index}, set by the handler's redirect).
 *
 * 1.3.0 (8.14.0) — the part's 'antibot' and 'provider' args: the active
 * anti-bot provider's markup (inc/forms/antibot/).
 *
 * 1.4.0 (8.24.0) — the copy layer: roci_form_strings() and its one filter,
 * roci_form_strings (every string the part, the handler, the REST reply and
 * forms.js print); roci_form_select_error() (the "?" rule),
 * roci_form_summary_line() / _lines() ("{Label}: {message}"),
 * roci_form_has_optional() (the intro line's condition).
 *
 * 1.4.1 (8.24.1) — roci_form_summary_line() adds no colon after a label that
 * already ends in ? ! . or : (new string summary_line_punct).
 *
 * 1.5.0 (8.33.0) — the new field types: their messages in roci_form_strings(),
 * roci_form_display_value() (a stored value as people read it),
 * roci_form_date_limit() and roci_form_format_date(), roci_form_has_columns().
 * A hidden field never counts as an optional one.
 *
 * 1.6.0 (8.34.0) — THE SAME FORM TWICE ON A PAGE. Each copy has its own root id
 * and answers only for itself: roci_form_copy(). The first copy in the page
 * keeps roci-form-{id} and prints exactly as before; the next are
 * roci-form-{id}--2, --3 …; one in a popup is roci-form-{id}--popup-{slug}.
 * Any but the first posts its name (roci_form_at), which comes back with the
 * errors, or as ?roci_at= with the success.
 *
 * 1.6.1 (8.34.1) — ?roci_sent= and the rest count on a GET only
 * (roci_forms_sent_query()): a POST answers for its own send, never for an
 * earlier one whose result was still in the address.
 *
 * 1.7.0 (8.35.0) — the string entries_title: the heading of the entries in the
 * customer email.
 *
 * 1.8.0 (8.37.0) — the strings unavailable, not_sent_title and preview, for a
 * send that has no form to go to.
 *
 * 1.9.0 (8.38.0) — roci_form_display_value() gives a stored submission's own text.
 *
 * 1.10.0 (8.39.0) — the strings of a field with a rule (show_if): its note without
 * JavaScript, and what a screen reader hears when it appears or goes. The part prints
 * them on such a form only; they are not in rociForms.
 *
 * File:    inc/forms/forms-render.php
 * Version: 1.10.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/**
 * roci_forms_register_shortcode()
 *
 * [roci_form id="…"] — only when the child opted in.
 */
function roci_forms_register_shortcode() {
    if ( roci_forms_enabled() ) {
        add_shortcode( 'roci_form', 'roci_form_shortcode' );
    }
}
add_action( 'init', 'roci_forms_register_shortcode' );

/**
 * roci_form_shortcode()
 *
 * @param  array|string $atts id — a form made in wp-admin or in code.
 * @return string
 */
function roci_form_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'id' => '' ), $atts, 'roci_form' );

    return roci_render_form( $atts['id'] );
}

/**
 * roci_forms_request_state()
 *
 * (internal) The POST result for this request, kept between the handler
 * (template_redirect) and the render (the shortcode, later in the same
 * request). Set by the handler on a failed submission only.
 *
 * @param  array|null $set array( 'form' => id, 'values' => …, 'errors' => … ) to store.
 * @return array|null
 */
function roci_forms_request_state( $set = null ) {
    static $state = null;

    if ( null !== $set ) {
        $state = $set;
    }

    return $state;
}

/**
 * roci_forms_sent_query()
 *
 * (1.6.1, internal) The form a success address names (?roci_sent=), or ''.
 * Always '' on a POST.
 *
 * @return string
 */
function roci_forms_sent_query() {
    if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
        return '';
    }

    return isset( $_GET['roci_sent'] ) && is_string( $_GET['roci_sent'] ) ? sanitize_key( wp_unslash( $_GET['roci_sent'] ) ) : '';
}

/**
 * roci_forms_request_at()
 *
 * (1.6.0, internal) Which copy of a form this request answers: '' (the page's
 * first, or no answer at all), '2', '3' … or 'popup-{slug}'.
 *
 * @return string
 */
function roci_forms_request_at() {
    $posted = roci_forms_request_state();

    if ( is_array( $posted ) ) {
        return isset( $posted['at'] ) ? (string) $posted['at'] : '';
    }

    return '' !== roci_forms_sent_query() && isset( $_GET['roci_at'] ) && is_string( $_GET['roci_at'] ) ? sanitize_key( wp_unslash( $_GET['roci_at'] ) ) : '';
}

/**
 * roci_form_root_id()
 *
 * (1.6.0) The id of one copy's root element; every id inside starts with it.
 *
 * @param  string $form_id
 * @param  string $at      roci_form_copy()'s name for the copy.
 * @return string
 */
function roci_form_root_id( $form_id, $at = '' ) {
    return 'roci-form-' . $form_id . ( '' !== $at ? '--' . $at : '' );
}

/**
 * roci_form_copy()
 *
 * (1.6.0, internal) The name of the copy now being rendered. It depends on the
 * place, not on this request, so it is the same after a page POST. A render
 * for the <head> or an excerpt is not a copy on the page and is not counted.
 *
 * @param  string $form_id
 * @return string
 */
function roci_form_copy( $form_id ) {
    static $count = array();

    if ( doing_action( 'wp_head' ) || doing_filter( 'get_the_excerpt' ) ) {
        return '';
    }

    $popup = function_exists( 'roci_popup_context' ) ? roci_popup_context() : '';
    $place = '' !== $popup ? 'popup-' . $popup : '';
    $key   = $form_id . '|' . $place;
    $n     = $count[ $key ] = isset( $count[ $key ] ) ? $count[ $key ] + 1 : 1;

    if ( 1 === $n ) {
        return $place;
    }

    return '' !== $place ? $place . '--' . $n : (string) $n;
}

/**
 * roci_forms_current_url()
 *
 * (internal) The current page's URL without the success flag — the form's
 * action and the handler's redirect target, so the visitor stays on the page
 * that holds the form.
 *
 * @return string
 */
function roci_forms_current_url() {
    // Built on home_url(), never the Host header (a cached page must not carry
    // a client-supplied host in its form action). REQUEST_URI's path already
    // includes the install's subdirectory, so that prefix is removed first.
    $uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
    $path = (string) wp_parse_url( $uri, PHP_URL_PATH );
    $base = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );

    if ( '' !== $base && 0 === strpos( $path, $base ) ) {
        $path = substr( $path, strlen( $base ) );
    }

    $url = home_url( '' !== $path ? $path : '/' );
    $qs  = (string) wp_parse_url( $uri, PHP_URL_QUERY );

    if ( '' !== $qs ) {
        $url .= '?' . $qs;
    }

    return remove_query_arg( array( 'roci_sent', 'roci_v', 'roci_ok', 'roci_at' ), $url );
}

/**
 * roci_form_strings()
 *
 * Every piece of form copy the parent writes (1.4.0, El Rocinante 8.24.0), in
 * one array, through ONE filter: roci_form_strings( $strings ). The part, the
 * handler, the REST reply and forms.js (through wp_localize_script) all read
 * it, so the page POST and the background submit can never say different
 * things.
 *
 *   intro            the line before the first field, printed only when the
 *                    form has an optional field
 *   optional         the marker inside an optional field's <label>
 *   select_question  a select whose label ends in "?" was left empty
 *   select_default   any other select was left empty
 *   required         any other required field was left empty
 *   too_long         %d = the field's maxlength
 *   email / url      not a valid email address / web address
 *   tel / number / date   not a usable phone number / number / date (1.5.0)
 *   number_min / _max / _step   %s = the limit; number_whole: step 1
 *   date_min / _max  %s = the earliest / latest date, in the site's format
 *   checkbox_required   a required group with nothing ticked
 *   consent_required    a required single box left unticked
 *   consent_yes / _no   how a single box reads in the email and the admin
 *   rate_limited     the rate limit's form-level message
 *   summary_line     one error-summary line: %1$s the label, %2$s the message
 *   summary_line_punct  the same, for a label that already ends in ? ! . or :
 *                    (1.4.1) — no colon added: "What is it built on? Choose one."
 *   errors_title     the summary heading: a _n_noop() array (plural-aware), or
 *                    a plain string with %d
 *   error_prefix     the screen-reader prefix before each field's message
 *   select_prompt    the empty first option of every select
 *   sending          the button and status line while sending (forms.js)
 *   honeypot         the hidden honeypot's label (never seen by people)
 *   unavailable      sent to a form that does not exist (any more) (1.8.0)
 *   not_sent_title   the title of the page that says so, without JavaScript
 *   preview          sent from a form preview, which sends nothing
 *   rule_note        (1.10.0) beside a field with a rule, without JavaScript: %s = the
 *                    rule in words, made of the next five
 *   rule_is / rule_is_not   %1$s = the other field's label, %2$s = its options
 *   rule_or          between two options
 *   rule_ticked / rule_not_ticked   the other field is a single box: %s = its label
 *   field_shown / field_hidden   said when a field appears or goes: %s = its label, or
 *                    several with commas
 *
 * A key the filter drops, or sets to a non-string, gets its default back;
 * unknown keys are ignored. The bot-check providers' own messages
 * (inc/forms/antibot/) are not here: each provider owns its copy.
 *
 * @return array<string, string|array>
 */
function roci_form_strings() {
    $defaults = array(
        'intro'           => __( 'All fields are required unless marked optional.', 'rocinante' ),
        'optional'        => __( '(optional)', 'rocinante' ),
        'select_question' => __( 'Choose one.', 'rocinante' ),
        'select_default'  => __( 'Choose an option.', 'rocinante' ),
        'required'        => __( 'Fill this in.', 'rocinante' ),
        /* translators: %d: the maximum number of characters. */
        'too_long'        => __( 'Keep this under %d characters.', 'rocinante' ),
        'email'           => __( 'Enter a valid email address, like name@example.com.', 'rocinante' ),
        'url'             => __( 'Enter a valid web address, like example.com.', 'rocinante' ),
        'tel'             => __( 'Enter a valid phone number, with the country code, like +44 20 7946 0958.', 'rocinante' ),
        'number'          => __( 'Enter a number.', 'rocinante' ),
        /* translators: %s: the lowest number allowed. */
        'number_min'      => __( 'Enter %s or more.', 'rocinante' ),
        /* translators: %s: the highest number allowed. */
        'number_max'      => __( 'Enter %s or less.', 'rocinante' ),
        'number_whole'    => __( 'Enter a whole number.', 'rocinante' ),
        /* translators: %s: the step, e.g. 0.5. */
        'number_step'     => __( 'Enter a number in steps of %s.', 'rocinante' ),
        'date'            => __( 'Enter a valid date, like 2027-01-31.', 'rocinante' ),
        /* translators: %s: the earliest date allowed. */
        'date_min'        => __( 'Choose %s or later.', 'rocinante' ),
        /* translators: %s: the latest date allowed. */
        'date_max'        => __( 'Choose %s or earlier.', 'rocinante' ),
        'checkbox_required' => __( 'Choose at least one.', 'rocinante' ),
        'consent_required'  => __( 'Tick this box to continue.', 'rocinante' ),
        'consent_yes'       => __( 'Yes', 'rocinante' ),
        'consent_no'        => __( 'No', 'rocinante' ),
        'entries_title'     => __( 'Your details', 'rocinante' ),
        'rate_limited'    => __( 'Too many messages in a short time. Please try again in a few minutes.', 'rocinante' ),
        /* translators: 1: the field's label, 2: its error message. */
        'summary_line'    => __( '%1$s: %2$s', 'rocinante' ),
        /* translators: 1: the field's label, which already ends in ? ! . or :, 2: its error message. */
        'summary_line_punct' => __( '%1$s %2$s', 'rocinante' ),
        /* translators: %d: number of problems with the form. */
        'errors_title'    => _n_noop( 'There is %d problem with your message', 'There are %d problems with your message', 'rocinante' ),
        'error_prefix'    => __( 'Error:', 'rocinante' ),
        'select_prompt'   => __( 'Choose…', 'rocinante' ),
        'sending'         => __( 'Sending…', 'rocinante' ),
        'honeypot'        => __( 'Leave this field empty', 'rocinante' ),
        'unavailable'     => __( 'This form is no longer available, so your message was not sent. Reload the page and try again, or contact us another way.', 'rocinante' ),
        'not_sent_title'  => __( 'Your message was not sent', 'rocinante' ),
        'preview'         => __( 'This is a preview, so nothing was sent.', 'rocinante' ),
        /* translators: %s: a rule, e.g. "Transport" is "Yes". */
        'rule_note'       => __( '(only if %s)', 'rocinante' ),
        /* translators: 1: a field's label, 2: one or more options in quotes. */
        'rule_is'         => __( '"%1$s" is %2$s', 'rocinante' ),
        /* translators: 1: a field's label, 2: one or more options in quotes. */
        'rule_is_not'     => __( '"%1$s" is not %2$s', 'rocinante' ),
        'rule_or'         => __( 'or', 'rocinante' ),
        /* translators: %s: the label of a tick box. */
        'rule_ticked'     => __( '"%s" is ticked', 'rocinante' ),
        /* translators: %s: the label of a tick box. */
        'rule_not_ticked' => __( '"%s" is not ticked', 'rocinante' ),
        /* translators: %s: one or more field labels. */
        'field_shown'     => __( 'Now showing: %s.', 'rocinante' ),
        /* translators: %s: one or more field labels. */
        'field_hidden'    => __( 'No longer showing: %s.', 'rocinante' ),
    );

    $filtered = apply_filters( 'roci_form_strings', $defaults );
    $strings  = $defaults;

    foreach ( is_array( $filtered ) ? $filtered : array() as $key => $value ) {
        if ( ! array_key_exists( $key, $defaults ) ) {
            continue;
        }
        if ( is_string( $value ) || ( 'errors_title' === $key && is_array( $value ) && isset( $value['singular'], $value['plural'] ) ) ) {
            $strings[ $key ] = $value;
        }
    }

    return $strings;
}

/**
 * roci_form_string()
 *
 * One string from roci_form_strings() ('' for an unknown key).
 *
 * @param  string $key
 * @return string|array
 */
function roci_form_string( $key ) {
    $strings = roci_form_strings();

    return isset( $strings[ $key ] ) ? $strings[ $key ] : '';
}

/**
 * roci_form_select_error()
 *
 * The message for a required select left empty (or sent a value that is not
 * one of its options): select_question when the label is a question (ends in
 * "?"), else select_default.
 *
 * @param  array $field A normalised field.
 * @return string
 */
function roci_form_select_error( $field ) {
    $label = rtrim( (string) $field['label'] );

    return roci_form_string( '?' === substr( $label, -1 ) ? 'select_question' : 'select_default' );
}

/**
 * roci_form_summary_line()
 *
 * One line of the error summary: "{Label}: {message}" (summary_line), or,
 * when the label already ends in ? ! . or : (1.4.1), "{Label} {message}"
 * (summary_line_punct) — no colon after a question. THE one place the line is
 * built: the part prints it and the REST reply sends it as `lines`, which
 * forms.js draws as it is. The label is the declared one, so it never carries
 * the "(optional)" marker. A message for an unknown field is returned as it is.
 *
 * @param  array  $form     The normalised form.
 * @param  string $field_id
 * @param  string $message
 * @return string
 */
function roci_form_summary_line( $form, $field_id, $message ) {
    if ( ! isset( $form['fields'][ $field_id ] ) ) {
        return (string) $message;
    }

    $label = rtrim( (string) $form['fields'][ $field_id ]['label'] );
    $key   = preg_match( '/[?!.:]$/u', $label ) ? 'summary_line_punct' : 'summary_line';

    return sprintf( roci_form_string( $key ), $label, (string) $message );
}

/**
 * roci_form_summary_lines()
 *
 * Every field error as its summary line, field id => line.
 *
 * @param  array $form
 * @param  array $errors field id => message.
 * @return array<string, string>
 */
function roci_form_summary_lines( $form, $errors ) {
    $lines = array();

    foreach ( (array) $errors as $field_id => $message ) {
        $lines[ $field_id ] = roci_form_summary_line( $form, (string) $field_id, $message );
    }

    return $lines;
}

/**
 * roci_form_has_optional()
 *
 * Whether the form has at least one field that is not required: only then
 * does the part print the intro line.
 *
 * @param  array $form
 * @return bool
 */
function roci_form_has_optional( $form ) {
    foreach ( $form['fields'] as $field ) {
        if ( empty( $field['required'] ) && 'hidden' !== $field['type'] ) {
            return true;
        }
    }

    return false;
}

/**
 * roci_form_has_columns()
 *
 * (1.5.0) Whether any visible field asks for less than the full width: only
 * then does the part wrap the fields in the grid, .roci-form__fields.
 *
 * @param  array $form
 * @return bool
 */
function roci_form_has_columns( $form ) {
    foreach ( $form['fields'] as $field ) {
        if ( 'hidden' !== $field['type'] && isset( $field['width'] ) && 'full' !== $field['width'] ) {
            return true;
        }
    }

    return false;
}

/**
 * roci_form_has_rules()
 *
 * (1.10.0) Whether any field of the form is shown to some visitors only (show_if).
 *
 * @param  array $form
 * @return bool
 */
function roci_form_has_rules( $form ) {
    foreach ( $form['fields'] as $field ) {
        if ( ! empty( $field['show_if'] ) ) {
            return true;
        }
    }

    return false;
}

/**
 * roci_form_date_limit()
 *
 * (1.5.0) A date field's min or max as YYYY-MM-DD: 'today' becomes the current
 * date in the SITE's timezone. '' when there is none.
 *
 * ⚠ In a page-cached page the printed value is as old as the cache; the
 * server checks the submission against the real one.
 *
 * @param  array  $field
 * @param  string $key   min | max
 * @return string
 */
function roci_form_date_limit( $field, $key ) {
    $limit = isset( $field[ $key ] ) ? (string) $field[ $key ] : '';

    return 'today' === $limit ? wp_date( 'Y-m-d' ) : $limit;
}

/**
 * roci_form_format_date()
 *
 * (1.5.0) A YYYY-MM-DD date in the site's date format (Settings → General). A
 * calendar date has no timezone, so it is formatted in UTC on purpose: it can
 * never move to the day before.
 *
 * @param  string $value
 * @return string Anything that is not a date comes back unchanged.
 */
function roci_form_format_date( $value ) {
    if ( ! roci_form_is_date( $value ) ) {
        return (string) $value;
    }

    $format = (string) get_option( 'date_format' );
    $text   = wp_date( '' !== $format ? $format : 'F j, Y', strtotime( $value . ' 00:00:00 UTC' ), new DateTimeZone( 'UTC' ) );

    return $text ? $text : (string) $value;
}

/**
 * roci_form_display_value()
 *
 * (1.5.0) A submitted value as people read it: option labels for a select, a
 * radio and a checkbox group, Yes / No for a single box, the site's date
 * format for a date. Everything else as it is; '' stays '' (but a single box
 * left unticked reads "No").
 *
 * 1.9.0: a field of a stored submission has 'shown', the text of that day
 * (roci_submission_form()), and that wins.
 *
 * @param  array  $field A normalised field.
 * @param  string $value
 * @return string
 */
function roci_form_display_value( $field, $value ) {
    if ( isset( $field['shown'] ) ) {
        return (string) $field['shown'];
    }

    $value   = (string) $value;
    $options = isset( $field['options'] ) ? (array) $field['options'] : array();

    switch ( $field['type'] ) {
        case 'select':
        case 'radio':
            return isset( $options[ $value ] ) ? (string) $options[ $value ] : $value;

        case 'checkbox':
            if ( ! $options ) {
                return roci_form_string( '' !== $value ? 'consent_yes' : 'consent_no' );
            }
            $labels = array();
            foreach ( '' !== $value ? explode( ',', $value ) : array() as $one ) {
                $labels[] = isset( $options[ $one ] ) ? (string) $options[ $one ] : $one;
            }
            return implode( ', ', $labels );

        case 'date':
            return roci_form_format_date( $value );
    }

    return $value;
}

/**
 * roci_form_errors_title()
 *
 * The error summary's heading — one string for the page (the part) and the
 * background submit (forms-rest.php), so both say the same thing. From
 * roci_form_strings()'s errors_title (1.4.0).
 *
 * @param  int $count Number of problems (field errors + form-level messages).
 * @return string
 */
function roci_form_errors_title( $count ) {
    $count = max( 1, (int) $count );
    $title = roci_form_string( 'errors_title' );

    $text = is_array( $title ) ? translate_nooped_plural( $title, $count, 'rocinante' ) : (string) $title;

    return sprintf( $text, $count );
}

/**
 * roci_get_form_classes()
 *
 * The form's class slots, through roci_form_classes.
 *
 * @param  string $form_id
 * @return array{form: string[], submit: string[], success: string[]}
 */
function roci_get_form_classes( $form_id ) {
    $defaults = array(
        'form'    => array( 'roci-form' ),
        'submit'  => array( 'roci-form__submit' ),
        'success' => array( 'roci-form__success' ),
    );

    return roci_resolve_class_slots(
        apply_filters( 'roci_form_classes', $defaults, $form_id ),
        $defaults
    );
}

/**
 * roci_render_form()
 *
 * One form as HTML, through template-parts/form.php. '' for an unknown id
 * (plus a WP_DEBUG comment).
 *
 * The part's $args:
 *   'form'     the normalised form (roci_get_form())
 *   'state'    'form' | 'error' | 'sent'
 *   'values'   field id => submitted value ('error' only; else empty)
 *   'errors'   field id => message, plus '_form' => form-level messages[]
 *   'action'   the form's action URL, with its root id as the fragment
 *   'root'     this copy's root id, roci_form_root_id() (8.34.0)
 *   'at'       this copy's name, '' for the page's first (8.34.0)
 *   'classes'  roci_get_form_classes()
 *   'site_key' the Turnstile site key, or '' when not configured or when
 *              another provider is active (8.14.0)
 *   'antibot'  the active provider's markup (Turnstile's widget, reCAPTCHA's
 *              hidden token field), escaped, or '' when no check runs (8.14.0)
 *   'provider' the active provider's id: turnstile | recaptcha_v3 | none
 *
 * @param  string $id
 * @return string
 */
function roci_render_form( $id ) {
    $form = roci_get_form( $id );

    if ( ! $form ) {
        return jw_debug_comment( sprintf( '[roci_form] no form "%s" is published under Forms or declared on roci_forms (or roci-forms is not enabled).', $id ) );
    }

    $at     = roci_form_copy( $form['id'] );
    $root   = roci_form_root_id( $form['id'], $at );
    $mine   = $at === roci_forms_request_at();
    $posted = roci_forms_request_state();
    $state  = 'form';
    $values = array();
    $errors = array();

    if ( $mine && is_array( $posted ) && $posted['form'] === $form['id'] ) {
        $state  = 'error';
        $values = $posted['values'];
        $errors = $posted['errors'];
    } elseif ( $mine && roci_forms_sent_query() === $form['id'] ) {
        $state = 'sent';

        // 8.2.0: a matched auto-reply variant's own on-page message.
        if ( isset( $_GET['roci_v'] ) && is_numeric( $_GET['roci_v'] ) ) {
            $form['success_message'] = roci_form_success_message_for( $form, (int) $_GET['roci_v'] );
        }
    }

    // 8.14.0: the active provider's markup. site_key stays Turnstile's key,
    // and only while Turnstile is the provider, for a child part written
    // before 8.14.0 that prints the widget itself.
    $bot  = roci_antibot();
    $keys = 'turnstile' === $bot->id() ? roci_forms_turnstile_keys() : array();
    $bot_markup = $bot->is_active() ? $bot->markup( $form['id'] ) : '';

    // 8.34.0: in a closed popup the widget waits; forms.js creates it when the
    // popup opens. Cloudflare's script only picks up .cf-turnstile.
    if ( 0 === strpos( $at, 'popup-' ) ) {
        $bot_markup = str_replace( 'class="cf-turnstile"', 'class="roci-turnstile-later"', $bot_markup );
    }

    $html = '';
    foreach ( $form['notices'] as $notice ) {
        $html .= jw_debug_comment( $notice );
    }

    ob_start();
    get_template_part( 'template-parts/form', null, array(
        'form'     => $form,
        'state'    => $state,
        'values'   => $values,
        'errors'   => $errors,
        'action'   => roci_forms_current_url() . '#' . $root,
        'root'     => $root,
        'at'       => $at,
        'classes'  => roci_get_form_classes( $form['id'] ),
        'site_key' => $keys ? $keys['site'] : '',
        'antibot'  => $bot_markup,
        'provider' => $bot->id(),
    ) );

    return $html . ob_get_clean();
}
