<?php

declare(strict_types=1);

namespace AAPG\Repository;

final class HistoryRepository
{
    /**
     * @param array<int, string> $warnings
     */
    public function create(int $template_id, ?int $cluster_id, ?int $page_id, string $status, int $changed_fields, array $warnings = [], ?string $scheduled_publish_at = null): int
    {
        global $wpdb;

        $wpdb->insert($wpdb->prefix . 'aapg_generations', [
            'template_id' => $template_id,
            'cluster_id' => $cluster_id,
            'page_id' => $page_id,
            'status' => $status,
            'changed_fields' => $changed_fields,
            'warnings' => wp_json_encode($warnings, JSON_UNESCAPED_UNICODE),
            'generated_at' => current_time('mysql'),
            'scheduled_publish_at' => $scheduled_publish_at,
        ], ['%d', '%d', '%d', '%s', '%d', '%s', '%s', '%s']);

        return (int) $wpdb->insert_id;
    }

    /**
     * @return array<int, object>
     */
    public function latest(int $limit = 100): array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'aapg_generations';

        return $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} ORDER BY generated_at DESC, id DESC LIMIT %d", $limit));
    }
}
