<?php

namespace App\View\Composers;

use Roots\Acorn\View\Composer;

/**
 * Title, intro line and breadcrumb trail for page headers.
 * Keeps this logic out of the Blade templates.
 */
class Band extends Composer
{
    /**
     * List of views served by this composer.
     *
     * @var array
     */
    protected static $views = [
        'partials.page-band',
        'partials.content-single',
        'partials.content-single-*',
    ];

    /**
     * Data passed to the view.
     *
     * @return array<string, mixed>
     */
    public function with(): array
    {
        return [
            'bandTitle' => $this->title(),
            'bandLead' => $this->lead(),
            'crumbs' => $this->crumbs(),
        ];
    }

    /**
     * Heading for the current view. May contain HTML from WordPress, already escaped.
     */
    protected function title(): string
    {
        if (is_home()) {
            $blog = (int) get_option('page_for_posts');

            return $blog ? get_the_title($blog) : __('Blog', 'sage');
        }

        if (is_post_type_archive()) {
            return post_type_archive_title('', false);
        }

        if (is_category() || is_tag() || is_tax()) {
            return single_term_title('', false);
        }

        if (is_search()) {
            /* translators: %s is the search query. */
            return sprintf(__('Search results for %s', 'sage'), esc_html(get_search_query()));
        }

        if (is_404()) {
            return __('Page not found', 'sage');
        }

        return get_the_title();
    }

    /**
     * Short intro under the heading: the excerpt of a page, or a term description.
     */
    protected function lead(): string
    {
        if (is_home()) {
            $blog = (int) get_option('page_for_posts');

            return $blog && has_excerpt($blog) ? get_the_excerpt($blog) : '';
        }

        if (is_category() || is_tag() || is_tax()) {
            return term_description();
        }

        if (is_singular() && has_excerpt()) {
            return get_the_excerpt();
        }

        return '';
    }

    /**
     * Breadcrumb trail as [label, url] pairs. The last item has no URL: it is the current page.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    protected function crumbs(): array
    {
        $crumbs = [[__('Home', 'sage'), home_url('/')]];
        $blog = (int) get_option('page_for_posts');
        $blogCrumb = [$blog ? wp_strip_all_tags(get_the_title($blog)) : __('Blog', 'sage'), $blog ? (string) get_permalink($blog) : home_url('/')];

        if (is_page()) {
            foreach (array_reverse(get_post_ancestors(get_the_ID())) as $ancestor) {
                $crumbs[] = [wp_strip_all_tags(get_the_title($ancestor)), (string) get_permalink($ancestor)];
            }
        } elseif (is_singular('attorney')) {
            $crumbs[] = [__('Attorneys', 'sage'), (string) get_post_type_archive_link('attorney')];
        } elseif (is_singular('post')) {
            $crumbs[] = $blogCrumb;
        } elseif (is_category() || is_tag()) {
            $crumbs[] = $blogCrumb;
        }

        if (! is_front_page()) {
            $crumbs[] = [wp_strip_all_tags($this->title()), ''];
        }

        return $crumbs;
    }
}
