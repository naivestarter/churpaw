@extends('layouts.app')
@section('title', 'Order '.$order->number)
@push('head')<meta name="robots" content="noindex,nofollow">@endpush
@section('content')
<main id="main">@include('partials.page-hero', ['k' => 'order', 'title' => 'Thank You!', 'crumbs' => '<a href="'.route('home').'">Home</a><span>›</span><span>Order placed</span>'])
<section class="section tint" data-clear-cart><div class="wrap narrow">
  <div class="box done">
    <span class="done-ico"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>
    <x-cms.t key="order.title" tag="h2">Your order is confirmed</x-cms.t>
    <p class="muted"><x-cms.t key="order.label">Order</x-cms.t> <b>{{ $order->number }}</b> · <x-cms.t key="order.placed">placed</x-cms.t> {{ $order->created_at->format('j M Y, H:i') }}.</p><x-cms.t key="order.intro" tag="p" class="muted" type="inline">We will call you on the phone number you gave us to arrange delivery. Please keep this page or your order number.</x-cms.t>
    <div class="done-grid">
      <div><x-cms.t key="order.deliver" tag="h3">Delivering to</x-cms.t><p>{{ $order->name }}<br>{{ $order->address }}@if($order->address2)<br>{{ $order->address2 }}@endif<br>{{ $order->city }}@if($order->region), {{ $order->region }}@endif {{ $order->postal_code }}<br>{{ $order->country }}</p></div>
      <div><x-cms.t key="order.payment" tag="h3">Payment</x-cms.t><p><x-cms.t key="order.cod">Pay on delivery</x-cms.t><br><span class="muted">${{ number_format($order->total, 2) }} <x-cms.t key="order.due">due when your order arrives.</x-cms.t></span></p><x-cms.t key="order.confirmation" tag="h3">Confirmation</x-cms.t><p class="muted">{{ $order->email }}</p></div>
    </div>
    <ul class="co-lines">@foreach($order->items as $i)<li><span class="co-thumb"><img src="{{ asset($i->image ?: 'img/product-placeholder.jpg') }}" alt="" data-ph="{{ $i->name }}"></span><span class="co-name">{{ $i->name }}<small class="muted">Qty {{ $i->quantity }} × ${{ number_format($i->unit_price, 2) }}@if($i->discount_percent) <del>${{ number_format($i->original_price, 2) }}</del>@endif</small></span><b>${{ number_format($i->line_total, 2) }}</b></li>@endforeach</ul>
    <dl class="totals"><div><x-cms.t key="order.t.items" tag="dt">Items</x-cms.t><dd>${{ number_format($order->subtotal, 2) }}</dd></div>@if($order->discount_total > 0)<div class="save"><x-cms.t key="order.t.savings" tag="dt">Sale savings</x-cms.t><dd>−${{ number_format($order->discount_total, 2) }}</dd></div>@endif<div><x-cms.t key="order.t.shipping" tag="dt">Shipping</x-cms.t><dd>{{ $order->shipping > 0 ? '$'.number_format($order->shipping, 2) : 'Free' }}</dd></div><div class="grand"><x-cms.t key="order.t.total" tag="dt">Total</x-cms.t><dd>${{ number_format($order->total, 2) }}</dd></div></dl>
    <p class="center" style="margin:1.5rem 0 0"><x-cms.link key="order.continue" :href="route('shop')" class="btn">Continue shopping</x-cms.link>@if(\App\Support\Cms::editing())<x-cms.manage :href="route('admin.orders.index')" label="Sample order shown. Real orders are in Orders" />@endif</p>
  </div></div></section></main>
@endsection
