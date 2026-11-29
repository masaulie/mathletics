<?php $title = 'Masuk ke akun CPNS'; ?>
<section class="authpage">
  <div class="wrap auth-grid">
    <div class="auth-card">
      <h1>Masuk dulu, yuk.</h1>
      <p class="mute">Progres latihan dan nilai tryoutmu menunggu di dalam.</p>
      <?= flash_html($err) ?>
      <form method="post" action="<?= h(cu('masuk')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field"><label for="ident">Nomor WhatsApp atau email</label><input type="text" id="ident" name="ident" value="<?= h($ident) ?>" autocomplete="username" required placeholder="0812xxxxxxxx"></div>
        <div class="field"><label for="sandi">Password</label><input type="password" id="sandi" name="sandi" autocomplete="current-password" required></div>
        <button class="btn block" type="submit">Masuk <?= icon('arrow') ?></button>
      </form>
      <p class="auth-alt">Belum punya akun? <a href="<?= h(cu('daftar')) ?>">Daftar gratis</a></p>
      <?php if (setting('wa')): ?><p class="hint" style="text-align:center">Lupa password? <a href="<?= h(wa_link(setting('wa'), 'Halo Mathletics, saya lupa password akun CPNS saya.')) ?>" rel="noopener">Minta reset lewat WhatsApp</a>.</p><?php endif; ?>
    </div>
    <div class="auth-art">
      <img src="<?= h(asset('img/korpri-abdi.webp')) ?>" alt="" width="473" height="480" class="auth-wm">
      <h2>Satu langkah lebih dekat ke NIP.</h2>
      <ul class="ticks light">
        <li><?= icon('check') ?><span>Latihan per bab dengan pembahasan</span></li>
        <li><?= icon('clock') ?><span>Tryout simulasi CAT 100 menit</span></li>
        <li><?= icon('grid') ?><span>Dasbor yang menunjukkan bab terlemahmu</span></li>
      </ul>
    </div>
  </div>
</section>
