@extends('layouts.app')

{{-- Attorneys index: the same cards and bio popups as the Attorney cards block. --}}
@section('content')
  @include('partials.page-band')
  <div class="site-container listing">
    {!! do_blocks('<!-- wp:bgl/attorneys /-->') !!}
  </div>
@endsection
