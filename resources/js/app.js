import { detectTarget, scoreMm } from './detect.js';
import { readMegalink } from './megalink.js';

// Textigenkänningen (några MB) laddas först när den behövs
const ocr = async (...args) => (await import('./ocr.js')).ocr(...args);

window.BetterAim = {
    detectTarget,
    scoreMm,
    readMegalink: (rgba, w, h, spec, caliber) => readMegalink(rgba, w, h, spec, caliber, ocr),
};
