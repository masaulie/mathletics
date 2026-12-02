<?php
$title = 'Pembayaran';
$tab = ['menunggu_konfirmasi' => 'Perlu dikonfirmasi', 'menunggu_bayar' => 'Belum bayar', 'lunas' => 'Lunas', 'ditolak' => 'Ditolak', 'semua' => 'Semua'];
$tabs = [];
foreach ($tab as $k => $l) $tabs[$k] = [$l, url('admin/pendaftaran?' . http_build_query(array_filter(['status' => $k, 'q' => $cari]))), $k === 'semua' ? array_sum($jml) : ($jml[$k] ?? 0)];
?>
<?= ui_head('Pembayaran', [], ui_btn(url('admin/pendaftaran.csv?' . http_build_query(['status' => $st, 'q' => $cari])), 'Unduh CSV', 'download'), 'Pendaftaran paket Bimbel. Konfirmasi bukti bayar untuk membuat akun siswa dan membuka akses paket.') ?>
<?= ui_tabs($tabs, $st) ?>
<form method="get" class="toolbar">
  <input type="hidden" name="status" value="<?= h($st) ?>">
  <div class="sbox"><?= ico('search') ?><input type="search" name="q" value="<?= h($cari) ?>" placeholder="Cari nama anak, orang tua, atau nomor"></div>
  <button class="btn ghost sm" type="submit">Cari</button>
  <?php if ($cari !== ''): ?><a class="btn flat sm" href="<?= h(url('admin/pendaftaran?status=' . $st)) ?>"><?= ico('x') ?>Hapus pencarian</a><?php endif; ?>
</form>
<div class="box flush">
  <?php if ($pg['rows']): ?>
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Anak</th><th>Orang tua</th><th>Paket</th><th>Status</th><th>Diperbarui</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pg['rows'] as $r): ?>
      <tr>
        <td data-l="Anak"><a href="<?= h(url('admin/pendaftaran/' . $r['id'])) ?>"><?= h($r['nama_anak']) ?></a><small>#<?= (int)$r['id'] ?><?= $r['kelas'] !== '' ? ' &middot; kelas ' . h($r['kelas']) : '' ?></small></td>
        <td data-l="Orang tua"><?= h($r['nama_ortu']) ?><small><a href="<?= h(wa_link($r['hp'])) ?>" target="_blank" rel="noopener" style="font-weight:500;color:var(--mu)"><?= h($r['hp']) ?></a></small></td>
        <td data-l="Paket"><?= h($r['paket_nama']) ?></td>
        <td data-l="Status"><?= badge($r['status']) ?></td>
        <td data-l="Diperbarui"><?= h(tgl($r['diperbarui'], true)) ?></td>
        <td class="w r"><?php if ($r['user_id']): ?><?= ui_btn(url('admin/orang/' . $r['user_id']), 'Akun', 'user', 'flat') ?><?php endif; ?><?= ui_btn(url('admin/pendaftaran/' . $r['id']), $r['status'] === 'menunggu_konfirmasi' ? 'Periksa' : 'Buka', '', $r['status'] === 'menunggu_konfirmasi' ? '' : 'ghost') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?>
    <?= ui_empty('wallet', $cari !== '' ? 'Tidak ada yang cocok' : 'Kosong', $st === 'menunggu_konfirmasi' ? 'Tidak ada bukti bayar yang perlu dikonfirmasi.' : 'Belum ada pendaftaran di kategori ini.') ?>
  <?php endif; ?>
</div>
<?= pager_html($pg) ?>
