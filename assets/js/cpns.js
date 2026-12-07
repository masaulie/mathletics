(function () {
  'use strict';
  var K = ['A', 'B', 'C', 'D', 'E'];
  function $(id) { return document.getElementById(id); }
  function math(el) { if (window.ML && window.ML.math) window.ML.math(el); }
  function post(url, data) {
    var fd = new FormData();
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(url, { method: 'POST', body: fd, headers: { 'X-CSRF': (window.ML || {}).csrf || '' }, credentials: 'same-origin', keepalive: true });
  }
  /* kelas tombol opsi setelah dijawab */
  function tandai(ul, s, pilih) {
    ul.querySelectorAll('button').forEach(function (b) {
      var k = b.getAttribute('data-k');
      b.disabled = true;
      if (k === s.benar) b.classList.add('benar');
      else if (k === pilih) b.classList.add('salah');
      if (k === pilih) b.classList.add('dipilih');
      if (s.skor) {
        var em = b.querySelector('.sk') || document.createElement('em');
        em.className = 'sk'; em.textContent = s.skor[k];
        b.appendChild(em);
      }
    });
  }
  function nilaiOf(s, p) { return s.skor ? s.skor[p] : (p === s.benar ? 1 : 0); }

  document.addEventListener('DOMContentLoaded', function () {
    /* ---------- contoh soal di halaman materi ---------- */
    document.querySelectorAll('.soalcard.live').forEach(function (c) {
      var s; try { s = JSON.parse(c.getAttribute('data-soal')); } catch (e) { return; }
      var ul = c.querySelector('.opsi'), bh = c.querySelector('.bahas'), done = false;
      ul.querySelectorAll('button').forEach(function (b) {
        b.addEventListener('click', function () {
          if (done) return; done = true;
          tandai(ul, s, b.getAttribute('data-k'));
          bh.style.display = 'block'; math(bh);
        });
      });
    });

    /* ---------- latihan per bab ---------- */
    /* ---------- latihan mode fokus: pilih, periksa, lanjut ---------- */
    var ld = $('lsData');
    if (ld) (function () {
      var D = JSON.parse(ld.textContent), S = D.soal, tkp = D.sub === 'TKP';
      if (!S.length) return;
      var pos = 0, pilih = null, fase = 'pilih', benar = 0, total = 0, dijawab = 0, runtun = 0, salah = 0, t0 = Date.now();
      var bawah = $('lsBawah'), btn = $('lsPeriksa'), lewati = $('lsLewati'), bar = $('lsBar');
      function render() {
        var s = S[pos]; pilih = null; fase = 'pilih';
        $('lsTeks').innerHTML = s.teks;
        var ul = $('lsOpsi'); ul.innerHTML = '';
        K.forEach(function (k, i) {
          var li = document.createElement('li'), b = document.createElement('button');
          b.type = 'button'; b.setAttribute('data-k', k);
          b.innerHTML = '<span class="k">' + (i + 1) + '</span><span class="ot">' + s.opsi[k] + '</span>';
          if (/^<img/.test(s.opsi[k])) b.classList.add('opimg');
          b.addEventListener('click', function () { pilihOpsi(k); });
          li.appendChild(b); ul.appendChild(li);
        });
        bawah.className = 'ls-bawah'; btn.textContent = 'Periksa'; btn.disabled = true; lewati.hidden = false;
        $('lsSoal').classList.remove('masuk'); void $('lsSoal').offsetWidth; $('lsSoal').classList.add('masuk');
        math($('lsSoal'));
      }
      function pilihOpsi(k) {
        if (fase !== 'pilih') return;
        pilih = k; btn.disabled = false;
        $('lsOpsi').querySelectorAll('button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-k') === k); });
      }
      function periksa() {
        var s = S[pos], n = nilaiOf(s, pilih), ok = tkp ? n >= 4 : n === 1;
        fase = 'cek'; dijawab++; total += n; if (!tkp && n) benar++;
        tandai($('lsOpsi'), s, pilih);
        if (ok) runtun++; else { runtun = 0; salah++; }
        var rt = $('lsRuntun');
        if (runtun >= 2) { rt.textContent = runtun + ' beruntun'; rt.classList.remove('pop'); void rt.offsetWidth; rt.classList.add('pop'); } else rt.textContent = '';
        bawah.className = 'ls-bawah ' + (ok ? 'benar' : (tkp && n === 3 ? 'cukup' : 'salah'));
        $('lsUmpanJudul').textContent = tkp ? (n === 5 ? 'Sangat ideal! Skor 5' : 'Skor ' + n + ' dari 5') : (ok ? pujian() : 'Kurang tepat. Jawaban: ' + s.benar);
        $('lsBahas').innerHTML = s.bahas || '';
        math($('lsBahas'));
        btn.textContent = pos >= S.length - 1 ? 'Selesai' : 'Lanjut'; lewati.hidden = true;
        majuBar(pos + 1);
        post(D.url, { soal: s.id, pilihan: pilih }).catch(function () { $('lsUmpanJudul').textContent += ' (belum tersimpan, cek koneksi)'; });
      }
      function pujian() { var p = ['Benar! Mantap.', 'Tepat sekali!', 'Keren, benar!', 'Betul!', 'Hebat, lanjut!']; return p[Math.floor(Math.random() * p.length)]; }
      function majuBar(n) { bar.querySelector('i').style.width = (n / S.length * 100) + '%'; bar.setAttribute('aria-valuenow', n); }
      function lanjut() { if (pos >= S.length - 1) return selesai(); pos++; render(); window.scrollTo({ top: 0, behavior: 'smooth' }); }
      function selesai() {
        $('lsSoal').hidden = true; bawah.hidden = true;
        var ak = dijawab ? Math.round((tkp ? total / (dijawab * 5) : benar / dijawab) * 100) : 0;
        var dt = Math.round((Date.now() - t0) / 1000);
        $('lsAkurasi').textContent = ak + '%';
        $('lsBenar').textContent = tkp ? (dijawab ? (total / dijawab).toFixed(1).replace('.', ',') : '0') : benar + '/' + dijawab;
        $('lsWaktu').textContent = Math.floor(dt / 60) + ':' + String(dt % 60).padStart(2, '0');
        $('lsJudulAkhir').textContent = ak >= 90 ? 'Sempurna!' : (ak >= 70 ? 'Langkah selesai!' : 'Selesai, terus berlatih!');
        $('lsKetAkhir').textContent = ak >= 70 ? 'Satu langkah lagi tuntas di jalur belajarmu.' : 'Langkahnya tetap tercatat. Ulangi soal yang salah supaya makin mantap.';
        if (salah && !tkp || (tkp && ak < 80)) $('lsUlang').hidden = false;
        $('lsAkhir').hidden = false; $('lsAkhir').classList.add('masuk');
        majuBar(S.length);
      }
      btn.addEventListener('click', function () { if (fase === 'pilih' && pilih) periksa(); else if (fase === 'cek') lanjut(); });
      lewati.addEventListener('click', function () { if (fase !== 'pilih') return; S.push(S.splice(pos, 1)[0]); render(); });
      document.addEventListener('keydown', function (e) {
        if (e.metaKey || e.ctrlKey || e.altKey || $('lsSoal').hidden) return;
        var i = ['1', '2', '3', '4', '5'].indexOf(e.key), j = K.indexOf(e.key.toUpperCase());
        if (i > -1) pilihOpsi(K[i]); else if (j > -1) pilihOpsi(K[j]);
        else if (e.key === 'Enter') { e.preventDefault(); btn.click(); }
      });
      render();
    })();

    /* ---------- jalur belajar di dasbor ---------- */
    var jl = document.querySelector('.jl-main');
    if (jl) (function () {
      var tabs = [].slice.call(jl.querySelectorAll('.jl-tab')), subs = [].slice.call(jl.querySelectorAll('.jl-sub'));
      function pilihSub(k) {
        tabs.forEach(function (t) { var on = t.getAttribute('data-sub') === k; t.classList.toggle('on', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
        subs.forEach(function (s) { s.hidden = s.getAttribute('data-sub') !== k; });
      }
      tabs.forEach(function (t) { t.addEventListener('click', function () { tutup(); pilihSub(t.getAttribute('data-sub')); }); });
      var buka = null;
      function tutup() { if (!buka) return; buka.querySelector('.jl-pop').hidden = true; buka.querySelector('.jl-btn').setAttribute('aria-expanded', 'false'); buka.classList.remove('buka'); buka = null; }
      jl.querySelectorAll('.jl-node').forEach(function (n) {
        n.querySelector('.jl-btn').addEventListener('click', function (e) {
          e.stopPropagation();
          var sama = buka === n; tutup(); if (sama) return;
          n.querySelector('.jl-pop').hidden = false; n.querySelector('.jl-btn').setAttribute('aria-expanded', 'true'); n.classList.add('buka'); buka = n;
        });
      });
      document.addEventListener('click', function (e) { if (buka && !buka.contains(e.target)) tutup(); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); });
      // arahkan ke langkah tertentu (#b3-s2) atau ke langkah aktif
      var target = location.hash && document.getElementById(location.hash.slice(1));
      if (!target || !target.classList.contains('jl-node')) target = jl.querySelector('.jl-sub:not([hidden]) .st-aktif');
      if (target) {
        var sub = target.closest('.jl-sub'); if (sub) pilihSub(sub.getAttribute('data-sub'));
        if (location.hash) target.classList.add('sorot');
        setTimeout(function () { target.scrollIntoView({ block: 'center', behavior: location.hash ? 'smooth' : 'auto' }); if (!location.hash) window.scrollTo(0, 0); }, 120);
      }
    })();

    /* ---------- bab dibaca sampai akhir: tandai langkah "Baca materi" selesai ---------- */
    var akhirBab = document.querySelector('[data-baca]');
    if (akhirBab && 'IntersectionObserver' in window) {
      var tercatat = false, mulaiBaca = Date.now();
      var catat = function () {
        if (tercatat) return; tercatat = true;
        post(akhirBab.getAttribute('data-baca-url'), { bab: akhirBab.getAttribute('data-baca') }).then(function (r) {
          if (r.ok) document.querySelectorAll('[data-langkah-baca]').forEach(function (x) { x.classList.add('st-selesai'); x.classList.remove('st-aktif'); });
        }).catch(function () { tercatat = false; });
      };
      new IntersectionObserver(function (es) { if (es[0].isIntersecting && Date.now() - mulaiBaca > 15000) catat(); }).observe(akhirBab);
      document.querySelectorAll('[data-selesai-baca]').forEach(function (a) { a.addEventListener('click', catat); });
    }

    /* ---------- catat waktu belajar aktif (tiap 30 detik saat tab terbuka dan dipakai) ---------- */
    var detakUrl = document.body.getAttribute('data-detak');
    if (detakUrl) {
      var aktifTerakhir = Date.now();
      ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach(function (ev) { window.addEventListener(ev, function () { aktifTerakhir = Date.now(); }, { passive: true }); });
      setInterval(function () {
        if (document.hidden || Date.now() - aktifTerakhir > 120000) return;
        post(detakUrl, {}).catch(function () { });
      }, 30000);
    }

    /* ---------- tryout simulasi CAT ---------- */
    var cd = $('catData');
    if (cd) (function () {
      var d = JSON.parse(cd.textContent), S = d.soal, A = d.jawab || {}, cur = 0;
      var end = Date.now() + d.sisa * 1000, dirty = {}, sending = false, submitted = false, LS = 'cat_' + d.token;
      try {
        var loc = JSON.parse(localStorage.getItem(LS) || '{}');
        Object.keys(loc).forEach(function (k) { if ((!A[k] || !A[k].p) && loc[k] && loc[k].p) { A[k] = loc[k]; dirty[k] = true; } });
      } catch (e) { }
      function store() { try { localStorage.setItem(LS, JSON.stringify(A)); } catch (e) { } }
      function say(t) { $('saved').textContent = t; }
      function flush() {
        if (sending) return Promise.resolve();
        var ids = Object.keys(dirty); if (!ids.length) return Promise.resolve();
        sending = true; say('Menyimpan...');
        return Promise.all(ids.map(function (id) {
          var a = A[id] || { p: '', r: 0 };
          return post(d.simpan, { soal: id, pilihan: a.p || '', ragu: a.r ? '1' : '0' }).then(function (r) {
            if (r.status === 409) { kumpul(); return; }
            if (r.ok) delete dirty[id];
          });
        })).then(function () { sending = false; say(Object.keys(dirty).length ? 'Belum tersimpan, mencoba lagi...' : 'Semua jawaban tersimpan'); })
          .catch(function () { sending = false; say('Koneksi putus. Jawabanmu aman di perangkat dan dikirim ulang otomatis.'); });
      }
      setInterval(flush, 4000);
      function mark(id, patch) {
        var a = A[id] || { p: '', r: 0 };
        if ('p' in patch) a.p = patch.p; if ('r' in patch) a.r = patch.r;
        A[id] = a; dirty[id] = true; store(); paint(); flush();
      }
      /* panel nomor dikelompokkan per subtes */
      function buatPeta(box) {
        box.innerHTML = '';
        var grup = {};
        S.forEach(function (s, i) { (grup[s.sub] = grup[s.sub] || []).push(i); });
        Object.keys(grup).forEach(function (g) {
          var h = document.createElement('div'); h.className = 'peta-h'; h.textContent = g + ' · ' + grup[g].length + ' soal'; box.appendChild(h);
          var p = document.createElement('div'); p.className = 'peta';
          grup[g].forEach(function (i) {
            var b = document.createElement('button'); b.type = 'button'; b.textContent = i + 1; b.setAttribute('data-i', i);
            b.addEventListener('click', function () { go(i); var dl = $('petaDlg'); if (dl.open) dl.close(); });
            p.appendChild(b);
          });
          box.appendChild(p);
        });
      }
      buatPeta($('petaWrap')); buatPeta($('petaMob'));
      function paint() {
        document.querySelectorAll('.peta button[data-i]').forEach(function (b) {
          var i = +b.getAttribute('data-i'), a = A[S[i].id];
          b.className = (a && a.r ? 'rg' : (a && a.p ? 'dij' : '')) + (i === cur ? ' cur' : '');
        });
        var n = S.filter(function (s) { return A[s.id] && A[s.id].p; }).length;
        $('catSub').textContent = n + ' dari ' + S.length + ' dijawab';
      }
      function render() {
        var s = S[cur], a = A[s.id] || { p: '', r: 0 };
        $('qno').textContent = 'Soal ' + (cur + 1) + ' dari ' + S.length;
        $('qsub').textContent = s.sub;
        $('qtext').innerHTML = s.teks;
        var ul = $('opsi'); ul.innerHTML = '';
        K.forEach(function (k) {
          var li = document.createElement('li'), b = document.createElement('button');
          b.type = 'button'; if (a.p === k) b.className = 'on';
          if (/^<img/.test(s.opsi[k])) b.classList.add('opimg');
          b.innerHTML = '<span class="k">' + k + '</span><span class="ot">' + s.opsi[k] + '</span>';
          b.addEventListener('click', function () { mark(s.id, { p: a.p === k ? '' : k }); render(); });
          li.appendChild(b); ul.appendChild(li);
        });
        $('ragu').checked = !!a.r;
        $('prev').disabled = cur === 0;
        $('next').disabled = cur === S.length - 1;
        paint(); math($('qbox'));
      }
      function go(i) { cur = Math.max(0, Math.min(S.length - 1, i)); render(); window.scrollTo(0, 0); }
      $('ragu').addEventListener('change', function () { mark(S[cur].id, { r: this.checked ? 1 : 0 }); });
      $('prev').addEventListener('click', function () { go(cur - 1); });
      $('next').addEventListener('click', function () { go(cur + 1); });
      $('peta-b').addEventListener('click', function () { $('petaDlg').showModal(); });
      $('petaTutup').addEventListener('click', function () { $('petaDlg').close(); });
      function kumpul() {
        if (submitted) return; submitted = true;
        try { localStorage.removeItem(LS); } catch (e) { }
        flush().then(function () { $('kumpulForm').submit(); });
        setTimeout(function () { $('kumpulForm').submit(); }, 2500);
      }
      var dlg = $('kdlg');
      function tanya() {
        var kosong = 0, ragu = 0;
        S.forEach(function (s) { var a = A[s.id]; if (!a || !a.p) kosong++; if (a && a.r) ragu++; });
        $('kinfo').textContent = (kosong ? kosong + ' soal belum dijawab (nilainya 0, tidak ada pengurangan, jadi lebih baik diisi)' : 'Semua soal sudah dijawab') + (ragu ? ' dan ' + ragu + ' masih ditandai ragu-ragu' : '') + '. Setelah dikumpulkan, jawaban tidak bisa diubah.';
        dlg.showModal();
      }
      $('selesai').addEventListener('click', tanya); $('selesai2').addEventListener('click', tanya);
      $('kbatal').addEventListener('click', function () { dlg.close(); });
      $('kyakin').addEventListener('click', kumpul);
      var timer = $('timer');
      function tick() {
        var left = Math.max(0, Math.round((end - Date.now()) / 1000));
        var h = Math.floor(left / 3600), m = Math.floor((left % 3600) / 60), sd = left % 60;
        timer.textContent = (h ? h + ':' + String(m).padStart(2, '0') : String(m).padStart(2, '0')) + ':' + String(sd).padStart(2, '0');
        timer.classList.toggle('low', left <= 300);
        if (left === 0) kumpul();
      }
      setInterval(tick, 1000); tick();
      window.addEventListener('beforeunload', function (e) { if (!submitted && Object.keys(dirty).length) { e.preventDefault(); e.returnValue = ''; } });
      document.addEventListener('keydown', function (e) {
        if (e.target.tagName === 'INPUT' || e.metaKey || e.ctrlKey || e.altKey || dlg.open) return;
        var k = e.key.toUpperCase();
        if (K.indexOf(k) > -1) { mark(S[cur].id, { p: k }); render(); }
        else if (e.key === 'ArrowRight') go(cur + 1);
        else if (e.key === 'ArrowLeft') go(cur - 1);
      });
      if (Object.keys(dirty).length) flush();
      render();
    })();

    /* ---------- saringan pembahasan hasil tryout ---------- */
    var rl = $('reviewList');
    if (rl) {
      var bt = document.querySelectorAll('[data-rf]');
      bt.forEach(function (b) {
        b.addEventListener('click', function () {
          var f = b.getAttribute('data-rf');
          bt.forEach(function (x) { x.classList.toggle('on', x === b); });
          rl.querySelectorAll('.rv').forEach(function (r) {
            var show = f === 'semua' || (f === 'salah' && r.classList.contains('salah')) || (f === 'kosong' && r.classList.contains('kosong')) || r.getAttribute('data-sub') === f;
            r.hidden = !show;
          });
        });
      });
      rl.querySelectorAll('.rv').forEach(function (r) { r.addEventListener('toggle', function () { if (r.open) math(r); }); });
    }
  });
  /* ---------- beranda CPNS: carousel paket + animasi muncul ---------- */
  document.addEventListener('DOMContentLoaded', function () {
    /* harga turun dari harga normal ke harga paket */
    function angka(t) { return parseInt(String(t).replace(/\D/g, ''), 10) || 0; }
    function rupiah(n) { return 'Rp' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
    function hitungHarga(k) {
      var b = k.querySelector('.pk-harga b'), s = k.querySelector('.pk-coret:not(.kosong) s');
      if (!b || !s) return;
      var akhir = angka(b.textContent), awal = angka(s.textContent), teks = b.textContent;
      if (!akhir || awal <= akhir) return;
      var tunda = parseFloat(getComputedStyle(k).getPropertyValue('--d')) * 1000 || 0, mulai = null, lama = 1100;
      b.textContent = rupiah(awal);
      setTimeout(function () {
        b.classList.add('hitung');
        requestAnimationFrame(function langkah(t) {
          if (mulai === null) mulai = t;
          var x = Math.min(1, (t - mulai) / lama), e = 1 - Math.pow(1 - x, 3);
          b.textContent = rupiah(Math.round((awal - (awal - akhir) * e) / 1000) * 1000);
          if (x < 1) requestAnimationFrame(langkah);
          else { b.textContent = teks; setTimeout(function () { b.classList.remove('hitung'); }, 500); }
        });
      }, tunda + 450);
    }

    if (!('IntersectionObserver' in window) || !document.querySelector('.pk-grid')) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var target = document.querySelectorAll('.pk-kartu, .alurbelajar li, .cp-split, .pk-tabel-wrap, .soalcard, .calc, .skdcard, .peta-kol, .alur li, .faq details, .cp-wait, .sec-head');
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('tampak'); io.unobserve(e.target); if (e.target.classList.contains('pk-kartu')) hitungHarga(e.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    target.forEach(function (el) {
      var sib = [].slice.call(el.parentElement.children).filter(function (x) { return x.tagName === el.tagName; });
      el.style.setProperty('--d', Math.min(sib.indexOf(el), 5) * 0.08 + 's');
      el.classList.add('muncul');
      io.observe(el);
    });
    document.documentElement.classList.add('js-anim');
  });
})();
