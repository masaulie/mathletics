"""Generator ilustrasi SVG untuk Mathletics (PNS, siswa, layar CAT).
Pakai: python3 tools/ilustrasi.py assets/img
Semua figur digambar setengah badan dalam koordinat lokal 260 x 400
(titik tengah x=130, pinggang di y=400), lalu ditempatkan dengan transform."""
import sys, os

OUT = sys.argv[1] if len(sys.argv) > 1 else '.'

SKIN = {'a': ('#f1c6a0', '#dca57d'), 'b': ('#e0a878', '#c58a5c'), 'c': ('#c98d60', '#a8714a'), 'd': ('#a96f47', '#8a5636')}
INK = '#1e1b2e'


def face(skin, cy=134, rx=50, ry=58, smile=True, lashes=False):
    s, sd = SKIN[skin]
    o = []
    o.append(f'<ellipse cx="130" cy="{cy}" rx="{rx}" ry="{ry}" fill="{s}"/>')
    # bayangan rahang halus
    o.append(f'<path d="M{130-rx+6},{cy+12} Q130,{cy+ry+16} {130+rx-6},{cy+12} Q130,{cy+ry-2} {130-rx+6},{cy+12}Z" fill="{sd}" opacity=".35"/>')
    ey = cy + 4
    for ex in (110, 150):
        o.append(f'<ellipse cx="{ex}" cy="{ey}" rx="5.2" ry="6.4" fill="{INK}"/>')
        o.append(f'<circle cx="{ex+1.8}" cy="{ey-2.2}" r="1.7" fill="#fff"/>')
        if lashes:
            o.append(f'<path d="M{ex-6},{ey-5} q-3,-2 -5,-1" stroke="{INK}" stroke-width="2" stroke-linecap="round" fill="none"/>' if ex < 130 else f'<path d="M{ex+6},{ey-5} q3,-2 5,-1" stroke="{INK}" stroke-width="2" stroke-linecap="round" fill="none"/>')
    o.append(f'<path d="M100,{ey-15} q10,-6 20,-1 M140,{ey-16} q10,-5 20,1" stroke="#3b2a20" stroke-width="3.4" stroke-linecap="round" fill="none"/>')
    o.append(f'<path d="M128,{ey+10} q-4,9 3,10" stroke="{sd}" stroke-width="2.6" stroke-linecap="round" fill="none"/>')
    if smile:
        o.append(f'<path d="M113,{ey+26} Q130,{ey+42} 147,{ey+26} Q130,{ey+34} 113,{ey+26}Z" fill="#7a2232"/>')
        o.append(f'<path d="M117,{ey+28} Q130,{ey+33} 143,{ey+28}" stroke="#fff" stroke-width="2.2" fill="none" stroke-linecap="round"/>')
    o.append(f'<circle cx="96" cy="{ey+20}" r="8" fill="#f43f5e" opacity=".16"/><circle cx="164" cy="{ey+20}" r="8" fill="#f43f5e" opacity=".16"/>')
    return ''.join(o)


def ears(skin, cy=138):
    s, sd = SKIN[skin]
    return f'<ellipse cx="80" cy="{cy}" rx="10" ry="13" fill="{sd}"/><ellipse cx="180" cy="{cy}" rx="10" ry="13" fill="{sd}"/>'


def neck(skin):
    s, sd = SKIN[skin]
    return f'<path d="M110,178 L110,236 Q130,248 150,236 L150,178Z" fill="{sd}"/>'


def hair_short(col='#2a1d17'):
    return (f'<path d="M78,140 Q66,66 132,62 Q196,62 184,140 Q182,112 170,98 Q140,112 104,100 Q86,110 78,140Z" fill="{col}"/>'
            f'<path d="M104,100 Q126,86 160,92" stroke="#4a362b" stroke-width="3" fill="none" stroke-linecap="round" opacity=".6"/>')


def hair_long_back(col='#2a1d17'):
    return f'<path d="M72,130 Q66,58 130,56 Q196,58 190,130 L196,250 Q130,270 64,250Z" fill="{col}"/>'


def hair_long_front(col='#2a1d17'):
    return f'<path d="M76,138 Q70,64 130,62 Q192,64 186,138 Q176,98 150,90 Q120,110 84,108 Q78,120 76,138Z" fill="{col}"/>'


def hijab_back(col):
    return f'<path d="M130,56 Q60,56 62,142 Q62,196 92,232 L168,232 Q198,196 198,142 Q200,56 130,56Z" fill="{col}"/>'


def hijab_front(col, shade):
    # kain menjuntai menutupi bahu dan dada
    return (f'<path d="M70,176 Q78,236 130,244 Q182,236 190,176 Q214,226 222,272 Q130,322 38,272 Q46,226 70,176Z" fill="{col}"/>'
            f'<path d="M86,190 Q100,234 130,238 Q160,234 174,190" stroke="{shade}" stroke-width="3" fill="none" opacity=".6"/>'
            f'<path d="M60,250 Q130,290 200,250" stroke="{shade}" stroke-width="2.4" fill="none" opacity=".45"/>')


def hijab_frame(col):
    # lingkar wajah (ciput) agar wajah terbingkai rapi
    return f'<path d="M130,74 Q80,74 80,136 L80,150 Q84,96 130,92 Q176,96 180,150 L180,136 Q180,74 130,74Z" fill="{col}"/>'


def torso(col, shade, ry=400):
    return (f'<path d="M14,{ry} L16,296 Q18,236 78,224 L182,224 Q242,236 244,296 L246,{ry}Z" fill="{col}"/>'
            f'<path d="M40,{ry} L42,300 Q44,268 60,252" stroke="{shade}" stroke-width="3" fill="none" opacity=".45"/>'
            f'<path d="M220,{ry} L218,300 Q216,268 200,252" stroke="{shade}" stroke-width="3" fill="none" opacity=".45"/>')


def pns_shirt(col='#c7ab7a', shade='#9c7f4f', dark='#7e6440', female=False, name=True):
    o = [torso(col, shade)]
    o.append(f'<path d="M108,226 L152,226 L130,262Z" fill="#e9dcc2"/>')  # kaus dalam
    # kerah runcing
    o.append(f'<path d="M110,222 L80,236 L98,282 L130,262Z" fill="{col}" stroke="{shade}" stroke-width="2.5" stroke-linejoin="round"/>')
    o.append(f'<path d="M150,222 L180,236 L162,282 L130,262Z" fill="{col}" stroke="{shade}" stroke-width="2.5" stroke-linejoin="round"/>')
    # lis kancing
    o.append(f'<path d="M130,262 L130,400" stroke="{shade}" stroke-width="2.5"/>')
    for y in (292, 330, 368):
        o.append(f'<circle cx="136" cy="{y}" r="3.6" fill="{dark}"/>')
    # epolet
    o.append(f'<path d="M36,246 L86,232 L90,244 L42,260Z" fill="{dark}"/><circle cx="80" cy="238" r="3" fill="#e8c766"/>')
    o.append(f'<path d="M224,246 L174,232 L170,244 L218,260Z" fill="{dark}"/><circle cx="180" cy="238" r="3" fill="#e8c766"/>')
    # saku
    for x in (52, 160):
        o.append(f'<rect x="{x}" y="304" width="48" height="52" rx="5" fill="{col}" stroke="{shade}" stroke-width="2.4"/>')
        o.append(f'<path d="M{x-2},304 L{x+50},304 L{x+50},318 Q{x+24},326 {x-2},318Z" fill="{col}" stroke="{shade}" stroke-width="2.4" stroke-linejoin="round"/>')
        o.append(f'<circle cx="{x+24}" cy="316" r="2.8" fill="{dark}"/>')
    # papan nama dan pin
    if name:
        o.append('<rect x="160" y="284" width="48" height="13" rx="2.5" fill="#111827"/><rect x="166" y="289" width="36" height="3" rx="1.5" fill="#f8fafc"/>')
    o.append('<circle cx="76" cy="290" r="7" fill="#e8c766" stroke="#b8892f" stroke-width="2"/><circle cx="76" cy="290" r="2.6" fill="#b8892f"/>')
    return ''.join(o)


def student_shirt(bottom, tie=None, collar_col='#ffffff', badge='#e11d48'):
    o = [torso('#fbfdff', '#cbd5e1', ry=372)]
    o.append(f'<path d="M14,372 L246,372 L246,400 L14,400Z" fill="{bottom}"/>')
    o.append('<path d="M108,226 L152,226 L130,258Z" fill="#e2e8f0"/>')
    o.append(f'<path d="M110,222 L84,234 L100,270 L130,256Z" fill="{collar_col}" stroke="#cbd5e1" stroke-width="2.4" stroke-linejoin="round"/>')
    o.append(f'<path d="M150,222 L176,234 L160,270 L130,256Z" fill="{collar_col}" stroke="#cbd5e1" stroke-width="2.4" stroke-linejoin="round"/>')
    o.append('<path d="M130,256 L130,372" stroke="#cbd5e1" stroke-width="2.4"/>')
    if tie:
        o.append(f'<path d="M121,250 L139,250 L134,262 L126,262Z" fill="{tie}"/><path d="M126,262 L134,262 L142,340 L130,354 L118,340Z" fill="{tie}"/>')
    # saku + badge OSIS
    o.append('<rect x="56" y="300" width="44" height="46" rx="5" fill="none" stroke="#cbd5e1" stroke-width="2.4"/>')
    o.append(f'<path d="M66,282 L90,282 L90,296 Q78,304 66,296Z" fill="{badge}"/><circle cx="78" cy="289" r="3.4" fill="#fde68a"/>')
    return ''.join(o)


def hands_folder(skin, col='#be123c', label=True):
    s, sd = SKIN[skin]
    o = ['<g transform="rotate(-6 130 350)">']
    o.append(f'<rect x="70" y="300" width="124" height="96" rx="8" fill="{col}"/>')
    o.append('<rect x="70" y="300" width="124" height="14" rx="6" fill="#000" opacity=".12"/>')
    if label:
        o.append('<rect x="88" y="326" width="70" height="8" rx="4" fill="#fff" opacity=".85"/><rect x="88" y="342" width="48" height="6" rx="3" fill="#fff" opacity=".55"/>')
    o.append(f'<ellipse cx="72" cy="356" rx="15" ry="13" fill="{s}"/><ellipse cx="192" cy="348" rx="15" ry="13" fill="{s}"/>')
    o.append('</g>')
    return ''.join(o)


def person(kind, skin, x, y, s=1.0, flip=False, extra=''):
    """kind: pns_m, pns_f, sd_m, smp_f, sma_f"""
    g = []
    if kind == 'pns_m':
        g += [neck(skin), pns_shirt(), ears(skin), face(skin), hair_short()]
    elif kind == 'pns_f':
        hj, hs = '#5b3a29', '#3f281c'
        g += [hijab_back(hj), pns_shirt(female=True), hijab_front(hj, hs), face(skin, cy=140, rx=46, ry=54, lashes=True), hijab_frame(hj)]
    elif kind == 'sd_m':
        g += [neck(skin), student_shirt('#b91c1c', tie='#b91c1c', badge='#b91c1c'), ears(skin), face(skin), hair_short('#1f1612')]
    elif kind == 'smp_f':
        g += [hair_long_back('#231813'), neck(skin), student_shirt('#1e3a8a', tie='#1e3a8a', badge='#1e3a8a'), face(skin, lashes=True), hair_long_front('#231813')]
    elif kind == 'sma_f':
        hj, hs = '#f8fafc', '#cbd5e1'
        g += [hijab_back(hj), student_shirt('#6b7280', tie='#6b7280', badge='#475569'), hijab_front(hj, hs), face(skin, cy=140, rx=46, ry=54, lashes=True), hijab_frame(hj)]
    elif kind == 'sma_m':
        g += [neck(skin), student_shirt('#6b7280', tie='#6b7280', badge='#475569'), ears(skin), face(skin), hair_short('#1a1310')]
    g.append(extra)
    tf = f'translate({x} {y}) scale({-s if flip else s} {s})' + (' translate(-260 0)' if flip else '')
    return f'<g transform="{tf}">' + ''.join(g) + '</g>'


def monas(x, y, h=300, col='#fff', op=.5, flame='#fbbf24'):
    k = h / 300
    return (f'<g transform="translate({x} {y}) scale({k})" opacity="{op}">'
            f'<rect x="-120" y="-16" width="240" height="16" rx="3" fill="{col}"/>'
            f'<path d="M-90,-16 L-70,-46 L70,-46 L90,-16Z" fill="{col}"/>'
            f'<path d="M-70,-46 Q0,-30 70,-46 L56,-62 Q0,-50 -56,-62Z" fill="{col}"/>'
            f'<path d="M-9,-58 L-5,-262 L5,-262 L9,-58Z" fill="{col}"/>'
            f'<path d="M-10,-262 L10,-262 L7,-270 L-7,-270Z" fill="{col}"/>'
            f'<path d="M0,-300 Q12,-284 6,-272 L-6,-272 Q-12,-284 0,-300Z" fill="{flame}"/>'
            '</g>')


def cloud(x, y, s=1, op=.8):
    return (f'<g transform="translate({x} {y}) scale({s})" opacity="{op}" fill="#fff">'
            '<ellipse cx="0" cy="0" rx="46" ry="18"/><ellipse cx="-22" cy="-10" rx="22" ry="18"/><ellipse cx="14" cy="-16" rx="26" ry="22"/></g>')


def sparkle(x, y, s=1, col='#fde68a'):
    return f'<path transform="translate({x} {y}) scale({s})" d="M0,-12 Q2,-2 12,0 Q2,2 0,12 Q-2,2 -12,0 Q-2,-2 0,-12Z" fill="{col}"/>'


def svg(w, h, body, defs='', title=''):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" role="img" aria-label="{title}">'
            f'<title>{title}</title><defs>{defs}</defs>{body}</svg>')


# ---------- 1. banner CPNS: dua PNS berseragam khaki ----------
def cpns_hero():
    defs = ('<linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fda4af"/><stop offset=".55" stop-color="#fecdd3"/><stop offset="1" stop-color="#fff1f2"/></linearGradient>'
            '<linearGradient id="sun" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fde68a"/><stop offset="1" stop-color="#fbbf24" stop-opacity="0"/></linearGradient>'
            '<clipPath id="arch"><path d="M60,560 L60,250 Q60,40 320,40 Q580,40 580,250 L580,560Z"/></clipPath>')
    b = []
    b.append('<g clip-path="url(#arch)">')
    b.append('<rect width="640" height="560" fill="url(#sky)"/>')
    b.append('<circle cx="320" cy="250" r="150" fill="url(#sun)" opacity=".75"/>')
    b.append(cloud(170, 150, 1.1, .75) + cloud(480, 120, .9, .6) + cloud(520, 230, .7, .5))
    b.append(monas(470, 470, 330, '#fff', .55))
    # cakrawala kota
    b.append('<path d="M60,430 L60,380 L100,380 L100,350 L140,350 L140,395 L170,395 L170,330 L215,330 L215,400 L560,400 L560,360 L580,360 L580,560 L60,560Z" fill="#fff" opacity=".35"/>')
    b.append(person('pns_m', 'c', 300, 168, 1.0))
    b.append(person('pns_f', 'b', 120, 190, 1.0, extra=hands_folder('b')))
    b.append('</g>')
    b.append('<path d="M60,560 L60,250 Q60,40 320,40 Q580,40 580,250 L580,560" fill="none" stroke="#fff" stroke-width="6" opacity=".9"/>')
    b.append(sparkle(600, 120, 1.4) + sparkle(36, 300, 1.1, '#fda4af') + sparkle(560, 70, .8, '#fff'))
    return svg(640, 560, ''.join(b), defs, 'Ilustrasi dua pegawai negeri sipil berseragam khaki di depan Monas')


# ---------- 2. tiga siswa SD, SMP, SMA ----------
def sekolah():
    defs = ('<linearGradient id="bg2" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff1f2"/><stop offset="1" stop-color="#ffe4e6"/></linearGradient>')
    b = ['<rect width="640" height="480" rx="0" fill="url(#bg2)"/>']
    b.append('<circle cx="320" cy="250" r="210" fill="#fecdd3" opacity=".55"/>')
    # papan tulis
    b.append('<rect x="120" y="22" width="400" height="170" rx="16" fill="#14532d"/><rect x="132" y="34" width="376" height="146" rx="10" fill="#166534"/>')
    b.append('<g fill="none" stroke="#ecfdf5" stroke-width="4" stroke-linecap="round" opacity=".85" transform="translate(0 -18)">'
             '<path d="M160,100 l20,0 M170,90 l0,20"/><path d="M200,92 l16,16 M216,92 l-16,16"/>'
             '<path d="M246,104 q14,-24 28,0 q14,24 28,0"/><path d="M330,96 l40,0 M330,108 l40,0"/>'
             '<path d="M396,120 l20,-40 l20,40 z"/><path d="M160,160 q30,-30 60,0 t60,0" opacity=".6"/>'
             '<path d="M330,160 l0,-24 l24,0" /><circle cx="460" cy="150" r="18"/></g>')
    b.append('<text x="470" y="82" font-family="Georgia,serif" font-style="italic" font-weight="700" font-size="34" fill="#ecfdf5" opacity=".85">π</text>')
    b.append(person('smp_f', 'b', 222, 152, .82))
    b.append(person('sd_m', 'a', 46, 202, .7))
    b.append(person('sma_f', 'c', 404, 168, .78))
    b.append(sparkle(70, 90, 1.2, '#fb7185') + sparkle(580, 260, 1, '#fda4af') + sparkle(560, 60, .8, '#fbbf24'))
    return svg(640, 480, ''.join(b), defs, 'Ilustrasi siswa SD, SMP, dan SMA berseragam')


# ---------- 3. layar simulasi CAT ----------
def cat_screen():
    defs = '<linearGradient id="scr" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#f8fafc"/></linearGradient>'
    b = []
    b.append('<ellipse cx="300" cy="392" rx="250" ry="16" fill="#0f172a" opacity=".18"/>')
    # monitor
    b.append('<rect x="70" y="30" width="460" height="290" rx="18" fill="#0f172a"/>')
    b.append('<rect x="84" y="44" width="432" height="262" rx="8" fill="url(#scr)"/>')
    b.append('<path d="M270,320 L330,320 L344,372 L256,372Z" fill="#1e293b"/><rect x="220" y="368" width="160" height="12" rx="6" fill="#334155"/>')
    # bilah atas
    b.append('<rect x="84" y="44" width="432" height="34" rx="8" fill="#be123c"/><rect x="84" y="62" width="432" height="16" fill="#be123c"/>')
    b.append('<rect x="98" y="55" width="80" height="12" rx="6" fill="#fff" opacity=".9"/>')
    b.append('<rect x="420" y="51" width="84" height="20" rx="10" fill="#fff"/><text x="462" y="66" text-anchor="middle" font-family="ui-monospace,Menlo,monospace" font-weight="800" font-size="13" fill="#be123c">87:42</text>')
    # soal
    b.append('<rect x="100" y="92" width="64" height="14" rx="7" fill="#ffe4e6"/>')
    b.append('<rect x="100" y="116" width="270" height="9" rx="4.5" fill="#334155"/><rect x="100" y="132" width="230" height="9" rx="4.5" fill="#334155"/>')
    b.append('<g font-family="ui-monospace,Menlo,monospace" font-weight="800" font-size="15" fill="#0f172a"><text x="100" y="166">3, 7, 15, 31, ...</text></g>')
    for i, (lab, on) in enumerate((('A', 0), ('B', 0), ('C', 1), ('D', 0), ('E', 0))):
        y = 176 + i * 21
        fill = '#fff1f2' if on else '#fff'
        st = '#f43f5e' if on else '#e2e8f0'
        b.append(f'<rect x="100" y="{y}" width="270" height="19" rx="6" fill="{fill}" stroke="{st}" stroke-width="1.6"/>')
        b.append(f'<rect x="104" y="{y+3}" width="13" height="13" rx="4" fill="{"#e11d48" if on else "#f1f5f9"}"/>')
        b.append(f'<text x="110.5" y="{y+13.5}" text-anchor="middle" font-family="sans-serif" font-weight="800" font-size="9" fill="{"#fff" if on else "#64748b"}">{lab}</text>')
        b.append(f'<rect x="126" y="{y+7}" width="{[40,52,46,36,58][i]}" height="5" rx="2.5" fill="#94a3b8"/>')
    # panel nomor
    b.append('<rect x="388" y="92" width="114" height="200" rx="10" fill="#fff" stroke="#e2e8f0" stroke-width="1.6"/>')
    states = 'ddddrdddcd' 'ddrdd00000' '0000000000'
    k = 0
    for r in range(8):
        for c in range(4):
            if k >= 30: break
            st = states[k] if k < len(states) else '0'
            col = {'d': '#e11d48', 'r': '#fbbf24', 'c': '#fff', '0': '#f1f5f9'}[st]
            stroke = ' stroke="#e11d48" stroke-width="2"' if st == 'c' else ''
            b.append(f'<rect x="{398 + c*25}" y="{102 + r*23}" width="19" height="17" rx="4" fill="{col}"{stroke}/>')
            k += 1
    # tombol bawah
    b.append('<rect x="100" y="284" width="80" height="14" rx="7" fill="#f1f5f9"/><rect x="290" y="284" width="80" height="14" rx="7" fill="#e11d48"/><rect x="190" y="284" width="90" height="14" rx="7" fill="#fef3c7"/>')
    # aksesori: cangkir dan tanaman
    b.append('<g transform="translate(500 330)"><rect x="0" y="0" width="44" height="46" rx="8" fill="#fb7185"/><path d="M44,10 q18,0 18,14 q0,14 -18,14" stroke="#fb7185" stroke-width="6" fill="none"/><path d="M12,-14 q6,-8 0,-16 M26,-14 q6,-8 0,-16" stroke="#cbd5e1" stroke-width="3" fill="none" stroke-linecap="round"/></g>')
    b.append('<g transform="translate(40 300)"><path d="M6,40 L42,40 L38,80 L10,80Z" fill="#be123c"/><path d="M24,40 Q4,10 10,-14 Q26,8 24,40Z M24,40 Q40,6 52,0 Q46,30 24,40Z M24,40 Q14,18 -6,14 Q2,36 24,40Z" fill="#15803d"/></g>')
    b.append(sparkle(560, 60, 1.3, '#fbbf24') + sparkle(40, 80, 1, '#fb7185'))
    return svg(600, 410, ''.join(b), '' + defs, 'Ilustrasi layar simulasi ujian CAT dengan penghitung waktu dan panel nomor soal')


# ---------- 4. potret PNS tunggal untuk kartu popup ----------
def pns_kartu():
    defs = '<linearGradient id="bg4" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fde68a"/><stop offset=".6" stop-color="#fecdd3"/><stop offset="1" stop-color="#fda4af"/></linearGradient>'
    b = ['<rect width="480" height="360" fill="url(#bg4)"/>']
    b.append(monas(390, 360, 280, '#fff', .6))
    b.append(cloud(110, 80, .9, .7) + cloud(300, 50, .6, .5))
    b.append(person('pns_m', 'b', 230, 92, .7))
    b.append(person('pns_f', 'c', 60, 110, .72, extra=hands_folder('c', '#9f1239')))
    b.append(sparkle(440, 60, 1.2, '#fff'))
    return svg(480, 360, ''.join(b), defs, 'Ilustrasi pegawai negeri sipil')


os.makedirs(OUT, exist_ok=True)
for name, fn in (('cpns-hero', cpns_hero), ('sekolah', sekolah), ('cpns-cat', cat_screen), ('cpns-kartu', pns_kartu)):
    with open(os.path.join(OUT, name + '.svg'), 'w', encoding='utf-8') as f:
        f.write(fn())
    print('ok', name)
