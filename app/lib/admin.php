<?php
declare(strict_types=1);

function abs_url(string $p = ''): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($p);
}
function not_found_admin(): void
{
    http_response_code(404);
    view('pesan', ['judul' => 'Data tidak ditemukan', 'isi' => 'Data yang kamu cari tidak ada atau sudah dihapus.'], 'admin');
}

/* ---------- ringkasan: inbox tindakan dari semua produk ---------- */
function h_admin(): void
{
    $hari = fn(int $n) => date('Y-m-d H:i:s', time() - $n * 86400);
    $cpns = tabel_ada('cpns_premium') && tabel_ada('cpns_sesi');
    $bayarCpns = tabel_ada('cpns_bayar');
    $np = bukan_pratinjau();
    $s = [
        'menunggu' => admin_hitung()['bayar'],
        'belum_bayar' => (int)val("SELECT COUNT(*) FROM pendaftaran WHERE status='menunggu_bayar'"),
        'siswa' => (int)val("SELECT COUNT(*) FROM users u WHERE u.peran='siswa' AND u.aktif=1 AND $np"),
        'peserta' => (int)val("SELECT COUNT(*) FROM users u WHERE u.peran='peserta' AND $np"),
        'peserta7' => (int)val("SELECT COUNT(*) FROM users u WHERE u.peran='peserta' AND u.dibuat > ? AND $np", [$hari(7)]),
        'premium' => $cpns ? (int)val("SELECT COUNT(*) FROM cpns_premium pr JOIN users u ON u.id=pr.user_id WHERE pr.sampai >= ? AND $np", [date('Y-m-d')]) : 0,
        'diag7' => (int)val('SELECT COUNT(*) FROM percobaan pc JOIN tes t ON t.id=pc.tes_id WHERE t.publik=1 AND pc.selesai IS NOT NULL AND pc.selesai > ?', [$hari(7)]),
        'tryout7' => $cpns ? (int)val('SELECT COUNT(*) FROM cpns_sesi WHERE selesai IS NOT NULL AND selesai > ?', [$hari(7)]) : 0,
        'rata' => $cpns ? (int)round((float)val("SELECT AVG(se.total) FROM cpns_sesi se JOIN cpns_tryout t ON t.id=se.tryout_id WHERE se.selesai IS NOT NULL AND t.jenis='SKD'")) : 0,
        'lulus' => $cpns ? (int)val('SELECT COUNT(*) FROM cpns_sesi WHERE lulus=1') : 0,
        'dinilai' => $cpns ? (int)val('SELECT COUNT(*) FROM cpns_sesi WHERE lulus IS NOT NULL') : 0,
        'tunggu' => (int)val('SELECT COUNT(*) FROM tunggu'),
        'omzet30_b' => (int)val("SELECT COALESCE(SUM(p.harga),0) FROM pendaftaran d JOIN paket p ON p.id=d.paket_id WHERE d.status='lunas' AND d.diperbarui > ?", [$hari(30)]),
        'omzet30_c' => $bayarCpns ? (int)val('SELECT COALESCE(SUM(nominal),0) FROM cpns_bayar WHERE waktu > ?', [$hari(30)]) : 0,
        'omzet' => (int)val("SELECT COALESCE(SUM(p.harga),0) FROM pendaftaran d JOIN paket p ON p.id=d.paket_id WHERE d.status='lunas'") + ($bayarCpns ? (int)val('SELECT COALESCE(SUM(nominal),0) FROM cpns_bayar') : 0),
    ];
    $kuota = kuota_terpakai_semua();
    $paket = [];
    foreach (all("SELECT id, nama, kuota FROM paket WHERE status='aktif' AND kuota IS NOT NULL AND kuota > 0") as $p) {
        $p['terpakai'] = $kuota[(int)$p['id']] ?? 0;
        $paket[] = $p;
    }
    // aktivitas terbaru lintas produk
    $baru = [];
    foreach (all('SELECT d.id, d.nama_anak AS nama, d.status, d.dibuat AS waktu, p.nama AS ket FROM pendaftaran d JOIN paket p ON p.id=d.paket_id ORDER BY d.id DESC LIMIT 6') as $r) $baru[] = ['daftar', $r];
    foreach (all("SELECT u.id, u.nama, u.dibuat AS waktu FROM users u WHERE u.peran='peserta' AND $np ORDER BY u.id DESC LIMIT 6") as $r) $baru[] = ['peserta', $r];
    if ($cpns) foreach (all('SELECT se.user_id AS id, u.nama, se.selesai AS waktu, se.total, se.lulus, t.judul AS ket FROM cpns_sesi se JOIN users u ON u.id=se.user_id JOIN cpns_tryout t ON t.id=se.tryout_id WHERE se.selesai IS NOT NULL ORDER BY se.selesai DESC LIMIT 6') as $r) $baru[] = ['tryout', $r];
    usort($baru, fn($a, $b) => strcmp((string)$b[1]['waktu'], (string)$a[1]['waktu']));
    $asas = function_exists('asas_set') ? asas_set() : [];
    $kka = function_exists('kka_set') ? kka_set() : [];
    view('admin_ringkasan', [
        's' => $s, 'cpns' => $cpns,
        'konfirmasi' => all("SELECT d.id, d.nama_anak, d.diperbarui, p.nama AS paket_nama, p.harga FROM pendaftaran d JOIN paket p ON p.id=d.paket_id WHERE d.status='menunggu_konfirmasi' ORDER BY d.diperbarui LIMIT 10"),
        // belum bayar lebih dari sehari tapi masih segar (< 7 hari): saatnya diingatkan lewat WA
        'ingatkan' => all("SELECT d.id, d.nama_anak, d.nama_ortu, d.hp, d.token, d.dibuat, p.nama AS paket_nama FROM pendaftaran d JOIN paket p ON p.id=d.paket_id WHERE d.status='menunggu_bayar' AND d.dibuat < ? AND d.dibuat > ? ORDER BY d.dibuat DESC LIMIT 6", [$hari(1), $hari(7)]),
        'berakhir' => $cpns ? all("SELECT u.id, u.nama, u.hp, pr.sampai FROM cpns_premium pr JOIN users u ON u.id=pr.user_id WHERE pr.sampai >= ? AND pr.sampai <= ? AND $np ORDER BY pr.sampai LIMIT 6", [date('Y-m-d'), date('Y-m-d', time() + 7 * 86400)]) : [],
        'pasif' => all("SELECT id, nama, hp, terakhir_masuk FROM users WHERE peran='siswa' AND aktif=1 AND (terakhir_masuk IS NULL OR terakhir_masuk < ?) ORDER BY terakhir_masuk LIMIT 6", [$hari(3)]),
        'paket' => $paket,
        'cek' => konten_cek(),
        'baru' => array_slice($baru, 0, 8),
        'asasBuka' => !empty($asas['buka']),
        'kkaBuka' => !empty($kka['buka']),
    ], 'admin');
}

/** Tab bersama halaman Pengguna (siswa, peserta CPNS, daftar tunggu). */
function pengguna_tabs(string $aktif): string
{
    $np = bukan_pratinjau();
    return ui_tabs([
        'siswa' => ['Siswa Bimbel', url('admin/siswa'), (int)val("SELECT COUNT(*) FROM users u WHERE u.peran='siswa' AND $np")],
        'peserta' => ['Peserta CPNS', url('admin/cpns/peserta'), (int)val("SELECT COUNT(*) FROM users u WHERE u.peran='peserta' AND $np")],
        'tunggu' => ['Daftar tunggu', url('admin/tunggu'), (int)val('SELECT COUNT(*) FROM tunggu')],
    ], $aktif);
}

/* ---------- pendaftaran dan pembayaran ---------- */
function h_admin_pendaftaran(): void
{
    $st = qs('status', 'menunggu_konfirmasi');
    $valid = ['menunggu_konfirmasi', 'menunggu_bayar', 'lunas', 'ditolak', 'semua'];
    if (!in_array($st, $valid, true)) $st = 'menunggu_konfirmasi';
    [$dari, $p] = pendaftaran_saring($st, qs('q'));
    $pg = paginate('d.*, p.nama AS paket_nama', $dari, $p, 'd.id DESC');
    $jml = [];
    foreach (all('SELECT status, COUNT(*) AS n FROM pendaftaran GROUP BY status') as $r) $jml[$r['status']] = (int)$r['n'];
    view('admin_pendaftaran', ['pg' => $pg, 'st' => $st, 'cari' => qs('q'), 'jml' => $jml], 'admin');
}

/** Bagian FROM/WHERE daftar pendaftaran, dipakai tampilan dan ekspor CSV. */
function pendaftaran_saring(string $st, string $cari): array
{
    $w = ['1=1'];
    $p = [];
    if ($st !== 'semua') { $w[] = 'd.status=?'; $p[] = $st; }
    if ($cari !== '') {
        $w[] = '(d.nama_anak LIKE ? OR d.nama_ortu LIKE ? OR d.hp LIKE ?)';
        array_push($p, '%' . $cari . '%', '%' . $cari . '%', '%' . hp_cari($cari) . '%');
    }
    return ['pendaftaran d JOIN paket p ON p.id=d.paket_id WHERE ' . implode(' AND ', $w), $p];
}

function h_admin_pendaftaran_csv(): void
{
    $st = in_array(qs('status'), ['menunggu_konfirmasi', 'menunggu_bayar', 'lunas', 'ditolak'], true) ? qs('status') : 'semua';
    [$dari, $p] = pendaftaran_saring($st, qs('q'));
    $rows = array_map(fn($r) => [$r['id'], $r['nama_anak'], $r['kelas'], $r['nama_ortu'], $r['hp'], $r['email'], $r['paket_nama'], $r['harga'], status_label($r['status'])[0], $r['dibuat'], $r['diperbarui']],
        all("SELECT d.*, p.nama AS paket_nama, p.harga FROM $dari ORDER BY d.id DESC", $p));
    audit('ekspor_pendaftaran', count($rows) . ' baris');
    csv_out('pendaftaran-' . date('Ymd') . '.csv', ['ID', 'Nama anak', 'Kelas', 'Orang tua', 'WhatsApp', 'Email', 'Paket', 'Harga', 'Status', 'Daftar', 'Diperbarui'], $rows);
}

function h_admin_pendaftaran_detail(array $a): void
{
    $r = one('SELECT d.*, p.nama AS paket_nama, p.harga FROM pendaftaran d JOIN paket p ON p.id=d.paket_id WHERE d.id=?', [(int)$a['id']]);
    if (!$r) { not_found_admin(); return; }
    $kred = $_SESSION['kred'] ?? null;
    unset($_SESSION['kred']);
    // pendaftaran lain dari nomor yang sama: membantu melihat orang tua yang mendaftarkan lebih dari satu paket/anak
    $lain = all('SELECT d.id, d.nama_anak, d.status, p.nama AS paket_nama FROM pendaftaran d JOIN paket p ON p.id=d.paket_id WHERE d.hp=? AND d.id<>? ORDER BY d.id DESC LIMIT 10', [$r['hp'], $r['id']]);
    $akun = $r['user_id'] ? one('SELECT id, nama, peran FROM users WHERE id=?', [$r['user_id']]) : one('SELECT id, nama, peran FROM users WHERE hp=?', [$r['hp']]);
    view('admin_pendaftaran_detail', ['r' => $r, 'kred' => $kred, 'lain' => $lain, 'akun' => $akun], 'admin');
}

function h_admin_bukti(array $a): void
{
    $r = one('SELECT bukti FROM pendaftaran WHERE id=?', [(int)$a['id']]);
    if (!$r || !$r['bukti']) { http_response_code(404); exit('Tidak ada bukti.'); }
    send_file($r['bukti']);
}

function h_admin_konfirmasi(array $a): void
{
    $r = one('SELECT * FROM pendaftaran WHERE id=?', [(int)$a['id']]);
    if (!$r || !in_array($r['status'], ['menunggu_konfirmasi', 'menunggu_bayar', 'ditolak'], true)) redirect('admin/pendaftaran');
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $baru = false;
        $pw = '';
        $user = one('SELECT * FROM users WHERE hp=?', [$r['hp']]);
        if ($user && $user['peran'] !== 'siswa') throw new RuntimeException('Nomor ini dipakai akun non-siswa.');
        if (!$user) {
            $pw = temp_password();
            $uid = ins('INSERT INTO users (peran, nama, hp, email, sandi, harus_ganti, aktif, dibuat) VALUES (?,?,?,?,?,1,1,?)',
                ['siswa', $r['nama_anak'], $r['hp'], null, password_hash($pw, PASSWORD_DEFAULT), now()]);
            $baru = true;
        } else {
            $uid = (int)$user['id'];
            q('UPDATE users SET aktif=1 WHERE id=?', [$uid]);
        }
        if (!val('SELECT COUNT(*) FROM akses WHERE user_id=? AND paket_id=?', [$uid, $r['paket_id']])) {
            ins('INSERT INTO akses (user_id, paket_id, dibuat) VALUES (?,?,?)', [$uid, $r['paket_id'], now()]);
        }
        q("UPDATE pendaftaran SET status='lunas', user_id=?, catatan=NULL, diperbarui=? WHERE id=?", [$uid, now(), $r['id']]);
        audit('konfirmasi_bayar', '#' . $r['id'] . ' ' . $r['nama_anak']);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', 'Gagal: ' . $e->getMessage());
        redirect('admin/pendaftaran/' . $r['id']);
    }
    if ($baru) $_SESSION['kred'] = buat_kredensial($r['nama_anak'], $r['hp'], $pw);
    else flash('ok', 'Pembayaran dikonfirmasi. Nomor ini sudah punya akun, akses paket ditambahkan ke akun yang sama.');
    redirect('admin/pendaftaran/' . $r['id']);
}

function h_admin_tolak(array $a): void
{
    $r = one('SELECT * FROM pendaftaran WHERE id=?', [(int)$a['id']]);
    if (!$r) redirect('admin/pendaftaran');
    $cat = mb_substr(post('catatan', 'Bukti pembayaran belum sesuai.'), 0, 255);
    q("UPDATE pendaftaran SET status='ditolak', catatan=?, diperbarui=? WHERE id=?", [$cat, now(), $r['id']]);
    audit('tolak_bayar', '#' . $r['id']);
    flash('ok', 'Pendaftaran ditandai ditolak. Orang tua bisa mengunggah ulang bukti lewat tautan pendaftarannya.');
    redirect('admin/pendaftaran/' . $r['id']);
}

/* ---------- siswa (detail, reset, aktif ada di admin_orang.php) ---------- */
function siswa_saring(string $cari, int $paket): array
{
    $w = ["u.peran='siswa'", bukan_pratinjau()];
    $p = [];
    if ($cari !== '') { $w[] = '(u.nama LIKE ? OR u.hp LIKE ?)'; array_push($p, '%' . $cari . '%', '%' . hp_cari($cari) . '%'); }
    if ($paket) { $w[] = 'u.id IN (SELECT user_id FROM akses WHERE paket_id=?)'; $p[] = $paket; }
    if (qs('status') === 'aktif') $w[] = 'u.aktif=1';
    if (qs('status') === 'nonaktif') $w[] = 'u.aktif=0';
    if (qs('status') === 'pasif') { $w[] = 'u.aktif=1 AND (u.terakhir_masuk IS NULL OR u.terakhir_masuk < ?)'; $p[] = date('Y-m-d H:i:s', time() - 3 * 86400); }
    return ['users u WHERE ' . implode(' AND ', $w), $p];
}

function h_admin_siswa(): void
{
    $cari = qs('q');
    $paket = (int)qs('paket');
    [$dari, $p] = siswa_saring($cari, $paket);
    $pg = paginate('u.*, (SELECT COUNT(*) FROM akses a WHERE a.user_id=u.id) AS jml_paket', $dari, $p, 'u.id DESC');
    view('admin_siswa', ['pg' => $pg, 'cari' => $cari, 'paket' => $paket, 'pakets' => all('SELECT id, nama FROM paket ORDER BY id')], 'admin');
}

function h_admin_siswa_csv(): void
{
    [$dari, $p] = siswa_saring(qs('q'), (int)qs('paket'));
    $gc = is_mysql() ? "GROUP_CONCAT(pk.nama SEPARATOR ', ')" : "GROUP_CONCAT(pk.nama, ', ')";
    $rows = array_map(fn($r) => [$r['id'], $r['nama'], $r['hp'], $r['paket'] ?? '', (int)$r['aktif'] ? 'aktif' : 'nonaktif', $r['dibuat'], $r['terakhir_masuk']],
        all("SELECT u.*, (SELECT $gc FROM akses a JOIN paket pk ON pk.id=a.paket_id WHERE a.user_id=u.id) AS paket FROM $dari ORDER BY u.id DESC", $p));
    audit('ekspor_siswa', count($rows) . ' baris');
    csv_out('siswa-' . date('Ymd') . '.csv', ['ID', 'Nama', 'Nomor HP', 'Paket', 'Status', 'Dibuat', 'Terakhir masuk'], $rows);
}

/* ---------- paket ---------- */
function h_admin_paket(): void
{
    $kuota = kuota_terpakai_semua();
    $rows = all('SELECT p.*, j.nama AS jenjang, (SELECT COUNT(*) FROM akses a JOIN users u ON u.id=a.user_id WHERE a.paket_id=p.id AND ' . bukan_pratinjau() . ') AS pemegang, (SELECT COUNT(*) FROM pertemuan pt WHERE pt.paket_id=p.id) AS jml_pertemuan, (SELECT COUNT(*) FROM tes t WHERE t.paket_id=p.id) AS jml_tes FROM paket p JOIN jenjang j ON j.id=p.jenjang_id ORDER BY p.id');
    foreach ($rows as &$r) $r['terpakai'] = $kuota[(int)$r['id']] ?? 0;
    unset($r);
    view('admin_paket', ['rows' => $rows], 'admin');
}

function h_admin_paket_form(array $a): void
{
    $jenjang = all('SELECT * FROM jenjang ORDER BY urut');
    if ($a['id'] === 'baru') {
        $p = ['id' => 0, 'jenjang_id' => (int)val("SELECT id FROM jenjang WHERE kode='SMP'"), 'slug' => '', 'nama' => '', 'ringkas' => '', 'deskripsi' => '', 'tipe' => 'kelas', 'harga' => 0, 'harga_normal' => '', 'kuota' => '', 'status' => 'draft', 'jadwal' => ''];
        view('admin_paket_form', ['p' => $p, 'jenjang' => $jenjang, 'tab' => 'info'], 'admin');
        return;
    }
    $p = one('SELECT * FROM paket WHERE id=?', [(int)$a['id']]);
    if (!$p) { not_found_admin(); return; }
    $id = (int)$p['id'];
    $tab = in_array(qs('tab'), ['materi', 'info', 'tes', 'siswa'], true) ? qs('tab') : 'materi';
    $d = ['p' => $p, 'jenjang' => $jenjang, 'tab' => $tab, 'st' => [
        'pemegang' => (int)val('SELECT COUNT(*) FROM akses a JOIN users u ON u.id=a.user_id WHERE a.paket_id=? AND ' . bukan_pratinjau(), [$id]),
        'pertemuan' => (int)val('SELECT COUNT(*) FROM pertemuan WHERE paket_id=?', [$id]),
        'terbuka' => (int)val('SELECT COUNT(*) FROM pertemuan WHERE paket_id=? AND terbuka=1', [$id]),
        'berkas' => (int)val('SELECT COUNT(*) FROM berkas b JOIN pertemuan pt ON pt.id=b.pertemuan_id WHERE pt.paket_id=? AND b.tampil=1', [$id]),
        'tes' => (int)val('SELECT COUNT(*) FROM tes WHERE paket_id=?', [$id]),
        'terpakai' => kuota_terpakai($id),
        'menunggu' => (int)val("SELECT COUNT(*) FROM pendaftaran WHERE paket_id=? AND status='menunggu_konfirmasi'", [$id]),
    ]];
    if ($tab === 'materi') $d['pertemuan'] = all('SELECT pt.*, (SELECT COUNT(*) FROM berkas b WHERE b.pertemuan_id=pt.id) AS jml, (SELECT COUNT(*) FROM berkas b WHERE b.pertemuan_id=pt.id AND b.tampil=1) AS tampil FROM pertemuan pt WHERE pt.paket_id=? ORDER BY pt.urut, pt.id', [$id]);
    if ($tab === 'tes') $d['tes'] = all("SELECT t.*, (SELECT COUNT(*) FROM tes_soal ts WHERE ts.tes_id=t.id) AS jumlah, (SELECT COUNT(*) FROM percobaan pc WHERE pc.tes_id=t.id AND pc.selesai IS NOT NULL) AS selesai FROM tes t WHERE t.paket_id=? ORDER BY t.id DESC", [$id]);
    if ($tab === 'siswa') {
        $d['siswa'] = all('SELECT u.*, a.dibuat AS sejak FROM akses a JOIN users u ON u.id=a.user_id WHERE a.paket_id=? AND ' . bukan_pratinjau() . ' ORDER BY a.id DESC', [$id]);
        $d['daftar'] = all("SELECT * FROM pendaftaran WHERE paket_id=? AND status IN ('menunggu_konfirmasi','menunggu_bayar','ditolak') ORDER BY id DESC LIMIT 30", [$id]);
    }
    view('admin_paket_form', $d, 'admin');
}

function h_admin_paket_simpan(array $a): void
{
    $id = $a['id'] === 'baru' ? 0 : (int)$a['id'];
    $nama = mb_substr(post('nama'), 0, 120);
    $slug = slugify(post('slug') ?: $nama);
    $tipe = in_array(post('tipe'), ['kelas', 'tes', 'mandiri'], true) ? post('tipe') : 'kelas';
    $status = post('status') === 'aktif' ? 'aktif' : 'draft';
    $harga = max(0, (int)preg_replace('/\D/', '', post('harga')));
    $hn = post('harga_normal') === '' ? null : max(0, (int)preg_replace('/\D/', '', post('harga_normal')));
    $kuota = post('kuota') === '' ? null : max(0, (int)post('kuota'));
    $jid = (int)post('jenjang_id');
    if ($nama === '' || !val('SELECT COUNT(*) FROM jenjang WHERE id=?', [$jid])) {
        flash('error', 'Nama paket wajib diisi.');
        redirect('admin/paket/' . ($id ?: 'baru') . '?tab=info');
    }
    if ($status === 'aktif' && $harga <= 0) {
        flash('error', 'Paket aktif harus punya harga lebih dari 0.');
        redirect('admin/paket/' . ($id ?: 'baru') . '?tab=info');
    }
    if (val('SELECT COUNT(*) FROM paket WHERE slug=? AND id<>?', [$slug, $id])) $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 3);
    $f = [$jid, $slug, $nama, mb_substr(post('ringkas'), 0, 255), post('deskripsi'), $tipe, $harga, $hn, $kuota, $status, mb_substr(post('jadwal'), 0, 160)];
    if ($id) {
        q('UPDATE paket SET jenjang_id=?, slug=?, nama=?, ringkas=?, deskripsi=?, tipe=?, harga=?, harga_normal=?, kuota=?, status=?, jadwal=? WHERE id=?', [...$f, $id]);
    } else {
        $id = ins('INSERT INTO paket (jenjang_id, slug, nama, ringkas, deskripsi, tipe, harga, harga_normal, kuota, status, jadwal, dibuat) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [...$f, now()]);
    }
    audit('simpan_paket', $nama);
    flash('ok', 'Paket disimpan.');
    redirect('admin/paket/' . $id . '?tab=info');
}

/* ---------- pertemuan dan berkas ---------- */
/** Daftar pertemuan kini ada di halaman paket (tab Materi). Alamat lama diarahkan ke sana. */
function h_admin_pertemuan(): void
{
    $pid = (int)qs('paket') ?: (int)val("SELECT id FROM paket WHERE tipe='kelas' ORDER BY status='aktif' DESC, id LIMIT 1");
    redirect($pid ? 'admin/paket/' . $pid . '?tab=materi' : 'admin/paket');
}

function h_admin_pertemuan_buka(array $a): void
{
    $pt = one('SELECT * FROM pertemuan WHERE id=?', [(int)$a['id']]);
    if (!$pt) redirect('admin/paket');
    q('UPDATE pertemuan SET terbuka=? WHERE id=?', [post('nilai') === '1' ? 1 : 0, $pt['id']]);
    audit(post('nilai') === '1' ? 'buka_pertemuan' : 'tutup_pertemuan', $pt['judul']);
    redirect('admin/paket/' . $pt['paket_id'] . '?tab=materi');
}

function h_admin_pertemuan_hapus(array $a): void
{
    $pt = one('SELECT * FROM pertemuan WHERE id=?', [(int)$a['id']]);
    if (!$pt) redirect('admin/paket');
    $root = (string)realpath(STORAGE);
    foreach (all('SELECT path FROM berkas WHERE pertemuan_id=? AND path IS NOT NULL', [$pt['id']]) as $b) {
        $f = realpath(STORAGE . '/' . $b['path']);
        if ($f && str_starts_with($f, $root . DIRECTORY_SEPARATOR)) @unlink($f);
    }
    q('DELETE FROM berkas WHERE pertemuan_id=?', [$pt['id']]);
    q('DELETE FROM pertemuan WHERE id=?', [$pt['id']]);
    audit('hapus_pertemuan', $pt['judul']);
    flash('ok', $pt['judul'] . ' dihapus beserta berkasnya.');
    redirect('admin/paket/' . $pt['paket_id'] . '?tab=materi');
}

function h_admin_pertemuan_tambah(): void
{
    $pid = (int)post('paket_id');
    if (!val('SELECT COUNT(*) FROM paket WHERE id=?', [$pid])) redirect('admin/paket');
    $urut = (int)val('SELECT COALESCE(MAX(urut),0) FROM pertemuan WHERE paket_id=?', [$pid]) + 1;
    $id = ins('INSERT INTO pertemuan (paket_id, urut, judul, topik, terbuka) VALUES (?,?,?,?,0)', [$pid, $urut, 'Pertemuan ' . $urut, '']);
    redirect('admin/pertemuan/' . $id);
}

function h_admin_pertemuan_form(array $a): void
{
    $pt = one('SELECT * FROM pertemuan WHERE id=?', [(int)$a['id']]);
    if (!$pt) { not_found_admin(); return; }
    $paket = one('SELECT id, nama FROM paket WHERE id=?', [$pt['paket_id']]);
    $nav = [
        'prev' => val('SELECT id FROM pertemuan WHERE paket_id=? AND (urut < ? OR (urut = ? AND id < ?)) ORDER BY urut DESC, id DESC LIMIT 1', [$pt['paket_id'], $pt['urut'], $pt['urut'], $pt['id']]),
        'next' => val('SELECT id FROM pertemuan WHERE paket_id=? AND (urut > ? OR (urut = ? AND id > ?)) ORDER BY urut, id LIMIT 1', [$pt['paket_id'], $pt['urut'], $pt['urut'], $pt['id']]),
    ];
    view('admin_pertemuan_form', ['pt' => $pt, 'paket' => $paket, 'nav' => $nav, 'berkas' => all('SELECT * FROM berkas WHERE pertemuan_id=? ORDER BY id', [$pt['id']])], 'admin');
}

function tautan_valid(string $u): bool { return (bool)preg_match('#^https?://[^\s]+$#i', $u); }

function h_admin_pertemuan_simpan(array $a): void
{
    $pt = one('SELECT * FROM pertemuan WHERE id=?', [(int)$a['id']]);
    if (!$pt) redirect('admin/pertemuan');
    $tgl = post('tanggal');
    $jam = post('jam');
    $tautan = post('tautan');
    if ($tgl !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) { flash('error', 'Format tanggal tidak valid.'); redirect('admin/pertemuan/' . $pt['id']); }
    if ($jam !== '' && !preg_match('/^\d{2}:\d{2}$/', $jam)) { flash('error', 'Format jam tidak valid.'); redirect('admin/pertemuan/' . $pt['id']); }
    if ($tautan !== '' && !tautan_valid($tautan)) { flash('error', 'Tautan kelas harus diawali http:// atau https://'); redirect('admin/pertemuan/' . $pt['id']); }
    q('UPDATE pertemuan SET urut=?, judul=?, topik=?, tanggal=?, jam=?, tautan=?, terbuka=? WHERE id=?',
        [max(1, (int)post('urut', (string)$pt['urut'])), mb_substr(post('judul', $pt['judul']), 0, 160) ?: $pt['judul'], mb_substr(post('topik'), 0, 160), $tgl ?: null, $jam ?: null, $tautan ?: null, post('terbuka') === '1' ? 1 : 0, $pt['id']]);
    audit('simpan_pertemuan', $pt['judul']);
    flash('ok', 'Pertemuan disimpan.');
    redirect('admin/pertemuan/' . $pt['id']);
}

function h_admin_berkas_tambah(array $a): void
{
    $pt = one('SELECT * FROM pertemuan WHERE id=?', [(int)$a['id']]);
    if (!$pt) redirect('admin/pertemuan');
    $jenis = in_array(post('jenis'), ['modul', 'worksheet', 'kunci', 'slide', 'lain'], true) ? post('jenis') : 'lain';
    $judul = mb_substr(post('judul'), 0, 160) ?: ucfirst($jenis);
    $url = post('url');
    $path = null;
    if (!empty($_FILES['berkas']['name'])) {
        $path = save_upload($_FILES['berkas'], 'materi', ['application/pdf' => 'pdf', 'image/png' => 'png', 'image/jpeg' => 'jpg'], 25 * 1024 * 1024);
        if (!$path) { flash('error', 'Unggahan gagal. Pakai PDF, PNG, atau JPG maksimal 25 MB.'); redirect('admin/pertemuan/' . $pt['id']); }
    } elseif ($url === '' || !tautan_valid($url)) {
        flash('error', 'Pilih berkas, atau isi tautan yang diawali http:// atau https://');
        redirect('admin/pertemuan/' . $pt['id']);
    }
    ins('INSERT INTO berkas (pertemuan_id, jenis, judul, path, url, tampil) VALUES (?,?,?,?,?,1)', [$pt['id'], $jenis, $judul, $path, $path ? null : $url]);
    audit('tambah_berkas', $judul);
    flash('ok', 'Berkas ditambahkan.');
    redirect('admin/pertemuan/' . $pt['id']);
}

function h_admin_berkas_tampil(array $a): void
{
    $b = one('SELECT * FROM berkas WHERE id=?', [(int)$a['id']]);
    if (!$b) redirect('admin/pertemuan');
    q('UPDATE berkas SET tampil=? WHERE id=?', [(int)$b['tampil'] === 1 ? 0 : 1, $b['id']]);
    redirect('admin/pertemuan/' . $b['pertemuan_id']);
}

function h_admin_berkas_hapus(array $a): void
{
    $b = one('SELECT * FROM berkas WHERE id=?', [(int)$a['id']]);
    if (!$b) redirect('admin/pertemuan');
    if ($b['path']) {
        $p = realpath(STORAGE . '/' . $b['path']);
        if ($p && str_starts_with($p, (string)realpath(STORAGE) . DIRECTORY_SEPARATOR)) @unlink($p);
    }
    q('DELETE FROM berkas WHERE id=?', [$b['id']]);
    audit('hapus_berkas', $b['judul']);
    redirect('admin/pertemuan/' . $b['pertemuan_id']);
}

/* ---------- bank soal ---------- */
/** Filter daftar soal dari parameter GET; dipakai tampilan, ekspor, dan aksi massal. */
function soal_saring(): array
{
    $f = ['topik' => (int)qs('topik'), 'q' => qs('q'), 'tingkat' => (int)qs('tingkat'), 'status' => qs('status'), 'urut' => qs('urut')];
    $w = ['1=1'];
    $p = [];
    if ($f['topik']) { $w[] = 's.topik_id=?'; $p[] = $f['topik']; }
    if ($f['q'] !== '') { $w[] = '(s.teks LIKE ? OR s.pembahasan LIKE ?)'; array_push($p, '%' . $f['q'] . '%', '%' . $f['q'] . '%'); }
    if (in_array($f['tingkat'], [1, 2, 3], true)) { $w[] = 's.tingkat=?'; $p[] = $f['tingkat']; }
    if ($f['status'] === 'aktif') $w[] = 's.aktif=1';
    if ($f['status'] === 'nonaktif') $w[] = 's.aktif=0';
    if ($f['status'] === 'contoh') $w[] = 's.contoh=1';
    if ($f['status'] === 'bebas') $w[] = 'NOT EXISTS (SELECT 1 FROM tes_soal ts WHERE ts.soal_id=s.id)';
    return ['soal s JOIN topik t ON t.id=s.topik_id WHERE ' . implode(' AND ', $w), $p, $f];
}

function h_admin_soal(): void
{
    [$dari, $p, $f] = soal_saring();
    $urut = ['lama' => 's.id', 'tingkat' => 's.tingkat, s.id DESC', 'topik' => 't.nama, s.id'][$f['urut']] ?? 's.id DESC';
    $pg = paginate('s.*, t.nama AS topik_nama, (SELECT COUNT(*) FROM tes_soal ts WHERE ts.soal_id=s.id) AS dipakai', $dari, $p, $urut, 30);
    $topiks = all('SELECT t.id, t.nama, COUNT(s.id) AS jml, SUM(CASE WHEN s.aktif=1 THEN 1 ELSE 0 END) AS aktif FROM topik t LEFT JOIN soal s ON s.topik_id=t.id GROUP BY t.id, t.nama ORDER BY t.nama');
    $rk = one('SELECT COUNT(*) AS total, SUM(CASE WHEN aktif=1 THEN 1 ELSE 0 END) AS aktif, SUM(CASE WHEN contoh=1 THEN 1 ELSE 0 END) AS contoh, SUM(CASE WHEN NOT EXISTS (SELECT 1 FROM tes_soal ts WHERE ts.soal_id=soal.id) THEN 1 ELSE 0 END) AS bebas FROM soal');
    view('admin_soal', ['pg' => $pg, 'topiks' => $topiks, 'f' => $f, 'rk' => $rk, 'math' => true], 'admin');
}

function h_admin_soal_csv(): void
{
    [$dari, $p] = soal_saring();
    $rows = array_map(fn($r) => [$r['topik_nama'], $r['tingkat'], $r['teks'], $r['a'], $r['b'], $r['c'], $r['d'], $r['kunci'], $r['pembahasan'] ?? ''], all("SELECT s.*, t.nama AS topik_nama FROM $dari ORDER BY t.nama, s.id", $p));
    audit('ekspor_soal', count($rows) . ' soal');
    csv_out('bank-soal-' . date('Ymd') . '.csv', ['topik', 'tingkat', 'soal', 'a', 'b', 'c', 'd', 'kunci', 'pembahasan'], $rows, ',');
}

/** Alamat kembali yang aman (hanya ke halaman admin tertentu). */
function kembali_aman(string $awal, string $bawaan): string
{
    $k = ltrim(post('kembali'), '/');
    return preg_match('#^' . preg_quote($awal, '#') . '(\?[^\s"<>]*)?$#', $k) ? $k : $bawaan;
}

function h_admin_soal_massal(): void
{
    $kembali = kembali_aman('admin/soal', 'admin/soal');
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])))));
    if (!$ids) { flash('info', 'Belum ada soal yang dipilih.'); redirect($kembali); }
    $in = implode(',', $ids);
    $aksi = post('aksi');
    $n = count($ids);
    if ($aksi === 'aktif' || $aksi === 'nonaktif') {
        q("UPDATE soal SET aktif=? WHERE id IN ($in)", [$aksi === 'aktif' ? 1 : 0]);
        flash('ok', "$n soal di" . ($aksi === 'aktif' ? 'aktifkan' : 'nonaktifkan') . '.');
    } elseif ($aksi === 'pindah') {
        $t = one('SELECT id, nama FROM topik WHERE id=?', [(int)post('tujuan')]);
        if (!$t) { flash('error', 'Pilih topik tujuan.'); redirect($kembali); }
        q("UPDATE soal SET topik_id=? WHERE id IN ($in)", [$t['id']]);
        flash('ok', "$n soal dipindah ke topik {$t['nama']}.");
    } elseif ($aksi === 'hapus') {
        $dijawab = array_map('intval', array_column(all("SELECT DISTINCT soal_id FROM jawaban WHERE soal_id IN ($in)"), 'soal_id'));
        $hapus = array_diff($ids, $dijawab);
        if ($dijawab) q('UPDATE soal SET aktif=0 WHERE id IN (' . implode(',', $dijawab) . ')');
        if ($hapus) {
            $h = implode(',', $hapus);
            q("DELETE FROM tes_soal WHERE soal_id IN ($h)");
            q("DELETE FROM soal WHERE id IN ($h)");
        }
        flash('ok', count($hapus) . ' soal dihapus' . ($dijawab ? ', ' . count($dijawab) . ' soal hanya dinonaktifkan karena sudah pernah dijawab siswa' : '') . '.');
    } else {
        redirect($kembali);
    }
    audit('soal_massal', "$aksi $n soal");
    redirect($kembali);
}

function h_admin_soal_form(array $a): void
{
    $lama = $_SESSION['old_soal'] ?? null;
    unset($_SESSION['old_soal']);
    $s = $a['id'] === 'baru' ? ['id' => 0, 'topik_id' => (int)qs('topik'), 'tingkat' => 2, 'teks' => '', 'a' => '', 'b' => '', 'c' => '', 'd' => '', 'kunci' => '', 'pembahasan' => '', 'aktif' => 1, 'contoh' => 0]
        : one('SELECT * FROM soal WHERE id=?', [(int)$a['id']]);
    if (!$s) { not_found_admin(); return; }
    if (is_array($lama)) foreach (['topik_id', 'tingkat', 'teks', 'a', 'b', 'c', 'd', 'kunci', 'pembahasan'] as $k) if (isset($lama[$k])) $s[$k] = $lama[$k];
    $id = (int)$s['id'];
    $nav = $id ? [
        'prev' => val('SELECT id FROM soal WHERE topik_id=? AND id<? ORDER BY id DESC LIMIT 1', [$s['topik_id'], $id]),
        'next' => val('SELECT id FROM soal WHERE topik_id=? AND id>? ORDER BY id LIMIT 1', [$s['topik_id'], $id]),
        'ke' => (int)val('SELECT COUNT(*) FROM soal WHERE topik_id=? AND id<=?', [$s['topik_id'], $id]),
        'dari' => (int)val('SELECT COUNT(*) FROM soal WHERE topik_id=?', [$s['topik_id']]),
    ] : null;
    view('admin_soal_form', [
        's' => $s, 'nav' => $nav, 'topiks' => all('SELECT * FROM topik ORDER BY nama'),
        'dipakai' => $id ? all('SELECT t.id, t.judul, t.status FROM tes_soal ts JOIN tes t ON t.id=ts.tes_id WHERE ts.soal_id=? ORDER BY t.id', [$id]) : [],
        'dijawab' => $id ? (int)val('SELECT COUNT(*) FROM jawaban WHERE soal_id=?', [$id]) : 0,
        'math' => true,
    ], 'admin');
}

function h_admin_soal_simpan(array $a): void
{
    $id = $a['id'] === 'baru' ? 0 : (int)$a['id'];
    $f = [(int)post('topik_id'), min(3, max(1, (int)post('tingkat', '2'))), post('teks'), post('a'), post('b'), post('c'), post('d'), strtoupper(post('kunci')), post('pembahasan') ?: null, post('aktif') === '1' ? 1 : 0];
    if (!val('SELECT COUNT(*) FROM topik WHERE id=?', [$f[0]]) || $f[2] === '' || $f[3] === '' || $f[4] === '' || $f[5] === '' || $f[6] === '' || !in_array($f[7], ['A', 'B', 'C', 'D'], true)) {
        $_SESSION['old_soal'] = array_map(fn($v) => is_string($v) ? $v : '', $_POST);
        flash('error', 'Lengkapi topik, teks soal, keempat pilihan, dan tandai kunci jawaban (klik huruf di depan pilihan).');
        redirect('admin/soal/' . ($id ?: 'baru'));
    }
    if ($id) q('UPDATE soal SET topik_id=?, tingkat=?, teks=?, a=?, b=?, c=?, d=?, kunci=?, pembahasan=?, aktif=?, contoh=0 WHERE id=?', [...$f, $id]);
    else $id = ins('INSERT INTO soal (topik_id, tingkat, teks, a, b, c, d, kunci, pembahasan, aktif, contoh) VALUES (?,?,?,?,?,?,?,?,?,?,0)', $f);
    audit('simpan_soal', '#' . $id);
    if (post('lanjut') === 'baru') {
        flash('ok', 'Soal #' . $id . ' disimpan. Lanjut tulis soal berikutnya.');
        redirect('admin/soal/baru?topik=' . $f[0]);
    }
    flash('ok', 'Soal disimpan.');
    redirect('admin/soal/' . $id);
}

function h_admin_soal_hapus(array $a): void
{
    $id = (int)$a['id'];
    $topik = (int)val('SELECT topik_id FROM soal WHERE id=?', [$id]);
    if (val('SELECT COUNT(*) FROM jawaban WHERE soal_id=?', [$id])) {
        q('UPDATE soal SET aktif=0 WHERE id=?', [$id]);
        flash('ok', 'Soal sudah pernah dijawab siswa, jadi hanya dinonaktifkan agar riwayat tidak rusak.');
    } else {
        q('DELETE FROM tes_soal WHERE soal_id=?', [$id]);
        q('DELETE FROM soal WHERE id=?', [$id]);
        flash('ok', 'Soal dihapus.');
    }
    audit('hapus_soal', '#' . $id);
    redirect('admin/soal' . ($topik ? '?topik=' . $topik : ''));
}

function h_admin_topik_tambah(): void
{
    $n = mb_substr(post('nama'), 0, 80);
    if ($n === '') redirect('admin/soal');
    if (val('SELECT COUNT(*) FROM topik WHERE LOWER(nama)=LOWER(?)', [$n])) { flash('info', 'Topik itu sudah ada.'); redirect('admin/soal'); }
    $id = ins('INSERT INTO topik (jenjang_id, nama) VALUES (?,?)', [(int)val("SELECT id FROM jenjang WHERE kode='SMP'"), $n]);
    audit('tambah_topik', $n);
    flash('ok', 'Topik "' . $n . '" ditambahkan.');
    redirect('admin/soal?topik=' . $id);
}

function h_admin_topik_ubah(array $a): void
{
    $t = one('SELECT * FROM topik WHERE id=?', [(int)$a['id']]);
    $n = mb_substr(post('nama'), 0, 80);
    if ($t && $n !== '') { q('UPDATE topik SET nama=? WHERE id=?', [$n, $t['id']]); audit('ubah_topik', $t['nama'] . ' > ' . $n); flash('ok', 'Nama topik diubah.'); }
    redirect('admin/soal' . ($t ? '?topik=' . $t['id'] : ''));
}

function h_admin_topik_hapus(array $a): void
{
    $t = one('SELECT * FROM topik WHERE id=?', [(int)$a['id']]);
    if (!$t) redirect('admin/soal');
    if (val('SELECT COUNT(*) FROM soal WHERE topik_id=?', [$t['id']])) { flash('error', 'Topik masih berisi soal. Pindahkan atau hapus soalnya dulu.'); redirect('admin/soal?topik=' . $t['id']); }
    q('DELETE FROM topik WHERE id=?', [$t['id']]);
    audit('hapus_topik', $t['nama']);
    flash('ok', 'Topik "' . $t['nama'] . '" dihapus.');
    redirect('admin/soal');
}

function h_admin_soal_templat(): void
{
    csv_out('templat-soal.csv', ['topik', 'tingkat', 'soal', 'a', 'b', 'c', 'd', 'kunci', 'pembahasan'],
        [['Aljabar', '2', 'Jika $2x+3=11$, nilai $x$ adalah ...', '2', '3', '4', '5', 'C', '$2x=8$, jadi $x=4$.']], ',');
}

function h_admin_soal_impor(): void
{
    $baris = csv_baca($_FILES['csv'] ?? null, 2 * 1024 * 1024, 9);
    if ($baris === null) {
        flash('error', 'Pilih berkas CSV (maksimal 2 MB).');
        redirect('admin/soal');
    }
    $ok = 0;
    $gagal = [];
    $smp = (int)val("SELECT id FROM jenjang WHERE kode='SMP'");
    $topikId = [];
    foreach (all('SELECT id, nama FROM topik') as $t) $topikId[mb_strtolower($t['nama'])] = (int)$t['id'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($baris as $n => [$tp, $tg, $teks, $oa, $ob, $oc, $od, $k, $pb]) {
            $k = strtoupper($k);
            if ($tp === '' || $teks === '' || $oa === '' || $ob === '' || $oc === '' || $od === '' || !in_array($k, ['A', 'B', 'C', 'D'], true)) { $gagal[] = $n; continue; }
            $kunciTopik = mb_strtolower($tp);
            $tid = $topikId[$kunciTopik] ??= ins('INSERT INTO topik (jenjang_id, nama) VALUES (?,?)', [$smp, mb_substr($tp, 0, 80)]);
            ins('INSERT INTO soal (topik_id, tingkat, teks, a, b, c, d, kunci, pembahasan, aktif, contoh) VALUES (?,?,?,?,?,?,?,?,?,1,0)', [$tid, min(3, max(1, (int)$tg ?: 2)), $teks, $oa, $ob, $oc, $od, $k, $pb ?: null]);
            $ok++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    audit('impor_soal', $ok . ' soal');
    flash($gagal ? 'info' : 'ok', $ok . ' soal diimpor.' . ($gagal ? ' Baris dilewati karena tidak lengkap: ' . implode(', ', array_slice($gagal, 0, 20)) . '.' : ''));
    redirect('admin/soal');
}

/* ---------- tes ---------- */
function h_admin_tes(): void
{
    $rows = all("SELECT t.*, p.nama AS paket_nama, (SELECT COUNT(*) FROM tes_soal ts JOIN soal s ON s.id=ts.soal_id WHERE ts.tes_id=t.id AND s.aktif=1) AS jumlah, (SELECT COUNT(*) FROM percobaan pc WHERE pc.tes_id=t.id AND pc.selesai IS NOT NULL) AS selesai, (SELECT AVG(pc.skor) FROM percobaan pc WHERE pc.tes_id=t.id AND pc.selesai IS NOT NULL) AS rata FROM tes t LEFT JOIN paket p ON p.id=t.paket_id ORDER BY t.status='aktif' DESC, t.id DESC");
    view('admin_tes', ['rows' => $rows], 'admin');
}

function h_admin_tes_form(array $a): void
{
    $t = $a['id'] === 'baru' ? ['id' => 0, 'paket_id' => (int)qs('paket') ?: null, 'judul' => '', 'tipe' => 'tryout', 'durasi' => 60, 'publik' => 0, 'status' => 'draft']
        : one('SELECT * FROM tes WHERE id=?', [(int)$a['id']]);
    if (!$t) { not_found_admin(); return; }
    $dipilih = array_map('intval', array_column(all('SELECT soal_id FROM tes_soal WHERE tes_id=?', [(int)$t['id']]), 'soal_id'));
    $soal = all('SELECT s.id, s.teks, s.tingkat, s.contoh, s.kunci, s.topik_id, t.nama AS topik_nama FROM soal s JOIN topik t ON t.id=s.topik_id WHERE s.aktif=1 ORDER BY t.nama, s.id');
    view('admin_tes_form', ['t' => $t, 'dipilih' => $dipilih, 'soal' => $soal, 'pakets' => all('SELECT id, nama FROM paket ORDER BY id'), 'math' => true], 'admin');
}

function h_admin_tes_simpan(array $a): void
{
    $id = $a['id'] === 'baru' ? 0 : (int)$a['id'];
    $judul = mb_substr(post('judul'), 0, 160);
    $tipe = post('tipe') === 'diagnostik' ? 'diagnostik' : 'tryout';
    $durasi = min(240, max(5, (int)post('durasi', '60')));
    $publik = ($tipe === 'diagnostik' && post('publik') === '1') ? 1 : 0;
    $status = post('status') === 'aktif' ? 'aktif' : 'draft';
    $paket = (int)post('paket_id') ?: null;
    $pilih = array_values(array_unique(array_map('intval', (array)($_POST['soal'] ?? []))));
    if ($judul === '') { flash('error', 'Judul tes wajib diisi.'); redirect('admin/tes/' . ($id ?: 'baru')); }
    if ($status === 'aktif' && !$pilih) { flash('error', 'Pilih minimal satu soal sebelum mengaktifkan tes.'); redirect('admin/tes/' . ($id ?: 'baru')); }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($publik) q('UPDATE tes SET publik=0 WHERE tipe=? AND id<>?', ['diagnostik', $id]);
        if ($id) q('UPDATE tes SET paket_id=?, judul=?, tipe=?, durasi=?, publik=?, status=? WHERE id=?', [$paket, $judul, $tipe, $durasi, $publik, $status, $id]);
        else $id = ins('INSERT INTO tes (paket_id, judul, tipe, durasi, publik, status, dibuat) VALUES (?,?,?,?,?,?,?)', [$paket, $judul, $tipe, $durasi, $publik, $status, now()]);
        q('DELETE FROM tes_soal WHERE tes_id=?', [$id]);
        // urutan mengikuti urutan topik lalu id, agar konsisten dengan daftar yang dilihat admin
        $urut = 0;
        foreach (array_chunk($pilih, 500) as $potong) {
            $ph = implode(',', array_fill(0, count($potong), '?'));
            foreach (all("SELECT id FROM soal WHERE aktif=1 AND id IN ($ph) ORDER BY topik_id, id", $potong) as $s) {
                q('INSERT INTO tes_soal (tes_id, soal_id, urut) VALUES (?,?,?)', [$id, $s['id'], ++$urut]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    audit('simpan_tes', $judul);
    flash('ok', 'Tes disimpan dengan ' . $urut . ' soal.');
    redirect('admin/tes/' . $id);
}

function h_admin_tes_hasil(array $a): void
{
    $t = one('SELECT * FROM tes WHERE id=?', [(int)$a['id']]);
    if (!$t) { not_found_admin(); return; }
    view('admin_tes_hasil', ['t' => $t, 'ring' => one('SELECT COUNT(*) AS n, AVG(skor) AS rata, MAX(skor) AS maks, MIN(skor) AS min FROM percobaan WHERE tes_id=? AND selesai IS NOT NULL', [$t['id']]), 'pg' => paginate('pc.*, u.peran', 'percobaan pc LEFT JOIN users u ON u.id=pc.user_id WHERE pc.tes_id=?', [$t['id']], 'pc.id DESC')], 'admin');
}

/* ---------- daftar tunggu dan pengaturan ---------- */
function h_admin_tunggu(): void
{
    view('admin_tunggu', ['pg' => paginate('*', 'tunggu', [], 'id DESC')], 'admin');
}

function h_admin_tunggu_csv(): void
{
    csv_out('daftar-tunggu-' . date('Ymd') . '.csv', ['Jenjang', 'Nama', 'WhatsApp', 'Tanggal'], all('SELECT jenjang_kode, nama, hp, dibuat FROM tunggu ORDER BY id DESC'));
}

function h_admin_pengaturan(): void
{
    view('admin_pengaturan', [], 'admin');
}

function h_admin_pengaturan_simpan(): void
{
    $kembali = 'admin/pengaturan' . (in_array(post('_tab'), ['bayar', 'beranda', 'cpns', 'lanjut'], true) ? '#' . post('_tab') : '');
    $wa = normalize_hp(post('wa'));
    if ($wa !== '' && !valid_hp($wa)) {
        flash('error', 'Nomor WhatsApp tidak valid. Contoh: 6281234567890.');
        redirect($kembali);
    }
    set_setting('wa', $wa);
    set_setting('nama_usaha', mb_substr(post('nama_usaha', 'Mathletics'), 0, 60) ?: 'Mathletics');
    set_setting('instruksi_bayar', post('instruksi_bayar'));
    $tka = post('tka_tanggal');
    if ($tka !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tka) || !strtotime($tka))) {
        flash('error', 'Format tanggal TKA tidak valid.');
        redirect($kembali);
    }
    set_setting('tka_tanggal', $tka);
    set_setting('tka_label', mb_substr(post('tka_label'), 0, 60));
    set_setting('tka_info', mb_substr(post('tka_info'), 0, 500));
    set_setting('pengajar_nama', mb_substr(post('pengajar_nama'), 0, 120));
    foreach (array_keys(SOSMED) as $k) set_setting('sosmed_' . $k, mb_substr(post('sosmed_' . $k), 0, 200));
    set_setting('pengajar_bio', mb_substr(post('pengajar_bio'), 0, 2000));
    set_setting('garansi', mb_substr(post('garansi'), 0, 1000));
    set_setting('testimoni', mb_substr(post('testimoni'), 0, 4000));
    set_setting('analitik', mb_substr(post('analitik'), 0, 2000));
    $cpns = post('cpns_url');
    if ($cpns !== '' && !preg_match('#^https?://[^\s"<>]+$#i', $cpns)) {
        flash('error', 'Alamat situs CPNS harus diawali https://');
        redirect($kembali);
    }
    set_setting('cpns_url', mb_substr($cpns, 0, 200));
    set_setting('cpns_harga', mb_substr(post('cpns_harga'), 0, 40));
    set_setting('cpns_durasi', mb_substr(post('cpns_durasi'), 0, 40));
    set_setting('cpns_harga_bimbel', mb_substr(post('cpns_harga_bimbel'), 0, 40));
    set_setting('cpns_harga_mandiri', mb_substr(post('cpns_harga_mandiri'), 0, 40));
    foreach (['bimbel', 'mandiri', 'tryout'] as $k) set_setting('cpns_normal_' . $k, mb_substr(post('cpns_normal_' . $k), 0, 40));
    if (!empty($_FILES['qris']['name'])) {
        $p = save_upload($_FILES['qris'], 'uploads', ['image/png' => 'png', 'image/jpeg' => 'jpg'], 3 * 1024 * 1024);
        if ($p) set_setting('qris', $p);
        else flash('error', 'Gambar QRIS gagal diunggah (PNG atau JPG, maksimal 3 MB).');
    }
    audit('simpan_pengaturan');
    flash('ok', 'Pengaturan disimpan.');
    redirect($kembali);
}

$A = ['mw_admin'];
route('GET', '/admin', 'h_admin', $A);
route('GET', '/admin/pendaftaran', 'h_admin_pendaftaran', $A);
route('GET', '/admin/pendaftaran.csv', 'h_admin_pendaftaran_csv', $A);
route('GET', '/admin/pendaftaran/{id}', 'h_admin_pendaftaran_detail', $A);
route('POST', '/admin/pendaftaran/{id}/konfirmasi', 'h_admin_konfirmasi', $A);
route('POST', '/admin/pendaftaran/{id}/tolak', 'h_admin_tolak', $A);
route('GET', '/admin/bukti/{id}', 'h_admin_bukti', $A);
route('GET', '/admin/siswa', 'h_admin_siswa', $A);
route('GET', '/admin/siswa.csv', 'h_admin_siswa_csv', $A);
route('GET', '/admin/paket', 'h_admin_paket', $A);
route('GET', '/admin/paket/{id}', 'h_admin_paket_form', $A);
route('POST', '/admin/paket/{id}', 'h_admin_paket_simpan', $A);
route('GET', '/admin/pertemuan', 'h_admin_pertemuan', $A);
route('POST', '/admin/pertemuan/{id}/buka', 'h_admin_pertemuan_buka', $A);
route('POST', '/admin/pertemuan/{id}/hapus', 'h_admin_pertemuan_hapus', $A);
route('POST', '/admin/pertemuan/tambah', 'h_admin_pertemuan_tambah', $A);
route('GET', '/admin/pertemuan/{id}', 'h_admin_pertemuan_form', $A);
route('POST', '/admin/pertemuan/{id}', 'h_admin_pertemuan_simpan', $A);
route('POST', '/admin/pertemuan/{id}/berkas', 'h_admin_berkas_tambah', $A);
route('POST', '/admin/berkas/{id}/tampil', 'h_admin_berkas_tampil', $A);
route('POST', '/admin/berkas/{id}/hapus', 'h_admin_berkas_hapus', $A);
route('GET', '/admin/soal', 'h_admin_soal', $A);
route('GET', '/admin/soal/templat.csv', 'h_admin_soal_templat', $A);
route('GET', '/admin/soal.csv', 'h_admin_soal_csv', $A);
route('POST', '/admin/soal/massal', 'h_admin_soal_massal', $A);
route('POST', '/admin/soal/impor', 'h_admin_soal_impor', $A);
route('POST', '/admin/topik', 'h_admin_topik_tambah', $A);
route('POST', '/admin/topik/{id}', 'h_admin_topik_ubah', $A);
route('POST', '/admin/topik/{id}/hapus', 'h_admin_topik_hapus', $A);
route('GET', '/admin/soal/{id}', 'h_admin_soal_form', $A);
route('POST', '/admin/soal/{id}', 'h_admin_soal_simpan', $A);
route('POST', '/admin/soal/{id}/hapus', 'h_admin_soal_hapus', $A);
route('GET', '/admin/tes', 'h_admin_tes', $A);
route('GET', '/admin/tes/{id}', 'h_admin_tes_form', $A);
route('POST', '/admin/tes/{id}', 'h_admin_tes_simpan', $A);
route('GET', '/admin/tes/{id}/hasil', 'h_admin_tes_hasil', $A);
route('GET', '/admin/tunggu', 'h_admin_tunggu', $A);
route('GET', '/admin/tunggu.csv', 'h_admin_tunggu_csv', $A);
route('GET', '/admin/pengaturan', 'h_admin_pengaturan', $A);
route('POST', '/admin/pengaturan', 'h_admin_pengaturan_simpan', $A);
