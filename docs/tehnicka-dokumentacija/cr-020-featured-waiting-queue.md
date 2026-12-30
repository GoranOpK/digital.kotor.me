# CR-020 — Red čekanja za isticanje događaja

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-29
**Grana:** `feature/kk-cr-020-featured-waiting-queue`
**Osnova:** `8a70e97aa88d060f703c22cc570424c828e2bf24` (`feature/kk-cr-019-homepage-event-cards`)
**Status:** Closed (do 30.12.2026: In Progress)
**Normativno:** KK-BM-001 v1.1.40 BM-PK-47; KK-FS-001 v1.1.40 BR-392; KK-TS-003 v0.1.45; KK-TS-009 v1.0.52; KK-TS-010 v1.0.50; KK-TS-012 v1.0.16; KK-RG-001 v1.1.49 UPDATE

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena, uključujući dinamički prioritet i objedinjeno odobravanje objave i predloga isticanja |
| Migracija | Aditivna tabela `cultural_featured_queue_entries`. Aditivne kolone `featured_approved_at` i `featured_approved_by`. Završna dopuna nema novu migraciju |
| Aplikaciona baza | Obje lokalne CR-020 migracije uspješno izvršene, uz backup i očuvanje postojećih uredničkih odluka |
| `featured` | Ostaje jedini izvor stvarnog javnog isticanja |
| Moderatorski predlog | Ostaje odvojen. Na događaju na odobrenju odluka o predlogu ide zajedno sa objavom |
| CR-019 javni prikaz | Nije mijenjan |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom. Nije na `main` |
| Tehnička validacija | Vidi odjeljak Testovi |
| Praktična validacija | Vlasnik je 29.12.2026 potvrdio: sva četiri završna scenarija PASS. Prethodno: automatska preraspodjela i naknadno prihvatanje moderatorskog predloga PASS |
| Baseline greške | Dva activity testa potvrđena na polaznom commitu kao postojeći problem CR-013 |
| RG-001 | UPDATE |
| Produkcija | Nije implementirano. Formalni status ostaje In Progress do produkcionog prihvatanja |

## Ponašanje

Objava sa odabranim isticanjem više se ne blokira zbog popunjenog limita. Ostaje eksplicitna objava bez isticanja. Obavezni modal limita za ovaj tok se ne prikazuje.

Brojanje zauzetih mjesta i podobnost prate javni prikaz: objavljen događaj sa neisteklim planiranim održavanjem. Nacrt i događaj na odobrenju ne zauzimaju mjesto i ne ulaze u red prije objave. Odobreno isticanje nacrta prikazuje se kao „Isticanje odobreno“, ne kao javno „Istaknut“.

Svi podobni događaji sa važećom uredničkom odlukom o isticanju rangiraju se zajedno. Redosljed:

1. Najbliži neistekli planirani datum održavanja.
2. Vrijeme održavanja.
3. Vrijeme originalne uredničke odluke.
4. ID događaja.

Prva tri su istaknuta, svi ostali na čekanju. Raniji kandidat automatski može premjestiti događaj nižeg prioriteta sa isticanja na čekanje. Automatski prelaz i obično čuvanje sadržaja ne mijenjaju vrijeme ni aktera originalne uredničke odluke. Automatski povratak na isticanje ne zahtijeva novu uredničku odluku. Ručno uklanjanje isticanja, uklanjanje iz reda i gubitak podobnosti prekidaju odluku.

Originalna odluka čuva se na događaju u `featured_approved_at` i `featured_approved_by`. Član reda čuva isto vrijeme i aktera odluke. Događaj ne može istovremeno biti istaknut i u redu.

Backfill postojećih odluka koristi pouzdane istorijske podatke: član reda, Evidencija aktivnosti nakon posljednjeg poništenja, prihvaćeni predlog isticanja. Ako akter nije pouzdan, ostaje NULL. Nedostajuće vrijeme koristi dokumentovani rezervni kriterijum: `queued_at`, zatim `featured_decision_at` prihvaćenog predloga, zatim `first_published_at`, zatim `updated_at`, zatim `created_at`. Istorijske uredničke akcije se ne izmišljaju. Obuhvaćeni su nacrti i događaji na odobrenju sa odobrenim isticanjem.

Zadatak `cultural-calendar:process-event-lifecycle` usklađuje podobnost i ponovo rangira kandidate. Izmjena relevantnog održavanja takođe ponovo rangira. Javne GET rute ne mijenjaju bazu. `FeaturedLimitGuard` drži zajednički ključ `kk:cultural-featured-limit` do završetka stvarne spoljne transakcije i oslobađa ga nakon commit-a, rollback-a ili izuzetka.

Kada događaj na odobrenju ima moderatorski predlog isticanja koji čeka odluku, Urednik na pregledu i na listi ima:

1. **Odobri sa isticanjem** — prihvata predlog, objavljuje događaj i rangira sve podobne kandidate.
2. **Odobri bez isticanja** — odbija predlog i objavljuje događaj bez isticanja.
3. **Vrati na doradu** — postojeće ponašanje; predlog ostaje.

Odluka o isticanju, objava i ponovno rangiranje izvršavaju se u jednoj transakciji. Ako objava ne uspije, predlog ostaje na čekanju i nema djelimične odluke. Obično **Odobri** bez objedinjene odluke se odbija dok predlog čeka. Bez otvorenog predloga ostaju postojeće akcije. Naknadno odlučivanje o isticanju već objavljenog događaja ostaje dostupno. CR-012 pravila za istekli događaj na odobrenju ostaju: nema odobrenja, ostaje odbijanje.

Poruka poslije objave razlikuje **Istaknut** i **Na čekanju**.

Kontrolna tabla Urednika, lista, detalj i javne kartice zadržavaju postojeći vizuelni prikaz. Korisničke poruke prate stvarni ishod rangiranja.

Evidencija aktivnosti: TS12-EV-07 urednička odluka o isticanju, TS12-EV-08 ručno uklanjanje isticanja, TS12-EV-24 prihvatanje predloga, TS12-EV-25 odbijanje predloga, TS12-EV-27 ulazak u red, TS12-EV-28 uklanjanje iz reda, TS12-EV-29 automatsko isticanje iz reda, TS12-EV-30 gubitak podobnosti, TS12-EV-31 automatsko premještanje sa isticanja na čekanje. Sistemska promocija nije nova urednička odluka.

## Migracije lokalne aplikacione baze

1. `2026_12_28_140000_create_cultural_featured_queue_entries_table` izvršena 28.12.2026. Backup: `C:\Users\goran.admin\digital.kotor.me\backups\opstinakotor_digital-pre-cr020-20261228-135923-complete.sql`.
2. `2026_12_28_150000_add_featured_approval_to_cultural_event_entries_table` izvršena 29.12.2026. Backup: `C:\Users\goran.admin\digital.kotor.me\backups\opstinakotor_digital-pre-cr020-approval-20261229-085947-complete.sql`.
3. Postojeće uredničke odluke o isticanju su očuvane. Ručno uklonjeno isticanje nije ponovo aktivirano.
4. Postojeće migracije nijesu mijenjane. Završna dopuna nema novu migraciju.
5. Produkcija nije u ovom koraku.

## Testovi

Namjenski završne dopune: `tests/Feature/Cr020UnifiedApprovalHttpTest.php`. 11/11 PASS, 88 asercija.

Postojeći namjenski CR-020: `tests/Feature/Cr020FeaturedWaitingQueueTest.php` i `tests/Feature/Cr020FeaturedWaitingQueueConcurrencyTest.php`.

Povezana regresija: CR-008, CR-008-NALAZ-OTKAZAN, CR-009, CR-010, CR-011, CR-012, CR-018, CR-019, limit isticanja, lifecycle, arhiviranje i namjenski CR-020 testovi. Zajedno sa namjenskim testovima završne dopune: 200/200 PASS, 1632 asercije. Povezana regresija bez novih namjenskih testova: 189/189 PASS, 1544 asercije.

Odvojena evidencija baseline grešaka: na polaznom commitu `8a70e97aa88d060f703c22cc570424c828e2bf24`, u odvojenom Git worktree-u i nad izolovanom testnom bazom `opstinakotor_digital_testing`, ista dva testa padaju istim uzrokom:

- `CulturalActivityEmitterEventTest::test_published_direct_edit_unpublished_delete_archive_autofinish`
- `CulturalActivityEmitterIdentityCoverageTest::test_mf06_system_archive`

Uzrok: fixture kreira isteklo održavanje. CR-013 odbija kreiranje isteklog termina porukom „Održavanje kojem je vrijeme isteklo nije dozvoljeno.“ Nije regresija CR-020. Ispravka je obavezna prije završne integracije, zajedno sa postojećim problemom `CulturalOccurrenceDomainTest`, `CulturalOccurrenceGeneratorTest` i tri testa `CulturalPatch064HomepagePostponedVisibilityTest`. Poslovna pravila CR-013 se ne mijenjaju.

Puna kolekcija nije pokretana.

## Praktična validacija

Vlasnik je 29.12.2026 potvrdio: sva četiri završna scenarija PASS. Prethodno istog dana: automatska preraspodjela i naknadno prihvatanje moderatorskog predloga PASS.

Status: lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan. Nije na `main`. Nije produkcija. CR-020 ostaje In Progress do produkcionog prihvatanja.
