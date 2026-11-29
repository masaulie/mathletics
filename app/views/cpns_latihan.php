<?php
$title = 'Latihan ' . $b['judul'];
$jmlSudah = count(array_filter($data, fn($s) => $s['sudah'] !== null));
?>
<section class="sec latihan-sec">
  <div class="wrap latihan-wrap">
    <nav class="crumbs" aria-label="Lokasi"><a href="<?= h(cu('dashboard')) ?>">Dasbor</a><span>/</span><a href="<?= h(cu('materi/' . $b['slug'])) ?>"><?= h($b['judul']) ?></a><span>/</span><b>Latihan</b></nav>
    <div class="lt-head">
      <div>
        <h1>Latihan <?= h($b['judul']) ?></h1>
        <p class="mute"><?= count($data) ?> soal &middot; <?= $b['subtes'] === 'TKP' ? 'tiap opsi bernilai 1 sampai 5, cari yang paling ideal' : 'pilih satu jawaban paling tepat' ?>. Jawaban langsung dinilai dan tersimpan.</p>
      </div>
      <div class="lt-filter" role="group" aria-label="Pilih soal">
        <button type="button" data-f="semua" class="on">Semua</button>
        <button type="button" data-f="belum">Belum dikerjakan</button>
        <button type="button" data-f="salah">Perlu diulang</button>
      </div>
    </div>

    <?php if (!$data): ?>
      <div class="box"><p class="mute" style="margin:0">Soal untuk bab ini sedang disiapkan. Coba bab lain dulu ya.</p></div>
    <?php else: ?>
    <div class="lt-grid">
      <div>
        <div class="lt-prog">
          <div><b id="ltPos">1</b> / <span id="ltTot"><?= count($data) ?></span></div>
          <div class="bar"><i id="ltBar" style="width:0"></i></div>
          <div class="lt-skor"><span id="ltBenar">0</span> <?= $b['subtes'] === 'TKP' ? 'poin rata-rata' : 'benar' ?></div>
        </div>
        <div class="qbox lt-card" id="ltCard" aria-live="polite">
          <div class="qno"><span id="ltNo">Soal 1</span><span id="ltStatus"></span></div>
          <div class="qtext" id="ltTeks"></div>
          <ul class="opsi" id="ltOpsi"></ul>
          <div class="bahas lt-bahas" id="ltBahas"></div>
        </div>
        <div class="lt-nav">
          <button class="btn ghost" type="button" id="ltPrev">&larr; Sebelumnya</button>
          <button class="btn" type="button" id="ltNext">Soal berikutnya &rarr;</button>
        </div>
        <p class="saved" id="ltSaved" role="status"></p>
      </div>
      <aside class="lt-side">
        <div class="side-box">
          <b>Nomor soal</b>
          <div class="peta lt-peta" id="ltPeta"></div>
          <p class="hint">Hijau = benar/skor 5, kuning = kurang tepat, merah = salah.</p>
        </div>
        <div class="side-box">
          <b>Bab <?= h($b['subtes']) ?> lain</b>
          <?php foreach ($sama as $s): ?><a href="<?= h(cu('latihan/' . $s['slug'])) ?>"<?= $s['slug'] === $b['slug'] ? ' aria-current="page"' : '' ?>><?= h($s['judul']) ?></a><?php endforeach; ?>
        </div>
      </aside>
    </div>
    <?php endif; ?>
  </div>
</section>
<script type="application/json" id="ltData"><?= json_encode(['soal' => $data, 'sub' => $b['subtes'], 'url' => cu('latihan/jawab')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
