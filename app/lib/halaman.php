<?php
declare(strict_types=1);

/* ---------- pembantu paket ---------- */
function kuota_terpakai(int $paketId): int
{
    $batas = date('Y-m-d H:i:s', time() - 48 * 3600);
    return (int)val(
        "SELECT COUNT(*) FROM pendaftaran WHERE paket_id=? AND (status IN ('menunggu_konfirmasi','lunas') OR (status='menunggu_bayar' AND dibuat > ?))",
        [$paketId, $batas]
    );
}
function kuota_sisa(array $p): ?int
{
    if ($p['kuota'] === null || $p['kuota'] === '') return null;
    return max(0, (int)$p['kuota'] - kuota_terpakai((int)$p['id']));
}
function paket_aktif_smp(): array
{
    return all("SELECT p.* FROM paket p JOIN jenjang j ON j.id=p.jenjang_id WHERE j.kode='SMP' AND p.status='aktif' AND p.harga > 0 ORDER BY p.harga DESC");
}
function tes_diagnostik(): ?array
{
    $t = one("SELECT * FROM tes WHERE publik=1 AND status='aktif' AND tipe='diagnostik' ORDER BY id LIMIT 1");
    if ($t) $t['jumlah'] = (int)val('SELECT COUNT(*) FROM tes_soal ts JOIN soal s ON s.id=ts.soal_id WHERE ts.tes_id=? AND s.aktif=1', [$t['id']]);
    return $t;
}

/* ---------- situs CPNS (cpns.mathletics.id) ---------- */
/** Alamat situs CPNS untuk tautan dari situs utama. Bisa diganti di Pengaturan admin. */
function cpns_url(): string
{
    $u = trim(setting('cpns_url'));
    return $u !== '' ? $u : 'https://cpns.mathletics.id/';
}
/** Di subdomain cpns, halaman khusus situs utama dialihkan ke mathletics.id. */
function cpns_host_guard(): void
{
    $p = current_path();
    if ($p === '/cpns' || str_starts_with($p, '/cpns/')) redirect(url(substr($p, 5) ?: ''));
    if (preg_match('#^/(admin|paket|tes|belajar|privasi|syarat|berkas|qris|daftar/[a-f0-9]{32})(/|$)#', $p) !== 1) return;
    $q = (string)($_SERVER['QUERY_STRING'] ?? '');
    header('Location: ' . main_url(ltrim($p, '/')) . ($q !== '' ? '?' . $q : ''), true, 301);
    exit;
}

/* ---------- media sosial (Pengaturan > Beranda) ---------- */
const SOSMED = [
    'instagram' => ['Instagram', 'https://www.instagram.com/%s/', 'mathletics.id'],
    'tiktok' => ['TikTok', 'https://www.tiktok.com/@%s', 'mathletics.id'],
    'youtube' => ['YouTube', 'https://www.youtube.com/@%s', 'mathletics.id'],
    'facebook' => ['Facebook', 'https://www.facebook.com/%s', ''],
];
/** Akun media sosial yang terisi. Nilai boleh nama akun (mathletics.id / @mathletics.id) atau tautan lengkap. */
function sosmed_list(): array
{
    $out = [];
    foreach (SOSMED as $k => [$nama, $pola, $bawaan]) {
        $v = trim(setting('sosmed_' . $k, $bawaan));
        if ($v === '' || $v === '-') continue;
        if (preg_match('#^https?://#i', $v)) {
            $url = $v;
            $seg = basename(rtrim((string)parse_url($v, PHP_URL_PATH), '/'));
            $akun = $seg !== '' ? '@' . ltrim($seg, '@') : $nama;
        } else {
            $akun = '@' . ltrim($v, '@');
            $url = sprintf($pola, rawurlencode(ltrim($v, '@')));
        }
        $out[] = ['kode' => $k, 'nama' => $nama, 'akun' => $akun, 'url' => $url];
    }
    return $out;
}
function sosmed_ikon(string $k): string
{
    $p = [
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.4" cy="6.6" r="1.3" fill="currentColor"/>',
        'tiktok' => '<path fill="currentColor" d="M16.2 2.5c.4 2.5 1.9 4.1 4.4 4.3v3.3c-1.6.1-3.1-.4-4.4-1.3v6.5a6 6 0 1 1-6-6c.3 0 .7 0 1 .1v3.4a2.7 2.7 0 1 0 1.8 2.5V2.5h3.2z"/>',
        'youtube' => '<rect x="2" y="5" width="20" height="14" rx="4" fill="currentColor"/><path d="M10 9v6l5.2-3z" fill="#fff"/>',
        'facebook' => '<path fill="currentColor" d="M13.6 21v-7.5h2.6l.4-3.1h-3V8.5c0-.9.3-1.5 1.5-1.5h1.6V4.2c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.3H7.9v3.1h2.6V21h3.1z"/>',
    ];
    return '<svg class="sm-ic" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">' . ($p[$k] ?? '') . '</svg>';
}

/** Logo WhatsApp (isi penuh, ikut warna teks). */
function wa_ikon(): string
{
    return '<svg class="ic ic-wa" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.39-1.47-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.06 2.88 1.21 3.08.15.2 2.1 3.2 5.08 4.48.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35m-5.42 7.41h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 0 1-1.51-5.26c0-5.45 4.44-9.88 9.89-9.88 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 0 1 2.89 6.99c0 5.45-4.44 9.88-9.89 9.88m8.41-18.3A11.81 11.81 0 0 0 12.05 0C5.5 0 .16 5.34.16 11.89c0 2.1.55 4.14 1.59 5.95L.06 24l6.31-1.65a11.88 11.88 0 0 0 5.68 1.45h.01c6.55 0 11.89-5.34 11.89-11.89 0-3.18-1.24-6.16-3.49-8.41"/></svg>';
}

/* ---------- halaman ---------- */
function tka_tanggal(): string
{
    $t = setting('tka_tanggal', '2027-03-29');
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) && strtotime($t) ? $t : '2027-03-29';
}

function h_home(): void
{
    $kelas = null;
    foreach (paket_aktif_smp() as $p) if ($p['tipe'] === 'kelas') { $kelas = $p; break; }
    $cpns = 0;
    try {
        cpns_siap();
        $cpns = array_sum(cpns_jml_per_subtes());
    } catch (Throwable $e) {
        error_log('[mathletics home] ' . $e->getMessage());
    }
    view('landing', ['kelas' => $kelas, 'diag' => tes_diagnostik(), 'cpnsSoal' => $cpns]);
}

function h_tka_smp(): void
{
    $paket = paket_aktif_smp();
    $kelas = null;
    foreach ($paket as $p) if ($p['tipe'] === 'kelas') { $kelas = $p; break; }
    $silabus = $kelas ? all('SELECT urut, judul, topik FROM pertemuan WHERE paket_id=? ORDER BY urut', [$kelas['id']]) : [];
    view('tka_smp', ['paket' => $paket, 'diag' => tes_diagnostik(), 'kelas' => $kelas, 'silabus' => $silabus, 'tka' => tka_tanggal()]);
}

function h_privasi(): void
{
    view('privasi', ['title' => 'Kebijakan Privasi']);
}

function h_syarat(): void
{
    view('syarat', ['title' => 'Syarat dan Ketentuan']);
}

function h_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\n";
    foreach (['admin', 'belajar', 'akun', 'masuk', 'keluar', 'ujian', 'daftar', 'berkas', 'qris', 'tunggu'] as $d) echo 'Disallow: ' . url($d) . "\n";
    echo "\nSitemap: " . abs_url('sitemap.xml') . "\n";
}

function h_sitemap(): void
{
    $u = [''];
    if (!is_cpns_host()) {
        $u = array_merge($u, ['tka-smp', 'paket', 'tes', 'privasi', 'syarat']);
        foreach (all("SELECT slug FROM paket WHERE status='aktif'") as $p) $u[] = 'paket/' . $p['slug'];
    } else {
        $u = array_merge($u, cpns_sitemap());
    }
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($u as $x) echo '<url><loc>' . h(abs_url($x)) . '</loc></url>' . "\n";
    echo '</urlset>';
}

function h_paket_list(): void
{
    view('paket_daftar', ['paket' => paket_aktif_smp(), 'diag' => tes_diagnostik()]);
}

function h_paket_detail(array $a): void
{
    $p = one("SELECT * FROM paket WHERE slug=? AND status='aktif'", [$a['slug']]);
    if (!$p) {
        http_response_code(404);
        view('pesan', ['judul' => 'Paket tidak ditemukan', 'isi' => 'Paket ini tidak tersedia atau sudah ditutup.']);
        return;
    }
    view('paket_detail', ['p' => $p, 'sisa' => kuota_sisa($p), 'old' => $_SESSION['old'] ?? [], 'err' => flashes()]);
    unset($_SESSION['old']);
}

function h_daftar_post(array $a): void
{
    $p = one("SELECT * FROM paket WHERE slug=? AND status='aktif'", [$a['slug']]);
    if (!$p) redirect('paket');
    if (post('website') !== '') redirect('paket');   // jebakan bot

    $d = [
        'nama_anak' => mb_substr(post('nama_anak'), 0, 120),
        'kelas' => mb_substr(post('kelas', '9'), 0, 20),
        'nama_ortu' => mb_substr(post('nama_ortu'), 0, 120),
        'hp' => normalize_hp(post('hp')),
        'email' => mb_substr(post('email'), 0, 160),
    ];
    $_SESSION['old'] = $d;
    $err = [];
    if ($d['nama_anak'] === '') $err[] = 'Nama anak wajib diisi.';
    if ($d['nama_ortu'] === '') $err[] = 'Nama orang tua wajib diisi.';
    if (!valid_hp($d['hp'])) $err[] = 'Nomor WhatsApp tidak valid. Contoh: 081234567890.';
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak benar.';
    if (post('setuju') !== '1') $err[] = 'Centang persetujuan orang tua untuk melanjutkan.';
    if ((int)val("SELECT COUNT(*) FROM pendaftaran WHERE hp=? AND dibuat > ?", [$d['hp'], date('Y-m-d H:i:s', time() - 3600)]) >= 3) {
        $err[] = 'Terlalu banyak pendaftaran dari nomor ini dalam satu jam. Coba lagi nanti atau hubungi kami lewat WhatsApp.';
    }
    if ($err) {
        foreach ($err as $e) flash('error', $e);
        redirect('paket/' . $p['slug']);
    }

    $token = bin2hex(random_bytes(16));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if (is_mysql()) q('SELECT id FROM paket WHERE id=? FOR UPDATE', [$p['id']]);
        $sisa = kuota_sisa($p);
        if ($sisa !== null && $sisa <= 0) {
            $pdo->rollBack();
            flash('error', 'Maaf, kuota paket ini sudah penuh.');
            redirect('paket/' . $p['slug']);
        }
        $n = now();
        ins('INSERT INTO pendaftaran (token, paket_id, nama_anak, kelas, nama_ortu, hp, email, status, dibuat, diperbarui) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$token, $p['id'], $d['nama_anak'], $d['kelas'], $d['nama_ortu'], $d['hp'], $d['email'] ?: null, 'menunggu_bayar', $n, $n]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    unset($_SESSION['old']);
    redirect('daftar/' . $token);
}

function h_daftar_status(array $a): void
{
    $r = one('SELECT d.*, p.nama AS paket_nama, p.harga FROM pendaftaran d JOIN paket p ON p.id=d.paket_id WHERE d.token=?', [$a['token']]);
    if (!$r) {
        http_response_code(404);
        view('pesan', ['judul' => 'Pendaftaran tidak ditemukan', 'isi' => 'Tautan ini tidak valid.']);
        return;
    }
    view('daftar_status', ['r' => $r]);
}

function h_bukti_post(array $a): void
{
    $r = one('SELECT * FROM pendaftaran WHERE token=?', [$a['token']]);
    if (!$r || !in_array($r['status'], ['menunggu_bayar', 'menunggu_konfirmasi', 'ditolak'], true)) redirect('paket');
    $path = save_upload($_FILES['bukti'] ?? [], 'uploads', ['image/jpeg' => 'jpg', 'image/png' => 'png'], 3 * 1024 * 1024);
    if (!$path) {
        flash('error', 'Unggahan gagal. Pakai foto JPG atau PNG, maksimal 3 MB.');
        redirect('daftar/' . $r['token']);
    }
    q("UPDATE pendaftaran SET bukti=?, status='menunggu_konfirmasi', catatan=NULL, diperbarui=? WHERE id=?", [$path, now(), $r['id']]);
    flash('ok', 'Bukti pembayaran terkirim. Kami konfirmasi secepatnya lewat WhatsApp.');
    redirect('daftar/' . $r['token']);
}

function h_tunggu(): void
{
    $kode = strtoupper(post('jenjang'));
    $nama = mb_substr(post('nama'), 0, 120);
    $hp = normalize_hp(post('hp'));
    if (!in_array($kode, ['SD', 'SMA', 'UMUM', 'CPNS'], true) || $nama === '' || !valid_hp($hp)) {
        json_out(['ok' => false, 'pesan' => 'Isi nama dan nomor WhatsApp yang benar.'], 422);
    }
    if (!val('SELECT COUNT(*) FROM tunggu WHERE jenjang_kode=? AND hp=?', [$kode, $hp])) {
        ins('INSERT INTO tunggu (jenjang_kode, nama, hp, dibuat) VALUES (?,?,?,?)', [$kode, $nama, $hp, now()]);
    }
    json_out(['ok' => true]);
}

function h_qris(): void
{
    $p = setting('qris');
    if ($p === '') {
        http_response_code(404);
        exit;
    }
    send_file($p);
}

route('GET', '/', 'h_home');
route('GET', '/tka-smp', 'h_tka_smp');
route('GET', '/paket', 'h_paket_list');
route('GET', '/paket/{slug}', 'h_paket_detail');
route('POST', '/paket/{slug}', 'h_daftar_post');
route('GET', '/daftar/{token}', 'h_daftar_status');
route('POST', '/daftar/{token}/bukti', 'h_bukti_post');
route('POST', '/tunggu', 'h_tunggu');
route('GET', '/qris', 'h_qris');
route('GET', '/privasi', 'h_privasi');
route('GET', '/syarat', 'h_syarat');
route('GET', '/robots.txt', 'h_robots');
route('GET', '/sitemap.xml', 'h_sitemap');
