@extends('layouts.app')

{{-- Default page: navy header, then the page's blocks. All copy comes from the editor. --}}
@section('content')
  @while (have_posts())
    @php(the_post())
    @include('partials.page-band')
    <div class="entry-content">
      @php(the_content())
    </div>
  @endwhile
@endsection
