(function () {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const store = {
    get(k) { try { return JSON.parse(localStorage.getItem(k)) || []; } catch (e) { return []; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} },
  };
  const money = n => "$" + Number(n).toFixed(2);

  // 1. Broken/missing images -> labelled placeholder (fixes "images not loading")
  function placeholder(img) {
    if (img.dataset.fb) return;
    // 1st fallback: the bundled illustration (same name, .svg). A real photo named .jpg always wins.
    if (!img.dataset.svg && /\.jpg(\?.*)?$/.test(img.src)) { img.dataset.svg = "1"; img.src = img.src.replace(/\.jpg(\?.*)?$/, ".svg"); return; }
    img.dataset.fb = "1";
    let label = (img.dataset.ph || img.alt || "Churpaw").replace(/[<&]/g, ""); if (label.length > 30) label = label.slice(0, 28) + "…";
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600"><rect width="800" height="600" fill="#efe3d3"/><g fill="none" stroke="#c9b59d" stroke-width="6"><circle cx="400" cy="250" r="46"/><path d="M300 420l70-90 50 60 40-40 90 70z"/></g><text x="400" y="500" font-family="sans-serif" font-size="30" fill="#8a7761" text-anchor="middle">${label}</text></svg>`;
    img.src = "data:image/svg+xml;charset=utf-8," + encodeURIComponent(svg);
  }
  document.addEventListener("error", e => { if (e.target.tagName === "IMG") placeholder(e.target); }, true);
  $$("img").forEach(i => { if (i.complete && i.naturalWidth === 0) placeholder(i); });

  // 2. Mobile nav
  const toggle = $(".nav-toggle"), nav = $("#nav");
  if (toggle) toggle.addEventListener("click", () => toggle.setAttribute("aria-expanded", nav.classList.toggle("open")));

  // 3. Overlays (search, cart drawer, newsletter)
  const openO = id => { const o = $("#" + id); if (o) { o.hidden = false; const f = $("input", o); if (f) f.focus(); } };
  const reduceMotion = () => matchMedia("(prefers-reduced-motion: reduce)").matches;
  const closeAll = () => $$(".overlay:not([hidden]),.drawer:not([hidden])").forEach(o => {
    if (o.classList.contains("is-closing")) return;
    if (reduceMotion()) { o.hidden = true; return; }
    o.classList.add("is-closing");
    setTimeout(() => { o.hidden = true; o.classList.remove("is-closing"); }, 260);
  });
  document.addEventListener("click", e => {
    const op = e.target.closest("[data-open]");
    if (op) { renderCart(); openO(op.dataset.open); return; }
    if (e.target.closest("[data-close]") || e.target.classList.contains("overlay") || e.target.classList.contains("drawer")) closeAll();
  });
  document.addEventListener("keydown", e => { if (e.key === "Escape") closeAll(); });
  const nl = $("#newsletter");
  if (nl && !sessionStorage.getItem("nl-seen")) setTimeout(() => { if ($(".overlay:not([hidden]),.drawer:not([hidden])")) return; nl.hidden = false; try { sessionStorage.setItem("nl-seen", "1"); } catch (e) {} }, 8000);
  const nlf = $("#nl-form");
  if (nlf) nlf.addEventListener("submit", async e => {
    e.preventDefault();
    const i = $("input", nlf), m = $(".form-msg", nlf), btn = $("button.btn", nlf);
    if (!i.checkValidity() || !i.value) { m.textContent = "Please enter a valid email."; return; }
    btn.disabled = true;
    try {
      const r = await fetch(nlf.action, { method: "POST", headers: { "Accept": "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": $('meta[name="csrf-token"]').content }, body: JSON.stringify({ email: i.value }) });
      const d = await r.json().catch(() => ({}));
      m.textContent = r.ok ? d.message : (d.errors && d.errors.email ? d.errors.email[0] : "Something went wrong. Please try again.");
      if (r.ok) nlf.reset();
    } catch (err) { m.textContent = "Something went wrong. Please try again."; }
    btn.disabled = false;
  });

  // 4. Cart + wishlist. The cart is a list of product slugs where repeats mean quantity. Prices shown here are
  //    only a preview: the server re-prices every order from the database and the live sales.
  const SHOP = Object.assign({ freeOver: 50, flat: 5, maxPerLine: 20 }, window.SHOP);
  const prices = Object.fromEntries((window.PRODUCTS || []).map(p => [p.id, p]));
  const esc = t => String(t).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const r2 = n => Math.round(n * 100) / 100;
  const editing = document.body.classList.contains("cms-editing");   // page editor: show every block, never touch the real cart
  if ($("[data-clear-cart]") && !editing) store.set("cart", []);          // order confirmation page: the cart has been used
  const cartMap = () => { const m = new Map(); store.get("cart").forEach(id => { if (prices[id]) m.set(id, (m.get(id) || 0) + 1); }); return m; };
  const saveCart = m => { const l = []; m.forEach((q, id) => { for (let i = 0; i < q; i++) l.push(id); }); store.set("cart", l); };
  const clampQty = q => Math.max(0, Math.min(Math.floor(+q) || 0, SHOP.maxPerLine));
  const setQty = (id, q) => { const m = cartMap(); q = clampQty(q); q ? m.set(id, q) : m.delete(id); saveCart(m); renderCart(); };
  const totals = m => {
    let sub = 0, was = 0, n = 0;
    m.forEach((q, id) => { const p = prices[id]; sub += p.price * q; was += (p.was || p.price) * q; n += q; });
    sub = r2(sub); const ship = !n || sub >= SHOP.freeOver ? 0 : SHOP.flat;
    return { n, sub, save: r2(was - sub), ship, total: r2(sub + ship) };
  };
  const totalsHtml = t => `<dl class="totals"><div><dt>Items (${t.n})</dt><dd>${money(t.sub)}</dd></div>` +
    (t.save > 0 ? `<div class="save"><dt>Sale savings</dt><dd>−${money(t.save)}</dd></div>` : "") +
    `<div><dt>Shipping</dt><dd>${t.n ? (t.ship ? money(t.ship) : "Free") : "–"}</dd></div><div class="grand"><dt>Total</dt><dd>${money(t.total)}</dd></div></dl>` +
    (t.n && t.ship ? `<p class="ship-note">Add ${money(SHOP.freeOver - t.sub)} more for free shipping.</p>` : "");
  const priceHtml = p => `${p.was ? `<del>${money(p.was)}</del> ` : ""}${money(p.price)}`;
  const lineHtml = (id, q, mode) => {
    const p = prices[id];
    const qty = mode === "static" ? `<small class="muted">Qty ${q}</small>`
      : `<span class="qty sm"><button type="button" data-cl-dec="${id}" aria-label="One less of ${esc(p.name)}">−</button><b aria-live="polite">${q}</b><button type="button" data-cl-inc="${id}" aria-label="One more of ${esc(p.name)}" ${q >= SHOP.maxPerLine ? "disabled" : ""}>+</button></span>`;
    return `<li class="cl"><a class="co-thumb" href="${p.url}"><img src="${p.image}" alt="" data-ph="${esc(p.name)}"></a><span class="co-name"><a href="${p.url}">${esc(p.name)}</a><small class="price">${priceHtml(p)}</small>${qty}</span><span class="cl-end"><b>${money(p.price * q)}</b>${mode === "static" ? "" : `<button type="button" class="link small" data-cl-remove="${id}">Remove</button>`}</span></li>`;
  };
  function renderCart() {
    const m = cartMap(), t = totals(m), box = $("#cart-items");
    $$("[data-cart-count]").forEach(c => { const changed = c.textContent !== String(t.n); c.textContent = t.n; if (changed && c.dataset.ready) { c.classList.remove("bump"); void c.offsetWidth; c.classList.add("bump"); } c.dataset.ready = "1"; });
    const lines = [...m].map(([id, q]) => lineHtml(id, q, "edit")).join("");
    if (box) box.innerHTML = t.n
      ? `<ul class="cl-list">${lines}</ul>${totalsHtml(t)}<div class="drawer-btns"><a class="btn btn-ghost dark btn-block" href="/cart">View cart</a><a class="btn btn-block" href="/checkout">Checkout</a></div>`
      : '<p class="muted">Your cart is empty.</p><a class="btn btn-block" href="/shop">Start shopping</a>';
    const mini = $("[data-mini-cart]"); if (mini) mini.innerHTML = t.n ? `<p>${t.n} item(s) in your cart. <a class="link" href="/cart">View cart</a></p>` : '<p class="muted">No products in the cart.</p>';

    const page = $("[data-cart-page]");
    if (page) { page.hidden = !t.n && !editing; $("#cart-empty").hidden = !!t.n && !editing; $("#cart-lines").innerHTML = `<ul class="cl-list big">${lines}</ul>`; $("[data-totals]", page).innerHTML = totalsHtml(t); }
    const co = $("[data-checkout]");
    if (co) {
      co.hidden = !t.n && !editing; $("#co-empty").hidden = !!t.n && !editing;
      $("#co-lines").innerHTML = `<ul class="cl-list">${[...m].map(([id, q]) => lineHtml(id, q, "static")).join("")}</ul><p class="small" style="margin:.2rem 0 1rem"><a class="link" href="/cart">Edit cart</a></p>`;
      $("[data-totals]", co).innerHTML = totalsHtml(t);
      co.elements.cart.value = JSON.stringify(Object.fromEntries(m)); co.elements.expected_total.value = t.total.toFixed(2);
    }
  }
  function renderWish() {
    const w = store.get("wish");
    $$("[data-wish-count]").forEach(c => { const changed = c.textContent !== String(w.length); c.textContent = w.length; if (changed && c.dataset.ready) { c.classList.remove("bump"); void c.offsetWidth; c.classList.add("bump"); } c.dataset.ready = "1"; });
    $$("[data-wish]").forEach(b => { const on = w.includes(b.dataset.wish); b.setAttribute("aria-pressed", on); });
    const grid = $("#wish-grid");
    if (grid) { $$(".pcard", grid).forEach(c => (c.hidden = !w.includes(c.dataset.id))); $("#wish-empty").hidden = w.length > 0; }
  }
  document.addEventListener("click", e => {
    const a = e.target.closest("[data-add]");
    if (a) {
      const q = a.dataset.qtyFrom ? clampQty($(a.dataset.qtyFrom).value) || 1 : 1, m = cartMap();
      m.set(a.dataset.add, Math.min((m.get(a.dataset.add) || 0) + q, SHOP.maxPerLine)); saveCart(m); renderCart();
      if (a.dataset.go) { location.href = a.dataset.go; return; }
      const t = a.textContent; a.textContent = "Added ✓"; setTimeout(() => (a.textContent = t), 1200);
    }
    const w = e.target.closest("[data-wish]");
    if (w) { const l = store.get("wish"), id = w.dataset.wish; store.set("wish", l.includes(id) ? l.filter(x => x !== id) : [...l, id]); renderWish(); }
    const inc = e.target.closest("[data-cl-inc]"), dec = e.target.closest("[data-cl-dec]"), del = e.target.closest("[data-cl-remove]");
    if (inc) setQty(inc.dataset.clInc, (cartMap().get(inc.dataset.clInc) || 0) + 1);
    if (dec) setQty(dec.dataset.clDec, (cartMap().get(dec.dataset.clDec) || 0) - 1);
    if (del) setQty(del.dataset.clRemove, 0);
    const st = e.target.closest(".qty:not(.sm) [data-step]");
    if (st) { const i = $("input", st.closest(".qty")); i.value = Math.max(1, Math.min(SHOP.maxPerLine, (+i.value || 1) + +st.dataset.step)); }
  });
  $$(".qty:not(.sm) input").forEach(i => i.addEventListener("change", () => { i.value = Math.max(1, Math.min(SHOP.maxPerLine, Math.floor(+i.value) || 1)); }));
  const checkout = $("[data-checkout]");
  if (checkout) {
    checkout.addEventListener("submit", e => { renderCart(); const b = $("[data-place]", checkout); if (!cartMap().size) { e.preventDefault(); return; } b.disabled = true; b.textContent = "Placing order…"; });
    const firstErr = $(".err, .co-alert"); if (firstErr) firstErr.scrollIntoView({ block: "center" });
  }
  window.addEventListener("storage", () => { renderCart(); renderWish(); });   // another tab changed the cart
  renderCart(); renderWish();

  // 5. Hero slider
  const hero = $(".hero");
  if (hero) {
    const slides = $$(".slide", hero), dots = $(".dots", hero); let n = 0, timer;
    slides.forEach((_, i) => { const b = document.createElement("button"); b.setAttribute("aria-label", "Slide " + (i + 1)); b.onclick = () => go(i); dots.append(b); });
    const go = i => { n = (i + slides.length) % slides.length; slides.forEach((s, k) => s.classList.toggle("on", k === n)); $$("button", dots).forEach((d, k) => d.classList.toggle("on", k === n)); clearInterval(timer); if (!matchMedia("(prefers-reduced-motion: reduce)").matches) timer = setInterval(() => go(n + 1), 6000); };
    $$("[data-hero]", hero).forEach(b => b.addEventListener("click", () => go(n + +b.dataset.hero)));
    go(0);
  }

  // 6. Carousels (scroll-snap tracks)
  $$("[data-scroll]").forEach(b => b.addEventListener("click", () => { const t = $(b.dataset.scroll); t.scrollBy({ left: t.clientWidth * +b.dataset.dir * 0.9, behavior: "smooth" }); }));

  // 7. Sale countdown: counts down to the featured sale's end (data-end). When it hits zero the page reloads once,
  //    so the server can show the next live sale (or hide the block) with its own end time.
  const cd = $("#countdown");
  if (cd && Date.parse(cd.dataset.end)) {
    const end = Date.parse(cd.dataset.end);
    const tick = () => {
      const s = Math.max(0, Math.floor((end - Date.now()) / 1000)), v = { d: Math.floor(s / 86400), h: Math.floor(s % 86400 / 3600), m: Math.floor(s % 3600 / 60), s: s % 60 };
      for (const k in v) $(`[data-cd=${k}]`, cd).textContent = String(v[k]).padStart(2, "0");
      if (s === 0 && !document.body.classList.contains("cms-editing")) {
        clearInterval(timer);
        const mark = "cd-reloaded-" + end;
        if (!sessionStorage.getItem(mark)) { try { sessionStorage.setItem(mark, "1"); } catch (e) {} setTimeout(() => location.reload(), 1500); }
      }
    };
    const timer = setInterval(tick, 1000); tick();
  }

  // 8. Shop: grid size toggle (category / search / sort are handled by the server via the query string)
  const grid = $("#pgrid");
  if (grid) $$(".view button").forEach(b => b.addEventListener("click", () => { $$(".view button").forEach(x => x.classList.toggle("on", x === b)); grid.className = "pgrid cols-" + b.dataset.cols; }));

  // Hero fills the first screen: height = viewport minus topbar + header (measured, so it stays right on mobile)
  var tb = document.querySelector(".topbar"), sh = document.querySelector(".site-header");
  var setHdr = function () {
    var h = (tb ? tb.offsetHeight : 0) + (sh ? sh.offsetHeight : 0);
    document.documentElement.style.setProperty("--hdr", h + "px");
    document.documentElement.style.setProperty("--sticky", (sh ? sh.offsetHeight : 0) + "px");
  };
  setHdr(); window.addEventListener("resize", setHdr); window.addEventListener("load", setHdr);

  // Compact one-line header once the page is scrolled. The layout change itself can't be transitioned in CSS,
  // so each piece is animated from its old position to its new one (FLIP) and the height eases between the two.
  document.documentElement.classList.add("js");
  var toTop = $(".to-top");
  if (sh) {
    var compact = false, morphTimer;
    var parts = function () { return [".hd-l", ".logo", ".hd-r"].map(function (q) { return $(q, sh); }).concat($$(".nav .wrap > *", sh)).filter(Boolean); };
    var morph = function (on) {
      if (reduceMotion() || window.innerWidth <= 900) { sh.classList.toggle("compact", on); return; }
      clearTimeout(morphTimer);
      var els = parts(), first = els.map(function (e) { return e.getBoundingClientRect(); }), h0 = sh.getBoundingClientRect().height;
      els.forEach(function (e) { e.style.transition = "none"; e.style.transform = ""; });
      sh.style.height = ""; sh.classList.toggle("compact", on);
      var h1 = sh.getBoundingClientRect().height;
      els.forEach(function (e, i) { var l = e.getBoundingClientRect(); e.style.transform = "translate(" + (first[i].left - l.left) + "px," + (first[i].top - l.top) + "px)"; });
      sh.style.transition = "none"; sh.style.height = h0 + "px"; sh.style.overflow = "hidden";
      void sh.offsetWidth;
      els.forEach(function (e) { e.style.transition = "transform .45s cubic-bezier(.4,0,.2,1)"; e.style.transform = ""; });
      sh.style.transition = "height .45s cubic-bezier(.4,0,.2,1), box-shadow .35s"; sh.style.height = h1 + "px";
      morphTimer = setTimeout(function () {
        els.forEach(function (e) { e.style.transition = ""; e.style.transform = ""; });
        sh.style.transition = ""; sh.style.height = ""; sh.style.overflow = "";
        document.documentElement.style.setProperty("--sticky", sh.offsetHeight + "px");
      }, 480);
    };
    var onScroll = function () {
      var y = window.scrollY, want = compact ? y > 60 : y > 160;
      if (want !== compact) { compact = want; morph(compact); }
      if (toTop) toTop.classList.toggle("show", y > 500);
    };
    window.addEventListener("scroll", onScroll, { passive: true }); onScroll();
  }
  // Back to top: go to the very top of the page (href="#top" only reaches the sticky header, which leaves the top bar hidden)
  if (toTop) toTop.addEventListener("click", function (e) { e.preventDefault(); window.scrollTo({ top: 0, behavior: reduceMotion() ? "auto" : "smooth" }); toTop.blur(); });

  // Deep links: open a linked FAQ item, and make sure linked content isn't stuck invisible behind the fade-in
  var openHash = function () {
    var t = location.hash && document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (!t) return;
    if (t.tagName === "DETAILS") t.open = true;
    var sec = t.closest("main > section"); if (sec) sec.classList.add("in");
  };
  window.addEventListener("hashchange", openHash);

  // Sections fade up as they scroll into view (only added by JS, so no-JS visitors still see everything)
  var targets = $$("main > section:not(.hero):not(.page-hero)");
  if ("IntersectionObserver" in window && targets.length && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add("in"); io.unobserve(en.target); } });
    }, { threshold: 0.08, rootMargin: "0px 0px -6% 0px" });
    targets.forEach(function (s) { s.classList.add("reveal"); io.observe(s); });
  }
  openHash();
})();
