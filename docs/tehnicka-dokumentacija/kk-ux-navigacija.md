# KK-UX-NAV — Navigacija Kalendara kulture u jednom redu

> **Važeći status (30.12.2026): u produkciji.** Isporučeno kroz PR #112 na `f3545420`, u paketu CR-005–CR-020 koji je vlasnik produkcijski prihvatio. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Istorijski status prije prihvatanja:** lokalno commitovano kao `37968373a75d3f117d55ab97a70892a3e6cb6491`, nije na `main` i nije produkcioni deploy. Ovo je zaseban UX zadatak i nije dio CR-006. Praktično je validiran prikaz Moderatora i Urednika. CR-015 je preglednički potvrdio gostujuću desktop i mobilnu navigaciju. Vlasnik je potvrdio praktičnu provjeru javnog pristupa bez prijave: PASS. Običan registrovani korisnik: prava potvrđena automatskim testovima, bez praktične prijave. Vlasnik je 29.12.2026 prihvatio KK-UX-NAV bez dodatne praktične provjere običnog registrovanog korisnika. Ta praktična prijava nije izvršena i nije PASS.

Normativni opis je KK-BM-001 v1.1.0 BM-PK-42 i KK-FS-001 v1.1.0 BR-377. Tehnička realizacija je KK-TS-009 v1.0.25 §4.3, odjeljak Navigacija.

Desktop traka Kalendara kulture drži sve stavke u jednom redu, bez prelamanja pojedinačnih natpisa. Razmak između stavki je ujednačen, a stavke su vertikalno centrirane. Boje, veličina fonta i natpisi ostaju isti. Font se ne smanjuje da bi red stao.

Dugačak naziv organizatora skraćuje se trotačkom. Pun naziv ostaje u atributu `title` i u mobilnom meniju.

Kada raspoloživa širina nije dovoljna za desktop red, prikazuje se postojeći mobilni meni. Nijedna stavka se ne uklanja bez iste stavke u tom meniju. Navigacija drugih modula Digital Kotor platforme nije mijenjana.

CR-011 dodaje kompaktan indikator broja pored „Urednički portal“ i „Kontrolna tabla“, uključujući mobilni meni. Pregled kategorija ne širi navigacioni red i ne mijenja pravilo jednog reda. Cijeli red kategorije vodi na odgovarajuću filtriranu listu. Desktop i mobilni prikaz preglednički su potvrđeni.

## Sljedivost validacije

| Dokaz | Obuhvat | Rezultat |
| --- | --- | --- |
| Praktičan prikaz u pregledaču | Moderator i Urednik | Validiran |
| Automatizovani testovi | Običan registrovani korisnik, u `CulturalCalendarNavigationButtonsTest`, `CulturalModeratorUxNavigationTest` i `Cr015GuestPublicAccessTest` | Prava potvrđena. Praktična prijava nije izvršena i nije PASS. Vlasnik je prihvatio KK-UX-NAV bez te dodatne praktične provjere |
| Prikaz javnog kalendara | Gost, bez prijave | Pregledački potvrđen u CR-015 na desktopu i mobilnom prikazu. Vlasnička praktična provjera: PASS |

Isti automatizovani testovi provjeravaju i HTML navigacije Moderatora i Urednika. Širine 1920, 1440, 1280, 1024, 768 i 390 px ostaju u obuhvatu korekcije.
