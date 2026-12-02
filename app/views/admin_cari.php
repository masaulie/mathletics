<?php
$title = 'Cari';
$n = array_sum(array_map('count', $hasil));
?>
<h1>Cari</h1>
<form method="get" class="row" style="margin-bottom:16px"><input type="search" name="q" value="<?= h($q) ?>" placeholder="Nama, nomor HP, email, atau #ID pendaftaran" style="max-width:420px" autofocus><button class="btn dark" type="submit">Cari</button></form>
<?php if (mb_strlen($q) < 2): ?>
  <p class="mute">Ketik minimal 2 huruf. Pencarian mencakup akun siswa dan peserta CPNS, pendaftaran, tes diagnostik tanpa akun, dan daftar tunggu. Ketik <code>#123</code> untuk langsung membuka pendaftaran nomor 123.</p>
<?php elseif (!$n): ?>
  <p class="mute">Tidak ada hasil untuk &ldquo;<?= h($q) ?>&rdquo;.</p>
<?php else: ?>
<div class="cols c2" style="align-items:start">
  <?php if ($hasil['orang']): ?>
  <div class="box">
    <h3>Akun (<?= count($hasil['orang']) ?>)</h3>
    <?php foreach ($hasil['orang'] as $u): ?>
      <a class="item" href="<?= h(url('admin/orang/' . $u['id'])) ?>"><span class="t"><b><?= h($u['nama']) ?></b><small><?= h($u['hp'] ?: $u['email']) ?><?= (int)$u['aktif'] ? '' : ' &middot; nonaktif' ?></small></span><span class="badge <?= $u['peran'] === 'peserta' ? 'kuning' : '' ?>"><?= h(peran_label($u['peran'])) ?></span></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($hasil['daftar']): ?>
  <div class="box">
    <h3>Pendaftaran (<?= count($hasil['daftar']) ?>)</h3>
    <?php foreach ($hasil['daftar'] as $r): ?>
      <a class="item" href="<?= h(url('admin/pendaftaran/' . $r['id'])) ?>"><span class="t"><b><?= h($r['nama_anak']) ?></b><small><?= h($r['nama_ortu']) ?> &middot; <?= h($r['hp']) ?> &middot; <?= h($r['paket_nama']) ?> &middot; #<?= (int)$r['id'] ?></small></span><?= badge($r['status']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($hasil['tes']): ?>
  <div class="box">
    <h3>Tes tanpa akun (<?= count($hasil['tes']) ?>)</h3>
    <?php foreach ($hasil['tes'] as $r): ?>
      <a class="item" href="<?= h(url('ujian/' . $r['token'] . ($r['selesai'] ? '/hasil' : ''))) ?>"><span class="t"><b><?= h($r['nama']) ?></b><small><?= h($r['judul']) ?><?= $r['hp'] ? ' &middot; ' . h($r['hp']) : '' ?></small></span><span class="num"><?= $r['selesai'] ? (int)$r['skor'] : '...' ?></span></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($hasil['tunggu']): ?>
  <div class="box">
    <h3>Daftar tunggu (<?= count($hasil['tunggu']) ?>)</h3>
    <?php foreach ($hasil['tunggu'] as $r): ?>
      <a class="item" href="<?= h(wa_link($r['hp'])) ?>" target="_blank" rel="noopener"><span class="t"><b><?= h($r['nama']) ?></b><small><?= h($r['jenjang_kode']) ?> &middot; <?= h($r['hp']) ?> &middot; <?= h(tgl($r['dibuat'])) ?></small></span><?= icon('chat') ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
