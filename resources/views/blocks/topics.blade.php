{{-- Browse by topic (bgl/topics). Data comes from the bgl_block_data_topics filter. --}}
<div {!! get_block_wrapper_attributes(['class' => 'bgl-topics']) !!}>
  @forelse ($topics ?? [] as $topic)
    <a class="bgl-topic" href="{!! esc_url($topic['url']) !!}">
      {!! \App\icon($topic['icon'] ?? 'document') !!}
      <span class="bgl-topic__name">{{ $topic['name'] }}</span>
      @if ($topic['text'])
        <span class="bgl-topic__text">{{ $topic['text'] }}</span>
      @endif
      {{-- translators: %d is the number of articles in the topic. --}}
      <span class="bgl-topic__count">{{ sprintf(_n('%d article', '%d articles', $topic['count'], 'sage'), $topic['count']) }}</span>
    </a>
  @empty
    @if (current_user_can('edit_posts'))
      <p>{{ __('No topics yet. Add child categories under Resources in the dashboard.', 'sage') }}</p>
    @endif
  @endforelse
</div>
