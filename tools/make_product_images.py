# Génère les visuels produits locaux (SVG, 600 x 450) : une illustration propre à chaque produit,
# fond aux couleurs Hanouti (ivoire, émeraude, or) avec un motif zellige discret.
# Usage : python tools/make_product_images.py   (écrit assets/products/p01.svg … p24.svg)
import html, math, os

OUT = os.path.join(os.path.dirname(__file__), '..', 'assets', 'products')
os.makedirs(OUT, exist_ok=True)

# Fond par catégorie : (couleur claire, couleur foncée, couleur du motif)
BG = {1: ('#eef4f2', '#cfe3dc', '#0f6b57'), 2: ('#f5efe4', '#e6d5b3', '#a07d2e'), 3: ('#f7ece8', '#ead0c6', '#9a5b48'),
      4: ('#eef1e8', '#d3dfc6', '#4f6b3e'), 5: ('#f6f0e6', '#ecdcc0', '#8a6a1c'), 6: ('#e9f1f2', '#c8dfe2', '#2f6f73')}


def star(cx, cy, r):
    pts = []
    for i in range(16):
        rr = r if i % 2 == 0 else r * 0.62
        a = math.pi / 8 * i - math.pi / 2
        pts.append(f'{cx + rr * math.cos(a):.1f},{cy + rr * math.sin(a):.1f}')
    return ' '.join(pts)


def frame(cat, name, body):
    c1, c2, ink = BG[cat]
    return f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 450" role="img" aria-label="{html.escape(name)}">
<defs>
<radialGradient id="bg" cx=".5" cy=".42" r=".75"><stop offset="0" stop-color="{c1}"/><stop offset="1" stop-color="{c2}"/></radialGradient>
<pattern id="z" width="90" height="90" patternUnits="userSpaceOnUse"><polygon points="{star(45, 45, 26)}" fill="none" stroke="{ink}" stroke-opacity=".07" stroke-width="1.5"/></pattern>
<filter id="sh" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="10" stdDeviation="10" flood-color="#1c2a26" flood-opacity=".22"/></filter>
<linearGradient id="gloss" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".55"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>
<linearGradient id="metal" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f4f6f7"/><stop offset=".5" stop-color="#c9d0d4"/><stop offset="1" stop-color="#9aa4ab"/></linearGradient>
<linearGradient id="gold" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#e6c77a"/><stop offset="1" stop-color="#b58a2e"/></linearGradient>
<linearGradient id="emer" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1c8a6f"/><stop offset="1" stop-color="#0c3d33"/></linearGradient>
</defs>
<rect width="600" height="450" fill="url(#bg)"/><rect width="600" height="450" fill="url(#z)"/>
<circle cx="300" cy="215" r="165" fill="#fff" fill-opacity=".35"/>
<ellipse cx="300" cy="372" rx="170" ry="16" fill="#1c2a26" fill-opacity=".10"/>
<g filter="url(#sh)">{body}</g>
</svg>'''


P = {}
# ---------------- Informatique ----------------
P[1] = (1, 'Laptop HP 15 pouces', '''
<rect x="170" y="96" width="260" height="176" rx="12" fill="#2b3440"/>
<rect x="182" y="108" width="236" height="150" rx="4" fill="url(#emer)"/>
<path d="M182 108h120l-70 150h-50z" fill="#fff" fill-opacity=".10"/>
<rect x="200" y="128" width="90" height="10" rx="5" fill="#e6c77a"/><rect x="200" y="148" width="140" height="7" rx="3.5" fill="#fff" fill-opacity=".6"/>
<rect x="200" y="162" width="120" height="7" rx="3.5" fill="#fff" fill-opacity=".4"/><rect x="200" y="196" width="60" height="44" rx="6" fill="#fff" fill-opacity=".18"/>
<rect x="270" y="196" width="60" height="44" rx="6" fill="#fff" fill-opacity=".18"/><rect x="340" y="196" width="60" height="44" rx="6" fill="#e6c77a" fill-opacity=".7"/>
<path d="M130 280h340l-22 30H152z" fill="url(#metal)"/><rect x="270" y="280" width="60" height="6" rx="3" fill="#8b959c"/>''')
P[2] = (1, 'Souris sans fil Logitech', '''
<path d="M300 100c-62 0-92 52-92 120v40c0 62 40 100 92 100s92-38 92-100v-40c0-68-30-120-92-120z" fill="#2f3a44"/>
<path d="M300 100c-62 0-92 52-92 120v10h184v-10c0-68-30-120-92-120z" fill="#3c4955"/>
<path d="M300 104v126" stroke="#1c242b" stroke-width="4"/>
<rect x="291" y="140" width="18" height="40" rx="9" fill="#c9a24b"/>
<path d="M232 170c6-40 28-62 56-66" stroke="#fff" stroke-opacity=".35" stroke-width="8" fill="none" stroke-linecap="round"/>
<circle cx="300" cy="320" r="6" fill="#0f6b57"/>''')
P[3] = (1, 'Clavier mécanique RGB', '''
<rect x="120" y="140" width="360" height="160" rx="18" fill="#1f262d"/>
<rect x="128" y="146" width="344" height="146" rx="14" fill="#2a333b"/>''' + ''.join(
    f'<rect x="{142 + c * 33}" y="{160 + r * 32}" width="27" height="26" rx="5" fill="hsl({(c * 24 + r * 40) % 360},75%,{58 if (c + r) % 2 else 64}%)"/>'
    for r in range(4) for c in range(10) if not (r == 3 and 2 < c < 7)) + '''
<rect x="241" y="256" width="126" height="26" rx="5" fill="#e6c77a"/>
<rect x="120" y="140" width="360" height="40" rx="18" fill="url(#gloss)" opacity=".25"/>''')
P[4] = (1, 'Écran 24 pouces Full HD', '''
<rect x="140" y="90" width="320" height="200" rx="12" fill="#232b33"/>
<rect x="152" y="102" width="296" height="168" rx="3" fill="#bfe3dc"/>
<circle cx="380" cy="150" r="24" fill="#e6c77a"/>
<path d="M152 230q60-50 120-10t110-20q40-12 66 4v66H152z" fill="#1c8a6f"/>
<path d="M152 250q80-30 150 0t146-6v26H152z" fill="#0c3d33"/>
<path d="M286 290h28l10 50h-48z" fill="url(#metal)"/><rect x="236" y="336" width="128" height="14" rx="7" fill="#9aa4ab"/>''')
# ---------------- Téléphones ----------------
P[5] = (2, 'Smartphone Galaxy 6.5"', '''
<rect x="228" y="70" width="144" height="290" rx="26" fill="#1e252c"/>
<rect x="237" y="80" width="126" height="270" rx="19" fill="url(#emer)"/>
<rect x="282" y="88" width="36" height="8" rx="4" fill="#1e252c"/>
<text x="300" y="150" text-anchor="middle" font-family="Arial,sans-serif" font-size="34" font-weight="700" fill="#fff">10:24</text>
<text x="300" y="172" text-anchor="middle" font-family="Arial,sans-serif" font-size="11" fill="#e6c77a">SAMEDI 5 DÉCEMBRE</text>''' + ''.join(
    f'<rect x="{252 + c * 26}" y="{250 + r * 30}" width="18" height="18" rx="5" fill="{col}"/>'
    for r, row in enumerate([['#e6c77a', '#fff', '#f08a5d', '#7fd1b9'], ['#fff', '#7fb4f0', '#e6c77a', '#fff']]) for c, col in enumerate(row)) + '''
<path d="M237 100q40-12 60 0v90h-60z" fill="#fff" fill-opacity=".08"/>''')
P[6] = (2, 'Écouteurs Bluetooth', '''
<rect x="210" y="210" width="180" height="120" rx="56" fill="#f7f7f5"/>
<rect x="210" y="210" width="180" height="40" rx="20" fill="#e3e4e2"/>
<path d="M214 250h172" stroke="#c9ccc9" stroke-width="3"/>
<circle cx="300" cy="300" r="5" fill="#0f6b57"/>
<g><ellipse cx="252" cy="160" rx="34" ry="30" fill="#fbfbfa"/><rect x="242" y="160" width="20" height="78" rx="10" fill="#fbfbfa"/><ellipse cx="248" cy="152" rx="14" ry="11" fill="#2f3a44"/></g>
<g><ellipse cx="348" cy="160" rx="34" ry="30" fill="#fbfbfa"/><rect x="338" y="160" width="20" height="78" rx="10" fill="#fbfbfa"/><ellipse cx="352" cy="152" rx="14" ry="11" fill="#2f3a44"/></g>''')
P[7] = (2, 'Montre connectée', '''
<rect x="262" y="60" width="76" height="110" rx="14" fill="#0f6b57"/><rect x="262" y="260" width="76" height="110" rx="14" fill="#0f6b57"/>
<g fill="#0c3d33"><circle cx="300" cy="330" r="5"/><circle cx="300" cy="345" r="5"/></g>
<rect x="224" y="140" width="152" height="152" rx="36" fill="#262e35"/>
<rect x="236" y="152" width="128" height="128" rx="28" fill="#0d1418"/>
<circle cx="300" cy="216" r="44" fill="none" stroke="#2a3a40" stroke-width="10"/>
<path d="M300 172a44 44 0 0 1 41 59" fill="none" stroke="#e6c77a" stroke-width="10" stroke-linecap="round"/>
<path d="M300 186a30 30 0 0 1 26 45" fill="none" stroke="#3fd2a5" stroke-width="8" stroke-linecap="round"/>
<text x="300" y="222" text-anchor="middle" font-family="Arial,sans-serif" font-size="18" font-weight="700" fill="#fff">8 452</text>
<rect x="376" y="196" width="10" height="30" rx="4" fill="#9aa4ab"/>''')
P[8] = (2, 'Chargeur rapide 65W', '''
<path d="M300 300c0 40 40 46 80 40s70 10 70 40" fill="none" stroke="#f2f2f0" stroke-width="12" stroke-linecap="round"/>
<path d="M300 300c0 40 40 46 80 40s70 10 70 40" fill="none" stroke="#d5d7d4" stroke-width="2" stroke-linecap="round"/>
<rect x="290" y="270" width="20" height="40" rx="6" fill="#e9eae7"/>
<rect x="222" y="120" width="156" height="156" rx="30" fill="#fbfbfa"/>
<rect x="222" y="120" width="156" height="60" rx="30" fill="url(#gloss)"/>
<rect x="262" y="88" width="10" height="36" rx="3" fill="url(#metal)"/><rect x="328" y="88" width="10" height="36" rx="3" fill="url(#metal)"/>
<text x="300" y="214" text-anchor="middle" font-family="Arial,sans-serif" font-size="28" font-weight="700" fill="#0f6b57">65W</text>
<path d="M296 226l-10 18h12l-6 16 18-24h-12l8-10z" fill="#c9a24b"/>''')
# ---------------- Vêtements ----------------
P[9] = (3, 'T-shirt en coton', '''
<path d="M236 92l-86 40 30 70 38-16v170h164V186l38 16 30-70-86-40c-8 26-30 40-64 40s-56-14-64-40z" fill="#c8664f"/>
<path d="M236 92c8 26 30 40 64 40s56-14 64-40l-14-6c-6 20-24 32-50 32s-44-12-50-32z" fill="#a9503b"/>
<path d="M218 186v170h164V186" fill="none" stroke="#a9503b" stroke-width="3" stroke-dasharray="6 6"/>
<polygon points="STAR" fill="#e6c77a"/>'''.replace('STAR', star(300, 240, 26)))
P[10] = (3, 'Jean slim bleu', '''
<path d="M226 80h148l12 290h-70l-16-200-16 200h-70z" fill="#3c63a0"/>
<rect x="226" y="80" width="148" height="26" fill="#2f4f82"/>
<g fill="none" stroke="#e6c77a" stroke-width="2.5" stroke-dasharray="5 4">
<path d="M232 108h136"/><path d="M300 106v64"/><path d="M240 120q22 28 46 8"/><path d="M360 120q-22 28-46 8"/><path d="M246 360l8-150"/><path d="M354 360l-8-150"/></g>
<circle cx="300" cy="93" r="6" fill="url(#gold)"/>
<g fill="#2f4f82"><rect x="246" y="76" width="10" height="34" rx="2"/><rect x="344" y="76" width="10" height="34" rx="2"/></g>''')
P[11] = (3, 'Veste en cuir', '''
<path d="M250 80l-70 30-30 250h70l10-140v150h140V220l10 140h70l-30-250-70-30-50 50z" fill="#6b3f2a"/>
<path d="M250 80l50 50 50-50 14 8-34 92-30-40-30 40-34-92z" fill="#4e2c1d"/>
<path d="M300 130v240" stroke="url(#metal)" stroke-width="5"/>
<path d="M300 130v240" stroke="#7b8790" stroke-width="1" stroke-dasharray="3 3"/>
<rect x="236" y="250" width="40" height="6" rx="3" fill="#4e2c1d"/><rect x="324" y="250" width="40" height="6" rx="3" fill="#4e2c1d"/>
<path d="M200 140q-10 100-14 200" stroke="#8a5a40" stroke-width="5" fill="none" opacity=".6"/>''')
P[12] = (3, "Robe d'été fleurie", '''
<path d="M262 80h76l-6 60 26 30-6 20 90 180H158l90-180-6-20 26-30z" fill="#f2d7c9"/>
<path d="M262 80h12l-4 56h60l-4-56h12l-6 60 26 30H242l26-30z" fill="#e7b9a5"/>
<rect x="246" y="170" width="108" height="16" rx="4" fill="#0f6b57"/>''' + ''.join(
    f'<g transform="translate({x} {y})"><circle r="9" fill="{c}"/><circle r="3.5" fill="#e6c77a"/></g>'
    for x, y, c in [(220, 330, '#d9604a'), (270, 300, '#0f6b57'), (330, 320, '#d9604a'), (380, 340, '#0f6b57'), (300, 250, '#d9604a'),
                    (250, 230, '#0f6b57'), (350, 240, '#d9604a'), (200, 355, '#0f6b57'), (300, 350, '#d9604a'), (290, 120, '#d9604a')]))
# ---------------- Chaussures ----------------
P[13] = (4, 'Baskets running', '''
<path d="M120 300v-46q60 4 100-30l40-34q30 30 70 46 76 30 120 40 40 10 30 50z" fill="#f08a3e"/>
<path d="M120 300h360q10 22-20 30H140q-24-6-20-30z" fill="#fbfbfa"/>
<path d="M120 318h360" stroke="#2f3a44" stroke-width="6"/>
<path d="M190 236q50 40 120 30" stroke="#2b5fa8" stroke-width="12" fill="none" stroke-linecap="round"/>
<path d="M252 200l14 26M276 192l14 26M300 196l12 26" stroke="#fff" stroke-width="5" stroke-linecap="round"/>
<path d="M330 236q60 20 140 36" stroke="#fff" stroke-width="4" fill="none" opacity=".6"/>''')
P[14] = (4, 'Sneakers blanches', '''
<path d="M120 300v-52q56 4 96-26l42-32q30 36 74 50 72 22 116 32 40 10 32 28z" fill="#fbfbfa"/>
<path d="M120 300h360q8 20-18 28H140q-24-6-20-28z" fill="#e9e7e1"/>
<path d="M150 262q90 10 170-20" stroke="#0f6b57" stroke-width="10" fill="none" stroke-linecap="round"/>
<path d="M258 196l12 24M280 190l12 26M302 196l12 24" stroke="#c9ccc9" stroke-width="5" stroke-linecap="round"/>
<path d="M410 272l52 10" stroke="#c9a24b" stroke-width="8" stroke-linecap="round"/>
<path d="M128 254q40 2 70-14" stroke="#e3e4e2" stroke-width="5" fill="none"/>''')
P[15] = (4, 'Sandales confort', '''
<path d="M140 300q-6-30 30-36l250-14q50 0 50 30t-50 30l-250 0q-26 0-30-10z" fill="#c69a6b"/>
<path d="M140 300q4 16 30 16h250q40 0 50-24" fill="none" stroke="#8a6a44" stroke-width="10" stroke-linecap="round"/>
<path d="M230 266q30-80 90-4" fill="none" stroke="#0f6b57" stroke-width="22" stroke-linecap="round"/>
<path d="M330 262q24-60 66-2" fill="none" stroke="#0f6b57" stroke-width="18" stroke-linecap="round"/>
<circle cx="275" cy="212" r="8" fill="url(#gold)"/><circle cx="363" cy="222" r="7" fill="url(#gold)"/>''')
P[16] = (4, 'Chaussures de ville', '''
<path d="M130 300v-40q60-6 100-40l30-26q40 34 96 46 70 14 108 30 26 12 16 30z" fill="#1f1d1b"/>
<path d="M130 300h350q6 18-20 24H150q-22-4-20-24z" fill="#4a2d1e"/>
<path d="M230 220q40 30 110 34" stroke="#3a3632" stroke-width="5" fill="none"/>
<path d="M262 206l10 18M280 210l10 18M298 214l8 18" stroke="#c9a24b" stroke-width="3" stroke-linecap="round"/>
<path d="M150 266q50-4 80-26" stroke="#fff" stroke-opacity=".25" stroke-width="7" fill="none" stroke-linecap="round"/>
<path d="M380 262q50 10 86 30" stroke="#fff" stroke-opacity=".18" stroke-width="6" fill="none" stroke-linecap="round"/>''')
# ---------------- Maison ----------------
P[17] = (5, 'Cafetière électrique', '''
<rect x="210" y="80" width="190" height="60" rx="14" fill="#2b3440"/>
<rect x="340" y="140" width="60" height="200" fill="#2b3440"/>
<rect x="200" y="330" width="210" height="26" rx="8" fill="#1f262d"/>
<path d="M220 170h110l-8 150q-2 14-16 14h-62q-14 0-16-14z" fill="#d9eef0" fill-opacity=".8" stroke="#9aa4ab" stroke-width="4"/>
<path d="M226 240h98l-5 80q-1 10-12 10h-64q-11 0-12-10z" fill="#5b3a26"/>
<path d="M330 190q34 0 34 40t-34 40" fill="none" stroke="#2b3440" stroke-width="10"/>
<circle cx="370" cy="110" r="9" fill="#e6c77a"/><rect x="230" y="104" width="60" height="10" rx="5" fill="#3fd2a5"/>
<path d="M260 150q-8-14 0-24M284 150q-8-14 0-24" stroke="#fff" stroke-width="4" fill="none" stroke-linecap="round" opacity=".7"/>''')
P[18] = (5, 'Lampe de bureau LED', '''
<path d="M352 182l120 90-160 10z" fill="#f6e7b4" opacity=".55"/>
<ellipse cx="250" cy="346" rx="80" ry="16" fill="#2b3440"/>
<path d="M250 340l40-120" stroke="#0f6b57" stroke-width="14" stroke-linecap="round"/>
<path d="M290 220l80-80" stroke="#0f6b57" stroke-width="14" stroke-linecap="round"/>
<circle cx="290" cy="220" r="12" fill="url(#gold)"/><circle cx="250" cy="338" r="12" fill="url(#gold)"/>
<path d="M346 114l70 0 20 50-110 0z" fill="#0c3d33" transform="rotate(30 380 140)"/>
<circle cx="372" cy="146" r="10" fill="url(#gold)"/>''')
P[19] = (5, 'Set de casseroles inox', '''
<rect x="170" y="180" width="260" height="150" rx="20" fill="url(#metal)"/>
<rect x="170" y="180" width="260" height="30" rx="10" fill="#e9edef"/>
<path d="M170 210h260" stroke="#9aa4ab" stroke-width="3"/>
<rect x="110" y="214" width="62" height="16" rx="8" fill="#2b3440"/><rect x="428" y="214" width="62" height="16" rx="8" fill="#2b3440"/>
<ellipse cx="300" cy="176" rx="134" ry="22" fill="#d9e0e3" stroke="#9aa4ab" stroke-width="3"/>
<rect x="280" y="140" width="40" height="20" rx="10" fill="#2b3440"/>
<path d="M200 230q-6 50 4 84" stroke="#fff" stroke-width="10" stroke-opacity=".6" fill="none" stroke-linecap="round"/>''')
P[20] = (5, 'Coussin décoratif', '''
<path d="M170 110q130 20 260 0 -20 110 0 220 -130-20-260 0 20-110 0-220z" fill="url(#emer)"/>
<polygon points="STAR1" fill="none" stroke="#e6c77a" stroke-width="5"/>
<polygon points="STAR2" fill="url(#gold)"/>
<path d="M170 110q130 20 260 0" stroke="#e6c77a" stroke-width="3" fill="none"/>
<path d="M170 330q130-20 260 0" stroke="#e6c77a" stroke-width="3" fill="none"/>
<g fill="#e6c77a"><circle cx="170" cy="110" r="7"/><circle cx="430" cy="110" r="7"/><circle cx="170" cy="330" r="7"/><circle cx="430" cy="330" r="7"/></g>'''
    .replace('STAR1', star(300, 220, 74)).replace('STAR2', star(300, 220, 30)))
# ---------------- Sport & Loisirs ----------------
P[21] = (6, 'Tapis de yoga', '''
<path d="M150 300l220-40v60l-220 40z" fill="#7b5aa6"/>
<ellipse cx="380" cy="230" rx="62" ry="62" fill="#8e6cbb"/>
<circle cx="380" cy="230" r="48" fill="none" stroke="#6a4a94" stroke-width="5"/>
<circle cx="380" cy="230" r="32" fill="none" stroke="#6a4a94" stroke-width="5"/>
<circle cx="380" cy="230" r="16" fill="#6a4a94"/>
<path d="M168 302l200-36" stroke="#a88ad1" stroke-width="4"/>
<path d="M340 176q60 -20 90 30" stroke="#e6c77a" stroke-width="8" fill="none" stroke-linecap="round"/>
<path d="M318 230q0 40 20 70" stroke="#e6c77a" stroke-width="8" fill="none" stroke-linecap="round"/>''')
P[22] = (6, 'Haltères réglables 20 kg', '''
<rect x="210" y="206" width="180" height="20" rx="8" fill="url(#metal)"/>
<rect x="150" y="150" width="34" height="132" rx="8" fill="#22292f"/><rect x="186" y="164" width="26" height="104" rx="6" fill="#2f3a44"/>
<rect x="416" y="150" width="34" height="132" rx="8" fill="#22292f"/><rect x="388" y="164" width="26" height="104" rx="6" fill="#2f3a44"/>
<rect x="130" y="196" width="22" height="40" rx="5" fill="url(#metal)"/><rect x="448" y="196" width="22" height="40" rx="5" fill="url(#metal)"/>
<text x="167" y="222" text-anchor="middle" font-family="Arial,sans-serif" font-size="14" font-weight="700" fill="#e6c77a" transform="rotate(-90 167 216)">10 KG</text>
<text x="433" y="222" text-anchor="middle" font-family="Arial,sans-serif" font-size="14" font-weight="700" fill="#e6c77a" transform="rotate(-90 433 216)">10 KG</text>
<g stroke="#9aa4ab" stroke-width="2"><path d="M250 206v20M270 206v20M290 206v20M310 206v20M330 206v20M350 206v20"/></g>''')
P[23] = (6, 'Ballon de football', '''
<circle cx="300" cy="220" r="120" fill="#fbfbfa"/>
<polygon points="300,170 338,198 324,242 276,242 262,198" fill="#1f262d"/>
<g fill="#1f262d">
<path d="M300 100l-22 18 22 20 22-20z"/><path d="M406 172l-24 2 0 34 26 6z"/><path d="M194 172l24 2 0 34-26 6z"/>
<path d="M250 326l12-28 30 8-2 30z"/><path d="M350 326l-12-28-30 8 2 30z"/></g>
<g stroke="#1f262d" stroke-width="3" fill="none"><path d="M300 138v32M338 198l44-24M262 198l-44-24M324 242l14 56M276 242l-14 56"/></g>
<circle cx="300" cy="220" r="120" fill="none" stroke="#c9ccc9" stroke-width="3"/>
<ellipse cx="256" cy="160" rx="44" ry="26" fill="#fff" opacity=".5" transform="rotate(-30 256 160)"/>''')
P[24] = (6, 'Sac à dos de randonnée', '''
<path d="M250 110q0-40 50-40t50 40" fill="none" stroke="#1f4f4c" stroke-width="12"/>
<rect x="200" y="104" width="200" height="250" rx="44" fill="#2f6f73"/>
<rect x="200" y="104" width="200" height="90" rx="44" fill="#3a8388"/>
<path d="M210 190h180" stroke="#1f4f4c" stroke-width="4"/>
<rect x="232" y="236" width="136" height="96" rx="20" fill="#24585b"/>
<path d="M232 262h136" stroke="#e6c77a" stroke-width="5"/>
<rect x="290" y="250" width="20" height="26" rx="4" fill="url(#gold)"/>
<rect x="282" y="170" width="36" height="34" rx="6" fill="url(#gold)"/>
<path d="M202 160q-40 40-30 150M398 160q40 40 30 150" stroke="#1f4f4c" stroke-width="10" fill="none" stroke-linecap="round"/>''')

for i in range(1, 25):
    cat, name, body = P[i]
    with open(os.path.join(OUT, f'p{i:02d}.svg'), 'w', encoding='utf-8') as f:
        f.write(frame(cat, name, body))
print(len(P), 'images générées')
