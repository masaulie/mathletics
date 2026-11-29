<?php
$title = $b['judul'] . ' (' . $b['subtes'] . ' SKD CPNS): Materi, Trik, dan Contoh Soal';
$desc = $b['ringkas'] . ' Lengkap dengan contoh soal berpembahasan dan ' . $jml . ' soal latihan.';
$u = me();
$materi = cpns_md((string)$b['materi']);
preg_match_all('#<h2 id="([^"]+)">(.*?)</h2>#', $materi, $toc, PREG_SET_ORDER);
?>
<section class="pagehead bab-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Lokasi"><a href="<?= h(cu('')) ?>">CPNS</a><span>/</span><a href="<?= h(cu('materi#' . strtolower($b['subtes']))) ?>"><?= h($b['subtes']) ?></a><?php if ($b['kelompok']): ?><span>/</span><span><?= h($b['kelompok']) ?></span><?php endif; ?></nav>
    <div class="bab-title">
      <span class="skd-kode"><?= h($b['subtes']) ?></span>
      <div>
        <h1><?= h($b['judul']) ?></h1>
        <p class="lead mute"><?= h($b['ringkas']) ?></p>
      </div>
    </div>
    <div class="bab-stats">
      <span><?= icon('list') ?><?= (int)$jml ?> soal latihan</span>
      <span><?= icon('book') ?><?= count($contoh) ?> contoh dibahas</span>
      <?php if ($prog): ?><span class="ok"><?= icon('check') ?><?= (int)$prog['n'] ?> dikerjakan &middot; <?= cpns_akurasi($prog, $b['subtes']) ?>% akurat</span><?php endif; ?>
    </div>
  </div>
</section>

<section class="sec bab-body">
  <div class="wrap bab-layout">
    <aside class="bab-side">
      <?php if ($toc): ?>
      <div class="side-box">
        <b>Di bab ini</b>
        <?php foreach ($toc as $t): ?><a href="#<?= h($t[1]) ?>"><?= strip_tags($t[2]) ?></a><?php endforeach; ?>
        <a href="#contoh">Contoh soal</a>
      </div>
      <?php endif; ?>
      <div class="side-box">
        <b>Bab <?= h($b['subtes']) ?> lainnya</b>
        <?php foreach ($sama as $s): ?><a href="<?= h(cu('materi/' . $s['slug'])) ?>"<?= $s['slug'] === $b['slug'] ? ' aria-current="page"' : '' ?>><?= h($s['judul']) ?></a><?php endforeach; ?>
      </div>
    </aside>

    <div class="bab-main">
      <article class="materi"><?= $materi ?></article>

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

      <div class="ctaband latih">
        <div>
          <h2>Siap latihan <?= (int)$jml ?> soal <?= h($b['judul']) ?>?</h2>
          <p><?= $u ? 'Jawabanmu langsung dinilai dan pembahasannya muncul di tempat.' : 'Gratis. Buat akun sebentar supaya progres dan akurasimu tersimpan.' ?></p>
        </div>
        <a class="btn white" href="<?= h(cu('latihan/' . $b['slug'])) ?>"><?= $u ? 'Mulai latihan' : 'Daftar dan latihan' ?> <?= icon('arrow') ?></a>
      </div>

      <nav class="prevnext" aria-label="Bab sebelum dan sesudah">
        <?php if ($prev): ?><a href="<?= h(cu('materi/' . $prev['slug'])) ?>"><small>Sebelumnya</small><b>&larr; <?= h($prev['judul']) ?></b></a><?php else: ?><span></span><?php endif; ?>
        <?php if ($next): ?><a class="nx" href="<?= h(cu('materi/' . $next['slug'])) ?>"><small>Berikutnya</small><b><?= h($next['judul']) ?> &rarr;</b></a><?php endif; ?>
      </nav>
    </div>
  </div>
</section>
