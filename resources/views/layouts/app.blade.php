<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') | {{ config('app.name') }}</title>
<meta name="description" content="@yield('description', 'Premium natural Himalayan yak-milk dog chews and pet essentials from Churpaw.')">
<meta name="csrf-token" content="{{ csrf_token() }}">
@if(\App\Support\Cms::editing())<meta name="robots" content="noindex,nofollow">@endif
<link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
<link rel="stylesheet" href="{{ asset('css/base.css') }}">
<link rel="stylesheet" href="{{ asset('css/header.css') }}">
<link rel="stylesheet" href="{{ asset('css/sections.css') }}">
<link rel="stylesheet" href="{{ asset('css/shop.css') }}">
<link rel="stylesheet" href="{{ asset('css/contact.css') }}">
<link rel="stylesheet" href="{{ asset('css/blog.css') }}">
<link rel="stylesheet" href="{{ asset('css/about.css') }}">
<link rel="stylesheet" href="{{ asset('css/product.css') }}">
<link rel="stylesheet" href="{{ asset('css/checkout.css') }}">
<link rel="stylesheet" href="{{ asset('css/footer.css') }}">
<link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
<link rel="stylesheet" href="{{ asset('css/motion.css') }}">
@include('partials.fonts')
@if(\App\Support\Cms::editing())<link rel="stylesheet" href="{{ asset('assets/admin/editor.css') }}">@endif
@stack('head')</head>
<body class="@yield('body') @if(\App\Support\Cms::editing()) cms-editing @endif">
@include('partials.header')
@yield('content')

@include('partials.footer')
<script>window.PRODUCTS = @json($cartProducts); window.SHOP = @json($shopConfig);</script>
<script src="{{ asset('js/main.js') }}"></script>
@if(\App\Support\Cms::editing())@include('admin.pages.editor-bar')@endif
@stack('scripts')
</body></html>
