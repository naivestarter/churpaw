@extends('layouts.app')
@section('title', \App\Support\Cms::meta('blog', 'title', 'Blog'))
@section('description', \App\Support\Cms::meta('blog', 'description', 'Stories, care tips and news from the Churpaw team.'))
@section('content')
<main id="main">@include('partials.page-hero', ['k' => 'blog', 'title' => 'Blog'])
<section class="section"><div class="wrap shop">
  @include('partials.blog-sidebar', ['recent' => $recent, 'tags' => $tags, 'q' => $q])
  <div>
    @if($q !== '' || $cat !== '')
      <p class="muted" role="status">{{ $posts->count() }} {{ \Illuminate\Support\Str::plural('post', $posts->count()) }} for {{ collect([$q !== '' ? '“'.$q.'”' : null, $cat !== '' ? 'tag '.$cat : null])->filter()->implode(' in ') }}</p>
    @endif
    <div class="posts" id="blog-grid">
      @foreach($posts as $post)
      <article class="post">
        <a class="rounded" href="{{ route('blog.show', $post) }}" tabindex="-1" aria-hidden="true"><img src="{{ asset($post->image) }}" alt="" data-ph="{{ $post->title }}" loading="lazy"></a>
        <p class="muted small">{{ $post->published_at->format('M j, Y') }} · {{ implode(', ', $post->tags) }}</p>
        <h3><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></h3><p>{{ $post->excerpt }}</p><a class="link" href="{{ route('blog.show', $post) }}">Read more</a>
      </article>
      @endforeach
    </div>
    @if($posts->isEmpty())<p class="muted center" id="blog-none"><x-cms.t key="blog.none">No posts matched your search.</x-cms.t> <a class="link" href="{{ route('blog.index') }}"><x-cms.t key="blog.none.link">Show all posts</x-cms.t></a></p>@endif
  </div></div></section></main>
@endsection
