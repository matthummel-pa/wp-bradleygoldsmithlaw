{{-- Testimonial (bgl/testimonial). The quote is the client's approved wording, typed in the editor. --}}
@php
  $name = wp_strip_all_tags((string) ($attributes['name'] ?? ''));
  // Initials for the badge, for example "Sue W." becomes "SW".
  $initials = implode('', array_map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)), array_slice(preg_split('/\s+/', trim($name)) ?: [], 0, 2)));
@endphp

<figure {!! get_block_wrapper_attributes(['class' => 'bgl-testimonial']) !!}>
  @if (! empty($attributes['quote']))
    <blockquote class="bgl-testimonial__quote">
      <p>{!! wp_kses_post($attributes['quote']) !!}</p>
    </blockquote>
  @endif
  @if ($name !== '')
    <figcaption class="bgl-testimonial__by">
      <span class="bgl-testimonial__badge" aria-hidden="true">{{ $initials }}</span>
      <span>
        <strong class="bgl-testimonial__name">{!! wp_kses_post($attributes['name']) !!}</strong>
        @if (! empty($attributes['context']))
          <span class="bgl-testimonial__context">{!! wp_kses_post($attributes['context']) !!}</span>
        @endif
      </span>
    </figcaption>
  @endif
</figure>
