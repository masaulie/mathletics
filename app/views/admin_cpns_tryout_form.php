<?php $title = $t['id'] ? $t['judul'] : 'Tryout baru'; $tot = array_sum($kom); ?>
<?= ui_head(h($title) . ($t['id'] ? ' ' . ($t['status'] === 'aktif' ? '<span class="badge hijau">Aktif</span>' : '<span class="badge">Draft</span>') . ' ' . ((int)$t['premium'] ? '<span class="badge kuning">Premium</span>' : '<span class="badge biru">Gratis</span>') : ''), [['Tryout CPNS', 'admin/cpns/tryout']], $t['id'] ? ui_btn(cu('tryout'), 'Lihat di situs', 'external', 'ghost', 'target="_blank" rel="noopener"') : '', $t['id'] ? h($t['jenis']) . ' &middot; ' . (int)$t['durasi'] . ' menit &middot; ' . $tot . ' soal &middot; ' . count($sesi) . ' kali dikerjakan' : 'Setelah dibuat, tryout langsung diisi soal acak sesuai jenisnya.') ?>
<div class="cols c2" style="align-items:start">
<form class="box" method="post" action="<?= h(url('admin/cpns/tryout/' . ($t['id'] ?: 'baru'))) ?>" data-hotkey>
  <?= csrf_field() ?>
  <div class="card-h"><h3><?= ico('gear') ?>Pengaturan</h3></div>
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
  <label class="sw"><input type="checkbox" name="premium" value="1" <?= (int)$t['premium'] ? 'checked' : '' ?>><span>Khusus peserta Premium</span></label>
  <div class="actbar"><span class="sp"></span><button class="btn" type="submit"><?= ico('save') ?><?= $t['id'] ? 'Simpan' : 'Buat dan isi soal otomatis' ?></button></div>
</form>
<?php if ($t['id']): ?>
<form class="box" method="post" action="<?= h(url('admin/cpns/tryout/' . $t['id'] . '/susun')) ?>" data-confirm="Susun ulang soal tryout ini secara acak?">
  <?= csrf_field() ?>
  <div class="card-h"><h3><?= ico('layers') ?>Susunan soal</h3></div>
  <div class="mini-stats" style="margin-bottom:14px"><?php foreach (CPNS_URUT as $k): ?><div><b><?= $kom[$k] ?></b><span><?= $k ?> &middot; standar <?= CPNS_JUMLAH[$k] ?></span></div><?php endforeach; ?></div>
  <p class="hint" style="margin:-4px 0 12px">Ambang batas kelulusan hanya dinilai bila jumlahnya standar (30/35/45).</p>
  <div class="row">
    <?php foreach (CPNS_URUT as $k): ?><div class="field grow"><label for="j<?= $k ?>"><?= $k ?> (stok <?= (int)$stok[$k] ?>)</label><input type="number" id="j<?= $k ?>" name="<?= strtolower($k) ?>" value="<?= $kom[$k] ?: ($t['jenis'] === 'SKD' || $t['jenis'] === $k ? CPNS_JUMLAH[$k] : 0) ?>" min="0" max="200"></div><?php endforeach; ?>
  </div>
  <button class="btn dark sm" type="submit"><?= ico('refresh') ?>Susun ulang acak dari bank soal</button>
  <p class="hint">Soal diambil merata dari semua bab di tiap subtes. Soal contoh materi tidak dipakai.</p>
</form>
<?php endif; ?>
</div>
<?php if ($t['id']): ?>
<div class="box flush" style="margin-top:16px">
  <div class="card-h"><h3><?= ico('chart') ?>Hasil peserta (<?= count($sesi) ?>)</h3></div>
  <div class="scroll"><table class="tbl res">
    <thead><tr><th>Peserta</th><th>Mulai</th><th>TWK</th><th>TIU</th><th>TKP</th><th>Total</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($sesi as $r): ?>
      <tr><td data-l="Peserta"><a href="<?= h(url('admin/orang/' . $r['user_id'])) ?>"><?= h($r['nama']) ?></a></td><td data-l="Mulai"><?= h(tgl($r['mulai'], true)) ?></td>
      <td data-l="TWK"><?= $r['skor_twk'] ?? '-' ?></td><td data-l="TIU"><?= $r['skor_tiu'] ?? '-' ?></td><td data-l="TKP"><?= $r['skor_tkp'] ?? '-' ?></td><td data-l="Total"><b><?= $r['total'] ?? '-' ?></b></td>
      <td data-l="Status"><?= !$r['selesai'] ? '<span class="badge kuning">Mengerjakan</span>' : ($r['lulus'] === null ? '<span class="badge">Selesai</span>' : ((int)$r['lulus'] ? '<span class="badge hijau">Lolos</span>' : '<span class="badge merah">Belum lolos</span>')) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if (!$sesi): ?><?= ui_empty('chart', 'Belum ada yang mengerjakan') ?><?php endif; ?>
</div>
<?php endif; ?>
