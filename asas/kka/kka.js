/* ASAS Koding dan Kecerdasan Artifisial. Inti ruang ujian.
   Prinsip sama dengan ASAS IPS: jawaban selalu aman di perangkat dulu (localStorage), server dikabari berkala,
   semua kegagalan diulang dengan jeda acak. Kunci dan penilaian hanya di server.
   Tampilan tiap jenis butir ada di butir.js (KKAButir), mesin rumus di rumus.js (KKARumus). */
(function () {
  'use strict';
  var KUNCI = 'kka', KUNCI_D = 'kka-d', KUNCI_Q = 'kka-q';
  var P = window.KKA_PRATINJAU || null, hasilCek = null;   // mode pratinjau guru (halaman admin): tanpa server peserta, tanpa timer
  if (P) { KUNCI = 'kka-pratinjau'; document.documentElement.classList.add('pratinjau'); }
  var $ = function (id) { return document.getElementById(id); };
  var tenang = window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches;
  var hf = $('huruf'); if (hf) hf.media = 'all';

  /* ---------- penyimpanan perangkat ---------- */
  var mem = {};
  function baca(k) { try { var s = localStorage.getItem(k); return s ? JSON.parse(s) : null; } catch (e) { return mem[k] || null; } }
  function tulis(k, v) { mem[k] = v; try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  function buang(k) { delete mem[k]; try { localStorage.removeItem(k); } catch (e) {} }
  var S = baca(KUNCI), N = null, cur = 0, kirimJalan = false, sinkron = 0;
  function persis() { tulis(KUNCI, S); }
  function kunciPerangkat() {
    var d = baca(KUNCI_D);
    if (!d) { var a = new Uint8Array(16); crypto.getRandomValues(a); d = Array.prototype.map.call(a, function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''); tulis(KUNCI_D, d); }
    return d;
  }

  /* ---------- pembantu ---------- */
  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html !== undefined) e.innerHTML = html; return e; }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
  function ic(n, c) { return '<svg class="ic' + (c ? ' ' + c : '') + '" aria-hidden="true"><use href="#i-' + n + '"/></svg>'; }
  function tunda(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
  function acak(a, b) { return a + Math.random() * (b - a); }
  function getar(p) { try { if (navigator.vibrate) navigator.vibrate(p); } catch (e) {} }
  function fase(f) {
    document.body.setAttribute('data-fase', f);
    ['masuk', 'ujian', 'selesai'].forEach(function (x) { $('v-' + x).hidden = x !== f; });
    window.scrollTo(0, 0);
  }
  var rotiT;
  function roti(t, ms) { var r = $('roti'); r.textContent = t; r.classList.add('on'); clearTimeout(rotiT); rotiT = setTimeout(function () { r.classList.remove('on'); }, ms || 2800); }
  function mmss(d) { d = Math.max(0, Math.ceil(d)); return ('0' + Math.floor(d / 60)).slice(-2) + ':' + ('0' + d % 60).slice(-2); }
  function detikServer() { return (Date.now() + (S ? S.off : 0)) / 1000; }

  /* ---------- jaringan ---------- */
  function api(a, data, batas) {
    var ac = window.AbortController ? new AbortController() : null, t = ac && setTimeout(function () { ac.abort(); }, batas || 15000);
    var o = data === undefined ? { method: 'GET' } : { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) };
    o.signal = ac ? ac.signal : undefined; o.credentials = 'omit'; o.cache = 'no-store';
    return fetch('api.php?a=' + a, o)
      .then(function (r) { if (!r.ok) { var e = new Error('http ' + r.status); e.tetap = r.status === 400 || r.status === 413; e.sibuk = r.status === 503 || r.status === 508 || r.status === 429; throw e; } return r.json(); })
      .then(function (j) { clearTimeout(t); return j; }, function (e) { clearTimeout(t); throw e; });
  }
  function apiUlang(a, isi, maks, kabar) {
    var n = 0;
    return (function coba() {
      return api(a, typeof isi === 'function' ? isi() : isi).catch(function (e) {
        n++;
        if (e.tetap || (maks && n >= maks)) throw e;
        if (kabar) kabar(n);
        // server sibuk: antre dengan jeda acak 3-12 detik supaya HP tidak menyerbu bersamaan
        return tunda(e.sibuk ? acak(3000, 12000) : Math.min(20000, 1200 * Math.pow(1.8, n - 1)) * acak(.6, 1.4)).then(coba);
      });
    })();
  }
  function paket() { return { id: S.id, d: S.d, v: S.v, j: S.j }; }
  function samakan(j) {
    if (j.now) S.off = j.now * 1000 - Date.now();
    if (j.akhir) S.akhir = j.akhir;
    if (j.buka) S.buka = j.buka;
    sinkron = Date.now();
    if (j.selesai && !S.selesai) { S.selesai = j.selesai; S.bukti = j.bukti; S.nilai = j.nilai; S.kotor = false; persis(); if (!kirimJalan) layarSelesai(); return; }
    if (j.soal && j.soal !== S.soal) muatSoal(j.soal).then(function () { S.soal = j.soal; persis(); gambarUlang(); }, function () {});
    persis();
  }
  function tolakSesi(kode) {
    if (kode === 'hilang') { buang(KUNCI); S = null; tutupSemua(); fase('masuk'); galat('Datamu sudah direset oleh guru. Silakan masuk lagi.'); return true; }
    if (kode === 'pindah') { buang(KUNCI); S = null; tutupSemua(); fase('masuk'); galat('Ujianmu sudah dilanjutkan di perangkat lain.'); return true; }
    return false;
  }
  function muatSoal(ver) {
    var c = baca(KUNCI_Q);
    if (c && c.ver === ver) { N = c.n; return Promise.resolve(); }
    var n = 0;
    return (function coba() {
      return fetch('../data/kka-' + ver + '.json', { credentials: 'omit' }).then(function (r) { if (!r.ok) throw new Error('soal'); return r.json(); })
        .catch(function (e) { if (++n >= 8) throw e; return tunda(900 * n * acak(.6, 1.4)).then(coba); });
    })().then(function (q) { N = q; tulis(KUNCI_Q, { ver: ver, n: q }); });
  }

  /* simpan otomatis: perubahan langsung tersimpan di HP; ke server digabung dan dikirim pada detik acak 20-45
     setelah perubahan, jadi 300 HP tidak pernah menyimpan pada detik yang sama (rata-rata < 10 permintaan/detik). */
  var simpanT = null, simpanJalan = false, gagal = 0, mintaKabar = false;
  function status(k, t) { var s = $('status'); s.className = 'status' + (k ? ' ' + k : ''); s.lastChild.textContent = t; }
  function ubah() { if (P) { hasilCek = null; S.v++; persis(); gambarKaki(); return; } S.v++; S.kotor = true; persis(); status('simpan', 'Tersimpan di HP'); jadwal(acak(20000, 45000)); gambarKaki(); }
  function jadwal(ms) { if (simpanT === null) simpanT = setTimeout(simpan, ms); }
  function simpan() {
    simpanT = null;
    if (P || !S || S.selesai || kirimJalan) return;
    if (simpanJalan) { jadwal(4000); return; }
    simpanJalan = true; var v = S.v;
    api('simpan', paket()).then(function (j) {
      simpanJalan = false; gagal = 0;
      if (!S) return;
      if (!j.ok) { tolakSesi(j.kode); return; }
      if (j.v > S.v) { S.v = j.v; ubah(); }
      else if (S.v === v) S.kotor = false;
      samakan(j);
      if (!S || S.selesai) return;
      if (S.kotor) jadwal(acak(20000, 45000)); else status('', 'Tersimpan');
      if (mintaKabar) { mintaKabar = false; if (!S.kotor) roti('Jawaban tersimpan di server.'); }
    }, function (e) {
      simpanJalan = false;
      if (!S || S.selesai) return;
      if (e && e.sibuk) {   // antrean server penuh: bukan putus sinyal, cukup coba lagi nanti
        status('simpan', 'Antre menyimpan');
        if (mintaKabar) { mintaKabar = false; roti('Server sedang ramai. Jawabanmu aman di HP dan dikirim sebentar lagi.', 3500); }
        jadwal(acak(5000, 20000)); return;
      }
      gagal++;
      status('luring', 'Menyambung lagi');
      if (mintaKabar) { mintaKabar = false; roti('Belum tersambung. Jawabanmu aman di HP dan akan dikirim otomatis.', 4000); }
      jadwal(Math.min(60000, 5000 * Math.pow(1.7, gagal - 1)) * acak(.7, 1.3));
    });
  }
  // tombol Simpan di atas: tetap lewat antrean, hanya jedanya dipersingkat (1-6 detik acak)
  function simpanSekarang() { clearTimeout(simpanT); simpanT = null; mintaKabar = true; if (!S.kotor) { S.v++; S.kotor = true; persis(); } jadwal(acak(1000, 6000)); }
  function suar() {
    if (P || !S || S.selesai || !S.kotor || kirimJalan || !navigator.sendBeacon) return;
    try { navigator.sendBeacon('api.php?a=simpan', new Blob([JSON.stringify(paket())], { type: 'text/plain' })); } catch (e) {}
  }
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') suar();
    else if (S && !S.selesai) { detak(); if (S.kotor && gagal) jadwal(acak(300, 4000)); }
  });
  addEventListener('pagehide', suar);
  addEventListener('online', function () { if (S && S.kotor && !S.selesai) { clearTimeout(simpanT); simpanT = null; jadwal(acak(500, 5000)); } });

  /* ---------- lapisan popup ---------- */
  function lapis(html, cls, opsi) {
    opsi = opsi || {};
    var L = el('div', 'lap ' + (cls || ''), html); L.setAttribute('role', 'dialog'); L.setAttribute('aria-modal', 'true');
    $('lap').appendChild(L);
    if (opsi.tutup) { L.bolehEsc = true; L.addEventListener('click', function (e) { if (e.target === L) tutup(L); }); }
    var f = L.querySelector('button'); if (f) setTimeout(function () { try { f.focus({ preventScroll: true }); } catch (e) {} }, 60);
    return L;
  }
  function tutup(L) { if (!L || L.hilang) return; L.hilang = true; L.classList.add('pergi'); setTimeout(function () { L.remove(); }, 260); }
  function tutupSemua() { $('lap').innerHTML = ''; panel(false); }
  function pop(html, opsi) { return lapis('<div class="pop">' + html + '</div>', '', opsi); }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { var l = $('lap').lastElementChild; if (l && l.bolehEsc) tutup(l); else panel(false); } });

  /* ---------- halaman masuk ---------- */
  function galat(t) { $('galatMasuk').textContent = t; }
  var nm = $('nama'), ab = $('absen'), kl = $('kelas');
  var KELAS_CADANGAN = ['8A', '8B', '8C', '8D', '9C', '9D'];
  kl.value = '';
  /** Pilihan kelas berupa ubin, dikelompokkan per tingkat (kelas 8, kelas 9). */
  function isiKelas(daftar) {
    var v = kl.value, grup = {}, urut = [];
    kl.innerHTML = ''; kl.value = '';
    daftar.forEach(function (k) { var t = (k.match(/^[0-9]+/) || [''])[0]; if (!grup[t]) { grup[t] = []; urut.push(t); } grup[t].push(k); });
    urut.forEach(function (t) {
      var g = el('div', 'tingkat', '<span>Kelas ' + esc(t) + '</span>'), u = el('div', 'ubin');
      grup[t].forEach(function (k) {
        var b = el('button', '', esc(k)); b.type = 'button'; b.setAttribute('role', 'radio'); b.setAttribute('aria-checked', 'false'); b.dataset.k = k;
        b.addEventListener('click', function () { pilihKelas(k); getar(10); });
        u.appendChild(b);
      });
      g.appendChild(u); kl.appendChild(g);
    });
    if (daftar.indexOf(v) > -1) pilihKelas(v);
  }
  function pilihKelas(k) {
    kl.value = k; kl.parentNode.classList.remove('salah');
    Array.prototype.forEach.call(kl.querySelectorAll('button'), function (b) { b.setAttribute('aria-checked', b.dataset.k === k ? 'true' : 'false'); });
  }
  function isiBagian(B) {
    $('daftarBag').innerHTML = B.map(function (b) { return '<li><i>' + esc(b.kode) + '</i><span>' + esc(b.judul) + '</span><b>' + b.n + ' soal</b></li>'; }).join('');
  }
  function muatInfo() {
    isiKelas(KELAS_CADANGAN);
    api('info').then(function (j) {
      if (!j.ok) return;
      if (j.kelas && j.kelas.length) isiKelas(j.kelas);
      $('infoMenit').textContent = j.durasi; $('infoN').textContent = j.n; menitKirim = j.kirim || 0;
      if (j.bagian && j.bagian.length) { $('infoBag').textContent = j.bagian.length; isiBagian(j.bagian); }
    }, function () {});
  }
  nm.addEventListener('input', function () {
    var a = nm.selectionStart, b = nm.value, u = b.toLocaleUpperCase('id');
    if (u !== b) { nm.value = u; try { nm.setSelectionRange(a, a); } catch (e) {} }
    nm.parentNode.classList.remove('salah');
  });
  var menitKirim = 70;
  ab.addEventListener('input', function () { var v = ab.value.replace(/[^0-9]/g, '').slice(0, 2); if (v !== ab.value) ab.value = v; ab.parentNode.classList.remove('salah'); });
  $('fMasuk').addEventListener('submit', function (e) {
    e.preventDefault();
    var d = { nama: nm.value.replace(/\s+/g, ' ').trim().toLocaleUpperCase('id'), absen: +ab.value, kelas: kl.value }, s = null;
    [[nm, d.nama.replace(/[^\p{L}]/gu, '').length < 3, 'Tulis nama lengkapmu dulu ya.'], [ab, !(d.absen >= 1 && d.absen <= 50), 'Nomor absen diisi angka 1 sampai 50.'], [kl, !d.kelas, 'Pilih kelasmu.']].forEach(function (x) {
      x[0].parentNode.classList.remove('salah');
      if (x[1]) { void x[0].offsetWidth; x[0].parentNode.classList.add('salah'); if (!s) { s = x[2]; x[0].focus(); } }
    });
    galat(s || ''); if (s) { getar(60); return; }
    nm.value = d.nama; if (document.activeElement) document.activeElement.blur();
    aturan(d);
  });
  function aturan(d) {
    var menit = $('infoMenit').textContent;
    var L = pop('<div class="pop-ikon">' + ic('perisai') + '</div><h2>Sebelum mulai</h2><p class="kecil">Masuk sebagai <b>' + esc(d.nama) + '</b>, kelas <b>' + esc(d.kelas) + '</b>, absen <b>' + d.absen + '</b>.</p><ul class="aturan">' +
      '<li>' + ic('jam') + '<span>Waktumu <b>' + esc(menit) + ' menit</b>.' + (menitKirim > 0 ? ' Jawaban bisa dikumpulkan mulai <b>menit ke-' + menitKirim + '</b>.' : '') + ' Saat waktu habis, jawaban terkumpul otomatis.</span></li>' +
      '<li>' + ic('awan') + '<span>Jawaban tersimpan otomatis, aman walau halaman dimuat ulang.</span></li>' +
      '<li>' + ic('mata') + '<span>Kamu tidak diberi tahu benar atau salah, dan boleh mengubah jawaban kapan saja.</span></li>' +
      '<li>' + ic('lampu') + '<span>Tidak perlu kertas coretan. Semua alat bantu ada di layar.</span></li>' +
      '<li>' + ic('perisai') + '<span>Kerjakan sendiri dengan jujur.</span></li></ul>' +
      '<div class="tmb"><button type="button" class="btn lembut" data-a="batal">Kembali</button><button type="button" class="btn" data-a="ya">' + ic('main') + '<span>Mulai sekarang</span></button></div>', { tutup: true });
    L.querySelector('[data-a=batal]').addEventListener('click', function () { tutup(L); });
    var b = L.querySelector('[data-a=ya]');
    b.addEventListener('click', function () { mulai(d, b, L); });
  }
  function mulai(d, b, L) {
    if (b.disabled) return;
    b.disabled = true; b.classList.add('tunggu'); b.innerHTML = '<span>Menyiapkan ujian</span>'; getar(25);
    var kirim = { d: kunciPerangkat(), nama: d.nama, absen: d.absen, kelas: d.kelas };
    function pulih(t) { b.disabled = false; b.classList.remove('tunggu'); b.innerHTML = '<span>' + t + '</span>'; }
    apiUlang('mulai', kirim, 7, function () { b.innerHTML = '<span>Antre sebentar ya</span>'; }).then(function (j) {
      if (!j.ok) {
        if (j.kode === 'tutup') { pulih('Coba lagi'); roti('Ujian belum dibuka. Tunggu aba-aba guru, lalu tekan Coba lagi.', 5000); return; }
        tutup(L);
        if (j.kode === 'dipakai') galat('Absen ' + d.absen + ' kelas ' + d.kelas + ' sedang dipakai oleh ' + (j.inisial || 'siswa lain') + ' di perangkat lain. Kalau itu kamu, minta guru membuka kuncinya.');
        else galat('Data belum lengkap. Periksa nama, absen, dan kelas.');
        return;
      }
      return muatSoal(j.soal).then(function () {
        S = { id: j.id, d: kirim.d, nama: j.nama, kelas: j.kelas, absen: j.absen, mulai: j.mulai, off: j.now * 1000 - Date.now(), akhir: j.akhir, buka: j.buka, soal: j.soal, j: j.j || {}, v: j.v, cur: 0, ui: {}, selesai: j.selesai, bukti: j.bukti, nilai: j.nilai, kotor: false };
        if (Array.isArray(S.j)) S.j = {};
        persis(); sinkron = Date.now(); tutup(L);
        if (S.selesai) layarSelesai(); else hitungMundur().then(masukUjian);
      });
    }).catch(function () { pulih('Coba lagi'); roti('Koneksi belum tersambung. Cek internet lalu tekan Coba lagi.', 4500); });
  }

  function hitungMundur() {
    if (tenang) return Promise.resolve();
    var L = lapis('', 'hitung'), p = Promise.resolve();
    ['3', '2', '1', 'MULAI!'].forEach(function (a, i) {
      p = p.then(function () { L.innerHTML = '<div class="angka' + (i === 3 ? ' kata' : '') + '">' + a + '</div>'; getar(i === 3 ? 90 : 25); return tunda(820); });
    });
    return p.then(function () { tutup(L); });
  }

  /* ---------- ruang ujian ---------- */
  function soal(i) { return N.soal[i === undefined ? cur : i]; }
  function bagianDari(no) { for (var i = 0; i < N.bagian.length; i++) if (no >= N.bagian[i].dari && no <= N.bagian[i].sampai) return N.bagian[i]; return N.bagian[0]; }
  function terisi(s) { return S.j[s.no] !== undefined && S.j[s.no] !== null; }
  function susunKisi() {
    var k = $('kisi'); k.innerHTML = '';
    N.bagian.forEach(function (b) {
      var g = el('div', 'kisi-grup', '<h3><b>' + esc(b.kode) + '</b>' + esc(b.judul) + '</h3>'), w = el('div', 'kisi');
      for (var no = b.dari; no <= b.sampai; no++) (function (i) {
        var t = el('button', '', String(i + 1)); t.type = 'button'; t.dataset.i = i;
        t.addEventListener('click', function () { ke(i); panel(false); }); w.appendChild(t);
      })(no - 1);
      g.appendChild(w); k.appendChild(g);
    });
  }
  function masukUjian() {
    fase('ujian'); cur = Math.min(S.cur || 0, N.soal.length - 1); S.ui = S.ui || {};
    $('siapa').textContent = S.nama + ' · ' + S.kelas + ' / ' + S.absen;
    susunKisi(); status(S.kotor ? 'simpan' : '', S.kotor ? 'Tersimpan di HP' : 'Tersimpan'); gambar(0); detak();
    if (!detakT) detakT = setInterval(detak, 1000);
    if (S.kotor) jadwal(acak(800, 5000));
  }
  /** Konteks untuk komponen butir: baca dan ubah jawaban, simpan keadaan tampilan lokal. */
  function konteks(s) {
    var no = String(s.no);
    return {
      jawab: function () { return S.j[no] === undefined ? null : JSON.parse(JSON.stringify(S.j[no])); },
      set: function (v) {
        if (!S || S.selesai || sisa() <= 0) return false;
        if (v === null || v === undefined) delete S.j[no]; else S.j[no] = v;
        ubah(); return true;
      },
      ui: function () { return (S.ui[no] = S.ui[no] || {}); },
      simpanUi: function () { persis(); },
      simpan: function () { persis(); if (!P && S.kotor) jadwal(acak(15000, 30000)); roti('Jawaban butir ' + no + ' tersimpan.'); },   // hanya tanda; ke server lewat antrean acak
      roti: roti, getar: getar, tenang: tenang, lapis: lapis, tutup: tutup, ic: ic, esc: esc, el: el
    };
  }
  var butirAktif = null;
  function caraPop(s) {
    var L = pop('<div class="pop-ikon">' + ic('lampu') + '</div><h2>Cara mengerjakan</h2><ol class="cara-ol">' + s.langkah.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ol>' +
      '<div class="tmb"><button type="button" class="btn" data-a="ok">Mengerti</button></div>', { tutup: true });
    L.querySelector('[data-a=ok]').addEventListener('click', function () { tutup(L); });
  }
  function gambar(arah) {
    var pg = $('panggung'), s = soal(), b = bagianDari(s.no);
    if (butirAktif && butirAktif.lepas) butirAktif.lepas();
    var k = el('article', 'kartu t-' + s.tipe + (s.gaya ? ' g-' + s.gaya : ''));
    k.innerHTML = '<div class="kartu-kep"><span class="no">' + s.no + '</span><span class="no-t">dari ' + N.soal.length + ' butir</span><span class="lencana">Bagian ' + esc(b.kode) + ' · ' + esc(b.judul) + '</span></div>';
    if (s.langkah) {   // petunjuk dalam tombol sendiri, dibuka sebagai popup
      var cb = el('button', 'cara-btn', ic('lampu') + '<span>Cara mengerjakan</span>' + ic('panah')); cb.type = 'button';
      cb.addEventListener('click', function () { caraPop(s); }); k.appendChild(cb);
    }
    var isi = el('div', 'isi-butir'); k.appendChild(isi);
    butirAktif = KKAButir.gambar(s, isi, konteks(s)) || null;
    pg.innerHTML = ''; pg.appendChild(k);
    if (arah && k.animate && !tenang) k.animate([{ transform: 'translateX(' + (arah * 40) + 'px)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 320, easing: 'cubic-bezier(.16,1,.3,1)' });
    gambarKaki();
  }
  function gambarUlang() { if (document.body.getAttribute('data-fase') === 'ujian') gambar(0); }
  function gambarKaki() {
    if (!N || !S) return;
    var isi = 0, n = N.soal.length;
    $('bSebelum').disabled = cur === 0;
    $('tBerikut').textContent = cur === n - 1 ? (P ? 'Cek jawaban' : 'Kumpulkan') : 'Berikutnya';
    $('bReset').disabled = !terisi(soal());
    Array.prototype.forEach.call($('kisi').querySelectorAll('button'), function (t) {
      var i = +t.dataset.i, j = terisi(soal(i)); if (j) isi++;
      t.className = (j ? 'isi' : '') + (i === cur ? ' kini' : '') + (hasilCek && j ? (hasilCek[N.soal[i].no] ? ' cek-benar' : ' cek-salah') : '');
      t.setAttribute('aria-label', 'Nomor ' + (i + 1) + (j ? ', sudah dijawab' : ', belum dijawab'));
    });
    $('nIsi').textContent = isi; $('nKos').textContent = n - isi;
    $('maju').style.transform = 'scaleX(' + isi / n + ')';
  }
  function ke(i) {
    if (i < 0 || i >= N.soal.length || i === cur) return;
    var a = i > cur ? 1 : -1; cur = i; S.cur = i; persis(); gambar(a);
    if (window.scrollY > 60) window.scrollTo(0, 0);
  }
  $('bSebelum').addEventListener('click', function () { ke(cur - 1); });
  $('bBerikut').addEventListener('click', function () { if (cur === N.soal.length - 1) tanyaKumpul(); else ke(cur + 1); });
  $('bSimpan').addEventListener('click', function () { if (P) { roti('Mode pratinjau: jawaban hanya disimpan di perangkat ini.'); return; } if (S && !S.selesai) { status('simpan', 'Menyimpan'); simpanSekarang(); getar(15); } });
  $('bReset').addEventListener('click', function () {
    var s = soal(); if (!terisi(s) || sisa() <= 0) return;
    var L = pop('<h2>Reset butir ' + s.no + '?</h2><p>Jawabanmu di butir ini dihapus dan butir kembali seperti awal.</p><div class="tmb"><button type="button" class="btn lembut" data-a="t">Batal</button><button type="button" class="btn" data-a="y">' + ic('ulang') + '<span>Reset</span></button></div>', { tutup: true });
    L.querySelector('[data-a=t]').addEventListener('click', function () { tutup(L); });
    L.querySelector('[data-a=y]').addEventListener('click', function () {
      tutup(L); delete S.j[s.no]; delete S.ui[s.no]; ubah(); gambar(0); roti('Butir ' + s.no + ' dikosongkan.');
    });
  });
  document.addEventListener('keydown', function (e) {
    if (document.body.getAttribute('data-fase') !== 'ujian' || $('lap').children.length || e.ctrlKey || e.metaKey || e.altKey) return;
    var t = e.target; if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable)) return;
    if (e.key === 'ArrowRight') ke(cur + 1); else if (e.key === 'ArrowLeft') ke(cur - 1);
  });
  var tirai = null;
  function panel(b) {
    $('panel').classList.toggle('buka', b);
    if (b && !tirai && innerWidth < 980) { tirai = el('div', 'tirai'); tirai.addEventListener('click', function () { panel(false); }); document.body.appendChild(tirai); }
    if (!b && tirai) { tirai.remove(); tirai = null; }
  }
  $('bPanel').addEventListener('click', function () { panel(true); });
  $('bTutupPanel').addEventListener('click', function () { panel(false); });

  /* ---------- waktu ---------- */
  var detakT = null, ingat5 = false;
  function sisa() { return S ? S.akhir - detikServer() : 0; }
  function detak() {
    if (P || !S || S.selesai || document.body.getAttribute('data-fase') !== 'ujian') return;
    var s = sisa();
    $('jam').textContent = mmss(s);
    $('waktu').classList.toggle('genting', s <= 300);
    if (s <= 300 && s > 0 && !ingat5) { ingat5 = true; roti('Tinggal 5 menit. Periksa butir yang belum dijawab.', 4500); }
    var hd = document.querySelector('.hitungan');
    if (hd) {
      if (hd.dataset.ke === 'buka') { var k = belumBoleh(); if (k > 0) hd.textContent = mmss(k); else { var L0 = hd.closest('.lap'); if (L0 && !L0.hilang) { tutup(L0); tanyaKumpul(); } } }
      else hd.textContent = mmss(s);
    }
    var bk = $('bKumpul'); if (bk) bk.classList.toggle('terkunci', belumBoleh() > 0);
    if (s <= 0 && !kirimJalan) kirim(true);
    else if (Date.now() - sinkron > 180000 && !simpanJalan) { sinkron = Date.now() - 120000; jadwal(acak(500, 15000)); }   // kabar berkala: menangkap perubahan durasi dari guru
  }

  /* ---------- kumpulkan ---------- */
  $('bKumpul').addEventListener('click', function () { panel(false); tanyaKumpul(); });
  function belumBoleh() { return S && S.buka ? S.buka - detikServer() : 0; }
  function tanyaKumpul() {
    if (P) { menuPratinjau(); return; }
    var tunggu = belumBoleh();
    if (tunggu > 0) {
      var isiN = 0; N.soal.forEach(function (s) { if (terisi(s)) isiN++; });
      var Lb = pop('<div class="pop-ikon">' + ic('jam') + '</div><h2>Belum bisa dikumpulkan</h2><p>' + (S.mulai ? 'Jawaban bisa dikumpulkan mulai menit ke-' + Math.round((S.buka - S.mulai) / 60) + '. ' : '') + 'Tombol Kumpulkan terbuka dalam</p><div class="hitungan" data-ke="buka">' + mmss(tunggu) + '</div>' +
        '<p class="kecil">Sudah dijawab ' + isiN + ' dari ' + N.soal.length + ' butir. Gunakan waktunya untuk memeriksa lagi.</p><div class="tmb"><button type="button" class="btn" data-a="ok">Periksa lagi</button></div>', { tutup: true });
      Lb.querySelector('[data-a=ok]').addEventListener('click', function () { tutup(Lb); });
      return;
    }
    var kos = []; N.soal.forEach(function (s, i) { if (!terisi(s)) kos.push(i); });
    var L = pop('<h2>' + (kos.length ? 'Masih ada butir kosong' : 'Kumpulkan sekarang?') + '</h2>' +
      '<p>Setelah dikumpulkan, jawaban tidak bisa diubah lagi. Sisa waktumu</p><div class="hitungan">' + mmss(sisa()) + '</div>' +
      '<div class="ringkas"><div><b>' + (N.soal.length - kos.length) + '</b><span>sudah dijawab</span></div><div class="' + (kos.length ? 'awas' : '') + '"><b>' + kos.length + '</b><span>belum dijawab</span></div></div>' +
      (kos.length ? '<p class="kecil">Butir kosong (ketuk untuk membuka):</p><div class="nomor-kosong">' + kos.map(function (i) { return '<button type="button" data-i="' + i + '">' + (i + 1) + '</button>'; }).join('') + '</div>' : '') +
      '<div class="tmb"><button type="button" class="btn lembut" data-a="cek">Periksa lagi</button><button type="button" class="btn" data-a="ya">' + ic('kirim') + '<span>Kumpulkan</span></button></div>', { tutup: true });
    Array.prototype.forEach.call(L.querySelectorAll('.nomor-kosong button'), function (b) { b.addEventListener('click', function () { tutup(L); ke(+b.dataset.i); }); });
    L.querySelector('[data-a=cek]').addEventListener('click', function () { tutup(L); if (kos.length && kos[0] !== cur) ke(kos[0]); });
    var y = L.querySelector('[data-a=ya]');
    y.addEventListener('click', function () {
      if (kos.length && !y.yakin) { y.yakin = true; y.querySelector('span').textContent = 'Ya, tetap kumpulkan'; getar(20); return; }
      y.disabled = true; tutup(L); kirim(false);
    });
  }
  function kirim(otomatis) {
    if (kirimJalan || !S || S.selesai) return;
    kirimJalan = true; clearTimeout(simpanT); simpanT = null; panel(false); $('lap').innerHTML = '';
    if (butirAktif && butirAktif.lepas) butirAktif.lepas();
    var L = lapis('<div class="terbang"><div class="pswt">' + ic('kirim') + '</div><h2>' + (otomatis ? 'Waktu habis' : 'Mengumpulkan jawaban') + '</h2><p>Jawabanmu aman. Jangan tutup halaman ini dulu.</p></div>');
    var ket = L.querySelector('p');
    if (otomatis) ket.textContent = 'Sedang antre mengumpulkan, paling lama setengah menit. Jangan tutup halaman ini.';
    S.v++; persis();   // versi baru agar kiriman terakhir pasti diterima server
    tunda(otomatis ? acak(0, 30000) : acak(200, 1500)).then(function () {   // waktu habis: 300 HP mengirim bersamaan, jadi disebar acak dalam 30 detik (server menerima sampai 10 menit)
      return apiUlang('kirim', paket, 0, function (n) { ket.textContent = n < 3 ? 'Sedang antre, sebentar lagi sampai.' : 'Koneksi belum stabil. Jawabanmu tersimpan di HP dan terus dicoba kirim. Dekati sumber sinyal ya.'; });
    }).then(function (j) {
      if (!j.ok) { kirimJalan = false; tutup(L); if (j.kode === 'belum') { if (j.buka) S.buka = j.buka; persis(); tanyaKumpul(); return; } if (!tolakSesi(j.kode)) roti('Pengumpulan gagal. Jawabanmu tetap aman, coba lagi.', 5000); return; }
      S.selesai = j.selesai; S.bukti = j.bukti; S.nilai = j.nilai; S.kotor = false; persis();
      L.firstChild.classList.add('lepas'); getar([40, 60, 120]);
      return tunda(tenang ? 0 : 650).then(function () { tutup(L); layarSelesai(); });
    }).catch(function () { kirimJalan = false; tutup(L); roti('Pengumpulan gagal. Jawabanmu tetap aman, coba lagi.', 5000); });
  }
  function layarSelesai() {
    kirimJalan = false; tutupSemua();
    if (butirAktif && butirAktif.lepas) butirAktif.lepas();
    $('akNama').textContent = S.nama; $('akBukti').textContent = S.bukti || '-';
    var t = new Date(S.selesai * 1000); $('akJam').textContent = 'Terkumpul pukul ' + ('0' + t.getHours()).slice(-2) + '.' + ('0' + t.getMinutes()).slice(-2) + ' · ' + S.kelas + ' absen ' + S.absen;
    var ada = S.nilai !== undefined && S.nilai !== null; $('akNilai').hidden = !ada; if (ada) $('akNilai').querySelector('b').textContent = String(S.nilai).replace('.', ',');
    fase('selesai');
  }
  $('bKeluar').addEventListener('click', function () {
    var L = pop('<h2>Keluar dari halaman ini?</h2><p>Jawabanmu sudah tersimpan di server. Catat kode bukti <b>' + esc(S.bukti) + '</b> bila perlu.</p><div class="tmb"><button type="button" class="btn lembut" data-a="t">Tetap di sini</button><button type="button" class="btn" data-a="y">Keluar</button></div>', { tutup: true });
    L.querySelector('[data-a=t]').addEventListener('click', function () { tutup(L); });
    L.querySelector('[data-a=y]').addEventListener('click', function () { buang(KUNCI); buang(KUNCI_Q); location.reload(); });
  });

  /* ---------- pratinjau guru ---------- */
  function menuPratinjau() {
    var isi = 0; N.soal.forEach(function (s) { if (terisi(s)) isi++; });
    var L = pop('<div class="pop-ikon">' + ic('mata') + '</div><h2>Mode pratinjau</h2><p>Sudah dijawab ' + isi + ' dari ' + N.soal.length + ' butir. Jawaban pratinjau tidak masuk ke daftar peserta.</p>' +
      '<div class="hasil-cek" hidden></div>' +
      '<div class="tmb"><button type="button" class="btn lembut" data-a="kosong">Kosongkan semua</button><button type="button" class="btn" data-a="cek">' + ic('perisai') + '<span>Cek jawaban</span></button></div>', { tutup: true });
    var h = L.querySelector('.hasil-cek'), bc = L.querySelector('[data-a=cek]'), bk = L.querySelector('[data-a=kosong]');
    bk.addEventListener('click', function () {
      if (!bk.yakin) { bk.yakin = true; bk.textContent = 'Ya, kosongkan'; return; }
      S.j = {}; S.ui = {}; S.cur = 0; hasilCek = null; persis(); tutup(L); cur = -1; ke(0); roti('Semua jawaban pratinjau dikosongkan.');
    });
    bc.addEventListener('click', function () {
      bc.disabled = true; bc.querySelector('span').textContent = 'Mengecek';
      fetch(P.cek, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF': P.csrf }, body: JSON.stringify({ j: S.j }) })
        .then(function (r) { if (!r.ok) throw new Error('http ' + r.status); return r.json(); })
        .then(function (j) {
          hasilCek = j.per; gambarKaki();
          var salah = [], kos = [];
          N.soal.forEach(function (s, i) { if (!terisi(s)) kos.push(i); else if (!j.per[s.no]) salah.push(i); });
          var tombol = function (a) { return a.map(function (i) { return '<button type="button" data-i="' + i + '">' + (i + 1) + '</button>'; }).join(''); };
          h.innerHTML = '<div class="ringkas"><div><b>' + String(j.nilai).replace('.', ',') + '</b><span>nilai</span></div><div><b>' + j.benar + '</b><span>benar</span></div><div class="' + (salah.length ? 'awas' : '') + '"><b>' + salah.length + '</b><span>salah</span></div></div>' +
            (salah.length ? '<p class="kecil">Salah (ketuk untuk membuka):</p><div class="nomor-kosong salah">' + tombol(salah) + '</div>' : '') +
            (kos.length ? '<p class="kecil">Belum dijawab:</p><div class="nomor-kosong">' + tombol(kos) + '</div>' : '') +
            '<p class="kecil">Warna di daftar nomor: hijau benar, merah salah. Mengubah jawaban menghapus tanda ini.</p>';
          h.hidden = false; bc.disabled = false; bc.querySelector('span').textContent = 'Cek ulang';
          Array.prototype.forEach.call(h.querySelectorAll('button'), function (b) { b.addEventListener('click', function () { tutup(L); ke(+b.dataset.i); }); });
        })
        .catch(function () { bc.disabled = false; bc.querySelector('span').textContent = 'Cek jawaban'; roti('Gagal mengecek. Sesi admin mungkin habis, muat ulang halaman.', 4500); });
    });
  }

  /* ---------- mulai ---------- */
  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
  if (P) {
    N = P.n;
    if (!S || S.id !== 'PRATINJAU') S = { id: 'PRATINJAU', nama: 'PRATINJAU GURU', kelas: '-', absen: '-', off: 0, j: {}, v: 0, cur: 0, ui: {}, kotor: false };
    S.akhir = Date.now() / 1000 + 864000; S.buka = 0; S.selesai = null; persis();
    masukUjian();
    $('siapa').textContent = 'Pratinjau guru · ' + N.soal.length + ' butir';
    status('', 'Pratinjau');
    $('bKumpul').querySelector('span').textContent = 'Cek jawaban';
  } else if (S && S.id) {
    if (S.selesai) layarSelesai();
    else muatSoal(S.soal).then(function () {
      masukUjian();
      if (sisa() > 0) roti('Jawabanmu dipulihkan. Lanjutkan mengerjakan.', 3500);
    }, function () { fase('masuk'); muatInfo(); roti('Koneksi belum tersambung. Muat ulang halaman, jawabanmu tetap aman.', 6000); });
  } else { fase('masuk'); muatInfo(); }
})();
