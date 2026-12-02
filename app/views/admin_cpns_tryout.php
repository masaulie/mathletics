<?php $title = 'Tryout CPNS'; ?>
<?= ui_head('Tryout CPNS', [], ui_btn(url('admin/cpns/tryout/baru'), 'Tryout baru', 'plus', ''), 'Tryout baru langsung diisi soal acak dari bank soal. Susunan bisa diatur ulang kapan saja.') ?>
<div class="box flush">
  <?php if ($rows): ?>
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Tryout</th><th>Jenis</th><th class="r">Soal</th><th>Durasi</th><th>Akses</th><th class="r">Dikerjakan</th><th class="r">Rata-rata</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $t): $std = $t['jenis'] === 'SKD' ? array_sum(CPNS_JUMLAH) : (CPNS_JUMLAH[$t['jenis']] ?? 0); ?>
      <tr><td data-l="Tryout"><a href="<?= h(url('admin/cpns/tryout/' . $t['id'])) ?>"><?= h($t['judul']) ?></a><?= $t['status'] === 'draft' ? ' <span class="badge">Draft</span>' : '' ?><small><?= h($t['deskripsi'] ?: $t['slug']) ?></small></td>
      <td data-l="Jenis"><span class="badge polos"><?= h($t['jenis']) ?></span></td>
      <td data-l="Soal" class="r num"><?= (int)$t['jml'] ?><?= (int)$t['jml'] < $std ? ' <span class="badge kuning" title="Standar ' . $std . ' soal">kurang</span>' : '' ?></td>
      <td data-l="Durasi"><?= (int)$t['durasi'] ?> menit</td>
      <td data-l="Akses"><?= (int)$t['premium'] ? '<span class="badge kuning">Premium</span>' : '<span class="badge hijau">Gratis</span>' ?></td>
      <td data-l="Dikerjakan" class="r num"><?= (int)$t['dikerjakan'] ?></td>
      <td data-l="Rata-rata" class="r num"><?= $t['rata'] !== null ? (int)round((float)$t['rata']) : '–' ?></td>
      <td class="w r"><?= ui_btn(url('admin/cpns/tryout/' . $t['id']), 'Kelola', 'edit', 'ghost') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?><?= ui_empty('timer', 'Belum ada tryout', '', ui_btn(url('admin/cpns/tryout/baru'), 'Tryout baru', 'plus', '')) ?><?php endif; ?>
</div>
