# CR-009 — Direktno objavljivanje događaja kod Urednika

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-24
**Grana:** `feature/kk-cr-009-direct-publish`
**Osnova:** `7fd0c1a870b164717a339f356d938851d9c80503`
**Normativno:** KK-BM-001 v1.1.8 BM-UR-18; KK-FS-001 v1.1.8 BR-382; KK-TS-003 v0.1.23 §4.3 / §15; KK-TS-010 v1.0.26 §10.7.0; KK-CR-REG-001 v0.23

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Ciljana korekcija slanja `editor_action` | Izvršena 2026-12-23 |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom na grani `feature/kk-cr-009-direct-publish`. Nije na `main` |
| Tehnička validacija | Izvršena 2026-12-23; korekcija ponovo tehnički i preglednički provjerena. Testovi nijesu ponovo pokretani 2026-12-24 |
| Praktična poslovna validacija | Vlasnik je 2026-12-24 potvrdio uspješan rad „Sačuvaj nacrt“ i „Objavi događaj“ poslije korekcije `editor_action` |
| Produkcija | Nije implementirano. Nije formalno zatvoren |

## Ponašanje

Urednička forma kreiranja ima desno poravnata dugmad „Otkaži“, „Sačuvaj nacrt“ i „Objavi događaj“. „Sačuvaj nacrt“ čuva Događaj u statusu U pripremi i otvara izmjenu. „Objavi događaj“ kreira Događaj, upisuje pripremljena Održavanja i objavljuje u jednoj transakciji, zatim otvara objavljeni Događaj. Prethodno čuvanje nacrta nije obavezno. Kasnija objava sačuvanog nacrta sa izmjene ili liste ostaje. Validacija nacrta ostaje labava. Objava prolazi postojeći `publishDirectly` uslov: naslov, aktivna kategorija, najmanje jedno Održavanje, `organizer_id` null i status nacrta.

Neuspješna objava ne ostavlja Događaj, Održavanje ni nerefenciranu fotografiju. Uneseni podaci i pripremljeni termini ostaju. Ako preglednik zahtijeva ponovni izbor fotografije, forma to jasno javlja. EV-01 i EV-06 idu tek poslije uspješnog commita cijele operacije. Moderator ostaje nepromijenjen. CR-008 je kasnije lokalno implementiran na posebnoj grani i ne mijenja CR-009 tok čuvanja i objave. CR-009 nema novu migraciju.

## Dijagnostikovani uzrok i korekcija (2026-12-23)

Praktična provjera je pokazala da klik na „Objavi događaj“ može sačuvati Događaj kao nacrt. Događaj 16 „Test direktne objave CR-009“ ostao je u statusu nacrta. HTTP testovi su prolazili jer su slali `editor_action=publish` direktno, bez pregledničkog slanja forme.

Uzrok: JS na `submit` odmah isključuje oba submit dugmeta. Preglednik tada izostavlja kliknuto dugme, pa zahtjev stiže bez `editor_action`. `CulturalEventEntryStoreRequest::prepareForValidation()` je nedostajući parametar automatski postavljao na `draft`.

Korekcija:

- Prije isključivanja dugmadi JS kopira vrijednost `event.submitter` u skriveno polje `editor_action`.
- Poslije kopiranja dugmad gube `name`, da zahtjev nosi tačno jednu vrijednost `editor_action`.
- Zaštita od dvostrukog klika ostaje: dugmad se i dalje isključuju na slanju.
- Server zahtijeva eksplicitno `draft` ili `publish`.
- Automatski fallback na `draft` kada parametar nedostaje ili nije važeći je uklonjen.
- Nedostajući, nevažeći ili višestruki `editor_action` daje grešku validacije i ne čuva Događaj.
- Poslije greške validacije uneseni podaci i pripremljeni termini ostaju. Obavještenje o ponovnom izboru fotografije ostaje.

## Zaštita od ponovljenog zahtjeva

GET forme izdaje jednokratni UUID token. Token, pending i consumed zapisi žive u postojećoj `cache` tabeli. Zaključavanje koristi postojeću `cache_locks` tabelu preko `Cache::store('database')`. Ponovljeni ili konkurentni zahtjev iste forme vraća isti Događaj i ne kreira drugi zapis, dodatna Održavanja, fotografiju ni duplu istoriju. Dvije forme sa istim sadržajem dobijaju dva tokena i mogu kreirati dva Događaja. CSRF i isključivanje dugmadi ostaju, ali nijesu jedina zaštita.

## Testovi

- `tests/Feature/Cr009DirectPublishHttpTest.php`
- `tests/Feature/Cr009DirectPublishConcurrencyTest.php`
- `tests/Support/cr009_direct_publish_concurrency.php`

Prva tehnička validacija prije korekcije: namjenski HTTP testovi 11/11 PASS, 71 asercija. Konkurentni MySQL testovi: 2/2 PASS, 25 asercija. Fokusirani skup CR-009, CR-005 konkurencija, CR-006, CR-007 i CR-010: 131/131 PASS, 935 asercija. Puna kolekcija: 4296 testova, 4219 PASS, 54 BASELINE FAIL, 23 preskočena. Skup od 54 neuspjela testa poklapa se sa prethodnom evidencijom od 4283 testa. Nijedan nije iz Kalendara kulture. `npm run build` PASS (vite 7.1.6; `app-CxWI5KZa.css`, `app-BJN9wHLa.js`). `git diff --check` čist.

Poslije korekcije: namjenski HTTP testovi 15/15 PASS, 105 asercija. Konkurentni MySQL testovi: 2/2 PASS, 25 asercija. Povezani funkcionalni, autorizacioni i konkurentni testovi CR-009, CR-005 konkurencija, CR-006, CR-007, CR-010, urednički nacrt, korice, PATCH-063 i KK-BUG-005: 129/129 PASS, 1011 asercija. `git diff --check` čist.

Preglednička provjera 2026-12-23 na `http://localhost:8000`: „Sačuvaj nacrt“ šalje tačno jedan `editor_action=draft` i otvara ID 17 u statusu U pripremi. „Objavi događaj“ šalje tačno jedan `editor_action=publish` i otvara ID 18 u statusu Objavljen; javna stranica je dostupna. Neuspješna objava bez termina vraća formu, čuva unos i ne ostavlja Događaj. Poslije greške dugmad su ponovo aktivna; dopuna termina i ponovno slanje objavljuju ID 20. Objava bez naslova čuva pripremljeni termin 29.12.2026. Događaj 16 ostaje netaknut, status nacrt. Izbor fotografije u Cursor pregledniku nije bio dostupan; HTTP test i dalje potvrđuje obavještenje o ponovnom izboru.

Korekcija zahtijeva stvarno pregledničko slanje. HTTP testovi sami nijesu dovoljni jer mogu poslati `editor_action` bez JS toka.

Vlasnik projekta je 2026-12-24 potvrdio uspješnu praktičnu validaciju „Sačuvaj nacrt“ i „Objavi događaj“ poslije posljednje korekcije `editor_action`. Ta potvrda pokriva te dvije akcije. Nije formalno zatvaranje CR-009 i nije produkciono prihvatanje.

CR-009 ostaje In Progress. Lokalno je implementiran, tehnički validiran, praktično potvrđen u navedenom obuhvatu i lokalno commitovan. Nije na `main`. Nije produkcija. Nije formalno zatvoren. CR-007 i CR-010 ostaju In Progress. CR-010 je lokalno commitovan. CR-008 je lokalno implementiran i lokalno commitovan na grani `feature/kk-cr-008-featured-proposal`.
