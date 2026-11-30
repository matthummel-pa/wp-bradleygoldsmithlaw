{{--
  Template Name: Page with sidebar
--}}

@extends('layouts.app')

{{-- A page with the Sidebar widget area beside its content, for example "On this page" and a contact card. --}}
@section('content')
  @while (have_posts())
    @php(the_post())
    @include('partials.page-band')
    <div class="site-container with-sidebar">
      <div class="entry-content">
        @php(the_content())
      </div>
      @if (is_active_sidebar('sidebar-primary'))
        <aside class="sidebar" aria-label="{{ __('Sidebar', 'sage') }}">
          @include('sections.sidebar')
        </aside>
      @endif
    </div>
  @endwhile
@endsection
