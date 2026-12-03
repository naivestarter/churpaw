@extends('admin.layout')
@section('crumb', 'Messages')
@section('title', $message->subject ?: 'Message from '.$message->name)
@section('actions')
  <a class="btn primary" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.($message->subject ?: 'Your message to Churpaw')) }}"><svg class="i"><use href="#i-reply"/></svg><span class="lbl">Reply by email</span></a>
@endsection
@section('content')
<div class="grid2">
  <div class="card"><p class="msg-body" style="margin:0">{{ $message->message }}</p></div>
  <div class="side-col">
    <div class="card"><h2>Sender</h2>
      <dl class="meta" style="margin:0"><dt>Name</dt><dd>{{ $message->name }}</dd><dt>Email</dt><dd><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd><dt>Received</dt><dd>{{ $message->created_at->format('M j, Y · g:i A') }}</dd></dl></div>
    <div class="card" style="display:grid;gap:.6rem">
      <form method="post" action="{{ route('admin.messages.toggle-read', $message) }}">@csrf @method('PATCH')<button class="btn" style="width:100%">Mark as unread</button></form>
      <form method="post" action="{{ route('admin.messages.destroy', $message) }}" data-confirm="Delete this message?" data-confirm-note="Message from {{ $message->name }} will be removed.">@csrf @method('DELETE')<button class="btn danger" style="width:100%"><svg class="i"><use href="#i-trash"/></svg>Delete message</button></form>
      <a class="btn" href="{{ route('admin.messages.index') }}">← Back to inbox</a>
    </div>
  </div>
</div>
@endsection
