@extends('layouts.app')

@section('content')
  @include('partials.page-band')
  <div class="site-container listing">
    <p>{{ __('That page is not here. It may have moved, or the address may have a typo.', 'sage') }}</p>
    {!! get_search_form(false) !!}
    <p><a class="bgl-button" href="{!! esc_url(\App\language_home_url()) !!}">{{ __('Go to the home page', 'sage') }}</a></p>
  </div>
@endsection
