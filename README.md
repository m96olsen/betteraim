# BetterAim

Scoring-, tränings- och resultatapp för Sport- och Nationellt pistolskytte.
Mobilanpassad webbapp (PWA) som körs i telefonens webbläsare. Domän: betteraim.se

## Arkitektur

Allt ligger på Simply (Pro-webbhotell, data i Danmark).

| Del | Teknik | Ansvar |
|---|---|---|
| Webbapp (PWA) | Laravel-vyer + JS | UI, kamera, offline, träffdetektering i telefonen |
| Inloggning | Laravel (inbyggt) | Registrering, e-postverifiering, lösenordsåterställning |
| API | Laravel | Sessioner, serier, skott, synk från telefonen |
| Databas | PostgreSQL 17 på Simply | All data |
| Bilder | Webbhotellets disk | Tillfälliga tavlbilder (raderas automatiskt) |
| AI-coach | Laravel → Claude API | Nyckeln stannar på servern |

Se [`docs/beslut.md`](docs/beslut.md) för de viktigaste besluten.

## Placering på webbhotellet

```
~/
├── public_html/      pangpriser.nu – rörs inte av BetterAim
├── betteraim.se/     webbroten för betteraim.se – bara Laravels public/-filer
└── betteraim/        Laravels kod och .env – utanför webben, kan inte nås utifrån
```

`betteraim.se` är ett domänalias på pangpriser-webbhotellet som pekar på
mappen `~/betteraim.se/`. Publiceringen från GitHub skriver bara till
`~/betteraim/` och `~/betteraim.se/`.

## Struktur i repot

```
app/, routes/, …      Laravel 13
docs/                 beslut, regler och utkast
.github/workflows/    deploy.yml – publicerar till Simply via SSH vid push till main
```

## Hemligheter

Inga nycklar eller lösenord i repot – repot är publikt.
- På servern: `~/betteraim/.env` (skapas automatiskt vid första publiceringen, rörs sedan aldrig)
- För publiceringen: GitHub → Settings → Secrets and variables → Actions
  (`SSH_HOST`, `SSH_USER`, `SSH_PRIVATE_KEY`, `DB_PASSWORD`, `MAIL_PASSWORD`)

## E-post

Appens mejl (bekräftelse, glömt lösenord) skickas från `noreply@pangpriser.nu`
via Simplys `websmtp.simply.com`. Mejlinställningarna skrivs till serverns `.env`
vid varje publicering om `MAIL_PASSWORD` finns; annars loggas mejlen.
