<?php $title = 'Tes'; ?>
<?= ui_head('Tes Bimbel', [], ui_btn(url('admin/tes/baru'), 'Tes baru', 'plus', ''), 'Tes diagnostik gratis tampil di situs publik. Try-out tampil untuk pemegang paket yang dipilih.') ?>
<div class="box flush">
  <?php if ($rows): ?>
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Tes</th><th>Untuk</th><th class="r">Soal</th><th>Durasi</th><th>Status</th><th class="r">Dikerjakan</th><th class="r">Rata-rata</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $t): ?>
      <tr>
        <td data-l="Tes"><a href="<?= h(url('admin/tes/' . $t['id'])) ?>"><?= h($t['judul']) ?></a><small><?= $t['tipe'] === 'diagnostik' ? 'Diagnostik' : 'Try-out' ?></small></td>
        <td data-l="Untuk"><?= (int)$t['publik'] ? '<span class="badge biru">Publik, gratis</span>' : ($t['paket_nama'] ? '<a href="' . h(url('admin/paket/' . $t['paket_id'] . '?tab=tes')) . '" style="font-weight:500">' . h($t['paket_nama']) . '</a>' : '<span class="mute">Semua siswa</span>') ?></td>
        <td data-l="Soal" class="r num"><?= (int)$t['jumlah'] ?: '<span class="badge merah">0</span>' ?></td>
        <td data-l="Durasi"><?= (int)$t['durasi'] ?> menit</td>
        <td data-l="Status"><?= $t['status'] === 'aktif' ? '<span class="badge hijau">Aktif</span>' : '<span class="badge">Draft</span>' ?></td>
        <td data-l="Dikerjakan" class="r"><a href="<?= h(url('admin/tes/' . $t['id'] . '/hasil')) ?>"><?= (int)$t['selesai'] ?>&times;</a></td>
        <td data-l="Rata-rata" class="r num"><?= $t['rata'] !== null ? (int)round((float)$t['rata']) : '–' ?></td>
        <td class="w r"><?= ui_btn(url('admin/tes/' . $t['id'] . '/hasil'), 'Hasil', 'chart', 'flat') ?><?= ui_btn(url('admin/tes/' . $t['id']), 'Ubah', 'edit', 'ghost') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?><?= ui_empty('clipboard', 'Belum ada tes', 'Buat tes dari soal di bank soal.', ui_btn(url('admin/tes/baru'), 'Tes baru', 'plus', '')) ?><?php endif; ?>
</div>
