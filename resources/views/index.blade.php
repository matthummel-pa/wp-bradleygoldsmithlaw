@extends('layouts.app')

{{-- Blog, category, tag and search listings. The News index shows every article and filters by topic on the same page. --}}
@section('content')
  @include('partials.page-band')

  @php($isNews = is_home() && ! is_front_page())

  <div class="site-container listing">
    @if (! have_posts())
      <p>{{ __('Nothing here yet. Try a different search.', 'sage') }}</p>
      {!! get_search_form(false) !!}
    @endif

    @if ($isNews && have_posts())
      {{-- Without JavaScript these are plain links to each topic's own page. With it they filter this page. --}}
      <div class="news-filter" data-news-filter>
        <nav class="category-nav" aria-labelledby="category-nav-title">
          <h2 class="category-nav__title" id="category-nav-title">{{ __('Browse by topic', 'sage') }}</h2>
          <ul>
            @foreach (\App\category_chips() as $chip)
              <li>
                <a href="{!! esc_url($chip['url']) !!}" data-filter="{{ $chip['slug'] }}" @if ($chip['slug'] === 'all') aria-current="true" @endif>
                  {{ $chip['label'] }} <span class="category-nav__count">{{ $chip['count'] }}</span>
                </a>
              </li>
            @endforeach
          </ul>
        </nav>

        <div class="news-filter__search" hidden>
          <label for="news-search">{{ __('Search these articles', 'sage') }}</label>
          <input type="search" id="news-search" autocomplete="off" placeholder="{{ esc_attr__('For example: IEP, bullying, summer', 'sage') }}">
        </div>

        <p class="news-filter__status" role="status" aria-live="polite" data-filter-status></p>
      </div>

      <div class="post-grid post-grid--news" data-news-grid>
        @while (have_posts())
          @php(the_post())
          @include('partials.content', ['featured' => $loop->first && has_post_thumbnail()])
        @endwhile
      </div>

      <p class="news-empty" data-filter-empty hidden>
        {{ __('No articles match that. Try another topic, or clear the search.', 'sage') }}
        <a href="#" data-filter-reset>{{ __('Show all articles', 'sage') }}</a>
      </p>
    @elseif (have_posts())
      @if (! is_paged() && ! is_search())
        @php(the_post())
        @include('partials.content', ['featured' => true])
      @endif

      @if (is_category())
        <nav class="category-nav" aria-labelledby="category-nav-title">
          <h2 class="category-nav__title" id="category-nav-title">{{ __('Browse by topic', 'sage') }}</h2>
          <ul>
            @foreach (\App\category_chips() as $chip)
              <li>
                <a href="{!! esc_url($chip['url']) !!}" @if ($chip['current']) aria-current="true" @endif>
                  {{ $chip['label'] }} <span class="category-nav__count">{{ $chip['count'] }}</span>
                </a>
              </li>
            @endforeach
          </ul>
        </nav>
      @endif

      <div class="post-grid">
        @while (have_posts())
          @php(the_post())
          @include('partials.content', ['featured' => false])
        @endwhile
      </div>

      {!! get_the_posts_pagination(['mid_size' => 1, 'prev_text' => __('Newer articles', 'sage'), 'next_text' => __('Older articles', 'sage')]) !!}
    @endif
  </div>

  {{-- The News page's own blocks (guides, topics, questions, call to action) come from the editor. --}}
  @if ($isNews && ($blogId = (int) get_option('page_for_posts')))
    <div class="entry-content">
      {!! apply_filters('the_content', (string) get_post_field('post_content', $blogId)) !!}
    </div>
  @endif
@endsection
