<?php
$title = 'Ringkasan';
$nTugas = count($konfirmasi) + count($ingatkan) + count($berakhir) + count($pasif);
$wa = fn(string $hp, string $t) => wa_link($hp, $t);
?>
<div class="row" style="justify-content:space-between;align-items:flex-end">
  <div><h1 style="margin-bottom:.2rem">Ringkasan</h1><p class="mute" style="margin:0"><?= $nTugas ? $nTugas . ' hal perlu ditindaklanjuti.' : 'Semua beres. Tidak ada yang menunggu.' ?></p></div>
  <?php if ($asasBuka): ?><a class="badge kuning" href="<?= h(url('admin/asas')) ?>" style="text-decoration:none;font-size:.7rem">Ujian ASAS sedang dibuka &rarr;</a><?php endif; ?>
</div>

<div class="stack">
  <div class="stats">
    <a class="stat" href="<?= h(url('admin/pendaftaran?status=menunggu_konfirmasi')) ?>"><div class="si"><?= icon('wallet') ?></div><div><b><?= (int)$s['menunggu'] ?></b><span>menunggu konfirmasi</span></div></a>
    <a class="stat" href="<?= h(url('admin/pendaftaran?status=menunggu_bayar')) ?>"><div class="si"><?= icon('clock') ?></div><div><b><?= (int)$s['belum_bayar'] ?></b><span>belum bayar</span></div></a>
    <a class="stat" href="<?= h(url('admin/siswa')) ?>"><div class="si"><?= icon('users') ?></div><div><b><?= (int)$s['siswa'] ?></b><span>siswa Bimbel aktif</span></div></a>
    <a class="stat" href="<?= h(url('admin/cpns/peserta')) ?>"><div class="si"><?= icon('star') ?></div><div><b><?= (int)$s['peserta'] ?></b><span>peserta CPNS &middot; <?= (int)$s['premium'] ?> premium</span></div></a>
  </div>
  <div class="stats">
    <div class="stat"><div class="si"><?= icon('grid') ?></div><div><b style="font-size:1.2rem"><?= h(rupiah($s['omzet_bimbel'] + $s['omzet_cpns'])) ?></b><span>pemasukan tercatat (Bimbel <?= h(rupiah($s['omzet_bimbel'])) ?> &middot; CPNS <?= h(rupiah($s['omzet_cpns'])) ?>)</span></div></div>
    <div class="stat"><div class="si"><?= icon('cal') ?></div><div><b style="font-size:1.2rem"><?= h(rupiah($s['omzet30'])) ?></b><span>pemasukan 30 hari terakhir</span></div></div>
    <a class="stat" href="<?= h(url('admin/tes')) ?>"><div class="si"><?= icon('test') ?></div><div><b><?= (int)$s['diag7'] ?></b><span>tes diagnostik 7 hari</span></div></a>
    <a class="stat" href="<?= h(url('admin/tunggu')) ?>"><div class="si"><?= icon('list') ?></div><div><b><?= (int)$s['tunggu'] ?></b><span>daftar tunggu</span></div></a>
  </div>

  <div class="cols c2" style="align-items:start">
    <div class="box">
      <h3>Konfirmasi pembayaran <?php if ($konfirmasi): ?><span class="badge merah"><?= count($konfirmasi) ?></span><?php endif; ?></h3>
      <?php foreach ($konfirmasi as $r): ?>
        <a class="item" href="<?= h(url('admin/pendaftaran/' . $r['id'])) ?>"><span class="t"><b><?= h($r['nama_anak']) ?></b><small><?= h($r['paket_nama']) ?> &middot; <?= h(rupiah($r['harga'])) ?> &middot; bukti masuk <?= h(tgl($r['diperbarui'], true)) ?></small></span><?= icon('arrow') ?></a>
      <?php endforeach; ?>
      <?php if (!$konfirmasi): ?><p class="mute" style="margin:0">Tidak ada bukti bayar yang menunggu.</p><?php endif; ?>
    </div>

    <div class="box">
      <h3>Ingatkan pembayaran</h3>
      <p class="hint" style="margin:-.3rem 0 .4rem">Mendaftar 1&ndash;7 hari lalu tapi belum mengunggah bukti.</p>
      <?php foreach ($ingatkan as $r): ?>
        <div class="item"><a class="t" href="<?= h(url('admin/pendaftaran/' . $r['id'])) ?>" style="text-decoration:none;color:inherit"><b><?= h($r['nama_anak']) ?></b><small><?= h($r['nama_ortu']) ?> &middot; <?= h($r['paket_nama']) ?> &middot; daftar <?= h(tgl($r['dibuat'])) ?></small></a>
          <a class="btn ghost sm" target="_blank" rel="noopener" href="<?= h($wa($r['hp'], 'Halo ' . $r['nama_ortu'] . ', terima kasih sudah mendaftarkan ' . $r['nama_anak'] . ' di ' . $r['paket_nama'] . '. Kalau sudah transfer, bukti bayarnya bisa diunggah di ' . abs_url('daftar/' . $r['token']) . ' ya. Ada yang bisa kami bantu?')) ?>">WA</a></div>
      <?php endforeach; ?>
      <?php if (!$ingatkan): ?><p class="mute" style="margin:0">Tidak ada.</p><?php endif; ?>
    </div>

    <div class="box">
      <h3>Premium CPNS segera berakhir</h3>
      <?php foreach ($berakhir as $u): ?>
        <div class="item"><a class="t" href="<?= h(url('admin/orang/' . $u['id'])) ?>" style="text-decoration:none;color:inherit"><b><?= h($u['nama']) ?></b><small>berakhir <?= h(tgl($u['sampai'])) ?></small></a>
          <?php if ($u['hp']): ?><a class="btn ghost sm" target="_blank" rel="noopener" href="<?= h($wa((string)$u['hp'], 'Halo ' . $u['nama'] . ', masa aktif Premium CPNS kamu berakhir ' . tgl($u['sampai']) . '. Mau diperpanjang supaya tryout dan latihannya tetap lanjut?')) ?>">WA</a><?php endif; ?></div>
      <?php endforeach; ?>
      <?php if (!$berakhir): ?><p class="mute" style="margin:0">Tidak ada yang berakhir dalam 7 hari.</p><?php endif; ?>
    </div>

    <div class="box">
      <h3>Siswa tidak masuk 3 hari</h3>
      <?php foreach ($pasif as $u): ?>
        <div class="item"><a class="t" href="<?= h(url('admin/orang/' . $u['id'])) ?>" style="text-decoration:none;color:inherit"><b><?= h($u['nama']) ?></b><small>Terakhir masuk: <?= h($u['terakhir_masuk'] ? tgl($u['terakhir_masuk']) : 'belum pernah') ?></small></a>
          <?php if ($u['hp']): ?><a class="btn ghost sm" target="_blank" rel="noopener" href="<?= h($wa((string)$u['hp'], 'Halo ' . $u['nama'] . ', sudah beberapa hari belum masuk ke kelas Mathletics. Materi dan latihannya menunggu di ' . abs_url('masuk') . ' ya.')) ?>">WA</a><?php endif; ?></div>
      <?php endforeach; ?>
      <?php if (!$pasif): ?><p class="mute" style="margin:0">Semua siswa aktif.</p><?php endif; ?>
    </div>
  </div>

  <?php if ($paket): ?>
  <div class="box">
    <h3>Kuota paket</h3>
    <?php foreach ($paket as $p): $pc = min(100, (int)round($p['terpakai'] / $p['kuota'] * 100)); ?>
      <div style="margin:10px 0"><div class="row" style="justify-content:space-between"><a href="<?= h(url('admin/siswa?paket=' . $p['id'])) ?>"><b><?= h($p['nama']) ?></b></a><span class="num"><?= (int)$p['terpakai'] ?>/<?= (int)$p['kuota'] ?><?= $pc >= 80 ? ' <span class="badge ' . ($pc >= 100 ? 'merah' : 'kuning') . '">' . ($pc >= 100 ? 'penuh' : 'hampir penuh') . '</span>' : '' ?></span></div><div class="bar" style="margin-top:6px"><i style="width:<?= $pc ?>%"></i></div></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
