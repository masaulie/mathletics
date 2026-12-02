<?php
declare(strict_types=1);

/* =====================================================================
   Perkakas bersama panel admin: migrasi ringan, menu, paginasi, CSV,
   kredensial. Dipakai oleh admin.php, admin_orang.php, cpns_admin.php.
   ===================================================================== */

const ADMIN_SKEMA = '1';

/** Indeks dan tabel tambahan panel admin. Dipasang sekali saat admin pertama membuka panel setelah pembaruan. */
function admin_siap(): void
{
    static $siap = false;
    if ($siap) return;
    if (setting('admin_skema') === ADMIN_SKEMA) { $siap = true; return; }
    $kunci = is_mysql() && (int)val("SELECT GET_LOCK('ml_admin_skema', 30)") === 1;
    try {
        if ((string)val('SELECT nilai FROM pengaturan WHERE kunci=?', ['admin_skema']) !== ADMIN_SKEMA) {
            $pk = is_mysql() ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
            $e = is_mysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
            if (!tabel_ada('cpns_bayar')) {
                db()->exec("CREATE TABLE cpns_bayar (
  id $pk,
  user_id INT NOT NULL,
  nominal INT NOT NULL DEFAULT 0,
  sampai DATE NOT NULL,
  catatan VARCHAR(160) NOT NULL DEFAULT '',
  admin_id INT NULL,
  waktu DATETIME NOT NULL
)$e");
            }
            $idx = [
                'idx_users_peran' => 'users (peran)',
                'idx_pendaftaran_paket' => 'pendaftaran (paket_id)',
                'idx_pendaftaran_hp' => 'pendaftaran (hp)',
                'idx_pendaftaran_user' => 'pendaftaran (user_id)',
                'idx_percobaan_user' => 'percobaan (user_id)',
                'idx_percobaan_tes' => 'percobaan (tes_id)',
                'idx_soal_topik' => 'soal (topik_id)',
                'idx_pertemuan_paket' => 'pertemuan (paket_id)',
                'idx_berkas_pertemuan' => 'berkas (pertemuan_id)',
                'idx_audit_waktu' => 'audit (waktu)',
                'idx_cpns_bayar_user' => 'cpns_bayar (user_id)',
            ];
            foreach ($idx as $n => $on) {
                try { db()->exec("CREATE INDEX $n ON $on"); } catch (Throwable $x) { /* sudah ada */ }
            }
            set_setting('admin_skema', ADMIN_SKEMA);
        }
        $siap = true;
    } finally {
        if ($kunci) val("SELECT RELEASE_LOCK('ml_admin_skema')");
    }
}

/** Jumlah item yang menunggu tindakan admin, untuk badge menu dan inbox. Dihitung sekali per permintaan. */
function admin_hitung(): array
{
    static $c = null;
    if ($c !== null) return $c;
    $c = ['bayar' => (int)val("SELECT COUNT(*) FROM pendaftaran WHERE status='menunggu_konfirmasi'")];
    return $c;
}

/** Seluruh menu panel admin di satu tempat: [judul grup, [[path, label, ikon, badge?], ...]]. */
function admin_menu(): array
{
    $n = admin_hitung();
    return [
        ['Menu utama', [
            ['/admin', 'Ringkasan', 'grid'],
            ['/admin/pendaftaran', 'Pembayaran', 'wallet', $n['bayar']],
            ['/admin/siswa', 'Siswa', 'users'],
            ['/admin/paket', 'Paket', 'box'],
            ['/admin/pertemuan', 'Materi', 'book'],
            ['/admin/soal', 'Bank soal', 'list'],
            ['/admin/tes', 'Tes', 'test'],
            ['/admin/tunggu', 'Daftar tunggu', 'clock'],
        ]],
        ['CPNS', [
            ['/admin/cpns', 'Ringkasan CPNS', 'star'],
            ['/admin/cpns/peserta', 'Peserta CPNS', 'users'],
            ['/admin/cpns/tryout', 'Tryout CPNS', 'test'],
            ['/admin/cpns/soal', 'Bank soal CPNS', 'list'],
            ['/admin/cpns/bab', 'Materi CPNS', 'book'],
        ]],
        ['ASAS IPS 7', [
            ['/admin/asas', 'Pantau ujian', 'clock'],
            ['/admin/asas/soal', 'Soal ASAS', 'list'],
        ]],
        ['Sistem', [
            ['/admin/audit', 'Log aktivitas', 'shield'],
            ['/admin/pengaturan', 'Pengaturan', 'gear'],
        ]],
    ];
}

/* ---------- paginasi ---------- */
/**
 * Ambil satu halaman data. $dari berisi bagian "FROM ... WHERE ..." (tanpa GROUP BY).
 * @return array{rows: array, total: int, hal: int, maks: int, per: int}
 */
function paginate(string $pilih, string $dari, array $p, string $urut, int $per = 50): array
{
    $total = (int)val("SELECT COUNT(*) FROM $dari", $p);
    $maks = max(1, (int)ceil($total / $per));
    $hal = min($maks, max(1, (int)qs('hal', '1')));
    $rows = all("SELECT $pilih FROM $dari ORDER BY $urut LIMIT $per OFFSET " . (($hal - 1) * $per), $p);
    return ['rows' => $rows, 'total' => $total, 'hal' => $hal, 'maks' => $maks, 'per' => $per];
}

/** Tautan ke halaman ini dengan parameter GET yang diganti/ditambah. Nilai null menghapus parameter. */
function url_qs(array $ganti): string
{
    $q = array_filter($_GET, 'is_string');
    foreach ($ganti as $k => $v) {
        if ($v === null || $v === '') unset($q[$k]);
        else $q[$k] = (string)$v;
    }
    return url(ltrim(current_path(), '/')) . ($q ? '?' . http_build_query($q) : '');
}

function pager_html(array $pg): string
{
    $info = '<span class="mute">' . number_format($pg['total'], 0, ',', '.') . ' data'
        . ($pg['maks'] > 1 ? ' &middot; halaman ' . $pg['hal'] . ' dari ' . $pg['maks'] : '') . '</span>';
    if ($pg['maks'] <= 1) return '<div class="pager">' . $info . '</div>';
    $o = '<nav class="pager" aria-label="Halaman">';
    $o .= $pg['hal'] > 1 ? '<a class="btn ghost sm" href="' . h(url_qs(['hal' => $pg['hal'] - 1 > 1 ? $pg['hal'] - 1 : null])) . '">&larr; Sebelumnya</a>' : '';
    $o .= $info;
    $o .= $pg['hal'] < $pg['maks'] ? '<a class="btn ghost sm" href="' . h(url_qs(['hal' => $pg['hal'] + 1])) . '">Berikutnya &rarr;</a>' : '';
    return $o . '</nav>';
}

/* ---------- CSV ---------- */
/** Kirim CSV ke peramban lalu berhenti. Titik koma agar langsung rapi di Excel berbahasa Indonesia. */
function csv_out(string $nama, array $head, iterable $rows, string $delim = ';'): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $nama) . '"');
    header('Cache-Control: no-store');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, $head, $delim, '"', '');
    foreach ($rows as $r) fputcsv($o, array_map(fn($v) => (string)$v, array_values($r)), $delim, '"', '');
    fclose($o);
    exit;
}

/**
 * Baca CSV unggahan (pemisah koma atau titik koma dideteksi otomatis), lewati baris judul dan baris kosong.
 * @return array<int, array>|null  nomor baris di berkas => kolom yang sudah di-trim dan dipad; null kalau unggahan tidak valid.
 */
function csv_baca(?array $f, int $maks, int $kolom): ?array
{
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $f['size'] > $maks || !is_uploaded_file($f['tmp_name'])) return null;
    $isi = (string)preg_replace('/^\xEF\xBB\xBF/', '', (string)file_get_contents($f['tmp_name']));
    $baris1 = strtok($isi, "\n") ?: '';
    $delim = substr_count($baris1, ';') > substr_count($baris1, ',') ? ';' : ',';
    $h = fopen('php://temp', 'r+');
    fwrite($h, $isi);
    rewind($h);
    fgetcsv($h, 0, $delim, '"', '');
    $out = [];
    $n = 1;
    while (($r = fgetcsv($h, 0, $delim, '"', '')) !== false) {
        $n++;
        if (count(array_filter($r, fn($x) => trim((string)$x) !== '')) === 0) continue;
        $out[$n] = array_pad(array_map(fn($x) => trim((string)$x), $r), $kolom, '');
    }
    fclose($h);
    return $out;
}

/* ---------- akun ---------- */
/** Kredensial sekali tampil + tautan WhatsApp, untuk siswa Bimbel maupun peserta CPNS. */
function buat_kredensial(string $nama, string $hp, string $pw, string $peran = 'siswa'): array
{
    $cpns = $peran === 'peserta';
    $masuk = $cpns ? rtrim(cpns_url(), '/') . '/masuk' : abs_url('masuk');
    $teks = 'Halo, akun ' . ($cpns ? 'CPNS' : 'belajar') . " {$nama} di Mathletics " . ($cpns ? 'sudah direset' : 'sudah aktif') . ".\nMasuk di {$masuk}\nNomor HP: {$hp}\nPassword " . ($cpns ? 'sementara' : 'awal') . ": {$pw}\n(Kamu akan diminta menggantinya saat masuk pertama.)";
    return ['nama' => $nama, 'hp' => $hp, 'pw' => $pw, 'wa' => $hp !== '' ? wa_link($hp, $teks) : ''];
}

/** Kata kunci untuk mencocokkan nomor HP: "0812-3456" dicari sebagai "8123456" agar cocok dengan 62812...; teks biasa dibiarkan. */
function hp_cari(string $q): string
{
    if (!preg_match('/^[\d\s+().-]{4,}$/', $q)) return $q;
    $d = normalize_hp($q);
    return str_starts_with($d, '62') ? substr($d, 2) : $d;
}

function peran_label(string $p): string
{
    return ['siswa' => 'Siswa Bimbel', 'peserta' => 'Peserta CPNS', 'admin' => 'Admin'][$p] ?? $p;
}

/* ---------- paket ---------- */
/** Kuota terpakai semua paket dalam satu kueri (pengganti kuota_terpakai() per paket). */
function kuota_terpakai_semua(): array
{
    $batas = date('Y-m-d H:i:s', time() - 48 * 3600);
    $o = [];
    foreach (all("SELECT paket_id, COUNT(*) AS n FROM pendaftaran WHERE status IN ('menunggu_konfirmasi','lunas') OR (status='menunggu_bayar' AND dibuat > ?) GROUP BY paket_id", [$batas]) as $r) {
        $o[(int)$r['paket_id']] = (int)$r['n'];
    }
    return $o;
}
