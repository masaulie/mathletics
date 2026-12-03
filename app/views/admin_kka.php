<?php
$title = 'ASAS Koding & KA';
$lab = ['selesai' => ['Terkumpul', 'hijau'], 'mengerjakan' => ['Mengerjakan', 'kuning'], 'menunggu' => ['Menunggu kiriman', 'kuning'], 'habis' => ['Waktu habis', 'merah']];
?>
<?= ui_head('Ujian ASAS Koding & KA ' . ($set['buka'] ? '<span class="badge hijau">Dibuka</span>' : '<span class="badge">Ditutup</span>'), [], ui_btn(url('admin/kka/hasil.csv'), 'Unduh nilai', 'download') . ui_btn(url('admin/kka/hasil.csv?jawaban=1'), 'Nilai + jawaban', 'download') . ui_btn(kka_url(), 'Buka halaman ujian', 'external', 'ghost', 'target="_blank" rel="noopener"'), 'Koding dan Kecerdasan Artifisial, kelas 8 dan 9. 40 butir, nilai = butir benar x 2,5. Hasil ASAS IPS tetap ada di menu <a href="' . h(url('admin/asas')) . '">IPS 7</a> (halamannya kini di asas.mathletics.id/ips).') ?>
<?= kka_tabs('pantau', $semua) ?>
<div class="stack">
  <div class="kpis" style="margin:0">
    <div class="kpi in"><span class="ki"><?= ico('users') ?></span><span><span class="kl">Peserta masuk</span><span class="kv"><?= $semua ?></span></span></div>
    <div class="kpi wr"><span class="ki"><?= ico('clock') ?></span><span><span class="kl">Sedang mengerjakan</span><span class="kv"><?= $hit['mengerjakan'] ?></span></span></div>
    <div class="kpi ok"><span class="ki"><?= ico('check') ?></span><span><span class="kl">Terkumpul</span><span class="kv"><?= $hit['selesai'] ?></span></span></div>
    <div class="kpi ac"><span class="ki"><?= ico('alert') ?></span><span><span class="kl">Habis, belum kumpul</span><span class="kv"><?= $hit['menunggu'] + $hit['habis'] ?></span></span></div>
  </div>
  <div class="cols c2" style="align-items:start">
    <div class="box">
      <h3>Pintu ujian: <?= $set['buka'] ? '<span class="badge hijau">Dibuka</span>' : '<span class="badge merah">Ditutup</span>' ?></h3>
      <p class="mute" style="font-size:.9rem"><?= $set['buka'] ? 'Siswa bisa masuk sekarang di ' . h(kka_url()) . '. Tutup setelah semua masuk.' : 'Siswa belum bisa masuk. Buka tepat saat ujian dimulai. Alamat ujian: ' . h(kka_url()) ?></p>
      <form method="post" action="<?= h(url('admin/kka/buka')) ?>"><?= csrf_field() ?><input type="hidden" name="buka" value="<?= $set['buka'] ? '0' : '1' ?>"><button class="btn <?= $set['buka'] ? 'ghost' : '' ?> block" type="submit"><?= $set['buka'] ? 'Tutup pintu masuk' : 'Buka ujian' ?></button></form>
    </div>
    <details class="box">
      <summary><b>Pengaturan ujian</b> <span class="mute" style="font-size:.85rem"><?= (int)$set['durasi'] ?> menit, kumpul mulai menit ke-<?= (int)$set['kirim'] ?>, kelas <?= h(implode(', ', $daftarKelas)) ?></span></summary>
      <form method="post" action="<?= h(url('admin/kka/set')) ?>" style="margin-top:14px"><?= csrf_field() ?>
        <div class="row">
          <div class="field grow"><label for="durasi">Durasi (menit)</label><input type="number" id="durasi" name="durasi" min="1" max="300" value="<?= (int)$set['durasi'] ?>"></div>
          <div class="field grow"><label for="kirim">Bisa kumpul mulai menit ke-</label><input type="number" id="kirim" name="kirim" min="0" max="300" value="<?= (int)$set['kirim'] ?>"></div>
          <div class="field grow"><label for="toleransi">Toleransi kiriman (menit)</label><input type="number" id="toleransi" name="toleransi" min="0" max="1440" value="<?= (int)$set['toleransi'] ?>"></div>
        </div>
        <p class="hint">Durasi dihitung sejak tiap siswa menekan Mulai. Tombol Kumpulkan baru aktif di menit yang ditentukan (0 = kapan saja); saat waktu habis jawaban tetap terkumpul otomatis. Mengubah durasi saat ujian berjalan berlaku untuk semua siswa dan sampai ke HP mereka dalam sekitar 3 menit. Toleransi: tambahan waktu untuk menerima kiriman dari HP yang sinyalnya putus.</p>
        <div class="field"><label for="kelas">Daftar kelas</label><input type="text" id="kelas" name="kelas" value="<?= h(implode(', ', $daftarKelas)) ?>"></div>
        <p class="hint">Pisahkan dengan koma, misalnya 8A, 8B, 9C. Di halaman masuk kelas dikelompokkan per tingkat (kelas 8, kelas 9).</p>
        <div class="field"><label class="check"><input type="checkbox" name="lihat_nilai" value="1" <?= $set['lihat_nilai'] ? 'checked' : '' ?>><span>Tampilkan nilai ke siswa setelah mengumpulkan</span></label></div>
        <button class="btn" type="submit">Simpan pengaturan</button>
      </form>
    </details>
  </div>
  <div class="row" style="justify-content:space-between">
    <div class="tabs" style="margin:0"><a href="<?= h(url('admin/kka')) ?>"<?= $kelas === '' ? ' aria-current="page"' : '' ?>>Semua (<?= $semua ?>)</a><?php foreach ($daftarKelas as $k): ?><a href="<?= h(url('admin/kka?kelas=' . $k)) ?>"<?= $kelas === $k ? ' aria-current="page"' : '' ?>><?= h($k) ?> (<?= $jml[$k] ?? 0 ?>)</a><?php endforeach; ?></div>
    <label class="check"><input type="checkbox" id="segar"><span>Segarkan tiap 30 detik</span></label>
  </div>
  <div class="box"><div class="scroll"><table class="tbl res">
    <thead><tr><th>Kelas / absen</th><th>Nama</th><th>Status</th><th>Terjawab</th><th>Benar</th><th>Nilai</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): [$t, $c] = $lab[$r['st']]; ?>
      <tr><td data-l="Kelas"><?= h($r['kelas']) ?> / <?= (int)($r['absen'] ?? 0) ?></td><td data-l="Nama"><?= h($r['nama']) ?></td>
      <td data-l="Status"><span><span class="badge <?= $c ?>"><?= $t ?></span> <small class="mute"><?= $r['st'] === 'mengerjakan' ? 'sisa ' . ceil($r['sisa'] / 60) . ' mnt' : ($r['selesai'] ? date('H.i', $r['selesai']) . ($r['telat'] > 60 ? ', telat ' . ceil($r['telat'] / 60) . ' mnt' : '') : '') ?><?= $r['kunci'] === null ? ' · kunci dibuka' : '' ?></small></span></td>
      <td data-l="Terjawab"><?= (int)$r['isi'] ?>/40</td><td data-l="Benar"><?= (int)$r['benar'] ?></td><td data-l="Nilai" class="num"><?= h(str_replace('.', ',', (string)$r['nilai'])) ?></td>
      <td data-l="Detail"><a href="<?= h(url('admin/kka/peserta/' . $r['id'])) ?>">Detail</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php if (!$rows): ?><p class="mute" style="margin:0">Belum ada peserta.</p><?php endif; ?>
  </div>
  <details class="box"><summary><b>Kosongkan semua peserta KKA</b></summary>
    <form method="post" action="<?= h(url('admin/kka/reset')) ?>" class="row" style="margin-top:14px" data-confirm="Kosongkan semua peserta ujian KKA?"><?= csrf_field() ?><input type="text" name="ketik" placeholder="Ketik RESET" autocomplete="off" class="grow"><button class="btn danger" type="submit">Kosongkan</button></form>
    <p class="hint">Dipakai setelah uji coba. Data dipindah ke arsip server, bukan dihapus permanen. Data ASAS IPS tidak ikut terhapus.</p>
  </details>
</div>
<script>(function(){var c=document.getElementById('segar');try{c.checked=localStorage.getItem('kka-segar')==='1'}catch(e){}c.addEventListener('change',function(){try{localStorage.setItem('kka-segar',c.checked?'1':'0')}catch(e){}});setInterval(function(){if(c.checked&&!document.hidden&&!document.querySelector('details[open]'))location.reload()},30000)})();</script>
