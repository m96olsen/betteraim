"""Klipper ut och rätar upp tavlan: 10-ringens ellips blir en cirkel, centrum mitt i bilden.
Utbilden har känd skala (px/mm), så x/y i mm kan ritas rätt ovanpå (docs/beslut.md #2)."""
import cv2, numpy as np, math, json, sys
import detect

SIZE, HALF_MM = 1000, 135.0          # 1000×1000 px täcker ±135 mm (ut till ungefär 7:an)
S = SIZE / (2 * HALF_MM)             # px per mm i utbilden

def mm_to_src(e, x, y, r10_mm=50.0):
    t = math.radians(e['ang'])
    xn, yn = x / r10_mm, -y / r10_mm
    un = xn * math.cos(t) + yn * math.sin(t); vn = -xn * math.sin(t) + yn * math.cos(t)
    u, v = un * e['a'], vn * e['b']
    return e['cx'] + u * math.cos(t) - v * math.sin(t), e['cy'] + u * math.sin(t) + v * math.cos(t)

def rectify(a):
    rings, _, _ = detect.build_rings(detect.find_rings(a))
    e = rings[1]
    # utbildens pixel (u, v) -> mm -> källbildens pixel; affin avbildning bestäms av tre punkter
    dst = np.float32([[0, 0], [SIZE, 0], [0, SIZE]])
    src = np.float32([mm_to_src(e, (u - SIZE / 2) / S, -(v - SIZE / 2) / S) for u, v in dst])
    M = cv2.getAffineTransform(dst, src)
    out = cv2.warpAffine(a, M, (SIZE, SIZE), flags=cv2.INTER_AREA | cv2.WARP_INVERSE_MAP,
                         borderMode=cv2.BORDER_CONSTANT, borderValue=(40, 40, 40))
    return out

if __name__ == '__main__':
    files = ['referens1.jpg'] + [f'testbilder/test{i:02d}.jpg' for i in range(1, 11)]
    for f in files:
        out = rectify(cv2.imread(f))
        name = f.split('/')[-1]
        cv2.imwrite(sys.argv[1] + '/' + name, out, [cv2.IMWRITE_JPEG_QUALITY, 80])
    json.dump({'size': SIZE, 'px_per_mm': S, 'cx': SIZE / 2, 'cy': SIZE / 2},
              open(sys.argv[1] + '/transform.json', 'w'))
