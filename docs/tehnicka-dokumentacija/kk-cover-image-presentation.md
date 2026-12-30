# KK-COVER-IMAGE-PRESENTATION — Ujednačeni prikaz naslovnih fotografija

> **Važeći status (30.12.2026): u produkciji.** Isporučeno kroz PR #112 na `f3545420`, u paketu CR-005–CR-020 koji je vlasnik produkcijski prihvatio. KK-BUG-001: Funkcionalni javni pristup uploadovanoj fotografiji na produkciji potvrdio je vlasnik 30.12.2026. Tehnički tip i odredište simboličkog linka nijesu potvrđeni, jer Tinker provjera nije dala upotrebljiv rezultat. Izostanak rezultata ne znači da je link neispravan. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-25
**Grana:** `fix/kk-cover-image-presentation`
**Osnova:** `8023a48453ca88738e0156753696dd312b41f93b` (`fix/kk-manifestation-submit-authorization`)
**Normativno:** KK-BM-001 v1.1.26 BM-MD-29 / BM-PK-12; KK-FS-001 v1.1.26 BR-361 / BR-113; KK-TS-009 v1.0.43; KK-RG-001 v1.1.33 UPDATE
**Odnos prema KK-BUG-001:** Odvojena vizuelna korekcija. KK-BUG-001 ostaje lokalno otklonjen storage problem (`public/storage` link). Produkcijska provjera KK-BUG-001 ostaje otvorena i nije zatvorena ovom korekcijom.

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Nema |
| Upload, obrada fotografija, storage, baza, rute i poslovna logika | Nijesu mijenjani |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom na grani `fix/kk-cover-image-presentation`. Nije na `main` |
| Tehnička validacija | Povezani UI testovi 53/53 PASS. `CulturalPublicFallbackImageTest` 11/11 PASS, 60 asercija, isključivo nad `opstinakotor_digital_testing` |
| Pregledačka validacija | Vlasnik je 2026-12-25 prihvatio ujednačeni prikaz. Obuhvat pregledačke provjere je naveden ispod |
| RG-001 | UPDATE. Evidentirana je evidencijska oznaka KK-COVER-IMAGE-PRESENTATION. Nije Change Request |
| Produkcija | Nije implementirano. Preostaju integracija i produkciono prihvatanje |

## Ponašanje

Vlasnik je prihvatio ujednačeni prikaz naslovnih fotografija događaja i manifestacija:

- okvir detalja 440 × 330 px, odnos 4:3;
- proporcionalan mobilni prikaz uz očuvan odnos 4:3;
- prikaz cijele fotografije bez deformacije i odsijecanja (`object-fit: contain`);
- očuvane dimenzije postojećih kartica u vrijeme ove korekcije. Kasniji CR-019 postavlja kartice istaknutih događaja na naslovnoj na 96 × 96 px, isto kao naredne događaje, uz `object-fit: contain`. Detalj, lista, arhiva i kartice manifestacija ostaju.

Tekst na detalju ostaje pored fotografije na desktopu i prilagođava se raspoloživoj širini na mobilnom prikazu. Neutralna svijetlosiva pozadina i postojeći zaobljeni uglovi ostaju. Podrazumijevane fotografije ostaju. Kompaktni raspored CR-014 ostaje nepromijenjen.

## Pregledačka validacija

Provjera je izvršena na postojećim lokalnim podacima, bez izmjene aplikacionih podataka.

- Horizontalna uploadovana fotografija događaja `Utakmica`: desktop i mobilni prikaz.
- Horizontalna uploadovana fotografija manifestacije `Test manifestacija Urednik`: desktop i mobilni prikaz.
- Kvadratna uploadovana fotografija manifestacije `Test manifestacija 02`: desktop i mobilni prikaz.
- Vertikalna uploadovana fotografija nije bila dostupna. Vertikalni prikaz je provjeren na postojećoj podrazumijevanoj fotografiji događaja bez kategorije.
- Arhiva trenutno nema događaja.
- Javni dnevni prikaz urednički nalog preusmjerava na kreiranje događaja. Kartica dnevnog prikaza potvrđena je automatskim testom.

Ova pregledačka validacija nije produkcijska provjera KK-BUG-001.

## Testovi

Povezani UI testovi: `CulturalPublicFallbackImageTest`, `CulturalPublicShowDataSwitchTest`, `CulturalPublicManifestationPortalTest`, `CulturalPublicIndexDataSwitchTest` i `Cr014HomepageManifestationsTest`. 53/53 PASS, isključivo nad `opstinakotor_digital_testing`.

`CulturalPublicFallbackImageTest`: 11/11 PASS, 60 asercija.

Puna kolekcija nije pokretana.

Status: lokalno implementiran i prihvaćen. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije na `main`. Nije produkcija. Preostaju integracija i produkciono prihvatanje. KK-BUG-001 ostaje produkcijski otvoren.
