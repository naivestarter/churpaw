@extends('admin.layout')
@section('title', 'Dashboard')
@section('actions')<a class="btn" href="{{ route('home') }}" target="_blank" rel="noopener"><svg class="i"><use href="#i-ext"/></svg><span class="lbl">View website</span></a>@endsection
@section('content')
@php $cards = [
  ['orders', 'New orders', 'i-bag', route('admin.orders.index', ['status' => 'pending']), $stats['orders']['total'] > 0],
  ['products', 'Products', 'i-box', route('admin.products.index'), false],
  ['posts', 'Blog posts', 'i-doc', route('admin.posts.index'), false],
  ['messages', 'Unread messages', 'i-mail', route('admin.messages.index', ['filter' => 'unread']), $stats['messages']['total'] > 0],
  ['subscribers', 'Subscribers', 'i-users', route('admin.subscribers.index'), false],
]; @endphp
<p class="muted" style="margin:0 0 1.25rem">Welcome back, {{ auth()->user()->name }}. Here is what is happening on your website.</p>
<div class="stats">
  @foreach($cards as [$key, $label, $icon, $url, $alert])
  <a class="stat @if($alert) alert @endif" href="{{ $url }}"><div class="ico"><svg class="i"><use href="#{{ $icon }}"/></svg></div><b>{{ number_format($stats[$key]['total']) }}</b><span>{{ $label }} · {{ $stats[$key]['note'] }}</span></a>
  @endforeach
</div>

<div class="grid2">
  <div>
    <div class="card"><div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:.5rem"><h2>Last 14 days</h2>
      <div class="legend"><span><i style="background:var(--accent)"></i>Messages</span><span><i style="background:#8ea6d8"></i>Subscribers</span></div></div>
      <div class="chart" role="img" aria-label="Messages and newsletter sign-ups per day for the last 14 days">
        @foreach($chart as $d)
        <div class="col" data-tip="{{ $d['label'] }}: {{ $d['messages'] }} messages, {{ $d['subscribers'] }} sign-ups"><div class="bars"><div class="bar m" style="height:{{ $d['messages'] ? max(6, round($d['messages'] / $chartMax * 100)) : 2 }}%"></div><div class="bar s" style="height:{{ $d['subscribers'] ? max(6, round($d['subscribers'] / $chartMax * 100)) : 2 }}%"></div></div></div>
        @endforeach
      </div>
      <div class="muted small" style="display:flex;justify-content:space-between;margin-top:.4rem"><span>{{ $chart->first()['label'] }}</span><span>{{ $chart->last()['label'] }}</span></div>
    </div>

    <div class="card flush"><div class="card-h"><h2>Latest messages</h2><a class="btn sm" href="{{ route('admin.messages.index') }}">View all</a></div>
      @if($recentMessages->isEmpty())<div class="empty"><svg class="i"><use href="#i-mail"/></svg><h3>No messages yet</h3><p>Messages from your contact form will appear here.</p></div>
      @else<ul class="list">@foreach($recentMessages as $m)
        <li><span class="dot {{ $m->read_at ? 'off' : '' }}" title="{{ $m->read_at ? 'Read' : 'Unread' }}"></span><div style="min-width:0;flex:1"><a class="t" href="{{ route('admin.messages.show', $m) }}">{{ $m->name }} <span class="muted" style="font-weight:400">— {{ \Illuminate\Support\Str::limit($m->subject ?: $m->message, 60) }}</span></a></div><span class="muted small">{{ $m->created_at->diffForHumans() }}</span></li>
      @endforeach</ul>@endif
    </div>
  </div>

  <div class="side-col">
    <div class="card"><h2>Quick actions</h2><div class="quick">
      <a href="{{ route('admin.pages.edit', 'home') }}"><svg class="i"><use href="#i-edit"/></svg>Edit the home page</a>
      <a href="{{ route('admin.posts.create') }}"><svg class="i"><use href="#i-doc"/></svg>Write a post</a>
      <a href="{{ route('admin.products.create') }}"><svg class="i"><use href="#i-box"/></svg>Add a product</a>
      <a href="{{ route('admin.slides.create') }}"><svg class="i"><use href="#i-image"/></svg>New home slide</a>
      <a href="{{ route('admin.settings.edit') }}"><svg class="i"><use href="#i-cog"/></svg>Contact details</a>
    </div></div>
    <div class="card flush"><div class="card-h"><h2>Recently edited posts</h2></div>
      @if($recentPosts->isEmpty())<div class="empty"><h3>No posts yet</h3><a class="btn primary" href="{{ route('admin.posts.create') }}">Write your first post</a></div>
      @else<ul class="list">@foreach($recentPosts as $p)<li><div style="min-width:0;flex:1"><a class="t" href="{{ route('admin.posts.edit', $p) }}">{{ $p->title }}</a><div class="muted small">{{ $p->updated_at->diffForHumans() }}</div></div><span class="pill {{ $p->is_published ? 'ok' : 'draft' }}">{{ $p->is_published ? 'Published' : 'Draft' }}</span></li>@endforeach</ul>@endif
    </div>
  </div>
</div>
@endsection
