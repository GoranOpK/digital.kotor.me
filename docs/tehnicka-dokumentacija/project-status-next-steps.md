# Status projekta i indeks dokumentacije

**Poslednje ažuriranje:** 2026-12-31

Portal **digital.kotor.me** — Laravel 12 aplikacija Opštine Kotor. **Konceptualni model:** [platforma + cjeline](architecture-overview.md#konceptualni-model-projekta-važeće) — trenutno produkcija: biblioteka dokumenata (platforma), kalendar kulture, Podrška ženskom preduzetništvu. Hosting: Plesk.

---

## Status modula (važeće)

Pregled po **cjelinama** (v. [architecture-overview.md](architecture-overview.md#konceptualni-model-projekta-važeće)):

| Cjelina / sloj | Komponenta | Status | Dokumentacija |
|----------------|------------|--------|---------------|
| **Platforma** | Autentikacija i registracija | **Produkcija** | [authentication-and-registration.md](authentication-and-registration.md) |
| **Platforma** | Korisnički identitet (DK-TS-002 D15 Step 8) | **Produkcija — kanonski autoritet / R1 ACTIVE** (Step 8 CLOSED / PRODUCTION PASS; kasnije D15 faze OPEN) | [DK-TS-002 §14.1](../technical-specifications/Technical_Specification_Registracija_korisnickog_identiteta.md) |
| **Platforma** | JMB/JMBG enkripcija | **6/6 CLOSED / PRODUCTION ACCEPTED.** Plaintext retired na NULL (72). Encrypted autoritativan. Lookup uniqueness. `JMB_PLAINTEXT_RETIREMENT_ENABLED=true` obavezan produkcijski runtime. Fizički DROP kolona izvan closeout-a. | [jmb-encryption.md](jmb-encryption.md) |
| **Platforma** | Biblioteka dokumenata + MEGA | **Produkcija** | [document-library-and-mega.md](document-library-and-mega.md) |
| **Kalendar kulture** | V1 pregled, admin, newsletter | **Produkcija (V1 baseline)** | [cultural-calendar.md](cultural-calendar.md) |
| **Kalendar kulture** | Paket CR-005–CR-020 i povezane korekcije | **Produkcija.** Vlasnik je 30.12.2026 prihvatio paket na `f3545420` (PR #112). KK-SEC-001 (PR #111) prihvaćen je 29.12.2026. | [kk-production-close-20261230.md](kk-production-close-20261230.md), [cultural-calendar.md](cultural-calendar.md), [Change-Request-Register.md](../change-requests/Change-Request-Register.md), [kk-sec-001-admin-seeders.md](kk-sec-001-admin-seeders.md) |
| **Kalendar kulture** | KK-SEC-002 autorizacija moderatorskih veza | **Produkcija.** Vlasnik je 30.12.2026 prihvatio KK-SEC-002 na `6dcfa326` (PR #114). | [kk-sec-002-manifestation-link-authorization.md](kk-sec-002-manifestation-link-authorization.md) |
| **Kalendar kulture** | CR-021 automatsko arhiviranje manifestacija | **Produkcija.** Vlasnik je 31.12.2026 prihvatio CR-021 na `0e8c4522` (PR #116). Status Closed. | [cr-021-automatic-manifestation-archive.md](cr-021-automatic-manifestation-archive.md) |
| **Podrška ženskom preduzetništvu** | Prijave (1a/1b, biznis plan) | **Produkcija** | [application-lifecycle.md](application-lifecycle.md) |
| **Podrška ženskom preduzetništvu** | Evaluacija i komisija | **Produkcija** | [application-lifecycle.md](application-lifecycle.md) |
| **Podrška ženskom preduzetništvu** | Ugovori i izvještaji | **Produkcija** (osnovni tok) | [application-lifecycle.md](application-lifecycle.md) |
| **Podrška ženskom preduzetništvu** | Admin (konkursi, komisije) | **Produkcija** | [roles-and-permissions.md](roles-and-permissions.md) |
| **Konkursi** | Mladi u preduzetništvu (`omladinsko`) | **Odložen za sada** | [stubs-and-future-modules.md](stubs-and-future-modules.md) |
| **e-Plaćanje** | Elektronsko plaćanje finansijskih obaveza | **Trenutni razvojni prioritet** (dokumentacija EP-*; aplikacioni kod lokalno) | [Poslovni model e-Plaćanja](../business-model/Business_Model_e-Placanje.md) |
| Platforma (stub) | Tenderi | **Stub** (vidljiv u UI) | [stubs-and-future-modules.md](stubs-and-future-modules.md) |
| **Platforma** | FT-004 / Obavještenja (`Notice`, javni panel na `/`, `notices.public-content`) | **Infrastruktura implementirana** (E2E iz izvornog procesa otvoren; dokumentacija U IZRADI) | [DK-FR-001](../features/Feature-Registry_Digital-Kotor.md) |
| Platforma (stub) | `/notifications` (`NotificationController`) | **Stub** (nije FT-004 Obavještenja) | [stubs-and-future-modules.md](stubs-and-future-modules.md) |

*Nove cjeline na platformu dokumentovati tek nakon eksplicitne najave.*

---

## Kalendar kulture — jedinstvena evidencija otvorenih, odloženih i djelimično validiranih zadataka

**Datum evidencije:** 2026-12-31
**Prihvaćeni HEAD:** `0e8c4522a91b46fe78309c0325596e327b2bda67`. CR-021 je produkcijski prihvaćen 31.12.2026 kroz PR #116. Prethodno su prihvaćeni paket CR-005–CR-020 na `f3545420` i KK-SEC-002 na `6dcfa326`.
**Integracija:** KK-SEC-001 kroz PR #111; CR-005–CR-020 kroz PR #112; KK-SEC-002 kroz PR #114; CR-021 kroz PR #116.
**Detalji:** [kk-production-close-20261230.md](kk-production-close-20261230.md), [cr-021-automatic-manifestation-archive.md](cr-021-automatic-manifestation-archive.md).

### Važeće stanje 30.12.2026

| Oznaka | Važeći status | Preostali korak |
| --- | --- | --- |
| **KK-INT-PROD** | **Završeno.** Vlasnik je izričito prihvatio produkcijski paket. Deploy izvršen. Sedam migracija u batchu 116. KK testovi 1421/1421 PASS, 8813 asercija, bez novih regresija. | Nema. |
| **CR-005–CR-020** | **Closed.** Produkcijski prihvaćeni. | Nema. Neizvršene praktične provjere, uključujući CR-007, CR-010 i CR-013, ostaju neizvršene i nijesu PASS. |
| **KK-BUG-003, KK-BUG-005, KK-UX-NAV, KK-PAST-OCC, KK-AUTH-EDITOR-SUBMIT, CR-008-NALAZ-OTKAZAN, KK-AUTH-MF-SUBMIT, KK-COVER-IMAGE-PRESENTATION** | **U produkciji** kroz isti prihvaćeni paket. | Nema. Stvarni obuhvat provjera ostaje onaj iz istorijske evidencije ispod. |
| **Ispravke KK testova** | Uključene u `main` kroz PR #112. | Nema. |
| **GD testovi medija** | Vlasnik je potvrdio da GD na produkciji podržava JPEG, PNG i WebP. Lokalni CLI i dalje koristi procesno učitavanje GD. | Lokalno pokretanje uz procesno učitan GD. |
| **KK-BUG-001** | **Funkcionalno potvrđeno.** Vlasnik je potvrdio funkcionalni javni pristup uploadovanoj fotografiji na produkciji. | Vidi KK-BUG-001-OKRUZENJE. |
| **KK-BUG-001-OKRUZENJE** | Tehnički tip i odredište simboličkog linka nijesu potvrđeni, jer Tinker provjera nije dala upotrebljiv rezultat. Izostanak rezultata ne znači da je link neispravan. | Po odluci vlasnika. |
| **KK-PROD-TEST-DATA** | **Završeno.** Izvršeno i kontrolno validirano 30.12.2026: uklonjena 92 testna reda (13 legacy događaja, 17 događaja, 35 održavanja, 2 manifestacije, 2 medijska zapisa, 9 veza oznaka, 14 testnih newsletter zapisa) i dvije fizičke testne fotografije. Završna kontrola: 106 tabela, 92 korisnika, 4 konkursa, 35 prijava. Svih osam prethodno pauziranih zakazanih zadataka ponovo je aktivno. Nakon prvog pokušaja čišćenja vlasnik je prijavio nestanak svih podataka iz produkcione baze. Tačan uzrok nije utvrđen; naknadna provjera pokazala je `general_log = OFF` i `log_bin = OFF`. Baza je vraćena importom postojećeg backupa i provjerena, a vlasnik je praktično potvrdio funkcionalnost konkursa i Kalendara kulture. Ponovljeno čišćenje izvršeno je pojedinačnim ciljanim `DELETE` naredbama, uz međukontrole. Završna kontrola potvrdila je nepromijenjene kontrolne brojeve zaštićenih podataka i uklanjanje svih 92 odobrena testna reda. | Tačan uzrok prijavljenog nestanka svih podataka ostaje neutvrđen. Poznate činjenice i kontrole nakon oporavka su u kk-production-close-20261230.md §2.2. |
| **KK-PROD-ARCHIVE** | **Završeno.** Vlasnik je 30.12.2026 potvrdio uspješnu produkcijsku provjeru automatskog arhiviranja. | Nema. |
| **Zaseban nalaz uz KK-SEC-002** | **Otvoren nalaz, bez odobrene korekcije.** Pri moderatorskoj izmjeni sadržaja i otkazivanju manifestacije autorizacija se provjerava samo prije transakcije. Detalji: [kk-sec-002-manifestation-link-authorization.md](kk-sec-002-manifestation-link-authorization.md), §7. | Odluka vlasnika o širem obuhvatu korekcije. |
| **KK-SEC-002** | **Produkcijski prihvaćen.** Vlasnik je 30.12.2026 formalno prihvatio KK-SEC-002 na produkciji (PR #114, `6dcfa3261f425d91f5606f7e424a486082bf818c`). Namjenski testovi 83/83 PASS, 1148 asercija (39 autorizacionih, 19 za zaštitu perioda i 25 konkurentnih MySQL). Planirana regresija prije dopune o periodu 232/232 PASS, 1920 asercija. Lokalna validacija KK kolekcije 1504/1504 PASS, 9961 asercija. Lokalna provjera moderatorskog i uredničkog toka u pregledaču: PASS. Osnovni rad produkcije je potvrđen. Detaljne autorizacione praktične provjere izvršene su lokalno i nijesu ponovljene na produkciji. | Nema preostalog produkcijskog koraka. Usklađivanje nacrta uputstva KK-PDF-MODERATOR. |
| **CR-021** | **Closed.** Produkcijski prihvaćen 31.12.2026 (PR #116, `0e8c4522a91b46fe78309c0325596e327b2bda67`). KK testovi 1518/1518 PASS. Konkurentni MySQL testovi 60/60 PASS. Produkcijska tabela manifestacija prije deploya: 0 zapisa. Deploy uspješan. Vlasnik je potvrdio da naslovna strana, javni spisak manifestacija i urednički pregled rade. Detaljni scenariji arhiviranja provjereni su lokalno, bez kreiranja testnih podataka na produkciji. | Nema preostalog produkcijskog koraka. |
| **B3, MED-I4B, `cultural_media` cleanup, ADMIN-AUDIT-02, ADMIN-AUDIT-04, KK-PDF-MODERATOR** | Nepromijenjeno, prema odjeljku E. Uklanjanje 13 legacy događaja ne zatvara B3. | Prema odjeljku E. |
| **V1-HEAD-PROD** | Potvrđeni produkcijski HEAD je `0e8c4522`, koji u istoriji sadrži `f3545420`, `6dcfa326` i `4595a14`. Zaseban deploy samog `4595a14` nije potvrđen. | Nema. |

### Istorijska evidencija od 29.12.2026

Odjeljci A–G ispod čuvaju stanje prije produkcijskog prihvatanja i stvarne rezultate testiranja. Za važeći status mjerodavna je tabela iznad. Odložene stavke iz odjeljka E i dalje važe.

**Datum evidencije:** 2026-12-29
**Grana:** `integrate/kk-cr-005-020`
**HEAD integracije:** merge `c754a803301dd95b68e269995f64e447d1cee040` na `origin/main` `c1708509728bdf2d041741912fb1dc6f0c11c4c3` i KK lanac `12a44fd768b7f481d39c7fe83ec170b72fb0d0db`. Izvorna KK grana `fix/kk-baseline-time-dependent-tests` ostaje `12a44fd768b7f481d39c7fe83ec170b72fb0d0db`. CR-016 je lokalno implementiran, tehnički validiran, praktično potvrđen 2/2 i lokalno commitovan. CR-017 je lokalno implementiran, tehnički i praktično validiran 4/4 i lokalno commitovan. CR-018 je lokalno implementiran, tehnički validiran, praktično potvrđen 3/3 i lokalno commitovan. CR-019 je lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan. CR-020 je lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan.
**`origin/main`:** `c1708509728bdf2d041741912fb1dc6f0c11c4c3`. Sadrži KK-SEC-001. Ne sadrži lokalni skup CR-005–CR-020.
**Lokalni `main`:** `3a9793e62b742152cac0816a3f65a5146947aa4d`. Nije mijenjan.
**Produkcija:** KK-SEC-001 deployovan i prihvaćen 29.12.2026. na `c1708509`. Lokalni skup CR-005–CR-020 nije produkciono implementiran.

Ovaj odjeljak je jedinstvena operativna evidencija. Ne zamjenjuje CR registar, BM, FS ni tematske CR dokumente. Završeni V1 zahtjevi CR-001–CR-004B i V1 closeout se ne otvaraju ponovo. Lokalno validirani obuhvati se ne ponavljaju kao novi razvojni zahtjevi.

Oznake bez postojećeg CR/BUG identifikatora su evidencijske oznake ovog spiska. Nijesu novi Change Request.

### A. Potvrđeni propusti i otvoreni zahtjevi za izmjenu

| Oznaka | Opis | Poslovna odluka | Stvarni status | Referenca | Zavisnosti | Preostali korak |
| --- | --- | --- | --- | --- | --- | --- |
| **KK-PAST-OCC** | Zabrana kreiranja, izmjene i generisanja Održavanja u prošlosti, uključujući zaštitu slanja na odobrenje i objave. | Vlasnik je 2026-12-25 usvojio konačna poslovna pravila i odobrio lokalnu implementaciju CR-013. BM-TR-23, BM-ST-13, BR-386. | **Lokalno implementiran i validiran.** Povezan sa CR-013. Tehnička validacija 12/12 i 203/203. Vlasnik je 2026-12-25 potvrdio praktičnu validaciju 3/3. Preostali scenariji su automatski, a ne praktično provjereni. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije produkcija. | [cr-013-occurrence-expiry-guard.md](cr-013-occurrence-expiry-guard.md); CR-013; BM-TR-23; BR-386 | CR-012 ostaje odvojen za događaj već na odobrenju. | Integracija. Ne ponavljati 3/3. Ne miješati sa CR-012. |
| **KK-BUG-001** | Uploadovane naslovne fotografije događaja nijesu dostupne na javnom prikazu. Pregledač prikazuje neispravnu sliku; podrazumijevana slika radi. | Javni prikaz mora prikazati sačuvanu naslovnu fotografiju ili fallback. Nalaz nije CR. | **Lokalno korigovan i lokalno validiran za događaje i manifestacije.** Lokalni uzrok je otklonjen uspostavljanjem `public/storage` linka, bez izmjene aplikacionog koda. Link je Junction isključivo na `storage/app/public`. Prikaz uploadovane fotografije događaja i podrazumijevanih fotografija je potvrđen. Vlasnik je 2026-12-25 potvrdio praktičnu provjeru uploadovane naslovne fotografije manifestacije: PASS. Simbolički link nije u Git-u. Produkcija nije provjeravana ni mijenjana. Produkcijski ostaje otvoren. Nije produkcija. KK-COVER-IMAGE-PRESENTATION je odvojena vizuelna korekcija i ne zatvara ovaj nalaz. | RG-001 KK-BUG; [kk-bug-003-calendar-create.md](kk-bug-003-calendar-create.md) van obuhvata; audit 2026-12-16; [deployment-and-cron.md](deployment-and-cron.md) | Storage link na svakom okruženju; MED javni URL. | Produkcijska provjera i eventualno uspostavljanje linka evidentirani su u završnoj kontrolnoj listi deploy-a. |
| **CulturalOccurrenceDomainTest / CulturalOccurrenceGeneratorTest** | Postojeći problem testova: fiksni datumi 2026-08 i 2026-09 bez zamrzavanja vremena. CR-013 odbija te istekle termine. | Testovi nijesu dio CR-017. Poslovna pravila CR-013 ostaju. | **Lokalno ispravljeno i lokalno commitovano 29.12.2026.** Vrijeme je zamrznuto prije fiksnih datuma. Prvobitni smisao i asercije ostaju. Korigovani skup zajedno sa Patch-064 i activity testovima: 64/64 PASS. Nije regresija CR-017. | `tests/Feature/CulturalOccurrenceDomainTest.php`; `tests/Feature/CulturalOccurrenceGeneratorTest.php`; CR-013 | CR-013 expiry guard. | Integracija. Ne mijenjati poslovna pravila CR-013. |
| **CulturalPatch064HomepagePostponedVisibilityTest** | Tri testa kreiraju fiksni termin `2026-08-09`. Iako zamrzavaju vrijeme na `2026-08-10`, CR-013 odbija taj već istekli termin. | Testovi nijesu dio CR-019. Poslovna pravila CR-013 ostaju. | **Lokalno ispravljeno i lokalno commitovano 29.12.2026.** Važeće održavanje se kreira dok je vrijeme `2026-08-08`, zatim se vrijeme pomjera na `2026-08-10`. Prvobitni smisao isteka ostaje. Nije regresija CR-019. | `tests/Feature/CulturalPatch064HomepagePostponedVisibilityTest.php`; CR-013 | CR-013 expiry guard. Fiksni datum `2026-08-09`. | Integracija. Ne mijenjati poslovna pravila CR-013. |
| **CulturalActivityEmitterEventTest / CulturalActivityEmitterIdentityCoverageTest** | Dva activity testa kreiraju istekla održavanja. CR-013 odbija te istekle termine. | Testovi nijesu dio CR-020. Poslovna pravila CR-013 ostaju. | **Lokalno ispravljeno i lokalno commitovano 29.12.2026.** Kreira se važeće održavanje, zatim se simulira prolazak vremena. Prvobitni smisao automatskog završetka i arhiviranja ostaje. Nije regresija CR-020. | `tests/Feature/CulturalActivityEmitterEventTest.php`; `tests/Feature/CulturalActivityEmitterIdentityCoverageTest.php`; CR-013 | CR-013 expiry guard. | Integracija. Ne mijenjati poslovna pravila CR-013. |
| **CulturalEditorOccurrenceResumeTest** | Petnaest testova kreira fiksni termin `2026-09-10` bez zamrzavanja vremena. CR-013 odbija taj već istekli termin. | Vlasnik je 29.12.2026 odobrio ispravku fixture-a. Poslovna pravila CR-013 ostaju. | **Lokalno ispravljeno i lokalno commitovano 29.12.2026.** Vrijeme je zamrznuto na `2026-08-15`, prije fiksnih datuma. Svih 15 testova i asercije ostaju. Izolovano: 15/15 PASS, 65 asercija. Nije regresija ispravke potvrđenog skupa. | `tests/Feature/CulturalEditorOccurrenceResumeTest.php`; CR-013 | CR-013 expiry guard. Fiksni datum `2026-09-10`. | Integracija. Ne mijenjati poslovna pravila CR-013. |
| **CulturalOccurrenceAutoFinishTest** | Osam testova kreira fiksne termine `2026-08-01` i `2026-08-08` bez zamrzavanja vremena. CR-013 odbija te istekle termine. | Uočen 29.12.2026 u kompletnoj KK kolekciji. Isti uzrok: zastarjeli datumi i CR-013. Poslovna pravila CR-013 ostaju. | **Lokalno ispravljeno i lokalno commitovano 29.12.2026.** Vrijeme je zamrznuto na `2026-07-31`, prije kreiranja. Provjere isteka i dalje koriste eksplicitne trenutke poslije termina. Svih 8 testova i asercije ostaju. Izolovano: 8/8 PASS. | `tests/Feature/CulturalOccurrenceAutoFinishTest.php`; CR-013 | CR-013 expiry guard. Fiksni datumi `2026-08-01` i `2026-08-08`. | Integracija. Ne mijenjati poslovna pravila CR-013. |
| **CulturalPublicContentTypeSearchTest** | Zastarjeli PHASE 6B test očekivao je da naslovna nema karticu manifestacije. CR-014 prikazuje podobne manifestacije na naslovnoj. | Vlasnik je 29.12.2026 odobrio usklađivanje testa sa CR-014. Poslovna logika nije mijenjana. | **Lokalno usklađeno i lokalno commitovano 29.12.2026.** Test je preimenovan u `test_homepage_shows_eligible_manifestations_and_hides_ineligible`. Potvrđuje prikaz podobne objavljene manifestacije i neprikazivanje istekle, nacrta, otkazane i arhivirane. Ostale asercije fajla ostaju. Izolovano: 9/9 PASS, 102 asercije. | `tests/Feature/CulturalPublicContentTypeSearchTest.php`; CR-014 | CR-014 naslovni prikaz manifestacija. | Integracija. Ne mijenjati poslovnu logiku. |
| **GD testovi medija** | Sedam KK testova preskače resize jer `CulturalMediaImageProcessor::canEncode()` ne nalazi GD. | Nije poslovni propust Kalendara kulture. Trajna izmjena `php.ini` nije rađena. | **Uzrok utvrđen 29.12.2026.** Podrazumijevani PHP 8.3.22 CLI nema učitan GD: u `C:\php-8.3.22\php.ini` stoji `;extension=gd`. `php_gd.dll` postoji. `php artisan test` ne nasljeđuje `-d extension=gd`. Procesno `php -d extension=gd` učitava JPEG, PNG i WebP bez izmjene `php.ini`. Tih 7 testova tada prolazi. | `tests/Unit/CulturalMediaImageProcessorTest.php`; `tests/Feature/CulturalMediaIngestorTest.php` | PHP GD ekstenzija u test runtime-u. | Za izvršenje tih testova koristiti procesno učitavanje GD. Ne mijenjati trajno PHP konfiguraciju bez odobrenja. |

### B. Djelimično validirani lokalni zahtjevi

| Oznaka | Opis | Poslovna odluka | Stvarni status | Referenca | Zavisnosti | Preostali korak |
| --- | --- | --- | --- | --- | --- | --- |
| **CR-007** | Unaprijeđeni generator održavanja sa pregledom prije upisa. | BM-TR-21; BR-380. | **Lokalno implementiran, tehnički validiran i lokalno commitovan.** Commit `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb`. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju. Već izvršeni poslovni scenariji se ne ponavljaju. Preostali funkcionalni scenariji pokriveni su automatskim testovima. Neizvršene praktične provjere, uključujući desktop i mobilni prikaz generatora u poslovnom toku, nijesu evidentirane kao PASS. Nije na `main`. Nije produkcija. | [cr-007-occurrence-generator.md](cr-007-occurrence-generator.md); checklist §0a i §0e | CR-006 tabela termina. CR-013 lokalno zabranjuje istekli termin u generatoru. | Integracija i produkciono prihvatanje. Ne evidentirati neizvršene praktične provjere kao PASS. |
| **CR-010** | Odgađanje održavanja sa određivanjem novog termina. | BM-TR-22; BR-383. | **Lokalno implementiran, tehnički validiran i lokalno commitovan.** Commit `7fd0c1a870b164717a339f356d938851d9c80503`. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju. Već izvršeni poslovni scenariji se ne ponavljaju. Preostali funkcionalni scenariji pokriveni su postojećim automatskim testovima. Vlasnička potvrda svakog pojedinačnog modala nije izvršena i nije evidentirana kao PASS. Nije na `main`. Nije produkcija. | [cr-010-occurrence-postpone.md](cr-010-occurrence-postpone.md); checklist §0f i §0g | CR-007 commit. Zajednički modalni standard. | Integracija i produkciono prihvatanje. Ne ponavljati već potvrđeni rad Urednika/Moderatora i prikaz sekcija. |

### C. Stavke koje zahtijevaju provjeru

| Oznaka | Opis | Poslovna odluka | Stvarni status | Referenca | Zavisnosti | Preostali korak |
| --- | --- | --- | --- | --- | --- | --- |
| **KK-BUG-001-OKRUZENJE** | Da li je KK-BUG-001 i dalje prisutan na produkciji i da li je lokalni uzrok samo nedostajući `public/storage`. | Isto kao KK-BUG-001. | **Lokalni uzrok potvrđen i lokalno otklonjen.** Nedostajući `public/storage` je 2026-12-25 bio lokalni uzrok. Poslije uspostavljanja linka prikaz uploadovane fotografije događaja, manifestacije i podrazumijevanih fotografija je lokalno potvrđen. Produkcija nije ponovo pregledana u ovoj evidenciji. | Audit 2026-12-16; lokalna korekcija `public/storage` 2026-12-25; [deployment-and-cron.md](deployment-and-cron.md) | KK-BUG-001 | Produkcijska provjera i eventualno uspostavljanje linka evidentirani su u završnoj kontrolnoj listi deploy-a. Izvršenje ostaje uz kasnije odobrenje. |

### D. Lokalno završeni obuhvati koji čekaju samo integraciju, bez ponovnog otvaranja

Ovi zahtjevi nijesu ponovo otvoreni. Ostaju In Progress samo zato što nijesu na `main`, nijesu produkcija i nijesu formalno zatvoreni.

| Oznaka | Opis | Poslovna odluka | Stvarni status | Referenca | Zavisnosti | Preostali korak |
| --- | --- | --- | --- | --- | --- | --- |
| **CR-005** | Kombinovani period manifestacije. | BM-MF-05, BM-MF-24–28; BR-096, BR-378, BR-379. | Lokalno validiran 17/17 i commitovan `658bfc5da32d48251e2a1ff751bc1b01c77a9e8d`. Nije na `main`. Nije produkcija. | [cr-005-manifestation-period.md](cr-005-manifestation-period.md) | Integracioni skup. | Ući u završnu integraciju. Ne ponavljati 17/17. |
| **CR-006** | Objedinjena moderatorska forma događaja i održavanja. | BM-DG-14; BR-374–BR-376. | Lokalno validiran u skupu 20/20 i commitovan `37968373a75d3f117d55ab97a70892a3e6cb6491`. Nije na `main`. Nije produkcija. | [kk-bug-003-calendar-create.md](kk-bug-003-calendar-create.md) | CR-005. | Integracija. Ne ponavljati 20/20. |
| **KK-BUG-003** | Kalendarski dijalog Moderatora i Urednika. | BR-371, BR-372. | Lokalno validiran u skupu 20/20, isti commit kao CR-006. Nije produkcija. | [kk-bug-003-calendar-create.md](kk-bug-003-calendar-create.md) | CR-006. | Integracija. |
| **KK-BUG-005** | Prenos izabranog datuma u forme. | BR-373. | Lokalno validiran u skupu 20/20, isti commit. Nije produkcija. | [kk-bug-003-calendar-create.md](kk-bug-003-calendar-create.md) | KK-BUG-003. | Integracija. |
| **KK-UX-NAV** | Navigacija Kalendara kulture u jednom redu. | BM-PK-42; BR-377. Nije CR-006. | **Lokalno commitovan i prihvaćen.** Commit `37968373a75d3f117d55ab97a70892a3e6cb6491`. Praktično: Moderator i Urednik. Gostujuća desktop i mobilna navigacija preglednički je potvrđena u CR-015. Običan registrovani korisnik: prava potvrđena automatskim testovima, bez praktične prijave. Vlasnik je 29.12.2026 prihvatio KK-UX-NAV bez dodatne praktične provjere običnog registrovanog korisnika. Ta praktična prijava nije izvršena i nije PASS. Nije na `main`. Nije produkcija. | [kk-ux-navigacija.md](kk-ux-navigacija.md); checklist §0e | CR-015. KK-PROVJERA-GOST lokalno riješen. | Integracija i produkciono prihvatanje. Ne evidentirati neizvršenu praktičnu prijavu kao PASS. |
| **CR-008** | Predlaganje i određivanje isticanja. | BM-PK-43; BR-381. | Lokalno implementiran, tehnički validiran, praktično 13/13, lokalno commitovan `6b98902c`. Nije formalno zatvoren. Odvojena korekcija CR-008-NALAZ-OTKAZAN vodi se u odjeljku D. | [cr-008-featured-proposal.md](cr-008-featured-proposal.md); commit `6b98902c3d57ceb0f494f29753f710ffdc842259` | CR-009. | Integracija potvrđenog obuhvata. Ne otvarati CR-008 ponovo. |
| **CR-009** | Direktno objavljivanje događaja kod Urednika. | BM-UR-18; BR-382. | Lokalno implementiran, tehnički validiran, praktično potvrđen za „Sačuvaj nacrt“ i „Objavi događaj“, lokalno commitovan `284d113c`. Nije formalno zatvoren. | [cr-009-direct-publish.md](cr-009-direct-publish.md) | CR-010. KK-AUTH-EDITOR-SUBMIT je odvojena korekcija ovlašćenja. | Integracija. Ne tretirati uredničko slanje moderatorskog nacrta kao CR-009 regresiju. |
| **CR-011** | Indikator predmeta za Urednika. | BM-PK-44; BR-384. | Lokalno implementiran, tehnički validiran, praktično 4/4, lokalno commitovan `0896fa79`. Nije formalno zatvoren. Kasniji opis „indikator zahtjeva za odobravanje“ uz KK-BUG-004 pokriven je ovim CR-om i ne vodi se kao poseban otvoreni razvoj. | [cr-011-editor-pending-inbox.md](cr-011-editor-pending-inbox.md) | CR-008. | Integracija. |
| **CR-012** | Odbijanje događaja na odobrenju kojima su istekla ili otkazana sva relevantna održavanja. | BM-ST-12; BR-385; izmijenjeni BR-044 za ovaj slučaj. | Lokalno implementiran, tehnički validiran 19/19 i 124/124, praktično 5/5, migracija lokalne aplikacione baze uspješna, lokalno commitovan ovim odobrenim lokalnim commitom. Ostaje In Progress do produkcionog prihvatanja. Nije formalno zatvoren. KK-AUTH-EDITOR-SUBMIT nije dio CR-012. KK-PAST-OCC je povezan sa CR-013. | [cr-012-reject-expired-events.md](cr-012-reject-expired-events.md); CR registar 0.30 | CR-011. | Integracija. Ne ponavljati 5/5. |
| **CR-013** | Zabrana održavanja u prošlosti. | BM-TR-23; BM-ST-13; BR-386. KK-PAST-OCC. | Lokalno implementiran, tehnički validiran 12/12 i 203/203, praktično 3/3, lokalno commitovan ovim odobrenim lokalnim commitom. Preostali scenariji su automatski, a ne praktično provjereni. Ostaje In Progress do produkcionog prihvatanja. Nije formalno zatvoren. | [cr-013-occurrence-expiry-guard.md](cr-013-occurrence-expiry-guard.md); CR registar 0.32 | CR-012. | Integracija. Ne ponavljati 3/3. |
| **KK-AUTH-EDITOR-SUBMIT** | Zabrana uredničkog slanja moderatorskog nacrta na odobrenje. | Vlasnik je 2026-12-25 usvojio pravila i odobrio lokalnu korekciju. FS §5.5.5; BM-MOD-06; BR-028. Nije Change Request. | **Lokalno implementiran i validiran.** Namjenski 7/7 PASS, 93 asercije. Povezana regresija 385/385 PASS, 2307 asercija. Vlasnik je 2026-12-25 potvrdio praktičnu validaciju 2/2. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije produkcija. | [kk-auth-editor-submit.md](kk-auth-editor-submit.md); READ-ONLY analiza 2026-12-25 | CR-009, CR-011, CR-012 i CR-013 ostaju. | Integracija i produkciono prihvatanje. Ne ponavljati 2/2. Ne miješati sa CR-009. |
| **CR-008-NALAZ-OTKAZAN** | Zaštita isticanja otkazanog događaja. | Vlasnik je 2026-12-25 odobrio lokalnu korekciju prema postojećem pravilu da je otkazan događaj istorijski zapis. BM-DG-10; BR-064. Nije Change Request. | **Lokalno implementiran i tehnički prihvaćen.** Namjenski 10/10 PASS, 157 asercija. Povezana CR-008, CR-011 i lifecycle regresija 151/151 PASS, 893 asercije. Vlasnik je 2026-12-25 prihvatio tehničku validaciju bez dodatne praktične provjere, jer korekcija ne mijenja postojeći korisnički tok. Praktična validacija nije izvršena i nije evidentirana kao PASS. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije produkcija. CR-008 ostaje lokalno 13/13 i nije ponovo otvoren. | [cr-008-nalaz-otkazan.md](cr-008-nalaz-otkazan.md) | CR-008 i CR-011 ostaju. | Integracija i produkciono prihvatanje. Ne otvarati CR-008 ponovo. |
| **CR-014** | Naslovni prikaz aktuelnih i najavljenih manifestacija. | Poslovno usvojeno 2026-12-17. BM-PK-45; BR-387. | **Lokalno implementiran, validiran i lokalno commitovan.** Vlasnik je prihvatio kompaktan horizontalni prikaz. Praktična provjera uploadovane naslovne fotografije manifestacije: PASS. Kompletno skrivanje prazne sekcije potvrđeno automatskim testom. Završni testovi 6/6 PASS, 73 asercije. Prethodna povezana regresija 47/47 PASS. Nije na `main`. Nije produkcija. Nije formalno zatvoren. | [cr-014-homepage-manifestations.md](cr-014-homepage-manifestations.md) | CR-005. KK-PROVJERA-MF-NASLOVNA. | Integracija i produkciono prihvatanje. Ne ponavljati lokalnu validaciju. KK-AUTH-MF-SUBMIT je odvojena korekcija. |
| **KK-AUTH-MF-SUBMIT** | Zabrana uredničkog slanja moderatorske manifestacije na odobrenje. | Vlasnik je 2026-12-25 odobrio lokalnu korekciju po istom principu kao KK-AUTH-EDITOR-SUBMIT. BM-MOD-06; BR-323. Nije Change Request. | **Lokalno implementiran i prihvaćen.** Namjenski 8/8 PASS, 108 asercija. Povezana regresija 129/129 PASS, 1008 asercija. Vlasnik je 2026-12-25 praktično potvrdio urednički prikaz i uspješnu direktnu objavu platformske Manifestacije. Moderatorsko slanje i serverska autorizacija evidentirani su kao automatski provjereni. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije produkcija. | [kk-auth-mf-submit.md](kk-auth-mf-submit.md) | KK-AUTH-EDITOR-SUBMIT je odvojena korekcija za Događaje. CR-005, CR-011 i CR-014 ostaju. | Integracija i produkciono prihvatanje. |
| **KK-COVER-IMAGE-PRESENTATION** | Ujednačeni javni prikaz naslovnih fotografija događaja i manifestacija. | Vlasnik je 2026-12-25 prihvatio: okvir detalja 440 × 330 px i odnos 4:3; proporcionalan mobilni prikaz; prikaz cijele fotografije bez deformacije i odsijecanja; očuvane dimenzije postojećih kartica. Nije Change Request. Nije KK-BUG-001. | **Lokalno implementiran i prihvaćen.** Povezani UI testovi 53/53 PASS. `CulturalPublicFallbackImageTest` 11/11 PASS, 60 asercija. Pregledački su na desktopu i mobilnom prikazu provjerene horizontalne uploadovane fotografije događaja `Utakmica` i manifestacije `Test manifestacija Urednik`, te kvadratna uploadovana fotografija manifestacije `Test manifestacija 02`. Vertikalna uploadovana fotografija nije bila dostupna. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije produkcija. | [kk-cover-image-presentation.md](kk-cover-image-presentation.md) | KK-BUG-001 ostaje odvojen i produkcijski otvoren storage nalaz. CR-014 kompaktni raspored ostaje. | Integracija i produkciono prihvatanje. Ne miješati sa KK-BUG-001. |
| **CR-015** | Javni pregled Kalendara kulture bez prijave. | BM-PK-46; BR-388. KK-PROVJERA-GOST. | **Lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan.** Vlasnik je potvrdio praktičnu provjeru javnog pristupa bez prijave: PASS. Namjenski 7/7 PASS, 103 asercije. Povezana regresija 167/167 PASS, 1425 asercija. Desktop i mobilni prikaz gosta preglednički potvrđeni. Prava običnog registrovanog korisnika potvrđena automatskim testovima, bez praktične prijave. KK-PROVJERA-GOST lokalno riješen kroz CR-015. Nije produkcija. | [cr-015-guest-public-access.md](cr-015-guest-public-access.md); CR-015 | KK-UX-NAV je prihvaćen bez dodatne praktične provjere običnog korisnika. Ta prijava nije PASS. | Integracija i produkciono prihvatanje. |
| **CR-016** | Direktno slanje događaja na odobrenje sa moderatorske forme kreiranja. | BM-MOD-29; BR-389. | **Lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan.** Vlasnik je potvrdio praktičnu validaciju 2/2 PASS: „Sačuvaj nacrt“ zadržava postojeći tok; „Pošalji na odobrenje“ omogućava direktno slanje sa forme kreiranja. HTTP 13/13 PASS, 114 asercija. Konkurentni 2/2 PASS, 28 asercija. Povezana regresija 147/147 PASS, 1315 asercija. Nije produkcija. | [cr-016-moderator-direct-submit.md](cr-016-moderator-direct-submit.md); CR-016 | CR-006, CR-009, CR-013. | Integracija i produkciono prihvatanje. |
| **CR-017** | Geografski registar lokacija. | BM-LK-13; BR-390. | **Lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan.** Vlasnik je 28.12.2026 potvrdio praktičnu validaciju 4/4 PASS: učitavanje mape i čuvanje lokacije; povezivanje lokacije sa održavanjem i Google Maps navigacija; uklanjanje koordinata uz očuvanje naziva lokacije; navigacija dostupna neprijavljenom posjetiocu. Namjenski 13/13 PASS, 92 asercije. Povezana regresija 70/70 PASS, 554 asercije. Vite build PASS. Kontrolisana migracija lokalne aplikacione baze uspješna, uz SQL backup i potvrđeno očuvanje podataka. Status ostaje In Progress do produkcionog prihvatanja. Nije produkcija. | [cr-017-location-map.md](cr-017-location-map.md); CR-017 | KK-TS-006. Postojeći katalog Lokacija. | Integracija i produkciono prihvatanje. Ne ponavljati 4/4. |
| **CR-018** | Reorganizacija forme za uređivanje nacrta događaja. | BM-MOD-30; BM-UR-19; BR-391. | **Lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan.** Vlasnik je 28.12.2026 potvrdio praktičnu validaciju U1, U2 i M1: 3/3 PASS. Usvojena vizuelna dorada „Upravljanje nacrtom“. Propust U1: nesačuvani naslov i opis gubili su se poslije dodavanja termina; ispravljeno i ponovljeno PASS. Propust U2: objava poslije izmjene nacrta nije izvršena zbog limita isticanja i pogrešne akcije „Objavi bez isticanja“; ispravljeno i ponovljeno PASS. Namjenski 12/12 PASS, 144 asercije. Povezana regresija 192/192 PASS, 1622 asercije. Poslije U2: 65/65 PASS, 707 asercija. Status ostaje In Progress do produkcionog prihvatanja. Nije produkcija. | [cr-018-draft-edit-workflow.md](cr-018-draft-edit-workflow.md); CR-018 | CR-006, CR-008, CR-009, CR-016. Postojeća ovlašćenja ostaju. | Integracija i produkciono prihvatanje. Ne ponavljati 3/3. |
| **CR-019** | Ujednačavanje kartica događaja na naslovnoj strani. | BM-PK-15; BR-117, BR-262. | **Lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan.** Vlasnik je 28.12.2026 potvrdio praktičnu validaciju: vizuelni prikaz i navigacija — PASS. Namjenski 7/7 PASS, 83 asercije. Povezana regresija 72 PASS, 527 asercija. Tri Patch-064 testa evidentirana su odvojeno kao postojeći baseline problem. Status ostaje In Progress do produkcionog prihvatanja. Nema migracije. Nije produkcija. | [cr-019-homepage-event-cards.md](cr-019-homepage-event-cards.md); CR-019 | CR-014 kompaktni prikaz manifestacija ostaje odvojen. KK-COVER-IMAGE-PRESENTATION ostaje. Limit tri istaknuta događaja ostaje. CR-020 je odvojen zahtjev za red čekanja isticanja. | Integracija i produkciono prihvatanje. |
| **CR-020** | Red čekanja za isticanje događaja. | BM-PK-47; BR-392. | **Lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan.** Vlasnik je 29.12.2026 potvrdio praktičnu validaciju: sva četiri završna scenarija PASS. Prethodno: automatska preraspodjela i naknadno prihvatanje moderatorskog predloga PASS. Namjenski 11/11 PASS, 88 asercija. Povezana regresija 189/189 PASS, 1544 asercije. Obje lokalne migracije uspješne, uz backup i očuvanje postojećih uredničkih odluka. Dva activity testa evidentirana su odvojeno kao postojeći baseline problem. Status ostaje In Progress do produkcionog prihvatanja. Nije produkcija. | [cr-020-featured-waiting-queue.md](cr-020-featured-waiting-queue.md); CR-020 | CR-008 predlog i urednička odluka ostaju. CR-019 javni prikaz ostaje. Limit tri istaknuta događaja ostaje. CR-012 ostaje. | Integracija i produkciono prihvatanje. |

### E. Odloženo, van tekućeg lokalnog skupa

| Oznaka | Opis | Poslovna odluka | Stvarni status | Referenca | Zavisnosti | Preostali korak |
| --- | --- | --- | --- | --- | --- | --- |
| **B3** | Fizički DROP tabele `cultural_events` i legacy shell. | V1 closeout: DEFERRED / POST-V1 / NON-BLOCKING. | Odloženo. Preduslov kasnijeg rada: produkcijski read-only recheck. | KK-IR-001; KK-FR-001; KK-TS-009 | Produkcijski recheck. | Ostaje odloženo do posebne odluke poslije V1. |
| **MED-I4B** | Finalni namjenski vizuelni resursi kategorija i MF placeholder. | DEFERRED / NON-BLOCKING PROJECT ASSET WORK. Fallback resolver je završen. | Odloženo. Nije funkcionalni blocker. | KK-IR-001; KK-TS-005; KK-TS-009 | MED closeout. | Isporuka vizuela po posebnom nalogu. |
| **cultural_media cleanup** | Čišćenje zastarjelih `cultural_media` kolona. | DEFERRED / NON-BLOCKING. | Odloženo. Nema migracije u MED closeout-u. | KK-IR-001 | MED. | Posebna odluka. |
| **ADMIN-AUDIT-02** | Test gap administracije. | NON-BLOCKING. Nije KK-RG oznaka. | Odloženo / non-blocking. | KK-IR-001 v1.0.25 | V1 closeout. | Ostaje non-blocking dok se posebno ne naloži. |
| **ADMIN-AUDIT-04** | Prazan leftover `admin/media` direktorijum. | LOW / NON-BLOCKING. | Odloženo / non-blocking. | KK-IR-001 v1.0.25 | MED-I5. | Ostaje non-blocking. |
| **KK-PDF-MODERATOR** | Javni PDF moderatorskog uputstva nije zamijenjen. | Izvor nove verzije postoji; zamjena samo uz odobrenje vlasnika. | Odloženo. PDF i dalje opisuje raniji generator i ranije odgađanje. | [Moderator-uputstvo-izvor.md](Moderator-uputstvo-izvor.md) | Lokalni skup CR-005–CR-010. | Vlasnik odobrava zamjenu PDF-a poslije stabilizacije lokalnog skupa. |
| **KK-SEC-001** | Ojačavanje provisioning-a administratorskih naloga. | Zaseban sigurnosni talas prije Kalendara kulture. | **Produkcijski prihvaćen 29.12.2026.** Deploy `c1708509728bdf2d041741912fb1dc6f0c11c4c3`. Rotirane lozinke oba relevantna naloga, ID 22 i ID 13. Demo nalozi nijesu pronađeni. Ciljano poništene sesije i remember-me tokeni. Uspješna ponovna prijava. Git istorija nije prepravljana. | [kk-sec-001-admin-seeders.md](kk-sec-001-admin-seeders.md); PR #111; commit `368b41b20752bf7bebb1fa9589acbcb1ef401de3` | Nije dio CR-012. Lokalni KK skup čuva ovu korekciju. | Nema preostalog produkcijskog koraka za KK-SEC-001. Git istorija ostaje neprepravljena po odluci vlasnika. |
| **V1-HEAD-PROD** | Produkcijski deploy istorijskog V1 HEAD-a `4595a14`. | V1 closeout: COMMITTED/PUSHED; production deploy NOT CONFIRMED. | Istorijski otvoren status closeout-a. Trenutni `main` je `3a9793e`. | KK-FR-001; KK-IR-001 | Produkcijska evidencija. | Ne tretirati kao novi razvoj. Pri produkcijskom prihvatanju lokalnog skupa posebno evidentirati stvarni produkcijski HEAD. |

### F. Završna integracija, regresija i produkcijsko prihvatanje

| Oznaka | Opis | Poslovna odluka | Stvarni status | Referenca | Zavisnosti | Preostali korak |
| --- | --- | --- | --- | --- | --- | --- |
| **KK-INT-PROD** | Završna integracija lokalnog skupa na `main`, regresija i produkcijsko prihvatanje. | Nijedan CR-005–CR-020 nije na `main` niti u produkciji. Formalno zatvaranje slijedi poslije prihvatanja. CR-012, CR-013, CR-014, CR-015, CR-016, CR-017, CR-018, CR-019 i CR-020 ostaju In Progress do produkcionog prihvatanja. KK-AUTH-EDITOR-SUBMIT je lokalno validiran i čeka isti talas. CR-008-NALAZ-OTKAZAN je lokalno implementiran, tehnički prihvaćen i lokalno commitovan i čeka isti talas. KK-BUG-001 je lokalno korigovan i lokalno validiran za događaje i manifestacije. KK-AUTH-MF-SUBMIT je lokalno implementiran, prihvaćen i lokalno commitovan i čeka isti talas. KK-COVER-IMAGE-PRESENTATION je lokalno implementiran, prihvaćen i lokalno commitovan i čeka isti talas. CR-015 je lokalno implementiran, praktično potvrđen i lokalno commitovan i čeka isti talas. CR-016 je lokalno implementiran, praktično potvrđen 2/2 i lokalno commitovan i čeka isti talas. CR-017 je lokalno implementiran, praktično potvrđen 4/4 i lokalno commitovan i čeka isti talas. CR-018 je lokalno implementiran, praktično potvrđen 3/3 i lokalno commitovan i čeka isti talas. CR-019 je lokalno implementiran, praktično potvrđen i lokalno commitovan i čeka isti talas. CR-020 je lokalno implementiran, praktično potvrđen i lokalno commitovan i čeka isti talas. KK-BUG-001 ostaje produkcijski otvoren. KK-SEC-001 je produkcijski prihvaćen 29.12.2026. i sačuvan u lokalnoj integraciji. Vlasnik je 29.12.2026 potvrdio da na produkciji nema stvarnih događaja. | **Lokalna integracija pripremljena i tehnički validirana 29.12.2026.** Grana `integrate/kk-cr-005-020`, merge `c754a803301dd95b68e269995f64e447d1cee040`. Osnova `origin/main` `c1708509728bdf2d041741912fb1dc6f0c11c4c3`. KK lanac do `12a44fd768b7f481d39c7fe83ec170b72fb0d0db`. Vite build PASS. KK kolekcija 1421/1421 PASS, 8813 asercija. Puna regresija 4530 testova, 4482 PASS, 24 failed, 8 errors, 16 skipped, 53198 asercija. Nema novih neuspjeha u odnosu na validirani sigurnosni baseline. Nije pushovano. Nije spojeno na `main`. Nije produkcija. | CR registar; [cultural-calendar.md](cultural-calendar.md); [deployment-and-cron.md](deployment-and-cron.md); Git istorija lokalnih KK commitova | Backup i migracije CR-005, CR-008, CR-010, CR-012, CR-017 i CR-020. KK-UX-NAV je prihvaćen bez dodatne praktične provjere običnog registrovanog korisnika; ta prijava nije PASS. KK-PROD-TEST-DATA i KK-PROD-ARCHIVE. | Push, merge na `main`, produkcijski deploy, produkcijske migracije i prihvatanje. U završnoj kontrolnoj listi deploy-a: produkcijska provjera `public/storage` i eventualno uspostavljanje linka uz odobrenje; provjera dostupnosti GD sa podrškom za JPEG, PNG i WebP; jednokratna kontrolisana sanacija testnih podataka; završna provjera automatskog arhiviranja. Bez ovog koraka nijedan lokalni CR se ne zatvara. |
| **KK-PROD-TEST-DATA** | Jednokratna kontrolisana sanacija testnih podataka Kalendara kulture na produkciji. | Vlasnik je 29.12.2026 potvrdio da na produkciji nema stvarnih događaja. Nije Change Request. | **Nije izvršeno.** Nema inventara, backupa ni brisanja. | [deployment-and-cron.md](deployment-and-cron.md) | Produkcijski deploy i migracije lokalnog skupa. Posebno odobrenje vlasnika. | Prije uklanjanja: READ-ONLY inventar, provjera zavisnosti, backup i posebno odobrenje vlasnika. Manifestacije uklanjati samo uz posebnu potvrdu. Sačuvati korisnike, organizatore, ovlašćenja, kataloge i ostale module. |
| **KK-PROD-ARCHIVE** | Završna produkcijska provjera automatskog arhiviranja završenih događaja. | Postojeće lifecycle pravilo. Nije Change Request. | **Nije izvršeno.** Produkcija nije provjeravana. | [deployment-and-cron.md](deployment-and-cron.md); `cultural-calendar:process-event-lifecycle` | Produkcijski deploy. Cron lifecycle komande. | Na produkciji potvrditi da se završeni objavljeni ili otkazani događaji bez preostalih planiranih ili odgođenih održavanja automatski arhiviraju, da nijesu na naslovnoj i da su u arhivi. |

### G. Pregledano i nije ponovo otvoreno

| Oznaka | Razlog izostavljanja iz otvorenog razvoja |
| --- | --- |
| CR-001, CR-002, CR-003, CR-004A, CR-004B | Implemented. V1. |
| V1 Faze 0–8, MED closeout, Faza 6A/6B, Faza 7, Faza 8 | CLOSED / COMPLETE. |
| KK-BUG-002 | READ-ONLY audit 2026-12-16: padajući meni svih moderatora na formama kreiranja ne postoji; `organizer_id` se veže serverski. Nije evidentiran kao otvoren propust. |
| KK-PROVJERA-MF-NASLOVNA | Provjera je izvršena. Prikaz nije bio implementiran i vođen je kao CR-014. CR-014 je lokalno validiran i commitovan. |
| KK-PROVJERA-GOST | Lokalno riješen kroz CR-015. Vlasnik je potvrdio praktičnu provjeru javnog pristupa bez prijave: PASS. |
| KK-BUG-004, izvorni opis | Klik običnog korisnika i lista ispod kalendara ostaju usvojeno FS ponašanje §5.3.2. Kasniji opis indikatora pokriva CR-011. |
| 54 BASELINE FAIL | Istorijski skup van KK obuhvata, potvrđen na `3a9793e`. Na aktuelnom `origin/main` poslije KK-SEC-001 validirani sigurnosni baseline ima 39 neuspješnih identiteta, 31 failed i 8 errors. Na lokalnoj KK integraciji ostaje 32 ista identiteta i uzroka. Sedam baseline padova zbog nedostajućeg Vite manifesta nije ponovljeno jer je integracioni build izvršen. Nijedan nije test Kalendara kulture. |
| CR-012-BRISANJE-ODOBRENJE | Provjera je završena 28.12.2026. Propust nije potvrđen. Nedostatak brisanja događaja na odobrenju sa isteklim održavanjima odgovara postojećim CR-012 pravilima odbijanja i pravilima brisanja. Vlasnik je prihvatio postojeće ponašanje. Nije Change Request. Ne vodi se kao otvoreni zadatak. |

### H. Preporučeni redoslijed preostalog rada

1. Paket CR-005–CR-020 je zatvoren. Nema otvorenog razvojnog zahtjeva Kalendara kulture. Odložene stavke iz odjeljka E pokreću se samo po odluci vlasnika.

Istorijski redoslijed od 29.12.2026:

1. KK-INT-PROD: lokalna integracija je tehnički validirana 29.12.2026. na `integrate/kk-cr-005-020`. Preostaju push, merge na `main`, produkcijski deploy, produkcijske migracije i prihvatanje, samo uz odluku vlasnika. KK-SEC-001 je produkcijski prihvaćen 29.12.2026. Vlasnik je 29.12.2026 potvrdio da na produkciji nema stvarnih događaja. KK-PROD-TEST-DATA: jednokratna kontrolisana sanacija testnih podataka, tek poslije READ-ONLY inventara, provjere zavisnosti, backupa i posebnog odobrenja vlasnika. Manifestacije samo uz posebnu potvrdu. Sačuvati korisnike, organizatore, ovlašćenja, kataloge i ostale module. KK-PROD-ARCHIVE: završna produkcijska provjera automatskog arhiviranja završenih događaja. Vlasnik je 29.12.2026 prihvatio KK-UX-NAV bez dodatne praktične provjere običnog registrovanog korisnika. Ta praktična prijava nije izvršena i nije PASS. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju CR-007 i CR-010. Preostali funkcionalni scenariji pokriveni su automatskim testovima. Neizvršene praktične provjere nijesu PASS. U završnoj kontrolnoj listi deploy-a: produkcijska provjera KK-BUG-001 / `public/storage` i eventualno uspostavljanje linka; provjera dostupnosti GD sa podrškom za JPEG, PNG i WebP u odgovarajućem PHP okruženju. CR-012, CR-013, KK-AUTH-EDITOR-SUBMIT, CR-008-NALAZ-OTKAZAN, CR-014, KK-AUTH-MF-SUBMIT, KK-COVER-IMAGE-PRESENTATION, CR-015, CR-016, CR-017, CR-018, CR-019 i CR-020 ostaju do tog prihvatanja. KK-BUG-001 ostaje produkcijski otvoren i nije zatvoren vizuelnom korekcijom. CR-018 je lokalno implementiran, praktično potvrđen 3/3 i lokalno commitovan. CR-019 je lokalno implementiran, praktično potvrđen i lokalno commitovan. CR-020 je lokalno implementiran, praktično potvrđen i lokalno commitovan. CR-012-BRISANJE-ODOBRENJE nije otvoreni zadatak: provjera je završena, propust nije potvrđen i vlasnik je prihvatio postojeće ponašanje.

---

## Tematska dokumentacija (počni ovdje)

### Arhitektura i pregled

| Dokument | Sadržaj |
|----------|---------|
| [architecture-overview.md](architecture-overview.md) | Tech stack, slojevi, integracije |
| [modules-and-routes.md](modules-and-routes.md) | Moduli, rute, kontroleri |
| [database-entities.md](database-entities.md) | Modeli, relacije, statusi |
| [business-rules.md](business-rules.md) | Poslovna pravila (adresa, bodovi, dokumenti) |

### Sigurnost i pristup

| Dokument | Sadržaj |
|----------|---------|
| [roles-and-permissions.md](roles-and-permissions.md) | Uloge, middleware, matrica pristupa |
| [authentication-and-registration.md](authentication-and-registration.md) | Login, registracija, verifikacija |
| [jmb-encryption.md](jmb-encryption.md) | JMB/JMBG enkripcija, lookup, plaintext retirement closeout, produkcijska evidencija |

### Moduli

| Dokument | Sadržaj |
|----------|---------|
| [application-lifecycle.md](application-lifecycle.md) | Cijeli tok prijave na konkurs |
| [document-library-and-mega.md](document-library-and-mega.md) | Upload, MEGA, kvota, istek |
| [cultural-calendar.md](cultural-calendar.md) | Događaji, newsletter, kk_admin |
| [cultural-calendar-test-checklist.md](cultural-calendar-test-checklist.md) | Checklista prije objave |
| [kk-production-close-20261230.md](kk-production-close-20261230.md) | Završno produkcijsko prihvatanje CR-005–CR-020 |

### Operativa

| Dokument | Sadržaj |
|----------|---------|
| [environment-variables.md](environment-variables.md) | Env varijable |
| [deployment-and-cron.md](deployment-and-cron.md) | Plesk, cron, Artisan komande |
| [stubs-and-future-modules.md](stubs-and-future-modules.md) | Nije implementirano / planirano |

### Korisnici (ne-tehnički)

| Dokument | Sadržaj |
|----------|---------|
| [../UPUTSTVO_ZENSKO_PREDUZETNISTVO.md](../UPUTSTVO_ZENSKO_PREDUZETNISTVO.md) | Uputstvo za podnosioce |

### Operativni zapisi (istorija deploya / incidenti)

Indeks: [README.md](README.md) — Plesk, MEGA setup, cleanup, code review izvještaji.

---

## Meta-dokumenti

| Fajl | Namjena |
|------|---------|
| [project-conventions.md](project-conventions.md) | Pravila održavanja dokumentacije |
| [../METHODOLOGY.md](../METHODOLOGY.md) | Metodologija dokumentacije Digital Kotora |
| [../reference/Digital-Kotor-Documentation-Standard.md](../reference/Digital-Kotor-Documentation-Standard.md) | DK-DS-001 — Documentation Standard v1 |
| [project-todo.md](project-todo.md) | Otvoreni zadaci |
| [project-done.md](project-done.md) | Završeno |
| [handoff-new-chat.md](handoff-new-chat.md) | Uputstvo za novog agenta |

---

## Sljedeći koraci (prioritet)

Vidi [project-todo.md](project-todo.md) za platformski spisak. Otvoreni, odloženi i djelimično validirani zadaci Kalendara kulture vode se u odjeljku iznad. **Redoslijed tima:**

1. **e-Plaćanje** — trenutni razvojni prioritet. Aplikacioni kod se razvija lokalno; produkcioni deploy aplikacionog koda nije odobren.
2. **Kalendar kulture** — paket CR-005–CR-020 produkcijski je prihvaćen 30.12.2026. Preostale odložene stavke su u evidenciji Kalendara kulture u ovom dokumentu.
3. **Konkurs za mlade u preduzetništvu** (`omladinsko`) — odložen za sada
4. **Tenderi** — stub / future module (namespace nije usvojen)
5. Uputstva za Predsjednika i članove komisije (dokumentacija)
6. Dogovor sa drugim administratorom o **feature branch** strategiji
7. Čišćenje `evaluator` / `/evaluations` **nakon** završetka tekućeg konkursa
8. Dopuniti `.env.example` sa `MEGA_*` i `NODE_BINARY` (kad se traži izmjena koda)
