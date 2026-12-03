@php
$cmsConfig = [
  'page' => \App\Support\Cms::page(),
  'label' => \App\Models\PageContent::PAGES[\App\Support\Cms::page()]['label'],
  'saveUrl' => route('admin.pages.update', \App\Support\Cms::page()),
  'csrf' => csrf_token(),
  'maxBytes' => \App\Support\Cms::maxUploadBytes(),
  'meta' => \App\Support\Cms::metaFields(),
  'siteUrl' => url('/'),
  'pages' => collect(\App\Models\PageContent::PAGES)->map(fn ($p, $slug) => ['slug' => $slug, 'label' => $p['label'], 'url' => route('admin.pages.edit', $slug)])->values(),
];
@endphp
<script>window.CMS = @json($cmsConfig);</script>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<symbol id="ce-eye" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
<symbol id="ce-eyeoff" viewBox="0 0 24 24"><path d="M3 3l18 18M10.6 5.1A9.7 9.7 0 0 1 12 5c6.400 0 10 7 10 7a17 17 0 0 1-3.200 4M6.600 6.700C3.700 8.500 2 12 2 12s3.600 7 10 7a9.600 9.600 0 0 0 4.200-1M9.900 9.900a3 3 0 0 0 4.200 4.200"/></symbol>
<symbol id="ce-image" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.800"/><path d="m4 18 5-5 4 4 3-3 4 4"/></symbol>
<symbol id="ce-undo" viewBox="0 0 24 24"><path d="M9 14 4 9l5-5M4 9h9a7 7 0 0 1 0 14h-2"/></symbol>
<symbol id="ce-link" viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.700 0l3-3a4 4 0 0 0-5.700-5.700l-1 1M14 10a4 4 0 0 0-5.700 0l-3 3a4 4 0 0 0 5.700 5.700l1-1"/></symbol>
<symbol id="ce-list" viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11M4.500 6h.01M4.500 12h.01M4.500 18h.01"/></symbol>
<symbol id="ce-upload" viewBox="0 0 24 24"><path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></symbol>
<symbol id="ce-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.500-3.500"/></symbol>
<symbol id="ce-back" viewBox="0 0 24 24"><path d="m15 5-7 7 7 7"/></symbol>
<symbol id="ce-check" viewBox="0 0 24 24"><path d="m5 12.500 4.500 4.500L19 7.500"/></symbol>
<symbol id="ce-x" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
<symbol id="ce-pen" viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.500 6.500 4 4"/></symbol>
</defs></svg>

<div class="cms-ui cms-layer" id="cms-layer" aria-hidden="false"></div>

<div class="cms-ui cms-bar" id="cms-bar" hidden>
  <span class="cms-fmt"><button type="button" data-fmt="bold" title="Bold (Ctrl+B)"><b>B</b></button><button type="button" data-fmt="italic" title="Italic (Ctrl+I)"><i>I</i></button><button type="button" data-fmt="link" title="Add link to selected text"><svg class="ce"><use href="#ce-link"/></svg></button><button type="button" data-fmt="ul" title="Bullet list" data-rich><svg class="ce"><use href="#ce-list"/></svg></button></span>
  <span class="cms-linkrow" hidden><input type="text" placeholder="https://… or /shop" aria-label="Link address"><button type="button" data-linkapply>Apply</button><button type="button" data-linkremove title="Remove link">Remove</button></span>
  <span class="cms-url" hidden><svg class="ce"><use href="#ce-link"/></svg><span>Button goes to</span><input type="text" placeholder="/shop or https://…" aria-label="Where this button links to" spellcheck="false"></span>
  <button type="button" class="cms-reset" data-reset title="Put back the original"><svg class="ce"><use href="#ce-undo"/></svg>Original</button>
</div>

<div class="cms-ui cms-pop" id="cms-imgpop" hidden role="dialog" aria-label="Edit image">
  <div class="cms-pop-prev"><img alt=""></div>
  <div class="cms-pop-body">
    <button type="button" class="cms-btn primary" data-pick><svg class="ce"><use href="#ce-upload"/></svg>Replace image</button>
    <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
    <p class="cms-hint-s" data-limit></p>
    <label class="cms-lbl">Description for screen readers &amp; search<input type="text" data-alt placeholder="Describe the picture" maxlength="200"></label>
    <div class="cms-pop-f"><button type="button" class="cms-btn" data-reset><svg class="ce"><use href="#ce-undo"/></svg>Use original</button><button type="button" class="cms-btn" data-close>Done</button></div>
  </div>
</div>

<div class="cms-ui cms-seo" id="cms-seo" hidden role="dialog" aria-label="Search engine appearance">
  <div class="cms-seo-h"><b>How this page appears in Google</b><button type="button" data-close aria-label="Close"><svg class="ce"><use href="#ce-x"/></svg></button></div>
  <div class="cms-snippet"><span class="u"></span><span class="t"></span><span class="d"></span></div>
  <div class="cms-seo-f"></div>
</div>

<div class="cms-ui cms-hint" id="cms-hint" hidden>
  <b>Edit this page right here</b>
  <ul><li><svg class="ce"><use href="#ce-pen"/></svg><span>Click any text to type. Select words for <b>bold</b>, <i>italic</i> and links.</span></li>
  <li><svg class="ce"><use href="#ce-image"/></svg><span>Click <b>Change</b> on a photo to replace it.</span></li>
  <li><svg class="ce"><use href="#ce-eye"/></svg><span>Use <b>Hide</b> on a section to take it off the live site, or <b>Show</b> to bring it back.</span></li></ul>
  <button type="button" class="cms-btn primary" data-close>Got it</button>
</div>

<div class="cms-ui cms-dock" id="cms-dock" role="region" aria-label="Page editor">
  <a class="cms-d-back" href="{{ route('admin.pages.index') }}" title="Back to the admin"><svg class="ce"><use href="#ce-back"/></svg><span>Admin</span></a>
  <label class="cms-d-page"><span class="cms-sr">Page being edited</span><select id="cms-pages" aria-label="Page being edited"></select></label>
  @if(count($cmsConfig['meta']))<button type="button" class="cms-d-btn" data-act="seo" title="Page title &amp; search description"><svg class="ce"><use href="#ce-search"/></svg><span>SEO</span></button>@endif
  <button type="button" class="cms-d-btn" data-act="preview" title="Hide the editing outlines"><svg class="ce"><use href="#ce-eye"/></svg><span>Preview</span></button>
  <span class="cms-d-status" id="cms-status" role="status" aria-live="polite"><i></i><span>No changes yet</span></span>
  <button type="button" class="cms-d-btn" data-act="discard" disabled>Discard</button>
  <button type="button" class="cms-d-save" data-act="save" disabled><svg class="ce"><use href="#ce-check"/></svg><span>Save changes</span></button>
</div>
<div class="cms-ui cms-toasts" id="cms-toasts" aria-live="polite"></div>
<dialog class="cms-ui cms-dlg" id="cms-dlg"><h3></h3><p></p><div><button type="button" class="cms-btn" data-no>Keep editing</button><button type="button" class="cms-btn danger" data-yes>Discard</button></div></dialog>
<script src="{{ asset('assets/admin/editor.js') }}"></script>
