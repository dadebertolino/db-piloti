/* DB Piloti: ricerca, filtri e dettaglio delle schede dello shortcode [db_piloti]. */
(function () {
  'use strict';

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function flag(iso) {
    return /^[A-Z]{2}$/.test(iso || '') ? String.fromCodePoint.apply(null, iso.split('').map(function (c) { return 0x1f1a5 + c.charCodeAt(0); })) : '';
  }

  function setup(wall) {
    var data = JSON.parse(wall.querySelector('[data-dbpl-json]').textContent);
    var t = data.t, lang = wall.getAttribute('data-lang');
    var items = Array.prototype.slice.call(wall.querySelectorAll('[data-dbpl-item]'));
    var q = wall.querySelector('[data-dbpl-q]');
    var count = wall.querySelector('[data-dbpl-count]');
    var none = wall.querySelector('[data-dbpl-none]');
    var dialog = wall.querySelector('[data-dbpl-dialog]');
    var body = wall.querySelector('[data-dbpl-body]');
    var sel = 'tutti', opener = null;

    function apply() {
      var ql = q ? q.value.trim().toLowerCase() : '';
      var shown = 0;
      items.forEach(function (li) {
        var ok = sel === 'tutti' || (sel === 'special' ? li.getAttribute('data-s') === '1' : li.getAttribute('data-n') === sel.slice(2));
        if (ok && ql) ok = li.getAttribute('data-q').indexOf(ql) !== -1;
        li.hidden = !ok;
        if (ok) shown++;
      });
      if (count) count.textContent = (count.getAttribute('data-tpl') || '%d').replace('%d', shown);
      none.hidden = shown > 0;
    }

    if (q) q.addEventListener('input', apply);
    wall.addEventListener('click', function (e) {
      var chip = e.target.closest('[data-dbpl-f]');
      if (chip) {
        sel = chip.getAttribute('data-dbpl-f');
        wall.querySelectorAll('[data-dbpl-f]').forEach(function (b) { b.setAttribute('aria-pressed', String(b === chip)); });
        apply();
        return;
      }
      var card = e.target.closest('[data-dbpl-open]');
      if (card) { opener = card; open(data.piloti[+card.getAttribute('data-dbpl-open')]); return; }
      if (e.target.closest('[data-dbpl-close]') || e.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', function () { if (opener) opener.focus(); });

    function row(label, value) {
      return value ? '<dt>' + esc(label) + '</dt><dd>' + esc(value) + '</dd>' : '';
    }

    function open(p) {
      var b = p.pallone || {};
      var name = (p.nome + ' ' + p.cognome).trim();
      var img = function (f, alt) { return f ? '<img src="' + esc(data.foto + f) + '" alt="' + esc(alt) + '">' : ''; };
      var info = p.info ? (p.info[lang] || p.info.it) : '';
      body.innerHTML =
        '<p class="dbpl-dialog__num">' + esc(p.numero) + '</p>' +
        '<h2 id="' + esc(data.id) + '-title">' + esc(name) + '</h2>' +
        (b.nome ? '<p class="dbpl-dialog__balloon">' + esc(b.nome) + '</p>' : '') +
        '<div class="dbpl-dialog__photos">' + img(p.foto_pallone, b.nome || '') + img(p.foto_pilota, name) + '</div>' +
        '<dl>' +
          row(t.country, p.nazione ? (flag(p.nazione) + ' ' + p.nazione).trim() : '') +
          row(t.reg, b.matricola) +
          row(t.maker, b.costruttore) +
          row(t.model, b.modello) +
          row(t.volume, b.volume_m3 ? b.volume_m3 + ' m³' : '') +
          row(t.year, b.anno) +
          row(t.shape, b.forma === 'special' ? t.special : t.classic) +
        '</dl>' +
        (info ? '<p class="dbpl-dialog__info">' + esc(info) + '</p>' : '');
      if (typeof dialog.showModal === 'function') dialog.showModal(); else dialog.setAttribute('open', '');
    }

    apply();
  }

  function boot() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-dbpl-wall]'), function (w) {
      if (w.querySelector('[data-dbpl-json]')) setup(w);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
