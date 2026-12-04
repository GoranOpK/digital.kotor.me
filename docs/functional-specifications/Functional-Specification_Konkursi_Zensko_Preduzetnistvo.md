# Digital Kotor
# Funkcionalna specifikacija: Konkurs za podršku ženskom preduzetništvu
## Modul: Konkursi

**Oznaka dokumenta:** KN-FS-003
**Naziv:** Funkcionalna specifikacija: Konkurs za podršku ženskom preduzetništvu
**Modul:** Konkursi
**Namespace:** KN
**Tip konkursa:** Žensko preduzetništvo
**Status dokumenta:** USVOJEN
**Verzija:** 1.0.25
**Datum:** 2026-12-04

Povezani dokumenti:

* Registar oznaka: **KN-RG-001** — `docs/reference/Registar-skracenica-i-oznaka-dokumentacije-Konkursi.md`
* Zajednički poslovni model modula Konkursi: **KN-BM-001** — `docs/business-model/Business_Model_Konkursi.md` (USVOJENO v0.2.11)
* Poslovni profil: **KN-BM-003** — `docs/business-model/Business_Model_Konkursi_Zensko_Preduzetnistvo.md` (v1.0.27; međusobni uvid i preliminarna rang-lista čekaju završen prigovorni postupak i pet zaključanih ocjena svih prijava sa pravom na bodovanje; jednak broj bodova dijeli rang; Rezime je obavezan za kompletnost Obrasca 2 i konačno podnošenje)
* Zajedničke funkcionalnosti modula Konkursi: **KN-FS-001** — `docs/functional-specifications/Functional-Specification_Konkursi.md` (USVOJENO v0.2.13)
* Zajednička tehnička specifikacija modula Konkursi: **KN-TS-001** — `docs/technical-specifications/Technical-Specification_Konkursi.md` (NACRT v0.1.0)

Ovaj dokument **ne** mijenja `KN-BM-001` niti `KN-BM-003`.

Ovaj dokument **ne** tvrdi da je opisano ponašanje već implementirano na Platformi. Implementacija se usklađuje sa usvojenim BM i ovom specifikacijom, a ne obrnuto (`BM-KN-012`; `docs/METHODOLOGY.md` §3.3).

---

# Istorija verzija

| Verzija / PATCH | Datum | Opis |
|-----------------|--------|------|
| 0.1.0 | 2026-08-26 | Uspostavljen kostur `KN-FS-003`. Napisana i usvojena Poglavlja 1–4. Poglavlje 3 usklađeno: Sekretarijat donosi konačnu Odluku van Platforme; Administrator Konkursa objavljuje već donesenu Odluku na Platformi; Podnesena Prijava nije izmjenjiva; nacrt ocjena vs završavanje. Poglavlje 4 konsoliduje usvojena funkcionalna stanja. Referenca na `KN-BM-003` v1.0.2. Poglavlja 5–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.1 | 2026-08-27 | Napisano Poglavlje 5: Komisija u konfiguraciji Konkursa, nalog člana, mandat / zamjena / smjena, dodjela Komisije, konfiguracija instance, čuvanje i validnost. Mehanika objave i toka roka pripada Poglavlju 6. Poglavlja 6–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.2 | 2026-08-27 | Napisano i usvojeno Poglavlje 6: objava Konkursa, rok za Prijave od 20 kalendarskih dana, automatski prestanak podnošenja, prikaz ISTEKLO; Konkurs ostaje Objavljen. Poglavlja 7–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.3 | 2026-08-28 | Napisano Poglavlje 7 — Prijava Podnositeljke. Usklađeno: nakon uspješnog podnošenja Prijava je Podnesena i zaključana; Podnositeljka je ne može mijenjati, povući, obrisati ni ponovo podnijeti. Stanja Prijave: U pripremi / Podnesena. Poglavlja 8–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.4 | 2026-08-28 | Napisano Poglavlje 8 — Privatnost Prijava. Dok rok za prijavu traje, pojedinačna Prijava je privatna u stanjima U pripremi i Podnesena. Administrator konkursa vidi samo zbirni broj Prijava konkretnog Konkursa. Komisija nema pristup informacijama o Prijavama. Poglavlja 9–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.5 | 2026-08-28 | Napisano Poglavlje 9 — Istek roka i pristup Komisije. Rok ističe automatski bez promjene stanja. Komisiji postaju dostupne samo Podnesene Prijave konkretnog Konkursa, aktivnim članovima dodijeljene Komisije. Pregled prateće dokumentacije DA, preuzimanje NE. Poglavlja 10–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.6 | 2026-08-28 | Napisano Poglavlje 10 — Prva sjednica, administrativna provjera i Prigovor. Komisija vrši administrativnu provjeru Podnesenih Prijava. Predsjednik evidentira Potpuna / Nepotpuna. Nema dopune nakon isteka roka. Prigovor ide isključivo preko Platforme. Poglavlja 11–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.7 | 2026-08-28 | Poglavlje 11 — Eliminatorni kriterijumi — privremeno obustavljeno (`OBUSTAVLJENO`) do pribavljanja i analize autoritativnog izvora Odluke 027/26. Poglavlja 12–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.8 | 2026-08-28 | Napisano Poglavlje 12 — Druga sjednica i usmeno obrazloženje. Druga sjednica i usmeno obrazloženje su van Platforme. Platforma ne zakazuje, ne poziva i ne evidentira prisustvo. Kriterijum 10 se ocjenjuje nakon usmenog obrazloženja kao poslovno pravilo, bez tehničkog otključavanja. Poglavlja 13–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.9 | 2026-08-29 | Napisano Poglavlje 13 — Individualno ocjenjivanje. Pet članova ocjenjuje 10 pozitivnih kriterijuma skalom 1–5. Nacrt do eksplicitnog Završi ocjenjivanje. Tajnost do završetka ciklusa. Ostale napomene opcione. Dodatni bodovi, prosjeci, prag 30 i rang-lista pripadaju Poglavlju 14. Poglavlja 14–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.10 | 2026-08-29 | Napisano Poglavlje 14 — Rang-lista, iznosi i treća sjednica. Zbirni rezultati i preliminarna rang-lista nastaju tek po završetku cjelokupnog ciklusa. Dodatni bodovi, konačna ocjena, prag 30, treća sjednica van Platforme, predloženi iznosi, tie-break čl. 21 i zaključana konačna rang-lista. Predlog Odluke, zatvaranje, arhiva i objava pripadaju Poglavlju 15. Poglavlja 15–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.11 | 2026-08-29 | Napisano Poglavlje 15 — Predlog Odluke, zvanična Odluka, zaključivanje, arhiva i objava. Predlog se generiše iz zaključane konačne rang-liste. Zvanična Odluka nastaje fizičkim potpisom sekretara van Platforme. Zaključivanje nije donošenje. Ciljno: Administrator konkursa postavlja i objavljuje potpisani primjerak. Poglavlja 16–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.12 | 2026-08-29 | Napisano Poglavlje 16 — Funkcionalne zabrane i zaštita poslovnih pravila. Platforma štiti zaključane Prijave, privatnost, individualno ocjenjivanje, konačni rezultat, Predlog/Odluku i završeni Konkurs. Ne uvodi nove tokove. Poglavlja 17–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.13 | 2026-08-29 | Napisano Poglavlje 17 — V1 granica. Inventar obuhvata: od konfiguracije Konkursa do objave već donesene zvanične Odluke. Van V1 ostaju postupanja poslije Odluke i radnje kojima Platforma ne upravlja. Poglavlje 11 i ostale neriešene tačke ostaju odložene zavisnosti, ne van V1. Poglavlja 18–19 ostaju za naredne odobrene dokumentacione korake. |
| 0.1.14 | 2026-08-29 | Napisano Poglavlje 18 — Prihvatni kriterijumi. 24 provjerljiva ishoda usvojenih pravila Poglavlja 3–17. Format Ako / Kada / Onda. Poglavlje 11 i zavisnosti iz §17.3 ostaju bez prihvatnih kriterijuma. Poglavlje 19 ostaje za naredni odobreni dokumentacioni korak. |
| 0.1.15 | 2026-08-29 | Napisano Poglavlje 19 — Sljedivost. Evidentirana matrica sljedivosti `KN-BM-003` → `KN-FS-003` → Poglavlje 18. Poglavlje 11 i zavisnosti iz §17.3 ostaju bez izmišljenih veza. Korekcija reference na `KN-BM-003` v1.0.4. |
| 0.1.16 | 2026-08-29 | Controlled corrective. Tri ranije otvorene funkcionalne zavisnosti iz §17.3 razriješene su i vraćene u matična poglavlja: korekcija pogrešno objavljenog primjerka zvanične Odluke; nepovratnost završenog Prigovora; ponašanje Prijave `U pripremi` nakon isteka roka. Poglavlje 11 i zamjena člana Komisije ostaju neriešene. |
| 0.1.17 | 2026-09-01 | Controlled corrective. Vrijeme dodjele Komisije usklađeno sa `KN-BM-003` v1.0.5 / `KN-PATCH-BM-005`: objava bez Komisije; granica dodjele/zamjene cijele Komisije je istek roka za Prijave; istek bez potpune i valjane Komisije blokira pristup i postupak bez novog statusa. Zamjena pojedinačnog člana i OPEN pitanje završenih ocjena ostaju. Poglavlje 11 netaknuto. |
| 0.1.18 | 2026-09-01 | Controlled corrective. Poglavlje 16 dopunjeno usvojenim lifecycle pravilima elektronskog primjerka zvanične Odluke: poslovni naziv, poslovni datum objave, korekcija primjerka, ispravka metapodataka, povlačenje, ponovna objava, trajno brisanje, nova Odluka nakon brisanja i javni prikaz. Postojeća §16.1–§16.7 KEEP. FT-004 ostaje kanal javne dostupnosti. Poglavlje 11 netaknuto. |
| 0.1.19 | 2026-09-01 | Controlled corrective. Poglavlje 18 dopunjeno prihvatnim kriterijumima §18.9 za lifecycle zvanične Odluke (§16.8–§16.16). Postojeći §18.1–§18.8 KEEP. Korekcija pogrešnog primjerka ostaje u §18.7.4; §18.9.3 samo dopunjuje razliku prema povlačenju, trajnom brisanju i nepromijenjenim bodovima. Poglavlje 16 i Poglavlje 19 nijesu dirani. |
| 0.1.20 | 2026-09-01 | Controlled corrective. Poglavlje 19 dopunjeno sljedivošću za §16.8–§16.16 i §18.9.1–§18.9.10. Postojeće veze matrice KEEP. Nema izmišljene 1:1 BM veze za povlačenje, ponovnu objavu ni trajno brisanje. Poglavlja 16 i 18 nijesu dirana. |
| 0.1.21 | 2026-09-01 | Controlled corrective. Poglavlje 19: remap sljedivosti §16.12–§16.16 na eksplicitnu poslovnu osnovu `KN-BM-003` §15.4 / `KN-PATCH-BM-006`. §16.8, §16.9, §16.10 i §16.11 KEEP. Poglavlja 16 i 18 nijesu dirana. |
| 0.1.22 | 2026-09-03 | Controlled corrective. §16.14 / §18.9.7 usklađeni sa `KN-BM-003` v1.0.7 §15.4: trajno brisanje obuhvata i učitani elektronski primjerak zvanične Odluke prije prve objave (bez javne objave i bez izmišljenog Notice-a), uz zadržavanje postojećih pravila za prethodno objavljeni primjerak; pending retry operatorski put „Ponovi trajno brisanje“. **Nije** produkcijski prihvaćeno. |
| 0.1.23 | 2026-09-03 | Controlled corrective. Poglavlje 11 usvojeno prema `KN-BM-003` v1.0.8 / `KN-PATCH-BM-011`: tri zasebne stavke Obrasca 3; Da / Ne*; podrazumijevano Da; potvrda prije odbijanja; obavezna postojeća Napomena pri najmanje jednom Ne*; blokada bodovanja do Da/Da/Da; Prigovor na sva tri eliminatorna kriterijuma. Usklađeni §4.5, §4.6, Poglavlje 10 (Prigovor) i direktno povezane odredbe. Dokument kao cjelina ostaje `U IZRADI` zbog otvorenog §17.3 (zamjena člana). **Nije** runtime produkcijski prihvaćeno. |
| 0.1.24 | 2026-09-03 | Controlled corrective. Zatvoreno §17.3 prema `KN-BM-003` v1.0.9 / `KN-PATCH-BM-012`: zamjena člana Komisije nema retroaktivno dejstvo; završene ocjene prethodnika ostaju važeće; zamjenski član nastavlja samo nezavršeno. Dokument kao cjelina ostaje `U IZRADI`; trenutno nema otvorenih poslovnih pitanja. **Nije** runtime produkcijski prihvaćeno. |
| 1.0.0 | 2026-09-03 | Formalno usvojena funkcionalna specifikacija Konkursa za podršku ženskom preduzetništvu. Dokument kao cjelina: `USVOJEN`. Svih 19 poglavlja ostaje `USVOJENO`. Nema izmjene usvojenih funkcionalnih pravila. |
| 1.0.1 | 2026-09-07 | Controlled corrective prema `KN-BM-003` v1.0.10. Poglavlje 7 raslojava kanonski identitet, registrovanost biznisa, postojeći/planirani oblik i fazu. Neregistrovano fizičko lice bira planirani Preduzetnik (1a) ili DOO (1b) i samo Započinjanje. Obrazac 2 Q3 je ista zaključana činjenica. §7.19 čuva čitljivost istorijskih prijava. Katalog §7.13 KEEP uz jasno pokrivanje četiri toka. **Nije** runtime produkcijski prihvaćeno. |
| 1.0.2 | 2026-09-07 | Controlled corrective prema `KN-BM-003` v1.0.11. §7.4–§7.8, §7.13, §7.19, §18.2.4: neregistrovano fizičko lice default `fizicko_lice` / Obrazac 1a; alternativa planiram osnivanje DOO (`doo` + `is_registered=false`) / 1b, bez promjene kanonskog identiteta. `fizicko_lice` je živi V1 `applicant_type`. Neregistrovani tokovi samo Započinjanje. Istorijski završeni snimci KEEP. **Nije** runtime produkcijski prihvaćeno. |
| 1.0.3 | 2026-09-07 | Controlled corrective prema implementiranom toku: FL bez djelatnosti bira Preduzetnika (1a) ili privredno društvo OD/KD/AD/DOO (1b); izbor je zaključan; kanonski registrovani OD/KD/AD/DOO koriste 1b; `ostalo` nije novi V1 korisnički tip. **PO USVOJENO.** **Nije** runtime produkcijski prihvaćeno. |
| 1.0.4 | 2026-09-08 | Controlled corrective. §7.7 / §7.8: za `is_registered` = NE sekcija „Dodatni podaci“ (Broj računa, PDV broj, Website) nije primjenjiva i ne prikazuje se na Obrascu 1a ni 1b. Za `is_registered` = DA ostaje opciona prema postojećem V1 modelu. **PO USVOJENO.** **Nije** runtime produkcijski prihvaćeno. |
| 1.0.5 | 2026-09-08 | Controlled clarification. §7.5 / §7.7 / §7.8: sačuvani podaci Obrasca 1a/1b pripadaju Prijavi (snapshot). Registrovani podnosilac: CRPS i PIB su obavezni za Popunjen i konačno čuvanje i prikazuju se. Neregistrovani: CRPS i PIB se ne prikazuju i nijesu obavezni. Adresa i Sjedište društva su zasebni podaci Prijave; profilna adresa je samo početna vrijednost za Adresu, ne automatski Sjedište. **PO USVOJENO.** |
| 1.0.6 | 2026-09-08 | Controlled corrective. §10.4 / §11.8 / §18.4.2: obavezno obrazloženje odluke o Prigovoru; Prihvaćen može ostaviti preostali eliminatorni razlog; per-criterion Otklonjen/Ostaje samo za originalne Ne, bez izmjene Obrasca 3; scoring OPEN samo ako nijedan razlog ne ostaje; email obavještenje o odluci, Platforma je autoritet (`decided_at`). |
| 1.0.7 | 2026-09-09 | Controlled corrective prema `KN-BM-003` v1.0.14 / **PO-IB-01…05 PO USVOJENO**. Nema nacrta individualnog bodovanja; eksplicitna potvrda konačne ocjene; pet kanonskih mjesta; fiksni djelilac /5; tajnost i prag 30 tek po završetku cjelokupnog ciklusa. |
| 1.0.8 | 2026-09-09 | Controlled corrective prema `KN-BM-003` v1.0.15. **PO USVOJENO:** dodatni bodovi se zaključavaju u trenutku završetka cjelokupnog ciklusa individualnog bodovanja, **prije** otključavanja zbirnih rezultata i rang-liste. Nema izmjene nakon toga ni postupka ponovnog otvaranja. |
| 1.0.9 | 2026-09-09 | Controlled corrective. **PO USVOJENO:** JMB/JMBG ostaje dio odgovarajućeg Obrasca i evidencije Prijave i dostupan je ovlašćenim akterima kroz Platformu; **ne** uključuje se u e-mail spiska kandidata. §8.5. Ne širi se na ostale PII ni ostale outbound poruke. |
| 1.0.10 | 2026-09-11 | Controlled corrective. §7.14: konačna predaja zahtijeva kompletan Obrazac 1a/1b, postojanje Biznis plana i potvrdu finansijske napomene; puna sadržajna kompletnost Biznis plana **nije** uslov predaje. Potvrđeno: Podnesena Prijava je zaključana za izmjene; `U pripremi` nakon isteka roka ostaje sačuvana samo za pregled (§7.16, §7.17). |
| 1.0.11 | 2026-09-11 | Controlled corrective prema `KN-BM-003` v1.0.16. **PO USVOJENO:** §14.9 prioritet finansiranja kod jednakih bodova — mješovita grupa (otpočinjanje prije razvoja); razrješavanje u obimu potrebnom za raspodjelu; odluka Komisije ≥3/5 uz obavezno obrazloženje; hard gate za konačnu rang-listu i Predlog bez zabrane prethodnog unosa Podržava/Odbija. §14.6 dijeljeni rang KEEP. **Nije** runtime produkcijski prihvaćeno. |
| 1.0.12 | 2026-09-12 | Dokumentacioni closeout: V1 platformski funkcionalni tok za podršku ženskom preduzetništvu je COMPLETE / CLOSED. Status dokumenta ostaje `USVOJEN`. Bez novih funkcionalnih zahtjeva. OUT_OF_V1 granice nepromijenjene. Napomena da dokument nije runtime izvršni izvor ostaje. |
| 1.0.13 | 2026-09-17 | ŽP V1 documentation corrective nakon runtime Patch 1–6: cross-reference BM-001/FS-001/TS-001; 1a/1b naslovi i labeli; Obrazac 2 napomena/Q4; šest document package slučajeva A–F; eliminatorni kriterijum 3 → član 11; K7/K8/K10; +2 eligibility + server authority; granica Obrazac 4/4a. Status ostaje `USVOJEN`. Kod nije mijenjan. |
| 1.0.14 | 2026-09-17 | Patch 9 terminologija: company eligibility / document labels vraćeni na doslovnu formulaciju čl. 3 („osnivačica ili jedna od osnivačica i izvršna direktorica“ / odgovarajući padež). Bez uvođenja same-person enforcementa. Status ostaje `USVOJEN`. |
| 1.0.15 | 2026-09-18 | Documentation reconciliation §14.9 / §18.6.4 prema `KN-BM-003` v1.0.20: funkcionalni zahtjev prioriteta finansiranja kod jednakih bodova ostaje **USVOJEN / specifikovan**. Eksplicitno: runtime implementacija **ne postoji**; runtime testovi **ne postoje** (TEST GAP); produkcijski runtime acceptance **nije** izvršen. V1 platformski closeout (v1.0.12) **ne** tumači se kao runtime acceptance §14.9. Status dokumenta ostaje `USVOJEN`. Kod nije mijenjan. |
| 1.0.16 | 2026-09-18 | §14.9 / §18.6.4 runtime closeout (dokumentacija) prema `KN-BM-003` v1.0.21: runtime implementacija evidentirana commitom `35a0da8` — IMPLEMENTED IN CODE; TESTED LOCALLY (`ZpEqualScoreAllocationGateTest` i regresija); PUSHED TO `origin/main`. Produkcijski runtime acceptance **nije** još izvršen/potvrđen. Funkcionalna pravila §14.9 / §18.6.4 KEEP. Status dokumenta ostaje `USVOJEN`. |
| 1.0.17 | 2026-09-18 | V1 COMPLETE / PRODUCTION ACCEPTED prema `KN-BM-003` v1.0.22: nakon uspješnog produkcionog deploya i production acceptance potvrđenih 2026-09-18, te finalnog closeout audita (0 blockera), tok „Podrška ženskom preduzetništvu“ V1 formalno zatvoren. Funkcionalna pravila §14.9 / §18.6.4 KEEP. Status dokumenta ostaje `USVOJEN`. |
| 1.0.18 | 2026-10-29 | KN-PATCH-FS-025 — Prvo čuvanje buduće odluke zaključava ishod, iznos i obrazloženje. Ranija odluka bez vremena zaključavanja ostaje ispravljiva i ne prepisuje se. Iznos se odbija ako bi onemogućio zakonit završetak, uključujući prednost otpočinjanja i postojeći limit od 20% za potvrđeni zeleni ili inovativni bonus. Limiti 10% i 5% se ne uvode. Istovremeni upisi ne mogu zajedno preći budžet. |
| 1.0.19 | 2026-11-04 | Usaglašavanje §10.4 sa commitom `8974e68a`. Poslije uspješnog podnošenja Prigovora aktivni predsjednik nadležne Komisije dobija e-mail, a na kontrolnoj tabli vidi Prigovore u stanju Podnesen. Riješeni Prigovor izlazi iz brojača. Neuspješan e-mail ne poništava Prigovor i ne šalje se ponovo. Član 17, rokovi, stanja Prigovora i postupak odlučivanja nijesu mijenjani. Posebna tehnička specifikacija ŽP nije otvorena. |
| 1.0.20 | 2026-11-08 | ŽP-PM-RANK-01, usklađeno sa KN-BM-003 v1.0.24. §14.6 razdvaja rang-poziciju od redoslijeda prikaza. §14.9 više ne tretira otpočinjanje kao obaveznog primaoca sredstava i ne blokira Predlog ni zatvaranje zbog te prednosti. Ručni zaključak, iznos i finansijske kontrole ostaju. |
| 1.0.21 | 2026-11-08 | ŽP-PM-RANK-01, završna korekcija važećeg teksta. §18.6.4, §14.7, §14.10.3, §14.11, §15.1 i §16.5 više ne daju otpočinjanju prednost pri finansiranju niti zabranjuju podršku razvoju zbog neriješenog otpočinjanja istog ranga. Jednak rang, prikaz otpočinjanja prije razvoja, preskakanje pozicija, ručne odluke i postojeći limiti ostaju. Primjeri ostaju u §14.6. Istorijski red 1.0.20 ostaje. |
| 1.0.22 | 2026-11-08 | ŽP-REZ-01, usklađeno sa KN-BM-003 v1.0.25. §7.10, §7.11, §7.14 i §10.2: Rezime je obavezan za status „Popunjen“ i za konačno podnošenje. Nacrt se može sačuvati bez njega. Tekst od samih razmaka je prazan. Potvrda nedostajućih priloga ne zaobilazi Rezime. Ostali djelovi Obrasca 2 i dalje nijesu uslov predaje. PM i MMSP nijesu dirani. |
| 1.0.23 | 2026-11-09 | ŽP-KOM-11, usklađeno sa KN-BM-003 v1.0.26. §3.4, §3.5, §4.9, §4.10, §13.5, §13.6, §14.1 i §14.6: tuđe ocjene, napomene, zajednički zbir i preliminarna rang-lista čekaju završen prigovorni postupak i pet zaključanih ocjena svih prijava koje tada imaju pravo na bodovanje. Otvoren rok ili neriješen prigovor ne zaustavlja ocjenjivanje ostalih podobnih prijava. Sopstvene ocjene ostaju dostupne. Posebna tehnička specifikacija ŽP nije otvorena. PM i MMSP nijesu dirani. |
| 1.0.24 | 2026-11-09 | ŽP-RANK-01, usklađeno sa KN-BM-003 v1.0.27. §4.10 i §14.6 preciziraju već usvojeno automatsko formiranje: dospjeli upis se izvršava na posljednjoj ocjeni, na konačnoj odluci po prigovoru i na direktnom otvaranju liste. Prikaz koristi sačuvani `ranking_position`, uključujući dijeljene pozicije. Ponovljeno otvaranje i zatvoren konkurs ne prepisuju rezultat. Nema schedulera. Poslovni uslovi iz §4.9 ostaju. PM i MMSP nijesu dirani. |
| 1.0.25 | 2026-12-04 | DK-IDENTITY-INSTITUTIONS-01-R1, usklađeno sa KN-BM-003 v1.0.28. Privatna ustanova pokreće i čuva prijavu kroz kategoriju `ostalo` i Obrazac 1b. Podaci se preuzimaju iz kanonskog identiteta. Pravila kategorije `ostalo` ostaju. Bodovanje i odluke Komisije se ne mijenjaju. |

Napomena:

Ovo poglavlje služi isključivo za evidenciju razvoja dokumenta.

Kod svake naredne verzije dodaje se novi red u tabeli.

Ne mijenjaju se postojeći redovi.

Dokument ima status `USVOJEN`. Nakon formalnog usvajanja, kontrolisane izmjene označavaju se prema `KN-PATCH-FS-{NNN}` i evidentiraju se u `KN-RG-001` tek pri prvoj stvarnoj upotrebi.

**V1 platformski closeout (v1.0.12):** V1 platformski funkcionalni tok za podršku ženskom preduzetništvu je COMPLETE / CLOSED. Status ove specifikacije ostaje `USVOJEN`. Ovaj closeout **ne** uvodi nove funkcionalne zahtjeve. OUT_OF_V1 / van Platforme granice ostaju nepromijenjene. Napomena da dokumentacija nije runtime izvršni izvor ostaje na snazi. Ovaj closeout **ne** znači da je §14.9 (prioritet finansiranja kod jednakih bodova) / §18.6.4 runtime implementiran niti produkcijski prihvaćen.

**ŽP V1 documentation corrective (v1.0.13):** Usklađivanje ACTIVE funkcionalnog teksta sa `KN-BM-003` v1.0.18 i finalnim ŽP V1 runtime-om nakon Patch 1–6. Status dokumenta ostaje `USVOJEN`. Kod nije mijenjan ovim dokumentacionim korakom.

**Patch 9 Article 3 wording (v1.0.14):** Terminologija company eligibility / document labels usklađena sa `KN-BM-003` v1.0.19 i doslovnom formulacijom čl. 3, bez uvođenja same-person enforcementa. Status dokumenta ostaje `USVOJEN`.

**§14.9 / §18.6.4 documentation reconciliation (v1.0.15):** §14.9 i AC §18.6.4 ostaju **USVOJENI / funkcionalno specifikovani** prema `KN-BM-003` §13.6 (**PO USVOJENO**). Runtime implementacija **ne postoji**. Runtime testovi **ne postoje** (TEST GAP). Produkcijski runtime acceptance **nije** izvršen. V1 closeout v1.0.12 **ne** predstavlja runtime acceptance ovog pravila. Status dokumenta ostaje `USVOJEN`. Kod nije mijenjan.

**§14.9 / §18.6.4 runtime closeout (v1.0.16):** §14.9 i AC §18.6.4 ostaju **USVOJENI / funkcionalno specifikovani** prema `KN-BM-003` §13.6 (**PO USVOJENO**, v1.0.21). Runtime implementacija je u kodu (commit `35a0da8` — IMPLEMENTED IN CODE; TESTED LOCALLY; PUSHED TO `origin/main`). Produkcijski runtime acceptance **nije** još izvršen/potvrđen. V1 closeout v1.0.12 i reconciliation v1.0.15 **ne** tumače se kao produkcijski runtime acceptance. Status dokumenta ostaje `USVOJEN`.

**V1 COMPLETE / PRODUCTION ACCEPTED (v1.0.17):** Tok „Podrška ženskom preduzetništvu“ V1 je **COMPLETE / PRODUCTION ACCEPTED** — produkcioni deploy i production acceptance potvrđeni 2026-09-18; finalni closeout audit: 0 blockera. §14.9 / §18.6.4 ostaju **USVOJENI / specifikovani** (`KN-BM-003` v1.0.22). Status dokumenta ostaje `USVOJEN`.

**Važeći opis od v1.0.21:** §14.9 i §18.6.4 više ne propisuju prednost otpočinjanja pri dodjeli sredstava. Napomene v1.0.12–v1.0.17 ostaju istorijski zapisi tadašnjeg stanja.

---

## Svrha dokumenta

Dokument je funkcionalna specifikacija tipa konkursa **Žensko preduzetništvo**. Prevodi usvojena poslovna pravila tog profila u funkcionalno ponašanje Platforme. Nije Business Model i nije Technical Specification.

---

# Status razvoja Functional Specification

| Poglavlje | Status |
|-----------|--------|
| 1. Identitet, svrha i granice | USVOJENO |
| 2. Odnos prema BM / FS / TS | USVOJENO |
| 3. Akteri i ovlašćenja na Platformi | USVOJENO |
| 4. Funkcionalna stanja | USVOJENO |
| 5. Kreiranje i konfiguracija Konkursa | USVOJENO |
| 6. Objavljivanje i rok za Prijave | USVOJENO |
| 7. Prijava Podnositeljke | USVOJENO |
| 8. Privatnost Prijava | USVOJENO |
| 9. Istek roka i pristup Komisije | USVOJENO |
| 10. Prva sjednica, administrativna provjera i Prigovor | USVOJENO |
| 11. Eliminatorni kriterijumi | USVOJENO |
| 12. Druga sjednica i usmeno obrazloženje | USVOJENO |
| 13. Individualno ocjenjivanje | USVOJENO |
| 14. Rang-lista, iznosi i treća sjednica | USVOJENO |
| 15. Predlog Odluke, zatvaranje, arhiva i objava | USVOJENO |
| 16. Funkcionalne zabrane i zaštita poslovnih pravila | USVOJENO |
| 17. V1 granica | USVOJENO |
| 18. Prihvatni kriterijumi | USVOJENO |
| 19. Sljedivost | USVOJENO |

Poglavlja 1–19 su usvojena u svom obuhvatu. Dokument kao cjelina ima status `USVOJEN`. Trenutno nema otvorenih poslovnih pitanja u ovom dokumentu.

---

# Pravila upravljanja dokumentom

1. `KN-FS-003` specificira funkcionalno ponašanje Platforme za tip konkursa Žensko preduzetništvo.
2. Poslovna pravila ostaju u `KN-BM-003` (profil) i `KN-BM-001` (zajednički sloj).
3. Ovaj dokument ne mijenja i ne reinterpretira usvojena poslovna pravila.
4. Postojeća implementacija nije izvor funkcionalnog pravila.
5. Odstupanja implementacije od BM/FS dokumentuju se u tehničkoj/gap analizi, ne u ovom dokumentu kao nova pravila (`docs/METHODOLOGY.md` §3.3).
6. Cursor ima ulogu urednika verzionisanog dokumenta i ne smije samostalno uvoditi poslovna ni funkcionalna pravila van odobrenog dokumentacionog koraka.

---

## Sadržaj

1. Identitet, svrha i granice
2. Odnos prema BM / FS / TS
3. Akteri i ovlašćenja na Platformi
4. Funkcionalna stanja
5. Kreiranje i konfiguracija Konkursa
6. Objavljivanje i rok za Prijave
7. Prijava Podnositeljke
8. Privatnost Prijava
9. Istek roka i pristup Komisije
10. Prva sjednica, administrativna provjera i Prigovor
11. Eliminatorni kriterijumi
12. Druga sjednica i usmeno obrazloženje
13. Individualno ocjenjivanje
14. Rang-lista, iznosi i treća sjednica
15. Predlog Odluke, zatvaranje, arhiva i objava
16. Funkcionalne zabrane i zaštita poslovnih pravila
17. V1 granica
18. Prihvatni kriterijumi
19. Sljedivost

---

# 1. Identitet, svrha i granice

Status poglavlja: USVOJENO

`KN-FS-003` je funkcionalna specifikacija tipa konkursa **Žensko preduzetništvo** u modulu **Konkursi**.

Dokument određuje kako Platforma ostvaruje usvojena poslovna pravila tog profila: koje akcije dozvoljava, kome, u kojoj fazi, sa kojom vidljivošću, kojim validacijama i kojim posljedicama.

Žensko preduzetništvo **nije** zaseban dokumentacioni modul. Pripada namespace-u `KN` (`DK-DS-001` §1).

## 1.1. Izvor istine

Primarni poslovni SSOT ovog profila je `KN-BM-003` v1.0.18.

Zajednički poslovni SSOT modula Konkursi je `KN-BM-001` v0.2.11 (USVOJENO).

`KN-FS-003` **ne** mijenja poslovna pravila. **Ne** izvodi pravila iz trenutnog koda. **Ne** usklađuje poslovni model sa postojećom implementacijom.

Postojeća implementacija može se naknadno auditovati prema ovoj specifikaciji. Odstupanja implementacije pripadaju tehničkoj i gap analizi, ne reinterpretaciji poslovnih pravila.

## 1.2. Granica V1

V1 funkcionalni obuhvat na Platformi završava se **objavljivanjem konačne Odluke**, u skladu sa `KN-BM-003` Poglavljem 15.

Van Platforme u V1 ostaju, osim gdje `KN-BM-003` već eksplicitno drugačije odredi:

* pojedinačna Rješenja;
* pravni lijekovi;
* Ugovori;
* isplata sredstava;
* praćenje realizacije;
* kontrola namjenskog korišćenja;
* naknadne izmjene Odluke zbog odustanka.

Ovo poglavlje **ne** proširuje V1.

## 1.3. Šta ovaj dokument nije

`KN-FS-003` nije:

* poslovni profil;
* tehnička specifikacija;
* opis trenutnog koda;
* UI pixel-level specifikacija;
* izvor pravnih pravila Odluke 027/26.

Tehnička realizacija (modeli, tabele, klase, rute, policies, servisi, storage) ne pripada ovom dokumentu.

---

# 2. Odnos prema BM / FS / TS

Status poglavlja: USVOJENO

Hijerarhija dokumentacije za ovaj profil:

poslovni sloj  
→ `KN-BM-001` (zajednička pravila modula Konkursi)  
→ `KN-BM-003` (poslovna pravila profila Žensko preduzetništvo)

funkcionalni sloj  
→ `KN-FS-003` (ovo dokument)

tehnički sloj  
→ zajednički `KN-TS-001` (NACRT v0.1.0). Novi TS Document ID se ovim dokumentom **ne** uvodi.

## 2.1. Autoritet

* `KN-BM-003` je autoritativan za poslovna pravila specifična za Žensko preduzetništvo.
* `KN-BM-001` je autoritativan za zajednička poslovna pravila modula Konkursi.
* `KN-FS-003` specificira funkcionalno ponašanje Platforme kojim se ta pravila ostvaruju.
* FS može referencirati BM pravila bez nepotrebnog ponavljanja pravnog i poslovnog obrazloženja.
* FS **ne može** preglasati BM.
* TS **ne može** preglasati FS ni BM.
* Postojeći kod **nije** normativni izvor.

Sljedivost: BM → FS → TS → implementacija → testovi, gdje je primjenjivo (`DK-DS-001` §11; `docs/METHODOLOGY.md`).

## 2.2. Odnos prema KN-FS-001

`KN-FS-001` je usvojeni zajednički i konfigurabilni funkcionalni sloj modula Konkursi (USVOJENO v0.2.13).

`KN-FS-003` je profilni funkcionalni sloj tipa konkursa Žensko preduzetništvo.

`KN-FS-003` **ne** pretvara pravila ovog profila u univerzalno ponašanje svih konkursa (`KN-BM-001`, `KN-FS-001` / `KN-FS-00x`).

Zajedničke konfigurabilne sposobnosti ne treba nepotrebno duplirati ovdje ako pripadaju `KN-FS-001`. Postojanje `KN-FS-001` **ne** ovlašćuje ovaj dokument da usvoji zajednička pravila umjesto zajedničkog FS-a, niti da ih izvede iz koda.

`KN-FS-002` ostaje funkcionalni profil konkursa za podršku preduzetništvu mladih. Ovaj dokument ga **ne** mijenja.

---

# 3. Akteri i ovlašćenja na Platformi

Status poglavlja: USVOJENO

Ovo poglavlje određuje **ko** na Platformi koristi funkcije ovog profila. Ne određuje u potpunosti **kada** i **kako**; to pripada Poglavljima 4–18.

Poslovni akter iz `KN-BM-003` **nije** automatski funkcionalni akter ovog dokumenta.

## 3.1. Princip funkcionalnog aktera

Funkcionalni akter je akter koji stvarno obavlja, prima ili kontroliše profilnu funkciju **preko Platforme**.

Poslovni akter iz BM-a postaje funkcionalni akter `KN-FS-003` samo ako ima takvu interakciju u usvojenom V1 profilu.

Ovlašćenja su ograničena fazom Konkursa i usvojenim pravilima `KN-BM-003`. Vidljivost je sama po sebi funkcionalno ovlašćenje.

Odsustvo ovlašćenja znači da akcija ili sadržaj **ne** smiju biti dostupni kroz redovnu interakciju sa Platformom.

Ovo poglavlje ne određuje rute, middleware, policies ni bazu.

## 3.2. Podnositeljka

Funkcionalni akter: **DA**. Osnov: `KN-BM-003` §4.1, §7, §7.1, §9.2.

### Vidljivost

* javni podaci Konkursa;
* sopstvena Prijava, uključujući sopstveno stanje Prijave;
* javna rang-lista, konačna Odluka i drugi javno objavljeni rezultati, kada su objavljeni.

Javni rezultat **nije** kompletna Prijava druge Podnositeljke.

### Radnje

Ovlašćenja zavise od osnovnog funkcionalnog stanja Prijave. Detalj stanja: Poglavlje 4.

**U pripremi**, samo dok rok za prijavu traje:

* uređivati sopstvenu Prijavu;
* obrisati sopstvenu Prijavu;
* podnijeti sopstvenu Prijavu.

**Podnesena:**

* sadržaj više nije izmjenjiv;
* ne može se obrisati;
* ne može se povući;
* ne može se ponovo podnijeti.

Gdje usvojeni tok to predviđa, Podnositeljka podnosi Prigovor Komisiji putem digitalnog servisa (`KN-BM-003` §9.2). Detalj: Poglavlja 4, 10 i 11.

Polja, validacije i forme nisu predmet ovog poglavlja. Detalj: Poglavlja 6–8 i 10.

### Ograničenja

* nema pristup kompletnoj Prijavi druge Podnositeljke;
* ograničenje važi tokom aktivnog Konkursa, evaluacije, nakon zaključenja i nakon arhiviranja;
* arhiviranje samo po sebi ne otvara tuđe Prijave;
* javna rang-lista / konačna Odluka / javni rezultat nisu obrazac Prijave, biznis plan, prilozi ni drugi nejavni dijelovi tuđeg dosijea;
* Podnesena Prijava **nije** izmjenjiva, ni dok rok još traje;
* nakon isteka roka nema uređivanja, podnošenja ni brisanja Prijave.

## 3.3. Administrator Konkursa

Funkcionalni akter: **DA**. Osnov: `KN-BM-003` §4.2, §5, §6, §15.2.

Na Platformi upravlja konkursnim administrativnim radnjama u okviru usvojenih ovlašćenja, uključujući:

* kreiranje i konfiguraciju Konkursa;
* unos zavodnog broja sa pisarnice;
* objavljivanje Konkursa;
* povezivanje Komisije sa Konkursom, gdje to usvojeni tok predviđa;
* objavljivanje na Platformi konačne Odluke koju je prethodno donio Sekretarijat za razvoj preduzetništva, komunalne poslove i saobraćaj.

**Objava na Platformi nije donošenje Odluke.**

Administrator Konkursa objavljuje već donesenu konačnu Odluku. Ne donosi je, ne odobrava je i ne uređuje njen sadržaj. Ne djeluje u ime tog Sekretarijata.

Korekcija elektronskog primjerka prema §15.7.5 **nije** donošenje, izmjena ni zamjena fizički donesene zvanične Odluke.

Detalj kreiranja i objave Konkursa: Poglavlja 5 i 6. Detalj objave konačne Odluke: Poglavlje 15.

Ostali kanali objave koje zahtijeva poslovni/pravni tok ostaju van profilne Platform radnje koja se ovdje specificira.

Administrator Konkursa **ne može** biti član Komisije (`BM-KN-014`).

Administrator Konkursa **nema** ovlašćenje da:

* ocjenjuje biznis planove;
* utvrđuje rang-listu;
* generiše predlog Odluke u ime Komisije niti završava Platform radnju kojom predlog postaje pripremljen za dostavu Sekretarijatu;
* donosi konačnu Odluku;
* odobrava, mijenja, zamjenjuje ili sadržinski uređuje fizički donesenu konačnu Odluku;
* obavlja radnje koje pripadaju predsjedniku Komisije ili Administratoru platforme.

V1 ne uvodi funkcije nakon objave konačne Odluke van `KN-BM-003` Poglavlja 15.

## 3.4. Član Komisije

Funkcionalni akter: **DA**. Osnov: `KN-BM-003` §4.3, §8, §9, §11, §12.

Komisija je kolektivni poslovni akter. Na Platformi pojedinačno djeluju njeni članovi.

Član Komisije:

* **nema** pristup podnesenim Prijavama, biznis planu ni prilozima **prije isteka roka** za prijavljivanje;
* pristupa Prijavama tek kada usvojeni tok to dozvoli, nakon isteka roka;
* učestvuje u pregledu i ocjenjivanju prema `KN-BM-003`;
* unosi sopstvene individualne ocjene, uključujući izmjenjiv **nacrt**;
* vidi samo sopstvene individualne ocjene dok svih pet članova ne završi individualno ocjenjivanje svih biznis planova koji su ušli u pozitivno ocjenjivanje i dok prigovorni postupak konkursa nije završen;
* nakon **završavanja** individualnog ocjenjivanja ne mijenja, ne briše, ne poništava i ne zamjenjuje te ocjene;
* **nema** ovlašćenje za operativne radnje koje BM dodjeljuje predsjedniku Komisije.

Mehanika ocjenjivanja, tajnost i nepromjenjivost razrađuju se u Poglavljima 4 i 13.

Zamjena člana Komisije nema retroaktivno dejstvo (`KN-BM-003` §12.7; ovaj dokument §17.3). Ovo poglavlje **ne** uvodi ovlašćenja zamjene. Nepromjenjivost završene ocjene ostaje.

## 3.5. Predsjednik Komisije

Funkcionalni akter: **DA**. Osnov: `KN-BM-003` §4.3, §8, §9, §12.6, §13.2, §14.

Predsjednik Komisije **jeste** član Komisije.

Pri individualnom ocjenjivanju predsjednik ima:

* ista pravila ocjenjivanja;
* istu težinu;
* ista ograničenja tajnosti;
* **nema** privilegovan uvid u ocjene drugih članova dok svih pet ne završi individualno ocjenjivanje svih biznis planova koji su ušli u pozitivno ocjenjivanje i dok prigovorni postupak konkursa nije završen;
* **nema** ovlašćenje da mijenja ocjenu drugog člana;
* **nema** posebnu ocjenjivačku moć.

Sva ograničenja iz §3.4 važe i za predsjednika.

Dodatne Platform radnje predsjednik izvršava **u ime Komisije**, prema `KN-BM-003` §4.3:

* evidentira rezultat administrativne provjere dokumentacije;
* elektronski unosi dodatne bodove ukoliko ih ima;
* evidentira zaključke, iznose i obrazloženja sa treće sjednice;
* tehnički generiše predlog Odluke u ime Komisije;
* završava Platform radnju kojom predlog postaje pripremljen i evidentiran za dostavu Sekretarijatu za razvoj preduzetništva, komunalne poslove i saobraćaj;
* zatvara Konkurs **nakon** te Platform radnje.

Poslovni generator predloga je **Komisija**. Predsjednik **nije** samostalni donosilac predloga niti konačne Odluke.

Ovaj dokument **ne** uvodi nalog, prijemno sanduče, workflow ni elektronsko odobrenje tog Sekretarijata na Platformi. Dostava predloga Sekretarijatu ostaje poslovna granica. Donošenje konačne Odluke ostaje van Platforme.

Detalj redoslijeda generate → propose → close → archive: Poglavlje 15.

## 3.6. Akteri van profilnog funkcionalnog obuhvata Platforme

### A. Sekretarijat za razvoj preduzetništva, komunalne poslove i saobraćaj

Poslovni akter: **DA** (`KN-BM-003` §4.5, §14, §15).

Profilni funkcionalni akter Platforme: **NE**.

Usvojene poslovne radnje tog Sekretarijata u V1 **ne** obavljaju se kroz profilnu interakciju sa Platformom: imenovanje Komisije, donošenje konačne Odluke, ostali kanali objave van Platforme, Rješenja, ugovori i praćenje.

Ovaj dokument **ne** uvodi ulogu, nalog, ovlašćenja, ekrane, prijemno sanduče ni akcije tog Sekretarijata na Platformi.

Predlog se poslovno dostavlja tom Sekretarijatu van profilnog Platform workflow-a. Sekretarijat donosi konačnu Odluku van Platforme. Objavu već donesene konačne Odluke **na Platformi** vrši Administrator Konkursa (§3.3). Ostali kanali objave ostaju van ove profilne Platform radnje.

Sekretarijat se ne briše iz poslovnog toka.

### B. Administrator platforme

Poslovni / platformski akter: **DA**, prema `KN-BM-001` i `KN-BM-003` §4.4.

Profilni funkcionalni akter `KN-FS-003`: **NE**.

`KN-BM-003` ne dodjeljuje Administratoru platforme nijednu profilnu Platform radnju. Samim postojanjem te uloge ne postaje Administrator Konkursa niti član Komisije.

Opšta platformska administracija ostaje van profilnog funkcionalnog obuhvata. Ovaj dokument **ne** dodjeljuje mu konkursna ovlašćenja.

## 3.7. Matrica funkcionalnih ovlašćenja

Vrijednosti se odnose na redovnu interakciju sa Platformom u ovom profilu. `USLOVNO` znači da važi samo u fazi i pod uslovom koje određuje `KN-BM-003`; detalj faza: Poglavlje 4.

| Akter | Vidi javni Konkurs | Vidi sopstvenu Prijavu | Vidi tuđu kompletnu Prijavu | Kreira / uređuje Prijavu | Administracija Konkursa | Pregled Komisije | Individualno ocjenjivanje | Operativne radnje predsjednika | Objava konačne Odluke na Platformi |
|------|--------------------|------------------------|-----------------------------|--------------------------|-------------------------|------------------|---------------------------|--------------------------------|------------------------------------|
| Podnositeljka | DA | DA | NE | USLOVNO — U pripremi, dok rok traje | NE | NE | NE | NE | NE |
| Administrator Konkursa | DA | NE | NE | NE | DA | NE | NE | NE | DA |
| Član Komisije | DA | NE | USLOVNO — tek nakon isteka roka | NE | NE | USLOVNO — nakon isteka roka | USLOVNO — nacrt od prve sjednice; završavanje tek kada su ocijenjena svih 10 | NE | NE |
| Predsjednik Komisije | DA | NE | USLOVNO — tek nakon isteka roka | NE | NE | USLOVNO — nakon isteka roka | USLOVNO — nacrt od prve sjednice; završavanje tek kada su ocijenjena svih 10 | DA — u ime Komisije | NE |

Sekretarijat za razvoj preduzetništva, komunalne poslove i saobraćaj i Administrator platforme **nijesu** profilni funkcionalni akteri. Nisu u ovoj matrici.

Podnesena Prijava **nije** izmjenjiva, **nije** brisiva i **ne** povlači se. Ne može se ponovo podnijeti.

Konačnu Odluku **donosi** taj Sekretarijat van Platforme. Objavu već donesene konačne Odluke **na Platformi** vrši Administrator Konkursa. Objava nije donošenje.

---

# 4. Funkcionalna stanja

Status poglavlja: USVOJENO

Ovo poglavlje određuje **kada** koje funkcije na Platformi jesu ili nijesu dostupne. Ne razrađuje forme, validacije polja ni tehničku realizaciju.

## 4.1. Princip funkcionalnih stanja

Razlikuju se:

* **poslovni status** — poslovno stanje elementa, kada ga BM ili Odluka prepoznaju;
* **funkcionalno stanje** — stanje potrebno da Platforma kontroliše dostupne funkcije;
* **događaj / međaš** — nešto što se dogodi, a ne mora biti trajno stanje;
* **izvedeni uslov** — utvrđuje se iz podataka, vremena ili završetka radnje, a ne kao zasebno trajno stanje.

Faza procesa **nije** automatski status.

Ovaj dokument **ne** uvodi tehnički katalog statusa. Ne pretvara svaki korak Odluke 027/26 u trajno stanje.

Tehničko čuvanje i enforcement usvojenih pravila pripadaju TS sloju.

## 4.2. Vremenski uslovi Konkursa

Istek roka za prijavu je **izvedeni uslov**. Nije zasebno trajno stanje Konkursa.

Platforma ga utvrđuje na osnovu roka Konkursa (`KN-BM-003` §6, §6.1). Ne uvodi se zakazana promjena statusa kao poslovno pravilo.

Dok rok traje, dozvoljene su samo radnje koje odgovaraju osnovnom stanju Prijave (§4.4).

Nakon isteka roka:

* nema novih izmjena, podnošenja ni brisanja Prijave;
* Komisiji postaje dostupan konkursni tok prema Odluci 027/26 (`KN-BM-003` §8).

## 4.3. Zatvaranje i arhiviranje Konkursa

Zatvaranje Konkursa je **događaj / radnja** predsjednika Komisije, u ime Komisije.

**Arhiviran** je funkcionalno stanje Konkursa.

Kada predsjednik zatvori Konkurs, Platforma ga **odmah i automatski** arhivira.

Nema:

* posebnog dugmeta Arhiviraj;
* ručnog arhiviranja;
* redovnog međustanja „zatvoren, ali nije arhiviran“.

Redoslijed predlaganja i zatvaranja: §4.13 i §4.14.

## 4.4. Osnovna funkcionalna stanja Prijave

Kanonska osnovna stanja Prijave su:

* **U pripremi**;
* **Podnesena**.

Istek roka **nije** dodatno stanje Prijave.

**U pripremi**, samo dok rok za prijavu traje:

* uređivanje: DA;
* brisanje: DA;
* podnošenje: DA.

Nakon isteka roka Prijava **U pripremi** ostaje **U pripremi**. Ostaje sačuvana i samo za pregled. Detalj: §7.17.

**Podnesena** nastaje eksplicitnim podnošenjem. Nakon podnošenja sadržaj je nepromjenjiv.

* uređivanje: NE;
* brisanje: NE;
* povlačenje: NE;
* ponovno podnošenje: NE.

## 4.5. Administrativna provjera i Prigovor

Administrativna provjera i Prigovor **nijesu** osnovno stanje Prijave.

Administrativna potpunost je **eliminatorni kriterijum 1** i evidentira se kao prva stavka Obrasca 3 (`KN-BM-003` §10; Poglavlje 11 ovog dokumenta).

Poslovni ishodi **Potpuna** / **Nepotpuna** odgovaraju odgovoru **Da** / **Ne\*** na toj stavci. Ne uvodi se druga elektronska provjera istog razloga.

Konačni rezultat eliminatorne provjere nastaje potvrdom Obrasca 3 za **sva tri** kriterijuma, ne zasebnom ranijom potvrdom samo kriterijuma 1. Detalj: Poglavlje 11.

Predsjednik Komisije na Platformi, u ime Komisije, evidentira tri eliminatorna kriterijuma na Obrascu 3.

Ako je Prijava odbijena zbog jednog ili više eliminatornih kriterijuma, Komisija je neće dalje razmatrati, osim ako Prigovor bude prihvaćen i nakon odluke Komisije više ne postoji eliminatorni razlog.

**Pravo na Prigovor odnosi se na sva tri eliminatorna kriterijuma.** Prigovor se odnosi na odbijanje Prijave. U okviru Prigovora mogu se osporavati utvrđeni eliminatorni razlozi. Komisija odlučuje o Prigovoru.

Prigovor je zaseban tok:

* **Podnesen**;
* **Prihvaćen**;
* **Odbijen**.

Ako nakon odluke Komisije više ne postoji eliminatorni razlog: Prijava nastavlja dalji tok i omogućava se individualno bodovanje.

Ako nakon odluke Komisije i dalje postoji eliminatorni razlog: Prijava ostaje eliminisana i bodovanje se ne omogućava.

**Prihvaćen** i **Odbijen** su konačni ishodi tog Prigovora. Detalj: §10.4 i Poglavlje 11.

## 4.6. Eliminatorni kriterijumi

Eliminatorni kriterijumi su tri zasebne i eksplicitno vidljive stavke Obrasca 3, redoslijedom **1 → 2 → 3** (`KN-BM-003` §10).

Formulacije stavki:

1. **Dostavljena su sva potrebna dokumenta?** a. Da b. Ne\*
2. **Dostavljen je Izvještaj o realizaciji biznis plana sa Finansijskim izvještajem (Obrasci 4 i 4a) i pratećom dokumentacijom (fakture i izvodi sa banke) za biznis plan koji je u prethodnom periodu finansiran ili djelimično finansiran iz budžeta Opštine?** a. Da b. Ne\*
3. **Biznis plan je vezan za prioritetne oblasti navedene u članu 11 Odluke?** a. Da b. Ne\*

**Da** = nema eliminacije po tom kriterijumu. **Ne\*** = postoji eliminatorni razlog.

Za sva tri kriterijuma **Da** je podrazumijevano označeno.

Utvrđuje i potvrđuje ih **isključivo predsjednik Komisije**. Ostali članovi Komisije vide rezultate, ali ih **ne** mogu mijenjati.

Prolazak: **Da / Da / Da**. Najmanje jedno **Ne\***: Prijava ne prolazi eliminatornu provjeru.

Sam izbor **Ne\*** **nije** trenutak odbijanja. Odbijanje se izvršava pri potvrdi / slanju Obrasca 3. Pri najmanje jednom **Ne\*** predsjednik prije izvršenja odbijanja dobija eksplicitnu potvrdu. Ako odustane, ostaje na Obrascu 3.

Ne uvode se posebne napomene po kriterijumu. Postojeće polje **Ostale napomene / Napomena** ostaje zajedničko. Pri najmanje jednom **Ne\*** Napomena je obavezna prije potvrde odbijanja. Pri **Da / Da / Da** Napomena ostaje u postojećoj ulozi.

Dok nije potvrđeno **Da / Da / Da**, unos bodova **nije** dozvoljen nijednom članu Komisije. Nakon potvrđenog **Da / Da / Da** individualno bodovanje postaje dostupno. Nakon potvrđenog najmanje jednog **Ne\*** Prijava se odbija i bodovanje se ne aktivira.

**Pravo na Prigovor odnosi se na sva tri eliminatorna kriterijuma.**

Osnovno stanje Prijave ostaje **Podnesena**.

Ne uvodi se:

* novo osnovno stanje Eliminisana / Odbijena;
* zaseban Prigovor za svaki kriterijum;
* posebne napomene po kriterijumu.

Funkcionalna razrada: Poglavlje 11.

## 4.7. Obrazac 3 i konačno individualno bodovanje

Obrazac 3 / lista za ocjenjivanje dostupna je Komisiji već od prve sjednice.

Dostupnost Obrasca 3 **nije** isto što i završeno ocjenjivanje i **nije** isto što i otvoren unos bodova.

Dok predsjednik nije potvrdio **Da / Da / Da** za sva tri eliminatorna kriterijuma, član Komisije **ne** može unositi individualne ocjene.

Nakon potvrđenog **Da / Da / Da** član Komisije unosi **konačnu** individualnu ocjenu: svih 10 kriterijuma, cijeli brojevi 1–5, uz eksplicitnu potvrdu da je ocjena konačna.

**Nema nacrta** individualne ocjene. Nema čuvanja djelimičnog unosa radi kasnije izmjene.

Kriterijum 10 — usmeno obrazloženje — ocjenjuje se nakon sprovedenog usmenog obrazloženja biznis plana.

Prije mogućnosti ocjenjivanja kriterijuma 10, individualno ocjenjivanje tog biznis plana **ne može biti završeno**.

## 4.8. Završavanje individualnog ocjenjivanja

Član može završiti individualno ocjenjivanje tek kada su unesene ocjene za svih 10 pozitivnih kriterijuma.

Završavanje je posebna eksplicitna radnja. Traži jasnu potvrdu člana.

Nakon potvrđenog završavanja:

* njegove ocjene postaju nepromjenjive;
* ne mogu se uređivati;
* ne mogu se brisati, resetovati ni zamijeniti.

Obično čuvanje **nije** dostupno: postoji samo konačna predaja uz potvrdu.

Zamjena člana Komisije nema retroaktivno dejstvo (`KN-BM-003` §12.7; ovaj dokument §17.3). Završena individualna ocjena ostaje nepromjenjiva i ostaje vezana za kanonsko mjesto na kojem je završena.

## 4.9. Završetak ukupnog ocjenjivanja i vidljivost rezultata

Dok ukupno ocjenjivanje traje:

* svaki član vidi samo svoje individualne ocjene;
* predsjednik **nema** privilegovan uvid;
* Administrator konkursa, Administrator platforme i Super administrator **nemaju** uvid u tuđe ocjene, prosjeke, zbirne rezultate ni rang-listu;
* činjenica da je član završio svoje ocjenjivanje ne otkriva rezultate drugih.

Ukupno ocjenjivanje je završeno kada **svih pet kanonskih mjesta Komisije** završi individualno ocjenjivanje **svih** biznis planova koji su ušli u pozitivno ocjenjivanje. Potpunost **nije** broj trenutno aktivnih članova.

Međusobni uvid, tuđe napomene, zajednički zbir i preliminarna rang-lista ipak ostaju zatvoreni dok na konkursu postoji otvoren rok za prigovor ili podnesen prigovor o kojem Komisija još nije odlučila. Završetak trenutno podobnih prijava nije dovoljan. Ocjenjivanje tih prijava se ne zaustavlja. Sopstvene sačuvane ocjene i napomene ostaju dostupne. Predsjednik nema raniji uvid. Kada prihvaćen prigovor uvede prijavu u bodovanje, uvid i rang-lista čekaju i njenih pet zaključanih ocjena. Odbijen prigovor tu prijavu ne uvodi u bodovanje.

Tada istovremeno:

* članovima Komisije postaju dostupni kompletni Obrasci 3 za sve ocijenjene biznis planove;
* postaju vidljive konačne individualne ocjene svih članova, prosjeci, dodatni bodovi i konačna ocjena;
* završene ocjene ostaju nepromjenjive;
* automatski se formira preliminarna rang-lista.

Otkrivanje je **globalno** za završeni ciklus ocjenjivanja, ne plan po plan.

Predsjednik elektronski evidentira dodatne bodove.

Konačna ocjena je zbir prosječnih ocjena pozitivnih kriterijuma i dodatnih bodova.

## 4.10. Preliminarna rang-lista

Preliminarna rang-lista automatski nastaje završetkom ukupnog ocjenjivanja i završetkom prigovornog postupka iz §4.9. Dok rok ili neriješen prigovor traje, lista se ne formira i direktan zahtjev je ne otkriva. Kada su ti uslovi već ispunjeni, preskočeni upis se izvršava na zaključavanju posljednje potrebne ocjene, na konačnoj odluci po prigovoru i na direktnom otvaranju liste. Prikaz koristi sačuvani `ranking_position`. Ponovljeno otvaranje ne mijenja već upisane pozicije. Zatvoren i završen konkurs se ne prepisuje. Ne uvodi se scheduler.

Svi bodovani biznis planovi ulaze na preliminarnu rang-listu. Nema odobrenih iznosa.

**30 bodova** je prag koji omogućava dalje odlučivanje o dodjeli:

* **≥ 30** — iznad crte;
* **< 30** — ostaje vidljiv ispod crte.

Planovima ispod 30 sredstva se **ne mogu** dodijeliti. Ne uklanjaju se iz preliminarne rang-liste.

Ne uvodi se sopstveni tie-break. Pravila jednakih bodova primjenjuju se prema čl. 21 kada nastupe propisani uslovi (§4.11).

## 4.11. Treća sjednica i odlučivanje Komisije

Treća sjednica se zakazuje u roku od **7 dana** od održavanja druge sjednice i usmenih intervjua (čl. 20; `KN-BM-003` §13.2).

Planovi **< 30**:

* ostaju na rang-listi ispod crte;
* nad njima nema daljeg postupanja za dodjelu sredstava;
* nema unosa Podržava / Odbija;
* nema dodjele iznosa;
* nema posebnog obrazloženja u ovom koraku.

Planovi **≥ 30**: Komisija utvrđuje **Podržava** ili **Odbija**.

Broj bodova iznad 30 **ne garantuje** podršku. Komisija može odbiti i plan sa ocjenom ≥ 30.

Ako Komisija utvrdi **Odbija**, detaljno obrazloženje je **obavezno**. Platforma ne omogućava završavanje Odbija bez detaljnog obrazloženja.

Predsjednik ne odlučuje kao pojedinac. Na Platformi, u ime Komisije, evidentira zaključak i obrazloženje.

Ako **Podržava**, odobreni iznos je obavezan. Odobreni iznos ne može preći:

* traženi iznos;
* primjenjivu maksimalnu granicu čl. 18, uključujući usvojeno pravilo preklapanja 20% / 10% / 5% (`KN-BM-003` §13.4: pri preklapanju 20% ima prioritet; procenti se ne sabiraju; 20% nije automatski dodijeljeni iznos);
* raspoloživa sredstva.

Ako za sljedeći plan na rang-listi nema dovoljno za puni traženi iznos, Komisija mu može dodijeliti **preostali** raspoloživi iznos. Raspodjela tada ide do utroška sredstava.

Jednaki bodovi — prema §14.6 i §14.9:

* prijave sa istom konačnom ocjenom dijele rang-poziciju, a naredna pozicija preskače zauzeta mjesta;
* u prikazu te grupe otpočinjanje je ispred razvoja;
* taj redoslijed ne mijenja ocjenu ni rang i ne određuje ko mora dobiti sredstva;
* Komisija za svaku prijavu ručno utvrđuje Podržava ili Odbija.

Glasanje se sprovodi na sjednici. Ne uvodi se zaseban elektronski tok glasanja. Predsjednik evidentira ishod Komisije na Platformi.

## 4.12. Konačna rang-lista

Nakon što predsjednik završi unos svih obaveznih podataka utvrđenih na trećoj sjednici, Platforma **automatski** formira konačnu rang-listu.

Planovi < 30 ne zahtijevaju dodatni unos radi njenog završavanja.

Sadržaj najmanje poštuje čl. 21:

* ime i prezime preduzetnice / naziv društva;
* naziv biznis plana;
* broj bodova;
* iznos traženih sredstava;
* iznos odobrenih sredstava;
* potpise svih članova Komisije.

Usvojeni V1 prikaz konačne rang-liste ostaje prezentacioni zahtjev (`KN-BM-003` §13.7): pozicija; naziv; Podnositeljka; tip; ocjena /58; traženi iznos; odobreni iznos; status / ishod; Zaključak Komisije i obrazloženje; lice / datum unosa; obrazloženje.

**Potpisi.** Platforma generiše dokument sa imenima svih članova Komisije i mjestima za njihove potpise. Potpisivanje je **fizički, van Platforme**. Platforma ne simulira elektronski potpis. Ne uvodi se obavezni upload skeniranog potpisanog dokumenta.

## 4.13. Predlog konačne Odluke

Završena konačna rang-lista je osnov za predlog konačne Odluke.

Poslovno predlog utvrđuje **Komisija**. Na Platformi predsjednik Komisije, u ime Komisije, generiše predlog.

Predlog se zasniva na završenom toku i konačnoj rang-listi. Ne smije mijenjati bodove, rang, zaključke ni odobrene iznose.

Predsjednik zatim evidentira predlaganje Sekretarijatu za razvoj preduzetništva, komunalne poslove i saobraćaj.

Taj Sekretarijat **nije** profilni Platform akter. Nema prijemnog sandučeta, approval toka ni elektronskog usvajanja Odluke na Platformi.

Obavezan redoslijed:

konačna rang-lista  
→ generisanje predloga  
→ evidentirano predlaganje Sekretarijatu  
→ tek onda zatvaranje.

## 4.14. Zatvaranje Konkursa i automatsko arhiviranje

Predsjednik može zatvoriti Konkurs tek kada je predlaganje Sekretarijatu evidentirano.

Radnju zatvaranja vrši predsjednik Komisije. Kada zatvori, Platforma Konkurs **odmah automatski** arhivira.

Nema posebne radnje Arhiviraj.

Arhiviranje:

* zaključava konkursni / evaluacioni tok;
* ne otvara privatne Prijave;
* **ne** znači da je Sekretarijat već donio konačnu Odluku.

## 4.15. Konačna Odluka i završetak V1

Sekretarijat za razvoj preduzetništva, komunalne poslove i saobraćaj donosi konačnu Odluku **van Platforme**.

Nakon donošenja, Administrator Konkursa objavljuje **već donesenu** Odluku na Platformi.

Administrator Konkursa ne donosi, ne odobrava i ne mijenja sadržaj fizički donesene Odluke.

Korekcija elektronskog primjerka prema §15.7.5 **nije** izmjena fizički donesene Odluke.

Objava je dozvoljena nad **arhiviranim** Konkursom. To **nije** ponovno otvaranje Konkursa.

Objavljena Odluka je javni rezultat. Ne otvara kompletne Prijave, biznis planove ni nejavne priloge drugih Podnositeljki.

Objavom konačne Odluke završava se V1 funkcionalni tok.

Van V1 ostaju: pojedinačna Rješenja; pravni lijekovi poslije konačne Odluke; Ugovori; isplata; praćenje; kontrola namjene; naknadne izmjene zbog odustanka.

## 4.16. Normativna granica FS-a

`KN-FS-003` digitalizuje važeću Odluku 027/26 i njene sastavne obrasce.

FS **ne** smije „popravljati“ normativni akt dodavanjem novih poslovnih ili normativnih polja.

Ne uvodi se:

* novi normativni kriterijum;
* nova skala;
* novi pravni lijek;
* novo polje Obrasca 3

samo zato što bi tehnički model bio jednostavniji.

Tri usvojene eliminatorne stavke Obrasca 3 iz Poglavlja 11 **nijesu** tehnička dopuna Obrasca. Ostaju usvojena poslovna polja prema `KN-BM-003` §10.

Interni tehnički mehanizmi kojima Platforma sprovodi usvojena pravila pripadaju TS sloju.

---

# 5. Kreiranje i konfiguracija Konkursa

Status poglavlja: USVOJENO

Ovo poglavlje određuje Komisiju u mjeri potrebnoj za konfiguraciju Konkursa, kreiranje konkretne instance i čuvanje / validnost / izmjenu / brisanje te konfiguracije.

Ne određuje mehaniku objave, kanale objave, pravni ili funkcionalni početak roka od 20 dana, ranu javnu vidljivost, automatsko otvaranje ili zatvaranje podnošenja, niti životni ciklus Prijave. To pripada Poglavlju 6, odnosno kasnijim poglavljima.

## 5.1. Komisija u konfiguraciji Konkursa

Komisija postoji **prije** dodjele konkretnom Konkursu. Pri kreiranju / konfiguraciji Konkursa bira se već postojeća odgovarajuća Komisija.

Komisiju formalno imenuje sekretar Sekretarijata za razvoj preduzetništva, komunalne poslove i saobraćaj, Rješenjem (`KN-BM-003` §4.3, §4.5). Administrator Konkursa **ne** imenuje Komisiju putem Platforme. Platforma podržava administrativno evidentiranje / konfiguraciju da bi već imenovana Komisija mogla biti korišćena u konkursnom postupku. Pravni postupak imenovanja se ovim ne redefiniše.

Identifikacioni / konfiguracioni podaci Komisije, bez razrade polje-po-polje, obuhvataju najmanje naziv, godinu i podatke o mandatu.

Mandat Komisije traje **godinu dana** (čl. 6; `KN-BM-003` §4.3). Početak mandata se evidentira. Kraj slijedi iz usvojenog jednogodišnjeg trajanja.

Za ovaj profil Komisija ima **pet članova** u propisanom sastavu prema čl. 6 Odluke 027/26 i `KN-BM-003` §4.3:

1. predsjednik Komisije — predstavnik Opštine Kotor;
2. predstavnik Opštine Kotor iz redova zaposlenih u Sekretarijatu za razvoj preduzetništva, komunalne poslove i saobraćaj, koji je sekretar Komisije;
3. drugi predstavnik Opštine Kotor iz redova zaposlenih u tom Sekretarijatu;
4. predstavnica Udruženja preduzetnica Crne Gore ili strukovnih udruženja, ili biznisa, ili akademske zajednice;
5. predstavnica Ženske političke mreže.

Ovih pet pozicija **nijesu** pet novih platformskih uloga. Funkcionalni akteri ostaju oni iz Poglavlja 3.

Pravno konstituisana Komisija ima pet članova. Čl. 6 ostaje autoritativan.

Administrator Konkursa može sačuvati **nepotpun** zapis Komisije prije nego što su poznati svi podaci o članovima i naknadno dopuniti ostale članove. To je samo nepotpun Platform zapis. **Ne** tumači se kao pravno konstituisana Komisija sa manje od pet članova.

Čuvanje koristi običnu radnju **Sačuvaj komisiju**. Ne uvodi se zasebna radnja ni stanje „Završi evidentiranje“. Platforma utvrđuje potpunost / valjanost iz evidentiranih podataka kada kasnija radnja zahtijeva potpunu Komisiju.

Konkursi se planiraju tako da se njihov postupak završi prije isteka mandata dodijeljene Komisije. Ne uvodi se V1 tok oporavka zbog isteka mandata cijele Komisije tokom aktivnog Konkursa.

## 5.2. Članovi Komisije i pristup

Jedan od dva predstavnika tog Sekretarijata je **sekretar Komisije**. To je funkcija / pozicija unutar sastava Komisije. Ne stvara se zasebna platformska uloga niti dodatno Platform ovlašćenje samo zbog te oznake.

Član Komisije za komisijske funkcije koristi **namjenski nalog člana Komisije**.

Administrator Konkursa uspostavlja taj nalog prema usvojenom toku, uključujući početnu lozinku. Član završava primjenjivi postupak verifikacije / aktivacije emaila i može naknadno izmijeniti lozinku.

Ako isto lice već koristi Platformu u drugoj ulozi / svojstvu, taj drugi nalog se **ne** koristi automatski za rad Komisije. Komisijske funkcije se koriste kroz namjenski nalog člana Komisije.

Isti nalog / lice člana Komisije može učestvovati u uzastopnim Komisijama i u Komisijama različitih tipova konkursa. Ne duplicira se lice zbog novog članstva. Članstvo u konkretnoj Komisiji i nalog / identitet lica **funkcionalno su odvojeni**.

Tehnička realizacija autentikacije nije predmet ovog dokumenta.

Primjenjuje se već usvojeno `BM-KN-014`: Administrator Konkursa ne može biti član Komisije istog Konkursa. Namjenski nalog to ne ukida.

Komisija se može evidentirati, dopuniti i dodijeliti **prije** nego što svaki član verifikuje email. Verifikacija emaila **nije** uslov samo za čuvanje / formiranje zapisa Komisije.

Pojedinačni član mora ispuniti potrebnu verifikaciju / aktivaciju **prije** sopstvenih elektronskih radnji Komisije.

## 5.3. Promjene sastava Komisije

### Zamjenski član

Sekretar Sekretarijata za razvoj preduzetništva, komunalne poslove i saobraćaj može, posebnim aktom, imenovati zamjenskog člana zbog odsustva člana Komisije (čl. 6).

Zamjenski član:

* veže se za člana / poziciju koja se zamjenjuje;
* **nije** šesti redovni član Komisije;
* evidentira se na Platformi nakon što relevantno vanjsko imenovanje već postoji.

Imenovanje zamjene prethodi sjednici / radu u kojem zamjena učestvuje. Administrator Konkursa **ne** imenuje zamjenu tokom sjednice Komisije.

Zamjenski član može se dodati u **bilo kojoj** tački postupka kada se potreba ukaže. To **nije** zamjena cijele Komisije.

Za funkcionalnu istoriju:

* već završene radnje ostaju pripisane članu koji ih je izvršio;
* zamjena obavlja primjenjive **naknadne** radnje zamijenjene pozicije;
* istorijske radnje se ne prepisuju, ne ponavljaju i ne pripisuju zamjeni.

### Prestanak mandata člana i novi član

Ako mandat pojedinačnog člana prestane prije isteka mandata Komisije:

* bivši član i njegove istorijske radnje ostaju sačuvani;
* bivši član se ne prepisuje;
* novi imenovani član zauzima relevantnu poziciju za **naknadni** rad;
* mandat novog člana traje do isteka mandata Komisije.

Izmjena pojedinačnog člana **ne** stvara novu Komisiju.

Platforma može evidentirati primjenjivi prestanak članstva prema čl. 7–10. Pravni postupak razrješenja / imenovanja odvija se van Platforme. Ne uvode se dodatne automatske pravne posljedice. Ne uvodi se novo automatsko zabranjujuće pravilo mimo onoga što je već kanonski uspostavljeno.

Završena individualna ocjena prethodnog člana ostaje važeća ocjena tog člana. Zamjenski član je **ne** može mijenjati. Dejstvo zamjene: `KN-BM-003` §12.7; ovaj dokument §17.3.

Sastav i istorija Komisije moraju omogućiti utvrđivanje ko je u relevantnom trenutku zauzimao koju poziciju i izvršio relevantne radnje Komisije.

### Uređivanje i brisanje Komisije

Dok se podaci Komisije još pripremaju, Administrator Konkursa može dopuniti nedostajuće podatke o članovima i ispraviti pogrešne podatke. Ispravka koja ne mijenja identitet člana niti stvarno članstvo ostaje obična korekcija.

Komisija koja još nije istorijski korišćena može se i dalje uređivati. Ako izmjena učini Komisiju nepotpunom, nije dostupna za radnju koja zahtijeva potpunu Komisiju dok se ponovo ne dopuni.

Kada istorijsko učešće Komisije već postoji, stvarna izmjena sastava **ne** vrši se prostim prepisivanjem jednog lica drugim. Koristi se usvojeni tok zamjenskog člana / prestanka mandata / novog člana.

Neiskorišćena Komisija može se obrisati.

Komisija koja je učestvovala u postupku Konkursa **ne** briše se.

Istek mandata **nije** brisanje.

Brisanje neiskorišćene Komisije **ne** briše ponovo upotrebljiv identitet / nalog člana Komisije.

## 5.4. Dodjela Komisije Konkursu

Ista Komisija koristi se za isti tip konkursa dok njen mandat traje. Ista konkretna Komisija može služiti više konkretnih Konkursa odgovarajućeg tipa tokom mandata, tamo gdje profil to dozvoljava, uključujući drugi Konkurs tog tipa (`KN-BM-003` §13.8).

Lice može zasebno učestvovati u različitim Komisijama, uključujući Komisije različitih tipova konkursa.

Pri konfiguraciji Konkursa Administrator Konkursa **može** izabrati postojeću odgovarajuću Komisiju. Dodjela **nije** obavezna pri kreiranju niti pri objavi. Dodjela ne stvara novu Komisiju i ne stvara nova članstva.

Komisija mora ispuniti usvojene uslove potpunosti / valjanosti potrebne za stvarno sprovođenje Konkursa. Ti uslovi su usvojeni u `KN-BM-003` §4.3: pet članova, od kojih je jedan predsjednik Komisije. Ne uvode se drugačiji broj članova, pozicije, sastav ni uslovi podobnosti.

Član koji nije završio potrebnu verifikaciju naloga ne može obavljati sopstvene elektronske radnje Komisije. To samo po sebi **ne** znači da zapis Komisije ne može postojati ili biti dodijeljen.

Do isteka roka za podnošenje Prijava Administrator Konkursa može:

* dodijeliti Komisiju već objavljenom Konkursu;
* zamijeniti cijelu dodijeljenu Komisiju **drugom potpunom i valjanom** Komisijom.

Nakon isteka roka obična zamjena cijele dodijeljene Komisije **nije** dozvoljena. Ako Komisija nedostaje ili nije potpuna i valjana, Administrator je dodjeljuje ili dopunjuje; to **nije** obična zamjena cijele već dodijeljene Komisije.

Naknadne izmjene pojedinih lica idu usvojenim tokovima zamjenskog člana / prestanka mandata / novog člana. To **nije** zamjena same Komisije.

Granica obične zamjene cijele Komisije je **istek roka za Prijave**, ne objava. Mehanika objave i isteka roka pripada Poglavlju 6, odnosno Poglavlju 9.

## 5.5. Kreiranje i konfiguracija instance Konkursa

Administrator Konkursa kreira konkretnu godišnju instancu Konkursa za izabrani tip. Tip određuje primjenjivi poslovni / funkcionalni profil. Za Žensko preduzetništvo to je `KN-BM-003` / `KN-FS-003`.

Gdje pravila profila dozvoljavaju, u istoj godini može postojati više konkretnih Konkursa istog tipa. Drugi Javni konkurs je **zasebna instanca**. Nije ponovno otvaranje prvog Konkursa.

Obični konfiguracioni podaci, bez razrade polje-po-polje, obuhvataju najmanje:

* naziv;
* opis;
* tip Konkursa;
* godinu;
* broj Konkursa;
* ukupan budžet;
* datum početka;
* dodijeljenu Komisiju.

**Broj Konkursa nije automatski redni broj.** To je zavodni broj koji Administrator Konkursa dobija sa pisarnice i unosi na Platformi (`KN-BM-003` §5).

Postojeća sirova HTML implementacija opisa **nije** normativna. Informativni tekst smije se zahtijevati bez propisivanja sirovog HTML uređivanja.

Svaka konkretna instanca ima sopstveni ukupan raspoloživi budžet. Ako je drugi Javni konkurs dozvoljen jer sredstva ostaju, to je zasebna instanca sa sopstvenim raspoloživim iznosom. Nije ponovno otvaranje prvog Konkursa.

Za ovaj profil usvojeno trajanje roka za prijavu je **20 dana** (`KN-BM-003` §6; čl. 5 i čl. 13). Na nivou konfiguracije ovog poglavlja:

* Administrator evidentira relevantnu konfiguraciju datuma početka;
* odgovarajuća vrijednost kraja roka može se izvesti iz propisanog trajanja od 20 dana;
* trajanje od 20 dana **nije** proizvoljno trajanje koje Administrator konfigurira za ovaj profil.

Ovo poglavlje **ne** određuje događaj koji pravno ili funkcionalno pokreće rok od 20 dana, niti učinak isteka roka na Prijave. To pripada Poglavlju 6.

## 5.6. Čuvanje i validnost konfiguracije

**Sačuvaj konkurs** čuva konfiguraciju Konkursa. Čuvanje **nije** objava.

Sačuvani neobjavljeni Konkurs može se i dalje uređivati.

Ne uvodi se zasebna radnja ni stanje „Završi konfiguraciju“.

Model konfiguracije: **Sačuvaj** → uređivanje dok je dozvoljeno → ostala konfiguracija mora biti valjana / potpuna prije nego što smije preći u objavu. **Dodijeljena Komisija nije uslov objave.** Objava može uslijediti bez dodijeljene Komisije.

Ovo poglavlje ne određuje kako objava funkcioniše. Mehanika objave pripada Poglavlju 6.

## 5.7. Izmjene i brisanje

Dok Konkurs nije objavljen, konfiguracija se može uređivati u skladu sa usvojenim pravilima ovog poglavlja.

Nakon objave, obično uređivanje **ne smije** mijenjati suštinsku konfiguraciju / uslove Konkursa. To obuhvata zaštićene dimenzije:

* tip Konkursa;
* godinu;
* raspoloživi budžet;
* konfiguraciju vezanu za rok.

Dodijeljena Komisija **nije** zaštićena dimenzija od trenutka objave. Obična zamjena cijele Komisije ostaje dozvoljena do isteka roka za Prijave, prema §5.4.

Čisto informativne korekcije ostaju moguće ako ne mijenjaju uslove Konkursa. Ne uvodi se novi pravni tok izmjene Javnog konkursa.

Objava se ovdje koristi **samo** kao granica izmjenjivosti ostale suštinske konfiguracije, osim dodjele Komisije.

Neobjavljeni Konkurs bez relevantnog istorijskog učešća može se obrisati.

Nakon objave obično brisanje **nije** dozvoljeno.

Arhiviranje **nije** brisanje. Kasniji tok arhiviranja nije predmet ovog poglavlja, osim te razlike.

---


# 6. Objavljivanje i rok za Prijave

Status poglavlja: USVOJENO

Ovo poglavlje određuje objavljivanje Konkursa na Platformi i rok za podnošenje Prijava.

## 6.1. Uslovi i radnja objavljivanja

Konkurs se može objaviti samo kada je njegova ostala konfiguracija potpuna i valjana prema pravilima profila Žensko preduzetništvo.

**Dodijeljena Komisija nije uslov objave.** Konkurs **može** biti objavljen bez dodijeljene Komisije. Odsustvo Komisije **ne** odgađa rok za Prijave.

Čuvanje i objavljivanje su **zasebne** radnje.

**Sačuvaj konkurs** **ne** objavljuje Konkurs.

Objavljivanje je zasebna radnja **Administratora Konkursa**.

Prije objave Platforma provjerava obavezne uslove objave. Ako uslovi nijesu ispunjeni, objava se **odbija** i Administratoru Konkursa se prikazuje šta nedostaje.

Objavom Konkurs prelazi:

**Nacrt → Objavljen.**

## 6.2. Početak i trajanje roka za Prijave

Objavljivanje **pokreće** rok za podnošenje Prijava.

Odsustvo dodijeljene Komisije **ne** odgađa početak ni trajanje ovog roka.

Datum objave je istovremeno datum početka roka za prijavu.

Za Žensko preduzetništvo rok za prijavu traje **20 kalendarskih dana**, računajući od datuma objave.

20 dana **ne** tumači se kao 480 sati od tačnog časa objave.

Rok ističe **23:59:59** posljednjeg kalendarskog dana.

Administrator Konkursa **ne** može običnim upravljanjem Konkursom proizvoljno skratiti niti produžiti propisanih 20 dana.

Nema zasebnog razdoblja u kojem je Konkurs objavljen, a podnošenje Prijava još nije počelo.

## 6.3. Kanali objavljivanja

Platforma omogućava objavu Konkursa na Digital Kotoru.

Objava / oglašavanje putem ostalih kanala koje propisuju relevantni akti odvija se **van Platforme**.

Platforma te vanjske kanale **ne** vodi i **ne** automatizuje.

Objava na Platformi **sama po sebi ne potvrđuje** da je objava kroz sve ostale propisane kanale izvršena.

## 6.4. Prikaz objavljenog Konkursa i roka

Nakon objave status Konkursa je **Objavljen**.

Prikaz objavljenog Konkursa sadrži:

* Status;
* Budžet;
* Komisija;
* Rok za prijave;
* Datum objave;
* Datum početka;
* Datum isteka roka za prijavu;
* Preostalo vremena;
* Opis konkursa;
* informativni blok o roku za prijavu, sa preostalim danima i datumom / vremenom isteka.

U odnosu na Nacrt, objava uspostavlja i prikazuje konkretne vremenske podatke o početku i isteku roka za prijavu.

Tokom cijelog roka za prijavu Konkurs ostaje **Objavljen**.

## 6.5. Istek roka za Prijave

U **23:59:59** posljednjeg dana roka za prijavu, rok za podnošenje Prijava prestaje.

Od tog trenutka Platforma **automatski** sprečava podnošenje novih Prijava.

Za prestanak podnošenja **nije** potrebna radnja Administratora Konkursa.

Platforma više **ne** prikazuje aktivnu vrijednost preostalog vremena za podnošenje Prijava. Prikazuje:

**ISTEKLO**

Istek roka za prijavu **ne** mijenja status Konkursa. Konkurs ostaje **Objavljen**.

Pristup Komisije nakon isteka roka za prijavu: Poglavlje 9 — Istek roka i pristup Komisije.

Kasniji tok Konkursa, uključujući rok za odlučivanje / zatvaranje, zatvaranje i Arhivu: Poglavlje 15 — Predlog Odluke, zatvaranje, arhiva i objava.

---

# 7. Prijava Podnositeljke

Status poglavlja: USVOJENO

Ovo poglavlje određuje tok Prijave sa strane Podnositeljke: nastanak, popunjavanje Obrazaca 1a / 1b i Obrasca 2, prateću dokumentaciju, podnošenje, zaključavanje i brisanje.

Ne određuje pristup Komisije, administrativnu provjeru, Prigovor, ocjenjivanje, rangiranje ni Odluku. Ti tokovi pripadaju Poglavljima 8–15.

Osnov: `KN-BM-003` §4.1, §7; čl. 13 i čl. 18 Odluke 027/26.

## 7.1. Nastanak Prijave

Podnositeljka može započeti Prijavu samo za Konkurs u stanju **Objavljen**, dok rok za prijavu traje.

Prijava pripada jednoj konkretnoj Podnositeljki i jednom konkretnom Konkursu. Ne može se prenijeti na drugu Podnositeljku niti na drugi Konkurs.

Nova Prijava se ne može započeti nakon isteka roka za prijavu.

Nakon izbora faze biznisa i radnje **Prijavi se na konkurs** počinje tok Prijave Podnositeljke.

Ovo poglavlje ne propisuje trenutak tehničkog nastanka zapisa niti ponašanje baze podataka.

## 7.2. Jedna Prijava po konkretnom Konkursu

Za jedan konkretni Konkurs jedna Podnositeljka može imati najviše jednu postojeću Prijavu (`KN-BM-003` §7; čl. 18).

Ako Prijava već postoji, Platforma nastavlja tu Prijavu. Ne stvara drugu Prijavu za isti konkretni Konkurs.

Pravilo važi nezavisno za svaku konkretnu instancu Konkursa.

Izuzetak: ako se Prijava u stanju **U pripremi** obriše dok je brisanje još dozvoljeno (§7.18), Prijava tada ne postoji. Podnositeljka može započeti novu Prijavu za isti konkretni Konkurs dok rok za prijavu još traje.

## 7.3. Čuvanje tokom popunjavanja

Prijava se može popunjavati kroz više sesija.

Čuvanje nepotpunog sadržaja:

* **nije** konačno podnošenje;
* čuva unesene podatke Podnositeljke;
* omogućava nastavak dok rok za prijavu traje.

Ne uvodi se dodatna opšta kapija „podobnosti za podnošenje“ mimo uslova iz §7.14.

Razlikuju se:

* stanje Prijave: **U pripremi** / **Podnesena**;
* poslovno stanje popunjenosti pojedinačnog Obrasca: **Nacrt** / **Popunjen**.

Prijava u toku popunjavanja, prije uspješnog podnošenja, jeste **U pripremi**. Prijava **nije** Nacrt.

## 7.4. Identitet, registrovanost biznisa, oblik prijave i faza biznisa

U toku Prijave Platforma razlikuje četiri činjenice. Nijesu sinonimi.

**Kanonski identitet** dolazi sa Platforme. Odgovara na pitanje ko je korisnik danas. Podnositeljka ga **ne** bira ručno unutar Prijave. KN ga **ne** redefiniše i **ne** mijenja. Planirani oblik poslovanja **nije** novi kanonski identitet.

**Registrovanost biznisa** odgovara na pitanje: da li imate registrovan biznis? Vrijednosti su **DA** i **NE**. To **nije** kanonski identitet. To **nije** oblik Obrasca 1. To **nije** faza biznisa. Oblik prijave **ne** dokazuje da registrovan biznis postoji.

**Postojeći ili planirani oblik** određuje tok Obrasca 1. To **nije** kanonski identitet:

* fizičko lice bez registrovane djelatnosti koje planira Preduzetnika → **Obrazac 1a**;
* fizičko lice bez registrovane djelatnosti koje planira privredno društvo OD / KD / AD / DOO → **Obrazac 1b**;
* postojeća Preduzetnica → **Obrazac 1a**;
* postojeće privredno društvo OD / KD / AD / DOO → **Obrazac 1b**.

Izbor je jednokratan i zaključan za Prijavu. `ostalo` **nije** novi V1 korisnički tip.

**Faza biznisa** ima vrijednosti **Započinjanje** i **Razvoj**.

Mapiranje za **nove** Prijave:

* postojeća Preduzetnica (kanonski identitet fizičkog lica / Preduzetnik; registrovan biznis = DA) → `applicant_type` = `preduzetnica` → Obrazac 1a;
* postojeće DOO (kanonski identitet pravnog lica / DOO; registrovan biznis = DA) → `applicant_type` = `doo` → Obrazac 1b;
* fizičko lice bez registrovanog biznisa (registrovanost = NE) → bira **planiram registraciju kao Preduzetnik** → `applicant_type` = `fizicko_lice` → Obrazac 1a, ili **planiram osnivanje privrednog društva** OD / KD / AD / DOO → Obrazac 1b, `is_registered` = false. Kanonski identitet ostaje fizičko lice.
* postojeće privredno društvo OD / KD / AD / DOO → Obrazac 1b; konkretni oblik dolazi iz kanonskog identiteta i zaključan je.

`fizicko_lice` je živi V1 `applicant_type`. **Nije** samo istorijska vrijednost.

Izbor tipa i planiranog oblika je zaključan za tu Prijavu. `ostalo` **nije** novi V1 korisnički tip.

Podnositeljka bira fazu biznisa, uz sljedeće ograničenje:

* neregistrovani biznis → dozvoljeno je samo **Započinjanje**; Razvoj se **ne** nudi;
* registrovani biznis → Podnositeljka bira **Započinjanje** ili **Razvoj** prema jednogodišnjem kriterijumu: biznis nije stariji od jedne godine u trenutku raspisivanja Konkursa → Započinjanje; biznis je stariji od jedne godine u trenutku raspisivanja Konkursa → Razvoj.

Platforma V1 **ne** uvodi datum registracije radi automatskog određivanja faze, **ne** računa automatski starost biznisa i **ne** određuje fazu iz CRPS evidencije. Fazu deklarira Podnositeljka. Komisija u postupku provjerava ispunjenost kriterijuma.

Identitet, registrovanost, oblik i faza određuju:

* primjenjivi tok Prijave;
* primjenjivi Obrazac 1a ili 1b;
* primjenjivi skup prateće dokumentacije prema čl. 13 (§7.13).

Nakon izbora, faza biznisa je zaključana za tu Prijavu.

Nakon izbora, postojeći ili planirani oblik je zaključan za tu Prijavu.

Kanonski identitet ostaje zaključan.

Registrovanost biznisa ostaje ista činjenica u Obrascu 1 i Obrascu 2 (§7.10).

Za runtime oznaku oblika toka na **novim** Prijavama, `applicant_type` predstavlja oblik toka Obrasca 1 (`fizicko_lice` / `preduzetnica` / `doo`). **Ne** predstavlja dokaz registrovanosti. **Ne** zamjenjuje kanonski identitet. `is_registered` se izvodi iz kanonskog identiteta, ne iz zahtjeva. Istorijski završeni snimci: §7.19.

Ne uvodi se oblik toka van navedenog mapiranja za nove Prijave.

## 7.5. Zajedničko ponašanje Obrasca 1a i Obrasca 1b

Platforma otvara Obrazac 1a ili Obrazac 1b prema postojećem ili planiranom obliku poslovanja, ne prema samom tipu naloga kao jedinom pravilu:

* postojeća Preduzetnica → Obrazac 1a;
* postojeće privredno društvo OD / KD / AD / DOO → Obrazac 1b;
* fizičko lice bez registrovanog biznisa → planirani Preduzetnik → Obrazac 1a; planirano društvo OD / KD / AD / DOO → Obrazac 1b.

Poznati podaci profila se automatski popunjavaju.

Faza biznisa se prenosi automatski.

Podatke koji nijesu dostupni iz profila unosi Podnositeljka.

Automatski popunjeni podaci su **početne** vrijednosti.

**JMBG:**

* automatski se popunjava;
* zaključan je.

Ostali usvojeni automatski popunjeni podaci Obrasca su izmjenjivi za konkretnu Prijavu, osim ako su izričito zaključani.

Izmjena podataka Obrasca:

* mijenja konkretnu Prijavu;
* **ne** mijenja profil na Platformi.

Kanonski identitet: zaključan.

Postojeći ili planirani oblik: zaključan nakon izbora.

Faza biznisa: zaključana.

Sačuvane vrijednosti Obrasca postaju podaci konkretne Prijave.

Naknadne izmjene profila **ne** mijenjaju automatski već sačuvane podatke Prijave.

CRPS, PIB, kontaktni podaci, Adresa i Sjedište društva, kada su sačuvani, pripadaju toj Prijavi. Nisu živi prikaz trenutnog profila.

## 7.6. Stanje popunjenosti Obrasca 1a / 1b

Svaki Obrazac 1a / 1b ima poslovna stanja popunjenosti:

* **Nacrt**;
* **Popunjen**.

Ako obavezna polja ili obavezna izjava o istinitosti nijesu potpuni, Obrazac je **Nacrt**.

Kada su sva obavezna / primjenjiva polja i obavezna izjava potpuni, Obrazac je **Popunjen**.

**Popunjen** Obrazac **ne** znači da je Prijava **Podnesena**.

Ne zahtijeva se posebna implementacija statusa u bazi podataka za popunjenost Obrasca.

Obavezna izjava:

*Kao podnositeljka prijave pod punom materijalnom i krivičnom odgovornošću izjavljujem da su gore navedeni podaci istiniti.*

## 7.7. Obrazac 1a – preduzetnica

Obrazac 1a – preduzetnica primjenjuje se na:

* postojeću / registrovanu Preduzetnicu;
* fizičko lice bez registrovanog biznisa u podrazumijevanom toku (`fizicko_lice`) koje planira registraciju preduzetnice.

Uvijek obavezno:

* Naziv biznis plana;
* Ime i prezime;
* JMBG;
* Kontakt telefon;
* Adresa;
* E-mail;
* Oblast u kojoj planira realizaciju biznis plana;
* Faza biznisa;
* izjava o istinitosti (§7.6).

Izmjenjivost:

* Naziv biznis plana: izmjenjiv;
* Ime i prezime: automatski popunjeno, izmjenjivo;
* JMBG: automatski popunjen, zaključan;
* Kontakt telefon: automatski popunjen, izmjenjiv;
* Adresa: automatski popunjena, izmjenjiva;
* E-mail: automatski popunjen, izmjenjiv;
* Oblast realizacije: izmjenjiva;
* Faza biznisa: prenesena iz prethodnog izbora, zaključana.

Nijesu bezuslovno obavezni dok registrovani biznis ne postoji.

Ako je `is_registered` = DA:

* Oblik registracije je zaključan i obavezan;
* Broj registracije u CRPS se **prikazuje** i **obavezan** je za **Popunjen** i konačno čuvanje;
* PIB se **prikazuje** i **obavezan** je za **Popunjen** i konačno čuvanje.

Ako je `is_registered` = NE:

* CRPS se **ne prikazuje** i **nije** obavezan;
* PIB se **ne prikazuje** i **nije** obavezan.

Nacrt smije ostati nepotpun. CRPS i PIB se **ne** zahtijevaju samo da bi se sačuvao Nacrt.

Opcioni podaci trenutnog digitalnog Obrasca, **samo ako je** `is_registered` = DA:

* Broj računa;
* PDV broj;
* Website.

Ako je `is_registered` = NE, sekcija „Dodatni podaci“ **nije primjenjiva** i **ne prikazuje se**. Isto pravilo važi za Obrazac 1a i Obrazac 1b.

Kanonski identitet: izveden iz naloga; ne bira se ručno. To **ne** zabranjuje fizičkom licu bez registrovanog biznisa da umjesto podrazumijevanog Obrasca 1a izabere planirano osnivanje DOO i Obrazac 1b.

## 7.8. Obrazac 1b – privredno društvo

Obrazac 1b – privredno društvo primjenjuje se na:

* postojeće / registrovano privredno društvo (OD / KD / AD / DOO);
* fizičko lice bez registrovanog biznisa koje planira osnivanje privrednog društva (`doo` + `is_registered` = false).

Kanonski identitet pravnog lica / DOO **ne** dokazuje sam po sebi da je formalna registracija društva već izvršena. Registrovanost biznisa ostaje zasebna činjenica (§7.4).

Uvijek obavezno i izmjenjivo:

* Naziv biznis plana;
* Ime i prezime podnositeljke prijave;
* Kontakt telefon;
* Adresa;
* E-mail;
* Oblast realizacije biznis plana.

Automatsko popunjavanje gdje podaci Platforme postoje.

Uvijek obavezno i zaključano:

* JMBG;
* kanonski identitet;
* postojeći ili planirani oblik;
* Faza biznisa.

Obavezna je izjava o istinitosti (§7.6).

Ako registrovani biznis postoji, postaju primjenjiva / obavezna:

* Oblik registracije;
* Broj registracije u CRPS;
* Ime i prezime osnivačice/osnivačica;
* Ime i prezime izvršne direktorice;
* Sjedište društva;
* PIB.

CRPS i PIB se tada **prikazuju** i **obavezni** su za **Popunjen** i konačno čuvanje. Ako registrovani biznis ne postoji, CRPS i PIB se **ne prikazuju** i **nijesu** obavezni.

**Adresa** i **Sjedište društva** nijesu ista stavka i **ne** tretiraju se automatski kao ista vrijednost.

* Adresa = kontaktna adresa podnositeljke na konkretnoj Prijavi.
* Sjedište društva = registrovano sjedište društva na konkretnoj Prijavi.

Kanonski / profilni adresni podatak smije biti **početna** vrijednost samo za **Adresu**. **Ne** postaje automatski Sjedište društva. Sjedište je zaseban unos Prijave za registrovani 1b.

Vrijednosti izvedene iz zaključanog identiteta ostaju zaključane gdje je to primjenjivo. Ostali konkretni podaci Prijave uređuju se prema §7.5.

Opciono, **samo ako je** `is_registered` = DA:

* Broj računa;
* PDV broj;
* Website.

Ako je `is_registered` = NE, sekcija „Dodatni podaci“ **nije primjenjiva** i **ne prikazuje se**.

Ako registrovani biznis ne postoji, odsustvo polja registracije **ne** sprečava da Obrazac 1b postane **Popunjen**.

## 7.9. Prelazak na Obrazac 2

Redovni tok Podnositeljke dozvoljava prelazak na Obrazac 2 tek kada je odgovarajući Obrazac 1a / 1b **Popunjen**.

Obrazac 1a / 1b u stanju **Nacrt**:

* može se sačuvati;
* ne dozvoljava redovni prelazak na Obrazac 2.

Otvaranje Obrasca 2:

* **nije** podnošenje Prijave;
* stvara ili nastavlja Obrazac 2 koji pripada istoj konkretnoj Prijavi.

Jedna Prijava ima jedan Obrazac 2.

## 7.10. Obrazac 2 — tehnička kompletnost

Obrazac 2 ima poslovna stanja popunjenosti:

* **Nacrt**;
* **Popunjen**.

**Q1 — Naziv biznis ideje**

* obavezno;
* početno se preuzima iz sačuvanog Obrasca 1a / 1b, polje *Naziv biznis plana*;
* izmjenjivo unutar Obrasca 2;
* izmjena vrijednosti u Obrascu 2 ne mijenja Obrazac 1a / 1b.

**Q2 — Podaci Podnositeljke**

Obavezno:

* ime;
* JMBG;
* adresa;
* telefon;
* e-mail.

Izvor: sačuvana konkretna Prijava, **ne** živi profil.

Izmjenjivo u Obrascu 2:

* ime;
* adresa;
* telefon;
* e-mail.

Zaključano:

* JMBG.

Izmjene utiču samo na Obrazac 2.

**Q3 — Da li imate registrovan biznis?**

* obavezno;
* predstavlja **istu** poslovnu činjenicu kao registrovanost utvrđena u toku Prijave (§7.4);
* vrijednost se prenosi iz Prijave;
* automatski je prikazana;
* zaključana je u Obrascu 2;
* **nije** drugi, nezavisni korisnički izbor.

Ako je odgovor DA, blok registrovanog biznisa postaje primjenjiv.

Ako je odgovor NE, polja registrovanog biznisa nijesu obavezna. Neregistrovana podnositeljka prijave bira planirani oblik obavljanja djelatnosti (preduzetnica ili privredno društvo) u skladu sa tokom Prijave.

**Napomena za neregistrovanu podnositeljku (registracija prije ugovora):** Ukoliko podnositeljka prijave u trenutku podnošenja prijave nema registrovanu djelatnost, a sredstva joj budu odobrena, dužna je da prije zaključenja ugovora o dodjeli sredstava:

* izvrši registraciju preduzetnice; ili
* osnuje i registruje privredno društvo,

u skladu sa oblikom obavljanja djelatnosti navedenim u prijavi, i dostavi:

* dokaz registracije kod nadležnog organa;
* dokaz poreske registracije;
* dokaz o otvorenom poslovnom računu.

**Q4 — trgovački / naziv subjekta**

Kanonski TARGET label (`KN-BM-003` §7):

„Ime i prezime preduzetnice i trgovački naziv za oblik registracije ‘Preduzetnik’, odnosno naziv privrednog društva:“

Ostala polja bloka registrovanog / planiranog biznisa:

* prenose se iz Obrasca 1a / 1b gdje postoje;
* obaveznost prati primjenjiva pravila Obrasca 1a / 1b;
* izmjenjivo, osim vrijednosti koje su već određene kao zaključane;
* izmjene u Obrascu 2 ne mijenjaju Obrazac 1a / 1b niti profil.

Elektronski Obrazac 2 **ne** zahtijeva polje Potpis niti papirni footer kao platformsku funkcionalnost.

**Q5 — Rezime**

* obavezno za status „Popunjen“ i za konačno podnošenje;
* unosi ga Podnositeljka;
* izmjenjivo do konačnog podnošenja;
* prazan tekst i tekst od samih razmaka nisu popunjen Rezime;
* nacrt se može sačuvati bez Rezimea;
* obaveznost Rezimea ne čini ostale djelove Obrasca 2 obaveznim za konačno podnošenje.

**Napomena o finansijama**

Obavezna potvrda:

*Potvrđujem da sam pročitala napomenu*

Ta potvrda je dio tehničke kompletnosti Obrasca 2.

Tehničko polje implementacije, samo radi sljedivosti: `finances_notice_confirmed`.

**Ostali sadržaj biznis plana**

Ostala suštinska / bodovana pitanja **nijesu** pojedinačno obavezna za tehničku kompletnost Obrasca 2.

Neodgovorena suštinska / bodovana pitanja sama po sebi **ne** sprečavaju da Obrazac 2 postane **Popunjen**.

Prije konačnog podnošenja Platforma može upozoriti Podnositeljku da suštinski sadržaj biznis plana nije potpun i da to može uticati na ocjenjivanje.

Ovo poglavlje **ne** određuje posljedice ocjenjivanja ni ponašanje Komisije.

Tačno:

* nedostatak tehnički obaveznog sadržaja → Obrazac 2 ostaje **Nacrt**;
* nedostatak neobaveznog suštinskog / bodovanog sadržaja → **ne** čini Obrazac 2 tehnički nepotpunim.

## 7.11. Čuvanje i uređivanje Obrasca 2

Nepotpun Obrazac 2 može se sačuvati kao **Nacrt**, uključujući nacrt bez Rezimea.

Čuvanje Obrasca 2 **nije** podnošenje Prijave. Čuvanje koje nije nacrt zahtijeva Rezime.

Kada je tehnička kompletnost ispunjena, uključujući Rezime, Obrazac 2 je **Popunjen**. Bez Rezimea Obrazac 2 ostaje **Nacrt**.

**Popunjen** Obrazac 2 ostaje izmjenjiv dok:

* Prijava nije podnesena;
* rok za prijavu još traje.

Ponovno čuvanje ažurira isti Obrazac 2. Ne stvara se drugi Obrazac 2.

Nakon konačnog podnošenja Podnositeljka ne može mijenjati Obrazac 2 (§7.16).

## 7.12. Prateća dokumentacija — opšte pravilo

Prateća dokumentacija pripada istoj konkretnoj Prijavi.

Platforma prikazuje primjenjivi skup dokumenata na osnovu:

* tipa Podnositeljke;
* faze biznisa;
* primjenjivih uslovnih činjenica.

Dokumenti mogu biti:

* obavezni;
* uslovno obavezni;
* opcioni / dokaz za dodatne bodove.

**Obavezan dokument** znači: propisan Konkursom.

**Ne** znači: tehnička prepreka konačnog podnošenja.

Ako nedostaju obavezni ili primjenjivi uslovni dokumenti:

* Platforma upozorava Podnositeljku prije konačnog podnošenja;
* nedostajuće stavke se nabrajaju;
* Podnositeljka i dalje može nastaviti konačno podnošenje.

Opcioni dokumenti / dokazi za dodatne bodove nijesu tehnički uslov podnošenja.

Ovo poglavlje **ne** određuje bodovanje opcionog dokaza.

Upravljanje dokumentima prije podnošenja:

* jedan dokument po tipu dokumenta;
* više fajlova za isti dokaz može se spojiti u jedan dokument;
* Podnositeljka može dodati dokumente;
* Podnositeljka može ukloniti dokumente;
* zamjena = uklanjanje postojećeg dokumenta + učitavanje zamjene.

Nakon konačnog podnošenja nema dodavanja, uklanjanja ni zamjene (§7.16).

## 7.13. Katalog prateće dokumentacije (čl. 13)

V1 katalog je eksplicitno strukturiran u **šest slučajeva A–F**. Za sve slučajeve važi opšte pravilo upozorenja i dozvole iz §7.12. Nedostajući dokumenti se **ne** pretvaraju u hard-block / prepreku konačnog podnošenja. Nepotpuna dokumentacija utvrđuje se **eliminatornom provjerom** (eliminatorni kriterijum 1 / Poglavlje 11).

Obrazac 1a – preduzetnica, Obrazac 1b – privredno društvo i Obrazac 2 su obavezni digitalni Obrasci Prijave, nisu prilozi za učitavanje.

Mapiranje:

* **A** — fizičko lice → planira registraciju preduzetnice (Obrazac 1a; samo Započinjanje);
* **B** — registrovana preduzetnica / započinjanje (Obrazac 1a);
* **C** — registrovana preduzetnica / razvoj (Obrazac 1a);
* **D** — fizičko lice → planira osnivanje privrednog društva (Obrazac 1b; samo Započinjanje);
* **E** — registrovano privredno društvo / započinjanje (Obrazac 1b);
* **F** — registrovano privredno društvo / razvoj (Obrazac 1b).

Neregistrovana fizička lica (**A**, **D**) koriste **samo** fazu Započinjanje. Razvoj (**C**, **F**) primjenjuje se samo na registrovani biznis.

**ZZZCG (>12 mjeseci):** dokaz Zavoda za zapošljavanje o evidenciji dužoj od 12 mjeseci je **CONDITIONAL** — traži se samo ako se ostvaruje / traži pripadajući bonus (+2). Sam po sebi **ne** blokira podnošenje.

Kod **E** / **F**, gdje konkretni dokaz to zahtijeva, koristi se formulacija: „osnivačica ili jedna od osnivačica i izvršna direktorica“.

### A. Fizičko lice → planira registraciju preduzetnice

1. Obrazac 1a – preduzetnica — obavezni digitalni Obrazac
2. Obrazac 2 — obavezni digitalni Obrazac
3. Ovjerena kopija lične karte podnositeljke prijave — obavezno
4. CRPS — uslovno ako postoji registrovana djelatnost
5. Registracija kod Poreske uprave — uslovno ako postoji registrovana djelatnost
6. Dokaz o PDV statusu — uslovno ako postoji registrovana djelatnost; odgovarajuća varijanta prema PDV statusu
7. Potvrda Osnovnog suda da se ne vodi krivični postupak — obavezno
8. Uvjerenje o lokalnim obavezama, ne starije od 30 dana — obavezno
9. Uvjerenje o porezu na nepokretnost, ne starije od 30 dana — obavezno
10. Dokaz o poslovnom žiro-računu — uslovno ako postoji registrovana djelatnost
11. Dokaz Zavoda za zapošljavanje o evidenciji dužoj od 12 mjeseci — **CONDITIONAL** (samo uz traženi/ostvareni bonus)
12. Predračuni — obavezno

### B. Registrovana preduzetnica / započinjanje

1. Obrazac 1a – preduzetnica — obavezni digitalni Obrazac
2. Obrazac 2 — obavezni digitalni Obrazac
3. Ovjerena kopija lične karte — obavezno
4. CRPS — uslovno / prema pravilima registrovane djelatnosti
5. Registracija kod Poreske uprave — uslovno / prema pravilima registrovane djelatnosti
6. Dokaz o PDV statusu — uslovno / prema PDV statusu
7. Potvrda Osnovnog suda da se ne vodi krivični postupak — obavezno
8. Uvjerenje o lokalnim obavezama, ne starije od 30 dana — obavezno
9. Uvjerenje o porezu na nepokretnost, ne starije od 30 dana — obavezno
10. Dokaz o poslovnom žiro-računu — uslovno / prema pravilima registrovane djelatnosti
11. Dokaz Zavoda za zapošljavanje o evidenciji dužoj od 12 mjeseci — **CONDITIONAL** (samo uz traženi/ostvareni bonus)
12. Predračuni — obavezno

### C. Registrovana preduzetnica / razvoj

1. Obrazac 1a – preduzetnica
2. Obrazac 2
3. Ovjerena kopija lične karte — obavezno
4. CRPS — obavezno
5. Registracija kod Poreske uprave — obavezno
6. Dokaz o PDV statusu — obavezno; odgovarajuća alternativa prema PDV statusu
7. Potvrda Osnovnog suda — obavezno
8. Uvjerenje o lokalnim obavezama, ne starije od 30 dana — obavezno
9. Uvjerenje o porezu na nepokretnost, ne starije od 30 dana — obavezno
10. Potvrda Poreske uprave o porezima i doprinosima, ne starija od 30 dana — obavezno
11. IOPPD ili potvrda Poreske uprave da nema zaposlenih — obavezna alternativa
12. Dokaz o poslovnom žiro-računu — obavezno
13. Dokaz Zavoda za zapošljavanje o evidenciji dužoj od 12 mjeseci — **CONDITIONAL** (samo uz traženi/ostvareni bonus)
14. Predračuni — obavezno

### D. Fizičko lice → planira osnivanje privrednog društva

1. Obrazac 1b – privredno društvo
2. Obrazac 2
3. Ovjerena kopija lične karte podnositeljke prijave — obavezno
4. CRPS — uslovno ako postoji registrovana djelatnost
5. Registracija kod Poreske uprave — uslovno ako postoji registrovana djelatnost
6. Dokaz o PDV statusu — uslovno ako postoji registrovana djelatnost; odgovarajuća varijanta prema PDV statusu
7. Važeći Statut — uslovno ako postoji registrovana djelatnost
8. Važeći karton deponovanih potpisa — uslovno ako postoji registrovana djelatnost
9. Potvrda Osnovnog suda za podnositeljku prijave — obavezno
10. Uvjerenje o lokalnim poreskim obavezama, ne starije od 30 dana — obavezno
11. Uvjerenje o porezu na nepokretnost, ne starije od 30 dana — obavezno
12. Dokaz Zavoda za zapošljavanje o evidenciji dužoj od 12 mjeseci — **CONDITIONAL** (samo uz traženi/ostvareni bonus)
13. Predračuni — obavezno

### E. Registrovano privredno društvo / započinjanje

1. Obrazac 1b – privredno društvo
2. Obrazac 2
3. Ovjerena kopija lične karte osnivačice ili jedne od osnivačica i izvršne direktorice — obavezno
4. CRPS — obavezno / prema pravilima registrovane djelatnosti
5. Registracija kod Poreske uprave — obavezno / prema pravilima registrovane djelatnosti
6. Dokaz o PDV statusu — obavezno; odgovarajuća varijanta prema PDV statusu
7. Važeći Statut — obavezno
8. Važeći karton deponovanih potpisa — obavezno
9. Potvrda Osnovnog suda za podnositeljku prijave / osnivačicu ili jednu od osnivačica i izvršnu direktoricu — obavezno
10. Uvjerenje o lokalnim poreskim obavezama, ne starije od 30 dana — obavezno
11. Uvjerenje o porezu na nepokretnost, ne starije od 30 dana — obavezno
12. Dokaz Zavoda za zapošljavanje o evidenciji dužoj od 12 mjeseci — **CONDITIONAL** (samo uz traženi/ostvareni bonus)
13. Predračuni — obavezno

### F. Registrovano privredno društvo / razvoj

1. Obrazac 1b – privredno društvo
2. Obrazac 2
3. Ovjerena kopija lične karte osnivačice ili jedne od osnivačica i izvršne direktorice — obavezno
4. CRPS — obavezno
5. Registracija kod Poreske uprave — obavezno
6. Dokaz o PDV statusu — obavezno; odgovarajuća alternativa prema PDV statusu
7. Važeći Statut — obavezno
8. Važeći karton deponovanih potpisa — obavezno
9. Paket godišnjih računa za prethodnu godinu — obavezno:
   * Bilans stanja;
   * Bilans uspjeha;
   * analitika kupaca;
   * analitika dobavljača.

   Ako analitika kupaca ne postoji zato što su kupci isključivo fizička lica / neposredna kasa, periodični izvještaj kase prihvata se kao alternativni dokaz unutar ove stavke.

10. Dokaz da se ne vodi krivični postupak za osnivačicu ili jednu od osnivačica i izvršnu direktoricu **i** društvo — obavezno
11. Dokaz o lokalnim porezima, ne stariji od 30 dana, za osnivačicu ili jednu od osnivačica i izvršnu direktoricu **i** društvo — obavezno
12. Dokaz o porezu na nepokretnost, ne stariji od 30 dana, za osnivačicu ili jednu od osnivačica i izvršnu direktoricu **i** društvo — obavezno
13. Potvrda Poreske uprave o porezima i doprinosima, ne starija od 30 dana, za osnivačicu ili jednu od osnivačica i izvršnu direktoricu **i** društvo — obavezno
14. IOPPD za posljednji mjesec — obavezno
15. Dokaz Zavoda za zapošljavanje o evidenciji dužoj od 12 mjeseci — **CONDITIONAL** (samo uz traženi/ostvareni bonus)
16. Predračuni — obavezno

## 7.14. Podnošenje Prijave

Konačno podnošenje je dozvoljeno samo kada su ispunjeni svi sljedeći uslovi:

1. odgovarajući Obrazac 1a / 1b je **Popunjen**;
2. Biznis plan (Obrazac 2) **postoji**;
3. Rezime, tačka 5, sadrži tekst nakon uklanjanja početnih i završnih razmaka;
4. potvrda napomene o finansijama je data (`finances_notice_confirmed`; §7.10);
5. Konkurs je **Objavljen** i rok za prijavu još traje;
6. Podnositeljka izričito potvrđuje konačno podnošenje.

Prazan Rezime blokira konačno podnošenje i Prijava ostaje **U pripremi**. Potvrda nedostajućih priloga to ne zaobilazi.

Puna sadržajna / tehnička kompletnost ostalih djelova Obrasca 2 (**Popunjen** u smislu §7.10, osim Rezimea i potvrde napomene o finansijama) **nije** uslov konačne predaje. Nepotpun suštinski sadržaj biznis plana, osim praznog Rezimea, sam po sebi **ne** blokira podnošenje.

Nedostajuća prateća dokumentacija **ne** blokira podnošenje.

Ako nedostaju obavezni ili primjenjivi uslovni dokumenti, prije konačne potvrde prikazuje se upozorenje i spisak nedostajućih stavki (§7.12).

Konačna potvrda mora jasno obavijestiti Podnositeljku da nakon uspješnog konačnog podnošenja:

* Prijava postaje **Podnesena**;
* Prijava postaje zaključana;
* ne može se mijenjati;
* ne može se povući;
* ne može se obrisati.

Podnositeljka mora izričito potvrditi.

Ako Podnositeljka odustane, Prijava ostaje **U pripremi**.

Ne propisuje se da li je potvrda modal ili stranica.

## 7.15. Uspješno podnošenje

Nakon uspješnog podnošenja na strani servera:

* Prijava prelazi: **U pripremi → Podnesena**;
* evidentira se datum / vrijeme uspješnog podnošenja;
* dodjeljuje se `redni_broj` unutar konkretnog Konkursa.

`redni_broj` se **ne** dodjeljuje:

* pri otvaranju Obrasca 1a / 1b;
* pri početku popunjavanja;
* pri čuvanju Obrasca 1a / 1b;
* samo zato što Obrazac postane **Popunjen**;
* pri otvaranju ili čuvanju Obrasca 2.

Jednom dodijeljen, `redni_broj` ostaje nepromijenjen.

Podnositeljka prima potvrdu da je podnošenje uspjelo.

Ne zahtijeva se prikaz `redni_broj` u toj potvrdi.

Prijava se smatra **Podnesenom** tek nakon uspješne serverske operacije.

## 7.16. Zaključavanje nakon podnošenja

Nakon što Prijava postane **Podnesena**, Podnositeljka je može pregledati.

Podnositeljka ne može:

* uređivati Obrazac 1a / 1b;
* uređivati Obrazac 2;
* mijenjati kanonski identitet;
* mijenjati registrovanost biznisa;
* mijenjati postojeći ili planirani oblik;
* mijenjati fazu biznisa;
* ukloniti prateću dokumentaciju;
* zamijeniti prateću dokumentaciju;
* obrisati Prijavu;
* povući Prijavu;
* ponovo podnijeti Prijavu.

Naknadne izmjene profila na Platformi **ne** mijenjaju snimak podnesene Prijave.

U V1 nema povlačenja Podnesene Prijave sa strane Podnositeljke.

## 7.17. Prijava U pripremi nakon isteka roka

Ako je Prijava još **U pripremi** kada rok za prijavu istekne:

* ostaje evidentirana kao **U pripremi**;
* ne prelazi automatski u drugo stanje;
* **nije** podnesena;
* ostaje sačuvana na Platformi;
* Podnositeljka je može pregledati.

Podnositeljka više ne može:

* uređivati Obrazac 1a / 1b;
* uređivati Obrazac 2;
* mijenjati kanonski identitet;
* mijenjati registrovanost biznisa;
* mijenjati postojeći ili planirani oblik;
* mijenjati fazu biznisa;
* dodati, ukloniti ili zamijeniti prateću dokumentaciju;
* podnijeti Prijavu;
* obrisati Prijavu.

Takva Prijava **ne** briše se automatski. V1 **ne** uvodi automatsko naknadno brisanje.

Konkretan rok čuvanja **nije** definisan. To je namjerna V1 granica. **Nije** otvorena funkcionalna zavisnost.

## 7.18. Brisanje prije podnošenja

Podnositeljka može obrisati Prijavu samo kada su istovremeno ispunjena oba uslova:

* Prijava je **U pripremi**;
* rok za prijavu još traje.

Brisanje uklanja tu konkretnu nepodnesenu Prijavu.

Nakon brisanja, dok rok za prijavu ostaje otvoren, Podnositeljka može započeti novu Prijavu za isti konkretni Konkurs.

**Podnesena** Prijava se ne može obrisati.

Prijava **U pripremi** nakon isteka roka ne može se obrisati.

## 7.19. Istorijske Prijave

Ovaj V1 model primjenjuje se na **nove** Prijave nakon ovog corrective-a.

Postojeće završene Prijave ostaju istorijski snimak. **Ne** reinterpretiraju se. **Ne** konvertuju se na novi model. **Ne** propisuje se data remediation, migracija, backfill ni izmjena postojećih zapisa.

Postojeći zapisi `fizicko_lice` + `is_registered` = false ostaju **čitljivi**. `fizicko_lice` je istovremeno živi V1 `applicant_type` za nove Prijave neregistrovanog fizičkog lica.

Za nove Prijave, neregistrovano fizičko lice bira planiranog Preduzetnika (`fizicko_lice` / Obrazac 1a) ili planirano privredno društvo OD / KD / AD / DOO / Obrazac 1b. `ostalo` nije novi V1 korisnički tip. Istorijski `applicant_type=ostalo` ostaje čitljiv bez reinterpretacije.

---

# 8. Privatnost Prijava

Status poglavlja: USVOJENO

Ovo poglavlje određuje privatnost i pristup Prijavama **dok rok za prijavu traje**.

Granica poglavlja je istek roka za prijavu.

Pravila pristupa nakon isteka roka za prijavu određuju se u narednom poglavlju.

Osnov: `KN-BM-003` §4.1, §4.4, §7.1, §8.

## 8.1. Opšte pravilo

Dok rok za prijavu traje, pojedinačna Prijava je privatna, bez obzira na to da li je njeno stanje:

* **U pripremi**;
* **Podnesena**.

Prelazak **U pripremi → Podnesena** sam po sebi **ne** otvara pristup Prijavi.

Podnesena Prijava ostaje privatna do isteka roka za prijavu.

## 8.2. Pristup po akterima

### Podnositeljka

Podnositeljka ima pristup **samo sopstvenoj** Prijavi, uključujući podatke Prijave, Obrazac 1a / Obrazac 1b, Obrazac 2 / Biznis plan i prateću dokumentaciju.

Ne može pristupiti Prijavi druge Podnositeljke, njenom identitetu kroz Prijavu, stanju tuđe Prijave, tuđim Obrascima, tuđem Biznis planu ni tuđoj pratećoj dokumentaciji.

Ovo poglavlje ne mijenja pravila uređivanja iz Poglavlja 7. Predmet je samo pristup / privatnost.

### Administrator konkursa

Dok rok za prijavu traje, Administrator konkursa može vidjeti **samo zbirni ukupan broj evidentiranih Prijava** konkretnog Konkursa.

Taj zbir:

* obuhvata evidentirane Prijave tog Konkursa;
* **ne** dijeli se na **U pripremi** i **Podnesena**;
* **ne** otkriva identitet Podnositeljke;
* **ne** prikazuje listu pojedinačnih Prijava;
* **ne** prikazuje pojedinačne metapodatke Prijave;
* **ne** omogućava prelazak na pojedinačnu Prijavu.

Dok rok traje, Administrator konkursa **nema** pristup pojedinačnoj Prijavi, identitetu Podnositeljke kroz tu Prijavu, pojedinačnom stanju, datumu / vremenu podnošenja, tipu Podnositeljke ili fazi biznisa kroz pojedinačnu Prijavu, pojedinačnim iznosima ili drugim metapodacima Prijave, Obrascu 1a / 1b, Obrascu 2 / Biznis planu, metapodacima prateće dokumentacije ni fajlovima prateće dokumentacije.

### Komisija

Dok rok za prijavu traje, članovi Komisije **nemaju** pristup informacijama o Prijavama.

Ne vide zbirni broj Prijava, listu Prijava, identitet Podnositeljki, pojedinačna stanja, pojedinačne metapodatke, Obrazac 1a / 1b, Obrazac 2 / Biznis plan, metapodatke prateće dokumentacije ni fajlove prateće dokumentacije.

Činjenica da je Prijava podnesena prije isteka roka **ne** čini je vidljivom Komisiji dok rok traje.

### Administrator platforme i Super administrator

Administrator platforme i Super administrator **ne** stiču poslovno pravo uvida u sadržaj pojedinačnih Prijava dok rok za prijavu traje samo zato što imaju platformsku administratorsku ulogu.

Platformska tehnička privilegija sama po sebi **nije** ovlašćenje za uvid u sadržaj Prijava Konkursa.

## 8.3. Obuhvat zaštićenog sadržaja

Privatnost važi za Prijavu kao cjelinu.

Zaštićeni sadržaj obuhvata najmanje:

* identitet Podnositeljke i pojedinačne podatke Podnositeljke izložene kroz Prijavu;
* stanje Prijave na nivou pojedinačne Prijave;
* pojedinačne metapodatke Prijave;
* Obrazac 1a / Obrazac 1b;
* Obrazac 2 / Biznis plan;
* metapodatke prateće dokumentacije;
* učitane fajlove prateće dokumentacije.

Prateća dokumentacija prati isto pravilo privatnosti kao Prijava kojoj pripada.

## 8.4. Sprovođenje na strani servera

Ograničenja pristupa sprovode se na strani servera.

Nije dovoljno sakriti stavku navigacije, dugme, tabelu ili vezu u korisničkom interfejsu.

Poznavanje ili pogađanje identifikatora Prijave, identifikatora dokumenta, rute ili URL-a **ne** smije zaobići usvojena pravila pristupa.

Ovo poglavlje određuje obavezno ponašanje, ne tehnički mehanizam sprovođenja.

## 8.5. JMB/JMBG i e-mail spiska kandidata

JMB/JMBG ostaje sastavni dio odgovarajućeg Obrasca i evidencije Prijave.

Ovlašćeni akteri mu pristupaju kroz Platformu, u skladu sa pravima pristupa iz ovog poglavlja i Poglavlja 9.

JMB/JMBG se **ne** uključuje u e-mail spiska kandidata.

Ova odredba **ne** mijenja ostala polja tog e-maila i **ne** proširuje se na druge outbound poruke.

---

# 9. Istek roka i pristup Komisije

Status poglavlja: USVOJENO

Ovo poglavlje određuje istek roka za podnošenje Prijava i pristup Komisije Prijavama **nakon** isteka tog roka.

Pravila privatnosti iz Poglavlja 8 ostaju na snazi dok rok konkretnog Konkursa ne istekne.

Ovo poglavlje **ne** određuje prvu sjednicu, administrativnu provjeru, Prigovor ni kasniji rad Komisije. Ti tokovi pripadaju narednim poglavljima.

Osnov: `KN-BM-003` §6, §8; Poglavlja 6 i 8 ovog dokumenta.

## 9.1. Istek roka

Rok za podnošenje Prijava ističe automatski prema roku utvrđenom za konkretni Konkurs.

Za istek **nije** potrebna radnja Administratora konkursa, Komisije, Administratora platforme ni drugog aktera.

Istek sam po sebi **ne**:

* mijenja stanje Konkursa;
* mijenja stanje Prijave;
* pretvara Prijavu **U pripremi** u drugo stanje;
* pretvara Prijavu **Podnesena** u drugo stanje.

Konkurs zato može ostati u postojećem stanju, uključujući **Objavljen**, i nakon što je rok za prijavu istekao.

Promjena stanja Konkursa **nije** preduslov isteka roka.

Podnošenje Prijave nakon isteka roka uređeno je Poglavljem 7. Ovo poglavlje to ne ponavlja.

## 9.2. Prijave dostupne Komisiji

Nakon isteka roka za prijavu konkretnog Konkursa, pristup Komisije se otključava **automatski**, **ako** je tom Konkursu dodijeljena potpuna i valjana Komisija.

Ako Komisija nedostaje ili nije potpuna i valjana, pristup ostaje blokiran. Istek roka **ne** otključava Prijave dok se to ne ispravi. Nema zasebne ručne radnje otključavanja. Takva radnja **nije** dozvoljena.

Komisiji postaju dostupne **samo Prijave u stanju Podnesena** tog konkretnog Konkursa.

Prijave u stanju **U pripremi** ostaju nevidljive Komisiji i nakon isteka roka.

Za Prijavu **U pripremi** Komisija ne smije dobiti:

* vidljivost na listi;
* pristup pojedinačnoj Prijavi;
* identitet Podnositeljke kroz tu Prijavu;
* metapodatke Prijave;
* Obrazac 1a / Obrazac 1b;
* Obrazac 2 / Biznis plan;
* metapodatke prateće dokumentacije;
* pregled fajla prateće dokumentacije.

Poznavanje ili pogađanje identifikatora Prijave, identifikatora dokumenta, rute ili URL-a **ne** smije zaobići ovo pravilo.

Dok rok traje, Komisija **nema** pristup informacijama o Prijavama, uključujući zbirni broj Prijava, u skladu sa Poglavljem 8.

Nakon isteka roka Komisija može vidjeti **broj Podnesenih Prijava** koje su joj dostupne za konkretni Konkurs. Taj broj **ne** obuhvata Prijave **U pripremi**.

## 9.3. Ovlašćenje člana Komisije

Pristup nakon isteka roka imaju **samo aktivni članovi Komisije** dodijeljene konkretnom Konkursu.

Član:

* druge Komisije;
* sa neaktivnim članstvom;
* bez dodjele kroz Komisiju odgovornu za taj Konkurs

**ne** stječe pristup Prijavama.

Ako je jedna Komisija dodijeljena više Konkursima, rok i pristup za svaki Konkurs utvrđuju se **zasebno**.

Istek roka Konkursa A **ne** otključava Prijave Konkursa B čiji rok još nije istekao.

Pristup je zato:

* po konkretnom Konkursu;
* zavisan od isteka roka tog Konkursa;
* zavisan od aktivnog članstva u Komisiji tog Konkursa.

## 9.4. Obuhvat pristupa Komisije

Za ovlašćenu **Podnesenu** Prijavu, nakon isteka roka, Komisija može pristupiti cjelovitom sadržaju Prijave potrebnom za njen kasniji rad, uključujući:

* identitet Podnositeljke i podatke Podnositeljke izložene kroz Prijavu;
* pojedinačne podatke i metapodatke Prijave;
* Obrazac 1a / Obrazac 1b;
* Obrazac 2 / Biznis plan;
* metapodatke prateće dokumentacije;
* **pregled** fajlova prateće dokumentacije.

Prateća dokumentacija je Komisiji **preglediva** kroz Platformu.

Članovi Komisije **ne** smiju preuzimati fajlove prateće dokumentacije.

Ograničenje pregleda i zabrana preuzimanja sprovode se na strani servera.

## 9.5. Administrator konkursa i zabrana ranog otključavanja

Istek roka za prijavu **sam po sebi ne** daje Administratoru konkursa novo pravo pristupa sadržaju pojedinačne Prijave.

Prava i odgovornosti Administratora konkursa u vezi sa administrativnom provjerom određuju se u Poglavlju 10.

Pristup Komisije pokreće **istek roka za prijavu konkretnog Konkursa**.

Nema zasebnog ručnog otključavanja.

Promjena stanja Konkursa **nije** alternativni mehanizam za obilaženje roka.

Zatvaranje, arhiviranje ili druga sadašnja ili buduća oznaka stanja Konkursa **ne** otključava Komisiji pristup Prijavama prije stvarnog isteka roka za prijavu tog Konkursa.

Pravila privatnosti iz Poglavlja 8 ostaju na snazi do stvarnog isteka roka.

## 9.6. Istek roka bez potpune i valjane Komisije

Ako rok za Prijave istekne, a Konkurs **nema** potpunu i valjanu dodijeljenu Komisiju (`KN-BM-003` §4.3, §6.2, §8):

* rok ističe redovno;
* nove Prijave se više ne primaju;
* rok se **ne** produžava niti mijenja automatski;
* pristup Komisije Prijavama ostaje blokiran;
* administrativna provjera / prva sjednica ne mogu početi;
* dalji konkursni postupak ostaje blokiran.

Ne uvodi se novo funkcionalno stanje Konkursa zbog odsustva Komisije. Konkurs može ostati **Objavljen**.

Administrator konkursa mora dodijeliti odnosno dopuniti potpunu i valjanu Komisiju. Tek nakon toga pristup i postupak mogu nastaviti, uz ostale već usvojene uslove.

Ako Komisija već nije dodijeljena, prva dodjela nakon isteka roka **jeste** dozvoljena. Obična zamjena cijele već dodijeljene Komisije nakon isteka roka **nije** dozvoljena (§5.4).

---

# 10. Prva sjednica, administrativna provjera i Prigovor

Status poglavlja: USVOJENO

Ovo poglavlje određuje prvu sjednicu Komisije, administrativnu provjeru potpunosti Podnesenih Prijava i postupovnu mehaniku Prigovora.

Administrativna potpunost je **eliminatorni kriterijum 1** i evidentira se kao prva stavka Obrasca 3. Kriterijumi 2 i 3, zajednička eliminatorna logika, potvrda Obrasca 3, zaključavanje bodovanja i evidencija nakon odbijanja pripadaju Poglavlju 11.

Nedostatak obavezne dokumentacije **ne** uvodi se kao druga elektronska provjera istog razloga pored stavke 1 Obrasca 3.

**Pravo na Prigovor odnosi se na sva tri eliminatorna kriterijuma**, ne samo na nepotpunu dokumentaciju. Postupovna mehanika Prigovora (rok 3 dana, odluka Komisije 7 dana, kanal Platforme, nepovratnost) ostaje u ovom poglavlju. Poslovni ishod nakon odluke Komisije o Prigovoru: Poglavlje 11.

Ne određuje usmeno obrazloženje, ocjenjivanje, rangiranje ni Odluku. Ti tokovi pripadaju narednim poglavljima.

Osnov: `KN-BM-003` §4.3, §9, §10; Poglavlja 4.5, 4.6, 7, 9 i 11 ovog dokumenta.

## 10.1. Prva sjednica Komisije

Komisija održava prvu sjednicu najkasnije u roku od **7 dana** od isteka roka za podnošenje Prijava.

Predmet ove faze je **administrativna provjera** Podnesenih Prijava konkretnog Konkursa.

Prva sjednica je poslovni / postupovni događaj.

V1 **ne** zahtijeva zaseban entitet, model ni tok sjednice na Platformi. Ne uvodi se otvaranje / zatvaranje sjednice, evidencija prisustva, zapisnik ni ručna Platform radnja kojom se otključava administrativna provjera.

Funkcionalnost Platforme u ovom poglavlju usmjerena je na **prvu sjednicu i postupovnu mehaniku Prigovora**. Evidentiranje tri eliminatorna kriterijuma na Obrascu 3 pripada Poglavlju 11.

Ako Konkurs nakon isteka roka nema potpunu i valjanu dodijeljenu Komisiju, administrativna provjera i prva sjednica **ne mogu početi**. Pravilo: Poglavlje 9.6.

## 10.2. Administrativna provjera

Administrativnu provjeru vrši **Komisija**.

Predsjednik Komisije na Platformi, **u ime Komisije**, evidentira administrativnu potpunost kao **stavku 1 Obrasca 3**. Stavke 2 i 3, potvrda Obrasca 3 i trenutak odbijanja: Poglavlje 11.

Administrator konkursa **nije** akter koji vrši ili evidentira administrativnu provjeru.

U administrativnu provjeru ulaze **samo Prijave u stanju Podnesena**.

Provjera utvrđuje da li Prijava sadrži **cjelokupan obavezni paket** koji važi za tu Prijavu / kategoriju Podnositeljke:

* primjenjivi Obrazac 1a ili Obrazac 1b;
* Obrazac 2 / Biznis plan;
* obaveznu prateću dokumentaciju koja važi za tu Podnositeljku i fazu biznisa.

Ovo poglavlje **ne** mijenja pravila podnošenja iz Poglavlja 7. Uspješno konačno podnošenje već zahtijeva primjenjivi Obrazac 1a / 1b, postojeći Obrazac 2 sa popunjenim Rezimeom i potvrdu napomene o finansijama. Ostali djelovi Obrasca 2 nijesu uslov predaje. Nedostatak prateće dokumentacije **ne** sprečava konačno podnošenje.

Administrativna provjera je:

* po Prijavi;
* jedan konačni administrativni rezultat;
* **ne** zaseban rezultat / stanje za svaki pojedinačni dokument.

Platforma može identificirati i prikazati nedostajuću obaveznu prateću dokumentaciju kao podršku pregledu.

Konačni administrativni rezultat evidentira Predsjednik Komisije.

Dozvoljeni rezultati administrativne potpunosti, kao stavke 1 Obrasca 3:

* **Da** / **Potpuna**;
* **Ne\*** / **Nepotpuna**.

To su **rezultati stavke 1**, ne osnovna stanja Prijave. Osnovno stanje Prijave ostaje **Podnesena**. **Potpuna** / **Nepotpuna** ostaju poslovne oznake istog ishoda kao **Da** / **Ne\*** na toj stavci. Ne uvodi se druga elektronska evidencija istog razloga.

Konačni rezultat **eliminatorne provjere** nije samo stavka 1. Nastaje potvrdom Obrasca 3 za sva tri kriterijuma (Poglavlje 11).

Administrativna potpunost je dio eliminatorne provjere. Ovo poglavlje ne određuje kriterijume ocjenjivanja ni tok ocjenjivanja.

## 10.3. Nepotpuna Prijava i dopuna

Nakon isteka roka za prijavu **nema dopune** podnesene Prijave.

Podnositeljka u ovoj fazi **ne** smije:

* uređivati Obrazac 1a / Obrazac 1b;
* uređivati Obrazac 2 / Biznis plan;
* dodati novu prateću dokumentaciju;
* zamijeniti već podnesenu prateću dokumentaciju;
* na drugi način izmijeniti snimak podnesene Prijave.

Ako je rezultat stavke 1 **Potpuna** / **Da**, to **nije** samo po sebi prolazak eliminatorne provjere. Prolazak zahtijeva potvrđeno **Da / Da / Da** za sva tri kriterijuma (Poglavlje 11).

Ako je Prijava odbijena po eliminatornoj provjeri, Prijava **ne** ide dalje dok je pravo na Prigovor otvoreno ili dok je podneseni Prigovor u postupku.

Ne uvodi se tok zahtjeva za dopunu, rok za dopunu, broj pokušaja dopune ni pravo učitavanja dokumenata nakon isteka roka.

## 10.4. Prigovor

**Pravo na Prigovor odnosi se na sva tri eliminatorna kriterijuma.**

Podnositeljka čija je Prijava odbijena po eliminatornoj provjeri prima obavještenje **preko Platforme** o:

* odbijanju Prijave i utvrđenim eliminatornim razlozima;
* pravu na podnošenje Prigovora;
* primjenjivom roku.

Prigovor se odnosi na odbijanje Prijave. U okviru Prigovora mogu se osporavati utvrđeni eliminatorni razlozi.

Prigovor se podnosi:

* **isključivo preko Platforme** / digitalnog servisa;
* za konkretnu Prijavu;
* od strane Podnositeljke;
* u roku od **3 dana** od **slanja** obavještenja o odbijanju po eliminatornoj provjeri.

Koristi se formulacija **3 dana**. Ne tumači se kao 3 radna dana.

Prigovor omogućava Podnositeljki da unese obrazloženje.

Prigovor **nije** dopuna Prijave.

Prigovor **ne** smije omogućiti:

* nove prateće dokumente;
* zamjenu pratećih dokumenata;
* izmjenu Obrasca 1a / Obrasca 1b;
* izmjenu Obrasca 2 / Biznis plana;
* bilo koju drugu izmjenu snimka podnesene Prijave.

Komisija odlučuje o Prigovoru u roku od **7 dana** od prijema.

Odluku na Platformi evidentira aktivni predsjednik Komisije konkretnog Konkursa. **Obrazloženje odluke je obavezno.**

**Prihvaćen** ne znači automatski da su svi eliminatorni razlozi otklonjeni. Za svaki originalni kriterijum koji je na potvrđenom Obrascu 3 bio **Ne\*** predsjednik evidentira **Otklonjen** ili **Ostaje**. Originalni **Da** se ne unosi kao ishod Prigovora. Obrazac 3 ostaje istorijski zapis i **ne** mijenja se.

Stanja / rezultati postupka Prigovora:

* **Podnesen**;
* **Prihvaćen**;
* **Odbijen**.

To su stanja postupka Prigovora, ne osnovna stanja Prijave.

Ako je Prigovor **Prihvaćen** i nakon odluke Komisije više ne postoji eliminatorni razlog:

* Prijava nastavlja naredne faze Konkursa;
* omogućava se individualno bodovanje.

Ako je Prigovor **Odbijen**, ili ako nakon odluke Komisije i dalje postoji eliminatorni razlog:

* Prijava ostaje eliminisana;
* bodovanje se ne omogućava.

Ne uvodi se zaseban Prigovor za svaki kriterijum niti posebne procesne grane za svaku kombinaciju Da / Ne*. Per-criterion ishod **Otklonjen** / **Ostaje** je trag jednog Prigovora.

Podnositeljka prima **email obavještenje** da je odluka donesena. Autoritativni zapis odluke je Platforma (`decided_at`, obrazloženje, preostali razlozi). Email nije kanal predaje ni izmjene Prigovora.

**Prihvaćen** i **Odbijen** su konačni ishodi tog Prigovora.

Jednom završen Prigovor **ne** može se ponovo otvoriti kroz Platformu.

Nema:

* povratka u **Podnesen**;
* ponovnog odlučivanja o istom Prigovoru;
* administratorskog reopen-a.

Administrator platforme i Super administrator **ne** mogu zaobići ovu zabranu samo zbog privilegovane platformske uloge.

Eventualni drugi pravni postupak **nije** ponovno otvaranje ovog Prigovora i **nije** predmet ovog pravila. Ne uvodi se novi pravni lijek ni novo stanje Prigovora.

Kada je Prigovor uspješno sačuvan kao Podnesen, Platforma obavještava aktivnog predsjednika Komisije konkretnog Konkursa. E-mail se šalje samo ako je takav predsjednik tačno jedan i ima registrovanu e-mail adresu. Poruka sadrži naziv Konkursa, broj Prijave, datum i vrijeme podnošenja i link samo ako predsjednik po postojećim pravilima smije otvoriti Prigovor. E-mail ne sadrži JMBG, ime i prezime, kontakt podatke niti priloženu dokumentaciju Podnositeljke. Sadrži isključivo podatke potrebne za identifikaciju Prigovora i pristup ovlašćenog predsjednika Komisije. Ako predsjednika nema, ima ih više ili nema adrese, Prigovor ostaje Podnesen, a e-mail se ne šalje. Ako slanje ne uspije, Prigovor ostaje sačuvan. Nema automatskog ponovnog slanja.

Na kontrolnoj tabli tog predsjednika sekcija „Prigovori na eliminatorne odluke“ broji samo Prigovore njegove Komisije u stanju Podnesen. Prihvaćen i Odbijen se ne broje. Ovo nije brojač nepročitanih poruka.

Ako Prigovor nije podnesen u roku od 3 dana:

* odbijanje po eliminatornoj provjeri postaje konačno za ovu fazu;
* Prijava se **ne** razmatra dalje.

V1 kanal Prigovora je **Platforma**. Vanjski e-mail **nije** važeći kanal podnošenja Prigovora.

## 10.5. Završetak administrativne provjere

**Potpuna** / **Nepotpuna** ostaju poslovne oznake rezultata stavke 1 Obrasca 3 (**Da** / **Ne\***). **Ne** uvode se kao nova osnovna stanja Prijave.

**Podnesen** / **Prihvaćen** / **Odbijen** ostaju stanja postupka Prigovora. **Ne** uvode se kao osnovna stanja Prijave.

Prijava može izaći iz ove faze i ići dalje ka individualnom bodovanju **samo** ako je potvrđeno **Da / Da / Da** za sva tri eliminatorna kriterijuma, ili ako nakon **Prihvaćenog** Prigovora više ne postoji eliminatorni razlog.

Za Prijavu odbijenu po eliminatornoj provjeri:

* kasniji rad Komisije je blokiran dok traje rok od 3 dana za Prigovor;
* ako je Prigovor podnesen, kasniji rad Komisije je blokiran dok Komisija o njemu ne odluči;
* Prihvaćen Prigovor, uz odsustvo eliminatornog razloga, dozvoljava nastavak i otvara individualno bodovanje;
* Odbijen Prigovor, ili ostali eliminatorni razlog, sprečava dalje razmatranje i bodovanje;
* istek roka za Prigovor bez podnošenja sprečava dalje razmatranje.

To je izlazna granica Poglavlja 10.

Ovo poglavlje **ne** ponavlja pravila Poglavlja 11 o tri stavke Obrasca 3, podrazumijevanoj vrijednosti Da, obaveznosti Napomene, potvrdi prije odbijanja ni zaključavanju evidencije.

---

# 11. Eliminatorni kriterijumi

Status poglavlja: USVOJENO

Ovo poglavlje operacionalizuje usvojeni poslovni model tri eliminatorna kriterijuma na Obrascu 3 (`KN-BM-003` §10).

Tri kriterijuma i njihov redoslijed tretiraju se kao PO-potvrđeni poslovni ulaz. Ovaj dokument **ne** tvrdi da je originalni PDF Odluke 027/26 bio u repozitorijumu.

Ne uvodi tehničku arhitekturu, kolone baze, migracije niti konkretnu implementaciju kontrolera ili servisa.

Osnov: `KN-BM-003` §4.3, §9, §10, §12; Poglavlja 4.5, 4.6, 4.7 i 10 ovog dokumenta.

## 11.1. Tri stavke Obrasca 3

Sva tri eliminatorna kriterijuma su dio Obrasca 3. Prikazuju se kao tri zasebne i eksplicitno vidljive stavke, redoslijedom **1 → 2 → 3**:

1. **Dostavljena su sva potrebna dokumenta?**
   a. Da
   b. Ne\*
2. **Dostavljen je Izvještaj o realizaciji biznis plana sa Finansijskim izvještajem (Obrasci 4 i 4a) i pratećom dokumentacijom (fakture i izvodi sa banke) za biznis plan koji je u prethodnom periodu finansiran ili djelimično finansiran iz budžeta Opštine?**
   a. Da
   b. Ne\*
3. **Biznis plan je vezan za prioritetne oblasti navedene u članu 11 Odluke?**
   a. Da
   b. Ne\*

Stavka 1 je administrativna potpunost iz Poglavlja 10. **Ne** uvodi se druga elektronska provjera istog razloga.

## 11.2. Ko može mijenjati odgovore

Utvrđuje i potvrđuje ih **isključivo predsjednik Komisije**.

Ostali članovi Komisije vide rezultate, ali ih **ne** mogu mijenjati.

Administrator konkursa **nije** akter koji utvrđuje niti potvrđuje eliminatorne kriterijume.

## 11.3. Da / Ne\* i podrazumijevana vrijednost

Za svaki od tri kriterijuma:

* **Da** = nema eliminacije po tom kriterijumu;
* **Ne\*** = postoji eliminatorni razlog.

Za sva tri kriterijuma **Da** je podrazumijevano označeno. Predsjednik mijenja odgovor na **Ne\*** kada utvrdi eliminatorni razlog.

## 11.4. Zajednička eliminatorna logika i trenutak odbijanja

Za prolazak eliminatorne provjere potrebna je kombinacija **Da / Da / Da**.

Najmanje jedno **Ne\*** znači da Prijava ne prolazi eliminatornu provjeru.

Predsjednik može završiti provjeru sva tri kriterijuma prije potvrde Obrasca 3.

Sam izbor **Ne\*** **nije** trenutak izvršenja odbijanja. Odbijanje se izvršava prilikom potvrde / slanja Obrasca 3, nakon što je predsjednik završio provjeru sva tri kriterijuma. Tako se mogu evidentirati svi postojeći eliminatorni razlozi prije potvrde.

Osnovno stanje Prijave ostaje **Podnesena**. Ne uvodi se novo osnovno stanje Eliminisana / Odbijena.

## 11.5. Napomena

Ne uvode se posebne napomene za svaki eliminatorni kriterijum.

Postojeće jedinstveno polje **Ostale napomene / Napomena** ostaje postojeće zajedničko polje Obrasca 3.

Ako postoji najmanje jedno **Ne\***, ta Napomena je **obavezna** prije potvrde odbijanja.

Ako su sva tri odgovora **Da**, Napomena ostaje u svojoj postojećoj ulozi i **ne** pretvara se u posebno eliminatorno polje.

## 11.6. Potvrda prije odbijanja

Ako predsjednik pokušava potvrditi Obrazac 3 sa najmanje jednim **Ne\***, prije izvršenja odbijanja mora dobiti eksplicitnu potvrdu da će Prijava biti odbijena zbog jednog ili više eliminatornih kriterijuma.

Poslovna semantika poruke:

**Prijava ne ispunjava jedan ili više eliminatornih kriterijuma i biće odbijena. Da li želite da nastavite?**

Tek nakon eksplicitne potvrde predsjednika izvršava se odbijanje.

Ako predsjednik odustane:

* odbijanje se ne izvršava;
* ostaje na Obrascu 3.

Ovo poglavlje **ne** vezuje to pravilo za konkretan mehanizam korisničkog interfejsa.

## 11.7. Odnos prema individualnom bodovanju

Eliminatorna provjera **prethodi** individualnom bodovanju.

Dok predsjednik nije potvrdio **Da / Da / Da** za sva tri eliminatorna kriterijuma:

* unos bodova **nije** dozvoljen nijednom članu Komisije;
* nije dozvoljen ni radni nacrt ocjena.

Nakon potvrđenog **Da / Da / Da**:

* Prijava prolazi eliminatornu provjeru;
* članovima Komisije postaje dostupno individualno bodovanje.

Ako je potvrđeno najmanje jedno **Ne\***:

* Prijava se odbija;
* bodovanje se ne aktivira.

Ciljno pravilo **nije** model u kojem članovi prvo unose bodove, a zatim ih **Ne\*** naknadno poništava. Ako postojeća implementacija tako radi, to je postojeće stanje koje se kasnije usklađuje sa ovom specifikacijom, a ne izvor pravila.

## 11.8. Prigovor

**Pravo na Prigovor odnosi se na sva tri eliminatorna kriterijuma.**

Ako je Prijava odbijena zbog jednog ili više eliminatornih kriterijuma:

* Podnositeljka ima pravo na Prigovor;
* Prigovor se odnosi na odbijanje Prijave;
* u okviru Prigovora mogu se osporavati utvrđeni eliminatorni razlozi;
* Komisija odlučuje o Prigovoru.

Postupovna mehanika (rok 3 dana, odluka 7 dana, kanal Platforme, nepovratnost, zabrana dopune) ostaje u Poglavlju 10.

Ako nakon odluke Komisije više ne postoji eliminatorni razlog:

* Prijava nastavlja konkursni postupak;
* omogućava se individualno bodovanje.

Ako nakon odluke Komisije i dalje postoji eliminatorni razlog:

* Prijava ostaje eliminisana;
* bodovanje se ne omogućava.

Ne uvodi se zaseban Prigovor za svaki kriterijum niti posebne procesne grane za svaku kombinaciju Da / Ne*. Per-criterion ishod **Otklonjen** / **Ostaje** evidentira se samo za originalne **Ne\*** i **ne** mijenja Obrazac 3.

Odluka zahtijeva obavezno obrazloženje. Podnositeljka prima email obavještenje o donesenoj odluci; autoritativni zapis ostaje na Platformi.

## 11.9. Evidencija i zaključavanje nakon odbijanja

Nakon potvrđenog odbijanja Obrazac 3 ostaje trajno dostupan u režimu pregleda.

Mora biti evidentirano najmanje:

* rezultat sva tri eliminatorna kriterijuma;
* postojeća Napomena;
* činjenica da je Prijava odbijena po eliminatornoj provjeri;
* datum i vrijeme potvrde;
* predsjednik Komisije koji je izvršio potvrdu.

Nakon potvrđenog odbijanja:

* eliminatorni odgovori su zaključani;
* Napomena je zaključana;
* bodovanje ostaje onemogućeno dok važi rezultat eliminatorne provjere, odnosno do eventualnog drugačijeg konačnog ishoda Prigovora.

---

# 12. Druga sjednica i usmeno obrazloženje

Status poglavlja: USVOJENO

Ovo poglavlje određuje drugu sjednicu Komisije i usmeno obrazloženje Biznis plana.

Ne određuje eliminatorne kriterijume, individualno ocjenjivanje, rangiranje ni Odluku. Ti tokovi pripadaju drugim poglavljima.

Poglavlje koristi rezultat prethodnih faza, uključujući Poglavlje 11, bez njihovog ponovnog definisanja.

Osnov: `KN-BM-003` §4.3, §11, §12; Poglavlja 7, 9, 10 i 11 ovog dokumenta.

## 12.1. Druga sjednica Komisije

Komisija zakazuje drugu sjednicu i usmeno obrazloženje Biznis planova u roku od **15 dana** od održavanja prve sjednice.

Koristi se formulacija **15 dana**. Ne tumači se kao 15 radnih dana.

Na usmeno obrazloženje dolaze Podnositeljke čije su Prijave do tog trenutka ispunile sve prethodno propisane uslove za nastavak postupka, uključujući prolazak eliminatorne provjere prema Poglavlju 11.

Ovo poglavlje **ne** nabraja te uslove i **ne** ponavlja model Poglavlja 11.

Druga sjednica i njeno zakazivanje obavljaju se **van Platforme**.

Platforma **ne** upravlja zakazivanjem druge sjednice. Ne uvodi se entitet sjednice, stanje sjednice, raspored, datum sjednice, termin po Prijavi, lokacija, onlajn veza, pomjeranje ni otkazivanje na Platformi.

## 12.2. Usmeno obrazloženje Biznis plana

Podnositeljka usmeno obrazlaže sopstveni podneseni Biznis plan pred Komisijom.

Usmeno obrazloženje se sprovodi **van Platforme**.

Platforma **ne** upravlja:

* pozivom Podnositeljki;
* terminima;
* prisustvom Podnositeljke;
* nedolaskom;
* pomjeranjem termina;
* lokacijom;
* onlajn sastankom;
* trajanjem;
* tokom / sadržajem usmenog obrazloženja.

Podnesena Prijava, Biznis plan i pripadajuća dokumentacija ostaju zaključani za izmjene, ali su dostupni Komisiji za pregled u skladu sa njenim pravima pristupa.

Usmeno obrazloženje **ne** predstavlja izmjenu Prijave, Biznis plana niti dopunu dokumentacije.

Zaključanost **nije** sakrivanje od Komisije. Ne uvodi se izuzetak od pravila snimka podnesene Prijave.

## 12.3. Uloga Komisije

Usmeno obrazloženje sprovodi se pred Komisijom.

Prilikom usmenog obrazloženja obavezno je prisustvo **svih** članova Komisije.

Nakon usmenog obrazloženja članovi Komisije nastavljaju ocjenjivanje na Platformi.

Ne uvodi se evidencija prisustva na Platformi, zapisnik usmenog obrazloženja, rezultat položio / nije položio, ni posebna Platform radnja kojom se potvrđuje da je usmeno obrazloženje održano.

## 12.4. Granica prema ocjenjivanju

Kriterijum 10 odnosi se na usmeno obrazloženje Biznis plana.

Prema poslovnom postupku, članovi Komisije ocjenjuju kriterijum 10 **nakon** što je usmeno obrazloženje sprovedeno.

To je **poslovno pravilo postupka**. **Nije** tehnička Platform kapija.

Platforma **ne** treba da zna, evidentira, potvrđuje, zaključava niti otključava da li je usmeno obrazloženje održano prije unosa ocjene kriterijuma 10.

Ne uvodi se oznaka, potvrda, server-side kapija, zaključavanje / otključavanje kriterijuma 10, ni tehnička zavisnost između dokaza o usmenom obrazloženju i unosa te ocjene.

Kada je Prijava ispunila prethodne uslove i dostupna je članovima Komisije za ocjenjivanje, članovi Komisije mogu koristiti funkcionalnost ocjenjivanja. Odgovornost da kriterijum 10 ocjene tek nakon usmenog obrazloženja pripada poslovnom postupku Komisije. Platforma taj redoslijed **ne** tehnički nameće.

Detalj individualnog ocjenjivanja, skala, formula i završavanje pripadaju Poglavlju 13.

Platforma u ovoj fazi:

* omogućava ovlašćeni pristup Komisije podnesenoj Prijavi, Biznis planu i dokumentaciji prema već usvojenim pravilima pristupa;
* omogućava funkcionalnost ocjenjivanja čija se pravila razrađuju u Poglavlju 13.

Platforma **ne** zakazuje drugu sjednicu, ne poziva Podnositeljke, ne vodi termine, ne evidentira prisustvo / nedolazak, ne sprovodi usmeno obrazloženje, ne evidentira njegov završetak i **ne** otključava tehnički kriterijum 10.

---

# 13. Individualno ocjenjivanje

Status poglavlja: USVOJENO

Ovo poglavlje određuje individualno ocjenjivanje članova Komisije na Platformi.

Ne određuje dodatne bodove, prosjeke, konačnu ocjenu Prijave, prag od 30 bodova, rang-listu, iznose ni treću sjednicu. Ti tokovi pripadaju Poglavlju 14 ili kasnijim poglavljima.

Poglavlje koristi rezultat prethodnih faza, uključujući Poglavlje 11, bez njihovog ponovnog definisanja. Unos bodova je dozvoljen tek nakon potvrđenog **Da / Da / Da** (Poglavlje 11).

Poglavlje 12 ostaje usvojeno: usmeno obrazloženje je van Platforme; kriterijum 10 **nije** tehnička Platform kapija.

Osnov: `KN-BM-003` §4.3, §12; Poglavlja 3.4, 3.5, 4.7, 4.8, 9, 10, 11 i 12 ovog dokumenta.

## 13.1. Individualno ocjenjivanje članova Komisije

Svaki od **pet** članova Komisije individualno ocjenjuje svaku Prijavu koja je do tog trenutka ispunila sve prethodno propisane uslove za nastavak do individualnog ocjenjivanja, uključujući potvrđeno **Da / Da / Da** prema Poglavlju 11.

Predsjednik Komisije učestvuje kao **jedan od pet** ocjenjivača.

Svih pet članova ima **istu težinu** pri individualnom ocjenjivanju.

Svaki član vrši **sopstveno** individualno ocjenjivanje.

Ovo poglavlje **ne** nabraja prethodne uslove i **ne** ponavlja model Poglavlja 11.

Ne uvodi se rangiranje, prosjek, dodatni bodovi, iznos ni kolektivni rezultat Komisije.

## 13.2. Kriterijumi i skala ocjenjivanja

Individualno ocjenjivanje sadrži tačno **10** pozitivnih kriterijuma.

Svaki kriterijum ocjenjuje se **cijeli broj** od **1 do 5**.

* **1** — najniži stepen odgovaranja navedenom kriterijumu;
* **5** — potpuno odgovara navedenom kriterijumu.

Kriterijumi **nijesu** ponderisani.

Svih 10 kriterijuma je **obavezno** za završavanje individualnog ocjenjivanja.

Pozitivni kriterijumi (`KN-BM-003` §12.1; čl. 19):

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

Kriterijum 10 je kriterijum usmenog obrazloženja. Poslovni redoslijed unosa uređuje Poglavlje 12. Ovo poglavlje **ne** mijenja tu granicu.

Ne uvode se dodatni bodovi, prag od 30 bodova, prosjeci, konačna ocjena Prijave ni rang-lista.

## 13.3. Nema nacrta individualne ocjene

**Nema nacrta** individualnog bodovanja.

Član unosi svih **10** ocjena odjednom. Svaka ocjena mora biti cijeli broj **1–5**.

Prije konačne predaje Platforma zahtijeva **eksplicitnu potvrdu** da je ocjena konačna.

Dok predaja nije potvrđena, ocjena **nije** sačuvana kao konačna. Nema čuvanja djelimičnog unosa radi kasnije izmjene.

Granica nepromjenjivosti je ta potvrđena konačna predaja, **ne** samo popunjenost kriterijuma 10.

Kriterijum 10, prema poslovnom postupku Poglavlja 12, ocjenjuje se nakon što je usmeno obrazloženje sprovedeno.

Platforma **ne** kontroliše tehnički kada se unosi ocjena kriterijuma 10. Ne uvodi se posebno zaključavanje / otključavanje kriterijuma 10. Kriterijum 10 **nema** zasebno tehničko stanje. Ne uvodi se oznaka da je usmeno obrazloženje održano.

## 13.4. Završavanje individualnog ocjenjivanja

Individualno ocjenjivanje može se završiti **samo** kada su unesene ocjene za svih 10 kriterijuma.

Član eksplicitno potvrđuje da je individualna ocjena **konačna**.

Platforma zahtijeva **potvrdu** te radnje.

Nakon potvrde, individualno ocjenjivanje postaje **konačno**.

Ocjene kriterijuma i Ostale napomene se nakon završavanja **ne** mogu mijenjati.

Ne uvodi se automatsko završavanje samo zato što su sva polja popunjena. Ne uvodi se ponovno otvaranje, ovlašćenje predsjednika da mijenja tuđu ocjenu, ovlašćenje Administratora konkursa, Administratora platforme ili Super administratora da mijenja ocjene, ni uređivanje završenih ocjena.

## 13.5. Tajnost individualnog ocjenjivanja

Dok je cjelokupan ciklus individualnog ocjenjivanja **otvoren**, svaki član Komisije vidi **samo sopstvene** individualne ocjene.

Predsjednik Komisije **nema** privilegovan uvid u individualne ocjene drugih članova dok taj ciklus traje.

Administrator konkursa, Administrator platforme i Super administrator **ne** dobijaju pristup individualnim ocjenama, prosjecima, zbirnim rezultatima ni rang-listi dok je ciklus individualnog ocjenjivanja otvoren.

Podnositeljka **ne** dobija pristup individualnim ocjenama članova Komisije u ovom poglavlju.

Individualne ocjene drugih članova postaju dostupne Komisiji **tek** kada svih **pet kanonskih mjesta** završi individualno ocjenjivanje **svih** Prijava koje su ušle u ciklus individualnog ocjenjivanja i kada je prigovorni postupak završen: nema otvorenog roka za podnošenje prigovora i nema podnesenog prigovora o kojem Komisija još nije odlučila. Serverski uslov je `zenskoCommissionDisclosureIsAllowed()`. On ne mijenja `isIndividualScoringCycleComplete()`. Dok je uslov netačan, odgovor članu sadrži samo njegove ocjene i napomene. Direktan `evaluation.create` i `evaluation.show` ne zaobilaze tu kapiju.

Ovo poglavlje **ne** određuje kasniju javnu objavu ni pristup Podnositeljke rezultatima.

## 13.6. Ostale napomene

Svaki član Komisije može, za konkretnu Prijavu koju individualno ocjenjuje, unijeti **Ostale napomene**.

Polje je **opciono**.

Napomena pripada konkretnom članu Komisije i konkretnoj Prijavi. Odnosi se na individualno ocjenjivanje Prijave **kao cjeline**.

**Nije** zaseban kriterijum ocjenjivanja. **Ne** dodaje i **ne** oduzima bodove.

Ista tajnost kao za individualne ocjene:

* dok je ciklus individualnog ocjenjivanja otvoren, član vidi sopstvene Ostale napomene;
* napomene drugih članova **ne** otkrivaju se ranije samo zato što su svi članovi ocjenili jednu konkretnu Prijavu;
* napomene drugih članova mogu se otkriti zajedno sa njihovim individualnim ocjenama nakon završetka **cjelokupnog** ciklusa individualnog ocjenjivanja i završetka prigovornog postupka iz §13.5.

Ostale napomene **nijesu** Napomena predsjednika Komisije iz Poglavlja 11 o eliminatornim kriterijumima. Napomena iz Poglavlja 11 je jedinstveno polje Obrasca 3 koje pripada eliminatornoj provjeri. Ostale napomene člana Komisije ostaju opcione napomene uz individualno ocjenjivanje.

Ne uvode se napomene po pojedinačnom kriterijumu.

## 13.7. Granica prema Poglavlju 14

Poglavlje 13 obuhvata:

* individualne ocjene kriterijuma;
* odsustvo nacrta;
* eksplicitnu potvrdu konačne predaje;
* nepromjenjivost nakon završavanja;
* tajnost;
* opcione Ostale napomene.

Poglavlje 13 **ne** određuje:

* dodatne bodove;
* prosjek po kriterijumu;
* ukupni prosjek;
* konačnu ocjenu Prijave;
* prag od 30 bodova;
* preliminarnu rang-listu;
* pravila jednakih bodova;
* predloženi iznos sredstava;
* treću sjednicu;
* kolektivnu odluku Komisije.

To pripada Poglavlju 14 ili kasnijim poglavljima.

---

# 14. Rang-lista, iznosi i treća sjednica

Status poglavlja: USVOJENO

Ovo poglavlje određuje zbirne rezultate, dodatne bodove, konačnu ocjenu, prag od 30 bodova, preliminarnu i konačnu rang-listu, treću sjednicu Komisije, zaključke Podržava / Odbija i predložene iznose podrške.

Poglavlje **ne** rješava Poglavlje 11. Koristi rezultat prethodnih faza, bez njihovog ponovnog definisanja.

Poglavlja 12 i 13 ostaju usvojena. Ovo poglavlje **ne** mijenja individualno ocjenjivanje, odsustvo nacrta, završavanje, nepromjenjivost individualnih ocjena ni tajnost dok ciklus traje.

Ne određuje predlog Odluke, predlaganje Sekretarijatu, zatvaranje Konkursa, arhivu, konačnu Odluku ni objavu. Ti tokovi pripadaju Poglavlju 15.

Osnov: `KN-BM-003` §4.3, §12.5, §12.6, §13; Poglavlja 3.5, 4.9–4.12, 12 i 13 ovog dokumenta.

## 14.1. Završetak individualnog ocjenjivanja i formiranje zbirnih rezultata

Poglavlje 14 počinje kada svih **pet** članova Komisije završi individualno ocjenjivanje **svih** Prijava koje su do tog trenutka ispunile sve prethodno propisane uslove za nastavak postupka i ušle u ocjenjivanje, i kada je prigovorni postupak završen prema §13.5.

Završetak je **globalan** za cjelokupan ciklus individualnog ocjenjivanja, **ne** po pojedinačnoj Prijavi.

Ovo poglavlje **ne** nabraja prethodne uslove i **ne** uvodi model prolaska Poglavlja 11.

Kada je cjelokupan ciklus individualnog ocjenjivanja završen, Platforma **automatski** prelazi na formiranje zbirnih rezultata.

Za početak zbirnog proračuna **nije** potrebna radnja Predsjednika Komisije niti Administratora konkursa.

Tek u tom globalnom trenutku prestaje granica tajnosti iz Poglavlja 13. Članovi Komisije tada mogu vidjeti konačne individualne ocjene drugih članova i zbirne rezultate.

Ponašanje preliminarne rang-liste određuje §14.6.

## 14.2. Prosječne ocjene

Za svaki od 10 kriterijuma ocjenjivanja:

prosječna ocjena kriterijuma = zbir konačnih individualnih ocjena svih pet članova Komisije / 5

U proračun ulaze ocjene **svih pet kanonskih mjesta**. Djelilac je **uvijek 5**. Ne dijeli se brojem trenutno aktivnih članova.

Kriterijumi imaju **istu težinu**. Ne uvodi se ponderisanje kriterijuma.

Svaka prosječna ocjena kriterijuma zaokružuje se na **dvije decimale**. Ta zaokružena vrijednost koristi se u daljem proračunu.

Ovo poglavlje **ne** propisuje programsku funkciju zaokruživanja.

## 14.3. Dodatni bodovi

Predsjednik Komisije može, u ime Komisije, evidentirati osnov za dodatne bodove konkretne Prijave čim raspolaže potrebnim podacima za utvrđivanje tog osnova.

**Ne** mora čekati završetak cjelokupnog ciklusa individualnog ocjenjivanja.

Predsjednik evidentira ostvareni osnov. Platforma primjenjuje **fiksan** broj bodova za taj osnov. Platforma **ne** odlučuje samostalno da li je činjenični osnov ispunjen.

Kanonski dodatni bodovi (`KN-BM-003` §12.6; čl. 19):

* **+1** — prisustvo Info danu i obuci za izradu Biznis plana, za tekuću godinu;
* **+2** — neregistrovano fizičko lice koje planira registraciju **preduzetnice**, ili neregistrovano fizičko lice koje planira osnivanje **privrednog društva**. **Nije** dozvoljen registrovanoj preduzetnici niti registrovanom privrednom društvu. Stara formulacija „planira da registruje biznis“ **nije** kanonska;
* **+2** — evidencija Zavoda za zapošljavanje duže od 12 mjeseci;
* **+3** — inovativna i/ili zelena biznis ideja.

Bodovi su **kumulativni**. Maksimum dodatnih bodova = **8**.

Dodatni bodovi **nijesu** jedanaesti kriterijum ocjenjivanja i **nijesu** individualno ocjenjivanje člana Komisije.

Rano evidentiranje osnova **ne** smije otkriti niti na drugi način uticati na tajne individualne ocjene iz Poglavlja 13.

**Server-side authority za +2 (`bonus_new_business`):** Predsjednik može označiti osnov, ali Platforma **nameće** podobnost na serveru. Ako klijent pošalje `bonus_new_business=true` za nepodobnu prijavu, vrijednost se **normalizuje / ignoriše** i efektivni bonus je **0**. Stale nevalidna vrijednost (npr. ranije sačuvan flag nakon što prijava više nije podobna) takođe **ne** smije dati +2. Ne uvodi se novi tok dokaza ni novo stanje Prijave.

Razlikuje se:

* **unos** — Predsjednik može evidentirati osnov i prije globalnog završetka ocjenjivanja, i smije ga mijenjati **samo dok je globalni ciklus još otvoren**;
* **zaključavanje dodatnih bodova** — nastaje u trenutku završetka cjelokupnog ciklusa, **prije** otključavanja zbirnih rezultata i rang-liste;
* **konačna vidljivost zbirnih rezultata i rang-liste** — ostaje uređena granicom tajnosti Poglavlja 13 i §14.1 / §14.6, i **ne** smije prethoditi konačnosti dodatnih bodova.

Nakon zaključavanja dodatni bodovi **ne** mogu se mijenjati preko Platforme od strane Predsjednika, ostalih članova Komisije, Administratora konkursa, Administratora platforme ni Super administratora. **Ne** uvodi se postupak ponovnog otvaranja ni ispravke.

Ako posljednji ovlašćeni upis koji zatvara globalni ciklus sadrži i dodatne bodove Predsjednika, Platforma ih evidentira **prije** zbirne finalizacije.

**PO USVOJENO** (`KN-BM-003` §12.6).

## 14.4. Konačna ocjena

konačna ocjena Prijave = zbir 10 prosječnih ocjena kriterijuma + dodatni bodovi

Maksimum = **58** bodova.

Platforma izračunava konačnu ocjenu. **Nije** ručno izmjenjivo polje ocjene.

U proračun ulaze prosječne ocjene kriterijuma zaokružene na dvije decimale iz §14.2. Konačna ocjena se prikazuje na **dvije decimale**.

Matematički, konačna ocjena konkretne Prijave može biti izračunljiva kada su svih pet članova završili individualno ocjenjivanje te Prijave i kada su evidentirani podaci o dodatnim bodovima.

To **ne** završava globalni ciklus ocjenjivanja, **ne** prestaje tajnost ciklusa i **ne** formira preliminarnu rang-listu ranije.

Dok je globalni ciklus individualnog ocjenjivanja **još otvoren**, ako Predsjednik ispravi evidentirani osnov dodatnih bodova, Platforma **automatski** preračunava izvedenu konačnu ocjenu. Nakon završetka cjelokupnog ciklusa dodatni bodovi su zaključani i konačna ocjena se formira od zaključanih dodatnih bodova; rang-lista postaje vidljiva tek tada.

Individualne ocjene ostaju zaključane prema Poglavlju 13.

Ne uvodi se trajna zaključanost konačne ocjene već pri prvom matematičkom izračunu. Granicu rang-liste određuje §14.6. Zaključanost rezultata Poglavlja 14 određuje §14.10.

## 14.5. Prag od 30 bodova

Prag od **30 bodova** odnosi se na **konačnu ocjenu**, uključujući dodatne bodove.

Ako je konačna ocjena **< 30**:

* Prijava ostaje na preliminarnoj rang-listi;
* prikazuje se ispod praga od 30 bodova;
* **ne** može dobiti finansijsku podršku;
* **ne** dodjeljuje se iznos podrške;
* **ne** uvodi se posebno osnovno stanje Prijave „Odbijena“ samo zbog ocjene ispod 30;
* na trećoj sjednici se **ne** odbija dodatno samo zbog praga.

Ako je konačna ocjena **≥ 30**:

* Prijava je iznad praga;
* može se razmatrati za finansijsku podršku;
* ocjena ≥ 30 **ne garantuje** podršku.

Platforma automatski utvrđuje da li je ocjena ispod ili iznad praga. To je matematička posljedica, **ne** diskrecija Komisije.

## 14.6. Preliminarna rang-lista

Preliminarna rang-lista formira se **automatski** tek kada je završen **cjelokupan globalni** ciklus individualnog ocjenjivanja i kada nema otvorenog roka ni neriješenog prigovora. Prije toga se ne upisuje kao dostupna lista i direktan zahtjev ne prikazuje rangirane prijave. Kada su uslovi već ispunjeni, a upis je bio preskočen, isti postojeći upis izvršava se na zaključavanju posljednje potrebne ocjene, na konačnoj odluci po prigovoru i na direktnom otvaranju liste. Prikaz koristi sačuvani `ranking_position`, a ne red tabele. Ponovljeno otvaranje ne mijenja već upisane pozicije. Zatvoren i završen konkurs se tim zahtjevom ne prepisuje. Ne uvodi se scheduler. Postupci koji zavise od te liste, uključujući zaključak predsjednika koji se oslanja na formiran rang, čekaju isti uslov.

Redoslijed je po konačnoj ocjeni, od najviše ka nižoj.

Ne uvodi se ručno premještanje od strane Predsjednika Komisije, člana Komisije niti Administratora konkursa.

Postoji **jedna** poslovna rang-lista. Prag od 30 bodova može se vizuelno označiti. To **ne** stvara dvije odvojene poslovne liste.

Sve Prijave koje su ušle u pozitivno ocjenjivanje ostaju na listi, uključujući one ispod 30 bodova.

Prijave sa istom konačnom ocjenom imaju **isti rang**. Koriste se **dijeljene** pozicije. Primjer: `1, 2, 3, 4, 4, 6`. Ako tri prijave dijele četvrto mjesto: `1, 2, 3, 4, 4, 4, 7`.

Unutar grupe sa istom ocjenom prikaz je: prvo otpočinjanje (`business_stage` = započinjanje), zatim razvoj (`business_stage` = razvoj), zatim stabilan tehnički redoslijed prijava iste faze. Taj prikaz ne mijenja bodove ni dijeljenu rang-poziciju i nije prednost pri dodjeli sredstava.

Isti redoslijed koriste preliminarna rang-lista, konačna rang-lista, ekran Komisije, štampa i dokument koji prikazuje rang.

Tehnički identifikator Prijave, `redni_broj`, vrijeme podnošenja i abeceda **nisu** poslovni rang. Identifikator služi samo kao stabilan redoslijed prijava iste faze i istih bodova.

Vidljivost preliminarne rang-liste:

* svih pet članova Komisije može je vidjeti;
* Predsjednik Komisije ima istu vidljivost rezultata, uz funkcije evidentiranja zaključaka Komisije koje mu pripadaju;
* Administrator konkursa može **vidjeti** preliminarnu rang-listu, ali **ne** može mijenjati ocjene, dodatne bodove, pozicije niti zaključke Komisije;
* Podnositeljka **ne** dobija pristup preliminarnoj rang-listi u ovom poglavlju;
* preliminarna rang-lista se u ovom poglavlju **ne** objavljuje javno.

## 14.7. Treća sjednica Komisije

Komisija zakazuje treću sjednicu u roku od **7 dana** od održavanja **druge sjednice i usmenih obrazloženja / intervjua** (čl. 20; `KN-BM-003` §13.2).

Koristi se formulacija **7 dana**. Ne tumači se kao 7 radnih dana.

Rok **ne** teče od završetka ocjenjivanja niti od formiranja preliminarne rang-liste.

Poslovni tok:

* usmeno obrazloženje;
* individualno ocjenjivanje;
* završetak cjelokupnog ciklusa ocjenjivanja;
* preliminarna rang-lista;
* treća sjednica.

Na trećoj sjednici Komisija razmatra preliminarnu rang-listu.

Za Prijave sa konačnom ocjenom **≥ 30** utvrđuje **Podržava** ili **Odbija**. Gdje utvrdi Podržava, utvrđuje predloženi iznos podrške.

Jednaki bodovi prikazuju se prema §14.6. Taj prikaz ne određuje zaključak Komisije.

Prijave ispod 30 bodova **ne** odbijaju se dodatno samo zbog ocjene.

Obavezno je prisustvo **svih pet** članova Komisije.

Organizacija i održavanje treće sjednice su **van Platforme**.

Platforma **ne** upravlja:

* zakazivanjem;
* pozivima;
* lokacijom;
* prisustvom;
* elektronskim prisustvom;
* otvaranjem / zatvaranjem sjednice;
* opštim elektronskim glasanjem.

Predsjednik Komisije na Platformi, u ime Komisije, evidentira zaključke Komisije.

Ne uvodi se opšti tok elektronskog glasanja. Jednaki bodovi ne otvaraju glasanje o prednosti finansiranja. Predsjednik evidentira pojedinačne zaključke prema §14.9.

## 14.8. Podržava / Odbija, iznosi i raspodjela

### 14.8.1. Podržava / Odbija

Za svaku Prijavu sa konačnom ocjenom **≥ 30** Komisija na trećoj sjednici utvrđuje **Podržava** ili **Odbija**.

Predsjednik Komisije evidentira zaključak na Platformi, u ime Komisije.

Prijave sa ocjenom **< 30** **ne** dobijaju dodatni zaključak Odbija samo zbog ocjene.

### 14.8.2. Ručni unos iznosa

Ako je zaključak **Podržava**, Predsjednik ručno unosi **predloženi iznos podrške**.

Platforma **ne** popunjava taj iznos automatski i **ne** postavlja ga kao podrazumijevanu vrijednost.

Poslovni naziv je **predloženi iznos podrške**. Postojeći tehnički identifikator polja, ako postoji u implementaciji (npr. `approved_amount`), **nije** poslovni naziv.

### 14.8.3. Maksimum 20% / 10% / 5%

Platforma određuje primjenjivi maksimum prema čl. 18 (`KN-BM-003` §13.4):

* **20%** — biznis plan za inovativne djelatnosti i/ili zeleno preduzetništvo;
* **10%** — fizička lica / preduzetnice / društva kojima ranije **nijesu** dodjeljivana budžetska sredstva Opštine Kotor za ovu podršku;
* **5%** — preduzetnice / društva kojima su ranije dodjeljivana budžetska sredstva za podršku ženskom preduzetništvu.

Osnovica je ukupni iznos definisan Javnim konkursom za tekuću godinu, prema usvojenom tumačenju čl. 18.

Usvojeno pravilo preklapanja. **Ne** otvara se ponovo:

* ako istovremeno postoji osnov za **5%** i **20%**, primjenjuje se **20%**;
* ako istovremeno postoji osnov za **10%** i **20%**, primjenjuje se **20%**;
* procenti se **ne** sabiraju.

Predsjednik i dalje ručno unosi predloženi iznos. Platforma **ne dozvoljava** iznos iznad primjenjivog maksimuma.

20% je **maksimalna granica**, ne automatski dodijeljeni iznos.

### 14.8.4. Ograničenje traženim iznosom

Maksimalna podrška za konkretnu Prijavu ne može preći:

* iznos koji je Podnositeljka zatražila; i
* primjenjivi maksimum 20% / 10% / 5%.

Gornja granica u ovoj tački je **manja** od te dvije vrijednosti.

### 14.8.5. Preostala sredstva

Platforma stalno izračunava:

preostala sredstva = ukupan iznos Konkursa − zbir već predloženih iznosa podrške

Predloženi iznos **ne** može preći preostala raspoloživa sredstva.

Stvarni maksimum za unos je stoga ograničen:

1. traženim iznosom;
2. primjenjivim maksimumom 20% / 10% / 5%;
3. preostalim sredstvima Konkursa.

Platforma **ne** dodjeljuje preostali iznos automatski. Komisija odlučuje. Predsjednik evidentira.

### 14.8.6. Redoslijed raspodjele

Komisija razmatra Prijave za finansiranje prema redoslijedu preliminarne rang-liste, od najviše rangirane naniže.

Za svaku Prijavu sa ocjenom **≥ 30**:

* Komisija utvrđuje Podržava ili Odbija;
* ako je Podržava, Predsjednik evidentira predloženi iznos uz sva usvojena ograničenja;
* ako je Odbija, sredstva ostaju raspoloživa i raspodjela se nastavlja na sljedeću Prijavu.

Odbija **ne** prekida raspodjelu i **ne** sprečava niže rangiranu Prijavu da dobije podršku.

Prijave sa jednakim bodovima uređuje §14.9.

### 14.8.7. Djelimična podrška zbog preostalog budžeta

Ako Prijava dođe na red, a preostala sredstva Konkursa su manja od iznosa koji bi inače mogla dobiti:

* Komisija odlučuje da li će je podržati preostalim raspoloživim iznosom;
* Platforma prikazuje i nameće preostali iznos kao maksimum;
* Platforma ga **ne** dodjeljuje automatski.

Ako Komisija **ne** podrži Prijavu tim smanjenim iznosom, zaključak je **Odbija**.

Kada preostala sredstva padnu na nulu, nijedna kasnija Prijava **ne** može dobiti finansijsku podršku.

### 14.8.8. Odbija — obavezno obrazloženje

Za Prijavu sa ocjenom **≥ 30** kod koje Komisija utvrdi **Odbija**:

* detaljno tekstualno obrazloženje je **obavezno**;
* Predsjednik ga evidentira na Platformi, u ime Komisije;
* Platforma **ne** dozvoljava završavanje konačnog zaključka Odbija bez tog obrazloženja.

Ne uvodi se katalog razloga, šifra razloga, proizvoljan minimalni broj karaktera ni nove kategorije odbijanja.

Prijave sa ocjenom **< 30** **ne** zahtijevaju ovo obrazloženje Odbija samo zato što su ispod praga.

### 14.8.9. Podržava — obrazloženje

Ako je zaključak **Podržava**:

* predloženi iznos podrške je **obavezan**;
* zasebno tekstualno obrazloženje **nije** obavezno;
* Platforma može dozvoliti opcionu napomenu / obrazloženje Komisije;
* taj tekst **nije** uslov završavanja.

Postojeći prikaz ili podatak može već sadržati obrazloženje za podržane Prijave. To ga **ne** čini obaveznim.

### 14.8.10. Završenost za konkretnu Prijavu

Za Prijavu sa ocjenom **≥ 30**:

**Podržava** je završena kada su evidentirani zaključak Podržava i predloženi iznos podrške, i kada iznos zadovoljava sva ograničenja iz §14.8.

**Odbija** je završena kada su evidentirani zaključak Odbija i obavezno detaljno obrazloženje, i kada **nije** dodijeljen predloženi iznos podrške.

Prijave sa ocjenom **< 30** **ne** zahtijevaju unos Podržava / Odbija samo da bi ova faza bila završena.

Završenost jedne Prijave **sama po sebi ne** formira konačnu rang-listu. Globalnu završenost određuje §14.10.

## 14.9. Jednaki bodovi

**Status (ACTIVE):** Funkcionalni zahtjev je usklađen sa `KN-BM-003` §13.6 v1.0.24. Ranije pravilo obavezne prednosti otpočinjanja pri finansiranju više nije važeće. Istorijski zapisi ostaju.

Ovo poglavlje razdvaja pet stvari:

1. bodovanje ostaje neizmijenjeno;
2. rang-pozicija se dijeli kada je konačna ocjena ista;
3. redoslijed prikaza unutar te grupe stavlja otpočinjanje ispred razvoja;
4. Komisija ručno odlučuje Podržava ili Odbija za svaku prijavu;
5. finansijske kontrole ostaju traženi iznos, limit od 20% za potvrđeni zeleni ili inovativni bonus, već sačuvane dodjele i budžet.

### 14.9.0. Rang i prikaz

Prijave sa jednakom konačnom ocjenom imaju istu rang-poziciju. Naredna različita ocjena preskače zauzeta mjesta. Primjeri su u §14.6.

Prikaz unutar grupe: otpočinjanje, pa razvoj, pa stabilan tehnički redoslijed iste faze. Preliminarna lista, konačna lista, ekran Komisije, štampa i generisani dokument koriste taj isti redoslijed. Prikaz ne mijenja `final_score` ni `ranking_position`.

### 14.9.1. Odluka Komisije

Redoslijed prikaza ne stvara obaveznog primaoca sredstava. Aplikacija ne upisuje Podržava niti Odbija zbog faze biznisa.

Predsjednik unosi zaključak bilo kojim redoslijedom. Iznos unosi ručno. Odbijanje zahtijeva obrazloženje iz §14.8.8. Komisija može odbiti obje prijave, podržati obje u okviru budžeta, ili kombinovati ta dva zaključka.

Kada više prijava iste faze dijeli ocjenu, a raspoloživa sredstva ne pokrivaju zbir njihovih traženih iznosa, obrazloženje je obavezno i za Podržava i za Odbija. To ne bira dobitnika.

Isti rang ne rezerviše sredstva jedne prijave na teret druge. Neriješena prijava strogo višeg ranga i dalje rezerviše iznos do svog zahtjeva, u granicama budžeta i limita od 20% kada je bonus potvrđen. Već sačuvana dodjela umanjuje ostatak.

### 14.9.2. Evidentiranje

Predsjednik na Platformi evidentira zaključak i, kada je obavezan, tekst obrazloženja. Ne evidentira se poseban osnov „otpočinjanje biznisa“ kao razlog automatske dodjele. Ne uvodi se elektronsko glasanje ni odnos glasova.

Zaključak:

* ne mijenja konačnu ocjenu;
* ne mijenja dijeljenu poziciju;
* ne nastaje automatski iz redoslijeda prikaza.

### 14.9.4. Redoslijed u toku

Redoslijed:

1. završen ciklus individualnog bodovanja;
2. utvrđen `final_score`;
3. utvrđen dijeljeni `ranking_position` i redoslijed prikaza (§14.6);
4. Predsjednik evidentira Podržava ili Odbija i ručni iznos prema §14.8;
5. konačna rang-lista i Predlog nastaju kada su zaključci za prijave sa ocjenom od najmanje 30 bodova potpuni.

Unos je moguć bilo kojim redoslijedom. Iznos se odbija kada prelazi budžet, traženi iznos ili limit od 20% za potvrđeni zeleni ili inovativni bonus. Prednost prikaza otpočinjanja nije razlog odbijanja upisa niti razlog blokade Predloga i zatvaranja. Prvo uspješno čuvanje odluke koja do tada nije postojala trajno je zaključava. Odluka sačuvana ranije, bez vremena zaključavanja, ostaje ispravljiva. Limiti 10% i 5% se ovim pravilom ne mijenjaju.

Ako ista faza dijeli ocjenu, a sredstva ne pokrivaju grupu, nedostajuće obrazloženje i dalje sprečava završetak. To je kontrola teksta, ne izbora dobitnika.

## 14.10. Konačna rang-lista

### 14.10.1. Automatsko formiranje

Platforma **automatski** formira konačnu rang-listu kada su završeni svi potrebni rezultati treće sjednice.

Za Prijave sa ocjenom **≥ 30** mora biti završena Podržava prema §14.8 ili Odbija prema §14.8.

Konačna rang-lista zadržava dijeljene pozicije i redoslijed prikaza iz §14.6. Ne blokira se zato što Komisija nije podržala prijavu za otpočinjanje. Nedostajući zaključak za prijavu sa ocjenom od najmanje 30 bodova, ili nedostajuće obavezno obrazloženje, i dalje sprečava završetak.

Prijave sa ocjenom **< 30** **ne** zahtijevaju dodatni zaključak Komisije samo radi formiranja konačne rang-liste.

Ne uvodi se zasebno dugme „Formiraj konačnu rang-listu“, ručni početak od strane Predsjednika, niti ručni početak od strane Administratora konkursa.

### 14.10.2. Sadržaj

Preliminarna i konačna rang-lista su **dva stanja iste** poslovne rang-liste, ne dva odvojena poslovna objekta.

Konačna rang-lista zadržava:

* redoslijed po konačnoj ocjeni;
* dijeljene pozicije za jednake ocjene.

Odluke o finansiranju **ne** prepisuju ocjene niti pozicije.

Konačna rang-lista prikazuje najmanje poslovne podatke već usvojene za ovaj model, uključujući:

* poziciju;
* konačnu ocjenu;
* identifikaciju Podnositeljke / Biznis plana;
* traženi iznos;
* ishod finansiranja;
* predloženi iznos podrške gdje je Prijava podržana;
* relevantne podatke o zaključku Komisije.

Za Prijave sa ocjenom **≥ 30** koje su Odbija, detaljno obrazloženje ostaje dio evidentiranog zaključka Komisije.

Za Prijave sa ocjenom **< 30** prikazuje se činjenica da prag **nije** ostvaren, bez uvođenja novog osnovnog stanja Prijave.

Usvojeni V1 prikaz ostaje prezentacioni zahtjev (`KN-BM-003` §13.7; Poglavlje 4.12 ovog dokumenta). Potpisivanje ostaje fizički, van Platforme, prema već usvojenom pravilu.

### 14.10.3. Zaključavanje

Kada Platforma automatski formira konačnu rang-listu, rezultat Poglavlja 14 je **zaključan**.

Nakon toga, u redovnom toku Konkursa, niko **ne** smije mijenjati podatke koji određuju tu konačnu rang-listu, uključujući:

* konačne individualne ocjene;
* dodatne bodove;
* konačnu ocjenu;
* pozicije na rang-listi;
* zaključak Podržava / Odbija;
* predloženi iznos podrške;
* redoslijed prikaza jednakih bodova;
* evidentirano obrazloženje / napomenu Komisije.

Ne uvodi se ovlašćenje Administratora konkursa, poslovno ovlašćenje Super administratora, „otključaj rang-listu“, ponovno otvaranje niti tok uređivanja nakon konačne rang-liste.

Ako budući pravni zahtjev bude zahtijevao postupak ispravke, to se određuje posebno. Ovo poglavlje ga **ne** uvodi.

### 14.10.4. Vidljivost i nepromjenjivost

Nakon formiranja:

* svih pet članova Komisije može vidjeti cjelokupnu konačnu rang-listu;
* Administrator konkursa može je vidjeti;
* niko je **ne** smije mijenjati.

Izričito **ne** mijenjaju je: Predsjednik Komisije, drugi član Komisije, Administrator konkursa, Administrator platforme, niti Super administrator samo zbog platformske uloge.

Podnositeljka **ne** dobija pristup samo zato što je konačna rang-lista formirana.

Konačna rang-lista se u ovom poglavlju **ne** objavljuje javno.

Javna / konačna objava Odluke pripada Poglavlju 15.

## 14.11. Granica prema Poglavlju 15

Poglavlje 14 završava se kada su:

* završeno individualno ocjenjivanje;
* izračunati zbirni rezultati i konačne ocjene;
* formirana preliminarna rang-lista;
* održana treća sjednica;
* evidentirani potrebni zaključci Komisije;
* raspodijeljeni predloženi iznosi podrške prema usvojenim ograničenjima;
* Platforma automatski formirala konačnu rang-listu;
* konačna rang-lista zaključana i nepromjenjiva.

Konačna rang-lista je **izlaz** Poglavlja 14 i **ulaz** u Poglavlje 15.

Ovo poglavlje **ne** ulazi u Poglavlje 15.

Izričito **ne** obuhvata:

* generisanje / izradu predloga Odluke;
* predlaganje / dostavu Sekretarijatu za razvoj preduzetništva, komunalne poslove i saobraćaj;
* zatvaranje Konkursa;
* arhiviranje;
* konačnu Odluku tog Sekretarijata;
* objavu konačne Odluke;
* tok obavještavanja / objave prema Podnositeljki;
* drugi / ponovljeni Konkurs.

---

# 15. Predlog Odluke, zatvaranje, arhiva i objava

Status poglavlja: USVOJENO

Ovo poglavlje određuje tok od zaključane konačne rang-liste do Predloga Odluke, nastanka zvanične Odluke, zaključivanja Konkursa, arhive i objavljivanja zvanične Odluke na Platformi.

Poglavlje **ne** mijenja Poglavlje 14. Konačna rang-lista ostaje zaključana. Nema novog ocjenjivanja ni nove selekcije.

Kanonski redoslijed:

* zaključana konačna rang-lista;
* Platforma generiše Predlog Odluke;
* Komisija provjerava Predlog;
* Predlog se štampa;
* van Platforme se dostavlja sekretaru nadležnog Sekretarijata;
* sekretar pregleda i fizički potpisuje;
* fizičkim potpisom Predlog postaje zvanična Odluka;
* sekretar van Platforme obavještava Komisiju;
* Predsjednik Komisije zaključuje Konkurs;
* Konkurs se istovremeno smatra arhiviranim;
* Administrator konkursa postavlja elektronski primjerak fizički potpisane zvanične Odluke;
* Administrator konkursa objavljuje taj zvanični primjerak na Platformi.

**Predlog Odluke nije zvanična Odluka.** Generisanje na Platformi **ne** predstavlja donošenje Odluke. Zvanična Odluka nastaje fizičkim potpisom sekretara **van Platforme**. Zaključivanje Konkursa **nije** donošenje Odluke.

Osnov: `KN-BM-003` §4.2, §4.3, §4.5, §13.8, §14, §15; Poglavlja 3.3, 3.5, 4.12 i 14 ovog dokumenta.

## 15.1. Polazna tačka — zaključana konačna rang-lista

Poglavlje 15 počinje kada Platforma formira konačnu rang-listu prema Poglavlju 14.

Konačna rang-lista je zaključani rezultat rada Komisije i **ulaz** u postupak Predloga Odluke i zvanične Odluke.

U Poglavlju 15 **nema**:

* ponovnog ocjenjivanja;
* nove selekcije;
* izmjene individualnih ocjena;
* izmjene dodatnih bodova;
* izmjene konačnih ocjena;
* izmjene pozicija;
* izmjene zaključka Podržava / Odbija;
* izmjene predloženih iznosa podrške;
* izmjene redoslijeda prikaza jednakih bodova;
* izmjene obrazloženja / napomena Komisije;
* izmjene drugih zaključanih podataka konačne rang-liste.

Predlog Odluke i svi naredni koraci koriste zaključanu konačnu rang-listu kao izvor rezultata. Ovo poglavlje **ne** razrađuje ponovo pravila Poglavlja 14.

## 15.2. Predlog Odluke

### 15.2.1. Generisanje Predloga Odluke

Predlog Odluke je šablonski dokument. Platforma ga generiše iz zaključane konačne rang-liste i drugih već evidentiranih podataka Konkursa potrebnih za dokument.

Predsjednik Komisije pokreće generisanje postojećom funkcijom **„Generiši Odluku“**, u ime Komisije. Predsjednik **nije** samostalni donosilac Predloga.

Predsjednik **ne** sastavlja Predlog ručno i **ne** odlučuje ponovo o rezultatima.

Platforma popunjava unaprijed definisani šablon. Šablon može obuhvatiti:

* podržane Biznis planove;
* Podnositeljke;
* konačne ocjene;
* predložene iznose podrške;
* ukupna raspoloživa i dodijeljena sredstva;
* druge već evidentirane podatke Konkursa potrebne za šablon.

Šablon može sadržati unaprijed definisani pravni osnov, dispozitiv, članove, obrazloženje i mjesto za potpis sekretara.

Ovo poglavlje **ne** zamrzava konkretan tekst šablona jedne godišnje instance. Ne pretvara postojeći prikaz na Platformi u kanonski tekst ovog dokumenta.

Postojeći UI ili kod može koristiti naziv „Odluka“. To **ne** određuje poslovno značenje. Dokument nastao ovom funkcijom je **Predlog Odluke**.

### 15.2.2. Izvor podataka i nepromjenljivost rezultata

Predlog koristi zaključane podatke konačne rang-liste i druge već evidentirane podatke Konkursa potrebne za šablon.

Generisanje **ne može** mijenjati:

* podržane Prijave;
* konačne ocjene;
* pozicije / rang;
* predložene iznose podrške;
* druge zaključane rezultate.

Funkcija „Generiši Odluku“ **nije** editor rezultata i **nije** slobodni editor dokumenta.

### 15.2.3. Status generisanog dokumenta

Dokument nastao funkcijom „Generiši Odluku“ je **Predlog Odluke**.

Generisanjem:

* **ne** nastaje zvanična Odluka Sekretarijata;
* Konkurs se **ne** zaključuje;
* dokument se **ne** objavljuje kao zvanična Odluka;
* **ne** vrši se dostavljanje zvanične Odluke.

Samo nadležni sekretar fizičkim potpisom pretvara Predlog u zvaničnu Odluku, prema §15.3.2.

### 15.2.4. Potpisi i Predlog Odluke

Generisanje Predloga na Platformi **ne** uvodi novi elektronski postupak potpisivanja.

Potpisi članova Komisije koji se odnose na konačnu rang-listu ostaju vezani za konačnu rang-listu, prema već usvojenom pravilu Poglavlja 14. **Ne** prenose se kao elektronski potpisi Predloga.

Ne uvodi se:

* pet elektronskih potpisa Predloga;
* status „čeka potpis“, „djelimično potpisan“ ili „potpisan“ za Predlog;
* elektronsko potpisivanje Predloga;
* novi signing workflow.

Ako je fizički potpis na Predlogu potreban prema formalnom postupku, odvija se **van Platforme**.

## 15.3. Postupanje sa Predlogom i nastanak zvanične Odluke

### 15.3.1. Provjera Predloga Odluke od strane Komisije

Nakon generisanja Komisija provjerava Predlog prije upućivanja Sekretarijatu.

Provjera potvrđuje da dokument odgovara zaključanoj konačnoj rang-listi i rezultatima Komisije.

Provjera **nije** novi krug odlučivanja. Komisija kroz provjeru **ne** mijenja zaključane rezultate.

Ako je Predlog ispravan:

* štampa se;
* fizički se dostavlja sekretaru Sekretarijata za razvoj preduzetništva, komunalne poslove i saobraćaj.

Platforma u V1 **ne** upravlja fizičkim slanjem dokumenta sekretaru.

### 15.3.2. Potpis sekretara i nastanak zvanične Odluke

Sekretar **van Platforme** prima i pregleda Predlog.

Ako ga prihvata, fizički ga potpisuje.

**Fizičkim potpisom sekretara Predlog Odluke postaje zvanična Odluka** Sekretarijata za razvoj preduzetništva, komunalne poslove i saobraćaj.

Prije fizičkog potpisa dokument je Predlog.

Generisanje, provjera, štampanje ili fizička dostava sekretaru **sami po sebi** ne čine dokument zvaničnom Odlukom.

Platforma **nema**:

* elektronsko prihvatanje sekretara;
* elektronski potpis sekretara;
* poseban workflow Sekretarijata;
* checkbox „sekretar prihvatio“;
* status prihvatanja sekretara;
* poslovni korak `proposed_at` ili sličan zapis samo radi ovog toka.

### 15.3.3. Obavještavanje Komisije

Nakon fizičkog potpisa sekretar **van Platforme** obavještava Komisiju da je Predlog prihvaćen i da je nastala zvanična Odluka.

Platforma **ne** evidentira posebno ovo obavještenje.

Nakon tog obavještenja Predsjednik Komisije može koristiti funkciju „Zaključi Konkurs“ (§15.4).

To je poslovna odgovornost Predsjednika. Platforma **ne** provjerava elektronski da je fizički potpis izvršen niti da je obavještenje stiglo.

## 15.4. Zatvaranje Konkursa

### 15.4.1. Ko i kada zaključuje Konkurs

Konkurs zaključuje **isključivo Predsjednik Komisije**, kao poslovnu radnju, postojećom funkcijom **„Zaključi Konkurs“**.

Predsjednik to radi **tek nakon** što ga sekretar van Platforme obavijesti da je Predlog fizički potpisan i postao zvanična Odluka.

Zaključivanje:

* **nije** automatsko;
* **ne** izvršava ga Sekretarijat;
* **ne** izvršava ga Administrator konkursa;
* **ne** izvršava ga Administrator platforme / Super administrator kao poslovnu radnju.

Platforma **ne** provjerava elektronski fizički potpis sekretara.

Postojeći UI ili kod može koristiti drugi natpis za istu funkciju. Poslovni naziv radnje je **„Zaključi Konkurs“**.

### 15.4.2. Posljedice zaključivanja

Klikom na „Zaključi Konkurs“ konkretni Konkurs prelazi u završeno stanje. Postupak Konkursa na Platformi smatra se zaključenim.

Zaključivanje **ne** mijenja:

* konačnu rang-listu;
* rezultate Komisije;
* konačne ocjene;
* predložene iznose podrške;
* zvaničnu Odluku.

Zaključivanje **nije** donošenje Odluke. Zvanična Odluka već postoji fizičkim potpisom sekretara.

Zaključivanje **nije** objavljivanje Odluke.

Detaljne funkcionalne zabrane, autorizacija i server-side enforcement nakon zaključivanja pripadaju Poglavlju 16.

## 15.5. Arhiva

### 15.5.1. Automatsko arhiviranje zaključenog Konkursa

Zaključivanjem se Konkurs **istovremeno** tretira kao arhiviran.

Nema posebnog poslovnog koraka niti dugmeta „Arhiviraj“. Nije potrebna dodatna radnja Predsjednika Komisije, Administratora konkursa ili Administratora platforme.

Arhiviranje **ne** mijenja rezultate. Arhivirani Konkurs ostaje sačuvan kao istorijski zapis.

Arhiviranje **nije** objavljivanje Odluke.

## 15.6. Konačna Odluka Sekretarijata

### 15.6.1. Zvanična Odluka kao dokument za objavljivanje

Zvanična Odluka je dokument nastao fizičkim potpisom sekretara na prethodno generisanom Predlogu.

Platforma nakon zaključivanja **ne** generiše novu konačnu Odluku.

Zaključivanje samo po sebi **ne** pretvara Predlog u zvaničnu Odluku.

Za dalje postupanje relevantan je fizički potpisani primjerak zvanične Odluke.

### 15.6.2. Čuvanje zvanične Odluke na Platformi

Uvodi se **ciljna** funkcionalnost čuvanja elektronskog primjerka fizički potpisane zvanične Odluke na Platformi, povezanog sa konkretnim Konkursom.

Ovo poglavlje **ne** tvrdi da je ta funkcionalnost već implementirana. Definiše je kao cilj.

### 15.6.3. Postavljanje potpisane Odluke

Administrator konkursa postavlja na Platformu elektronski primjerak fizički potpisane zvanične Odluke.

Postavljanje se vrši **nakon** što je Predsjednik zaključio Konkurs.

Postavljanjem:

* Odluka se **ne** donosi;
* Administrator konkursa **ne** potvrđuje rezultate;
* **ne** mijenja se rang-lista;
* **ne** mijenjaju se ocjene;
* **ne** mijenja se zaključak Podržava / Odbija;
* **ne** mijenjaju se predloženi iznosi podrške.

Radnja samo evidentira zvanični dokument uz konkretni Konkurs.

### 15.6.4. Integritet zvanične Odluke

Administrator konkursa postavlja elektronski primjerak fizički potpisane Odluke **u cjelini**.

Elektronski primjerak fizički potpisane zvanične Odluke pripada konkretnom Konkursu.

Dokument predstavlja zvanični primjerak Odluke za konkretni Konkurs.

Dokument se **ne** uređuje kroz Platformu. Platforma iz dokumenta **ne** izračunava ponovo rezultate. Postavljanje dokumenta **ne** mijenja zaključanu konačnu rang-listu.

Korekcija pogrešno **objavljenog** primjerka uređena je u §15.7.5. Korekcija **nije** uređivanje dokumenta kroz Platformu.

Ovo poglavlje **ne** određuje format fajla, maksimalnu veličinu, naziv fajla, storage lokaciju ni tehničke validacije. To pripada tehničkoj specifikaciji.

## 15.7. Objavljivanje i dostavljanje

### 15.7.1. Objavljivanje zvanične Odluke na Platformi

Nakon postavljanja potpisane zvanične Odluke Administrator konkursa objavljuje Odluku na Platformi.

Izvor zvanične Odluke je modul **Konkursi**. Javni kanal objave je postojeća platformska funkcionalnost **FT-004 Obavještenja**.

**Ne** uvodi se paralelni javni sistem objavljivanja Odluke.

Javni objekat je **elektronski primjerak fizički potpisane zvanične Odluke** Sekretarijata.

**Ne** objavljuje se:

* živi, ponovo generisani Predlog kao zamjena za zvanični dokument;
* nepotpisani Predlog;
* ponovo generisana rang-lista kao zamjena za zvaničnu Odluku;
* postojeći živi HTML prikaz Predloga (`competition_decision_html`) kao zvanična Odluka.

`competition_decision_html` **nije** zvanična Odluka i **ne** smije biti javni objekat zvanične Odluke.

Objavljivanje je **posebna radnja** nakon postavljanja. Objavljivanje **ne** mijenja rezultate niti rang-listu.

Objava na Platformi **nije** donošenje Odluke. Administrator konkursa objavljuje već donesenu zvaničnu Odluku, u skladu sa Poglavljem 3.3.

### 15.7.2. Rok za objavljivanje Odluke

Zvanična Odluka mora biti objavljena najkasnije u roku od **45 dana od isteka roka za podnošenje Prijava**.

Rok se **ne** računa od:

* generisanja Predloga;
* fizičkog potpisa sekretara;
* zaključivanja Konkursa.

Ovo je poslovni rok. Ne uvodi se automatska objava 45. dana niti novo ponašanje za prekoračenje roka bez posebne poslovne odluke.

### 15.7.3. Dostavljanje Odluke podržanim Podnositeljkama

Zvanična Odluka se **van Platforme** dostavlja samo Podnositeljkama čiji su Biznis planovi Odlukom **podržani** za dodjelu sredstava.

Ne dostavlja se kroz Platformu. Ne uvodi se email, Platform notification, PDF prilog ni link kao obavezni sistemski workflow dostave.

Dostava **ne** obuhvata sve Podnositeljke samo zato što imaju Podnesenu Prijavu.

Predmet dostavljanja je **zvanična Odluka**, ne Predlog.

### 15.7.4. Ostali kanali javnog objavljivanja

Platforma je odgovorna za objavljivanje zvanične Odluke na **digital.kotor.me**.

Ostali propisani kanali objavljivanja, uključujući internet stranicu Opštine Kotor, oglasnu tablu Opštine i medije (uključujući lokalni javni emiter), odvijaju se **van Platforme**.

Platforma njima **ne** upravlja i **ne** evidentira njihovo izvršenje.

### 15.7.5. Korekcija pogrešno objavljenog primjerka

Ako je Administrator konkursa objavio pogrešan elektronski primjerak zvanične Odluke:

1. Administrator konkursa objavljuje ispravan primjerak.
2. Ispravni primjerak predstavlja **novu javnu objavu**.
3. Prethodna pogrešna objava uklanja se iz aktivnog javnog prikaza.
4. Pogrešni dokument nakon korekcije **ne** smije biti javno dostupan, uključujući pristup preko prethodnog javnog URL-a.
5. Pogrešna objava ostaje interno evidentirana radi traga.
6. Korekcija elektronskog primjerka:
   * **nije** donošenje nove Odluke;
   * **nije** izmjena fizički donesene Odluke;
   * **ne** mijenja zaključanu konačnu rang-listu;
   * **ne** mijenja rezultate;
   * **ne** mijenja odluku Podržava / Odbija;
   * **ne** mijenja predložene iznose podrške.

Javni kanal korekcije je isti kao i za prvu objavu: **FT-004 Obavještenja**. Izvor ostaje modul Konkursi.

Ovo poglavlje **ne** određuje tehničku realizaciju čuvanja, javnog URL-a ni internog traga.

## 15.8. Mogućnost raspisivanja drugog Konkursa

Ako sredstva namijenjena podršci ženskom preduzetništvu nijesu utrošena, odnosno nijesu u potpunosti raspoređena do kraja trećeg kvartala, može se raspisati drugi Konkurs.

Poglavlje 15 evidentira **isključivo** ovu poslovnu mogućnost. Kanonska razrada ostaje u `KN-BM-003` §13.8.

Ovo poglavlje **ne** određuje kreiranje drugog Konkursa, novu instancu, kopiranje konfiguracije, rokove, iznose ni workflow drugog Konkursa.

## 15.9. Granica prema Poglavlju 16

Poglavlje 15 završava poslovni tok:

* zaključana konačna rang-lista;
* Predlog Odluke;
* zvanična Odluka;
* zaključivanje / arhiva;
* objavljivanje zvanične Odluke na Platformi.

Detaljne funkcionalne zabrane, authorization pravila i server-side enforcement kojima se štite zaključani rezultati i završeni Konkurs pripadaju **Poglavlju 16**.

Ovo poglavlje ih **ne** razrađuje.

---


# 16. Funkcionalne zabrane i zaštita poslovnih pravila

Status poglavlja: USVOJENO

Ovo poglavlje definiše funkcionalne zabrane i zaštitu pravila usvojenih u Poglavljima 7–15.

**Ne** uvodi nove poslovne tokove, nova osnovna stanja, nove entitete, novu radnju „Arhiviraj Konkurs“, override mehanizme ni izuzetke za privilegovane platformske uloge.

Ovo poglavlje **štiti** i pravila Poglavlja 11: blokadu unosa bodova do potvrđenog **Da / Da / Da**, zaključavanje eliminatornih odgovora i Napomene nakon potvrđenog odbijanja, i onemogućeno bodovanje dok važi eliminatorni rezultat. **Ne** ponavlja i **ne** mijenja ta pravila.

Osnov: Poglavlja 7–15 ovog dokumenta; `KN-BM-003` §4.2–§4.5, §7, §10, §14, §15.

## 16.1. Obuhvat funkcionalnih zabrana

Poglavlje 16 **ne** uvodi nove poslovne tokove. Definiše funkcionalnu zaštitu pravila i ograničenja usvojenih u Poglavljima 7–15.

Kada je prethodnim poglavljima određena zabrana, zaključavanje ili ograničenje pristupa, Platforma mora spriječiti izvršenje zabranjene radnje. Nije dovoljno samo sakriti dugme, link ili drugi element korisničkog interfejsa.

Zabranjena radnja **ne** smije postati moguća korišćenjem neposrednog URL-a ili identifikatora, alternativne dostupne putanje ili privilegovane platformske uloge.

Uloga Administratora platforme ili Super administratora sama po sebi **ne** daje poslovno pravo zaobilaženja pravila Konkursa, izvršenja radnje koja pripada drugom akteru ili izmjene zaključanih podataka.

Konkretnu tehničku realizaciju ovih zabrana ovo poglavlje **ne** određuje.

## 16.2. Zaključavanje Prijave i zabrana naknadne dopune

Prijava u stanju **Podnesena** zaključava se u trenutku uspješnog konačnog podnošenja. Njen podneseni sadržaj više se **ne** može mijenjati.

Prijava koja do isteka roka ostane **U pripremi**, nakon isteka roka ostaje samo dostupna za pregled. **Ne** može se dalje uređivati, brisati niti konačno podnijeti.

Nakon isteka roka **nije** dozvoljena naknadna dopuna zaključane Prijave kroz administrativnu provjeru, Prigovor ili kasniju fazu postupka.

Administrativna provjera i Prigovor mogu proizvoditi nove podatke postupka. **Ne** smiju mijenjati zaključani sadržaj Prijave.

Završen Prigovor **ne** može se ponovo otvoriti. **Ne** može se vratiti u **Podnesen**. **Ne** može se ponovo odlučivati o istom Prigovoru.

Privilegovana platformska uloga **ne** daje pravo zaobilaženja ove zabrane.

## 16.3. Privatnost i pristup Prijavama

Dok rok za podnošenje Prijava traje, Komisija **nema** pristup pojedinačnim Prijavama niti zbirnom broju Prijava.

Nakon isteka roka Komisiji mogu biti dostupne **samo** Prijave u stanju **Podnesena** za konkretni Konkurs.

Prijava koja je ostala **U pripremi** **ne** smije postati dostupna Komisiji nakon isteka roka, niti kroz alternativnu putanju.

Pristup imaju **samo aktivni članovi Komisije** dodijeljene konkretnom Konkursu. Opšta uloga člana Komisije **ne** daje pristup Prijavama drugih Konkursa.

Ovlašćeni član Komisije ima pravo **pregleda** kompletne **Podnesene** Prijave i prateće dokumentacije. **Nema** pravo preuzimanja pratećih dokumenata.

Zaštita pristupa mora važiti i pri neposrednom pristupu URL-u ili identifikatoru.

Administrator platforme i Super administrator **ne** dobijaju poslovno pravo pristupa sadržaju pojedinačne Prijave samo na osnovu privilegovane platformske uloge.

## 16.4. Zaštita individualnog ocjenjivanja

Dok traje individualno ocjenjivanje, svaki član Komisije vidi **samo sopstvene** individualne ocjene i sopstvene Ostale napomene.

Predsjednik Komisije **nema** privilegovan pristup individualnim ocjenama drugih članova.

Tajnost traje do završetka **kompletnog** ciklusa individualnog ocjenjivanja: dok svih pet **kanonskih mjesta** Komisije ne završe ocjenjivanje svih Prijava koje pripadaju tom ciklusu.

Konačna predaja individualne ocjene može se izvršiti samo kada su unesene važeće ocjene za svih **10** kriterijuma, u rasponu **1–5**, uz eksplicitnu potvrdu.

**Ostale napomene** su opcione i **ne** blokiraju završavanje ocjenjivanja.

Dok predsjednik nije potvrdio **Da / Da / Da** za sva tri eliminatorna kriterijuma Obrasca 3, Platforma **ne** omogućava unos individualnih ocjena nijednom članu Komisije. Nakon potvrđenog odbijanja zbog najmanje jednog **Ne\***, unos ocjena ostaje onemogućen dok važi taj rezultat, odnosno do drugačijeg konačnog ishoda Prigovora. Detalj: Poglavlje 11.

**Ne** uvodi se tehnički gate kojim bi Platforma provjeravala završetak usmenog obrazloženja Biznis plana za kriterijum 10.

Nakon potvrđene konačne predaje individualna ocjena postaje zaključana. **Ne** može se izmijeniti, ponovo otvoriti niti vratiti u izmjenjivo stanje, uključujući kroz privilegovanu administrativnu ulogu.

Zbirni rezultati mogu nastati **tek** nakon završetka kompletnog ciklusa individualnog ocjenjivanja.

## 16.5. Zaštita konačnog rezultata

Kada je konačna rang-lista formirana prema Poglavlju 14, ona predstavlja **zaključani** konačni rezultat Komisije.

Nakon zaključavanja **ne** mogu se mijenjati podaci koji čine ili određuju konačni rezultat, uključujući:

* konačne ocjene;
* poredak;
* zaključak Podržava / Odbija;
* predloženi iznos podrške;
* dijeljene rang-pozicije i redoslijed prikaza jednakih bodova.

Pravila o pragu od 30 bodova, maksimalnim iznosima podrške, raspoloživim sredstvima, redoslijedu raspodjele, djelimičnom preostalom iznosu i jednakim bodovima moraju se poštovati prema Poglavlju 14. **Ne** mogu se zaobići alternativnom radnjom ili privilegovanom ulogom.

Ovo poglavlje **ne** ponavlja algoritam obračuna i rangiranja iz Poglavlja 14.

## 16.6. Predlog Odluke, zvanična Odluka i zaključivanje

Radnja **„Generiši Odluku“** koristi zaključani konačni rezultat za formiranje Predloga Odluke. **Ne** smije mijenjati konačnu rang-listu niti druge zaključane rezultate.

Generisani dokument ostaje **Predlog Odluke**. Samim generisanjem **ne** postaje zvanična Odluka Sekretarijata.

Zvanična Odluka Sekretarijata nastaje fizičkim potpisom nadležnog sekretara **van Platforme**.

Platforma **ne** uvodi elektronsko potpisivanje sekretara, dugme za elektronsko prihvatanje, checkbox potvrde potpisa niti drugi tehnički preduslov potpisa.

Predsjednik Komisije poslovno izvršava radnju **„Zaključi Konkurs“** nakon što bude obaviješten da je Odluka fizički potpisana. Platforma **ne** provjerava taj fizički događaj kao tehnički preduslov.

Radnja **„Zaključi Konkurs“** **ne** smije mijenjati konačni rezultat. **Nije** usvajanje, potpisivanje, objavljivanje niti dostavljanje Odluke.

Elektronska kopija fizički potpisane zvanične Odluke čuva se na Platformi kao cjelovit dokument. Objavljivanje te kopije je **zasebna** radnja. Javni kanal objave je **FT-004 Obavještenja**.

Korekcija pogrešno objavljenog primjerka uređena je u §15.7.5.

Korekcija **ne** mijenja zaključanu konačnu rang-listu, rezultate, odluku Podržava / Odbija ni predložene iznose. Povučeni pogrešni primjerak **ne** smije ostati javno dostupan. Interni trag pogrešne objave ostaje.

## 16.7. Nepovratnost završenog Konkursa

Nakon radnje **„Zaključi Konkurs“** Konkurs je završen i prelazi u arhivski režim.

Završeni Konkurs **ne** može se ponovo otvoriti radi nastavka ili ponavljanja konkursnog postupka.

Privilegovana platformska uloga **nije** način za ponovno otvaranje završenog Konkursa niti za izmjenu zaključanih rezultata.

Kasnije čuvanje i objavljivanje zvanične Odluke Sekretarijata **nije** ponovno otvaranje Konkursa.

Dodatno usvojena pravila §16.8–§16.16 određuju lifecycle elektronskog primjerka zvanične Odluke na Platformi. **Ne** mijenjaju §16.1–§16.7. **Ne** mijenjaju zaključane rezultate Konkursa. **Ne** predstavljaju donošenje Odluke na Platformi. Vlasnik lifecycle-a je modul **Konkursi**. **FT-004 Obavještenja** ostaje javni kanal dostupnosti, ne vlasnik dokumenta i ne generički CMS zvanične Odluke.

## 16.8. Poslovni naziv zvanične Odluke

Administrator konkursa obavezno unosi **poslovni naziv** zvanične Odluke.

Platforma **ne** generiše poslovni naziv automatski.

Originalni filename PDF fajla **nije** poslovni naziv.

Poslovni naziv se unosi pri objavi, pri ponovnoj objavi i, kada je dozvoljena ispravka metapodataka, pri toj ispravci.

## 16.9. Poslovni datum objave

Administrator konkursa određuje **poslovni datum objave**.

Poslovni datum:

* može biti današnji;
* može biti raniji;
* **ne** može biti budući.

Poslovni datum objave **odvojen** je od tehničkog vremena izvršenja radnje.

Tehnički timestamp izvršenja radnje Platforma evidentira **automatski**. Taj tehnički zapis je **nepromjenjiv**.

Poslovni datum se određuje pri objavi, pri ponovnoj objavi i, kada je dozvoljena ispravka metapodataka, pri toj ispravci.

## 16.10. Korekcija pogrešnog PDF primjerka

Korekcija pogrešno objavljenog elektronskog primjerka ostaje uređena u §15.7.5 i §16.6. Ovo pravilo to potvrđuje u lifecycle skupu i **ne** uvodi drugi tok korekcije.

Ako je Administrator konkursa objavio pogrešan PDF primjerak:

* novi ispravni primjerak zamjenjuje prethodni u javnom prikazu;
* javno postoji **samo jedna** važeća objava;
* prethodni PDF **nije** javno dostupan, uključujući pristup preko prethodnog javnog URL-a;
* prethodni primjerak i trag objave ostaju interno;
* korekcija **ne** mijenja rezultate, rang-listu, bodove, odluku Podržava / Odbija ni predložene iznose.

Korekcija **nije** povlačenje iz §16.12. Korekcija **nije** trajno brisanje iz §16.14. Korekcija koristi **novi** ispravni primjerak, ne isti PDF.

## 16.11. Ispravka metapodataka objavljene Odluke

Administrator konkursa može, **bez zamjene PDF-a**, ispraviti:

* poslovni naziv dokumenta;
* poslovni datum objave.

PDF ostaje isti.

Poslovni datum i nakon ispravke **ne** može biti budući.

Revizijski trag **mora** sačuvati:

* prethodnu vrijednost;
* novu vrijednost;
* korisnika koji je izvršio ispravku;
* tehničko vrijeme izmjene.

Ispravka metapodataka **nije** korekcija primjerka iz §16.10. **Nije** nova objava. **Ne** mijenja rezultate, rang-listu, bodove ni iznose.

## 16.12. Povlačenje objave

Administrator konkursa može povući **trenutno objavljenu** zvaničnu Odluku sa javnog prikaza.

Nakon povlačenja:

* Odluka se više **ne** prikazuje među javnim Obavještenjima;
* PDF **nije** javno dostupan ni preko direktnog javnog URL-a;
* Odluka i PDF ostaju interno sačuvani;
* Platforma evidentira ko je izvršio povlačenje i kada;
* konkurs, prijave, bodovi, rang-lista, dodijeljeni iznosi i rezultati ostaju nepromijenjeni;
* povučeni primjerak **može** kasnije biti ponovo objavljen prema §16.13.

Povlačenje **nije** trajno brisanje. Povlačenje **nije** korekcija primjerka iz §16.10.

Javni kanal prestanka prikaza i prestanka javne dostupnosti je **FT-004 Obavještenja**. Izvor ostaje modul Konkursi.

## 16.13. Ponovna objava povučene Odluke

Administrator konkursa može ponovo objaviti povučenu Odluku **bez ponovnog učitavanja PDF-a**.

Prilikom ponovne objave:

* koristi se isti sačuvani PDF;
* Administrator obavezno određuje poslovni naziv dokumenta;
* Administrator obavezno određuje poslovni datum objave;
* poslovni datum **ne** smije biti budući;
* Platforma automatski evidentira novi tehnički trenutak objavljivanja;
* prethodna objava i povlačenje ostaju u internom revizijskom tragu;
* javno ponovo postoji **samo jedna** važeća objava.

Ponovna objava **nije** korekcija primjerka. Ponovna objava **nije** trajno brisanje. Ponovna objava **ne** mijenja rezultate, rang-listu, bodove ni iznose.

Razlika ostaje:

* **povlačenje** — isti PDF ostaje sačuvan i može ponovo biti objavljen;
* **trajno brisanje** — PDF se fizički uklanja i ne može biti vraćen; za kasniju objavu potreban je novi primjerak.

## 16.14. Trajno brisanje elektronskog primjerka zvanične Odluke

Administrator konkursa može trajno obrisati elektronski primjerak zvanične Odluke u dvije situacije:

* **prethodno objavljeni** primjerak;
* **učitani** elektronski primjerak koji još **nije** bio objavljen.

Za prethodno objavljeni primjerak trajno brisanje znači:

* PDF se fizički uklanja iz čuvanja na Platformi;
* PDF više **nije** dostupan ni javno ni kroz administrativni interfejs;
* javna objava se uklanja;
* direktni javni URL više **nije** dostupan;
* obrisani PDF **nije** moguće vratiti kroz Platformu.

Za učitani primjerak koji još nije bio objavljen:

* nema javne objave koju treba povući;
* Platforma **ne** izmišlja Notice;
* PDF se fizički i nepovratno briše;
* PDF više **nije** dostupan kroz administrativni interfejs;
* obrisani PDF **nije** moguće vratiti kroz Platformu.

Revizijski trag se **ne** briše.

Za prethodno objavljeni primjerak Platforma trajno mora sačuvati najmanje:

* činjenicu da je Odluka postojala;
* naziv dokumenta;
* poslovni datum objave;
* podatak o njenom prethodnom objavljivanju;
* korisnika koji je izvršio trajno brisanje;
* tehničko vrijeme trajnog brisanja;
* činjenicu da je izvršeno trajno brisanje.

Za učitani primjerak koji još nije bio objavljen Platforma zadržava odgovarajući interni audit trag da je učitani primjerak postojao, da nije bio objavljen, ko je izvršio trajno brisanje, tehničko vrijeme brisanja i činjenicu trajnog brisanja.

Sam PDF se nakon trajnog brisanja **ne** čuva.

Za trajno brisanje **nije** potrebno unositi obrazloženje razloga.

Korisnički interfejs mora zahtijevati **eksplicitnu potvrdu** prije pokretanja trajnog brisanja i jasno upozoriti da PDF neće biti moguće vratiti.

Ako fizičko trajno brisanje nije završeno i primjerak ostane u pending stanju:

* Platforma mora Administratoru konkursa prikazati da trajno brisanje nije završeno;
* mora omogućiti akciju „Ponovi trajno brisanje“;
* retry nastavlja isti proces trajnog brisanja nad **istim** primjerkom;
* pending primjerak **ne** postaje normalna aktivna Odluka;
* normalne lifecycle akcije nad pending primjerkom **nisu** dozvoljene;
* nakon uspješnog završetka primjerak više **nije** dio CURRENT poslovnog prikaza;
* audit istorija ostaje.

Trajno brisanje **nije** povlačenje iz §16.12. Trajno obrisani primjerak **ne** može se ponovo objaviti. Trajno brisanje **ne** mijenja rezultate, rang-listu, bodove ni iznose.

## 16.15. Nova Odluka nakon trajnog brisanja

Nakon trajnog brisanja prethodne Odluke Administrator konkursa može učitati i objaviti **novi primjerak** zvanične Odluke za isti Konkurs.

Novi primjerak:

* predstavlja novi zapis;
* ima novi PDF;
* ima obavezni poslovni naziv koji unosi Administrator;
* ima poslovni datum objave;
* ima sopstveni tehnički trag učitavanja i objavljivanja;
* **ne** vraća niti mijenja prethodno obrisani PDF.

Interni revizijski trag mora omogućiti slijed:

Odluka A → objavljena → trajno obrisana → Odluka B → objavljena

Na javnom prikazu postoji samo trenutno važeća Odluka.

Nova Odluka **ne** mijenja rezultate konkursa, bodove, rang-listu niti dodijeljene iznose.

## 16.16. Javni prikaz važeće Odluke

Građanin vidi samo **trenutno važeću** objavu:

* poslovni naziv;
* poslovni datum objave;
* važeći PDF.

Građanin **ne** vidi:

* tehničke timestampove;
* istoriju korekcija;
* prethodne nazive ili poslovne datume;
* identitet Administratora konkursa;
* povučene, zamijenjene ili trajno obrisane dokumente.

Javni panel i javni URL ostaju kanal **FT-004 Obavještenja**. FT-004 **ne** uvodi generički CMS lifecycle Obavještenja radi ovih pravila. FT-004 uključuje ili isključuje javnu dostupnost konkretne objave prema naredbi izvornog modula Konkursi.

---


# 17. V1 granica

Status poglavlja: USVOJENO

Ovo poglavlje određuje funkcionalni obuhvat V1 na Platformi. **Ne** uvodi nove poslovne tokove, nova pravila, nova stanja, nove entitete ni nove uloge.

**Ne** ponavlja detaljna pravila Poglavlja 7–15. **Ne** ponavlja funkcionalne zabrane Poglavlja 16. **Ne** određuje prihvatne kriterijume ni sljedivost.

Poglavlje 11 je **USVOJENO** i ulazi u obuhvat V1. Ovo poglavlje **ne** ponavlja njegova pravila.

Osnov: Poglavlja 1.2, 3–16 ovog dokumenta; `KN-BM-003` §15.3.

## 17.1. Obuhvat V1

V1 obuhvata kompletan konkursni tok koji Platforma podržava od konfiguracije konkretnog Konkursa do objavljivanja već donesene zvanične Odluke Sekretarijata.

U obuhvat ulaze funkcionalnosti definisane Poglavljima 3–16, uključujući:

* aktere i osnovna stanja;
* konfiguraciju Konkursa i Komisije;
* objavu i rok;
* Prijavu i njeno zaključavanje;
* privatnost i pristup Komisije;
* administrativnu provjeru, eliminatorne kriterijume na Obrascu 3 i Prigovor;
* individualno ocjenjivanje;
* formiranje rang-liste i iznosa;
* generisanje Predloga Odluke;
* zaključivanje i arhiviranje Konkursa;
* čuvanje i objavljivanje potpisane zvanične Odluke;
* funkcionalnu zaštitu usvojenih zabrana.

Detaljna pravila tih poglavlja ovdje se **ne** prepisuju.

Čuvanje i objavljivanje fizički potpisane zvanične Odluke jeste **ciljna V1 sposobnost**. **Ne** postaje funkcionalnost van V1 samo zato što trenutno nije potpuno implementirana.

## 17.2. Funkcionalnosti van V1

Nakon objavljivanja zvanične Odluke, van V1 ostaju:

* pojedinačna Rješenja;
* pravni lijekovi poslije konačne Odluke;
* Ugovori;
* isplata sredstava;
* praćenje realizacije;
* kontrola namjene sredstava;
* naknadne izmjene Odluke zbog odustanka.

**Obrazac 4 / Obrazac 4a — granica elektronskog Konkursi ŽP V1:** Odluka propisuje poslovnu obavezu korisnice da Sekretarijatu podnese **Obrazac 4 — Izvještaj o realizaciji biznis plana** i **Obrazac 4a — Finansijski izvještaj** sa pratećom dokumentacijom. Poslovna obaveza **postoji**. Obrazac 4 i Obrazac 4a **nijesu** dio elektronskog workflow-a modula Konkursi u ŽP V1. Postojeći `reports/*` runtime **nije** predmet ovog profila.

Platforma u V1 **ne** upravlja ovim poslovnim radnjama:

* elektronskim vođenjem sjednica Komisije;
* organizacijom, evidencijom prisustva, nedolaska i pomjeranja termina usmenog obrazloženja;
* fizičkim potpisivanjem dokumenata;
* elektronskim prihvatanjem ili potpisivanjem Odluke od Sekretarijata;
* dostavljanjem zvanične Odluke podržanim Podnositeljkama.

V1 **ne** uvodi:

* tehničku provjeru kojom bi Platforma utvrđivala da je usmeno obrazloženje završeno prije ocjene;
* tehnički preduslov potpisa Sekretarijata;
* elektronsko glasanje Komisije;
* ponovno otvaranje završene individualne ocjene;
* ponovno otvaranje završenog Konkursa;
* posebnu radnju „Arhiviraj Konkurs“.

Detaljan tok eventualnog drugog Konkursa **nije** predmet ovog dokumenta. Ostaje samo već usvojena mogućnost njegovog raspisivanja prema `KN-BM-003`.

## 17.3. Zamjena člana Komisije nakon individualnog ocjenjivanja

Trenutno **nema** otvorenih ni odloženih zavisnosti V1.

Usvojeno poslovno pravilo (`KN-BM-003` §12.7):

**Zamjena člana Komisije nema retroaktivno dejstvo.** Važi samo unaprijed, od trenutka zamjene.

Sve radnje i individualne ocjene koje je prethodni član Komisije završio prije prestanka članstva ostaju važeće. Ostaju dio istorije postupka. **Ne** brišu se. **Ne** poništavaju se. **Ne** prenose se na zamjenskog člana. **Ne** ocjenjuju se ponovo samo zato što je član zamijenjen.

Završena individualna ocjena prethodnog člana ostaje važeća individualna ocjena **tog prethodnog člana**. **Ne** postaje ocjena zamjenskog člana. Zamjenski član je **ne** može retroaktivno mijenjati.

Završeno individualno ocjenjivanje konkretne Prijave, prema Poglavljima 4.8 i 13.4, nastaje tek eksplicitnom potvrđenom konačnom predajom. **Nacrt ne postoji.**

Zamjenski član Komisije preuzima **isto kanonsko mjesto** od trenutka zamjene i nastavlja postupak **samo** za Prijave na kojima to mjesto još nema konačnu ocjenu.

Ako prethodni član **nije** završio individualno ocjenjivanje konkretne Prijave, zamjenski član nastavlja tu nezavršenu obavezu kao sopstveno naknadno ocjenjivanje. To **nije** prenos završene ocjene. Zamjenski član **ne** nasljeđuje unos prethodnog člana kao svoju završenu ocjenu.

Sama zamjena člana **ne** utiče na već završene ocjene drugih članova Komisije, već završene radnje Komisije ni istoriju postupka.

Istorija ostaje vezana za stvarnog prethodnog člana. Mehanika zamjene ostaje u Poglavlju 5.3.

---

# 18. Prihvatni kriterijumi

Status poglavlja: USVOJENO

Ovo poglavlje **ne** uvodi nova poslovna ili funkcionalna pravila.

Prihvatni kriterijumi predstavljaju **provjerljive funkcionalne ishode** pravila već usvojenih u prethodnim poglavljima ovog dokumenta.

Trenutno **nema** otvorenih zavisnosti iz §17.3. Prihvatni kriterijumi za zamjenu člana Komisije nalaze se u §18.11.

Poglavlje 11 je **USVOJENO**. Prihvatni kriterijumi za tri eliminatorna kriterijuma Obrasca 3 nalaze se u §18.10.

Svaki kriterijum koristi format **Ako / Kada / Onda**. **Ne** uvode se identifikatori `AC-*`. **Ne** određuje se konkretan test framework.

Osnov: Poglavlja 3–17 ovog dokumenta.

## 18.1. Konkurs, objava i rok

### 18.1.1 — Konfigurisan Konkurs i Komisija

**Ako:** Administrator konkursa kreira konkretan Konkurs i unese obavezne podatke potrebne za njegovu konfiguraciju. Komisija može, ali ne mora, biti dodijeljena u tom koraku.

**Kada:** konfiguracija bude uspješno sačuvana.

**Onda:** Platforma ima konkretan Konkurs sa pripadajućom konfiguracijom. Ako je Komisija dodijeljena, dalji tok se odnosi na tu Komisiju. Ako nije, Konkurs postoji bez dodijeljene Komisije.

### 18.1.2 — Objava Konkursa i istek roka za prijave

**Ako:** konkretan Konkurs ispunjava uslove za objavu i ima definisan rok za podnošenje Prijava.

**Kada:** Konkurs bude objavljen.

**Onda:** Konkurs je javno dostupan za prijavljivanje tokom propisanog perioda, a istekom roka Platforma automatski onemogućava dalje podnošenje Prijava bez posebne radnje Administratora konkursa.

### 18.1.3 — Objava bez dodijeljene Komisije

**Ako:** konkretan Konkurs ispunjava ostale uslove za objavu, a Komisija mu nije dodijeljena.

**Kada:** Administrator konkursa objavi Konkurs.

**Onda:** Platforma objavljuje Konkurs. Odsustvo Komisije **ne** odbija objavu i **ne** odgađa rok za Prijave.

### 18.1.4 — Dodjela i zamjena cijele Komisije do isteka roka

**Ako:** Konkurs je objavljen, rok za Prijave još nije istekao, a Administrator konkursa dodjeljuje postojeću Komisiju ili zamjenjuje cijelu dodijeljenu Komisiju drugom potpunom i valjanom Komisijom.

**Kada:** dodjela ili zamjena bude sačuvana.

**Onda:** Platforma prihvata dodjelu. Nakon isteka roka obična zamjena cijele već dodijeljene Komisije se odbija.

### 18.1.5 — Istek roka bez potpune i valjane Komisije

**Ako:** rok za Prijave istekne, a Konkurs nema potpunu i valjanu dodijeljenu Komisiju.

**Kada:** rok istekne.

**Onda:** rok ističe redovno; nove Prijave se ne primaju; rok se ne produžava; pristup Komisije i administrativna provjera / prva sjednica ostaju blokirani dok Administrator konkursa ne dodijeli ili ne dopuni potpunu i valjanu Komisiju. Novo stanje Konkursa se **ne** uvodi.

## 18.2. Prijava i zaključavanje

### 18.2.1 — Finalno podnošenje Prijave

**Ako:** rok za prijavljivanje traje, Prijava je **U pripremi**, a odgovarajući Obrazac 1a ili 1b i Biznis plan ispunjavaju obavezne uslove za finalno podnošenje iz Poglavlja 7.

**Kada:** Podnositeljka izvrši finalno podnošenje Prijave.

**Onda:** Platforma evidentira Prijavu kao **Podnesena**, zaključava njen sadržaj i dodjeljuje `redni_broj`.

Nedostatak pratećeg dokumenta koji prema Poglavlju 7 proizvodi samo upozorenje i **nije** uslov finalnog podnošenja **ne** smije blokirati podnošenje.

### 18.2.2 — Zaključavanje Podnesene Prijave

**Ako:** Prijava ima stanje **Podnesena**.

**Kada:** Podnositeljka ili drugi korisnik pokuša izmijeniti ili obrisati Prijavu, izmijeniti obrasce ili Biznis plan, ili dodati, zamijeniti ili ukloniti prateću dokumentaciju.

**Onda:** Platforma odbija radnju i čuva sadržaj Prijave u stanju u kojem je bio u trenutku uspješnog finalnog podnošenja.

**Podnesena** Prijava **ne** može se povući niti vratiti u stanje **U pripremi**.

### 18.2.3 — Prijava U pripremi nakon isteka roka

**Ako:** Prijava je **U pripremi** i rok za podnošenje Prijava istekne.

**Kada:** Podnositeljka pristupi Prijavi ili pokuša izvršiti radnju nad njom.

**Onda:** Platforma omogućava samo pregled i onemogućava izmjenu, brisanje i finalno podnošenje.

Prijava ostaje **U pripremi** i ostaje sačuvana. **Ne** briše se automatski. V1 **ne** uvodi automatsko naknadno brisanje.

Konkretan rok čuvanja **nije** prihvatni ishod ovog kriterijuma. **Nije** definisan ovim FS-om.

### 18.2.4 — Identitet, registrovanost, oblik i faza

**Ako:** Podnositeljka započinje ili uređuje novu Prijavu dok rok traje.

**Kada:** Platforma određuje Obrazac 1, registrovanost biznisa i fazu.

**Onda:** kanonski identitet dolazi sa Platforme i ne bira se ručno; registrovanost biznisa je zasebna činjenica DA/NE, izvedena iz kanonskog identiteta, ne iz zahtjeva. Fizičko lice bez registrovanog biznisa bira planiranog Preduzetnika / Obrazac 1a ili planirano privredno društvo OD/KD/AD/DOO / Obrazac 1b, smije samo Započinjanje, bez promjene kanonskog identiteta. Izbor je zaključan za Prijavu. Postojeća Preduzetnica ide na 1a, postojeći OD/KD/AD/DOO na 1b, i biraju Započinjanje ili Razvoj prema jednogodišnjem kriterijumu kao deklaraciju. `ostalo` nije novi V1 korisnički tip. Obrazac 2 pitanje „Da li imate registrovan biznis?“ prikazuje istu zaključanu činjenicu iz Prijave. **PO USVOJENO.**

## 18.3. Privatnost i pristup

### 18.3.1 — Privatnost Prijave tokom roka

**Ako:** rok za podnošenje Prijava za konkretan Konkurs još traje.

**Kada:** Podnositeljka, član Komisije ili Administrator konkursa pristupa podacima Konkursa.

**Onda:** Podnositeljka smije pristupiti samo svojim Prijavama. Komisija **nema** pristup pojedinačnim Prijavama niti zbirnom broju Prijava. Administrator konkursa smije vidjeti samo zbirni broj evidentiranih Prijava, bez liste, identiteta, pojedinačnih statusa, sadržaja ili mogućnosti ulaska u konkretnu Prijavu.

Zaštita mora važiti i pri neposrednom pokušaju pristupa konkretnoj Prijavi preko njenog identifikatora ili URL-a.

### 18.3.2 — Pristup Komisije nakon isteka roka

**Ako:** rok za podnošenje Prijava za konkretan Konkurs je istekao.

**Kada:** aktivni član Komisije dodijeljen tom Konkursu pristupi Prijavama.

**Onda:** Platforma omogućava pristup samo Prijavama u stanju **Podnesena** koje pripadaju tom konkretnom Konkursu.

Prijave **U pripremi** ostaju nedostupne, kao i Prijave drugih Konkursa za koje korisnik **nema** aktivno članstvo u Komisiji.

Samo posjedovanje uloge člana Komisije **nije** dovoljno za pristup Prijavama drugog Konkursa.

### 18.3.3 — Pregled prateće dokumentacije Komisije

**Ako:** član Komisije ima pravo pristupa konkretnoj **Podnesenoj** Prijavi.

**Kada:** pristupi njenoj pratećoj dokumentaciji.

**Onda:** Platforma omogućava pregled metapodataka i sadržaja dokumenta u okviru dozvoljenog pregleda, ali **ne** omogućava njegovo preuzimanje.

Ograničenje mora važiti i pri neposrednom pristupu resursu.

## 18.4. Administrativna provjera i Prigovor

### 18.4.1 — Administrativna potpunost kao stavka 1 Obrasca 3

**Ako:** Komisiji je nakon isteka roka dostupna **Podnesena** Prijava.

**Kada:** Predsjednik Komisije evidentira administrativnu potpunost kao stavku 1 Obrasca 3.

**Onda:** Platforma evidentira rezultat stavke 1 kao **Da** / **Potpuna** ili **Ne\*** / **Nepotpuna**, bez promjene osnovnog stanja Prijave i bez izmjene njenog zaključanog sadržaja.

Stavka 1 **nije** sama po sebi konačni rezultat eliminatorne provjere. Konačni rezultat nastaje potvrdom Obrasca 3 za sva tri kriterijuma (§18.10).

### 18.4.2 — Prigovor na odbijanje po eliminatornoj provjeri

**Ako:** je Prijava odbijena po eliminatornoj provjeri i Podnositeljki je poslato obavještenje o tom odbijanju i pravu na Prigovor.

**Kada:** Podnositeljka u roku od 3 dana od slanja obavještenja podnese Prigovor putem Platforme.

**Onda:** Platforma povezuje Prigovor sa konkretnom Prijavom i omogućava njegovo rješavanje bez izmjene zaključanog sadržaja Prijave, obrazaca, Biznis plana ili prateće dokumentacije.

Prigovor se odnosi na odbijanje Prijave. U okviru Prigovora mogu se osporavati utvrđeni eliminatorni razlozi. Pravo na Prigovor odnosi se na sva tri eliminatorna kriterijuma.

Ako Komisija prihvati Prigovor i nakon odluke više ne postoji eliminatorni razlog, Prijava nastavlja postupak i omogućava se individualno bodovanje.

Ako Komisija odbije Prigovor, ili ako nakon odluke i dalje postoji eliminatorni razlog, Prijava ostaje eliminisana i bodovanje se ne omogućava.

Odluka zahtijeva obavezno obrazloženje. Za **Prihvaćen** predsjednik evidentira **Otklonjen** / **Ostaje** samo za originalne **Ne\***, bez izmjene Obrasca 3. Podnositeljka prima email obavještenje; autoritativni zapis je Platforma.

Ako blagovremeni Prigovor nije podnesen, odbijanje po eliminatornoj provjeri postaje konačno za ovu fazu.

Nakon ishoda **Prihvaćen** ili **Odbijen** Platforma **ne** vraća Prigovor u **Podnesen**, **ne** omogućava ponovno odlučivanje o istom Prigovoru i **ne** omogućava privilegovani reopen.

Prigovor **ne** omogućava naknadnu dopunu ili zamjenu dokumentacije.

Ovaj kriterijum **ne** uvodi novo ponašanje Platforme vezano za istek roka Komisije od 7 dana.

## 18.5. Individualno ocjenjivanje

### 18.5.1 — Unos individualnih ocjena

**Ako:** član Komisije ima pravo da ocjenjuje konkretnu Prijavu koja je ispunila prethodno propisane uslove za nastavak postupka.

**Kada:** vrši individualno ocjenjivanje.

**Onda:** Platforma omogućava unos njegove **konačne** ocjene za svih **10** kriterijuma, pri čemu svaka ocjena mora biti cijeli broj od **1** do **5**.

Nema nacrta. Nema čuvanja djelimičnog unosa radi kasnije izmjene.

Platforma **ne** zahtijeva tehničku potvrdu održanog usmenog obrazloženja kao preduslov za ocjenjivanje kriterijuma 10.

### 18.5.2 — Završavanje individualnog ocjenjivanja

**Ako:** član Komisije ocjenjuje konkretnu Prijavu.

**Kada:** pokuša predati konačnu individualnu ocjenu.

**Onda:** Platforma smije završiti individualno ocjenjivanje samo ako postoje važeće ocjene od **1** do **5** za svih **10** kriterijuma **i** ako je data eksplicitna potvrda da je ocjena konačna.

Nedostajuća **Ostala napomena** **ne** blokira završavanje ocjenjivanja.

### 18.5.3 — Tajnost individualnog ocjenjivanja

**Ako:** kompletan ciklus individualnog ocjenjivanja još nije završen.

**Kada:** član Komisije, uključujući Predsjednika Komisije, pristupa individualnim ocjenama.

**Onda:** smije vidjeti samo svoje ocjene i svoje **Ostale napomene**.

Predsjednik Komisije **nema** privilegovan pristup ocjenama drugih članova.

Administrator konkursa, Administrator platforme, Super administrator i Podnositeljka **nemaju** pristup tuđim individualnim ocjenama, prosjecima, zbirnim rezultatima ni rang-listi.

Ocjene i **Ostale napomene** drugih članova postaju dostupne Komisiji **tek** kada svih pet **kanonskih mjesta** završi individualno ocjenjivanje svih Prijava uključenih u ciklus.

### 18.5.4 — Nepovratnost završene individualne ocjene

**Ako:** član Komisije preda **konačnu** individualnu ocjenu za konkretnu Prijavu.

**Kada:** on ili drugi korisnik pokuša izmijeniti ocjene ili **Ostale napomene**, ili ponovo otvoriti bodovanje.

**Onda:** Platforma odbija radnju i čuva završenu individualnu ocjenu neizmijenjenom.

Zabrana važi i za privilegovane platformske uloge.

Ovaj kriterijum **ne** definiše ponašanje pri zamjeni člana Komisije nakon završenog individualnog ocjenjivanja.

## 18.6. Rang-lista i iznosi

### 18.6.1 — Formiranje zbirnih rezultata

**Ako:** individualno ocjenjivanje još nije završeno za svih pet **kanonskih mjesta** Komisije i sve Prijave uključene u ciklus.

**Kada:** Platforma provjerava da li može formirati zbirne rezultate.

**Onda:** zbirni rezultati **ne** smiju biti formirani niti dostupni Komisiji.

Kada svih pet kanonskih mjesta završi individualno ocjenjivanje svih Prijava u ciklusu, Platforma formira zbirne rezultate i čini ih dostupnim Komisiji u skladu sa Poglavljem 14.

### 18.6.2 — Konačna ocjena i prag za podršku

**Ako:** kompletan ciklus individualnog ocjenjivanja je završen.

**Kada:** Platforma formira rezultat konkretne Prijave.

**Onda:** prvo zaključava dodatne bodove, zatim izračunava prosječne ocjene, primjenjuje **zaključane** dodatne bodove i formira konačnu ocjenu prema pravilima Poglavlja 14. Zbirni rezultati i rang-lista postaju dostupni tek nakon te konačnosti dodatnih bodova.

Prijava sa konačnom ocjenom manjom od **30** bodova ostaje na rang-listi ispod odgovarajuće granice i **ne** može biti označena kao **Podržava**.

Prijava sa najmanje **30** bodova može biti predmet odluke Komisije **Podržava** ili **Odbija**.

### 18.6.3 — Odluka o podršci i predloženi iznos

**Ako:** Prijava ima najmanje **30** bodova i dođe na red za odlučivanje prema rang-listi.

**Kada:** Predsjednik Komisije evidentira ishod treće sjednice.

**Onda:** Platforma omogućava evidentiranje **Podržava** ili **Odbija**.

Za **Podržava** mora biti evidentiran predloženi iznos podrške.

Platforma **ne** smije dozvoliti iznos koji krši ograničenja iz Poglavlja 14: traženi iznos, primjenjivi maksimum podrške i raspoloživa sredstva.

Raspodjela mora poštovati redoslijed rang-liste.

Djelimična dodjela preostalog iznosa **ne** nastaje automatski, već samo kada je Komisija tako odlučila.

Za **Odbija** kod Prijave sa najmanje **30** bodova mora biti evidentirano detaljno obrazloženje.

### 18.6.4 — Jednaki bodovi i zaključavanje konačne rang-liste

**Status (ACTIVE):** Prihvatni kriterijum je usklađen sa `KN-BM-003` §13.6 v1.0.24. Ranija obavezna prednost otpočinjanja pri finansiranju više nije važeća. Istorijski zapisi v1.0.15–v1.0.17 ostaju.

**Ako:** dvije ili više Prijava imaju jednaku konačnu ocjenu.

**Kada:** se utvrđuje rang, prikaz i zaključak Komisije.

**Onda:**

* dijele rang-poziciju, a naredna pozicija preskače zauzeta mjesta, prema §14.6, uključujući `1, 2, 3, 4, 4, 6` i `1, 2, 3, 4, 4, 4, 7`;
* u prikazu grupe otpočinjanje je ispred razvoja; taj prikaz ne mijenja bodove ni rang i nije prednost pri dodjeli sredstava;
* Komisija za svaku prijavu ručno utvrđuje Podržava ili Odbija; aplikacija ne podržava otpočinjanje samo zbog jednakih bodova i ne zabranjuje podršku razvoju zbog neriješenog otpočinjanja istog ranga;
* predsjednik unosi odluku, ručni iznos i obrazloženje; postojeći finansijski limiti ostaju;
* Platforma ne uvodi elektronsko individualno glasanje niti obavezu većine 3 od 5 kao uslov zbog faze biznisa.

Jednaki bodovi su dozvoljeno stanje rangiranja. Ne traže posebno razrješenje prije konačne rang-liste.

Konačna rang-lista nastaje kada su evidentirani potrebni pojedinačni zaključci za prijave sa ocjenom od najmanje 30 bodova. Ne čeka se poseban ishod prednosti otpočinjanja.

Nakon toga se **ne** smiju mijenjati konačne ocjene, rang-pozicije, **Podržava** / **Odbija**, predloženi iznosi ni redoslijed prikaza.

Ovaj kriterijum **ne** prepisuje detaljne formule i pojedinačne vrijednosti iz Poglavlja 14.

## 18.7. Predlog Odluke, zaključivanje i objava

### 18.7.1 — Generisanje Predloga Odluke

**Ako:** konačna rang-lista je formirana i zaključana.

**Kada:** Predsjednik Komisije izvrši **„Generiši Odluku“**.

**Onda:** Platforma iz zaključanog konačnog rezultata formira Predlog Odluke bez mogućnosti da tom radnjom izmijeni konačne ocjene, rang-pozicije, **Podržava** / **Odbija**, predložene iznose ili druge zaključane rezultate Komisije.

Generisani dokument ostaje **Predlog Odluke** i samim generisanjem **ne** postaje zvanična Odluka Sekretarijata.

### 18.7.2 — Nastanak zvanične Odluke van Platforme

**Ako:** Predlog Odluke je formiran.

**Kada:** se postupak donošenja zvanične Odluke nastavlja.

**Onda:** Platforma **ne** tretira elektronsko odobravanje, elektronski potpis ili tehničku potvrdu potpisa kao uslov ili događaj kojim Predlog postaje zvanična Odluka.

Zvanična Odluka nastaje fizičkim potpisom nadležnog sekretara **van Platforme**.

Platforma **ne** uvodi tehnički preduslov kojim provjerava da li je taj fizički događaj nastupio.

### 18.7.3 — Zaključivanje Konkursa

**Ako:** je Predsjednik Komisije, u skladu sa svojom poslovnom odgovornošću, obaviješten da je zvanična Odluka fizički potpisana.

**Kada:** izvrši **„Zaključi Konkurs“**.

**Onda:** Platforma označava Konkurs završenim i arhiviranim bez izmjene zaključane konačne rang-liste ili bilo kojeg rezultata Komisije.

**„Zaključi Konkurs“** **nije** donošenje, potpisivanje, objavljivanje niti dostavljanje zvanične Odluke.

Platforma **ne** zahtijeva tehničku potvrdu fizičkog potpisa kao preduslov za ovu radnju.

### 18.7.4 — Čuvanje i objavljivanje zvanične Odluke

**Ako:** Konkurs je zaključen i postoji elektronski primjerak fizički potpisane zvanične Odluke.

**Kada:** Administrator konkursa učita taj primjerak i izvrši njegovu objavu.

**Onda:** Platforma čuva zvaničnu Odluku povezanu sa konkretnim Konkursom i javno objavljuje upravo taj potpisani primjerak, a **ne** ranije generisani Predlog Odluke.

Učitani zvanični primjerak čuva se u cjelini i **ne** može se uređivati kroz Platformu.

Javni kanal objave je **FT-004 Obavještenja**. `competition_decision_html` **nije** zvanična Odluka i **ne** smije biti javni objekat zvanične Odluke.

Ovo je **ciljna V1 sposobnost**.

**Ako:** je javno objavljen pogrešan elektronski primjerak zvanične Odluke.

**Kada:** Administrator konkursa izvrši korekciju objavom ispravnog primjerka.

**Onda:**

* ispravni primjerak predstavlja novu javnu objavu;
* prethodna pogrešna objava više nije aktivna;
* pogrešni dokument **nije** dostupan ni preko prethodnog javnog URL-a;
* interni trag pogrešne objave ostaje;
* rang-lista, rezultati i iznosi ostaju nepromijenjeni.

## 18.8. Nepovratnost i funkcionalne zabrane

### 18.8.1 — Nepovratnost završenog Konkursa

**Ako:** Konkurs je zaključen i time završen i arhiviran.

**Kada:** korisnik pokuša ponovo otvoriti Konkurs, nastaviti njegov završeni postupak ili izmijeniti zaključane rezultate.

**Onda:** Platforma odbija radnju i čuva Konkurs i njegove zaključane rezultate neizmijenjenim.

Naknadno čuvanje ili objavljivanje zvanične Odluke Sekretarijata **ne** otvara ponovo Konkurs niti omogućava nastavak završenog postupka.

### 18.8.2 — Zabrana zaobilaženja funkcionalnih ograničenja

**Ako:** je za određenu radnju u Poglavljima 7–16 usvojena zabrana, zaključavanje ili ograničenje pristupa.

**Kada:** korisnik pokuša izvršiti zabranjenu radnju redovnim putem, neposrednim pristupom resursu ili korišćenjem privilegovane platformske uloge.

**Onda:** Platforma sprečava izvršenje radnje i čuva zaštićene podatke i stanje neizmijenjenim.

Uloga Administratora platforme ili Super administratora sama po sebi **ne** omogućava:

* preuzimanje poslovne uloge drugog aktera Konkursa;
* pristup sadržaju za koji ta uloga nema poslovno pravo pristupa;
* izmjenu zaključane Prijave ili završenog individualnog ocjenjivanja;
* izmjenu zaključane konačne rang-liste ili rezultata;
* ponovno otvaranje završenog Konkursa.

Ovaj kriterijum **ne** propisuje tehnički mehanizam sprovođenja ovih zabrana.

## 18.9. Lifecycle zvanične Odluke na Platformi

Ovi kriterijumi provjeravaju ishode §16.8–§16.16. **Ne** uvode nova pravila. **Ne** određuju tehničku realizaciju, storage, rute, modele ni generički CMS Obavještenja.

Postojeći ishod čuvanja, prve objave i korekcije pogrešnog primjerka ostaje §18.7.4.

### 18.9.1 — Poslovni naziv zvanične Odluke

**Ako:** Administrator konkursa objavljuje ili ponovo objavljuje zvaničnu Odluku.

**Kada:** izvrši tu radnju.

**Onda:** mora unijeti poslovni naziv. Platforma **ne** generiše poslovni naziv. Originalni filename PDF fajla **nije** poslovni naziv. Javni prikaz pokazuje uneseni poslovni naziv.

**Ako:** Administrator konkursa pokuša objavu ili ponovnu objavu bez poslovnog naziva.

**Kada:** izvrši tu radnju.

**Onda:** Platforma odbija objavu.

### 18.9.2 — Poslovni datum objave

**Ako:** Administrator konkursa određuje poslovni datum objave.

**Kada:** unese današnji ili raniji datum.

**Onda:** Platforma prihvata poslovni datum. Poslovni datum je **odvojen** od automatskog tehničkog vremena izvršenja radnje. Tehničko vrijeme se evidentira automatski i ostaje nepromjenjivo.

**Ako:** Administrator konkursa unese budući poslovni datum.

**Kada:** pokuša objavu, ponovnu objavu ili ispravku metapodataka.

**Onda:** Platforma odbija radnju.

### 18.9.3 — Korekcija pogrešnog primjerka, dopuna uz §18.7.4

Ishod korekcije pogrešno objavljenog primjerka ostaje §18.7.4: nova javna objava ispravnog primjerka, prethodna objava više nije aktivna, stari javni URL ne daje stari PDF, interni trag ostaje, rang-lista, rezultati i iznosi ostaju nepromijenjeni.

**Ako:** Administrator konkursa koriguje pogrešno objavljeni primjerak prema §16.10.

**Kada:** korekcija bude izvršena.

**Onda:** javno postoji samo jedna važeća objava; korekcija koristi **novi** ispravni PDF, ne isti primjerak; korekcija **nije** povlačenje iz §16.12 i **nije** trajno brisanje iz §16.14; bodovi ostaju nepromijenjeni.

### 18.9.4 — Ispravka metapodataka bez zamjene PDF-a

**Ako:** postoji objavljena zvanična Odluka.

**Kada:** Administrator konkursa ispravi poslovni naziv i/ili poslovni datum objave, bez zamjene PDF-a.

**Onda:** PDF ostaje isti. Javni prikaz pokazuje nove vrijednosti. Interni trag čuva prethodnu vrijednost, novu vrijednost, korisnika koji je izvršio ispravku i tehničko vrijeme izmjene. Rang-lista, bodovi, rezultati i iznosi ostaju nepromijenjeni.

### 18.9.5 — Povlačenje objave

**Ako:** zvanična Odluka je trenutno objavljena.

**Kada:** Administrator konkursa izvrši povlačenje objave.

**Onda:** Odluka nestaje iz javnog prikaza. Direktni javni URL više **ne** daje PDF. PDF ostaje interno sačuvan. Platforma evidentira ko je izvršio povlačenje i kada. Prijave, bodovi, rang-lista, dodijeljeni iznosi i rezultati ostaju nepromijenjeni. Povučeni primjerak **može** kasnije biti ponovo objavljen.

### 18.9.6 — Ponovna objava povučenog primjerka

**Ako:** zvanična Odluka je povučena, a njen PDF je interno sačuvan.

**Kada:** Administrator konkursa izvrši ponovnu objavu.

**Onda:** koristi se isti PDF. Administrator određuje poslovni naziv i dozvoljeni poslovni datum. Nastaje novi tehnički trag objave. Prethodna objava i povlačenje ostaju u internom tragu. Javno postoji samo jedna važeća objava. Rang-lista, bodovi, rezultati i iznosi ostaju nepromijenjeni.

### 18.9.7 — Trajno brisanje elektronskog primjerka zvanične Odluke

**Ako:** Administrator konkursa pokrene trajno brisanje **prethodno objavljene** zvanične Odluke.

**Kada:** ne da eksplicitnu potvrdu.

**Onda:** Platforma **ne** izvršava brisanje.

**Ako:** Administrator konkursa da eksplicitnu potvrdu trajnog brisanja **prethodno objavljene** zvanične Odluke.

**Kada:** brisanje bude izvršeno.

**Onda:**

* obrazloženje razloga **nije** uslov radnje;
* PDF se fizički uklanja;
* PDF više **nije** dostupan javno;
* PDF više **nije** dostupan kroz administrativni interfejs;
* stari javni URL **ne** daje dokument;
* PDF **nije** moguće vratiti kroz Platformu;
* revizijski trag ostaje i sadrži najmanje podatke iz §16.14: činjenicu da je Odluka postojala, naziv, poslovni datum objave, podatak o prethodnom objavljivanju, korisnika koji je izvršio brisanje, tehničko vrijeme brisanja i činjenicu trajnog brisanja;
* prijave, bodovi, rang-lista, dodijeljeni iznosi i rezultati ostaju nepromijenjeni;
* taj primjerak **ne** može se ponovo objaviti.

**Ako:** Administrator konkursa pokrene trajno brisanje **učitane** zvanične Odluke koja još **nije** bila objavljena.

**Kada:** ne da eksplicitnu potvrdu.

**Onda:** Platforma **ne** izvršava brisanje.

**Ako:** Administrator konkursa da eksplicitnu potvrdu trajnog brisanja učitanog primjerka koji još **nije** bio objavljen.

**Kada:** brisanje bude izvršeno.

**Onda:**

* obrazloženje razloga **nije** uslov radnje;
* nema javne objave koju treba povući;
* Platforma **ne** izmišlja Notice;
* PDF se fizički i nepovratno uklanja;
* PDF više **nije** dostupan kroz administrativni interfejs;
* PDF **nije** moguće vratiti kroz Platformu;
* odgovarajući interni audit trag ostaje;
* prijave, bodovi, rang-lista, dodijeljeni iznosi i rezultati ostaju nepromijenjeni;
* taj primjerak **ne** može se ponovo objaviti.

**Ako:** fizičko trajno brisanje nije završeno i primjerak ostane u pending stanju.

**Kada:** Administrator konkursa koristi akciju „Ponovi trajno brisanje“.

**Onda:** Platforma nastavlja isti proces trajnog brisanja nad **istim** primjerkom. Pending primjerak **nije** normalna aktivna Odluka. Normalne lifecycle akcije nad pending primjerkom **nisu** dozvoljene. Nakon uspješnog završetka primjerak više **nije** dio CURRENT poslovnog prikaza. Audit istorija ostaje. Ako fizičko brisanje i dalje ne može da se završi, pending stanje i retry akcija ostaju dostupni.

### 18.9.8 — Nova Odluka nakon trajnog brisanja

**Ako:** prethodna zvanična Odluka istog Konkursa je trajno obrisana.

**Kada:** Administrator konkursa učita i objavi novi primjerak.

**Onda:** nastaje novi primjerak sa novim PDF-om. Prethodno obrisani PDF se **ne** vraća. Interni slijed ostaje evidentiran: prethodna Odluka → objavljena → trajno obrisana → nova Odluka → objavljena. Javno postoji samo nova važeća objava. Rang-lista, bodovi, rezultati i iznosi ostaju nepromijenjeni.

### 18.9.9 — Javni prikaz važeće Odluke

**Ako:** građanin pristupa javnom prikazu zvanične Odluke.

**Kada:** postoji trenutno važeća objava.

**Onda:** vidi samo tu objavu: poslovni naziv, poslovni datum objave i važeći PDF.

**Ne** vidi tehničke timestampove, istoriju korekcija, prethodne nazive ili poslovne datume, identitet Administratora konkursa, niti povučene, zamijenjene ili trajno obrisane primjerke.

Ako trenutno važeće objave nema, javni prikaz **ne** prikazuje povučeni, zamijenjeni ili trajno obrisani primjerak.

### 18.9.10 — Autorizacija lifecycle radnji zvanične Odluke

**Ako:** se izvršava lifecycle radnja iz §16.8–§16.16.

**Kada:** radnju pokuša izvršiti korisnik koji **nije** Administrator konkursa, ili Administrator konkursa izvan dozvoljenog konteksta.

**Onda:** Platforma odbija radnju.

Te radnje **ne** smiju omogućiti zaobilaženje funkcionalnih zabrana Poglavlja 16.

Uloga Administratora platforme ili Super administratora sama po sebi **nije** dovoljna. §18.8.2 ostaje na snazi.

## 18.10. Eliminatorni kriterijumi na Obrascu 3

### 18.10.1 — Tri stavke i ovlašćenje predsjednika

**Ako:** Komisiji je nakon isteka roka dostupna **Podnesena** Prijava i Obrazac 3 je otvoren za tu Prijavu.

**Kada:** Predsjednik Komisije evidentira tri eliminatorna kriterijuma.

**Onda:** Platforma prikazuje tri zasebne stavke redoslijedom 1 → 2 → 3, sa odgovorima **Da** / **Ne\***. Ostali članovi Komisije vide rezultate, ali ih **ne** mogu mijenjati.

### 18.10.2 — Podrazumijevano Da i prolazak Da / Da / Da

**Ako:** predsjednik još nije mijenjao eliminatorne odgovore.

**Kada:** se prikaže Obrazac 3.

**Onda:** sva tri kriterijuma su podrazumijevano **Da**.

**Ako:** predsjednik potvrdi Obrazac 3 sa **Da / Da / Da**.

**Kada:** potvrda bude izvršena.

**Onda:** Prijava prolazi eliminatornu provjeru i članovima Komisije postaje dostupno individualno bodovanje.

### 18.10.3 — Potvrda prije odbijanja i obavezna Napomena

**Ako:** predsjednik pokušava potvrditi Obrazac 3 sa najmanje jednim **Ne\***.

**Kada:** pokrene potvrdu / slanje Obrasca 3.

**Onda:** Platforma **ne** izvršava odbijanje samim izborom **Ne\***. Prije odbijanja zahtijeva popunjenu postojeću Napomenu i eksplicitnu potvrdu predsjednika da će Prijava biti odbijena zbog jednog ili više eliminatornih kriterijuma.

Ako predsjednik odustane, odbijanje se ne izvršava i ostaje na Obrascu 3.

Ako predsjednik potvrdi, Prijava se odbija po eliminatornoj provjeri, bodovanje se ne aktivira, a Obrazac 3 ostaje trajno dostupan u režimu pregleda sa zaključanim odgovorima i Napomenom, uz evidenciju datuma i vremena potvrde i predsjednika koji je izvršio potvrdu.

### 18.10.4 — Blokada bodovanja prije Da / Da / Da

**Ako:** predsjednik još nije potvrdio **Da / Da / Da** za konkretnu Prijavu, ili je potvrđeno odbijanje zbog najmanje jednog **Ne\***.

**Kada:** član Komisije pokuša unijeti individualne ocjene ili radni nacrt ocjena za tu Prijavu.

**Onda:** Platforma odbija unos. Unos postaje dozvoljen tek nakon potvrđenog **Da / Da / Da**, ili nakon konačnog ishoda Prigovora kojim više ne postoji eliminatorni razlog.

## 18.11. Zamjena člana Komisije i završene individualne ocjene

### 18.11.1 — Završena ocjena prethodnog člana ostaje važeća

**Ako:** prethodni član Komisije je za konkretnu Prijavu izvršio **Završi ocjenjivanje**.

**Kada:** taj član bude zamijenjen.

**Onda:** Platforma zadržava tu završenu individualnu ocjenu kao ocjenu prethodnog člana. Ocjena ostaje važeća. **Ne** briše se. **Ne** poništava se. **Ne** pripisuje se zamjenskom članu. Zamjenski član je **ne** može mijenjati.

### 18.11.2 — Zamjenski član nastavlja samo nezavršeno

**Ako:** prethodni član Komisije **nije** izvršio **Završi ocjenjivanje** za konkretnu Prijavu.

**Kada:** taj član bude zamijenjen.

**Onda:** zamjenski član nastavlja tu nezavršenu obavezu kao sopstveno naknadno ocjenjivanje. Nacrt prethodnog člana **nije** završena individualna ocjena i **ne** postaje završena ocjena zamjenskog člana.

Sama zamjena **ne** mijenja već završene ocjene drugih članova Komisije.

---

# 19. Sljedivost

Status poglavlja: USVOJENO

Ovo poglavlje evidentira sljedivost već usvojenih pravila. **Ne** uvodi nova poslovna ni funkcionalna pravila. **Ne** mijenja Poglavlja 1–18. **Ne** određuje tehničku realizaciju.

Osnov: `KN-BM-003` v1.0.18; Poglavlja 1–18 ovog dokumenta.

## 19.1. Svrha i pravila sljedivosti

### 19.1.1. Svrha sljedivosti

Poglavlje 19 omogućava utvrđivanje veze između poslovnog pravila, njegove funkcionalne razrade i, gdje postoji, prihvatnog kriterijuma.

Sljedivost služi pregledu i provjeri pokrivenosti. **Nije** novi izvor pravila.

### 19.1.2. Smjer sljedivosti

Kanonski lanac je:

`KN-BM-003` → `KN-FS-003` → Poglavlje 18 ovog dokumenta.

Sljedivost mora biti moguća:

* naprijed: `KN-BM-003` → `KN-FS-003` → prihvatni kriterijum;
* nazad: prihvatni kriterijum → `KN-FS-003` → `KN-BM-003`.

Gdje konkretno ponašanje nastaje na funkcionalnom nivou, neposredni izvor je ovaj dokument. Poslovni kontekst se navodi ako postoji, prema §19.2.6.

### 19.1.3. Nivo povezivanja

Veza koristi **najniži smisleni postojeći numerisani nivo**.

Sljedivost **ne** povezuje svaku rečenicu. Jedan red matrice predstavlja jednu funkcionalno zaokruženu vezu.

**Ne** uvode se novi identifikatori samo radi sljedivosti.

### 19.1.4. Prihvatni kriterijum nije obavezan za svaku vezu

Zaseban prihvatni kriterijum **nije** potreban za svako poslovno ili funkcionalno pravilo.

Ako zaseban kriterijum ne postoji, u koloni prihvatnog kriterijuma stoji `—`.

Nedostatak prihvatnog kriterijuma **ne** znači da pravilo nije usvojeno. **Ne** smije se stvarati nedostajuća funkcionalna razrada da bi se popunila matrica.

### 19.1.5. Obustavljene i otvorene veze

Trenutno **nema** otvorenih zavisnosti iz §17.3. **Ne** izmišlja se nedostajuća veza.

Poglavlje 11 je **USVOJENO**. Veze za tri eliminatorna kriterijuma nijesu obustavljene. Zamjena člana Komisije iz `KN-BM-003` §12.7 je **USVOJENO**.

## 19.2. Matrica sljedivosti

Kolone matrice:

| Poslovni izvor | Funkcionalna razrada | Prihvatni kriterijum | Status / napomena |

### 19.2.1. Jedinica sljedivosti

Jedan red je jedna funkcionalno zaokružena veza. Red **nije** jedna rečenica izvora.

Jedan red može obuhvatiti više neposredno relevantnih referenci istog predmeta.

### 19.2.2. Poslovni izvor

Poslovni izvor je stvarna referenca iz `KN-BM-003` v1.0.18.

Može sadržati više BM referenci kada zajedno čine isti poslovni predmet.

Ako konkretan detalj **nije** posebno iskazan u `KN-BM-003`, ne stvara se vještačka BM veza. Primjenjuje se §19.2.6.

### 19.2.3. Funkcionalna razrada

Funkcionalna razrada je stvarna referenca iz ovog dokumenta.

Koristi se najniži smisleni postojeći numerisani nivo. Može sadržati više FS referenci.

### 19.2.4. Prihvatni kriterijum

Prihvatni kriterijum je stvarna referenca iz Poglavlja 18 (`§18.x.x`).

Može ih biti više. Ako zaseban kriterijum ne postoji, stoji `—`.

**Ne** uvode se identifikatori `AC-*`.

### 19.2.5. Status i napomena

Dozvoljeni statusi:

* **USVOJENO** — veza je usvojena u navedenim dokumentima;
* **OTVORENO** — čeka razrješenje. Trenutno se ne koristi.

Napomena objašnjava obuhvat, kombinovani ishod ili primjenu §19.2.6. **Ne** uvodi novo pravilo.

### 19.2.6. Veza koja nastaje na funkcionalnom nivou

Ako je konkretno ponašanje izričito usvojeno u ovom dokumentu, a njegov neposredni detalj **nije** posebno iskazan u `KN-BM-003`:

* **ne** stvara se vještačka direktna BM veza;
* navodi se najbliži stvarni poslovni kontekst, ako postoji;
* ovaj dokument ostaje neposredni izvor konkretnog funkcionalnog ponašanja;
* napomena kaže da je riječ o **funkcionalnoj razradi**, ne o 1:1 poslovnom pravilu;
* status može biti **USVOJENO**, jer je funkcionalno pravilo već usvojeno.

Matrica sljedivosti:

| Poslovni izvor | Funkcionalna razrada | Prihvatni kriterijum | Status / napomena |
|---|---|---|---|
| `KN-BM-003` §4.1, §7 | §3.2, §4.4, §7.14–§7.16 | §18.2.1, §18.2.2 | USVOJENO. Podnositeljka; stanja U pripremi / Podnesena; finalno podnošenje; zaključavanje. |
| `KN-BM-003` §7.2 | §7.4, §7.5, §7.7, §7.8, §7.10, §7.13, §7.19 | §18.2.4 | USVOJENO. Kanonski identitet i konkursni `applicant_type` nijesu ista stvar; registrovanost biznisa; postojeći ili planirani oblik / Obrazac 1; faza. Neregistrovano fizičko lice default `fizicko_lice` / 1a; alternativa planiram osnivanje DOO (`doo` + false) / 1b. `fizicko_lice` je živi V1 oblik. Neregistrovani tokovi samo Započinjanje. Obrazac 2 Q3 je ista zaključana činjenica. Istorijski završeni snimci ostaju čitljivi, bez konverzije. |
| `KN-BM-003` §7 | §7.17 | §18.2.3 | USVOJENO. U pripremi nakon isteka roka ostaje sačuvana i samo za pregled. Nema automatskog brisanja u V1. Konkretan rok čuvanja nije propisan ovim FS-om. |
| `KN-BM-003` §4.2, §5, §6.2 | §3.3, §5.1, §5.4, §5.5 | §18.1.1, §18.1.3 | USVOJENO. Administrator konkursa kreira konkretan Konkurs. Komisija može, ali ne mora, biti dodijeljena pri kreiranju i pri objavi. |
| `KN-BM-003` §4.3, §4.5 | §3.4, §3.5, §5.1 | §18.1.1 | USVOJENO. Komisija od pet članova; Predsjednik evidentira u ime Komisije; imenovanje Sekretarijata ostaje van Platforme. |
| `KN-BM-003` §4.4 | §3.6.B, §16.1 | §18.8.2 | USVOJENO. Administrator platforme nije profilni konkursni akter. §18.8.2 je grupna funkcionalna zabrana. |
| `KN-BM-003` §4.5, §14, §15 | §3.6.A, §15.3.2, §16.6 | §18.7.2 | USVOJENO. Sekretarijat nije profilni Platform akter. Zvanična Odluka nastaje fizičkim potpisom van Platforme. |
| `KN-BM-003` §4.6 | — | — | USVOJENO. Izjave Komisije se fizički potpisuju van Platforme. Nema zasebnog prihvatnog kriterijuma. |
| `KN-BM-003` §6, §6.1, §6.2 | §6.1, §6.2, §6.5 | §18.1.2, §18.1.3 | USVOJENO. Objava na Platformi i automatski prestanak podnošenja istekom roka. Objava nije uslovljena Komisijom. Ostali kanali objave: §6.3, van Platforme. |
| `KN-BM-003` §7.1 | §8.1, §8.2 | §18.3.1 | USVOJENO. Podnositeljka pristupa samo sopstvenoj Prijavi. |
| `KN-BM-003` §8 | §8.2, §9.2 | §18.3.1 | USVOJENO. Komisija nema pristup Prijavama dok rok traje. |
| Najbliži poslovni kontekst: `KN-BM-003` §4.2, §8. Neposredni izvor: ovaj dokument §8.2 | §8.2 | §18.3.1 | USVOJENO. Zbirni broj evidentiranih Prijava za Administratora konkursa tokom roka je **funkcionalna razrada**. `KN-BM-003` §4.2 i §8 taj detalj **ne** propisuju eksplicitno. |
| `KN-BM-003` §8 | §9.2, §9.3, §9.6 | §18.3.2, §18.1.5 | USVOJENO. Nakon isteka roka Komisiji su dostupne samo Podnesene Prijave konkretnog Konkursa, aktivnim članovima dodijeljene **potpune i valjane** Komisije. Bez nje pristup i postupak ostaju blokirani. |
| `KN-BM-003` §6.2 | §5.4, §5.7, §9.6 | §18.1.4, §18.1.5 | USVOJENO. Obična zamjena cijele Komisije do isteka roka za Prijave; nakon isteka nije dozvoljena. Prva dodjela / dopuna nakon isteka jeste dozvoljena. |
| Najbliži poslovni kontekst: `KN-BM-003` §8. Neposredni izvor: ovaj dokument §9.4 | §9.4, §16.3 | §18.3.3 | USVOJENO. Pregled prateće dokumentacije DA, preuzimanje NE. `KN-BM-003` §8 uređuje pristup dokumentaciji, ali **ne** propisuje eksplicitno zabranu preuzimanja. |
| `KN-BM-003` §9, §9.1, §10 (kriterijum 1) | §10.2, §10.3, §11.1 | §18.4.1 | USVOJENO. Eliminatorni kriterijum 1 se funkcionalno obrađuje kao stavka 1 Obrasca 3. |
| `KN-BM-003` §9.2 | §10.4, §11.8 | §18.4.2 | USVOJENO. Prigovor preko Platforme na odbijanje Prijave po eliminatornoj provjeri, bez dopune zaključanog sadržaja. Odnosi se na sva tri eliminatorna kriterijuma. Rok Komisije od 7 dana nije prihvatni ishod. Nepovratnost `Prihvaćen` / `Odbijen` je **funkcionalna razrada**. `KN-BM-003` §9.2 taj detalj **ne** propisuje eksplicitno. |
| `KN-BM-003` §10 | §4.6, §11, §16.4 | §18.10.1–§18.10.4 | USVOJENO. Tri zasebne stavke Obrasca 3; predsjednik utvrđuje i potvrđuje; Da / Ne*; podrazumijevano Da; prolaz Da/Da/Da; odbijanje tek pri potvrdi; obavezna Napomena pri najmanje jednom Ne*; blokada bodovanja do Da/Da/Da. |
| `KN-BM-003` §11 | §12.1–§12.4 | §18.5.1 | USVOJENO. Druga sjednica i usmeno obrazloženje su van Platforme. §18.5.1 pokriva samo negativni ishod: Platforma ne zahtijeva tehničku potvrdu usmenog obrazloženja. |
| `KN-BM-003` §12, §12.1, §12.2 | §11.7, §13.1–§13.3 | §18.5.1, §18.10.4 | USVOJENO. Deset kriterijuma; skala 1–5; nacrt tek nakon potvrđenog Da/Da/Da. |
| `KN-BM-003` §12.4 | §13.4, §16.4 | §18.5.2, §18.5.4 | USVOJENO. Završi ocjenjivanje zahtijeva svih 10 ocjena; zatim nepovratnost. |
| `KN-BM-003` §12.3 | §13.5, §13.6 | §18.5.3 | USVOJENO. Tajnost do završetka kompletnog ciklusa. |
| `KN-BM-003` §12.7 | §5.3, §17.3 | §18.11.1, §18.11.2 | USVOJENO. Zamjena člana nema retroaktivno dejstvo. Završene ocjene prethodnika ostaju važeće. Zamjenski član nastavlja samo nezavršeno. |
| `KN-BM-003` §12.5, §12.6, §13.1 | §14.1–§14.4, §14.6 | §18.6.1, §18.6.2 | USVOJENO. Zbirni rezultati i preliminarna rang-lista tek po završetku ciklusa. |
| `KN-BM-003` §13.3 | §14.5 | §18.6.2 | USVOJENO. Prag od 30 bodova. |
| `KN-BM-003` §13.2, §13.4, §13.5 | §14.7, §14.8 | §18.6.3 | USVOJENO. Podržava / Odbija, predloženi iznos, limiti i raspodjela. Treća sjednica van Platforme. |
| `KN-BM-003` §13.6 | §14.9 | §18.6.4 | USVOJENO. Jednaki bodovi dijele rang. Prikaz stavlja otpočinjanje ispred razvoja i nije prednost finansiranja. Komisija ručno odlučuje. Istorijski zapisi v1.0.15–v1.0.17 ostaju. |
| `KN-BM-003` §13.7 | §14.10, §16.5 | §18.6.4 | USVOJENO. Konačna rang-lista je zaključani rezultat. |
| `KN-BM-003` §13.8 | §15.8, §17.2 | — | USVOJENO. Evidentirana je samo poslovna mogućnost drugog Konkursa. Detaljan tok **nije** predmet ovog FS-a. |
| `KN-BM-003` §14 | §15.2 | §18.7.1 | USVOJENO. Generiši Odluku proizvodi Predlog i ne mijenja zaključani rezultat. |
| `KN-BM-003` §14.1 | §15.4, §15.5, §16.6, §16.7 | §18.7.3, §18.8.1 | USVOJENO. Zaključi Konkurs nakon poslovnog obavještenja o potpisu; arhiva istim činom; nije donošenje Odluke. |
| `KN-BM-003` §15.2 | §15.6, §15.7.1, §15.7.5 | §18.7.4 | USVOJENO. Čuvanje i objava potpisanog primjerka je ciljna V1 sposobnost. Javni objekat je potpisani primjerak. FT-004 je javni kanal, ne vlasnik Odluke. Korekcija pogrešno objavljenog primjerka: §15.7.5. Korekcija je **funkcionalna razrada** prema §19.2.6. Dostava podržanim Podnositeljkama ostaje van Platforme. |
| Najbliži poslovni kontekst: `KN-BM-003` §15.2. Neposredni izvor: ovaj dokument §16.8 | §16.8 | §18.9.1 | USVOJENO. Poslovni naziv zvanične Odluke je **funkcionalna razrada**. `KN-BM-003` §15.2 uređuje objavu već donesene Odluke na digital.kotor.me, ali **ne** propisuje obavezan poslovni naziv niti zabranu originalnog filename-a. |
| Najbliži poslovni kontekst: `KN-BM-003` §15.2. Neposredni izvor: ovaj dokument §16.9 | §16.9 | §18.9.2 | USVOJENO. Poslovni datum objave, odvojen od tehničkog vremena, je **funkcionalna razrada**. `KN-BM-003` §15.2 **ne** propisuje poslovni datum ni zabranu budućeg datuma. |
| Najbliži poslovni kontekst: `KN-BM-003` §15.2. Neposredni izvor: ovaj dokument §15.7.5, §16.6, §16.10 | §15.7.5, §16.10 | §18.7.4, §18.9.3 | USVOJENO. §16.10 potvrđuje postojeću korekciju iz §15.7.5 u lifecycle skupu. **Nije** nova BM odredba i **nije** drugi tok korekcije. §18.7.4 ostaje osnovni prihvatni ishod. §18.9.3 dopunjuje jednu važeću objavu, novi PDF, razliku prema povlačenju/trajnom brisanju i nepromijenjene bodove. |
| Najbliži poslovni kontekst: `KN-BM-003` §15.2. Neposredni izvor: ovaj dokument §16.11 | §16.11 | §18.9.4 | USVOJENO. Ispravka poslovnog naziva i poslovnog datuma bez zamjene PDF-a je **funkcionalna razrada**. `KN-BM-003` **nema** eksplicitnu odredbu o ispravci metapodataka objavljene Odluke. |
| `KN-BM-003` §15.4 | §16.12 | §18.9.5 | USVOJENO. Povlačenje objave trenutno objavljene zvanične Odluke sa Platforme. |
| `KN-BM-003` §15.4 | §16.13 | §18.9.6 | USVOJENO. Ponovna objava povučenog elektronskog primjerka. |
| `KN-BM-003` §15.4 | §16.14 | §18.9.7 | USVOJENO. Trajno uklanjanje elektronskog primjerka, uključujući učitani primjerak prije prve objave i prethodno objavljeni primjerak. Sam dokument se ne čuva niti vraća kroz Platformu. Trag da je primjerak postojao i da je trajno uklonjen ostaje. Detaljan sadržaj internog traga i pending retry operatorski put ostaju u §16.14. |
| `KN-BM-003` §15.4 | §16.15 | §18.9.8 | USVOJENO. Nakon trajnog uklanjanja može se učitati i objaviti novi elektronski primjerak za isti Konkurs. |
| `KN-BM-003` §15.4 | §16.16 | §18.9.9 | USVOJENO. §15.4 je poslovna osnova da na Platformi javno postoji samo trenutno važeća objava. Koje metapodatke građanin vidi ili ne vidi ostaje **funkcionalna razrada**. |
| `KN-BM-003` §4.2, §4.4; za lifecycle elektronskog primjerka `KN-BM-003` §15.4 | §16.1, §16.8–§16.16 | §18.9.10, §18.8.2 | USVOJENO. Horizontalni enforcement. §4.2 i §4.4 određuju aktera Administratora konkursa i da Administrator platforme nije profilni konkursni akter. §15.4 je poslovna osnova za povlačenje objave, ponovnu objavu, trajno uklanjanje, novi primjerak nakon uklanjanja i pravilo jedne važeće javne objave. §15.4 **nije** poslovna osnova za §16.8, §16.9, §16.10 ni §16.11. §18.8.2 ostaje grupna zabrana zaobilaženja. |
| `KN-BM-003` §15.1 | §15.7.2 | — | USVOJENO. Rok objave 45 dana od isteka roka za Prijave je poslovni rok. Nije automatska radnja Platforme. Nema zasebnog prihvatnog kriterijuma. |
| `KN-BM-003` §15.3 | §1.2, §4.15, §17.1, §17.2 | — | USVOJENO. V1 na Platformi završava se objavom već donesene Odluke. |
| `KN-BM-003` §7, §12.4, §13.7, §14.1 | §16.1, §16.2, §16.5, §16.7 | §18.8.1, §18.8.2 | USVOJENO. Grupna zaštita zaključanih podataka i zabrana zaobilaženja. |

Pregled obustavljenih i otvorenih veza, bez novih pravila:

Trenutno **nema** otvorenih veza.

---

**Kraj dokumenta KN-FS-003 v1.0.21**
