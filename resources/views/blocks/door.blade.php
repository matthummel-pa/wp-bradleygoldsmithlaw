{{--
  One pathway door (bgl/door). The whole card is a single link when a URL is set.
  Text is typed in the editor; it is passed through wp_kses_post() on output.
--}}
@php
  $url = trim((string) ($attributes['url'] ?? ''));
  $variant = ($attributes['variant'] ?? 'primary') === 'light' ? 'light' : 'primary';
  $tag = $url !== '' ? 'a' : 'div';
  $wrapper = get_block_wrapper_attributes(['class' => "bgl-door bgl-door--{$variant}"]);
@endphp

<{{ $tag }} {!! $wrapper !!} @if ($url !== '') href="{!! esc_url($url) !!}" @endif>
  @foreach (['title', 'text', 'label', 'note'] as $field)
    @if (! empty($attributes[$field]))
      <span class="bgl-door__{{ $field }}">{!! wp_kses_post($attributes[$field]) !!}</span>
    @endif
  @endforeach
</{{ $tag }}>
