<?php
$title = 'Peta Materi SKD CPNS: TWK, TIU, TKP Lengkap';
$desc = 'Semua materi SKD CPNS dalam satu peta: ' . count($babs) . ' bab TWK, TIU, dan TKP lengkap dengan konsep, trik cepat, contoh soal, dan latihan berpembahasan.';
$u = me();
$grup = [];
foreach ($babs as $b) $grup[$b['subtes']][$b['kelompok'] ?: '-'][] = $b;
$info = [
    'TWK' => 'Menguji pemahaman dan sikapmu sebagai warga negara: dari sejarah Pancasila sampai cara bersikap saat melihat intoleransi.',
    'TIU' => 'Mengukur kemampuan berpikir: memahami kata, berhitung cepat, dan membaca pola gambar. Subtes yang paling bisa dilatih.',
    'TKP' => 'Menilai karakter kerja. Tidak ada jawaban salah, yang ada jawaban paling ideal untuk seorang ASN.',
];
$no = 0;
?>
<section class="pagehead">
  <div class="wrap">
    <nav class="crumbs" aria-label="Lokasi"><a href="<?= h(cu('')) ?>">CPNS</a><span>/</span><b>Peta materi</b></nav>
    <h1>Peta materi SKD</h1>
    <p class="lead mute">Mulai dari mana saja, tapi kalau bingung, ikuti urutan dari atas. Tiap bab berisi konsep, trik, contoh soal, lalu latihan.</p>
    <div class="jump">
      <?php foreach (CPNS_URUT as $k): if (empty($grup[$k])) continue; $n = 0; foreach ($grup[$k] as $g) $n += count($g); ?>
        <a href="#<?= strtolower($k) ?>"><b><?= h($k) ?></b><span><?= $n ?> bab</span></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php foreach (CPNS_URUT as $k): if (empty($grup[$k])) continue; ?>
<section class="sec subtes-sec" id="<?= strtolower($k) ?>">
  <div class="wrap">
    <header class="subtes-head">
      <span class="skd-kode"><?= h($k) ?></span>
      <div>
        <h2><?= h(CPNS_NAMA[$k]) ?></h2>
        <p class="mute"><?= h($info[$k]) ?> <b><?= CPNS_JUMLAH[$k] ?> soal di SKD, ambang batas <?= CPNS_AMBANG[$k] ?>.</b></p>
      </div>
    </header>
    <?php foreach ($grup[$k] as $kel => $list): ?>
      <?php if ($kel !== '-'): ?><h3 class="kelompok"><?= h($kel) ?></h3><?php endif; ?>
      <div class="babgrid">
        <?php foreach ($list as $b): $no++; $p = $prog[(int)$b['id']] ?? null; $n = $jml[(int)$b['id']] ?? 0; $pct = $p && $n ? min(100, (int)round($p['n'] / $n * 100)) : 0; ?>
        <article class="babcard">
          <span class="bab-no num"><?= str_pad((string)$no, 2, '0', STR_PAD_LEFT) ?></span>
          <h4><a href="<?= h(cu('materi/' . $b['slug'])) ?>"><?= h($b['judul']) ?></a></h4>
          <p class="mute"><?= h($b['ringkas']) ?></p>
          <div class="bab-meta"><span><?= icon('list') ?><?= $n ?> soal</span><?php if ($p): ?><span class="ok"><?= icon('check') ?><?= cpns_akurasi($p, $k) ?>% akurat</span><?php endif; ?></div>
          <?php if ($u): ?><div class="bar thin" title="<?= $pct ?>% soal sudah dikerjakan"><i style="width:<?= $pct ?>%"></i></div><?php endif; ?>
          <div class="bab-aksi">
            <a class="btn sm ghost" href="<?= h(cu('materi/' . $b['slug'])) ?>">Baca materi</a>
            <a class="btn sm" href="<?= h(cu('latihan/' . $b['slug'])) ?>">Latihan</a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>

<?php if (!$u): ?>
<section class="sec">
  <div class="wrap">
    <div class="ctaband">
      <div><h2>Materinya sudah kebaca? Saatnya latihan.</h2><p>Buat akun gratis supaya jawaban dan progres per bab tersimpan.</p></div>
      <a class="btn white" href="<?= h(cu('daftar')) ?>">Daftar gratis <?= icon('arrow') ?></a>
    </div>
  </div>
</section>
<?php endif; ?>
