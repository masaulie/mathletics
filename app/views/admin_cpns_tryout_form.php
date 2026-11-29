<?php $title = $t['id'] ? $t['judul'] : 'Tryout baru'; ?>
<a href="<?= h(url('admin/cpns/tryout')) ?>" class="mute" style="text-decoration:none">&larr; Tryout CPNS</a>
<h1 style="margin-top:12px"><?= h($title) ?></h1>
<?= flash_html($err) ?>
<div class="cols c2" style="align-items:start">
<form class="box" method="post" action="<?= h(url('admin/cpns/tryout/' . ($t['id'] ?: 'baru'))) ?>">
  <?= csrf_field() ?>
  <div class="field"><label for="judul">Judul</label><input type="text" id="judul" name="judul" value="<?= h($t['judul']) ?>" required></div>
  <div class="row">
    <div class="field grow"><label for="jenis">Jenis</label><select id="jenis" name="jenis"><?php foreach (['SKD' => 'SKD lengkap (110 soal)', 'TWK' => 'Mini TWK', 'TIU' => 'Mini TIU', 'TKP' => 'Mini TKP'] as $k => $l): ?><option value="<?= $k ?>" <?= $t['jenis'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <div class="field grow"><label for="durasi">Durasi (menit)</label><input type="number" id="durasi" name="durasi" value="<?= (int)$t['durasi'] ?>" min="5" max="300"></div>
  </div>
  <div class="field"><label for="deskripsi">Deskripsi singkat</label><input type="text" id="deskripsi" name="deskripsi" value="<?= h($t['deskripsi']) ?>" maxlength="255"></div>
  <div class="row">
    <div class="field grow"><label for="status">Status</label><select id="status" name="status"><option value="aktif" <?= $t['status'] === 'aktif' ? 'selected' : '' ?>>Aktif (tampil)</option><option value="draft" <?= $t['status'] === 'draft' ? 'selected' : '' ?>>Draft (disembunyikan)</option></select></div>
    <div class="field grow"><label for="urut">Urutan</label><input type="number" id="urut" name="urut" value="<?= (int)$t['urut'] ?>"></div>
  </div>
  <div class="field"><label for="slug">Slug</label><input type="text" id="slug" name="slug" value="<?= h($t['slug']) ?>" placeholder="otomatis dari judul"></div>
  <div class="field"><label class="check"><input type="checkbox" name="premium" value="1" <?= (int)$t['premium'] ? 'checked' : '' ?>><span>Khusus peserta Premium</span></label></div>
  <button class="btn" type="submit"><?= $t['id'] ? 'Simpan' : 'Buat dan isi soal otomatis' ?></button>
</form>
<?php if ($t['id']): ?>
<form class="box" method="post" action="<?= h(url('admin/cpns/tryout/' . $t['id'] . '/susun')) ?>" data-confirm="Susun ulang soal tryout ini secara acak?">
  <?= csrf_field() ?>
  <h3>Susunan soal</h3>
  <p class="mute">Sekarang: TWK <?= $kom['TWK'] ?> &middot; TIU <?= $kom['TIU'] ?> &middot; TKP <?= $kom['TKP'] ?> soal. Ambang batas hanya dinilai bila jumlahnya standar (30/35/45).</p>
  <div class="row">
    <?php foreach (CPNS_URUT as $k): ?><div class="field grow"><label for="j<?= $k ?>"><?= $k ?> (stok <?= (int)$stok[$k] ?>)</label><input type="number" id="j<?= $k ?>" name="<?= strtolower($k) ?>" value="<?= $kom[$k] ?: ($t['jenis'] === 'SKD' || $t['jenis'] === $k ? CPNS_JUMLAH[$k] : 0) ?>" min="0" max="200"></div><?php endforeach; ?>
  </div>
  <button class="btn dark sm" type="submit">Susun ulang acak dari bank soal</button>
  <p class="hint">Soal diambil merata dari semua bab di tiap subtes. Soal contoh materi tidak dipakai.</p>
</form>
<?php endif; ?>
</div>
<?php if ($t['id']): ?>
<div class="box" style="margin-top:16px">
  <h3>Hasil peserta (<?= count($sesi) ?>)</h3>
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Peserta</th><th>Mulai</th><th>TWK</th><th>TIU</th><th>TKP</th><th>Total</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($sesi as $r): ?>
      <tr><td data-l="Peserta"><a href="<?= h(url('admin/cpns/peserta/' . $r['user_id'])) ?>"><?= h($r['nama']) ?></a></td><td data-l="Mulai"><?= h(tgl($r['mulai'], true)) ?></td>
      <td data-l="TWK"><?= $r['skor_twk'] ?? '-' ?></td><td data-l="TIU"><?= $r['skor_tiu'] ?? '-' ?></td><td data-l="TKP"><?= $r['skor_tkp'] ?? '-' ?></td><td data-l="Total"><b><?= $r['total'] ?? '-' ?></b></td>
      <td data-l="Status"><?= !$r['selesai'] ? '<span class="badge kuning">Mengerjakan</span>' : ($r['lulus'] === null ? '<span class="badge">Selesai</span>' : ((int)$r['lulus'] ? '<span class="badge hijau">Lolos</span>' : '<span class="badge merah">Belum lolos</span>')) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if (!$sesi): ?><p class="mute" style="margin:0">Belum ada yang mengerjakan.</p><?php endif; ?>
</div>
<?php endif; ?>
