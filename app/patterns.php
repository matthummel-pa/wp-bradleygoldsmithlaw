<?php

/**
 * Block patterns for new practice pages.
 *
 * Editors insert these from the pattern picker, then replace every [CONFIRM] placeholder with
 * wording the firm has approved. Nothing here is published until someone inserts and edits it.
 */

namespace App;

/**
 * Wrap text in a core paragraph, heading or list item block.
 */
function pattern_block(string $type, string $text, int $level = 2): string
{
    return match ($type) {
        'h' => "<!-- wp:heading {\"level\":{$level}} -->\n<h{$level} class=\"wp-block-heading\">{$text}</h{$level}>\n<!-- /wp:heading -->\n",
        'p' => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->\n",
        default => '',
    };
}

/**
 * A list block from plain strings.
 *
 * @param  array<int, string>  $items  List entries.
 */
function pattern_list(array $items): string
{
    $out = "<!-- wp:list -->\n<ul class=\"wp-block-list\">";

    foreach ($items as $item) {
        $out .= "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->";
    }

    return $out . "</ul>\n<!-- /wp:list -->\n";
}

/**
 * A question in a Details block with a placeholder answer.
 */
function pattern_question(string $question): string
{
    return "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>{$question}</summary><!-- wp:paragraph -->\n<p>" . esc_html__('[CONFIRM: answer approved by an attorney]', 'sage') . "</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n";
}

/**
 * @link https://developer.wordpress.org/reference/functions/register_block_pattern/
 */
add_action('init', function (): void {
    register_block_pattern_category('bgl', ['label' => __('Bradley Goldsmith Law', 'sage')]);

    $confirm = esc_html__('[CONFIRM]', 'sage');
    $keyPoints = '<!-- wp:bgl/key-points -->' . "\n"
        . pattern_block('h', esc_html__('Key points', 'sage'))
        . pattern_list([
            esc_html__('[CONFIRM: the deadline or time limit parents most often miss]', 'sage'),
            esc_html__('[CONFIRM: what the firm handles on this topic]', 'sage'),
            esc_html__('The first consultation and record review are free.', 'sage'),
        ])
        . "<!-- /wp:bgl/key-points -->\n";
    $whoFor = pattern_block('h', esc_html__('Who this is for', 'sage'))
        . pattern_block('p', esc_html__('[CONFIRM: two plain sentences on the families this page helps, and the situations that bring them to us]', 'sage'));
    $bring = pattern_block('h', esc_html__('What to bring to your first call', 'sage'))
        . pattern_list([
            esc_html__('Your child’s current IEP or 504 plan, if there is one', 'sage'),
            esc_html__('Notices and letters from the school or district', 'sage'),
            esc_html__('Recent evaluations or reports', 'sage'),
            esc_html__('A short list of dates and what happened', 'sage'),
        ]);
    $faq = pattern_block('h', esc_html__('Common questions', 'sage'))
        . pattern_question(esc_html__('[CONFIRM: question parents ask first]', 'sage'))
        . pattern_question(esc_html__('[CONFIRM: second question]', 'sage'))
        . pattern_question(esc_html__('[CONFIRM: third question]', 'sage'));

    register_block_pattern('bgl/key-points', [
        'title' => __('Key points box', 'sage'),
        'description' => __('A short checklist near the top of a page.', 'sage'),
        'categories' => ['bgl'],
        'content' => $keyPoints,
    ]);

    register_block_pattern('bgl/practice-page', [
        'title' => __('Practice area page layout', 'sage'),
        'description' => __('Key points, who it is for, what we handle, how it works, what to bring, questions and a closing call to action. Replace every [CONFIRM] before publishing.', 'sage'),
        'categories' => ['bgl'],
        'content' => pattern_block('p', esc_html__('[CONFIRM: one or two sentences that answer the parent’s main question]', 'sage'))
            . $keyPoints
            . $whoFor
            . pattern_block('h', esc_html__('What we handle', 'sage'))
            . '<!-- wp:bgl/cards -->' . "\n"
            . '<!-- wp:bgl/card {"icon":"document","title":"' . $confirm . '"} /-->' . "\n"
            . '<!-- wp:bgl/card {"icon":"document","title":"' . $confirm . '"} /-->' . "\n"
            . '<!-- wp:bgl/card {"icon":"document","title":"' . $confirm . '"} /-->' . "\n"
            . "<!-- /wp:bgl/cards -->\n"
            . pattern_block('h', esc_html__('How it works', 'sage'))
            . '<!-- wp:bgl/steps -->' . "\n"
            . '<!-- wp:bgl/step {"title":"Tell us what is happening","text":"Call either office or send a short note. The first conversation is free.","icon":"phone"} /-->' . "\n"
            . '<!-- wp:bgl/step {"title":"We review your records","text":"Send the IEP, school letters, or evaluations you have. The record review is free.","icon":"document"} /-->' . "\n"
            . '<!-- wp:bgl/step {"title":"You get a clear next step","text":"We meet in person or by phone and explain your options. You decide what happens next.","icon":"signpost"} /-->' . "\n"
            . "<!-- /wp:bgl/steps -->\n"
            . $bring
            . $faq
            . pattern_block('h', esc_html__('Related articles', 'sage'))
            . '<!-- wp:bgl/latest-posts {"count":3} /-->' . "\n",
    ]);
});
