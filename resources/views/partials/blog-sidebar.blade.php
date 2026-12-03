{{-- Blog sidebar: search, recent posts, and either similar posts (single post) or categories (list). --}}
@props(['recent', 'similar' => null, 'tags' => null, 'q' => ''])
<aside class="sidebar" aria-label="Blog sidebar">
  <div class="widget"><x-cms.t key="blog.side.search" tag="h3">Search</x-cms.t>
    <form id="blog-search" action="{{ route('blog.index') }}" method="get" role="search"><input type="search" name="q" value="{{ $q }}" placeholder="Search the blog..." aria-label="Search the blog"><button class="btn btn-sm" aria-label="Search"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button></form></div>
  <div class="widget"><x-cms.t key="blog.side.recent" tag="h3">Recent Posts</x-cms.t>@include('partials.post-mini', ['list' => $recent])</div>
  @if($similar !== null)
    <div class="widget"><x-cms.t key="blog.side.similar" tag="h3">Similar Posts</x-cms.t>@include('partials.post-mini', ['list' => $similar])</div>
  @else
    <div class="widget"><x-cms.t key="blog.side.cats" tag="h3">Categories</x-cms.t><ul class="cats">
      @foreach($tags as $tag => $count)
        <li><a href="{{ route('blog.index', ['cat' => $tag]) }}" @class(['on' => request('cat') === $tag])>{{ $tag }} <em>{{ $count }}</em></a></li>
      @endforeach
    </ul></div>
  @endif
</aside>
