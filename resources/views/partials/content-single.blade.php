{{-- Single article. Title, author, dates and body all come from the post. --}}
@php
  $categories = get_the_category();
  $category = $categories[0] ?? null;
  $authorBio = get_the_author_meta('description');
  $modified = get_the_modified_date('c');
@endphp

<article @php(post_class('article h-entry'))>
  <header class="article__header">
    <div class="site-container article__header-inner">
      @include('partials.breadcrumbs')
      @if ($category)
        <a class="bgl-pill bgl-pill--gold" href="{!! esc_url(get_category_link($category)) !!}">{{ $category->name }}</a>
      @endif
      <h1 class="article__title p-name">{!! $bandTitle !!}</h1>
      <div class="article__byline">
        {!! get_avatar(get_the_author_meta('ID'), 52, '', '', ['class' => 'article__avatar']) !!}
        <span>
          {{ __('By', 'sage') }} <span class="p-author">{{ get_the_author() }}</span>
          <span class="article__dates">
            <time class="dt-published" datetime="{{ get_post_time('c', true) }}">{{ get_the_date() }}</time>
            @if (get_the_modified_date('Ymd') !== get_the_date('Ymd'))
              · {{ __('Updated', 'sage') }} <time class="dt-updated" datetime="{{ $modified }}">{{ get_the_modified_date() }}</time>
            @endif
          </span>
        </span>
      </div>
    </div>
  </header>

  <div class="site-container with-sidebar">
    <div class="entry-content entry-content--article e-content">
      @php(the_content())
    </div>
    @if (is_active_sidebar('sidebar-primary'))
      <aside class="sidebar" aria-label="{{ __('Sidebar', 'sage') }}">
        @include('sections.sidebar')
      </aside>
    @endif
  </div>

  <footer class="site-container article__footer">
    @if ($authorBio)
      <section class="author-box" aria-label="{{ __('About the author', 'sage') }}">
        {!! get_avatar(get_the_author_meta('ID'), 96, '', '', ['class' => 'author-box__avatar']) !!}
        <div>
          {{-- translators: %s is the author's name. --}}
          <h2 class="author-box__name">{{ sprintf(__('About %s', 'sage'), get_the_author()) }}</h2>
          <p>{!! wp_kses_post($authorBio) !!}</p>
        </div>
      </section>
    @endif

    <nav class="post-nav" aria-label="{{ __('More articles', 'sage') }}">
      {!! get_previous_post_link('<div class="post-nav__item"><span>' . esc_html__('Previous article', 'sage') . '</span>%link</div>') !!}
      {!! get_next_post_link('<div class="post-nav__item post-nav__item--next"><span>' . esc_html__('Next article', 'sage') . '</span>%link</div>') !!}
    </nav>
  </footer>
</article>
