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

    /**
     * Data for blocks that list site content, keyed by view variable.
     * Queries stay in PHP (see the bgl_block_data_* filters), never in Blade.
     *
     * @param  array<string, mixed>  $data  View data.
     * @param  array<string, mixed>  $attributes  Block attributes.
     */
    $data = (array) apply_filters("bgl_block_data_{$slug}", [], $attributes);

    return view($view, $data + [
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

/**
 * Return a decorative line icon as inline SVG.
 *
 * Paths live in resources/blocks/icons.json so PHP and the block editor draw the same set.
 *
 * @param  string  $name  Icon key, for example "phone". Unknown keys fall back to "check".
 */
function icon(string $name): string
{
    static $icons = null;

    if ($icons === null) {
        $file = get_theme_file_path('resources/blocks/icons.json');
        $json = is_readable($file) ? file_get_contents($file) : '';
        $icons = json_decode($json ?: '{}', true) ?: [];
    }

    $path = $icons[$name] ?? $icons['check'] ?? '';

    if ($path === '') {
        return '';
    }

    return sprintf(
        '<span class="bgl-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="%s" /></svg></span>',
        esc_attr($path)
    );
}

/**
 * Turn a typed phone number into a tel: link. Returns '' when it is not a US number.
 *
 * @param  string  $phone  Phone number as typed, for example "(610) 750-5565".
 */
function tel_link(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';

    if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
        $digits = substr($digits, 1);
    }

    return strlen($digits) === 10 ? "tel:+1{$digits}" : '';
}

/**
 * Data for the Latest articles block: newest published posts, first one featured.
 *
 * @link https://developer.wordpress.org/reference/functions/get_posts/
 */
add_filter('bgl_block_data_latest-posts', function (array $data, array $attributes): array {
    $count = max(1, min(6, (int) ($attributes['count'] ?? 3)));

    $posts = get_posts([
        'numberposts' => $count,
        'post_status' => 'publish',
        'ignore_sticky_posts' => true,
    ]);

    $data['posts'] = array_map(function (\WP_Post $post): array {
        $categories = get_the_category($post->ID);

        return [
            'title' => $post->post_title,
            'url' => (string) get_permalink($post),
            'category' => $categories ? $categories[0]->name : '',
        ];
    }, $posts);

    return $data;
}, 10, 2);
