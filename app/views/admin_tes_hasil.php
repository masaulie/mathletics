<?php $title = 'Hasil ' . $t['judul']; ?>
<?= ui_head('Hasil: ' . h($t['judul']), [['Tes', 'admin/tes'], [$t['judul'], 'admin/tes/' . $t['id']]], ui_btn(url('admin/tes/' . $t['id']), 'Ubah tes', 'edit', 'ghost')) ?>
<div class="kpis">
  <div class="kpi in"><span class="ki"><?= ico('users') ?></span><span><span class="kl">Selesai dikerjakan</span><span class="kv"><?= (int)$ring['n'] ?></span></span></div>
  <div class="kpi ok"><span class="ki"><?= ico('chart') ?></span><span><span class="kl">Rata-rata skor</span><span class="kv"><?= $ring['n'] ? (int)round((float)$ring['rata']) : '–' ?></span></span></div>
  <div class="kpi wr"><span class="ki"><?= ico('crown') ?></span><span><span class="kl">Tertinggi / terendah</span><span class="kv"><?= $ring['n'] ? (int)$ring['maks'] . ' / ' . (int)$ring['min'] : '–' ?></span></span></div>
</div>
<div class="box flush">
  <?php if ($pg['rows']): ?>
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Nama</th><th>WhatsApp</th><th>Mulai</th><th class="r">Skor</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pg['rows'] as $r): ?>
      <tr>
        <td data-l="Nama"><?php if ($r['user_id'] && $r['peran'] && $r['peran'] !== 'admin'): ?><a href="<?= h(url('admin/orang/' . $r['user_id'])) ?>"><?= h($r['nama']) ?></a><small>siswa terdaftar</small><?php else: ?><b style="font-weight:650"><?= h($r['nama']) ?></b><small>tanpa akun</small><?php endif; ?></td>
        <td data-l="WhatsApp"><?php if ($r['hp']): ?><a href="<?= h(wa_link($r['hp'])) ?>" target="_blank" rel="noopener" style="font-weight:500"><?= h($r['hp']) ?></a><?php else: ?>–<?php endif; ?></td>
        <td data-l="Mulai"><?= h(tgl($r['mulai'], true)) ?></td>
        <td data-l="Skor" class="r"><?= $r['selesai'] ? '<span class="num" style="font-size:15px">' . (int)$r['skor'] . '</span>' : '<span class="badge kuning">belum selesai</span>' ?></td>
        <td class="w r"><?= ui_btn(url('ujian/' . $r['token'] . ($r['selesai'] ? '/hasil' : '')), 'Lihat', 'external', 'flat', 'target="_blank" rel="noopener"') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?><?= ui_empty('chart', 'Belum ada yang mengerjakan') ?><?php endif; ?>
</div>
<?= pager_html($pg) ?>
