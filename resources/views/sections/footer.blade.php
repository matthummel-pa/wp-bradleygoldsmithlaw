<footer class="site-footer">
  <div class="site-container site-footer__columns">
    @foreach (['footer-1', 'footer-2', 'footer-3', 'footer-4'] as $area)
      @if (is_active_sidebar($area))
        <div class="site-footer__column">
          @php(dynamic_sidebar($area))
        </div>
      @endif
    @endforeach
  </div>

  @if (is_active_sidebar('footer-legal'))
    <div class="site-footer__legal">
      <div class="site-container site-header__row">
        @php(dynamic_sidebar('footer-legal'))
      </div>
    </div>
  @endif
</footer>
