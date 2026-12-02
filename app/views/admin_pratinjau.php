<?php
$title = 'Pratinjau & cek konten';
$nBad = count(array_filter($cek, fn($c) => $c[0] === 'bad'));
$per = [];
foreach ($cek as $c) $per[$c[1]][] = $c;
?>
<?= ui_head('Pratinjau &amp; cek konten', [], '', 'Buka dashboard persis seperti yang dilihat siswa atau peserta, untuk memastikan materi, tes, dan tryout sudah masuk. Mode pratinjau hanya-baca: tidak ada jawaban atau perubahan yang tersimpan.') ?>
<?php if ($aktif): ?>
<div class="note info"><?= ico('eye') ?><span>Pratinjau sedang aktif: <b><?= h($aktif['label']) ?></b>. Halaman siswa/peserta yang kamu buka di tab ini tampil dari sudut pandang itu.</span>
  <form method="post" action="<?= h(url('admin/pratinjau/keluar')) ?>" class="inline"><?= csrf_field() ?><button class="btn ghost sm" type="submit">Akhiri</button></form></div>
<?php endif; ?>

<div class="cols c3" style="align-items:stretch;margin-bottom:16px">
  <form class="box pvcard" method="post" action="<?= h(url('admin/pratinjau/mulai')) ?>">
    <?= csrf_field() ?><input type="hidden" name="mode" value="siswa">
    <span class="pvic"><?= ico('layers') ?></span>
    <div><h3 style="margin:0 0 4px">Dashboard siswa Bimbel</h3><p class="mute" style="margin:0;font-size:13.5px">Lihat Hari ini, Materi, Jadwal, dan Tes sebagai siswa yang memegang paket berikut.</p></div>
    <div class="list">
      <?php foreach ($pakets as $p): ?>
        <label class="check" style="padding:6px 0"><input type="checkbox" name="paket[]" value="<?= (int)$p['id'] ?>" <?= $p['status'] === 'aktif' ? 'checked' : '' ?>><span><b style="font-weight:650"><?= h($p['nama']) ?></b><?= $p['status'] === 'aktif' ? '' : ' <span class="badge">draft</span>' ?><br><span class="mute" style="font-size:12.5px"><?= (int)$p['terbuka'] ?>/<?= (int)$p['pertemuan'] ?> pertemuan dibuka &middot; <?= (int)$p['berkas'] ?> berkas &middot; <?= (int)$p['tes'] ?> tes</span></span></label>
      <?php endforeach; ?>
    </div>
    <button class="btn" type="submit" style="margin-top:auto"><?= ico('eye') ?>Buka sebagai siswa</button>
  </form>

  <form class="box pvcard" method="post" action="<?= h(url('admin/pratinjau/mulai')) ?>">
    <?= csrf_field() ?><input type="hidden" name="mode" value="peserta">
    <span class="pvic" style="background:var(--wrbg);color:var(--wr)"><?= ico('timer') ?></span>
    <div><h3 style="margin:0 0 4px">Dashboard peserta CPNS</h3><p class="mute" style="margin:0;font-size:13.5px">Lihat dasbor, materi, latihan, dan daftar tryout sebagai peserta.</p></div>
    <div class="mini-stats">
      <div><b><?= $cpns['bab'] ?></b><span>bab tampil</span></div>
      <div><b><?= $cpns['soal'] ?></b><span>soal aktif</span></div>
      <div><b><?= $cpns['gratis'] ?>+<?= $cpns['premium'] ?></b><span>tryout gratis+premium</span></div>
    </div>
    <div class="seg"><label><input type="radio" name="premium" value="0" checked>Akun gratis</label><label><input type="radio" name="premium" value="1">Akun Premium</label></div>
    <button class="btn" type="submit" style="margin-top:auto"><?= ico('eye') ?>Buka sebagai peserta</button>
  </form>

  <div class="box pvcard">
    <span class="pvic" style="background:var(--inbg);color:var(--in)"><?= ico('user') ?></span>
    <div><h3 style="margin:0 0 4px">Sebagai akun tertentu</h3><p class="mute" style="margin:0;font-size:13.5px">Cek apa yang dilihat siswa atau peserta tertentu, misalnya saat mereka bilang materinya tidak muncul.</p></div>
    <ol class="mute" style="margin:0;padding-left:18px;font-size:13.5px;line-height:1.7">
      <li>Cari namanya di kotak pencarian atas.</li>
      <li>Buka profilnya.</li>
      <li>Klik <b>Lihat sebagai akun ini</b>.</li>
    </ol>
    <div class="list" style="margin-top:auto">
      <a class="li" href="<?= h(url('')) ?>" target="_blank" rel="noopener"><span class="lic"><?= ico('home') ?></span><span class="lt"><b>Beranda publik</b><small>tab baru</small></span><?= ico('external') ?></a>
      <a class="li" href="<?= h(url('tes')) ?>" target="_blank" rel="noopener"><span class="lic"><?= ico('clipboard') ?></span><span class="lt"><b>Tes diagnostik gratis</b><small>tab baru</small></span><?= ico('external') ?></a>
      <a class="li" href="<?= h(cpns_url()) ?>" target="_blank" rel="noopener"><span class="lic"><?= ico('timer') ?></span><span class="lt"><b>Beranda CPNS</b><small>tab baru</small></span><?= ico('external') ?></a>
    </div>
  </div>
</div>

<div class="box">
  <div class="card-h"><h3><?= ico('shield') ?>Cek kelengkapan konten</h3><?= $cek ? '<span class="badge ' . ($nBad ? 'merah' : 'kuning') . '">' . count($cek) . ' catatan</span>' : '<span class="badge hijau">Lengkap</span>' ?></div>
  <?php if (!$cek): ?>
    <div class="chk ok"><?= ico('ok') ?><span>Tidak ada masalah. Semua paket punya pertemuan, pertemuan yang dibuka punya materi, tes dan tryout aktif berisi soal.</span></div>
  <?php endif; ?>
  <div class="cols c2" style="align-items:start">
  <?php foreach ($per as $grp => $items): ?>
    <div>
      <div class="sl-h" style="padding-left:0"><?= h($grp) ?></div>
      <?php foreach ($items as [$lv, , $teks, $path]): ?>
        <a class="chk <?= $lv ?>" href="<?= h(url($path)) ?>"><?= ico($lv === 'bad' ? 'alert' : 'info') ?><span><?= h($teks) ?></span><small>Perbaiki &rarr;</small></a>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  </div>
</div>
