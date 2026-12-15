@extends('portfolio.layouts.site')
@section('content')
@include('portfolio.sections.hero')
@foreach(array_slice($sectionOrder, 1) as $section)
    @if($visible($section)) @include('portfolio.sections.'.$section) @endif
@endforeach
@endsection
