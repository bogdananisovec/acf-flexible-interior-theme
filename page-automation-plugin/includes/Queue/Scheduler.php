<?php

declare(strict_types=1);

namespace AAPG\Queue;

use AAPG\Generator\PageGenerator;
use AAPG\Repository\BatchRepository;
use AAPG\Repository\LogRepository;
use Throwable;

final class Scheduler
{
    public function register(): void
    {
        add_action('aapg_run_scheduled_generation', [$this, 'run']);
        add_action('aapg_generate_scheduled_page', [$this, 'generate_scheduled_page'], 10, 3);
        add_action('aapg_generate_batch_page', [$this, 'generate_batch_page'], 10, 2);
        add_filter('cron_schedules', [$this, 'add_intervals']);
    }

    /**
     * @param array<string, array<string, int|string>> $schedules
     * @return array<string, array<string, int|string>>
     */
    public function add_intervals(array $schedules): array
    {
        $schedules['aapg_monthly'] = [
            'interval' => 30 * DAY_IN_SECONDS,
            'display' => __('Every 30 days for AI Page Generator', 'acf-ai-page-generator'),
        ];

        return $schedules;
    }

    public function run(): void
    {
        $template_id = absint(get_option('aapg_current_template_id', 0));
        $enabled = (bool) get_option('aapg_schedule_enabled', false);
        $count = max(1, min(10, absint(get_option('aapg_schedule_count', 1))));

        if (! $enabled || $template_id <= 0) {
            return;
        }

        for ($i = 0; $i < $count; $i++) {
            $publish_at = $this->distributed_publish_time($i, $count);
            if (function_exists('as_enqueue_async_action')) {
                as_enqueue_async_action('aapg_generate_scheduled_page', [$template_id, 'future', $publish_at], 'aapg');
                continue;
            }

            $this->generate_scheduled_page($template_id, 'future', $publish_at);
        }
    }

    public function generate_scheduled_page(int $template_id, string $status = 'future', ?string $publish_at = null): void
    {
        try {
            (new PageGenerator())->generate_one($template_id, $status, $publish_at);
        } catch (Throwable $e) {
            error_log('[AAPG] Scheduled generation failed: ' . $e->getMessage());
            (new LogRepository())->add('error', 'schedule', $e->getMessage(), [
                'template_id' => $template_id,
                'status' => $status,
                'publish_at' => $publish_at,
            ]);
        }
    }

    public function generate_batch_page(int $template_id, int $batch_id): void
    {
        $batches = new BatchRepository();
        try {
            (new PageGenerator())->generate_one($template_id, 'draft');
            $batches->mark_completed($batch_id);
        } catch (Throwable $e) {
            error_log('[AAPG] Batch generation failed: ' . $e->getMessage());
            (new LogRepository())->add('error', 'batch', $e->getMessage(), [
                'template_id' => $template_id,
                'batch_id' => $batch_id,
            ]);
            $batches->mark_failed($batch_id);
        }
    }

    public static function enqueue_batch(int $template_id, int $count): int
    {
        $batch_id = (new BatchRepository())->create($template_id, $count);

        for ($i = 0; $i < $count; $i++) {
            if (function_exists('as_enqueue_async_action')) {
                as_enqueue_async_action('aapg_generate_batch_page', [$template_id, $batch_id], 'aapg');
            } else {
                wp_schedule_single_event(time() + ($i * 30), 'aapg_generate_batch_page', [$template_id, $batch_id]);
            }
        }

        return $batch_id;
    }

    public static function ensure_event(): void
    {
        if (! (bool) get_option('aapg_schedule_enabled', false)) {
            return;
        }

        $interval = self::period_seconds();

        if (function_exists('as_next_scheduled_action') && function_exists('as_schedule_recurring_action')) {
            if (! as_next_scheduled_action('aapg_run_scheduled_generation', [], 'aapg')) {
                as_schedule_recurring_action(time() + $interval, $interval, 'aapg_run_scheduled_generation', [], 'aapg');
            }

            return;
        }

        if (! wp_next_scheduled('aapg_run_scheduled_generation')) {
            $frequency = (string) get_option('aapg_schedule_frequency', 'daily');
            $recurrence = in_array($frequency, ['daily', 'weekly'], true) ? $frequency : 'aapg_monthly';
            wp_schedule_event(time() + $interval, $recurrence, 'aapg_run_scheduled_generation');
        }
    }

    public static function reschedule(): void
    {
        self::clear_events();
        self::ensure_event();
    }

    public static function clear_events(): void
    {
        wp_clear_scheduled_hook('aapg_run_scheduled_generation');

        if (function_exists('as_unschedule_all_actions')) {
            as_unschedule_all_actions('aapg_run_scheduled_generation', [], 'aapg');
            as_unschedule_all_actions('aapg_generate_scheduled_page', [], 'aapg');
            as_unschedule_all_actions('aapg_generate_batch_page', [], 'aapg');
        }
    }

    private function distributed_publish_time(int $index, int $total): string
    {
        $period = self::period_seconds();
        $slot = (int) floor(($period / max(1, $total)) * $index);
        $jitter = random_int(-900, 900);
        $timestamp = time() + max(300, $slot + $jitter);

        return get_date_from_gmt(gmdate('Y-m-d H:i:s', $timestamp));
    }

    private static function period_seconds(): int
    {
        return match ((string) get_option('aapg_schedule_frequency', 'daily')) {
            'weekly' => WEEK_IN_SECONDS,
            'monthly' => 30 * DAY_IN_SECONDS,
            default => DAY_IN_SECONDS,
        };
    }
}
