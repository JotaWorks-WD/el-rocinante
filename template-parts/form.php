<?php
/**
 * Form — the markup of one roci-forms form
 *
 * Rendered by roci_render_form() (inc/forms/forms-render.php) for
 * [roci_form id="…"]. Override THIS PART in a child for different structure;
 * the args are documented on roci_render_form(). Keep every id, the ARIA
 * wiring and the field names (roci_fields[…], roci_form_id, roci_js,
 * roci_website): the handler and dist/js/forms.js depend on them.
 *
 * ACCESSIBILITY (WCAG 2.2 AA):
 *   - every control has a <label for>. OPTIONAL is said in text (1.2.0,
 *     8.24.0): a field that is not required has "(optional)" INSIDE its label
 *     (span.roci-form__optional), and a form with any optional field opens
 *     with "All fields are required unless marked optional."
 *     (p.roci-form__intro#roci-form-{id}-intro). No "(required)", no
 *     asterisk. Every required control carries the HTML required attribute
 *     and no aria-required (1.2.2, 8.24.2): required already says it, so the
 *     pair was redundant. aria-required belongs only on something that cannot
 *     take required, such as a group; this part renders none.
 *   - help text and the error both join the control's aria-describedby (only
 *     ids that exist, help first); an invalid control carries
 *     aria-invalid="true" (forms.js removes it once the field is valid)
 *   - errors: a summary at the top of the form (heading + one line per field,
 *     "{Label}: {message}", linking to its control, and any form-level
 *     message), then each message above its field. The message is text, so
 *     colour is never the only sign. All copy: roci_form_strings()
 *   - focus WITHOUT JavaScript: the form posts to "#roci-form-{id}", and the
 *     summary / the success message carry tabindex="-1" + autofocus, so the
 *     reply lands on them. Nothing here needs JS to work.
 *   - WITH JavaScript (8.0.1) forms.js submits in the background and draws
 *     the summary, the field errors and the success message IN PLACE, from
 *     the same classes and ids as below: ⚠ a child override of this part
 *     must keep them: the root id and the roci_form_id input (without them
 *     forms.js uses the page POST), roci-form-{id}-{field} on each control
 *     and its -help id (without them a field's error shows in the summary
 *     only), .roci-form__field around each control, .roci-form__actions
 *     around the submit.
 *   - VALIDATION (1.2.2, 8.24.2): the <form> carries novalidate, so the
 *     browser never shows its own pop-up. Without JavaScript the form posts,
 *     and the server's error summary (same words, focus on it) is the
 *     fallback; with JavaScript forms.js draws the same summary in place (it
 *     also sets form.noValidate, which is harmless). 8.24.1 had moved
 *     novalidate out of the markup so the no-JS visitor got the browser's
 *     check; that was reverted here, since the summary is the better one.
 *   - WEB ADDRESS fields (url, 1.2.2, 8.24.2): rendered as type="text"
 *     inputmode="url" autocomplete="url" spellcheck="false", not
 *     type="url", which refuses "example.com" without a scheme. The server
 *     accepts that (it adds https:// before validating). The field keeps its
 *     roci-form__field--url class.
 *   - the honeypot is hidden from sight AND from assistive tech
 *     (aria-hidden, tabindex="-1"), so no person ever fills it in. Its id is
 *     roci-form-{id}-hp (1.1.1): until then it was roci-form-{id}-website,
 *     the same id as a declared field called "website" (a duplicate id, and
 *     its label pointed at the real field). Its NAME stays roci_website.
 *
 * ASSETS: forms.js always; the active anti-bot provider's script (Turnstile,
 * or reCAPTCHA v3, 8.14.0) only when its keys are configured — both enqueued
 * HERE, through roci_antibot_enqueue(), so only a page that shows a form
 * loads them (the parent's one-script-per-component rule, CLAUDE.md §8).
 *
 * BEM, styled by the child (the parent ships structure only,
 * components/_forms.scss): .roci-form (--has-errors, --sent) · __intro ·
 * __errors · __errors-title · __errors-list · __field (--{type}, --invalid)
 * · __label · __optional · __help · __error · __input / __select /
 * __textarea · __hp · __turnstile · __actions · __submit · __success; since
 * 1.3.0 __fields (the grid) · __field--half / --third · __options · __option ·
 * __choice (a radio or checkbox) · __option-label
 *
 * THE BOT CHECK (8.14.0): $args['antibot'] is the active provider's markup,
 * printed after the honeypot — Turnstile's widget (data-action
 * roci_forms_turnstile_action(), "roci-form-{id}", 8.13.1) or reCAPTCHA v3's
 * hidden roci_recaptcha_token field (forms.js fills it at submit). The server
 * requires the action back, so an override of this part must print
 * $args['antibot'] as it is. ($args['site_key'] still carries Turnstile's key
 * while Turnstile is the provider, for an override written before 8.14.0.)
 *
 * 1.2.0 (8.24.0) — optional marking replaces required marking (__note and
 * __required are gone; __intro and __optional are new), the HTML required
 * attribute, summary lines that name their field, every string through
 * roci_form_strings().
 *
 * 1.2.1 (8.24.1) — novalidate removed from the markup (forms.js sets it).
 *
 * 1.2.2 (8.24.2) — novalidate back on the <form>; aria-required dropped
 * where required is set; url fields as type="text" inputmode="url".
 *
 * 1.3.0 (8.33.0) — six field types and columns; a form that uses neither
 * renders exactly as before.
 *   - radio, and checkbox with options: <fieldset data-roci-group> + <legend>
 *     (the label, "(optional)" included). Help and error are tied to the
 *     FIELDSET (id roci-form-{form}-{field}--group); the FIRST control carries
 *     the field's own id, so the summary's link lands in the group; the next
 *     ones end in --2, --3 …. A radio group is role="radiogroup" with
 *     aria-required / aria-invalid; a checkbox group's boxes carry
 *     aria-invalid (the group role takes neither), and "at least one" has no
 *     attribute, only the legend without "(optional)" and the message.
 *   - checkbox without options: one box with its label beside it.
 *   - hidden: prints nothing; the server fills it.
 *   - columns: only when a field has a width, the fields sit in
 *     .roci-form__fields, a grid (one column on small screens).
 *
 * 1.4.0 (8.34.0) — the root id comes from $args['root'], so a second copy of a
 * form on a page has its own ids, and any copy but the first posts its name in
 * roci_form_at. "roci-form-{id}" above means that root id. The first copy
 * prints exactly as before.
 *
 * 1.5.0 (8.39.0) — a field with a rule (show_if). A form without one prints exactly as
 * before.
 *   - every field is in the markup, shown, whoever asks: the page can be cached, and
 *     without JavaScript the visitor sees them all. The note .roci-form__rule, "(only
 *     if "Transport" is "Yes")", says when a field is meant; it is in the control's
 *     description. The server ignores an answer to a field that was not meant.
 *   - forms.js takes the note away, hides the field (hidden, its controls disabled)
 *     and says in [data-roci-rules-status] what appeared or went.
 *   - on the field: data-roci-show-if (the rule, JSON), data-roci-name (its label); on
 *     the form: data-roci-shown and data-roci-hidden, the two announcements.
 *   - ⚠ an override of this part that leaves these out shows every field, always.
 *
 * File:    template-parts/form.php
 * Version: 1.5.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$roci_form    = isset( $args['form'] ) ? $args['form'] : null;
$roci_state   = isset( $args['state'] ) ? $args['state'] : 'form';
$roci_values  = isset( $args['values'] ) && is_array( $args['values'] ) ? $args['values'] : array();
$roci_errors  = isset( $args['errors'] ) && is_array( $args['errors'] ) ? $args['errors'] : array();
$roci_classes = isset( $args['classes'] ) ? $args['classes'] : roci_get_form_classes( '' );
$roci_antibot = isset( $args['antibot'] ) ? (string) $args['antibot'] : '';

if ( ! $roci_form ) {
    return;
}

$roci_id         = isset( $args['root'] ) ? $args['root'] : 'roci-form-' . $roci_form['id'];
$roci_at         = isset( $args['at'] ) ? (string) $args['at'] : '';
$roci_form_notes =isset( $roci_errors['_form'] ) ? (array) $roci_errors['_form'] : array();
unset( $roci_errors['_form'] );

wp_enqueue_script( 'el-rocinante-forms' );

// ------------------------------------------------------------ SENT ---------
if ( 'sent' === $roci_state ) : ?>
    <div class="<?php echo roci_class_attr( array_merge( $roci_classes['form'], array( 'roci-form--sent' ) ) ); ?>" id="<?php echo esc_attr( $roci_id ); ?>">
        <p class="<?php echo roci_class_attr( $roci_classes['success'] ); ?>" id="<?php echo esc_attr( $roci_id . '-success' ); ?>" tabindex="-1" autofocus data-roci-focus><?php echo esc_html( $roci_form['success_message'] ); ?></p>
    </div>
    <?php
    return;
endif;

if ( '' !== $roci_antibot ) {
    roci_antibot_enqueue();
}

$roci_has_errors = $roci_errors || $roci_form_notes;
$roci_form_class = $roci_classes['form'];
if ( $roci_has_errors ) {
    $roci_form_class[] = 'roci-form--has-errors';
}
$roci_has_optional = roci_form_has_optional( $roci_form );
$roci_has_columns  = roci_form_has_columns( $roci_form );
$roci_has_rules    = roci_form_has_rules( $roci_form );
$roci_rules_atts   = $roci_has_rules ? ' data-roci-shown="' . esc_attr( roci_form_string( 'field_shown' ) ) . '" data-roci-hidden="' . esc_attr( roci_form_string( 'field_hidden' ) ) . '"' : '';
?>
<form class="<?php echo roci_class_attr( $roci_form_class ); ?>" id="<?php echo esc_attr( $roci_id ); ?>" method="post" action="<?php echo esc_url( $args['action'] ); ?>" novalidate<?php echo $roci_rules_atts; // Escaped above. ?>>

    <?php if ( $roci_has_errors ) : ?>
        <div class="roci-form__errors" id="<?php echo esc_attr( $roci_id . '-errors' ); ?>" tabindex="-1" autofocus data-roci-focus>
            <h2 class="roci-form__errors-title"><?php echo esc_html( roci_form_errors_title( count( $roci_errors ) + count( $roci_form_notes ) ) ); ?></h2>
            <ul class="roci-form__errors-list">
                <?php foreach ( $roci_errors as $roci_field_id => $roci_message ) : ?>
                    <li><a href="#<?php echo esc_attr( $roci_id . '-' . $roci_field_id ); ?>"><?php echo esc_html( roci_form_summary_line( $roci_form, $roci_field_id, $roci_message ) ); ?></a></li>
                <?php endforeach; ?>
                <?php foreach ( $roci_form_notes as $roci_message ) : ?>
                    <li><?php echo esc_html( $roci_message ); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ( $roci_has_optional ) : ?>
        <p class="roci-form__intro" id="<?php echo esc_attr( $roci_id . '-intro' ); ?>"><?php echo esc_html( roci_form_string( 'intro' ) ); ?></p>
    <?php endif; ?>

    <?php
    // Echoed, so a form without columns gains no whitespace.
    if ( $roci_has_columns ) {
        echo "<div class=\"roci-form__fields\">\n";
    }
    foreach ( $roci_form['fields'] as $roci_field ) : ?>
        <?php
        if ( 'hidden' === $roci_field['type'] ) {
            continue;
        }
        $roci_fid      = $roci_id . '-' . $roci_field['id'];
        $roci_invalid  = isset( $roci_errors[ $roci_field['id'] ] );
        $roci_value    = isset( $roci_values[ $roci_field['id'] ] ) ? (string) $roci_values[ $roci_field['id'] ] : '';
        $roci_describe = array();
        if ( '' !== $roci_field['help'] ) {
            $roci_describe[] = $roci_fid . '-help';
        }
        // 1.5.0: printed inside existing PHP tags, so a field without a rule gains nothing.
        $roci_rule_atts = '';
        $roci_rule_note = '';
        if ( ! empty( $roci_field['show_if'] ) ) {
            $roci_describe[] = $roci_fid . '--rule';
            $roci_rule_atts  = ' data-roci-show-if="' . esc_attr( wp_json_encode( $roci_field['show_if'] ) ) . '" data-roci-name="' . esc_attr( $roci_field['label'] ) . '"';
            $roci_rule_note  = '<p class="roci-form__help roci-form__rule" id="' . esc_attr( $roci_fid . '--rule' ) . '">' . esc_html( sprintf( roci_form_string( 'rule_note' ), roci_form_rule_text( $roci_form, $roci_field ) ) ) . "</p>\n";
        }
        if ( $roci_invalid ) {
            $roci_describe[] = $roci_fid . '-error';
        }
        $roci_field_class = array( 'roci-form__field', 'roci-form__field--' . $roci_field['type'] );
        if ( $roci_invalid ) {
            $roci_field_class[] = 'roci-form__field--invalid';
        }
        if ( 'full' !== $roci_field['width'] ) {
            $roci_field_class[] = 'roci-form__field--' . $roci_field['width'];
        }

        // ---- radio / checkbox (1.3.0) ----
        if ( in_array( $roci_field['type'], array( 'radio', 'checkbox' ), true ) ) :
            $roci_is_group   = (bool) $roci_field['options'];
            $roci_is_radio   = 'radio' === $roci_field['type'];
            $roci_choices    = $roci_is_group ? $roci_field['options'] : array( '1' => $roci_field['label'] );
            $roci_checked    = $roci_is_radio ? array( $roci_value ) : explode( ',', $roci_value );
            $roci_field_name = 'roci_fields[' . $roci_field['id'] . ']' . ( $roci_is_group && ! $roci_is_radio ? '[]' : '' );
            $roci_described  = $roci_describe ? ' aria-describedby="' . esc_attr( implode( ' ', $roci_describe ) ) . '"' : '';
            $roci_n          = 0;
            ?>
            <?php if ( $roci_is_group ) : ?>
            <fieldset class="<?php echo roci_class_attr( $roci_field_class ); ?>" id="<?php echo esc_attr( $roci_fid . '--group' ); ?>" data-roci-group<?php echo $roci_is_radio ? ' role="radiogroup"' . ( $roci_field['required'] ? ' aria-required="true"' : '' ) . ( $roci_invalid ? ' aria-invalid="true"' : '' ) : ''; ?><?php echo $roci_described . $roci_rule_atts; ?>>
                <legend class="roci-form__label">
                    <?php echo esc_html( $roci_field['label'] ); ?>
                    <?php if ( ! $roci_field['required'] ) : ?>
                        <span class="roci-form__optional"><?php echo esc_html( roci_form_string( 'optional' ) ); ?></span>
                    <?php endif; ?>
                </legend>
            <?php else : ?>
            <div class="<?php echo roci_class_attr( $roci_field_class ); ?>"<?php echo $roci_rule_atts; ?>>
            <?php endif; ?>

                <?php if ( '' !== $roci_field['help'] ) : ?>
                    <p class="roci-form__help" id="<?php echo esc_attr( $roci_fid . '-help' ); ?>"><?php echo esc_html( $roci_field['help'] ); ?></p>
                <?php endif; echo $roci_rule_note; // Escaped above. ?>

                <?php if ( $roci_invalid ) : ?>
                    <p class="roci-form__error" id="<?php echo esc_attr( $roci_fid . '-error' ); ?>"><span class="screen-reader-text"><?php echo esc_html( roci_form_string( 'error_prefix' ) ); ?> </span><?php echo esc_html( $roci_errors[ $roci_field['id'] ] ); ?></p>
                <?php endif; ?>

                <div class="roci-form__options">
                    <?php foreach ( $roci_choices as $roci_opt_value => $roci_opt_label ) : ?>
                        <?php
                        $roci_n++;
                        $roci_opt_id = 1 === $roci_n ? $roci_fid : $roci_fid . '--' . $roci_n;
                        ?>
                        <div class="roci-form__option">
                            <input class="roci-form__choice" type="<?php echo esc_attr( $roci_field['type'] ); ?>" id="<?php echo esc_attr( $roci_opt_id ); ?>" name="<?php echo esc_attr( $roci_field_name ); ?>" value="<?php echo esc_attr( $roci_opt_value ); ?>"<?php echo in_array( (string) $roci_opt_value, $roci_checked, true ) ? ' checked' : ''; ?><?php echo $roci_field['required'] && ( $roci_is_radio || ! $roci_is_group ) ? ' required' : ''; ?><?php echo $roci_invalid && ! $roci_is_radio ? ' aria-invalid="true"' : ''; ?><?php echo $roci_is_group ? '' : $roci_described; ?>>
                            <label class="roci-form__option-label" for="<?php echo esc_attr( $roci_opt_id ); ?>">
                                <?php echo esc_html( $roci_opt_label ); ?>
                                <?php if ( ! $roci_is_group && ! $roci_field['required'] ) : ?>
                                    <span class="roci-form__optional"><?php echo esc_html( roci_form_string( 'optional' ) ); ?></span>
                                <?php endif; ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php echo $roci_is_group ? '</fieldset>' : '</div>'; ?>
            <?php
            continue;
        endif;

        // A url field renders as text (8.24.2): type="url" refuses an address
        // without a scheme, which the server accepts.
        $roci_is_url       = 'url' === $roci_field['type'];
        $roci_autocomplete = '' !== $roci_field['autocomplete'] ? $roci_field['autocomplete'] : ( $roci_is_url ? 'url' : '' );
        $roci_control_atts = ' id="' . esc_attr( $roci_fid ) . '" name="roci_fields[' . esc_attr( $roci_field['id'] ) . ']"'
            . ( $roci_field['required'] ? ' required' : '' )
            . ( $roci_invalid ? ' aria-invalid="true"' : '' )
            . ( $roci_describe ? ' aria-describedby="' . esc_attr( implode( ' ', $roci_describe ) ) . '"' : '' )
            . ( '' !== $roci_autocomplete ? ' autocomplete="' . esc_attr( $roci_autocomplete ) . '"' : '' );
        ?>
        <div class="<?php echo roci_class_attr( $roci_field_class ); ?>"<?php echo $roci_rule_atts; ?>>
            <label class="roci-form__label" for="<?php echo esc_attr( $roci_fid ); ?>">
                <?php echo esc_html( $roci_field['label'] ); ?>
                <?php if ( ! $roci_field['required'] ) : ?>
                    <span class="roci-form__optional"><?php echo esc_html( roci_form_string( 'optional' ) ); ?></span>
                <?php endif; ?>
            </label>

            <?php if ( '' !== $roci_field['help'] ) : ?>
                <p class="roci-form__help" id="<?php echo esc_attr( $roci_fid . '-help' ); ?>"><?php echo esc_html( $roci_field['help'] ); ?></p>
            <?php endif; echo $roci_rule_note; // Escaped above. ?>

            <?php if ( $roci_invalid ) : ?>
                <p class="roci-form__error" id="<?php echo esc_attr( $roci_fid . '-error' ); ?>"><span class="screen-reader-text"><?php echo esc_html( roci_form_string( 'error_prefix' ) ); ?> </span><?php echo esc_html( $roci_errors[ $roci_field['id'] ] ); ?></p>
            <?php endif; ?>

            <?php if ( 'textarea' === $roci_field['type'] ) : ?>
                <textarea class="roci-form__textarea"<?php echo $roci_control_atts; ?> rows="6" maxlength="<?php echo esc_attr( $roci_field['maxlength'] ); ?>"><?php echo esc_textarea( $roci_value ); ?></textarea>
            <?php elseif ( 'select' === $roci_field['type'] ) : ?>
                <select class="roci-form__select"<?php echo $roci_control_atts; ?>>
                    <option value=""><?php echo esc_html( roci_form_string( 'select_prompt' ) ); ?></option>
                    <?php foreach ( $roci_field['options'] as $roci_opt_value => $roci_opt_label ) : ?>
                        <option value="<?php echo esc_attr( $roci_opt_value ); ?>" <?php selected( $roci_value, (string) $roci_opt_value ); ?>><?php echo esc_html( $roci_opt_label ); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ( in_array( $roci_field['type'], array( 'date', 'number' ), true ) ) : ?>
                <?php
                // A limit prints only when there is one; step "1" is the browser's own.
                $roci_limits = array();
                foreach ( array( 'min', 'max' ) as $roci_key ) {
                    $roci_limits[ $roci_key ] = 'date' === $roci_field['type'] ? roci_form_date_limit( $roci_field, $roci_key ) : $roci_field[ $roci_key ];
                }
                $roci_limits['step'] = '1' !== $roci_field['step'] ? $roci_field['step'] : '';
                ?>
                <input class="roci-form__input" type="<?php echo esc_attr( $roci_field['type'] ); ?>"<?php echo $roci_control_atts; ?> value="<?php echo esc_attr( $roci_value ); ?>"<?php
                foreach ( array_filter( $roci_limits, 'strlen' ) as $roci_key => $roci_limit ) {
                    echo ' ' . $roci_key . '="' . esc_attr( $roci_limit ) . '"';
                }
                ?>>
            <?php else : ?>
                <input class="roci-form__input" type="<?php echo esc_attr( $roci_is_url ? 'text' : $roci_field['type'] ); ?>"<?php echo $roci_is_url ? ' inputmode="url"' : ''; ?><?php echo $roci_control_atts; ?> value="<?php echo esc_attr( $roci_value ); ?>" maxlength="<?php echo esc_attr( $roci_field['maxlength'] ); ?>"<?php echo ( 'email' === $roci_field['type'] || $roci_is_url ) ? ' spellcheck="false"' : ''; ?>>
            <?php endif; ?>
        </div>
    <?php
    endforeach;
    if ( $roci_has_columns ) {
        echo "</div>\n";
    }
    ?>

    <div class="roci-form__hp" aria-hidden="true">
        <label for="<?php echo esc_attr( $roci_id . '-hp' ); ?>"><?php echo esc_html( roci_form_string( 'honeypot' ) ); ?></label>
        <input type="text" id="<?php echo esc_attr( $roci_id . '-hp' ); ?>" name="roci_website" value="" tabindex="-1" autocomplete="off">
    </div>

    <?php if ( '' !== $roci_antibot ) : ?>
        <?php echo $roci_antibot; // The provider's markup, escaped by the provider. ?>
    <?php endif; ?>

    <input type="hidden" name="roci_form_id" value="<?php echo esc_attr( $roci_form['id'] ); ?>">
    <input type="hidden" name="roci_js" value=""><?php echo '' !== $roci_at ? "\n    " . '<input type="hidden" name="roci_form_at" value="' . esc_attr( $roci_at ) . '">' : ''; ?>


    <div class="roci-form__actions">
        <button type="submit" class="<?php echo roci_class_attr( $roci_classes['submit'] ); ?>"><?php echo esc_html( $roci_form['submit_label'] ); ?></button><?php echo $roci_has_rules ? '<span class="screen-reader-text" role="status" data-roci-rules-status></span>' : ''; echo "\n"; ?>
    </div>
</form>
