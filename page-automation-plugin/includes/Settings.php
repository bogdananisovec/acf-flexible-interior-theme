<?php

declare(strict_types=1);

namespace AAPG;

final class Settings
{
    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $defaults = [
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
        ];

        $saved = get_option('aapg_settings', []);

        $settings = array_merge($defaults, is_array($saved) ? $saved : []);
        $settings['openai_api_key'] = $this->decrypt((string) $settings['openai_api_key']);
        $settings['anthropic_api_key'] = $this->decrypt((string) $settings['anthropic_api_key']);
		$settings['deepseek_api_key'] = $this->decrypt((string) $settings['deepseek_api_key']);

        return $settings;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function save(array $input): void
    {
        $current = $this->all();
        $settings = [
            'provider' => in_array(($input['provider'] ?? 'openai'), ['openai', 'anthropic', 'deepseek'], true) ? (string) $input['provider'] : 'openai',
            'openai_api_key' => $this->encrypt($this->submitted_key($input, 'openai_api_key', (string) $current['openai_api_key'])),
            'openai_model' => sanitize_text_field((string) ($input['openai_model'] ?? $current['openai_model'])),
            'anthropic_api_key' => $this->encrypt($this->submitted_key($input, 'anthropic_api_key', (string) $current['anthropic_api_key'])),
            'anthropic_model' => sanitize_text_field((string) ($input['anthropic_model'] ?? $current['anthropic_model'])),
			'deepseek_api_key' => $this->encrypt($this->submitted_key($input, 'deepseek_api_key', (string) $current['deepseek_api_key'])),
			'deepseek_model' => sanitize_text_field((string) ($input['deepseek_model'] ?? $current['deepseek_model'])),
            'ai_timeout_seconds' => max(15, min(300, absint($input['ai_timeout_seconds'] ?? $current['ai_timeout_seconds']))),
            'uniqueness_threshold' => max(50, min(95, absint($input['uniqueness_threshold'] ?? $current['uniqueness_threshold']))),
            'uniqueness_retries' => max(0, min(5, absint($input['uniqueness_retries'] ?? $current['uniqueness_retries']))),
            'max_extra_wysiwyg_blocks' => max(0, min(10, absint($input['max_extra_wysiwyg_blocks'] ?? $current['max_extra_wysiwyg_blocks']))),
            'enable_extra_wysiwyg_blocks' => ! empty($input['enable_extra_wysiwyg_blocks']),
            'publish_distribution' => in_array(($input['publish_distribution'] ?? 'even_with_jitter'), ['even', 'even_with_jitter'], true) ? (string) $input['publish_distribution'] : 'even_with_jitter',
        ];

        update_option('aapg_settings', $settings, false);
    }

    public function api_key(): string
    {
        $settings = $this->all();
        $provider = (string) $settings['provider'];

        return (string) ($settings[$provider . '_api_key'] ?? '');
    }

    public function model(): string
    {
        $settings = $this->all();
        $provider = (string) $settings['provider'];

        return (string) ($settings[$provider . '_model'] ?? '');
    }

    /** @param array<string, mixed> $input */
    private function submitted_key(array $input, string $name, string $current): string
    {
        $submitted = sanitize_text_field((string) ($input[$name] ?? ''));
        return $submitted !== '' ? $submitted : $current;
    }

    private function encrypt(string $value): string
    {
        if ($value === '' || ! function_exists('openssl_encrypt')) {
            return $value;
        }

        $iv = random_bytes(16);
        $key = hash('sha256', defined('AUTH_KEY') ? AUTH_KEY : wp_salt('auth'), true);
        $encrypted = openssl_encrypt($value, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);

        return $encrypted === false ? $value : 'enc:' . base64_encode($iv . $encrypted);
    }

    private function decrypt(string $value): string
    {
        if ($value === '' || ! str_starts_with($value, 'enc:') || ! function_exists('openssl_decrypt')) {
            return $value;
        }

        $raw = base64_decode(substr($value, 4), true);
        if ($raw === false || strlen($raw) <= 16) {
            return '';
        }

        $iv = substr($raw, 0, 16);
        $encrypted = substr($raw, 16);
        $key = hash('sha256', defined('AUTH_KEY') ? AUTH_KEY : wp_salt('auth'), true);
        $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);

        return is_string($decrypted) ? $decrypted : '';
    }
}
