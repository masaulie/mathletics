<?php
$title = 'ASAS IPS 7';
$lab = ['selesai' => ['Terkirim', 'hijau'], 'mengerjakan' => ['Mengerjakan', 'kuning'], 'menunggu' => ['Menunggu kiriman', 'kuning'], 'habis' => ['Waktu habis', 'merah']];
?>
<?= ui_head('Ujian ASAS IPS 7 ' . ($set['buka'] ? '<span class="badge hijau">Dibuka</span>' : '<span class="badge">Ditutup</span>'), [], ui_btn(url('admin/asas/hasil.csv'), 'Unduh nilai', 'download') . ui_btn(asas_url('ips/'), 'Buka halaman ujian', 'external', 'ghost', 'target="_blank" rel="noopener"')) ?>
<?= ui_tabs(['pantau' => ['Pantau peserta', url('admin/asas'), $semua], 'soal' => ['Soal', url('admin/asas/soal'), $nSoal]], 'pantau') ?>
<div class="stack">
  <div class="kpis" style="margin:0">
    <div class="kpi in"><span class="ki"><?= ico('users') ?></span><span><span class="kl">Peserta masuk</span><span class="kv"><?= $semua ?></span></span></div>
    <div class="kpi wr"><span class="ki"><?= ico('clock') ?></span><span><span class="kl">Sedang mengerjakan</span><span class="kv"><?= $hit['mengerjakan'] ?></span></span></div>
    <div class="kpi ok"><span class="ki"><?= ico('check') ?></span><span><span class="kl">Terkirim</span><span class="kv"><?= $hit['selesai'] ?></span></span></div>
    <div class="kpi ac"><span class="ki"><?= ico('alert') ?></span><span><span class="kl">Habis, belum kirim</span><span class="kv"><?= $hit['menunggu'] + $hit['habis'] ?></span></span></div>
  </div>
  <div class="cols c2" style="align-items:start">
    <div class="box">
      <h3>Pintu ujian: <?= $set['buka'] ? '<span class="badge hijau">Dibuka</span>' : '<span class="badge merah">Ditutup</span>' ?></h3>
      <p class="mute" style="font-size:.9rem"><?= $set['buka'] ? 'Siswa bisa masuk sekarang. Tutup setelah semua masuk supaya tidak ada yang iseng mendaftar.' : 'Siswa belum bisa masuk. Buka tepat saat ujian dimulai.' ?></p>
      <form method="post" action="<?= h(url('admin/asas/buka')) ?>"><?= csrf_field() ?><input type="hidden" name="buka" value="<?= $set['buka'] ? '0' : '1' ?>"><button class="btn <?= $set['buka'] ? 'ghost' : '' ?> block" type="submit"><?= $set['buka'] ? 'Tutup pintu masuk' : 'Buka ujian' ?></button></form>

    </div>
    <details class="box">
      <summary><b>Pengaturan ujian</b> <span class="mute" style="font-size:.85rem"><?= (int)$set['durasi'] ?> menit, kirim menit ke-<?= (int)$set['kirim'] ?></span></summary>
      <form method="post" action="<?= h(url('admin/asas/set')) ?>" style="margin-top:14px"><?= csrf_field() ?>
        <div class="row">
          <div class="field grow"><label for="durasi">Durasi (menit)</label><input type="number" id="durasi" name="durasi" min="1" max="300" value="<?= (int)$set['durasi'] ?>"></div>
          <div class="field grow"><label for="kirim">Kirim mulai menit</label><input type="number" id="kirim" name="kirim" min="0" max="300" value="<?= (int)$set['kirim'] ?>"></div>
          <div class="field grow"><label for="toleransi">Toleransi kirim</label><input type="number" id="toleransi" name="toleransi" min="0" max="1440" value="<?= (int)$set['toleransi'] ?>"></div>
        </div>
        <p class="hint">Mengubah durasi saat ujian berjalan langsung berlaku untuk semua siswa dan sampai ke HP mereka dalam sekitar 4 menit. Toleransi: menit tambahan untuk menerima kiriman HP yang sinyalnya putus.</p>
        <div class="field"><label for="pgk">Penilaian pilihan ganda kompleks</label><select id="pgk" name="pgk"><option value="tepat" <?= $set['pgk'] === 'tepat' ? 'selected' : '' ?>>Harus tepat semua</option><option value="parsial" <?= $set['pgk'] === 'parsial' ? 'selected' : '' ?>>Sebagian: (benar - salah) / jumlah kunci</option></select></div>
        <div class="field"><label class="check"><input type="checkbox" name="acak" value="1" <?= $set['acak'] ? 'checked' : '' ?>><span>Acak urutan soal tiap siswa</span></label></div>
        <div class="field"><label class="check"><input type="checkbox" name="lihat_nilai" value="1" <?= $set['lihat_nilai'] ? 'checked' : '' ?>><span>Tampilkan nilai ke siswa setelah kirim</span></label></div>
        <button class="btn" type="submit">Simpan pengaturan</button>
      </form>
    </details>
  </div>
  <div class="row" style="justify-content:space-between">
    <div class="tabs" style="margin:0"><a href="<?= h(url('admin/asas')) ?>"<?= $kelas === '' ? ' aria-current="page"' : '' ?>>Semua (<?= $semua ?>)</a><?php foreach (ASAS_KELAS as $k): ?><a href="<?= h(url('admin/asas?kelas=' . $k)) ?>"<?= $kelas === $k ? ' aria-current="page"' : '' ?>><?= $k ?> (<?= $jml[$k] ?? 0 ?>)</a><?php endforeach; ?></div>
    <label class="check"><input type="checkbox" id="segar"><span>Segarkan tiap 30 detik</span></label>
  </div>
  <div class="box"><div class="scroll"><table class="tbl res">
    <thead><tr><th>Kelas</th><th>Nama</th><th>Status</th><th>Terjawab</th><th>Kekuatan</th><th>Nilai</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): [$t, $c] = $lab[$r['st']]; ?>
      <tr><td data-l="Kelas"><?= h($r['kelas']) ?> / <?= (int)$r['absen'] ?></td><td data-l="Nama"><?= h($r['nama']) ?></td>
      <td data-l="Status"><span><span class="badge <?= $c ?>"><?= $t ?></span> <small class="mute"><?= $r['st'] === 'mengerjakan' ? 'sisa ' . ceil($r['sisa'] / 60) . ' mnt' : ($r['selesai'] ? date('H.i', $r['selesai']) . ($r['telat'] > 60 ? ', telat ' . ceil($r['telat'] / 60) . ' mnt' : '') : '') ?><?= $r['kunci'] === null ? ' · kunci dibuka' : '' ?></small></span></td>
      <td data-l="Terjawab"><?= (int)$r['isi'] ?>/<?= $nSoal ?></td><td data-l="Kekuatan"><?= count($r['pu']) ?>/3</td><td data-l="Nilai" class="num"><?= h((string)$r['nilai']) ?></td>
      <td data-l="Detail"><a href="<?= h(url('admin/asas/peserta/' . $r['id'])) ?>">Detail</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php if (!$rows): ?><p class="mute" style="margin:0">Belum ada peserta.</p><?php endif; ?>
  </div>
  <details class="box"><summary><b>Kosongkan semua peserta</b></summary>
    <form method="post" action="<?= h(url('admin/asas/reset')) ?>" class="row" style="margin-top:14px" data-confirm="Kosongkan semua data peserta?"><?= csrf_field() ?><input type="text" name="ketik" placeholder="Ketik RESET" autocomplete="off" class="grow"><button class="btn danger" type="submit">Kosongkan</button></form>
    <p class="hint">Dipakai setelah uji coba. Data dipindah ke arsip server, bukan dihapus permanen.</p>
  </details>
</div>
<script>(function(){var c=document.getElementById('segar');try{c.checked=localStorage.getItem('asas-segar')==='1'}catch(e){}c.addEventListener('change',function(){try{localStorage.setItem('asas-segar',c.checked?'1':'0')}catch(e){}});setInterval(function(){if(c.checked&&!document.hidden&&!document.querySelector('details[open]'))location.reload()},30000)})();</script>
