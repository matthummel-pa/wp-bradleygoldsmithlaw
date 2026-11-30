{{-- Call bar fixed to the bottom of small screens. Numbers and the form page come from Theme Settings > Site basics. --}}
@php
  $settings = \App\settings();
  $calls = [];
  foreach ([1, 2] as $number) {
      $tel = \App\tel_link($settings["call_{$number}_phone"]);
      if ($tel) {
          $calls[] = ['tel' => $tel, 'label' => $settings["call_{$number}_label"] ?: $settings["call_{$number}_phone"]];
      }
  }
@endphp

@if ($calls)
  <nav class="call-bar" aria-label="{{ __('Call or request a consultation', 'sage') }}">
    @foreach ($calls as $call)
      {{-- The phone icon says "call"; the full wording is kept for screen readers. translators: %s is an office name. --}}
      <a class="call-bar__call" href="{!! esc_url($call['tel']) !!}" aria-label="{{ sprintf(__('Call %s', 'sage'), $call['label']) }}">
        {!! \App\icon('phone') !!}
        <span>{{ $call['label'] }}</span>
      </a>
    @endforeach
    <a class="call-bar__cta" href="{!! esc_url(\App\consultation_url()) !!}">{{ __('Free consultation', 'sage') }}</a>
  </nav>
@endif
