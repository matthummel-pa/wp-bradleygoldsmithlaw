{{-- One fact (bgl/fact). --}}
<li {!! get_block_wrapper_attributes(['class' => 'bgl-fact']) !!}>
  {!! \App\icon($attributes['icon'] ?? 'check') !!}
  <span class="bgl-fact__body">
    @if (! empty($attributes['title']))
      <strong class="bgl-fact__title">{!! wp_kses_post($attributes['title']) !!}</strong>
    @endif
    @if (! empty($attributes['text']))
      <span class="bgl-fact__text">{!! wp_kses_post($attributes['text']) !!}</span>
    @endif
  </span>
</li>
