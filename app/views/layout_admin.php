<?php
$title = $title ?? '';
$noindex = true;
$adminUi = true;
require __DIR__ . '/_head.php';
$me = me();
$cp = current_path();
$aktifMenu = admin_menu_aktif($cp);
$ini = strtoupper(mb_substr(trim($me['nama'] ?? 'A'), 0, 1));
$grupKey = fn(string $j) => $j === '' ? 'utama' : strtolower((string)preg_replace('/[^a-z0-9]+/i', '-', $j));
?>
<body class="adm">
<?php require __DIR__ . '/_bg.php'; ?>
<div class="adm-shell">
  <aside class="adm-side" id="admSide" aria-label="Menu admin">
    <div class="adm-brand">
      <a href="<?= h(url('admin')) ?>" class="adm-logo"><span class="adm-mark">M</span><span class="adm-name">Math<b>letics</b></span></a>
      <button type="button" class="ib adm-min" id="admMin" title="Ciutkan menu" aria-label="Ciutkan menu"><?= ico('panel') ?></button>
    </div>
    <nav class="adm-nav">
      <?php foreach (admin_menu() as [$judul, $items]): $k = $grupKey($judul); $punya = in_array($aktifMenu, array_column($items, 0), true); ?>
      <div class="adm-grp<?= $punya ? ' has' : '' ?>" data-g="<?= h($k) ?>">
        <?php if ($judul !== ''): ?><button type="button" class="adm-gh" aria-expanded="true"><span><?= h($judul) ?></span><?= ico('down') ?></button><?php endif; ?>
        <div class="adm-gl">
          <?php foreach ($items as [$p, $l, $i, $n]): ?>
          <a class="adm-link" href="<?= h(url($p)) ?>" title="<?= h($l) ?>"<?= $aktifMenu === $p ? ' aria-current="page"' : '' ?>><?= ico($i) ?><span class="tx"><?= h($l) ?></span><?php if ($n > 0): ?><span class="cnt"><?= $n > 99 ? '99+' : (int)$n ?></span><?php endif; ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </nav>
    <div class="adm-foot">
      <a class="adm-me" href="<?= h(url('akun')) ?>" title="Akun dan password"><span class="av"><?= h($ini) ?></span><span class="tx"><b><?= h($me['nama'] ?? '') ?></b><small><?= h($me['email'] ?? 'Administrator') ?></small></span></a>
      <form method="post" action="<?= h(url('keluar')) ?>"><?= csrf_field() ?><button type="submit" class="ib" title="Keluar" aria-label="Keluar"><?= ico('logout') ?></button></form>
    </div>
  </aside>
  <div class="adm-scrim" id="admScrim"></div>
  <div class="adm-main">
    <header class="adm-top">
      <button type="button" class="ib adm-burger" id="admBurger" aria-label="Buka menu"><?= ico('menu') ?></button>
      <form class="adm-search" method="get" action="<?= h(url('admin/cari')) ?>" role="search">
        <?= ico('search') ?>
        <input type="search" name="q" id="admQ" value="<?= h($cp === '/admin/cari' ? qs('q') : '') ?>" placeholder="Cari nama, nomor HP, email, #ID pendaftaran" aria-label="Cari di semua data" autocomplete="off">
        <kbd>/</kbd>
      </form>
      <div class="adm-top-r">
        <?php if (!empty($_SESSION['pratinjau'])): ?><span class="badge kuning">Pratinjau aktif</span><?php endif; ?>
        <a class="btn ghost sm hide-m" href="<?= h(url('admin/pratinjau')) ?>"><?= ico('eye') ?>Pratinjau</a>
        <a class="ib" href="<?= h(url('')) ?>" target="_blank" rel="noopener" title="Buka situs" aria-label="Buka situs"><?= ico('external') ?></a>
      </div>
    </header>
    <main class="adm-content">
      <?php foreach (flashes() as [$t, $m]): ?>
        <div class="note <?= h($t) ?>" role="<?= $t === 'error' ? 'alert' : 'status' ?>"><?= ico($t === 'error' ? 'alert' : ($t === 'info' ? 'info' : 'ok')) ?><span><?= h($m) ?></span><button type="button" class="ib" data-tutup aria-label="Tutup"><?= ico('x') ?></button></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
</body>
</html>
