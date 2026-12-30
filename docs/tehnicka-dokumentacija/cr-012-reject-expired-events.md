# CR-012 — Odbijanje događaja kojima je isteklo vrijeme održavanja

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-25
**Grana:** `feature/kk-cr-012-reject-expired-events`
**Osnova:** `0896fa7994817605bd2d44fe42d593ae0f60c8fe` (`feature/kk-cr-011-editor-pending-inbox`)
**Normativno:** KK-BM-001 v1.1.15 BM-ST-12; KK-FS-001 v1.1.15 BR-385; KK-TS-003 v0.1.29; KK-TS-010 v1.0.32; KK-TS-009 v1.0.38; KK-TS-012 v1.0.13; KK-CR-REG-001 v0.30; KK-RG-001 v1.1.25 KEEP

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Aditivna. Izvršena nad `opstinakotor_digital_testing` i, uz odobrenje vlasnika, nad lokalnom aplikacionom bazom `opstinakotor_digital` na `127.0.0.1` |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom na grani `feature/kk-cr-012-reject-expired-events`. Nije na `main` |
| Tehnička validacija | CR-012 19/19 PASS, 163 asercije. Povezana regresija 124/124 PASS, 585 asercija. Poslije terminološke korekcije: CR-012 19/19 PASS, 166 asercija |
| Terminološka korekcija | Na pregledu odbijenog događaja korisnički tekst je „Istorijski zapis – samo pregled“ |
| Praktična poslovna validacija | Vlasnik je 2026-12-25 potvrdio 5/5 PASS |
| RG-001 | KEEP. Nema nove projektne skraćenice |
| Produkcija | Nije implementirano. Nije formalno zatvoren. Ostaje In Progress do produkcionog prihvatanja |

## Ponašanje

Urednik može konačno odbiti događaj na odobrenju kada su sva relevantna održavanja istekla ili kada su sva održavanja otkazana. Odgođeno održavanje blokira odbijanje. Najmanje jedno buduće ili tekuće održavanje zadržava Odobri i Vrati na doradu. Događaj bez održavanja može se vratiti na doradu; objava i odbijanje nijesu dozvoljeni.

Istek se računa po `expiresAt()` / `isExpiredAt()`, bez čekanja na cron. Na listi isteklog događaja stoji oznaka „Istekli termini“ i dugme Pregled. Na pregledu, u sekciji „Odlučivanje o događaju“, stoje upozorenje, izmjenjiv obavezni razlog i jedno dugme „Odbij događaj“. Za sva otkazana održavanja koriste se oznaka „Otkazani termini“, prilagođeno upozorenje i ponuđeni razlog „Sva održavanja događaja su otkazana.“

Odbijanje čuva `rejection_reason`, `rejected_by` i `rejected_at`. Evidencija aktivnosti bilježi TS12-EV-26. Moderator vidi status i razlog. Odbijeni događaj nije javan, ne arhivira se automatski i ne može se ponovo aktivirati. Na pregledu odbijenog događaja stoji „Istorijski zapis – samo pregled“.

Raniji BR-044, koji nije dozvoljavao status Odbijen ni akciju Odbij, izmijenjen je za ovaj slučaj.

## Testovi

Namjenski testovi: `tests/Feature/Cr012RejectExpiredPendingEventTest.php` i `tests/Feature/Cr012RejectExpiredPendingEventConcurrencyTest.php`, isključivo nad `opstinakotor_digital_testing`. 19/19 PASS, 163 asercije. Povezana regresija lifecycle, arhive, CR-011, kontrolne table, CR-008, javnog prikaza i CR-005 konzistentnosti: 124/124 PASS, 585 asercija. Poslije terminološke korekcije ponovljeni su samo CR-012 testovi: 19/19 PASS, 166 asercija. Puna kolekcija nije ponovo pokretana.

Ovi automatski testovi nijesu praktična poslovna validacija vlasnika.

## Praktična poslovna validacija

Vlasnik je 2026-12-25 potvrdio praktičnu poslovnu validaciju CR-012: **5/5 PASS**.

1. Događaj sa budućim održavanjima ne može biti odbijen.
2. Istekli događaj prikazuje upozorenje, razlog i jednu akciju odbijanja.
3. Odbijanje uspijeva; status i razlog su sačuvani, sadržaj zaključan.
4. CR-011 indikator nestaje nakon rješavanja posljednjeg predmeta.
5. Moderator vidi odbijeni događaj i razlog, bez akcija izmjene.

Status ostaje lokalni In Progress. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije na `main`. Nije produkcija. Nije formalno zatvoren. RG-001 = KEEP.
