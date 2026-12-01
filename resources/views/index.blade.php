@extends('layouts.app')

{{-- Blog, category, tag and search listings. The newest article leads, the topic pills sit under it, then the rest in a grid. --}}
@section('content')
  @include('partials.page-band')

  <div class="site-container listing">
    @if (! have_posts())
      <p>{{ __('Nothing here yet. Try a different search.', 'sage') }}</p>
      {!! get_search_form(false) !!}
    @endif

    {{-- The first article of the first page is featured, with the topic pills directly below it. --}}
    @if (have_posts() && ! is_paged() && ! is_search())
      @php(the_post())
      @include('partials.content', ['featured' => true])
    @endif

    @if (is_home() || is_category())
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

    @if (have_posts())
      <div class="post-grid">
        @while (have_posts())
          @php(the_post())
          @include('partials.content', ['featured' => false])
        @endwhile
      </div>
    @endif

    {!! get_the_posts_pagination(['mid_size' => 1, 'prev_text' => __('Newer articles', 'sage'), 'next_text' => __('Older articles', 'sage')]) !!}
  </div>
@endsection
