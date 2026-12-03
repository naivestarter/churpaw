{{-- Tag input. $name, $values (array), $label, $suggestions (array), $max, $hint --}}
<div class="f" style="margin-bottom:1.1rem">
  <label for="{{ $name }}-in" style="font-weight:500;font-size:.88rem">{{ $label }}</label>
  @isset($hint)<span class="muted small" style="display:block">{{ $hint }}</span>@endisset
  <input type="hidden" name="{{ $name }}" value="{{ old($name, implode(',', $values)) }}">
  <div class="chips" data-chips="{{ $max ?? 8 }}"><input class="chip-in" id="{{ $name }}-in" type="text" placeholder="Type and press Enter" autocomplete="off"></div>
  @if(! empty($suggestions))<div class="sugg"><span>Existing:</span>@foreach($suggestions as $s)<button type="button" data-tag="{{ $s }}">+ {{ $s }}</button>@endforeach</div>@endif
  @error($name)<span class="err">{{ $message }}</span>@enderror
</div>
