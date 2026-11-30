<?php

/**
 * Custom blocks.
 *
 * Every folder in resources/blocks with a block.json is registered here and rendered
 * through the Blade view resources/views/blocks/<folder>.blade.php. Page sections are
 * blocks, never hard-coded markup, so the firm can edit all copy in the editor.
 */

namespace App;

use WP_Block;

/**
 * Render a block through its Blade view.
 *
 * @param  string  $slug  Block folder name, for example "hero".
 * @param  array<string, mixed>  $attributes  Block attributes.
 * @param  string  $content  Rendered inner blocks.
 * @param  WP_Block  $block  Block instance.
 */
function render_block_view(string $slug, array $attributes, string $content, WP_Block $block): string
{
    $view = "blocks.{$slug}";

    // Fail soft: a missing view shows the inner content, not a fatal error.
    if (! view()->exists($view)) {
        return $content;
    }

    return view($view, [
        'attributes' => $attributes,
        'content' => $content,
        'block' => $block,
    ])->render();
}

/**
 * Register the theme's blocks from their block.json metadata.
 *
 * @link https://developer.wordpress.org/reference/functions/register_block_type/
 */
add_action('init', function (): void {
    $files = glob(get_theme_file_path('resources/blocks/*/block.json')) ?: [];

    foreach ($files as $file) {
        $slug = basename(dirname($file));

        register_block_type(dirname($file), [
            'render_callback' => fn (array $attributes, string $content, WP_Block $block): string => render_block_view($slug, $attributes, $content, $block),
        ]);
    }
});

/**
 * Add a block category for the firm's blocks, listed first in the inserter.
 *
 * @link https://developer.wordpress.org/reference/hooks/block_categories_all/
 *
 * @param  array<int, array<string, mixed>>  $categories  Existing categories.
 * @return array<int, array<string, mixed>>
 */
add_filter('block_categories_all', function (array $categories): array {
    array_unshift($categories, [
        'slug' => 'bgl',
        'title' => __('Bradley Goldsmith Law', 'sage'),
        'icon' => null,
    ]);

    return $categories;
});
