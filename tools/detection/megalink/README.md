# Prototyp: avläsning av Megalink-skärm (luftpistol 10 m)

Fotot är av den elektroniska tavlans skärm, inte av en papperstavla. Megalink har redan
räknat ut träffarna; skärmen ritar dem som gröna ringar (senaste skottet rött).
Kör `python3 megalink.py` i den här mappen.

Metod:
1. Spegeln (svart/brun, Ø59,5 mm) hittas på färg → grovt centrum och skala.
2. Förfinas med de tunna ringlinjerna på det vita (ring 6–3), längs vinklar som undviker siffrorna.
3. Markörerna hittas på färg (grön/gul, röd) och delas med Hough-cirklar när de överlappar.
4. Poäng: heltal enligt ISSF (kulkanten Ø4,5 mm), decimal 11 − d/8 (d = avstånd i mm).

Resultat 2026-12-27 mot Megalinks egna värden:
- serie.jpg: 10/10 markörer, decimaler inom ±0,1–0,3, summa 62 (Megalink 63).
- prov.jpg (bländning, mörkare spegel): 11 markörer (1 falsk), sämre skala.
