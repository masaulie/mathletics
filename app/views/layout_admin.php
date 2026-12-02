<?php
$title = $title ?? '';
$noindex = true;
require __DIR__ . '/_head.php';
$variant = 'admin';
$panel = 'Panel admin';
$grup = admin_menu();
?>
<body class="shell-b">
<?php require __DIR__ . '/_bg.php'; ?>
<div class="scrim" id="scrim"></div>
<div class="shell">
  <?php require __DIR__ . '/_sidebar.php'; ?>
  <div class="main">
    <?php require __DIR__ . '/_topbar.php'; ?>
    <main class="content">
      <?= flash_html(flashes()) ?>
      <?= $content ?>
    </main>
  </div>
</div>
</body>
</html>
