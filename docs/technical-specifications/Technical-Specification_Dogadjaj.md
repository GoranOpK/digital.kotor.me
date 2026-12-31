# Digital Kotor
# Technical Specification
## Događaj

**Feature ID:** FT-001  
**Oznaka dokumenta:** KK-TS-003  
**Funkcionalna cjelina:** Događaj  
**Modul:** Kalendar kulture  
**Status dokumenta:** Usvojen  
**Verzija:** 0.1.48
**Datum:** 2026-12-31

---

# Istorija verzija

| Verzija | Datum | Opis |
|---------|--------|------|
| 0.1 | 2026-07-29 | Initial draft. Prvi nacrt Technical Specification za funkcionalnu cjelinu Događaj. Usklađen sa BM-04, BM-10, BM-03 (relevantni dijelovi), FS §5.4–§5.5, §5.7.2, §5.16 (katalog Događaji), Feature Registry (FT-001 / plan TS-003), METHODOLOGY (M-TS-001–M-TS-005) i referentnim obrascom TS-001. Bez SQL, API, Laravel koda i bez novih poslovnih odluka. |
| 0.1.1 | 2026-07-29 | Administrativno: status dokumenta Usvojen (Product Owner). Bez promjene poslovnog, funkcionalnog niti tehničkog sadržaja. |
| 0.1.2 | 2026-08-07 | Usklađivanje sa BM PATCH-053 / PO-DG-07 i FS PATCH-FS-053: Otkazan terminalan (nema Otkazan → Objavljen); novi program = novi zapis; Odgođen = jedini mehanizam promjene termina (granica TS-004); Otkazan = istorijski zapis / read-only (izuzetak: razlog otkazivanja); uklonjena ponovna objava iz lifecycle, autorizacije, validacija i audita. Bez izmjene implementacije. |
| 0.1.3 | 2026-08-07 | **PO-EV-01** (implementaciona napomena §14): legacy `CulturalEvent` podaci su testni/prototipski; bez migracije/backfill/dual-write; novi model direktno prema TS. Bez izmjene BM/FS. Bez izmjene implementacije. |
| 0.1.4 | 2026-08-07 | Dokumentaciono usklađivanje isticanja sa BM-PK-15 / BR-117 / PO-TS9-06B: najviše **tri (3)** istaknuta događaja u jednom trenutku (umjesto zastarjelog „najviše jedan“ nakon PATCH-046 / PATCH-FS-048). Bez izmjene BM/FS/TS-009. |
| 0.1.5 | 2026-08-08 | **PO-AUTO-01 / PO-AUTO-02** (BM PATCH-055 / FS PATCH-FS-055): otkazivanje Događaja atomski otkazuje Planirana/Odgođena Održavanja (§4.8); predikat arhive usklađen (§4.10). Bez izmjene implementacije. |
| 0.1.6 | 2026-08-08 | **PO-DG-08 / PO-DG-09** (BM PATCH-056 / FS PATCH-FS-056): §4.11 BR-052 — samo Objavljen + bez Org; jednosmjerno NULL → Aktivan Org; konkurentnost; matrica §5.1 napomena. Bez izmjene implementacije. |
| 0.1.7 | 2026-08-08 | **PO-DG-10** (BM PATCH-057 / FS PATCH-FS-057): pojednostavljeni V1 prvi Event review — Na odobrenju zaključan; bez povlačenja / Počni pregled / Urednik edit; §4.2–§4.5 usklađeni. Proposal tok neizmijenjen. Bez izmjene implementacije. |
| 0.1.8 | 2026-08-09 | **Faza 6A / PO-TS9-08G:** §4.9 tačka 8 usklađena — V1 javni portal ne prikazuje automatski `cancellation_reason` (BR-272 / BR-284). Bez izmjene implementacije. |
| 0.1.9 | 2026-08-09 | **PO-6A09-02:** §4.10 tačka 8 — očuvanje izvornog javnog statusa pri arhiviranju (BM-PK-35 / BR-286). Bez izmjene implementacije. |
| 0.1.10 | 2026-08-10 | **BM PATCH-063 / FS PATCH-FS-063 (PO-U):** `organizer_manual_name`; XOR sa `organizer_id`; Urednik create/publish/delete draft; direktan published edit (Urednik); opcion `cancellation_reason` + javna napomena; §4.6–§4.9 / §4.12–§4.13 / §6. **Supersede:** apsolutni content lock Objavljenog za urednički tok; zabrana javnog razloga otkazivanja. Bez izmjene implementacije. |
| 0.1.11 | 2026-08-12 | **PO-EV-WF-01 hardening:** §4.4 — `submitForApproval` / Nacrt→Na odobrenju **odbija** `organizer_id === null` (direktna objava je jedini put); usklađeno sa BR-018 / BR-325. Bez izmjene UI-ja ni ostalih Event lifecycle akcija. |
| 0.1.12 | 2026-08-15 | **MED-01–MED-28:** naslovna fotografija `0..1`; nema `0..N` povezanih medija; nema reuse-a; upload pripada Događaju; trajno brisanje never-published briše cover; arhiva/otkaz ne brišu cover; `cover_media_id` može ostati tehnička interna veza. TS-008 nije aktivni SSOT. **DOCS CANONICALIZED / IMPLEMENTATION PENDING.** Bez izmjene koda. |
| 0.1.13 | 2026-08-16 | **MED documentation closeout:** cover model **IMPLEMENTATION COMPLETE / VERIFIED**. Pravila KEEP. Operativni cleanup: `cultural-media:cleanup` (dry-run default; `--delete` eksplicitno; ručno; bez schedulera). Obsolete `cultural_media` kolone = DEFERRED / NON-BLOCKING. MED-I4B vizueli = DEFERRED (nije TS-003 funkcionalni blocker). |
| — | 2026-08-17 | Administrativna migracija dokumentacionog ID-a na `KK-*` namespace. Poslovni i tehnički sadržaj, status i closeout ostaju nepromijenjeni. |
| 0.1.14 | 2026-12-18 | **CR-006 i KK-BUG-005.** §4.3 dopunjen važećim moderatorskim i uredničkim tokom kreiranja. §15 opisuje transakciju, fotografiju, prenos datuma i razliku formi. Nije produkciono implementirano. |
| 0.1.15 | 2026-12-21 | **CR-007.** §15 dopunjen lokalnim generatorom na kreiranju. Urednička forma ostaje odvojena. Tehnička validacija izvršena. Praktična validacija nije izvršena. Nije produkcija. |
| 0.1.16 | 2026-12-21 | **Moderatorsko kreiranje.** §4.3 i §15: tabela održavanja, modal i jedno dugme „Sačuvaj nacrt“. Transakcija i CR-005 ostaju. Nije produkcija. |
| 0.1.17 | 2026-12-21 | **Uredničko kreiranje.** §15: ista tabela pripremljenih termina kao kod Moderatora. „Sačuvaj i nastavi“ i transakcija ostaju. Nije produkcija. |
| 0.1.18 | 2026-12-22 | **Završna lokalna evidencija.** §15: urednička izmjena nacrta i objavljene uredničke stranice. CR-008 nije implementiran. Nije produkcija. |
| 0.1.19 | 2026-12-22 | **CR-009 status only.** Usvojena pravila direktnog objavljivanja sa uredničke forme kreiranja. Trenutni tok ostaje „Sačuvaj i nastavi“ i objava iz sačuvanog Događaja. CR-009 nije implementiran. Nije produkcija. |
| 0.1.20 | 2026-12-22 | **CR-010 lokalno.** Objavljena urednička stranica koristi zajednički modal odgađanja. CR-008 i CR-009 nijesu implementirani. Nije produkcija. |
| 0.1.21 | 2026-12-23 | **CR-010 završna lokalna evidencija.** Objavljena urednička stranica koristi zajednički modal i vizuelni standard iz KK-TS-004 §18. Vlasnik je praktično potvrdio ispravan rad CR-010 kod Urednika i Moderatora i usvojeni vizuelni prikaz sekcija odgađanja i otkazivanja. To nije kompletna praktična validacija svih scenarija CR-010. CR-008 i CR-009 nijesu implementirani. Nije produkcija. |
| 0.1.22 | 2026-12-23 | **CR-009 lokalno.** Uredničko kreiranje koristi „Sačuvaj nacrt“, „Objavi događaj“ i „Otkaži“. Create i objava su jedna transakcija. Token forme štiti od ponovljenog zahtjeva. CR-008 nije implementiran. Nije produkcija. |
| 0.1.23 | 2026-12-24 | **Status only.** CR-009 lokalno commitovan; vlasnik je praktično potvrdio „Sačuvaj nacrt“ i „Objavi događaj“. Nije na `main`. Nije produkcija. Nije formalno zatvoren. |
| 0.1.24 | 2026-12-24 | **CR-008 lokalno.** Isticanje može biti označeno prije objave. Moderator predlaže; Urednik odlučuje. `featured` ostaje jedini izvor stvarnog isticanja. Limit od tri javna aktuelna istaknuta događaja ostaje. Nije produkcija. |
| 0.1.25 | 2026-12-25 | **Status only.** Vlasnik je potvrdio praktičnu poslovnu validaciju CR-008 13/13. Korisnički naslovi sekcija: „Objavljivanje događaja“, „Odlučivanje o događaju“, „Upravljanje događajem“. Nije produkcija. Nije formalno zatvoren. |
| 0.1.26 | 2026-12-25 | **CR-011 lokalno.** Lista događaja prihvata filter `featured_proposal_status=pending` za predloge isticanja koji čekaju odluku Urednika. CR-008 tok se ne mijenja. Nije produkcija. |
| 0.1.27 | 2026-12-25 | **Status only.** Vlasnik je potvrdio praktičnu poslovnu validaciju CR-011 4/4. Tehnička validacija 10/10 PASS, 89 asercija; povezana regresija 47/47 PASS, 472 asercije. Desktop i mobilni prikaz preglednički potvrđeni. CR-011 lokalno commitovan. RG-001 = KEEP. Status In Progress. Nije produkcija. Nije formalno zatvoren. |
| 0.1.28 | 2026-12-25 | **CR-012 lokalno.** Status `rejected` / Odbijen; prelaz samo iz `pending_approval`. Jedinstveni predikat podobnosti, zaključavanje `returnToDraft`, aditivne kolone `rejection_reason`, `rejected_by`, `rejected_at`. Ranija V1 granica BR-044 izmijenjena za ovaj slučaj. Nije produkcija. |
| 0.1.29 | 2026-12-25 | **Status only.** Vlasnik je potvrdio praktičnu poslovnu validaciju CR-012 5/5. Tehnička validacija 19/19 PASS, 163 asercije; povezana regresija 124/124 PASS, 585 asercija. Migracija lokalne aplikacione baze uspješna. Pregled odbijenog događaja prikazuje „Istorijski zapis – samo pregled“. CR-012 lokalno commitovan. RG-001 = KEEP. Status In Progress. Nije produkcija. Nije formalno zatvoren. |
| 0.1.30 | 2026-12-25 | **CR-013 lokalno.** Slanje na odobrenje i direktna objava zahtijevaju najmanje jedno planirano održavanje koje je u toku ili predstoji. CR-012 odluka o događaju već na odobrenju ostaje. Nema migracije. Nije produkcija. |
| 0.1.31 | 2026-12-25 | **Status only.** Vlasnik je potvrdio praktičnu poslovnu validaciju CR-013 3/3. Tehnička validacija 12/12 PASS, 151 asercija; povezana regresija 203/203 PASS, 1471 asercija. Preostali scenariji su automatski, a ne praktično provjereni. CR-013 lokalno commitovan. RG-001 = KEEP. Status In Progress. Nije produkcija. Nije formalno zatvoren. |
| 0.1.32 | 2026-12-25 | **KK-AUTH-EDITOR-SUBMIT lokalno.** `submitForApproval` zahtijeva Moderatora sa aktivnim ovlašćenjem za Organizatora Događaja. Urednička ruta `cultural-event-entries.submit` odbija izvršenje. Nije commitovano. Nije produkcija. |
| 0.1.33 | 2026-12-25 | **Status only.** Vlasnik je potvrdio praktičnu poslovnu validaciju KK-AUTH-EDITOR-SUBMIT 2/2. Tehnička validacija 7/7 PASS, 93 asercije; povezana regresija 385/385 PASS, 2307 asercija. Lokalno commitovan. RG-001 = KEEP. Preostaju integracija i produkciono prihvatanje. Nije produkcija. |
| 0.1.34 | 2026-12-25 | **CR-008-NALAZ-OTKAZAN lokalno.** Odluka o predlogu isticanja i uredničko isticanje otkazanog događaja se odbijaju, uključujući ponovnu provjeru nakon zaključavanja. Istorija predloga ostaje. CR-008 13/13 nije ponovo otvoren. Nije commitovano. Nije produkcija. |
| 0.1.35 | 2026-12-25 | **Status only.** Vlasnik je prihvatio tehničku validaciju CR-008-NALAZ-OTKAZAN bez dodatne praktične provjere, jer korekcija ne mijenja postojeći korisnički tok. Namjenski 10/10 PASS, 157 asercija; povezana regresija 151/151 PASS, 893 asercije. Praktična validacija nije izvršena i nije evidentirana kao PASS. Lokalno commitovan. RG-001 = KEEP. Preostaju integracija i produkciono prihvatanje. Nije produkcija. CR-008 nije ponovo otvoren. |
| 0.1.36 | 2026-12-25 | **CR-016 lokalno.** Moderatorsko kreiranje koristi „Otkaži“, „Sačuvaj nacrt“ i „Pošalji na odobrenje“. Create, održavanja, predlog isticanja i slanje su jedna transakcija. Token forme štiti od ponovljenog zahtjeva. Moderator nema direktnu objavu. Nije commitovano. Nije produkcija. |
| 0.1.37 | 2026-12-25 | **Status only.** Vlasnik je potvrdio praktičnu validaciju CR-016 2/2 PASS. HTTP 13/13 PASS, 114 asercija. Konkurentni 2/2 PASS, 28 asercija. Povezana regresija 147/147 PASS, 1315 asercija. Lokalno commitovan. RG-001 = UPDATE zbog CR-017. Preostaju integracija i produkciono prihvatanje. Nije produkcija. |
| 0.1.38 | 2026-12-28 | **CR-017 lokalno.** Javni detalj može prikazati „Uputstva za dolazak“ prema Lokaciji konkretnog održavanja. Poslovna logika Događaja se ne mijenja. Nije commitovano. Nije produkcija. |
| 0.1.39 | 2026-12-28 | **Status only.** Vlasnik je potvrdio praktičnu validaciju CR-017 4/4 PASS. Lokalno commitovan. Status ostaje In Progress do produkcionog prihvatanja. Nije produkcija. |
| 0.1.40 | 2026-12-28 | **CR-018 lokalno.** Forma izmjene nacrta ima usvojeni redosljed sekcija. Čuvanje i slanje, odnosno objava, su jedna transakcija. Token forme i stash nesačuvanog sadržaja. Nije commitovano. Nije produkcija. |
| 0.1.41 | 2026-12-28 | **Status only.** Vlasnik je potvrdio praktičnu validaciju CR-018 U1, U2 i M1: 3/3 PASS. Lokalno commitovan. Status ostaje In Progress do produkcionog prihvatanja. Nije produkcija. |
| 0.1.42 | 2026-12-28 | **CR-020 lokalno.** Aditivna tabela `cultural_featured_queue_entries`. `featured` ostaje jedini izvor javnog isticanja. Objava sa isticanjem pri punom limitu objavljuje i stavlja u red. `FeaturedLimitGuard` drži ključ do kraja transakcije. Nije commitovano. Nije produkcija. |
| 0.1.43 | 2026-12-28 | **CR-020 dopuna.** Aditivne kolone `featured_approved_at` i `featured_approved_by`. Atomsko rangiranje svih podobnih kandidata sa važećom uredničkom odlukom. Prva tri su istaknuta. Originalna CR-020 migracija se ne mijenja. Nije commitovano. Nije produkcija. |
| 0.1.44 | 2026-12-29 | **CR-020 završna dopuna.** `EventLifecycle::approve` na događaju na odobrenju sa otvorenim predlogom atomski odlučuje o predlogu, objavljuje i rangira. Nema nove migracije. Nije commitovano. Nije produkcija. |
| 0.1.45 | 2026-12-29 | **Status only.** Vlasnik je 29.12.2026 potvrdio praktičnu validaciju CR-020: sva četiri završna scenarija PASS. Lokalno commitovan. Status ostaje In Progress do produkcionog prihvatanja. Nije produkcija. |
| 0.1.46 | 2026-12-30 | **Status only.** Vlasnik je 30.12.2026 produkcijski prihvatio paket CR-005–CR-020 (PR #112, `f3545420`, batch 116). Zahtjevi CR-005–CR-020 imaju status Closed. Važeće statusne napomene u ovom dokumentu usklađene su sa tim prihvatanjem. Poslovna pravila, funkcionalni zahtjevi, istorijski zapisi i prethodni rezultati testiranja nijesu mijenjani. Neizvršene praktične provjere nijesu PASS. |
| 0.1.47 | 2026-12-31 | **CR-021 lokalno.** Objava Događaja povezanog sa Arhiviranom Manifestacijom se odbija dok Urednik ne riješi vezu. Provjera koristi zaključani red Manifestacije. Vlasnik je prihvatio lokalnu validaciju i odobrio commit. Nije produkcija. |
| 0.1.48 | 2026-12-31 | **Status only.** Vlasnik je 31.12.2026 produkcijski prihvatio CR-021 (PR #116, `0e8c4522a91b46fe78309c0325596e327b2bda67`). Status Closed. KK testovi 1518/1518 PASS. Konkurentni MySQL testovi 60/60 PASS. Produkcijska tabela manifestacija prije deploya: 0 zapisa. Deploy uspješan. Vlasnik je potvrdio da naslovna strana, javni spisak manifestacija i urednički pregled rade. Detaljni scenariji arhiviranja provjereni su lokalno, bez kreiranja testnih podataka na produkciji. |

Napomena:

Ovo poglavlje služi isključivo za evidenciju razvoja dokumenta.  
Kod svake naredne verzije dodaje se novi red u tabeli.  
Ne mijenjaju se postojeći redovi.

---

# Svrha dokumenta

Ovaj dokument opisuje kako će se usvojeni Business Model i Functional Specification za funkcionalnu cjelinu **Događaj** tehnički realizovati u okviru FT-001 – Kalendar kulture.

KK-TS-003 obrađuje jednu logički zaokruženu funkcionalnu cjelinu unutar FT-001 i ne predstavlja kompletnu tehničku specifikaciju svih cjelina Feature-a FT-001.

Dokument:

* ne uvodi nova poslovna pravila;
* ne zamjenjuje Business Model niti Functional Specification;
* nije Technical Overview trenutne implementacije;
* nije Change Request;
* ne definiše SQL, migracije, Laravel kod niti konkretne API ugovore.

Izvori istine za poslovna pravila:

* `docs/business-model/Business_Model_Kalendar_kulture_MASTER.md` (BM-04, BM-10, BM-03 relevantni dijelovi, BM-UR-06/07/11, BM-MOD-16, BM-ORG-12; BM-DG-09/BM-DG-10/BM-DG-11 / BM PATCH-053 / BM PATCH-055)
* `docs/functional-specifications/Functional-Specification.md` (§5.4–§5.5, §5.7.1–§5.7.2 relevantno, §5.16 katalog Događaji, BR-006–BR-044, BR-045, BR-052, BR-056–BR-066, BR-117, BR-131, BR-182/BR-183; PATCH-FS-053; PATCH-FS-055; PATCH-FS-056)
* `docs/features/Feature-Registry.md` (FT-001)
* `docs/METHODOLOGY.md` (M-TS-001–M-TS-005)
* `docs/technical-specifications/Technical-Specification_Organizator.md` (KK-TS-001 — referentni obrazac i granice prema Organizatoru / Moderatoru)

---

# Status razvoja Technical Specification

| Poglavlje | Status |
|-----------|--------|
| 1. Pregled funkcionalne cjeline | Usvojeno |
| 2. Arhitektonski principi | Usvojeno |
| 3. Tehnički model | Usvojeno |
| 4. Tokovi | Usvojeno |
| 5. Autorizacija i ovlašćenja | Usvojeno |
| 6. Model podataka | Usvojeno |
| 7. Validacije | Usvojeno |
| 8. Evidencija aktivnosti (Audit) | Usvojeno |
| 9. Integracije | Usvojeno |
| 10. Nefunkcionalni zahtjevi | Usvojeno |
| 11. Granice V1 (Out of Scope) | Usvojeno |
| 12. Otvorena pitanja | Usvojeno |
| 13. Matrica sljedivosti | Usvojeno |
| 14. Napomene za implementaciju | Usvojeno |

---

# Pravila upravljanja ovim dokumentom

1. KK-TS-003 pripada FT-001 – Kalendar kulture.
2. Tehnički sadržaj mora ostati usklađen sa usvojenim BM i FS.
3. Nova poslovna pravila se ne uvode kroz Technical Specification.
4. Sve što nije definisano u BM ili FS evidentira se kao **Otvoreno pitanje**.
5. Product Owner donosi poslovne odluke; ovaj dokument ih ne pretpostavlja.
6. Izmjene usvojenog sadržaja u narednim verzijama evidentiraju se novim redom u istoriji verzija.
7. Zatvorena pitanja N-DG-01, N-DG-05 i N-DG-06 ne vraćaju se u §12.

---

# 1. Pregled funkcionalne cjeline

Izvori

Business Model:
- BM-DG-01–BM-DG-10
- BM-ST-01–BM-ST-09
- BM-UR-06, BM-UR-07, BM-UR-11
- BM-MOD-16, BM-ORG-12
- BM-TR-12 (referenca: Odgođen)

Functional Specification:
- §5.4 (prikaz događaja — relevantno)
- §5.5 (BR-006–BR-044)
- §5.7.1–§5.7.2 (BR-062–BR-066, BR-131)
- §5.16 katalog Događaji (BR-182, BR-183)

## 1.1 Svrha funkcionalne cjeline

Funkcionalna cjelina **Događaj** omogućava Kalendaru kulture da vodi osnovnu programsku jedinicu kulturnog sadržaja: od kreiranja nacrta, kroz uredničko odobravanje i objavu, do otkazivanja i automatskog arhiviranja.

Događaj:

* opisuje kulturni sadržaj;
* može imati jedno ili više **održavanja**;
* pripada Organizatoru, uz usvojeni izuzetak događaja bez registrovanog Organizatora;
* može biti dio najviše jedne Manifestacije;
* prolazi kroz usvojeni životni ciklus statusa.

## 1.2 Obuhvat dokumenta

Obuhvat KK-TS-003:

* tehnički model entiteta Događaj;
* životni ciklus i dozvoljeni statusni prelazi;
* urednički tok (nacrt, slanje, pregled, odobrenje, vraćanje, direktna objava, izmjene objavljenog, otkazivanje, terminalnost statusa Otkazan / istorijski zapis, automatsko arhiviranje);
* logički model autorizacije za radnje nad događajem;
* konceptualni model podataka (bez SQL / migracija);
* lokalni audit tragovi i emisija događaja ka centralnoj Evidenciji (KK-TS-012 / FT-003);
* integracione granice prema ostalim planiranim TS dokumentima FT-001.

Van obuhvata ovog dokumenta:

* implementacija, SQL, migracije, Laravel kod, API ugovori i rute;
* puni tehnički model Održavanja (KK-TS-004), Manifestacije (KK-TS-005), Lokacije (KK-TS-006), Kategorija/oznaka (KK-TS-007), Javnog portala (KK-TS-009), Uredničkog portala (KK-TS-010), Newslettera (KK-TS-011), Evidencije aktivnosti (KK-TS-012);
* istorijski KK-TS-008 (Mediji) — **SUPERSEDED**; naslovna fotografija pripada ovom dokumentu / MED paketu;
* detaljan dizajn Organizatora / Moderatora (KK-TS-001) — ovdje samo potrošačke veze.

## 1.3 Zavisnosti

| Zavisnost | Uloga u odnosu na KK-TS-003 |
|-----------|---------------------------|
| KK-TS-001 Organizator / Moderator | Pripadnost događaja Organizatoru; aktivni kontekst; ovlašćenja Moderatora; deaktivacija |
| Platforma Digital Kotor – korisnički nalozi | Identitet kreatora, Moderatora i Urednika |
| Platformska uloga Urednik | Objava, odobravanje, otkazivanje, unos/dopuna razloga otkazivanja, direktna objava bez Organizatora |
| Održavanje događaja (KK-TS-004) | Preduslov za slanje/objavu; uslov za automatsko arhiviranje |
| Manifestacija (KK-TS-005) | Opciona pripadnost |
| Lokacija (KK-TS-006) | Preko održavanja, ne kao atribut događaja |
| Kategorije i oznake (KK-TS-007) | Primarna kategorija i oznake; statičke kategorijske fallback fotografije |
| Naslovna fotografija (MED / BM-09) | `0..1` naslovna; upload u kontekstu Događaja; interni `cover_media_id` nije poslovni objekat |
| Javni portal (KK-TS-009) | Prikaz posljednje odobrene / javne verzije |
| Urednički portal (KK-TS-010) | Operativni prostor radnji |
| Newsletter (KK-TS-011) | Potrošač statusnih promjena (granica) |
| Evidencija aktivnosti (KK-TS-012) | Prima poslovno značajne događaje iz kataloga |

## 1.4 Veze sa BM, FS, FT-001 i KK-TS-001

```
FT-001 Kalendar kulture
  → BM-04 Događaj (BM-DG-01–BM-DG-10)
  → BM-10 Status događaja (BM-ST-01–BM-ST-09)
  → BM-03 Urednik (BM-UR-06, BM-UR-07, BM-UR-11)
  → FS §5.4–§5.5, §5.7.2, §5.16
  → KK-TS-001 (Organizator / Moderator — preduslov ovlašćenja)
  → KK-TS-003 (ovaj dokument)
```

---

# 2. Arhitektonski principi

Izvori

Business Model:
- BM-DG-01–BM-DG-10
- BM-ST-01–BM-ST-09
- BM-ORG-04, BM-ORG-05, BM-ORG-12
- BM-UR-02, BM-UR-06, BM-UR-09
- BM-AL-07

Functional Specification:
- BR-006–BR-012
- BR-018, BR-025, BR-028
- BR-062–BR-066
- BR-131
- BR-182, BR-183

## 2.1 Događaj kao poslovni agregat sadržaja

Događaj je osnovna programska jedinica Kalendara kulture. Tehnički model tretira Događaj kao agregat čiji životni ciklus, javna vidljivost i uredničke odluke pripadaju ovoj cjelini.

Pojedinačna **održavanja** su povezani entiteti (granica KK-TS-004), ali preduslovi nad njihovim brojem i završetkom direktno uslovljavaju prelaze događaja (slanje, objava, arhiviranje).

## 2.2 Razdvajanje sadržaja od nosioca

* **Organizator** je nosilac sadržaja (KK-TS-001), ne izvršilac radnji.
* **Moderator** izvršava operativne radnje u aktivnom kontekstu aktivnog Organizatora.
* **Urednik** isključivo odobrava, objavljuje i otkazuje u skladu sa pravilima; ne vraća otkazani događaj u Objavljen.
* Događaj bez registrovanog Organizatora je usvojeni izuzetak (javni interes), ne alternativni model za događaje sa Organizatorom.

## 2.3 Jedna javna verzija

Javni portal uvijek vidi posljednju odobrenu verziju (BR-006).  
Prijedlozi izmjena objavljenog događaja ne mijenjaju javni prikaz dok Urednik ne odobri (BR-008, BR-011).

Tehnički način skladištenja verzija nije usvojen — **Otvoreno pitanje N-DG-04** (§12).

## 2.4 Zabranjeni zaobilazni tokovi

* Događaj koji pripada Organizatoru **ne može** biti direktno objavljen; obavezan je tok Nacrt → Na odobrenju → Objavljen (BM-ST-04, BR-018, BR-028).
* Direktna objava Nacrt → Objavljen dozvoljena je **isključivo** Uredniku i **isključivo** kada događaj nema Organizatora.
* Moderator ne može biti zaobiđen za događaje Organizatora.

## 2.5 Automatsko arhiviranje kao sistemska radnja

Arhiviranje nije ručna urednička radnja. Sistem arhivira događaj nakon završetka svih održavanja, iz statusa **Objavljen** i iz statusa **Otkazan** (BM-DG-04, BM-ST-08, BR-065).

## 2.6 Terminalnost statusa Otkazan

Status **Otkazan** je terminalan za povratak u **Objavljen** (BM-DG-09, BM-ST-07, BM-ST-09, BR-064).

* Prelaz Otkazan → Objavljen **nije** dozvoljen i mora biti odbijen validacijom.
* Jedini usvojeni izlaz iz Otkazan je Otkazan → Arhiviran (Sistem), kada su sva održavanja završena.
* Ako se isti kulturni program kasnije ponovo organizuje, kreira se **novi** događaj (novi zapis, novi lifecycle) — ne reaktivira se postojeći.
* Promjena termina postojećeg (neotkazanog) događaja vrši se isključivo kroz status **Odgođen** na održavanju (granica KK-TS-004; BM-TR-12, BR-131).
* Događaj u statusu Otkazan je istorijski zapis: forma je **read-only**, osim razloga otkazivanja / napomene urednika (BM-DG-10, BR-064).

## 2.7 Auditabilnost i sljedivost

Svaka poslovno značajna radnja nad događajem mora ostaviti:

* lokalni trag gdje BM/FS to zahtijevaju (kreiranje, izmjena, slanje, urednička odluka);
* emisiju ka centralnoj Evidenciji za stavke kataloga Događaji (FS §5.16).

## 2.8 Modularnost unutar FT-001

KK-TS-003 ne projektuje druge cjeline. Integracije su ugovori granica (§9), ne ugrađeni modeli drugih TS dokumenata.

---

# 3. Tehnički model

Izvori

Business Model:
- BM-DG-01–BM-DG-10
- BM-ST-01–BM-ST-09
- BM-DG-02, BM-DG-03, BM-DG-06

Functional Specification:
- BR-013–BR-018
- BR-025, BR-045, BR-052
- BR-056–BR-066
- BR-117
- BR-131

Tehnički model je logički. Ne definiše tabele, ORM klase ni fizičko skladištenje.

## 3.1 Entitet: Događaj

**Odgovornost**

Poslovni entitet koji predstavlja kulturni sadržaj Kalendara kulture i nosi status životnog ciklusa, pripadnost Organizatoru (ili izuzetak bez Organizatora), klasifikaciju i vezu ka održavanjima.

**Životni ciklus (statusi)**

```
Nacrt → Na odobrenju → Objavljen → Otkazan → Arhiviran
                ↘ (direktna objava, samo bez Organizatora)
Objavljen → Arhiviran (Sistem)
Otkazan → Arhiviran (Sistem)   // nema Otkazan → Objavljen
```

Detaljni prelazi: §4.

**Odnosi**

| Veza | Kardinalnost | Napomena |
|------|--------------|----------|
| Organizator | 0..1 | 0 samo za usvojeni izuzetak (BM-DG-08, BR-018, BR-045) |
| Održavanje | 0..N | 0 dozvoljeno samo u Nacrtu (BM-DG-01) |
| Manifestacija | 0..1 | Opciono; najviše jedna (BM-DG-02) |
| Primarna kategorija | 0..1 | Obavezna za slanje/objavu (BM-DG-07) |
| Oznake | 0..N | Opcione (BM-DG-06) |
| Naslovna fotografija | 0..1 | Opciona; nije `0..N` povezanih medija; nema reuse-a; prikaz uvijek ima vizuel (fallback kategorije / globalni placeholder — BM-MD-25 / FS §5.4.4) |
| Prijedlog izmjene | 0..1 aktivan | Max jedan aktivan prijedlog (BR-012) |

**Ograničenja**

* nije korisnik niti uloga;
* Lokacija nije atribut događaja (BM-DG-03);
* status se mijenja samo dozvoljenim prelazima (BM-ST-09);
* brisanje nije usvojeni V1 tok — događaj ostaje kroz statuse do arhive.

## 3.2 Poslovni kontekst — odnosi prema drugim cjelinama

```mermaid
flowchart LR
  DG[Događaj]
  ORG[Organizator]
  OD[Održavanje]
  MF[Manifestacija]
  LOK[Lokacija]
  KAT[Primarna kategorija]
  OZN[Oznake]
  NF[Naslovna fotografija 0..1]

  ORG -->|0..1 nosilac| DG
  DG -->|1..N nakon slanja/objave| OD
  OD -->|0..1| LOK
  DG -->|0..1| MF
  DG -->|0..1| KAT
  DG -->|0..N| OZN
  DG -->|0..1 upload u kontekstu| NF
```

* **Organizator** — nosilac; Moderatori rade u njegovo ime (KK-TS-001).
* **Održavanje** — termin(i) događaja; lokacija na održavanju (KK-TS-004 / KK-TS-006).
* **Manifestacija** — opciono objedinjavanje (KK-TS-005).
* **Kategorije / oznake** — klasifikacija (KK-TS-007).
* **Naslovna fotografija** — `0..1`; upload u kontekstu Događaja (MED / BM-09). Interni `cover_media_id` nije poslovni objekat.

KK-TS-003 ne razrađuje tehničke modele tih cjelina.

## 3.3 Agregat i odgovornosti komponenti

| Komponenta (logička) | Odgovornost |
|----------------------|-------------|
| Agregat Događaj | Status, pripadnost, sadržaj, veze, javna verzija |
| Usluga prelaza statusa | Dozvoljeni prelazi, izvršioci, zabrane |
| Usluga odobravanja | Zaključavanje pregleda, odobrenje, vraćanje |
| Usluga arhiviranja | Sistemski prelaz nakon završetka svih održavanja |
| Integracioni adapteri | Emisija ka KK-TS-012; čitanje konteksta iz KK-TS-001 |

## 3.4 Prijedlog izmjene objavljenog događaja

Nije zaseban status događaja iz BM-ST-02.  
Predstavlja radni prijedlog nad objavljenim događajem (BR-025), sa pravilima BR-006–BR-012.

Dok prijedlog traje:

* javni portal zadržava posljednju odobrenu verziju;
* može postojati najviše jedan aktivan prijedlog.

## 3.5 Istaknuti događaj

Isticanje je urednička oznaka, ne status (BR-117 / BR-381):

* najviše tri javno objavljena i podobna istaknuta u jednom trenutku; podobnost prati javni prikaz: neisteklo Planirano održavanje;
* Urednik može označiti nacrt prije objave; nacrt i događaj na odobrenju ne zauzimaju javno mjesto i ne ulaze u red čekanja;
* javni prikaz čeka objavu i podobnost;
* objava sa uredničkom odlukom o isticanju rangira sve podobne kandidate sa važećom odlukom; prva tri su istaknuta, ostali ulaze u red čekanja (CR-020);
* originalna urednička odluka čuva se u `featured_approved_at` i `featured_approved_by`; automatski prelaz i obično čuvanje je ne mijenjaju;
* bira Urednik; Moderator može samo predložiti;
* ne mijenja lifecycle status;
* prije produkcijskog prihvatanja 30.12.2026 produkcija je pratila BR-117: isticanje samo na već objavljenom i aktuelnom događaju.

---

# 4. Tokovi

Izvori

Business Model:
- BM-ST-01–BM-ST-09
- BM-DG-04, BM-DG-05, BM-DG-08, BM-DG-09, BM-DG-10
- BM-UR-06, BM-UR-11
- BM-MOD-16
- BM-TR-12 (referenca: Odgođen)

Functional Specification:
- BR-013–BR-044
- BR-062–BR-066
- BR-131
- §5.5.6a

Ovo poglavlje tehnički razrađuje lifecycle. „Vraćen na doradu“ nije status — radnja prelaza Na odobrenju → Nacrt.

## 4.1 Pregled lifecycle dijagrama

```mermaid
stateDiagram-v2
  [*] --> Nacrt

  Nacrt --> Na_odobrenju : Pošalji na odobrenje
  Nacrt --> Objavljen : Direktna objava Urednika (bez Organizatora)

  Na_odobrenju --> Objavljen : Odobri (Urednik)
  Na_odobrenju --> Nacrt : Vrati na doradu (Urednik + razlog)

  Objavljen --> Nacrt_prijedloga_izmjene : Izmjene
  Nacrt_prijedloga_izmjene --> Na_odobrenju : Pošalji na odobrenje

  Objavljen --> Otkazan : Otkaži (Moderator / Urednik)
  Objavljen --> Arhiviran : Istek svih održavanja (Sistem)
  Otkazan --> Arhiviran : Istek svih održavanja (Sistem)

  state "Na odobrenju" as Na_odobrenju
  state "Nacrt prijedloga izmjene" as Nacrt_prijedloga_izmjene
```


Napomena: **„Nacrt prijedloga izmjene“** je faza toka (ne status BM-ST-02). Za **prvi Event review (V1 / PO-DG-10)** nema posebne faze „Pregled Urednika“ — status **Na odobrenju** je dovoljan. Poseban početak pregleda ostaje samo za **Prijedlog izmjene** gdje je usvojen. Prelaz Otkazan → Objavljen **nije** dio lifecycle-a (BR-064).

## 4.2 Matrica statusa

| Status | Svrha | Ulaz | Izlaz | Ko uvodi |
|--------|-------|------|-------|----------|
| **draft** (tehnički; UI: **U pripremi** za Urednik direct tok; **Nacrt** za Moderator) | Radna verzija; nije javna. **Ne** uvodi se status `preparation`. | Kreiranje; vraćanje na doradu (Urednik) | Slanje na odobrenje (Mod); direktna objava (Urednik, `organizer_id` null); trajno brisanje (Urednik, draft + null Org.) | Moderator / Urednik (kreiranje); Urednik (vraćanje / delete) |
| **Na odobrenju** | Čeka uredničku odluku; sadržaj zaključan (V1) | Uspješno slanje | Odobrenje → Objavljen; vraćanje → draft | Moderator (slanje); Urednik (odluka) |
| **Objavljen** | Javno vidljiv | Odobrenje; direktna objava | Otkazivanje; arhiviranje; prijedlog (Mod) / direktan content edit (Urednik, null Org.) | Urednik; Sistem (arhiviranje) |
| **Otkazan** | Otkazan, istorijski zapis (read-only) | Otkazivanje iz Objavljen | Samo arhiviranje (Sistem) | Moderator (uslovno) / Urednik; Sistem (arhiviranje) |
| **Arhiviran** | Završen lifecycle / istorijski read-only | Automatski nakon završetka svih održavanja | Nema usvojenog izlaza u V1 | Sistem |

## 4.3 Nacrt / U pripremi — kreiranje i uređivanje

**Tehnički tok**

1. Novi događaj nastaje u tehničkom statusu **draft** (BM-ST-03, BR-013). Tehnički `draft` **ostaje**; UI label: Urednik direct → **„U pripremi“**; Moderator → **„Nacrt“**.
2. Sistem automatski bilježi vrijeme kreiranja i kreatora (BR-014). Registrovani Organizator se bilježi samo u Moderator toku.
3. Draft se može čuvati nepotpun (BR-015); nije javan (BR-016).
4. **Urednik create (PATCH-063 / CR-009 / BR-287–289 / BR-382):** ne bira registrovanog Organizatora; `organizer_id = null` (fail-closed — Request ne smije prihvatiti podmetnuti `organizer_id`); opcion `organizer_manual_name` (samo string; dužina ≤ kolona `string`; **ne** kreira `CulturalOrganizer`); UI **„Sačuvaj nacrt“** kreira Entry u `draft` i vodi na izmjenu; **„Objavi događaj“** u istoj transakciji kreira Entry, upisuje pripremljena Održavanja i poziva `publishDirectly`; **„Otkaži“** napušta formu. Zahtjev mora nositi tačno jedan `editor_action` (`draft` ili `publish`); nedostajući ili nevažeći parametar ne čuva Događaj. Prije produkcijskog prihvatanja 30.12.2026 produkcija je koristila „Sačuvaj i nastavi“.
5. **Moderator create (CR-006 / CR-016):** aktivni kontekst Aktivnog Organizatora; `organizer_id` set; `organizer_manual_name` mora biti null; forma sadrži događaj i sekciju održavanja; dodata održavanja stoje u privremenoj tabeli; UI **„Sačuvaj nacrt“** upisuje događaj i sva dodata održavanja u istoj transakciji, ili samo nacrt ako lista ostane prazna, i vodi na izmjenu; **„Pošalji na odobrenje“** u istoj transakciji kreira Entry, upisuje pripremljena Održavanja, po potrebi predlog isticanja i poziva `submitForApproval`; **„Otkaži“** napušta formu. Zahtjev mora nositi tačno jedan `moderator_action` (`draft` ili `submit`); nedostajući ili nevažeći parametar ne čuva Događaj. Submit i dalje traži najmanje jedno održavanje; bez direct publish. Detalj: §15.
6. **Urednik i datum iz kalendara (KK-BUG-005):** skriveno `prefill_datum`; poslije čuvanja redirect na edit sa prihvaćenim `datum`; prvo polje održavanja se puni samo dok nema održavanja. Forma se ne objedinjuje.
7. Napuštanje obrasca bez čuvanja ne kreira zapis; nema automatske izrade nacrta (BR-019).
8. XOR Organizatora — §6.2 / §6.5.

## 4.4 Slanje na odobrenje

```mermaid
flowchart TD
  A[Nacrt] --> B{Validacija uslova}
  B -->|Neuspjeh| C[Ostaje Nacrt + greške]
  B -->|Uspjeh| D[Status: Na odobrenju]
  D --> E[Lokalni audit slanja]
  D --> F[Obavještavanje Urednika]
```

**Tehnički tok**

1. Validacija obaveznih uslova (BR-017, BR-028, BR-029) — vidi §7.
2. Uspjeh → status **Na odobrenju** (BR-030); sadržaj Događaja **zaključan** (PO-DG-10 / BM-ST-10).
3. Audit: vrijeme slanja + Moderator (BR-031).
4. Obavještavanje Urednika (BR-032); kanal — **Otvoreno pitanje N-DG-03**.
5. **V1:** Moderator **ne** povlači Događaj iz Na odobrenju i **ne** uređuje sadržaj (BR-033 VAN V1 za Event; BM-MOD-19).
6. Opciona interna napomena Moderator → Urednik nije javna (BR-035).

**Zabrana:** događaj sa Organizatorom ne smije biti direktno objavljen umjesto ovog toka (BR-018, BR-028, BM-ST-04).

**Zabrana (PO-EV-WF-01):** Događaj **bez** Organizatora (`organizer_id === null`) **ne** smije ući u ovaj tok. Domain/`submitForApproval` mora odbiti; jedini put je direktna objava (BR-018 / BR-325). Sakrivanje UI akcije nije dovoljno.

**KK-AUTH-EDITOR-SUBMIT:** slanje na odobrenje izvršava isključivo Moderator sa aktivnim ovlašćenjem za Organizatora tog Događaja. Domain/`submitForApproval` provjerava stvarnog aktera, aktivno ovlašćenje i pripadnost Događaja Organizatoru, uključujući ponovnu provjeru unutar transakcije. Urednički portal ne prikazuje akciju „Pošalji na odobrenje“. Urednička ruta `cultural-event-entries.submit` odbija izvršenje, uključujući direktan HTTP zahtjev. Sesijski kontekst nije dovoljan osnov ovlašćenja.

**CR-013 / BR-386:** slanje na odobrenje i direktna objava zahtijevaju najmanje jedno planirano održavanje koje je trenutno u toku ili predstoji. Provjera se ponavlja unutar transakcije nad zaključanim događajem i održavanjima. CR-012 predikat podobnosti za događaj već na odobrenju ostaje.

## 4.5 Urednički pregled, odobrenje i vraćanje

**Tehnički tok (prvi Event review — V1 / PO-DG-10)**

1. Urednik pregleda događaje Na odobrenju (BR-036) — bez akcije „Počni pregled“ i bez podstatusa.
2. Od slanja je sadržaj zaključan; Moderator ne uređuje niti povlači (BR-022, BR-027 / PO-DG-10).
3. Urednik **ne** mijenja sadržaj Događaja dok je Na odobrenju (BR-038 VAN V1 za Event).
4. **Odobri** → status **Objavljen**; javna vidljivost (BR-039, BM-ST-06).
5. **Vrati na doradu** → status **Nacrt**; razlog obavezan; otključavanje za Moderatora; `first_submitted_at` nepromijenjen (BR-040–BR-042, BM-ST-05).
6. Ako je vraćen **Prijedlog izmjene** objavljenog događaja, javno ostaje prethodna odobrena verzija (BR-011, BR-042) — Proposal tok ostaje zaseban (§4.7).
7. Prvi pregled ima Odobri / Vrati, osim CR-012: podoban događaj na odobrenju može se konačno odbiti (BR-385). Raniji BR-044 bez odbijanja ostaje istorijski zapis.
8. Audit odluke: Urednik, vrijeme, vrsta odluke (BR-043).

**Napomena:** Poseban početak pregleda, uređivanje Urednika tokom pregleda i povlačenje Moderatora ostaju aktivni samo za **Prijedlog izmjene Objavljenog**, ne za prvi Event review.

## 4.6 Direktna objava (izuzetak)

```
draft (UI: U pripremi) → published
```

**Uslovi (svi obavezni):**

* izvršilac = **Urednik**;
* `organizer_id` = `null` (urednički / direct tok; BM-UR-12 / BR-018);
* opcion `organizer_manual_name` **ne** utiče na approval i **nije** blokirajući publish kriterijum (osim validacije stringa ako je popunjen);
* publish gate ispunjen: naslov; aktivna kategorija; ≥1 validno Održavanje (datum obavezan; vrijeme/lokacija opciono); ostala usvojena pravila.

**KEEP:** postojeći uslov `organizer_id === null` za `publishDirectly` usklađen je sa PO-U modelom. Ne uvodi se creator-based branching.

**Zabrane (fail-closed):**

* Moderator ne može direktno objaviti;
* Urednik ne može direktno objaviti događaj sa `organizer_id != null`;
* Urednik create/update **ne** smije podmetnuti `organizer_id` kroz HTTP request (Request validation + domain invariant).
* **CR-021:** Događaj povezan sa Arhiviranom Manifestacijom ne može biti objavljen dok Urednik ne riješi tu vezu. Odbijena objava ne mijenja status ni vezu. Prije objave zaključava se Manifestacija, a odluka koristi zaključani red. Moderator vidi samo da je prije objave potrebna intervencija urednika.

## 4.7 Izmjene objavljenog događaja

**Moderator / `organizer_id != null`:** Objavljeni događaj se ne uređuje direktno (BR-025). Nastaje **Prijedlog izmjene**; max jedan aktivan (BR-012). Izmjene nisu javne dok Urednik ne odobri (BR-008–BR-011).

**Urednik / `organizer_id === null` (PATCH-063 / BR-292):** Urednik **može direktno** ažurirati dozvoljena sadržajna polja Objavljenog Događaja bez Prijedloga (vidi §4.13). **Supersede** apsolutnog content lock-a samo za taj slučaj.

**Ne** kao ordinary content edit: postpone OCC, OCC cancel, Event cancel i druge lifecycle akcije.

**Cancelled / archived:** sadržaj ostaje read-only (osim opcionog razloga otkazivanja na Otkazanom — §4.9). Nova published-edit odluka **ne** otvara edit cancelled/archived.

## 4.8 Otkazivanje

**Tehnički tok**

1. Ulaz: status **Objavljen**.
2. Izlaz: status **Otkazan** (BM-ST-07, BR-063).
3. **Moderator** smije otkazati samo ako:
   * Organizator ima status **Aktivan**;
   * radnja je u **aktivnom moderatorskom kontekstu** tog Organizatora (BM-DG-05, BM-MOD-16, BR-007, BR-063).
4. Deaktivacijom Organizatora moderatorski kontekst prestaje; Moderator više ne otkazuje događaje tog Organizatora (BM-ORG-12).
5. **Urednik** smije otkazati bilo koji objavljeni događaj, uključujući događaje deaktiviranog Organizatora (BM-UR-11, BR-063).
6. U okviru **iste atomske poslovne operacije** otkazivanja Događaja, sva Održavanja koja su u tom trenutku u statusu **Planiran** ili **Odgođen** prelaze u **Otkazan**. Održavanja u statusu **Završen** ili **Otkazan** ostaju nepromijenjena. Nakon operacije ne smije ostati Planirano niti Odgođeno Održavanje (PO-AUTO-01 / BM-DG-11 / BR-063). To **nije** Planiran → Završen.
7. Otkazani događaj ostaje evidentiran kao **istorijski zapis**; prikaz po pravilima portala (BM-DG-10, BR-063, BR-064).
8. Nakon završene operacije otkazivanja (uključujući korak 6) forma događaja je **read-only**, osim razloga otkazivanja / napomene urednika (§4.9).
9. Polje `cancellation_reason` (postojeće, `text` nullable): **opcion** pri otkazivanju. Request validation i `EventLifecycle::cancel` **ne** smiju zahtijevati razlog. Ako je unesen, može se javno prikazati (KK-TS-009; BR-295). Atomski zapis: status + razlog u istoj transakciji.

## 4.9 Terminalnost statusa Otkazan (istorijski zapis)

**Tehnički tok / guard uslovi**

1. Ulaz: status **Otkazan**.
2. Jedini usvojeni statusni izlaz: **Otkazan → Arhiviran** (Sistem), kada nijedno Održavanje nije u statusu Planiran niti Odgođen (BM-DG-04, BM-ST-08, BR-065; KK-TS-004 §4.9). Nakon PO-AUTO-01 otvorena Održavanja su već Otkazana u okviru otkazivanja Događaja, pa predikat arhive može biti ispunjen odmah ili nakon što su preostala Održavanja već bila Završen/Otkazan.
3. Prelaz **Otkazan → Objavljen** nije dozvoljen; mora biti odbijen validacijom (BM-DG-09, BM-ST-07, BM-ST-09, BR-064).
4. Moderator ne može vratiti otkazani događaj u Objavljen; Urednik takođe ne može (BM-UR-11, BM-MOD-16).
5. Reaktivacija postojećeg otkazanog događaja ne postoji. Ako se isti kulturni program kasnije ponovo organizuje, kreira se **novi** događaj (novi zapis, novi lifecycle) (BM-DG-09).
6. Promjena termina postojećeg (neotkazanog) događaja nije radnja nad statusom događaja: vrši se isključivo kroz status **Odgođen** na održavanju (granica KK-TS-004; BM-TR-12, BR-131).
7. Dok je status Otkazan, forma je **read-only**. Nije dozvoljena **naknadna** izmjena naziva, opisa, Organizatora, kategorije, datuma, vremena, lokacije, fotografija niti drugih sadržajnih podataka događaja ili povezanih održavanja (BM-DG-10, BR-064). Automatsko otkazivanje otvorenih Održavanja iz §4.8 korak 6 dio je same operacije otkazivanja.
8. Jedini izuzetak: **Urednik** smije unijeti ili dopuniti **razlog otkazivanja (napomenu urednika)** — polje `cancellation_reason` je **opcion** (BM-DG-10, BM-UR-11, BR-064). Ako je unesen, **može se javno prikazati** kao napomena uz sistemsko obavještenje (BM-PK-36 / BR-295; KK-TS-009). **PATCH-063 superseduje** raniju V1 zabranu javnog prikaza (KK-TS-003 v0.1.8 / BR-284).
9. Pokušaj izmjene bilo kog drugog polja dok je status Otkazan mora biti odbijen validacijom.
10. **CR-008-NALAZ-OTKAZAN:** prihvatanje i odbijanje predloga isticanja, kao i uredničko isticanje, odbijaju se za otkazan događaj. Provjera se ponavlja nad zaključanim redom unutar transakcije. Istorija predloga ostaje; otkazivanje ne prihvata i ne odbija predlog.
11. **Fail-closed:** Otkazan se ne briše; nema republish (Otkazan → Objavljen zabranjen).

## 4.10 Automatsko arhiviranje

```mermaid
flowchart TD
  A[Objavljen ili Otkazan] --> B{Nema Planiran ni Odgođen?}
  B -->|Ne| C[Bez promjene statusa]
  B -->|Da| D[Sistem: status Arhiviran]
  D --> E[Lokalni / centralni audit: izvršilac Sistem]
```

**Tehnički tok**

1. Ulazi: **Objavljen** ili **Otkazan** (BM-DG-04, BM-ST-08, BR-065).
2. Uslov: nijedno Održavanje nije u statusu **Planiran** niti **Odgođen** (KK-TS-004 §4.9 / N-TR-03). Održavanja Završen i Otkazan ne blokiraju.
3. Izvršilac: **Sistem**.
4. Bez ručne intervencije.
5. Bez novog statusa.
6. Za događaj u statusu Otkazan ovo je jedini usvojeni izlaz iz terminalnog stanja (nema povratka u Objavljen).
7. Nakon otkazivanja Događaja (PO-AUTO-01) otvorena Održavanja su već Otkazana; Sistem ne koristi Planiran → Završen da bi zatvorio Održavanja Otkazanog Događaja.
8. **Očuvanje izvornog javnog statusa (PO-6A09-02 / BM-PK-35 / BR-286):** Pri prelazu u Arhiviran Sistem mora pouzdano sačuvati da li je ulaz bio Objavljen ili Otkazan (radni naziv polja: `archived_from_status`). Interni status Arhiviran nije javni badge. Javni istorijski ishod: iz Otkazan → **Otkazan**; iz Objavljen → **Završen**. Detalj portalnog ugovora: KK-TS-009 §8.

## 4.11 Naknadno povezivanje sa Organizatorom

Posebna domenska operacija BR-052 (BM-UR-07, BM-DG-08, PO-DG-08, PO-DG-09). Nije opšte uređivanje Objavljenog sadržaja i ne otvara opšti update zaključanog Objavljenog događaja.

**Akter:** samo Urednik.

**Ulaz (obavezno):**

* status Događaja = Objavljen (`published`);
* `organizer_id` nije postavljen (`null`);
* izabrani Organizator postoji i ima status Aktivan (`active`).

**Rezultat:**

* `organizer_id` = izabrani Organizator;
* status ostaje Objavljen;
* `last_modified_by` = Urednik koji je izvršio povezivanje (uz postojeća polja vremena izmjene, gdje model već vodi `last_modified_*`).

**Bez promjene:**

* sadržaj događaja;
* Održavanja;
* istaknutost (`featured`);
* `first_submitted_at`;
* stanje Prijedloga izmjene (operacija ne kreira Prijedlog).

**Jednokratnost i jednosmjernost (V1):**

* dozvoljeno isključivo: `null` → Aktivan Organizator;
* zabranjeno: Organizator → `null`;
* zabranjeno: Organizator A → Organizator B;
* nakon uspjeha operacija više nije dostupna za taj Događaj.

**Statusi za koje BR-052 ne važi:** Nacrt, Na odobrenju, Otkazan, Arhiviran; te Objavljen kada Organizator već postoji. Dodjela Organizatora Nacrtu = redovni CRUD Nacrta, ne ova operacija.

**Posljedice nakon povezivanja:** važe postojeća prava Moderatora Aktivnog Organizatora nad Objavljenim događajem (pregled, Prijedlog izmjene, statusne akcije Održavanja, otkazivanje Događaja) — bez novih moderatorskih prava. BR-012 i G-W02 ostaju neizmijenjeni.

**Konkurentnost:** pri izvršenju ponovo se mora provjeriti aktuelni status Događaja, da je `organizer_id` i dalje `null`, i da je izabrani Organizator Aktivan. Sistem mora spriječiti da paralelni zahtjev pregazi već izvršeno povezivanje (drugi paralelni uspjeh na istom Događaju nije dozvoljen). Tehnologija zaključavanja nije propisana ovim dokumentom.

**Audit:** operacija se kasnije evidentira kroz centralnu Evidenciju aktivnosti (FS §5.16 / KK-TS-012). Ne uvodi se privremeni audit sistem.

## 4.12 Trajno brisanje nikad objavljenog Događaja (PATCH-063 / BR-290)

**Poslovno:** Urednik smije trajno obrisati Događaj koji **nikada nije bio objavljen**.

**Tehnički lifecycle gate (cross-validacija):** Transition graf **nema** prelaz `published` / `cancelled` / `archived` → `draft`. Stoga `status === draft` pouzdano znači da Entry **nikada nije bio objavljen**.

**Dozvoljeno DELETE samo ako (svi uslovi, fail-closed):**

* actor = **Urednik**;
* Entry pripada uredničkom / direct toku (`organizer_id === null`);
* `status = draft`.

**Zabranjeno DELETE za:**

* `pending_approval`;
* `published`;
* `cancelled`;
* `archived`;
* bilo koji Entry sa `organizer_id != null` (Moderatorov tok) — **ne** uvoditi Moderator delete osim ako kasnije usvojeno zasebno pravilo.

**Relacioni podaci (FK `restrictOnDelete` na OCC → Entry):** soft delete Entry-ja **nije** usvojen; poslovno je **trajno** brisanje. Minimalna atomska strategija:

1. DB transaction;
2. `lockForUpdate` na Entry;
3. ponovna validacija statusa + authorization;
4. obriši zavisne child / pivot podatke koji blokiraju FK (OCC pripadaju Entry-ju; tag pivot; naslovna fotografija — interni zapis i fizički fajl cover-a ovog Entry-ja; proposals / proposal OCC ako postoje; lokalni audit/log ako je vezan na Entry);
5. detach pivota;
6. obriši Entry.

**Ne briši shared katalog:** `CulturalCategory`, `CulturalLocation`, `CulturalTag`, `CulturalOrganizer` — samo veze / child podatke Entry-ja. Naslovna fotografija **nije** shared katalog: trajno brisanje never-published Događaja **briše** pripadajući interni cover zapis i fajl (MED-19 / BM-MD-33). Arhiviranje i otkazivanje **ne** brišu cover (MED-20).

## 4.13 Direktan content update Objavljenog (Urednik / PATCH-063 / BR-292)

**Authorization invariant (svi uslovi):**

* actor = **Urednik**;
* `organizer_id === null` (direct / editorial tok);
* `status = published`.

**Dozvoljena polja (običan sadržaj):** naslov; opis; `organizer_manual_name` (opcion); kategorija; cover / naslovna veza; tagovi; druga usvojena sadržajna polja prema modelu.

**Ne** tretirati kao ordinary edit: postpone; OCC cancel; Event cancel; ostale lifecycle akcije.

**PublishedContentLock:** supersede **samo** za ovaj slučaj. Moderatorov Objavljeni sadržaj i dalje ide kroz **Prijedlog izmjene**.

**Cancelled / archived:** **nema** ordinary content edit/delete (izuzetak: opcion dopuna Entry `cancellation_reason` dok je Otkazan — §4.9).

**Konkurentnost:** koristiti postojeći EventWriter transaction model; recheck status + authorization prije upisa.

---

# 5. Autorizacija i ovlašćenja

Izvori

Business Model:
- BM-DG-05, BM-DG-08, BM-DG-09, BM-DG-10
- BM-ST-04, BM-ST-07, BM-ST-09
- BM-ORG-04, BM-ORG-05, BM-ORG-12
- BM-MOD-16
- BM-UR-02, BM-UR-06, BM-UR-07, BM-UR-09, BM-UR-11

Functional Specification:
- BR-007, BR-009, BR-013, BR-018, BR-021
- BR-028, BR-036–BR-040
- BR-045, BR-052
- BR-063, BR-064, BR-117

Logički model (bez middleware / framework detalja).

## 5.1 Matrica prava

| Radnja | Moderator | Urednik | Administrator platforme | Organizator (entitet) |
|--------|-----------|---------|-------------------------|------------------------|
| Kreirati događaj za svog Org. | Da — Aktivan Org. + aktivni kontekst | Da | Ne | Ne |
| Kreirati događaj bez Org. | Ne | Da (BM-UR-06) | Ne | Ne |
| Uređivati nacrt svog Org. | Da — kontekst | Da | Ne | Ne |
| Uređivati nacrt bez Org. | Ne | Da | Ne | Ne |
| Sačuvati nepotpun nacrt | Da | Da | Ne | Ne |
| Poslati na odobrenje | Da — svoj Org., validacija OK | Da (gdje model dozvoljava) | Ne | Ne |
| Povući zahtjev (Event Na odobrenju) | Ne (V1 / PO-DG-10) | — | Ne | Ne |
| Povući Prijedlog prije pregleda | Da | — | Ne | Ne |
| Pregledati Na odobrenju | Ne (osim sopstvenih nacrta/prijedloga po pravilima) | Da | Ne | Ne |
| Odobriti / vratiti na doradu | Ne | Da | Ne | Ne |
| Direktna objava draft→published | Ne | Da — **samo `organizer_id` null** | Ne | Ne |
| Direktan edit Objavljenog sadržaja | Ne — **Prijedlog** | Da — samo `organizer_id` null + published | Ne | Ne |
| Trajno brisanje draft Entry | Ne | Da — samo `organizer_id` null + draft | Ne | Ne |
| Pokrenuti prijedlog izmjene objavljenog | Da — svoj Org. | Da (gdje model već dozvoljava) | Ne | Ne |
| Otkazati objavljeni | Da — Aktivan Org. + kontekst | Da — bilo koji | Ne | Ne |
| Urediti sadržaj otkazanog | Ne | Ne | Ne | Ne |
| Unijeti / dopuniti razlog otkazivanja | Ne | Da — dok je Otkazan | Ne | Ne |
| Vratiti Otkazan → Objavljen | Ne | Ne | Ne | Ne |
| Ručno arhivirati | Ne | Ne | Ne | Ne |
| Automatsko arhiviranje | — | — | — | Sistem |
| Istaknuti / ukloniti isticanje | Ne; može predložiti na nacrtu (BR-381) | Da (BR-117; BR-381 i prije objave) | Ne | Ne |
| Naknadno povezati sa Org. | Ne | Da — samo Objavljen + bez Org. (BR-052; PO-DG-08/09) | Ne | Ne |
| Pristupiti kao Organizator | Ne | Ne | Ne | Ne — entitet nema prijavu |

## 5.2 Posebna pravila Moderatora

* Samo događaji **svog** Organizatora.
* Samo dok je Organizator **Aktivan**.
* Samo u **aktivnom moderatorskom kontekstu**.
* Ne objavljuje, ne direktno objavljuje, ne vraća otkazani događaj u Objavljen.
* Create/update: `organizer_id` mora biti postavljen na Org. konteksta; `organizer_manual_name` **mora biti null** (fail-closed — Request validation + domain invariant; Moderator ne smije podmetnuti ručni naziv).
* Objavljeni sadržaj: samo kroz **Prijedlog izmjene** (nema direct published content update).
* Delete Entry: **nije** podržan u V1 za Moderatorov tok.
* Ne mijenja sadržaj otkazanog događaja niti razlog otkazivanja.
* Nakon deaktivacije Organizatora ne izvršava poslovne radnje nad događajima tog Organizatora (BR-007, BR-049/BR-050 veza preko KK-TS-001).

## 5.3 Posebna pravila Urednika

* Pregled, odobravanje, vraćanje, objava.
* Create/update direct toka: `organizer_id` **uvijek null** (fail-closed — ne prihvata izbor registrovanog Org. kroz formu ni HTTP); opcion `organizer_manual_name`.
* Direktna objava samo kada `organizer_id === null` i publish gate ispunjen.
* Direktan content edit Objavljenog samo kada `organizer_id === null` i `status = published` (§4.13).
* Trajno brisanje samo `draft` + `organizer_id === null` (§4.12).
* Jednokratno naknadno povezivanje Objavljenog događaja bez Organizatora sa Aktivnim Organizatorom (BR-052; PO-DG-08 / PO-DG-09). Nakon BR-052 Entry prelazi u Moderator/proposal režim za sadržaj.
* Otkazivanje bilo kojeg objavljenog događaja; `cancellation_reason` **opcion**.
* Unos / dopuna razloga otkazivanja dok je status Otkazan.
* Ne vraća otkazani događaj u Objavljen; ne uređuje sadržajne podatke otkazanog/arhiviranog osim razloga otkazivanja (Otkazan).
* Ne kombinuje ulogu sa Moderatorom / običnim korisnikom u poslovnom modelu Kalendara (BM-UR-09).

## 5.4 Fail-closed security (PATCH-063)

Server-side (Request validation + service/domain invariant). **Ne** oslanjati se samo na Blade skrivanje dugmeta.

| # | Pravilo |
|---|---------|
| A | Urednik create/update: ne može podmetnuti registered `organizer_id` |
| B | Moderator create/update: ne može podmetnuti `organizer_manual_name` |
| C | Urednik delete: samo direct-flow `draft` |
| D | Urednik published direct edit: samo direct-flow `published` |
| E | Moderator published edit: i dalje proposal |
| F | Cancelled/archived: nema ordinary edit/delete |
| G | Moderator: nema direct publish |

## 5.5 Administrator platforme

Nije učesnik uredničkog toka događaja.  
Relevantan je isključivo kroz centralnu Evidenciju aktivnosti (KK-TS-012 / FT-003) — van normativnog toka KK-TS-003.

## 5.6 Organizator kao poslovni entitet

Organizator ne izvršava radnje.  
Ne prijavljuje se.  
Ne otkazuje, ne objavljuje i ne uređuje događaje.

---

# 6. Model podataka

Izvori

Business Model:
- BM-DG-01–BM-DG-10
- BM-ST-02
- BM-MD-25, BM-KO-02, BM-KO-03

Functional Specification:
- §5.4 (prikaz)
- BR-014, BR-018, BR-026, BR-045, BR-052
- BR-056–BR-062
- BR-064
- BR-117

Konceptualni model. Bez SQL, bez migracija, bez fizičkih tipova.

## 6.1 Dijagram odnosa

```mermaid
erDiagram
  ORGANIZATOR ||--o{ DOGADJAJ : "nosilac 0..1"
  DOGADJAJ ||--o{ ODRZAVANJE : ima
  ODRZAVANJE }o--o| LOKACIJA : "opciono"
  MANIFESTACIJA ||--o{ DOGADJAJ : "opciono 0..1"
  KATEGORIJA ||--o{ DOGADJAJ : "primarna 0..1"
  DOGADJAJ }o--o{ OZNAKA : "0..N"
  DOGADJAJ ||--o| NASLOVNA_FOTOGRAFIJA : "0..1"
  DOGADJAJ ||--o| PRIJEDLOG_IZMJENE : "0..1 aktivan"
  DOGADJAJ ||--o| ISTICANJE : "0..3 globalno"
```

## 6.2 Potvrđeni atributi

Atributi / svojstva potvrđeni usvojenim BM/FS (konceptualno):

| Atribut / svojstvo | Obrazloženje | Izvor |
|--------------------|--------------|-------|
| Identitet događaja | Jedinstvena identifikacija | tehnička nužnost agregata |
| Status | Tehnički: draft / pending_approval / published / cancelled / archived / rejected. UI draft: „U pripremi“ (Urednik) / „Nacrt“ (Moderator). UI rejected: „Odbijen“ | BM-ST-02, BM-ST-12, BR-062, BR-385, PATCH-063 |
| Organizator (referenca `organizer_id`) | 0..1 registrovani `CulturalOrganizer` | BM-DG-08, BR-018, BR-045 |
| Ručni naziv Organizatora (`organizer_manual_name`) | Nullable `string` na `cultural_event_entries`; analogija `location_manual_name`; bez indexa / backfill-a / defaulta; **ne** kreira Org. entitet | PATCH-063 / BR-288 |
| Primarna kategorija | 0..1; obavezna za slanje/objavu | BM-DG-06/07, BR |
| Oznake | 0..N, opcione | BM-DG-06 |
| Manifestacija | 0..1, opciono | BM-DG-02 |
| Vrijeme kreiranja | Automatski | BR-014 |
| Kreator | Automatski | BR-014 |
| Vrijeme posljednje izmjene | Automatski | BR-026 |
| Korisnik posljednje izmjene | Automatski | BR-026 |
| Naslov | Potvrđen kao sadržaj prikaza / uređivanja | FS §5.4, §5.5.4 |
| Opis | Opcioni u prikazu | FS §5.4 |
| Naslovna fotografija | `0..1`; interni `cover_media_id` dozvoljen kao tehnička veza; prikaz uvijek ima sliku (direktno ili statički fallback) | FS §5.4.4, BM-MD-18–BM-MD-25 |
| Indikator istaknutosti | Najviše tri istaknuta globalno | BR-117 |
| Postojanje ≥1 održavanja | Preduslov slanja/objave | BM-DG-01 |
| Razlog otkazivanja Entry (`cancellation_reason`) | Postojeći `text` nullable; **opcion** pri cancel; može javno; jedino sadržajno polje izmjenjivo dok je Otkazan | BM-DG-10, BR-063, BR-064, BR-295 |

**XOR Organizator (domain invariant):**

```text
(organizer_id != null AND organizer_manual_name IS NULL)   -- Moderator / registrovani
XOR
(organizer_id IS NULL AND organizer_manual_name IS NOT NULL) -- Urednik sa ručnim nazivom
XOR
(organizer_id IS NULL AND organizer_manual_name IS NULL)     -- Urednik bez navedenog Org. (dozvoljeno)
```

Zabranjeno: `organizer_id != null` **i** non-null `organizer_manual_name` istovremeno.

## 6.3 Referencirani atributi

Svojstva koja KK-TS-003 referencira, a čiji puni model pripada drugim TS:

| Referenca | Vlasnik | Napomena za KK-TS-003 |
|-----------|---------|-------------------|
| Održavanje (termin, status, lokacija) | KK-TS-004 / KK-TS-006 | Broj i završetak uslovljavaju validacije i arhivu |
| Kategorija / oznake | KK-TS-007 | Primarna obavezna za slanje/objavu |
| Naslovna fotografija | MED / KK-TS-003 / KK-TS-010 | Upload u kontekstu Događaja; nema reuse; nije poslovni objekat |
| Organizator / kontekst Moderatora | KK-TS-001 | Autorizacija i pripadnost |
| Javni prikaz | KK-TS-009 | Potrošač javne verzije |

## 6.4 Otvoreni atributi

Tačan katalog polja obrasca događaja (obavezna/opciona, tipovi, ograničenja dužine, dodatna polja) **nije u potpunosti usvojen** — **Otvoreno pitanje N-DG-02** (§12).

Ne popunjava se pretpostavkama.

Takođe otvoreno:

* tehnički model skladištenja verzija / prijedloga izmjena — **N-DG-04**;
* dodatna polja van potvrđenog skupa iz §6.2.

## 6.5 Integritet

* Status samo iz dozvoljenog skupa.
* Kardinalnost registrovanog Organizatora: 0 ili 1.
* **XOR** `organizer_id` / `organizer_manual_name` (§6.2); oba null dozvoljena za Urednikov Entry.
* Kardinalnost Manifestacije: 0 ili 1.
* Najviše jedan aktivan prijedlog izmjene.
* Najviše tri istaknuta događaja u sistemu u datom trenutku.
* Lokacija se ne čuva kao atribut događaja.
* Dok je status **Otkazan**, sadržajni atributi su neizmjenjivi osim razloga otkazivanja (BM-DG-10, BR-064).
* Prelaz Otkazan → Objavljen nije dio dozvoljenog skupa prelaza (BM-DG-09, BM-ST-09, BR-064).
* `draft` nema ulaz iz published/cancelled/archived → osnova za delete gate (§4.12).

## 6.6 Budući migration inventory (dokumentaciono; PATCH-063)

**Ne kreirati migration fajlove u ovom TS patch-u.** Buduća implementacija:

| Tabela | Kolona | Tip | Nullable | Index | Backfill | Default | Rollback | Razlog |
|--------|--------|-----|----------|-------|----------|---------|----------|--------|
| `cultural_event_entries` | `organizer_manual_name` | `string` (isto kao `location_manual_name`) | DA | NE | NE | NE | drop column | Ručni naziv neregistrovanog Org. |

Entry `cancellation_reason` **već postoji** — ne dodavati novu kolonu; samo promijeniti validation (required → optional).

OCC razlozi (`postponement_reason`, OCC `cancellation_reason`) — **KK-TS-004**.

---

# 7. Validacije

Izvori

Business Model:
- BM-DG-01, BM-DG-04, BM-DG-05, BM-DG-07, BM-DG-08, BM-DG-09, BM-DG-10
- BM-ST-04, BM-ST-07, BM-ST-08, BM-ST-09
- BM-TR-12 (referenca)

Functional Specification:
- BR-017–BR-019, BR-028–BR-030
- BR-033, BR-034, BR-040
- BR-063–BR-065
- BR-012, BR-018
- BR-131

## 7.1 Poslovna pravila — tehnička interpretacija

Za svako relevantno pravilo: implementaciona posljedica (bez kopiranja BM teksta).

| Oznaka | Tehnička interpretacija |
|--------|-------------------------|
| BM-DG-01 / BR-017 | Blokirati slanje/objavu ako nema ≥1 održavanje; dozvoliti 0 samo u Nacrtu |
| BM-DG-02 | Dozvoliti 0..1 vezu na Manifestaciju; zabraniti >1 |
| BM-DG-03 | Ne modelirati lokaciju na događaju; čitati je preko održavanja |
| BM-DG-04 / BR-065 | Job/proces Sistema: ako sva održavanja završena i status ∈ {Objavljen, Otkazan} → Arhiviran |
| BM-DG-05 / BR-063 | Autorizovati otkaz po matrici §5; ulaz samo Objavljen |
| BM-DG-06/07 | Zahtijevati primarnu kategoriju pri slanju/objavi; dozvoliti odsustvo u Nacrtu |
| BM-DG-08 / BR-018 / BR-045 / BR-052 | Enforce 0..1 Org.; direktna objava samo pri 0; naknadno povezivanje samo Objavljen + null → Aktivan Org (jednosmjerno) |
| BM-DG-09 / BR-064 | Odbijati Otkazan → Objavljen; novi program = novi zapis; Odgođen (KK-TS-004) = jedini mehanizam promjene termina |
| BM-DG-10 / BR-064 | Dok je Otkazan: read-only sadržaj; dozvoliti samo izmjenu razloga otkazivanja (Urednik) |
| BM-ST-04 / BR-028 | Zabraniti Nacrt→Objavljen ako Org. postoji |
| BM-ST-05 / BR-040 | Vraćanje zahtijeva razlog; status → Nacrt |
| BM-ST-07 | Otkaz po matrici; nema reaktivacije / ponovne objave |
| BM-ST-08 | Arhiva i iz Otkazan |
| BM-ST-09 | Svaki nedozvoljeni prelaz → odbijanje (uključujući Otkazan → Objavljen) |
| BM-TR-12 / BR-131 | Promjena termina postojećeg događaja samo preko Odgođen na održavanju (granica KK-TS-004) |
| BR-012 | Odbiti drugi aktivni prijedlog izmjene |
| BR-019 | Bez autosave nacrta pri napuštanju |
| BR-033/034 | Event: povlačenje VAN V1; Proposal: povlačenje samo prije početka pregleda |
| BR-052 | Samo Objavljen + `organizer_id` null; Aktivan Org; jednosmjerno; ne mutira sadržaj/istoriju/javne verzije; ne kreira Prijedlog |

## 7.2 Tabela validacija po toku

| Validacija | Kada | Ko / šta | Posljedica |
|------------|------|----------|------------|
| Kreator ovlašćen (Mod kontekst / Urednik) | Kreiranje | Sistem | Odbijanje ako nema prava |
| Org. Aktivan za Moderatorsko kreiranje | Kreiranje / uređivanje | Sistem | Odbijanje ako Org. deaktiviran |
| Nacrt može biti nepotpun | Čuvanje nacrta | Sistem | Dozvoljeno čuvanje |
| ≥1 održavanje | Slanje / objava / direktna objava | Sistem | Blokada + greške |
| Primarna kategorija izabrana | Slanje / objava / direktna objava | Sistem | Blokada + greške |
| Ostali obavezni uslovi (katalog polja) | Slanje / objava | Sistem | Blokada; tačan katalog = N-DG-02 |
| Događaj sa Org. ne ide Nacrt→Objavljen | Direktna objava | Sistem | Odbijanje |
| Direktna objava samo Urednik | Direktna objava | Sistem | Odbijanje za Moderatore |
| Status = Nacrt | Slanje | Sistem | Odbijanje inače |
| Povlačenje prije pregleda | Povlačenje | Sistem | Ako pregled počeo → odbijanje |
| Razlog vraćanja obavezan | Vraćanje na doradu | Sistem | Blokada bez razloga |
| Max 1 aktivan prijedlog | Pokretanje izmjene | Sistem | Odbijanje drugog |
| Status = Objavljen | Otkazivanje | Sistem | Odbijanje inače |
| `cancellation_reason` opcion | Otkazivanje Entry | Sistem | Dozvoljeno null; ako popunjen — dužina/text validacija |
| Status = draft + organizer_id null + Urednik | Trajno brisanje Entry | Sistem | Inače odbijanje |
| Status = published + organizer_id null + Urednik | Direktan content update | Sistem | Inače odbijanje / proposal path |
| XOR organizer_id / organizer_manual_name | Create/update | Sistem | Odbijanje ako oba non-null |
| Urednik: organizer_id zabranjen u requestu | Create/update direct | Sistem | Odbijanje / strip fail-closed |
| Moderator: organizer_manual_name zabranjen | Create/update | Sistem | Odbijanje |
| Status = Objavljen i Org. null | Naknadno povezivanje (BR-052) | Sistem | Odbijanje inače |
| Org. Aktivan | Naknadno povezivanje (BR-052) | Sistem | Odbijanje ako nije Aktivan |
| Org. još null pri upisu | Naknadno povezivanje (BR-052) | Sistem | Odbijanje ako je već povezan (konkurentnost) |
| Mod: Aktivan Org. + kontekst | Otkazivanje Moderatorom | Sistem | Odbijanje inače |
| Otkazan → Objavljen zabranjen | Pokušaj ponovne objave / reaktivacije | Sistem | Odbijanje (BR-064, BM-ST-09) |
| Status = Otkazan → sadržaj read-only | Izmjena sadržajnih polja | Sistem | Odbijanje (BM-DG-10) |
| Samo Urednik; samo razlog otkazivanja | Unos/dopuna razloga dok je Otkazan | Sistem | Odbijanje inače |
| Sva održavanja završena | Arhiviranje | Sistem | Prelaz; inače bez akcije |
| Status ∈ {Objavljen, Otkazan} | Arhiviranje | Sistem | Inače bez akcije |
| Nedozvoljen statusni prelaz | Bilo koja promjena statusa | Sistem | Odbijanje (BM-ST-09) |

## 7.3 Tehničke validacije

* Referencirani Organizator, kategorija, medij, održavanje moraju postojati kada su navedeni.
* Audit polja kreiranja / izmjene / odluke nisu ručno izmjenjiva nakon upisa.
* Istovremeni urednički pregled istog prijedloga ne smije proizvesti dvije kontradiktorne konačne odluke bez kontrolisanog ishoda (jedna važeća odluka).
* Mehanizam zaključavanja nije propisan u BM/FS — implementacioni izbor uz poštovanje BR-023/037.

---

# 8. Evidencija aktivnosti (Audit)

Izvori

Business Model:
- BM-AL-01–BM-AL-08 (okvir)
- BM-ST-07, BM-ST-08
- BM-DG-10

Functional Specification:
- BR-014, BR-026, BR-031, BR-043
- §5.16 katalog Događaji
- BR-171, BR-182, BR-183

KK-TS-003 ne projektuje FT-003 / KK-TS-012.

## 8.1 Lokalni audit tragovi

| Događaj | Ko | Kada | Šta se bilježi |
|---------|----|------|----------------|
| Kreiranje događaja | Moderator / Urednik | Pri kreiranju | creator, created_at, Organizator (ako postoji) — BR-014 |
| Izmjena sadržaja | Moderator / Urednik | Pri čuvanju (status ≠ Otkazan) | last_modified_at, user — BR-026 |
| Slanje na odobrenje | Moderator / Urednik | Pri uspješnom slanju | vrijeme, izvršilac — BR-031 |
| Urednička odluka | Urednik | Odobrenje / vraćanje | Urednik, vrijeme, vrsta; razlog ako vraćanje — BR-043 |
| Unos / dopuna razloga otkazivanja | Urednik | Dok je status Otkazan | vrijeme, Urednik; sadržaj napomene — BM-DG-10, BR-064 |
| Početak / kraj zaključavanja pregleda | Sistem / Urednik | Po BR-023/024 | lokalno za kontrolu toka; nije stavka centralnog kataloga |

Lokalni tragovi nisu ručno izmjenjivi i nisu zamjena za centralnu evidenciju (BR-171).

## 8.2 Emisija ka centralnoj Evidenciji (KK-TS-012)

U skladu sa katalogom Događaji, KK-TS-003 mora biti u stanju emitovati:

| Događaj | Izvršilac |
|---------|-----------|
| Kreiranje događaja | Moderator / Urednik |
| Slanje na odobrenje | Moderator / Urednik |
| Vraćanje na doradu | Urednik |
| Ponovno slanje na odobrenje | Moderator / Urednik |
| Odobravanje događaja | Urednik |
| Direktna objava Urednika | Urednik |
| Isticanje / uklanjanje isticanja | Urednik |
| Otkazivanje događaja | Moderator / Urednik |
| Unos / dopuna razloga otkazivanja | Urednik |
| Odlaganje održavanja | (granica KK-TS-004; emisija događaja vezana za događaj) |
| Otkaz pojedinačnog održavanja | (granica KK-TS-004) |
| Promjena termina / lokacije održavanja | (granica KK-TS-004) |
| Podnošenje / odobravanje / vraćanje prijedloga izmjena | Moderator / Urednik |
| Automatsko arhiviranje | **Sistem** |

**Ne emituju se** u centralnu evidenciju: uređivanje nacrta, sitne korekcije, lock/unlock, pregled bez izmjena, pokušaj ponovne objave otkazanog događaja (nije dozvoljena poslovna radnja; BR-064), ostale operativne radnje bez poslovnog značaja (FS §5.16).

Emisija **„Ponovna objava događaja“** nije dio kataloga Događaji nakon PATCH-FS-053.

---

# 9. Integracije

Izvori

Business Model:
- BM-DG-01–BM-DG-10
- BM-ORG-04, BM-ORG-12
- BM-UR-06, BM-UR-07
- BM-TR-12 (referenca)

Functional Specification:
- BR-007, BR-018, BR-045, BR-052
- BR-056–BR-061
- BR-131
- BR-182

Samo granice. Bez tehničkih modela ciljnih TS dokumenata.

| TS | Granica prema KK-TS-003 |
|----|----------------------|
| **KK-TS-001** | Pripadnost Organizatoru; aktivni kontekst; status Org.; ovlašćenja Moderatora; deaktivacija → prestanak moderatorskih radnji; naknadno povezivanje |
| **KK-TS-004** | Održavanja događaja; preduslov ≥1; završetak svih → signal za arhivu; statusi održavanja (Odgođen = jedini mehanizam promjene termina postojećeg događaja; otkaz termina) |
| **KK-TS-005** | Opciona pripadnost Manifestaciji (0..1) |
| **KK-TS-006** | Lokacija preko održavanja |
| **KK-TS-007** | Primarna kategorija i oznake; statičke kategorijske fallback fotografije |
| **KK-TS-008** | **SUPERSEDED / HISTORICAL** — nije aktivni SSOT; naslovna fotografija = ovaj dokument / MED |
| **KK-TS-009** | Potrošač javne / arhivirane vidljivosti; istaknuti događaj; fallback prikaz |
| **KK-TS-010** | Operativni UI prostor radnji Moderatora i Urednika |
| **KK-TS-011** | Potrošač poslovno značajnih promjena statusa/sadržaja (okidači Newslettera) — bez modela Newslettera ovdje |
| **KK-TS-012** | Prima emisije iz §8.2; ne upravlja lifecycle događaja |

---

# 10. Nefunkcionalni zahtjevi

Izvori

Business Model:
- BM-AL-04, BM-AL-05
- BM-ST-09

Functional Specification:
- BR-012, BR-023, BR-037
- BR-065
- BR-182

## 10.1 Sigurnost

* Autorizacija po matrici §5; zabraniti cross-tenant pristup tuđim Organizatorima.
* Direktna objava strogo uslovljena odsustvom Organizatora.
* Audit zapisi odluka nisu izmjenjivi kroz redovno korišćenje.

## 10.2 Performanse

* Provjera ovlašćenja i statusnog prelaza mora biti dovoljno brza za Urednički portal.
* Automatsko arhiviranje mora moći obraditi skup događaja čija su održavanja istekla, bez ručne intervencije.
* Konkretni pragovi nisu usvojeni u BM/FS — ne uvode se ovdje.

## 10.3 Integritet

* Nedozvoljeni statusni prelazi moraju biti odbijeni, uključujući Otkazan → Objavljen.
* Javna verzija mora ostati konzistentna sa BR-006 tokom prijedloga izmjena.
* Arhiviranje ne smije ostaviti događaj u Objavljen/Otkazan ako su sva održavanja završena (konvergencija Sistema).
* Sadržaj otkazanog događaja mora ostati neizmjenjiv osim razloga otkazivanja (BM-DG-10).

## 10.4 Konkurentnost

* Jedan aktivan prijedlog izmjene (BR-012).
* Zaključavanje tokom pregleda (BR-023/037).
* Jedna važeća urednička odluka po prijedlogu.

## 10.5 Proširivost

* Model mora dozvoliti dopunu kataloga polja nakon zatvaranja N-DG-02 bez lomljenja lifecycle-a.
* Verzijski model (N-DG-04) mora se moći uvesti bez promjene usvojenih statusa.

## 10.6 Održavanje

* KK-TS-003 ostaje usklađen sa BM/FS; nova poslovna pravila ulaze isključivo preko BM/FS.
* Odstupanja trenutne implementacije vode se u Technical Overview, ne u ovom dokumentu.

---

# 11. Granice V1 (Out of Scope)

Izvori

Business Model:
- BM-DG-*, BM-ST-*
- BM-04 / BM-10 usvojeno

Functional Specification:
- §5.4.9 (isključenja prikaza)
- BR-044
- §5.16 (šta ne ulazi u evidenciju)

Usvojene granice V1 za KK-TS-003:

1. Ovaj dokument ne projektuje implementaciju (kod, Laravel, SQL, migracije, API ugovore i rute).
2. Puni tehnički modeli Održavanja, Manifestacije, Lokacije, Kategorija, Medija, Portala, Newslettera i Evidencije nisu dio KK-TS-003 (samo granice §9).
3. Trajno odbijanje događaja uvedeno je CR-012 samo za događaj na odobrenju podoban za odbijanje (BR-385). Raniji BR-044 ostaje istorijski zapis.
4. Ručno arhiviranje nije dio V1.
5. Izlaz iz statusa Arhiviran nije usvojen u V1.
6. Prelaz Otkazan → Objavljen, ponovna objava i reaktivacija otkazanog događaja nisu dio V1 (BM-DG-09, BR-064).
7. Funkcionalnosti prikaza isključene u FS §5.4.9 (galerija, ugrađena mapa, share/print, lični kalendar, kontakt/web/društvene mreže Organizatora, dokumenti, cijena, rezervacije, SEO) nisu dio obuhvata ovog TS-a. CR-017 dodaje javni link „Uputstva za dolazak“ kada kataloška Lokacija održavanja ima koordinate; ugrađena javna mapa se ne uvodi.
8. Autosave nacrta pri napuštanju obrasca nije dio V1 (BR-019).
9. Detaljan dizajn FT-003 / KK-TS-012 nije dio KK-TS-003.

---

# 12. Otvorena pitanja

Pitanja za odluku Product Ownera ili tehničku razradu koja **nije** zatvorena usvojenim BM/FS. Bez predloženih odgovora.

Ne vraćaju se: N-DG-01, N-DG-05, N-DG-06 (zatvorena).

Napomena: N-DG-01 (PATCH-035) je zatvoren; dio koji je dozvoljavao Otkazan → Objavljen supersedovan je odlukom PO-DG-07 / BM PATCH-053 / FS PATCH-FS-053 (terminalnost Otkazan).

1. **N-DG-02** — Koji je tačan katalog polja obrasca događaja (obavezna i opciona polja, ograničenja, tipovi) za V1, izvan već potvrđenih svojstava u §6.2?
2. **N-DG-03** — Kojim kanalom sistem obavještava Urednika o slanju događaja na odobrenje (BR-032), s obzirom da FS ostavlja kanal kao tehničku odluku?
3. **N-DG-04** — Kako se tehnički skladište i povezuju verzije događaja / aktivni prijedlog izmjene, uz poštovanje BR-006–BR-012 (javno uvijek posljednja odobrena verzija)?

---

# 13. Matrica sljedivosti

Rule-level i sekcijska sljedivost.

| TS sekcija | BM | FS / BR | FT | Ostali TS |
|------------|----|---------|----|-----------|
| §1 Pregled | BM-04, BM-10; BM-DG-01–BM-DG-10 | §5.4–§5.5, §5.7.1–§5.7.2; BR-131 | FT-001 | KK-TS-001 (veza) |
| §2 Principi | BM-DG-08/09/10, BM-ST-04/07/08/09, BM-TR-12 | BR-006, BR-018, BR-028, BR-064, BR-065, BR-131 | FT-001 | KK-TS-004 |
| §3 Tehnički model | BM-DG-01–BM-DG-10, BM-ST-02 | BR-013–BR-018, BR-025, BR-045, BR-056–BR-062, BR-117, BR-131 | FT-001 | KK-TS-001, KK-TS-004–KK-TS-007; KK-TS-008 SUPERSEDED |
| §4.3 Nacrt | BM-ST-03 | BR-013–BR-021 | FT-001 | KK-TS-001 |
| §4.4 Slanje | BM-ST-04, BM-DG-01, BM-DG-07 | BR-017, BR-028–BR-035 | FT-001 | KK-TS-004, KK-TS-007 |
| §4.5 Pregled / odobrenje | BM-ST-05, BM-ST-06 | BR-023, BR-027, BR-036–BR-044 | FT-001 | KK-TS-010 |
| §4.6 Direktna objava | BM-ST-04, BM-DG-08, BM-UR-06 | BR-018, BR-028, BR-045 | FT-001 | KK-TS-001 |
| §4.7 Izmjene objavljenog | — | BR-006–BR-012, BR-025 | FT-001 | — |
| §4.8 Otkazivanje | BM-DG-05, BM-DG-10, BM-ST-07, BM-MOD-16, BM-ORG-12, BM-UR-11 | BR-007, BR-063, BR-064 | FT-001 | KK-TS-001 |
| §4.9 Terminalnost Otkazan | BM-DG-09, BM-DG-10, BM-ST-07, BM-ST-09, BM-UR-11, BM-TR-12 | BR-064, BR-131 | FT-001 | KK-TS-004 |
| §4.10 Arhiviranje | BM-DG-04, BM-ST-08 | BR-065, BR-066 | FT-001 | KK-TS-004 |
| §4.11 Naknadno povezivanje | BM-UR-07, BM-DG-08 | BR-052 | FT-001 | KK-TS-001 |
| §5 Autorizacija | BM-DG-05/08/09/10, BM-ST-04/07/09, BM-MOD-16, BM-UR-* | BR-007, BR-018, BR-028, BR-063, BR-064, BR-117 | FT-001 | KK-TS-001 |
| §6 Model podataka | BM-DG-*, BM-DG-10, BM-ST-02 | §5.4; BR-014, BR-018, BR-062, BR-064, BR-117 | FT-001 | KK-TS-004–KK-TS-007; MED / KK-TS-010 |
| §7 Validacije | BM-DG-*, BM-DG-09/10, BM-ST-04/07/08/09, BM-TR-12 | BR-017–BR-019, BR-028–BR-030, BR-063–BR-065, BR-131 | FT-001 | KK-TS-004 |
| §8 Audit | BM-AL-*, BM-ST-08, BM-DG-10 | BR-014, BR-026, BR-031, BR-043; §5.16; BR-182/183 | FT-001 / FT-003 | KK-TS-012 |
| §9 Integracije | BM-DG-*, BM-ORG-12, BM-TR-12 | BR-045, BR-052, BR-056+, BR-131 | FT-001 | KK-TS-001, KK-TS-004–KK-TS-012 |
| §10 NFR | BM-ST-09 | BR-012, BR-023, BR-064, BR-065 | FT-001 | — |
| §11 Granice V1 | BM-04/10, BM-DG-09 | BR-044, BR-064; §5.4.9 | FT-001 | — |
| §12 Otvorena | — | BR-032 (kanal); katalog polja; verzije | FT-001 | — |

---

# 14. Napomene za implementaciju

Ovo poglavlje je strogo nenormativno.

1. Pri implementaciji prvo uspostaviti statusni motor i matricu autorizacije (§4–§5), zatim sadržajna polja nakon zatvaranja N-DG-02.
2. Automatsko arhiviranje treba tretirati kao sistemski proces ovisan o signalu završetka održavanja iz KK-TS-004.
3. Direktnu objavu implementirati kao zasebnu dozvoljenu tranziciju sa tvrdom provjerom odsustva Organizatora — ne kao opšti bypass odobravanja.
4. Status Otkazan tretirati kao terminalan za povratak u Objavljen; UI/API ne smiju nuditi ponovnu objavu niti uređivanje sadržaja osim razloga otkazivanja.
5. Verzijski model (N-DG-04) odabrati tako da javni portal nikada ne čita neodobrene prijedloge.
6. Trenutna implementacija i odstupanja ostaju u `docs/tehnicka-dokumentacija/cultural-calendar.md` (Technical Overview), ne u KK-TS-003.
7. Emisije ka KK-TS-012 držati usklađenim sa katalogom FS §5.16; ne proširivati katalog kroz TS; ne emitovati „Ponovna objava događaja“.
8. **PO-EV-01:** Postojeći `CulturalEvent` / `cultural_events` podaci su isključivo testni/prototipski i nisu predmet migracije ni backfill-a u novi model. Implementacija uspostavlja kanonski model Događaj (+ Održavanja prema KK-TS-004) direktno prema ovom TS-u, bez dual-write i bez adaptera radi očuvanja legacy zapisa. Privremeni flat model ostaje samo do cutover-a na novi domen.
9. **MED closeout (v0.1.13):** naslovna fotografija Događaja (`0..1`, upload u kontekstu, bez reuse/kataloga) = **IMPLEMENTED / VERIFIED**. Trajno brisanje never-published briše interni cover + fajl; cancel/archive zadržavaju cover. Cleanup komanda `cultural-media:cleanup` je ručna, default preview, destruktivno samo `--delete`, scope `public/cultural-media/`. Obsolete kolone `cultural_media` se ne čiste u ovom closeout-u.

# 15. Moderatorsko kreiranje i prenos datuma (CR-006, KK-BUG-005)

Sljedivost: BM-DG-14, BM-DG-15 → BR-373, BR-374, BR-375 → `CulturalModeratorEventEntryController`, `CulturalEventEntryController`, `CalendarCreateDatum`.

**Stanje:** lokalno implementirano i validirano na grani `feature/kk-bug-003-calendar-create`. Integrisano kroz PR #112 i produkcijski prihvaćeno 30.12.2026.

## 15.1 Transakcija i fotografija

`CulturalModeratorEventEntryController@store` upisuje događaj i neprazne redove održavanja unutar `DB::transaction`, unutar `EventCoverBinder::persistDirectEvent`. Naslovna fotografija se skida prije transakcije. Ako upis održavanja ili slanje baci `CulturalEventDomainException`, korisnik se vraća na formu sa unosom. Ako transakcija padne, `discardIngested` uklanja nerefencirani medijski red i fizički fajl.

CR-016: forma ima „Otkaži“, „Sačuvaj nacrt“ i „Pošalji na odobrenje“. Zahtjev mora nositi tačno jedan `moderator_action`. JS prije isključivanja dugmadi kopira `event.submitter` u skriveno polje i skida `name` sa dugmadi. Prazna lista čuva nacrt bez održavanja. Dodata održavanja ulaze u istu transakciju. „Pošalji na odobrenje“ u istoj transakciji kreira Događaj, upisuje Održavanja, po potrebi predlog isticanja dok je Događaj još nacrt, i poziva `submitForApproval`. Poslije uspješnog slanja otvara se postojeći zaključani pregled na odobrenju. EV-01, EV-22 i EV-02 idu tek poslije uspješnog commita. Jednokratni token forme, database cache i `cache_locks` odbijaju ponovljeni i konkurentni zahtjev iste forme. Ključevi tokena su odvojeni od uredničkog CR-009 tokena. `old()` poslije neuspješne validacije vraća podatke događaja i dodata održavanja. Ako je fotografija bila izabrana, forma javlja da je treba izabrati ponovo. Backend i dalje prihvata `skip_occurrences` radi kompatibilnosti; forma ga ne šalje. Izmjena nacrta i postojeće slanje sa izmjene ostaju. Moderator nema direktnu objavu.

## 15.2 Urednički prenos

Uredničko kreiranje koristi istu tabelu pripremljenih termina kao moderatorsko kreiranje. `prefill_datum` ostaje skriveno polje. Poslije „Sačuvaj nacrt“ redirect ide na izmjenu sa filtriranim datumom. Poslije „Objavi događaj“ redirect ide na objavljeni Događaj. `firstOccurrencePrefill` vraća `null` kada održavanja već postoje. `old()` ima prednost poslije neuspješne validacije i vraća pripremljene termine.

## 15.3 Generator na kreiranju (CR-007)

Produkcijski prihvaćeno 30.12.2026. Moderator i Urednik na kreiranju otvaraju isti modal generatora. Pregled i potvrda ne upisuju. Potvrđeni redovi ulaze u privremenu tabelu, bez brisanja ranije dodatih održavanja. Urednik može i pojedinačno dodati, izmijeniti i ukloniti pripremljeni termin. Konačno čuvanje događaja i održavanja je jedna transakcija. Ako urednik ne pripremi termin, ostaje raniji tok bez održavanja. Detalj generatora: KK-TS-004 §16.

## 15.4 Urednička izmjena nacrta i objavljene stranice

Urednička izmjena nacrta koristi kompaktnu tabelu termina, modal za dodavanje i izmjenu, potvrdu uklanjanja, zajednički generator i jedinstven izbor lokacije sa „Druga lokacija“. Urednička ovlašćenja, statusi i posebne akcije ostaju. Širina stranice je najviše 960 px. CR-018: redosljed sekcija je podaci događaja, vrijeme održavanja, isticanje, upravljanje nacrtom. „Objavi događaj“ čuva trenutne izmjene i objavljuje u jednoj transakciji, samo za nacrt bez Organizatora. Ovlašćeno brisanje stoji u istoj kartici kao „Obriši nacrt“, lijevo od ostalih akcija, uz postojeću potvrdu. Upozorenje se prikazuje samo kada nedostaje odgovarajuće održavanje. Token forme štiti od ponovljenog zahtjeva. Pomoćne akcije privremeno čuvaju nesačuvani sadržaj glavne forme, bez upisa događaja. Vlasnik je 28.12.2026 potvrdio praktičnu validaciju U1, U2 i M1: 3/3 PASS. Lokalno commitovan. Produkcijski prihvaćen 30.12.2026; status Closed.

Objavljena urednička stranica, sa organizatorom i bez organizatora, koristi isti kontejner od 960 px, kartice pune širine i postojeće akcije životnog ciklusa. CR-008 je implementiran i produkcijski prihvaćen 30.12.2026: Urednik može označiti isticanje prije objave; Moderator predlaže; javni prikaz čeka objavu. Vlasnik je potvrdio praktičnu poslovnu validaciju 13/13. Korisnički naslovi sekcija su „Objavljivanje događaja“, „Odlučivanje o događaju“ i „Upravljanje događajem“. Prije produkcijskog prihvatanja 30.12.2026 produkcija je dozvoljavala isticanje samo na već objavljenom događaju. Uredničko kreiranje koristi „Sačuvaj nacrt“, „Objavi događaj“ i „Otkaži“. Poslije nacrta otvara se izmjena. Poslije uspješne objave otvara se objavljeni Događaj. Create, pripremljena Održavanja i objava su jedna transakcija. Neuspjeh ne ostavlja Događaj, Održavanje ni nerefenciranu fotografiju. CR-013: ako pripremljeni skup sadrži istekli novi termin, cijela transakcija se odbija; direktna objava dodatno zahtijeva planirano tekuće ili predstojeće održavanje. EV-01 i EV-06 idu tek poslije uspješnog commita. Jednokratni token forme, database cache i `cache_locks` odbijaju ponovljeni i konkurentni zahtjev iste forme. Dvije forme sa istim sadržajem ostaju dva Događaja. Kasnija objava sačuvanog nacrta ostaje. CR-010 koristi zajednički modal „Odgodi održavanje“ i „Odredi novi termin“. Modalni prozori koriste zajednički vizuelni standard iz KK-TS-004 §18. Vlasnik je praktično potvrdio ispravan rad CR-010 kod Urednika i usvojeni vizuelni prikaz sekcija odgađanja i otkazivanja. To nije kompletna praktična validacija svih scenarija CR-010. Detalj: KK-TS-004 §17 i §18.
