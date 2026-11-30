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

## 3. Grenar är data, inte kod (2026-11-30)

Grenar, serier, tider och tavlor ligger i databasen (utkast: `docs/utkast/grenkatalog.sql`).
Nya grenar läggs till utan kodändring. Detaljer verifieras mot SvSF:s regler.

## 4. Bildtolkning körs i telefonen (2026-11-30)

Träffdetektering körs i webbläsaren (OpenCV.js / ONNX Runtime Web) så att
appen fungerar offline på banan. Skytten bekräftar eller rättar alltid
föreslagna träffar innan serien sparas.
