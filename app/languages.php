<?php

/**
 * Languages, built into the theme (no multilingual plugin).
 *
 * How it works:
 * - English is the default and has no URL prefix. Other enabled languages live under
 *   /<code>/, for example /es/contacto/.
 * - Each translation is its own page, post or attorney, linked to its original with two
 *   hidden fields: the language code and the original's ID. So every translation gets
 *   the full block editor and its own slug.
 * - Front-end queries only return content in the visitor's current language.
 * - The header shows a language menu, and each page lists its other versions as hreflang.
 *
 * Languages are switched on under Appearance > Theme Settings.
 */

namespace App;

use WP_Post;
use WP_Query;

/** Content types that can be translated. */
const TRANSLATABLE = ['post', 'page', 'attorney'];

/** Hidden field: language code of a translation. Originals do not have it. */
const META_LANG = '_bgl_lang';

/** Hidden field: ID of the original a translation belongs to. */
const META_SOURCE = '_bgl_source';

/**
 * Languages the theme knows about: code => label (in its own language), WordPress locale, direction.
 *
 * @return array<string, array{label: string, locale: string, rtl: bool}>
 */
function language_catalog(): array
{
    $catalog = [
        'en' => ['label' => 'English', 'locale' => 'en_US', 'rtl' => false],
        'es' => ['label' => 'Español', 'locale' => 'es_ES', 'rtl' => false],
        'zh' => ['label' => '中文', 'locale' => 'zh_CN', 'rtl' => false],
        'vi' => ['label' => 'Tiếng Việt', 'locale' => 'vi', 'rtl' => false],
        'ar' => ['label' => 'العربية', 'locale' => 'ar', 'rtl' => true],
        'ru' => ['label' => 'Русский', 'locale' => 'ru_RU', 'rtl' => false],
        'fr' => ['label' => 'Français', 'locale' => 'fr_FR', 'rtl' => false],
        'pt' => ['label' => 'Português', 'locale' => 'pt_BR', 'rtl' => false],
        'ko' => ['label' => '한국어', 'locale' => 'ko_KR', 'rtl' => false],
    ];

    /**
     * Add or change the languages offered in Theme Settings. Codes must be two lowercase letters.
     *
     * @param  array<string, array{label: string, locale: string, rtl: bool}>  $catalog
     */
    return (array) apply_filters('bgl_language_catalog', $catalog);
}

function default_language(): string
{
    return 'en';
}

/**
 * Enabled language codes, default first.
 *
 * @return string[]
 */
function enabled_languages(): array
{
    $settings = (array) get_option('bgl_settings', []);
    $extra = array_intersect((array) ($settings['languages'] ?? []), array_keys(language_catalog()));

    return array_values(array_unique(array_merge([default_language()], $extra)));
}

/**
 * The visitor's current language. Pass a code to set it (done once, from the URL).
 */
function current_language(?string $set = null): string
{
    static $current = null;

    if ($set !== null) {
        $current = $set;
    }

    return $current ?? default_language();
}

/**
 * Language of one piece of content.
 */
function post_language(int $postId): string
{
    $code = (string) get_post_meta($postId, META_LANG, true);

    return $code !== '' ? $code : default_language();
}

/**
 * Find the version of a page, post or attorney in another language.
 *
 * @param  int  $postId  Any version of the content.
 * @param  string  $language  Language wanted.
 * @param  string|string[]  $status  Post status to accept. Visitors only get published versions.
 * @return int Post ID, or 0 when there is no version in that language.
 */
function get_translation(int $postId, string $language, string|array $status = 'publish'): int
{
    static $cache = [];

    $source = (int) get_post_meta($postId, META_SOURCE, true) ?: $postId;

    if ($language === default_language()) {
        return $source;
    }

    $key = $source . '|' . $language . '|' . implode(',', (array) $status);

    if (! isset($cache[$key])) {
        $found = get_posts([
            'post_type' => get_post_type($source) ?: TRANSLATABLE,
            'post_status' => $status,
            'numberposts' => 1,
            'fields' => 'ids',
            'bgl_lang' => 'all', // skip the current-language filter below
            'meta_query' => [
                ['key' => META_SOURCE, 'value' => $source],
                ['key' => META_LANG, 'value' => $language],
            ],
        ]);

        $cache[$key] = (int) ($found[0] ?? 0);
    }

    return $cache[$key];
}

/**
 * Put a language prefix into a site URL: /contact/ becomes /es/contact/.
 */
function localize_url(string $url, string $language): string
{
    $home = untrailingslashit(home_url());

    if ($language === default_language() || ! str_starts_with($url, $home)) {
        return $url;
    }

    return $home . '/' . $language . '/' . ltrim(substr($url, strlen($home)), '/');
}

/**
 * Home page address for a language.
 */
function language_home_url(?string $language = null): string
{
    return localize_url(home_url('/'), $language ?? current_language());
}

/**
 * Read the language from the address, then hand WordPress the address without the prefix
 * so its normal routing works. Runs once, as the theme loads, on front-end requests only.
 */
function detect_language(): void
{
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || empty($_SERVER['REQUEST_URI'])) {
        return;
    }

    $uri = esc_url_raw(wp_unslash($_SERVER['REQUEST_URI']));
    $home = untrailingslashit((string) wp_parse_url(home_url(), PHP_URL_PATH));
    $path = (string) wp_parse_url($uri, PHP_URL_PATH);

    if ($home !== '' && ! str_starts_with($path, $home)) {
        return;
    }

    $rest = substr($path, strlen($home));

    if (! preg_match('#^/([a-z]{2})(?:/|$)#', $rest, $match)) {
        return;
    }

    if ($match[1] === default_language() || ! in_array($match[1], enabled_languages(), true)) {
        return;
    }

    current_language($match[1]);

    // Some servers route from PATH_INFO instead of REQUEST_URI, so both lose the prefix.
    $originals = [];
    $pattern = '#^(' . preg_quote($home, '#') . ')/' . $match[1] . '(?=/|\\?|$)#';

    foreach (['REQUEST_URI', 'PATH_INFO'] as $key) {
        if (empty($_SERVER[$key])) {
            continue;
        }

        $originals[$key] = $_SERVER[$key]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- restored untouched below.
        $stripped = preg_replace($pattern, '$1', esc_url_raw(wp_unslash($_SERVER[$key])));
        $_SERVER[$key] = ($stripped === '' || $stripped[0] === '?') ? '/' . $stripped : $stripped;
    }

    // Put the real address back once routing is done, so canonical redirects compare like with like.
    add_action('parse_request', function () use ($originals): void {
        foreach ($originals as $key => $value) {
            $_SERVER[$key] = $value;
        }
    }, PHP_INT_MAX);
}

detect_language();

/**
 * Only return content in the current language on the front end.
 *
 * @link https://developer.wordpress.org/reference/hooks/pre_get_posts/
 */
add_action('pre_get_posts', function (WP_Query $query): void {
    if (is_admin() || $query->get('bgl_lang') === 'all') {
        return;
    }

    $types = (array) $query->get('post_type');

    // An empty post type means posts or a page lookup; "any" includes translatable types too.
    if ($types && ! in_array('any', $types, true) && ! array_intersect($types, TRANSLATABLE)) {
        return;
    }

    $language = current_language();
    $clauses = (array) $query->get('meta_query');
    $clauses[] = $language === default_language()
        ? ['key' => META_LANG, 'compare' => 'NOT EXISTS']
        : ['key' => META_LANG, 'value' => $language];

    $query->set('meta_query', $clauses);
});

/**
 * A single page, post or attorney opened under the wrong language goes to its own address.
 * WordPress does not apply the language filter above to single lookups by slug, so
 * /contacto/ would otherwise show the Spanish page inside the English site.
 *
 * @link https://developer.wordpress.org/reference/hooks/template_redirect/
 */
add_action('template_redirect', function (): void {
    if (! is_singular(TRANSLATABLE)) {
        return;
    }

    $postId = (int) get_queried_object_id();

    if ($postId && post_language($postId) !== current_language()) {
        wp_safe_redirect((string) get_permalink($postId), 301);
        exit;
    }
}, 1);

/**
 * Keep WordPress's own canonical redirects inside the current language.
 * Without this, /es/ would be "corrected" to the English home page.
 *
 * @link https://developer.wordpress.org/reference/hooks/redirect_canonical/
 *
 * @param  string|false  $redirect  Where WordPress wants to send the visitor.
 * @param  string  $requested  The address they asked for.
 * @return string|false
 */
add_filter('redirect_canonical', function ($redirect, $requested) {
    $language = current_language();

    if (! $redirect || $language === default_language()) {
        return $redirect;
    }

    $prefix = untrailingslashit(home_url()) . '/' . $language;

    if (! str_starts_with($redirect, $prefix . '/') && $redirect !== $prefix) {
        $redirect = localize_url($redirect, $language);
    }

    // Already there: no redirect needed.
    return untrailingslashit(strtok($redirect, '?')) === untrailingslashit(strtok((string) $requested, '?')) ? false : $redirect;
}, 10, 2);

/**
 * Translated content gets its language prefix in its address.
 */
foreach (['post_link', 'page_link', 'post_type_link'] as $hook) {
    add_filter($hook, function (string $url, $post): string {
        $postId = $post instanceof WP_Post ? $post->ID : (int) $post;

        return localize_url($url, post_language($postId));
    }, 10, 2);
}

/**
 * In another language, the home page and blog page are their translated versions.
 */
foreach (['page_on_front', 'page_for_posts'] as $option) {
    add_filter("option_{$option}", function ($value) {
        static $busy = false;

        // The lookup below runs a query, which reads these same options: do not loop.
        if ($busy || ! $value || is_admin() || current_language() === default_language()) {
            return $value;
        }

        $busy = true;
        $translated = get_translation((int) $value, current_language());
        $busy = false;

        return $translated ?: $value;
    });
}

/**
 * Set the page language and direction for browsers and screen readers.
 *
 * @link https://developer.wordpress.org/reference/hooks/language_attributes/
 */
add_filter('language_attributes', function (string $output): string {
    $language = current_language();

    if (is_admin() || $language === default_language()) {
        return $output;
    }

    $output = preg_replace('/\blang="[^"]*"/', 'lang="' . esc_attr($language) . '"', $output) ?? $output;

    if ((language_catalog()[$language]['rtl'] ?? false) && ! str_contains($output, 'dir=')) {
        $output .= ' dir="rtl"';
    }

    return $output;
});

/**
 * Use WordPress's own translations for the current language when that language pack is installed.
 */
add_action('after_setup_theme', function (): void {
    $language = current_language();

    if ($language !== default_language()) {
        switch_to_locale(language_catalog()[$language]['locale'] ?? 'en_US');
    }
}, 1);

/**
 * Links for the language menu: the same page in each language when it exists, else that language's home.
 *
 * @return array<int, array{code: string, label: string, url: string, current: bool}>
 */
function language_links(): array
{
    $catalog = language_catalog();
    $queried = is_singular(TRANSLATABLE) ? (int) get_queried_object_id() : 0;
    $front = (int) get_option('page_on_front');
    $isFront = $queried && $front && get_translation($queried, default_language()) === get_translation($front, default_language());
    $links = [];

    foreach (enabled_languages() as $code) {
        $translation = $queried && ! $isFront ? get_translation($queried, $code) : 0;

        // A language with no home page yet has nowhere to send visitors, so it stays out of the menu.
        if ($code !== default_language() && ! $translation && ! ($front && get_translation($front, $code))) {
            continue;
        }

        $links[] = [
            'code' => $code,
            'label' => $catalog[$code]['label'] ?? $code,
            'url' => $translation ? (string) get_permalink($translation) : language_home_url($code),
            'current' => $code === current_language(),
        ];
    }

    return $links;
}

/**
 * Tell search engines about each language version of the page.
 */
add_action('wp_head', function (): void {
    $links = language_links();

    if (count($links) < 2 || ! (is_singular(TRANSLATABLE) || is_front_page())) {
        return;
    }

    foreach ($links as $link) {
        printf('<link rel="alternate" hreflang="%s" href="%s">' . "\n", esc_attr($link['code']), esc_url($link['url']));
    }

    printf('<link rel="alternate" hreflang="x-default" href="%s">' . "\n", esc_url($links[0]['url']));
}, 5);

/**
 * Start a translation: copy the original into a new draft in the chosen language.
 *
 * @link https://developer.wordpress.org/reference/hooks/admin_post_action/
 */
add_action('admin_post_bgl_translate', function (): void {
    $postId = absint($_GET['post'] ?? 0);
    $language = sanitize_key(wp_unslash($_GET['language'] ?? ''));

    check_admin_referer('bgl_translate_' . $postId);

    $post = get_post($postId);

    if (! $post || ! in_array($post->post_type, TRANSLATABLE, true) || ! current_user_can('edit_post', $postId)) {
        wp_die(esc_html__('You are not allowed to translate this.', 'sage'), 403);
    }

    if ($language === default_language() || ! in_array($language, enabled_languages(), true)) {
        wp_die(esc_html__('That language is not switched on.', 'sage'), 400);
    }

    $source = get_translation($postId, default_language());
    $existing = get_translation($source, $language, ['publish', 'draft', 'pending', 'future', 'private']);

    if (! $existing) {
        $original = get_post($source);
        $parent = $original->post_parent ? get_translation($original->post_parent, $language) : 0;
        $label = language_catalog()[$language]['label'];

        $existing = wp_insert_post(wp_slash([
            'post_type' => $original->post_type,
            'post_status' => 'draft',
            'post_title' => $original->post_title . ' (' . $label . ')',
            'post_content' => $original->post_content,
            'post_excerpt' => $original->post_excerpt,
            'post_parent' => $parent,
            'menu_order' => $original->menu_order,
            'meta_input' => [META_LANG => $language, META_SOURCE => $source],
        ]));

        if (is_wp_error($existing) || ! $existing) {
            wp_die(esc_html__('The translation could not be created.', 'sage'), 500);
        }

        // Carry over the headshot or featured image and the attorney details.
        if ($thumbnail = get_post_thumbnail_id($source)) {
            set_post_thumbnail($existing, $thumbnail);
        }

        foreach (array_keys(ATTORNEY_FIELDS) as $key) {
            if ($value = get_post_meta($source, $key, true)) {
                update_post_meta($existing, $key, $value);
            }
        }
    }

    wp_safe_redirect(get_edit_post_link($existing, 'raw'));
    exit;
});

/**
 * "Languages" box on the edit screen: open or start each translation.
 *
 * @link https://developer.wordpress.org/reference/functions/add_meta_box/
 */
add_action('add_meta_boxes', function (): void {
    if (count(enabled_languages()) < 2) {
        return;
    }

    add_meta_box('bgl-languages', __('Languages', 'sage'), function (WP_Post $post): void {
        $catalog = language_catalog();
        $own = post_language($post->ID);

        printf('<p>%s <strong>%s</strong></p><ul>', esc_html__('This version:', 'sage'), esc_html($catalog[$own]['label'] ?? $own));

        foreach (enabled_languages() as $code) {
            if ($code === $own) {
                continue;
            }

            $label = $catalog[$code]['label'] ?? $code;
            $translation = get_translation($post->ID, $code, ['publish', 'draft', 'pending', 'future', 'private']);

            if ($translation) {
                /* translators: %s is a language name. */
                printf('<li><a href="%s">%s</a></li>', esc_url((string) get_edit_post_link($translation)), esc_html(sprintf(__('Edit %s version', 'sage'), $label)));

                continue;
            }

            if ($post->post_status === 'auto-draft') {
                continue; // nothing to copy yet
            }

            $url = wp_nonce_url(admin_url('admin-post.php?action=bgl_translate&post=' . $post->ID . '&language=' . $code), 'bgl_translate_' . $post->ID);
            /* translators: %s is a language name. */
            printf('<li><a href="%s">%s</a></li>', esc_url($url), esc_html(sprintf(__('Create %s version', 'sage'), $label)));
        }

        echo '</ul>';
    }, TRANSLATABLE, 'side');
});

/**
 * Mark translations in the admin lists, for example "Contacto — Español".
 *
 * @link https://developer.wordpress.org/reference/hooks/display_post_states/
 */
add_filter('display_post_states', function (array $states, WP_Post $post): array {
    $language = post_language($post->ID);

    if ($language !== default_language()) {
        $states['bgl_language'] = language_catalog()[$language]['label'] ?? $language;
    }

    return $states;
}, 10, 2);
