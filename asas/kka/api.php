<?php
declare(strict_types=1);
/* API peserta ASAS KKA. Ringan: tanpa sesi, tanpa database.
   Aksi: info (GET), mulai, simpan, kirim. Semuanya aman diulang (idempoten).
   Kunci dan penilaian hanya di server (app/lib/kka_inti.php). */
require dirname(__DIR__, 2) . '/app/lib/kka_inti.php';

ignore_user_abort(true);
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
    error_log('[kka] ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    balas(['ok' => false, 'kode' => 'server'], 503);
});

$a = is_string($_GET['a'] ?? null) ? $_GET['a'] : '';
$set = kka_set();

if ($a === 'info') {   // untuk halaman masuk: daftar kelas, judul, durasi, pintu
    balas(['ok' => true, 'judul' => $set['judul'], 'durasi' => (int)$set['durasi'], 'kirim' => (int)$set['kirim'], 'kelas' => kka_kelas($set), 'buka' => (bool)$set['buka'], 'n' => count(kka_soal()),
        'bagian' => array_map(fn($b) => ['kode' => $b['kode'], 'judul' => $b['judul'], 'n' => $b['sampai'] - $b['dari'] + 1], kka_naskah()['bagian'] ?? [])]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') balas(['ok' => false, 'kode' => 'metode'], 405);
$mentah = (string)file_get_contents('php://input', false, null, 0, 32769);
if (strlen($mentah) > 32768) balas(['ok' => false, 'kode' => 'besar'], 413);
$in = json_decode($mentah, true, 8);
if (!is_array($in)) balas(['ok' => false, 'kode' => 'format'], 400);

// antrean: aksi tulis lewat gerbang; yang tidak kebagian tempat diminta mencoba lagi setelah jeda acak
$gerbang = kka_gerbang();
if ($gerbang === null) { header('Retry-After: ' . random_int(3, 10)); balas(['ok' => false, 'kode' => 'sibuk'], 503); }

$teks = fn(string $k): string => is_string($in[$k] ?? null) ? $in[$k] : '';
$d = $teks('d');
if (!preg_match('/^[a-f0-9]{32}$/', $d)) balas(['ok' => false, 'kode' => 'format'], 400);
$sidik = hash('sha256', $d);

/** Data untuk menyamakan perangkat dengan server. */
function info(array $p, array $set, bool $penuh = false): array
{
    $o = ['ok' => true, 'id' => $p['id'], 'akhir' => kka_akhir($p, $set), 'buka' => kka_boleh_kirim($p, $set), 'soal' => kka_terbit(), 'v' => $p['v'], 'selesai' => $p['selesai'], 'bukti' => $p['bukti']];
    if ($penuh) $o += ['nama' => $p['nama'], 'kelas' => $p['kelas'], 'absen' => $p['absen'], 'j' => (object)$p['j'], 'mulai' => $p['mulai'], 'judul' => $set['judul']];
    if ($p['selesai'] && $set['lihat_nilai']) $o['nilai'] = kka_nilai($p['j'])['nilai'];
    return $o;
}
function simpan(array $p): void
{
    if (!asas_tulis(kka_f($p['id']), $p)) throw new RuntimeException('Gagal menulis ' . $p['id']);
}

if ($a === 'mulai') {
    $kelas = strtoupper($teks('kelas'));
    $nama = mb_strtoupper((string)preg_replace('/\s+/u', ' ', (string)preg_replace("/[^\p{L} .'’-]/u", '', $teks('nama'))), 'UTF-8');
    $nama = mb_substr(trim(ltrim(trim($nama), "-.'’ ")), 0, 60);
    $absen = is_int($in['absen'] ?? null) ? $in['absen'] : (int)$teks('absen');
    $id = $kelas . '-' . sprintf('%02d', $absen);
    if (!in_array($kelas, kka_kelas($set), true) || $absen < 1 || $absen > 50 || mb_strlen($nama) < 3 || !kka_id_sah($id)) tolak('data');
    asas_kunci('kka-' . $id, function () use ($id, $nama, $kelas, $absen, $sidik, $set): void {
        $p = asas_baca(kka_f($id));
        if ($p === null) {
            if (!$set['buka']) tolak('tutup');
            $p = ['id' => $id, 'nama' => $nama, 'kelas' => $kelas, 'absen' => $absen, 'kunci' => $sidik, 'mulai' => time(),
                'j' => [], 'v' => 0, 'simpan' => time(), 'selesai' => null, 'bukti' => null];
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
if (!kka_id_sah($id)) balas(['ok' => false, 'kode' => 'format'], 400);
$tangani = function (callable $fn) use ($id, $sidik): void {
    if (!is_file(kka_f($id))) tolak('hilang');
    asas_kunci('kka-' . $id, function () use ($id, $sidik, $fn): void {
        $p = asas_baca(kka_f($id));
        if ($p === null) tolak('hilang');
        if ($p['kunci'] === null || !hash_equals($p['kunci'], $sidik)) tolak('pindah');
        $fn($p);
    });
};
$terima = function (array &$p) use ($in): bool {
    $v = is_int($in['v'] ?? null) ? $in['v'] : 0;
    if ($v <= $p['v'] || $v > 10000000) return false;     // paket lama yang datang terlambat tidak menimpa yang baru
    $p['j'] = kka_bersih(is_array($in['j'] ?? null) ? $in['j'] : []);
    $p['v'] = $v;
    $p['simpan'] = time();
    return true;
};

if ($a === 'simpan') $tangani(function (array $p) use ($set, $terima): void {
    if (!$p['selesai'] && time() <= kka_akhir($p, $set) + $set['toleransi'] * 60 && $terima($p)) simpan($p);
    balas(info($p, $set));
});

if ($a === 'kirim') $tangani(function (array $p) use ($set, $terima): void {
    if (!$p['selesai']) {
        $t = time();
        if ($t < kka_boleh_kirim($p, $set) - 2) tolak('belum', ['buka' => kka_boleh_kirim($p, $set), 'akhir' => kka_akhir($p, $set)]);
        if ($t <= kka_akhir($p, $set) + $set['toleransi'] * 60) $terima($p);   // lewat dari itu, yang dinilai simpanan terakhir
        $p['selesai'] = $t;
        $p['bukti'] = str_replace('-', '', $p['id']) . '-' . strtoupper(substr(hash('sha256', $p['id'] . $t . $p['kunci'] . json_encode($p['j'])), 0, 5));
        simpan($p);
    }
    balas(info($p, $set));
});

balas(['ok' => false, 'kode' => 'aksi'], 404);
