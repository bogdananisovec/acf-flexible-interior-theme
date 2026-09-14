<?php

declare(strict_types=1);

namespace AAPG\AI;

interface ProviderInterface
{
    /**
     * @param array<string, mixed> $payload
     */
    public function generate(array $payload): string;
}
