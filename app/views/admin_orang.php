<?php
$title = $u['nama'];
$siswa = $u['peran'] === 'siswa';
$peserta = $u['peran'] === 'peserta';
$aktifPrem = $prem && $prem['sampai'] >= date('Y-m-d');
$labelAksi = ['reset_password' => 'Reset password', 'ubah_status_akun' => 'Ubah status akun', 'ubah_status_siswa' => 'Ubah status akun', 'beri_akses' => 'Beri akses paket', 'cabut_akses' => 'Cabut akses paket', 'cpns_premium' => 'Aktifkan Premium', 'cpns_premium_cabut' => 'Cabut Premium', 'cpns_reset_sandi' => 'Reset password', 'cpns_aktif' => 'Ubah status akun'];
$crumb = $peserta ? [['Pengguna', 'admin/siswa'], ['Peserta CPNS', 'admin/cpns/peserta']] : [['Pengguna', 'admin/siswa'], ['Siswa', 'admin/siswa']];
$status = ((int)$u['aktif'] ? '' : ' <span class="badge merah">Nonaktif</span>') . ($aktifPrem ? ' <span class="badge kuning">Premium</span>' : '');
$aksi = '<form method="post" action="' . h(url('admin/pratinjau/mulai')) . '" class="inline">' . csrf_field() . '<input type="hidden" name="mode" value="akun"><input type="hidden" name="uid" value="' . (int)$u['id'] . '"><button class="btn ghost sm" type="submit">' . ico('eye') . 'Lihat sebagai akun ini</button></form>'
    . ($u['hp'] ? ui_btn(wa_link((string)$u['hp'], 'Halo ' . $u['nama'] . ', ini admin Mathletics.'), 'WhatsApp', 'chat', 'ghost', 'target="_blank" rel="noopener"') : '');
?>
<?= ui_head(h($u['nama']) . $status, $crumb, $aksi, h(peran_label($u['peran'])) . ' &middot; terdaftar ' . h(tgl($u['dibuat'])) . ' &middot; terakhir masuk ' . h($u['terakhir_masuk'] ? tgl($u['terakhir_masuk'], true) : 'belum pernah')) ?>

<?php if ($kred): ?>
<div class="kred"><b>Password sementara baru.</b> Hanya tampil sekali:
  <p style="margin:12px 0"><code><?= h($kred['pw']) ?></code></p>
  <?php if ($kred['wa']): ?><a class="btn" href="<?= h($kred['wa']) ?>" target="_blank" rel="noopener"><?= ico('chat') ?>Kirim lewat WhatsApp</a><?php endif; ?></div>
<?php endif; ?>

<div class="cols c12" style="align-items:start">
  <div class="stack">
    <div class="box">
      <div class="prof" style="margin-bottom:14px"><span class="av <?= $peserta ? 'pes' : '' ?>"><?= h(strtoupper(mb_substr($u['nama'], 0, 1))) ?></span><div><b style="font-size:15px"><?= h($u['nama']) ?></b><div class="mute" style="font-size:13px"><?= h(peran_label($u['peran'])) ?></div></div></div>
      <dl class="dl">
        <dt>WhatsApp</dt><dd><?= $u['hp'] ? '<a href="' . h(wa_link((string)$u['hp'])) . '" target="_blank" rel="noopener">' . h($u['hp']) . '</a>' : '–' ?></dd>
        <dt>Email</dt><dd><?= h($u['email'] ?: '–') ?></dd>
        <dt>Status</dt><dd><?= (int)$u['aktif'] ? '<span class="badge hijau">Aktif</span>' : '<span class="badge merah">Nonaktif</span>' ?><?= (int)$u['harus_ganti'] ? ' <span class="badge kuning">password sementara</span>' : '' ?></dd>
      </dl>
      <hr class="sep">
      <div class="row">
        <?= ui_post('admin/orang/' . $u['id'] . '/reset', 'Reset password', 'key', 'ghost', 'Buat password sementara baru untuk akun ini?') ?>
        <?= ui_post('admin/orang/' . $u['id'] . '/aktif', (int)$u['aktif'] ? 'Nonaktifkan' : 'Aktifkan', 'power', (int)$u['aktif'] ? 'danger' : 'ghost', (int)$u['aktif'] ? 'Nonaktifkan akun ini? Pemiliknya tidak bisa masuk sampai diaktifkan lagi.' : '') ?>
      </div>
    </div>

    <?php if ($peserta || $prem || $bayar): ?>
    <form class="box" method="post" action="<?= h(url('admin/orang/' . $u['id'] . '/premium')) ?>">
      <?= csrf_field() ?>
      <div class="card-h"><h3><?= ico('crown') ?>Premium CPNS</h3><?= $aktifPrem ? '<span class="badge kuning">s.d. ' . h(tgl($prem['sampai'])) . '</span>' : '<span class="badge">' . ($prem ? 'Berakhir' : 'Belum aktif') . '</span>' ?></div>
      <?php if ($aktifPrem): ?><p class="hint" style="margin:-4px 0 12px">Perpanjangan dihitung dari <?= h(tgl($prem['sampai'])) ?>, jadi sisa masa aktif tidak hangus.</p><?php endif; ?>
      <div class="grid2">
        <div class="field"><label for="bulan"><?= $aktifPrem ? 'Perpanjang' : 'Aktifkan' ?> selama</label><select id="bulan" name="bulan"><?php foreach ([1, 2, 3, 6, 12] as $b): ?><option value="<?= $b ?>" <?= $b === 3 ? 'selected' : '' ?>><?= $b ?> bulan</option><?php endforeach; ?></select></div>
        <div class="field"><label for="sampai">atau sampai tanggal</label><input type="date" id="sampai" name="sampai"></div>
        <div class="field"><label for="nominal">Nominal dibayar</label><input type="text" id="nominal" name="nominal" inputmode="numeric" placeholder="49000"></div>
        <div class="field"><label for="catatan">Catatan</label><input type="text" id="catatan" name="catatan" maxlength="160" placeholder="transfer BCA 2 Des"></div>
      </div>
      <p class="hint" style="margin:-6px 0 12px">Nominal tercatat sebagai pemasukan CPNS. Isi 0 untuk bonus atau gratis.</p>
      <div class="row"><button class="btn sm" type="submit" name="aksi" value="aktif"><?= ico('check') ?>Simpan Premium</button><?php if ($prem): ?><button class="btn danger sm" type="submit" name="aksi" value="cabut" formnovalidate>Cabut</button><?php endif; ?></div>
      <?php if ($bayar): ?>
        <hr class="sep">
        <h3 style="font-size:13.5px">Riwayat aktivasi</h3>
        <div class="list">
        <?php foreach ($bayar as $b): ?>
          <div class="li"><span class="lic ok"><?= ico('wallet') ?></span><span class="lt"><b><?= $b['nominal'] ? h(rupiah($b['nominal'])) : 'Tanpa biaya' ?> &middot; s.d. <?= h(tgl($b['sampai'])) ?></b><small><?= h(tgl($b['waktu'], true)) ?><?= $b['admin_nama'] ? ' &middot; ' . h($b['admin_nama']) : '' ?><?= $b['catatan'] ? ' &middot; ' . h($b['catatan']) : '' ?></small></span></div>
        <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </form>
    <?php endif; ?>

    <div class="box">
      <div class="card-h"><h3><?= ico('history') ?>Riwayat admin</h3></div>
      <div class="list">
      <?php foreach ($log as $l): ?>
        <div class="li"><span class="lt"><b><?= h($labelAksi[$l['aksi']] ?? $l['aksi']) ?></b><small><?= h(tgl($l['waktu'], true)) ?><?= $l['oleh'] ? ' &middot; ' . h($l['oleh']) : '' ?></small></span></div>
      <?php endforeach; ?>
      </div>
      <?php if (!$log): ?><p class="mute" style="margin:0;font-size:13px">Belum ada tindakan admin pada akun ini.</p><?php endif; ?>
    </div>
  </div>

  <div class="stack">
    <?php if ($siswa || $akses || $daftar): ?>
    <div class="box">
      <div class="card-h"><h3><?= ico('layers') ?>Paket Bimbel</h3></div>
      <div class="list">
      <?php foreach ($akses as $a): ?>
        <div class="li"><span class="lic ok"><?= ico('check') ?></span><a class="lt" href="<?= h(url('admin/paket/' . $a['paket_id'])) ?>" style="text-decoration:none;color:inherit"><b><?= h($a['nama']) ?></b><small>akses sejak <?= h(tgl($a['dibuat'])) ?></small></a>
          <span class="la"><?= ui_post('admin/orang/' . $u['id'] . '/akses', '', 'trash', 'flat', 'Cabut akses ' . $a['nama'] . '?', ['paket_id' => $a['paket_id'], 'aksi' => 'cabut'], 'Cabut akses') ?></span></div>
      <?php endforeach; ?>
      </div>
      <?php if (!$akses): ?><p class="mute" style="margin:0 0 4px;font-size:13.5px">Belum punya akses paket.</p><?php endif; ?>
      <?php if ($siswa && $pakets): ?>
      <form method="post" action="<?= h(url('admin/orang/' . $u['id'] . '/akses')) ?>" class="row" style="margin-top:12px" data-confirm="Beri akses paket ini tanpa pendaftaran (misalnya bayar tunai atau beasiswa)?">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="beri">
        <select name="paket_id" class="grow" style="min-width:160px;width:auto"><?php foreach ($pakets as $p): ?><option value="<?= (int)$p['id'] ?>"><?= h($p['nama']) ?></option><?php endforeach; ?></select>
        <button class="btn ghost sm" type="submit"><?= ico('plus') ?>Beri akses</button>
      </form>
      <?php endif; ?>
      <?php if ($daftar): ?>
        <hr class="sep">
        <h3 style="font-size:13.5px">Pendaftaran &amp; pembayaran</h3>
        <div class="list">
        <?php foreach ($daftar as $d): ?>
          <a class="li" href="<?= h(url('admin/pendaftaran/' . $d['id'])) ?>"><span class="lt"><b><?= h($d['paket_nama']) ?> &middot; <?= h(rupiah($d['harga'])) ?></b><small><?= h($d['nama_anak']) ?> &middot; #<?= (int)$d['id'] ?> &middot; <?= h(tgl($d['diperbarui'], true)) ?></small></span><?= badge($d['status']) ?></a>
        <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <div class="box">
      <div class="card-h"><h3><?= ico('clipboard') ?>Tes</h3></div>
      <div class="list">
      <?php foreach ($tes as $p): ?>
        <a class="li" href="<?= h(url('ujian/' . $p['token'] . ($p['selesai'] ? '/hasil' : ''))) ?>" target="_blank" rel="noopener"><span class="lt"><b><?= h($p['judul']) ?></b><small><?= h(tgl($p['mulai'], true)) ?></small></span><?= $p['selesai'] ? '<span class="lv">' . (int)$p['skor'] . '</span>' : '<span class="badge kuning">berjalan</span>' ?></a>
      <?php endforeach; ?>
      </div>
      <?php if (!$tes): ?><p class="mute" style="margin:0;font-size:13.5px">Belum mengerjakan tes.</p><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($peserta || $sesi || $prog): ?>
    <div class="box">
      <div class="card-h"><h3><?= ico('timer') ?>Tryout CPNS</h3></div>
      <div class="list">
      <?php foreach ($sesi as $r): ?>
        <a class="li" href="<?= h(cu('hasil/' . $r['token'])) ?>" target="_blank" rel="noopener"><span class="lt"><b><?= h($r['judul']) ?></b><small><?= h(tgl($r['mulai'], true)) ?><?= $r['selesai'] ? ' &middot; TWK ' . ($r['skor_twk'] ?? '–') . ' · TIU ' . ($r['skor_tiu'] ?? '–') . ' · TKP ' . ($r['skor_tkp'] ?? '–') : ' &middot; sedang dikerjakan' ?></small></span><span class="lv"><?= $r['total'] ?? '–' ?></span><?php if ($r['lulus'] !== null): ?><span class="badge <?= (int)$r['lulus'] ? 'hijau' : 'merah' ?>"><?= (int)$r['lulus'] ? 'Lolos' : 'Belum' ?></span><?php endif; ?></a>
      <?php endforeach; ?>
      </div>
      <?php if (!$sesi): ?><p class="mute" style="margin:0;font-size:13.5px">Belum pernah tryout.</p><?php endif; ?>
    </div>
    <div class="box">
      <div class="card-h"><h3><?= ico('chart') ?>Latihan per bab</h3></div>
      <?php foreach ($prog as $p): $ak = cpns_akurasi(['n' => (int)$p['n'], 'nilai' => (int)$p['nilai']], $p['subtes']); ?>
        <div style="margin:2px 0 12px"><div class="row" style="justify-content:space-between;margin-bottom:5px"><span style="font-weight:600;font-size:13.5px"><?= h($p['judul']) ?> <span class="mute" style="font-weight:500">&middot; <?= h($p['subtes']) ?> &middot; <?= (int)$p['n'] ?> soal</span></span><span class="num" style="font-size:13px"><?= $ak ?>%</span></div><div class="bar <?= $ak >= 80 ? 'ok' : ($ak >= 60 ? 'wr' : '') ?>"><i style="width:<?= $ak ?>%"></i></div></div>
      <?php endforeach; ?>
      <?php if (!$prog): ?><p class="mute" style="margin:0;font-size:13.5px">Belum ada latihan.</p><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($tunggu): ?>
    <div class="box">
      <div class="card-h"><h3><?= ico('clock') ?>Daftar tunggu</h3></div>
      <?php foreach ($tunggu as $t): ?><div class="li"><span class="lt"><b><?= h($t['jenjang_kode']) ?></b><small><?= h(tgl($t['dibuat'], true)) ?></small></span></div><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
