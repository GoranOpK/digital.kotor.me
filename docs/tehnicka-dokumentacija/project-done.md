# Project done — digital.kotor.me

**Poslednje ažuriranje:** 2026-12-31

Kratka historija značajnih završetaka. Detalji u tematskim `.md` fajlovima ili git istoriji.

---

## 2026-12-31 — Kalendar kulture: produkcijsko prihvatanje CR-021

- Vlasnik je 31.12.2026 produkcijski prihvatio CR-021. Status Closed. PR #116, produkcijski commit `0e8c4522a91b46fe78309c0325596e327b2bda67`. KK testovi 1518/1518 PASS. Konkurentni MySQL testovi 60/60 PASS. Produkcijska tabela manifestacija prije deploya: 0 zapisa. Deploy uspješan. Vlasnik je potvrdio da naslovna strana, javni spisak manifestacija i urednički pregled rade. Detaljni scenariji arhiviranja provjereni su lokalno, bez kreiranja testnih podataka na produkciji. Detalji: [cr-021-automatic-manifestation-archive.md](cr-021-automatic-manifestation-archive.md).

## 2026-12-31 — Kalendar kulture: CR-021 lokalna validacija prihvaćena

- Automatsko arhiviranje manifestacija sa automatskim periodom. Vlasnik je prihvatio lokalnu validaciju i odobrio commit. KK kolekcija 1518/1518 PASS. Konkurentni MySQL testovi 60/60 PASS. Lokalne praktične provjere izvršene. Lična praktična provjera vlasnika nije PASS. Nije produkcija. Detalji: [cr-021-automatic-manifestation-archive.md](cr-021-automatic-manifestation-archive.md).

## 2026-12-30 — Kalendar kulture: produkcijsko prihvatanje CR-005–CR-020

- Vlasnik je prihvatio paket integrisan kroz PR #112 (`f3545420`). Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

## 2026-11-10 — Obrazac 2 shared zaglavlje for both programmes

- Obrazac 2 koristi `@include('partials.obrazac-zaglavlje')` za **zensko** i **omladinsko**; Broj prijave samo na M2 (omladinsko), lijevo
- Shared CSS: Broj/left meta `margin-right: auto` + label `margin-left: auto`; bez `flex-end`
- Pravila/konvencije: eksplicitna provjera oba programa (žensko + mladih)

## 2026-12-30 — Kalendar kulture: produkcijsko prihvatanje CR-005–CR-020

- Vlasnik je prihvatio paket integrisan kroz PR #112 (`f3545420`). Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

## 2026-11-10 — Broj prijave left + Rang lista shared standard

- Obrazac 2/M2: Broj prijave lijevo (uklonjen `flex-end` na `.obrazac-broj-i-naslov`)
- Rang lista: `obrazac-form-page` + dijeljeno zaglavlje/stilovi; ranking tabela zadržava podatke
- Konvencije §4 + Cursor pravilo: lijevi meta + Rang lista u scope dijeljenog standarda

## 2026-11-03 — Obrazac 4 / 4a shared zaglavlje header

- Obrazac 4 i 4a koriste `@include('partials.obrazac-zaglavlje')` umjesto lokalnog plavog `page-header`
- Partial: `resources/views/partials/obrazac-zaglavlje.blade.php`; konvencije §4 + Cursor pravilo zahtijevaju dijeljeni header za izvještaje

## 2026-11-03 — Obrazac M1b visual standard (shared form/print CSS)

- Dijeljeni stilovi: `resources/css/obrazac-form.css` + `@include('partials.obrazac-form-styles')`
- M1a/M1b i M2 (Obrazac 2) koriste `obrazac-form-page`; M2 boje usklađene sa M1b; tabele 22/24/25 `col-actions`
- Cursor pravilo: `.cursor/rules/obrazac-form-visual-standard.mdc`; konvencije: §4 u `project-conventions.md`

## 2026-09-11 — JMB/JMBG plaintext retirement production closeout

- Originalni plan **6/6 CLOSED / PRODUCTION ACCEPTED**
- Kanonski kod: `027067c` `feat(security): add controlled JMB plaintext retirement`
- Prethodni implementacioni commit-i: `cb8fbea` (VALUE-read cutover), `0dd9107` (retirement write-contract), `9d3139e` (precheck); lookup lanac `d9cb132` / `e660f31` / `9d90f6d` / `8b3ac4b` / `0128272`
- Produkcija: precheck PASS → dry-run `total_would_null=72` READY → `JMB_PLAINTEXT_RETIREMENT_ENABLED=true` → apply `total_nulled=72`, svi scope-ovi `post_plaintext_non_null=0` = **PASS**
- Smoke: Obrazac 1a snapshot = **PASS**; Business Plan JMBG snapshot = **PASS**
- Encrypted autoritativan; plaintext fallback OFF; novi upisi ne repopuliraju plaintext
- `users.jmb` UNIQUE ostaje; plaintext kolone **nijesu** dropovane; fizički DROP **izvan** ovog closeout-a
- Dokumentacija: [jmb-encryption.md](jmb-encryption.md). Env: [environment-variables.md](environment-variables.md). Pokazivač u [project-conventions.md](project-conventions.md). DK-RG-001 KEEP.

## 2026-09-10 — JMB Faza D produkcijski deploy i documentation closeout

- Encrypted-first aplikacioni VALUE read: `077a01c` `feat(security): add encrypted-first JMB reads`
- Ugovor: encrypted autoritativan; privremeni plaintext fallback + sanitizovani `plaintext_fallback`; decrypt fail = fail closed
- Granica: `JmbEncryptedReadService`; live identitet `CanonicalIdentityReader`; snapshoti ostaju istorijski
- Faza C dual-write i plaintext uniqueness ostaju; Eloquent JMB accessor nije uveden
- Produkcijska UI verifikacija: profil JMB = PASS; Obrazac 1A JMBG snapshot = PASS; Obrazac 2 / Biznis plan JMBG snapshot = PASS
- Plaintext kolone i dalje postoje u bazi; Faza D nije plaintext-at-rest retirement
- Dokumentacija: [jmb-encryption.md](jmb-encryption.md). DK-RG-001 KEEP.

## 2026-09-10 — JMB Faza C produkcijski deploy i terminološki corrective

- Kanonski naziv dual-write faze: **Faza C** (nema Faze C2; ranija oznaka „C1“ u dokumentaciji je povučena)
- Implementacija neizmijenjena: `3d71cbf` `feat(security): add JMB dual-write synchronization` (git istorija se ne prepisuje)
- Deploy preko Plesk Laravel Toolkit; `php artisan about` = production, Laravel 12.29.0, PHP 8.3.33, Debug OFF
- Kontrolisana `users.jmb` putanja: save OK; dry-run `--scope=users` → scanned 51, would_encrypt 0, already_valid 22, skipped_no_plaintext 29, errors 0 = **PASS**
- Nije tvrđeno da je svaka C write putanja ručno produkcijski testirana
- Faza D tada **nije** bila pokrenuta; plaintext je ostajao autoritativan za read (naknadno isti dan: Faza D closed, v. stavku iznad)
- Dokumentacija: [jmb-encryption.md](jmb-encryption.md). DK-RG-001 KEEP.

## 2026-09-10 — JMB/JMBG enkripcija B1/B2/C documentation closeout

- A: 7 nullable `TEXT` `*_encrypted` kolona; plaintext nedirnut; produkcijska migracija OK (`66ffa35`)
- B1: `JmbEncryptionService` + keyring; deployovano (`06cf729`, sa B2)
- B2 produkcija 2026-09-10: dry-run 0 grešaka; apply = **71 encrypted**, 0 errors; drugi run = **71 already_valid**, 0 novo, 0 mismatch
- Faza C (tada još dokumentovana kao „C1“): PO-usvojeno; na `origin/main` `3d71cbf`; u trenutku tog dokumentacionog closeout-a još **nije** bila deployovana (naknadno: v. stavku iznad)
- Plaintext i dalje postoji; Faza D tada **nije** bila pokrenuta; plaintext se ne uklanja (naknadno isti dan: Faza D closed, v. stavku iznad)
- Dokumentacija: [jmb-encryption.md](jmb-encryption.md). DK-RG-001 KEEP. Bez koda / migrate / backfill / deploy u tom closeout-u.

## 2026-09-06 — DK-TS-002 / D15 Step 8 production closeout

- Capability i logički cutover = **PO USVOJENO / CLOSED / PRODUCTION PASS**
- GATE 1 PASS (N=67; Step 7 dry-run PASS; APPLY NOT REQUIRED; verify 17/31/0 blockers)
- GATE 2 PASS (`canonical_read=true`, `canonical_write=true`, freeze=false, EP identity flows=false)
- Kanonski identitet je produkcioni autoritet; **R1 ACTIVE**
- Dokumentacija: `DK-TS-002` v1.0.1 §14.1 (status-only). BM/FS KEEP. DK-RG-001 KEEP.
- Kasnije D15 faze (stabilizacija, mirror OFF, CONTRACT, DROP) ostaju OPEN i **ne** drže Step 8 otvorenim.

---

## 2026-07-23 — Zaštita od duplikata + fingerprint dijagnostika

- Backend: binarni SHA-256 + (za ≥2 slike) normalizovani Imagick pixel fingerprint (`DocumentImageFingerprint`)
- Frontend: `name` + `size` + `lastModified` (UX)
- Artisan: `document:fingerprint-check` / `--compare` (Toolkit, bez SSH)
- Produkcijska verifikacija: PHP 8.3, Imagick, peak ~26 MB; PASS (multi-frame UNSUPPORTED očekivano)
- Commiti: `22e1116` (binarni duplikati), `ad85fce` (dijagnostika); v. [document-library-and-mega.md](document-library-and-mega.md)

## 2026-07-22 — Biblioteka dokumenata (Paket 2D — Smart PDF)

- Limiti: slike 2 MB; PDF **aplikaciono** 20 MB; kvota 20 MB
- Shared hosting: efektivni PHP upload trenutno **2M** (Default) — 20 MB proradi nakon povećanja limita kod provajdera
- `PdfOptimizer` (PHP Imagick): mali PDF pass-through; veliki PDF ~200 DPI grayscale; ako veći → original
- Config: `config/document_library.php` + `.env.example` (`DOCUMENT_LIBRARY_*`)
- Produkcijski `pdf:check` READY; CLI ImageMagick nije potreban za novi PDF tok
- Produkcijski `.env` / DELETE_LOCAL nedirani u ovom paketu
- Dokumentacija: [document-library-and-mega.md](document-library-and-mega.md), [environment-variables.md](environment-variables.md), [deployment-and-cron.md](deployment-and-cron.md)

## 2026-07-22 — Biblioteka dokumenata (Paket 2C)

Commit (lokalno; u trenutku pisanja bez push/deploy): `b3972de` — `fix: improve document upload processing and storage limits`

- Queue worker: `--sleep=1 --tries=3 --timeout=300 --max-time=55`, bez `--stop-when-empty`; flock lock u `storage/framework/queue-worker.lock`
- UX: „Dokument je uspješno otpremljen. Obrada je u toku.“ / „Dokument je uspješno sačuvan.“
- Kvota: izvor `user_documents.file_size`; cloud dokumenti više se ne preskaču; archive tabela se ne sabira
- Limiti: 2 MB po ulaznom fajlu; finalni merge smije > 2 MB; cleanup pri prekoračenju kvote
- Dokumentacija: [document-library-and-mega.md](document-library-and-mega.md), [deployment-and-cron.md](deployment-and-cron.md), [environment-variables.md](environment-variables.md)

## 2026-07-08 — Kalendar kulture: vidljivost input polja

- U formi `Kalendar kulture → Novi događaj` i `Uredi događaj` dodati diskretni stilovi za polja (`border`, blagi `bg`, focus ring) da inputi budu jasno vidljivi korisniku.
- U kategorije događaja dodata stavka `Nešto drugo`.
- Polje vremena preimenovano u `Sa početkom u:` i dodato opciono polje `Do:` uz validaciju da je početak prije završetka.
- U Kalendaru kulture kartice događaja u **Pregledu**, **Arhivi**, **Istaknutim događajima** i **Narednim događajima** otvaraju novu stranicu detalja (`cultural-calendar.show`).
- U detalju događaja dugme `Nazad` vraća korisnika na prethodnu sekciju (`back` parametar), umjesto uvijek na pregled.
- Newsletter: status poruke pomjerene na vrh stranice; e-mail polje učinjeno čitljivim; welcome mail se više ne šalje pri ponovnoj prijavi već aktivne adrese.
- Newsletter e-mail polje više se ne popunjava automatski prijavljenom adresom nakon osvježavanja stranice.
- Dodata checklista testiranja prije objave: `cultural-calendar-test-checklist.md`.
- Ažurirani indeksi dokumentacije (`README.md`, `project-status-next-steps.md`, `cultural-calendar.md`) sa referencom na checklistu.

## 2026-06-30 — Odgovori tima (dokumentacija)

- Zvaničan izvor Odluke: **katalog propisa** / **Službeni list**
- PDF uputstvo: potvrđena putanja `public/pdf/uputstvo-zensko-preduzetnistvo.pdf`
- Prioritet cjelina: mladi konkurs → plaćanja → tenderi
- `APP_ENV` / `APP_DEBUG` na produkciji prilagođeno
- `evaluator` / stare rute — zadržano do kraja tekućeg konkursa
- Stub moduli — namjerno vidljivi u UI

## 2026-06-30 — Dokumentacioni sistem

- Kreiran `docs/tehnicka-dokumentacija/project-conventions.md` sa pravilima održavanja dokumentacije.
- Kreirani meta-fajlovi u `docs/tehnicka-dokumentacija/`: `project-status-next-steps.md`, `project-todo.md`, `project-done.md`, `handoff-new-chat.md`.
- Kreirana tematska dokumentacija u istom folderu (arhitektura, moduli, uloge, lifecycle prijave, MEGA, kalendar, baza, env, deploy, stubovi).
- Meta-fajlovi i README indeks konsolidovani u `docs/tehnicka-dokumentacija/README.md`.
- Meta-fajlovi (`project-*.md`, `handoff-new-chat.md`) premješteni iz `docs/` u `docs/tehnicka-dokumentacija/`.
- Obrisan suvišan `docs/README.md` — ulaz je root `README.md` + `docs/tehnicka-dokumentacija/README.md`.
- U dokumentaciju unesen konceptualni model: platforma + cjeline (kalendar, žensko preduzetništvo); pravilo za buduće cjeline.
- Dokumentovan tok razvoja (lokalno → GitHub → Plesk deploy) i ograničenja Laravel Toolkit-a na produkciji.
- Pojašnjen praktični model: razvoj na lokalnim računarima → GitHub `main` → Plesk; objava cjeline preko dashboard linka.
- Kreiran [project-operations.md](project-operations.md) — tim, Git, jezik, MEGA/mail, backup, scheduled tasks.
- Ranije: premještena operativna dokumentacija iz root-a u `docs/tehnicka-dokumentacija/`.
- Ranije: korisničko uputstvo `UPUTSTVO_ZENSKO_PREDUZETNISTVO.md`, PDF dugme na stranici konkursa (`competitions.guide.pdf`).

## Ranije (v. git / tematski fajlovi)

- MEGA browser upload integracija — v. `MEGA_BROWSER_UPLOAD_SETUP.md`, `MEGAJS_SETUP_COMPLETE.md`
- Adresa + grad (Kotor validacija), PIB 9 cifara — v. `business-rules.md`
- Finansijski prikaz na statusu prijave (biznis plan / budžet konkursa)
