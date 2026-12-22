<?php
/**
 * Popup — the markup of one popup (roci-popups)
 *
 * Printed by roci_print_popups() (inc/popups/popups.php) at the foot of the
 * page. A native <dialog>: dist/js/popups.js opens it with showModal(), so the
 * browser keeps focus inside, makes the page behind inert and closes on Esc.
 * Without JavaScript it shows as a section of the page (:target, or the open
 * attribute after a form in it was posted).
 *
 * An override keeps: the <dialog>, its id, its name (aria-labelledby or
 * aria-label), .roci-popup__bar and data-roci-popup-close.
 *
 * $args: popup (roci_get_popup()), html (its content), open, preview, classes.
 *
 * File:    template-parts/popup.php
 * Version: 1.0.0
 * Updated: 2026-12-22
 *
 * @package ElRocinante
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$roci_popup = isset( $args['popup'] ) ? $args['popup'] : null;

if ( ! $roci_popup ) {
    return;
}

$roci_popup_id  = 'popup-' . $roci_popup['slug'];
$roci_popup_set = $roci_popup['settings'];
$roci_has_title = '' !== trim( $roci_popup['title'] );
?>
<dialog class="<?php echo roci_class_attr( $args['classes'] ); ?>" id="<?php echo esc_attr( $roci_popup_id ); ?>"<?php echo $roci_has_title ? ' aria-labelledby="' . esc_attr( $roci_popup_id . '-title' ) . '"' : ' aria-label="' . esc_attr__( 'Popup', 'rocinante' ) . '"'; ?><?php echo $roci_popup_set['backdrop'] ? '' : ' data-roci-popup-static'; ?><?php echo $args['preview'] ? ' data-roci-popup-preview' : ''; ?><?php echo $args['open'] ? ' open' : ''; ?>>
    <div class="roci-popup__bar">
        <?php if ( $roci_has_title ) : ?>
            <h2 class="roci-popup__title<?php echo $roci_popup_set['hide_title'] ? ' screen-reader-text' : ''; ?>" id="<?php echo esc_attr( $roci_popup_id . '-title' ); ?>"><?php echo esc_html( $roci_popup['title'] ); ?></h2>
        <?php endif; ?>
        <button type="button" class="roci-popup__close" data-roci-popup-close aria-label="<?php echo esc_attr( $roci_popup_set['close_label'] ); ?>">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
        <a class="roci-popup__back" href="#main-content"><?php echo esc_html( $roci_popup_set['close_label'] ); ?></a>
    </div>
    <div class="roci-popup__body">
<?php echo $args['html']; // Rendered blocks and shortcodes, as the_content prints them. ?>

    </div>
</dialog>
