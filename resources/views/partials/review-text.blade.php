{{--
  A review's words, shortened when long, with a button that opens the full text in a popup.
  Expects $quote (plain text) and $who (the reviewer's name). Optional $limit: characters before it is shortened.
  The popup is a native <dialog> (see resources/js/dialog.js): focus stays inside, Escape closes it, focus returns to the button.
--}}
@php
  $plain = trim(wp_strip_all_tags((string) $quote));
  $isLong = mb_strlen($plain) > ($limit ?? 260);
  $short = $isLong ? wp_trim_words($plain, 38, '…') : $plain;
  $dialogId = wp_unique_id('bgl-review-');
  $who = trim(wp_strip_all_tags((string) ($who ?? '')));
@endphp

<blockquote class="bgl-testimonial__quote">
  <p>{{ $short }}</p>
</blockquote>

@if ($isLong)
  <button type="button" class="bgl-text-button bgl-review__more" aria-haspopup="dialog" data-dialog-open="{{ $dialogId }}">
    {{ __('Read the full review', 'sage') }}
    @if ($who !== '')
      {{-- translators: %s is the reviewer's name. --}}
      <span class="sr-only">{{ sprintf(__('from %s', 'sage'), $who) }}</span>
    @endif
    {!! \App\icon('arrow') !!}
  </button>

  <dialog class="bgl-dialog bgl-dialog--review" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title">
    <button type="button" class="bgl-dialog__close" data-dialog-close aria-label="{{ __('Close', 'sage') }}">
      {!! \App\icon('close') !!}
    </button>
    {{-- translators: %s is the reviewer's name. --}}
    <h2 class="bgl-dialog__title" id="{{ $dialogId }}-title">{{ $who !== '' ? sprintf(__('Review from %s', 'sage'), $who) : __('Review', 'sage') }}</h2>
    <blockquote class="bgl-dialog__quote"><p>{{ $plain }}</p></blockquote>
  </dialog>
@endif
