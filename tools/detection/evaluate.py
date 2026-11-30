import cv2, json, math, subprocess, sys
sys.argv = ['x']
import detect
truth = json.load(open('testbilder/facit.json'))
SPEC = [(10, 50), (10, 100), (9, 180), (8, 260), (7, 340), (6, 420), (5, 500)]
tot_t = tot_f = tot_fp = tot_score_ok = 0
for name, shots in truth.items():
    a = cv2.imread('testbilder/' + name)
    rings, values, src = detect.build_rings(detect.find_rings(a))
    pxmm = (rings[1]['a'] + rings[1]['b']) / 2 / 50; hole_r = 2.8 * pxmm
    holes = detect.detect_holes(a, rings, hole_r)
    used = set(); ok = 0; sc_ok = 0
    for s in shots:
        best = min(range(len(holes)), key=lambda i: math.hypot(holes[i]['x'] - s['x_px'], holes[i]['y'] - s['y_px']), default=None)
        if best is not None and best not in used and math.hypot(holes[best]['x'] - s['x_px'], holes[best]['y'] - s['y_px']) < 15:
            used.add(best); ok += 1
            sc = detect.score(rings, values, holes[best]['x'], holes[best]['y'], hole_r)
            sc_ok += (sc == s['score'])
    fp = len(holes) - len(used)
    if ok < len(shots): print('   missade:', [(s['x_px'], s['y_px'], s['score']) for s in shots if not any(math.hypot(holes[i]['x']-s['x_px'], holes[i]['y']-s['y_px'])<15 for i in used)], 'ringar:', src)
    print(f"{name}: hittade {ok}/{len(shots)}, falska {fp}, rätt poäng {sc_ok}/{ok}, facit {[s['score'] for s in shots]}")
    tot_t += len(shots); tot_f += ok; tot_fp += fp; tot_score_ok += sc_ok
print(f"TOTALT: hittade {tot_f}/{tot_t}, falska {tot_fp}, rätt poäng {tot_score_ok}/{tot_f}")
