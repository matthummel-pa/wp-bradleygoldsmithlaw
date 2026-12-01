{{-- Full-width band (bgl/section). Holds any blocks; the background is chosen in the editor. --}}
@php
  $background = in_array($attributes['background'] ?? '', ['tint', 'navy'], true) ? $attributes['background'] : 'white';
@endphp

<section {!! get_block_wrapper_attributes(['class' => "bgl-section bgl-section--{$background}"]) !!}>
  <div class="bgl-section__inner">
    {!! $content !!}
  </div>
</section>
