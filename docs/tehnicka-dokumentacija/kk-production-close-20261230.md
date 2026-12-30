# Kalendar kulture — završno produkcijsko prihvatanje 30.12.2026

**Poslednje ažuriranje:** 2026-12-30
**Feature ID:** FT-001

Vlasnik je 30.12.2026 izričito prihvatio produkcijski paket CR-005–CR-020. Svih šesnaest zahtjeva u KK-CR-REG-001 prelazi iz `In Progress` u `Closed`. Produkcijske podatke u ovom zapisu saopštio je vlasnik. Pri izradi zapisa produkciji nije pristupano i testovi nijesu ponavljani.

## 1. Prihvaćeno stanje

| Stavka | Stanje |
| --- | --- |
| Prihvaćeni HEAD | `f35454202174b11b62865590f328eac655b206b9` |
| Usklađenost | Lokalni `main`, GitHub i produkcija bili su usklađeni na tom HEAD-u. |
| KK-SEC-001 | Integrisan kroz PR #111. Produkcijski prihvaćen 29.12.2026. |
| CR-005–CR-020 | Integrisani kroz PR #112 sa grane `integrate/kk-cr-005-020`. |
| Deploy | Produkcijski deploy je izvršen. |
| Migracije | Svih sedam novih migracija evidentirano je kao izvršeno u batchu 116. |
| KK testovi | 1421/1421 PASS, 8813 asercija (integraciona validacija 29.12.2026). |
| Regresija | Nema novih regresija u odnosu na prethodno validirani baseline. Puna regresija 29.12.2026: 4530 testova, 4482 PASS, 24 failed, 8 errors, 16 skipped, 53198 asercija. Preostali neuspjesi nijesu testovi Kalendara kulture. |

Migracije u batchu 116:

1. `2026_12_16_140000_add_manual_period_to_cultural_manifestations`
2. `2026_12_22_120000_add_lifecycle_version_to_cultural_occurrences`
3. `2026_12_24_090000_add_featured_proposal_to_cultural_event_entries`
4. `2026_12_25_104000_add_rejection_to_cultural_event_entries`
5. `2026_12_28_090000_add_coordinates_to_cultural_locations_table`
6. `2026_12_28_140000_create_cultural_featured_queue_entries_table`
7. `2026_12_28_150000_add_featured_approval_to_cultural_event_entries_table`

Uz paket su kroz PR #112 u produkciju ušle i povezane korekcije koje su čekale isti talas: KK-BUG-003, KK-BUG-005, KK-UX-NAV, KK-PAST-OCC, KK-AUTH-EDITOR-SUBMIT, CR-008-NALAZ-OTKAZAN, KK-AUTH-MF-SUBMIT, KK-COVER-IMAGE-PRESENTATION i ispravke vremenski zavisnih KK testova. One ostaju zasebne evidencijske oznake.

## 2. KK-PROD-TEST-DATA

**Status:** izvršeno i kontrolno validirano 30.12.2026.

### 2.1 Priprema

Vlasnik je 29.12.2026 potvrdio da na produkciji nema stvarnih događaja. Dana 30.12.2026 urađen je READ-ONLY inventar. Produkcijski strani ključevi odgovarali su analizi, relevantne tabele bile su InnoDB, nije bilo triggera, a mediji nijesu imali legacy veze. Vlasnik je odobrio obuhvat od 79 redova kanonskog modela.

Za taj obuhvat pripremljena je jednokratna SQL skripta sa transakcijom, provjerom ID-jeva i automatskim rollback-om. Čuvana je van Git repozitorijuma. Prije produkcijskog čišćenja prošla je 27/27 scenarija na izolovanim lokalnim MySQL 9.3 i MariaDB 10.11 bazama i provjerena je kroz lokalni phpMyAdmin 5.2.3. Skripta nije obuhvatala legacy događaje. Ponovljeno čišćenje poslije oporavka izvršeno je postupkom opisanim u §2.3.

### 2.2 Incident i oporavak

**Prijava i nalazi**

- Vlasnik je prijavio nestanak svih podataka iz produkcione baze nakon prvog pokušaja čišćenja testnih podataka.
- Pregledani SQL fajl sadržao je aktivni poziv režima `TRAJNO_OBRISI`, iako je u zaglavlju opisivao podrazumijevani režim provjere sa `ROLLBACK`-om.
- U pregledanom sadržaju nije pronađena direktna naredba za brisanje kompletne baze, korisnika ili prijava na konkurse.
- Tačan uzrok prijavljenog nestanka svih podataka nije utvrđen. Ovim zapisom se ne utvrđuje da je konkretna SQL naredba obrisala kompletnu bazu.
- Naknadna provjera servera pokazala je `general_log = OFF` i `log_bin = OFF`.

**Oporavak**

Baza je vraćena importom postojećeg backupa. Nakon oporavka potvrđeno je sljedeće stanje:

| Kontrola nakon oporavka | Rezultat |
| --- | --- |
| Tabele | 106 |
| Korisnici | 92 |
| Konkursi | 4 |
| Prijave | 35 |
| Aktuelni događaji | 17 |
| Održavanja | 35 |
| Manifestacije | 2 |
| Referencijalne veze | Provjereno je 14 veza, bez utvrđenih nepravilnosti u provjerenom obuhvatu. |
| Funkcionalnost | Vlasnik je praktično potvrdio funkcionalnost konkursa i Kalendara kulture. |

### 2.3 Uklonjeni testni podaci

Ponovljeno čišćenje izvršeno je pojedinačnim ciljanim `DELETE` naredbama, uz međukontrole broja redova i provjere zavisnosti.

| Podaci | Uklonjeno | Obuhvat iz odobrenog inventara |
| --- | --- | --- |
| Legacy događaji | 13 | nije bio dio inventara kanonskog modela |
| Događaji | 17 | ID 4–17, 19, 20, 21 |
| Održavanja | 35 | ID 6–40 |
| Manifestacije | 2 | ID 5, 6 |
| Medijski zapisi | 2 | ID 1, 2 |
| Veze oznaka | 9 | veze odobrenih događaja |
| Testni newsletter zapisi | 14 | prioritetne izmjene ID 1–14, `pending` / `event_cancelled` |
| **Ukupno** | **92** | |

Uklonjene su i dvije fizičke testne fotografije. Uklanjanje 13 legacy redova ne mijenja status stavke B3: fizički DROP tabele `cultural_events` ostaje odložen.

### 2.4 Završna kontrola

Završna kontrola potvrdila je nepromijenjene kontrolne brojeve zaštićenih podataka i uklanjanje svih 92 odobrena testna reda.

| Kontrola | Rezultat |
| --- | --- |
| Tabele | 106 |
| Korisnici | 92 |
| Konkursi | 4 |
| Prijave | 35 |
| Zakazani zadaci | Svih osam prethodno pauziranih zadataka vraćeno je u aktivno stanje. |

## 3. KK-PROD-ARCHIVE

**Status:** vlasnik je 30.12.2026 potvrdio uspješnu produkcijsku provjeru automatskog arhiviranja.

Prethodno je lifecycle cron padao sa greškom `php: command not found`. Zadatak `cultural-calendar:process-event-lifecycle` ispravljen je na Plesk tip **Run a PHP script**, skripta `digital.kotor.me/artisan`, PHP 8.3.38, interval svakih 15 minuta. Run Now je tada završio 14 održavanja i arhivirao 15 događaja, a baza je potvrdila 15 događaja `archived` i 2 `published`. Ti brojevi odnose se na testne podatke prije čišćenja.

## 4. GD

Vlasnik je potvrdio da GD na produkciji podržava JPEG, PNG i WebP.

## 5. KK-BUG-001

- **Funkcionalni javni pristup uploadovanoj fotografiji:** potvrđen od vlasnika.
- **Tehnički tip i odredište simboličkog linka `public/storage`:** nijesu potvrđeni, jer Tinker provjera nije dala upotrebljiv rezultat.

Izostanak rezultata provjere ne znači da je simbolički link neispravan. Posebna potvrda Content-Type zaglavlja i dostupnosti podrazumijevanih fotografija na produkciji nije evidentirana.

## 6. Granice prihvatanja

Prihvatanje paketa ne mijenja stvarni obuhvat ranijih provjera. Neizvršene praktične provjere ostaju neizvršene i nijesu PASS:

- CR-007: preostali scenariji generatora, uključujući desktop i mobilni prikaz u poslovnom toku.
- CR-010: vlasnička potvrda svakog pojedinačnog modala.
- CR-013: scenariji van praktično potvrđena 3/3.
- CR-008-NALAZ-OTKAZAN: praktična validacija nije izvršena.
- CR-014: kompletno skrivanje prazne sekcije potvrđeno je automatskim testom.
- KK-AUTH-MF-SUBMIT: moderatorsko slanje i serverska autorizacija provjereni su automatski.
- KK-COVER-IMAGE-PRESENTATION: vertikalna uploadovana fotografija nije bila dostupna.
- KK-UX-NAV i CR-015: praktična prijava običnog registrovanog korisnika nije izvršena.
- Naslovni kalendar: vlasnička vizuelna provjera iz §0c testne evidencije nije izvršena.

## 7. Preostale stavke

| Stavka | Stanje |
| --- | --- |
| B3 | Fizički DROP tabele `cultural_events` i legacy shell ostaju odloženi. |
| MED-I4B | Finalni vizuelni resursi kategorija i MF placeholder ostaju odloženi. |
| `cultural_media` cleanup | Čišćenje zastarjelih kolona ostaje odloženo. |
| ADMIN-AUDIT-02 | Test gap administracije, non-blocking. |
| ADMIN-AUDIT-04 | Prazan `admin/media` direktorijum, non-blocking. |
| KK-PDF-MODERATOR | Javni PDF uputstva nije zamijenjen. Zamjena samo uz odobrenje vlasnika. |
| KK-BUG-001-OKRUZENJE | Tehnički tip i odredište simboličkog linka ostaju nepotvrđeni. Neispravnost linka nije utvrđena. |
| Incident čišćenja | Tačan uzrok prijavljenog nestanka svih podataka nije utvrđen. Poznate činjenice i kontrole nakon oporavka evidentirane su u §2.2. |
| Baseline testovi | 32 postojeća neuspjeha van Kalendara kulture. |
| Lokalni GD | Sedam GD testova i dalje traži procesno učitavanje GD u lokalnom CLI okruženju. |

## 8. Čitanje ranijih zapisa

Važeće statusne napomene u KK-BM-001, KK-FS-001 i tehničkim specifikacijama usklađene su sa ovim prihvatanjem. Zapisi u tematskim dokumentima, testnoj evidenciji i istoriji izmjena koji navode „In Progress“, „nije na `main`“ ili „nije produkcija“ sačuvani su kao istorija stanja prije 30.12.2026. Rezultati testova u njima ostaju nepromijenjeni.
