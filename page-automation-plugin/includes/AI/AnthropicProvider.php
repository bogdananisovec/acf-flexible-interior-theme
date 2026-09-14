<?php

declare(strict_types=1);

namespace AAPG\AI;

final class AnthropicProvider implements ProviderInterface
{
    public function __construct(private readonly string $api_key, private readonly string $model = 'claude-sonnet-4-5', private readonly int $timeout = 60)
    {
    }

    public function generate(array $payload): string
    {
        $response = wp_remote_post('https://api.anthropic.com/v1/messages', [
            'timeout' => $this->timeout,
            'headers' => [
                'x-api-key' => $this->api_key,
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode([
                'model' => $this->model,
                'max_tokens' => 1200,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => (string) ($payload['prompt'] ?? ''),
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE),
        ]);

        if (is_wp_error($response)) {
            throw new \RuntimeException($response->get_error_message());
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);

        if ($code < 200 || $code >= 300) {
            $message = is_array($body) ? (string) ($body['error']['message'] ?? 'Anthropic request failed') : 'Anthropic request failed';
            throw new \RuntimeException($message);
        }

        $text = '';
        foreach (($body['content'] ?? []) as $item) {
            if (is_array($item) && ($item['type'] ?? '') === 'text' && isset($item['text'])) {
                $text .= (string) $item['text'];
            }
        }

        return trim($text);
    }
}
