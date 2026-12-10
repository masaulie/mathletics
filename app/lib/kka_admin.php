<?php
declare(strict_types=1);
/* Panel admin ujian ASAS KKA: /admin/kka. Terpisah dari ASAS IPS (/admin/asas) yang tetap utuh. */
require_once __DIR__ . '/kka_inti.php';

function kka_url(string $p = ''): string { return asas_url('kka/' . $p); }

/** Baris peserta lengkap dengan status dan nilai. */
function kka_baris(): array
{
    $set = kka_set();
    $soal = kka_soal();
    return array_map(function ($p) use ($set, $soal) {
        return $p + ['st' => kka_status($p, $set), 'sisa' => max(0, kka_akhir($p, $set) - time()), 'telat' => $p['selesai'] ? max(0, $p['selesai'] - kka_akhir($p, $set)) : 0] + kka_nilai($p['j'], $soal);
    }, kka_semua());
}
function kka_tabs(string $aktif, int $n): string
{
    return ui_tabs(['pantau' => ['Pantau peserta', url('admin/kka'), $n], 'rekap' => ['Rekap per butir', url('admin/kka/rekap'), null], 'kunci' => ['Naskah dan kunci', url('admin/kka/kunci'), 40], 'pratinjau' => ['Pratinjau soal', url('admin/kka/pratinjau'), null]], $aktif);
}

function h_admin_kka(): void
{
    $semua = kka_baris();
    $kls = kka_kelas();
    $kelas = in_array(qs('kelas'), $kls, true) ? qs('kelas') : '';
    $hit = array_count_values(array_column($semua, 'st')) + ['mengerjakan' => 0, 'menunggu' => 0, 'selesai' => 0, 'habis' => 0];
    $rows = $kelas === '' ? $semua : array_values(array_filter($semua, fn($r) => $r['kelas'] === $kelas));
    view('admin_kka', ['set' => kka_set(), 'rows' => $rows, 'semua' => count($semua), 'hit' => $hit, 'jml' => array_count_values(array_column($semua, 'kelas')), 'kelas' => $kelas, 'daftarKelas' => $kls], 'admin');
}
function h_admin_kka_set(): void
{
    $kelas = implode(', ', kka_kelas(['kelas' => post('kelas')]));
    if ($kelas === '') { flash('error', 'Isi minimal satu kelas, misalnya 7A, 9B.'); redirect('admin/kka'); }
    kka_set_simpan([
        'durasi' => $durasi = max(1, min(300, (int)post('durasi', '90'))), 'kirim' => max(0, min($durasi, (int)post('kirim', '70'))), 'toleransi' => max(0, min(1440, (int)post('toleransi', (string)KKA_TOLERANSI))),
        'kelas' => $kelas, 'lihat_nilai' => post('lihat_nilai') === '1',
    ]);
    audit('kka_pengaturan');
    flash('ok', 'Pengaturan ujian KKA disimpan.');
    redirect('admin/kka');
}
function h_admin_kka_buka(): void
{
    $buka = post('buka') === '1';
    if ($buka) kka_terbit();
    kka_set_simpan(['buka' => $buka]);
    audit($buka ? 'kka_buka' : 'kka_tutup');
    flash('ok', $buka ? 'Ujian KKA dibuka. Siswa sudah bisa masuk di asas.mathletics.id/kka.' : 'Pintu masuk ditutup. Yang sedang mengerjakan tetap bisa lanjut dan mengumpulkan.');
    redirect('admin/kka');
}
function h_admin_kka_csv(): void
{
    $soal = kka_soal();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="asas-kka-' . date('Ymd-Hi') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    $st = ['selesai' => 'Terkumpul', 'mengerjakan' => 'Mengerjakan', 'menunggu' => 'Menunggu kiriman', 'habis' => 'Waktu habis (simpanan terakhir)'];
    $semua = qs('jawaban') === '1';
    $kol = ['Kelas', 'Absen', 'Nama', 'Status', 'Mulai', 'Kumpul', 'Kode bukti', 'Terjawab', 'Benar', 'Nilai'];
    foreach ($soal as $s) { $kol[] = 'No ' . $s['no']; if ($semua) $kol[] = 'Jawaban ' . $s['no']; }
    fputcsv($o, $kol, ';', '"', '');
    foreach (kka_baris() as $r) {
        $b = [$r['kelas'], $r['absen'] ?? '', $r['nama'], $st[$r['st']], date('d/m/Y H:i:s', $r['mulai']), $r['selesai'] ? date('d/m/Y H:i:s', $r['selesai']) : '', $r['bukti'], $r['isi'], $r['benar'], str_replace('.', ',', (string)$r['nilai'])];
        foreach ($soal as $s) { $x = $r['j'][(string)$s['no']] ?? null; $b[] = $x === null ? '' : $r['per'][$s['no']]; if ($semua) $b[] = kka_ringkas($s, $x); }
        fputcsv($o, $b, ';', '"', '');
    }
    exit;
}
/** Rekap per butir: berapa siswa benar, salah, kosong, dan jawaban salah yang paling sering. */
function h_admin_kka_rekap(): void
{
    $kls = kka_kelas();
    $kelas = in_array(qs('kelas'), $kls, true) ? qs('kelas') : '';
    $hanya = qs('semua') === '1' ? null : 'selesai';
    $rows = array_values(array_filter(kka_baris(), fn($r) => ($kelas === '' || $r['kelas'] === $kelas) && ($hanya === null || $r['st'] === 'selesai')));
    $rekap = [];
    foreach (kka_soal() as $s) {
        $no = (string)$s['no']; $b = 0; $k = 0; $salah = [];
        foreach ($rows as $r) {
            $x = $r['j'][$no] ?? null;
            if ($x === null) { $k++; continue; }
            if ($r['per'][$s['no']]) { $b++; continue; }
            $t = mb_strimwidth(kka_ringkas($s, $x), 0, 70, '...');
            $salah[$t] = ($salah[$t] ?? 0) + 1;
        }
        arsort($salah);
        $rekap[] = ['s' => $s, 'benar' => $b, 'kosong' => $k, 'salah' => count($rows) - $b - $k, 'sering' => array_slice($salah, 0, 3, true)];
    }
    $nilai = array_column($rows, 'nilai');
    view('admin_kka_rekap', ['rekap' => $rekap, 'n' => count($rows), 'kelas' => $kelas, 'daftarKelas' => $kls, 'semua' => $hanya === null, 'rata' => $nilai ? round(array_sum($nilai) / count($nilai), 1) : 0, 'maks' => $nilai ? max($nilai) : 0, 'min' => $nilai ? min($nilai) : 0, 'total' => count(kka_semua())], 'admin');
}
function h_admin_kka_kunci(): void { view('admin_kka_kunci', ['soal' => kka_soal(), 'naskah' => kka_naskah(), 'total' => count(kka_semua())], 'admin'); }
function h_admin_kka_peserta(array $a): void
{
    $p = kka_peserta($a['id']);
    if (!$p) { not_found_admin(); return; }
    $set = kka_set();
    view('admin_kka_peserta', ['p' => $p, 'set' => $set, 'soal' => kka_soal(), 'st' => kka_status($p, $set), 'n' => kka_nilai($p['j'])], 'admin');
}
function h_admin_kka_peserta_aksi(array $a): void
{
    $id = $a['id'];
    if (!kka_peserta($id)) redirect('admin/kka');
    $aksi = post('aksi');
    $pesan = asas_kunci('kka-' . $id, function () use ($id, $aksi): string {
        $p = kka_peserta($id);
        if (!$p) return '';
        if ($aksi === 'lepas') { $p['kunci'] = null; asas_tulis(kka_f($id), $p); return 'Kunci perangkat dibuka. Siswa tinggal masuk lagi dengan nama dan kelas yang sama dari HP mana pun, jawabannya dilanjutkan.'; }
        if ($aksi === 'lanjut') { $p['selesai'] = null; $p['bukti'] = null; $p['kunci'] = null; asas_tulis(kka_f($id), $p); return 'Pengumpulan dibatalkan. Siswa bisa melanjutkan selama waktunya masih ada: minta siswa menekan Keluar lalu masuk lagi.'; }
        if ($aksi === 'waktu') {   // batas baru = (batas lama atau sekarang, mana yang lebih akhir) + 10 menit
            if ($p['selesai']) return 'Siswa ini sudah mengumpulkan. Batalkan pengumpulan dulu bila perlu.';
            $set = kka_set();
            $p['mulai'] = max(kka_akhir($p, $set), time()) + 600 - (int)$set['durasi'] * 60;
            asas_tulis(kka_f($id), $p);
            return 'Waktu siswa ini ditambah 10 menit. HP siswa menerima perubahan saat sinkron berikutnya (paling lama sekitar 3 menit, atau saat menekan Simpan).';
        }
        if ($aksi === 'hapus') { $ars = KKA_DIR . '/arsip'; if (!is_dir($ars)) mkdir($ars, 0755, true); rename(kka_f($id), $ars . '/' . $id . '-' . date('Ymd-His') . '.json'); return 'Data peserta direset (salinannya ada di arsip server).'; }
        return '';
    });
    audit('kka_' . $aksi, $id);
    flash('ok', $pesan ?: 'Tidak ada perubahan.');
    redirect($aksi === 'hapus' ? 'admin/kka' : 'admin/kka/peserta/' . $id);
}
function h_admin_kka_reset(): void
{
    if (post('ketik') !== 'RESET') { flash('error', 'Ketik RESET untuk mengosongkan semua peserta KKA.'); redirect('admin/kka'); }
    $ars = KKA_DIR . '/arsip/semua-' . date('Ymd-His');
    if (is_dir(KKA_DIR . '/peserta')) { if (!is_dir(dirname($ars))) mkdir(dirname($ars), 0755, true); rename(KKA_DIR . '/peserta', $ars); }
    audit('kka_reset_semua');
    flash('ok', 'Semua peserta KKA dikosongkan dan diarsipkan. Data ASAS IPS tidak tersentuh.');
    redirect('admin/kka');
}

/**
 * Pratinjau soal untuk guru: tampilan ujian siswa yang sama persis (index.html + aset disisipkan langsung),
 * tanpa masuk, tanpa timer, tanpa menyimpan ke server peserta. Hanya admin.
 */
function h_admin_kka_pratinjau(): void
{
    $dir = ASAS_WEB;
    $html = (string)file_get_contents($dir . '/index.html');
    $html = (string)preg_replace_callback('#<link rel="stylesheet" href="(kka\.css)\?v=[^"]*">#', fn($m) => '<style>' . file_get_contents($dir . '/' . $m[1]) . '</style>', $html);
    $data = ['n' => kka_publik(), 'cek' => url('admin/kka/pratinjau/nilai'), 'csrf' => csrf(), 'panel' => url('admin/kka/kunci')];
    $sisip = '<script>window.KKA_PRATINJAU=' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>';
    $pertama = true;
    $html = (string)preg_replace_callback('#<script src="(rumus|butir|kka)\.js\?v=[^"]*" defer></script>#', function ($m) use ($dir, $sisip, &$pertama) {
        $o = ($pertama ? $sisip : '') . '<script>' . file_get_contents($dir . '/' . $m[1] . '.js') . '</script>';
        $pertama = false;
        return $o;
    }, $html);
    $html = str_replace('<title>', '<meta name="robots" content="noindex,nofollow"><title>Pratinjau · ', $html);
    $html = (string)preg_replace('#<body([^>]*)>#', '<body$1><div class="pita-pratinjau">Pratinjau guru · jawaban tidak disimpan · <a href="' . h(url('admin/kka')) . '">Kembali ke panel</a></div>', $html, 1);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo $html;
    exit;
}
/** Nilai jawaban pratinjau dengan kunci server (untuk mengecek kunci). Tidak menyimpan apa pun. */
function h_admin_kka_pratinjau_nilai(): void
{
    $in = json_decode((string)file_get_contents('php://input', false, null, 0, 65537), true, 8);
    $n = kka_nilai(kka_bersih(is_array($in['j'] ?? null) ? $in['j'] : []));
    json_out(['ok' => true, 'nilai' => $n['nilai'], 'benar' => $n['benar'], 'isi' => $n['isi'], 'per' => $n['per']]);
}

$AK = ['mw_admin'];
route('GET', '/admin/kka', 'h_admin_kka', $AK);
route('POST', '/admin/kka/set', 'h_admin_kka_set', $AK);
route('POST', '/admin/kka/buka', 'h_admin_kka_buka', $AK);
route('POST', '/admin/kka/reset', 'h_admin_kka_reset', $AK);
route('GET', '/admin/kka/hasil.csv', 'h_admin_kka_csv', $AK);
route('GET', '/admin/kka/rekap', 'h_admin_kka_rekap', $AK);
route('GET', '/admin/kka/kunci', 'h_admin_kka_kunci', $AK);
route('GET', '/admin/kka/pratinjau', 'h_admin_kka_pratinjau', $AK);
route('POST', '/admin/kka/pratinjau/nilai', 'h_admin_kka_pratinjau_nilai', $AK);
route('GET', '/admin/kka/peserta/{id}', 'h_admin_kka_peserta', $AK);
route('POST', '/admin/kka/peserta/{id}', 'h_admin_kka_peserta_aksi', $AK);
