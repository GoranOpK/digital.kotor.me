# CR-010 — Odgađanje održavanja sa određivanjem novog termina

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Datum:** 2026-12-23
**Grana:** `feature/kk-cr-010-postpone-modal`
**Osnova:** `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb`
**Normativno:** KK-BM-001 v1.1.8 BM-TR-22; KK-FS-001 v1.1.8 BR-383; KK-TS-004 v0.1.19 §17; KK-CR-REG-001 v0.23

## Stanje

| Sloj | Stanje |
| --- | --- |
| Lokalna implementacija | Izvršena i lokalno commitovana kao `7fd0c1a870b164717a339f356d938851d9c80503` |
| Tehnička validacija | Izvršena; završna kontrola 2026-12-23 |
| Praktična poslovna validacija | Vlasnik je 29.12.2026 prihvatio dosadašnji obuhvat. Preostali funkcionalni scenariji pokriveni postojećim automatskim testovima. Potvrda pojedinačnih modala nije izvršena i nije PASS |
| Produkcija | Nije implementirano |

## Ponašanje

Urednik i Moderator koriste isti raspored sekcija i isti modal „Odgodi održavanje“. Na Planiranom Održavanju lijeva sekcija ima polje „Razlog odgađanja (opciono)“ i dugme „Odgodi“. Klik prenosi razlog u modal, gdje ostaje izmjenjiv. Razlog odgađanja je opcioni. Checkbox „Odredi novi termin“ prikazuje novi datum, vrijeme, cjelodnevnost i lokaciju. Vrijeme i lokacija se unaprijed popunjavaju. Bez novog termina isto Održavanje prelazi u Odgođen. Sa novim terminom isto Održavanje dobija novi datum, vrijeme i lokaciju i završava u Planiran. Naknadna akcija je „Odredi novi termin“ i koristi isti modal bez razloga odgađanja. Novo Održavanje se ne kreira. Cijela radnja je jedna transakcija. CR-005 ostaje. EV-14 se evidentira kada se lokacija stvarno promijeni. Newsletter ne tvrdi izmjenu datuma ili vremena ako se oni nijesu promijenili. Ovlašćenja i otkazivanje ostaju.

Kolona `cultural_occurrences.lifecycle_version` je `unsignedBigInteger` sa podrazumijevanom vrijednošću 0. Postojeći redovi dobijaju 0. Svaka uspješna lifecycle akcija povećava verziju u istoj transakciji. Poslije zaključavanja zapisa sistem provjerava očekivanu verziju. Zastarjeli, dvostruki i konkurentni zahtjevi se odbijaju. GET_LOCK i token sesije nijesu zadržani jer redno zaključavanje, otisak stanja i verzija pokrivaju preklapajuće i uzastopne identične zahtjeve.

Migracija je izvršena samo na lokalnoj bazi `opstinakotor_digital` i izolovanoj testnoj bazi `opstinakotor_digital_testing`, obje na `127.0.0.1`. Postojeći lokalni redovi ostali su 37, zbir identifikatora 776, sve verzije 0.

## Testovi

- `tests/Feature/Cr010OccurrencePostponeTest.php`
- `tests/Feature/Cr010OccurrencePostponeHttpTest.php`
- `tests/Feature/Cr010OccurrencePostponeConcurrencyTest.php`
- `tests/Support/cr010_occurrence_concurrency.php`

Namjenski, autorizacioni, lifecycle i konkurentni testovi 2026-12-23: 102/102 PASS, 623 asercije. Obuhvat: `Cr010OccurrencePostponeTest`, `Cr010OccurrencePostponeHttpTest`, `Cr010OccurrencePostponeConcurrencyTest`, `CulturalEditorOccurrenceResumeTest`, `CulturalEventEntryPublishedLifecycleTest`, `CulturalModeratorEventCancelTest`, `CulturalModeratorOccurrenceStatusTest`, `CulturalPatch063Phase5LifecycleReasonsTest`, `Cr006ModeratorOccurrenceEditUiTest`, `Cr007OccurrenceGeneratorHttpTest`. Puna kolekcija: 4283 testa, 4206 PASS, 54 BASELINE FAIL (12 errors i 42 failures), 23 preskočena, 49511 asercija. Nijedan neuspjeli test nije iz Kalendara kulture. `npm run build` PASS (vite 7.1.6; `app-CxWI5KZa.css`, `app-BJN9wHLa.js`). `git diff --check` čist.

Vlasnik je praktično potvrdio ispravan rad CR-010 kod Urednika i Moderatora i usvojeni vizuelni prikaz sekcija odgađanja i otkazivanja Održavanja. Vlasnik je 29.12.2026 prihvatio dosadašnju praktičnu validaciju. Preostali funkcionalni scenariji pokriveni su postojećim automatskim testovima. Zajednički vizuelni standard modalnih prozora je usvojen i lokalno primijenjen; vlasnička praktična potvrda svakog pojedinačnog modala nije izvršena i nije evidentirana kao PASS. CR-010 ostaje In Progress. CR-007 ostaje In Progress. CR-008 nije implementiran. CR-009 je lokalno implementiran i lokalno commitovan na grani `feature/kk-cr-009-direct-publish`. Javni PDF moderatorskog uputstva nije zamijenjen.
