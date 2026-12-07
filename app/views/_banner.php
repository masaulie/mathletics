<?php
/**
 * Banner foto bergeser di beranda.
 * $slides: daftar ['tab','kicker','judul','isi','img','imgHp','alt','cred'=>[],'cta'=>[label,href,attr],'cta2'=>[label,href,attr]|null]
 * Slide pertama memakai <h1>, sisanya <h2>.
 */
$tombol = function (?array $c, string $kelas): string {
    if (!$c) return '';
    $luar = str_starts_with($c[1], 'http');
    return '<a class="' . $kelas . '" href="' . h($c[1]) . '"' . ($c[2] ?? '') . ($luar ? ' rel="noopener"' : '') . '>' . h($c[0]) . ($kelas === 'btn' ? ' ' . icon('arrow') : '') . '</a>';
};
$math = true;   // KaTeX untuk rumus melayang
$rumus = fn(string $img): array => str_contains($img, 'cpns')
    ? ['$\Sigma$', '$\log_2 8 = 3$', '$u_n = 2u_{n-1} + 1$', '$\sqrt[3]{27} = 3$', '$x^2 - y^2 = (x+y)(x-y)$', '$\dfrac{a}{b} \times 100\%$']
    : ['$\pi$', '$a^2 + b^2 = c^2$', '$x = \dfrac{-b \pm \sqrt{b^2 - 4ac}}{2a}$', '$\sqrt{144} = 12$', '$(a+b)^2 = a^2 + 2ab + b^2$', '$\int_0^1 x\,dx = \tfrac{1}{2}$'];
$credIc = ['book', 'shield', 'star'];
?>
<section class="bn-sec" aria-roledescription="carousel" aria-label="Sorotan Mathletics">
  <div class="wrap">
    <div class="bn" data-bn>
      <div class="bn-track">
        <?php foreach ($slides as $i => $s): $tag = $i === 0 ? 'h1' : 'h2'; ?>
        <article class="bn-slide<?= $i === 0 ? ' on' : '' ?> bn-<?= str_contains($s['img'], 'cpns') ? 'cpns' : 'mat' ?>" id="bn-<?= $i ?>" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> dari <?= count($slides) ?>: <?= h($s['tab']) ?>"<?= $i ? ' aria-hidden="true"' : '' ?>>
          <div class="bn-media">
            <picture class="bn-foto">
              <source media="(max-width:1023px)" srcset="<?= h(asset('img/' . $s['imgHp'])) ?>" width="900" height="720">
              <img src="<?= h(asset('img/' . $s['img'])) ?>" alt="<?= h($s['alt']) ?>" width="1920" height="1072"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
            </picture>
            <span class="foto-wm" aria-hidden="true">Math<b>letics</b></span>
            <div class="bn-hias">
              <?php foreach ($rumus($s['img']) as $k => $r): ?><span class="bn-rm r<?= $k + 1 ?>" aria-hidden="true"><?= h($r) ?></span><?php endforeach; ?>
            </div>
            <?php if (!empty($s['tag'])): ?>
            <div class="bn-nama">
              <small><?= h($s['tag'][0]) ?></small><b><?= h($s['tag'][1]) ?></b>
              <?php if (!empty($s['cred'])): ?>
              <ul class="bn-pill" aria-hidden="true">
                <?php foreach ($s['cred'] as $k => [$cb, $cs]): ?><li><?= icon($credIc[$k] ?? 'check') ?><span><b><?= h($cb) ?></b><small><?= h($cs) ?></small></span></li><?php endforeach; ?>
              </ul>
              <?php endif; ?>
            </div>
            <?php endif; ?>
          </div>
          <div class="bn-isi">
            <p class="bn-kicker"><?= h($s['kicker']) ?></p>
            <<?= $tag ?> class="bn-judul"><?= $s['judul'] ?></<?= $tag ?>>
            <p class="bn-teks"><?= h($s['isi']) ?></p>
            <div class="bn-cta"><?= $tombol($s['cta'], 'btn') ?><?= $tombol($s['cta2'] ?? null, 'bn-link') ?></div>
            <?php if (!empty($s['cred'])): ?>
            <ul class="bn-cred">
              <?php foreach ($s['cred'] as [$cb, $cs]): ?><li><b><?= h($cb) ?></b><span><?= h($cs) ?></span></li><?php endforeach; ?>
            </ul>
            <?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php if (count($slides) > 1): ?>
      <button type="button" class="bn-arah kiri" data-geser="-1" aria-label="Banner sebelumnya"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      <button type="button" class="bn-arah kanan" data-geser="1" aria-label="Banner berikutnya"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      <?php endif; ?>
    </div>
    <?php if (count($slides) > 1): ?>
    <div class="bn-nav" role="tablist" aria-label="Pilih banner">
      <?php foreach ($slides as $i => $s): ?>
      <button type="button" class="bn-tab<?= $i === 0 ? ' on' : '' ?>" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="bn-<?= $i ?>" data-ke="<?= $i ?>"><span><?= h($s['tab']) ?></span><i aria-hidden="true"></i></button>
      <?php endforeach; ?>
      <button type="button" class="bn-jeda" data-jeda aria-label="Jeda pergantian banner" aria-pressed="false"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path class="p-jeda" d="M8 5v14M16 5v14" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><path class="p-main" d="M7 5l12 7-12 7z" fill="currentColor"/></svg></button>
    </div>
    <?php endif; ?>
  </div>
</section>
