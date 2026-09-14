<?php
/**
 * Plugin Name: ACF AI Page Generator
 * Description: Creates and updates WordPress pages from ACF templates with AI-generated text content.
 * Version: 0.3.2
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Author: Page Automation
 * Text Domain: acf-ai-page-generator
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('AAPG_VERSION', '0.3.2');
define('AAPG_FILE', __FILE__);
define('AAPG_PATH', plugin_dir_path(__FILE__));
define('AAPG_URL', plugin_dir_url(__FILE__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'AAPG\\';

    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $relative = str_replace('\\', DIRECTORY_SEPARATOR, $relative);
    $file = AAPG_PATH . 'includes' . DIRECTORY_SEPARATOR . $relative . '.php';

    if (is_readable($file)) {
        require_once $file;
    }
});

register_activation_hook(__FILE__, ['AAPG\\Activator', 'activate']);
register_deactivation_hook(__FILE__, ['AAPG\\Plugin', 'deactivate']);

add_action('plugins_loaded', static function (): void {
    AAPG\Plugin::instance()->boot();
});
