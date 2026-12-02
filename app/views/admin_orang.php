<?php
$title = $u['nama'];
$siswa = $u['peran'] === 'siswa';
$peserta = $u['peran'] === 'peserta';
$aktifPrem = $prem && $prem['sampai'] >= date('Y-m-d');
$kembali = $peserta ? ['admin/cpns/peserta', 'Peserta CPNS'] : ['admin/siswa', 'Semua siswa'];
$labelAksi = ['reset_password' => 'Reset password', 'ubah_status_akun' => 'Ubah status akun', 'ubah_status_siswa' => 'Ubah status akun', 'beri_akses' => 'Beri akses', 'cabut_akses' => 'Cabut akses', 'cpns_premium' => 'Aktifkan Premium', 'cpns_premium_cabut' => 'Cabut Premium', 'cpns_reset_sandi' => 'Reset password', 'cpns_aktif' => 'Ubah status akun'];
?>
<a href="<?= h(url($kembali[0])) ?>" class="mute" style="text-decoration:none">&larr; <?= h($kembali[1]) ?></a>
<h1 style="margin-top:12px"><?= h($u['nama']) ?>
  <span class="badge <?= $peserta ? 'kuning' : '' ?>"><?= h(peran_label($u['peran'])) ?></span>
  <?= (int)$u['aktif'] ? '' : '<span class="badge merah">Nonaktif</span>' ?>
  <?= $aktifPrem ? '<span class="badge hijau">Premium</span>' : '' ?>
</h1>

<?php if ($kred): ?>
<div class="kred"><b>Password baru.</b> Hanya tampil sekali:
  <p style="margin:12px 0"><code><?= h($kred['pw']) ?></code></p>
  <?php if ($kred['wa']): ?><a class="btn" href="<?= h($kred['wa']) ?>" target="_blank" rel="noopener">Kirim lewat WhatsApp</a><?php endif; ?></div>
<?php endif; ?>

<div class="cols c2" style="align-items:start">
  <div class="stack">
    <div class="box">
      <h3>Akun</h3>
      <table class="tbl"><tbody>
        <tr><td class="mute">WhatsApp</td><td><?php if ($u['hp']): ?><a href="<?= h(wa_link((string)$u['hp'], 'Halo ' . $u['nama'] . ', ini admin Mathletics.')) ?>" target="_blank" rel="noopener"><?= h($u['hp']) ?></a><?php else: ?>-<?php endif; ?></td></tr>
        <tr><td class="mute">Email</td><td><?= h($u['email'] ?: '-') ?></td></tr>
        <tr><td class="mute">Dibuat</td><td><?= h(tgl($u['dibuat'], true)) ?></td></tr>
        <tr><td class="mute">Terakhir masuk</td><td><?= h($u['terakhir_masuk'] ? tgl($u['terakhir_masuk'], true) : 'belum pernah') ?></td></tr>
        <?php if ((int)$u['harus_ganti']): ?><tr><td class="mute">Password</td><td><span class="badge kuning">masih password sementara</span></td></tr><?php endif; ?>
      </tbody></table>
      <div class="row" style="margin-top:16px">
        <form method="post" action="<?= h(url('admin/orang/' . $u['id'] . '/reset')) ?>" data-confirm="Buat password sementara baru untuk akun ini?"><?= csrf_field() ?><button class="btn dark sm" type="submit">Reset password</button></form>
        <form method="post" action="<?= h(url('admin/orang/' . $u['id'] . '/aktif')) ?>"<?= (int)$u['aktif'] ? ' data-confirm="Nonaktifkan akun ini? Pemiliknya tidak bisa masuk sampai diaktifkan lagi."' : '' ?>><?= csrf_field() ?><button class="btn <?= (int)$u['aktif'] ? 'danger' : 'ghost' ?> sm" type="submit"><?= (int)$u['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
      </div>
    </div>

    <?php if ($siswa || $akses || $daftar): ?>
    <div class="box">
      <h3>Paket Bimbel</h3>
      <?php foreach ($akses as $a): ?>
        <div class="item"><span class="t"><b><?= h($a['nama']) ?></b><small>akses sejak <?= h(tgl($a['dibuat'])) ?></small></span>
          <form method="post" action="<?= h(url('admin/orang/' . $u['id'] . '/akses')) ?>" data-confirm="Cabut akses <?= h($a['nama']) ?>?"><?= csrf_field() ?><input type="hidden" name="paket_id" value="<?= (int)$a['paket_id'] ?>"><button class="btn danger sm" type="submit" name="aksi" value="cabut">Cabut</button></form></div>
      <?php endforeach; ?>
      <?php if (!$akses): ?><p class="mute">Belum punya akses paket.</p><?php endif; ?>
      <?php if ($siswa && $pakets): ?>
      <form method="post" action="<?= h(url('admin/orang/' . $u['id'] . '/akses')) ?>" class="row" style="margin-top:12px" data-confirm="Beri akses paket ini tanpa pendaftaran (misalnya bayar tunai atau beasiswa)?">
        <?= csrf_field() ?>
        <select name="paket_id" class="grow" style="min-width:160px"><?php foreach ($pakets as $p): ?><option value="<?= (int)$p['id'] ?>"><?= h($p['nama']) ?></option><?php endforeach; ?></select>
        <button class="btn ghost sm" type="submit" name="aksi" value="beri">Beri akses manual</button>
      </form>
      <?php endif; ?>

      <?php if ($daftar): ?>
      <h3 style="margin-top:1.2rem">Riwayat pendaftaran</h3>
      <?php foreach ($daftar as $d): ?>
        <a class="item" href="<?= h(url('admin/pendaftaran/' . $d['id'])) ?>"><span class="t"><b><?= h($d['paket_nama']) ?> &middot; <?= h(rupiah($d['harga'])) ?></b><small><?= h($d['nama_anak']) ?> &middot; #<?= (int)$d['id'] ?> &middot; <?= h(tgl($d['diperbarui'], true)) ?></small></span><?= badge($d['status']) ?></a>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($peserta || $prem || $bayar): ?>
    <form class="box" method="post" action="<?= h(url('admin/orang/' . $u['id'] . '/premium')) ?>">
      <?= csrf_field() ?>
      <h3>Premium CPNS</h3>
      <p class="mute"><?= $aktifPrem ? 'Aktif sampai <b>' . h(tgl($prem['sampai'])) . '</b>' . ($prem['catatan'] ? ' &middot; ' . h($prem['catatan']) : '') . '. Perpanjangan dihitung dari tanggal ini.' : ($prem ? 'Berakhir ' . h(tgl($prem['sampai'])) . '.' : 'Belum aktif.') ?></p>
      <div class="row">
        <div class="field grow"><label for="bulan"><?= $aktifPrem ? 'Perpanjang' : 'Aktifkan' ?> selama</label><select id="bulan" name="bulan"><?php foreach ([1, 2, 3, 6, 12] as $b): ?><option value="<?= $b ?>" <?= $b === 3 ? 'selected' : '' ?>><?= $b ?> bulan</option><?php endforeach; ?></select></div>
        <div class="field grow"><label for="sampai">atau sampai tanggal</label><input type="date" id="sampai" name="sampai" value=""></div>
      </div>
      <div class="row">
        <div class="field grow"><label for="nominal">Nominal dibayar (Rp)</label><input type="text" id="nominal" name="nominal" inputmode="numeric" placeholder="0 kalau gratis/bonus"></div>
        <div class="field grow"><label for="catatan">Catatan</label><input type="text" id="catatan" name="catatan" maxlength="160" placeholder="misalnya transfer BCA 2 Des"></div>
      </div>
      <div class="hint" style="margin:-.4rem 0 .8rem">Nominal masuk ke angka pemasukan di Ringkasan.</div>
      <div class="row"><button class="btn sm" type="submit" name="aksi" value="aktif">Simpan Premium</button><?php if ($prem): ?><button class="btn danger sm" type="submit" name="aksi" value="cabut" formnovalidate>Cabut Premium</button><?php endif; ?></div>
      <?php if ($bayar): ?>
        <h3 style="margin-top:1.2rem">Riwayat aktivasi</h3>
        <?php foreach ($bayar as $b): ?>
          <div class="item"><span class="t"><b><?= $b['nominal'] ? h(rupiah($b['nominal'])) : 'Tanpa biaya' ?> &middot; s.d. <?= h(tgl($b['sampai'])) ?></b><small><?= h(tgl($b['waktu'], true)) ?><?= $b['admin_nama'] ? ' &middot; oleh ' . h($b['admin_nama']) : '' ?><?= $b['catatan'] ? ' &middot; ' . h($b['catatan']) : '' ?></small></span></div>
        <?php endforeach; ?>
      <?php endif; ?>
    </form>
    <?php endif; ?>
  </div>

  <div class="stack">
    <?php if ($tes || $siswa): ?>
    <div class="box">
      <h3>Tes Bimbel</h3>
      <?php foreach ($tes as $p): ?>
        <a class="item" href="<?= h(url('ujian/' . $p['token'] . ($p['selesai'] ? '/hasil' : ''))) ?>"><span class="t"><b><?= h($p['judul']) ?></b><small><?= h(tgl($p['mulai'], true)) ?></small></span><span class="num"><?= $p['selesai'] ? (int)$p['skor'] : '...' ?></span></a>
      <?php endforeach; ?>
      <?php if (!$tes): ?><p class="mute" style="margin:0">Belum ada tes.</p><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($peserta || $sesi || $prog): ?>
    <div class="box">
      <h3>Riwayat tryout CPNS</h3>
      <?php foreach ($sesi as $r): ?>
        <a class="item" href="<?= h(cu('hasil/' . $r['token'])) ?>" target="_blank" rel="noopener"><span class="t"><b><?= h($r['judul']) ?></b><small><?= h(tgl($r['mulai'], true)) ?><?= $r['selesai'] ? ' &middot; TWK ' . ($r['skor_twk'] ?? '-') . ' · TIU ' . ($r['skor_tiu'] ?? '-') . ' · TKP ' . ($r['skor_tkp'] ?? '-') : ' &middot; sedang dikerjakan' ?></small></span><span class="num"><?= $r['total'] ?? '-' ?></span><?php if ($r['lulus'] !== null): ?><span class="badge <?= (int)$r['lulus'] ? 'hijau' : 'merah' ?>"><?= (int)$r['lulus'] ? 'Lolos' : 'Belum' ?></span><?php endif; ?></a>
      <?php endforeach; ?>
      <?php if (!$sesi): ?><p class="mute" style="margin:0">Belum pernah tryout.</p><?php endif; ?>
    </div>
    <div class="box">
      <h3>Latihan CPNS per bab</h3>
      <?php foreach ($prog as $p): $ak = cpns_akurasi(['n' => (int)$p['n'], 'nilai' => (int)$p['nilai']], $p['subtes']); ?>
        <div class="topikrow"><div><b><?= h($p['judul']) ?></b> <small class="mute"><?= h($p['subtes']) ?> &middot; <?= (int)$p['n'] ?> soal</small></div><span class="lbl <?= $ak >= 80 ? 'kuat' : ($ak >= 60 ? 'cukup' : 'lemah') ?>"><?= $ak ?>%</span><div class="bar"><i style="width:<?= $ak ?>%"></i></div></div>
      <?php endforeach; ?>
      <?php if (!$prog): ?><p class="mute" style="margin:0">Belum ada latihan.</p><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($tunggu): ?>
    <div class="box">
      <h3>Daftar tunggu</h3>
      <?php foreach ($tunggu as $t): ?><div class="item"><span class="t"><b><?= h($t['jenjang_kode']) ?></b><small><?= h(tgl($t['dibuat'], true)) ?></small></span></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="box">
      <h3>Aktivitas admin</h3>
      <?php foreach ($log as $l): ?>
        <div class="item"><span class="t"><b><?= h($labelAksi[$l['aksi']] ?? $l['aksi']) ?></b><small><?= h(tgl($l['waktu'], true)) ?><?= $l['oleh'] ? ' &middot; ' . h($l['oleh']) : '' ?></small></span></div>
      <?php endforeach; ?>
      <?php if (!$log): ?><p class="mute" style="margin:0">Belum ada catatan.</p><?php endif; ?>
    </div>
  </div>
</div>
