@extends('admin.layout')
@section('crumb', 'Orders')
@section('title', 'Order '.$order->number)
@section('actions')<a class="btn primary" href="mailto:{{ $order->email }}?subject={{ rawurlencode('Your Churpaw order '.$order->number) }}"><svg class="i"><use href="#i-reply"/></svg><span class="lbl">Email customer</span></a>@endsection
@section('content')
<div class="grid2">
  <div>
    <div class="card flush"><div class="card-h"><h2>Items</h2><span class="muted small">Placed {{ $order->created_at->format('j M Y, H:i') }}</span></div>
      <table class="t"><tbody>
      @foreach($order->items as $i)
        <tr><td style="width:64px"><img class="thumb" style="width:48px;height:48px" src="{{ asset($i->image ?: 'img/product-placeholder.jpg') }}" alt="" loading="lazy"></td>
          <td>@if($i->product)<a href="{{ route('admin.products.edit', $i->product) }}">{{ $i->name }}</a>@else{{ $i->name }}@endif<small class="muted" style="display:block">${{ number_format($i->unit_price, 2) }} each @if($i->discount_percent)· <del>${{ number_format($i->original_price, 2) }}</del> sale −{{ rtrim(rtrim(number_format($i->discount_percent, 2), '0'), '.') }}%@endif</small></td>
          <td class="muted" style="white-space:nowrap">× {{ $i->quantity }}</td><td class="right" style="white-space:nowrap"><b>${{ number_format($i->line_total, 2) }}</b></td></tr>
      @endforeach
      </tbody></table>
      <div style="padding:1rem 1.25rem;display:grid;gap:.35rem;margin-left:auto;max-width:320px">
        <div style="display:flex;justify-content:space-between"><span class="muted">Items</span><span>${{ number_format($order->subtotal, 2) }}</span></div>
        @if($order->discount_total > 0)<div style="display:flex;justify-content:space-between;color:var(--ok)"><span>Sale savings (already applied)</span><span>−${{ number_format($order->discount_total, 2) }}</span></div>@endif
        <div style="display:flex;justify-content:space-between"><span class="muted">Shipping</span><span>{{ $order->shipping > 0 ? '$'.number_format($order->shipping, 2) : 'Free' }}</span></div>
        <div style="display:flex;justify-content:space-between;border-top:1px solid var(--line);padding-top:.5rem;font-size:1.1rem"><b>Total</b><b>${{ number_format($order->total, 2) }}</b></div>
      </div>
    </div>
    @if($order->notes)<div class="card"><h2>Delivery notes</h2><p class="msg-body" style="margin:.4rem 0 0">{{ $order->notes }}</p></div>@endif
  </div>
  <div class="side-col">
    <div class="card"><h2>Status</h2>
      <form method="post" action="{{ route('admin.orders.status', $order) }}" style="display:flex;gap:.5rem;margin-top:.5rem">@csrf @method('PATCH')
        <select name="status" aria-label="Order status">@foreach(\App\Models\Order::STATUSES as $k => $label)<option value="{{ $k }}" @selected($order->status === $k)>{{ $label }}</option>@endforeach</select>
        <button class="btn primary">Update</button></form>
      <p class="muted small" style="margin:.7rem 0 0">Payment: pay on delivery ({{ $order->payment_method }}).</p></div>
    <div class="card"><h2>Customer</h2>
      <dl class="meta" style="margin:0"><dt>Name</dt><dd>{{ $order->name }}</dd><dt>Email</dt><dd><a href="mailto:{{ $order->email }}">{{ $order->email }}</a></dd><dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $order->phone) }}">{{ $order->phone }}</a></dd></dl></div>
    <div class="card"><h2>Deliver to</h2><p style="margin:.4rem 0 0;line-height:1.6">{{ $order->address }}@if($order->address2)<br>{{ $order->address2 }}@endif<br>{{ $order->city }}@if($order->region), {{ $order->region }}@endif {{ $order->postal_code }}<br>{{ $order->country }}</p></div>
    <a class="btn" href="{{ route('admin.orders.index') }}">← All orders</a>
  </div>
</div>
@endsection
