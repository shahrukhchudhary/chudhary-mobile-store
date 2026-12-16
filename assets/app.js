/* Chudhary Mobile store: filters, lock-screen effects. No dependencies. */
(function () {
  var SHOP = window.SHOP || {};
  var KEY = "cm_cart_v1";
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var money = function (n) { return Number(n) > 0 ? "Rs " + Number(n).toLocaleString("en-US") : "Ask for price"; };
  var esc = function (s) { var d = document.createElement("div"); d.textContent = s; return d.innerHTML; };

  /* ---------- shop filter ---------- */
  var chips = $$("#chips .chip"), subChips = $$("#subchips .chip"), subBox = $("#subchips");
  var curMain = "all", curSub = "all";
  function applyFilter(f, sub) {
    curMain = f; curSub = sub || "all";
    chips.forEach(function (c) { c.setAttribute("aria-pressed", c.getAttribute("data-f") === f ? "true" : "false"); });
    if (subBox) subBox.hidden = f !== "Accessory";
    subChips.forEach(function (c) { c.setAttribute("aria-pressed", c.getAttribute("data-sub") === curSub ? "true" : "false"); });
    var shown = 0;
    $$("#pgrid .pcard").forEach(function (p) {
      var g = function (k) { return p.getAttribute("data-" + k); };
      var ok = f === "all" || g("brand") === f || g("cat") === f || g("pta") === f || (g("pta") === "Both" && (f === "PTA" || f === "Non-PTA"));
      if (ok && f === "Accessory" && curSub !== "all") ok = g("acc") === curSub || g("brand") === curSub || g("grade") === curSub;
      p.hidden = !ok; if (ok) shown++;
    });
    var nm = $("#nomatch"); if (nm) nm.hidden = shown !== 0;
  }
  chips.forEach(function (c) { c.addEventListener("click", function () { applyFilter(c.getAttribute("data-f")); }); });
  subChips.forEach(function (c) { c.addEventListener("click", function () { applyFilter("Accessory", c.getAttribute("data-sub")); }); });
  $$("[data-filter]").forEach(function (a) { a.addEventListener("click", function () { applyFilter(a.getAttribute("data-filter")); }); });

  /* ---------- 3D / photo toggle + tilt ---------- */
  function bind3d(box) {
    var btns = $$(".vt button", box);
    btns.forEach(function (b) {
      b.addEventListener("click", function () {
        var real = b.getAttribute("data-v") === "real";
        box.classList.toggle("real-on", real);
        btns.forEach(function (o) { o.setAttribute("aria-pressed", o === b ? "true" : "false"); });
      });
    });
    var d3 = $(".d3", box);
    if (matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    box.addEventListener("pointermove", function (e) {
      if (box.classList.contains("real-on")) return;
      var r = box.getBoundingClientRect();
      var x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
      d3.style.transform = "perspective(700px) rotateY(" + (x * 22) + "deg) rotateX(" + (-y * 18) + "deg) scale(1.06)";
    });
    box.addEventListener("pointerleave", function () { d3.style.transform = ""; });
  }
  $$(".pimg.has3d").forEach(bind3d);

  /* ---------- PTA / Non-PTA chooser (popup and product page) ---------- */
  function bindChoices(scope) {
    $$(".ptachoice", scope).forEach(function (c) {
      var info = c.closest(".pm-info"), priceEl = $(".pprice b", info), link = $("a.btn-wa", info);
      var name = c.getAttribute("data-name"), P = { pta: +c.getAttribute("data-p1"), non: +c.getAttribute("data-p2") };
      var btns = $$("button", c);
      function set(k) {
        btns.forEach(function (b) { b.setAttribute("aria-pressed", b.getAttribute("data-o") === k ? "true" : "false"); });
        priceEl.textContent = money(P[k]);
        if (link) link.href = "https://wa.me/" + SHOP.phone + "?text=" + encodeURIComponent("Assalam o Alaikum, I want to order: " + name + " [" + (k === "pta" ? "PTA approved" : "Non-PTA") + "] (" + money(P[k]) + "). Is it available?");
      }
      btns.forEach(function (b) { b.addEventListener("click", function () { set(b.getAttribute("data-o")); }); });
      set("pta");
    });
  }
  bindChoices(document);

  /* ---------- product details popup ---------- */
  var modal = document.createElement("div");
  modal.className = "pmodal"; modal.hidden = true;
  modal.innerHTML = '<div class="pm-back" data-close></div><div class="pm-box" role="dialog" aria-modal="true" aria-label="Product details"><button class="pm-x" type="button" data-close aria-label="Close">&times;</button><div class="pm-media"></div><div class="pm-info"></div></div>';
  document.body.appendChild(modal);
  var pmMedia = $(".pm-media", modal), pmInfo = $(".pm-info", modal), lastCard = null;
  function openProduct(card) {
    lastCard = card;
    var src = $(".pimg", card).cloneNode(true);
    $$("img", src).forEach(function (i) { i.loading = "eager"; });
    pmMedia.innerHTML = ""; pmMedia.appendChild(src);
    if (src.classList.contains("has3d")) bind3d(src);
    var tag = $("small", card), name = $("h3", card).textContent, price = $(".pprice", card);
    var desc = card.getAttribute("data-desc") || "", ask = card.getAttribute("data-ask") || "";
    var parts = desc.split(/\s*[·•|\n]\s*/).filter(Boolean);
    var list = parts.length > 1
      ? '<ul class="pm-specs">' + parts.map(function (t) { return "<li>" + esc(t) + "</li>"; }).join("") + "</ul>"
      : (desc ? '<p class="pm-desc">' + esc(desc) + "</p>" : "");
    var both = card.getAttribute("data-pta") === "Both";
    var chooser = both ? '<div class="ptachoice" role="group" aria-label="PTA or Non-PTA" data-name="' + esc(name).replace(/"/g, "&quot;") + '" data-p1="' + card.getAttribute("data-p1") + '" data-p2="' + card.getAttribute("data-p2") + '"><span>Choose</span><button type="button" data-o="pta" aria-pressed="true">PTA approved</button><button type="button" data-o="non" aria-pressed="false">Non-PTA</button></div>' : "";
    pmInfo.innerHTML = '<div class="pm-tag">' + tag.innerHTML + "</div><h3>" + esc(name) + "</h3>" +
      '<div class="pprice">' + (both ? "<b>" + money(card.getAttribute("data-p1")) + "</b>" : price.innerHTML) + "</div>" + chooser + list +
      (ask ? '<a class="btn btn-wa" href="' + esc(ask).replace(/"/g, "&quot;") + '" target="_blank" rel="noopener"><svg class="ic" viewBox="0 0 24 24"><use href="#wa"/></svg>Order on WhatsApp</a>'
           : '<button class="btn btn-line" type="button" disabled>Sold out</button>');
    if (both) bindChoices(pmInfo);
    modal.hidden = false; document.body.classList.add("pm-open");
    $(".pm-x", modal).focus({ preventScroll: true });
  }
  function closeProduct() {
    modal.hidden = true; document.body.classList.remove("pm-open");
    if (lastCard) lastCard.focus({ preventScroll: true });
  }
  $$("#pgrid .pcard").forEach(function (card) {
    card.addEventListener("click", function (e) {
      if (e.target.closest(".vt, button")) return;
      var link = e.target.closest("a");
      if (link && link.classList.contains("choose")) { e.preventDefault(); openProduct(card); return; }
      if (link && !link.closest("h3")) return;
      if (link) e.preventDefault();
      openProduct(card);
    });
    card.addEventListener("keydown", function (e) {
      if (e.target === card && (e.key === "Enter" || e.key === " ")) { e.preventDefault(); openProduct(card); }
    });
  });
  modal.addEventListener("click", function (e) { if (e.target.closest("[data-close]")) closeProduct(); });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape" && !modal.hidden) closeProduct(); });

  /* ---------- lock-screen hero (home page only) ---------- */
  var clock = $("#clock");
  if (clock) {
    var dateEl = $("#date");
    var fmt = new Intl.DateTimeFormat("en-US", { timeZone: "Asia/Karachi", hour: "numeric", minute: "2-digit", hour12: true });
    var dfmt = new Intl.DateTimeFormat("en-GB", { timeZone: "Asia/Karachi", weekday: "long", day: "numeric", month: "long" });
    var last = "";
    var tick = function () {
      var now = new Date(), h = "", m = "", ap = "";
      fmt.formatToParts(now).forEach(function (p) { if (p.type === "hour") h = p.value; if (p.type === "minute") m = p.value; if (p.type === "dayPeriod") ap = p.value; });
      var s = h + ":" + m + ap; if (s === last) return;
      var first = last === ""; last = s;
      var d = ((h.length < 2 ? " " : "") + h + m).split("");
      var prev = clock.getAttribute("data-d") || "";
      clock.setAttribute("data-d", d.join(""));
      var cell = function (k) {
        return '<span class="d' + (!first && prev[k] !== d[k] ? " tick" : "") + '">' + (d[k] === " " ? "&nbsp;" : d[k]) + "</span>";
      };
      clock.innerHTML = cell(0) + cell(1) + '<span class="col">:</span>' + cell(2) + cell(3) + '<span class="ap">' + ap + "</span>";
      dateEl.textContent = dfmt.format(now) + " · Shahkot";
    };
    tick(); setInterval(tick, 1000);

    var lockEl = $("#top"), spot = $("#spot");
    lockEl.addEventListener("pointermove", function (e) {
      var b = lockEl.getBoundingClientRect();
      spot.style.setProperty("--mx", (e.clientX - b.left) + "px");
      spot.style.setProperty("--my", (e.clientY - b.top) + "px");
    });

    var slide = $("#slide"), thumb = $("#thumb"), fill = $("#fill"), txt = $("#slideTxt"), ghost = $("#waGhost");
    var dragging = false, startX = 0, x = 0;
    var maxX = function () { return slide.clientWidth - thumb.offsetWidth - 10; };
    var setX = function (v, smooth) {
      x = Math.max(0, Math.min(v, maxX()));
      thumb.style.transition = fill.style.transition = smooth ? "transform .35s cubic-bezier(.2,.9,.3,1), width .35s" : "none";
      thumb.style.transform = "translateX(" + x + "px)";
      fill.style.width = x === 0 ? "0" : (x + thumb.offsetWidth + 5) + "px";
    };
    var complete = function () {
      slide.classList.add("done"); setX(maxX(), true); txt.textContent = "Opening WhatsApp…";
      try { ghost.click(); } catch (e) {}
      setTimeout(function () { slide.classList.remove("done"); txt.textContent = "slide to chat on WhatsApp"; setX(0, true); }, 2600);
    };
    thumb.addEventListener("pointerdown", function (e) { dragging = true; startX = e.clientX - x; thumb.classList.add("drag"); thumb.setPointerCapture(e.pointerId); });
    thumb.addEventListener("pointermove", function (e) { if (dragging) setX(e.clientX - startX, false); });
    var end = function () { if (!dragging) return; dragging = false; thumb.classList.remove("drag"); if (x > maxX() * .82) complete(); else setX(0, true); };
    thumb.addEventListener("pointerup", end); thumb.addEventListener("pointercancel", end);
    thumb.addEventListener("keydown", function (e) { if (e.key === "Enter" || e.key === " ") { e.preventDefault(); complete(); } });
  }

  /* ---------- flashing terminal ---------- */
  var log = $("#termLog"), bar = $("#termBar");
  if (log) {
    var lines = ["> connecting to phone…", "> reading model and software version", "> loading clean software package", "> flashing…", "> verifying", "> done. Phone restarting ✓"];
    var reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce) { log.textContent = lines.join("\n"); bar.style.width = "100%"; }
    else {
      var step = 0;
      var run = function () {
        if (step === 0) { log.textContent = ""; bar.style.width = "0"; }
        log.textContent += (step ? "\n" : "") + lines[step];
        bar.style.width = Math.round(((step + 1) / lines.length) * 100) + "%";
        step++;
        if (step >= lines.length) { step = 0; setTimeout(run, 3200); } else setTimeout(run, 900);
      };
      run();
    }
  }

  /* ---------- opening hours: open now / closed ---------- */
  var hbox = $("#hours");
  if (hbox) {
    try {
      var H = JSON.parse(hbox.getAttribute("data-hours")), badge = $("#openBadge"), keys = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
      var parts = new Intl.DateTimeFormat("en-US", { timeZone: "Asia/Karachi", weekday: "short", hour: "numeric", minute: "numeric", hour12: false }).formatToParts(new Date()), wd = "", hh = 0, mm = 0;
      parts.forEach(function (p) { if (p.type === "weekday") wd = p.value; if (p.type === "hour") hh = +p.value % 24; if (p.type === "minute") mm = +p.value; });
      var mins = hh * 60 + mm, toM = function (t) { var a = t.split(":"); return +a[0] * 60 + +a[1]; };
      var say = function (t) { var a = t.split(":"), h2 = +a[0], ap = h2 >= 12 ? "pm" : "am"; h2 = h2 % 12 || 12; return h2 + (a[1] !== "00" ? ":" + a[1] : "") + " " + ap; };
      var li = $('li[data-day="' + wd + '"]', hbox); if (li) li.classList.add("today");
      var r = H[wd], isOpen = r && mins >= toM(r[0]) && mins < toM(r[1]), msg = "";
      if (isOpen) msg = "Open now · closes " + say(r[1]);
      else {
        var next = null;
        for (var k = 0; k < 8 && !next; k++) {
          var dn = keys[(keys.indexOf(wd) + k) % 7], rr = H[dn];
          if (rr && (k > 0 || mins < toM(rr[0]))) next = { d: k === 0 ? "" : k === 1 ? " tomorrow" : " " + dn, t: rr[0] };
        }
        msg = "Closed" + (next ? " · opens" + next.d + " " + say(next.t) : "");
      }
      badge.textContent = msg; badge.className = "open-badge " + (isOpen ? "on" : "off"); badge.hidden = false;
    } catch (e) {}
  }

  /* ---------- copy phone ---------- */
  var copy = $("#copyBtn");
  if (copy) copy.addEventListener("click", function () {
    var sel = function () { var r = document.createRange(); r.selectNodeContents($("#phoneTxt")); var s = getSelection(); s.removeAllRanges(); s.addRange(r); copy.textContent = "Selected"; };
    try { navigator.clipboard.writeText(SHOP.phoneShow).then(function () { copy.textContent = "Copied"; setTimeout(function () { copy.textContent = "Copy"; }, 1600); }, sel); } catch (e) { sel(); }
  });

  /* ---------- magnetic buttons ---------- */
  if (!matchMedia("(prefers-reduced-motion: reduce)").matches && matchMedia("(hover:hover)").matches) {
    $$(".btn").forEach(function (b) {
      b.addEventListener("pointermove", function (e) {
        var r = b.getBoundingClientRect();
        b.style.transform = "translate(" + ((e.clientX - r.left - r.width / 2) * .16) + "px," + ((e.clientY - r.top - r.height / 2) * .28) + "px)";
      });
      b.addEventListener("pointerleave", function () { b.style.transform = ""; });
    });
  }
})();
