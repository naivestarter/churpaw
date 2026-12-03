/* Churpaw on-page editor.
 * The page is the real public page. Every element the template marks with data-cms-* becomes editable in place:
 *   text / inline / rich  → contenteditable      image → "Change" button + popover      link → label + address
 *   section               → hide / show chip     meta  → SEO panel
 * Changes are collected locally and sent in one request when "Save changes" is pressed.
 */
(() => {
  "use strict";
  const C = window.CMS;
  if (!C) return;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const MAX_BYTES = C.maxBytes || 2 * 1024 * 1024;
  const fmtMB = b => (b / 1048576).toFixed(b >= 10485760 ? 0 : 1) + " MB";
  const origin = location.origin;
  const rel = u => (u && u.startsWith(origin) ? u.slice(origin.length) || "/" : u || "");
  const abs = u => { try { return new URL(u, location.href).href; } catch (e) { return u; } };
  const normUrl = u => { u = u.trim(); if (u && !/^(https?:\/\/|mailto:|tel:|\/|#|\?)/i.test(u)) u = (/^[^\s@\/]+@[^\s@\/]+$/.test(u) ? "mailto:" : "https://") + u; return u; };
  const canon = html => { const d = document.createElement("div"); d.innerHTML = html; return d.innerHTML.replace(/(<br\s*\/?>)+$/i, "").trim(); };
  const ws = s => s.replace(/\s+/g, " ").trim();
  const bar = $("#cms-bar"), dock = $("#cms-dock"), layer = $("#cms-layer"), status = $("#cms-status");
  const saveBtn = $('[data-act="save"]', dock), discardBtn = $('[data-act="discard"]', dock);

  /* ---------------------------------------------------------------- toasts / dialog */
  function toast(msg, kind = "") {
    const t = document.createElement("div");
    t.className = "cms-toast " + kind; t.textContent = msg;
    $("#cms-toasts").appendChild(t);
    setTimeout(() => { t.style.transition = "opacity .3s"; t.style.opacity = "0"; setTimeout(() => t.remove(), 320); }, kind === "err" ? 6000 : 2800);
  }
  function confirmBox(title, text, yes) {
    const d = $("#cms-dlg");
    $("h3", d).textContent = title; $("p", d).textContent = text; $("[data-yes]", d).textContent = yes;
    return new Promise(res => {
      const done = v => { d.close(); res(v); };
      $("[data-yes]", d).onclick = () => done(true);
      $("[data-no]", d).onclick = () => done(false);
      d.oncancel = () => res(false);
      d.showModal();
    });
  }

  /* ---------------------------------------------------------------- fields */
  const fields = new Map();   // key -> field
  const dirty = new Set();
  function addField(key, type, props) {
    const f = Object.assign({ key, type, els: [], reset: false, saved: false, file: null }, props);
    fields.set(key, f);
    return f;
  }
  const isHtml = f => f.type === "inline" || f.type === "rich";

  // text fields
  $$("[data-cms]").forEach(el => {
    const key = el.dataset.cms, type = el.dataset.cmsType;
    let f = fields.get(key);
    if (!f) {
      f = addField(key, type, { def: el.dataset.cmsDefault || "", saved: el.hasAttribute("data-cms-saved") });
      if (type === "image") { f.base = el.getAttribute("src"); f.def = el.dataset.cmsDefault; f.alt = null; }
    }
    f.els.push(el);
  });
  const readText = el => ws(el.textContent);
  const readHtml = el => canon(el.innerHTML);
  const read = f => f.type === "text" ? readText(f.els[0]) : isHtml(f) ? readHtml(f.els[0]) : f.cur;
  const write = (f, v, except) => f.els.forEach(el => {
    if (el === except) return;
    if (f.type === "text") el.textContent = v; else el.innerHTML = v;
  });

  $$("[data-cms]").forEach(el => {
    const f = fields.get(el.dataset.cms);
    if (f.type === "image") return;
    if (f.base === undefined) f.base = read(f);
  });

  // links: address of the button
  $$("a[data-cms-url]").forEach(a => {
    const key = a.dataset.cmsUrl;
    if (!fields.has(key)) addField(key, "url", { els: [], def: abs(a.dataset.cmsUrlDefault), base: a.href, saved: a.hasAttribute("data-cms-saved") });
    fields.get(key).els.push(a);
  });
  // sections: hidden flag
  $$("[data-cms-section]").forEach(sec => {
    const key = sec.dataset.cmsSection, hidden = sec.dataset.cmsHidden === "1";
    addField(key, "hidden", { els: [sec], label: sec.dataset.cmsLabel, def: "0", base: hidden ? "1" : "0", cur: hidden ? "1" : "0", saved: hidden });
  });
  // SEO
  (C.meta || []).forEach(m => addField(m.key, "meta", { label: m.label, def: m.default, base: m.value, cur: m.value, saved: m.value !== m.default }));

  /* pending state: 'reset' (delete stored value), 'change' or null */
  function pending(f) {
    if (f.reset) return f.saved ? "reset" : null;
    switch (f.type) {
      case "image": return f.file ? "change" : null;
      case "url": return abs(f.els[0].getAttribute("href")) !== f.base ? "change" : null;
      case "alt": case "hidden": case "meta": return f.cur !== f.base ? "change" : null;
      default: return read(f) !== f.base ? "change" : null;
    }
  }
  function touch(f) {
    const p = pending(f);
    if (p) dirty.add(f.key); else dirty.delete(f.key);
    f.els.forEach(el => el.classList.toggle("cms-dirty", !!p));
    renderStatus();
  }
  function altField(imgField) {
    const key = imgField.key + ".alt";
    if (!fields.has(key)) {
      const el = imgField.els[0];
      addField(key, "alt", { def: el.dataset.cmsAltDefault || "", base: el.getAttribute("alt") || "", cur: el.getAttribute("alt") || "", saved: el.hasAttribute("data-cms-alt-saved"), els: [], parent: imgField });
    }
    return fields.get(key);
  }
  function renderStatus() {
    const n = dirty.size;
    status.classList.toggle("dirty", n > 0);
    $("span", status).textContent = n ? n + (n === 1 ? " unsaved change" : " unsaved changes") : "All changes saved";
    saveBtn.disabled = discardBtn.disabled = !n;
    layoutOverlays();
  }
  $("span", status).textContent = "No changes yet";

  /* ---------------------------------------------------------------- make text editable */
  try { document.execCommand("defaultParagraphSeparator", false, "p"); } catch (e) {}
  // buttons can't hold editable text in every browser: swap them for a look-alike block while editing
  $$("button [data-cms]").forEach(el => {
    const b = el.closest("button"); if (!b || b.closest(".cms-ui")) return;
    const d = document.createElement("div"); d.className = b.className; d.setAttribute("style", b.getAttribute("style") || "");
    while (b.firstChild) d.appendChild(b.firstChild);
    b.replaceWith(d);
  });

  const PLACEHOLDER = { text: "Click to add text", inline: "Click to add text", rich: "Click to add content" };
  fields.forEach(f => {
    if (f.type !== "text" && !isHtml(f)) return;
    f.els.forEach(el => {
      el.setAttribute("contenteditable", "true");
      el.setAttribute("spellcheck", "false");
      el.setAttribute("data-placeholder", PLACEHOLDER[f.type]);
      el.addEventListener("input", () => { f.reset = false; mirror(f, el); touch(f); syncBar(); });
      el.addEventListener("focus", () => openBar(f, el));
      el.addEventListener("keydown", e => {
        if (e.key === "Enter" && !e.shiftKey && f.type !== "rich") { e.preventDefault(); if (f.type === "inline") document.execCommand("insertLineBreak"); else el.blur(); }
        if (e.key === "Escape") el.blur();
      });
      el.addEventListener("paste", e => {
        e.preventDefault();
        let t = (e.clipboardData || window.clipboardData).getData("text/plain");
        if (f.type !== "rich") t = t.replace(/\s*\n+\s*/g, " ");
        document.execCommand("insertText", false, t);
      });
      el.addEventListener("dragover", e => e.preventDefault());
      el.addEventListener("drop", e => e.preventDefault());
    });
  });
  function mirror(f, from) {
    if (f.els.length < 2) return;
    const v = f.type === "text" ? from.textContent : from.innerHTML;
    f.els.forEach(el => { if (el !== from) { if (f.type === "text") el.textContent = v; else el.innerHTML = v; } });
  }
  // open <details> so FAQ answers can be edited; stop links / labels / summaries from acting
  $$("details").forEach(d => d.setAttribute("open", ""));
  document.addEventListener("click", e => {
    if (e.target.closest(".cms-ui")) return;
    const t = e.target.closest("a[href],summary,label,button,[data-open],[data-close]");
    if (t) { e.preventDefault(); e.stopPropagation(); if (t.matches("a[href]") && !t.closest("[data-cms-url],[data-cms]") && !t.closest(".cms-manage")) hintLinks(); }
  }, true);
  document.addEventListener("submit", e => e.preventDefault(), true);
  let linkHint = 0;
  function hintLinks() { if (Date.now() - linkHint > 4000) { linkHint = Date.now(); toast("Links are switched off while you edit. Use the Admin button to leave."); } }

  /* ---------------------------------------------------------------- text toolbar */
  let active = null, savedRange = null;
  const fmt = $(".cms-fmt", bar), linkRow = $(".cms-linkrow", bar), urlRow = $(".cms-url", bar), resetBtn = $(".cms-reset", bar);
  const linkInput = $("input", linkRow), urlInput = $("input", urlRow);

  function openBar(f, el) {
    active = { f, el };
    linkRow.hidden = true; fmt.hidden = !isHtml(f);
    $$("[data-rich]", fmt).forEach(b => b.hidden = f.type !== "rich");
    const a = el.closest("a[data-cms-url]");
    const uf = a && fields.get(a.dataset.cmsUrl);
    urlRow.hidden = !uf;
    if (uf) urlInput.value = rel(uf.els[0].getAttribute("href"));
    bar.hidden = false;
    syncBar(); placeBar();
  }
  function closeBar() { bar.hidden = true; active = null; }
  function syncBar() {
    if (!active) return;
    const { f, el } = active;
    const a = el.closest("a[data-cms-url]"), uf = a && fields.get(a.dataset.cmsUrl);
    const changedFromDefault = f.type === "text" ? read(f) !== ws(f.def) : canon(f.def) !== read(f);
    const urlChanged = uf && (uf.saved || abs(uf.els[0].getAttribute("href")) !== uf.def);
    resetBtn.hidden = !(f.saved || changedFromDefault || urlChanged);
    resetBtn.title = urlChanged && !f.saved && !changedFromDefault ? "Put back the original address" : "Put back the original text";
    ["bold", "italic"].forEach(c => { const b = $(`[data-fmt="${c}"]`, fmt); b && b.classList.toggle("on", document.queryCommandState(c)); });
    placeBar();
  }
  function placeBar() {
    if (!active || bar.hidden) return;
    const r = active.el.getBoundingClientRect(), bw = bar.offsetWidth, bh = bar.offsetHeight;
    let top = r.top - bh - 10;
    if (top < 8) top = Math.min(r.bottom + 10, innerHeight - bh - 90);
    let left = r.left + r.width / 2 - bw / 2;
    left = Math.max(8, Math.min(left, innerWidth - bw - 8));
    bar.style.top = top + "px"; bar.style.left = left + "px";
  }
  bar.addEventListener("mousedown", e => { if (e.target.tagName !== "INPUT") e.preventDefault(); });   // keep the text selection
  document.addEventListener("focusout", e => {
    if (!active) return;
    setTimeout(() => {
      const ae = document.activeElement;
      if (ae && (ae === active.el || bar.contains(ae))) return;
      if (active.el.contains(ae)) return;
      closeBar();
    }, 0);
  });
  document.addEventListener("selectionchange", () => { if (active && document.activeElement === active.el) syncBar(); });

  fmt.addEventListener("click", e => {
    const b = e.target.closest("[data-fmt]"); if (!b || !active) return;
    const c = b.dataset.fmt;
    if (c === "bold" || c === "italic") document.execCommand(c);
    else if (c === "ul") document.execCommand("insertUnorderedList");
    else if (c === "link") {
      const sel = getSelection();
      if (!sel.rangeCount || sel.isCollapsed) { toast("Select some words first, then add a link."); return; }
      savedRange = sel.getRangeAt(0).cloneRange();
      const a = sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement).closest("a");
      linkInput.value = a ? a.getAttribute("href") : "";
      fmt.hidden = true; resetBtn.hidden = true; urlRow.hidden = true; linkRow.hidden = false; placeBar();
      linkInput.focus();
      return;
    }
    active.el.dispatchEvent(new Event("input", { bubbles: true }));
  });
  function finishLink(apply) {
    const el = active && active.el;
    linkRow.hidden = true; fmt.hidden = false;
    if (!el) return;
    el.focus();
    const sel = getSelection(); sel.removeAllRanges(); if (savedRange) sel.addRange(savedRange);
    if (apply === "remove") document.execCommand("unlink");
    else if (apply) {
      let u = linkInput.value.trim();
      if (!u) document.execCommand("unlink");
      else { u = normUrl(u); document.execCommand("createLink", false, u); }
    }
    el.dispatchEvent(new Event("input", { bubbles: true }));
  }
  $("[data-linkapply]", linkRow).addEventListener("click", () => finishLink(true));
  $("[data-linkremove]", linkRow).addEventListener("click", () => finishLink("remove"));
  linkInput.addEventListener("keydown", e => { if (e.key === "Enter") { e.preventDefault(); finishLink(true); } if (e.key === "Escape") finishLink(false); });

  urlInput.addEventListener("input", () => {
    if (!active) return;
    const a = active.el.closest("a[data-cms-url]"), uf = fields.get(a.dataset.cmsUrl);
    const v = normUrl(urlInput.value);
    uf.reset = false;
    uf.els.forEach(x => x.setAttribute("href", v || uf.def));
    uf.raw = v;
    touch(uf); syncBar();
  });
  urlInput.addEventListener("keydown", e => { if (e.key === "Enter" || e.key === "Escape") { e.preventDefault(); active.el.focus(); } });
  urlInput.addEventListener("blur", () => setTimeout(() => { if (active && !bar.contains(document.activeElement) && document.activeElement !== active.el) closeBar(); }, 0));

  resetBtn.addEventListener("click", () => {
    if (!active) return;
    const { f, el } = active, a = el.closest("a[data-cms-url]"), uf = a && fields.get(a.dataset.cmsUrl);
    resetField(f);
    if (uf) resetField(uf);
    urlInput.value = uf ? rel(uf.els[0].getAttribute("href")) : "";
    el.focus(); syncBar();
  });

  function resetField(f) {
    f.reset = true;
    if (f.type === "text" || isHtml(f)) write(f, f.def);
    else if (f.type === "url") f.els.forEach(a => a.setAttribute("href", f.def));
    else if (f.type === "image") { f.file = null; f.els.forEach(i => i.src = f.def); }
    else if (f.type === "alt") { f.cur = f.def; f.parent.els.forEach(i => i.setAttribute("alt", f.def)); }
    else if (f.type === "hidden") { f.cur = "0"; setHidden(f, false); }
    else if (f.type === "meta") { f.cur = f.def; if (f.input) { f.input.value = f.def; f.upd(); } }
    touch(f);
  }

  /* ---------------------------------------------------------------- images */
  const pop = $("#cms-imgpop"), popImg = $("img", pop), fileIn = $('input[type="file"]', pop), altIn = $("[data-alt]", pop), limitP = $("[data-limit]", pop);
  limitP.textContent = `JPG, PNG, WebP or GIF · up to ${fmtMB(MAX_BYTES)} (larger photos are shrunk automatically)`;
  const imgFields = Array.from(fields.values()).filter(f => f.type === "image");
  let popField = null;

  function openPop(f, anchorRect) {
    popField = f;
    popImg.src = f.els[0].currentSrc || f.els[0].src;
    const af = altField(f); altIn.value = af.cur;
    limitP.classList.remove("err"); limitP.textContent = `JPG, PNG, WebP or GIF · up to ${fmtMB(MAX_BYTES)} (larger photos are shrunk automatically)`;
    pop.hidden = false;
    const pw = pop.offsetWidth, ph = pop.offsetHeight;
    let left = Math.max(8, Math.min(anchorRect.left, innerWidth - pw - 8));
    let top = anchorRect.bottom + 8; if (top + ph > innerHeight - 80) top = Math.max(8, anchorRect.top - ph - 8);
    pop.style.left = left + "px"; pop.style.top = top + "px";
    $("[data-reset]", pop).hidden = !(f.saved || f.file);
  }
  const closePop = () => { pop.hidden = true; popField = null; };
  $("[data-close]", pop).addEventListener("click", closePop);
  $("[data-pick]", pop).addEventListener("click", () => fileIn.click());
  fileIn.addEventListener("change", () => { if (fileIn.files[0]) takeImage(fileIn.files[0]); fileIn.value = ""; });
  ["dragover", "dragenter"].forEach(ev => pop.addEventListener(ev, e => { e.preventDefault(); pop.classList.add("drag"); }));
  ["dragleave", "drop"].forEach(ev => pop.addEventListener(ev, e => { e.preventDefault(); pop.classList.remove("drag"); }));
  pop.addEventListener("drop", e => { const f = e.dataTransfer.files[0]; if (f) takeImage(f); });
  altIn.addEventListener("input", () => {
    if (!popField) return;
    const af = altField(popField); af.reset = false; af.cur = altIn.value.trim();
    popField.els.forEach(i => i.setAttribute("alt", af.cur));
    touch(af);
  });
  $("[data-reset]", pop).addEventListener("click", () => {
    if (!popField) return;
    resetField(popField); const af = altField(popField); if (af.saved || af.cur !== af.def) resetField(af);
    popImg.src = popField.def; altIn.value = af.cur; $("[data-reset]", pop).hidden = true;
  });

  // shrink big photos in the browser so they fit the server limit
  async function prepare(file) {
    if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) throw new Error("Please choose a JPG, PNG, WebP or GIF image.");
    const bmp = await createImageBitmap(file).catch(() => null);
    if (!bmp) throw new Error("That file could not be read as an image.");
    const needs = file.size > MAX_BYTES * 0.95 || bmp.width > 2600;
    if (!needs) return file;
    if (file.type === "image/gif") throw new Error("That GIF is larger than " + fmtMB(MAX_BYTES) + ". Please use a smaller one.");
    const scale = Math.min(1, 2400 / bmp.width);
    const cv = document.createElement("canvas"); cv.width = Math.round(bmp.width * scale); cv.height = Math.round(bmp.height * scale);
    cv.getContext("2d").drawImage(bmp, 0, 0, cv.width, cv.height);
    for (const q of [0.88, 0.78, 0.66, 0.5]) {
      const blob = await new Promise(r => cv.toBlob(r, "image/webp", q));
      if (blob && blob.size <= MAX_BYTES * 0.95) return new File([blob], file.name.replace(/\.\w+$/, "") + ".webp", { type: "image/webp" });
    }
    throw new Error("That image is too large even after shrinking. Please choose a smaller one.");
  }
  async function takeImage(file) {
    if (!popField) return;
    limitP.classList.remove("err"); limitP.textContent = "Preparing image…";
    try {
      const out = await prepare(file), f = popField;
      f.reset = false; f.file = out;
      const url = URL.createObjectURL(out);
      f.els.forEach(i => { i.removeAttribute("srcset"); i.src = url; });
      popImg.src = url;
      limitP.textContent = out === file ? "Image ready. Press Save changes to publish it." : `Resized to ${fmtMB(out.size)} so it fits. Press Save changes to publish it.`;
      $("[data-reset]", pop).hidden = false;
      touch(f);
    } catch (err) { limitP.classList.add("err"); limitP.textContent = err.message; }
  }

  /* ---------------------------------------------------------------- floating buttons (images, sections) */
  const imgBtns = imgFields.map(f => {
    const el = f.els[0], b = document.createElement("button");
    b.type = "button"; b.className = "cms-imgbtn"; b.innerHTML = '<svg class="ce"><use href="#ce-image"/></svg>Change';
    b.setAttribute("aria-label", "Change image");
    layer.appendChild(b);
    const clips = []; for (let p = el.parentElement; p && p !== document.body; p = p.parentElement) { const s = getComputedStyle(p); if (s.overflowX !== "visible" || s.overflowY !== "visible") clips.push(p); }
    b.addEventListener("click", () => { const r = b.getBoundingClientRect(); closeBar(); openPop(f, r); });
    // drop a file straight on the photo
    el.addEventListener("dragover", e => { if (e.dataTransfer.types.includes("Files")) e.preventDefault(); });
    el.addEventListener("drop", e => { const file = e.dataTransfer.files[0]; if (!file) return; e.preventDefault(); popField = f; takeImage(file); const r = b.getBoundingClientRect(); openPop(f, r); });
    return { f, el, b, clips };
  });
  const secs = $$("[data-cms-section]").map(sec => {
    const f = fields.get(sec.dataset.cmsSection), b = document.createElement("button");
    b.type = "button"; b.className = "cms-chip";
    layer.appendChild(b);
    b.addEventListener("click", () => {
      const hide = f.cur !== "1";
      f.reset = false; f.cur = hide ? "1" : "0";
      if (!hide && f.saved) { f.reset = true; }
      setHidden(f, hide); touch(f);
    });
    return { f, sec, b };
  });
  function setHidden(f, hide) { f.cur = hide ? "1" : "0"; f.els[0].classList.toggle("is-hidden", hide); }

  let raf = 0;
  function layoutOverlays() {
    if (raf) return;
    raf = requestAnimationFrame(() => {
      raf = 0;
      const hdr = $(".site-header"), minTop = hdr ? Math.max(0, hdr.getBoundingClientRect().bottom) + 8 : 8;
      imgBtns.forEach(({ f, el, b, clips }) => {
        let r = el.getBoundingClientRect(), l = r.left, t = r.top, rt = r.right, bt = r.bottom;
        for (const c of clips) { const cr = c.getBoundingClientRect(); l = Math.max(l, cr.left); t = Math.max(t, cr.top); rt = Math.min(rt, cr.right); bt = Math.min(bt, cr.bottom); }
        const visible = rt - l > 60 && bt - t > 36 && bt > 0 && t < innerHeight && !el.closest(".cms-sec.is-hidden") && getComputedStyle(el).visibility !== "hidden";
        b.hidden = !visible || document.body.classList.contains("cms-preview");
        if (!visible) return;
        b.style.left = Math.max(8, l + 10) + "px"; b.style.top = Math.max(t + 10, Math.min(minTop, bt - 44)) + "px";
        b.classList.toggle("is-dirty", dirty.has(f.key));
      });
      secs.forEach(({ f, sec, b }) => {
        const r = sec.getBoundingClientRect(), hidden = f.cur === "1";
        const onScreen = r.bottom > minTop + 40 && r.top < innerHeight - 60;
        b.hidden = !onScreen;
        b.classList.toggle("is-hidden", hidden);
        b.innerHTML = `<svg class="ce"><use href="#ce-${hidden ? "eyeoff" : "eye"}"/></svg>` + (hidden ? `Hidden · <b>Show</b>` : `<small>${esc(f.label)}</small> Hide`);
        b.title = hidden ? "This section is hidden on the live website. Click to show it." : "Hide this section from the live website";
        const w = b.offsetWidth;
        b.style.left = Math.max(8, r.right - w - 14) + "px";
        b.style.top = Math.max(minTop, Math.min(r.top + 12, r.bottom - 44)) + "px";
      });
    });
  }
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  addEventListener("scroll", () => { layoutOverlays(); placeBar(); }, { passive: true });
  addEventListener("resize", () => { layoutOverlays(); placeBar(); });
  setInterval(layoutOverlays, 500);
  $$("img").forEach(i => i.addEventListener("load", layoutOverlays));
  layoutOverlays();

  /* ---------------------------------------------------------------- SEO panel */
  const seo = $("#cms-seo"), seoF = $(".cms-seo-f", seo), snip = $(".cms-snippet", seo);
  (C.meta || []).forEach(m => {
    const f = fields.get(m.key), isTitle = m.key.endsWith(".title"), limit = isTitle ? 60 : 160;
    const wrap = document.createElement("label");
    wrap.innerHTML = `<span class="row"><span>${esc(m.label)}</span><em></em></span>${isTitle ? '<input type="text">' : '<textarea rows="2"></textarea>'}`;
    const input = $("input,textarea", wrap), count = $("em", wrap);
    input.value = f.cur;
    const upd = () => { count.textContent = input.value.length + " / " + limit; count.classList.toggle("warn", input.value.length > limit); renderSnippet(); };
    input.addEventListener("input", () => { f.reset = false; f.cur = input.value; touch(f); upd(); });
    f.input = input; f.upd = upd;
    seoF.appendChild(wrap); upd();
  });
  function renderSnippet() {
    const t = fields.get(C.page + ".meta.title"), d = fields.get(C.page + ".meta.description");
    $(".u", snip).textContent = location.origin.replace(/^https?:\/\//, "") + (C.page === "home" ? "" : " › " + C.page);
    $(".t", snip).textContent = (t ? t.cur : document.title) + " | Churpaw";
    $(".d", snip).textContent = d ? d.cur : "";
  }
  const toggleSeo = open => { seo.hidden = !open; if (open) { closeBar(); closePop(); const first = $("input,textarea", seo); first && first.focus(); } };
  $("[data-close]", seo).addEventListener("click", () => toggleSeo(false));

  /* ---------------------------------------------------------------- dock */
  const sel = $("#cms-pages");
  (C.pages || []).forEach(p => { const o = new Option(p.label, p.url, false, p.slug === C.page); sel.add(o); });
  sel.addEventListener("change", async () => {
    const go = sel.value;
    if (dirty.size && !(await confirmBox("Leave without saving?", "You have unsaved changes on this page. They will be lost.", "Leave"))) { sel.value = (C.pages.find(p => p.slug === C.page) || {}).url; return; }
    window.__cmsLeaving = true; location.href = go;
  });
  $(".cms-d-back", dock).addEventListener("click", async e => {
    if (!dirty.size) return;
    e.preventDefault();
    if (await confirmBox("Leave without saving?", "You have unsaved changes on this page. They will be lost.", "Leave")) { window.__cmsLeaving = true; location.href = e.currentTarget.href; }
  });
  dock.addEventListener("click", async e => {
    const b = e.target.closest("[data-act]"); if (!b) return;
    const act = b.dataset.act;
    if (act === "save") save();
    else if (act === "discard") { if (await confirmBox("Discard all changes?", "Everything you changed since the last save will be undone.", "Discard")) { window.__cmsLeaving = true; location.reload(); } }
    else if (act === "seo") toggleSeo(seo.hidden);
    else if (act === "preview") {
      const on = !document.body.classList.contains("cms-preview");
      document.body.classList.toggle("cms-preview", on);
      b.setAttribute("aria-pressed", on); $("span", b).textContent = on ? "Keep editing" : "Preview";
      fields.forEach(f => (f.type === "text" || isHtml(f)) && f.els.forEach(el => el.setAttribute("contenteditable", on ? "false" : "true")));
      closeBar(); closePop(); toggleSeo(false); layoutOverlays();
    }
  });
  document.addEventListener("keydown", e => {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "s") { e.preventDefault(); if (dirty.size) save(); }
    if (e.key === "Escape") { if (!pop.hidden) closePop(); if (!seo.hidden) toggleSeo(false); }
  });
  document.addEventListener("mousedown", e => {
    if (!pop.hidden && !pop.contains(e.target) && !e.target.closest(".cms-imgbtn")) closePop();
    if (!seo.hidden && !seo.contains(e.target) && !e.target.closest('[data-act="seo"]')) toggleSeo(false);
  });
  addEventListener("beforeunload", e => { if (dirty.size && !window.__cmsLeaving) { e.preventDefault(); e.returnValue = ""; } });

  // first visit hint
  const hint = $("#cms-hint");
  try { if (!localStorage.getItem("cms-hint-seen")) { hint.hidden = false; } } catch (e) { hint.hidden = false; }
  $("[data-close]", hint).addEventListener("click", () => { hint.hidden = true; try { localStorage.setItem("cms-hint-seen", "1"); } catch (e) {} });

  /* ---------------------------------------------------------------- save */
  async function save() {
    if (!dirty.size || saveBtn.classList.contains("busy")) return;
    const changes = {}, reset = [], fd = new FormData(), imageKeys = [], done = [];
    dirty.forEach(key => {
      const f = fields.get(key), p = pending(f);
      if (p === "reset") { reset.push(key); done.push([f, "reset"]); return; }
      if (f.type === "image") { fd.append("images[]", f.file, f.file.name); imageKeys.push(key); }
      else if (f.type === "url") changes[key] = { value: f.raw !== undefined ? f.raw : f.els[0].getAttribute("href"), type: "text" };
      else if (f.type === "hidden") changes[key] = { value: f.cur, type: "text" };
      else if (f.type === "alt" || f.type === "meta") changes[key] = { value: f.cur, type: "text" };
      else changes[key] = { value: f.type === "text" ? read(f) : f.els[0].innerHTML, type: f.type };
      done.push([f, "change"]);
    });
    fd.append("changes", JSON.stringify(changes)); fd.append("reset", JSON.stringify(reset)); fd.append("image_keys", JSON.stringify(imageKeys));
    saveBtn.classList.add("busy"); saveBtn.disabled = true;
    try {
      const res = await fetch(C.saveUrl, { method: "POST", body: fd, headers: { "X-CSRF-TOKEN": C.csrf, Accept: "application/json" }, credentials: "same-origin" });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        const msg = data.errors ? Object.values(data.errors).flat()[0] : (data.message || "Could not save. Please try again.");
        toast(res.status === 419 ? "Your session expired. Reload the page, then try again (your edits will be lost)." : msg, "err");
        return;
      }
      done.forEach(([f, how]) => {
        if (how === "reset") { f.saved = false; f.reset = false; f.base = f.type === "image" ? f.def : f.type === "alt" ? f.def : f.type === "hidden" ? "0" : f.type === "url" ? abs(f.def) : f.type === "meta" ? f.def : read(f); if (f.type === "image") f.els.forEach(i => i.src = f.def); }
        else if (f.type === "image") { const u = (data.images || {})[f.key] || f.els[0].src; f.els.forEach(i => i.src = u); f.base = u; f.file = null; f.saved = true; }
        else if (f.type === "url") { f.base = f.els[0].href; f.saved = true; }
        else if (f.type === "hidden" || f.type === "alt" || f.type === "meta") { f.base = f.cur; f.saved = true; }
        else {
          const v = (data.values || {})[f.key];
          if (v !== undefined && v !== (f.type === "text" ? read(f) : canon(v)) && !(document.activeElement && f.els.includes(document.activeElement))) write(f, f.type === "text" ? v : v);
          f.base = read(f); f.saved = true;
        }
        touch(f);
      });
      toast(data.message || "Saved", "ok");
    } catch (err) {
      toast("Network problem: nothing was saved. Check your connection and try again.", "err");
    } finally {
      saveBtn.classList.remove("busy"); renderStatus();
    }
  }

  renderStatus(); $("span", status).textContent = "No changes yet";
})();
