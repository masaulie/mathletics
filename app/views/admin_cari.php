<?php
$title = 'Cari';
$n = array_sum(array_map('count', $hasil));
?>
<?= ui_head('Hasil pencarian', [], '', mb_strlen($q) >= 2 ? $n . ' hasil untuk &ldquo;' . h($q) . '&rdquo;' : '') ?>
<form method="get" class="toolbar"><div class="sbox" style="max-width:480px"><?= ico('search') ?><input type="search" name="q" value="<?= h($q) ?>" placeholder="Nama, nomor HP, email, atau #ID pendaftaran" autofocus></div><button class="btn dark sm" type="submit">Cari</button></form>
<?php if (mb_strlen($q) < 2): ?>
  <p class="mute">Ketik minimal 2 huruf. Pencarian mencakup akun siswa dan peserta CPNS, pendaftaran, tes diagnostik tanpa akun, dan daftar tunggu. Ketik <code>#123</code> untuk langsung membuka pendaftaran nomor 123.</p>
<?php elseif (!$n): ?>
  <?= ui_empty('search', 'Tidak ada hasil', 'Coba nama lain, sebagian nomor HP (misalnya 4 digit terakhir), atau email.') ?>
<?php else: ?>
<div class="cols c2" style="align-items:start">
  <?php if ($hasil['orang']): ?>
  <div class="box">
    <h3 class="card-h">Akun (<?= count($hasil['orang']) ?>)</h3>
    <?php foreach ($hasil['orang'] as $u): ?>
      <a class="item" href="<?= h(url('admin/orang/' . $u['id'])) ?>"><span class="t"><b><?= h($u['nama']) ?></b><small><?= h($u['hp'] ?: $u['email']) ?><?= (int)$u['aktif'] ? '' : ' &middot; nonaktif' ?></small></span><span class="badge <?= $u['peran'] === 'peserta' ? 'kuning' : '' ?>"><?= h(peran_label($u['peran'])) ?></span></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($hasil['daftar']): ?>
  <div class="box">
    <h3 class="card-h">Pendaftaran (<?= count($hasil['daftar']) ?>)</h3>
    <?php foreach ($hasil['daftar'] as $r): ?>
      <a class="item" href="<?= h(url('admin/pendaftaran/' . $r['id'])) ?>"><span class="t"><b><?= h($r['nama_anak']) ?></b><small><?= h($r['nama_ortu']) ?> &middot; <?= h($r['hp']) ?> &middot; <?= h($r['paket_nama']) ?> &middot; #<?= (int)$r['id'] ?></small></span><?= badge($r['status']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($hasil['tes']): ?>
  <div class="box">
    <h3 class="card-h">Tes tanpa akun (<?= count($hasil['tes']) ?>)</h3>
    <?php foreach ($hasil['tes'] as $r): ?>
      <a class="item" href="<?= h(url('ujian/' . $r['token'] . ($r['selesai'] ? '/hasil' : ''))) ?>"><span class="t"><b><?= h($r['nama']) ?></b><small><?= h($r['judul']) ?><?= $r['hp'] ? ' &middot; ' . h($r['hp']) : '' ?></small></span><span class="num"><?= $r['selesai'] ? (int)$r['skor'] : '...' ?></span></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($hasil['tunggu']): ?>
  <div class="box">
    <h3 class="card-h">Daftar tunggu (<?= count($hasil['tunggu']) ?>)</h3>
    <?php foreach ($hasil['tunggu'] as $r): ?>
      <a class="item" href="<?= h(wa_link($r['hp'])) ?>" target="_blank" rel="noopener"><span class="t"><b><?= h($r['nama']) ?></b><small><?= h($r['jenjang_kode']) ?> &middot; <?= h($r['hp']) ?> &middot; <?= h(tgl($r['dibuat'])) ?></small></span><?= ico('chat') ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
