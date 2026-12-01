<?php

/**
 * WordPress Abilities API: public, read-only abilities for AI agents and other tools.
 *
 * Each ability returns information the site already publishes: firm details, offices, practice
 * areas, attorneys and articles. There are no write abilities, and nothing here reads or sends
 * the consultation form, visitor data or anything behind a login.
 *
 * Needs WordPress 6.9 or newer. On older versions the functions do not exist and this file does nothing.
 *
 * @link https://developer.wordpress.org/apis/abilities-api/
 * @link https://developer.wordpress.org/reference/functions/wp_register_ability/
 */

namespace App;

/**
 * The ability category. Categories register on their own action, before the abilities that use them.
 */
add_action('wp_abilities_api_categories_init', function (): void {
    if (! function_exists('wp_register_ability_category')) {
        return;
    }

    wp_register_ability_category('bgl-firm', [
        'label' => __('Bradley Goldsmith Law', 'sage'),
        'description' => __('Public information about the firm: offices, attorneys, practice areas and articles.', 'sage'),
    ]);
});

/**
 * Practice area pages: the children of the Practice Areas page.
 *
 * @return array<int, array{title: string, url: string, summary: string}>
 */
function practice_area_list(): array
{
    $parent = get_page_by_path('practice-areas');
    $pages = $parent ? get_pages(['child_of' => $parent->ID, 'post_status' => 'publish', 'sort_column' => 'menu_order,post_title']) : [];

    return array_map(fn ($page): array => [
        'title' => wp_strip_all_tags(get_the_title($page)),
        'url' => (string) get_permalink($page),
        'summary' => wp_strip_all_tags((string) $page->post_excerpt),
    ], $pages);
}

/**
 * Published articles, newest first, optionally filtered. Input is sanitized and capped here.
 *
 * @param  array<string, mixed>|null  $input  Optional "query" text, "category" slug and "limit" (1 to 20).
 * @return array<int, array{title: string, url: string, date: string, category: string, summary: string}>
 */
function article_search(?array $input): array
{
    $input = (array) $input;
    $query = new \WP_Query(array_filter([
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => max(1, min(20, (int) ($input['limit'] ?? 5))),
        's' => sanitize_text_field((string) ($input['query'] ?? '')),
        'category_name' => sanitize_title((string) ($input['category'] ?? '')),
        'no_found_rows' => true,
        'ignore_sticky_posts' => true,
    ], fn ($value) => $value !== ''));

    return array_map(function (\WP_Post $post): array {
        $category = get_the_category($post->ID)[0] ?? null;

        return [
            'title' => wp_strip_all_tags(get_the_title($post)),
            'url' => (string) get_permalink($post),
            'date' => get_the_date('Y-m-d', $post),
            'category' => $category ? $category->name : '',
            'summary' => wp_trim_words(html_entity_decode(wp_strip_all_tags(get_the_excerpt($post)), ENT_QUOTES, 'UTF-8'), 40, '…'),
        ];
    }, $query->posts);
}

/**
 * Register the abilities. They are read-only, public and exposed through the REST API.
 *
 * @link https://developer.wordpress.org/reference/hooks/wp_abilities_api_init/
 */
add_action('wp_abilities_api_init', function (): void {
    if (! function_exists('wp_register_ability')) {
        return;
    }

    // Shared settings: public information, so anyone may read it, and nothing is changed by calling it.
    $shared = [
        'category' => 'bgl-firm',
        'permission_callback' => '__return_true',
        'meta' => ['show_in_rest' => true, 'annotations' => ['readonly' => true, 'destructive' => false, 'idempotent' => true]],
    ];

    wp_register_ability('bgl/get-firm-info', $shared + [
        'label' => __('Get firm information', 'sage'),
        'description' => __('Returns the firm name, website address, tagline, a short summary, the contact page address and the languages the site offers.', 'sage'),
        'output_schema' => [
            'type' => 'object',
            'properties' => [
                'name' => ['type' => 'string'],
                'url' => ['type' => 'string'],
                'tagline' => ['type' => 'string'],
                'summary' => ['type' => 'string'],
                'contactPageUrl' => ['type' => 'string'],
                'serviceArea' => ['type' => 'string'],
                'languages' => ['type' => 'array', 'items' => ['type' => 'string']],
            ],
        ],
        'execute_callback' => function (): array {
            $about = get_page_by_path('about');

            return [
                'name' => get_bloginfo('name'),
                'url' => home_url('/'),
                'tagline' => get_bloginfo('description'),
                'summary' => $about ? wp_strip_all_tags((string) $about->post_excerpt) : '',
                'contactPageUrl' => consultation_url(),
                'serviceArea' => 'Pennsylvania',
                'languages' => array_values(array_map(fn ($language) => (string) ($language['label'] ?? ''), language_links())),
            ];
        },
    ]);

    wp_register_ability('bgl/list-offices', $shared + [
        'label' => __('List offices', 'sage'),
        'description' => __('Returns each office with its practice, address, phone, fax, hours and a map link, exactly as shown on the Contact page.', 'sage'),
        'output_schema' => [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'name' => ['type' => 'string'],
                    'practice' => ['type' => 'string'],
                    'address' => ['type' => 'string'],
                    'phone' => ['type' => 'string'],
                    'fax' => ['type' => 'string'],
                    'hours' => ['type' => 'string'],
                    'mapUrl' => ['type' => 'string'],
                ],
            ],
        ],
        'execute_callback' => fn (): array => array_map(fn (array $office): array => [
            'name' => wp_strip_all_tags($office['name'] ?? ''),
            'practice' => wp_strip_all_tags($office['practice'] ?? ''),
            'address' => trim(wp_strip_all_tags((string) preg_replace('/<br\s*\/?>/i', ', ', $office['address'] ?? ''))),
            'phone' => wp_strip_all_tags($office['phone'] ?? ''),
            'fax' => wp_strip_all_tags($office['fax'] ?? ''),
            'hours' => wp_strip_all_tags($office['hours'] ?? ''),
            'mapUrl' => directions_url((string) ($office['address'] ?? '')),
        ], offices()),
    ]);

    wp_register_ability('bgl/list-practice-areas', $shared + [
        'label' => __('List practice areas', 'sage'),
        'description' => __('Returns each practice area page with its title, address and one-line summary.', 'sage'),
        'output_schema' => [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'title' => ['type' => 'string'],
                    'url' => ['type' => 'string'],
                    'summary' => ['type' => 'string'],
                ],
            ],
        ],
        'execute_callback' => fn (): array => practice_area_list(),
    ]);

    wp_register_ability('bgl/list-attorneys', $shared + [
        'label' => __('List attorneys', 'sage'),
        'description' => __('Returns each attorney with their practice, office, phone number, short summary and biography address.', 'sage'),
        'output_schema' => [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'name' => ['type' => 'string'],
                    'practice' => ['type' => 'string'],
                    'office' => ['type' => 'string'],
                    'phone' => ['type' => 'string'],
                    'summary' => ['type' => 'string'],
                    'url' => ['type' => 'string'],
                ],
            ],
        ],
        'execute_callback' => fn (): array => array_map(fn (array $attorney): array => [
            'name' => wp_strip_all_tags($attorney['name']),
            'practice' => wp_strip_all_tags($attorney['role']),
            'office' => wp_strip_all_tags($attorney['office']),
            'phone' => wp_strip_all_tags($attorney['phone']),
            'summary' => wp_strip_all_tags($attorney['excerpt']),
            'url' => $attorney['url'],
        ], (array) (apply_filters('bgl_block_data_attorneys', [])['attorneys'] ?? [])),
    ]);

    wp_register_ability('bgl/search-articles', $shared + [
        'label' => __('Search articles', 'sage'),
        'description' => __('Searches the published articles. Optional text, topic (category slug) and a limit of 1 to 20. Returns title, address, date, topic and a short summary, newest first.', 'sage'),
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string', 'description' => 'Words to search for.', 'maxLength' => 200],
                'category' => ['type' => 'string', 'description' => 'Topic slug, for example "section-504".', 'maxLength' => 100],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 20, 'default' => 5],
            ],
            'additionalProperties' => false,
        ],
        'output_schema' => [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'title' => ['type' => 'string'],
                    'url' => ['type' => 'string'],
                    'date' => ['type' => 'string'],
                    'category' => ['type' => 'string'],
                    'summary' => ['type' => 'string'],
                ],
            ],
        ],
        'execute_callback' => fn ($input = null): array => article_search(is_array($input) ? $input : null),
    ]);
});
