<?php
$baru = !$t['id'];
$title = $baru ? 'Tes baru' : $t['judul'];
$grup = [];
foreach ($soal as $s) $grup[(int)$s['topik_id']]['nama'] = $s['topik_nama'];
$aksi = $baru ? '' : ui_btn(url('admin/tes/' . $t['id'] . '/hasil'), 'Lihat hasil', 'chart', 'ghost');
?>
<?= ui_head(h($title), [['Tes', 'admin/tes']], $aksi) ?>
<form method="post" action="<?= h(url('admin/tes/' . ($t['id'] ?: 'baru'))) ?>" data-hotkey>
  <?= csrf_field() ?>
  <div class="cols c12" style="align-items:start">
    <div class="box" style="position:sticky;top:76px">
      <div class="card-h"><h3><?= ico('gear') ?>Pengaturan tes</h3></div>
      <div class="field"><label for="judul">Judul</label><input type="text" id="judul" name="judul" value="<?= h($t['judul']) ?>" required></div>
      <div class="field"><label>Tipe</label><div class="seg"><label><input type="radio" name="tipe" value="tryout" <?= $t['tipe'] !== 'diagnostik' ? 'checked' : '' ?>>Try-out</label><label><input type="radio" name="tipe" value="diagnostik" <?= $t['tipe'] === 'diagnostik' ? 'checked' : '' ?>>Diagnostik</label></div></div>
      <div class="grid2">
        <div class="field"><label for="durasi">Durasi (menit)</label><input type="number" id="durasi" name="durasi" min="5" max="240" value="<?= (int)$t['durasi'] ?>"></div>
        <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="draft" <?= $t['status'] === 'draft' ? 'selected' : '' ?>>Draft</option><option value="aktif" <?= $t['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option></select></div>
      </div>
      <div class="field"><label for="paket_id">Untuk pemegang paket</label><select id="paket_id" name="paket_id"><option value="">Semua siswa (tidak terikat paket)</option><?php foreach ($pakets as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)$t['paket_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= h($p['nama']) ?></option><?php endforeach; ?></select></div>
      <label class="sw" style="margin-bottom:6px"><input type="checkbox" name="publik" value="1" <?= (int)$t['publik'] ? 'checked' : '' ?>><span>Tes diagnostik gratis di situs publik</span></label>
      <div class="hint">Hanya satu tes diagnostik yang bisa publik; yang lama otomatis dilepas.</div>
      <hr class="sep">
      <div class="row" style="justify-content:space-between"><span style="font-weight:650"><span id="jmlPilih" class="num" style="font-size:20px"><?= count($dipilih) ?></span> soal dipilih</span><button class="btn" type="submit"><?= ico('save') ?>Simpan tes</button></div>
    </div>
    <div class="box">
      <div class="card-h"><h3><?= ico('db') ?>Pilih soal</h3><?= ui_btn(url('admin/soal/baru'), 'Tulis soal baru', 'plus', 'flat', 'target="_blank" rel="noopener"') ?></div>
      <div class="toolbar">
        <div class="sbox"><?= ico('search') ?><input type="search" placeholder="Saring soal…" data-saring="#pickL" aria-label="Saring soal"></div>
        <select data-saring-topik aria-label="Saring topik"><option value="">Semua topik</option><?php foreach ($grup as $gid => $g): ?><option value="<?= $gid ?>"><?= h($g['nama']) ?></option><?php endforeach; ?></select>
      </div>
      <div class="pick-l" id="pickL">
        <?php $last = null; foreach ($soal as $s): $gid = (int)$s['topik_id']; if ($last !== $gid): $last = $gid; ?>
          <div class="pick-g" data-grup="<?= $gid ?>"><span><?= h($s['topik_nama']) ?> <span class="mute" data-n-grup="<?= $gid ?>"></span></span><button type="button" class="btn flat sm" data-pilih-grup="<?= $gid ?>">Pilih/lepas semua</button></div>
        <?php endif; ?>
          <label class="pick-r" data-topik="<?= $gid ?>" data-teks="<?= h(mb_strtolower($s['teks'])) ?>"><input type="checkbox" name="soal[]" value="<?= (int)$s['id'] ?>" <?= in_array((int)$s['id'], $dipilih, true) ? 'checked' : '' ?>><span class="pm math"><?= h(soal_cuplik($s['teks'], 220)) ?><small class="mute" style="display:block;font-size:12px;margin-top:2px">#<?= (int)$s['id'] ?> &middot; kunci <?= h($s['kunci']) ?><?= (int)$s['contoh'] ? ' &middot; contoh bawaan' : '' ?></small></span><?= ui_tingkat((int)$s['tingkat']) ?></label>
        <?php endforeach; ?>
        <?php if (!$soal): ?><?= ui_empty('db', 'Bank soal masih kosong', '', ui_btn(url('admin/soal/baru'), 'Tulis soal', 'plus', '')) ?><?php endif; ?>
      </div>
      <p class="hint">Hanya soal aktif yang tampil. Urutan di tes mengikuti topik, lalu nomor soal.</p>
    </div>
  </div>
</form>
