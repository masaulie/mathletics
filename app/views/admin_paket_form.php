<?php
$baru = !$p['id'];
$title = $baru ? 'Paket baru' : $p['nama'];
$tipe = ['kelas' => 'Kelas', 'tes' => 'Tes dan try-out', 'mandiri' => 'Belajar mandiri'];
if (!$baru) {
    $aksi = ui_btn(url('paket/' . $p['slug']), 'Lihat halaman jual', 'external', 'ghost', 'target="_blank" rel="noopener"')
        . '<form method="post" action="' . h(url('admin/pratinjau/mulai')) . '" class="inline">' . csrf_field() . '<input type="hidden" name="mode" value="siswa"><input type="hidden" name="paket[]" value="' . (int)$p['id'] . '"><button class="btn ghost sm" type="submit">' . ico('eye') . 'Pratinjau sebagai siswa</button></form>';
    $sub = ($p['status'] === 'aktif' ? '<span class="badge hijau">Dijual</span>' : '<span class="badge">Draft</span>') . ' &nbsp;' . h($tipe[$p['tipe']] ?? $p['tipe']) . ' &middot; ' . h(rupiah($p['harga'])) . ($p['kuota'] !== null ? ' &middot; ' . (int)$st['terpakai'] . '/' . (int)$p['kuota'] . ' kursi' : '');
}
?>
<?= ui_head(h($title), [['Paket & kelas', 'admin/paket']], $baru ? '' : $aksi, $baru ? 'Isi data paket. Setelah disimpan kamu bisa menambah pertemuan, materi, dan tes.' : $sub) ?>
<?php if (!$baru): ?>
<div class="kpis">
  <a class="kpi in" href="<?= h(url('admin/paket/' . $p['id'] . '?tab=siswa')) ?>"><span class="ki"><?= ico('users') ?></span><span><span class="kl">Siswa pemegang akses</span><span class="kv"><?= $st['pemegang'] ?></span><span class="ks"><?= $st['menunggu'] ? $st['menunggu'] . ' bukti bayar menunggu' : 'tidak ada yang menunggu' ?></span></span></a>
  <a class="kpi ok" href="<?= h(url('admin/paket/' . $p['id'] . '?tab=materi')) ?>"><span class="ki"><?= ico('bookopen') ?></span><span><span class="kl">Pertemuan dibuka</span><span class="kv"><?= $st['terbuka'] ?>/<?= $st['pertemuan'] ?></span><span class="ks"><?= $st['berkas'] ?> berkas materi tampil</span></span></a>
  <a class="kpi wr" href="<?= h(url('admin/paket/' . $p['id'] . '?tab=tes')) ?>"><span class="ki"><?= ico('clipboard') ?></span><span><span class="kl">Tes khusus paket</span><span class="kv"><?= $st['tes'] ?></span><span class="ks">tes diagnostik umum ikut tampil</span></span></a>
</div>
<?= ui_tabs([
    'materi' => ['Pertemuan & materi', url('admin/paket/' . $p['id'] . '?tab=materi'), $st['pertemuan']],
    'tes' => ['Tes', url('admin/paket/' . $p['id'] . '?tab=tes'), $st['tes']],
    'siswa' => ['Siswa', url('admin/paket/' . $p['id'] . '?tab=siswa'), $st['pemegang']],
    'info' => ['Pengaturan paket', url('admin/paket/' . $p['id'] . '?tab=info'), null],
], $tab) ?>
<?php endif; ?>

<?php if ($tab === 'materi'): ?>
  <div class="row" style="justify-content:space-between;margin-bottom:12px">
    <p class="mute" style="margin:0;font-size:13.5px">Siswa hanya melihat pertemuan yang saklarnya <b>dibuka</b>. Jadwal tampil di halaman Jadwal siswa.</p>
    <form method="post" action="<?= h(url('admin/pertemuan/tambah')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="paket_id" value="<?= (int)$p['id'] ?>"><button class="btn sm" type="submit"><?= ico('plus') ?>Tambah pertemuan</button></form>
  </div>
  <div class="box flush">
    <?php if ($pertemuan): ?>
    <div class="scroll"><table class="tbl res">
      <thead><tr><th class="w">#</th><th>Pertemuan</th><th>Jadwal</th><th>Materi</th><th>Dibuka</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($pertemuan as $r): $kosong = (int)$r['terbuka'] && !(int)$r['tampil']; ?>
        <tr>
          <td class="w num mute"><?= (int)$r['urut'] ?></td>
          <td data-l="Pertemuan"><a href="<?= h(url('admin/pertemuan/' . $r['id'])) ?>"><?= h($r['judul']) ?></a><small><?= h($r['topik'] ?: 'Topik belum diisi') ?></small></td>
          <td data-l="Jadwal"><?= $r['tanggal'] ? h(tgl($r['tanggal'])) . ($r['jam'] ? ' &middot; ' . h($r['jam']) : '') : '<span class="badge kuning">belum dijadwalkan</span>' ?><?= $r['tautan'] ? '<small>' . ico('link', 'mini') . ' tautan kelas ada</small>' : '' ?></td>
          <td data-l="Materi"><?= (int)$r['tampil'] ?> berkas<?= (int)$r['jml'] > (int)$r['tampil'] ? ' <small>' . ((int)$r['jml'] - (int)$r['tampil']) . ' disembunyikan</small>' : '' ?><?= $kosong ? ' <span class="badge merah">kosong</span>' : '' ?></td>
          <td data-l="Dibuka"><?= ui_switch('admin/pertemuan/' . $r['id'] . '/buka', (bool)(int)$r['terbuka'], '', 'nilai') ?></td>
          <td class="w r"><?= ui_btn(url('admin/pertemuan/' . $r['id']), 'Kelola', 'edit', 'ghost') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php else: ?>
      <?= ui_empty('bookopen', 'Belum ada pertemuan', 'Tambahkan pertemuan, isi jadwal dan berkas materinya, lalu buka untuk siswa.') ?>
    <?php endif; ?>
  </div>

<?php elseif ($tab === 'tes'): ?>
  <div class="row" style="justify-content:space-between;margin-bottom:12px">
    <p class="mute" style="margin:0;font-size:13.5px">Tes yang terikat paket ini hanya muncul untuk pemegang akses.</p>
    <?= ui_btn(url('admin/tes/baru?paket=' . $p['id']), 'Tes baru untuk paket ini', 'plus', '') ?>
  </div>
  <div class="box flush">
    <?php if ($tes): ?>
    <div class="scroll"><table class="tbl res">
      <thead><tr><th>Tes</th><th class="r">Soal</th><th>Durasi</th><th>Status</th><th class="r">Hasil</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($tes as $t): ?>
        <tr><td data-l="Tes"><a href="<?= h(url('admin/tes/' . $t['id'])) ?>"><?= h($t['judul']) ?></a><small><?= h($t['tipe']) ?></small></td><td data-l="Soal" class="r num"><?= (int)$t['jumlah'] ?></td><td data-l="Durasi"><?= (int)$t['durasi'] ?> menit</td>
        <td data-l="Status"><?= $t['status'] === 'aktif' ? '<span class="badge hijau">Aktif</span>' : '<span class="badge">Draft</span>' ?></td><td data-l="Hasil" class="r"><a href="<?= h(url('admin/tes/' . $t['id'] . '/hasil')) ?>"><?= (int)$t['selesai'] ?></a></td>
        <td class="w r"><?= ui_btn(url('admin/tes/' . $t['id']), 'Ubah', 'edit', 'ghost') ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php else: ?><?= ui_empty('clipboard', 'Belum ada tes khusus paket ini') ?><?php endif; ?>
  </div>

<?php elseif ($tab === 'siswa'): ?>
  <div class="cols c21" style="align-items:start">
    <div class="box flush">
      <div class="card-h"><h3>Pemegang akses</h3></div>
      <?php if ($siswa): ?>
      <div class="scroll"><table class="tbl res">
        <thead><tr><th>Nama</th><th>Sejak</th><th>Terakhir masuk</th></tr></thead>
        <tbody>
        <?php foreach ($siswa as $u): ?>
          <tr><td data-l="Nama"><a href="<?= h(url('admin/orang/' . $u['id'])) ?>"><?= h($u['nama']) ?></a><small><?= h($u['hp']) ?></small></td><td data-l="Sejak"><?= h(tgl($u['sejak'])) ?></td><td data-l="Terakhir masuk"><?= h($u['terakhir_masuk'] ? tgl($u['terakhir_masuk'], true) : 'belum pernah') ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?><?= ui_empty('users', 'Belum ada siswa', 'Siswa mendapat akses setelah pembayarannya dikonfirmasi, atau lewat "Beri akses" di profil siswa.') ?><?php endif; ?>
    </div>
    <div class="box">
      <div class="card-h"><h3>Pendaftaran berjalan</h3><a class="more" href="<?= h(url('admin/pendaftaran?status=semua')) ?>">Semua</a></div>
      <div class="list">
      <?php foreach ($daftar as $r): ?>
        <a class="li" href="<?= h(url('admin/pendaftaran/' . $r['id'])) ?>"><span class="lt"><b><?= h($r['nama_anak']) ?></b><small><?= h($r['nama_ortu']) ?> &middot; <?= h(tgl($r['diperbarui'])) ?></small></span><?= badge($r['status']) ?></a>
      <?php endforeach; ?>
      </div>
      <?php if (!$daftar): ?><p class="mute" style="margin:0;font-size:13.5px">Tidak ada pendaftaran yang berjalan.</p><?php endif; ?>
    </div>
  </div>

<?php else: ?>
  <form class="box" method="post" action="<?= h(url('admin/paket/' . ($p['id'] ?: 'baru'))) ?>" style="max-width:760px" data-hotkey>
    <?= csrf_field() ?>
    <div class="fsec">
      <h3>Identitas</h3>
      <div class="field"><label for="nama">Nama paket</label><input type="text" id="nama" name="nama" value="<?= h($p['nama']) ?>" required></div>
      <div class="grid2">
        <div class="field"><label for="tipe">Tipe</label><select id="tipe" name="tipe"><?php foreach ($tipe as $k => $l): ?><option value="<?= h($k) ?>" <?= $p['tipe'] === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="jenjang_id">Jenjang</label><select id="jenjang_id" name="jenjang_id"><?php foreach ($jenjang as $j): ?><option value="<?= (int)$j['id'] ?>" <?= (int)$j['id'] === (int)$p['jenjang_id'] ? 'selected' : '' ?>><?= h($j['nama']) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="field"><label for="slug">Alamat halaman</label><input type="text" id="slug" name="slug" value="<?= h($p['slug']) ?>" placeholder="otomatis dari nama"><div class="hint">mathletics.id/paket/<b><?= h($p['slug'] ?: '…') ?></b></div></div>
    </div>
    <div class="fsec">
      <h3>Halaman jual</h3>
      <div class="field"><label for="ringkas">Ringkasan satu kalimat</label><input type="text" id="ringkas" name="ringkas" value="<?= h($p['ringkas']) ?>"></div>
      <div class="field"><label for="deskripsi">Isi paket</label><textarea id="deskripsi" name="deskripsi" rows="6"><?= h($p['deskripsi']) ?></textarea><div class="hint">Satu poin per baris. Tampil sebagai daftar centang.</div></div>
      <div class="field"><label for="jadwal">Keterangan jadwal</label><input type="text" id="jadwal" name="jadwal" value="<?= h($p['jadwal']) ?>" placeholder="Malam hari, 18.30–20.00"></div>
    </div>
    <div class="fsec">
      <h3>Harga &amp; kuota</h3>
      <div class="grid3">
        <div class="field"><label for="harga">Harga (Rp)</label><input type="text" id="harga" name="harga" inputmode="numeric" value="<?= h($p['harga']) ?>"></div>
        <div class="field"><label for="harga_normal">Harga coret</label><input type="text" id="harga_normal" name="harga_normal" inputmode="numeric" value="<?= h($p['harga_normal']) ?>" placeholder="opsional"></div>
        <div class="field"><label for="kuota">Kuota kursi</label><input type="number" id="kuota" name="kuota" min="0" value="<?= h($p['kuota']) ?>" placeholder="tanpa batas"></div>
      </div>
    </div>
    <div class="fsec">
      <h3>Status</h3>
      <div class="seg"><label><input type="radio" name="status" value="draft" <?= $p['status'] !== 'aktif' ? 'checked' : '' ?>>Draft (disembunyikan)</label><label><input type="radio" name="status" value="aktif" <?= $p['status'] === 'aktif' ? 'checked' : '' ?>>Dijual (tampil &amp; bisa didaftar)</label></div>
    </div>
    <div class="actbar"><span class="hint" style="margin:0">Ctrl+S untuk menyimpan</span><span class="sp"></span><?php if (!$baru): ?><a class="btn flat sm" href="<?= h(url('admin/paket/' . $p['id'])) ?>">Batal</a><?php endif; ?><button class="btn" type="submit"><?= ico('save') ?>Simpan paket</button></div>
  </form>
<?php endif; ?>
