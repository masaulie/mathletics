<?php
$title = $s['id'] ? 'Ubah soal CPNS' : 'Soal CPNS baru';
$subBab = [];
foreach ($babs as $b) $subBab[(int)$b['id']] = $b['subtes'];
$skor = array_pad(array_map('intval', explode(',', (string)($s['skor'] ?: '5,4,3,2,1'))), 5, 1);
?>
<a href="<?= h(url('admin/cpns/soal' . ($s['bab_id'] ? '?bab=' . (int)$s['bab_id'] : ''))) ?>" class="mute" style="text-decoration:none">&larr; Bank soal CPNS</a>
<h1 style="margin-top:12px"><?= h($title) ?></h1>
<?= flash_html($err) ?>
<div class="cols c2" style="align-items:start">
<form class="box" method="post" action="<?= h(url('admin/cpns/soal/' . ($s['id'] ?: 'baru'))) ?>" enctype="multipart/form-data" id="soalForm">
  <?= csrf_field() ?>
  <p class="hint">Rumus di antara tanda dolar, misalnya <code>$\frac{3}{4}$</code>. Gambar bawaan: <code>[img:nama.svg]</code>. Pembahasan boleh pakai format materi (<code>**tebal**</code>, daftar).</p>
  <div class="row">
    <div class="field grow"><label for="bab_id">Bab</label><select id="bab_id" name="bab_id"><?php foreach ($babs as $b): ?><option value="<?= (int)$b['id'] ?>" data-sub="<?= h($b['subtes']) ?>" <?= (int)$b['id'] === (int)$s['bab_id'] ? 'selected' : '' ?>><?= h($b['subtes'] . ' · ' . $b['judul']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="tingkat">Tingkat</label><select id="tingkat" name="tingkat"><?php foreach ([1 => 'Mudah', 2 => 'Sedang', 3 => 'Sulit'] as $k => $l): ?><option value="<?= $k ?>" <?= (int)$s['tingkat'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="field"><label for="teks">Soal</label><textarea id="teks" name="teks" rows="5" required><?= h($s['teks']) ?></textarea></div>
  <div class="field"><label for="gambar">Tambah gambar (PNG/JPG/WEBP, maks 2 MB)</label><input type="file" id="gambar" name="gambar" accept="image/png,image/jpeg,image/webp"><div class="hint">Gambar ditempel di akhir teks soal.</div></div>
  <?php foreach (['a', 'b', 'c', 'd', 'e'] as $i => $o): ?>
    <div class="field opsi-row"><label for="o<?= $o ?>">Pilihan <?= strtoupper($o) ?></label>
      <div class="row" style="flex-wrap:nowrap"><input type="text" id="o<?= $o ?>" name="opsi_<?= $o ?>" value="<?= h($s['opsi_' . $o]) ?>" required class="grow">
      <select name="skor_<?= $o ?>" class="tkp-only" aria-label="Skor pilihan <?= strtoupper($o) ?>" style="width:84px"><?php for ($v = 5; $v >= 1; $v--): ?><option value="<?= $v ?>" <?= $skor[$i] === $v ? 'selected' : '' ?>><?= $v ?></option><?php endfor; ?></select></div>
    </div>
  <?php endforeach; ?>
  <div class="field kunci-only"><label for="kunci">Kunci jawaban</label><select id="kunci" name="kunci"><?php foreach (['A', 'B', 'C', 'D', 'E'] as $k): ?><option <?= $s['kunci'] === $k ? 'selected' : '' ?>><?= $k ?></option><?php endforeach; ?></select></div>
  <p class="hint tkp-only">TKP: beri skor 1 sampai 5 untuk tiap pilihan. Satu pilihan terbaik bernilai 5.</p>
  <div class="field"><label for="pembahasan">Pembahasan</label><textarea id="pembahasan" name="pembahasan" rows="5"><?= h($s['pembahasan']) ?></textarea></div>
  <div class="field"><label class="check"><input type="checkbox" name="contoh" value="1" <?= (int)$s['contoh'] ? 'checked' : '' ?>><span>Tampilkan sebagai contoh soal di halaman materi (tidak dipakai di tryout acak)</span></label></div>
  <div class="field"><label class="check"><input type="checkbox" name="aktif" value="1" <?= (int)$s['aktif'] ? 'checked' : '' ?>><span>Soal aktif</span></label></div>
  <button class="btn" type="submit">Simpan</button>
</form>
<div class="stack">
  <?php if ($pratinjau): ?>
  <div class="box">
    <h3>Pratinjau</h3>
    <div class="qtext"><?= $pratinjau['teks'] ?></div>
    <ul class="opsi static"><?php foreach ($pratinjau['opsi'] as $k => $o): ?><li><div class="op <?= $k === $pratinjau['benar'] ? 'benar' : '' ?>"><span class="k"><?= $k ?></span><span class="ot"><?= $o ?></span><?php if (isset($pratinjau['skor'])): ?><em class="sk"><?= (int)$pratinjau['skor'][$k] ?></em><?php endif; ?></div></li><?php endforeach; ?></ul>
    <div class="bahas" style="display:block"><b>Pembahasan.</b> <?= $pratinjau['bahas'] ?></div>
  </div>
  <form method="post" action="<?= h(url('admin/cpns/soal/' . $s['id'] . '/hapus')) ?>" data-confirm="Hapus soal ini?"><?= csrf_field() ?><button class="btn danger sm" type="submit">Hapus soal</button></form>
  <?php endif; ?>
</div>
</div>
<script>
(function(){var sel=document.getElementById('bab_id');function upd(){var t=sel.options[sel.selectedIndex].getAttribute('data-sub')==='TKP';document.querySelectorAll('.tkp-only').forEach(function(e){e.style.display=t?'':'none'});document.querySelectorAll('.kunci-only').forEach(function(e){e.style.display=t?'none':''});}sel.addEventListener('change',upd);upd();})();
</script>
