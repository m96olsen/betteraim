# BetterAim

Scoring-, tränings- och resultatapp för Sport- och Nationellt pistolskytte.
Mobilanpassad webbapp (PWA) som körs i telefonens webbläsare.

## Arkitektur

| Del | Var | Ansvar |
|---|---|---|
| Webbapp (PWA) | Simply (statiska filer) | UI, kamera, offline, träffdetektering i telefonen |
| Inloggning | Supabase Auth | Registrering, e-postverifiering, lösenordsåterställning |
| Databas | Supabase Postgres (eu-north-1, Stockholm) | Sessioner, serier, skott, grenkatalog |
| Bilder | Supabase Storage | Tillfälliga tavlbilder (raderas automatiskt) |
| AI-coach | Supabase Edge Function | Anropar Claude API; nyckeln stannar på servern |

Se [`docs/beslut.md`](docs/beslut.md) för de viktigaste besluten.

## Struktur

```
web/                    PWA:n (byggs och publiceras till Simply)
supabase/
  migrations/           databasschema, versionerat
  seed/                 grenkatalog och tavlor
  functions/coach/      AI-coachen (kommer)
docs/                   beslut och regler
.github/workflows/      automatisk publicering (kommer)
```

## Grenar

- `main` – skarp app, publiceras automatiskt till Simply
- `dev` – testmiljö mot eget Supabase-projekt

## Hemligheter

Inga nycklar eller lösenord i repot – repot är publikt.
Allt sådant ligger i GitHub → Settings → Secrets and variables → Actions.
