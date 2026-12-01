@extends('layouts.app')

{{-- Blog, category, tag and search listings. --}}
@section('content')
  @include('partials.page-band')

  <div class="site-container listing">
    @if (is_home() || is_category())
      <nav class="category-nav" aria-label="{{ __('Categories', 'sage') }}">
        <ul>
          @foreach (\App\category_chips() as $chip)
            <li><a href="{!! esc_url($chip['url']) !!}" @if ($chip['current']) aria-current="true" @endif>{{ $chip['label'] }}</a></li>
          @endforeach
        </ul>
      </nav>
    @endif

    @if (! have_posts())
      <p>{{ __('Nothing here yet. Try a different search.', 'sage') }}</p>
      {!! get_search_form(false) !!}
    @endif

    <div class="post-grid">
      @php($first = ! is_paged())
      @while (have_posts())
        @php(the_post())
        @include('partials.content', ['featured' => $first])
        @php($first = false)
      @endwhile
    </div>

    {!! get_the_posts_pagination(['mid_size' => 1, 'prev_text' => __('Newer articles', 'sage'), 'next_text' => __('Older articles', 'sage')]) !!}
  </div>
@endsection
