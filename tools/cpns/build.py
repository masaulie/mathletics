"""Bangun app/data/cpns-seed.json dari konten tulisan tangan (tools/cpns/konten/*.txt)
dan soal hasil generator (gen.py). Pakai: python3 tools/cpns/build.py

Format berkas konten:
  @slug twk-pancasila          @subtes TWK      @kelompok Pilar negara
  @judul Pancasila             @ringkas ...     @urut 4
  @materi
  ...markdown...
  @soal
  ? teks soal (boleh beberapa baris)      ?! = soal contoh di materi, ?~ = opsi jangan diacak
  - opsi salah
  - opsi benar *                          (TWK/TIU)
  - [5] opsi bernilai 5                   (TKP)
  = pembahasan (boleh beberapa baris, jangan menyebut huruf opsi)
"""
import glob, hashlib, json, os, random, re, sys

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(os.path.dirname(HERE))
sys.path.insert(0, HERE)
import gen  # noqa: E402

URUT = {'TWK': 0, 'TIU': 1, 'TKP': 2}


def angka(s):
    t = re.sub(r'[\s$]|Rp|km|hari|tahun|cm|kg|%', '', s).replace('.', '').replace(',', '.')
    try:
        return float(t)
    except ValueError:
        return None


def parse(path):
    bab = {'materi': ''}
    soal = []
    mode = 'head'
    materi = []
    cur = None
    fokus = None
    for raw in open(path, encoding='utf-8').read().splitlines():
        line = raw.rstrip()
        if mode == 'head':
            if line.startswith('@materi'):
                mode = 'materi'; continue
            m = re.match(r'@(\w+)\s+(.*)', line)
            if m:
                bab[m.group(1)] = m.group(2).strip()
            continue
        if mode == 'materi':
            if line.startswith('@soal'):
                mode = 'soal'; continue
            materi.append(raw)
            continue
        # mode soal
        if line.startswith('?'):
            m = re.match(r'\?([!~]*)\s*(.*)', line)
            cur = {'flag': m.group(1), 'teks': [m.group(2)], 'opsi': [], 'bahas': []}
            soal.append(cur)
            fokus = 'teks'
        elif cur is None:
            continue
        elif line.startswith('- ') and fokus in ('teks', 'opsi'):
            cur['opsi'].append(line[2:].strip()); fokus = 'opsi'
        elif line.startswith('= '):
            cur['bahas'].append(line[2:]); fokus = 'bahas'
        elif fokus == 'teks':
            if line.strip():
                cur['teks'].append(line)
        elif fokus == 'bahas':
            cur['bahas'].append(line)
    bab['materi'] = '\n'.join(materi).strip()
    return bab, soal


def olah_soal(bab, s, n):
    kode = f"{bab['slug']}-{n:03d}"
    if len(s['opsi']) != 5:
        raise SystemExit(f'{kode}: harus 5 opsi, ada {len(s["opsi"])}\n  {s["teks"][0][:80]}')
    tkp = bab['subtes'] == 'TKP'
    opsi = []
    for o in s['opsi']:
        if tkp:
            m = re.match(r'\[(\d)\]\s*(.*)', o)
            if not m:
                raise SystemExit(f'{kode}: opsi TKP harus diawali [skor]: {o[:60]}')
            opsi.append((m.group(2), int(m.group(1)), False))
        else:
            benar = o.endswith(' *')
            opsi.append((o[:-2].rstrip() if benar else o, None, benar))
    if tkp:
        if sorted(x[1] for x in opsi) != [1, 2, 3, 4, 5]:
            raise SystemExit(f'{kode}: skor TKP harus 1,2,3,4,5 masing-masing sekali')
    elif sum(x[2] for x in opsi) != 1:
        raise SystemExit(f'{kode}: harus tepat satu kunci (*)')
    rng = random.Random(int(hashlib.md5(kode.encode()).hexdigest(), 16))
    nilai = [angka(o[0]) for o in opsi]
    urutan = ['pertama', 'kedua', 'ketiga', 'keempat', 'kelima', 'penutup', 'senin', 'selasa', 'rabu', 'kamis', 'jumat']
    if '~' in s['flag'] or all(o[0].lower() in urutan for o in opsi):
        pass
    elif all(v is not None for v in nilai):
        opsi = [o for _, o in sorted(zip(nilai, opsi), key=lambda t: t[0])]
    else:
        rng.shuffle(opsi)
    bahas = '\n'.join(s['bahas']).strip()
    if re.search(r'\b(opsi|pilihan|jawaban) [A-E]\b', bahas):
        raise SystemExit(f'{kode}: pembahasan menyebut huruf opsi, padahal opsi diacak')
    d = {'kode': kode, 'bab': bab['slug'], 'tingkat': 2, 'teks': '\n'.join(s['teks']).strip(), 'opsi': [o[0] for o in opsi], 'bahas': bahas, 'contoh': 1 if '!' in s['flag'] else 0}
    if tkp:
        d['skor'] = [o[1] for o in opsi]
    else:
        d['kunci'] = 'ABCDE'[[o[2] for o in opsi].index(True)]
    return d


def susun_tryout(soal, babs, rng):
    per_sub = {k: {} for k in URUT}
    sub_bab = {b['slug']: b['subtes'] for b in babs}
    for s in soal:
        if s.get('contoh'):
            continue
        per_sub[sub_bab[s['bab']]].setdefault(s['bab'], []).append(s['kode'])
    for k in per_sub:
        for b in per_sub[k]:
            rng.shuffle(per_sub[k][b])
    dipakai = {k: set() for k in URUT}

    def ambil(k, n):
        # merata per bab, utamakan soal yang belum dipakai tryout lain
        pools = {b: sorted(v, key=lambda c: c in dipakai[k]) for b, v in per_sub[k].items()}
        pilih = []
        while len(pilih) < n and any(pools.values()):
            for b in list(pools):
                if len(pilih) >= n:
                    break
                if pools[b]:
                    c = pools[b].pop(0)
                    pilih.append(c); dipakai[k].add(c)
        return pilih

    to = []
    for i in range(1, 4):
        to.append({'slug': f'tryout-skd-{i}', 'judul': f'Tryout SKD #{i}', 'jenis': 'SKD', 'durasi': 100, 'premium': 0 if i == 1 else 1,
                   'deskripsi': 'Simulasi lengkap 110 soal (30 TWK, 35 TIU, 45 TKP) dalam 100 menit, persis format CAT.' if i == 1 else 'Paket SKD lengkap dengan komposisi soal berbeda dari tryout lain.',
                   'soal': ambil('TWK', 30) + ambil('TIU', 35) + ambil('TKP', 45)})
    mini = [('TWK', 30, 30, 'Fokus wawasan kebangsaan: 30 soal dalam 30 menit.'), ('TIU', 35, 35, 'Latih kecepatan berpikir: 35 soal verbal, numerik, dan figural dalam 35 menit.'), ('TKP', 45, 40, 'Asah naluri sikap ASN: 45 soal dalam 40 menit.')]
    for k, n, dur, desk in mini:
        to.append({'slug': f'mini-{k.lower()}', 'judul': f'Mini Tryout {k}', 'jenis': k, 'durasi': dur, 'premium': 0, 'deskripsi': desk, 'soal': ambil(k, n)})
    urutan = [to[0], to[3], to[4], to[5], to[1], to[2]]
    return urutan


def main():
    babs = []
    soal = []
    for path in sorted(glob.glob(os.path.join(HERE, 'konten', '*.txt'))):
        bab, ss = parse(path)
        for key in ('slug', 'subtes', 'judul'):
            if key not in bab:
                raise SystemExit(f'{path}: @{key} belum diisi')
        bab['urut'] = int(bab.get('urut', 0))
        babs.append({k: bab.get(k, '') for k in ('slug', 'subtes', 'kelompok', 'judul', 'ringkas', 'materi', 'urut')})
        for n, s in enumerate(ss, 1):
            soal.append(olah_soal(bab, s, n))
    img_dir = os.path.join(ROOT, 'assets', 'img', 'cpns', 'fig')
    if os.path.isdir(img_dir):
        for f in glob.glob(os.path.join(img_dir, '*.svg')):
            os.remove(f)
    slug_ada = {b['slug'] for b in babs}
    for s in gen.semua(img_dir):
        if s['bab'] not in slug_ada:
            raise SystemExit(f'Bab {s["bab"]} untuk soal generator belum punya berkas konten')
        s.pop('acak', None)
        s.setdefault('contoh', 0)
        soal.append(s)
    # tandai 2 soal generator pertama sebagai contoh bila bab belum punya contoh
    punya = {s['bab'] for s in soal if s['contoh']}
    hit = {}
    for s in soal:
        if s['bab'] not in punya and hit.get(s['bab'], 0) < 2:
            s['contoh'] = 1; hit[s['bab']] = hit.get(s['bab'], 0) + 1
    kode = [s['kode'] for s in soal]
    if len(kode) != len(set(kode)):
        raise SystemExit('Kode soal ganda')
    babs.sort(key=lambda b: (URUT[b['subtes']], b['urut']))
    tryout = susun_tryout(soal, babs, random.Random(2026))
    out = {'versi': 1, 'bab': babs, 'soal': soal, 'tryout': tryout}
    dst = os.path.join(ROOT, 'app', 'data', 'cpns-seed.json')
    os.makedirs(os.path.dirname(dst), exist_ok=True)
    with open(dst, 'w', encoding='utf-8') as fh:
        json.dump(out, fh, ensure_ascii=False, separators=(',', ':'))
    hitung = {}
    for s in soal:
        hitung[s['bab']] = hitung.get(s['bab'], 0) + 1
    print(f'{len(babs)} bab, {len(soal)} soal, {len(tryout)} tryout -> {os.path.relpath(dst, ROOT)} ({os.path.getsize(dst) // 1024} KB)')
    for b in babs:
        print(f"  {b['subtes']} {b['slug']:<32} {hitung.get(b['slug'], 0):>3} soal  materi {len(b['materi'])} huruf")
    for t in tryout:
        print(f"  tryout {t['slug']:<16} {len(t['soal'])} soal")


if __name__ == '__main__':
    main()
