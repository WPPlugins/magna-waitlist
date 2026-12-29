(function () {
  var form = document.getElementById("mwwl-style-form");
  var preview = document.getElementById("mwwl-style-preview");
  if (!form || !preview || typeof mwwlStyle === "undefined") return;
  var fonts = mwwlStyle.fonts || {};
  var theme = mwwlStyle.theme || {};
  var fallback = mwwlStyle.fallback || {};

  function val(id, attr) {
    var el = document.getElementById(id);
    return el ? el[attr || "value"] : "";
  }
  function mode() {
    var r = form.querySelector('input[name=mode]:checked');
    return r ? r.value : "theme";
  }
  function apply() {
    var m = mode();
    var accent, button, text, bg, radius, font;
    if (m === "theme") {
      accent = theme.accent || fallback.accent;
      button = theme.button || accent;
      text = theme.text || fallback.text;
      bg = theme.background || fallback.background;
      radius = "14px";
      font = "inherit";
    } else {
      accent = val("mwwl-accent") || fallback.accent;
      button = val("mwwl-button") || accent;
      text = val("mwwl-text") || fallback.text;
      bg = val("mwwl-bg") || fallback.background;
      radius = (val("mwwl-radius") || "14") + "px";
      font = fonts[val("mwwl-font")] || "inherit";
    }
    preview.style.setProperty("--mwwl-accent", accent);
    preview.style.setProperty("--mwwl-button", button);
    preview.style.setProperty("--mwwl-text", text);
    preview.style.setProperty("--mwwl-bg", bg);
    preview.style.setProperty("--mwwl-radius", radius);
    preview.style.setProperty("--mwwl-font", font);
    var label = document.getElementById("mwwl-radius-val");
    if (label) label.textContent = (val("mwwl-radius") || "14") + "px";
  }
  form.addEventListener("input", apply);
  form.addEventListener("change", apply);
  apply();
})();
