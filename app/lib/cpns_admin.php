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

/** Ringkasan CPNS kini bagian dari Ringkasan utama. */
function h_admin_cpns(): void { redirect('admin'); }

function h_admin_cpns_impor(): void
{
    [$b, $s, $t] = cpns_impor_bawaan();
    audit('cpns_impor_bawaan', "$b bab, $s soal, $t tryout");
    flash('ok', $b + $s + $t ? "Ditambahkan: $b bab, $s soal, $t tryout. Data yang sudah ada tidak diubah." : 'Semua bab, soal, dan tryout bawaan sudah terpasang. Tidak ada yang ditambahkan.');
    redirect('admin/cpns/soal');
}

/* ---------- bab materi ---------- */
function h_admin_cpns_bab(): void
{
    $sub = in_array(strtoupper(qs('subtes')), CPNS_URUT, true) ? strtoupper(qs('subtes')) : '';
    $babs = array_values(array_filter(cpns_bab_semua(true), fn($b) => $sub === '' || $b['subtes'] === $sub));
    $contoh = [];
    foreach (all('SELECT bab_id, COUNT(*) AS n FROM cpns_soal WHERE aktif=1 AND contoh=1 GROUP BY bab_id') as $r) $contoh[(int)$r['bab_id']] = (int)$r['n'];
    $latih = [];
    foreach (all('SELECT s.bab_id, COUNT(*) AS n FROM cpns_latihan l JOIN cpns_soal s ON s.id=l.soal_id GROUP BY s.bab_id') as $r) $latih[(int)$r['bab_id']] = (int)$r['n'];
    view('admin_cpns_bab', ['babs' => $babs, 'sub' => $sub, 'jml' => cpns_jml_soal(), 'contoh' => $contoh, 'latih' => $latih], 'admin');
}

function h_admin_cpns_bab_form(array $a): void
{
    $b = $a['id'] === 'baru' ? ['id' => 0, 'subtes' => qs('subtes', 'TWK'), 'kelompok' => '', 'slug' => '', 'judul' => '', 'ringkas' => '', 'materi' => '', 'urut' => 99, 'aktif' => 1]
        : one('SELECT * FROM cpns_bab WHERE id=?', [(int)$a['id']]);
    if (!$b) { not_found_admin(); return; }
    view('admin_cpns_bab_form', ['b' => $b, 'math' => true], 'admin');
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
function cpns_soal_saring(): array
{
    $f = ['subtes' => strtoupper(qs('subtes')), 'bab' => (int)qs('bab'), 'q' => qs('q'), 'tingkat' => (int)qs('tingkat'), 'status' => qs('status')];
    if (!in_array($f['subtes'], CPNS_URUT, true)) $f['subtes'] = '';
    $w = ['1=1'];
    $p = [];
    if ($f['subtes'] !== '') { $w[] = 'b.subtes=?'; $p[] = $f['subtes']; }
    if ($f['bab']) { $w[] = 's.bab_id=?'; $p[] = $f['bab']; }
    if ($f['q'] !== '') { $w[] = '(s.teks LIKE ? OR s.kode LIKE ? OR s.pembahasan LIKE ?)'; array_push($p, '%' . $f['q'] . '%', '%' . $f['q'] . '%', '%' . $f['q'] . '%'); }
    if (in_array($f['tingkat'], [1, 2, 3], true)) { $w[] = 's.tingkat=?'; $p[] = $f['tingkat']; }
    if ($f['status'] === 'aktif') $w[] = 's.aktif=1';
    if ($f['status'] === 'nonaktif') $w[] = 's.aktif=0';
    if ($f['status'] === 'contoh') $w[] = 's.contoh=1';
    if ($f['status'] === 'bebas') $w[] = 'NOT EXISTS (SELECT 1 FROM cpns_tryout_soal ts WHERE ts.soal_id=s.id)';
    if ($f['status'] === 'gambar') $w[] = "(s.teks LIKE '%[img:%' OR s.teks LIKE '%[up:%')";
    return ['cpns_soal s JOIN cpns_bab b ON b.id=s.bab_id WHERE ' . implode(' AND ', $w), $p, $f];
}

function h_admin_cpns_soal(): void
{
    [$dari, $p, $f] = cpns_soal_saring();
    $pg = paginate('s.*, b.judul AS bab_judul, b.subtes, (SELECT COUNT(*) FROM cpns_tryout_soal ts WHERE ts.soal_id=s.id) AS dipakai', $dari, $p, cpns_urut_sql('b.subtes') . ', b.urut, s.id', 30);
    $babs = all('SELECT b.*, COUNT(s.id) AS jml FROM cpns_bab b LEFT JOIN cpns_soal s ON s.bab_id=b.id GROUP BY b.id, b.subtes, b.kelompok, b.slug, b.judul, b.ringkas, b.materi, b.urut, b.aktif ORDER BY ' . cpns_urut_sql('b.subtes') . ', b.urut, b.id');
    $jmlSub = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
    foreach ($babs as $b) $jmlSub[$b['subtes']] += (int)$b['jml'];
    view('admin_cpns_soal', ['pg' => $pg, 'f' => $f, 'babs' => $babs, 'jmlSub' => $jmlSub, 'math' => true], 'admin');
}

function h_admin_cpns_soal_csv(): void
{
    [$dari, $p] = cpns_soal_saring();
    $rows = array_map(fn($r) => [$r['slug'], $r['tingkat'], $r['teks'], $r['opsi_a'], $r['opsi_b'], $r['opsi_c'], $r['opsi_d'], $r['opsi_e'], $r['kunci'] ?? '', $r['skor'] ?? '', $r['pembahasan']],
        all("SELECT s.*, b.slug FROM $dari ORDER BY " . cpns_urut_sql('b.subtes') . ', b.urut, s.id', $p));
    audit('cpns_ekspor_soal', count($rows) . ' soal');
    csv_out('bank-soal-cpns-' . date('Ymd') . '.csv', ['bab', 'tingkat', 'soal', 'a', 'b', 'c', 'd', 'e', 'kunci', 'skor', 'pembahasan'], $rows, ',');
}

function h_admin_cpns_soal_massal(): void
{
    $kembali = kembali_aman('admin/cpns/soal', 'admin/cpns/soal');
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])))));
    if (!$ids) { flash('info', 'Belum ada soal yang dipilih.'); redirect($kembali); }
    $in = implode(',', $ids);
    $aksi = post('aksi');
    $n = count($ids);
    if ($aksi === 'aktif' || $aksi === 'nonaktif') {
        q("UPDATE cpns_soal SET aktif=? WHERE id IN ($in)", [$aksi === 'aktif' ? 1 : 0]);
        flash('ok', "$n soal di" . ($aksi === 'aktif' ? 'aktifkan' : 'nonaktifkan') . '.');
    } elseif ($aksi === 'pindah') {
        $t = one('SELECT id, judul, subtes FROM cpns_bab WHERE id=?', [(int)post('tujuan')]);
        if (!$t) { flash('error', 'Pilih bab tujuan.'); redirect($kembali); }
        // kunci (TWK/TIU) dan skor (TKP) tidak bisa dipindah lintas subtes
        $cocok = array_map('intval', array_column(all("SELECT s.id FROM cpns_soal s JOIN cpns_bab b ON b.id=s.bab_id WHERE s.id IN ($in) AND b.subtes=?", [$t['subtes']]), 'id'));
        if ($cocok) q('UPDATE cpns_soal SET bab_id=? WHERE id IN (' . implode(',', $cocok) . ')', [$t['id']]);
        flash($cocok ? 'ok' : 'error', count($cocok) . ' soal dipindah ke ' . $t['judul'] . '.' . (count($cocok) < $n ? ' ' . ($n - count($cocok)) . ' soal dilewati karena beda subtes.' : ''));
    } elseif ($aksi === 'hapus') {
        $dijawab = array_map('intval', array_column(all("SELECT DISTINCT soal_id FROM cpns_jawab WHERE soal_id IN ($in) UNION SELECT DISTINCT soal_id FROM cpns_latihan WHERE soal_id IN ($in)"), 'soal_id'));
        $hapus = array_diff($ids, $dijawab);
        if ($dijawab) q('UPDATE cpns_soal SET aktif=0 WHERE id IN (' . implode(',', $dijawab) . ')');
        if ($hapus) {
            $h = implode(',', $hapus);
            q("DELETE FROM cpns_tryout_soal WHERE soal_id IN ($h)");
            q("DELETE FROM cpns_soal WHERE id IN ($h)");
        }
        flash('ok', count($hapus) . ' soal dihapus' . ($dijawab ? ', ' . count($dijawab) . ' soal hanya dinonaktifkan karena sudah pernah dijawab peserta' : '') . '.');
    } else {
        redirect($kembali);
    }
    audit('cpns_soal_massal', "$aksi $n soal");
    redirect($kembali);
}

function h_admin_cpns_soal_form(array $a): void
{
    $lama = $_SESSION['old_soal_cpns'] ?? null;
    unset($_SESSION['old_soal_cpns']);
    $s = $a['id'] === 'baru'
        ? ['id' => 0, 'bab_id' => (int)qs('bab'), 'kode' => null, 'tingkat' => 2, 'teks' => '', 'opsi_a' => '', 'opsi_b' => '', 'opsi_c' => '', 'opsi_d' => '', 'opsi_e' => '', 'kunci' => '', 'skor' => '5,4,3,2,1', 'pembahasan' => '', 'contoh' => 0, 'aktif' => 1]
        : one('SELECT * FROM cpns_soal WHERE id=?', [(int)$a['id']]);
    if (!$s) { not_found_admin(); return; }
    if (is_array($lama)) {
        foreach (['bab_id', 'tingkat', 'teks', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci', 'pembahasan'] as $k) if (isset($lama[$k])) $s[$k] = $lama[$k];
        $s['skor'] = implode(',', array_map(fn($k) => (string)max(1, min(5, (int)($lama['skor_' . $k] ?? 1))), ['a', 'b', 'c', 'd', 'e']));
    }
    $id = (int)$s['id'];
    $nav = $id ? [
        'prev' => val('SELECT id FROM cpns_soal WHERE bab_id=? AND id<? ORDER BY id DESC LIMIT 1', [$s['bab_id'], $id]),
        'next' => val('SELECT id FROM cpns_soal WHERE bab_id=? AND id>? ORDER BY id LIMIT 1', [$s['bab_id'], $id]),
        'ke' => (int)val('SELECT COUNT(*) FROM cpns_soal WHERE bab_id=? AND id<=?', [$s['bab_id'], $id]),
        'dari' => (int)val('SELECT COUNT(*) FROM cpns_soal WHERE bab_id=?', [$s['bab_id']]),
    ] : null;
    view('admin_cpns_soal_form', [
        's' => $s, 'nav' => $nav, 'babs' => cpns_bab_semua(true),
        'dipakai' => $id ? all('SELECT t.id, t.judul, t.status FROM cpns_tryout_soal ts JOIN cpns_tryout t ON t.id=ts.tryout_id WHERE ts.soal_id=? ORDER BY t.urut, t.id', [$id]) : [],
        'dijawab' => $id ? (int)val('SELECT COUNT(*) FROM cpns_jawab WHERE soal_id=?', [$id]) + (int)val('SELECT COUNT(*) FROM cpns_latihan WHERE soal_id=?', [$id]) : 0,
        'math' => true,
    ], 'admin');
}

/** Pratinjau soal CPNS dari isian builder, dirender persis seperti di situs peserta. */
function h_admin_cpns_soal_pratinjau(): void
{
    $sub = (string)val('SELECT subtes FROM cpns_bab WHERE id=?', [(int)post('bab_id')]) ?: 'TWK';
    $sk = array_map(fn($k) => (string)max(1, min(5, (int)post('skor_' . $k, '1'))), ['a', 'b', 'c', 'd', 'e']);
    $s = ['id' => 0, 'teks' => post('teks'), 'opsi_a' => post('opsi_a'), 'opsi_b' => post('opsi_b'), 'opsi_c' => post('opsi_c'), 'opsi_d' => post('opsi_d'), 'opsi_e' => post('opsi_e'), 'kunci' => strtoupper(post('kunci')), 'skor' => implode(',', $sk), 'pembahasan' => post('pembahasan')];
    $j = cpns_soal_js($s, $sub, true);
    $o = '<div class="pv-q">' . ($j['teks'] !== '' ? $j['teks'] : '<span class="mute">Teks soal tampil di sini…</span>') . '</div><ol class="pv-o">';
    foreach ($j['opsi'] as $k => $v) {
        $ok = $sub === 'TKP' ? false : $k === ($j['benar'] ?? '');
        $o .= '<li class="' . ($ok ? 'ok' : '') . '"><span class="k">' . $k . '</span><span class="ot">' . ($v !== '' ? $v : '<span class="mute">…</span>') . '</span>' . ($sub === 'TKP' ? '<span class="sk">' . (int)($j['skor'][$k] ?? 0) . '</span>' : '') . '</li>';
    }
    $o .= '</ol><div class="pv-b">' . (trim((string)$s['pembahasan']) !== '' ? '<b>Pembahasan.</b> ' . $j['bahas'] : '') . '</div>';
    json_out(['html' => $o, 'sub' => $sub]);
}

function h_admin_cpns_soal_simpan(array $a): void
{
    $id = $a['id'] === 'baru' ? 0 : (int)$a['id'];
    $babId = (int)post('bab_id');
    $sub = (string)val('SELECT subtes FROM cpns_bab WHERE id=?', [$babId]);
    $teks = post('teks');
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
        $_SESSION['old_soal_cpns'] = array_map(fn($v) => is_string($v) ? $v : '', $_POST);
        flash('error', 'Lengkapi bab, teks soal, kelima pilihan, dan ' . ($sub === 'TKP' ? 'skor tiap pilihan.' : 'tandai kunci jawaban (klik huruf di depan pilihan).'));
        redirect('admin/cpns/soal/' . ($id ?: 'baru') . ($babId ? '?bab=' . $babId : ''));
    }
    $gambar = save_upload($_FILES['gambar'] ?? [], 'cpns', ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'], 2 * 1024 * 1024);
    if ($gambar) $teks = trim($teks . "\n[up:" . basename($gambar) . ']');
    if ($sub === 'TKP' && !in_array(5, array_map('intval', explode(',', $skor)), true)) flash('info', 'Catatan: belum ada pilihan bernilai 5 di soal TKP ini.');
    $f = [$babId, min(3, max(1, (int)post('tingkat', '2'))), $teks, ...$opsi, $kunci, $skor, post('pembahasan'), post('contoh') === '1' ? 1 : 0, post('aktif') === '1' ? 1 : 0];
    if ($id) q('UPDATE cpns_soal SET bab_id=?, tingkat=?, teks=?, opsi_a=?, opsi_b=?, opsi_c=?, opsi_d=?, opsi_e=?, kunci=?, skor=?, pembahasan=?, contoh=?, aktif=? WHERE id=?', [...$f, $id]);
    else $id = ins('INSERT INTO cpns_soal (bab_id, tingkat, teks, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, kunci, skor, pembahasan, contoh, aktif, dibuat) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [...$f, now()]);
    audit('cpns_simpan_soal', '#' . $id);
    if (post('lanjut') === 'baru') {
        flash('ok', 'Soal #' . $id . ' disimpan. Lanjut tulis soal berikutnya.');
        redirect('admin/cpns/soal/baru?bab=' . $babId);
    }
    flash('ok', 'Soal disimpan.');
    redirect('admin/cpns/soal/' . $id);
}

function h_admin_cpns_soal_hapus(array $a): void
{
    $id = (int)$a['id'];
    $bab = (int)val('SELECT bab_id FROM cpns_soal WHERE id=?', [$id]);
    if (val('SELECT COUNT(*) FROM cpns_jawab WHERE soal_id=?', [$id]) || val('SELECT COUNT(*) FROM cpns_latihan WHERE soal_id=?', [$id])) {
        q('UPDATE cpns_soal SET aktif=0 WHERE id=?', [$id]);
        flash('ok', 'Soal ini sudah pernah dijawab peserta, jadi dinonaktifkan saja agar riwayat nilai tidak rusak.');
    } else {
        q('DELETE FROM cpns_tryout_soal WHERE soal_id=?', [$id]);
        q('DELETE FROM cpns_soal WHERE id=?', [$id]);
        flash('ok', 'Soal dihapus.');
    }
    audit('cpns_hapus_soal', '#' . $id);
    redirect('admin/cpns/soal' . ($bab ? '?bab=' . $bab : ''));
}

function h_admin_cpns_soal_templat(): void
{
    csv_out('templat-soal-cpns.csv', ['bab', 'tingkat', 'soal', 'a', 'b', 'c', 'd', 'e', 'kunci', 'skor', 'pembahasan'], [
        ['tiu-berhitung', '2', 'Hasil dari $25\\% \\times 480$ adalah ...', '100', '110', '120', '125', '140', 'C', '', '$\\frac{1}{4} \\times 480 = 120$.'],
        ['tkp-pelayanan-publik', '2', 'Seorang warga datang mengeluh pelayanan lambat. Sikap Anda ...', 'Mendengarkan lalu membantu menyelesaikan', 'Meminta menunggu', 'Menyuruh ke loket lain', 'Mengabaikan', 'Menjelaskan aturan saja', '', '5,3,2,1,4', 'Mendengarkan dan menyelesaikan masalah adalah sikap pelayanan terbaik.'],
    ], ',');
}

function h_admin_cpns_soal_impor(): void
{
    $baris = csv_baca($_FILES['csv'] ?? null, 4 * 1024 * 1024, 11);
    if ($baris === null) {
        flash('error', 'Pilih berkas CSV (maksimal 4 MB).');
        redirect('admin/cpns/soal');
    }
    $bab = [];
    foreach (all('SELECT id, slug, subtes FROM cpns_bab') as $r) $bab[$r['slug']] = $r;
    $ok = 0;
    $gagal = [];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($baris as $n => [$slug, $tk, $teks, $oa, $ob, $oc, $od, $oe, $kunci, $skor, $bahas]) {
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
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    audit('cpns_impor_csv', "$ok soal");
    flash($ok ? 'ok' : 'error', "$ok soal diimpor." . ($gagal ? ' Baris dilewati (cek bab, kelima opsi, kunci/skor): ' . implode(', ', array_slice($gagal, 0, 30)) . (count($gagal) > 30 ? ', ...' : '') : ''));
    redirect('admin/cpns/soal');
}

/* ---------- tryout ---------- */
function h_admin_cpns_tryout(): void
{
    $rows = all('SELECT t.*, (SELECT COUNT(*) FROM cpns_tryout_soal ts WHERE ts.tryout_id=t.id) AS jml, (SELECT COUNT(*) FROM cpns_sesi se WHERE se.tryout_id=t.id AND se.selesai IS NOT NULL) AS dikerjakan, (SELECT AVG(se.total) FROM cpns_sesi se WHERE se.tryout_id=t.id AND se.selesai IS NOT NULL) AS rata FROM cpns_tryout t ORDER BY t.urut, t.id');
    view('admin_cpns_tryout', ['rows' => $rows], 'admin');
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
    view('admin_cpns_tryout_form', ['t' => $t, 'kom' => $kom, 'sesi' => $sesi, 'stok' => cpns_jml_per_subtes()], 'admin');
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

/* ---------- peserta (profil, Premium, reset, aktif ada di admin_orang.php) ---------- */
function h_admin_cpns_peserta(): void
{
    $cari = qs('q');
    $akses = qs('akses');
    $w = ["u.peran='peserta'"];
    $p = [];
    if ($cari !== '') { $w[] = '(u.nama LIKE ? OR u.hp LIKE ? OR u.email LIKE ?)'; array_push($p, '%' . $cari . '%', '%' . hp_cari($cari) . '%', '%' . $cari . '%'); }
    $w[] = bukan_pratinjau();
    if ($akses === 'premium') { $w[] = 'pr.sampai >= ?'; $p[] = date('Y-m-d'); }
    if ($akses === 'gratis') { $w[] = '(pr.sampai IS NULL OR pr.sampai < ?)'; $p[] = date('Y-m-d'); }
    $pg = paginate('u.*, pr.sampai, (SELECT COUNT(*) FROM cpns_sesi se WHERE se.user_id=u.id AND se.selesai IS NOT NULL) AS tryout, (SELECT COUNT(*) FROM cpns_latihan l WHERE l.user_id=u.id) AS latihan, (SELECT MAX(se.total) FROM cpns_sesi se WHERE se.user_id=u.id) AS terbaik',
        'users u LEFT JOIN cpns_premium pr ON pr.user_id=u.id WHERE ' . implode(' AND ', $w), $p, 'u.id DESC');
    view('admin_cpns_peserta', ['pg' => $pg, 'cari' => $cari, 'akses' => $akses], 'admin');
}

$AC = ['mw_admin_cpns'];
route('GET', '/admin/cpns', 'h_admin_cpns', $AC);
route('POST', '/admin/cpns/impor', 'h_admin_cpns_impor', $AC);
route('GET', '/admin/cpns/bab', 'h_admin_cpns_bab', $AC);
route('GET', '/admin/cpns/bab/{id}', 'h_admin_cpns_bab_form', $AC);
route('POST', '/admin/cpns/bab/{id}', 'h_admin_cpns_bab_simpan', $AC);
route('GET', '/admin/cpns/soal', 'h_admin_cpns_soal', $AC);
route('GET', '/admin/cpns/soal/templat.csv', 'h_admin_cpns_soal_templat', $AC);
route('GET', '/admin/cpns/soal.csv', 'h_admin_cpns_soal_csv', $AC);
route('POST', '/admin/cpns/soal/massal', 'h_admin_cpns_soal_massal', $AC);
route('POST', '/admin/cpns/soal/pratinjau', 'h_admin_cpns_soal_pratinjau', $AC);
route('POST', '/admin/cpns/soal/impor', 'h_admin_cpns_soal_impor', $AC);
route('GET', '/admin/cpns/soal/{id}', 'h_admin_cpns_soal_form', $AC);
route('POST', '/admin/cpns/soal/{id}', 'h_admin_cpns_soal_simpan', $AC);
route('POST', '/admin/cpns/soal/{id}/hapus', 'h_admin_cpns_soal_hapus', $AC);
route('GET', '/admin/cpns/tryout', 'h_admin_cpns_tryout', $AC);
route('GET', '/admin/cpns/tryout/{id}', 'h_admin_cpns_tryout_form', $AC);
route('POST', '/admin/cpns/tryout/{id}', 'h_admin_cpns_tryout_simpan', $AC);
route('POST', '/admin/cpns/tryout/{id}/susun', 'h_admin_cpns_tryout_susun', $AC);
route('GET', '/admin/cpns/peserta', 'h_admin_cpns_peserta', $AC);
