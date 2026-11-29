<?php
$title = 'Hasil ' . $se['judul'];
$jml = $rincian['jml'] ?? ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
$skor = ['TWK' => $se['skor_twk'], 'TIU' => $se['skor_tiu'], 'TKP' => $se['skor_tkp']];
$maks = 0;
foreach ($jml as $k => $n) $maks += $n * 5;
$lulus = $se['lulus'];
$selisih = $sebelum ? (int)$se['total'] - (int)$sebelum['total'] : null;
$bab = $rincian['bab'] ?? [];
uasort($bab, fn($a, $b) => ($a['poin'] / max(1, $a['maks'])) <=> ($b['poin'] / max(1, $b['maks'])));
$kosong = count(array_filter($review, fn($r) => $r['jawab'] === null));
?>
<section class="sec hasil-sec">
  <div class="wrap">
    <nav class="crumbs" aria-label="Lokasi"><a href="<?= h(cu('dashboard')) ?>">Dasbor</a><span>/</span><a href="<?= h(cu('tryout')) ?>">Tryout</a><span>/</span><b>Hasil</b></nav>
    <div class="hasil-top">
      <div class="scorecard skd-score <?= $lulus === 1 ? 'lulus' : ($lulus === 0 ? 'gagal' : '') ?>">
        <span class="eyebrow"><?= h($se['judul']) ?> &middot; <?= h(tgl($se['selesai'], true)) ?></span>
        <div class="skor"><b class="num"><?= (int)$se['total'] ?></b><span>/ <?= $maks ?></span></div>
        <?php if ($lulus === 1): ?><p><b>Lolos semua ambang batas.</b> Mantap! Sekarang kejar total setinggi mungkin, karena peringkat di formasimu yang menentukan.</p>
        <?php elseif ($lulus === 0): ?><p><b>Belum lolos ambang batas.</b> Tenang, ini justru gunanya tryout. Lihat bab paling lemah di bawah, ulangi latihannya, lalu coba lagi.</p>
        <?php else: ?><p>Nilai latihanmu sudah tercatat. Lihat rincian per bab di bawah.</p><?php endif; ?>
        <?php if ($selisih !== null): ?><p class="delta"><?= $selisih >= 0 ? '&#9650; Naik ' . $selisih : '&#9660; Turun ' . abs($selisih) ?> poin dari percobaan sebelumnya.</p><?php endif; ?>
      </div>
      <div class="subskor">
        <?php foreach (CPNS_URUT as $k): if (empty($jml[$k])) continue; $ok = $skor[$k] !== null && (int)$skor[$k] >= CPNS_AMBANG[$k]; $m = $jml[$k] * 5; ?>
        <div class="ss <?= $jml[$k] === CPNS_JUMLAH[$k] ? ($ok ? 'lulus' : 'gagal') : '' ?>">
          <div class="ss-h"><b><?= h($k) ?></b><span><?= $jml[$k] === CPNS_JUMLAH[$k] ? ($ok ? 'Lolos' : 'Di bawah ambang') : $jml[$k] . ' soal' ?></span></div>
          <div class="ss-n num"><?= (int)$skor[$k] ?><small>/<?= $m ?></small></div>
          <div class="skd-bar"><i style="width:<?= min(100, round((int)$skor[$k] / max(1, $m) * 100)) ?>%"></i><?php if ($jml[$k] === CPNS_JUMLAH[$k]): ?><em style="left:<?= round(CPNS_AMBANG[$k] / $m * 100) ?>%"></em><?php endif; ?></div>
          <?php if ($jml[$k] === CPNS_JUMLAH[$k]): ?><p class="hint">Ambang batas <?= CPNS_AMBANG[$k] ?><?= !$ok ? ' &middot; kurang ' . (CPNS_AMBANG[$k] - (int)$skor[$k]) . ' poin' : '' ?></p><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="cols c2 hasil-mid">
      <div class="box">
        <h3>Rapor per bab</h3>
        <p class="mute" style="font-size:.86rem">Diurutkan dari yang paling perlu diulang.</p>
        <?php foreach ($bab as $slug => $r): $pct = (int)round($r['poin'] / max(1, $r['maks']) * 100); ?>
        <div class="topikrow">
          <div><b><?= h($r['judul']) ?></b> <small class="mute"><?= h($r['sub']) ?> &middot; <?= (int)$r['n'] ?> soal</small></div>
          <span class="lbl <?= $pct >= 80 ? 'kuat' : ($pct >= 60 ? 'cukup' : 'lemah') ?>"><?= $pct ?>%</span>
          <div class="bar"><i style="width:<?= $pct ?>%"></i></div>
          <?php if ($pct < 70): ?><a class="hint" href="<?= h(cu('latihan/' . $slug)) ?>">Ulangi latihan <?= h($r['judul']) ?> &rarr;</a><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="box">
        <h3>Langkah berikutnya</h3>
        <ul class="ticks">
          <li><?= icon('book') ?><span><b>Baca pembahasan soal yang salah</b>Jangan langsung tryout lagi. Pahami dulu kenapa jawabanmu meleset.</span></li>
          <li><?= icon('check') ?><span><b>Latihan bab terlemah</b>Ambil 2 bab paling bawah di rapor, kerjakan sampai akurasinya di atas 80%.</span></li>
          <li><?= icon('clock') ?><span><b>Ulangi tryout 3 sampai 5 hari lagi</b>Beri jeda supaya kamu tidak sekadar ingat jawaban.</span></li>
        </ul>
        <div class="row" style="margin-top:1rem"><a class="btn" href="<?= h(cu('tryout')) ?>">Pilih tryout lain</a><a class="btn ghost" href="<?= h(cu('dashboard')) ?>">Ke dasbor</a></div>
      </div>
    </div>

    <div class="review-head">
      <h2>Pembahasan semua soal</h2>
      <div class="lt-filter" role="group" aria-label="Saring pembahasan">
        <button type="button" class="on" data-rf="semua">Semua (<?= count($review) ?>)</button>
        <button type="button" data-rf="salah">Kurang tepat</button>
        <button type="button" data-rf="kosong">Kosong (<?= $kosong ?>)</button>
        <?php foreach (CPNS_URUT as $k): if (!empty($jml[$k])): ?><button type="button" data-rf="<?= $k ?>"><?= $k ?></button><?php endif; endforeach; ?>
      </div>
    </div>
    <div class="reviewlist" id="reviewList">
      <?php foreach ($review as $i => $r): $max = $r['sub'] === 'TKP' ? 5 : 5; $tepat = $r['poin'] === $max; ?>
      <details class="rv <?= $r['jawab'] === null ? 'kosong' : ($tepat ? 'tepat' : 'salah') ?>" data-sub="<?= h($r['sub']) ?>">
        <summary>
          <span class="rv-no num"><?= $i + 1 ?></span>
          <span class="rv-t"><?= mb_strimwidth(strip_tags(str_replace('<br>', ' ', $r['teks'])), 0, 110, '...') ?: 'Soal gambar' ?></span>
          <span class="rv-p"><?= $r['jawab'] === null ? 'Kosong' : ($r['sub'] === 'TKP' ? $r['poin'] . ' poin' : ($tepat ? 'Benar' : 'Salah')) ?></span>
        </summary>
        <div class="rv-body">
          <small class="mute"><?= h($r['sub']) ?> &middot; <?= h($r['bab']) ?></small>
          <div class="qtext"><?= $r['teks'] ?></div>
          <ul class="opsi static">
            <?php foreach ($r['opsi'] as $k => $o): $cls = $k === $r['benar'] ? 'benar' : ($k === $r['jawab'] ? 'salah' : ''); ?>
            <li><div class="op <?= $cls ?><?= $k === $r['jawab'] ? ' dipilih' : '' ?>"><span class="k"><?= $k ?></span><span class="ot"><?= $o ?></span><?php if ($r['sub'] === 'TKP'): ?><em class="sk"><?= (int)$r['skor'][$k] ?></em><?php endif; ?></div></li>
            <?php endforeach; ?>
          </ul>
          <div class="bahas" style="display:block"><b>Pembahasan.</b> <?= $r['bahas'] ?: 'Pembahasan belum tersedia.' ?></div>
        </div>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
