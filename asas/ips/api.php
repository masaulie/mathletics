<?php
declare(strict_types=1);
/* API peserta ASAS. Ringan: tanpa sesi, tanpa database, balasan di bawah 1 KB.
   Aksi: mulai, simpan, pu (power-up), kirim. Semuanya aman diulang (idempoten). */
require dirname(__DIR__, 2) . '/app/lib/asas_inti.php';

ignore_user_abort(true);   // penyimpanan tetap tuntas walau koneksi siswa putus di tengah jalan
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function balas(array $d, int $kode = 200): never
{
    http_response_code($kode);
    echo json_encode($d + ['now' => time()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function tolak(string $kode, array $x = []): never { balas(['ok' => false, 'kode' => $kode] + $x); }

set_exception_handler(function (Throwable $e): void {
    error_log('[asas] ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    balas(['ok' => false, 'kode' => 'server'], 503);
});

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') balas(['ok' => false, 'kode' => 'metode'], 405);
$mentah = (string)file_get_contents('php://input', false, null, 0, 16385);
if (strlen($mentah) > 16384) balas(['ok' => false, 'kode' => 'besar'], 413);
$in = json_decode($mentah, true, 6);
if (!is_array($in)) balas(['ok' => false, 'kode' => 'format'], 400);

$teks = fn(string $k): string => is_string($in[$k] ?? null) ? $in[$k] : '';
$d = $teks('d');
if (!preg_match('/^[a-f0-9]{32}$/', $d)) balas(['ok' => false, 'kode' => 'format'], 400);
$sidik = hash('sha256', $d);

/** Data yang dibutuhkan perangkat untuk menyamakan diri dengan server. */
function info(array $p, array $set, bool $penuh = false): array
{
    $b = asas_batas($p, $set);
    $o = ['ok' => true, 'id' => $p['id'], 'akhir' => $b['akhir'], 'buka' => $b['buka'], 'soal' => $set['ver'], 'v' => $p['v'], 'selesai' => $p['selesai'], 'bukti' => $p['bukti']];
    if ($penuh) $o += ['nama' => $p['nama'], 'j' => (object)$p['j'], 'r' => $p['r'], 'pu' => (object)$p['pu'], 'acak' => (bool)$set['acak'], 'judul' => $set['judul'], 'mulai' => $p['mulai']];
    if ($p['selesai'] && $set['lihat_nilai']) $o['nilai'] = asas_nilai($p['j'], asas_soal(), $set['pgk'])['nilai'];
    return $o;
}
function bersih_jawaban($x): array
{
    $o = [];
    if (is_array($x)) foreach ($x as $k => $v) {
        if (count($o) >= 150) break;
        if (preg_match('/^\d{1,4}$/', (string)$k) && is_string($v) && preg_match('/^A?B?C?D?$/', $v) && $v !== '') $o[(int)$k] = $v;
    }
    return $o;
}
function bersih_ragu($x): array
{
    return is_array($x) ? array_slice(array_values(array_unique(array_filter($x, fn($v) => is_int($v) && $v > 0 && $v < 10000))), 0, 150) : [];
}
function simpan(array $p): void
{
    if (!asas_tulis(asas_f($p['id']), $p)) throw new RuntimeException('Gagal menulis ' . $p['id']);
}

$a = is_string($_GET['a'] ?? null) ? $_GET['a'] : '';
$set = asas_set();

if ($a === 'mulai') {
    $kelas = $teks('kelas');
    $absen = (int)($in['absen'] ?? 0);
    $nama = mb_strtoupper((string)preg_replace('/\s+/u', ' ', (string)preg_replace("/[^\p{L} .'’-]/u", '', $teks('nama'))), 'UTF-8');
    $nama = mb_substr(ltrim(trim($nama), "-.'’ "), 0, 60);
    $id = $kelas . '-' . sprintf('%02d', $absen);
    if (!asas_id_sah($id) || mb_strlen($nama) < 3) tolak('data');
    if ($set['ver'] === '' || !is_file(ASAS_WEB . "/data/soal-{$set['ver']}.json")) $set['ver'] = asas_terbit();
    asas_kunci($id, function () use ($id, $nama, $kelas, $absen, $sidik, $set): void {
        $p = asas_baca(asas_f($id));
        if ($p === null) {
            if (!$set['buka']) tolak('tutup');
            $p = ['id' => $id, 'nama' => $nama, 'kelas' => $kelas, 'absen' => $absen, 'kunci' => $sidik, 'mulai' => time(),
                'j' => [], 'r' => [], 'v' => 0, 'pu' => [], 'simpan' => time(), 'selesai' => null, 'bukti' => null];
            simpan($p);
        } elseif ($p['kunci'] === null) {          // admin sudah mengizinkan pindah perangkat
            $p['kunci'] = $sidik;
            simpan($p);
        } elseif (!hash_equals($p['kunci'], $sidik)) {
            tolak('dipakai', ['inisial' => mb_substr($p['nama'], 0, 3) . '***']);
        }
        balas(info($p, $set, true));
    });
}

$id = $teks('id');
if (!asas_id_sah($id)) balas(['ok' => false, 'kode' => 'format'], 400);
$tangani = function (callable $fn) use ($id, $sidik): void {
    if (!is_file(asas_f($id))) tolak('hilang');
    asas_kunci($id, function () use ($id, $sidik, $fn): void {
        $p = asas_baca(asas_f($id));
        if ($p === null) tolak('hilang');
        if ($p['kunci'] === null || !hash_equals($p['kunci'], $sidik)) tolak('pindah');
        $fn($p);
    });
};
$terima = function (array &$p) use ($in): bool {
    $v = is_int($in['v'] ?? null) ? $in['v'] : 0;
    if ($v <= $p['v'] || $v > 1000000) return false;     // paket lama yang datang terlambat tidak menimpa yang baru
    $p['j'] = bersih_jawaban($in['j'] ?? null);
    $p['r'] = bersih_ragu($in['r'] ?? null);
    $p['v'] = $v;
    $p['simpan'] = time();
    return true;
};

if ($a === 'simpan') $tangani(function (array $p) use ($set, $terima): void {
    $b = asas_batas($p, $set);
    if (!$p['selesai'] && time() <= $b['akhir'] + $set['toleransi'] * 60 && $terima($p)) simpan($p);
    balas(info($p, $set));
});

if ($a === 'kirim') $tangani(function (array $p) use ($set, $terima): void {
    if (!$p['selesai']) {
        $b = asas_batas($p, $set);
        $t = time();
        if ($t < $b['buka'] - 2) tolak('belum', ['buka' => $b['buka'], 'akhir' => $b['akhir']]);
        if ($t <= $b['akhir'] + $set['toleransi'] * 60) $terima($p);   // lewat dari itu, yang dinilai simpanan terakhir
        $p['selesai'] = $t;
        $p['bukti'] = str_replace('-', '', $p['id']) . '-' . strtoupper(substr(hash('sha256', $p['id'] . $t . $p['kunci'] . json_encode($p['j'])), 0, 5));
        simpan($p);
    }
    balas(info($p, $set));
});

if ($a === 'pu') $tangani(function (array $p) use ($set, $in, $teks): void {
    $jenis = $teks('p');
    $sid = (int)($in['s'] ?? 0);
    if (!in_array($jenis, ['lima', 'tanya', 'salah'], true)) tolak('format');
    if (isset($p['pu'][$jenis])) balas(['ok' => true, 'pu' => (object)$p['pu']]);   // sudah terpakai: kirim ulang hasil yang sama
    if ($p['selesai'] || time() > asas_batas($p, $set)['akhir']) tolak('habis');
    $s = null;
    foreach (asas_soal() as $x) if ((int)$x['id'] === $sid) { $s = $x; break; }
    if (!$s) tolak('soal');
    $hasil = ['s' => $sid];
    if ($jenis === 'tanya') {
        if (trim((string)$s['hint']) === '') tolak('tanpa_hint');
        $hasil['h'] = $s['hint'];
    } else {
        $lain = $jenis === 'lima' ? 'salah' : 'lima';
        if ($jenis === 'lima' && $s['tipe'] === 'pgk') tolak('pgk');
        if (isset($p['pu'][$lain]) && $p['pu'][$lain]['s'] === $sid) tolak('dobel');   // digabung di satu soal akan membocorkan jawaban
        $salah = array_values(array_diff(['A', 'B', 'C', 'D'], str_split($s['kunci'])));
        if (!$salah) tolak('soal');
        shuffle($salah);
        $hasil['x'] = array_slice($salah, 0, $jenis === 'lima' ? 2 : 1);
        sort($hasil['x']);
    }
    $p['pu'][$jenis] = $hasil;
    simpan($p);
    balas(['ok' => true, 'pu' => (object)$p['pu']]);
});

balas(['ok' => false, 'kode' => 'aksi'], 404);
