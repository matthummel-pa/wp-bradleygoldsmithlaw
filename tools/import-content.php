<?php

/**
 * Import the exported live content into this site, laid out with the theme's blocks.
 *
 * 1. python3 tools/export-live.py <site-root>/bgl-import
 * 2. wp eval-file wp-content/themes/wp-bradleygoldsmithlaw/tools/import-content.php [clean] [folder]
 *    (Studio: `studio wp eval-file ...`). The folder defaults to <site-root>/bgl-import and holds theme-content.json
 *    (or content.json from the export script) and a media folder. package/install.sh does all of this on a staging site.
 *
 * Safe to run again: posts, pages and media are matched by slug or file name and updated in place.
 * Pass "clean" to also move WordPress sample content and old placeholders to the trash.
 * Pass "widgets" to rebuild the header, sidebar and footer widgets from scratch (this replaces edits made on the Widgets screen).
 * Home and Contact are only created when missing, so edits made in the editor are kept.
 * Pass "home" to rebuild the home page from tools/home-content.html (this replaces edits made in the editor).
 * Pass "contact" or "resources" to rebuild those pages the same way.
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$bgl_clean = in_array('clean', $args, true);
$bgl_folders = array_values(array_diff($args, ['clean', 'widgets', 'home', 'contact', 'resources', 'news']));
$bgl_dir = rtrim($bgl_folders[0] ?? ABSPATH . 'bgl-import', '/\\');
// The staging package ships the content as theme-content.json; an export made by tools/export-live.py is content.json.
$bgl_file = is_readable($bgl_dir . '/theme-content.json') ? $bgl_dir . '/theme-content.json' : $bgl_dir . '/content.json';

if (! is_readable($bgl_file)) {
    WP_CLI::error("Cannot read {$bgl_file}. Put theme-content.json (and a media folder) in {$bgl_dir}, or run tools/export-live.py first.");
}

$bgl = json_decode((string) file_get_contents($bgl_file), true);

if (! is_array($bgl) || empty($bgl['pages'])) {
    WP_CLI::error(basename($bgl_file) . ' is empty or not valid JSON.');
}

// WP-CLI runs this file inside a function, so share what the helpers need.
$GLOBALS['bgl_dir'] = $bgl_dir;
$GLOBALS['bgl'] = $bgl;

/** Spelling slips in the live copy, corrected on the way in. Listed in docs/migration.md. */
const BGL_FIXES = ['Truency' => 'Truancy', 'advocay' => 'advocacy', '2010)\\' => '2010)'];

/** One block comment with attributes, self-closing unless inner markup is given. */
function bgl_block(string $name, array $attrs = [], ?string $inner = null): string
{
    $json = $attrs ? ' ' . serialize_block_attributes($attrs) : '';

    return $inner === null
        ? "<!-- wp:{$name}{$json} /-->\n"
        : "<!-- wp:{$name}{$json} -->\n{$inner}<!-- /wp:{$name} -->\n";
}

function bgl_heading(string $text): string
{
    return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html($text) . "</h2>\n<!-- /wp:heading -->\n";
}

function bgl_paragraph(string $html): string
{
    return "<!-- wp:paragraph -->\n<p>" . wp_kses_post($html) . "</p>\n<!-- /wp:paragraph -->\n";
}

function bgl_button(string $text, string $url): string
{
    return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"" . esc_url($url) . '">' . esc_html($text) . "</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->\n";
}

/** A core Image block for a photo from the export, with alt text that describes what is shown. Returns nothing when the file is missing. */
function bgl_image(string $file, string $alt, string $class = ''): string
{
    $id = bgl_media($file, $alt);
    $url = $id ? (string) wp_get_attachment_image_url($id, 'large') : '';

    if ($url === '') {
        return '';
    }

    $classes = trim('size-large ' . $class);

    return '<!-- wp:image {"id":' . $id . ',"sizeSlug":"large","linkDestination":"none"' . ($class !== '' ? ',"className":"' . $class . '"' : '') . '} -->
<figure class="wp-block-image ' . $classes . '"><img src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '" class="wp-image-' . $id . '"/></figure>
<!-- /wp:image -->
';
}

/**
 * A core Media & Text block: a photo beside the words, stacked on phones. The words are block markup.
 * Written the way core saves it (photo first, the grid puts it on the chosen side), so the editor accepts it.
 * Without the photo file the words are returned alone.
 */
function bgl_media_text(string $file, string $alt, string $inner, string $side = 'right', int $width = 42): string
{
    $id = bgl_media($file, $alt);
    $url = $id ? (string) wp_get_attachment_image_url($id, 'large') : '';

    if ($url === '') {
        return $inner;
    }

    $right = $side === 'right';
    $attrs = ['mediaId' => $id, 'mediaLink' => '', 'mediaType' => 'image', 'mediaWidth' => $width] + ($right ? ['mediaPosition' => 'right'] : []);
    $columns = $right ? "auto {$width}%" : "{$width}% auto";

    return '<!-- wp:media-text ' . wp_json_encode($attrs) . ' -->
<div class="wp-block-media-text is-stacked-on-mobile' . ($right ? ' has-media-on-the-right' : '') . '" style="grid-template-columns:' . $columns . '"><figure class="wp-block-media-text__media"><img src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '" class="wp-image-' . $id . ' size-large"/></figure><div class="wp-block-media-text__content">' . $inner . '</div></div>
<!-- /wp:media-text -->
';
}

/** A bulleted list block from HTML strings. */
function bgl_list(array $items, bool $ordered = false): string
{
    $tag = $ordered ? 'ol' : 'ul';
    $out = ($ordered ? '<!-- wp:list {"ordered":true} -->' : '<!-- wp:list -->') . "
<{$tag} class=\"wp-block-list\">";

    foreach ($items as $item) {
        $out .= "<!-- wp:list-item -->
<li>{$item}</li>
<!-- /wp:list-item -->";
    }

    return $out . "</{$tag}>
<!-- /wp:list -->
";
}

/** One question and answer as a Details block. The page's FAQ schema is built from these. */
function bgl_faq(string $question, string $answer): string
{
    return "<!-- wp:details -->
<details class=\"wp-block-details\"><summary>{$question}</summary><!-- wp:paragraph -->
<p>{$answer}</p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
";
}

/**
 * Add one exported file to the media library, once. Returns the attachment ID, or 0.
 */
function bgl_media(string $file, string $alt = ''): int
{
    global $bgl_dir, $bgl;

    if ($file === '') {
        return 0;
    }

    $found = get_posts([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'numberposts' => 1,
        'fields' => 'ids',
        'meta_key' => '_bgl_import_file', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off import script.
        'meta_value' => $file, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
    ]);

    if ($found) {
        if ($alt !== '') {
            update_post_meta((int) $found[0], '_wp_attachment_image_alt', sanitize_text_field($alt));
        }

        return (int) $found[0];
    }

    $source = $bgl_dir . '/media/' . $file;

    if (! is_readable($source)) {
        WP_CLI::warning("Missing media file: {$file}");

        return 0;
    }

    // media_handle_sideload() moves the file, so work on a copy.
    $tmp = wp_tempnam($file);
    copy($source, $tmp);
    $id = media_handle_sideload(['name' => $file, 'tmp_name' => $tmp], 0);

    if (is_wp_error($id)) {
        wp_delete_file($tmp);
        WP_CLI::warning("Could not import {$file}: " . $id->get_error_message());

        return 0;
    }

    if ($alt === '') {
        foreach ($bgl['media'] as $item) {
            if ($item['file'] === $file) {
                $alt = (string) $item['alt'];
            }
        }
    }

    update_post_meta($id, '_bgl_import_file', $file);
    update_post_meta($id, '_wp_attachment_image_alt', sanitize_text_field($alt));

    return (int) $id;
}

/**
 * Break long paragraphs into short ones of one or two sentences. No words are changed.
 * A paragraph is left alone when a split would cut through a link or other tag.
 */
function bgl_short_paragraphs(string $content): string
{
    return (string) preg_replace_callback('/<!-- wp:paragraph -->\n<p>(.*?)<\/p>\n<!-- \/wp:paragraph -->\n/s', function (array $match): string {
        $text = $match[1];

        if (strlen(wp_strip_all_tags($text)) < 320) {
            return $match[0];
        }

        // Sentence ends: punctuation, a space, then a capital. Titles and initials ("Ms.", "P.C.", "U.S.") do not count.
        $pieces = preg_split('/(?<![\s.(][A-Z]\.)(?<!\bMs\.|\bMr\.|\bMrs\.|\bDr\.|\bvs\.|\bNo\.|\bSt\.|\bJr\.|\bSr\.|\bInc\.|\bEsq\.|\betc\.)(?<=[.!?])\s+(?=[A-Z“"])/u', $text) ?: [$text];
        $paragraphs = [];

        foreach (array_chunk($pieces, 2) as $pair) {
            $paragraphs[] = implode(' ', $pair);
        }

        foreach ($paragraphs as $paragraph) {
            if (force_balance_tags($paragraph) !== $paragraph) {
                return $match[0];
            }
        }

        return implode('', array_map(fn (string $paragraph): string => "<!-- wp:paragraph -->\n<p>{$paragraph}</p>\n<!-- /wp:paragraph -->\n\n", $paragraphs));
    }, $content);
}

/** Swap the exporter's image markers for real image blocks, and apply the spelling fixes. */
function bgl_content(string $content): string
{
    $content = bgl_short_paragraphs(strtr($content, BGL_FIXES));

    return (string) preg_replace_callback('/<!--BGLIMG (\{.*?\})-->/', function (array $match): string {
        $image = json_decode($match[1], true);
        $id = bgl_media((string) ($image['file'] ?? ''), (string) ($image['alt'] ?? ''));

        if (! $id) {
            return '';
        }

        $alt = (string) get_post_meta($id, '_wp_attachment_image_alt', true);

        return bgl_block(
            'image',
            ['id' => $id, 'sizeSlug' => 'large', 'linkDestination' => 'none'],
            '<figure class="wp-block-image size-large"><img src="' . esc_url((string) wp_get_attachment_image_url($id, 'large')) . '" alt="' . esc_attr($alt) . '" class="wp-image-' . $id . "\"/></figure>\n"
        );
    }, $content);
}

/**
 * Create or update a post by slug. Returns its ID.
 *
 * @param  array<string, mixed>  $data  wp_insert_post() fields.
 */
function bgl_upsert(array $data, bool $keep_existing = false): int
{
    $existing = get_posts([
        'name' => $data['post_name'],
        'post_type' => $data['post_type'],
        'post_status' => ['publish', 'draft', 'pending', 'private'],
        'post_parent' => $data['post_parent'] ?? 0,
        'numberposts' => 1,
        'fields' => 'ids',
    ]);

    // Pages whose copy was rewritten and approved in the editor carry this flag: never overwrite them.
    if ($existing && ($keep_existing || get_post_meta((int) $existing[0], '_bgl_keep', true))) {
        return (int) $existing[0];
    }

    if ($existing) {
        $data['ID'] = (int) $existing[0];
    }

    $id = wp_insert_post(wp_slash($data), true);

    if (is_wp_error($id)) {
        WP_CLI::error("Could not save {$data['post_name']}: " . $id->get_error_message());
    }

    update_post_meta($id, '_bgl_imported', 1);

    return (int) $id;
}

$bgl_count = ['posts' => 0, 'pages' => 0, 'attorneys' => 0];

/* ---------- Site basics and address structure (matches the live site, so no post or page URL changes) ---------- */
global $wp_rewrite;
$wp_rewrite->set_permalink_structure('/%category%/%postname%/');
$wp_rewrite->set_category_base('news');
update_option('blogname', sanitize_text_field($bgl['site']['name']));

/* ---------- Categories ---------- */
$bgl_terms = [];

foreach ([true, false] as $parents_first) {
    foreach ($bgl['categories'] as $category) {
        if (($category['parent'] === '') !== $parents_first) {
            continue;
        }

        $term = get_term_by('slug', $category['slug'], 'category');
        $args_term = ['slug' => $category['slug'], 'parent' => $bgl_terms[$category['parent']] ?? 0];

        if ($term) {
            wp_update_term($term->term_id, 'category', $args_term + ['name' => $category['name']]);
            $bgl_terms[$category['slug']] = (int) $term->term_id;
        } else {
            $made = wp_insert_term($category['name'], 'category', $args_term);
            $bgl_terms[$category['slug']] = is_wp_error($made) ? 0 : (int) $made['term_id'];
        }
    }
}

/* ---------- Articles ---------- */
$bgl_post_seo = json_decode((string) @file_get_contents(__DIR__ . '/post-seo.json'), true) ?: [];
unset($bgl_post_seo['_note']);

foreach ($bgl['posts'] as $post) {
    $id = bgl_upsert([
        'post_type' => 'post',
        'post_status' => 'publish',
        'post_name' => $post['slug'],
        'post_title' => $post['title'],
        'post_date' => str_replace('T', ' ', $post['date']),
        'post_content' => bgl_content($post['content']),
    ]);
    wp_set_post_categories($id, array_values(array_filter(array_map(fn (string $slug): int => $bgl_terms[$slug] ?? 0, $post['categories']))));

    // Excerpt, search title, search description and tags, written for each article (tools/post-seo.json).
    if ($seo = $bgl_post_seo[$post['slug']] ?? null) {
        wp_update_post(['ID' => $id, 'post_excerpt' => $seo['excerpt']]);
        update_post_meta($id, '_bgl_seo_title', $seo['title']);
        update_post_meta($id, '_bgl_seo_description', $seo['description']);
        // Rank Math reads these when it is active.
        update_post_meta($id, 'rank_math_title', $seo['title']);
        update_post_meta($id, 'rank_math_description', $seo['description']);
        wp_set_post_tags($id, $seo['tags'], false);
    }

    if ($thumb = bgl_media($post['featured'])) {
        set_post_thumbnail($id, $thumb);
    }

    $bgl_count['posts']++;
}

/* ---------- Attorneys ---------- */
$bgl_offices = ['Estate Planning' => 'Lansdale'];

foreach ($bgl['attorneys'] as $attorney) {
    $id = bgl_upsert([
        'post_type' => 'attorney',
        'post_status' => 'publish',
        'post_name' => $attorney['slug'],
        'post_title' => $attorney['name'],
        // The bio's own first sentence becomes the intro under the name and the search description.
        'post_excerpt' => trim((string) (preg_split('/(?<![\s.(][A-Z]\.)(?<!\bMs\.|\bMr\.|\bMrs\.|\bDr\.)(?<=[.!?])\s+(?=[A-Z])/', trim(wp_strip_all_tags(strtr($attorney['content'], BGL_FIXES))))[0] ?? '')),
        // The headshot is the featured image, so drop the copy inside the bio text.
        'post_content' => bgl_content((string) preg_replace('/<!--BGLIMG \{"file": ' . preg_quote(wp_json_encode($attorney['photo']), '/') . '.*?-->\s*/', '', $attorney['content'])),
    ]);

    if ($photo = bgl_media($attorney['photo'], $attorney['name'])) {
        set_post_thumbnail($id, $photo);
    }

    // Card details: only filled when empty, so edits made in the editor are kept.
    foreach (['bgl_role' => $attorney['role'] ?? '', 'bgl_phone' => $attorney['phone'] ?? '', 'bgl_office' => $bgl_offices[$attorney['role'] ?? ''] ?? 'Wyomissing'] as $key => $value) {
        if ($value !== '' && get_post_meta($id, $key, true) === '') {
            update_post_meta($id, $key, sanitize_text_field($value));
        }
    }

    $bgl_count['attorneys']++;
}

/* ---------- Pages ---------- */
// Practice pages get keyword-forward slugs. Key = slug on the live site, value = new slug.
// The list lives in app/redirects.php, which also sends the old addresses to the new ones.
const BGL_SLUGS = \App\PRACTICE_SLUGS;

/** Address of a practice page after the slug change, for links built from the live site's paths. */
function bgl_new_url(string $url): string
{
    $slug = basename(untrailingslashit($url));

    return isset(BGL_SLUGS[$slug]) ? trailingslashit(dirname(untrailingslashit($url))) . BGL_SLUGS[$slug] . '/' : $url;
}

// Pages made by an earlier run still carry the old slug: rename them so the upsert below finds them.
foreach (BGL_SLUGS as $old => $new) {
    $page = get_page_by_path("practice-areas/{$old}");

    if ($page && ! get_page_by_path("practice-areas/{$new}")) {
        wp_update_post(['ID' => $page->ID, 'post_name' => $new]);
    }
}

$bgl_pages = array_column($bgl['pages'], null, 'slug');
$bgl_ids = [];
$bgl_page = function (string $slug, string $content, array $extra = [], bool $keep = false) use (&$bgl_pages, &$bgl_ids, &$bgl_count): int {
    $id = bgl_upsert($extra + [
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_name' => BGL_SLUGS[$slug] ?? $slug,
        'post_title' => $bgl_pages[$slug]['title'] ?? ucfirst($slug),
        'post_content' => $content,
    ], $keep);
    $bgl_ids[$slug] = $id;
    $bgl_count['pages']++;

    return $id;
};

// Practice areas: the intro, then one card per area.
$bgl_icons = ['special-education' => 'book', 'bullying' => 'shield', 'discipline' => 'document', 'truancy' => 'calendar', 'advocacy' => 'chat', 'juvenile-justice' => 'person'];
$bgl_cards = $bgl['practice_cards'];
$bgl_listed = array_map(fn (array $card): string => basename(untrailingslashit($card['url'])), $bgl_cards);

foreach ($bgl['pages'] as $page) {
    // A practice page the live overview leaves out still gets a card, using its own first sentence.
    if ($page['parent'] === 'practice-areas' && ! in_array($page['slug'], $bgl_listed, true)) {
        $text = wp_strip_all_tags($page['content']);
        $bgl_cards[] = ['title' => $page['title'], 'text' => trim((string) preg_split('/(?<=[.!?])\s/', trim($text))[0]), 'url' => $page['path']];
    }
}

$bgl_card_blocks = '';

foreach ($bgl_cards as $card) {
    $bgl_card_blocks .= bgl_block('bgl/card', [
        'title' => $card['title'],
        'text' => strtr($card['text'], BGL_FIXES),
        'linkText' => 'Learn more',
        'url' => bgl_new_url($card['url']),
        'icon' => $bgl_icons[basename(untrailingslashit($card['url']))] ?? 'check',
    ]);
}

$bgl_practice = $bgl_page('practice-areas', bgl_paragraph(esc_html($bgl['practice_intro'])) . bgl_block('bgl/cards', [], $bgl_card_blocks));

if ($thumb = bgl_media('practice-areas-2-featured-image.jpg')) {
    set_post_thumbnail($bgl_practice, $thumb);
}

// "How it works": the same three steps as the home page, reused word for word.
$bgl_steps = '';
$bgl_find = function (array $blocks) use (&$bgl_find, &$bgl_steps): void {
    foreach ($blocks as $block) {
        if ($block['blockName'] === 'bgl/steps' && $bgl_steps === '') {
            $bgl_steps = serialize_block($block) . "\n";
        }

        $bgl_find($block['innerBlocks'] ?? []);
    }
};
$bgl_front = get_post((int) get_option('page_on_front'));
$bgl_find($bgl_front ? parse_blocks($bgl_front->post_content) : []);

// Each practice area: the live copy, on the template with the sidebar.
foreach ($bgl['pages'] as $page) {
    if ($page['parent'] !== 'practice-areas') {
        continue;
    }

    // After the copy: how a consultation works, then articles on the topic (or the newest ones).
    $more = ($bgl_steps !== '' ? bgl_heading('How it works') . $bgl_steps : '')
        . bgl_heading('Related articles')
        . bgl_block('bgl/latest-posts', ['count' => 3] + (isset($bgl_terms[$page['slug']]) ? ['category' => $page['slug']] : []));
    // The one-line summary from the live overview page becomes the intro under the page title.
    $summary = '';

    foreach ($bgl_cards as $card) {
        if (basename(untrailingslashit($card['url'])) === $page['slug'] && in_array($page['slug'], $bgl_listed, true)) {
            $summary = strtr($card['text'], BGL_FIXES);
        }
    }

    $id = $bgl_page($page['slug'], bgl_content($page['content']) . $more, ['post_parent' => $bgl_practice, 'post_excerpt' => $summary]);
    update_post_meta($id, '_wp_page_template', 'template-sidebar.blade.php');

    // The juvenile justice photo (hands through cell bars) is left out on purpose.
    if ($page['slug'] !== 'juvenile-justice' && ($thumb = bgl_media($page['slug'] . '-featured-image.jpg'))) {
        set_post_thumbnail($id, $thumb);
    }
}

$bgl_offices_block = bgl_block(
    'bgl/offices',
    [],
    bgl_block('bgl/office', ['name' => 'Wyomissing', 'practice' => 'Special education and school law', 'address' => 'RE/MAX Building, 1290 Broadcasting Road, Suite 4<br>Wyomissing, PA 19610', 'phone' => '(610) 750-5565', 'fax' => '(610) 750-5575', 'hours' => 'Mon to Fri 8:30 AM to 6:00 PM, Sat 9:00 AM to 1:00 PM'])
    . bgl_block('bgl/office', ['name' => 'Lansdale', 'practice' => 'Estate planning', 'address' => '1690 Sumneytown Pike, Suite 250<br>Lansdale, PA', 'phone' => '(267) 217-3810'])
);

// Estate planning: the Lansdale practice. Written only from facts already on the live site and in docs/project-brief.md.
$bgl_estate = $bgl_page(
    'estate-planning',
    bgl_paragraph('Our Lansdale office helps families plan ahead. Alissa Gorman practices estate planning, special needs planning and guardianship. She helps with wills, powers of attorney and several kinds of trusts.')
    . bgl_block('bgl/key-points', [], bgl_heading('Key points') . bgl_list([
        'Wills, powers of attorney, special needs trusts and guardianship.',
        'Trusts for settlements: Medicare set-asides, settlement preservation trusts and minor’s trusts.',
        'Alissa Gorman is admitted in <strong>Pennsylvania</strong> and <strong>New Jersey</strong>.',
        'Call the Lansdale office at <a href="tel:+12672173810">(267) 217-3810</a>.',
    ]))
    . bgl_heading('What estate planning means for a family')
    . bgl_paragraph('Estate planning is deciding, in writing and ahead of time, who makes decisions for you and who receives your property. It also names who cares for children if something happens to you.')
    . bgl_paragraph('The documents below are the ones families ask about most. Which ones you need depends on your family, your property and the people who rely on you.')
    . bgl_heading('What we prepare')
    . bgl_block('bgl/cards', [], bgl_block('bgl/card', ['title' => 'Wills', 'text' => 'Says who receives your property and who you want to care for any minor children.', 'icon' => 'document']) . bgl_block('bgl/card', ['title' => 'Powers of attorney', 'text' => 'Names someone you trust to make decisions for you if you cannot.', 'icon' => 'document']) . bgl_block('bgl/card', ['title' => 'Special needs trusts', 'text' => 'Holds money for a person with a disability. The type of trust and the rules that apply decide how it affects public benefits.', 'icon' => 'document']) . bgl_block('bgl/card', ['title' => 'Guardianship', 'text' => 'A court process to name someone to make decisions for a person who cannot make them alone.', 'icon' => 'document']) . bgl_block('bgl/card', ['title' => 'Medicare set-asides', 'text' => 'Sets aside part of an injury settlement for future care that Medicare would otherwise cover.', 'icon' => 'document']) . bgl_block('bgl/card', ['title' => 'Settlement preservation trusts', 'text' => 'Holds settlement money so a person with a disability can keep needs-based benefits.', 'icon' => 'document']) . bgl_block('bgl/card', ['title' => 'Minor’s trusts', 'text' => 'Holds money for a child until the child is old enough to manage it.', 'icon' => 'document']))
    . bgl_heading('Planning when a family member has special needs')
    . bgl_paragraph('Many families of children with disabilities ask about planning for the years after school. A special needs trust, a guardianship or a power of attorney may be part of that plan. Each one does a different job, and the right mix depends on the person and the law.')
    . bgl_paragraph('Our special education attorneys in Wyomissing help with school matters. Our Lansdale office helps with the planning that comes after. <a href="/practice-areas/special-education-attorney/">Learn about our special education work</a>.')
    . bgl_heading('Where to meet us')
    . bgl_paragraph('Estate planning is handled at our Lansdale office, 1690 Sumneytown Pike, Suite 250. Call <a href="tel:+12672173810">(267) 217-3810</a> or <a href="/contact/">request a consultation</a>.')
    . bgl_heading('Common questions')
    . bgl_faq('What is a special needs trust?', 'It is a trust that holds money for a person with a disability. Used correctly, it can help protect eligibility for needs-based public benefits. The details depend on the kind of trust and the rules that apply, so ask an attorney before setting one up.')
    . bgl_faq('Does my adult child need a guardian?', 'Not always. Guardianship is a court process, and it is one option among several. Whether it fits depends on what your child can decide for themselves. An attorney can explain the choices.')
    . bgl_faq('What is the difference between a will and a power of attorney?', 'A will says what happens to your property after you die. A power of attorney names someone to make decisions for you while you are alive but unable to make them yourself.')
    . bgl_faq('Which office handles estate planning?', 'Our Lansdale office. Call <a href="tel:+12672173810">(267) 217-3810</a> or <a href="/contact/">request a consultation</a>.')
    . bgl_heading('Related articles')
    . bgl_block('bgl/latest-posts', ['count' => 3]),
    ['post_parent' => $bgl_practice, 'post_name' => 'estate-planning-attorney', 'post_title' => 'Estate Planning Attorney in Lansdale, PA', 'post_excerpt' => 'Wills, powers of attorney, special needs trusts and guardianship, from our Lansdale office.']
);
update_post_meta($bgl_estate, '_wp_page_template', 'template-sidebar.blade.php');

// About: written only from facts already on the live site or in docs/project-brief.md. Nothing here is new to the firm.
$bgl_about = $bgl_page(
    'about',
    bgl_media_text(
        'neonbrand-426918-unsplash.jpg',
        'A teacher and a class of elementary school students at their desks',
        bgl_paragraph('Bradley Goldsmith Law, LLC is a law firm for families of children with special education needs. We help families across Pennsylvania.')
        . bgl_block('bgl/key-points', [], bgl_heading('At a glance') . bgl_list([
            'A law firm for families of children with special education needs, serving families across Pennsylvania.',
            'The first consultation and the record review are <strong>free</strong>.',
            'We meet in person at our Wyomissing office, or by phone.',
            'A second office in Lansdale handles estate planning.',
        ])),
        'right',
        40
    )
    . bgl_heading('What we help with')
    . bgl_block('bgl/cards', [], $bgl_card_blocks . bgl_block('bgl/card', ['title' => 'Estate planning', 'text' => 'Wills, powers of attorney, special needs trusts and guardianship, from our Lansdale office.', 'linkText' => 'Learn more', 'url' => '/practice-areas/estate-planning-attorney/', 'icon' => 'document']))
    . bgl_heading('How it works')
    . $bgl_steps
    . bgl_heading('Meet our attorneys')
    . bgl_block('bgl/attorneys')
    . bgl_heading('Where to find us')
    . bgl_paragraph('Our Wyomissing office is in the RE/MAX building in Broadcasting Square. It is near the Target shopping plaza.')
    . $bgl_offices_block
    . bgl_media_text(
        'feliphe-schiarolli-445578-unsplash.jpg',
        'Rows of desks in an empty classroom',
        bgl_heading('Common questions')
        . bgl_faq('Is the first consultation free?', 'Yes. Every family gets a free consultation and a free review of school records.')
        . bgl_faq('Do I have to come to the office?', 'No. We offer consultations in person at our Wyomissing office or by phone.')
        . bgl_faq('Which office should I call?', 'Call Wyomissing at <a href="tel:+16107505565">(610) 750-5565</a> for special education and school law. Call Lansdale at <a href="tel:+12672173810">(267) 217-3810</a> for estate planning.'),
        'left',
        38
    )
    . bgl_block('bgl/panel', [], bgl_heading('Talk to us. The first consultation is free.') . bgl_paragraph('School matter? Call Wyomissing at <a href="tel:+16107505565">(610) 750-5565</a>. Estate planning? Call Lansdale at <a href="tel:+12672173810">(267) 217-3810</a>.') . bgl_button('Free consultation', '/contact/')),
    ['post_title' => 'About Bradley Goldsmith Law', 'post_excerpt' => 'A Pennsylvania law firm for families of children with special education needs, with offices in Wyomissing and Lansdale.']
);

// Old pandemic page: kept as a draft until the firm decides. See the redirect list in docs/migration.md.
$bgl_page('covid-19', bgl_content($bgl_pages['covid-19']['content']), ['post_parent' => $bgl_about, 'post_status' => 'draft']);
$bgl_page('privacy-policy', bgl_content($bgl_pages['privacy-policy']['content']));

// Accessibility statement. Written only from what was checked on this site; what is not yet tested is said plainly.
// The firm approves it before launch, and it is kept current (last updated date below).
$bgl_page(
    'accessibility',
    bgl_heading('Our commitment')
    . bgl_paragraph('Bradley Goldsmith Law, LLC wants everyone to be able to use this website, including people who use screen readers, keyboards, voice control, magnifiers or other assistive technology. Our clients are families of children with disabilities, so the site needs to work for everyone.')
    . bgl_paragraph('We aim to meet the Web Content Accessibility Guidelines (WCAG) 2.2, level AA.')
    . bgl_heading('What we have done')
    . bgl_list([
        'A skip link at the top of every page jumps straight to the main content.',
        'Each page has one main heading, a clear heading order and named landmarks for the navigation, main content, sidebar and footer.',
        'You can use the whole site with a keyboard, including the Practice Areas menu, the language menu and pop-up windows. The Escape key closes a menu or pop-up.',
        'Keyboard focus is always visible. Links and buttons show a clear outline when you tab to them.',
        'We measured text colors against their backgrounds. On the pages we checked, normal text has a contrast ratio of at least 4.5 to 1.',
        'Buttons and links are at least 24 by 24 pixels, except links inside a sentence.',
        'Photos that carry meaning have a text description. Decorative photos and drawings are hidden from screen readers.',
        'Form fields have labels, required fields are marked in words, and errors are explained next to the field.',
        'Moving background rings can be paused, and they stay still for visitors who ask their device to reduce motion.',
        'The layout works on phones, tablets and desktops, and a phone screen does not scroll sideways.',
        'The page language is set, and the site is built to support languages written right to left.',
    ])
    . bgl_heading('What we have tested')
    . bgl_paragraph('We checked the site with automated tools and by hand: page structure, color contrast, the size of links and buttons, keyboard use of menus and pop-ups, and the layout at phone width.')
    . bgl_paragraph('We have not yet had the site tested by people who use screen readers or other assistive technology, and we have not tested every page at 200 percent zoom. That testing is still to come.')
    . bgl_heading('Known limits')
    . bgl_list([
        'Maps and Google reviews come from Google. When you press Show map, or when reviews load, Google’s own content appears, and we do not control how accessible it is. Each office also has its address and phone number as plain text, and a directions link.',
        'Older articles were moved from our previous website. We checked their structure, but some may still be harder to read with assistive technology. Please tell us if you find one.',
        'Links to other websites, such as the government sites on our Resources page, lead to pages we do not control.',
    ])
    . bgl_heading('Tell us about a problem')
    . bgl_paragraph('If something on this site is hard to use, or you need information in another format, please tell us. Say which page it was and what happened. We will try to give you the information another way.')
    . bgl_list([
        'Wyomissing: <a href="tel:+16107505565">(610) 750-5565</a>',
        'Lansdale: <a href="tel:+12672173810">(267) 217-3810</a>',
        'Email: <a href="mailto:info@bradleygoldsmithlaw.com">info@bradleygoldsmithlaw.com</a>',
        '<a href="/contact/">Use the contact form</a>',
    ])
    . bgl_heading('Technical details')
    . bgl_paragraph('This statement is for bradleygoldsmithlaw.com. The site is built with WordPress and a custom theme, and relies on HTML, CSS and JavaScript. This statement was last updated on December 1, 2026.'),
    ['post_title' => 'Accessibility Statement', 'post_excerpt' => 'How this website supports people who use assistive technology, what has been checked, what has not been tested yet, and how to tell us about a problem.']
);


// Contact, blog and home: made only when missing.
// Contact: how to reach us first, then the form beside what to expect, then both offices with maps, then questions.
// Every statement is from the live site, the project brief or the mockup copy; nothing here is a new claim.
$bgl_next = bgl_heading('What happens next')
    . bgl_block(
        'bgl/steps',
        ['className' => 'bgl-steps--vertical'],
        bgl_block('bgl/step', ['title' => 'We read your note', 'text' => 'Send the form, or call either office.', 'icon' => 'document'])
        . bgl_block('bgl/step', ['title' => 'We contact you', 'text' => 'We reach out to set up a time.', 'icon' => 'phone'])
        . bgl_block('bgl/step', ['title' => 'We meet', 'text' => 'In person or by phone.', 'icon' => 'signpost'])
    );
$bgl_bring = bgl_heading('Helpful to have ready')
    . bgl_block(
        'bgl/facts',
        ['className' => 'bgl-facts--card'],
        bgl_block('bgl/fact', ['title' => 'IEP or 504 plan', 'icon' => 'document'])
        . bgl_block('bgl/fact', ['title' => 'Letters from the school', 'icon' => 'chat'])
        . bgl_block('bgl/fact', ['title' => 'Evaluations', 'icon' => 'book'])
        . bgl_block('bgl/fact', ['title' => 'Discipline notices', 'icon' => 'shield'])
        . bgl_block('bgl/fact', ['title' => 'Do not have them? Call anyway.', 'icon' => 'phone'])
    );
$bgl_column = fn (string $content, int $width): string => '<!-- wp:column {"width":"' . $width . '%"} -->
<div class="wp-block-column" style="flex-basis:' . $width . '%">' . $content . '</div>
<!-- /wp:column -->
';
$bgl_reach = bgl_block(
    'bgl/cards',
    [],
    bgl_block('bgl/card', ['label' => 'Wyomissing', 'title' => '(610) 750-5565', 'text' => 'Special education and school law.', 'linkText' => 'Call now', 'url' => 'tel:+16107505565', 'icon' => 'phone'])
    . bgl_block('bgl/card', ['label' => 'Lansdale', 'title' => '(267) 217-3810', 'text' => 'Estate planning.', 'linkText' => 'Call now', 'url' => 'tel:+12672173810', 'icon' => 'phone'])
    . bgl_block('bgl/card', ['label' => 'Email', 'title' => 'info@bradleygoldsmithlaw.com', 'text' => 'Send a note. We reply the way you contact us.', 'linkText' => 'Write to us', 'url' => 'mailto:info@bradleygoldsmithlaw.com', 'icon' => 'chat'])
);
$bgl_contact = $bgl_page(
    'contact',
    bgl_block('bgl/section', ['align' => 'full', 'background' => 'white'], bgl_heading('Ways to reach us') . bgl_paragraph('School matter? Call Wyomissing. Estate planning? Call Lansdale. Not sure? Call either one. The first consultation is free.') . $bgl_reach)
    . '<!-- wp:columns -->
<div class="wp-block-columns">'
    . $bgl_column(bgl_heading('Ask for a free consultation') . bgl_block('bgl/contact-form'), 58)
    . $bgl_column($bgl_bring . $bgl_next, 42)
    . '</div>
<!-- /wp:columns -->
'
    . bgl_block(
        'bgl/section',
        ['align' => 'full', 'background' => 'tint'],
        bgl_heading('Our offices')
        . bgl_paragraph('Our Wyomissing office is in the RE/MAX building in Broadcasting Square. It is near the Target shopping plaza.')
        . $bgl_offices_block
    )
    . bgl_block(
        'bgl/section',
        ['align' => 'full', 'background' => 'white'],
        bgl_heading('Common questions')
        . bgl_faq('Is the first consultation free?', 'Yes. Every family gets a free consultation and a free review of school records.')
        . bgl_faq('Which office should I contact?', 'Contact Wyomissing for special education and school law. Contact Lansdale for estate planning. If you are not sure, call either one.')
        . bgl_faq('Do I have to come to the office?', 'No. We offer consultations in person at our Wyomissing office or by phone.')
        . bgl_faq('What should I send or bring?', 'Any IEP or 504 plan, letters from the school, evaluations and discipline notices. If you do not have them, call anyway.')
        . bgl_faq('What happens after I send the form?', 'We read your note, contact you to set up a time, and meet in person or by phone.')
    ),
    ['post_title' => 'Contact Bradley Goldsmith Law'],
    ! in_array('contact', $args, true)
);
// Topic descriptions, written from what each topic's articles are about (their titles). They show on the Resources topic cards
// and on each topic's own page. A description an editor has already written is never replaced.
$bgl_topic_text = [
    'add-adhd' => 'How ADHD differs from auditory processing disorder, and why the difference matters at school.',
    'autism' => 'What parents need to know about autism, with a Berks County focus.',
    'behavioral-support' => 'Functional behavior assessments and behavior support for students.',
    'bullying' => 'What parents can do to protect a child with a disability from bullying.',
    'discipline' => 'How school discipline works for students who receive special education.',
    'extended-school-year' => 'Summer learning, your right to extended school year services, and finding the right summer fit.',
    'general-tips' => 'Practical tips for families of children with disabilities.',
    'iep-meetings' => 'How to prepare for and get more from an IEP meeting.',
    'medical-assistance' => 'Why families should look into Medical Assistance for a child.',
    'mental-health' => 'School responsibilities around suicide prevention, and mental health awareness.',
    'private-school' => 'Questions to ask when visiting special education private or alternative schools.',
    'rare-and-complex-disorders' => 'Finding your way through rare and complex diagnoses and disorders.',
    'section-504' => 'Child Find and Section 504 of the Rehabilitation Act.',
    'settlement' => 'Questions to ask before you sign a settlement agreement.',
    'sexual-harassment' => 'A school district’s responsibility when students face sexual harassment and violence.',
    'transition' => 'Planning the move into school-age programming.',
    'visual-impairment' => 'Supports that can help children with visual impairments.',
];

foreach ($bgl_topic_text as $slug => $text) {
    $term = get_term_by('slug', $slug, 'category');

    if ($term && trim((string) $term->description) === '') {
        wp_update_term($term->term_id, 'category', ['description' => $text]);
    }
}

// Resources hub: where to start, topics, a glossary and official sources. General information, not legal advice.
$bgl_post_path = function (string $slug): string {
    $found = get_posts(['name' => $slug, 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids']);

    return $found ? wp_make_link_relative((string) get_permalink($found[0])) : '';
};
$bgl_band = fn (string $background, string $inner): string => bgl_block('bgl/section', ['align' => 'full', 'background' => $background], $inner);
$bgl_start = [
    ['IEP meetings', 'I have an IEP meeting coming up.', 'Tips on having a successful IEP meeting.', 'tips-on-having-a-successful-iep-meeting', 'chat'],
    ['Extended school year', 'Does my child need services over the summer?', 'Understanding your right to extended school year (ESY) services.', 'understanding-your-right-to-esy', 'calendar'],
    ['Section 504', 'What does Section 504 do for my child?', 'Child Find under Section 504 of the Rehabilitation Act.', 'child-find-under-section-504-of-the-rehabilitation-act', 'document'],
    ['School discipline', 'My child gets special education and was disciplined.', 'Discipline of special education students.', 'discipline-of-special-education-students', 'shield'],
    ['Bullying', 'My child with a disability is being bullied.', 'What parents can do to protect their child with a disability.', 'bullying-in-schools-what-parents-can-do-to-protect-their-child-with-a-disability', 'heart'],
    ['Behavior support', 'The school wants to look at my child’s behavior.', 'Functional behavior assessments.', 'functional-behavior-assessments', 'person'],
];
$bgl_start_cards = '';

foreach ($bgl_start as [$label, $question, $text, $slug, $icon]) {
    if ($bgl_post_path($slug) !== '') {
        $bgl_start_cards .= bgl_block('bgl/card', ['label' => $label, 'title' => $question, 'text' => $text, 'linkText' => 'Read the guide', 'url' => $bgl_post_path($slug), 'icon' => $icon]);
    }
}

$bgl_official = [
    ['Federal law', 'IDEA: Parents and Families', 'The U.S. Department of Education’s hub for the Individuals with Disabilities Education Act, with a page for parents and families.', 'https://sites.ed.gov/idea/parents-families/', 'book'],
    ['Pennsylvania', 'State complaints and dispute resolution', 'How Pennsylvania handles special education state complaints, due process and mediation.', 'https://www.pa.gov/agencies/education/programs-and-services/instruction/elementary-and-secondary-education/special-education/state-complaints-and-dispute-resolution', 'document'],
    ['Pennsylvania', 'Special education regulations and policies', 'The Pennsylvania Department of Education’s special education regulations and policies.', 'https://www.pa.gov/agencies/education/programs-and-services/instruction/elementary-and-secondary-education/special-education/regulations-and-policies', 'signpost'],
    ['Pennsylvania', 'Special Education ConsultLine', 'A Pennsylvania Department of Education line for parents and advocates with questions about a child’s special education program.', 'https://www.pa.gov/services/education/call-the-special-education-in-pa-consultline', 'phone'],
];
$bgl_official_cards = '';

foreach ($bgl_official as [$label, $title, $text, $url, $icon]) {
    $bgl_official_cards .= bgl_block('bgl/card', ['label' => $label, 'title' => $title, 'text' => $text, 'linkText' => 'Visit the official site', 'url' => $url, 'icon' => $icon]);
}

$bgl_resources = $bgl_page(
    'resources',
    $bgl_band('white', bgl_heading('Start with your question') . bgl_paragraph('Start here if you are trying to understand your child’s rights at school. These are plain-language guides for Pennsylvania families. They are general information, not legal advice for your situation.') . bgl_block('bgl/cards', [], $bgl_start_cards))
    . $bgl_band('tint', bgl_heading('Browse by topic') . bgl_paragraph('Every article is filed under a topic. Pick the one closest to what you are dealing with.') . bgl_block('bgl/topics'))
    . $bgl_band(
        'white',
        bgl_media_text(
            'jessica-ruscello-196422-unsplash.jpg',
            'Books lined up on a shelf',
            bgl_heading('Special education terms, in plain language')
        . bgl_paragraph('Schools use a lot of short names. Here is what the common ones mean. Each is a general explanation; your own case may turn on details.')
        . bgl_faq('What is an IEP?', 'An Individualized Education Program is a written plan for a student with a disability who receives special education. A team that includes the parents develops it. It sets out the student’s goals and the services the school will provide.')
        . bgl_faq('What is a 504 plan?', 'A 504 plan is a written plan under Section 504 of the Rehabilitation Act. It lists accommodations that give a student with a disability equal access at school. It is separate from an IEP.')
        . bgl_faq('What is IDEA?', 'The Individuals with Disabilities Education Act is the federal law that guarantees eligible children with disabilities a free appropriate public education. It also sets out parents’ rights.')
        . bgl_faq('What is FAPE?', 'FAPE means free appropriate public education. It is the education public schools must provide, at no cost to the family, to eligible students with disabilities.')
        . bgl_faq('What is Child Find?', 'Child Find is a school district’s duty to identify children in its area who may have a disability and need special education services.')
        . bgl_faq('What is extended school year (ESY)?', 'Extended school year services are special education services provided beyond the regular school year, such as in the summer, when a child’s IEP team decides they are needed.')
        . bgl_faq('What is a manifestation determination?', 'It is a meeting held when a student with an IEP faces a serious change in placement for discipline. The team decides whether the behavior was caused by, or directly related to, the student’s disability.')
        . bgl_faq('What is due process?', 'Due process is a formal way to resolve a special education disagreement with a school. In Pennsylvania, the Office for Dispute Resolution manages due process and mediation. <a href="https://www.pa.gov/agencies/education/programs-and-services/instruction/elementary-and-secondary-education/special-education/state-complaints-and-dispute-resolution">Read how Pennsylvania handles it</a>.'),
            'left',
            34
        )
    )
    . $bgl_band('tint', bgl_heading('Official sources') . bgl_paragraph('When you want the law or the state’s own process in its own words, start with these. They are run by government agencies, not by the firm.') . bgl_block('bgl/cards', [], $bgl_official_cards))
    . $bgl_band('white', bgl_heading('Newest articles') . bgl_block('bgl/latest-posts', ['count' => 6]))
    . bgl_block('bgl/panel', [], bgl_heading('Talk to us. The first consultation is free.') . bgl_paragraph('School matter? Call Wyomissing at <a href="tel:+16107505565">(610) 750-5565</a>. Estate planning? Call Lansdale at <a href="tel:+12672173810">(267) 217-3810</a>.') . bgl_button('Free consultation', '/contact/')),
    ['post_title' => 'Resources for Pennsylvania families', 'post_excerpt' => 'Plain-language guides, a glossary of special education terms and links to official sources for Pennsylvania families dealing with school law.'],
    ! in_array('resources', $args, true)
);

// The Resources header photo: children writing at a desk, shown beside the title.
if ($bgl_writing = bgl_media('santi-vedri-707620-unsplash.jpg', 'Two children writing at a school desk')) {
    set_post_thumbnail($bgl_resources, $bgl_writing);
}

// The News page: its blocks show under the article list. Plain words about what the articles are, where to start, and what they are not.
$bgl_talk = bgl_block('bgl/panel', [], bgl_heading('Talk to us. The first consultation is free.') . bgl_paragraph('School matter? Call Wyomissing at <a href="tel:+16107505565">(610) 750-5565</a>. Estate planning? Call Lansdale at <a href="tel:+12672173810">(267) 217-3810</a>.') . bgl_button('Free consultation', '/contact/'));
$bgl_news = $bgl_page(
    'news',
    $bgl_band(
        'white',
        bgl_heading('How to use these articles')
        . bgl_paragraph('These articles explain special education and school law for Pennsylvania families in plain words. Each one covers a single question, such as how to prepare for an IEP meeting, what extended school year services are, or what to ask before you sign a settlement agreement.')
        . bgl_list([
            '<strong>Pick a topic</strong> above to see only the articles on it. The page does not reload.',
            '<strong>Check the date.</strong> Each article shows when it was published. Laws and school practices change, so ask us whether an older article still applies to your child.',
            '<strong>Use them to prepare.</strong> Read the article closest to your situation, write down your questions, and bring any school letters or plans to a consultation.',
        ])
    )
    . $bgl_band('tint', bgl_heading('Start with your question') . bgl_paragraph('Not sure where to begin? These guides answer the questions families ask most.') . bgl_block('bgl/cards', [], $bgl_start_cards))
    . $bgl_band('white', bgl_heading('Browse by topic') . bgl_paragraph('Every article is filed under a topic. Open a topic to read everything we have on it.') . bgl_block('bgl/topics'))
    . $bgl_band(
        'tint',
        bgl_heading('Questions about these articles')
        . bgl_faq('Is this legal advice?', 'No. These articles are general information for Pennsylvania families. Every child’s situation is different, so the right step for your family may not match what an article describes. A consultation with the firm is the way to get advice about your own case.')
        . bgl_faq('Who writes the articles?', 'The firm publishes them. Each article carries its publication date so you can tell how current it is.')
        . bgl_faq('What if my situation is not covered?', 'Call or send a message. The first consultation is free, and we will tell you plainly whether we can help.')
        . bgl_faq('Where can I find the official rules?', 'The <a href="/resources/">Resources page</a> lists official federal and Pennsylvania sources, plus a plain-language glossary of common terms such as IEP, 504 plan and FAPE.')
    )
    . $bgl_talk,
    ['post_title' => 'News', 'post_excerpt' => 'Plain-English articles for Pennsylvania parents on IEPs, Section 504, discipline, bullying and school rights. Filter by topic.'],
    ! in_array('news', $args, true)
);
update_post_meta($bgl_news, 'rank_math_title', 'Special Education News and Guides for Pennsylvania Parents');
update_post_meta($bgl_news, 'rank_math_description', 'Plain-English articles for Pennsylvania parents on IEPs, Section 504, school discipline, bullying and your child’s rights at school. Filter by topic.');
update_post_meta($bgl_news, '_bgl_seo_title', 'Special Education News and Guides for Pennsylvania Parents');
update_post_meta($bgl_news, '_bgl_seo_description', 'Plain-English articles for Pennsylvania parents on IEPs, Section 504, school discipline, bullying and your child’s rights at school. Filter by topic.');
// The home page layout lives in tools/home-content.html. The testimonial there is a placeholder: the client's words come from the export.
$bgl_home_file = __DIR__ . '/home-content.html';
$bgl_home_content = is_readable($bgl_home_file) ? (string) file_get_contents($bgl_home_file) : '';
// A band with a photo beside a plain invitation, built here because it needs the photo's address.
$bgl_home_content = str_replace('<!-- bgl:conversation -->', bgl_block(
    'bgl/section',
    ['align' => 'full', 'background' => 'white'],
    bgl_media_text(
        'santi-vedri-707620-unsplash.jpg',
        'Two children writing at a school desk',
        bgl_heading('Start with a free conversation')
        . bgl_paragraph('The first consultation and the record review are free. We meet in person at our Wyomissing office, or by phone.')
        . bgl_paragraph('You do not need the right legal words. Start with a call and we take it from there.')
        . bgl_button('Request a free consultation', '/contact/'),
        'right',
        44
    )
), $bgl_home_content);
// {{media:file.jpg|alt text}} in the layout becomes the attachment ID of that photo from the export.
$bgl_home_content = (string) preg_replace_callback('/\{\{media:([^|}]+)\|([^}]*)\}\}/', fn (array $found): string => (string) bgl_media($found[1], $found[2]), $bgl_home_content);
$bgl_home = $bgl_page('home', $bgl_home_content !== '' ? $bgl_home_content : bgl_block('bgl/hero', [], bgl_block('bgl/doors', [], '')) . bgl_block('bgl/section', ['align' => 'full'], bgl_heading('Practice Areas') . bgl_block('bgl/cards', [], $bgl_card_blocks)), [], ! in_array('home', $args, true));

update_option('show_on_front', 'page');
update_option('page_on_front', $bgl_home);
update_option('page_for_posts', $bgl_news);

// The testimonial on the home page: put in the client's words, exactly as published.
if (! empty($bgl['testimonials'][0]['quote'])) {
    $home = get_post($bgl_home);
    $blocks = parse_blocks($home->post_content);
    $fill = function (array &$list) use (&$fill, $bgl): bool {
        $changed = false;

        foreach ($list as &$block) {
            if ($block['blockName'] === 'bgl/testimonial' && str_starts_with((string) ($block['attrs']['quote'] ?? '['), '[')) {
                $block['attrs']['quote'] = $bgl['testimonials'][0]['quote'];
                $block['attrs']['name'] = $bgl['testimonials'][0]['name'];
                $changed = true;
            }

            if (! empty($block['innerBlocks'])) {
                $changed = $fill($block['innerBlocks']) || $changed;
            }
        }

        return $changed;
    };

    if ($fill($blocks)) {
        wp_update_post(wp_slash(['ID' => $bgl_home, 'post_content' => serialize_blocks($blocks)]));
    }
}

/* ---------- Logo and site icon ---------- */
if (! get_theme_mod('custom_logo') && ($logo = bgl_media($bgl['site']['logo'], $bgl['site']['name']))) {
    set_theme_mod('custom_logo', $logo);
}

if (! get_option('site_icon') && ($icon = bgl_media('cropped-FaviconLogo.png'))) {
    update_option('site_icon', $icon);
}

/* ---------- Menus ---------- */
$bgl_menu = function (string $name, array $items): int {
    $menu = wp_get_nav_menu_object($name);

    if ($menu) {
        return (int) $menu->term_id; // already set up: leave the editor's version alone
    }

    $menu_id = wp_create_nav_menu($name);

    foreach ($items as $item) {
        // An item is a page ID, [page ID, short label, [child items]] or [label, path] for a custom link.
        $page_item = is_int($item) ? [$item, ''] : (is_int($item[0]) ? $item : null);
        $item_id = wp_update_nav_menu_item($menu_id, 0, $page_item !== null
            ? array_filter(['menu-item-object-id' => $page_item[0], 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-title' => $page_item[1]])
            : ['menu-item-title' => $item[0], 'menu-item-url' => home_url($item[1]), 'menu-item-type' => 'custom', 'menu-item-status' => 'publish']);

        // WordPress drops a custom label that equals the page title, and the item then follows the page title if the page is
        // renamed. Saving the label on the menu item itself keeps the navigation short whatever the page is called.
        if ($page_item !== null && ($page_item[1] ?? '') !== '' && $item_id) {
            wp_update_post(['ID' => (int) $item_id, 'post_title' => $page_item[1]]);
        }

        foreach ($page_item[2] ?? [] as $child) {
            $child_id = wp_update_nav_menu_item($menu_id, 0, array_filter(['menu-item-object-id' => $child[0], 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-title' => $child[1], 'menu-item-parent-id' => (int) $item_id]));

            if ($child_id && ($child[1] ?? '') !== '') {
                wp_update_post(['ID' => (int) $child_id, 'post_title' => $child[1]]);
            }
        }
    }

    return (int) $menu_id;
};

$bgl_short = ['special-education' => 'Special education', 'discipline' => 'School discipline', 'bullying' => 'School bullying', 'truancy' => 'Truancy', 'advocacy' => 'IEP and 504 advocacy', 'juvenile-justice' => 'Juvenile justice'];
$bgl_area_items = [];

foreach ($bgl_cards as $card) {
    $slug = basename(untrailingslashit($card['url']));

    if (! empty($bgl_ids[$slug])) {
        $bgl_area_items[] = [$bgl_ids[$slug], $bgl_short[$slug] ?? $card['title']];
    }
}

if (! empty($bgl_ids['estate-planning'])) {
    $bgl_area_items[] = [$bgl_ids['estate-planning'], 'Estate planning'];
}

$bgl_main = $bgl_menu('Main menu', [[$bgl_practice, 'Practice Areas', $bgl_area_items], ['Attorneys', '/attorneys/'], [$bgl_about, 'About'], [$bgl_resources, 'Resources'], [$bgl_news, 'News'], [$bgl_contact, 'Contact']]);
$bgl_areas = $bgl_menu('Practice areas', $bgl_area_items);
$bgl_firm = $bgl_menu('The firm', [[$bgl_about, 'About'], ['Attorneys', '/attorneys/'], [$bgl_resources, 'Resources'], [$bgl_news, 'News'], [$bgl_contact, 'Contact'], $bgl_ids['privacy-policy']]);

/* ---------- Widgets (header, sidebar, footer). Done once; after that the Widgets screen owns them. ---------- */
if (! get_option('bgl_import_widgets') || in_array('widgets', $args, true)) {
    $blocks = (array) get_option('widget_block', []);
    $menus = (array) get_option('widget_nav_menu', []);
    $areas = (array) get_option('sidebars_widgets', []);
    $next = max(array_merge([1], array_filter(array_keys($blocks), 'is_int'))) + 1;
    $next_menu = max(array_merge([1], array_filter(array_keys($menus), 'is_int'))) + 1;
    $block_widget = function (string $content) use (&$blocks, &$next): string {
        $blocks[$next] = ['content' => $content];

        return 'block-' . $next++;
    };
    $menu_widget = function (string $title, int $menu) use (&$menus, &$next_menu): string {
        $menus[$next_menu] = ['title' => $title, 'nav_menu' => $menu];

        return 'nav_menu-' . $next_menu++;
    };
    $talk = bgl_block('bgl/panel', [], bgl_heading('Talk to us. The first consultation is free.') . bgl_paragraph('School matter? Call Wyomissing at <a href="tel:+16107505565">(610) 750-5565</a>. Estate planning? Call Lansdale at <a href="tel:+12672173810">(267) 217-3810</a>.') . bgl_button('Free consultation', '/contact/'));

    // Starter widgets WordPress adds to a new site (search, recent comments, archives) are set aside, not deleted.
    $areas['wp_inactive_widgets'] = array_merge($areas['wp_inactive_widgets'] ?? [], $areas['sidebar-primary'] ?? []);
    // The firm's motto, kept from the current header, then one phone line per service.
    $motto = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>“A Child Miseducated is a Child Lost”</p>\n<!-- /wp:paragraph --><cite>John F. Kennedy</cite></blockquote>\n<!-- /wp:quote -->\n";
    // Firm profiles only (the LinkedIn address in the brief is a personal profile). Used in the top bar and the footer.
    $bgl_social = '<!-- wp:social-links {"openInNewTab":true,"className":"is-style-logos-only"} -->
<ul class="wp-block-social-links is-style-logos-only"><!-- wp:social-link {"url":"https://www.facebook.com/BradleyGoldsmithLaw/","service":"facebook","label":"Bradley Goldsmith Law on Facebook"} /--><!-- wp:social-link {"url":"https://www.instagram.com/bradley_goldsmith_law/","service":"instagram","label":"Bradley Goldsmith Law on Instagram"} /--></ul>
<!-- /wp:social-links -->
';
    $areas['header-utility'] = [
        $block_widget($motto),
        $block_widget(bgl_paragraph('Special Education <a href="tel:+16107505565">(610) 750-5565</a>')),
        $block_widget(bgl_paragraph('Estate Planning <a href="tel:+12672173810">(267) 217-3810</a>')),
        $block_widget($bgl_social),
    ];
    // Keep the header menu the editor chose, unless it points at a menu that no longer exists.
    $nav_alive = false;

    foreach ((array) ($areas['header-navigation'] ?? []) as $widget) {
        if (! preg_match('/^nav_menu-(\d+)$/', (string) $widget, $found) || wp_get_nav_menu_object((int) ($menus[(int) $found[1]]['nav_menu'] ?? 0))) {
            $nav_alive = true;
        }
    }

    $areas['header-navigation'] = $nav_alive ? $areas['header-navigation'] : [$menu_widget('', $bgl_main)];
    $areas['header-cta'] = [$block_widget(bgl_button('Free consultation', '/contact/'))];
    $areas['sidebar-primary'] = [$block_widget(bgl_block('bgl/toc')), $block_widget(bgl_block('bgl/attorney-list')), $block_widget(bgl_heading('Visit us') . bgl_block('bgl/locations')), $block_widget($talk)];
    // Footer "About Us": the same words as the current site's footer.
    $areas['footer-1'] = [$block_widget(
        bgl_heading('About Us')
        . '<!-- wp:paragraph {"className":"footer-brand"} -->
<p class="footer-brand">Bradley Goldsmith Law, LLC</p>
<!-- /wp:paragraph -->
'
        . bgl_paragraph('Bradley Goldsmith Law, LLC specializes in educational services for children. The firm provides outstanding legal assistance and advocacy to families with educationally related needs in Pennsylvania.')
        // Firm profiles only. The LinkedIn address in the brief is a personal profile, so it is left out.
        . $bgl_social
        . bgl_paragraph('<a href="mailto:info@bradleygoldsmithlaw.com">info@bradleygoldsmithlaw.com</a>')
        . bgl_button('Free consultation', '/contact/')
    )];
    $areas['footer-2'] = [$menu_widget('Practice areas', $bgl_areas)];
    $areas['footer-3'] = [$menu_widget('The firm', $bgl_firm)];
    // Locations: each office is labelled with the service it handles.
    $areas['footer-4'] = [$block_widget(bgl_heading('Locations') . bgl_block('bgl/locations'))];
    $areas['footer-legal'] = [$block_widget(bgl_block('bgl/copyright')), $block_widget(bgl_paragraph('<a href="/privacy-policy/">Privacy Policy</a>')), $block_widget(bgl_paragraph('<a href="/accessibility/">Accessibility Statement</a>'))];

    // Drop widgets from an earlier run that no area uses any more.
    $used = array_merge(...array_values(array_filter($areas, 'is_array')));

    foreach (array_keys($blocks) as $number) {
        if (is_int($number) && ! in_array('block-' . $number, $used, true)) {
            unset($blocks[$number]);
        }
    }

    foreach (array_keys($menus) as $number) {
        if (is_int($number) && ! in_array('nav_menu-' . $number, $used, true)) {
            unset($menus[$number]);
        }
    }

    update_option('widget_block', $blocks);
    update_option('widget_nav_menu', $menus);
    update_option('sidebars_widgets', $areas);
    update_option('bgl_import_widgets', 1, false);
}

/* ---------- Theme settings: form page and the call bar ---------- */
$bgl_settings = \App\settings();
$bgl_settings['consult_page'] = $bgl_settings['consult_page'] ?: $bgl_contact;

if ($bgl_settings['call_1_phone'] === '' && $bgl_settings['call_2_phone'] === '') {
    $bgl_settings = ['call_1_label' => 'Wyomissing', 'call_1_phone' => '(610) 750-5565', 'call_2_label' => 'Lansdale', 'call_2_phone' => '(267) 217-3810'] + $bgl_settings;
}

update_option('bgl_settings', \App\sanitize_settings($bgl_settings));

/* ---------- Optional clean-up: sample content and earlier placeholders go to the trash (recoverable) ---------- */
if ($bgl_clean) {
    $leftovers = get_posts([
        'post_type' => ['post', 'page'],
        'post_status' => ['publish', 'draft'],
        'numberposts' => -1,
        'fields' => 'ids',
        'meta_query' => [['key' => '_bgl_imported', 'compare' => 'NOT EXISTS']], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
    ]);

    foreach ($leftovers as $leftover) {
        if (! in_array((int) $leftover, [$bgl_home, $bgl_news, $bgl_contact], true) && ! get_post_meta($leftover, '_bgl_source', true)) {
            wp_trash_post($leftover);
            WP_CLI::log('Moved to trash: ' . get_the_title($leftover));
        }
    }
}

flush_rewrite_rules();
WP_CLI::success(sprintf('%d articles, %d pages, %d attorneys imported.', $bgl_count['posts'], $bgl_count['pages'], $bgl_count['attorneys']));
