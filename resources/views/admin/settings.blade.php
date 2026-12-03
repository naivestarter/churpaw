@extends('admin.layout')
@section('title', 'Website settings')
@section('actions')<button class="btn primary" form="f"><svg class="i"><use href="#i-check"/></svg><span class="lbl">Save settings</span></button>@endsection
@section('content')
@php $field = fn ($k) => old($k, $settings[$k] ?? ''); @endphp
<form id="f" method="post" action="{{ route('admin.settings.update') }}" data-guard novalidate>
  @csrf @method('PUT')
  <div style="max-width:760px">
    <p class="muted" style="margin-top:0">These details appear in the top bar, footer and contact page of your website.</p>
    <div class="card"><h2>Contact details</h2>
      <div class="row2">
        <label class="f">Phone<input type="text" name="phone" value="{{ $field('phone') }}" required @error('phone') aria-invalid="true" @enderror>@error('phone')<span class="err">{{ $message }}</span>@enderror</label>
        <label class="f">Email<input type="email" name="email" value="{{ $field('email') }}" required @error('email') aria-invalid="true" @enderror>@error('email')<span class="err">{{ $message }}</span>@enderror</label>
      </div>
      <label class="f">Address<input type="text" name="address" value="{{ $field('address') }}" required @error('address') aria-invalid="true" @enderror>@error('address')<span class="err">{{ $message }}</span>@enderror</label>
      <label class="f" style="margin-bottom:0">Opening hours<input type="text" name="hours" value="{{ $field('hours') }}" @error('hours') aria-invalid="true" @enderror>@error('hours')<span class="err">{{ $message }}</span>@enderror</label>
    </div>
    <div class="card"><h2>WhatsApp button</h2>
      <label class="f" style="margin-bottom:0">WhatsApp number<span class="hint">With country code, no spaces or +. Example: 9779801234567. The green chat button opens this number.</span><input type="text" name="whatsapp" value="{{ $field('whatsapp') }}" required inputmode="numeric" @error('whatsapp') aria-invalid="true" @enderror>@error('whatsapp')<span class="err">{{ $message }}</span>@enderror</label>
    </div>
    <div class="card"><h2>Social media</h2><p class="muted small" style="margin-top:-.4rem">Leave a link empty to hide that icon.</p>
      <div class="row2">
        @foreach(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'twitter' => 'X (Twitter)', 'pinterest' => 'Pinterest'] as $k => $label)
        <label class="f">{{ $label }}<input type="url" name="{{ $k }}" value="{{ $field($k) }}" placeholder="https://…" @error($k) aria-invalid="true" @enderror>@error($k)<span class="err">{{ $message }}</span>@enderror</label>
        @endforeach
      </div>
    </div>
  </div>
</form>
@endsection
