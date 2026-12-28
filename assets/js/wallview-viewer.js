/* WallView AR for WooCommerce: 3D and AR viewer (ES module, loaded on the first tap of the button).
 * Builds a real-size GLB of the artwork in the browser (assets/js/engine) and shows it with <model-viewer>.
 * AR routes:
 *  - iPhone / iPad: our own USDZ -> AR Quick Look (engine/usdz.js), anchored on walls ("wall") or free ("free");
 *  - Android: model-viewer WebXR, ar-placement="wall", fixed scale (Chrome + Google Play Services for AR);
 *  - elsewhere: the 3D preview at real size, with a clear message.
 * Nothing is sent anywhere: the picture comes from the store, the model is made on the device. */
import { layoutPanel, atlasPlan, modelAtlas, FRAME_CM, MAT_CM } from "./engine/panel.js?ver=1.0.0";
import { paintAtlas, encodeCanvas } from "./engine/atlas_canvas.js?ver=1.0.0";
import { buildGlb } from "./engine/glb.js?ver=1.0.0";

var QUICK_LOOK = (function () {
  var a = document.createElement("a");
  return !!(a.relList && a.relList.supports && a.relList.supports("ar"));
})();
var ANDROID = /android/i.test(navigator.userAgent || "");
var mvReady = null;
var st = null; // state of the open viewer

function loadModelViewer(S) {
  if (window.customElements.get("model-viewer")) return Promise.resolve();
  if (!mvReady) {
    // Optional decoders of model-viewer (Draco, KTX2, Lottie) are never needed: the GLB made here uses none of them.
    // They point to the plugin folder anyway, so model-viewer can never call a third-party CDN.
    var local = S.vendorUrl + "model-viewer/";
    self.ModelViewerElement = Object.assign(self.ModelViewerElement || {}, {
      dracoDecoderLocation: local + "draco/",
      ktx2TranscoderLocation: local + "basis/",
      lottieLoaderLocation: local + "lottie/LottieLoader.js"
    });
    mvReady = import(S.modelViewerUrl).then(function () { return window.customElements.whenDefined("model-viewer"); });
  }
  return mvReady;
}

function el(tag, cls, text) {
  var e = document.createElement(tag);
  if (cls) e.className = cls;
  if (text != null) e.textContent = text;
  return e;
}

function num(n) {
  var lang = document.documentElement.lang || undefined;
  try { return Number(n).toLocaleString(lang, { maximumFractionDigits: 1 }); } catch (e) { return String(Math.round(n * 10) / 10); }
}
// "50 × 70 cm" / "19.7 × 27.6 in"
function pair(wCm, hCm, unit) {
  var k = unit === "in" ? 2.54 : 1;
  return num(wCm / k) + " × " + num(hCm / k) + " " + unit;
}
function sameSize(a, b) { return Math.abs(a.wCm - b.wCm) < 0.05 && Math.abs(a.hCm - b.hCm) < 0.05; }

function loadImage(src) {
  return new Promise(function (ok, ko) {
    var img = new Image();
    img.crossOrigin = "anonymous"; // needed to paint the picture into the texture (same site: always allowed)
    img.decoding = "async";
    img.onload = function () { ok(img); };
    img.onerror = function () { ko(new Error("image failed: " + src)); };
    img.src = src;
  });
}

// Distinct sizes of the product: one per variation size (in variation order), or the product size.
function sizeList(cfg) {
  var out = [];
  (cfg.variations || []).forEach(function (v) {
    if (!v.size) return;
    for (var i = 0; i < out.length; i++) if (sameSize(out[i].size, v.size)) { out[i].variations.push(v); return; }
    out.push({ size: v.size, variations: [v] });
  });
  if (!out.length && cfg.size) out.push({ size: cfg.size, variations: [] });
  return out;
}

function status(text, warn) {
  if (!st) return;
  st.ui.status.textContent = text || "";
  st.ui.status.classList.toggle("wallview-warn", !!warn);
}

function mode() { return st.cfg.type === "canvas" ? "canvas" : "print"; }
function unitFor(size) { return st.S.units === "product" ? (size.unit === "in" ? "in" : "cm") : st.S.units; }

// Artwork size in cm: the variation size, minus frame and mat when the merchant ticked "size includes the frame".
function artSize() {
  var s = st.sizes[st.sizeIndex].size, w = s.wCm, h = s.hCm;
  if (st.cfg.sizeOuter && mode() === "print") {
    var around = 2 * ((st.frame !== "none" ? st.frameCm : 0) + (st.mat ? st.matCm : 0));
    if (w - around >= 1 && h - around >= 1) { w -= around; h -= around; }
  }
  return { wCm: w, hCm: h };
}

// Image of the current choice: picture of the chosen variation, else the product picture.
function currentImage() {
  var v = st.variation;
  return v && v.image ? v.image : st.cfg.image;
}

// ---------- UI ----------
function chip(label, pressed, onclick) {
  var b = el("button", "wallview-chip", label);
  b.type = "button";
  b.setAttribute("aria-pressed", pressed ? "true" : "false");
  b.addEventListener("click", onclick);
  return b;
}

function group(label) {
  var g = el("div", "wallview-group");
  g.appendChild(el("div", "wallview-label", label));
  var row = el("div", "wallview-chips");
  g.appendChild(row);
  st.ui.panel.insertBefore(g, st.ui.summary);
  return row;
}

function render() {
  var T = st.T, ui = st.ui;
  Array.prototype.slice.call(ui.panel.querySelectorAll(".wallview-group")).forEach(function (g) { g.remove(); });
  if (st.sizes.length > 1) {
    var sizeRow = group(T.size);
    st.sizes.forEach(function (s, i) {
      sizeRow.appendChild(chip(s.size.label, i === st.sizeIndex, function () { chooseSize(i); }));
    });
  }
  if (mode() === "print" && st.S.choice) {
    var frameRow = group(T.frame);
    var frames = st.cfg.type === "photoframe" ? ["black", "white", "oak"] : ["none", "black", "white", "oak"];
    frames.forEach(function (f) {
      frameRow.appendChild(chip(T[f] || f, st.frame === f, function () { st.frame = f; render(); rebuild(); }));
    });
    var matRow = group(T.mat);
    matRow.appendChild(chip(T.noMat, !st.mat, function () { st.mat = false; render(); rebuild(); }));
    matRow.appendChild(chip(T.withMat, st.mat, function () { st.mat = true; render(); rebuild(); }));
  }
}

// Size chosen in the viewer: matching variation (other attributes kept), and the same size in the product form.
function chooseSize(i) {
  st.sizeIndex = i;
  var entry = st.sizes[i];
  var v = null;
  if (entry.variations.length) {
    v = entry.variations[0];
    if (st.variation) {
      // keep the other attributes (colour, paper...) of the variation the shopper had chosen
      var best = -1, prev = st.variation;
      entry.variations.forEach(function (x) {
        var score = 0;
        Object.keys(x.attrs || {}).forEach(function (k) { if (k !== st.cfg.sizeAttr && x.attrs[k] === (prev.attrs || {})[k]) score++; });
        if (score > best) { best = score; v = x; }
      });
    }
  }
  st.variation = v;
  syncForm(v);
  render();
  rebuild(true);
}

function syncForm(v) {
  var key = st.cfg.sizeAttr, form = st.ctx.form;
  if (!v || !key || !form || !v.attrs || !v.attrs[key]) return;
  var value = v.attrs[key];
  var fields = Array.prototype.filter.call(form.querySelectorAll("[name]"), function (f) { return f.getAttribute("name") === key; });
  fields.forEach(function (f) {
    if (f.tagName === "SELECT") {
      var has = Array.prototype.some.call(f.options, function (o) { return o.value === value; });
      if (has && f.value !== value) { f.value = value; f.dispatchEvent(new Event("change", { bubbles: true })); }
    } else if (f.type === "radio" && f.value === value && !f.checked) {
      f.checked = true; f.dispatchEvent(new Event("change", { bubbles: true }));
    }
  });
}

function build(root, cfg) {
  var T = st.T;
  root.innerHTML = "";
  var wrap = el("div", "wallview-viewer");
  var head = el("div", "wallview-head");
  var title = el("h2", "wallview-title", cfg.title);
  title.id = "wallview-title-" + cfg.productId;
  head.appendChild(title);
  wrap.appendChild(head);

  var stage = el("div", "wallview-stage");
  var mv = document.createElement("model-viewer");
  var attrs = {
    alt: cfg.title, ar: "", "ar-modes": "webxr", "ar-placement": "wall", "ar-scale": "fixed",
    "camera-controls": "", "touch-action": "pan-y", "interaction-prompt": "none",
    "camera-orbit": "0deg 90deg 3m", "field-of-view": "30deg",
    "min-camera-orbit": "-75deg 15deg 0.4m", "max-camera-orbit": "75deg 165deg 6m",
    "shadow-intensity": "1", "shadow-softness": "0.9", "environment-image": "neutral", exposure: "1.05"
  };
  Object.keys(attrs).forEach(function (k) { mv.setAttribute(k, attrs[k]); });
  var hiddenAr = el("button", "wallview-hidden");
  hiddenAr.slot = "ar-button"; hiddenAr.setAttribute("aria-hidden", "true"); hiddenAr.tabIndex = -1;
  mv.appendChild(hiddenAr);
  var dimW = el("div", "wallview-dim"), dimH = el("div", "wallview-dim");
  dimW.slot = "hotspot-w"; dimW.setAttribute("data-position", "0 -0.5 0"); dimW.setAttribute("data-normal", "0 0 1");
  dimH.slot = "hotspot-h"; dimH.setAttribute("data-position", "0.5 0 0"); dimH.setAttribute("data-normal", "0 0 1");
  mv.appendChild(dimW); mv.appendChild(dimH);
  stage.appendChild(mv);
  stage.appendChild(el("div", "wallview-badge", T.badge));
  wrap.appendChild(stage);

  var panel = el("div", "wallview-panel");
  var summary = el("p", "wallview-summary");
  panel.appendChild(summary);
  var arBtn = el("button", "wallview-ar");
  arBtn.type = "button";
  arBtn.innerHTML = '<svg aria-hidden="true" focusable="false" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 8V5a2 2 0 0 1 2-2h3M16 3h3a2 2 0 0 1 2 2v3M21 16v3a2 2 0 0 1-2 2h-3M8 21H5a2 2 0 0 1-2-2v-3"/><rect x="8" y="7" width="8" height="10" rx="1"/></svg>';
  arBtn.appendChild(el("span", "", T.arButton));
  panel.appendChild(arBtn);
  var stat = el("p", "wallview-status");
  stat.setAttribute("role", "status"); stat.setAttribute("aria-live", "polite");
  panel.appendChild(stat);
  panel.appendChild(el("p", "wallview-privacy", T.privacy));
  wrap.appendChild(panel);
  root.appendChild(wrap);

  var dlg = root.closest("dialog");
  if (dlg) dlg.setAttribute("aria-labelledby", title.id);

  st.mv = mv;
  st.ui = { panel: panel, summary: summary, status: stat, arBtn: arBtn, dimW: dimW, dimH: dimH, stage: stage };
  arBtn.addEventListener("click", onAr);
  mv.addEventListener("ar-status", function (e) {
    if (e.detail.status === "failed") status(T.arFailed, true);
    if (e.detail.status === "session-started") status("");
  });
  mv.addEventListener("ar-tracking", function (e) { if (e.detail.status === "not-tracking") status(T.arTracking, true); });
  mv.addEventListener("error", function () { status(T.modelError, true); });
}

// ---------- model ----------
async function rebuild(imageMayChange) {
  if (!st) return;
  var token = ++st.build, my = st;
  var img = currentImage();
  if (imageMayChange || !st.art || st.artSrc !== img.src) {
    try {
      var picture = await loadImage(img.src);
      if (my !== st || token !== st.build) return;
      st.art = picture; st.artSrc = img.src;
    } catch (e) {
      if (my === st) status(st.T.imageError, true);
      return;
    }
  }
  var a = artSize();
  var L = layoutPanel({ wCm: a.wCm, hCm: a.hCm, mode: mode(), frame: st.frame, frameCm: st.frameCm, mat: st.mat, matCm: st.matCm });
  var plan = atlasPlan(L), canvas = paintAtlas(L, plan, st.art);
  var image = await encodeCanvas(canvas, false);
  if (my !== st || token !== st.build) return;
  var model = modelAtlas(L, plan, image), glb = buildGlb(model);
  var src = URL.createObjectURL(new Blob([glb], { type: "model/gltf-binary" }));
  st.urls.push(src);
  st.current = { L: L, model: model, canvas: canvas, bytes: glb.length };
  st.usdz = null; st.usdzPromise = null;
  st.mv.src = src;
  labels(L, a);
  status("");
  if (QUICK_LOOK) setTimeout(function () { if (my === st && token === st.build) makeUsdz().catch(function () {}); }, 400);
}

function labels(L, a) {
  var size = st.sizes[st.sizeIndex].size, unit = unitFor(size), T = st.T;
  var outW = L.W * 100, outH = L.H * 100;
  var k = unit === "in" ? 2.54 : 1;
  st.ui.dimW.textContent = num(outW / k) + " " + unit;
  st.ui.dimH.textContent = num(outH / k) + " " + unit;
  st.mv.updateHotspot({ name: "hotspot-w", position: "0 " + (-L.H / 2 - 0.07) + " " + L.zTop });
  st.mv.updateHotspot({ name: "hotspot-h", position: (L.W / 2 + 0.12) + " 0 " + L.zTop });
  var line = T.artwork.replace("%s", st.cfg.sizeOuter ? pair(a.wCm, a.hCm, unit) : (unitFor(size) === size.unit ? size.label : pair(a.wCm, a.hCm, unit)));
  if (L.framed || L.hasMat) {
    var tpl = L.framed && L.hasMat ? T.withBoth : L.framed ? T.withFrame : T.withMatSize;
    line += " · " + tpl.replace("%s", pair(outW, outH, unit));
  }
  st.ui.summary.textContent = line;
}

// iPhone: USDZ made from the same mesh and texture
function makeUsdz() {
  if (st.usdz) return Promise.resolve(st.usdz);
  if (st.usdzPromise) return st.usdzPromise;
  var cur = st.current, my = st;
  if (!cur) return Promise.reject(new Error("no model"));
  st.usdzPromise = import(st.S.usdzUrl).then(function (m) {
    my.usdzModule = m;
    return m.buildUsdz(cur.model, cur.canvas, st.S.iosMode === "free" ? "libre" : "mur");
  }).then(function (bytes) {
    if (my !== st || st.current !== cur) throw new Error("stale");
    var url = URL.createObjectURL(new Blob([bytes], { type: "model/vnd.usdz+zip" }));
    st.urls.push(url);
    st.usdz = { bytes: bytes, url: url };
    return st.usdz;
  });
  return st.usdzPromise;
}

async function onAr() {
  var T = st.T, btn = st.ui.arBtn;
  if (QUICK_LOOK && st.current) {
    if (st.usdz && st.usdzModule) { st.usdzModule.openQuickLook(st.usdz.url, true); status(T.arHint); return; } // keeps the tap gesture
    btn.disabled = true; status(T.arIphone);
    try {
      var u = await makeUsdz();
      st.usdzModule.openQuickLook(u.url, true);
      status(T.arHint);
    } catch (e) { status(T.arFailed, true); }
    btn.disabled = false;
    return;
  }
  if (st.mv.canActivateAR) { status(T.arStarting); st.mv.activateAR(); return; }
  status(ANDROID ? T.arAndroid : T.arDesktop, true);
}

// ---------- public API (used by wallview.js) ----------
export async function open(root, cfg, ctx) {
  close();
  var S = ctx.settings || {};
  st = {
    cfg: cfg, ctx: ctx, S: S, T: S.i18n || {}, sizes: sizeList(cfg), sizeIndex: 0, variation: null,
    frame: cfg.frame || "none", mat: !!cfg.mat, frameCm: S.frameCm > 0 ? S.frameCm : FRAME_CM, matCm: S.matCm > 0 ? S.matCm : MAT_CM,
    art: null, artSrc: null, build: 0, current: null, usdz: null, usdzPromise: null, usdzModule: null, urls: [], mv: null, ui: null
  };
  if (!st.sizes.length) { root.textContent = st.T.noSize; return; }
  if (ctx.variationId && cfg.variations) {
    cfg.variations.forEach(function (v) { if (v.id === ctx.variationId) st.variation = v; });
  }
  if (st.variation && st.variation.size) {
    st.sizes.forEach(function (s, i) { if (sameSize(s.size, st.variation.size)) st.sizeIndex = i; });
  } else if (cfg.size) {
    st.sizes.forEach(function (s, i) { if (sameSize(s.size, cfg.size)) st.sizeIndex = i; });
  }
  var my = st;
  await loadModelViewer(S);
  if (my !== st) return;
  build(root, cfg);
  render();
  await rebuild(true);
}

export function close() {
  if (!st) return;
  var urls = st.urls, mv = st.mv;
  st = null;
  if (mv && mv.parentNode) mv.parentNode.removeChild(mv);
  setTimeout(function () { urls.forEach(function (u) { URL.revokeObjectURL(u); }); }, 1000);
}
