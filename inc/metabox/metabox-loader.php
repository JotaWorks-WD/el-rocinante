<?php
/**
 * Metabox Loader
 *
 * Loads all Meta Box field definition files for El Rocinante.
 * Add new field files here as post types and components are registered.
 *
 * File:    inc/metabox/metabox-loader.php
 * Version: 1.3.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

// ============================================================
// METABOX FIELD LOADERS
// ============================================================

require_once get_template_directory() . '/inc/metabox/metabox-registration.php';
require_once get_template_directory() . '/inc/metabox/metabox-readers.php';
require_once get_template_directory() . '/inc/metabox/metabox-seo-fields.php';
require_once get_template_directory() . '/inc/metabox/metabox-seo-preview.php';
require_once get_template_directory() . '/inc/metabox/seo-health-rules.php';
require_once get_template_directory() . '/inc/metabox/metabox-seo-health.php';
if ( defined( 'WP_CLI' ) && WP_CLI ) {
    require_once get_template_directory() . '/inc/metabox/seo-health-cli.php'; // 8.40.0
}
require_once get_template_directory() . '/inc/metabox/metabox-schema-fields.php';
require_once get_template_directory() . '/inc/metabox/metabox-faq-fields.php';
require_once get_template_directory() . '/inc/metabox/metabox-updated-fields.php';