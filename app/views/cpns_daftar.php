<?php
$title = 'Daftar Gratis: Belajar SKD CPNS 2026';
$desc = 'Buat akun gratis untuk latihan soal SKD CPNS berpembahasan dan tryout simulasi CAT. Cukup nama dan nomor WhatsApp.';
?>
<section class="authpage">
  <div class="wrap auth-grid">
    <div class="auth-card">
      <h1>Buat akun gratis.</h1>
      <p class="mute">Satu menit saja. Setelah ini semua materi, latihan, dan tryout gratis langsung terbuka.</p>
      <?= flash_html($err) ?>
      <form method="post" action="<?= h(cu('daftar')) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="field"><label for="nama">Nama panggilan</label><input type="text" id="nama" name="nama" value="<?= h($old['nama']) ?>" autocomplete="name" required></div>
        <div class="field"><label for="hp">Nomor WhatsApp</label><input type="tel" id="hp" name="hp" value="<?= h($old['hp']) ?>" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" required><div class="hint">Dipakai untuk masuk dan kabar penting saja. Tidak kami sebar.</div></div>
        <div class="field"><label for="email">Email (boleh kosong)</label><input type="email" id="email" name="email" value="<?= h($old['email']) ?>" autocomplete="email"></div>
        <div class="field"><label for="sandi">Buat password</label><input type="password" id="sandi" name="sandi" autocomplete="new-password" minlength="8" required><div class="hint">Minimal 8 karakter.</div></div>
        <div class="field"><label class="check"><input type="checkbox" name="setuju" value="1" required><span>Saya setuju dengan <a href="<?= h(main_url('syarat')) ?>" target="_blank" rel="noopener">syarat</a> dan <a href="<?= h(main_url('privasi')) ?>" target="_blank" rel="noopener">kebijakan privasi</a> Mathletics.</span></label></div>
        <button class="btn block" type="submit">Buat akun dan mulai belajar <?= icon('arrow') ?></button>
      </form>
      <p class="auth-alt">Sudah punya akun? <a href="<?= h(cu('masuk')) ?>">Masuk</a></p>
    </div>
    <div class="auth-art">
      <img src="<?= h(asset('img/korpri-abdi.webp')) ?>" alt="" width="473" height="480" class="auth-wm">
      <h2>Yang kamu dapat, gratis:</h2>
      <ul class="ticks light">
        <li><?= icon('book') ?><span>Semua materi TWK, TIU, TKP</span></li>
        <li><?= icon('check') ?><span>Ratusan soal latihan berpembahasan</span></li>
        <li><?= icon('clock') ?><span>Tryout SKD dan mini tryout per subtes</span></li>
        <li><?= icon('grid') ?><span>Rapor progres per bab</span></li>
      </ul>
    </div>
  </div>
</section>
