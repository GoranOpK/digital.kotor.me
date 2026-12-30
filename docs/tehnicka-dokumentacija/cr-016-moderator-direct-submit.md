# CR-016 — Direktno slanje događaja na odobrenje sa moderatorske forme kreiranja

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-25
**Grana:** `feature/kk-cr-016-moderator-direct-submit`
**Osnova:** `b1669657ce0c32c43b3599be0e06372a90e2f148` (`feature/kk-cr-015-guest-public-access`)
**Normativno:** KK-BM-001 v1.1.30 BM-MOD-29; KK-FS-001 v1.1.30 BR-389; KK-TS-003 v0.1.37; KK-TS-010 v1.0.42; KK-RG-001 v1.1.37 UPDATE

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Nema |
| Aplikacioni podaci | Nijesu mijenjani |
| Manifestacije | Nijesu mijenjane |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom na grani `feature/kk-cr-016-moderator-direct-submit`. Nije na `main` |
| Tehnička validacija | Namjenski HTTP 13/13 PASS, 114 asercija. Konkurentni 2/2 PASS, 28 asercija. Povezana regresija 147/147 PASS, 1315 asercija, isključivo nad `opstinakotor_digital_testing` |
| Praktična validacija | Vlasnik je potvrdio 2/2 PASS: „Sačuvaj nacrt“ zadržava postojeći tok; „Pošalji na odobrenje“ omogućava direktno slanje sa forme kreiranja |
| RG-001 | UPDATE. CR-016 lokalno commitovan. Dodat CR-017 kao Planned |
| Produkcija | Nije implementirano. Preostaju integracija i produkciono prihvatanje |

## Ponašanje

Moderatorska forma novog događaja ima desno poravnata dugmad „Otkaži“, „Sačuvaj nacrt“ i „Pošalji na odobrenje“. Vizuelni standard dugmadi prati CR-009. „Otkaži“ napušta formu. „Sačuvaj nacrt“ zadržava postojeći tok: čuva nacrt i otvara izmjenu. „Pošalji na odobrenje“ čuva događaj i sva održavanja, po potrebi predlog isticanja, i odmah šalje Uredniku, bez prethodnog prelaska na izmjenu nacrta. Poslije uspješnog slanja prikazuje se potvrda i postojeći zaključani pregled događaja na odobrenju. Nema dodatnog modala ni potvrde.

Moderator nema direktnu objavu. Postojeća forma izmjene nacrta i njena akcija „Pošalji na odobrenje“ ostaju. Urednički tok CR-009 ostaje.

## Tehnička pravila

Zahtjev mora nositi tačno jedan `moderator_action`: `draft` ili `submit`. JS prije isključivanja dugmadi kopira `event.submitter` u skriveno polje i skida `name` sa dugmadi. Nedostajuća, nevažeća ili višestruka akcija ne čuva događaj.

GET forme izdaje jednokratni UUID `create_form_token`. Tokeni žive u postojećoj `cache` tabeli. Zaključavanje koristi postojeću `cache_locks` tabelu preko `Cache::store('database')`. Ključevi su odvojeni od uredničkog CR-009 tokena. Ponovljeni ili konkurentni zahtjev iste forme vraća isti događaj.

Kreiranje događaja, održavanja, predloga isticanja i slanje na odobrenje su jedna transakcija. Slanje koristi postojeći `EventLifecycle::submitForApproval()`. Predlog isticanja se upisuje dok je događaj još nacrt, prije slanja. Autorizacija Moderatora, pripadnost organizatoru, CR-013 vremenska validacija i postojeća pravila slanja ostaju.

Ako slanje ne uspije, ne ostaje događaj, održavanje, predlog isticanja, medijski zapis ni fizički fajl. Uneseni podaci i termini ostaju. Ako preglednik zahtijeva ponovni izbor fotografije, forma to jasno javlja. EV-01, EV-22 i EV-02 idu tek poslije uspješnog commita.

## Testovi

- `tests/Feature/Cr016ModeratorDirectSubmitHttpTest.php`
- `tests/Feature/Cr016ModeratorDirectSubmitConcurrencyTest.php`
- `tests/Support/cr016_moderator_direct_submit_concurrency.php`

Namjenski HTTP testovi pokrivaju čuvanje nacrta, direktno slanje ispravnog događaja, slanje sa više održavanja i predlogom isticanja, neuspješno slanje bez djelimičnih zapisa, čišćenje uploadovane fotografije poslije rollbacka, zaštitu od duplog zahtjeva, nevažeću akciju, neovlašćenog korisnika, istekle termine, ažuriranje CR-011 indikatora, postojeće slanje sa izmjene nacrta i očuvanje CR-009 uredničkog toka.

Vlasnik je potvrdio praktičnu validaciju 2/2 PASS. CR-016 ostaje In Progress. Lokalno je commitovan. Nije na `main`. Nije produkcija. Nije formalno zatvoren.
