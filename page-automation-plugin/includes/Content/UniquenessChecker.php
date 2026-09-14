<?php

declare(strict_types=1);

namespace AAPG\Content;

final class UniquenessChecker
{
    /**
     * @return array<int, string>
     */
    public function fingerprint(string $text, int $size = 5): array
    {
        $normalized = preg_replace('/\s+/u', ' ', mb_strtolower(wp_strip_all_tags($text))) ?: '';
        $words = preg_split('/\s+/u', trim($normalized)) ?: [];
        $shingles = [];

        for ($i = 0; $i <= count($words) - $size; $i++) {
            $shingles[] = sha1(implode(' ', array_slice($words, $i, $size)));
        }

        return array_values(array_unique($shingles));
    }

    /**
     * @param array<int, string> $a
     * @param array<int, string> $b
     */
    public function similarity(array $a, array $b): float
    {
        if ($a === [] || $b === []) {
            return 0.0;
        }

        $intersection = count(array_intersect($a, $b));
        $union = count(array_unique(array_merge($a, $b)));

        return $union > 0 ? ($intersection / $union) * 100 : 0.0;
    }
}
