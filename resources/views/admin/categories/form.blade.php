@extends('admin.layout')
@php $editing = $category->exists; $isPet = $category->type === 'pet'; $noun = $isPet ? 'pet type' : 'category'; @endphp
@section('crumb', $isPet ? 'Pet types' : 'Categories')
@section('title', $editing ? 'Edit '.$noun : 'New '.$noun)
@section('actions')
  @if($editing)<a class="btn" href="{{ $category->shopUrl() }}" target="_blank" rel="noopener"><svg class="i"><use href="#i-eye"/></svg><span class="lbl">View in shop</span></a>@endif
  <button class="btn primary" form="f"><svg class="i"><use href="#i-check"/></svg><span class="lbl">{{ $editing ? 'Save changes' : 'Create '.$noun }}</span></button>
@endsection
@section('content')
<form id="f" method="post" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data" data-guard novalidate>
  @csrf @if($editing) @method('PUT') @else<input type="hidden" name="type" value="{{ $category->type }}">@endif
  <div class="grid2">
    <div>
      <div class="card"><h2>Details</h2>
        <label class="f">Name<input type="text" id="name" name="name" value="{{ old('name', $category->name) }}" maxlength="80" required data-slug-source="#slug" data-initial="{{ $category->name }}" placeholder="{{ $isPet ? 'Dogs' : 'Pet Beds' }}" @error('name') aria-invalid="true" @enderror>@error('name')<span class="err">{{ $message }}</span>@enderror</label>
        <div class="slugline" style="margin:-.6rem 0 1.1rem">Shop link: <span>{{ $isPet ? '/shop?pet=' : '/shop?cat=' }}</span><input type="text" id="slug" name="slug" value="{{ old('slug', $category->slug) }}" placeholder="auto-generated" aria-label="URL slug">@error('slug')<span class="err" style="display:block">{{ $message }}</span>@enderror</div>
        <p class="muted small" style="margin:0">Type: <b>{{ $isPet ? 'Pet type' : 'Category' }}</b>. @if($isPet)Used by “Shop by Pets” and the pet filter.@else Used as a product category and, if switched on, as a home page card.@endif</p>
      </div>
      @if($editing)<div class="card flush"><div class="card-h"><h2>Products in this {{ $noun }}</h2><span class="muted small">Assign on each product’s page</span></div>
        @if($products->isEmpty())<div class="empty"><h3>No products yet</h3><p>Open a product and tick “{{ $category->name }}”.</p><a class="btn" href="{{ route('admin.products.index') }}">Go to products</a></div>
        @else<ul class="list">@foreach($products as $p)<li><img class="thumb" style="width:40px;height:40px" src="{{ asset($p->image) }}" alt="" loading="lazy"><div style="min-width:0;flex:1"><a class="t" href="{{ route('admin.products.edit', $p) }}">{{ $p->name }}</a></div>@unless($p->is_active)<span class="pill draft">Hidden</span>@endunless</li>@endforeach</ul>@endif
      </div>@endif
    </div>
    <div class="side-col">
      <div class="card"><div class="swrow" style="padding-top:0"><div><b>Visible in the shop</b><small>Turn off to hide it everywhere.</small></div><label class="sw"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))><i></i></label></div>
        @unless($isPet)<div class="swrow"><div><b>Show on the home page</b><small>As a card in “Tailor Your Pet Experience”.</small></div><label class="sw"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $category->is_featured))><i></i></label></div>@endunless</div>
      <div class="card">@include('admin.partials.image-field', ['current' => $category->image, 'name' => 'image', 'label' => $isPet ? 'Round photo' : 'Card photo', 'hint' => $isPet ? 'Shown in a circle on the home page. Square photos work best.' : 'Shown on the home page card. Landscape, around 800×600.'])</div>
    </div>
  </div>
</form>
@endsection
