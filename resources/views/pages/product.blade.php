@extends('layouts.app')
@section('title', $product->name)
@section('description', \Illuminate\Support\Str::limit($product->description ?: $product->name.' from Churpaw.', 155))
@push('head')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name, 'image' => asset($product->image), 'description' => $product->description ?: $product->name, 'offers' => ['@type' => 'Offer', 'priceCurrency' => 'USD', 'price' => number_format($product->current_price, 2, '.', ''), 'availability' => 'https://schema.org/InStock', 'url' => route('product.show', $product)]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
@php $off = $product->sale_discount ? (int) floor($product->sale_discount) : null; @endphp
<main id="main">@include('partials.page-hero', ['k' => 'product', 'title' => $product->name, 'crumbs' => '<a href="'.route('home').'">Home</a><span>›</span><a href="'.route('shop').'">'.e(\App\Support\Cms::get('shop.hero.title') ?? 'Shop').'</a><span>›</span><span>'.e($product->name).'</span>', 'editableTitle' => false])
<section class="section"><div class="wrap pdp">
  <div class="pdp-media"><div class="rounded">@if($off)<span class="tag">-{{ $off }}%</span>@elseif($product->on_sale)<span class="tag">Sale</span>@endif<img src="{{ asset($product->image) }}" alt="{{ $product->name }}" data-ph="{{ $product->name }}"></div></div>
  <div class="pdp-info">
    @unless($product->is_active)<p class="note-hidden">This product is hidden from the shop. Only you can see this page.</p>@endunless
    <p class="p-cat">{{ implode(' · ', $product->labels) }}</p>
    <p class="price big pdp-price">@if($product->on_sale)<del>${{ number_format($product->was_price, 2) }}</del> @endif<span>${{ number_format($product->current_price, 2) }}</span>@if($off)<em class="save">Save {{ $off }}%</em>@endif</p>
    @if($saleInfo)<p class="sale-chip"><b>{{ $saleInfo['name'] }}</b> · ends {{ $saleInfo['ends']->diffForHumans(['parts' => 2, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }} from now ({{ $saleInfo['ends']->format('j M, H:i') }})</p>@endif
    <div class="pdp-desc">@forelse(preg_split('/\R{2,}/', trim((string) $product->description)) as $para)@if($para !== '')<p>{{ $para }}</p>@endif @empty<x-cms.t key="product.nodesc" tag="p" type="inline">Thoughtfully made for happy, healthy pets, and backed by our 30-day returns promise.</x-cms.t>@endforelse</div>
    <form class="buy" onsubmit="return false">
      <div class="qty" data-qty><button type="button" data-step="-1" aria-label="One less">−</button><input id="qty" type="number" value="1" min="1" max="{{ config('shop.max_per_line') }}" inputmode="numeric" aria-label="Quantity"><button type="button" data-step="1" aria-label="One more">+</button></div>
      <button type="button" class="btn" data-add="{{ $product->slug }}" data-qty-from="#qty"><x-cms.t key="product.add">Add to cart</x-cms.t></button>
      <button type="button" class="btn btn-ghost dark" data-add="{{ $product->slug }}" data-qty-from="#qty" data-go="{{ route('checkout') }}"><x-cms.t key="product.buy">Buy now</x-cms.t></button>
      <button type="button" class="wish pdp-wish" data-wish="{{ $product->slug }}" aria-label="Add to wishlist" aria-pressed="false"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.5A4 4 0 0 1 19 10c0 5.500-7 10-7 10z"/></svg></button>
    </form>
    <ul class="pdp-perks"><li><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg> <x-cms.t key="product.perk1">Free shipping on orders over ${{ rtrim(rtrim(number_format(config('shop.free_shipping_over'), 2), '0'), '.') }}</x-cms.t></li><li><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 14 4 9l5-5M4 9h10a6 6 0 0 1 0 12h-3"/></svg> <x-cms.t key="product.perk2">30-day returns on unused items</x-cms.t></li><li><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg> <x-cms.t key="product.perk3">Pay on delivery</x-cms.t></li></ul>
  </div>
</div></section>
@if($related->isNotEmpty())
<section class="section white"><div class="wrap"><div class="center"><p class="eyebrow c"><x-cms.t key="product.related.eyebrow">KEEP BROWSING</x-cms.t><i></i></p><x-cms.t key="product.related.title" tag="h2">You May Also Like</x-cms.t></div>
  <div class="pgrid cols-4">@foreach($related as $p)<x-product-card :product="$p" :plain="true" />@endforeach</div></div></section>
@endif
</main>
@endsection
