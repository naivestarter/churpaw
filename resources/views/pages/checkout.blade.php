@extends('layouts.app')
@section('title', \App\Support\Cms::meta('checkout', 'title', 'Checkout'))
@section('content')
<main id="main">@include('partials.page-hero', ['k' => 'checkout', 'title' => 'Checkout', 'crumbs' => '<a href="'.route('home').'">Home</a><span>›</span><a href="'.route('cart').'">'.e(\App\Support\Cms::get('cart.hero.title') ?? 'Cart').'</a><span>›</span><span>'.e(\App\Support\Cms::get('checkout.hero.title') ?? 'Checkout').'</span>'])
<section class="section tint"><div class="wrap">
  @error('cart')<p class="co-alert" role="alert">{{ $message }}</p>@enderror
  <noscript><p class="co-alert">Checkout needs JavaScript to read your cart. Please turn it on and reload.</p></noscript>
  <form id="checkout-form" class="cart-layout" action="{{ route('checkout.store') }}" method="post" data-checkout novalidate>
    @csrf
    <input type="hidden" name="cart" value="">
    <input type="hidden" name="expected_total" value="">
    <div class="hp" aria-hidden="true"><label>Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="co-main">
      <div class="box"><h2 class="h3"><span class="step">1</span> <x-cms.t key="checkout.step1">Contact</x-cms.t></h2>
        <div class="two"><label><x-cms.t key="checkout.f.name">Full name</x-cms.t><input name="name" type="text" value="{{ old('name') }}" required autocomplete="name" @error('name') aria-invalid="true" @enderror>@error('name')<span class="err">{{ $message }}</span>@enderror</label><label><x-cms.t key="checkout.f.email">Email</x-cms.t><input name="email" type="email" value="{{ old('email') }}" required autocomplete="email" @error('email') aria-invalid="true" @enderror>@error('email')<span class="err">{{ $message }}</span>@enderror</label></div>
        <label><x-cms.t key="checkout.f.phone">Phone</x-cms.t><input name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" placeholder="For delivery updates" @error('phone') aria-invalid="true" @enderror>@error('phone')<span class="err">{{ $message }}</span>@enderror</label>
      </div>
      <div class="box"><h2 class="h3"><span class="step">2</span> <x-cms.t key="checkout.step2">Delivery address</x-cms.t></h2>
        <label><x-cms.t key="checkout.f.address">Street address</x-cms.t><input name="address" type="text" value="{{ old('address') }}" required autocomplete="address-line1" @error('address') aria-invalid="true" @enderror>@error('address')<span class="err">{{ $message }}</span>@enderror</label><label><x-cms.t key="checkout.f.address2">Apartment, suite, landmark (optional)</x-cms.t><input name="address2" type="text" value="{{ old('address2') }}" autocomplete="address-line2" @error('address2') aria-invalid="true" @enderror>@error('address2')<span class="err">{{ $message }}</span>@enderror</label>
        <div class="two"><label><x-cms.t key="checkout.f.city">City</x-cms.t><input name="city" type="text" value="{{ old('city') }}" required autocomplete="address-level2" @error('city') aria-invalid="true" @enderror>@error('city')<span class="err">{{ $message }}</span>@enderror</label><label><x-cms.t key="checkout.f.region">State / region (optional)</x-cms.t><input name="region" type="text" value="{{ old('region') }}" autocomplete="address-level1" @error('region') aria-invalid="true" @enderror>@error('region')<span class="err">{{ $message }}</span>@enderror</label></div>
        <div class="two"><label><x-cms.t key="checkout.f.postal_code">Postal code</x-cms.t><input name="postal_code" type="text" value="{{ old('postal_code') }}" required autocomplete="postal-code" @error('postal_code') aria-invalid="true" @enderror>@error('postal_code')<span class="err">{{ $message }}</span>@enderror</label><label><x-cms.t key="checkout.f.country">Country</x-cms.t><input name="country" type="text" value="{{ old('country') }}" required autocomplete="country-name" @error('country') aria-invalid="true" @enderror>@error('country')<span class="err">{{ $message }}</span>@enderror</label></div>
        <label><x-cms.t key="checkout.f.notes">Delivery notes (optional)</x-cms.t><textarea name="notes" rows="3" maxlength="500" placeholder="Gate code, best time to call…">{{ old('notes') }}</textarea>@error('notes')<span class="err">{{ $message }}</span>@enderror</label>
      </div>
      <div class="box"><h2 class="h3"><span class="step">3</span> <x-cms.t key="checkout.step3">Payment</x-cms.t></h2>
        <label class="radio"><input type="radio" name="payment_method" value="cod" checked><span><x-cms.t key="checkout.cod.title" tag="b">Pay on delivery</x-cms.t><x-cms.t key="checkout.cod.text" tag="small" class="muted">Pay in cash when your order arrives. No card needed.</x-cms.t></span></label>
        @error('payment_method')<span class="err">{{ $message }}</span>@enderror
      </div>
    </div>
    <aside class="box summary" data-summary><x-cms.t key="checkout.summary" tag="h2" class="h3">Your order</x-cms.t><div id="co-lines" aria-live="polite"><p class="muted">Loading…</p></div><div data-totals></div>
      <button class="btn btn-block" type="submit" data-place><x-cms.t key="checkout.place">Place order</x-cms.t></button>
      <x-cms.t key="checkout.note" tag="p" class="muted small center" style="margin:.8rem 0 0" type="inline">By placing your order you agree to be contacted about its delivery.</x-cms.t></aside>
  </form>
  <div class="center" id="co-empty" hidden><x-cms.t key="checkout.empty.title" tag="h2" class="h3">Your cart is empty</x-cms.t><x-cms.t key="checkout.empty.text" tag="p" class="muted">Add a product before checking out.</x-cms.t><a class="btn" href="{{ route('shop') }}"><x-cms.t key="checkout.empty.cta">Start shopping</x-cms.t></a></div>
</div></section></main>
@endsection
