<?php $title = 'Daftar tunggu'; ?>
<div class="row" style="justify-content:space-between"><h1>Daftar tunggu jenjang lain</h1><a class="btn ghost sm" href="<?= h(url('admin/tunggu.csv')) ?>">Unduh CSV</a></div>
<p class="mute">Orang yang memilih SD atau SMA di popup, atau mendaftar di halaman CPNS, lalu meninggalkan nomor. Ini ukuran minat sebelum kamu membuka jenjang baru.</p>
<div class="box scroll">
<table class="tbl res">
  <thead><tr><th>Jenjang</th><th>Nama</th><th>WhatsApp</th><th>Tanggal</th></tr></thead>
  <tbody>
  <?php foreach ($pg['rows'] as $r): ?>
    <tr><td data-l="Jenjang"><?= h($r['jenjang_kode']) ?></td><td data-l="Nama"><a href="<?= h(url('admin/cari?q=' . rawurlencode($r['hp']))) ?>" title="Cari data lain dengan nomor ini"><?= h($r['nama']) ?></a></td><td data-l="WhatsApp"><a href="<?= h(wa_link($r['hp'])) ?>" target="_blank" rel="noopener"><?= h($r['hp']) ?></a></td><td data-l="Tanggal"><?= h(tgl($r['dibuat'], true)) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (!$pg['rows']): ?><p class="mute">Belum ada.</p><?php endif; ?>
</div>
<?= pager_html($pg) ?>
