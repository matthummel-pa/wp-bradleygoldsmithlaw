{{-- Article card for the blog and archives. Pass $featured = true for the large first card. --}}
@php
  $categories = get_the_category();
  $category = $categories[0] ?? null;
@endphp

<article @php(post_class('post-card' . (! empty($featured) ? ' post-card--featured' : ''))) data-topics="{{ \App\topic_slugs() }}">
  {{-- Only the featured card shows a photo, and only when the article has one. The title beside it names the article. --}}
  @if (! empty($featured) && has_post_thumbnail())
    <div class="post-card__image">{!! get_the_post_thumbnail(null, 'large', ['alt' => '', 'loading' => 'eager']) !!}</div>
  @endif
  @if ($category)
    {{-- A real link to the topic, lifted above the card's clickable title area. --}}
    <a class="bgl-pill post-card__topic" href="{!! esc_url(get_category_link($category)) !!}">{{ $category->name }}</a>
  @endif
  <h2 class="post-card__title">
    <a href="{!! esc_url(get_permalink()) !!}">{!! get_the_title() !!}</a>
  </h2>
  {{-- The written excerpt only; an article without one shows no summary rather than a cut of its body. --}}
  @if (has_excerpt())
    <div class="post-card__excerpt"><p>{{ wp_strip_all_tags(get_the_excerpt()) }}</p></div>
  @endif
  <div class="post-card__foot">
    <p class="post-card__meta">
      <time datetime="{{ get_post_time('c', true) }}">{{ get_the_date() }}</time>
      {{-- translators: %d is the number of minutes to read an article. --}}
      · {{ sprintf(__('%d min read', 'sage'), \App\reading_time()) }}
    </p>
    {{-- The title link already covers the card, so this cue is for sighted visitors only. --}}
    <span class="post-card__more" aria-hidden="true">{{ __('Read the article', 'sage') }} {!! \App\icon('arrow') !!}</span>
  </div>
</article>
