<?php

declare(strict_types=1);

namespace AAPG\Admin;

use AAPG\ACF\StructureAnalyzer;
use AAPG\Generator\PageGenerator;
use AAPG\Queue\Scheduler;
use AAPG\Repository\BatchRepository;
use AAPG\Repository\ClusterRepository;
use AAPG\Repository\HistoryRepository;
use AAPG\Repository\LogRepository;
use AAPG\Settings;
use Throwable;

final class AdminMenu
{
    /** @var array<int, string> */
    private array $page_hooks = [];
    private Settings $settings;
    private ClusterRepository $clusters;
    private HistoryRepository $history;
    private BatchRepository $batches;
    private LogRepository $logs;

    public function __construct()
    {
        $this->settings = new Settings();
        $this->clusters = new ClusterRepository();
        $this->history = new HistoryRepository();
        $this->batches = new BatchRepository();
        $this->logs = new LogRepository();
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'add_pages']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('admin_post_aapg_save_template_selection', [$this, 'handle_save_template_selection']);
        add_action('admin_post_aapg_generate_one', [$this, 'handle_generate_one']);
		add_action('admin_post_aapg_improve_existing', [$this, 'handle_improve_existing']);
        add_action('admin_post_aapg_confirm_preview', [$this, 'handle_confirm_preview']);
        add_action('admin_post_aapg_reject_preview', [$this, 'handle_reject_preview']);
        add_action('admin_post_aapg_generate_many', [$this, 'handle_generate_many']);
        add_action('admin_post_aapg_add_cluster', [$this, 'handle_add_cluster']);
        add_action('admin_post_aapg_import_clusters', [$this, 'handle_import_clusters']);
        add_action('admin_post_aapg_save_settings', [$this, 'handle_save_settings']);
    }

    public function add_pages(): void
    {
        $this->page_hooks[] = add_menu_page(__('AI-генератор страниц', 'acf-ai-page-generator'), __('AI-страницы', 'acf-ai-page-generator'), 'manage_options', 'aapg', [$this, 'render_dashboard'], 'dashicons-admin-page', 58);
        $this->page_hooks[] = add_submenu_page('aapg', __('Кластеры', 'acf-ai-page-generator'), __('Кластеры', 'acf-ai-page-generator'), 'manage_options', 'aapg-clusters', [$this, 'render_clusters']);
        $this->page_hooks[] = add_submenu_page('aapg', __('История', 'acf-ai-page-generator'), __('История', 'acf-ai-page-generator'), 'manage_options', 'aapg-history', [$this, 'render_history']);
        $this->page_hooks[] = add_submenu_page('aapg', __('Журнал', 'acf-ai-page-generator'), __('Журнал', 'acf-ai-page-generator'), 'manage_options', 'aapg-logs', [$this, 'render_logs']);
        $this->page_hooks[] = add_submenu_page('aapg', __('Настройки', 'acf-ai-page-generator'), __('Настройки', 'acf-ai-page-generator'), 'manage_options', 'aapg-settings', [$this, 'render_settings']);
        $this->page_hooks[] = add_submenu_page(null, __('Предпросмотр генерации', 'acf-ai-page-generator'), __('Предпросмотр генерации', 'acf-ai-page-generator'), 'manage_options', 'aapg-preview', [$this, 'render_preview']);
        $this->page_hooks = array_values(array_filter($this->page_hooks));
    }

    public function enqueue_assets(string $hook): void
    {
        if (! in_array($hook, $this->page_hooks, true)) {
            return;
        }

        wp_enqueue_script('aapg-admin', AAPG_URL . 'assets/js/admin.js', [], AAPG_VERSION, true);
        wp_enqueue_style('aapg-admin', AAPG_URL . 'assets/css/admin.css', [], AAPG_VERSION);
    }

    public function render_dashboard(): void
    {
        $template_id = absint($_GET['template_id'] ?? get_option('aapg_current_template_id', 0));
		$pages = get_posts([
			'post_type' => ['page', 'post'],
			'post_status' => ['publish', 'draft', 'private'],
			'numberposts' => -1,
			'orderby' => 'post_type title',
			'order' => 'ASC',
		]);
		$pages = array_values(array_filter($pages, static function (\WP_Post $post): bool {
			return ! get_post_meta($post->ID, '_aapg_backup_for', true)
				&& ! get_post_meta($post->ID, '_aapg_preview_cluster_id', true);
		}));
        $selected_paths = get_post_meta($template_id, '_aapg_selected_paths', true);
        $selected_paths = is_array($selected_paths) ? $selected_paths : [];

        echo '<div class="wrap aapg-admin"><div class="aapg-hero"><h1>' . esc_html__('AI-генератор страниц', 'acf-ai-page-generator') . '</h1><p>Создание и улучшение страниц на основе ACF-шаблонов, кластеров и искусственного интеллекта.</p></div>';
        $this->notice();

        echo '<section class="aapg-card"><h2>' . esc_html__('Страница-шаблон', 'acf-ai-page-generator') . '</h2>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('aapg_save_template_selection');
        echo '<input type="hidden" name="action" value="aapg_save_template_selection">';
        echo '<select name="template_id">';
        echo '<option value="0">' . esc_html__('Выберите страницу или запись...', 'acf-ai-page-generator') . '</option>';
        foreach ($pages as $page) {
			$type_label = $page->post_type === 'post' ? __('Запись', 'acf-ai-page-generator') : __('Страница', 'acf-ai-page-generator');
			printf('<option value="%d" %s>%s</option>', (int) $page->ID, selected($template_id, (int) $page->ID, false), esc_html($type_label . ': ' . $page->post_title . ' #' . $page->ID));
        }
        echo '</select> ';
        submit_button(__('Показать структуру ACF', 'acf-ai-page-generator'), 'secondary', 'submit', false);

        if ($template_id > 0) {
            echo '<h2>' . esc_html__('Поля для обработки', 'acf-ai-page-generator') . '</h2>';
			echo '<p>' . esc_html__('Отметьте контент, который разрешено изменять AI. Изображения, ID, классы, ссылки и служебные поля скрыты.', 'acf-ai-page-generator') . '</p>';
            $tree = (new StructureAnalyzer())->analyze_page($template_id);
			echo '<div class="aapg-tree-toolbar">';
			echo '<button class="button" type="button" data-aapg-select-all>' . esc_html__('Выбрать всё', 'acf-ai-page-generator') . '</button>';
			echo '<button class="button" type="button" data-aapg-clear-all>' . esc_html__('Снять выбор', 'acf-ai-page-generator') . '</button>';
			echo '<label><input type="checkbox" data-aapg-show-paths> ' . esc_html__('Показывать пути полей', 'acf-ai-page-generator') . '</label>';
			echo '<strong class="aapg-selected-count" aria-live="polite"></strong>';
			echo '</div>';
			echo '<div class="aapg-tree">';
            $this->render_tree($tree, $selected_paths);
			echo '<details class="aapg-tree-group aapg-seo-tree"><summary><strong>SEO</strong><span>2</span></summary><div class="aapg-tree-group-content">';
			printf('<label class="aapg-tree-field"><input class="aapg-tree-checkbox" type="checkbox" name="selected_paths[]" value="seo.title" %s><span><strong>SEO-заголовок</strong><code class="aapg-field-path">seo.title</code></span></label>', checked(in_array('seo.title', $selected_paths, true), true, false));
			printf('<label class="aapg-tree-field"><input class="aapg-tree-checkbox" type="checkbox" name="selected_paths[]" value="seo.description" %s><span><strong>Метаописание</strong><code class="aapg-field-path">seo.description</code></span></label>', checked(in_array('seo.description', $selected_paths, true), true, false));
			echo '</div></details>';
            echo '</div>';
            submit_button(__('Сохранить выбранные поля', 'acf-ai-page-generator'), 'primary');
        }

        echo '</form></section>';

        if ($template_id > 0) {
            echo '<section class="aapg-card aapg-grid-2"><div><h2>' . esc_html__('Ручная генерация', 'acf-ai-page-generator') . '</h2>';
            echo '<p>' . esc_html__('Создаёт черновик из следующего неиспользованного кластера. Перед публикацией можно сравнить старый и новый текст.', 'acf-ai-page-generator') . '</p>';
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            wp_nonce_field('aapg_generate_one');
            echo '<input type="hidden" name="action" value="aapg_generate_one">';
            echo '<input type="hidden" name="template_id" value="' . esc_attr((string) $template_id) . '">';
            submit_button(__('Создать предпросмотр', 'acf-ai-page-generator'), 'primary', 'submit', false);
			echo '</form>';

			echo '<hr><h3>' . esc_html__('Улучшить существующую страницу', 'acf-ai-page-generator') . '</h3>';
			echo '<p>' . esc_html__('Создаёт безопасный предпросмотр, заполняет выбранные пустые поля и изменяет оригинал только после подтверждения.', 'acf-ai-page-generator') . '</p>';
			echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
			wp_nonce_field('aapg_improve_existing');
			echo '<input type="hidden" name="action" value="aapg_improve_existing">';
			echo '<input type="hidden" name="target_id" value="' . esc_attr((string) $template_id) . '">';
			submit_button(__('Подготовить улучшения', 'acf-ai-page-generator'), 'secondary', 'submit', false);
			echo '</form></div>';

            echo '<div><h2>' . esc_html__('Массовая генерация', 'acf-ai-page-generator') . '</h2>';
            echo '<p>' . esc_html__('Ставит в очередь несколько черновиков из неиспользованных кластеров. Прогресс отображается в истории.', 'acf-ai-page-generator') . '</p>';
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            wp_nonce_field('aapg_generate_many');
            echo '<input type="hidden" name="action" value="aapg_generate_many">';
            echo '<input type="hidden" name="template_id" value="' . esc_attr((string) $template_id) . '">';
            echo '<input type="number" name="count" value="3" min="1" max="10"> ';
            submit_button(__('Создать страницы', 'acf-ai-page-generator'), 'secondary', 'submit', false);
            echo '</form></div></section>';
        }

        echo '</div>';
    }

    public function render_clusters(): void
    {
        $template_id = absint($_GET['template_id'] ?? get_option('aapg_current_template_id', 0));
        $clusters = $this->clusters->list($template_id);

        echo '<div class="wrap aapg-admin"><div class="aapg-hero"><h1>' . esc_html__('Clusters', 'acf-ai-page-generator') . '</h1><p>Очередь запросов: тематика, регион, ключевые слова и уникальные факты.</p></div>';
        $this->notice();
        echo '<section class="aapg-card"><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('aapg_add_cluster');
        echo '<input type="hidden" name="action" value="aapg_add_cluster">';
        echo '<p><label>Template ID <input name="template_id" type="number" value="' . esc_attr((string) $template_id) . '" required></label></p>';
        echo '<p><label>Topic <input name="topic" type="text" class="regular-text" required></label></p>';
        echo '<p><label>Region <input name="region" type="text" class="regular-text" required></label></p>';
        echo '<p><label>Keywords <textarea name="keywords" class="large-text" rows="2"></textarea></label></p>';
        echo '<p><label>Unique facts <textarea name="unique_facts" class="large-text" rows="2"></textarea></label></p>';
        submit_button(__('Add cluster', 'acf-ai-page-generator'));
        echo '</form></section>';

        echo '<section class="aapg-card"><h2>' . esc_html__('CSV import', 'acf-ai-page-generator') . '</h2>';
        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('aapg_import_clusters');
        echo '<input type="hidden" name="action" value="aapg_import_clusters">';
        echo '<input type="hidden" name="template_id" value="' . esc_attr((string) $template_id) . '">';
        echo '<input type="file" name="clusters_csv" accept=".csv,text/csv" required> ';
        submit_button(__('Import CSV', 'acf-ai-page-generator'), 'secondary', 'submit', false);
        echo '</form></section>';

        echo '<section class="aapg-card"><h2>' . esc_html__('Cluster queue', 'acf-ai-page-generator') . '</h2>';
        echo '<table class="widefat striped"><thead><tr><th>ID</th><th>Template</th><th>Topic</th><th>Region</th><th>Status</th><th>Created</th></tr></thead><tbody>';
        foreach ($clusters as $cluster) {
            printf('<tr><td>%d</td><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>', (int) $cluster->id, (int) $cluster->template_id, esc_html((string) $cluster->topic), esc_html((string) $cluster->region), esc_html((string) $cluster->status), esc_html((string) $cluster->created_at));
        }
        echo '</tbody></table></section></div>';
    }

    public function render_history(): void
    {
        echo '<div class="wrap aapg-admin"><div class="aapg-hero"><h1>' . esc_html__('Generation History', 'acf-ai-page-generator') . '</h1><p>Все предпросмотры, успешные генерации, ошибки и страницы на проверке.</p></div>';
        $this->notice();
        echo '<section class="aapg-card"><table class="widefat striped"><thead><tr><th>ID</th><th>Status</th><th>Template</th><th>Cluster</th><th>Page</th><th>Changed fields</th><th>Warnings</th><th>Date</th></tr></thead><tbody>';
        foreach ($this->history->latest() as $row) {
            $page_link = $row->page_id ? '<a href="' . esc_url(get_edit_post_link((int) $row->page_id)) . '">' . (int) $row->page_id . '</a>' : '';
            printf('<tr><td>%d</td><td>%s</td><td>%d</td><td>%d</td><td>%s</td><td>%d</td><td>%s</td><td>%s</td></tr>', (int) $row->id, esc_html((string) $row->status), (int) $row->template_id, (int) $row->cluster_id, $page_link, (int) $row->changed_fields, esc_html((string) $row->warnings), esc_html((string) $row->generated_at));
        }
        echo '</tbody></table></section>';

        echo '<section class="aapg-card"><h2>Batch progress</h2><table class="widefat striped"><thead><tr><th>ID</th><th>Status</th><th>Template</th><th>Progress</th><th>Failed</th><th>Updated</th></tr></thead><tbody>';
        foreach ($this->batches->latest() as $batch) {
            $total = max(1, (int) $batch->total);
            $completed = (int) $batch->completed;
            $percent = (int) floor(($completed / $total) * 100);
            printf(
                '<tr><td>%d</td><td>%s</td><td>%d</td><td><div class="aapg-progress"><span style="width:%d%%"></span></div>%d / %d</td><td>%d</td><td>%s</td></tr>',
                (int) $batch->id,
                esc_html((string) $batch->status),
                (int) $batch->template_id,
                $percent,
                $completed,
                $total,
                (int) $batch->failed,
                esc_html((string) $batch->updated_at)
            );
        }
        echo '</tbody></table></section></div>';
    }

    public function render_settings(): void
    {
        $settings = $this->settings->all();
        echo '<div class="wrap aapg-admin"><div class="aapg-hero"><h1>' . esc_html__('Настройки', 'acf-ai-page-generator') . '</h1><p>AI-провайдеры, лимиты, уникальность, дополнительные WYSIWYG-блоки и расписание.</p></div>';
        $this->notice();
        echo '<section class="aapg-card"><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('aapg_save_settings');
        echo '<input type="hidden" name="action" value="aapg_save_settings">';
        echo '<table class="form-table"><tbody>';
        $configured = static fn (string $key): string => $key !== '' ? ' <span class="description">Ключ сохранён</span>' : '';
        $this->row('AI-провайдер', '<select name="provider"><option value="openai" ' . selected($settings['provider'], 'openai', false) . '>OpenAI</option><option value="anthropic" ' . selected($settings['provider'], 'anthropic', false) . '>Anthropic Claude</option><option value="deepseek" ' . selected($settings['provider'], 'deepseek', false) . '>DeepSeek</option></select>');
        $this->row('OpenAI API-ключ', '<input type="password" name="openai_api_key" class="regular-text" value="" autocomplete="new-password" placeholder="Оставьте пустым, чтобы не менять">' . $configured((string) $settings['openai_api_key']));
        $this->row('Модель OpenAI', '<input type="text" name="openai_model" class="regular-text" value="' . esc_attr((string) $settings['openai_model']) . '">');
        $this->row('Anthropic API-ключ', '<input type="password" name="anthropic_api_key" class="regular-text" value="" autocomplete="new-password" placeholder="Оставьте пустым, чтобы не менять">' . $configured((string) $settings['anthropic_api_key']));
        $this->row('Модель Anthropic', '<input type="text" name="anthropic_model" class="regular-text" value="' . esc_attr((string) $settings['anthropic_model']) . '">');
        $this->row('DeepSeek API-ключ', '<input type="password" name="deepseek_api_key" class="regular-text" value="" autocomplete="new-password" placeholder="Оставьте пустым, чтобы не менять">' . $configured((string) $settings['deepseek_api_key']));
        $this->row('Модель DeepSeek', '<input type="text" name="deepseek_model" class="regular-text" value="' . esc_attr((string) $settings['deepseek_model']) . '">');
        $this->row('Тайм-аут AI, секунд', '<input type="number" name="ai_timeout_seconds" value="' . esc_attr((string) $settings['ai_timeout_seconds']) . '" min="15" max="300">');
        $this->row('Минимальная уникальность, %', '<input type="number" name="uniqueness_threshold" value="' . esc_attr((string) $settings['uniqueness_threshold']) . '" min="50" max="95">');
        $this->row('Повторные попытки уникализации', '<input type="number" name="uniqueness_retries" value="' . esc_attr((string) $settings['uniqueness_retries']) . '" min="0" max="5">');
        $this->row('Дополнительные WYSIWYG-блоки', '<label><input type="checkbox" name="enable_extra_wysiwyg_blocks" value="1" ' . checked(! empty($settings['enable_extra_wysiwyg_blocks']), true, false) . '> Разрешить AI добавлять существующий layout «Контент»</label>');
        $this->row('Максимум дополнительных блоков', '<input type="number" name="max_extra_wysiwyg_blocks" value="' . esc_attr((string) $settings['max_extra_wysiwyg_blocks']) . '" min="0" max="10">');
        $this->row('Генерация по расписанию', '<label><input type="checkbox" name="schedule_enabled" value="1" ' . checked((bool) get_option('aapg_schedule_enabled', false), true, false) . '> Включить автоматическую генерацию</label>');
        $this->row('Страниц за один запуск', '<input type="number" name="schedule_count" value="' . esc_attr((string) get_option('aapg_schedule_count', 1)) . '" min="1" max="10">');
        $frequency = (string) get_option('aapg_schedule_frequency', 'daily');
        $this->row('Период запуска', '<select name="schedule_frequency"><option value="daily" ' . selected($frequency, 'daily', false) . '>Раз в день</option><option value="weekly" ' . selected($frequency, 'weekly', false) . '>Раз в неделю</option><option value="monthly" ' . selected($frequency, 'monthly', false) . '>Раз в 30 дней</option></select>');
        echo '</tbody></table>';
        submit_button(__('Save settings', 'acf-ai-page-generator'));
        echo '</form></section></div>';
    }

    public function render_logs(): void
    {
        echo '<div class="wrap aapg-admin"><div class="aapg-hero"><h1>' . esc_html__('Logs', 'acf-ai-page-generator') . '</h1><p>Журнал ошибок AI, очереди, генерации страниц и системных предупреждений.</p></div>';
        $this->notice();
        echo '<section class="aapg-card"><table class="widefat striped"><thead><tr><th>ID</th><th>Level</th><th>Source</th><th>Message</th><th>Context</th><th>Date</th></tr></thead><tbody>';
        foreach ($this->logs->latest() as $row) {
            printf(
                '<tr><td>%d</td><td><span class="aapg-log-level aapg-log-%s">%s</span></td><td>%s</td><td>%s</td><td><pre>%s</pre></td><td>%s</td></tr>',
                (int) $row->id,
                esc_attr((string) $row->level),
                esc_html((string) $row->level),
                esc_html((string) $row->source),
                esc_html((string) $row->message),
                esc_html((string) $row->context),
                esc_html((string) $row->created_at)
            );
        }
        echo '</tbody></table></section></div>';
    }

    public function render_preview(): void
    {
        $page_id = absint($_GET['page_id'] ?? 0);
        $page = $page_id > 0 ? get_post($page_id) : null;
        $changes = $page_id > 0 ? get_post_meta($page_id, '_aapg_preview_changes', true) : [];
        $warnings = $page_id > 0 ? get_post_meta($page_id, '_aapg_preview_warnings', true) : [];
		$target_id = $page_id > 0 ? (int) get_post_meta($page_id, '_aapg_update_target_id', true) : 0;

        echo '<div class="wrap aapg-admin"><div class="aapg-hero"><h1>' . esc_html__('Generated Preview', 'acf-ai-page-generator') . '</h1><p>Проверьте изменения, отредактируйте новый текст и подтвердите страницу.</p></div>';
        $this->notice();

        if (! $page || ! is_array($changes)) {
            echo '<div class="notice notice-error"><p>' . esc_html__('Preview not found.', 'acf-ai-page-generator') . '</p></div></div>';
            return;
        }

        echo '<p><strong>' . esc_html__('Draft page:', 'acf-ai-page-generator') . '</strong> <a href="' . esc_url(get_edit_post_link($page_id)) . '">' . esc_html($page->post_title) . '</a></p>';
		if ($target_id > 0) {
			echo '<div class="notice notice-info"><p><strong>' . esc_html__('Existing content improvement mode.', 'acf-ai-page-generator') . '</strong> ';
			echo esc_html__('After confirmation, only the listed fields will be applied to:', 'acf-ai-page-generator') . ' ';
			echo '<a href="' . esc_url(get_edit_post_link($target_id)) . '">' . esc_html(get_the_title($target_id)) . ' #' . (int) $target_id . '</a>. ';
			echo esc_html__('A draft backup will be created first.', 'acf-ai-page-generator') . '</p></div>';
		}

        if (is_array($warnings) && $warnings !== []) {
            echo '<div class="notice notice-warning"><p>' . esc_html(implode('; ', array_map('strval', $warnings))) . '</p></div>';
        }

        echo '<section class="aapg-card"><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('aapg_confirm_preview');
        echo '<input type="hidden" name="action" value="aapg_confirm_preview">';
        echo '<input type="hidden" name="page_id" value="' . esc_attr((string) $page_id) . '">';
        echo '<table class="widefat striped aapg-preview-table"><thead><tr><th style="width:18%;">Field</th><th>Old text</th><th>New text editable</th></tr></thead><tbody>';
        foreach ($changes as $path => $change) {
            if (! is_array($change)) {
                continue;
            }
            printf(
                '<tr><td><strong>%s</strong><br><code>%s</code></td><td style="white-space:pre-wrap;">%s</td><td><textarea name="changes[%s]" class="large-text aapg-preview-text" rows="5">%s</textarea></td></tr>',
                esc_html((string) ($change['label'] ?? $path)),
                esc_html((string) $path),
                esc_html(wp_strip_all_tags((string) ($change['old'] ?? ''))),
                esc_attr((string) $path),
                esc_textarea((string) ($change['new'] ?? ''))
            );
        }
        echo '</tbody></table>';

		echo '<div class="aapg-actions">';
		if ($target_id > 0) {
			echo '<input type="hidden" name="post_status" value="draft">';
			submit_button(__('Apply improvements to existing content', 'acf-ai-page-generator'), 'primary', 'submit', false);
		} else {
			echo '<select name="post_status"><option value="draft">Keep draft</option><option value="publish">Publish now</option></select> ';
			submit_button(__('Confirm page', 'acf-ai-page-generator'), 'primary', 'submit', false);
		}
        echo '</form> ';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block;margin-left:8px;">';
        wp_nonce_field('aapg_reject_preview');
        echo '<input type="hidden" name="action" value="aapg_reject_preview">';
        echo '<input type="hidden" name="page_id" value="' . esc_attr((string) $page_id) . '">';
        submit_button(__('Reject and trash draft', 'acf-ai-page-generator'), 'delete', 'submit', false);
        echo '</form></div></section></div>';
    }

    public function handle_save_template_selection(): void
    {
        $this->guard('aapg_save_template_selection');
        $template_id = absint($_POST['template_id'] ?? 0);
        $paths = array_map('sanitize_text_field', (array) ($_POST['selected_paths'] ?? []));
        update_option('aapg_current_template_id', $template_id, false);
        if ($template_id > 0) {
            update_post_meta($template_id, '_aapg_selected_paths', array_values(array_unique($paths)));
        }
        $this->redirect('aapg', ['template_id' => $template_id, 'aapg_notice' => 'saved']);
    }

    public function handle_generate_one(): void
    {
        $this->guard('aapg_generate_one');
        $template_id = absint($_POST['template_id'] ?? 0);
        $status = in_array(($_POST['post_status'] ?? 'draft'), ['draft', 'publish', 'future'], true) ? (string) $_POST['post_status'] : 'draft';

        try {
            $page_id = (new PageGenerator())->generate_preview($template_id);
            $this->redirect('aapg-preview', ['aapg_notice' => 'preview_ready', 'page_id' => $page_id]);
        } catch (Throwable $e) {
            $this->redirect('aapg', ['template_id' => $template_id, 'aapg_error' => rawurlencode($e->getMessage())]);
        }
    }

	public function handle_improve_existing(): void
	{
		$this->guard('aapg_improve_existing');
		$target_id = absint($_POST['target_id'] ?? 0);

		try {
			$page_id = (new PageGenerator())->generate_existing_preview($target_id);
			$this->redirect('aapg-preview', ['aapg_notice' => 'improvement_preview_ready', 'page_id' => $page_id]);
		} catch (Throwable $e) {
			$this->redirect('aapg', ['template_id' => $target_id, 'aapg_error' => rawurlencode($e->getMessage())]);
		}
	}

    public function handle_confirm_preview(): void
    {
        $this->guard('aapg_confirm_preview');
        $page_id = absint($_POST['page_id'] ?? 0);
        $status = in_array(($_POST['post_status'] ?? 'draft'), ['draft', 'publish'], true) ? (string) $_POST['post_status'] : 'draft';

        try {
            $changes = array_map('wp_kses_post', (array) ($_POST['changes'] ?? []));
            (new PageGenerator())->confirm_preview($page_id, $status, $changes);
            $this->redirect('aapg-history', ['aapg_notice' => 'preview_confirmed', 'page_id' => $page_id]);
        } catch (Throwable $e) {
            $this->redirect('aapg-preview', ['page_id' => $page_id, 'aapg_error' => rawurlencode($e->getMessage())]);
        }
    }

    public function handle_reject_preview(): void
    {
        $this->guard('aapg_reject_preview');
        $page_id = absint($_POST['page_id'] ?? 0);
        (new PageGenerator())->reject_preview($page_id);
        $this->redirect('aapg-history', ['aapg_notice' => 'preview_rejected']);
    }

    public function handle_generate_many(): void
    {
        $this->guard('aapg_generate_many');
        $template_id = absint($_POST['template_id'] ?? 0);
        $count = max(1, min(10, absint($_POST['count'] ?? 1)));
        try {
            $batch_id = Scheduler::enqueue_batch($template_id, $count);
            $this->redirect('aapg-history', ['aapg_notice' => 'batch_queued_' . $batch_id]);
        } catch (Throwable $e) {
            $this->redirect('aapg', ['template_id' => $template_id, 'aapg_error' => rawurlencode($e->getMessage())]);
        }
    }

    public function handle_add_cluster(): void
    {
        $this->guard('aapg_add_cluster');
        $template_id = absint($_POST['template_id'] ?? 0);
        $this->clusters->create($template_id, sanitize_text_field((string) $_POST['topic']), sanitize_text_field((string) $_POST['region']), sanitize_textarea_field((string) ($_POST['keywords'] ?? '')), sanitize_textarea_field((string) ($_POST['unique_facts'] ?? '')));
        $this->redirect('aapg-clusters', ['template_id' => $template_id, 'aapg_notice' => 'cluster_added']);
    }

    public function handle_import_clusters(): void
    {
        $this->guard('aapg_import_clusters');
        $template_id = absint($_POST['template_id'] ?? 0);
        $added = 0;
        $max_rows = 5000;

        if (! empty($_FILES['clusters_csv']['tmp_name']) && (int) ($_FILES['clusters_csv']['size'] ?? 0) <= 5 * MB_IN_BYTES) {
            $handle = fopen((string) $_FILES['clusters_csv']['tmp_name'], 'rb');
            if ($handle) {
                $row_number = 0;
                while ($added < $max_rows && ($row = fgetcsv($handle, 0, ',')) !== false) {
                    $row_number++;
                    $row = array_map([$this, 'normalize_csv_value'], $row);

                    if ($row_number === 1 && in_array(mb_strtolower(trim((string) ($row[0] ?? ''))), ['topic', 'тема'], true)) {
                        continue;
                    }

                    if (count($row) < 2 || trim((string) $row[0]) === '' || trim((string) $row[1]) === '') {
                        continue;
                    }
                    $this->clusters->create($template_id, sanitize_text_field((string) $row[0]), sanitize_text_field((string) $row[1]), sanitize_textarea_field((string) ($row[2] ?? '')), sanitize_textarea_field((string) ($row[3] ?? '')));
                    $added++;
                }
                fclose($handle);
            }
        }

        $this->redirect('aapg-clusters', ['template_id' => $template_id, 'aapg_notice' => 'imported_' . $added]);
    }

    private function normalize_csv_value(mixed $value): string
    {
        $value = ltrim((string) $value, "\xEF\xBB\xBF");
        if (! mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', ['Windows-1251', 'ISO-8859-1']);
        }

        return trim($value);
    }

    public function handle_save_settings(): void
    {
        $this->guard('aapg_save_settings');
        $this->settings->save($_POST);
        update_option('aapg_schedule_enabled', ! empty($_POST['schedule_enabled']), false);
        update_option('aapg_schedule_count', max(1, min(10, absint($_POST['schedule_count'] ?? 1))), false);
        $frequency = in_array(($_POST['schedule_frequency'] ?? 'daily'), ['daily', 'weekly', 'monthly'], true) ? (string) $_POST['schedule_frequency'] : 'daily';
        update_option('aapg_schedule_frequency', $frequency, false);
        Scheduler::reschedule();
        $this->redirect('aapg-settings', ['aapg_notice' => 'settings_saved']);
    }

    /**
     * @param array<int, array<string, mixed>> $nodes
     * @param array<int, string> $selected_paths
     */
    private function render_tree(array $nodes, array $selected_paths): void
    {
		echo '<div class="aapg-tree-level">';
        foreach ($nodes as $node) {
			if (! $this->node_has_editable_fields($node)) {
				continue;
			}

            $path = (string) ($node['path'] ?? '');
            $editable = (bool) ($node['ai_editable'] ?? false);
			$has_children = ! empty($node['children']) && is_array($node['children']);
			$label = (string) ($node['label'] ?? $path);

            if ($editable) {
				printf(
					'<label class="aapg-tree-field"><input class="aapg-tree-checkbox" type="checkbox" name="selected_paths[]" value="%1$s" %2$s><span><strong>%3$s</strong><code class="aapg-field-path">%1$s</code></span></label>',
					esc_attr($path),
					checked(in_array($path, $selected_paths, true), true, false),
					esc_html($label)
				);
			} elseif ($has_children) {
				$count = $this->count_editable_fields($node);
				echo '<details class="aapg-tree-group"' . (($node['type'] ?? '') === 'flexible_content' ? ' open' : '') . '>';
				echo '<summary><strong>' . esc_html($label) . '</strong><span>' . absint($count) . '</span></summary>';
				echo '<div class="aapg-tree-group-content">';
				$this->render_tree($node['children'], $selected_paths);
				echo '</div></details>';
            }
        }
		echo '</div>';
    }

	/**
	 * @param array<string, mixed> $node
	 */
	private function node_has_editable_fields(array $node): bool
	{
		return $this->count_editable_fields($node) > 0;
	}

	/**
	 * @param array<string, mixed> $node
	 */
	private function count_editable_fields(array $node): int
	{
		$count = ! empty($node['ai_editable']) ? 1 : 0;

		foreach (($node['children'] ?? []) as $child) {
			if (is_array($child)) {
				$count += $this->count_editable_fields($child);
			}
		}

		return $count;
	}

    private function row(string $label, string $control): void
    {
        echo '<tr><th scope="row">' . esc_html($label) . '</th><td>' . $control . '</td></tr>';
    }

    private function guard(string $nonce): void
    {
        if (! current_user_can('manage_options') || ! check_admin_referer($nonce)) {
            wp_die(esc_html__('Access denied.', 'acf-ai-page-generator'));
        }
    }

    /**
     * @param array<string, int|string> $args
     */
    private function redirect(string $page, array $args = []): void
    {
        wp_safe_redirect(add_query_arg(array_merge(['page' => $page], $args), admin_url('admin.php')));
        exit;
    }

    private function notice(): void
    {
        if (! empty($_GET['aapg_error'])) {
            echo '<div class="notice notice-error"><p>' . esc_html(rawurldecode((string) $_GET['aapg_error'])) . '</p></div>';
        } elseif (! empty($_GET['aapg_notice'])) {
            echo '<div class="notice notice-success"><p>' . esc_html((string) $_GET['aapg_notice']) . '</p></div>';
        }
    }
}
