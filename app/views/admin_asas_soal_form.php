<?php $title = $s['id'] ? 'Soal nomor ' . $no : 'Soal baru'; ?>
<div class="row" style="justify-content:space-between"><a href="<?= h(url('admin/asas/soal')) ?>" class="mute" style="text-decoration:none">&larr; Daftar soal</a><span class="row"><?php if ($prev): ?><a class="btn ghost sm" href="<?= h(url('admin/asas/soal/' . $prev)) ?>">Sebelumnya</a><?php endif; ?><?php if ($next): ?><a class="btn ghost sm" href="<?= h(url('admin/asas/soal/' . $next)) ?>">Berikutnya</a><?php endif; ?></span></div>
<h1 style="margin-top:12px"><?= h($title) ?></h1>
<form class="box" method="post" action="<?= h(url('admin/asas/soal/' . ($s['id'] ?: 'baru'))) ?>" enctype="multipart/form-data" style="max-width:820px"><?= csrf_field() ?>
  <div class="field"><label for="tipe">Jenis soal</label><select id="tipe" name="tipe"><option value="pg" <?= $s['tipe'] === 'pg' ? 'selected' : '' ?>>Pilihan ganda (satu kunci)</option><option value="pgk" <?= $s['tipe'] === 'pgk' ? 'selected' : '' ?>>Pilihan ganda kompleks (2 atau 3 kunci)</option></select></div>
  <div class="field"><label for="teks">Teks soal</label><textarea id="teks" name="teks" rows="6" required><?= h($s['teks']) ?></textarea><div class="hint">Baris baru di sini tampil sebagai baris baru di halaman siswa.</div></div>
  <div class="field"><label for="gambar">Gambar soal (JPG, PNG, WEBP)</label>
    <?php if ($s['gambar']): ?><p><img src="<?= h(asas_url('gambar/' . $s['gambar']['f'])) ?>" alt="Gambar soal" style="max-height:220px;border-radius:1rem;border:1px solid #fecdd3"></p><label class="check" style="margin-bottom:.6rem"><input type="checkbox" name="hapus_gambar" value="1"><span>Hapus gambar ini</span></label><?php endif; ?>
    <input type="file" id="gambar" name="gambar" accept="image/png,image/jpeg,image/webp"><div class="hint" id="ketGbr">Otomatis dikecilkan (maksimal lebar 1000 px, WEBP) di browsermu sebelum diunggah supaya ringan untuk siswa.</div><p id="pratinjau"></p></div>
  <?php foreach ($s['opsi'] as $h => $t): ?>
  <div class="field"><label for="o<?= $h ?>">Pilihan <?= $h ?></label><div class="row" style="flex-wrap:nowrap"><input type="text" class="grow" id="o<?= $h ?>" name="opsi_<?= $h ?>" value="<?= h($t) ?>" required><label class="check" style="margin:0"><input type="checkbox" class="kunci" name="kunci[]" value="<?= $h ?>" <?= str_contains($s['kunci'], $h) ? 'checked' : '' ?>><span>Kunci</span></label></div></div>
  <?php endforeach; ?>
  <div class="field"><label for="hint">Hint Tanya Pak Aul</label><textarea id="hint" name="hint" rows="3" maxlength="600"><?= h($s['hint']) ?></textarea><div class="hint">Beri petunjuk berpikir, jangan menyebut jawabannya.</div></div>
  <button class="btn" type="submit">Simpan dan terbitkan</button>
</form>
<?php if ($s['id']): ?><form method="post" action="<?= h(url('admin/asas/soal/' . $s['id'] . '/hapus')) ?>" data-confirm="Hapus soal ini dari ujian?" style="margin-top:16px"><?= csrf_field() ?><button class="btn danger sm" type="submit">Hapus soal</button></form><?php endif; ?>
<script>
(function(){
  var tipe=document.getElementById('tipe'),ks=[].slice.call(document.querySelectorAll('.kunci'));
  ks.forEach(function(k){k.addEventListener('change',function(){if(tipe.value==='pg'&&k.checked)ks.forEach(function(x){if(x!==k)x.checked=false})})});
  tipe.addEventListener('change',function(){if(tipe.value==='pg'){var a=ks.filter(function(x){return x.checked});a.slice(1).forEach(function(x){x.checked=false})}});
  var f=document.getElementById('gambar'),ket=document.getElementById('ketGbr');
  f.addEventListener('change',function(){
    var b=f.files[0];if(!b||!/^image\//.test(b.type)||!window.DataTransfer)return;
    var im=new Image();im.onload=function(){
      var s=Math.min(1,1000/im.naturalWidth,1400/im.naturalHeight),c=document.createElement('canvas');c.width=Math.round(im.naturalWidth*s);c.height=Math.round(im.naturalHeight*s);
      var x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(im,0,0,c.width,c.height);
      c.toBlob(function(o){if(!o)return;var pilih=o.size<b.size||s<1;if(pilih){var d=new DataTransfer();d.items.add(new File([o],o.type==='image/webp'?'soal.webp':'soal.png',{type:o.type}));f.files=d.files;}
        ket.textContent='Siap unggah: '+Math.round(f.files[0].size/1024)+' KB, '+c.width+' x '+c.height+' px.';
        var p=document.getElementById('pratinjau');p.innerHTML='';im.style.cssText='max-height:220px;border-radius:1rem;border:1px solid #fecdd3';p.appendChild(im);},'image/webp',.82);
    };im.src=URL.createObjectURL(b);
  });
})();
</script>
