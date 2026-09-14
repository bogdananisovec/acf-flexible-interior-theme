<?php

declare(strict_types=1);

namespace AAPG\Repository;

final class BatchRepository
{
    public function create(int $template_id, int $total): int
    {
        global $wpdb;

        $wpdb->insert($wpdb->prefix . 'aapg_batches', [
            'template_id' => $template_id,
            'total' => $total,
            'completed' => 0,
            'failed' => 0,
            'status' => 'queued',
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql'),
        ], ['%d', '%d', '%d', '%d', '%s', '%s', '%s']);

        return (int) $wpdb->insert_id;
    }

    public function mark_completed(int $batch_id): void
    {
        $this->increment($batch_id, 'completed');
    }

    public function mark_failed(int $batch_id): void
    {
        $this->increment($batch_id, 'failed');
    }

    /**
     * @return array<int, object>
     */
    public function latest(int $limit = 20): array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'aapg_batches';

        return $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit));
    }

    private function increment(int $batch_id, string $column): void
    {
        global $wpdb;

        if (! in_array($column, ['completed', 'failed'], true)) {
            return;
        }

        $table = $wpdb->prefix . 'aapg_batches';
        $wpdb->query($wpdb->prepare("UPDATE {$table} SET {$column} = {$column} + 1, updated_at = %s WHERE id = %d", current_time('mysql'), $batch_id));

        $row = $wpdb->get_row($wpdb->prepare("SELECT total, completed, failed FROM {$table} WHERE id = %d", $batch_id));
        if ($row && ((int) $row->completed + (int) $row->failed) >= (int) $row->total) {
            $status = (int) $row->failed > 0 ? 'finished_with_errors' : 'finished';
            $wpdb->update($table, ['status' => $status, 'updated_at' => current_time('mysql')], ['id' => $batch_id], ['%s', '%s'], ['%d']);
        } else {
            $wpdb->update($table, ['status' => 'running', 'updated_at' => current_time('mysql')], ['id' => $batch_id], ['%s', '%s'], ['%d']);
        }
    }
}
