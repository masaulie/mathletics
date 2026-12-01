<?php $title = 'Soal ASAS'; ?>
<div class="row" style="justify-content:space-between"><h1>Soal ASAS IPS 7</h1><a class="btn" href="<?= h(url('admin/asas/soal/baru')) ?>">Soal baru</a></div>
<div class="box">
  <?php foreach ($soal as $i => $s): ?>
    <a class="item" href="<?= h(url('admin/asas/soal/' . $s['id'])) ?>"><span class="n"><?= $i + 1 ?></span><span class="t"><b style="font-weight:600"><?= h(mb_strimwidth($s['teks'], 0, 150, '...')) ?></b><small>kunci <?= h(implode(', ', str_split($s['kunci']))) ?><?= $s['tipe'] === 'pgk' ? ' · <span class="badge merah">kompleks</span>' : '' ?><?= $s['gambar'] ? ' · <span class="badge hijau">bergambar</span>' : '' ?><?= $s['hint'] === '' ? ' · <span class="badge kuning">tanpa hint</span>' : '' ?></small></span><?= icon('arrow') ?></a>
  <?php endforeach; ?>
</div>
