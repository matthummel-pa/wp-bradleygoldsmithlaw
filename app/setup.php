<?php

/**
 * Theme setup.
 */

namespace App;

use Illuminate\Support\Facades\Vite;

/**
 * Inject styles into the block editor.
 *
 * @return array
 */
add_filter('block_editor_settings_all', function ($settings) {
    $style = Vite::asset('resources/css/editor.css');

    $settings['styles'][] = [
        'css' => "@import url('{$style}')",
    ];

    return $settings;
});

/**
 * Inject scripts into the block editor.
 *
 * @return void
 */
add_action('admin_head', function () {
    if (! get_current_screen()?->is_block_editor()) {
        return;
    }

    if (! Vite::isRunningHot()) {
        $dependencies = json_decode(Vite::content('editor.deps.json'));

        foreach ($dependencies as $dependency) {
            if (! wp_script_is($dependency)) {
                wp_enqueue_script($dependency);
            }
        }
    }
    echo Vite::withEntryPoints([
        'resources/js/editor.js',
    ])->toHtml();
});

/**
 * Use the generated theme.json file.
 *
 * @return string
 */
add_filter('theme_file_path', function ($path, $file) {
    return $file === 'theme.json'
        ? public_path('build/assets/theme.json')
        : $path;
}, 10, 2);

/**
 * Disable on-demand block asset loading.
 *
 * @link https://core.trac.wordpress.org/ticket/61965
 */
add_filter('should_load_separate_core_block_assets', '__return_false');

/**
 * Register the initial theme setup.
 *
 * @return void
 */
add_action('after_setup_theme', function () {
    /**
     * Disable full-site editing support.
     *
     * @link https://wptavern.com/gutenberg-10-5-embeds-pdfs-adds-verse-block-color-options-and-introduces-new-patterns
     */
    remove_theme_support('block-templates');

    /**
     * Register the navigation menus.
     *
     * @link https://developer.wordpress.org/reference/functions/register_nav_menus/
     */
    register_nav_menus([
        'primary_navigation' => __('Primary Navigation', 'sage'),
    ]);

    /**
     * Disable the default block patterns.
     *
     * @link https://developer.wordpress.org/block-editor/developers/themes/theme-support/#disabling-the-default-block-patterns
     */
    remove_theme_support('core-block-patterns');

    /**
     * Enable plugins to manage the document title.
     *
     * @link https://developer.wordpress.org/reference/functions/add_theme_support/#title-tag
     */
    add_theme_support('title-tag');

    /**
     * Enable post thumbnail support.
     *
     * @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
     */
    add_theme_support('post-thumbnails');

    /**
     * Pages get an excerpt box: it becomes the intro line under the page title.
     *
     * @link https://developer.wordpress.org/reference/functions/add_post_type_support/
     */
    add_post_type_support('page', 'excerpt');

    /**
     * Enable responsive embed support.
     *
     * @link https://developer.wordpress.org/block-editor/how-to-guides/themes/theme-support/#responsive-embedded-content
     */
    add_theme_support('responsive-embeds');

    /**
     * Enable HTML5 markup support.
     *
     * @link https://developer.wordpress.org/reference/functions/add_theme_support/#html5
     */
    add_theme_support('html5', [
        'navigation-widgets',
        'caption',
        'comment-form',
        'comment-list',
        'gallery',
        'search-form',
        'script',
        'style',
    ]);

    /**
     * Let the firm set its logo in the Customizer.
     *
     * @link https://developer.wordpress.org/themes/functionality/custom-logo/
     */
    add_theme_support('custom-logo', [
        'height' => 152,
        'width' => 152,
        'flex-width' => true,
    ]);

    /**
     * Enable selective refresh for widgets in customizer.
     *
     * @link https://developer.wordpress.org/reference/functions/add_theme_support/#customize-selective-refresh-widgets
     */
    add_theme_support('customize-selective-refresh-widgets');
}, 20);

/**
 * Register the widget areas.
 *
 * Navigation, sidebar and footer items are all widgets, so the firm manages them
 * under Appearance > Widgets without touching templates.
 *
 * @link https://developer.wordpress.org/reference/functions/register_sidebar/
 *
 * @return void
 */
add_action('widgets_init', function () {
    $config = [
        'before_widget' => '<div class="widget %1$s %2$s">',
        'after_widget' => '</div>',
        'before_title' => '<h2 class="widget__title">',
        'after_title' => '</h2>',
    ];

    $areas = [
        'header-utility' => [__('Header: top bar', 'sage'), __('Phone numbers, language menu and short notices above the logo.', 'sage')],
        'header-navigation' => [__('Header: navigation', 'sage'), __('Add a Navigation Menu widget for the main menu.', 'sage')],
        'header-cta' => [__('Header: button', 'sage'), __('The Free consultation button beside the menu.', 'sage')],
        'sidebar-primary' => [__('Sidebar', 'sage'), __('Shown beside pages and posts that use a sidebar.', 'sage')],
        'footer-1' => [__('Footer: column 1', 'sage'), __('Firm name and tagline.', 'sage')],
        'footer-2' => [__('Footer: column 2', 'sage'), __('Practice area links.', 'sage')],
        'footer-3' => [__('Footer: column 3', 'sage'), __('Firm links.', 'sage')],
        'footer-4' => [__('Footer: column 4', 'sage'), __('Office phone numbers and email.', 'sage')],
        'footer-legal' => [__('Footer: bottom bar', 'sage'), __('Copyright line and privacy link.', 'sage')],
    ];

    foreach ($areas as $id => [$name, $description]) {
        register_sidebar([
            'name' => $name,
            'id' => $id,
            'description' => $description,
        ] + $config);
    }
});
