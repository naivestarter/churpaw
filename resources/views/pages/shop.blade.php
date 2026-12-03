@extends('layouts.app')
@section('title', \App\Support\Cms::meta('shop', 'title', 'Shop'))
@section('description', \App\Support\Cms::meta('shop', 'description', 'Shop natural yak-milk dog chews and premium pet essentials from Churpaw.'))
@section('content')
<main id="main">@include('partials.page-hero', ['k' => 'shop', 'title' => 'Shop'])
<section class="section"><div class="wrap shop">
  <aside class="sidebar">
    <div class="widget"><x-cms.t key="shop.side.search" tag="h3">Search Products</x-cms.t>
      <form id="shop-search" action="{{ route('shop') }}" method="get" role="search">
        @if($cat)<input type="hidden" name="cat" value="{{ $cat }}">@endif
        @if($pet)<input type="hidden" name="pet" value="{{ $pet }}">@endif
        @if($sort)<input type="hidden" name="sort" value="{{ $sort }}">@endif
        @if($saleFilter)<input type="hidden" name="sale" value="{{ $saleFilter }}">@endif
        <input type="search" name="q" value="{{ $q }}" placeholder="Search products..." aria-label="Search products"><button class="btn btn-sm" aria-label="Search"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button>
      </form></div>
    @php $keep = fn (array $extra) => route('shop', array_filter(array_replace(['cat' => $cat, 'pet' => $pet, 'q' => $q, 'sort' => $sort, 'sale' => $saleFilter], $extra))); @endphp
    <div class="widget"><x-cms.t key="shop.side.cats" tag="h3">Product Categories</x-cms.t><ul id="cat-list">
      <li><a href="{{ $keep(['cat' => null]) }}" @class(['on' => $cat === ''])><x-cms.t key="shop.side.all">All products</x-cms.t> <em>{{ $total }}</em></a></li>
      @foreach($categories as $c)
      <li><a href="{{ $keep(['cat' => $c->slug]) }}" @class(['on' => $cat === $c->slug])>{{ $c->name }} <em>{{ $c->products_count }}</em></a></li>
      @endforeach
    </ul></div>
    @if($pets->isNotEmpty() || \App\Support\Cms::editing())
    <div class="widget"><x-cms.t key="shop.side.pets" tag="h3">Shop by Pet</x-cms.t><ul id="pet-list">
      <li><a href="{{ $keep(['pet' => null]) }}" @class(['on' => $pet === ''])><x-cms.t key="shop.side.allpets">All pets</x-cms.t></a></li>
      @foreach($pets as $c)
      <li><a href="{{ $keep(['pet' => $c->slug]) }}" @class(['on' => $pet === $c->slug])>{{ $c->name }} <em>{{ $c->products_count }}</em></a></li>
      @endforeach
    </ul></div>
    @endif
    <div class="widget"><x-cms.t key="shop.side.cart" tag="h3">Shopping Cart</x-cms.t><div data-mini-cart><p class="muted">No products in the cart.</p></div></div>
  </aside>
  <div>
    @if($saleFilter)<p class="sale-note" role="status"><b>@if($sale === 'live')Products on sale @elseif($sale === 'not-live')Regular-price products @elseif($sale === 'ended')This sale isn't running right now @else{{ $sale->name }} @endif</b><span>@if($sale === 'ended')Check back soon, or @else {{ $sale === 'not-live' ? 'Showing products that are not in a live sale.' : 'Showing only discounted products.' }} @endif<a class="link" href="{{ route('shop', array_filter(['cat' => $cat, 'pet' => $pet, 'q' => $q, 'sort' => $sort])) }}">Show all products</a></span></p>@endif
    @if($filters && ! $saleFilter)<p class="sale-note" role="status"><b>{{ implode(' · ', $filters) }}</b><span><a class="link" href="{{ route('shop', array_filter(['q' => $q, 'sort' => $sort])) }}">Show all products</a></span></p>@endif
    <div class="toolbar"><p id="result-count" class="muted">{{ $products->isEmpty() ? 'No results' : 'Showing all '.$products->count().' '.\Illuminate\Support\Str::plural('result', $products->count()) }}</p>
      <div class="tb-right"><div class="view" role="group" aria-label="Grid view"><button class="on" data-cols="2" aria-label="2 columns">▦</button><button data-cols="3" aria-label="3 columns">▤</button></div>
      <form action="{{ route('shop') }}" method="get">
        @if($q)<input type="hidden" name="q" value="{{ $q }}">@endif
        @if($cat)<input type="hidden" name="cat" value="{{ $cat }}">@endif
        @if($pet)<input type="hidden" name="pet" value="{{ $pet }}">@endif
        @if($saleFilter)<input type="hidden" name="sale" value="{{ $saleFilter }}">@endif
        <label class="sr" for="sort">Sort</label><select id="sort" name="sort" onchange="this.form.submit()">
          <option value="">Default sorting</option>
          <option value="price" @selected($sort === 'price')>Price: low to high</option>
          <option value="price-desc" @selected($sort === 'price-desc')>Price: high to low</option>
          <option value="name" @selected($sort === 'name')>Name</option>
        </select><noscript><button class="btn btn-sm">Sort</button></noscript></form></div></div>
    <div class="pgrid cols-2" id="pgrid">
      @foreach($products as $product)<x-product-card :product="$product" :here="true" />
      @endforeach
    </div>
    @if($products->isEmpty())<p class="muted center" id="none"><x-cms.t key="shop.none">No products matched your search.</x-cms.t> <a class="link" href="{{ route('shop') }}"><x-cms.t key="shop.none.link">Show all products</x-cms.t></a></p>@endif
  </div></div></section></main>
@endsection
