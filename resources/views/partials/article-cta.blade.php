{{--
  Call to action at the end of an article, where search visitors finish reading and decide.
  The wording is the firm's own published offer (a free first consultation); phone numbers come from the Office blocks on the Contact page.
--}}
@php($offices = \App\offices())

<aside class="article-cta" aria-labelledby="article-cta-title">
  <h2 class="article-cta__title" id="article-cta-title">{{ __('Is this your family’s situation?', 'sage') }}</h2>
  <p class="article-cta__text">{{ __('Talk to an attorney. The first consultation is free.', 'sage') }}</p>
  <div class="article-cta__actions">
    <a class="bgl-button" href="{!! esc_url(\App\consultation_url()) !!}">{{ __('Request a free consultation', 'sage') }}</a>
    <ul class="article-cta__phones">
      @foreach ($offices as $office)
        @php($tel = \App\tel_link((string) ($office['phone'] ?? '')))
        @if ($tel)
          <li>
            {{-- translators: 1 is an office name, 2 is its phone number. --}}
            <a href="{!! esc_url($tel) !!}">{{ sprintf(__('Call %1$s: %2$s', 'sage'), wp_strip_all_tags($office['name']), $office['phone']) }}</a>
          </li>
        @endif
      @endforeach
    </ul>
  </div>
</aside>
