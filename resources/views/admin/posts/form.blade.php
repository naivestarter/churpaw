@extends('admin.layout')
@php $editing = $post->exists; @endphp
@section('crumb', 'Blog posts')
@section('title', $editing ? 'Edit post' : 'New post')
@section('actions')
  @if($editing)<a class="btn" href="{{ route('admin.posts.preview', $post) }}" target="_blank" rel="noopener"><svg class="i"><use href="#i-eye"/></svg><span class="lbl">Preview</span></a>@endif
  <button class="btn primary" form="f"><svg class="i"><use href="#i-check"/></svg><span class="lbl">{{ $editing ? 'Save changes' : 'Save post' }}</span></button>
@endsection
@section('content')
<form id="f" method="post" action="{{ $editing ? route('admin.posts.update', $post) : route('admin.posts.store') }}" enctype="multipart/form-data" data-guard novalidate>
  @csrf @if($editing) @method('PUT') @endif
  <div class="grid2">
    <div>
      <div class="card">
        <label class="f">Title<input type="text" id="title" name="title" value="{{ old('title', $post->title) }}" maxlength="150" required placeholder="A headline people will click" style="font-size:1.15rem;font-weight:600" data-slug-source="#slug" data-initial="{{ $post->title }}" @error('title') aria-invalid="true" @enderror>@error('title')<span class="err">{{ $message }}</span>@enderror</label>
        <div class="slugline" style="margin:-.6rem 0 1.1rem">Web address: <span>/blog/</span><input type="text" id="slug" name="slug" value="{{ old('slug', $post->slug) }}" placeholder="auto-generated" aria-label="URL slug">@error('slug')<span class="err" style="flex-basis:100%">{{ $message }}</span>@enderror</div>
        <label class="f" style="margin-bottom:0">Body</label>
        <textarea name="body" data-editor placeholder="Start writing your post…">{{ old('body', $post->body) }}</textarea>
        @error('body')<span class="err">{{ $message }}</span>@enderror
      </div>
      <div class="card"><label class="f" style="margin-bottom:.5rem">Summary <span class="counter"></span><span class="hint">Shown on the blog list and in search results.</span><textarea id="excerpt" name="excerpt" rows="3" maxlength="320" data-max="300" @error('excerpt') aria-invalid="true" @enderror>{{ old('excerpt', $post->excerpt) }}</textarea>@error('excerpt')<span class="err">{{ $message }}</span>@enderror</label>
        <button type="button" class="btn sm" data-excerpt-from="#excerpt">Create from the first lines of the post</button></div>
    </div>
    <div class="side-col">
      <div class="card"><h2>Publish</h2>
        <div class="swrow"><div><b>Published</b><small>Off keeps it as a private draft.</small></div><label class="sw"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $post->is_published))><i></i></label></div>
        <label class="f" style="margin:.6rem 0 0">Date<span class="hint">A future date schedules the post.</span><input type="date" name="published_at" value="{{ old('published_at', optional($post->published_at)->format('Y-m-d')) }}" required @error('published_at') aria-invalid="true" @enderror>@error('published_at')<span class="err">{{ $message }}</span>@enderror</label>
      </div>
      <div class="card">@include('admin.partials.chips', ['name' => 'tags', 'values' => $post->tags ?? [], 'label' => 'Tags', 'hint' => 'Used for the blog categories and “similar posts”.', 'suggestions' => $suggestions, 'max' => 6])</div>
      <div class="card">@include('admin.partials.image-field', ['current' => $post->image, 'name' => 'image', 'label' => 'Featured image', 'hint' => 'Wide photos (16:9) look best.'])</div>
      @if($editing)<div class="card"><h2>Danger zone</h2><button class="btn danger" form="del" style="width:100%"><svg class="i"><use href="#i-trash"/></svg>Delete post</button></div>@endif
    </div>
  </div>
</form>
@if($editing)<form id="del" method="post" action="{{ route('admin.posts.destroy', $post) }}" data-confirm="Delete “{{ $post->title }}”?" data-confirm-note="The post is removed for good.">@csrf @method('DELETE')</form>@endif
@endsection
