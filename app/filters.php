<?php

/**
 * Theme filters.
 */

namespace App;

/**
 * End trimmed excerpts with an ellipsis only. Cards already link to the full article,
 * so a second "Continued" link inside them would be a duplicate for screen readers.
 *
 * @link https://developer.wordpress.org/reference/hooks/excerpt_more/
 */
add_filter('excerpt_more', fn (): string => ' &hellip;');

/**
 * Give a menu widget with no title a useful landmark name: the menu's own name, not the bare word "Menu".
 * Screen reader users list navigation landmarks by name, so "Main menu" and "The firm" tell them apart.
 *
 * @link https://developer.wordpress.org/reference/hooks/widget_nav_menu_args/
 *
 * @param  array<string, mixed>  $args  Arguments for wp_nav_menu().
 * @param  \WP_Term  $navMenu  The menu shown by the widget.
 * @param  array<string, mixed>  $widgetArgs  Widget display arguments.
 * @param  array<string, mixed>  $instance  Widget settings.
 * @return array<string, mixed>
 */
add_filter('widget_nav_menu_args', function (array $args, $navMenu, array $widgetArgs, array $instance): array {
    if (trim((string) ($instance['title'] ?? '')) === '' && isset($navMenu->name)) {
        $args['container_aria_label'] = $navMenu->name;
    }

    return $args;
}, 10, 4);

/**
 * Tell screen reader users when a social icon link opens a new tab (WCAG 3.2.5, and clearer link names under 2.4.4).
 *
 * @link https://developer.wordpress.org/reference/hooks/render_block_this-name/
 */
add_filter('render_block_core/social-link', function (string $html): string {
    if (! str_contains($html, 'target="_blank"') || str_contains($html, 'new tab')) {
        return $html;
    }

    return (string) preg_replace('~</a>~', '<span class="screen-reader-text">' . esc_html__('(opens in a new tab)', 'sage') . '</span></a>', $html, 1);
});
