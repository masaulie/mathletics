<?php
/** Beranda cpns.mathletics.id (juga /cpns di domain utama). */
$wa = setting('wa');
$u = me();
$totalSoal = $stat['TWK'] + $stat['TIU'] + $stat['TKP'];
$soalLabel = $totalSoal >= 100 ? (floor($totalSoal / 50) * 50) . '+' : (string)$totalSoal;

$title = 'Bimbel CPNS Online Gratis: Materi, Latihan, dan Tryout SKD 2026';
$desc = 'Belajar SKD CPNS 2026 dari nol sampai siap tes: materi TWK, TIU, TKP lengkap, ' . $soalLabel . ' soal berpembahasan, kalkulator nilai, dan tryout simulasi CAT 110 soal 100 menit. Daftar gratis.';

$jmlPremium = (int)($stat['premium'] ?? 0);
[$hargaBimbel, $normalBimbel, $diskonBimbel] = cpns_harga('bimbel');
[$hargaMandiri, $normalMandiri, $diskonMandiri] = cpns_harga('mandiri');
[$hargaTryout, $normalTryout, $diskonTryout] = cpns_harga('tryout');
$waPaket = fn(string $n): string => $wa ? wa_link($wa, 'Halo Mathletics, saya mau ambil paket ' . $n . ' CPNS.' . ($u ? ' Akun saya: ' . $u['nama'] . '.' : '')) : cu('premium');
$jmlTryout = $jmlPremium ? $jmlPremium . ' tryout SKD Premium' : 'Tryout SKD Premium';
$paket = [
    ['nama' => 'Bimbel Intensif', 'tag' => 'Belajar ditemani mentor', 'harga' => $hargaBimbel, 'normal' => $normalBimbel, 'diskon' => $diskonBimbel, 'img' => 'paket-bimbel.svg', 'top' => true, 'gelap' => true, 'pita' => 'Paling lengkap',
     'fitur' => ['Kelas live via Zoom bareng mentor', $jmlTryout, 'Buku digital SKD', 'Akses semua materi', 'Bank soal + pembahasan'],
     'cta' => 'Gabung bimbel', 'ctaHp' => 'Gabung', 'href' => $waPaket('Bimbel Intensif')],
    ['nama' => 'Belajar Mandiri', 'tag' => 'Belajar sendiri, ritme sendiri', 'harga' => $hargaMandiri, 'normal' => $normalMandiri, 'diskon' => $diskonMandiri, 'img' => 'paket-mandiri.svg', 'top' => false, 'gelap' => false, 'pita' => 'Paling hemat',
     'fitur' => ['Akses semua materi', 'Bank soal + pembahasan', $jmlTryout],
     'cta' => 'Ambil paket Mandiri', 'ctaHp' => 'Pilih paket', 'href' => $waPaket('Belajar Mandiri')],
    ['nama' => 'Paket Tryout', 'tag' => 'Fokus latihan simulasi', 'harga' => $hargaTryout, 'normal' => $normalTryout, 'diskon' => $diskonTryout, 'img' => 'paket-tryout.svg', 'top' => false, 'gelap' => false, 'pita' => '',
     'fitur' => [$jmlTryout, 'Simulasi CAT 100 menit', 'Rapor per subtes dan per bab'],
     'cta' => 'Ambil paket Tryout', 'ctaHp' => 'Pilih paket', 'href' => cu('premium')],
    ['nama' => 'Gratis', 'tag' => 'Kenalan dulu dengan SKD', 'harga' => 'Rp0', 'normal' => '', 'diskon' => 0, 'img' => 'paket-gratis.svg', 'top' => false, 'gelap' => false, 'pita' => '',
     'fitur' => ['Materi dasar TWK, TIU, TKP', 'Contoh soal per bab', 'Tryout SKD gratis'],
     'cta' => $u ? 'Buka dasbor' : 'Daftar gratis', 'ctaHp' => $u ? 'Dasbor' : 'Daftar', 'href' => cu($u ? 'dashboard' : 'daftar')],
];
$banding = [
    ['Kelas live via Zoom bareng mentor', [true, false, false, false]],
    ['Buku digital SKD', [true, false, false, false]],
    ['Akses materi', ['Semua', 'Semua', false, 'Dasar']],
    ['Bank soal + pembahasan', [true, true, false, 'Contoh soal']],
    ['Tryout SKD Premium' . ($jmlPremium ? ' (' . $jmlPremium . ' paket)' : ''), [true, true, true, false]],
    ['Tryout SKD gratis', [true, true, true, true]],
    ['Simulasi CAT + rapor per bab', [true, true, true, true]],
];

$skd = [
    ['kode' => 'TWK', 'nama' => 'Tes Wawasan Kebangsaan', 'soal' => 30, 'maks' => 150, 'ambang' => 65, 'cat' => 'Minimal 13 jawaban benar. Benar dapat 5, salah atau kosong 0.',
     'topik' => ['Nasionalisme, integritas, bela negara', 'Pancasila, UUD 1945, NKRI, Bhinneka Tunggal Ika', 'Bahasa Indonesia sebagai bahasa negara']],
    ['kode' => 'TIU', 'nama' => 'Tes Intelegensia Umum', 'soal' => 35, 'maks' => 175, 'ambang' => 80, 'cat' => 'Minimal 16 jawaban benar. Benar dapat 5, salah atau kosong 0.',
     'topik' => ['Verbal: analogi, silogisme, analitis', 'Numerik: berhitung, deret, perbandingan, soal cerita', 'Figural: analogi, ketidaksamaan, serial gambar']],
    ['kode' => 'TKP', 'nama' => 'Tes Karakteristik Pribadi', 'soal' => 45, 'maks' => 225, 'ambang' => 166, 'cat' => 'Tiap opsi bernilai 1 sampai 5. Rata-rata perlu sekitar 3,7 per soal.',
     'topik' => ['Pelayanan publik dan jejaring kerja', 'Sosial budaya dan TIK', 'Profesionalisme dan anti-radikalisme']],
];
$grup = [];
foreach ($babs as $b) $grup[$b['subtes']][] = $b;

$faq = [
    ['Beneran gratis?', 'Iya. Daftar akun gratis, semua materi, latihan per bab, dan tryout gratis bisa kamu pakai tanpa bayar. Premium cuma untuk kamu yang mau tambahan tryout SKD lengkap.'],
    ['Berapa nilai ambang batas SKD CPNS 2026?', 'Untuk formasi umum: TWK 65, TIU 80, TKP 166 (KepmenPANRB Nomor 674 Tahun 2026). Ketiganya wajib lolos sekaligus. Formasi khusus seperti lulusan terbaik, diaspora, disabilitas, dan putra/putri Papua punya ketentuan berbeda.'],
    ['Kalau lolos ambang batas, pasti lanjut SKB?', 'Belum tentu. Peserta yang lolos diperingkat per formasi, dan hanya peringkat teratas sesuai kuota yang lanjut ke SKB. Jadi targetnya nilai setinggi mungkin, bukan sekadar lewat garis.'],
    ['Bagaimana nilai TKP dihitung?', 'Tidak ada jawaban bernilai nol di TKP. Setiap opsi bernilai 1 sampai 5. Pilih sikap yang paling mencerminkan ASN ideal: melayani, profesional, kolaboratif. Soal yang dikosongkan bernilai 0, jadi jangan dilewati.'],
    ['Apa bedanya dengan latihan soal biasa?', 'Di sini tiap soal ada pembahasan yang bisa diikuti langkah demi langkah, progresmu tersimpan per bab, dan dasbor memberi tahu bab mana yang paling perlu kamu ulang.'],
    ['Bayarnya bagaimana, dan berapa lama aktifnya?', 'Pilih paket, lalu chat admin lewat WhatsApp dari tombol di halaman ini. Bayar lewat transfer atau QRIS, kirim bukti, dan paketmu diaktifkan, biasanya di hari yang sama.' . (setting('cpns_durasi') ? ' Masa aktif: ' . setting('cpns_durasi') . '.' : '')],
    ['Apakah Mathletics menjamin lolos CPNS?', 'Tidak, dan tidak ada yang bisa menjamin. Nilai SKD ditentukan jawabanmu di komputer CAT dan langsung tampil saat ujian. Hati-hati dengan tawaran "jalur belakang" atau joki: itu penipuan.'],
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
        <h1>Lolos SKD itu bukan soal hafalan. <span class="gold">Tapi soal latihan yang tepat.</span></h1>
        <p class="lead hp-lead">Materi TWK, TIU, TKP, <?= h($soalLabel) ?> soal berpembahasan, dan tryout ala CAT. Mulai gratis dari HP.</p>
        <p class="lead hp-no">Pelajari TWK, TIU, dan TKP dengan materi yang runtut, kerjakan <?= h($soalLabel) ?> soal berpembahasan, lalu uji dirimu di tryout yang rasanya seperti hari H. Semua dari HP, mulai hari ini, gratis.</p>
        <div class="cta">
          <?php if ($u): ?>
            <a class="btn white" href="<?= h(cu('dashboard')) ?>">Lanjut belajar <?= icon('arrow') ?></a>
          <?php else: ?>
            <a class="btn white" href="<?= h(cu('daftar')) ?>">Daftar gratis<span class="hp-no">, mulai belajar</span> <?= icon('arrow') ?></a>
          <?php endif; ?>
          <a class="btn glassbtn hp-no" href="<?= h(cu('materi')) ?>">Intip materinya dulu</a>
          <a class="btn glassbtn hp-ya" href="#paket">Lihat paket</a>
        </div>
        <ul class="cp-facts" aria-label="Ringkasan">
          <li><b class="num"><?= h($soalLabel) ?></b><span>soal berpembahasan</span></li>
          <li><b class="num"><?= (int)$stat['bab'] ?: 24 ?></b><span>bab materi</span></li>
          <li><b class="num"><?= (int)$stat['tryout'] ?: 6 ?></b><span>paket tryout CAT</span></li>
          <li><b class="num">0</b><span>rupiah untuk mulai</span></li>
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

<section class="sec" id="paket">
  <div class="wrap">
    <div class="sec-head center">
      <span class="eyebrow">Pilih paketmu</span>
      <h2>Pilih cara belajar yang paling cocok buatmu.</h2>
      <p class="mute sec-lead">Dari belajar ditemani mentor sampai coba gratis dulu. Bayar sekali, aktivasi cepat lewat WhatsApp.</p>
    </div>
    <div class="pk-grid">
      <?php foreach ($paket as $pk): $luar = str_starts_with($pk['href'], 'http'); ?>
      <article class="pk-kartu<?= $pk['top'] ? ' pk-top' : '' ?><?= $pk['gelap'] ? ' pk-gelap' : '' ?>">
        <div class="pk-media">
          <img src="<?= h(asset('img/' . $pk['img'])) ?>" alt="" width="480" height="300" loading="lazy">
          <?php if ($pk['pita']): ?><span class="pk-pita"><?= h($pk['pita']) ?></span><?php endif; ?>
        </div>
        <div class="pk-isi">
          <h3 class="pk-nama"><?= h($pk['nama']) ?></h3>
          <p class="pk-tag"><?= h($pk['tag']) ?></p>
          <div class="pk-harga">
            <?php if ($pk['normal']): ?><span class="pk-coret"><s><?= h($pk['normal']) ?></s><?php if ($pk['diskon']): ?><em>-<?= (int)$pk['diskon'] ?>%</em><?php endif; ?></span><?php else: ?><span class="pk-coret kosong" aria-hidden="true"><s>Rp0</s><em>-0%</em></span><?php endif; ?>
            <b><?= h($pk['harga']) ?></b>
          </div>
          <ul class="pk-fitur">
            <?php foreach ($pk['fitur'] as $f): ?><li><span class="pk-cek"><?= icon('check') ?></span><?= h($f) ?></li><?php endforeach; ?>
          </ul>
          <a class="pk-btn" href="<?= h($pk['href']) ?>"<?= $luar ? ' rel="noopener"' : '' ?>><span class="hp-no"><?= h($pk['cta']) ?></span><span class="hp-ya"><?= h($pk['ctaHp']) ?></span><?= icon('arrow') ?></a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec" id="cara">
  <div class="wrap">
    <div class="sec-head center">
      <span class="eyebrow">Cara belajar di sini</span>
      <h2>Tiga langkah, diulang sampai nilaimu aman.</h2>
      <p class="mute sec-lead">Tidak perlu bingung mulai dari mana. Ikuti urutannya, dasbor yang mengingatkan bagian mana yang masih bolong.</p>
    </div>
    <ol class="alurbelajar">
      <li>
        <span class="ab-ic"><?= icon('book') ?></span>
        <b>Pahami materinya</b>
        <p>Tiap bab dimulai dari konsep, trik cepat, dan contoh soal yang dibahas tuntas. Bahasanya santai, bukan bahasa buku paket.</p>
        <a href="<?= h(cu('materi')) ?>">Lihat peta materi <?= icon('arrow') ?></a>
      </li>
      <li>
        <span class="ab-ic"><?= icon('check') ?></span>
        <b>Latihan per bab</b>
        <p>Jawab, langsung tahu benar atau salah, langsung baca pembahasannya. Progres dan akurasimu tersimpan otomatis.</p>
        <a href="<?= h(cu($u ? 'dashboard' : 'daftar')) ?>">Mulai latihan <?= icon('arrow') ?></a>
      </li>
      <li>
        <span class="ab-ic"><?= icon('clock') ?></span>
        <b>Tryout simulasi CAT</b>
        <p>110 soal, 100 menit, panel nomor, tanda ragu-ragu. Nilai per subtes keluar seketika, lengkap dengan rapor per bab.</p>
        <a href="<?= h(cu('tryout')) ?>">Lihat paket tryout <?= icon('arrow') ?></a>
      </li>
    </ol>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <div class="cp-split">
      <figure class="cp-split-art"><img src="<?= h(asset('img/cpns-cat.svg')) ?>" alt="Ilustrasi layar simulasi CAT dengan penghitung waktu dan panel nomor soal" width="600" height="410" loading="lazy"></figure>
      <div>
        <span class="eyebrow">Simulasi CAT</span>
        <h2>Latihan di layar yang terasa seperti hari ujian.</h2>
        <p class="mute">Banyak peserta gugur bukan karena tidak paham, tapi karena kehabisan waktu atau panik lihat jam mundur. Tryout kami meniru alur CAT supaya hari H terasa biasa saja.</p>
        <ul class="ticks">
          <li><?= icon('clock') ?><span><b>Waktu berjalan 100 menit</b>Kurang dari semenit per soal. Kamu belajar mengatur tempo, bukan cuma menjawab.</span></li>
          <li><?= icon('grid') ?><span><b>Panel nomor dan tanda ragu-ragu</b>Lompat antarsoal, tandai yang belum yakin, kembali di akhir.</span></li>
          <li><?= icon('test') ?><span><b>Nilai keluar seketika</b>Lengkap dengan rapor per bab dan pembahasan semua soal.</span></li>
        </ul>
        <a class="btn" href="<?= h(cu('tryout')) ?>">Coba tryout gratis <?= icon('arrow') ?></a>
      </div>
    </div>
  </div>
</section>

<section class="sec" id="banding">
  <div class="wrap">
    <div class="sec-head center">
      <span class="eyebrow">Bandingkan paket</span>
      <h2>Lihat bedanya, pilih yang pas buat targetmu.</h2>
    </div>
    <div class="pk-tabel-wrap">
      <table class="pk-tabel">
        <thead>
          <tr><th scope="col">Fitur</th><?php foreach ($paket as $pk): ?><th scope="col"<?= $pk['top'] ? ' class="pk-top"' : '' ?>><?= h($pk['nama']) ?><?php if ($pk['normal']): ?><s class="pk-coret-k"><?= h($pk['normal']) ?></s><?php endif; ?><small><?= h($pk['harga']) ?></small></th><?php endforeach; ?></tr>
        </thead>
        <tbody>
          <?php foreach ($banding as [$fitur, $ada]): ?>
          <tr><th scope="row"><?= h($fitur) ?></th><?php foreach ($ada as $i => $v): ?><td<?= $paket[$i]['top'] ? ' class="pk-top"' : '' ?>><?php if ($v === true): ?><span class="pk-ya" aria-label="Termasuk"><?= icon('check') ?></span><?php elseif ($v === false): ?><span class="pk-tidak" aria-label="Tidak termasuk">&ndash;</span><?php else: ?><span class="pk-teks"><?= h($v) ?></span><?php endif; ?></td><?php endforeach; ?></tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><th scope="row"></th><?php foreach ($paket as $pk): ?><td<?= $pk['top'] ? ' class="pk-top"' : '' ?>><a class="btn sm block <?= $pk['top'] ? '' : 'ghost' ?>" href="<?= h($pk['href']) ?>"<?= str_starts_with($pk['href'], 'http') ? ' rel="noopener"' : '' ?>>Pilih</a></td><?php endforeach; ?></tr>
        </tfoot>
      </table>
    </div>
  </div>
</section>

<section class="sec" id="kalkulator">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Coba sekarang, tanpa daftar</span>
      <h2>Satu soal TIU dan kalkulator nilai SKD.</h2>
      <p class="mute sec-lead">Rasakan dulu gaya pembahasan kami. Kalau cocok, ratusan soal lain menunggu di dalam.</p>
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
        <div class="bahas"><b>Pembahasan.</b> Tiap suku = suku sebelumnya &times; 2 + 1: 3&times;2+1 = 7, 7&times;2+1 = 15, 15&times;2+1 = 31, jadi 31&times;2+1 = <b>63</b>. Cara cepat: selisihnya 4, 8, 16, berikutnya 32, dan 31 + 32 = 63.
          <a class="bahas-cta" href="<?= h(cu('materi/tiu-deret')) ?>">Pelajari 12 pola deret yang sering keluar <?= icon('arrow') ?></a></div>
      </div>

      <form class="calc" id="skdCalc" onsubmit="return false" aria-labelledby="calcH">
        <h3 id="calcH">Kalkulator nilai SKD</h3>
        <p class="mute">Masukkan hasil tryout terakhirmu, kami cek terhadap ambang batas 2026.</p>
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

<section class="sec" id="materi">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Materi dan ambang batas</span>
      <h2>Tiga subtes, tiga garis batas. Semuanya wajib lewat.</h2>
      <p class="mute sec-lead">Mengacu pada KepmenPANRB Nomor 674 Tahun 2026 untuk formasi umum. Satu subtes saja di bawah garis, peserta gugur walau totalnya tinggi.</p>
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
        <?php if (!empty($grup[$s['kode']])): ?>
        <a class="skd-link" href="<?= h(cu('materi#' . strtolower($s['kode']))) ?>"><?= count($grup[$s['kode']]) ?> bab materi <?= h($s['kode']) ?> &middot; <?= (int)$stat[$s['kode']] ?> soal <?= icon('arrow') ?></a>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($grup): ?>
<section class="sec" id="peta">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Peta materi</span>
      <h2><?= (int)$stat['bab'] ?> bab, disusun mengikuti kisi-kisi SKD.</h2>
      <p class="mute sec-lead">Semua materi bisa dibaca tanpa akun. Latihan soal dan progres butuh akun gratis supaya hasilmu tersimpan.</p>
    </div>
    <div class="peta-grid">
      <?php foreach (CPNS_URUT as $k): if (empty($grup[$k])) continue; ?>
        <div class="peta-kol">
          <h3><span class="skd-kode sm"><?= h($k) ?></span><?= h(CPNS_NAMA[$k]) ?></h3>
          <div class="peta-chips">
            <?php foreach ($grup[$k] as $b): ?><a href="<?= h(cu('materi/' . $b['slug'])) ?>"><?= h($b['judul']) ?></a><?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="sec" id="alur">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Alur seleksi</span>
      <h2>Dari pengumuman sampai NIP, ini jalannya.</h2>
    </div>
    <ol class="alur">
      <?php foreach ([
        ['Pantau pengumuman', 'Formasi, syarat, dan jadwal resmi diumumkan lewat SSCASN dan situs instansi.'],
        ['Daftar di SSCASN', 'Buat akun, pilih satu formasi, unggah dokumen sesuai syarat instansi.'],
        ['Seleksi administrasi', 'Berkas diperiksa. Yang memenuhi syarat dapat kartu ujian.'],
        ['SKD dengan CAT', '110 soal dalam 100 menit. Nilai tampil langsung di layar.'],
        ['SKB', 'Tes bidang sesuai jabatan untuk peringkat SKD teratas di formasinya.'],
        ['Pengumuman akhir', 'Nilai SKD dan SKB digabung. Yang lulus lanjut pemberkasan NIP.'],
      ] as $i => [$j, $t]): ?>
      <li<?= $i === 3 ? ' class="fokus"' : '' ?>><span class="num"><?= $i + 1 ?></span><div><b><?= h($j) ?></b><span class="mute"><?= h($t) ?></span><?php if ($i === 3): ?><em class="badge merah">Fokus Mathletics</em><?php endif; ?></div></li>
      <?php endforeach; ?>
    </ol>
    <p class="mute" style="margin-top:1.2rem">Butuh rincian syarat, dokumen, dan tips hari H? <a href="<?= h(cu('panduan')) ?>">Baca panduan lengkap CPNS</a>.</p>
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


<section class="sec" id="mulai">
  <div class="wrap">
    <div class="cp-wait">
      <div class="cp-wait-art"><img src="<?= h(asset('img/cpns-kartu.svg')) ?>" alt="" width="480" height="360" loading="lazy"></div>
      <div class="cp-wait-form">
        <img class="cp-watermark" src="<?= h(asset('img/korpri-abdi.webp')) ?>" alt="" width="473" height="480" loading="lazy">
        <span class="eyebrow eyebrow-w">Mulai hari ini</span>
        <?php if ($u): ?>
          <h2>Halo, <?= h(strtok($u['nama'], ' ')) ?>. Lanjut dari bab terakhirmu?</h2>
          <p>Dasbor sudah menyimpan progresmu dan menandai bab yang paling perlu diulang.</p>
          <div class="cta-row"><a class="btn white" href="<?= h(cu('dashboard')) ?>">Buka dasbor <?= icon('arrow') ?></a><a class="btn glassbtn" href="<?= h(cu('tryout')) ?>">Pilih tryout</a></div>
        <?php else: ?>
          <h2>Satu akun gratis, semua materi terbuka.</h2>
          <p>Daftar cukup pakai nama dan nomor WhatsApp. Progres latihan dan nilai tryout langsung tersimpan.</p>
          <div class="cta-row"><a class="btn white" href="<?= h(cu('daftar')) ?>">Daftar gratis <?= icon('arrow') ?></a><a class="btn glassbtn" href="<?= h(cu('masuk')) ?>">Sudah punya akun? Masuk</a></div>
        <?php endif; ?>
        <?php if ($wa): ?><p class="cp-alt">Mau tanya dulu? <a href="<?= h(wa_link($wa, 'Halo, saya mau tanya soal persiapan CPNS di Mathletics.')) ?>" rel="noopener">Chat kami di WhatsApp</a>.</p><?php endif; ?>
      </div>
    </div>
  </div>
</section>