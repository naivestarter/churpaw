@extends('layouts.app')
@section('title', \App\Support\Cms::meta('cart', 'title', 'Your cart'))
@section('content')
<main id="main">@include('partials.page-hero', ['k' => 'cart', 'title' => 'Your Cart'])
<section class="section"><div class="wrap">
  <div class="cart-layout" data-cart-page>
    <div class="box"><div id="cart-lines" aria-live="polite"><p class="muted">Loading your cart…</p></div></div>
    <aside class="box summary" data-summary><x-cms.t key="cart.summary" tag="h2" class="h3">Order summary</x-cms.t><div data-totals></div>
      <a class="btn btn-block" href="{{ route('checkout') }}" data-go-checkout><x-cms.t key="cart.checkout">Proceed to checkout</x-cms.t></a>
      <p class="center small" style="margin:.9rem 0 0"><a class="link" href="{{ route('shop') }}"><x-cms.t key="cart.continue">Continue shopping</x-cms.t></a></p></aside>
  </div>
  <div class="center" id="cart-empty" hidden><x-cms.t key="cart.empty.title" tag="h2" class="h3">Your cart is empty</x-cms.t><x-cms.t key="cart.empty.text" tag="p" class="muted">Add something your pet will love.</x-cms.t><a class="btn" href="{{ route('shop') }}"><x-cms.t key="cart.empty.cta">Start shopping</x-cms.t></a></div>
</div></section></main>
@endsection
