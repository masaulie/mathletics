<?php $title = 'CPNS'; $totalSoal = array_sum($soal); ?>
<div class="row" style="justify-content:space-between"><h1>CPNS</h1><a class="btn ghost" href="<?= h(cpns_url()) ?>" target="_blank" rel="noopener">Buka situs CPNS <?= icon('arrow') ?></a></div>
<?= flash_html($err) ?>
<div class="stack">
  <div class="stats">
    <a class="stat" href="<?= h(url('admin/cpns/peserta')) ?>"><div class="si"><?= icon('users') ?></div><div><b><?= $s['peserta'] ?></b><span>peserta (+<?= $s['baru7'] ?> minggu ini)</span></div></a>
    <a class="stat" href="<?= h(url('admin/cpns/peserta')) ?>"><div class="si"><?= icon('star') ?></div><div><b><?= $s['premium'] ?></b><span>premium aktif</span></div></a>
    <a class="stat" href="<?= h(url('admin/cpns/tryout')) ?>"><div class="si"><?= icon('test') ?></div><div><b><?= $s['sesi'] ?></b><span>tryout selesai (<?= $s['sesi7'] ?> minggu ini)</span></div></a>
    <div class="stat"><div class="si"><?= icon('check') ?></div><div><b><?= $s['latihan7'] ?></b><span>jawaban latihan 7 hari</span></div></div>
  </div>
  <div class="stats">
    <a class="stat" href="<?= h(url('admin/cpns/soal')) ?>"><div class="si"><?= icon('list') ?></div><div><b><?= $totalSoal ?></b><span>soal: TWK <?= $soal['TWK'] ?> &middot; TIU <?= $soal['TIU'] ?> &middot; TKP <?= $soal['TKP'] ?></span></div></a>
    <a class="stat" href="<?= h(url('admin/cpns/bab')) ?>"><div class="si"><?= icon('book') ?></div><div><b><?= $bab ?></b><span>bab materi</span></div></a>
    <div class="stat"><div class="si"><?= icon('grid') ?></div><div><b><?= $s['rata'] ?: '-' ?></b><span>rata-rata skor SKD</span></div></div>
    <div class="stat"><div class="si"><?= icon('shield') ?></div><div><b><?= $s['dinilai'] ? round($s['lulus'] / $s['dinilai'] * 100) . '%' : '-' ?></b><span>tryout lolos ambang</span></div></div>
  </div>
  <div class="cols c2">
    <div class="box">
      <h3>Tryout terbaru</h3>
      <?php foreach ($sesi as $r): ?>
        <div class="item"><span class="t"><b><?= h($r['nama']) ?></b><small><?= h($r['judul']) ?> &middot; <?= h(tgl($r['selesai'], true)) ?></small></span><span class="num"><?= (int)$r['total'] ?></span><?php if ($r['lulus'] !== null): ?><span class="badge <?= (int)$r['lulus'] ? 'hijau' : 'merah' ?>"><?= (int)$r['lulus'] ? 'Lolos' : 'Belum' ?></span><?php endif; ?></div>
      <?php endforeach; ?>
      <?php if (!$sesi): ?><p class="mute" style="margin:0">Belum ada tryout yang selesai.</p><?php endif; ?>
    </div>
    <div class="box">
      <h3>Peserta baru</h3>
      <?php foreach ($baru as $u): ?>
        <a class="item" href="<?= h(url('admin/cpns/peserta/' . $u['id'])) ?>"><span class="t"><b><?= h($u['nama']) ?></b><small><?= h($u['hp']) ?> &middot; daftar <?= h(tgl($u['dibuat'])) ?></small></span><?= icon('arrow') ?></a>
      <?php endforeach; ?>
      <?php if (!$baru): ?><p class="mute" style="margin:0">Belum ada peserta.</p><?php endif; ?>
    </div>
  </div>
  <div class="box">
    <h3>Bank soal bawaan</h3>
    <p class="mute">Situs ini membawa bab materi, soal, dan tryout bawaan. Tombol di bawah hanya menambahkan yang belum ada (misalnya setelah pembaruan), tanpa menimpa soal yang sudah kamu ubah.</p>
    <form method="post" action="<?= h(url('admin/cpns/impor')) ?>"><?= csrf_field() ?><button class="btn dark sm" type="submit">Pasang soal bawaan yang belum ada</button></form>
  </div>
</div>
