<section class="wrap narrow" style="padding:56px 20px">
  <h1 style="font-size:28px"><?= h($judul) ?></h1>
  <p class="mute"><?= h($isi) ?></p>
  <?php if (str_starts_with(current_path(), '/admin')): ?><a class="btn ghost" href="<?= h(url('admin')) ?>">Kembali ke ringkasan</a><?php else: ?><a class="btn ghost" href="<?= h(url('')) ?>">Ke beranda</a><?php endif; ?>
</section>
