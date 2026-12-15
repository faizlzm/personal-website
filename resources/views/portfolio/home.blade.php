@extends('portfolio.layouts.site')
@section('content')
@include('portfolio.sections.hero')
@foreach(['about','affiliations','experience','projects','skills','education','achievements','certifications','contact'] as $section)
    @if($visible($section)) @include('portfolio.sections.'.$section) @endif
@endforeach
@endsection
