@extends('admin.layout')
@section('title', 'Subscribers')
@section('actions')@if($total)<a class="btn" href="{{ route('admin.subscribers.export') }}"><svg class="i"><use href="#i-download"/></svg><span class="lbl">Export CSV</span></a>@endif @endsection
@section('content')
<form class="toolbar" method="get" role="search"><div class="search"><svg class="i"><use href="#i-search"/></svg><input type="search" name="q" value="{{ $q }}" placeholder="Search email addresses…" aria-label="Search subscribers"></div><span class="muted">{{ number_format($total) }} {{ \Illuminate\Support\Str::plural('subscriber', $total) }}</span></form>
<div class="card flush">
@if($subscribers->isEmpty())
  <div class="empty"><svg class="i"><use href="#i-users"/></svg><h3>{{ $q !== '' ? 'No one matches that search' : 'No subscribers yet' }}</h3><p>People who sign up through the website pop-up are listed here.</p></div>
@else
<table class="t"><thead><tr><th>Email</th><th>Subscribed</th><th></th></tr></thead><tbody>
@foreach($subscribers as $s)
<tr><td><b style="font-weight:500">{{ $s->email }}</b></td><td class="muted">{{ $s->created_at->format('M j, Y') }}</td>
  <td><div class="acts"><form method="post" action="{{ route('admin.subscribers.destroy', $s) }}" data-confirm="Remove {{ $s->email }}?" data-confirm-note="They will no longer be on your list." data-confirm-btn="Remove">@csrf @method('DELETE')<button class="btn sm icon danger" aria-label="Remove {{ $s->email }}" title="Remove"><svg class="i"><use href="#i-trash"/></svg></button></form></div></td></tr>
@endforeach
</tbody></table>
@include('admin.partials.pager', ['p' => $subscribers])
@endif
</div>
@endsection
