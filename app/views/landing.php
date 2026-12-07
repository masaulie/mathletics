<?php
/** Halaman depan mathletics.id: banner, program, alur daftar, kontak admin, media sosial. */
$cpnsLabel = $cpnsSoal >= 100 ? (floor($cpnsSoal / 50) * 50) . '+' : ($cpnsSoal ?: '450+');
$hargaKelas = $kelas ? rupiah($kelas['harga']) : 'Rp350.000';
$waTeks = 'Halo admin Mathletics, saya mau tanya soal kelas Matematika.';

$title = 'Bimbel Online TKA, SNBT, CPNS';
$desc = 'Mathletics adalah bimbingan belajar Matematika online bersama Master Teacher alumni FMIPA Universitas Indonesia: kelas SD, TKA SMP, SMA dan UTBK, serta persiapan SKD CPNS.';

$cred = [['Alumni', 'FMIPA Universitas Indonesia'], ['ASN', 'Kementerian Agama'], ['Peringkat #1', 'di tes pada formasi']];
$slides = [
    ['tab' => 'Bimbel Matematika', 'kicker' => 'Bimbel Matematika SD, SMP, SMA',
     'judul' => 'Belajar Matematika langsung dari alumni Matematika UI.',
     'isi' => 'Kelas online kecil yang dipandu Master Teacher Mathletics. Mulai dari tes diagnostik, lalu fokus ke bab yang masih lemah sampai benar-benar paham.',
     'img' => 'banner-matematika.webp', 'imgHp' => 'banner-matematika-hp.webp', 'alt' => 'Master Teacher Mathletics berjaket almamater Universitas Indonesia',
     'cred' => $cred, 'tag' => ['Master Teacher', 'Mas Aulie'], 'cta' => ['Lihat program', '#program'], 'cta2' => ['Cara daftar', '#daftar']],
    ['tab' => 'Persiapan CPNS', 'kicker' => 'Persiapan SKD CPNS 2026',
     'judul' => 'Siapkan SKD bersama ASN yang lolos di peringkat pertama.',
     'isi' => 'Materi TWK, TIU, dan TKP yang runtut, ' . $cpnsLabel . ' soal berpembahasan, dan tryout simulasi CAT 110 soal 100 menit.',
     'img' => 'banner-cpns.webp', 'imgHp' => 'banner-cpns-hp.webp', 'alt' => 'Master Teacher Mathletics berseragam batik KORPRI',
     'cred' => $cred, 'tag' => ['Master Teacher', 'Mas Aulie'], 'cta' => ['Buka cpns.mathletics.id', cpns_url()], 'cta2' => null],
];

$program = [
    ['kode' => 'SD', 'judul' => 'Matematika SD', 'img' => 'program-sd.webp', 'alt' => 'Dua siswa SD berseragam merah putih', 'buka' => false,
     'isi' => 'Berhitung, pecahan, satuan, dan soal cerita, diajarkan pelan-pelan sampai anak berani mencoba sendiri.',
     'aksi' => ['jenjang', 'SD', 'Kabari saat dibuka']],
    ['kode' => 'SMP', 'judul' => 'Kelas TKA SMP', 'img' => 'program-smp.webp', 'alt' => 'Dua siswa SMP berseragam putih biru', 'buka' => true,
     'isi' => 'Kelas kecil untuk kelas 9 menuju TKA: bilangan, aljabar, geometri, statistika, dan peluang.',
     'aksi' => ['link', url('tka-smp'), 'Lihat kelas SMP'], 'harga' => $kelas ? rupiah($kelas['harga']) : null],
    ['kode' => 'SMA', 'judul' => 'SMA dan UTBK', 'img' => 'program-sma.webp', 'alt' => 'Dua siswa SMA berseragam putih abu-abu', 'buka' => false,
     'isi' => 'Penalaran matematika dan pengetahuan kuantitatif untuk UTBK-SNBT, plus materi kelas 10 sampai 12.',
     'aksi' => ['jenjang', 'SMA', 'Kabari saat dibuka']],
    ['kode' => 'CPNS', 'judul' => 'Persiapan SKD CPNS', 'img' => 'program-cpns.webp', 'alt' => 'Dua pegawai berseragam batik KORPRI', 'buka' => true,
     'isi' => 'Materi TWK, TIU, TKP, ' . $cpnsLabel . ' soal berpembahasan, dan tryout simulasi CAT. Daftar akunnya gratis.',
     'aksi' => ['link', cpns_url(), 'Buka platform CPNS']],
];

$alur = [
    'judul' => 'Tiga langkah sampai siap ikut kelas.',
    'lead' => 'Semua dikerjakan dari HP. Tidak perlu datang ke mana-mana.',
    'form' => ['Nama siswa', 'WhatsApp orang tua', 'Pilih paket'],
    'bayar' => [$hargaKelas, 'Transfer atau QRIS'],
    'kartu' => ['Kartu akun Mathletics', [['Nama pengguna', '0812xxxx7890'], ['Kata sandi', '••••••••'], ['Kelas', 'TKA SMP']]],
    'langkah' => [
        ['Isi formulir pendaftaran', 'Pilih paket, lalu isi nama siswa dan nomor WhatsApp orang tua. Cuma butuh satu menit.'],
        ['Lakukan pembayaran', 'Bayar lewat transfer bank atau QRIS, lalu unggah foto bukti bayar di halaman pendaftaranmu.'],
        ['Terima kartu akun', 'Setelah admin mengecek pembayaran, kartu akun berisi nama pengguna dan kata sandi dikirim ke WhatsApp. Siswa langsung bisa masuk kelas.'],
    ],
    'cta' => ['Daftar sekarang', url('paket')],
    'cta2' => null,
];

$schema = ['@context' => 'https://schema.org', '@type' => 'EducationalOrganization', 'name' => setting('nama_usaha', 'Mathletics'), 'url' => abs_url(''), 'description' => $desc,
    'image' => abs_url('assets/img/banner-matematika.webp'), 'sameAs' => array_column(sosmed_list(), 'url')];

require __DIR__ . '/_banner.php';
?>

<section class="sec" id="program">
  <div class="wrap">
    <div class="sec-head center">
      <p class="kicker">Program</p>
      <h2>Pilih program sesuai jenjangmu.</h2>
      <p class="mute sec-lead">Dari SD sampai persiapan CPNS, semuanya diajar dengan cara yang sama: pahami konsepnya, latih sampai lancar.</p>
    </div>
    <div class="pg">
      <?php foreach ($program as $p): ?>
      <article class="pg-card pg-<?= strtolower($p['kode']) ?>">
        <figure class="pg-foto"><span class="foto-wm" aria-hidden="true">Math<b>letics</b></span><img src="<?= h(asset('img/' . $p['img'])) ?>" alt="<?= h($p['alt']) ?>" width="800" height="600" loading="lazy">
          <div class="pg-meta">
            <span class="pg-kode"><?php if ($p['kode'] === 'CPNS'): ?><img src="<?= h(asset('img/korpri.webp')) ?>" alt="" width="29" height="26"><?php endif; ?><?= h($p['kode']) ?></span>
            <span class="pg-status<?= $p['buka'] ? ' on' : '' ?>"><?= $p['buka'] ? 'Sudah dibuka' : 'Segera dibuka' ?></span>
          </div></figure>
        <div class="pg-isi">
          <h3><?= h($p['judul']) ?></h3>
          <p><?= h($p['isi']) ?></p>
          <?php if (!empty($p['harga'])): ?><p class="pg-harga">Mulai <b class="num"><?= h($p['harga']) ?></b></p><?php endif; ?>
          <?php if ($p['aksi'][0] === 'link'): ?>
            <a class="pg-btn" href="<?= h($p['aksi'][1]) ?>"<?= str_starts_with($p['aksi'][1], 'http') ? ' rel="noopener"' : '' ?>><span><?= h($p['aksi'][2]) ?></span><?= icon('arrow') ?></a>
          <?php else: ?>
            <button type="button" class="pg-btn alt" data-jenjang="<?= h($p['aksi'][1]) ?>"><?= icon('bell') ?><span><?= h($p['aksi'][2]) ?></span></button>
          <?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/_alur_daftar.php'; ?>
<?php require __DIR__ . '/_kontak.php'; ?>
