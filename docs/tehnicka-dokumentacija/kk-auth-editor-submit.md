# KK-AUTH-EDITOR-SUBMIT — Zabrana uredničkog slanja moderatorskog nacrta

> **Važeći status (30.12.2026): u produkciji.** Isporučeno kroz PR #112 na `f3545420`, u paketu CR-005–CR-020 koji je vlasnik produkcijski prihvatio. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-25
**Grana:** `fix/kk-editor-moderator-submit-authorization`
**Osnova:** `9a2cc4e46d62d93ec05b40118dbc84854119ea97` (`feature/kk-cr-013-occurrence-expiry-guard`)
**Normativno:** KK-BM-001 v1.1.19 BM-MOD-06; KK-FS-001 v1.1.19 §5.5.5 i BR-028; KK-TS-003 v0.1.33; KK-TS-010 v1.0.36; KK-RG-001 v1.1.27 KEEP

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena |
| Migracija | Nema. Šema i postojeći podaci aplikacione baze nijesu mijenjani |
| Lokalni commit | Izvršen ovim odobrenim lokalnim commitom na grani `fix/kk-editor-moderator-submit-authorization`. Nije na `main` |
| Tehnička validacija | Namjenski 7/7 PASS, 93 asercije. Povezana regresija 385/385 PASS, 2307 asercija |
| Praktična poslovna validacija | Vlasnik je 2026-12-25 potvrdio 2/2 PASS |
| RG-001 | KEEP. KK-AUTH-EDITOR-SUBMIT već je evidentiran. Nema nove projektne skraćenice |
| Produkcija | Nije implementirano. Preostaju integracija i produkciono prihvatanje |

## Ponašanje

Moderatorski nacrt na odobrenje šalje isključivo Moderator sa aktivnim ovlašćenjem za konkretnog Organizatora. Urednik ne vidi akciju „Pošalji na odobrenje“ na uredničkoj listi ni izmjeni Događaja. Direktan HTTP zahtjev na `cultural-event-entries.submit` vraća 403 i ne mijenja status, podatke ni Evidenciju aktivnosti.

`EventLifecycle::submitForApproval()` provjerava stvarnog aktera, aktivno moderatorsko ovlašćenje i pripadnost Događaja Organizatoru. Provjera se ponavlja unutar transakcije nad zaključanim Događajem. Sesijski kontekst se ne koristi kao jedini osnov ovlašćenja.

Urednik zadržava odobravanje, vraćanje na doradu, odbijanje i direktnu objavu sopstvenih uredničkih Događaja. Moderator ne stiče urednička ovlašćenja. CR-009, CR-011, CR-012 i CR-013 ostaju. Tok Manifestacije nije mijenjan.

## Testovi

Namjenski test: `tests/Feature/KkAuthEditorSubmitAuthorizationTest.php`, isključivo nad `opstinakotor_digital_testing`. 7/7 PASS, 93 asercije.

Povezana regresija uredničkog i moderatorskog toka Događaja, CR-008, CR-009, CR-010, CR-011, CR-012 i CR-013: 385/385 PASS, 2307 asercija, uključujući namjenske testove. Puna kolekcija nije pokretana.

Ovi automatski testovi nijesu praktična poslovna validacija vlasnika.

## Praktična poslovna validacija

Vlasnik je 2026-12-25 potvrdio praktičnu poslovnu validaciju KK-AUTH-EDITOR-SUBMIT: **2/2 PASS**.

1. Urednik više nema akciju slanja moderatorskog nacrta na odobrenje.
2. Ovlašćeni Moderator uspješno šalje svoj događaj na odobrenje.

Status: lokalno implementiran i validiran. Lokalno commitovan ovim odobrenim lokalnim commitom. Nije na `main`. Nije produkcija. Preostaju integracija i produkciono prihvatanje. RG-001 = KEEP.
