// Uji ujung ke ujung ujian KKA di peramban sungguhan (Chromium headless, layar HP 360px, sentuh).
// Mengerjakan ke-40 butir lewat ketukan, memuat ulang halaman, mengumpulkan, lalu memeriksa nilai di server.
// Juga menguji: waktu habis = terkumpul otomatis, dan kunci perangkat.
//
// Persiapan (sekali): npm i playwright-core   (dan Chromium, mis. npx playwright install chromium)
// Jalankan pada SALINAN situs, bukan server produksi:
//   cd <salinan>/asas && php -S 127.0.0.1:8787 &
//   (skrip ini menulis sendiri <salinan>/storage/asas/kka/set.json: buka, 90 menit, kumpul mulai menit ke-70)
//   SITUS=<salinan> CHROME=/path/ke/chrome node tools/kka/uji-peramban.mjs http://127.0.0.1:8787/kka/
import { chromium } from 'playwright-core';
import { readFileSync, writeFileSync, rmSync } from 'node:fs';
import { execFileSync } from 'node:child_process';

const URL = process.argv[2] || 'http://127.0.0.1:8787/kka/';
const SITUS = process.env.SITUS;
if (!SITUS) { console.error('Set SITUS=<folder salinan situs>'); process.exit(2); }
const PESERTA = SITUS + '/storage/asas/kka/peserta/';
rmSync(PESERTA, { recursive: true, force: true });
writeFileSync(SITUS + '/storage/asas/kka/set.json', JSON.stringify({ buka: true, durasi: 90, kirim: 70, kelas: '8A, 8B, 8C, 8D, 9C, 9D' }));
const mundur = (id, menit) => { const f = PESERTA + id + '.json', d = JSON.parse(readFileSync(f, 'utf8')); d.mulai -= menit * 60; writeFileSync(f, JSON.stringify(d)); };

let lulus = 0; const gagal = [];
const cek = (ok, nama) => { if (ok) lulus++; else gagal.push(nama); console.log((ok ? '  ok   ' : '  GAGAL ') + nama); };
const nilaiServer = id => JSON.parse(execFileSync('php', ['-r', `require '${SITUS}/app/lib/kka_inti.php'; $p = kka_peserta('${id}'); echo json_encode(['p' => $p, 'n' => $p ? kka_nilai($p['j']) : null]);`], { encoding: 'utf8' }));

const b = await chromium.launch({ executablePath: process.env.CHROME || undefined });
const HP = { viewport: { width: 360, height: 740 }, deviceScaleFactor: 2, hasTouch: true, isMobile: true };
const galatKonsol = [];
async function halaman(ctx) {
  const p = await ctx.newPage();
  p.on('pageerror', e => galatKonsol.push(e.message));
  p.on('console', m => { if (m.type() === 'error') galatKonsol.push(m.text()); });
  return p;
}
async function masuk(p, nama, absen, kelas) {
  await p.goto(URL); await p.waitForSelector('#v-masuk:not([hidden])');
  await p.fill('#nama', nama); await p.fill('#absen', String(absen)); await p.locator(`#kelas button[data-k="${kelas}"]`).click();
  await p.click('#fMasuk button[type=submit]'); await p.click('[data-a=ya]');
}
const ke = (p, no) => p.evaluate(n => document.querySelector('#kisi button[data-i="' + (n - 1) + '"]').click(), no);
const tap = (p, sel) => p.locator(sel).first().click();

/* ---------------- siswa 1: kerjakan semua butir dengan benar ---------------- */
console.log('Siswa 1: mengerjakan 40 butir');
const ctx1 = await b.newContext(HP), p = await halaman(ctx1);
await p.goto(URL); await p.waitForSelector('#v-masuk:not([hidden])');
cek(await p.locator('.tingkat').count() === 2 && (await p.textContent('.tingkat')).startsWith('Kelas 8') && await p.locator('.tingkat').nth(1).locator('button').count() === 2, 'pilihan kelas dipisah: kelas 8 (4) dan kelas 9 (2)');
await p.fill('#nama', 'budi santoso'); await p.locator('#kelas button[data-k="8B"]').click(); await p.click('#fMasuk button[type=submit]');
cek((await p.textContent('#galatMasuk')).includes('absen'), 'absen kosong ditolak');
await masuk(p, 'budi santoso', 5, '8B');
await p.waitForSelector('.kartu');
cek(await p.textContent('#siapa') === 'BUDI SANTOSO · 8B / 5', 'masuk dengan nama, absen, dan kelas');

const N = JSON.parse(readFileSync(SITUS + '/app/data/kka-soal.json', 'utf8'));
for (const s of N.soal.filter(x => x.tipe === 'pg')) { await ke(p, s.no); await tap(p, `.op[data-h=${s.kunci}]`); }
cek(await p.textContent('#nIsi') === '25', '25 pilihan ganda terjawab');
// opsi tidak diacak
await ke(p, 1);
cek((await p.locator('.op .tx').allTextContents()).join('|') === Object.values(N.soal[0].opsi).join('|'), 'urutan opsi sama dengan naskah');

// spreadsheet: tulis rumus dengan papan tombol dan ketuk sel
async function rumus(sel, langkah) {
  await tap(p, `td[data-a=${sel}]`);
  for (const x of langkah) {
    if (x.startsWith('@')) await tap(p, `td[data-a=${x.slice(1)}]`);
    else await tap(p, `.papan .pk[aria-label="Ketik ${x}"]`);
  }
  await p.locator('.rb-ok').click();
}
const teksSel = a => p.textContent(`td[data-a=${a}]`);
await ke(p, 26);
await tap(p, 'td[data-a=B2]');
cek(await p.isHidden('.rumus-bar'), 'sel data terkunci (bar rumus tidak terbuka)');
await rumus('B6', ['=', 'SUM', '@B2', ':', '@B5', ')']);
cek(await teksSel('B6') === '30.000', 'butir 26: B6 menampilkan 30.000');
await ke(p, 27);
await rumus('D2', ['=', '@B2', '*', '@C2']);
cek(await teksSel('D2') === '12.000', 'butir 27: D2 menampilkan 12.000');
await ke(p, 28);
await rumus('B6', ['=', 'AVERAGE', '@B2', ':', '@B5', ')']);
cek(await teksSel('B6') === '80', 'butir 28: B6 menampilkan 80');
await ke(p, 29);
await rumus('B5', ['=', 'MAX', '@B2', ':', '@B4', ')']);
cek(await teksSel('B5') === '30.000', 'butir 29: B5 menampilkan 30.000');
await ke(p, 30);
await rumus('B4', ['=', '@B3', '-', '@B2']);
cek(await teksSel('B4') === '28.000', 'butir 30: B4 menampilkan 28.000');
// pesan kesalahan sederhana
await tap(p, 'td[data-a=B4]'); await tap(p, '.papan .pk[aria-label="Ketik /"]'); await tap(p, '.papan .pk[aria-label="Ketik 0"]');
cek(await teksSel('B4') === '#DIV/0!' && (await p.textContent('.lembar-pesan')).includes('pembagian dengan nol'), 'pesan galat bagi nol');
await tap(p, '.papan .pk[aria-label="Hapus satu karakter"]'); await tap(p, '.papan .pk[aria-label="Hapus satu karakter"]');
await p.locator('.rb-ok').click();
cek(await teksSel('B4') === '28.000', 'hapus karakter memulihkan rumus');

// enkripsi data
await ke(p, 31); await p.locator('.roda-kendali .btn', { hasText: 'Putar kanan' }).click(); await p.fill('.isian-jawab input', 'jaga data');
const hk = i => p.locator('.hp-pad .hk').nth(i).click();
await ke(p, 32);
for (const i of [1, 9, 1, 11, 11]) await hk(i);                    // 2, huruf berikutnya, 2, hapus, hapus -> kosong
cek((await p.textContent('.hp-tulis')).trim() === '', 'keypad: huruf berikutnya dan hapus');
await hk(1); await hk(1); await hk(1);                              // 2 tiga kali -> C
cek((await p.textContent('.hp-tulis')).trim() === 'C', 'keypad: tekan berulang mengganti huruf (2-2-2 = C)');
await hk(11);
for (const i of [4, 1, 3, 1, 10, 1, 4, 4, 7, 7, 5, 5, 10, 4, 4, 1, 5, 7, 7]) await hk(i); // 5-2-4-2 / 2-55-88-66 / 55-2-6-88
cek((await p.textContent('.hp-tulis')).replace(/ /g, ' ').trim() === 'JAGA AKUN KAMU', 'butir 32: keypad menghasilkan JAGA AKUN KAMU');
let kirimSimpan = 0; const hitungSimpan = r => { if (r.url().includes('a=simpan')) kirimSimpan++; };
p.on('request', hitungSimpan);
await p.locator('.simpan-jawab').click(); await p.waitForTimeout(1200);
p.off('request', hitungSimpan);
cek((await p.textContent('.simpan-jawab')).includes('tersimpan'), 'tombol Simpan jawaban di butir isian');
cek(kirimSimpan === 0, 'Simpan jawaban hanya menandai: tidak langsung memanggil server (antrean acak)');
await ke(p, 33); await ke(p, 32);
cek((await p.textContent('.simpan-jawab')).includes('tersimpan'), 'tanda tersimpan tetap ada setelah pindah butir');
await hk(11); 
cek(!(await p.textContent('.simpan-jawab')).includes('tersimpan'), 'jawaban diubah: tanda tersimpan hilang');
await hk(7); await hk(7);   // U lagi (8-8)
{ const t = (await p.textContent('.hp-tulis')).replace(/\u00a0/g, ' ').trim(); cek(t === 'JAGA AKUN KAMU', 'butir 32: jawaban pulih setelah diubah (dapat ' + t + ')'); }
await ke(p, 33);
for (const i of [5, 5, 5, 9, 4, 4, 9, 2, 2, 12, 6, 6, 6, 6, 9, 3, 3, 3, 9, 1, 9, 6]) await hk(i); // 666-55-33/7777-444-2-7
cek((await p.textContent('.hp-tulis')).trim() === '666-55-33/7777-444-2-7', 'butir 33: kode 666-55-33/7777-444-2-7');
await ke(p, 34); await p.fill('.isian-jawab input', 'FAKTA');
await ke(p, 35);
for (const h of 'PZGZHZMWR') await p.locator(`.cm[aria-label="Huruf ${h}"]`).first().click();
cek(await p.textContent('.cermin-isi') === 'PZGZHZMWR', 'butir 35: sandi cermin PZGZHZMWR');

// studio
await ke(p, 36);
await p.locator('.kendali .seg', { hasText: 'Besar' }).click();
await p.locator('.kendali .seg', { hasText: 'Tebal' }).click();
await ke(p, 37);
for (const [m, g] of [['Bakso', 'Makanan'], ['Es Teh', 'Minuman'], ['Mi Ayam', 'Makanan'], ['Jus Jeruk', 'Minuman'], ['Nasi Goreng', 'Makanan'], ['Es Campur', 'Minuman']])
  await p.locator('.kel-baris', { hasText: m }).locator('.seg', { hasText: g }).click();
await p.locator('.sw', { hasText: 'Cokelat tua' }).click();
await p.locator('.kendali .segmen').last().locator('.seg', { hasText: '2' }).click();
await ke(p, 38);
for (const t of ['Cuplikan', 'Perlihatkan bahan', 'Potong buah', 'Tuang sirup', 'Hasil akhir']) await p.locator('.klip-kolam .klip-kartu', { hasText: t }).click();
await p.locator('.klip-aksi .btn', { hasText: 'Pratinjau' }).click();
await p.waitForTimeout(500);
cek(await p.isVisible('.klip-layar.main'), 'pratinjau klip berjalan');
await ke(p, 39);
for (const [bag, v] of [['Pembuka', 5], ['Bahan', 10], ['Langkah', 35], ['Penutup', 3]]) await p.locator('.durasi-baris', { hasText: bag }).locator('.seg', { hasText: v + ' dtk' }).first().click();
cek((await p.textContent('.dh-angka b')) === '60', 'butir 39: penghitung durasi 60');
await ke(p, 40);
for (let i = 0; i < 8; i++) await p.locator('.au-tombol .btn', { hasText: '1 dtk →' }).click();
cek((await p.textContent('.au-kendali')).includes('musik 80%') && (await p.textContent('.au-kendali')).includes('narasi 60%'), 'butir 40: volume awal musik 80%, narasi 60%');
for (let i = 0; i < 6; i++) await p.locator('[aria-label="Volume musik turun 10%"]').click();
for (let i = 0; i < 3; i++) await p.locator('[aria-label="Volume narasi naik 10%"]').click();
cek((await p.textContent('.au-kendali')).includes('detik 12') && (await p.textContent('.au-kendali')).includes('musik 20%') && (await p.textContent('.au-kendali')).includes('narasi 90%'), 'butir 40: teks detik 12, musik 20%, narasi 90%');
cek(await p.textContent('#nIsi') === '40', 'semua 40 butir bertanda sudah dijawab');

/* reset butir */
await ke(p, 35);
await p.click('#bReset'); await p.click('[data-a=y]');
cek(await p.textContent('#nIsi') === '39' && (await p.textContent('.cermin-isi')) === '...', 'reset butir mengosongkan butir 35');
for (const h of 'PZGZHZMWR') await p.locator(`.cm[aria-label="Huruf ${h}"]`).first().click();

/* muat ulang: jawaban dan posisi harus pulih */
await p.reload(); await p.waitForSelector('.kartu');
cek(await p.textContent('#nIsi') === '40', 'muat ulang: 40 jawaban pulih');
cek((await p.textContent('.kartu .no')) === '35', 'muat ulang: kembali ke butir terakhir dibuka');
await ke(p, 26);
cek(await teksSel('B6') === '30.000', 'muat ulang: rumus spreadsheet pulih');

/* simpan ke server */
await p.click('#bSimpan'); await p.waitForTimeout(7000);   // tombol atas: antre 1-6 detik acak
const sv = nilaiServer('8B-05');
cek(sv.p && Object.keys(sv.p.j).length === 40, 'tombol Simpan: 40 jawaban sampai di server');

/* kunci perangkat: nama sama dari HP lain ditolak */
const ctx3 = await b.newContext(HP), p3 = await halaman(ctx3);
await masuk(p3, 'Andi', 5, '8B'); await p3.waitForTimeout(1200);
cek((await p3.textContent('#galatMasuk')).includes('sedang dipakai oleh BUD***'), 'absen yang sama dari perangkat lain ditolak');
await ctx3.close();

/* kumpulkan: sebelum menit ke-70 tombol terkunci (juga di server) */
await ke(p, 40); await p.click('#bBerikut');
await p.waitForSelector('.pop'); cek((await p.textContent('.pop')).includes('Belum bisa dikumpulkan') && !(await p.locator('.pop [data-a=ya]').count()), 'sebelum menit ke-70: Kumpulkan terkunci');
const ditolak = await p.evaluate(async () => { const S = JSON.parse(localStorage.getItem('kka')); return (await (await fetch('api.php?a=kirim', { method: 'POST', body: JSON.stringify({ id: S.id, d: S.d, v: S.v + 1, j: S.j }) })).json()).kode; });
cek(ditolak === 'belum', 'server menolak kiriman sebelum menit ke-70');
await p.click('.pop [data-a=ok]'); await p.waitForTimeout(400);
mundur('8B-05', 71); await p.click('#bSimpan'); await p.waitForTimeout(7000);   // waktu berjalan ke menit 71
await ke(p, 40); await p.click('#bBerikut');
await p.waitForSelector('.pop'); cek((await p.textContent('.pop')).includes('belum dijawab'), 'konfirmasi menampilkan jumlah kosong');
await p.click('[data-a=ya]');
await p.waitForSelector('#v-selesai:not([hidden])', { timeout: 15000 });
const ak = nilaiServer('8B-05');
cek(!!ak.p.selesai && ak.n.nilai === 100 && ak.n.benar === 40, `server: terkumpul, nilai ${ak.n.nilai} (harap 100)`);
cek(!(await p.isVisible('#akNilai')), 'nilai tidak ditampilkan ke siswa (bawaan)');
await p.reload(); await p.waitForTimeout(600);
cek(await p.isVisible('#v-selesai'), 'setelah terkumpul, muat ulang tetap di layar selesai');

/* ---------------- siswa 2: angka diketik manual dan waktu habis ---------------- */
console.log('Siswa 2: angka ketikan manual, lalu waktu habis');
const ctx2 = await b.newContext(HP), q = await halaman(ctx2);
await masuk(q, 'Siti Aminah', 12, '9C'); await q.waitForSelector('.kartu');
await q.evaluate(() => document.querySelector('#kisi button[data-i="25"]').click());
await q.locator('td[data-a=B6]').click();
for (const x of ['3', '0', '0', '0', '0']) await q.locator(`.papan .pk[aria-label="Ketik ${x}"]`).click();
await q.locator('.rb-ok').click();
await q.evaluate(() => document.querySelector('#kisi button[data-i="0"]').click());
await q.locator('.op[data-h=C]').click();
await q.click('#bSimpan'); await q.waitForTimeout(7000);
// guru memajukan waktu: mulai dimundurkan 91 menit -> perangkat tahu saat sinkron berikutnya
mundur('9C-12', 91);
await q.click('#bSimpan');
await q.waitForSelector('#v-selesai:not([hidden])', { timeout: 50000 });   // kiriman waktu habis disebar acak 0-30 detik
const s2 = nilaiServer('9C-12');
cek(!!s2.p.selesai, 'waktu habis: jawaban terkumpul otomatis');
cek(s2.n.per['26'] === 0 && s2.p.j['26'].B6 === '30000', 'angka 30000 (hasil benar) yang diketik manual di butir 26 tidak diberi poin');
cek(s2.n.nilai === 2.5, `siswa 2 nilai ${s2.n.nilai} (harap 2,5: hanya butir 1)`);

await b.close();
cek(galatKonsol.length === 0, 'tanpa galat JavaScript' + (galatKonsol.length ? ': ' + galatKonsol.join(' | ') : ''));
console.log(`\nUji peramban: ${lulus} lulus, ${gagal.length} gagal`);
process.exit(gagal.length ? 1 : 0);
