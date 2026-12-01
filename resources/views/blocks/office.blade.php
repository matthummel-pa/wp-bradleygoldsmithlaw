{{-- One office (bgl/office). Details are typed in the editor; "Fax" and "Hours" are UI labels. --}}
@php
  $phone = wp_strip_all_tags((string) ($attributes['phone'] ?? ''));
  $tel = \App\tel_link($phone);
@endphp

<section {!! get_block_wrapper_attributes(['class' => 'bgl-office']) !!}>
  @if (! empty($attributes['name']))
    <h3 class="bgl-office__name">{!! \App\icon('pin') !!} {!! wp_kses_post($attributes['name']) !!}</h3>
  @endif
  @if (! empty($attributes['practice']))
    <span class="bgl-office__practice">{!! wp_kses_post($attributes['practice']) !!}</span>
  @endif
  @if (! empty($attributes['address']))
    <address class="bgl-office__address">{!! wp_kses_post($attributes['address']) !!}</address>
  @endif
  @if ($phone !== '')
    @if ($tel)
      <a class="bgl-office__phone" href="{!! esc_url($tel) !!}">{{ $phone }}</a>
    @else
      <span class="bgl-office__phone">{{ $phone }}</span>
    @endif
  @endif
  @if (! empty($attributes['fax']) || ! empty($attributes['hours']))
    <dl class="bgl-office__details">
      @if (! empty($attributes['fax']))
        <div><dt>{{ __('Fax', 'sage') }}</dt><dd>{!! wp_kses_post($attributes['fax']) !!}</dd></div>
      @endif
      @if (! empty($attributes['hours']))
        <div><dt>{{ __('Hours', 'sage') }}</dt><dd>{!! wp_kses_post($attributes['hours']) !!}</dd></div>
      @endif
    </dl>
  @endif
  {{--
    The consultation page shows a map for each office. The embed address comes from the office block (pasted from Google Maps,
    Share > Embed a map) or, failing that, from the Google key in Theme Settings. It loads only when the visitor asks, because it
    sends their request to Google. With neither, a card links to the office on Google Maps.
  --}}
  @php
    $officeName = wp_strip_all_tags((string) ($attributes['name'] ?? ''));
    $mapQuery = trim(wp_strip_all_tags((string) preg_replace('/<br\s*\/?>/i', ', ', (string) ($attributes['address'] ?? ''))));
    $onConsultPage = is_page() && get_queried_object_id() === (int) \App\settings()['consult_page'];
    $directions = \App\directions_url((string) ($attributes['address'] ?? ''));
    $pasted = trim((string) ($attributes['mapEmbed'] ?? ''));

    // Editors may paste the whole embed code; only the Google Maps address inside it is used.
    if (str_contains($pasted, '<iframe') && preg_match('/src=["\']([^"\']+)["\']/i', $pasted, $found)) {
        $pasted = html_entity_decode($found[1]);
    }

    $embed = str_starts_with($pasted, 'https://www.google.com/maps/embed') ? esc_url_raw($pasted) : '';
    $key = \App\settings()['google_places_key'];

    if ($embed === '' && $key !== '' && $mapQuery !== '') {
        $embed = esc_url_raw('https://www.google.com/maps/embed/v1/place?key=' . rawurlencode($key) . '&q=' . rawurlencode($mapQuery));
    }

    $showCard = $onConsultPage && $embed === '' && $directions !== '';
  @endphp

  @if ($onConsultPage && $embed !== '')
    <div
      class="bgl-map"
      data-map-embed="{{ $embed }}"
      data-map-title="{{ sprintf(__('Map of the %s office', 'sage'), $officeName) }}"
      data-office="{{ $officeName }}"
    >
      <button type="button" class="bgl-map__button">
        {!! \App\icon('pin') !!}
        <span class="bgl-map__label">{{ __('Show map', 'sage') }}<span class="sr-only"> {{ sprintf(__('of the %s office', 'sage'), $officeName) }}</span></span>
        <span class="bgl-map__note">{{ __('Loads Google Maps. Google may set cookies.', 'sage') }}</span>
      </button>
    </div>
  @elseif ($showCard)
    <a class="bgl-map bgl-map--link" href="{!! esc_url($directions) !!}" target="_blank" rel="noopener">
      {!! \App\icon('pin') !!}
      <span class="bgl-map__label">{{ __('View on Google Maps', 'sage') }}<span class="sr-only"> {{ sprintf(__('the %s office (opens in a new tab)', 'sage'), $officeName) }}</span></span>
      <span class="bgl-map__note">{{ __('Opens Google Maps with directions.', 'sage') }}</span>
    </a>
  @endif
  @if ($directions !== '' && ! $showCard)
    <a class="bgl-office__directions" href="{!! esc_url($directions) !!}" target="_blank" rel="noopener">
      {{ __('Get directions', 'sage') }}<span class="sr-only"> {{ sprintf(__('to the %s office (opens Google Maps in a new tab)', 'sage'), $officeName) }}</span>
      {!! \App\icon('arrow') !!}
    </a>
  @endif
</section>
