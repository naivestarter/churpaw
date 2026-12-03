<ul class="mini">@foreach($list as $item)
  <li><a class="thumb" href="{{ route('blog.show', $item) }}" tabindex="-1" aria-hidden="true"><img src="{{ asset($item->image) }}" alt="" data-ph="{{ $item->title }}" loading="lazy"></a><div><a href="{{ route('blog.show', $item) }}">{{ $item->title }}</a><small class="muted">{{ $item->published_at->format('M j, Y') }}</small></div></li>
@endforeach</ul>
