"""Generator soal TIU yang jawabannya dihitung mesin (tidak ditebak):
numerik (berhitung, deret, perbandingan kuantitatif, soal cerita), analitis
(diverifikasi brute force), dan figural (gambar SVG ditulis ke assets/img/cpns/fig/).
Dipanggil oleh build.py. Semua acak memakai seed tetap supaya hasilnya stabil."""
import math, random, itertools, os
from fractions import Fraction as F
from decimal import Decimal, getcontext

getcontext().prec = 30

# ---------------------------------------------------------------- angka
def num(x):
    """Angka gaya Indonesia: 1.250 dan 0,375."""
    x = F(x)
    neg = x < 0
    x = abs(x)
    if x.denominator == 1:
        s = f"{x.numerator:,}".replace(',', '.')
    else:
        d = (Decimal(x.numerator) / Decimal(x.denominator)).normalize()
        a, _, b = format(d, 'f').partition('.')
        s = f"{int(a):,}".replace(',', '.') + (',' + b if b else '')
    return ('-' if neg else '') + s

def terminating(x):
    d = F(x).denominator
    for p in (2, 5):
        while d % p == 0:
            d //= p
    return d == 1

def frac(x, mixed=False):
    x = F(x)
    if x.denominator == 1:
        return '$' + num(x).replace(',', '{,}') + '$'
    s = '-' if x < 0 else ''
    x = abs(x)
    if mixed and x > 1:
        w = x.numerator // x.denominator
        r = x - w
        return f'${s}{w}\\frac{{{r.numerator}}}{{{r.denominator}}}$'
    return f'${s}\\frac{{{x.numerator}}}{{{x.denominator}}}$'

def val(x, gaya='auto'):
    x = F(x)
    if gaya == 'frac' or (gaya == 'auto' and not terminating(x)):
        return frac(x)
    return num(x)

def opsi_angka(rng, benar, kandidat, gaya='auto', pos_only=True, step=None):
    """Lima opsi angka unik (satu benar), urut naik."""
    benar = F(benar)
    pilih = []
    seen = {benar}
    for c in kandidat:
        c = F(c)
        if c in seen or (pos_only and benar > 0 and c <= 0):
            continue
        seen.add(c); pilih.append(c)
        if len(pilih) == 4:
            break
    step = F(step) if step else (max(1, abs(benar) // 10) if benar.denominator == 1 else F(1, benar.denominator))
    k = 1
    while len(pilih) < 4:
        for c in (benar + k * step, benar - k * step):
            if c not in seen and not (pos_only and benar > 0 and c <= 0) and len(pilih) < 4:
                seen.add(c); pilih.append(c)
        k += 1
    rng.shuffle(pilih)
    semua = sorted(pilih + [benar])
    return [val(v, gaya) for v in semua], 'ABCDE'[semua.index(benar)]

def soal(kode, bab, teks, opsi, kunci, bahas, tingkat=2):
    return {'kode': kode, 'bab': bab, 'tingkat': tingkat, 'teks': teks, 'opsi': opsi, 'kunci': kunci, 'bahas': bahas, 'acak': False}

# ---------------------------------------------------------------- berhitung
def gen_berhitung(n=36, seed=11):
    rng = random.Random(seed)
    out = []
    tpl = ['pecahan', 'desimal', 'persen', 'persen_balik', 'urutan', 'kali_cepat', 'selisih_kuadrat', 'akar', 'pangkat', 'pecahan_desimal', 'aljabar', 'rata']
    i = 0
    while len(out) < n:
        t = tpl[i % len(tpl)]; i += 1
        k = f'tiu-berhitung-g{len(out) + 1:03d}'
        if t == 'pecahan':
            a, b = rng.choice([(1, 2), (2, 3), (3, 4), (1, 3), (2, 5), (3, 5)])
            c, d = rng.choice([(1, 4), (1, 6), (5, 6), (3, 8), (1, 5), (2, 9)])
            e, f = rng.choice([(2, 3), (3, 4), (4, 5), (3, 2), (6, 5)])
            hasil = F(a, b) + F(c, d) * F(e, f)
            salah = [(F(a, b) + F(c, d)) * F(e, f), F(a + c, b + d) * F(e, f), F(a, b) + F(c, d), hasil + F(1, 2), F(a, b) * F(c, d) + F(e, f)]
            op, kc = opsi_angka(rng, hasil, salah, 'frac')
            teks = f'Hasil dari $\\frac{{{a}}}{{{b}}} + \\frac{{{c}}}{{{d}}} \\times \\frac{{{e}}}{{{f}}}$ adalah ...'
            kali = F(c, d) * F(e, f)
            bahas = (f'Kerjakan perkalian dulu: $\\frac{{{c}}}{{{d}}} \\times \\frac{{{e}}}{{{f}}} = {frac(kali)[1:-1]}$. '
                     f'Lalu jumlahkan: $\\frac{{{a}}}{{{b}}} + {frac(kali)[1:-1]} = {frac(hasil)[1:-1]}$.\n\n'
                     '**Jebakan:** menjumlahkan dulu baru mengalikan. Ingat urutan operasi: kali dan bagi sebelum tambah dan kurang.')
            out.append(soal(k, 'tiu-berhitung', teks, op, kc, bahas))
        elif t == 'desimal':
            a = rng.choice([F(1, 4), F(3, 4), F(1, 8), F(5, 4), F(3, 2), F(1, 5)])
            b = rng.choice([24, 32, 40, 48, 56, 64, 72, 80])
            c = rng.choice([F(15, 10), F(25, 10), F(12, 10), F(35, 10)])
            d = rng.choice([4, 6, 8, 12])
            hasil = a * b + c * d
            salah = [(a * b + c) * d, a * (b + c) * d, a * b + c + d, hasil * 10, hasil - 1]
            op, kc = opsi_angka(rng, hasil, salah)
            teks = f'Nilai dari ${num(a).replace(",", "{,}")} \\times {b} + {num(c).replace(",", "{,}")} \\times {d}$ adalah ...'
            bahas = (f'${num(a).replace(",", "{,}")} \\times {b} = {num(a * b).replace(",", "{,}")}$ dan ${num(c).replace(",", "{,}")} \\times {d} = {num(c * d).replace(",", "{,}")}$. '
                     f'Jumlahnya ${num(hasil).replace(",", "{,}")}$.\n\n**Trik:** ubah desimal ke pecahan yang akrab. ${num(a).replace(",", "{,}")} = {frac(a)[1:-1]}$, jadi cukup bagi atau kalikan {b} dengan bilangan sederhana.')
            out.append(soal(k, 'tiu-berhitung', teks, op, kc, bahas))
        elif t == 'persen':
            p = rng.choice([12.5, 15, 35, 37.5, 45, 62.5, 75, 125])
            p = F(str(p))
            N = rng.choice([240, 320, 480, 560, 640, 720, 880, 960])
            hasil = p / 100 * N
            if hasil.denominator != 1:
                continue
            salah = [hasil + 10, hasil - 10, p * N / 10, N - hasil, hasil * 2]
            op, kc = opsi_angka(rng, hasil, salah)
            teks = f'${num(p).replace(",", "{,}")}\\%$ dari ${num(N)}$ adalah ...'
            pf = p / 100
            bahas = f'${num(p).replace(",", "{,}")}\\% = {frac(pf)[1:-1]}$. Jadi ${frac(pf)[1:-1]} \\times {num(N)} = {num(hasil)}$.\n\n**Hafalkan:** $12{{,}}5\\% = \\frac{{1}}{{8}}$, $37{{,}}5\\% = \\frac{{3}}{{8}}$, $62{{,}}5\\% = \\frac{{5}}{{8}}$, $75\\% = \\frac{{3}}{{4}}$. Menghitung jadi jauh lebih cepat.'
            out.append(soal(k, 'tiu-berhitung', teks, op, kc, bahas))
        elif t == 'persen_balik':
            p = F(rng.choice([20, 25, 40, F(375, 10), F(125, 10), 60, 80]))
            N = rng.choice([40, 64, 80, 96, 120, 160, 200])
            x = p / 100 * N
            if x.denominator != 1:
                continue
            salah = [x * 100 / (100 - p), N + x, x / p * 10, N / 2, N * F(3, 2)]
            op, kc = opsi_angka(rng, N, salah)
            teks = f'${num(x)}$ adalah ${num(p).replace(",", "{,}")}\\%$ dari bilangan ...'
            bahas = f'Misalkan bilangannya $n$. ${frac(p / 100)[1:-1]} \\times n = {num(x)}$, maka $n = {num(x)} \\times {frac(100 / p)[1:-1]} = {num(N)}$.'
            out.append(soal(k, 'tiu-berhitung', teks, op, kc, bahas))
        elif t == 'urutan':
            a, b, c, d, e = rng.randint(20, 90), rng.randint(3, 9), rng.randint(4, 12), rng.choice([36, 48, 54, 72, 84, 96]), rng.choice([3, 4, 6, 12])
            if d % e:
                continue
            hasil = a + b * c - F(d, e)
            salah = [(a + b) * c - F(d, e), a + b * c - d, (a + b * c - d) / e, a + b * (c - F(d, e)), hasil + e]
            op, kc = opsi_angka(rng, hasil, salah)
            teks = f'Hasil dari ${a} + {b} \\times {c} - {d} : {e}$ adalah ...'
            bahas = f'Kali dan bagi dulu: ${b} \\times {c} = {b * c}$ dan ${d} : {e} = {d // e}$. Lalu dari kiri: ${a} + {b * c} - {d // e} = {num(hasil)}$.'
            out.append(soal(k, 'tiu-berhitung', teks, op, kc, bahas, 1))
        elif t == 'kali_cepat':
            ragam = rng.choice(['25', '99', '125', '11'])
            if ragam == '25':
                m = rng.choice([36, 44, 48, 52, 64, 68, 76, 84]); a, hasil, trik = 25, 25 * m, f'$25 = \\frac{{100}}{{4}}$, jadi $25 \\times {m} = \\frac{{{m}}}{{4}} \\times 100 = {m // 4} \\times 100 = {num(25 * m)}$.'
            elif ragam == '99':
                m = rng.randint(23, 87); a, hasil, trik = 99, 99 * m, f'$99 \\times {m} = (100 - 1) \\times {m} = {num(100 * m)} - {m} = {num(99 * m)}$.'
            elif ragam == '125':
                m = rng.choice([16, 24, 32, 48, 56, 64, 72]); a, hasil, trik = 125, 125 * m, f'$125 = \\frac{{1000}}{{8}}$, jadi $125 \\times {m} = \\frac{{{m}}}{{8}} \\times 1000 = {num(125 * m)}$.'
            else:
                m = rng.randint(23, 81)
                if (m // 10 + m % 10) >= 10:
                    continue
                a, hasil, trik = 11, 11 * m, f'Kali 11 dua angka: sisipkan jumlah digitnya di tengah. ${m // 10} \\_ {m % 10}$ dengan tengah ${m // 10} + {m % 10} = {m // 10 + m % 10}$, hasilnya ${11 * m}$.'
            salah = [hasil + a, hasil - a, hasil + 10, hasil - 100, hasil + 100]
            op, kc = opsi_angka(rng, hasil, salah)
            out.append(soal(k, 'tiu-berhitung', f'Hasil dari ${a} \\times {m}$ adalah ...', op, kc, '**Trik cepat:** ' + trik, 1))
        elif t == 'selisih_kuadrat':
            a = rng.randint(41, 98); b = rng.randint(11, a - 5)
            hasil = a * a - b * b
            salah = [(a - b) ** 2, a * a + b * b - 2 * b, (a - b) * (a + b) + 10, hasil - 100, hasil + 2 * b]
            op, kc = opsi_angka(rng, hasil, salah)
            bahas = f'Pakai $a^2 - b^2 = (a-b)(a+b)$: $({a}-{b})({a}+{b}) = {a - b} \\times {a + b} = {num(hasil)}$. Jauh lebih cepat daripada menghitung ${a}^2$ dan ${b}^2$ satu per satu.'
            out.append(soal(k, 'tiu-berhitung', f'Nilai dari ${a}^2 - {b}^2$ adalah ...', op, kc, bahas))
        elif t == 'akar':
            a, b, c = rng.choice([144, 169, 196, 225, 256, 289, 324, 361]), rng.choice([16, 25, 36, 49, 64, 81]), rng.choice([8, 27, 64, 125])
            ra, rb, rc = math.isqrt(a), math.isqrt(b), round(c ** (1 / 3))
            hasil = ra + rb * rc
            salah = [(ra + rb) * rc, ra * rb + rc, ra + rb + rc, hasil + rc, hasil - rb]
            op, kc = opsi_angka(rng, hasil, salah)
            teks = f'Hasil dari $\\sqrt{{{a}}} + \\sqrt{{{b}}} \\times \\sqrt[3]{{{c}}}$ adalah ...'
            bahas = f'$\\sqrt{{{a}}} = {ra}$, $\\sqrt{{{b}}} = {rb}$, $\\sqrt[3]{{{c}}} = {rc}$. Kali dulu: ${rb} \\times {rc} = {rb * rc}$, lalu ${ra} + {rb * rc} = {hasil}$.'
            out.append(soal(k, 'tiu-berhitung', teks, op, kc, bahas))
        elif t == 'pangkat':
            b = rng.choice([2, 3]); p, q, r = rng.randint(5, 9), rng.randint(2, 4), rng.randint(3, 6)
            e = p + q - r
            if e < 1 or e > 9:
                continue
            hasil = b ** e
            salah = [b ** (p * q - r), b ** (p + q + r), b ** (e + 1), b ** (e - 1), e * b]
            op, kc = opsi_angka(rng, hasil, salah)
            teks = f'Nilai dari $\\dfrac{{{b}^{{{p}}} \\times {b}^{{{q}}}}}{{{b}^{{{r}}}}}$ adalah ...'
            bahas = f'Sifat pangkat: kalikan berarti jumlahkan pangkat, bagi berarti kurangkan. ${b}^{{{p}+{q}-{r}}} = {b}^{{{e}}} = {num(hasil)}$.'
            out.append(soal(k, 'tiu-berhitung', teks, op, kc, bahas))
        elif t == 'pecahan_desimal':
            fr = rng.choice([F(3, 8), F(5, 8), F(7, 8), F(3, 16), F(7, 20), F(9, 25), F(11, 40), F(13, 50)])
            salah = [F(fr.numerator, 10), fr + F(1, 10), fr - F(1, 100), fr + F(1, 20), fr * 10]
            op, kc = opsi_angka(rng, fr, salah, 'dec', step=F(1, 100))
            bahas = f'Bagi pembilang dengan penyebut, atau kalikan agar penyebutnya jadi 10, 100, atau 1.000: ${frac(fr)[1:-1]} = {num(fr).replace(",", "{,}")}$.'
            out.append(soal(k, 'tiu-berhitung', f'Bentuk desimal dari ${frac(fr)[1:-1]}$ adalah ...', op, kc, bahas, 1))
        elif t == 'aljabar':
            x = rng.randint(2, 15); a = rng.randint(3, 9); b = rng.randint(1, a - 1); c = rng.randint(1, 20)
            d = (a - b) * x + c
            m = rng.randint(2, 5); n2 = rng.randint(1, 9)
            hasil = m * x + n2
            salah = [m * (x + 1) + n2, m * x - n2, x, m * (x - 1) + n2, hasil + m]
            op, kc = opsi_angka(rng, hasil, salah)
            teks = f'Jika ${a}x + {c} = {b}x + {d + b * 0 + 0}$, maka nilai ${m}x + {n2}$ adalah ...'
            # periksa: a x + c = b x + d'  => (a-b)x = d' - c
            dd = (a - b) * x + c
            teks = f'Jika ${a}x - {c} = {b}x + {dd - 2 * c}$, maka nilai ${m}x + {n2}$ adalah ...'
            if (a - b) * x - c != dd - 2 * c or dd - 2 * c <= 0:
                continue
            bahas = f'Pindahkan suku: ${a}x - {b}x = {dd - 2 * c} + {c}$, jadi ${a - b}x = {dd - c}$ dan $x = {x}$. Maka ${m}x + {n2} = {m} \\times {x} + {n2} = {hasil}$.'
            out.append(soal(k, 'tiu-berhitung', teks, op, kc, bahas))
        elif t == 'rata':
            data = [rng.randint(55, 95) for _ in range(rng.choice([4, 5, 6]))]
            tot = sum(data)
            rem = tot % len(data)
            data[-1] -= rem
            hasil = F(sum(data), len(data))
            salah = [hasil + 2, hasil - 2, F(sum(data), len(data) - 1), max(data), sorted(data)[len(data) // 2]]
            op, kc = opsi_angka(rng, hasil, salah)
            teks = 'Rata-rata dari ' + ', '.join(num(v) for v in data[:-1]) + f', dan {num(data[-1])} adalah ...'
            bahas = f'Jumlahkan semua: {" + ".join(str(v) for v in data)} = {sum(data)}. Bagi dengan banyak data ({len(data)}): ${sum(data)} : {len(data)} = {num(hasil)}$.'
            out.append(soal(k, 'tiu-berhitung', teks, op, kc, bahas, 1))
    return out

# ---------------------------------------------------------------- deret
PRIMA = [2, 3, 5, 7, 11, 13, 17, 19, 23, 29, 31]

def gen_deret(n=42, seed=22):
    rng = random.Random(seed)
    out = []
    pola = ['aritmetika', 'bertingkat', 'geometri', 'kali_tambah', 'kuadrat', 'kubik', 'selang', 'prima', 'fibo', 'bagi_asli', 'kali_asli', 'tambah_kali', 'huruf', 'dua_suku']
    i = 0
    while len(out) < n:
        p = pola[i % len(pola)]; i += 1
        k = f'tiu-deret-g{len(out) + 1:03d}'
        dua = False
        if p == 'aritmetika':
            a, d = rng.randint(3, 60), rng.choice([-7, -6, -4, 3, 4, 6, 7, 8, 9, 11, 12, 13])
            t = [a + d * j for j in range(7)]
            if min(t) < 0: continue
            rumus = f'Setiap suku {"ditambah" if d > 0 else "dikurangi"} {abs(d)}.'
            salah = [t[6] + d, t[6] - d, t[5] + 2 * d, t[6] + 1]
        elif p == 'bertingkat':
            a, d, s = rng.randint(2, 20), rng.randint(1, 5), rng.choice([1, 2, 3])
            t = [a]
            for j in range(6): t.append(t[-1] + d + s * j)
            beda = [t[j + 1] - t[j] for j in range(6)]
            rumus = f'Selisihnya {", ".join(map(str, beda[:5]))}, ... naik {s} setiap langkah, jadi selisih berikutnya {beda[5]}.'
            salah = [t[5] + beda[4], t[6] + s, t[6] - s, t[6] + beda[5]]
        elif p == 'geometri':
            a, r = rng.choice([1, 2, 3, 5]), rng.choice([2, 3])
            t = [a * r ** j for j in range(7)]
            rumus = f'Setiap suku dikali {r}.'
            salah = [t[5] + t[4] * r, t[6] + r, t[6] * r, t[5] * (r + 1)]
        elif p == 'kali_tambah':
            a, r, c = rng.randint(1, 6), 2, rng.choice([-1, 1, 2, 3])
            t = [a]
            for j in range(6): t.append(t[-1] * r + c)
            if min(t) < 1: continue
            rumus = f'Setiap suku dikali {r} lalu {"ditambah" if c > 0 else "dikurangi"} {abs(c)}.'
            salah = [t[5] * r, t[5] * r + c + 1, t[5] + (t[5] - t[4]) * 2 - c, t[6] - 2 * c]
        elif p == 'kuadrat':
            s, c = rng.randint(1, 5), rng.choice([-1, 0, 1, 2, 3])
            t = [(s + j) ** 2 + c for j in range(7)]
            rumus = f'Polanya bilangan kuadrat {"ditambah " + str(c) if c > 0 else ("dikurangi " + str(-c) if c < 0 else "berurutan")}: ' + ', '.join(f'{s + j}²{("+" + str(c)) if c > 0 else (str(c) if c < 0 else "")}' for j in range(3)) + ', dan seterusnya.'
            salah = [t[6] + 1, t[6] - 2, (s + 6) ** 2 + c + (s + 6), t[5] + (t[5] - t[4])]
        elif p == 'kubik':
            s = rng.randint(1, 3)
            t = [(s + j) ** 3 for j in range(6)]
            t.append((s + 6) ** 3)
            rumus = 'Polanya bilangan pangkat tiga berurutan: ' + ', '.join(f'{s + j}³' for j in range(4)) + ', dan seterusnya.'
            salah = [t[6] - 1, t[6] + s, (s + 6) ** 2 * (s + 5), t[5] + (t[5] - t[4])]
        elif p == 'selang':
            a, d1, b, d2 = rng.randint(2, 30), rng.choice([2, 3, 4, 5]), rng.randint(40, 90), rng.choice([-3, -2, 2, 5, 6])
            t = []
            for j in range(4):
                t.append(a + d1 * j); t.append(b + d2 * j)
            t = t[:7]
            rumus = f'Ada dua deret yang diselang-seling. Suku ganjil: {t[0]}, {t[2]}, {t[4]}, ... (tambah {d1}). Suku genap: {t[1]}, {t[3]}, {t[5]}, ... ({"tambah" if d2 > 0 else "kurang"} {abs(d2)}). Suku ke-7 ikut deret ganjil.'
            # tampilkan 6, tanya suku ke-7 (ganjil)
            salah = [t[5] + d2, t[5] + d1, t[6] + d1, t[6] - 1]
        elif p == 'prima':
            a = rng.randint(1, 15); off = rng.randint(0, 3)
            t = [a]
            for j in range(6): t.append(t[-1] + PRIMA[off + j])
            rumus = 'Selisih antarsukunya bilangan prima berurutan: ' + ', '.join(map(str, PRIMA[off:off + 6])) + '.'
            salah = [t[5] + PRIMA[off + 4] + 2, t[6] + 2, t[6] - 2, t[5] + (t[5] - t[4]) * 2]
        elif p == 'fibo':
            a, b = rng.randint(1, 5), rng.randint(2, 7)
            t = [a, b]
            for j in range(5): t.append(t[-1] + t[-2])
            rumus = 'Setiap suku adalah jumlah dua suku sebelumnya (pola Fibonacci).'
            salah = [t[5] * 2, t[6] + 1, t[5] + t[3], t[6] - t[2]]
        elif p == 'bagi_asli':
            a = rng.choice([1, 2, 3, 5]) * 720
            t = [a]
            for j in range(1, 6): t.append(F(t[-1], j))
            t.append(F(t[-1], 6))
            if any(F(x).denominator != 1 for x in t): continue
            rumus = 'Setiap suku dibagi bilangan asli berurutan: :1, :2, :3, :4, :5, :6.'
            salah = [F(t[5], 5), F(t[5], 7), t[5] - 6, F(t[5], 2)]
        elif p == 'kali_asli':
            a = rng.choice([1, 2, 3])
            t = [a]
            for j in range(1, 7): t.append(t[-1] * j)
            rumus = 'Setiap suku dikali bilangan asli berurutan: ×1, ×2, ×3, ×4, ×5, ×6.'
            salah = [t[5] * 5, t[5] * 7, t[6] + t[5], t[5] + t[4] * 6]
        elif p == 'tambah_kali':
            a, c, r = rng.randint(2, 9), rng.choice([1, 2, 3]), rng.choice([2, 3])
            t = [a]
            for j in range(6): t.append(t[-1] + c if j % 2 == 0 else t[-1] * r)
            rumus = f'Polanya bergantian: +{c}, ×{r}, +{c}, ×{r}, dan seterusnya.'
            salah = [t[5] * r, t[5] + c + 1, t[6] + c, t[6] - r]
        elif p == 'huruf':
            start, d0 = rng.randint(0, 3), rng.choice([1, 2])
            idx = [start]
            for j in range(5): idx.append(idx[-1] + d0 + j)
            if idx[-1] > 25: continue
            t = [chr(65 + x) for x in idx]
            beda = [idx[j + 1] - idx[j] for j in range(5)]
            jawab = t[5]
            tampil = ', '.join(t[:5]) + ', ...'
            kandidat = [chr(65 + idx[5] + d) for d in (-2, -1, 1, 2) if 0 <= idx[5] + d <= 25]
            semua = sorted(set(kandidat[:4] + [jawab]))
            while len(semua) < 5:
                semua = sorted(set(semua + [chr(65 + (idx[5] + 3 + len(semua)) % 26)]))
            out.append(soal(k, 'tiu-deret', f'Huruf berikutnya dari deret **{tampil}** adalah ...', semua, 'ABCDE'[semua.index(jawab)],
                            f'Ubah huruf ke urutan abjad: ' + ', '.join(f'{c} = {x + 1}' for c, x in zip(t[:5], idx[:5])) + f'. Selisihnya {", ".join(map(str, beda[:4]))}, naik 1 setiap langkah. Berikutnya {idx[4] + 1} + {beda[4]} = {idx[5] + 1}, yaitu huruf **{jawab}**.\n\n**Trik:** hafalkan posisi huruf kunci E = 5, J = 10, O = 15, T = 20, Y = 25.', 2))
            continue
        elif p == 'dua_suku':
            a, d = rng.randint(2, 20), rng.choice([3, 4, 5, 6])
            t = [a + d * j for j in range(8)]
            tampil = t[:6]
            jawab = (t[6], t[7])
            cands = [jawab, (t[6] + d, t[7] + d), (t[6] - 1, t[7] + 1), (t[6], t[7] + d), (t[5] + 2 * d, t[6] + 2 * d)]
            uniq = []
            for c in cands:
                if c not in uniq: uniq.append(c)
            j = 1
            while len(uniq) < 5:
                c = (t[6] + j, t[7] + j)
                if c not in uniq: uniq.append(c)
                j += 1
            uniq = sorted(uniq[:5])
            op = [f'{num(x)}; {num(y)}' for x, y in uniq]
            out.append(soal(k, 'tiu-deret', f'Dua suku berikutnya dari deret **{", ".join(map(str, tampil))}, ..., ...** adalah ...', op, 'ABCDE'[uniq.index(jawab)],
                            f'Setiap suku ditambah {d}. Jadi {t[5]} + {d} = {t[6]} dan {t[6]} + {d} = {t[7]}.', 1))
            continue
        tampil = t[:6] if p != 'selang' else t[:6]
        jawab = t[6]
        op, kc = opsi_angka(rng, jawab, salah)
        teks = f'Suku berikutnya dari deret **{", ".join(num(x) for x in tampil)}, ...** adalah ...'
        out.append(soal(k, 'tiu-deret', teks, op, kc, rumus + f' Jadi suku berikutnya **{num(jawab)}**.', 1 if p in ('aritmetika', 'geometri') else (3 if p in ('selang', 'prima', 'bagi_asli', 'tambah_kali') else 2)))
    return out

# ---------------------------------------------------------------- perbandingan kuantitatif
PK_OPSI = ['$x > y$', '$x < y$', '$x = y$', 'Hubungan $x$ dan $y$ tidak dapat ditentukan', '$x + y = 0$']

def gen_perbandingan(n=30, seed=33):
    rng = random.Random(seed)
    out = []
    tpl = ['persen', 'pecahan_desimal', 'akar', 'kuadrat_jumlah', 'akar_dua', 'diskon', 'pangkat', 'desimal_kali', 'rata_median', 'luas', 'waktu', 'pecahan_banding']
    i = 0
    def tambah(teks, x, y, bahas, tk=2, tentu=True):
        if not tentu:
            kc = 'D'
        else:
            if x + y == 0: return False
            kc = 'A' if x > y else ('B' if x < y else 'C')
        out.append({'kode': f'tiu-perbandingan-g{len(out) + 1:03d}', 'bab': 'tiu-perbandingan', 'tingkat': tk, 'teks': teks, 'opsi': list(PK_OPSI), 'kunci': kc, 'bahas': bahas, 'acak': False})
        return True
    while len(out) < n:
        t = tpl[i % len(tpl)]; i += 1
        if t == 'persen':
            p, A, q, B = rng.choice([15, 20, 25, 30, 40]), rng.choice([120, 180, 240, 300]), rng.choice([10, 20, 30, 45, 60]), rng.choice([90, 150, 200, 360])
            x, y = F(p * A, 100), F(q * B, 100)
            tambah(f'Jika $x = {p}\\%$ dari ${A}$ dan $y = {q}\\%$ dari ${B}$, maka ...', x, y, f'$x = {frac(F(p, 100))[1:-1]} \\times {A} = {num(x)}$ dan $y = {frac(F(q, 100))[1:-1]} \\times {B} = {num(y)}$. Jadi ' + ('$x > y$.' if x > y else ('$x < y$.' if x < y else '$x = y$.')), 1)
        elif t == 'pecahan_desimal':
            fr = rng.choice([F(3, 7), F(4, 9), F(5, 11), F(2, 7), F(5, 13), F(7, 15)])
            d = F(round(float(fr), 2)).limit_denominator(100) + rng.choice([F(-1, 100), F(1, 100), 0])
            d = F(int(d * 100), 100)
            tambah(f'Jika $x = {frac(fr)[1:-1]}$ dan $y = {num(d).replace(",", "{,}")}$, maka ...', fr, d, f'$x = {frac(fr)[1:-1]} \\approx {num(F(round(float(fr) * 10000), 10000)).replace(",", "{,}")}$ (bagi pembilang dengan penyebut), sedangkan $y = {num(d).replace(",", "{,}")}$. Bandingkan sampai dua atau tiga angka di belakang koma: ' + ('$x > y$.' if fr > d else ('$x < y$.' if fr < d else '$x = y$.')))
        elif t == 'akar':
            a, b = rng.choice([(9, 16), (16, 9), (36, 64), (25, 144), (9, 40), (16, 20)])
            x = math.sqrt(a) + math.sqrt(b); y = math.sqrt(a + b)
            d2 = lambda v: f'{v:.2f}'.replace('.', '{,}')
            tambah(f'Jika $x = \\sqrt{{{a}}} + \\sqrt{{{b}}}$ dan $y = \\sqrt{{{a} + {b}}}$, maka ...', F(x).limit_denominator(10 ** 6), F(y).limit_denominator(10 ** 6),
                   f'Untuk bilangan positif, $\\sqrt{{a}} + \\sqrt{{b}}$ selalu lebih besar daripada $\\sqrt{{a+b}}$. Cek: $x \\approx {d2(x)}$ dan $y = \\sqrt{{{a + b}}} \\approx {d2(y)}$. Jadi $x > y$.', 2)
        elif t == 'kuadrat_jumlah':
            a, b = rng.randint(2, 9), rng.randint(2, 9)
            x, y = (a + b) ** 2, a * a + b * b
            tambah(f'Jika $x = ({a} + {b})^2$ dan $y = {a}^2 + {b}^2$, maka ...', x, y, f'$x = {a + b}^2 = {x}$, $y = {a * a} + {b * b} = {y}$. Ingat $(a+b)^2 = a^2 + 2ab + b^2$, selalu lebih besar $2ab$ dari $a^2 + b^2$ bila $a, b$ positif. Jadi $x > y$.', 1)
        elif t == 'akar_dua':
            v = rng.choice([4, 5, 6, 7, 9])
            tambah(f'Jika $x^2 = {v * v}$ dan $y = {v}$, maka ...', 0, 0, f'Dari $x^2 = {v * v}$, nilai $x$ bisa ${v}$ atau $-{v}$. Kalau $x = {v}$ maka $x = y$, kalau $x = -{v}$ maka $x < y$. Karena ada dua kemungkinan, **hubungannya tidak dapat ditentukan**.\n\n**Jebakan klasik:** jangan lupa akar kuadrat punya dua nilai.', 3, tentu=False)
        elif t == 'diskon':
            H = rng.choice([200000, 400000, 500000, 800000]); d1, d2 = rng.choice([(20, 10), (30, 20), (25, 20), (40, 10)])
            x = F(H) * (100 - d1) / 100 * (100 - d2) / 100; y = F(H) * (100 - d1 - d2) / 100
            tambah(f'Harga sebuah barang Rp{num(H)}. Jika $x$ adalah harga setelah diskon {d1}% lalu diskon lagi {d2}%, dan $y$ adalah harga setelah diskon {d1 + d2}%, maka ...', x, y,
                   f'$x = {num(H)} \\times {num(F(100 - d1, 100)).replace(",", "{,}")} \\times {num(F(100 - d2, 100)).replace(",", "{,}")} = {num(x)}$. $y = {num(H)} \\times {num(F(100 - d1 - d2, 100)).replace(",", "{,}")} = {num(y)}$. Diskon bertingkat selalu lebih kecil dari jumlah diskonnya, jadi $x > y$.', 2)
        elif t == 'pangkat':
            pr = [(F(2) ** 10, F(10) ** 3, '2^{10}', '10^3'), (F(3) ** 5, F(5) ** 3, '3^5', '5^3'), (F(2) ** 7, F(5) ** 3, '2^7', '5^3'), (F(4) ** 3, F(2) ** 6, '4^3', '2^6'), (F(3) ** 4, F(9) ** 2, '3^4', '9^2')][rng.randint(0, 4)]
            x, y, sx, sy = pr
            tambah(f'Jika $x = {sx}$ dan $y = {sy}$, maka ...', x, y, f'$x = {sx} = {num(x)}$ dan $y = {sy} = {num(y)}$. Jadi ' + ('$x > y$.' if x > y else ('$x < y$.' if x < y else '$x = y$.')), 1)
        elif t == 'desimal_kali':
            a, b = rng.choice([(2, 3), (4, 5), (3, 6), (5, 8), (12, 5)])
            sa, sb = num(F(a, 10)).replace(',', '{,}'), num(F(b, 10)).replace(',', '{,}')
            y = F(a * b, 100) + rng.choice([0, 0, F(1, 100), F(-1, 1000)])
            x = F(a * b, 100)
            tambah(f'Jika $x = {sa} \\times {sb}$ dan $y = {num(y).replace(",", "{,}")}$, maka ...', x, y, f'${sa} \\times {sb}$: kalikan ${a} \\times {b} = {a * b}$, lalu jumlah angka di belakang koma 1 + 1 = 2, jadi $x = {num(x).replace(",", "{,}")}$. ' + ('Maka $x = y$.' if x == y else ('Maka $x > y$.' if x > y else 'Maka $x < y$.')), 1)
        elif t == 'rata_median':
            data = sorted(rng.sample(range(2, 30), 5))
            x, y = F(sum(data), 5), F(data[2])
            tambah(f'Diketahui data {", ".join(map(str, data))}. Jika $x$ adalah rata-rata dan $y$ adalah median data tersebut, maka ...', x, y, f'Rata-rata $x = {sum(data)} : 5 = {num(x).replace(",", "{,}")}$. Median adalah nilai tengah data terurut, $y = {data[2]}$. ' + ('Jadi $x > y$.' if x > y else ('Jadi $x < y$.' if x < y else 'Jadi $x = y$.')), 2)
        elif t == 'luas':
            s, r = rng.choice([(11, 7), (14, 7), (12, 7), (10, 7), (22, 14)])
            x, y = F(s * s), F(22, 7) * r * r
            tambah(f'Jika $x$ adalah luas persegi dengan sisi {s} cm dan $y$ adalah luas lingkaran dengan jari-jari {r} cm (pakai $\\pi = \\frac{{22}}{{7}}$), maka ...', x, y, f'$x = {s}^2 = {num(x)}$ cm². $y = \\frac{{22}}{{7}} \\times {r}^2 = {num(y)}$ cm². ' + ('Jadi $x > y$.' if x > y else ('Jadi $x < y$.' if x < y else 'Jadi $x = y$.')), 2)
        elif t == 'waktu':
            jarak, v1, v2 = rng.choice([(120, 40, 60), (180, 60, 45), (150, 50, 75), (240, 80, 60)])
            x, y = F(jarak, v1) * 60, F(jarak, v2) * 60
            tambah(f'Sebuah mobil menempuh {jarak} km dengan kecepatan {v1} km/jam, sedangkan motor menempuh jarak yang sama dengan kecepatan {v2} km/jam. Jika $x$ adalah waktu tempuh mobil (menit) dan $y$ waktu tempuh motor (menit), maka ...', x, y,
                   f'$x = \\frac{{{jarak}}}{{{v1}}}$ jam $= {num(x)}$ menit, $y = \\frac{{{jarak}}}{{{v2}}}$ jam $= {num(y)}$ menit. Makin cepat, makin singkat waktunya. ' + ('Jadi $x > y$.' if x > y else ('Jadi $x < y$.' if x < y else 'Jadi $x = y$.')), 2)
        elif t == 'pecahan_banding':
            a, b, c, d = rng.choice([(5, 8, 7, 11), (3, 5, 5, 8), (7, 9, 11, 14), (4, 7, 5, 9), (6, 11, 7, 13)])
            x, y = F(a, b), F(c, d)
            tambah(f'Jika $x = \\frac{{{a}}}{{{b}}}$ dan $y = \\frac{{{c}}}{{{d}}}$, maka ...', x, y, f'Kali silang: ${a} \\times {d} = {a * d}$ dan ${c} \\times {b} = {c * b}$. ' + (f'Karena ${a * d} > {c * b}$, maka $x > y$.' if a * d > c * b else (f'Karena ${a * d} < {c * b}$, maka $x < y$.' if a * d < c * b else 'Sama, jadi $x = y$.')) + '\n\n**Trik:** untuk membandingkan dua pecahan, kali silang lebih cepat daripada menyamakan penyebut.', 2)
    return out

# ---------------------------------------------------------------- soal cerita
def gen_cerita(n=36, seed=44):
    rng = random.Random(seed)
    out = []
    tpl = ['kecepatan', 'papasan', 'kerja', 'umur', 'untung', 'diskon', 'rata_baru', 'perbandingan_uang', 'bunga', 'skala', 'berbalik', 'campuran']
    nama = ['Andi', 'Rina', 'Budi', 'Sari', 'Dimas', 'Nadia', 'Fajar', 'Lestari', 'Yoga', 'Putri']
    i = 0
    def tambah(teks, benar, salah, bahas, tk=2, satuan=''):
        op, kc = opsi_angka(rng, benar, salah)
        if satuan:
            op = [o + satuan for o in op]
        out.append(soal(f'tiu-soal-cerita-g{len(out) + 1:03d}', 'tiu-soal-cerita', teks, op, kc, bahas, tk))
    while len(out) < n:
        t = tpl[i % len(tpl)]; i += 1
        nm = rng.sample(nama, 3)
        if t == 'kecepatan':
            v, jam, mnt = rng.choice([40, 48, 54, 60, 72]), rng.randint(1, 3), rng.choice([15, 20, 30, 40, 45])
            jarak = F(v) * (jam + F(mnt, 60))
            if jarak.denominator != 1: continue
            tambah(f'{nm[0]} mengendarai mobil dengan kecepatan rata-rata {v} km/jam selama {jam} jam {mnt} menit. Jarak yang ditempuh adalah ...', jarak,
                   [v * jam, v * jam + mnt, F(v) * (jam + F(mnt, 100)), jarak + v // 2], f'Ubah waktu ke jam: {jam} jam {mnt} menit $= {jam} + \\frac{{{mnt}}}{{60}} = {frac(jam + F(mnt, 60), True)[1:-1]}$ jam. Jarak $= {v} \\times {frac(jam + F(mnt, 60), True)[1:-1]} = {num(jarak)}$ km.\n\n**Jebakan:** {mnt} menit bukan 0,{mnt} jam.', 1, ' km')
        elif t == 'papasan':
            v1, v2 = rng.choice([(40, 60), (45, 55), (50, 70), (35, 45), (60, 80)])
            jarak = (v1 + v2) * rng.choice([2, 3, F(3, 2), F(5, 2)])
            if F(jarak).denominator != 1: continue
            wkt = F(jarak, v1 + v2)
            jam0 = rng.choice([7, 8, 9])
            temu = jam0 * 60 + wkt * 60
            hh, mm = int(temu // 60), int(temu % 60)
            benar = F(hh * 100 + mm)
            teks = f'Kota P dan Q berjarak {num(jarak)} km. {nm[0]} berangkat dari P ke Q dengan kecepatan {v1} km/jam, dan pada saat yang sama {nm[1]} berangkat dari Q ke P dengan kecepatan {v2} km/jam. Jika keduanya berangkat pukul {jam0:02d}.00, mereka berpapasan pukul ...'
            cands = [F(jam0 * 60 + F(jarak, v1) * 60), F(jam0 * 60 + F(jarak, v2) * 60), temu + 30, temu - 30, temu + 60]
            def jamstr(m):
                m = int(m); return f'{m // 60:02d}.{m % 60:02d}'
            opts = [jamstr(temu)]
            for c in cands:
                s = jamstr(c)
                if s not in opts: opts.append(s)
            k2 = 1
            while len(opts) < 5:
                s = jamstr(temu + 15 * k2)
                if s not in opts: opts.append(s)
                k2 += 1
            opts = sorted(opts[:5])
            out.append(soal(f'tiu-soal-cerita-g{len(out) + 1:03d}', 'tiu-soal-cerita', teks, opts, 'ABCDE'[opts.index(jamstr(temu))],
                            f'Saat berlawanan arah, kecepatan dijumlahkan: ${v1} + {v2} = {v1 + v2}$ km/jam. Waktu bertemu $= \\frac{{{num(jarak)}}}{{{v1 + v2}}} = {frac(wkt, True)[1:-1]}$ jam. Jadi pukul {jam0:02d}.00 ditambah {frac(wkt, True)} jam, yaitu pukul **{jamstr(temu)}**.', 2))
        elif t == 'kerja':
            a, b = rng.choice([(6, 12), (10, 15), (12, 24), (8, 24), (20, 30), (15, 10), (6, 3)])
            hasil = F(a * b, a + b)
            if hasil.denominator != 1: continue
            tambah(f'{nm[0]} dapat menyelesaikan sebuah pekerjaan dalam {a} hari, sedangkan {nm[1]} dalam {b} hari. Jika bekerja bersama, pekerjaan itu selesai dalam ...', hasil,
                   [F(a + b, 2), abs(a - b) or 1, min(a, b) - 1, hasil + 2], f'Dalam sehari, {nm[0]} mengerjakan $\\frac{{1}}{{{a}}}$ dan {nm[1]} $\\frac{{1}}{{{b}}}$ bagian. Bersama: $\\frac{{1}}{{{a}}} + \\frac{{1}}{{{b}}} = {frac(F(1, a) + F(1, b))[1:-1]}$ bagian per hari, jadi selesai dalam ${num(hasil)}$ hari.\n\n**Rumus cepat:** $\\frac{{a \\times b}}{{a + b}} = \\frac{{{a * b}}}{{{a + b}}} = {num(hasil)}$.', 2, ' hari')
        elif t == 'umur':
            p, q = rng.choice([(2, 3), (3, 5), (1, 3), (4, 7), (3, 4)])
            k = rng.randint(3, 8); x = rng.randint(2, 6)
            ua, ub = p * k, q * k
            jumlah = ua + ub + 2 * x
            tambah(f'Perbandingan umur {nm[0]} dan {nm[1]} saat ini {p} : {q}. Jumlah umur mereka {x} tahun lagi adalah {jumlah} tahun. Umur {nm[1]} saat ini adalah ...', F(ub),
                   [F(ua), F(ub + x), F(jumlah * q, p + q), F(ub - x)], f'Misalkan umur sekarang ${p}k$ dan ${q}k$. Dalam {x} tahun, jumlahnya ${p}k + {q}k + 2 \\times {x} = {jumlah}$, jadi ${p + q}k = {jumlah - 2 * x}$ dan $k = {k}$. Umur {nm[1]} $= {q} \\times {k} = {ub}$ tahun.\n\n**Jebakan:** {x} tahun lagi berlaku untuk dua orang, jadi tambahannya $2 \\times {x}$.', 3, ' tahun')
        elif t == 'untung':
            beli, p = rng.choice([80000, 120000, 150000, 200000, 250000]), rng.choice([10, 12, 15, 20, 25])
            jual = F(beli) * (100 + p) / 100
            tambah(f'Seorang pedagang membeli barang seharga Rp{num(beli)} dan ingin untung {p}%. Harga jual barang itu adalah ...', jual,
                   [F(beli) * (100 - p) / 100, F(beli) + p * 1000, F(beli) * F(100, 100 - p), jual + 5000], f'Untung {p}% dari harga beli: ${frac(F(p, 100))[1:-1]} \\times {num(beli)} = {num(F(beli) * p / 100)}$. Harga jual $= {num(beli)} + {num(F(beli) * p / 100)} = {num(jual)}$.', 1)
            out[-1]['opsi'] = ['Rp' + o for o in out[-1]['opsi']]
        elif t == 'diskon':
            H, d1, d2 = rng.choice([300000, 400000, 500000, 600000]), rng.choice([20, 25, 30]), rng.choice([10, 20])
            akhir = F(H) * (100 - d1) / 100 * (100 - d2) / 100
            tambah(f'Sebuah jaket berharga Rp{num(H)} didiskon {d1}%, lalu saat kasir mendapat diskon tambahan {d2}% dari harga setelah diskon. Harga yang dibayar adalah ...', akhir,
                   [F(H) * (100 - d1 - d2) / 100, F(H) * (100 - d1) / 100, akhir + 10000, F(H) * d1 * d2 / 10000], f'Setelah diskon {d1}%: ${num(H)} \\times {num(F(100 - d1, 100)).replace(",", "{,}")} = {num(F(H) * (100 - d1) / 100)}$. Setelah diskon {d2}%: ${num(F(H) * (100 - d1) / 100)} \\times {num(F(100 - d2, 100)).replace(",", "{,}")} = {num(akhir)}$.\n\n**Jebakan:** diskon bertingkat tidak boleh dijumlahkan langsung menjadi {d1 + d2}%.', 2)
            out[-1]['opsi'] = ['Rp' + o for o in out[-1]['opsi']]
        elif t == 'rata_baru':
            n0, r0, r1 = rng.randint(20, 35), rng.randint(70, 80), None
            nb = rng.randint(1, 3)
            r1 = r0 + rng.choice([1, 2])
            tot_baru = (n0 + nb) * r1 - n0 * r0
            if tot_baru % nb: continue
            tambah(f'Rata-rata nilai {n0} peserta pelatihan adalah {r0}. Setelah {nb} peserta baru bergabung, rata-ratanya menjadi {r1}. Rata-rata nilai peserta baru adalah ...', F(tot_baru, nb),
                   [F(r1), F(r0 + r1, 1), F(tot_baru), F(tot_baru, nb) - 10], f'Total awal $= {n0} \\times {r0} = {n0 * r0}$. Total akhir $= {n0 + nb} \\times {r1} = {(n0 + nb) * r1}$. Total peserta baru $= {(n0 + nb) * r1} - {n0 * r0} = {tot_baru}$, rata-ratanya ${tot_baru} : {nb} = {tot_baru // nb}$.', 3)
        elif t == 'perbandingan_uang':
            p, q, r = rng.choice([(2, 3, 5), (1, 2, 3), (3, 4, 5), (2, 5, 7)])
            k = rng.choice([25000, 30000, 40000, 50000])
            tot = (p + q + r) * k
            tambah(f'Uang sebesar Rp{num(tot)} dibagikan kepada {nm[0]}, {nm[1]}, dan {nm[2]} dengan perbandingan {p} : {q} : {r}. Bagian {nm[2]} adalah ...', F(r * k),
                   [F(q * k), F(tot, 3), F(r * k) + k, F(p * k)], f'Jumlah perbandingan ${p} + {q} + {r} = {p + q + r}$. Bagian {nm[2]} $= \\frac{{{r}}}{{{p + q + r}}} \\times {num(tot)} = {num(r * k)}$.', 1)
            out[-1]['opsi'] = ['Rp' + o for o in out[-1]['opsi']]
        elif t == 'bunga':
            M, b, bln = rng.choice([2000000, 5000000, 4000000, 6000000]), rng.choice([6, 8, 9, 12]), rng.choice([6, 8, 9, 10])
            bunga = F(M) * b / 100 * bln / 12
            tambah(f'{nm[0]} menabung Rp{num(M)} di bank dengan bunga tunggal {b}% per tahun. Besar bunga setelah {bln} bulan adalah ...', bunga,
                   [F(M) * b / 100, F(M) * b / 100 * bln / 10, bunga + 10000, F(M) * b * bln / 10000], f'Bunga setahun $= {b}\\% \\times {num(M)} = {num(F(M) * b / 100)}$. Untuk {bln} bulan: $\\frac{{{bln}}}{{12}} \\times {num(F(M) * b / 100)} = {num(bunga)}$.', 2)
            out[-1]['opsi'] = ['Rp' + o for o in out[-1]['opsi']]
        elif t == 'skala':
            sk, cm = rng.choice([250000, 500000, 1500000, 2000000]), rng.choice([F(3), F(4), F(5, 2), F(7, 2), F(6)])
            km = sk * cm / 100000
            if F(km).denominator != 1: continue
            tambah(f'Jarak dua kota pada peta berskala 1 : {num(sk)} adalah {num(cm)} cm. Jarak sebenarnya adalah ...', F(km),
                   [F(km) * 10, F(km, 10), F(km) + 5, F(sk) * cm / 1000], f'Jarak sebenarnya $= {num(cm).replace(",", "{,}")} \\times {num(sk)} = {num(sk * cm)}$ cm. Ubah ke km (bagi 100.000): ${num(km)}$ km.', 2, ' km')
        elif t == 'berbalik':
            p1, h1 = rng.choice([(12, 30), (15, 24), (20, 18), (8, 45), (18, 20)])
            p2 = rng.choice([x for x in (6, 9, 10, 24, 30, 36, 40) if (p1 * h1) % x == 0 and x != p1])
            tambah(f'Sebuah pekerjaan dapat diselesaikan {p1} pekerja dalam {h1} hari. Jika dikerjakan {p2} pekerja dengan kemampuan sama, pekerjaan itu selesai dalam ...', F(p1 * h1, p2),
                   [F(p2 * h1, p1), F(h1 + p1 - p2), F(p1 * h1, p2) + 2, F(h1, 2)], f'Ini perbandingan berbalik nilai: makin banyak pekerja, makin sedikit hari. Total kerja $= {p1} \\times {h1} = {p1 * h1}$ hari-orang. Dengan {p2} pekerja: ${p1 * h1} : {p2} = {p1 * h1 // p2}$ hari.', 2, ' hari')
        elif t == 'campuran':
            a, ha, b, hb = rng.choice([(3, 12000, 2, 17000), (4, 10000, 1, 15000), (2, 18000, 3, 13000), (5, 9000, 3, 13000)])
            rata = F(a * ha + b * hb, a + b)
            if rata.denominator != 1: continue
            tambah(f'Pedagang mencampur {a} kg beras seharga Rp{num(ha)}/kg dengan {b} kg beras seharga Rp{num(hb)}/kg. Agar tidak untung dan tidak rugi, harga campuran per kg adalah ...', rata,
                   [F(ha + hb, 2), rata + 500, rata - 500, F(a * ha + b * hb)], f'Total harga $= {a} \\times {num(ha)} + {b} \\times {num(hb)} = {num(a * ha + b * hb)}$. Total berat {a + b} kg. Harga per kg $= {num(a * ha + b * hb)} : {a + b} = {num(rata)}$.', 2)
            out[-1]['opsi'] = ['Rp' + o for o in out[-1]['opsi']]
    return out

# ---------------------------------------------------------------- analitis (brute force)
NAMA5 = ['Agus', 'Bella', 'Citra', 'Doni', 'Evi']

def gen_analitis(n=16, seed=55):
    rng = random.Random(seed)
    out = []
    konteks = [
        ('duduk berjajar dalam satu baris menghadap ke depan, dari kursi 1 (paling kiri) sampai kursi 5 (paling kanan)', 'kursi', 'kiri', 'kanan'),
        ('antre di loket pelayanan, dari urutan 1 (paling depan) sampai urutan 5 (paling belakang)', 'urutan', 'depan', 'belakang'),
        ('tinggal di lima rumah berderet bernomor 1 sampai 5 dari ujung barat ke timur', 'rumah nomor', 'barat', 'timur'),
    ]
    tries = 0
    while len(out) < n and tries < 5000:
        tries += 1
        kt = konteks[len(out) % len(konteks)]
        sol = rng.sample(range(5), 5)  # sol[pos] = orang
        pos = {o: p for p, o in enumerate(sol)}
        def deskr(c):
            t, a, b = c
            if t == 'kiri': return f'{NAMA5[a]} berada lebih ke {kt[2]} daripada {NAMA5[b]} (tidak harus bersebelahan).'
            if t == 'tepat': return f'{NAMA5[a]} tepat bersebelahan dengan {NAMA5[b]}.'
            if t == 'ujung': return f'{NAMA5[a]} berada di salah satu ujung.'
            if t == 'bukan_ujung': return f'{NAMA5[a]} tidak berada di ujung.'
            if t == 'pos': return f'{NAMA5[a]} berada di {kt[1]} {b + 1}.'
            if t == 'jarak2': return f'Di antara {NAMA5[a]} dan {NAMA5[b]} ada tepat satu orang.'
            if t == 'tidak_tepat': return f'{NAMA5[a]} tidak bersebelahan dengan {NAMA5[b]}.'
        def cek(c, ps):
            t, a, b = c
            if t == 'kiri': return ps[a] < ps[b]
            if t == 'tepat': return abs(ps[a] - ps[b]) == 1
            if t == 'ujung': return ps[a] in (0, 4)
            if t == 'bukan_ujung': return ps[a] not in (0, 4)
            if t == 'pos': return ps[a] == b
            if t == 'jarak2': return abs(ps[a] - ps[b]) == 2
            if t == 'tidak_tepat': return abs(ps[a] - ps[b]) > 1
        cand = []
        for a in range(5):
            for b in range(5):
                if a == b: continue
                for t in ('kiri', 'tepat', 'jarak2', 'tidak_tepat'):
                    c = (t, a, b)
                    if cek(c, pos) and (t == 'kiri' or a < b): cand.append(c)
            for t in ('ujung', 'bukan_ujung'):
                if cek((t, a, 0), pos): cand.append((t, a, 0))
        rng.shuffle(cand)
        semua = [dict(zip(p, range(5))) for p in itertools.permutations(range(5))]
        semua = [{o: i for i, o in enumerate(p)} for p in itertools.permutations(range(5))]
        dipakai = []
        sisa = semua
        for c in cand:
            baru = [ps for ps in sisa if cek(c, ps)]
            if len(baru) < len(sisa):
                dipakai.append(c); sisa = baru
            if len(sisa) == 1 or len(dipakai) >= 7:
                break
        if len(dipakai) < 3 or len(sisa) != 1:
            continue
        # cari pertanyaan yang jawabannya tunggal di semua kemungkinan tersisa
        tanya = []
        for p in range(5):
            org = {min(ps, key=lambda o: abs(ps[o] - p)) if False else [o for o in ps if ps[o] == p][0] for ps in sisa}
            if len(org) == 1: tanya.append(('siapa', p, org.pop()))
        for o in range(5):
            pp = {ps[o] for ps in sisa}
            if len(pp) == 1: tanya.append(('dimana', o, pp.pop()))
        if not tanya:
            continue
        q = rng.choice(tanya)
        if any(c[0] == 'pos' for c in dipakai) and q[0] == 'dimana' and ('pos', q[1], q[2]) in dipakai:
            continue
        kode = f'tiu-analitis-g{len(out) + 1:03d}'
        teks = f'Lima orang, yaitu {", ".join(NAMA5[:4])}, dan {NAMA5[4]}, {kt[0]}. Diketahui:\n' + '\n'.join('- ' + deskr(c) for c in dipakai) + '\n'
        if q[0] == 'siapa':
            teks += f'Siapakah yang berada di {kt[1]} {q[1] + 1}?'
            opsi = list(NAMA5); kunci = 'ABCDE'[q[2]]
        else:
            teks += f'{NAMA5[q[1]]} berada di {kt[1]} ...'
            opsi = [f'{kt[1].capitalize()} {i + 1}' for i in range(5)]; kunci = 'ABCDE'[q[2]]
        ps = sisa[0]
        urut = [[o for o in ps if ps[o] == i][0] for i in range(5)]
        susun = ' | '.join(f'{i + 1}: {NAMA5[o]}' for i, o in enumerate(urut))
        bahas = ('Mulai dari petunjuk yang paling mengikat (ujung, tepat bersebelahan, atau berjarak satu), lalu uji petunjuk lainnya. '
                 f'Hanya ada satu susunan yang memenuhi semua petunjuk:\n\n**{susun}**\n\nCek tiap petunjuk:\n'
                 + '\n'.join('- ' + deskr(c).replace(' (tidak harus bersebelahan)', '').rstrip('.') + ' (' + ', '.join(f'{NAMA5[x]} di {ps[x] + 1}' for x in ([c[1], c[2]] if c[0] not in ('ujung', 'bukan_ujung') else [c[1]])) + ') ✓' for c in dipakai)
                 + f'\n\nJadi jawabannya **{opsi["ABCDE".index(kunci)]}**.\n\n**Trik:** gambar lima kotak di kertas buram dan isi bertahap. Jangan menyimpan semuanya di kepala.')
        out.append({'kode': kode, 'bab': 'tiu-analitis', 'tingkat': 3, 'teks': teks.replace('\n- ', '\n• '), 'opsi': opsi, 'kunci': kunci, 'bahas': bahas, 'acak': False})
    return out

# ---------------------------------------------------------------- figural (SVG)
INK = '#0f172a'
BENTUK = {
    # titik-titik poligon dalam kotak -40..40, sengaja tidak simetris agar rotasi/cermin terlihat
    'L': [(-30, -35), (-10, -35), (-10, 15), (30, 15), (30, 35), (-30, 35)],
    'panah': [(-35, -10), (5, -10), (5, -30), (38, 0), (5, 30), (5, 10), (-35, 10)],
    'bendera': [(-25, -38), (-15, -38), (-15, -30), (30, -18), (-15, -4), (-15, 38), (-25, 38)],
    'trapesium': [(-35, 30), (-20, -30), (10, -30), (35, 30)],
    'T': [(-35, -35), (35, -35), (35, -18), (8, -18), (8, 35), (-8, 35), (-8, -18), (-35, -18)],
    'segitiga': [(-35, 32), (35, 32), (-35, -32)],
    'zig': [(-35, -35), (0, -35), (0, 0), (35, 0), (35, 35), (10, 35), (10, 15), (-20, 15), (-20, -15), (-35, -15)],
}
TITIK = {'L': (-20, 25), 'panah': (-25, 0), 'bendera': (5, -18), 'trapesium': (-15, 15), 'T': (0, -27), 'segitiga': (-20, 18), 'zig': (22, 22)}

def transform(pts, rot, cermin):
    r = math.radians(rot)
    out = []
    for x, y in pts:
        if cermin: x = -x
        out.append((round(x * math.cos(r) - y * math.sin(r), 1), round(x * math.sin(r) + y * math.cos(r), 1)))
    return out

def fig_key(f):
    pts = transform(BENTUK[f['b']], f['rot'], f['cermin'])
    dot = transform([TITIK[f['b']]], f['rot'], f['cermin'])[0] if f.get('dot') else None
    return (tuple(sorted(pts)), f['isi'], dot, f.get('n', 0))

def fig_svg(f, size=120):
    pts = transform(BENTUK[f['b']], f['rot'], f['cermin'])
    poly = ' '.join(f'{x + 60:.1f},{y + 60:.1f}' for x, y in pts)
    fill = INK if f['isi'] else '#fff'
    s = f'<polygon points="{poly}" fill="{fill}" stroke="{INK}" stroke-width="3" stroke-linejoin="round"/>'
    if f.get('dot'):
        dx, dy = transform([TITIK[f['b']]], f['rot'], f['cermin'])[0]
        s += f'<circle cx="{dx + 60:.1f}" cy="{dy + 60:.1f}" r="5.5" fill="{"#fff" if f["isi"] else "#e11d48"}"/>'
    for j in range(f.get('n', 0)):
        s += f'<circle cx="{14 + j * 13}" cy="113" r="4" fill="#e11d48"/>'
    return s

def svg_doc(inner, w, h):
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}"><rect width="{w}" height="{h}" fill="#fff"/>{inner}</svg>'

def kotak(x, y, inner, lab=None):
    s = f'<g transform="translate({x} {y})"><rect x="1.5" y="1.5" width="117" height="117" rx="10" fill="#fff" stroke="#cbd5e1" stroke-width="2"/>{inner}</g>'
    if lab:
        s += f'<text x="{x + 60}" y="{y + 140}" text-anchor="middle" font-family="sans-serif" font-size="15" font-weight="700" fill="#475569">{lab}</text>'
    return s

def tanya_box(x, y):
    return f'<g transform="translate({x} {y})"><rect x="1.5" y="1.5" width="117" height="117" rx="10" fill="#fff1f2" stroke="#fb7185" stroke-width="2" stroke-dasharray="6 5"/><text x="60" y="76" text-anchor="middle" font-family="sans-serif" font-size="46" font-weight="800" fill="#e11d48">?</text></g>'

def panah_svg(x, y):
    return f'<path d="M{x} {y} h26 m-8 -7 l8 7 l-8 7" stroke="#64748b" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>'

def tulis(direktori, nama, isi):
    os.makedirs(direktori, exist_ok=True)
    with open(os.path.join(direktori, nama), 'w', encoding='utf-8') as fh:
        fh.write(isi)

ATURAN = {
    'rot90': ('diputar 90° searah jarum jam', lambda f: {**f, 'rot': (f['rot'] + 90) % 360}),
    'rot180': ('diputar 180°', lambda f: {**f, 'rot': (f['rot'] + 180) % 360}),
    'rot270': ('diputar 90° berlawanan arah jarum jam', lambda f: {**f, 'rot': (f['rot'] + 270) % 360}),
    'cermin': ('dicerminkan (dibalik kiri-kanan)', lambda f: {**f, 'cermin': not f['cermin'], 'rot': (-f['rot']) % 360}),
    'isi': ('warnanya dibalik (kosong menjadi hitam atau sebaliknya)', lambda f: {**f, 'isi': not f['isi']}),
    'rot90isi': ('diputar 90° searah jarum jam sekaligus warnanya dibalik', lambda f: {**f, 'rot': (f['rot'] + 90) % 360, 'isi': not f['isi']}),
    'tambah': ('jumlah titik merah di bawahnya bertambah satu', lambda f: {**f, 'n': f.get('n', 0) + 1}),
}

def gen_figural(img_dir, seed=66, n_each=15):
    rng = random.Random(seed)
    out = []
    nama_b = list(BENTUK)
    # ---- analogi gambar
    i = 0
    while sum(1 for s in out if s['bab'] == 'tiu-analogi-gambar') < n_each:
        i += 1
        aturan = rng.choice(list(ATURAN))
        b1, b2 = rng.sample(nama_b, 2)
        A = {'b': b1, 'rot': rng.choice([0, 90, 180, 270]), 'cermin': False, 'isi': rng.random() < .4, 'dot': True, 'n': rng.choice([0, 1, 2])}
        C = {'b': b2, 'rot': rng.choice([0, 90, 180, 270]), 'cermin': rng.random() < .3, 'isi': rng.random() < .4, 'dot': True, 'n': rng.choice([0, 1, 2])}
        fn = ATURAN[aturan][1]
        B, D = fn(A), fn(C)
        if fig_key(A) == fig_key(B):
            continue
        # tolak bila aturan lain juga cocok untuk A->B tapi memberi jawaban berbeda (soal ambigu)
        if any(fig_key(ATURAN[a2][1](A)) == fig_key(B) and fig_key(ATURAN[a2][1](C)) != fig_key(D) for a2 in ATURAN if a2 != aturan):
            continue
        dist = [ATURAN[a][1](C) for a in ATURAN if a != aturan] + [C, fn(fn(C))]
        opts = [D]
        for d in dist:
            if all(fig_key(d) != fig_key(o) for o in opts):
                opts.append(d)
            if len(opts) == 5: break
        if len(opts) < 5: continue
        rng.shuffle(opts)
        kunci = 'ABCDE'[[fig_key(o) for o in opts].index(fig_key(D))]
        kode = f'tiu-analogi-gambar-g{len(out) + 1:03d}'
        stem = kotak(10, 10, fig_svg(A)) + panah_svg(140, 70) + kotak(176, 10, fig_svg(B)) + '<text x="318" y="82" font-family="sans-serif" font-size="30" font-weight="800" fill="#64748b">::</text>' + kotak(348, 10, fig_svg(C)) + panah_svg(478, 70) + tanya_box(514, 10)
        tulis(img_dir, f'{kode}-q.svg', svg_doc(stem, 644, 140))
        for j, o in enumerate(opts):
            tulis(img_dir, f'{kode}-{"abcde"[j]}.svg', svg_doc(kotak(0, 0, fig_svg(o)), 120, 120))
        out.append({'kode': kode, 'bab': 'tiu-analogi-gambar', 'tingkat': 2, 'teks': f'Perhatikan hubungan dua gambar pertama. Gambar mana yang tepat menggantikan tanda tanya agar hubungannya sama?\n[img:fig/{kode}-q.svg]',
                    'opsi': [f'[img:fig/{kode}-{c}.svg]' for c in 'abcde'], 'kunci': kunci,
                    'bahas': f'Dari gambar pertama ke gambar kedua, bangunnya **{ATURAN[aturan][0]}**. Terapkan aturan yang sama pada gambar ketiga, maka hasilnya gambar **{kunci}**.\n\n**Trik:** perhatikan satu ciri kecil yang tidak simetris (misalnya titik merah di dalam bangun) untuk melacak arah putaran atau pencerminan.', 'acak': False})
    # ---- ketidaksamaan gambar
    while sum(1 for s in out if s['bab'] == 'tiu-ketidaksamaan-gambar') < n_each:
        b = rng.choice(nama_b)
        isi = rng.random() < .5
        jenis = rng.choice(['cermin', 'cermin', 'titik'])
        rots = rng.sample([0, 90, 180, 270, 45, 135], 5)
        if jenis == 'cermin':
            figs = [{'b': b, 'rot': r, 'cermin': False, 'isi': isi, 'dot': True} for r in rots]
            beda = rng.randrange(5)
            figs[beda] = {**figs[beda], 'cermin': True}
            alasan = 'Empat gambar adalah bangun yang sama yang hanya diputar. Satu gambar adalah **bayangan cermin** (dibalik), sehingga tidak bisa diperoleh hanya dengan memutar.'
        else:
            figs = [{'b': b, 'rot': r, 'cermin': False, 'isi': isi, 'dot': True} for r in rots]
            beda = rng.randrange(5)
            figs[beda] = {**figs[beda], 'dot': False, 'n': 1}
            alasan = 'Empat gambar punya titik di dalam bangun pada posisi yang sama relatif terhadap bentuknya. Satu gambar **tidak punya titik di dalam** (titiknya pindah ke luar).'
        keys = [fig_key(f) for f in figs]
        if len(set(keys)) < 5:
            continue
        # pastikan cermin tidak sama dengan rotasi mana pun
        if jenis == 'cermin':
            m = figs[beda]
            if any(fig_key({**m, 'cermin': False, 'rot': r}) == fig_key(m) for r in range(0, 360, 45)):
                continue
        kode = f'tiu-ketidaksamaan-gambar-g{len(out) + 1:03d}'
        for j, o in enumerate(figs):
            tulis(img_dir, f'{kode}-{"abcde"[j]}.svg', svg_doc(kotak(0, 0, fig_svg(o)), 120, 120))
        out.append({'kode': kode, 'bab': 'tiu-ketidaksamaan-gambar', 'tingkat': 2, 'teks': 'Empat dari lima gambar berikut memiliki kesamaan. Manakah gambar yang berbeda?',
                    'opsi': [f'[img:fig/{kode}-{c}.svg]' for c in 'abcde'], 'kunci': 'ABCDE'[beda],
                    'bahas': alasan + f' Jawabannya gambar **{"ABCDE"[beda]}**.\n\n**Trik:** putar gambar dalam bayanganmu. Kalau perlu memutar dan membalik untuk mencocokkan, berarti itu gambar yang berbeda.', 'acak': False})
    # ---- serial gambar
    while sum(1 for s in out if s['bab'] == 'tiu-serial-gambar') < n_each:
        b = rng.choice(nama_b)
        langkah = rng.choice([45, 90, -90, 90])
        isi_ganti = rng.random() < .5
        tambah_n = rng.random() < .35
        base = {'b': b, 'rot': rng.choice([0, 90, 180, 270]), 'cermin': False, 'isi': rng.random() < .5, 'dot': True, 'n': 0}
        seri = []
        for j in range(5):
            f = {**base, 'rot': (base['rot'] + langkah * j) % 360}
            if isi_ganti: f['isi'] = base['isi'] if j % 2 == 0 else not base['isi']
            if tambah_n: f['n'] = j % 5
            seri.append(f)
        jawab = seri[4]
        dist = [{**jawab, 'rot': (jawab['rot'] + 45) % 360}, {**jawab, 'rot': (jawab['rot'] - langkah) % 360}, {**jawab, 'isi': not jawab['isi']}, {**jawab, 'cermin': True}, {**jawab, 'rot': (jawab['rot'] + 180) % 360}]
        if tambah_n: dist.append({**jawab, 'n': jawab['n'] + 1})
        opts = [jawab]
        for d in dist:
            if all(fig_key(d) != fig_key(o) for o in opts): opts.append(d)
            if len(opts) == 5: break
        if len(opts) < 5: continue
        rng.shuffle(opts)
        kunci = 'ABCDE'[[fig_key(o) for o in opts].index(fig_key(jawab))]
        kode = f'tiu-serial-gambar-g{len(out) + 1:03d}'
        stem = ''.join(kotak(10 + j * 130, 10, fig_svg(seri[j])) for j in range(4)) + tanya_box(10 + 4 * 130, 10)
        tulis(img_dir, f'{kode}-q.svg', svg_doc(stem, 660, 140))
        for j, o in enumerate(opts):
            tulis(img_dir, f'{kode}-{"abcde"[j]}.svg', svg_doc(kotak(0, 0, fig_svg(o)), 120, 120))
        aturan = [f'bangun berputar {abs(langkah)}° {"searah" if langkah > 0 else "berlawanan arah"} jarum jam setiap langkah']
        if isi_ganti: aturan.append('warnanya berganti hitam dan putih bergantian')
        if tambah_n: aturan.append('jumlah titik merah di bawahnya bertambah satu')
        out.append({'kode': kode, 'bab': 'tiu-serial-gambar', 'tingkat': 2 if not (isi_ganti and tambah_n) else 3, 'teks': f'Gambar mana yang tepat melanjutkan rangkaian berikut?\n[img:fig/{kode}-q.svg]',
                    'opsi': [f'[img:fig/{kode}-{c}.svg]' for c in 'abcde'], 'kunci': kunci,
                    'bahas': 'Polanya: ' + '; '.join(aturan) + f'. Gambar kelima mengikuti pola itu, yaitu gambar **{kunci}**.\n\n**Trik:** periksa satu ciri dulu (arah putaran), coret opsi yang salah, baru cek ciri berikutnya (warna, jumlah titik).', 'acak': False})
    return out

def semua(img_dir):
    return gen_berhitung() + gen_deret() + gen_perbandingan() + gen_cerita() + gen_analitis() + gen_figural(img_dir)
