<?php

declare(strict_types=1);

namespace AAPG\SEO;

final class SeoMetaWriter
{
    public function write(int $post_id, string $title, string $description): void
    {
        if (defined('WPSEO_VERSION')) {
            update_post_meta($post_id, '_yoast_wpseo_title', $title);
            update_post_meta($post_id, '_yoast_wpseo_metadesc', $description);
        }

        if (defined('RANK_MATH_VERSION')) {
            update_post_meta($post_id, 'rank_math_title', $title);
            update_post_meta($post_id, 'rank_math_description', $description);
        }
    }
}
