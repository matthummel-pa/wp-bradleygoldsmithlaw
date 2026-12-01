{{-- Language menu. Shown only when more than one language is switched on in Theme Settings. --}}
@php($languages = \App\language_links())

@if (count($languages) > 1)
  <details class="language-menu">
    <summary>
      {!! \App\icon('globe') !!}
      <span class="sr-only">{{ __('Language', 'sage') }}:</span>
      @foreach ($languages as $language)
        @if ($language['current'])
          {{-- Icon only: the current language is kept for screen readers. --}}
          <span class="sr-only" lang="{{ $language['code'] }}">{{ $language['label'] }}</span>
        @endif
      @endforeach
    </summary>
    <ul>
      @foreach ($languages as $language)
        <li>
          <a href="{!! esc_url($language['url']) !!}" lang="{{ $language['code'] }}" hreflang="{{ $language['code'] }}" @if ($language['current']) aria-current="true" @endif>{{ $language['label'] }}</a>
        </li>
      @endforeach
    </ul>
  </details>
@endif
