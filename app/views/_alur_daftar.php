<?php
/**
 * Alur pendaftaran tiga langkah: formulir, pembayaran, kartu akun.
 * $alur: ['judul','lead','form'=>[label...],'bayar'=>[total, catatan],'kartu'=>[judul, baris=>[[k,v]...]],'langkah'=>[[judul,isi]x3],'cta'=>[label,href],'cta2'=>[label,href]|null]
 */
?>
<section class="sec" id="daftar">
  <div class="wrap">
    <div class="sec-head center">
      <p class="kicker">Cara daftar</p>
      <h2><?= h($alur['judul']) ?></h2>
      <p class="mute sec-lead"><?= h($alur['lead']) ?></p>
    </div>
    <div class="ad-card">
    <div class="ad-head"><span class="ad-logo">Math<b>letics</b></span><span class="ad-head-t">Alur pendaftaran</span></div>
    <ol class="ad" data-ad>
      <?php foreach ($alur['langkah'] as $i => [$j, $t]): ?>
      <li class="ad-step">
        <div class="ad-mock" aria-hidden="true">
          <?php if ($i === 0): ?>
            <div class="mk mk-form">
              <b class="mk-h">Formulir pendaftaran</b>
              <?php foreach ($alur['form'] as $f): ?><span class="mk-f"><small><?= h($f) ?></small><i></i></span><?php endforeach; ?>
              <span class="mk-btn">Daftar</span>
            </div>
          <?php elseif ($i === 1): ?>
            <div class="mk mk-bayar">
              <div><small>Total pembayaran</small><b class="num"><?= h($alur['bayar'][0]) ?></b><span class="mk-chip"><?= h($alur['bayar'][1]) ?></span></div>
              <svg class="mk-qr" viewBox="0 0 21 21" width="84" height="84"><?php
                // pola ala QR, hanya hiasan
                $finder = function (int $x, int $y): ?bool {
                    foreach ([[0, 0], [14, 0], [0, 14]] as [$fx, $fy]) {
                        $dx = $x - $fx; $dy = $y - $fy;
                        if ($dx < -1 || $dy < -1 || $dx > 7 || $dy > 7) continue;
                        if ($dx < 0 || $dy < 0 || $dx > 6 || $dy > 6) return false;
                        $m = max(abs($dx - 3), abs($dy - 3));
                        return $m !== 2;
                    }
                    return null;
                };
                for ($y = 0; $y < 21; $y++) for ($x = 0; $x < 21; $x++) {
                    $f = $finder($x, $y);
                    if ($f ?? (crc32($x . ':' . $y) % 7 < 3)) echo '<rect x="' . $x . '" y="' . $y . '" width="1" height="1"/>';
                }
              ?></svg>
            </div>
          <?php else: ?>
            <div class="mk mk-kartu">
              <div class="mk-kartu-h"><span><?= h($alur['kartu'][0]) ?></span><em>Aktif</em></div>
              <?php foreach ($alur['kartu'][1] as [$k, $v]): ?><div class="mk-row"><small><?= h($k) ?></small><b><?= h($v) ?></b></div><?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        <span class="ad-no">Langkah <?= $i + 1 ?></span>
        <h3><?= h($j) ?></h3>
        <p><?= h($t) ?></p>
      </li>
      <?php endforeach; ?>
    </ol>
    <div class="ad-nav" aria-hidden="true">
      <button type="button" class="ad-arah" data-ad-geser="-1" tabindex="-1"><svg viewBox="0 0 24 24" width="18" height="18"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      <span class="ad-dots"><?php foreach ($alur['langkah'] as $i => $_): ?><i<?= $i === 0 ? ' class="on"' : '' ?>></i><?php endforeach; ?></span>
      <button type="button" class="ad-arah" data-ad-geser="1" tabindex="-1"><svg viewBox="0 0 24 24" width="18" height="18"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
    </div>
    </div>
    <div class="ad-cta">
      <a class="btn" href="<?= h($alur['cta'][1]) ?>"><?= h($alur['cta'][0]) ?> <?= icon('arrow') ?></a>
      <?php if (!empty($alur['cta2'])): ?><a class="btn ghost" href="<?= h($alur['cta2'][1]) ?>"><?= h($alur['cta2'][0]) ?></a><?php endif; ?>
    </div>
  </div>
</section>
