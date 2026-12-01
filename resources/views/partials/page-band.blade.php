{{-- Navy page header: breadcrumb, title and optional intro line, with a photo or a drawing beside it on wide screens. Data comes from the Band composer. --}}
@php
  // A page's featured photo (the practice pages have one). It is mood, not information: the title beside it says what the page is.
  $photo = is_singular() && has_post_thumbnail()
      ? get_the_post_thumbnail(null, 'large', ['alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 64rem) 26rem, 100vw'])
      : '';
  // Without a photo, a drawing from the theme. Decorative and hidden from assistive technology.
  $art = $photo === '' ? \App\band_illustration() : '';
  $split = $photo !== '' || $art !== '';
@endphp

<header class="page-band">
  <div class="page-band__rings" aria-hidden="true">
    <svg viewBox="0 0 800 800" fill="none" focusable="false">
      <circle cx="400" cy="400" r="150" /><circle cx="400" cy="400" r="230" opacity=".7" /><circle cx="400" cy="400" r="310" opacity=".45" /><circle cx="400" cy="400" r="390" opacity=".25" />
    </svg>
  </div>
  <div class="site-container page-band__inner @if ($split) page-band__inner--split @endif">
    @if ($split)<div class="page-band__text">@endif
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
    @if ($split)</div>@endif

    @if ($photo !== '')
      <div class="page-band__photo">{!! $photo !!}</div>
    @elseif ($art !== '')
      {{-- Theme-owned SVG from \App\illustration(), not editor or visitor input. --}}
      <div class="page-band__art" aria-hidden="true">{!! $art !!}</div>
    @endif
  </div>
</header>
