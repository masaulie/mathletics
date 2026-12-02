<?php $title = $pt['judul']; $jn = ['modul' => 'Modul', 'worksheet' => 'Worksheet', 'kunci' => 'Kunci jawaban', 'slide' => 'Slide', 'lain' => 'Lainnya']; ?>
<?php
$aksi = '<div class="nav-soal">'
    . ($nav['prev'] ? ui_btn(url('admin/pertemuan/' . $nav['prev']), '', 'left', 'ghost', 'title="Pertemuan sebelumnya" aria-label="Pertemuan sebelumnya"') : '')
    . ($nav['next'] ? ui_btn(url('admin/pertemuan/' . $nav['next']), '', 'right', 'ghost', 'title="Pertemuan berikutnya" aria-label="Pertemuan berikutnya"') : '')
    . '</div>' . ui_post('admin/pertemuan/' . $pt['id'] . '/hapus', 'Hapus', 'trash', 'danger', 'Hapus pertemuan ini beserta semua berkasnya?');
?>
<?= ui_head(h($pt['judul']) . ' ' . ((int)$pt['terbuka'] ? '<span class="badge hijau">Dibuka</span>' : '<span class="badge">Tertutup</span>'), [['Paket & kelas', 'admin/paket'], [$paket['nama'] ?? 'Paket', 'admin/paket/' . $pt['paket_id'] . '?tab=materi']], $aksi, 'Pertemuan ke-' . (int)$pt['urut'] . ($pt['topik'] ? ' &middot; ' . h($pt['topik']) : '')) ?>
<div class="cols c2" style="align-items:start">
  <form class="box" method="post" action="<?= h(url('admin/pertemuan/' . $pt['id'])) ?>" data-hotkey>
    <?= csrf_field() ?>
    <div class="card-h"><h3><?= ico('edit') ?>Detail pertemuan</h3></div>
    <div class="grid2" style="grid-template-columns:90px 1fr">
      <div class="field"><label for="urut">Urutan</label><input type="number" id="urut" name="urut" min="1" value="<?= (int)$pt['urut'] ?>"></div>
      <div class="field"><label for="judul">Judul</label><input type="text" id="judul" name="judul" value="<?= h($pt['judul']) ?>" required></div>
    </div>
    <div class="field"><label for="topik">Topik</label><input type="text" id="topik" name="topik" value="<?= h($pt['topik']) ?>" placeholder="Misalnya: Persamaan linear satu variabel"></div>
    <div class="grid2">
      <div class="field"><label for="tanggal">Tanggal kelas</label><input type="date" id="tanggal" name="tanggal" value="<?= h($pt['tanggal']) ?>"></div>
      <div class="field"><label for="jam">Jam mulai</label><input type="time" id="jam" name="jam" value="<?= h($pt['jam']) ?>"></div>
    </div>
    <div class="field"><label for="tautan">Tautan kelas online</label><input type="url" id="tautan" name="tautan" value="<?= h($pt['tautan']) ?>" placeholder="https://meet.google.com/…"></div>
    <label class="sw" style="margin:6px 0 4px"><input type="checkbox" name="terbuka" value="1" <?= (int)$pt['terbuka'] ? 'checked' : '' ?>><span>Buka materi untuk siswa</span></label>
    <div class="actbar"><span class="sp"></span><button class="btn" type="submit"><?= ico('save') ?>Simpan</button></div>
  </form>
  <div class="stack">
    <div class="box">
      <div class="card-h"><h3><?= ico('folder') ?>Berkas materi</h3><span class="mute" style="font-size:13px"><?= count($berkas) ?> berkas</span></div>
      <div class="list">
      <?php foreach ($berkas as $b): ?>
        <div class="li"><span class="lic <?= (int)$b['tampil'] ? 'in' : '' ?>"><?= ico($b['url'] ? 'link' : 'file') ?></span>
          <span class="lt"><b><?= h($b['judul']) ?></b><small><?= h($jn[$b['jenis']] ?? 'Lainnya') ?> &middot; <?= $b['url'] ? 'tautan' : 'unggahan' ?><?= (int)$b['tampil'] ? '' : ' &middot; disembunyikan' ?></small></span>
          <span class="la">
            <a class="btn flat sm icon" href="<?= h(url('berkas/' . $b['id'])) ?>" target="_blank" rel="noopener" title="Buka" aria-label="Buka"><?= ico('external') ?></a>
            <?= ui_post('admin/berkas/' . $b['id'] . '/tampil', '', (int)$b['tampil'] ? 'eye' : 'lock', 'flat', '', [], (int)$b['tampil'] ? 'Sembunyikan dari siswa' : 'Tampilkan ke siswa') ?>
            <?= ui_post('admin/berkas/' . $b['id'] . '/hapus', '', 'trash', 'flat', 'Hapus berkas ini?', [], 'Hapus berkas') ?>
          </span></div>
      <?php endforeach; ?>
      </div>
      <?php if (!$berkas): ?><?= ui_empty('folder', 'Belum ada berkas', (int)$pt['terbuka'] ? 'Pertemuan ini sudah dibuka tapi siswa belum melihat materi apa pun.' : 'Tambahkan modul, worksheet, kunci, atau slide di bawah.') ?><?php endif; ?>
    </div>
    <form class="box" method="post" action="<?= h(url('admin/pertemuan/' . $pt['id'] . '/berkas')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="card-h"><h3><?= ico('upload') ?>Tambah berkas</h3></div>
      <div class="grid2">
        <div class="field"><label for="jenis">Jenis</label><select id="jenis" name="jenis"><?php foreach ($jn as $k => $l): ?><option value="<?= h($k) ?>"><?= h($l) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="bjudul">Judul tampilan</label><input type="text" id="bjudul" name="judul" placeholder="Modul 3 Aljabar"></div>
      </div>
      <div class="field"><label for="berkas">Unggah PDF atau gambar</label><input type="file" id="berkas" name="berkas" accept="application/pdf,image/png,image/jpeg"><div class="hint">Maksimal 25 MB.</div></div>
      <div class="field"><label for="url">atau tempel tautan</label><input type="url" id="url" name="url" placeholder="https://docs.google.com/presentation/…"></div>
      <button class="btn dark sm" type="submit"><?= ico('plus') ?>Tambah berkas</button>
    </form>
  </div>
</div>
