# CR-013 — Zabrana održavanja u prošlosti

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-25
**Grana:** `feature/kk-cr-013-occurrence-expiry-guard`
**Osnova:** `d95b7e4c2554325af915bfe45c4a90f8fbd1295b` (`feature/kk-cr-012-reject-expired-events`)
**Normativno:** KK-BM-001 v1.1.17 BM-TR-23 i BM-ST-13; KK-FS-001 v1.1.17 BR-386; KK-TS-003 v0.1.31; KK-TS-004 v0.1.25; KK-TS-005 v0.1.12; KK-TS-009 v1.0.40; KK-TS-010 v1.0.34; KK-CR-REG-001 v0.32; KK-RG-001 v1.1.26 KEEP

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Nema. Šema i postojeći podaci aplikacione baze nijesu mijenjani |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom na grani `feature/kk-cr-013-occurrence-expiry-guard`. Nije na `main` |
| Tehnička validacija | CR-013 12/12 PASS, 151 asercija. Povezana regresija 203/203 PASS, 1471 asercija |
| Praktična poslovna validacija | Vlasnik je 2026-12-25 potvrdio 3/3 PASS. Preostali scenariji su automatski, a ne praktično provjereni |
| RG-001 | KEEP. CR-013 i KK-PAST-OCC već su evidentirani. Nema nove projektne skraćenice |
| Produkcija | Nije implementirano. Nije formalno zatvoren. Ostaje In Progress do produkcionog prihvatanja |

## Ponašanje

Urednik i Moderator imaju ista pravila. Zabranjeno je kreiranje održavanja kojem je vrijeme isteklo. Tekuća i buduća održavanja su dozvoljena. Zabranjeno je pomjeranje ili ponovno zakazivanje na istekli termin. Isteklo održavanje ne može se naknadno mijenjati dok zadržava istekli termin. Na nacrtu se istekli planirani termin može pomjeriti na dozvoljeni budući termin.

Istek koristi postojeće `CulturalOccurrence::expiresAt()` i `isExpiredAt()` u `Europe/Belgrade`. Termin je istekao tek strogo poslije `expiresAt()`. Ako postoji `vrijeme_do`, istek je taj trenutak; inače kraj kalendarskog dana. Odgođeni termin se ne smatra isteklim.

Postojeća pravila za završena, otkazana i odgođena održavanja ostaju. Izmjena opštih podataka događaja ne mijenja istorijska održavanja. Ako objedinjena forma ili generator sadrži makar jedan istekli novi termin, cijela operacija se odbija bez djelimičnih upisa.

Slanje na odobrenje i direktna objava zahtijevaju najmanje jedno planirano održavanje koje je trenutno u toku ili predstoji. Zabranjeno je slanje ili direktna objava kada su sva održavanja istekla, sva otkazana, postoje samo odgođena bez novog termina, ili nema nijednog održavanja. Kombinacija istorijskih i dozvoljenih planiranih održavanja ostaje dozvoljena. Odgođeni termin sam po sebi nije dovoljan osnov za prvo slanje ili direktnu objavu. CR-012 pravila za događaje koji su već na odobrenju ostaju.

Centralna provjera je `OccurrenceExpiryGuard`. `normalizeAndValidate()` ne sadrži vremensku zabranu, jer generator pri normalizaciji slotova koristi privremeni datum. Konačne provjere idu unutar transakcija nad zaključanim stanjem, uz postojeći redosljed zaključavanja CR-005, CR-012 i ostalih domenskih servisa. CR-009 atomska objava, idempotentnost i čišćenje fotografije pri neuspješnom upisu ostaju.

Korisnički interfejs onemogućava izbor prošlih datuma na odgovarajućim poljima i provjerava istek današnjeg termina prema vremenu završetka. Poruke su na crnogorskom. Izmjena opštih podataka događaja nije blokirana zbog postojećih istorijskih održavanja. Serverska validacija ostaje mjerodavna.

## Testovi

Namjenski testovi: `tests/Feature/Cr013OccurrenceExpiryGuardTest.php` i `tests/Feature/Cr013OccurrenceExpiryConcurrencyTest.php`, isključivo nad `opstinakotor_digital_testing`. 12/12 PASS, 151 asercija.

Povezana regresija CR-012, CR-009, CR-007, CR-010, CR-006, CR-005 perioda, predloga izmjena, nacrta, domena događaja i lifecycle komande: 203/203 PASS, 1471 asercija, uključujući CR-013. Puna kolekcija nije ponovo pokretana. 54 poznata BASELINE FAIL testa nijesu dirana.

Ovi automatski testovi nijesu praktična poslovna validacija vlasnika.

## Praktična poslovna validacija

Vlasnik je 2026-12-25 potvrdio praktičnu poslovnu validaciju CR-013: **3/3 PASS**.

1. Moderator: prošli datum i današnji istekli termin sa vremenom završetka nijesu dozvoljeni; termin bez vremena završetka ostaje dozvoljen do kraja dana.
2. Moderator: generator sa isteklim terminom odbija cijelu operaciju.
3. Urednik: istekli termin je odbijen, a direktna objava sa budućim održavanjem uspijeva.

Preostali scenariji CR-013 evidentirani su kao automatski, a ne praktično provjereni.

Status ostaje lokalni In Progress. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije na `main`. Nije produkcija. Nije formalno zatvoren. RG-001 = KEEP.
