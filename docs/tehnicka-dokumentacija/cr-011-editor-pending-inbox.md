# CR-011 — Indikator predmeta za Urednika

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-25
**Grana:** `feature/kk-cr-011-editor-pending-inbox`
**Osnova:** `6b98902c3d57ceb0f494f29753f710ffdc842259` (`feature/kk-cr-008-featured-proposal`)
**Normativno:** KK-BM-001 v1.1.13 BM-PK-44; KK-FS-001 v1.1.13 BR-384; KK-TS-010 v1.0.30; KK-TS-009 v1.0.36; KK-TS-003 v0.1.27; KK-CR-REG-001 v0.28; KK-RG-001 v1.1.24 KEEP

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Nije potrebna |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom na grani `feature/kk-cr-011-editor-pending-inbox`. Nije na `main` |
| Tehnička validacija | CR-011 10/10 PASS, 89 asercija nakon navigacione korekcije. Povezana regresija 47/47 PASS, 472 asercije |
| Preglednička provjera | Desktop i mobilni prikaz potvrđeni na `http://127.0.0.1:8000`, uključujući širine 1920, 1440, 1280, 1024, 768 i 390 px i klik na cijeli red kategorije |
| Praktična poslovna validacija | Vlasnik je 2026-12-25 potvrdio 4/4 PASS |
| RG-001 | KEEP. Nema nove projektne skraćenice |
| Produkcija | Nije implementirano. Nije formalno zatvoren |

Istorijski zapis od 2026-12-25 ostaje: tada je tehnička validacija bila izvršena, a praktična poslovna validacija nije bila izvršena. Tadašnji namjenski testovi imali su 88 asercija, prije navigacione korekcije.

## Ponašanje

Urednik vidi ukupan broj predmeta koji čekaju njegovo postupanje pored stavke „Urednički portal“ na javnom kalendaru i pored stavke „Kontrolna tabla“ u uredničkom portalu. Iste stavke u mobilnom meniju prikazuju isti broj. Indikator je vidljiv samo ulozi `kk_admin`. Kada je zbir nula, indikator se ne prikazuje.

Klik na broj otvara kompaktan pregled kategorija sa nazivom, brojem i linkom na filtriranu listu. Cijeli red kategorije je klikabilan, sa diskretnom strelicom desno i hover/focus stanjem, na desktopu i u mobilnom meniju. Desktop panel ostaje iznad sadržaja stranice, tako da je cijeli red dostupan za klik. Kategorije sa nulom se ne prikazuju. Klik na naziv navigacione stavke zadržava postojeću funkcionalnost.

Šest kategorija:

1. Događaji na odobrenju — `pending_approval`
2. Manifestacije na odobrenju — `pending_approval`
3. Zahtjevi za organizatora — `submitted`
4. Zahtjevi za moderatora — `submitted`
5. Predlozi izmjena događaja — `pending_review` na objavljenom događaju
6. Predlozi isticanja — `featured_proposal_status=pending` na nacrtu, događaju na odobrenju ili objavljenom događaju, osim događaja na odobrenju podobnog za odbijanje (CR-012)

Isti događaj koji čeka odobrenje i odluku o isticanju računa se kao dva predmeta. Nacrti bez predloga, završeni zahtjevi i predmeti koji ne zahtijevaju postupanje Urednika ne ulaze u zbir. DU-03 ostaje na Kontrolnoj tabli i nije dio navigacionog zbira.

Kontrolna tabla zadržava DU-01–DU-05 i dobija DU-06 Manifestacije na odobrenju i DU-07 Predlozi isticanja. Navigacioni indikator i kartice koriste `CulturalEditorPendingInbox`.

Brojanje se izvršava pri učitavanju stranice, samo za Urednika. Nema novih tabela, migracija, pozadinskih provjera ni novih frontend biblioteka.

## Odvojena evidencija CR-008

Predlozi isticanja na otkazanim i arhiviranim događajima ne ulaze u zbir CR-011, jer ti ekrani nemaju uredničku odluku o predlogu. CR-011 nije mijenjao CR-008.

**CR-008-NALAZ-OTKAZAN, 2026-12-25:** serverska odluka o predlogu isticanja otkazanog događaja sada se odbija. CR-011 zbir i filtrirana lista i dalje isključuju predloge o kojima se više ne može odlučivati. Korekcija je lokalno commitovana. Detalj: `cr-008-nalaz-otkazan.md`.

## Testovi

Namjenski testovi: `tests/Feature/Cr011EditorPendingInboxTest.php`, isključivo nad `opstinakotor_digital_testing`. Poslije navigacione korekcije: 10/10 PASS, 89 asercija. Povezana regresija: `CulturalEditorialDashboardTest`, `CulturalCalendarNavigationButtonsTest`, `CulturalModeratorUxNavigationTest`, `Cr008FeaturedProposalHttpTest`, `Cr008FeaturedProposalConcurrencyTest`: 47/47 PASS, 472 asercije. Puna kolekcija nije ponovo pokretana.

Ovi automatski testovi nijesu praktična poslovna validacija vlasnika.

## Preglednička provjera

Desktop i mobilni prikaz potvrđeni su na lokalnoj aplikaciji. Klik na cijeli red kategorije otvara odgovarajuću filtriranu listu na javnom kalendaru i u uredničkom portalu, na desktopu i u mobilnom meniju. Ova preglednička provjera nije praktična poslovna validacija vlasnika.

## Praktična poslovna validacija

Vlasnik je 2026-12-25 potvrdio praktičnu poslovnu validaciju CR-011: **4/4 PASS**.

1. Klik na cijeli red kategorije u padajućem meniju otvara odgovarajuću filtriranu listu.
2. Dva događaja na odobrenju i jedan predlog isticanja daju ukupan broj 3.
3. Odbijanjem predloga isticanja indikator se smanjuje sa 3 na 2.
4. Odobravanjem i objavljivanjem događaja indikator se smanjuje sa 2 na 1.

Status ostaje lokalni In Progress. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije na `main`. Nije produkcija. Nije formalno zatvoren. RG-001 = KEEP.
