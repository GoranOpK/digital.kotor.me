# CR-015 — Javni pregled Kalendara kulture bez prijave

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-25
**Grana:** `feature/kk-cr-015-guest-public-access`
**Osnova:** `f11cf7f112d5b3fe9eb8f8bd5542289c39c135f1` (`fix/kk-cover-image-presentation`)
**Normativno:** KK-BM-001 v1.1.28 BM-PK-46; KK-FS-001 v1.1.28 BR-388; KK-TS-009 v1.0.45; KK-RG-001 v1.1.35 UPDATE
**Povezana evidencijska oznaka:** KK-PROVJERA-GOST, lokalno riješen kroz CR-015

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Nema |
| Aplikacioni podaci | Nijesu mijenjani |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom na grani `feature/kk-cr-015-guest-public-access`. Nije na `main` |
| Tehnička validacija | Namjenski 7/7 PASS, 103 asercije. Povezana regresija 167/167 PASS, 1425 asercija, isključivo nad `opstinakotor_digital_testing` |
| Praktična validacija | Vlasnik je potvrdio praktičnu provjeru javnog pristupa bez prijave: PASS |
| Pregledačka validacija | Gost: desktop i mobilni prikaz potvrđeni. Običan registrovani korisnik: prava potvrđena automatskim testovima, bez praktične prijave |
| RG-001 | UPDATE. CR-015 lokalno commitovan. KK-PROVJERA-GOST lokalno riješen kroz CR-015 |
| Produkcija | Nije implementirano. Preostaju integracija i produkciono prihvatanje |

## Javne GET rute

Izdvojene su iz grupe `auth` + `verified`. Vidljivost ostaje u postojećim javnim upitima.

| Ruta | Ime | Kontroler |
| --- | --- | --- |
| `GET /kalendar-kulture` | `cultural-calendar.index` | `CulturalCalendarController@index` |
| `GET /kalendar-kulture/pregled-dogadjaja` | `cultural-calendar.events` | `CulturalCalendarController@events` |
| `GET /kalendar-kulture/arhiva-dogadjaja` | `cultural-calendar.archive` | `CulturalCalendarController@archive` |
| `GET /kalendar-kulture/manifestacije` | `cultural-calendar.manifestations` | `CulturalCalendarController@manifestations` |
| `GET /kalendar-kulture/manifestacije/{manifestacija}` | `cultural-calendar.manifestation` | `CulturalCalendarController@manifestationShow` |
| `GET /kalendar-kulture/dogadjaj/{event}` | `cultural-calendar.show` | `CulturalCalendarController@show` |
| `GET /kalendar-kulture/dan/{date}` | `cultural-calendar.day` | `CulturalCalendarController@day` |

Zaštićene ostaju, između ostalog: zahtjev za Organizatora, moderatorski portal, urednički portal, administracija i Newsletter postavke. Rute drugih modula nijesu otvorene.

## Ponašanje

Gost vidi javnu navigaciju i Prijava. Ne vidi Zahtjev za Organizatora, moderatorske i uredničke akcije, Newsletter upravljanje ni CR-011 indikator. Klik na dan zadržava pregled ispod kalendara. `Auth::user()` na javnim handlerima i u navigaciji ostaje bezbjedan kada sesija ne postoji.

Prijavljeni običan korisnik, Moderator i Urednik zadržavaju postojeća prava. Direktan poziv `cultural-calendar.day` za `kk_admin` i dalje vodi na kreiranje događaja.

## Pregledačka validacija

Izvršena na postojećim lokalnim podacima, bez izmjene aplikacionih podataka.

- Gost, desktop 1440 px: javni kalendar, javne stranice, Prijava, bez uredničkih stavki.
- Gost, mobilni 390 px: mobilni meni sa istim javnim stavkama i Prijavom.
- Zaštićene rute gosta preusmjeravaju na prijavu.
- Vlasnik je potvrdio praktičnu provjeru javnog pristupa bez prijave: PASS.
- Prava običnog registrovanog korisnika potvrđena su automatskim testovima, bez praktične prijave.
