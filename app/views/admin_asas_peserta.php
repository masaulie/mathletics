<?php
$title = $p['nama'];
$ids = array_column($soal, 'id');
$puNama = ['lima' => '50 : 50', 'tanya' => 'Tanya Pak Aul', 'salah' => 'Temukan jawaban salah'];
?>
<a href="<?= h(url('admin/asas?kelas=' . $p['kelas'])) ?>" class="mute" style="text-decoration:none">&larr; Peserta <?= h($p['kelas']) ?></a>
<h1 style="margin-top:12px"><?= h($p['nama']) ?></h1>
<p class="meta"><span><?= h($p['kelas']) ?> absen <?= (int)$p['absen'] ?></span><span>Mulai <?= date('H.i.s', $p['mulai']) ?></span><span>Simpanan terakhir <?= date('H.i.s', $p['simpan']) ?></span><span><?= $p['selesai'] ? 'Terkirim ' . date('H.i.s', $p['selesai']) . ', bukti ' . h($p['bukti']) : 'Belum terkirim' ?></span></p>
<div class="stack">
  <div class="stats">
    <div class="stat"><div class="si"><?= icon('star') ?></div><div><b><?= h((string)$n['nilai']) ?></b><span>nilai<?= $st === 'selesai' ? '' : ' sementara' ?></span></div></div>
    <div class="stat"><div class="si"><?= icon('check') ?></div><div><b><?= $n['benar'] ?></b><span>benar penuh</span></div></div>
    <div class="stat"><div class="si"><?= icon('list') ?></div><div><b><?= $n['isi'] ?>/<?= count($soal) ?></b><span>terjawab</span></div></div>
    <div class="stat"><div class="si"><?= icon('grid') ?></div><div><b><?= count($p['pu']) ?>/3</b><span><?php $u = []; foreach ($p['pu'] as $k => $x) $u[] = $puNama[$k] . ' no ' . ((int)array_search($x['s'], $ids, true) + 1); echo h(implode(', ', $u) ?: 'power-up dipakai'); ?></span></div></div>
  </div>
  <div class="box row">
    <?php foreach ([['lepas', 'Buka kunci perangkat', 'ghost', 'Izinkan siswa ini masuk dari perangkat lain?', true], ['lanjut', 'Batalkan kiriman', 'ghost', 'Batalkan kiriman supaya siswa bisa melanjutkan?', (bool)$p['selesai']], ['hapus', 'Reset peserta ini', 'danger', 'Reset data peserta ini? Siswa harus mulai dari awal.', true]] as [$ak, $l, $c, $q, $ada]): if (!$ada) continue; ?>
    <form method="post" action="<?= h(url('admin/asas/peserta/' . $p['id'])) ?>" data-confirm="<?= h($q) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="<?= $ak ?>"><button class="btn sm <?= $c ?>" type="submit"><?= $l ?></button></form>
    <?php endforeach; ?>
  </div>
  <div class="box"><div class="scroll"><table class="tbl"><thead><tr><th>No</th><th>Soal</th><th>Jawab</th><th>Kunci</th><th>Poin</th></tr></thead><tbody>
  <?php foreach ($soal as $i => $s): $x = $n['per'][$s['id']]; ?>
    <tr><td><?= $i + 1 ?></td><td><?= h(mb_strimwidth($s['teks'], 0, 90, '...')) ?></td><td class="num"><?= h($p['j'][$s['id']] ?? '-') ?><?= in_array($s['id'], $p['r'], true) ? ' <span class="badge kuning">ragu</span>' : '' ?></td><td class="num"><?= h($s['kunci']) ?></td><td><span class="badge <?= $x >= 1 ? 'hijau' : ($x > 0 ? 'kuning' : 'merah') ?>"><?= round($x, 2) ?></span></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></div>
</div>
