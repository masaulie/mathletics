<?php $title = $u['nama']; $aktifPrem = $prem && $prem['sampai'] >= date('Y-m-d'); ?>
<a href="<?= h(url('admin/cpns/peserta')) ?>" class="mute" style="text-decoration:none">&larr; Peserta CPNS</a>
<h1 style="margin-top:12px"><?= h($u['nama']) ?> <?= (int)$u['aktif'] ? '' : '<span class="badge">nonaktif</span>' ?></h1>
<?= flash_html($err) ?>
<?php if ($kred): ?><div class="kred"><p style="margin:0 0 .4rem">Password sementara (kirim ke peserta, wajib diganti saat masuk):</p><code><?= h($kred) ?></code></div><?php endif; ?>
<div class="cols c2" style="align-items:start">
  <div class="stack">
    <div class="box">
      <h3>Data akun</h3>
      <p>WhatsApp: <a href="<?= h(wa_link((string)$u['hp'], 'Halo ' . $u['nama'] . ', ini admin Mathletics CPNS.')) ?>" target="_blank" rel="noopener"><?= h($u['hp']) ?></a><br>Email: <?= h($u['email'] ?: '-') ?><br>Daftar: <?= h(tgl($u['dibuat'], true)) ?><br>Terakhir masuk: <?= h($u['terakhir_masuk'] ? tgl($u['terakhir_masuk'], true) : '-') ?></p>
      <div class="row">
        <form method="post" action="<?= h(url('admin/cpns/peserta/' . $u['id'] . '/reset')) ?>" data-confirm="Buat password sementara baru?"><?= csrf_field() ?><button class="btn ghost sm" type="submit">Reset password</button></form>
        <form method="post" action="<?= h(url('admin/cpns/peserta/' . $u['id'] . '/aktif')) ?>"><?= csrf_field() ?><button class="btn danger sm" type="submit"><?= (int)$u['aktif'] ? 'Nonaktifkan akun' : 'Aktifkan akun' ?></button></form>
      </div>
    </div>
    <form class="box" method="post" action="<?= h(url('admin/cpns/peserta/' . $u['id'] . '/premium')) ?>">
      <?= csrf_field() ?>
      <h3>Premium</h3>
      <p class="mute"><?= $aktifPrem ? 'Aktif sampai <b>' . h(tgl($prem['sampai'])) . '</b>' . ($prem['catatan'] ? ' &middot; ' . h($prem['catatan']) : '') : 'Belum aktif.' ?></p>
      <div class="row">
        <div class="field grow"><label for="bulan">Aktifkan selama</label><select id="bulan" name="bulan"><?php foreach ([1, 2, 3, 6, 12] as $b): ?><option value="<?= $b ?>" <?= $b === 3 ? 'selected' : '' ?>><?= $b ?> bulan dari hari ini</option><?php endforeach; ?></select></div>
        <div class="field grow"><label for="sampai">atau sampai tanggal</label><input type="date" id="sampai" name="sampai" value=""></div>
      </div>
      <div class="field"><label for="catatan">Catatan (misalnya nominal dan tanggal bayar)</label><input type="text" id="catatan" name="catatan" value="<?= h($prem['catatan'] ?? '') ?>" maxlength="160"></div>
      <div class="row"><button class="btn sm" type="submit" name="aksi" value="aktif">Simpan Premium</button><?php if ($prem): ?><button class="btn danger sm" type="submit" name="aksi" value="cabut" formnovalidate>Cabut Premium</button><?php endif; ?></div>
    </form>
  </div>
  <div class="stack">
    <div class="box">
      <h3>Riwayat tryout</h3>
      <?php foreach ($sesi as $r): ?>
        <a class="item" href="<?= h(cu('hasil/' . $r['token'])) ?>" target="_blank" rel="noopener"><span class="t"><b><?= h($r['judul']) ?></b><small><?= h(tgl($r['mulai'], true)) ?><?= $r['selesai'] ? ' &middot; TWK ' . ($r['skor_twk'] ?? '-') . ' · TIU ' . ($r['skor_tiu'] ?? '-') . ' · TKP ' . ($r['skor_tkp'] ?? '-') : ' &middot; sedang dikerjakan' ?></small></span><span class="num"><?= $r['total'] ?? '-' ?></span></a>
      <?php endforeach; ?>
      <?php if (!$sesi): ?><p class="mute" style="margin:0">Belum pernah tryout.</p><?php endif; ?>
    </div>
    <div class="box">
      <h3>Latihan per bab</h3>
      <?php foreach ($prog as $p): $ak = cpns_akurasi(['n' => (int)$p['n'], 'nilai' => (int)$p['nilai']], $p['subtes']); ?>
        <div class="topikrow"><div><b><?= h($p['judul']) ?></b> <small class="mute"><?= h($p['subtes']) ?> &middot; <?= (int)$p['n'] ?> soal</small></div><span class="lbl <?= $ak >= 80 ? 'kuat' : ($ak >= 60 ? 'cukup' : 'lemah') ?>"><?= $ak ?>%</span><div class="bar"><i style="width:<?= $ak ?>%"></i></div></div>
      <?php endforeach; ?>
      <?php if (!$prog): ?><p class="mute" style="margin:0">Belum ada latihan.</p><?php endif; ?>
    </div>
  </div>
</div>
