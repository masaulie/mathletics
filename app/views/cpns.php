<?php
/** Beranda cpns.mathletics.id (juga /cpns di domain utama). */
$wa = setting('wa');
$u = me();
$totalSoal = $stat['TWK'] + $stat['TIU'] + $stat['TKP'];
$soalLabel = $totalSoal >= 100 ? (floor($totalSoal / 50) * 50) . '+' : (string)$totalSoal;

$title = 'Bimbel CPNS Online Gratis: Materi, Latihan, dan Tryout SKD 2026';
$desc = 'Belajar SKD CPNS 2026 dari nol sampai siap tes: materi TWK, TIU, TKP lengkap, ' . $soalLabel . ' soal berpembahasan, dan tryout simulasi CAT 110 soal 100 menit. Daftar gratis.';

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
$waTeks = 'Halo admin Mathletics, saya mau tanya soal persiapan CPNS.';
$cred = [['Alumni', 'FMIPA Universitas Indonesia'], ['ASN', 'Kementerian Agama'], ['Peringkat #1', 'di tes pada formasi']];
$slides = [
    ['tab' => 'Persiapan SKD CPNS', 'kicker' => 'Persiapan SKD CPNS 2026',
     'judul' => 'Siapkan SKD bersama ASN yang lolos di peringkat pertama.',
     'isi' => 'Materi TWK, TIU, dan TKP yang runtut, ' . $soalLabel . ' soal berpembahasan, dan tryout simulasi CAT 110 soal 100 menit. Mulai gratis dari HP.',
     'img' => 'banner-cpns.webp', 'imgHp' => 'banner-cpns-hp.webp', 'alt' => 'Master Teacher Mathletics berseragam batik KORPRI',
     'cred' => $cred, 'tag' => ['Master Teacher', 'Mas Aulie'], 'cta' => $u ? ['Lanjut belajar', cu('dashboard')] : ['Daftar gratis', cu('daftar')], 'cta2' => ['Lihat paket', '#program']],
    ['tab' => 'Bimbel Matematika', 'kicker' => 'Kelas Matematika Mathletics',
     'judul' => 'TIU numerik jadi ringan kalau dasar Matematikanya kuat.',
     'isi' => 'Diajar langsung oleh alumni Matematika UI. Mathletics juga membuka kelas Matematika untuk SD, SMP, dan SMA.',
     'img' => 'banner-matematika.webp', 'imgHp' => 'banner-matematika-hp.webp', 'alt' => 'Master Teacher Mathletics berjaket almamater Universitas Indonesia',
     'cred' => $cred, 'tag' => ['Master Teacher', 'Mas Aulie'], 'cta' => ['Kunjungi mathletics.id', main_url('')], 'cta2' => null],
];

$alur = [
    'judul' => 'Tiga langkah sampai akunmu aktif.',
    'lead' => 'Daftar akun gratis dulu. Mau tambah tryout dan kelas, tinggal pilih paket.',
    'form' => ['Nama lengkap', 'Nomor WhatsApp', 'Kata sandi'],
    'bayar' => [$hargaMandiri, 'Transfer atau QRIS'],
    'kartu' => ['Akun CPNS Mathletics', [['Nama pengguna', '0812xxxx7890'], ['Paket', 'Belajar Mandiri'], ['Akses', 'Materi dan tryout']]],
    'langkah' => [
        ['Isi formulir pendaftaran', 'Buat akun cukup dengan nama dan nomor WhatsApp. Materi dasar dan tryout gratis langsung bisa dibuka.'],
        ['Lakukan pembayaran', 'Pilih paket, chat admin lewat WhatsApp, lalu bayar via transfer atau QRIS dan kirim bukti bayarnya.'],
        ['Kartu akun aktif', 'Admin mengaktifkan paket di akunmu, biasanya di hari yang sama. Masuk seperti biasa, semua fitur paket langsung terbuka.'],
    ],
    'cta' => $u ? ['Buka dasbor', cu('dashboard')] : ['Daftar gratis', cu('daftar')],
    'cta2' => ['Lihat paket', '#program'],
];

$schema = ['@context' => 'https://schema.org', '@type' => 'EducationalOrganization', 'name' => setting('nama_usaha', 'Mathletics') . ' CPNS', 'url' => $kanonik, 'description' => $desc,
    'image' => abs_url('assets/img/banner-cpns.webp'), 'sameAs' => array_column(sosmed_list(), 'url')];

require __DIR__ . '/_banner.php';
?>

<section class="sec" id="program">
  <div class="wrap">
    <div class="sec-head center">
      <p class="kicker">Program</p>
      <h2>Pilih paket persiapan SKD-mu.</h2>
      <p class="mute sec-lead">Mulai gratis, lalu naik ke paket yang paling cocok dengan cara belajarmu. Aktivasi cepat lewat admin.</p>
    </div>
    <div class="pg-wide">
      <span class="foto-wm" aria-hidden="true">Math<b>letics</b></span>
      <img src="<?= h(asset('img/program-cpns-lebar.webp')) ?>" alt="Dua pegawai berseragam batik KORPRI" width="1600" height="893" loading="lazy">
      <div class="pg-wide-isi">
        <span class="pg-kode"><img src="<?= h(asset('img/korpri.webp')) ?>" alt="" width="29" height="26">SKD CPNS</span>
        <h3>Satu tempat untuk TWK, TIU, dan TKP.</h3>
        <ul class="pg-angka">
          <li><b class="num"><?= (int)$stat['bab'] ?: 24 ?></b><span>bab materi</span></li>
          <li><b class="num"><?= h($soalLabel) ?></b><span>soal berpembahasan</span></li>
          <li><b class="num"><?= (int)$stat['tryout'] ?: 6 ?></b><span>tryout simulasi CAT</span></li>
        </ul>
      </div>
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

<?php require __DIR__ . '/_alur_daftar.php'; ?>
<?php require __DIR__ . '/_kontak.php'; ?>
