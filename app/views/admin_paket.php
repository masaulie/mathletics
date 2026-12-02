<?php $title = 'Paket & kelas'; $tipe = ['kelas' => 'Kelas', 'tes' => 'Tes & try-out', 'mandiri' => 'Belajar mandiri']; ?>
<?= ui_head('Paket &amp; kelas', [], ui_btn(url('admin/paket/baru'), 'Paket baru', 'plus', ''), 'Setiap paket punya pertemuan, materi, tes, dan siswanya sendiri. Klik paket untuk mengelola isinya.') ?>
<div class="box flush">
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Paket</th><th>Harga</th><th>Kursi</th><th>Siswa</th><th>Isi</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $p): $pc = $p['kuota'] ? min(100, (int)round($p['terpakai'] / max(1, (int)$p['kuota']) * 100)) : 0; ?>
      <tr>
        <td data-l="Paket"><a href="<?= h(url('admin/paket/' . $p['id'])) ?>"><?= h($p['nama']) ?></a><small><?= h($tipe[$p['tipe']] ?? $p['tipe']) ?> &middot; <?= h($p['jenjang']) ?></small></td>
        <td data-l="Harga" class="num"><?= h(rupiah($p['harga'])) ?><?php if ($p['harga_normal']): ?><small style="text-decoration:line-through"><?= h(rupiah($p['harga_normal'])) ?></small><?php endif; ?></td>
        <td data-l="Kursi" style="min-width:120px"><?php if ($p['kuota'] === null): ?><span class="mute">tanpa batas</span><?php else: ?><span class="num"><?= (int)$p['terpakai'] ?>/<?= (int)$p['kuota'] ?></span><div class="bar <?= $pc >= 100 ? '' : ($pc >= 80 ? 'wr' : 'ok') ?>" style="margin-top:5px"><i style="width:<?= $pc ?>%"></i></div><?php endif; ?></td>
        <td data-l="Siswa"><a href="<?= h(url('admin/paket/' . $p['id'] . '?tab=siswa')) ?>"><?= (int)$p['pemegang'] ?> siswa</a></td>
        <td data-l="Isi"><a href="<?= h(url('admin/paket/' . $p['id'] . '?tab=materi')) ?>" style="font-weight:500"><?= (int)$p['jml_pertemuan'] ?> pertemuan</a> &middot; <a href="<?= h(url('admin/paket/' . $p['id'] . '?tab=tes')) ?>" style="font-weight:500"><?= (int)$p['jml_tes'] ?> tes</a></td>
        <td data-l="Status"><?= $p['status'] === 'aktif' ? '<span class="badge hijau">Dijual</span>' : '<span class="badge">Draft</span>' ?></td>
        <td class="w r"><?= ui_btn(url('admin/paket/' . $p['id']), 'Kelola', '', 'ghost') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if (!$rows): ?><?= ui_empty('layers', 'Belum ada paket', '', ui_btn(url('admin/paket/baru'), 'Buat paket', 'plus', '')) ?><?php endif; ?>
</div>
