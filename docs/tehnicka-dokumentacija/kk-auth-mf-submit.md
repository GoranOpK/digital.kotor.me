# KK-AUTH-MF-SUBMIT — Zabrana uredničkog slanja moderatorske manifestacije

> **Važeći status (30.12.2026): u produkciji.** Isporučeno kroz PR #112 na `f3545420`, u paketu CR-005–CR-020 koji je vlasnik produkcijski prihvatio. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-25
**Grana:** `fix/kk-manifestation-submit-authorization`
**Osnova:** `59f5fd552ba2dc9f94ddf27884e887425ed660be` (`feature/kk-cr-014-homepage-manifestations`)
**Normativno:** KK-BM-001 v1.1.25 BM-MOD-06; KK-FS-001 v1.1.25 BR-323; KK-TS-005 v0.1.14; KK-TS-010 v1.0.40; KK-RG-001 v1.1.32 UPDATE

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Nema. Šema i postojeći podaci aplikacione baze nijesu mijenjani |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom na grani `fix/kk-manifestation-submit-authorization`. Nije na `main` |
| Tehnička validacija | Namjenski 8/8 PASS, 108 asercija. Povezana regresija 129/129 PASS, 1008 asercija |
| Praktična poslovna validacija | Vlasnik je 2026-12-25 potvrdio urednički prikaz i uspješnu direktnu objavu platformske Manifestacije. Moderatorsko slanje i serverska autorizacija evidentirani su kao automatski provjereni |
| RG-001 | UPDATE. KK-AUTH-MF-SUBMIT već je evidentiran. Nema nove projektne skraćenice |
| Produkcija | Nije implementirano. Preostaju integracija i produkciono prihvatanje |

## Ponašanje

Manifestaciju organizatora na odobrenje šalje isključivo Moderator sa aktivnim ovlašćenjem za tog Organizatora. Urednik ne vidi akciju „Pošalji na odobrenje“ na uredničkoj listi ni izmjeni Manifestacije. Direktan HTTP zahtjev na `cultural-manifestations.submit` vraća 403 i ne mijenja status, podatke ni Evidenciju aktivnosti.

`ManifestationLifecycle::submitForApproval()` zadržava zabranu slanja Urednik-kreirane Manifestacije, zatim provjerava stvarnog aktera, aktivno moderatorsko ovlašćenje i pripadnost Manifestacije Organizatoru. Provjera se ponavlja unutar transakcije nad zaključanom Manifestacijom. Sesijski kontekst se ne koristi kao jedini osnov ovlašćenja.

Urednik zadržava direktnu objavu Urednik-kreiranih Manifestacija, odobravanje, vraćanje na doradu i ostala odobrena ovlašćenja. Model pripadnosti Manifestacije Organizatoru nije mijenjan. Porijeklo toka i dalje određuje kreator, ne `organizer_id` (BR-321). Urednik-kreirana Manifestacija sa dodijeljenim Organizatorom ostaje na direktnoj objavi.

CR-005 pravila perioda i usklađenosti, CR-011 indikator i CR-014 naslovni prikaz ostaju.

## Lokalni urednički nacrt sa Organizatorom

Read-only provjera lokalne aplikacione baze `opstinakotor_digital` 2026-12-25: nema Urednik-kreiranog nacrta sa dodijeljenim Organizatorom. Postojeći urednički nacrt `Test manifestacija Urednik` nema Organizatora i ostaje na direktnoj objavi. Novi poslovni tok nije uveden.

## Testovi

Namjenski test: `tests/Feature/KkAuthMfSubmitAuthorizationTest.php`, isključivo nad `opstinakotor_digital_testing`. 8/8 PASS, 108 asercija.

Povezana regresija lifecycle-a, uredničkog i moderatorskog UI-ja, CR-005 perioda, cover lifecycle-a, domena, javnog portala, Evidencije, CR-011, CR-014 i KK-AUTH-EDITOR-SUBMIT: 129/129 PASS, 1008 asercija, uključujući namjenske testove. Puna kolekcija nije pokretana.

Ovi automatski testovi nijesu zamjena za vlasničku praktičnu potvrdu uredničkog prikaza i direktne objave.

## Praktična poslovna validacija

Vlasnik je 2026-12-25 praktično potvrdio:

1. Urednički prikaz Manifestacija: akcija „Pošalji na odobrenje“ nije dostupna.
2. Uspješnu direktnu objavu platformske Manifestacije.

Moderatorsko slanje i serverska autorizacija evidentirani su kao automatski provjereni namjenskim testovima. Nijesu evidentirani kao vlasnička praktična potvrda.

Status: lokalno implementiran i prihvaćen. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije na `main`. Nije produkcija. Preostaju integracija i produkciono prihvatanje. RG-001 = UPDATE.
