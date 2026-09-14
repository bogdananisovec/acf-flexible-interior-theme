<?php

declare(strict_types=1);

namespace AAPG\Repository;

final class ClusterRepository
{
    public function create(int $template_id, string $topic, string $region, string $keywords = '', string $unique_facts = ''): int
    {
        global $wpdb;

        $wpdb->insert($wpdb->prefix . 'aapg_clusters', [
            'template_id' => $template_id,
            'topic' => $topic,
            'region' => $region,
            'keywords' => $keywords,
            'unique_facts' => $unique_facts,
            'status' => 'unused',
            'created_at' => current_time('mysql'),
        ], ['%d', '%s', '%s', '%s', '%s', '%s', '%s']);

        return (int) $wpdb->insert_id;
    }

    /**
     * @return array<int, object>
     */
    public function list(int $template_id = 0, string $status = ''): array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'aapg_clusters';
        $where = ['1=1'];
        $args = [];

        if ($template_id > 0) {
            $where[] = 'template_id = %d';
            $args[] = $template_id;
        }

        if ($status !== '') {
            $where[] = 'status = %s';
            $args[] = $status;
        }

        $sql = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . ' ORDER BY id ASC LIMIT 500';

        return $args === [] ? $wpdb->get_results($sql) : $wpdb->get_results($wpdb->prepare($sql, $args));
    }

    public function claim_unused(int $template_id): ?object
    {
        global $wpdb;

        $table = $wpdb->prefix . 'aapg_clusters';
        $wpdb->query($wpdb->prepare(
            "UPDATE {$table} SET status = 'unused', reserved_at = NULL WHERE status = 'processing' AND reserved_at < %s",
            gmdate('Y-m-d H:i:s', time() - (2 * HOUR_IN_SECONDS))
        ));
        $wpdb->query('START TRANSACTION');

        try {
            $cluster = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$table} WHERE template_id = %d AND status = 'unused' ORDER BY id ASC LIMIT 1 FOR UPDATE",
                $template_id
            ));

            if (! $cluster) {
                $wpdb->query('COMMIT');
                return null;
            }

            $updated = $wpdb->update(
                $table,
                ['status' => 'processing', 'reserved_at' => current_time('mysql', true)],
                ['id' => (int) $cluster->id, 'status' => 'unused'],
                ['%s', '%s'],
                ['%d', '%s']
            );

            if ($updated !== 1) {
                $wpdb->query('ROLLBACK');
                return null;
            }

            $wpdb->query('COMMIT');
            $cluster->status = 'processing';

            return $cluster;
        } catch (\Throwable $e) {
            $wpdb->query('ROLLBACK');
            throw $e;
        }
    }

    public function release(int $cluster_id): void
    {
        global $wpdb;

        $wpdb->update(
            $wpdb->prefix . 'aapg_clusters',
            ['status' => 'unused', 'reserved_at' => null],
            ['id' => $cluster_id, 'status' => 'processing'],
            ['%s', '%s'],
            ['%d', '%s']
        );
    }

    public function mark_used(int $cluster_id): void
    {
        global $wpdb;

        $wpdb->update($wpdb->prefix . 'aapg_clusters', [
            'status' => 'used',
            'reserved_at' => null,
            'used_at' => current_time('mysql'),
        ], ['id' => $cluster_id, 'status' => 'processing'], ['%s', '%s', '%s'], ['%d', '%s']);
    }
}
