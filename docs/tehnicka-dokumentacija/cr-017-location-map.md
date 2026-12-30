# CR-017 — Geografski registar lokacija

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-28
**Grana:** `feature/kk-cr-017-location-geospatial-registry`
**Osnova:** `df14fd6649941e7062b1eabffcb68de34cdbbd52` (`feature/kk-cr-016-moderator-direct-submit`)
**Status:** Closed (do 30.12.2026: In Progress)
**Normativno:** KK-BM-001 v1.1.32 BM-LK-13; KK-FS-001 v1.1.32 BR-390; KK-TS-006 v0.1.4; KK-RG-001 v1.1.40 UPDATE

## Stanje

| Sloj | Stanje |
| --- | --- |
| Poslovno usvajanje | Evidentirano |
| Implementacija | Lokalno implementirano na `feature/kk-cr-017-location-geospatial-registry` |
| Tehnička validacija | Namjenski 13/13 PASS, 92 asercije. Povezana regresija 70/70 PASS, 554 asercije. Vite build PASS |
| Migracija | Kontrolisana migracija lokalne aplikacione baze uspješna. SQL backup i očuvanje podataka potvrđeni |
| Praktična validacija | Vlasnik je 28.12.2026 potvrdio 4/4 PASS |
| Lokalni commit CR-017 | Izvršen ovim odobrenim lokalnim commitom. Nije na `main` |
| Produkcija | Nije implementirano. Formalni status ostaje In Progress do produkcionog prihvatanja |

## Usvojeni obuhvat prve verzije

- Geografski registar lokacija pomoću Leaflet/OpenStreetMap.
- Koordinate postojećih lokacija su opcione.
- Dozvoljen je samo kompletan validan par ili oba polja prazna.
- Urednik bira, pomjera i eksplicitno uklanja marker.
- Izostavljena polja i nedostupna mapa ne brišu postojeće koordinate.
- Posjetilac, uključujući gosta, koristi „Uputstva za dolazak“ na javnom detalju događaja.
- Automatska pretraga adresa, geokodiranje, Google Maps API i geolokacija posjetioca nijesu u obuhvatu.

Postojeća pravila kataloga Lokacija, ručnog naziva, generatora održavanja, manifestacija i ovlašćenja ostaju. CR-018 je kasnije lokalno implementiran, praktično potvrđen 3/3 i lokalno commitovan. CR-019 je kasnije lokalno implementiran, tehnički i praktično validiran i lokalno commitovan.

## Tehnički ugovor

- Kolone `cultural_locations.latitude` i `longitude`: `DECIMAL(10,7)`, nullable.
- Leaflet 1.9.4 učitava se samo na kreiranju i izmjeni kataloške Lokacije.
- Pločice i atribucija: `config/cultural_map.php` / `KK_MAP_*`.
- Podrazumijevani pružalac: `https://tile.openstreetmap.org/{z}/{x}/{y}.png`, uz OSM Tile Usage Policy.
- Javni detalj ne učitava mapu. Navigacija koristi Google Maps URL bez API ključa.
- Ako mapa nije dostupna, ostala polja forme ostaju funkcionalna.

## Validacija

- Namjenski test: `tests/Feature/Cr017LocationGeospatialRegistryTest.php` — 13/13 PASS, 92 asercije.
- Povezana regresija: katalog lokacija, javni detalj, gostujući pristup, javni prikaz održavanja, moderatorska forma termina, javni portal manifestacija, CR-013 — 70/70 PASS, 554 asercije.
- Vite build: PASS.
- Kontrolisana migracija `opstinakotor_digital`: uspješna, uz SQL backup i potvrđeno očuvanje podataka.
- Praktična poslovna validacija vlasnika 28.12.2026:
  1. Učitavanje mape i čuvanje lokacije — PASS.
  2. Povezivanje lokacije sa održavanjem i Google Maps navigacija — PASS.
  3. Uklanjanje koordinata uz očuvanje naziva lokacije — PASS.
  4. Navigacija dostupna neprijavljenom posjetiocu — PASS.
- Ukupno: 4/4 praktičnih testova PASS.

`CulturalOccurrenceDomainTest` i `CulturalOccurrenceGeneratorTest` nijesu dio CR-017 regresije. Na polaznom commitu, u odvojenom worktree-u i nad izolovanom testnom bazom, potvrđeno je da padaju zbog ranijih fiksnih datuma bez zamrzavanja vremena. To je postojeći problem testova, ne regresija CR-017. Ispravka je obavezna prije završne integracije.
