(function () {
  if (window.__mwwlFront) return;
  window.__mwwlFront = true;
  function cfg() {
    if (window.__mwwlCfg) return window.__mwwlCfg;
    var el = document.getElementById("mwwl-config");
    try { window.__mwwlCfg = el ? JSON.parse(el.textContent) : {}; }
    catch (e) { window.__mwwlCfg = {}; }
    return window.__mwwlCfg;
  }
  function $(id) { return document.getElementById(id); }
  function show(el, on) { if (!el) return; if (on) el.removeAttribute("hidden"); else el.setAttribute("hidden", "hidden"); }
  function escapeHtml(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (ch) {
      return ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[ch];
    });
  }
  function rest(path, opts) {
    var c = cfg();
    var url = (c.rest || "/wp-json/mwwl/v1/") + path.replace(/^\//, "");
    opts = opts || {};
    opts.headers = opts.headers || {};
    opts.headers["X-WP-Nonce"] = c.nonce || "";
    opts.headers["Accept"] = "application/json";
    if (opts.body && typeof opts.body === "object" && !(opts.body instanceof FormData)) {
      opts.headers["Content-Type"] = "application/json";
      opts.body = JSON.stringify(opts.body);
    }
    opts.credentials = "same-origin";
    return fetch(url, opts).then(function (r) { return r.json().then(function (j) { j._status = r.status; return j; }); });
  }
  function statusLabel(st) {
    return ({ waiting: "Waiting", ready: "Your table is ready", seated: "Seated", cancelled: "Cancelled", no_show: "No show" })[st] || st;
  }
  function renderParty(p) {
    var html = '<div class="mwwl-done">';
    html += '<p class="mwwl-code">' + escapeHtml(p.code) + "</p>";
    html += '<p class="mwwl-who">' + escapeHtml(p.name) + "</p>";
    html += '<p class="mwwl-sub">Party of ' + escapeHtml(p.party_size);
    if (p.list) html += " · " + escapeHtml(p.list);
    if (p.place) html += " · Place " + escapeHtml(p.place) + " in line";
    html += "</p>";
    html += '<p class="mwwl-balance">' + escapeHtml(statusLabel(p.status)) + "</p>";
    if (p.quote_minutes && p.status === "waiting") html += '<p class="mwwl-sub">Quoted about ' + escapeHtml(p.quote_minutes) + " minutes</p>";
    html += '<p><button type="button" class="mwwl-btn mwwl-btn-ghost" id="mwwl-again">Join another party</button></p></div>';
    return html;
  }
  function scrollHeading() {
    var el = $("mwwl-heading");
    if (el && el.scrollIntoView) el.scrollIntoView({ block: "start" });
    else window.scrollTo(0, 0);
  }
  function boot() {
    var wrap = $("mwwl-wrap");
    if (!wrap) return;
    rest("bootstrap").then(function (data) {
      if (data && data.nonce) cfg().nonce = data.nonce;
      if (data && data.join_nonce) cfg().joinNonce = data.join_nonce;
    });
    var join = $("mwwl-join");
    if (join) {
      join.addEventListener("submit", function (e) {
        e.preventDefault();
        var err = $("mwwl-err");
        show(err, false);
        rest("join", { method: "POST", body: {
          name: ($("mwwl-name") || {}).value || "",
          party_size: parseInt(($("mwwl-size") || {}).value || "1", 10),
          phone: ($("mwwl-phone") || {}).value || "",
          list_id: $("mwwl-list") ? (parseInt($("mwwl-list").value, 10) || 0) : 0,
          join_nonce: cfg().joinNonce || ""
        }}).then(function (data) {
          if (!data.ok) { err.textContent = data.message || "Could not join."; show(err, true); return; }
          var res = $("mwwl-result");
          res.innerHTML = renderParty(data.party);
          show(res, true);
          show(join, false);
          show($("mwwl-lookup"), false);
          scrollHeading();
        });
      });
    }
    var lookup = $("mwwl-lookup");
    if (lookup) {
      lookup.addEventListener("submit", function (e) {
        e.preventDefault();
        var err = $("mwwl-lookup-err");
        show(err, false);
        rest("status?code=" + encodeURIComponent(($("mwwl-code") || {}).value || "")).then(function (data) {
          if (!data.ok) { err.textContent = data.message || "No party matched that code."; show(err, true); return; }
          var res = $("mwwl-result");
          res.innerHTML = renderParty(data.party);
          show(res, true);
          show($("mwwl-join"), false);
          show(lookup, false);
          scrollHeading();
        });
      });
    }
    wrap.addEventListener("click", function (e) {
      if (e.target && e.target.id === "mwwl-again") {
        show($("mwwl-join"), true);
        show($("mwwl-lookup"), true);
        show($("mwwl-result"), false);
        scrollHeading();
      }
    });
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
  else boot();
})();
