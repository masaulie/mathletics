<?php $title = 'Log aktivitas'; ?>
<h1>Log aktivitas</h1>
<p class="mute">Catatan setiap perubahan yang dilakukan admin: konfirmasi bayar, reset password, Premium, impor soal, pengaturan, dan lainnya.</p>
<form method="get" class="row" style="margin-bottom:16px">
  <select name="aksi" style="max-width:260px"><option value="">Semua aksi</option><?php foreach ($daftarAksi as $a): ?><option value="<?= h($a) ?>" <?= $aksi === $a ? 'selected' : '' ?>><?= h($a) ?></option><?php endforeach; ?></select>
  <input type="search" name="q" value="<?= h($cari) ?>" placeholder="Cari objek (nama, #ID)" style="max-width:260px">
  <button class="btn ghost" type="submit">Saring</button>
</form>
<div class="box scroll">
<table class="tbl res">
  <thead><tr><th>Waktu</th><th>Oleh</th><th>Aksi</th><th>Objek</th></tr></thead>
  <tbody>
  <?php foreach ($pg['rows'] as $r): ?>
    <tr><td data-l="Waktu"><?= h(tgl($r['waktu'], true)) ?></td><td data-l="Oleh"><?= h($r['oleh'] ?? '-') ?></td><td data-l="Aksi"><a href="<?= h(url('admin/audit?aksi=' . rawurlencode($r['aksi']))) ?>"><code><?= h($r['aksi']) ?></code></a></td><td data-l="Objek"><?= h($r['objek']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (!$pg['rows']): ?><p class="mute">Belum ada catatan.</p><?php endif; ?>
</div>
<?= pager_html($pg) ?>
