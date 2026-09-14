<?php

declare(strict_types=1);

namespace AAPG\AI;

use InvalidArgumentException;

final class ProviderFactory
{
    public function make(string $provider, string $api_key, string $model, int $timeout): ProviderInterface
    {
        return match ($provider) {
            'openai' => new OpenAIProvider($api_key, $model, $timeout),
            'anthropic' => new AnthropicProvider($api_key, $model, $timeout),
			'deepseek' => new DeepSeekProvider($api_key, $model, $timeout),
            default => throw new InvalidArgumentException('Unsupported AI provider: ' . $provider),
        };
    }
}
