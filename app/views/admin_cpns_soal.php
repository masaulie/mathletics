<?php
$title = 'Bank soal CPNS';
$qsx = fn(array $x) => url('admin/cpns/soal?' . http_build_query(array_filter(array_merge(['subtes' => $f['subtes'], 'bab' => $f['bab'] ?: null, 'q' => $f['q'], 'tingkat' => $f['tingkat'] ?: null, 'status' => $f['status']], $x), fn($v) => $v !== null && $v !== '')));
$kembali = 'admin/cpns/soal' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
$aksi = ui_btn(url('admin/cpns/soal.csv?' . http_build_query(array_filter(['subtes' => $f['subtes'], 'bab' => $f['bab'] ?: null, 'q' => $f['q'], 'tingkat' => $f['tingkat'] ?: null, 'status' => $f['status']]))), 'Ekspor', 'download')
    . ui_btn(url('admin/cpns/soal/baru' . ($f['bab'] ? '?bab=' . $f['bab'] : '')), 'Tulis soal', 'plus', '');
$warna = ['TWK' => 'biru', 'TIU' => 'kuning', 'TKP' => 'hijau'];
?>
<?= ui_head('Bank soal CPNS', [], $aksi, array_sum($jmlSub) . ' soal &middot; TWK ' . $jmlSub['TWK'] . ' &middot; TIU ' . $jmlSub['TIU'] . ' &middot; TKP ' . $jmlSub['TKP']) ?>
<div class="split">
  <aside class="box tight side-list">
    <a class="sl-a" href="<?= h(url('admin/cpns/soal')) ?>"<?= $f['subtes'] === '' && !$f['bab'] ? ' aria-current="page"' : '' ?>><?= ico('db') ?><span>Semua soal</span><em><?= array_sum($jmlSub) ?></em></a>
    <?php foreach (CPNS_URUT as $k): ?>
      <div class="sl-h"><?= $k ?> &middot; <?= h(CPNS_NAMA[$k]) ?></div>
      <a class="sl-a" href="<?= h($qsx(['subtes' => $k, 'bab' => null, 'hal' => null])) ?>"<?= $f['subtes'] === $k && !$f['bab'] ? ' aria-current="page"' : '' ?>><?= ico('layers') ?><span>Semua <?= $k ?></span><em><?= $jmlSub[$k] ?></em></a>
      <?php foreach ($babs as $b): if ($b['subtes'] !== $k) continue; ?>
        <a class="sl-a sl-sub" href="<?= h($qsx(['bab' => $b['id'], 'subtes' => null, 'hal' => null])) ?>"<?= $f['bab'] === (int)$b['id'] ? ' aria-current="page"' : '' ?>><span><?= h($b['judul']) ?><?= (int)$b['aktif'] ? '' : ' (disembunyikan)' ?></span><em><?= (int)$b['jml'] ?></em></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <hr class="sep" style="margin:8px 0">
    <div class="sl-h">Impor &amp; bawaan</div>
    <form method="post" action="<?= h(url('admin/cpns/soal/impor')) ?>" enctype="multipart/form-data" style="margin:0 4px 10px"><?= csrf_field() ?><input type="file" name="csv" accept=".csv,text/csv" required style="font-size:12px"><div class="row" style="margin-top:8px"><button class="btn dark sm" type="submit"><?= ico('upload') ?>Impor CSV</button><a class="hint" href="<?= h(url('admin/cpns/soal/templat.csv')) ?>" style="margin:0">Templat</a></div></form>
    <div style="margin:0 4px 4px"><?= ui_post('admin/cpns/impor', 'Pasang soal bawaan yang belum ada', 'refresh', 'ghost', 'Tambahkan bab, soal, dan tryout bawaan yang belum ada? Soal yang sudah kamu ubah tidak ditimpa.') ?></div>
  </aside>

  <div>
    <form method="get" class="toolbar">
      <?php if ($f['subtes']): ?><input type="hidden" name="subtes" value="<?= h($f['subtes']) ?>"><?php endif; ?>
      <?php if ($f['bab']): ?><input type="hidden" name="bab" value="<?= (int)$f['bab'] ?>"><?php endif; ?>
      <div class="sbox"><?= ico('search') ?><input type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Cari teks, kode, atau pembahasan"></div>
      <select name="tingkat" data-autosubmit><option value="">Semua tingkat</option><?php foreach ([1 => 'Mudah', 2 => 'Sedang', 3 => 'Sulit'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['tingkat'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <select name="status" data-autosubmit><?php foreach (['' => 'Semua status', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'contoh' => 'Contoh di materi', 'bebas' => 'Belum dipakai di tryout', 'gambar' => 'Bergambar'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <button class="btn ghost sm" type="submit"><?= ico('filter') ?>Terapkan</button>
    </form>
    <form method="post" action="<?= h(url('admin/cpns/soal/massal')) ?>" data-bulk>
      <?= csrf_field() ?><input type="hidden" name="kembali" value="<?= h($kembali) ?>">
      <div class="box flush">
        <?php if ($pg['rows']): ?>
        <div class="scroll"><table class="tbl">
          <thead><tr><th class="chk"><input type="checkbox" data-bulk-all aria-label="Pilih semua di halaman ini"></th><th>Soal</th><th>Tingkat</th><th class="c">Kunci</th><th>Tryout</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($pg['rows'] as $s): ?>
            <tr>
              <td class="chk"><input type="checkbox" name="ids[]" value="<?= (int)$s['id'] ?>" aria-label="Pilih soal <?= (int)$s['id'] ?>"></td>
              <td><a class="math" href="<?= h(url('admin/cpns/soal/' . $s['id'])) ?>" style="font-weight:500"><?= h(soal_cuplik($s['teks'], 160)) ?></a><small><span class="badge polos <?= $warna[$s['subtes']] ?? '' ?>" style="padding:2px 6px;font-size:11px"><?= h($s['subtes']) ?></span> <?= h($s['bab_judul']) ?> &middot; #<?= (int)$s['id'] ?><?= $s['kode'] ? ' &middot; ' . h($s['kode']) : '' ?><?= (int)$s['contoh'] ? ' &middot; contoh materi' : '' ?></small></td>
              <td class="w"><?= ui_tingkat((int)$s['tingkat']) ?></td>
              <td class="c"><?= $s['subtes'] === 'TKP' ? '<span class="mute" style="font-size:12px">skor</span>' : '<span class="kunci">' . h($s['kunci']) . '</span>' ?></td>
              <td class="w"><?= (int)$s['dipakai'] ? (int)$s['dipakai'] . '&times;' : '<span class="mute">–</span>' ?></td>
              <td class="w"><?= (int)$s['aktif'] ? '<span class="badge hijau">Aktif</span>' : '<span class="badge">Nonaktif</span>' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
        <?php else: ?>
          <?= ui_empty('db', 'Tidak ada soal', 'Coba ubah filter, atau tulis soal baru.', ui_btn(url('admin/cpns/soal/baru' . ($f['bab'] ? '?bab=' . $f['bab'] : '')), 'Tulis soal', 'plus', '')) ?>
        <?php endif; ?>
      </div>
      <div class="bulk"><b><span data-bulk-n>0</span> dipilih</b>
        <button class="btn ghost sm" name="aksi" value="aktif" type="submit"><?= ico('check') ?>Aktifkan</button>
        <button class="btn ghost sm" name="aksi" value="nonaktif" type="submit"><?= ico('power') ?>Nonaktifkan</button>
        <select name="tujuan" aria-label="Bab tujuan"><option value="">Pindah ke bab…</option><?php foreach ($babs as $b): ?><option value="<?= (int)$b['id'] ?>"><?= h($b['subtes'] . ' · ' . $b['judul']) ?></option><?php endforeach; ?></select>
        <button class="btn ghost sm" name="aksi" value="pindah" type="submit">Pindahkan</button>
        <span style="flex:1"></span>
        <button class="btn danger sm" name="aksi" value="hapus" type="submit"><?= ico('trash') ?>Hapus</button>
      </div>
    </form>
    <?= pager_html($pg) ?>
  </div>
</div>
