<?php

declare(strict_types=1);

namespace AAPG;

final class Activator
{
    public static function activate(): void
    {
        self::create_tables();
        self::create_default_options();
    }

    private static function create_tables(): void
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();
        $clusters = $wpdb->prefix . 'aapg_clusters';
        $generations = $wpdb->prefix . 'aapg_generations';
        $fingerprints = $wpdb->prefix . 'aapg_fingerprints';
        $batches = $wpdb->prefix . 'aapg_batches';
        $logs = $wpdb->prefix . 'aapg_logs';

        dbDelta("CREATE TABLE {$clusters} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            template_id BIGINT UNSIGNED NOT NULL,
            topic VARCHAR(255) NOT NULL,
            region VARCHAR(255) NOT NULL,
            keywords TEXT NULL,
            unique_facts TEXT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'unused',
            reserved_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            PRIMARY KEY  (id),
            KEY template_status (template_id, status)
        ) {$charset};");

        dbDelta("CREATE TABLE {$generations} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            template_id BIGINT UNSIGNED NOT NULL,
            cluster_id BIGINT UNSIGNED NULL,
            page_id BIGINT UNSIGNED NULL,
            status VARCHAR(32) NOT NULL,
            changed_fields INT UNSIGNED NOT NULL DEFAULT 0,
            warnings LONGTEXT NULL,
            generated_at DATETIME NOT NULL,
            scheduled_publish_at DATETIME NULL,
            published_at DATETIME NULL,
            PRIMARY KEY  (id),
            KEY template_generated (template_id, generated_at),
            KEY status_generated (status, generated_at)
        ) {$charset};");

        dbDelta("CREATE TABLE {$fingerprints} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            generation_id BIGINT UNSIGNED NOT NULL,
            template_id BIGINT UNSIGNED NOT NULL,
            field_path VARCHAR(512) NOT NULL,
            fingerprint LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY template_field (template_id, field_path(191))
        ) {$charset};");

        dbDelta("CREATE TABLE {$batches} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            template_id BIGINT UNSIGNED NOT NULL,
            total INT UNSIGNED NOT NULL,
            completed INT UNSIGNED NOT NULL DEFAULT 0,
            failed INT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(32) NOT NULL DEFAULT 'queued',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY status_created (status, created_at)
        ) {$charset};");

        dbDelta("CREATE TABLE {$logs} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            level VARCHAR(20) NOT NULL,
            source VARCHAR(80) NOT NULL,
            message TEXT NOT NULL,
            context LONGTEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY level_created (level, created_at),
            KEY source_created (source, created_at)
        ) {$charset};");
    }

    private static function create_default_options(): void
    {
        add_option('aapg_settings', [
            'provider' => 'openai',
            'openai_api_key' => '',
            'openai_model' => 'gpt-5.4-mini',
            'anthropic_api_key' => '',
            'anthropic_model' => 'claude-sonnet-4-5',
			'deepseek_api_key' => '',
			'deepseek_model' => 'deepseek-v4-flash',
            'ai_timeout_seconds' => 60,
            'uniqueness_threshold' => 78,
            'uniqueness_retries' => 2,
            'max_extra_wysiwyg_blocks' => 2,
            'enable_extra_wysiwyg_blocks' => false,
            'publish_distribution' => 'even_with_jitter',
        ]);

        update_option('aapg_db_version', AAPG_VERSION, false);
    }
}
