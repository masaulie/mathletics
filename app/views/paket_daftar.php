<?php
$title = 'Paket Kelas Matematika TKA SMP';
$desc = 'Pilih paket kelas Matematika online Mathletics: kelas kecil, materi yang bisa dibuka ulang, dan tes diagnostik di awal.';
?>
<section class="pagehead">
  <div class="wrap">
    <nav class="crumbs" aria-label="Lokasi"><a href="<?= h(url('')) ?>">Beranda</a><span>/</span><b>Paket</b></nav>
    <h1>Pilih paket belajar.</h1>
    <p class="lead mute">Semua paket berjalan online, jadi anak bisa ikut dari mana saja. Kuota kelas sengaja dibatasi supaya setiap anak kebagian perhatian.</p>
    <div class="tips-row">
      <span><?= icon('users') ?>Kelas kecil</span>
      <span><?= icon('book') ?>Materi bisa diulang dari akun siswa</span>
      <span><?= icon('shield') ?>Pembayaran dikonfirmasi admin</span>
    </div>
  </div>
</section>
<section class="sec" style="padding-top:1rem">
  <div class="wrap">
  <?php if ($paket): ?>
    <div class="paketlist">
      <?php foreach ($paket as $i => $p): $sisa = kuota_sisa($p); ?>
        <article class="paketcard">
          <?php if ($i === 0): ?><span class="ribbon">Paling diminati</span><?php endif; ?>
          <div class="pc-head"><h3><?= h($p['nama']) ?></h3><p class="mute"><?= h($p['ringkas']) ?></p></div>
          <div><span class="harga"><?= h(rupiah($p['harga'])) ?></span><?php if ($p['harga_normal']): ?><span class="normal"><?= h(rupiah($p['harga_normal'])) ?></span><?php endif; ?></div>
          <div class="meta">
            <?php if ($p['jadwal']): ?><span><?= icon('clock') ?><?= h($p['jadwal']) ?></span><?php endif; ?>
            <?php if ($sisa !== null): ?><span><?= icon('users') ?>Sisa <?= (int)$sisa ?> kursi</span><?php endif; ?>
          </div>
          <a class="btn <?= $sisa === 0 ? 'ghost' : '' ?>" href="<?= h(url('paket/' . $p['slug'])) ?>"><?= $sisa === 0 ? 'Kuota penuh, lihat detail' : 'Lihat detail dan daftar' ?> <?= icon('arrow') ?></a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="box"><p class="mute" style="margin:0">Paket baru sedang disiapkan. Sambil menunggu, coba tes diagnostik gratisnya dulu.</p></div>
  <?php endif; ?>
  <?php if ($diag && $diag['jumlah'] > 0): ?>
    <div class="ctaband" style="margin-top:2rem">
      <div><h2>Belum yakin paket mana yang pas?</h2><p>Tes diagnostik gratis <?= (int)$diag['durasi'] ?> menit menunjukkan topik yang perlu dilatih. Hasilnya bisa jadi bahan pertimbangan.</p></div>
      <a class="btn white" href="<?= h(url('tes')) ?>">Coba tes gratis <?= icon('arrow') ?></a>
    </div>
  <?php endif; ?>
  </div>
</section>
