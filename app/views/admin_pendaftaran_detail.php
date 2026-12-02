<?php $title = 'Pendaftaran #' . $r['id']; ?>
<?= ui_head(h($r['nama_anak']) . ' ' . badge($r['status']), [['Pembayaran', 'admin/pendaftaran?status=' . $r['status']]], ui_btn(wa_link($r['hp'], 'Halo ' . $r['nama_ortu'] . ', ini admin Mathletics tentang pendaftaran ' . $r['nama_anak'] . ' (' . $r['paket_nama'] . ').'), 'WhatsApp orang tua', 'chat', 'ghost', 'target="_blank" rel="noopener"'), 'Pendaftaran #' . (int)$r['id'] . ' &middot; ' . h($r['paket_nama']) . ' &middot; ' . h(rupiah($r['harga']))) ?>
<?php if ($kred): ?>
<div class="kred">
  <b>Akun siswa dibuat.</b> Password awal hanya tampil sekali di halaman ini:
  <p style="margin:12px 0"><code><?= h($kred['pw']) ?></code></p>
  <p style="margin:0 0 14px;color:#cbd5e1;font-size:13px">Nomor HP: <?= h($kred['hp']) ?>. Siswa wajib menggantinya saat masuk pertama.</p>
  <a class="btn" href="<?= h($kred['wa']) ?>" target="_blank" rel="noopener"><?= ico('chat') ?>Kirim lewat WhatsApp</a>
</div>
<?php endif; ?>
<?php if ($r['status'] === 'ditolak' && $r['catatan']): ?><div class="note error"><?= ico('alert') ?><span>Ditolak: <?= h($r['catatan']) ?></span></div><?php endif; ?>
<div class="cols c2" style="align-items:start">
  <div class="stack">
    <div class="box">
      <div class="card-h"><h3><?= ico('file') ?>Data pendaftaran</h3></div>
      <dl class="dl">
        <dt>Paket</dt><dd><a href="<?= h(url('admin/paket/' . $r['paket_id'])) ?>"><?= h($r['paket_nama']) ?></a></dd>
        <dt>Nominal</dt><dd class="num"><?= h(rupiah($r['harga'])) ?></dd>
        <dt>Nama anak</dt><dd><?= h($r['nama_anak']) ?><?= $r['kelas'] !== '' ? ' &middot; kelas ' . h($r['kelas']) : '' ?></dd>
        <dt>Orang tua</dt><dd><?= h($r['nama_ortu']) ?></dd>
        <dt>WhatsApp</dt><dd><a href="<?= h(wa_link($r['hp'])) ?>" target="_blank" rel="noopener"><?= h($r['hp']) ?></a></dd>
        <dt>Email</dt><dd><?= h($r['email'] ?: '–') ?></dd>
        <dt>Mendaftar</dt><dd><?= h(tgl($r['dibuat'], true)) ?></dd>
        <dt>Diperbarui</dt><dd><?= h(tgl($r['diperbarui'], true)) ?></dd>
        <dt>Halaman orang tua</dt><dd><a href="<?= h(url('daftar/' . $r['token'])) ?>" target="_blank" rel="noopener">Buka status pendaftaran <?= ico('external') ?></a></dd>
      </dl>
    </div>
    <div class="box">
      <div class="card-h"><h3><?= ico('user') ?>Akun</h3></div>
      <?php if ($akun): ?>
        <a class="li" href="<?= h(url('admin/orang/' . $akun['id'])) ?>"><span class="av"><?= h(strtoupper(mb_substr($akun['nama'], 0, 1))) ?></span><span class="lt"><b><?= h($akun['nama']) ?></b><small><?= h(peran_label($akun['peran'])) ?><?= $r['user_id'] ? '' : ' &middot; nomor ini sudah punya akun, konfirmasi akan menambahkan paket ke akun ini' ?></small></span><?= ico('right') ?></a>
      <?php else: ?>
        <p class="mute" style="margin:0">Belum ada akun. Akun siswa dibuat otomatis saat pembayaran dikonfirmasi.</p>
      <?php endif; ?>
      <?php if ($lain): ?>
        <hr class="sep">
        <h3 style="font-size:13.5px">Pendaftaran lain dari nomor ini</h3>
        <div class="list">
        <?php foreach ($lain as $x): ?><a class="li" href="<?= h(url('admin/pendaftaran/' . $x['id'])) ?>"><span class="lt"><b><?= h($x['nama_anak']) ?></b><small><?= h($x['paket_nama']) ?> &middot; #<?= (int)$x['id'] ?></small></span><?= badge($x['status']) ?></a><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="box">
    <div class="card-h"><h3><?= ico('image') ?>Bukti pembayaran</h3><?php if ($r['bukti']): ?><a class="more" href="<?= h(url('admin/bukti/' . $r['id'])) ?>" target="_blank" rel="noopener">Buka ukuran penuh</a><?php endif; ?></div>
    <?php if ($r['bukti']): ?>
      <a href="<?= h(url('admin/bukti/' . $r['id'])) ?>" target="_blank" rel="noopener"><img src="<?= h(url('admin/bukti/' . $r['id'])) ?>" alt="Bukti pembayaran" style="display:block;width:100%;max-height:460px;object-fit:contain;background:#f6f7f9;border:1px solid var(--ln);border-radius:10px"></a>
    <?php else: ?>
      <?= ui_empty('image', 'Belum ada bukti', 'Orang tua belum mengunggah bukti transfer. Ingatkan lewat WhatsApp kalau perlu.') ?>
    <?php endif; ?>
    <?php if ($r['status'] !== 'lunas'): ?>
      <hr class="sep">
      <form method="post" action="<?= h(url('admin/pendaftaran/' . $r['id'] . '/konfirmasi')) ?>" data-confirm="Konfirmasi pembayaran ini? Akun siswa dibuat dan akses paket dibuka."><?= csrf_field() ?><button class="btn ok lg" type="submit" style="width:100%"><?= ico('check') ?>Konfirmasi lunas dan buka akses</button></form>
      <form method="post" action="<?= h(url('admin/pendaftaran/' . $r['id'] . '/tolak')) ?>" style="margin-top:14px">
        <?= csrf_field() ?>
        <div class="field"><label for="catatan">Alasan bila ditolak (tampil ke orang tua)</label><input type="text" id="catatan" name="catatan" value="Bukti pembayaran belum sesuai."></div>
        <button class="btn danger sm" type="submit"><?= ico('x') ?>Tolak bukti</button>
      </form>
    <?php else: ?>
      <div class="note" style="margin:14px 0 0"><?= ico('ok') ?><span>Lunas. Akses paket sudah terbuka di akun siswa.</span></div>
    <?php endif; ?>
  </div>
</div>
