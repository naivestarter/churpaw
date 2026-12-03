@extends('layouts.app')
@section('title', $post->title)
@section('description', $post->excerpt)
@section('content')
@isset($preview)<div style="background:#fff0c9;color:#6b4e0a;text-align:center;padding:.6rem 1rem;font-size:.9rem;position:relative;z-index:60"><b>Preview.</b> @unless($post->is_published) This post is a draft and is not visible to visitors. @else This is how visitors see the post. @endunless <a href="{{ route('admin.posts.edit', $post) }}" style="text-decoration:underline">Back to editing</a></div>@endisset
<main id="main">@include('partials.page-hero', ['k' => 'post', 'title' => $post->title, 'crumbs' => '<a href="'.route('home').'">Home</a><span>›</span><a href="'.route('blog.index').'">'.e(\App\Support\Cms::get('blog.hero.title') ?? 'Blog').'</a><span>›</span><span>'.e($post->title).'</span>', 'editableTitle' => false])
<section class="section"><div class="wrap shop">
  @include('partials.blog-sidebar', ['recent' => $recent, 'similar' => $similar])
  <article class="post-single">
    <div class="rounded"><img src="{{ asset($post->image) }}" alt="{{ $post->title }}" data-ph="{{ $post->title }}"></div>
    <p class="meta muted"><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('M j, Y') }}</time><span>·</span><span>{{ $post->readingMinutes() }} <x-cms.t key="post.minread">min read</x-cms.t></span></p>
    <div class="prose">{!! $post->body !!}</div>
    <p class="post-tags"><x-cms.t key="post.tags" tag="b">Tags:</x-cms.t> @foreach($post->tags as $tag)<a href="{{ route('blog.index', ['cat' => $tag]) }}">{{ $tag }}</a>@endforeach</p>
    <nav class="post-nav" aria-label="More posts">
      @if($newer)<a class="prev" href="{{ route('blog.show', $newer) }}"><x-cms.t key="post.newer" tag="small">← Newer post</x-cms.t><span>{{ $newer->title }}</span></a>@else<span></span>@endif
      @if($older)<a class="next" href="{{ route('blog.show', $older) }}"><x-cms.t key="post.older" tag="small">Older post →</x-cms.t><span>{{ $older->title }}</span></a>@else<span></span>@endif
    </nav>
    <p class="center"><x-cms.link key="post.back" :href="route('blog.index')" class="btn btn-ghost dark">Back to all posts</x-cms.link></p>
  </article></div></section></main>
@endsection
