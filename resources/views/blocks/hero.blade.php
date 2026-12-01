{{--
  Hero block (bgl/hero). Copy comes from the inner blocks; nothing here is visitor-facing text
  except the pause control, which is UI chrome and translatable.
--}}
@php
  $animate = ! empty($attributes['animate']);
  $imageId = (int) ($attributes['imageId'] ?? 0);
  $cutout = ! empty($attributes['cutout']);
@endphp

<section {!! get_block_wrapper_attributes(['class' => 'bgl-hero']) !!}>
  <div class="bgl-hero__inner">
    {!! $content !!}

    <div class="bgl-hero__visual" data-paused="{{ $animate ? 'false' : 'true' }}">
      <svg class="bgl-hero__rings" viewBox="0 0 500 500" fill="none" aria-hidden="true" focusable="false">
        <circle class="bgl-ring bgl-ring--breathe" cx="250" cy="250" r="232" stroke="currentColor" stroke-width="2" />
        <circle class="bgl-ring bgl-ring--spin" cx="250" cy="250" r="246" stroke="currentColor" stroke-width="2" stroke-dasharray="3 16" stroke-linecap="round" />
        <g class="bgl-ring bgl-ring--orbit"><circle class="bgl-ring__dot" cx="250" cy="4" r="9" /></g>
      </svg>
      <div class="bgl-hero__disc" aria-hidden="true"></div>

      @if ($imageId)
        {{-- Above the fold: load eagerly with high priority for LCP. Alt text comes from the Media Library. --}}
        {!! wp_get_attachment_image($imageId, 'large', false, [
          'class' => 'bgl-hero__photo' . ($cutout ? ' bgl-hero__photo--cutout' : ''),
          'loading' => 'eager',
          'fetchpriority' => 'high',
          'decoding' => 'async',
          'sizes' => '(min-width: 64rem) 460px, 74vw',
        ]) !!}
      @endif

      @if ($animate)
        <button
          type="button"
          class="bgl-hero__pause"
          data-hero-pause
          aria-pressed="false"
          data-label-pause="{{ __('Pause animation', 'sage') }}"
          data-label-play="{{ __('Play animation', 'sage') }}"
        >{{ __('Pause animation', 'sage') }}</button>
      @endif
    </div>
  </div>
</section>
