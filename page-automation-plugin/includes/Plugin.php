<?php

declare(strict_types=1);

namespace AAPG;

use AAPG\Admin\AdminMenu;
use AAPG\Queue\Scheduler;

final class Plugin
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function boot(): void
    {
        load_plugin_textdomain('acf-ai-page-generator', false, dirname(plugin_basename(AAPG_FILE)) . '/languages');

        if (! $this->meets_requirements()) {
            add_action('admin_notices', [$this, 'render_requirements_notice']);
            return;
        }

        if (get_option('aapg_db_version') !== AAPG_VERSION) {
            Activator::activate();
            update_option('aapg_db_version', AAPG_VERSION, false);
            Scheduler::reschedule();
        }

        (new AdminMenu())->register();
        (new Scheduler())->register();
        Scheduler::ensure_event();
    }

    public static function deactivate(): void
    {
        Scheduler::clear_events();
    }

    public function render_requirements_notice(): void
    {
        if (! current_user_can('activate_plugins')) {
            return;
        }

        echo '<div class="notice notice-error"><p>';
        echo esc_html__('ACF AI Page Generator requires WordPress 6.0+, PHP 8.0+, and ACF PRO with Flexible Content support.', 'acf-ai-page-generator');
        echo '</p></div>';
    }

    private function meets_requirements(): bool
    {
        global $wp_version;

        if (version_compare(PHP_VERSION, '8.0', '<')) {
            return false;
        }

        if (isset($wp_version) && version_compare((string) $wp_version, '6.0', '<')) {
            return false;
        }

        return function_exists('acf_get_field_groups') && function_exists('acf_get_fields');
    }
}
