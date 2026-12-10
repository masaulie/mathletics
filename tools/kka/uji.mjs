// Tes otomatis ujian KKA: mesin rumus versi peramban (asas/kka/rumus.js) + seluruh tes server (tools/kka/uji.php).
// Jalankan: node tools/kka/uji.mjs
import { createRequire } from 'node:module';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const dir = path.dirname(fileURLToPath(import.meta.url));
const R = createRequire(import.meta.url)(path.join(dir, '../../asas/kka/rumus.js'));
const K = JSON.parse(readFileSync(path.join(dir, 'kasus-rumus.json'), 'utf8'));
let lulus = 0; const gagal = [];
const cek = (ok, nama) => ok ? lulus++ : gagal.push(nama);

const L = K.lembar;
for (const [r, harap] of K.rumus) {
  const h = R.hitung({ ...L.sel, C6: r }, L.kolom, L.baris).C6;
  const dapat = h.e ?? h.v;
  cek(typeof harap === 'string' ? h.e === harap : h.e === null && typeof h.v === 'number' && R.sama(h.v, harap), `rumus ${r}: harap ${harap}, dapat ${dapat}`);
}
for (const [s, harap] of K.isian) {
  const v = R.isian(s);
  cek(typeof harap === 'number' ? typeof v === 'number' && R.sama(v, harap) : v === harap, `isian '${s}'`);
}
const h = R.hitung(K.siklus.sel, K.siklus.kolom, K.siklus.baris);
for (const [a, harap] of Object.entries(K.siklus.harap)) cek(typeof harap === 'string' ? h[a].e === harap : R.sama(h[a].v, harap), `siklus ${a}`);
for (const [v, harap] of K.tampil) cek(R.tampil(v) === harap, `tampil ${v}: harap ${harap}, dapat ${R.tampil(v)}`);
cek(JSON.stringify(R.fungsiDipakai('=AVERAGE(B2:B5)+sum(B1)')) === '["AVERAGE","SUM"]', 'fungsi dipakai');

// lembar soal asli: nilai sel jawaban di peramban harus sama dengan kunci server untuk contoh jawaban benar
const N = JSON.parse(readFileSync(path.join(dir, '../../app/data/kka-soal.json'), 'utf8'));
const C = JSON.parse(readFileSync(path.join(dir, 'kasus-nilai.json'), 'utf8'));
for (const s of N.soal.filter(x => x.tipe === 'sheet')) {
  for (const jw of C[s.no].benar) {
    const hasil = R.hitung({ ...s.sel, ...jw }, s.kolom, s.baris);
    for (const a of s.jawab) {
      const k = s.kunci[a], harap = k.nilai ?? k.harap;
      cek(hasil[a].e === null && R.sama(hasil[a].v, harap), `lembar ${s.no} ${a} ${JSON.stringify(jw)}: harap ${harap}, dapat ${hasil[a].e ?? hasil[a].v}`);
    }
  }
}

console.log(`Tes JS: ${lulus} lulus, ${gagal.length} gagal`);
gagal.forEach(g => console.log('  GAGAL: ' + g));

let php = 0;
try { process.stdout.write(execFileSync('php', [path.join(dir, 'uji.php')], { encoding: 'utf8' })); }
catch (e) { process.stdout.write(e.stdout || String(e)); php = 1; }
process.exit(gagal.length || php ? 1 : 0);
