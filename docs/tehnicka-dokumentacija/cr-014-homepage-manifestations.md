# CR-014 — Naslovni prikaz aktuelnih i najavljenih manifestacija

**Datum:** 2026-12-25
**Grana:** `feature/kk-cr-014-homepage-manifestations`
**Osnova:** `6be0e2299d8f15202f8b1c2f622fe3b0489b7b4a` (`fix/kk-cancelled-event-featured-guard`)
**Normativno:** KK-BM-001 v1.1.23 BM-PK-45; KK-FS-001 v1.1.23 BR-387; KK-TS-009 v1.0.42 §5.6; KK-CR-REG-001 v0.34; KK-RG-001 v1.1.30

## Stanje

| Sloj | Stanje |
| --- | --- |
| Prethodna provjera | KK-PROVJERA-MF-NASLOVNA: usvojeni prikaz nije bio implementiran. Manifestacije su na naslovnoj bile samo u dijalogu izabranog dana |
| Lokalna implementacija | Izvršena |
| Migracija | Nema. Šema i aplikaciona baza nijesu mijenjani |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom |
| Tehnička validacija | Završni namjenski 6/6 PASS, 73 asercije. Prethodna povezana regresija 47/47 PASS: CR-005 period 24/24, javni portal manifestacija 14/14, početna događaja 9/9 |
| Praktična poslovna validacija | Vlasnik je prihvatio kompaktan horizontalni prikaz. Praktična provjera uploadovane naslovne fotografije manifestacije: PASS. Kompletno skrivanje prazne sekcije potvrđeno automatskim testom |
| KK-BUG-001 | Lokalno validiran za događaje i manifestacije |
| Produkcija | Nije implementirano |

## Ponašanje

Sekcija „Aktuelne i najavljene manifestacije“ stoji neposredno ispod tri statističke kartice, iznad kalendara i istaknutih događaja. Ulaze samo objavljene manifestacije koje su u toku ili predstoje prema `ManifestationPeriodCalculator` i CR-005 efektivnom periodu. Najviše tri. Prvo u toku, zatim najbliži početak. Prikaz je kompaktan horizontalni unutar zajedničkog bijelog panela: naslov lijevo, „Sve manifestacije“ desno; jedna kartica puna širina, dvije po polovinu, tri po trećinu; na mobilnom vertikalno. Kartica ima fotografiju lijevo, oznaku „U toku“ ili „Predstoji“, naziv, period, organizatora i strelicu. Klik vodi na javni detalj i program. Ako nema podobnih manifestacija, cijela sekcija je skrivena, bez naslova, panela, linka i praznog prostora. Kalendar, statistika, događaji, navigacija i dijalog dana ostaju.

KK-AUTH-MF-SUBMIT nije dio ovog CR-a i nije implementiran u ovom commitu.
