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
function is_cpns_host(): bool
{
    return str_starts_with(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), 'cpns.');
}
/** Alamat situs CPNS untuk tautan dari situs utama. Bisa diganti di Pengaturan admin. */
function cpns_url(): string
{
    $u = trim(setting('cpns_url'));
    return $u !== '' ? $u : 'https://cpns.mathletics.id/';
}
/** Alamat situs utama, juga saat halaman dibuka dari subdomain cpns. */
function main_url(string $p = ''): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (str_starts_with(strtolower($host), 'cpns.')) $host = substr($host, 5);
    return ($https ? 'https://' : 'http://') . $host . url($p);
}
/** Di subdomain cpns hanya beranda CPNS, daftar tunggu, robots, dan sitemap yang dilayani; sisanya dialihkan ke situs utama. */
function cpns_host_guard(): void
{
    $p = current_path();
    if (in_array($p, ['/', '/tunggu', '/robots.txt', '/sitemap.xml'], true)) return;
    if ($p === '/cpns') redirect(url(''));
    $q = (string)($_SERVER['QUERY_STRING'] ?? '');
    header('Location: ' . main_url(ltrim($p, '/')) . ($q !== '' ? '?' . $q : ''), true, 301);
    exit;
}

/* ---------- halaman ---------- */
function tka_tanggal(): string
{
    $t = setting('tka_tanggal', '2027-03-29');
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) && strtotime($t) ? $t : '2027-03-29';
}

function h_home(): void
{
    if (is_cpns_host()) {
        h_cpns();
        return;
    }
    $paket = paket_aktif_smp();
    $kelas = null;
    foreach ($paket as $p) if ($p['tipe'] === 'kelas') { $kelas = $p; break; }
    $silabus = $kelas ? all('SELECT urut, judul, topik FROM pertemuan WHERE paket_id=? ORDER BY urut', [$kelas['id']]) : [];
    view('beranda', ['paket' => $paket, 'diag' => tes_diagnostik(), 'kelas' => $kelas, 'silabus' => $silabus, 'tka' => tka_tanggal()]);
}

function h_cpns(): void
{
    view('cpns', ['kanonik' => is_cpns_host() ? abs_url('') : cpns_url()], 'cpns');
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
        $u = array_merge($u, ['paket', 'tes', 'privasi', 'syarat']);
        foreach (all("SELECT slug FROM paket WHERE status='aktif'") as $p) $u[] = 'paket/' . $p['slug'];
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
route('GET', '/cpns', 'h_cpns');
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
