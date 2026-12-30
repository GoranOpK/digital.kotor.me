# CR-008 — Predlaganje i određivanje isticanja događaja

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-25
**Grana:** `feature/kk-cr-008-featured-proposal`
**Osnova:** `284d113cb56aa14cd94c68a496cece8c780ec20c`
**Normativno:** KK-BM-001 v1.1.11 BM-PK-43; KK-FS-001 v1.1.11 BR-381; KK-TS-003 v0.1.25; KK-TS-010 v1.0.28; KK-TS-009 v1.0.34; KK-TS-012 v1.0.11; KK-CR-REG-001 v0.26; KK-RG-001 v1.1.23 KEEP

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Izvršena nad izolovanom testnom bazom i, uz odobrenje vlasnika, nad lokalnom aplikacionom bazom |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom na grani `feature/kk-cr-008-featured-proposal`. Nije na `main` |
| Tehnička validacija | 123/123 PASS, 781 asercija |
| UI regresija | 66/66 PASS, 447 asercija |
| Praktična poslovna validacija | Vlasnik je potvrdio praktičnu poslovnu validaciju 13/13 |
| Terminološka korekcija | Preglednički potvrđena |
| Lokalna migracija | Uspješna |
| Završna ciljana provjera | `CulturalPatch063Phase2EditorialCreateTest` i `CulturalPatch063Phase4PublishedDirectEditTest`: 15/15 PASS, 153 asercije, nad `opstinakotor_digital_testing` |
| RG-001 | KEEP. TS12-EV-22–TS12-EV-25 ostaju tehnički identifikatori kataloga Evidencije aktivnosti |
| Preglednička provjera lokalne aplikacije | Izvršena na `http://127.0.0.1:8000` za usvojene naslove sekcija događaja |
| Produkcija | Nije implementirano. Nije formalno zatvoren |

Istorijski zapis od 2026-12-24 ostaje: tada je tehnička validacija bila izvršena, a praktična poslovna validacija nije bila izvršena. Migracija aplikacione baze tada nije bila izvršena bez dozvole vlasnika.

## Ponašanje

Kolona `featured` ostaje jedini izvor stvarnog isticanja. Moderatorski predlog čuva se odvojeno: status, željena vrijednost, predlagač, vrijeme predloga, donosilac odluke i vrijeme odluke.

Urednik na kreiranju i izmjeni vidi „Istakni događaj“. Nacrt može biti označen prije objave i ne zauzima javno mjesto. Javni prikaz zahtijeva objavu, aktuelnost i najviše tri istaknuta događaja.

Moderator na kreiranju i izmjeni nacrta ili događaja vraćenog na doradu može predložiti isticanje ili uklanjanje, povući predlog koji čeka odluku i ponovo podnijeti odbijeni predlog. Na odobrenju i objavljenom događaju vidi samo stanje. HTTP zahtjev sa `featured` se odbija. Čuvanje moderatorske izmjene ne mijenja `featured`.

Urednik prihvata ili odbija predlog na nacrtu nezavisno od slanja. Na događaju na odobrenju sa otvorenim predlogom odluka je objedinjena sa objavom (CR-020). Naknadna odluka na objavljenom događaju ostaje. Odbijanje ne mijenja osnovni status. Razlog odbijanja nije obavezan. Otvoreni predlog na događaju na odobrenju zahtijeva objedinjenu odluku prije objave. Vraćanje na doradu ne poništava predlog.

Ako bi objava sa isticanjem prešla limit, prikazuje se modal sa tekstom „Trenutno su istaknuta tri događaja. Novi događaj možete objaviti bez isticanja ili odustati i osloboditi jedno mjesto.“ Akcije su „Objavi bez isticanja“ i „Odustani“. Sistem ne skida tuđe isticanje. Limit je zaštićen MySQL `GET_LOCK` ključem `kk:cultural-featured-limit`.

CR-009 ostaje: „Sačuvaj nacrt“, „Objavi događaj“, „Otkaži“, `editor_action`, `create_form_token`, transakcija i čišćenje nerefencirane fotografije. Neuspješna objava zbog limita ne ostavlja djelimičan zapis.

Ponašanje otkazanog događaja nije mijenjano u obuhvatu CR-008 13/13.

**Odvojena evidencija, 2026-12-25:** serverska odluka o predlogu isticanja tada nije provjeravala status otkazanog događaja. CR-011 je taj nedostatak evidentirao i nije mijenjao CR-008.

**CR-008-NALAZ-OTKAZAN, 2026-12-25:** vlasnik je odobrio zasebnu lokalnu korekciju. Otkazan događaj je istorijski zapis. Urednička odluka o predlogu isticanja i uredničko isticanje otkazanog događaja se serverski odbijaju, uključujući ponovnu provjeru nakon zaključavanja. Istorija predloga ostaje. Vlasnik je prihvatio tehničku validaciju bez dodatne praktične provjere. Korekcija je lokalno commitovana. CR-008 obuhvat 13/13 nije ponovo otvoren. Detalj: `cr-008-nalaz-otkazan.md`.

Korisnički naslovi sekcija događaja, bez tehničkog termina Lifecycle: nacrt „Objavljivanje događaja“; na odobrenju „Odlučivanje o događaju“; objavljen „Upravljanje događajem“. Interni tehnički nazivi nijesu mijenjani.

## Šema

Aditivna migracija `2026_12_24_090000_add_featured_proposal_to_cultural_event_entries`:

* `featured_proposal_status`
* `featured_proposal_desired`
* `featured_proposed_by` / `featured_proposed_at`
* `featured_decision_by` / `featured_decision_at`

Postojeći redovi ostaju bez predloga. `featured` se ne dira.

## Activity Log

Lokalni katalog dopunjen je sa TS12-EV-22–TS12-EV-25. Produkcijski V1 katalog ostaje zamrznut.

## Testovi

Tehnička validacija: 123/123 PASS, 781 asercija. UI regresija poslije vizuelne korekcije: 66/66 PASS, 447 asercija. Završna ciljana provjera prije lokalnog commita: `CulturalPatch063Phase2EditorialCreateTest` i `CulturalPatch063Phase4PublishedDirectEditTest`, 15/15 PASS, 153 asercije, isključivo nad izolovanom lokalnom testnom bazom `opstinakotor_digital_testing`. Puna kolekcija nije ponovo pokretana. Poznatih 54 BASELINE FAIL testova nije dirano.

## Praktična poslovna validacija

Vlasnik je potvrdio praktičnu poslovnu validaciju CR-008: **13/13**. Status ostaje lokalni In Progress. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije na `main`. Nije produkcija. Nije formalno zatvoren. RG-001 = KEEP.

Preglednička provjera 2026-12-25 na lokalnoj aplikaciji: urednički nacrt prikazuje „Objavljivanje događaja“; urednička stranica na odobrenju prikazuje „Odlučivanje o događaju“; objavljena urednička stranica prikazuje „Upravljanje događajem“. Moderatorski nacrt prikazuje „Objavljivanje događaja“. Na tim ekranima korisniku se ne prikazuje riječ Lifecycle. Moderatorske stranice na odobrenju i objavljenog događaja nemaju uredničku sekciju odlučivanja ni upravljanja.
