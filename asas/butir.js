/* Komponen tampilan tiap jenis butir ujian KKA.
   KKAButir.gambar(soal, wadah, konteks) menggambar satu butir. Jawaban dibaca/ditulis lewat konteks
   (c.jawab(), c.set(nilai|null)); keadaan tampilan yang bukan jawaban (sel terpilih, putaran roda) di c.ui().
   Semua interaksi cukup ketuk/klik, tanpa seret. Tidak ada umpan balik benar/salah. */
(function () {
  'use strict';
  var R = window.KKARumus;
  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html !== undefined) e.innerHTML = html; return e; }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
  function ic(n, c) { return '<svg class="ic' + (c ? ' ' + c : '') + '" aria-hidden="true"><use href="#i-' + n + '"/></svg>'; }
  function tombol(cls, html, fn, label) {
    var b = el('button', cls, html); b.type = 'button'; if (label) b.setAttribute('aria-label', label);
    b.addEventListener('click', fn); return b;
  }
  function tanya(t) { return '<p class="tanya">' + esc(t) + '</p>'; }
  function ceritaBlok(s) {
    return (s.cerita ? '<div class="cerita-lab">' + s.cerita.map(function (x) { return '<p>' + esc(x) + '</p>'; }).join('') + '</div>' : '') +
      (s.tugas ? '<div class="tugas"><b>' + ic('cek') + 'Tugasmu</b><ol>' + s.tugas.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ol></div>' : '');
  }
  /** Tombol Simpan jawaban untuk butir isian: menyimpan ke server sekarang dan menutup papan ketik HP. */
  /* Tombol Simpan jawaban hanya MENANDAI: "jawabanku untuk butir ini yang ini". Jawaban sudah tersimpan
     di HP sejak diketik; pengiriman ke server tetap lewat antrean acak (lihat kka.js), jadi 300 siswa
     yang menekan tombol bersamaan tidak membebani server. Tanda disimpan di ui supaya tetap ada saat
     siswa pindah butir, dan hilang otomatis kalau jawabannya diubah lagi. */
  function tombolSimpan(c) {
    var ui = c.ui(), sidik = function () { return JSON.stringify(c.jawab()); };
    function tampil(ok) { b.classList.toggle('ok', ok); b.querySelector('span').textContent = ok ? 'Jawaban tersimpan' : 'Simpan jawaban'; }
    var b = tombol('btn simpan-jawab', ic('simpan') + '<span>Simpan jawaban</span>', function () {
      if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
      if (!c.jawab()) { c.roti('Jawaban masih kosong.'); return; }
      ui.tanda = sidik(); c.simpan(); tampil(true); c.getar(15);
    });
    b.segar = function () { tampil(!!ui.tanda && ui.tanda === sidik()); };
    b.segar();
    return b;
  }
  /** Pilihan bersegmen: [[nilai, label], ...] */
  function segmen(pilihan, aktif, fn, cls) {
    var w = el('div', 'segmen' + (cls ? ' ' + cls : ''));
    pilihan.forEach(function (p) {
      var b = tombol('seg' + (p[0] === aktif ? ' on' : ''), esc(p[1]), function () { fn(p[0]); });
      b.setAttribute('aria-pressed', p[0] === aktif); w.appendChild(b);
    });
    return w;
  }

  /* =====================================================================
     A. Pilihan ganda: kartu cerita chat/notifikasi (1-19) dan layar AI tiruan (20-25)
     ===================================================================== */
  /** Layar tiruan untuk butir 1-19: chat, notifikasi, asisten AI, atau kartu aplikasi. */
  function situasiBlok(s) { return '<div class="situasi"><small>Situasi</small>' + s.situasi.map(function (x) { return '<p>' + esc(x) + '</p>'; }).join('') + '</div>'; }
  function gelembung(p, grup, i) {
    if (p.dari === 'sistem') return '<div class="chat-sistem">' + esc(p.teks) + '</div>';
    var aku = p.dari === 'aku', isi = '';
    if (p.media === 'foto') isi += '<div class="chat-foto"><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M4 18l5-5 3 3 3-3 5 5"/></svg></span><small>' + esc(p.ket || 'Foto') + '</small></div>';
    if (p.media === 'suara') isi += '<div class="chat-suara"><span class="cs-main">' + ic('main') + '</span><span class="cs-gel">' + new Array(15).join('<i></i>') + '</span><small>' + esc(p.ket || '') + '</small></div>';
    if (p.teks) isi += '<span>' + esc(p.teks) + '</span>';
    return '<div class="gelembung' + (aku ? ' aku' : '') + '" style="--n:' + i + '">' + (grup && !aku ? '<b class="g-nama">' + esc(p.dari) + '</b>' : '') + isi + '</div>';
  }
  function layarTiruan(L) {
    if (L.jenis === 'chat') {
      var grup = /anggota|tenggat/.test(L.sub || ''), awal = L.judul.charAt(0) === '+' ? ic('suara') : esc(L.judul.charAt(0));
      return '<div class="layar-chat"><div class="chat-kep"><span class="ava">' + awal + '</span><span><b>' + esc(L.judul) + '</b><small>' + esc(L.sub || '') + '</small></span></div>' +
        '<div class="chat-isi">' + L.pesan.map(function (p, i) { return gelembung(p, grup, i); }).join('') + '</div></div>';
    }
    if (L.jenis === 'notif') {
      return '<div class="layar-notif"><div class="notif-atas"><span>Layar kunci</span><span>' + ic('lonceng') + '</span></div>' + L.notif.map(function (n) {
        return '<div class="notif"><span class="notif-ikon">' + ic('lonceng') + '</span><div class="notif-isi"><div class="notif-kep"><b>' + esc(n.app) + '</b><small>' + esc(n.waktu || 'baru saja') + '</small></div>' +
          '<b class="notif-judul">' + esc(n.dari) + '</b><p>' + esc(n.teks) + '</p></div></div>';
      }).join('') + '</div>';
    }
    if (L.jenis === 'ai') {
      return '<div class="layar-ai"><div class="ai-kep"><span class="ai-logo">' + ic('bintang') + '</span><span><b>Asisten AI</b><small>Layar tiruan untuk ujian</small></span></div><div class="ai-isi">' +
        L.pesan.map(function (p) { return p.dari === 'aku' ? '<div class="ai-aku"><p>' + esc(p.teks) + '</p></div>' : '<div class="ai-balas"><span class="ai-logo kecil">' + ic('bintang') + '</span><p>' + esc(p.teks) + '</p></div>'; }).join('') +
        '</div><div class="ai-komposer"><span class="ai-draf' + (L.draf ? ' isi' : '') + '">' + esc(L.draf || 'Tulis pesan...') + '</span><span class="ai-kirim">' + ic('kirim') + '</span></div></div>';
    }
    return '<div class="layar-app"><div class="app-kep"><span class="app-ikon">' + ic(/email/i.test(L.app) ? 'kirim' : /musik/i.test(L.app) ? 'musik' : /status/i.test(L.app) ? 'awan' : 'teks') + '</span><span><b>' + esc(L.app) + '</b><small>' + esc(L.judul) + '</small></span></div>' +
      '<dl>' + L.baris.map(function (b) { return '<div><dt>' + esc(b[0]) + '</dt><dd>' + esc(b[1]) + '</dd></div>'; }).join('') + '</dl></div>';
  }
  function pg(s, w, c) {
    if (s.layar) {
      w.innerHTML = situasiBlok(s) + layarTiruan(s.layar) + tanya(s.tanya);
    } else if (s.gaya === 'ai') {
      w.innerHTML = '<div class="layar-ai"><div class="ai-kep"><span class="ai-logo">' + ic('bintang') + '</span><span><b>' + esc(s.app) + '</b><small>Layar tiruan untuk ujian</small></span></div>' +
        '<div class="ai-isi"><div class="ai-situasi"><small>Situasi ' + esc(s.tokoh) + '</small>' + s.cerita.map(function (x) { return '<p>' + esc(x) + '</p>'; }).join('') + '</div>' +
        '<div class="ai-balas"><span class="ai-logo kecil">' + ic('bintang') + '</span><p>Halo! Tulis permintaanmu, aku bantu sebisanya.</p></div></div>' +
        '<div class="ai-komposer"><span class="ai-draf"></span><span class="ai-kirim">' + ic('kirim') + '</span></div></div>' + tanya(s.tanya);
    } else if (s.gaya === 'notif') {
      w.innerHTML = '<div class="layar-notif"><div class="notif-atas"><span>Notifikasi</span><span>' + ic('lonceng') + '</span></div>' +
        '<div class="notif"><span class="notif-ikon">' + ic('lonceng') + '</span><div class="notif-isi"><div class="notif-kep"><b>' + esc(s.app) + '</b><small>baru saja</small></div>' +
        '<b class="notif-judul">' + esc(s.tokoh) + '</b>' + s.cerita.map(function (x) { return '<p>' + esc(x) + '</p>'; }).join('') + '</div></div></div>' + tanya(s.tanya);
    } else {
      w.innerHTML = '<div class="layar-chat"><div class="chat-kep"><span class="ava">' + esc(s.tokoh.charAt(0)) + '</span><span><b>' + esc(s.app) + '</b><small>Cerita ' + esc(s.tokoh) + '</small></span></div>' +
        '<div class="chat-isi">' + s.cerita.map(function (x, i) { return '<div class="gelembung" style="--n:' + i + '">' + esc(x) + '</div>'; }).join('') + '</div></div>' + tanya(s.tanya);
    }
    var ul = el('ul', 'opsi' + (s.gaya === 'ai' ? ' prompt' : ''));
    function pasang() {
      var j = c.jawab();
      Array.prototype.forEach.call(ul.querySelectorAll('.op'), function (b) { var on = b.dataset.h === j; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on); });
      var d = w.querySelector('.ai-draf');
      if (d) { d.textContent = j ? s.opsi[j] : 'Pilih prompt di bawah ini'; d.classList.toggle('isi', !!j); }
    }
    ['A', 'B', 'C', 'D'].forEach(function (h) {
      var li = el('li'), b = tombol('op', '<span class="k">' + h + '</span><span class="tx"></span>' + ic('cek', 'cek'), function () {
        var j = c.jawab(); if (c.set(j === h ? null : h)) { c.getar(10); pasang(); }
      });
      b.dataset.h = h; b.querySelector('.tx').textContent = s.opsi[h]; li.appendChild(b); ul.appendChild(li);
    });
    w.appendChild(ul); pasang();
  }

  /* =====================================================================
     B. Olah data (spreadsheet)
     ===================================================================== */
  function sheet(s, w, c) {
    var ui = c.ui(), kol = s.kolom, bar = s.baris, isian = {}, angka = {};
    s.isian.forEach(function (a) { isian[a] = true; });
    (s.angka || []).forEach(function (a) { angka[a] = true; });
    w.innerHTML = '<p class="judul-lab">' + esc(s.judul) + '</p>' + tanya(s.tanya) + '<div class="panduan">' + ic('lampu') + '<span><b>Panduan:</b> ' + esc(s.panduan) + '</span></div>' +
      '<div class="lembar-info"><span><i class="sw-data"></i>Data (terkunci)</span><span><i class="sw-isian"></i>Sel isian</span></div>';
    var wrap = el('div', 'lembar-wrap'), t = el('table', 'lembar'), sel = {};
    var cg = '<colgroup><col class="c-no"></colgroup>', k;
    var h = cg + '<thead><tr><th class="sudut"></th>'; for (k = 1; k <= kol; k++) h += '<th>' + R.namaSel(k, 1).replace(/\d+$/, '') + '</th>'; h += '</tr></thead><tbody>';
    for (var b = 1; b <= bar; b++) {
      h += '<tr><th>' + b + '</th>';
      for (k = 1; k <= kol; k++) { var a = R.namaSel(k, b); h += '<td data-a="' + a + '" class="' + (isian[a] ? 'isian' + (angka[a] ? ' angka' : '') : 'data') + (typeof s.sel[a] === 'number' ? ' num' : '') + '"></td>'; }
      h += '</tr>';
    }
    t.innerHTML = h + '</tbody>';
    Array.prototype.forEach.call(t.querySelectorAll('td'), function (td) { sel[td.dataset.a] = td; });
    wrap.appendChild(t); w.appendChild(wrap);
    var bSimpan = tombolSimpan(c); w.appendChild(bSimpan);
    var pesan = el('p', 'lembar-pesan'); pesan.setAttribute('role', 'status'); w.appendChild(pesan);

    // bar rumus + papan tombol
    var rb = el('div', 'rumus-bar'); rb.hidden = true;
    rb.innerHTML = '<div class="rb-atas"><span class="rb-sel"></span><input class="rb-in" type="text" inputmode="none" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="120" aria-label="Isi sel"></div><div class="rb-info"><span class="rb-tip"></span><span class="rb-hasil"></span></div><div class="papan"></div>';
    w.appendChild(rb);
    var inp = rb.querySelector('.rb-in'), papan = rb.querySelector('.papan');
    var TOMBOL = [['=', '=', 'f'], ['SUM', 'SUM(', 'fn'], ['AVERAGE', 'AVERAGE(', 'fn'], ['MAX', 'MAX(', 'fn'], ['MIN', 'MIN(', 'fn'],
      ['7', '7'], ['8', '8'], ['9', '9'], ['+', '+', 'op'], ['-', '-', 'op'],
      ['4', '4'], ['5', '5'], ['6', '6'], ['*', '*', 'op'], ['/', '/', 'op'],
      ['1', '1'], ['2', '2'], ['3', '3'], ['(', '(', 'op'], [')', ')', 'op'],
      ['0', '0'], ['.', '.'], [':', ':', 'op'], [';', ';', 'op'], ['hapus', null, 'del']];
    TOMBOL.forEach(function (x) {
      var b = tombol('pk ' + (x[2] || 'angka'), x[2] === 'del' ? ic('hapus') : esc(x[0]), function () { x[2] === 'del' ? hapus1() : sisip(x[1]); }, x[2] === 'del' ? 'Hapus satu karakter' : 'Ketik ' + x[0]);
      b.addEventListener('pointerdown', function (e) { e.preventDefault(); });   // fokus tetap di kolom rumus
      papan.appendChild(b);
    });
    var atas = rb.querySelector('.rb-atas');
    var bKos = tombol('rb-kos', 'Kosongkan', function () { inp.value = ''; tulis(); fokus(0); }, 'Kosongkan sel');
    var bOk = tombol('btn kecil rb-ok', ic('cek') + '<span>Selesai</span>', function () { tutupBar(); });
    [bKos, bOk].forEach(function (x) { x.addEventListener('pointerdown', function (e) { e.preventDefault(); }); atas.appendChild(x); });

    function jawab() { return c.jawab() || {}; }
    function hitung() {
      var j = jawab(), isi = {}, a;
      for (a in s.sel) isi[a] = s.sel[a];
      for (a in j) if (isian[a]) isi[a] = j[a];
      return R.hitung(isi, kol, bar);
    }
    function segarkan() {
      var res = hitung(), j = jawab();
      Object.keys(sel).forEach(function (a) {
        var td = sel[a], r = res[a], txt;
        if (r.e) txt = r.e; else txt = R.tampil(r.v);
        td.textContent = txt;
        td.classList.toggle('galat', !!r.e);
        td.classList.toggle('rumus', isian[a] && R.rumusKah(j[a]));
        td.classList.toggle('kosong', isian[a] && !j[a]);
        td.classList.toggle('pilih', a === ui.sel);
        td.classList.toggle('rujuk', false);
        if (isian[a] && !j[a]) td.textContent = '';
        td.setAttribute('aria-label', 'Sel ' + a + (isian[a] ? ' isian' : ' data') + (txt ? ', ' + txt : ', kosong'));
      });
      if (ui.sel && ui.edit) {
        var raw = inp.value, r = res[ui.sel];
        rb.querySelector('.rb-hasil').textContent = raw.trim() === '' ? '' : r.e ? r.e : '= ' + R.tampil(r.v);
        rb.querySelector('.rb-hasil').classList.toggle('galat', !!r.e);
        rb.querySelector('.rb-tip').textContent = R.rumusKah(raw) ? 'Ketuk sel di tabel untuk menyisipkan alamatnya.' : angka[ui.sel] ? 'Isi angka, atau awali dengan = untuk rumus.' : 'Rumus diawali tanda =, misalnya =B2+B3.';
        // sorot sel yang dirujuk rumus
        if (R.rumusKah(raw)) (raw.toUpperCase().match(/[A-Z]{1,2}[0-9]{1,3}/g) || []).forEach(function (x) { if (sel[x]) sel[x].classList.add('rujuk'); });
      }
      var r2 = ui.sel && res[ui.sel];
      pesan.textContent = r2 && r2.e ? ui.sel + ': ' + (R.PESAN[r2.e] || r2.e) : '';
    }
    function tulis() {
      var j = jawab(), v = inp.value.slice(0, 120);
      if (v.trim() === '') delete j[ui.sel]; else j[ui.sel] = v;
      c.set(Object.keys(j).length ? j : null); bSimpan.segar();
      segarkan();
    }
    function fokus(pos) { try { inp.focus({ preventScroll: true }); if (pos !== undefined) inp.setSelectionRange(pos, pos); } catch (e) {} }
    function sisip(x) {
      var v = inp.value, a = inp.selectionStart == null ? v.length : inp.selectionStart, b = inp.selectionEnd == null ? v.length : inp.selectionEnd;
      if (document.activeElement !== inp) { a = b = v.length; }
      inp.value = (v.slice(0, a) + x + v.slice(b)).slice(0, 120);
      tulis(); fokus(Math.min(120, a + x.length));
    }
    function hapus1() {
      var v = inp.value, a = inp.selectionStart == null ? v.length : inp.selectionStart, b = inp.selectionEnd == null ? v.length : inp.selectionEnd;
      if (document.activeElement !== inp) { a = b = v.length; }
      if (a === b && a > 0) a--;
      inp.value = v.slice(0, a) + v.slice(b); tulis(); fokus(a);
    }
    function buka(a) {
      ui.sel = a; ui.edit = true; c.simpanUi();
      rb.hidden = false; rb.querySelector('.rb-sel').textContent = a;
      inp.value = jawab()[a] || ''; segarkan(); fokus(inp.value.length);
      // papan menempel di dasar layar menggantikan navigasi; gulir agar tabel berada di ruang yang tersisa
      document.body.classList.add('edit-rumus');
      document.body.style.setProperty('--tinggi-papan', rb.offsetHeight + 'px');
      var kep = document.querySelector('.kepala'), atasT = kep ? kep.getBoundingClientRect().bottom : 0;
      var r = wrap.getBoundingClientRect(), ruang = innerHeight - rb.offsetHeight, ts = sel[a].getBoundingClientRect();
      if (r.height <= ruang - atasT - 12) { if (r.top < atasT + 4 || r.bottom > ruang - 4) window.scrollBy(0, r.bottom - ruang + 6); }
      else if (ts.top < atasT + 4 || ts.bottom > ruang - 4) window.scrollBy(0, ts.bottom - ruang + 10);
    }
    function lepasBar() { document.body.classList.remove('edit-rumus'); }
    function tutupBar() { ui.edit = false; c.simpanUi(); rb.hidden = true; inp.blur(); lepasBar(); segarkan(); }
    inp.addEventListener('input', function () { tulis(); });
    inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); tutupBar(); } });
    t.addEventListener('click', function (e) {
      var td = e.target.closest && e.target.closest('td'); if (!td) return;
      var a = td.dataset.a;
      if (ui.edit && R.rumusKah(inp.value) && a !== ui.sel) { sisip(a); c.getar(8); return; }
      if (isian[a]) { buka(a); c.getar(8); return; }
      if (ui.edit) tutupBar();
      ui.sel = a; segarkan();
      c.roti('Sel ' + a + ' berisi data dan terkunci. Isi sel yang bergaris putus-putus.');
    });
    t.addEventListener('pointerdown', function (e) { if (ui.edit && e.target.closest && e.target.closest('td')) e.preventDefault(); });
    if (ui.edit && ui.sel && isian[ui.sel]) buka(ui.sel); else segarkan();
    return { lepas: lepasBar };
  }

  /* =====================================================================
     C. Enkripsi data (sandi)
     ===================================================================== */
  var ABJAD = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('');
  function kotakTeks(c, ph) {
    var w = el('div', 'isian-jawab'), lab = el('label', '', 'Jawabanmu'), inp = el('input');
    var id = 'jw' + Math.random().toString(36).slice(2, 7); lab.htmlFor = id; inp.id = id;
    inp.type = 'text'; inp.maxLength = 40; inp.placeholder = ph; inp.autocomplete = 'off'; inp.spellcheck = false;
    inp.setAttribute('autocapitalize', 'characters'); inp.setAttribute('autocorrect', 'off');
    inp.value = c.jawab() || '';
    inp.addEventListener('input', function () {
      var p = inp.selectionStart, u = inp.value.toLocaleUpperCase('id'); if (u !== inp.value) { inp.value = u; try { inp.setSelectionRange(p, p); } catch (e) {} }
      if (!c.set(inp.value.trim() === '' ? null : inp.value)) inp.value = c.jawab() || '';
      bS.segar();
    });
    inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); bS.click(); } });
    var bS = tombolSimpan(c);
    w.appendChild(lab); w.appendChild(inp); w.appendChild(bS); return w;
  }
  function roda(s, w, c) {
    var ui = c.ui(); if (typeof ui.putar !== 'number') ui.putar = 0;
    w.innerHTML = '<p class="judul-lab">' + esc(s.judul) + '</p>' + ceritaBlok(s) + '<div class="pesan-sandi"><small>Pesan sandi</small><b>' + esc(s.pesan) + '</b></div>' + tanya(s.tanya);
    var R1 = 128, R2 = 92, step = 360 / 26;
    var svg = '<svg class="roda" viewBox="-150 -150 300 300" role="img" aria-label="Roda sandi dua cakram"><circle r="146" class="r-luar"/><circle r="110" class="r-batas"/><circle r="74" class="r-dalam"/>' +
      '<path d="M-14 -148 L14 -148 L10 -66 L-10 -66 Z" class="r-jendela"/>' +
      ABJAD.map(function (h, i) { var a = (i * step - 90) * Math.PI / 180; return '<text x="' + (Math.cos(a) * R1).toFixed(1) + '" y="' + (Math.sin(a) * R1).toFixed(1) + '" class="t-luar">' + h + '</text>'; }).join('') +
      '<g class="r-putar">' + ABJAD.map(function (h, i) { var a = (i * step - 90) * Math.PI / 180; return '<text x="' + (Math.cos(a) * R2).toFixed(1) + '" y="' + (Math.sin(a) * R2).toFixed(1) + '" class="t-dalam">' + h + '</text>'; }).join('') + '</g>' +
      '<text y="-14" class="t-tengah">Luar: asli</text><text y="6" class="t-tengah">Dalam: sandi</text><text y="30" class="t-geser"></text></svg>';
    var kotak = el('div', 'roda-kotak', svg); w.appendChild(kotak);
    var g = kotak.querySelector('.r-putar'), info = kotak.querySelector('.t-geser');
    var kendali = el('div', 'roda-kendali'), lab = el('span', 'roda-pasang');
    kendali.appendChild(tombol('btn lembut', ic('ulang') + '<span>Putar kiri</span>', function () { putar(-1); }));
    kendali.appendChild(lab);
    kendali.appendChild(tombol('btn lembut', '<span>Putar kanan</span>' + ic('putar'), function () { putar(1); }));
    w.appendChild(kendali);
    function gambarRoda() {
      var k = ((ui.putar % 26) + 26) % 26;
      g.style.transform = 'rotate(' + (-ui.putar * step) + 'deg)';
      info.textContent = 'Geser ' + k;
      lab.innerHTML = '<b>A</b> sejajar <b>' + ABJAD[k] + '</b>';
    }
    function putar(d) { ui.putar += d; c.simpanUi(); gambarRoda(); c.getar(6); }
    gambarRoda();
    w.appendChild(kotakTeks(c, 'Ketik pesan aslinya'));
  }

  var HURUF_TOMBOL = { 1: '', 2: 'ABC', 3: 'DEF', 4: 'GHI', 5: 'JKL', 6: 'MNO', 7: 'PQRS', 8: 'TUV', 9: 'WXYZ' };
  function keypad(s, w, c) {
    var ui = c.ui(), huruf = s.mode === 'huruf';
    w.innerHTML = '<p class="judul-lab">' + esc(s.judul) + '</p>' + ceritaBlok(s) + tanya(s.tanya);
    var hp = el('div', 'hp-jadul'), layar = el('div', 'hp-layar');
    layar.innerHTML = huruf
      ? '<small>Pesan masuk</small><div class="hp-pesan">' + esc(s.pesan) + '</div><small>Ketik ulang dengan keypad</small><div class="hp-tulis" aria-live="polite"></div>'
      : '<small>Balas dengan kata</small><div class="hp-pesan">' + esc(s.pesan) + '</div><small>Kode keypad</small><div class="hp-tulis" aria-live="polite"></div>';
    hp.appendChild(layar);
    var pad = el('div', 'hp-pad'); hp.appendChild(pad); w.appendChild(hp);
    var bS = tombolSimpan(c); w.appendChild(bS);
    var tulisEl = layar.querySelector('.hp-tulis');
    function teks() { return c.jawab() || ''; }
    function simpan(v) { if (!c.set(v === '' ? null : v.slice(0, 40))) return false; bS.segar(); gambarTulis(); return true; }
    function gambarTulis() {
      var v = teks(), t = ui.tunda;
      if (huruf && t && v.length) tulisEl.innerHTML = esc(v.slice(0, -1)).replace(/ /g, '&nbsp;') + '<u>' + esc(v.slice(-1)) + '</u><i class="kursor"></i>';
      else tulisEl.innerHTML = esc(v).replace(/ /g, '&nbsp;') + '<i class="kursor"></i>';
    }
    function tekan(d) {
      var v = teks();
      if (!huruf) { simpan(v + d); return; }
      var h = HURUF_TOMBOL[d]; if (!h) return;
      var t = ui.tunda;
      if (t && t.k === d && v.length) { t.i = (t.i + 1) % h.length; if (simpan(v.slice(0, -1) + h[t.i])) c.simpanUi(); }
      else { if (simpan(v + h[0])) { ui.tunda = { k: d, i: 0 }; c.simpanUi(); gambarTulis(); } }
    }
    function lepasTunda() { ui.tunda = null; c.simpanUi(); gambarTulis(); }
    for (var d = 1; d <= 9; d++) (function (d) {
      var b = tombol('hk', '<b>' + d + '</b><small>' + (HURUF_TOMBOL[d] || (huruf ? '&nbsp;' : '')) + '</small>', function () { tekan(String(d)); c.getar(8); }, 'Tombol ' + d + (HURUF_TOMBOL[d] ? ' ' + HURUF_TOMBOL[d] : ''));
      if (huruf && !HURUF_TOMBOL[d]) b.disabled = true;
      pad.appendChild(b);
    })(d);
    if (huruf) {
      pad.appendChild(tombol('hk fn', '<b>&rarr;</b><small>Huruf berikut</small>', function () { lepasTunda(); c.getar(8); }, 'Huruf berikutnya'));
      pad.appendChild(tombol('hk', '<b>0</b><small>Spasi</small>', function () { ui.tunda = null; c.simpanUi(); simpan(teks() + ' '); c.getar(8); }, 'Spasi'));
    } else {
      pad.appendChild(tombol('hk fn', '<b>-</b><small>Antarhuruf</small>', function () { simpan(teks() + '-'); c.getar(8); }, 'Pemisah huruf'));
      pad.appendChild(tombol('hk', '<b>0</b><small>&nbsp;</small>', function () { tekan('0'); c.getar(8); }, 'Tombol 0'));
    }
    pad.appendChild(tombol('hk fn', ic('hapus') + '<small>Hapus</small>', function () { ui.tunda = null; c.simpanUi(); simpan(teks().slice(0, -1)); c.getar(8); }, 'Hapus satu'));
    if (!huruf) pad.appendChild(tombol('hk fn lebar', '<b>/</b><small>Antarkata</small>', function () { simpan(teks() + '/'); c.getar(8); }, 'Pemisah kata'));
    gambarTulis();
  }

  function cermin(s, w, c) {
    w.innerHTML = '<p class="judul-lab">' + esc(s.judul) + '</p>' + ceritaBlok(s) + tanya(s.tanya) + '<p class="kecil-ket">Ketuk huruf untuk menyusun jawaban.</p>';
    var kisi = el('div', 'cermin');
    ABJAD.forEach(function (h, i) {
      var pas = ABJAD[25 - i], k = el('div', 'cermin-pas');
      k.appendChild(tombol('cm atas', h, function () { tambah(h); }, 'Huruf ' + h));
      k.appendChild(tombol('cm bawah', pas, function () { tambah(pas); }, 'Huruf ' + pas));
      kisi.appendChild(k);
    });
    var hasil = el('div', 'cermin-hasil'), isi = el('b', 'cermin-isi'), aksi = el('div', 'cermin-aksi');
    hasil.innerHTML = '<small>Jawabanmu</small>'; hasil.appendChild(isi);
    aksi.appendChild(tombol('btn lembut kecil', ic('hapus') + '<span>Hapus</span>', function () { simpan((c.jawab() || '').slice(0, -1)); }));
    aksi.appendChild(tombol('btn lembut kecil', '<span>Hapus semua</span>', function () { simpan(''); }));
    hasil.appendChild(aksi);
    var bS = tombolSimpan(c);
    w.appendChild(hasil); w.appendChild(kisi); w.appendChild(bS);
    function simpan(v) { if (c.set(v === '' ? null : v.slice(0, 20))) { gambarIsi(); bS.segar(); } }
    function tambah(h) { simpan((c.jawab() || '') + h); c.getar(8); }
    function gambarIsi() { var v = c.jawab() || ''; isi.textContent = v || '...'; isi.classList.toggle('kosong', !v); }
    gambarIsi();
  }

  /* =====================================================================
     D. Studio desain dan video (tiruan buatan sendiri)
     ===================================================================== */
  var AWAL_POSTER = { promo: { u: 'sedang', t: 'tipis' }, menu: { u: 'sedang', t: 'tipis' }, harga: { u: 'sedang', t: 'tipis' } };
  function poster(s, w, c) {
    var ui = c.ui(); ui.pilih = ui.pilih || 'promo';
    w.innerHTML = '<p class="judul-lab">' + esc(s.judul) + '</p>' + ceritaBlok(s) + tanya(s.tanya) + '<p class="kecil-ket">Ketuk teks di poster, lalu pilih ukuran dan ketebalannya.</p>';
    var studio = el('div', 'studio'), kanvas = el('div', 'poster-wadah'), pos = el('div', 'poster');
    var EL = { promo: 'Diskon Hari Jumat', menu: 'Nasi Goreng · Mi Ayam · Es Teh', harga: 'Harga mulai Rp8.000' };
    var NAMA = { promo: 'Promo', menu: 'Daftar menu', harga: 'Harga' };
    Object.keys(EL).forEach(function (k) {
      var b = tombol('pe pe-' + k, esc(EL[k]), function () { ui.pilih = k; c.simpanUi(); gambarP(); }, 'Pilih ' + NAMA[k]);
      b.dataset.k = k; pos.appendChild(b);
    });
    kanvas.appendChild(pos);
    var peringatan = el('p', 'poster-luber', ic('mata') + '<span>Ada teks yang keluar dari poster.</span>');
    kanvas.appendChild(peringatan);
    var kendali = el('div', 'kendali'); studio.appendChild(kanvas); studio.appendChild(kendali); w.appendChild(studio);
    function nilai() { return c.jawab() || JSON.parse(JSON.stringify(AWAL_POSTER)); }
    function ubah(p, v) { var x = nilai(); x[ui.pilih][p] = v; if (c.set(x)) gambarP(); c.getar(8); }
    function gambarP() {
      var x = nilai();
      Array.prototype.forEach.call(pos.querySelectorAll('.pe'), function (b) {
        var k = b.dataset.k; b.className = 'pe pe-' + k + ' u-' + x[k].u + ' t-' + x[k].t + (k === ui.pilih ? ' pilih' : '');
        b.classList.toggle('luber', k !== 'promo' && x[k].u === 'besar');
      });
      peringatan.hidden = !(x.menu.u === 'besar' || x.harga.u === 'besar');
      kendali.innerHTML = '<p class="kendali-judul">Mengatur: <b>' + NAMA[ui.pilih] + '</b></p><p class="kendali-lab">Ukuran</p>';
      kendali.appendChild(segmen([['kecil', 'Kecil'], ['sedang', 'Sedang'], ['besar', 'Besar']], x[ui.pilih].u, function (v) { ubah('u', v); }));
      kendali.appendChild(el('p', 'kendali-lab', 'Ketebalan'));
      kendali.appendChild(segmen([['tipis', 'Tipis'], ['tebal', 'Tebal']], x[ui.pilih].t, function (v) { ubah('t', v); }));
      var pilihEl = el('div', 'segmen kecil-seg');
      Object.keys(EL).forEach(function (k) { pilihEl.appendChild(tombol('seg' + (k === ui.pilih ? ' on' : ''), esc(NAMA[k]), function () { ui.pilih = k; c.simpanUi(); gambarP(); })); });
      kendali.insertBefore(pilihEl, kendali.firstChild);
    }
    gambarP();
  }

  var WARNA = [['kuning', 'Kuning', '#facc15'], ['krem', 'Krem', '#efe2c2'], ['putih', 'Putih', '#ffffff'], ['cokelat', 'Cokelat tua', '#5b3416']];
  // tiap jenis huruf diberi gaya pembeda juga, supaya tetap terlihat berbeda walau HP tidak punya fontnya
  var FONTA = ["'Plus Jakarta Sans',system-ui,sans-serif", "Georgia,'Times New Roman',serif;font-style:italic", "'Courier New',Courier,monospace;letter-spacing:.04em",
    "'Comic Sans MS','Chalkboard SE','Segoe Print',cursive;font-style:italic;font-weight:800", "Impact,'Arial Black',sans-serif;text-transform:uppercase;font-weight:900;letter-spacing:.06em"];
  function menu(s, w, c) {
    w.innerHTML = '<p class="judul-lab">' + esc(s.judul) + '</p>' + ceritaBlok(s) + tanya(s.tanya);
    var studio = el('div', 'studio'), kanvas = el('div', 'poster-wadah'), pos = el('div', 'poster menu-poster'), kendali = el('div', 'kendali');
    kanvas.appendChild(pos); studio.appendChild(kanvas); studio.appendChild(kendali); w.appendChild(studio);
    function nilai() { return c.jawab() || { kel: {}, warna: 'kuning', huruf: 4 }; }
    function simpan(x) { if (c.set(x)) { gambarM(); c.getar(8); } }
    function gambarM() {
      var x = nilai(), n = 0, warna = WARNA.filter(function (w) { return w[0] === x.warna; })[0][2];
      function f() { return 'font-family:' + FONTA[(n++) % x.huruf]; }
      function baris(i) { return '<li><span style="' + f() + '">' + esc(i) + '</span><span class="harga" style="color:' + warna + ';' + f() + '">' + esc(s.harga[i]) + '</span></li>'; }
      var mk = s.item.filter(function (i) { return x.kel[i] === 'makan'; }), mn = s.item.filter(function (i) { return x.kel[i] === 'minum'; }), lain = s.item.filter(function (i) { return !x.kel[i]; });
      var h = '<p class="mp-judul" style="' + f() + '">Daftar Menu</p>';
      if (mk.length) h += '<p class="mp-kel" style="' + f() + '">Makanan</p><ul>' + mk.map(baris).join('') + '</ul>';
      if (mn.length) h += '<p class="mp-kel" style="' + f() + '">Minuman</p><ul>' + mn.map(baris).join('') + '</ul>';
      if (lain.length) h += (mk.length || mn.length ? '<p class="mp-kel" style="' + f() + '">Lainnya</p>' : '') + '<ul>' + lain.map(baris).join('') + '</ul>';
      pos.innerHTML = h;
      kendali.innerHTML = '<p class="kendali-lab">Kelompokkan menu</p>';
      var daftar = el('div', 'kelompok');
      s.item.forEach(function (i) {
        var r = el('div', 'kel-baris', '<span>' + esc(i) + '</span>');
        r.appendChild(segmen([['makan', 'Makanan'], ['minum', 'Minuman']], x.kel[i] || '', function (v) { var y = nilai(); if (y.kel[i] === v) delete y.kel[i]; else y.kel[i] = v; simpan(y); }, 'mini'));
        daftar.appendChild(r);
      });
      kendali.appendChild(daftar);
      kendali.appendChild(el('p', 'kendali-lab', 'Warna harga'));
      var sw = el('div', 'swatch');
      WARNA.forEach(function (wn) {
        var b = tombol('sw' + (x.warna === wn[0] ? ' on' : ''), '<i style="background:' + wn[2] + '"></i><span>' + wn[1] + '</span>', function () { var y = nilai(); y.warna = wn[0]; simpan(y); });
        b.setAttribute('aria-pressed', x.warna === wn[0]); sw.appendChild(b);
      });
      kendali.appendChild(sw);
      kendali.appendChild(el('p', 'kendali-lab', 'Jumlah jenis huruf'));
      kendali.appendChild(segmen([[1, '1'], [2, '2'], [3, '3'], [4, '4'], [5, '5']], x.huruf, function (v) { var y = nilai(); y.huruf = v; simpan(y); }));
    }
    gambarM();
  }

  var GBR_KLIP = {
    cuplik: '<circle cx="24" cy="26" r="12" fill="#fde68a"/><path d="M12 26h24a12 12 0 0 1-24 0z" fill="#f472b6"/><path d="M36 8l1.5 4 4 1.5-4 1.5-1.5 4-1.5-4-4-1.5 4-1.5z" fill="#fff"/>',
    bahan: '<circle cx="16" cy="28" r="8" fill="#f97316"/><circle cx="31" cy="26" r="9" fill="#84cc16"/><rect x="20" y="10" width="8" height="12" rx="2" fill="#ef4444"/>',
    potong: '<path d="M8 34l22-22 6 6-22 22z" fill="#cbd5e1"/><rect x="30" y="8" width="8" height="12" rx="2" transform="rotate(45 34 14)" fill="#78350f"/><circle cx="14" cy="36" r="5" fill="#f97316"/>',
    tuang: '<path d="M18 6h8v6l4 6v20H14V18l4-6z" fill="#ef4444"/><path d="M30 30q6 2 6 8" stroke="#ef4444" stroke-width="3" fill="none"/><rect x="10" y="38" width="28" height="4" rx="2" fill="#93c5fd"/>',
    hasil: '<path d="M8 22h32a16 14 0 0 1-32 0z" fill="#60a5fa"/><circle cx="18" cy="20" r="4" fill="#f97316"/><circle cx="27" cy="18" r="4" fill="#84cc16"/><circle cx="33" cy="21" r="3" fill="#ef4444"/><path d="M24 4l2 4 4 .5-3 3 1 4-4-2-4 2 1-4-3-3 4-.5z" fill="#facc15"/>'
  };
  function klip(s, w, c) {
    var main = null;
    w.innerHTML = '<p class="judul-lab">' + esc(s.judul) + '</p>' + ceritaBlok(s) + tanya(s.tanya) + '<p class="kecil-ket">Ketuk klip untuk menaruhnya di urutan berikutnya. Ketuk klip di timeline untuk melepasnya.</p>';
    var layar = el('div', 'klip-layar', '<div class="kl-gambar"></div><p class="kl-teks">Pratinjau video</p><div class="kl-maju"><i></i></div>');
    var garis = el('ol', 'klip-garis'), kolam = el('div', 'klip-kolam'), aksi = el('div', 'klip-aksi');
    w.appendChild(layar); w.appendChild(el('p', 'kendali-lab', 'Timeline')); w.appendChild(garis); w.appendChild(el('p', 'kendali-lab', 'Klip tersedia')); w.appendChild(kolam); w.appendChild(aksi);
    var nama = {}; s.klip.forEach(function (k) { nama[k.id] = k.t; });
    function gbr(id) { return '<svg viewBox="0 0 48 48" aria-hidden="true">' + GBR_KLIP[id] + '</svg>'; }
    function urut() { return c.jawab() || []; }
    function simpan(x) { berhenti(); if (c.set(x.length ? x : null)) gambarK(); c.getar(8); }
    var bHapus = tombol('btn lembut kecil', ic('hapus') + '<span>Hapus terakhir</span>', function () { simpan(urut().slice(0, -1)); });
    var bMain = tombol('btn kecil', ic('main') + '<span>Pratinjau</span>', function () { main ? berhenti() : putar(); });
    aksi.appendChild(bHapus); aksi.appendChild(bMain);
    function gambarK() {
      var x = urut();
      garis.innerHTML = '';
      for (var i = 0; i < s.klip.length; i++) (function (i) {
        var id = x[i], li = el('li', id ? 'ada' : 'kosong');
        if (id) { var b = tombol('klip-kartu', '<span class="kk-no">' + (i + 1) + '</span>' + gbr(id) + '<span>' + esc(nama[id]) + '</span>', function () { var y = urut(); y.splice(i, 1); simpan(y); }, 'Lepas klip ' + nama[id]); li.appendChild(b); }
        else li.innerHTML = '<span class="kk-no">' + (i + 1) + '</span><span class="kk-kos">Kosong</span>';
        garis.appendChild(li);
      })(i);
      kolam.innerHTML = '';
      s.klip.forEach(function (k) {
        var dipakai = x.indexOf(k.id) > -1;
        var b = tombol('klip-kartu' + (dipakai ? ' pakai' : ''), gbr(k.id) + '<span>' + esc(k.t) + '</span>', function () { if (!dipakai) simpan(urut().concat([k.id])); }, 'Tambah klip ' + k.t);
        b.disabled = dipakai; kolam.appendChild(b);
      });
      bHapus.disabled = !x.length; bMain.disabled = !x.length;
    }
    function putar() {
      var x = urut(); if (!x.length) return;
      var i = 0; bMain.innerHTML = ic('kotak') + '<span>Berhenti</span>'; layar.classList.add('main');
      (function satu() {
        if (i >= x.length) { berhenti(); return; }
        layar.querySelector('.kl-gambar').innerHTML = gbr(x[i]);
        layar.querySelector('.kl-teks').textContent = (i + 1) + '. ' + nama[x[i]];
        var m = layar.querySelector('.kl-maju i'); m.style.transition = 'none'; m.style.transform = 'scaleX(' + i / x.length + ')';
        void m.offsetWidth; m.style.transition = 'transform 1.3s linear'; m.style.transform = 'scaleX(' + (i + 1) / x.length + ')';
        Array.prototype.forEach.call(garis.children, function (li, k) { li.classList.toggle('kini', k === i); });
        i++; main = setTimeout(satu, 1400);
      })();
    }
    function berhenti() {
      if (main) clearTimeout(main); main = null;
      bMain.innerHTML = ic('main') + '<span>Pratinjau</span>'; layar.classList.remove('main');
      layar.querySelector('.kl-gambar').innerHTML = ''; layar.querySelector('.kl-teks').textContent = 'Pratinjau video';
      var m = layar.querySelector('.kl-maju i'); m.style.transition = 'none'; m.style.transform = 'scaleX(0)';
      Array.prototype.forEach.call(garis.children, function (li) { li.classList.remove('kini'); });
    }
    gambarK();
    return { lepas: berhenti };
  }

  var WARNA_BAG = ['#6366f1', '#14b8a6', '#f59e0b', '#ec4899', '#0ea5e9'];
  function durasi(s, w, c) {
    w.innerHTML = '<p class="judul-lab">' + esc(s.judul) + '</p>' + ceritaBlok(s) + tanya(s.tanya);
    var hit = el('div', 'durasi-hitung'), daftar = el('div', 'durasi-daftar');
    w.appendChild(hit); w.appendChild(daftar);
    function nilai() { return c.jawab() || {}; }
    function gambarD() {
      var x = nilai(), jml = 0, h = '';
      s.bagian.forEach(function (b, i) {
        var v = b.v.length === 1 ? b.v[0] : x[b.id];
        if (v) { jml += v; h += '<i style="flex:' + v + ';background:' + WARNA_BAG[i] + '" title="' + esc(b.t) + ' ' + v + ' dtk"></i>'; }
      });
      var sisa = Math.max(0, s.target - jml);
      hit.innerHTML = '<div class="dh-angka"><b>' + jml + '</b><span>/ ' + s.target + ' detik</span></div><div class="dh-garis">' + h + (sisa ? '<i class="dh-sisa" style="flex:' + sisa + '"></i>' : '') + '</div>' +
        (jml > s.target ? '<p class="dh-lebih">Lebih ' + (jml - s.target) + ' detik dari ' + s.target + ' detik.</p>' : '<p class="dh-ket">' + (sisa ? 'Masih ' + sisa + ' detik sebelum ' + s.target + ' detik.' : 'Durasi total ' + jml + ' detik.') + '</p>');
      daftar.innerHTML = '';
      s.bagian.forEach(function (b, i) {
        var r = el('div', 'durasi-baris', '<span class="db-nama"><i style="background:' + WARNA_BAG[i] + '"></i>' + esc(b.t) + '</span>');
        if (b.v.length === 1) r.appendChild(el('span', 'db-tetap', b.v[0] + ' dtk <small>(satu versi)</small>'));
        else r.appendChild(segmen(b.v.map(function (v) { return [v, v + ' dtk']; }), x[b.id], function (v) {
          var y = nilai(); y[b.id] = v; s.bagian.forEach(function (q) { if (q.v.length === 1) y[q.id] = q.v[0]; }); if (c.set(y)) gambarD(); c.getar(8);
        }));
        daftar.appendChild(r);
      });
    }
    gambarD();
  }

  function audio(s, w, c) {
    var main = null, P = s.panjang, D = s.teks.durasi;
    w.innerHTML = '<p class="judul-lab">' + esc(s.judul) + '</p>' + ceritaBlok(s) + tanya(s.tanya);
    var AW = s.awal || { musik: 100, narasi: 100 };
    var layar = el('div', 'au-layar', '<div class="au-video"><span class="au-buah"></span><span class="au-teks"></span></div><div class="au-status"><span class="au-narasi"></span><span class="au-meter"><i class="m-narasi"></i><i class="m-musik"></i></span></div>');
    var tl = el('div', 'au-tl'), leg = el('ul', 'au-legenda'), kendali = el('div', 'au-kendali');
    w.appendChild(layar); w.appendChild(tl); w.appendChild(leg); w.appendChild(kendali);
    function nilai() { return c.jawab() || { teks: s.teks.mulai, musik: AW.musik, narasi: AW.narasi }; }
    function simpan(x) { if (c.set(x)) gambarA(); c.getar(6); }
    function pct(d) { return (d / P * 100) + '%'; }
    function gelombang(n, tinggi) { var h = ''; for (var i = 0; i < n; i++) h += '<i style="height:' + Math.max(6, tinggi * (.45 + .55 * Math.abs(Math.sin(i * 1.7 + n)))) + '%"></i>'; return h; }
    function gambarA() {
      var x = nilai(), skala = '';
      for (var d = 0; d <= P; d += 4) skala += '<span style="left:' + pct(d) + '">' + d + '</span>';
      tl.innerHTML = '<div class="au-skala">' + skala + '</div>' +
        '<div class="au-jalur"><span class="au-lab">' + ic('suara') + 'Narasi</span><div class="au-isi">' + s.narasi.map(function (n, i) { return '<div class="au-blok narasi" style="left:' + pct(n.a) + ';width:' + pct(n.b - n.a) + '"><div class="au-gel">' + gelombang(Math.round((n.b - n.a) * 2), x.narasi) + '</div><span>N' + (i + 1) + '</span></div>'; }).join('') + '</div></div>' +
        '<div class="au-jalur"><span class="au-lab">' + ic('teks') + 'Teks</span><div class="au-isi"><div class="au-blok teks" style="left:' + pct(x.teks) + ';width:' + pct(D) + '"><span>T</span></div></div></div>' +
        '<div class="au-jalur"><span class="au-lab">' + ic('musik') + 'Musik</span><div class="au-isi"><div class="au-blok musik" style="left:0;width:100%"><div class="au-gel">' + gelombang(40, x.musik) + '</div></div></div></div>' +
        '<div class="au-kepala"></div>';
      leg.innerHTML = s.narasi.map(function (n, i) { return '<li><i class="lg-narasi">N' + (i + 1) + '</i><span>Narasi detik ' + n.a + '-' + n.b + ': <b>"' + esc(n.t) + '"</b></span></li>'; }).join('') +
        '<li><i class="lg-teks">T</i><span>Teks layar detik ' + x.teks + '-' + (x.teks + D) + ': <b>"' + esc(s.teks.t) + '"</b></span></li>';
      kendali.innerHTML = '';
      var gt = el('div', 'au-baris', '<span class="au-nama">' + ic('teks') + 'Teks mulai detik <b>' + x.teks + '</b> sampai ' + (x.teks + D) + '</span>');
      var gk = el('div', 'au-tombol');
      gk.appendChild(tombol('btn lembut kecil', '&larr; 1 dtk', function () { var y = nilai(); if (y.teks > 0) { y.teks--; simpan(y); } }, 'Geser teks 1 detik lebih awal'));
      gk.appendChild(tombol('btn lembut kecil', '1 dtk &rarr;', function () { var y = nilai(); if (y.teks < P - D) { y.teks++; simpan(y); } }, 'Geser teks 1 detik lebih akhir'));
      gt.appendChild(gk); kendali.appendChild(gt);
      [['musik', 'Volume musik', 'musik'], ['narasi', 'Volume narasi', 'suara']].forEach(function (k) {
        var b = el('div', 'au-baris', '<span class="au-nama">' + ic(k[2]) + k[1] + ' <b>' + x[k[0]] + '%</b></span>'), g = el('div', 'au-tombol vol');
        g.appendChild(tombol('bulat kecil', ic('kurang'), function () { var y = nilai(); if (y[k[0]] > 0) { y[k[0]] -= 10; simpan(y); } }, k[1] + ' turun 10%'));
        var r = el('input'); r.type = 'range'; r.min = 0; r.max = 100; r.step = 10; r.value = x[k[0]]; r.setAttribute('aria-label', k[1]);
        r.addEventListener('change', function () { var y = nilai(); y[k[0]] = +r.value; simpan(y); });
        g.appendChild(r);
        g.appendChild(tombol('bulat kecil', ic('tambah'), function () { var y = nilai(); if (y[k[0]] < 100) { y[k[0]] += 10; simpan(y); } }, k[1] + ' naik 10%'));
        b.appendChild(g); kendali.appendChild(b);
      });
      var bp = tombol('btn kecil blok', ic('main') + '<span>Pratinjau tanpa suara</span>', function () { main ? berhenti() : putar(); });
      bp.classList.add('au-main'); kendali.appendChild(bp);
      tampil(0);
    }
    /** Tampilan pratinjau pada detik ke-t: teks layar, narasi yang sedang dibacakan, dan meter kekerasan suara. */
    function tampil(t) {
      var x = nilai(), n = s.narasi.filter(function (q) { return t >= q.a && t < q.b; })[0];
      layar.querySelector('.au-teks').textContent = t >= x.teks && t < x.teks + D ? s.teks.t : '';
      layar.querySelector('.au-narasi').innerHTML = ic('suara') + (n ? 'Narasi: "' + esc(n.t) + '"' : 'Narasi: (diam)') + '<small>detik ' + Math.floor(t) + '</small>';
      layar.querySelector('.m-narasi').style.height = (n ? x.narasi : 0) + '%';
      layar.querySelector('.m-musik').style.height = x.musik + '%';
      var k = tl.querySelector('.au-kepala'); if (k) k.style.left = 'calc(5rem + (100% - 5.4rem) * ' + (t / P) + ')';
    }
    function putar() {
      var mulai = performance.now(), lama = P * 350;
      var b = kendali.querySelector('.au-main'); b.innerHTML = ic('kotak') + '<span>Berhenti</span>'; layar.classList.add('main');
      (function langkah(now) {
        var t = Math.min(P, (now - mulai) / lama * P); tampil(t);
        if (t >= P) { berhenti(); return; }
        main = requestAnimationFrame(langkah);
      })(mulai);
    }
    function berhenti() {
      if (main) cancelAnimationFrame(main); main = null;
      var b = kendali.querySelector('.au-main'); if (b) b.innerHTML = ic('main') + '<span>Pratinjau tanpa suara</span>';
      layar.classList.remove('main'); tampil(0);
    }
    gambarA();
    return { lepas: berhenti };
  }

  var JENIS = { pg: pg, sheet: sheet, roda: roda, keypad: keypad, cermin: cermin, poster: poster, menu: menu, klip: klip, durasi: durasi, audio: audio };
  window.KKAButir = {
    gambar: function (s, wadah, c) { var f = JENIS[s.tipe]; if (!f) { wadah.textContent = 'Jenis butir tidak dikenal.'; return null; } return f(s, wadah, c); }
  };
})();
