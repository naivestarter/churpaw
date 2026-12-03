@extends('admin.layout')
@section('title', 'Sales')
@section('actions')<a class="btn primary" href="{{ route('admin.sales.create') }}"><svg class="i"><use href="#i-plus"/></svg><span class="lbl">New sale</span></a>@endsection
@section('content')
<p class="muted" style="margin-top:0;max-width:70ch">Timed discounts. Sales may overlap: the <b>earliest-started live sale</b> drives the home page countdown and sale block, while shoppers always get the <b>largest discount</b> that any live sale gives a product.</p>
@if($sales->isEmpty())
  <div class="card"><div class="empty"><svg class="i"><use href="#i-tag"/></svg><h3>No sales yet</h3><p>Create one to show a countdown and discounted prices on your website.</p><a class="btn primary" href="{{ route('admin.sales.create') }}">Create a sale</a></div></div>
@else
<div class="card flush"><ul class="list">
@foreach($sales as $s)
@php $st = $s->status; @endphp
<li data-row style="padding:1rem 1.25rem">
  <div style="min-width:0;flex:1"><a class="t" href="{{ route('admin.sales.edit', $s) }}">{{ $s->name }}</a>
    <div class="muted small">{{ rtrim(rtrim(number_format($s->discount_percent, 2), '0'), '.') }}% off · {{ $s->products_count }} {{ \Illuminate\Support\Str::plural('product', $s->products_count) }} · {{ $s->starts_at->format('j M Y, H:i') }} → {{ $s->ends_at->format('j M Y, H:i') }}</div></div>
  @if($featuredId === $s->id)<span class="pill sale" title="Drives the home page countdown">Featured</span>@endif
  <span class="pill {{ $st === 'live' ? 'ok' : ($st === 'scheduled' ? 'sale' : 'draft') }}">{{ ['live' => 'Live', 'scheduled' => 'Scheduled', 'ended' => 'Ended', 'off' => 'Switched off'][$st] }}</span>
  @include('admin.partials.switch', ['action' => route('admin.sales.toggle', $s), 'on' => $s->is_active, 'label' => 'Sale on/off'])
  <div class="acts"><a class="btn sm icon" href="{{ route('admin.sales.edit', $s) }}" aria-label="Edit"><svg class="i"><use href="#i-edit"/></svg></a>
    <form method="post" action="{{ route('admin.sales.destroy', $s) }}" data-confirm="Delete this sale?" data-confirm-note="“{{ $s->name }}” stops immediately. Product prices go back to normal unless another sale applies.">@csrf @method('DELETE')<button class="btn sm icon danger" aria-label="Delete"><svg class="i"><use href="#i-trash"/></svg></button></form></div>
</li>
@endforeach
</ul></div>
@endif
@endsection
