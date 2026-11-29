<?php
$title = 'Bank soal CPNS';
$qs = fn(array $x) => url('admin/cpns/soal?' . http_build_query(array_filter(['subtes' => $sub, 'bab' => $bab ?: null, 'q' => $cari] + $x, fn($v) => $v !== null && $v !== '')));
$halMaks = max(1, (int)ceil($total / 50));
?>
<div class="row" style="justify-content:space-between"><h1>Bank soal CPNS</h1><a class="btn" href="<?= h(url('admin/cpns/soal/baru' . ($bab ? '?bab=' . $bab : ''))) ?>">Soal baru</a></div>
<?= flash_html($err) ?>
<div class="tabs">
  <a href="<?= h(url('admin/cpns/soal')) ?>"<?= !$sub && !$bab ? ' aria-current="page"' : '' ?>>Semua (<?= array_sum($jmlSub) ?>)</a>
  <?php foreach (CPNS_URUT as $k): ?><a href="<?= h(url('admin/cpns/soal?subtes=' . $k)) ?>"<?= $sub === $k && !$bab ? ' aria-current="page"' : '' ?>><?= $k ?> (<?= $jmlSub[$k] ?>)</a><?php endforeach; ?>
</div>
<div class="cols c2" style="margin-bottom:16px">
  <form method="get" class="box tight row" action="<?= h(url('admin/cpns/soal')) ?>">
    <select name="bab" class="grow" style="min-width:160px"><option value="">Semua bab</option><?php foreach ($babs as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $bab === (int)$b['id'] ? 'selected' : '' ?>><?= h($b['subtes'] . ' · ' . $b['judul']) ?></option><?php endforeach; ?></select>
    <input type="search" name="q" value="<?= h($cari) ?>" placeholder="Cari teks atau kode" class="grow" style="min-width:140px">
    <button class="btn ghost sm" type="submit">Saring</button>
  </form>
  <form class="box tight row" method="post" action="<?= h(url('admin/cpns/soal/impor')) ?>" enctype="multipart/form-data"><?= csrf_field() ?><input type="file" name="csv" accept=".csv,text/csv" class="grow" style="min-width:140px"><button class="btn dark sm" type="submit">Impor CSV</button><a href="<?= h(url('admin/cpns/soal/templat.csv')) ?>" class="hint">Unduh templat</a></form>
</div>
<p class="mute" style="font-size:.85rem"><?= $total ?> soal ditemukan.</p>
<div class="box">
  <?php foreach ($rows as $s): ?>
    <a class="item" href="<?= h(url('admin/cpns/soal/' . $s['id'])) ?>">
      <span class="n" style="font-size:.8rem"><?= h($s['subtes']) ?></span>
      <span class="t"><b style="font-weight:600"><?= h(mb_strimwidth((string)preg_replace('/\[(img|up):[^\]]+\]/', '[gambar]', $s['teks']), 0, 150, '...')) ?></b><small><?= h($s['bab_judul']) ?> &middot; <?= $s['subtes'] === 'TKP' ? 'skor ' . h($s['skor']) : 'kunci ' . h($s['kunci']) ?><?= $s['kode'] ? ' &middot; ' . h($s['kode']) : '' ?><?= (int)$s['contoh'] ? ' &middot; <span class="badge kuning">contoh materi</span>' : '' ?><?= (int)$s['aktif'] ? '' : ' &middot; <span class="badge">nonaktif</span>' ?></small></span>
    </a>
  <?php endforeach; ?>
  <?php if (!$rows): ?><p class="mute" style="margin:0">Tidak ada soal.</p><?php endif; ?>
</div>
<?php if ($halMaks > 1): ?>
<div class="row" style="margin-top:14px;justify-content:center">
  <?php if ($hal > 1): ?><a class="btn ghost sm" href="<?= h($qs(['hal' => $hal - 1])) ?>">&larr; Sebelumnya</a><?php endif; ?>
  <span class="mute">Halaman <?= $hal ?> dari <?= $halMaks ?></span>
  <?php if ($hal < $halMaks): ?><a class="btn ghost sm" href="<?= h($qs(['hal' => $hal + 1])) ?>">Berikutnya &rarr;</a><?php endif; ?>
</div>
<?php endif; ?>
