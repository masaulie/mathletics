<?php
$title = 'Naskah dan kunci KKA';
$bagian = [];
foreach ($naskah['bagian'] as $b) $bagian[$b['dari']] = $b;
?>
<?= ui_head('Ujian ASAS Koding & KA', [], ui_btn(kka_url(), 'Buka halaman ujian', 'external', 'ghost', 'target="_blank" rel="noopener"'), 'Naskah dan kunci hanya tersimpan di server. Untuk mengubah soal, sunting <code>app/data/kka-soal.json</code> lalu unggah; halaman siswa memakai versi baru secara otomatis.') ?>
<?= kka_tabs('kunci', $total) ?>
<div class="stack">
<?php foreach ($soal as $s): if (isset($bagian[$s['no']])): $b = $bagian[$s['no']]; ?>
  <h3 style="margin:8px 0 0">Bagian <?= h($b['kode']) ?> · <?= h($b['judul']) ?> <span class="mute" style="font-weight:600">(<?= $b['dari'] ?>-<?= $b['sampai'] ?>)</span></h3>
<?php endif; ?>
  <div class="box" id="no<?= (int)$s['no'] ?>">
    <p style="margin:0 0 6px"><b><?= (int)$s['no'] ?>.</b> <?php if (!empty($s['judul'])): ?><b><?= h($s['judul']) ?>.</b> <?php endif; ?><?= h(implode(' ', $s['situasi'] ?? $s['cerita'] ?? [])) ?> <b><?= h($s['tanya']) ?></b></p>
    <?php if ($s['tipe'] === 'pg'): ?>
      <ol type="A" style="margin:4px 0 6px 18px;padding:0"><?php foreach ($s['opsi'] as $h => $o): ?><li<?= $h === $s['kunci'] ? ' style="font-weight:800;color:#15803d"' : '' ?>><?= h($o) ?></li><?php endforeach; ?></ol>
    <?php elseif ($s['tipe'] === 'sheet'): ?>
      <p class="mute" style="margin:0;font-size:.88rem">Panduan: <?= h($s['panduan']) ?> · Sel isian: <?= h(implode(', ', $s['isian'])) ?></p>
      <p class="mute" style="margin:2px 0 0;font-size:.85rem">Penilaian: nilai sel jawaban benar <b>dan</b> berasal dari rumus yang merujuk sel data. Server mengecek ulang dengan <?= count($s['uji'] ?? []) ?> set data yang diubah diam-diam, jadi angka yang diketik manual tidak lolos.</p>
    <?php endif; ?>
    <p style="margin:6px 0 0"><span class="badge hijau">Kunci</span> <code><?= h(kka_ringkas_kunci($s)) ?></code></p>
  </div>
<?php endforeach; ?>
</div>
