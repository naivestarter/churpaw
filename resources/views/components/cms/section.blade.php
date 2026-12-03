@props(['key', 'label' => 'Section'])@php
$hidden = ! \App\Support\Cms::visible($key);
$editing = \App\Support\Cms::editing();
@endphp@if($editing)<div class="cms-sec @if($hidden) is-hidden @endif" data-cms-section="{{ $key }}.hidden" data-cms-label="{{ $label }}" data-cms-hidden="{{ $hidden ? 1 : 0 }}">{{ $slot }}</div>@elseif(! $hidden){{ $slot }}@endif