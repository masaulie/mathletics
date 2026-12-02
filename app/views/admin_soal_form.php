<?php
$baru = !$s['id'];
$title = $baru ? 'Tulis soal' : 'Soal #' . $s['id'];
$topikNama = '';
foreach ($topiks as $t) if ((int)$t['id'] === (int)$s['topik_id']) $topikNama = $t['nama'];
$aksi = '';
if ($nav) {
    $aksi = '<div class="nav-soal"><span class="mute" style="font-size:13px;margin-right:4px">' . $nav['ke'] . ' dari ' . $nav['dari'] . ' di topik ini</span>'
        . ($nav['prev'] ? ui_btn(url('admin/soal/' . $nav['prev']), '', 'left', 'ghost', 'title="Soal sebelumnya" aria-label="Soal sebelumnya"') : '')
        . ($nav['next'] ? ui_btn(url('admin/soal/' . $nav['next']), '', 'right', 'ghost', 'title="Soal berikutnya" aria-label="Soal berikutnya"') : '') . '</div>';
}
$sisip = ['a/b' => '$\frac{|}{}$', 'x²' => '$x^{|}$', '√' => '$\sqrt{|}$', '×' => '$\times$', '÷' => '$\div$', '≤' => '$\le$', '≥' => '$\ge$', '≠' => '$\ne$', 'π' => '$\pi$', '°' => '$^\circ$', 'Rumus' => '$|$'];
?>
<?= ui_head(h($title) . ($baru ? '' : ' ' . ((int)$s['aktif'] ? '<span class="badge hijau">Aktif</span>' : '<span class="badge">Nonaktif</span>')), [['Bank soal', 'admin/soal'], ...($topikNama !== '' ? [[$topikNama, 'admin/soal?topik=' . $s['topik_id']]] : [])], $aksi) ?>
<?php if ((int)($s['contoh'] ?? 0)): ?><div class="note info"><?= ico('info') ?><span>Ini soal contoh bawaan. Begitu disimpan, tanda "contoh" hilang dan soal dianggap milikmu.</span></div><?php endif; ?>
<div class="builder">
  <form class="box" method="post" action="<?= h(url('admin/soal/' . ($s['id'] ?: 'baru'))) ?>" data-builder="lokal" data-hotkey>
    <?= csrf_field() ?>
    <div class="grid2">
      <div class="field"><label for="topik_id">Topik</label><select id="topik_id" name="topik_id" required><option value="">Pilih topik…</option><?php foreach ($topiks as $t): ?><option value="<?= (int)$t['id'] ?>" <?= (int)$t['id'] === (int)$s['topik_id'] ? 'selected' : '' ?>><?= h($t['nama']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Tingkat kesulitan</label><div class="seg"><?php foreach ([1 => 'Mudah', 2 => 'Sedang', 3 => 'Sulit'] as $k => $l): ?><label><input type="radio" name="tingkat" value="<?= $k ?>" <?= (int)$s['tingkat'] === $k ? 'checked' : '' ?>><?= $l ?></label><?php endforeach; ?></div></div>
    </div>
    <div class="field">
      <label for="teks">Pertanyaan</label>
      <div class="mtb" aria-label="Sisipkan rumus"><?php foreach ($sisip as $l => $v): ?><button type="button" data-sisip="<?= h($v) ?>" title="Sisipkan <?= h($l) ?>"><?= h($l) ?></button><?php endforeach; ?></div>
      <textarea id="teks" name="teks" rows="5" required placeholder="Tulis soal. Rumus di antara tanda dolar, misalnya $2x+3=11$."><?= h($s['teks']) ?></textarea>
    </div>
    <div class="field">
      <label>Pilihan jawaban <span class="mute" style="font-weight:500">&middot; klik huruf untuk menandai kunci</span></label>
      <div class="opt-list">
        <?php foreach (['a', 'b', 'c', 'd'] as $o): $K = strtoupper($o); ?>
          <div class="opt"><label class="key" title="Jadikan kunci jawaban"><input type="radio" name="kunci" value="<?= $K ?>" <?= $s['kunci'] === $K ? 'checked' : '' ?> required><span><?= $K ?></span></label><input type="text" name="<?= $o ?>" value="<?= h($s[$o]) ?>" placeholder="Pilihan <?= $K ?>" required aria-label="Pilihan <?= $K ?>"></div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="field"><label for="pembahasan">Pembahasan</label><textarea id="pembahasan" name="pembahasan" rows="4" placeholder="Langkah penyelesaian yang tampil setelah siswa selesai mengerjakan."><?= h($s['pembahasan']) ?></textarea></div>
    <label class="sw"><input type="checkbox" name="aktif" value="1" <?= (int)$s['aktif'] ? 'checked' : '' ?>><span>Soal aktif (bisa dipilih di tes)</span></label>
    <div class="actbar">
      <span class="hint" style="margin:0">Ctrl+S untuk menyimpan</span><span class="sp"></span>
      <a class="btn flat sm" href="<?= h(url('admin/soal' . ($s['topik_id'] ? '?topik=' . (int)$s['topik_id'] : ''))) ?>">Batal</a>
      <button class="btn ghost" type="submit" name="lanjut" value="baru"><?= ico('plus') ?>Simpan &amp; tulis lagi</button>
      <button class="btn" type="submit"><?= ico('save') ?>Simpan</button>
    </div>
  </form>
  <aside class="pv stack">
    <div class="box">
      <div class="pv-h"><span><?= ico('eye', 'mini') ?> Pratinjau seperti dilihat siswa</span></div>
      <div class="pv-card" id="pvBox"></div>
    </div>
    <?php if (!$baru): ?>
    <div class="box tight">
      <div class="card-h" style="margin-bottom:8px"><h3 style="font-size:13.5px">Pemakaian</h3></div>
      <?php if ($dipakai): ?>
        <div class="list"><?php foreach ($dipakai as $t): ?><a class="li" href="<?= h(url('admin/tes/' . $t['id'])) ?>"><span class="lic"><?= ico('clipboard') ?></span><span class="lt"><b><?= h($t['judul']) ?></b></span><?= $t['status'] === 'aktif' ? '<span class="badge hijau">Aktif</span>' : '<span class="badge">Draft</span>' ?></a><?php endforeach; ?></div>
      <?php else: ?><p class="mute" style="margin:0;font-size:13px">Belum dipakai di tes mana pun.</p><?php endif; ?>
      <p class="hint" style="margin:10px 0 0"><?= $dijawab ? 'Sudah dijawab ' . $dijawab . ' kali, jadi menghapus hanya menonaktifkan soal.' : 'Belum pernah dijawab siswa.' ?></p>
      <div style="margin-top:10px"><?= ui_post('admin/soal/' . $s['id'] . '/hapus', $dijawab ? 'Nonaktifkan soal' : 'Hapus soal', 'trash', 'danger', $dijawab ? 'Soal sudah pernah dijawab, jadi akan dinonaktifkan. Lanjutkan?' : 'Hapus soal ini?') ?></div>
    </div>
    <?php endif; ?>
  </aside>
</div>
