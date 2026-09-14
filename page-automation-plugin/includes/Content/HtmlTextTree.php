<?php

declare(strict_types=1);

namespace AAPG\Content;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;

final class HtmlTextTree
{
    private const SUPPORTED_TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'li', 'strong', 'em', 'a'];

    /**
     * @return array<int, array{tag: string, text: string, path: string}>
     */
    public function extract(string $html): array
    {
        $document = $this->document($html);
        $nodes = [];

        foreach ($this->text_nodes($document) as $index => $node) {
            $text = trim((string) $node->nodeValue);
            if ($text === '') {
                continue;
            }

            $nodes[] = [
                'tag' => $this->nearest_supported_tag($node),
                'text' => $text,
                'path' => 'text[' . $index . ']',
            ];
        }

        return $nodes;
    }

    /**
     * @param array<string, string> $replacements
     */
    public function replace_text(string $html, array $replacements): string
    {
        $document = $this->document($html);

        foreach ($this->text_nodes($document) as $index => $node) {
            $path = 'text[' . $index . ']';
            if (! array_key_exists($path, $replacements)) {
                continue;
            }

            $node->nodeValue = $this->preserve_outer_whitespace(
                (string) $node->nodeValue,
                wp_strip_all_tags((string) $replacements[$path])
            );
        }

        $root = $document->getElementById('aapg-root');
        if (! $root) {
            return $html;
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $document->saveHTML($child);
        }

        return $out;
    }

    /**
     * @return array<int, DOMText>
     */
    private function text_nodes(DOMDocument $document): array
    {
        $xpath = new DOMXPath($document);
        $query = '//text()[normalize-space(.) != "" and not(ancestor::script) and not(ancestor::style)]';
        $nodes = [];

        foreach ($xpath->query($query) ?: [] as $node) {
            if ($node instanceof DOMText && $this->nearest_supported_element($node)) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    private function nearest_supported_tag(DOMNode $node): string
    {
        $element = $this->nearest_supported_element($node);
        return $element ? strtolower($element->tagName) : 'text';
    }

    private function nearest_supported_element(DOMNode $node): ?DOMElement
    {
        $parent = $node->parentNode;
        while ($parent && ! ($parent instanceof DOMDocument)) {
            if ($parent instanceof DOMElement && in_array(strtolower($parent->tagName), self::SUPPORTED_TAGS, true)) {
                return $parent;
            }
            $parent = $parent->parentNode;
        }

        return null;
    }

    private function preserve_outer_whitespace(string $original, string $replacement): string
    {
        preg_match('/^\s*/u', $original, $leading);
        preg_match('/\s*$/u', $original, $trailing);

        return ($leading[0] ?? '') . trim($replacement) . ($trailing[0] ?? '');
    }

    private function document(string $html): DOMDocument
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div id="aapg-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        return $document;
    }
}
