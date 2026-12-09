<?php

/**
 * Plugin Name:       Rookflare
 * Plugin URI:        https://rookflare.com/integrations/wordpress/
 * Description:       Starts a Rookflare website check after WordPress updates core, plugins or themes.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Rookflare
 * Author URI:        https://rookflare.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rookflare
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

const ROOKFLARE_VERSION = '1.0.0';
const ROOKFLARE_FILE = __FILE__;

require_once __DIR__ . '/autoload.php';

register_deactivation_hook(__FILE__, [Rookflare\Plugin::class, 'deactivate']);

Rookflare\Plugin::boot();
