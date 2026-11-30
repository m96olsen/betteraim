# Prototyp: träffdetektering

Python/OpenCV-prototyp för att ta fram och testa metoden innan den flyttas
till telefonen (OpenCV.js / ONNX i webbläsaren, se docs/beslut.md #4).

```
python3 detect.py bild.jpg   # skriver resultat.jpg och JSON med träffar
```

Metod (första referensbilden, 2026-11-30: 5 av 5 hål hittade, inga falska):
1. **Ringar**: tryckta linjer är ljusa och krämgula (Lab b ≥ 10) → ellips per
   ringlinje (hanterar snett foto). Koncentriska kring inner-tian.
2. **Hål**: trasig hålkant är ljus men neutral (b < 10) mot svart bakgrund →
   kompakta blobbar. Filter: storlek mot kalibern, fyllnadsgrad (bort med
   klisterlappskanter), lappkant (bakgrundston skiftar), tryckta siffror på lodaxeln.
3. **Poäng**: högsta ring som hålet når – hålkant som tangerar linjen räknas uppåt.
   Gränsfall (< 1 mm från linjen) flaggas för skytten att bekräfta.

Kända begränsningar:
- Ringar som till stor del täcks av lappar hittas inte (här: 8:an och utåt).
- Tavlans mått är antagna (10-ring Ø50 mm, .22) – ska komma från grenkatalogen.
- Ingen riktig perspektivkorrigering än; ellipserna räcker nära centrum.
