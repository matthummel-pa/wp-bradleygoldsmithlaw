{{-- "On this page" (bgl/toc). Headings come from the bgl_block_data_toc filter; hidden when there are fewer than two. --}}
@if (count($headings ?? []) > 1)
  <nav {!! get_block_wrapper_attributes(['class' => 'bgl-toc']) !!} aria-label="{{ __('On this page', 'sage') }}">
    <h2 class="bgl-toc__title">{{ __('On this page', 'sage') }}</h2>
    <ul>
      @foreach ($headings as $heading)
        <li><a href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a></li>
      @endforeach
    </ul>
  </nav>
@elseif (defined('REST_REQUEST') && REST_REQUEST)
  <p {!! get_block_wrapper_attributes(['class' => 'bgl-toc']) !!}>{{ __('“On this page” lists the main headings of whichever page it appears on.', 'sage') }}</p>
@endif
