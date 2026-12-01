<?php

/**
 * Analytics: Google Tag Manager (or plain GA4) plus the page context that the funnel reports use.
 *
 * Nothing is printed until an ID is saved under Theme Settings > Reviews and tracking, and nothing is printed
 * for people who can edit the site, so staff visits do not count as leads. No personal data is ever sent:
 * events carry the page type, a button's text and where it sits, never names, numbers or form answers.
 * The events themselves come from resources/js/track.js. Funnel steps are described in docs/lead-funnel.md.
 */

namespace App;

/**
 * What kind of page this is, for grouping in reports.
 */
function page_type(): string
{
    return match (true) {
        is_front_page() => 'home',
        is_404() => 'not_found',
        is_search() => 'search',
        is_home() || is_category() || is_tag() => 'news',
        is_singular('post') => 'article',
        is_singular('attorney') => 'attorney',
        is_post_type_archive('attorney') => 'attorney_index',
        is_page() && (int) get_queried_object_id() === (int) settings()['consult_page'] => 'contact',
        is_page('about') => 'about',
        is_page('resources') => 'resources',
        is_page('practice-areas') => 'practice_index',
        is_page() && ($parent = get_post_parent()) && $parent->post_name === 'practice-areas' => 'practice',
        default => 'page',
    };
}

/**
 * Whether to measure this visit. Editors and administrators are left out.
 */
function tracking_active(): bool
{
    $settings = settings();

    return ($settings['gtm_id'] !== '' || $settings['ga4_id'] !== '') && ! is_admin() && ! current_user_can('edit_posts');
}

/**
 * The data layer, consent defaults and the Tag Manager or gtag script, as early in the head as possible.
 *
 * @link https://developers.google.com/tag-platform/tag-manager/datalayer
 * @link https://developers.google.com/tag-platform/security/guides/consent
 */
add_action('wp_head', function (): void {
    if (! tracking_active()) {
        return;
    }

    $settings = settings();
    // Ad storage stays off because the site runs no ads; analytics storage waits for the banner only when asked to.
    $consent = wp_json_encode([
        'ad_storage' => 'denied',
        'ad_user_data' => 'denied',
        'ad_personalization' => 'denied',
        'analytics_storage' => $settings['consent_wait'] ? 'denied' : 'granted',
        'wait_for_update' => 500,
    ]);
    $context = wp_json_encode(array_filter([
        'page_type' => page_type(),
        'content_name' => is_singular() ? get_post_field('post_name', get_queried_object_id()) : '',
        'language' => get_bloginfo('language'),
    ]));
    $consultPath = wp_json_encode((string) wp_parse_url(consultation_url(), PHP_URL_PATH));

    $js = 'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
        . "gtag('consent','default',{$consent});"
        . "dataLayer.push({$context});"
        . "window.bglTrack={consultPath:{$consultPath}};";

    // wp_json_encode escapes nothing that could close a script tag here, but be safe with "<".
    wp_print_inline_script_tag(str_replace('</', '<\/', $js), ['id' => 'bgl-datalayer']);

    if ($settings['gtm_id'] !== '') {
        $id = wp_json_encode($settings['gtm_id']);
        wp_print_inline_script_tag("(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',{$id});", ['id' => 'bgl-gtm']);

        return;
    }

    // Plain GA4 (no Tag Manager). The page_view is sent by config.
    echo '<script async src="' . esc_url('https://www.googletagmanager.com/gtag/js?id=' . rawurlencode($settings['ga4_id'])) . '"></script>' . "\n"; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- the tag must load before the theme script and is not an enqueued asset.
    wp_print_inline_script_tag("gtag('js',new Date());gtag('config'," . wp_json_encode($settings['ga4_id']) . ');', ['id' => 'bgl-ga4']);
}, 1);

/**
 * The Tag Manager fallback for browsers with scripts off, straight after the opening body tag.
 *
 * @link https://developer.wordpress.org/reference/functions/wp_body_open/
 */
add_action('wp_body_open', function (): void {
    $id = settings()['gtm_id'];

    if ($id === '' || ! tracking_active()) {
        return;
    }

    echo '<noscript><iframe src="' . esc_url('https://www.googletagmanager.com/ns.html?id=' . rawurlencode($id)) . '" height="0" width="0" style="display:none;visibility:hidden" title=""></iframe></noscript>' . "\n";
});
