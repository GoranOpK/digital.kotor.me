# Deploy, cron i Artisan komande

**Poslednje ažuriranje:** 2026-12-31
**Izvor u kodu:** root PHP skripte, `routes/console.php`, `app/Console/Commands/`, `queue-worker.php`

Detaljni Plesk vodiči: [PLESK_FINAL_INSTRUCTIONS.md](PLESK_FINAL_INSTRUCTIONS.md), [PLESK_DELETE_EXPIRED_CRON.md](PLESK_DELETE_EXPIRED_CRON.md).
Biblioteka dokumenata / queue tok: [document-library-and-mega.md](document-library-and-mega.md).

---

## Tok razvoja i deploya (važeće)

**Model:** razvoj na **lokalnim računarima** (više računara u timu) → **GitHub** (`main`) → **Plesk pull/deploy** na `digital.kotor.me`. Na serveru **nema** zasebnog staging domena; jedna instalacija služi korisnicima, a cjeline u izradi ostaju skrivene dok se ne objave.

```
Lokalni računari — razvoj i testiranje
        ↓  git status → razriješiti → push
GitHub — grana **main**
        ↓  Plesk Git pull/deploy (kad tim odluči)
digital.kotor.me
        ├── vidljivo korisnicima: platforma + objavljene cjeline
        └── na serveru ali skriveno: cjeline u izradi (bez linka na dashboardu)
```

| Faza | Gdje | Napomena |
|------|------|----------|
| Razvoj | **Lokalni računari** | Praksa isključivo: računar → GitHub → server |
| Verzionisanje | GitHub (`main`) | Prije pusha: provjera `git status` |
| Deploy | Plesk Git | Kolega ili vlasnik, **kad se ukaže potreba** |
| Objava cjeline | Server + UI | Dashboard: polje/ikonica/link; v. ispod |
| Operativa na serveru | Plesk + **Laravel Toolkit** | Artisan, Composer, Node, cron — v. ispod |

Detalji tima, grana, jezika: [project-operations.md](project-operations.md).

**Važno za AI agente i developere:**

- Na serveru **ne pretpostavljati** direktan SSH — koristiti **Laravel Toolkit**.
- Na produkciju ide **samo `main`**; feature branch-eve ne dirati bez dogovora tima.
- Cjeline u izradi **nisu** za krajnje korisnike dok tim ne objavi (obično link na dashboardu).

### Objavljivanje cjeline (razvoj → produkcija za korisnike)

| Stanje | Ko vidi | Pravilo |
|--------|---------|---------|
| **Platforma** + **objavljena cjelina** | Korisnici | Normalan rad portala |
| **Cjelina u izradi** (kod na serveru, nije objavljena) | Ne korisnici | Nema pristupa preko dashboarda / glavnog UI toka |
| **Objava** (odluka tima) | Korisnici | **Dashboard:** novo polje, ikonica ili link na cjelinu; po potrebi i admin status (npr. `published`) |

**Primjeri u kodu (dopuna, ne zamjena za dashboard objavu):**

| Cjelina | Dodatno u kodu |
|---------|----------------|
| Konkurs (žensko preduzetništvo) | `Competition.status`: `draft` → `published`; javna lista: `published` + `type=zensko` |
| Događaj (kalendar) | `CulturalEvent.status`: `draft` → `published` |
| Nova cjelina | Eksplicitna najava tima + dashboard link + mehanizam po dogovoru |

Detalji: [application-lifecycle.md](application-lifecycle.md), [project-operations.md](project-operations.md#objava-završene-cjeline).

---

## Plesk i Laravel Toolkit

Hosting je pod **Pleskom** — postoje ograničenja u odnosu na tipičan VPS sa punim shell pristupom.

### Šta je dostupno u Laravel Toolkit-u

| Modul | Namjena |
|-------|---------|
| **Dashboard** | Pregled Laravel projekta na domenu |
| **Artisan** | Polje za unos Artisan komandi (npr. `migrate --force`) |
| **Composer** | Polje za Composer komande (npr. `install --no-dev`) |
| **Node.js** | Polje za npm/Node komande (npr. `ci`, `run build`) |
| **Scheduled Tasks** | Zakazani zadaci (cron) |
| **Queue** | Upravljanje queue worker-om (`QUEUE_CONNECTION=database`) |

Artisan, Composer i Node.js imaju **tekstualno polje** u koje se upisuje komanda (bez prefiksa `php artisan` u Artisan polju — samo argumenti komande, npr. `about`, `migrate --force`).

### Tipičan deploy nakon pull-a sa GitHub-a

Redosled (u Toolkit poljima, ne u SSH):

1. **Composer:** `install --no-dev --optimize-autoloader`
2. **Node.js:** `ci` zatim `run build` (ako su mijenjani frontend assets)
3. **Artisan:** `migrate --force` (ako ima novih migracija)
4. **Artisan (opciono):** `config:cache`, `route:cache`, `view:cache` — samo ako je usklađeno sa načinom deploya; trenutno na serveru cache često **nije** uključen (v. `php artisan about` ispod)
5. Provjera: **Artisan:** `about`

Migracije i dijagnostika **ne pokretati** lokalno u ime produkcije — samo lokalno za dev ili na serveru kroz Toolkit kad vlasnik projekta to traži.

---

## Produkcijsko okruženje (snimak sa servera)

Izvor: Laravel Toolkit → Artisan → `about` (stanje na `digital.kotor.me`, jun 2026).

| Stavka | Vrijednost |
|--------|------------|
| Application Name | Digital Kotor |
| Laravel | 12.29.0 |
| PHP | 8.3.31 |
| Composer (Toolkit) | 2.10.1 |
| Node.js | 23.11.1 (+ npm) |
| APP_URL | digital.kotor.me |
| Timezone | Europe/Belgrade |
| Database | mysql |
| Cache / Session / Queue | database |
| Mail | smtp |
| `public/storage` | LINKED |
| Views | CACHED |
| Config / Routes / Events cache | NOT CACHED |

**Napomena (operativno):** u snimku je `Environment: local` i `Debug Mode: ENABLED`. To je zabilježeno stanje sa servera; promjena `.env` na produkciji zahtijeva dogovor i deploy kroz uobičajeni Plesk/Git tok — ne mijenjati bez eksplicitnog zahtjeva.

Detalji env varijabli: [environment-variables.md](environment-variables.md#produkcija-digitalkotorme).

---

## Hosting model

- **Plesk** na produkciji (`digital.kotor.me`)
- Document root: `public/`
- Cron često preko **„Run a PHP script“**, ne `php artisan schedule:run` za sve zadatke

Komentar u `routes/console.php`:

> Schedule nije korišćen za delete-expired jer Plesk Scheduled Tasks ne pokreće pouzdano `schedule:run`.

**Provjera:** document root treba biti `public/`, da root skripte (npr. `queue-worker.php`) ne budu javno dostupne kao obične URL stranice.

---

## Backup (Plesk)

- **Dnevno**, automatski: backup **baze** i **cijelog sajta**
- Tim ne pokreće ručno — Plesk konfiguracija

---

## Zakazani zadaci na produkciji (važeće)

Izvor: Plesk **Scheduled Tasks** + Laravel Toolkit (jun 2026; worker args ažurirani jul 2026 — `b3972de`).

### Laravel Toolkit → Scheduled Tasks (Artisan)

Produkcija poziva Artisan komande **direktno** (Toolkit Scheduled Tasks). **Ne** dodavati `php artisan schedule:run` ako bi to udvostručilo iste poslove.

| Komanda | Interval (cron) | Napomena |
|---------|-----------------|----------|
| `cultural-calendar:send-newsletter` | `0 */6 * * *` | Kanonski redovni Newsletter (`first_include`) |
| `cultural-calendar:send-newsletter-priority` | `*/5 * * * *` | Kanonski prioritetni Newsletter (`priority_change`) |

Legacy `cultural-calendar:send-weekly-newsletter` **nije** kanonski invoker; runtime slanje je isključeno. **Ne** zakazivati je u Plesku.

### Plesk Scheduled Tasks (PHP skripte / ostalo)

| Zadatak | Namjena |
|---------|---------|
| `digital.kotor.me/cleanup-temp-downloads.php` | Temp fajlovi MEGA downloada |
| `digital.kotor.me/queue-worker.php` | Queue worker — v. sekciju ispod |
| `digital.kotor.me/delete-expired-documents.php` | Istekli dokumenti (`documents:delete-expired`) |
| `digital.kotor.me/find-node-path.php` | Dijagnostika/putanja (na serveru; možda nije u repou) |
| `php artisan competitions:send-candidates-list` | Email lista kandidata |
| `digital.kotor.me/artisan` sa argumentom `cultural-calendar:process-event-lifecycle` | Lifecycle Kalendara kulture. **Run a PHP script**, PHP 8.3.38, svakih 15 minuta. Evidentirano 30.12.2026. |

Lifecycle zadatak je ranije padao sa `php: command not found`. Dana 30.12.2026 svih osam prethodno pauziranih zakazanih zadataka vraćeno je u aktivno stanje.

**Queue connection:** `QUEUE_CONNECTION=database`.

---

## Queue worker (`queue-worker.php`)

Plesk Scheduled Task pokreće skriptu **jednom u minuti**. Ovo je **praktično rješenje za Plesk**, ne stalni Supervisor/systemd daemon. Dugoročno se Supervisor može razmotriti ako hosting to omogući — **nije** trenutna produkcijska konfiguracija.

### Argumenti (važeće)

```text
php artisan queue:work
  --sleep=1
  --tries=3
  --timeout=300
  --max-time=55
```

- `--stop-when-empty` se **više ne koristi** (worker više ne izlazi odmah kad je red prazan)
- Worker ostaje aktivan do ~55 s; bez poslova provjerava red približno svake sekunde (`--sleep=1`)
- Nakon `max-time` uredno se gasi; sljedeći cron ciklus ga ponovo pokreće

### Lock (sprečavanje preklapanja)

| Stavka | Vrijednost |
|--------|------------|
| Lock fajl | `storage/framework/queue-worker.lock` |
| Mehanizam | `flock(LOCK_EX \| LOCK_NB)` |
| Druga instanca (lock zauzet) | mirno `exit 0` |
| Greška otvaranja lock fajla / lock dir | `exit 1` |
| Oslobađanje | u `finally` |

Samo jedna instanca smije obrađivati red.

---

## Root PHP skripte (u repou)

| Fajl | Poziva | Napomena |
|------|--------|----------|
| `delete-expired-documents.php` | `documents:delete-expired` | U Plesk Scheduled Tasks |
| `cleanup-temp-downloads.php` | `documents:cleanup-temp-downloads --minutes=5` | U Plesk Scheduled Tasks |
| `queue-worker.php` | `queue:work --sleep=1 --tries=3 --timeout=300 --max-time=55` | U Plesk Scheduled Tasks + flock |
| `recalculate-storage.php` | `storage:recalculate` | Po potrebi |

---

## Laravel scheduler (u kodu)

U `routes/console.php` su registrovani:

* `cultural-calendar:send-newsletter` (tehnički default 6h);
* `cultural-calendar:send-newsletter-priority` (tehnički default 5 min);
* `cultural-calendar:process-event-lifecycle` (svakih 15 min).

Na produkciji se Newsletter **ne** oslanja na `php artisan schedule:run`. Invokeri su Toolkit Scheduled Tasks (v. tabela iznad). Ne uključivati i `schedule:run` i direktne Newsletter komande istovremeno.

---

## Artisan komande (`app/Console/Commands/`)

| Komanda | Namjena |
|---------|---------|
| `documents:delete-expired` | Briše istekle `UserDocument` (lokalno + MEGA) |
| `documents:cleanup-temp-downloads` | Temp fajlovi MEGA downloada |
| `documents:cleanup-orphaned` | Orphan fajlovi |
| `storage:recalculate` | Rekalkulacija kvote korisnika |
| `cultural-calendar:send-newsletter` | Kanonski redovni Newsletter (`first_include`) |
| `cultural-calendar:send-newsletter-priority` | Kanonski prioritetni Newsletter (`priority_change`) |
| `cultural-calendar:process-event-lifecycle` | Završavanje isteklih održavanja i automatsko arhiviranje |
| `cultural-calendar:preview-manifestation-archive` | READ-ONLY pregled posljedica naredne periodične obrade. Ne mijenja statuse, podatke ni evidenciju i ne šalje obavještenja. Nije zakazana. CR-021, produkcijski prihvaćen 31.12.2026. |
| `cultural-calendar:send-weekly-newsletter` | Legacy; runtime slanje **isključeno** — ne koristiti |
| `competitions:send-candidates-list` | Email lista kandidata |
| `upload:check-settings` | Dijagnostika uploada |
| `imagemagick:check` | Provjera ImageMagick (Imagick + convert; PNG → PDF) |
| `pdf:check` | PDF podrška: Imagick, CLI, Ghostscript, PDF read/write, PDF → PDF, multi-page |
| `document:fingerprint-check` | Pixel/binarni fingerprint duplikata (`DocumentImageFingerprint`); izolovani probe |
| `document:fingerprint-check --compare` | Poredi `storage/app/document-fingerprint-input/capture01.png` i `capture05.png` |
| `path:show` | Ispis `base_path()` |
| `jmb:backfill-encrypted` | Faza B2: plaintext JMB/JMBG → paralelne `*_encrypted` kolone. **Nije cron.** Produkcijski apply + verifikacija izvršeni 2026-09-10 (71 encrypted, zatim 71 `already_valid`, 0 grešaka). **Važeće:** dok je `JMB_PLAINTEXT_RETIREMENT_ENABLED=true`, komanda **odbija** rad. Detalji: [jmb-encryption.md](jmb-encryption.md), env: [environment-variables.md](environment-variables.md#jmbjmbg-enkripcija) |
| `jmb:backfill-lookup` | Lookup digest backfill za `users` / `physical_person_identities`. **Nije cron.** U retirement mode-u **odbija** rad. |
| `jmb:precheck-plaintext-retirement` | Read-only pre-retirement verifier 7 plaintext kolona. **Nije cron.** Produkcijski PASS izvršen prije enable. Nakon `JMB_PLAINTEXT_RETIREMENT_ENABLED=true` **odbija** rad (očekivano). |
| `jmb:retire-plaintext` | Null-uje 7 plaintext JMB/JMBG kolona. **Nije cron.** Produkcijski apply 2026-09-11 = **PASS**, `total_nulled=72`, svi scope-ovi `post_plaintext_non_null=0`. **Ne pokretati ponovo.** Encrypted/lookup nedirnuti. Evidencija: [jmb-encryption.md](jmb-encryption.md#17-produkcijski-plaintext-retirement-closeout--2026-09-11) |

### PDF dijagnostika na Plesku (bez SSH)

Korisnik **nema** SSH / klasičan CLI. Pokretanje:

1. Plesk → **Laravel Toolkit** → **Artisan**
2. Unijeti: `pdf:check` (bez prefiksa `php artisan`)
3. Tumačenje:
   - `READY FOR PDF OPTIMIZATION` — ključni testovi prošli (PDF read, write, PDF → PDF, multi-page); exit `0`
   - `PDF OPTIMIZATION BLOCKED` — Paket 2D ostaje blokiran **na osnovu produkcijskog** rezultata; exit `1`
4. `imagemagick:check` ostaje za brzi Imagick/convert pregled; **ne** zamjenjuje `pdf:check`

Napomena: ako `gs` nije na PATH-u, a PDF testovi ipak PASS, komanda upozorava da delegate funkcionalno radi.

Lokalni BLOCKED (npr. bez Imagick na razvojnom PHP-u) **nije** dokaz da je produkcija blokirana — uvijek ponovo pokrenuti `pdf:check` u Toolkit-u nakon deploya.

### Fingerprint dijagnostika na Plesku (`document:fingerprint-check`)

Isti Toolkit tok kao `pdf:check` (bez SSH):

1. Plesk → **Laravel Toolkit** → **Artisan**
2. Unijeti: `document:fingerprint-check` ili `document:fingerprint-check --compare`
3. Tumačenje:
   - `DOCUMENT FINGERPRINT CHECK READY` — nema FAIL; exit `0`
   - `DOCUMENT FINGERPRINT CHECK FAILED` — postoji FAIL; exit `1`
   - `UNSUPPORTED` (npr. multi-frame TIFF) **ne** mora biti FAIL; prikazuje se odvojeno
4. Temp probe: `storage/app/document-fingerprint-diagnostics/` (briše se nakon rada)
5. `--compare` čita (ne briše) fajlove iz `storage/app/document-fingerprint-input/`

**Produkcijska verifikacija (2026-07-23):** PHP 8.3 + Imagick; peak memory ~**26 MB**; automatski testovi PASS; multi-frame **UNSUPPORTED** (očekivano). Detalji: [document-library-and-mega.md](document-library-and-mega.md#fingerprint-dijagnostika-documentfingerprint-check).

### PHP upload limiti za PDF do 20 MB (Paket 2D) — shared hosting

Produkcija je na **shared hostingu**. U Plesk PHP Settings vrijednosti su **Default** i **nisu izmjenjive** korisnikom (mogu se mijenjati samo PHP verzija i FastCGI/PHP-FPM).

| Setting | Trenutno (Default) | Zatražiti od hosting provajdera |
|---------|-------------------|----------------------------------|
| `upload_max_filesize` | **2M** | **25M** |
| `post_max_size` | **8M** | **32M** (> upload_max) |
| `memory_limit` | **128M** | ostaje; 256M samo ako OOM nakon smoke testa |
| `max_execution_time` | 30 | po potrebi nakon testa |

**Aplikacija** podržava PDF do **20 MB**. **Trenutna produkcija** efektivno prima samo do **2 MB** (PHP odbija veći request prije Laravela). To **nije** ograničenje Laravel aplikacije.

Ako provajder ne može povećati limite, efektivni produkcijski upload limit ostaje **2 MB**. Funkcionalnost od 20 MB postaje dostupna tek nakon što hosting poveća PHP limite. Produkcijski `.env` se zbog ovoga **ne** mijenja.

---

## npm skripte

| Skripta | Namjena |
|---------|---------|
| `npm run build` | Produkcijski frontend assets |
| `npm run dev` | Vite dev server |
| `npm run delete-expired-mega` | Standalone MEGA delete (`scripts/delete-expired-mega.js`) |

---

## Node.js zahtjev

MEGA upload/delete zahtijeva `node` u PATH-u ili `NODE_BINARY` u `.env`. Cron okruženje mora imati pristup Node-u.

---

## Deploy checklist (opšti)

V. [PRE_DEPLOY_CHECKLIST_MEGA_DELETE.md](PRE_DEPLOY_CHECKLIST_MEGA_DELETE.md).

Sažetak (na **produkciji** kroz Laravel Toolkit, nakon Plesk Git deploy-a):

1. Composer: `install --no-dev --optimize-autoloader`
2. Node.js: `ci` → `run build`
3. Artisan: `migrate --force`
4. Artisan: `about` (provjera)
5. Scheduled Tasks / root PHP skripte za cron (v. ispod)
6. Provjeriti `MEGA_*` i mail u `.env` na serveru (ne u git-u)
7. **KK-BUG-001:** na produkciji read-only provjeriti da `public/storage` postoji i pokazuje isključivo na `storage/app/public`. Ako link nedostaje, a konfiguracija javnog diska je ispravna, uspostaviti `php artisan storage:link` samo uz odobrenje. Ako postoji neispravan link ili direktorijum, ne brisati ni prepisivati bez odobrenja. Potvrditi HTTP dostupnost stvarne uploadovane naslovne fotografije događaja i manifestacije, sa odgovarajućim Content-Type, i da podrazumijevane fotografije ostaju dostupne. Simbolički link se ne unosi u Git. Lokalni `public/storage` link nije zamjena za ovu produkcijsku provjeru. **Ishod 30.12.2026:** Funkcionalni javni pristup uploadovanoj fotografiji na produkciji potvrdio je vlasnik 30.12.2026. Tehnički tip i odredište simboličkog linka nijesu potvrđeni, jer Tinker provjera nije dala upotrebljiv rezultat. Izostanak rezultata ne znači da je link neispravan.
8. **GD:** u odgovarajućem PHP okruženju, uključujući CLI i web/PHP-FPM ako se razlikuju, potvrditi da je GD dostupan i da podržava JPEG, PNG i WebP. Provjera je read-only. Trajna izmjena PHP konfiguracije radi se samo uz odobrenje. **Ishod 30.12.2026:** Vlasnik je potvrdio da GD na produkciji podržava JPEG, PNG i WebP.
9. **KK migracije CR-005–CR-020:** pri produkcijskom deploy-u lokalnog skupa, uz backup, izvršiti `migrate --force`. Aditivne migracije: `2026_12_16_140000_add_manual_period_to_cultural_manifestations`, `2026_12_22_120000_add_lifecycle_version_to_cultural_occurrences`, `2026_12_24_090000_add_featured_proposal_to_cultural_event_entries`, `2026_12_25_104000_add_rejection_to_cultural_event_entries`, `2026_12_28_090000_add_coordinates_to_cultural_locations_table`, `2026_12_28_140000_create_cultural_featured_queue_entries_table`, `2026_12_28_150000_add_featured_approval_to_cultural_event_entries_table`. Posljednja radi backfill postojećih uredničkih odluka o isticanju. Ne pokretati seedere. **Ishod 30.12.2026:** svih sedam migracija izvršeno je u batchu 116. Paket CR-005–CR-020 (PR #112, `f3545420`) produkcijski je prihvaćen.
10. **KK-PROD-ARCHIVE:** na produkciji potvrditi da je zakazana `cultural-calendar:process-event-lifecycle`. Završeni objavljeni ili otkazani događaji bez preostalih planiranih ili odgođenih održavanja moraju biti automatski arhivirani. Arhivirani događaj nije na naslovnoj i vidi se u `/kalendar-kulture/arhiva-dogadjaja`. Provjera je read-only, osim redovnog rada već zakazane lifecycle komande. Ne kreirati test događaje bez odobrenja. **Ishod:** Vlasnik je 30.12.2026 potvrdio uspješnu produkcijsku provjeru automatskog arhiviranja.
11. **KK-PROD-TEST-DATA:** jednokratna kontrolisana sanacija testnih podataka Kalendara kulture. Vlasnik je 29.12.2026 potvrdio da na produkciji nema stvarnih događaja. Prije uklanjanja obavezni su READ-ONLY inventar događaja, održavanja, medija, predloga, reda čekanja i povezanih zapisa; provjera zavisnosti; backup; posebno odobrenje vlasnika. Manifestacije uklanjati samo uz posebnu potvrdu. Sačuvati korisnike, organizatore, ovlašćenja, kataloge lokacija, kategorija i ostale module. Ne dirati biblioteku dokumenata, konkurse ni e-Plaćanje. **Ishod:** Izvršeno i kontrolno validirano 30.12.2026: uklonjena 92 testna reda (13 legacy događaja, 17 događaja, 35 održavanja, 2 manifestacije, 2 medijska zapisa, 9 veza oznaka, 14 testnih newsletter zapisa) i dvije fizičke testne fotografije. Završna kontrola: 106 tabela, 92 korisnika, 4 konkursa, 35 prijava. Svih osam prethodno pauziranih zakazanih zadataka ponovo je aktivno. Nakon prvog pokušaja čišćenja vlasnik je prijavio nestanak svih podataka iz produkcione baze. Tačan uzrok nije utvrđen; naknadna provjera pokazala je `general_log = OFF` i `log_bin = OFF`. Baza je vraćena importom postojećeg backupa i provjerena, a vlasnik je praktično potvrdio funkcionalnost konkursa i Kalendara kulture. Ponovljeno čišćenje izvršeno je pojedinačnim ciljanim `DELETE` naredbama, uz međukontrole. Završna kontrola potvrdila je nepromijenjene kontrolne brojeve zaštićenih podataka i uklanjanje svih 92 odobrena testna reda. Detalji za stavke 7–11: [kk-production-close-20261230.md](kk-production-close-20261230.md).

---

## Deploy checklist — Biblioteka / Paket 2C (`b3972de` i povezano)

1. Push commitova na `origin/main`
2. Plesk Git deploy
3. Provjera `.env` (ne commitovati):
   - `EXTERNAL_ARCHIVE_PROVIDER=mega`
   - `EXTERNAL_ARCHIVE_LIBRARY_UPLOAD=true`
   - `EXTERNAL_ARCHIVE_DELETE_LOCAL_AFTER_UPLOAD=false`
4. Artisan:
   - `optimize:clear`
   - `view:clear`
   - `view:cache`
5. Potvrditi da Scheduled Task i dalje poziva isti `queue-worker.php`
6. Test single-file upload
7. Test multi-file upload
8. Statusi: `pending` → `processing` → `processed`
9. Potvrditi da worker reaguje unutar ~1 s–55 s prozora (ne čeka puni minut na prazan red)
10. Provjera iskorišćenog prostora u UI
11. Provjera dugmeta Preuzmi
12. Provjera tabela / logova: `jobs`, `failed_jobs`, `external_file_archives`, `storage/logs/laravel.log`

### Rollback

- Kod: vratiti prethodni commit na `main` + Plesk deploy
- Feature: privremeno `EXTERNAL_ARCHIVE_LIBRARY_UPLOAD=false`, zatim `php artisan optimize:clear`
- **Ne** uključivati `EXTERNAL_ARCHIVE_DELETE_LOCAL_AFTER_UPLOAD=true` u ovom deployu

---

## Povezani dokumenti

- [document-library-and-mega.md](document-library-and-mega.md)
- [environment-variables.md](environment-variables.md)
- [project-operations.md](project-operations.md)
