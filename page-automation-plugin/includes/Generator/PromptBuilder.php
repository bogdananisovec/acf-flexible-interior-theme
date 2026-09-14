<?php

declare(strict_types=1);

namespace AAPG\Generator;

final class PromptBuilder
{
    public function field_prompt(string $original, string $field_label, string $field_type, object $cluster, int $min, int $max): string
    {
        return implode("\n", [
            'Ты генерируешь текст для WordPress-страницы на русском языке.',
            'Меняй только текст. Не добавляй пояснения, markdown, кавычки вокруг ответа или варианты.',
            'Сохрани смысловую роль поля и примерный объем.',
            'Поле: ' . $field_label,
            'Тип поля: ' . $field_type,
            'Тематика: ' . (string) $cluster->topic,
            'Регион: ' . (string) $cluster->region,
            'Ключевые слова: ' . (string) $cluster->keywords,
            'Уникальные факты, которые нужно включить как есть если они заполнены: ' . (string) $cluster->unique_facts,
            'Допустимая длина: от ' . $min . ' до ' . $max . ' символов.',
            'Исходный текст:',
            $original,
        ]);
    }

    public function seo_prompt(string $kind, object $cluster, int $min, int $max): string
    {
        return implode("\n", [
            'Сгенерируй ' . $kind . ' для WordPress-страницы на русском языке.',
            'Ответ должен быть только готовым текстом без пояснений и без кавычек.',
            'Тематика: ' . (string) $cluster->topic,
            'Регион: ' . (string) $cluster->region,
            'Ключевые слова: ' . (string) $cluster->keywords,
            'Длина: от ' . $min . ' до ' . $max . ' символов.',
        ]);
    }

    /** @param array<int, array{tag:string,text:string,path:string}> $nodes */
    public function wysiwyg_nodes_prompt(array $nodes, string $field_label, object $cluster): string
    {
        return implode("\n", [
            'Перепиши текстовые узлы WYSIWYG-поля WordPress на русском языке.',
            'Верни только JSON-объект, где ключи полностью совпадают с path, а значения содержат только новый текст.',
            'Не добавляй HTML, markdown, новые ключи или пояснения.',
            'Сохрани роль, смысл и примерный объем каждого фрагмента. Не объединяй фрагменты.',
            'Поле: ' . $field_label,
            'Тематика: ' . (string) $cluster->topic,
            'Регион: ' . (string) $cluster->region,
            'Ключевые слова: ' . (string) $cluster->keywords,
            'Уникальные факты: ' . (string) $cluster->unique_facts,
            'Узлы: ' . wp_json_encode($nodes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    public function extra_wysiwyg_block_prompt(object $cluster, string $block_sequence, string $style_context, string $html_examples): string
    {
        return implode("\n", [
            'Оцени, нужен ли странице дополнительный WYSIWYG-блок для раскрытия темы.',
            'Верни только JSON без markdown: {"add":true|false,"reason":"...","html":"..."}',
            'Если add=false, html должен быть пустой строкой.',
            'Если add=true, html должен использовать только семантический HTML и структуру из предоставленных примеров.',
            'Не добавляй inline-стили, новые CSS-классы или элементы, которых нет в примерах.',
            'Не меняй структуру страницы и не имитируй отдельный дизайн-компонент внутри WYSIWYG.',
            'Не используй table, shortcode, script, iframe. Разрешены h2/h3/p/ul/ol/li/span/strong/em/a/div.',
            'Добавляй блок только если ключевые слова тематически не раскрыты существующими блоками.',
            'Тематика: ' . (string) $cluster->topic,
            'Регион: ' . (string) $cluster->region,
            'Ключевые слова: ' . (string) $cluster->keywords,
            'Уникальные факты: ' . (string) $cluster->unique_facts,
            'Последовательность блоков страницы: ' . $block_sequence,
            'Style context сайта: ' . $style_context,
            'Примеры HTML существующих WYSIWYG-блоков: ' . $html_examples,
        ]);
    }
}
