<?php

/**
 * Permanent redirects for addresses that changed.
 *
 * The live site's practice page addresses were renamed to keyword-forward ones. The old
 * addresses are already indexed and linked, so each one answers with a 301 to the new page.
 * Add a line here in the same change as any other URL change.
 */

namespace App;

/** Old practice page slug => new slug, under /practice-areas/. The importer reads this list too. */
const PRACTICE_SLUGS = [
    'special-education' => 'special-education-attorney',
    'discipline' => 'school-discipline-attorney',
    'bullying' => 'school-bullying-attorney',
    'truancy' => 'truancy-attorney',
    'juvenile-justice' => 'juvenile-justice-attorney',
    'advocacy' => 'iep-504-meeting-advocacy',
];

/**
 * Every old path (relative to the site, lower case, trailing slash) and where it now lives.
 *
 * @return array<string, string>
 */
function redirect_map(): array
{
    $map = [
        // The old pandemic page is a draft; its address goes to the About page (see docs/project-brief.md).
        '/about/covid-19/' => '/about/',
    ];

    foreach (PRACTICE_SLUGS as $old => $new) {
        $map["/practice-areas/{$old}/"] = "/practice-areas/{$new}/";
    }

    return $map;
}

/**
 * Send a changed address to its new home with a 301.
 *
 * @link https://developer.wordpress.org/reference/hooks/template_redirect/
 */
add_action('template_redirect', function (): void {
    $request = wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''));
    $base = trailingslashit((string) (wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/'));
    $path = strtolower(trailingslashit('/' . ltrim(substr(rawurldecode((string) ($request['path'] ?? '')), strlen($base) - 1), '/')));
    $target = redirect_map()[$path] ?? null;

    if ($target === null) {
        return;
    }

    $query = isset($request['query']) ? '?' . $request['query'] : '';

    wp_safe_redirect(home_url($target) . $query, 301);
    exit;
}, 0);
