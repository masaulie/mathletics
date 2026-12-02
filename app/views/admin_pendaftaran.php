<?php $title = 'Pembayaran'; $tab = ['menunggu_konfirmasi' => 'Menunggu konfirmasi', 'menunggu_bayar' => 'Belum bayar', 'lunas' => 'Lunas', 'ditolak' => 'Ditolak', 'semua' => 'Semua']; ?>
<div class="row" style="justify-content:space-between"><h1>Pembayaran</h1><a class="btn ghost sm" href="<?= h(url('admin/pendaftaran.csv?' . http_build_query(['status' => $st, 'q' => $cari]))) ?>">Unduh CSV</a></div>
<div class="tabs"><?php foreach ($tab as $k => $l): $n = $k === 'semua' ? array_sum($jml) : ($jml[$k] ?? 0); ?><a href="<?= h(url('admin/pendaftaran?' . http_build_query(array_filter(['status' => $k, 'q' => $cari])))) ?>"<?= $st === $k ? ' aria-current="page"' : '' ?>><?= h($l) ?> (<?= $n ?>)</a><?php endforeach; ?></div>
<form method="get" class="row" style="margin-bottom:16px"><input type="hidden" name="status" value="<?= h($st) ?>"><input type="search" name="q" value="<?= h($cari) ?>" placeholder="Cari nama anak, orang tua, atau nomor" style="max-width:320px"><button class="btn ghost" type="submit">Cari</button></form>
<div class="box scroll">
<table class="tbl res">
  <thead><tr><th>Anak</th><th>Orang tua</th><th>Paket</th><th>Status</th><th>Terakhir</th></tr></thead>
  <tbody>
  <?php foreach ($pg['rows'] as $r): ?>
    <tr>
      <td data-l="Anak"><a href="<?= h(url('admin/pendaftaran/' . $r['id'])) ?>"><?= h($r['nama_anak']) ?></a> <span class="mute">#<?= (int)$r['id'] ?></span></td>
      <td data-l="Orang tua"><?= h($r['nama_ortu']) ?><br><a class="mute" href="<?= h(wa_link($r['hp'])) ?>" target="_blank" rel="noopener"><?= h($r['hp']) ?></a></td>
      <td data-l="Paket"><?= h($r['paket_nama']) ?></td>
      <td data-l="Status"><?= badge($r['status']) ?><?php if ($r['user_id']): ?> <a href="<?= h(url('admin/orang/' . $r['user_id'])) ?>" class="hint">akun</a><?php endif; ?></td>
      <td data-l="Terakhir"><?= h(tgl($r['diperbarui'], true)) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (!$pg['rows']): ?><p class="mute">Tidak ada data.</p><?php endif; ?>
</div>
<?= pager_html($pg) ?>
