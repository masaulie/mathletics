<?php
$title = $title ?? '';
$pakaiAnalitik = true;
$cp = current_path();
$noindex = $noindex ?? (http_response_code() !== 200 || preg_match('#^/(daftar|ujian|akun|masuk)(/|$)#', $cp) === 1);
require __DIR__ . '/_head.php';
$wa = setting('wa');
$u = me();
$nama = setting('nama_usaha', 'Mathletics');
?>
<body class="pub"<?= $cp === '/' ? ' data-auto-pilih' : '' ?>>
<?php require __DIR__ . '/_bg.php'; ?>
<header class="liquid">
  <div class="in">
    <a class="brand" href="<?= h(url('')) ?>" aria-label="<?= h($nama) ?>"><span>Math<b>letics</b></span></a>
    <nav class="nav" aria-label="Menu utama">
      <div class="nav-grup">
        <a class="nav-a" href="<?= h(url('') . '#program') ?>" data-spy="program">Program</a>
        <a class="nav-a" href="<?= h(url('') . '#daftar') ?>" data-spy="daftar">Cara daftar</a>
        <a class="nav-a" href="<?= h(url('') . '#kontak') ?>" data-spy="kontak">Hubungi admin</a>
      </div>
      <a class="pillbtn cpnsbtn" href="<?= h(cpns_url()) ?>"><img class="korpri-ic" src="<?= h(asset('img/korpri.webp')) ?>" alt="" width="29" height="26"><span>CPNS</span></a>
      <?php if ($u): ?><a class="pillbtn solid" href="<?= h(url(home_for($u))) ?>">Buka akun</a><?php else: ?><a class="pillbtn solid" href="<?= h(url('masuk')) ?>"><?= icon('out') ?><span>Masuk</span></a><?php endif; ?>
      <button type="button" class="nav-menu" aria-expanded="false" aria-controls="navPanel" aria-label="Buka menu"><i></i><i></i><i></i></button>
    </nav>
  </div>
  <div class="nav-panel" id="navPanel" hidden>
    <a href="<?= h(url('') . '#program') ?>"><b>Program</b><small>SD, SMP, SMA, dan CPNS</small></a>
    <a href="<?= h(url('') . '#daftar') ?>"><b>Cara daftar</b><small>Isi formulir, bayar, terima akun</small></a>
    <a href="<?= h(url('') . '#kontak') ?>"><b>Hubungi admin</b><small>Tanya langsung via WhatsApp</small></a>
    <a href="<?= h(url('') . '#sosmed') ?>"><b>Media sosial</b><small>Ikuti @mathletics.id</small></a>
  </div>
</header>
<?php $fl = flash_html(flashes()); if ($fl !== '') echo '<div class="wrap flashwrap">' . $fl . '</div>'; ?>
<?= $content ?>
<footer class="foot">
  <div class="wrap">
    <div class="foot-grid">
      <div>
        <a class="brand" href="<?= h(url('')) ?>"><span>Math<b>letics</b></span></a>
        <p class="mute foot-about">Bimbingan Matematika online untuk SD, SMP, SMA, dan persiapan CPNS. Kelas kecil, tes diagnostik, dan materi yang bisa dibuka kapan saja.</p>
      </div>
      <nav aria-label="Tautan situs">
        <b>Jelajahi</b>
        <a href="<?= h(url('') . '#program') ?>">Semua program</a>
        <a href="<?= h(url('tka-smp')) ?>">Kelas TKA SMP</a>
        <a href="<?= h(url('paket')) ?>">Paket dan harga</a>
        <a href="<?= h(url('tes')) ?>">Tes diagnostik gratis</a>
        <a href="<?= h(url('masuk')) ?>">Masuk akun</a>
        <a href="<?= h(cpns_url()) ?>">Persiapan SKD CPNS</a>
        <button type="button" class="linkbtn" data-jenjang="awal">Pilih jenjang lain</button>
      </nav>
      <nav aria-label="Informasi">
        <b>Informasi</b>
        <a href="<?= h(url('privasi')) ?>">Kebijakan privasi</a>
        <a href="<?= h(url('syarat')) ?>">Syarat dan ketentuan</a>
        <?php if ($wa): ?><a href="<?= h(wa_link($wa, 'Halo, saya mau tanya soal kelas Mathletics.')) ?>" rel="noopener">WhatsApp <?= h($wa) ?></a><?php endif; ?>
      </nav>
    </div>
    <div class="foot-copy">&copy; <?= date('Y') ?> <?= h($nama) ?>. Semua hak dilindungi.</div>
  </div>
</footer>
<?php if ($wa): ?>
<a class="wafab" href="<?= h(wa_link($wa, 'Halo, saya mau tanya soal kelas Mathletics.')) ?>" rel="noopener" aria-label="Chat WhatsApp"><?= wa_ikon() ?><span>Tanya via WhatsApp</span></a>
<?php endif; ?>
<?php require __DIR__ . '/_popup.php'; ?>
</body>
</html>
