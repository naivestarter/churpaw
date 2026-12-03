@extends('admin.layout')
@php $editing = $sale->exists; $fmt = fn ($d) => $d ? $d->format('Y-m-d\TH:i') : ''; @endphp
@section('crumb', 'Sales')
@section('title', $editing ? 'Edit sale' : 'New sale')
@section('actions')<button class="btn primary" form="f"><svg class="i"><use href="#i-check"/></svg><span class="lbl">{{ $editing ? 'Save changes' : 'Create sale' }}</span></button>@endsection
@section('content')
<form id="f" method="post" action="{{ $editing ? route('admin.sales.update', $sale) : route('admin.sales.store') }}" data-guard novalidate>
  @csrf @if($editing) @method('PUT') @endif
  <div class="grid2">
    <div>
      <div class="card"><h2>Sale details</h2>
        <label class="f">Name<input type="text" name="name" value="{{ old('name', $sale->name) }}" maxlength="120" required placeholder="Winter Sale" @error('name') aria-invalid="true" @enderror><span class="hint">Shown to shoppers on the home page and in the shop.</span>@error('name')<span class="err">{{ $message }}</span>@enderror</label>
        <label class="f" style="max-width:240px">Discount for every product (%)<input type="number" name="discount_percent" value="{{ old('discount_percent', $sale->discount_percent ? (float) $sale->discount_percent : '') }}" min="1" max="90" step="0.5" required @error('discount_percent') aria-invalid="true" @enderror>@error('discount_percent')<span class="err">{{ $message }}</span>@enderror<span class="hint">You can give single products their own percentage below.</span></label>
        <div class="row2">
          <label class="f">Starts<input type="datetime-local" name="starts_at" value="{{ old('starts_at', $fmt($sale->starts_at)) }}" required @error('starts_at') aria-invalid="true" @enderror>@error('starts_at')<span class="err">{{ $message }}</span>@enderror</label>
          <label class="f">Ends<input type="datetime-local" name="ends_at" value="{{ old('ends_at', $fmt($sale->ends_at)) }}" required @error('ends_at') aria-invalid="true" @enderror>@error('ends_at')<span class="err">{{ $message }}</span>@enderror</label>
        </div>
        <p class="muted small" style="margin:-.4rem 0 .8rem">Times are in {{ config('app.timezone') }}. Right now it is {{ now()->format('j M Y, H:i') }}.</p>
        <div id="warnings" aria-live="polite">@foreach($warnings as $w)<div class="note" role="note">⚠ {{ $w }}</div>@endforeach</div>
      </div>

      <div class="card"><div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap"><h2>Products in this sale <span class="muted small" id="picked-count"></span></h2>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap"><input type="search" id="psearch" placeholder="Filter products…" aria-label="Filter products" style="padding:.45rem .7rem;border:1px solid var(--line);border-radius:10px;font:inherit"><button type="button" class="btn sm" id="pall">Tick all shown</button><button type="button" class="btn sm" id="pnone">Clear</button></div></div>
        <p class="muted small" style="margin:.4rem 0 .6rem">Tick the products, and optionally type a different discount for some of them.</p>
        @error('products')<span class="err">{{ $message }}</span>@enderror
        <div class="plist">
        @foreach($products as $p)
          @php $on = in_array($p->id, (array) old('products', array_keys($picked))); $ov = old("overrides.$p->id", $picked[$p->id] ?? null); @endphp
          <div class="prow" data-name="{{ \Illuminate\Support\Str::lower($p->name) }}">
            <label class="pick"><input type="checkbox" name="products[]" value="{{ $p->id }}" @checked($on)><img class="thumb" style="width:40px;height:40px" src="{{ asset($p->image) }}" alt="" loading="lazy"><span><b>{{ $p->name }}</b><small class="muted">${{ number_format($p->price, 2) }}@unless($p->is_active) · hidden @endunless</small></span></label>
            <label class="ov"><span class="sr">Own discount for {{ $p->name }}</span><input type="number" name="overrides[{{ $p->id }}]" value="{{ $ov !== null && $ov !== '' ? (float) $ov : '' }}" min="1" max="90" step="0.5" placeholder="default" @disabled(! $on)><em>%</em></label>
            @error("overrides.$p->id")<span class="err" style="grid-column:1/-1">{{ $message }}</span>@enderror
          </div>
        @endforeach
        </div>
      </div>
    </div>
    <div class="side-col">
      <div class="card"><div class="swrow" style="padding-top:0"><div><b>Sale is on</b><small>Turn off to pause it without deleting.</small></div><label class="sw"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $sale->is_active ?? true))><i></i></label></div></div>
      @if($editing)<div class="card"><h2>Status</h2><p style="margin:.4rem 0 0"><span class="pill {{ $sale->status === 'live' ? 'ok' : ($sale->status === 'scheduled' ? 'sale' : 'draft') }}">{{ ['live' => 'Live now', 'scheduled' => 'Scheduled', 'ended' => 'Ended', 'off' => 'Switched off'][$sale->status] }}</span></p></div>@endif
      <div class="card"><h2>How it works</h2><ul class="muted small" style="margin:.5rem 0 0;padding-left:1.1rem;line-height:1.7"><li>Sales can overlap.</li><li>The sale that <b>started first</b> is featured on the home page.</li><li>A product in several live sales gets the <b>largest</b> discount.</li></ul></div>
    </div>
  </div>
</form>
<style>.plist{max-height:440px;overflow:auto;border:1px solid var(--line);border-radius:12px}.prow{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.5rem;align-items:center;padding:.5rem .8rem;border-bottom:1px solid var(--line)}.prow:last-child{border:0}.pick{display:flex;gap:.7rem;align-items:center;cursor:pointer;min-width:0}.pick span{display:grid;line-height:1.3}.ov{display:flex;align-items:center;gap:.3rem}.ov input{width:88px;padding:.4rem .5rem;border:1px solid var(--line);border-radius:8px;font:inherit}.ov input:disabled{opacity:.4;background:#f3efe8}.prow[hidden]{display:none}</style>
<script>
(() => {
  const f = document.getElementById("f"), rows = [...f.querySelectorAll(".prow")], cnt = document.getElementById("picked-count");
  const sync = () => { let n = 0; rows.forEach(r => { const c = r.querySelector('input[type=checkbox]'), o = r.querySelector('.ov input'); o.disabled = !c.checked; if (c.checked) n++; }); cnt.textContent = n ? "· " + n + " selected" : ""; };
  rows.forEach(r => r.querySelector('input[type=checkbox]').addEventListener("change", sync)); sync();
  document.getElementById("psearch").addEventListener("input", e => { const q = e.target.value.trim().toLowerCase(); rows.forEach(r => r.hidden = q && !r.dataset.name.includes(q)); });
  document.getElementById("pall").addEventListener("click", () => { rows.filter(r => !r.hidden).forEach(r => r.querySelector('input[type=checkbox]').checked = true); sync(); f.dispatchEvent(new Event("input", { bubbles: true })); });
  document.getElementById("pnone").addEventListener("click", () => { rows.forEach(r => r.querySelector('input[type=checkbox]').checked = false); sync(); f.dispatchEvent(new Event("input", { bubbles: true })); });

  // non-blocking overlap / back-to-back warnings while the dates change
  const s = f.elements.starts_at, e = f.elements.ends_at, box = document.getElementById("warnings"); let t;
  const check = async () => {
    if (!s.value || !e.value) return;
    try {
      const r = await fetch("{{ route('admin.sales.check') }}", { method: "POST", headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ starts_at: s.value, ends_at: e.value, ignore: {{ $editing ? $sale->id : 'null' }} }) });
      if (!r.ok) return; const d = await r.json();
      box.replaceChildren(...d.warnings.map(w => Object.assign(document.createElement("div"), { className: "note", textContent: "⚠ " + w })));
    } catch (err) {}
  };
  [s, e].forEach(el => el.addEventListener("input", () => { clearTimeout(t); t = setTimeout(check, 350); }));
})();
</script>
@endsection
