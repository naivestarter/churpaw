@extends('admin.layout')
@section('title', 'Orders')
@section('content')
@php $all = $counts->sum(); @endphp
<form class="toolbar" method="get" role="search">
  <div class="tabs">
    <a class="@if($status === 'all') on @endif" href="{{ route('admin.orders.index', array_filter(['q' => $q])) }}">All ({{ $all }})</a>
    @foreach(\App\Models\Order::STATUSES as $k => $label)<a class="@if($status === $k) on @endif" href="{{ route('admin.orders.index', array_filter(['status' => $k, 'q' => $q])) }}">{{ $label }} ({{ $counts[$k] ?? 0 }})</a>@endforeach
  </div>
  @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
  <div class="search"><svg class="i"><use href="#i-search"/></svg><input type="search" name="q" value="{{ $q }}" placeholder="Order number, name, email, phone…" aria-label="Search orders"></div>
</form>
<div class="card flush">
@if($orders->isEmpty())
  <div class="empty"><svg class="i"><use href="#i-bag"/></svg><h3>{{ $all ? 'No orders found' : 'No orders yet' }}</h3><p>Orders placed at checkout appear here.</p></div>
@else
<table class="t"><tbody>
@foreach($orders as $o)
<tr class="msg-row {{ $o->status === 'pending' ? 'unread' : '' }}">
  <td style="width:28px"><span class="dot {{ $o->status === 'pending' ? '' : 'off' }}" title="{{ $o->status_label }}"></span></td>
  <td style="width:170px"><a href="{{ route('admin.orders.show', $o) }}"><span class="who-n">{{ $o->number }}</span><small class="muted" style="display:block;font-weight:400">{{ $o->created_at->format('j M Y, H:i') }}</small></a></td>
  <td><a href="{{ route('admin.orders.show', $o) }}"><b style="font-weight:600">{{ $o->name }}</b> <span class="muted">— {{ $o->city }}, {{ $o->country }} · {{ $o->items_count }} {{ \Illuminate\Support\Str::plural('line', $o->items_count) }}</span></a></td>
  <td><span class="pill {{ ['pending' => 'sale', 'processing' => 'sale', 'shipped' => 'ok', 'completed' => 'ok'][$o->status] ?? 'draft' }}">{{ $o->status_label }}</span></td>
  <td class="right" style="white-space:nowrap"><b>${{ number_format($o->total, 2) }}</b></td>
</tr>
@endforeach
</tbody></table>
@include('admin.partials.pager', ['p' => $orders])
@endif
</div>
@endsection
