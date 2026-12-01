<?php

/**
 * Helpers for the News index, single articles and the Resources hub.
 *
 * Queries live here, not in Blade. Everything is read from the site's own posts and
 * categories, so nothing on these layouts is written by hand.
 */

namespace App;

/**
 * Links for the category row on the News index and category pages: "All", then each category that has posts.
 *
 * @link https://developer.wordpress.org/reference/functions/get_categories/
 *
 * @return array<int, array{label: string, slug: string, url: string, current: bool, count: int}>
 */
function category_chips(): array
{
    $blog = (int) get_option('page_for_posts');
    $chips = [['label' => __('All', 'sage'), 'slug' => 'all', 'url' => $blog ? (string) get_permalink($blog) : home_url('/'), 'current' => is_home(), 'count' => (int) wp_count_posts()->publish]];

    $terms = get_categories([
        'hide_empty' => true,
        // Not hierarchical: a parent such as Resources has no articles of its own, so it gets no chip.
        'hierarchical' => false,
        'orderby' => 'name',
        'exclude' => [(int) get_option('default_category')],
    ]);

    foreach ($terms as $term) {
        $chips[] = ['label' => $term->name, 'slug' => $term->slug, 'url' => (string) get_category_link($term), 'current' => is_category($term->term_id), 'count' => (int) $term->count];
    }

    return $chips;
}

/**
 * Whole minutes to read a post at an average pace, never less than one.
 *
 * @param  int|null  $postId  Post ID; the current post when null.
 */
function reading_time(?int $postId = null): int
{
    $text = trim(wp_strip_all_tags((string) get_post_field('post_content', $postId)));
    $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []);

    return max(1, (int) ceil($words / 200));
}

/**
 * Other articles to read next: same category first, then the newest ones to fill the row.
 *
 * @link https://developer.wordpress.org/reference/functions/get_posts/
 *
 * @param  int  $postId  Article the visitor is reading.
 * @param  int  $count  How many to return.
 * @return array<int, array{title: string, url: string, category: string, excerpt: string}>
 */
function related_posts(int $postId, int $count = 3): array
{
    $base = ['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => $count, 'no_found_rows' => true, 'ignore_sticky_posts' => true, 'fields' => 'ids'];
    $categories = wp_get_post_categories($postId);
    $ids = $categories ? get_posts($base + ['category__in' => $categories, 'post__not_in' => [$postId]]) : [];

    if (count($ids) < $count) {
        $ids = array_merge($ids, get_posts(array_merge($base, ['numberposts' => $count - count($ids), 'post__not_in' => array_merge([$postId], $ids)])));
    }

    return array_map(function (int $id): array {
        $category = get_the_category($id)[0] ?? null;

        return [
            'title' => get_the_title($id),
            'url' => (string) get_permalink($id),
            'category' => $category ? $category->name : '',
            // Decoded here, and the ending is a plain character, because Blade escapes the text again.
            // Only the written excerpt is used, never a cut of the article body.
            'excerpt' => has_excerpt($id) ? html_entity_decode(wp_strip_all_tags(get_the_excerpt($id)), ENT_QUOTES, 'UTF-8') : '',
        ];
    }, $ids);
}

/**
 * Data for the Topics block: the child categories of one parent, each with its article count.
 *
 * @param  array<string, mixed>  $data  View data.
 * @param  array<string, mixed>  $attributes  Block attributes.
 * @return array<string, mixed>
 */
add_filter('bgl_block_data_topics', function (array $data, array $attributes): array {
    $parent = get_category_by_slug((string) (($attributes['parent'] ?? '') ?: 'resources'));
    $terms = $parent ? get_categories(['parent' => $parent->term_id, 'hide_empty' => true, 'orderby' => 'name']) : [];

    // One icon per topic; an unknown new topic gets the document icon.
    $icons = [
        'add-adhd' => 'person', 'autism' => 'heart', 'behavioral-support' => 'shield', 'bullying' => 'shield',
        'discipline' => 'document', 'extended-school-year' => 'calendar', 'general-tips' => 'check', 'iep-meetings' => 'chat',
        'medical-assistance' => 'heart', 'mental-health' => 'heart', 'private-school' => 'book', 'rare-and-complex-disorders' => 'person',
        'section-504' => 'document', 'settlement' => 'document', 'sexual-harassment' => 'shield', 'transition' => 'signpost',
        'visual-impairment' => 'book',
    ];

    $data['topics'] = array_map(fn ($term): array => [
        'icon' => $icons[$term->slug] ?? 'document',
        'name' => $term->name,
        'url' => (string) get_category_link($term),
        'count' => (int) $term->count,
        'text' => wp_strip_all_tags(category_description($term)),
    ], $terms);

    return $data;
}, 10, 2);

/**
 * Page 2, 3 and so on of the News index.
 *
 * The category base is also "news", so core's category rule (news/anything) catches /news/page/2/ first and it
 * returns a 404. This rule goes ahead of it. Flush permalinks after a deploy (wp rewrite flush) so it takes effect.
 *
 * @link https://developer.wordpress.org/reference/functions/add_rewrite_rule/
 */
add_action('init', function (): void {
    $blog = (int) get_option('page_for_posts');
    $path = $blog ? get_page_uri($blog) : '';

    if ($path === '') {
        return;
    }

    add_rewrite_rule('^' . preg_quote($path, '/') . '/page/([0-9]{1,})/?$', 'index.php?pagename=' . $path . '&paged=$matches[1]', 'top');
});

/**
 * The News index lists every article on one page, so the topic buttons can filter it without a page load.
 * There are few enough articles that this stays light; the cap is a safety limit.
 *
 * @link https://developer.wordpress.org/reference/hooks/pre_get_posts/
 */
add_action('pre_get_posts', function (\WP_Query $query): void {
    if (! is_admin() && $query->is_main_query() && $query->is_home()) {
        $query->set('posts_per_page', 100);
        $query->set('no_found_rows', true);
    }
});

/**
 * Topic slugs for an article, space separated, for the filter on the News index.
 *
 * @param  int|null  $postId  Post ID; the current post when null.
 */
function topic_slugs(?int $postId = null): string
{
    $slugs = array_map(fn ($term): string => $term->slug, get_the_category($postId) ?: []);

    return implode(' ', $slugs);
}
