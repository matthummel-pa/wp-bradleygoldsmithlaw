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
  @if (! empty($attributes['address']) && \App\directions_url((string) $attributes['address']) !== '')
    <a class="bgl-office__directions" href="{!! esc_url(\App\directions_url((string) $attributes['address'])) !!}" target="_blank" rel="noopener">
      {{ __('Get directions', 'sage') }}<span class="sr-only"> {{ sprintf(__('to the %s office (opens Google Maps in a new tab)', 'sage'), wp_strip_all_tags((string) ($attributes['name'] ?? ''))) }}</span>
      {!! \App\icon('arrow') !!}
    </a>
  @endif
</section>
