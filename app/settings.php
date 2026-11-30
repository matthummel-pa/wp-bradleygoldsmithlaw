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
        'languages' => __('Languages', 'sage'),
        'form' => __('Consultation form', 'sage'),
    ];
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
 * @return array{languages: string[], recipient_school: string, recipient_estate: string}
 */
function settings(): array
{
    return sanitize_settings(get_option('bgl_settings', []));
}

/**
 * Clean settings before they are stored or used.
 *
 * @param  mixed  $input  Raw values.
 * @return array{languages: string[], recipient_school: string, recipient_estate: string}
 */
function sanitize_settings($input): array
{
    $input = (array) $input;
    $offered = array_diff(array_keys(language_catalog()), [default_language()]);

    return [
        'languages' => array_values(array_intersect($offered, array_map('sanitize_key', (array) ($input['languages'] ?? [])))),
        'recipient_school' => sanitize_email((string) ($input['recipient_school'] ?? '')),
        'recipient_estate' => sanitize_email((string) ($input['recipient_estate'] ?? '')),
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
    $changes = $tab === 'languages'
        ? ['languages' => $posted['languages'] ?? []]
        : ['recipient_school' => $posted['recipient_school'] ?? '', 'recipient_estate' => $posted['recipient_estate'] ?? ''];

    update_option('bgl_settings', sanitize_settings(array_merge($current, $changes)));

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
    $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'languages';
    $saved = isset($_GET['notice']) && sanitize_key(wp_unslash($_GET['notice'])) === 'saved';
    // phpcs:enable
    $tab = array_key_exists($tab, $tabs) ? $tab : 'languages';
    $settings = settings();
    $number = 0;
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
                <p class="bgl-hero__intro"><?php esc_html_e('Switch on languages and choose where consultation requests go. Everything can be changed again later.', 'sage'); ?></p>
            </div>
        </header>
        <hr class="wp-header-end">

        <div class="bgl-shell">
            <nav class="bgl-nav" aria-label="<?php esc_attr_e('Theme settings', 'sage'); ?>">
                <p class="bgl-nav__title"><?php esc_html_e('Site settings', 'sage'); ?></p>
                <ol role="list">
                    <?php foreach ($tabs as $key => $label) { ?>
                        <li>
                            <a href="<?php echo esc_url(settings_url($key)); ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>>
                                <span class="bgl-nav__num" aria-hidden="true"><?php echo esc_html((string) ++$number); ?></span>
                                <span><?php echo esc_html($label); ?></span>
                            </a>
                        </li>
                    <?php } ?>
                </ol>
            </nav>

            <div class="bgl-main">
                <?php if ($saved) { ?>
                    <div class="notice notice-success inline" role="status"><p><?php esc_html_e('Saved.', 'sage'); ?></p></div>
                <?php } ?>

                <section class="bgl-card">
                    <?php if ($tab === 'languages') { ?>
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
                    <?php } else { ?>
                        <h2><?php esc_html_e('Consultation form', 'sage'); ?></h2>
                        <p><?php esc_html_e('Where requests from the website form are emailed. Leave a box empty to use the site admin address.', 'sage'); ?></p>
                        <?php settings_form_open('form'); ?>
                        <table class="form-table" role="presentation">
                            <tr>
                                <th scope="row"><label for="bgl-recipient-school"><?php esc_html_e('School and special education requests', 'sage'); ?></label></th>
                                <td><input type="email" class="regular-text" id="bgl-recipient-school" name="bgl_settings[recipient_school]" value="<?php echo esc_attr($settings['recipient_school']); ?>" autocomplete="off"></td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="bgl-recipient-estate"><?php esc_html_e('Estate planning requests', 'sage'); ?></label></th>
                                <td><input type="email" class="regular-text" id="bgl-recipient-estate" name="bgl_settings[recipient_estate]" value="<?php echo esc_attr($settings['recipient_estate']); ?>" autocomplete="off">
                                <p class="description"><?php esc_html_e('"I am not sure" requests go to the school address.', 'sage'); ?></p></td>
                            </tr>
                        </table>
                        <?php settings_form_close(); ?>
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
