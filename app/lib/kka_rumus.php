<?php
declare(strict_types=1);
/* Mesin rumus mini spreadsheet untuk ujian KKA, tanpa eval.
   Kembaran persis dari asas/kka/rumus.js: aturan yang sama, kode galat yang sama.
   Keduanya diuji dengan berkas kasus yang sama (tools/kka/kasus-rumus.json).

   Tata bahasa:  ekspr := suku (('+'|'-') suku)*      suku := unar (('*'|'/') unar)*
                 unar  := ('+'|'-') unar | dasar       dasar := angka | sel | FUNGSI '(' arg (';'|',' arg)* ')' | '(' ekspr ')'
                 arg   := sel ':' sel | ekspr          fungsi: SUM AVERAGE MAX MIN
   Galat: #RUMUS! (penulisan), #REF! (sel di luar tabel), #NAMA? (fungsi tak dikenal), #NILAI! (teks dihitung),
          #DIV/0! (bagi nol), #SIKLUS! (sel merujuk dirinya sendiri). */

const KKA_FUNGSI = ['SUM', 'AVERAGE', 'MAX', 'MIN'];

final class KkaGalat extends Exception {}

function kka_galat(string $kode): never { throw new KkaGalat($kode); }

/** 'B12' -> [kolom 1-based, baris] ; null jika bukan alamat. */
function kka_alamat(string $a): ?array
{
    if (!preg_match('/^\$?([A-Z]{1,2})\$?([0-9]{1,3})$/', strtoupper($a), $m)) return null;
    $k = 0;
    foreach (str_split($m[1]) as $h) $k = $k * 26 + (ord($h) - 64);
    return [$k, (int)$m[2]];
}
function kka_nama_sel(int $k, int $b): string
{
    $s = '';
    while ($k > 0) { $m = ($k - 1) % 26; $s = chr(65 + $m) . $s; $k = intdiv($k - 1, 26); }
    return $s . $b;
}

function kka_token(string $src): array
{
    $t = []; $i = 0; $n = strlen($src);
    while ($i < $n) {
        $c = $src[$i];
        if ($c === ' ' || $c === "\t") { $i++; continue; }
        if (preg_match('/\G[0-9]+(?:\.[0-9]+)?/', $src, $m, 0, $i)) { $t[] = ['num', (float)$m[0]]; $i += strlen($m[0]); continue; }
        if (preg_match('/\G\$?[A-Za-z]{1,2}\$?[0-9]{1,3}(?![A-Za-z0-9(])/', $src, $m, 0, $i)) { $t[] = ['ref', strtoupper(str_replace('$', '', $m[0]))]; $i += strlen($m[0]); continue; }
        if (preg_match('/\G[A-Za-z][A-Za-z0-9.]*/', $src, $m, 0, $i)) { $t[] = ['nama', strtoupper($m[0])]; $i += strlen($m[0]); continue; }
        if (strpos('+-*/():;,', $c) !== false) { $t[] = ['op', $c === ',' ? ';' : $c]; $i++; continue; }
        kka_galat('#RUMUS!');
    }
    return $t;
}

/** Ubah teks rumus (dengan atau tanpa '=') menjadi pohon. */
function kka_urai(string $src): array
{
    $src = ltrim(trim($src), '=');
    if (trim($src) === '') kka_galat('#RUMUS!');
    $T = kka_token($src); $p = 0;
    $lihat = function () use (&$T, &$p) { return $T[$p] ?? null; };
    $op = function (string $o) use (&$T, &$p): bool { if (($T[$p][0] ?? '') === 'op' && $T[$p][1] === $o) { $p++; return true; } return false; };
    $ekspr = null; $dasar = null;
    $unar = function () use (&$unar, &$dasar, $op) {
        if ($op('-')) return ['neg', $unar()];
        if ($op('+')) return $unar();
        return $dasar();
    };
    $suku = function () use ($unar, $op) {
        $a = $unar();
        while (true) {
            if ($op('*')) $a = ['bin', '*', $a, $unar()];
            elseif ($op('/')) $a = ['bin', '/', $a, $unar()];
            else return $a;
        }
    };
    $ekspr = function () use ($suku, $op) {
        $a = $suku();
        while (true) {
            if ($op('+')) $a = ['bin', '+', $a, $suku()];
            elseif ($op('-')) $a = ['bin', '-', $a, $suku()];
            else return $a;
        }
    };
    $dasar = function () use (&$T, &$p, &$ekspr, $op, $lihat) {
        $x = $lihat();
        if ($x === null) kka_galat('#RUMUS!');
        if ($x[0] === 'num') { $p++; return ['num', $x[1]]; }
        if ($x[0] === 'ref') { $p++; return ['ref', $x[1]]; }
        if ($x[0] === 'nama') {
            $p++;
            if (!$op('(')) kka_galat('#NAMA?');
            $args = [];
            if ($op(')')) kka_galat('#RUMUS!');
            do {
                $y = $lihat(); $z = $T[$p + 1] ?? null;
                if ($y && $y[0] === 'ref' && $z && $z[0] === 'op' && $z[1] === ':') {
                    $b = $T[$p + 2] ?? null;
                    if (!$b || $b[0] !== 'ref') kka_galat('#RUMUS!');
                    $p += 3; $args[] = ['range', $y[1], $b[1]];
                } else $args[] = $ekspr();
            } while ($op(';'));
            if (!$op(')')) kka_galat('#RUMUS!');
            if (!in_array($x[1], KKA_FUNGSI, true)) kka_galat('#NAMA?');
            return ['fn', $x[1], $args];
        }
        if ($op('(')) { $e = $ekspr(); if (!$op(')')) kka_galat('#RUMUS!'); return $e; }
        kka_galat('#RUMUS!');
    };
    $hasil = $ekspr();
    if ($p !== count($T)) kka_galat('#RUMUS!');
    return $hasil;
}

/** Isian sel bukan rumus: '' -> null, angka -> float (5.000 = lima ribu, 2,5 = dua setengah), selain itu teks. */
function kka_isian(string $s)
{
    $s = trim($s);
    if ($s === '') return null;
    if (preg_match('/^[+-]?[0-9]{1,3}(\.[0-9]{3})+$/', $s)) return (float)str_replace('.', '', $s);
    if (preg_match('/^[+-]?[0-9]+([.,][0-9]+)?$/', $s)) return (float)str_replace(',', '.', $s);
    return $s;
}

/**
 * Hitung seluruh lembar. $isi: alamat => nilai tetap (angka/teks) atau teks isian siswa (rumus diawali '=').
 * Hasil: alamat => ['v' => float|string|null, 'e' => kode galat|null].
 */
function kka_hitung(array $isi, int $kolom, int $baris): array
{
    $hasil = []; $jalan = [];
    $nilai = function (string $a) use (&$nilai, &$hasil, &$jalan, $isi, $kolom, $baris): array {
        if (isset($hasil[$a])) return $hasil[$a];
        if (isset($jalan[$a])) return ['v' => null, 'e' => '#SIKLUS!'];
        $x = $isi[$a] ?? null;
        if (is_string($x) && str_starts_with(ltrim($x), '=')) {
            $jalan[$a] = true;
            try {
                $v = kka_nilai_pohon(kka_urai($x), $nilai, $kolom, $baris);
                $r = ['v' => $v, 'e' => null];
            } catch (KkaGalat $g) { $r = ['v' => null, 'e' => $g->getMessage()]; }
            unset($jalan[$a]);
        } elseif (is_string($x)) $r = ['v' => kka_isian($x), 'e' => null];
        else $r = ['v' => $x === null ? null : (float)$x, 'e' => null];
        return $hasil[$a] = $r;
    };
    for ($b = 1; $b <= $baris; $b++) for ($k = 1; $k <= $kolom; $k++) $nilai(kka_nama_sel($k, $b));
    return $hasil;
}

function kka_nilai_pohon(array $n, callable $sel, int $kolom, int $baris): float
{
    $ambil = function (string $a) use ($sel, $kolom, $baris): array {
        $x = kka_alamat($a);
        if (!$x || $x[0] < 1 || $x[0] > $kolom || $x[1] < 1 || $x[1] > $baris) kka_galat('#REF!');
        $r = $sel($a);
        if ($r['e'] !== null) kka_galat($r['e']);
        return $r;
    };
    switch ($n[0]) {
        case 'num': return $n[1];
        case 'neg': return -kka_nilai_pohon($n[1], $sel, $kolom, $baris);
        case 'ref':
            $v = $ambil($n[1])['v'];
            if ($v === null) return 0.0;
            if (is_string($v)) kka_galat('#NILAI!');
            return $v;
        case 'bin':
            $a = kka_nilai_pohon($n[2], $sel, $kolom, $baris);
            $b = kka_nilai_pohon($n[3], $sel, $kolom, $baris);
            if ($n[1] === '+') return $a + $b;
            if ($n[1] === '-') return $a - $b;
            if ($n[1] === '*') return $a * $b;
            if ($b == 0) kka_galat('#DIV/0!');
            return $a / $b;
        case 'fn':
            $angka = [];
            foreach ($n[2] as $arg) {
                if ($arg[0] === 'range' || $arg[0] === 'ref') {
                    $p = kka_alamat($arg[1]); $q = kka_alamat($arg[0] === 'range' ? $arg[2] : $arg[1]);
                    if (!$p || !$q) kka_galat('#REF!');
                    for ($b = min($p[1], $q[1]); $b <= max($p[1], $q[1]); $b++)
                        for ($k = min($p[0], $q[0]); $k <= max($p[0], $q[0]); $k++) {
                            $v = $ambil(kka_nama_sel($k, $b))['v'];
                            if (is_float($v)) $angka[] = $v;   // sel kosong dan teks dilewati, seperti spreadsheet
                        }
                } else $angka[] = kka_nilai_pohon($arg, $sel, $kolom, $baris);
            }
            if ($n[1] === 'SUM') return (float)array_sum($angka);
            if ($n[1] === 'AVERAGE') { if (!$angka) kka_galat('#DIV/0!'); return array_sum($angka) / count($angka); }
            if (!$angka) return 0.0;
            return $n[1] === 'MAX' ? max($angka) : min($angka);
    }
    kka_galat('#RUMUS!');
}

/** Nama fungsi yang dipakai dalam sebuah rumus (untuk syarat "wajib memakai AVERAGE"). */
function kka_fungsi_dipakai(string $src): array
{
    try { $T = kka_token(ltrim(trim($src), '=')); } catch (KkaGalat) { return []; }
    $o = [];
    foreach ($T as $i => $t) if ($t[0] === 'nama' && ($T[$i + 1][1] ?? '') === '(') $o[$t[1]] = true;
    return array_keys($o);
}

function kka_sama(float $a, float $b): bool { return abs($a - $b) <= 1e-9 * max(1.0, abs($a), abs($b)); }
