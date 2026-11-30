-- Grenkatalog. VERIFIERA alla mått och tider mot SvSF:s regelverk innan skarp drift.

-- ISSF 25 m precisionstavla: tian 50 mm, varje ring +50 mm, inre tia 25 mm
insert into public.targets (id, name, rings, inner_ten_diameter_mm, notes) values
('issf_25m_precision', 'ISSF 25 m precisionstavla',
 '[{"score":10,"diameter_mm":50},{"score":9,"diameter_mm":100},{"score":8,"diameter_mm":150},
   {"score":7,"diameter_mm":200},{"score":6,"diameter_mm":250},{"score":5,"diameter_mm":300},
   {"score":4,"diameter_mm":350},{"score":3,"diameter_mm":400},{"score":2,"diameter_mm":450},
   {"score":1,"diameter_mm":500}]'::jsonb,
 25, 'Verifiera mått');

insert into public.disciplines (id, name, category, target_id, distance_m, description) values
('standardpistol', 'Standardpistol', 'sport', 'issf_25m_precision', 25,
 '4 serier à 5 skott på vardera 150 s, 20 s och 10 s');

insert into public.discipline_stages (discipline_id, ord, name, series_count, shots_per_series, time_limit_s) values
('standardpistol', 1, '150 s', 4, 5, 150),
('standardpistol', 2, '20 s',  4, 5, 20),
('standardpistol', 3, '10 s',  4, 5, 10);

-- TODO: lägg till fler grenar (Henrik fyller i):
--   Sport:     precision, snabbskjutning, sportpistol, grovpistol, fripistol, luftpistol
--   Nationell: precision, militär snabbmatch (mil-snabb), fält, PPC, ...
