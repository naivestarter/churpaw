@extends('admin.layout')
@section('title', 'Blog posts')
@section('actions')<a class="btn primary" href="{{ route('admin.posts.create') }}"><svg class="i"><use href="#i-plus"/></svg><span class="lbl">New post</span></a>@endsection
@section('content')
<form class="toolbar" method="get" role="search">
  <div class="tabs" role="tablist">@foreach(['all' => 'All', 'published' => 'Published', 'draft' => 'Drafts'] as $k => $label)<a class="@if($status === $k) on @endif" href="{{ route('admin.posts.index', array_filter(['status' => $k === 'all' ? null : $k, 'q' => $q])) }}">{{ $label }} <span class="muted">{{ $counts[$k] }}</span></a>@endforeach</div>
  @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
  <div class="search"><svg class="i"><use href="#i-search"/></svg><input type="search" name="q" value="{{ $q }}" placeholder="Search posts…" aria-label="Search posts"></div>
</form>
<div class="card flush">
@if($posts->isEmpty())
  <div class="empty"><svg class="i"><use href="#i-doc"/></svg><h3>{{ $q !== '' || $status !== 'all' ? 'No posts found' : 'No posts yet' }}</h3><p>Share news, care guides and stories with your customers.</p><a class="btn primary" href="{{ route('admin.posts.create') }}">Write a post</a></div>
@else
<table class="t"><thead><tr><th>Post</th><th class="hide-m">Tags</th><th class="hide-m">Date</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($posts as $p)
<tr data-row>
  <td><div class="cell"><img class="thumb" src="{{ asset($p->image) }}" alt="" loading="lazy"><div style="min-width:0"><a href="{{ route('admin.posts.edit', $p) }}">{{ $p->title }}</a><small>{{ \Illuminate\Support\Str::limit($p->excerpt, 70) }}</small></div></div></td>
  <td class="hide-m">@foreach($p->tags as $t)<span class="pill">{{ $t }}</span> @endforeach</td>
  <td class="hide-m muted">{{ $p->published_at->format('M j, Y') }}@if($p->is_published && $p->published_at->isFuture()) <span class="pill draft">Scheduled</span>@endif</td>
  <td><div style="display:flex;align-items:center;gap:.6rem">@include('admin.partials.switch', ['action' => route('admin.posts.toggle', $p), 'on' => $p->is_published, 'label' => 'Published', 'kind' => 'status'])<span class="pill {{ $p->is_published ? 'ok' : 'draft' }}" data-status>{{ $p->is_published ? 'Published' : 'Draft' }}</span></div></td>
  <td><div class="acts"><a class="btn sm icon" href="{{ route('admin.posts.preview', $p) }}" target="_blank" rel="noopener" aria-label="Preview" title="Preview"><svg class="i"><use href="#i-eye"/></svg></a>
    <a class="btn sm icon" href="{{ route('admin.posts.edit', $p) }}" aria-label="Edit {{ $p->title }}" title="Edit"><svg class="i"><use href="#i-edit"/></svg></a>
    <form method="post" action="{{ route('admin.posts.destroy', $p) }}" data-confirm="Delete “{{ $p->title }}”?" data-confirm-note="The post is removed for good.">@csrf @method('DELETE')<button class="btn sm icon danger" aria-label="Delete {{ $p->title }}" title="Delete"><svg class="i"><use href="#i-trash"/></svg></button></form></div></td>
</tr>
@endforeach
</tbody></table>
@include('admin.partials.pager', ['p' => $posts])
@endif
</div>
@endsection
