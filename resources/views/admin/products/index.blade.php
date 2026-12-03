@extends('admin.layout')
@section('title', 'Products')
@section('actions')<a class="btn primary" href="{{ route('admin.products.create') }}"><svg class="i"><use href="#i-plus"/></svg><span class="lbl">New product</span></a>@endsection
@section('content')
<form class="toolbar" method="get" role="search"><div class="search"><svg class="i"><use href="#i-search"/></svg><input type="search" name="q" value="{{ $q }}" placeholder="Search products…" aria-label="Search products"></div>@if($q !== '')<a class="btn" href="{{ route('admin.products.index') }}">Clear</a>@endif</form>
<div class="card flush">
@if($products->isEmpty())
  <div class="empty"><svg class="i"><use href="#i-box"/></svg><h3>{{ $q !== '' ? 'No products match “'.$q.'”' : 'No products yet' }}</h3><p>{{ $q !== '' ? 'Try a different word.' : 'Add your first product to show it in the shop.' }}</p>@if($q === '')<a class="btn primary" href="{{ route('admin.products.create') }}">Add a product</a>@endif</div>
@else
<table class="t"><thead><tr><th>Product</th><th>Price</th><th class="hide-m">On home page</th><th>Visible</th>@if($q === '')<th class="hide-m">Order</th>@endif<th></th></tr></thead><tbody>
@foreach($products as $p)
<tr data-row>
  <td><div class="cell"><img class="thumb" src="{{ asset($p->image) }}" alt="" loading="lazy"><div style="min-width:0"><a href="{{ route('admin.products.edit', $p) }}">{{ $p->name }}</a><small>{{ implode(', ', $p->categories) }}</small></div></div></td>
  <td>@if($p->on_sale)<span class="pill sale">Sale</span> <del class="muted small">${{ number_format($p->compare_price, 2) }}</del> @endif<b>${{ number_format($p->price, 2) }}</b></td>
  <td class="hide-m">@include('admin.partials.switch', ['action' => route('admin.products.toggle', $p), 'field' => 'featured', 'on' => $p->featured, 'label' => 'Show on home page'])</td>
  <td>@include('admin.partials.switch', ['action' => route('admin.products.toggle', $p), 'field' => 'is_active', 'on' => $p->is_active, 'label' => 'Visible in shop'])</td>
  @if($q === '')<td class="hide-m"><div class="acts" style="justify-content:flex-start">
    @foreach(['up' => $loop->first && $products->onFirstPage(), 'down' => $loop->last && ! $products->hasMorePages()] as $dir => $disabled)
    <form method="post" action="{{ route('admin.products.move', $p) }}">@csrf<input type="hidden" name="dir" value="{{ $dir }}"><button class="btn sm icon" @disabled($disabled) aria-label="Move {{ $dir }}"><svg class="i"><use href="#i-{{ $dir }}"/></svg></button></form>
    @endforeach</div></td>@endif
  <td><div class="acts"><a class="btn sm icon" href="{{ route('admin.products.edit', $p) }}" aria-label="Edit {{ $p->name }}" title="Edit"><svg class="i"><use href="#i-edit"/></svg></a>
    <form method="post" action="{{ route('admin.products.destroy', $p) }}" data-confirm="Delete “{{ $p->name }}”?" data-confirm-note="The product is removed from the shop for good.">@csrf @method('DELETE')<button class="btn sm icon danger" aria-label="Delete {{ $p->name }}" title="Delete"><svg class="i"><use href="#i-trash"/></svg></button></form></div></td>
</tr>
@endforeach
</tbody></table>
@include('admin.partials.pager', ['p' => $products])
@endif
</div>
@endsection
