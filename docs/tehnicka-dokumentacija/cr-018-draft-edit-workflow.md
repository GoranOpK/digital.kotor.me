# CR-018 — Reorganizacija forme za uređivanje nacrta događaja

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-28
**Grana:** `feature/kk-cr-018-draft-edit-workflow`
**Osnova:** `df0849b4aa53f78ba518eff1a7c7425a20b926ca` (`feature/kk-cr-017-location-geospatial-registry`)
**Status:** Closed (do 30.12.2026: In Progress)
**Normativno:** KK-BM-001 v1.1.34 BM-MOD-30 i BM-UR-19; KK-FS-001 v1.1.34 BR-391; KK-TS-003 v0.1.41; KK-TS-010 v1.0.46; KK-RG-001 v1.1.42 UPDATE

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Nema |
| Aplikacioni podaci | Nijesu mijenjani |
| Manifestacije | Nijesu mijenjane |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom. Nije na `main` |
| Tehnička validacija | Namjenski 12/12 PASS, 144 asercije. Povezana regresija 192/192 PASS, 1622 asercije. Poslije U2: CR-018 HTTP 15/15, konkurentnost 1/1, povezana regresija 65/65, 707 asercija. Isključivo nad `opstinakotor_digital_testing` |
| Vizuelna dorada | Usvojena kartica „Upravljanje nacrtom“. Ovlašćeno brisanje kao „Obriši nacrt“. Relevantni testovi 53/53 PASS, 530 asercija. Desktop i mobilni prikaz pregledani |
| Propust U1 | Urednik je izmijenio naslov i opis, dodao termin i izgubio nesačuvani sadržaj. Uzrok: stash je slao `_method=PUT` i dobijao 405. Ispravka: stash briše `_method`, rute prihvataju POST i PUT, pomoćna akcija staje ako stash ne uspije. Ponovljeni U1: PASS |
| Propust U2 | Urednik je izmijenio nacrt i pokrenuo objavu. Događaj je ostao nacrt i nije bio javno vidljiv. Uzrok: poslije limita isticanja „Objavi bez isticanja“ slalo je `editor_action=draft`. Ispravka: modal ponovo šalje objavu. Ponovljeni U2: PASS. Enter, Odustani i Escape na modalu ne objavljuju |
| Praktična validacija | Vlasnik je 28.12.2026 potvrdio U1, U2 i M1: 3/3 PASS |
| RG-001 | UPDATE |
| Produkcija | Nije implementirano. Formalni status ostaje In Progress do produkcionog prihvatanja |

## Ponašanje

Forma izmjene nacrta za Urednika i Moderatora ima redosljed: podaci događaja, vrijeme održavanja, isticanje, upravljanje nacrtom. Moderator ima „Nazad“, „Sačuvaj izmjene“ i „Pošalji na odobrenje“. Urednik ima „Nazad“, „Sačuvaj izmjene“ i, samo za nacrt bez Organizatora, „Objavi događaj“. Ovlašćeno brisanje uredničkog nacrta stoji u istoj kartici kao „Obriši nacrt“, lijevo od ostalih akcija, uz postojeću potvrdu. Na mobilnom prikazu brisanje je odvojeno od ostalih dugmadi. Upozorenje se prikazuje samo kada nedostaje odgovarajuće održavanje: Urednik vidi „Za objavu dodajte najmanje jedan termin koji je u toku ili predstoji.“; Moderator vidi „Za slanje na odobrenje dodajte najmanje jedan termin koji je u toku ili predstoji.“

„Pošalji na odobrenje“ i „Objavi događaj“ čuvaju trenutne izmjene glavne forme i izvršavaju prelaz statusa u jednoj transakciji. Prethodno čuvanje nije obavezno. Neuspjeh poništava izmjene sadržaja, isticanja i statusa. Novoučitana fotografija se čisti poslije rollback-a. Pomoćne akcije termina, generatora i odvojenog isticanja privremeno čuvaju nesačuvani sadržaj glavne forme, bez upisa događaja.

Forme kreiranja, zaključani pregledi, objavljeni događaji, ovlašćenja i životni ciklus ostaju. CR-019 je kasnije lokalno implementiran, tehnički i praktično validiran i lokalno commitovan.

Zapažanje vlasnika, van obuhvata CR-018: Uredniku nedostaje mogućnost brisanja događaja na odobrenju kojem su istekla održavanja. Provjera je završena 28.12.2026. Propust nije potvrđen. Vlasnik je prihvatio postojeće ponašanje. Nije implementirano u CR-018 i ne vodi se kao otvoreni zadatak.

## Testovi

- `tests/Feature/Cr018DraftEditWorkflowHttpTest.php`
- `tests/Feature/Cr018DraftEditWorkflowConcurrencyTest.php`
- `tests/Support/cr018_draft_edit_concurrency.php`

Regresija U1: urednik mijenja naslov i opis, dodaje termin i potvrđuje čuvanje. Nesačuvani sadržaj ostaje u formi. Termin je upisan. Sadržaj događaja nije trajno sačuvan.

Regresija U2: urednik mijenja postojeći nacrt i objavljuje bez prethodnog čuvanja. Provjerava se status Objavljen, sačuvane izmjene i javni detalj. Poslije limita isticanja ponovljena objava bez isticanja mora objaviti događaj.

CR-018 ostaje In Progress do produkcionog prihvatanja. Lokalno commitovan. Nije produkcija.
