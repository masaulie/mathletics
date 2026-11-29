<?php $title = 'Akun saya'; ?>
<section class="sec">
  <div class="wrap narrow2">
    <h1>Akun saya</h1>
    <?= flash_html($err) ?>
    <div class="box" style="margin-bottom:1rem">
      <div class="row" style="justify-content:space-between"><div><b>Status akun</b><p class="mute" style="margin:0"><?= $premium ? 'Premium aktif sampai ' . h(tgl($premium)) : 'Gratis' ?></p></div><?php if (!$premium): ?><a class="btn sm" href="<?= h(cu('premium')) ?>">Upgrade Premium</a><?php endif; ?></div>
    </div>
    <form class="box" method="post" action="<?= h(cu('akun')) ?>" style="margin-bottom:1rem">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
      <h3>Profil</h3>
      <div class="field"><label for="nama">Nama</label><input type="text" id="nama" name="nama" value="<?= h($u['nama']) ?>" required></div>
      <div class="field"><label>Nomor WhatsApp</label><input type="text" value="<?= h($u['hp'] ?? '') ?>" disabled><div class="hint">Untuk mengganti nomor, hubungi admin.</div></div>
      <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= h($u['email'] ?? '') ?>"></div>
      <button class="btn" type="submit">Simpan profil</button>
    </form>
    <form class="box" method="post" action="<?= h(cu('akun')) ?>">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="sandi">
      <h3>Ganti password</h3>
      <div class="field"><label for="lama">Password saat ini</label><input type="password" id="lama" name="lama" autocomplete="current-password" required></div>
      <div class="field"><label for="baru">Password baru</label><input type="password" id="baru" name="baru" autocomplete="new-password" minlength="8" required></div>
      <div class="field"><label for="ulang">Ulangi password baru</label><input type="password" id="ulang" name="ulang" autocomplete="new-password" minlength="8" required></div>
      <button class="btn" type="submit">Ganti password</button>
    </form>
  </div>
</section>
