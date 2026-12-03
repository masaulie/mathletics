<?php
$title = $p['nama'];
$lab = ['selesai' => 'Terkumpul', 'mengerjakan' => 'Mengerjakan', 'menunggu' => 'Menunggu kiriman', 'habis' => 'Waktu habis (yang dinilai simpanan terakhir)'];
?>
<?= ui_head(h($p['nama']), [['Ujian KKA', 'admin/kka'], ['Kelas ' . $p['kelas'], 'admin/kka?kelas=' . $p['kelas']]]) ?>
<p class="meta"><span>Kelas <?= h($p['kelas']) ?>, absen <?= (int)($p['absen'] ?? 0) ?></span><span>Mulai <?= date('H.i.s', $p['mulai']) ?></span><span>Batas <?= date('H.i.s', kka_akhir($p, $set)) ?></span><span>Simpanan terakhir <?= date('H.i.s', $p['simpan']) ?></span><span><?= $lab[$st] ?><?= $p['selesai'] ? ' ' . date('H.i.s', $p['selesai']) . ', bukti ' . h($p['bukti']) : '' ?></span></p>
<div class="stack">
  <div class="stats">
    <div class="stat"><div class="si"><?= icon('star') ?></div><div><b><?= h(str_replace('.', ',', (string)$n['nilai'])) ?></b><span>nilai<?= $st === 'selesai' ? '' : ' sementara' ?></span></div></div>
    <div class="stat"><div class="si"><?= icon('check') ?></div><div><b><?= $n['benar'] ?></b><span>butir benar</span></div></div>
    <div class="stat"><div class="si"><?= icon('list') ?></div><div><b><?= $n['isi'] ?>/40</b><span>terjawab</span></div></div>
  </div>
  <div class="box row">
    <?php foreach ([['lepas', 'Buka kunci perangkat', 'ghost', 'Izinkan siswa ini masuk dari perangkat lain?', true], ['waktu', 'Tambah waktu 10 menit', 'ghost', 'Tambah waktu 10 menit untuk siswa ini?', !$p['selesai']], ['lanjut', 'Batalkan pengumpulan', 'ghost', 'Batalkan pengumpulan supaya siswa bisa melanjutkan?', (bool)$p['selesai']], ['hapus', 'Reset peserta ini', 'danger', 'Reset data peserta ini? Siswa harus mulai dari awal.', true]] as [$ak, $l, $c, $q, $ada]): if (!$ada) continue; ?>
    <form method="post" action="<?= h(url('admin/kka/peserta/' . $p['id'])) ?>" data-confirm="<?= h($q) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="<?= $ak ?>"><button class="btn sm <?= $c ?>" type="submit"><?= $l ?></button></form>
    <?php endforeach; ?>
  </div>
  <div class="box"><div class="scroll"><table class="tbl"><thead><tr><th>No</th><th>Butir</th><th>Jawaban siswa</th><th>Kunci</th><th>Poin</th></tr></thead><tbody>
  <?php foreach ($soal as $s): $x = $p['j'][(string)$s['no']] ?? null; $b = $n['per'][$s['no']]; ?>
    <tr><td class="num"><?= (int)$s['no'] ?></td>
    <td style="font-size:.85rem"><?= h(mb_strimwidth($s['tipe'] === 'pg' ? $s['tanya'] : $s['judul'] . ': ' . $s['tanya'], 0, 70, '...')) ?></td>
    <td style="font-size:.85rem"><?= $x === null ? '<span class="mute">kosong</span>' : '<code>' . h(kka_ringkas($s, $x)) . '</code>' ?></td>
    <td style="font-size:.85rem"><code><?= h(kka_ringkas_kunci($s)) ?></code></td>
    <td><span class="badge <?= $b ? 'hijau' : ($x === null ? '' : 'merah') ?>"><?= $b ?></span></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></div>
</div>
