<?php
/**
 * Template Part — Get directions link
 *
 * Rendered by roci_directions_link(), which has already resolved the URL
 * (never empty here) and the arguments:
 *   $args['url']    the roci_directions_url() link
 *   $args['label']  the link text (plain)
 *   $args['style']  'button' | 'link'
 *   $args['icon']   bool: the line "directions" icon before the text
 *   $args['class']  extra class(es)
 *
 * Opens in a new tab (jw_link_atts()) with the screen-reader new-tab note
 * (jw_new_tab_note()). Styled by components/_directions.scss at :where()
 * specificity, roles only, so a child's rule on .roci-directions wins. A child
 * overriding this part keeps the new-tab note.
 *
 * File:    template-parts/directions-link.php
 * Version: 1.0.0
 * Updated: 2026-12-21
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

$roci_url = isset( $args['url'] ) ? (string) $args['url'] : '';
if ( '' === $roci_url ) {
    return;
}

$roci_style   = isset( $args['style'] ) && 'link' === $args['style'] ? 'link' : 'button';
$roci_classes = trim( 'roci-directions roci-directions--' . $roci_style . ' ' . ( isset( $args['class'] ) ? (string) $args['class'] : '' ) );
$roci_icon    = ! empty( $args['icon'] ) && function_exists( 'roci_icon' ) ? roci_icon( 'directions', 'roci-directions__icon' ) : '';
?>
<a class="<?php echo esc_attr( $roci_classes ); ?>" href="<?php echo esc_url( $roci_url ); ?>"<?php echo jw_link_atts( $roci_url ); ?>><?php echo $roci_icon; ?><span class="roci-directions__text"><?php echo esc_html( isset( $args['label'] ) ? (string) $args['label'] : '' ); ?></span><?php echo jw_new_tab_note( $roci_url ); ?></a>
