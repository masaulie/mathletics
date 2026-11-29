<?php $title = $b['id'] ? 'Ubah bab' : 'Bab baru'; ?>
<a href="<?= h(url('admin/cpns/bab')) ?>" class="mute" style="text-decoration:none">&larr; Materi CPNS</a>
<h1 style="margin-top:12px"><?= h($title) ?></h1>
<?= flash_html($err) ?>
<div class="cols c2" style="align-items:start">
<form class="box" method="post" action="<?= h(url('admin/cpns/bab/' . ($b['id'] ?: 'baru'))) ?>">
  <?= csrf_field() ?>
  <div class="row"><div class="field grow"><label for="subtes">Subtes</label><select id="subtes" name="subtes"><?php foreach (CPNS_URUT as $k): ?><option <?= $b['subtes'] === $k ? 'selected' : '' ?>><?= $k ?></option><?php endforeach; ?></select></div>
  <div class="field grow"><label for="urut">Urutan</label><input type="number" id="urut" name="urut" value="<?= (int)$b['urut'] ?>"></div></div>
  <div class="field"><label for="judul">Judul bab</label><input type="text" id="judul" name="judul" value="<?= h($b['judul']) ?>" required></div>
  <div class="field"><label for="kelompok">Kelompok (opsional)</label><input type="text" id="kelompok" name="kelompok" value="<?= h($b['kelompok']) ?>" placeholder="Verbal, Numerik, Pilar negara, ..."></div>
  <div class="field"><label for="slug">Alamat (slug)</label><input type="text" id="slug" name="slug" value="<?= h($b['slug']) ?>" placeholder="otomatis dari judul"><div class="hint">Mengubah slug akan mengubah alamat halaman bab.</div></div>
  <div class="field"><label for="ringkas">Ringkasan satu kalimat</label><input type="text" id="ringkas" name="ringkas" value="<?= h($b['ringkas']) ?>" maxlength="255"></div>
  <div class="field"><label for="materi">Isi materi</label><textarea id="materi" name="materi" rows="24" style="font:500 .85rem/1.6 var(--m)"><?= h($b['materi']) ?></textarea>
  <div class="hint">Format: <code>## Judul</code>, <code>### Subjudul</code>, baris diawali <code>- </code> atau <code>1. </code> untuk daftar, <code>&gt; </code> untuk kotak tips, <code>**tebal**</code>, tabel dengan <code>| a | b |</code>, rumus di antara <code>$...$</code>, gambar <code>[img:nama.svg]</code>.</div></div>
  <div class="field"><label class="check"><input type="checkbox" name="aktif" value="1" <?= (int)$b['aktif'] ? 'checked' : '' ?>><span>Tampilkan bab ini di situs</span></label></div>
  <button class="btn" type="submit">Simpan bab</button>
  <?php if ($b['id']): ?><a class="btn ghost" href="<?= h(cu('materi/' . $b['slug'])) ?>" target="_blank" rel="noopener">Lihat halaman</a><?php endif; ?>
</form>
<div class="box">
  <h3>Pratinjau</h3>
  <article class="materi"><?= cpns_md((string)$b['materi']) ?: '<p class="mute">Belum ada isi.</p>' ?></article>
</div>
</div>
