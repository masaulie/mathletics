<?php
$title = 'Rekap per butir KKA';
$q = fn(string $k, bool $s) => url('admin/kka/rekap?' . http_build_query(array_filter(['kelas' => $k, 'semua' => $s ? '1' : ''])));
$bagian = [];
foreach (kka_naskah()['bagian'] as $b) for ($i = $b['dari']; $i <= $b['sampai']; $i++) $bagian[$i] = $b;
?>
<?= ui_head('Ujian ASAS Koding & KA', [], ui_btn(url('admin/kka/hasil.csv?jawaban=1'), 'Unduh nilai + jawaban', 'download'), 'Rekap per butir untuk guru: berapa siswa yang benar, salah, dan kosong, serta jawaban salah yang paling sering.') ?>
<?= kka_tabs('rekap', $total) ?>
<div class="stack">
  <div class="row" style="justify-content:space-between">
    <div class="tabs" style="margin:0"><a href="<?= h($q('', $semua)) ?>"<?= $kelas === '' ? ' aria-current="page"' : '' ?>>Semua kelas</a><?php foreach ($daftarKelas as $k): ?><a href="<?= h($q($k, $semua)) ?>"<?= $kelas === $k ? ' aria-current="page"' : '' ?>><?= h($k) ?></a><?php endforeach; ?></div>
    <a class="btn ghost sm" href="<?= h($q($kelas, !$semua)) ?>"><?= $semua ? 'Hanya yang sudah mengumpulkan' : 'Sertakan yang belum mengumpulkan' ?></a>
  </div>
  <div class="kpis" style="margin:0">
    <div class="kpi in"><span class="ki"><?= ico('users') ?></span><span><span class="kl"><?= $semua ? 'Peserta dihitung' : 'Sudah mengumpulkan' ?></span><span class="kv"><?= $n ?></span></span></div>
    <div class="kpi ok"><span class="ki"><?= ico('sigma') ?></span><span><span class="kl">Rata-rata nilai</span><span class="kv"><?= h(str_replace('.', ',', (string)$rata)) ?></span></span></div>
    <div class="kpi wr"><span class="ki"><?= ico('check') ?></span><span><span class="kl">Tertinggi</span><span class="kv"><?= h(str_replace('.', ',', (string)$maks)) ?></span></span></div>
    <div class="kpi ac"><span class="ki"><?= ico('alert') ?></span><span><span class="kl">Terendah</span><span class="kv"><?= h(str_replace('.', ',', (string)$min)) ?></span></span></div>
  </div>
  <div class="box"><div class="scroll"><table class="tbl">
    <thead><tr><th>No</th><th>Bagian</th><th>Butir</th><th>Benar</th><th style="min-width:140px">Persentase benar</th><th>Salah</th><th>Kosong</th><th>Jawaban salah tersering</th></tr></thead>
    <tbody>
    <?php foreach ($rekap as $r): $s = $r['s']; $p = $n ? round($r['benar'] / $n * 100) : 0; $w = $p >= 70 ? '#16a34a' : ($p >= 40 ? '#f59e0b' : '#dc2626'); ?>
      <tr>
        <td class="num"><a href="<?= h(url('admin/kka/kunci#no' . $s['no'])) ?>"><?= (int)$s['no'] ?></a></td>
        <td><?= h($bagian[$s['no']]['kode']) ?></td>
        <td><?= h(mb_strimwidth($s['tipe'] === 'pg' ? $s['tanya'] . ' (' . implode(' ', $s['cerita']) . ')' : $s['judul'] . ': ' . $s['tanya'], 0, 80, '...')) ?></td>
        <td class="num"><?= $r['benar'] ?></td>
        <td><div style="display:flex;align-items:center;gap:8px"><div style="flex:1;height:8px;border-radius:4px;background:#eef2f7;overflow:hidden"><div style="width:<?= $p ?>%;height:100%;background:<?= $w ?>"></div></div><b style="min-width:3ch"><?= $p ?>%</b></div></td>
        <td class="num"><?= $r['salah'] ?></td>
        <td class="num"><?= $r['kosong'] ?></td>
        <td style="font-size:.85rem"><?php foreach ($r['sering'] as $t => $c): ?><div><code><?= h($t) ?></code> <span class="mute">(<?= $c ?>)</span></div><?php endforeach; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php if (!$n): ?><p class="mute" style="margin:8px 0 0">Belum ada peserta yang <?= $semua ? 'masuk' : 'mengumpulkan' ?><?= $kelas !== '' ? ' di kelas ' . h($kelas) : '' ?>.</p><?php endif; ?>
  </div>
</div>
