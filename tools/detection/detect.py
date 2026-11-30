"""Prototyp: träffdetektering på pistoltavla (BetterAim).
1) Ringar: tryckta linjer är ljusa och krämgula -> passa ellipser (hanterar snett foto).
2) Hål: ljus, neutral, trasig kant mot svart bakgrund -> kompakta blobbar.
3) Poäng: högsta ring som hålet når (kant som tangerar linjen räknas uppåt).
"""
import cv2, numpy as np, sys, json, math

def printed_and_bg(a):
    g = cv2.cvtColor(a, cv2.COLOR_BGR2GRAY)
    lab = cv2.cvtColor(a, cv2.COLOR_BGR2LAB).astype(np.int16)
    small = cv2.resize(g, None, fx=0.125, fy=0.125)
    bg = cv2.resize(cv2.medianBlur(small, 15), (g.shape[1], g.shape[0]))
    return g, lab[:, :, 0], lab[:, :, 2] - 128, bg

def find_rings(a):
    g, L, B, bg = printed_and_bg(a)
    m = ((g > 150) & (B >= 10)).astype(np.uint8) * 255
    n, lab, st, _ = cv2.connectedComponentsWithStats(m, 8)
    cands = []
    for i in range(1, n):
        x, y, w, h, area = st[i]
        if max(w, h) < 200: continue
        ys, xs = np.where(lab == i)
        if len(xs) < 50: continue
        (cx, cy), (A, Bx), ang = cv2.fitEllipse(np.column_stack([xs, ys]).astype(np.float32))
        if min(A, Bx) < 100 or max(A, Bx) / min(A, Bx) > 1.4: continue
        cands.append(dict(cx=cx, cy=cy, a=A / 2, b=Bx / 2, ang=ang, n=len(xs)))
    if not cands: return []
    # behåll ringar koncentriska kring den minsta (inner-tian)
    cands.sort(key=lambda e: e['a'] + e['b'])
    c0 = cands[0]
    rings = []
    for e in cands:
        r = (e['a'] + e['b']) / 2
        if math.hypot(e['cx'] - c0['cx'], e['cy'] - c0['cy']) > 0.25 * r + 40: continue
        if rings and r < 1.12 * (rings[-1]['a'] + rings[-1]['b']) / 2: continue  # dubblett
        rings.append(e)
    return rings

def rho(e, x, y):
    t = math.radians(e['ang'])
    dx, dy = x - e['cx'], y - e['cy']
    u = dx * math.cos(t) + dy * math.sin(t)
    v = -dx * math.sin(t) + dy * math.cos(t)
    return math.hypot(u / e['a'], v / e['b'])

def detect_holes(a, rings, hole_r_px):
    g, L, B, bg = printed_and_bg(a)
    m = ((g > 140) & (B < 10) & (bg < 130)).astype(np.uint8) * 255
    m = cv2.morphologyEx(m, cv2.MORPH_OPEN, np.ones((3, 3), np.uint8))
    m = cv2.morphologyEx(m, cv2.MORPH_CLOSE, cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (15, 15)))
    n, lab, st, cen = cv2.connectedComponentsWithStats(m, 8)
    printed_L = np.median(L[(g > 150) & (B >= 10)])
    holes = []
    for i in range(1, n):
        x, y, w, h, area = st[i]
        if area < 200 or area > 8000 or max(w, h) > 4 * hole_r_px or min(w, h) < 0.5 * hole_r_px: continue
        if max(w, h) / max(1, min(w, h)) > 2.5: continue
        if area / (w * h) < 0.35: continue  # tunn kant (t.ex. uppvikt klisterlapp), inte ett hål
        comp = lab[y:y + h, x:x + w] == i
        rel = np.mean(L[y:y + h, x:x + w][comp]) / printed_L
        if rel > 0.93: continue  # rent tryck (siffror) är ljusare än en trasig hålkant
        cx, cy = cen[i]
        # kant mellan lapp och tavla (stor skillnad i bakgrundston) -> inte hål
        X0, X1 = max(0, int(cx) - 60), int(cx) + 60; Y0, Y1 = max(0, int(cy) - 60), int(cy) + 60
        win = bg[Y0:Y1, X0:X1]
        if int(win.max()) - int(win.min()) > 25: continue
        # tryckt siffra på lodaxeln (siffrorna sitter rakt ovanför/under centrum)
        if rings and abs(cx - rings[0]['cx']) < 0.5 * rings[0]['a'] and rel > 0.78: continue
        holes.append(dict(x=float(cx), y=float(cy), w=int(w), h=int(h), rel=round(float(rel), 3)))
    return holes

def score(rings, values, x, y, hole_r_px):
    best = None  # None = utanför de ringar som hittats -> skytten får bekräfta
    for e, val in zip(rings, values):
        r = (e['a'] + e['b']) / 2
        if rho(e, x, y) - hole_r_px / r <= 1.0:
            best = val if best is None else max(best, val)
    return best

def to_mm(ring10, r10_mm, x, y):
    e = ring10; t = math.radians(e['ang'])
    dx, dy = x - e['cx'], y - e['cy']
    u = dx * math.cos(t) + dy * math.sin(t); v = -dx * math.sin(t) + dy * math.cos(t)
    un, vn = u / e['a'], v / e['b']
    xn = un * math.cos(t) - vn * math.sin(t); yn = un * math.sin(t) + vn * math.cos(t)
    return round(xn * r10_mm, 1), round(-yn * r10_mm, 1)

if __name__ == '__main__':
    a = cv2.imread(sys.argv[1])
    # Duelltavla (ISSF 25 m snabbpistol) – diametrar i mm, VERIFIERA mot regelverk
    SPEC = [(10, 50), (10, 100), (9, 180), (8, 260), (7, 340), (6, 420), (5, 500)]
    R10_MM, CAL_MM = 50.0, 5.6         # .22 lr
    found = find_rings(a)
    # matcha hittade ellipser mot specen via kvoten mot 10-ringen, extrapolera saknade ringar
    r10 = (found[1]['a'] + found[1]['b']) / 2
    rings, values, src = [], [], []
    for val, d in SPEC:
        want = d / 100 * r10
        hit = min(found, key=lambda e: abs((e['a'] + e['b']) / 2 - want))
        if abs((hit['a'] + hit['b']) / 2 - want) / want < 0.08:
            rings.append(hit); src.append('hittad')
        else:
            base = rings[-1]; f = d / prev_d
            rings.append(dict(base, a=base['a'] * f, b=base['b'] * f)); src.append('beräknad')
        values.append(val); prev_d = d
    px_per_mm = ((rings[1]['a'] + rings[1]['b']) / 2) / R10_MM if len(rings) > 1 else 10
    hole_r = CAL_MM / 2 * px_per_mm
    holes = detect_holes(a, rings, hole_r)
    vis = a.copy()
    for e, v, sr in zip(rings, values, src):
        col = (255, 160, 0) if sr == 'hittad' else (180, 180, 180)
        cv2.ellipse(vis, ((e['cx'], e['cy']), (2 * e['a'], 2 * e['b']), e['ang']), col, 2 if sr == 'hittad' else 1, cv2.LINE_AA)
    out = []
    for k, h in enumerate(sorted(holes, key=lambda h: (h['y'], h['x'])), 1):
        s = score(rings, values, h['x'], h['y'], hole_r)
        inner = rho(rings[0], h['x'], h['y']) - hole_r / ((rings[0]['a'] + rings[0]['b']) / 2) <= 1
        xmm, ymm = to_mm(rings[1], R10_MM, h['x'], h['y'])
        # avstånd mellan hålkant och närmaste ringlinje, i mm (litet = gränsfall)
        margin = min(abs(rho(e, h['x'], h['y']) * (e['a'] + e['b']) / 2 - (e['a'] + e['b']) / 2 - hole_r) for e in rings) / px_per_mm
        close = margin < 1.0
        out.append(dict(nr=k, score=s, inner_ten=bool(inner), x_mm=xmm, y_mm=ymm, margin_mm=round(margin, 1), check=close))
        c = (int(h['x']), int(h['y']))
        cv2.circle(vis, c, int(hole_r), (0, 0, 255), 4)
        lbl = f"{k}: {s if s is not None else '?'}{'*' if inner else ''}{' ?' if close else ''}"
        cv2.putText(vis, lbl, (c[0] + 30, c[1] - 25), cv2.FONT_HERSHEY_SIMPLEX, 1.6, (0, 0, 0), 9)
        cv2.putText(vis, lbl, (c[0] + 30, c[1] - 25), cv2.FONT_HERSHEY_SIMPLEX, 1.6, (0, 255, 255), 3)
    print('ringar:', [(v, round((e['a'] + e['b']) / 2), sr) for e, v, sr in zip(rings, values, src)], 'px/mm %.2f' % px_per_mm)
    print(json.dumps(out, indent=1, ensure_ascii=False))
    print('summa', sum(o['score'] or 0 for o in out))
    cv2.imwrite('resultat.jpg', vis)
