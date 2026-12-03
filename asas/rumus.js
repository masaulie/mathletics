/* Mesin rumus mini spreadsheet untuk ujian KKA, tanpa eval.
   Kembaran persis dari app/lib/kka_rumus.php (server memakai versi PHP untuk menilai).
   Dipakai peramban (window.KKARumus) dan tes Node (require). */
(function (root) {
  'use strict';
  var FUNGSI = ['SUM', 'AVERAGE', 'MAX', 'MIN'];
  function Galat(kode) { this.kode = kode; }
  function galat(kode) { throw new Galat(kode); }

  function alamat(a) {
    var m = /^\$?([A-Z]{1,2})\$?([0-9]{1,3})$/.exec(String(a).toUpperCase());
    if (!m) return null;
    var k = 0; for (var i = 0; i < m[1].length; i++) k = k * 26 + (m[1].charCodeAt(i) - 64);
    return [k, +m[2]];
  }
  function namaSel(k, b) { var s = ''; while (k > 0) { var m = (k - 1) % 26; s = String.fromCharCode(65 + m) + s; k = Math.floor((k - 1) / 26); } return s + b; }

  function token(src) {
    var t = [], i = 0, n = src.length, m;
    while (i < n) {
      var c = src[i], sisa = src.slice(i);
      if (c === ' ' || c === '\t') { i++; continue; }
      if ((m = /^[0-9]+(?:\.[0-9]+)?/.exec(sisa))) { t.push(['num', parseFloat(m[0])]); i += m[0].length; continue; }
      if ((m = /^\$?[A-Za-z]{1,2}\$?[0-9]{1,3}(?![A-Za-z0-9(])/.exec(sisa))) { t.push(['ref', m[0].replace(/\$/g, '').toUpperCase()]); i += m[0].length; continue; }
      if ((m = /^[A-Za-z][A-Za-z0-9.]*/.exec(sisa))) { t.push(['nama', m[0].toUpperCase()]); i += m[0].length; continue; }
      if ('+-*/():;,'.indexOf(c) > -1) { t.push(['op', c === ',' ? ';' : c]); i++; continue; }
      galat('#RUMUS!');
    }
    return t;
  }

  function urai(src) {
    src = String(src).trim().replace(/^=+/, '');
    if (src.trim() === '') galat('#RUMUS!');
    var T = token(src), p = 0;
    function lihat() { return T[p] || null; }
    function op(o) { if (T[p] && T[p][0] === 'op' && T[p][1] === o) { p++; return true; } return false; }
    function unar() { if (op('-')) return ['neg', unar()]; if (op('+')) return unar(); return dasar(); }
    function suku() { var a = unar(); for (;;) { if (op('*')) a = ['bin', '*', a, unar()]; else if (op('/')) a = ['bin', '/', a, unar()]; else return a; } }
    function ekspr() { var a = suku(); for (;;) { if (op('+')) a = ['bin', '+', a, suku()]; else if (op('-')) a = ['bin', '-', a, suku()]; else return a; } }
    function dasar() {
      var x = lihat();
      if (!x) galat('#RUMUS!');
      if (x[0] === 'num') { p++; return ['num', x[1]]; }
      if (x[0] === 'ref') { p++; return ['ref', x[1]]; }
      if (x[0] === 'nama') {
        p++;
        if (!op('(')) galat('#NAMA?');
        var args = [];
        if (op(')')) galat('#RUMUS!');
        do {
          var y = lihat(), z = T[p + 1];
          if (y && y[0] === 'ref' && z && z[0] === 'op' && z[1] === ':') {
            var b = T[p + 2];
            if (!b || b[0] !== 'ref') galat('#RUMUS!');
            p += 3; args.push(['range', y[1], b[1]]);
          } else args.push(ekspr());
        } while (op(';'));
        if (!op(')')) galat('#RUMUS!');
        if (FUNGSI.indexOf(x[1]) < 0) galat('#NAMA?');
        return ['fn', x[1], args];
      }
      if (op('(')) { var e = ekspr(); if (!op(')')) galat('#RUMUS!'); return e; }
      galat('#RUMUS!');
    }
    var hasil = ekspr();
    if (p !== T.length) galat('#RUMUS!');
    return hasil;
  }

  function isian(s) {
    s = String(s).trim();
    if (s === '') return null;
    if (/^[+-]?[0-9]{1,3}(\.[0-9]{3})+$/.test(s)) return parseFloat(s.replace(/\./g, ''));
    if (/^[+-]?[0-9]+([.,][0-9]+)?$/.test(s)) return parseFloat(s.replace(',', '.'));
    return s;
  }

  function rumusKah(x) { return typeof x === 'string' && /^\s*=/.test(x); }

  /** isi: alamat -> angka/teks tetap, atau teks isian siswa. Hasil: alamat -> {v, e}. */
  function hitung(isi, kolom, baris) {
    var hasil = {}, jalan = {};
    function nilai(a) {
      if (hasil[a]) return hasil[a];
      if (jalan[a]) return { v: null, e: '#SIKLUS!' };
      var x = Object.prototype.hasOwnProperty.call(isi, a) ? isi[a] : null, r;
      if (rumusKah(x)) {
        jalan[a] = true;
        try { r = { v: nilaiPohon(urai(x), nilai, kolom, baris), e: null }; }
        catch (g) { if (!(g instanceof Galat)) throw g; r = { v: null, e: g.kode }; }
        delete jalan[a];
      } else if (typeof x === 'string') r = { v: isian(x), e: null };
      else r = { v: x === null || x === undefined ? null : +x, e: null };
      hasil[a] = r; return r;
    }
    for (var b = 1; b <= baris; b++) for (var k = 1; k <= kolom; k++) nilai(namaSel(k, b));
    return hasil;
  }

  function nilaiPohon(n, sel, kolom, baris) {
    function ambil(a) {
      var x = alamat(a);
      if (!x || x[0] < 1 || x[0] > kolom || x[1] < 1 || x[1] > baris) galat('#REF!');
      var r = sel(a); if (r.e !== null) galat(r.e); return r;
    }
    switch (n[0]) {
      case 'num': return n[1];
      case 'neg': return -nilaiPohon(n[1], sel, kolom, baris);
      case 'ref': var v = ambil(n[1]).v; if (v === null) return 0; if (typeof v === 'string') galat('#NILAI!'); return v;
      case 'bin':
        var a = nilaiPohon(n[2], sel, kolom, baris), b = nilaiPohon(n[3], sel, kolom, baris);
        if (n[1] === '+') return a + b; if (n[1] === '-') return a - b; if (n[1] === '*') return a * b;
        if (b === 0) galat('#DIV/0!'); return a / b;
      case 'fn':
        var angka = [];
        n[2].forEach(function (arg) {
          if (arg[0] === 'range' || arg[0] === 'ref') {
            var p = alamat(arg[1]), q = alamat(arg[0] === 'range' ? arg[2] : arg[1]);
            if (!p || !q) galat('#REF!');
            for (var bb = Math.min(p[1], q[1]); bb <= Math.max(p[1], q[1]); bb++)
              for (var kk = Math.min(p[0], q[0]); kk <= Math.max(p[0], q[0]); kk++) {
                var w = ambil(namaSel(kk, bb)).v; if (typeof w === 'number') angka.push(w);
              }
          } else angka.push(nilaiPohon(arg, sel, kolom, baris));
        });
        var jml = 0; angka.forEach(function (x) { jml += x; });
        if (n[1] === 'SUM') return jml;
        if (n[1] === 'AVERAGE') { if (!angka.length) galat('#DIV/0!'); return jml / angka.length; }
        if (!angka.length) return 0;
        return n[1] === 'MAX' ? Math.max.apply(null, angka) : Math.min.apply(null, angka);
    }
    galat('#RUMUS!');
  }

  function fungsiDipakai(src) {
    var T; try { T = token(String(src).trim().replace(/^=+/, '')); } catch (e) { return []; }
    var o = [];
    T.forEach(function (t, i) { if (t[0] === 'nama' && T[i + 1] && T[i + 1][1] === '(' && o.indexOf(t[1]) < 0) o.push(t[1]); });
    return o;
  }
  function sama(a, b) { return Math.abs(a - b) <= 1e-9 * Math.max(1, Math.abs(a), Math.abs(b)); }

  /** Tampilan angka gaya Indonesia: 28.000 ; 63,33 */
  function tampil(v) {
    if (v === null || v === undefined) return '';
    if (typeof v === 'string') return v;
    if (!isFinite(v)) return '#NILAI!';
    var r = Math.round(v * 100) / 100, neg = r < 0, s = Math.abs(r).toFixed(2).replace(/\.?0+$/, '');
    var bag = s.split('.'), bulat = bag[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return (neg ? '-' : '') + bulat + (bag[1] ? ',' + bag[1] : '');
  }
  var PESAN = {
    '#RUMUS!': 'Penulisan rumus belum benar. Periksa tanda kurung dan tanda hitungnya.',
    '#REF!': 'Rumus merujuk sel yang tidak ada di tabel.',
    '#NAMA?': 'Nama fungsi tidak dikenal. Pakai SUM, AVERAGE, MAX, atau MIN.',
    '#NILAI!': 'Ada teks yang ikut dihitung. Rujuk sel yang berisi angka.',
    '#DIV/0!': 'Ada pembagian dengan nol.',
    '#SIKLUS!': 'Rumus merujuk dirinya sendiri, jadi tidak bisa dihitung.'
  };

  var api = { urai: urai, hitung: hitung, isian: isian, alamat: alamat, namaSel: namaSel, fungsiDipakai: fungsiDipakai, sama: sama, tampil: tampil, rumusKah: rumusKah, PESAN: PESAN, FUNGSI: FUNGSI, Galat: Galat };
  if (typeof module === 'object' && module.exports) module.exports = api; else root.KKARumus = api;
})(this);
