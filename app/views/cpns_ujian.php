<?php $title = $se['judul']; ?>
<header class="examtop cat">
  <div class="in">
    <div class="cat-info"><b><?= h($se['judul']) ?></b><span class="cat-sub" id="catSub"></span></div>
    <div class="timer" id="timer" role="timer" aria-live="off">--:--</div>
  </div>
</header>
<main class="exmain cat-main">
  <div class="cat-grid">
    <div>
      <div class="qbox" id="qbox">
        <div class="qno"><span id="qno"></span><span id="qsub"></span></div>
        <div class="qtext" id="qtext"></div>
        <ul class="opsi" id="opsi"></ul>
        <label class="check ragu-l"><input type="checkbox" id="ragu"><span>Ragu-ragu, tandai untuk dicek lagi</span></label>
      </div>
      <p class="saved" id="saved" role="status"></p>
    </div>
    <aside class="cat-side">
      <div class="side-box">
        <div class="cat-leg"><span><i class="l-dij"></i>Dijawab</span><span><i class="l-rg"></i>Ragu</span><span><i></i>Kosong</span></div>
        <div id="petaWrap"></div>
        <button class="btn dark block" type="button" id="selesai2">Kumpulkan</button>
      </div>
    </aside>
  </div>
</main>
<div class="examnav">
  <div class="in">
    <button class="btn ghost" type="button" id="prev">&larr; Sebelumnya</button>
    <button class="btn ghost" type="button" id="peta-b">Nomor</button>
    <button class="btn" type="button" id="next">Berikutnya &rarr;</button>
    <button class="btn dark" type="button" id="selesai">Kumpulkan</button>
  </div>
</div>
<dialog class="pj" id="petaDlg"><div class="in"><h2>Nomor soal</h2><div id="petaMob"></div><button type="button" class="btn ghost block tutup" id="petaTutup">Tutup</button></div></dialog>
<dialog class="pj" id="kdlg">
  <div class="in">
    <h2>Kumpulkan sekarang?</h2>
    <p id="kinfo" class="mute"></p>
    <div class="row"><button class="btn ghost grow" type="button" id="kbatal">Cek lagi</button><button class="btn grow" type="button" id="kyakin">Ya, kumpulkan</button></div>
  </div>
</dialog>
<form id="kumpulForm" method="post" action="<?= h(cu('ujian/' . $se['token'] . '/kumpul')) ?>"><?= csrf_field() ?></form>
<script type="application/json" id="catData"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script defer src="<?= h(asset('js/cpns.js')) ?>"></script>
