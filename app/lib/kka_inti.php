<?php
declare(strict_types=1);
/* Inti ujian ASAS Koding dan Kecerdasan Artifisial (KKA), dipakai asas/kka/api.php (asas.mathletics.id/kka) dan panel admin.
   Pola sama dengan ASAS IPS: tanpa database, tanpa sesi, satu berkas JSON per peserta.
   Data terpisah total dari IPS (storage/asas/kka), jadi hasil IPS tidak tersentuh.
   Kunci jawaban dan penilaian hanya ada di server; peserta menerima salinan soal tanpa kunci. */

require_once __DIR__ . '/asas_inti.php';
require_once __DIR__ . '/kka_rumus.php';

const KKA_DIR = ASAS_DIR . '/kka';
const KKA_WEB = ASAS_WEB;                 // naskah terbit di asas/data; halaman KKA di asas/kka/
const KKA_SUMBER = ROOT . '/app/data/kka-soal.json';
/** Bawaan yang bisa diubah dari panel admin. Durasi bawaan diambil dari kka-soal.json ("durasi"). */
const KKA_KELAS_BAWAAN = '8A, 8B, 8C, 8D, 9C, 9D';
const KKA_TOLERANSI = 10;
/** Permintaan siswa yang diproses bersamaan. Hosting bersama biasanya memberi 20-an proses; sisanya untuk panel admin dan IPS. */
const KKA_SLOT = 8;   // menit tambahan untuk menerima kiriman HP yang sinyalnya putus

/* ---------- naskah ---------- */
function kka_naskah(): array
{
    static $n = null;
    if ($n !== null) return $n;
    // Salinan PHP dari naskah: dibaca dari OPcache tanpa mengurai JSON 34 KB di tiap permintaan simpan.
    // Nama berkas memuat waktu ubah dan ukuran naskah, jadi otomatis dibuat ulang bila soal diedit.
    $st = @stat(KKA_SUMBER);
    $c = $st ? KKA_DIR . '/naskah-' . $st['mtime'] . '-' . $st['size'] . '.php' : '';
    if ($c !== '' && is_file($c)) { $x = @include $c; if (is_array($x) && !empty($x['soal'])) return $n = $x; }
    $n = asas_baca(KKA_SUMBER);
    if (!$n || empty($n['soal'])) throw new RuntimeException('Naskah KKA tidak terbaca: ' . KKA_SUMBER);
    if ($c !== '') {
        if (!is_dir(KKA_DIR)) @mkdir(KKA_DIR, 0755, true);
        $tmp = $c . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, "<?php\nreturn " . var_export($n, true) . ";\n") !== false && @rename($tmp, $c)) {
            foreach (glob(KKA_DIR . '/naskah-*.php') ?: [] as $f) if ($f !== $c) @unlink($f);
        } else @unlink($tmp);
    }
    return $n;
}
/**
 * Gerbang antrean: paling banyak KKA_SLOT permintaan diproses bersamaan. Sisanya menunggu sebentar
 * di sini; bila masih penuh, dijawab "sibuk" dan HP mencoba lagi setelah jeda acak. Ini menjaga
 * proses PHP (entry process) hosting bersama tidak habis saat 300 siswa menyimpan bersamaan.
 * Kunci flock dilepas otomatis oleh sistem saat proses selesai, walaupun PHP berhenti mendadak.
 */
function kka_gerbang(float $tunggu = 1.5)
{
    $dir = ASAS_DIR . '/kunci';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $batas = microtime(true) + $tunggu;
    $mulai = random_int(0, KKA_SLOT - 1);
    do {
        for ($i = 0; $i < KKA_SLOT; $i++) {
            $h = @fopen($dir . '/slot-' . (($mulai + $i) % KKA_SLOT), 'c');
            if ($h && flock($h, LOCK_EX | LOCK_NB)) return $h;   // dipegang sampai skrip selesai
            if ($h) fclose($h);
        }
        usleep(random_int(40000, 120000));
    } while (microtime(true) < $batas);
    return null;
}
function kka_soal(): array { return kka_naskah()['soal']; }
function kka_soal_no(int $no): ?array { foreach (kka_soal() as $s) if ((int)$s['no'] === $no) return $s; return null; }

/** Salinan untuk peserta: tanpa kunci dan tanpa data uji. */
function kka_publik(): array
{
    $n = kka_naskah();
    $n['soal'] = array_map(function ($s) { unset($s['kunci'], $s['uji']); return $s; }, $n['soal']);
    return $n;
}
/** Versi soal = sidik isi salinan publik. Berkas dibuat ulang otomatis bila naskah berubah. */
function kka_terbit(): string
{
    $st = @stat(KKA_SUMBER);
    $tanda = $st ? $st['mtime'] . '-' . $st['size'] : '';
    $c = asas_baca(KKA_DIR . '/terbit.json');
    if ($c && $c['tanda'] === $tanda && is_file(KKA_WEB . '/data/kka-' . $c['ver'] . '.json')) return $c['ver'];
    return asas_kunci('kka-terbit', function () use ($tanda): string {
        $isi = json_encode(kka_publik(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ver = substr(md5($isi), 0, 16);
        $f = KKA_WEB . '/data/kka-' . $ver . '.json';   // awalan kka- agar tidak tersapu pembersihan berkas soal-* milik IPS
        if (!is_file($f) && !asas_tulis($f, kka_publik())) throw new RuntimeException('Berkas soal peserta KKA gagal dibuat.');
        asas_tulis(KKA_DIR . '/terbit.json', ['tanda' => $tanda, 'ver' => $ver]);
        $lama = glob(KKA_WEB . '/data/kka-*.json') ?: [];
        usort($lama, fn($a, $b) => filemtime($b) <=> filemtime($a));
        foreach (array_slice($lama, 5) as $x) if (basename($x) !== basename($f)) @unlink($x);
        return $ver;
    });
}

/* ---------- pengaturan ---------- */
function kka_set(): array
{
    $n = kka_naskah();
    $s = asas_baca(KKA_DIR . '/set.json') ?? [];
    if ($s && !isset($s['kirim'])) unset($s['durasi'], $s['kelas']);   // pengaturan versi awal (kelas 7/9, 60 menit): pakai bawaan baru
    return $s + [
        'judul' => $n['judul'], 'buka' => false, 'durasi' => (int)($n['durasi'] ?? 90), 'kirim' => (int)($n['kirim'] ?? 0), 'toleransi' => KKA_TOLERANSI,
        'kelas' => KKA_KELAS_BAWAAN, 'lihat_nilai' => false,
    ];
}
function kka_set_simpan(array $ubah): void
{
    asas_kunci('kka-set', function () use ($ubah): void {
        if (!asas_tulis(KKA_DIR . '/set.json', $ubah + kka_set())) throw new RuntimeException('Pengaturan KKA gagal disimpan.');
    });
}
function kka_kelas(?array $set = null): array
{
    $set ??= kka_set();
    $o = [];
    foreach (preg_split('/[\s,;]+/', strtoupper((string)$set['kelas'])) as $k) if (preg_match('/^[0-9]{1,2}[A-Z]{0,2}$/', $k)) $o[$k] = true;
    return array_keys($o);
}

/* ---------- peserta ---------- */
/** ID peserta = kelas + nomor absen dua digit, misalnya 8A-07 (sama seperti ASAS IPS). */
function kka_id_sah(string $id): bool { return preg_match('/^[0-9]{1,2}[A-Z]{1,2}-[0-9]{2}$/', $id) === 1; }
function kka_f(string $id): string { return KKA_DIR . '/peserta/' . $id . '.json'; }
function kka_peserta(string $id): ?array { return kka_id_sah($id) ? asas_baca(kka_f($id)) : null; }
function kka_semua(): array
{
    $o = [];
    foreach (glob(KKA_DIR . '/peserta/*.json') ?: [] as $f) if ($d = asas_baca($f)) $o[] = $d;
    usort($o, fn($a, $b) => [$a['kelas'], $a['absen'] ?? 0] <=> [$b['kelas'], $b['absen'] ?? 0]);
    return $o;
}
function kka_akhir(array $p, array $set): int { return (int)$p['mulai'] + (int)$set['durasi'] * 60; }
/** Saat tombol Kumpulkan terbuka: menit ke-'kirim' sejak mulai, tidak lewat dari batas waktu. */
function kka_boleh_kirim(array $p, array $set): int { return min(kka_akhir($p, $set), (int)$p['mulai'] + (int)$set['kirim'] * 60); }
function kka_status(array $p, array $set): string
{
    if ($p['selesai']) return 'selesai';
    $t = time() - kka_akhir($p, $set);
    return $t < 0 ? 'mengerjakan' : ($t <= $set['toleransi'] * 60 ? 'menunggu' : 'habis');
}

/* ---------- jawaban: pembersihan, terisi, benar ---------- */
const KKA_UKURAN = ['kecil', 'sedang', 'besar'];
const KKA_TEBAL = ['tipis', 'tebal'];
const KKA_WARNA = ['kuning', 'krem', 'putih', 'cokelat'];

function kka_teks_normal(string $s): string { return trim((string)preg_replace('/\s+/u', ' ', mb_strtoupper($s, 'UTF-8'))); }
function kka_kode_normal(string $s): string { return (string)preg_replace('/\s+/u', '', $s); }

/** Saring satu jawaban sesuai jenis soal. null = buang (dianggap kosong). */
function kka_bersih_satu(array $s, $x)
{
    switch ($s['tipe']) {
        case 'pg':
            return is_string($x) && in_array($x, ['A', 'B', 'C', 'D'], true) ? $x : null;
        case 'sheet':
            if (!is_array($x)) return null;
            $o = [];
            foreach ($s['isian'] as $a) if (isset($x[$a]) && is_string($x[$a]) && trim($x[$a]) !== '') $o[$a] = mb_substr(trim($x[$a]), 0, 120);
            return $o ?: null;
        case 'roda': case 'keypad': case 'cermin':
            if (!is_string($x)) return null;
            $x = mb_substr((string)preg_replace('/[\x00-\x1F\x7F]/u', '', $x), 0, 60);
            return trim($x) === '' ? null : $x;
        case 'poster':
            if (!is_array($x)) return null;
            $o = [];
            foreach (['promo', 'menu', 'harga'] as $e) {
                $u = $x[$e]['u'] ?? 'sedang'; $t = $x[$e]['t'] ?? 'tipis';
                $o[$e] = ['u' => in_array($u, KKA_UKURAN, true) ? $u : 'sedang', 't' => in_array($t, KKA_TEBAL, true) ? $t : 'tipis'];
            }
            return $o;
        case 'menu':
            if (!is_array($x)) return null;
            $kel = [];
            foreach ($s['item'] as $i) { $g = $x['kel'][$i] ?? null; if (in_array($g, ['makan', 'minum'], true)) $kel[$i] = $g; }
            $w = $x['warna'] ?? 'kuning'; $h = $x['huruf'] ?? 4;
            return ['kel' => $kel, 'warna' => in_array($w, KKA_WARNA, true) ? $w : 'kuning', 'huruf' => is_int($h) && $h >= 1 && $h <= 5 ? $h : 4];
        case 'klip':
            if (!is_array($x)) return null;
            $ids = array_column($s['klip'], 'id');
            $o = array_values(array_unique(array_filter($x, fn($v) => is_string($v) && in_array($v, $ids, true))));
            return $o ? array_slice($o, 0, count($ids)) : null;
        case 'durasi':
            if (!is_array($x)) return null;
            $o = [];
            foreach ($s['bagian'] as $b) if (isset($x[$b['id']]) && in_array($x[$b['id']], $b['v'], true)) $o[$b['id']] = $x[$b['id']];
            return $o ?: null;
        case 'audio':
            if (!is_array($x)) return null;
            $maks = (int)$s['panjang'] - (int)$s['teks']['durasi'];
            $aw = $s['awal'] ?? ['musik' => 100, 'narasi' => 100];
            $t = $x['teks'] ?? $s['teks']['mulai']; $m = $x['musik'] ?? $aw['musik']; $n = $x['narasi'] ?? $aw['narasi'];
            $ok = fn($v) => is_int($v) && $v >= 0 && $v <= 100 && $v % 10 === 0;
            return ['teks' => is_int($t) && $t >= 0 && $t <= $maks ? $t : (int)$s['teks']['mulai'], 'musik' => $ok($m) ? $m : (int)$aw['musik'], 'narasi' => $ok($n) ? $n : (int)$aw['narasi']];
    }
    return null;
}
function kka_bersih(array $j): array
{
    $o = [];
    foreach (kka_soal() as $s) {
        $k = (string)$s['no'];
        if (!array_key_exists($k, $j)) continue;
        $x = kka_bersih_satu($s, $j[$k]);
        if ($x !== null) $o[$k] = $x;
    }
    return $o;
}

/** Isi lembar siswa: data tetap + isian siswa (+ data uji yang menimpa data tetap). */
function kka_lembar(array $s, array $isian, array $uji = []): array
{
    $isi = $s['sel'];
    foreach ($uji as $a => $v) $isi[$a] = $v;
    foreach ($s['isian'] as $a) if (isset($isian[$a])) $isi[$a] = $isian[$a];
    return $isi;
}
/** Penilaian satu sel jawaban spreadsheet. */
function kka_sel_benar(array $s, array $isian, string $a): bool
{
    $k = $s['kunci'][$a];
    $in = (string)($isian[$a] ?? '');
    if ($in === '') return false;
    if (array_key_exists('nilai', $k)) {
        $v = kka_hitung(kka_lembar($s, $isian), $s['kolom'], $s['baris'])[$a]['v'] ?? null;
        return is_float($v) && kka_sama($v, (float)$k['nilai']);
    }
    // harus rumus, dan nilainya harus mengikuti data: dicek pada data asli dan pada data uji yang diubah diam-diam
    if (!str_starts_with(ltrim($in), '=')) return false;
    if (!empty($k['fungsi']) && !in_array($k['fungsi'], kka_fungsi_dipakai($in), true)) return false;
    foreach (array_merge([[]], $s['uji'] ?? []) as $uji) {
        $h = kka_hitung(kka_lembar($s, $isian, $uji), $s['kolom'], $s['baris']);
        $v = $h[$a]['v'] ?? null;
        $r = kka_acuan($s, $isian, $uji, $k['ref']);
        if (!is_float($v) || $r === null || !kka_sama($v, $r)) return false;
    }
    return true;
}
/** Nilai rumus acuan dihitung di lembar yang sama (acuan boleh merujuk isian siswa, mis. AVERAGE(B2:B5) di soal 28). */
function kka_acuan(array $s, array $isian, array $uji, string $ref): ?float
{
    $isi = kka_lembar($s, $isian, $uji);
    $kol = (int)$s['kolom'] + 1;                    // taruh acuan di kolom tambahan agar tidak mengganggu sel lain
    $isi[kka_nama_sel($kol, 1)] = $ref;
    $v = kka_hitung($isi, $kol, (int)$s['baris'])[kka_nama_sel($kol, 1)]['v'] ?? null;
    return is_float($v) ? $v : null;
}
function kka_poster_luber(array $x): bool { return $x['menu']['u'] === 'besar' || $x['harga']['u'] === 'besar'; }
function kka_benar(array $s, $x): bool
{
    if ($x === null) return false;
    $k = $s['kunci'];
    switch ($s['tipe']) {
        case 'pg': return $x === $k;
        case 'sheet':
            foreach ($s['jawab'] as $a) if (!kka_sel_benar($s, $x, $a)) return false;
            return true;
        case 'roda': case 'cermin': return kka_teks_normal($x) === kka_teks_normal($k);
        case 'keypad': return $s['mode'] === 'angka' ? kka_kode_normal($x) === kka_kode_normal($k) : kka_teks_normal($x) === kka_teks_normal($k);
        case 'poster':
            if (kka_poster_luber($x)) return false;
            foreach ($k as $e => $syarat) foreach ($syarat as $p => $v) if ($x[$e][$p] !== $v) return false;
            return true;
        case 'menu':
            foreach ($k['kel'] as $i => $g) if (($x['kel'][$i] ?? null) !== $g) return false;
            return $x['warna'] === $k['warna'] && in_array($x['huruf'], $k['huruf'], true);
        case 'klip': return $x === $k;
        case 'durasi':
            foreach ($k as $b => $v) if (($x[$b] ?? null) !== $v) return false;
            return true;
        case 'audio':
            return $x['teks'] === $k['teks'] && $x['musik'] >= $k['musik'][0] && $x['musik'] <= $k['musik'][1] && (is_array($k['narasi']) ? $x['narasi'] >= $k['narasi'][0] && $x['narasi'] <= $k['narasi'][1] : $x['narasi'] === $k['narasi']);
    }
    return false;
}
/** Nilai = jumlah butir benar x poin (2,5). Tanpa poin parsial. */
function kka_nilai(array $j, ?array $soal = null): array
{
    $soal ??= kka_soal();
    $poin = (float)(kka_naskah()['poin'] ?? 2.5);
    $per = []; $benar = 0; $isi = 0;
    foreach ($soal as $s) {
        $x = $j[(string)$s['no']] ?? null;
        if ($x !== null) $isi++;
        $b = kka_benar($s, $x);
        if ($b) $benar++;
        $per[$s['no']] = $b ? 1 : 0;
    }
    return ['nilai' => round($benar * $poin, 2), 'benar' => $benar, 'isi' => $isi, 'per' => $per];
}

/** Jawaban dalam kalimat pendek untuk guru (panel admin dan CSV). */
function kka_ringkas($s, $x): string
{
    if ($x === null) return '';
    switch ($s['tipe']) {
        case 'pg': return $x;
        case 'sheet': $o = []; foreach ($x as $a => $v) $o[] = $a . ': ' . $v; return implode(' | ', $o);
        case 'roda': case 'keypad': case 'cermin': return $x;
        case 'poster': return implode(', ', array_map(fn($e) => $e . ' ' . $x[$e]['u'] . ' ' . $x[$e]['t'], ['promo', 'menu', 'harga']));
        case 'menu':
            $mk = array_keys(array_filter($x['kel'], fn($g) => $g === 'makan')); $mn = array_keys(array_filter($x['kel'], fn($g) => $g === 'minum'));
            return 'Makanan: ' . (implode(', ', $mk) ?: '-') . ' | Minuman: ' . (implode(', ', $mn) ?: '-') . ' | harga ' . $x['warna'] . ' | ' . $x['huruf'] . ' huruf';
        case 'klip': $t = array_column($s['klip'], 't', 'id'); return implode(' > ', array_map(fn($i) => $t[$i], $x));
        case 'durasi': $o = []; $jml = 0; foreach ($s['bagian'] as $b) { $v = $x[$b['id']] ?? null; $o[] = $b['t'] . ' ' . ($v ?? '-'); $jml += (int)$v; } return implode(', ', $o) . ' = ' . $jml . ' dtk';
        case 'audio': return 'teks detik ' . $x['teks'] . ', musik ' . $x['musik'] . '%, narasi ' . $x['narasi'] . '%';
    }
    return json_encode($x, JSON_UNESCAPED_UNICODE) ?: '';
}
/** Kunci dalam kalimat pendek. */
function kka_ringkas_kunci(array $s): string
{
    $k = $s['kunci'];
    switch ($s['tipe']) {
        case 'sheet': $o = []; foreach ($s['jawab'] as $a) $o[] = $a . (isset($k[$a]['nilai']) ? ' = ' . $k[$a]['nilai'] : ' rumus ' . $k[$a]['ref'] . (empty($k[$a]['fungsi']) ? '' : ' (wajib ' . $k[$a]['fungsi'] . ')') . ' = ' . $k[$a]['harap']); return implode(' | ', $o);
        case 'poster': return 'promo besar tebal, menu sedang, harga sedang, tidak ada teks keluar';
        case 'menu': return 'Makanan: Bakso, Mi Ayam, Nasi Goreng | Minuman: Es Teh, Jus Jeruk, Es Campur | harga cokelat tua | 1-2 huruf';
        case 'klip': $t = array_column($s['klip'], 't', 'id'); return implode(' > ', array_map(fn($i) => $t[$i], $k));
        case 'durasi': return implode(', ', array_map(fn($b) => $b['t'] . ' ' . $k[$b['id']], $s['bagian'])) . ' = 60 dtk';
        case 'audio': return 'teks mulai detik ' . $k['teks'] . ', musik ' . $k['musik'][0] . '-' . $k['musik'][1] . '%, narasi ' . (is_array($k['narasi']) ? $k['narasi'][0] . '-' . $k['narasi'][1] : $k['narasi']) . '%';
    }
    return is_string($k) ? $k : '';
}
