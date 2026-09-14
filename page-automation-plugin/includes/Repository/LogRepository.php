<?php

declare(strict_types=1);

namespace AAPG\Repository;

final class LogRepository
{
    /**
     * @param array<string, mixed> $context
     */
    public function add(string $level, string $source, string $message, array $context = []): void
    {
        global $wpdb;

        $wpdb->insert($wpdb->prefix . 'aapg_logs', [
            'level' => sanitize_key($level),
            'source' => sanitize_key($source),
            'message' => $message,
            'context' => $context === [] ? null : wp_json_encode($context, JSON_UNESCAPED_UNICODE),
            'created_at' => current_time('mysql'),
        ], ['%s', '%s', '%s', '%s', '%s']);
    }

    /**
     * @return array<int, object>
     */
    public function latest(int $limit = 200): array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'aapg_logs';

        return $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit));
    }
}
