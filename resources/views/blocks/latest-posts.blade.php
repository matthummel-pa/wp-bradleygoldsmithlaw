{{-- Latest articles (bgl/latest-posts). Data comes from the bgl_block_data_latest-posts filter. --}}
<div {!! get_block_wrapper_attributes(['class' => 'bgl-posts']) !!}>
  @forelse ($posts ?? [] as $post)
    <a class="bgl-post {{ $loop->first ? 'bgl-post--featured' : '' }}" href="{!! esc_url($post['url']) !!}">
      @if ($post['category'])
        <span class="bgl-post__category">{{ $post['category'] }}</span>
      @endif
      <span class="bgl-post__title">{{ $post['title'] }}</span>
      @if ($loop->first)
        <span class="bgl-post__more">{{ __('Read the article', 'sage') }} {!! \App\icon('arrow') !!}</span>
      @endif
    </a>
  @empty
    @if (current_user_can('edit_posts'))
      <p>{{ __('No articles published yet.', 'sage') }}</p>
    @endif
  @endforelse
</div>
