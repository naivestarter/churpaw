@extends('admin.layout')
@section('title', 'Home slides')
@section('actions')<a class="btn primary" href="{{ route('admin.slides.create') }}"><svg class="i"><use href="#i-plus"/></svg><span class="lbl">New slide</span></a>@endsection
@section('content')
<p class="muted" style="margin-top:0">The big pictures at the top of your home page. They rotate in the order shown here.</p>
@if($slides->isEmpty())
  <div class="card"><div class="empty"><svg class="i"><use href="#i-image"/></svg><h3>No slides yet</h3><p>Add one to show a large banner on your home page.</p><a class="btn primary" href="{{ route('admin.slides.create') }}">Add a slide</a></div></div>
@else
<div class="card flush"><ul class="list">
@foreach($slides as $s)
<li data-row style="padding:1rem 1.25rem"><img class="thumb" style="width:120px;height:68px" src="{{ asset($s->image) }}" alt="" loading="lazy">
  <div style="min-width:0;flex:1"><a class="t" href="{{ route('admin.slides.edit', $s) }}">{{ $s->title }}</a><div class="muted small">{{ \Illuminate\Support\Str::limit($s->text, 90) }}@if($s->button_label) · Button: {{ $s->button_label }}@endif</div></div>
  @include('admin.partials.switch', ['action' => route('admin.slides.toggle', $s), 'on' => $s->is_active, 'label' => 'Show on home page'])
  <div class="acts">
    @foreach(['up' => $loop->first, 'down' => $loop->last] as $dir => $disabled)
    <form method="post" action="{{ route('admin.slides.move', $s) }}">@csrf<input type="hidden" name="dir" value="{{ $dir }}"><button class="btn sm icon" @disabled($disabled) aria-label="Move {{ $dir }}"><svg class="i"><use href="#i-{{ $dir }}"/></svg></button></form>
    @endforeach
    <a class="btn sm icon" href="{{ route('admin.slides.edit', $s) }}" aria-label="Edit"><svg class="i"><use href="#i-edit"/></svg></a>
    <form method="post" action="{{ route('admin.slides.destroy', $s) }}" data-confirm="Delete this slide?" data-confirm-note="“{{ $s->title }}” is removed from the home page.">@csrf @method('DELETE')<button class="btn sm icon danger" aria-label="Delete"><svg class="i"><use href="#i-trash"/></svg></button></form>
  </div></li>
@endforeach
</ul></div>
@endif
@endsection
