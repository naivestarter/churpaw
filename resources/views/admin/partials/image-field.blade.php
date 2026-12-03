{{-- Drag & drop image field. $current (path or null), $name, $label, $hint --}}
@php $has = $current && ! str_contains($current, 'placeholder') && ! str_contains($current, 'page-hero'); @endphp
<div class="imgfield">
  <label class="f" style="margin-bottom:.5rem">{{ $label ?? 'Image' }} @isset($hint)<span class="hint">{{ $hint }}</span>@endisset</label>
  <div class="drop" data-drop>
    <img src="{{ $has ? asset($current) : '' }}" data-orig="{{ $has ? asset($current) : '' }}" alt="" @unless($has) hidden @endunless>
    <div class="ph" @if($has) hidden @endif><svg class="i"><use href="#i-upload"/></svg><p><b>Drop an image here</b><br><span class="muted small">or click to browse · JPG, PNG, WebP · max 4 MB</span></p></div>
    <input type="file" name="{{ $name ?? 'image' }}" accept="image/jpeg,image/png,image/webp,image/gif" aria-label="{{ $label ?? 'Image' }}">
  </div>
  @if($has && ($removable ?? true))<label class="rm" data-remove><input type="checkbox" name="remove_image" value="1" style="width:auto;margin:0"> Remove this image</label>@endif
  @error($name ?? 'image')<span class="err">{{ $message }}</span>@enderror
</div>
