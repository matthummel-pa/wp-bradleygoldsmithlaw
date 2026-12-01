<?php

/**
 * Theme Settings tabs: Site basics, Colors and the Consultation form builder.
 * The screen, menu and save handler are in app/settings.php.
 */

namespace App;

/**
 * Brand colors that can be changed: slug => [label, default, where it is used].
 *
 * @return array<string, array{0: string, 1: string, 2: string}>
 */
function color_tokens(): array
{
    return [
        'blue' => [__('Brand blue', 'sage'), '#1569ae', __('Links and primary highlights.', 'sage')],
        'deep-blue' => [__('Deep blue', 'sage'), '#154d80', __('Headings and featured cards.', 'sage')],
        'navy' => [__('Navy', 'sage'), '#0e3557', __('Dark bands, page headers and the footer.', 'sage')],
        'gold' => [__('Gold', 'sage'), '#fdd247', __('The Free consultation button and small accents.', 'sage')],
        'tint' => [__('Pale background', 'sage'), '#eaf0f6', __('Light section backgrounds.', 'sage')],
        'mist' => [__('Lines', 'sage'), '#b6c9db', __('Borders and decoration. Never text.', 'sage')],
        'ink' => [__('Text', 'sage'), '#2b2f33', __('Body text.', 'sage')],
        'slate' => [__('Muted text', 'sage'), '#5e6b78', __('Small notes and captions.', 'sage')],
    ];
}

/**
 * Keep only valid colors that differ from the defaults.
 *
 * @param  array<string, mixed>  $input  Slug => hex.
 * @return array<string, string>
 */
function sanitize_colors(array $input): array
{
    $colors = [];

    foreach (color_tokens() as $slug => [, $default]) {
        $hex = strtolower((string) sanitize_hex_color((string) ($input[$slug] ?? '')));

        if (strlen($hex) === 7 && $hex !== $default) {
            $colors[$slug] = $hex;
        }
    }

    return $colors;
}

/**
 * Current colors: defaults with the saved changes on top.
 *
 * @return array<string, string>
 */
function colors(): array
{
    $saved = settings()['colors'];
    $colors = ['white' => '#ffffff'];

    foreach (color_tokens() as $slug => [, $default]) {
        $colors[$slug] = $saved[$slug] ?? $default;
    }

    return $colors;
}

/**
 * WCAG contrast ratio between two hex colors.
 *
 * @link https://www.w3.org/TR/WCAG22/#dfn-contrast-ratio
 */
function contrast_ratio(string $first, string $second): float
{
    $luminance = function (string $hex): float {
        $channels = array_map(function (string $pair): float {
            $value = hexdec($pair) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    };

    $a = $luminance($first);
    $b = $luminance($second);

    return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
}

/**
 * Text and background pairs the theme uses that fall below 4.5:1 with the current colors.
 *
 * @return string[] Plain-language warnings.
 */
function color_warnings(): array
{
    $colors = colors();
    $labels = ['white' => __('White', 'sage')] + array_map(fn (array $token): string => $token[0], color_tokens());
    // Each pair is [text color, background color].
    $pairs = [['ink', 'white'], ['slate', 'white'], ['slate', 'tint'], ['blue', 'white'], ['blue', 'tint'], ['deep-blue', 'white'], ['deep-blue', 'tint'], ['white', 'navy'], ['white', 'deep-blue'], ['white', 'blue'], ['navy', 'gold'], ['gold', 'deep-blue']];
    $warnings = [];

    foreach ($pairs as [$text, $background]) {
        $ratio = contrast_ratio($colors[$text], $colors[$background]);

        if ($ratio < 4.5) {
            /* translators: 1: text color name, 2: background color name, 3: contrast ratio. */
            $warnings[] = sprintf(__('%1$s on %2$s is %3$s:1. It needs 4.5:1 to be readable.', 'sage'), $labels[$text], $labels[$background], number_format_i18n($ratio, 2));
        }
    }

    return $warnings;
}

/**
 * CSS that applies changed colors to the theme's variables and the editor's palette.
 */
function colors_css(): string
{
    $css = '';

    foreach (settings()['colors'] as $slug => $hex) {
        $css .= "--color-{$slug}:{$hex};--wp--preset--color--{$slug}:{$hex};";
    }

    return $css === '' ? '' : "html:root{{$css}}";
}

add_action('wp_head', function (): void {
    if ($css = colors_css()) {
        echo '<style id="bgl-custom-colors">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from fixed slugs and sanitize_hex_color() values.
    }
}, 99);

add_filter('block_editor_settings_all', function (array $settings): array {
    if ($css = colors_css()) {
        $settings['styles'][] = ['css' => $css];
    }

    return $settings;
}, 30);

/**
 * Kinds of form field the firm can add: type => label.
 *
 * @return array<string, string>
 */
function form_field_types(): array
{
    return [
        'text' => __('Short text', 'sage'),
        'contact' => __('Phone or email', 'sage'),
        'email' => __('Email', 'sage'),
        'tel' => __('Phone', 'sage'),
        'textarea' => __('Long text', 'sage'),
        'select' => __('Dropdown', 'sage'),
        'radio' => __('Choices (pick one)', 'sage'),
        'checkbox' => __('Tick box', 'sage'),
    ];
}

/**
 * The form as it ships: four low-friction fields.
 *
 * @return array<int, array{key: string, label: string, type: string, required: bool, options: string[]}>
 */
function default_form_fields(): array
{
    return [
        ['key' => 'name', 'label' => __('Your name', 'sage'), 'type' => 'text', 'required' => true, 'options' => []],
        ['key' => 'contact', 'label' => __('Phone or email', 'sage'), 'type' => 'contact', 'required' => true, 'options' => []],
        ['key' => 'area', 'label' => __('What do you need help with?', 'sage'), 'type' => 'radio', 'required' => true, 'options' => [__('A school or special education issue', 'sage'), __('Estate planning', 'sage'), __('I am not sure', 'sage')]],
        ['key' => 'message', 'label' => __('Briefly, what is going on?', 'sage'), 'type' => 'textarea', 'required' => false, 'options' => []],
    ];
}

/**
 * Clean the form field list from the settings screen (or from storage).
 *
 * @param  mixed  $rows  Rows of key, label, type, required, options and order.
 * @return array<int, array{key: string, label: string, type: string, required: bool, options: string[]}>
 */
function sanitize_form_fields($rows): array
{
    if (! is_array($rows)) {
        return default_form_fields();
    }

    $types = form_field_types();
    $fields = [];
    $position = 0;

    foreach ($rows as $row) {
        $row = (array) $row;
        $label = sanitize_text_field((string) ($row['label'] ?? ''));

        // A row with no label is how a field is removed.
        if ($label === '') {
            continue;
        }

        $type = isset($types[$row['type'] ?? '']) ? (string) $row['type'] : 'text';
        $options = $row['options'] ?? [];
        $options = is_array($options) ? $options : (preg_split('/\r\n|\r|\n/', (string) $options) ?: []);
        $options = array_values(array_filter(array_map('sanitize_text_field', array_map('strval', $options)), fn (string $option): bool => $option !== ''));

        // Keys stay stable once made, so renaming a label does not break anything that reads the field.
        $key = sanitize_key((string) ($row['key'] ?? '')) ?: sanitize_key(str_replace(' ', '_', strtolower($label)));
        $key = $key !== '' ? substr($key, 0, 40) : 'field';
        $base = $key;
        $suffix = 2;

        while (isset($fields[$key]) || in_array($key, ['website', 'ts', 'sig'], true)) {
            $key = $base . '_' . $suffix++;
        }

        $fields[$key] = [
            'key' => $key,
            'label' => $label,
            'type' => $type,
            'required' => ! empty($row['required']),
            'options' => in_array($type, ['select', 'radio'], true) ? array_slice($options, 0, 20) : [],
            'order' => isset($row['order']) && $row['order'] !== '' ? (int) $row['order'] : 1000 + $position,
        ];
        $position++;
    }

    uasort($fields, fn (array $a, array $b): int => $a['order'] <=> $b['order']);

    $fields = array_map(function (array $field): array {
        unset($field['order']);

        return $field;
    }, array_slice(array_values($fields), 0, 12));

    return $fields ?: default_form_fields();
}

/**
 * Fields the consultation form shows.
 *
 * @return array<int, array{key: string, label: string, type: string, required: bool, options: string[]}>
 */
function form_fields(): array
{
    return settings()['form_fields'];
}

/**
 * Colors tab.
 */
function render_tab_colors(): void
{
    $colors = colors();
    $warnings = color_warnings();

    echo '<h2>' . esc_html__('Colors', 'sage') . '</h2>';
    echo '<p>' . esc_html__('Change the brand colors used across the site and in the editor. The theme checks each text and background pair it uses and warns you when one becomes hard to read.', 'sage') . '</p>';

    if ($warnings) {
        echo '<div class="notice notice-warning inline" role="alert"><p><strong>' . esc_html__('Some text may be hard to read with these colors:', 'sage') . '</strong></p><ul class="bgl-list">';

        foreach ($warnings as $warning) {
            echo '<li>' . esc_html($warning) . '</li>';
        }

        echo '</ul></div>';
    }

    settings_form_open('colors');
    echo '<div class="bgl-colors">';

    foreach (color_tokens() as $slug => [$label, $default, $help]) {
        printf(
            '<div class="bgl-color"><input type="color" id="bgl-color-%1$s" name="bgl_settings[colors][%1$s]" value="%2$s"><div><label for="bgl-color-%1$s"><strong>%3$s</strong></label><p class="description">%4$s</p><p class="description">%5$s <code>%6$s</code></p></div></div>',
            esc_attr($slug),
            esc_attr($colors[$slug]),
            esc_html($label),
            esc_html($help),
            esc_html__('Default:', 'sage'),
            esc_html($default)
        );
    }

    echo '</div><p class="bgl-actions">';
    submit_button(__('Save changes', 'sage'), 'primary', 'submit', false);
    echo ' <button type="submit" class="button" name="bgl_reset_colors" value="1">' . esc_html__('Back to the default colors', 'sage') . '</button></p></form>';
}

/**
 * Consultation form tab: where requests go, and the fields on the form.
 */
function render_tab_form(): void
{
    $settings = settings();
    $types = form_field_types();
    // Existing fields, then three empty rows to add more.
    $rows = array_merge($settings['form_fields'], array_fill(0, 3, ['key' => '', 'label' => '', 'type' => 'text', 'required' => false, 'options' => []]));

    echo '<h2>' . esc_html__('Consultation form', 'sage') . '</h2>';
    settings_form_open('form');
    ?>
    <h3><?php esc_html_e('Fields on the form', 'sage'); ?></h3>
    <p><?php esc_html_e('Change a label, pick a kind of field, and say whether it must be filled in. For dropdowns and choices, type one option per line. Fill an empty row to add a field; clear a label to remove one. Fewer fields get more replies.', 'sage'); ?></p>
    <table class="widefat striped bgl-fields">
        <thead>
            <tr>
                <th scope="col" class="bgl-fields__order"><?php esc_html_e('Order', 'sage'); ?></th>
                <th scope="col"><?php esc_html_e('Label', 'sage'); ?></th>
                <th scope="col"><?php esc_html_e('Kind of field', 'sage'); ?></th>
                <th scope="col"><?php esc_html_e('Options (one per line)', 'sage'); ?></th>
                <th scope="col"><?php esc_html_e('Required', 'sage'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $index => $row) {
                $name = "bgl_settings[form_fields][{$index}]";
                /* translators: %d is the row number. */
                $rowLabel = sprintf(__('Field %d', 'sage'), $index + 1);
                ?>
                <tr>
                    <td class="bgl-fields__order">
                        <input type="hidden" name="<?php echo esc_attr($name); ?>[key]" value="<?php echo esc_attr($row['key']); ?>">
                        <input type="number" class="small-text" min="1" max="99" name="<?php echo esc_attr($name); ?>[order]" value="<?php echo esc_attr((string) ($index + 1)); ?>" aria-label="<?php echo esc_attr($rowLabel . ': ' . __('order', 'sage')); ?>">
                    </td>
                    <td><input type="text" class="regular-text" name="<?php echo esc_attr($name); ?>[label]" value="<?php echo esc_attr($row['label']); ?>" aria-label="<?php echo esc_attr($rowLabel . ': ' . __('label', 'sage')); ?>" placeholder="<?php esc_attr_e('New field label', 'sage'); ?>"></td>
                    <td>
                        <select name="<?php echo esc_attr($name); ?>[type]" aria-label="<?php echo esc_attr($rowLabel . ': ' . __('kind of field', 'sage')); ?>">
                            <?php foreach ($types as $type => $typeLabel) { ?>
                                <option value="<?php echo esc_attr($type); ?>" <?php selected($row['type'], $type); ?>><?php echo esc_html($typeLabel); ?></option>
                            <?php } ?>
                        </select>
                    </td>
                    <td><textarea rows="3" class="large-text" name="<?php echo esc_attr($name); ?>[options]" aria-label="<?php echo esc_attr($rowLabel . ': ' . __('options', 'sage')); ?>"><?php echo esc_textarea(implode("\n", $row['options'])); ?></textarea></td>
                    <td><label><input type="checkbox" name="<?php echo esc_attr($name); ?>[required]" value="1" <?php checked($row['required']); ?>> <span class="screen-reader-text"><?php echo esc_html($rowLabel . ': '); ?></span><?php esc_html_e('Required', 'sage'); ?></label></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <h3><?php esc_html_e('Where requests go', 'sage'); ?></h3>
    <p><?php esc_html_e('Requests are emailed, never stored on the site. Leave a box empty to use the site admin address.', 'sage'); ?></p>
    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="bgl-recipient-school"><?php esc_html_e('Main address', 'sage'); ?></label></th>
            <td><input type="email" class="regular-text" id="bgl-recipient-school" name="bgl_settings[recipient_school]" value="<?php echo esc_attr($settings['recipient_school']); ?>" autocomplete="off"></td>
        </tr>
        <tr>
            <th scope="row"><label for="bgl-recipient-estate"><?php esc_html_e('Estate planning address', 'sage'); ?></label></th>
            <td><input type="email" class="regular-text" id="bgl-recipient-estate" name="bgl_settings[recipient_estate]" value="<?php echo esc_attr($settings['recipient_estate']); ?>" autocomplete="off"></td>
        </tr>
        <tr>
            <th scope="row"><label for="bgl-estate-answer"><?php esc_html_e('Answer that means estate planning', 'sage'); ?></label></th>
            <td><input type="text" class="regular-text" id="bgl-estate-answer" name="bgl_settings[estate_answer]" value="<?php echo esc_attr($settings['estate_answer']); ?>">
            <p class="description"><?php esc_html_e('When a visitor picks this exact option in a dropdown or choices field, the request goes to the estate planning address.', 'sage'); ?></p></td>
        </tr>
    </table>
    <?php
    settings_form_close();
}

/**
 * Site basics tab: the core WordPress settings a site owner changes most, plus the mobile call bar.
 */
function render_tab_basics(): void
{
    $settings = settings();
    $pages = [
        'page_on_front' => [__('Home page', 'sage'), (int) get_option('page_on_front')],
        'page_for_posts' => [__('Blog page', 'sage'), (int) get_option('page_for_posts')],
        'consult_page' => [__('Page with the consultation form', 'sage'), (int) $settings['consult_page']],
    ];

    echo '<h2>' . esc_html__('Site basics', 'sage') . '</h2>';
    settings_form_open('basics');
    ?>
    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="bgl-blogname"><?php esc_html_e('Site name', 'sage'); ?></label></th>
            <td><input type="text" class="regular-text" id="bgl-blogname" name="bgl_core[blogname]" value="<?php echo esc_attr(get_option('blogname')); ?>" required></td>
        </tr>
        <tr>
            <th scope="row"><label for="bgl-blogdescription"><?php esc_html_e('Tagline', 'sage'); ?></label></th>
            <td><input type="text" class="large-text" id="bgl-blogdescription" name="bgl_core[blogdescription]" value="<?php echo esc_attr(get_option('blogdescription')); ?>">
            <p class="description"><?php esc_html_e('Shown under the site name in the header and used when the site is shared.', 'sage'); ?></p></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Logo', 'sage'); ?></th>
            <td><a class="button" href="<?php echo esc_url(admin_url('customize.php?autofocus[section]=title_tagline')); ?>"><?php esc_html_e('Set the logo and site icon', 'sage'); ?></a></td>
        </tr>
        <?php foreach ($pages as $key => [$label, $selected]) { ?>
            <tr>
                <th scope="row"><label for="bgl-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                <td><?php
                wp_dropdown_pages([
                    'name' => $key === 'consult_page' ? 'bgl_settings[consult_page]' : "bgl_core[{$key}]",
                    'id' => 'bgl-' . $key,
                    'selected' => $selected,
                    'show_option_none' => __('— Choose a page —', 'sage'),
                    'option_none_value' => '0',
                ]);
                ?></td>
            </tr>
        <?php } ?>
    </table>

    <h3><?php esc_html_e('Call bar on phones', 'sage'); ?></h3>
    <p><?php esc_html_e('A bar fixed to the bottom of small screens with tap-to-call buttons and a Free consultation button. Leave a number empty to hide its button.', 'sage'); ?></p>
    <table class="form-table" role="presentation">
        <?php foreach ([1, 2] as $number) { ?>
            <tr>
                <?php /* translators: %d is 1 or 2. */ ?>
                <th scope="row"><?php echo esc_html(sprintf(__('Call button %d', 'sage'), $number)); ?></th>
                <td>
                    <label for="bgl-call-<?php echo esc_attr((string) $number); ?>-label" class="screen-reader-text"><?php esc_html_e('Button label', 'sage'); ?></label>
                    <input type="text" id="bgl-call-<?php echo esc_attr((string) $number); ?>-label" name="bgl_settings[call_<?php echo esc_attr((string) $number); ?>_label]" value="<?php echo esc_attr($settings["call_{$number}_label"]); ?>" placeholder="<?php esc_attr_e('Label, e.g. Wyomissing', 'sage'); ?>">
                    <label for="bgl-call-<?php echo esc_attr((string) $number); ?>-phone" class="screen-reader-text"><?php esc_html_e('Phone number', 'sage'); ?></label>
                    <input type="tel" id="bgl-call-<?php echo esc_attr((string) $number); ?>-phone" name="bgl_settings[call_<?php echo esc_attr((string) $number); ?>_phone]" value="<?php echo esc_attr($settings["call_{$number}_phone"]); ?>" placeholder="(610) 750-5565">
                </td>
            </tr>
        <?php } ?>
    </table>
    <p class="description"><?php
    printf(
        /* translators: %s is a link to the WordPress General settings screen. */
        esc_html__('Time zone, date format and site address are under %s.', 'sage'),
        '<a href="' . esc_url(admin_url('options-general.php')) . '">' . esc_html__('Settings › General', 'sage') . '</a>'
    );
    ?></p>
    <?php
    settings_form_close();
}

/**
 * Reviews and tracking tab: the Google reviews block and the analytics container.
 */
function render_tab_integrations(): void
{
    $settings = settings();

    echo '<h2>' . esc_html__('Reviews and tracking', 'sage') . '</h2>';
    settings_form_open('integrations');
    ?>
    <h3><?php esc_html_e('Google reviews', 'sage'); ?></h3>
    <p><?php esc_html_e('Shows your Google rating and reviews where you place the "Google reviews" block. Reviews load in the visitor’s browser straight from Google and are never stored on this site, as Google’s rules for review content ask. Leave both fields empty to turn it off.', 'sage'); ?></p>
    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="bgl-place-id"><?php esc_html_e('Google Place ID', 'sage'); ?></label></th>
            <td>
                <input type="text" class="regular-text" id="bgl-place-id" name="bgl_settings[google_place_id]" value="<?php echo esc_attr($settings['google_place_id']); ?>" placeholder="ChIJ…" autocomplete="off" spellcheck="false">
                <p class="description"><?php esc_html_e('Find it with Google’s Place ID Finder. One place per business listing.', 'sage'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="bgl-places-key"><?php esc_html_e('Google API key', 'sage'); ?></label></th>
            <td>
                <input type="text" class="regular-text" id="bgl-places-key" name="bgl_settings[google_places_key]" value="<?php echo esc_attr($settings['google_places_key']); ?>" placeholder="AIza…" autocomplete="off" spellcheck="false">
                <p class="description"><?php esc_html_e('A browser key with "Places API (New)" (for reviews) and "Maps Embed API" (for the Contact page maps) switched on. Because visitors’ browsers use it, it can be seen in the page. In Google Cloud, restrict it to this website’s address and to those two APIs only. The map button shows only when a key is saved. Maps Embed is free; each time the reviews block loads, Google may bill a small amount.', 'sage'); ?></p>
            </td>
        </tr>
    </table>

    <h3><?php esc_html_e('Analytics', 'sage'); ?></h3>
    <p><?php esc_html_e('Add a Google Tag Manager container (recommended) or a Google Analytics 4 measurement ID. The site then reports the steps visitors take toward a free consultation. No names, phone numbers, emails or message text are ever sent.', 'sage'); ?></p>
    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="bgl-gtm"><?php esc_html_e('Tag Manager container', 'sage'); ?></label></th>
            <td><input type="text" class="regular-text" id="bgl-gtm" name="bgl_settings[gtm_id]" value="<?php echo esc_attr($settings['gtm_id']); ?>" placeholder="GTM-XXXXXXX" autocomplete="off" spellcheck="false"></td>
        </tr>
        <tr>
            <th scope="row"><label for="bgl-ga4"><?php esc_html_e('Analytics 4 measurement ID', 'sage'); ?></label></th>
            <td>
                <input type="text" class="regular-text" id="bgl-ga4" name="bgl_settings[ga4_id]" value="<?php echo esc_attr($settings['ga4_id']); ?>" placeholder="G-XXXXXXXXXX" autocomplete="off" spellcheck="false">
                <p class="description"><?php esc_html_e('Only used when no Tag Manager container is set.', 'sage'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Consent', 'sage'); ?></th>
            <td>
                <label for="bgl-consent"><input type="checkbox" id="bgl-consent" name="bgl_settings[consent_wait]" value="1" <?php checked($settings['consent_wait']); ?>> <?php esc_html_e('Wait for visitor consent before storing analytics cookies', 'sage'); ?></label>
                <p class="description"><?php esc_html_e('Turn this on if you use a cookie banner. It starts Google’s consent mode as denied; your banner then grants it. With it off, analytics storage is allowed from the first page.', 'sage'); ?></p>
            </td>
        </tr>
    </table>
    <?php
    settings_form_close();
}
