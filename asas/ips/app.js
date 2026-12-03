/* ASAS IPS 7. Prinsip: jawaban selalu aman di perangkat dulu, server cukup dikabari sesekali.
   - halaman, gaya, dan soal dilayani sebagai berkas statis (tanpa PHP)
   - simpan otomatis digabung (25-45 detik, acak per siswa) dan selalu mengirim keadaan lengkap, jadi aman diulang
   - semua kegagalan diulang otomatis dengan jeda acak yang makin panjang supaya server tidak diserbu bersamaan */
(function () {
  'use strict';
  var KUNCI = 'asas7', KUNCI_D = 'asas7-d', KUNCI_Q = 'asas7-q';
  var $ = function (id) { return document.getElementById(id); };
  var tenang = window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches;
  var h = $('huruf'); if (h) h.media = 'all';

  /* ---------- penyimpanan ---------- */
  var mem = {};
  function baca(k) { try { var s = localStorage.getItem(k); return s ? JSON.parse(s) : null; } catch (e) { return mem[k] || null; } }
  function tulis(k, v) { mem[k] = v; try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  function buang(k) { delete mem[k]; try { localStorage.removeItem(k); } catch (e) {} }
  var S = baca(KUNCI), Q = null, urut = [], cur = 0, kirimJalan = false, sinkron = 0;
  function persis() { tulis(KUNCI, S); }
  function kunciPerangkat() {
    var d = baca(KUNCI_D);
    if (!d) { var a = new Uint8Array(16); crypto.getRandomValues(a); d = Array.prototype.map.call(a, function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''); tulis(KUNCI_D, d); }
    return d;
  }

  /* ---------- pembantu ---------- */
  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html !== undefined) e.innerHTML = html; return e; }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
  function ic(n) { return '<svg class="ic" aria-hidden="true"><use href="#i-' + n + '"/></svg>'; }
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
  document.addEventListener('pointerdown', function (e) {
    var b = e.target.closest && e.target.closest('.btn,.nav-b.utama,.pk'); if (!b || tenang) return;
    var r = b.getBoundingClientRect(), s = Math.max(r.width, r.height), x = el('span', 'riak');
    x.style.cssText = 'width:' + s + 'px;height:' + s + 'px;left:' + (e.clientX - r.left - s / 2) + 'px;top:' + (e.clientY - r.top - s / 2) + 'px';
    if (getComputedStyle(b).position === 'static') b.style.position = 'relative';
    b.style.overflow = 'hidden'; b.appendChild(x); setTimeout(function () { x.remove(); }, 650);
  });

  /* ---------- partikel (kanvas hanya hidup saat ada partikel) ---------- */
  var kv = $('fx'), cx = kv.getContext('2d'), P = [], jalan = false, dpr = Math.min(2, window.devicePixelRatio || 1);
  function ukur() { kv.width = innerWidth * dpr; kv.height = innerHeight * dpr; }
  addEventListener('resize', ukur); ukur();
  var WARNA = ['#e11d48', '#fb7185', '#fda4af', '#ffffff', '#be123c', '#f9a8d4', '#fbbf24'];
  function lukis() {
    cx.setTransform(dpr, 0, 0, dpr, 0, 0); cx.clearRect(0, 0, innerWidth, innerHeight);
    P = P.filter(function (p) { return p.u > 0 && p.y < innerHeight + 40; });
    P.forEach(function (p) {
      p.vx *= p.gesek; p.vy = p.vy * p.gesek + p.g; p.x += p.vx + Math.sin(p.u / 9) * p.goyang; p.y += p.vy; p.rot += p.vr; p.u--;
      cx.save(); cx.globalAlpha = Math.min(1, p.u / 22); cx.translate(p.x, p.y); cx.rotate(p.rot); cx.fillStyle = p.w;
      if (p.b === 'kelopak') { cx.beginPath(); cx.ellipse(0, 0, p.s, p.s * .52, 0, 0, 7); cx.fill(); }
      else if (p.b === 'serpih') { cx.beginPath(); cx.moveTo(-p.s, -p.s * .5); cx.lineTo(p.s, -p.s * .2); cx.lineTo(p.s * .1, p.s); cx.fill(); }
      else if (p.b === 'kertas') { cx.scale(1, Math.cos(p.u / 5)); cx.fillRect(-p.s, -p.s * .55, p.s * 2, p.s * 1.1); }
      else { cx.beginPath(); cx.arc(0, 0, p.s * .6, 0, 7); cx.fill(); }
      cx.restore();
    });
    if (P.length) requestAnimationFrame(lukis); else { jalan = false; cx.clearRect(0, 0, innerWidth, innerHeight); }
  }
  function sembur(n, f) { if (tenang) return; for (var i = 0; i < n && P.length < 420; i++) P.push(Object.assign({ vx: 0, vy: 0, g: .16, gesek: .985, goyang: 0, rot: acak(0, 6), vr: acak(-.2, .2), u: acak(50, 95), s: acak(3, 8), w: WARNA[Math.floor(Math.random() * WARNA.length)], b: 'bulat' }, f(i))); if (!jalan && P.length) { jalan = true; requestAnimationFrame(lukis); } }
  function ledak(x, y, n, b) { sembur(n, function () { var a = acak(0, 6.28), v = acak(2, 10); return { x: x, y: y, vx: Math.cos(a) * v, vy: Math.sin(a) * v - 2, b: b }; }); }
  function kelopak(n) { sembur(n, function () { return { x: acak(0, innerWidth), y: acak(-innerHeight * .6, -10), vy: acak(1, 3), g: .015, goyang: 1.2, u: acak(170, 330), b: 'kelopak', s: acak(5, 11) }; }); }
  function konfeti() { [0.08, 0.92].forEach(function (k) { sembur(75, function () { return { x: innerWidth * k, y: innerHeight * .75, vx: (k < .5 ? 1 : -1) * acak(2, 13), vy: acak(-19, -8), g: .3, u: acak(110, 200), b: 'kertas', s: acak(4, 8) }; }); }); }
  function serpih(r) { sembur(46, function () { return { x: acak(r.left, r.right), y: acak(r.top, r.bottom), vx: acak(-5, 5), vy: acak(-7, 1), b: 'serpih', s: acak(4, 11) }; }); }

  /* ---------- jaringan ---------- */
  function api(a, data, batas) {
    var ac = window.AbortController ? new AbortController() : null, t = ac && setTimeout(function () { ac.abort(); }, batas || 15000);
    return fetch('api.php?a=' + a, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), signal: ac ? ac.signal : undefined, credentials: 'omit', cache: 'no-store' })
      .then(function (r) { if (!r.ok) { var e = new Error('http ' + r.status); e.tetap = r.status === 400 || r.status === 413; throw e; } return r.json(); })
      .then(function (j) { clearTimeout(t); return j; }, function (e) { clearTimeout(t); throw e; });
  }
  /** Ulangi sampai berhasil. Jeda acak yang makin panjang mencegah penumpukan. */
  function apiUlang(a, isi, maks, kabar) {
    var n = 0;
    return (function coba() {
      return api(a, typeof isi === 'function' ? isi() : isi).catch(function (e) {
        n++;
        if (e.tetap || (maks && n >= maks)) throw e;
        if (kabar) kabar(n);
        return tunda(Math.min(20000, 1200 * Math.pow(1.8, n - 1)) * acak(.6, 1.4)).then(coba);
      });
    })();
  }
  function paket() { return { id: S.id, d: S.d, v: S.v, j: S.j, r: S.r }; }
  function samakan(j) {
    if (j.now) S.off = j.now * 1000 - Date.now();
    if (j.akhir) { S.akhir = j.akhir; S.buka = j.buka; }
    sinkron = Date.now();
    if (j.selesai && !S.selesai) { S.selesai = j.selesai; S.bukti = j.bukti; S.nilai = j.nilai; S.kotor = false; persis(); if (!kirimJalan) layarSelesai(); return; }
    if (j.soal && j.soal !== S.soal) muatSoal(j.soal).then(function () { S.soal = j.soal; persis(); susun(); gambarUlang(); }, function () {});
    persis();
  }
  function tolakSesi(kode) {
    if (kode === 'hilang') { buang(KUNCI); S = null; tutupSemua(); fase('masuk'); galat('Datamu sudah direset oleh Pak Aul. Silakan masuk lagi.'); return true; }
    if (kode === 'pindah') { buang(KUNCI); S = null; tutupSemua(); fase('masuk'); galat('Ujianmu sudah dilanjutkan di perangkat lain.'); return true; }
    return false;
  }
  function muatSoal(ver) {
    var c = baca(KUNCI_Q);
    if (c && c.ver === ver) { Q = c.q; return Promise.resolve(); }
    var n = 0;
    return (function coba() {
      return fetch('../data/soal-' + ver + '.json', { credentials: 'omit' }).then(function (r) { if (!r.ok) throw new Error('soal'); return r.json(); })
        .catch(function (e) { if (++n >= 8) throw e; return tunda(900 * n * acak(.6, 1.4)).then(coba); });
    })().then(function (q) { Q = q; tulis(KUNCI_Q, { ver: ver, q: q }); });
  }

  /* simpan otomatis */
  var simpanT = null, simpanJalan = false, gagal = 0;
  function status(k, t) { var s = $('status'); s.className = 'status' + (k ? ' ' + k : ''); s.lastChild.textContent = t; }
  function ubah() { S.v++; S.kotor = true; persis(); status('simpan', 'Tersimpan di HP'); jadwal(acak(25000, 45000)); }
  function jadwal(ms) { if (simpanT === null) simpanT = setTimeout(simpan, ms); }
  function simpan() {
    simpanT = null;
    if (!S || S.selesai || kirimJalan) return;
    if (simpanJalan) { jadwal(5000); return; }
    simpanJalan = true; var v = S.v;
    api('simpan', paket()).then(function (j) {
      simpanJalan = false; gagal = 0;
      if (!S) return;
      if (!j.ok) { tolakSesi(j.kode); return; }
      if (j.v > S.v) { S.v = j.v; ubah(); }              // server lebih baru (mis. pernah pindah perangkat)
      else if (S.v === v) S.kotor = false;
      samakan(j);
      if (!S || S.selesai) return;
      if (S.kotor) jadwal(acak(25000, 45000)); else status('', 'Tersimpan');
    }, function () {
      simpanJalan = false; gagal++;
      if (!S || S.selesai) return;
      status('luring', 'Menyambung lagi');
      jadwal(Math.min(60000, 6000 * Math.pow(1.7, gagal - 1)) * acak(.7, 1.3));
    });
  }
  function suar() {  // HP dikunci atau pindah aplikasi: titip simpanan terakhir lewat beacon
    if (!S || S.selesai || !S.kotor || kirimJalan || !navigator.sendBeacon) return;
    try { navigator.sendBeacon('api.php?a=simpan', new Blob([JSON.stringify(paket())], { type: 'text/plain' })); } catch (e) {}
  }
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') suar();
    else if (S && !S.selesai) { detak(); if (S.kotor && gagal) jadwal(acak(300, 4000)); }
  });
  addEventListener('online', function () { if (S && S.kotor && !S.selesai) { clearTimeout(simpanT); simpanT = null; jadwal(acak(500, 6000)); } });

  /* ---------- lapisan popup ---------- */
  function lapis(html, cls, opsi) {
    opsi = opsi || {};
    var L = el('div', 'lap ' + (cls || ''), html); L.setAttribute('role', 'dialog'); L.setAttribute('aria-modal', 'true');
    $('lap').appendChild(L);
    if (opsi.tutup) L.addEventListener('click', function (e) { if (e.target === L) tutup(L); });
    L.kapanTutup = opsi.kapanTutup;
    var f = L.querySelector('button'); if (f) setTimeout(function () { try { f.focus({ preventScroll: true }); } catch (e) {} }, 60);
    return L;
  }
  function tutup(L) { if (!L || L.hilang) return; L.hilang = true; L.classList.add('pergi'); if (L.kapanTutup) L.kapanTutup(); setTimeout(function () { L.remove(); }, 300); }
  function tutupSemua() { $('lap').innerHTML = ''; panel(false); }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { var l = $('lap').lastElementChild; if (l && l.bolehEsc) tutup(l); else panel(false); } });
  function pop(html, opsi) { var L = lapis('<div class="pop">' + html + '</div>', '', opsi); L.bolehEsc = opsi && opsi.tutup; return L; }
  var AUL = '<svg viewBox="0 0 320 340" aria-hidden="true"><use href="#aul-badan" width="320" height="340"/><g class="hormat"><use href="#aul-lengan" width="320" height="340"/></g></svg>';
  var WAJAH = 'viewBox="55 40 215 215" aria-hidden="true"><use href="#aul-badan" width="320" height="340"/></svg>';

  /* ---------- halaman peserta ---------- */
  function galat(t) { $('galatMasuk').textContent = t; }
  var nm = $('nama'), ab = $('absen');
  nm.addEventListener('input', function () {
    var a = nm.selectionStart, b = nm.value; var u = b.toLocaleUpperCase('id');
    if (u !== b) { nm.value = u; try { nm.setSelectionRange(a, a); } catch (e) {} }
    nm.parentNode.classList.remove('salah');
  });
  ab.addEventListener('input', function () {
    var v = ab.value.replace(/\D/g, ''); if (v !== ab.value) ab.value = v;
    if (/^0\d/.test(v)) ab.value = String(+v);        // 07 langsung menjadi 7
    ab.parentNode.classList.remove('salah');
  });
  ab.addEventListener('blur', function () { if (ab.value) ab.value = String(+ab.value || ''); });
  $('kelas').addEventListener('change', function () { this.parentNode.classList.remove('salah'); });
  $('fMasuk').addEventListener('submit', function (e) {
    e.preventDefault();
    var d = { nama: nm.value.replace(/\s+/g, ' ').trim().toLocaleUpperCase('id'), absen: +ab.value, kelas: $('kelas').value }, s = null;
    [[nm, d.nama.replace(/[^\p{L}]/gu, '').length < 3, 'Tulis nama lengkapmu dulu ya.'], [ab, !(d.absen >= 1 && d.absen <= 50), 'Nomor absen diisi angka 1 sampai 50.'], [$('kelas'), !d.kelas, 'Pilih kelasmu.']].forEach(function (x) {
      x[0].parentNode.classList.remove('salah');
      if (x[1]) { void x[0].offsetWidth; x[0].parentNode.classList.add('salah'); if (!s) { s = x[2]; x[0].focus(); } }
    });
    galat(s || ''); if (s) { getar(60); return; }
    nm.value = d.nama; if (document.activeElement) document.activeElement.blur();
    pembuka(d);
  });

  /* ---------- tiga popup pembuka ---------- */
  function titik(n) { return '<div class="titik">' + [0, 1, 2, 3].map(function (i) { return '<i' + (i === n ? ' class="on"' : '') + '></i>'; }).join('') + '</div>'; }
  function pembuka(d) {
    var L = lapis('');
    function isi(n, html, lanjut) {
      L.innerHTML = '<div class="pop">' + titik(n) + html + '</div>'; L.classList.remove('ganti'); L.scrollTop = 0;
      var b = L.querySelector('.btn'); try { b.focus({ preventScroll: true }); } catch (e) {}
      b.addEventListener('click', function () { if (!b.disabled) lanjut(b); });
    }
    function ganti(f) { L.classList.add('ganti'); setTimeout(f, tenang ? 0 : 280); }
    function satu() {
      isi(0, '<h2>Mulai dengan bismillah</h2><div class="bis"><div class="sinar"></div><div class="ar" lang="ar">بِسْمِ اللهِ الرَّحْمٰنِ الرَّحِيْمِ</div><small>Dengan nama Allah Yang Maha Pengasih, Maha Penyayang</small></div><p>Tarik napas, tenangkan hati, lalu baca basmalah bersama.</p><div class="tmb"><button type="button" class="btn besar">Bismillah</button></div>',
        function (b) { b.disabled = true; getar(20); kelopak(90); setTimeout(function () { ganti(dua); }, tenang ? 0 : 650); });
      setTimeout(function () { kelopak(26); }, 500);
    }
    function dua() {
      var J = [['perisai', 'Jawab dengan kemampuan sendiri. Nilai jujur lebih membanggakan.'], ['mata', 'Tidak menyontek dan tidak memberi contekan.'], ['hp', 'Tidak membuka aplikasi, catatan, atau mesin pencari lain.'], ['hati', 'Allah Maha Melihat. Pak Aul percaya sama kamu.']];
      isi(1, '<h2>Janji kejujuran</h2><ul class="janji">' + J.map(function (x, i) { return '<li style="--n:' + i + '"><span class="w">' + ic(x[0]) + '</span><span>' + x[1] + '</span></li>'; }).join('') + '</ul><div class="tmb"><button type="button" class="btn besar">' + ic('perisai') + '<span>Saya siap jujur</span></button></div>',
        function (b) { b.disabled = true; var r = b.getBoundingClientRect(); ledak(r.left + r.width / 2, r.top, 60, 'bulat'); getar([20, 40, 20]); setTimeout(function () { ganti(kenal); }, tenang ? 0 : 450); });
    }
    function kenal() {
      var K = [['belah', '50 : 50', 'Dua jawaban salah langsung hilang. Khusus soal dengan satu jawaban.'], ['lampu', 'Tanya Pak Aul', 'Pak Aul datang memberi petunjuk cara berpikir, bukan jawabannya.'], ['kaca', 'Temukan jawaban salah', 'Satu jawaban salah dicap SALAH. Bisa untuk semua jenis soal.']];
      isi(2, '<div class="kk-ikon"><span class="fab-mini">' + ic('petir') + '</span></div><h2>Kenali Kekuatanmu</h2><p>Kamu punya 3 Kekuatan, masing-masing hanya bisa dipakai <b>satu kali</b>.</p><ul class="janji kk">' + K.map(function (x, i) { return '<li style="--n:' + i + '"><span class="w">' + ic(x[0]) + '</span><span><b>' + x[1] + '</b><br>' + x[2] + '</span></li>'; }).join('') + '</ul>' +
        '<ol class="langkah"><li style="--n:3"><span>Buka soal yang sulit, lalu ketuk tombol <b>Kekuatan</b> ' + ic('petir') + ' di pojok kanan bawah.</span></li><li style="--n:4"><span>Pilih Kekuatan, lalu <b>ketuk sekali lagi</b> untuk memakainya di soal itu.</span></li><li style="--n:5"><span>Kalau semua sudah terpakai, tombolnya akan menghilang.</span></li></ol>' +
        '<div class="tmb"><button type="button" class="btn besar">' + ic('petir') + '<span>Paham, lanjut!</span></button></div>',
        function (b) { b.disabled = true; var r = b.getBoundingClientRect(); ledak(r.left + r.width / 2, r.top, 70, 'bulat'); getar([20, 30, 20]); setTimeout(function () { ganti(tiga); }, tenang ? 0 : 450); });
    }
    function tiga() {
      isi(3, '<div class="aul-pentas">' + AUL + '</div><h2>Semoga sukses!</h2><p>Waktu ' + '90 menit, baca soal pelan-pelan, dan pakai Kekuatan dengan cerdas. Pak Aul bangga sama usahamu.</p><div class="tmb"><button type="button" class="btn besar">' + ic('hormat') + '<span>Siap, Pak Aul!</span></button></div>', mulai);
    }
    function mulai(b) {
      b.disabled = true; b.classList.add('tunggu'); b.innerHTML = '<span>Menyiapkan ruang ujian</span>'; getar(30);
      var kirim = { d: kunciPerangkat(), nama: d.nama, absen: d.absen, kelas: d.kelas };
      apiUlang('mulai', kirim, 7, function () { b.innerHTML = '<span>Antre sebentar ya</span>'; }).then(function (j) {
        if (!j.ok) { ditolak(j, b); return; }
        return muatSoal(j.soal).then(function () {
          S = { id: j.id, d: kirim.d, nama: j.nama, kelas: d.kelas, absen: d.absen, judul: j.judul, off: j.now * 1000 - Date.now(), akhir: j.akhir, buka: j.buka, soal: j.soal, j: j.j || {}, r: j.r || [], v: j.v, pu: j.pu || {}, acak: j.acak, cur: 0, selesai: j.selesai, bukti: j.bukti, nilai: j.nilai, kotor: false };
          persis(); sinkron = Date.now();
          if (S.selesai) { tutup(L); layarSelesai(); return; }
          konfeti(); tutup(L);
          hitungMundur().then(masukUjian);
        });
      }).catch(function () { b.disabled = false; b.classList.remove('tunggu'); b.innerHTML = '<span>Coba lagi</span>'; roti('Koneksi belum tersambung. Cek internet lalu tekan Coba lagi.', 4500); });
    }
    function ditolak(j, b) {
      if (j.kode === 'tutup') { b.disabled = false; b.classList.remove('tunggu'); b.innerHTML = '<span>Coba masuk lagi</span>'; roti('Ujian belum dibuka. Tunggu aba-aba Pak Aul, lalu tekan Coba masuk lagi.', 5000); return; }
      tutup(L);
      if (j.kode === 'dipakai') galat('Absen ' + d.absen + ' kelas ' + d.kelas + ' sudah dipakai oleh ' + j.inisial + ' di perangkat lain. Kalau itu kamu, minta Pak Aul membuka kuncinya.');
      else galat('Data belum lengkap. Periksa nama, absen, dan kelas.');
    }
    satu();
  }
  function hitungMundur() {
    if (tenang) return Promise.resolve();
    var L = lapis('', 'hitung'), p = Promise.resolve();
    ['3', '2', '1', 'MULAI!'].forEach(function (a, i) {
      p = p.then(function () { L.innerHTML = '<div class="angka' + (i === 3 ? ' kata' : '') + '">' + a + '</div>'; getar(i === 3 ? 90 : 25); ledak(innerWidth / 2, innerHeight / 2, i === 3 ? 90 : 26, 'bulat'); return tunda(820); });
    });
    return p.then(function () { tutup(L); });
  }

  /* ---------- ruang ujian ---------- */
  function susun() {
    urut = Q.map(function (_, i) { return i; });
    if (S.acak) {                                           // acak tetap per peserta
      var b = 7; for (var i = 0; i < S.id.length; i++) b = (b * 31 + S.id.charCodeAt(i)) >>> 0;
      for (var k = urut.length - 1; k > 0; k--) { b = (b * 1103515245 + 12345) >>> 0; var m = (b >>> 8) % (k + 1), t = urut[k]; urut[k] = urut[m]; urut[m] = t; }
    }
    var kisi = $('kisi'); kisi.innerHTML = '';
    urut.forEach(function (_, i) { var b = el('button', '', String(i + 1)); b.type = 'button'; b.style.setProperty('--n', i); b.addEventListener('click', function () { ke(i); panel(false); }); kisi.appendChild(b); });
    cur = Math.min(cur, urut.length - 1);
  }
  function soal(i) { return Q[urut[i === undefined ? cur : i]]; }
  function masukUjian() {
    fase('ujian'); cur = S.cur || 0; susun();
    $('siapa').textContent = S.nama + ' · ' + S.kelas + ' / ' + S.absen;
    status('', 'Tersimpan'); gambar(0); nPower(); detak();
    if (!detakT) detakT = setInterval(detak, 1000);
    if (S.kotor) { status('simpan', 'Tersimpan di HP'); jadwal(acak(800, 6000)); }
  }
  function gugur(s) {   // pilihan yang disingkirkan power-up pada soal ini
    var o = {}; ['lima', 'salah'].forEach(function (k) { var p = S.pu[k]; if (p && p.s === s.id) p.x.forEach(function (x) { o[x] = k; }); }); return o;
  }
  function kartu() {
    var s = soal(), k = el('article', 'kartu'), g = gugur(s), jw = S.j[s.id] || '';
    k.innerHTML = '<div class="kartu-kep"><span class="no">' + (cur + 1) + '</span><span class="no-t">dari ' + urut.length + ' soal</span>' + (s.p ? '<span class="lencana">Pilihan ganda kompleks</span>' : '') + '</div><div class="teks"></div>' + (s.p ? '<div class="petunjuk">' + ic('cek') + '<span>Pilih lebih dari satu jawaban yang benar.</span></div>' : '');
    k.querySelector('.teks').textContent = s.t;
    if (s.g && s.g.f) {
      var gb = el('button', 'gbr'); gb.type = 'button'; gb.setAttribute('aria-label', 'Perbesar gambar');
      var im = new Image(); im.alt = 'Gambar soal ' + (cur + 1); if (s.g.w) { im.width = s.g.w; im.height = s.g.h; } im.src = '../gambar/' + encodeURIComponent(s.g.f);
      gb.appendChild(im); gb.addEventListener('click', function () { var L = lapis('<img alt="" src="' + esc(im.src) + '">', 'zoom', {}); L.bolehEsc = true; L.addEventListener('click', function () { tutup(L); }); });
      k.appendChild(gb);
    }
    var ul = el('ul', 'opsi');
    Object.keys(s.o).forEach(function (h) {
      var li = el('li'), b = el('button', 'op' + (s.p ? ' kotak' : '') + (jw.indexOf(h) > -1 ? ' on' : '') + (g[h] ? ' gugur' : '') + (g[h] === 'salah' ? ' dicap' : ''), '<span class="k">' + h + '</span><span class="tx"></span><svg class="ic cek"><use href="#i-cek"/></svg>' + (g[h] === 'salah' ? '<span class="cap">SALAH</span>' : ''));
      b.type = 'button'; b.dataset.h = h; b.setAttribute('aria-pressed', jw.indexOf(h) > -1); b.querySelector('.tx').textContent = s.o[h]; if (g[h]) b.disabled = true;
      b.addEventListener('click', function () { pilih(h, b); }); li.appendChild(b); ul.appendChild(li);
    });
    k.appendChild(ul);
    if (S.pu.tanya && S.pu.tanya.s === s.id) { var lg = el('button', 'lagi', '<svg ' + WAJAH + '<span>Baca lagi pesan Pak Aul</span>'); lg.type = 'button'; lg.addEventListener('click', function () { bicara(S.pu.tanya.h); }); k.appendChild(lg); }
    return k;
  }
  function gambar(arah) {
    var pg = $('panggung'), lama = pg.querySelector('.kartu:not(.hantu)'), baru = kartu();
    Array.prototype.forEach.call(pg.querySelectorAll('.hantu'), function (x) { x.remove(); });
    if (lama) lama.remove();
    pg.appendChild(baru);
    if (arah && baru.animate && !tenang) {
      if (lama) {
        lama.classList.add('hantu'); pg.appendChild(lama);
        lama.animate([{ transform: 'none', opacity: 1 }, { transform: 'translate3d(' + (-arah * 46) + '%,0,-160px) rotateY(' + (arah * 38) + 'deg) scale(.9)', opacity: 0 }], { duration: 340, easing: 'cubic-bezier(.5,0,.75,0)', fill: 'forwards' }).onfinish = function () { lama.remove(); };
      }
      baru.animate([{ transform: 'translate3d(' + (arah * 52) + '%,0,-220px) rotateY(' + (-arah * 48) + 'deg) scale(.88)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 620, delay: 70, easing: 'cubic-bezier(.16,1,.3,1)', fill: 'backwards' });
      baru.querySelector('.no').animate([{ transform: 'scale(0) rotate(-120deg)' }, { transform: 'scale(1.18) rotate(8deg)', offset: .7 }, { transform: 'none' }], { duration: 560, delay: 200, easing: 'ease-out', fill: 'backwards' });
      Array.prototype.forEach.call(baru.querySelectorAll('.opsi li'), function (li, i) {
        li.animate([{ transform: 'translateX(' + (arah * 70) + 'px) scale(.92)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 520, delay: 190 + i * 70, easing: 'cubic-bezier(.175,.885,.32,1.275)', fill: 'backwards' });
      });
    }
    gambarKaki();
  }
  function gambarUlang() { if (document.body.getAttribute('data-fase') === 'ujian') gambar(0); }
  function gambarKaki() {
    var s = soal(), rg = S.r.indexOf(s.id) > -1, isi = 0, ragu = 0;
    $('bKembali').disabled = cur === 0;
    $('bRagu').setAttribute('aria-pressed', rg);
    $('tLanjut').textContent = cur === urut.length - 1 ? 'Kirim' : 'Lanjut';
    Array.prototype.forEach.call($('kisi').children, function (b, i) {
      var q = soal(i), j = !!S.j[q.id], r = S.r.indexOf(q.id) > -1; if (j) isi++; if (r) ragu++;
      b.className = (r ? 'rg' : j ? 'isi' : '') + (i === cur ? ' kini' : '');
      b.setAttribute('aria-label', 'Soal ' + (i + 1) + (r ? ', ragu-ragu' : '') + (j ? ', sudah dijawab' : ', kosong'));
    });
    $('nIsi').textContent = isi; $('nRagu').textContent = ragu; $('nKos').textContent = urut.length - isi;
    $('maju').style.transform = 'scaleX(' + isi / urut.length + ')';
  }
  function ke(i) { if (i < 0 || i >= urut.length || i === cur) return; var a = i > cur ? 1 : -1; cur = i; S.cur = i; persis(); gambar(a); var y = window.scrollY; if (y > 60) window.scrollTo(0, 0); }
  function pilih(h, b) {
    if (!S || S.selesai || sisa() <= 0) return;
    var s = soal(), j = S.j[s.id] || '', on = j.indexOf(h) > -1;
    if (s.p) j = on ? j.replace(h, '') : (j + h).split('').sort().join(''); else j = on ? '' : h;
    if (j) S.j[s.id] = j; else delete S.j[s.id];
    ubah(); getar(12);
    Array.prototype.forEach.call($('panggung').querySelectorAll('.kartu:not(.hantu) .op'), function (x) { var y = j.indexOf(x.dataset.h) > -1; x.classList.toggle('on', y); x.setAttribute('aria-pressed', y); });
    b.classList.remove('letup'); void b.offsetWidth; b.classList.add('letup');
    if (!on) { var r = b.querySelector('.k').getBoundingClientRect(); ledak(r.left + r.width / 2, r.top + r.height / 2, 14, 'bulat'); }
    gambarKaki();
  }
  $('bKembali').addEventListener('click', function () { ke(cur - 1); });
  $('bLanjut').addEventListener('click', function () { if (cur === urut.length - 1) tanyaKirim(); else ke(cur + 1); });
  $('bRagu').addEventListener('click', function () {
    if (sisa() <= 0) return;
    var id = soal().id, i = S.r.indexOf(id); if (i > -1) S.r.splice(i, 1); else S.r.push(id);
    ubah(); getar(12); gambarKaki();
    if (i < 0) { var r = this.getBoundingClientRect(); sembur(16, function () { return { x: r.left + r.width / 2, y: r.top, vx: acak(-4, 4), vy: acak(-7, -2), w: ['#fbbf24', '#f59e0b', '#fde68a'][Math.floor(acak(0, 3))], b: 'bulat' }; }); }
  });
  document.addEventListener('keydown', function (e) {
    if (document.body.getAttribute('data-fase') !== 'ujian' || $('lap').children.length || e.ctrlKey || e.metaKey || e.altKey) return;
    if (e.key === 'ArrowRight') ke(cur + 1); else if (e.key === 'ArrowLeft') ke(cur - 1);
    else if (/^[a-d]$/i.test(e.key)) { var b = $('panggung').querySelector('.kartu:not(.hantu) .op[data-h=' + e.key.toUpperCase() + ']:not(:disabled)'); if (b) b.click(); }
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
  var detakT = null, terkunci = null;
  function sisa() { return S ? S.akhir - detikServer() : 0; }
  function detak() {
    if (!S || S.selesai || document.body.getAttribute('data-fase') !== 'ujian') return;
    var s = sisa(), k = S.buka - detikServer(), tot = Math.max(1, S.akhir - S.buka);
    $('jam').textContent = mmss(s);
    $('cincin').style.strokeDashoffset = 100 - Math.max(0, Math.min(100, s / Math.max(tot, 5400) * 100));
    $('waktu').classList.toggle('genting', s <= 300);
    if (s <= 300 && s > 297) roti('Tinggal 5 menit lagi. Periksa jawaban yang masih kosong.', 4000);
    var kunci = k > 0, bk = $('bKirim');
    if (kunci !== terkunci) {
      bk.classList.toggle('kunci', kunci); bk.classList.toggle('siap', !kunci);
      bk.querySelector('use').setAttribute('href', kunci ? '#i-kunci' : '#i-pesawat');
      if (terkunci === true && !kunci) { roti('Tombol kirim sudah terbuka. Yuk cek sekali lagi sebelum mengirim.', 4500); kelopak(40); getar([30, 60, 30]); }
      terkunci = kunci;
    }
    $('tKirim').textContent = kunci ? 'Kirim terbuka dalam ' + mmss(k) : 'Kirim jawaban';
    var hd = document.querySelector('.hitungan[data-ke]'); if (hd) hd.textContent = mmss(hd.dataset.ke === 'buka' ? k : s);
    if (s <= 0 && !kirimJalan) kirim(true);
    else if (Date.now() - sinkron > 240000 && !simpanJalan) { sinkron = Date.now() - 200000; jadwal(acak(500, 20000)); }   // kabar berkala, menangkap perubahan waktu atau soal dari admin
  }

  /* ---------- kirim ---------- */
  $('bKirim').addEventListener('click', function () { panel(false); tanyaKirim(); });
  function tanyaKirim() {
    var kos = [], isi = 0, setengah = 0;
    urut.forEach(function (_, i) { var q = soal(i), j = S.j[q.id]; if (j) { isi++; if (q.p && j.length < 2) setengah++; } else kos.push(i); });
    var kunci = S.buka > detikServer();
    var L = pop('<svg class="kep-aul" ' + WAJAH + '<h2>' + (kunci ? 'Masih ada waktu, lho!' : sisa() > 60 ? 'Masih ada waktu, lho!' : 'Kirim sekarang?') + '</h2><p>Yuk, cek jawaban kamu kembali!' + (kunci ? ' Jawaban baru bisa dikirim dalam' : ' Setelah dikirim, jawaban tidak bisa diubah. Sisa waktumu') + '</p><div class="hitungan" data-ke="' + (kunci ? 'buka' : 'akhir') + '">' + mmss(kunci ? S.buka - detikServer() : sisa()) + '</div><div class="ringkas"><div><b>' + isi + '</b><span>dijawab</span></div><div><b>' + S.r.length + '</b><span>ragu</span></div><div><b>' + kos.length + '</b><span>kosong</span></div></div>' +
      (setengah ? '<p>' + setengah + ' soal kompleks baru kamu isi satu pilihan.</p>' : '') +
      '<div class="tmb"><button type="button" class="btn' + (kunci ? '' : ' lembut') + '" data-a="cek">Cek jawaban lagi</button>' + (kunci ? '' : '<button type="button" class="btn" data-a="ya">' + ic('pesawat') + '<span>Kirim sekarang</span></button>') + '</div>', { tutup: true });
    L.querySelector('[data-a=cek]').addEventListener('click', function () {
      tutup(L);
      var t = kos.length ? kos[0] : urut.findIndex(function (_, i) { return S.r.indexOf(soal(i).id) > -1; });
      if (t > -1 && t !== cur) ke(t); else panel(true);
    });
    var y = L.querySelector('[data-a=ya]'); if (y) y.addEventListener('click', function () { y.disabled = true; tutup(L); kirim(false); });
  }
  function kirim(otomatis) {
    if (kirimJalan || !S || S.selesai) return;
    kirimJalan = true; clearTimeout(simpanT); simpanT = null; panel(false); $('lap').innerHTML = '';
    var L = lapis('<div class="terbang"><div class="pswt">' + ic('pesawat') + '</div><h2>' + (otomatis ? 'Waktu habis' : 'Mengirim jawaban') + '</h2><p>Jawabanmu aman. Jangan tutup halaman ini dulu.</p></div>');
    var ket = L.querySelector('p');
    // saat waktu habis semua siswa mengirim bersamaan, jadi tiap perangkat menunggu acak 0-8 detik
    tunda(otomatis ? acak(0, 8000) : 250).then(function () {
      return apiUlang('kirim', paket, 0, function (n) { ket.textContent = n < 3 ? 'Sedang antre, sebentar lagi sampai.' : 'Koneksi belum stabil. Jawabanmu tersimpan di perangkat ini dan terus dicoba kirim. Dekati sumber sinyal ya.'; });
    }).then(function (j) {
      if (!j.ok) {
        kirimJalan = false; tutup(L);
        if (tolakSesi(j.kode)) return;
        if (j.kode === 'belum') { S.off = j.now * 1000 - Date.now(); S.buka = j.buka; S.akhir = j.akhir; persis(); terkunci = null; detak(); roti('Tombol kirim belum terbuka. Yuk cek jawaban dulu.'); }
        return;
      }
      S.selesai = j.selesai; S.bukti = j.bukti; S.nilai = j.nilai; S.kotor = false; persis();
      L.firstChild.classList.add('lepas'); getar([40, 60, 120]);
      return tunda(tenang ? 0 : 750).then(function () { tutup(L); layarSelesai(); });
    }).catch(function () { kirimJalan = false; tutup(L); roti('Pengiriman gagal. Jawabanmu tetap aman, coba kirim lagi.', 5000); });
  }
  function layarSelesai() {
    kirimJalan = false; tutupSemua();
    $('akNama').textContent = S.nama; $('akBukti').textContent = S.bukti || '-';
    var t = new Date(S.selesai * 1000); $('akJam').textContent = 'Terkirim pukul ' + ('0' + t.getHours()).slice(-2) + '.' + ('0' + t.getMinutes()).slice(-2) + ' · ' + S.kelas + ' absen ' + S.absen;
    var ada = S.nilai !== undefined && S.nilai !== null; $('akNilai').hidden = !ada; if (ada) $('akNilai').querySelector('b').textContent = S.nilai;
    fase('selesai'); setTimeout(konfeti, 900);
  }
  $('bKeluar').addEventListener('click', function () {
    var L = pop('<h2>Keluar dari halaman ini?</h2><p>Jawabanmu sudah tersimpan di server. Catat kode bukti <b>' + esc(S.bukti) + '</b> bila perlu.</p><div class="tmb"><button type="button" class="btn lembut" data-a="t">Tetap di sini</button><button type="button" class="btn" data-a="y">Keluar</button></div>', { tutup: true });
    L.querySelector('[data-a=t]').addEventListener('click', function () { tutup(L); });
    L.querySelector('[data-a=y]').addEventListener('click', function () { buang(KUNCI); buang(KUNCI_D); buang(KUNCI_Q); location.reload(); });
  });

  /* ---------- Kekuatan (power-up) ---------- */
  var JENIS = [
    { k: 'lima', n: '50 : 50', t: 'Dua jawaban salah disingkirkan', i: 'belah' },
    { k: 'tanya', n: 'Tanya Pak Aul', t: 'Petunjuk berpikir dari Pak Aul', i: 'lampu' },
    { k: 'salah', n: 'Temukan jawaban salah', t: 'Satu jawaban salah ditandai', i: 'kaca' }
  ];
  function nPower(anim) {   // semua Kekuatan habis: tombol pergi dengan animasi
    var n = 3 - Object.keys(S.pu).length, f = $('bPower'); $('nPower').textContent = n;
    if (n > 0) { f.hidden = false; f.classList.remove('pergi'); return; }
    if (f.hidden || f.classList.contains('pergi')) return;
    if (!anim || tenang) { f.hidden = true; return; }
    f.classList.add('pergi'); getar([20, 40, 80]);
    var r = f.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height / 2;
    setTimeout(function () { ledak(x, y, 60, 'bulat'); ledak(x, y, 30, 'serpih'); }, 700);
    setTimeout(function () { f.hidden = true; f.classList.remove('pergi'); roti('Semua Kekuatan sudah kamu pakai. Sekarang andalkan kemampuanmu sendiri, semangat!', 4000); }, 1250);
  }
  function noSoal(id) { for (var i = 0; i < urut.length; i++) if (soal(i).id === id) return i + 1; return '-'; }
  var sibuk = false;
  $('bPower').addEventListener('click', function () {
    if (sibuk || sisa() <= 0) return;
    var r = this.getBoundingClientRect(); ledak(r.left + r.width / 2, r.top + r.height / 2, 34, 'bulat'); getar(20);
    var s = soal();
    function alasan(k) {
      if (S.pu[k]) return 'Sudah dipakai di soal ' + noSoal(S.pu[k].s);
      if (k === 'lima' && s.p) return 'Hanya untuk soal dengan satu jawaban';
      var l = k === 'lima' ? 'salah' : k === 'salah' ? 'lima' : ''; if (l && S.pu[l] && S.pu[l].s === s.id) return 'Tidak bisa digabung di soal yang sama';
      return '';
    }
    var L = lapis('<div class="pu"><div class="pu-kep"><div><h2>Kekuatan</h2><small>Dipakai untuk soal nomor ' + (cur + 1) + '. Masing-masing hanya sekali.</small></div><button type="button" class="bulat kecil" aria-label="Tutup">' + ic('silang') + '</button></div><div class="pu-daftar">' + JENIS.map(function (p, i) {
      var a = alasan(p.k); return '<button type="button" class="pk" style="--n:' + i + '" data-k="' + p.k + '"' + (a ? ' disabled' : '') + '><span class="w">' + (p.k === 'tanya' ? '<svg class="wajah" ' + WAJAH : ic(p.i)) + '</span><span><b>' + p.n + '</b><span class="k">' + (a || p.t) + '</span></span><span class="sisa">' + (S.pu[p.k] ? '0x' : '1x') + '</span></button>';
    }).join('') + '</div></div>', 'bawah', { tutup: true });
    L.bolehEsc = true;
    L.querySelector('.bulat').addEventListener('click', function () { tutup(L); });
    Array.prototype.forEach.call(L.querySelectorAll('.pk'), function (b) {
      var yakin = false;
      b.addEventListener('click', function () {
        if (sibuk) return;
        if (!yakin) { yakin = true; b.querySelector('.k').textContent = 'Tekan sekali lagi untuk memakai di soal ' + (cur + 1); b.querySelector('.sisa').textContent = 'Pakai'; getar(15); setTimeout(function () { if (yakin && !sibuk && b.isConnected) { yakin = false; b.querySelector('.k').textContent = JENIS[b.style.getPropertyValue('--n')].t; b.querySelector('.sisa').textContent = '1x'; } }, 4000); return; }
        pakai(b.dataset.k, s, b, L);
      });
    });
  });
  function pakai(k, s, b, L) {
    sibuk = true; b.classList.add('isi-daya'); b.querySelector('.k').textContent = 'Mengisi daya';
    Promise.all([apiUlang('pu', { id: S.id, d: S.d, p: k, s: s.id }, 5), tunda(tenang ? 0 : 750)]).then(function (a) {
      var j = a[0]; tutup(L);
      if (!j.ok) {
        sibuk = false; if (tolakSesi(j.kode)) return;
        roti({ pgk: '50 : 50 hanya untuk soal dengan satu jawaban.', dobel: 'Tidak bisa digabung dengan Kekuatan lain di soal ini.', habis: 'Waktu ujian sudah habis.', tanpa_hint: 'Soal ini belum punya petunjuk.' }[j.kode] || 'Kekuatan belum bisa dipakai.'); return;
      }
      S.pu = j.pu; persis(); $('nPower').textContent = 3 - Object.keys(S.pu).length;
      var p = S.pu[k];
      if (!p || p.s !== s.id) { sibuk = false; gambarUlang(); nPower(true); return; }
      var i = noSoal(s.id) - 1; if (i !== cur) { cur = i; gambar(0); }
      return tunda(tenang ? 0 : 250).then(function () { return k === 'lima' ? aksiLima(p) : k === 'salah' ? aksiSalah(p) : bicara(p.h); }).then(function () {
        sibuk = false; bersihkan(s); gambarUlang(); setTimeout(function () { nPower(true); }, 500);
      });
    }).catch(function () { sibuk = false; tutup(L); roti('Koneksi terputus. Kekuatan belum terpakai, coba lagi sebentar.', 4000); });
  }
  function bersihkan(s) {   // jawaban yang telanjur dipilih tapi disingkirkan power-up
    var g = gugur(s), j = S.j[s.id] || '', n = j.split('').filter(function (x) { return !g[x]; }).join('');
    if (n !== j) { if (n) S.j[s.id] = n; else delete S.j[s.id]; ubah(); }
  }
  function tombol(h) { return $('panggung').querySelector('.kartu:not(.hantu) .op[data-h=' + h + ']'); }
  function tengahkan() { var o = $('panggung').querySelector('.kartu:not(.hantu) .opsi'); if (o && o.scrollIntoView) { try { o.scrollIntoView({ block: 'center', behavior: tenang ? 'auto' : 'smooth' }); } catch (e) { o.scrollIntoView(); } } return tunda(tenang ? 0 : 420); }
  function aksiLima(p) {
    return tengahkan().then(function () {
      if (tenang) return;
      var A = el('div', 'aksi gelap', '<div class="blitz"></div><svg class="kilat" viewBox="0 0 240 800" preserveAspectRatio="none"><path d="M130 0L88 190l60 30-70 180 66 24-84 180 54 20-40 176"/><path d="M148 220l70 90-26 60M78 400l-60 60 20 70" stroke-width="3"/></svg><div class="bom">50:50</div>');
      document.body.appendChild(A); getar([40, 50, 120]);
      $('panggung').classList.add('guncang'); ledak(innerWidth / 2, innerHeight / 2, 70, 'bulat');
      return tunda(1150).then(function () { A.remove(); $('panggung').classList.remove('guncang'); });
    }).then(function () {
      return p.x.reduce(function (c, h) {
        return c.then(function () { var b = tombol(h); if (!b) return; b.classList.remove('on'); b.classList.add('pecah'); serpih(b.getBoundingClientRect()); getar(70); return tunda(tenang ? 0 : 520).then(function () { b.classList.add('gugur'); }); });
      }, Promise.resolve());
    });
  }
  function aksiSalah(p) {
    return tengahkan().then(function () {
      var b = tombol(p.x[0]); if (!b || tenang) return;
      var ops = Array.prototype.slice.call($('panggung').querySelectorAll('.kartu:not(.hantu) .op')), lens = el('div', 'lensa', '<i></i>');
      document.body.appendChild(lens);
      function pos(x) { var r = x.getBoundingClientRect(); lens.style.transform = 'translate(' + (r.left + r.width * acak(.35, .65)) + 'px,' + (r.top + r.height / 2) + 'px)'; }
      pos(ops[0]); var jalur = ops.concat(ops.slice().reverse()).concat([b]);
      return jalur.reduce(function (c, o) { return c.then(function () { pos(o); getar(8); return tunda(330); }); }, tunda(150)).then(function () { return tunda(250); }).then(function () {
        lens.remove(); var c = el('span', 'cap jatuh', 'SALAH'); b.classList.remove('on'); b.classList.add('gugur', 'dicap'); b.appendChild(c); getar([30, 30, 130]);
        var r = b.getBoundingClientRect(); ledak(r.right - 50, r.top + r.height / 2, 40, 'serpih'); $('panggung').classList.add('guncang');
        return tunda(750).then(function () { $('panggung').classList.remove('guncang'); });
      });
    });
  }
  function bicara(t) {
    return new Promise(function (ok) {
      var L = el('div', 'tanya', '<div class="gelembung" role="dialog" aria-modal="true"><b>Pak Aul</b><p></p><button type="button" class="btn blok">Siap, paham Pak!</button></div><svg class="tokoh" ' + 'viewBox="20 20 280 320" aria-hidden="true"><use href="#aul-badan" width="320" height="340"/><g class="hormat"><use href="#aul-lengan" width="320" height="340"/></g></svg>');
      $('lap').appendChild(L); var p = L.querySelector('p'), i = 0, huruf = Array.from(t), tm;
      if (tenang) p.textContent = t;
      else { setTimeout(function () { tm = setInterval(function () { i += 1; p.textContent = huruf.slice(0, i).join(''); if (i >= huruf.length) clearInterval(tm); }, 20); }, 850); }
      p.addEventListener('click', function () { clearInterval(tm); i = huruf.length; p.textContent = t; });
      L.querySelector('button').addEventListener('click', function () { clearInterval(tm); L.classList.add('pergi'); setTimeout(function () { L.remove(); ok(); }, 280); });
    });
  }

  /* ---------- mulai ---------- */
  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
  if (S && S.id) {
    if (S.selesai) layarSelesai();
    else muatSoal(S.soal).then(masukUjian, function () { fase('masuk'); roti('Koneksi belum tersambung. Muat ulang halaman, jawabanmu tetap aman.', 6000); });
  } else { fase('masuk'); setTimeout(function () { kelopak(22); }, 600); }
})();
