<?php $title = 'Materi CPNS'; ?>
<div class="row" style="justify-content:space-between"><h1>Materi CPNS</h1><a class="btn" href="<?= h(url('admin/cpns/bab/baru')) ?>">Bab baru</a></div>
<?= flash_html($err) ?>
<div class="box scroll">
<table class="tbl res">
  <thead><tr><th>Subtes</th><th>Bab</th><th>Kelompok</th><th>Soal</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($babs as $b): ?>
    <tr><td data-l="Subtes"><?= h($b['subtes']) ?></td><td data-l="Bab"><b><?= h($b['judul']) ?></b><br><small class="mute"><?= h($b['slug']) ?></small></td><td data-l="Kelompok"><?= h($b['kelompok']) ?></td>
    <td data-l="Soal"><a href="<?= h(url('admin/cpns/soal?bab=' . $b['id'])) ?>"><?= (int)($jml[(int)$b['id']] ?? 0) ?> soal</a></td>
    <td data-l="Status"><?= (int)$b['aktif'] ? '<span class="badge hijau">Tampil</span>' : '<span class="badge">Disembunyikan</span>' ?></td>
    <td data-l=""><a class="btn sm ghost" href="<?= h(url('admin/cpns/bab/' . $b['id'])) ?>">Ubah</a></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
