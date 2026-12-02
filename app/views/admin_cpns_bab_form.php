<?php $title = $b['id'] ? $b['judul'] : 'Bab baru'; ?>
<?= ui_head(h($title) . ($b['id'] ? ' ' . ((int)$b['aktif'] ? '<span class="badge hijau">Tampil</span>' : '<span class="badge">Disembunyikan</span>') : ''), [['Materi CPNS', 'admin/cpns/bab']], $b['id'] ? ui_btn(url('admin/cpns/soal?bab=' . $b['id']), 'Soal bab ini', 'db', 'ghost') . ui_btn(cu('materi/' . $b['slug']), 'Lihat di situs', 'external', 'ghost', 'target="_blank" rel="noopener"') : '', $b['id'] ? h($b['subtes']) . ($b['kelompok'] ? ' &middot; ' . h($b['kelompok']) : '') : '') ?>
<div class="cols c2" style="align-items:start">
<form class="box" method="post" action="<?= h(url('admin/cpns/bab/' . ($b['id'] ?: 'baru'))) ?>" data-hotkey>
  <?= csrf_field() ?>
  <div class="row"><div class="field grow"><label for="subtes">Subtes</label><select id="subtes" name="subtes"><?php foreach (CPNS_URUT as $k): ?><option <?= $b['subtes'] === $k ? 'selected' : '' ?>><?= $k ?></option><?php endforeach; ?></select></div>
  <div class="field grow"><label for="urut">Urutan</label><input type="number" id="urut" name="urut" value="<?= (int)$b['urut'] ?>"></div></div>
  <div class="field"><label for="judul">Judul bab</label><input type="text" id="judul" name="judul" value="<?= h($b['judul']) ?>" required></div>
  <div class="field"><label for="kelompok">Kelompok (opsional)</label><input type="text" id="kelompok" name="kelompok" value="<?= h($b['kelompok']) ?>" placeholder="Verbal, Numerik, Pilar negara, ..."></div>
  <div class="field"><label for="slug">Alamat (slug)</label><input type="text" id="slug" name="slug" value="<?= h($b['slug']) ?>" placeholder="otomatis dari judul"><div class="hint">Mengubah slug akan mengubah alamat halaman bab.</div></div>
  <div class="field"><label for="ringkas">Ringkasan satu kalimat</label><input type="text" id="ringkas" name="ringkas" value="<?= h($b['ringkas']) ?>" maxlength="255"></div>
  <div class="field"><label for="materi">Isi materi</label><textarea id="materi" name="materi" rows="24" style="font:500 .85rem/1.6 var(--m)"><?= h($b['materi']) ?></textarea>
  <div class="hint">Format: <code>## Judul</code>, <code>### Subjudul</code>, baris diawali <code>- </code> atau <code>1. </code> untuk daftar, <code>&gt; </code> untuk kotak tips, <code>**tebal**</code>, tabel dengan <code>| a | b |</code>, rumus di antara <code>$...$</code>, gambar <code>[img:nama.svg]</code>.</div></div>
  <label class="sw"><input type="checkbox" name="aktif" value="1" <?= (int)$b['aktif'] ? 'checked' : '' ?>><span>Tampilkan bab ini di situs</span></label>
  <div class="actbar"><span class="hint" style="margin:0">Ctrl+S untuk menyimpan</span><span class="sp"></span><button class="btn" type="submit"><?= ico('save') ?>Simpan bab</button></div>
</form>
<div class="box pv">
  <div class="pv-h"><span><?= ico('eye', 'mini') ?> Pratinjau materi (tersimpan)</span></div>
  <article class="materi"><?= cpns_md((string)$b['materi']) ?: '<p class="mute">Belum ada isi.</p>' ?></article>
</div>
</div>
