{{-- Fonts chosen in Admin → Appearance: preload the two files the page needs first, then point the theme's
     CSS variables at them. Must come after the stylesheets so the :root values below win. Values come only from config/fonts.php. --}}
@php $fonts = \App\Support\Fonts::selected(); @endphp
<link rel="preload" href="{{ asset('fonts/'.$fonts['main']['preload']) }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('fonts/'.$fonts['accent']['preload']) }}" as="font" type="font/woff2" crossorigin>
<style id="site-fonts">:root{--sans:{!! $fonts['main']['stack'] !!};--serif:{!! $fonts['accent']['stack'] !!}}</style>
