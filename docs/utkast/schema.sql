-- UTKAST från Supabase-versionen. Skrivs om till Laravel-migrationer (PostgreSQL på Simply).
-- auth.users och RLS-policyer ersätts av Laravels users-tabell och behörighet i koden.

-- BetterAim: grundschema
-- Skottkoordinater är sanningen (se docs/beslut.md #2).

-- ============================================================
-- Profiler
-- ============================================================
create table public.profiles (
  id            uuid primary key references auth.users(id) on delete cascade,
  display_name  text not null,
  club          text,
  created_at    timestamptz not null default now()
);

-- ============================================================
-- Katalog: tavlor och grenar (läses av alla, ändras av admin)
-- ============================================================
create table public.targets (
  id                    text primary key,          -- t.ex. 'issf_25m_precision'
  name                  text not null,
  -- Ringar från högsta poäng och utåt: [{"score":10,"diameter_mm":50}, ...]
  rings                 jsonb not null,
  inner_ten_diameter_mm numeric,                   -- inre tia (X), om den finns
  notes                 text
);

create table public.disciplines (
  id          text primary key,                    -- t.ex. 'standardpistol'
  name        text not null,
  category    text not null check (category in ('sport', 'nationell')),
  target_id   text not null references public.targets(id),
  distance_m  numeric not null,
  description text,
  active      boolean not null default true
);

-- En gren består av ett eller flera moment, t.ex. standardpistol 150 s / 20 s / 10 s
create table public.discipline_stages (
  discipline_id   text not null references public.disciplines(id) on delete cascade,
  ord             int  not null,
  name            text not null,
  series_count    int  not null,
  shots_per_series int not null,
  time_limit_s    numeric,                         -- null = ingen tidsgräns
  primary key (discipline_id, ord)
);

-- ============================================================
-- Skyttens data
-- ============================================================
create table public.sessions (
  id              uuid primary key default gen_random_uuid(),
  user_id         uuid not null references auth.users(id) on delete cascade,
  discipline_id   text not null references public.disciplines(id),
  kind            text not null check (kind in ('training', 'competition')),
  started_at      timestamptz not null default now(),
  location        text,
  caliber_mm      numeric not null,                -- t.ex. 5.6 (.22), 9.0
  notes           text,
  created_at      timestamptz not null default now()
);
create index sessions_user_idx on public.sessions(user_id, started_at desc);

create table public.series (
  id            uuid primary key default gen_random_uuid(),
  session_id    uuid not null references public.sessions(id) on delete cascade,
  ord           int  not null,
  stage_ord     int,                               -- vilket moment i grenen
  time_limit_s  numeric,
  notes         text,                              -- skyttens egen känsla, t.ex. "ryckte"
  confirmed_at  timestamptz,                       -- satt när skytten godkänt träffarna
  unique (session_id, ord)
);

create table public.shots (
  id          uuid primary key default gen_random_uuid(),
  series_id   uuid not null references public.series(id) on delete cascade,
  ord         int  not null,
  x_mm        numeric not null,                    -- från tavlans centrum, + höger
  y_mm        numeric not null,                    -- från tavlans centrum, + upp
  score       int,                                 -- härlett, kan räknas om
  inner_ten   boolean not null default false,
  source      text not null default 'manual'
              check (source in ('manual', 'auto', 'auto_corrected')),
  confidence  real,                                -- detekteringens säkerhet 0–1
  t_s         numeric,                             -- tid i serien, om känd
  unique (series_id, ord)
);

-- Tillfälliga bilder (se docs/beslut.md #2)
create table public.series_images (
  id                  uuid primary key default gen_random_uuid(),
  series_id           uuid not null references public.series(id) on delete cascade,
  storage_path        text not null,
  expires_at          timestamptz not null default now() + interval '30 days',
  share_for_training  boolean not null default false,
  created_at          timestamptz not null default now()
);

-- ============================================================
-- Behörighet (Row Level Security)
-- ============================================================
alter table public.profiles          enable row level security;
alter table public.targets           enable row level security;
alter table public.disciplines       enable row level security;
alter table public.discipline_stages enable row level security;
alter table public.sessions          enable row level security;
alter table public.series            enable row level security;
alter table public.shots             enable row level security;
alter table public.series_images     enable row level security;

-- Katalogen är läsbar för alla inloggade
create policy "katalog läsbar" on public.targets           for select to authenticated using (true);
create policy "katalog läsbar" on public.disciplines       for select to authenticated using (true);
create policy "katalog läsbar" on public.discipline_stages for select to authenticated using (true);

-- Egen profil
create policy "egen profil" on public.profiles
  for all to authenticated
  using (id = auth.uid()) with check (id = auth.uid());

-- Egna sessioner
create policy "egna sessioner" on public.sessions
  for all to authenticated
  using (user_id = auth.uid()) with check (user_id = auth.uid());

-- Serier, skott och bilder via ägd session
create policy "egna serier" on public.series
  for all to authenticated
  using (exists (select 1 from public.sessions s
                 where s.id = series.session_id and s.user_id = auth.uid()))
  with check (exists (select 1 from public.sessions s
                 where s.id = series.session_id and s.user_id = auth.uid()));

create policy "egna skott" on public.shots
  for all to authenticated
  using (exists (select 1 from public.series se join public.sessions s on s.id = se.session_id
                 where se.id = shots.series_id and s.user_id = auth.uid()))
  with check (exists (select 1 from public.series se join public.sessions s on s.id = se.session_id
                 where se.id = shots.series_id and s.user_id = auth.uid()));

create policy "egna bilder" on public.series_images
  for all to authenticated
  using (exists (select 1 from public.series se join public.sessions s on s.id = se.session_id
                 where se.id = series_images.series_id and s.user_id = auth.uid()))
  with check (exists (select 1 from public.series se join public.sessions s on s.id = se.session_id
                 where se.id = series_images.series_id and s.user_id = auth.uid()));

-- Skapa profil automatiskt vid registrering
create function public.handle_new_user() returns trigger
language plpgsql security definer set search_path = public as $$
begin
  insert into public.profiles (id, display_name)
  values (new.id, coalesce(new.raw_user_meta_data->>'display_name', split_part(new.email, '@', 1)));
  return new;
end $$;

create trigger on_auth_user_created
  after insert on auth.users
  for each row execute function public.handle_new_user();
