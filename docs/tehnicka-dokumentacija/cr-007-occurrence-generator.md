# CR-007 — Unaprijeđeni generator održavanja

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-22
**Grana:** `feature/kk-cr-007-occurrence-generator`
**Osnova:** `37968373a75d3f117d55ab97a70892a3e6cb6491`
**Normativno:** KK-BM-001 v1.1.4 BM-TR-21; KK-FS-001 v1.1.4 BR-380; KK-TS-004 v0.1.14 §16; KK-CR-REG-001 v0.19

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena i lokalno commitovana kao `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb` |
| Tehnička validacija | Izvršena 2026-12-22 |
| Praktična poslovna validacija | Vlasnik je 29.12.2026 prihvatio dosadašnji obuhvat. Preostali funkcionalni scenariji pokriveni automatskim testovima. Neizvršene praktične provjere nijesu PASS |
| Produkcija | Nije implementirano |

## Ponašanje

Jedan `OccurrenceGenerator` služi Moderatoru i Uredniku na kreiranju i izmjeni. Pregled ne upisuje. Potvrda na izmjeni upisuje cijeli skup u jednoj transakciji i čuva ranija održavanja. Na kreiranju i izmjeni „Dodaj više termina“ otvara generator „Raspored održavanja“. Potvrđeni raspored se dodaje u privremenu tabelu i ne briše ranije dodata održavanja. Uredničko kreiranje koristi istu tabelu i dozvoljava pojedinačno dodavanje, izmjenu i uklanjanje pripremljenih termina. Konačno čuvanje događaja i održavanja ostaje jedna transakcija. Moderatorska forma ima jedno dugme „Sačuvaj nacrt“. Urednička forma lokalno koristi „Otkaži“, „Sačuvaj nacrt“ i „Objavi događaj“.

Broj održavanja je broj pojedinačnih termina. Ako broj nije djeljiv brojem dnevnih termina, posljednji datum ima samo potreban broj termina, redom definisanih termina. Krajnji datum pravi sva odgovarajuća održavanja u periodu. Više od 100 odbija cijelu operaciju.

Nema migracije. Javni PDF nije zamijenjen.

## Testovi

- `tests/Feature/Cr007OccurrenceGeneratorTest.php`
- `tests/Feature/Cr007OccurrenceGeneratorHttpTest.php`
- `tests/Feature/Cr007OccurrenceGeneratorConcurrencyTest.php`
- `tests/Feature/Cr007CalendarGeneratorStartDateTest.php`
- `tests/Support/cr007_occurrence_concurrency.php`

Praktični scenariji su u `cultural-calendar-test-checklist.md`. Potvrđeni koraci ostaju u stvarnom obuhvatu. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju. Preostali funkcionalni scenariji: urednička izmjena, bioskopski 9/10/21, pregled i korekcija, ponovno generisanje — pokriveni automatskim testovima, uključujući nova HTTP pokrića. Desktop i mobilni prikaz u poslovnom toku nije praktično provjeren i nije PASS. CR-007 ostaje In Progress. Lokalno je commitovan kao `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb`. Nije na `main`. Nije produkcija. CR-008 nije implementiran. CR-009 je lokalno implementiran i lokalno commitovan. CR-010 je lokalno implementiran i lokalno commitovan kao `7fd0c1a870b164717a339f356d938851d9c80503`.
