# Digital Kotor
# Poslovni profil: Konkurs za podršku ženskom preduzetništvu
## Modul: Konkursi

**Oznaka dokumenta:** KN-BM-003
**Naziv:** Poslovni profil: Konkurs za podršku ženskom preduzetništvu
**Modul:** Konkursi
**Namespace:** KN
**Tip konkursa:** Žensko preduzetništvo
**Status dokumenta:** USVOJEN
**Verzija:** 1.0.28
**Datum:** 2026-12-04

Povezani dokumenti:

* Registar oznaka: **KN-RG-001** — `docs/reference/Registar-skracenica-i-oznaka-dokumentacije-Konkursi.md`
* Zajednički poslovni model modula Konkursi: **KN-BM-001** — `docs/business-model/Business_Model_Konkursi.md` (USVOJENO v0.2.11)
* Zajedničke funkcionalnosti modula Konkursi: **KN-FS-001** — `docs/functional-specifications/Functional-Specification_Konkursi.md` (USVOJENO v0.2.13)
* Zajednička tehnička specifikacija modula Konkursi: **KN-TS-001** — `docs/technical-specifications/Technical-Specification_Konkursi.md` (NACRT v0.1.0)
* Funkcionalni profil ovog konkursa: **KN-FS-003** — `docs/functional-specifications/Functional-Specification_Konkursi_Zensko_Preduzetnistvo.md` (v1.0.24)

Ovaj dokument **ne** mijenja `KN-BM-001`. Zajednička pravila se ne ponavljaju osim koliko je potrebno da profil bude samodovoljan (`BM-KN-008`).

Ovaj dokument **ne** tvrdi da je opisano ponašanje već implementirano na Platformi. Implementacija se usklađuje sa ovim profilom kroz FS/TS, a ne obrnuto (`BM-KN-012`).

---

# Istorija verzija

| Verzija / PATCH | Datum | Opis |
|-----------------|--------|------|
| 1.0.0 | 2026-08-26 | Usvojen poslovni profil Konkursa za podršku ženskom preduzetništvu prema Odluci 027/26 i završenom poslovnom modelovanju. Evidentirana dva otvorena pravna pitanja. |
| 1.0.1 / KN-PATCH-BM-001 | 2026-08-26 | Zatvorena OPEN LEGAL ISSUE #1 i OPEN LEGAL ISSUE #2. Usvojeno: (1) pri preklapanju 20% sa 10% ili 5% primjenjuje se maksimalna granica od 20%; procenti se ne sabiraju; 20% nije automatski dodijeljeni iznos; (2) Komisija može raspisati drugi Javni konkurs; raspisivanje nije automatsko; ako Komisija odluči da raspiše drugi Konkurs, mora biti raspisan najkasnije do isteka trećeg kvartala tekuće godine. |
| 1.0.2 / KN-PATCH-BM-002 | 2026-08-26 | Usklađenje sa Odlukom 027/26 i usvojenim FS tokom: (1) U pripremi / Podnesena / Povučena — Podnesena nije izmjenjiva; (2) eliminatorni kriterijum 1 iz čl. 19 obrađuje se kroz provjeru potpunosti i Prigovor iz čl. 17; (3) Obrazac 3 i nacrt ocjena od prve sjednice; kriterijum 10 tek nakon usmenog; (4) nepromjenjivost tek nakon završavanja individualnog ocjenjivanja, ne pri čuvanju nacrta. |
| 1.0.3 / KN-PATCH-BM-003 | 2026-08-28 | Usklađenje povlačenja Prijave: nakon uspješnog podnošenja Prijava je Podnesena; Podnositeljka je ne može mijenjati, povući, obrisati ni ponovo podnijeti. U V1 nema stanja Povučena ni povlačenja Podnesene Prijave sa strane Podnositeljke. Kanonska stanja Prijave: U pripremi / Podnesena. |
| 1.0.4 / KN-PATCH-BM-004 | 2026-08-29 | Ciljano usklađenje redoslijeda Predloga i zvanične Odluke sa usvojenim `KN-FS-003` Poglavljem 15: zvanična Odluka nastaje fizičkim potpisom sekretara prije zaključivanja Konkursa; dostava zvanične Odluke samo podržanim Podnositeljkama, van Platforme. |
| 1.0.5 / KN-PATCH-BM-005 | 2026-09-01 | Vrijeme dodjele Komisije: objava može uslijediti bez dodijeljene Komisije; potpuna i valjana Komisija mora biti dodijeljena najkasnije prije isteka roka za Prijave; istek bez nje ne produžava rok i blokira pristup/postupak do dopune; obična zamjena cijele Komisije dozvoljena do isteka roka, ne samo do objave. Zamjena pojedinačnog člana i OPEN pitanje završenih ocjena ostaju. |
| 1.0.6 / KN-PATCH-BM-006 | 2026-09-01 | Elektronski primjerak zvanične Odluke na Platformi: povlačenje objave, ponovna objava, trajno uklanjanje, novi primjerak nakon uklanjanja; javno samo trenutno važeća objava. Nije donošenje Odluke i ne mijenja rezultate. Ostali kanali objave ostaju van Platforme. |
| 1.0.7 / KN-PATCH-BM-007 | 2026-09-03 | Usvojena mogućnost trajnog brisanja učitanog elektronskog primjerka zvanične Odluke prije prve objave: fizičko nepovratno uklanjanje PDF-a uz odgovarajući interni audit trag; to nije povlačenje javne objave jer objava nije nastala. Postojeća norma za trajno uklanjanje prethodno objavljenog primjerka ostaje. Nije donošenje Odluke i ne mijenja rezultate, bodove, rang-listu ni iznose. **Nije** runtime produkcijski prihvaćeno. |
| 1.0.8 / KN-PATCH-BM-011 | 2026-09-03 | Usvojeni poslovni model tri eliminatorna kriterijuma na Obrascu 3: zasebne stavke redoslijedom 1 → 2 → 3; utvrđuje i potvrđuje ih predsjednik Komisije; Da / Ne*; podrazumijevano Da; prolaz Da/Da/Da; odbijanje tek pri potvrdi Obrasca 3; postojeća Napomena obavezna pri najmanje jednom Ne*; Prigovor se odnosi na sva tri kriterijuma; individualno bodovanje tek nakon potvrđenog Da/Da/Da. **Nije** runtime produkcijski prihvaćeno. |
| 1.0.9 / KN-PATCH-BM-012 | 2026-09-03 | Zatvorena ranija normativna praznina §12.7: zamjena člana Komisije nema retroaktivno dejstvo; završene radnje i završene individualne ocjene prethodnog člana ostaju važeće; zamjenski član nastavlja samo nezavršeni dio postupka. **Nije** runtime produkcijski prihvaćeno. |
| 1.0.10 | 2026-09-07 | Controlled corrective. Poglavlje 7 dopunjeno V1 raslojavanjem: kanonski identitet; registrovanost biznisa; postojeći ili planirani oblik poslovanja / Obrazac 1; faza biznisa. Neregistrovano fizičko lice bira planirani Preduzetnik (1a) ili DOO (1b) i pripada samo fazi Započinjanje. Postojeća Preduzetnica i postojeće DOO biraju Započinjanje ili Razvoj prema jednogodišnjem kriterijumu kao deklaraciju; Komisija provjerava. Obrazac 2 koristi istu činjenicu registrovanosti. §4.1 KEEP uz pokazivač na §7.2. **Nije** runtime produkcijski prihvaćeno. |
| 1.0.11 | 2026-09-07 | Controlled corrective. §7.2: kanonski identitet i konkursni oblik prijave nijesu ista stvar. Neregistrovano fizičko lice ima podrazumijevani tok fizičko lice / Obrazac 1a; alternativa je planiram osnivanje DOO / Obrazac 1b, uz encoding `doo` + registrovanost NE, bez promjene kanonskog identiteta. `fizicko_lice` je živi V1 oblik prijave, nije samo istorijska vrijednost. Neregistrovani tokovi imaju samo Započinjanje. Postojeća Preduzetnica i postojeće DOO imaju obje faze. Istorijski završeni snimci se ne konvertuju. **Nije** runtime produkcijski prihvaćeno. |
| 1.0.12 | 2026-09-07 | Controlled corrective. §7.2: neregistrovano fizičko lice bira planiranu registraciju kao Preduzetnik (Obrazac 1a) ili planirano osnivanje privrednog društva OD / KD / AD / DOO (Obrazac 1b). Izbor je jednokratan i zaključan za Prijavu. Kanonski registrovani OD / KD / AD / DOO koriste Obrazac 1b. `ostalo` nije novi V1 korisnički tip. **PO USVOJENO.** **Nije** runtime produkcijski prihvaćeno. |
| 1.0.13 | 2026-09-08 | Controlled corrective. §9.2: odluka Komisije o Prigovoru zahtijeva obavezno obrazloženje; Prihvaćen ne znači automatski da su svi eliminatorni razlozi otklonjeni; za svaki originalni Ne Predsjednik evidentira Otklonjen / Ostaje bez izmjene Obrasca 3; scoring se otvara samo ako nijedan razlog ne ostaje; Podnositeljka prima email obavještenje o donesenoj odluci, a autoritativni zapis ostaje na Platformi. |
| 1.0.14 | 2026-09-09 | Controlled corrective. **PO-IB-01…05 PO USVOJENO.** Nema nacrta individualnog bodovanja; unos je jednokratna konačna ocjena uz eksplicitnu potvrdu i trajnu nepromjenjivost. Bodovanje se vodi po pet kanonskih mjesta Komisije; zamjena ne stvara šesti glas. Prosjek kriterijuma uvijek / 5. Tajnost i prag od 30 bodova tek po završetku cjelokupnog ciklusa, ne pri 5/5 jedne Prijave. |
| 1.0.15 | 2026-09-09 | Controlled corrective. **PO USVOJENO:** dodatni bodovi smiju se unositi i mijenjati samo dok je cjelokupan ciklus individualnog bodovanja još otvoren. U trenutku kada svih pet kanonskih mjesta završi bodovanje svih prijava u ciklusu, dodatni bodovi se trajno zaključavaju **prije** otključavanja zbirnih rezultata i rang-liste. Nema naknadne izmjene ni postupka ponovnog otvaranja. |
| 1.0.16 | 2026-09-11 | Controlled corrective. **PO USVOJENO:** §13.6 prioritet finansiranja kod jednakih bodova — prednost otpočinjanja prije odluke Komisije i u mješovitim grupama; prioritet se razrješava samo u obimu potrebnom za raspodjelu; odluka Komisije većinom najmanje 3/5 uz obrazloženje; bodovi i dijeljene rang-pozicije se ne mijenjaju. Detalj toka i gate-ova: `KN-FS-003`. **Nije** runtime produkcijski prihvaćeno. |
| 1.0.17 | 2026-09-12 | Dokumentacioni closeout: V1 platformski funkcionalni tok za podršku ženskom preduzetništvu je implementiran i funkcionalno zatvoren. Status dokumenta ostaje `USVOJEN`. Bez novih poslovnih zahtjeva. OUT_OF_V1 / van Platforme granice nepromijenjene. Napomena da dokument nije runtime izvršni izvor ostaje. |
| 1.0.18 | 2026-09-17 | ŽP V1 documentation corrective nakon runtime Patch 1–6: terminologija podnositeljke / osnivačice / izvršne direktorice; Obrazac 2 napomena o registraciji prije ugovora i Q4; eliminatorni kriterijum 3 → član 11; K7/K8/K10; precizan +2 bonus; granica Obrazac 4/4a van elektronskog Konkursi V1. Status ostaje `USVOJEN`. Kod nije mijenjan. |
| 1.0.19 | 2026-09-17 | Patch 9 terminologija: company eligibility / document labels vraćeni na doslovnu formulaciju čl. 3 („osnivačica ili jedna od osnivačica i izvršna direktorica“ / odgovarajući padež). Bez uvođenja same-person enforcementa (`founder_name` / `director_name` ostaju odvojena). Status ostaje `USVOJEN`. |
| 1.0.20 | 2026-09-18 | Documentation reconciliation §13.6: poslovno pravilo prioriteta finansiranja kod jednakih bodova ostaje **PO USVOJENO**. Eksplicitno: runtime implementacija **ne postoji**; runtime testovi **ne postoje** (TEST GAP); produkcijski runtime acceptance **nije** izvršen. V1 platformski closeout (v1.0.17) **ne** tumači se kao runtime acceptance §13.6. Status dokumenta ostaje `USVOJEN`. Kod nije mijenjan. |
| 1.0.21 | 2026-09-18 | §13.6 runtime closeout (dokumentacija): runtime implementacija evidentirana commitom `35a0da8` (`feat(competitions): enforce equal-score allocation rules`) — IMPLEMENTED IN CODE; TESTED LOCALLY (`ZpEqualScoreAllocationGateTest` i regresija); PUSHED TO `origin/main`. Produkcijski runtime acceptance **nije** još izvršen/potvrđen. Poslovno pravilo §13.6 KEEP. Status dokumenta ostaje `USVOJEN`. |
| 1.0.22 | 2026-09-18 | V1 COMPLETE / PRODUCTION ACCEPTED: nakon uspješnog produkcionog deploya i production acceptance potvrđenih 2026-09-18, te finalnog closeout audita (0 blockera), tok „Podrška ženskom preduzetništvu“ V1 formalno zatvoren. Poslovna pravila KEEP. Status dokumenta ostaje `USVOJEN`. |
| 1.0.23 | 2026-10-29 | KN-PATCH-BM-027 — Buduća odluka Komisije zaključava se prvim uspješnim čuvanjem. Odluka sačuvana prije toga ostaje bez vremena zaključavanja i može se ispraviti. Prije upisa iznos mora ostaviti zakonit završetak: budžet, postojeći limit od 20% kada je potvrđen zeleni ili inovativni bonus, traženi iznos i prednost otpočinjanja. Limiti 10% i 5% se ne uvode u ovaj upis. Istovremeni upisi dijele jednu transakciju. |
| 1.0.24 | 2026-11-08 | ŽP-PM-RANK-01. Jednak broj bodova i dalje dijeli rang-poziciju, a naredna pozicija preskače zauzeta mjesta. Unutar te grupe otpočinjanje se prikazuje ispred razvoja. Taj redoslijed ne mijenja bodove ni rang i nije prednost pri dodjeli sredstava. Komisija i dalje ručno bira Podržava ili Odbija i ručno unosi iznos. Aplikacija ne određuje koje prijave moraju biti podržane. |
| 1.0.25 | 2026-11-08 | ŽP-REZ-01. Rezime Obrasca 2 obavezan je za status „Popunjen“ i za konačno podnošenje prijave. Tekst od samih razmaka smatra se praznim. Nacrt se može sačuvati bez Rezimea. Obaveznost Rezimea ne čini ostale djelove Obrasca 2 obaveznim za predaju. PM i MMSP nijesu dirani. |
| 1.0.26 | 2026-11-09 | ŽP-KOM-11. Međusobni uvid u tuđe ocjene, napomene i zajednički zbir, kao i preliminarna rang-lista, čekaju završen prigovorni postupak i zaključane ocjene svih pet kanonskih mjesta za prijave koje tada imaju pravo na pozitivno bodovanje. Završetak trenutno podobnih prijava nije dovoljan dok postoji otvoren rok ili neriješen prigovor. Sopstvene ocjene ostaju dostupne. Ocjenjivanje ostalih podobnih prijava se ne zaustavlja. PM i MMSP nijesu dirani. |
| 1.0.27 | 2026-11-09 | ŽP-RANK-01. Pravila Poglavlja 12.3 i 13.1 nijesu mijenjana. Lista i dalje nastaje tek kada je ocjenjivanje završeno i prigovorni postupak završen, ne samim otvaranjem stranice. Ako je taj završetak već nastupio, a upis preskočen, naredni zahtjev samo bilježi već dospjeli rezultat. KN-FS-003 v1.0.24 opisuje taj upis. PM i MMSP nijesu dirani. |
| 1.0.28 | 2026-12-04 | DK-IDENTITY-INSTITUTIONS-01-R1. Privatna ustanova podnosi prijavu kroz postojeću kategoriju `ostalo` i Obrazac 1b. Kanonski pravni oblik ostaje PU. Bodovanje, rangiranje, prigovor, dodjela i odluke Komisije se ne mijenjaju. |

Napomena:

Ovo poglavlje služi isključivo za evidenciju razvoja dokumenta.

Kod svake naredne verzije dodaje se novi red u tabeli.

Ne mijenjaju se postojeći redovi.

Dokument ima status `USVOJEN`. Nakon formalnog usvajanja, kontrolisane izmjene označavaju se prema `KN-PATCH-BM-{NNN}` i evidentiraju se u `KN-RG-001` tek pri prvoj stvarnoj upotrebi.

Formalna otvorena pravna pitanja OPEN LEGAL ISSUE #1 i OPEN LEGAL ISSUE #2 zatvorena su poslovnom odlukom u verziji 1.0.1 / `KN-PATCH-BM-001`. Kanonska pravila su u Poglavlju 13.

**V1 platformski closeout (v1.0.17):** V1 platformski funkcionalni tok za podršku ženskom preduzetništvu je implementiran i funkcionalno zatvoren. Status ovog poslovnog dokumenta ostaje `USVOJEN`. Ovaj closeout **ne** uvodi nove poslovne zahtjeve. Aktivnosti već definisane kao van V1 / van Platforme ostaju van V1. Dokument ostaje SSOT poslovnih pravila; napomena da dokumentacija nije runtime izvršni izvor ostaje na snazi. Ovaj closeout **ne** znači da je §13.6 (prioritet finansiranja kod jednakih bodova) runtime implementiran niti produkcijski prihvaćen.

**ŽP V1 documentation corrective (v1.0.18):** Usklađivanje ACTIVE poslovnog teksta sa finalnim ŽP V1 modelom i runtime-om nakon Patch 1–6. Status dokumenta ostaje `USVOJEN`. Kod nije mijenjan ovim dokumentacionim korakom.

**Patch 9 Article 3 wording (v1.0.19):** Terminologija company eligibility / document labels vraćena na doslovnu formulaciju čl. 3, bez uvođenja same-person enforcementa. Status dokumenta ostaje `USVOJEN`.

**§13.6 documentation reconciliation (v1.0.20):** §13.6 ostaje **PO USVOJENO**. Runtime implementacija **ne postoji**. Runtime testovi **ne postoje** (TEST GAP). Produkcijski runtime acceptance **nije** izvršen. V1 closeout v1.0.17 **ne** predstavlja runtime acceptance ovog pravila. Detalj toka: `KN-FS-003` §14.9. Status dokumenta ostaje `USVOJEN`. Kod nije mijenjan.

**§13.6 runtime closeout (v1.0.21):** §13.6 ostaje **PO USVOJENO**. Runtime implementacija je u kodu (commit `35a0da8` — IMPLEMENTED IN CODE; TESTED LOCALLY; PUSHED TO `origin/main`). Produkcijski runtime acceptance **nije** još izvršen/potvrđen. V1 closeout v1.0.17 i reconciliation v1.0.20 **ne** tumače se kao produkcijski runtime acceptance. Detalj toka: `KN-FS-003` §14.9. Status dokumenta ostaje `USVOJEN`.

**V1 COMPLETE / PRODUCTION ACCEPTED (v1.0.22):** Tok „Podrška ženskom preduzetništvu“ V1 je **COMPLETE / PRODUCTION ACCEPTED** — produkcioni deploy i production acceptance potvrđeni 2026-09-18; finalni closeout audit: 0 blockera. §13.6 ostaje **PO USVOJENO**; runtime u kodu (`35a0da8`). Status dokumenta ostaje `USVOJEN`.

---

## Svrha dokumenta

Dokument je kanonski poslovni profil tipa konkursa **Žensko preduzetništvo**. Definiše poslovna pravila tog tipa koja utiču na ponašanje Platforme. Nije Functional Specification i nije Technical Specification.

---

# Status razvoja Business Modela

| Poglavlje | Status |
|-----------|--------|
| 1. Svrha i granice profila | USVOJENO |
| 2. Normativni osnov | USVOJENO |
| 3. Odnos prema KN-BM-001 | USVOJENO |
| 4. Akteri i odgovornosti | USVOJENO |
| 5. Kreiranje Konkursa | USVOJENO |
| 6. Objavljivanje i rok za Prijave | USVOJENO |
| 7. Podnositeljka i Prijava | USVOJENO |
| 8. Istek roka i pristup Komisije | USVOJENO |
| 9. Prva sjednica / administrativna provjera / Prigovor | USVOJENO |
| 10. Eliminatorni kriterijumi | USVOJENO |
| 11. Druga sjednica i usmeno obrazloženje | USVOJENO |
| 12. Ocjenjivanje | USVOJENO |
| 13. Preliminarna i konačna rang-lista | USVOJENO |
| 14. Predlog Odluke i završetak rada Komisije | USVOJENO |
| 15. Konačna Odluka, objava i granica V1 | USVOJENO |

Usvojeno pravilo o zamjeni člana Komisije bez retroaktivnog dejstva dokumentovano je u Poglavlju 12.7.

---

# Pravila upravljanja dokumentom

1. KN-BM-003 je izvor istine za poslovna pravila tipa konkursa Žensko preduzetništvo.
2. Zajednička apstraktna pravila ostaju u `KN-BM-001`.
3. Primarni normativni izvor je Odluka 027/26. Starija Odluka 011/24 i nacrt iz javne rasprave nijesu autoritet ovog profila.
4. Otvoreno pravno pitanje se ne zatvara pretpostavkom (`BM-KN-009`).
5. Postojeća implementacija nije izvor poslovnog pravila.
6. Cursor ima ulogu urednika verzionisanog dokumenta i ne smije samostalno rješavati OPEN pravna pitanja.

---

## Sadržaj

1. Svrha i granice profila
2. Normativni osnov
3. Odnos prema KN-BM-001
4. Akteri i odgovornosti
5. Kreiranje Konkursa
6. Objavljivanje i rok za Prijave
7. Podnositeljka i Prijava
8. Istek roka i pristup Komisije
9. Prva sjednica / administrativna provjera / Prigovor
10. Eliminatorni kriterijumi
11. Druga sjednica i usmeno obrazloženje
12. Ocjenjivanje
13. Preliminarna i konačna rang-lista
14. Predlog Odluke i završetak rada Komisije
15. Konačna Odluka, objava i granica V1

---

# 1. Svrha i granice profila

Status poglavlja: USVOJENO

Ovaj profil opisuje tip konkursa **Žensko preduzetništvo**: raspodjelu bespovratnih sredstava iz Budžeta Opštine Kotor namijenjenih za podršku ženskom preduzetništvu, putem Javnog konkursa na Platformi digital.kotor.me.

Profil određuje poslovna pravila koja utiču na:

* kreiranje i objavljivanje Konkursa;
* podnošenje, izmjenu i brisanje Prijave;
* rad Komisije;
* ocjenjivanje, rangiranje i predlaganje Odluke;
* zatvaranje i arhiviranje Konkursa;
* objavljivanje konačne Odluke na Platformi.

Profil **ne** određuje:

* konkretan godišnji budžet jedne instance;
* konkretne datume jednog Konkursa, osim pravila računanja rokova;
* tehničku realizaciju;
* da je opisano ponašanje već implementirano.

V1 granica ovog profila na Platformi je objavljivanje konačne Odluke. Van Platforme u V1 ostaju radnje navedene u Poglavlju 15.

---

# 2. Normativni osnov

Status poglavlja: USVOJENO

Primarni i jedini autoritativni normativni izvor ovog profila je:

**Odluka o podršci ženskom preduzetništvu**, „Sl. list CG — opštinski propisi“, br. **027/26** od 22.06.2026. (Skupština Opštine Kotor, V sjednica 17.06.2026.).

Nijesu normativni autoritet za ovaj profil:

* Odluka 011/24;
* nacrt iz javne rasprave;
* postojeći aplikacioni kod;
* `docs/UPUTSTVO_ZENSKO_PREDUZETNISTVO.md` kao zamjena za Odluku.

Gdje je pravni osnov već potvrđen, profil navodi član Odluke 027/26. Gdje Odluka ne daje jednoznačan odgovor, pitanje se evidentira kao OPEN i ne zatvara se tumačenjem.

---

# 3. Odnos prema KN-BM-001

Status poglavlja: USVOJENO

`KN-BM-001` je zajednički apstraktni poslovni model modula Konkursi.

Ovaj profil:

* pripada tačno jednom tipu konkursa — Žensko preduzetništvo;
* koristi zajedničke aktere, sposobnosti i pojmove iz `KN-BM-001`;
* određuje koje opcione sposobnosti koristi (`BM-KN-004`, `BM-KN-005`): prijavu, ocjenjivanje, rangiranje, predlog Odluke, konačnu Odluku i arhiviranje.

Ovaj profil **ne** uvodi Sekretarijat za razvoj preduzetništva, komunalne poslove i saobraćaj kao petog zajedničkog KN aktera. Njegove pravne nadležnosti opisane su u ovom profilu (`KN-BM-001` §17.3).

Zajednička nespojivost `BM-KN-014` ostaje na snazi: Administrator Konkursa ne može biti član Komisije.

---

# 4. Akteri i odgovornosti

Status poglavlja: USVOJENO

Zajednički model od četiri apstraktna aktera ostaje:

1. Podnosilac — u ovom profilu: **Podnositeljka**;
2. Administrator Konkursa;
3. Komisija;
4. Administrator platforme.

## 4.1. Podnositeljka

Podnositeljka je žensko lice koje učestvuje na Konkursu podnošenjem Prijave, u skladu sa čl. 3 i čl. 4 Odluke 027/26:

* preduzetnica sa prebivalištem na teritoriji opštine Kotor; ili
* fizičko lice koje tek planira registraciju djelatnosti, pod uslovima Odluke; ili
* osnivačica ili jedna od osnivačica i izvršna direktorica privrednog društva čije sjedište je na teritoriji opštine Kotor.

Ove tri kategorije prava učešća **ne** izjednačavaju se sa kanonskim identitetom naloga, sa činjenicom da registrovan biznis već postoji, niti sa fazom biznisa. Razrada: §7.2.

Podnositeljka na Platformi:

* **U pripremi**, samo dok rok traje: uređuje, briše i podnosi sopstvenu Prijavu;
* **Podnesena**: sadržaj je zaključan; ne uređuje se, ne briše se i ne povlači se;
* ima pristup samo sopstvenim Prijavama; javna rang-lista, konačna Odluka i drugi javno objavljeni rezultati Konkursa zaseban su javni sadržaj, a nijesu kompletna Prijava.

## 4.2. Administrator Konkursa

Administrator Konkursa upravlja konkursnim administrativnim radnjama u okviru svojih ovlašćenja, uključujući kreiranje i objavljivanje Konkursa i unos zavodnog broja sa pisarnice.

Administrator Konkursa **ne može** biti član Komisije (`BM-KN-014`).

Administrator Konkursa **nema** ovlašćenje da:

* ocjenjuje biznis planove;
* utvrđuje rang-listu;
* generiše ili predlaže predlog Odluke u ime Komisije;
* donosi konačnu Odluku.

## 4.3. Komisija

Komisija je kolektivni poslovni akter. Sastav je prema čl. 6 Odluke 027/26:

* pet članova, od kojih je jedan predsjednik Komisije;
* 3 člana — predstavnici Opštine Kotor (1 član — predsjednik Komisije; 2 člana iz redova zaposlenih u Sekretarijatu za razvoj preduzetništva, komunalne poslove i saobraćaj, od kojih je jedan sekretar Komisije);
* 1 član — predstavnica Udruženja preduzetnica Crne Gore ili strukovnih udruženja, ili biznisa, ili akademske zajednice;
* 1 član — predstavnica Ženske političke mreže.

Komisiju imenuje sekretar Sekretarijata za razvoj preduzetništva, komunalne poslove i saobraćaj Rješenjem. Mandat Komisije je godinu dana (čl. 6).

Komisija je nadležna za raspisivanje Konkursa, pregled i ocjenu validnosti dokumentacije, sprovođenje usmenog obrazloženja, ocjenjivanje, formiranje konačne rang-liste i pripremu predloga Odluke (čl. 6).

Kvorum za rad je prisustvo većine od ukupnog broja članova. Prilikom sprovođenja intervjua i donošenja punovažnih odluka obavezno je prisustvo svih članova Komisije (čl. 6).

Predsjednik Komisije ima istu težinu kao ostali članovi pri individualnom ocjenjivanju. Pored toga, na Platformi u ime Komisije evidentira:

* rezultat tri eliminatorna kriterijuma na Obrascu 3 (Poglavlje 10);
* dodatne bodove;
* zaključke, iznose i obrazloženja sa treće sjednice;
* tehničku radnju generisanja Predloga Odluke na Platformi;
* zaključivanje Konkursa nakon što je nadležni sekretar prihvatio Predlog i fizičkim potpisom donio zvaničnu Odluku, odnosno nakon što je Komisija o tome obaviještena.

Predsjednik **nije** samostalni donosilac predloga niti konačne Odluke.

## 4.4. Administrator platforme

Administrator platforme ostaje platformski akter prema `KN-BM-001`. Samim postojanjem te uloge ne postaje Administrator Konkursa niti član Komisije.

## 4.5. Sekretarijat za razvoj preduzetništva, komunalne poslove i saobraćaj

Sekretarijat za razvoj preduzetništva, komunalne poslove i saobraćaj **nije** novi zajednički KN akter.

U ovom profilu:

* sekretar Sekretarijata za razvoj preduzetništva, komunalne poslove i saobraćaj imenuje Komisiju i, prema čl. 6 i čl. 10, zamjenskog odnosno novog člana;
* Komisija Predlog Odluke dostavlja Sekretarijatu za razvoj preduzetništva, komunalne poslove i saobraćaj;
* sekretar razmatra Predlog i, ako ga prihvata, fizičkim potpisom donosi zvaničnu Odluku;
* Sekretarijat za razvoj preduzetništva, komunalne poslove i saobraćaj ostaje nadležan za donošenje konačne Odluke i za njeno propisano objavljivanje (čl. 22–24);
* digitalni servis Opštine Kotor (digital.kotor.me) jedan je od propisanih kanala objave **već donesene** zvanične Odluke;
* pojedinačna Rješenja, ugovori i praćenje realizacije pripadaju Sekretarijatu za razvoj preduzetništva, komunalne poslove i saobraćaj i u V1 ostaju van Platforme, osim gdje ovaj profil izričito drugačije odredi.

Puni naziv se koristi svuda u ovom dokumentu. Ne uvodi se ad hoc skraćenica.

## 4.6. Izjave Komisije

Članovi Komisije potpisuju Izjavu o tajnosti podataka i Izjavu o sprečavanju sukoba interesa (čl. 6).

Te izjave se **fizički potpisuju van Platforme**. Profil ne uvodi elektronsko potpisivanje tih izjava.

Na Platformi se, ako se uopšte vodi, evidentira samo činjenica da su izjave potpisane. Sadržaj izjava ostaje van Platforme.

---

# 5. Kreiranje Konkursa

Status poglavlja: USVOJENO

Administrator Konkursa kreira Konkurs na Platformi.

Obavezni poslovni sadržaj forme/profila Konkursa:

* naziv Konkursa;
* opis;
* tip Konkursa = Žensko preduzetništvo;
* godina;
* broj Konkursa;
* ukupan budžet;
* datum početka;
* Komisija;
* informacije o roku.

Komisija je obavezni poslovni sadržaj **profila** ovog Konkursa. To **ne** znači da Komisija mora biti dodijeljena prije objave. Vrijeme dodjele i valjanosti: Poglavlje 6.2. Potpunost i valjanost sastava: Poglavlje 4.3.

**Broj Konkursa nije automatski redni broj.** Predstavlja zavodni broj koji Administrator Konkursa dobija sa pisarnice i ručno unosi na Platformi.

Prvi Konkurs se raspisuje u drugom kvartalu tekuće godine (čl. 4).

Konkurs mora sadržati podatke propisane čl. 4 Odluke 027/26, uključujući:

* ukupan iznos sredstava koja se raspodjeljuju;
* najviši iznos sredstava koji se može dodijeliti za finansiranje svake pojedinačne biznis ideje;
* uslove za podnošenje Prijave;
* podatke o dokumentaciji;
* kriterijume za ocjenjivanje;
* rok i način podnošenja Prijave i prateće dokumentacije;
* informacije o informativnim sastancima tokom trajanja Konkursa;
* druge podatke od značaja za sprovođenje Konkursa.

Ukupan iznos sredstava koja se raspodjeljuju definiše se Javnim konkursom (čl. 3).

Drugi Konkurs **nije** automatski. Komisija **može raspisati** drugi Javni konkurs. Ako Komisija odluči da ga raspiše, drugi Konkurs mora biti raspisan najkasnije do isteka trećeg kvartala tekuće godine. Kanonsko pravilo: Poglavlje 13.8.

---

# 6. Objavljivanje i rok za Prijave

Status poglavlja: USVOJENO

Konkurs se objavljuje u jednom dnevnom listu, na vebsajtu Opštine Kotor, na digitalnom servisu Opštine Kotor, putem lokalnog javnog emitera i na oglasnoj tabli Opštine (čl. 5).

Konkurs za raspodjelu sredstava je otvoren **20 dana** od dana njegovog objavljivanja (čl. 5 i čl. 13).

Objavljivanjem na Platformi počinje rok za prijavljivanje.

## 6.1. Računanje roka

Rok se računa u kalendarskim danima. Krajnji dan traje do kraja tog kalendarskog dana (23:59:59). Rok **nije** 20 × 24 sata od časa objave.

Primjer:

Ako je Konkurs objavljen 01.01.2027. u 09:00 i rok je 20 dana, krajnji rok je **21.01.2027. u 23:59:59**.

## 6.2. Komisija, objava i rok

Odsustvo dodijeljene Komisije **nije** smetnja objavi. Konkurs ovog profila **može** biti objavljen bez dodijeljene Komisije.

Rok za podnošenje Prijava **ne** odgađa se zbog odsustva Komisije.

Ako ovaj profil predviđa Komisiju, potpuna i valjana Komisija mora biti dodijeljena Konkursu **najkasnije prije isteka** roka za podnošenje Prijava. Potpunost i valjanost određuju se prema Poglavlju 4.3. Ne uvode se drugačiji broj članova, pozicije, sastav ni uslovi podobnosti.

Do isteka tog roka Administrator Konkursa može:

* dodijeliti Komisiju već objavljenom Konkursu;
* zamijeniti cijelu dodijeljenu Komisiju **drugom potpunom i valjanom** Komisijom.

Nakon isteka roka obična zamjena cijele dodijeljene Komisije **nije** dozvoljena.

Ako Komisija u trenutku isteka roka nedostaje ili nije potpuna i valjana, Administrator Konkursa je dodjeljuje ili dopunjuje. Ta radnja **nije** obična zamjena cijele već dodijeljene Komisije.

Zamjena pojedinačnog člana Komisije (zamjenski odnosno novi član) **nije** zamjena cijele Komisije. Imenovanje ostaje prema Poglavlju 4.5. Dejstvo zamjene na završene radnje i individualne ocjene: Poglavlje 12.7.

Ne uvodi se novo poslovno stanje Konkursa zbog odsustva Komisije.

---

# 7. Podnositeljka i Prijava

Status poglavlja: USVOJENO

Prijava i prateća dokumentacija podnose se Komisiji **elektronski** preko digitalnog servisa Opštine Kotor — digital.kotor.me (čl. 13).

Jedno fizičko lice / preduzetnica / društvo može konkurisati sa **jednim biznis planom** po Javnom konkursu (čl. 18).

Osnovna poslovna stanja Prijave:

**U pripremi** — samo dok rok za prijavu traje:

* uređivanje: DA;
* brisanje: DA;
* podnošenje: DA.

**Podnesena** nastaje eksplicitnim podnošenjem. Nakon podnošenja sadržaj je zaključan.

* uređivanje: NE;
* brisanje: NE;
* povlačenje: NE;
* ponovno podnošenje: NE.

Istek roka **nije** dodatno stanje Prijave. Nakon isteka roka nema uređivanja, podnošenja ni brisanja.

## 7.1. Privatnost Prijava

Podnositeljka nema pravo pristupa kompletnoj Prijavi druge Podnositeljke.

Ovo ograničenje važi tokom aktivnog Konkursa, evaluacionog toka, nakon zaključenja i nakon arhiviranja.

Zaključenje ili arhiviranje Konkursa samo po sebi ne otvara pristup tuđim Prijavama.

Javna rang-lista, konačna Odluka i drugi javno objavljeni rezultati Konkursa nijesu isto što i kompletna Prijava.

Objavljivanje javnog rezultata ne daje pravo pristupa:

* obrascu Prijave;
* biznis planu;
* priloženoj dokumentaciji;
* drugim nejavnim djelovima Prijave i prateće dokumentacije druge Podnositeljke.

## 7.2. Identitet, registrovanost biznisa, oblik i faza

U toku Prijave razlikuju se četiri poslovne činjenice. Nijesu sinonimi. Ne izvode se jedna iz druge, osim gdje je to ovdje izričito određeno.

**1. Kanonski identitet.** Odgovara na pitanje ko je korisnik danas. Dolazi sa Platforme. KN ga koristi kao ulazni podatak. KN ga **ne** redefiniše, **ne** mijenja i **ne** zamjenjuje planiranim oblikom poslovanja.

Relevantni slučajevi za ovaj profil:

* fizičko lice koje nije Preduzetnik;
* fizičko lice / Preduzetnik;
* pravno lice, uključujući DOO.

**2. Registrovanost biznisa.** Odgovara na pitanje: da li imate registrovan biznis? Vrijednosti su **DA** i **NE**. To **nije** kanonski identitet. To **nije** oblik Obrasca 1. To **nije** faza biznisa.

Oblik prijave **ne** dokazuje da registrovan biznis postoji. Postojanje registrovanog biznisa **ne** izvodi se iz toga koji se Obrazac 1 koristi.

**3. Postojeći ili planirani oblik poslovanja.** Odgovara na pitanje koji tok Obrasca 1 primjenjuje konkretna Prijava. To **nije** kanonski identitet.

Za ovaj profil:

* fizičko lice bez registrovane djelatnosti koje planira registraciju kao Preduzetnik → **Obrazac 1a**;
* fizičko lice bez registrovane djelatnosti koje planira osnivanje privrednog društva (OD / KD / AD / DOO) → **Obrazac 1b**;
* postojeća Preduzetnica → **Obrazac 1a**;
* postojeće privredno društvo OD / KD / AD / DOO → **Obrazac 1b**.

Izbor tipa prijave i planiranog pravnog oblika je **jednokratan** i **zaključan** za tu Prijavu. `ostalo` **nije** novi V1 korisnički tip.

**4. Faza biznisa.** Vrijednosti su **Započinjanje** i **Razvoj**.

### Neregistrovano fizičko lice

Fizičko lice koje nema registrovan biznis **može** učestvovati.

Kanonski identitet ostaje fizičko lice koje nije Preduzetnik.

Za tu Prijavu:

* registrovan biznis = **NE**;
* faza = **Započinjanje**.

Takvoj Podnositeljki se **ne** nudi Razvoj.

**Podrazumijevani tok:**

* oblik prijave = planiram registraciju kao Preduzetnik;
* runtime `applicant_type` = `fizicko_lice`;
* Obrazac **1a**.

`fizicko_lice` je živi V1 oblik prijave. **Nije** samo istorijska vrijednost.

**Alternativni tok:** Podnositeljka može izabrati da **planira osnivanje privrednog društva** i mora izabrati konkretan oblik **OD / KD / AD / DOO**:

* oblik prijave = planirano osnivanje privrednog društva;
* `is_registered` = NE;
* Obrazac **1b**.

Taj izbor **nije** promjena kanonskog identiteta. Određuje samo tok Prijave i odgovarajući Obrazac 1. Izbor je zaključan za tu Prijavu.

Registraciona polja i registraciona dokumentacija ostaju uslovni. Ne zahtijevaju se dok biznis nije registrovan, u skladu sa konkursnom dokumentacijom.

Istorijski završeni snimci (`approved` / `rejected`) ostaju čitljivi. **Ne** konvertuju se. **Ne** propisuje se data remediation.

### Postojeća Preduzetnica

Ako kanonski identitet predstavlja postojeću Preduzetnicu:

* registrovan biznis = **DA**;
* oblik = Preduzetnik;
* Obrazac = 1a.

Podnositeljka bira fazu **Započinjanje** ili **Razvoj** prema kriterijumu Konkursa:

* biznis nije stariji od jedne godine u trenutku raspisivanja Konkursa → Započinjanje;
* biznis je stariji od jedne godine u trenutku raspisivanja Konkursa → Razvoj.

### Postojeće privredno društvo (OD / KD / AD / DOO)

Ako kanonski identitet predstavlja postojeće privredno društvo OD / KD / AD / DOO:

* registrovan biznis = **DA**;
* oblik = konkretni kanonski pravni oblik;
* Obrazac = 1b.

Podnositeljka bira fazu **Započinjanje** ili **Razvoj** prema istom jednogodišnjem kriterijumu. Tip i oblik su zaključani.

### Deklaracija faze i granica V1

Fazu deklarira Podnositeljka. Komisija u postupku provjerava ispunjenost jednogodišnjeg kriterijuma.

Platforma V1:

* **ne** uvodi datum registracije radi automatskog određivanja faze;
* **ne** računa automatski starost biznisa;
* **ne** određuje fazu automatski na osnovu CRPS evidencije.

### Obrazac 2

Obrazac 2 je elektronski biznis plan Prijave. Zadržava šest poslovnih cjelina (osnovni podaci, marketing, poslovanje/operacije, finansije, ljudi, rizici).

Obrazac 2 sadrži pitanje: da li imate registrovan biznis?

To je **ista** poslovna činjenica kao registrovanost utvrđena u toku Prijave. Ne postoji drugi, nezavisni odgovor kojim bi se te dvije činjenice mogle razići.

Ako je odgovor **NE**, podaci o registrovanoj djelatnosti nijesu obavezni. Neregistrovana podnositeljka prijave bira planirani oblik obavljanja djelatnosti (preduzetnica ili privredno društvo) u skladu sa tokom Prijave.

**Napomena za neregistrovanu podnositeljku:** Ukoliko podnositeljka prijave u trenutku podnošenja prijave nema registrovanu djelatnost, a sredstva joj budu odobrena, dužna je da prije zaključenja ugovora o dodjeli sredstava izvrši registraciju preduzetnice, odnosno osnuje i registruje privredno društvo, u skladu sa oblikom obavljanja djelatnosti navedenim u prijavi, i dostavi dokaz o registraciji kod nadležnog organa, dokaz o poreskoj registraciji i dokaz o otvorenom poslovnom računu.

**Q4 — trgovački / naziv subjekta:** „Ime i prezime preduzetnice i trgovački naziv za oblik registracije ‘Preduzetnik’, odnosno naziv privrednog društva:“

**Rezime** je obavezan za kompletnost Obrasca 2 i za konačno podnošenje prijave. Tekst koji sadrži samo razmake smatra se praznim. Nacrt se smije sačuvati bez Rezimea. Obrazac 2 bez Rezimea nema status „Popunjen“. Potvrda nedostajućih priloga ne zamjenjuje Rezime. Ostali djelovi Obrasca 2 time ne postaju obavezni za konačno podnošenje.

Ako je odgovor **DA**, primjenjuju se odgovarajući podaci i dokumentacija za registrovani biznis.

Elektronski Obrazac 2 **ne** zahtijeva polje Potpis niti papirni footer kao platformsku funkcionalnost.

---

# 8. Istek roka i pristup Komisije

Status poglavlja: USVOJENO

Nijedan član Komisije, uključujući predsjednika Komisije, ne može pristupiti podnesenim Prijavama **prije isteka roka** za prijavljivanje.

Zabrana obuhvata:

* sadržaj Prijave;
* biznis plan;
* priloženu dokumentaciju.

Pristup Komisiji počinje tek nakon isteka roka.

Ako rok istekne, a Konkurs **nema** potpunu i valjanu dodijeljenu Komisiju:

* rok za Prijave ističe redovno;
* nove Prijave se više ne primaju;
* rok se **ne** produžava niti mijenja automatski;
* pristup Komisije Prijavama ostaje blokiran;
* administrativna provjera / prva sjednica ne mogu početi;
* dalji konkursni postupak ostaje blokiran.

Administrator Konkursa mora dodijeliti odnosno dopuniti potpunu i valjanu Komisiju. Tek nakon toga postupak može nastaviti, uz ostale već usvojene uslove ovog profila.

Ne uvodi se novo poslovno stanje Konkursa zbog odsustva Komisije.

Ovo pravilo pripada ovoj fazi. Ne ponavlja se u Poglavlju 12.

---

# 9. Prva sjednica / administrativna provjera / Prigovor

Status poglavlja: USVOJENO

Komisija zakazuje prvu sjednicu u roku od najkasnije **7 dana** od isteka roka za prijavu na Konkurs (čl. 17).

Na prvoj sjednici Komisija pregleda elektronski zaprimljene Prijave.

Predsjednik Komisije na Platformi, u ime Komisije, evidentira tri eliminatorna kriterijuma na Obrascu 3. Poslovna semantika, redoslijed, Da / Ne* i trenutak odbijanja pripadaju Poglavlju 10.

## 9.1. Nepotpuna Prijava

Nedostatak formalnih uslova za kandidovanje biznis plana (nepotpuna dokumentacija) je **eliminatorni kriterijum 1**. Evidentira se kao prva stavka Obrasca 3. Ne uvodi se druga elektronska provjera istog razloga.

Ako je nakon potvrde Obrasca 3 utvrđen najmanje jedan eliminatorni razlog, Prijava se odbija po eliminatornoj provjeri i Komisija je **neće dalje razmatrati**, osim ako Prigovor bude prihvaćen i nakon odluke Komisije više ne postoji eliminatorni razlog (Poglavlja 9.2 i 10).

Ovo **nije** isto što i konačna ocjena ispod 30 bodova.

## 9.2. Prigovor

**Pravo na Prigovor odnosi se na sva tri eliminatorna kriterijuma.**

Ako je Prijava odbijena zbog jednog ili više eliminatornih kriterijuma:

* Podnositeljka ima pravo na Prigovor;
* Prigovor se odnosi na odbijanje Prijave;
* u okviru Prigovora mogu se osporavati utvrđeni eliminatorni razlozi;
* Komisija odlučuje o Prigovoru.

Komisija, putem registrovanog mail-a Podnositeljke na digitalnom servisu Opštine Kotor, obavještava Podnositeljku o mogućnosti podnošenja Prigovora Komisiji putem digitalnog servisa u roku od **3 dana** od dana slanja obavještenja (čl. 17).

Koristi se formulacija Odluke: **3 dana**. Ne dodaje se „radna“.

Komisija donosi odluku o prihvatanju ili odbijanju Prigovora u roku od **7 dana** od prijema istoga (čl. 17). Istek tog roka **ne** uvodi automatski platformski ishod.

Odluku u ime Komisije na Platformi evidentira aktivni predsjednik Komisije konkretnog Konkursa. Obrazloženje odluke je **obavezno**.

**Prihvaćen** ne znači automatski da više nema eliminatornih razloga. Za svaki originalni kriterijum koji je na Obrascu 3 bio **Ne\*** predsjednik evidentira da je razlog **Otklonjen** ili da **Ostaje**. Originalni **Da** se ne preispituje na taj način. Obrazac 3 ostaje istorijski zapis prvobitne eliminatorne provjere i **ne** mijenja se odlukom o Prigovoru.

Ako nakon odluke Komisije više ne postoji eliminatorni razlog, Prijava nastavlja konkursni postupak i omogućava se individualno bodovanje.

Ako nakon odluke Komisije i dalje postoji eliminatorni razlog, Prijava ostaje eliminisana i bodovanje se ne omogućava.

Ne uvodi se zaseban Prigovor za svaki kriterijum niti posebne procesne grane za svaku kombinaciju Da / Ne*. Per-criterion ishod **Otklonjen** / **Ostaje** je trag odluke o jednom Prigovoru, ne novi postupak.

Podnositeljka prima **email obavještenje** da je odluka po Prigovoru donesena. Autoritativni zapis odluke, obrazloženje i posljedica za bodovanje ostaju na Platformi. Email nije kanal za podnošenje ni izmjenu Prigovora.

Dok na konkursu postoji otvoren rok za podnošenje prigovora ili podnesen prigovor o kojem Komisija još nije odlučila, članovi ne vide tuđe ocjene, tuđe napomene ni zajednički zbir i preliminarna rang-lista se ne formira. Ocjenjivanje drugih prijava koje su već stekle pravo na pozitivno bodovanje time nije zaustavljeno. Sopstvene sačuvane ocjene i napomene ostaju dostupne.

---

# 10. Eliminatorni kriterijumi

Status poglavlja: USVOJENO

Komisija vrši dodjelu sredstava na osnovu pozitivnih i eliminatornih kriterijuma (čl. 19).

Tri eliminatorna kriterijuma, ovim redoslijedom, tretiraju se kao PO-potvrđeni poslovni ulaz za ovaj profil. Ovaj dokument **ne** tvrdi da je originalni PDF Odluke 027/26 bio u repozitorijumu.

1. Nedostatak formalnih uslova za kandidovanje biznis plana (nepotpuna dokumentacija);
2. Preduzetnica/društvo nije dostavila/lo Izvještaj o realizaciji biznis plana sa Finansijskim izvještajem (Obrasci 4 i 4a) i pratećom dokumentacijom (fakture i izvodi sa banke) koji je u prethodnom periodu finansiran ili djelimično finansiran iz budžeta Opštine;
3. Biznis plan nije vezan za prioritetne oblasti navedene u članu 11 ove Odluke.

Sva tri kriterijuma su dio Obrasca 3. Predstavljaju tri zasebne i eksplicitno vidljive stavke, redoslijedom **1 → 2 → 3**. Utvrđuje ih i potvrđuje **isključivo predsjednik Komisije**. Ostali članovi Komisije vide rezultate, ali ih **ne** mogu mijenjati.

Formulacije stavki Obrasca 3, sa istom poslovnom semantikom (**Da** = nema eliminacije po tom kriterijumu; **Ne\*** = postoji eliminatorni razlog):

1. **Dostavljena su sva potrebna dokumenta?** a. Da b. Ne\*
2. **Dostavljen je Izvještaj o realizaciji biznis plana sa Finansijskim izvještajem (Obrasci 4 i 4a) i pratećom dokumentacijom (fakture i izvodi sa banke) za biznis plan koji je u prethodnom periodu finansiran ili djelimično finansiran iz budžeta Opštine?** a. Da b. Ne\*
3. **Biznis plan je vezan za prioritetne oblasti navedene u članu 11 Odluke?** a. Da b. Ne\*

Za sva tri kriterijuma **Da** je podrazumijevano označeno. Predsjednik mijenja odgovor na **Ne\*** kada utvrdi eliminatorni razlog.

Za prolazak eliminatorne provjere potrebna je kombinacija **Da / Da / Da**. Najmanje jedno **Ne\*** znači da Prijava ne prolazi eliminatornu provjeru.

Predsjednik može završiti provjeru sva tri kriterijuma prije potvrde Obrasca 3. Sam izbor **Ne\*** **nije** trenutak izvršenja odbijanja. Odbijanje se izvršava prilikom potvrde / slanja Obrasca 3, nakon što je predsjednik završio provjeru sva tri kriterijuma. Tako se mogu evidentirati svi postojeći eliminatorni razlozi prije potvrde.

Ne uvode se posebne napomene za svaki eliminatorni kriterijum. Postojeće jedinstveno polje **Ostale napomene / Napomena** ostaje zajedničko polje Obrasca 3.

Ako postoji najmanje jedno **Ne\***, ta Napomena je obavezna prije potvrde odbijanja.

Ako su sva tri odgovora **Da**, Napomena ostaje u svojoj postojećoj ulozi i **ne** pretvara se u posebno eliminatorno polje.

Ako predsjednik potvrđuje Obrazac 3 sa najmanje jednim **Ne\***, prije izvršenja odbijanja mora dobiti eksplicitnu potvrdu da će Prijava biti odbijena zbog jednog ili više eliminatornih kriterijuma. Poslovna semantika poruke:

**Prijava ne ispunjava jedan ili više eliminatornih kriterijuma i biće odbijena. Da li želite da nastavite?**

Tek nakon eksplicitne potvrde predsjednika izvršava se odbijanje. Ako predsjednik odustane, odbijanje se ne izvršava i ostaje na Obrascu 3.

Eliminatorna provjera **prethodi** individualnom bodovanju.

Dok predsjednik nije potvrdio **Da / Da / Da** za sva tri kriterijuma, unos bodova **nije** dozvoljen nijednom članu Komisije.

Nakon potvrđenog **Da / Da / Da** Prijava prolazi eliminatornu provjeru i članovima Komisije postaje dostupno individualno bodovanje.

Ako je potvrđeno najmanje jedno **Ne\***, Prijava se odbija i bodovanje se ne aktivira.

**Pravo na Prigovor odnosi se na sva tri eliminatorna kriterijuma.** Postupovni rokovi i kanal Prigovora ostaju u Poglavlju 9.2. Ako nakon odluke Komisije više ne postoji eliminatorni razlog, Prijava nastavlja postupak i omogućava se individualno bodovanje. Ako i dalje postoji eliminatorni razlog, Prijava ostaje eliminisana i bodovanje se ne omogućava. Odbijen prigovor sam po sebi ne uvodi prijavu u bodovanje. Dok rok te prijave ili neriješen prigovor traje, međusobni uvid i preliminarna rang-lista ostaju zatvoreni iako su ostale podobne prijave već ocijenjene (Poglavlja 12.3 i 13.1).

Nakon potvrđenog odbijanja Obrazac 3 ostaje trajno dostupan u režimu pregleda. Mora biti evidentirano najmanje: rezultat sva tri eliminatorna kriterijuma; postojeća Napomena; činjenica da je Prijava odbijena po eliminatornoj provjeri; datum i vrijeme potvrde; predsjednik Komisije koji je izvršio potvrdu.

Nakon potvrđenog odbijanja eliminatorni odgovori i Napomena su zaključani. Bodovanje ostaje onemogućeno dok važi rezultat eliminatorne provjere, odnosno do eventualnog drugačijeg konačnog ishoda Prigovora.

Osnovno stanje Prijave ostaje **Podnesena**. Ne uvodi se novo osnovno stanje Eliminisana / Odbijena.

Ovaj profil strogo razdvaja:

| | Šta | Gdje |
|--|-----|------|
| A | tri eliminatorna kriterijuma na Obrascu 3 | ovo poglavlje; čl. 19 |
| B | Prigovor na odbijanje Prijave po eliminatornoj provjeri | Poglavlje 9.2; čl. 17 |
| C | konačna ocjena ispod 30 bodova | Poglavlje 13; čl. 21 |

Prag ispod 30 bodova **nije** administrativni eliminatorni kriterijum i **nije** dio ovog poglavlja.

---

# 11. Druga sjednica i usmeno obrazloženje

Status poglavlja: USVOJENO

Drugu sjednicu Komisije i usmeno obrazloženje biznis planova Komisija zakazuje u roku od **15 dana** od održavanja prve sjednice (čl. 17).

Na drugoj sjednici sprovodi se usmeno obrazloženje biznis planova. Relevantno učešće Podnositeljke je usmeno obrazloženje sopstvenog biznis plana.

Nakon sprovedenog usmenog obrazloženja može se ocijeniti kriterijum 10. Nacrt ocjena za ostale pozitivne kriterijume može postojati i prije toga. Individualno ocjenjivanje se **ne** može završiti prije ocjene svih 10 kriterijuma.

Ovo poglavlje **ne** sadrži pravila o tajnosti ocjena niti o nepromjenjivosti. Ta pravila pripadaju Poglavlju 12.

---

# 12. Ocjenjivanje

Status poglavlja: USVOJENO

Obrazac 3 / lista za ocjenjivanje koristi se **od prve sjednice**. Eliminatorna provjera na Obrascu 3 prethodi individualnom bodovanju (Poglavlje 10).

Dok predsjednik nije potvrdio **Da / Da / Da** za sva tri eliminatorna kriterijuma, unos bodova **nije** dozvoljen nijednom članu Komisije.

**Nema nacrta individualnog bodovanja.** Nakon potvrđenog **Da / Da / Da** član Komisije unosi sve ocjene odjednom kao **konačnu** individualnu ocjenu. Član **nije** dužan ocjenjivati prije usmenog obrazloženja.

Kriterijum 10 (usmeno obrazloženje) ocjenjuje se **tek nakon** sprovedenog usmenog obrazloženja biznis plana (čl. 20).

Individualno ocjenjivanje **ne može biti završeno** prije nego što su ocijenjena svih 10 pozitivnih kriterijuma.

Bodovna ovlašćenja vezuju se za **pet kanonskih mjesta Komisije**, a ne za trenutni broj aktivnih članova:

1. predsjednik;
2. prvi redovni član / opština;
3. drugi redovni član / opština;
4. član / udruženje;
5. član / žene mreža.

Svaka Prijava može imati najviše **jednu** konačnu ocjenu po kanonskom mjestu. Zamjenski član koristi mjesto koje zamjenjuje. Zamjena **ne** stvara šesti glas.

Svako od pet kanonskih mjesta ocjenjuje svaki od deset pozitivnih kriterijuma za svaki relevantni biznis plan.

Predsjednik ima **istu težinu** kao ostala kanonska mjesta pri individualnom ocjenjivanju.

## 12.1. Pozitivni kriterijumi

Pozitivni kriterijumi prema čl. 19 Odluke 027/26:

1. Obrazac biznis plana je detaljno popunjen sa svim neophodnim informacijama i jasno su precizirani proizvodi/usluge koje će se ponuditi na tržištu.
2. Jasno su identifikovani potencijalni kupci i njihove karakteristike.
3. Biznis plan će omogućiti samozapošljavanje i/ili zapošljavanje (stalno ili sezonsko) lica sa teritorije opštine Kotor.
4. Prepoznata je i navedena konkurencija kao i slabosti i snage iste.
5. Jasno su navedeni potrebni resursi i identifikovani dobavljači.
6. Biznis ideja je finansijski održiva (jasno su prikazani očekivani prihodi i rashodi poslovanja).
7. Podaci o podnositeljki prijave (posjeduje iskustvo, potrebna znanja i vještine, te svijest o preduzetničkim osobinama koje mora unaprijediti);
8. Podnositeljka prijave planira raspored poslova uz identifikaciju osoba za njihovo obavljanje;
9. Razvijena matrica rizika je jasna i logična.
10. Usmeno obrazloženje biznis plana (podnositeljka prijave je uvjerljiva i sigurna u svoju biznis ideju, pokazuje visoku motivisanost za njenu realizaciju i spremno odgovara na sva pitanja).

## 12.2. Skala

Za ocjenu biznis plana prema pozitivnim kriterijumima koristi se skala od **1 do 5** bodova za svaki kriterijum pojedinačno, pri čemu 1 bod znači „uopšte ne odgovara navedenom“, a 5 bodova znači „u potpunosti odgovara navedenom“ (čl. 20).

## 12.3. Tajnost individualnih ocjena

Dok ocjenjivanje traje, članovi Komisije imaju uvid samo u svoje ocjene (čl. 20).

Dok svih **pet kanonskih mjesta** ne završi individualno ocjenjivanje **svih** biznis planova koji su ušli u pozitivno ocjenjivanje, **niko** preko Platforme ne vidi tuđe individualne ocjene, prosjeke, zbirne rezultate ni rang-listu. Isto važi za predsjednika Komisije, Administratora konkursa, Administratora platforme i Super administratora.

Završetak ocjenjivanja prijava koje su u tom trenutku podobne nije sam po sebi dovoljan. Međusobni uvid i preliminarna rang-lista ostaju zatvoreni dok istovremeno nijesu ispunjeni svi ovi uslovi: nema otvorenog roka za podnošenje prigovora, nema podnesenog prigovora o kojem Komisija još nije odlučila, sve prijave koje nakon eliminatornog i prigovornog postupka imaju pravo na pozitivno bodovanje uključene su u ocjenjivanje i svih pet kanonskih mjesta zaključalo je njihove individualne ocjene. Predsjednik nema raniji uvid. Kada prijava prihvatanjem prigovora uđe u bodovanje, uvid i rang-lista ostaju zatvoreni dok svih pet mjesta ne zaključa i njene ocjene. Ranije zaključane ocjene drugih prijava se ne brišu i ne otključavaju.

Činjenica da je pet mjesta završilo jednu konkretnu Prijavu **ne** otkriva rezultate i **ne** prestaje tajnost ciklusa.

Naknadni uvid u ocjene drugih članova **ne** otključava sopstvene ocjene.

## 12.4. Nepromjenjivost nakon završavanja

**Nema nacrta** individualne ocjene. Član unosi svih 10 ocjena (cijeli brojevi 1–5) i prije predaje mora eksplicitno potvrditi da je ocjena **konačna**.

Tek nakon te potvrde ocjene i pripadajuće napomene postaju trajno nepromjenjive. Ne mogu se izmijeniti, obrisati, poništiti niti zamijeniti drugom ocjenom, ni od strane predsjednika, Administratora konkursa, Administratora platforme ni Super administratora.

Nema, nakon završavanja:

* izmjene;
* brisanja;
* poništavanja;
* ponovnog ocjenjivanja;
* zamjene drugom ocjenom;
* postupka ispravke / ponovnog otvaranja.

Ovo je usvojeno poslovno pravilo profila (`PO-IB-01`). Odluka 027/26 nema odredbu u direktnom konfliktu sa njim.

## 12.5. Završetak ocjenjivanja i proračun

Ciklus individualnog bodovanja je završen kada svih **pet kanonskih mjesta** ima po jednu konačnu ocjenu za **svaki** biznis plan koji je ušao u pozitivno ocjenjivanje. Potpunost **nije** broj trenutno aktivnih članova.

Za svaki kriterijum:

prosječna ocjena = (ocjena mjesta 1 + mjesta 2 + mjesta 3 + mjesta 4 + mjesta 5) / **5**

Djelilac je **uvijek 5**. Ne dijeli se brojem trenutno aktivnih članova ni brojem pronađenih redova.

Osnovna ocjena = zbir 10 kriterijumskih prosjeka.

Konačna ocjena = osnovna ocjena + primjenjivi dodatni bodovi.

Maksimum ostaje **50 + 8 = 58**.

Zbirni rezultat Prijave **ne** formira se dok svih pet kanonskih mjesta nema konačnu ocjenu za tu Prijavu. **Ne** formira se rang-lista niti se primjenjuje prag od 30 bodova samo zato što je peta ocjena stigla za jednu Prijavu. Prag i rang-lista pripadaju fazi rezultata **nakon** završetka cjelokupnog ciklusa (`PO-IB-03`, `PO-IB-05`) i **nakon** završetka prigovornog postupka iz Poglavlja 12.3. Otvoren rok ili neriješen prigovor zadržava tuđe ocjene, zajednički zbir i preliminarnu rang-listu zatvorenim iako je ciklus trenutno podobnih prijava završen.

## 12.6. Dodatni bodovi

Predsjednik Komisije elektronski unosi dodatne bodove ukoliko ih ima (čl. 20).

Dodatni bodovi prema čl. 19:

* **+1** — Podnositeljka je prisustvovala Info danu i obuci za pisanje biznis plana koju organizuje Opština Kotor u tekućoj godini;
* **+2** — Podnositeljka je **neregistrovano fizičko lice** koje planira registraciju **preduzetnice**, ili **neregistrovano fizičko lice** koje planira osnivanje **privrednog društva**. Registrovana preduzetnica i registrovano privredno društvo **nemaju** pravo na ovaj bonus;
* **+2** — Podnositeljka se nalazi na evidenciji Zavoda za zapošljavanje duže od 12 mjeseci;
* **+3** — biznis ideja je inovativna i/ili „zelena“, prema definicijama čl. 19.

Maksimalno dodatnih bodova = **8**.  
Maksimalna konačna ocjena = **58**.

Dodatni bodovi smiju se unositi i mijenjati **samo dok je cjelokupan ciklus individualnog bodovanja još otvoren**.

Kada svih pet kanonskih mjesta ima konačnu ocjenu za sve Prijave koje su ušle u pozitivno ocjenjivanje:

1. dodatni bodovi postaju trajno zaključani;
2. to zaključavanje nastaje **prije** otključavanja zbirnih rezultata, agregata i rang-liste;
3. nakon toga ih **ne** mogu mijenjati Predsjednik, ostali članovi Komisije, Administrator konkursa, Administrator platforme ni Super administrator;
4. **ne** uvodi se postupak ponovnog otvaranja ni ispravke;
5. vidljivost rezultata **nikada** ne smije prethoditi konačnosti dodatnih bodova.

Svrha je sprečavanje manipulacije: niko ne smije vidjeti rezultate ili rang-listu pa zatim izmijeniti dodatne bodove tako da se promijene konačna ocjena ili poredak.

Ako posljednji upis koji zatvara globalni ciklus sadrži i ovlašćeni unos dodatnih bodova Predsjednika, ti bodovi se evidentiraju **prije** zbirne finalizacije, pa se tek tada zaključavaju dodatni bodovi, formiraju agregati fiksnim djelilacem / 5 i otključavaju rezultati.

**PO USVOJENO.** Ne uvodi se nova oznaka `PO-IB-*`.

## 12.7. Zamjena člana Komisije

Odluka 027/26 uređuje imenovanje zamjenskog odnosno novog člana (čl. 6–10). Imenovanje ostaje prema Poglavlju 4.5.

**Zamjena člana Komisije nema retroaktivno dejstvo.** Važi samo unaprijed, od trenutka zamjene.

Sve radnje i individualne ocjene koje je prethodni član Komisije **završio** prije prestanka članstva ostaju važeće. Ostaju dio istorije postupka. **Ne** brišu se. **Ne** poništavaju se. **Ne** prenose se na zamjenskog člana. **Ne** ocjenjuju se ponovo samo zato što je član zamijenjen.

Završena individualna ocjena prethodnog člana ostaje važeća individualna ocjena **tog prethodnog člana**. **Ne** postaje ocjena zamjenskog člana. Zamjenski član je **ne** može retroaktivno mijenjati.

Zamjenski član Komisije preuzima **isto kanonsko mjesto** od trenutka zamjene i nastavlja postupak **samo** za Prijave na kojima to mjesto još nema konačnu ocjenu. Ako je prethodnik već završio ocjenu konkretne Prijave, zamjena **ne** smije ponovo ocjenjivati tu Prijavu. Neaktivnost prethodnika nakon završene ocjene **ne** poništava istorijsku konačnu ocjenu tog mjesta.

Sama zamjena člana **ne** utiče na već završene ocjene drugih članova Komisije, već završene radnje Komisije ni istoriju postupka.

Ovo pravilo **ne** mijenja usvojenu nepromjenjivost nakon završavanja.

---

# 13. Preliminarna i konačna rang-lista

Status poglavlja: USVOJENO

Preliminarna i konačna rang-lista **nijesu** dva fizički odvojena poslovna objekta. To su **dva stanja iste rang-liste**.

## 13.1. Preliminarna rang-lista

Kada svih pet kanonskih mjesta ocjeni sve biznis planove koji su ušli u pozitivno ocjenjivanje i kada je prigovorni postupak završen prema Poglavlju 12.3, automatski se formira preliminarna rang-lista sa bodovima, bez utvrđenih iznosa koji se dodjeljuju (čl. 20). Otvoren rok ili neriješen prigovor sprečava i formiranje i prikaz te liste. Direktan zahtjev ne otkriva rangirane prijave prije tih uslova.

Preliminarna rang-lista **ne** smije nastajati samo otvaranjem stranice. Nastaje završetkom ocjenjivanja. Otvaranje stranice ne zamjenjuje taj završetak. Ako je završetak već nastupio, a upis nije bio izvršen, naredni zahtjev samo bilježi već dospjeli rezultat.

## 13.2. Treća sjednica

Komisija zakazuje treću sjednicu u roku od **7 dana** od održavanja **druge sjednice i usmenih intervjua** (čl. 20).

Koristi se formulacija Odluke: **7 dana**. Ne dodaje se „radnih“.

Rok **ne** teče od završetka ocjenjivanja, niti od formiranja preliminarne rang-liste.

Poslovni tok ipak ostaje:

druga sjednica / usmeno obrazloženje  
→ individualno ocjenjivanje  
→ svi članovi završili  
→ preliminarna rang-lista  
→ treća sjednica.

Na trećoj sjednici Komisija za svaki biznis plan koji se nalazi u preliminarnoj rang-listi utvrđuje (čl. 21):

* da li se biznis plan podržava ili odbija;
* iznos sredstava koji se dodjeljuje.

Predsjednik Komisije na Platformi, u ime Komisije, evidentira:

* zaključak;
* odobreni iznos;
* relevantne napomene;
* obrazloženje.

Za odbijeni plan detaljno obrazloženje je obavezno (čl. 21).

## 13.3. Prag ispod 30 bodova

Biznis planovi sa konačnom ocjenom ispod 30 bodova se neće podržati (čl. 21).

To **nije** administrativni eliminatorni kriterijum.

## 13.4. Maksimalni iznosi — 20% / 10% / 5%

Maksimalan iznos dodijeljenih sredstava za **jedan biznis plan** ne može iznositi više od (čl. 18):

1. **20%** od ukupnog iznosa definisanog u Javnom konkursu za tekuću godinu — za inovativne djelatnosti i/ili zeleno preduzetništvo, prema definicijama čl. 18;
2. **10%** od istog ukupnog iznosa — za fizička lica / preduzetnice / društva kojima ranije nijesu dodjeljivana budžetska sredstva Opštine Kotor za podršku ženskom preduzetništvu;
3. **5%** od istog ukupnog iznosa — za preduzetnice / društva kojima su ranije dodjeljivana budžetska sredstva ženskom preduzetništvu.

Osnovica je formulacija Odluke, bez prevođenja u drugi pojam:

**ukupni iznos definisan u Javnom konkursu za tekuću godinu.**

Uz čl. 3: ukupan iznos sredstava koja se raspodjeljuju definiše se Javnim konkursom.

Ograničenje se odnosi na **jedan biznis plan**.

### Preklapanje 20% sa 10% / 5%

Ako isti biznis plan ispunjava uslove za maksimalni iznos od **20%** po osnovu inovativne djelatnosti i/ili zelenog preduzetništva i istovremeno pripada kategoriji za koju bi po drugom osnovu važila granica od **10%**, primjenjuje se maksimalna granica od **20%**.

Ako isti biznis plan ispunjava uslove za maksimalni iznos od **20%** po osnovu inovativne djelatnosti i/ili zelenog preduzetništva i istovremeno pripada kategoriji za koju bi po drugom osnovu važila granica od **5%**, primjenjuje se maksimalna granica od **20%**.

20% ima prioritet u ova dva slučaja preklapanja.

Ovo je **maksimalna granica**, ne automatski dodijeljeni iznos. Podnositeljka ne dobija automatski 20% ukupnog iznosa. Stvarno odobreni iznos i dalje zavisi od traženog iznosa, raspoloživih sredstava, rangiranja, odluke Komisije i ostalih usvojenih ograničenja raspodjele.

Ovaj profil **ne** sabira procente. Ne primjenjuje se 20% + 10% = 30%, niti 20% + 5% = 25%. Ne primjenjuje se niža granica 10% ili 5% kada je istovremeno ispunjen uslov za 20%.

Ovo pravilo **nije** OPEN. Status: USVOJENO.

## 13.5. Raspodjela sredstava

Sredstva se raspodjeljuju u skladu sa konačnom rang-listom do utroška raspoloživih sredstava (čl. 18 i čl. 21).

Odobreni iznos:

* ne može biti veći od traženog;
* ne može biti veći od primjenjivog maksimalnog iznosa iz čl. 18, uključujući usvojeno pravilo preklapanja iz §13.4;
* ne može biti veći od preostalih raspoloživih sredstava.

U slučaju preklapanja 20% sa 10% ili 5% primjenjuje se maksimalna granica od 20%, prema §13.4.

## 13.6. Jednaki bodovi i odluka Komisije

**Status (ACTIVE):** Poslovno pravilo je **PO USVOJENO**. Ranije tumačenje da otpočinjanje ima obaveznu prednost pri dodjeli sredstava više nije važeće. Istorijski zapisi v1.0.16–v1.0.23 ostaju.

Prijave se rangiraju prema konačnom broju bodova, opadajuće.

Kada dvije ili više prijava imaju isti broj bodova:

* dijele istu rang-poziciju;
* plan za otpočinjanje biznisa (`business_stage` = započinjanje) prikazuje se ispred plana za razvoj (`business_stage` = razvoj);
* taj redoslijed važi samo za prikaz unutar grupe;
* bodovi i rang-pozicija se ne mijenjaju;
* naredna pozicija preskače zauzeta mjesta.

Primjeri: `1, 2, 3, 4, 4, 6`. Ako tri prijave dijele četvrto mjesto: `1, 2, 3, 4, 4, 4, 7`.

Prijave iste faze i istih bodova zadržavaju stabilan tehnički redoslijed. Taj redoslijed nije poslovni rang i nije prednost pri finansiranju.

Komisija za svaku prijavu sa ocjenom od najmanje 30 bodova odlučuje **Podržava** ili **Odbija**. Predsjednik unosi odluku, ručno unosi dodijeljeni iznos i evidentira obrazloženje prema §14.8. Aplikacija ne bira koje prijave moraju biti podržane. Redoslijed prikaza otpočinjanja ne stvara obaveznog primaoca sredstava.

Predsjednik može evidentirati odluku bilo kojim redoslijedom. Prvo uspješno čuvanje odluke koja do tada nije postojala trajno zaključava ishod, iznos i obrazloženje. Odluka koja je već bila sačuvana, a nema vrijeme zaključavanja, ostaje ispravljiva. Upis iznosa se odbija kada prelazi traženi iznos, limit od 20% kada je zeleni ili inovativni bonus potvrđen, ili preostala sredstva nakon već sačuvanih dodjela. Neriješena prijava strogo višeg ranga i dalje rezerviše svoj zahtjev. Isti rang ne rezerviše sredstva. Limiti 10% i 5% ostaju poslovne granice iz §13.4 i ovim upisom se ne mijenjaju. Dva istovremena čuvanja ne mogu zajedno preći budžet.

Kada više prijava iste faze dijeli bodove, a sredstva ne pokrivaju cijelu tu grupu, obrazloženje odluke Komisije je obavezno. To ne određuje koja prijava mora biti podržana.

## 13.7. Konačna rang-lista

Nakon što Komisija na trećoj sjednici završi potrebne radnje i predsjednik Komisije evidentira potrebne podatke, rang-lista prelazi u **konačno stanje** (čl. 21).

Konačna rang-lista se automatski generiše i sadrži, prema čl. 21:

* ime i prezime preduzetnice / naziv društva;
* naziv biznis plana;
* broj bodova;
* iznos traženih sredstava;
* iznos odobrenih sredstava;
* potpise svih članova Komisije.

Usvojeni V1 **izgled i sadržaj** konačne rang-liste ostaju. To se odnosi isključivo na poslovni prikaz/sadržaj, ne na backend ponašanje i ne tvrdi da je implementacija već usklađena.

Zadržani sadržaj prikaza:

* zaglavlje Opštine;
* puni naziv Sekretarijata za razvoj preduzetništva, komunalne poslove i saobraćaj;
* identifikacija Konkursa;
* pozicija;
* naziv biznis plana;
* Podnositeljka;
* tip;
* ocjena /58;
* traženi iznos;
* odobreni iznos;
* status;
* „Zaključak komisije i obrazloženje“;
* podaci o zaključku;
* iznosi;
* lice/datum unosa;
* obrazloženje.

## 13.8. Drugi Konkurs

Ako sredstva planirana budžetom Opštine Kotor za podršku ženskom preduzetništvu nijesu raspodijeljena ili nijesu u cjelosti raspodijeljena po prvom Konkursu, Komisija **može raspisati** drugi Javni konkurs.

Raspisivanje drugog Konkursa **nije** automatsko. Činjenica da nakon prvog Konkursa nijesu raspodijeljena sva sredstva sama po sebi **ne** proizvodi automatsko raspisivanje drugog Konkursa.

Komisija donosi odluku da li će koristiti mogućnost raspisivanja drugog Konkursa.

Ako Komisija odluči da raspiše drugi Konkurs, drugi Konkurs mora biti raspisan najkasnije do isteka trećeg kvartala tekuće godine.

Ovo pravilo **nije** OPEN. Status: USVOJENO.

Normativna sljedivost:

Član 4 koristi formulaciju „raspisuje se“. Član 18 koristi formulaciju „Komisija može raspisati drugi Javni konkurs“. Za kanonski poslovni model usvojeno je pravilo da Komisija **može raspisati** drugi Konkurs.

Prvi Konkurs se raspisuje u drugom kvartalu tekuće godine.

---

# 14. Predlog Odluke i završetak rada Komisije

Status poglavlja: USVOJENO

Kanonski tok nakon konačne rang-liste (čl. 22):

* zaključana konačna rang-lista;
* Komisija putem Platforme generiše Predlog Odluke;
* Komisija provjerava Predlog;
* Predlog se van Platforme dostavlja Sekretarijatu za razvoj preduzetništva, komunalne poslove i saobraćaj;
* sekretar pregleda Predlog;
* fizičkim potpisom sekretara Predlog postaje zvanična Odluka tog Sekretarijata;
* sekretar van Platforme obavještava Komisiju;
* predsjednik Komisije zaključuje Konkurs na Platformi;
* Konkurs se smatra arhiviranim;
* zvanična Odluka se objavljuje u skladu sa Poglavljem 15.

Konkurs se **ne** zaključuje prije donošenja zvanične Odluke. Zaključivanje Konkursa **nije** donošenje Odluke.

Poslovni generator predloga je **Komisija**.

U V1 tehničku radnju na Platformi izvršava **predsjednik Komisije u ime Komisije**. Predsjednik se ne predstavlja kao samostalni donosilac predloga.

Predlog se zasniva na konačnoj rang-listi.

Između konačne rang-liste i predloga **nema**:

* novog ocjenjivanja;
* novog rangiranja;
* nove selekcije.

Podržani planovi iz konačne rang-liste prenose se u predlog Odluke.

## 14.1. Redoslijed zaključivanja i arhive

Redoslijed mora biti očuvan:

1. Komisija generiše Predlog;
2. Komisija Predlog dostavlja Sekretarijatu za razvoj preduzetništva, komunalne poslove i saobraćaj;
3. sekretar fizičkim potpisom donosi zvaničnu Odluku;
4. sekretar van Platforme obavještava Komisiju da je Odluka donesena;
5. **tek onda** predsjednik Komisije zaključuje Konkurs;
6. zaključivanjem se Konkurs smatra arhiviranim.

Zvanična Odluka nastaje **prije** zaključivanja Konkursa.

Nije dozvoljeno zaključiti Konkurs prije nego što sekretar donese zvaničnu Odluku.

Ovaj profil **ne** uvodi elektronsku potvrdu sekretara, checkbox prihvatanja niti poseban Platform workflow obavještavanja Komisije.

Arhiviranje ne mijenja poslovni rezultat i ne briše istoriju (`KN-BM-001` Poglavlje 18).

---

# 15. Konačna Odluka, objava i granica V1

Status poglavlja: USVOJENO

Konačnu Odluku donosi **Sekretarijat za razvoj preduzetništva, komunalne poslove i saobraćaj**.

Komisija predlaže predlog. Komisija **ne** donosi konačnu Odluku.

## 15.1. Rok objave

Sekretarijat za razvoj preduzetništva, komunalne poslove i saobraćaj dužan je da objavi Odluku u roku od **45 dana od dana isteka roka za prijavu na Konkurs** (čl. 22).

Sve prethodne faze potrebne za donošenje i objavljivanje moraju stati unutar tog krajnjeg roka.

## 15.2. Dostavljanje i objava

Zvanična Odluka se dostavlja Podnositeljkama čiji su Biznis planovi **podržani** za dodjelu sredstava. Dostavljanje je **van Platforme**.

Dostava **ne** obuhvata sve Podnositeljke samo zato što imaju Podnesenu Prijavu. Predmet dostavljanja je zvanična Odluka, ne Predlog Komisije.

Zvanična Odluka se objavljuje (čl. 24):

* na vebsajtu Opštine Kotor;
* na digitalnom servisu Opštine Kotor;
* putem lokalnog radio emitera;
* na oglasnoj tabli Opštine Kotor.

Objavljivanje na digital.kotor.me predstavlja objavljivanje **već donesene** zvanične Odluke. To **nije** generisanje Predloga Komisije.

## 15.3. Granica V1

V1 konkursni tok na Platformi završava se objavljivanjem konačne Odluke.

Van Platforme u V1 ostaju, osim gdje je ovaj profil već eksplicitno drugačije odredio:

* pojedinačna Rješenja;
* pravni lijekovi;
* Ugovori;
* isplata sredstava;
* praćenje realizacije;
* kontrola namjenskog korišćenja;
* naknadne izmjene Odluke zbog odustanka.

**Obrazac 4 / Obrazac 4a — granica elektronskog Konkursi V1:** Odluka propisuje **Obrazac 4 — Izvještaj o realizaciji biznis plana** i **Obrazac 4a — Finansijski izvještaj**. Korisnica nakon dodjele sredstava podnosi ih Sekretarijatu zajedno sa propisanom pratećom dokumentacijom. Poslovna obaveza izvještavanja **postoji**. Obrazac 4 i Obrazac 4a **nijesu** dio elektronskog workflow-a modula Konkursi u ŽP V1. Postojeći `reports/*` runtime **nije** predmet ovog profila.

## 15.4. Elektronski primjerak zvanične Odluke na Platformi

Objavljivanje već donesene zvanične Odluke na digital.kotor.me odnosi se na **elektronski primjerak** te Odluke.

To **nije** donošenje Odluke. Vlasnik zvanične Odluke ostaje poslovni tok Konkursa.

Administrator Konkursa može **povući objavu** trenutno objavljene zvanične Odluke sa Platforme.

Povučeni elektronski primjerak ostaje sačuvan i može kasnije biti **ponovo objavljen**.

Administrator Konkursa može **trajno ukloniti elektronski primjerak** zvanične Odluke u dvije situacije:

**A. Učitani primjerak prije prve objave.** Administrator može trajno ukloniti učitani elektronski primjerak koji još **nije** bio objavljen na Platformi. To se odnosi na učitani PDF. To **nije** povlačenje javne objave, jer objava na Platformi nije nastala. PDF se fizički i nepovratno uklanja. Platforma zadržava odgovarajući interni audit trag.

**B. Prethodno objavljeni primjerak.** Administrator može trajno ukloniti elektronski primjerak prethodno objavljene zvanične Odluke.

Kod trajnog uklanjanja, u obje situacije, sam elektronski dokument više se **ne** čuva niti može biti vraćen kroz Platformu. Mora ostati trag da je elektronski primjerak postojao i da je trajno uklonjen. U situaciji A taj trag nije trag javne objave, jer objava nije nastala.

Nakon trajnog uklanjanja može se učitati i objaviti **novi elektronski primjerak** zvanične Odluke za isti Konkurs.

Na Platformi javno postoji **samo trenutno važeća objava** zvanične Odluke.

Povlačenje objave, ponovna objava i trajno uklanjanje elektronskog primjerka:

* **nisu** donošenje nove Odluke;
* **ne** mijenjaju rezultate Konkursa;
* **ne** mijenjaju bodove;
* **ne** mijenjaju rang-listu;
* **ne** mijenjaju dodijeljene iznose.

Ovo pravilo odnosi se **isključivo** na objavu elektronskog primjerka na Platformi digital.kotor.me. **Ne** uređuje druge kanale objave iz §15.2 koji se odvijaju van Platforme.

---

# Otvorena pravna pitanja ovog profila

Trenutno nema formalnih otvorenih pravnih pitanja ovog profila.

OPEN LEGAL ISSUE #1 i OPEN LEGAL ISSUE #2 zatvoreni su poslovnom odlukom u verziji 1.0.1 / `KN-PATCH-BM-001`. Kanonska pravila su u Poglavlju 13.

Ranija normativna praznina o sudbini završenih individualnih ocjena pri zamjeni člana Komisije zatvorena je u verziji 1.0.9 / `KN-PATCH-BM-012`. Kanonsko pravilo je u Poglavlju 12.7.

---

**Kraj dokumenta KN-BM-003 v1.0.24**
