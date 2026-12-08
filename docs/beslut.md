# Beslut

## 1. Hosting: allt på Simply med Laravel + PostgreSQL (2026-11-30)

Ersätter tidigare beslut om Supabase. Allt ligger på Simplys Pro-webbhotell:
Laravel (PHP) för webbapp, API och inloggning; PostgreSQL 17 för data;
webbhotellets disk för tillfälliga bilder. Skäl: en plats och en fast
kostnad, data i Danmark, ingen tjänst som pausas. Bildstorleken var skälet
till Supabase, och det försvann med beslut 2. Inloggningen bygger på
Laravels färdiga och vältestade funktioner, inte egenskriven kod.

Placering: Laravels kod i `~/betteraim/` (utanför webben), publika filer i
`~/betteraim.se/` (domänaliasets webbrot).

Avstått: färdig Google/Apple-inloggning och realtidsuppdatering (kan läggas
till i Laravel senare; tävlingsresultat uppdateras med polling).

## 2. Skottkoordinater är sanningen, bilder är tillfälliga (2026-11-30)

Varje skott sparas som x/y i mm från tavlans centrum, plus kaliber, poäng,
tid i serien, källa (manuell/automatisk/rättad) och detekteringens säkerhet.
Poäng kan alltid räknas om från koordinater + tavla + kaliber.

Bilder:
- Sparas som urklippt, uppriktad tavla (~1000×1000 px), inte originalfoto.
- Raderas automatiskt efter 30 dagar, eller när tävlingen är fastställd och
  protesttiden har gått ut.
- Undantag: skytten kan frivilligt dela bilder där träffar rättades, som
  träningsdata för bildtolkningen.

**Tillägg (2026-11-30): fotot i serievyn.** Så länge fotot finns visar serievyn
det uppriktade fotot med träffarna markerade ovanpå, med växel *Foto / Ritad*.
Efter 30 dagar visas den ritade tavlan med en rad om att fotot raderats. Samlade
analyser (träffbild, utveckling, moment) använder alltid koordinaterna och den
ritade tavlan, eftersom foton med olika vinkel och ljus inte kan läggas på varandra.
Bilden sparas med sin koppling mm → bildpunkt (`series_images.transform`).
Utgångna foton raderas av `php artisan images:prune` (schemalagt dagligen).

## 3. Grenar är data, inte kod (2026-11-30)

Grenar, serier, tider och tavlor ligger i databasen (utkast: `docs/utkast/grenkatalog.sql`).
Nya grenar läggs till utan kodändring. Detaljer verifieras mot SvSF:s regler.

**Tillägg (2026-12-08): egna tävlingsformer.** En användare kan sätta ihop en egen
form moment för moment av standardgrenarnas serier (t.ex. GPSSK:s tisdagsserie:
2×150 s, 2×20 s, 2×10 s standardpistol + 3 serier snabbskjutning 5×3 s). Den sparas
som en gren med ägare (`disciplines.owner_id`) och syns bara för ägaren – och för
deltagare i tävlingar som använder den. Varje moment kan ha egen tavla
(`discipline_stages.target_id`), så poäng, avläsning och träffbild följer momentets tavla.
En form som redan använts göms i stället för att raderas, så att resultaten finns kvar.

## 4. Bildtolkning körs i telefonen (2026-11-30)

Träffdetektering körs i webbläsaren (OpenCV.js / ONNX Runtime Web) så att
appen fungerar offline på banan. Skytten bekräftar eller rättar alltid
föreslagna träffar innan serien sparas.

## 5. Förberett för betalning, men gratis i början (2026-11-30)

Appen byggs med nivåer från start (`free` / `premium`), även om allt är gratis
i början. Funktioner kontrolleras mot användarens nivå på ett ställe i koden,
så att betalning blir en inställning att slå på, inte en ombyggnad.

Preliminär uppdelning (justeras senare):
- **Gratis:** registrera sessioner och träffar, historik
- **Premium (ca 49 kr/mån):** analys och felmönster, AI-coach

Betalning läggs till med Laravel Cashier när det blir aktuellt. Val mellan:
- **Stripe** – lägre avgift, Henrik säljer själv och hanterar moms. Swish
  bara för engångsbetalningar (t.ex. årsabonnemang); månadsbetalning via kort.
- **Paddle** – säljer åt Henrik och sköter moms och kvitton, högre avgift.

Betalning sker direkt på webben, inte via App Store / Google Play.

Före lansering av betalning: firma med F-skatt, moms, användarvillkor och
ångerrätt – stäm av med Skatteverket eller redovisningskonsult.

## 6. Tävlingar på bana (2026-12-01)

En klubb eller användare arrangerar en tävling i en gren. Första versionen:
**ett skjutlag, upp till 30 banor, en start per skytt.**

- **Deltagare** läggs till av arrangören eller ansluter själva med en kod/länk.
  Vapengrupp (A, B, C, R) krävs; klass (1, 2, 3, VY, VÄ, Dam) är valbar per tävling.
  Grupper och klasser är data (`config/betteraim.php`).
- **Markörer** är arrangören eller deltagare med konto; arrangören fördelar banor.
- **Markering**: markören väljer sina banor, appen går bana för bana (nummer + namn),
  öppnar kameran, läser av, markören rättar, läser upp och sparar; sedan nästa bana.
  **Protest** avgörs på plats genom pluggning, och det resultatet sparas.
- **Arrangörens vy** (främst laptop) blir grön för en serie när alla aktiva banor är registrerade.
- **Resultat** visualiseras efter tävlingen; deltagare med konto kan spara sina serier
  som egen session.

Steg 1–2 (tävling, deltagare, markörer) byggda 2026-12-01. Steg 3–5: markering,
arrangörens tavla, resultatlista.
