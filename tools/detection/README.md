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
- Tavlans mått kommer från en spec i koden (duelltavla, ISSF 25 m snabbpistol:
  10 Ø100, inner-tia Ø50, 9 Ø180, 8 Ø260 …) – ska komma från grenkatalogen och verifieras.
- Ringar som inte hittas räknas fram genom att skala närmaste hittade ring. Det
  stämmer dåligt längre ut (perspektiv) – 8:an i referensbilden blev ca 9 % för liten.

Referensbild 1 (mil-snabb, duelltavla, .22 lr): 9 + 10 + 10 + 10* + 10 = 49,
bekräftat av skytten (nr 1 en klar 9:a med 2,8 mm marginal).
- Ingen riktig perspektivkorrigering än; ellipserna räcker nära centrum.

## Testbilder och mätning

- `referens1.jpg` – riktig bild (mil-snabb, duelltavla, .22 lr), facit 49.
- `synth.py` – skapar `testbilder/test01–10.jpg` + `facit.json`: de riktiga hålen
  tas bort och klistras in på slumpade platser (5 per bild, varierande spridning).
- `evaluate.py` – kör detektorn mot facit.

Resultat 2026-11-30: **50/50 hål hittade, 0 falska, 49/50 rätt poäng.** Felet är ett
gränsfall: ett hål på 10-linjen gör att ringen anpassas ~1 mm för liten. Gränsfall
inom 1,5 mm flaggas för skytten.

Obs: testbilderna är syntetiska och från samma foto (samma ljus, vinkel och tavla).
De visar att metoden hänger ihop – inte hur den klarar riktiga, varierande bilder.

## JavaScript-versionen (körs i telefonen)

`resources/js/detect.js` är samma metod i ren JavaScript (ingen OpenCV). Testa mot
facit med `test-js.mjs` (läser bilder som rå RGBA i `/tmp/raw`, se skriptet).
Resultat 2026-11-30: 55/55 hål (referens + testbilder), 0 falska utöver gränsfallet
i test07, ~1,5 s per bild (2576 px).

## Testbilder 2 (större spridning)

`synth2.py` skapar `testbilder2/test11–50.jpg` (inte i repot, 48 MB – kör skriptet,
samma frö ger samma bilder) med serier på 44–49 poäng. Facit: `facit2.json`.
Uppriktade urklipp ligger i `database/seeders/testdata/` och används av testkontots
sessioner. JS-detektorn 2026-11-30: 194/200 hål, 2 poängfel (båda flaggade gränsfall).
Bilderna avslöjade ett fel som är rättat: en störd anpassning av 10-ringen kunde få
alla ringar tolkade ett steg fel (strängare koncentricitet + minst fel vid lika).
