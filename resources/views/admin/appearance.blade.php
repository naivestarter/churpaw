@extends('admin.layout')
@section('crumb', 'Site')
@section('title', 'Appearance')
@section('actions')<button class="btn primary" form="f"><svg class="i"><use href="#i-check"/></svg><span class="lbl">Save changes</span></button>@endsection
@section('content')
<form id="f" method="post" action="{{ route('admin.appearance.update') }}" enctype="multipart/form-data" data-guard novalidate>
  @csrf @method('PUT')
  <div class="grid2">
    <div>
      <div class="card logo-card"><h2>Logo</h2>
        <p class="muted" style="margin:.3rem 0 1rem">Shown in the menu bar and the footer. Without a logo image your site name is shown as text.</p>
        @include('admin.partials.image-field', ['current' => $logo, 'name' => 'logo', 'label' => 'Logo image', 'hint' => 'Your menu bar and footer are dark, so use a light or colourful logo, ideally a PNG or WebP with a transparent background. It is shown about 48 px tall, wide logos are fine. Max 2 MB.'])
        <label class="f" style="margin-top:1rem">Logo text <span class="hint">Shown when there is no logo image, and read out as the image's alternative text for screen readers and search engines.</span>
          <input type="text" name="logo_text" value="{{ old('logo_text', $logoText) }}" maxlength="60" placeholder="CHURPAW" @error('logo_text') aria-invalid="true" @enderror>@error('logo_text')<span class="err">{{ $message }}</span>@enderror</label>
      </div>

      <div class="card"><h2>Fonts</h2>
        <p class="muted" style="margin:.3rem 0 1.2rem">Pick the typefaces used across your website. Each is stored on your own server, so pages load fast and nothing is sent to a third party.</p>

        <label class="f">Main font
          <span class="hint">Body text, every heading, buttons, the menu and forms.</span>
          <select name="font_main" id="font_main" @error('font_main') aria-invalid="true" @enderror>
            @foreach($main as $key => $font)<option value="{{ $key }}" data-stack="{{ $font['stack'] }}" style="font-family: {{ $font['stack'] }}" @selected(old('font_main', $selected['main']['key']) === $key)>{{ $font['label'] }}@if($key === $defaults['main']) (default)@endif</option>@endforeach
          </select>@error('font_main')<span class="err">{{ $message }}</span>@enderror
        </label>

        <label class="f">Accent font
          <span class="hint">The CHURPAW logo, the press strip (VOGUE, BAZAAR…), quotes in blog posts, and on the About page the ingredient names, serving steps and numbered benefits.</span>
          <select name="font_accent" id="font_accent" @error('font_accent') aria-invalid="true" @enderror>
            @foreach($accent as $key => $font)<option value="{{ $key }}" data-stack="{{ $font['stack'] }}" style="font-family: {{ $font['stack'] }}" @selected(old('font_accent', $selected['accent']['key']) === $key)>{{ $font['label'] }}@if($key === $defaults['accent']) (default)@endif</option>@endforeach
          </select>@error('font_accent')<span class="err">{{ $message }}</span>@enderror
        </label>

        <button type="button" class="btn sm" id="reset-fonts">Use the default fonts</button>
      </div>
    </div>

    <div class="side-col">
      <div class="card ap-card"><h2>Preview</h2>
        <div class="ap-preview" id="preview" style="--p-sans: {{ $selected['main']['stack'] }}; --p-serif: {{ $selected['accent']['stack'] }}">
          <div class="ap-logo">CHURPAW</div>
          <p class="ap-eyebrow">OUR STORY</p>
          <h3 class="ap-h">Crafted with Love for Your Furry Friends</h3>
          <p class="ap-p">At Churpaw we believe every pet deserves comfort, care and a little luxury. Our products are designed with veterinarians and made to last.</p>
          <span class="ap-btn">Shop Now</span>
          <div class="ap-acc">
            <em>Yak &amp; Cow Milk</em><b>01.</b><span class="ap-press">VOGUE</span>
          </div>
          <blockquote>Every dog deserves a chew that is as natural as the mountains it comes from.</blockquote>
        </div>
        <p class="muted small" style="margin:.8rem 0 0">Main font: <b id="pv-main">{{ $selected['main']['label'] }}</b> · Accent font: <b id="pv-accent">{{ $selected['accent']['label'] }}</b></p>
      </div>
    </div>
  </div>
</form>
<style>
.f select{font-size:1rem}
.logo-card .drop{background:#2d2d30;border-color:#6b6b75}.logo-card .drop .ph{color:#d9d3ca}.logo-card .drop .ph .muted{color:#a8a299}
.ap-preview{margin-top:.8rem;padding:1.4rem;border:1px solid var(--line);border-radius:12px;background:#fff8f1;color:#171a33;line-height:1.6}
.ap-preview *{margin:0}
.ap-logo{font:500 2rem/1 var(--p-serif);letter-spacing:.06em;margin-bottom:1rem;transition:font-family .15s}
.ap-eyebrow{font:700 .72rem var(--p-sans);letter-spacing:.16em;color:#f4a259;margin-bottom:.3rem}
.ap-h{font:600 1.5rem/1.2 var(--p-sans);margin-bottom:.6rem}
.ap-p{font:400 .95rem/1.65 var(--p-sans);color:#62626b;margin-bottom:1rem}
.ap-btn{display:inline-block;font:600 .95rem var(--p-sans);background:#f4a259;color:#1d1206;padding:.6rem 1.3rem;border-radius:8px}
.ap-acc{display:flex;gap:1.2rem;align-items:baseline;margin:1.2rem 0 .8rem;flex-wrap:wrap}
.ap-acc em{font:italic 600 1.35rem/1.2 var(--p-serif);color:#8a5a2b}.ap-acc b{font:600 1.8rem/1 var(--p-serif)}.ap-press{font:600 1.3rem var(--p-serif);letter-spacing:.12em}
.ap-preview blockquote{border-left:4px solid #f4a259;background:#fff3e6;padding:.8rem 1.1rem;border-radius:0 12px 12px 0;font:500 1.25rem/1.35 var(--p-serif)}
</style>
<script>
(() => {
  const main = document.getElementById("font_main"), acc = document.getElementById("font_accent"), pv = document.getElementById("preview");
  const apply = () => {
    const m = main.selectedOptions[0], a = acc.selectedOptions[0];
    pv.style.setProperty("--p-sans", m.dataset.stack); pv.style.setProperty("--p-serif", a.dataset.stack);
    main.style.fontFamily = m.dataset.stack; acc.style.fontFamily = a.dataset.stack;      // each select shows the chosen font itself
    document.getElementById("pv-main").textContent = m.textContent.replace(" (default)", ""); document.getElementById("pv-accent").textContent = a.textContent.replace(" (default)", "");
  };
  [main, acc].forEach(s => s.addEventListener("change", apply)); apply();
  document.getElementById("reset-fonts").addEventListener("click", () => {
    main.value = @json($defaults['main']); acc.value = @json($defaults['accent']); apply();
    document.getElementById("f").dispatchEvent(new Event("input", { bubbles: true }));
  });
})();
</script>
@endsection
