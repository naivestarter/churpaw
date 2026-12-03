@extends('admin.layout')
@section('title', 'Categories')
@php $isPet = $type === 'pet'; $noun = $isPet ? 'pet type' : 'category'; @endphp
@section('actions')<a class="btn primary" href="{{ route('admin.categories.create', ['type' => $type]) }}"><svg class="i"><use href="#i-plus"/></svg><span class="lbl">New {{ $noun }}</span></a>@endsection
@section('content')
<div class="toolbar"><div class="tabs">
  <a class="@if(! $isPet) on @endif" href="{{ route('admin.categories.index') }}">Categories ({{ $counts['category'] ?? 0 }})</a>
  <a class="@if($isPet) on @endif" href="{{ route('admin.categories.index', ['type' => 'pet']) }}">Pet types ({{ $counts['pet'] ?? 0 }})</a>
</div></div>
<p class="muted" style="margin-top:0;max-width:72ch">
@if($isPet)Pet types (Dogs, Cats…) power <b>Shop by Pets</b> on the home page and the “Shop by Pet” filter in the shop. Each links to <code>/shop?pet=…</code>. Assign them on each product.
@else Categories are the kinds of product (Pet Beds, Leashes &amp; Collars…). The ones switched on for <b>Home page</b> appear as cards in the “Tailor Your Pet Experience” section, and each card opens the shop filtered by that category (<code>/shop?cat=…</code>). Assign them on each product.@endif
 Entries with no visible product are hidden from visitors until one is added.</p>
@if($items->isEmpty())
  <div class="card"><div class="empty"><svg class="i"><use href="#i-folder"/></svg><h3>No {{ $noun }}s yet</h3><p>Add one, then tick it on the products it belongs to.</p><a class="btn primary" href="{{ route('admin.categories.create', ['type' => $type]) }}">Add a {{ $noun }}</a></div></div>
@else
<div class="card flush"><ul class="list">
@foreach($items as $c)
<li data-row style="padding:1rem 1.25rem">
  <img class="thumb" style="width:72px;height:54px" src="{{ $c->image ? asset($c->image) : '' }}" alt="" loading="lazy" @unless($c->image) hidden @endunless>
  <div style="min-width:0;flex:1"><a class="t" href="{{ route('admin.categories.edit', $c) }}">{{ $c->name }}</a>
    <div class="muted small">{{ $c->products_count }} {{ \Illuminate\Support\Str::plural('product', $c->products_count) }} · <code>{{ $isPet ? '/shop?pet=' : '/shop?cat=' }}{{ $c->slug }}</code>@if($c->products_count === 0) · <span style="color:#8a6410">not shown to visitors until a product uses it</span>@endif</div></div>
  @unless($isPet)<div class="hide-m" style="display:grid;justify-items:center;gap:.15rem"><span class="muted small">Home page</span>@include('admin.partials.switch', ['action' => route('admin.categories.toggle', $c), 'field' => 'is_featured', 'on' => $c->is_featured, 'label' => 'Show on home page'])</div>@endunless
  <div style="display:grid;justify-items:center;gap:.15rem"><span class="muted small">Visible</span>@include('admin.partials.switch', ['action' => route('admin.categories.toggle', $c), 'field' => 'is_active', 'on' => $c->is_active, 'label' => 'Visible in the shop'])</div>
  <div class="acts">
    @foreach(['up' => $loop->first, 'down' => $loop->last] as $dir => $disabled)
    <form method="post" action="{{ route('admin.categories.move', $c) }}">@csrf<input type="hidden" name="dir" value="{{ $dir }}"><button class="btn sm icon" @disabled($disabled) aria-label="Move {{ $dir }}"><svg class="i"><use href="#i-{{ $dir }}"/></svg></button></form>
    @endforeach
    <a class="btn sm icon" href="{{ route('admin.categories.edit', $c) }}" aria-label="Edit"><svg class="i"><use href="#i-edit"/></svg></a>
    <form method="post" action="{{ route('admin.categories.destroy', $c) }}" data-confirm="Delete “{{ $c->name }}”?" data-confirm-note="It is removed from {{ $c->products_count }} {{ \Illuminate\Support\Str::plural('product', $c->products_count) }}. The products themselves are kept.">@csrf @method('DELETE')<button class="btn sm icon danger" aria-label="Delete"><svg class="i"><use href="#i-trash"/></svg></button></form>
  </div></li>
@endforeach
</ul></div>
@endif
@endsection
