<?php
declare(strict_types=1);
/* Tes server ujian KKA: mesin rumus PHP dan penilaian semua butir.
   Jalankan: php tools/kka/uji.php   (atau node tools/kka/uji.mjs untuk semua tes sekaligus) */

define('ROOT', dirname(__DIR__, 2));
require ROOT . '/app/lib/kka_inti.php';

$lulus = 0; $gagal = [];
function cek(bool $ok, string $nama): void
{
    global $lulus, $gagal;
    if ($ok) $lulus++; else $gagal[] = $nama;
}
function tampil_nilai($v): string { return is_float($v) ? rtrim(rtrim(sprintf('%.10F', $v), '0'), '.') : var_export($v, true); }

/* ---------- 1. mesin rumus ---------- */
$K = json_decode(file_get_contents(__DIR__ . '/kasus-rumus.json'), true);
$L = $K['lembar'];
foreach ($K['rumus'] as [$r, $harap]) {
    $isi = $L['sel'];
    $isi['C6'] = $r;   // C6 kosong di lembar uji, dipakai sebagai tempat rumus
    $h = kka_hitung($isi, $L['kolom'], $L['baris'])['C6'];
    if (is_string($harap)) cek($h['e'] === $harap, "rumus $r: harap $harap, dapat " . ($h['e'] ?? tampil_nilai($h['v'])));
    else cek($h['e'] === null && is_float($h['v']) && kka_sama($h['v'], (float)$harap), "rumus $r: harap $harap, dapat " . ($h['e'] ?? tampil_nilai($h['v'])));
}
foreach ($K['isian'] as [$s, $harap]) {
    $v = kka_isian($s);
    cek(is_float($harap) || is_int($harap) ? is_float($v) && kka_sama($v, (float)$harap) : $v === $harap, "isian '$s'");
}
$sk = $K['siklus'];
$h = kka_hitung($sk['sel'], $sk['kolom'], $sk['baris']);
foreach ($sk['harap'] as $a => $harap) cek(is_string($harap) ? $h[$a]['e'] === $harap : kka_sama((float)$h[$a]['v'], (float)$harap), "siklus $a");
cek(kka_fungsi_dipakai('=AVERAGE(B2:B5)+sum(B1)') === ['AVERAGE', 'SUM'], 'fungsi dipakai');

/* ---------- 2. naskah ---------- */
$soal = kka_soal();
cek(count($soal) === 40, 'jumlah butir 40');
cek(array_column($soal, 'no') === range(1, 40), 'nomor urut 1-40');
$pub = json_encode(kka_publik());
cek(!str_contains($pub, '"kunci"') && !str_contains($pub, '"uji"') && !str_contains($pub, '"ref"'), 'salinan publik tanpa kunci');
foreach ($soal as $s) if ($s['tipe'] === 'sheet') {
    foreach ($s['jawab'] as $a) {
        $k = $s['kunci'][$a];
        cek(in_array($a, $s['isian'], true), "{$s['no']}: sel jawab $a adalah isian");
        if (!isset($k['ref'])) continue;
        // acuan pada data asli harus sama dengan kunci di naskah tugas
        $isian = [];
        foreach ($s['jawab'] as $b) if (isset($s['kunci'][$b]['nilai'])) $isian[$b] = (string)$s['kunci'][$b]['nilai'];
        $v = kka_acuan($s, $isian, [], $k['ref']);
        cek($v !== null && kka_sama($v, (float)$k['harap']), "{$s['no']}: acuan $a = {$k['harap']} (dapat " . tampil_nilai($v) . ')');
        // tiap set data uji harus menghasilkan angka lain, supaya angka ketikan tidak lolos
        foreach ($s['uji'] as $i => $u) {
            $w = kka_acuan($s, $isian, $u, $k['ref']);
            cek($w !== null && !kka_sama($w, (float)$k['harap']), "{$s['no']}: data uji " . ($i + 1) . " mengubah hasil");
        }
    }
}

/* ---------- 3. penilaian per butir ---------- */
$C = json_decode(file_get_contents(__DIR__ . '/kasus-nilai.json'), true);
$nilaiSatu = fn(array $s, $x) => kka_nilai(kka_bersih([(string)$s['no'] => $x]), [$s])['benar'] === 1;
foreach ($soal as $s) {
    $no = (string)$s['no'];
    if ($s['tipe'] === 'pg') {
        cek($nilaiSatu($s, $s['kunci']), "$no: kunci {$s['kunci']} diterima");
        foreach (array_diff(['A', 'B', 'C', 'D'], [$s['kunci']]) as $x) cek(!$nilaiSatu($s, $x), "$no: $x ditolak");
        cek(!$nilaiSatu($s, null), "$no: kosong ditolak");
        cek(!$nilaiSatu($s, 'AB'), "$no: dua huruf ditolak");
        continue;
    }
    cek(isset($C[$no]), "$no: punya contoh jawaban");
    foreach ($C[$no]['benar'] ?? [] as $x) cek($nilaiSatu($s, $x), "$no: harus diterima " . json_encode($x, JSON_UNESCAPED_UNICODE));
    foreach ($C[$no]['salah'] ?? [] as $x) cek(!$nilaiSatu($s, $x), "$no: harus ditolak " . json_encode($x, JSON_UNESCAPED_UNICODE));
    cek(!$nilaiSatu($s, null), "$no: kosong ditolak");
}

/* ---------- 4. nilai total dan pembersihan ---------- */
$semua = [];
foreach ($soal as $s) $semua[(string)$s['no']] = $s['tipe'] === 'pg' ? $s['kunci'] : $C[(string)$s['no']]['benar'][0];
$n = kka_nilai(kka_bersih($semua));
cek($n['benar'] === 40 && $n['nilai'] == 100.0 && $n['isi'] === 40, "semua benar = 100 (dapat {$n['nilai']})");
$separuh = $semua;
foreach (range(1, 40, 2) as $i) unset($separuh[(string)$i]);
$n = kka_nilai(kka_bersih($separuh));
cek($n['benar'] === 20 && $n['nilai'] == 50.0 && $n['isi'] === 20, "20 benar = 50 (dapat {$n['nilai']})");
$n = kka_nilai(kka_bersih(['1' => 'C', '2' => 'B']));
cek($n['nilai'] == 2.5 && $n['benar'] === 1, 'satu benar = 2,5');
cek(kka_nilai([])['nilai'] == 0.0, 'kosong = 0');
// isian liar dibuang
$b = kka_bersih(['1' => 'E', '26' => ['B6' => '=1', 'A1' => 'curang', 'Z9' => 'x'], '31' => ['bukan teks'], '36' => ['promo' => ['u' => 'raksasa']], '40' => ['teks' => 99, 'musik' => 15], '99' => 'A', 'x' => 1]);
cek(!isset($b['1']) && $b['26'] === ['B6' => '=1'] && !isset($b['31']) && !isset($b['99']) && $b['36']['promo']['u'] === 'sedang' && $b['40']['teks'] === 4 && $b['40']['musik'] === 80 && $b['40']['narasi'] === 60, 'pembersihan jawaban liar');
cek(mb_strlen(kka_bersih(['26' => ['B6' => '=' . str_repeat('1+', 200) . '1']])['26']['B6']) === 120, 'isian sel dipotong 120');
// ID peserta
cek(kka_id_sah('9C-07') && kka_id_sah('8A-32') && !kka_id_sah('9C-../x') && !kka_id_sah('9C-7') && !kka_id_sah('9C-SITI'), 'validasi ID');

/* ---------- 5. antrean dan salinan naskah ---------- */
$c = glob(KKA_DIR . '/naskah-*.php') ?: [];
cek(count($c) === 1 && (include $c[0]) === json_decode(file_get_contents(KKA_SUMBER), true), 'salinan PHP naskah sama persis dengan JSON');
$pegang = [];
for ($i = 0; $i < KKA_SLOT; $i++) { $g = kka_gerbang(0.2); cek($g !== null, "gerbang: slot " . ($i + 1) . " didapat"); $pegang[] = $g; }
$t = microtime(true); $penuh = kka_gerbang(0.3);
cek($penuh === null && microtime(true) - $t < 1.0, 'gerbang penuh: dijawab sibuk setelah menunggu sebentar');
flock(array_pop($pegang), LOCK_UN);
cek(kka_gerbang(0.2) !== null, 'gerbang: slot yang dilepas bisa dipakai lagi');

echo "Tes PHP: $lulus lulus, " . count($gagal) . " gagal\n";
foreach ($gagal as $g) echo "  GAGAL: $g\n";
exit($gagal ? 1 : 0);
