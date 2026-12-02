<?php $title = 'Soal ASAS'; ?>
<?= ui_head('Ujian ASAS IPS 7', [], ui_btn(url('admin/asas/soal/baru'), 'Soal baru', 'plus', ''), 'Perubahan soal langsung diterbitkan ke halaman ujian.') ?>
<?= ui_tabs(['pantau' => ['Pantau peserta', url('admin/asas'), null], 'soal' => ['Soal', url('admin/asas/soal'), count($soal)]], 'soal') ?>
<div class="box">
  <?php foreach ($soal as $i => $s): ?>
    <a class="item" href="<?= h(url('admin/asas/soal/' . $s['id'])) ?>"><span class="n"><?= $i + 1 ?></span><span class="t"><b style="font-weight:600"><?= h(mb_strimwidth($s['teks'], 0, 150, '...')) ?></b><small>kunci <?= h(implode(', ', str_split($s['kunci']))) ?><?= $s['tipe'] === 'pgk' ? ' · <span class="badge merah">kompleks</span>' : '' ?><?= $s['gambar'] ? ' · <span class="badge hijau">bergambar</span>' : '' ?><?= $s['hint'] === '' ? ' · <span class="badge kuning">tanpa hint</span>' : '' ?></small></span><?= ico('right') ?></a>
  <?php endforeach; ?>
</div>
