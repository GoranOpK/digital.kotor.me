# Kalendar kulturnih događaja

**Poslednje ažuriranje:** 2026-12-31

**CR-021 produkcijski prihvaćen 31.12.2026, status Closed:** automatsko arhiviranje manifestacija sa automatskim periodom. Završeni javni događaji ostaju u programu. Javni period i odluka o arhiviranju su odvojeni. Interno čekanje ne produžava javni period. Arhiviranje je konačno. Događaj povezan sa arhiviranom manifestacijom ne može biti objavljen dok Urednik ne riješi vezu. Integracija kroz PR #116, produkcijski commit `0e8c4522a91b46fe78309c0325596e327b2bda67`. KK kolekcija nad konačnom verzijom: 1518/1518 PASS, 10055 asercija. Konkurentni MySQL testovi: 60/60 PASS, 588 asercija. Produkcijska tabela manifestacija prije deploya: 0 zapisa. Deploy uspješan. Vlasnik je potvrdio da naslovna strana, javni spisak manifestacija i urednički pregled rade. Detaljni scenariji arhiviranja provjereni su lokalno, bez kreiranja testnih podataka na produkciji. Detalj: `cr-021-automatic-manifestation-archive.md`.

**KK-SEC-002 (30.12.2026):** Moderator povezuje, uklanja i premješta samo događaje aktivnog organizatora u manifestacijama istog organizatora. Mješovitim vezama upravlja urednik, a postojeće veze ostaju netaknute. Dok manifestacija ima povezan tuđi događaj u statusu Nacrt ili Na odobrenju, njen period mijenja samo urednik. Vlasnik je 30.12.2026 formalno prihvatio KK-SEC-002 na produkciji (PR #114, `6dcfa3261f425d91f5606f7e424a486082bf818c`). Namjenski testovi 83/83 PASS, 1148 asercija (39 autorizacionih, 19 za zaštitu perioda i 25 konkurentnih MySQL). Planirana regresija prije dopune o periodu 232/232 PASS, 1920 asercija. Lokalna validacija KK kolekcije 1504/1504 PASS, 9961 asercija. Lokalna provjera moderatorskog i uredničkog toka u pregledaču: PASS. Osnovni rad produkcije je potvrđen. Detaljne autorizacione praktične provjere izvršene su lokalno i nijesu ponovljene na produkciji. Zaseban nalaz o autorizaciji izmjene sadržaja i otkazivanja manifestacije ostaje otvoren. Detalji: [kk-sec-002-manifestation-link-authorization.md](kk-sec-002-manifestation-link-authorization.md).

**Važeće produkciono stanje od 30.12.2026:** vlasnik je izričito prihvatio paket CR-005–CR-020 i ti zahtjevi imaju status Closed. Paket je integrisan kroz PR #112 na `f35454202174b11b62865590f328eac655b206b9`, a KK-SEC-001 kroz PR #111. Svih sedam novih migracija izvršeno je u batchu 116. KK testovi: 1421/1421 PASS, 8813 asercija, bez novih regresija. Neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

- **KK-PROD-TEST-DATA:** Izvršeno i kontrolno validirano 30.12.2026: uklonjena 92 testna reda (13 legacy događaja, 17 događaja, 35 održavanja, 2 manifestacije, 2 medijska zapisa, 9 veza oznaka, 14 testnih newsletter zapisa) i dvije fizičke testne fotografije. Završna kontrola: 106 tabela, 92 korisnika, 4 konkursa, 35 prijava. Svih osam prethodno pauziranih zakazanih zadataka ponovo je aktivno. Nakon prvog pokušaja čišćenja vlasnik je prijavio nestanak svih podataka iz produkcione baze. Tačan uzrok nije utvrđen; naknadna provjera pokazala je `general_log = OFF` i `log_bin = OFF`. Baza je vraćena importom postojećeg backupa i provjerena, a vlasnik je praktično potvrdio funkcionalnost konkursa i Kalendara kulture. Ponovljeno čišćenje izvršeno je pojedinačnim ciljanim `DELETE` naredbama, uz međukontrole. Završna kontrola potvrdila je nepromijenjene kontrolne brojeve zaštićenih podataka i uklanjanje svih 92 odobrena testna reda.
- **KK-PROD-ARCHIVE:** Vlasnik je 30.12.2026 potvrdio uspješnu produkcijsku provjeru automatskog arhiviranja.
- **GD:** Vlasnik je potvrdio da GD na produkciji podržava JPEG, PNG i WebP.
- **KK-BUG-001:** Funkcionalni javni pristup uploadovanoj fotografiji na produkciji potvrdio je vlasnik 30.12.2026. Tehnički tip i odredište simboličkog linka nijesu potvrđeni, jer Tinker provjera nije dala upotrebljiv rezultat. Izostanak rezultata ne znači da je link neispravan.

**Lokalna integracija 29.12.2026 (istorijski zapis prije spajanja na `main`):** grana `integrate/kk-cr-005-020` spaja `origin/main` `c1708509728bdf2d041741912fb1dc6f0c11c4c3` i KK lanac do `12a44fd768b7f481d39c7fe83ec170b72fb0d0db`. Sačuvane su novije izmjene drugih modula i KK-SEC-001. Vite build PASS. KK kolekcija nad `opstinakotor_digital_testing`, uz procesno učitan GD: 1421/1421 PASS, 8813 asercija, 0 failed, 0 skipped. Puna regresija: 4530 testova, 4482 PASS, 24 failed, 8 errors, 16 skipped, 53198 asercija. Nema novih neuspjeha u odnosu na validirani sigurnosni baseline.

**Produkcijska sanacija i arhiviranje (istorijski plan od 29.12.2026, završeno 30.12.2026):** vlasnik je 29.12.2026 potvrdio da na produkciji nema stvarnih događaja. KK-PROD-TEST-DATA je jednokratna kontrolisana sanacija testnih podataka. Prije uklanjanja: READ-ONLY inventar, provjera zavisnosti, backup i posebno odobrenje vlasnika. Manifestacije samo uz posebnu potvrdu. Sačuvati korisnike, organizatore, ovlašćenja, kataloge i ostale module. KK-PROD-ARCHIVE je završna produkcijska provjera automatskog arhiviranja završenih događaja.

**KK-SEC-001 produkcijski prihvaćen 29.12.2026:** deploy `c1708509`. Rotirane lozinke oba relevantna administratorska naloga. Demo nalozi nijesu pronađeni. Ciljano poništene sesije i remember-me tokeni. Uspješna ponovna prijava. Git istorija nije prepravljana. Detalj: `kk-sec-001-admin-seeders.md`.

**Lokalna ispravka KK testova, u produkciji od 30.12.2026:** na `fix/kk-baseline-time-dependent-tests` usklađeni su vremenski zavisni fixture-i i zastarjeli PHASE 6B test sa CR-014. Poslovna logika nije mijenjana. Sedam GD testova preskače se dok GD nije učitan; procesno učitavanje bez izmjene `php.ini` ih izvršava. Završni rezultat KK kolekcije nad `opstinakotor_digital_testing`, uz procesno učitan GD: 1421/1421 PASS, 8813 asercija, 0 failed, 0 skipped.
**CR-020 lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** objava sa odabranim isticanjem više se ne blokira zbog popunjenog limita. Svi podobni kandidati sa važećom uredničkom odlukom rangiraju se zajedno. Prva tri su istaknuta, ostali na čekanju. `featured` ostaje jedini izvor javnog isticanja. Završna dopuna: na događaju na odobrenju sa otvorenim predlogom Urednik bira Odobri sa isticanjem ili Odobri bez isticanja. Namjenski 11/11 PASS, 88 asercija. Povezana regresija 189/189 PASS, 1544 asercije. Obje lokalne migracije uspješne. Vlasnik je 29.12.2026 potvrdio praktičnu validaciju: sva četiri završna scenarija PASS. CR-019 javni prikaz ostaje. Detalj: `cr-020-featured-waiting-queue.md`.
**CR-019 lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** istaknuti i naredni događaji na naslovnoj koriste zajedničku kompaktnu horizontalnu karticu. Fotografija 96 × 96 px, `object-fit: contain`. Kartica ne prikazuje opis. Prazno stanje istaknutih je tekstualno. Namjenski 7/7 PASS, 83 asercije. Povezana regresija 72 PASS, 527 asercija. Vlasnik je 28.12.2026 potvrdio praktičnu validaciju: vizuelni prikaz i navigacija — PASS. Detalj: `cr-019-homepage-event-cards.md`.
**CR-018 lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** forma izmjene nacrta za Urednika i Moderatora ima redosljed podaci događaja, vrijeme održavanja, isticanje, upravljanje nacrtom. Slanje i objava čuvaju trenutne izmjene bez obaveznog prethodnog čuvanja. Ovlašćeno brisanje uredničkog nacrta stoji u istoj kartici kao „Obriši nacrt“. Namjenski 12/12 PASS, 144 asercije. Povezana regresija 192/192 PASS, 1622 asercije. Vizuelna dorada: relevantni testovi 53/53 PASS, 530 asercija. Vlasnik je 28.12.2026 potvrdio praktičnu validaciju U1, U2 i M1: 3/3 PASS. Detalj: `cr-018-draft-edit-workflow.md`.
**CR-017 lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** geografski registar lokacija pomoću Leaflet/OpenStreetMap. Koordinate postojećih lokacija su opcione. Urednik bira marker. Posjetilac koristi Google Maps navigaciju. Automatska pretraga adresa nije u obuhvatu prve verzije. Namjenski 13/13 PASS, 92 asercije. Povezana regresija 70/70 PASS, 554 asercije. Vite build PASS. Vlasnik je 28.12.2026 potvrdio praktičnu validaciju 4/4 PASS. Detalj: `cr-017-location-map.md`.
**CR-016 lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** moderatorska forma novog događaja ima „Otkaži“, „Sačuvaj nacrt“ i „Pošalji na odobrenje“. Slanje sa forme kreiranja čuva događaj i sva održavanja i odmah šalje Uredniku. Moderator nema direktnu objavu. Vlasnik je potvrdio praktičnu validaciju 2/2 PASS. HTTP 13/13 PASS, 114 asercija; konkurentni 2/2 PASS, 28 asercija; povezana regresija 147/147 PASS, 1315 asercija. Detalj: `cr-016-moderator-direct-submit.md`.
**CR-015 lokalno implementiran, tehnički validiran, praktično potvrđen i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** gost bez prijave pregleda javni portal. Javne GET rute izdvojene su iz obavezne autentifikacije. Zaštićene radnje ostaju. Vlasnik je potvrdio praktičnu provjeru javnog pristupa bez prijave: PASS. Namjenski 7/7 PASS, 103 asercije; povezana regresija 167/167 PASS, 1425 asercija. Desktop i mobilni prikaz gosta preglednički potvrđeni. Prava običnog registrovanog korisnika potvrđena automatskim testovima, bez praktične prijave. KK-PROVJERA-GOST riješen kroz CR-015. Detalj: `cr-015-guest-public-access.md`.
**KK-COVER-IMAGE-PRESENTATION lokalno implementiran, prihvaćen i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** vlasnik je prihvatio ujednačeni prikaz naslovnih fotografija događaja i manifestacija. Detalji: okvir 440 × 330 px, odnos 4:3, proporcionalan mobilni prikaz, cijela fotografija bez deformacije i odsijecanja. Kartice zadržavaju postojeće dimenzije. Povezani UI testovi 53/53 PASS. `CulturalPublicFallbackImageTest` 11/11 PASS, 60 asercija. Vertikalna uploadovana fotografija nije bila dostupna. Nije KK-BUG-001. KK-BUG-001: vlasnik je 30.12.2026 potvrdio funkcionalni javni pristup uploadovanoj fotografiji na produkciji; tehnički tip i odredište simboličkog linka nijesu potvrđeni. Detalj: `kk-cover-image-presentation.md`.
**KK-AUTH-MF-SUBMIT lokalno implementiran, prihvaćen i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** Urednik ne vidi i ne može izvršiti „Pošalji na odobrenje“ za Manifestaciju. Slanje izvršava isključivo Moderator sa aktivnim ovlašćenjem za Organizatora Manifestacije. Urednička direktna objava i odlučivanje ostaju. Namjenski 8/8 PASS, 108 asercija; povezana regresija 129/129 PASS, 1008 asercija. Vlasnik je 2026-12-25 praktično potvrdio urednički prikaz i uspješnu direktnu objavu platformske Manifestacije. Moderatorsko slanje i serverska autorizacija evidentirani su kao automatski provjereni. Detalj: `kk-auth-mf-submit.md`.
**CR-014 lokalno implementiran, validiran i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** početna stranica prikazuje najviše tri objavljene manifestacije u toku ili predstojeće, ispod statistika i iznad kalendara i istaknutih događaja. Period koristi CR-005. Vlasnik je prihvatio kompaktan horizontalni prikaz. Praktična provjera uploadovane naslovne fotografije manifestacije: PASS. Završni testovi 6/6 PASS, 73 asercije. Povezana regresija 47/47 PASS. Detalj: `cr-014-homepage-manifestations.md`.
**Izvor u kodu:** `CulturalCalendarController`, `CulturalPublicEventQuery`, `CulturalEventEntry` / `CulturalOccurrence`; editorial: `CulturalEventEntryController`; Newsletter: `SendCulturalCalendarNewsletter`, `SendCulturalCalendarPriorityNewsletter` (legacy weekly command ostaje na disku, runtime slanje isključeno)
**Tip dokumenta:** Technical Overview trenutne implementacije

**CR-005 lokalno validiran, produkcijski prihvaćen 30.12.2026:** manifestacija može imati ručni `period_start`/`period_end`. Oba null zadržavaju izvedeni period. Lokalna validacija: tehnički 77/77 PASS, konkurencija 4/4 PASS, poslovno 17/17 PASS. Detalj i rollback: `cr-005-manifestation-period.md`.

**KK-BUG-003 i CR-006 lokalno commitovani, produkcijski prihvaćeni 30.12.2026:** ovlašćeni moderator na naslovnom kalendaru otvara dijalog datuma. Datum stoji samo u naslovu dijaloga. Broj na datumu ostaje broj javno vidljivih događaja sa održavanjem tog dana, uključujući događaje koji pripadaju manifestaciji. CR-006 stavlja održavanja na istu moderatorsku formu za kreiranje događaja. Forma novog događaja prikazuje tabelu i modal. CR-016 dodaje „Pošalji na odobrenje“ pored „Otkaži“ i „Sačuvaj nacrt“. Detalj: `kk-bug-003-calendar-create.md`.

**Istorijski V1 baseline:** V1 je COMPLETE i prihvaćen za closeout. Javni i urednički runtime čitaju kanonski model (`CulturalEventEntry` + `CulturalOccurrence`). V1 tehnička verifikacija je PASS. Završna V1 regresija je GREEN (1286 testova, 6224 asercije, 0 neuspjelih, 12 preskočenih). MED je zatvoren. Legacy `CulturalEvent` ostaje fizički, bez runtime upotrebe. HEAD `4595a14` je istorijska referenca tog closeout-a, ne trenutna grana.

**Produkciono stanje 29.12.2026 (istorijski):** V1 baseline plus KK-SEC-001, deployovan i prihvaćen 29.12.2026. na `c1708509`. CR-005, CR-006, KK-BUG-003, KK-BUG-005, KK-UX-NAV, CR-007, CR-009, CR-010 i ostali lokalni KK zahtjevi do CR-020 nijesu produkciono implementirani.

**Izvorni commitovi (istorijski):** CR-005 na `658bfc5da32d48251e2a1ff751bc1b01c77a9e8d`. KK-BUG-003, KK-BUG-005, CR-006 i KK-UX-NAV na `37968373a75d3f117d55ab97a70892a3e6cb6491`. CR-007 na `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb`. CR-010 na `7fd0c1a870b164717a339f356d938851d9c80503`. CR-009 je lokalno commitovan na grani `feature/kk-cr-009-direct-publish`. CR-008 je lokalno commitovan na grani `feature/kk-cr-008-featured-proposal`. CR-011 je lokalno commitovan na grani `feature/kk-cr-011-editor-pending-inbox`. CR-012 je lokalno commitovan ovim odobrenim lokalnim commitom na grani `feature/kk-cr-012-reject-expired-events`. CR-013 je lokalno commitovan ovim odobrenim lokalnim commitom na grani `feature/kk-cr-013-occurrence-expiry-guard`. KK-AUTH-EDITOR-SUBMIT je lokalno commitovan ovim odobrenim lokalnim commitom na grani `fix/kk-editor-moderator-submit-authorization`. CR-008-NALAZ-OTKAZAN je lokalno commitovan ovim odobrenim lokalnim commitom na grani `fix/kk-cancelled-event-featured-guard`. CR-014 je lokalno commitovan ovim odobrenim lokalnim commitom na grani `feature/kk-cr-014-homepage-manifestations`. KK-AUTH-MF-SUBMIT je lokalno commitovan ovim odobrenim lokalnim commitom na grani `fix/kk-manifestation-submit-authorization`. KK-COVER-IMAGE-PRESENTATION je lokalno commitovan ovim odobrenim lokalnim commitom na grani `fix/kk-cover-image-presentation`. CR-015 je lokalno commitovan ovim odobrenim lokalnim commitom na grani `feature/kk-cr-015-guest-public-access`. Lokalni `main` je tada bio `3a9793e62b742152cac0816a3f65a5146947aa4d`.

**Validacija (istorijski zapis):** KK-BUG-003, KK-BUG-005, CR-006 i KK-UX-NAV. Praktično 20/20 PASS za provjereni poslovni obuhvat Moderatora i Urednika. Za KK-UX-NAV praktičan prikaz je Moderator, Urednik i gost; običan registrovani korisnik ima automatizovane testove, bez praktične prijave. Vlasnik je 29.12.2026 prihvatio KK-UX-NAV bez dodatne praktične provjere običnog registrovanog korisnika. Ta praktična prijava nije izvršena i nije PASS. Puna kolekcija: 4227 testova, 4150 PASS, 54 BASELINE FAIL, 23 preskočena, 48932 asercije, 0 novih regresija. CR-005 konkurencija 4/4 PASS. `npm run build` je prošao (vite 7.1.6; `app-Dc4-KvJO.css`, `app-BJN9wHLa.js`).

**CR-007 lokalno implementiran, tehnički validiran i lokalno commitovan kao `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb`, produkcijski prihvaćen 30.12.2026:** zajednički generator sa pregledom prije upisa, tačan broj održavanja, kreiranje i izmjena kod Moderatora i Urednika. Puna kolekcija: 4257 testova, 4180 PASS, 54 BASELINE FAIL, 23 preskočena, 49340 asercija. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju. Preostali funkcionalni scenariji pokriveni su automatskim testovima. Neizvršene praktične provjere nijesu PASS. Detalj: `cr-007-occurrence-generator.md`.

**CR-010 lokalno implementiran, tehnički validiran i lokalno commitovan kao `7fd0c1a870b164717a339f356d938851d9c80503`, produkcijski prihvaćen 30.12.2026:** zajednički modal odgađanja, isto Održavanje, jedna transakcija i kolona `lifecycle_version`. Završna tehnička kontrola 2026-12-23: 102/102 PASS, 623 asercije; puna kolekcija 4283 testa, 4206 PASS, 54 BASELINE FAIL, 23 preskočena, 49511 asercija. Vlasnik je praktično potvrdio ispravan rad kod Urednika i Moderatora i usvojeni vizuelni prikaz sekcija odgađanja i otkazivanja. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju. Preostali funkcionalni scenariji pokriveni su automatskim testovima. Potvrda pojedinačnih modala nije izvršena i nije PASS. Detalj: `cr-010-occurrence-postpone.md`.

**CR-008 lokalno implementiran, tehnički validiran, praktično potvrđen 13/13 i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** Urednik određuje isticanje prije objave; Moderator predlaže; javni prikaz čeka objavu, aktuelnost i najviše tri istaknuta događaja. Status Closed. Detalj: `cr-008-featured-proposal.md`.

**CR-008-NALAZ-OTKAZAN lokalno implementiran, tehnički prihvaćen i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** otkazan događaj je istorijski zapis. Urednik ne prihvata i ne odbija predlog isticanja otkazanog događaja i ne određuje njegovo isticanje. Provjera se ponavlja nakon zaključavanja. Istorija predloga ostaje. CR-011 zbir i filtrirana lista ne uključuju predloge o kojima se više ne može odlučivati. Namjenski 10/10 PASS, 157 asercija; povezana regresija 151/151 PASS, 893 asercije. Vlasnik je 2026-12-25 prihvatio tehničku validaciju bez dodatne praktične provjere, jer korekcija ne mijenja postojeći korisnički tok. Praktična validacija nije izvršena i nije evidentirana kao PASS. CR-008 obuhvat 13/13 nije ponovo otvoren. Detalj: `cr-008-nalaz-otkazan.md`.

**CR-012 lokalno implementiran, tehnički validiran, praktično potvrđen 5/5 i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** Urednik može konačno odbiti događaj na odobrenju kojem su istekla ili otkazana sva relevantna održavanja. Status Odbijen nije javan. Tehnička validacija 19/19 PASS, 163 asercije; povezana regresija 124/124 PASS, 585 asercija. Migracija lokalne aplikacione baze uspješna. Vlasnik je 2026-12-25 potvrdio praktičnu poslovnu validaciju 5/5. Status Closed. Detalj: `cr-012-reject-expired-events.md`.

**CR-013 lokalno implementiran, tehnički validiran, praktično potvrđen 3/3 i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** Urednik i Moderator ne mogu kreirati, pomjeriti ni ponovo zakazati istekli termin. Slanje na odobrenje i direktna objava zahtijevaju najmanje jedno planirano održavanje koje je u toku ili predstoji. Tehnička validacija 12/12 PASS, 151 asercija; povezana regresija 203/203 PASS, 1471 asercija. Vlasnik je 2026-12-25 potvrdio praktičnu poslovnu validaciju 3/3. Preostali scenariji su automatski, a ne praktično provjereni. Status Closed. Detalj: `cr-013-occurrence-expiry-guard.md`.

**KK-AUTH-EDITOR-SUBMIT lokalno implementiran, tehnički validiran, praktično potvrđen 2/2 i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** Urednik ne vidi i ne može izvršiti „Pošalji na odobrenje“ za moderatorski nacrt. Slanje izvršava isključivo Moderator sa aktivnim ovlašćenjem za Organizatora Događaja. Urednička direktna objava i odlučivanje ostaju. Namjenski 7/7 PASS, 93 asercije; povezana regresija 385/385 PASS, 2307 asercija. Vlasnik je 2026-12-25 potvrdio praktičnu poslovnu validaciju 2/2. Detalj: `kk-auth-editor-submit.md`.

**CR-011 lokalno implementiran, tehnički validiran, praktično potvrđen 4/4 i lokalno commitovan, produkcijski prihvaćen 30.12.2026:** Urednik vidi ukupan broj predmeta koji čekaju postupanje. Cijeli red kategorije vodi na odgovarajuću filtriranu listu. Kontrolna tabla prikazuje i manifestacije na odobrenju i predloge isticanja. Tehnička validacija 10/10 PASS, 89 asercija; povezana regresija 47/47 PASS, 472 asercije. Desktop i mobilni prikaz preglednički potvrđeni. Status Closed. Detalj: `cr-011-editor-pending-inbox.md`.

**CR-009 lokalno implementiran, tehnički validiran, praktično potvrđen u obuhvatu „Sačuvaj nacrt“ i „Objavi događaj“, lokalno commitovan, produkcijski prihvaćen 30.12.2026:** urednička forma kreiranja ima „Otkaži“, „Sačuvaj nacrt“ i „Objavi događaj“. Poslije nacrta otvara se izmjena. Poslije objave otvara se objavljeni Događaj. Create, pripremljena Održavanja i objava su jedna transakcija. Token forme štiti od ponovljenog zahtjeva. Forma šalje tačno jedan `editor_action`. Moderator ostaje nepromijenjen. Poslije korekcije slanja: HTTP 15/15 PASS, 105 asercija; konkurencija 2/2 PASS, 25 asercija; povezani skup 129/129 PASS, 1011 asercija. Preglednički dokaz poslije korekcije: nacrt ID 17, objava ID 18, neuspješna objava bez djelimičnog zapisa, ponovno slanje ID 20. Vlasnik je 2026-12-24 potvrdio praktičan rad „Sačuvaj nacrt“ i „Objavi događaj“. Puna kolekcija prve tehničke validacije: 4296 testova, 4219 PASS, 54 BASELINE FAIL, 23 preskočena. Detalj: `cr-009-direct-publish.md`.

**Vizuelni standard modalnih prozora (obavezno, uvedeno 2026-12-23):** svi postojeći i budući modalni prozori Kalendara kulture kod Urednika i Moderatora koriste zajednički prikaz. Modal je centriran horizontalno i vertikalno u vidljivom prostoru preglednika. Naslov je lijevo. Dugme za zatvaranje, ako postoji, stoji gore desno. Unutrašnji razmaci, ivice, polja i vizuelni stil su zajednički. Dugmad za potvrdu i odustajanje stoje desno u donjem dijelu. Duži sadržaj skroluje unutar modala, bez izlaska iz vidljivog prostora. Mobilni prikaz prati širinu preglednika. Zajednički stil: `resources/views/cultural-calendar/partials/modal-standard-styles.blade.php`. Standard ne mijenja sadržaj, poslovnu logiku, ovlašćenja ni validacije. Detalj: KK-TS-004 §18.

Odlomci ispod koji opisuju flat `CulturalEvent` kao trenutni runtime, i tabela odstupanja sa statusom „Planirano“, istorijski su. Ne opisuju važeći model ni lokalni kod. Važeća pravila su KK-BM-001 v1.1.0 i KK-FS-001 v1.1.0.

---

## Namjena

Javni pregled kulturnih događaja Opštine Kotor: kalendar, lista događaja, arhiva, pregled po danu, newsletter pretplata.

---

## Ciljni poslovni model vs trenutna implementacija (terminologija)

**Ciljni poslovni model (BM / FS):**

* događaj ima jedno ili više **održavanja**;
* svako održavanje ima **termin** (datum i vrijeme) i može imati lokaciju, status i druga svojstva;
* **Termin** nije samostalan poslovni entitet.

**Trenutna implementacija V1:**

* nema zasebnog modela, tabele ni klase za održavanje događaja;
* polja `datum_od`, `datum_do`, `vrijeme`, `vrijeme_do` i `lokacija` (tekst) čuvaju se direktno na modelu `CulturalEvent`;
* jedan zapis događaja = jedan vremenski raspon + jedna tekstualna lokacija.

Ovo je implementaciono odstupanje od ciljnog modela, a ne greška Business Modela. Tehničko usklađivanje (nova tabela/model) zahtijeva zasebnu odluku i nije predmet ovog dokumenta.

---

## Poslovne uloge (Business Model) i trenutna implementacija

Business Model razlikuje sljedeće poslovne uloge:

* **Organizator** — nosilac sadržaja;
* **Moderator** (Moderator organizatora) — operativni korisnik Organizatora; **nije** Urednik;
* **Urednik** — odobrava Organizatore i sadržaj, te objavljuje događaje.

Funkcija **„Postani organizator“** usvojena je u Business Modelu: podnosilac zahtjeva nakon odobrenja Urednika automatski postaje prvi Moderator; naredne Moderatore predlažu postojeći Moderatori, a ovlašćenja dodjeljuje isključivo Urednik. **CURRENT:** Organizator, Moderator i „Postani organizator“ su **implementirani** (KK-TS-001 / KK-TS-010).

### Trenutna implementacija

U produkcijskom kodu urednička administracija događaja vezana je za tehničku ulogu `kk_admin` (poslovni **Urednik**). Organizator i Moderator su zasebne uloge/ovlašćenja, ne `kk_admin`.

---

## Rute (javne, bez obavezne prijave od CR-015)

| Putanja | Ime | Opis |
|---------|-----|------|
| `/kalendar-kulture` | `cultural-calendar.index` | Početna kalendara |
| `/kalendar-kulture/pregled-dogadjaja` | `cultural-calendar.events` | Lista događaja |
| `/kalendar-kulture/arhiva-dogadjaja` | `cultural-calendar.archive` | Arhiva |
| `/kalendar-kulture/dogadjaj/{event}` | `cultural-calendar.show` | Detalj događaja |
| `/kalendar-kulture/dan/{date}` | `cultural-calendar.day` | Stranica dana za gosta i običnog korisnika. Klik Moderatora i Urednika na kalendaru otvara dijalog, ne ovu rutu. Direktan poziv za `kk_admin` vodi na kreiranje događaja uz `datum`. |

**UI ponašanje (važeće):** u sekcijama **Pregled događaja**, **Arhiva događaja**, **Istaknuti događaji** i **Naredni događaji** kartice su klikabilne i otvaraju stranicu detalja događaja. Na naslovnoj, istaknuti i naredni događaji koriste zajedničku kompaktnu horizontalnu karticu (CR-019).

---

## Administracija (`kk_admin` / Urednik)

**CURRENT:** resource rute `/kalendar-kulture/kanonski-dogadjaji` → `cultural-event-entries.*`, kontroler `CulturalEventEntryController`.
Legacy `/kalendar-kulture/dogadjaji` / `cultural-events.*` / `CulturalEventController` **nijesu registrovani**.
KK-AUTH-EDITOR-SUBMIT: urednička ruta `cultural-event-entries.submit` odbija izvršenje. Slanje Događaja na odobrenje ostaje na moderatorskoj ruti.

`kk_admin` je ograničen na kalendar modul (`RestrictRoleModuleAccess`).

---

## Model `CulturalEvent` (ISTORIJSKI — nije current runtime)

**CURRENT runtime** = `CulturalEventEntry` + `CulturalOccurrence`. Odlomak ispod opisuje legacy flat model (B3 physical KEEP / runtime disabled). U okviru KK-PROD-TEST-DATA 30.12.2026 uklonjeno je 13 legacy događaja; fizički DROP tabele ostaje odložen.

### Statusi (`STATUSES`)

`draft`, `published`, `archived`, `cancelled`

### Kategorije (`CATEGORIES`)

Puni spisak u `app/Models/CulturalEvent.php` (uključujući i stavku `Nešto drugo`). Za test prije objave v. [cultural-calendar-test-checklist.md](cultural-calendar-test-checklist.md).

### Polja (sažetak)

Naslov, opis, vremenski raspon na događaju (`datum_od`, `datum_do`, `vrijeme`, opciono `vrijeme_do`), tekstualna `lokacija`, kategorija, status, `created_by` (user).

Nema zasebnog entiteta za **održavanje događaja**; termin (datum/vrijeme) i lokacija nisu modelovani kao svojstva održavanja već kao polja na `CulturalEvent` (vidi odstupanje u registru ispod).

### Naslovna fotografija

Sistem uvijek prikazuje jednu naslovnu fotografiju. Ako nije postavljena sopstvena slika, koristi se podrazumijevana fotografija kategorije (`CulturalEvent::imageUrl()`).

---

## Newsletter

Kanonske Artisan komande. Na produkciji: Laravel Toolkit Scheduled Tasks (direktni invoker). **Ne** dodavati `schedule:run` ako ti taskovi već postoje.

| Komanda | Produkcijski cron | Namjena |
|---------|-------------------|---------|
| `cultural-calendar:send-newsletter` | `0 */6 * * *` | Redovni `first_include` |
| `cultural-calendar:send-newsletter-priority` | `*/5 * * * *` | Prioritetne poslovno značajne izmjene |

Timezone rasporeda = `config('app.timezone')` (default **`Europe/Belgrade`**).

Legacy `cultural-calendar:send-weekly-newsletter` nije kanonski invoker; runtime slanje je isključeno. **Ne** zakazivati je u Plesku.

Kanonska pretplata: `NewsletterSubscription` na `User`. E-mail-only `NewsletterSubscriber` nije SSOT i nije produkcioni invoker.

Ovo je **Newsletter Kalendara kulture** (pretplata na `User` nalog Digital Kotor). Nije opšti Newsletter platforme. URI `/newsletter` ne uvodi drugi Newsletter proizvod. `/kalendar-kulture/newsletter` **nije** ruta (nema redirect).

HTTP rute (`routes/web.php`):

| Metoda | Putanja | Ime | Napomena |
|--------|---------|-----|----------|
| GET | `/newsletter` | `newsletter.settings` | Prikaz postavki (`auth`, `verified`) |
| POST | `/newsletter` | `newsletter.subscribe` | Aktivacija pretplate |
| PATCH | `/newsletter` | `newsletter.update` | Izmjena postojeće pretplate |
| POST | `/newsletter/odjava` | `newsletter.unsubscribe` | Odjava iz UI (sesija) |
| GET | `/newsletter/odjava/{token}` | `newsletter.unsubscribe.public.show` | Javna odjava (token; bez sesije) |
| POST | `/newsletter/odjava/{token}` | `newsletter.unsubscribe.public.consume` | Potvrda javne odjave |
| GET | `/newsletter/odjava-potvrda` | `newsletter.unsubscribe.public.done` | Potvrda nakon javne odjave |

---

# Odstupanja trenutne implementacije od usvojenog funkcionalnog modela

Važeći poslovni i funkcionalni model za CR-005, CR-006, KK-BUG-003, KK-BUG-005, KK-UX-NAV, CR-007, CR-009 i CR-010 je u KK-BM-001 v1.1.8 i KK-FS-001 v1.1.8. Cijeli paket CR-005–CR-020 je od 30.12.2026 u produkciji. CR-007 je lokalno u kodu, tehnički validiran i lokalno commitovan. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju CR-007. Preostali funkcionalni scenariji pokriveni su automatskim testovima. Neizvršene praktične provjere nijesu PASS. CR-010 je lokalno u kodu, tehnički validiran i lokalno commitovan. Vlasnik je praktično potvrdio ispravan rad CR-010 kod Urednika i Moderatora i usvojeni vizuelni prikaz sekcija odgađanja i otkazivanja. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju CR-010. Preostali funkcionalni scenariji pokriveni su automatskim testovima. Potvrda pojedinačnih modala nije izvršena i nije PASS. CR-009 je lokalno implementiran, tehnički validiran, praktično potvrđen za „Sačuvaj nacrt“ i „Objavi događaj“, lokalno commitovan i produkcijski prihvaćen 30.12.2026.

Tabela ispod je **istorijski registar** iz perioda prije kanonskog modela. Redovi koji kažu da manifestacije, održavanja, organizator ili odobrenje nijesu implementirani više nijesu važeći. Zadržani su kao istorija i ne smiju se čitati kao trenutni registar.

| Funkcionalnost | Business Model / Functional Specification | Trenutna implementacija | Status |
| -------------- | ----------------------------------------- | ----------------------- | ------ |
| Upravljanje događajima | Moderator → Urednik workflow. | `kk_admin` direktno upravlja svim događajima. | Planirano za implementaciju prije pune produkcije. |
| Postani organizator | Postoji: podnosilac → prvi Moderator nakon odobrenja Urednika. | Nije implementirano. | Planirano. |
| Dodavanje Moderatora | Postojeći Moderator predlaže; Urednik odobrava i dodjeljuje ovlašćenja; trajni audit zahtjeva. | Nije implementirano. | Planirano. |
| Status „Na odobrenju“ | Postoji. | Ne postoji. | Planirano. |
| Manifestacije | Poseban poslovni entitet. | Nije implementirano. | Planirano. |
| Automatsko arhiviranje | Događaji se automatski arhiviraju nakon završetka svih održavanja. | Portal prikazuje istekle `published` događaje u arhivi, ali status ostaje nepromijenjen. | Planirano usklađivanje. |
| Održavanje događaja (BM-06) | Događaj ima 1..N održavanja; svako ima termin (datum/vrijeme) i može imati lokaciju, status, ulaznice; ponavljanje generiše više održavanja. | Nema modela/tabele održavanja; `CulturalEvent` ima flat `datum_od`/`datum_do`/`vrijeme`/`vrijeme_do`/`lokacija`. Jedan događaj = jedan vremenski raspon + jedna tekst lokacija. | Planirano; tehničko usklađivanje zahtijeva zasebnu odluku (nije automatski predloženo). |
| Izmjene objavljenog događaja (FS 5.5) | Izmjene se čuvaju kao prijedlog; javno je vidljiva posljednja odobrena verzija do odluke Urednika; najviše jedan aktivan prijedlog po događaju. | `kk_admin` izmjenom direktno mijenja objavljeni zapis; nema prijedloga izmjena, verzionisanja ni odobravanja. | Planirano. |
| Kreiranje događaja (FS 5.5.3) | Moderator kreira događaj za svog Organizatora; može sačuvati nacrt ili poslati na odobrenje; nacrt nije javan; obavezna polja se validiraju prije slanja na odobrenje. | `kk_admin` kreira događaj direktno bez Organizatora, bez nacrta u smislu Moderator → Urednik toka i bez statusa „Na odobrenju“. | Planirano. |
| Uređivanje događaja (FS 5.5.4) | Tri scenarija: slobodno uređivanje nacrta; uređivanje dok čeka odobrenje do početka pregleda; zaključavanje tokom pregleda; objavljen događaj samo preko prijedloga izmjena. | `kk_admin` direktno uređuje zapis bez zaključavanja, bez razlikovanja nacrta / na odobrenju / prijedloga izmjena. | Planirano. |
| Slanje na odobrenje (FS 5.5.5) | Akcija „Pošalji na odobrenje“, validacija, status „Na odobrenju“, obavještavanje Urednika, mogućnost povlačenja do početka pregleda, interna napomena. | Nema toka slanja na odobrenje; `kk_admin` objavljuje ili upravlja statusom direktno bez zahtjeva, povlačenja i interne napomene. | Planirano. |
| Pregled i odobravanje (FS 5.5.6) | Pokretanje uredničkog pregleda, zaključavanje prijedloga, uređivanje od strane Urednika, odobri / vrati na doradu sa obaveznim razlogom, povrat odgovornosti Moderatoru, audit odluka; V1 bez trajnog odbijanja. | Nema uredničkog pregleda ni zaključavanja; `kk_admin` direktno upravlja statusom i sadržajem bez obaveznog razloga vraćanja i bez odvojenog audita uredničkih odluka. | Planirano. |
| Upravljanje organizatorima (FS 5.6) | Entitet Organizator; Moderatori kao operativni pristup uredničkom portalu; prvi Moderator = podnosilac; naredne predlažu Moderatori; ovlašćenja dodjeljuje Urednik; deaktivacija bez brisanja istorije; audit zahtjeva. | Nema entiteta Organizator ni Moderatorskog konteksta; `kk_admin` upravlja događajima bez pripadnosti Organizatoru. | Planirano. |
| Događaj bez registrovanog Organizatora (BR-045 / BR-052) | Izuzetak: Urednik kreira/objavljuje radi javnog interesa; naknadno povezivanje sa Organizatorom bez izmjene audita, istorije i javnih verzija. | Nema formalnog izuzetka ni toka naknadnog povezivanja; `kk_admin` kreira događaje bez Organizatora, ali bez usvojenog administrativnog povezivanja. | Planirano. |

---

## Povezani dokumenti

- [Business Model](../business-model/Business_Model_Kalendar_kulture_MASTER.md) — BM-01 Organizator, BM-02 Moderator, BM-03 Urednik, BM-06 Održavanje događaja
- [Functional Specification](../functional-specifications/Functional-Specification.md)
- [cultural-calendar-test-checklist.md](cultural-calendar-test-checklist.md) — checklista za testiranje prije objave
- [roles-and-permissions.md](roles-and-permissions.md)
- [deployment-and-cron.md](deployment-and-cron.md)
- [kk-production-close-20261230.md](kk-production-close-20261230.md)
