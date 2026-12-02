<?php $title = 'Siswa'; ?>
<div class="row" style="justify-content:space-between"><h1>Siswa</h1><a class="btn ghost sm" href="<?= h(url('admin/siswa.csv?' . http_build_query(array_filter(['q' => $cari, 'paket' => $paket ?: null])))) ?>">Unduh CSV</a></div>
<form method="get" class="row" style="margin-bottom:16px">
  <input type="search" name="q" value="<?= h($cari) ?>" placeholder="Cari nama atau nomor" style="max-width:320px">
  <select name="paket" style="max-width:260px"><option value="">Semua paket</option><?php foreach ($pakets as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $paket === (int)$p['id'] ? 'selected' : '' ?>><?= h($p['nama']) ?></option><?php endforeach; ?></select>
  <button class="btn dark" type="submit">Saring</button>
</form>
<div class="box scroll">
<table class="tbl res">
  <thead><tr><th>Nama</th><th>Nomor HP</th><th>Paket</th><th>Status</th><th>Terakhir masuk</th></tr></thead>
  <tbody>
  <?php foreach ($pg['rows'] as $u): ?>
    <tr>
      <td data-l="Nama"><a href="<?= h(url('admin/orang/' . $u['id'])) ?>"><?= h($u['nama']) ?></a></td>
      <td data-l="Nomor HP"><a href="<?= h(wa_link((string)$u['hp'])) ?>" target="_blank" rel="noopener"><?= h($u['hp']) ?></a></td>
      <td data-l="Paket" class="num"><?= (int)$u['jml_paket'] ?></td>
      <td data-l="Status"><?= (int)$u['aktif'] ? '<span class="badge hijau">Aktif</span>' : '<span class="badge">Nonaktif</span>' ?></td>
      <td data-l="Terakhir masuk"><?= h($u['terakhir_masuk'] ? tgl($u['terakhir_masuk'], true) : 'belum pernah') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (!$pg['rows']): ?><p class="mute"><?= $cari !== '' || $paket ? 'Tidak ada siswa yang cocok.' : 'Belum ada siswa. Akun dibuat otomatis saat kamu mengonfirmasi pembayaran.' ?></p><?php endif; ?>
</div>
<?= pager_html($pg) ?>
