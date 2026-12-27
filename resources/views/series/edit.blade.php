@extends('layouts.app', ['title' => 'Registrera serie'])

@php($fmt = fn ($s) => rtrim(rtrim(number_format((float) $s, 1, ',', ''), '0'), ','))
@section('content')
<a href="{{ route('sessions.show', $session) }}" class="text-sm text-neutral-400 hover:text-neutral-200">← {{ $session->discipline->name }}</a>
<div class="mt-2 flex items-baseline justify-between">
    <h1 class="text-xl font-semibold">
        {{ $step['is_practice'] ? 'Provserie' : 'Serie '.$step['series_in_stage'].' av '.$step['series_count'] }}
        <span class="text-neutral-400">· {{ $step['stage_name'] }}</span>
    </h1>
    <span class="text-sm text-neutral-500">{{ $step['ord'] }}/{{ $total }}</span>
</div>

{{-- Foto av tavlan: knappen öppnar kameran direkt (capture="environment").
     Bilden läses av i telefonen (resources/js/detect.js); den uppriktade bilden sparas i 30 dagar. --}}
<div class="mt-4">
    <input id="photo" type="file" accept="image/*" capture="environment" class="hidden">
    <input id="photoLib" type="file" accept="image/*" class="hidden">
    <button type="button" id="photoBtn" class="flex w-full items-center justify-center gap-2 rounded-2xl border border-neutral-700 bg-neutral-900 px-4 py-3 font-semibold hover:border-neutral-600">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
        <span id="photoBtnText">Fota tavlan</span>
    </button>
    <div class="mt-1 text-center">
        <button type="button" id="photoLibBtn" class="text-xs text-neutral-500 underline">eller välj en bild du redan tagit</button>
    </div>
    <div id="detectStatus" class="mt-3 hidden rounded-xl px-4 py-3 text-sm"></div>
    <img id="photoPreview" class="mt-3 hidden w-full rounded-xl" alt="Foto av tavlan">
</div>

<div id="viewToggle" class="mt-4 flex items-center justify-between {{ $image ? '' : 'hidden' }}">
        <div class="inline-flex rounded-xl border border-neutral-700 p-0.5 text-sm">
            <button type="button" data-view="photo" class="viewbtn rounded-lg px-3 py-1.5 font-semibold">Foto</button>
            <button type="button" data-view="drawn" class="viewbtn rounded-lg px-3 py-1.5 font-semibold">Ritad</button>
        </div>
        <span id="photoExpiry" class="text-xs text-neutral-500">{{ $image ? 'Fotot sparas till '.$image['expires'] : 'Fotot sparas i 30 dagar' }}</span>
</div>
@if(!$image && $imageExpired)
    <p class="mt-4 text-xs text-neutral-500">Fotot har raderats efter 30 dagar – träffarna finns kvar.</p>
@endif

<div class="mt-2 rounded-2xl border border-neutral-800 bg-neutral-950 p-2">
    <svg id="target" class="block aspect-square w-full touch-manipulation select-none" xmlns="http://www.w3.org/2000/svg"></svg>
</div>
<div class="mt-2 flex items-center justify-between text-xs text-neutral-500">
    <span>Tryck där träffen sitter. Tryck på en träff för att ändra eller ta bort den.</span>
    <button type="button" id="zoom" class="rounded-lg border border-neutral-700 px-2.5 py-1 text-neutral-300">Zooma ut</button>
</div>

<div id="sheet" class="mt-3 hidden rounded-2xl border border-yellow-400/60 bg-neutral-900 p-3">
    <div class="mb-2 flex items-center justify-between text-sm">
        <span id="sheetTitle" class="font-semibold"></span>
        <button type="button" id="sheetClose" class="rounded-lg px-2 py-1 text-neutral-400 hover:text-neutral-100">Klar</button>
    </div>
    <div id="sheetConfirm" class="mb-2 hidden">
        <div class="mb-1 text-xs text-orange-300">Nära ringlinjen – vilket värde är rätt?</div>
        <div id="sheetConfirmBtns" class="grid grid-cols-2 gap-2"></div>
    </div>
    <div id="sheetBtns" class="grid grid-cols-5 gap-1.5"></div>
</div>

<div class="mt-4 flex items-center justify-between rounded-2xl border border-neutral-800 bg-neutral-900 px-4 py-3">
    <div id="list" class="flex flex-wrap gap-1.5 text-sm tabular-nums"></div>
    <div class="text-right">
        <div id="sum" class="text-2xl font-semibold tabular-nums">0</div>
        <div id="count" class="text-xs text-neutral-500"></div>
    </div>
</div>
<div class="mt-2 grid grid-cols-2 gap-2">
    <button type="button" id="miss" class="rounded-xl border border-neutral-700 px-3 py-2 text-sm font-semibold">+ Bom (0)</button>
    <button type="button" id="undo" class="rounded-xl border border-neutral-700 px-3 py-2 text-sm font-semibold">Ångra senaste</button>
</div>

<form method="POST" action="{{ route('series.update', [$session, $step['ord']]) }}" class="mt-4 space-y-3" id="form" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="shots" id="shotsInput">
    <input type="hidden" name="transform" id="transformInput">
    <input type="hidden" name="then" id="thenInput" value="overview">
    <input type="file" name="image" id="imageInput" class="hidden">
    <label class="block">
        <span class="mb-1 block text-sm text-neutral-300">Anteckning (valfritt)</span>
        <textarea name="notes" rows="2" placeholder="Hur kändes serien? t.ex. ryckte i sista skottet" class="w-full rounded-xl border border-neutral-700 bg-neutral-900 px-3 py-2 text-base">{{ old('notes', $series?->notes) }}</textarea>
    </label>
    <div class="grid grid-cols-2 gap-2">
        <button data-then="overview" class="savebtn rounded-xl border border-neutral-700 px-4 py-3 font-semibold">Spara</button>
        <button data-then="next" class="savebtn rounded-xl bg-yellow-400 px-4 py-3 font-semibold text-neutral-950 hover:bg-yellow-300">Spara & nästa</button>
    </div>
</form>

<script>
(() => {
    const target = @json(['id' => $target->id, 'rings' => $target->rings, 'inner' => $target->inner_ten_diameter_mm]);
    // Luftpistol skjuts ofta på elektroniska tavlor (Megalink) och räknas med decimaler
    const electronic = target.id === 'issf_10m_air_pistol';
    const decimal = (x, y) => Math.max(0, Math.min(10.9, Math.floor((11 - Math.hypot(x, y) / 8) * 10 + 1e-9) / 10));
    const caliber = {{ $session->caliber_mm }};
    const maxShots = {{ $step['shots'] }};
    let shots = @json($shots);
    let photo = @json($image);
    let rectCanvas = null; // ny uppriktad bild som ska laddas upp
    let selected = -1;     // index för vald träff (rättning)
    let view = photo ? 'photo' : 'drawn';

    const NS = 'http://www.w3.org/2000/svg';
    const svg = document.getElementById('target');
    const rings = [...target.rings].sort((a, b) => b.diameter_mm - a.diameter_mm); // ytterst först
    const outerR = rings[0].diameter_mm / 2;
    // zooma in till 7-ringen (spegeln) om den finns, annars tre ringar ut
    const zoomRing = rings.find(r => r.score === 7) || rings[Math.min(2, rings.length - 1)];
    const zoomR = (zoomRing.diameter_mm / 2) * 1.25;
    let zoomed = true;

    function score(x, y) {
        if (x === null || y === null) return { score: 0, inner: false };
        const edge = Math.hypot(x, y) - caliber / 2;
        let s = 0;
        for (const r of [...rings].reverse()) { if (edge <= r.diameter_mm / 2) { s = r.score; break; } }
        return { score: s, inner: target.inner !== null && edge <= target.inner / 2 };
    }

    function el(name, attrs, parent) {
        const e = document.createElementNS(NS, name);
        for (const k in attrs) e.setAttribute(k, attrs[k]);
        (parent || svg).appendChild(e);
        return e;
    }

    function draw() {
        const onPhoto = view === 'photo' && photo;
        const photoR = onPhoto ? photo.transform.size / 2 / photo.transform.px_per_mm : 0;
        const R = onPhoto ? (zoomed ? Math.min(zoomR, photoR) : photoR) : (zoomed ? zoomR : outerR + 10);
        svg.setAttribute('viewBox', `${-R} ${-R} ${2 * R} ${2 * R}`);
        svg.innerHTML = '';
        if (onPhoto) {
            const t = photo.transform, s = t.px_per_mm;
            el('image', { href: photo.url, x: -t.cx / s, y: -t.cy / s, width: t.size / s, height: t.size / s, preserveAspectRatio: 'none' });
        } else {
            el('rect', { x: -R, y: -R, width: 2 * R, height: 2 * R, fill: '#e7e2d6' });
        }
        if (!onPhoto) rings.forEach((r, i) => {
            el('circle', { cx: 0, cy: 0, r: r.diameter_mm / 2, fill: '#1c1c1c', stroke: '#e9e2c9', 'stroke-width': R / 220 });
            const next = rings[i + 1];
            const mid = next ? (r.diameter_mm + next.diameter_mm) / 4 : r.diameter_mm / 4;
            if (next) {
                const t = el('text', { x: 0, y: -mid, fill: '#e9e2c9', 'font-size': R / 16, 'text-anchor': 'middle', 'dominant-baseline': 'central', opacity: .6 });
                t.textContent = r.score;
            }
        });
        if (target.inner && !onPhoto) el('circle', { cx: 0, cy: 0, r: target.inner / 2, fill: 'none', stroke: '#e9e2c9', 'stroke-width': R / 300, 'stroke-dasharray': `${R / 60} ${R / 90}` });
        shots.forEach((s, i) => {
            if (s.x === null) return;
            if (i === selected) el('circle', { cx: s.x, cy: -s.y, r: caliber / 2 + R / 35, fill: 'none', stroke: '#fff', 'stroke-width': R / 160 });
            if (onPhoto) {
                // på fotot: ring runt hålet så att själva hålet syns
                el('circle', { cx: s.x, cy: -s.y, r: caliber / 2 + R / 120, fill: 'none', stroke: s.check ? '#fb923c' : '#facc15', 'stroke-width': R / 220 });
            } else {
                el('circle', { cx: s.x, cy: -s.y, r: caliber / 2, fill: '#facc15', stroke: '#000', 'stroke-width': caliber / 8 });
            }
            const t = el('text', { x: s.x + caliber * .9, y: -s.y - caliber * .9, fill: s.check ? '#fb923c' : '#facc15', 'font-size': Math.max(caliber * 1.4, R / 18), 'font-weight': 700, stroke: '#000', 'stroke-width': R / 400, 'paint-order': 'stroke' });
            t.textContent = i + 1;
        });
        document.getElementById('zoom').textContent = zoomed ? 'Zooma ut' : 'Zooma in';
        document.querySelectorAll('.viewbtn').forEach(b => {
            const on = b.dataset.view === view;
            b.classList.toggle('bg-yellow-400', on); b.classList.toggle('text-neutral-950', on);
            b.classList.toggle('text-neutral-300', !on);
        });

        const list = document.getElementById('list');
        list.innerHTML = '';
        let sum = 0;
        shots.forEach((s, i) => {
            const r = score(s.x, s.y); sum += r.score;
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'rounded-md px-2 py-0.5 ' + (i === selected ? 'ring-2 ring-white ' : '') + (s.check ? 'bg-orange-950 text-orange-300' : 'bg-neutral-800');
            chip.addEventListener('click', () => select(i));
            const label = s.x === null ? 'Bom' : (electronic ? decimal(s.x, s.y).toFixed(1).replace('.', ',') : r.score);
            chip.textContent = label + (r.inner && !electronic ? '*' : '') + (s.check ? '?' : '');
            list.appendChild(chip);
        });
        if (!shots.length) list.innerHTML = '<span class="text-neutral-500">Inga träffar än</span>';
        document.getElementById('sum').textContent = sum;
        document.getElementById('count').textContent = `${shots.length} av ${maxShots} skott`;
        document.getElementById('shotsInput').value = JSON.stringify(shots);
        drawSheet();
    }

    /* ---------- rättning: välj poäng, träffen flyttas minimalt längs radien ---------- */
    const ringsAsc = [...rings].reverse();                 // minst först (högst poäng)
    const EPS = 0.3;                                        // mm innanför/utanför linjen
    function bounds(value, inner) {
        // tillåtna avstånd (mm) från centrum till hålkanten för ett visst värde
        if (inner) return [-Infinity, target.inner / 2];
        const k = ringsAsc.findIndex(r => r.score === value);
        const hi = ringsAsc[k].diameter_mm / 2;
        let lo = k > 0 ? ringsAsc[k - 1].diameter_mm / 2 : -Infinity;
        if (k === 0 && target.inner) lo = target.inner / 2;    // "10" utan stjärna = utanför inner-tian
        return [lo, hi];
    }
    function setValue(i, value, inner) {
        const s = shots[i];
        if (value === 'miss') { shots[i] = { x: null, y: null, src: s.src === 'auto' ? 'auto_corrected' : s.src }; return close(); }
        if (value === 'delete') { shots.splice(i, 1); return close(); }
        let x = s.x, y = s.y;
        if (x === null) { x = 0; y = ringsAsc[0].diameter_mm / 4; }   // bom -> lägg rakt upp
        const r = Math.hypot(x, y), ang = r > 0.01 ? Math.atan2(y, x) : Math.PI / 2;
        const [lo, hi] = bounds(value, inner);
        let edge = r - caliber / 2;
        if (edge > hi) edge = hi - EPS;
        else if (edge <= lo) edge = lo + EPS;
        const nr = Math.max(0.1, edge + caliber / 2);
        shots[i] = { x: Math.round(nr * Math.cos(ang) * 10) / 10, y: Math.round(nr * Math.sin(ang) * 10) / 10,
            src: s.src === 'auto' ? 'auto_corrected' : (s.src || 'manual'), conf: s.conf, check: false };
        close();
    }
    function select(i) { selected = (selected === i ? -1 : i); draw(); }
    function close() { selected = -1; draw(); }

    function valueButton(label, active, onClick, extra = '') {
        const b = document.createElement('button');
        b.type = 'button';
        // extra = egna färg-/storleksklasser i stället för standard
        b.className = 'rounded-lg px-2 font-semibold tabular-nums ' + (extra ||
            ('py-2 text-sm ' + (active ? 'bg-yellow-400 text-neutral-950' : 'bg-neutral-800 text-neutral-100 hover:bg-neutral-700')));
        b.textContent = label;
        b.addEventListener('click', onClick);
        return b;
    }
    function drawSheet() {
        const sheet = document.getElementById('sheet');
        if (selected < 0 || selected >= shots.length) { sheet.classList.add('hidden'); return; }
        sheet.classList.remove('hidden');
        const s = shots[selected], cur = score(s.x, s.y);
        document.getElementById('sheetTitle').textContent =
            `Skott ${selected + 1} · ${s.x === null ? 'Bom' : cur.score + (cur.inner ? '*' : '')}`;
        const btns = document.getElementById('sheetBtns');
        btns.innerHTML = '';
        if (target.inner) btns.appendChild(valueButton(ringsAsc[0].score + '*', s.x !== null && cur.inner, () => setValue(selected, ringsAsc[0].score, true)));
        ringsAsc.forEach(r => btns.appendChild(valueButton(String(r.score),
            s.x !== null && cur.score === r.score && !cur.inner, () => setValue(selected, r.score, false))));
        btns.appendChild(valueButton('Bom', s.x === null, () => setValue(selected, 'miss')));
        btns.appendChild(valueButton('Ta bort', false, () => setValue(selected, 'delete'), 'col-span-2 py-2 text-sm bg-red-950 text-red-300'));

        // gränsfall: de två värdena på var sida om närmaste linje
        const conf = document.getElementById('sheetConfirm');
        if (s.check && s.x !== null) {
            const edge = Math.hypot(s.x, s.y) - caliber / 2;
            const lines = [];
            if (target.inner) lines.push({ r: target.inner / 2, inside: [ringsAsc[0].score, true], outside: [ringsAsc[0].score, false] });
            ringsAsc.forEach((r, k) => lines.push({ r: r.diameter_mm / 2, inside: [r.score, false],
                outside: k + 1 < ringsAsc.length ? [ringsAsc[k + 1].score, false] : ['miss', false] }));
            const near = lines.reduce((p, q) => (Math.abs(edge - q.r) < Math.abs(edge - p.r) ? q : p));
            const lab = ([v, inn]) => (v === 'miss' ? 'Bom' : v + (inn ? '*' : ''));
            const cb = document.getElementById('sheetConfirmBtns');
            cb.innerHTML = '';
            [near.outside, near.inside].forEach(([v, inn]) => cb.appendChild(valueButton(lab([v, inn]),
                false, () => setValue(selected, v, inn), 'py-3 text-base bg-orange-950 text-orange-200')));
            conf.classList.remove('hidden');
        } else conf.classList.add('hidden');
    }
    document.getElementById('sheetClose').addEventListener('click', close);

    function toMm(evt) {
        const p = svg.createSVGPoint(); p.x = evt.clientX; p.y = evt.clientY;
        const m = p.matrixTransform(svg.getScreenCTM().inverse());
        return { x: Math.round(m.x * 10) / 10, y: Math.round(-m.y * 10) / 10 };
    }

    svg.addEventListener('click', (evt) => {
        const { x, y } = toMm(evt);
        const hit = shots.findIndex(s => s.x !== null && Math.hypot(s.x - x, s.y - y) < Math.max(caliber * 1.2, 5));
        if (hit >= 0) { select(hit); return; }
        if (selected >= 0) { close(); return; }        // tryck bredvid stänger rättningen
        if (shots.length >= maxShots) return;
        shots.push({ x, y, src: 'manual' }); draw();
    });
    document.getElementById('zoom').addEventListener('click', () => { zoomed = !zoomed; draw(); });
    document.querySelectorAll('.viewbtn').forEach(b => b.addEventListener('click', () => { view = b.dataset.view; draw(); }));
    document.getElementById('miss').addEventListener('click', () => { if (shots.length < maxShots) { shots.push({ x: null, y: null, src: 'manual' }); draw(); } });
    document.getElementById('undo').addEventListener('click', () => { shots.pop(); selected = -1; draw(); });
    document.getElementById('photoBtn').addEventListener('click', () => document.getElementById('photo').click());
    document.getElementById('photoLibBtn').addEventListener('click', () => document.getElementById('photoLib').click());
    const statusEl = document.getElementById('detectStatus');
    function status(text, kind) {
        statusEl.className = 'mt-3 rounded-xl px-4 py-3 text-sm ' + ({
            busy: 'border border-neutral-700 bg-neutral-900 text-neutral-300',
            ok: 'border border-green-800 bg-green-950 text-green-200',
            warn: 'border border-orange-800 bg-orange-950 text-orange-200',
        }[kind]);
        statusEl.textContent = text;
    }

    async function loadImage(file) {
        const img = new Image();
        img.src = URL.createObjectURL(file);
        await img.decode();                              // webbläsaren vänder bilden enligt EXIF
        const scale = Math.min(1, 2600 / Math.max(img.naturalWidth, img.naturalHeight));
        const c = document.createElement('canvas');
        c.width = Math.round(img.naturalWidth * scale); c.height = Math.round(img.naturalHeight * scale);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        return { canvas: c, url: img.src };
    }

    function rectify(src, t) {
        const m = t.dst2src, det = m.a * m.d - m.b * m.c;
        const c = document.createElement('canvas'); c.width = c.height = t.size;
        const ctx = c.getContext('2d');
        ctx.fillStyle = '#282828'; ctx.fillRect(0, 0, t.size, t.size);
        // källbild -> uppriktad bild (inversen av dst2src)
        ctx.setTransform(m.d / det, -m.b / det, -m.c / det, m.a / det, (m.c * m.f - m.d * m.e) / det, (m.b * m.e - m.a * m.f) / det);
        ctx.drawImage(src, 0, 0);
        return c;
    }

    async function handlePhoto(file) {
        document.getElementById('photoBtnText').textContent = 'Fota igen';
        const preview = document.getElementById('photoPreview');
        status('Läser av tavlan …', 'busy');
        const { canvas, url } = await loadImage(file);
        await new Promise(r => setTimeout(r, 30));      // låt statusraden ritas
        const data = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height);
        const spec = { rings: target.rings, inner: target.inner };

        // 1) papperstavla (inte för elektroniska tavlor)
        let res = { ok: false };
        if (!electronic) {
            try { res = window.BetterAim.detectTarget(data.data, canvas.width, canvas.height, spec, caliber); }
            catch (e) { console.error(e); }
        }
        // 2) Megalink-skärm: värdena läses ur tabellen, markörerna ger träffbilden
        let mega = null;
        if (!res.ok) {
            status('Läser av Megalink-skärmen … Första gången laddas textigenkänningen (ca 8 MB).', 'busy');
            try { mega = await window.BetterAim.readMegalink(data.data, canvas.width, canvas.height, spec, caliber); }
            catch (e) { console.error(e); mega = null; }
            if (mega && !mega.ok) mega = null;
        }

        if (!res.ok && !mega) {
            preview.src = url; preview.classList.remove('hidden');
            status('Hittade inte tavlans ringar. Markera träffarna själv på tavlan nedan, eller fota igen rakt framifrån med hela tavlan i bild.', 'warn');
            return;
        }
        preview.classList.add('hidden');
        const rect = mega ? mega.rectify : res.rectify;
        rectCanvas = rectify(canvas, rect);
        const { dst2src, ...transform } = rect;
        photo = { url: rectCanvas.toDataURL('image/jpeg', 0.8), transform };
        document.getElementById('viewToggle').classList.remove('hidden');
        document.getElementById('photoExpiry').textContent = 'Fotot sparas i 30 dagar';
        view = 'photo';

        if (mega) {
            const got = mega.shots.slice(0, maxShots);
            shots = got.map(h => ({ x: h.x, y: h.y, src: 'auto', check: h.check }));
            const checks = got.filter(h => h.check).length;
            let msg = `Läste ${mega.read} av ${maxShots} värden från skärmen.`;
            if (checks) msg += ` ${checks} kunde inte bekräftas (orange) – jämför med skärmen och tryck på träffen för att rätta.`;
            else msg += ' Jämför med skärmen innan du sparar.';
            status(msg, got.length === maxShots && !checks ? 'ok' : 'warn');
            draw();
            return;
        }

        const found = [...res.holes].sort((p, q) => q.confidence - p.confidence);
        const kept = found.slice(0, maxShots);
        shots = kept.map(h => ({ x: h.x_mm, y: h.y_mm, src: 'auto', conf: h.confidence, check: h.check }));
        const checks = kept.filter(h => h.check).length;
        let msg = `Hittade ${kept.length} av ${maxShots} träffar.`;
        if (found.length > maxShots) msg = `Hittade ${found.length} möjliga träffar – fler än serien har. De ${maxShots} tydligaste är markerade.`;
        if (kept.length < maxShots) msg += ' Tryck på bilden där en träff saknas, eller lägg till bom.';
        if (checks) msg += ` ${checks} ligger nära en ringlinje (orange) – kontrollera.`;
        status(msg + ' Tryck på en träff för att ändra värdet.', kept.length === maxShots && !checks ? 'ok' : 'warn');
        draw();
    }

    ['photo', 'photoLib'].forEach(id => document.getElementById(id).addEventListener('change', (e) => {
        const f = e.target.files[0]; if (f) handlePhoto(f);
        e.target.value = '';
    }));

    // Spara: ladda upp den uppriktade bilden tillsammans med träffarna
    const form = document.getElementById('form');
    document.querySelectorAll('.savebtn').forEach(b => b.addEventListener('click', () => {
        document.getElementById('thenInput').value = b.dataset.then;
    }));
    form.addEventListener('submit', (e) => {
        if (!rectCanvas || form.dataset.ready) return;
        e.preventDefault();
        rectCanvas.toBlob((blob) => {
            const dt = new DataTransfer();
            dt.items.add(new File([blob], 'tavla.jpg', { type: 'image/jpeg' }));
            document.getElementById('imageInput').files = dt.files;
            document.getElementById('transformInput').value = JSON.stringify(photo.transform);
            form.dataset.ready = '1';
            form.submit();
        }, 'image/jpeg', 0.8);
    });
    draw();
})();
</script>
@endsection
