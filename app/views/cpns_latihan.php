<?php
$title = 'Latihan ' . $b['judul'];
$tkp = $b['subtes'] === 'TKP';
$label = $set ? 'Latihan ' . $set . ' dari ' . $jmlSet : 'Semua soal';
?>
<section class="ls w-<?= h($unit['warna']) ?>">
  <header class="ls-top">
    <a class="ls-tutup" href="<?= h($kembali) ?>" aria-label="Keluar dari latihan"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg></a>
    <div class="ls-bar" role="progressbar" aria-valuemin="0" aria-valuemax="<?= count($data) ?>" aria-valuenow="0" id="lsBar"><i></i></div>
    <span class="ls-runtun" id="lsRuntun" aria-live="polite"></span>
  </header>

  <div class="ls-isi">
    <p class="ls-bab"><span class="ls-kode"><?= h($b['subtes']) ?></span><?= h($b['judul']) ?> &middot; <?= h($label) ?><?= $ulang ? ' &middot; ulangi yang salah' : '' ?></p>

    <?php if (!$data): ?>
      <div class="ls-kosong"><h1>Soal untuk bab ini sedang disiapkan.</h1><p>Coba langkah lain dulu ya.</p><a class="jbtn" href="<?= h($kembali) ?>">Kembali ke jalur belajar</a></div>
    <?php else: ?>
    <div id="lsSoal" aria-live="polite">
      <h1 class="ls-perintah"><?= $tkp ? 'Pilih sikap yang paling ideal' : 'Pilih jawaban yang paling tepat' ?></h1>
      <div class="ls-teks" id="lsTeks"></div>
      <ul class="ls-opsi" id="lsOpsi"></ul>
    </div>

    <div class="ls-akhir" id="lsAkhir" hidden>
      <div class="ls-piala" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="64" height="64" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4h10v5a5 5 0 01-10 0z"/><path d="M17 5h3v2a3 3 0 01-3 3M7 5H4v2a3 3 0 003 3"/><path d="M12 14v4M8 21h8M9.5 18h5"/></svg>
        <i></i><i></i><i></i><i></i><i></i><i></i>
      </div>
      <h1 id="lsJudulAkhir">Langkah selesai!</h1>
      <p id="lsKetAkhir"></p>
      <div class="ls-hasil">
        <div class="h1"><small>Akurasi</small><b id="lsAkurasi">0%</b></div>
        <div class="h2"><small><?= $tkp ? 'Rata-rata skor' : 'Benar' ?></small><b id="lsBenar">0</b></div>
        <div class="h3"><small>Waktu</small><b id="lsWaktu">0:00</b></div>
      </div>
      <div class="ls-akhir-aksi">
        <a class="jbtn besar" href="<?= h($lanjut) ?>"><?= h($lanjutLabel) ?></a>
        <a class="jbtn putih besar" id="lsUlang" href="<?= h(cu('latihan/' . $b['slug']) . '?' . http_build_query(array_filter(['set' => $set ?: null, 'ulang' => 1]))) ?>" hidden>Ulangi yang salah</a>
        <a class="ls-link" href="<?= h(cu('materi/' . $b['slug'])) ?>">Baca lagi materinya</a>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($data): ?>
  <footer class="ls-bawah" id="lsBawah">
    <div class="ls-bawah-in">
      <div class="ls-umpan" id="lsUmpan">
        <span class="ls-umpan-ic" aria-hidden="true"></span>
        <div><b id="lsUmpanJudul"></b><div class="ls-bahas" id="lsBahas"></div></div>
      </div>
      <div class="ls-tombol">
        <button type="button" class="jbtn abu" id="lsLewati">Lewati</button>
        <button type="button" class="jbtn besar" id="lsPeriksa" disabled>Periksa</button>
      </div>
    </div>
  </footer>
  <?php endif; ?>
</section>
<script type="application/json" id="lsData"><?= json_encode(['soal' => $data, 'sub' => $b['subtes'], 'url' => cu('latihan/jawab'), 'ulang' => $ulang], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
