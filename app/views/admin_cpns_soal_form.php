<?php
$baru = !$s['id'];
$title = $baru ? 'Tulis soal CPNS' : 'Soal CPNS #' . $s['id'];
$skor = array_pad(array_map('intval', explode(',', (string)($s['skor'] ?: '5,4,3,2,1'))), 5, 1);
$babNama = '';
$sub = '';
foreach ($babs as $b) if ((int)$b['id'] === (int)$s['bab_id']) { $babNama = $b['judul']; $sub = $b['subtes']; }
$aksi = '';
if ($nav) {
    $aksi = '<div class="nav-soal"><span class="mute" style="font-size:13px;margin-right:4px">' . $nav['ke'] . ' dari ' . $nav['dari'] . ' di bab ini</span>'
        . ($nav['prev'] ? ui_btn(url('admin/cpns/soal/' . $nav['prev']), '', 'left', 'ghost', 'title="Soal sebelumnya" aria-label="Soal sebelumnya"') : '')
        . ($nav['next'] ? ui_btn(url('admin/cpns/soal/' . $nav['next']), '', 'right', 'ghost', 'title="Soal berikutnya" aria-label="Soal berikutnya"') : '') . '</div>';
}
$sisip = ['a/b' => '$\frac{|}{}$', 'x²' => '$x^{|}$', '√' => '$\sqrt{|}$', '×' => '$\times$', '÷' => '$\div$', '%' => '$\%$', '≤' => '$\le$', '≥' => '$\ge$', 'Rumus' => '$|$', 'Tebal' => '**|**'];
?>
<?= ui_head(h($title) . ($baru ? '' : ' ' . ((int)$s['aktif'] ? '<span class="badge hijau">Aktif</span>' : '<span class="badge">Nonaktif</span>')), [['Bank soal CPNS', 'admin/cpns/soal'], ...($babNama !== '' ? [[$sub . ' · ' . $babNama, 'admin/cpns/soal?bab=' . $s['bab_id']]] : [])], $aksi, $s['kode'] ? 'Kode bawaan: ' . h($s['kode']) : '') ?>
<div class="builder">
  <form class="box" method="post" action="<?= h(url('admin/cpns/soal/' . ($s['id'] ?: 'baru'))) ?>" enctype="multipart/form-data" data-builder="server" data-pratinjau="<?= h(url('admin/cpns/soal/pratinjau')) ?>" data-hotkey>
    <?= csrf_field() ?>
    <div class="grid2">
      <div class="field"><label for="bab_id">Bab</label><select id="bab_id" name="bab_id" required><option value="">Pilih bab…</option><?php foreach (CPNS_URUT as $k): ?><optgroup label="<?= $k ?> · <?= h(CPNS_NAMA[$k]) ?>"><?php foreach ($babs as $b): if ($b['subtes'] !== $k) continue; ?><option value="<?= (int)$b['id'] ?>" data-sub="<?= h($b['subtes']) ?>" <?= (int)$b['id'] === (int)$s['bab_id'] ? 'selected' : '' ?>><?= h($b['judul']) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></div>
      <div class="field"><label>Tingkat kesulitan</label><div class="seg"><?php foreach ([1 => 'Mudah', 2 => 'Sedang', 3 => 'Sulit'] as $k => $l): ?><label><input type="radio" name="tingkat" value="<?= $k ?>" <?= (int)$s['tingkat'] === $k ? 'checked' : '' ?>><?= $l ?></label><?php endforeach; ?></div></div>
    </div>
    <div class="field">
      <label for="teks">Pertanyaan</label>
      <div class="mtb" aria-label="Sisipkan format"><?php foreach ($sisip as $l => $v): ?><button type="button" data-sisip="<?= h($v) ?>" title="Sisipkan <?= h($l) ?>"><?= h($l) ?></button><?php endforeach; ?></div>
      <textarea id="teks" name="teks" rows="6" required placeholder="Tulis soal. Rumus di antara $...$, gambar bawaan [img:nama.svg]."><?= h($s['teks']) ?></textarea>
    </div>
    <div class="field"><label for="gambar">Tambah gambar</label><input type="file" id="gambar" name="gambar" accept="image/png,image/jpeg,image/webp"><div class="hint">PNG, JPG, atau WEBP maksimal 2 MB. Ditempel di akhir teks soal saat disimpan.</div></div>
    <div class="field">
      <label><span class="kunci-only">Pilihan jawaban <span class="mute" style="font-weight:500">&middot; klik huruf untuk menandai kunci</span></span><span class="tkp-only">Pilihan jawaban <span class="mute" style="font-weight:500">&middot; TKP: beri skor 1–5, satu pilihan terbaik bernilai 5</span></span></label>
      <div class="opt-list">
        <?php foreach (['a', 'b', 'c', 'd', 'e'] as $i => $o): $K = strtoupper($o); ?>
          <div class="opt">
            <label class="key kunci-only" title="Jadikan kunci jawaban"><input type="radio" name="kunci" value="<?= $K ?>" <?= $s['kunci'] === $K ? 'checked' : '' ?>><span><?= $K ?></span></label>
            <span class="tkp-only key"><span style="cursor:default"><?= $K ?></span></span>
            <input type="text" name="opsi_<?= $o ?>" value="<?= h($s['opsi_' . $o]) ?>" placeholder="Pilihan <?= $K ?>" required aria-label="Pilihan <?= $K ?>">
            <select name="skor_<?= $o ?>" class="tkp-only" aria-label="Skor pilihan <?= $K ?>"><?php for ($v = 5; $v >= 1; $v--): ?><option value="<?= $v ?>" <?= $skor[$i] === $v ? 'selected' : '' ?>>Skor <?= $v ?></option><?php endfor; ?></select>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="field"><label for="pembahasan">Pembahasan</label><textarea id="pembahasan" name="pembahasan" rows="5" placeholder="Boleh pakai **tebal**, daftar dengan -, dan rumus."><?= h($s['pembahasan']) ?></textarea></div>
    <div class="row" style="gap:18px">
      <label class="sw"><input type="checkbox" name="aktif" value="1" <?= (int)$s['aktif'] ? 'checked' : '' ?>><span>Soal aktif</span></label>
      <label class="sw"><input type="checkbox" name="contoh" value="1" <?= (int)$s['contoh'] ? 'checked' : '' ?>><span>Jadikan contoh di halaman materi</span></label>
    </div>
    <p class="hint">Soal contoh tampil di halaman materi bab dan tidak dipakai di tryout acak.</p>
    <div class="actbar">
      <span class="hint" style="margin:0">Ctrl+S untuk menyimpan</span><span class="sp"></span>
      <a class="btn flat sm" href="<?= h(url('admin/cpns/soal' . ($s['bab_id'] ? '?bab=' . (int)$s['bab_id'] : ''))) ?>">Batal</a>
      <button class="btn ghost" type="submit" name="lanjut" value="baru"><?= ico('plus') ?>Simpan &amp; tulis lagi</button>
      <button class="btn" type="submit"><?= ico('save') ?>Simpan</button>
    </div>
  </form>
  <aside class="pv stack">
    <div class="box">
      <div class="pv-h"><span><?= ico('eye', 'mini') ?> Pratinjau seperti dilihat peserta</span></div>
      <div class="pv-card" id="pvBox"><p class="mute" style="margin:0">Memuat pratinjau…</p></div>
    </div>
    <?php if (!$baru): ?>
    <div class="box tight">
      <div class="card-h" style="margin-bottom:8px"><h3 style="font-size:13.5px">Pemakaian</h3></div>
      <?php if ($dipakai): ?>
        <div class="list"><?php foreach ($dipakai as $t): ?><a class="li" href="<?= h(url('admin/cpns/tryout/' . $t['id'])) ?>"><span class="lic"><?= ico('timer') ?></span><span class="lt"><b><?= h($t['judul']) ?></b></span><?= $t['status'] === 'aktif' ? '<span class="badge hijau">Aktif</span>' : '<span class="badge">Draft</span>' ?></a><?php endforeach; ?></div>
      <?php else: ?><p class="mute" style="margin:0;font-size:13px">Belum dipakai di tryout mana pun<?= (int)$s['contoh'] ? ' (soal contoh materi)' : '' ?>.</p><?php endif; ?>
      <p class="hint" style="margin:10px 0 0"><?= $dijawab ? 'Sudah dijawab ' . $dijawab . ' kali, jadi menghapus hanya menonaktifkan soal.' : 'Belum pernah dijawab peserta.' ?></p>
      <div style="margin-top:10px"><?= ui_post('admin/cpns/soal/' . $s['id'] . '/hapus', $dijawab ? 'Nonaktifkan soal' : 'Hapus soal', 'trash', 'danger', $dijawab ? 'Soal sudah pernah dijawab, jadi akan dinonaktifkan. Lanjutkan?' : 'Hapus soal ini?') ?></div>
    </div>
    <?php endif; ?>
  </aside>
</div>
