<?php $title = 'Pengguna · Daftar tunggu'; ?>
<?= ui_head('Pengguna', [], ui_btn(url('admin/tunggu.csv'), 'Unduh CSV', 'download'), 'Orang yang meninggalkan nomor untuk jenjang yang belum dibuka (SD, SMA). Ukuran minat sebelum membuka kelas baru.') ?>
<?= pengguna_tabs('tunggu') ?>
<div class="box flush">
  <?php if ($pg['rows']): ?>
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Nama</th><th>Jenjang</th><th>WhatsApp</th><th>Tanggal</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pg['rows'] as $r): ?>
      <tr><td data-l="Nama"><b style="font-weight:650"><?= h($r['nama']) ?></b></td><td data-l="Jenjang"><span class="badge polos"><?= h($r['jenjang_kode']) ?></span></td><td data-l="WhatsApp"><?= h($r['hp']) ?></td><td data-l="Tanggal"><?= h(tgl($r['dibuat'], true)) ?></td>
      <td class="w r"><?= ui_btn(url('admin/cari?q=' . rawurlencode($r['hp'])), 'Data lain', 'search', 'flat') ?><?= ui_btn(wa_link($r['hp'], 'Halo ' . $r['nama'] . ', ini Mathletics. Terima kasih sudah mendaftar di daftar tunggu ' . $r['jenjang_kode'] . '.'), 'WhatsApp', 'chat', 'ghost', 'target="_blank" rel="noopener"') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?><?= ui_empty('clock', 'Daftar tunggu kosong') ?><?php endif; ?>
</div>
<?= pager_html($pg) ?>
