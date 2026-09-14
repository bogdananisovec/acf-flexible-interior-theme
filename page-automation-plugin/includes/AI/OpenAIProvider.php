<?php

declare(strict_types=1);

namespace AAPG\AI;

final class OpenAIProvider implements ProviderInterface
{
    public function __construct(private readonly string $api_key, private readonly string $model = 'gpt-5.4-mini', private readonly int $timeout = 60)
    {
    }

    public function generate(array $payload): string
    {
        $response = wp_remote_post('https://api.openai.com/v1/responses', [
            'timeout' => $this->timeout,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode([
                'model' => $this->model,
                'input' => (string) ($payload['prompt'] ?? ''),
            ], JSON_UNESCAPED_UNICODE),
        ]);

        if (is_wp_error($response)) {
            throw new \RuntimeException($response->get_error_message());
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);

        if ($code < 200 || $code >= 300) {
            $message = is_array($body) ? (string) ($body['error']['message'] ?? 'OpenAI request failed') : 'OpenAI request failed';
            throw new \RuntimeException($message);
        }

        if (isset($body['output_text']) && is_string($body['output_text'])) {
            return trim($body['output_text']);
        }

        return trim($this->extract_output_text(is_array($body['output'] ?? null) ? $body['output'] : []));
    }

    /**
     * @param array<int, mixed> $output
     */
    private function extract_output_text(array $output): string
    {
        $text = '';

        foreach ($output as $item) {
            if (! is_array($item)) {
                continue;
            }

            foreach (($item['content'] ?? []) as $content) {
                if (is_array($content) && isset($content['text']) && is_string($content['text'])) {
                    $text .= $content['text'];
                }
            }
        }

        return $text;
    }
}
