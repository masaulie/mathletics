<?php
$title = $title ?? '';
$pakaiAnalitik = true;
$rp = route_path();
$noindex = $noindex ?? (http_response_code() !== 200 || preg_match('#^/cpns/(dashboard|latihan|ujian|hasil|akun|masuk)(/|$)#', $rp) === 1);
require __DIR__ . '/_head.php';
$wa = setting('wa');
$nama = setting('nama_usaha', 'Mathletics');
$waTeks = 'Halo, saya mau tanya soal persiapan CPNS di Mathletics.';
$u = me();
$badgeCpns = '<span class="cpns-badge"><img src="' . h(asset('img/korpri.webp')) . '" alt="" width="29" height="26"><i></i><span>CPNS</span></span>';
$on = function (string $p) use ($rp): string {
    $x = '/cpns' . ($p === '' ? '' : '/' . $p);
    return ($p === '' ? $rp === '/cpns' : ($rp === $x || str_starts_with($rp, $x . '/'))) ? ' aria-current="page"' : '';
};
$belajar = $u && preg_match('#^/cpns/(dashboard|latihan|hasil|akun)(/|$)#', $rp) === 1;
?>
<?php $fokus = !empty($fokus); ?>
<body class="pub cpns<?= $u ? ' login' : '' ?><?= $fokus ? ' fokus' : '' ?>"<?= $u ? ' data-detak="' . h(cu('detak')) . '"' : '' ?>>
<?php require __DIR__ . '/_bg.php'; ?>
<?php if (!$fokus): ?>
<header class="liquid">
  <div class="in">
    <a class="brand brand-cpns" href="<?= h(cu('')) ?>" aria-label="<?= h($nama) ?> CPNS"><span>Math<b>letics</b></span><?= $badgeCpns ?></a>
    <nav class="nav" aria-label="Menu utama">
      <a class="pillbtn opt ln" href="<?= h(cu('materi')) ?>"<?= $on('materi') ?>>Materi</a>
      <a class="pillbtn opt ln" href="<?= h(cu('tryout')) ?>"<?= $on('tryout') ?>>Tryout</a>
      <a class="pillbtn opt ln" href="<?= h(cu('panduan')) ?>"<?= $on('panduan') ?>>Panduan CPNS</a>
      <?php if ($u): ?>
        <a class="pillbtn solid" href="<?= h(cu('dashboard')) ?>"><?= icon('grid') ?>&nbsp;Dasbor</a>
      <?php else: ?>
        <a class="pillbtn opt2" href="<?= h(cu('masuk')) ?>"<?= $on('masuk') ?>>Masuk</a>
        <a class="pillbtn solid" href="<?= h(cu('daftar')) ?>">Daftar gratis</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php if ($belajar): ?>
<nav class="subnav" aria-label="Menu belajar">
  <div class="wrap">
    <a href="<?= h(cu('dashboard')) ?>"<?= $on('dashboard') ?>><?= icon('grid') ?>Dasbor</a>
    <a href="<?= h(cu('materi')) ?>"<?= $on('materi') ?>><?= icon('book') ?>Materi &amp; latihan</a>
    <a href="<?= h(cu('tryout')) ?>"<?= $on('tryout') ?>><?= icon('test') ?>Tryout CAT</a>
    <a href="<?= h(cu('akun')) ?>"<?= $on('akun') ?>><?= icon('user') ?>Akun</a>
    <form method="post" action="<?= h(cu('keluar')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('out') ?>Keluar</button></form>
  </div>
</nav>
<?php endif; ?>
<?php endif; ?>
<main id="isi">
<?php $fl = flash_html(flashes()); if ($fl !== '') echo '<div class="wrap flashwrap">' . $fl . '</div>'; ?>
<?= $content ?>
</main>
<?php if (!$fokus): ?>
<footer class="foot">
  <div class="wrap">
    <div class="foot-grid">
      <div>
        <a class="brand brand-cpns" href="<?= h(cu('')) ?>"><span>Math<b>letics</b></span><?= $badgeCpns ?></a>
        <p class="mute foot-about">Tempat belajar SKD CPNS yang rapi: materi TWK, TIU, dan TKP lengkap, ratusan soal berpembahasan, dan tryout dengan simulasi CAT. Bisa dibuka dari HP kapan saja.</p>
      </div>
      <nav aria-label="Tautan belajar">
        <b>Belajar</b>
        <a href="<?= h(cu('materi')) ?>">Peta materi SKD</a>
        <a href="<?= h(cu('tryout')) ?>">Tryout SKD CAT</a>
        <a href="<?= h(cu('panduan')) ?>">Panduan lengkap CPNS</a>
        <a href="<?= h(cu('premium')) ?>">Akses Premium</a>
      </nav>
      <nav aria-label="Informasi">
        <b>Informasi</b>
        <a href="https://sscasn.bkn.go.id" rel="noopener" target="_blank">Portal resmi SSCASN BKN</a>
        <a href="<?= h(main_url('')) ?>">Kelas Matematika SD sampai SMA</a>
        <a href="<?= h(main_url('privasi')) ?>">Kebijakan privasi</a>
        <a href="<?= h(main_url('syarat')) ?>">Syarat dan ketentuan</a>
        <?php if ($wa): ?><a href="<?= h(wa_link($wa, $waTeks)) ?>" rel="noopener">WhatsApp <?= h($wa) ?></a><?php endif; ?>
      </nav>
    </div>
    <p class="foot-note">Mathletics adalah lembaga bimbingan belajar swasta. Kami tidak berafiliasi dengan BKN, KemenPANRB, atau instansi pemerintah mana pun, dan tidak menjual jaminan kelulusan. Informasi resmi seleksi CPNS hanya dari sscasn.bkn.go.id dan kanal resmi instansi. Lambang KORPRI di situs ini hanya penanda tema persiapan CPNS, bukan tanda kerja sama atau dukungan resmi.</p>
    <div class="foot-copy">&copy; <?= date('Y') ?> <?= h($nama) ?>. Semua hak dilindungi.</div>
  </div>
</footer>
<?php if ($u): ?>
<nav class="bnav cpns-bnav" aria-label="Menu belajar">
  <a href="<?= h(cu('dashboard')) ?>"<?= $on('dashboard') ?>><?= icon('grid') ?>Dasbor</a>
  <a href="<?= h(cu('materi')) ?>"<?= $on('materi') ?>><?= icon('book') ?>Materi</a>
  <a href="<?= h(cu('tryout')) ?>"<?= $on('tryout') ?>><?= icon('test') ?>Tryout</a>
  <a href="<?= h(cu('panduan')) ?>"<?= $on('panduan') ?>><?= icon('list') ?>Panduan</a>
  <a href="<?= h(cu('akun')) ?>"<?= $on('akun') ?>><?= icon('user') ?>Akun</a>
</nav>
<?php elseif ($wa): ?>
<a class="wafab" href="<?= h(wa_link($wa, $waTeks)) ?>" rel="noopener" aria-label="Chat WhatsApp"><?= wa_ikon() ?><span>Tanya via WhatsApp</span></a>
<?php endif; ?>
<?php endif; ?>
<script defer src="<?= h(asset('js/cpns.js')) ?>"></script>
</body>
</html>
