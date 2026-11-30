{{-- Navy page header: breadcrumb, title and optional intro line. Data comes from the Band composer. --}}
<header class="page-band">
  <div class="page-band__rings" aria-hidden="true">
    <svg viewBox="0 0 800 800" fill="none" focusable="false">
      <circle cx="400" cy="400" r="150" /><circle cx="400" cy="400" r="230" opacity=".7" /><circle cx="400" cy="400" r="310" opacity=".45" /><circle cx="400" cy="400" r="390" opacity=".25" />
    </svg>
  </div>
  <div class="site-container page-band__inner">
    @include('partials.breadcrumbs')
    <h1 class="page-band__title">{!! $bandTitle !!}</h1>
    @if ($bandLead)
      <div class="page-band__lead">{!! wp_kses_post($bandLead) !!}</div>
    @endif
    {{-- Inner pages offer the next step straight away. The form page itself does not need it. --}}
    @if (is_page() && ! is_front_page() && get_queried_object_id() !== (int) \App\settings()['consult_page'])
      <p class="page-band__actions">
        <a class="bgl-button" href="{!! esc_url(\App\consultation_url()) !!}">{{ __('Request a free consultation', 'sage') }}</a>
      </p>
    @endif
  </div>
</header>
