#!/usr/bin/env python3
"""1) soal.txt -> app/data/asas-soal.json (bank soal bawaan)
   2) memberi versi isi (?v=hash) pada app.css dan app.js di asas/index.html
Jalankan: python3 tools/asas/build.py"""
import hashlib, json, pathlib, re
R = pathlib.Path(__file__).resolve().parents[2]
out = []
for blok in re.split(r'\n\s*\n', (R/'tools/asas/soal.txt').read_text().strip()):
    teks, opsi, kunci, hint = [], {}, '', ''
    for b in blok.split('\n'):
        if m := re.match(r'([A-D])\.\) (.+)', b): opsi[m[1]] = m[2].strip()
        elif b.startswith('K: '): kunci = b[3:].replace(',', '').replace(' ', '')
        elif b.startswith('H: '): hint = b[3:].strip()
        else: teks.append(b)
    assert len(opsi) == 4 and kunci and hint, blok
    out.append({'id': len(out)+1, 'tipe': 'pgk' if len(kunci) > 1 else 'pg', 'teks': '\n'.join(teks), 'opsi': opsi, 'kunci': kunci, 'hint': hint, 'gambar': None})
(R/'app/data/asas-soal.json').write_text(json.dumps(out, ensure_ascii=False, indent=1))
print(len(out), 'soal,', sum(s['tipe'] == 'pgk' for s in out), 'PGK')
print(' '.join(f"{s['id']}{s['kunci']}" for s in out))
ix = R/'asas/ips/index.html'
if ix.exists():
    t = ix.read_text()
    for f in ('app.css', 'app.js'):
        h = hashlib.md5((R/'asas/ips'/f).read_bytes()).hexdigest()[:8]
        t = re.sub(re.escape(f) + r'(\?v=\w+)?"', f'{f}?v={h}"', t)
    ix.write_text(t)
