<?php
/** Halaman utama cpns.mathletics.id (juga terbuka di /cpns pada domain utama). */
$wa = setting('wa');

$title = 'Bimbel CPNS Online: Persiapan SKD 2026 (TWK, TIU, TKP)';
$desc = 'Persiapan SKD CPNS 2026 dari Mathletics: materi TWK, TIU, dan TKP sesuai ambang batas terbaru, simulasi CAT 110 soal 100 menit, kalkulator nilai SKD, dan pembahasan langkah demi langkah.';

// Ambang batas formasi umum, KepmenPANRB Nomor 674 Tahun 2026. Perbarui bila ada keputusan baru.
$skd = [
    ['kode' => 'TWK', 'nama' => 'Tes Wawasan Kebangsaan', 'soal' => 30, 'maks' => 150, 'ambang' => 65, 'cat' => 'Minimal 13 jawaban benar. Benar 5 poin, salah atau kosong 0.',
     'topik' => ['Nasionalisme', 'Integritas', 'Bela negara', 'Pilar negara: Pancasila, UUD 1945, NKRI, Bhinneka Tunggal Ika', 'Bahasa Indonesia sebagai bahasa negara']],
    ['kode' => 'TIU', 'nama' => 'Tes Intelegensia Umum', 'soal' => 35, 'maks' => 175, 'ambang' => 80, 'cat' => 'Minimal 16 jawaban benar. Benar 5 poin, salah atau kosong 0.',
     'topik' => ['Verbal: analogi, silogisme, analitis', 'Numerik: berhitung, deret angka, perbandingan kuantitatif, soal cerita', 'Figural: analogi, ketidaksamaan, serial gambar']],
    ['kode' => 'TKP', 'nama' => 'Tes Karakteristik Pribadi', 'soal' => 45, 'maks' => 225, 'ambang' => 166, 'cat' => 'Setiap opsi bernilai 1 sampai 5. Rata-rata perlu sekitar 3,7 poin per soal.',
     'topik' => ['Pelayanan publik', 'Jejaring kerja', 'Sosial budaya', 'Teknologi informasi dan komunikasi', 'Profesionalisme', 'Anti-radikalisme']],
];

$alur = [
    ['Pantau pengumuman', 'Formasi, syarat, dan jadwal resmi diumumkan pemerintah lewat SSCASN dan situs instansi.'],
    ['Daftar di SSCASN', 'Buat akun, pilih satu formasi, unggah dokumen sesuai syarat instansi.'],
    ['Seleksi administrasi', 'Instansi memeriksa berkas. Hanya yang memenuhi syarat dapat kartu ujian.'],
    ['SKD dengan CAT', '110 soal dalam 100 menit. Nilai tampil langsung di layar begitu selesai.'],
    ['SKB', 'Tes bidang sesuai jabatan untuk peserta dengan peringkat SKD teratas di formasinya.'],
    ['Pengumuman akhir', 'Nilai SKD dan SKB digabung. Peserta yang lulus lanjut pemberkasan NIP.'],
];

$program = [
    ['tag' => 'Paling lengkap', 'nama' => 'Kelas Intensif SKD', 'ringkas' => 'Belajar TWK, TIU, dan TKP bersama pengajar, dari dasar sampai siap ujian.',
     'poin' => ['Kelas online kelompok kecil, bisa bertanya langsung', 'Materi mengikuti kisi-kisi SKD 2026', 'Tryout CAT berkala dengan pembahasan']],
    ['tag' => 'Fleksibel', 'nama' => 'Tryout SKD CAT', 'ringkas' => 'Ukur kesiapanmu dengan simulasi yang mirip ujian sebenarnya.',
     'poin' => ['110 soal, 100 menit, nilai per subtes', 'Tanda ragu-ragu dan panel nomor seperti CAT', 'Laporan topik yang masih lemah']],
    ['tag' => 'Keahlian kami', 'nama' => 'Bedah TIU Numerik', 'ringkas' => 'Untuk kamu yang nilai TIU-nya sering tertahan di bawah 80.',
     'poin' => ['Cara cepat deret, perbandingan, dan soal cerita', 'Diajar tim Matematika Mathletics', 'Latihan bertahap dengan batas waktu per soal']],
];

$faq = [
    ['Berapa nilai ambang batas SKD CPNS 2026?', 'Untuk formasi umum: TWK 65, TIU 80, dan TKP 166, sesuai KepmenPANRB Nomor 674 Tahun 2026. Ketiganya harus terpenuhi sekaligus. Formasi khusus (misalnya lulusan terbaik, diaspora, penyandang disabilitas, putra/putri Papua) memakai ketentuan berbeda, jadi cek pengumuman formasimu.'],
    ['Kalau lolos ambang batas, apakah pasti lanjut ke SKB?', 'Belum tentu. Peserta yang memenuhi ambang batas diperingkat per formasi, lalu hanya peringkat teratas yang lanjut ke SKB sesuai kuota dalam pengumuman resmi. Karena itu target yang aman adalah nilai setinggi mungkin, bukan sekadar lolos ambang batas.'],
    ['Bagaimana nilai TKP dihitung?', 'Tidak ada jawaban yang bernilai nol di TKP. Setiap opsi bernilai 1 sampai 5, dan kamu perlu memilih yang paling mencerminkan sikap ASN yang diharapkan. Soal yang tidak dijawab bernilai 0, jadi jangan biarkan kosong.'],
    ['Kapan pendaftaran CPNS dibuka?', 'Jadwal resmi diumumkan pemerintah lewat sscasn.bkn.go.id dan media sosial resmi BKN serta KemenPANRB. Gabung daftar tunggu kami supaya dapat kabar saat kelas dan tryout dibuka.'],
    ['Apakah Mathletics menjamin lolos CPNS?', 'Tidak, dan tidak ada pihak yang bisa menjamin. Nilai SKD ditentukan oleh jawabanmu di komputer CAT dan tampil langsung saat ujian. Waspadai siapa pun yang menawarkan "jalur belakang" atau joki; itu penipuan dan bisa menggugurkan peserta.'],
    ['Berapa biaya program CPNS Mathletics?', 'Program sedang disiapkan. Orang yang masuk daftar tunggu akan kami kabari lebih dulu lewat WhatsApp, termasuk harga dan jadwalnya.'],
];

$schema = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'EducationalOrganization', 'name' => setting('nama_usaha', 'Mathletics') . ' CPNS', 'url' => $kanonik, 'description' => $desc],
    ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)],
]];
?>
<section class="cp-hero">
  <div class="wrap">
    <div class="cp-banner">
      <div class="cp-copy">
        <span class="eyebrow eyebrow-w eyebrow-logo"><img class="korpri-ic" src="<?= h(asset('img/korpri.webp')) ?>" alt="" width="29" height="26">SKD CPNS 2026 &middot; Sistem CAT BKN</span>
        <h1>Persiapan SKD CPNS yang <span class="gold">terarah dan terukur.</span></h1>
        <p class="lead">Kuasai TWK, TIU, dan TKP sesuai ambang batas terbaru, berlatih di simulasi CAT 110 soal 100 menit, lalu lihat subtes mana yang masih perlu dikejar. Dari tim Mathletics, terbiasa membedah soal hitungan TIU.</p>
        <div class="cta">
          <a class="btn white" href="#daftar">Gabung daftar tunggu <?= icon('arrow') ?></a>
          <a class="btn glassbtn" href="#kalkulator">Hitung nilai SKD-mu</a>
        </div>
        <ul class="cp-facts" aria-label="Ringkasan SKD">
          <li><b class="num">110</b><span>soal</span></li>
          <li><b class="num">100</b><span>menit</span></li>
          <li><b class="num">3</b><span>subtes</span></li>
          <li><b class="num">311</b><span>skor minimum kumulatif</span></li>
        </ul>
      </div>
      <figure class="cp-art">
        <img src="<?= h(asset('img/cpns-hero.svg')) ?>" alt="Ilustrasi dua pegawai negeri sipil berseragam khaki di depan Monas" width="640" height="560" fetchpriority="high">
        <div class="float f1" aria-hidden="true">
          <small>Contoh laporan tryout</small>
          <div class="fr"><span>TWK</span><i style="--w:66%"></i><b>100</b></div>
          <div class="fr"><span>TIU</span><i style="--w:57%"></i><b>100</b></div>
          <div class="fr"><span>TKP</span><i style="--w:79%"></i><b>178</b></div>
        </div>
        <div class="float f2" aria-hidden="true"><?= icon('check') ?><span><b>Lolos ambang batas</b><small>378 / 550</small></span></div>
      </figure>
    </div>
  </div>
</section>

<section class="sec" id="materi">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Materi dan ambang batas</span>
      <h2>Tiga subtes, tiga ambang batas. Semua harus lolos.</h2>
      <p class="mute sec-lead">Mengacu pada KepmenPANRB Nomor 674 Tahun 2026 untuk formasi umum. Satu subtes saja di bawah ambang batas, peserta gugur meskipun total nilainya tinggi.</p>
    </div>
    <div class="skd">
      <?php foreach ($skd as $s): $pct = round($s['ambang'] / $s['maks'] * 100); ?>
      <article class="skdcard">
        <header>
          <span class="skd-kode"><?= h($s['kode']) ?></span>
          <div><h3><?= h($s['nama']) ?></h3><small class="mute"><?= (int)$s['soal'] ?> soal &middot; nilai maksimal <?= (int)$s['maks'] ?></small></div>
        </header>
        <div class="skd-ambang">
          <div><span class="mute">Ambang batas</span><b class="num"><?= (int)$s['ambang'] ?></b></div>
          <div class="skd-bar" role="img" aria-label="Ambang batas <?= (int)$s['ambang'] ?> dari <?= (int)$s['maks'] ?>"><i style="width:<?= $pct ?>%"></i><em style="left:<?= $pct ?>%"></em></div>
          <p class="hint"><?= h($s['cat']) ?></p>
        </div>
        <ul class="bullets">
          <?php foreach ($s['topik'] as $t): ?><li><?= h($t) ?></li><?php endforeach; ?>
        </ul>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <div class="cp-split">
      <figure class="cp-split-art"><img src="<?= h(asset('img/cpns-cat.svg')) ?>" alt="Ilustrasi layar simulasi CAT dengan penghitung waktu dan panel nomor soal" width="600" height="410" loading="lazy"></figure>
      <div>
        <span class="eyebrow">Simulasi CAT</span>
        <h2>Latihan di layar yang terasa seperti hari ujian.</h2>
        <p class="mute">Banyak peserta gugur bukan karena tidak paham materi, tapi karena kehabisan waktu atau panik melihat penghitung mundur. Tryout kami meniru alur CAT supaya hari ujian terasa biasa.</p>
        <ul class="ticks">
          <li><?= icon('clock') ?><span><b>Waktu berjalan 100 menit</b>Rata-rata kurang dari satu menit per soal. Kamu belajar mengatur tempo.</span></li>
          <li><?= icon('grid') ?><span><b>Panel nomor dan tanda ragu-ragu</b>Lompat antarsoal, tandai yang belum yakin, kembali di akhir.</span></li>
          <li><?= icon('test') ?><span><b>Nilai per subtes langsung keluar</b>Lengkap dengan pembahasan langkah demi langkah dan topik yang perlu diulang.</span></li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="sec" id="kalkulator">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Coba sekarang</span>
      <h2>Satu contoh soal TIU, dan kalkulator nilai SKD.</h2>
    </div>
    <div class="cp-duo">
      <div class="soalcard" id="contohTiu" data-kunci="D" aria-label="Contoh soal TIU">
        <span class="tag">TIU numerik &middot; deret angka &middot; target 45 detik</span>
        <p class="q">Suku berikutnya dari deret <span class="num">3, 7, 15, 31, ...</span> adalah</p>
        <ul class="opsi">
          <li><button type="button" data-k="A"><span class="k">A</span>47</button></li>
          <li><button type="button" data-k="B"><span class="k">B</span>55</button></li>
          <li><button type="button" data-k="C"><span class="k">C</span>62</button></li>
          <li><button type="button" data-k="D"><span class="k">D</span>63</button></li>
          <li><button type="button" data-k="E"><span class="k">E</span>64</button></li>
        </ul>
        <div class="bahas"><b>Pembahasan.</b> Setiap suku sama dengan suku sebelumnya dikali 2 lalu ditambah 1: 3&times;2+1 = 7, 7&times;2+1 = 15, 15&times;2+1 = 31, jadi 31&times;2+1 = <b>63</b>. Cara cepat: selisihnya 4, 8, 16, berikutnya 32, dan 31+32 = 63.</div>
      </div>

      <form class="calc" id="skdCalc" onsubmit="return false" aria-labelledby="calcH">
        <h3 id="calcH">Kalkulator nilai SKD</h3>
        <p class="mute">Masukkan hasil tryout terakhirmu. Kami cek terhadap ambang batas 2026.</p>
        <div class="calc-in">
          <div class="field"><label for="cTwk">TWK: jumlah benar</label><input type="number" id="cTwk" min="0" max="30" inputmode="numeric" placeholder="0 sampai 30"></div>
          <div class="field"><label for="cTiu">TIU: jumlah benar</label><input type="number" id="cTiu" min="0" max="35" inputmode="numeric" placeholder="0 sampai 35"></div>
          <div class="field"><label for="cTkp">TKP: total skor</label><input type="number" id="cTkp" min="0" max="225" inputmode="numeric" placeholder="0 sampai 225"></div>
        </div>
        <div class="calc-out" aria-live="polite">
          <div class="co" data-s="twk"><span>TWK</span><b class="num">-</b><em>ambang 65</em></div>
          <div class="co" data-s="tiu"><span>TIU</span><b class="num">-</b><em>ambang 80</em></div>
          <div class="co" data-s="tkp"><span>TKP</span><b class="num">-</b><em>ambang 166</em></div>
          <div class="co total"><span>Total</span><b class="num">-</b><em>dari 550</em></div>
        </div>
        <p class="verdict" id="calcVerdict">Isi ketiga kolom untuk melihat hasilnya.</p>
      </form>
    </div>
  </div>
</section>

<section class="sec" id="program">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Program</span>
      <h2>Program yang sedang kami siapkan.</h2>
      <p class="mute sec-lead">Pilih yang paling sesuai, lalu gabung daftar tunggu. Peserta daftar tunggu dapat kabar dan harga lebih dulu.</p>
    </div>
    <div class="cp-prog">
      <?php foreach ($program as $i => $p): ?>
      <article class="paketcard<?= $i === 0 ? ' unggul' : '' ?>">
        <span class="ribbon"><?= h($p['tag']) ?></span>
        <div class="pc-head"><h3><?= h($p['nama']) ?></h3><p class="mute"><?= h($p['ringkas']) ?></p></div>
        <ul class="bullets"><?php foreach ($p['poin'] as $x): ?><li><?= h($x) ?></li><?php endforeach; ?></ul>
        <div class="pc-foot"><span class="badge kuning">Segera dibuka</span><a class="btn sm<?= $i === 0 ? '' : ' ghost' ?>" href="#daftar">Kabari saya</a></div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec" id="alur">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Alur seleksi</span>
      <h2>Dari pengumuman sampai NIP.</h2>
      <p class="mute sec-lead">Gambaran umum tahapan CPNS. Jadwal dan syarat pasti selalu mengikuti pengumuman resmi instansi.</p>
    </div>
    <ol class="alur">
      <?php foreach ($alur as $i => [$j, $t]): ?>
      <li<?= $i === 3 ? ' class="fokus"' : '' ?>><span class="num"><?= $i + 1 ?></span><div><b><?= h($j) ?></b><span class="mute"><?= h($t) ?></span><?php if ($i === 3): ?><em class="badge merah">Fokus Mathletics</em><?php endif; ?></div></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="sec" id="daftar">
  <div class="wrap">
    <div class="cp-wait">
      <div class="cp-wait-art"><img src="<?= h(asset('img/cpns-kartu.svg')) ?>" alt="" width="480" height="360" loading="lazy"></div>
      <div class="cp-wait-form">
        <img class="cp-watermark" src="<?= h(asset('img/korpri-abdi.webp')) ?>" alt="" width="473" height="480" loading="lazy">
        <span class="eyebrow eyebrow-w">Daftar tunggu</span>
        <h2>Jadi yang pertama tahu saat kelas CPNS dibuka.</h2>
        <p>Tinggalkan nama dan nomor WhatsApp. Kami kabari jadwal, harga, dan tryout gratis perdana. Tanpa spam.</p>
        <form id="cpnsForm" novalidate>
          <input type="hidden" name="jenjang" value="CPNS">
          <div class="row2">
            <div class="field"><label for="cpNama">Nama</label><input type="text" id="cpNama" name="nama" autocomplete="name" required></div>
            <div class="field"><label for="cpHp">Nomor WhatsApp</label><input type="tel" id="cpHp" name="hp" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" required></div>
          </div>
          <button class="btn white block" type="submit">Kabari saya</button>
          <p class="cp-msg" id="cpnsPesan" role="status"></p>
        </form>
        <?php if ($wa): ?><p class="cp-alt">Mau tanya dulu? <a href="<?= h(wa_link($wa, 'Halo, saya mau tanya soal persiapan CPNS di Mathletics.')) ?>" rel="noopener">Chat kami di WhatsApp</a>.</p><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="sec" id="faq">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Tanya jawab</span>
      <h2>Yang sering ditanyakan pejuang NIP.</h2>
    </div>
    <div class="faq">
      <?php foreach ($faq as $f): ?>
        <details><summary><?= h($f[0]) ?></summary><p><?= h($f[1]) ?></p></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
