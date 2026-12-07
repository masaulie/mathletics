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

<?php foreach (CPNS_URUT as $k): $js = $jalur['sub'][$k]; if (!$js['unit']) continue; ?>
<section class="sec subtes-sec" id="<?= strtolower($k) ?>">
  <div class="wrap">
    <header class="subtes-head">
      <span class="skd-kode"><?= h($k) ?></span>
      <div>
        <h2><?= h(CPNS_NAMA[$k]) ?></h2>
        <p class="mute"><?= h($info[$k]) ?> <b><?= CPNS_JUMLAH[$k] ?> soal di SKD, ambang batas <?= CPNS_AMBANG[$k] ?>.</b></p>
      </div>
    </header>
    <div class="mu-grid">
      <?php foreach ($js['unit'] as $un): ?>
      <article class="mu w-<?= h($un['warna']) ?>">
        <header class="mu-h">
          <small><?= h($k) ?> &middot; Unit <?= $un['no'] ?></small>
          <h3><?= h($un['judul']) ?></h3>
          <?php if ($u): ?><span class="mu-p"><i style="width:<?= $un['total'] ? round($un['selesai'] / $un['total'] * 100) : 0 ?>%"></i></span><small class="mu-pt"><?= $un['selesai'] ?>/<?= $un['total'] ?> langkah tuntas</small><?php else: ?><small class="mu-pt"><?= count($un['babs']) ?> bab &middot; <?= $un['total'] ?> langkah</small><?php endif; ?>
        </header>
        <ol class="mu-bab">
          <?php foreach ($un['babs'] as $b): $no++; $ls = $jalur['bab'][(int)$b['id']] ?? []; $n = $jml[(int)$b['id']] ?? 0; $done = count(array_filter($ls, fn($l) => $l['selesai'])); $tuntas = $ls && $done === count($ls); ?>
          <li class="<?= $tuntas ? 'tuntas' : ($done ? 'jalan' : '') ?>">
            <a class="mu-no" href="<?= h(cu('materi/' . $b['slug'])) ?>" aria-hidden="true" tabindex="-1"><?= $tuntas ? icon('check') : str_pad((string)$no, 2, '0', STR_PAD_LEFT) ?></a>
            <div class="mu-t">
              <h4><a href="<?= h(cu('materi/' . $b['slug'])) ?>"><?= h($b['judul']) ?></a></h4>
              <p><?= h($b['ringkas']) ?></p>
              <div class="mu-langkah" aria-label="Langkah bab">
                <?php foreach ($ls as $l): ?><a class="<?= $l['selesai'] ? 'ok' : '' ?> j-<?= $l['jenis'] ?>" href="<?= h($l['url']) ?>" title="<?= h($l['judul']) ?>"><?= $l['jenis'] === 'baca' ? 'Baca' : 'L' . $l['set'] ?></a><?php endforeach; ?>
                <span class="mu-n"><?= $n ?> soal</span>
              </div>
            </div>
          </li>
          <?php endforeach; ?>
        </ol>
      </article>
      <?php endforeach; ?>
    </div>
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
