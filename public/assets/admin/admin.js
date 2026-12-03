/* Churpaw admin: toasts, confirm dialogs, slugs, tag chips, image drop zones, rich-text editor, live toggles, unsaved-changes guard */
(function () {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const csrf = () => ($('meta[name="csrf-token"]') || {}).content;
  const ICON_OK = '<svg class="i"><use href="#i-check"/></svg>', ICON_ERR = '<svg class="i"><use href="#i-x"/></svg>';

  /* ---------- toasts ---------- */
  const box = $(".toasts");
  window.toast = (msg, type) => {
    if (!box || !msg) return;
    const t = document.createElement("div");
    t.className = "toast" + (type === "err" ? " err" : ""); t.setAttribute("role", type === "err" ? "alert" : "status");
    t.innerHTML = (type === "err" ? ICON_ERR : ICON_OK) + "<span></span>"; t.lastChild.textContent = msg;
    box.append(t);
    setTimeout(() => { t.classList.add("out"); setTimeout(() => t.remove(), 260); }, type === "err" ? 6000 : 3500);
  };
  const flash = $("[data-flash]"); if (flash) window.toast(flash.dataset.flash);
  const errs = $("[data-errors]"); if (errs) window.toast(errs.dataset.errors, "err");

  /* ---------- mobile sidebar ---------- */
  const side = $(".side"), scrim = $(".scrim");
  const setSide = on => { side.classList.toggle("open", on); scrim.classList.toggle("on", on); };
  $$("[data-menu]").forEach(b => b.addEventListener("click", () => setSide(!side.classList.contains("open"))));
  if (scrim) scrim.addEventListener("click", () => setSide(false));

  /* ---------- confirm dialog (forms with data-confirm) ---------- */
  const dlg = document.createElement("dialog");
  dlg.innerHTML = '<h3></h3><p></p><div class="acts"><button type="button" class="btn" value="no">Cancel</button><button type="button" class="btn danger" value="yes">Delete</button></div>';
  document.body.append(dlg);
  let pending = null;
  dlg.addEventListener("click", e => {
    const b = e.target.closest("button"); if (!b) return;
    const go = b.value === "yes"; const f = pending; pending = null; dlg.close();
    if (go && f) { f.dataset.confirmed = "1"; f.requestSubmit ? f.requestSubmit() : f.submit(); }
  });
  document.addEventListener("submit", e => {
    const f = e.target;
    if (f.dataset.confirm && !f.dataset.confirmed) {
      e.preventDefault(); pending = f;
      $("h3", dlg).textContent = f.dataset.confirm;
      $("p", dlg).textContent = f.dataset.confirmNote || "This cannot be undone.";
      $(".danger", dlg).textContent = f.dataset.confirmBtn || "Delete";
      dlg.showModal();
    }
  }, true);

  /* ---------- live switches: PATCH in the background, no page reload ---------- */
  $$("form[data-toggle]").forEach(f => {
    const input = $("input[type=checkbox]", f);
    input.addEventListener("change", async () => {
      input.disabled = true;
      try {
        const r = await fetch(f.action, { method: "POST", headers: { "Accept": "application/json", "X-CSRF-TOKEN": csrf() }, body: new FormData(f) });
        const d = await r.json();
        if (!r.ok) throw new Error();
        input.checked = !!d.value; window.toast(d.message);
        const row = f.closest("[data-row]"); if (row && f.dataset.toggle === "status") { const p = $("[data-status]", row); if (p) { p.textContent = d.value ? "Published" : "Draft"; p.className = "pill " + (d.value ? "ok" : "draft"); } }
      } catch (e) { input.checked = !input.checked; window.toast("Could not save that change. Please try again.", "err"); }
      input.disabled = false;
    });
  });

  /* ---------- slug from title ---------- */
  const slugify = s => s.toLowerCase().normalize("NFKD").replace(/[̀-ͯ]/g, "").replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "");
  $$("[data-slug-source]").forEach(src => {
    const target = $(src.dataset.slugSource); if (!target) return;
    let auto = !target.value || target.value === slugify(src.dataset.initial || "");
    target.addEventListener("input", () => { auto = false; });
    src.addEventListener("input", () => { if (auto) target.value = slugify(src.value); });
  });

  /* ---------- character counters ---------- */
  $$("[data-max]").forEach(el => {
    const c = el.closest("label").querySelector(".counter"); if (!c) return;
    const upd = () => { const n = el.value.length, m = +el.dataset.max; c.textContent = n + " / " + m; c.classList.toggle("over", n > m); };
    el.addEventListener("input", upd); upd();
  });

  /* ---------- tag chips ---------- */
  $$("[data-chips]").forEach(wrap => {
    const hidden = $("input[type=hidden]", wrap.parentNode), field = $("input.chip-in", wrap), sugg = $(".sugg", wrap.parentNode);
    let tags = hidden.value.split(",").map(s => s.trim()).filter(Boolean);
    const max = +wrap.dataset.chips || 8;
    const draw = () => {
      $$(".chip", wrap).forEach(c => c.remove());
      tags.forEach((t, i) => { const c = document.createElement("span"); c.className = "chip"; c.append(t); const b = document.createElement("button"); b.type = "button"; b.setAttribute("aria-label", "Remove " + t); b.textContent = "×"; b.onclick = e => { e.stopPropagation(); tags.splice(i, 1); sync(); }; c.append(b); wrap.insertBefore(c, field); });
      if (sugg) $$("button", sugg).forEach(b => (b.hidden = tags.some(t => t.toLowerCase() === b.dataset.tag.toLowerCase())));
      hidden.value = tags.join(",");
    };
    const sync = () => { draw(); hidden.dispatchEvent(new Event("input", { bubbles: true })); };
    const add = v => { v = v.trim().replace(/,+$/, ""); if (v && tags.length < max && !tags.some(t => t.toLowerCase() === v.toLowerCase())) { tags.push(v); sync(); } field.value = ""; };
    field.addEventListener("keydown", e => {
      if (e.key === "Enter" || e.key === ",") { e.preventDefault(); add(field.value); }
      else if (e.key === "Backspace" && !field.value && tags.length) { tags.pop(); sync(); }
    });
    field.addEventListener("blur", () => add(field.value));
    wrap.addEventListener("click", () => field.focus());
    if (sugg) sugg.addEventListener("click", e => { const b = e.target.closest("button[data-tag]"); if (b) add(b.dataset.tag); });
    draw();
  });

  /* ---------- image drop zones ---------- */
  $$("[data-drop]").forEach(z => {
    const input = $("input[type=file]", z), img = $("img", z), ph = $(".ph", z), rm = z.parentNode.querySelector("[data-remove]");
    const show = f => {
      if (!f || !f.type.startsWith("image/")) return;
      img.src = URL.createObjectURL(f); img.hidden = false; if (ph) ph.hidden = true;
      if (rm) rm.querySelector("input").checked = false;
    };
    input.addEventListener("change", () => show(input.files[0]));
    ["dragenter", "dragover"].forEach(ev => z.addEventListener(ev, () => z.classList.add("over")));
    ["dragleave", "drop", "change"].forEach(ev => z.addEventListener(ev, () => z.classList.remove("over")));
    if (rm) rm.querySelector("input").addEventListener("change", e => { if (e.target.checked) { input.value = ""; img.hidden = true; if (ph) ph.hidden = false; } else if (img.dataset.orig) { img.src = img.dataset.orig; img.hidden = false; if (ph) ph.hidden = true; } });
  });

  /* ---------- rich-text editor ---------- */
  $$("[data-editor]").forEach(ta => {
    const wrap = document.createElement("div"); wrap.className = "ed";
    const bar = document.createElement("div"); bar.className = "ed-bar"; bar.setAttribute("role", "toolbar"); bar.setAttribute("aria-label", "Formatting");
    const area = document.createElement("div"); area.className = "ed-area"; area.contentEditable = "true"; area.setAttribute("role", "textbox"); area.setAttribute("aria-multiline", "true"); area.dataset.ph = ta.getAttribute("placeholder") || "Start writing…";
    const foot = document.createElement("div"); foot.className = "ed-foot"; foot.innerHTML = "<span></span><span>Select text to format it</span>";
    const tools = [
      ["Bold", "<b>B</b>", () => document.execCommand("bold"), "bold"], ["Italic", "<i>I</i>", () => document.execCommand("italic"), "italic"], "|",
      ["Heading", "H2", () => block("h2"), "h2"], ["Subheading", "H3", () => block("h3"), "h3"], ["Paragraph", "¶", () => block("p"), "p"], "|",
      ["Bulleted list", "• List", () => document.execCommand("insertUnorderedList"), "ul"], ["Numbered list", "1. List", () => document.execCommand("insertOrderedList"), "ol"], ["Quote", "❝", () => block("blockquote"), "blockquote"], "|",
      ["Link", "Link", link, "a"], ["Remove link", "Unlink", () => document.execCommand("unlink")], ["Clear formatting", "Clear", () => { document.execCommand("removeFormat"); block("p"); }],
    ];
    function block(tag) { const cur = (document.queryCommandValue("formatBlock") || "").toLowerCase(); document.execCommand("formatBlock", false, cur === tag ? "p" : tag); }
    function link() {
      const sel = getSelection(); if (!sel.rangeCount || sel.isCollapsed) { window.toast("Select the text you want to link first.", "err"); return; }
      const url = prompt("Link address (https://… or /page)"); if (url) document.execCommand("createLink", false, url.trim());
    }
    tools.forEach(t => {
      if (t === "|") { const s = document.createElement("span"); s.className = "sep"; bar.append(s); return; }
      const b = document.createElement("button"); b.type = "button"; b.title = t[0]; b.setAttribute("aria-label", t[0]); b.innerHTML = t[1]; if (t[3]) b.dataset.state = t[3];
      b.addEventListener("mousedown", e => e.preventDefault());       // keep the text selection
      b.addEventListener("click", () => { area.focus(); t[2](); update(); });
      bar.append(b);
    });
    area.innerHTML = ta.value; ta.hidden = true;
    wrap.append(bar, area, foot); ta.parentNode.insertBefore(wrap, ta);
    const words = () => (area.innerText.trim().match(/\S+/g) || []).length;
    function update() {
      ta.value = area.innerHTML.replace(/<p><br><\/p>/g, "");
      foot.firstChild.textContent = words() + " words · ~" + Math.max(1, Math.round(words() / 200)) + " min read";
      const cur = (document.queryCommandValue("formatBlock") || "").toLowerCase();
      $$("button[data-state]", bar).forEach(b => { const s = b.dataset.state; let on = false; try { on = ["bold", "italic"].includes(s) ? document.queryCommandState(s) : ["ul", "ol"].includes(s) ? document.queryCommandState(s === "ul" ? "insertUnorderedList" : "insertOrderedList") : s === "a" ? !!(getSelection().anchorNode && getSelection().anchorNode.parentElement.closest("a")) : cur === s; } catch (e) {} b.classList.toggle("on", on); });
    }
    area.addEventListener("input", () => { update(); ta.dispatchEvent(new Event("input", { bubbles: true })); });
    document.addEventListener("selectionchange", () => { if (document.activeElement === area) update(); });
    area.addEventListener("paste", e => { e.preventDefault(); const t = (e.clipboardData || window.clipboardData).getData("text/plain"); document.execCommand("insertText", false, t); });   // paste as plain text, then format here
    area.addEventListener("keydown", e => { if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") { e.preventDefault(); link(); } });
    document.execCommand("defaultParagraphSeparator", false, "p");
    ta.form.addEventListener("submit", update); update();
    ta.form.__editor = { text: () => area.innerText.trim() };
  });

  /* ---------- excerpt helper ---------- */
  $$("[data-excerpt-from]").forEach(btn => btn.addEventListener("click", () => {
    const f = btn.closest("form"), target = $(btn.dataset.excerptFrom), text = f.__editor ? f.__editor.text().replace(/\s+/g, " ") : "";
    if (!text) { window.toast("Write the post body first.", "err"); return; }
    target.value = text.length > 160 ? text.slice(0, 157).replace(/\s+\S*$/, "") + "…" : text; target.dispatchEvent(new Event("input", { bubbles: true }));
  }));

  /* ---------- forms: unsaved-changes guard, Ctrl/Cmd+S, saving state ---------- */
  $$("form[data-guard]").forEach(f => {
    let dirty = false, submitting = false;
    const mark = () => { dirty = true; };
    f.addEventListener("input", mark); f.addEventListener("change", mark);
    f.addEventListener("submit", () => { submitting = true; $$("button[type=submit],button:not([type])", document).filter(b => b.form === f || b.getAttribute("form") === f.id).forEach(b => { b.dataset.t = b.innerHTML; b.disabled = true; b.innerHTML = "Saving…"; }); });
    window.addEventListener("beforeunload", e => { if (dirty && !submitting) { e.preventDefault(); e.returnValue = ""; } });
    document.addEventListener("keydown", e => { if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "s") { e.preventDefault(); f.requestSubmit(); } });
  });

  /* ---------- auto-submit selects / filters ---------- */
  $$("[data-autosubmit]").forEach(el => el.addEventListener("change", () => el.form.submit()));
})();

/* Bundled pictures ship as .svg illustrations until real .jpg photos are uploaded: fall back quietly */
const imgFallback = img => {
  if (!img.dataset.svg && /\.jpe?g(\?.*)?$/i.test(img.src)) { img.dataset.svg = "1"; img.src = img.src.replace(/\.jpe?g(\?.*)?$/i, ".svg"); }
  else img.style.visibility = "hidden";
};
document.addEventListener("error", e => { if (e.target.tagName === "IMG") imgFallback(e.target); }, true);
document.querySelectorAll("img").forEach(i => { if (i.complete && i.naturalWidth === 0 && i.getAttribute("src")) imgFallback(i); });   // images that failed before this script ran
