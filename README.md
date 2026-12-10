# Platform Belajar Mathletics (rilis 1)

PHP 8.1 atau lebih baru + MySQL. Tanpa composer, tanpa proses build.

## Isi rilis 1
- Publik: beranda dengan popup pilih jenjang (hanya SMP aktif, jenjang lain masuk daftar tunggu), katalog dan detail paket, pendaftaran + unggah bukti bayar, tes diagnostik gratis dengan hasil per topik.
- Login satu halaman, dua peran (Siswa / Admin), ganti password, batas percobaan login.
- Panel siswa: Hari ini, Materi per pertemuan, Jadwal, Tes dan riwayat.
- Panel admin (desain sendiri: `assets/css/admin.css`, `assets/js/admin.js`, ikon `ico()` di `app/lib/admin_kit.php`). Menu dalam grup yang bisa dilipat: Ringkasan, Pembayaran, Pengguna (siswa, peserta CPNS, daftar tunggu), Bimbel (Paket & kelas, Bank soal, Tes), CPNS (Tryout, Bank soal, Materi), ASAS, Sistem (Pratinjau & cek konten, Pengaturan, Log aktivitas).
- Ringkasan: daftar tindakan lintas produk (bukti bayar, pengingat bayar via WA, Premium hampir habis, siswa pasif), kesehatan konten, aktivitas terbaru, kuota.
- Paket & kelas: satu halaman per paket dengan tab Pertemuan & materi (saklar buka/tutup langsung), Tes, Siswa, Pengaturan paket.
- Bank soal (Bimbel dan CPNS): panel topik/bab, filter tingkat & status, aksi massal (aktifkan, nonaktifkan, pindah, hapus), info "dipakai di N tes/tryout", ekspor CSV yang bisa diimpor ulang. Builder soal dengan pratinjau langsung, sisip rumus, klik huruf untuk kunci, "Simpan & tulis lagi", navigasi soal sebelumnya/berikutnya, Ctrl+S.
- Pratinjau (`/admin/pratinjau`): buka dashboard siswa per paket, dashboard CPNS gratis/premium, atau "Lihat sebagai" akun tertentu. Mode ini hanya-baca: semua POST diblokir dan `q()` menolak INSERT/UPDATE/DELETE. Akun bayangan `pratinjau-*@mathletics.local` disembunyikan dari daftar dan statistik.
- Profil terpadu `/admin/orang/{id}`, pencarian global di topbar (tekan `/`), paginasi dan unduh CSV di semua daftar.
- Migrasi panel admin: indeks dan tabel `cpns_bayar` dipasang otomatis saat admin membuka panel; naikkan `ADMIN_SKEMA` bila menambah migrasi baru.
- Belum ada (rilis 2): XP, streak, level, lencana, peta belajar, laporan otomatis, akun orang tua.

## Platform CPNS (cpns.mathletics.id)
- Subdomain `cpns.mathletics.id` dilayani aplikasi yang sama lewat folder jembatan `cpns.mathletics.id/` (jangan dihapus). Di domain utama, platform yang sama terbuka di `/cpns`.
- Isi: beranda CPNS, peta materi 24 bab (TWK, TIU, TKP), latihan per bab dengan pembahasan langsung, tryout simulasi CAT (110 soal 100 menit, panel nomor, ragu-ragu, simpan otomatis), hasil per subtes dan per bab, dasbor progres, panduan CPNS, halaman Premium, akun peserta (daftar sendiri pakai nomor WhatsApp).
- Tabel `cpns_*` dan bank soal bawaan (465 soal, 6 tryout) terpasang otomatis saat halaman CPNS pertama kali dibuka. Sumbernya `app/data/cpns-seed.json`.
- Panel admin: menu CPNS di `/admin/cpns` (peserta dan aktivasi Premium, tryout dan susun ulang otomatis, bank soal dengan gambar dan impor CSV, materi). Harga Premium diatur di Pengaturan.
- Mengubah atau menambah konten bawaan: sunting `tools/cpns/konten/*.txt` atau generator `tools/cpns/gen.py`, jalankan `python3 tools/cpns/build.py`, lalu naikkan `CPNS_SKEMA` di `app/lib/cpns.php` agar isi baru terpasang otomatis di hosting, atau klik "Pasang soal bawaan yang belum ada" di admin. Soal yang sudah ada tidak ditimpa.

## Ujian ASAS di asas.mathletics.id
Root subdomain: `public_html/asas`. Halaman, gaya, dan soal dilayani statis; hanya `api.php` yang memakai PHP (tanpa database, tanpa sesi). Satu berkas per siswa di `storage/asas`.

### IPS 7 (alamat utama asas.mathletics.id)
- Halaman di root `asas/` (index.html, app.css, app.js, api.php), bersama berkas soal terbit (`asas/data/soal-*.json`) dan gambar (`asas/gambar/`). Data peserta di `storage/asas/peserta`. Alamat lama `/ips` diarahkan ke halaman utama.
- Panel admin: `/admin/asas` (buka/tutup ujian, pantau, buka kunci perangkat, reset, CSV) dan `/admin/asas/soal` (edit soal, kunci, hint, gambar).
- Setelah mengubah `asas/app.css`, `asas/app.js`, atau `tools/asas/soal.txt`: jalankan `python3 tools/asas/build.py`.
- Uji beban: `node tools/asas/uji-beban.mjs https://asas.mathletics.id 128` (buka ujian dan set menit kirim 0 dulu, kosongkan peserta setelahnya).

### Koding dan Kecerdasan Artifisial (asas.mathletics.id/kka)
- Kelas 8 dan 9, masuk dengan nama, nomor absen, dan kelas. 90 menit, tombol Kumpulkan aktif mulai menit ke-70 (bisa diubah di panel). 40 butir: A etika digital, pilihan ganda (situasi + layar chat/notifikasi/AI tiruan), B olah data, C enkripsi data, D studio desain dan video. Nilai = butir benar x 2,5, tanpa poin parsial.
- Berkas di `asas/kka/`: `index.html`, `kka.css`, `rumus.js`, `butir.js`, `kka.js`, `api.php`. Data per siswa `storage/asas/kka/peserta`.
- Antrean untuk 300 siswa serentak di hosting bersama: tombol "Simpan jawaban" di butir hanya menandai (jawaban sudah tersimpan di HP). Ke server dikirim pada detik acak 20-45 setelah perubahan; tombol Simpan di atas 1-6 detik acak; saat waktu habis kiriman disebar 0-30 detik. Server memproses paling banyak 8 permintaan bersamaan (`KKA_SLOT`), sisanya dijawab `sibuk` dan HP mencoba lagi 3-12 detik kemudian. Naskah disalin ke berkas PHP (OPcache) agar tidak diurai ulang tiap simpan. Uji beban 300 siswa: semua berhasil, simpan median 4 ms.
- Naskah dan kunci: `app/data/kka-soal.json` (hanya di server). Server menerbitkan salinan tanpa kunci ke `asas/data/kka-<versi>.json` (dirujuk halaman sebagai `../data`) otomatis setiap kali naskah berubah. Spreadsheet dinilai ulang di server dengan data uji (`uji`) yang diubah diam-diam, jadi angka yang diketik manual tidak lolos.
- Panel admin `/admin/kka`: buka/tutup, durasi (bawaan 90 menit), daftar kelas, pantau, detail per siswa (buka kunci HP, tambah 10 menit, batalkan pengumpulan, reset), rekap per butir, naskah dan kunci, CSV nilai (+ jawaban).
- Setelah mengubah `asas/kka/kka.css` atau `asas/kka/*.js`: `python3 tools/kka/build.py`. Tes: `node tools/kka/uji.mjs` (mesin rumus JS + PHP dan penilaian semua butir); uji peramban ujung ke ujung: lihat petunjuk di `tools/kka/uji-peramban.mjs`.

## Cara pasang di cPanel
1. Cadangkan isi `public_html` lama (zip + ekspor database) dan pindahkan keluar dari `public_html`.
2. cPanel > "Select PHP Version": pilih 8.1 atau lebih baru. Pastikan ekstensi `pdo_mysql`, `mbstring`, `fileinfo` aktif.
3. cPanel > "MySQL Databases": buat database kosong baru, buat user baru dengan password kuat, hubungkan user ke database (ALL PRIVILEGES). Jangan pakai database dan user lama.
4. File Manager > `public_html` > Upload `mathletics-platform.zip` > klik kanan > Extract. Isi zip langsung berada di `public_html` (ada `index.php`, `install.php`, folder `app`, `assets`, `storage`).
5. Buka `https://mathletics.id/install.php`, isi data database dan akun admin, klik Pasang.
6. **Hapus `install.php`** dari File Manager segera setelah berhasil.
7. Masuk di `/masuk` tab Admin. Lengkapi: Pengaturan (WhatsApp, rekening, QRIS), ganti 7 soal contoh dengan bank soal sendiri (tes diagnostik publik memakai soal yang dipilih di menu Tes), isi judul/topik/tanggal/tautan/berkas tiap pertemuan lalu buka (centang "Materi terbuka").

## Keamanan yang sudah ada
Password di-hash, prepared statement, token CSRF di semua form, cookie sesi HttpOnly + SameSite, pengecekan peran di server, batas login gagal, unggahan divalidasi isi file (bukan ekstensi) dan disimpan di folder terkunci (`storage/`), kuota ditegakkan dalam transaksi, honeypot anti-bot. Folder `app/` dan `storage/` dilindungi `.htaccess` (Apache/LiteSpeed). Setelah pasang, buka `https://mathletics.id/app/config.php` dan `https://mathletics.id/storage/` untuk memastikan hasilnya "Forbidden".

## Catatan
- Backup: aktifkan backup otomatis cPanel dan unduh ekspor database + folder `storage` secara berkala.
- Data anak: kumpulkan seminimal mungkin, minta persetujuan orang tua (sudah ada di form), siapkan jalur penghapusan data atas permintaan. Tinjau aspek hukum perlindungan data pribadi dengan ahlinya.
- Soal contoh bertanda "soal contoh" di bank soal sampai kamu menyuntingnya.
