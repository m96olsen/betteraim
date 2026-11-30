import fs from 'fs';
import { detectTarget } from '../../resources/js/detect.js';
const meta = JSON.parse(fs.readFileSync('/tmp/raw/meta.json'));
const facit = JSON.parse(fs.readFileSync('testbilder/facit.json'));
facit['referens1.jpg'] = [[-15.0,53.6,9],[22.0,28.3,10],[-43.5,11.0,10],[11.8,5.2,10],[-50.9,3.5,10]].map(([x,y,s])=>({x_mm:x,y_mm:y,score:s}));
const spec = { rings: [10,9,8,7,6,5].map((s,i)=>({score:s, diameter_mm:100+80*i})), inner: 50 };
let found=0, total=0, fp=0, scoreOk=0;
for (const [name,[w,h]] of Object.entries(meta)) {
  const buf = new Uint8ClampedArray(fs.readFileSync(`/tmp/raw/${name}.rgba`));
  const t0 = Date.now();
  const r = detectTarget(buf, w, h, spec, 5.6);
  const ms = Date.now()-t0;
  if (!r.ok) { console.log(name, 'MISSLYCKADES', r.reason); total += facit[name].length; continue; }
  const used = new Set(); let ok=0, so=0;
  for (const s of facit[name]) {
    let bi=-1, bd=1e9;
    r.holes.forEach((hh,i)=>{ const d=Math.hypot(hh.x_mm-s.x_mm, hh.y_mm-s.y_mm); if(d<bd && !used.has(i)){bd=d;bi=i;} });
    if (bi>=0 && bd<3) { used.add(bi); ok++; if (r.holes[bi].score===s.score) so++; else console.log('   poäng', name, s, r.holes[bi]); }
  }
  console.log(`${name}: ${ok}/${facit[name].length} hål, ${r.holes.length-used.size} falska, ${so}/${ok} rätt poäng, ringar hittade: ${r.rings.map(x=>x.found?'J':'-').join('')}, ${ms} ms`);
  found+=ok; total+=facit[name].length; fp+=r.holes.length-used.size; scoreOk+=so;
}
console.log(`TOTALT ${found}/${total} hål, ${fp} falska, ${scoreOk}/${found} rätt poäng`);
