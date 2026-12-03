@extends('admin.layout')
@section('title', 'Pages')
@section('content')
<p class="muted" style="margin:0 0 1.25rem;max-width:62ch">Edit your pages <b>directly on the page</b>: click any heading or paragraph to type, click a photo to replace it, and use the eye on a section to hide it. Nothing goes live until you press <b>Save changes</b>.</p>
@foreach($pages->groupBy('group') as $group => $items)
<h2 class="pg-group">{{ $group }}</h2>
<div class="pgcards">
  @foreach($items as $p)
  <div class="card pgcard">
    <div class="pgcard-h"><h2>{{ $p['label'] }}</h2>
      @if($p['changed'])<span class="pill ok">{{ $p['changed'] }} customised</span>@else<span class="pill draft">Original content</span>@endif</div>
    <p class="muted">{{ $p['blurb'] }}</p>
    <p class="muted small" style="margin:.2rem 0 1rem">@if($p['updated'])Last edited {{ \Illuminate\Support\Carbon::parse($p['updated'])->diffForHumans() }}@else Not edited yet @endif</p>
    <div class="pgcard-f">
      <a class="btn primary" href="{{ route('admin.pages.edit', $p['slug']) }}"><svg class="i"><use href="#i-edit"/></svg>Edit on page</a>
      @if($p['url'])<a class="btn" href="{{ $p['url'] }}" target="_blank" rel="noopener"><svg class="i"><use href="#i-ext"/></svg>View live</a>@endif
      @if($p['changed'])
      <form method="post" action="{{ route('admin.pages.reset', $p['slug']) }}" data-confirm="Restore the original {{ $p['label'] }} page?" data-confirm-note="All text, images and hidden sections you changed on this page go back to the original. Uploaded images are deleted." data-confirm-btn="Restore original">@csrf @method('DELETE')<button class="btn" type="submit">Restore original</button></form>
      @endif
    </div>
  </div>
  @endforeach
</div>
@endforeach
<div class="card" style="margin-top:1.25rem;max-width:62ch"><h2>Good to know</h2>
  <ul class="muted" style="margin:.5rem 0 0;padding-left:1.1rem;line-height:1.7">
    <li>The <b>header menu</b>, <b>logo</b>, <b>footer</b> and the <b>certifications</b> block are shared, so you can edit them from any page{{ $sharedChanged ? ' ('.$sharedChanged.' customised)' : '' }}.</li>
    <li>Anything that comes from your data is not edited here: products, blog posts, cart items and order details. Those have their own screens, and pages that use them show a sample so you can edit the surrounding wording.</li>
    <li>Phone, email, address, opening hours and social links are in <a href="{{ route('admin.settings.edit') }}" style="color:var(--accent-d)">Settings</a>.</li>
  </ul></div>
<style>.pg-group{font-size:.8rem;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin:1.5rem 0 .7rem}.pgcards{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:1rem}.pgcard-h{display:flex;justify-content:space-between;align-items:center;gap:.75rem}.pgcard-f{display:flex;gap:.5rem;flex-wrap:wrap}.pgcard-f form{display:inline}.pgcard p{margin:.5rem 0 0}</style>
@endsection
