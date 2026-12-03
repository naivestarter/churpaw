@extends('admin.layout')
@php $editing = $product->exists; @endphp
@section('crumb', 'Products')
@section('title', $editing ? 'Edit product' : 'New product')
@section('actions')
  @if($editing)<a class="btn" href="{{ route('product.show', $product) }}" target="_blank" rel="noopener"><svg class="i"><use href="#i-eye"/></svg><span class="lbl">View in shop</span></a>@endif
  <button class="btn primary" form="f"><svg class="i"><use href="#i-check"/></svg><span class="lbl">{{ $editing ? 'Save changes' : 'Create product' }}</span></button>
<style>.picks{border:0;padding:0;margin:0 0 1.2rem}.picks legend{font-weight:500;font-size:.88rem;padding:0;margin-bottom:.5rem}.picks legend .hint{display:block;font-weight:400;color:var(--muted);font-size:.8rem}.pickgrid{display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:.6rem}.pickchip{display:inline-flex!important;margin:0!important;cursor:pointer}.pickchip input{position:absolute;opacity:0;width:1px;height:1px}.pickchip span{padding:.4rem .85rem;border:1.5px solid var(--line);border-radius:999px;background:#fff;font-size:.88rem;font-weight:500;transition:background .2s,border-color .2s,color .2s}.pickchip input:checked+span{background:#fde7d0;border-color:var(--accent);color:var(--accent-d)}.pickchip input:focus-visible+span{outline:3px solid var(--accent);outline-offset:2px}.pickchip:hover span{border-color:var(--accent)}</style>
@endsection
@section('content')
<form id="f" method="post" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" data-guard novalidate>
  @csrf @if($editing) @method('PUT') @endif
  <div class="grid2">
    <div>
      <div class="card"><h2>Details</h2>
        <label class="f">Name<input type="text" id="name" name="name" value="{{ old('name', $product->name) }}" maxlength="150" required data-slug-source="#slug" data-initial="{{ $product->name }}" @error('name') aria-invalid="true" @enderror>@error('name')<span class="err">{{ $message }}</span>@enderror</label>
        <div class="slugline" style="margin:-.6rem 0 1.1rem">Web address: <span>/product/</span><input type="text" id="slug" name="slug" value="{{ old('slug', $product->slug) }}" placeholder="auto-generated" aria-label="URL slug">@error('slug')<span class="err" style="flex-basis:100%">{{ $message }}</span>@enderror</div>
        @php $picked = collect(old('category_ids', $product->exists ? $product->terms->pluck('id')->all() : []))->map(fn ($v) => (int) $v)->all(); @endphp
        @foreach([['Categories', 'The kind of product. Shoppers filter the shop by these.', $groups['categories'], 'new_categories', 'Add a new category…', 'category'], ['Pet types', 'Which pets it is for. Used by “Shop by Pets”.', $groups['pets'], 'new_pets', 'Add a new pet type…', 'pet']] as [$title, $hint, $list, $newName, $newHolder, $kind])
        <fieldset class="f picks"><legend>{{ $title }} <span class="hint">{{ $hint }}</span></legend>
          <div class="pickgrid">@forelse($list as $g)<label class="pickchip"><input type="checkbox" name="category_ids[]" value="{{ $g->id }}" @checked(in_array($g->id, $picked))><span>{{ $g->name }}</span></label>@empty<span class="muted small">None yet. Add one below.</span>@endforelse</div>
          <input type="text" name="{{ $newName }}" value="{{ old($newName) }}" placeholder="{{ $newHolder }}" aria-label="{{ $newHolder }}" maxlength="300"><span class="hint" style="display:block;margin-top:.25rem;font-size:.8rem;color:var(--muted)">Separate several with commas. <a href="{{ route('admin.categories.index', ['type' => $kind]) }}" target="_blank" rel="noopener" style="color:var(--accent-d)">Manage {{ strtolower($title) }}</a></span>
        </fieldset>
        @endforeach
        @error('category_ids')<span class="err" style="display:block;margin:-.4rem 0 1rem">{{ $message }}</span>@enderror
        <label class="f">Description <span class="hint">Shown on the product page. Plain text; a blank line starts a new paragraph.</span><textarea name="description" rows="5" maxlength="3000">{{ old('description', $product->description) }}</textarea>@error('description')<span class="err">{{ $message }}</span>@enderror</label>
        <div class="row2">
          <label class="f">Price ($)<input type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}" required @error('price') aria-invalid="true" @enderror>@error('price')<span class="err">{{ $message }}</span>@enderror</label>
          <label class="f">Original price ($) <span class="hint">Optional: fill in to show a “Sale” tag and the crossed-out price.</span><input type="number" step="0.01" min="0" name="compare_price" value="{{ old('compare_price', $product->compare_price) }}" @error('compare_price') aria-invalid="true" @enderror>@error('compare_price')<span class="err">{{ $message }}</span>@enderror</label>
        </div>
      </div>
    </div>
    <div class="side-col">
      <div class="card"><h2>Visibility</h2>
        <div class="swrow"><div><b>Visible in shop</b><small>Turn off to hide without deleting.</small></div><label class="sw"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))><i></i></label></div>
        <div class="swrow"><div><b>Show on home page</b><small>Adds it to “Featured Products”.</small></div><label class="sw"><input type="checkbox" name="featured" value="1" @checked(old('featured', $product->featured))><i></i></label></div>
      </div>
      <div class="card">@include('admin.partials.image-field', ['current' => $product->image, 'name' => 'image', 'label' => 'Product photo', 'hint' => 'Square photos look best.'])</div>
      @if($editing)<div class="card"><h2>Danger zone</h2><p class="muted small" style="margin-top:0">Deleting removes the product from the shop for good.</p><button class="btn danger" form="del" style="width:100%"><svg class="i"><use href="#i-trash"/></svg>Delete product</button></div>@endif
    </div>
  </div>
</form>
@if($editing)<form id="del" method="post" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Delete “{{ $product->name }}”?" data-confirm-note="The product is removed from the shop for good.">@csrf @method('DELETE')</form>@endif
@endsection
