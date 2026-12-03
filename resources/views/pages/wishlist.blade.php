@extends('layouts.app')
@section('title', \App\Support\Cms::meta('wishlist', 'title', 'Wishlist'))
@section('description', \App\Support\Cms::meta('wishlist', 'description', 'The Churpaw products you have saved.'))
@section('content')
<main id="main">@include('partials.page-hero', ['k' => 'wishlist', 'title' => 'Wishlist'])<section class="section"><div class="wrap"><div class="pgrid cols-4" id="wish-grid">
@foreach($products as $product)<x-product-card :product="$product" />
@endforeach</div><p class="muted center" id="wish-empty" hidden><x-cms.t key="wishlist.empty">Your wishlist is empty.</x-cms.t> <a class="link" href="{{ route('shop') }}"><x-cms.t key="wishlist.empty.link">Start shopping</x-cms.t></a></p></div></section></main>
@endsection
