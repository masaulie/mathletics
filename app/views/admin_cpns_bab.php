<?php $title = 'Materi CPNS'; ?>
<?= ui_head('Materi CPNS', [], ui_btn(url('admin/cpns/bab/baru' . ($sub ? '?subtes=' . $sub : '')), 'Bab baru', 'plus', ''), 'Setiap bab punya halaman materi dan soal latihan. Bab yang disembunyikan tidak tampil di situs.') ?>
<?= ui_tabs(['' => ['Semua', url('admin/cpns/bab'), null], 'TWK' => ['TWK', url('admin/cpns/bab?subtes=TWK'), null], 'TIU' => ['TIU', url('admin/cpns/bab?subtes=TIU'), null], 'TKP' => ['TKP', url('admin/cpns/bab?subtes=TKP'), null]], $sub) ?>
<div class="box flush">
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Bab</th><th>Subtes</th><th>Materi</th><th class="r">Soal aktif</th><th class="r">Contoh</th><th class="r">Dijawab</th><th>Tampil</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($babs as $b): $n = (int)($jml[(int)$b['id']] ?? 0); $panjang = mb_strlen(strip_tags((string)$b['materi'])); ?>
      <tr><td data-l="Bab"><a href="<?= h(url('admin/cpns/bab/' . $b['id'])) ?>"><?= h($b['judul']) ?></a><small><?= h($b['kelompok'] ?: $b['slug']) ?></small></td>
      <td data-l="Subtes"><span class="badge polos"><?= h($b['subtes']) ?></span></td>
      <td data-l="Materi"><?= $panjang ? '<span class="mute">' . number_format($panjang / 1000, 1, ',', '') . ' rb huruf</span>' : '<span class="badge kuning">kosong</span>' ?></td>
      <td data-l="Soal aktif" class="r"><a href="<?= h(url('admin/cpns/soal?bab=' . $b['id'])) ?>"><?= $n ?></a><?= $n < 5 ? ' <span class="badge kuning">sedikit</span>' : '' ?></td>
      <td data-l="Contoh" class="r num"><?= (int)($contoh[(int)$b['id']] ?? 0) ?></td>
      <td data-l="Dijawab" class="r num"><?= (int)($latih[(int)$b['id']] ?? 0) ?></td>
      <td data-l="Tampil"><?= (int)$b['aktif'] ? '<span class="badge hijau">Tampil</span>' : '<span class="badge">Disembunyikan</span>' ?></td>
      <td class="w r"><?= ui_btn(url('admin/cpns/soal/baru?bab=' . $b['id']), '', 'plus', 'flat', 'title="Tulis soal di bab ini" aria-label="Tulis soal di bab ini"') ?><?= ui_btn(url('admin/cpns/bab/' . $b['id']), 'Ubah', 'edit', 'ghost') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if (!$babs): ?><?= ui_empty('bookopen', 'Belum ada bab') ?><?php endif; ?>
</div>
