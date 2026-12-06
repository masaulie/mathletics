<?php
/** Halaman depan mathletics.id: memperkenalkan Mathletics dan semua programnya. */
$wa = setting('wa');
$guru = trim(setting('pengajar_nama'));
$maks = $kelas && $kelas['kuota'] !== null && $kelas['kuota'] !== '' ? (int)$kelas['kuota'] : 0;
$ada_diag = $diag && $diag['jumlah'] > 0;
$cpnsLabel = $cpnsSoal >= 100 ? (floor($cpnsSoal / 50) * 50) . '+' : ($cpnsSoal ?: '450+');
$testi = [];
foreach (preg_split('/\R/', trim(setting('testimoni'))) ?: [] as $baris) {
    if (!str_contains($baris, '|')) continue;
    [$tn, $ti] = array_map('trim', explode('|', $baris, 2));
    if ($tn !== '' && $ti !== '') $testi[] = [$tn, $ti];
}

$title = 'Bimbel Matematika Online SD, SMP, SMA, dan Persiapan CPNS';
$desc = 'Mathletics adalah bimbingan belajar Matematika online bersama Master Teacher alumni FMIPA Universitas Indonesia: kelas kecil TKA SMP, persiapan UTBK, belajar SD, dan platform persiapan SKD CPNS gratis.';

$program = [
    ['kode' => 'SD', 'label' => 'SD', 'judul' => 'Matematika SD', 'warna' => 'p-sd', 'status' => 'Segera dibuka',
     'isi' => 'Fondasi yang kuat sejak awal: berhitung, pecahan, satuan, dan soal cerita, diajarkan dengan cara yang tidak bikin takut.',
     'topik' => ['Berhitung cepat', 'Pecahan dan desimal', 'Soal cerita'], 'aksi' => ['jenjang', 'SD', 'Kabari saya saat dibuka']],
    ['kode' => 'SMP', 'label' => 'SMP', 'judul' => 'Kelas TKA SMP', 'warna' => 'p-smp', 'status' => 'Sudah dibuka',
     'isi' => 'Kelas online kecil untuk kelas 9 menuju TKA. Dimulai dari tes diagnostik, lalu fokus ke topik yang masih lemah.',
     'topik' => ['Bilangan dan aljabar', 'Geometri', 'Statistika dan peluang'], 'aksi' => ['link', url('tka-smp'), 'Lihat kelas dan jadwal']],
    ['kode' => 'SMA', 'label' => 'SMA', 'judul' => 'SMA dan UTBK', 'warna' => 'p-sma', 'status' => 'Segera dibuka',
     'isi' => 'Penalaran matematika dan pengetahuan kuantitatif untuk UTBK-SNBT, plus pendampingan materi kelas 10 sampai 12.',
     'topik' => ['Penalaran matematika', 'Pengetahuan kuantitatif', 'Fungsi dan trigonometri'], 'aksi' => ['jenjang', 'SMA', 'Kabari saya saat dibuka']],
    ['kode' => 'CPNS', 'label' => 'CPNS', 'judul' => 'Persiapan SKD CPNS', 'warna' => 'p-cpns', 'status' => 'Gratis daftar',
     'isi' => 'Materi TWK, TIU, TKP lengkap, ' . $cpnsLabel . ' soal berpembahasan, dan tryout simulasi CAT 110 soal 100 menit.',
     'topik' => ['TWK', 'TIU', 'TKP'], 'aksi' => ['link', cpns_url(), 'Buka platform CPNS']],
];

$faq = [
    ['Mathletics itu apa?', 'Mathletics adalah bimbingan belajar Matematika online. Kami mengajar siswa SD sampai SMA, serta membantu persiapan seleksi CPNS, lewat kelas kecil, tes diagnostik, dan materi yang bisa dibuka kapan saja dari HP.'],
    ['Siapa yang mengajar?', 'Kelas dipandu Master Teacher Mathletics, alumni Fakultas Matematika dan Ilmu Pengetahuan Alam Universitas Indonesia yang kini juga ASN Kementerian Agama dan meraih peringkat pertama di formasinya saat seleksi CPNS.'],
    ['Belajarnya online atau tatap muka?', 'Online lewat video call. Jadwal, tautan kelas, modul, dan latihan tersimpan di akun siswa, jadi bisa diikuti dari mana saja.'],
    ['Program mana yang sudah bisa diikuti?', 'Saat ini kelas TKA SMP dan platform persiapan CPNS sudah berjalan. Program SD dan SMA sedang disiapkan, dan kamu bisa meninggalkan nomor WhatsApp supaya dikabari lebih dulu.'],
    ['Bagaimana cara mulainya?', 'Paling mudah lewat tes diagnostik gratis tanpa akun. Hasilnya menunjukkan topik yang kuat dan yang perlu dilatih. Setelah itu kamu bisa memilih kelas yang pas.'],
];

$schema = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'EducationalOrganization', 'name' => setting('nama_usaha', 'Mathletics'), 'url' => abs_url(''), 'description' => $desc, 'image' => abs_url('assets/img/guru-banner.webp')],
    ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)],
]];
?>
<section class="lp-hero">
  <div class="wrap">
    <div class="lp-hero-in">
      <figure class="lp-foto">
        <img src="<?= h(asset('img/guru-banner.webp')) ?>" alt="Master Teacher Mathletics, alumni Universitas Indonesia, memegang laptop" width="1100" height="949" fetchpriority="high">
        <div class="lp-tag t1" aria-hidden="true"><span class="lp-tag-ic"><?= icon('star') ?></span><span><b>Master Teacher</b><small>Alumni FMIPA UI</small></span></div>
        <div class="lp-tag t2" aria-hidden="true"><span class="lp-tag-ic ok"><?= icon('check') ?></span><span><b>Peringkat #1</b><small>di formasi CPNS-nya</small></span></div>
      </figure>
      <div class="lp-copy">
        <span class="eyebrow">Bimbel Matematika online &middot; SD, SMP, SMA, CPNS</span>
        <h1>Matematika jadi masuk akal, <span class="grad">dari bangku sekolah sampai tes CPNS.</span></h1>
        <p class="lead">Mathletics adalah tempat belajar Matematika online yang dipandu langsung oleh Master Teacher alumni Matematika UI. Kelasnya kecil, dimulai dari tes diagnostik, dan semua materi bisa dibuka lagi dari HP.</p>
        <div class="cta">
          <?php if ($ada_diag): ?><a class="btn" href="<?= h(url('tes')) ?>">Coba tes diagnostik gratis <?= icon('arrow') ?></a><?php endif; ?>
          <a class="btn <?= $ada_diag ? 'ghost' : '' ?>" href="#program">Lihat semua program</a>
        </div>
        <ul class="lp-proof">
          <li><b class="num">4</b><span>jalur belajar</span></li>
          <li><b class="num"><?= $maks ?: 8 ?></b><span>siswa maks. per kelas</span></li>
          <li><b class="num"><?= h($cpnsLabel) ?></b><span>soal CPNS berpembahasan</span></li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="sec" id="program">
  <div class="wrap">
    <div class="sec-head center">
      <span class="eyebrow">Program belajar</span>
      <h2>Mathletics ngajarin apa aja?</h2>
      <p class="mute sec-lead">Satu cara belajar yang sama, empat tujuan berbeda. Pilih yang sesuai, dan mulai dari tempat yang tepat.</p>
    </div>
    <div class="lp-prog">
      <?php foreach ($program as $p): $buka = $p['status'] !== 'Segera dibuka'; ?>
      <article class="lp-pc <?= $p['warna'] ?>">
        <div class="lp-pc-top">
          <span class="lp-jenjang"><?php if ($p['kode'] === 'CPNS'): ?><img src="<?= h(asset('img/korpri.webp')) ?>" alt="" width="29" height="26"><?php endif; ?><?= h($p['label']) ?></span>
          <span class="lp-status<?= $buka ? ' on' : '' ?>"><?= h($p['status']) ?></span>
        </div>
        <h3><?= h($p['judul']) ?></h3>
        <p><?= h($p['isi']) ?></p>
        <div class="lp-topik"><?php foreach ($p['topik'] as $t): ?><span><?= h($t) ?></span><?php endforeach; ?></div>
        <?php if ($p['kode'] === 'SMP' && $kelas): ?><p class="lp-harga"><span>Mulai dari</span> <b class="num"><?= h(rupiah($kelas['harga'])) ?></b></p><?php endif; ?>
        <?php if ($p['aksi'][0] === 'link'): ?>
          <a class="btn <?= $p['kode'] === 'CPNS' ? 'white' : '' ?> block" href="<?= h($p['aksi'][1]) ?>"><?= h($p['aksi'][2]) ?> <?= icon('arrow') ?></a>
        <?php else: ?>
          <button type="button" class="btn ghost block" data-jenjang="<?= h($p['aksi'][1]) ?>"><?= h($p['aksi'][2]) ?></button>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <div class="sec-head center">
      <span class="eyebrow">Kenapa Mathletics</span>
      <h2>Belajar yang terasa beda sejak pertemuan pertama.</h2>
    </div>
    <div class="unggul">
      <div><span class="ab-ic"><?= icon('test') ?></span><b>Mulai dari diagnosis</b><p>Tes singkat di awal memetakan topik yang kuat dan yang lemah, jadi waktu belajar tidak habis untuk yang sudah dikuasai.</p></div>
      <div><span class="ab-ic"><?= icon('users') ?></span><b>Kelas kecil, bukan seminar</b><p>Jumlah siswa dibatasi supaya yang pemalu pun kebagian waktu bertanya dan dicek pemahamannya.</p></div>
      <div><span class="ab-ic"><?= icon('book') ?></span><b>Materi bisa diulang</b><p>Modul, latihan, dan pembahasan tersimpan di akun. Lupa caranya? Tinggal buka lagi dari HP.</p></div>
      <div><span class="ab-ic"><?= icon('grid') ?></span><b>Progres kelihatan</b><p>Nilai per topik dan per bab membuat siswa, orang tua, dan pejuang CPNS tahu persis kemajuannya.</p></div>
    </div>
  </div>
</section>

<section class="sec" id="pengajar">
  <div class="wrap">
    <div class="lp-guru">
      <figure class="lp-guru-foto"><img src="<?= h(asset('img/guru-asn.webp')) ?>" alt="Master Teacher Mathletics berseragam batik ASN" width="640" height="894" loading="lazy"></figure>
      <div class="lp-guru-isi">
        <span class="eyebrow eyebrow-w">Kenalan dengan pengajarnya</span>
        <h2><?= $guru !== '' ? h($guru) : 'Master Teacher Mathletics' ?></h2>
        <?php if ($guru !== ''): ?><p class="lp-guru-sub">Master Teacher Mathletics</p><?php else: ?><p class="lp-guru-sub">Pengajar utama Mathletics</p><?php endif; ?>
        <ul class="lp-cred">
          <li><span><?= icon('book') ?></span><div><b>Alumni FMIPA Universitas Indonesia</b><small>Fakultas Matematika dan Ilmu Pengetahuan Alam</small></div></li>
          <li><span><?= icon('shield') ?></span><div><b>ASN Kementerian Agama</b><small>Paham betul seleksi CPNS karena pernah menjalaninya</small></div></li>
          <li><span><?= icon('star') ?></span><div><b>Peringkat #1 dalam formasi</b><small>Lolos seleksi CPNS sebagai yang terbaik di formasinya</small></div></li>
        </ul>
        <p class="lp-motto"><b>Prinsip mengajar:</b> Matematika bukan soal hafal rumus. Begitu paham alasannya, soal yang kelihatan sulit jadi terasa wajar.</p>
        <?php if ($wa): ?><a class="btn white" href="<?= h(wa_link($wa, 'Halo Mathletics, saya mau konsultasi soal belajar Matematika.')) ?>" rel="noopener">Konsultasi gratis lewat WhatsApp <?= icon('arrow') ?></a><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <div class="sec-head center">
      <span class="eyebrow">Cara mulai</span>
      <h2>Tiga langkah, tanpa ribet.</h2>
    </div>
    <ol class="alurbelajar">
      <li><span class="ab-ic"><?= icon('test') ?></span><b>Cek kemampuan dulu</b><p>Kerjakan tes diagnostik gratis tanpa akun. Hasilnya langsung menunjukkan topik yang perlu dilatih.</p><?php if ($ada_diag): ?><a href="<?= h(url('tes')) ?>">Mulai tes <?= icon('arrow') ?></a><?php endif; ?></li>
      <li><span class="ab-ic"><?= icon('box') ?></span><b>Pilih program</b><p>Kelas TKA SMP, platform CPNS, atau masuk daftar tunggu SD dan SMA. Pembayaran lewat QRIS atau transfer.</p><a href="#program">Lihat program <?= icon('arrow') ?></a></li>
      <li><span class="ab-ic"><?= icon('book') ?></span><b>Belajar dari akun</b><p>Jadwal, tautan kelas, materi, dan latihan ada di satu tempat. Progresmu tersimpan otomatis.</p><a href="<?= h(url('masuk')) ?>">Masuk akun <?= icon('arrow') ?></a></li>
    </ol>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <div class="lp-cpns">
      <div>
        <span class="eyebrow eyebrow-w eyebrow-logo"><img class="korpri-ic" src="<?= h(asset('img/korpri.webp')) ?>" alt="" width="29" height="26">Persiapan CPNS 2026</span>
        <h2>Pernah jadi nomor satu di formasinya. Sekarang caranya dibagikan untukmu.</h2>
        <p>Platform CPNS Mathletics berisi materi TWK, TIU, dan TKP, <?= h($cpnsLabel) ?> soal berpembahasan, dan tryout simulasi CAT. Daftar akunnya gratis.</p>
        <div class="cta-row"><a class="btn white" href="<?= h(cpns_url()) ?>">Mulai belajar CPNS <?= icon('arrow') ?></a></div>
      </div>
      <img class="lp-cpns-av" src="<?= h(asset('img/guru-avatar.webp')) ?>" alt="" width="360" height="360" loading="lazy">
    </div>
  </div>
</section>

<?php if ($testi): ?>
<section class="sec" id="testimoni">
  <div class="wrap">
    <div class="sec-head center"><span class="eyebrow">Kata mereka</span><h2>Pengalaman belajar bersama Mathletics.</h2></div>
    <div class="testi">
      <?php foreach ($testi as [$tn, $ti]): ?>
        <figure class="box"><blockquote>&ldquo;<?= h($ti) ?>&rdquo;</blockquote><figcaption><?= h($tn) ?></figcaption></figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="sec" id="faq">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">Tanya jawab</span><h2>Yang sering ditanyakan.</h2></div>
    <div class="faq">
      <?php foreach ($faq as $f): ?>
        <details><summary><?= h($f[0]) ?></summary><p><?= h($f[1]) ?></p></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec" id="mulai">
  <div class="wrap">
    <div class="akhir">
      <h2>Siap belajar dengan cara yang lebih masuk akal?</h2>
      <p>Mulai dari tes diagnostik gratis, atau ceritakan kebutuhanmu dan kami bantu pilihkan program yang pas.</p>
      <div class="cta">
        <?php if ($ada_diag): ?><a class="btn" href="<?= h(url('tes')) ?>">Coba tes diagnostik gratis <?= icon('arrow') ?></a><?php endif; ?>
        <?php if ($wa): ?><a class="btn ghost" href="<?= h(wa_link($wa, 'Halo Mathletics, saya mau tanya program belajarnya.')) ?>" rel="noopener">Tanya lewat WhatsApp</a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
