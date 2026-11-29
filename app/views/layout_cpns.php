<?php
$title = $title ?? '';
$pakaiAnalitik = true;
$noindex = $noindex ?? (http_response_code() !== 200);
require __DIR__ . '/_head.php';
$wa = setting('wa');
$nama = setting('nama_usaha', 'Mathletics');
$waTeks = 'Halo, saya mau tanya soal persiapan CPNS di Mathletics.';
$badgeCpns = '<span class="cpns-badge"><img src="' . h(asset('img/korpri.webp')) . '" alt="" width="29" height="26"><i></i><span>CPNS</span></span>';
?>
<body class="pub cpns">
<?php require __DIR__ . '/_bg.php'; ?>
<header class="liquid">
  <div class="in">
    <a class="brand brand-cpns" href="<?= h(url('')) ?>" aria-label="<?= h($nama) ?> CPNS"><span>Math<b>letics</b></span><?= $badgeCpns ?></a>
    <nav class="nav" aria-label="Menu utama">
      <a class="pillbtn opt" href="#materi">Materi SKD</a>
      <a class="pillbtn opt" href="#kalkulator">Hitung nilai</a>
      <a class="pillbtn opt" href="#program">Program</a>
      <a class="pillbtn solid" href="#daftar">Daftar tunggu</a>
    </nav>
  </div>
</header>
<?= $content ?>
<footer class="foot">
  <div class="wrap">
    <div class="foot-grid">
      <div>
        <a class="brand brand-cpns" href="<?= h(url('')) ?>"><span>Math<b>letics</b></span><?= $badgeCpns ?></a>
        <p class="mute foot-about">Persiapan SKD CPNS online dari tim Mathletics: materi TWK, TIU, dan TKP, latihan dengan simulasi CAT, dan pembahasan yang bisa diikuti.</p>
      </div>
      <nav aria-label="Tautan situs">
        <b>Jelajahi</b>
        <a href="#materi">Materi dan ambang batas SKD</a>
        <a href="#kalkulator">Kalkulator nilai SKD</a>
        <a href="#alur">Alur seleksi CPNS</a>
        <a href="<?= h(main_url('')) ?>">Kelas untuk siswa SD sampai SMA</a>
      </nav>
      <nav aria-label="Informasi">
        <b>Informasi</b>
        <a href="https://sscasn.bkn.go.id" rel="noopener" target="_blank">Portal resmi SSCASN BKN</a>
        <a href="<?= h(main_url('privasi')) ?>">Kebijakan privasi</a>
        <a href="<?= h(main_url('syarat')) ?>">Syarat dan ketentuan</a>
        <?php if ($wa): ?><a href="<?= h(wa_link($wa, $waTeks)) ?>" rel="noopener">WhatsApp <?= h($wa) ?></a><?php endif; ?>
      </nav>
    </div>
    <p class="foot-note">Mathletics adalah lembaga bimbingan belajar swasta. Kami tidak berafiliasi dengan BKN, KemenPANRB, atau instansi pemerintah mana pun, dan tidak menjual jaminan kelulusan. Informasi resmi seleksi CPNS hanya dari sscasn.bkn.go.id dan kanal resmi instansi. Lambang KORPRI di situs ini hanya penanda tema persiapan CPNS, bukan tanda kerja sama atau dukungan resmi.</p>
    <div class="foot-copy">&copy; <?= date('Y') ?> <?= h($nama) ?>. Semua hak dilindungi.</div>
  </div>
</footer>
<?php if ($wa): ?>
<a class="wafab" href="<?= h(wa_link($wa, $waTeks)) ?>" rel="noopener" aria-label="Chat WhatsApp"><?= icon('chat') ?><span>Tanya via WhatsApp</span></a>
<?php endif; ?>
</body>
</html>
