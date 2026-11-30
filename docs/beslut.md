# Beslut

## 1. Hosting: Simply + Supabase (2026-11-30)

Webbappen är statiska filer på Simply. Inloggning, databas, bildlagring och
serverfunktioner ligger i Supabase, region North EU (Stockholm, eu-north-1).
Telefonen pratar direkt med Supabase. Skäl: färdig användarhantering, inga
gränser för bildstorlek och ingen egen server att underhålla.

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

Grenar, serier, tider och tavlor ligger i databasen (`supabase/seed/`).
Nya grenar läggs till utan kodändring. Detaljer verifieras mot SvSF:s regler.

## 4. Bildtolkning körs i telefonen (2026-11-30)

Träffdetektering körs i webbläsaren (OpenCV.js / ONNX Runtime Web) så att
appen fungerar offline på banan. Skytten bekräftar eller rättar alltid
föreslagna träffar innan serien sparas.
