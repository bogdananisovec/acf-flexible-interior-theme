<?php

declare(strict_types=1);

namespace AAPG\ACF;

final class StructureAnalyzer
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function analyze_page(int $post_id): array
    {
        $groups = acf_get_field_groups(['post_id' => $post_id]);
        $tree = [];

        foreach ($groups as $group) {
            $fields = acf_get_fields($group['key']) ?: [];
            foreach ($fields as $field) {
                $tree[] = $this->analyze_field($field, $post_id, $field['name'] ?? '');
            }
        }

        return $tree;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    private function analyze_field(array $field, int $post_id, string $path): array
    {
        $type = (string) ($field['type'] ?? 'unknown');
        $node = [
            'key' => $field['key'] ?? '',
            'name' => $field['name'] ?? '',
            'label' => $field['label'] ?? $field['name'] ?? '',
            'type' => $type,
            'path' => $path,
            'ai_editable' => $this->is_ai_editable($field),
            'children' => [],
        ];

        if ($type === 'flexible_content' && is_array($field['layouts'] ?? null)) {
            foreach ($field['layouts'] as $layout) {
                $layout_name = (string) ($layout['name'] ?? $layout['key'] ?? 'layout');
                $layout_node = [
                    'key' => $layout['key'] ?? $layout_name,
                    'name' => $layout_name,
                    'label' => $layout['label'] ?? $layout_name,
                    'type' => 'layout',
                    'path' => trim($path . '.' . $layout_name, '.'),
                    'ai_editable' => false,
                    'children' => [],
                ];

                foreach (($layout['sub_fields'] ?? []) as $sub_field) {
                    $child_name = (string) ($sub_field['name'] ?? '');
                    $layout_node['children'][] = $this->analyze_field($sub_field, $post_id, trim($path . '.' . $layout_name . '.' . $child_name, '.'));
                }

                $node['children'][] = $layout_node;
            }

            return $node;
        }

        foreach (($field['sub_fields'] ?? []) as $sub_field) {
            $child_name = (string) ($sub_field['name'] ?? '');
            $node['children'][] = $this->analyze_field($sub_field, $post_id, trim($path . '.' . $child_name, '.'));
        }

        return $node;
    }

    /**
     * Technical fields control rendering and must never be rewritten by AI.
     *
     * @param array<string, mixed> $field
     */
    private function is_ai_editable(array $field): bool
    {
        $type = (string) ($field['type'] ?? '');
        $name = sanitize_key((string) ($field['name'] ?? ''));

        if (! in_array($type, ['text', 'textarea', 'wysiwyg'], true)) {
            return false;
        }

        $blocked = [
            'admin_title',
            'section_id',
            'section_class',
            'anchor_text',
            'source_home_section_id',
            'source_section_id',
            'form_class',
            'css_class',
        ];

        if (in_array($name, $blocked, true)) {
            return false;
        }

        return ! preg_match('/(?:^|_)(?:id|slug|class)$/', $name);
    }
}
