<?php
$title = 'Bank soal';
$qsx = fn(array $x) => url('admin/soal?' . http_build_query(array_filter(array_merge(['topik' => $f['topik'] ?: null, 'q' => $f['q'], 'tingkat' => $f['tingkat'] ?: null, 'status' => $f['status'], 'urut' => $f['urut']], $x), fn($v) => $v !== null && $v !== '')));
$kembali = 'admin/soal' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
$topikAktif = null;
foreach ($topiks as $t) if ((int)$t['id'] === $f['topik']) $topikAktif = $t;
$aksi = ui_btn(url('admin/soal.csv?' . http_build_query(array_filter(['topik' => $f['topik'] ?: null, 'q' => $f['q'], 'tingkat' => $f['tingkat'] ?: null, 'status' => $f['status']]))), 'Ekspor', 'download')
    . ui_btn(url('admin/soal/baru' . ($f['topik'] ? '?topik=' . $f['topik'] : '')), 'Tulis soal', 'plus', '');
?>
<?= ui_head('Bank soal Bimbel', [], $aksi, (int)$rk['total'] . ' soal &middot; ' . (int)$rk['aktif'] . ' aktif &middot; ' . (int)$rk['bebas'] . ' belum dipakai di tes' . ((int)$rk['contoh'] ? ' &middot; ' . (int)$rk['contoh'] . ' soal contoh bawaan' : '')) ?>
<div class="split">
  <aside class="box tight side-list">
    <div class="sl-h">Topik</div>
    <a class="sl-a" href="<?= h($qsx(['topik' => null, 'hal' => null])) ?>"<?= !$f['topik'] ? ' aria-current="page"' : '' ?>><?= ico('db') ?><span>Semua soal</span><em><?= (int)$rk['total'] ?></em></a>
    <?php foreach ($topiks as $t): ?>
      <a class="sl-a" href="<?= h($qsx(['topik' => $t['id'], 'hal' => null])) ?>"<?= $f['topik'] === (int)$t['id'] ? ' aria-current="page"' : '' ?>><?= ico('folder') ?><span><?= h($t['nama']) ?></span><em><?= (int)$t['jml'] ?></em></a>
    <?php endforeach; ?>
    <form method="post" action="<?= h(url('admin/topik')) ?>" class="row" style="margin:10px 4px 6px;flex-wrap:nowrap"><?= csrf_field() ?><input type="text" name="nama" placeholder="Topik baru" style="min-height:32px;padding:4px 9px;font-size:13px" required><button class="btn ghost sm icon" type="submit" title="Tambah topik" aria-label="Tambah topik"><?= ico('plus') ?></button></form>
    <?php if ($topikAktif): ?>
      <hr class="sep" style="margin:8px 0">
      <div class="sl-h">Topik terpilih</div>
      <form method="post" action="<?= h(url('admin/topik/' . $topikAktif['id'])) ?>" class="row" style="margin:0 4px 6px;flex-wrap:nowrap"><?= csrf_field() ?><input type="text" name="nama" value="<?= h($topikAktif['nama']) ?>" style="min-height:32px;padding:4px 9px;font-size:13px" aria-label="Nama topik"><button class="btn ghost sm icon" type="submit" title="Ganti nama" aria-label="Ganti nama"><?= ico('check') ?></button></form>
      <?php if (!(int)$topikAktif['jml']): ?><div style="margin:0 4px"><?= ui_post('admin/topik/' . $topikAktif['id'] . '/hapus', 'Hapus topik kosong', 'trash', 'flat', 'Hapus topik ini?') ?></div><?php endif; ?>
    <?php endif; ?>
    <hr class="sep" style="margin:8px 0">
    <div class="sl-h">Impor CSV</div>
    <form method="post" action="<?= h(url('admin/soal/impor')) ?>" enctype="multipart/form-data" style="margin:0 4px 4px"><?= csrf_field() ?><input type="file" name="csv" accept=".csv,text/csv" required style="font-size:12px"><div class="row" style="margin-top:8px"><button class="btn dark sm" type="submit"><?= ico('upload') ?>Impor</button><a class="hint" href="<?= h(url('admin/soal/templat.csv')) ?>" style="margin:0">Templat</a></div><div class="hint">Kolom sama dengan hasil Ekspor, jadi bisa disunting di Excel lalu diimpor lagi.</div></form>
  </aside>

  <div>
    <form method="get" class="toolbar">
      <?php if ($f['topik']): ?><input type="hidden" name="topik" value="<?= (int)$f['topik'] ?>"><?php endif; ?>
      <div class="sbox"><?= ico('search') ?><input type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Cari di teks soal atau pembahasan"></div>
      <select name="tingkat" data-autosubmit><option value="">Semua tingkat</option><?php foreach ([1 => 'Mudah', 2 => 'Sedang', 3 => 'Sulit'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['tingkat'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <select name="status" data-autosubmit><?php foreach (['' => 'Semua status', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'bebas' => 'Belum dipakai di tes', 'contoh' => 'Soal contoh bawaan'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <select name="urut" data-autosubmit><?php foreach (['' => 'Terbaru', 'lama' => 'Terlama', 'tingkat' => 'Tingkat', 'topik' => 'Topik'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['urut'] === $k ? 'selected' : '' ?>>Urut: <?= $l ?></option><?php endforeach; ?></select>
      <button class="btn ghost sm" type="submit"><?= ico('filter') ?>Terapkan</button>
    </form>
    <form method="post" action="<?= h(url('admin/soal/massal')) ?>" data-bulk>
      <?= csrf_field() ?><input type="hidden" name="kembali" value="<?= h($kembali) ?>">
      <div class="box flush">
        <?php if ($pg['rows']): ?>
        <div class="scroll"><table class="tbl">
          <thead><tr><th class="chk"><input type="checkbox" data-bulk-all aria-label="Pilih semua di halaman ini"></th><th>Soal</th><th>Tingkat</th><th class="c">Kunci</th><th>Dipakai</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($pg['rows'] as $s): ?>
            <tr>
              <td class="chk"><input type="checkbox" name="ids[]" value="<?= (int)$s['id'] ?>" aria-label="Pilih soal <?= (int)$s['id'] ?>"></td>
              <td><a class="math" href="<?= h(url('admin/soal/' . $s['id'])) ?>" style="font-weight:500"><?= h(soal_cuplik($s['teks'], 160)) ?></a><small>#<?= (int)$s['id'] ?> &middot; <?= h($s['topik_nama']) ?><?= (int)$s['contoh'] ? ' &middot; <span style="color:var(--wr)">contoh bawaan</span>' : '' ?></small></td>
              <td class="w"><?= ui_tingkat((int)$s['tingkat']) ?></td>
              <td class="c"><span class="kunci"><?= h($s['kunci']) ?></span></td>
              <td class="w"><?= (int)$s['dipakai'] ? (int)$s['dipakai'] . ' tes' : '<span class="mute">–</span>' ?></td>
              <td class="w"><?= (int)$s['aktif'] ? '<span class="badge hijau">Aktif</span>' : '<span class="badge">Nonaktif</span>' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
        <?php else: ?>
          <?= ui_empty('db', 'Tidak ada soal', $f['q'] !== '' || $f['status'] !== '' || $f['tingkat'] ? 'Coba ubah filter atau kata kunci.' : 'Tulis soal pertama atau impor dari CSV.', ui_btn(url('admin/soal/baru' . ($f['topik'] ? '?topik=' . $f['topik'] : '')), 'Tulis soal', 'plus', '')) ?>
        <?php endif; ?>
      </div>
      <div class="bulk"><b><span data-bulk-n>0</span> dipilih</b>
        <button class="btn ghost sm" name="aksi" value="aktif" type="submit"><?= ico('check') ?>Aktifkan</button>
        <button class="btn ghost sm" name="aksi" value="nonaktif" type="submit"><?= ico('power') ?>Nonaktifkan</button>
        <select name="tujuan" aria-label="Topik tujuan"><option value="">Pindah ke topik…</option><?php foreach ($topiks as $t): ?><option value="<?= (int)$t['id'] ?>"><?= h($t['nama']) ?></option><?php endforeach; ?></select>
        <button class="btn ghost sm" name="aksi" value="pindah" type="submit">Pindahkan</button>
        <span style="flex:1"></span>
        <button class="btn danger sm" name="aksi" value="hapus" type="submit"><?= ico('trash') ?>Hapus</button>
      </div>
    </form>
    <?= pager_html($pg) ?>
  </div>
</div>
