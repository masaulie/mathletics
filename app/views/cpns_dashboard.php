<?php
$title = 'Dasbor belajar CPNS';
$depan = strtok(trim($u['nama']), ' ');
$jam = (int)date('G');
$sapa = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
$totalN = $sub['TWK']['n'] + $sub['TIU']['n'] + $sub['TKP']['n'];
$totalSoal = $sub['TWK']['soal'] + $sub['TIU']['soal'] + $sub['TKP']['soal'];
$terbaik = $riwayat ? max(array_map(fn($r) => (int)$r['total'], array_filter($riwayat, fn($r) => $r['jenis'] === 'SKD') ?: [['total' => 0]])) : 0;
$grup = [];
foreach ($babs as $b) $grup[$b['subtes']][] = $b;
?>
<section class="sec dash">
  <div class="wrap">
    <div class="dash-hero">
      <div>
        <span class="eyebrow eyebrow-w"><?= h($sapa) ?></span>
        <h1>Halo, <?= h($depan) ?>! <?= $totalN ? 'Lanjut lagi, yuk.' : 'Ayo mulai langkah pertama.' ?></h1>
        <p><?= $totalN ? 'Kamu sudah mengerjakan ' . $totalN . ' dari ' . $totalSoal . ' soal latihan. Konsisten 20 soal sehari sudah cukup bikin beda besar.' : 'Saran kami: baca satu bab, kerjakan latihannya, lalu ulangi besok dengan bab berikutnya. Sedikit tapi rutin.' ?></p>
        <div class="cta-row">
          <?php if ($jalan): ?>
            <a class="btn white" href="<?= h(cu('ujian/' . $jalan['token'])) ?>">Lanjutkan <?= h($jalan['judul']) ?> <?= icon('arrow') ?></a>
          <?php elseif ($saranLemah): ?>
            <a class="btn white" href="<?= h(cu('latihan/' . $saranLemah[0]['slug'])) ?>">Perkuat <?= h($saranLemah[0]['judul']) ?> <?= icon('arrow') ?></a>
          <?php elseif ($saran): ?>
            <a class="btn white" href="<?= h(cu('materi/' . $saran['slug'])) ?>">Mulai bab <?= h($saran['judul']) ?> <?= icon('arrow') ?></a>
          <?php endif; ?>
          <?php if ($tryoutGratis && !$riwayat): ?><a class="btn glassbtn" href="<?= h(cu('tryout')) ?>">Ukur dulu lewat tryout</a><?php endif; ?>
        </div>
      </div>
      <div class="dash-stats">
        <div><b class="num"><?= $totalN ?></b><span>soal dikerjakan</span></div>
        <div><b class="num"><?= count($riwayat) ?></b><span>tryout selesai</span></div>
        <div><b class="num"><?= $terbaik ?: '-' ?></b><span>skor SKD terbaik</span></div>
        <div><b class="num"><?= $premium ? 'Aktif' : 'Gratis' ?></b><span><?= $premium ? 'Premium s.d. ' . h(tgl($premium)) : 'jenis akun' ?></span></div>
      </div>
    </div>

    <div class="subprog">
      <?php foreach (CPNS_URUT as $k): $s = $sub[$k]; $pct = $s['soal'] ? min(100, (int)round($s['n'] / $s['soal'] * 100)) : 0; $ak = cpns_akurasi(['n' => $s['n'], 'nilai' => $s['nilai']], $k); ?>
      <div class="sp">
        <div class="sp-h"><span class="skd-kode sm"><?= $k ?></span><div><b><?= h(CPNS_NAMA[$k]) ?></b><small><?= $s['n'] ?>/<?= $s['soal'] ?> soal &middot; akurasi <?= $s['n'] ? $ak . '%' : '-' ?></small></div></div>
        <div class="bar"><i style="width:<?= $pct ?>%"></i></div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="dash-grid">
      <div class="box">
        <div class="box-h"><h3>Progres per bab</h3><a href="<?= h(cu('materi')) ?>">Peta materi &rarr;</a></div>
        <?php foreach (CPNS_URUT as $k): if (empty($grup[$k])) continue; ?>
        <h4 class="kelompok"><?= h($k) ?></h4>
        <?php foreach ($grup[$k] as $b): $p = $prog[(int)$b['id']] ?? null; $n = $jml[(int)$b['id']] ?? 0; $pct = $p && $n ? min(100, (int)round($p['n'] / $n * 100)) : 0; $ak = $p ? cpns_akurasi($p, $k) : null; ?>
        <a class="babrow" href="<?= h(cu(($p ? 'latihan/' : 'materi/') . $b['slug'])) ?>">
          <span class="br-t"><b><?= h($b['judul']) ?></b><small><?= $p ? $p['n'] . '/' . $n . ' soal' : 'Belum mulai' ?></small></span>
          <span class="bar thin"><i style="width:<?= $pct ?>%"></i></span>
          <span class="lbl <?= $ak === null ? '' : ($ak >= 80 ? 'kuat' : ($ak >= 60 ? 'cukup' : 'lemah')) ?>"><?= $ak === null ? '&ndash;' : $ak . '%' ?></span>
        </a>
        <?php endforeach; endforeach; ?>
      </div>
      <div class="stack">
        <div class="box">
          <div class="box-h"><h3>Riwayat tryout</h3><a href="<?= h(cu('tryout')) ?>">Semua tryout &rarr;</a></div>
          <?php foreach ($riwayat as $r): ?>
          <a class="item" href="<?= h(cu('hasil/' . $r['token'])) ?>">
            <span class="t"><b><?= h($r['judul']) ?></b><small><?= h(tgl($r['selesai'], true)) ?><?= $r['skor_twk'] !== null ? ' &middot; TWK ' . (int)$r['skor_twk'] : '' ?><?= $r['skor_tiu'] !== null ? ' &middot; TIU ' . (int)$r['skor_tiu'] : '' ?><?= $r['skor_tkp'] !== null ? ' &middot; TKP ' . (int)$r['skor_tkp'] : '' ?></small></span>
            <span class="num"><?= (int)$r['total'] ?></span>
            <?php if ($r['lulus'] !== null): ?><span class="badge <?= (int)$r['lulus'] ? 'hijau' : 'merah' ?>"><?= (int)$r['lulus'] ? 'Lolos' : 'Belum' ?></span><?php endif; ?>
          </a>
          <?php endforeach; ?>
          <?php if (!$riwayat): ?><p class="mute" style="margin:0">Belum ada. Tryout pertama gunanya untuk tahu posisi awal, bukan untuk langsung bagus.</p><?php endif; ?>
        </div>
        <?php if (!$premium): ?>
        <div class="box promo">
          <h3><?= icon('star') ?> Premium</h3>
          <p class="mute">Buka semua tryout SKD lengkap untuk menambah jam terbang sebelum hari H.</p>
          <a class="btn sm" href="<?= h(cu('premium')) ?>">Lihat Premium</a>
        </div>
        <?php endif; ?>
        <div class="box">
          <h3>Tips minggu ini</h3>
          <p class="mute" style="margin:0">Kerjakan TKP paling akhir saat tryout? Coba balik: TKP dulu saat fokus masih segar, karena soalnya panjang. Lihat mana yang cocok untukmu.</p>
        </div>
      </div>
    </div>
  </div>
</section>
