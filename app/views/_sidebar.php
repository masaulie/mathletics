<?php
/** @var string $panel @var string $variant; $grup = [[judul, [[path, label, ikon, badge?], ...]], ...] atau $menu untuk satu grup */
$cp = current_path();
$grup = $grup ?? [['Menu utama', $menu]];
// profil terpadu tetap menyorot menu asal akunnya
if (str_starts_with($cp, '/admin/orang/')) $cp = (($o = one('SELECT peran FROM users WHERE id=?', [(int)substr($cp, 13)])) && $o['peran'] === 'peserta') ? '/admin/cpns/peserta' : '/admin/siswa';
$u = me();
$ini = strtoupper(mb_substr(trim($u['nama'] ?? 'M'), 0, 1));
$aktif = function (string $p) use ($cp): bool {
    return in_array($p, ['/admin', '/belajar', '/admin/cpns', '/admin/asas'], true) ? $cp === $p : str_starts_with($cp, $p);
};
?>
<aside class="sidebar <?= h($variant) ?><?= $variant === 'admin' ? ' drawer' : '' ?>" id="sidebar">
  <div class="sb-top">
    <div class="sb-head">
      <div class="sb-badge">M</div>
      <div class="sb-logo"><span class="logo">Math<b>letics</b></span><small><?= h($panel) ?></small></div>
      <button type="button" class="sb-toggle" id="sbToggle" aria-label="Ciutkan atau lebarkan menu"><?= icon('chev') ?></button>
    </div>
    <?php foreach ($grup as [$mJudul, $mIsi]): ?>
    <div class="sb-label"><?= h($mJudul) ?></div>
    <nav class="sb-nav" aria-label="<?= h($mJudul) ?>">
      <?php foreach ($mIsi as $it): [$p, $l, $i] = $it; $n = (int)($it[3] ?? 0); ?>
        <a class="navi" href="<?= h(url($p)) ?>" title="<?= h($l) ?>"<?= $aktif($p) ? ' aria-current="page"' : '' ?>><span class="iw"><?= icon($i) ?></span><span class="tx"><?= h($l) ?></span><?php if ($n > 0): ?><span class="cnt" aria-label="<?= $n ?> menunggu"><?= $n > 99 ? '99+' : $n ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <?php endforeach; ?>
    <div class="sb-label">Akun</div>
    <div class="sb-nav">
      <a class="navi" href="<?= h(url('akun')) ?>" title="Akun"<?= $cp === '/akun' ? ' aria-current="page"' : '' ?>><span class="iw"><?= icon('lock') ?></span><span class="tx">Akun dan password</span></a>
      <a class="navi" href="<?= h(url('')) ?>" title="Ke beranda"><span class="iw"><?= icon('home') ?></span><span class="tx">Ke beranda</span></a>
      <form method="post" action="<?= h(url('keluar')) ?>"><?= csrf_field() ?><button class="navi" type="submit" title="Keluar"><span class="iw"><?= icon('out') ?></span><span class="tx">Keluar</span></button></form>
    </div>
  </div>
  <div class="sb-foot">
    <div class="usercard"><div class="avatar"><?= h($ini) ?></div><div><b><?= h($u['nama'] ?? '') ?></b><small><?= $variant === 'admin' ? 'Administrator' : 'Siswa' ?></small></div></div>
  </div>
</aside>
