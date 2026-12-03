// Simulasi ujian serentak: node tools/asas/uji-beban.mjs https://asas.mathletics.id 128
// Pintu ujian harus dibuka dulu. Kosongkan peserta dari admin setelahnya. Untuk menguji kirim, atur menit kirim ke 0.
import { randomBytes } from 'node:crypto';
const U = process.argv[2].replace(/\/$/, ''), N = +process.argv[3] || 128, GEL = +process.argv[4] || 4;
const t = {}, galat = {}; let ulang = 0;
async function api(a, d) {
  for (let n = 0; n < 12; n++) {
    const s = performance.now();
    try {
      const r = await fetch(`${U}/api.php?a=${a}`, { method: 'POST', body: JSON.stringify(d), signal: AbortSignal.timeout(15000) });
      (t[a] ??= []).push(performance.now() - s);
      if (r.ok) return await r.json();
      galat[r.status] = (galat[r.status] || 0) + 1;
    } catch (e) { galat[e.name] = (galat[e.name] || 0) + 1; }
    ulang++; await new Promise(k => setTimeout(k, 1200 * 1.8 ** n * (.6 + Math.random() * .8)));
  }
  throw new Error('menyerah ' + a);
}
const kelas = ['7A', '7B', '7C', '7D'];
const ss = Array.from({ length: N }, (_, i) => ({ d: randomBytes(16).toString('hex'), kelas: kelas[i % 4], absen: Math.floor(i / 4) + 1, nama: 'UJI BEBAN ' + 'ABCDEFGHIJ'[i % 10], j: {}, v: 0 }));
const serentak = async (nama, f) => { const s = performance.now(); await Promise.all(ss.map(f)); console.log(nama.padEnd(22), ((performance.now() - s) / 1000).toFixed(2) + ' dtk untuk', N, 'siswa sekaligus'); };
await serentak('mulai', async s => { const j = await api('mulai', { d: s.d, kelas: s.kelas, absen: s.absen, nama: s.nama }); if (!j.ok) throw new Error(JSON.stringify(j)); s.id = j.id; s.soal = j.soal; });
await serentak('unduh soal', async s => { const r = await fetch(new URL(`../data/soal-${s.soal}.json`, U + "/")); s.q = (await r.json()).length; });
for (let g = 1; g <= GEL; g++) await serentak('simpan gelombang ' + g, async s => { for (let k = 0; k < 12; k++) s.j[1 + Math.floor(Math.random() * 50)] = 'ABCD'[Math.floor(Math.random() * 4)]; s.v++; const j = await api('simpan', { id: s.id, d: s.d, v: s.v, j: s.j, r: [1, 2] }); if (j.v !== s.v) throw new Error('v beda ' + s.id); });
await serentak('power-up', s => api('pu', { id: s.id, d: s.d, p: 'tanya', s: 5 }));
let ok = 0;
await serentak('kirim', async s => { s.v++; const j = await api('kirim', { id: s.id, d: s.d, v: s.v, j: s.j, r: [] }); if (j.ok && j.selesai) ok++; else galat[j.kode] = (galat[j.kode] || 0) + 1; });
// periksa ulang: masuk lagi dan bandingkan jawaban yang tercatat
let sama = 0; await serentak('verifikasi', async s => { const j = await api('mulai', { d: s.d, kelas: s.kelas, absen: s.absen, nama: s.nama }); const a = Object.entries(j.j).sort().join(), b = Object.entries(s.j).sort().join(); if (a === b) sama++; });
for (const [a, x] of Object.entries(t)) { x.sort((p, q) => p - q); console.log(a.padEnd(8), 'median', x[x.length >> 1].toFixed(0), 'ms | p95', x[Math.floor(x.length * .95)].toFixed(0), 'ms | maks', x.at(-1).toFixed(0), 'ms |', x.length, 'permintaan'); }
console.log('terkirim', ok, '/', N, '| jawaban cocok', sama, '/', N, '| diulang', ulang, '| galat', galat);
