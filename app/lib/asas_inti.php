<?php
declare(strict_types=1);
/* Inti ujian ASAS, dipakai asas/api.php (peserta) dan panel admin.
   Sengaja TANPA database dan TANPA sesi: satu berkas JSON per peserta di storage/asas/peserta,
   jadi 128 siswa tidak pernah berebut koneksi MySQL maupun mengunci berkas yang sama. */

defined('ROOT') || define('ROOT', dirname(__DIR__, 2));
const ASAS_DIR = ROOT . '/storage/asas';
const ASAS_WEB = ROOT . '/asas';          // halaman IPS, data/, dan gambar/ di sini; halaman KKA di asas/kka/
const ASAS_KELAS = ['7A', '7B', '7C', '7D'];
const ASAS_ABSEN_MAKS = 50;

function asas_baca(string $f): ?array
{
    $s = @file_get_contents($f);
    if ($s === false || $s === '') return null;
    $d = json_decode($s, true);
    return is_array($d) ? $d : null;
}
/** Tulis atomik: berkas lama tetap utuh sampai yang baru lengkap. */
function asas_tulis(string $f, array $d, int $flag = 0): bool
{
    $s = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | $flag);
    if ($s === false) return false;
    $dir = dirname($f);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) return false;
    $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $s) !== strlen($s) || !@rename($tmp, $f)) { @unlink($tmp); return false; }
    return true;
}
/** Jalankan fungsi sambil memegang kunci milik satu nama saja (bukan kunci global). */
function asas_kunci(string $nama, callable $fn)
{
    $dir = ASAS_DIR . '/kunci';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $h = @fopen($dir . '/' . $nama, 'c');
    if (!$h || !flock($h, LOCK_EX)) throw new RuntimeException('Tidak bisa mengunci ' . $nama);
    try { return $fn(); } finally { flock($h, LOCK_UN); fclose($h); }
}

/* ---------- pengaturan dan soal ---------- */
function asas_set(): array
{
    return (asas_baca(ASAS_DIR . '/set.json') ?? []) + [
        'judul' => 'ASAS IPS Kelas 7', 'buka' => false, 'durasi' => 90, 'kirim' => 75, 'toleransi' => 15,
        'pgk' => 'tepat', 'acak' => false, 'lihat_nilai' => false, 'ver' => '',
    ];
}
function asas_soal(): array
{
    $s = asas_baca(ASAS_DIR . '/soal.json');
    if ($s !== null) return $s;
    $s = asas_baca(ROOT . '/app/data/asas-soal.json') ?? [];
    if ($s) asas_tulis(ASAS_DIR . '/soal.json', $s);
    return $s;
}
/** Simpan soal (opsional) lalu terbitkan salinan TANPA kunci dan hint sebagai berkas statis bernama acak. */
function asas_terbit(?array $soal = null): string
{
    return asas_kunci('terbit', function () use ($soal): string {
        if ($soal !== null && !asas_tulis(ASAS_DIR . '/soal.json', array_values($soal))) throw new RuntimeException('Soal gagal disimpan.');
        $isi = array_map(fn($s) => ['id' => (int)$s['id'], 'p' => $s['tipe'] === 'pgk' ? 1 : 0, 't' => $s['teks'], 'o' => $s['opsi'], 'g' => $s['gambar'] ?? null], asas_soal());
        $ver = bin2hex(random_bytes(8));
        if (!asas_tulis(ASAS_WEB . "/data/soal-$ver.json", $isi)) throw new RuntimeException('Berkas soal peserta gagal dibuat.');
        $set = asas_set();
        $set['ver'] = $ver;
        if (!asas_tulis(ASAS_DIR . '/set.json', $set)) throw new RuntimeException('Pengaturan gagal disimpan.');
        $lama = glob(ASAS_WEB . '/data/soal-*.json') ?: [];   // sisakan beberapa versi untuk peserta yang belum sinkron
        usort($lama, fn($a, $b) => filemtime($b) <=> filemtime($a));
        foreach (array_slice($lama, 5) as $f) if (basename($f) !== "soal-$ver.json") @unlink($f);
        return $ver;
    });
}
function asas_set_simpan(array $ubah): void
{
    asas_kunci('terbit', function () use ($ubah): void {
        if (!asas_tulis(ASAS_DIR . '/set.json', $ubah + asas_set())) throw new RuntimeException('Pengaturan gagal disimpan.');
    });
}

/* ---------- peserta ---------- */
function asas_id_sah(string $id): bool
{
    return preg_match('/^(7[A-D])-(\d{2})$/', $id, $m) === 1 && in_array($m[1], ASAS_KELAS, true) && (int)$m[2] >= 1 && (int)$m[2] <= ASAS_ABSEN_MAKS;
}
function asas_f(string $id): string { return ASAS_DIR . '/peserta/' . $id . '.json'; }
function asas_peserta(string $id): ?array { return asas_id_sah($id) ? asas_baca(asas_f($id)) : null; }
function asas_semua(): array
{
    $o = [];
    foreach (glob(ASAS_DIR . '/peserta/*.json') ?: [] as $f) if ($d = asas_baca($f)) $o[] = $d;
    usort($o, fn($a, $b) => strcmp($a['id'], $b['id']));
    return $o;
}
/** Batas waktu dihitung dari pengaturan, jadi admin bisa menambah durasi saat ujian berjalan. */
function asas_batas(array $p, array $set): array
{
    return ['buka' => $p['mulai'] + (int)$set['kirim'] * 60, 'akhir' => $p['mulai'] + (int)$set['durasi'] * 60];
}
function asas_status(array $p, array $set): string
{
    if ($p['selesai']) return 'selesai';
    $t = time() - asas_batas($p, $set)['akhir'];
    return $t < 0 ? 'mengerjakan' : ($t <= $set['toleransi'] * 60 ? 'menunggu' : 'habis');
}
/** Nilai 0-100. Mode PGK: tepat = semua kunci harus pas; parsial = (benar - salah) / jumlah kunci. */
function asas_nilai(array $jawab, array $soal, string $mode): array
{
    $poin = 0.0; $benar = 0; $isi = 0; $per = [];
    foreach ($soal as $s) {
        $j = (string)($jawab[$s['id']] ?? '');
        $x = 0.0;
        if ($j !== '') {
            $isi++;
            if ($j === $s['kunci']) $x = 1.0;
            elseif ($s['tipe'] === 'pgk' && $mode === 'parsial') {
                $b = count(array_intersect(str_split($j), str_split($s['kunci'])));
                $x = max(0, ($b - (strlen($j) - $b)) / strlen($s['kunci']));
            }
        }
        if ($x >= 1) $benar++;
        $poin += $x;
        $per[$s['id']] = $x;
    }
    return ['nilai' => $soal ? round($poin / count($soal) * 100, 2) : 0, 'benar' => $benar, 'isi' => $isi, 'per' => $per];
}
