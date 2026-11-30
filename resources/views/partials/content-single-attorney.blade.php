{{-- Attorney bio. Name, summary and body come from the attorney; practice, office and phone from its details panel. --}}
@php($details = \App\attorney_details(get_the_ID()))

<article @php(post_class('attorney-bio'))>
  <header class="page-band page-band--bio">
    <div class="site-container page-band__inner page-band__inner--split">
      <div class="page-band__text">
        @include('partials.breadcrumbs')
        @if ($details['role'])
          <span class="bgl-pill">{{ $details['role'] }}</span>
        @endif
        <h1 class="page-band__title">{!! $bandTitle !!}</h1>
        @if ($bandLead)
          <div class="page-band__lead">{!! wp_kses_post($bandLead) !!}</div>
        @endif
        <div class="page-band__actions">
          @if ($details['tel'])
            {{-- translators: %s is a phone number. --}}
            <a class="bgl-button" href="{!! esc_url($details['tel']) !!}">{{ sprintf(__('Call %s', 'sage'), $details['phone']) }}</a>
          @endif
          <a class="bgl-button bgl-button--outline" href="{!! esc_url(\App\consultation_url()) !!}">{{ __('Request a consultation', 'sage') }} {!! \App\icon('arrow') !!}</a>
        </div>
      </div>
      @if (has_post_thumbnail())
        <div class="page-band__portrait">
          {!! get_the_post_thumbnail(null, 'medium_large', ['alt' => wp_strip_all_tags(get_the_title()), 'loading' => 'eager', 'fetchpriority' => 'high']) !!}
        </div>
      @endif
    </div>
  </header>

  <div class="entry-content">
    @php(the_content())
  </div>
</article>
