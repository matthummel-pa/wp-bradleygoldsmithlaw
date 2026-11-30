{{-- Article card for the blog and archives. Pass $featured = true for the large first card. --}}
@php
  $categories = get_the_category();
  $category = $categories[0] ?? null;
@endphp

<article @php(post_class('post-card' . (! empty($featured) ? ' post-card--featured' : '')))>
  @if ($category)
    <span class="bgl-pill">{{ $category->name }}</span>
  @endif
  <h2 class="post-card__title">
    <a href="{!! esc_url(get_permalink()) !!}">{!! get_the_title() !!}</a>
  </h2>
  <div class="post-card__excerpt">{!! wp_kses_post(get_the_excerpt()) !!}</div>
</article>
