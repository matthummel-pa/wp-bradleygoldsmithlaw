{{-- Our offices, compact (bgl/locations). Offices come from the Office blocks on the Contact page (bgl_block_data_locations filter). --}}
@if (count($offices ?? []) > 0)
  <div {!! get_block_wrapper_attributes(['class' => 'bgl-locations']) !!}>
    @foreach ($offices as $office)
      @php
        $headingId = wp_unique_id('bgl-location-');
        $tel = \App\tel_link((string) ($office['phone'] ?? ''));
        $map = \App\directions_url((string) ($office['address'] ?? ''));
      @endphp
      <section class="bgl-location" aria-labelledby="{{ $headingId }}">
        <h3 class="bgl-location__name" id="{{ $headingId }}">{!! \App\icon('pin') !!} {!! wp_kses_post($office['name']) !!}</h3>
        @if (! empty($office['practice']))
          <p class="bgl-location__practice">{!! wp_kses_post($office['practice']) !!}</p>
        @endif
        @if (! empty($office['address']))
          <address class="bgl-location__address">{!! wp_kses_post($office['address']) !!}</address>
        @endif
        @if (! empty($office['hours']))
          <p class="bgl-location__hours"><span>{{ __('Hours', 'sage') }}</span> {!! wp_kses_post($office['hours']) !!}</p>
        @endif
        <p class="bgl-location__links">
          @if ($tel)
            <a class="bgl-location__phone" href="{!! esc_url($tel) !!}">{{ $office['phone'] }}</a>
          @endif
          @if ($map !== '')
            <a class="bgl-location__directions" href="{!! esc_url($map) !!}" target="_blank" rel="noopener">
              {{ __('Get directions', 'sage') }}<span class="sr-only"> {{ sprintf(__('to the %s office (opens Google Maps in a new tab)', 'sage'), wp_strip_all_tags($office['name'])) }}</span>
            </a>
          @endif
        </p>
      </section>
    @endforeach
  </div>
@elseif (current_user_can('edit_posts'))
  <p {!! get_block_wrapper_attributes(['class' => 'bgl-locations']) !!}>{{ __('No offices yet. Add Office blocks to the Contact page.', 'sage') }}</p>
@endif
