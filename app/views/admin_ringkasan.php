<?php
$title = 'Ringkasan';
$jam = (int)date('G');
$salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
$nama = trim(explode(' ', (string)(me()['nama'] ?? ''))[0]);
$wa = fn(string $hp, string $t) => wa_link($hp, $t);
$nTugas = count($konfirmasi) + count($ingatkan) + count($berakhir) + count($pasif);
$nBad = count(array_filter($cek, fn($c) => $c[0] === 'bad'));
$lulusPct = $s['dinilai'] ? (int)round($s['lulus'] / $s['dinilai'] * 100) : null;
$sub = $nTugas ? "Ada <b>$nTugas</b> hal yang perlu ditindaklanjuti" . ($nBad ? " dan <b>$nBad</b> masalah konten." : '.') : ($nBad ? "Tidak ada tugas, tapi ada <b>$nBad</b> masalah konten yang perlu dicek." : 'Semua beres. Tidak ada yang menunggu.');
?>
<?= ui_head(h($salam . ($nama !== '' ? ', ' . $nama : '')), [], ($asasBuka ? '<a class="badge kuning" href="' . h(url('admin/asas')) . '">Ujian ASAS IPS sedang dibuka</a>' : '') . (!empty($kkaBuka) ? '<a class="badge kuning" href="' . h(url('admin/kka')) . '">Ujian ASAS KKA sedang dibuka</a>' : '') . ui_btn(url('admin/pratinjau'), 'Pratinjau dashboard', 'eye'), $sub) ?>

<div class="kpis">
  <a class="kpi <?= $s['menunggu'] ? 'hot ac' : 'ac' ?>" href="<?= h(url('admin/pendaftaran?status=menunggu_konfirmasi')) ?>"><span class="ki"><?= ico('wallet') ?></span><span><span class="kl">Bukti bayar menunggu</span><span class="kv"><?= (int)$s['menunggu'] ?></span><span class="ks"><?= (int)$s['belum_bayar'] ?> pendaftar belum bayar</span></span></a>
  <div class="kpi ok"><span class="ki"><?= ico('chart') ?></span><span><span class="kl">Pemasukan 30 hari</span><span class="kv"><?= h(rupiah($s['omzet30_b'] + $s['omzet30_c'])) ?></span><span class="ks">Bimbel <?= h(rupiah($s['omzet30_b'])) ?> &middot; CPNS <?= h(rupiah($s['omzet30_c'])) ?></span></span></div>
  <a class="kpi in" href="<?= h(url('admin/siswa?status=aktif')) ?>"><span class="ki"><?= ico('users') ?></span><span><span class="kl">Siswa Bimbel aktif</span><span class="kv"><?= (int)$s['siswa'] ?></span><span class="ks"><?= (int)$s['diag7'] ?> tes diagnostik minggu ini</span></span></a>
  <a class="kpi wr" href="<?= h(url('admin/cpns/peserta')) ?>"><span class="ki"><?= ico('crown') ?></span><span><span class="kl">Peserta CPNS</span><span class="kv"><?= (int)$s['peserta'] ?></span><span class="ks"><?= (int)$s['premium'] ?> premium &middot; +<?= (int)$s['peserta7'] ?> minggu ini</span></span></a>
</div>

<div class="cols c21" style="align-items:start">
  <div class="stack">
    <div class="box">
      <div class="card-h"><h3><?= ico('ok') ?>Perlu tindakan</h3><?php if ($nTugas): ?><span class="badge merah"><?= $nTugas ?></span><?php endif; ?></div>
      <div class="list">
        <?php foreach ($konfirmasi as $r): ?>
          <div class="li"><span class="lic ac"><?= ico('wallet') ?></span><a class="lt" href="<?= h(url('admin/pendaftaran/' . $r['id'])) ?>" style="text-decoration:none;color:inherit"><b>Periksa bukti bayar &middot; <?= h($r['nama_anak']) ?></b><small><?= h($r['paket_nama']) ?> &middot; <?= h(rupiah($r['harga'])) ?> &middot; masuk <?= h(tgl($r['diperbarui'], true)) ?></small></a><span class="la"><?= ui_btn(url('admin/pendaftaran/' . $r['id']), 'Periksa', '', '') ?></span></div>
        <?php endforeach; ?>
        <?php foreach ($ingatkan as $r): ?>
          <div class="li"><span class="lic wr"><?= ico('clock') ?></span><a class="lt" href="<?= h(url('admin/pendaftaran/' . $r['id'])) ?>" style="text-decoration:none;color:inherit"><b>Belum bayar &middot; <?= h($r['nama_anak']) ?></b><small><?= h($r['nama_ortu']) ?> &middot; <?= h($r['paket_nama']) ?> &middot; daftar <?= h(tgl($r['dibuat'])) ?></small></a>
            <span class="la"><a class="btn ghost sm" target="_blank" rel="noopener" href="<?= h($wa($r['hp'], 'Halo ' . $r['nama_ortu'] . ', terima kasih sudah mendaftarkan ' . $r['nama_anak'] . ' di ' . $r['paket_nama'] . '. Kalau sudah transfer, bukti bayarnya bisa diunggah di ' . abs_url('daftar/' . $r['token']) . ' ya. Ada yang bisa kami bantu?')) ?>"><?= ico('chat') ?>Ingatkan</a></span></div>
        <?php endforeach; ?>
        <?php foreach ($berakhir as $u): ?>
          <div class="li"><span class="lic in"><?= ico('crown') ?></span><a class="lt" href="<?= h(url('admin/orang/' . $u['id'])) ?>" style="text-decoration:none;color:inherit"><b>Premium berakhir &middot; <?= h($u['nama']) ?></b><small>Masa aktif habis <?= h(tgl($u['sampai'])) ?></small></a>
            <span class="la"><?php if ($u['hp']): ?><a class="btn ghost sm" target="_blank" rel="noopener" href="<?= h($wa((string)$u['hp'], 'Halo ' . $u['nama'] . ', masa aktif Premium CPNS kamu berakhir ' . tgl($u['sampai']) . '. Mau diperpanjang supaya tryout dan latihannya tetap lanjut?')) ?>"><?= ico('chat') ?>Tawarkan</a><?php endif; ?><?= ui_btn(url('admin/orang/' . $u['id']), 'Perpanjang', '', 'ghost') ?></span></div>
        <?php endforeach; ?>
        <?php foreach ($pasif as $u): ?>
          <div class="li"><span class="lic"><?= ico('user') ?></span><a class="lt" href="<?= h(url('admin/orang/' . $u['id'])) ?>" style="text-decoration:none;color:inherit"><b>Tidak masuk 3 hari &middot; <?= h($u['nama']) ?></b><small>Terakhir masuk <?= h($u['terakhir_masuk'] ? tgl($u['terakhir_masuk']) : 'belum pernah') ?></small></a>
            <span class="la"><?php if ($u['hp']): ?><a class="btn ghost sm" target="_blank" rel="noopener" href="<?= h($wa((string)$u['hp'], 'Halo ' . $u['nama'] . ', sudah beberapa hari belum masuk ke kelas Mathletics. Materi dan latihannya menunggu di ' . abs_url('masuk') . ' ya.')) ?>"><?= ico('chat') ?>Sapa</a><?php endif; ?></span></div>
        <?php endforeach; ?>
      </div>
      <?php if (!$nTugas): ?><?= ui_empty('ok', 'Tidak ada yang menunggu', 'Bukti bayar, pengingat pembayaran, Premium yang hampir habis, dan siswa pasif akan muncul di sini.') ?><?php endif; ?>
    </div>

    <div class="box">
      <div class="card-h"><h3><?= ico('history') ?>Aktivitas terbaru</h3></div>
      <div class="list">
        <?php foreach ($baru as [$jenis, $r]): ?>
          <?php if ($jenis === 'daftar'): ?>
            <a class="li" href="<?= h(url('admin/pendaftaran/' . $r['id'])) ?>"><span class="lic"><?= ico('layers') ?></span><span class="lt"><b><?= h($r['nama']) ?> mendaftar <?= h($r['ket']) ?></b><small><?= h(tgl($r['waktu'], true)) ?></small></span><?= badge($r['status']) ?></a>
          <?php elseif ($jenis === 'peserta'): ?>
            <a class="li" href="<?= h(url('admin/orang/' . $r['id'])) ?>"><span class="lic wr"><?= ico('user') ?></span><span class="lt"><b><?= h($r['nama']) ?> daftar akun CPNS</b><small><?= h(tgl($r['waktu'], true)) ?></small></span></a>
          <?php else: ?>
            <a class="li" href="<?= h(url('admin/orang/' . $r['id'])) ?>"><span class="lic in"><?= ico('timer') ?></span><span class="lt"><b><?= h($r['nama']) ?> menyelesaikan <?= h($r['ket']) ?></b><small><?= h(tgl($r['waktu'], true)) ?></small></span><span class="lv"><?= (int)$r['total'] ?></span><?php if ($r['lulus'] !== null): ?><span class="badge <?= (int)$r['lulus'] ? 'hijau' : 'merah' ?>"><?= (int)$r['lulus'] ? 'Lolos' : 'Belum' ?></span><?php endif; ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <?php if (!$baru): ?><?= ui_empty('history', 'Belum ada aktivitas') ?><?php endif; ?>
    </div>
  </div>

  <div class="stack">
    <div class="box">
      <div class="card-h"><h3><?= ico('shield') ?>Kesehatan konten</h3><a class="more" href="<?= h(url('admin/pratinjau')) ?>">Lihat semua</a></div>
      <?php foreach (array_slice($cek, 0, 6) as [$lv, $grp, $teks, $path]): ?>
        <a class="chk <?= $lv ?>" href="<?= h(url($path)) ?>"><?= ico($lv === 'bad' ? 'alert' : 'info') ?><span><?= h($teks) ?></span><small><?= h($grp) ?></small></a>
      <?php endforeach; ?>
      <?php if (!$cek): ?><div class="chk ok"><?= ico('ok') ?><span>Semua konten lengkap. Paket, materi, tes, dan tryout siap dipakai peserta.</span></div><?php endif; ?>
      <?php if (count($cek) > 6): ?><p class="hint" style="margin:8px 0 0">+<?= count($cek) - 6 ?> catatan lain.</p><?php endif; ?>
    </div>

    <?php if ($cpns): ?>
    <div class="box">
      <div class="card-h"><h3><?= ico('timer') ?>CPNS minggu ini</h3><a class="more" href="<?= h(url('admin/cpns/tryout')) ?>">Tryout</a></div>
      <div class="mini-stats">
        <div><b><?= (int)$s['tryout7'] ?></b><span>tryout selesai</span></div>
        <div><b><?= $s['rata'] ?: '–' ?></b><span>rata-rata SKD</span></div>
        <div><b><?= $lulusPct === null ? '–' : $lulusPct . '%' ?></b><span>lolos ambang</span></div>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($paket): ?>
    <div class="box">
      <div class="card-h"><h3><?= ico('layers') ?>Kuota kelas</h3><a class="more" href="<?= h(url('admin/paket')) ?>">Paket</a></div>
      <?php foreach ($paket as $p): $pc = min(100, (int)round($p['terpakai'] / $p['kuota'] * 100)); ?>
        <div style="margin:4px 0 14px">
          <div class="row" style="justify-content:space-between;margin-bottom:6px"><a href="<?= h(url('admin/paket/' . $p['id'] . '?tab=siswa')) ?>" style="font-weight:650;text-decoration:none"><?= h($p['nama']) ?></a><span class="num" style="font-size:13px"><?= (int)$p['terpakai'] ?>/<?= (int)$p['kuota'] ?> kursi</span></div>
          <div class="bar <?= $pc >= 100 ? '' : ($pc >= 80 ? 'wr' : 'ok') ?>"><i style="width:<?= $pc ?>%"></i></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="box tight">
      <div class="dl" style="grid-template-columns:1fr auto">
        <dt>Total pemasukan tercatat</dt><dd class="num"><?= h(rupiah($s['omzet'])) ?></dd>
        <dt><a href="<?= h(url('admin/tunggu')) ?>" style="color:inherit">Daftar tunggu jenjang lain</a></dt><dd class="num"><?= (int)$s['tunggu'] ?></dd>
      </div>
    </div>
  </div>
</div>
