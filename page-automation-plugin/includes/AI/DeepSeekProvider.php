<?php

declare(strict_types=1);

namespace AAPG\AI;

final class DeepSeekProvider implements ProviderInterface
{
    public function __construct(private readonly string $api_key, private readonly string $model = 'deepseek-v4-flash', private readonly int $timeout = 60)
    {
    }

    public function generate(array $payload): string
    {
        $response = wp_remote_post('https://api.deepseek.com/chat/completions', [
            'timeout' => $this->timeout,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode([
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => (string) ($payload['prompt'] ?? ''),
                    ],
                ],
                'stream' => false,
            ], JSON_UNESCAPED_UNICODE),
        ]);

        if (is_wp_error($response)) {
            throw new \RuntimeException($response->get_error_message());
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);

        if ($code < 200 || $code >= 300) {
            $message = is_array($body) ? (string) ($body['error']['message'] ?? 'Ошибка запроса к DeepSeek') : 'Ошибка запроса к DeepSeek';
            throw new \RuntimeException($message);
        }

        $text = $body['choices'][0]['message']['content'] ?? '';

        if (! is_string($text) || trim($text) === '') {
            throw new \RuntimeException('DeepSeek вернул пустой ответ.');
        }

        return trim($text);
    }
}
