<?php
/**
 * Text Size — the opt-in visitor text-size button (roci-text-size)
 *
 * Loaded ONLY when the child declares add_theme_support( 'roci-text-size' )
 * (el_rocinante_load_text_size(), functions.php). Without the flag nothing
 * here runs and a site's output is unchanged.
 *
 * A button cycles the text size 100% → 115% → 130% → 100%. The family sizes
 * everything in rem on a 62.5% root (1rem = 10px), so the only mechanism is
 * the root font-size per step: 62.5% → 71.875% → 81.25%. Browser zoom
 * already meets WCAG 1.4.4; this is a convenience.
 *
 * Output, on top of the stylesheet (all of it the same for every visitor, so
 * page-cache safe; the visitor's choice is applied in the browser):
 *   the saved step in the pre-paint script     localStorage 'roci-text-size',
 *                                              sets data-text-size on <html>
 *   <style id="roci-text-size-css">            printed right after the
 *                                              pre-paint script (wp_head 1):
 *                                              the step root sizes, the
 *                                              button's labels and box
 *   dist/js/text-size.js, footer               the click cycle
 *   the button                                 roci_text_size_toggle()
 *                                              (functions.php, always defined),
 *                                              placed by the child
 *
 * No data-text-size attribute means 100%: the child's own root (the parent's
 * 62.5%) applies. A site whose root is not 62.5% sets its step sizes with
 * roci_text_size_steps (step => root font-size). :root[data-text-size] has
 * higher specificity than html { font-size }, so the step wins wherever the
 * base is declared.
 *
 * 1.1.0 (El Rocinante 8.21.1, F14): a short VISIBLE label, opt-in.
 * roci_text_size_toggle( $class, array( 'visible' => 'short' | 'short-step' ) )
 * makes each step's label visible: its start ("Text size", or "Text size
 * 115%" with short-step) in .roci-text-size__text, the rest of the full
 * wording in screen-reader text. The label is still the step's
 * .roci-text-size__label, so the same data-text-size + inline style rules
 * show only the current one, and its text is still the full wording (the
 * accessible name; the visible text is its start, WCAG 2.5.3). Filter
 * roci_text_size_labels rewords both. No args: the markup and the inline
 * style are byte-identical to 1.0.0.
 *
 * File:    inc/text-size.php
 * Version: 1.1.0
 * Updated: 2026-12-12
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// THE STEPS
// ============================================================

/**
 * roci_text_size_steps()
 *
 * The steps above 100%, in cycle order: step (a whole-number percentage, as
 * a string) => the root font-size for that step. Filter roci_text_size_steps.
 * An entry whose key is not a whole number other than 100, or whose value is
 * not a plain CSS length or percentage, is dropped, so nothing unsafe reaches
 * the inline script or style.
 *
 * @return array<string,string>
 */
function roci_text_size_steps() {
    $steps = apply_filters( 'roci_text_size_steps', array(
        '115' => '71.875%',
        '130' => '81.25%',
    ) );

    $clean = array();
    foreach ( (array) $steps as $step => $size ) {
        $step = (string) $step;
        $size = trim( (string) $size );
        if ( '100' === $step || ! preg_match( '/^[1-9][0-9]{1,2}$/', $step ) ) {
            continue;
        }
        if ( ! preg_match( '/^[0-9]+(\.[0-9]+)?(%|px|rem|em)$/', $size ) ) {
            continue;
        }
        $clean[ $step ] = $size;
    }

    return $clean;
}


// ============================================================
// <head>
// ============================================================

/**
 * roci_text_size_pre_paint()
 *
 * One statement for el_rocinante_pre_paint_script() (functions.php), which
 * appends it to its own script tag — never a second tag. Reads localStorage
 * 'roci-text-size' and, when it names a known step, sets data-text-size on
 * <html> before first paint. try/catch: localStorage throws in some private
 * modes, and the page must still render. '' when no step survives the filter.
 *
 * @return string JavaScript; uses the script's r (document.documentElement).
 */
function roci_text_size_pre_paint() {
    $steps = array_keys( roci_text_size_steps() );
    if ( ! $steps ) {
        return '';
    }

    $tests = array();
    foreach ( $steps as $step ) {
        $tests[] = "z==='" . $step . "'";
    }

    return "try{var z=localStorage.getItem('roci-text-size');if(" . implode( '||', $tests ) . "){r.setAttribute('data-text-size',z);}}catch(e){}";
}

/**
 * roci_text_size_css()
 *
 * The inline stylesheet printed after the pre-paint script: one root size
 * per step, and the button. Every button rule is :where(), so the child's
 * skin wins. Only the label for the current step is displayed, so the
 * button's accessible name is right on first paint with no JS; text-size.js
 * also sets aria-label after each click. Hidden (visibility, so no layout
 * shift) until html.js, as the theme toggle is. The box is at least
 * --target-min (2.4rem, 24px at 100%).
 *
 * @return string CSS, '' when no step survives the filter.
 */
function roci_text_size_css() {
    $steps = roci_text_size_steps();
    if ( ! $steps ) {
        return '';
    }

    $css   = '';
    $shown = array( ':root:not([data-text-size]) :where(.roci-text-size__label[data-roci-text-size-step="100"])' );
    foreach ( $steps as $step => $size ) {
        $css    .= ':root[data-text-size="' . $step . '"]{font-size:' . $size . '}';
        $shown[] = ':root[data-text-size="' . $step . '"] :where(.roci-text-size__label[data-roci-text-size-step="' . $step . '"])';
    }

    $css .= ':where(.roci-text-size){display:inline-flex;align-items:center;justify-content:center;min-width:var(--target-min,2.4rem);min-height:var(--target-min,2.4rem);padding:0 .4em;font:inherit;line-height:1;color:inherit;background:none;border:0;cursor:pointer}';
    $css .= ':where(html:not(.js) .roci-text-size){visibility:hidden}';
    $css .= ':where(.roci-text-size__a--sm){font-size:.75em}';
    $css .= ':where(.roci-text-size__a--lg){font-size:1.15em}';
    $css .= ':where(.roci-text-size__label){display:none}';
    $css .= implode( ',', $shown ) . '{display:inline}';

    return $css;
}

/**
 * roci_text_size_print_css()
 *
 * Prints roci_text_size_css() once. Called by el_rocinante_pre_paint_script()
 * right after its script tag, so the step sizes are in place before the
 * stylesheets (priority 8) and before first paint.
 */
function roci_text_size_print_css() {
    static $printed = false;

    $css = roci_text_size_css();
    if ( $printed || '' === $css ) {
        return;
    }
    $printed = true;

    echo '<style id="roci-text-size-css">' . $css . '</style>' . "\n"; // Built from validated steps only.
}


// ============================================================
// THE BUTTON
// ============================================================

/**
 * roci_text_size_enqueue()
 *
 * dist/js/text-size.js in the footer, on a site with the flag only. The
 * parent enqueues no front-end JS unconditionally.
 */
function roci_text_size_enqueue() {
    if ( ! roci_text_size_steps() ) {
        return;
    }

    wp_enqueue_script(
        'el-rocinante-text-size',
        get_template_directory_uri() . '/dist/js/text-size.js',
        array(),
        filemtime( get_template_directory() . '/dist/js/text-size.js' ),
        true
    );
}
add_action( 'wp_enqueue_scripts', 'roci_text_size_enqueue', 20 );

/**
 * roci_text_size_visible_mode()
 *
 * Internal. The 'visible' arg: 'none' | 'short' | 'short-step'; anything
 * else is 'none'.
 *
 * @param  array $args
 * @return string
 */
function roci_text_size_visible_mode( $args ) {
    $mode = is_array( $args ) && isset( $args['visible'] ) ? $args['visible'] : 'none';

    return in_array( $mode, array( 'none', 'short', 'short-step' ), true ) ? $mode : 'none';
}

/**
 * roci_text_size_labels()
 *
 * The wording per step: step => array( 'full' => the accessible name (the
 * current size and the action), 'short' => the visible text ('' unless a
 * visible mode asks for one), 'status' => the live-region text ). Defaults:
 *   full    "Text size 115%. Make text larger" ("… Reset text size" on the
 *           last step), as since 1.0.0;
 *   short   'short': the short label ("Text size") on every step;
 *           'short-step': "Text size" at 100%, "Text size 115%" above;
 *   status  "Text size 115%".
 *
 * Filter roci_text_size_labels( $labels, $args ) rewords them; $args holds the
 * normalized 'visible' and 'short_label'. Afterwards, per step: a non-string
 * or empty full falls back to the default; when a short text is shown and the
 * full wording does not start with it exactly, the full wording
 * becomes "{short}. {full}", so the visible text is always the start of the
 * accessible name (WCAG 2.5.3).
 *
 * @param  string[] $all  Every step, 100 first.
 * @param  array    $args Normalized: visible, short_label.
 * @return array<string,array{full:string,short:string,status:string}>
 */
function roci_text_size_labels( $all, $args ) {
    $last     = end( $all );
    $defaults = array();

    foreach ( $all as $step ) {
        $full = $step === $last
            /* translators: %s: the current text size, a whole-number percentage. */
            ? sprintf( __( 'Text size %s%%. Reset text size', 'rocinante' ), $step )
            /* translators: %s: the current text size, a whole-number percentage. */
            : sprintf( __( 'Text size %s%%. Make text larger', 'rocinante' ), $step );

        $short = '';
        if ( 'short' === $args['visible'] || ( 'short-step' === $args['visible'] && '100' === $step ) ) {
            $short = $args['short_label'];
        } elseif ( 'short-step' === $args['visible'] ) {
            $short = $args['short_label'] . ' ' . $step . '%';
        }

        $defaults[ $step ] = array(
            'full'   => $full,
            'short'  => $short,
            /* translators: %s: the new text size, a whole-number percentage. */
            'status' => sprintf( __( 'Text size %s%%', 'rocinante' ), $step ),
        );
    }

    $filtered = apply_filters( 'roci_text_size_labels', $defaults, $args );
    $filtered = is_array( $filtered ) ? $filtered : array();
    $labels   = array();

    foreach ( $defaults as $step => $d ) {
        $f = isset( $filtered[ $step ] ) && is_array( $filtered[ $step ] ) ? $filtered[ $step ] : array();

        $full   = isset( $f['full'] ) && is_string( $f['full'] ) && '' !== trim( $f['full'] ) ? trim( $f['full'] ) : $d['full'];
        $short  = 'none' !== $args['visible'] && isset( $f['short'] ) && is_string( $f['short'] ) ? trim( $f['short'] ) : $d['short'];
        $status = isset( $f['status'] ) && is_string( $f['status'] ) && '' !== trim( $f['status'] ) ? trim( $f['status'] ) : $d['status'];

        if ( '' !== $short && 0 !== strpos( $full, $short ) ) {
            $full = $short . '. ' . $full;
        }

        $labels[ $step ] = array( 'full' => $full, 'short' => $short, 'status' => $status );
    }

    return $labels;
}

/**
 * roci_text_size_toggle_markup()
 *
 * Internal. The button's markup. A child never calls it:
 * roci_text_size_toggle() (functions.php) always exists and delegates here
 * when this file is loaded.
 *
 * A real <button>. The visible glyph is a small and a large "A"
 * (aria-hidden). One screen-reader label per step states the current size and
 * the action ("Text size 115%. Make text larger"; the last step says "Reset
 * text size"); the inline CSS displays only the current one. Each label
 * carries the live-region text for its step in data-roci-text-size-status.
 * No aria-pressed: the label names the size and the action.
 *
 * 1.1.0 — $args:
 *   'visible'     'none' (default: the markup above, byte-identical to 1.0.0)
 *                 | 'short' (a visible "Text size")
 *                 | 'short-step' ("Text size" at 100%, "Text size 115%" /
 *                 "Text size 130%" at the other steps). Unknown → 'none'.
 *   'short_label' the short text, default "Text size".
 * With a visible mode, each step's label drops screen-reader-text (gaining
 * roci-text-size__label--visible) and holds two spans:
 *   <span class="roci-text-size__text">Text size 115%</span>
 *   <span class="screen-reader-text">. Make text larger</span>
 * The inline CSS still shows only the current step's label, and the label's
 * textContent is still the full wording, which text-size.js copies into
 * aria-label. The child styles .roci-text-size__text (gap, size).
 *
 * @param  string $class Extra class(es) for the button.
 * @param  array  $args  See above.
 * @return string
 */
function roci_text_size_toggle_markup( $class = '', $args = array() ) {
    $steps = array_keys( roci_text_size_steps() );
    if ( ! $steps ) {
        return '';
    }

    $all     = array_merge( array( '100' ), $steps );
    $classes = trim( 'roci-text-size ' . (string) $class );
    $args    = array(
        'visible'     => roci_text_size_visible_mode( $args ),
        'short_label' => is_array( $args ) && isset( $args['short_label'] ) && is_string( $args['short_label'] ) && '' !== trim( $args['short_label'] )
            ? trim( $args['short_label'] )
            : __( 'Text size', 'rocinante' ),
    );
    $words   = roci_text_size_labels( $all, $args );

    $labels = '';
    foreach ( $all as $step ) {
        $full  = $words[ $step ]['full'];
        $short = 'none' !== $args['visible'] ? $words[ $step ]['short'] : '';
        $attrs = ' data-roci-text-size-step="' . esc_attr( $step ) . '" data-roci-text-size-status="' . esc_attr( $words[ $step ]['status'] ) . '"';

        if ( '' === $short ) {
            $labels .= '<span class="screen-reader-text roci-text-size__label"' . $attrs . '>' . esc_html( $full ) . '</span>';
            continue;
        }

        // $full starts with $short (roci_text_size_labels() guarantees it).
        $rest    = (string) substr( $full, strlen( $short ) );
        $labels .= '<span class="roci-text-size__label roci-text-size__label--visible"' . $attrs . '>'
            . '<span class="roci-text-size__text">' . esc_html( $short ) . '</span>'
            . ( '' !== $rest ? '<span class="screen-reader-text">' . esc_html( $rest ) . '</span>' : '' )
            . '</span>';
    }

    return '<button type="button" class="' . esc_attr( $classes ) . '" data-roci-text-size>'
        . '<span class="roci-text-size__glyph" aria-hidden="true">'
        . '<span class="roci-text-size__a roci-text-size__a--sm">A</span>'
        . '<span class="roci-text-size__a roci-text-size__a--lg">A</span>'
        . '</span>'
        . $labels
        . '</button>';
}
