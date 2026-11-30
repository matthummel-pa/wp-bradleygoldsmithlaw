{{-- One step (bgl/step). Uses an h3, so place the Steps block under an h2. --}}
<li {!! get_block_wrapper_attributes(['class' => 'bgl-step']) !!}>
  {!! \App\icon($attributes['icon'] ?? 'check') !!}
  @if (! empty($attributes['title']))
    <h3 class="bgl-step__title">{!! wp_kses_post($attributes['title']) !!}</h3>
  @endif
  @if (! empty($attributes['text']))
    <p class="bgl-step__text">{!! wp_kses_post($attributes['text']) !!}</p>
  @endif
</li>
