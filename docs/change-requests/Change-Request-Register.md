# Digital Kotor
# Change Request Register
## Modul: Kalendar kulture

**Oznaka dokumenta:** KK-CR-REG-001
**Status dokumenta:** AKTIVAN
**Verzija:** 0.65
**Datum:** 2026-12-31

---

# Svrha

Change Request Register predstavlja centralni registar svih odobrenih poslovnih zahtjeva koji zahtijevaju izmjenu implementacije.

Functional Specification definiše željeno ponašanje sistema.

Change Request Register evidentira odobrene zahtjeve za usklađivanje implementacije sa usvojenom specifikacijom.

---

# Pravila

Svaki Change Request dobija jedinstveni identifikator:

* CR-001
* CR-002
* …

Identifikator se ne mijenja i ne ponovo koristi.

Statusi:

* Planned
* In Progress
* Implemented
* Verified
* Closed
* Cancelled

Procjena uticaja može uključivati:

* UI
* Backend
* Database
* Permissions
* Documentation
* Performance

Svaki odobreni poslovni zahtjev koji zahtijeva izmjenu implementacije mora biti evidentiran u Change Request Register-u i dobiti jedinstveni CR identifikator prije početka razvoja.

---

# Registar

| ID | Naziv | FS Referenca | Prioritet | Procjena uticaja | Status |
| -- | ----- | ------------ | --------- | ---------------- | ------ |
| CR-001 | KK-IS-001 Faza 1 — Usklađenje postojećeg javnog UI | KK-FS-001 → §5.1–§5.3, BR-261–BR-264 | Medium | UI, Backend | Implemented |
| CR-002 | KK-IS-001 Faza 2 — Mjesečni filter i klik treće statistike | KK-FS-001 → §5.2 / BR-263; KK-TS-009 §3.2 | Medium | UI, Backend | Implemented |
| CR-003 | KK-IS-001 Faza 2 — Filteri Pretrage i pregleda (`q` / `category` / `location`) | KK-FS-001 → BR-257 / BR-107–108; KK-TS-009 §3.3 | Medium | UI, Backend | Implemented |
| CR-004A | KK-IS-001 Faza 3 — Javni status badge (Predstoji / U toku / Završen / Otkazan) | KK-FS-001 → BR-114; KK-TS-009 §7.1; PO-CR4A-01…05 | Medium | UI, Backend | Implemented |
| CR-004B | KK-IS-001 Faza 3 — Javni prikaz otkazanih događaja | KK-FS-001 → BR-270–BR-274; BR-001/114/116; KK-TS-009 §7.2; PO-CR4B-01…10 | Medium | UI, Backend | Implemented |
| CR-005 | Kombinovani period manifestacije | KK-BM-001 v1.1.0 BM-MF-05, BM-MF-24–BM-MF-28; KK-FS-001 v1.1.0 BR-096, BR-378, BR-379; KK-TS-005 v0.1.8. Lokalno commitovan kao `658bfc5da32d48251e2a1ff751bc1b01c77a9e8d`. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend, Database | Closed |
| CR-006 | Objedinjena moderatorska forma događaja i održavanja | KK-BM-001 v1.1.3 BM-DG-14; KK-FS-001 v1.1.3 BR-374–BR-376; KK-TS-003 v0.1.18; KK-TS-004 v0.1.13. Kreiranje koristi tabelu, modal i jedno dugme „Sačuvaj nacrt“. Lokalno commitovan kao `37968373a75d3f117d55ab97a70892a3e6cb6491`. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend | Closed |
| CR-007 | Unapređenje generatora održavanja | KK-BM-001 v1.1.41 BM-TR-21; KK-FS-001 v1.1.41 BR-380; KK-TS-004 v0.1.14 §16. Lokalno implementiran, tehnički validiran i lokalno commitovan kao `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb`. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju. Preostali funkcionalni scenariji pokriveni automatskim testovima. Neizvršene praktične provjere nijesu PASS. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend | Closed |
| CR-008 | Predlaganje i određivanje isticanja događaja | KK-BM-001 v1.1.11 BM-PK-43; KK-FS-001 v1.1.11 BR-381. Lokalno implementiran, tehnički validiran, praktično potvrđen 13/13 i lokalno commitovan na `feature/kk-cr-008-featured-proposal`. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend, Permissions, Database | Closed |
| CR-009 | Direktno objavljivanje događaja kod Urednika | KK-BM-001 v1.1.8 BM-UR-18; KK-FS-001 v1.1.8 BR-382. Lokalno implementiran, tehnički validiran, praktično potvrđen za „Sačuvaj nacrt“ i „Objavi događaj“ i lokalno commitovan. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend | Closed |
| CR-010 | Odgađanje održavanja sa određivanjem novog termina | KK-BM-001 v1.1.41 BM-TR-22; KK-FS-001 v1.1.41 BR-383; KK-TS-004 v0.1.19 §17. Lokalno implementiran, tehnički validiran i lokalno commitovan kao `7fd0c1a870b164717a339f356d938851d9c80503`. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju. Preostali funkcionalni scenariji pokriveni postojećim automatskim testovima. Potvrda pojedinačnih modala nije izvršena i nije PASS. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend, Database | Closed |
| CR-011 | Indikator predmeta za Urednika | KK-BM-001 v1.1.13 BM-PK-44; KK-FS-001 v1.1.13 BR-384. Lokalno implementiran, tehnički validiran, praktično potvrđen 4/4 i lokalno commitovan na `feature/kk-cr-011-editor-pending-inbox`. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend | Closed |
| CR-012 | Odbijanje događaja kojima je isteklo vrijeme održavanja | KK-BM-001 v1.1.15 BM-ST-12; KK-FS-001 v1.1.15 BR-385. Lokalno implementiran, tehnički validiran, praktično potvrđen 5/5 i lokalno commitovan na `feature/kk-cr-012-reject-expired-events`. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend, Database | Closed |
| CR-013 | Zabrana održavanja u prošlosti | KK-BM-001 v1.1.17 BM-TR-23, BM-ST-13; KK-FS-001 v1.1.17 BR-386. Lokalno implementiran, tehnički validiran, praktično potvrđen 3/3 i lokalno commitovan na `feature/kk-cr-013-occurrence-expiry-guard`. Preostali scenariji su automatski, a ne praktično provjereni. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend | Closed |
| CR-014 | Naslovni prikaz aktuelnih i najavljenih manifestacija | KK-BM-001 v1.1.23 BM-PK-45; KK-FS-001 v1.1.23 BR-387. Poslovno usvojeno 2026-12-17. Lokalno implementiran, tehnički validiran i lokalno commitovan na `feature/kk-cr-014-homepage-manifestations`. Vlasnik je prihvatio kompaktan horizontalni prikaz. Praktična provjera uploadovane naslovne fotografije manifestacije: PASS. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend | Closed |
| CR-015 | Javni pregled Kalendara kulture bez prijave | KK-BM-001 v1.1.28 BM-PK-46; KK-FS-001 v1.1.28 BR-388. KK-PROVJERA-GOST je riješen kroz ovaj zahtjev. Lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan na `feature/kk-cr-015-guest-public-access`. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend, Permissions | Closed |
| CR-016 | Direktno slanje događaja na odobrenje sa moderatorske forme kreiranja | KK-BM-001 v1.1.30 BM-MOD-29; KK-FS-001 v1.1.30 BR-389. Lokalno implementiran, tehnički validiran, praktično potvrđen 2/2 i lokalno commitovan na `feature/kk-cr-016-moderator-direct-submit`. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend | Closed |
| CR-017 | Geografski registar lokacija | KK-BM-001 v1.1.32 BM-LK-13; KK-FS-001 v1.1.32 BR-390. Leaflet/OpenStreetMap, opcione koordinate postojećih lokacija, izbor markera od strane Urednika i Google Maps navigacija za posjetioce. Automatska pretraga adresa nije u obuhvatu prve verzije. Lokalno implementiran, tehnički validiran, praktično potvrđen 4/4 i lokalno commitovan na `feature/kk-cr-017-location-geospatial-registry`. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | Medium | UI, Backend, Database | Closed |
| CR-018 | Reorganizacija forme za uređivanje nacrta događaja | KK-BM-001 v1.1.34 BM-MOD-30, BM-UR-19; KK-FS-001 v1.1.34 BR-391. Za Urednika i Moderatora. Redosljed: podaci događaja, vrijeme održavanja, isticanje, upravljanje nacrtom. Čuvanje izmjena i slanje na odobrenje, odnosno objavljivanje prema postojećim ovlašćenjima, bez nepotrebnih međukoraka. Lokalno implementiran, tehnički validiran, praktično potvrđen 3/3 i lokalno commitovan na `feature/kk-cr-018-draft-edit-workflow`. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | Medium | UI, Backend, Permissions | Closed |
| CR-019 | Ujednačavanje kartica događaja na naslovnoj strani | KK-BM-001 v1.1.36 BM-PK-15; KK-FS-001 v1.1.36 BR-117, BR-262. Istaknuti događaji koriste isti kompaktni horizontalni prikaz kao naredni događaji. Zajednička komponenta. Limit, sortiranje i poslovna logika ostaju. Lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan na `feature/kk-cr-019-homepage-event-cards`. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | Medium | UI | Closed |
| CR-020 | Red čekanja za isticanje događaja | KK-BM-001 v1.1.40 BM-PK-47; KK-FS-001 v1.1.40 BR-392. Lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan na `feature/kk-cr-020-featured-waiting-queue`. Vlasnik je 29.12.2026 potvrdio: sva četiri završna scenarija PASS. Obje lokalne migracije uspješne. Produkcijski prihvaćen 30.12.2026 (PR #112, `f3545420`) | High | UI, Backend, Database | Closed |
| CR-021 | Automatsko arhiviranje manifestacija sa automatskim periodom | KK-BM-001 v1.1.49 BM-MF-05, BM-MF-06, BM-MF-13, BM-MF-32–BM-MF-35; KK-FS-001 v1.1.49 BR-096, BR-097, BR-192, BR-203, BR-204, BR-268, BR-304, BR-387, BR-395–BR-398. Lokalno implementiran na `feature/cr-021-automatic-manifestation-archive`. Vlasnik je 31.12.2026 prihvatio lokalnu validaciju. Produkcijski prihvaćen 31.12.2026 (PR #116, `0e8c4522`). KK kolekcija 1518/1518 PASS, konkurentni MySQL testovi 60/60 PASS. Produkcijska tabela manifestacija prije deploya: 0 zapisa. Deploy uspješan. Vlasnik je potvrdio da naslovna strana, javni spisak manifestacija i urednički pregled rade. Detaljni scenariji arhiviranja provjereni su lokalno, bez kreiranja testnih podataka na produkciji. Nema migracije. | High | UI, Backend | Closed |

## Produkcijsko prihvatanje CR-005–CR-020

Vlasnik je 30.12.2026 izričito prihvatio produkcijski paket CR-005–CR-020. Status svih šesnaest zahtjeva: **In Progress → Closed**.

* Integracija kroz PR #112; prihvaćeni HEAD `f35454202174b11b62865590f328eac655b206b9`. KK-SEC-001 je prethodno integrisan kroz PR #111.
* Svih sedam novih migracija izvršeno je u batchu 116.
* KK testovi 1421/1421 PASS, 8813 asercija. Nema novih regresija u odnosu na prethodno validirani baseline.
* KK-PROD-TEST-DATA: Izvršeno i kontrolno validirano 30.12.2026: uklonjena 92 testna reda (13 legacy događaja, 17 događaja, 35 održavanja, 2 manifestacije, 2 medijska zapisa, 9 veza oznaka, 14 testnih newsletter zapisa) i dvije fizičke testne fotografije. Završna kontrola: 106 tabela, 92 korisnika, 4 konkursa, 35 prijava. Svih osam prethodno pauziranih zakazanih zadataka ponovo je aktivno. Nakon prvog pokušaja čišćenja vlasnik je prijavio nestanak svih podataka iz produkcione baze. Tačan uzrok nije utvrđen; naknadna provjera pokazala je `general_log = OFF` i `log_bin = OFF`. Baza je vraćena importom postojećeg backupa i provjerena, a vlasnik je praktično potvrdio funkcionalnost konkursa i Kalendara kulture. Ponovljeno čišćenje izvršeno je pojedinačnim ciljanim `DELETE` naredbama, uz međukontrole. Završna kontrola potvrdila je nepromijenjene kontrolne brojeve zaštićenih podataka i uklanjanje svih 92 odobrena testna reda.
* KK-PROD-ARCHIVE: Vlasnik je 30.12.2026 potvrdio uspješnu produkcijsku provjeru automatskog arhiviranja.
* GD: Vlasnik je potvrdio da GD na produkciji podržava JPEG, PNG i WebP.
* KK-BUG-001: Funkcionalni javni pristup uploadovanoj fotografiji na produkciji potvrdio je vlasnik 30.12.2026. Tehnički tip i odredište simboličkog linka nijesu potvrđeni, jer Tinker provjera nije dala upotrebljiv rezultat. Izostanak rezultata ne znači da je link neispravan.
* Neizvršene praktične provjere ostaju neizvršene i nijesu PASS. Detalji: `docs/tehnicka-dokumentacija/kk-production-close-20261230.md`.

---

## KK-SEC-002 — povezana bezbjednosna korekcija

Nije Change Request. Vlasnik je 30.12.2026 usvojio pravila i plan. Moderator povezuje, uklanja i premješta samo događaje aktivnog organizatora u manifestacijama istog organizatora. Mješovitim vezama upravlja urednik, a postojeće veze ostaju netaknute. Dok manifestacija ima povezan tuđi događaj u statusu Nacrt ili Na odobrenju, njen period mijenja samo urednik.

* Status: **PRODUCTION ACCEPTED.** Vlasnik je 30.12.2026 formalno prihvatio KK-SEC-002 na produkciji (PR #114, `6dcfa3261f425d91f5606f7e424a486082bf818c`).
* Grana `fix/kk-sec-002-manifestation-link-authorization`. Nema migracije.
* Namjenski testovi 83/83 PASS, 1148 asercija (39 autorizacionih, 19 za zaštitu perioda i 25 konkurentnih MySQL). Planirana regresija prije dopune o periodu 232/232 PASS, 1920 asercija. Lokalna validacija KK kolekcije 1504/1504 PASS, 9961 asercija. Lokalna provjera moderatorskog i uredničkog toka u pregledaču: PASS. Osnovni rad produkcije je potvrđen. Detaljne autorizacione praktične provjere izvršene su lokalno i nijesu ponovljene na produkciji.
* BM-MF-29–BM-MF-31, BR-393, BR-394. Detalji: `docs/tehnicka-dokumentacija/kk-sec-002-manifestation-link-authorization.md`.
* Zaseban nalaz o autorizaciji izmjene sadržaja i otkazivanja manifestacije ostaje otvoren.

---

# CR-001

### Naziv

KK-IS-001 Faza 1 — Usklađenje postojećeg javnog korisničkog interfejsa.

### Referenca

KK-FS-001 → §5.1–§5.3, BR-261–BR-264; KK-TS-009; KK-IS-001 Faza 1.

### Opis

Usklađivanje postojećeg javnog UI sa usvojenim odlukama (terminologija „Pretraga i pregled“, Hero, istaknuti max 3 + neutralno prazno stanje, klikabilne kartice Danas/Ove sedmice, label izabranog mjeseca, lista ispod kalendara max 3, „Prikaži sve događaje“).

**Van obuhvata CR-001 (Scope Freeze):** mjesečni filter i klik treće kartice — prebačeno na CR-002.

### Razlog

Implementacija nije bila u potpunosti usklađena sa usvojenim BM/FS/KK-TS-009 za početnu stranicu.

### Prioritet

Medium

### Procjena uticaja

* UI
* Backend

### Status

**Implemented** (commit `613dc00`, 2026-08-01).

---

# CR-002

### Naziv

KK-IS-001 Faza 2 — Mjesečni filter i klik treće statističke kartice.

### Referenca

KK-FS-001 → §5.2 / BR-263; BM-PK-22; KK-TS-009 §3.2 / §5.3; KK-IS-001 Faza 2.

### Opis

Treća statistička kartica (Izabrani mjesec) postaje klikabilna i otvara „Pretragu i pregled“ sa query parametrom:

`month=YYYY-MM`

(npr. `/kalendar-kulture/pregled-dogadjaja?month=2026-08`).

Usvojena pravila:

* broj na kartici i lista = **isti skup** (objavljeni događaji koji se preklapaju sa mjesecom; **bez** ograničenja „samo od danas“);
* prioritet filtera (bez kombinovanja): `date` → `week_start`+`week_end` → `month`;
* naslov stranice ostaje „Pretraga i pregled“; podnaslov/aktivni filter: „Izabrani mjesec: …“;
* nevalidan `month` se ignoriše (bez greške; standardna stranica).

### Razlog

CR-001 je namjerno odgodio mjesečni filter. BM-PK-22 / BR-263 / KK-TS-009 zahtijevaju klikabilnost treće kartice; CR-002 zatvara taj jaz u okviru KK-IS-001 Faze 2.

### Prioritet

Medium

### Procjena uticaja

* UI
* Backend

### Status

**Implemented** (2026-08-01).

### Implementacija

* Dokumentacioni commit: `d01c6d0` (KK-TS-009 / KK-IS-001 v1.0.1; ugovor za `month`).
* Implementacioni commit: `c5d396f` (`feat(cultural-calendar): implement CR-002 month filter`).
* Isporuka: klik treće statističke kartice → `month=YYYY-MM`; mjesečni overlap filter; prioritet `date` → `week_start`/`week_end` → `month` (bez kombinovanja); nevalidan `month` se bezbjedno ignoriše; broj na kartici i lista koriste isti skup događaja; podnaslov „Izabrani mjesec: …“.
* Testiranje: `29 passed (121 assertions)` (`CulturalCalendarCr001Phase1Test` + `CulturalCalendarCr002MonthFilterTest`).
* Bez migracija; bez novih ruta; bez izmjena modela.

---

# CR-003

### Naziv

KK-IS-001 Faza 2 — Filteri na stranici „Pretraga i pregled“ (`q` / `category` / `location`).

### Referenca

KK-FS-001 → BR-257, BR-107, BR-108; BM-PK-06, BM-PK-07, BM-PK-18; KK-TS-009 §3.3; KK-IS-001 §9.2.1; PO-CR3-01 … PO-CR3-08.

### Opis

Na postojećoj stranici „Pretraga i pregled“ (`cultural-calendar.events`) uvesti ne-datumske filtere u granicama postojećeg modela:

* URL parametri: `q`, `category`, `location` (PO-CR3-01);
* tekstualna pretraga `q` po `naslov`, `opis`, `lokacija` — ne po kategoriji/statusu/datumima/… (PO-CR3-02);
* kategorija: dropdown iz `CulturalEvent::CATEGORIES` (PO-CR3-03);
* lokacija: dropdown jedinstvenih objavljenih lokacija, A–Z, bez praznih (PO-CR3-04);
* datumski prioritet neizmijenjen (`date` → `week_*` → `month` → default); ne-datumski AND sa aktivnim datumskim mehanizmom (PO-CR3-05);
* aktivni filteri sa ×; „Poništi sve filtere“ → `/kalendar-kulture/pregled-dogadjaja` (PO-CR3-06);
* filter zona: tekst, kategorija, lokacija, Pretraži — GET forma, bez AJAX/auto-submit; datumski filteri van zone (PO-CR3-07);
* forma odražava URL; persistence kroz pretragu, paginaciju i `back` (PO-CR3-08).

**Van obuhvata:** Manifestacija; Oznake; migracije; izmjene modela; nove rute; AJAX.

### Razlog

CR-002 zatvorio je mjesečni datumski ulaz. Preostali dio KK-IS-001 Faze 2 / PO-TS9-04A (pretraga, kategorija, lokacija, filter UI, reset) zahtijeva usklađivanje implementacije sa usvojenim BM/FS/TS.

### Prioritet

Medium

### Procjena uticaja

* UI
* Backend

### Status

**Implemented** (2026-08-01).

### Implementacija

* Dokumentacioni commit: `fc35132` (`docs: prepare CR-003 filter documentation`; KK-TS-009 / KK-IS-001 v1.0.2; PO-CR3-01…08).
* Implementacioni commit: `595045a` (`feat(cultural-calendar): implement CR-003 event filters`).
* Isporuka:
  * tekstualna pretraga `q` (naslov, opis, lokacija);
  * filter `category` (dropdown `CulturalEvent::CATEGORIES`);
  * filter `location` (dropdown jedinstvenih objavljenih lokacija);
  * AND logika ne-datumskih filtera;
  * kombinovanje sa jednim aktivnim datumskim mehanizmom (`date` → `week_*` → `month` → default);
  * GET filter forma (Pretraži; bez AJAX/auto-submit);
  * aktivni filteri; uklanjanje pojedinačnog filtera (×); „Poništi sve filtere“;
  * očuvanje URL stanja, paginacije (`withQueryString`) i `back` konteksta.
* Testiranje: `41 passed (194 assertions)` (`CulturalCalendarCr001Phase1Test` + `CulturalCalendarCr002MonthFilterTest` + `CulturalCalendarCr003FiltersTest`).
* Bez migracija; bez novih ruta; bez izmjena modela.

---

# CR-004A

### Naziv

KK-IS-001 Faza 3 — Javni status badge (Predstoji / U toku / Završen / Otkazan).

### Referenca

KK-FS-001 → BR-114; BM-PK-13; KK-TS-009 §7.1; KK-IS-001 §9.3 / §9.3.1; PO-CR4A-01 … PO-CR4A-05.

### Opis

Na javnom portalu uvesti jedinstveni status badge događaja:

* javna stanja: **Predstoji**, **U toku**, **Završen**, **Otkazan** (PO-CR4A-01);
* interni statusi (`draft` / Na odobrenju / `published` / `archived`) ne prikazuju se građanima;
* `cancelled` → **Otkazan** (apsolutni prioritet);
* **Odgođen** ostaje isključivo status Održavanja — nije javni status Događaja;
* Predstoji / U toku / Završen = izračunata stanja (ne statusi baze), prema pravilima PO-CR4A-03 (`datum_od` / `datum_do` / `vrijeme` / `vrijeme_do`; vremenska zona aplikacije);
* prikaz na: Početna, Pretraga i pregled, Arhiva događaja, Detalji događaja (PO-CR4A-02);
* kartice: badge u gornjem desnom uglu fotografije; Detalji: ispod naslova (PO-CR4A-04);
* jedinstven tekst, badge i logika na svim prikazima;
* ako se status ne može pouzdano odrediti, badge se ne prikazuje (PO-CR4A-05).

**Van obuhvata:** novi statusi baze; migracije; Odgođen kao status Događaja; Održavanja / Oznake / Manifestacije UI; izmjena kriterijuma Arhive (BM-DG-04); redizajn van PO-CR4A-04; proširenje javne dostupnosti statusa `cancelled` (to je CR-004B); javna dostupnost internog statusa `archived` nije dio CR-004A ni CR-004B.

### Razlog

BM-PK-13 / BR-114 zahtijevaju jasan prikaz statusa na javnom portalu. CR-004A formalizuje izračunata javna stanja i jedinstveni badge u okviru KK-IS-001 Faze 3, bez izmjene lifecycle Događaja.

### Prioritet

Medium

### Procjena uticaja

* UI
* Backend

### Status

**Implemented** (2026-08-01).

### Implementacija

* Dokumentaciona priprema: `614706c` (`docs: prepare CR-004A public event status badges`).
* Implementacija: `0f73240` (`feat(cultural-calendar): implement CR-004A public status badges`).
* Testovi: `65 passed (266 assertions)` (`CulturalEventPublicStatusTest` + `CulturalCalendarCr004APublicStatusTest` + regresija CR-001/CR-002/CR-003).
* Datum statusnog usklađenja: 2026-08-01.
* Isporuka:
  * metoda `CulturalEvent::publicStatus()` (ključ / labela / CSS klasa; `null` kada status nije pouzdan — PO-CR4A-05);
  * zajednički Blade partial `cultural-calendar/partials/public-status-badge.blade.php`;
  * badge na Početnoj (istaknuti / naredni / događaji dana), Pretrazi i pregledu, Arhivi i Detaljima;
  * Unit i Feature testovi;
  * bez migracija i bez izmjene šeme baze;
  * bez izmjene javne dostupnosti statusa kroz query-je i rute (`published` ostaje ulazni skup).

---

# CR-004B

### Naziv

KK-IS-001 Faza 3 — Javni prikaz otkazanih događaja.

### Referenca

KK-FS-001 → BR-270–BR-274; BR-001, BR-114, BR-116; BM-PK-13; BM-DG-05 / BR-063 (prava — bez izmjene); KK-TS-009 §7.2 / §8; KK-IS-001 §9.3 / §9.3.2; PO-CR4B-01 … PO-CR4B-10.

### Opis

Proširiti javnu dostupnost otkazanih događaja na portalu (CR-004A je uveo badge, ali nije mijenjao query dostupnosti):

* otkazani događaj ostaje javno dostupan; interni status ostaje `cancelled` (PO-CR4B-01);
* do planiranog termina prikaz na aktivnim javnim površinama: početnoj, kalendaru, događajima dana, narednim događajima, Pretrazi i pregledu, Detaljima i direktnom URL-u (PO-CR4B-02);
* ne prikazuje se među Istaknutim; flag „Istaknut“ se ne mijenja — samo isključenje iz javnog prikaza (PO-CR4B-03);
* nakon isteka planiranog termina otkazani događaj zadržava interni status `cancelled`, prikazuje se u portalnoj Arhivi na osnovu datuma i u javnom prikazu ostaje označen statusom „Otkazan“ (PO-CR4B-04);
* portalna Arhiva je javna vremenska površina i ne podrazumijeva promjenu internog statusa u `archived`;
* na Detaljima fiksno sistemsko obavještenje (PO-CR4B-05); badge ostaje (CR-004A);
* bez novih filtera, URL parametara ili search moda (PO-CR4B-06);
* **Odgođen** nije dio CR-004B (PO-CR4B-07);
* prava otkazivanja: postojeća BR-063 / BM-DG-05 — bez novih pravila (PO-CR4B-08);
* CR-004B ne mijenja BR-065 ni BM-DG-04 i ne uvodi javnu dostupnost internog statusa `archived`. Buduća implementacija lifecycle prelaza `cancelled → archived` zahtijeva zasebno rješenje za trajno očuvanje informacije o otkazivanju (PO-CR4B-09).

**Van obuhvata:** Odgođen; promjena termina; održavanja; manifestacije; novi modeli/migracije/tabele; Faza 4 / Faza 5; izmjena BR-065 / BM-DG-04; javna dostupnost internog statusa `archived`; prelaz `cancelled → archived`; izmjena flaga Istaknut; novi filteri / URL parametri.

### Razlog

BM-PK-13 / BR-114 zahtijevaju prikaz otkazanih na portalu. CR-004A isporučuje badge; CR-004B usklađuje javni skup dostupnosti i portalni prikaz, bez izmjene internog lifecycle-a.

### Prioritet

Medium

### Procjena uticaja

* UI
* Backend

### Status

**Implemented** (2026-08-07). Administrativni closeout 2026-08-17.

### Implementacija

* Dokumentaciona priprema: `c6aad0b` (`docs(calendar): prepare CR-004B cancelled event visibility`).
* Implementacija: `d0ccfe1` (`feat(calendar): implement CR-004B cancelled event visibility`).
* Kanonski runtime cutover: `ebf6903` (`refactor(calendar): remove legacy public runtime`) — ponašanje zadržano na `CulturalEventEntry` / `CulturalOccurrence`.
* Test: `tests/Feature/CulturalCalendarCr004BCancelledVisibilityTest.php`.
* Kasnija odluka PO-6A09 / BR-286 proširuje archive lifecycle; **ne** superseduje CR-004B.
* Bez izmjene poslovnog zahtjeva, implementation scope-a i V1 closeout-a u ovom administrativnom closeout-u.

---

# CR-007

### Naziv

Unapređenje generatora održavanja.

### Referenca

KK-BM-001 BM-TR-21; KK-FS-001 BR-380; KK-TS-004 §16.

### Opis

Jedan generator za Moderatora i Urednika, na kreiranju i izmjeni nacrta. Pregled ne upisuje. Potvrda na izmjeni upisuje cijeli skup u jednoj transakciji i čuva ranija održavanja. Broj održavanja je tačan broj pojedinačnih termina. Najviše 100. Nema migracije.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran, tehnički validiran i lokalno commitovan kao `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb`. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju. Preostali funkcionalni scenariji pokriveni su automatskim testovima. Neizvršene praktične provjere nijesu evidentirane kao PASS. Nije na `main`. Nije produkcija. Nije zatvoren.

---

# CR-008

### Naziv

Predlaganje i određivanje isticanja događaja.

### Referenca

KK-BM-001 BM-PK-43; KK-FS-001 BR-381. Trenutno ponašanje ostaje BM-PK-15 / BR-117.

### Opis

Urednik može odrediti isticanje već pri kreiranju i naknadno ga uključiti ili ukloniti. Javni prikaz čeka objavu. Moderator može predložiti isticanje ili uklanjanje isticanja. O predlogu odlučuje Urednik. Odbijanje isticanja nije odbijanje događaja.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran na grani `feature/kk-cr-008-featured-proposal` od `284d113cb56aa14cd94c68a496cece8c780ec20c` i lokalno commitovan ovim odobrenim lokalnim commitom. Tehnička validacija 123/123 PASS, 781 asercija. UI regresija 66/66 PASS, 447 asercija. Vlasnik je potvrdio praktičnu poslovnu validaciju 13/13. Terminološka korekcija preglednički potvrđena. Lokalna migracija uspješna. RG-001 = KEEP. Nije na `main`. Nije produkcija. Nije zatvoren. Produkcija ostaje BM-PK-15 / BR-117. Odvojena korekcija CR-008-NALAZ-OTKAZAN lokalno je implementirana, tehnički prihvaćena i lokalno commitovana; CR-008 obuhvat 13/13 nije ponovo otvoren. Praktična validacija te korekcije nije izvršena i nije evidentirana kao PASS.

### Kriterijumi prihvatanja (CR-008)

Lokalna implementacija mora zadovoljiti:

1. Urednik može označiti isticanje pri kreiranju i kasnije ga uključiti ili ukloniti, bez prethodne objave.
2. Javni prikaz među istaknutim događajima počinje tek poslije objave i dok je događaj aktuelan.
3. Moderator na kreiranju i izmjeni nacrta ili događaja vraćenog na doradu može predložiti isticanje ili uklanjanje, povući predlog koji čeka odluku i ponovo podnijeti odbijeni predlog.
4. Moderator vidi stvarno isticanje i status predloga na listi i detalju. Na odobrenju i objavljenom događaju ima samo pregled.
5. Statusi predloga: Nije predloženo; Čeka odluku; Prihvaćeno; Odbijeno.
6. Moderator ne može direktno promijeniti `featured`, uključujući HTTP manipulaciju. Čuvanje moderatorske izmjene ne poništava uredničku odluku.
7. Urednik prihvata ili odbija predlog na nacrtu nezavisno od slanja. Na događaju na odobrenju sa otvorenim predlogom odluka je objedinjena sa objavom (CR-020). Naknadna odluka na objavljenom događaju ostaje. Odbijanje predloga ne mijenja osnovni status događaja. Razlog odbijanja nije obavezan.
8. Otvoreni predlog na događaju na odobrenju zahtijeva objedinjenu odluku prije objave. Vraćanje na doradu samo po sebi ne poništava predlog.
9. Najviše tri javno objavljena i aktuelna događaja mogu biti istaknuta. Nacrt ne zauzima mjesto.
10. Ako bi objava sa isticanjem prešla limit, prikazuje se modal: „Trenutno su istaknuta tri događaja. Novi događaj možete objaviti bez isticanja ili odustati i osloboditi jedno mjesto.“ Akcije: „Objavi bez isticanja“ i „Odustani“. Odustajanje čuva unesene podatke. Objava bez isticanja zahtijeva eksplicitan izbor Urednika. Sistem ne skida tuđe isticanje.
11. Limit je zaštićen na serveru, uključujući konkurentne upise i objave.
12. CR-009 tok ostaje: „Sačuvaj nacrt“, „Objavi događaj“, „Otkaži“, `editor_action`, `create_form_token`, transakcija i čišćenje nerefencirane fotografije. Neuspješna objava zbog limita ne ostavlja djelimičan zapis i ne sprečava sljedeću potvrđenu objavu bez isticanja.
13. Kolona `featured` ostaje jedini izvor stvarnog isticanja. Predlog se čuva odvojeno. Activity Log čuva predlog i odluku.
14. Ponašanje otkazanog događaja nije mijenjano.

---

# CR-009

### Naziv

Direktno objavljivanje događaja kod Urednika.

### Referenca

KK-BM-001 BM-UR-18; KK-FS-001 BR-382. Produkciono ponašanje ostaje BM-UR-14 / BR-289.

### Opis

Na uredničkoj formi kreiranja Događaja postoje tri akcije: „Sačuvaj nacrt“ čuva Događaj u statusu „U pripremi“, bez javnog prikaza; „Objavi događaj“ direktno objavljuje sa forme kreiranja, uz ispunjavanje svih postojećih uslova i validacija za objavljivanje; „Otkaži“ napušta formu. Prethodno čuvanje nacrta i prelazak na stranicu izmjene nijesu obavezni za objavljivanje. Kod Moderatora nema promjene ovlašćenja.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran na grani `feature/kk-cr-009-direct-publish` od `7fd0c1a870b164717a339f356d938851d9c80503` i lokalno commitovan. Tehnička validacija izvršena. Ciljana korekcija slanja `editor_action` izvršena 2026-12-23: preglednik je slao formu bez parametra jer je JS isključio dugmad, a server je nedostajuću vrijednost tretirao kao nacrt. Vlasnik je 2026-12-24 praktično potvrdio uspješan rad „Sačuvaj nacrt“ i „Objavi događaj“ poslije te korekcije. Nije na `main`. Nije produkcija. Nije zatvoren.

---

# CR-010

### Naziv

Odgađanje održavanja sa određivanjem novog termina.

### Referenca

KK-BM-001 BM-TR-22; KK-FS-001 BR-383. Trenutno ponašanje ostaje BM-TR-15 / BR-131.

### Opis

Isto održavanje ostaje zapis. Odgađanje bez novog termina vodi u Odgođen. Odgađanje sa novim terminom upisuje novi datum, vrijeme i lokaciju i završava u Planiran. Naknadno određivanje novog termina ažurira isto odgođeno održavanje. Izmjena lokacije je dozvoljena. Jedna transakcija. Nema novog zapisa održavanja. Tehnička kolona `lifecycle_version` uvedena je radi odbijanja zastarjelih, dvostrukih i konkurentnih zahtjeva. Poslovna pravila nijesu mijenjana.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran na grani `feature/kk-cr-010-postpone-modal` i lokalno commitovan kao `7fd0c1a870b164717a339f356d938851d9c80503` sa porukom `feat(kk): implement atomic occurrence rescheduling and standardize modals`. Tehnička validacija izvršena. Vlasnik je praktično potvrdio ispravan rad kod Urednika i Moderatora i usvojeni vizuelni prikaz sekcija odgađanja i otkazivanja Održavanja. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju. Preostali funkcionalni scenariji pokriveni su postojećim automatskim testovima. Potvrda pojedinačnih modala nije izvršena i nije PASS. Nije produkcija. Nije zatvoren.

---

# CR-011

### Naziv

Indikator predmeta za Urednika.

### Referenca

KK-BM-001 BM-PK-44; KK-FS-001 BR-384.

### Opis

Urednik vidi ukupan broj predmeta koji čekaju njegovo postupanje. Indikator obuhvata događaje na odobrenju, manifestacije na odobrenju, zahtjeve za organizatora, zahtjeve za moderatora, predloge izmjena događaja i predloge isticanja. Klik na broj otvara pregled kategorija. Cijeli red kategorije vodi na odgovarajuću filtriranu listu. Kontrolna tabla dobija kartice za manifestacije na odobrenju i predloge isticanja. Ovlašćenja i poslovni tokovi odlučivanja se ne mijenjaju.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran na grani `feature/kk-cr-011-editor-pending-inbox` od `6b98902c3d57ceb0f494f29753f710ffdc842259` i lokalno commitovan ovim odobrenim lokalnim commitom. Tehnička validacija CR-011 10/10 PASS, 89 asercija nakon navigacione korekcije. Povezana regresija 47/47 PASS, 472 asercije. Desktop i mobilni prikaz preglednički potvrđeni. Vlasnik je 2026-12-25 potvrdio praktičnu poslovnu validaciju 4/4. Praktična validacija vlasnika odvojena je od automatskih i pregledničkih provjera. RG-001 = KEEP. Nije na `main`. Nije produkcija. Nije formalno zatvoren.

### Kriterijumi prihvatanja (CR-011)

1. Indikator obuhvata šest usvojenih kategorija i njihove statuse.
2. Isti događaj koji čeka odobrenje i odluku o isticanju računa se kao dva predmeta.
3. Indikator, Kontrolna tabla i filtrirane liste koriste isti izvor brojeva.
4. Indikator je vidljiv samo Uredniku i skriva se kada je zbir nula.
5. Desktop i mobilna navigacija zadržavaju KK-UX-NAV.

---

# CR-012

### Naziv

Odbijanje događaja kojima je isteklo vrijeme održavanja.

### Referenca

KK-BM-001 BM-ST-12; KK-FS-001 BR-385. Raniji BR-044 izmijenjen za ovaj slučaj.

### Opis

Urednik može konačno odbiti događaj na odobrenju kada su sva relevantna održavanja istekla ili kada su sva održavanja otkazana. Odgođeno održavanje blokira odbijanje. Istek se računa po PO-AUTO-02, bez čekanja na cron. Odbijeni događaj nije javan, ne ulazi u CR-011 indikator i ostaje istorijski zapis.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran na grani `feature/kk-cr-012-reject-expired-events` od `0896fa7994817605bd2d44fe42d593ae0f60c8fe` i lokalno commitovan ovim odobrenim lokalnim commitom. Aditivna migracija izvršena nad izolovanom testnom bazom i, uz odobrenje vlasnika, nad lokalnom aplikacionom bazom. Tehnička validacija CR-012 19/19 PASS, 163 asercije. Povezana regresija 124/124 PASS, 585 asercija. Vlasnik je potvrdio praktičnu poslovnu validaciju 5/5. Terminološka korekcija pregleda odbijenog događaja izvršena. RG-001 = KEEP. Nije na `main`. Nije produkcija. Nije formalno zatvoren. Ostaje In Progress do produkcionog prihvatanja.

### Kriterijumi prihvatanja (CR-012)

1. Status Odbijen uvodi se isključivo prelazom iz Na odobrenju.
2. Podobnost koristi jedinstveni predikat za prikaz i serversku odluku.
3. Direktni HTTP zahtjevi ne mogu odobriti ili vratiti podoban događaj, niti odbiti nepodoban.
4. Odbijanje čuva razlog, Urednika i vrijeme i bilježi se u Evidenciji aktivnosti.
5. Odbijeni događaj je konačan, nije javan i ne ulazi u indikator predmeta.
6. Pravila za Objavljen, Otkazan i Arhiviran ostaju.

---

# CR-013

### Naziv

Zabrana održavanja u prošlosti.

### Referenca

KK-BM-001 BM-TR-23, BM-ST-13; KK-FS-001 BR-386. KK-PAST-OCC je evidencijska oznaka ovog zahtjeva.

### Opis

Urednik i Moderator ne mogu kreirati održavanje kojem je vrijeme isteklo, niti pomjeriti ili ponovo zakazati na istekli termin. Slanje na odobrenje i direktna objava zahtijevaju najmanje jedno planirano održavanje koje je u toku ili predstoji. CR-012 pravila za događaj već na odobrenju ostaju. Istek koristi postojeći PO-AUTO-02.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran na grani `feature/kk-cr-013-occurrence-expiry-guard` od `d95b7e4c2554325af915bfe45c4a90f8fbd1295b` i lokalno commitovan ovim odobrenim lokalnim commitom. Nema migracije. Tehnička validacija CR-013 12/12 PASS, 151 asercija. Povezana regresija 203/203 PASS, 1471 asercija. Vlasnik je potvrdio praktičnu poslovnu validaciju 3/3. Preostali scenariji su automatski, a ne praktično provjereni. RG-001 = KEEP. Nije na `main`. Nije produkcija. Nije formalno zatvoren. Ostaje In Progress do produkcionog prihvatanja.

### Kriterijumi prihvatanja (CR-013)

1. Kreiranje isteklog održavanja je zabranjeno; tekuće i buduće je dozvoljeno.
2. Pomjeranje ili ponovno zakazivanje na istekli termin je zabranjeno.
3. Isteklo održavanje ne može se mijenjati dok zadržava istekli termin; na nacrtu se može pomjeriti na dozvoljeni budući termin.
4. Generator ili objedinjena forma sa makar jednim isteklim novim terminom odbija cijelu operaciju bez djelimičnih upisa.
5. Slanje i direktna objava zahtijevaju najmanje jedno planirano tekuće ili predstojeće održavanje.
6. Istorijska održavanja ostaju pri izmjeni opštih podataka događaja.
7. CR-012 pravila za događaj već na odobrenju ostaju.
8. Direktni HTTP zahtjevi ne mogu zaobići serversku zabranu.

---

# CR-014

### Naziv

Naslovni prikaz aktuelnih i najavljenih manifestacija.

### Referenca

KK-BM-001 BM-PK-45; KK-FS-001 BR-387. KK-PROVJERA-MF-NASLOVNA je evidencijska oznaka prethodne provjere.

### Opis

Početna stranica prikazuje najviše tri objavljene manifestacije koje su u toku ili predstoje, neposredno ispod statistika i iznad kalendara i istaknutih događaja. Period koristi postojeći CR-005 efektivni period. Kartica vodi na javni detalj i program. Prazna sekcija je skrivena.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran na grani `feature/kk-cr-014-homepage-manifestations` od `6be0e2299d8f15202f8b1c2f622fe3b0489b7b4a` i lokalno commitovan ovim odobrenim lokalnim commitom. Nema migracije. Vlasnik je prihvatio kompaktan horizontalni prikaz. Praktična provjera uploadovane naslovne fotografije manifestacije: PASS. Kompletno skrivanje prazne sekcije potvrđeno automatskim testom. Završni CR-014 testovi 6/6 PASS, 73 asercije. Prethodna povezana regresija 47/47 PASS. KK-BUG-001 lokalno validiran za događaje i manifestacije. RG-001 = UPDATE zbog KK-AUTH-MF-SUBMIT. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-AUTH-MF-SUBMIT nije dio CR-014.

### Kriterijumi prihvatanja (CR-014)

1. Sekcija stoji ispod statistika i iznad kalendara i istaknutih događaja.
2. Najviše tri objavljene manifestacije; prvo u toku, zatim najbliže predstojeće.
3. Period i istek koriste postojeći CR-005 efektivni period.
4. Kartica prikazuje fotografiju ili fallback, naziv, period i organizatora i vodi na javni detalj.
5. „Sve manifestacije“ vodi na postojeću listu.
6. Prazna sekcija je skrivena.
7. Kalendar, statistika, događaji i navigacija ostaju.

---

# CR-015

### Naziv

Javni pregled Kalendara kulture bez prijave.

### Referenca

KK-BM-001 BM-PK-46; KK-FS-001 BR-388. KK-PROVJERA-GOST je evidencijska oznaka prethodne provjere i lokalno je riješena kroz CR-015.

### Opis

Gost bez registracije i prijave pregleda naslovnu stranu, kalendar i javne događaje po datumu, listu i detalje javno dostupnih događaja, javnu arhivu, te listu, detalje i programe javno dostupnih manifestacija. Postojeća pravila javne vidljivosti ostaju. Nacrti, sadržaj na odobrenju, odbijeni događaji i nejavni podaci ne postaju dostupni. Kreiranje, izmjene, moderiranje, uredničko odlučivanje i podnošenje zahtjeva ostaju zaštićeni.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran na grani `feature/kk-cr-015-guest-public-access` od `f11cf7f112d5b3fe9eb8f8bd5542289c39c135f1` i lokalno commitovan ovim odobrenim lokalnim commitom. Nema migracije. Javne GET rute izdvojene su iz obavezne autentifikacije. Ostatak grupe `auth` + `verified` ostaje. Vlasnik je potvrdio praktičnu provjeru javnog pristupa bez prijave: PASS. Namjenski testovi 7/7 PASS, 103 asercije. Povezana regresija 167/167 PASS, 1425 asercija. Desktop i mobilni prikaz gosta preglednički potvrđeni. Prava običnog registrovanog korisnika potvrđena automatskim testovima, bez praktične prijave. KK-PROVJERA-GOST lokalno riješen kroz CR-015. RG-001 = UPDATE. Nije na `main`. Nije produkcija. Nije formalno zatvoren.

### Kriterijumi prihvatanja (CR-015)

1. Gost otvara sve dozvoljene javne stranice bez preusmjeravanja na prijavu.
2. Direktan URL ne otvara nacrt, sadržaj na odobrenju, odbijeni događaj ni nejavnu manifestaciju.
3. Uredničke, moderatorske i administrativne rute ostaju zaštićene.
4. Upis i izmjene bez autentifikacije nijesu mogući.
5. Gost ne vidi CR-011 indikator ni moderatorske i uredničke akcije.
6. Prijavljeni običan korisnik, Moderator i Urednik zadržavaju postojeća prava.
7. CR-005, CR-012, CR-014, javna arhiva i naslovne fotografije ostaju kompatibilni.
8. Rute drugih modula Digital Kotora ostaju zaštićene.

---

# CR-016

### Naziv

Direktno slanje događaja na odobrenje sa moderatorske forme kreiranja.

### Referenca

KK-BM-001 BM-MOD-29; KK-FS-001 BR-389. Obrazac direktne objave CR-009 primijenjen je na moderatorsko slanje, bez mijenjanja uredničkog toka.

### Opis

Na dnu moderatorske forme novog događaja stoje „Otkaži“, „Sačuvaj nacrt“ i „Pošalji na odobrenje“. „Pošalji na odobrenje“ čuva događaj i sva održavanja i odmah šalje Uredniku, bez prethodnog prelaska na izmjenu nacrta. Moderator nema direktnu objavu. Postojeća izmjena nacrta i njeno slanje ostaju.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran na grani `feature/kk-cr-016-moderator-direct-submit` od `b1669657ce0c32c43b3599be0e06372a90e2f148`. Nema migracije. Namjenski HTTP 13/13 PASS, 114 asercija. Konkurentni 2/2 PASS, 28 asercija. Povezana regresija 147/147 PASS, 1315 asercija. Vlasnik je potvrdio praktičnu validaciju 2/2 PASS: „Sačuvaj nacrt“ zadržava postojeći tok; „Pošalji na odobrenje“ omogućava direktno slanje sa forme kreiranja. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije na `main`. Nije produkcija. Nije formalno zatvoren.

### Kriterijumi prihvatanja (CR-016)

1. Forma kreiranja prikazuje „Otkaži“, „Sačuvaj nacrt“ i „Pošalji na odobrenje“.
2. „Sačuvaj nacrt“ zadržava postojeći tok nacrta.
3. „Pošalji na odobrenje“ čuva događaj i sva održavanja i odmah šalje Uredniku.
4. Poslije uspješnog slanja prikazuje se potvrda i zaključani pregled na odobrenju.
5. Neuspješno slanje ne ostavlja djelimičan zapis ni fotografiju.
6. Nedostajuća, nevažeća ili višestruka akcija ne čuva događaj.
7. Ponovljeni i konkurentni zahtjev iste forme ne kreira drugi događaj.
8. Moderator nema direktnu objavu. Urednički tok CR-009 ostaje.
9. Postojeća izmjena nacrta i njeno slanje ostaju funkcionalni.

---

# CR-017

### Naziv

Geografski registar lokacija.

### Referenca

KK-BM-001 BM-LK-13; KK-FS-001 BR-390; KK-TS-006 v0.1.4.

### Opis

Geografski registar lokacija pomoću Leaflet/OpenStreetMap. Koordinate postojećih lokacija su opcione. Urednik bira marker. Posjetilac koristi Google Maps navigaciju. Automatska pretraga adresa nije u obuhvatu prve verzije.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran, tehnički validiran, praktično potvrđen 4/4 i lokalno commitovan na `feature/kk-cr-017-location-geospatial-registry`. Kontrolisana migracija lokalne aplikacione baze uspješna. Nije na `main`. Nije produkcija. Nije formalno zatvoren. Formalni status ostaje In Progress do produkcionog prihvatanja.

### Kriterijumi prihvatanja (CR-017)

1. Kataloška Lokacija može imati opcione koordinate.
2. Urednik bira marker na mapi zasnovanoj na Leaflet/OpenStreetMap.
3. Posjetilac može otvoriti Google Maps navigaciju ka lokaciji sa koordinatama.
4. Automatska pretraga adresa nije dio prve verzije.
5. Lokacija bez koordinata ostaje dozvoljena.
6. Izostavljena polja i nedostupna mapa ne brišu postojeće koordinate; uklanjanje je eksplicitna akcija Urednika.

---

# CR-018

### Naziv

Reorganizacija forme za uređivanje nacrta događaja.

### Referenca

KK-BM-001 v1.1.34 BM-MOD-30 i BM-UR-19; KK-FS-001 v1.1.34 BR-391. Važi za Urednika i Moderatora. Postojeća ovlašćenja ostaju.

### Opis

Forma za uređivanje nacrta događaja za Urednika i Moderatora reorganizuje se ovim redosljedom: podaci događaja, vrijeme održavanja, isticanje, upravljanje nacrtom. Čuvanje izmjena i slanje na odobrenje, odnosno objavljivanje prema postojećim ovlašćenjima, izvršavaju se bez nepotrebnih međukoraka. Ovlašćeno brisanje uredničkog nacrta stoji u kartici upravljanja nacrtom kao „Obriši nacrt“.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Poslovno usvojeno. Lokalno implementirano, tehnički validirano, praktično potvrđeno 3/3 i lokalno commitovano. Nema migracije. Nije na `main`. Nije produkcija. Nije formalno zatvoren.

### Kriterijumi prihvatanja (CR-018)

1. Forma uređivanja nacrta postoji za Urednika i za Moderatora.
2. Redosljed sekcija je: podaci događaja, vrijeme održavanja, isticanje, upravljanje nacrtom.
3. Čuvanje izmjena ostaje dostupno.
4. Moderator šalje na odobrenje prema postojećim ovlašćenjima.
5. Urednik objavljuje prema postojećim ovlašćenjima.
6. Nema nepotrebnih međukoraka između čuvanja i slanja, odnosno objavljivanja.

---

# CR-019

### Naziv

Ujednačavanje kartica događaja na naslovnoj strani.

### Referenca

Poslovno usvojeno 2026-12-28. Postojeći limit od tri istaknuta događaja, sortiranje i poslovna logika ostaju.

### Opis

Istaknuti događaji na naslovnoj strani koriste isti kompaktni horizontalni prikaz kao naredni događaji. Fotografije imaju jednake dimenzije. Tipografija, razmaci i statusne oznake su ujednačeni. Fotografija se prikazuje bez odsijecanja i deformacije. Prikaz koristi zajedničku komponentu. Prikaz je responsive.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan na `feature/kk-cr-019-homepage-event-cards`. Namjenski 7/7 PASS, 83 asercije. Povezana regresija 72 PASS, 527 asercija. Tri testa `CulturalPatch064HomepagePostponedVisibilityTest` potvrđena su na polaznom commitu kao postojeći baseline problem fiksnih datuma; nijesu regresija CR-019. Vlasnik je 28.12.2026 potvrdio praktičnu validaciju: vizuelni prikaz i navigacija — PASS. Nema migracije. Nije na `main`. Nije produkcija. Nije formalno zatvoren. CR-020 je odvojen zahtjev.

### Kriterijumi prihvatanja (CR-019)

1. Istaknuti događaji koriste isti kompaktni horizontalni prikaz kao naredni događaji.
2. Dimenzije fotografija, tipografija, razmaci i statusne oznake su jednaki.
3. Fotografija se prikazuje bez odsijecanja i deformacije.
4. Prikaz koristi zajedničku komponentu.
5. Limit od tri istaknuta događaja, sortiranje i poslovna logika ostaju.
6. Prikaz je responsive.

---

# CR-020

### Naziv

Red čekanja za isticanje događaja.

### Referenca

Poslovno usvojeno 2026-12-28. Postojeći limit od najviše tri aktuelna javno istaknuta događaja ostaje. CR-008 predlog isticanja i urednička odluka ostaju odvojene funkcionalnosti. CR-019 je odvojen zahtjev i nije dio ovog zahtjeva.

### Opis

Kada Urednik odobri objavu događaja za koji je donio odluku o isticanju, svi podobni kandidati sa važećom odlukom rangiraju se zajedno. Prva tri su istaknuta. Ostali se objavljuju i stavljaju u red čekanja. Isti princip važi za uredničku direktnu objavu i za naknadnu odluku o isticanju objavljenog događaja.

Rangiranje koristi najbliži neistekli planirani datum održavanja, vrijeme održavanja, vrijeme originalne uredničke odluke i ID događaja. Raniji kandidat može premjestiti događaj nižeg prioriteta sa isticanja na čekanje. Automatski povratak ne zahtijeva novu uredničku odluku. Ručno uklanjanje i gubitak podobnosti prekidaju odluku. Istekli, otkazani i arhivirani događaji ne mogu automatski postati istaknuti.

Urednik može ukloniti događaj iz reda čekanja. Urednički i moderatorski portal jasno razlikuju: Istaknut, Na čekanju i Nije istaknut. Sve poslovne promjene evidentiraju se u Evidenciji aktivnosti. Ostaje mogućnost eksplicitne objave bez isticanja.

Završna dopuna 2026-12-29: kada događaj na odobrenju ima moderatorski predlog isticanja koji čeka odluku, Urednik ima tri akcije: Odobri sa isticanjem, Odobri bez isticanja i Vrati na doradu. Odobri sa isticanjem prihvata predlog, objavljuje događaj i automatski rangira sve podobne kandidate. Odobri bez isticanja odbija predlog i objavljuje događaj bez isticanja. Odluka, objava i rangiranje su jedna transakcija. Iste akcije važe na uredničkoj listi. Bez otvorenog predloga ostaju postojeće akcije. Naknadna odluka na već objavljenom događaju ostaje dostupna.

### Status

**Closed** (2026-12-30). Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026.

*Istorijski zapis prije prihvatanja (In Progress):* Lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan na `feature/kk-cr-020-featured-waiting-queue`, uključujući dopunu dinamičkog prioriteta i završnu dopunu objedinjenog odobravanja. Namjenski testovi završne dopune 11/11 PASS, 88 asercija. Povezana regresija 189/189 PASS, 1544 asercije. Obje lokalne CR-020 migracije uspješno izvršene, uz backup i očuvanje postojećih uredničkih odluka. Vlasnik je 29.12.2026 potvrdio praktičnu validaciju: sva četiri završna scenarija PASS. Prethodno: automatska preraspodjela i naknadno prihvatanje moderatorskog predloga PASS. Dva activity testa potvrđena na polaznom commitu kao postojeći baseline problem CR-013. Nije na `main`. Nije produkcija. Nije formalno zatvoren.

### Kriterijumi prihvatanja (CR-020)

1. Najviše tri aktuelna javno istaknuta događaja istovremeno.
2. Kada Urednik odobri objavu događaja za koji je donio odluku o isticanju, svi podobni kandidati sa važećom odlukom rangiraju se zajedno. Prva tri su istaknuta. Ostali se objavljuju i stavljaju u red čekanja.
3. Isti princip primjenjuje se na uredničku direktnu objavu i naknadnu odluku o isticanju objavljenog događaja.
4. Rangiranje koristi najbliži neistekli planirani datum održavanja, vrijeme održavanja, vrijeme originalne uredničke odluke i ID događaja.
5. Raniji kandidat može premjestiti događaj nižeg prioriteta sa isticanja na čekanje. Automatski povratak ne zahtijeva novu uredničku odluku.
6. Istekli, otkazani i arhivirani događaji ne mogu automatski postati istaknuti.
7. Urednik može ukloniti događaj iz reda čekanja.
8. Moderatorski predlog isticanja i urednička odluka ostaju odvojene funkcionalnosti. Na događaju na odobrenju sa otvorenim predlogom odluka o predlogu i objava izvršavaju se zajedno.
9. Urednički i moderatorski portal jasno razlikuju: Istaknut, Na čekanju i Nije istaknut.
10. Sve poslovne promjene evidentiraju se u Evidenciji aktivnosti.
11. Zadržati mogućnost eksplicitne objave bez isticanja.
12. Kada događaj na odobrenju ima otvoren predlog isticanja, Urednik ima Odobri sa isticanjem, Odobri bez isticanja i Vrati na doradu. Objedinjena odluka ne može se zaobići sa uredničke liste.

---

# CR-021

### Naziv

Automatsko arhiviranje manifestacija sa automatskim periodom.

### Referenca

Poslovno usvojeno. Vlasnik je usvojio tehnički plan, sva četiri predložena poslovna pravila i obaveznu dopunu o nejavnom čekanju. KK-BM-001 v1.1.49, KK-FS-001 v1.1.49.

### Opis

Završeni javni događaji ostaju u programu i učestvuju u automatskom periodu. Kraj perioda je najkasniji stvarni završetak relevantnih termina. Odgođen termin bez novog datuma i događaj na odobrenju sa važećim terminom zadržavaju arhiviranje objavljene manifestacije, bez produžavanja javnog perioda i bez prikaza kao aktuelne ili najavljene. Ako je sav program otkazan, javnost vidi oznaku otkazanog programa do kraja posljednjeg planiranog dana. Manifestacija bez javnih datuma arhivira se u narednoj obradi, osim ako postoji razlog čekanja. Arhiviranje je konačno. Događaj povezan sa arhiviranom manifestacijom ne može biti objavljen dok Urednik ne riješi vezu. Urednik može izričito izdvojiti neobjavljeni događaj. Ručni period zadržava postojeće ponašanje, uz završene događaje u programu i zabranu objave. Zaštita KK-SEC-002 ostaje. Nema migracije.

### Status

**Closed.** Produkcijski prihvaćen 31.12.2026. Integracija kroz PR #116. Produkcijski commit: `0e8c4522a91b46fe78309c0325596e327b2bda67`. Lokalno implementiran na `feature/cr-021-automatic-manifestation-archive` od `dd389e164fe0f761931dcbaa9db487c131faf60a`. Vlasnik je 31.12.2026 prethodno prihvatio lokalnu validaciju i odobrio commit. Namjenski testovi 14/14 PASS, 94 asercije. Povezana regresija 158/158 PASS, 1602 asercije. Kompletna KK kolekcija nad konačnom verzijom: 1518/1518 PASS, 10055 asercija. Konkurentni MySQL testovi: 60/60 PASS, 588 asercija. Lokalne praktične provjere izvršene. Lična praktična provjera vlasnika prije produkcije nije izvršena i nije PASS. Produkcijska tabela manifestacija prije deploya: 0 zapisa. Deploy uspješan. Vlasnik je potvrdio da naslovna strana, javni spisak manifestacija i urednički pregled rade. Detaljni scenariji arhiviranja provjereni su lokalno, bez kreiranja testnih podataka na produkciji.

### Kriterijumi prihvatanja (CR-021)

1. Završeni javni događaji ostaju u programu i učestvuju u automatskom periodu, i kod ručnog perioda.
2. Kraj automatskog perioda je najkasniji stvarni završetak relevantnih termina. Termin bez vremena završetka traje do kraja dana.
3. Odgođen termin bez novog datuma zadržava arhiviranje objavljene manifestacije i ne ulazi u prikazani period.
4. Ako je sav program otkazan, javnost vidi oznaku otkazanog programa do kraja posljednjeg planiranog dana. Status manifestacije se ne mijenja automatski u Otkazana.
5. Nacrti i odbijeni događaji ne zadržavaju arhiviranje. Događaj na odobrenju zadržava arhiviranje dok ima važeći termin.
6. Neobjavljeni događaji ne ulaze u javni program, javni period ni naslovni prikaz aktuelnih i najavljenih manifestacija.
7. Interno čekanje ne produžava javni period i ne otkriva razlog čekanja ni nejavne datume posjetiocima ili neovlašćenim moderatorima.
8. Arhiviranje je konačno. Veze se ne prekidaju automatski. Arhivirana manifestacija se ne aktivira ponovo.
9. Događaj povezan sa arhiviranom manifestacijom ne može biti objavljen dok Urednik ne riješi vezu. Urednik može izričito izdvojiti nacrt ili događaj na odobrenju, bez izmjene istorijskog javnog programa.
10. Manifestacija bez ijednog javnog datuma arhivira se u narednoj obradi, osim ako postoji razlog čekanja. Program se ne proglašava otkazanim samo zato što nema javnih datuma.
11. Ručni period zadržava postojeći trenutak arhiviranja.
12. Zaštita nejavnih podataka iz KK-SEC-002 ostaje.
13. READ-ONLY komanda pregleda posljedice buduće prve periodične obrade, bez mijenjanja statusa, podataka ili slanja obavještenja.

---

# Sljedivost (Traceability)

Za svaki Change Request treba biti moguće pratiti njegov životni ciklus kroz projektnu dokumentaciju.

Preporučeni lanac sljedivosti je:

Business Model
↓
Functional Specification
↓
Change Request
↓
Technical Specification
↓
Implementation Strategy
↓
Implementacija
↓
Testiranje
↓
Produkcija

Ovaj model omogućava da se za svaku funkcionalnost može utvrditi:

* poslovni razlog uvođenja,
* funkcionalni zahtjevi,
* razlog izmjene,
* tehnička implementacija,
* način testiranja,
* status u produkciji.

---

# Change Log

| Datum | Izmjena |
|-------|---------|
| 2026-07-26 | Kreiran Change Request Register. Evidentiran CR-001. |
| 2026-07-26 | Proširen Change Request Register novim kolonama. Dodata procjena uticaja (Impact). Uvedeno pravilo obavezne registracije Change Request-ova prije razvoja. Dodato poglavlje Sljedivost (Traceability). |
| 2026-08-01 | CR-001 status → Implemented (IS-001 Faza 1). Evidentiran CR-002 (mjesečni filter / treća kartica; IS-001 Faza 2). Verzija registra 0.2. |
| 2026-08-01 | CR-002 status → Implemented (commit `c5d396f`; dokumentacija `d01c6d0`). Mjesečni filter `month=YYYY-MM`; prioritet date → week → month; testovi 29/121. Bez migracija/ruta/modela. Verzija registra 0.3. |
| 2026-08-01 | Evidentiran CR-003 (Planned): filteri `q`/`category`/`location` na Pretrazi i pregledu; PO-CR3-01…08; TS-009 §3.3; IS-001 §9.2.1. Verzija registra 0.4. |
| 2026-08-01 | CR-003 status → Implemented (dokumentacija `fc35132`; implementacija `595045a`). Testovi 41/194. Bez migracija/ruta/modela. Verzija registra 0.5. |
| 2026-08-01 | Evidentiran CR-004A (Planned): javni status badge Predstoji / U toku / Završen / Otkazan; PO-CR4A-01…04; TS-009 §7.1; IS-001 §9.3.1. Verzija registra 0.6. |
| 2026-08-01 | CR-004A status → Implemented (dokumentacija `614706c`; implementacija `0f73240`). Testovi 65/266. Bez migracija/ruta/izmjene šeme. Verzija registra 0.7. |
| 2026-08-06 | Evidentiran CR-004B (Planned): javni prikaz otkazanih; korektivni prolaz (portalna Arhiva ≠ archived; status ostaje cancelled); PO-CR4B-01…10; BR-270–BR-274; TS-009 §7.2; IS-001 §9.3.2. Bez izmjene BR-065 / BM-DG-04. Verzija registra 0.8. |
| 2026-08-17 | Administrativna migracija dokumentacionog ID-a na `KK-*` namespace. Poslovni i tehnički sadržaj, status i closeout ostaju nepromijenjeni. |
| 2026-08-17 | Administrativni closeout CR-004B: status **Planned → Implemented**, usklađen sa postojećom implementacijom iz 2026-08-07 (`d0ccfe1`; kanonski runtime `ebf6903`). Poslovni zahtjev, implementation scope i V1 closeout nijesu mijenjani. ID `CR-004B` KEEP. Verzija registra 0.9. |
| 2026-12-16 | Evidentiran CR-005 (In Progress): kombinovani ručni/automatski period manifestacije. Lokalna implementacija na grani `feature/kk-cr-005-manifestation-period`. Nije produkciono implementiran i nije zatvoren. Verzija registra 0.10. |
| 2026-12-17 | CR-005 lokalna validacija završena. Tehnički testovi 77/77 PASS, 376 assertions. MySQL konkurentni testovi 4/4 PASS. Praktična poslovna validacija 17/17 PASS. 54 BASELINE FAIL testa postoje i na početnom commitu; nema utvrđenih novih regresija. Status ostaje In Progress. Nije produkciono implementiran i nije zatvoren. Verzija registra 0.11. |
| 2026-12-17 | Evidentiran CR-006 (In Progress): objedinjena moderatorska forma događaja i održavanja. KK-BUG-003 ostaje odvojena oznaka kalendarskog dijaloga. Lokalna implementacija na grani `feature/kk-bug-003-calendar-create`, iznad lokalnog CR-005 commita. Nije produkciono implementiran i nije zatvoren. Verzija registra 0.12. |
| 2026-12-18 | KK-BUG-003 lokalno proširen na Urednika: isti kalendarski dijalog, uredničke rute i prioritet uloge `kk_admin`. KK-BUG-005 prenosi datum kroz postojeće uredničke forme, bez automatskog održavanja i bez izmjene pravila CR-005. Gramatička korekcija CR-006 poruke: „da nastavite“. CR-005 i CR-006 ostaju In Progress. Nije produkciono implementirano i nije zatvoreno. Verzija registra 0.13. |
| 2026-12-18 | Završna lokalna kontrola KK-BUG-003, KK-BUG-005, CR-006 i KK-UX-NAV. Praktična poslovna validacija 20/20 PASS. Puna kolekcija: 4150 PASS, 54 BASELINE FAIL, 23 skipped, 48932 assertions, 0 novih regresija. MySQL konkurentni testovi CR-005: 4/4 PASS. CR-005 i CR-006 ostaju In Progress. Evidentiran CR-007 (Planned): implementacija nije odobrena. Nije produkciono implementirano i nije zatvoreno. Verzija registra 0.14. |
| 2026-12-18 | Dokumentaciono usklađivanje. KK-BM-001 1.0.0 → 1.1.0 (PATCH-078). KK-FS-001 1.0.0 → 1.1.0 (PATCH-FS-078). KK-TS-001 0.4.2 → 0.4.3; KK-TS-003 0.1.13 → 0.1.14; KK-TS-004 0.1.9 → 0.1.10; KK-TS-005 0.1.7 → 0.1.8; KK-TS-009 1.0.24 → 1.0.25; KK-TS-010 1.0.15 → 1.0.16. Registar 0.15. CR-005 i CR-006 ostaju In Progress. CR-007 ostaje Planned. Nije produkciono implementirano. |
| 2026-12-21 | CR-007 lokalno implementiran na grani `feature/kk-cr-007-occurrence-generator` od `37968373`. Usvojeno pravilo tačnog broja održavanja. Tehnička validacija izvršena. Praktična poslovna validacija nije izvršena. Status In Progress. Nije commitovano i nije produkcija. KK-BM-001 1.1.1, KK-FS-001 1.1.1, KK-TS-003 0.1.15, KK-TS-004 0.1.11, KK-TS-010 1.0.17. Registar 0.16. |
| 2026-12-21 | Moderatorska forma novog događaja pojednostavljena: tabela održavanja, modal za pojedinačno dodavanje i izmjenu, generator na „Dodaj više održavanja“, jedno dugme „Sačuvaj nacrt“. CR-006 i CR-007 ostaju In Progress. Nije commitovano i nije produkcija. KK-BM-001 1.1.2, KK-FS-001 1.1.2, KK-TS-003 0.1.16, KK-TS-004 0.1.12, KK-TS-010 1.0.18. Registar 0.17. |
| 2026-12-21 | Terminološka korekcija interfejsa: „Vrijeme održavanja“, „Termini održavanja (N)“, „Nijesu uneseni termini održavanja“, „Dodaj termin“, „Dodaj više termina“, „Raspored održavanja“. Primijenjeno kod Moderatora i Urednika na kreiranju i izmjeni. Tehnički nazivi, modeli, poslovna pravila i autorizacije nijesu mijenjani. Nije commitovano i nije produkcija. |
| 2026-12-21 | Moderatorska forma novog događaja: broj termina uz naslov „Vrijeme održavanja (N)“, prazna lista bez tabele, jednaka dugmad za dodavanje, „Sačuvaj nacrt“ odvojen linijom i poravnat desno. Generator, poslovna logika, baza i ostale stranice nijesu mijenjani. Nije commitovano i nije produkcija. |
| 2026-12-21 | Naslovni kalendar Moderatora i Urednika: datum samo u naslovu dijaloga; plava tačka za dane objavljene manifestacije; legenda „Događaj“ i „Manifestacija“. Javni kalendar nije mijenjan. Nema migracije. Nije commitovano i nije produkcija. |
| 2026-12-21 | Usvojeno konačno označavanje naslovnog kalendara Moderatora i Urednika: originalni bordo izgled, jedan zbirni broj događaja i objavljenih manifestacija, bez plavih tačaka i legende. Na uskom prikazu nazivi dana u sedmici koriste skraćenice. Javni kalendar nije mijenjan. Nema migracije. Nije commitovano i nije produkcija. |
| 2026-12-21 | Naslovni kalendar vraćen na originalni izgled osnove `37968373`. Broj na datumu ostaje broj javno vidljivih događaja sa održavanjem tog dana. Događaj povezan sa manifestacijom računa se jednom. Manifestacija ostaje u dijalogu datuma. Datum u dijalogu stoji samo u naslovu. Nije commitovano i nije produkcija. |
| 2026-12-22 | Završna lokalna validacija CR-007 i naknadno usvojenih vizuelnih korekcija. Evidentirani CR-008, CR-009 i CR-010 kao poslovno usvojeni i neimplementirani. CR-007 ostaje In Progress. Praktična poslovna validacija CR-007 nije izvršena. Nije commitovano i nije produkcija. KK-BM-001 1.1.3, KK-FS-001 1.1.3. Registar 0.18. |
| 2026-12-22 | Upisana usvojena poslovna pravila CR-009. Trenutno uredničko kreiranje ostaje BM-UR-14 / BR-289. CR-009 ostaje Planned. Djelimično evidentirana praktična provjera CR-007 u stvarnom obuhvatu. Kompletna praktična validacija CR-007 nije završena. Nije commitovano i nije produkcija. KK-BM-001 1.1.4, KK-FS-001 1.1.4. Registar 0.19. |
| 2026-12-22 | CR-010 lokalno implementiran na grani `feature/kk-cr-010-postpone-modal`. Uvedena kolona `lifecycle_version`. Tehnička validacija izvršena. Praktična validacija nije izvršena. CR-007 ostaje In Progress. CR-008 i CR-009 nijesu implementirani. Nije commitovano i nije produkcija. KK-BM-001 1.1.5, KK-FS-001 1.1.5. Registar 0.20. |
| 2026-12-23 | Završna lokalna evidencija CR-010. Tehnička validacija ponovljena. Vlasnik je praktično potvrdio ispravan rad kod Urednika i Moderatora i usvojeni vizuelni prikaz sekcija odgađanja i otkazivanja. To nije kompletna praktična validacija svih scenarija CR-010. Zajednički vizuelni standard modalnih prozora je usvojen i lokalno primijenjen. CR-010 ostaje In Progress. CR-007 ostaje In Progress. CR-008 i CR-009 nijesu implementirani. Nije commitovano i nije produkcija. KK-BM-001 1.1.6, KK-FS-001 1.1.6. Registar 0.21. |
| 2026-12-23 | CR-009 lokalno implementiran na grani `feature/kk-cr-009-direct-publish` od `7fd0c1a870b164717a339f356d938851d9c80503`. CR-010 je lokalno commitovan istim HEAD-om. CR-009 nije commitovan. CR-007 i CR-010 ostaju In Progress. CR-008 nije implementiran. Nije produkcija. KK-BM-001 1.1.7, KK-FS-001 1.1.7. Registar 0.22. |
| 2026-12-23 | CR-009 ciljana korekcija: JS kopira `event.submitter` u `editor_action` prije isključivanja dugmadi; server zahtijeva eksplicitno `draft` ili `publish` i ne pada na nacrt. Praktična poslovna validacija nije izvršena. Nije commitovano i nije produkcija. |
| 2026-12-24 | Dokumentaciono usklađivanje Git stanja i CR-009 praktične potvrde. CR-005 lokalno commitovan kao `658bfc5da32d48251e2a1ff751bc1b01c77a9e8d`. KK-BUG-003, KK-BUG-005, CR-006 i KK-UX-NAV lokalno commitovani kao `37968373a75d3f117d55ab97a70892a3e6cb6491`. CR-007 lokalno commitovan kao `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb`; kompletna praktična validacija CR-007 nije završena. CR-010 ostaje lokalno commitovan kao `7fd0c1a870b164717a339f356d938851d9c80503`; kompletna praktična validacija svih scenarija CR-010 nije evidentirana. CR-009 lokalno commitovan; vlasnik je praktično potvrdio „Sačuvaj nacrt“ i „Objavi događaj“. CR-008 ostaje Planned. Nijedan od ovih zahtjeva nije na `main`, nije produkcija i nije formalno zatvoren. KK-BM-001 1.1.8, KK-FS-001 1.1.8. Registar 0.23. |
| 2026-12-24 | CR-008 lokalno implementiran na grani `feature/kk-cr-008-featured-proposal` od `284d113cb56aa14cd94c68a496cece8c780ec20c`. Aditivna migracija izvršena samo nad izolovanom testnom bazom. Tehnička validacija izvršena. Praktična poslovna validacija nije izvršena. Status In Progress. Nije commitovano i nije produkcija. KK-BM-001 1.1.9, KK-FS-001 1.1.9. Registar 0.24. |
| 2026-12-25 | CR-008: vlasnik je potvrdio praktičnu poslovnu validaciju 13/13. Usvojeni korisnički naslovi sekcija događaja: „Objavljivanje događaja“, „Odlučivanje o događaju“, „Upravljanje događajem“. Status ostaje In Progress. Nije commitovano. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-BM-001 1.1.10, KK-FS-001 1.1.10. Registar 0.25. |
| 2026-12-25 | CR-008 lokalno commitovan ovim odobrenim lokalnim commitom na grani `feature/kk-cr-008-featured-proposal`. Tehnička validacija 123/123 PASS, 781 asercija. UI regresija 66/66 PASS, 447 asercija. Praktična poslovna validacija 13/13. Terminološka korekcija preglednički potvrđena. Lokalna migracija uspješna. Završna ciljana provjera 15/15 PASS, 153 asercije. RG-001 = KEEP. Status In Progress. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-BM-001 1.1.11, KK-FS-001 1.1.11. Registar 0.26. |
| 2026-12-25 | Evidentiran CR-011 (In Progress): indikator predmeta za Urednika. Lokalno implementiran i tehnički validiran na `feature/kk-cr-011-editor-pending-inbox`. Praktična poslovna validacija nije izvršena. Nije commitovan. Nije na `main`. Nije produkcija. KK-BM-001 1.1.12, KK-FS-001 1.1.12. Registar 0.27. |
| 2026-12-25 | CR-011: vlasnik je potvrdio praktičnu poslovnu validaciju 4/4. Tehnička validacija 10/10 PASS, 89 asercija nakon navigacione korekcije. Povezana regresija 47/47 PASS, 472 asercije. Desktop i mobilni prikaz preglednički potvrđeni. Lokalno commitovan ovim odobrenim lokalnim commitom. RG-001 = KEEP. Status In Progress. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-BM-001 1.1.13, KK-FS-001 1.1.13. Registar 0.28. |
| 2026-12-25 | Evidentiran CR-012 (In Progress): odbijanje događaja kojima je isteklo vrijeme održavanja. Lokalno implementiran i tehnički validiran na `feature/kk-cr-012-reject-expired-events`. Izmijenjen raniji BR-044. Praktična poslovna validacija nije izvršena. Nije commitovan. Nije na `main`. Nije produkcija. KK-BM-001 1.1.14, KK-FS-001 1.1.14. Registar 0.29. |
| 2026-12-25 | CR-012: vlasnik je potvrdio praktičnu poslovnu validaciju 5/5. Tehnička validacija 19/19 PASS, 163 asercije; povezana regresija 124/124 PASS, 585 asercija. Migracija lokalne aplikacione baze uspješna. Terminološka korekcija pregleda odbijenog događaja. Lokalno commitovan ovim odobrenim lokalnim commitom. RG-001 = KEEP. Status In Progress. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-BM-001 1.1.15, KK-FS-001 1.1.15. Registar 0.30. |
| 2026-12-25 | Evidentiran CR-013 (In Progress): zabrana održavanja u prošlosti. Lokalno implementiran i tehnički validiran na `feature/kk-cr-013-occurrence-expiry-guard`. Tehnička validacija 12/12 PASS, 151 asercija; povezana regresija 203/203 PASS, 1471 asercija. Praktična poslovna validacija nije izvršena. Nije commitovan. Nije na `main`. Nije produkcija. KK-BM-001 1.1.16, KK-FS-001 1.1.16. Registar 0.31. |
| 2026-12-25 | CR-013: vlasnik je potvrdio praktičnu poslovnu validaciju 3/3. Tehnička validacija 12/12 PASS, 151 asercija; povezana regresija 203/203 PASS, 1471 asercija. Preostali scenariji su automatski, a ne praktično provjereni. Lokalno commitovan ovim odobrenim lokalnim commitom. RG-001 = KEEP. Status In Progress. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-BM-001 1.1.17, KK-FS-001 1.1.17. Registar 0.32. |
| 2026-12-25 | Evidentiran CR-014 (In Progress): naslovni prikaz aktuelnih i najavljenih manifestacija. Lokalno implementiran i tehnički validiran na `feature/kk-cr-014-homepage-manifestations`. Praktična validacija nije izvršena. Nije commitovan. Nije na `main`. Nije produkcija. KK-BM-001 1.1.22, KK-FS-001 1.1.22. Registar 0.33. |
| 2026-12-25 | CR-014: vlasnik je prihvatio kompaktan horizontalni prikaz. Praktična provjera uploadovane naslovne fotografije manifestacije: PASS. Prazna sekcija potvrđena automatskim testom. Završni testovi 6/6 PASS, 73 asercije. Povezana regresija 47/47 PASS. KK-BUG-001 lokalno validiran za događaje i manifestacije. Lokalno commitovan ovim odobrenim lokalnim commitom. RG-001 = UPDATE zbog KK-AUTH-MF-SUBMIT. Status In Progress. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-AUTH-MF-SUBMIT evidentiran kao naredni zadatak, bez implementacije u ovom commitu. KK-BM-001 1.1.23, KK-FS-001 1.1.23. Registar 0.34. |
| 2026-12-25 | KK-AUTH-MF-SUBMIT lokalno implementiran i tehnički validiran na `fix/kk-manifestation-submit-authorization`. Nije Change Request i nije dio CR-014. Namjenski 8/8 PASS, 108 asercija. Povezana regresija 129/129 PASS, 1008 asercija. Praktična validacija nije izvršena. Nije commitovano. Nije produkcija. CR-014 ostaje In Progress. KK-BM-001 1.1.24, KK-FS-001 1.1.24. Registar 0.35. |
| 2026-12-25 | KK-AUTH-MF-SUBMIT: vlasnik je praktično potvrdio urednički prikaz i uspješnu direktnu objavu platformske Manifestacije. Moderatorsko slanje i serverska autorizacija evidentirani su kao automatski provjereni. Tehnička validacija 8/8 PASS, 108 asercija; povezana regresija 129/129 PASS, 1008 asercija. Lokalno commitovan ovim odobrenim lokalnim commitom. RG-001 = UPDATE. Lokalno implementiran i prihvaćen. Preostaju integracija i produkciono prihvatanje. Nije na `main`. Nije produkcija. CR-014 ostaje In Progress. KK-BM-001 1.1.25, KK-FS-001 1.1.25. Registar 0.36. |
| 2026-12-25 | KK-COVER-IMAGE-PRESENTATION: vlasnik je prihvatio ujednačeni prikaz naslovnih fotografija. Nije Change Request. Nije KK-BUG-001. Povezani UI testovi 53/53 PASS. Fallback test 11/11 PASS, 60 asercija. Vertikalna uploadovana fotografija nije bila dostupna. Lokalno commitovan ovim odobrenim lokalnim commitom. RG-001 = UPDATE. Preostaju integracija i produkciono prihvatanje. Produkcijska provjera KK-BUG-001 ostaje otvorena. Nije na `main`. Nije produkcija. KK-BM-001 1.1.26, KK-FS-001 1.1.26. Registar 0.37. |
| 2026-12-25 | Evidentiran CR-015 (In Progress): javni pregled Kalendara kulture bez prijave. KK-PROVJERA-GOST je povezan sa CR-015. Lokalno implementiran i tehnički validiran na `feature/kk-cr-015-guest-public-access`. Namjenski testovi 7/7 PASS. Povezana regresija 167/167 PASS, 1425 asercija. Pregledački potvrđena navigacija gosta. Nije commitovano. Nije na `main`. Nije produkcija. KK-BM-001 1.1.27, KK-FS-001 1.1.27. Registar 0.38. |
| 2026-12-25 | CR-015: vlasnik je potvrdio praktičnu provjeru javnog pristupa bez prijave: PASS. Namjenski testovi 7/7 PASS, 103 asercije. Povezana regresija 167/167 PASS, 1425 asercija. Desktop i mobilni prikaz gosta preglednički potvrđeni. Prava običnog registrovanog korisnika potvrđena automatskim testovima, bez praktične prijave. KK-PROVJERA-GOST lokalno riješen kroz CR-015. Lokalno commitovan ovim odobrenim lokalnim commitom. RG-001 = UPDATE. Status In Progress. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-BM-001 1.1.28, KK-FS-001 1.1.28. Registar 0.39. |
| 2026-12-25 | Evidentiran CR-016 (In Progress): direktno slanje događaja na odobrenje sa moderatorske forme kreiranja. Lokalno implementiran i tehnički validiran na `feature/kk-cr-016-moderator-direct-submit`. Namjenski 15/15 PASS, 142 asercije. Povezana regresija 147/147 PASS, 1315 asercija. Praktična validacija nije izvršena. Nije commitovano. Nije na `main`. Nije produkcija. KK-BM-001 1.1.29, KK-FS-001 1.1.29. Registar 0.40. |
| 2026-12-25 | CR-016: vlasnik je potvrdio praktičnu validaciju 2/2 PASS. HTTP 13/13 PASS, 114 asercija. Konkurentni 2/2 PASS, 28 asercija. Povezana regresija 147/147 PASS, 1315 asercija. Lokalno commitovan ovim odobrenim lokalnim commitom. Evidentiran CR-017 (Planned): geografski registar lokacija. Implementacija CR-017 nije započeta. RG-001 = UPDATE. Status CR-016 ostaje In Progress. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-BM-001 1.1.30, KK-FS-001 1.1.30. Registar 0.41. |
| 2026-12-28 | CR-017 potvrđen kao postojeći Planned unos; nije dupliran. Evidentirani CR-018 (Planned): reorganizacija forme za uređivanje nacrta događaja za Urednika i Moderatora. Evidentiran CR-019 (Planned): ujednačavanje kartica događaja na naslovnoj strani. Implementacija nije započeta. Nije commitovano. Nije produkcija. Registar 0.42. |
| 2026-12-28 | CR-017 lokalno implementiran i tehnički validiran na `feature/kk-cr-017-location-geospatial-registry`. Namjenski 13/13 PASS, 92 asercije. Povezana regresija 70/70 PASS, 554 asercije. Vite build PASS; ikonice markera dostupne. Migracija samo nad testnom bazom. Praktična validacija nije izvršena. Nije commitovano. Nije produkcija. CR-018 i CR-019 ostaju Planned. KK-BM-001 1.1.31, KK-FS-001 1.1.31. Registar 0.43. |
| 2026-12-28 | CR-017: vlasnik je potvrdio praktičnu validaciju 4/4 PASS. Namjenski 13/13 PASS, 92 asercije. Povezana regresija 70/70 PASS, 554 asercije. Vite build PASS. Kontrolisana migracija lokalne aplikacione baze uspješna, uz SQL backup i potvrđeno očuvanje podataka. Baseline greške `CulturalOccurrenceDomainTest` i `CulturalOccurrenceGeneratorTest` potvrđene kao postojeći problem fiksnih datuma bez zamrzavanja vremena; ispravka obavezna prije završne integracije. Lokalno commitovan ovim odobrenim lokalnim commitom. Status ostaje In Progress. CR-018 i CR-019 ostaju Planned. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-BM-001 1.1.32, KK-FS-001 1.1.32. Registar 0.44. |
| 2026-12-28 | CR-018 lokalno implementiran i tehnički validiran na `feature/kk-cr-018-draft-edit-workflow`. Namjenski 12/12 PASS, 144 asercije. Povezana regresija 192/192 PASS, 1622 asercije. Praktična validacija nije izvršena. Nije commitovano. Nije produkcija. CR-019 ostaje Planned. KK-BM-001 1.1.33, KK-FS-001 1.1.33. Registar 0.45. |
| 2026-12-28 | CR-018 vizuelna dorada: kartica „Upravljanje nacrtom“, ovlašćeno brisanje kao „Obriši nacrt“, upozorenje samo kada nedostaje odgovarajuće održavanje. Relevantni testovi 53/53 PASS, 530 asercija. Desktop i mobilni prikaz pregledani. Praktična validacija nije izvršena. Nije commitovano. Nije produkcija. |
| 2026-12-28 | CR-018: vlasnik je potvrdio praktičnu validaciju U1, U2 i M1: 3/3 PASS. Evidentirani propusti U1 i U2, njihove ispravke i uspješni ponovljeni testovi. Usvojena vizuelna dorada „Upravljanje nacrtom“. Lokalno commitovan ovim odobrenim lokalnim commitom. Status ostaje In Progress. CR-019 ostaje Planned. Evidentirano otvoreno zapažanje: Uredniku nedostaje brisanje događaja na odobrenju sa isteklim održavanjima; potrebna je zasebna provjera CR-012, bez implementacije u CR-018. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-BM-001 1.1.34, KK-FS-001 1.1.34. Registar 0.46. |
| 2026-12-28 | Evidentiran CR-020 (Planned): red čekanja za isticanje događaja. Oznaka CR-020 bila je slobodna. Implementacija nije započeta. Nije commitovano. Nije produkcija. CR-019 ostaje Planned. CR-012-BRISANJE-ODOBRENJE: provjera završena, propust nije potvrđen, vlasnik prihvatio postojeće ponašanje. Nije otvoreni zadatak. Registar 0.47. |
| 2026-12-28 | CR-019 lokalno implementiran i tehnički validiran na `feature/kk-cr-019-homepage-event-cards`. Namjenski 7/7 PASS, 83 asercije. Povezana regresija 72 PASS, 527 asercija. Praktična validacija nije izvršena. Nije commitovano. Nije produkcija. CR-020 ostaje Planned. KK-BM-001 1.1.35, KK-FS-001 1.1.35. Registar 0.48. |
| 2026-12-28 | CR-019: vlasnik je 28.12.2026 potvrdio praktičnu validaciju: vizuelni prikaz i navigacija — PASS. Namjenski 7/7 PASS, 83 asercije. Povezana regresija 72 PASS, 527 asercija. Tri Patch-064 testa potvrđena na polaznom commitu `241428d212ef244adff867e2ff306273a00f1434`, u odvojenom worktree-u i nad izolovanom testnom bazom, kao postojeći baseline problem fiksnih datuma. Lokalno commitovan ovim odobrenim lokalnim commitom. Status ostaje In Progress. CR-020 ostaje Planned. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-BM-001 1.1.36, KK-FS-001 1.1.36. Registar 0.49. |
| 2026-12-28 | CR-020 lokalno implementiran i tehnički validiran na `feature/kk-cr-020-featured-waiting-queue`. Namjenski 14/14 PASS, 95 asercija. Povezana regresija 163/163 PASS, 1251 asercija. Migracija samo nad `opstinakotor_digital_testing`. Praktična validacija nije izvršena. Nije commitovano. Nije produkcija. KK-BM-001 1.1.37, KK-FS-001 1.1.37. Registar 0.50. |
| 2026-12-28 | CR-020 dopuna dinamičkog prioriteta isticanja lokalno implementirana. Namjenski 29/29 PASS, 201 asercija. Povezana regresija 160/160 PASS, 1356 asercija. Status ostaje In Progress. Nova migracija samo nad `opstinakotor_digital_testing`. Praktična validacija nije izvršena. Nije commitovano. Nije produkcija. KK-BM-001 1.1.38, KK-FS-001 1.1.38. Registar 0.51. |
| 2026-12-29 | CR-020 završna dopuna objedinjenog odobravanja lokalno implementirana. Namjenski 11/11 PASS, 88 asercija. Povezana regresija 189/189 PASS, 1544 asercije. Vlasnik je potvrdio automatsku preraspodjelu i naknadno prihvatanje moderatorskog predloga: PASS. Praktična validacija objedinjenog odobravanja nije izvršena. Nije commitovano. Nije produkcija. KK-BM-001 1.1.39, KK-FS-001 1.1.39. Registar 0.52. |
| 2026-12-29 | CR-020: vlasnik je 29.12.2026 potvrdio praktičnu validaciju: sva četiri završna scenarija PASS. Obje lokalne CR-020 migracije uspješno izvršene, uz backup i očuvanje postojećih uredničkih odluka. Dva activity testa potvrđena na polaznom commitu `8a70e97aa88d060f703c22cc570424c828e2bf24`, u odvojenom worktree-u i nad izolovanom testnom bazom, kao postojeći baseline problem CR-013. Lokalno commitovan ovim odobrenim lokalnim commitom. Status ostaje In Progress. Nije na `main`. Nije produkcija. Nije formalno zatvoren. KK-BM-001 1.1.40, KK-FS-001 1.1.40. Registar 0.53. |
| 2026-12-29 | Vlasnik je prihvatio dosadašnju praktičnu validaciju CR-007 i CR-010. Preostali funkcionalni scenariji pokriveni automatskim testovima. Neizvršene praktične provjere nijesu PASS. Potvrđeni vremenski zavisni testovi lokalno ispravljeni na `fix/kk-baseline-time-dependent-tests` od `8cb92f82ea2f4ae481e4659c6f72133eb3ee58a1`. Korigovani i povezani testovi 165/165 PASS, 1053 asercije, isključivo nad `opstinakotor_digital_testing`. `CulturalEditorOccurrenceResumeTest` uočen kao dodatni postojeći problem fiksnih datuma. Nije commitovano. Nije produkcija. KK-BM-001 1.1.41, KK-FS-001 1.1.41. Registar 0.54. |
| 2026-12-29 | Nastavak na `fix/kk-baseline-time-dependent-tests`. `CulturalEditorOccurrenceResumeTest` 15/15 PASS. U kompletnoj KK kolekciji potvrđen isti CR-013 uzrok u `CulturalOccurrenceAutoFinishTest`; fixture ispravljen, 8/8 PASS. KK kolekcija isključivo nad `opstinakotor_digital_testing`: 1413 PASS, 1 failed, 7 skipped, 8746 asercija. Preostali pad je zastarjela PHASE 6B asercija `CulturalPublicContentTypeSearchTest` poslije CR-014; nije CR-013 i nije mijenjan. Poslovna logika nije mijenjana. Nije commitovano. Nije produkcija. KK-BM-001 1.1.42, KK-FS-001 1.1.42. Registar 0.55. |
| 2026-12-29 | Vlasnik je odobrio usklađivanje zastarjelog PHASE 6B testa sa CR-014. Test preimenovan i usklađen; izolovano 9/9 PASS, 102 asercije. Sedam GD testova preskače se jer podrazumijevani PHP CLI nema učitan GD; procesno učitavanje bez izmjene `php.ini` ih izvršava. Završni rezultat KK kolekcije nad `opstinakotor_digital_testing`, uz procesno učitan GD: 1421/1421 PASS, 8813 asercija, 0 failed, 0 skipped. U završnu produkcijsku checklistu dodata je provjera GD sa podrškom za JPEG, PNG i WebP. Poslovna logika nije mijenjana. Lokalno commitovano ovim odobrenim lokalnim commitom. Nije produkcija. KK-BM-001 1.1.43, KK-FS-001 1.1.43. Registar 0.56. |
| 2026-12-29 | Vlasnik je prihvatio KK-UX-NAV bez dodatne praktične provjere običnog registrovanog korisnika. Praktična prijava tog korisnika nije izvršena i nije PASS. Prava ostaju potvrđena automatskim testovima. Praktičan prikaz ostaje Moderator, Urednik i gost. Nije produkcija. KK-BM-001 1.1.44, KK-FS-001 1.1.44. Registar 0.57. |
| 2026-12-29 | KK-SEC-001 produkcijski prihvaćen: deploy `c1708509`, rotacija lozinki oba relevantna naloga, odsustvo demo naloga, ciljano poništavanje sesija i remember-me tokena, uspješna ponovna prijava. Git istorija nije prepravljana. Lokalna integracija KK lanca na `integrate/kk-cr-005-020` od `origin/main` `c1708509` do `12a44fd7`. Vite build PASS. KK kolekcija 1421/1421 PASS, 8813 asercija. Puna regresija 4530 testova, 4482 PASS, 24 failed, 8 errors, 16 skipped, 53198 asercija. Nema novih neuspjeha. Nije na `main`. Nije produkcija. CR-005–CR-020 ostaju In Progress do produkcionog prihvatanja. Registar 0.58. |
| 2026-12-29 | Vlasnik je potvrdio da na produkciji nema stvarnih događaja. U centralnu evidenciju i završnu produkcijsku checklistu dodati KK-PROD-TEST-DATA i KK-PROD-ARCHIVE. Sanacija testnih podataka zahtijeva READ-ONLY inventar, provjeru zavisnosti, backup i posebno odobrenje. Manifestacije samo uz posebnu potvrdu. Sačuvati korisnike, organizatore, ovlašćenja, kataloge i ostale module. Nijedan korak nije izvršen. Nije produkcija. Registar 0.59. |
| 2026-12-30 | CR-005–CR-020 status **In Progress → Closed**. Vlasnik je izričito prihvatio produkcijski paket. PR #112, HEAD `f35454202174b11b62865590f328eac655b206b9`, sedam migracija u batchu 116, KK testovi 1421/1421 PASS (8813 asercija), bez novih regresija. KK-PROD-TEST-DATA izvršeno i kontrolno validirano (92 reda). KK-PROD-ARCHIVE uspješno potvrđen. GD podrška potvrđena. KK-BUG-001 funkcionalno potvrđen od vlasnika; tehnički tip i odredište simboličkog linka nijesu potvrđeni. Neizvršene praktične provjere nijesu PASS. Usklađene statusne napomene: KK-BM-001 1.1.45, KK-FS-001 1.1.45. Bez novih CR oznaka. Registar 0.60. |
| 2026-12-30 | KK-SEC-002: autorizacija moderatorskih veza događaja i manifestacija. Nije Change Request. Lokalno implementirano, prihvaćeno i commitovano; nije na `main` i nije produkcijski prihvaćeno. Namjenski testovi 83/83 PASS, 1148 asercija (39 autorizacionih, 19 za zaštitu perioda i 25 konkurentnih MySQL). Planirana regresija prije dopune o periodu 232/232 PASS, 1920 asercija. KK kolekcija poslije završnog preciziranja 1504/1504 PASS, 9961 asercija. Lokalna provjera moderatorskog i uredničkog toka u pregledaču: PASS. KK-BM-001 1.1.46, KK-FS-001 1.1.46. RG-001 = UPDATE. Registar 0.61. |
| 2026-12-30 | KK-SEC-002: **Status only.** Vlasnik je 30.12.2026 formalno prihvatio KK-SEC-002 na produkciji (PR #114, `6dcfa3261f425d91f5606f7e424a486082bf818c`). Lokalna validacija: KK testovi 1504/1504 PASS. Osnovni rad produkcije je potvrđen. Detaljne autorizacione praktične provjere izvršene su lokalno i nijesu ponovljene na produkciji. Zaseban nalaz o autorizaciji izmjene sadržaja i otkazivanja manifestacije ostaje otvoren. KK-BM-001 1.1.47, KK-FS-001 1.1.47. RG-001 = UPDATE. Registar 0.62. |
| 2026-12-31 | Evidentiran CR-021 (In Progress): automatsko arhiviranje manifestacija sa automatskim periodom. Lokalno implementiran. Namjenski testovi 14/14 PASS, 94 asercije. Povezana regresija 158/158 PASS, 1602 asercije. KK kolekcija: 1518/1518 PASS, 10055 asercija. Praktična validacija nije izvršena. Nije commitovano. Nije produkcija. KK-BM-001 1.1.48, KK-FS-001 1.1.48. RG-001 = UPDATE. Registar 0.63. |
| 2026-12-31 | CR-021: vlasnik je prihvatio lokalnu validaciju i odobrio commit. KK kolekcija nad konačnom verzijom 1518/1518 PASS, 10055 asercija. Konkurentni MySQL testovi 60/60 PASS, 588 asercija. Lokalne praktične provjere izvršene. Lična praktična provjera vlasnika nije izvršena i nije PASS. Status ostaje In Progress. Nije produkcija. Registar 0.64. |
| 2026-12-31 | CR-021 status **In Progress → Closed**. Vlasnik je 31.12.2026 produkcijski prihvatio CR-021 (PR #116, `0e8c4522a91b46fe78309c0325596e327b2bda67`). KK testovi 1518/1518 PASS. Konkurentni MySQL testovi 60/60 PASS. Produkcijska tabela manifestacija prije deploya: 0 zapisa. Deploy uspješan. Vlasnik je potvrdio da naslovna strana, javni spisak manifestacija i urednički pregled rade. Detaljni scenariji arhiviranja provjereni su lokalno, bez kreiranja testnih podataka na produkciji. KK-BM-001 1.1.49, KK-FS-001 1.1.49. RG-001 = UPDATE. Registar 0.65. |
