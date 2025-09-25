<?php
/**
 * Plugin Name: Invette Survey
 * Description: Dynamiczny system ankiet dla WooCommerce i WordPress.
 * Version: 1.2.0
 * Author: Wojciech Borys
 * Author URI: https://invette.dev/
 */

if (!defined('ABSPATH')) exit;

define('INVETTE_SURVEY_FILE', __FILE__);
define('INVETTE_SURVEY_PATH', plugin_dir_path(__FILE__));
define('INVETTE_SURVEY_URL', plugin_dir_url(__FILE__));

// Autoloader
require __DIR__ . '/vendor/autoload.php';

register_activation_hook(__FILE__, [Invette\Survey\Installer::class, 'install']);

// Bootstrap 
add_action('plugins_loaded', function () {
    $plugin = new Invette\Survey\Plugin();
    $plugin->init();
});
