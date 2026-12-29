(function () {
  if (window.__mwwlDesk) return;
  window.__mwwlDesk = true;
  function cfg() {
    if (window.__mwwlDeskCfg) return window.__mwwlDeskCfg;
    var el = document.getElementById("mwwl-desk-config");
    try { window.__mwwlDeskCfg = el ? JSON.parse(el.textContent) : {}; }
    catch (e) { window.__mwwlDeskCfg = {}; }
    return window.__mwwlDeskCfg;
  }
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
  var state = { q: "", list: 0, data: null };
  function card(p) {
    var html = '<article class="mwwl-d-card" data-id="' + p.id + '">';
    html += '<span class="mwwl-d-badge">' + escapeHtml(p.status) + "</span>";
    html += "<h3>" + escapeHtml(p.name) + "</h3>";
    html += '<p class="mwwl-d-meta">' + escapeHtml(p.code) + " · Party of " + escapeHtml(p.party_size);
    if (p.quote_minutes) html += " · Quoted " + escapeHtml(p.quote_minutes) + " min";
    html += " · Waited " + escapeHtml(p.waited_minutes) + " min";
    if (p.list) html += " · " + escapeHtml(p.list);
    html += "</p>";
    if (p.status === "waiting" || p.status === "ready") {
      html += '<form class="mwwl-d-quote" data-id="' + p.id + '"><label class="mwwl-label">Wait quote (minutes) <input class="mwwl-d-input mwwl-d-quote-min" type="number" min="0" max="600" value="' + (parseInt(p.quote_minutes, 10) || 0) + '"></label> <button type="submit" class="mwwl-d-btn">Save quote</button></form>';
    }
    if (p.status === "ready" && p.notify_draft) {
      html += '<p class="mwwl-d-draft"><span class="mwwl-label">Ready message (logged, not sent):</span> ' + escapeHtml(p.notify_draft) + "</p>";
    }
    html += '<div class="mwwl-d-actions">';
    if (p.status === "waiting") {
      html += '<button type="button" class="mwwl-d-btn mwwl-d-btn-main" data-act="ready" data-id="' + p.id + '">Table ready</button>';
      html += '<button type="button" class="mwwl-d-btn" data-act="cancel" data-id="' + p.id + '">Cancel</button>';
    }
    if (p.status === "ready") {
      html += '<button type="button" class="mwwl-d-btn mwwl-d-btn-main" data-act="seat" data-id="' + p.id + '">Seat</button>';
      html += '<button type="button" class="mwwl-d-btn" data-act="noshow" data-id="' + p.id + '">No show</button>';
    }
    html += "</div></article>";
    return html;
  }
  function render() {
    var root = document.getElementById("mwwl-desk");
    if (!root || !state.data) return;
    var d = state.data;
    var html = '<div class="mwwl-d-brand"><p class="mwwl-kicker">Waitlist</p>';
    html += '<p class="mwwl-d-sub">' + escapeHtml(d.studio || "") + "</p>";
    var lists = (d.lists || []).filter(function (l) { return l.id > 0; });
    if (lists.length > 1) {
      html += '<p><label class="mwwl-label" for="mwwl-d-list">List</label> <select class="mwwl-d-input" id="mwwl-d-list"><option value="0">All lists</option>';
      lists.forEach(function (l) { html += '<option value="' + parseInt(l.id, 10) + '"' + (state.list === parseInt(l.id, 10) ? " selected" : "") + ">" + escapeHtml(l.name) + "</option>"; });
      html += "</select></p>";
    }
    html += '<p class="mwwl-d-meta">' + escapeHtml(d.waiting || 0) + " waiting</p>";
    if (cfg().can_manage) html += '<p><button type="button" class="mwwl-d-style-open">Style</button></p>';
    html += "</div>";
    html += '<form id="mwwl-d-search"><input class="mwwl-d-search" type="search" placeholder="Name, phone, or code" value="' + escapeHtml(state.q) + '" aria-label="Search parties"></form>';
    html += '<form id="mwwl-d-add" class="mwwl-d-issue"><h3>Add a party</h3>';
    html += '<label class="mwwl-label" for="mwwl-d-name">Name</label><input class="mwwl-d-input" id="mwwl-d-name" name="name" required>';
    html += '<label class="mwwl-label" for="mwwl-d-size">Party size</label><input class="mwwl-d-input" id="mwwl-d-size" name="party_size" type="number" min="1" max="12" value="2" required>';
    html += '<p class="mwwl-err" id="mwwl-d-err" hidden></p>';
    html += '<p><button class="mwwl-d-btn mwwl-d-btn-main" type="submit">Add to the list</button></p></form>';
    html += '<div id="mwwl-d-list">';
    if (!d.parties || !d.parties.length) html += '<p class="mwwl-d-empty">No parties on the list.</p>';
    else d.parties.forEach(function (p) { html += card(p); });
    html += "</div>";
    root.innerHTML = html;
  }
  function load() {
    var q = state.q ? ("?q=" + encodeURIComponent(state.q)) : "";
    if (state.list) q += (q ? "&" : "?") + "list_id=" + state.list;
    return rest("desk" + q).then(function (data) {
      if (!data.ok) return;
      state.data = data;
      render();
    });
  }
  function boot() {
    var root = document.getElementById("mwwl-desk");
    if (!root) return;
    root.addEventListener("submit", function (e) {
      if (e.target && e.target.id === "mwwl-d-search") { e.preventDefault(); state.q = (e.target.querySelector("input") || {}).value || ""; load(); }
      if (e.target && e.target.classList && e.target.classList.contains("mwwl-d-quote")) {
        e.preventDefault();
        var qf = e.target;
        var qi = qf.querySelector(".mwwl-d-quote-min");
        rest("quote", { method: "POST", body: { id: parseInt(qf.getAttribute("data-id"), 10), quote_minutes: parseInt((qi || {}).value || "0", 10) || 0 } }).then(function (data) {
          if (!data.ok) { alert(data.message || "Could not save the quote."); return; }
          load();
        });
        return;
      }
      if (e.target && e.target.id === "mwwl-d-add") {
        e.preventDefault();
        var f = e.target;
        rest("add", { method: "POST", body: { name: (f.name || {}).value || "", party_size: parseInt((f.party_size || {}).value || "1", 10), list_id: state.list || 0 } }).then(function (data) {
          if (!data.ok) { var err = document.getElementById("mwwl-d-err"); if (err) { err.textContent = data.message || "Could not add."; err.removeAttribute("hidden"); } return; }
          load();
        });
      }
    });
    root.addEventListener("click", function (e) {
      var btn = e.target.closest && e.target.closest("[data-act]");
      if (!btn) return;
      var act = btn.getAttribute("data-act");
      var id = parseInt(btn.getAttribute("data-id"), 10);
      var path = { ready: "ready", seat: "seat", cancel: "cancel", noshow: "noshow" }[act];
      if (!path) return;
      rest(path, { method: "POST", body: { id: id } }).then(function (data) {
        if (!data.ok) { alert(data.message || "Update failed."); return; }
        load();
      });
    });
    root.addEventListener("change", function (e) {
      if (e.target && e.target.id === "mwwl-d-list") { state.list = parseInt(e.target.value, 10) || 0; load(); }
    });
    root.addEventListener("input", function (e) {
      if (e.target && e.target.classList.contains("mwwl-d-search")) {
        state.q = e.target.value || "";
        clearTimeout(state.t);
        state.t = setTimeout(load, 250);
      }
    });
    load();
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
  else boot();

  function mwwlCanManage() {
    var c = (typeof cfg === "function" ? cfg() : null) || (typeof C !== "undefined" ? C : null) || (typeof mwwlDesk !== "undefined" ? mwwlDesk : null) || {};
    return !!(c.can_manage);
  }
  function mwwlOpenStyle() {
    if (typeof root !== "undefined" && root) root.hidden = true;
    var pan = document.getElementById("mwwl-desk-style");
    if (pan) pan.hidden = false;
  }
  function mwwlCloseStyle() {
    var pan = document.getElementById("mwwl-desk-style");
    if (pan) pan.hidden = true;
    if (typeof root !== "undefined" && root) root.hidden = false;
  }
  function mwwlSaveStyle(e) {
    e.preventDefault();
    var form = e.target;
    var body = {};
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.disabled) return;
      if ((el.type === "radio" || el.type === "checkbox") && !el.checked) return;
      body[el.name] = el.value;
    });
    delete body.action;
    delete body._wpnonce;
    delete body._wp_http_referer;
    var c = (typeof cfg === "function" ? cfg() : null) || (typeof C !== "undefined" ? C : null) || (typeof mwwlDesk !== "undefined" ? mwwlDesk : null) || {};
    fetch((c.rest || "") + "style", {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/json",
        "X-WP-Nonce": c.nonce || "",
        "Accept": "application/json"
      },
      body: JSON.stringify(body)
    }).then(function (r) {
      return r.json().then(function (j) {
        if (!r.ok) throw new Error((j && j.message) || "Could not save style.");
        return j;
      });
    }).then(function () {
      var msg = document.getElementById("mwwl-style-saved");
      if (msg) msg.hidden = false;
    }).catch(function (err) {
      alert((err && err.message) || "Could not save style.");
    });
  }
  function mwwlBindStyle() {
    if (!mwwlCanManage()) return;
    document.addEventListener("click", function (e) {
      var t = e.target;
      if (!t || !t.classList) return;
      if (t.classList.contains("mwwl-d-style-open")) { e.preventDefault(); mwwlOpenStyle(); }
      if (t.classList.contains("mwwl-d-style-back")) { e.preventDefault(); mwwlCloseStyle(); }
    });
    var form = document.getElementById("mwwl-style-form");
    if (form) form.addEventListener("submit", mwwlSaveStyle);
    if (/[?&]view=style(?:&|$)/.test(location.search || "")) mwwlOpenStyle();
  }
  mwwlBindStyle();

})();
