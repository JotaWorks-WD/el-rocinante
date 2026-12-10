<?php
/**
 * Theme Settings — Loader
 *
 * Requires all theme-settings sub-files in dependency order. Required once
 * from functions.php (the THEME SETTINGS banner).
 *
 * File:    inc/theme-settings/settings-loader.php
 * Version: 1.1.2
 * Updated: 2026-12-10
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/settings-sanitize.php';
require_once __DIR__ . '/settings-register.php';
require_once __DIR__ . '/settings-page.php';
require_once __DIR__ . '/settings-ajax.php';
