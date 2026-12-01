<?php

/**
 * Theme Settings (Settings > Theme Settings).
 *
 * Laid out like the Cobble & Candle theme's settings: a branded header, a menu of tabs
 * down the left, and one card per tab that saves on its own. Each tab posts to
 * admin-post.php with its own nonce; saving needs the manage_options capability.
 */

namespace App;

use Illuminate\Support\Facades\Vite;

/** Tabs: key => label. */
function settings_tabs(): array
{
    return [
        'basics' => __('Site basics', 'sage'),
        'colors' => __('Colors', 'sage'),
        'fonts' => __('Fonts', 'sage'),
        'form' => __('Consultation form', 'sage'),
        'languages' => __('Languages', 'sage'),
        'integrations' => __('Reviews and tracking', 'sage'),
    ];
}

/**
 * The tabs in the menu, in two groups: the steps to finish before launch (they count toward
 * progress) and the features that can be switched on any time.
 *
 * @return array<string, array{0: string, 1: string[]}> Group key => [label, tab keys].
 */
function settings_groups(): array
{
    return [
        'setup' => [__('Set up your site', 'sage'), ['basics', 'colors', 'fonts', 'form']],
        'more' => [__('Features and services', 'sage'), ['languages', 'integrations']],
    ];
}

/**
 * Tabs that have been saved at least once.
 *
 * @return string[]
 */
function settings_done(): array
{
    return array_values(array_intersect(array_keys(settings_tabs()), (array) get_option('bgl_setup_done', [])));
}

/**
 * Record that a tab has been saved, so the menu can tick it off.
 */
function settings_mark_done(string $tab): void
{
    if (array_key_exists($tab, settings_tabs())) {
        update_option('bgl_setup_done', array_values(array_unique(array_merge(settings_done(), [$tab]))), false);
    }
}

/**
 * Address of the settings screen, optionally on one tab.
 */
function settings_url(string $tab = ''): string
{
    $url = admin_url('options-general.php?page=bgl-settings');

    return $tab === '' ? $url : add_query_arg('tab', $tab, $url);
}

/**
 * Stored settings with defaults filled in.
 *
 * @return array<string, mixed>
 */
function settings(): array
{
    return sanitize_settings(get_option('bgl_settings', []));
}

/**
 * Clean settings before they are stored or used.
 *
 * @param  mixed  $input  Raw values.
 * @return array<string, mixed>
 */
function sanitize_settings($input): array
{
    $input = (array) $input;
    $offered = array_diff(array_keys(language_catalog()), [default_language()]);

    $text = fn (string $key, string $default = ''): string => sanitize_text_field((string) ($input[$key] ?? $default));

    return [
        'languages' => array_values(array_intersect($offered, array_map('sanitize_key', (array) ($input['languages'] ?? [])))),
        'recipient_school' => sanitize_email((string) ($input['recipient_school'] ?? '')),
        'recipient_estate' => sanitize_email((string) ($input['recipient_estate'] ?? '')),
        'estate_answer' => $text('estate_answer', __('Estate planning', 'sage')),
        'form_fields' => sanitize_form_fields($input['form_fields'] ?? null),
        'colors' => sanitize_colors((array) ($input['colors'] ?? [])),
        'consult_page' => absint($input['consult_page'] ?? 0),
        'call_1_label' => $text('call_1_label'),
        'call_1_phone' => $text('call_1_phone'),
        'call_2_label' => $text('call_2_label'),
        'call_2_phone' => $text('call_2_phone'),
        // Google reviews: a place ID and a browser key restricted to this site. Letters, numbers, dash and underscore only.
        'google_place_id' => (string) preg_replace('/[^A-Za-z0-9_-]/', '', $text('google_place_id')),
        'google_places_key' => (string) preg_replace('/[^A-Za-z0-9_-]/', '', $text('google_places_key')),
        // Analytics: a Tag Manager container (GTM-XXXX) or a GA4 measurement ID (G-XXXX). Anything else is dropped.
        'gtm_id' => preg_match('/^GTM-[A-Z0-9]{4,12}$/', strtoupper($text('gtm_id'))) ? strtoupper($text('gtm_id')) : '',
        'ga4_id' => preg_match('/^G-[A-Z0-9]{4,16}$/', strtoupper($text('ga4_id'))) ? strtoupper($text('ga4_id')) : '',
        'consent_wait' => ! empty($input['consent_wait']),
    ];
}

add_action('admin_menu', function (): void {
    add_options_page(__('Theme Settings', 'sage'), __('Theme Settings', 'sage'), 'manage_options', 'bgl-settings', __NAMESPACE__ . '\\render_settings_page');
});

/**
 * Load the settings styles on this screen only.
 *
 * @link https://developer.wordpress.org/reference/hooks/admin_enqueue_scripts/
 */
add_action('admin_enqueue_scripts', function (string $hook): void {
    if ($hook === 'settings_page_bgl-settings') {
        wp_enqueue_style('bgl-admin', Vite::asset('resources/css/admin.css'), [], null);
        // Live font preview on the Fonts tab. A script module, loaded only on this screen.
        wp_enqueue_script_module('bgl-admin-fonts', Vite::asset('resources/js/admin-fonts.js'));
    }
});

/**
 * Save one tab.
 *
 * @link https://developer.wordpress.org/reference/hooks/admin_post_action/
 */
add_action('admin_post_bgl_settings_save', function (): void {
    $tab = sanitize_key(wp_unslash($_POST['bgl_tab'] ?? ''));

    if (! array_key_exists($tab, settings_tabs())) {
        wp_die(esc_html__('Unknown settings tab.', 'sage'), 400);
    }

    check_admin_referer('bgl_settings_' . $tab);

    if (! current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to change these settings.', 'sage'), 403);
    }

    $current = settings();
    // Only the open tab's fields are in the request, so only those are replaced.
    $posted = (array) wp_unslash($_POST['bgl_settings'] ?? []); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized in sanitize_settings().
    // Fields each tab is allowed to change.
    $owned = [
        'languages' => ['languages'],
        'form' => ['form_fields', 'recipient_school', 'recipient_estate', 'estate_answer'],
        'colors' => ['colors'],
        'basics' => ['consult_page', 'call_1_label', 'call_1_phone', 'call_2_label', 'call_2_phone'],
        'integrations' => ['google_place_id', 'google_places_key', 'gtm_id', 'ga4_id', 'consent_wait'],
        'fonts' => [],
    ][$tab];
    $changes = [];

    foreach ($owned as $key) {
        // A missing list (every box unticked) means "none", not "leave as it was".
        $changes[$key] = $posted[$key] ?? (in_array($key, ['languages', 'colors', 'form_fields'], true) ? [] : '');
    }

    if ($tab === 'colors' && ! empty($_POST['bgl_reset_colors'])) {
        $changes['colors'] = [];
    }

    if ($tab === 'basics') {
        // Core WordPress settings edited from this tab.
        $core = (array) wp_unslash($_POST['bgl_core'] ?? []); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each value is sanitized below.
        $name = sanitize_text_field((string) ($core['blogname'] ?? ''));

        if ($name !== '') {
            update_option('blogname', $name);
        }

        update_option('blogdescription', sanitize_text_field((string) ($core['blogdescription'] ?? '')));

        $front = absint($core['page_on_front'] ?? 0);
        $blog = absint($core['page_for_posts'] ?? 0);
        update_option('page_on_front', $front);
        update_option('page_for_posts', $blog !== $front ? $blog : 0);
        update_option('show_on_front', $front ? 'page' : 'posts');
    }

    update_option('bgl_settings', sanitize_settings(array_merge($current, $changes)));
    settings_mark_done($tab);

    wp_safe_redirect(add_query_arg('notice', 'saved', settings_url($tab)));
    exit;
});

/**
 * Open a tab's form.
 */
function settings_form_open(string $tab): void
{
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="bgl_settings_save"><input type="hidden" name="bgl_tab" value="' . esc_attr($tab) . '">';
    wp_nonce_field('bgl_settings_' . $tab);
}

/**
 * Close a tab's form with its Save button.
 */
function settings_form_close(): void
{
    echo '<p class="bgl-actions">';
    submit_button(__('Save changes', 'sage'), 'primary', 'submit', false);
    echo '</p></form>';
}

/**
 * The screen itself.
 */
function render_settings_page(): void
{
    if (! current_user_can('manage_options')) {
        return;
    }

    $tabs = settings_tabs();
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- navigation and status flags only.
    $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'basics';
    $saved = isset($_GET['notice']) && sanitize_key(wp_unslash($_GET['notice'])) === 'saved';
    // phpcs:enable
    $tab = array_key_exists($tab, $tabs) ? $tab : 'basics';
    $settings = settings();
    $done = settings_done();
    $groups = settings_groups();
    $steps = $groups['setup'][1];
    $finished = count(array_intersect($steps, $done));
    ?>
    <div class="wrap bgl-admin">
        <header class="bgl-hero">
            <svg class="bgl-crest" viewBox="0 0 80 80" width="52" height="52" aria-hidden="true" focusable="false">
                <circle cx="40" cy="40" r="38" fill="none" stroke="currentColor" stroke-width="1.5" />
                <circle cx="40" cy="40" r="32" fill="none" stroke="currentColor" stroke-width=".75" stroke-dasharray="2 3" />
                <text x="40" y="51" text-anchor="middle" font-size="32" fill="currentColor">B</text>
            </svg>
            <div>
                <p class="bgl-hero__kicker"><?php echo esc_html(get_bloginfo('name')); ?></p>
                <h1 class="bgl-hero__title"><?php esc_html_e('Theme Settings', 'sage'); ?></h1>
                <p class="bgl-hero__intro"><?php esc_html_e('Finish the setup steps, then switch on features whenever you need them. Everything can be changed again later.', 'sage'); ?></p>
            </div>
        </header>
        <hr class="wp-header-end">

        <div class="bgl-shell">
            <nav class="bgl-nav" aria-label="<?php esc_attr_e('Theme settings', 'sage'); ?>">
                <div class="bgl-nav__progress">
                    <p class="bgl-nav__progress-text" id="bgl-nav-progress-text">
                        <?php
                        /* translators: 1: steps finished, 2: steps in total. */
                        echo esc_html(sprintf(__('Setup: %1$d of %2$d steps done', 'sage'), $finished, count($steps)));
                        ?>
                    </p>
                    <progress class="bgl-meter" max="<?php echo esc_attr((string) count($steps)); ?>" value="<?php echo esc_attr((string) $finished); ?>" aria-labelledby="bgl-nav-progress-text"></progress>
                </div>
                <?php foreach ($groups as $groupKey => [$groupLabel, $groupTabs]) { ?>
                    <details class="bgl-nav__group" id="bgl-nav-<?php echo esc_attr($groupKey); ?>"<?php echo in_array($tab, $groupTabs, true) ? ' open' : ''; ?>>
                        <summary>
                            <span class="bgl-nav__group-title"><?php echo esc_html($groupLabel); ?></span>
                            <?php if (in_array($tab, $groupTabs, true)) { ?>
                                <span class="bgl-nav__here"><span class="screen-reader-text"><?php esc_html_e('Open now:', 'sage'); ?> </span><?php echo esc_html($tabs[$tab]); ?></span>
                            <?php } ?>
                        </summary>
                        <ol role="list">
                            <?php foreach ($groupTabs as $index => $key) {
                                $isDone = in_array($key, $done, true);
                                ?>
                                <li class="<?php echo esc_attr($isDone ? 'is-done' : ''); ?>">
                                    <a href="<?php echo esc_url(settings_url($key)); ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>>
                                        <span class="bgl-nav__num" aria-hidden="true"><?php echo $isDone ? '&#10003;' : esc_html((string) ($index + 1)); ?></span>
                                        <span><?php echo esc_html($tabs[$key]); ?></span>
                                        <?php if ($isDone) { ?>
                                            <span class="screen-reader-text"><?php esc_html_e('(done)', 'sage'); ?></span>
                                        <?php } ?>
                                    </a>
                                </li>
                            <?php } ?>
                        </ol>
                    </details>
                <?php } ?>
            </nav>

            <div class="bgl-main">
                <?php if ($saved) { ?>
                    <div class="notice notice-success inline" role="status"><p><?php esc_html_e('Saved.', 'sage'); ?></p></div>
                <?php } ?>

                <section class="bgl-card">
                    <?php if ($tab === 'fonts') { ?>
                        <?php \bgl_render_fonts_step(); ?>
                    <?php } elseif ($tab === 'languages') { ?>
                        <h2><?php esc_html_e('Languages', 'sage'); ?></h2>
                        <p><?php esc_html_e('English is always on. Switch on a language to give it its own address, for example /es/. Then open any page and use its Languages box to create that version.', 'sage'); ?></p>
                        <?php settings_form_open('languages'); ?>
                        <fieldset class="bgl-choices">
                            <legend class="screen-reader-text"><?php esc_html_e('Extra languages', 'sage'); ?></legend>
                            <?php foreach (language_catalog() as $code => $language) {
                                if ($code === default_language()) {
                                    continue;
                                }
                                ?>
                                <label class="bgl-choice">
                                    <input type="checkbox" name="bgl_settings[languages][]" value="<?php echo esc_attr($code); ?>" <?php checked(in_array($code, $settings['languages'], true)); ?>>
                                    <span class="bgl-choice__body">
                                        <strong lang="<?php echo esc_attr($code); ?>"><?php echo esc_html($language['label']); ?></strong>
                                        <code>/<?php echo esc_html($code); ?>/</code>
                                    </span>
                                    <?php // The state is written in words, not shown by colour alone. ?>
                                    <span class="bgl-choice__state"><span class="bgl-choice__on"><?php esc_html_e('On', 'sage'); ?></span><span class="bgl-choice__off"><?php esc_html_e('Off', 'sage'); ?></span></span>
                                </label>
                            <?php } ?>
                        </fieldset>
                        <?php settings_form_close(); ?>
                    <?php } elseif ($tab === 'colors') { ?>
                        <?php render_tab_colors(); ?>
                    <?php } elseif ($tab === 'basics') { ?>
                        <?php render_tab_basics(); ?>
                    <?php } elseif ($tab === 'integrations') { ?>
                        <?php render_tab_integrations(); ?>
                    <?php } else { ?>
                        <?php render_tab_form(); ?>
                    <?php } ?>
                </section>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Send each consultation request to the address set for its legal area.
 */
add_filter('bgl_consultation_recipient', function (string $recipient, string $area): string {
    $chosen = settings()[$area === 'estate' ? 'recipient_estate' : 'recipient_school'];

    return is_email($chosen) ? $chosen : $recipient;
}, 10, 2);
