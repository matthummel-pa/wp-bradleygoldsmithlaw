{{--
  Attorney cards (bgl/attorneys). Data comes from the bgl_block_data_attorneys filter.
  Each card opens a native <dialog>, which traps focus and closes on Escape by itself.
--}}
<div {!! get_block_wrapper_attributes(['class' => 'bgl-attorneys']) !!}>
  @forelse ($attorneys ?? [] as $attorney)
    <article class="bgl-attorney">
      <div class="bgl-attorney__photo">
        {!! $attorney['photo'] !!}
        @if ($attorney['office'])
          <span class="bgl-attorney__office">{{ $attorney['office'] }}</span>
        @endif
      </div>

      <div class="bgl-attorney__body">
        @if ($attorney['role'])
          <span class="bgl-pill">{{ $attorney['role'] }}</span>
        @endif
        <h3 class="bgl-attorney__name">{{ $attorney['name'] }}</h3>
        @if ($attorney['excerpt'])
          <p class="bgl-attorney__text">{!! wp_kses_post($attorney['excerpt']) !!}</p>
        @endif

        <div class="bgl-attorney__actions">
          <button type="button" class="bgl-text-button" aria-haspopup="dialog" data-dialog-open="bgl-bio-{{ $attorney['id'] }}">
            {{-- translators: %s is the attorney's first name. --}}
            {{ sprintf(__('About %s', 'sage'), $attorney['first']) }}
            {!! \App\icon('arrow') !!}
          </button>
          @if ($attorney['tel'])
            <a class="bgl-attorney__phone" href="{!! esc_url($attorney['tel']) !!}">{{ $attorney['phone'] }}</a>
          @endif
        </div>
      </div>

      <dialog class="bgl-dialog" id="bgl-bio-{{ $attorney['id'] }}" aria-labelledby="bgl-bio-{{ $attorney['id'] }}-title">
        <button type="button" class="bgl-dialog__close" data-dialog-close aria-label="{{ __('Close', 'sage') }}">
          {!! \App\icon('close') !!}
        </button>
        {!! $attorney['thumb'] !!}
        @if ($attorney['role'])
          <span class="bgl-pill">{{ $attorney['role'] }}@if ($attorney['office']), {{ $attorney['office'] }}@endif</span>
        @endif
        <h2 class="bgl-dialog__title" id="bgl-bio-{{ $attorney['id'] }}-title">{{ $attorney['name'] }}</h2>
        @if ($attorney['excerpt'])
          <p>{!! wp_kses_post($attorney['excerpt']) !!}</p>
        @endif
        <div class="bgl-dialog__actions">
          <a class="bgl-button" href="{!! esc_url($attorney['url']) !!}">
            {{ __('Read more', 'sage') }}<span class="sr-only"> {{ sprintf(__('about %s', 'sage'), $attorney['name']) }}</span>
            {!! \App\icon('arrow') !!}
          </a>
          @if ($attorney['tel'])
            <a class="bgl-attorney__phone" href="{!! esc_url($attorney['tel']) !!}">{{ sprintf(__('Call %s', 'sage'), $attorney['phone']) }}</a>
          @endif
        </div>
      </dialog>
    </article>
  @empty
    @if (current_user_can('edit_posts'))
      <p>{{ __('No attorneys yet. Add them under Attorneys in the dashboard.', 'sage') }}</p>
    @endif
  @endforelse
</div>
