{{--
  Google reviews (bgl/google-reviews). The markup is built in the visitor's browser by resources/js/google-reviews.js
  straight from Google, so nothing from Google is stored on this site. Visitors see nothing when it is not set up or Google does not answer.
--}}
@php
  $place = \App\settings()['google_place_id'];
  $key = \App\settings()['google_places_key'];
  $count = max(1, min(5, (int) ($attributes['count'] ?? 3)));
@endphp

@if ($place !== '' && $key !== '')
  {{-- translators (data-label-rating): %s is a star rating such as 4.9. (data-label-count): %s is a number of reviews. --}}
  <section {!! get_block_wrapper_attributes(['class' => 'bgl-greviews']) !!}
    data-google-reviews
    data-place="{{ $place }}"
    data-key="{{ $key }}"
    data-count="{{ $count }}"
    data-lang="{{ get_bloginfo('language') }}"
    data-label-title="{{ __('What families say on Google', 'sage') }}"
    data-label-rating="{{ __('%s out of 5 stars', 'sage') }}"
    data-label-count="{{ __('%s Google reviews', 'sage') }}"
    data-label-all="{{ __('See all reviews on Google Maps', 'sage') }}"
    data-label-view="{{ __('View on Google Maps', 'sage') }}"
    data-label-more="{{ __('Read the full review', 'sage') }}"
    data-label-close="{{ __('Close', 'sage') }}"
    data-label-notice="{{ __('Reviews are shown in the order Google gives them, most relevant first. They are not selected or edited by the firm.', 'sage') }}"
  ></section>
@elseif (current_user_can('edit_posts'))
  <p {!! get_block_wrapper_attributes(['class' => 'bgl-greviews-hint']) !!}>{{ __('Google reviews are off. Add a Place ID and API key under Settings > Theme Settings > Reviews and tracking.', 'sage') }}</p>
@endif
