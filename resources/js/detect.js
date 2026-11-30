/**
 * Träffdetektering på pistoltavla – körs i telefonen (docs/beslut.md #4).
 * JavaScript-version av tools/detection/detect.py, utan OpenCV.
 *
 *  1. Ringar: tryckta linjer är ljusa och krämgula (Lab b* >= 10) -> ellips per linje.
 *  2. Hål: trasig hålkant är ljus men neutral (b* < 10) mot svart bakgrund -> kompakta blobbar.
 *  3. Poäng: högsta ring som hålkanten når (tangering räknas uppåt). Gränsfall flaggas.
 *
 * detectTarget(rgba, W, H, spec, caliberMm)
 *   rgba: Uint8ClampedArray (RGBA), spec: { rings: [{score, diameter_mm}], inner: mm|null }
 */

const SRGB = new Float32Array(256);
for (let i = 0; i < 256; i++) {
    const c = i / 255;
    SRGB[i] = c <= 0.04045 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
}
const labF = (t) => (t > 0.008856 ? Math.cbrt(t) : 7.787 * t + 16 / 116);

/** Gråskala, L (0–255 som OpenCV) och b* per pixel. */
function channels(rgba, n) {
    const g = new Uint8Array(n), L = new Uint8Array(n), B = new Int8Array(n);
    for (let i = 0, p = 0; i < n; i++, p += 4) {
        const r8 = rgba[p], g8 = rgba[p + 1], b8 = rgba[p + 2];
        g[i] = (0.299 * r8 + 0.587 * g8 + 0.114 * b8) | 0;
        const r = SRGB[r8], gg = SRGB[g8], b = SRGB[b8];
        const Y = 0.2126 * r + 0.7152 * gg + 0.0722 * b;
        const Z = (0.0193 * r + 0.1192 * gg + 0.9505 * b) / 1.08883;
        const fy = labF(Y);
        L[i] = Math.max(0, Math.min(255, Math.round((116 * fy - 16) * 2.55)));
        B[i] = Math.max(-127, Math.min(127, Math.round(200 * (fy - labF(Z)))));
    }
    return { g, L, B };
}

/** Lokal bakgrundston: medelvärde per 8×8-block, sedan median 15×15 block. */
function background(g, W, H) {
    const sw = Math.ceil(W / 8), sh = Math.ceil(H / 8);
    const small = new Float32Array(sw * sh), cnt = new Uint16Array(sw * sh);
    for (let y = 0; y < H; y++) {
        const row = (y >> 3) * sw;
        for (let x = 0; x < W; x++) { const k = row + (x >> 3); small[k] += g[y * W + x]; cnt[k]++; }
    }
    for (let k = 0; k < small.length; k++) small[k] /= cnt[k];
    const med = new Uint8Array(sw * sh), win = new Float32Array(225);
    for (let y = 0; y < sh; y++) {
        for (let x = 0; x < sw; x++) {
            let n = 0;
            for (let dy = -7; dy <= 7; dy++) {
                const yy = Math.min(sh - 1, Math.max(0, y + dy));
                for (let dx = -7; dx <= 7; dx++) {
                    const xx = Math.min(sw - 1, Math.max(0, x + dx));
                    win[n++] = small[yy * sw + xx];
                }
            }
            win.sort();
            med[y * sw + x] = win[112];
        }
    }
    return { at: (x, y) => med[(y >> 3) * sw + (x >> 3)], sw, sh, med };
}

/** 8-sammanhängande komponenter. Returnerar etiketter och antal. */
function label(mask, W, H) {
    const lab = new Int32Array(W * H);
    const parent = [0];
    const find = (a) => { while (parent[a] !== a) { parent[a] = parent[parent[a]]; a = parent[a]; } return a; };
    let next = 1;
    for (let y = 0; y < H; y++) {
        for (let x = 0; x < W; x++) {
            const i = y * W + x;
            if (!mask[i]) continue;
            let best = 0;
            const nb = [];
            if (x > 0 && lab[i - 1]) nb.push(lab[i - 1]);
            if (y > 0) {
                const j = i - W;
                if (lab[j]) nb.push(lab[j]);
                if (x > 0 && lab[j - 1]) nb.push(lab[j - 1]);
                if (x < W - 1 && lab[j + 1]) nb.push(lab[j + 1]);
            }
            if (!nb.length) { parent.push(next); lab[i] = next++; continue; }
            best = find(nb[0]);
            for (let k = 1; k < nb.length; k++) {
                const r = find(nb[k]);
                if (r !== best) { if (r < best) { parent[best] = r; best = r; } else parent[r] = best; }
            }
            lab[i] = best;
        }
    }
    const remap = new Int32Array(next);
    let count = 0;
    for (let a = 1; a < next; a++) { const r = find(a); if (!remap[r]) remap[r] = ++count; remap[a] = remap[r]; }
    for (let i = 0; i < lab.length; i++) if (lab[i]) lab[i] = remap[lab[i]];
    return { lab, count };
}

/** Minsta-kvadrat-anpassning av ellips (Ax²+Bxy+Cy²+Dx+Ey=1) till punkter. */
function fitEllipse(xs, ys) {
    const n = xs.length;
    let mx = 0, my = 0;
    for (let i = 0; i < n; i++) { mx += xs[i]; my += ys[i]; }
    mx /= n; my /= n;
    let s = 0;
    for (let i = 0; i < n; i++) s += (xs[i] - mx) ** 2 + (ys[i] - my) ** 2;
    s = Math.sqrt(s / n) || 1;
    const M = Array.from({ length: 5 }, () => new Float64Array(6));
    for (let i = 0; i < n; i++) {
        const x = (xs[i] - mx) / s, y = (ys[i] - my) / s;
        const v = [x * x, x * y, y * y, x, y];
        for (let r = 0; r < 5; r++) { for (let c = 0; c < 5; c++) M[r][c] += v[r] * v[c]; M[r][5] += v[r]; }
    }
    for (let c = 0; c < 5; c++) {
        let p = c;
        for (let r = c + 1; r < 5; r++) if (Math.abs(M[r][c]) > Math.abs(M[p][c])) p = r;
        [M[c], M[p]] = [M[p], M[c]];
        if (Math.abs(M[c][c]) < 1e-12) return null;
        for (let r = 0; r < 5; r++) {
            if (r === c) continue;
            const f = M[r][c] / M[c][c];
            for (let k = c; k < 6; k++) M[r][k] -= f * M[c][k];
        }
    }
    const [A, Bc, C, D, E] = M.map((row, i) => row[5] / row[i]);
    if (Bc * Bc - 4 * A * C >= 0) return null;
    const det = 4 * A * C - Bc * Bc;
    const x0 = (Bc * E - 2 * C * D) / det, y0 = (Bc * D - 2 * A * E) / det;
    const Fp = A * x0 * x0 + Bc * x0 * y0 + C * y0 * y0 + D * x0 + E * y0 - 1;
    const mean = (A + C) / 2, dif = Math.sqrt(((A - C) / 2) ** 2 + (Bc / 2) ** 2);
    const l1 = mean - dif, l2 = mean + dif;
    if (-Fp / l1 <= 0 || -Fp / l2 <= 0) return null;
    let vx = Bc / 2, vy = l1 - A;
    if (Math.abs(vx) + Math.abs(vy) < 1e-12) { vx = 1; vy = 0; }
    return {
        cx: x0 * s + mx, cy: y0 * s + my,
        a: Math.sqrt(-Fp / l1) * s, b: Math.sqrt(-Fp / l2) * s,
        ang: Math.atan2(vy, vx),
    };
}

/** Normerad radie: 1 på ellipsen. */
export function rho(e, x, y) {
    const c = Math.cos(e.ang), s = Math.sin(e.ang);
    const dx = x - e.cx, dy = y - e.cy;
    const u = dx * c + dy * s, v = -dx * s + dy * c;
    return Math.hypot(u / e.a, v / e.b);
}

const R = (e) => (e.a + e.b) / 2;

function findRings(g, B, W, H) {
    const n = W * H, mask = new Uint8Array(n);
    for (let i = 0; i < n; i++) mask[i] = g[i] > 150 && B[i] >= 10 ? 1 : 0;
    const { lab, count } = label(mask, W, H);
    const minDim = Math.min(W, H);
    const bb = new Int32Array((count + 1) * 4).fill(-1);
    for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
        const l = lab[y * W + x]; if (!l) continue;
        const k = l * 4;
        if (bb[k] < 0) { bb[k] = x; bb[k + 1] = y; bb[k + 2] = x; bb[k + 3] = y; continue; }
        if (x < bb[k]) bb[k] = x; if (x > bb[k + 2]) bb[k + 2] = x;
        if (y > bb[k + 3]) bb[k + 3] = y;
    }
    const keep = new Map();
    for (let l = 1; l <= count; l++) {
        const k = l * 4;
        if (Math.max(bb[k + 2] - bb[k], bb[k + 3] - bb[k + 1]) >= 0.1 * minDim) keep.set(l, { xs: [], ys: [] });
    }
    for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
        const c = keep.get(lab[y * W + x]); if (c) { c.xs.push(x); c.ys.push(y); }
    }
    const cands = [];
    for (const { xs, ys } of keep.values()) {
        if (xs.length < 50) continue;
        const step = Math.max(1, Math.floor(xs.length / 4000));
        const sx = [], sy = [];
        for (let i = 0; i < xs.length; i += step) { sx.push(xs[i]); sy.push(ys[i]); }
        const e = fitEllipse(sx, sy);
        if (!e || Math.min(e.a, e.b) < 0.05 * minDim || Math.max(e.a, e.b) / Math.min(e.a, e.b) > 1.4) continue;
        let err = 0;
        for (let i = 0; i < sx.length; i++) err += Math.abs(rho(e, sx[i], sy[i]) - 1);
        if (err / sx.length > 0.05) continue;
        cands.push(e);
    }
    if (!cands.length) return [];
    cands.sort((p, q) => R(p) - R(q));
    const c0 = cands[0], rings = [];
    for (const e of cands) {
        // koncentrisk: perspektivet flyttar ringarnas centrum några % – en störd anpassning mer
        if (Math.hypot(e.cx - c0.cx, e.cy - c0.cy) > 0.1 * R(e) + 0.005 * minDim) continue;
        if (rings.length && R(e) < 1.12 * R(rings[rings.length - 1])) continue;
        rings.push(e);
    }
    return rings;
}

/** Matcha hittade ellipser mot tavlans mått; saknade ringar räknas fram från närmaste hittade. */
function buildRings(found, specList) {
    if (!found.length) return null;
    // välj tolkning med flest ringar som passar måtten; vid lika: minst sammanlagt fel
    let best = null;
    for (const ref of found) for (const [, dRef] of specList) {
        let hits = 0, err = 0;
        for (const e of found) for (const [, d] of specList) {
            const want = R(ref) * d / dRef, rel = Math.abs(R(e) - want) / want;
            if (rel < 0.06) { hits++; err += rel; }
        }
        if (!best || hits > best.hits || (hits === best.hits && err < best.err)) best = { hits, err, ref, dRef };
    }
    const slots = specList.map(([, d]) => {
        const want = R(best.ref) * d / best.dRef;
        const hit = found.reduce((p, e) => (Math.abs(R(e) - want) < Math.abs(R(p) - want) ? e : p));
        return Math.abs(R(hit) - want) / want < 0.08 ? hit : null;
    });
    const rings = specList.map(([, d], i) => {
        if (slots[i]) return { ...slots[i], found: true };
        let j = -1;
        slots.forEach((s, k) => { if (s && (j < 0 || Math.abs(k - i) < Math.abs(j - i))) j = k; });
        const f = d / specList[j][1];
        return { ...slots[j], a: slots[j].a * f, b: slots[j].b * f, found: false };
    });
    return rings;
}

/* ---------- morfologi på glesa masker ---------- */
function diskOffsets(r) {
    const o = [];
    for (let dy = -r; dy <= r; dy++) for (let dx = -r; dx <= r; dx++) if (dx * dx + dy * dy <= r * r) o.push([dx, dy]);
    return o;
}
function dilate(mask, W, H, off) {
    const out = new Uint8Array(W * H);
    for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
        if (!mask[y * W + x]) continue;
        for (const [dx, dy] of off) {
            const xx = x + dx, yy = y + dy;
            if (xx >= 0 && yy >= 0 && xx < W && yy < H) out[yy * W + xx] = 1;
        }
    }
    return out;
}
function erode(mask, W, H, off) {
    const out = new Uint8Array(W * H);
    for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
        if (!mask[y * W + x]) continue;
        let ok = 1;
        for (const [dx, dy] of off) {
            const xx = x + dx, yy = y + dy;
            if (xx < 0 || yy < 0 || xx >= W || yy >= H || !mask[yy * W + xx]) { ok = 0; break; }
        }
        out[y * W + x] = ok;
    }
    return out;
}
const SQ3 = [[-1, -1], [0, -1], [1, -1], [-1, 0], [0, 0], [1, 0], [-1, 1], [0, 1], [1, 1]];

function detectHoles(ch, bg, W, H, rings, holeR) {
    const { g, L, B } = ch, n = W * H;
    const outer = rings[rings.length - 1];
    let mask = new Uint8Array(n);
    const hist = new Uint32Array(256);
    let printedN = 0;
    for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
        const i = y * W + x;
        if (g[i] > 150 && B[i] >= 10) { hist[L[i]]++; printedN++; }
        if (g[i] > 140 && B[i] < 10 && bg.at(x, y) < 130 && rho(outer, x, y) < 1.05) mask[i] = 1;
    }
    let acc = 0, printedL = 240;
    for (let v = 0; v < 256; v++) { acc += hist[v]; if (acc >= printedN / 2) { printedL = v; break; } }

    mask = dilate(erode(mask, W, H, SQ3), W, H, SQ3);                  // öppning 3×3
    const disk = diskOffsets(Math.max(3, Math.round(holeR / 2)));
    mask = erode(dilate(mask, W, H, disk), W, H, disk);                 // stängning ~ hålstorlek

    const { lab, count } = label(mask, W, H);
    const st = Array.from({ length: count + 1 }, () => ({ n: 0, sx: 0, sy: 0, sl: 0, x0: 1e9, y0: 1e9, x1: -1, y1: -1 }));
    for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
        const l = lab[y * W + x]; if (!l) continue;
        const s = st[l];
        s.n++; s.sx += x; s.sy += y; s.sl += L[y * W + x];
        if (x < s.x0) s.x0 = x; if (x > s.x1) s.x1 = x; if (y < s.y0) s.y0 = y; if (y > s.y1) s.y1 = y;
    }
    const holes = [];
    const win = Math.round(3.8 * holeR);
    const area0 = holeR * holeR;              // skala ytgränser mot hålstorleken (kalibrerat vid r≈16 px)
    for (let l = 1; l <= count; l++) {
        const s = st[l], w = s.x1 - s.x0 + 1, h = s.y1 - s.y0 + 1;
        if (s.n < 0.8 * area0 || s.n > 32 * area0 || Math.max(w, h) > 4 * holeR || Math.min(w, h) < 0.5 * holeR) continue;
        if (Math.max(w, h) / Math.max(1, Math.min(w, h)) > 2.5) continue;
        if (s.n / (w * h) < 0.35) continue;                              // tunn kant (klisterlapp)
        const rel = s.sl / s.n / printedL;
        if (rel > 0.93) continue;                                        // rent tryck
        const cx = s.sx / s.n, cy = s.sy / s.n;
        let lo = 255, hi = 0;                                            // lappkant: bakgrundston skiftar
        for (let yy = Math.max(0, cy - win); yy < Math.min(H, cy + win); yy += 8)
            for (let xx = Math.max(0, cx - win); xx < Math.min(W, cx + win); xx += 8) {
                const v = bg.at(xx | 0, yy | 0); if (v < lo) lo = v; if (v > hi) hi = v;
            }
        if (hi - lo > 25) continue;
        holes.push({ x: cx, y: cy, rel, onOuter: bg.at(cx | 0, cy | 0) < 60 });
    }
    return holes;
}

/** mm (x höger, y upp, från centrum) -> bildpunkt, via 10-ringens ellips. */
function mmToPx(e, r10mm, x, y) {
    const c = Math.cos(e.ang), s = Math.sin(e.ang);
    const xn = x / r10mm, yn = -y / r10mm;
    const un = xn * c + yn * s, vn = -xn * s + yn * c;
    const u = un * e.a, v = vn * e.b;
    return [e.cx + u * c - v * s, e.cy + u * s + v * c];
}
function pxToMm(e, r10mm, x, y) {
    const c = Math.cos(e.ang), s = Math.sin(e.ang);
    const dx = x - e.cx, dy = y - e.cy;
    const un = (dx * c + dy * s) / e.a, vn = (-dx * s + dy * c) / e.b;
    const xn = un * c - vn * s, yn = un * s + vn * c;
    return [xn * r10mm, -yn * r10mm];
}

export function scoreMm(spec, caliberMm, x, y) {
    if (x === null || y === null) return { score: 0, inner: false };
    const edge = Math.hypot(x, y) - caliberMm / 2;
    let score = 0;
    for (const r of [...spec.rings].sort((p, q) => p.diameter_mm - q.diameter_mm)) {
        if (edge <= r.diameter_mm / 2) { score = r.score; break; }
    }
    return { score, inner: spec.inner != null && edge <= spec.inner / 2 };
}

export function detectTarget(rgba, W, H, spec, caliberMm) {
    const sorted = [...spec.rings].sort((p, q) => p.diameter_mm - q.diameter_mm);
    const specList = [];
    if (spec.inner) specList.push([sorted[0].score, spec.inner]);
    for (const r of sorted) specList.push([r.score, r.diameter_mm]);
    const i10 = spec.inner ? 1 : 0;
    const d10 = specList[i10][1];

    const ch = channels(rgba, W * H);
    const found = findRings(ch.g, ch.B, W, H);
    const rings = buildRings(found, specList);
    if (!rings || !rings[i10]) return { ok: false, reason: 'rings' };
    const ring10 = rings[i10];
    const pxPerMm = R(ring10) / (d10 / 2);
    const holeR = (caliberMm / 2) * pxPerMm;

    const bg = background(ch.g, W, H);
    const raw = detectHoles(ch, bg, W, H, rings, holeR);

    // Tryckta siffror på yttertavlan sitter på axlarna, mitt i ringbanden -> inte hål
    const isDigit = (xm, ym) => {
        const r = Math.hypot(xm, ym), ang = Math.atan2(ym, xm) * 180 / Math.PI;
        const offAxis = Math.min(...[0, 90, 180, -180, -90].map((a) => Math.abs(ang - a)));
        // Ringbanden längre ut stämmer dåligt (perspektiv), så hela axeln utanför 9:an räknas
        return offAxis <= 7 && r > specList[Math.min(2, specList.length - 1)][1] / 2;
    };

    const holes = raw.filter((h) => {
        if (!h.onOuter) return true;
        const [xm, ym] = pxToMm(ring10, d10 / 2, h.x, h.y);
        return !isDigit(xm, ym);
    }).map((h) => {
        const [xm, ym] = pxToMm(ring10, d10 / 2, h.x, h.y);
        const sc = scoreMm(spec, caliberMm, xm, ym);
        const edge = Math.hypot(xm, ym) - caliberMm / 2;
        const margin = Math.min(...specList.map(([, d]) => Math.abs(edge - d / 2)));
        return { x_mm: +xm.toFixed(1), y_mm: +ym.toFixed(1), score: sc.score, inner: sc.inner,
            margin_mm: +margin.toFixed(1), check: margin < 1.5, confidence: +(1 - h.rel / 0.93).toFixed(2) };
    }).sort((p, q) => q.y_mm - p.y_mm || p.x_mm - q.x_mm);

    // Uppriktning: utbild SIZE×SIZE täcker ±halfMm runt centrum
    const SIZE = 1000;
    const halfMm = (specList.find(([, d]) => d > d10)?.[1] ?? d10 * 2) * 0.75;
    const S = SIZE / (2 * halfMm);
    const toSrc = (u, v) => mmToPx(ring10, d10 / 2, (u - SIZE / 2) / S, -(v - SIZE / 2) / S);
    const [p0, p1, p2] = [toSrc(0, 0), toSrc(SIZE, 0), toSrc(0, SIZE)];
    // utbild (u,v) -> källbild: src = [a c e; b d f]·[u v 1]
    const dst2src = { a: (p1[0] - p0[0]) / SIZE, b: (p1[1] - p0[1]) / SIZE,
        c: (p2[0] - p0[0]) / SIZE, d: (p2[1] - p0[1]) / SIZE, e: p0[0], f: p0[1] };

    return {
        ok: true, holes, pxPerMm,
        rings: rings.map((r) => ({ cx: r.cx, cy: r.cy, a: r.a, b: r.b, ang: r.ang, found: r.found })),
        rectify: { size: SIZE, px_per_mm: S, cx: SIZE / 2, cy: SIZE / 2, dst2src },
    };
}
