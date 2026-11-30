{{-- Breadcrumb trail. $crumbs comes from the Band composer. --}}
@if (count($crumbs ?? []) > 1)
  <nav class="crumbs" aria-label="{{ __('Breadcrumb', 'sage') }}">
    <ol>
      @foreach ($crumbs as [$label, $url])
        <li>
          @if ($url !== '')
            <a href="{!! esc_url($url) !!}">{{ $label }}</a>
          @else
            <span aria-current="page">{{ $label }}</span>
          @endif
        </li>
      @endforeach
    </ol>
  </nav>
@endif
