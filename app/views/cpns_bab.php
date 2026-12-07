<?php
$title = $b['judul'] . ' (' . $b['subtes'] . ' SKD CPNS): Materi, Trik, dan Contoh Soal';
$desc = $b['ringkas'] . ' Lengkap dengan contoh soal berpembahasan dan ' . $jml . ' soal latihan.';
$u = me();
$materi = cpns_md((string)$b['materi']);
preg_match_all('#<h2 id="([^"]+)">(.*?)</h2>#', $materi, $toc, PREG_SET_ORDER);
?>
<section class="bh w-<?= h($unit['warna'] ?? 'rose') ?>">
  <div class="wrap">
    <nav class="crumbs bh-crumbs" aria-label="Lokasi"><a href="<?= h(cu($u ? 'dashboard' : '')) ?>"><?= $u ? 'Jalur belajar' : 'CPNS' ?></a><span>/</span><a href="<?= h(cu('materi#' . strtolower($b['subtes']))) ?>"><?= h($b['subtes']) ?></a><?php if ($unit): ?><span>/</span><span>Unit <?= (int)$unit['no'] ?></span><?php endif; ?></nav>
    <div class="bh-kartu">
      <div class="bh-judul">
        <small><?= h($b['subtes']) ?><?= $unit ? ' &middot; Unit ' . (int)$unit['no'] . ' &middot; ' . h($unit['judul']) : '' ?></small>
        <h1><?= h($b['judul']) ?></h1>
        <p><?= h($b['ringkas']) ?></p>
        <div class="bh-meta">
          <span><?= icon('list') ?><?= (int)$jml ?> soal latihan</span>
          <span><?= icon('book') ?><?= count($toc) ?> sub bab</span>
          <?php if ($prog): ?><span><?= icon('check') ?><?= (int)$prog['n'] ?> dikerjakan &middot; <?= cpns_akurasi($prog, $b['subtes']) ?>% akurat</span><?php endif; ?>
        </div>
      </div>
      <?php if ($langkah): ?>
      <ol class="bh-langkah" aria-label="Langkah di bab ini">
        <?php foreach ($langkah as $l): ?>
        <li class="st-<?= $l['selesai'] ? 'selesai' : 'belum' ?><?= $l['jenis'] === 'baca' ? ' kini' : '' ?>"<?= $l['jenis'] === 'baca' ? ' data-langkah-baca' : '' ?>>
          <a href="<?= h($l['jenis'] === 'baca' ? '#isi-bab' : $l['url']) ?>"><i><?php if ($l['jenis'] === 'baca'): ?><?= icon('book') ?><?php else: ?><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M12 2.8l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17l-5.6 3 1.1-6.2L3 9.4l6.2-.9z"/></svg><?php endif; ?></i><span><?= h($l['jenis'] === 'baca' ? 'Baca' : 'Latihan ' . $l['set']) ?></span></a>
        </li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="sec bab-body">
  <div class="wrap bab-layout">
    <aside class="bab-side">
      <?php if ($toc): ?>
      <div class="side-box sb-toc">
        <b>Sub bab</b>
        <ol>
          <?php foreach ($toc as $i => $t): ?><li><a href="#<?= h($t[1]) ?>"><i><?= $i + 1 ?></i><span><?= strip_tags($t[2]) ?></span></a></li><?php endforeach; ?>
          <li><a href="#contoh"><i><?= count($toc) + 1 ?></i><span>Contoh soal</span></a></li>
        </ol>
      </div>
      <?php endif; ?>
      <div class="side-box">
        <b>Bab <?= h($b['subtes']) ?> lainnya</b>
        <?php foreach ($sama as $s): ?><a href="<?= h(cu('materi/' . $s['slug'])) ?>"<?= $s['slug'] === $b['slug'] ? ' aria-current="page"' : '' ?>><?= h($s['judul']) ?></a><?php endforeach; ?>
      </div>
    </aside>

    <div class="bab-main">
      <article class="materi" id="isi-bab"><?= $materi ?></article>

      <h2 class="contoh-h" id="contoh">Contoh soal dan pembahasan</h2>
      <p class="mute">Coba jawab dulu sebelum membuka pembahasan. Otakmu belajar lebih kuat saat menebak lalu dikoreksi.</p>
      <div class="contohlist">
        <?php foreach ($contoh as $i => $s): ?>
        <div class="soalcard live" data-soal='<?= h(json_encode($s, JSON_UNESCAPED_UNICODE)) ?>'>
          <span class="tag">Contoh <?= $i + 1 ?><?= $b['subtes'] === 'TKP' ? ' &middot; skor 1 sampai 5' : '' ?></span>
          <div class="q"><?= $s['teks'] ?></div>
          <ul class="opsi">
            <?php foreach ($s['opsi'] as $k => $o): ?><li><button type="button" data-k="<?= $k ?>"><span class="k"><?= $k ?></span><span class="ot"><?= $o ?></span></button></li><?php endforeach; ?>
          </ul>
          <div class="bahas"><b>Pembahasan.</b> <?= $s['bahas'] ?></div>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="ctaband latih"<?= $u ? ' data-baca="' . h($b['slug']) . '" data-baca-url="' . h(cu('baca')) . '"' : '' ?>>
        <div>
          <h2>Siap latihan <?= (int)$jml ?> soal <?= h($b['judul']) ?>?</h2>
          <p><?= $u ? 'Jawabanmu langsung dinilai dan pembahasannya muncul di tempat.' : 'Gratis. Buat akun sebentar supaya progres dan akurasimu tersimpan.' ?></p>
        </div>
        <?php $setBelum = null; foreach ($langkah as $l) if ($l['jenis'] === 'latih' && !$l['selesai']) { $setBelum = $l; break; } ?>
        <a class="jbtn putih besar" data-selesai-baca href="<?= h($setBelum ? $setBelum['url'] : cu('latihan/' . $b['slug']) . '?set=1') ?>"><?= $u ? 'Selesai baca, mulai latihan' : 'Daftar dan latihan' ?> <?= icon('arrow') ?></a>
      </div>

      <nav class="prevnext" aria-label="Bab sebelum dan sesudah">
        <?php if ($prev): ?><a href="<?= h(cu('materi/' . $prev['slug'])) ?>"><small>Sebelumnya</small><b>&larr; <?= h($prev['judul']) ?></b></a><?php else: ?><span></span><?php endif; ?>
        <?php if ($next): ?><a class="nx" href="<?= h(cu('materi/' . $next['slug'])) ?>"><small>Berikutnya</small><b><?= h($next['judul']) ?> &rarr;</b></a><?php endif; ?>
      </nav>
    </div>
  </div>
</section>
