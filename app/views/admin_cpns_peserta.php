<?php $title = 'Pengguna · Peserta CPNS'; ?>
<?= ui_head('Pengguna', [], ui_btn(url('admin/cpns/peserta.csv'), 'Unduh CSV', 'download'), 'Peserta CPNS mendaftar sendiri di situs CPNS. Aktifkan Premium dari profil peserta.') ?>
<?= pengguna_tabs('peserta') ?>
<form method="get" class="toolbar">
  <div class="sbox"><?= ico('search') ?><input type="search" name="q" value="<?= h($cari) ?>" placeholder="Cari nama, nomor, atau email"></div>
  <div class="seg"><?php foreach (['' => 'Semua', 'premium' => 'Premium aktif', 'gratis' => 'Gratis'] as $k => $l): ?><a href="<?= h(url('admin/cpns/peserta?' . http_build_query(array_filter(['akses' => $k, 'q' => $cari])))) ?>"<?= $akses === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></div>
  <?php if ($akses): ?><input type="hidden" name="akses" value="<?= h($akses) ?>"><?php endif; ?>
</form>
<div class="box flush">
  <?php if ($pg['rows']): ?>
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Nama</th><th>WhatsApp</th><th>Akses</th><th class="r">Latihan</th><th class="r">Tryout</th><th class="r">Skor terbaik</th><th>Terakhir masuk</th></tr></thead>
    <tbody>
    <?php foreach ($pg['rows'] as $u): $prem = $u['sampai'] && $u['sampai'] >= date('Y-m-d'); ?>
      <tr><td data-l="Nama"><a href="<?= h(url('admin/orang/' . $u['id'])) ?>"><?= h($u['nama']) ?></a><?= (int)$u['aktif'] ? '' : ' <span class="badge">nonaktif</span>' ?><small><?= h($u['email'] ?: 'daftar ' . tgl($u['dibuat'])) ?></small></td>
      <td data-l="WhatsApp"><a href="<?= h(wa_link((string)$u['hp'])) ?>" target="_blank" rel="noopener" style="font-weight:500"><?= h($u['hp']) ?></a></td>
      <td data-l="Akses"><?= $prem ? '<span class="badge kuning">Premium s.d. ' . h(tgl($u['sampai'])) . '</span>' : '<span class="badge">Gratis</span>' ?></td>
      <td data-l="Latihan" class="r num"><?= (int)$u['latihan'] ?></td><td data-l="Tryout" class="r num"><?= (int)$u['tryout'] ?></td><td data-l="Skor terbaik" class="r num"><?= $u['terbaik'] ?? '–' ?></td>
      <td data-l="Terakhir masuk"><?= h($u['terakhir_masuk'] ? tgl($u['terakhir_masuk'], true) : '–') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?>
    <?= ui_empty('users', 'Belum ada peserta', 'Peserta muncul di sini setelah mendaftar di situs CPNS.') ?>
  <?php endif; ?>
</div>
<?= pager_html($pg) ?>
