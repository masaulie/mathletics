<?php
$title = 'Premium CPNS: Semua Tryout SKD Lengkap';
$desc = 'Akses Premium Mathletics CPNS membuka semua tryout SKD lengkap 110 soal dengan simulasi CAT dan rapor per bab.';
$u = me();
[$harga, $normal, $diskon] = cpns_harga('tryout');
$durasi = setting('cpns_durasi');
?>
<section class="pagehead">
  <div class="wrap">
    <nav class="crumbs" aria-label="Lokasi"><a href="<?= h(cu('')) ?>">CPNS</a><span>/</span><b>Premium</b></nav>
    <h1>Premium: jam terbang tryout lebih banyak.</h1>
    <p class="lead mute">Materi dan latihan tetap gratis selamanya. Premium menambah <?= (int)$jmlPremium ?> paket tryout SKD lengkap untuk kamu yang ingin terbiasa dengan tekanan 100 menit sebelum hari H.</p>
  </div>
</section>
<section class="sec" style="padding-top:1rem">
  <div class="wrap">
    <div class="plan">
      <article class="plan-card unggul">
        <span class="plan-nama">Premium CPNS</span>
        <?php if ($normal): ?><span class="pk-coret"><s><?= h($normal) ?></s><?php if ($diskon): ?><em>-<?= (int)$diskon ?>%</em><?php endif; ?></span><?php endif; ?>
        <b class="plan-harga"><?= h($harga) ?></b>
        <?php if ($durasi): ?><p>Aktif <?= h($durasi) ?></p><?php endif; ?>
        <ul class="bullets">
          <li>Semua tryout SKD lengkap 110 soal</li>
          <li>Simulasi CAT dengan panel nomor dan ragu-ragu</li>
          <li>Rapor per subtes dan per bab tiap tryout</li>
          <li>Pembahasan semua soal setelah selesai</li>
          <li>Tetap dapat semua fitur gratis</li>
        </ul>
        <?php if ($sampai): ?>
          <p class="badge hijau" style="font-size:.8rem">Premium kamu aktif sampai <?= h(tgl($sampai)) ?></p>
          <a class="btn white block" href="<?= h(cu('tryout')) ?>">Buka tryout</a>
        <?php elseif (!$u): ?>
          <a class="btn white block" href="<?= h(cu('daftar')) ?>">Buat akun dulu (gratis)</a>
        <?php elseif ($wa): ?>
          <a class="btn white block" href="<?= h($wa) ?>" rel="noopener">Aktifkan lewat WhatsApp</a>
        <?php else: ?>
          <p>Hubungi admin Mathletics untuk aktivasi.</p>
        <?php endif; ?>
      </article>
      <div class="box">
        <h3>Cara aktivasi</h3>
        <ol class="steps-mini">
          <li><b>Buat akun gratis</b><span>Supaya admin tahu akun mana yang diaktifkan.</span></li>
          <li><b>Chat admin lewat WhatsApp</b><span>Tombol di samping sudah berisi nama dan nomor akunmu.</span></li>
          <li><b>Bayar sesuai petunjuk admin</b><span>Transfer atau QRIS, lalu kirim bukti di chat.</span></li>
          <li><b>Premium aktif</b><span>Biasanya di hari yang sama. Tryout Premium langsung terbuka.</span></li>
        </ol>
        <p class="hint">Belum yakin? Kerjakan dulu tryout gratis. Kalau gaya soalnya cocok, baru upgrade.</p>
      </div>
    </div>
  </div>
</section>
