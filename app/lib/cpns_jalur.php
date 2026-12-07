<?php
declare(strict_types=1);

/* =====================================================================
   Jalur belajar CPNS: tiap bab dipecah jadi langkah kecil (baca materi,
   lalu latihan per ±8 soal) dan dikelompokkan per unit. Ditambah catatan
   waktu belajar harian dan hari beruntun untuk banner dasbor.
   ===================================================================== */

const CPNS_SET = 8;          // target jumlah soal per langkah latihan
const CPNS_TARGET_HARIAN = 20;
const CPNS_WARNA = ['TWK' => ['rose', 'oranye', 'pink'], 'TIU' => ['ungu', 'biru', 'nila'], 'TKP' => ['hijau', 'toska', 'hijau']];

/** Ukuran tiap langkah latihan untuk $n soal, dibagi serata mungkin. */
function cpns_bagi_set(int $n): array
{
    if ($n <= 0) return [];
    $k = max(1, (int)round($n / CPNS_SET));
    $o = [];
    for ($i = 0; $i < $k; $i++) $o[] = intdiv($n, $k) + ($i < $n % $k ? 1 : 0);
    return $o;
}

/** ID soal aktif per bab, urut id: [bab_id => [soal_id, ...]]. */
function cpns_soal_per_bab(): array
{
    $o = [];
    foreach (all('SELECT id, bab_id FROM cpns_soal WHERE aktif=1 ORDER BY bab_id, id') as $r) $o[(int)$r['bab_id']][] = (int)$r['id'];
    return $o;
}

/** ID soal untuk langkah ke-$set (mulai 1) dari daftar soal satu bab. */
function cpns_soal_set(array $ids, int $set): array
{
    $mulai = 0;
    foreach (cpns_bagi_set(count($ids)) as $i => $n) {
        if ($i + 1 === $set) return array_slice($ids, $mulai, $n);
        $mulai += $n;
    }
    return [];
}

/**
 * Susun jalur belajar lengkap beserta status tiap langkah untuk peserta $u.
 * Hasil: ['sub' => [TWK => ['unit' => [...], 'total', 'selesai', 'cur']], 'total', 'selesai', 'cur', 'bab' => [bab_id => [langkah...]], 'unitBab' => [bab_id => unit]]
 */
function cpns_jalur(?array $u): array
{
    $babs = cpns_bab_semua();
    $soal = cpns_soal_per_bab();
    $jaw = [];
    $baca = [];
    if ($u) {
        foreach (all('SELECT soal_id, nilai FROM cpns_latihan WHERE user_id=?', [$u['id']]) as $r) $jaw[(int)$r['soal_id']] = (int)$r['nilai'];
        foreach (all('SELECT bab_id FROM cpns_baca WHERE user_id=?', [$u['id']]) as $r) $baca[(int)$r['bab_id']] = true;
    }

    // bab -> unit: per kelompok; subtes tanpa kelompok dipecah per 3 bab
    $unitBab = [];
    foreach (CPNS_URUT as $k) {
        $list = array_values(array_filter($babs, fn($b) => $b['subtes'] === $k));
        $units = [];
        foreach ($list as $i => $b) {
            $kunci = $b['kelompok'] !== '' ? 'k:' . $b['kelompok'] : 'n:' . intdiv($i, 3);
            if (!$units || $units[count($units) - 1]['kunci'] !== $kunci) $units[] = ['kunci' => $kunci, 'judul' => $b['kelompok'], 'babs' => []];
            $units[count($units) - 1]['babs'][] = $b;
        }
        $unitBab[$k] = $units;
    }

    $hasil = ['sub' => [], 'total' => 0, 'selesai' => 0, 'cur' => null, 'bab' => [], 'unitBab' => []];
    foreach (CPNS_URUT as $k) {
        $sub = ['unit' => [], 'total' => 0, 'selesai' => 0, 'cur' => null];
        foreach ($unitBab[$k] as $ui => $un) {
            $warna = CPNS_WARNA[$k][$ui % count(CPNS_WARNA[$k])];
            $judul = $un['judul'] !== '' ? $un['judul'] : implode(', ', array_map(fn($b) => $b['judul'], $un['babs']));
            $unit = ['no' => $ui + 1, 'sub' => $k, 'judul' => $judul, 'warna' => $warna, 'nodes' => [], 'total' => 0, 'selesai' => 0, 'babs' => $un['babs']];
            foreach ($un['babs'] as $b) {
                $bid = (int)$b['id'];
                $ids = $soal[$bid] ?? [];
                $dijawabBab = count(array_filter($ids, fn($id) => isset($jaw[$id])));
                $langkah = [[
                    'id' => 'b' . $bid . '-baca', 'jenis' => 'baca', 'bab' => $b, 'judul' => 'Baca materi', 'ket' => $b['ringkas'],
                    'selesai' => isset($baca[$bid]) || $dijawabBab > 0, 'url' => cu('materi/' . $b['slug']),
                ]];
                $mulai = 0;
                $sets = cpns_bagi_set(count($ids));
                foreach ($sets as $si => $n) {
                    $part = array_slice($ids, $mulai, $n);
                    $mulai += $n;
                    $dij = array_values(array_filter($part, fn($id) => isset($jaw[$id])));
                    $nilai = array_sum(array_map(fn($id) => $jaw[$id], $dij));
                    $langkah[] = [
                        'id' => 'b' . $bid . '-s' . ($si + 1), 'jenis' => 'latih', 'bab' => $b, 'set' => $si + 1, 'dariSet' => count($sets),
                        'judul' => 'Latihan ' . ($si + 1) . ' dari ' . count($sets), 'ket' => $n . ' soal',
                        'jml' => $n, 'dijawab' => count($dij), 'akurasi' => $dij ? cpns_akurasi(['n' => count($dij), 'nilai' => $nilai], $k) : null,
                        'selesai' => count($dij) === $n, 'url' => cu('latihan/' . $b['slug']) . '?set=' . ($si + 1),
                    ];
                }
                foreach ($langkah as $l) {
                    $unit['nodes'][] = $l;
                    $unit['total']++;
                    if ($l['selesai']) $unit['selesai']++;
                }
                $hasil['bab'][$bid] = $langkah;
                $hasil['unitBab'][$bid] = ['sub' => $k, 'no' => $ui + 1, 'judul' => $judul, 'warna' => $warna];
            }
            $unit['nodes'][] = [
                'id' => strtolower($k) . '-u' . ($ui + 1) . '-piala', 'jenis' => 'piala', 'bab' => null, 'judul' => 'Piala unit ' . ($ui + 1),
                'ket' => 'Tuntaskan semua langkah di unit ini, lalu uji dirimu lewat tryout.', 'selesai' => $unit['total'] > 0 && $unit['selesai'] === $unit['total'], 'url' => cu('tryout'),
            ];
            $sub['total'] += $unit['total'];
            $sub['selesai'] += $unit['selesai'];
            $sub['unit'][] = $unit;
        }
        // langkah aktif = langkah pertama yang belum selesai; sesudahnya terkunci (masih bisa dilompati)
        $aktif = false;
        foreach ($sub['unit'] as &$un) {
            foreach ($un['nodes'] as &$n) {
                if ($n['selesai']) { $n['status'] = 'selesai'; continue; }
                if (!$aktif && $n['jenis'] !== 'piala') { $n['status'] = 'aktif'; $aktif = true; $sub['cur'] = $n; continue; }
                $n['status'] = 'kunci';
            }
            unset($n);
        }
        unset($un);
        $hasil['sub'][$k] = $sub;
        $hasil['total'] += $sub['total'];
        $hasil['selesai'] += $sub['selesai'];
        if (!$hasil['cur'] && $sub['cur']) $hasil['cur'] = $sub['cur'];
    }
    $hasil['persen'] = $hasil['total'] ? (int)floor($hasil['selesai'] / $hasil['total'] * 100) : 0;
    return $hasil;
}

/** Langkah sesudah $id di jalur yang sama (untuk tombol "Lanjut"). */
function cpns_langkah_berikut(array $jalur, string $id): ?array
{
    foreach ($jalur['sub'] as $sub) {
        $semua = [];
        foreach ($sub['unit'] as $un) foreach ($un['nodes'] as $n) if ($n['jenis'] !== 'piala') $semua[] = $n;
        foreach ($semua as $i => $n) if ($n['id'] === $id) return $semua[$i + 1] ?? null;
    }
    return null;
}

/* ---------- waktu belajar dan hari beruntun ---------- */
function cpns_tambah_detik(int $uid, int $detik): void
{
    $t = date('Y-m-d');
    if (q('UPDATE cpns_waktu SET detik=detik+? WHERE user_id=? AND tgl=?', [$detik, $uid, $t])->rowCount() > 0) return;
    try {
        q('INSERT INTO cpns_waktu (user_id, tgl, detik) VALUES (?,?,?)', [$uid, $t, $detik]);
    } catch (PDOException $e) {
        q('UPDATE cpns_waktu SET detik=detik+? WHERE user_id=? AND tgl=?', [$detik, $uid, $t]);
    }
}

/** Total detik belajar: waktu aktif di halaman belajar + lama pengerjaan tryout. */
function cpns_detik_total(int $uid): int
{
    $d = (int)val('SELECT COALESCE(SUM(detik),0) FROM cpns_waktu WHERE user_id=?', [$uid]);
    foreach (all('SELECT mulai, selesai, batas FROM cpns_sesi WHERE user_id=? AND selesai IS NOT NULL', [$uid]) as $r) {
        $a = strtotime((string)$r['mulai']);
        $z = min(strtotime((string)$r['selesai']), strtotime((string)$r['batas']));
        if ($a && $z > $a) $d += min($z - $a, 3 * 3600);
    }
    return $d;
}

/** Aktivitas per hari (Y-m-d => menit) untuk 7 hari terakhir dan hari beruntun. */
function cpns_aktivitas(int $uid): array
{
    $hari = [];
    $sejak = date('Y-m-d', strtotime('-400 days'));
    foreach (all('SELECT tgl, detik FROM cpns_waktu WHERE user_id=? AND tgl >= ?', [$uid, $sejak]) as $r) $hari[substr((string)$r['tgl'], 0, 10)] = (int)$r['detik'];
    foreach (all('SELECT SUBSTR(waktu,1,10) AS t, COUNT(*) AS n FROM cpns_latihan WHERE user_id=? AND waktu >= ? GROUP BY SUBSTR(waktu,1,10)', [$uid, $sejak]) as $r) $hari[$r['t']] = max($hari[$r['t']] ?? 0, (int)$r['n'] * 45);
    foreach (all('SELECT SUBSTR(selesai,1,10) AS t FROM cpns_sesi WHERE user_id=? AND selesai IS NOT NULL AND selesai >= ?', [$uid, $sejak]) as $r) $hari[$r['t']] = max($hari[$r['t']] ?? 0, 600);
    $runtun = 0;
    $t = strtotime('today');
    if (($hari[date('Y-m-d', $t)] ?? 0) < 60) $t -= 86400;   // belum belajar hari ini: runtun kemarin masih berlaku
    while (($hari[date('Y-m-d', $t)] ?? 0) >= 60) { $runtun++; $t -= 86400; }
    $minggu = [];
    for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $minggu[$d] = (int)round(($hari[$d] ?? 0) / 60); }
    $hariIni = (int)val('SELECT COUNT(*) FROM cpns_latihan WHERE user_id=? AND waktu >= ?', [$uid, date('Y-m-d 00:00:00')]);
    return ['runtun' => $runtun, 'minggu' => $minggu, 'soalHariIni' => $hariIni, 'aktifHariIni' => ($hari[date('Y-m-d')] ?? 0) >= 60];
}

function cpns_jam_label(int $detik): string
{
    $m = intdiv($detik, 60);
    if ($m < 60) return $m . ' mnt';
    return intdiv($m, 60) . ' j ' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT) . ' m';
}

/* ---------- handler ---------- */
function h_cpns_detak(): void
{
    $u = me();
    $last = (int)($_SESSION['cpns_detak'] ?? 0);
    $now = time();
    if ($now - $last < 25) json_out(['ok' => true, 'lewat' => true]);
    $_SESSION['cpns_detak'] = $now;
    cpns_tambah_detik((int)$u['id'], 30);
    json_out(['ok' => true]);
}

function h_cpns_baca(): void
{
    $u = me();
    $b = one('SELECT id FROM cpns_bab WHERE slug=? AND aktif=1', [post('bab')]);
    if (!$b) json_out(['ok' => false], 404);
    if (!val('SELECT COUNT(*) FROM cpns_baca WHERE user_id=? AND bab_id=?', [$u['id'], $b['id']])) {
        try { q('INSERT INTO cpns_baca (user_id, bab_id, waktu) VALUES (?,?,?)', [$u['id'], $b['id'], now()]); } catch (PDOException $e) { /* sudah tercatat */ }
    }
    json_out(['ok' => true]);
}

route('POST', '/cpns/detak', 'h_cpns_detak', ['mw_cpns']);
route('POST', '/cpns/baca', 'h_cpns_baca', ['mw_cpns']);
