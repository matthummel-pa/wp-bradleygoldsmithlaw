{{--
  One link card (bgl/card). The whole card is the link. The practice name is added to the
  link text for screen readers so six "Learn more" links are not identical (WCAG 2.4.4).
--}}
@php
  $url = trim((string) ($attributes['url'] ?? ''));
  $tag = $url !== '' ? 'a' : 'div';
  $label = wp_strip_all_tags((string) ($attributes['label'] ?? ''));
@endphp

<{{ $tag }} {!! get_block_wrapper_attributes(['class' => 'bgl-card']) !!} @if ($url !== '') href="{!! esc_url($url) !!}" @endif>
  {!! \App\icon($attributes['icon'] ?? 'check') !!}
  @if (! empty($attributes['label']))
    <span class="bgl-card__label">{!! wp_kses_post($attributes['label']) !!}</span>
  @endif
  @if (! empty($attributes['title']))
    <span class="bgl-card__title">{!! wp_kses_post($attributes['title']) !!}</span>
  @endif
  @if (! empty($attributes['text']))
    <span class="bgl-card__text">{!! wp_kses_post($attributes['text']) !!}</span>
  @endif
  @if (! empty($attributes['linkText']))
    <span class="bgl-card__linkText">
      {!! wp_kses_post($attributes['linkText']) !!}@if ($label !== '')<span class="sr-only">: {{ $label }}</span>@endif
      {!! \App\icon('arrow') !!}
    </span>
  @endif
</{{ $tag }}>
