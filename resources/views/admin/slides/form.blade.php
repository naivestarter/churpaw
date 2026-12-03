@extends('admin.layout')
@php $editing = $slide->exists; @endphp
@section('crumb', 'Home slides')
@section('title', $editing ? 'Edit slide' : 'New slide')
@section('actions')<button class="btn primary" form="f"><svg class="i"><use href="#i-check"/></svg><span class="lbl">{{ $editing ? 'Save changes' : 'Create slide' }}</span></button>@endsection
@section('content')
<form id="f" method="post" action="{{ $editing ? route('admin.slides.update', $slide) : route('admin.slides.store') }}" enctype="multipart/form-data" data-guard novalidate>
  @csrf @if($editing) @method('PUT') @endif
  <div class="grid2">
    <div>
      <div class="card"><h2>Slide text</h2>
        <label class="f">Headline<input type="text" name="title" value="{{ old('title', $slide->title) }}" maxlength="120" required @error('title') aria-invalid="true" @enderror>@error('title')<span class="err">{{ $message }}</span>@enderror</label>
        <label class="f">Sub-heading <span class="counter"></span><textarea name="text" rows="2" maxlength="320" data-max="300">{{ old('text', $slide->text) }}</textarea>@error('text')<span class="err">{{ $message }}</span>@enderror</label>
        <div class="row2">
          <label class="f">Button label<input type="text" name="button_label" value="{{ old('button_label', $slide->button_label) }}" maxlength="40" placeholder="Shop Now" @error('button_label') aria-invalid="true" @enderror>@error('button_label')<span class="err">{{ $message }}</span>@enderror</label>
          <label class="f">Button opens<input type="text" name="button_url" value="{{ old('button_url', $slide->button_url) }}" placeholder="/shop" @error('button_url') aria-invalid="true" @enderror><span class="hint">A page like <code>/shop</code> or <code>/about</code>, or a full https:// link.</span>@error('button_url')<span class="err">{{ $message }}</span>@enderror</label>
        </div>
      </div>
    </div>
    <div class="side-col">
      <div class="card"><div class="swrow" style="padding-top:0"><div><b>Show on home page</b><small>Turn off to keep it for later.</small></div><label class="sw"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $slide->is_active ?? true))><i></i></label></div></div>
      <div class="card">@include('admin.partials.image-field', ['current' => $slide->image, 'name' => 'image', 'label' => 'Background photo', 'hint' => 'Wide landscape photo, at least 1600 px across.', 'removable' => false])</div>
    </div>
  </div>
</form>
@endsection
