<?php $title = 'Tryout CPNS'; ?>
<div class="row" style="justify-content:space-between"><h1>Tryout CPNS</h1><a class="btn" href="<?= h(url('admin/cpns/tryout/baru')) ?>">Tryout baru</a></div>
<?= flash_html($err) ?>
<div class="box scroll">
<table class="tbl res">
  <thead><tr><th>Tryout</th><th>Jenis</th><th>Soal</th><th>Durasi</th><th>Akses</th><th>Dikerjakan</th><th>Rata-rata</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $t): ?>
    <tr><td data-l="Tryout"><b><?= h($t['judul']) ?></b><?= $t['status'] === 'draft' ? ' <span class="badge">draft</span>' : '' ?></td><td data-l="Jenis"><?= h($t['jenis']) ?></td><td data-l="Soal"><?= (int)$t['jml'] ?></td><td data-l="Durasi"><?= (int)$t['durasi'] ?> mnt</td>
    <td data-l="Akses"><?= (int)$t['premium'] ? '<span class="badge kuning">Premium</span>' : '<span class="badge hijau">Gratis</span>' ?></td><td data-l="Dikerjakan"><?= (int)$t['dikerjakan'] ?>&times;</td><td data-l="Rata-rata"><?= $t['rata'] !== null ? (int)round((float)$t['rata']) : '-' ?></td>
    <td data-l=""><a class="btn sm ghost" href="<?= h(url('admin/cpns/tryout/' . $t['id'])) ?>">Kelola</a></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
