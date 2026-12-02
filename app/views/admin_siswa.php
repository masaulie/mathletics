<?php
$title = 'Pengguna · Siswa';
$st = qs('status');
?>
<?= ui_head('Pengguna', [], ui_btn(url('admin/siswa.csv?' . http_build_query(array_filter(['q' => $cari, 'paket' => $paket ?: null, 'status' => $st]))), 'Unduh CSV', 'download'), 'Akun siswa Bimbel dibuat otomatis saat pembayaran dikonfirmasi. Klik nama untuk melihat profil lengkap.') ?>
<?= pengguna_tabs('siswa') ?>
<form method="get" class="toolbar">
  <div class="sbox"><?= ico('search') ?><input type="search" name="q" value="<?= h($cari) ?>" placeholder="Cari nama atau nomor HP"></div>
  <select name="paket" data-autosubmit><option value="">Semua paket</option><?php foreach ($pakets as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $paket === (int)$p['id'] ? 'selected' : '' ?>><?= h($p['nama']) ?></option><?php endforeach; ?></select>
  <select name="status" data-autosubmit><?php foreach (['' => 'Semua status', 'aktif' => 'Aktif', 'pasif' => 'Tidak masuk 3 hari', 'nonaktif' => 'Nonaktif'] as $k => $l): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <button class="btn ghost sm" type="submit">Terapkan</button>
</form>
<div class="box flush">
  <?php if ($pg['rows']): ?>
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Nama</th><th>Nomor HP</th><th class="c">Paket</th><th>Status</th><th>Terakhir masuk</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pg['rows'] as $u): $pasif = !$u['terakhir_masuk'] || $u['terakhir_masuk'] < date('Y-m-d H:i:s', time() - 3 * 86400); ?>
      <tr>
        <td data-l="Nama"><a href="<?= h(url('admin/orang/' . $u['id'])) ?>"><?= h($u['nama']) ?></a><small>sejak <?= h(tgl($u['dibuat'])) ?></small></td>
        <td data-l="Nomor HP"><a href="<?= h(wa_link((string)$u['hp'])) ?>" target="_blank" rel="noopener" style="font-weight:500"><?= h($u['hp']) ?></a></td>
        <td data-l="Paket" class="c num"><?= (int)$u['jml_paket'] ?></td>
        <td data-l="Status"><?= (int)$u['aktif'] ? ($pasif ? '<span class="badge kuning">Pasif</span>' : '<span class="badge hijau">Aktif</span>') : '<span class="badge">Nonaktif</span>' ?></td>
        <td data-l="Terakhir masuk"><?= h($u['terakhir_masuk'] ? tgl($u['terakhir_masuk'], true) : 'belum pernah') ?></td>
        <td class="w r"><?= ui_btn(url('admin/orang/' . $u['id']), 'Profil', '', 'ghost') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?>
    <?= ui_empty('users', $cari !== '' || $paket || $st !== '' ? 'Tidak ada siswa yang cocok' : 'Belum ada siswa', 'Akun siswa dibuat otomatis saat kamu mengonfirmasi pembayaran.') ?>
  <?php endif; ?>
</div>
<?= pager_html($pg) ?>
