# Izvor uputstva za Moderatora

**Datum:** 2026-12-24

> **Napomena 30.12.2026:** opisani skup je u produkciji kroz prihvaćeni paket CR-005–CR-020. Navodi o lokalnom stanju ispod su istorijski. Izvor ne obuhvata kasnije zahtjeve, a zamjena javnog PDF-a i dalje čeka odobrenje vlasnika. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Stanje koje opisuje:** lokalni skup CR-005, CR-006, KK-BUG-003, KK-BUG-005, KK-UX-NAV, CR-007, CR-009 i CR-010.

**Javni PDF:** `public/pdf/Moderator uputstvo.pdf` nije zamijenjen. Ovaj fajl je izvor za kasniju verziju, ako je vlasnik projekta posebno odobri.
**CR-007:** lokalno implementiran i lokalno commitovan kao `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb`. Praktična poslovna validacija je djelimično izvršena u evidentiranom obuhvatu. Kompletna praktična validacija nije završena. Javni PDF i dalje opisuje raniji generator. CR-009 je lokalno implementiran, lokalno commitovan i ne mijenja ovlašćenja Moderatora.
**CR-010:** lokalno implementiran i lokalno commitovan kao `7fd0c1a870b164717a339f356d938851d9c80503`. Vlasnik je praktično potvrdio ispravan rad kod Moderatora i usvojeni vizuelni prikaz sekcija odgađanja i otkazivanja. To nije kompletna praktična validacija svih scenarija CR-010. Javni PDF i dalje opisuje ranije odvojene akcije odgađanja i povratka u Planiran.

Pregledan je cijeli javni PDF, šest stranica. Odstupanja su u prvom poglavlju. Tekst od poglavlja 1 nadalje je predloženo uputstvo za lokalno validirano stanje. Zadržava pravila iz PDF-a koja i dalje važe.

---

## Odstupanja javnog PDF-a

1. Uvod kaže da je uputstvo zasnovano na finalnom V1 interfejsu. Ne opisuje kalendarski dijalog, prenos datuma, objedinjenu formu, kombinovani period ni navigaciju u jednom redu.
2. Tabela u §2 ne pominje „Kalendar kulture“ kao mjesto pregleda dana i kreiranja, niti skraćivanje dugog naziva organizatora i prelazak u mobilni meni.
3. §4 vodi kreiranje samo preko huba: Događaji organizatora → „+ Novi događaj“. Ne opisuje „Kreiraj događaj“ iz dijaloga današnjeg ili budućeg datuma.
4. Koraci 5 i 6 u §4 razdvajaju čuvanje nacrta i naknadno dodavanje održavanja. Forma za novi događaj prikazuje sekciju „Održavanja“ sa tabelom, modalom i generatorom. PDF to ne opisuje.
5. §5 opisuje polja održavanja kao kasniji korak. Ne opisuje tabelu na izmjeni nacrta ni modalne forme za dodavanje, izmjenu i generisanje.
6. §5.1 ne razdvaja „Dodaj održavanje“ na formi za kreiranje od istog natpisa u modalu na izmjeni. Ne navodi širinu stranice izmjene od 960 px ni to da interna oznaka N-TR-04 nije prikazana moderatoru.
7. §10 kaže: „Period Manifestacije se izračunava iz povezanih Događaja i ne unosi se ručno.“ To više nije važeće pravilo. Forma ima „Početak perioda“ i „Završetak perioda“.
8. Koraci u §10.1 ne pominju prenos izabranog kalendarskog datuma u oba polja perioda.
9. §13 tačno kaže da se događaj može sačuvati bez održavanja, a da se bez održavanja ne može poslati. Ne pominje upozorenje kada bi unijeti podaci bili odbačeni, ni to da upozorenje zavisi od uključenog JavaScripta.
10. §13 i §14 ne razlikuju prošli datum, koji je samo pregled, od današnjeg i budućeg datuma, na kojima postoje akcije kreiranja.
11. Najkraći putevi u §14 ne uključuju kalendar.
12. PDF ne kaže da gost sa kalendara ide na prijavu i da običan prijavljeni korisnik ne dobija moderatorski dijalog.

Sljedeće iz PDF-a ostaje tačno i prenijeto je u izvor: granice uloge, aktivni organizator, polja događaja, pravila polja održavanja, naslovna fotografija, uslov slanja, povrat na doradu, prijedlog izmjene, otkazivanje, arhiviranje, zabrana trajnog brisanja, povezivanje događaja sa manifestacijom, statusi i postojeći generator koji odmah upisuje seriju.

---

# Uputstvo za upotrebu — Moderator

Korisnička uloga: Moderator.

Ovo uputstvo opisuje lokalno validirani interfejs. Nazivi menija, statusa i dugmadi navedeni su onako kako ih korisnik vidi.

## 1. Namjena i uloga Moderatora

Moderator radi u ime registrovanog Organizatora za kojeg ima aktivno ovlašćenje. Priprema Događaje i Manifestacije, održava njihove podatke dok su u dozvoljenom stanju i šalje ih Uredniku na odobrenje.

- kreira Događaje i Manifestacije u kontekstu aktivnog Organizatora;
- dodaje Održavanja i naslovne fotografije;
- šalje sadržaj Uredniku na odobrenje;
- dorađuje sadržaj koji Urednik vrati;
- za objavljene Događaje koristi prijedlog izmjene umjesto direktnog uređivanja;
- može koristiti lifecycle akcije na objavljenom sadržaju kada su dostupne.

Moderator ne može direktno objaviti Događaj ili Manifestaciju i ne upravlja katalogom Lokacija, Kategorija, Oznaka ili Organizatora.

## 2. Prijava, kalendar i Moderiranje

Kada korisnik ima aktivno moderatorsko ovlašćenje, u navigaciji Kalendara kulture vidi „Kalendar kulture“, „Kontrolna tabla“ i „Moderiranje“.

| Stavka | Namjena |
| --- | --- |
| Kalendar kulture | Mjesec, dijalog izabranog dana i kreiranje za današnji ili budući datum. |
| Kontrolna tabla | Pregled Nacrta, Događaja na odobrenju i aktivnih prijedloga izmjena. |
| Moderiranje | Glavni hub za rad u kontekstu Organizatora. |
| Organizator: {naziv} | Oznaka trenutno aktivnog Organizatora. Dug naziv se u redu skraćuje trotačkom. Pun naziv je u nazivu elementa i u mobilnom meniju. |
| Promijeni organizatora | Promjena konteksta kada Moderator ima više Organizatora. |

Stavke Kalendara kulture ostaju u jednom redu dok ima širine. Natpis se ne lomi i font se ne smanjuje. Kada red ne staje, otvara se postojeći mobilni meni sa istim stavkama.

### 2.1. Hub Moderiranje

Kada je Organizator izabran, hub nudi:

- Događaji organizatora;
- Manifestacije organizatora;
- Promijeni organizatora — samo ako imate više od jednog Organizatora.

## 3. Aktivni Organizator

Sve moderatorske akcije ostaju u kontekstu aktivnog Organizatora.

- Ako imate tačno jednog Organizatora, sistem ga postavlja automatski i „Promijeni organizatora“ se ne prikazuje.
- Ako imate više Organizatora i kontekst nije postavljen, prikazuje se izbor i „Nastavi“ gdje je ponuđeno.
- Za promjenu koristite „Promijeni organizatora“, izaberite Organizatora i „Primijeni“ gdje je ponuđeno.
- Nakon promjene, liste se odnose na novoizabranog Organizatora.
- Ako kreiranje krene iz kalendara prije izbora organizatora, povratak poslije izbora vodi nazad na kreiranje događaja ili manifestacije, uz ponovo provjeren datum. Prošli datum se u polja ne vraća.

## 4. Kalendar

Klik na dan otvara dijalog tog dana.

Dijalog prikazuje objavljene događaje koji tog dana imaju aktivno održavanje: naziv, vrijeme, lokaciju i link ka javnom detalju. Prikazuje i objavljene manifestacije čiji važeći period obuhvata taj datum: naziv, period i link ka javnom programu. Nacrt, sadržaj na odobrenju, otkazano i odgođeno održavanje ne ulaze u dijalog.

Prazan datum to saopštava.

„Kreiraj događaj“ i „Kreiraj manifestaciju“ postoje samo za današnji i budući datum. Prošli datum je samo pregled. Akcije vode na moderatorske forme, ne na izmjenu postojećeg zapisa.

Gost sa zaštićenog kalendara ide na prijavu. Običan prijavljeni korisnik ne dobija ovaj dijalog.

## 5. Kreiranje Događaja

Dva ulaza vode na istu formu:

1. Kalendar → današnji ili budući dan → „Kreiraj događaj“. Izabrani datum se nudi pri dodavanju održavanja i ostaje izmjenjiv.
2. Moderiranje → Događaji organizatora → „+ Novi događaj“.

Forma sadrži podatke događaja i sekciju „Vrijeme održavanja (N)“. Dok nema unesenih termina, tabela se ne prikazuje, a centrirana poruka glasi „Nijesu uneseni termini održavanja“. „Dodaj termin“ otvara modal sa datumom, vremenom, cjelodnevnošću i lokacijom. „Dodaj više termina“ otvara generator. Dodati termini stoje u tabeli i mogu se izmijeniti ili ukloniti prije čuvanja.

- „Sačuvaj nacrt“ čuva događaj. Ako nema dodatih održavanja, nacrt ostaje bez održavanja. Ako postoje dodata održavanja, čuvaju se zajedno sa događajem.
- Kada je događaj spreman, izaberite „Pošalji na odobrenje“. Slanje i dalje traži najmanje jedno održavanje.

### 5.1. Polja Događaja

| Polje | Pravilo |
| --- | --- |
| Naslov | Može biti prazan u početnom nacrtu; obavezan za slanje. |
| Opis | Opciono. |
| Organizator | Zaključan na aktivni Organizator; nije polje koje Moderator mijenja. |
| Kategorija | Bira se jedna aktivna Kategorija; obavezna za slanje. |
| Oznake | 0 ili više postojećih aktivnih Oznaka; nema slobodnog unosa. |
| Naslovna fotografija | Opciono; dodaje se inline uploadom. |

Moderator ne objavljuje Događaj. Objavi ga Urednik nakon odobrenja.

## 6. Održavanje

| Polje | Pravilo |
| --- | --- |
| Datum | Obavezno u redu koji se čuva. |
| Od | Opciono početno vrijeme. |
| Do | Opciono završno vrijeme; mora biti nakon početka. |
| Cjelodnevno | Ne koristi se zajedno sa vremenima Od/Do. |
| Kataloška lokacija | Opciono. |
| Ručni naziv lokacije | Opciono; koristi se umjesto kataloške lokacije. |

Na kreiranju i izmjeni dugme „Dodaj više termina“ otvara generator „Raspored održavanja“. Prvo se podešava početni datum, ponavljanje, „Generiši prema“ broju održavanja ili krajnjem datumu, termini, vrijeme, cjelodnevnost i lokacija. „Kopiraj lokaciju na ostale termine“ prenosi lokaciju prvog termina. „Generiši raspored“ priprema pregled i ne upisuje održavanja.

Pregled prikazuje ukupan broj i tabelu. Datum, vrijeme i lokacija mogu se izmijeniti. Red se može dodati ili ukloniti. „Potvrdi raspored“ na kreiranju prenosi redove u formu. Konačno čuvanje ostaje „Sačuvaj nacrt“. „Odustani“ odbacuje samo pripremljeni raspored. Na izmjeni potvrda upisuje novi skup i ostavlja ranije sačuvana održavanja.

Broj održavanja je broj pojedinačnih termina, ne broj dana. Ako broj nije djeljiv brojem dnevnih termina, posljednji dan ima samo potreban broj termina. Najviše 100 održavanja u jednoj operaciji. 101 se odbija.

Na izmjeni nacrta postojeći termini stoje u tabeli „Termini održavanja (N)“. „Dodaj termin“ i izmjena ostaju dostupni. Uklanjanje traži potvrdu. Kartice na toj stranici imaju istu širinu, do 960 px.

Održavanje se fizički briše samo prije prvog slanja Događaja na odobrenje.

### 6.1. Objavljeni Događaj

| Akcija | Rezultat |
| --- | --- |
| Odgodi | Otvara modal „Odgodi održavanje“. Bez novog termina Planirano Održavanje postaje Odgođeno. Sa „Odredi novi termin“ isto Održavanje dobija novi datum, vrijeme i lokaciju i ostaje Planirano. |
| Otkaži održavanje | Planirano ili Odgođeno Održavanje postaje Otkazano. |
| Odredi novi termin | Odgođenom Održavanju se postavlja novi datum, vrijeme i lokacija i ono ponovo postaje Planirano. Razlog odgađanja se ne unosi. |

Na Planiranom Održavanju lijeva sekcija ima polje „Razlog odgađanja (opciono)“ i dugme „Odgodi“. Desna sekcija ostaje otkazivanje. Sekcije su jednake širine. Na uskom prikazu stoje jedna ispod druge. Klik na „Odgodi“ otvara modal i prenosi uneseni razlog. Razlog u modalu ostaje izmjenjiv. Novi datum bira Moderator. Vrijeme i lokacija se unaprijed popunjavaju. „Nazad“ zatvara modal. „Potvrdi odgađanje“ odgađa bez novog termina. „Odgodi i zakaži novi termin“ odgađa i odmah upisuje novi termin. Korisnik ostaje na istoj stranici Događaja.

„Završen“ je sistemski status i ne postavlja se ručno.

## 7. Naslovna fotografija

Moderator može dodavati i mijenjati naslovnu fotografiju direktno na formi dok je sadržaj u stanju koje dozvoljava uređivanje.

- „Izaberi fotografiju“ ili prevlačenje fajla u zonu za upload;
- „Zamijeni“ za novu fotografiju;
- „Ukloni“ za uklanjanje postojeće;
- preview prije čuvanja;
- JPEG/JPG, PNG ili WebP;
- maksimalno 2 MB;
- upozorenje ako je duža strana manja od 800 px;
- automatsko smanjenje duže strane preko 1920 px bez cropovanja.

| Stanje | Pravilo |
| --- | --- |
| Nacrt | Moderator može dodati, zamijeniti ili ukloniti fotografiju. |
| Na odobrenju | Fotografija je zaključana zajedno sa ostalim sadržajem. |
| Objavljen Događaj | Promjena naslovne fotografije ide kroz prijedlog izmjene. |

## 8. Slanje na odobrenje i dorada

Prije slanja Događaj mora imati Naslov, aktivnu Kategoriju i najmanje jedno Održavanje.

1. Izaberite „Pošalji na odobrenje“.
2. Događaj dobija status „Na odobrenju“.
3. Sadržaj se zaključava i ne može se uređivati dok Urednik ne donese odluku.

Na prvom approval toku Moderator nema mogućnost direktnog povlačenja Događaja.

### 8.1. Ako Urednik vrati Događaj

Događaj ponovo ima status „Nacrt“, uz prikaz „Razlog vraćanja na doradu“.

1. Otvorite vraćeni Nacrt.
2. Pročitajte razlog koji je unio Urednik.
3. Ispravite sadržaj i, po potrebi, dodajte ili izmijenite Održavanja i naslovnu fotografiju.
4. Izaberite „Sačuvaj izmjene“.
5. Ponovo izaberite „Pošalji na odobrenje“.

## 9. Objavljeni Događaj i prijedlog izmjene

Moderator ne uređuje direktno sadržaj objavljenog Događaja. Za sadržajne promjene koristi „Prijedlog izmjene“.

1. Otvorite Objavljen Događaj.
2. Izaberite „Pokreni prijedlog izmjene“. Ako već postoji aktivni prijedlog, izaberite „Otvori prijedlog“.
3. Izmijenite potrebne podatke: Naslov, Opis, Kategoriju, Oznake, naslovnu fotografiju i dostupne podatke Održavanja.
4. Izaberite „Sačuvaj izmjene“.
5. Kada je prijedlog spreman, izaberite „Pošalji na pregled“.

Važeći javni sadržaj i postojeća naslovna fotografija ostaju nepromijenjeni dok Urednik ne odobri prijedlog.

„Povuci prijedlog“ je dostupno samo dok je prijedlog „Na pregledu“ i Urednik još nije izabrao „Pokreni pregled“. Nakon početka uredničkog pregleda prijedlog se više ne može povući.

Ako Urednik vrati prijedlog na doradu, prijedlog ponovo postaje „Nacrt prijedloga“. Pročitajte razlog, doradite ga i ponovo pošaljite na pregled.

## 10. Otkazivanje i arhiviranje

Moderator može koristiti „Otkaži događaj“ na Objavljenom Događaju svog aktivnog Organizatora.

- razlog otkazivanja je opcion;
- Planirana i Odgođena Održavanja se otkazuju zajedno sa Događajem;
- Otkazan Događaj je terminalan i ne može se ponovo objaviti;
- ako se događaj ponovo organizuje, potrebno je kreirati novi Događaj.

Nema ručnog dugmeta „Arhiviraj“. Sistem automatski arhivira Objavljen ili Otkazan Događaj kada više nema otvorenih Održavanja.

Moderator nema mogućnost trajnog brisanja Događaja.

## 11. Manifestacije

Dva ulaza vode na istu formu:

1. Kalendar → današnji ili budući dan → „Kreiraj manifestaciju“. Izabrani datum puni i „Početak perioda“ i „Završetak perioda“. Oba polja ostaju izmjenjiva.
2. Moderiranje → Manifestacije organizatora → „+ Nova manifestacija“.

1. Unesite obavezni „Naziv“ i ostale podatke.
2. Po želji dodajte naslovnu fotografiju direktno u formi.
3. Izaberite „Sačuvaj nacrt“.
4. Povežite najmanje jedan Događaj.
5. Izaberite „Pošalji na odobrenje“.

| Polje | Pravilo |
| --- | --- |
| Naziv | Obavezan već pri čuvanju. |
| Opis | Opciono. |
| Organizator | Zaključan na aktivni Organizator. |
| Naslovna fotografija | Opciono; isti inline upload tok. |
| Web stranica / Više informacija | Opciono URL polje. |
| Početak perioda i Završetak perioda | Oba prazna ostavljaju automatski period iz povezanih događaja. Oba popunjena, uključujući isti datum, čine ručni period. Jedan popunjen datum nije dozvoljen. Sistem ne pomjera ručne datume. |

Za slanje na odobrenje potreban je najmanje jedan povezani Događaj. Za objavu je potreban najmanje jedan povezani Objavljen Događaj. Period i povezana održavanja moraju biti usklađeni prije slanja i odobrenja. Nacrt smije da se sačuva i dok usklađenost još nije postignuta.

Moderator ne objavljuje Manifestaciju direktno. Ako je Urednik vrati, ona dobija status „Vraćena na doradu“ i čuva razlog vraćanja.

Na objavljenoj Manifestaciji Moderator nema isti prijedlog izmjene kao kod Događaja i nema direktno uređivanje. Dostupne su samo radnje koje finalni UI dozvoljava, uključujući povezivanje Događaja i „Otkaži“ kada je dostupno. Ručno arhiviranje i trajno brisanje nijesu dostupni. Kasnija izmjena ne smije ostaviti objavljeni sadržaj neusklađenim sa periodom.

## 12. Kategorije, Oznake i Lokacije

Moderator ne upravlja ovim katalozima. Na Događaju i Održavanju bira samo aktivne vrijednosti koje je pripremio Urednik.

- Kategorija — bira se jedna aktivna; obavezna je za slanje Događaja.
- Oznake — 0 ili više aktivnih Oznaka; nema slobodnog unosa.
- Lokacija — na Održavanju se bira kataloška lokacija ili se unosi ručni naziv, ali ne oboje.

## 13. Statusi i značenje

| Status | Značenje za Moderatora |
| --- | --- |
| Nacrt | Sadržaj se može uređivati i pripremati za slanje. |
| Na odobrenju | Čeka Urednika; sadržaj je zaključan. |
| Objavljen | Javno vidljiv; sadržajne izmjene idu kroz prijedlog izmjene. |
| Otkazan | Terminalan istorijski zapis. |
| Arhiviran | Sistemski arhiviran istorijski zapis. |
| Vraćena na doradu | Status Manifestacije koju je Urednik vratio Moderatoru. |

Za Događaj vraćen na doradu status je ponovo „Nacrt“, uz prikazan razlog.

## 14. Najčešće situacije i ograničenja

- Prije rada provjerite koji je Organizator aktivan.
- Ako imate samo jednog Organizatora, sistem ga bira automatski.
- Događaj se može sačuvati kao nacrt bez održavanja. Ako su održavanja dodata u tabelu, „Sačuvaj nacrt“ ih čuva zajedno sa događajem.
- Za slanje su obavezni Naslov, aktivna Kategorija i najmanje jedno Održavanje.
- Na odobrenju sadržaj je zaključan.
- Naslovna fotografija može imati najviše 2 MB i mora biti JPEG/JPG, PNG ili WebP.
- Održavanje se fizički uklanja samo prije prvog slanja na odobrenje.
- Prijedlog izmjene može se povući samo prije nego što Urednik pokrene pregled.
- Otkazan Događaj ne može se vratiti u Objavljen.
- Prošli kalendarski datum služi samo za pregled.
- Generator na izmjeni nacrta odmah upisuje seriju. Pregled serije prije čuvanja nije dostupan.

## 15. Brzi radni scenariji

| Cilj | Najkraći put |
| --- | --- |
| Novi Događaj iz kalendara | Kalendar kulture → današnji ili budući dan → Kreiraj događaj → Dodaj termin → Sačuvaj nacrt |
| Novi Događaj iz huba | Moderiranje → Događaji organizatora → + Novi događaj → Sačuvaj nacrt |
| Nacrt bez održavanja | Forma novog događaja → Sačuvaj nacrt, bez dodatih održavanja |
| Dorada vraćenog Događaja | Kontrolna tabla/Nacrti → otvoriti Nacrt → pročitati razlog → Sačuvaj izmjene → Pošalji na odobrenje |
| Prijedlog izmjene | Objavljen Događaj → Pokreni prijedlog izmjene → Sačuvaj izmjene → Pošalji na pregled |
| Povuci prijedlog | Otvori prijedlog → Povuci prijedlog, samo prije nego što Urednik pokrene pregled |
| Promijeni Organizatora | Moderiranje → Promijeni organizatora → izaberite Organizatora → Primijeni/Nastavi |
| Nova Manifestacija iz kalendara | Kalendar kulture → današnji ili budući dan → Kreiraj manifestaciju → provjeriti oba datuma perioda → Sačuvaj nacrt → povežite Događaj → Pošalji na odobrenje |
| Promijeni naslovnu fotografiju u nacrtu | Uredi → Zamijeni/Izaberi fotografiju → Sačuvaj izmjene |
