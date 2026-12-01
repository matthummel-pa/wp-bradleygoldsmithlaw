{{-- Attorney bio. Name, summary and body come from the attorney; practice, office and phone from its details panel. --}}
@php
  $details = \App\attorney_details(get_the_ID());
  // The attorney's office, with its street address, from the Office blocks on the consultation page.
  $officeDetails = collect(\App\offices())->firstWhere('name', $details['office']) ?: [];
  $officeMap = \App\directions_url((string) ($officeDetails['address'] ?? ''));
@endphp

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

  <div class="site-container with-sidebar">
    <div class="entry-content">
      @php(the_content())
    </div>

    <aside class="sidebar" aria-label="{{ __('Contact and page links', 'sage') }}">
      {{-- At a glance: the details from the attorney's panel in the editor. --}}
      <div class="widget attorney-facts">
        <h2 class="widget__title">{{ __('At a glance', 'sage') }}</h2>
        <dl>
          @if ($details['role'])
            <dt>{{ __('Practice', 'sage') }}</dt>
            <dd>{{ $details['role'] }}</dd>
          @endif
          @if ($details['office'])
            <dt>{{ __('Office', 'sage') }}</dt>
            <dd>{{ $details['office'] }}</dd>
            @if (! empty($officeDetails['address']))
              <dd class="attorney-facts__address"><address>{!! wp_kses_post($officeDetails['address']) !!}</address></dd>
            @endif
          @endif
          @if ($details['tel'])
            <dt>{{ __('Phone', 'sage') }}</dt>
            <dd><a href="{!! esc_url($details['tel']) !!}">{{ $details['phone'] }}</a></dd>
          @endif
        </dl>
        @if ($officeMap !== '')
          <a class="attorney-facts__directions" href="{!! esc_url($officeMap) !!}" target="_blank" rel="noopener">
            {{ __('Get directions', 'sage') }}<span class="sr-only"> {{ __('(opens Google Maps in a new tab)', 'sage') }}</span>
            {!! \App\icon('arrow') !!}
          </a>
        @endif
      </div>
      @include('sections.sidebar')
    </aside>
  </div>

  {{-- The rest of the team, so a visitor can keep looking without going back. --}}
  <section class="site-container attorney-more" aria-labelledby="attorney-more-title">
    <h2 id="attorney-more-title">{{ __('Our attorneys', 'sage') }}</h2>
    {!! do_blocks('<!-- wp:bgl/attorneys /-->') !!}
  </section>
</article>
