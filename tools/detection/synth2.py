"""Skapar syntetiska testbilder: tar bort de riktiga hålen och klistrar in dem på nya platser."""
import cv2, numpy as np, json, math, random, os
from detect import find_rings, detect_holes, printed_and_bg, rho

random.seed(7); np.random.seed(7)
a = cv2.imread('referens1.jpg')
g, L, B, bg = printed_and_bg(a)
found = find_rings(a)
ring10 = found[1]; cx, cy = found[0]['cx'], found[0]['cy']
r10 = (ring10['a'] + ring10['b']) / 2
pxmm = r10 / 50.0
hole_r = 2.8 * pxmm
holes = detect_holes(a, found, hole_r)
assert len(holes) == 5, holes

R = 26  # urklippsradie runt ett hål (px)
def disk(r, feather=6):
    yy, xx = np.mgrid[-r:r + 1, -r:r + 1]
    d = np.hypot(xx, yy)
    return np.clip((r - d) / feather, 0, 1).astype(np.float32)

# 1) Klipp ut hålen
crops = []
for h in holes:
    x, y = int(round(h['x'])), int(round(h['y']))
    crops.append(a[y - R:y + R + 1, x - R:x + R + 1].astype(np.float32))

# 2) Ta bort hålen: kopiera bakgrund från en punkt längs samma radie (så att ringlinjer fortsätter)
clean = a.copy().astype(np.float32)
alpha = disk(R + 6, 10)[..., None]
for h in holes:
    x, y = h['x'], h['y']
    th = math.atan2(y - cy, x - cx); r = math.hypot(x - cx, y - cy)
    for sgn in (1, -1):
        th2 = th + sgn * 95 / max(r, 1)
        sx, sy = cx + r * math.cos(th2), cy + r * math.sin(th2)
        if min(math.hypot(sx - o['x'], sy - o['y']) for o in holes) > 3 * R: break
    S = R + 6
    xi, yi, sxi, syi = int(round(x)), int(round(y)), int(round(sx)), int(round(sy))
    src = a[syi - S:syi + S + 1, sxi - S:sxi + S + 1].astype(np.float32)
    dst = clean[yi - S:yi + S + 1, xi - S:xi + S + 1]
    clean[yi - S:yi + S + 1, xi - S:xi + S + 1] = alpha * src + (1 - alpha) * dst
clean_u8 = clean.clip(0, 255).astype(np.uint8)


# Lappens yta (ljusare svart, bg ~ 90) – nya hål läggs bara där så att bakgrunden matchar
patch = (bg > 70) & (bg < 120)
patch = cv2.erode(patch.astype(np.uint8), np.ones((61, 61), np.uint8)) > 0

SPEC = [(10, 50), (10, 100), (9, 180), (8, 260), (7, 340)]
def true_score(x, y):
    d_mm = math.hypot(*to_mm_xy(x, y))
    for val, dia in SPEC:
        if d_mm - 2.8 <= dia / 2:
            return val, dia == 50
    return None, False

def to_mm_xy(x, y):
    # samma affina modell som detektorn (10-ringens ellips) – facit följer tavlans geometri
    e = ring10; t = math.radians(e['ang'])
    dx, dy = x - e['cx'], y - e['cy']
    u = dx * math.cos(t) + dy * math.sin(t); v = -dx * math.sin(t) + dy * math.cos(t)
    un, vn = u / e['a'], v / e['b']
    xn = un * math.cos(t) - vn * math.sin(t); yn = un * math.sin(t) + vn * math.cos(t)
    return xn * 50, -yn * 50

def from_mm(xm, ym):
    e = ring10; t = math.radians(e['ang'])
    xn, yn = xm / 50, -ym / 50
    un = xn * math.cos(t) + yn * math.sin(t); vn = -xn * math.sin(t) + yn * math.cos(t)
    u, v = un * e['a'], vn * e['b']
    return e['cx'] + u * math.cos(t) - v * math.sin(t), e['cy'] + u * math.sin(t) + v * math.cos(t)

os.makedirs('testbilder2', exist_ok=True)
truth = {}
paste_a = np.pad(disk(R - 4, 8), 4)[..., None]
for n in range(11, 51):
    img = clean.copy()
    # varierande skytt: medelträffpunkt och spridning slumpas per bild
    mx, my = np.random.normal(0, 22, 2); sd = random.uniform(35, 62)
    shots = []
    tries = 0
    while len(shots) < 5 and tries < 5000:
        tries += 1
        xm, ym = mx + np.random.normal(0, sd), my + np.random.normal(0, sd)
        x, y = from_mm(xm, ym)
        xi, yi = int(round(x)), int(round(y))
        if not (R < xi < a.shape[1] - R and R < yi < a.shape[0] - R) or not patch[yi, xi]: continue
        if any(math.hypot(x - s['px'], y - s['py']) < 2.6 * R for s in shots): continue
        shots.append(dict(px=x, py=y))
    shots_out = []
    for k, s in enumerate(shots):
        crop = crops[random.randrange(5)]
        crop = np.rot90(crop, random.randrange(4)).copy()
        if random.random() < 0.5: crop = crop[:, ::-1].copy()
        xi, yi = int(round(s['px'])), int(round(s['py']))
        reg = img[yi - R:yi + R + 1, xi - R:xi + R + 1]
        img[yi - R:yi + R + 1, xi - R:xi + R + 1] = paste_a * crop + (1 - paste_a) * reg
        xm, ym = to_mm_xy(xi, yi); sc, inner = true_score(xi, yi)
        shots_out.append(dict(x_px=xi, y_px=yi, x_mm=round(xm, 1), y_mm=round(ym, 1), score=sc, inner_ten=inner))
    name = f'test{n:02d}.jpg'
    cv2.imwrite(f'testbilder2/{name}', img.clip(0, 255).astype(np.uint8), [cv2.IMWRITE_JPEG_QUALITY, 88])
    truth[name] = shots_out
json.dump(truth, open('testbilder2/facit.json', 'w'), indent=1, ensure_ascii=False)
import collections
print(sorted(collections.Counter(sum(s['score'] or 0 for s in v) for v in truth.values()).items()))
