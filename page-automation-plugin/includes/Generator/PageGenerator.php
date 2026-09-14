<?php

declare(strict_types=1);

namespace AAPG\Generator;

use AAPG\ACF\StructureAnalyzer;
use AAPG\AI\ProviderFactory;
use AAPG\Content\HtmlTextTree;
use AAPG\Content\StyleContextExtractor;
use AAPG\Content\UniquenessChecker;
use AAPG\Repository\ClusterRepository;
use AAPG\Repository\FingerprintRepository;
use AAPG\Repository\HistoryRepository;
use AAPG\Repository\LogRepository;
use AAPG\SEO\SeoMetaWriter;
use AAPG\Settings;
use Throwable;

final class PageGenerator
{
    private Settings $settings;
    private ClusterRepository $clusters;
    private HistoryRepository $history;
    private FingerprintRepository $fingerprints;
    private LogRepository $logs;
    private PromptBuilder $prompts;
    private UniquenessChecker $uniqueness;
    private HtmlTextTree $html_tree;

    public function __construct()
    {
        $this->settings = new Settings();
        $this->clusters = new ClusterRepository();
        $this->history = new HistoryRepository();
        $this->fingerprints = new FingerprintRepository();
        $this->logs = new LogRepository();
        $this->prompts = new PromptBuilder();
        $this->uniqueness = new UniquenessChecker();
        $this->html_tree = new HtmlTextTree();
    }

    public function generate_one(int $template_id, string $status = 'draft', ?string $publish_at = null): int
    {
        return $this->generate($template_id, $status, false, $publish_at);
    }

    public function generate_preview(int $template_id): int
    {
        return $this->generate($template_id, 'draft', true);
    }

    public function generate_existing_preview(int $target_id): int
    {
        $target = get_post($target_id);

        if (! $target || ! in_array($target->post_type, ['page', 'post'], true)) {
            throw new \RuntimeException(__('Target content was not found.', 'acf-ai-page-generator'));
        }

        $preview_id = $this->generate($target_id, 'draft', true, null, true);
        update_post_meta($preview_id, '_aapg_update_target_id', $target_id);
        update_post_meta($preview_id, '_aapg_target_modified_gmt', (string) $target->post_modified_gmt);

        return $preview_id;
    }

    /**
     * @param array<string, string> $edited_changes
     */
    public function confirm_preview(int $page_id, string $status, array $edited_changes = []): void
    {
        $cluster_id = (int) get_post_meta($page_id, '_aapg_preview_cluster_id', true);
        $template_id = (int) get_post_meta($page_id, '_aapg_template_id', true);
        $changes = get_post_meta($page_id, '_aapg_preview_changes', true);
        $warnings = get_post_meta($page_id, '_aapg_preview_warnings', true);

        if ($cluster_id <= 0 || $template_id <= 0) {
            throw new \RuntimeException(__('Preview metadata is missing.', 'acf-ai-page-generator'));
        }

        if (is_array($changes) && $edited_changes !== []) {
            foreach ($edited_changes as $path => $new_value) {
                if (isset($changes[$path]) && is_array($changes[$path])) {
                    $changes[$path]['new'] = $new_value;
                }
            }
            update_post_meta($page_id, '_aapg_preview_changes', $changes);
        }

		$target_id = (int) get_post_meta($page_id, '_aapg_update_target_id', true);
		$apply_id  = $target_id > 0 ? $target_id : $page_id;

		if ($target_id > 0) {
			$target = get_post($target_id);
			$expected_modified = (string) get_post_meta($page_id, '_aapg_target_modified_gmt', true);

			if (! $target || ! in_array($target->post_type, ['page', 'post'], true)) {
				throw new \RuntimeException(__('The original content no longer exists.', 'acf-ai-page-generator'));
			}

			if ($expected_modified !== '' && $expected_modified !== (string) $target->post_modified_gmt) {
				throw new \RuntimeException(__('The original content changed after preview generation. Generate a new preview to avoid overwriting newer edits.', 'acf-ai-page-generator'));
			}

			$backup_id = $this->create_backup_snapshot($target_id);
			$warnings = is_array($warnings) ? $warnings : [];
			$warnings[] = sprintf('Backup post #%d created before updating existing content.', $backup_id);
		}

		if (is_array($changes)) {
			$this->apply_preview_changes($template_id, $apply_id, $changes);

			$this->apply_structural_changes($apply_id, $changes);

			$seo_title = isset($changes['seo.title']) && is_array($changes['seo.title'])
				? (string) ($changes['seo.title']['new'] ?? '')
				: (string) get_post_meta($apply_id, '_yoast_wpseo_title', true);
			$seo_description = isset($changes['seo.description']) && is_array($changes['seo.description'])
				? (string) ($changes['seo.description']['new'] ?? '')
				: (string) get_post_meta($apply_id, '_yoast_wpseo_metadesc', true);

			if (isset($changes['seo.title']) || isset($changes['seo.description'])) {
				(new SeoMetaWriter())->write($apply_id, $seo_title, $seo_description);
			}
		}

		if ($target_id <= 0) {
			wp_update_post([
				'ID' => $page_id,
				'post_status' => $status,
			]);
		}

		$history_status = $target_id > 0 ? 'updated_existing' : (empty($warnings) ? 'success' : 'needs_review');
		$generation_id = $this->history->create($template_id, $cluster_id, $apply_id, $history_status, is_array($changes) ? count($changes) : 0, is_array($warnings) ? $warnings : []);

        if (is_array($changes)) {
            foreach ($changes as $path => $change) {
                if (is_array($change) && isset($change['new'])) {
                    $this->fingerprints->save($generation_id, $template_id, (string) $path, $this->uniqueness->fingerprint((string) $change['new']));
                }
            }
        }

        $this->clusters->mark_used($cluster_id);

		if ($target_id > 0) {
			wp_trash_post($page_id);
			return;
		}

        delete_post_meta($page_id, '_aapg_preview_cluster_id');
        delete_post_meta($page_id, '_aapg_preview_changes');
        delete_post_meta($page_id, '_aapg_preview_warnings');
    }

    public function reject_preview(int $page_id): void
    {
        $cluster_id = (int) get_post_meta($page_id, '_aapg_preview_cluster_id', true);
        if ($cluster_id > 0) {
            $this->clusters->release($cluster_id);
        }
        wp_trash_post($page_id);
    }

    private function generate(int $template_id, string $status, bool $preview, ?string $publish_at = null, bool $fill_empty = false): int
    {
        $cluster = $this->clusters->claim_unused($template_id);
        if (! $cluster) {
            throw new \RuntimeException(__('No unused clusters found for this template.', 'acf-ai-page-generator'));
        }

        $settings = $this->settings->all();
        $api_key = $this->settings->api_key();
        if ($api_key === '') {
            throw new \RuntimeException(__('AI API key is empty. Save it in plugin settings first.', 'acf-ai-page-generator'));
        }

        $provider = (new ProviderFactory())->make((string) $settings['provider'], $api_key, $this->settings->model(), (int) $settings['ai_timeout_seconds']);
        $page_id = $this->clone_page($template_id, $cluster, $status, $publish_at);
        $selected = $this->selected_paths($template_id);
        $changed = 0;
        $warnings = [];
        $generated = [];

        try {
            $fields = $this->acf_get_fields_for_id($template_id);
            foreach ($fields as $field) {
                $changed += $this->generate_field($provider, $template_id, $page_id, $field, (string) ($field['name'] ?? ''), $cluster, $selected, $generated, $warnings, $fill_empty);
            }
			$changed += $this->maybe_add_extra_wysiwyg_blocks($provider, $template_id, $page_id, $fields, $cluster, $generated, $warnings);

			$current_seo_title = (string) get_post_meta($template_id, '_yoast_wpseo_title', true);
			$current_seo_description = (string) get_post_meta($template_id, '_yoast_wpseo_metadesc', true);
			$seo_title = $current_seo_title;
			$seo_description = $current_seo_description;
            if (in_array('seo.title', $selected, true)) {
                $seo_title = $provider->generate(['prompt' => $this->prompts->seo_prompt('SEO title', $cluster, 40, 60)]);
                $generated['seo.title'] = ['label' => 'SEO title', 'old' => $current_seo_title, 'new' => $seo_title];
                $changed++;
            }
            if (in_array('seo.description', $selected, true)) {
                $seo_description = $provider->generate(['prompt' => $this->prompts->seo_prompt('meta description', $cluster, 120, 160)]);
                $generated['seo.description'] = ['label' => 'Meta description', 'old' => $current_seo_description, 'new' => $seo_description];
                $changed++;
            }
            if (isset($generated['seo.title']) || isset($generated['seo.description'])) {
                (new SeoMetaWriter())->write($page_id, $seo_title, $seo_description);
            }

            if ($preview) {
                update_post_meta($page_id, '_aapg_template_id', $template_id);
                update_post_meta($page_id, '_aapg_preview_cluster_id', (int) $cluster->id);
                update_post_meta($page_id, '_aapg_preview_changes', $generated);
                update_post_meta($page_id, '_aapg_preview_warnings', $warnings);
                $this->history->create($template_id, (int) $cluster->id, $page_id, 'preview', $changed, $warnings);

                return $page_id;
            }

            $generation_id = $this->history->create($template_id, (int) $cluster->id, $page_id, $warnings === [] ? 'success' : 'needs_review', $changed, $warnings, $publish_at);
            foreach ($generated as $path => $change) {
                $text = is_array($change) ? (string) ($change['new'] ?? '') : (string) $change;
                $this->fingerprints->save($generation_id, $template_id, (string) $path, $this->uniqueness->fingerprint($text));
            }

            $this->clusters->mark_used((int) $cluster->id);

            return $page_id;
        } catch (Throwable $e) {
            $this->clusters->release((int) $cluster->id);
            $this->history->create($template_id, (int) $cluster->id, $page_id, 'error', $changed, [$e->getMessage()]);
            $this->logs->add('error', 'generation', $e->getMessage(), [
                'template_id' => $template_id,
                'cluster_id' => (int) $cluster->id,
                'page_id' => $page_id,
                'changed_fields' => $changed,
            ]);
            throw $e;
        }
    }

    private function clone_page(int $template_id, object $cluster, string $status, ?string $publish_at = null): int
    {
        $template = get_post($template_id);
        if (! $template) {
            throw new \RuntimeException(__('Template page not found.', 'acf-ai-page-generator'));
        }

        $title = trim((string) $cluster->topic . ' ' . (string) $cluster->region);
        $post_data = [
            'post_type' => $template->post_type,
            'post_status' => $status,
            'post_title' => $title,
            'post_name' => sanitize_title($title),
            'post_content' => $template->post_content,
            'post_excerpt' => $template->post_excerpt,
            'post_parent' => $template->post_parent,
            'menu_order' => $template->menu_order,
            'comment_status' => $template->comment_status,
            'ping_status' => $template->ping_status,
            'page_template' => get_page_template_slug($template_id),
        ];

        if ($status === 'future' && $publish_at !== null) {
            $post_data['post_date'] = $publish_at;
            $post_data['post_date_gmt'] = get_gmt_from_date($publish_at);
        }

        $post_id = wp_insert_post($post_data, true);

        if (is_wp_error($post_id)) {
            throw new \RuntimeException($post_id->get_error_message());
        }

		$this->copy_post_meta($template_id, (int) $post_id);

        return (int) $post_id;
    }

	private function create_backup_snapshot(int $source_id): int
	{
		$source = get_post($source_id);

		if (! $source) {
			throw new \RuntimeException(__('Unable to create a backup: source content was not found.', 'acf-ai-page-generator'));
		}

		$backup_id = wp_insert_post([
			'post_type' => $source->post_type,
			'post_status' => 'draft',
			'post_title' => sprintf('[AAPG backup %s] %s', current_time('Y-m-d H:i'), $source->post_title),
			'post_content' => $source->post_content,
			'post_excerpt' => $source->post_excerpt,
			'post_parent' => $source->post_parent,
			'menu_order' => $source->menu_order,
			'comment_status' => 'closed',
			'ping_status' => 'closed',
			'page_template' => get_page_template_slug($source_id),
		], true);

		if (is_wp_error($backup_id)) {
			throw new \RuntimeException($backup_id->get_error_message());
		}

		$this->copy_post_meta($source_id, (int) $backup_id);
		$this->copy_taxonomies($source_id, (int) $backup_id, $source->post_type);
		update_post_meta((int) $backup_id, '_aapg_backup_for', $source_id);
		update_post_meta((int) $backup_id, '_aapg_backup_created_at', current_time('mysql'));

		return (int) $backup_id;
	}

	private function copy_taxonomies(int $source_id, int $target_id, string $post_type): void
	{
		foreach (get_object_taxonomies($post_type) as $taxonomy) {
			$term_ids = wp_get_object_terms($source_id, $taxonomy, ['fields' => 'ids']);
			if (! is_wp_error($term_ids)) {
				wp_set_object_terms($target_id, array_map('intval', $term_ids), $taxonomy, false);
			}
		}
	}

	private function copy_post_meta(int $source_id, int $target_id): void
	{
		foreach (get_post_meta($source_id) as $key => $values) {
			if (in_array($key, ['_edit_lock', '_edit_last'], true) || str_starts_with((string) $key, '_aapg_')) {
				continue;
			}

			delete_post_meta($target_id, $key);
			foreach ($values as $value) {
				add_post_meta($target_id, $key, maybe_unserialize($value));
			}
		}
	}

    /**
     * @return array<int, array<string, mixed>>
     */
    private function acf_get_fields_for_id(int $post_id): array
    {
        $tree = [];
        $groups = acf_get_field_groups(['post_id' => $post_id]);

        foreach ($groups as $group) {
            foreach (acf_get_fields($group['key']) ?: [] as $field) {
                $tree[] = $field;
            }
        }

        return $tree;
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function apply_preview_changes(int $template_id, int $page_id, array $changes): void
    {
        foreach ($this->acf_get_fields_for_id($template_id) as $field) {
            $this->apply_changes_to_field($page_id, $field, (string) ($field['name'] ?? ''), $changes);
        }
    }

	/**
	 * Apply explicitly approved structural operations to an existing page.
	 *
	 * @param array<string, mixed> $changes
	 */
	private function apply_structural_changes(int $page_id, array $changes): int
	{
		$added = 0;

		foreach ($changes as $change) {
			if (! is_array($change) || ($change['operation'] ?? '') !== 'append_flexible_wysiwyg') {
				continue;
			}

			$field_key = (string) ($change['field_key'] ?? '');
			$layout_name = sanitize_key((string) ($change['layout_name'] ?? ''));
			$content_field_name = sanitize_key((string) ($change['content_field_name'] ?? ''));
			$html = wp_kses_post((string) ($change['new'] ?? ''));

			if ($field_key === '' || $layout_name !== 'content' || $content_field_name !== 'content' || trim(wp_strip_all_tags($html)) === '') {
				continue;
			}

			$field = acf_get_field($field_key);
			if (! is_array($field) || ($field['type'] ?? '') !== 'flexible_content' || ! $this->has_wysiwyg_layout($field, $layout_name, $content_field_name)) {
				continue;
			}

			$rows = get_field($field_key, $page_id, false);
			$rows = is_array($rows) ? $rows : [];
			$is_duplicate = false;
			$source_html = trim((string) ($change['source_html'] ?? ''));

			foreach ($rows as $row_index => $row) {
				if (is_array($row) && ($row['acf_fc_layout'] ?? '') === $layout_name && trim((string) ($row[$content_field_name] ?? '')) === trim($html)) {
					$is_duplicate = true;
					break;
				}

				if ($source_html !== '' && is_array($row) && ($row['acf_fc_layout'] ?? '') === $layout_name && trim((string) ($row[$content_field_name] ?? '')) === $source_html) {
					$rows[$row_index][$content_field_name] = $html;
					if (update_field($field_key, $rows, $page_id)) {
						$added++;
					}
					$is_duplicate = true;
					break;
				}
			}

			if ($is_duplicate) {
				continue;
			}

			$rows[] = [
				'acf_fc_layout' => $layout_name,
				$content_field_name => $html,
			];

			if (update_field($field_key, $rows, $page_id)) {
				$added++;
			}
		}

		return $added;
	}

	private function has_wysiwyg_layout(array $field, string $layout_name, string $content_field_name): bool
	{
		foreach (($field['layouts'] ?? []) as $layout) {
			if ((string) ($layout['name'] ?? '') !== $layout_name) {
				continue;
			}

			foreach (($layout['sub_fields'] ?? []) as $sub_field) {
				if ((string) ($sub_field['name'] ?? '') === $content_field_name && ($sub_field['type'] ?? '') === 'wysiwyg') {
					return true;
				}
			}
		}

		return false;
	}

    /**
     * @param array<string, mixed> $field
     * @param array<string, mixed> $changes
     */
    private function apply_changes_to_field(int $page_id, array $field, string $path, array $changes): bool
    {
        $name = (string) ($field['name'] ?? '');
        $key = (string) ($field['key'] ?? $name);

        $value = get_field($key, $page_id, false);
        $updated = $this->apply_changes_to_value($field, $path, $value, $changes);

        if ($updated) {
            update_field($key, $value, $page_id);
        }

        return $updated;
    }

    /**
     * @param array<string, mixed> $field
     * @param mixed $value
     * @param array<string, mixed> $changes
     */
    private function apply_changes_to_value(array $field, string $path, mixed &$value, array $changes): bool
    {
        $type = (string) ($field['type'] ?? '');

        if (in_array($type, ['text', 'textarea', 'wysiwyg'], true)) {
            if (isset($changes[$path]) && is_array($changes[$path]) && array_key_exists('new', $changes[$path])) {
                $value = (string) $changes[$path]['new'];
                return true;
            }

            return false;
        }

        if ($type === 'group') {
            if (! is_array($value)) {
                return false;
            }

            $updated = false;
            foreach ($this->sub_fields($field) as $sub_field) {
                $sub_name = (string) ($sub_field['name'] ?? '');
                if ($sub_name === '' || ! array_key_exists($sub_name, $value)) {
                    continue;
                }

                $updated = $this->apply_changes_to_value($sub_field, $path . '.' . $sub_name, $value[$sub_name], $changes) || $updated;
            }

            return $updated;
        }

        if ($type === 'repeater') {
            if (! is_array($value)) {
                return false;
            }

            $updated = false;
            foreach ($value as $row_index => &$row) {
                if (! is_array($row)) {
                    continue;
                }

                foreach ($this->sub_fields($field) as $sub_field) {
                    $sub_name = (string) ($sub_field['name'] ?? '');
                    if ($sub_name === '' || ! array_key_exists($sub_name, $row)) {
                        continue;
                    }

                    $updated = $this->apply_changes_to_value($sub_field, $path . '.' . $row_index . '.' . $sub_name, $row[$sub_name], $changes) || $updated;
                }
            }
            unset($row);

            return $updated;
        }

        if ($type === 'flexible_content') {
            if (! is_array($value)) {
                return false;
            }

            $updated = false;
            foreach ($value as $row_index => &$row) {
                if (! is_array($row)) {
                    continue;
                }

                $layout_name = (string) ($row['acf_fc_layout'] ?? '');
                if ($layout_name === '') {
                    continue;
                }

                foreach ($this->layout_sub_fields($field, $layout_name) as $sub_field) {
                    $sub_name = (string) ($sub_field['name'] ?? '');
                    if ($sub_name === '' || ! array_key_exists($sub_name, $row)) {
                        continue;
                    }

                    $updated = $this->apply_changes_to_value($sub_field, $path . '.' . $layout_name . '.' . $row_index . '.' . $sub_name, $row[$sub_name], $changes) || $updated;
                }
            }
            unset($row);

            return $updated;
        }

        return false;
    }

    /**
     * @param array<string, mixed> $field
     * @param array<int, string> $selected
     * @param array<string, string> $generated
     * @param array<int, string> $warnings
     */
    private function generate_field($provider, int $template_id, int $page_id, array $field, string $path, object $cluster, array $selected, array &$generated, array &$warnings, bool $fill_empty): int
    {
        $name = (string) ($field['name'] ?? '');
        $key = (string) ($field['key'] ?? $name);
        $value = get_field($key, $page_id, false);
        $new_value = $value;

        $changed = $this->generate_nested_value($provider, $template_id, $path, $field, $new_value, $cluster, $selected, $generated, $warnings, $fill_empty);

        if ($changed > 0) {
            update_field($key, $new_value, $page_id);
        }

        return $changed;
    }

    /**
     * @param array<string, mixed> $field
     * @param mixed $value
     * @param array<int, string> $selected
     * @param array<string, string> $generated
     * @param array<int, string> $warnings
     */
    private function generate_nested_value($provider, int $template_id, string $path, array $field, mixed &$value, object $cluster, array $selected, array &$generated, array &$warnings, bool $fill_empty): int
    {
        $type = (string) ($field['type'] ?? '');

        if ($this->field_is_ai_editable($field) && $this->path_selected($path, $selected)) {
            $original = is_scalar($value) ? (string) $value : '';
            if (trim($original) === '' && ! $fill_empty) {
                return 0;
            }

            $value = $this->generate_text_value($provider, $template_id, $path, $field, $original, $cluster, $warnings);
            $generated[$path] = [
                'label' => (string) ($field['label'] ?? $path),
                'old' => $original,
                'new' => (string) $value,
            ];

            return 1;
        }

        if ($type === 'group') {
            if (! is_array($value)) {
                return 0;
            }

            $changed = 0;
            foreach ($this->sub_fields($field) as $sub_field) {
                $sub_name = (string) ($sub_field['name'] ?? '');
                if ($sub_name === '' || ! array_key_exists($sub_name, $value)) {
                    continue;
                }

                $changed += $this->generate_nested_value($provider, $template_id, $path . '.' . $sub_name, $sub_field, $value[$sub_name], $cluster, $selected, $generated, $warnings, $fill_empty);
            }

            return $changed;
        }

        if ($type === 'repeater') {
            if (! is_array($value)) {
                return 0;
            }

            $changed = 0;
            foreach ($value as $row_index => &$row) {
                if (! is_array($row)) {
                    continue;
                }

                foreach ($this->sub_fields($field) as $sub_field) {
                    $sub_name = (string) ($sub_field['name'] ?? '');
                    if ($sub_name === '' || ! array_key_exists($sub_name, $row)) {
                        continue;
                    }

                    $changed += $this->generate_nested_value($provider, $template_id, $path . '.' . $row_index . '.' . $sub_name, $sub_field, $row[$sub_name], $cluster, $selected, $generated, $warnings, $fill_empty);
                }
            }
            unset($row);

            return $changed;
        }

        if ($type === 'flexible_content') {
            if (! is_array($value)) {
                return 0;
            }

            $changed = 0;
            foreach ($value as $row_index => &$row) {
                if (! is_array($row)) {
                    continue;
                }

                $layout_name = (string) ($row['acf_fc_layout'] ?? '');
                if ($layout_name === '') {
                    continue;
                }

                $uses_external_source = in_array((string) ($row['source_mode'] ?? ''), ['home', 'page'], true);
                $local_overrides = ['title', 'subtitle', 'text', 'eyebrow', 'features', 'button_text', 'secondary_button_text'];

                foreach ($this->layout_sub_fields($field, $layout_name) as $sub_field) {
                    $sub_name = (string) ($sub_field['name'] ?? '');
                    if ($sub_name === '' || ! array_key_exists($sub_name, $row)) {
                        continue;
                    }

                    if ($uses_external_source && ! in_array($sub_name, $local_overrides, true)) {
                        continue;
                    }

                    $changed += $this->generate_nested_value($provider, $template_id, $path . '.' . $layout_name . '.' . $row_index . '.' . $sub_name, $sub_field, $row[$sub_name], $cluster, $selected, $generated, $warnings, $fill_empty);
                }
            }
            unset($row);

            return $changed;
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<int, array<string, mixed>>
     */
    private function sub_fields(array $field): array
    {
        return is_array($field['sub_fields'] ?? null) ? $field['sub_fields'] : [];
    }

    /**
     * @param array<string, mixed> $field
     * @return array<int, array<string, mixed>>
     */
    private function layout_sub_fields(array $field, string $layout_name): array
    {
        foreach (($field['layouts'] ?? []) as $layout) {
            if ((string) ($layout['name'] ?? '') === $layout_name) {
                return is_array($layout['sub_fields'] ?? null) ? $layout['sub_fields'] : [];
            }
        }

        return [];
    }

    /**
     * @param array<string, mixed> $field
     * @param array<int, string> $warnings
     */
    private function generate_text_value($provider, int $template_id, string $path, array $field, string $original, object $cluster, array &$warnings): string
    {
        $length = mb_strlen(wp_strip_all_tags($original));
        $type = (string) ($field['type'] ?? 'text');

        if (0 === $length) {
            [$min, $max] = match ($type) {
                'wysiwyg' => [300, 1200],
                'textarea' => [120, 500],
                default => [20, 100],
            };
        } else {
            $min = max(10, (int) floor($length * 0.85));
            $max = max($min + 5, (int) ceil($length * 1.15));
        }

        if (($field['type'] ?? '') === 'wysiwyg' && $original !== wp_strip_all_tags($original)) {
            $nodes = $this->html_tree->extract($original);
            $replacements = [];

            try {
                $response = $provider->generate([
                    'prompt' => $this->prompts->wysiwyg_nodes_prompt($nodes, (string) ($field['label'] ?? $path), $cluster),
                ]);
                $decoded = $this->decode_ai_json($response);
                foreach ($nodes as $node) {
                    $replacement = $decoded[$node['path']] ?? null;
                    if (is_string($replacement) && trim($replacement) !== '') {
                        $replacements[$node['path']] = $replacement;
                    }
                }
            } catch (Throwable $e) {
                $this->logs->add('error', 'ai_wysiwyg', $e->getMessage(), ['field_path' => $path]);
                throw $e;
            }

            if ($replacements !== []) {
                $new_html = $this->html_tree->replace_text($original, $replacements);
                if (! $this->is_unique_enough($template_id, $path, $new_html)) {
                    $warnings[] = sprintf('Low uniqueness for %s', $path);
                }
                return $new_html;
            }

            $warnings[] = sprintf('AI returned no valid WYSIWYG replacements for %s', $path);
            return $original;
        }

        $prompt = $this->prompts->field_prompt($original, (string) ($field['label'] ?? $path), (string) ($field['type'] ?? 'text'), $cluster, $min, $max);
        $new = '';
        $attempts = 1 + (int) $this->settings->all()['uniqueness_retries'];

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $attempt_prompt = $prompt;
            if ($attempt > 1) {
                $attempt_prompt .= "\n\nПредыдущая попытка была слишком похожа на уже сгенерированные тексты. Сделай формулировку, порядок мыслей и фактические акценты заметно другими. Если уникальные факты заполнены, обязательно включи их.";
            }

            try {
                $new = $provider->generate(['prompt' => $attempt_prompt]);
            } catch (Throwable $e) {
                $this->logs->add('error', 'ai_field', $e->getMessage(), ['field_path' => $path, 'attempt' => $attempt]);
                throw $e;
            }
            if ($this->is_unique_enough($template_id, $path, $new)) {
                return $new;
            }
        }

        $warnings[] = sprintf('Low uniqueness for %s after %d attempts', $path, $attempts);
        return $new;
    }

    /**
     * @param array<int, array<string, mixed>> $fields
     * @param array<string, mixed> $generated
     * @param array<int, string> $warnings
     */
    private function maybe_add_extra_wysiwyg_blocks($provider, int $template_id, int $page_id, array $fields, object $cluster, array &$generated, array &$warnings): int
    {
        $settings = $this->settings->all();
        if (empty($settings['enable_extra_wysiwyg_blocks']) || (int) $settings['max_extra_wysiwyg_blocks'] <= 0) {
            return 0;
        }

        foreach ($fields as $field) {
            if (($field['type'] ?? '') !== 'flexible_content' || ! is_array($field['layouts'] ?? null)) {
                continue;
            }

            $target = $this->find_wysiwyg_layout($field);
            if ($target === null) {
                continue;
            }

            $key = (string) ($field['key'] ?? $field['name']);
            $value = get_field($key, $page_id, false);
            if (! is_array($value)) {
                $value = [];
            }

            $style_context = (new StyleContextExtractor())->extract();
            $added = 0;
            $limit = (int) $settings['max_extra_wysiwyg_blocks'];

            for ($index = 0; $index < $limit; $index++) {
                $examples = $this->wysiwyg_examples($value);
                $sequence = implode(' > ', array_map(static fn ($row): string => is_array($row) ? (string) ($row['acf_fc_layout'] ?? 'row') : 'row', $value));

                try {
                    $response = $provider->generate([
                        'prompt' => $this->prompts->extra_wysiwyg_block_prompt($cluster, $sequence, $style_context, $examples),
                    ]);
                } catch (Throwable $e) {
                    $this->logs->add('error', 'ai_extra_wysiwyg', $e->getMessage(), ['template_id' => $template_id, 'page_id' => $page_id]);
                    throw $e;
                }

                $decision = $this->decode_ai_json($response);
                if (empty($decision['add']) || empty($decision['html'])) {
                    break;
                }

                $html = wp_kses_post((string) $decision['html']);
                if (trim(wp_strip_all_tags($html)) === '') {
                    break;
                }

                $row = ['acf_fc_layout' => $target['layout_name']];
                $row[$target['field_name']] = $html;
                $value[] = $row;
                update_field($key, $value, $page_id);

				$path = (string) ($field['name'] ?? 'flexible_content') . '.' . $target['layout_name'] . '.' . $target['field_name'] . '.added.' . $index;
                $generated[$path] = [
                    'label' => 'Added WYSIWYG block',
                    'old' => '',
                    'new' => $html,
					'source_html' => $html,
					'operation' => 'append_flexible_wysiwyg',
					'field_key' => $key,
					'field_name' => (string) ($field['name'] ?? ''),
					'layout_name' => $target['layout_name'],
					'content_field_name' => $target['field_name'],
                ];
                $warnings[] = 'Added new WYSIWYG block: ' . (string) ($decision['reason'] ?? 'AI requested extra content');
                $added++;
            }

            return $added;
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $field
     * @return array{layout_name: string, field_name: string}|null
     */
    private function find_wysiwyg_layout(array $field): ?array
    {
        foreach (($field['layouts'] ?? []) as $layout) {
            foreach (($layout['sub_fields'] ?? []) as $sub_field) {
                if (($layout['name'] ?? '') === 'content' && ($sub_field['name'] ?? '') === 'content' && ($sub_field['type'] ?? '') === 'wysiwyg') {
					return [
						'layout_name' => 'content',
						'field_name' => 'content',
					];
                }
            }
        }

		return null;
    }

    /**
     * @param array<int, mixed> $rows
     */
    private function wysiwyg_examples(array $rows): string
    {
        $examples = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            foreach ($row as $key => $value) {
                if ($key === 'acf_fc_layout' || ! is_string($value) || strip_tags($value) === $value) {
                    continue;
                }
                $examples[] = mb_substr($value, 0, 1200);
            }
        }

        return mb_substr(implode("\n---\n", array_slice($examples, 0, 3)), 0, 4000);
    }

    /**
     * @return array<string, mixed>
     */
    private function decode_ai_json(string $response): array
    {
        $response = trim($response);
        $response = preg_replace('/^```json\s*|\s*```$/', '', $response) ?: $response;
        $decoded = json_decode($response, true);

        return is_array($decoded) ? $decoded : ['add' => false, 'reason' => 'Invalid AI JSON', 'html' => ''];
    }

    private function is_unique_enough(int $template_id, string $path, string $new): bool
    {
        $new_fingerprint = $this->uniqueness->fingerprint($new);
        foreach ($this->fingerprints->list_for_field($template_id, $path) as $old_fingerprint) {
            if ($this->uniqueness->similarity($new_fingerprint, $old_fingerprint) >= (float) $this->settings->all()['uniqueness_threshold']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, string>
     */
    private function selected_paths(int $template_id): array
    {
        $selected = get_post_meta($template_id, '_aapg_selected_paths', true);

        return is_array($selected) ? array_values(array_filter($selected, 'is_string')) : [];
    }

    /**
     * Repeater row indexes make exact paths unstable. A saved leaf path matches any row when
     * the generated path ends with the same field chain.
     *
     * @param array<int, string> $selected
     */
    private function path_selected(string $path, array $selected): bool
    {
        if (in_array($path, $selected, true)) {
            return true;
        }

        $without_indexes = preg_replace('/\.\d+\./', '.', $path) ?: $path;

        return in_array($without_indexes, $selected, true);
    }

    /**
     * Keep rendering identifiers and admin-only labels outside AI generation.
     *
     * @param array<string, mixed> $field
     */
    private function field_is_ai_editable(array $field): bool
    {
        $type = (string) ($field['type'] ?? '');
        $name = sanitize_key((string) ($field['name'] ?? ''));

        if (! in_array($type, ['text', 'textarea', 'wysiwyg'], true)) {
            return false;
        }

        if (in_array($name, ['admin_title', 'section_id', 'section_class', 'anchor_text', 'source_home_section_id', 'source_section_id', 'form_class', 'css_class'], true)) {
            return false;
        }

        return ! preg_match('/(?:^|_)(?:id|slug|class)$/', $name);
    }
}
