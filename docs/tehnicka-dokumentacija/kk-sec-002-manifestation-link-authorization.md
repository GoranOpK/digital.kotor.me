# KK-SEC-002 — Autorizacija moderatorskog povezivanja događaja i manifestacija

**Datum:** 2026-12-30
**Status:** Produkcijski prihvaćeno 30.12.2026. Vlasnik je istog dana prethodno prihvatio lokalnu tehničku i praktičnu validaciju.
**Odluka:** Vlasnik je 30.12.2026. usvojio poslovna pravila, tehnički plan i naknadne dopune.
**Grana:** `fix/kk-sec-002-manifestation-link-authorization`, osnova `05218ae63009871099db164b479ec9099c775dae`.
**Integracija i produkcija:** commit `9300d7c0bac6f7a75d34ce53da8fc85439b01506` spojen je kroz PR #114. Produkcijski commit: `6dcfa3261f425d91f5606f7e424a486082bf818c`.
**Migracije:** Nema. Postojeći podaci se ne mijenjaju.
**Normativno:** KK-BM-001 v1.1.47 BM-MF-12, BM-MF-29–BM-MF-31; KK-FS-001 v1.1.47 BR-190, BR-193, BR-201, BR-393, BR-394; KK-TS-005 v0.1.17; KK-TS-010 v1.0.53; KK-RG-001 v1.1.57 UPDATE. Nije Change Request.

## 1. Propust prije korekcije

Moderatorske rute `cultural-moderator-manifestations.*` provjeravale su samo pripadnost ciljne manifestacije, i to prije transakcije. Zbog toga je moderator mogao:

- povezati, ukloniti i premjestiti događaj drugog organizatora ili događaj bez organizatora;
- premjestiti događaj iz tuđe ili platformske manifestacije, kao i iz manifestacije na odobrenju, otkazane ili arhivirane;
- povezati tuđe događaje pri kreiranju manifestacije direktnim slanjem `event_entry_ids`;
- vidjeti tuđe neobjavljene događaje i nazive tuđih manifestacija u spiskovima za izbor, kao i podatke već povezanih tuđih nejavnih događaja;
- iz različitih poruka zaključiti postojanje, status ili vezu tuđeg događaja, a kroz pregled rasporeda i period tuđe objavljene manifestacije.

## 2. Pravila

1. Moderator povezuje, uklanja i premješta samo događaje aktivnog organizatora u manifestacijama istog organizatora. Odlučuje `organizer_id`, bez obzira na autora zapisa.
2. Pri premještanju izvorna i odredišna manifestacija pripadaju aktivnom organizatoru.
3. Moderator smije premjestiti događaj samo iz manifestacije u statusu Nacrt, Vraćena na doradu ili Objavljena.
4. Već povezani tuđi događaji u statusu Objavljen ili Otkazan prikazuju se samo za pregled.
5. Ostali tuđi događaji ne prikazuju se pojedinačno. Njihov konflikt perioda daje opšte obavještenje da je potrebna intervencija urednika.
6. Postojeće mješovite veze ostaju netaknute. Urednik zadržava postojeće mogućnosti.
7. Pravilo zavisi od rute. Na moderatorskim rutama ograničenja važe i za urednički nalog sa moderatorskim ovlašćenjem.
8. Dopuna i završno preciziranje odobreni 30.12.2026: dok manifestacija ima povezan tuđi događaj u statusu Nacrt ili Na odobrenju, njen period mijenja samo urednik.

## 3. Implementacija

| Dio | Izmjena |
| --- | --- |
| `ModeratorManifestationLinkScope` | Provjerava pripadnost zapisa i moderatorsko ovlašćenje. Odbija sa `AuthorizationException`. |
| `ManifestationWriter` | Nove metode `createDraftAsModerator`, `linkEventAsModerator`, `unlinkEventAsModerator` i `moveEventAsModerator` dijele internu logiku sa postojećim metodama. Postojeće metode zadržavaju ponašanje za urednika. |
| `CulturalModeratorManifestationEventLinkRequest` | Autorizuje ciljnu manifestaciju prije validacije. Zajednički urednički zahtjev nije mijenjan. |
| `CulturalModeratorManifestationAccess` | `authorizeLinkMutation` vraća organizatora za konačnu provjeru. |
| `CulturalModeratorManifestationController` | Koristi moderatorske metode, filtrira spiskove i podatke za prikaz. Stranica za kreiranje više ne učitava spiskove. |
| `CulturalModeratorEventEntryController` | Pregled rasporeda zanemaruje `manifestation_id` iz zahtjeva. |
| Prikazi | Zajednički šablon `admin/manifestations/partials/events.blade.php` prima opcione parametre koje šalje samo moderatorski prikaz. |

### Transakcija i zaključavanje

Konačna autorizacija izvršava se unutar transakcije, prije provjera statusa, pripadnosti veze i perioda.

Redosljed brava: manifestacije po rastućem `id`, događaji po rastućem `id`, dijeljena brava nad organizatorom, dijeljena brava nad aktivnim ovlašćenjem, zatim održavanja. Opoziv ovlašćenja i deaktivacija organizatora čekaju završetak već autorizovane izmjene. Ako su oni izvršeni prvi, izmjena veze se odbija.

Pri kreiranju se događaji provjeravaju prije prijema fotografije i ponovo u transakciji. Ako konačna provjera odbije zahtjev, `ManifestationCoverBinder` uklanja primljenu fotografiju.

### Odgovori

- Tuđi događaj, događaj bez organizatora, nepostojeći događaj i tuđa izvorna manifestacija daju isti odgovor 403.
- Premještanje sopstvenog događaja iz sopstvene zaključane manifestacije odbija se postojećom domenskom porukom.
- Odbijeni zahtjev ne mijenja podatke, veze, medije ni evidenciju aktivnosti.

### Prikaz

- Spiskovi se filtriraju u upitu, prije ograničenja od 200 stavki.
- Uz tuđi javni događaj stoji „Vezom upravlja urednik“, bez forme i skrivene vrijednosti.
- Tuđi nejavni događaji ne prosljeđuju se prikazu. Prikazuje se samo „Ostali povezani događaji kojima upravlja urednik: N“.
- Njihovi konflikti perioda uklanjaju se iz detaljnog upozorenja i zamjenjuju obavještenjem „Potrebna je intervencija urednika.“
- Ograničenje nije globalni filter modela. Provjere perioda, objave i javni prikaz i dalje obuhvataju sve veze.

### Zaštita perioda

- `CulturalModeratorManifestationController::update` koristi `ManifestationWriter::updateContentAsModerator`. Urednik i dalje koristi `updateContent`.
- `ModeratorManifestationPeriodGuard` štiti period samo ako postoji povezan događaj drugog organizatora ili događaj bez organizatora u statusu `draft` ili `pending_approval` (`CulturalEventEntry::STATUS_DRAFT`, `STATUS_PENDING_APPROVAL`).
- Statusi `published`, `cancelled`, `archived` i `rejected` ne zaključavaju period. Odluka zavisi samo od pripadnosti i statusa, bez obzira na datume i broj termina.
- Zaštita prikaza je nezavisna od ovog pravila. Tuđi arhivirani i odbijeni događaji i dalje se prikazuju samo zbirnim brojem.
- Ako polja perioda nijesu poslata ili su jednaka sačuvanim, ostale izmjene se čuvaju uobičajeno.
- Ako se period mijenja, unutar transakcije se poslije brave nad manifestacijom zaključavaju povezani događaji po rastućem `id`. Istovremeno povezivanje i premještanje uzimaju istu bravu nad manifestacijom, pa se izvršavaju serijski.
- Svaka promjena zaštićenog perioda, uključujući prelazak između ručnog i automatskog, odbija se prije upisa istom porukom: „Potrebna je intervencija urednika. Period ove manifestacije može izmijeniti samo urednik.“ Odluka ne čita termine događaja. Primljena fotografija se odbacuje.
- U formi su oba polja onemogućena, prikazuju sačuvane vrijednosti i ne šalju se. Zajednički šablon `admin/manifestations/partials/form.blade.php` to radi samo uz parametar `periodLocked`.
- Zaštita prestaje kada više nema takvih veza, na primjer kada ih urednik ukloni, objavi ili odbije.

## 4. Lokalno testiranje

Okruženje: `php -d extension=gd vendor/bin/phpunit`, PHP 8.3.22, MySQL 9.3 na `127.0.0.1:3306`, izolacija REPEATABLE-READ. Prije testiranja potvrđeno je da `SELECT DATABASE()` vraća `opstinakotor_digital_testing` na lokalnom serveru.

| Provjera | Rezultat |
| --- | --- |
| Prije korekcije | 38 testova, 26 neuspješnih: 25 reprodukuje propuste, a jedan je bio pogrešno očekivanje novog testa. 12 testova postojećeg ispravnog ponašanja je prošlo. |
| `KkSec002ManifestationLinkAuthorizationTest` | 39/39 PASS, 530 asercija |
| `KkSec002ManifestationPeriodProtectionTest` | 19/19 PASS, 426 asercija |
| `KkSec002ManifestationLinkConcurrencyTest` | 25/25 PASS, 192 asercije |
| Prije završnog preciziranja: postojeći konkurentni testovi perioda i generatora | 7/7 PASS, 69 asercija |
| Kompletna KK kolekcija poslije završnog preciziranja | 1504/1504 PASS, 9961 asercija (1421 postojeći i 83 nova testa). Nema regresija. |
| Prije završnog preciziranja: kompletna KK kolekcija | 1497/1497 PASS, 9862 asercije |
| Prije dopune: planirana regresija (26 klasa) | 232/232 PASS, 1920 asercija |
| Prije dopune: kompletna KK kolekcija | 1476/1476 PASS, 9463 asercije |

Pogrešno očekivanje u novom testu: superadmin je trebalo da uspješno kreira manifestaciju kroz `cultural-manifestations.store`. Ta ruta je i ranije bila dozvoljena samo ulozi `kk_admin`, pa test sada očekuje postojeći odgovor 403. Test opoziva poslije prijema fotografije dodat je nakon prvog pokretanja.

Konkurentni testovi koriste zasebne PHP procese nad MySQL-om. Pokrivaju promjenu organizatora ciljne i izvorne manifestacije i događaja, opoziv ovlašćenja, deaktivaciju organizatora, ponovnu provjeru pri kreiranju, zaključavanje izvora, premještanje događaja tokom čekanja, čekanje opoziva i suprotna istovremena premještanja. Za zaštitu perioda pokriveni su povezivanje i premještanje tuđeg događaja u nacrtu ili na odobrenju dok izmjena perioda čeka, slanje nacrta na odobrenje, prelazak u objavljen, odbijen ili arhiviran status tokom čekanja i čekanje povezivanja na izmjenu perioda koja je u toku.

### Izmjene postojećih testova

Sve izmjene su u `tests/Feature/CulturalModeratorManifestationUiTest.php`. Dopuna o zaštiti perioda nije zahtijevala nove izmjene postojećih očekivanja.

| Test | Izmjena | Obrazloženje |
| --- | --- | --- |
| `test_cross_org_and_null_org_event_linking_allowed` → `test_cross_org_and_null_org_event_linking_forbidden` | Umjesto uspješnog povezivanja očekuje se 403 i odsustvo veze. | Ranije očekivanje opisivalo je upravo propust koji je ispravljen. |
| `test_published_content_readonly_links_and_cancel_own_platform_denied` | Događaj za povezivanje sada pripada aktivnom organizatoru. Očekivanja su ista. | Događaj bez organizatora više nije dozvoljen moderatoru, a svrha testa je provjera rada sa vezama objavljene manifestacije. |
| `test_cancelled_archived_new_link_rejected_for_moderator` | Otkazani događaj sada pripada aktivnom organizatoru. Očekivanja su ista. | Bez toga bi provjera pripadnosti vratila 403 prije statusnog pravila koje test provjerava. |

## 5. Lokalna praktična provjera

Izvršena 30.12.2026. tokom implementacije, u pregledaču nad lokalnim serverom povezanim sa `opstinakotor_digital_testing`, sa sintetičkim nalozima i podacima. Lokalna razvojna baza nije korišćena. Vlasnik je istog dana prihvatio rezultate ove provjere. Ove detaljne autorizacione praktične provjere izvršene su isključivo lokalno i nijesu ponovljene na produkciji.

| Scenario | Rezultat |
| --- | --- |
| Moderator: izbor za povezivanje i premještanje sadrži samo dozvoljene događaje. | PASS (lokalno) |
| Moderator: tuđi javni događaj je samo za pregled, a tuđi nacrt je sveden na zbirni broj. HTML ne sadrži njegov naslov, datum ni identifikator. | PASS (lokalno) |
| Moderator: konflikt perioda tuđeg nacrta prikazuje opšte obavještenje. | PASS (lokalno) |
| Moderator: povezivanje, uklanjanje i premještanje sopstvenih događaja kroz interfejs. | PASS (lokalno) |
| Moderator: direktni zahtjevi nad tuđim događajima i tuđom manifestacijom daju isti 403 kao nepostojeći događaj. Premještanje iz manifestacije na odobrenju je odbijeno. Veze i evidencija aktivnosti ostaju nepromijenjene. | PASS (lokalno) |
| Moderator: poslije promjene aktivnog organizatora izbor prati novog organizatora, a zahtjevi za prethodnog daju 403. | PASS (lokalno) |
| Urednik: vidi sve događaje i detaljan konflikt perioda; uklanja, povezuje i premješta događaje drugog organizatora kroz interfejs. | PASS (lokalno) |
| Zaštita perioda (prije završnog preciziranja statusa), moderator: polja su onemogućena uz obavještenje, a izmjena naziva se čuva. Direktne promjene i prelazak između ručnog i automatskog perioda jednako se odbijaju. | PASS (lokalno) |
| Zaštita perioda (prije završnog preciziranja statusa): moderator mijenja period manifestacije bez tuđih nejavnih veza, urednik mijenja zaštićeni period, a forme za kreiranje ostaju izmjenjive. | PASS (lokalno) |
| Završna provjera 1: uz povezan nacrt drugog organizatora period je zaključan, direktne promjene se odbijaju, a naziv, opis i web adresa se čuvaju. | PASS (lokalno) |
| Završna provjera 2: uz povezan arhiviran i odbijen događaj drugog organizatora moderator mijenja period, a HTML ne otkriva njihove pojedinačne podatke. | PASS (lokalno) |

### Produkcijsko prihvatanje

| Stavka | Stanje |
| --- | --- |
| Prihvatanje | Vlasnik je 30.12.2026. formalno prihvatio KK-SEC-002 na produkciji. |
| Integracija | PR #114 |
| Produkcijski commit | `6dcfa3261f425d91f5606f7e424a486082bf818c` |
| Lokalna validacija | KK testovi 1504/1504 PASS i lokalne praktične provjere iznad. |
| Produkcija | Potvrđen osnovni rad. |
| Detaljne autorizacione praktične provjere | Izvršene lokalno; nijesu ponovljene na produkciji. |

## 6. Preostala ograničenja i naredni koraci

- Urednik i dalje može premjestiti događaj iz manifestacije na odobrenju, otkazane ili arhivirane. To je namjerno sačuvano postojeće ponašanje.
- Posredno zaključivanje datuma ponovljenim mijenjanjem perioda zatvoreno je dopunom o zaštiti perioda. Opšte obavještenje i dalje pokazuje da li za zatečeni period postoji konflikt.
- Tuđi arhivirani događaji ulaze u zbirni broj, jer arhivirani status nije među javno vidljivim statusima. Period ne zaključavaju.
- Provjera autorizacije pri izmjeni sadržaja i otkazivanju evidentirana je zasebno u §7.
- Neograničene metode `ManifestationWriter` ostaju dostupne za urednički i domenski tok. Nove moderatorske rute moraju koristiti metode `*AsModerator`.
- Odjeljke 15.4–15.6 i 15.9 nacrta uputstva KK-PDF-MODERATOR treba uskladiti.
- Nema preostalog produkcijskog koraka za KK-SEC-002.

## 7. Zaseban nalaz: autorizacija izmjene sadržaja i otkazivanja

**Status:** Otvoren i poslije produkcijskog prihvatanja KK-SEC-002. Evidentiran 30.12.2026. na osnovu pregleda koda, bez reprodukcije testom. Korekcija nije implementirana i čeka odobrenje vlasnika.

**Nalaz.** `CulturalModeratorManifestationController::update` i `cancel` provjeravaju moderatorsko ovlašćenje i pripadnost manifestacije samo prije transakcije. Unutar transakcije `ManifestationWriter` i `ManifestationLifecycle::cancel` zaključavaju manifestaciju i provjeravaju status, ali ne ponavljaju autorizaciju.

**Moguća posljedica.** Ako između provjere i upisa urednik promijeni organizatora manifestacije, opozove ovlašćenje ili deaktivira organizatora, već započeti zahtjev može biti izvršen. Kod izmjene sadržaja `assertCanMutateContent` unutar transakcije dozvoljava i status Objavljena, koji je moderatoru zabranjen samo prethodnom provjerom. Prozor je uzak i zahtijeva istovremenu radnju drugog korisnika.

**Odnos prema KK-SEC-002.** Zaštita perioda iz §3 radi nad zaključanim zapisima, ali ne uvodi širu ponovnu autorizaciju. Izmjene veza i kreiranje već imaju konačnu provjeru u transakciji. Slanje na odobrenje ponavlja provjeru ovlašćenja u transakciji, bez zaključavanja ovlašćenja.

**Mogući pravac.** Po uzoru na izmjene veza, u transakciji ponovo provjeriti pripadnost, status dozvoljen moderatoru i ovlašćenje uz odgovarajuće brave.
