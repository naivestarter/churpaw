@props(['product', 'here' => false, 'plain' => false])
@php
    $href = route('product.show', $product);
    $cats = implode(', ', array_slice($product->labels, 0, 2));
    $off = $product->sale_discount ? (int) floor($product->sale_discount) : null;
@endphp
<article class="pcard" @unless($plain) id="{{ $product->slug }}" @endunless data-id="{{ $product->slug }}" data-price="{{ $product->current_price }}" data-name="{{ \Illuminate\Support\Str::lower($product->name) }}" data-cats="{{ implode('|', $product->labels) }}">
  <div class="p-img"><a class="p-link" href="{{ $href }}" tabindex="-1" aria-hidden="true"></a>@if($off)<span class="tag">-{{ $off }}%</span>@elseif($product->on_sale)<span class="tag">Sale</span>@endif<img src="{{ asset($product->image) }}" alt="{{ $product->name }}" data-ph="{{ $product->name }}" loading="lazy">
    <button class="wish" data-wish="{{ $product->slug }}" aria-label="Add to wishlist" aria-pressed="false"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.5A4 4 0 0 1 19 10c0 5.500-7 10-7 10z"/></svg></button></div>
  <div class="p-body"><p class="p-cat">{{ $cats }}</p><h3><a href="{{ $href }}">{{ $product->name }}</a></h3>
    <p class="price">@if($product->on_sale)<del>${{ number_format($product->was_price, 2) }}</del> @endif${{ number_format($product->current_price, 2) }}</p>
    <button class="btn btn-sm" data-add="{{ $product->slug }}">Add to cart</button></div></article>
