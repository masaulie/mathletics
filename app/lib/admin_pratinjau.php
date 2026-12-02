<?php
declare(strict_types=1);

/* =====================================================================
   Pratinjau dashboard peserta (hanya-baca) dan cek kelengkapan konten.
   Admin melihat /belajar atau /cpns/dashboard persis seperti peserta,
   lewat akun bayangan atau akun peserta tertentu. Semua POST diblokir
   dan setiap INSERT/UPDATE/DELETE ditolak selama pratinjau (lihat core.php).
   ===================================================================== */

function h_admin_pratinjau(): void
{
    cpns_siap();
    $pakets = all("SELECT p.id, p.nama, p.status, p.tipe,
        (SELECT COUNT(*) FROM pertemuan pt WHERE pt.paket_id=p.id) AS pertemuan,
        (SELECT COUNT(*) FROM pertemuan pt WHERE pt.paket_id=p.id AND pt.terbuka=1) AS terbuka,
        (SELECT COUNT(*) FROM berkas b JOIN pertemuan pt ON pt.id=b.pertemuan_id WHERE pt.paket_id=p.id AND b.tampil=1) AS berkas,
        (SELECT COUNT(*) FROM tes t WHERE t.paket_id=p.id AND t.status='aktif') AS tes
        FROM paket p ORDER BY p.status='aktif' DESC, p.id");
    $cpns = [
        'bab' => (int)val('SELECT COUNT(*) FROM cpns_bab WHERE aktif=1'),
        'soal' => array_sum(cpns_jml_per_subtes()),
        'gratis' => (int)val("SELECT COUNT(*) FROM cpns_tryout WHERE status='aktif' AND premium=0"),
        'premium' => (int)val("SELECT COUNT(*) FROM cpns_tryout WHERE status='aktif' AND premium=1"),
    ];
    view('admin_pratinjau', ['pakets' => $pakets, 'cpns' => $cpns, 'cek' => konten_cek(), 'aktif' => $_SESSION['pratinjau'] ?? null], 'admin');
}

function h_admin_pratinjau_mulai(): void
{
    $mode = post('mode');
    if ($mode === 'siswa') {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['paket'] ?? [])))));
        $pakets = $ids ? all('SELECT id, nama FROM paket WHERE id IN (' . implode(',', $ids) . ')') : [];
        if (!$pakets) { flash('error', 'Pilih minimal satu paket untuk dipratinjau.'); redirect('admin/pratinjau'); }
        $u = pratinjau_akun('siswa');
        q('DELETE FROM akses WHERE user_id=?', [$u['id']]);
        foreach ($pakets as $p) ins('INSERT INTO akses (user_id, paket_id, dibuat) VALUES (?,?,?)', [$u['id'], $p['id'], now()]);
        $label = 'siswa dengan paket ' . implode(', ', array_column($pakets, 'nama'));
        $tujuan = 'belajar';
    } elseif ($mode === 'peserta') {
        cpns_siap();
        $u = pratinjau_akun('peserta');
        $prem = post('premium') === '1';
        q('DELETE FROM cpns_premium WHERE user_id=?', [$u['id']]);
        if ($prem) ins('INSERT INTO cpns_premium (user_id, sampai, catatan, diubah) VALUES (?,?,?,?)', [$u['id'], date('Y-m-d', time() + 365 * 86400), 'akun pratinjau', now()]);
        $label = 'peserta CPNS ' . ($prem ? 'Premium' : 'gratis');
        $tujuan = 'cpns/dashboard';
    } elseif ($mode === 'akun') {
        $u = one("SELECT * FROM users WHERE id=? AND peran IN ('siswa','peserta')", [(int)post('uid')]);
        if (!$u) redirect('admin/pratinjau');
        $label = 'sebagai ' . $u['nama'] . ' (' . peran_label($u['peran']) . ')';
        $tujuan = $u['peran'] === 'peserta' ? 'cpns/dashboard' : 'belajar';
    } else {
        redirect('admin/pratinjau');
    }
    $_SESSION['pratinjau'] = ['uid' => (int)$u['id'], 'label' => $label, 'kembali' => $mode === 'akun' ? 'admin/orang/' . (int)$u['id'] : 'admin/pratinjau'];
    audit('pratinjau', mb_substr($label, 0, 110));
    redirect($tujuan);
}

function h_admin_pratinjau_keluar(): void
{
    $k = $_SESSION['pratinjau']['kembali'] ?? 'admin/pratinjau';
    unset($_SESSION['pratinjau']);
    flash('ok', 'Pratinjau selesai.');
    redirect($k);
}

$A = ['mw_admin'];
route('GET', '/admin/pratinjau', 'h_admin_pratinjau', $A);
route('POST', '/admin/pratinjau/mulai', 'h_admin_pratinjau_mulai', $A);
route('POST', '/admin/pratinjau/keluar', 'h_admin_pratinjau_keluar', $A);
