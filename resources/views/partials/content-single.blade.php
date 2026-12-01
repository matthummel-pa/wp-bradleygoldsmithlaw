{{-- Single article. Title, author, dates and body all come from the post. --}}
@php
  $categories = get_the_category();
  $category = $categories[0] ?? null;
  $authorBio = get_the_author_meta('description');
  $modified = get_the_modified_date('c');
  // Articles without an assigned author are published by the firm.
  $hasAuthor = (int) get_the_author_meta('ID') > 0;
  $authorName = $hasAuthor ? get_the_author() : get_bloginfo('name');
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
        @if ($hasAuthor)
          {!! get_avatar(get_the_author_meta('ID'), 52, '', '', ['class' => 'article__avatar']) !!}
        @endif
        <span>
          {{ __('By', 'sage') }} <span class="p-author">{{ $authorName }}</span>
          <span class="article__dates">
            <time class="dt-published" datetime="{{ get_post_time('c', true) }}">{{ get_the_date() }}</time>
            @if (get_the_modified_date('Ymd') !== get_the_date('Ymd'))
              · {{ __('Updated', 'sage') }} <time class="dt-updated" datetime="{{ $modified }}">{{ get_the_modified_date() }}</time>
            @endif
            {{-- translators: %d is the number of minutes to read an article. --}}
            · {{ sprintf(__('%d min read', 'sage'), \App\reading_time()) }}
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
    @include('partials.article-cta')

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

    @php($related = \App\related_posts(get_the_ID(), 3))
    @if ($related)
      <section class="related-posts" aria-labelledby="related-posts-title">
        <h2 id="related-posts-title">{{ __('Related articles', 'sage') }}</h2>
        <div class="post-grid">
          @foreach ($related as $item)
            <article class="post-card">
              @if ($item['category'])
                <span class="bgl-pill">{{ $item['category'] }}</span>
              @endif
              <h3 class="post-card__title"><a href="{!! esc_url($item['url']) !!}">{!! $item['title'] !!}</a></h3>
              @if ($item['excerpt'])
                <div class="post-card__excerpt"><p>{{ $item['excerpt'] }}</p></div>
              @endif
              <a class="post-card__more" href="{!! esc_url($item['url']) !!}">
                {{ __('Read the full article', 'sage') }}<span class="sr-only">: {!! wp_strip_all_tags($item['title']) !!}</span>
                {!! \App\icon('arrow') !!}
              </a>
            </article>
          @endforeach
        </div>
      </section>
    @endif

    <nav class="post-nav" aria-label="{{ __('More articles', 'sage') }}">
      {!! get_previous_post_link('<div class="post-nav__item"><span>' . esc_html__('Previous article', 'sage') . '</span>%link</div>') !!}
      {!! get_next_post_link('<div class="post-nav__item post-nav__item--next"><span>' . esc_html__('Next article', 'sage') . '</span>%link</div>') !!}
    </nav>
  </footer>
</article>
