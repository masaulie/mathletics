#!/usr/bin/env python3
"""Memberi versi isi (?v=hash) pada kka.css, rumus.js, butir.js, dan kka.js di asas/kka/index.html.
Jalankan setelah mengubah berkas tampilan ujian KKA: python3 tools/kka/build.py
Naskah soal (app/data/kka-soal.json) tidak perlu dibangun: server menerbitkan salinan tanpa kunci otomatis."""
import hashlib, json, pathlib, re
R = pathlib.Path(__file__).resolve().parents[2]
n = json.loads((R/'app/data/kka-soal.json').read_text())
assert [s['no'] for s in n['soal']] == list(range(1, len(n['soal']) + 1)), 'nomor soal harus urut'
ix = R/'asas/kka/index.html'
t = ix.read_text()
for f in ('kka.css', 'rumus.js', 'butir.js', 'kka.js'):
    h = hashlib.md5((R/'asas/kka'/f).read_bytes()).hexdigest()[:8]
    t = re.sub(re.escape(f) + r'(\?v=\w+)?"', f'{f}?v={h}"', t)
ix.write_text(t)
print(len(n['soal']), 'butir; versi aset diperbarui')
