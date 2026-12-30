# CR-019 — Ujednačavanje kartica događaja na naslovnoj strani

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-28
**Grana:** `feature/kk-cr-019-homepage-event-cards`
**Osnova:** `241428d212ef244adff867e2ff306273a00f1434` (`feature/kk-cr-018-draft-edit-workflow`)
**Status:** Closed (do 30.12.2026: In Progress)
**Normativno:** KK-BM-001 v1.1.36 BM-PK-15; KK-FS-001 v1.1.36 BR-117 / BR-262; KK-TS-009 v1.0.49; KK-RG-001 v1.1.45 UPDATE

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Nema |
| Upiti, sortiranje, limit tri istaknuta, statusna pravila, rute, kalendar, statistike, manifestacije i detalj događaja | Nijesu mijenjani |
| CR-020 | Odvojen zahtjev. Kasnije lokalno implementiran na `feature/kk-cr-020-featured-waiting-queue` |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom. Nije na `main` |
| Tehnička validacija | Namjenski 7/7 PASS, 83 asercije. Povezana regresija 72 PASS, 527 asercija, isključivo nad `opstinakotor_digital_testing` |
| Baseline greške | Tri testa `CulturalPatch064HomepagePostponedVisibilityTest` potvrđena na polaznom commitu kao postojeći problem fiksnih datuma |
| Pregledačka provjera | Desktop i mobilni prikaz; jedna, dvije i tri istaknute kartice; prazno stanje; horizontalna i kvadratna fotografija |
| Praktična validacija | Vlasnik je 28.12.2026 potvrdio: vizuelni prikaz i navigacija — PASS |
| RG-001 | UPDATE |
| Produkcija | Nije implementirano. Formalni status ostaje In Progress do produkcionog prihvatanja |

## Ponašanje

Istaknuti i naredni događaji na naslovnoj koriste zajedničku Blade komponentu `cultural-calendar.partials.homepage-event-card`. Kartica je kompaktna i horizontalna: fotografija lijevo 96 × 96 px, `object-fit: contain`; desno datum, vrijeme, lokacija i naslov. Tipografija, razmaci, visina i statusne oznake su jednaki. Kartica ne prikazuje opis. Cijela kartica vodi na javni detalj.

Prazno stanje istaknutih događaja prikazuje diskretno tekstualno obavještenje, bez velike fotografije. Desni panel se ne razvlači po visini lijevog panela. Dugi naslovi i lokacije ostaju unutar kartice, bez horizontalnog prelivanja.

Lista za izabrani datum koristi istu komponentu, bez izmjene poslovnog ponašanja te liste. Informativni prikaz Odgođenog na narednim događajima ostaje.

## Testovi

Namjenski: `tests/Feature/Cr019HomepageEventCardsTest.php`. 7/7 PASS, 83 asercije.

Povezana regresija: `CulturalPublicIndexDataSwitchTest`, `Cr014HomepageManifestationsTest`, `CulturalPatch064HomepagePostponedVisibilityTest`, `CulturalCalendarCr001Phase1Test`, `CulturalPublicFallbackImageTest`, `CulturalCalendarCr004BCancelledVisibilityTest`, `Cr015GuestPublicAccessTest` i namjenski CR-019 test. 72 PASS, 527 asercija.

Odvojena evidencija baseline grešaka: na polaznom commitu `241428d212ef244adff867e2ff306273a00f1434`, u odvojenom Git worktree-u i nad izolovanom testnom bazom `opstinakotor_digital_testing`, ista tri testa padaju istim uzrokom:

- `test_expired_planned_sibling_does_not_increase_additional_count`
- `test_postponed_today_and_tomorrow_visible_yesterday_not`
- `test_multi_postponed_nearest_then_next_after_expiry_then_none`

Uzrok: fixture kreira termin `2026-08-09`. Test zamrzava vrijeme na `2026-08-10 12:00:00`, pa je taj fiksni datum istekao. CR-013 odbija kreiranje isteklog termina. Nije regresija CR-019. Ispravka je obavezna prije završne integracije, zajedno sa postojećim problemom `CulturalOccurrenceDomainTest` i `CulturalOccurrenceGeneratorTest`. Poslovna pravila CR-013 se ne mijenjaju.

Puna kolekcija nije pokretana.

## Praktična validacija

Vlasnik je 28.12.2026 potvrdio: vizuelni prikaz i navigacija — PASS.

Status: lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan. Nije na `main`. Nije produkcija. CR-019 ostaje In Progress do produkcionog prihvatanja. CR-020 je odvojen zahtjev.
