<?php
$title = 'Dasbor belajar CPNS';
$nama = trim($u['nama']);
$depan = strtok($nama, ' ');
$inisial = strtoupper(implode('', array_map(fn($x) => mb_substr($x, 0, 1), array_slice(preg_split('/\s+/', $nama) ?: ['M'], 0, 2))));
$jam = (int)date('G');
$sapa = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
$skd = array_filter($riwayat, fn($r) => $r['jenis'] === 'SKD');
$terbaik = $skd ? max(array_map(fn($r) => (int)$r['total'], $skd)) : 0;
$cur = $jalur['cur'];
$subAktif = $cur ? $cur['bab']['subtes'] : 'TWK';
$pct = $jalur['persen'];
$keliling = 2 * M_PI * 26;
$target = CPNS_TARGET_HARIAN;
$hariIni = $akt['soalHariIni'];
$maksMenit = max(10, max($akt['minggu']));
$namaHari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$ik = function (string $n): string {
    $p = [
        'baca' => '<path d="M2.5 6c3-1.6 6.3-1.6 9.5.6 3.2-2.2 6.5-2.2 9.5-.6v13c-3-1.6-6.3-1.6-9.5.6-3.2-2.2-6.5-2.2-9.5-.6z"/><path d="M12 6.6v13"/>',
        'latih' => '<path d="M12 2.8l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17l-5.6 3 1.1-6.2L3 9.4l6.2-.9z"/>',
        'piala' => '<path d="M7 4h10v5a5 5 0 01-10 0z"/><path d="M17 5h3v2a3 3 0 01-3 3M7 5H4v2a3 3 0 003 3"/><path d="M12 14v4M8 21h8M9.5 18h5"/>',
        'cek' => '<path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke-width="3.4"/>',
        'api' => '<path d="M12 2c1 3.5 5 5.6 5 10.4A5 5 0 017 12.6C7 10 8.4 8.3 9.6 7.4 9.7 9 10.4 10.3 11.6 11 11.3 7.6 12.4 4.6 12 2z"/>',
    ];
    $fill = in_array($n, ['latih', 'api'], true);
    return '<svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true" class="jl-ik"' . ($fill ? ' fill="currentColor"' : ' fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"') . '>' . $p[$n] . '</svg>';
};
$geser = [0, 1, 2, 1, 0, -1, -2, -1];
?>
<section class="sec dash2">
  <div class="wrap">
    <header class="dh">
      <div class="dh-kiri">
        <span class="dh-avatar" aria-hidden="true"><?= h($inisial) ?></span>
        <div>
          <span class="dh-sapa"><?= h($sapa) ?>,</span>
          <h1 class="dh-nama"><?= h($nama) ?></h1>
          <div class="dh-chips">
            <span class="dh-chip akun<?= $premium ? ' prem' : '' ?>"><?= icon('star') ?><?= $premium ? 'Premium' : 'Akun gratis' ?></span>
            <span class="dh-chip api<?= $akt['runtun'] ? ' on' : '' ?>"><?= $ik('api') ?><?= $akt['runtun'] ?> hari beruntun</span>
          </div>
        </div>
      </div>
      <div class="dh-stat">
        <div class="dh-t ring">
          <svg viewBox="0 0 64 64" width="64" height="64" aria-hidden="true"><circle cx="32" cy="32" r="26" class="rg-bg"/><circle cx="32" cy="32" r="26" class="rg-isi" style="stroke-dasharray:<?= round($keliling, 1) ?>;stroke-dashoffset:<?= round($keliling * (1 - $pct / 100), 1) ?>"/></svg>
          <b class="num"><?= $pct ?>%</b>
          <span><b>Ketuntasan materi</b><small><?= $jalur['selesai'] ?> dari <?= $jalur['total'] ?> langkah</small></span>
        </div>
        <div class="dh-t"><i class="dh-ic skor"><?= $ik('piala') ?></i><span><b class="num"><?= $terbaik ?: '–' ?><small>/550</small></b><small>Skor SKD terbaik</small></span></div>
        <div class="dh-t"><i class="dh-ic jam"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2M9 2h6"/></svg></i><span><b class="num"><?= h(cpns_jam_label($detik)) ?></b><small>Total jam belajar</small></span></div>
        <div class="dh-t"><i class="dh-ic akun"><?= icon('shield') ?></i><span><b><?= $premium ? 'Premium' : 'Gratis' ?></b><small><?= $premium ? 'aktif s.d. ' . h(tgl($premium)) : '<a href="' . h(cu('premium')) . '">Upgrade ke Premium</a>' ?></small></span></div>
      </div>
      <div class="dh-cta">
        <?php if ($jalan): ?>
          <a class="jbtn putih" href="<?= h(cu('ujian/' . $jalan['token'])) ?>">Lanjutkan <?= h($jalan['judul']) ?> <?= icon('arrow') ?></a>
        <?php elseif ($cur): ?>
          <a class="jbtn putih" href="<?= h($cur['url']) ?>"><?= $jalur['selesai'] ? 'Lanjutkan' : 'Mulai' ?>: <?= h($cur['bab']['judul']) ?> &middot; <?= h($cur['judul']) ?> <?= icon('arrow') ?></a>
        <?php endif; ?>
        <?php if ($tryoutGratis && !$riwayat): ?><a class="jbtn kaca" href="<?= h(cu('tryout')) ?>">Ukur dulu lewat tryout</a><?php endif; ?>
      </div>
    </header>

    <div class="jl-grid">
      <div class="jl-main">
        <div class="jl-tabs" role="tablist" aria-label="Pilih subtes">
          <?php foreach (CPNS_URUT as $k): $s = $jalur['sub'][$k]; $p = $s['total'] ? (int)floor($s['selesai'] / $s['total'] * 100) : 0; ?>
          <button type="button" role="tab" class="jl-tab t-<?= strtolower($k) ?><?= $k === $subAktif ? ' on' : '' ?>" aria-selected="<?= $k === $subAktif ? 'true' : 'false' ?>" aria-controls="jl-<?= strtolower($k) ?>" data-sub="<?= $k ?>">
            <b><?= $k ?></b><small><?= $p ?>%</small><i style="--p:<?= $p ?>%"></i>
          </button>
          <?php endforeach; ?>
        </div>

        <?php foreach (CPNS_URUT as $k): $s = $jalur['sub'][$k]; ?>
        <div class="jl-sub" id="jl-<?= strtolower($k) ?>" role="tabpanel" data-sub="<?= $k ?>"<?= $k === $subAktif ? '' : ' hidden' ?>>
          <?php foreach ($s['unit'] as $un): $babPertama = $un['babs'][0] ?? null; ?>
          <section class="jl-unit w-<?= h($un['warna']) ?>">
            <header class="jl-uh">
              <div>
                <small><?= h($k) ?> &middot; Unit <?= $un['no'] ?></small>
                <h2><?= h($un['judul']) ?></h2>
                <span class="jl-up"><i style="width:<?= $un['total'] ? round($un['selesai'] / $un['total'] * 100) : 0 ?>%"></i></span>
              </div>
              <?php if ($babPertama): ?><a class="jl-panduan" href="<?= h(cu('materi/' . $babPertama['slug'])) ?>"><?= $ik('baca') ?><span>Panduan</span></a><?php endif; ?>
            </header>
            <ol class="jl-path">
              <?php foreach ($un['nodes'] as $i => $n):
                $st = $n['status'];
                $icon = $n['jenis'] === 'piala' ? 'piala' : ($st === 'selesai' && $n['jenis'] === 'latih' ? 'cek' : $n['jenis']);
                $aksi = $st === 'selesai' ? ($n['jenis'] === 'piala' ? 'Buka tryout' : 'Ulangi') : ($st === 'aktif' ? 'Mulai' : ($n['jenis'] === 'piala' ? 'Lihat tryout' : 'Lompat ke sini'));
                $prog = ($n['jenis'] === 'latih' && !empty($n['dijawab']) && $st !== 'selesai') ? $n['dijawab'] / $n['jml'] : 0;
              ?>
              <li class="jl-node j-<?= $n['jenis'] ?> st-<?= $st ?>" id="<?= h($n['id']) ?>" style="--x:<?= $geser[$i % 8] ?>">
                <?php if ($n['jenis'] === 'baca'): ?><span class="jl-label"><?= h($n['bab']['judul']) ?></span><?php endif; ?>
                <?php if ($st === 'aktif'): ?><span class="jl-mulai"><?= $jalur['selesai'] ? 'Lanjut' : 'Mulai' ?></span><?php endif; ?>
                <button type="button" class="jl-btn" aria-expanded="false" aria-label="<?= h(($n['bab'] ? $n['bab']['judul'] . ': ' : '') . $n['judul'] . ($st === 'selesai' ? ' (selesai)' : ($st === 'kunci' ? ' (belum terbuka)' : ''))) ?>">
                  <?php if ($prog): ?><svg class="jl-cincin" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="46" style="stroke-dasharray:289;stroke-dashoffset:<?= round(289 * (1 - $prog)) ?>"/></svg><?php endif; ?>
                  <?= $ik($icon) ?>
                </button>
                <div class="jl-pop" hidden>
                  <b><?= h($n['bab'] ? $n['bab']['judul'] : $n['judul']) ?></b>
                  <small><?= h($n['bab'] ? $n['judul'] . ' · ' . $n['ket'] : $n['ket']) ?></small>
                  <?php if ($n['jenis'] === 'latih' && $n['akurasi'] !== null): ?><small class="jl-pop-ak"><?= (int)$n['dijawab'] ?>/<?= (int)$n['jml'] ?> dijawab &middot; akurasi <?= (int)$n['akurasi'] ?>%</small><?php endif; ?>
                  <?php if ($st === 'kunci' && $n['jenis'] !== 'piala'): ?><small class="jl-pop-kunci">Belum giliran, tapi boleh dilompati kalau sudah paham.</small><?php endif; ?>
                  <a class="jbtn" href="<?= h($n['url']) ?>"><?= h($aksi) ?></a>
                </div>
              </li>
              <?php endforeach; ?>
            </ol>
          </section>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>

      <aside class="jl-side">
        <div class="jk">
          <div class="jk-h"><h3>Target harian</h3><span class="jk-api<?= $akt['aktifHariIni'] ? ' on' : '' ?>"><?= $ik('api') ?><?= $akt['runtun'] ?></span></div>
          <div class="jk-target">
            <span class="jk-ic"><?= $ik('latih') ?></span>
            <div><b>Kerjakan <?= $target ?> soal</b><span class="jk-bar"><i style="width:<?= min(100, round($hariIni / $target * 100)) ?>%"></i><em><?= min($hariIni, $target) ?> / <?= $target ?></em></span></div>
          </div>
          <div class="jk-minggu" aria-label="Menit belajar 7 hari terakhir">
            <?php foreach ($akt['minggu'] as $d => $m): ?>
            <span class="<?= $d === date('Y-m-d') ? 'kini' : '' ?>" title="<?= $m ?> menit"><i style="height:<?= max(6, round($m / $maksMenit * 100)) ?>%"></i><small><?= $namaHari[(int)date('w', strtotime($d))] ?></small></span>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="jk">
          <div class="jk-h"><h3>Progres subtes</h3><a href="<?= h(cu('materi')) ?>">Peta materi</a></div>
          <?php foreach (CPNS_URUT as $k): $s = $sub[$k]; $ak = cpns_akurasi(['n' => $s['n'], 'nilai' => $s['nilai']], $k); $js = $jalur['sub'][$k]; $p = $js['total'] ? (int)floor($js['selesai'] / $js['total'] * 100) : 0; ?>
          <div class="jk-sub t-<?= strtolower($k) ?>">
            <span class="jk-kode"><?= $k ?></span>
            <div><b><?= h(CPNS_NAMA[$k]) ?></b><span class="jk-bar"><i style="width:<?= $p ?>%"></i></span><small><?= $s['n'] ?>/<?= $s['soal'] ?> soal &middot; akurasi <?= $s['n'] ? $ak . '%' : '–' ?></small></div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="jk">
          <div class="jk-h"><h3>Riwayat tryout</h3><a href="<?= h(cu('tryout')) ?>">Semua</a></div>
          <?php foreach (array_slice($riwayat, 0, 4) as $r): ?>
          <a class="jk-to" href="<?= h(cu('hasil/' . $r['token'])) ?>">
            <span><b><?= h($r['judul']) ?></b><small><?= h(tgl($r['selesai'], true)) ?></small></span>
            <em class="num"><?= (int)$r['total'] ?></em>
            <?php if ($r['lulus'] !== null): ?><i class="<?= (int)$r['lulus'] ? 'ok' : 'no' ?>"><?= (int)$r['lulus'] ? 'Lolos' : 'Belum' ?></i><?php endif; ?>
          </a>
          <?php endforeach; ?>
          <?php if (!$riwayat): ?><p class="jk-kosong">Belum ada. Tryout pertama gunanya untuk tahu posisi awal, bukan untuk langsung bagus.</p><?php endif; ?>
        </div>

        <?php if (!$premium): ?>
        <div class="jk jk-prem">
          <h3><?= icon('star') ?> Premium</h3>
          <p>Buka semua tryout SKD lengkap untuk menambah jam terbang sebelum hari H.</p>
          <a class="jbtn emas" href="<?= h(cu('premium')) ?>">Lihat Premium</a>
        </div>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>
