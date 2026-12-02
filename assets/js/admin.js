/* Panel admin: menu, pencarian cepat, aksi massal, saklar otomatis, pratinjau builder soal. */
(function () {
  'use strict';
  var d = document, b = d.body;
  function ls(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }
  function $(s, r) { return (r || d).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); }

  /* ---- menu samping ---- */
  if (ls('adm_min') === '1' && innerWidth >= 900) b.classList.add('sb-min');
  var min = $('#admMin');
  if (min) min.addEventListener('click', function () { b.classList.toggle('sb-min'); ls('adm_min', b.classList.contains('sb-min') ? '1' : '0'); });
  var burger = $('#admBurger'), scrim = $('#admScrim');
  if (burger) burger.addEventListener('click', function () { b.classList.add('sb-open'); });
  if (scrim) scrim.addEventListener('click', function () { b.classList.remove('sb-open'); });
  $$('.adm-grp').forEach(function (g) {
    var k = 'adm_g_' + g.getAttribute('data-g'), h = $('.adm-gh', g);
    if (!h) return;
    if (ls(k) === '0' && !g.classList.contains('has')) { g.classList.add('tutup'); h.setAttribute('aria-expanded', 'false'); }
    h.addEventListener('click', function () {
      var t = g.classList.toggle('tutup');
      h.setAttribute('aria-expanded', t ? 'false' : 'true');
      ls(k, t ? '0' : '1');
    });
  });

  /* ---- "/" untuk mencari, Ctrl/Cmd+S untuk menyimpan form utama ---- */
  d.addEventListener('keydown', function (e) {
    var tag = (e.target.tagName || '').toLowerCase(), ketik = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
    if (e.key === '/' && !ketik) { var q = $('#admQ'); if (q) { e.preventDefault(); q.focus(); q.select(); } }
    if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
      var f = $('form[data-hotkey]');
      if (f) { e.preventDefault(); if (f.requestSubmit) f.requestSubmit(); else f.submit(); }
    }
    if (e.key === 'Escape') b.classList.remove('sb-open');
  });

  /* ---- tutup catatan ---- */
  d.addEventListener('click', function (e) {
    var t = e.target.closest && e.target.closest('[data-tutup]');
    if (t) t.parentNode.remove();
  });

  /* ---- saklar & select yang langsung menyimpan ---- */
  d.addEventListener('change', function (e) {
    var el = e.target;
    if (el.hasAttribute && el.hasAttribute('data-autosubmit') && el.form) {
      if (el.type === 'checkbox') { var h = el.form.querySelector('input[type=hidden][name=nilai]'); if (h) h.value = el.checked ? '1' : '0'; }
      el.form.submit();
    }
  });

  /* ---- aksi massal di tabel ---- */
  $$('[data-bulk]').forEach(function (form) {
    var all = $('[data-bulk-all]', form), bar = $('.bulk', form), cnt = $('[data-bulk-n]', form);
    function boxes() { return $$('input[name="ids[]"]', form); }
    function upd() {
      var n = boxes().filter(function (x) { return x.checked; }).length;
      if (bar) bar.classList.toggle('on', n > 0);
      if (cnt) cnt.textContent = n;
      if (all) { all.checked = n > 0 && n === boxes().length; all.indeterminate = n > 0 && n < boxes().length; }
    }
    form.addEventListener('change', function (e) {
      if (e.target === all) boxes().forEach(function (x) { x.checked = all.checked; });
      upd();
    });
    form.addEventListener('submit', function (e) {
      var s = e.submitter, aksi = s && s.value;
      if (aksi === 'hapus' && !confirm('Hapus soal terpilih? Soal yang sudah pernah dijawab hanya dinonaktifkan.')) e.preventDefault();
      if (aksi === 'pindah') { var t = $('[name=tujuan]', form); if (t && !t.value) { e.preventDefault(); t.focus(); alert('Pilih tujuan dulu.'); } }
    });
    upd();
  });

  /* ---- filter daftar di sisi klien (pemilih soal tes) ---- */
  $$('[data-saring]').forEach(function (inp) {
    var target = $(inp.getAttribute('data-saring'));
    if (!target) return;
    function jalan() {
      var q = inp.value.trim().toLowerCase(), top = ($('[data-saring-topik]') || {}).value || '';
      $$('[data-teks]', target).forEach(function (r) {
        var ok = (!q || r.getAttribute('data-teks').indexOf(q) >= 0) && (!top || r.getAttribute('data-topik') === top);
        r.style.display = ok ? '' : 'none';
      });
      $$('[data-grup]', target).forEach(function (g) {
        var ada = $$('[data-topik="' + g.getAttribute('data-grup') + '"]', target).some(function (r) { return r.style.display !== 'none'; });
        g.style.display = ada ? '' : 'none';
      });
    }
    inp.addEventListener('input', jalan);
    var sel = $('[data-saring-topik]');
    if (sel) sel.addEventListener('change', jalan);
  });
  $$('[data-pilih-grup]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var g = btn.getAttribute('data-pilih-grup');
      var rs = $$('[data-topik="' + g + '"] input[type=checkbox]').filter(function (x) { return x.closest('[data-teks]').style.display !== 'none'; });
      var semua = rs.every(function (x) { return x.checked; });
      rs.forEach(function (x) { x.checked = !semua; });
      rs.length && rs[0].dispatchEvent(new Event('change', { bubbles: true }));
    });
  });
  var jml = $('#jmlPilih');
  if (jml) {
    var hitung = function () {
      var n = $$('.pick-l input[type=checkbox]:checked').length;
      jml.textContent = n;
      $$('[data-n-grup]').forEach(function (el) {
        var g = el.getAttribute('data-n-grup');
        el.textContent = $$('[data-topik="' + g + '"] input:checked').length + '/' + $$('[data-topik="' + g + '"] input').length;
      });
    };
    d.addEventListener('change', function (e) { if (e.target.closest && e.target.closest('.pick-l')) hitung(); });
    hitung();
  }

  /* ---- builder soal: sisip rumus + pratinjau langsung ---- */
  d.addEventListener('DOMContentLoaded', function () {
  var bf = $('form[data-builder]');
  if (!bf) return;
  {
    var mode = bf.getAttribute('data-builder'), pv = $('#pvBox'), timer = null, aktifTa = $('textarea[name=teks]', bf);
    $$('textarea, input[type=text]', bf).forEach(function (el) { el.addEventListener('focus', function () { aktifTa = el; }); });
    $$('.mtb button', bf).forEach(function (bt) {
      bt.addEventListener('click', function () {
        var el = aktifTa, s = bt.getAttribute('data-sisip'), pos = s.indexOf('|'); s = s.replace('|', '');
        if (!el) return;
        var a = el.selectionStart || 0, z = el.selectionEnd || 0;
        el.value = el.value.slice(0, a) + s + el.value.slice(z);
        el.focus();
        var p = a + (pos >= 0 ? pos : s.length);
        el.setSelectionRange(p, p);
        jadwal();
      });
    });
    function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }).replace(/\n/g, '<br>'); }
    function mathIn(el) { if (window.ML && ML.math) ML.math(el); }
    function lokal() {
      var f = new FormData(bf), huruf = ['a', 'b', 'c', 'd'], k = (f.get('kunci') || '').toLowerCase();
      var h = '<div class="pv-q">' + (esc(f.get('teks') || '') || '<span class="mute">Teks soal tampil di sini…</span>') + '</div><ol class="pv-o">';
      huruf.forEach(function (x) { h += '<li class="' + (k === x ? 'ok' : '') + '"><span class="k">' + x.toUpperCase() + '</span><span class="ot">' + (esc(f.get(x) || '') || '<span class="mute">…</span>') + '</span></li>'; });
      h += '</ol><div class="pv-b">' + (f.get('pembahasan') ? '<b>Pembahasan.</b> ' + esc(f.get('pembahasan')) : '') + '</div>';
      pv.innerHTML = h;
      mathIn(pv);
    }
    function server() {
      var f = new FormData(bf);
      f.delete('gambar');
      fetch(bf.getAttribute('data-pratinjau'), { method: 'POST', body: f, headers: { 'X-CSRF': (window.ML || {}).csrf || '' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) { if (j && j.html !== undefined) { pv.innerHTML = j.html; mathIn(pv); } })
        .catch(function () {});
    }
    function jadwal() { clearTimeout(timer); timer = setTimeout(mode === 'server' ? server : lokal, mode === 'server' ? 450 : 150); }
    bf.addEventListener('input', jadwal);
    bf.addEventListener('change', function (e) { if (e.target.name === 'bab_id') modeTkp(); jadwal(); });
    function modeTkp() {
      var sel = $('select[name=bab_id]', bf);
      if (!sel) return;
      var tkp = sel.options[sel.selectedIndex].getAttribute('data-sub') === 'TKP';
      $$('.tkp-only', bf).forEach(function (e) { e.classList.toggle('hide', !tkp); });
      $$('.kunci-only', bf).forEach(function (e) { e.classList.toggle('hide', tkp); });
    }
    modeTkp();
    if (pv) (mode === 'server' ? server : lokal)();
    var ubah = false;
    bf.addEventListener('input', function () { ubah = true; });
    bf.addEventListener('submit', function () { ubah = false; });
    window.addEventListener('beforeunload', function (e) { if (ubah) { e.preventDefault(); e.returnValue = ''; } });
  }
  });

  /* ---- tab di sisi klien (pengaturan) ---- */
  var ct = $('[data-ctabs]');
  if (ct) {
    var tabs = $$('a', ct), secs = $$('section[data-tab]'), hid = $('#ptab');
    var buka = function (k) {
      var ada = secs.some(function (x) { return x.getAttribute('data-tab') === k; });
      if (!ada) k = secs[0].getAttribute('data-tab');
      secs.forEach(function (x) { x.hidden = x.getAttribute('data-tab') !== k; });
      tabs.forEach(function (a) { if (a.getAttribute('href') === '#' + k) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); });
      if (hid) hid.value = k;
    };
    tabs.forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); var k = a.getAttribute('href').slice(1); history.replaceState(null, '', '#' + k); buka(k); }); });
    d.addEventListener('invalid', function (e) { var s = e.target.closest && e.target.closest('section[data-tab]'); if (s && s.hidden) buka(s.getAttribute('data-tab')); }, true);
    buka(location.hash.slice(1));
  }
})();
