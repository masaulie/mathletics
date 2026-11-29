<?php
$title = 'Tes Diagnostik Matematika Gratis';
$desc = 'Tes diagnostik Matematika gratis tanpa akun. Hasilnya langsung menunjukkan topik yang sudah kuat dan yang perlu dilatih.';
$ada = $diag && $diag['jumlah'] > 0;
?>
<section class="authpage">
  <div class="wrap auth-grid">
    <div class="auth-card">
      <span class="eyebrow">Gratis, tanpa akun</span>
      <h1>Tes diagnostik Matematika</h1>
      <?php if ($ada): ?>
        <p class="mute"><span class="num"><?= (int)$diag['jumlah'] ?></span> soal &middot; <span class="num"><?= (int)$diag['durasi'] ?></span> menit. Kerjakan sendiri tanpa dibantu, supaya hasilnya benar-benar menggambarkan kemampuan anak.</p>
        <?= flash_html($err) ?>
        <form method="post" action="<?= h(url('tes/mulai')) ?>" novalidate>
          <?= csrf_field() ?>
          <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
          <div class="field"><label for="nama">Nama anak</label><input type="text" id="nama" name="nama" value="<?= h($old['nama']) ?>" autocomplete="off" required></div>
          <div class="field"><label for="hp">Nomor WhatsApp orang tua</label><input type="tel" id="hp" name="hp" value="<?= h($old['hp']) ?>" inputmode="tel" placeholder="08xxxxxxxxxx" required><div class="hint">Untuk menyimpan hasil dan menghubungi bila kamu ingin konsultasi. Tidak kami sebar.</div></div>
          <button class="btn block" type="submit">Mulai tes sekarang <?= icon('arrow') ?></button>
        </form>
        <p class="hint" style="margin-top:14px">Jawaban tersimpan otomatis. Kalau sinyal putus, buka lagi tautan tes yang sama.</p>
      <?php else: ?>
        <p class="mute">Tes diagnostik sedang disiapkan. Coba lagi sebentar lagi, atau tanya kami lewat WhatsApp.</p>
      <?php endif; ?>
    </div>
    <div class="auth-art">
      <h2>Yang kamu dapat setelah tes:</h2>
      <ul class="ticks light">
        <li><?= icon('grid') ?><span>Nilai per topik: mana yang kuat, mana yang perlu dilatih</span></li>
        <li><?= icon('book') ?><span>Pembahasan setiap soal</span></li>
        <li><?= icon('check') ?><span>Saran paket yang paling sesuai, tanpa paksaan</span></li>
      </ul>
    </div>
  </div>
</section>
