# CR-008-NALAZ-OTKAZAN — Zaštita isticanja otkazanog događaja

> **Važeći status (30.12.2026): u produkciji.** Isporučeno kroz PR #112 na `f3545420`, u paketu CR-005–CR-020 koji je vlasnik produkcijski prihvatio. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-25
**Grana:** `fix/kk-cancelled-event-featured-guard`
**Osnova:** `cc6e7ed9de68583b7a8199d5cc82c4fe34f66bf7` (`fix/kk-editor-moderator-submit-authorization`)
**Normativno:** KK-BM-001 v1.1.21 BM-DG-10 i BM-PK-43; KK-FS-001 v1.1.21 BR-064 i BR-381; KK-TS-003 v0.1.35; KK-TS-010 v1.0.38; KK-RG-001 v1.1.28 KEEP

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Nema. Šema i postojeći podaci aplikacione baze nijesu mijenjani |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom na grani `fix/kk-cancelled-event-featured-guard`. Nije na `main` |
| Tehnička validacija | Namjenski 10/10 PASS, 157 asercija. Povezana CR-008, CR-011 i lifecycle regresija 151/151 PASS, 893 asercije |
| Praktična poslovna validacija | Nije izvršena. Vlasnik je 2026-12-25 prihvatio tehničku validaciju bez dodatne praktične provjere, jer korekcija ne mijenja postojeći korisnički tok. Neizvršeni praktični testovi nijesu evidentirani kao PASS |
| RG-001 | KEEP. CR-008-NALAZ-OTKAZAN već je evidentiran. Nema nove projektne skraćenice |
| Produkcija | Nije implementirano. Preostaju integracija i produkciono prihvatanje. CR-008 ostaje lokalno 13/13 i nije ponovo otvoren |

## Ponašanje

Otkazan događaj ostaje istorijski zapis. Urednik ne prihvata i ne odbija predlog isticanja otkazanog događaja. Direktan HTTP zahtjev i domenski poziv se odbijaju. Provjera se izvršava nad zaključanim događajem unutar transakcije.

Otkazivanje ne mijenja istoriju predloga isticanja. Sistem ne prihvata, ne odbija i ne briše postojeći predlog. Otkazivanje i dalje skida javno isticanje.

Uredničko isticanje otkazanog događaja ostaje zabranjeno. Ista zaštita se ponavlja nakon zaključavanja, da konkurentno otkazivanje ne ostavi otkazan događaj istaknutim. Moderatorski predlog i povlačenje ostaju dostupni samo na nacrtu.

CR-011 indikator i filtrirana lista predloga isticanja i dalje broje samo predloge o kojima Urednik može odlučiti. Predlog na otkazanom događaju ne ulazi u zbir. Pravila za nacrt, događaj na odobrenju, objavljen, odbijen i arhiviran događaj ostaju.

## Testovi

Namjenski testovi: `tests/Feature/Cr008CancelledEventFeaturedGuardTest.php` i `tests/Feature/Cr008CancelledEventFeaturedGuardConcurrencyTest.php`, isključivo nad `opstinakotor_digital_testing`. 10/10 PASS, 157 asercija.

Povezana regresija CR-008, CR-011 i lifecycle toka Događaja: 151/151 PASS, 893 asercije. Puna kolekcija nije pokretana.

Ovi automatski testovi nijesu praktična poslovna validacija vlasnika.

## Praktična poslovna validacija

Nije izvršena. Vlasnik je 2026-12-25 prihvatio tehničku validaciju bez dodatne praktične provjere, jer korekcija ne mijenja postojeći korisnički tok. Neizvršeni praktični testovi nijesu evidentirani kao PASS.

Status: lokalno implementiran i tehnički prihvaćen. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije na `main`. Nije produkcija. Preostaju integracija i produkciono prihvatanje. CR-008 se ne otvara ponovo. RG-001 = KEEP.
