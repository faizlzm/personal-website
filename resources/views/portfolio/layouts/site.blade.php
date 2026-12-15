<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
@php
    $canonicalUrl = $canonical ?? app(\App\Services\PortfolioSeoService::class)->url('portfolio.home');
@endphp

@if (!app()->environment('production'))
    <meta name="robots" content="noindex, nofollow">
@endif
<title>{{ $pageTitle ?? ($settings?->seo_title ?: ($profile?->full_name ?? $settings?->site_name ?? 'Faiz Portfolio')) }}</title>
<meta name="description" content="{{ $pageDescription ?? ($settings?->seo_description ?: ($profile?->hero_description ?? '')) }}">
<meta property="og:title" content="{{ $pageTitle ?? ($settings?->seo_title ?: ($profile?->full_name ?? $settings?->site_name ?? 'Faiz Portfolio')) }}">
<meta property="og:description" content="{{ $pageDescription ?? ($settings?->seo_description ?: ($profile?->hero_description ?? '')) }}">
<meta property="og:site_name" content="{{ $settings?->site_name ?? 'Faiz Portfolio' }}"><meta property="og:type" content="website"><meta property="og:url" content="{{ $canonicalUrl }}"><link rel="canonical" href="{{ $canonicalUrl }}">
@if($og = $query->media($settings?->ogImage,true))<meta property="og:image" content="{{ $og }}">@endif
@if($favicon = $query->media($settings?->favicon,true))<link rel="icon" href="{{ $favicon }}">@endif
@vite(['resources/css/portfolio.css','resources/js/portfolio.js'])
<style>:root{--bg:{{ $colors['bg'] }};--ink:{{ $colors['ink'] }};--blue:{{ $colors['blue'] }};--soft:{{ $colors['soft'] }};--line:{{ $colors['line'] }};--marquee:{{ max(12,min(60,(int)($settings?->marquee_seconds ?? 24))) }}s;--photo-x:{{ max(0,min(100,(int)($profile?->photo_position_x ?? 50))) }}%;--photo-y:{{ max(0,min(100,(int)($profile?->photo_position_y ?? 57))) }}%;}</style>
</head><body>
@include('portfolio.components.icons')
<a class="skip-link" href="#main-content">Skip to content</a>
<nav class="rail" aria-label="Section navigation">
@foreach($nav as $id=>[$label,$symbol])
<a href="{{ route('portfolio.home') }}#{{ $id }}" data-section="{{ $id }}" aria-label="{{ $label }}" @if($id==='home' && request()->routeIs('portfolio.home')) class="active" aria-current="location" @endif><svg class="icon" aria-hidden="true"><use href="#{{ $symbol }}"/></svg></a>
@endforeach
</nav>
<div class="wrap">
<header class="header"><a class="brand" href="{{ route('portfolio.home') }}" aria-label="{{ $settings?->site_name ?? 'Faiz Portfolio' }}">@if($logo=$query->media($settings?->logo,true))<img src="{{ $logo }}" alt="{{ $settings?->site_name ?? 'Faiz Portfolio' }}">@else
@php
    $brand = $settings?->brand_text ?: 'faiz.';
@endphp
@if(str_ends_with($brand,'.')){{ substr($brand,0,-1) }}<span>.</span>@else{{ $brand }}@endif @endif</a>
@if($visible('contact'))<a class="btn" href="{{ route('portfolio.home') }}#contact">Let's talk <svg class="icon" aria-hidden="true"><use href="#up-right"/></svg></a>@endif</header>
<main id="main-content" tabindex="-1">@yield('content')</main>
<footer><span>{{ $settings?->footer_text ?: '© '.date('Y').' '.($profile?->full_name ?? 'Faiz Portfolio') }}</span><a href="{{ route('portfolio.home') }}#home">Back to top</a></footer></div>
<dialog id="evidence-dialog" class="evidence-dialog" aria-labelledby="evidence-title"><button class="close" type="button" aria-label="Close evidence"><svg class="icon" aria-hidden="true"><use href="#x"/></svg></button><p class="eyebrow">Supporting evidence</p><h2 id="evidence-title">Evidence</h2><div class="evidence-view" id="evidence-view"></div><div class="evidence-caption"><a id="evidence-original" class="btn" target="_blank" rel="noopener noreferrer">Open original <svg class="icon" aria-hidden="true"><use href="#up-right"/></svg></a></div></dialog>
</body></html>
