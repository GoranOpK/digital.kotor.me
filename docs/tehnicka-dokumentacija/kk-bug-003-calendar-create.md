# KK-BUG-003, KK-BUG-005 i CR-006

> **Važeći status (30.12.2026): CR-006 je Closed.** KK-BUG-003 i KK-BUG-005 isporučeni su u istom paketu kroz PR #112 na `f3545420`, koji je vlasnik produkcijski prihvatio. KK-BUG-001: Funkcionalni javni pristup uploadovanoj fotografiji na produkciji potvrdio je vlasnik 30.12.2026. Tehnički tip i odredište simboličkog linka nijesu potvrđeni, jer Tinker provjera nije dala upotrebljiv rezultat. Izostanak rezultata ne znači da je link neispravan. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Istorijski status prije prihvatanja:** lokalno implementirano i lokalno validirano, lokalno commitovano kao `37968373a75d3f117d55ab97a70892a3e6cb6491`, nije na `main`, nije produkcioni deploy i nije formalno zatvoren zahtjev.

Normativni opis je KK-BM-001 v1.1.0 i KK-FS-001 v1.1.0 (BR-371–BR-377). Tehnička realizacija je u KK-TS-003 v0.1.14 §15, KK-TS-004 v0.1.10 §15, KK-TS-009 v1.0.25 §4.3 i KK-TS-010 v1.0.16. CR-007 nije dio ovog dokumenta kao dostupna funkcija.

Oznake ostaju odvojene. KK-BUG-003 je kalendarski dijalog. KK-BUG-005 je prenos izabranog datuma. CR-006 je objedinjena moderatorska forma događaja i održavanja. Grana `feature/kk-bug-003-calendar-create` polazi od lokalnog CR-005 commita `658bfc5da32d48251e2a1ff751bc1b01c77a9e8d`. `main` nije mijenjan.

## KK-BUG-003

Moderator i Urednik na svakom danu prikazanog mjeseca otvaraju isti dijalog. Koristi se jedan prikaz i postojeći `ModeratorCalendarDayPreview`. Ako korisnik ima ulogu `kk_admin` i moderatorsko ovlašćenje, važi urednički dijalog.

Dijalog prikazuje objavljene događaje sa aktivnim održavanjem na taj datum, bez obzira na organizatora: naziv, vrijeme, lokacija i link ka javnom detalju. Otkazano i odgođeno održavanje, nacrt i događaj na odobrenju ne ulaze.

Objavljene manifestacije ulaze kada efektivni javni period iz CR-005 obuhvata datum, uključivo. Ručni par ima prednost kada su oba datuma upisana. Inače se koristi izvedeni period. Nepotpun par ne pravi ručni period. Prikazuju se naziv, period i link ka javnom programu.

Prazan datum to saopštava. Izabrani datum stoji samo u naslovu dijaloga. „Kreiraj događaj“ i „Kreiraj manifestaciju“ postoje samo za današnji i budući datum. Prošli datum je samo pregled. Linkovi ne vode na izmjenu.

Na naslovnom kalendaru broj na datumu predstavlja isključivo broj javno vidljivih događaja koji imaju aktivno održavanje tog dana. Događaj koji pripada manifestaciji računa se ravnopravno sa samostalnim događajem i ne uračunava se dvaput. Manifestacija se ne uračunava u taj broj. Izgled kalendara ostaje originalni prikaz iz osnove `37968373`. Klik Moderatora i Urednika i dalje otvara postojeći dijalog sa odvojenim pregledom događaja i manifestacija. Izabrani datum stoji samo u naslovu dijaloga.

Moderatorske akcije vode na moderatorske forme. Uredničke akcije vode na postojeće uredničke forme. Ovlašćenja se ne proširuju. Izbor organizatora ostaje kakav jeste: moderator bira aktivni kontekst, urednik na događaju unosi ručni naziv, a na manifestaciji koristi postojeći izbor organizatora.

Gost se i dalje preusmjerava na prijavu. Običan korisnik zadržava dosadašnji klik.

## KK-BUG-005

Izabrani datum prolazi kroz `CalendarCreateDatum`. Prošli ili neispravan parametar se ne prenosi u polja. Datum ostaje izmjenjiv.

Kod moderatora izabrani datum se nudi pri dodavanju održavanja novog događaja i kao početni datum generatora. Isti datum puni oba polja perioda manifestacije. Održavanje se ne kreira automatski. Ako organizator nije izabran, postojeći izbor konteksta vraća samo na `event-create` ili `manifestation-create`, uz ponovo provjeren datum. Proizvoljna adresa nije povratna ruta.

Kod urednika datum događaja ide kao skriveno polje kroz postojeću formu „Novi događaj“, pa poslije čuvanja u postojeće polje „Dodaj termin“, dok događaj nema održavanje. Neuspješna validacija događaja čuva predloženi datum. Neuspješna validacija održavanja čuva datum koji je urednik unio. Održavanje se ne kreira automatski i urednička forma se ne objedinjuje.

Kod uredničke manifestacije isti datum puni oba polja perioda. Oba se mogu izmijeniti ili obrisati. Važe pravila CR-005: oba prazna ostaju automatski period, oba popunjena čine ručni period, a jedan popunjen datum nije dozvoljen.

Direktan poziv `/kalendar-kulture/dan/{date}` za urednika i dalje vodi na formu novog događaja i u adresi zadržava datum. Gost i običan korisnik i dalje dobijaju stranicu dana.

## CR-006

Moderatorska forma za novi događaj sadrži osnovne podatke i sekciju „Vrijeme održavanja (N)“. Dok nema termina, tabela se ne prikazuje, a centrirana poruka glasi „Nijesu uneseni termini održavanja“. „Dodaj termin“ i „Dodaj više termina“ stoje jedno pored drugog, jednakih dimenzija. Pojedinačno dodavanje i izmjena otvaraju modal. „Dodaj više termina“ otvara generator. Dodati termini stoje u privremenoj tabeli.

CR-006 je ostavio „Sačuvaj nacrt“ kao jedino dugme čuvanja. CR-016 lokalno dodaje „Pošalji na odobrenje“ pored „Otkaži“ i „Sačuvaj nacrt“. Vlasnik je potvrdio praktičnu validaciju 2/2 PASS. CR-016 je lokalno commitovan. Prazna lista čuva nacrt bez održavanja. Dodata održavanja prolaze kroz postojeći `OccurrenceWriter::normalizeAndValidate` i čuvaju se zajedno sa događajem. Neuspješna validacija vraća unesene podatke i dodata održavanja.

Događaj i održavanja nastaju u jednoj transakciji. Fotografija se i dalje skida prije transakcije. Ako upis održavanja padne, transakcija se poništava, a postojeći `discardIngested` uklanja nerefencirani red i fizički fajl. Autorizacija, status nacrta i kapija slanja ostaju isti. Urednička forma nije objedinjena. Nema nove migracije i nema izmjene pravila CR-005.

Moderatorska stranica za izmjenu nacrta prikazuje postojeća održavanja u kompaktnoj tabeli, sa brojem u naslovu. Izmjena i dodavanje otvaraju centrirani modal sa postojećim poljima. Uklanjanje i dalje traži potvrdu. Generator dnevnog, sedmičnog i mjesečnog ponavljanja ostaje u zasebnom modalu, sa istim validacijama i ograničenjem od 100. Kartice podataka i održavanja imaju istu širinu. Interna oznaka N-TR-04 nije u moderatorskom prikazu. Urednička izmjena nacrta koristi isti kompaktni raspored, modalno dodavanje i izmjenu, i objedinjenu lokaciju sa opcijom „Druga lokacija“. Urednička ovlašćenja, statusi i posebne akcije ostaju.

## Praktična poslovna validacija

Rezultat: 20/20 PASS u praktično provjerenom obuhvatu.

1. Slobodan budući datum kod Moderatora — PASS.
2. Datum sa događajem i manifestacijom — PASS.
3. Manifestacija na dan bez održavanja — PASS.
4. Prošli datum kod Moderatora — PASS.
5. Prenos datuma u moderatorsku formu — PASS.
6. Kreiranje dva održavanja i naknadna izmjena — PASS.
7. Dodavanje održavanja kroz modal — PASS.
8. Uklanjanje održavanja — PASS.
9. Generisanje sedmičnih održavanja — PASS.
10. Prenos datuma u moderatorsku manifestaciju — PASS.
11. Čuvanje moderatorske manifestacije — PASS.
12. Čuvanje nacrta bez održavanja — PASS nakon ponovljene provjere.
13. Odustajanje od čuvanja bez održavanja — PASS.
14. Zajednički kalendarski modal kod Urednika — PASS.
15. Prenos datuma u prvo uredničko održavanje — PASS.
16. Izmjena predloženog datuma kod Urednika — PASS.
17. Prenos datuma u uredničku manifestaciju — PASS.
18. Čuvanje manifestacije sa izmijenjenim periodom — PASS.
19. Prošli datum kod Urednika — PASS.
20. Završna regresiona provjera Moderatora — PASS.

Praktično su prihvaćeni i centrirani kalendarski modal, tabelarni prikaz održavanja, modalne forme za dodavanje, izmjenu i generisanje, najveća širina moderatorske stranice od 960 px i gramatička poruka „Da li želite da nastavite?“. Korekcija navigacije je praktično prihvaćena za prikaz Moderatora i Urednika.

Upozorenje pri čuvanju nacrta bez održavanja zavisi od uključenog JavaScripta. Navigacija običnog registrovanog korisnika ima automatizovane testove i nije praktično provjerena u pregledaču. Prikaz javnog kalendara za gosta nije potvrđen.

## Završna tehnička kontrola

Puna kolekcija na izolovanoj bazi `opstinakotor_digital_testing`: 4150 PASS, 54 BASELINE FAIL, 23 skipped, 48932 assertions. Identitet svih 54 neuspjelih testova poklapa se sa skupom potvrđenim na commitu `3a9793e62b742152cac0816a3f65a5146947aa4d`. Nijedan ne pripada Kalendaru kulture. Novih regresija nema. MySQL konkurentni testovi CR-005: 4/4 PASS. `npm run build` je prošao. `git diff --check` je čist. Produkcija nije dirana.

CR-005 ostaje kompatibilan: ručni i automatski period, zabrana jednog datuma i odbijanje generatora van objavljenog ručnog perioda nijesu mijenjani.

## Van obuhvata

Nijesu zatvoreni niti implementirani: KK-BUG-001, pristup javnom kalendaru bez prijavljivanja, KK-BUG-004, indikator zahtjeva za odobravanje, prikaz aktuelnih i najavljenih manifestacija na naslovnoj strani.

CR-007 je lokalno implementiran i lokalno commitovan kao `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb`. Ovaj dokument ostaje opis CR-005/CR-006 skupa. Detalj generatora: `cr-007-occurrence-generator.md`. CR-008 nije implementiran. CR-009 je lokalno implementiran, lokalno commitovan i ne mijenja ovlašćenja Moderatora. CR-010 je lokalno implementiran i lokalno commitovan kao `7fd0c1a870b164717a339f356d938851d9c80503`. CR-007 ostaje In Progress.
