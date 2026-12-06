<?php
/** Bagian "Hubungi admin" dan "Ikuti kami". Butuh $waTeks (pesan pembuka WhatsApp). */
$waNo = setting('wa');
$waTampil = $waNo !== '' ? '+' . preg_replace('/^(\d{2})(\d{3})(\d{4})(\d+)$/', '$1 $2-$3-$4', $waNo) : '';
$sosmed = sosmed_list();
?>
<section class="sec" id="kontak">
  <div class="wrap">
    <div class="kt">
      <div class="kt-admin">
        <p class="kicker kicker-w">Hubungi admin</p>
        <h2>Ada yang mau ditanyakan dulu? Langsung chat admin.</h2>
        <p>Soal jadwal kelas, pilihan paket, cara bayar, atau akun yang belum masuk. Ceritakan saja kebutuhanmu, admin bantu sampai jelas.</p>
        <?php if ($waNo !== ''): ?>
          <a class="kt-wa" href="<?= h(wa_link($waNo, $waTeks)) ?>" rel="noopener">
            <span class="kt-wa-ic"><?= icon('chat') ?></span>
            <span><b>Chat admin via WhatsApp</b><small><?= h($waTampil) ?></small></span>
            <?= icon('arrow') ?>
          </a>
        <?php else: ?>
          <p class="kt-catatan">Nomor admin sedang diperbarui. Sementara itu, kirim pesan lewat media sosial kami.</p>
        <?php endif; ?>
      </div>
      <?php if ($sosmed): ?>
      <div class="kt-sosmed" id="sosmed">
        <p class="kicker">Ikuti kami</p>
        <h2>Tips dan latihan singkat tiap minggu.</h2>
        <p class="mute">Pembahasan soal, trik berhitung, dan info pendaftaran terbaru dibagikan lebih dulu di media sosial Mathletics.</p>
        <ul class="sm-list">
          <?php foreach ($sosmed as $s): ?>
          <li><a class="sm-<?= h($s['kode']) ?>" href="<?= h($s['url']) ?>" rel="noopener" target="_blank"><?= sosmed_ikon($s['kode']) ?><span><b><?= h($s['nama']) ?></b><small><?= h($s['akun']) ?></small></span><?= icon('arrow') ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
