<?php
declare(strict_types=1);

/* =====================================================================
   Profil 360° satu akun (siswa Bimbel maupun peserta CPNS), aksi akun
   yang disatukan, pencarian global, dan log aktivitas.
   ===================================================================== */

/** Aksi audit yang objeknya sebuah akun (bukan pendaftaran), untuk riwayat di profil. */
const AUDIT_AKUN = ['reset_password', 'ubah_status_akun', 'ubah_status_siswa', 'beri_akses', 'cabut_akses', 'cpns_premium', 'cpns_premium_cabut', 'cpns_reset_sandi', 'cpns_aktif'];

function orang_atau_404(array $a): ?array
{
    return one("SELECT * FROM users WHERE id=? AND peran<>'admin'", [(int)$a['id']]);
}

function h_admin_orang(array $a): void
{
    $u = orang_atau_404($a);
    if (!$u) { not_found_admin(); return; }
    cpns_siap();
    $id = (int)$u['id'];
    $hp = (string)$u['hp'];

    $prog = all('SELECT b.subtes, b.judul, COUNT(*) AS n, SUM(l.nilai) AS nilai FROM cpns_latihan l JOIN cpns_soal s ON s.id=l.soal_id JOIN cpns_bab b ON b.id=s.bab_id WHERE l.user_id=? GROUP BY b.id, b.subtes, b.judul ORDER BY ' . cpns_urut_sql('b.subtes') . ', b.judul', [$id]);
    $d = [
        'u' => $u,
        'akses' => all('SELECT a.paket_id, a.dibuat, p.nama FROM akses a JOIN paket p ON p.id=a.paket_id WHERE a.user_id=? ORDER BY a.id', [$id]),
        'pakets' => all('SELECT id, nama FROM paket WHERE id NOT IN (SELECT paket_id FROM akses WHERE user_id=?) ORDER BY id', [$id]),
        'daftar' => all('SELECT d.id, d.nama_anak, d.status, d.diperbarui, p.nama AS paket_nama, p.harga FROM pendaftaran d JOIN paket p ON p.id=d.paket_id WHERE d.user_id=?' . ($hp !== '' ? ' OR d.hp=?' : '') . ' ORDER BY d.id DESC LIMIT 20', $hp !== '' ? [$id, $hp] : [$id]),
        'tes' => all('SELECT pc.token, pc.mulai, pc.selesai, pc.skor, t.judul, t.id AS tes_id FROM percobaan pc JOIN tes t ON t.id=pc.tes_id WHERE pc.user_id=?' . ($hp !== '' ? ' OR (pc.user_id IS NULL AND pc.hp=?)' : '') . ' ORDER BY pc.id DESC LIMIT 20', $hp !== '' ? [$id, $hp] : [$id]),
        'prem' => one('SELECT * FROM cpns_premium WHERE user_id=?', [$id]),
        'bayar' => all('SELECT b.*, a.nama AS admin_nama FROM cpns_bayar b LEFT JOIN users a ON a.id=b.admin_id WHERE b.user_id=? ORDER BY b.id DESC LIMIT 20', [$id]),
        'sesi' => all('SELECT se.*, t.judul FROM cpns_sesi se JOIN cpns_tryout t ON t.id=se.tryout_id WHERE se.user_id=? ORDER BY se.id DESC LIMIT 20', [$id]),
        'prog' => $prog,
        'log' => all('SELECT a.aksi, a.objek, a.waktu, u.nama AS oleh FROM audit a LEFT JOIN users u ON u.id=a.user_id WHERE a.aksi IN (' . implode(',', array_fill(0, count(AUDIT_AKUN), '?')) . ') AND (a.objek IN (?, ?) OR a.objek LIKE ?) ORDER BY a.id DESC LIMIT 15',
            [...AUDIT_AKUN, '#' . $id, $u['nama'], '#' . $id . ' %']),
        'tunggu' => $hp !== '' ? all('SELECT jenjang_kode, dibuat FROM tunggu WHERE hp=? ORDER BY id DESC', [$hp]) : [],
        'kred' => $_SESSION['kred'] ?? null,
    ];
    unset($_SESSION['kred']);
    view('admin_orang', $d, 'admin');
}

function h_admin_orang_reset(array $a): void
{
    $u = orang_atau_404($a);
    if (!$u) redirect('admin');
    $pw = temp_password();
    q('UPDATE users SET sandi=?, harus_ganti=1 WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    audit('reset_password', '#' . $u['id'] . ' ' . $u['nama']);
    $_SESSION['kred'] = buat_kredensial($u['nama'], (string)$u['hp'], $pw, $u['peran']);
    redirect('admin/orang/' . $u['id']);
}

function h_admin_orang_aktif(array $a): void
{
    $u = orang_atau_404($a);
    if (!$u) redirect('admin');
    q('UPDATE users SET aktif=? WHERE id=?', [(int)$u['aktif'] === 1 ? 0 : 1, $u['id']]);
    audit('ubah_status_akun', '#' . $u['id'] . ' ' . $u['nama']);
    flash('ok', (int)$u['aktif'] ? 'Akun dinonaktifkan.' : 'Akun diaktifkan lagi.');
    redirect('admin/orang/' . $u['id']);
}

/** Beri atau cabut akses paket Bimbel secara manual (misalnya bayar tunai atau beasiswa). */
function h_admin_orang_akses(array $a): void
{
    $u = orang_atau_404($a);
    if (!$u) redirect('admin');
    $pid = (int)post('paket_id');
    $p = one('SELECT id, nama FROM paket WHERE id=?', [$pid]);
    if (!$p) redirect('admin/orang/' . $u['id']);
    if (post('aksi') === 'cabut') {
        q('DELETE FROM akses WHERE user_id=? AND paket_id=?', [$u['id'], $pid]);
        audit('cabut_akses', '#' . $u['id'] . ' ' . $p['nama']);
        flash('ok', 'Akses ' . $p['nama'] . ' dicabut.');
    } else {
        if ($u['peran'] !== 'siswa') { flash('error', 'Akses paket Bimbel hanya untuk akun siswa.'); redirect('admin/orang/' . $u['id']); }
        if (!val('SELECT COUNT(*) FROM akses WHERE user_id=? AND paket_id=?', [$u['id'], $pid])) ins('INSERT INTO akses (user_id, paket_id, dibuat) VALUES (?,?,?)', [$u['id'], $pid, now()]);
        audit('beri_akses', '#' . $u['id'] . ' ' . $p['nama']);
        flash('ok', 'Akses ' . $p['nama'] . ' diberikan.');
    }
    redirect('admin/orang/' . $u['id']);
}

/** Aktifkan/cabut Premium CPNS. Setiap aktivasi dicatat di cpns_bayar beserta nominalnya, sehingga masuk ke omzet. */
function h_admin_orang_premium(array $a): void
{
    cpns_siap();
    $u = orang_atau_404($a);
    if (!$u) redirect('admin/cpns/peserta');
    $id = (int)$u['id'];
    if (post('aksi') === 'cabut') {
        q('DELETE FROM cpns_premium WHERE user_id=?', [$id]);
        audit('cpns_premium_cabut', '#' . $id . ' ' . $u['nama']);
        flash('ok', 'Premium dicabut.');
        redirect('admin/orang/' . $id);
    }
    $sampai = post('sampai');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai) || !strtotime($sampai)) {
        $bulan = max(1, min(24, (int)post('bulan', '3')));
        // perpanjang dari tanggal berakhir kalau masih aktif, supaya sisa masa aktif tidak hangus
        $dasar = (string)val('SELECT sampai FROM cpns_premium WHERE user_id=?', [$id]);
        $dari = $dasar >= date('Y-m-d') ? strtotime($dasar) : time();
        $sampai = date('Y-m-d', strtotime("+$bulan months", $dari));
    }
    $cat = mb_substr(post('catatan'), 0, 160);
    $nominal = max(0, (int)preg_replace('/\D/', '', post('nominal')));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if (val('SELECT COUNT(*) FROM cpns_premium WHERE user_id=?', [$id])) q('UPDATE cpns_premium SET sampai=?, catatan=?, diubah=? WHERE user_id=?', [$sampai, $cat, now(), $id]);
        else q('INSERT INTO cpns_premium (user_id, sampai, catatan, diubah) VALUES (?,?,?,?)', [$id, $sampai, $cat, now()]);
        ins('INSERT INTO cpns_bayar (user_id, nominal, sampai, catatan, admin_id, waktu) VALUES (?,?,?,?,?,?)', [$id, $nominal, $sampai, $cat, me()['id'], now()]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    audit('cpns_premium', '#' . $id . ' ' . $u['nama'] . ' s.d. ' . $sampai);
    flash('ok', 'Premium aktif sampai ' . tgl($sampai) . ($nominal ? ' (' . rupiah($nominal) . ' tercatat).' : '.'));
    redirect('admin/orang/' . $id);
}

/** Alamat lama /admin/siswa/{id} dan /admin/cpns/peserta/{id} diarahkan ke profil terpadu. */
function h_admin_orang_alih(array $a): void { redirect('admin/orang/' . (int)$a['id']); }

/* ---------- pencarian global ---------- */
function h_admin_cari(): void
{
    $q = mb_substr(qs('q'), 0, 80);
    $hasil = ['orang' => [], 'daftar' => [], 'tes' => [], 'tunggu' => []];
    if ($q !== '' && preg_match('/^#?(\d+)$/', $q, $m) && str_starts_with($q, '#')) {
        $r = one('SELECT id FROM pendaftaran WHERE id=?', [(int)$m[1]]);
        if ($r) redirect('admin/pendaftaran/' . $r['id']);
    }
    if (mb_strlen($q) >= 2) {
        $like = '%' . $q . '%';
        $hpLike = '%' . hp_cari($q) . '%';
        $hasil['orang'] = all("SELECT id, nama, hp, email, peran, aktif FROM users WHERE peran<>'admin' AND " . bukan_pratinjau('users') . " AND (nama LIKE ? OR hp LIKE ? OR email LIKE ?) ORDER BY id DESC LIMIT 30", [$like, $hpLike, $like]);
        $hasil['daftar'] = all('SELECT d.id, d.nama_anak, d.nama_ortu, d.hp, d.status, p.nama AS paket_nama FROM pendaftaran d JOIN paket p ON p.id=d.paket_id WHERE d.nama_anak LIKE ? OR d.nama_ortu LIKE ? OR d.hp LIKE ? ORDER BY d.id DESC LIMIT 30', [$like, $like, $hpLike]);
        $hasil['tes'] = all('SELECT pc.token, pc.nama, pc.hp, pc.selesai, pc.skor, t.judul FROM percobaan pc JOIN tes t ON t.id=pc.tes_id WHERE pc.user_id IS NULL AND (pc.nama LIKE ? OR pc.hp LIKE ?) ORDER BY pc.id DESC LIMIT 20', [$like, $hpLike]);
        $hasil['tunggu'] = all('SELECT * FROM tunggu WHERE nama LIKE ? OR hp LIKE ? ORDER BY id DESC LIMIT 20', [$like, $hpLike]);
    }
    if (count($hasil['orang']) === 1 && !$hasil['daftar'] && !$hasil['tes'] && !$hasil['tunggu']) redirect('admin/orang/' . $hasil['orang'][0]['id']);
    view('admin_cari', ['q' => $q, 'hasil' => $hasil], 'admin');
}

/* ---------- log aktivitas ---------- */
function h_admin_audit(): void
{
    $aksi = qs('aksi');
    $cari = qs('q');
    $w = ['1=1'];
    $p = [];
    if ($aksi !== '') { $w[] = 'a.aksi=?'; $p[] = $aksi; }
    if ($cari !== '') { $w[] = 'a.objek LIKE ?'; $p[] = '%' . $cari . '%'; }
    $pg = paginate('a.*, u.nama AS oleh', 'audit a LEFT JOIN users u ON u.id=a.user_id WHERE ' . implode(' AND ', $w), $p, 'a.id DESC', 100);
    view('admin_audit', ['pg' => $pg, 'aksi' => $aksi, 'cari' => $cari, 'daftarAksi' => array_column(all('SELECT DISTINCT aksi FROM audit ORDER BY aksi'), 'aksi')], 'admin');
}

/* ---------- ekspor peserta CPNS ---------- */
function h_admin_cpns_peserta_csv(): void
{
    cpns_siap();
    $rows = array_map(fn($r) => [$r['id'], $r['nama'], $r['hp'], $r['email'], $r['sampai'] && $r['sampai'] >= date('Y-m-d') ? 'Premium s.d. ' . $r['sampai'] : 'Gratis', $r['dibuat'], $r['terakhir_masuk']],
        all("SELECT u.*, pr.sampai FROM users u LEFT JOIN cpns_premium pr ON pr.user_id=u.id WHERE u.peran='peserta' ORDER BY u.id DESC"));
    audit('ekspor_peserta_cpns', count($rows) . ' baris');
    csv_out('peserta-cpns-' . date('Ymd') . '.csv', ['ID', 'Nama', 'WhatsApp', 'Email', 'Akses', 'Daftar', 'Terakhir masuk'], $rows);
}

$A = ['mw_admin'];
route('GET', '/admin/cari', 'h_admin_cari', $A);
route('GET', '/admin/audit', 'h_admin_audit', $A);
route('GET', '/admin/orang/{id}', 'h_admin_orang', $A);
route('POST', '/admin/orang/{id}/reset', 'h_admin_orang_reset', $A);
route('POST', '/admin/orang/{id}/aktif', 'h_admin_orang_aktif', $A);
route('POST', '/admin/orang/{id}/akses', 'h_admin_orang_akses', $A);
route('POST', '/admin/orang/{id}/premium', 'h_admin_orang_premium', $A);
route('GET', '/admin/cpns/peserta.csv', 'h_admin_cpns_peserta_csv', $A);
// alamat lama tetap jalan
route('GET', '/admin/siswa/{id}', 'h_admin_orang_alih', $A);
route('GET', '/admin/cpns/peserta/{id}', 'h_admin_orang_alih', $A);
route('POST', '/admin/siswa/{id}/reset', 'h_admin_orang_reset', $A);
route('POST', '/admin/siswa/{id}/aktif', 'h_admin_orang_aktif', $A);
route('POST', '/admin/cpns/peserta/{id}/premium', 'h_admin_orang_premium', $A);
route('POST', '/admin/cpns/peserta/{id}/reset', 'h_admin_orang_reset', $A);
route('POST', '/admin/cpns/peserta/{id}/aktif', 'h_admin_orang_aktif', $A);
