{{-- "Your attorneys" compact list (bgl/attorney-list). Data comes from the bgl_block_data_attorney-list filter. --}}
@if (count($attorneys ?? []) > 0)
  <section {!! get_block_wrapper_attributes(['class' => 'bgl-attorney-list']) !!} aria-labelledby="bgl-attorney-list-title">
    <h2 class="bgl-attorney-list__title" id="bgl-attorney-list-title">{{ __('Your attorneys', 'sage') }}</h2>
    <ul>
      @foreach ($attorneys as $attorney)
        <li>
          {{-- The name is printed beside the photo, so the image is decorative. --}}
          {!! $attorney['thumb'] !!}
          <span>
            <a href="{!! esc_url($attorney['url']) !!}">{{ $attorney['name'] }}</a>
            @if ($attorney['role'])
              <span class="bgl-attorney-list__role">{{ $attorney['role'] }}</span>
            @endif
          </span>
        </li>
      @endforeach
    </ul>
  </section>
@elseif (current_user_can('edit_posts'))
  <p {!! get_block_wrapper_attributes(['class' => 'bgl-attorney-list']) !!}>{{ __('No attorneys yet. Add them under Attorneys in the dashboard.', 'sage') }}</p>
@endif
