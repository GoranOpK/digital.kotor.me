# Kalendar kulture — testna evidencija i checklista

**Poslednje ažuriranje:** 2026-12-31

## 0v. CR-021 — automatsko arhiviranje manifestacija, produkcijski prihvaćeno 31.12.2026

Vlasnik je 31.12.2026 produkcijski prihvatio CR-021 (PR #116, `0e8c4522a91b46fe78309c0325596e327b2bda67`). Status Closed. Detalji: [cr-021-automatic-manifestation-archive.md](cr-021-automatic-manifestation-archive.md).

| Provjera | Rezultat |
| --- | --- |
| Produkcija | PR #116, commit `0e8c4522a91b46fe78309c0325596e327b2bda67`. Deploy uspješan. |
| KK testovi | 1518/1518 PASS |
| Konkurentni MySQL testovi | 60/60 PASS |
| Produkcijska tabela manifestacija prije deploya | 0 zapisa |
| Produkcijska potvrda vlasnika | Naslovna strana, javni spisak manifestacija i urednički pregled rade. |
| Detaljni scenariji arhiviranja | Provjereni lokalno, bez kreiranja testnih podataka na produkciji. |

## 0u. CR-021 — automatsko arhiviranje manifestacija, lokalno 31.12.2026

Lokalno implementiran na `feature/cr-021-automatic-manifestation-archive`. Testovi izvršeni nad `opstinakotor_digital_testing`, uz prethodnu potvrdu konekcije. Vlasnik je prihvatio lokalnu validaciju i odobrio commit. Nije produkcija. Detalji: [cr-021-automatic-manifestation-archive.md](cr-021-automatic-manifestation-archive.md).

| Provjera | Rezultat |
| --- | --- |
| Namjenski integracioni i javni testovi | 13/13 PASS |
| Konkurentni MySQL test | 1/1 PASS |
| Namjenski ukupno | 14/14 PASS, 94 asercije |
| Povezana regresija | 158/158 PASS, 1602 asercije |
| Kompletna KK kolekcija nad konačnom verzijom | 1518/1518 PASS, 10055 asercija |
| Konkurentni MySQL testovi | 60/60 PASS, 588 asercija |
| Praktična validacija vlasnika | Nije izvršena i nije PASS. |
| Lokalne praktične provjere | Javni prikaz, uredničko izdvajanje i READ-ONLY pregled: PASS na izolovanoj test bazi. |
| READ-ONLY pregled | Komanda `cultural-calendar:preview-manifestation-archive` pripremljena. Produkcijski zapisi nijesu pregledani. |

## 0t. KK-SEC-002 — korekcija autorizacije veza, produkcijski prihvaćena 30.12.2026

Vlasnik je 30.12.2026 formalno prihvatio KK-SEC-002 na produkciji (PR #114, `6dcfa3261f425d91f5606f7e424a486082bf818c`). Automatski testovi izvršeni su lokalno nad `opstinakotor_digital_testing`. Detalji: [kk-sec-002-manifestation-link-authorization.md](kk-sec-002-manifestation-link-authorization.md).

| Provjera | Rezultat |
| --- | --- |
| Produkcija | PR #114, commit `6dcfa3261f425d91f5606f7e424a486082bf818c`. Osnovni rad produkcije potvrđen. |
| Prije korekcije | 25 negativnih testova reprodukovalo je propuste. |
| Autorizacioni testovi | 39/39 PASS, 530 asercija. |
| Zaštita perioda | 19/19 PASS, 426 asercija. |
| Konkurentni MySQL testovi | 25/25 PASS, 192 asercije. Postojeći konkurentni testovi perioda i generatora prolaze u KK kolekciji. |
| Planirana regresija | 232/232 PASS, 1920 asercija, prije dopune o zaštiti perioda. |
| Lokalna KK kolekcija | 1504/1504 PASS, 9961 asercija, poslije završnog preciziranja. Nema regresija. |
| Postojeći testovi | Prilagođena tri testa u `CulturalModeratorManifestationUiTest`. |
| Lokalna praktična provjera | Moderatorski i urednički tok, uključujući zaštitu perioda, u pregledaču nad testnom bazom: PASS. Izvršeno tokom implementacije; vlasnik je prihvatio rezultate 30.12.2026. Detaljne autorizacione praktične provjere nijesu ponovljene na produkciji. |
| Otvoreno | Zaseban nalaz o autorizaciji izmjene sadržaja i otkazivanja manifestacije ostaje otvoren. |

## 0s. Završno produkcijsko prihvatanje 30.12.2026

| Provjera | Rezultat |
| --- | --- |
| Prihvatanje CR-005–CR-020 | Vlasnik je izričito prihvatio paket. Status: Closed. |
| Integracija i deploy | PR #111 (KK-SEC-001) i PR #112 (CR-005–CR-020). HEAD `f35454202174b11b62865590f328eac655b206b9`. Deploy izvršen. |
| Migracije | Svih sedam novih migracija izvršeno u batchu 116. |
| KK testovi | 1421/1421 PASS, 8813 asercija. Rezultat od 29.12.2026; testovi nijesu ponavljani. |
| Regresija | Nema novih regresija u odnosu na prethodno validirani baseline. |
| KK-PROD-TEST-DATA | Izvršeno i kontrolno validirano 30.12.2026: uklonjena 92 testna reda (13 legacy događaja, 17 događaja, 35 održavanja, 2 manifestacije, 2 medijska zapisa, 9 veza oznaka, 14 testnih newsletter zapisa) i dvije fizičke testne fotografije. Završna kontrola: 106 tabela, 92 korisnika, 4 konkursa, 35 prijava. Svih osam prethodno pauziranih zakazanih zadataka ponovo je aktivno. |
| Incident čišćenja | Nakon prvog pokušaja čišćenja vlasnik je prijavio nestanak svih podataka iz produkcione baze. Pregledani SQL fajl sadržao je aktivni poziv režima `TRAJNO_OBRISI`, iako je zaglavlje opisivalo podrazumijevani režim provjere sa `ROLLBACK`-om. Direktna naredba za brisanje kompletne baze, korisnika ili prijava na konkurse nije pronađena. Tačan uzrok nije utvrđen. Naknadna provjera: `general_log = OFF`, `log_bin = OFF`. |
| Oporavak poslije incidenta | Baza vraćena importom postojećeg backupa. Potvrđeno: 106 tabela, 92 korisnika, 4 konkursa, 35 prijava, 17 aktuelnih događaja, 35 održavanja, 2 manifestacije. Provjereno 14 referencijalnih veza, bez utvrđenih nepravilnosti u provjerenom obuhvatu. Vlasnik je praktično potvrdio funkcionalnost konkursa i Kalendara kulture. |
| Ponovljeno čišćenje | Pojedinačne ciljane `DELETE` naredbe, uz međukontrole broja redova i provjere zavisnosti. Završna kontrola: nepromijenjeni kontrolni brojevi zaštićenih podataka i uklonjena sva 92 odobrena testna reda. |
| KK-PROD-ARCHIVE | Vlasnik je 30.12.2026 potvrdio uspješnu produkcijsku provjeru automatskog arhiviranja. |
| GD | Vlasnik je potvrdio da GD na produkciji podržava JPEG, PNG i WebP. |
| KK-BUG-001, javni pristup | Funkcionalni javni pristup uploadovanoj fotografiji potvrdio je vlasnik. |
| KK-BUG-001, tehnički tip i odredište simboličkog linka | Nijesu potvrđeni, jer Tinker provjera nije dala upotrebljiv rezultat. Izostanak rezultata ne znači da je link neispravan. |

Prihvatanje ne pretvara neizvršene praktične provjere u PASS. Odjeljci od 0r naniže čuvaju istorijsko stanje i stvarne rezultate iz vremena provjere. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

## 0r. Produkcijska sanacija testnih podataka i provjera arhiviranja (istorijski plan od 29.12.2026; završeno u §0s)

Vlasnik je 29.12.2026 potvrdio da na produkciji nema stvarnih događaja. KK-PROD-TEST-DATA: jednokratna kontrolisana sanacija. Prije uklanjanja obavezni su READ-ONLY inventar, provjera zavisnosti, backup i posebno odobrenje vlasnika. Manifestacije uklanjati samo uz posebnu potvrdu. Sačuvati korisnike, organizatore, ovlašćenja, kataloge i ostale module. KK-PROD-ARCHIVE: završna produkcijska provjera automatskog arhiviranja završenih događaja. Nijedan od ova dva koraka nije izvršen. Detalj: `deployment-and-cron.md`.

## 0q. Lokalna integracija KK lanca na origin/main (istorijski zapis prije spajanja)

Grana `integrate/kk-cr-005-020`. Osnova `origin/main` `c1708509728bdf2d041741912fb1dc6f0c11c4c3`. KK lanac do `12a44fd768b7f481d39c7fe83ec170b72fb0d0db`. Merge `c754a803301dd95b68e269995f64e447d1cee040`. Sačuvane su novije izmjene drugih modula i KK-SEC-001. Jedini konflikt bio je istorijski test nalog u ovoj checklisti; zadržan je KK-SEC-001 tekst bez kredencijala.

Vite build PASS. KK kolekcija nad `opstinakotor_digital_testing`, uz procesno učitan GD: 1421/1421 PASS, 8813 asercija, 0 failed, 0 skipped. Namjenski KK-SEC-001 testovi u punoj regresiji: 21/21 PASS, 131 asercija.

Stablo `origin/main` identično je već validiranoj sigurnosnoj verziji, pa je korišćen postojeći baseline od 4223 testa: 4168 PASS, 31 failed, 8 errors, 16 skipped, 50021 asercija. Puna regresija integracije: 4530 testova, 4482 PASS, 24 failed, 8 errors, 16 skipped, 53198 asercija. Preostalih 32 neuspješna identiteta i uzroka poklapaju se sa baseline-om. Sedam baseline padova zbog nedostajućeg Vite manifesta nije ponovljeno jer je integracioni build izvršen. Nijedan neuspjeh nije test Kalendara kulture. Poslovna logika nije mijenjana. Nije pushovano. Nije spojeno na `main`. Nije produkcija.

## 0p. Lokalna ispravka vremenski zavisnih KK testova (lokalno commitovano)

Grana `fix/kk-baseline-time-dependent-tests`, osnova `8cb92f82ea2f4ae481e4659c6f72133eb3ee58a1`. Izolovana baza `opstinakotor_digital_testing`. Poslovna logika i CR-013 pravila nijesu mijenjani. Testovi nijesu uklonjeni, asercije nijesu oslabljene.

Lokalno ispravljeni fixture-i: `CulturalOccurrenceDomainTest`, `CulturalOccurrenceGeneratorTest`, tri testa `CulturalPatch064HomepagePostponedVisibilityTest`, dva activity testa, `CulturalEditorOccurrenceResumeTest` 15/15 PASS, 65 asercija, i `CulturalOccurrenceAutoFinishTest` 8/8 PASS. Kod scenarija isteka prvo se kreira važeće održavanje, zatim se simulira prolazak vremena, ili se vrijeme zamrzava prije fiksnih datuma.

Kompletna KK kolekcija 29.12.2026, prvi prolaz: 1413 PASS, 1 failed, 7 skipped, 8746 asercija. Preostali pad tada: zastarjela PHASE 6B asercija `CulturalPublicContentTypeSearchTest`. Vlasnik je odobrio usklađivanje sa CR-014. Test je preimenovan u `test_homepage_shows_eligible_manifestations_and_hides_ineligible` i potvrđuje prikaz podobne i neprikazivanje nepodobnih manifestacija. Ostale asercije fajla ostaju. Izolovano: 9/9 PASS, 102 asercije.

Sedam GD testova preskače se jer podrazumijevani PHP CLI nema učitan GD (`;extension=gd` u `php.ini`). `php_gd.dll` postoji. Procesno `php -d extension=gd` učitava JPEG/PNG/WebP bez trajne izmjene konfiguracije; `php artisan test` to ne nasljeđuje. Završni rezultat KK kolekcije nad `opstinakotor_digital_testing`, uz procesno učitan GD: 1421/1421 PASS, 8813 asercija, 0 failed, 0 skipped. 54 baseline testa van KK obuhvata nijesu dirana. Lokalno commitovano ovim odobrenim lokalnim commitom. Nije produkcija.

## 0o. CR-016 direktno slanje sa moderatorske forme kreiranja (lokalno)

Namjenski testovi: `Cr016ModeratorDirectSubmitHttpTest` 13/13 PASS, 114 asercija; `Cr016ModeratorDirectSubmitConcurrencyTest` 2/2 PASS, 28 asercija, isključivo nad `opstinakotor_digital_testing`. Povezana regresija moderatorskog nacrta, CR-006, CR-007, CR-008, CR-009, CR-011, CR-013, CR-015, korica, uredničkog nacrta i KK-AUTH-EDITOR-SUBMIT: 147/147 PASS, 1315 asercija. Nema migracije. Vlasnik je potvrdio praktičnu validaciju 2/2 PASS: „Sačuvaj nacrt“ zadržava postojeći tok; „Pošalji na odobrenje“ omogućava direktno slanje sa forme kreiranja. Lokalno commitovan. Nije produkcija. Detalj: `cr-016-moderator-direct-submit.md`.

## 0n. CR-015 javni pregled bez prijave (lokalno)

Namjenski testovi: `Cr015GuestPublicAccessTest` 7/7 PASS, 103 asercije, isključivo nad `opstinakotor_digital_testing`. Povezana regresija javnog portala, arhive, navigacije, CR-011, CR-012, CR-005 perioda, CR-014, dana, newsletter zaštite i naslovnih fotografija: 167/167 PASS, 1425 asercija. Nema migracije. Vlasnik je potvrdio praktičnu provjeru javnog pristupa bez prijave: PASS. Desktop i mobilni prikaz gosta preglednički potvrđeni. Prava običnog registrovanog korisnika potvrđena automatskim testovima, bez praktične prijave. KK-PROVJERA-GOST lokalno riješen kroz CR-015. Lokalno commitovan. Nije produkcija. Detalj: `cr-015-guest-public-access.md`.

## 0m. KK-COVER-IMAGE-PRESENTATION ujednačeni prikaz naslovnih fotografija (lokalno)

Povezani UI testovi: 53/53 PASS. `CulturalPublicFallbackImageTest` 11/11 PASS, 60 asercija, isključivo nad `opstinakotor_digital_testing`. Vlasnik je 2026-12-25 prihvatio ujednačeni prikaz: okvir detalja 440 × 330 px i odnos 4:3; proporcionalan mobilni prikaz; cijela fotografija bez deformacije i odsijecanja; očuvane dimenzije postojećih kartica. Pregledački su na desktopu i mobilnom prikazu provjerene horizontalne uploadovane fotografije događaja `Utakmica` i manifestacije `Test manifestacija Urednik`, te kvadratna uploadovana fotografija manifestacije `Test manifestacija 02`. Vertikalna uploadovana fotografija nije bila dostupna. Aplikacioni podaci nijesu mijenjani. Nije KK-BUG-001. Produkcijska provjera KK-BUG-001 ostaje otvorena. Lokalno commitovan. Nije produkcija. Detalj: `kk-cover-image-presentation.md`.

## 0l. KK-AUTH-MF-SUBMIT zabrana uredničkog slanja manifestacije (lokalno)

Namjenski testovi: `KkAuthMfSubmitAuthorizationTest` 8/8 PASS, 108 asercija, isključivo nad `opstinakotor_digital_testing`. Povezana regresija lifecycle-a, uredničkog i moderatorskog UI-ja, CR-005 perioda, cover lifecycle-a, domena, javnog portala, Evidencije, CR-011, CR-014 i KK-AUTH-EDITOR-SUBMIT: 129/129 PASS, 1008 asercija. Nema migracije. Lokalno commitovan. Vlasnik je 2026-12-25 praktično potvrdio urednički prikaz i uspješnu direktnu objavu platformske Manifestacije. Moderatorsko slanje i serverska autorizacija evidentirani su kao automatski provjereni. Nije produkcija. Detalj: `kk-auth-mf-submit.md`.

## 0k. CR-014 naslovni prikaz manifestacija (lokalno)

Namjenski testovi: `Cr014HomepageManifestationsTest` 6/6 PASS, 73 asercije, isključivo nad `opstinakotor_digital_testing`. Prethodna povezana regresija 47/47 PASS: CR-005 period 24/24, javni portal manifestacija 14/14, `CalendarHomepageDayMarksTest` 2/2 i `CulturalPublicIndexDataSwitchTest` 7/7. Vlasnik je prihvatio kompaktan horizontalni prikaz. Praktična provjera uploadovane naslovne fotografije manifestacije: PASS. Kompletno skrivanje prazne sekcije potvrđeno automatskim testom. KK-BUG-001 lokalno validiran za događaje i manifestacije. Nema migracije. Lokalno commitovan. Nije produkcija. Detalj: `cr-014-homepage-manifestations.md`.

## 0j. CR-013 zabrana održavanja u prošlosti (lokalno)

Namjenski testovi: `Cr013OccurrenceExpiryGuardTest` i `Cr013OccurrenceExpiryConcurrencyTest` 12/12 PASS, 151 asercija, isključivo nad `opstinakotor_digital_testing`. Povezana regresija CR-012, CR-009, CR-007, CR-010, CR-006, CR-005 perioda, predloga izmjena, nacrta, domena događaja i lifecycle komande: 203/203 PASS, 1471 asercija. Nema migracije. Puna kolekcija nije ponovo pokretana.

Vlasnik je 2026-12-25 potvrdio praktičnu poslovnu validaciju **3/3 PASS**:
- Moderator: prošli datum i današnji istekli termin sa vremenom završetka nijesu dozvoljeni; termin bez vremena završetka ostaje dozvoljen do kraja dana;
- Moderator: generator sa isteklim terminom odbija cijelu operaciju;
- Urednik: istekli termin je odbijen, a direktna objava sa budućim održavanjem uspijeva.

Preostali scenariji su automatski, a ne praktično provjereni. Puna kolekcija nije ponovo pokretana. Status In Progress. Nije produkcija. Nije formalno zatvoren. Detalj: `cr-013-occurrence-expiry-guard.md`.

## 0i. CR-012 odbijanje događaja kojima je isteklo vrijeme održavanja (lokalno)

Namjenski testovi: `Cr012RejectExpiredPendingEventTest` i `Cr012RejectExpiredPendingEventConcurrencyTest` 19/19 PASS, 163 asercije, isključivo nad `opstinakotor_digital_testing`. Povezana regresija lifecycle, arhive, CR-011, kontrolne table, CR-008, javnog prikaza i CR-005 konzistentnosti: 124/124 PASS, 585 asercija. Aditivna migracija izvršena nad testnom bazom i, uz odobrenje vlasnika, nad lokalnom aplikacionom bazom. Poslije terminološke korekcije ponovljeni su samo CR-012 testovi: 19/19 PASS, 166 asercija.

Vlasnik je 2026-12-25 potvrdio praktičnu poslovnu validaciju **5/5 PASS**:
- događaj sa budućim održavanjima ne može biti odbijen;
- istekli događaj prikazuje upozorenje, razlog i jednu akciju odbijanja;
- odbijanje uspijeva; status i razlog su sačuvani, sadržaj zaključan;
- CR-011 indikator nestaje nakon rješavanja posljednjeg predmeta;
- Moderator vidi odbijeni događaj i razlog, bez akcija izmjene.

Puna kolekcija nije ponovo pokretana. Status In Progress. Nije produkcija. Nije formalno zatvoren. Detalj: `cr-012-reject-expired-events.md`.

## 0h. CR-011 indikator predmeta za Urednika (lokalno)

Namjenski testovi: `Cr011EditorPendingInboxTest` 10/10 PASS, 89 asercija nakon navigacione korekcije, isključivo nad `opstinakotor_digital_testing`. Povezana regresija Kontrolne table, navigacije i CR-008: 47/47 PASS, 472 asercije. Preglednička provjera širina 1920, 1440, 1280, 1024, 768 i 390 px izvršena na lokalnoj aplikaciji. Desktop i mobilni prikaz preglednički potvrđeni, uključujući klik na cijeli red kategorije.

Vlasnik je 2026-12-25 potvrdio praktičnu poslovnu validaciju **4/4 PASS**:
- klik na cijeli red kategorije u padajućem meniju otvara odgovarajuću filtriranu listu;
- dva događaja na odobrenju i jedan predlog isticanja daju ukupan broj 3;
- odbijanjem predloga isticanja indikator se smanjuje sa 3 na 2;
- odobravanjem i objavljivanjem događaja indikator se smanjuje sa 2 na 1.

Praktična validacija vlasnika odvojena je od automatskih testova i pregledničkih provjera. Puna kolekcija nije ponovo pokretana. Status In Progress. Nije produkcija. Nije formalno zatvoren. Detalj: `cr-011-editor-pending-inbox.md`.

## 0g. Vizuelni standard modalnih prozora (obavezno)

Svi postojeći i budući modalni prozori Kalendara kulture kod Urednika i Moderatora moraju biti centrirani u vidljivom prostoru, sa lijevim naslovom, zatvaranjem gore desno ako postoji, zajedničkim razmacima i poljima, akcijama desno na dnu, unutrašnjim skrolovanjem i mobilnim prikazom. Provjera: desktop i mobilni preglednik. Standard ne mijenja sadržaj, poslovnu logiku, ovlašćenja ni validacije. Detalj: KK-TS-004 §18.

## 0. Lokalno validiran skup (izvršeno)

Obuhvat prethodnog skupa: CR-005, CR-006, KK-BUG-003, KK-BUG-005 i KK-UX-NAV.

## 0c. Naslovni kalendar Moderatora i Urednika (lokalno, praktična provjera nije izvršena)

Dijalog prikazuje izabrani datum samo u naslovu. Kalendar zadržava originalni izgled. Broj na datumu je broj javno vidljivih događaja sa održavanjem tog dana. Događaj povezan sa manifestacijom računa se jednom, ravnopravno sa samostalnim događajem. Manifestacija se ne uračunava u taj broj i ostaje u dijalogu datuma. Namjenski testovi: `CalendarHomepageDayMarksTest`, `KkBug003ModeratorCalendarDialogTest`. Praktična vizuelna provjera vlasnika **nije izvršena** i nije PASS.

## 0b. Moderatorska forma novog događaja (lokalno)

Forma kreiranja prikazuje „Vrijeme održavanja (N)“, „Nijesu uneseni termini održavanja“, „Dodaj termin“ i „Dodaj više termina“. Prazna lista ne prikazuje tabelu. Generator ima naslov „Raspored održavanja“. Pojedinačno dodavanje i izmjena idu kroz modal. Generator dodaje raspored u tabelu bez brisanja ranijih redova. Lokalno, od CR-016, na dnu stoje „Otkaži“, „Sačuvaj nacrt“ i „Pošalji na odobrenje“. Namjenski testovi: `Cr006ModeratorEventOccurrenceFormTest`, `Cr007OccurrenceGeneratorHttpTest`, `Cr007CalendarGeneratorStartDateTest`, `Cr016ModeratorDirectSubmitHttpTest`. Vlasnik je 2026-12-22 praktično potvrdio vizuelno uređenje moderatorske forme i poslovni tok kreiranja događaja sa slanjem na odobrenje. To nije kompletna praktična validacija CR-007.

## 0a. CR-007 tehnička validacija (izvršeno) i praktična validacija (djelimično izvršeno)

Lokalna grana `feature/kk-cr-007-occurrence-generator`, osnova `37968373`. Izolovana baza `opstinakotor_digital_testing`. Završna kontrola 2026-12-22.

Namjenski i povezani testovi 2026-12-22: 99/99 PASS, 826 asercija. Obuhvat: `Cr007OccurrenceGeneratorTest`, `Cr007OccurrenceGeneratorHttpTest`, `Cr007OccurrenceGeneratorConcurrencyTest`, `Cr007CalendarGeneratorStartDateTest`, `CalendarHomepageDayMarksTest`, `CulturalOccurrenceGeneratorTest`, `CulturalManifestationPeriodConcurrencyTest`, `Cr006ModeratorEventOccurrenceFormTest`, `Cr006ModeratorOccurrenceEditUiTest`, `CulturalEventEntryDraftUiTest`, `CulturalModeratorEventDraftTest`, `CulturalPatch063Phase4PublishedDirectEditTest`. CR-007 konkurencija 3/3 PASS. CR-005 konkurencija 4/4 PASS. `npm run build` PASS (vite 7.1.6; `app-vnnOog8V.css`, `app-BJN9wHLa.js`). `git diff --check` čist.

Puna kolekcija 2026-12-22: 4257 testova, 4180 PASS, 54 BASELINE FAIL (12 errors i 42 failures), 23 preskočena, 49340 asercija. Nijedan neuspjeli test nije iz Kalendara kulture. U odnosu na prethodnu evidenciju od 4248 testova dodato je 9 testova i nema novih regresija Kalendara kulture.

Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju CR-007. Već izvršeni poslovni scenariji se ne ponavljaju. Preostali funkcionalni scenariji pokriveni su automatskim testovima. Neizvršene praktične provjere nijesu evidentirane kao PASS.

Vlasnik je 2026-12-22 praktično potvrdio, u stvarnom obuhvatu:

1. Moderatorsko kreiranje događaja i slanje na odobrenje — PASS u tom obuhvatu.
2. Moderatorska izmjena događaja: dodavanje tri nova termina na postojeća tri — PASS u tom obuhvatu.
3. Očuvanje prethodnih održavanja — PASS.
4. Odustajanje od generisanja bez izmjene postojećih održavanja — PASS u tom obuhvatu.
5. Uredničko kreiranje događaja i uspješno čuvanje tri generisana termina — PASS u tom obuhvatu.
6. Vizuelno uređenje uredničkih i moderatorskih formi — PASS u tom obuhvatu.

## 0d. Naknadno usvojene vizuelne korekcije (praktično izvršeno)

Ove provjere nijesu kompletna praktična poslovna validacija CR-007.

1. Uredničko kreiranje: prikaz „Vrijeme održavanja“ usklađen sa Moderatorom.
2. Urednička izmjena nacrta: kompaktna tabela, modal izmjene i dodavanja, potvrda uklanjanja, generator, „Druga lokacija“, desktop i mobilni prikaz.
3. Objavljena urednička stranica sa organizatorom i bez organizatora: kontejner 960 px, desktop i mobilni prikaz.
4. Vizuelno uređenje uredničkih i moderatorskih formi, potvrđeno od vlasnika 2026-12-22.

## 0f. CR-010 tehnička validacija (izvršeno) i praktična validacija (djelimično izvršeno)

Lokalna grana `feature/kk-cr-010-postpone-modal`, osnova `26f1ca4`. Izolovana baza `opstinakotor_digital_testing`. Završna kontrola 2026-12-23.

Namjenski, autorizacioni, lifecycle i konkurentni testovi: 102/102 PASS, 623 asercije. Konkurentni MySQL testovi pokrivaju preklapajuće zahtjeve i identične zahtjeve iz dva taba u istoj sekundi. Puna kolekcija: 4283 testa, 4206 PASS, 54 BASELINE FAIL (12 errors i 42 failures), 23 preskočena, 49511 asercija. Nijedan neuspjeli test nije iz Kalendara kulture. `npm run build` PASS (vite 7.1.6; `app-CxWI5KZa.css`, `app-BJN9wHLa.js`). `git diff --check` čist.

Vlasnik je praktično potvrdio, u stvarnom obuhvatu:

1. Ispravan rad CR-010 kod Urednika — PASS u tom obuhvatu.
2. Ispravan rad CR-010 kod Moderatora — PASS u tom obuhvatu.
3. Usvojeni vizuelni prikaz sekcija odgađanja i otkazivanja Održavanja — PASS u tom obuhvatu.

Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju CR-010. Već izvršeni poslovni scenariji se ne ponavljaju. Preostali funkcionalni scenariji pokriveni su postojećim automatskim testovima. Zajednički vizuelni standard modalnih prozora iz §0g je usvojen i lokalno primijenjen. Vlasnička praktična potvrda svakog pojedinačnog modala nije izvršena i nije evidentirana kao PASS.

## 0h. CR-009 tehnička validacija (izvršeno) i praktična validacija (potvrđeno za nacrt i objavu)

Lokalna grana `feature/kk-cr-009-direct-publish`, osnova `7fd0c1a870b164717a339f356d938851d9c80503`. Izolovana baza `opstinakotor_digital_testing`. Prva tehnička validacija: namjenski HTTP testovi 11/11 PASS, 71 asercija. Konkurentni MySQL testovi: 2/2 PASS, 25 asercija. Fokusirani skup kompatibilnosti: 131/131 PASS, 935 asercija. Puna kolekcija: 4296 testova, 4219 PASS, 54 BASELINE FAIL, 23 preskočena. Nijedan neuspjeli test nije iz Kalendara kulture. `npm run build` PASS (vite 7.1.6; `app-CxWI5KZa.css`, `app-BJN9wHLa.js`). `git diff --check` čist.

Dijagnostikovani uzrok 2026-12-23: klik na „Objavi događaj“ slao je formu bez `editor_action`, jer je JS isključio dugmad prije slanja. Server je nedostajući parametar tretirao kao `draft`. HTTP testovi nijesu uhvatili grešku jer su slali `editor_action=publish` direktno. Korekcija kopira `event.submitter` u skriveno polje, skida `name` sa dugmadi i zahtijeva eksplicitno `draft` ili `publish`. Poslije korekcije: HTTP 15/15 PASS, 105 asercija; konkurencija 2/2 PASS, 25 asercija; povezani skup 129/129 PASS, 1011 asercija. Preglednička provjera potvrdila je `draft` i `publish` slanje, status Objavljen, neuspjelu objavu bez djelimičnog zapisa i ponovno slanje poslije greške: nacrt ID 17, objava ID 18, ponovno slanje ID 20. Detalj: `cr-009-direct-publish.md`.

Vlasnik je 2026-12-24 praktično potvrdio uspješan rad „Sačuvaj nacrt“ i „Objavi događaj“ poslije korekcije `editor_action`. To nije formalno zatvaranje CR-009 i nije produkciono prihvatanje. Testovi nijesu ponovo pokretani 2026-12-24.

## 0e. Preostale praktične provjere

Ne ponavljaju se potvrđeni scenariji iz §0a, §0b, §0d i raniji 20/20 skup CR-005/CR-006.

1. Urednik — izmjena događaja sa generatorom: funkcionalno pokriveno automatskim testovima. Praktična provjera nije izvršena i nije PASS.
2. Bioskopski raspored: 9, 10 i 21 održavanje: funkcionalno pokriveno automatskim testovima. Praktična provjera nije izvršena i nije PASS.
3. Pregled i korekcija rasporeda: funkcionalno pokriveno automatskim testovima. Praktična provjera nije izvršena i nije PASS.
4. Ponovno generisanje: funkcionalno pokriveno automatskim testovima. Praktična provjera nije izvršena i nije PASS.
5. Desktop i mobilni prikaz generatora u poslovnom toku Moderatora i Urednika: praktična provjera nije izvršena i nije PASS.
6. Vlasnička vizuelna provjera naslovnog kalendara iz §0c.
7. Prikaz javnog kalendara za gosta: pregledački potvrđen u CR-015 na desktopu i mobilnom prikazu. Vlasnička praktična provjera: PASS.
8. Pregledački prikaz navigacije za običnog registrovanog korisnika: praktična prijava nije izvršena. Prava su potvrđena automatskim testovima.

Praktična poslovna validacija: **20/20 PASS** u provjerenom obuhvatu.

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

Završna tehnička validacija, izolovana baza `opstinakotor_digital_testing`: **4227** testova, **4150 PASS**, **54 BASELINE FAIL**, **23** preskočena, **48932** asercije. Identitet 54 neuspjela testa poklapa se sa skupom na commitu `3a9793e`. Nijedan nije test Kalendara kulture. Novih regresija nema. MySQL konkurentni testovi CR-005: **4/4 PASS**. Frontend build je prošao (`npm run build`, vite 7.1.6, `public/build/assets/app-Dc4-KvJO.css` i `app-BJN9wHLa.js`). `git diff --check` je u toj kontroli bio čist.

KK-UX-NAV se u sljedivosti ne sabira u jedan PASS:

- praktično validiran prikaz navigacije: Moderator i Urednik;
- običan registrovani korisnik: prava potvrđena automatskim testovima u `CulturalCalendarNavigationButtonsTest`, `CulturalModeratorUxNavigationTest` i `Cr015GuestPublicAccessTest`, bez praktične prijave. Ta prijava nije PASS. Vlasnik je 29.12.2026 prihvatio KK-UX-NAV bez te dodatne praktične provjere;
- prikaz javnog kalendara za gosta: pregledački potvrđen u CR-015. Vlasnička praktična provjera: PASS.

Upozorenje pri čuvanju nacrta bez održavanja zavisi od JavaScripta. Produkcija nije dirana.

## 0.1 Istorijska checklista od 2026-07-08

Tekst ispod je ručna checklista iz jula 2026, prije kanonskog modela i prije ovog skupa. Nije kriterijum prihvatanja CR-005, CR-006, KK-BUG-003, KK-BUG-005 ni KK-UX-NAV. Stavka koja je govorila da klik urednika vodi na staro kreiranje više nije važeće pravilo.

**Okruženje:** `https://digital.kotor.me` (ili lokalno sa istim rutama).

**Tester:** _________________ · **Datum:** _________________ · **Okruženje:** produkcija / lokalno

---

## 1. Pristup — URL i nalozi

### Korisnički pregled (prijava + potvrđen email obavezni)

| Stranica | URL |
|----------|-----|
| Početna kalendara | `/kalendar-kulture` |
| Lista događaja | `/kalendar-kulture/pregled-dogadjaja` |
| Arhiva | `/kalendar-kulture/arhiva-dogadjaja` |
| Jedan dan | `/kalendar-kulture/dan/YYYY-MM-DD` |

**Ulaz za građanina:** prijava → početna (landing) → kategorija **Kalendar kulture**, ili direktan URL.

**Napomena:** na `/dashboard` trenutno **nema** linka na kalendar — samo landing. Prije objave provjeriti da li tim želi karticu na dashboardu (v. [project-operations.md](project-operations.md#objava-završene-cjeline)).

### Admin događaja (`kk_admin` ili `superadmin`)

| Stranica | URL |
|----------|-----|
| Lista događaja | `/kalendar-kulture/dogadjaji` |
| Novi događaj | `/kalendar-kulture/dogadjaji/create` |

**Navigacija za `kk_admin`:** Kalendar kulture · Događaji.

**Test nalog:** koristiti `kk_admin` nalog dodijeljen tom okruženju. Kredencijali nijesu u ovoj checklisti. Kalendarski administrator se ne kreira podrazumijevanom lozinkom iz seedera. Izričito pokretanje i konfiguracija opisani su u [kk-sec-001-admin-seeders.md](kk-sec-001-admin-seeders.md).

**Dva profila za test:** običan korisnik (`korisnik`) + `kk_admin` ili `superadmin` (dva browsera / incognito).

---

## 2. Checklista — admin (CRUD)

| # | Test | OK | Napomena |
|---|------|:--:|----------|
| A1 | Kreiranje događaja — naslov, opis, kategorija, lokacija, vrijeme | ☐ | |
| A2 | Status **`draft`** — ne vidi se običnom korisniku | ☐ | |
| A3 | Status **`published`** — vidi se u kalendaru i listama | ☐ | |
| A4 | Jednodnevni događaj (`datum_od` samo) | ☐ | |
| A5 | Višednevni događaj (`datum_od` + `datum_do`) | ☐ | |
| A6 | Upload slike — prikazuje se na kartici | ☐ | |
| A7 | Bez slike — default `img/kalendar-kulture-default-event.png` | ☐ | |
| A8 | Edit — zamjena slike | ☐ | |
| A9 | Edit — uklanjanje slike (`remove_image`) | ☐ | |
| A10 | **Istaknuto** — 3 aktivna `published` istaknuta OK | ☐ | |
| A11 | **Istaknuto** — 4. aktivno istaknuto vraća grešku (limit 3) | ☐ | |
| A12 | Brisanje događaja | ☐ | |
| A13 | Klik na dan u kalendaru kao `kk_admin` → create sa datumom | ☐ | |
| A14 | Validacija — datum max +1 godina od danas | ☐ | |
| A15 | Validacija — `datum_do` ≥ `datum_od` | ☐ | |
| A16 | Validacija — `Sa početkom u:` < `Do:` (kada je `Do:` popunjeno) | ☐ | |

---

## 3. Checklista — korisnički pregled

| # | Test | OK | Napomena |
|---|------|:--:|----------|
| K1 | Početna: brojači (danas / sedmica / mjesec) | ☐ | |
| K2 | Istaknuti događaji (max 3 na početnoj) | ☐ | |
| K3 | Nadolazeći događaji | ☐ | |
| K4 | Navigacija mjesecima (trenutni → +1 godina) | ☐ | |
| K5 | Dani sa događajem — klikabilni | ☐ | |
| K6 | Dani bez događaja — nisu klikabilni (običan korisnik) | ☐ | |
| K7 | Klik na dan sa događajem — lista ispod kalendara | ☐ | |
| K8 | **Pregled događaja** — samo budući `published` | ☐ | |
| K9 | **Arhiva** — prošli `published` događaji | ☐ | |
| K10 | Pregled po danu `/dan/{datum}` | ☐ | |
| K11 | `draft` / `archived` / `cancelled` — **ne** u javnom prikazu | ☐ | |
| K12 | Višednevni događaj — tačan broj na svim danima u mjesecu | ☐ | |
| K13 | Mobilni prikaz / uski ekran čitljiv | ☐ | |

---

## 4. Checklista — newsletter

| # | Test | OK | Napomena |
|---|------|:--:|----------|
| N1 | Prijavljeni verifikovani korisnik otvara `/newsletter` | ☐ | Kanonski settings UI |
| N2 | Aktivacija pretplate (Svi događaji / Odabrani organizatori) | ☐ | Bez welcome e-maila |
| N3 | Odjava iz UI uz potvrdu | ☐ | |
| N4 | Odjava iz linka u poruci (nevažeći token = generic, bez 500) | ☐ | |
| N5 | Ne pokretati ručno kanonske send komande na produkciji bez PO | ☐ | |

**Kanonske komande:** `cultural-calendar:send-newsletter` (6h), `cultural-calendar:send-newsletter-priority` (5 min). Legacy `cultural-calendar:send-weekly-newsletter` nije kanonski invoker (runtime slanje isključeno). V. [deployment-and-cron.md](deployment-and-cron.md).

---

## 5. Checklista — uloge i sigurnost

| # | Test | OK | Napomena |
|---|------|:--:|----------|
| S1 | Neprijavljen korisnik — redirect na login | ☐ | |
| S2 | Nepotvrđen email — nema pristupa modulu | ☐ | |
| S3 | Običan korisnik — **403** na `/kalendar-kulture/dogadjaji` | ☐ | |
| S4 | `kk_admin` — ne vidi konkurse / admin panel konkursa | ☐ | |
| S5 | `kk_admin` — `/dashboard` preusmjerava na kalendar | ☐ | |
| S6 | `superadmin` — može admin događaja | ☐ | |

---

## 6. Checklista — infrastruktura (produkcija)

| # | Test | OK | Napomena |
|---|------|:--:|----------|
| I1 | Slike se učitavaju (`public/storage` → `storage/app/public`) | ☐ | |
| I2 | Nove slike u `storage/app/public/cultural-events/` | ☐ | |
| I3 | SMTP radi (newsletter) | ☐ | |
| I4 | Cron: regular 6h + priority 5 min u Toolkit Scheduled Tasks; legacy weekly **nije** zakazan | ☐ | |
| I5 | Hero slika i logo kalendara (`img/heroKK.jpg`, `KKLOGOC.png`) | ☐ | |
| I6 | GD dostupan u odgovarajućem PHP okruženju, sa podrškom za JPEG, PNG i WebP | ☐ | |

---

## 7. Priprema za objavu (odluka tima)

| # | Stavka | OK | Napomena |
|---|--------|:--:|----------|
| O1 | Dovoljno **`published`** događaja za prvi prikaz | ☐ | |
| O2 | Landing link **Kalendar kulture** radi | ☐ | |
| O3 | Link/kartica na **dashboardu** — treba li dodati? | ☐ | Trenutno nema u kodu |
| O4 | Tekstovi, kategorije i vizuelni identitet pregledani | ☐ | |
| O5 | `kk_admin` nalog aktivan; lozinka nije zapisana u ovoj checklisti | ☐ | |
| O6 | Tim zajednički odlučio: **cjelina spremna za korisnike** | ☐ | |

---

## 8. Brzi scenario (30–45 min)

1. Uloguj se kao **`kk_admin`**.
2. Kreiraj **4** događaja: 1× `draft`, 3× `published` (2× istaknuto, 1× obično).
3. Jedan **višednevni** događaj preko vikenda.
4. Uloguj se kao **običan korisnik** — vidiš samo 3 published.
5. Prođi **arhivu** (ako imaš prošli published događaj).
6. Prijavi se na **newsletter** test emailom.
7. Pokušaj **4. istaknuti** — provjeri limit.

---

## 9. Kategorije i statusi (referenca)

**Statusi:** `draft`, `published`, `archived`, `cancelled` — u javnom UI samo **`published`**.

**Kategorije** (iz `CulturalEvent::CATEGORIES`): Koncerti, Predstave, Izložbe, Sportski događaji, Književne večeri, Filmske projekcije, Radionice, Promocije publikacija, Performansi, Filmski festivali, Likovne manifestacije, Prezentacije, Paneli o kulturi, Manifestacije u organizaciji Mjesnih zajednica, Manifestacije u organizaciji NVU, Nešto drugo.

---

## Povezani dokumenti

- [cultural-calendar.md](cultural-calendar.md) — rute, model, newsletter
- [roles-and-permissions.md](roles-and-permissions.md) — uloga `kk_admin`
- [project-operations.md](project-operations.md) — objava cjeline
- [deployment-and-cron.md](deployment-and-cron.md) — cron i Toolkit
