<?php
declare(strict_types=1);

/* =====================================================================
   Panel admin CPNS (di domain utama: /admin/cpns...)
   ===================================================================== */

function mw_admin_cpns(): void
{
    mw_admin();
    cpns_siap();
}

function h_admin_cpns(): void
{
    $tujuh = date('Y-m-d H:i:s', time() - 7 * 86400);
    $s = [
        'peserta' => (int)val("SELECT COUNT(*) FROM users WHERE peran='peserta'"),
        'baru7' => (int)val("SELECT COUNT(*) FROM users WHERE peran='peserta' AND dibuat > ?", [$tujuh]),
        'premium' => (int)val('SELECT COUNT(*) FROM cpns_premium WHERE sampai >= ?', [date('Y-m-d')]),
        'sesi' => (int)val('SELECT COUNT(*) FROM cpns_sesi WHERE selesai IS NOT NULL'),
        'sesi7' => (int)val('SELECT COUNT(*) FROM cpns_sesi WHERE selesai IS NOT NULL AND selesai > ?', [$tujuh]),
        'latihan7' => (int)val('SELECT COUNT(*) FROM cpns_latihan WHERE waktu > ?', [$tujuh]),
        'rata' => (int)round((float)val("SELECT AVG(se.total) FROM cpns_sesi se JOIN cpns_tryout t ON t.id=se.tryout_id WHERE se.selesai IS NOT NULL AND t.jenis='SKD'")),
        'lulus' => (int)val('SELECT COUNT(*) FROM cpns_sesi WHERE lulus=1'),
        'dinilai' => (int)val('SELECT COUNT(*) FROM cpns_sesi WHERE lulus IS NOT NULL'),
    ];
    view('admin_cpns', [
        's' => $s, 'soal' => cpns_jml_per_subtes(), 'bab' => (int)val('SELECT COUNT(*) FROM cpns_bab'),
        'sesi' => all('SELECT se.*, t.judul, u.nama FROM cpns_sesi se JOIN cpns_tryout t ON t.id=se.tryout_id JOIN users u ON u.id=se.user_id WHERE se.selesai IS NOT NULL ORDER BY se.id DESC LIMIT 8'),
        'baru' => all("SELECT * FROM users WHERE peran='peserta' ORDER BY id DESC LIMIT 6"),
        'err' => flashes(),
    ], 'admin');
}

function h_admin_cpns_impor(): void
{
    [$b, $s, $t] = cpns_impor_bawaan();
    audit('cpns_impor_bawaan', "$b bab, $s soal, $t tryout");
    flash('ok', $b + $s + $t ? "Ditambahkan: $b bab, $s soal, $t tryout. Data yang sudah ada tidak diubah." : 'Semua bab, soal, dan tryout bawaan sudah terpasang. Tidak ada yang ditambahkan.');
    redirect('admin/cpns');
}

/* ---------- bab materi ---------- */
function h_admin_cpns_bab(): void
{
    view('admin_cpns_bab', ['babs' => cpns_bab_semua(true), 'jml' => cpns_jml_soal(), 'err' => flashes()], 'admin');
}

function h_admin_cpns_bab_form(array $a): void
{
    $b = $a['id'] === 'baru' ? ['id' => 0, 'subtes' => qs('subtes', 'TWK'), 'kelompok' => '', 'slug' => '', 'judul' => '', 'ringkas' => '', 'materi' => '', 'urut' => 99, 'aktif' => 1]
        : one('SELECT * FROM cpns_bab WHERE id=?', [(int)$a['id']]);
    if (!$b) { not_found_admin(); return; }
    view('admin_cpns_bab_form', ['b' => $b, 'err' => flashes(), 'math' => true], 'admin');
}

function h_admin_cpns_bab_simpan(array $a): void
{
    $id = $a['id'] === 'baru' ? 0 : (int)$a['id'];
    $sub = strtoupper(post('subtes'));
    $judul = mb_substr(post('judul'), 0, 120);
    $slug = slugify(post('slug') ?: strtolower($sub) . '-' . $judul);
    if (!in_array($sub, CPNS_URUT, true) || $judul === '') {
        flash('error', 'Pilih subtes dan isi judul bab.');
        redirect('admin/cpns/bab/' . ($id ?: 'baru'));
    }
    if (val('SELECT COUNT(*) FROM cpns_bab WHERE slug=? AND id<>?', [$slug, $id])) {
        flash('error', 'Slug "' . $slug . '" sudah dipakai bab lain.');
        redirect('admin/cpns/bab/' . ($id ?: 'baru'));
    }
    $f = [$sub, mb_substr(post('kelompok'), 0, 40), $slug, $judul, mb_substr(post('ringkas'), 0, 255), post('materi'), (int)post('urut', '0'), post('aktif') === '1' ? 1 : 0];
    if ($id) q('UPDATE cpns_bab SET subtes=?, kelompok=?, slug=?, judul=?, ringkas=?, materi=?, urut=?, aktif=? WHERE id=?', [...$f, $id]);
    else $id = ins('INSERT INTO cpns_bab (subtes, kelompok, slug, judul, ringkas, materi, urut, aktif) VALUES (?,?,?,?,?,?,?,?)', $f);
    audit('cpns_simpan_bab', $slug);
    flash('ok', 'Bab disimpan.');
    redirect('admin/cpns/bab/' . $id);
}

/* ---------- bank soal ---------- */
function h_admin_cpns_soal(): void
{
    $sub = strtoupper(qs('subtes'));
    $bab = (int)qs('bab');
    $cari = qs('q');
    $hal = max(1, (int)qs('hal', '1'));
    $w = ['1=1'];
    $p = [];
    if (in_array($sub, CPNS_URUT, true)) { $w[] = 'b.subtes=?'; $p[] = $sub; }
    if ($bab) { $w[] = 's.bab_id=?'; $p[] = $bab; }
    if ($cari !== '') { $w[] = '(s.teks LIKE ? OR s.kode LIKE ?)'; $p[] = '%' . $cari . '%'; $p[] = '%' . $cari . '%'; }
    $where = implode(' AND ', $w);
    $total = (int)val("SELECT COUNT(*) FROM cpns_soal s JOIN cpns_bab b ON b.id=s.bab_id WHERE $where", $p);
    $rows = all("SELECT s.*, b.judul AS bab_judul, b.subtes FROM cpns_soal s JOIN cpns_bab b ON b.id=s.bab_id WHERE $where ORDER BY " . cpns_urut_sql('b.subtes') . ', b.urut, s.id LIMIT 50 OFFSET ' . (($hal - 1) * 50), $p);
    view('admin_cpns_soal', ['rows' => $rows, 'total' => $total, 'hal' => $hal, 'sub' => $sub, 'bab' => $bab, 'cari' => $cari, 'babs' => cpns_bab_semua(true), 'jmlSub' => cpns_jml_per_subtes(), 'err' => flashes(), 'math' => true], 'admin');
}

function h_admin_cpns_soal_form(array $a): void
{
    $s = $a['id'] === 'baru'
        ? ['id' => 0, 'bab_id' => (int)qs('bab'), 'kode' => null, 'tingkat' => 2, 'teks' => '', 'opsi_a' => '', 'opsi_b' => '', 'opsi_c' => '', 'opsi_d' => '', 'opsi_e' => '', 'kunci' => 'A', 'skor' => '5,4,3,2,1', 'pembahasan' => '', 'contoh' => 0, 'aktif' => 1]
        : one('SELECT * FROM cpns_soal WHERE id=?', [(int)$a['id']]);
    if (!$s) { not_found_admin(); return; }
    $pratinjau = null;
    if ($s['id']) {
        $sub = (string)val('SELECT subtes FROM cpns_bab WHERE id=?', [$s['bab_id']]);
        $pratinjau = cpns_soal_js($s, $sub, true);
    }
    view('admin_cpns_soal_form', ['s' => $s, 'babs' => cpns_bab_semua(true), 'pratinjau' => $pratinjau, 'err' => flashes(), 'math' => true], 'admin');
}

function h_admin_cpns_soal_simpan(array $a): void
{
    $id = $a['id'] === 'baru' ? 0 : (int)$a['id'];
    $babId = (int)post('bab_id');
    $sub = (string)val('SELECT subtes FROM cpns_bab WHERE id=?', [$babId]);
    $teks = post('teks');
    $gambar = save_upload($_FILES['gambar'] ?? [], 'cpns', ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'], 2 * 1024 * 1024);
    if ($gambar) $teks = trim($teks . "\n[up:" . basename($gambar) . ']');
    $opsi = [post('opsi_a'), post('opsi_b'), post('opsi_c'), post('opsi_d'), post('opsi_e')];
    $kunci = null;
    $skor = null;
    if ($sub === 'TKP') {
        $sk = array_map(fn($k) => max(1, min(5, (int)post('skor_' . $k, '1'))), ['a', 'b', 'c', 'd', 'e']);
        $skor = implode(',', $sk);
    } else {
        $kunci = strtoupper(post('kunci'));
    }
    if ($sub === '' || $teks === '' || in_array('', $opsi, true) || ($sub !== 'TKP' && !in_array($kunci, ['A', 'B', 'C', 'D', 'E'], true))) {
        flash('error', 'Lengkapi bab, teks soal, kelima pilihan, dan ' . ($sub === 'TKP' ? 'skor tiap pilihan.' : 'kunci jawaban.'));
        redirect('admin/cpns/soal/' . ($id ?: 'baru') . ($babId ? '?bab=' . $babId : ''));
    }
    if ($sub === 'TKP' && !in_array(5, array_map('intval', explode(',', $skor)), true)) flash('info', 'Catatan: belum ada pilihan bernilai 5 di soal TKP ini.');
    $f = [$babId, min(3, max(1, (int)post('tingkat', '2'))), $teks, ...$opsi, $kunci, $skor, post('pembahasan'), post('contoh') === '1' ? 1 : 0, post('aktif') === '1' ? 1 : 0];
    if ($id) q('UPDATE cpns_soal SET bab_id=?, tingkat=?, teks=?, opsi_a=?, opsi_b=?, opsi_c=?, opsi_d=?, opsi_e=?, kunci=?, skor=?, pembahasan=?, contoh=?, aktif=? WHERE id=?', [...$f, $id]);
    else $id = ins('INSERT INTO cpns_soal (bab_id, tingkat, teks, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, kunci, skor, pembahasan, contoh, aktif, dibuat) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [...$f, now()]);
    audit('cpns_simpan_soal', '#' . $id);
    flash('ok', 'Soal disimpan.');
    redirect('admin/cpns/soal/' . $id);
}

function h_admin_cpns_soal_hapus(array $a): void
{
    $id = (int)$a['id'];
    if (val('SELECT COUNT(*) FROM cpns_jawab WHERE soal_id=?', [$id]) || val('SELECT COUNT(*) FROM cpns_latihan WHERE soal_id=?', [$id])) {
        q('UPDATE cpns_soal SET aktif=0 WHERE id=?', [$id]);
        flash('ok', 'Soal ini sudah pernah dijawab peserta, jadi dinonaktifkan saja agar riwayat nilai tidak rusak.');
    } else {
        q('DELETE FROM cpns_tryout_soal WHERE soal_id=?', [$id]);
        q('DELETE FROM cpns_soal WHERE id=?', [$id]);
        flash('ok', 'Soal dihapus.');
    }
    audit('cpns_hapus_soal', '#' . $id);
    redirect('admin/cpns/soal');
}

function h_admin_cpns_soal_templat(): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="templat-soal-cpns.csv"');
    echo "\xEF\xBB\xBF";
    $o = fopen('php://output', 'w');
    fputcsv($o, ['bab', 'tingkat', 'soal', 'a', 'b', 'c', 'd', 'e', 'kunci', 'skor', 'pembahasan'], ',', '"', '');
    fputcsv($o, ['tiu-berhitung', '2', 'Hasil dari $25\\% \\times 480$ adalah ...', '100', '110', '120', '125', '140', 'C', '', '$\\frac{1}{4} \\times 480 = 120$.'], ',', '"', '');
    fputcsv($o, ['tkp-pelayanan-publik', '2', 'Seorang warga datang mengeluh pelayanan lambat. Sikap Anda ...', 'Mendengarkan lalu membantu menyelesaikan', 'Meminta menunggu', 'Menyuruh ke loket lain', 'Mengabaikan', 'Menjelaskan aturan saja', '', '5,3,2,1,4', 'Mendengarkan dan menyelesaikan masalah adalah sikap pelayanan terbaik.'], ',', '"', '');
    fclose($o);
    exit;
}

function h_admin_cpns_soal_impor(): void
{
    $f = $_FILES['csv'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 4 * 1024 * 1024 || !is_uploaded_file($f['tmp_name'])) {
        flash('error', 'Pilih berkas CSV (maksimal 4 MB).');
        redirect('admin/cpns/soal');
    }
    $isi = (string)preg_replace('/^\xEF\xBB\xBF/', '', (string)file_get_contents($f['tmp_name']));
    $baris1 = strtok($isi, "\n") ?: '';
    $delim = substr_count($baris1, ';') > substr_count($baris1, ',') ? ';' : ',';
    $h = fopen('php://temp', 'r+');
    fwrite($h, $isi);
    rewind($h);
    fgetcsv($h, 0, $delim, '"', '');
    $bab = [];
    foreach (all('SELECT id, slug, subtes FROM cpns_bab') as $r) $bab[$r['slug']] = $r;
    $ok = 0;
    $gagal = [];
    $n = 1;
    while (($r = fgetcsv($h, 0, $delim, '"', '')) !== false) {
        $n++;
        if (count(array_filter($r, fn($x) => trim((string)$x) !== '')) === 0) continue;
        $r = array_pad(array_map(fn($x) => trim((string)$x), $r), 11, '');
        [$slug, $tk, $teks, $oa, $ob, $oc, $od, $oe, $kunci, $skor, $bahas] = $r;
        $b = $bab[$slug] ?? null;
        $kunci = strtoupper($kunci);
        $skorOk = (bool)preg_match('/^[1-5](,[1-5]){4}$/', str_replace(' ', '', $skor));
        if (!$b || $teks === '' || in_array('', [$oa, $ob, $oc, $od, $oe], true) || ($b['subtes'] === 'TKP' ? !$skorOk : !in_array($kunci, ['A', 'B', 'C', 'D', 'E'], true))) {
            $gagal[] = $n;
            continue;
        }
        ins('INSERT INTO cpns_soal (bab_id, tingkat, teks, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, kunci, skor, pembahasan, contoh, aktif, dibuat) VALUES (?,?,?,?,?,?,?,?,?,?,?,0,1,?)',
            [$b['id'], min(3, max(1, (int)$tk ?: 2)), $teks, $oa, $ob, $oc, $od, $oe, $b['subtes'] === 'TKP' ? null : $kunci, $b['subtes'] === 'TKP' ? str_replace(' ', '', $skor) : null, $bahas, now()]);
        $ok++;
    }
    audit('cpns_impor_csv', "$ok soal");
    flash($ok ? 'ok' : 'error', "$ok soal diimpor." . ($gagal ? ' Baris dilewati (cek bab, kelima opsi, kunci/skor): ' . implode(', ', array_slice($gagal, 0, 30)) . (count($gagal) > 30 ? ', ...' : '') : ''));
    redirect('admin/cpns/soal');
}

/* ---------- tryout ---------- */
function h_admin_cpns_tryout(): void
{
    $rows = all('SELECT t.*, (SELECT COUNT(*) FROM cpns_tryout_soal ts WHERE ts.tryout_id=t.id) AS jml, (SELECT COUNT(*) FROM cpns_sesi se WHERE se.tryout_id=t.id AND se.selesai IS NOT NULL) AS dikerjakan, (SELECT AVG(se.total) FROM cpns_sesi se WHERE se.tryout_id=t.id AND se.selesai IS NOT NULL) AS rata FROM cpns_tryout t ORDER BY t.urut, t.id');
    view('admin_cpns_tryout', ['rows' => $rows, 'err' => flashes()], 'admin');
}

function h_admin_cpns_tryout_form(array $a): void
{
    $t = $a['id'] === 'baru' ? ['id' => 0, 'slug' => '', 'judul' => '', 'jenis' => 'SKD', 'deskripsi' => '', 'durasi' => 100, 'premium' => 0, 'status' => 'aktif', 'urut' => 99]
        : one('SELECT * FROM cpns_tryout WHERE id=?', [(int)$a['id']]);
    if (!$t) { not_found_admin(); return; }
    $kom = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
    $sesi = [];
    if ($t['id']) {
        foreach (all('SELECT b.subtes, COUNT(*) AS n FROM cpns_tryout_soal ts JOIN cpns_soal s ON s.id=ts.soal_id JOIN cpns_bab b ON b.id=s.bab_id WHERE ts.tryout_id=? GROUP BY b.subtes', [$t['id']]) as $r) $kom[$r['subtes']] = (int)$r['n'];
        $sesi = all('SELECT se.*, u.nama, u.hp FROM cpns_sesi se JOIN users u ON u.id=se.user_id WHERE se.tryout_id=? ORDER BY se.id DESC LIMIT 200', [$t['id']]);
    }
    view('admin_cpns_tryout_form', ['t' => $t, 'kom' => $kom, 'sesi' => $sesi, 'stok' => cpns_jml_per_subtes(), 'err' => flashes()], 'admin');
}

function h_admin_cpns_tryout_simpan(array $a): void
{
    $id = $a['id'] === 'baru' ? 0 : (int)$a['id'];
    $judul = mb_substr(post('judul'), 0, 120);
    $jenis = strtoupper(post('jenis'));
    if ($judul === '' || !in_array($jenis, ['SKD', 'TWK', 'TIU', 'TKP'], true)) {
        flash('error', 'Isi judul dan pilih jenis tryout.');
        redirect('admin/cpns/tryout/' . ($id ?: 'baru'));
    }
    $slug = slugify(post('slug') ?: $judul);
    if (val('SELECT COUNT(*) FROM cpns_tryout WHERE slug=? AND id<>?', [$slug, $id])) $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    $f = [$slug, $judul, $jenis, mb_substr(post('deskripsi'), 0, 255), max(5, min(300, (int)post('durasi', '100'))), post('premium') === '1' ? 1 : 0, post('status') === 'draft' ? 'draft' : 'aktif', (int)post('urut', '0')];
    $baru = !$id;
    if ($id) q('UPDATE cpns_tryout SET slug=?, judul=?, jenis=?, deskripsi=?, durasi=?, premium=?, status=?, urut=? WHERE id=?', [...$f, $id]);
    else $id = ins('INSERT INTO cpns_tryout (slug, judul, jenis, deskripsi, durasi, premium, status, urut, dibuat) VALUES (?,?,?,?,?,?,?,?,?)', [...$f, now()]);
    if ($baru) {
        $n = cpns_susun($id, $jenis === 'SKD' ? CPNS_JUMLAH : [$jenis => CPNS_JUMLAH[$jenis]]);
        flash('ok', "Tryout dibuat dan langsung diisi $n soal acak dari bank soal.");
    } else {
        flash('ok', 'Tryout disimpan.');
    }
    audit('cpns_simpan_tryout', $slug);
    redirect('admin/cpns/tryout/' . $id);
}

/** Isi ulang soal tryout secara acak, merata ke semua bab di tiap subtes. Soal contoh materi tidak dipakai. */
function cpns_susun(int $tid, array $jumlah): int
{
    q('DELETE FROM cpns_tryout_soal WHERE tryout_id=?', [$tid]);
    $urut = 0;
    foreach (CPNS_URUT as $k) {
        $mau = (int)($jumlah[$k] ?? 0);
        if ($mau < 1) continue;
        $pool = [];
        foreach (all('SELECT s.id, s.bab_id FROM cpns_soal s JOIN cpns_bab b ON b.id=s.bab_id WHERE b.subtes=? AND b.aktif=1 AND s.aktif=1 AND s.contoh=0', [$k]) as $r) $pool[(int)$r['bab_id']][] = (int)$r['id'];
        foreach ($pool as &$p) shuffle($p);
        unset($p);
        $pilih = [];
        while (count($pilih) < $mau && $pool) {
            foreach (array_keys($pool) as $b) {
                if (count($pilih) >= $mau) break;
                $pilih[] = array_pop($pool[$b]);
                if (!$pool[$b]) unset($pool[$b]);
            }
        }
        foreach ($pilih as $sid) q('INSERT INTO cpns_tryout_soal (tryout_id, soal_id, urut) VALUES (?,?,?)', [$tid, $sid, ++$urut]);
    }
    return $urut;
}

function h_admin_cpns_tryout_susun(array $a): void
{
    $t = one('SELECT * FROM cpns_tryout WHERE id=?', [(int)$a['id']]);
    if (!$t) redirect('admin/cpns/tryout');
    $j = [];
    foreach (CPNS_URUT as $k) $j[$k] = max(0, min(200, (int)post(strtolower($k))));
    $n = cpns_susun((int)$t['id'], $j);
    audit('cpns_susun_tryout', $t['slug'] . " $n soal");
    flash('ok', "Soal tryout disusun ulang: $n soal. Peserta yang sedang mengerjakan tidak terpengaruh nilai sebelumnya, tapi sebaiknya susun ulang saat tidak ada yang sedang ujian.");
    redirect('admin/cpns/tryout/' . $t['id']);
}

/* ---------- peserta ---------- */
function h_admin_cpns_peserta(): void
{
    $cari = qs('q');
    $w = "u.peran='peserta'";
    $p = [];
    if ($cari !== '') { $w .= ' AND (u.nama LIKE ? OR u.hp LIKE ? OR u.email LIKE ?)'; $p = ['%' . $cari . '%', '%' . normalize_hp($cari) . '%', '%' . $cari . '%']; }
    $rows = all("SELECT u.*, pr.sampai, (SELECT COUNT(*) FROM cpns_sesi se WHERE se.user_id=u.id AND se.selesai IS NOT NULL) AS tryout, (SELECT COUNT(*) FROM cpns_latihan l WHERE l.user_id=u.id) AS latihan, (SELECT MAX(se.total) FROM cpns_sesi se WHERE se.user_id=u.id) AS terbaik FROM users u LEFT JOIN cpns_premium pr ON pr.user_id=u.id WHERE $w ORDER BY u.id DESC LIMIT 300", $p);
    view('admin_cpns_peserta', ['rows' => $rows, 'cari' => $cari, 'err' => flashes()], 'admin');
}

function h_admin_cpns_peserta_detail(array $a): void
{
    $u = one("SELECT * FROM users WHERE id=? AND peran<>'admin'", [(int)$a['id']]);
    if (!$u) { not_found_admin(); return; }
    $prog = [];
    foreach (all('SELECT b.subtes, b.judul, COUNT(*) AS n, SUM(l.nilai) AS nilai FROM cpns_latihan l JOIN cpns_soal s ON s.id=l.soal_id JOIN cpns_bab b ON b.id=s.bab_id WHERE l.user_id=? GROUP BY b.id, b.subtes, b.judul ORDER BY ' . cpns_urut_sql('b.subtes') . ', b.judul', [$u['id']]) as $r) $prog[] = $r;
    view('admin_cpns_peserta_detail', [
        'u' => $u, 'prem' => one('SELECT * FROM cpns_premium WHERE user_id=?', [$u['id']]), 'prog' => $prog,
        'sesi' => all('SELECT se.*, t.judul FROM cpns_sesi se JOIN cpns_tryout t ON t.id=se.tryout_id WHERE se.user_id=? ORDER BY se.id DESC LIMIT 50', [$u['id']]),
        'err' => flashes(), 'kred' => $_SESSION['kred_cpns'] ?? null,
    ], 'admin');
    unset($_SESSION['kred_cpns']);
}

function h_admin_cpns_premium(array $a): void
{
    $id = (int)$a['id'];
    if (!val("SELECT COUNT(*) FROM users WHERE id=? AND peran<>'admin'", [$id])) redirect('admin/cpns/peserta');
    if (post('aksi') === 'cabut') {
        q('DELETE FROM cpns_premium WHERE user_id=?', [$id]);
        flash('ok', 'Premium dicabut.');
    } else {
        $sampai = post('sampai');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai) || !strtotime($sampai)) {
            $bulan = max(1, min(24, (int)post('bulan', '3')));
            $sampai = date('Y-m-d', strtotime("+$bulan months"));
        }
        $cat = mb_substr(post('catatan'), 0, 160);
        if (val('SELECT COUNT(*) FROM cpns_premium WHERE user_id=?', [$id])) q('UPDATE cpns_premium SET sampai=?, catatan=?, diubah=? WHERE user_id=?', [$sampai, $cat, now(), $id]);
        else q('INSERT INTO cpns_premium (user_id, sampai, catatan, diubah) VALUES (?,?,?,?)', [$id, $sampai, $cat, now()]);
        flash('ok', 'Premium aktif sampai ' . tgl($sampai) . '.');
    }
    audit('cpns_premium', '#' . $id);
    redirect('admin/cpns/peserta/' . $id);
}

function h_admin_cpns_reset(array $a): void
{
    $u = one("SELECT * FROM users WHERE id=? AND peran<>'admin'", [(int)$a['id']]);
    if (!$u) redirect('admin/cpns/peserta');
    $pw = temp_password();
    q('UPDATE users SET sandi=?, harus_ganti=1 WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    $_SESSION['kred_cpns'] = $pw;
    audit('cpns_reset_sandi', '#' . $u['id']);
    redirect('admin/cpns/peserta/' . $u['id']);
}

function h_admin_cpns_aktif(array $a): void
{
    $u = one("SELECT * FROM users WHERE id=? AND peran<>'admin'", [(int)$a['id']]);
    if (!$u) redirect('admin/cpns/peserta');
    q('UPDATE users SET aktif=? WHERE id=?', [(int)$u['aktif'] ? 0 : 1, $u['id']]);
    flash('ok', (int)$u['aktif'] ? 'Akun dinonaktifkan.' : 'Akun diaktifkan lagi.');
    audit('cpns_aktif', '#' . $u['id']);
    redirect('admin/cpns/peserta/' . $u['id']);
}

$AC = ['mw_admin_cpns'];
route('GET', '/admin/cpns', 'h_admin_cpns', $AC);
route('POST', '/admin/cpns/impor', 'h_admin_cpns_impor', $AC);
route('GET', '/admin/cpns/bab', 'h_admin_cpns_bab', $AC);
route('GET', '/admin/cpns/bab/{id}', 'h_admin_cpns_bab_form', $AC);
route('POST', '/admin/cpns/bab/{id}', 'h_admin_cpns_bab_simpan', $AC);
route('GET', '/admin/cpns/soal', 'h_admin_cpns_soal', $AC);
route('GET', '/admin/cpns/soal/templat.csv', 'h_admin_cpns_soal_templat', $AC);
route('POST', '/admin/cpns/soal/impor', 'h_admin_cpns_soal_impor', $AC);
route('GET', '/admin/cpns/soal/{id}', 'h_admin_cpns_soal_form', $AC);
route('POST', '/admin/cpns/soal/{id}', 'h_admin_cpns_soal_simpan', $AC);
route('POST', '/admin/cpns/soal/{id}/hapus', 'h_admin_cpns_soal_hapus', $AC);
route('GET', '/admin/cpns/tryout', 'h_admin_cpns_tryout', $AC);
route('GET', '/admin/cpns/tryout/{id}', 'h_admin_cpns_tryout_form', $AC);
route('POST', '/admin/cpns/tryout/{id}', 'h_admin_cpns_tryout_simpan', $AC);
route('POST', '/admin/cpns/tryout/{id}/susun', 'h_admin_cpns_tryout_susun', $AC);
route('GET', '/admin/cpns/peserta', 'h_admin_cpns_peserta', $AC);
route('GET', '/admin/cpns/peserta/{id}', 'h_admin_cpns_peserta_detail', $AC);
route('POST', '/admin/cpns/peserta/{id}/premium', 'h_admin_cpns_premium', $AC);
route('POST', '/admin/cpns/peserta/{id}/reset', 'h_admin_cpns_reset', $AC);
route('POST', '/admin/cpns/peserta/{id}/aktif', 'h_admin_cpns_aktif', $AC);
