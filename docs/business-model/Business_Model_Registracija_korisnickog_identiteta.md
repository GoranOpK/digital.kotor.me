# Digital Kotor
# Business Model
## Funkcionalnost: Registracija i korisnički identitet Platforme Digital Kotor

**Oznaka dokumenta:** DK-BM-002
**Naziv:** Poslovni model registracije i korisničkog identiteta Platforme Digital Kotor
**Namespace / vlasništvo:** DK-* (platformski sloj Digital Kotora)
**Status dokumenta:** USVOJENO
**Verzija:** 1.0.9
**Datum:** 2026-12-04

Povezani dokumenti:

* Registar oznaka: **DK-RG-001** — `docs/reference/Registar-skracenica-i-oznaka-dokumentacije-Digital-Kotor.md`
* Dokumentacioni standard: **DK-DS-001** — `docs/reference/Digital-Kotor-Documentation-Standard.md`

Ovaj dokument **nije** DK-BM-001 (Obavještenja).

Dokumenti `DK-UC-002`, `DK-FS-002` i `DK-TS-002` **nisu** kreirani ovim korakom.

---

# Istorija verzija

| Verzija / PATCH | Datum | Opis |
|-----------------|--------|------|
| 0.1.0 | 2026-09-03 | Otvoren dokumentacioni paket. Evidentiran PO-usvojeni platformski poslovni model registracije i korisničkog identiteta, uključujući pravilo da postojeći korisnici ne ponavljaju registraciju. Status dokumenta: U IZRADI. |
| 0.1.1 | 2026-09-03 | PO sadržajni pregled: akteri registracije; razdvajanje potvrde unosa i verifikacije e-maila; relokacija rezidentnosti Dijela stranog privrednog društva; PIB vs CRPS; granica prema Kalendaru kulture; arhitektura slojeva; prijava postojećeg korisnika i dopuna profila; uklonjen rječnik poslovnih pojmova. Status dokumenta ostaje U IZRADI. |
| 1.0.0 | 2026-09-03 | Status / closeout: Product Owner usvojio DK-BM-002 kao cjelinu. Status dokumenta: USVOJENO. Poslovni sadržaj neizmijenjen. |
| 1.0.1 | 2026-09-05 | PO odluka: jedan korisnički nalog predstavlja tačno jedan platformski korisnički identitet, i obrnuto. Poglavlje 3. Status dokumenta ostaje USVOJENO. |
| 1.0.2 | 2026-09-05 | PO preciziranje domena pravila 1:1: odnosi se na nalog koji predstavlja registrovani platformski subjekt; interni/staff nalog nije automatski registrovani identitet. Poglavlje 3. Status dokumenta ostaje USVOJENO. |
| 1.0.3 | 2026-09-05 | PO corrective: CRPS registracioni broj obavezan za Preduzetnika i pravne oblike OD, KD, AD i DOO, uz zadržani DSPD; PIB i CRPS eksplicitno razdvojeni; V1 ne prikuplja CRPS ni dodatni matični/registarski identifikator za Nevladino udruženje, Nevladinu fondaciju i Sportsku organizaciju. Status dokumenta ostaje USVOJENO. |
| 1.0.4 | 2026-09-05 | Status/reference corrective: `DK-FS-002` je već usklađen sa pravilima o CRPS registracionom broju; usklađenost nije otvorena BM stavka. Poslovna pravila neizmijenjena. Status dokumenta ostaje USVOJENO. |
| 1.0.5 | 2026-09-08 | PO-usvojeni lifecycle na Izmjena korisničkog profila: Fizičko lice ⇄ Preduzetnik na istom identitetu Fizičkog lica. `is_entrepreneur` je autoritet trenutne klasifikacije. false→true zahtijeva Poslovno ime, PIB i Broj registracije u CRPS. true→false zadržava te podatke, ali ih čini neaktivnim. Reaktivacija koristi zadržane vrijednosti nakon pregleda/izmjene. Nije dozvoljen prelaz Fizičko lice ↔ Pravno lice. Postojeći modulski snapshoti se ne reklasifikuju. Status dokumenta ostaje USVOJENO. |
| 1.0.6 | 2026-09-12 | PO-usvojeni corrective: legacy obično Fizičko lice bez kompletnog kanonskog identiteta izlazi iz legacy modela kroz postojeći princip Dopune identiteta, declare-on-use. Nema automatskog bulk backfill-a ni pojedinačne ručne SQL migracije. Kanonski identitet nastaje tek uspješnom Dopunom, atomski i jednosmjerno. Legacy polja se ne brišu. Postojeći model Fizičko lice / Preduzetnik, rezidentnost i DOO declare-on-use tok neizmijenjeni. Status dokumenta ostaje USVOJENO. |
| 1.0.7 | 2026-10-14 | PO odluka (Faza 3B): jedinstveno pravilo PIB-a za Preduzetnika, Pravno lice i Dio stranog privrednog društva. PIB ima tačno 8 cifara; kontrolna cifra se **ne** provjerava; jedinstvenost se provjerava prema postojećem modelu identiteta, uz izuzetak sopstvenog identiteta korisnika; postojanje PIB-a u zvaničnom registru se ne potvrđuje. Zamjenjuje raniju formulaciju „validira se kontrolna cifra prema važećem pravilu“ (poglavlja 7 i 8.3) i zatvara validaciju PIB-a Dijela stranog privrednog društva (poglavlje 9.1). Poglavlja 7, 8.3, 9.1, 10 i 17. Ostala poslovna pravila neizmijenjena. Status dokumenta ostaje USVOJENO. |
| 1.0.8 | 2026-12-04 | PO odluka DK-IDENTITY-INSTITUTIONS-01: novi kanonski pravni oblik Privatna ustanova (PU), odmah nakon KD. PIB i CRPS su obavezni. CRPS prefiks je 8. Nema dodatne vrste ustanove. Ranije razmatrani model sa šest vrsta ustanova je napušten. Centralni CRPS šifarnik prepoznaje oznake 1–13; aktivne su 1–12, a 13 je prepoznata i neaktivna. Osnova ima osam cifara za jednocifreni prefiks i devet za dvocifreni. Originalni unos se čuva. Legacy kategorija „Ustanova (državne i privatne)“ se ne mapira. Podobnost za postojeće konkurse ŽP, PM i MMSP i katalog e-Plaćanja ostaju neizmijenjeni. Poglavlja 8.1, 8.4 i 8.6. Status dokumenta ostaje USVOJENO. |
| 1.0.9 | 2026-12-04 | PO odluka DK-IDENTITY-INSTITUTIONS-01-R1 zamjenjuje ograničenje pristupa iz v1.0.8. PU može podnijeti ŽP prijavu kroz kategoriju ostalo i Obrazac 1b, PM prijavu kroz Obrazac M1b i MMSP prijavu kroz Obrazac P1b. e-Plaćanje je dostupno pod istim uslovima kao DOO, AD, OD i KD. Kalendar kulture ostaje na postojećim ulogama; uloga Organizator se ne dodjeljuje pri registraciji. PU ostaje zaseban pravni oblik. Identitet, PIB, CRPS, legacy vrijednost i odsustvo backfill-a iz v1.0.8 ostaju. Poglavlje 8.6. Status dokumenta ostaje USVOJENO. |

Napomena:

Ovo poglavlje služi isključivo za evidenciju razvoja dokumenta.

Kod svake naredne verzije dodaje se novi red u tabeli.

Ne mijenjaju se postojeći redovi.

---

## Svrha dokumenta

Dokument je **poslovni SSOT** kanonskog modela registracije i korisničkog identiteta Platforme digital.kotor.me.

Dokument opisuje ciljni poslovni model. Ne opisuje trenutnu implementaciju, ne definiše tehničku realizaciju i ne predstavlja Functional Specification ni Technical Specification.

Poslovna pravila u ovom dokumentu su Product Owner-usvojena. Dokument kao cjelina ima status **USVOJENO**.

---

# Status razvoja Business Modela

| Poglavlje | Status |
|-----------|--------|
| 1. Predmet i granica | USVOJENO |
| 2. Akteri | USVOJENO |
| 3. Entiteti | USVOJENO |
| 4. Procesi | USVOJENO |
| 5. Vrsta subjekta | USVOJENO |
| 6. Fizičko lice | USVOJENO |
| 7. Preduzetnik | USVOJENO |
| 8. Pravno lice | USVOJENO |
| 9. Dio stranog privrednog društva | USVOJENO |
| 10. Zajednička poslovna pravila | USVOJENO |
| 11. Novi korisnici i postojeći korisnici | USVOJENO |
| 12. Granica prema Konkursima | USVOJENO |
| 13. Granica prema e-Plaćanju | USVOJENO |
| 14. Granica prema Kalendaru kulture | USVOJENO |
| 15. Poslovna arhitektura slojeva | USVOJENO |
| 16. Legacy / backward compatibility granica | USVOJENO; tehnička migracija nije predmet BM-a |
| 17. Otvorene stavke | USVOJENO; ostaju samo FS / TS / MIGRATION razrade |

---

# Pravila upravljanja Business Modelom

1. DK-BM-002 je zvanična poslovna specifikacija registracije i korisničkog identiteta Platforme Digital Kotor.

2. Usvojena poslovna pravila u ovom dokumentu predstavljaju jedini izvor istine (Single Source of Truth) za platformski korisnički identitet.

3. Poglavlja i pravila sa statusom PO-USVOJENO mijenjaju se isključivo kroz PATCH koji predstavlja novu poslovnu ili Product Owner odluku.

4. Ovaj dokument ne uvodi nova poslovna pravila izvan usvojenih Product Owner odluka.

5. Ako postoji razlika između implementacije sistema i ovog Business Modela, implementacija se usklađuje sa Business Modelom, osim ako se odlukom ne izmijeni sam Business Model.

6. Dokument ne definiše DB kolone, ENUM vrijednosti, Laravel modele, migracije, kontrolere, Blade/HTML/JavaScript ni konkretan storage mapping.

---

## Sadržaj

1. Predmet i granica
2. Akteri
3. Entiteti
4. Procesi
5. Vrsta subjekta
6. Fizičko lice
7. Preduzetnik
8. Pravno lice
9. Dio stranog privrednog društva
10. Zajednička poslovna pravila
11. Novi korisnici i postojeći korisnici
12. Granica prema Konkursima
13. Granica prema e-Plaćanju
14. Granica prema Kalendaru kulture
15. Poslovna arhitektura slojeva
16. Legacy / backward compatibility granica
17. Otvorene stavke

---

# 1. Predmet i granica

DK-BM-002 je **zajednički platformski** poslovni model.

Predmet dokumenta je:

- registracija korisnika na Platformi digital.kotor.me;
- poslovna priroda registrovanog subjekta;
- korisnički identitet;
- osnovni identifikacioni podaci;
- osnovni kontaktni podaci;
- odnos novog modela prema postojećim korisnicima;
- poslovna pravila koja određuju kategorije subjekata.

Moduli poput Konkursa (`KN-*`), e-Plaćanja (`EP-*`) i Kalendara kulture (`KK-*`) koriste platformski korisnički identitet, ali zadržavaju sopstvena modulska pravila prihvatljivosti, dostupnosti, uloga i poslovnih procesa.

DK-BM-002 **ne** preuzima:

- `applicant_type` konkursa;
- `registration_form` konkursa;
- konkursne kriterijume prihvatljivosti;
- pravila konkretnog konkursa;
- EP pravila dostupnosti vrsta plaćanja;
- payment tok;
- uloge, ovlašćenja i poslovne procese Kalendara kulture.

---

# 2. Akteri

| Akter | Poslovna uloga u ovom modelu |
|-------|------------------------------|
| **Korisnik koji se registruje** | Nova osoba ili subjekt koji na Platformi otvara nalog prema kanonskom modelu. |
| **Postojeći korisnik** | Korisnik koji već ima nalog na Platformi. Zadržava nalog i istoriju. Ne ponavlja registraciju zbog uvođenja ovog modela. |
| **Platforma** | Prima registraciju, čuva identitet naloga, zahtijeva validne obavezne podatke i verifikaciju e-mail adrese. |

Konkursi, e-Plaćanje i Kalendar kulture koriste platformski korisnički identitet. Nijesu akteri procesa registracije.

Ovaj model opisuje registraciju i identitet **registrovanog platformskog subjekta**. Tehnički, administrativni ili drugi interni nalog koji postoji isključivo radi pristupa Platformi i izvršavanja platformske uloge **nije** automatski registrovani platformski subjekt i **nije** poseban akter ovog procesa.

---

# 3. Entiteti

Poslovni entiteti ovog modela:

| Entitet | Značenje |
|---------|----------|
| **Korisnički nalog** | Evidencija kojom se korisnik prijavljuje na Platformu. Korisničko ime je e-mail. |
| **Korisnički identitet** | Poslovni skup podataka koji opisuje ko je registrovani subjekt. |
| **Vrsta subjekta** | Jedna od tri kanonske kategorije: Fizičko lice, Pravno lice, Dio stranog privrednog društva. |
| **Fizičko lice** | Fizička osoba. Može, ali ne mora, biti registrovana kao preduzetnik. |
| **Preduzetnik** | Fizičko lice koje je registrovano za obavljanje djelatnosti. Nije posebna pravna priroda. |
| **Pravno lice** | Domaći pravni subjekt sa kontrolisanim pravnim oblikom. |
| **Dio stranog privrednog društva** | Posebna vrsta subjekta. Nije podvrsta Pravnog lica u ovom modelu. |
| **Ovlašćeno lice** | Fizička osoba koja zastupa Pravno lice pri registraciji. |
| **Zastupnik** | Fizička osoba koja zastupa Dio stranog privrednog društva pri registraciji. |
| **Korisnički profil** | Poslovni skup identifikacionih, kontaktnih i adresnih podataka vezan za isti nalog. |

Pravilo 1:1 primjenjuje se na korisnički nalog koji predstavlja registrovani platformski korisnički identitet / subjekt. Takav nalog predstavlja tačno jedan platformski korisnički identitet, a taj platformski identitet pripada tačno tom jednom nalogu. Isti takav nalog ne može paralelno predstavljati više platformskih korisničkih identiteta. Ima tačno jednu aktivnu Vrstu subjekta: Fizičko lice, Pravno lice ili Dio stranog privrednog društva. Korisnički profil pripada tom istom nalogu i tom jedinstvenom identitetu.

Tehnički, administrativni ili drugi interni nalog koji postoji isključivo radi pristupa Platformi i izvršavanja platformske uloge **ne** mora predstavljati registrovani platformski subjekt i **ne** mora imati identitet Fizičkog lica, Pravnog lica ili Dijela stranog privrednog društva samo zato što nalog postoji. Platformska uloga sama po sebi **ne** proizvodi Vrstu subjekta. Takav nalog **ne** smije se vještački klasifikovati kao Fizičko lice samo zato što pripada konkretnoj osobi. Osoba koja ima internu ili platformsku ulogu i dalje **može** imati registrovani korisnički identitet; nalog / autorizaciona uloga **nije** automatski isto što i registrovani platformski identitet subjekta. Ne uvodi se četvrta Vrsta subjekta za staff.

Preduzetnik nije drugi platformski identitet niti četvrta Vrsta subjekta; ostaje poslovni kontekst istog identiteta Fizičkog lica. KN `applicant_type`, EP availability i KK uloge nijesu dodatni platformski identiteti.

---

# 4. Procesi

Ovaj BM opisuje poslovne procese, ne tehničku realizaciju.

## 4.1 Registracija novog korisnika

1. Korisnik bira vrstu subjekta.
2. Korisnik unosi obavezne i uslovno obavezne podatke za izabranu granu.
3. Korisnik ponovo unosi e-mail adresu i korisničku lozinku u odgovarajuća polja za potvrdu, pri čemu vrijednosti moraju odgovarati izvornim vrijednostima.
4. Korisnik pokreće poslovnu akciju **Registruj se**.
5. Platforma prima registraciju samo ako su sva aktivna obavezna polja popunjena i validna.
6. Primjenjuje se verifikacija e-mail adrese.

## 4.2 Korišćenje Platforme od strane postojećeg korisnika

1. Postojeći korisnik zadržava postojeći nalog i njegovu istoriju.
2. Postojeći korisnik može normalno da se prijavi na Platformu.
3. Ne kreira se novi nalog samo zbog uvođenja ovog modela.
4. Ako postojeći profil nema podatak koji novi model zahtijeva, dopuna profila se zahtijeva tek prije korišćenja funkcionalnosti za koju je taj podatak potreban.
5. Nepotpunost postojećeg profila sama po sebi ne predstavlja globalnu blokadu korisničkog naloga.

Konkretan ekran, UI ili tehnički gate dopune **nije** predmet ovog BM-a.

## 4.3 Prijava

E-mail je korisničko ime za prijavu. Tehnička realizacija prijave nije predmet ovog BM-a.

---

# 5. Vrsta subjekta

Registracija razlikuje **tri** osnovne vrste subjekta:

1. Fizičko lice
2. Pravno lice
3. Dio stranog privrednog društva

Dio stranog privrednog društva **nije** podvrsta Pravnog lica u ovom modelu.

Preduzetnik **nije** treća pravna priroda.

Preduzetnik ostaje Fizičko lice koje je registrovano za obavljanje djelatnosti.

---

# 6. Fizičko lice

## 6.1 Pitanje o preduzetništvu

Za Fizičko lice postoji poslovno pitanje:

**Da li ste registrovani kao preduzetnik?**

Vrijednosti, ovim redosljedom:

1. Da
2. Ne

Odgovor **Da** znači da se na Fizičko lice primjenjuju dodatna pravila Preduzetnika iz poglavlja 7.

Odgovor **Ne** znači da se primjenjuje skup podataka iz poglavlja 6.4.

Isto pitanje, sa istim značenjem, primjenjuje se i na **Izmjena korisničkog profila** za postojeći identitet Fizičkog lica. To **nije** izbor nove Vrste subjekta i **nije** kreiranje drugog identiteta. Poglavlje 11.4.

## 6.2 Status rezidentnosti

Za Fizičko lice obavezan je Status rezidentnosti:

- Rezident
- Nerezident

Status rezidentnosti primjenjuje se i na Preduzetnika, jer je Preduzetnik Fizičko lice.

Pravna lica **nemaju** Status rezidentnosti.

## 6.3 Identifikacija fizičkog lica

### Rezident

- JMB je obavezan.
- JMB ima tačno 13 cifara.
- Validira se kontrolna cifra.

### Nerezident

Korisnik bira identifikacioni dokument:

- JMB
- Broj pasoša

Izabrani identifikacioni podatak je obavezan.

Ako je izabran JMB, primjenjuju se pravila validacije JMB-a.

Ako je izabran pasoš, Broj pasoša je obavezan.

Za Nerezidenta je obavezna **Država prebivališta**.

Ne uvoditi naselja.

## 6.4 Fizičko lice koje nije Preduzetnik

Poslovni skup podataka:

- Ime *
- Prezime *
- odgovarajući identifikacioni podatak *
- Država prebivališta * kada je Nerezident
- E-mail *
- Potvrdi e-mail *
- Korisnička lozinka *
- Potvrdi korisničku lozinku *
- Broj mobilnog telefona *
- Ulica i broj *
- Grad *

CRPS registracioni broj se **ne primjenjuje** na Fizičko lice koje nije Preduzetnik. Ne uvoditi CRPS za tu granu.

---

# 7. Preduzetnik

Preduzetnik koristi isti identitet fizičkog lica i ista pravila rezidentnosti.

Redosljed ključnih poslovnih podataka:

- Ime *
- Prezime *
- odgovarajući identifikacioni podatak *
- Naziv preduzetnika *
- PIB *
- CRPS registracioni broj *

Za Nerezidenta primjenjuje se i:

- Država prebivališta *

PIB Preduzetnika je obavezan.

Za PIB Preduzetnika važi zajedničko pravilo PIB-a iz poglavlja 10, tačka 17.

CRPS registracioni broj Preduzetnika je obavezan. PIB i CRPS registracioni broj su zasebni identifikacioni podaci i ne smiju se poistovjećivati.

Ovaj BM **ne** propisuje format CRPS registracionog broja.

Nakon poslovnih identifikacionih podataka slijede:

- E-mail *
- Potvrdi e-mail *
- Korisnička lozinka *
- Potvrdi korisničku lozinku *
- Broj mobilnog telefona *
- Ulica i broj *
- Grad *

---

# 8. Pravno lice

Pravno lice **nema** Status rezidentnosti.

## 8.1 Pravni oblik

Pravni oblik je kontrolisana lista sa **tačno** ovim vrijednostima:

1. Ortačko društvo (OD)
2. Komanditno društvo (KD)
3. Društvo sa ograničenom odgovornošću (DOO)
4. Akcionarsko društvo (AD)
5. Nevladino udruženje
6. Nevladina fondacija
7. Sportska organizacija
8. Privatna ustanova (PU)

U registracionom meniju „Pravni oblik“ PU stoji neposredno nakon KD. Interni zapisi su odvojeni: `users.user_type` = `Privatna ustanova`, kanonski `legal_form` = `private_institution`, oznaka za prikaz = `PU`.

Ne uvoditi:

- dodatnu vrstu ustanove ili drugu klasifikaciju unutar PU;
- Ostalo;
- generički NVO;
- Dio stranog privrednog društva kao pravni oblik.

Legacy kategorija `Ustanova (državne i privatne)` nije PU i ne dobija automatsko mapiranje.

## 8.2 Poslovni podaci

- Pravni oblik *
- Puni naziv pravnog lica *
- PIB *
- CRPS registracioni broj * kada je Pravni oblik Ortačko društvo (OD), Komanditno društvo (KD), Privatna ustanova (PU), Akcionarsko društvo (AD) ili Društvo sa ograničenom odgovornošću (DOO)
- Ime ovlašćenog lica *
- Prezime ovlašćenog lica *
- Identifikacioni dokument ovlašćenog lica *

Identifikacioni dokument ovlašćenog lica:

- JMB
- Broj pasoša

Ako je JMB:

- JMB ovlašćenog lica *

Ako je pasoš:

- Broj pasoša ovlašćenog lica *
- Država izdavanja pasoša *

Zatim:

- E-mail *
- Potvrdi e-mail *
- Korisnička lozinka *
- Potvrdi korisničku lozinku *
- Broj mobilnog telefona *
- Ulica i broj *
- Grad *

## 8.3 PIB Pravnog lica

PIB Pravnog lica je obavezan.

Za PIB Pravnog lica važi zajedničko pravilo PIB-a iz poglavlja 10, tačka 17.

## 8.4 CRPS registracioni broj Pravnog lica

CRPS registracioni broj **nije** obavezan za svako Pravno lice. Primjena u V1 zavisi od Pravnog oblika.

Obavezan je za:

- Ortačko društvo (OD)
- Komanditno društvo (KD)
- Privatna ustanova (PU), sa identifikacionom oznakom 8
- Akcionarsko društvo (AD)
- Društvo sa ograničenom odgovornošću (DOO)

Za te pravne oblike PIB i CRPS registracioni broj su zasebni identifikacioni podaci i ne smiju se poistovjećivati.

U V1 se **ne prikuplja** za:

- Nevladino udruženje
- Nevladinu fondaciju
- Sportsku organizaciju

Ovaj BM **ne** propisuje format CRPS registracionog broja.

## 8.5 V1 granica identifikatora za NVO i Sportsku organizaciju

PIB ostaje obavezan identifikacioni podatak za sve pravne oblike iz poglavlja 8.1, uključujući Nevladino udruženje, Nevladinu fondaciju i Sportsku organizaciju.

U V1 Digital Kotor **ne prikuplja** kao dio kanonskog korisničkog identiteta:

- dodatni matični ili registarski identifikator Nevladinog udruženja ili Nevladine fondacije iz njihovih matičnih registara;
- dodatni identifikator Sportske organizacije iz Registra sportskih organizacija;
- CRPS registracioni broj za te tri pravne oblike.

Ovo je granica obuhvata V1 kanonskog identiteta. Ne znači da ti subjekti nemaju matični registar, da nemaju registarski identifikator, niti da nikada nemaju CRPS.

Podrška centralnog CRPS šifarnika za oznaku 7 ne uvodi obavezu CRPS broja za ova tri pravna oblika.

## 8.6 Privatna ustanova

Privatna ustanova je jedan pravni oblik. Nema posebno polje vrste ustanove. Ranije razmatrani model sa šest vrsta privatnih ustanova je napušten.

Registracija koristi postojeće podatke pravnog lica. PIB i CRPS broj su obavezni. Očekivani CRPS prefiks je 8. Profil ne služi za samostalnu promjenu pravnog oblika.

Centralni CRPS validator prepoznaje oznake 1–13. Aktivne su 1–12. Oznaka 13, Evropsko ekonomsko interesno udruženje, prepoznaje se u strukturi i odbija se kao neaktivna. Jednocifreni prefiks sa sedmocifrenim serijskim brojem daje osmicifrenu osnovu. Dvocifreni prefiks sa sedmocifrenim serijskim brojem daje devetocifrenu osnovu. Serijski broj je 0000001–9999999. Osnova služi samo validaciji. U bazi ostaje originalni unos, uz trim okolnih razmaka. Jedinstvenost CRPS broja se ne uvodi. Podrška za prefiks ne uvodi odgovarajući pravni oblik u registraciju.

Postojeći nalozi, legacy kategorija `Ustanova (državne i privatne)`, sačuvane prijave i prava ostalih korisnika ostaju neizmijenjeni. Legacy vrijednost se ne mapira i nema backfill-a.

Pristup modulima usvojen odlukom DK-IDENTITY-INSTITUTIONS-01-R1 zamjenjuje ograničenje iz v1.0.8. Privatna ustanova može podnijeti prijavu na konkurs ženskog preduzetništva kroz kategoriju `ostalo` i Obrazac 1b, na omladinski konkurs kroz Obrazac M1b i na MMSP konkurs kroz Obrazac P1b. To je pravo podnošenja uz postojeće konkursne uslove, a ne automatsko ispunjenje svih uslova. PU ne postaje DOO, AD, OD, KD ni privredno društvo u kanonskom identitetu. e-Plaćanje je dostupno pod istim uslovima kao DOO, AD, OD i KD. Iznosi, računi i finansijska pravila se ne mijenjaju. Kalendar kulture koristi postojeće uloge i dozvole. Uloga Organizator se ne dodjeljuje automatski pri registraciji. Nevladina fondacija nije predmet ove odluke.

---

# 9. Dio stranog privrednog društva

Dio stranog privrednog društva je **posebna vrsta subjekta**.

Dio stranog privrednog društva **nema** Status rezidentnosti. Status rezidentnosti je svojstvo Fizičkog lica i ne primjenjuje se na Dio stranog privrednog društva.

## 9.1 Poslovni podaci subjekta

- Naziv stranog privrednog društva *
- Naziv dijela stranog privrednog društva u Crnoj Gori *
- PIB *
- CRPS registracioni broj *

PIB Dijela stranog privrednog društva je obavezan podatak. Predstavlja poreski identifikacioni broj dodijeljen u Crnoj Gori. PIB je odvojen i različit podatak od CRPS registracionog broja. Platforma zahtijeva unos PIB-a prilikom registracije Dijela stranog privrednog društva.

CRPS registracioni broj Dijela stranog privrednog društva ostaje obavezan. CRPS registracioni broj **nije** identifikator isključivo Dijela stranog privrednog društva. Isti poslovni podatak se u V1 zahtijeva i za Preduzetnika i za Pravno lice oblika OD, KD, AD i DOO, prema poglavljima 7 i 8.

Za PIB Dijela stranog privrednog društva važi zajedničko pravilo PIB-a iz poglavlja 10, tačka 17.

Ovaj BM **ne** propisuje format CRPS registracionog broja za bilo koji subjekt.

Funkcionalna i tehnička razrada pravila PIB-a pripada `DK-FS-002` / `DK-TS-002`.

## 9.2 Zastupnik

- Ime zastupnika *
- Prezime zastupnika *
- Identifikacioni dokument zastupnika *

Identifikacioni dokument zastupnika:

- JMB
- Broj pasoša

Ako je JMB:

- JMB zastupnika *

Ako je pasoš:

- Broj pasoša zastupnika *
- Država izdavanja pasoša *

Zatim:

- E-mail *
- Potvrdi e-mail *
- Korisnička lozinka *
- Potvrdi korisničku lozinku *
- Broj mobilnog telefona *
- Ulica i broj *
- Grad *

Ulica i broj + Grad predstavljaju adresu **dijela stranog privrednog društva u Crnoj Gori**.

---

# 10. Zajednička poslovna pravila

1. Sva aktivna polja označena sa `*` moraju biti popunjena i validna prije završetka registracije.

2. Uslovno polje je obavezno samo kada je njegova grana aktivna.

3. E-mail je korisničko ime za prijavu.

4. E-mail mora biti jedinstven.

5. Primjenjuje se verifikacija e-mail adrese.

6. Potvrdi e-mail mora odgovarati vrijednosti E-mail.

7. Potvrda e-maila nije zaseban poslovni podatak i ne čuva se kao takva.

8. Potvrdi korisničku lozinku mora odgovarati korisničkoj lozinci.

9. Potvrda korisničke lozinke nije zaseban poslovni podatak i ne čuva se kao takva.

10. Broj mobilnog telefona predstavlja jedno poslovno polje. Korisnički interfejs može koristiti izbor međunarodnog pozivnog broja. Tehnički način čuvanja ne pripada ovom BM-u.

11. Ulica i broj su obavezni.

12. Vrijednost `bb` je dozvoljena kada objekat nema broj.

13. Grad je obavezan.

14. Grad se **ne** ograničava na teritoriju Opštine Kotor.

15. Ne uvoditi naselja kao obavezni dio registracionog modela.

16. Poslovna akcija završetka registracije korisniku se prikazuje kao: **Registruj se**.

17. Zajedničko pravilo PIB-a za Preduzetnika, Pravno lice i Dio stranog privrednog društva, pri registraciji, izmjeni profila i dopuni identiteta:
    - PIB ima tačno 8 cifara;
    - kontrolna cifra se **ne** provjerava;
    - PIB ne smije pripadati drugom platformskom korisničkom identitetu; jedinstvenost se provjerava prema postojećem modelu identiteta, uz izuzetak sopstvenog identiteta korisnika;
    - ispravan format **ne** potvrđuje da je PIB dodijeljen od nadležnog organa; Platforma ne potvrđuje postojanje PIB-a u zvaničnom registru.

---

# 11. Novi korisnici i postojeći korisnici

## 11.1 Kanonsko pravilo za postojeće korisnike

Uvođenje novog modela registracije i korisničkog identiteta **ne zahtijeva ponovnu registraciju** postojećih korisnika Platforme. Postojeći korisnički nalog i njegova istorija ostaju sačuvani.

Postojeći korisnik može normalno da se prijavi na Platformu. Ako postojeći profil nema podatak koji novi model zahtijeva, dopuna profila se zahtijeva tek prije korišćenja funkcionalnosti za koju je taj podatak potreban. Nepotpunost postojećeg profila sama po sebi ne predstavlja globalnu blokadu korisničkog naloga.

Iz ovog pravila poslovno proizlazi:

- postojeći nalog se ne briše zbog uvođenja ovog modela;
- postojeći korisnik ne kreira novi nalog samo zbog novog modela;
- identitet naloga i njegova istorija ostaju povezani sa istim korisnikom;
- nedostajući obavezni podatak rješava se dopunom postojećeg profila.

Ovaj BM **ne** definiše kako će tehnički biti izvedena dopuna ili migracija. Ne propisuje SQL backfill, automatsku konverziju postojećih kategorija, automatsko postavljanje PIB-a, automatsko brisanje ili izmjenu statusa rezidentnosti, novu šemu podataka, middleware niti konkretan UI/redirect mehanizam dopune.

## 11.2 Novi korisnik

Nakon aktiviranja novog modela, novi korisnik registruje se prema kanonskom modelu ovog dokumenta.

## 11.3 Postojeći korisnik

Postojeći korisnik zadržava postojeći nalog i istoriju.

Postojeći korisnik može normalno da se prijavi na Platformu.

Ako mu nedostaje podatak potreban za korišćenje određene funkcionalnosti po novom modelu, dopunjava postojeći profil tek prije korišćenja te funkcionalnosti.

Nepotpunost postojećeg profila sama po sebi ne predstavlja globalnu blokadu korisničkog naloga.

Ne zahtijeva se ponovna registracija.

## 11.4 Izmjena preduzetničkog statusa na postojećem profilu

Preduzetnik ostaje Fizičko lice. Nije nova pravna priroda i nije zaseban platformski identitet.

Na **Izmjena korisničkog profila** postojeći korisnik čiji je kanonski identitet Fizičko lice smije izmijeniti trenutni preduzetnički status u oba smjera:

1. Fizičko lice → Preduzetnik
2. Preduzetnik → Fizičko lice

U oba slučaja ostaju isti:

- korisnički nalog;
- korijen kanonskog identiteta;
- identitet Fizičkog lica.

Ne kreira se novi nalog. Ne kreira se drugi identitet Fizičkog lica. Nije dozvoljen prelaz Fizičko lice ↔ Pravno lice, niti prelaz u Dio stranog privrednog društva.

Trenutna klasifikacija Preduzetnika je poslovno stanje **registrovan kao preduzetnik**. Prisustvo zadržanih poslovnih podataka samo po sebi **ne** čini korisnika trenutnim Preduzetnikom.

**Fizičko lice → Preduzetnik** zahtijeva validne:

- Poslovno ime / Naziv preduzetnika;
- PIB;
- Broj registracije u CRPS.

Postojeći Preduzetnik smije mijenjati ta tri podatka. Polja se ne zaključavaju nakon prvog unosa.

**Preduzetnik → Fizičko lice** prestaje da klasifikuje korisnika kao trenutnog Preduzetnika, ali **ne briše** već unijete:

- Poslovno ime / Naziv preduzetnika;
- PIB;
- Broj registracije u CRPS.

Ti podaci ostaju zadržani kao neaktivni/istorijski podaci profila.

Ako se isti korisnik ponovo izjasni kao Preduzetnik, zadržane vrijednosti se ponovo prikazuju radi pregleda i izmjene. Ponovna aktivacija mora proći istu validaciju Preduzetnika. Postojanje zadržanih podataka **nije** dokaz da su i dalje validni.

Ovaj lifecycle **ne** mijenja postojeće konkursne, e-Plaćanje ni druge modulski snapshot zapise. Nova upotreba funkcije čita trenutni kanonski identitet; već sačuvani transakcioni/modulski zapisi se ne reklasifikuju automatski.

## 11.5 Legacy obično Fizičko lice bez kompletnog kanonskog identiteta

Ovo poglavlje je PO-usvojeni corrective. Proširuje već usvojeni princip Dopune identiteta na **obično Fizičko lice** koje još nema kompletan kanonski identitet.

Ne mijenja:

- pravilo da su Fizičko lice i Preduzetnik ista pravna priroda i da Preduzetnik nije treća pravna priroda;
- pravilo da rezidentnost postoji samo za Fizičko lice, uključujući Preduzetnika, i da je Pravno lice nema;
- već usvojeni declare-on-use tok za postojeće poslovne subjekte (uključujući DOO);
- postojeća pravila o povlačenju plaintext JMB-a.

### Poslovni princip

Legacy obično Fizičko lice bez kompletnog kanonskog identiteta **ne** izlazi iz legacy modela automatskim grupnim prepisivanjem ni pojedinačnom ručnom migracijom naloga.

Izlazak je isključivo kroz Dopunu identiteta, po principu declare-on-use:

1. Prijava na Platformu sama po sebi ne prebacuje korisnika u kanonski identitet.
2. Korisnik može koristiti funkcionalnosti koje ne zahtijevaju kanonski identitet.
3. Kada pokuša funkcionalnost koja zahtijeva kanonski identitet, preusmjerava se na Dopunu identiteta.
4. Nakon uspješne Dopune vraća se na funkcionalnost iz koje je preusmjeren.

Samo izmjena starog profila **ne** pokreće automatski prelazak u kanonski model.

### Šta Dopuna radi

Dopuna prefilluje postojeće pouzdane podatke koje Platforma već ima. Korisnik ih provjerava i dopunjuje ono što nedostaje.

Adresa se prefilluje tačno onako kako je sačuvana. Grad se prefilluje samo ako je već posebno sačuvan. Grad se **ne** izvodi niti parsira iz slobodnog teksta adrese. Ako grad nedostaje, korisnik ga mora unijeti.

Ako je rezidentnost već sačuvana kao rezident ili nerezident, ta vrijednost se prefilluje i korisnik je potvrđuje. Ako nedostaje, korisnik mora izabrati. Sačuvana legacy vrijednost sama po sebi **ne** postaje kanonska dok Dopuna ne uspije.

Ako Platforma već ima upotrebljiv bezbjedno sačuvani JMB, korisnik ga ne unosi ponovo i JMB mu se ne prikazuje. Taj postojeći JMB koristi se pri nastanku kanonskog identiteta Fizičkog lica. Plaintext JMB se ne vraća. Ako upotrebljiv postojeći JMB ne postoji, Dopuna traži unos JMB-a prema važećim pravilima za Fizičko lice.

Isti JMB ne smije stvoriti drugi kanonski identitet Fizičkog lica. U konfliktu se Dopuna ne završava i korisniku se ne prikazuju podaci drugog korisnika.

### Nastanak kanonskog identiteta

Kanonski identitet nastaje **tek** nakon uspješnog završetka Dopune.

Nastanak mora biti cjelovit: nalog dobija jedan kompletan kanonski identitet Fizičkog lica, ili ne dobija ništa. Djelimičan identitet ne smije ostati.

Ako korisnik napusti Dopunu prije uspjeha, ne nastaje poseban status dopune u toku, ne nastaje nacrt identiteta i ne nastaju djelimični zapisi. Korisnik ostaje legacy. Pri narednom pokušaju funkcionalnosti koja zahtijeva kanonski identitet ponovo ulazi u Dopunu.

Ako korisnik već ima kompletan kanonski identitet Fizičkog lica, Dopuna se ne prikazuje i ne smije nastati drugi identitet. Korisnik se vraća na traženu funkcionalnost.

### Poslije uspjeha

Nakon uspješne Dopune kanonski identitet Fizičkog lica je autoritativni izvor identitetskih podataka. Prelazak je jednosmjeran. Kasnije izmjene idu kroz postojeći kanonski profil, ne kroz ovu Dopunu.

Postojeća legacy polja naloga se ovim corrective-om **ne brišu**. Postojeći bezbjedno sačuvani JMB se ne uklanja. Čišćenje tih polja ostaje zaseban budući posao nakon kompletnog legacy audita.

Ne uvodi se nova evidencija prelaska. Sama činjenica kompletnog kanonskog identiteta jeste prelazak.

Korisniku se ne prikazuju tehnički pojmovi. Vidljivi naziv je poslovno jednostavan, na primjer „Dopuna podataka“.

Ovaj BM i dalje **ne** propisuje SQL, bulk mehanizam, novu tabelu, novo polje ni tehničku realizaciju. To ostaje van ovog poglavlja. Funkcionalno ponašanje razrađuje `DK-FS-002`. Tehnička realizacija ostaje za naknadni `DK-TS-002` i ovim korakom se ne otvara.

---

# 12. Granica prema Konkursima

DK-BM-002 definiše identitet korisnika Platforme.

`KN-*` zadržava:

- Podnosioca / Podnositeljku;
- prihvatljivost na konkretnom konkursu;
- `applicant_type`;
- `registration_form`;
- konkursne obrasce;
- prebivalište / sjedište kao uslov konkretnog konkursa;
- ostala konkursna pravila.

Ograničenje prebivališta ili sjedišta na Opštinu Kotor u konkretnom konkursu **ne** predstavlja ograničenje polja Grad pri platformskoj registraciji.

To su dva različita poslovna sloja.

---

# 13. Granica prema e-Plaćanju

DK-BM-002 je platformski kanon korisničkog identiteta.

`EP-*` kasnije treba da referencira ovaj model za:

- vrstu subjekta;
- pravni oblik;
- rezidentnost;
- identifikacione podatke;
- osnovni korisnički identitet.

e-Plaćanje zadržava svoja modulska pravila, uključujući:

- koja kategorija korisnika smije koristiti određenu vrstu plaćanja;
- dostupnost računa;
- payment tok;
- snapshot uplatioca;
- ostala EP poslovna pravila.

Ovaj dokument **ne** mijenja EP dokumentaciju.

---

# 14. Granica prema Kalendaru kulture

DK-BM-002 definiše platformski korisnički identitet.

Kalendar kulture koristi platformski identitet registrovanog korisnika.

Kalendar kulture samostalno definiše svoje uloge, ovlašćenja i poslovne procese.

Korisnička uloga u Kalendaru kulture **nije** Vrsta subjekta.

Uloga u Kalendaru kulture **ne** mijenja platformski korisnički identitet.

Ovaj dokument **ne** prenosi poslovna pravila Kalendara kulture i **ne** mijenja KK dokumentaciju.

---

# 15. Poslovna arhitektura slojeva

Poslovni slojevi se ne miješaju:

1. **Platformski identitet** — `DK-*`. Ko je registrovani subjekt Platforme i kojoj Vrsti subjekta pripada. Uloga nije identitet. Uloga nije Vrsta subjekta.
2. **Kalendar kulture** — `KK-*`. Uloge, ovlašćenja i poslovni procesi Kalendara kulture koriste platformski identitet, ali ne određuju Vrstu subjekta niti mijenjaju platformski identitet.
3. **Konkursi** — `KN-*`. Modulska prihvatljivost: ko može biti Podnosilac / Podnositeljka na konkretnom konkursu.
4. **e-Plaćanje** — `EP-*`. Modulska dostupnost: koja kategorija korisnika može koristiti konkretnu vrstu plaćanja.

DK-BM-002 ne definiše tehničku arhitekturu implementacije.

---

# 16. Legacy / backward compatibility granica

Postojeće runtime stanje može sadržati, između ostalog:

- postojeće kategorije korisnika;
- legacy kategorije;
- Preduzetnike bez PIB-a;
- pravna lica sa legacy statusom rezidentnosti;
- postojeće adrese;
- konkursne klasifikacije Podnosioca;
- druge veze prema korisniku.

DK-BM-002 **ne** rješava njihovu tehničku migraciju.

Za legacy obično Fizičko lice bez kompletnog kanonskog identiteta poslovni izlazak je zatvoren u §11.5: Dopuna identiteta, declare-on-use, bez automatskog bulk prepisivanja i bez pojedinačne ručne migracije naloga. To ne mijenja ostale stavke ove granice niti već usvojeni declare-on-use tok za postojeće poslovne subjekte.

Postojeći korisnik može normalno da se prijavi na Platformu. Ako postojeći profil nema podatak koji novi model zahtijeva, dopuna profila se zahtijeva tek prije korišćenja funkcionalnosti za koju je taj podatak potreban. Nepotpunost postojećeg profila sama po sebi ne predstavlja globalnu blokadu korisničkog naloga.

Svako buduće FS, TS ili migration rješenje mora poštovati poslovno pravilo iz poglavlja 11:

- nema ponovne registracije postojećih korisnika;
- postojeći korisnički nalog ostaje sačuvan;
- istorija ostaje sačuvana;
- nedostajući podaci dopunjavaju se na postojećem profilu;
- tehnička migracija ne smije proizvoljno promijeniti poslovni identitet postojećeg korisnika;
- postojeće veze modula prema korisničkom nalogu moraju biti očuvane.

Detaljni gate, UI ili redirect mehanizam dopune **nije** predmet ovog BM-a. Pripada FS/TS.

Ove tehničke stavke se ne pretvaraju u nova Product Owner poslovna pitanja, osim ako stvarno tehničko ograničenje pokaže konflikt sa usvojenim poslovnim ponašanjem.

---

# 17. Otvorene stavke

Usvojena poslovna pravila u ovom dokumentu **nisu** otvorena pitanja.

Zatvoreno je:

Postojeći korisnik može normalno da se prijavi na Platformu. Dopuna nedostajućih podataka zahtijeva se tek prije korišćenja funkcionalnosti za koju su ti podaci potrebni.

Za legacy obično Fizičko lice bez kompletnog kanonskog identiteta put izlaska je zatvoren u §11.5.

Za PIB i CRPS registracioni broj:

- PIB i CRPS registracioni broj su zasebni identifikacioni podaci;
- primjena CRPS registracionog broja po Vrsti subjekta i Pravnom obliku je zatvorena u ovom BM-u (poglavlja 6, 7, 8 i 9);
- V1 granica za Nevladino udruženje, Nevladinu fondaciju i Sportsku organizaciju je zatvorena: dodatni matični/registarski identifikator i CRPS se ne prikupljaju kao dio kanonskog identiteta;
- format CRPS registracionog broja ostaje za FS/TS.

Za PIB Dijela stranog privrednog društva:

- poslovna obaveznost PIB-a je zatvorena;
- odvojenost PIB-a od CRPS registracionog broja je zatvorena;
- pravilo PIB-a je zatvoreno u poglavlju 10, tačka 17; funkcionalna i tehnička razrada ostaje za FS/TS.

`DK-FS-002` je usklađen sa ovim pravilima o CRPS registracionom broju. Ta usklađenost **nije** predmet ovog BM-a.

Sljedeće stavke **nisu** BM pitanja:

## A. FUNCTIONAL SPECIFICATION

- konkretno UI ponašanje;
- validacione poruke;
- funkcionalno ponašanje kontrolisanih listi;
- funkcionalni tok dopune profila u okviru usvojenog poslovnog pravila iz poglavlja 11;
- način prikaza verifikacije e-mail adrese;
- format CRPS registracionog broja, nakon pouzdane provjere;
- funkcionalna razrada pravila PIB-a iz poglavlja 10, tačka 17.

## B. TECHNICAL DESIGN

- struktura baze;
- kolone i katalozi;
- mapiranje postojećeg `users.user_type` modela;
- tehničko čuvanje Vrste subjekta;
- tehničko čuvanje Pravnog oblika;
- tehničko čuvanje Statusa rezidentnosti;
- tehničko čuvanje identifikacionih podataka;
- način čuvanja broja mobilnog telefona;
- tehnička implementacija verifikacije e-mail adrese;
- tehnička realizacija jedinstvenosti e-maila;
- transitional / null stanja.

## C. MIGRATION / BACKWARD COMPATIBILITY

- migracije i backward compatibility;
- očuvanje postojećih veza drugih modula;
- Preduzetnici bez PIB-a;
- pravna lica sa legacy statusom rezidentnosti;
- postojeće adrese.

Buduće FS / TS / migration rješenje mora poštovati poglavlje 11 i poglavlje 16. Tehničke stavke se ne pretvaraju u nova Product Owner poslovna pitanja, osim ako stvarno tehničko ograničenje pokaže konflikt sa usvojenim poslovnim ponašanjem.

---

**Kraj dokumenta DK-BM-002 v1.0.6**