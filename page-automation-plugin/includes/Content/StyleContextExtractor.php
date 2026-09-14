<?php

declare(strict_types=1);

namespace AAPG\Content;

final class StyleContextExtractor
{
    public function extract(int $max_chars = 6000): string
    {
        $theme = wp_get_theme();
        $dir = get_stylesheet_directory();
        $candidates = [
            $dir . '/style.css',
            $dir . '/assets/css/layout.css',
            $dir . '/assets/css/site-animations.css',
            $dir . '/assets/css/style.css',
            $dir . '/assets/css/main.css',
            $dir . '/dist/style.css',
            $dir . '/dist/main.css',
        ];

        $parts = ['theme=' . $theme->get('Name')];
        foreach ($candidates as $file) {
            if (! is_readable($file)) {
                continue;
            }

            $css = (string) file_get_contents($file);
            $parts[] = $this->extract_relevant_css($css);
            if (mb_strlen(implode("\n", $parts)) >= $max_chars) {
                break;
            }
        }

        return mb_substr(trim(implode("\n", array_filter($parts))), 0, $max_chars);
    }

    private function extract_relevant_css(string $css): string
    {
        $css = preg_replace('~/\*.*?\*/~s', '', $css) ?: $css;
        $matches = [];
        preg_match_all('/--[a-z0-9_-]+\s*:\s*[^;]+;/i', $css, $matches);
        $vars = array_slice($matches[0] ?? [], 0, 80);

        $rules = [];
        preg_match_all('/(?:^|})\s*([^@}{]+)\{([^{}]+)\}/m', $css, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $selector = trim((string) ($match[1] ?? ''));
            if ($selector === '' || (! str_contains($selector, '.') && ! preg_match('/\b(body|h1|h2|h3|h4|p|a|ul|ol|li)\b/i', $selector))) {
                continue;
            }

            $rule = $selector . '{' . trim((string) ($match[2] ?? '')) . '}';
            $rules[] = trim(preg_replace('/\s+/', ' ', $rule) ?: $rule);
            if (count($rules) >= 60) {
                break;
            }
        }

        return trim("vars:\n" . implode("\n", $vars) . "\nrules:\n" . implode("\n", $rules));
    }
}
