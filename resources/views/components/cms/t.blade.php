@props(['key', 'tag' => 'span', 'type' => 'text'])@php
$saved = \App\Support\Cms::get($key);
$default = trim((string) $slot);
$shown = $saved === null ? $default : ($type === 'text' ? e($saved) : $saved);
$attrs = (string) $attributes;
if (\App\Support\Cms::editing()) {
    $attrs .= ' data-cms="'.e($key).'" data-cms-type="'.e($type).'" data-cms-default="'.e($type === 'text' ? html_entity_decode(strip_tags($default), ENT_QUOTES | ENT_HTML5) : $default).'"'.($saved !== null ? ' data-cms-saved' : '');
}
$attrs = trim($attrs);
@endphp<{{ $tag }}{!! $attrs === '' ? '' : ' '.$attrs !!}>{!! $shown !!}</{{ $tag }}>