<?php
$title = 'Panduan Lengkap CPNS 2026: Syarat, Dokumen, Alur SSCASN, SKD, dan Tips Hari H';
$desc = 'Semua yang perlu kamu tahu sebelum daftar CPNS: syarat umum pelamar, dokumen, langkah daftar di SSCASN, format dan ambang batas SKD 2026, SKB, dan tips hari H.';
$bagian = [
    ['sekilas', 'Sekilas tentang CPNS'], ['syarat', 'Syarat umum pelamar'], ['dokumen', 'Dokumen yang biasanya diminta'],
    ['daftar', 'Langkah daftar di SSCASN'], ['skd', 'SKD: format dan ambang batas'], ['skb', 'SKB dan nilai akhir'],
    ['hariH', 'Checklist hari H'], ['waspada', 'Waspada penipuan'],
];
?>
<section class="pagehead">
  <div class="wrap">
    <nav class="crumbs" aria-label="Lokasi"><a href="<?= h(cu('')) ?>">CPNS</a><span>/</span><b>Panduan</b></nav>
    <h1>Panduan lengkap CPNS</h1>
    <p class="lead mute">Ringkasan yang enak dibaca, dari syarat sampai hari H. Detail resmi tiap tahun dan tiap instansi bisa berbeda, jadi selalu cocokkan dengan pengumuman di <a href="https://sscasn.bkn.go.id" target="_blank" rel="noopener">sscasn.bkn.go.id</a>.</p>
  </div>
</section>

<section class="sec bab-body" style="padding-top:1rem">
  <div class="wrap bab-layout">
    <aside class="bab-side">
      <div class="side-box">
        <b>Isi panduan</b>
        <?php foreach ($bagian as [$id, $j]): ?><a href="#<?= $id ?>"><?= h($j) ?></a><?php endforeach; ?>
      </div>
    </aside>
    <div class="bab-main">
      <article class="materi">
        <h2 id="sekilas">Sekilas tentang CPNS</h2>
        <p>Aparatur Sipil Negara (ASN) terdiri atas dua jenis: <b>Pegawai Negeri Sipil (PNS)</b> dan <b>Pegawai Pemerintah dengan Perjanjian Kerja (PPPK)</b>, sebagaimana diatur dalam UU Nomor 20 Tahun 2023 tentang ASN. Calon PNS (CPNS) adalah pelamar yang lulus seleksi dan sedang menjalani masa percobaan sebelum diangkat menjadi PNS.</p>
        <p>Seleksi CPNS dilakukan secara nasional lewat portal SSCASN milik BKN. Kamu hanya boleh memilih <b>satu formasi</b> di satu instansi pada satu periode seleksi, jadi pilih dengan matang.</p>
        <div class="tip"><b>Nilai dasar ASN: BerAKHLAK.</b> Berorientasi pelayanan, Akuntabel, Kompeten, Harmonis, Loyal, Adaptif, Kolaboratif. Ini sering jadi kunci jawaban TKP.</div>

        <h2 id="syarat">Syarat umum pelamar</h2>
        <p>Syarat umum mengacu pada PP Nomor 11 Tahun 2017 tentang Manajemen PNS beserta perubahannya. Setiap warga negara Indonesia punya kesempatan yang sama untuk melamar, dengan syarat:</p>
        <ul>
          <li>Berusia paling rendah 18 tahun dan paling tinggi 35 tahun saat melamar. Untuk jabatan tertentu, batas atasnya bisa sampai 40 tahun.</li>
          <li>Tidak pernah dipidana penjara 2 tahun atau lebih berdasarkan putusan pengadilan yang berkekuatan hukum tetap.</li>
          <li>Tidak pernah diberhentikan dengan hormat tidak atas permintaan sendiri atau tidak dengan hormat sebagai PNS, PPPK, prajurit TNI, anggota Polri, atau diberhentikan tidak dengan hormat sebagai pegawai swasta.</li>
          <li>Tidak berkedudukan sebagai calon PNS, PNS, prajurit TNI, atau anggota Polri.</li>
          <li>Tidak menjadi anggota atau pengurus partai politik atau terlibat politik praktis.</li>
          <li>Memiliki kualifikasi pendidikan sesuai persyaratan jabatan.</li>
          <li>Sehat jasmani dan rohani sesuai persyaratan jabatan.</li>
          <li>Bersedia ditempatkan di seluruh wilayah NKRI atau negara lain yang ditentukan instansi pemerintah.</li>
        </ul>
        <p>Instansi biasanya menambahkan syarat khusus, misalnya IPK minimal, akreditasi program studi, sertifikat profesi, atau STR untuk tenaga kesehatan. Baca pengumuman instansi pilihanmu sampai habis.</p>

        <h2 id="dokumen">Dokumen yang biasanya diminta</h2>
        <p>Siapkan versi pindaian (scan) yang jelas dan berukuran sesuai ketentuan, sebelum pendaftaran dibuka. Dokumen yang umum diminta:</p>
        <ul>
          <li>KTP elektronik dan Kartu Keluarga (untuk membuat akun SSCASN).</li>
          <li>Pas foto formal dan swafoto (selfie) sesuai ketentuan latar dan ukuran.</li>
          <li>Ijazah asli dan transkrip nilai asli yang dipindai.</li>
          <li>Surat lamaran dan surat pernyataan, bila instansi meminta, mengikuti format yang mereka sediakan.</li>
          <li>Dokumen pendukung sesuai formasi: sertifikat pendidik, STR, sertifikat bahasa, surat keterangan disabilitas, dan sebagainya.</li>
        </ul>
        <div class="tip"><b>Tips:</b> beri nama berkas yang rapi (misalnya <code>ijazah-nama.pdf</code>) dan cek ukuran maksimal sebelum mengunggah. Banyak pelamar gugur di administrasi hanya karena dokumen buram atau salah unggah.</div>

        <h2 id="daftar">Langkah daftar di SSCASN</h2>
        <ol>
          <li>Buka <b>sscasn.bkn.go.id</b>, buat akun dengan NIK dan nomor KK, lalu simpan Kartu Informasi Akun.</li>
          <li>Masuk, lengkapi biodata, dan unggah swafoto sesuai petunjuk.</li>
          <li>Pilih jenis seleksi, instansi, jabatan, dan lokasi formasi. Ingat, hanya satu formasi.</li>
          <li>Unggah dokumen yang diminta, lalu periksa resume pendaftaran dengan teliti.</li>
          <li>Klik akhiri pendaftaran. Setelah ini data tidak bisa diubah.</li>
          <li>Pantau pengumuman seleksi administrasi. Bila dinyatakan tidak memenuhi syarat, gunakan masa sanggah sesuai jadwal.</li>
          <li>Bila lolos, cetak kartu ujian dan cek jadwal serta lokasi SKD.</li>
        </ol>

        <h2 id="skd">SKD: format dan ambang batas</h2>
        <p>Seleksi Kompetensi Dasar dikerjakan dengan Computer Assisted Test (CAT): <b>110 soal dalam 100 menit</b>, dan nilaimu langsung tampil di layar begitu selesai.</p>
        <div class="scroll"><table class="mtbl">
          <tr><th>Subtes</th><th>Jumlah soal</th><th>Penilaian</th><th>Nilai maksimal</th><th>Ambang batas 2026</th></tr>
          <tr><td>TWK</td><td>30</td><td>Benar 5, salah/kosong 0</td><td>150</td><td><b>65</b></td></tr>
          <tr><td>TIU</td><td>35</td><td>Benar 5, salah/kosong 0</td><td>175</td><td><b>80</b></td></tr>
          <tr><td>TKP</td><td>45</td><td>Tiap opsi 1 sampai 5, kosong 0</td><td>225</td><td><b>166</b></td></tr>
          <tr><td><b>Total</b></td><td>110</td><td></td><td>550</td><td>311 (kumulatif minimum)</td></tr>
        </table></div>
        <p>Angka di atas untuk formasi umum sesuai KepmenPANRB Nomor 674 Tahun 2026. Formasi khusus memakai ketentuan berbeda, antara lain lulusan terbaik (cumlaude) dan diaspora dengan skor kumulatif minimal 311 dan TIU minimal 85, serta penyandang disabilitas dan putra/putri Papua dengan skor kumulatif minimal 286 dan TIU minimal 60.</p>
        <div class="tip"><b>Penting:</b> lolos ambang batas baru tiket untuk diperingkat. Yang lanjut ke SKB hanya peringkat teratas di formasimu sesuai kuota. Jadi bidik nilai setinggi mungkin. <a href="<?= h(cu('materi')) ?>">Mulai belajar dari peta materi</a>.</div>

        <h2 id="skb">SKB dan nilai akhir</h2>
        <p>Seleksi Kompetensi Bidang menguji kemampuan sesuai jabatan, misalnya tes CAT bidang, wawancara, praktik kerja, atau tes kesehatan dan kesamaptaan untuk jabatan tertentu. Bentuknya ditentukan instansi.</p>
        <p>Nilai akhir menggabungkan nilai SKD dan SKB dengan bobot yang ditetapkan pemerintah untuk tahun seleksi berjalan. Pada beberapa periode terakhir, bobotnya SKD 40% dan SKB 60%. Cek kembali ketentuan terbaru di pengumuman resmi.</p>

        <h2 id="hariH">Checklist hari H</h2>
        <ul>
          <li>Bawa KTP asli dan kartu ujian (atau dokumen lain yang disebut di pengumuman).</li>
          <li>Datang paling lambat 60 menit sebelum jadwal untuk registrasi dan pemeriksaan.</li>
          <li>Pakai pakaian sesuai ketentuan panitia. Biasanya kemeja putih dan bawahan gelap, tapi ikuti pengumumanmu.</li>
          <li>Jangan membawa HP, jam tangan pintar, atau alat elektronik ke ruang ujian.</li>
          <li>Manfaatkan sesi simulasi singkat sebelum tes untuk membiasakan diri dengan tampilan.</li>
          <li>Jawab semua soal. Tidak ada nilai minus, jadi soal kosong hanya merugikan.</li>
          <li>Atur tempo: lewati soal yang memakan waktu, tandai, dan kembali di akhir.</li>
        </ul>

        <h2 id="waspada">Waspada penipuan</h2>
        <p>Seleksi CPNS tidak dipungut biaya oleh pemerintah, dan nilai SKD dihitung otomatis oleh sistem CAT. Tidak ada yang bisa "membantu meloloskan" dengan bayaran. Abaikan tawaran joki, bocoran soal, atau jalur belakang, dan laporkan ke kanal resmi BKN atau instansi terkait.</p>
      </article>
      <div class="ctaband latih">
        <div><h2>Sudah paham alurnya? Waktunya menyiapkan SKD.</h2><p>Materi, latihan berpembahasan, dan tryout CAT, gratis untuk dimulai.</p></div>
        <a class="btn white" href="<?= h(cu(me() ? 'dashboard' : 'daftar')) ?>"><?= me() ? 'Ke dasbor' : 'Daftar gratis' ?> <?= icon('arrow') ?></a>
      </div>
    </div>
  </div>
</section>
