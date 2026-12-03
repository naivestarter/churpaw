{{-- The brand mark. With an uploaded logo it is an image whose alternative text is the logo text (editable on the page
     when there is no image, or in Admin → Appearance). Without one it is that text. --}}
@php $logoText = \App\Support\Cms::get('site.logo') ?? 'CHURPAW'; @endphp
@if(! empty($site['logo']))<img src="{{ asset($site['logo']) }}" alt="{{ $logoText }}" decoding="async">@else<x-cms.t key="site.logo">CHURPAW</x-cms.t>@endif