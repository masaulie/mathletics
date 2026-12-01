<?php
declare(strict_types=1);
require_once __DIR__ . '/asas_inti.php';

function asas_url(string $p = ''): string
{
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    return preg_match('/^(www\.)?mathletics\.id$/i', $host) ? 'https://asas.mathletics.id/' . $p : url('asas/' . $p);
}
/** Baris tabel peserta lengkap dengan status dan nilai. */
function asas_baris(): array
{
    $set = asas_set();
    $soal = asas_soal();
    return array_map(function ($p) use ($set, $soal) {
        $b = asas_batas($p, $set);
        return $p + ['st' => asas_status($p, $set), 'sisa' => max(0, $b['akhir'] - time()), 'telat' => $p['selesai'] ? max(0, $p['selesai'] - $b['akhir']) : 0] + asas_nilai($p['j'], $soal, $set['pgk']);
    }, asas_semua());
}

function h_admin_asas(): void
{
    $kelas = in_array(qs('kelas'), ASAS_KELAS, true) ? qs('kelas') : '';
    $semua = asas_baris();
    $hit = array_count_values(array_column($semua, 'st')) + ['mengerjakan' => 0, 'menunggu' => 0, 'selesai' => 0, 'habis' => 0];
    $jml = array_count_values(array_column($semua, 'kelas'));
    $rows = $kelas === '' ? $semua : array_values(array_filter($semua, fn($r) => $r['kelas'] === $kelas));
    view('admin_asas', ['set' => asas_set(), 'rows' => $rows, 'semua' => count($semua), 'hit' => $hit, 'jml' => $jml, 'kelas' => $kelas, 'nSoal' => count(asas_soal())], 'admin');
}
function h_admin_asas_set(): void
{
    $dur = max(1, min(300, (int)post('durasi', '90')));
    asas_set_simpan([
        'durasi' => $dur, 'kirim' => max(0, min($dur, (int)post('kirim', '75'))), 'toleransi' => max(0, min(1440, (int)post('toleransi', '15'))),
        'pgk' => post('pgk') === 'parsial' ? 'parsial' : 'tepat', 'acak' => post('acak') === '1', 'lihat_nilai' => post('lihat_nilai') === '1',
    ]);
    audit('asas_pengaturan');
    flash('ok', 'Pengaturan ASAS disimpan.');
    redirect('admin/asas');
}
function h_admin_asas_buka(): void
{
    $buka = post('buka') === '1';
    if ($buka && asas_set()['ver'] === '') asas_terbit();
    asas_set_simpan(['buka' => $buka]);
    audit($buka ? 'asas_buka' : 'asas_tutup');
    flash('ok', $buka ? 'Ujian dibuka. Siswa sudah bisa masuk.' : 'Ujian ditutup untuk siswa baru. Yang sedang mengerjakan tetap bisa lanjut dan mengirim.');
    redirect('admin/asas');
}
function h_admin_asas_csv(): void
{
    $soal = asas_soal();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="asas-ips-7-' . date('Ymd-Hi') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    $st = ['selesai' => 'Terkirim', 'mengerjakan' => 'Mengerjakan', 'menunggu' => 'Menunggu kiriman', 'habis' => 'Waktu habis (simpanan terakhir)'];
    fputcsv($o, array_merge(['Kelas', 'Absen', 'Nama', 'Status', 'Mulai', 'Kirim', 'Kode bukti', 'Terjawab', 'Benar', 'Nilai', '50:50', 'Tanya Pak Aul', 'Jawaban salah'], array_map(fn($i) => 'No ' . ($i + 1), array_keys($soal))), ';', '"', '');
    foreach (asas_baris() as $r) {
        $pu = fn($k) => isset($r['pu'][$k]) ? (string)(array_search($r['pu'][$k]['s'], array_column($soal, 'id'), true) + 1) : '';
        fputcsv($o, array_merge([$r['kelas'], $r['absen'], $r['nama'], $st[$r['st']], date('d/m/Y H:i:s', $r['mulai']), $r['selesai'] ? date('d/m/Y H:i:s', $r['selesai']) : '', $r['bukti'], $r['isi'], $r['benar'], str_replace('.', ',', (string)$r['nilai']), $pu('lima'), $pu('tanya'), $pu('salah')], array_map(fn($s) => $r['j'][$s['id']] ?? '', $soal)), ';', '"', '');
    }
    exit;
}
function h_admin_asas_peserta(array $a): void
{
    $p = asas_peserta($a['id']);
    if (!$p) { not_found_admin(); return; }
    $set = asas_set();
    $soal = asas_soal();
    view('admin_asas_peserta', ['p' => $p, 'set' => $set, 'soal' => $soal, 'st' => asas_status($p, $set), 'n' => asas_nilai($p['j'], $soal, $set['pgk'])], 'admin');
}
function h_admin_asas_peserta_aksi(array $a): void
{
    $id = $a['id'];
    if (!asas_peserta($id)) redirect('admin/asas');
    $aksi = post('aksi');
    $pesan = asas_kunci($id, function () use ($id, $aksi): string {
        $p = asas_peserta($id);
        if (!$p) return '';
        if ($aksi === 'lepas') { $p['kunci'] = null; asas_tulis(asas_f($id), $p); return 'Kunci perangkat dibuka. Siswa tinggal masuk lagi dari HP mana pun, jawabannya dilanjutkan.'; }
        if ($aksi === 'lanjut') { $p['selesai'] = null; $p['bukti'] = null; $p['kunci'] = null; asas_tulis(asas_f($id), $p); return 'Kiriman dibatalkan, siswa bisa melanjutkan selama waktunya masih ada. Minta siswa menekan Keluar lalu masuk lagi.'; }
        if ($aksi === 'hapus') { $ars = ASAS_DIR . '/arsip'; if (!is_dir($ars)) mkdir($ars, 0755, true); rename(asas_f($id), $ars . '/' . $id . '-' . date('Ymd-His') . '.json'); return 'Data peserta direset (salinannya ada di arsip server).'; }
        return '';
    });
    audit('asas_' . $aksi, $id);
    flash('ok', $pesan ?: 'Tidak ada perubahan.');
    redirect($aksi === 'hapus' ? 'admin/asas' : 'admin/asas/peserta/' . $id);
}
function h_admin_asas_reset(): void
{
    if (post('ketik') !== 'RESET') { flash('error', 'Ketik RESET untuk menghapus semua data peserta.'); redirect('admin/asas'); }
    $ars = ASAS_DIR . '/arsip/semua-' . date('Ymd-His');
    if (is_dir(ASAS_DIR . '/peserta')) { if (!is_dir(dirname($ars))) mkdir(dirname($ars), 0755, true); rename(ASAS_DIR . '/peserta', $ars); }
    audit('asas_reset_semua');
    flash('ok', 'Semua data peserta dikosongkan dan diarsipkan.');
    redirect('admin/asas');
}

/* ---------- soal ---------- */
function h_admin_asas_soal(): void { view('admin_asas_soal', ['soal' => asas_soal()], 'admin'); }
function h_admin_asas_soal_form(array $a): void
{
    $soal = asas_soal();
    $no = count($soal) + 1;
    $s = ['id' => 0, 'tipe' => 'pg', 'teks' => '', 'opsi' => ['A' => '', 'B' => '', 'C' => '', 'D' => ''], 'kunci' => 'A', 'hint' => '', 'gambar' => null];
    if ($a['id'] !== 'baru') {
        $k = array_search((int)$a['id'], array_column($soal, 'id'), true);
        if ($k === false) { not_found_admin(); return; }
        $s = $soal[$k];
        $no = $k + 1;
    }
    view('admin_asas_soal_form', ['s' => $s, 'no' => $no, 'n' => count($soal), 'next' => $soal[$no]['id'] ?? null, 'prev' => $no > 1 && $s['id'] ? $soal[$no - 2]['id'] : null], 'admin');
}
/** Simpan gambar unggahan ke folder publik asas/gambar setelah isinya dipastikan benar-benar gambar. */
function asas_unggah(array $f): ?array
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > 3 * 1048576) return null;
    $i = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$i[2] ?? 0] ?? null;
    if (!$i || !$ext || $i[0] < 1 || $i[0] > 6000 || $i[1] > 6000) return null;
    $n = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!is_dir(ASAS_WEB . '/gambar')) mkdir(ASAS_WEB . '/gambar', 0755, true);
    if (!move_uploaded_file($f['tmp_name'], ASAS_WEB . '/gambar/' . $n)) return null;
    @chmod(ASAS_WEB . '/gambar/' . $n, 0644);
    return ['f' => $n, 'w' => $i[0], 'h' => $i[1]];
}
function h_admin_asas_soal_simpan(array $a): void
{
    $soal = asas_soal();
    $ids = array_column($soal, 'id');
    $baru = $a['id'] === 'baru';
    $k = $baru ? count($soal) : array_search((int)$a['id'], $ids, true);
    if ($k === false) { not_found_admin(); return; }
    $kembali = 'admin/asas/soal/' . $a['id'];
    $s = $baru ? ['id' => max([0, ...$ids]) + 1, 'gambar' => null] : $soal[$k];
    $s['tipe'] = post('tipe') === 'pgk' ? 'pgk' : 'pg';
    $s['teks'] = mb_substr(str_replace("\r\n", "\n", post('teks')), 0, 4000);
    $s['hint'] = mb_substr(post('hint'), 0, 600);
    $s['opsi'] = [];
    foreach (['A', 'B', 'C', 'D'] as $h) $s['opsi'][$h] = mb_substr(post('opsi_' . $h), 0, 600);
    $kunci = is_array($_POST['kunci'] ?? null) ? array_values(array_intersect(['A', 'B', 'C', 'D'], $_POST['kunci'])) : [];
    $s['kunci'] = implode('', $kunci);
    if ($s['teks'] === '' || in_array('', $s['opsi'], true)) { flash('error', 'Teks soal dan keempat pilihan wajib diisi.'); redirect($kembali); }
    if ($s['tipe'] === 'pg' && count($kunci) !== 1) { flash('error', 'Pilihan ganda biasa harus punya tepat satu kunci.'); redirect($kembali); }
    if ($s['tipe'] === 'pgk' && (count($kunci) < 2 || count($kunci) > 3)) { flash('error', 'Pilihan ganda kompleks harus punya 2 atau 3 kunci.'); redirect($kembali); }
    if (post('hapus_gambar') === '1') $s['gambar'] = null;
    if (!empty($_FILES['gambar']['name'])) {
        $g = asas_unggah($_FILES['gambar']);
        if (!$g) { flash('error', 'Gambar ditolak. Pakai JPG, PNG, atau WEBP maksimal 3 MB.'); redirect($kembali); }
        $s['gambar'] = $g;
    }
    $soal[$k] = $s;
    asas_terbit($soal);
    audit('asas_soal', 'no ' . ($k + 1));
    flash('ok', 'Soal nomor ' . ($k + 1) . ' disimpan dan langsung berlaku.');
    redirect('admin/asas/soal/' . $s['id']);
}
function h_admin_asas_soal_hapus(array $a): void
{
    $sisa = array_values(array_filter(asas_soal(), fn($s) => (int)$s['id'] !== (int)$a['id']));
    if ($sisa) { asas_terbit($sisa); audit('asas_soal_hapus', '#' . (int)$a['id']); flash('ok', 'Soal dihapus.'); }
    redirect('admin/asas/soal');
}

$AA = ['mw_admin'];
route('GET', '/admin/asas', 'h_admin_asas', $AA);
route('POST', '/admin/asas/set', 'h_admin_asas_set', $AA);
route('POST', '/admin/asas/buka', 'h_admin_asas_buka', $AA);
route('POST', '/admin/asas/reset', 'h_admin_asas_reset', $AA);
route('GET', '/admin/asas/hasil.csv', 'h_admin_asas_csv', $AA);
route('GET', '/admin/asas/peserta/{id}', 'h_admin_asas_peserta', $AA);
route('POST', '/admin/asas/peserta/{id}', 'h_admin_asas_peserta_aksi', $AA);
route('GET', '/admin/asas/soal', 'h_admin_asas_soal', $AA);
route('GET', '/admin/asas/soal/{id}', 'h_admin_asas_soal_form', $AA);
route('POST', '/admin/asas/soal/{id}', 'h_admin_asas_soal_simpan', $AA);
route('POST', '/admin/asas/soal/{id}/hapus', 'h_admin_asas_soal_hapus', $AA);
