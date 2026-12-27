/**
 * Textigenkänning i telefonen (tesseract.js), bara siffror. Allt hämtas från vår egen server
 * (/tesseract, kopieras dit vid publicering) och cachas i webbläsaren efter första gången.
 */
import { createWorker } from 'tesseract.js';

let workerPromise = null;

function worker() {
    if (!workerPromise) {
        workerPromise = createWorker('eng', 1, {
            workerPath: '/tesseract/worker.min.js',
            corePath: '/tesseract/core',
            langPath: '/tesseract/lang',
            gzip: false,
            workerBlobURL: false,
        }).then(async (w) => {
            await w.setParameters({ tessedit_char_whitelist: '0123456789' });
            return w;
        }).catch((e) => { workerPromise = null; throw e; });
    }
    return workerPromise;
}

/** ocr(gray, w, h, psm) -> text, för megalink.js */
export async function ocr(gray, w, h, psm) {
    const wk = await worker();
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');
    const img = ctx.createImageData(w, h);
    for (let i = 0; i < gray.length; i++) {
        img.data[i * 4] = img.data[i * 4 + 1] = img.data[i * 4 + 2] = gray[i];
        img.data[i * 4 + 3] = 255;
    }
    ctx.putImageData(img, 0, 0);
    await wk.setParameters({ tessedit_pageseg_mode: psm });
    const { data } = await wk.recognize(c);
    return data.text || '';
}
