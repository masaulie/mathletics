<?php $title = 'Pengaturan'; ?>
<h1>Pengaturan</h1>
<div class="tabs" id="ptabs" role="tablist">
  <a href="#bayar" role="tab">Usaha &amp; pembayaran</a>
  <a href="#beranda" role="tab">Beranda</a>
  <a href="#cpns" role="tab">CPNS</a>
  <a href="#lanjut" role="tab">Lanjutan</a>
</div>
<form class="box" method="post" action="<?= h(url('admin/pengaturan')) ?>" enctype="multipart/form-data" style="max-width:720px">
  <?= csrf_field() ?>
  <input type="hidden" name="_tab" id="ptab" value="bayar">
  <section data-tab="bayar">
    <h2>Usaha &amp; pembayaran</h2>
    <div class="field"><label for="nama_usaha">Nama usaha</label><input type="text" id="nama_usaha" name="nama_usaha" value="<?= h(setting('nama_usaha', 'Mathletics')) ?>"></div>
    <div class="field"><label for="wa">Nomor WhatsApp Business</label><input type="tel" id="wa" name="wa" inputmode="tel" value="<?= h(setting('wa')) ?>" placeholder="6281234567890"></div>
    <div class="field"><label for="instruksi_bayar">Petunjuk pembayaran (tampil di halaman pendaftaran)</label><textarea id="instruksi_bayar" name="instruksi_bayar" rows="5"><?= h(setting('instruksi_bayar')) ?></textarea><div class="hint">Tulis nama bank, nomor rekening, dan atas nama.</div></div>
    <div class="field"><label for="qris">Gambar QRIS (PNG atau JPG)</label><input type="file" id="qris" name="qris" accept="image/png,image/jpeg"><?php if (setting('qris')): ?><div class="hint">QRIS sudah terpasang. Pilih berkas baru untuk menggantinya.</div><?php endif; ?></div>
  </section>
  <section data-tab="beranda">
    <h2>Beranda</h2>
    <div class="field"><label for="tka_label">Nama ujian (judul beranda)</label><input type="text" id="tka_label" name="tka_label" value="<?= h(setting('tka_label', 'TKA SMP 2027')) ?>"></div>
    <div class="field"><label for="tka_tanggal">Tanggal ujian (hitung mundur)</label><input type="date" id="tka_tanggal" name="tka_tanggal" value="<?= h(setting('tka_tanggal', '2027-03-29')) ?>"><div class="hint">Setelah tanggal ini lewat, kartu hitung mundur otomatis hilang.</div></div>
    <div class="field"><label for="tka_info">Jawaban FAQ "Kapan ujiannya?"</label><textarea id="tka_info" name="tka_info" rows="3"><?= h(setting('tka_info')) ?></textarea><div class="hint">Kosongkan untuk memakai kalimat otomatis dari tanggal di atas. Cocokkan dengan sumber resmi sebelum diisi.</div></div>
    <div class="field"><label for="pengajar_nama">Nama pengajar</label><input type="text" id="pengajar_nama" name="pengajar_nama" value="<?= h(setting('pengajar_nama')) ?>"></div>
    <div class="field"><label for="pengajar_bio">Profil pengajar</label><textarea id="pengajar_bio" name="pengajar_bio" rows="5"><?= h(setting('pengajar_bio')) ?></textarea><div class="hint">Latar belakang dan pengalaman mengajar. Bagian "Pengajar" baru tampil di beranda kalau nama dan profil sama-sama terisi.</div></div>
    <div class="field"><label for="testimoni">Testimoni</label><textarea id="testimoni" name="testimoni" rows="5" placeholder="Ibu Rina, orang tua siswa | Anak saya jadi berani bertanya."><?= h(setting('testimoni')) ?></textarea><div class="hint">Satu testimoni per baris, format: <code>Nama | isi testimoni</code>. Pakai hanya testimoni asli dan sudah diizinkan. Kosong berarti bagian ini tidak tampil.</div></div>
    <div class="field"><label for="garansi">Jaminan atau kebijakan pengembalian</label><textarea id="garansi" name="garansi" rows="4"><?= h(setting('garansi')) ?></textarea><div class="hint">Tampil di beranda dan di halaman Syarat. Tulis hanya yang benar-benar Anda berikan. Kosong berarti tidak tampil.</div></div>
  </section>
  <section data-tab="cpns">
    <h2>CPNS</h2>
    <div class="field"><label for="cpns_url">Alamat situs CPNS</label><input type="url" id="cpns_url" name="cpns_url" value="<?= h(setting('cpns_url')) ?>" placeholder="https://cpns.mathletics.id/"><div class="hint">Tujuan tombol CPNS di navbar, popup, dan banner beranda. Kosongkan untuk memakai https://cpns.mathletics.id/. Kalau subdomain belum aktif, isi dengan https://mathletics.id/cpns.</div></div>
    <div class="field"><label for="cpns_durasi">Masa aktif Premium (teks)</label><input type="text" id="cpns_durasi" name="cpns_durasi" value="<?= h(setting('cpns_durasi')) ?>" placeholder="3 bulan"></div>
    <?php foreach (['bimbel' => 'Bimbel Intensif', 'mandiri' => 'Belajar Mandiri', 'tryout' => 'Paket Tryout'] as $k => $nm): $kh = $k === 'tryout' ? 'cpns_harga' : 'cpns_harga_' . $k; ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="field"><label for="<?= $kh ?>">Harga <?= $nm ?></label><input type="text" id="<?= $kh ?>" name="<?= $kh ?>" value="<?= h(setting($kh)) ?>" placeholder="<?= h(CPNS_HARGA_BAWAAN[$k][0]) ?>"><div class="hint">Kosong = <?= h(CPNS_HARGA_BAWAAN[$k][0]) ?>.</div></div>
      <div class="field"><label for="cpns_normal_<?= $k ?>">Harga normal (dicoret)</label><input type="text" id="cpns_normal_<?= $k ?>" name="cpns_normal_<?= $k ?>" value="<?= h(setting('cpns_normal_' . $k, CPNS_HARGA_BAWAAN[$k][1])) ?>"><div class="hint">Kosongkan kalau tidak sedang diskon.</div></div>
    </div>
    <?php endforeach; ?>
  </section>
  <section data-tab="lanjut">
    <h2>Lanjutan</h2>
    <div class="field"><label for="analitik">Kode analitik (opsional)</label><textarea id="analitik" name="analitik" rows="3" spellcheck="false"><?= h(setting('analitik')) ?></textarea><div class="hint">Tempel snippet dari Google Analytics, Plausible, atau Meta Pixel. Dipasang di halaman publik saja, bukan di panel admin atau siswa. Hanya tempel kode dari sumber yang Anda percaya.</div></div>
  </section>
  <div class="row" style="margin-top:1rem"><button class="btn" type="submit">Simpan semua</button><span class="hint" style="margin:0">Semua tab tersimpan sekaligus.</span></div>
</form>
<script>
(function(){var t=document.querySelectorAll('#ptabs a'),s=document.querySelectorAll('section[data-tab]');
function buka(k){var ada=false,h=document.getElementById('ptab');if(h)h.value=k;s.forEach(function(x){var on=x.getAttribute('data-tab')===k;x.hidden=!on;ada=ada||on});if(!ada)return buka('bayar');
t.forEach(function(a){var on=a.getAttribute('href')==='#'+k;if(on)a.setAttribute('aria-current','page');else a.removeAttribute('aria-current')})}
t.forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();var k=a.getAttribute('href').slice(1);history.replaceState(null,'','#'+k);buka(k)})});
buka(location.hash.slice(1)||'bayar');
/* field wajib/invalid di tab tersembunyi: buka tabnya dulu */
document.addEventListener('invalid',function(e){var sec=e.target.closest&&e.target.closest('section[data-tab]');if(sec&&sec.hidden)buka(sec.getAttribute('data-tab'))},true);})();
</script>
