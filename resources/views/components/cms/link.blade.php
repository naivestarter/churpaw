@props(['key', 'href'])@php
$url = \App\Support\Cms::get($key.'.url');
$attrs = (string) $attributes;
if (\App\Support\Cms::editing()) {
    $attrs .= ' data-cms-url="'.e($key).'.url" data-cms-url-default="'.e($href).'"'.($url ? ' data-cms-saved' : '');
}
$attrs = trim($attrs);
@endphp<a href="{{ $url ?: $href }}"{!! $attrs === '' ? '' : ' '.$attrs !!}><x-cms.t :key="$key">{{ $slot }}</x-cms.t>{{ $icon ?? '' }}</a>