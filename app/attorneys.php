<?php

/**
 * Attorneys.
 *
 * Attorneys are their own content type so cards, popups and bio pages all read from
 * one place. The "attorneys" slug keeps the live site's /attorneys/<name>/ URLs.
 */

namespace App;

use WP_Post;

/** Extra details shown on cards and bios: meta key => field label. */
const ATTORNEY_FIELDS = [
    'bgl_role' => 'Practice',
    'bgl_office' => 'Office',
    'bgl_phone' => 'Phone',
];

/**
 * Register the attorney post type and its fields.
 *
 * @link https://developer.wordpress.org/reference/functions/register_post_type/
 * @link https://developer.wordpress.org/reference/functions/register_post_meta/
 */
add_action('init', function (): void {
    register_post_type('attorney', [
        'labels' => [
            'name' => __('Attorneys', 'sage'),
            'singular_name' => __('Attorney', 'sage'),
            'add_new_item' => __('Add attorney', 'sage'),
            'edit_item' => __('Edit attorney', 'sage'),
            'featured_image' => __('Headshot', 'sage'),
            'set_featured_image' => __('Set headshot', 'sage'),
        ],
        'public' => true,
        'has_archive' => true,
        'menu_icon' => 'dashicons-businessperson',
        'menu_position' => 20,
        'rewrite' => ['slug' => 'attorneys', 'with_front' => false],
        'show_in_rest' => true,
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions'],
    ]);

    foreach (array_keys(ATTORNEY_FIELDS) as $key) {
        register_post_meta('attorney', $key, [
            'type' => 'string',
            'single' => true,
            'default' => '',
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field',
            // Only people who can edit this attorney may change its details.
            'auth_callback' => fn (bool $allowed, string $metaKey, int $postId): bool => current_user_can('edit_post', $postId),
        ]);
    }
});

/**
 * Data for the Attorney cards block.
 *
 * @link https://developer.wordpress.org/reference/functions/get_posts/
 */
add_filter('bgl_block_data_attorneys', function (array $data): array {
    $posts = get_posts([
        'post_type' => 'attorney',
        'post_status' => 'publish',
        'numberposts' => 12,
        'orderby' => 'menu_order title',
        'order' => 'ASC',
    ]);

    $data['attorneys'] = array_map(function (WP_Post $post): array {
        $phone = (string) get_post_meta($post->ID, 'bgl_phone', true);

        return [
            'id' => $post->ID,
            'name' => $post->post_title,
            'first' => strtok($post->post_title, ' ') ?: $post->post_title,
            'url' => (string) get_permalink($post),
            'excerpt' => has_excerpt($post) ? get_the_excerpt($post) : '',
            'role' => (string) get_post_meta($post->ID, 'bgl_role', true),
            'office' => (string) get_post_meta($post->ID, 'bgl_office', true),
            'phone' => $phone,
            'tel' => tel_link($phone),
            // The name is printed beside the photo, so the image is decorative here (empty alt).
            'photo' => get_the_post_thumbnail($post, 'medium_large', ['class' => 'bgl-attorney__img', 'alt' => '', 'loading' => 'lazy']),
            'thumb' => get_the_post_thumbnail($post, 'thumbnail', ['class' => 'bgl-dialog__img', 'alt' => '', 'loading' => 'lazy']),
        ];
    }, $posts);

    return $data;
});

/**
 * The compact sidebar list reads the same attorneys as the cards.
 *
 * @param  array<string, mixed>  $data  View data.
 * @return array<string, mixed>
 */
add_filter('bgl_block_data_attorney-list', fn (array $data): array => (array) apply_filters('bgl_block_data_attorneys', $data));

/**
 * Details for one attorney, used by the bio page.
 *
 * @param  int  $postId  Attorney post ID.
 * @return array{role: string, office: string, phone: string, tel: string}
 */
function attorney_details(int $postId): array
{
    $phone = (string) get_post_meta($postId, 'bgl_phone', true);

    return [
        'role' => (string) get_post_meta($postId, 'bgl_role', true),
        'office' => (string) get_post_meta($postId, 'bgl_office', true),
        'phone' => $phone,
        'tel' => tel_link($phone),
    ];
}

/**
 * Address of the page with the consultation form.
 */
function consultation_url(): string
{
    // The page chosen in Theme Settings, else a page with the slug "contact".
    $chosen = (int) settings()['consult_page'];
    $page = $chosen ? get_post($chosen) : get_page_by_path('contact');

    /**
     * Change where "Request a consultation" links point.
     *
     * @param  string  $url  Page address.
     */
    return (string) apply_filters('bgl_consultation_url', $page ? get_permalink($page) : home_url('/contact/'));
}
