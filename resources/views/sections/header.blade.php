<header class="site-header">
  @if (is_active_sidebar('header-utility') || count(\App\enabled_languages()) > 1)
    <div class="site-header__utility">
      <div class="site-container site-header__row">
        @php(dynamic_sidebar('header-utility'))
        @include('partials.language-menu')
      </div>
    </div>
  @endif

  <div class="site-container site-header__row site-header__main">
    <a class="site-brand" href="{!! esc_url(\App\language_home_url()) !!}" rel="home">
      @if (has_custom_logo())
        {!! wp_get_attachment_image(get_theme_mod('custom_logo'), 'medium', false, ['class' => 'site-brand__logo', 'alt' => '']) !!}
      @endif
      <span class="site-brand__text">
        <span class="site-brand__name">{!! $siteName !!}</span>
        @if (get_bloginfo('description'))
          <span class="site-brand__tagline">{{ get_bloginfo('description') }}</span>
        @endif
      </span>
    </a>

    {{-- On small screens the menu and button sit behind this toggle. --}}
    <button type="button" class="site-header__toggle" aria-expanded="false" aria-controls="site-menu" data-nav-toggle>
      {!! \App\icon('menu') !!}
      <span>{{ __('Menu', 'sage') }}</span>
    </button>

    <div class="site-header__menu" id="site-menu">
      @if (is_active_sidebar('header-navigation'))
        {{-- translators: %s is a menu item name, for example "Practice Areas". Names the button that opens its child pages. --}}
        <div class="site-header__nav" data-submenu-label="{{ __('%s submenu', 'sage') }}">
          @php(dynamic_sidebar('header-navigation'))
        </div>
      @elseif (has_nav_menu('primary_navigation'))
        <nav class="site-header__nav" data-submenu-label="{{ __('%s submenu', 'sage') }}" aria-label="{{ wp_get_nav_menu_name('primary_navigation') }}">
          {!! wp_nav_menu(['theme_location' => 'primary_navigation', 'menu_class' => 'menu', 'container' => false, 'echo' => false]) !!}
        </nav>
      @endif

      @if (is_active_sidebar('header-cta'))
        <div class="site-header__cta">
          @php(dynamic_sidebar('header-cta'))
        </div>
      @endif
    </div>
  </div>
</header>
