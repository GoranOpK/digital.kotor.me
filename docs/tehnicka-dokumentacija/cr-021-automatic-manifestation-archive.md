# CR-021 — Automatsko arhiviranje manifestacija sa automatskim periodom

**Datum:** 2026-12-31
**Status:** Produkcijski prihvaćeno 31.12.2026. Status Closed. Vlasnik je istog dana prethodno prihvatio lokalnu validaciju.
**Odluka:** Vlasnik je usvojio tehnički plan, sva četiri predložena poslovna pravila i obaveznu dopunu o nejavnom čekanju. Vlasnik je 31.12.2026 prihvatio lokalnu validaciju i odobrio commit, a zatim produkcijski prihvatio CR-021.
**Grana:** `feature/cr-021-automatic-manifestation-archive`, osnova `dd389e164fe0f761931dcbaa9db487c131faf60a`.
**Integracija i produkcija:** commit `3c6bc1d7e7859a46b32a731735d99b28fca4f736` spojen je kroz PR #116. Produkcijski commit: `0e8c4522a91b46fe78309c0325596e327b2bda67`.
**Migracije:** Nema.
**Normativno:** KK-BM-001 v1.1.49 BM-MF-05, BM-MF-06, BM-MF-13, BM-MF-32–BM-MF-35; KK-FS-001 v1.1.49 BR-096, BR-097, BR-192, BR-203, BR-204, BR-268, BR-304, BR-387, BR-395–BR-398.

## 1. Usvojena pravila

1. Završeni javni događaji ostaju u programu i učestvuju u automatskom periodu, i kod ručnog perioda.
2. Kraj perioda je najkasniji stvarni završetak relevantnih termina. Termin bez vremena završetka traje do kraja dana.
3. Odgođen termin bez novog datuma zadržava arhiviranje objavljene manifestacije i ne ulazi u prikazani period.
4. Ako je sav program otkazan, javnost vidi oznaku otkazanog programa do kraja posljednjeg planiranog dana. Status manifestacije se ne mijenja automatski u Otkazana.
5. Nacrti i odbijeni događaji ne zadržavaju arhiviranje. Događaj na odobrenju zadržava arhiviranje dok ima važeći termin.
6. Neobjavljeni događaji ne ulaze u javni program, javni period ni naslovni prikaz aktuelnih i najavljenih manifestacija.
7. Ako manifestacija interno čeka odluku o događaju na odobrenju, taj nejavni događaj ne produžava javni period i nije razlog da se manifestacija prikazuje kao aktuelna ili najavljena poslije isteka javnog perioda. Razlog čekanja i nejavni datumi se ne otkrivaju posjetiocima ni neovlašćenim moderatorima.
8. Arhiviranje je konačno. Veze se ne prekidaju automatski. Arhivirana manifestacija se ne aktivira ponovo.
9. Događaj povezan sa arhiviranom manifestacijom ne može biti objavljen dok Urednik ne riješi vezu. Urednik može izričito izdvojiti nacrt ili događaj na odobrenju, bez izmjene istorijskog javnog programa.
10. Manifestacija bez ijednog javnog datuma arhivira se u narednoj obradi, osim ako postoji razlog čekanja.
11. Ručni period zadržava postojeći trenutak arhiviranja. Završeni događaji u programu i zabrana objave važe i ovdje.
12. Zaštita nejavnih podataka iz KK-SEC-002 ostaje.

## 2. Implementacija

| Dio | Izmjena |
| --- | --- |
| `ManifestationPeriodCalculator` | Javni skup: objavljeni, otkazani i arhivirani sa sačuvanim javnim porijeklom. Kraj je najkasniji `expiresAt()`. |
| `ManifestationArchiveDecision` | Odluka o arhiviranju odvojena od javnog perioda. Čekanje, otkazani program i slučaj bez datuma. |
| `ManifestationLifecycleMaintenance` / `archiveIfEligible` | Koriste odluku o arhiviranju i isti trenutak provjere kroz cijelu obradu. Prije odluke zaključavaju manifestaciju i povezani graf. |
| `EventLifecycle` | Prije objave zaključava manifestaciju, čita zaključani red i odbija objavu ako je manifestacija arhivirana. |
| `DraftEventEditPersister` | Pri objavi zaključava povezanu manifestaciju prije upisa sadržaja. |
| Javni upiti | Program, spisak, pretraga i broj događaja koriste isti javni skup. Otkazana manifestacija nestaje sa spiska po roku arhiviranja. |
| Uredničko izdvajanje | `detachUnpublishedFromArchived`, ruta `cultural-manifestations.events.detach`, samo `role:kk_admin`. |
| Pregled | `cultural-calendar:preview-manifestation-archive` samo čita podatke. |

## 3. Testiranje

Okruženje: `php -d extension=gd vendor/bin/phpunit`, PHP 8.3.22, MySQL 9.3 na `127.0.0.1:3306`. Prije testiranja potvrđeno je da `SELECT DATABASE()` vraća `opstinakotor_digital_testing` na lokalnom serveru `It-04`.

| Provjera | Rezultat |
| --- | --- |
| Namjenski integracioni i javni testovi | 13/13 PASS |
| Konkurentni MySQL test | 1/1 PASS |
| Namjenski ukupno | 14/14 PASS, 94 asercije |
| Povezana regresija manifestacija, CR-014, lifecycle i KK-SEC-002 | 158/158 PASS, 1602 asercije |
| Kompletna KK kolekcija nad konačnom verzijom | 1518/1518 PASS, 10055 asercija |
| Konkurentni MySQL testovi | 60/60 PASS, 588 asercija |
| Praktična validacija vlasnika | Nije izvršena i nije PASS. |
| Lokalne praktične provjere | Javni program, skriveno čekanje, otkazani program, uredničko upozorenje, izdvajanje i READ-ONLY pregled: PASS na `opstinakotor_digital_testing`. |

Konkurentni test je otkrio da objava poslije čekanja na bravu može pročitati zastarjeli status manifestacije u REPEATABLE-READ. Provjera sada koristi zaključani red manifestacije.

Prva kompletna KK kolekcija imala je 1 grešku i 6 padova u testovima evidencije aktivnosti, jer čišćenje konkurentnog testa nije brisalo sistemski zapis arhiviranja. Čišćenje je ispravljeno. Kolekcija 1518/1518 zatim je ponovljena nad konačnom verzijom, uključujući korekciju dvostrukih oznaka. Vlasnik je 31.12.2026 prihvatio lokalnu validaciju. Lična praktična provjera vlasnika nije izvršena i nije PASS.

## 4. Pregled prije isporuke

```
php artisan cultural-calendar:preview-manifestation-archive
```

Komanda ne mijenja statuse, podatke ni evidenciju i ne šalje obavještenja.

## 5. Produkcijsko prihvatanje

| Stavka | Stanje |
| --- | --- |
| Prihvatanje | Vlasnik je 31.12.2026 produkcijski prihvatio CR-021. Status Closed. |
| Integracija | PR #116 |
| Produkcijski commit | `0e8c4522a91b46fe78309c0325596e327b2bda67` |
| Lokalna validacija | KK testovi 1518/1518 PASS. Konkurentni MySQL testovi 60/60 PASS. |
| Produkcijska tabela manifestacija prije deploya | 0 zapisa |
| Deploy | Uspješan |
| Produkcija | Vlasnik je potvrdio da naslovna strana, javni spisak manifestacija i urednički pregled rade. |
| Detaljni scenariji arhiviranja | Provjereni lokalno, bez kreiranja testnih podataka na produkciji. |
| Migracije | Nema |

## 6. Preostalo

- Nema preostalog produkcijskog koraka za CR-021.
- Nacrt KK-PDF-MODERATOR nije mijenjan.
