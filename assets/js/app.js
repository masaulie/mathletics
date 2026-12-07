(function () {
  'use strict';
  var ML = window.ML || (window.ML = {});

  function math(el) {
    if (window.renderMathInElement) {
      try {
        window.renderMathInElement(el || document.body, {
          delimiters: [{ left: '$$', right: '$$', display: true }, { left: '$', right: '$', display: false }],
          throwOnError: false
        });
      } catch (e) { /* abaikan */ }
    }
  }
  ML.math = math;

  function ls(k, v) {
    try {
      if (v === undefined) return window.localStorage.getItem(k);
      window.localStorage.setItem(k, v);
    } catch (e) { return null; }
  }
  function $(id) { return document.getElementById(id); }

  /* simbol matematika melayang di latar */
  function floatMath(box, n, white) {
    if (!box || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var sym = ['+', '-', '×', '÷', '=', '∑', '∫', 'π', '√', '∞', 'x²', 'α', 'β', '∂', '≈'];
    var frag = document.createDocumentFragment();
    for (var i = 0; i < n; i++) {
      var el = document.createElement('div');
      el.className = 'math-item';
      el.textContent = sym[Math.floor(Math.random() * sym.length)];
      el.style.left = Math.random() * 100 + '%';
      el.style.fontSize = (Math.random() * 2 + 1.2) + 'rem';
      el.style.animationDuration = (Math.random() * 14 + 14) + 's';
      el.style.animationDelay = '-' + Math.random() * 20 + 's';
      frag.appendChild(el);
    }
    box.appendChild(frag);
  }

  document.addEventListener('DOMContentLoaded', function () {
    math(document.body);
    if (!document.querySelector('.login') && !document.body.classList.contains('pub')) floatMath($('mathCanvas'), 14);

    /* konfirmasi sebelum kirim form berbahaya */
    document.addEventListener('submit', function (e) {
      var t = e.target.getAttribute && e.target.getAttribute('data-confirm');
      if (t && !window.confirm(t)) e.preventDefault();
    });

    /* sidebar: ciutkan, laci, dropdown akun */
    var sb = $('sidebar'), tg = $('sbToggle');
    if (sb && ls('mj_sb') === '1' && window.innerWidth >= 900) sb.classList.add('collapsed');
    if (tg) tg.addEventListener('click', function () {
      if (window.innerWidth < 900) { sb.classList.remove('open'); var sc = $('scrim'); if (sc) sc.classList.remove('show'); return; }
      sb.classList.toggle('collapsed');
      ls('mj_sb', sb.classList.contains('collapsed') ? '1' : '0');
    });
    var mb = $('menuBtn'), scrim = $('scrim');
    if (mb && sb) {
      mb.addEventListener('click', function () { sb.classList.add('open'); if (scrim) scrim.classList.add('show'); });
      if (scrim) scrim.addEventListener('click', function () { sb.classList.remove('open'); scrim.classList.remove('show'); });
    }
    var av = $('avBtn'), dd = $('dd');
    if (av && dd) {
      av.addEventListener('click', function (e) {
        e.stopPropagation();
        var on = dd.classList.toggle('show');
        av.setAttribute('aria-expanded', on ? 'true' : 'false');
      });
      document.addEventListener('click', function (e) { if (!dd.contains(e.target)) { dd.classList.remove('show'); av.setAttribute('aria-expanded', 'false'); } });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') dd.classList.remove('show'); });
    }

    /* hitung mundur TKA */
    var cd = $('cd');
    if (cd) {
      var target = new Date(cd.getAttribute('data-target')).getTime();
      var parts = { d: $('cdD'), h: $('cdH'), m: $('cdM') };
      var pad = function (n) { return String(n).padStart(2, '0'); };
      var tick = function () {
        var left = Math.max(0, Math.floor((target - Date.now()) / 1000));
        parts.d.textContent = String(Math.floor(left / 86400));
        parts.h.textContent = pad(Math.floor(left % 86400 / 3600));
        parts.m.textContent = pad(Math.floor(left % 3600 / 60));
      };
      tick(); setInterval(tick, 30000);
    }

    /* contoh soal di beranda */
    var card = $('contoh');
    if (card) {
      var kunci = 'C', bahas = $('bahas'), done = false;
      card.querySelectorAll('.opsi button').forEach(function (b) {
        b.addEventListener('click', function () {
          if (done) return;
          done = true;
          var k = b.getAttribute('data-k');
          card.querySelectorAll('.opsi button').forEach(function (x) {
            if (x.getAttribute('data-k') === kunci) x.classList.add('benar');
          });
          if (k !== kunci) b.classList.add('salah');
          if (bahas) bahas.style.display = 'block';
        });
      });
    }

    /* kirim form daftar tunggu (popup jenjang dan halaman CPNS) */
    function kirimTunggu(form, msg) {
      msg.textContent = 'Mengirim...';
      fetch(ML.base + '/tunggu', { method: 'POST', body: new FormData(form), headers: { 'X-CSRF': ML.csrf }, credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          if (res.ok && res.j.ok) { msg.textContent = 'Tercatat. Kami kabari lewat WhatsApp.'; form.reset(); }
          else msg.textContent = (res.j && res.j.pesan) || 'Gagal mengirim. Coba lagi.';
        })
        .catch(function () { msg.textContent = 'Koneksi bermasalah. Coba lagi.'; });
    }

    /* popup pilih jalur: Sekolah (SD, SMP, SMA) atau CPNS.
       Terbuka otomatis sekali di beranda; setelah memilih atau menutup, tidak muncul lagi. */
    var dlg = $('jenjangDlg');
    if (dlg && typeof dlg.showModal === 'function') {
      var form = $('tungguForm');
      var langkah = function (nama) {
        dlg.querySelectorAll('.pj-step').forEach(function (s) { s.hidden = s.getAttribute('data-step') !== nama; });
        form.style.display = 'none';
        dlg.querySelectorAll('.pjl button').forEach(function (x) { x.classList.remove('on'); });
      };
      var buka = function (nama) { langkah(nama); if (!dlg.open) dlg.showModal(); };
      var ingat = function (v) { ls('ml_pilih', v); };

      document.querySelectorAll('[data-jenjang]').forEach(function (t) {
        t.addEventListener('click', function () {
          var kode = t.getAttribute('data-jenjang') || 'sekolah';
          if (kode === 'awal' || kode === 'sekolah') { buka(kode); return; }
          buka('sekolah');
          var pilih = dlg.querySelector('.pjl button[data-kode="' + kode + '"]');
          if (pilih) pilih.click();
        });
      });
      dlg.querySelectorAll('[data-ke]').forEach(function (b) {
        b.addEventListener('click', function () { langkah(b.getAttribute('data-ke')); });
      });
      dlg.querySelectorAll('[data-pilih]').forEach(function (a) {
        a.addEventListener('click', function () { ingat(a.getAttribute('data-pilih')); });
      });
      var tutup = $('jenjangTutup');
      if (tutup) tutup.addEventListener('click', function () { dlg.close(); });
      dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
      dlg.addEventListener('close', function () { if (!ls('ml_pilih')) ingat('tutup'); });
      dlg.querySelectorAll('.pjl button').forEach(function (b) {
        b.addEventListener('click', function () {
          var kode = b.getAttribute('data-kode');
          ingat('sekolah');
          if (b.getAttribute('data-aktif') === '1') {
            dlg.close();
            var target = document.getElementById('paket');
            if (target) target.scrollIntoView({ behavior: 'smooth' });
            else location.href = ML.base + '/tka-smp#paket';
          } else {
            dlg.querySelectorAll('.pjl button').forEach(function (x) { x.classList.toggle('on', x === b); });
            $('tungguJudul').textContent = b.getAttribute('data-nama');
            $('tungguKode').value = kode;
            $('tungguPesan').textContent = '';
            form.style.display = 'block';
            $('tNama').focus();
          }
        });
      });
      form.addEventListener('submit', function (e) { e.preventDefault(); kirimTunggu(form, $('tungguPesan')); });

      if (document.body.hasAttribute('data-auto-pilih') && !ls('ml_pilih') && !/bot|crawl|spider|lighthouse/i.test(navigator.userAgent)) {
        setTimeout(function () { if (!dlg.open) buka('awal'); }, 900);
      }
    }

    /* banner foto beranda: berganti otomatis, bisa dipilih dan dijeda */
    document.querySelectorAll('[data-bn]').forEach(function (bn) {
      var slides = [].slice.call(bn.querySelectorAll('.bn-slide'));
      var nav = bn.parentElement.querySelector('.bn-nav');
      if (slides.length < 2 || !nav) return;
      var tabs = [].slice.call(nav.querySelectorAll('.bn-tab')), jeda = nav.querySelector('[data-jeda]');
      var DURASI = 5000, aktif = 0, timer = null, ditahan = false;
      var dijeda = false;
      nav.style.setProperty('--bn-durasi', DURASI / 1000 + 's');
      function ke(i) {
        aktif = (i + slides.length) % slides.length;
        slides.forEach(function (s, k) { s.classList.toggle('on', k === aktif); if (k === aktif) s.removeAttribute('aria-hidden'); else s.setAttribute('aria-hidden', 'true'); });
        tabs.forEach(function (t, k) { t.classList.toggle('on', k === aktif); t.setAttribute('aria-selected', k === aktif ? 'true' : 'false'); });
        jalan();
      }
      function jalan() {
        clearTimeout(timer);
        nav.classList.remove('main');
        if (dijeda || ditahan) return;
        void nav.offsetWidth;   // ulang animasi garis kemajuan
        nav.classList.add('main');
        timer = setTimeout(function () { ke(aktif + 1); }, DURASI);
      }
      tabs.forEach(function (t, k) { t.addEventListener('click', function () { ke(k); }); });
      bn.querySelectorAll('[data-geser]').forEach(function (b) {
        b.addEventListener('click', function () { ke(aktif + parseInt(b.getAttribute('data-geser'), 10)); b.blur(); ditahan = false; jalan(); });
      });
      nav.addEventListener('keydown', function (e) {
        if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
        ke(aktif + (e.key === 'ArrowRight' ? 1 : -1));
        tabs[aktif].focus();
      });
      if (jeda) {
        jeda.setAttribute('aria-pressed', dijeda ? 'true' : 'false');
        jeda.addEventListener('click', function () {
          dijeda = !dijeda;
          jeda.setAttribute('aria-pressed', dijeda ? 'true' : 'false');
          jeda.setAttribute('aria-label', dijeda ? 'Lanjutkan pergantian banner' : 'Jeda pergantian banner');
          jalan();
        });
      }
      bn.addEventListener('focusin', function () { ditahan = true; jalan(); });
      bn.addEventListener('focusout', function () { ditahan = false; jalan(); });
      document.addEventListener('visibilitychange', function () { if (document.hidden) { clearTimeout(timer); nav.classList.remove('main'); } else jalan(); });
      var x0 = null;
      bn.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
      bn.addEventListener('touchend', function (e) {
        if (x0 === null) return;
        var dx = e.changedTouches[0].clientX - x0; x0 = null;
        if (Math.abs(dx) > 50) ke(aktif + (dx < 0 ? 1 : -1));
      });
      jalan();
    });

    /* navbar: menu HP dan penanda bagian yang sedang dibaca */
    var navBtn = document.querySelector('.nav-menu'), navPanel = $('navPanel');
    if (navBtn && navPanel) {
      var tutupNav = function () { navPanel.hidden = true; navBtn.setAttribute('aria-expanded', 'false'); navBtn.setAttribute('aria-label', 'Buka menu'); };
      navBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        var buka = navPanel.hidden;
        navPanel.hidden = !buka;
        navBtn.setAttribute('aria-expanded', buka ? 'true' : 'false');
        navBtn.setAttribute('aria-label', buka ? 'Tutup menu' : 'Buka menu');
      });
      navPanel.addEventListener('click', function (e) { if (e.target.closest('a')) tutupNav(); });
      document.addEventListener('click', function (e) { if (!navPanel.hidden && !navPanel.contains(e.target)) tutupNav(); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !navPanel.hidden) { tutupNav(); navBtn.focus(); } });
    }
    var spy = [].slice.call(document.querySelectorAll('.nav-a[data-spy]')).map(function (a) { return [a, $(a.getAttribute('data-spy'))]; }).filter(function (x) { return x[1]; });
    if (spy.length && 'IntersectionObserver' in window) {
      var io2 = new IntersectionObserver(function (es) {
        es.forEach(function (e) {
          if (!e.isIntersecting) return;
          spy.forEach(function (x) { x[0].classList.toggle('on', x[1] === e.target); });
        });
      }, { rootMargin: '-45% 0px -50% 0px' });
      spy.forEach(function (x) { io2.observe(x[1]); });
    }

    /* alur daftar di HP: carousel geser dengan titik dan panah */
    document.querySelectorAll('[data-ad]').forEach(function (ol) {
      var card = ol.closest('.ad-card'), steps = [].slice.call(ol.children), dots = card ? [].slice.call(card.querySelectorAll('.ad-dots i')) : [];
      var mq = window.matchMedia('(max-width:859px)'), aktif = 0, t = null, sentuh = false;
      function tandai() {
        var i = Math.round(ol.scrollLeft / ol.clientWidth);
        aktif = Math.max(0, Math.min(steps.length - 1, i));
        dots.forEach(function (d, k) { d.classList.toggle('on', k === aktif); });
      }
      function ke(i) { aktif = (i + steps.length) % steps.length; ol.scrollTo({ left: aktif * ol.clientWidth, behavior: 'smooth' }); }
      function auto() {
        clearInterval(t);
        if (!mq.matches || sentuh) return;
        t = setInterval(function () { if (!document.hidden) ke(aktif + 1); }, 4500);
      }
      ol.addEventListener('scroll', function () { requestAnimationFrame(tandai); }, { passive: true });
      ol.addEventListener('touchstart', function () { sentuh = true; clearInterval(t); }, { passive: true });
      if (card) card.querySelectorAll('[data-ad-geser]').forEach(function (b) {
        b.addEventListener('click', function () { sentuh = true; clearInterval(t); ke(aktif + parseInt(b.getAttribute('data-ad-geser'), 10)); });
      });
      dots.forEach(function (d, k) { d.addEventListener('click', function () { sentuh = true; clearInterval(t); ke(k); }); });
      if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (es) { if (es[0].isIntersecting) auto(); else clearInterval(t); }, { threshold: .4 }).observe(ol);
      }
      (mq.addEventListener ? mq.addEventListener('change', auto) : mq.addListener(auto));
    });

    /* kartu program: muncul bergiliran, kilau saat terlihat, miring mengikuti kursor */
    var pgCards = [].slice.call(document.querySelectorAll('.pg-card'));
    if (pgCards.length) {
      document.documentElement.classList.add('pg-js');
      pgCards.forEach(function (c, i) { c.style.setProperty('--i', i % 4); });
      if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (es) {
          es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('pg-in'); io.unobserve(e.target); } });
        }, { threshold: .2 });
        pgCards.forEach(function (c) { io.observe(c); });
      } else pgCards.forEach(function (c) { c.classList.add('pg-in'); });
      if (window.matchMedia('(hover:hover) and (pointer:fine)').matches) {
        pgCards.forEach(function (c) {
          var f = c.querySelector('.pg-foto'), raf = 0;
          c.addEventListener('pointermove', function (e) {
            if (raf) return;
            raf = requestAnimationFrame(function () {
              raf = 0;
              var r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
              c.style.setProperty('--rx', (-y * 6).toFixed(2) + 'deg');
              c.style.setProperty('--ry', (x * 8).toFixed(2) + 'deg');
              if (f) { f.style.setProperty('--mx', (x * -10).toFixed(1) + 'px'); f.style.setProperty('--my', (y * -8).toFixed(1) + 'px'); }
            });
          });
          c.addEventListener('pointerleave', function () {
            c.style.removeProperty('--rx'); c.style.removeProperty('--ry');
            if (f) { f.style.removeProperty('--mx'); f.style.removeProperty('--my'); }
          });
        });
      }
    }

    /* contoh soal dengan kunci di atribut data-kunci (halaman CPNS) */
    document.querySelectorAll('.soalcard[data-kunci]').forEach(function (c) {
      var kunci = c.getAttribute('data-kunci'), selesai = false, bh = c.querySelector('.bahas');
      c.querySelectorAll('.opsi button').forEach(function (b) {
        b.addEventListener('click', function () {
          if (selesai) return;
          selesai = true;
          c.querySelectorAll('.opsi button').forEach(function (x) { if (x.getAttribute('data-k') === kunci) x.classList.add('benar'); });
          if (b.getAttribute('data-k') !== kunci) b.classList.add('salah');
          if (bh) bh.style.display = 'block';
        });
      });
    });

    /* kalkulator nilai SKD (ambang batas formasi umum 2026) */
    var calc = $('skdCalc');
    if (calc) {
      var sub = [
        { id: 'cTwk', s: 'twk', nama: 'TWK', maks: 30, kali: 5, ambang: 65 },
        { id: 'cTiu', s: 'tiu', nama: 'TIU', maks: 35, kali: 5, ambang: 80 },
        { id: 'cTkp', s: 'tkp', nama: 'TKP', maks: 225, kali: 1, ambang: 166 }
      ];
      var vd = $('calcVerdict');
      var hitung = function () {
        var total = 0, lengkap = true, kurang = [];
        sub.forEach(function (x) {
          var el = $(x.id), box = calc.querySelector('.co[data-s="' + x.s + '"]');
          var raw = el.value.trim();
          box.classList.remove('lulus', 'gagal');
          if (raw === '') { lengkap = false; box.querySelector('b').textContent = '-'; return; }
          var v = Math.max(0, Math.min(x.maks, Math.floor(Number(raw) || 0)));
          var nilai = v * x.kali;
          total += nilai;
          box.querySelector('b').textContent = String(nilai);
          var ok = nilai >= x.ambang;
          box.classList.add(ok ? 'lulus' : 'gagal');
          if (!ok) {
            var sel = x.ambang - nilai;
            kurang.push(x.nama + ' kurang ' + sel + ' poin' + (x.kali === 5 ? ' (' + Math.ceil(sel / 5) + ' soal lagi)' : ''));
          }
        });
        calc.querySelector('.co.total b').textContent = lengkap ? String(total) : '-';
        vd.className = 'verdict';
        if (!lengkap) { vd.textContent = 'Isi ketiga kolom untuk melihat hasilnya.'; return; }
        if (kurang.length) { vd.classList.add('gagal'); vd.textContent = 'Belum memenuhi ambang batas: ' + kurang.join(', ') + '.'; }
        else { vd.classList.add('lulus'); vd.textContent = 'Semua subtes di atas ambang batas. Sekarang kejar total setinggi mungkin, karena peringkat di formasimu yang menentukan lanjut ke SKB.'; }
      };
      calc.addEventListener('input', hitung);
    }

    /* daftar tunggu di halaman CPNS */
    var cf = $('cpnsForm');
    if (cf) cf.addEventListener('submit', function (e) { e.preventDefault(); kirimTunggu(cf, $('cpnsPesan')); });

    /* halaman masuk */
    var lf = $('loginForm');
    if (lf) {
      floatMath($('loginMath'), 18);

      var msgs = {
        siswa: ['Siap lanjut belajar hari ini?', 'Materi dan jadwal kelasmu ada di sini', 'Masukkan nomor HP dan password kamu'],
        admin: ['Pantau pendaftaran dan pembayaran', 'Kelola materi, soal, dan tes', 'Masukkan email dan password admin']
      };
      var mode = (lf.querySelector('input[name=mode]:checked') || {}).value || 'siswa';
      var wt = $('welcomeText'), wi = 0, wtimer;
      var showW = function () {
        wt.classList.remove('show'); void wt.offsetWidth;
        wt.textContent = msgs[mode][wi % msgs[mode].length];
        wt.classList.add('show');
      };
      showW();
      wtimer = setInterval(function () { wi++; showW(); }, 3000);

      lf.querySelectorAll('input[name=mode]').forEach(function (r) {
        r.addEventListener('change', function () {
          mode = this.value; wi = 0; showW();
          var a = mode === 'admin';
          $('identL').textContent = a ? 'Email admin' : 'Nomor HP (contoh: 0812...)';
          $('ident').setAttribute('inputmode', a ? 'email' : 'tel');
          $('ident').value = '';
          $('lres').textContent = '';
        });
      });

      /* kutipan berputar */
      var quotes = [
        { t: 'Dalam matematika, seni merumuskan pertanyaan jauh lebih berharga daripada sekadar menemukan jawabannya.', a: 'Georg Cantor' },
        { t: 'Tanpa matematika, tidak ada yang bisa kamu lakukan. Segala hal di sekitarmu adalah matematika. Segala hal di sekitarmu adalah angka.', a: 'Shakuntala Devi' },
        { t: 'Matematika adalah tempat di mana kamu bisa melakukan hal-hal yang tidak bisa kamu lakukan di dunia nyata.', a: 'Marcus du Sautoy' },
        { t: 'Cara terbaik untuk mempelajari matematika adalah dengan melakukan matematika itu sendiri.', a: 'Paul Halmos' },
        { t: 'Banyak hal di dunia ini yang terlihat rumit, sampai akhirnya matematika berhasil menyederhanakannya.', a: 'John von Neumann' }
      ];
      var qi = 0, qt = $('quoteText'), qa = $('quoteAuthor'), qd = $('quoteDots');
      var showQ = function () {
        var q = quotes[qi];
        qt.classList.remove('qfade'); qa.classList.remove('qfade'); void qt.offsetWidth;
        qt.textContent = q.t; qa.textContent = '— ' + q.a;
        qt.classList.add('qfade'); qa.classList.add('qfade');
        qd.innerHTML = '';
        quotes.forEach(function (_, i) {
          var d = document.createElement('div'); d.className = 'qdot' + (i === qi ? ' on' : ''); qd.appendChild(d);
        });
      };
      showQ();
      setInterval(function () { qi = (qi + 1) % quotes.length; showQ(); }, 5000);

      /* kilau saat kursor mendekat */
      var groups = Array.prototype.slice.call(document.querySelectorAll('.fg'));
      window.addEventListener('mousemove', function (e) {
        groups.forEach(function (fg) {
          var r = fg.getBoundingClientRect();
          var d = Math.hypot(e.clientX - (r.left + r.width / 2), e.clientY - (r.top + r.height / 2));
          fg.style.setProperty('--glow', Math.max(0, 1 - d / 220).toFixed(2));
        });
      }, { passive: true });

      /* riak tombol dan status mengirim */
      var btn = $('btnLogin');
      btn.addEventListener('click', function (e) {
        var rect = btn.getBoundingClientRect(), size = Math.max(rect.width, rect.height) * 1.2;
        var rp = document.createElement('span');
        rp.className = 'ripple-el';
        rp.style.width = rp.style.height = size + 'px';
        rp.style.left = (e.clientX - rect.left - size / 2) + 'px';
        rp.style.top = (e.clientY - rect.top - size / 2) + 'px';
        btn.appendChild(rp);
        setTimeout(function () { rp.remove(); }, 650);
      });
      lf.addEventListener('submit', function () {
        $('btnLabel').textContent = 'MEMVERIFIKASI...';
        setTimeout(function () { btn.disabled = true; }, 0);
      });
    }
  });
})();
