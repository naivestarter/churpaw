@props(['key', 'src', 'alt' => ''])@php
$stored = \App\Support\Cms::get($key);
$savedAlt = \App\Support\Cms::get($key.'.alt');
$attrs = (string) $attributes;
if (\App\Support\Cms::editing()) {
    $attrs .= ' data-cms="'.e($key).'" data-cms-type="image" data-cms-default="'.e(asset($src)).'" data-cms-alt-default="'.e($alt).'"'.($stored ? ' data-cms-saved' : '').($savedAlt !== null ? ' data-cms-alt-saved' : '');
}
@endphp<img src="{{ asset($stored ?: $src) }}" alt="{{ $savedAlt ?? $alt }}"{!! trim($attrs) === '' ? '' : ' '.trim($attrs) !!}>