{{-- Live on/off switch: $action, $field (optional), $on, $label, $kind (optional) --}}
<form method="post" action="{{ $action }}" data-toggle="{{ $kind ?? 'switch' }}" class="sw-form">
  @csrf @method('PATCH')
  @isset($field)<input type="hidden" name="field" value="{{ $field }}">@endisset
  <label class="sw" title="{{ $label }}"><input type="checkbox" @checked($on) aria-label="{{ $label }}"><i></i></label>
  <noscript><button class="btn sm">{{ $label }}</button></noscript>
</form>
