@extends('layouts.app')

{{-- The front page is built entirely from blocks, so there is no page title or wrapper here. --}}
@section('content')
  @while (have_posts())
    @php(the_post())
    @php(the_content())
  @endwhile
@endsection
