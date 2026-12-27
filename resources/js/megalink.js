/**
 * Avläsning av ett foto av Megalink-skärmen (elektronisk tavla, t.ex. luftpistol 10 m).
 *
 * Megalink har redan mätt träffarna. Vi läser:
 *  - tabellen till höger (skott 1–10 med decimalvärde) med OCR  -> poängen (facit)
 *  - de gröna/röda markörerna på den ritade tavlan              -> träffarnas riktning
 * Varje markör paras ihop med ett tabellvärde och flyttas längs sin riktning så att
 * positionen stämmer exakt med värdet. Prototyp: tools/detection/megalink/.
 *
 * readMegalink(rgba, W, H, spec, caliberMm, ocr)
 *   ocr(gray: Uint8Array, w, h, psm: '7'|'8'|'13') -> Promise<string>  (tesseract i webbläsaren)
 */

const R7_MM = 29.75;            // spegeln (svart/brun) = 7-ringen, Ø59,5 mm

/* ---------- små bildverktyg på rå pixlar ---------- */

function toHsv(rgba, n) {
    const h = new Uint8Array(n), s = new Uint8Array(n), v = new Uint8Array(n);
    for (let i = 0, p = 0; i < n; i++, p += 4) {
        const r = rgba[p], g = rgba[p + 1], b = rgba[p + 2];
        const mx = Math.max(r, g, b), mn = Math.min(r, g, b), d = mx - mn;
        v[i] = mx;
        s[i] = mx ? Math.round((255 * d) / mx) : 0;
        let hh = 0;
        if (d) {
            if (mx === r) hh = 60 * (((g - b) / d) % 6);
            else if (mx === g) hh = 60 * ((b - r) / d + 2);
            else hh = 60 * ((r - g) / d + 4);
        }
        if (hh < 0) hh += 360;
        h[i] = Math.round(hh / 2);              // 0–179 som OpenCV
    }
    return { h, s, v };
}

function gray(rgba, n) {
    const g = new Uint8Array(n);
    for (let i = 0, p = 0; i < n; i++, p += 4) g[i] = (0.299 * rgba[p] + 0.587 * rgba[p + 1] + 0.114 * rgba[p + 2]) | 0;
    return g;
}

/** Skalar ned en RGBA-bild (medelvärde per ruta). */
function downscale(rgba, W, H, f) {
    const w = Math.max(1, Math.round(W * f)), h = Math.max(1, Math.round(H * f));
    const out = new Uint8ClampedArray(w * h * 4);
    for (let y = 0; y < h; y++) {
        const y0 = Math.floor(y / f), y1 = Math.min(H, Math.floor((y + 1) / f));
        for (let x = 0; x < w; x++) {
            const x0 = Math.floor(x / f), x1 = Math.min(W, Math.floor((x + 1) / f));
            let r = 0, g = 0, b = 0, c = 0;
            for (let yy = y0; yy < Math.max(y1, y0 + 1); yy++) for (let xx = x0; xx < Math.max(x1, x0 + 1); xx++) {
                const p = (yy * W + xx) * 4; r += rgba[p]; g += rgba[p + 1]; b += rgba[p + 2]; c++;
            }
            const q = (y * w + x) * 4;
            out[q] = r / c; out[q + 1] = g / c; out[q + 2] = b / c; out[q + 3] = 255;
        }
    }
    return { rgba: out, w, h };
}

function disk(r) {
    const o = [];
    for (let dy = -r; dy <= r; dy++) for (let dx = -r; dx <= r; dx++) if (dx * dx + dy * dy <= r * r) o.push([dx, dy]);
    return o;
}
function morph(mask, W, H, off, dilateOp) {
    const out = new Uint8Array(W * H);
    for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
        const i = y * W + x;
        if (dilateOp) {
            if (!mask[i]) continue;
            for (const [dx, dy] of off) {
                const xx = x + dx, yy = y + dy;
                if (xx >= 0 && yy >= 0 && xx < W && yy < H) out[yy * W + xx] = 1;
            }
        } else {
            if (!mask[i]) continue;
            let ok = 1;
            for (const [dx, dy] of off) {
                const xx = x + dx, yy = y + dy;
                if (xx < 0 || yy < 0 || xx >= W || yy >= H || !mask[yy * W + xx]) { ok = 0; break; }
            }
            out[i] = ok;
        }
    }
    return out;
}
const open = (m, W, H, r) => morph(morph(m, W, H, disk(r), false), W, H, disk(r), true);
const close = (m, W, H, r) => morph(morph(m, W, H, disk(r), true), W, H, disk(r), false);

function label(mask, W, H) {
    const lab = new Int32Array(W * H), comps = [];
    const stack = [];
    for (let i = 0; i < W * H; i++) {
        if (!mask[i] || lab[i]) continue;
        const id = comps.length + 1;
        const c = { id, n: 0, x0: 1e9, y0: 1e9, x1: -1, y1: -1, pts: [] };
        lab[i] = id; stack.push(i);
        while (stack.length) {
            const j = stack.pop(), x = j % W, y = (j / W) | 0;
            c.n++; c.pts.push(j);
            if (x < c.x0) c.x0 = x; if (x > c.x1) c.x1 = x; if (y < c.y0) c.y0 = y; if (y > c.y1) c.y1 = y;
            for (let dy = -1; dy <= 1; dy++) for (let dx = -1; dx <= 1; dx++) {
                const xx = x + dx, yy = y + dy;
                if (xx < 0 || yy < 0 || xx >= W || yy >= H) continue;
                const k = yy * W + xx;
                if (mask[k] && !lab[k]) { lab[k] = id; stack.push(k); }
            }
        }
        comps.push(c);
    }
    return { lab, comps };
}

/** Konvext hölje (monotone chain). */
function hull(pts) {
    pts = [...pts].sort((a, b) => a[0] - b[0] || a[1] - b[1]);
    const cross = (o, a, b) => (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0]);
    const lo = [], up = [];
    for (const p of pts) { while (lo.length >= 2 && cross(lo[lo.length - 2], lo[lo.length - 1], p) <= 0) lo.pop(); lo.push(p); }
    for (let i = pts.length - 1; i >= 0; i--) { const p = pts[i]; while (up.length >= 2 && cross(up[up.length - 2], up[up.length - 1], p) <= 0) up.pop(); up.push(p); }
    return lo.slice(0, -1).concat(up.slice(0, -1));
}

/** Ellips genom punkter: minsta kvadrat (samma som i detect.js). */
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
        const x = (xs[i] - mx) / s, y = (ys[i] - my) / s, v = [x * x, x * y, y * y, x, y];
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
    const [A, B, C, D, E] = M.map((row, i) => row[5] / row[i]);
    if (B * B - 4 * A * C >= 0) return null;
    const det = 4 * A * C - B * B;
    const x0 = (B * E - 2 * C * D) / det, y0 = (B * D - 2 * A * E) / det;
    const Fp = A * x0 * x0 + B * x0 * y0 + C * y0 * y0 + D * x0 + E * y0 - 1;
    const mean = (A + C) / 2, dif = Math.sqrt(((A - C) / 2) ** 2 + (B / 2) ** 2);
    const l1 = mean - dif, l2 = mean + dif;
    if (-Fp / l1 <= 0 || -Fp / l2 <= 0) return null;
    let vx = B / 2, vy = l1 - A;
    if (Math.abs(vx) + Math.abs(vy) < 1e-12) { vx = 1; vy = 0; }
    return { cx: x0 * s + mx, cy: y0 * s + my, a: Math.sqrt(-Fp / l1) * s, b: Math.sqrt(-Fp / l2) * s, ang: Math.atan2(vy, vx) };
}

/* ---------- 1. spegeln och markörerna (på nedskalad bild) ---------- */

function findDisc(hsv, W, H, f) {
    const n = W * H, m = new Uint8Array(n);
    for (let i = 0; i < n; i++) m[i] = hsv.h[i] >= 10 && hsv.h[i] <= 28 && hsv.s[i] >= 90 && hsv.v[i] >= 90 && hsv.v[i] <= 215 ? 1 : 0;
    const mm = close(open(m, W, H, Math.max(1, Math.round(5 * f))), W, H, Math.max(2, Math.round(20 * f)));
    const { comps } = label(mm, W, H);
    const cand = comps.filter((c) => {
        const w = c.x1 - c.x0 + 1, h = c.y1 - c.y0 + 1;
        if (w < 0.08 * W || w > 0.6 * W || Math.abs(w - h) > 0.25 * Math.max(w, h)) return false;
        const fill = c.n / (w * h);
        return fill > 0.5 && fill < 0.9;
    });
    if (!cand.length) return null;
    const c = cand.reduce((p, q) => (q.n > p.n ? q : p));
    const hp = hull(c.pts.map((j) => [j % W, (j / W) | 0]));
    return fitEllipse(hp.map((p) => p[0]), hp.map((p) => p[1]));
}

function findMarkers(hsv, W, H, toMm, r7px) {
    const n = W * H, m = new Uint8Array(n), red = new Uint8Array(n);
    for (let i = 0; i < n; i++) {
        const h = hsv.h[i], s = hsv.s[i], v = hsv.v[i];
        const g = h >= 28 && h <= 90 && s >= 70 && v >= 90;
        const r = (h <= 9 || h >= 168) && s >= 110 && v >= 90;
        m[i] = g || r ? 1 : 0; red[i] = r ? 1 : 0;
    }
    const { comps } = label(close(m, W, H, 1), W, H);
    const inside = comps.filter((c) => {
        const [xm, ym] = toMm((c.x0 + c.x1) / 2, (c.y0 + c.y1) / 2);
        return Math.hypot(xm, ym) < 80 && c.n >= 6;
    });
    if (!inside.length) return [];
    // en markörs normala storlek (≈ 0,22 spegelradier i diameter); större klumpar är
    // överlappande markörer -> k-means
    const dExp = 0.22 * r7px;
    const singles = inside.filter((c) => Math.max(c.x1 - c.x0, c.y1 - c.y0) + 1 < 1.4 * dExp).map((c) => c.n).sort((a, b) => a - b);
    const areas = singles.length ? singles : inside.map((c) => c.n).sort((a, b) => a - b);
    const single = areas[Math.floor(areas.length / 2)];
    const out = [];
    for (const c of inside) {
        if (c.n < 0.35 * single) continue;
        // antal markörer i klumpen: efter yta, eller efter längd när de överlappar kraftigt
        const longest = Math.max(c.x1 - c.x0, c.y1 - c.y0) + 1;
        const k = Math.max(1, Math.min(4, Math.max(Math.round(c.n / single), Math.round(longest / (0.85 * dExp)))));
        const pts = c.pts.map((j) => [j % W, (j / W) | 0, red[j]]);
        let cent = [];
        // startpunkter längs klumpens längsta riktning
        const sorted = [...pts].sort((a, b) => (a[0] + a[1]) - (b[0] + b[1]));
        for (let q = 0; q < k; q++) cent.push([...sorted[Math.floor(((q + 0.5) / k) * sorted.length)]]);
        for (let it = 0; it < 12 && k > 1; it++) {
            const acc = cent.map(() => [0, 0, 0]);
            for (const p of pts) {
                let bi = 0, bd = 1e18;
                cent.forEach((ce, ci) => { const d = (p[0] - ce[0]) ** 2 + (p[1] - ce[1]) ** 2; if (d < bd) { bd = d; bi = ci; } });
                acc[bi][0] += p[0]; acc[bi][1] += p[1]; acc[bi][2]++;
            }
            cent = acc.map((a, ci) => (a[2] ? [a[0] / a[2], a[1] / a[2]] : cent[ci]));
        }
        const acc = cent.map(() => [0, 0, 0, 0]);
        for (const p of pts) {
            let bi = 0, bd = 1e18;
            cent.forEach((ce, ci) => { const d = (p[0] - ce[0]) ** 2 + (p[1] - ce[1]) ** 2; if (d < bd) { bd = d; bi = ci; } });
            acc[bi][0] += p[0]; acc[bi][1] += p[1]; acc[bi][2]++; acc[bi][3] += p[2];
        }
        for (const [sx, sy, sn, rn] of acc) {
            if (!sn) continue;
            const [xm, ym] = toMm(sx / sn, sy / sn);
            out.push({ x: xm, y: ym, red: rn / sn > 0.4 });
        }
    }
    return out;
}

/* ---------- 2. tabellen (på full upplösning) ---------- */

/** Utsnitt med affin avbildning (bilinjär). dst (u,v) -> src = (x0 + u*sx, y0 + v*sy). */
function crop(g, W, H, x0, y0, sx, sy, w, h) {
    const out = new Uint8Array(w * h);
    for (let v = 0; v < h; v++) for (let u = 0; u < w; u++) {
        const x = x0 + u * sx, y = y0 + v * sy;
        const xi = Math.floor(x), yi = Math.floor(y), fx = x - xi, fy = y - yi;
        if (xi < 0 || yi < 0 || xi + 1 >= W || yi + 1 >= H) { out[v * w + u] = 255; continue; }
        const p = yi * W + xi;
        out[v * w + u] = (g[p] * (1 - fx) + g[p + 1] * fx) * (1 - fy) + (g[p + W] * (1 - fx) + g[p + W + 1] * fx) * fy;
    }
    return out;
}

/** Lokalt medelvärde med summerad tabell. */
function boxMean(g, w, h, r) {
    const I = new Float64Array((w + 1) * (h + 1));
    for (let y = 0; y < h; y++) { let row = 0; for (let x = 0; x < w; x++) { row += g[y * w + x]; I[(y + 1) * (w + 1) + x + 1] = I[y * (w + 1) + x + 1] + row; } }
    const out = new Float32Array(w * h);
    for (let y = 0; y < h; y++) for (let x = 0; x < w; x++) {
        const xa = Math.max(0, x - r), xb = Math.min(w, x + r + 1), ya = Math.max(0, y - r), yb = Math.min(h, y + r + 1);
        out[y * w + x] = (I[yb * (w + 1) + xb] - I[ya * (w + 1) + xb] - I[yb * (w + 1) + xa] + I[ya * (w + 1) + xa]) / ((xb - xa) * (yb - ya));
    }
    return out;
}

/** Rader med stora siffror i en kolumn. */
function valueRows(g, w, h) {
    const m = boxMean(g, w, h, 30), segs = [];
    let s = -1;
    for (let y = 0; y <= h; y++) {
        let on = false;
        if (y < h) { let c = 0; for (let x = 0; x < w; x++) if (g[y * w + x] < m[y * w + x] - 30) c++; on = c / w > 0.04; }
        if (on && s < 0) s = y;
        if (!on && s >= 0) { segs.push([s, y]); s = -1; }
    }
    let big = segs.filter(([a, b]) => b - a > 0.055 * h);
    if (big.length > 5) {
        const hmax = Math.max(...big.map(([a, b]) => b - a));
        const cost = (r) => {
            const c = r.map(([a, b]) => (a + b) / 2), st = c.slice(1).map((v, i) => v - c[i]), hh = r.map(([a, b]) => b - a);
            const sd = (arr) => { const mu = arr.reduce((p, q) => p + q, 0) / arr.length; return [Math.sqrt(arr.reduce((p, q) => p + (q - mu) ** 2, 0) / arr.length), mu]; };
            const [s1, m1] = sd(st), [s2, m2] = sd(hh);
            return s1 / m1 + s2 / m2 - m2 / hmax;
        };
        let best = null, bc = 1e9;
        for (let i = 0; i + 5 <= big.length; i++) { const r = big.slice(i, i + 5), c = cost(r); if (c < bc) { bc = c; best = r; } }
        big = best;
    }
    return big.slice(0, 5);
}

function otsu(g) {
    const hist = new Array(256).fill(0);
    for (const v of g) hist[v]++;
    const n = g.length; let sum = 0; for (let i = 0; i < 256; i++) sum += i * hist[i];
    let sb = 0, wb = 0, best = 0, th = 128;
    for (let t = 0; t < 256; t++) {
        wb += hist[t]; if (!wb) continue;
        const wf = n - wb; if (!wf) break;
        sb += t * hist[t];
        const mb = sb / wb, mf = (sum - sb) / wf, v = wb * wf * (mb - mf) ** 2;
        if (v > best) { best = v; th = t; }
    }
    return th;
}

/** Plockar ut siffrorna i en cell och lägger dem på rad i samma höjd (stort heltal + liten decimal). */
function composeCell(g, w, h) {
    const W2 = w * 2, H2 = h * 2, up = new Uint8Array(W2 * H2);
    for (let y = 0; y < H2; y++) for (let x = 0; x < W2; x++) up[y * W2 + x] = g[(y >> 1) * w + (x >> 1)];
    const th = otsu(up), ink = new Uint8Array(W2 * H2);
    for (let i = 0; i < up.length; i++) ink[i] = up[i] <= th ? 1 : 0;
    const { lab, comps } = label(ink, W2, H2);
    let keep = comps.filter((c) => c.x0 > 2 && c.x1 < W2 - 3 && (c.y1 - c.y0 + 1) > 0.2 * H2 && (c.y1 - c.y0 + 1) < 0.95 * H2 && (c.x1 - c.x0 + 1) < 0.6 * W2);
    if (!keep.length) return null;
    const hmax = Math.max(...keep.map((c) => c.y1 - c.y0 + 1));
    keep = keep.filter((c) => c.y1 - c.y0 + 1 > 0.35 * hmax).sort((a, b) => a.x0 - b.x0);
    const T = 60, GAP = 14, PAD = 30;
    const glyphs = keep.map((c) => {
        const gw = c.x1 - c.x0 + 1, gh = c.y1 - c.y0 + 1, s = T / gh, ow = Math.max(1, Math.round(gw * s));
        const img = new Uint8Array(ow * T).fill(255);
        for (let y = 0; y < T; y++) for (let x = 0; x < ow; x++) {
            const sx = c.x0 + Math.min(gw - 1, Math.floor(x / s)), sy = c.y0 + Math.min(gh - 1, Math.floor(y / s));
            if (lab[sy * W2 + sx] === c.id) img[y * ow + x] = 0;
        }
        return { img, w: ow };
    });
    const OW = PAD * 2 + glyphs.reduce((p, q) => p + q.w + GAP, 0), OH = T + PAD * 2;
    const out = new Uint8Array(OW * OH).fill(255);
    let ox = PAD;
    for (const gl of glyphs) {
        for (let y = 0; y < T; y++) for (let x = 0; x < gl.w; x++) out[(y + PAD) * OW + ox + x] = gl.img[y * gl.w + x];
        ox += gl.w + GAP;
    }
    return { gray: out, w: OW, h: OH };
}

function parseValue(txt) {
    const d = (txt || '').replace(/\D/g, '');
    if (d.startsWith('10') && d.length === 3) return 10 + Number(d[2]) / 10;
    if (d.length === 2) return Number(d[0]) + Number(d[1]) / 10;
    return null;
}

async function readCell(cell, ocr) {
    if (!cell) return null;
    const votes = new Map();
    for (const psm of ['7', '8', '13']) {
        const v = parseValue(await ocr(cell.gray, cell.w, cell.h, psm));
        if (v !== null) votes.set(v, (votes.get(v) || 0) + 1);
        const top = [...votes.entries()].sort((a, b) => b[1] - a[1])[0];
        if (top && top[1] >= 2) return top[0];        // två lägen överens räcker
    }
    return null;
}

async function readTable(g, W, H, disc, ocr) {
    // Spegelns storlek kan bli något fel (bländning, markörer på kanten) och tabellen ligger
    // långt ut i förhållande till den. Prova några skalor och behåll den som läser flest värden.
    let best = [];
    for (const k of [1, 1.08, 0.93, 1.16, 0.86]) {
        const vals = await readTableAt(g, W, H, disc, ocr, k);
        if (vals.filter((v) => v !== null).length > best.filter((v) => v !== null).length) best = vals;
        if (best.filter((v) => v !== null).length >= 9) break;
    }
    return best;
}

async function readTableAt(g, W, H, disc, ocr, k) {
    const r7 = ((disc.a + disc.b) / 2) * k, S = 130 / r7;     // 130 px per spegelradie i utsnittet
    const x0 = 2.75, x1 = 8.4, y0 = -3.8, y1 = 0.15;
    const tw = Math.round((x1 - x0) * 130), th = Math.round((y1 - y0) * 130);
    const t = crop(g, W, H, disc.cx + x0 * r7, disc.cy + y0 * r7, 1 / S, 1 / S, tw, th);
    const vals = [];
    let rows = null;
    for (const [xa, xb] of [[0.07, 0.31], [0.51, 0.75]]) {
        const cx0 = Math.round(xa * tw), cw = Math.round((xb - xa) * tw), cy0 = Math.round(0.15 * th), ch = Math.round(0.82 * th);
        const col = new Uint8Array(cw * ch);
        for (let y = 0; y < ch; y++) for (let x = 0; x < cw; x++) col[y * cw + x] = t[(y + cy0) * tw + x + cx0];
        rows = rows || valueRows(col, cw, ch);           // raderna från vänsterkolumnen gäller båda
        for (let k = 0; k < 5; k++) {
            const r = rows[k];
            if (!r) { vals.push(null); continue; }
            const a = Math.max(0, r[0] - 8), b = Math.min(ch, r[1] + 8);
            const cell = col.slice(a * cw, b * cw);
            vals.push(await readCell(composeCell(cell, cw, b - a), ocr));
        }
    }
    return vals;
}

/* ---------- 3. para ihop och justera ---------- */

const decimalAt = (d) => Math.max(0, Math.min(10.9, Math.floor((11 - d / 8) * 10 + 1e-9) / 10));
const radiusFor = (v) => Math.max(0.2, (11 - v - 0.05) * 8);   // mitt i värdets intervall

export async function readMegalink(rgba, W, H, spec, caliberMm, ocr) {
    // geometri på en bild på ~900 px
    const f = Math.min(1, 900 / Math.max(W, H));
    const small = downscale(rgba, W, H, f);
    const hsv = toHsv(small.rgba, small.w * small.h);
    const ds = findDisc(hsv, small.w, small.h, f);
    if (!ds) return { ok: false, reason: 'disc' };
    const disc = { cx: ds.cx / f, cy: ds.cy / f, a: ds.a / f, b: ds.b / f, ang: ds.ang };
    const toMm = (x, y) => {
        const c = Math.cos(ds.ang), s = Math.sin(ds.ang), dx = x - ds.cx, dy = y - ds.cy;
        const un = (dx * c + dy * s) / ds.a, vn = (-dx * s + dy * c) / ds.b;
        return [(un * c - vn * s) * R7_MM, -(un * s + vn * c) * R7_MM];
    };
    const markers = findMarkers(hsv, small.w, small.h, toMm, (ds.a + ds.b) / 2);

    let values = [];
    if (ocr) {
        try { values = await readTable(gray(rgba, W * H), W, H, disc, ocr); } catch (e) { console.error(e); values = []; }
    }

    // Para ihop: för absolutbelopp i en dimension är sorterad ordning optimal
    const known = values.map((v, i) => ({ v, i })).filter((q) => q.v !== null);
    const est = markers.map((m, j) => ({ j, v: decimalAt(Math.hypot(m.x, m.y)) }));
    const ks = [...known].sort((a, b) => a.v - b.v), es = [...est].sort((a, b) => a.v - b.v);
    const shots = [];
    const used = new Set(), usedM = new Set();
    if (ks.length && es.length) {
        // välj den förskjutning som ger minst fel när antalen skiljer
        const n = Math.min(ks.length, es.length);
        let best = null;
        for (let a = 0; a <= ks.length - n; a++) for (let b = 0; b <= es.length - n; b++) {
            let c = 0; for (let k = 0; k < n; k++) c += Math.abs(ks[a + k].v - es[b + k].v);
            if (!best || c < best.c) best = { a, b, c };
        }
        for (let k = 0; k < n; k++) {
            const tv = ks[best.a + k], m = markers[es[best.b + k].j];
            used.add(tv.i); usedM.add(es[best.b + k].j);
            const ang = Math.atan2(m.y, m.x), r = radiusFor(tv.v), off = Math.abs(tv.v - es[best.b + k].v);
            shots[tv.i] = { x: +(r * Math.cos(ang)).toFixed(1), y: +(r * Math.sin(ang)).toFixed(1), value: tv.v, check: off > 1.0 };
        }
    }
    // tabellvärden utan markör: rakt upp, flaggas
    for (const q of known) if (!used.has(q.i)) shots[q.i] = { x: 0, y: +radiusFor(q.v).toFixed(1), value: q.v, check: true };
    // inget tabellvärde: använd markören, flaggas (röda = senaste skottet läggs sist)
    const leftovers = markers.filter((m, j) => !usedM.has(j)).sort((a, b) => a.red - b.red);
    const order = [];
    for (let i = 0; i < Math.max(values.length, 10); i++) {
        if (shots[i]) order.push(shots[i]);
        else if (leftovers.length && i < 10) { const m = leftovers.shift(); order.push({ x: +m.x.toFixed(1), y: +m.y.toFixed(1), value: decimalAt(Math.hypot(m.x, m.y)), check: true }); }
    }

    // Uppriktning av fotot för visning: mm -> bildpunkt via spegelns ellips
    const SIZE = 1000, halfMm = 85, Spx = SIZE / (2 * halfMm);
    const mmToSrc = (xm, ym) => {
        const c = Math.cos(disc.ang), s = Math.sin(disc.ang);
        const xn = xm / R7_MM, yn = -ym / R7_MM;
        const un = xn * c + yn * s, vn = -xn * s + yn * c, u = un * disc.a, v = vn * disc.b;
        return [disc.cx + u * c - v * s, disc.cy + u * s + v * c];
    };
    const toSrc = (u, v) => mmToSrc((u - SIZE / 2) / Spx, -(v - SIZE / 2) / Spx);
    const [p0, p1, p2] = [toSrc(0, 0), toSrc(SIZE, 0), toSrc(0, SIZE)];

    return {
        ok: order.length > 0,
        source: 'megalink',
        shots: order,
        read: values.filter((v) => v !== null).length,
        markers: markers.length,
        rectify: {
            size: SIZE, px_per_mm: Spx, cx: SIZE / 2, cy: SIZE / 2,
            dst2src: { a: (p1[0] - p0[0]) / SIZE, b: (p1[1] - p0[1]) / SIZE, c: (p2[0] - p0[0]) / SIZE, d: (p2[1] - p0[1]) / SIZE, e: p0[0], f: p0[1] },
        },
    };
}
