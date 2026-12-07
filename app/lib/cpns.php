<?php
declare(strict_types=1);

/* =====================================================================
   Platform belajar CPNS (cpns.mathletics.id, juga /cpns di domain utama)
   ===================================================================== */

const CPNS_SKEMA = '2';
const CPNS_URUT = ['TWK', 'TIU', 'TKP'];
const CPNS_NAMA = ['TWK' => 'Tes Wawasan Kebangsaan', 'TIU' => 'Tes Intelegensia Umum', 'TKP' => 'Tes Karakteristik Pribadi'];
const CPNS_AMBANG = ['TWK' => 65, 'TIU' => 80, 'TKP' => 166];
const CPNS_JUMLAH = ['TWK' => 30, 'TIU' => 35, 'TKP' => 45];
const CPNS_MAKS = ['TWK' => 150, 'TIU' => 175, 'TKP' => 225];

/* ---------- skema dan data bawaan ---------- */
function cpns_tabel(bool $mysql): array
{
    $pk = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $e = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    $big = $mysql ? 'MEDIUMTEXT' : 'TEXT';
    return [
        'cpns_bab' => ["CREATE TABLE cpns_bab (
  id $pk,
  subtes VARCHAR(3) NOT NULL,
  kelompok VARCHAR(40) NOT NULL DEFAULT '',
  slug VARCHAR(80) NOT NULL UNIQUE,
  judul VARCHAR(120) NOT NULL,
  ringkas VARCHAR(255) NOT NULL DEFAULT '',
  materi $big NULL,
  urut INT NOT NULL DEFAULT 0,
  aktif TINYINT NOT NULL DEFAULT 1
)$e"],
        'cpns_soal' => ["CREATE TABLE cpns_soal (
  id $pk,
  bab_id INT NOT NULL,
  kode VARCHAR(40) NULL UNIQUE,
  tingkat TINYINT NOT NULL DEFAULT 2,
  teks TEXT NOT NULL,
  opsi_a TEXT NOT NULL,
  opsi_b TEXT NOT NULL,
  opsi_c TEXT NOT NULL,
  opsi_d TEXT NOT NULL,
  opsi_e TEXT NOT NULL,
  kunci CHAR(1) NULL,
  skor VARCHAR(20) NULL,
  pembahasan TEXT NULL,
  contoh TINYINT NOT NULL DEFAULT 0,
  aktif TINYINT NOT NULL DEFAULT 1,
  dibuat DATETIME NOT NULL
)$e", 'CREATE INDEX idx_cpns_soal_bab ON cpns_soal (bab_id)'],
        'cpns_tryout' => ["CREATE TABLE cpns_tryout (
  id $pk,
  slug VARCHAR(80) NOT NULL UNIQUE,
  judul VARCHAR(120) NOT NULL,
  jenis VARCHAR(5) NOT NULL DEFAULT 'SKD',
  deskripsi VARCHAR(255) NOT NULL DEFAULT '',
  durasi INT NOT NULL DEFAULT 100,
  premium TINYINT NOT NULL DEFAULT 0,
  status VARCHAR(10) NOT NULL DEFAULT 'aktif',
  urut INT NOT NULL DEFAULT 0,
  dibuat DATETIME NOT NULL
)$e"],
        'cpns_tryout_soal' => ["CREATE TABLE cpns_tryout_soal (
  tryout_id INT NOT NULL,
  soal_id INT NOT NULL,
  urut INT NOT NULL DEFAULT 0,
  PRIMARY KEY (tryout_id, soal_id)
)$e"],
        'cpns_sesi' => ["CREATE TABLE cpns_sesi (
  id $pk,
  token VARCHAR(32) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  tryout_id INT NOT NULL,
  mulai DATETIME NOT NULL,
  batas DATETIME NOT NULL,
  selesai DATETIME NULL,
  skor_twk INT NULL,
  skor_tiu INT NULL,
  skor_tkp INT NULL,
  total INT NULL,
  lulus TINYINT NULL,
  rincian TEXT NULL
)$e", 'CREATE INDEX idx_cpns_sesi_user ON cpns_sesi (user_id)'],
        'cpns_jawab' => ["CREATE TABLE cpns_jawab (
  sesi_id INT NOT NULL,
  soal_id INT NOT NULL,
  pilihan CHAR(1) NULL,
  ragu TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (sesi_id, soal_id)
)$e"],
        'cpns_latihan' => ["CREATE TABLE cpns_latihan (
  user_id INT NOT NULL,
  soal_id INT NOT NULL,
  pilihan CHAR(1) NOT NULL,
  nilai TINYINT NOT NULL DEFAULT 0,
  waktu DATETIME NOT NULL,
  PRIMARY KEY (user_id, soal_id)
)$e"],
        'cpns_baca' => ["CREATE TABLE cpns_baca (
  user_id INT NOT NULL,
  bab_id INT NOT NULL,
  waktu DATETIME NOT NULL,
  PRIMARY KEY (user_id, bab_id)
)$e"],
        'cpns_waktu' => ["CREATE TABLE cpns_waktu (
  user_id INT NOT NULL,
  tgl DATE NOT NULL,
  detik INT NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, tgl)
)$e"],
        'cpns_premium' => ["CREATE TABLE cpns_premium (
  user_id INT NOT NULL PRIMARY KEY,
  sampai DATE NOT NULL,
  catatan VARCHAR(160) NOT NULL DEFAULT '',
  diubah DATETIME NOT NULL
)$e"],
    ];
}

function tabel_ada(string $t): bool
{
    try {
        db()->query('SELECT 1 FROM ' . $t . ' LIMIT 1');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/** Pastikan tabel CPNS dan bank soal bawaan sudah terpasang. Aman dipanggil berkali-kali. */
function cpns_siap(): void
{
    static $siap = false;
    if ($siap) return;
    if (setting('cpns_skema') === CPNS_SKEMA) { $siap = true; return; }
    $kunci = is_mysql() && (int)val("SELECT GET_LOCK('ml_cpns_skema', 30)") === 1;
    try {
        if ((string)val('SELECT nilai FROM pengaturan WHERE kunci=?', ['cpns_skema']) !== CPNS_SKEMA) {
            foreach (cpns_tabel(is_mysql()) as $t => $sqls) {
                if (!tabel_ada($t)) foreach ($sqls as $sql) db()->exec($sql);
            }
            // tambahkan bab/soal/tryout bawaan yang belum ada; data yang sudah ada (termasuk yang diubah admin) tidak ditimpa.
            // Naikkan CPNS_SKEMA setiap kali app/data/cpns-seed.json diperbarui agar isinya ikut terpasang di hosting.
            cpns_impor_bawaan();
            set_setting('cpns_skema', CPNS_SKEMA);
        }
        $siap = true;
    } finally {
        if ($kunci) val("SELECT RELEASE_LOCK('ml_cpns_skema')");
    }
}

/** Masukkan bab, soal, dan tryout bawaan yang belum ada (dicocokkan lewat slug/kode). Data yang sudah diubah admin tidak ditimpa. */
function cpns_impor_bawaan(): array
{
    $d = json_decode((string)@file_get_contents(APP . '/data/cpns-seed.json'), true);
    if (!is_array($d) || empty($d['bab'])) throw new RuntimeException('Data bawaan CPNS tidak terbaca.');
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $babId = [];
        foreach (all('SELECT id, slug FROM cpns_bab') as $r) $babId[$r['slug']] = (int)$r['id'];
        $nb = $ns = $nt = 0;
        foreach ($d['bab'] as $b) {
            if (isset($babId[$b['slug']])) continue;
            $babId[$b['slug']] = ins('INSERT INTO cpns_bab (subtes, kelompok, slug, judul, ringkas, materi, urut, aktif) VALUES (?,?,?,?,?,?,?,1)',
                [$b['subtes'], $b['kelompok'] ?? '', $b['slug'], $b['judul'], $b['ringkas'] ?? '', $b['materi'] ?? '', (int)($b['urut'] ?? 0)]);
            $nb++;
        }
        $soalId = [];
        foreach (all('SELECT id, kode FROM cpns_soal WHERE kode IS NOT NULL') as $r) $soalId[$r['kode']] = (int)$r['id'];
        $st = $pdo->prepare('INSERT INTO cpns_soal (bab_id, kode, tingkat, teks, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, kunci, skor, pembahasan, contoh, aktif, dibuat) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1,?)');
        $n = now();
        foreach ($d['soal'] as $s) {
            if (isset($soalId[$s['kode']]) || !isset($babId[$s['bab']])) continue;
            $o = $s['opsi'];
            $st->execute([$babId[$s['bab']], $s['kode'], (int)($s['tingkat'] ?? 2), $s['teks'], $o[0], $o[1], $o[2], $o[3], $o[4],
                $s['kunci'] ?? null, isset($s['skor']) ? implode(',', $s['skor']) : null, $s['bahas'] ?? '', (int)($s['contoh'] ?? 0), $n]);
            $soalId[$s['kode']] = (int)$pdo->lastInsertId();
            $ns++;
        }
        $ada = array_flip(array_column(all('SELECT slug FROM cpns_tryout'), 'slug'));
        foreach ($d['tryout'] ?? [] as $i => $t) {
            if (isset($ada[$t['slug']])) continue;
            $tid = ins('INSERT INTO cpns_tryout (slug, judul, jenis, deskripsi, durasi, premium, status, urut, dibuat) VALUES (?,?,?,?,?,?,?,?,?)',
                [$t['slug'], $t['judul'], $t['jenis'], $t['deskripsi'] ?? '', (int)$t['durasi'], (int)$t['premium'], 'aktif', $i + 1, $n]);
            $u = 0;
            foreach ($t['soal'] as $k) if (isset($soalId[$k])) q('INSERT INTO cpns_tryout_soal (tryout_id, soal_id, urut) VALUES (?,?,?)', [$tid, $soalId[$k], ++$u]);
            $nt++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    return [$nb, $ns, $nt];
}

/* ---------- pembantu konten ---------- */
function cpns_urut_sql(string $kol = 'subtes'): string
{
    return "CASE $kol WHEN 'TWK' THEN 1 WHEN 'TIU' THEN 2 ELSE 3 END";
}
function cpns_bab_semua(bool $semua = false): array
{
    return all('SELECT * FROM cpns_bab' . ($semua ? '' : ' WHERE aktif=1') . ' ORDER BY ' . cpns_urut_sql() . ', urut, id');
}
function cpns_bab(string $slug): ?array
{
    return one('SELECT * FROM cpns_bab WHERE slug=? AND aktif=1', [$slug]);
}
function cpns_jml_soal(): array
{
    $o = [];
    foreach (all('SELECT bab_id, COUNT(*) AS n FROM cpns_soal WHERE aktif=1 GROUP BY bab_id') as $r) $o[(int)$r['bab_id']] = (int)$r['n'];
    return $o;
}
function cpns_jml_per_subtes(): array
{
    $o = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
    foreach (all('SELECT b.subtes, COUNT(*) AS n FROM cpns_soal s JOIN cpns_bab b ON b.id=s.bab_id WHERE s.aktif=1 AND b.aktif=1 GROUP BY b.subtes') as $r) $o[$r['subtes']] = (int)$r['n'];
    return $o;
}

/** Teks soal/opsi: aman dari HTML, rumus $...$ dibiarkan untuk KaTeX, token [img:...] dan [up:...] jadi gambar. */
function cpns_teks(string $s): string
{
    $h = nl2br(h(trim($s)), false);
    $h = preg_replace_callback('#\[img:([a-z0-9/_-]+\.(?:svg|png|webp|jpg))\]#', fn($m) => '<img class="qimg" src="' . h(asset('img/cpns/' . $m[1])) . '" alt="Gambar soal" loading="lazy">', $h) ?? $h;
    $h = preg_replace_callback('#\[up:([a-f0-9]{24}\.(?:png|webp|jpg))\]#', fn($m) => '<img class="qimg" src="' . h(cu('g/' . $m[1])) . '" alt="Gambar soal" loading="lazy">', $h) ?? $h;
    return preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', $h) ?? $h;
}
function cpns_inline(string $h): string
{
    $h = preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', $h) ?? $h;
    $h = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/u', '<i>$1</i>', $h) ?? $h;
    return preg_replace('/`([^`]+)`/u', '<code>$1</code>', $h) ?? $h;
}
/** Markdown sederhana untuk materi: ##, ###, daftar, tabel, kutipan tips, tebal/miring. */
function cpns_md(string $src): string
{
    $out = '';
    $lines = preg_split('/\R/', str_replace("\t", '    ', $src)) ?: [];
    $n = count($lines);
    $para = [];
    $tutupPara = function () use (&$para, &$out): void {
        if ($para) $out .= '<p>' . cpns_inline(implode(' ', $para)) . '</p>';
        $para = [];
    };
    for ($i = 0; $i < $n; $i++) {
        $raw = rtrim($lines[$i]);
        $t = trim($raw);
        if ($t === '') { $tutupPara(); continue; }
        $e = cpns_teks($t);
        if (preg_match('/^(#{2,3})\s+(.*)$/', $t, $m)) {
            $tutupPara();
            $tag = strlen($m[1]) === 2 ? 'h2' : 'h3';
            $id = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($m[2])), '-');
            $out .= "<$tag id=\"" . h($id) . '">' . cpns_inline(cpns_teks($m[2])) . "</$tag>";
        } elseif (preg_match('/^>\s?(.*)$/', $t)) {
            $tutupPara();
            $buf = [];
            while ($i < $n && preg_match('/^>\s?(.*)$/', trim($lines[$i]), $m)) { $buf[] = cpns_inline(cpns_teks($m[1])); $i++; }
            $i--;
            $out .= '<div class="tip">' . implode('<br>', $buf) . '</div>';
        } elseif (preg_match('/^(-|\d+\.)\s+/', $t)) {
            $tutupPara();
            $ol = (bool)preg_match('/^\d+\./', $t);
            $out .= $ol ? '<ol>' : '<ul>';
            while ($i < $n && preg_match('/^(-|\d+\.)\s+(.*)$/', trim($lines[$i]), $m)) { $out .= '<li>' . cpns_inline(cpns_teks($m[2])) . '</li>'; $i++; }
            $i--;
            $out .= $ol ? '</ol>' : '</ul>';
        } elseif (str_starts_with($t, '|')) {
            $tutupPara();
            $rows = [];
            while ($i < $n && str_starts_with(trim($lines[$i]), '|')) { $rows[] = trim($lines[$i]); $i++; }
            $i--;
            $out .= '<div class="scroll"><table class="mtbl">';
            foreach ($rows as $k => $r) {
                if (preg_match('/^\|[\s:|-]+\|$/', $r)) continue;
                $cells = array_map('trim', explode('|', trim($r, '|')));
                $tag = $k === 0 ? 'th' : 'td';
                $out .= '<tr>' . implode('', array_map(fn($c) => "<$tag>" . cpns_inline(cpns_teks($c)) . "</$tag>", $cells)) . '</tr>';
            }
            $out .= '</table></div>';
        } else {
            $para[] = $e;
        }
    }
    $tutupPara();
    return $out;
}

function cpns_opsi(array $s): array
{
    return ['A' => $s['opsi_a'], 'B' => $s['opsi_b'], 'C' => $s['opsi_c'], 'D' => $s['opsi_d'], 'E' => $s['opsi_e']];
}
function cpns_skor(array $s): array
{
    $sk = array_map('intval', explode(',', (string)$s['skor']));
    return array_combine(['A', 'B', 'C', 'D', 'E'], array_pad(array_slice($sk, 0, 5), 5, 0));
}
/** Poin SKD untuk satu jawaban: TWK/TIU 5 bila benar, TKP 1 sampai 5 sesuai opsi. */
function cpns_poin(array $s, ?string $p, string $subtes): int
{
    if ($p === null || $p === '') return 0;
    if ($subtes === 'TKP') return cpns_skor($s)[$p] ?? 0;
    return $p === $s['kunci'] ? 5 : 0;
}
/** Jawaban terbaik: huruf kunci (TWK/TIU) atau opsi bernilai 5 (TKP). */
function cpns_terbaik(array $s, string $subtes): string
{
    if ($subtes !== 'TKP') return (string)$s['kunci'];
    $sk = cpns_skor($s);
    arsort($sk);
    return (string)array_key_first($sk);
}
/** Data satu soal untuk dirender JavaScript (sudah di-escape di server). */
function cpns_soal_js(array $s, string $subtes, bool $kunci): array
{
    $o = ['id' => (int)$s['id'], 'sub' => $subtes, 'teks' => cpns_teks($s['teks']), 'opsi' => []];
    foreach (cpns_opsi($s) as $k => $v) $o['opsi'][$k] = cpns_teks($v);
    if ($kunci) {
        $o['benar'] = cpns_terbaik($s, $subtes);
        if ($subtes === 'TKP') $o['skor'] = cpns_skor($s);
        $o['bahas'] = cpns_md((string)$s['pembahasan']);
    }
    return $o;
}

/* ---------- akses ---------- */
function cpns_premium_sampai(int $uid): ?string
{
    $d = val('SELECT sampai FROM cpns_premium WHERE user_id=?', [$uid]);
    return $d && $d >= date('Y-m-d') ? (string)$d : null;
}
function cpns_boleh_tryout(array $t, ?array $u): bool
{
    if (!(int)$t['premium']) return true;
    if (!$u) return false;
    return $u['peran'] === 'admin' || cpns_premium_sampai((int)$u['id']) !== null;
}
function mw_cpns(): void
{
    cpns_siap();
    $u = me();
    if (!$u) {
        $_SESSION['next'] = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' ? current_path() : null;
        flash('info', 'Masuk dulu ya, supaya progres belajarmu tersimpan. Belum punya akun? Daftar gratis cuma 1 menit.');
        redirect(cu('masuk'));
    }
    if ((int)$u['harus_ganti'] === 1 && route_path() !== '/cpns/akun') {
        flash('info', 'Ganti password awalmu dulu sebelum lanjut.');
        redirect(cu('akun'));
    }
}
/** Harga paket CPNS: [harga, harga normal (dicoret), persen diskon]. Bawaan dipakai kalau admin belum mengisi. */
const CPNS_HARGA_BAWAAN = ['bimbel' => ['Rp399.000', 'Rp799.000'], 'mandiri' => ['Rp149.000', 'Rp299.000'], 'tryout' => ['Rp49.000', 'Rp99.000']];
function cpns_harga(string $k): array
{
    [$hb, $nb] = CPNS_HARGA_BAWAAN[$k];
    $harga = setting($k === 'tryout' ? 'cpns_harga' : 'cpns_harga_' . $k) ?: $hb;
    $normal = setting('cpns_normal_' . $k, $nb);
    $a = (int)preg_replace('/\D/', '', $harga);
    $b = (int)preg_replace('/\D/', '', $normal);
    if ($b <= $a) $normal = '';
    return [$harga, $normal, $normal !== '' && $a > 0 ? (int)floor((1 - $a / $b) * 100) : 0];
}
function cpns_wa_premium(): string
{
    $wa = setting('wa');
    $u = me();
    return $wa ? wa_link($wa, 'Halo Mathletics, saya mau aktifkan Premium CPNS.' . ($u ? ' Akun saya: ' . $u['nama'] . ' (' . ($u['hp'] ?: $u['email']) . ').' : '')) : '';
}

/* ---------- halaman publik ---------- */
function h_cpns(): void
{
    $stat = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0, 'bab' => 0, 'tryout' => 0];
    $babs = [];
    try {
        cpns_siap();
        $stat = cpns_jml_per_subtes() + ['bab' => (int)val('SELECT COUNT(*) FROM cpns_bab WHERE aktif=1'), 'tryout' => (int)val("SELECT COUNT(*) FROM cpns_tryout WHERE status='aktif'"), 'premium' => (int)val("SELECT COUNT(*) FROM cpns_tryout WHERE status='aktif' AND premium=1")];
        $babs = cpns_bab_semua();
    } catch (Throwable $e) {
        error_log('[mathletics cpns] ' . $e->getMessage());
    }
    view('cpns', ['kanonik' => is_cpns_host() ? abs_url('') : cpns_url(), 'stat' => $stat, 'babs' => $babs], 'cpns');
}

function cpns_progres(?array $u): array
{
    if (!$u) return [];
    $o = [];
    foreach (all('SELECT s.bab_id, COUNT(*) AS n, SUM(l.nilai) AS nilai FROM cpns_latihan l JOIN cpns_soal s ON s.id=l.soal_id WHERE l.user_id=? GROUP BY s.bab_id', [$u['id']]) as $r) {
        $o[(int)$r['bab_id']] = ['n' => (int)$r['n'], 'nilai' => (int)$r['nilai']];
    }
    return $o;
}
/** Persentase ketepatan latihan: TWK/TIU = benar/dijawab, TKP = rata-rata skor dibanding 5. */
function cpns_akurasi(array $p, string $subtes): int
{
    if (!$p['n']) return 0;
    return (int)round($p['nilai'] / ($p['n'] * ($subtes === 'TKP' ? 5 : 1)) * 100);
}

function h_cpns_materi(): void
{
    cpns_siap();
    view('cpns_materi', ['babs' => cpns_bab_semua(), 'jml' => cpns_jml_soal(), 'prog' => cpns_progres(me()), 'jalur' => cpns_jalur(me())], 'cpns');
}

function h_cpns_bab(array $a): void
{
    cpns_siap();
    $b = cpns_bab($a['slug']);
    if (!$b) {
        http_response_code(404);
        view('pesan', ['judul' => 'Materi tidak ditemukan', 'isi' => 'Bab ini tidak ada atau sedang disembunyikan.'], 'cpns');
        return;
    }
    $sama = all('SELECT id, slug, judul, kelompok FROM cpns_bab WHERE subtes=? AND aktif=1 ORDER BY urut, id', [$b['subtes']]);
    $idx = array_search((int)$b['id'], array_map('intval', array_column($sama, 'id')), true);
    $contoh = all('SELECT * FROM cpns_soal WHERE bab_id=? AND aktif=1 AND contoh=1 ORDER BY id LIMIT 4', [$b['id']]);
    if (!$contoh) $contoh = all('SELECT * FROM cpns_soal WHERE bab_id=? AND aktif=1 ORDER BY id LIMIT 2', [$b['id']]);
    $u = me();
    $jl = cpns_jalur($u);
    view('cpns_bab', [
        'b' => $b, 'sama' => $sama,
        'prev' => $idx !== false && $idx > 0 ? $sama[$idx - 1] : null,
        'next' => $idx !== false && $idx < count($sama) - 1 ? $sama[$idx + 1] : null,
        'contoh' => array_map(fn($s) => cpns_soal_js($s, $b['subtes'], true), $contoh),
        'jml' => (int)val('SELECT COUNT(*) FROM cpns_soal WHERE bab_id=? AND aktif=1', [$b['id']]),
        'prog' => cpns_progres($u)[(int)$b['id']] ?? null,
        'langkah' => $u ? ($jl['bab'][(int)$b['id']] ?? []) : [],
        'unit' => $jl['unitBab'][(int)$b['id']] ?? null,
        'math' => true,
    ], 'cpns');
}

function h_cpns_tryout(): void
{
    cpns_siap();
    $u = me();
    $rows = all("SELECT t.*, (SELECT COUNT(*) FROM cpns_tryout_soal ts JOIN cpns_soal s ON s.id=ts.soal_id WHERE ts.tryout_id=t.id AND s.aktif=1) AS jml FROM cpns_tryout t WHERE t.status='aktif' ORDER BY t.urut, t.id");
    $riwayat = [];
    if ($u) foreach (all('SELECT tryout_id, MAX(total) AS terbaik, COUNT(*) AS kali FROM cpns_sesi WHERE user_id=? AND selesai IS NOT NULL GROUP BY tryout_id', [$u['id']]) as $r) $riwayat[(int)$r['tryout_id']] = $r;
    $jalan = [];
    if ($u) foreach (all('SELECT tryout_id, token FROM cpns_sesi WHERE user_id=? AND selesai IS NULL AND batas > ?', [$u['id'], now()]) as $r) $jalan[(int)$r['tryout_id']] = $r['token'];
    view('cpns_tryout', ['rows' => $rows, 'riwayat' => $riwayat, 'jalan' => $jalan, 'premium' => $u ? cpns_premium_sampai((int)$u['id']) : null], 'cpns');
}

function h_cpns_panduan(): void
{
    view('cpns_panduan', [], 'cpns');
}

function h_cpns_premium(): void
{
    cpns_siap();
    $u = me();
    view('cpns_premium', ['sampai' => $u ? cpns_premium_sampai((int)$u['id']) : null, 'wa' => cpns_wa_premium(),
        'jmlPremium' => (int)val("SELECT COUNT(*) FROM cpns_tryout WHERE status='aktif' AND premium=1")], 'cpns');
}

function h_cpns_gambar(array $a): void
{
    if (!preg_match('/^[a-f0-9]{24}\.(png|webp|jpg)$/', $a['file'])) { http_response_code(404); exit; }
    send_file('cpns/' . $a['file']);
}

function cpns_sitemap(): array
{
    try {
        cpns_siap();
        return array_merge(['materi', 'tryout', 'panduan', 'premium', 'daftar'], array_map(fn($b) => 'materi/' . $b['slug'], cpns_bab_semua()));
    } catch (Throwable $e) {
        return [];
    }
}

/* ---------- akun peserta ---------- */
function h_cpns_masuk(): void
{
    cpns_siap();
    if (me()) redirect(cu('dashboard'));
    view('cpns_masuk', ['ident' => '', 'err' => flashes()], 'cpns');
}

function h_cpns_masuk_post(): void
{
    cpns_siap();
    $ident = mb_substr(post('ident'), 0, 160);
    $pw = (string)($_POST['sandi'] ?? '');
    $isEmail = str_contains($ident, '@');
    $key = $isEmail ? strtolower($ident) : normalize_hp($ident);
    $ip = client_ip();
    $since = date('Y-m-d H:i:s', time() - 900);
    $balik = function (string $msg, int $code = 200) use ($ident): void {
        http_response_code($code);
        flash('error', $msg);
        view('cpns_masuk', ['ident' => $ident, 'err' => flashes()], 'cpns');
    };
    if ((int)val('SELECT COUNT(*) FROM login_gagal WHERE ident=? AND waktu > ?', [$key, $since]) >= 5 || (int)val('SELECT COUNT(*) FROM login_gagal WHERE ip=? AND waktu > ?', [$ip, $since]) >= 20) {
        $balik('Terlalu banyak percobaan. Tunggu 15 menit lalu coba lagi.', 429);
        return;
    }
    $u = $key === '' ? null : one('SELECT * FROM users WHERE (hp=? OR email=?) AND aktif=1', [$key, $key]);
    $hash = $u['sandi'] ?? '$2y$10$abcdefghijklmnopqrstuuYQ0mH8bB0eM7r3yq1Z5sQ6K1m3k9bKe';
    if (!(password_verify($pw, $hash) && $u)) {
        q('INSERT INTO login_gagal (ident, ip, waktu) VALUES (?,?,?)', [$key, $ip, now()]);
        $balik('Nomor WhatsApp/email atau password-nya belum cocok. Coba cek lagi.');
        return;
    }
    if ($u['peran'] === 'admin') {
        $balik('Ini akun admin. Masuknya lewat mathletics.id/masuk ya, lalu buka menu CPNS di panel admin.');
        return;
    }
    if (password_needs_rehash($u['sandi'], PASSWORD_DEFAULT)) q('UPDATE users SET sandi=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    q('DELETE FROM login_gagal WHERE ident=?', [$key]);
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    q('UPDATE users SET terakhir_masuk=? WHERE id=?', [now(), $u['id']]);
    $next = $_SESSION['next'] ?? null;
    unset($_SESSION['next']);
    redirect($next && !str_starts_with($next, '/admin') ? $next : cu('dashboard'));
}

function h_cpns_daftar(): void
{
    cpns_siap();
    if (me()) redirect(cu('dashboard'));
    view('cpns_daftar', ['old' => ['nama' => '', 'hp' => '', 'email' => ''], 'err' => flashes()], 'cpns');
}

function h_cpns_daftar_post(): void
{
    cpns_siap();
    if (post('website') !== '') redirect(cu(''));
    $old = ['nama' => mb_substr(post('nama'), 0, 120), 'hp' => mb_substr(post('hp'), 0, 30), 'email' => mb_substr(strtolower(post('email')), 0, 160)];
    $hp = normalize_hp($old['hp']);
    $pw = (string)($_POST['sandi'] ?? '');
    $err = [];
    if ($old['nama'] === '') $err[] = 'Nama belum diisi.';
    if (!valid_hp($hp)) $err[] = 'Nomor WhatsApp belum valid. Contoh: 081234567890.';
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Format email belum benar.';
    if (strlen($pw) < 8) $err[] = 'Password minimal 8 karakter.';
    if (post('setuju') !== '1') $err[] = 'Centang persetujuan syarat dan kebijakan privasi dulu.';
    if (!$err && val('SELECT COUNT(*) FROM users WHERE hp=?', [$hp])) $err[] = 'Nomor ini sudah terdaftar. Langsung masuk saja, atau hubungi kami kalau lupa password.';
    if (!$err && $old['email'] !== '' && val('SELECT COUNT(*) FROM users WHERE email=?', [$old['email']])) $err[] = 'Email ini sudah dipakai akun lain.';
    $ip = client_ip();
    if (!$err && (int)val("SELECT COUNT(*) FROM login_gagal WHERE ident='daftar' AND ip=? AND waktu > ?", [$ip, date('Y-m-d H:i:s', time() - 3600)]) >= 5) $err[] = 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi satu jam lagi.';
    if ($err) {
        foreach ($err as $e) flash('error', $e);
        view('cpns_daftar', ['old' => $old, 'err' => flashes()], 'cpns');
        return;
    }
    $id = ins('INSERT INTO users (peran, nama, hp, email, sandi, harus_ganti, aktif, dibuat) VALUES (?,?,?,?,?,0,1,?)',
        ['peserta', $old['nama'], $hp, $old['email'] ?: null, password_hash($pw, PASSWORD_DEFAULT), now()]);
    q("INSERT INTO login_gagal (ident, ip, waktu) VALUES ('daftar',?,?)", [$ip, now()]);
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    q('UPDATE users SET terakhir_masuk=? WHERE id=?', [now(), $id]);
    flash('ok', 'Akunmu sudah jadi. Selamat datang, ' . $old['nama'] . '! Yuk mulai dari bab pertama.');
    redirect(cu('dashboard'));
}

function h_cpns_keluar(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $c = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $c['path'], 'secure' => $c['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    session_destroy();
    session_start();
    flash('ok', 'Kamu sudah keluar. Sampai ketemu di sesi belajar berikutnya!');
    redirect(cu('masuk'));
}

function h_cpns_akun(): void
{
    view('cpns_akun', ['u' => me(), 'err' => flashes(), 'premium' => cpns_premium_sampai((int)me()['id'])], 'cpns');
}

function h_cpns_akun_post(): void
{
    $u = me();
    if (post('aksi') === 'profil') {
        $nama = mb_substr(post('nama'), 0, 120);
        $email = mb_substr(strtolower(post('email')), 0, 160);
        if ($nama === '') flash('error', 'Nama tidak boleh kosong.');
        elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('error', 'Format email belum benar.');
        elseif ($email !== '' && val('SELECT COUNT(*) FROM users WHERE email=? AND id<>?', [$email, $u['id']])) flash('error', 'Email ini sudah dipakai akun lain.');
        else {
            q('UPDATE users SET nama=?, email=? WHERE id=?', [$nama, $email ?: null, $u['id']]);
            flash('ok', 'Profil disimpan.');
        }
        redirect(cu('akun'));
    }
    $lama = (string)($_POST['lama'] ?? '');
    $baru = (string)($_POST['baru'] ?? '');
    if (!password_verify($lama, $u['sandi'])) flash('error', 'Password saat ini salah.');
    elseif (strlen($baru) < 8) flash('error', 'Password baru minimal 8 karakter.');
    elseif ($baru !== (string)($_POST['ulang'] ?? '')) flash('error', 'Ulangi password baru dengan sama persis.');
    else {
        q('UPDATE users SET sandi=?, harus_ganti=0 WHERE id=?', [password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        flash('ok', 'Password berhasil diganti.');
    }
    redirect(cu('akun'));
}

/* ---------- dasbor ---------- */
function h_cpns_dashboard(): void
{
    $u = me();
    $babs = cpns_bab_semua();
    $jml = cpns_jml_soal();
    $prog = cpns_progres($u);
    $sub = [];
    foreach (CPNS_URUT as $k) $sub[$k] = ['soal' => 0, 'n' => 0, 'nilai' => 0];
    $saran = null;
    $saranLemah = null;
    foreach ($babs as $b) {
        $p = $prog[(int)$b['id']] ?? ['n' => 0, 'nilai' => 0];
        $sub[$b['subtes']]['soal'] += $jml[(int)$b['id']] ?? 0;
        $sub[$b['subtes']]['n'] += $p['n'];
        $sub[$b['subtes']]['nilai'] += $p['nilai'];
        if (!$saran && $p['n'] === 0) $saran = $b;
        if ($p['n'] >= 5 && cpns_akurasi($p, $b['subtes']) < 70 && (!$saranLemah || cpns_akurasi($p, $b['subtes']) < $saranLemah[1])) $saranLemah = [$b, cpns_akurasi($p, $b['subtes'])];
    }
    $riwayat = all('SELECT se.*, t.judul, t.jenis FROM cpns_sesi se JOIN cpns_tryout t ON t.id=se.tryout_id WHERE se.user_id=? AND se.selesai IS NOT NULL ORDER BY se.id DESC LIMIT 8', [$u['id']]);
    $jalan = one('SELECT se.token, t.judul FROM cpns_sesi se JOIN cpns_tryout t ON t.id=se.tryout_id WHERE se.user_id=? AND se.selesai IS NULL AND se.batas > ? ORDER BY se.id DESC LIMIT 1', [$u['id'], now()]);
    $tryoutGratis = one("SELECT * FROM cpns_tryout WHERE status='aktif' AND premium=0 AND jenis='SKD' ORDER BY urut, id LIMIT 1");
    $jalur = cpns_jalur($u);
    $akt = cpns_aktivitas((int)$u['id']);
    $detik = cpns_detik_total((int)$u['id']);
    view('cpns_dashboard', compact('u', 'babs', 'jml', 'prog', 'sub', 'saran', 'saranLemah', 'riwayat', 'jalan', 'tryoutGratis', 'jalur', 'akt', 'detik') + ['premium' => cpns_premium_sampai((int)$u['id'])], 'cpns');
}

/* ---------- latihan per bab ---------- */
function h_cpns_latihan(array $a): void
{
    $b = cpns_bab($a['slug']);
    if (!$b) redirect(cu('materi'));
    $u = me();
    $soal = all('SELECT * FROM cpns_soal WHERE bab_id=? AND aktif=1 ORDER BY id', [$b['id']]);
    $sudah = [];
    foreach (all('SELECT l.soal_id, l.pilihan, l.nilai FROM cpns_latihan l JOIN cpns_soal s ON s.id=l.soal_id WHERE l.user_id=? AND s.bab_id=?', [$u['id'], $b['id']]) as $r) $sudah[(int)$r['soal_id']] = ['p' => $r['pilihan'], 'n' => (int)$r['nilai']];
    $jmlSet = count(cpns_bagi_set(count($soal)));
    $set = max(0, min($jmlSet, (int)qs('set')));
    $ulang = qs('ulang') === '1';
    if ($set) {
        $ids = array_flip(cpns_soal_set(array_map(fn($s) => (int)$s['id'], $soal), $set));
        $soal = array_values(array_filter($soal, fn($s) => isset($ids[(int)$s['id']])));
    }
    $semuaSet = $soal;
    if ($ulang) {
        $soal = array_values(array_filter($soal, function ($s) use ($sudah, $b) {
            $x = $sudah[(int)$s['id']] ?? null;
            return $x && ($b['subtes'] === 'TKP' ? $x['n'] < 5 : $x['n'] < 1);
        }));
        if (!$soal) $soal = $semuaSet;
    } else {
        // lanjutkan dari soal yang belum dijawab; kalau semua sudah, ulangi semuanya
        $belum = array_values(array_filter($soal, fn($s) => !isset($sudah[(int)$s['id']])));
        if ($belum) $soal = $belum;
    }
    $data = array_map(fn($s) => cpns_soal_js($s, $b['subtes'], true), $soal);
    $jalur = cpns_jalur($u);
    $idLangkah = 'b' . (int)$b['id'] . '-s' . ($set ?: 1);
    $berikut = $set ? cpns_langkah_berikut($jalur, $idLangkah) : null;
    $unit = $jalur['unitBab'][(int)$b['id']] ?? ['sub' => $b['subtes'], 'no' => 1, 'judul' => '', 'warna' => 'rose'];
    view('cpns_latihan', [
        'b' => $b, 'data' => $data, 'set' => $set, 'jmlSet' => $jmlSet, 'ulang' => $ulang, 'unit' => $unit,
        'totalSet' => count($semuaSet), 'sudahSet' => count(array_filter($semuaSet, fn($s) => isset($sudah[(int)$s['id']]))),
        'kembali' => cu('dashboard') . '#' . ($set ? $idLangkah : 'b' . (int)$b['id'] . '-baca'),
        'lanjut' => $berikut ? $berikut['url'] : cu('dashboard') . '#' . $idLangkah,
        'lanjutLabel' => $berikut ? ($berikut['jenis'] === 'baca' ? 'Lanjut: baca ' . $berikut['bab']['judul'] : 'Lanjut ke langkah berikutnya') : 'Kembali ke jalur belajar',
        'math' => true, 'fokus' => true,
    ], 'cpns');
}

function h_cpns_latihan_jawab(): void
{
    $u = me();
    $sid = (int)post('soal');
    $p = strtoupper(post('pilihan'));
    if (!in_array($p, ['A', 'B', 'C', 'D', 'E'], true)) json_out(['ok' => false], 422);
    $s = one('SELECT s.*, b.subtes FROM cpns_soal s JOIN cpns_bab b ON b.id=s.bab_id WHERE s.id=? AND s.aktif=1', [$sid]);
    if (!$s) json_out(['ok' => false], 404);
    $nilai = $s['subtes'] === 'TKP' ? cpns_poin($s, $p, 'TKP') : ($p === $s['kunci'] ? 1 : 0);
    if (val('SELECT COUNT(*) FROM cpns_latihan WHERE user_id=? AND soal_id=?', [$u['id'], $sid])) {
        q('UPDATE cpns_latihan SET pilihan=?, nilai=?, waktu=? WHERE user_id=? AND soal_id=?', [$p, $nilai, now(), $u['id'], $sid]);
    } else {
        q('INSERT INTO cpns_latihan (user_id, soal_id, pilihan, nilai, waktu) VALUES (?,?,?,?,?)', [$u['id'], $sid, $p, $nilai, now()]);
    }
    json_out(['ok' => true, 'nilai' => $nilai]);
}

/* ---------- tryout dengan simulasi CAT ---------- */
function cpns_sesi(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) return null;
    $se = one('SELECT se.*, t.judul, t.jenis, t.durasi, t.slug FROM cpns_sesi se JOIN cpns_tryout t ON t.id=se.tryout_id WHERE se.token=?', [$token]);
    $u = me();
    if (!$se || !$u || ((int)$se['user_id'] !== (int)$u['id'] && $u['peran'] !== 'admin')) return null;
    return $se;
}
function cpns_soal_tryout(int $tid): array
{
    return all('SELECT s.*, b.subtes, b.judul AS bab_judul, b.slug AS bab_slug FROM cpns_tryout_soal ts JOIN cpns_soal s ON s.id=ts.soal_id JOIN cpns_bab b ON b.id=s.bab_id WHERE ts.tryout_id=? AND s.aktif=1 ORDER BY ' . cpns_urut_sql('b.subtes') . ', ts.urut, s.id', [$tid]);
}

function h_cpns_tryout_mulai(array $a): void
{
    $u = me();
    $t = one("SELECT * FROM cpns_tryout WHERE slug=? AND status='aktif'", [$a['slug']]);
    if (!$t) redirect(cu('tryout'));
    if (!cpns_boleh_tryout($t, $u)) {
        flash('info', $t['judul'] . ' termasuk paket Premium. Aktifkan Premium dulu untuk membukanya.');
        redirect(cu('premium'));
    }
    $ada = one('SELECT token FROM cpns_sesi WHERE user_id=? AND tryout_id=? AND selesai IS NULL AND batas > ? ORDER BY id DESC', [$u['id'], $t['id'], now()]);
    if ($ada) redirect(cu('ujian/' . $ada['token']));
    if (!cpns_soal_tryout((int)$t['id'])) {
        flash('error', 'Soal tryout ini belum disusun. Coba tryout lain dulu ya.');
        redirect(cu('tryout'));
    }
    $token = bin2hex(random_bytes(16));
    $m = time();
    ins('INSERT INTO cpns_sesi (token, user_id, tryout_id, mulai, batas) VALUES (?,?,?,?,?)', [$token, $u['id'], $t['id'], date('Y-m-d H:i:s', $m), date('Y-m-d H:i:s', $m + (int)$t['durasi'] * 60)]);
    redirect(cu('ujian/' . $token));
}

/** Hitung nilai SKD satu sesi dan tandai selesai. */
function cpns_nilai_sesi(array $se): void
{
    if ($se['selesai']) return;
    $soal = cpns_soal_tryout((int)$se['tryout_id']);
    $jaw = [];
    foreach (all('SELECT soal_id, pilihan FROM cpns_jawab WHERE sesi_id=?', [$se['id']]) as $j) $jaw[(int)$j['soal_id']] = $j['pilihan'];
    $skor = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
    $jml = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
    $bab = [];
    foreach ($soal as $s) {
        $p = cpns_poin($s, $jaw[(int)$s['id']] ?? null, $s['subtes']);
        $skor[$s['subtes']] += $p;
        $jml[$s['subtes']]++;
        $k = $s['bab_slug'];
        $bab[$k] ??= ['judul' => $s['bab_judul'], 'sub' => $s['subtes'], 'poin' => 0, 'maks' => 0, 'n' => 0];
        $bab[$k]['poin'] += $p;
        $bab[$k]['maks'] += 5;
        $bab[$k]['n']++;
    }
    $lulus = null;
    $lengkap = array_filter($jml);
    if ($lengkap) {
        $lulus = 1;
        foreach ($lengkap as $k => $n) {
            if ($n !== CPNS_JUMLAH[$k]) { $lulus = null; break; }
            if ($skor[$k] < CPNS_AMBANG[$k]) $lulus = 0;
        }
    }
    q('UPDATE cpns_sesi SET selesai=?, skor_twk=?, skor_tiu=?, skor_tkp=?, total=?, lulus=?, rincian=? WHERE id=? AND selesai IS NULL', [
        now(), $jml['TWK'] ? $skor['TWK'] : null, $jml['TIU'] ? $skor['TIU'] : null, $jml['TKP'] ? $skor['TKP'] : null,
        array_sum($skor), $lulus, json_encode(['jml' => $jml, 'bab' => $bab], JSON_UNESCAPED_UNICODE), $se['id'],
    ]);
}

function h_cpns_ujian(array $a): void
{
    $se = cpns_sesi($a['token']);
    if (!$se) redirect(cu('tryout'));
    if (!$se['selesai'] && strtotime($se['batas']) < time()) cpns_nilai_sesi($se);
    if ($se['selesai'] || strtotime($se['batas']) < time()) redirect(cu('hasil/' . $se['token']));
    $soal = array_map(fn($s) => cpns_soal_js($s, $s['subtes'], false), cpns_soal_tryout((int)$se['tryout_id']));
    $jaw = [];
    foreach (all('SELECT soal_id, pilihan, ragu FROM cpns_jawab WHERE sesi_id=?', [$se['id']]) as $j) $jaw[(int)$j['soal_id']] = ['p' => (string)$j['pilihan'], 'r' => (int)$j['ragu']];
    view('cpns_ujian', ['se' => $se, 'data' => [
        'token' => $se['token'], 'soal' => $soal, 'jawab' => (object)$jaw, 'sisa' => max(0, strtotime($se['batas']) - time()),
        'simpan' => cu('ujian/' . $se['token'] . '/simpan'),
    ]], 'ujian');
}

function h_cpns_simpan(array $a): void
{
    $se = cpns_sesi($a['token']);
    if (!$se || $se['selesai'] || strtotime($se['batas']) + 15 < time()) json_out(['ok' => false], 409);
    $sid = (int)post('soal');
    $p = strtoupper(post('pilihan'));
    if (!in_array($p, ['A', 'B', 'C', 'D', 'E', ''], true)) json_out(['ok' => false], 422);
    if (!val('SELECT COUNT(*) FROM cpns_tryout_soal WHERE tryout_id=? AND soal_id=?', [$se['tryout_id'], $sid])) json_out(['ok' => false], 422);
    $ragu = post('ragu') === '1' ? 1 : 0;
    $pv = $p === '' ? null : $p;
    if (val('SELECT COUNT(*) FROM cpns_jawab WHERE sesi_id=? AND soal_id=?', [$se['id'], $sid])) q('UPDATE cpns_jawab SET pilihan=?, ragu=? WHERE sesi_id=? AND soal_id=?', [$pv, $ragu, $se['id'], $sid]);
    else q('INSERT INTO cpns_jawab (sesi_id, soal_id, pilihan, ragu) VALUES (?,?,?,?)', [$se['id'], $sid, $pv, $ragu]);
    json_out(['ok' => true]);
}

function h_cpns_kumpul(array $a): void
{
    $se = cpns_sesi($a['token']);
    if (!$se) redirect(cu('tryout'));
    cpns_nilai_sesi($se);
    redirect(cu('hasil/' . $se['token']));
}

function h_cpns_hasil(array $a): void
{
    $se = cpns_sesi($a['token']);
    if (!$se) redirect(cu('tryout'));
    if (!$se['selesai']) {
        if (strtotime($se['batas']) >= time()) redirect(cu('ujian/' . $se['token']));
        cpns_nilai_sesi($se);
        $se = cpns_sesi($a['token']);
    }
    $jaw = [];
    foreach (all('SELECT soal_id, pilihan FROM cpns_jawab WHERE sesi_id=?', [$se['id']]) as $j) $jaw[(int)$j['soal_id']] = $j['pilihan'];
    $review = [];
    foreach (cpns_soal_tryout((int)$se['tryout_id']) as $s) {
        $o = cpns_soal_js($s, $s['subtes'], true);
        $o['jawab'] = $jaw[(int)$s['id']] ?? null;
        $o['poin'] = cpns_poin($s, $o['jawab'], $s['subtes']);
        $o['bab'] = $s['bab_judul'];
        $o['babSlug'] = $s['bab_slug'];
        $review[] = $o;
    }
    $sebelum = one('SELECT total FROM cpns_sesi WHERE user_id=? AND tryout_id=? AND selesai IS NOT NULL AND id < ? ORDER BY id DESC LIMIT 1', [$se['user_id'], $se['tryout_id'], $se['id']]);
    view('cpns_hasil', ['se' => $se, 'rincian' => json_decode((string)$se['rincian'], true) ?: [], 'review' => $review, 'sebelum' => $sebelum, 'math' => true], 'cpns');
}

$C = ['mw_cpns'];
route('GET', '/cpns', 'h_cpns');
route('GET', '/cpns/materi', 'h_cpns_materi');
route('GET', '/cpns/materi/{slug}', 'h_cpns_bab');
route('GET', '/cpns/tryout', 'h_cpns_tryout');
route('GET', '/cpns/panduan', 'h_cpns_panduan');
route('GET', '/cpns/premium', 'h_cpns_premium');
route('GET', '/cpns/g/{file}', 'h_cpns_gambar');
route('GET', '/cpns/masuk', 'h_cpns_masuk');
route('POST', '/cpns/masuk', 'h_cpns_masuk_post');
route('GET', '/cpns/daftar', 'h_cpns_daftar');
route('POST', '/cpns/daftar', 'h_cpns_daftar_post');
route('POST', '/cpns/keluar', 'h_cpns_keluar');
route('GET', '/cpns/akun', 'h_cpns_akun', $C);
route('POST', '/cpns/akun', 'h_cpns_akun_post', $C);
route('GET', '/cpns/dashboard', 'h_cpns_dashboard', $C);
route('GET', '/cpns/latihan/{slug}', 'h_cpns_latihan', $C);
route('POST', '/cpns/latihan/jawab', 'h_cpns_latihan_jawab', $C);
route('POST', '/cpns/tryout/{slug}/mulai', 'h_cpns_tryout_mulai', $C);
route('GET', '/cpns/ujian/{token}', 'h_cpns_ujian', $C);
route('POST', '/cpns/ujian/{token}/simpan', 'h_cpns_simpan', $C);
route('POST', '/cpns/ujian/{token}/kumpul', 'h_cpns_kumpul', $C);
route('GET', '/cpns/hasil/{token}', 'h_cpns_hasil', $C);
