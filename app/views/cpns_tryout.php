<?php
$title = 'Tryout SKD CPNS Online dengan Simulasi CAT';
$desc = 'Tryout SKD CPNS 2026 gratis dengan simulasi CAT: 110 soal TWK, TIU, TKP dalam 100 menit, nilai per subtes langsung keluar, lengkap pembahasan.';
$u = me();
$label = ['SKD' => 'SKD lengkap', 'TWK' => 'Mini TWK', 'TIU' => 'Mini TIU', 'TKP' => 'Mini TKP'];
?>
<section class="pagehead">
  <div class="wrap">
    <nav class="crumbs" aria-label="Lokasi"><a href="<?= h(cu('')) ?>">CPNS</a><span>/</span><b>Tryout</b></nav>
    <h1>Tryout SKD dengan simulasi CAT</h1>
    <p class="lead mute">Kerjakan seperti hari H: waktu berjalan, tidak bisa dijeda, nilai keluar begitu selesai. Satu tryout yang dibahas tuntas lebih berharga dari tiga yang cuma dilihat nilainya.</p>
    <div class="tips-row">
      <span><?= icon('clock') ?>Siapkan waktu tanpa gangguan</span>
      <span><?= icon('shield') ?>Jawaban tersimpan otomatis</span>
      <span><?= icon('test') ?>Pembahasan semua soal setelah selesai</span>
    </div>
  </div>
</section>

<section class="sec" style="padding-top:1rem">
  <div class="wrap">
    <div class="tolist">
      <?php foreach ($rows as $t): $r = $riwayat[(int)$t['id']] ?? null; $kunci = (int)$t['premium'] && !cpns_boleh_tryout($t, $u); ?>
      <article class="tocard<?= $t['jenis'] === 'SKD' ? ' skd' : '' ?><?= $kunci ? ' terkunci' : '' ?>">
        <div class="to-top">
          <span class="to-jenis"><?= h($label[$t['jenis']] ?? $t['jenis']) ?></span>
          <?php if ((int)$t['premium']): ?><span class="badge kuning"><?= icon('star') ?> Premium</span><?php else: ?><span class="badge hijau">Gratis</span><?php endif; ?>
        </div>
        <h3><?= h($t['judul']) ?></h3>
        <p class="mute"><?= h($t['deskripsi']) ?></p>
        <div class="meta"><span><?= icon('list') ?><?= (int)$t['jml'] ?> soal</span><span><?= icon('clock') ?><?= (int)$t['durasi'] ?> menit</span><?php if ($r): ?><span class="ok"><?= icon('star') ?>Terbaik <?= (int)$r['terbaik'] ?></span><?php endif; ?></div>
        <div class="to-aksi">
          <?php if (!$u): ?>
            <a class="btn block" href="<?= h(cu('masuk')) ?>">Masuk untuk mulai</a>
          <?php elseif ($kunci): ?>
            <a class="btn ghost block" href="<?= h(cu('premium')) ?>"><?= icon('lock') ?> Buka dengan Premium</a>
          <?php elseif (isset($jalan[(int)$t['id']])): ?>
            <a class="btn dark block" href="<?= h(cu('ujian/' . $jalan[(int)$t['id']])) ?>">Lanjutkan yang tadi <?= icon('arrow') ?></a>
          <?php else: ?>
            <form method="post" action="<?= h(cu('tryout/' . $t['slug'] . '/mulai')) ?>" data-confirm="Mulai <?= h($t['judul']) ?>? Waktu <?= (int)$t['durasi'] ?> menit langsung berjalan dan tidak bisa dijeda."><?= csrf_field() ?><button class="btn block" type="submit"><?= $r ? 'Kerjakan lagi' : 'Mulai tryout' ?> <?= icon('arrow') ?></button></form>
          <?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php if (!$rows): ?><div class="box"><p class="mute" style="margin:0">Paket tryout sedang disiapkan.</p></div><?php endif; ?>

    <?php if ($u && !$premium): ?>
    <div class="ctaband" style="margin-top:2rem">
      <div><h2>Mau jam terbang lebih banyak?</h2><p>Premium membuka semua tryout SKD lengkap. Aktivasinya cukup lewat WhatsApp.</p></div>
      <a class="btn white" href="<?= h(cu('premium')) ?>">Lihat Premium <?= icon('arrow') ?></a>
    </div>
    <?php endif; ?>
  </div>
</section>
