<?php
$jenjangSekolah = all("SELECT * FROM jenjang WHERE kode IN ('SD','SMP','SMA') ORDER BY urut");
$jenjangInfo = ['SD' => 'Kelas 1 sampai 6', 'SMP' => 'Kelas 7 sampai 9 &middot; TKA SMP', 'SMA' => 'Kelas 10 sampai 12 &middot; UTBK/SNBT'];
?>
<dialog class="pj" id="jenjangDlg" aria-labelledby="pjH">
  <div class="in">
    <div class="pj-step" data-step="awal">
      <div class="pj-logo"><?= brand_mark() ?><span>Math<b>letics</b></span></div>
      <h2 id="pjH">Mau jago di mana dulu?</h2>
      <p class="mute">Pilih tujuanmu, kami siapkan materi, latihan, dan tryout yang pas. Satu klik, langsung mulai.</p>
      <div class="pj-pilih">
        <button type="button" class="pj-kartu" data-ke="sekolah">
          <span class="pj-media">
            <img src="<?= h(asset('img/sekolah.svg')) ?>" alt="" width="640" height="480">
            <span class="pj-badge"><?= brand_mark() ?>Math<b>letics</b></span>
          </span>
          <span class="pj-teks"><b>Sekolah</b><small>SD &middot; SMP &middot; SMA</small></span>
          <span class="pj-cta">Mulai belajar<?= icon('arrow') ?></span>
        </button>
        <a class="pj-kartu gelap" href="<?= h(cpns_url()) ?>" data-pilih="cpns">
          <span class="pj-media">
            <img src="<?= h(asset('img/cpns-kartu.svg')) ?>" alt="" width="480" height="360">
            <span class="pj-badge"><?= brand_mark() ?>Math<b>letics</b></span>
          </span>
          <span class="pj-teks"><b><img class="korpri-ic" src="<?= h(asset('img/korpri.webp')) ?>" alt="" width="29" height="26">CPNS</b><small>Materi &middot; latihan &middot; tryout SKD</small></span>
          <span class="pj-cta">Gas tryout<?= icon('arrow') ?></span>
        </a>
      </div>
    </div>

    <div class="pj-step" data-step="sekolah" hidden>
      <button type="button" class="pj-kembali" data-ke="awal"><?= icon('chev') ?>Kembali</button>
      <h2>Jenjang sekolahnya?</h2>
      <p class="mute">Saat ini kelas yang dibuka untuk SMP. Jenjang lain segera menyusul.</p>
      <ul class="pjl">
        <?php foreach ($jenjangSekolah as $j): ?>
          <li><button type="button" data-kode="<?= h($j['kode']) ?>" data-aktif="<?= (int)$j['aktif'] ?>" data-nama="<?= h($j['nama']) ?>">
            <span><?= h($j['nama']) ?><small><?= $jenjangInfo[$j['kode']] ?? '' ?><?= $j['aktif'] ? ' &middot; sudah dibuka' : '' ?></small></span>
            <?= $j['aktif'] ? icon('arrow') : '<span class="soon">Segera hadir</span>' ?>
          </button></li>
        <?php endforeach; ?>
      </ul>
      <form class="tungguform" id="tungguForm" novalidate>
        <p><b id="tungguJudul"></b> belum dibuka. Tinggalkan nomor WhatsApp, kami kabari begitu siap.</p>
        <input type="hidden" name="jenjang" id="tungguKode">
        <div class="field"><label for="tNama">Nama</label><input type="text" id="tNama" name="nama" autocomplete="name"></div>
        <div class="field"><label for="tHp">Nomor WhatsApp</label><input type="tel" id="tHp" name="hp" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx"></div>
        <p class="mute" id="tungguPesan" role="status"></p>
        <button class="btn block" type="submit">Kabari saya</button>
      </form>
    </div>
    <button type="button" class="pj-lewati tutup" id="jenjangTutup">Nanti dulu, aku mau lihat-lihat</button>
  </div>
</dialog>
