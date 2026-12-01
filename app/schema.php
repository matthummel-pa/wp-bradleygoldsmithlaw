<?php

/**
 * Search basics the theme provides until an SEO plugin takes over:
 * a meta description and JSON-LD for the firm, its offices, attorneys and articles.
 * Everything is read from the site's own content. Nothing is typed in here.
 */

namespace App;

/**
 * True when an SEO plugin is active and will print its own tags.
 */
function seo_plugin_active(): bool
{
    return defined('RANK_MATH_VERSION') || defined('WPSEO_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION');
}

/**
 * Offices, read from the Office blocks on the consultation page.
 *
 * @return array<int, array<string, string>>
 */
function offices(): array
{
    $page = get_post((int) settings()['consult_page']) ?: get_page_by_path('contact');
    $offices = [];
    $walk = function (array $blocks) use (&$walk, &$offices): void {
        foreach ($blocks as $block) {
            if ($block['blockName'] === 'bgl/office' && ! empty($block['attrs']['name'])) {
                $offices[] = array_map('strval', $block['attrs']);
            }

            $walk($block['innerBlocks'] ?? []);
        }
    };

    $walk($page ? parse_blocks($page->post_content) : []);

    return $offices;
}

/**
 * The firm's social profile addresses, read from the Social Links blocks in the widgets (top bar and footer),
 * so the profiles are typed in one place and the structured data always matches what visitors can see.
 *
 * @return array<int, string>
 */
function social_profiles(): array
{
    $urls = [];
    $walk = function (array $blocks) use (&$walk, &$urls): void {
        foreach ($blocks as $block) {
            if (($block['blockName'] ?? '') === 'core/social-link' && ! empty($block['attrs']['url'])) {
                $urls[] = esc_url_raw((string) $block['attrs']['url']);
            }

            $walk($block['innerBlocks'] ?? []);
        }
    };

    foreach ((array) get_option('widget_block', []) as $widget) {
        if (is_array($widget) && ! empty($widget['content']) && str_contains((string) $widget['content'], 'social-link')) {
            $walk(parse_blocks((string) $widget['content']));
        }
    }

    return array_values(array_unique(array_filter($urls)));
}

/**
 * Data for the compact offices block: the same offices the Contact page shows.
 *
 * @param  array<string, mixed>  $data  View data.
 * @return array<string, mixed>
 */
add_filter('bgl_block_data_locations', function (array $data): array {
    $data['offices'] = offices();

    return $data;
});

/**
 * A Google Maps link that opens directions or the map for an address typed in the editor.
 *
 * @link https://developers.google.com/maps/documentation/urls/get-started#search-action
 *
 * @param  string  $address  Address as typed, possibly with <br> line breaks.
 */
function directions_url(string $address): string
{
    $text = trim(wp_strip_all_tags((string) preg_replace('/<br\s*\/?>/i', ', ', $address)));

    return $text === '' ? '' : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($text);
}

/**
 * One sentence for search results: the excerpt, else the start of the content.
 */
function meta_description(): string
{
    if (is_home() && ! is_front_page()) {
        // The News index: the intro line typed on the News page.
        $blog = (int) get_option('page_for_posts');
        $written = $blog ? trim((string) get_post_meta($blog, '_bgl_seo_description', true)) : '';

        return $written !== '' ? $written : ($blog ? wp_strip_all_tags((string) get_post_field('post_excerpt', $blog)) : '');
    }

    if (! is_singular()) {
        return is_front_page() ? (string) get_bloginfo('description') : wp_strip_all_tags(term_description());
    }

    $post = get_queried_object();
    // A description written for search results wins over the excerpt, which is written for the article cards.
    $written = trim((string) get_post_meta($post->ID, '_bgl_seo_description', true));

    if ($written !== '') {
        return $written;
    }

    $text = has_excerpt($post) ? get_the_excerpt($post) : wp_strip_all_tags(strip_shortcodes(do_blocks($post->post_content)));
    $text = trim((string) preg_replace('/\s+/', ' ', wp_strip_all_tags($text)));

    if (mb_strlen($text) <= 158) {
        return $text;
    }

    // Cut at the last full word under the limit.
    return rtrim(mb_substr($text, 0, (int) mb_strrpos(mb_substr($text, 0, 156), ' ')), ' ,;:') . '…';
}

/**
 * JSON-LD for the current view.
 *
 * @return array<int, array<string, mixed>>
 */
function schema_graph(): array
{
    $home = home_url('/');
    $logo = wp_get_attachment_image_url((int) get_theme_mod('custom_logo'), 'full');
    $firm = array_filter([
        '@type' => 'LegalService',
        '@id' => $home . '#firm',
        'name' => get_bloginfo('name'),
        'url' => $home,
        'logo' => $logo ?: null,
        'image' => $logo ?: null,
        'areaServed' => ['@type' => 'State', 'name' => 'Pennsylvania'],
    ]);

    if ($profiles = social_profiles()) {
        $firm['sameAs'] = $profiles;
    }

    foreach (offices() as $office) {
        if (! empty($office['phone'])) {
            $firm['contactPoint'][] = array_filter([
                '@type' => 'ContactPoint',
                'contactType' => 'customer service',
                'telephone' => $office['phone'],
                'name' => trim($office['name'] . ' ' . ($office['practice'] ?? '')),
                'areaServed' => 'US-PA',
            ]);
        }

        $lines = array_values(array_filter(array_map('trim', preg_split('/<br\s*\/?>/i', $office['address'] ?? '') ?: [])));
        $last = (string) end($lines);
        $address = ['@type' => 'PostalAddress', 'addressCountry' => 'US'];

        // "Wyomissing, PA 19610" on the last line: town, state and ZIP.
        if (preg_match('/^(.+?),\s*([A-Z]{2})(?:\s+(\d{5}))?$/', wp_strip_all_tags($last), $place)) {
            $address += array_filter(['streetAddress' => wp_strip_all_tags(implode(', ', array_slice($lines, 0, -1))), 'addressLocality' => $place[1], 'addressRegion' => $place[2], 'postalCode' => $place[3] ?? '']);
        } else {
            $address['streetAddress'] = wp_strip_all_tags(implode(', ', $lines));
        }

        $firm['department'][] = array_filter([
            '@type' => 'LegalService',
            'name' => trim(get_bloginfo('name') . ': ' . ($office['practice'] ?? $office['name'])),
            'address' => $address,
            'telephone' => $office['phone'] ?? '',
            'faxNumber' => $office['fax'] ?? '',
            'hasMap' => directions_url((string) ($office['address'] ?? '')) ?: null,
            'parentOrganization' => ['@id' => $home . '#firm'],
        ]);
    }

    $graph = [$firm];

    if (is_singular('attorney')) {
        $details = attorney_details(get_queried_object_id());
        $graph[] = array_filter([
            '@type' => 'Person',
            '@id' => get_permalink() . '#person',
            'name' => get_the_title(),
            'url' => get_permalink(),
            'jobTitle' => trim($details['role'] . ' ' . __('Attorney', 'sage')),
            'telephone' => $details['phone'],
            'image' => get_the_post_thumbnail_url(null, 'large') ?: null,
            'description' => meta_description(),
            'worksFor' => ['@id' => $home . '#firm'],
        ]);
    } elseif (is_singular('post')) {
        $graph[] = array_filter([
            '@type' => 'Article',
            'headline' => get_the_title(),
            'url' => get_permalink(),
            'datePublished' => get_the_date('c'),
            'dateModified' => get_the_modified_date('c'),
            'image' => get_the_post_thumbnail_url(null, 'large') ?: null,
            'description' => meta_description(),
            'inLanguage' => get_bloginfo('language'),
            'publisher' => ['@id' => $home . '#firm'],
            'author' => ['@id' => $home . '#firm'],
        ]);
    }

    if (is_page() && (int) get_queried_object_id() === (int) settings()['consult_page']) {
        $graph[] = array_filter([
            '@type' => 'ContactPage',
            '@id' => get_permalink() . '#webpage',
            'url' => get_permalink(),
            'name' => wp_strip_all_tags(get_the_title()),
            'description' => meta_description() ?: null,
            'about' => ['@id' => $home . '#firm'],
            'inLanguage' => get_bloginfo('language'),
        ]);
    }

    if (is_singular(['page', 'post']) && ($faq = faq_entities((string) get_post_field('post_content', get_queried_object_id())))) {
        $graph[] = ['@type' => 'FAQPage', 'mainEntity' => $faq];
    }

    return $graph;
}

/**
 * Questions and answers from the Details blocks on a page, as FAQPage entities.
 * Only text the visitor can read on the page is used, so the markup always matches the page.
 *
 * @link https://developers.google.com/search/docs/appearance/structured-data/faqpage
 *
 * @param  string  $content  Post content.
 * @return array<int, array<string, mixed>>
 */
function faq_entities(string $content): array
{
    $entities = [];
    $walk = function (array $blocks) use (&$walk, &$entities): void {
        foreach ($blocks as $block) {
            if (($block['blockName'] ?? '') === 'core/details' && preg_match('#<summary[^>]*>(.*?)</summary>#s', (string) $block['innerHTML'], $question)) {
                $answer = trim(wp_strip_all_tags(implode(' ', array_map('render_block', $block['innerBlocks']))));
                $title = trim(wp_strip_all_tags($question[1]));

                if ($title !== '' && $answer !== '') {
                    $entities[] = [
                        '@type' => 'Question',
                        'name' => $title,
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
                    ];
                }
            }

            $walk($block['innerBlocks'] ?? []);
        }
    };

    $walk(parse_blocks($content));

    return $entities;
}

/**
 * With Rank Math active the theme prints no schema of its own, so hand it the FAQ entity.
 *
 * @link https://rankmath.com/kb/filters-hooks-api-developer/
 *
 * @param  array<string, mixed>  $data  Rank Math's entities for this page.
 * @return array<string, mixed>
 */
add_filter('rank_math/json_ld', function (array $data): array {
    if (is_singular(['page', 'post']) && ($faq = faq_entities((string) get_post_field('post_content', get_queried_object_id())))) {
        $data['bglFaq'] = ['@type' => 'FAQPage', 'mainEntity' => $faq];
    }

    return $data;
}, 99);

/**
 * Print the tags, unless an SEO plugin is doing it.
 *
 * @link https://developer.wordpress.org/reference/hooks/wp_head/
 */
add_action('wp_head', function (): void {
    if (seo_plugin_active() || is_404() || is_search()) {
        return;
    }

    $description = meta_description();

    if ($description !== '') {
        echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    }

    // wp_json_encode() escapes "<" and ">" with these flags, so the JSON cannot close the script tag.
    echo '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@graph' => schema_graph()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}, 5);

/**
 * The search title written for an article, when no SEO plugin is supplying titles.
 *
 * @link https://developer.wordpress.org/reference/hooks/document_title_parts/
 *
 * @param  array<string, string>  $parts  Title parts.
 * @return array<string, string>
 */
add_filter('document_title_parts', function (array $parts): array {
    $news = is_home() && ! is_front_page();

    if (seo_plugin_active() || ! (is_singular('post') || $news)) {
        return $parts;
    }

    $id = $news ? (int) get_option('page_for_posts') : (int) get_queried_object_id();
    $written = trim((string) get_post_meta($id, '_bgl_seo_title', true));

    if ($written !== '') {
        $parts['title'] = $written;
    }

    return $parts;
});
