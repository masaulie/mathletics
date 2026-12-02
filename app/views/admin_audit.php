<?php $title = 'Log aktivitas'; ?>
<?= ui_head('Log aktivitas', [], '', 'Catatan setiap perubahan oleh admin: konfirmasi bayar, reset password, Premium, impor soal, pengaturan, pratinjau, dan lainnya.') ?>
<form method="get" class="toolbar">
  <select name="aksi" data-autosubmit><option value="">Semua aksi</option><?php foreach ($daftarAksi as $a): ?><option value="<?= h($a) ?>" <?= $aksi === $a ? 'selected' : '' ?>><?= h(str_replace('_', ' ', $a)) ?></option><?php endforeach; ?></select>
  <div class="sbox"><?= ico('search') ?><input type="search" name="q" value="<?= h($cari) ?>" placeholder="Cari objek (nama, #ID)"></div>
  <button class="btn ghost sm" type="submit">Saring</button>
</form>
<div class="box flush">
  <?php if ($pg['rows']): ?>
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Waktu</th><th>Admin</th><th>Aksi</th><th>Objek</th></tr></thead>
    <tbody>
    <?php foreach ($pg['rows'] as $r): ?>
      <tr><td data-l="Waktu" class="w"><?= h(tgl($r['waktu'], true)) ?></td><td data-l="Admin"><?= h($r['oleh'] ?? '–') ?></td><td data-l="Aksi"><a href="<?= h(url('admin/audit?aksi=' . rawurlencode($r['aksi']))) ?>" class="badge polos" style="font-weight:600"><?= h(str_replace('_', ' ', $r['aksi'])) ?></a></td><td data-l="Objek"><?= h($r['objek']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?><?= ui_empty('history', 'Belum ada catatan') ?><?php endif; ?>
</div>
<?= pager_html($pg) ?>
