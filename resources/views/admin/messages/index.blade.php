@extends('admin.layout')
@section('title', 'Messages')
@section('actions')
@if($unread)<form method="post" action="{{ route('admin.messages.read-all') }}">@csrf<button class="btn"><svg class="i"><use href="#i-check"/></svg><span class="lbl">Mark all as read</span></button></form>@endif
@endsection
@section('content')
<form class="toolbar" method="get" role="search">
  <div class="tabs">@foreach(['all' => 'All ('.$total.')', 'unread' => 'Unread ('.$unread.')'] as $k => $label)<a class="@if($filter === $k) on @endif" href="{{ route('admin.messages.index', array_filter(['filter' => $k === 'all' ? null : $k, 'q' => $q])) }}">{{ $label }}</a>@endforeach</div>
  @if($filter === 'unread')<input type="hidden" name="filter" value="unread">@endif
  <div class="search"><svg class="i"><use href="#i-search"/></svg><input type="search" name="q" value="{{ $q }}" placeholder="Search messages…" aria-label="Search messages"></div>
</form>
<div class="card flush">
@if($messages->isEmpty())
  <div class="empty"><svg class="i"><use href="#i-mail"/></svg><h3>{{ $filter === 'unread' && $q === '' ? 'You are all caught up' : 'No messages found' }}</h3><p>New messages from your contact form appear here.</p></div>
@else
<table class="t"><tbody>
@foreach($messages as $m)
<tr class="msg-row {{ $m->read_at ? '' : 'unread' }}">
  <td style="width:28px"><span class="dot {{ $m->read_at ? 'off' : '' }}" title="{{ $m->read_at ? 'Read' : 'Unread' }}"></span></td>
  <td style="width:210px"><a href="{{ route('admin.messages.show', $m) }}"><span class="who-n">{{ $m->name }}</span><small class="muted" style="display:block;font-weight:400">{{ $m->email }}</small></a></td>
  <td><a href="{{ route('admin.messages.show', $m) }}"><b style="font-weight:{{ $m->read_at ? 500 : 700 }}">{{ $m->subject ?: '(no subject)' }}</b> <span class="muted">— {{ \Illuminate\Support\Str::limit($m->message, 80) }}</span></a></td>
  <td class="right muted small" style="white-space:nowrap">{{ $m->created_at->diffForHumans() }}</td>
  <td><div class="acts"><form method="post" action="{{ route('admin.messages.toggle-read', $m) }}">@csrf @method('PATCH')<button class="btn sm icon" aria-label="{{ $m->read_at ? 'Mark as unread' : 'Mark as read' }}" title="{{ $m->read_at ? 'Mark as unread' : 'Mark as read' }}"><svg class="i"><use href="#i-{{ $m->read_at ? 'mail' : 'check' }}"/></svg></button></form>
    <form method="post" action="{{ route('admin.messages.destroy', $m) }}" data-confirm="Delete this message?" data-confirm-note="Message from {{ $m->name }} will be removed.">@csrf @method('DELETE')<button class="btn sm icon danger" aria-label="Delete" title="Delete"><svg class="i"><use href="#i-trash"/></svg></button></form></div></td>
</tr>
@endforeach
</tbody></table>
@include('admin.partials.pager', ['p' => $messages])
@endif
</div>
@endsection
