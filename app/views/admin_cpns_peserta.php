<?php $title = 'Peserta CPNS'; $f = ['' => 'Semua', 'premium' => 'Premium aktif', 'gratis' => 'Gratis']; ?>
<div class="row" style="justify-content:space-between"><h1>Peserta CPNS</h1><a class="btn ghost sm" href="<?= h(url('admin/cpns/peserta.csv')) ?>">Unduh CSV</a></div>
<div class="tabs"><?php foreach ($f as $k => $l): ?><a href="<?= h(url('admin/cpns/peserta?' . http_build_query(array_filter(['akses' => $k, 'q' => $cari])))) ?>"<?= $akses === $k ? ' aria-current="page"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></div>
<form method="get" class="row" style="margin-bottom:16px"><?php if ($akses): ?><input type="hidden" name="akses" value="<?= h($akses) ?>"><?php endif; ?><input type="search" name="q" value="<?= h($cari) ?>" placeholder="Cari nama, nomor, atau email" style="max-width:320px"><button class="btn ghost" type="submit">Cari</button></form>
<div class="box scroll">
<table class="tbl res">
  <thead><tr><th>Nama</th><th>WhatsApp</th><th>Akses</th><th>Latihan</th><th>Tryout</th><th>Terbaik</th><th>Terakhir masuk</th></tr></thead>
  <tbody>
  <?php foreach ($pg['rows'] as $u): $prem = $u['sampai'] && $u['sampai'] >= date('Y-m-d'); ?>
    <tr><td data-l="Nama"><a href="<?= h(url('admin/orang/' . $u['id'])) ?>"><b><?= h($u['nama']) ?></b></a><?= (int)$u['aktif'] ? '' : ' <span class="badge">nonaktif</span>' ?></td>
    <td data-l="WhatsApp"><a href="<?= h(wa_link((string)$u['hp'])) ?>" target="_blank" rel="noopener"><?= h($u['hp']) ?></a></td>
    <td data-l="Akses"><?= $prem ? '<span class="badge kuning">Premium s.d. ' . h(tgl($u['sampai'])) . '</span>' : 'Gratis' ?></td>
    <td data-l="Latihan"><?= (int)$u['latihan'] ?> soal</td><td data-l="Tryout"><?= (int)$u['tryout'] ?>&times;</td><td data-l="Terbaik"><?= $u['terbaik'] ?? '-' ?></td><td data-l="Terakhir masuk"><?= h($u['terakhir_masuk'] ? tgl($u['terakhir_masuk'], true) : '-') ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (!$pg['rows']): ?><p class="mute">Belum ada peserta.</p><?php endif; ?>
</div>
<?= pager_html($pg) ?>
