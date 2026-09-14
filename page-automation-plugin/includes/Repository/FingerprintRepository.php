<?php

declare(strict_types=1);

namespace AAPG\Repository;

final class FingerprintRepository
{
    /**
     * @param array<int, string> $fingerprint
     */
    public function save(int $generation_id, int $template_id, string $field_path, array $fingerprint): void
    {
        global $wpdb;

        $wpdb->insert($wpdb->prefix . 'aapg_fingerprints', [
            'generation_id' => $generation_id,
            'template_id' => $template_id,
            'field_path' => $field_path,
            'fingerprint' => wp_json_encode($fingerprint),
            'created_at' => current_time('mysql'),
        ], ['%d', '%d', '%s', '%s', '%s']);
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function list_for_field(int $template_id, string $field_path): array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'aapg_fingerprints';
        $rows = $wpdb->get_results($wpdb->prepare("SELECT fingerprint FROM {$table} WHERE template_id = %d AND field_path = %s ORDER BY id DESC LIMIT 200", $template_id, $field_path));

        return array_map(static function (object $row): array {
            $decoded = json_decode((string) $row->fingerprint, true);
            return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
        }, $rows);
    }
}
