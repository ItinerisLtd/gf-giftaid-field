<?php
/**
 * Plugin Name:       Gravity Forms Gift Aid field
 * Plugin URI:        https://www.itineris.co.uk/
 * Description:       Gift aid field for Gravity Forms
 * x-release-please-start-version
 * Version:           2.0.0
 * x-release-please-end
 * Author:            Itineris Limited
 * Author URI:        https://www.itineris.co.uk/
 * Requires at least: 7.2
 * Requires PHP:      8.4
 * Text Domain:       itineris-gf-giftaid-field
 */

declare(strict_types=1);

namespace Itineris\GfGiftaidField;

use Itineris\GfGiftaidField\GfGiftAidField;

// If this file is called directly, abort.
if (! defined('WPINC')) {
    die;
}

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

add_action('gform_loaded', function (): void {
    GfGiftAidField::run();
}, 5);
