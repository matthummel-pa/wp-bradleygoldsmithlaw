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

    $query = [
        'numberposts' => $count,
        'post_status' => 'publish',
        'ignore_sticky_posts' => true,
    ];

    // Optional: only articles from one category, given by its slug.
    $category = sanitize_title((string) ($attributes['category'] ?? ''));

    if ($category !== '' && term_exists($category, 'category')) {
        $query['category_name'] = $category;
    }

    $posts = get_posts($query);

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

/**
 * ID used to link to a heading: its own anchor if the editor set one, else one made from its text.
 */
function heading_id(string $text, string $anchor = ''): string
{
    return $anchor !== '' ? $anchor : 'h-' . sanitize_title(wp_strip_all_tags($text));
}

/**
 * Give every second-level heading an id, so the "On this page" block can link to it.
 *
 * @link https://developer.wordpress.org/reference/hooks/render_block_this-name/
 */
add_filter('render_block_core/heading', function (string $html, array $block): string {
    if ((int) ($block['attrs']['level'] ?? 2) !== 2) {
        return $html;
    }

    $tags = new \WP_HTML_Tag_Processor($html);

    if ($tags->next_tag('h2') && $tags->get_attribute('id') === null) {
        $tags->set_attribute('id', heading_id($html));

        return $tags->get_updated_html();
    }

    return $html;
}, 10, 2);

/**
 * Data for the "On this page" block: the second-level headings of the current page or article.
 */
add_filter('bgl_block_data_toc', function (array $data): array {
    $post = get_post();
    $headings = [];

    $walk = function (array $blocks) use (&$walk, &$headings): void {
        foreach ($blocks as $block) {
            if ($block['blockName'] === 'core/heading' && (int) ($block['attrs']['level'] ?? 2) === 2) {
                // Plain text: entities such as &amp; are decoded here and escaped again when printed.
                $text = html_entity_decode(trim(wp_strip_all_tags($block['innerHTML'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');

                if ($text !== '') {
                    $headings[] = ['text' => $text, 'id' => heading_id($block['innerHTML'], (string) ($block['attrs']['anchor'] ?? ''))];
                }
            }

            $walk($block['innerBlocks'] ?? []);
        }
    };

    if ($post && is_singular()) {
        $walk(parse_blocks($post->post_content));
    }

    $data['headings'] = $headings;

    return $data;
});

/**
 * One of the theme's own line drawings as inline SVG, for decoration only.
 *
 * Only known names are accepted and the files ship with the theme, so no path or markup from a visitor
 * or an editor can reach this function. The drawing is hidden from screen readers.
 *
 * @param  string  $name  Drawing name: "together", "books" or "signpost".
 */
function illustration(string $name): string
{
    if (! in_array($name, ['together', 'books', 'signpost'], true)) {
        return '';
    }

    $file = get_theme_file_path("resources/images/illustrations/{$name}.svg");
    $svg = is_readable($file) ? (string) file_get_contents($file) : '';

    return $svg === '' ? '' : str_replace('<svg ', '<svg aria-hidden="true" focusable="false" ', $svg);
}

/**
 * The drawing for a page header that has no photo, chosen by the kind of page.
 * The home page, article pages and policy pages get none.
 */
function band_illustration(): string
{
    if (is_front_page() || is_page(['privacy-policy', 'accessibility'])) {
        return '';
    }

    if (is_404()) {
        return illustration('signpost');
    }

    if (is_home() || is_category() || is_tag() || is_search() || is_page('resources')) {
        return illustration('books');
    }

    return is_page() ? illustration('together') : '';
}
