# Status projekta i indeks dokumentacije

**Poslednje ažuriranje:** 2026-09-11

Portal **digital.kotor.me** — Laravel 12 aplikacija Opštine Kotor. **Konceptualni model:** [platforma + cjeline](architecture-overview.md#konceptualni-model-projekta-važeće) — trenutno produkcija: biblioteka dokumenata (platforma), kalendar kulture, Podrška ženskom preduzetništvu. Hosting: Plesk.

---

## Status modula (važeće)

Pregled po **cjelinama** (v. [architecture-overview.md](architecture-overview.md#konceptualni-model-projekta-važeće)):

| Cjelina / sloj | Komponenta | Status | Dokumentacija |
|----------------|------------|--------|---------------|
| **Platforma** | Autentikacija i registracija | **Produkcija** | [authentication-and-registration.md](authentication-and-registration.md) |
| **Platforma** | Korisnički identitet (DK-TS-002 D15 Step 8) | **Produkcija — kanonski autoritet / R1 ACTIVE** (Step 8 CLOSED / PRODUCTION PASS; kasnije D15 faze OPEN) | [DK-TS-002 §14.1](../technical-specifications/Technical_Specification_Registracija_korisnickog_identiteta.md) |
| **Platforma** | JMB/JMBG enkripcija | **6/6 CLOSED / PRODUCTION ACCEPTED.** Plaintext retired na NULL (72). Encrypted autoritativan. Lookup uniqueness. `JMB_PLAINTEXT_RETIREMENT_ENABLED=true` obavezan produkcijski runtime. Fizički DROP kolona izvan closeout-a. | [jmb-encryption.md](jmb-encryption.md) |
| **Platforma** | Biblioteka dokumenata + MEGA | **Produkcija** | [document-library-and-mega.md](document-library-and-mega.md) |
| **Kalendar kulture** | V1 pregled, admin, newsletter | **Produkcija (V1 baseline)** | [cultural-calendar.md](cultural-calendar.md) |
| **Kalendar kulture** | CR-005 | **Lokalno commitovano kao `658bfc5da32d48251e2a1ff751bc1b01c77a9e8d`; nije na `main`; nije produkcija** | [cr-005-manifestation-period.md](cr-005-manifestation-period.md) |
| **Kalendar kulture** | CR-006, KK-BUG-003, KK-BUG-005, KK-UX-NAV | **Lokalno commitovano kao `37968373a75d3f117d55ab97a70892a3e6cb6491`; kreiranje događaja sada koristi tabelu održavanja; vlasnik je potvrdio vizuelno uređenje moderatorske forme i kreiranje sa slanjem na odobrenje; nije na `main`; nije produkcija** | [kk-bug-003-calendar-create.md](kk-bug-003-calendar-create.md), [kk-ux-navigacija.md](kk-ux-navigacija.md) |
| **Kalendar kulture** | CR-007 | **Lokalno implementiran, tehnički validiran i lokalno commitovan kao `26f1ca4aa5cc94b6ccec711c229c4c413b1856fb`; praktična validacija djelimično izvršena; kompletna praktična validacija nije završena; nije na `main`; nije produkcija** | [cr-007-occurrence-generator.md](cr-007-occurrence-generator.md) |
| **Kalendar kulture** | CR-010 | **Lokalno implementiran, tehnički validiran i lokalno commitovan kao `7fd0c1a870b164717a339f356d938851d9c80503`; vlasnik je praktično potvrdio ispravan rad kod Urednika i Moderatora i usvojeni vizuelni prikaz sekcija odgađanja i otkazivanja; to nije kompletna praktična validacija svih scenarija; nije na `main`; nije produkcija** | [cr-010-occurrence-postpone.md](cr-010-occurrence-postpone.md) |
| **Kalendar kulture** | CR-008 | **Poslovno usvojen; nije implementiran; nije produkcija** | [Change-Request-Register.md](../change-requests/Change-Request-Register.md) |
| **Kalendar kulture** | CR-009 | **Lokalno implementiran, tehnički validiran, praktično potvrđen za „Sačuvaj nacrt“ i „Objavi događaj“ i lokalno commitovan; nije na `main`; nije produkcija; nije formalno zatvoren** | [cr-009-direct-publish.md](cr-009-direct-publish.md) |
| **Podrška ženskom preduzetništvu** | Prijave (1a/1b, biznis plan) | **Produkcija** | [application-lifecycle.md](application-lifecycle.md) |
| **Podrška ženskom preduzetništvu** | Evaluacija i komisija | **Produkcija** | [application-lifecycle.md](application-lifecycle.md) |
| **Podrška ženskom preduzetništvu** | Ugovori i izvještaji | **Produkcija** (osnovni tok) | [application-lifecycle.md](application-lifecycle.md) |
| **Podrška ženskom preduzetništvu** | Admin (konkursi, komisije) | **Produkcija** | [roles-and-permissions.md](roles-and-permissions.md) |
| **Konkursi** | Mladi u preduzetništvu (`omladinsko`) | **Odložen za sada** | [stubs-and-future-modules.md](stubs-and-future-modules.md) |
| **e-Plaćanje** | Elektronsko plaćanje finansijskih obaveza | **Trenutni razvojni prioritet** (dokumentacija EP-*; aplikacioni kod lokalno) | [Poslovni model e-Plaćanja](../business-model/Business_Model_e-Placanje.md) |
| Platforma (stub) | Tenderi | **Stub** (vidljiv u UI) | [stubs-and-future-modules.md](stubs-and-future-modules.md) |
| **Platforma** | FT-004 / Obavještenja (`Notice`, javni panel na `/`, `notices.public-content`) | **Infrastruktura implementirana** (E2E iz izvornog procesa otvoren; dokumentacija U IZRADI) | [DK-FR-001](../features/Feature-Registry_Digital-Kotor.md) |
| Platforma (stub) | `/notifications` (`NotificationController`) | **Stub** (nije FT-004 Obavještenja) | [stubs-and-future-modules.md](stubs-and-future-modules.md) |

*Nove cjeline na platformu dokumentovati tek nakon eksplicitne najave.*

---

## Tematska dokumentacija (počni ovdje)

### Arhitektura i pregled

| Dokument | Sadržaj |
|----------|---------|
| [architecture-overview.md](architecture-overview.md) | Tech stack, slojevi, integracije |
| [modules-and-routes.md](modules-and-routes.md) | Moduli, rute, kontroleri |
| [database-entities.md](database-entities.md) | Modeli, relacije, statusi |
| [business-rules.md](business-rules.md) | Poslovna pravila (adresa, bodovi, dokumenti) |

### Sigurnost i pristup

| Dokument | Sadržaj |
|----------|---------|
| [roles-and-permissions.md](roles-and-permissions.md) | Uloge, middleware, matrica pristupa |
| [authentication-and-registration.md](authentication-and-registration.md) | Login, registracija, verifikacija |
| [jmb-encryption.md](jmb-encryption.md) | JMB/JMBG enkripcija, lookup, plaintext retirement closeout, produkcijska evidencija |

### Moduli

| Dokument | Sadržaj |
|----------|---------|
| [application-lifecycle.md](application-lifecycle.md) | Cijeli tok prijave na konkurs |
| [document-library-and-mega.md](document-library-and-mega.md) | Upload, MEGA, kvota, istek |
| [cultural-calendar.md](cultural-calendar.md) | Događaji, newsletter, kk_admin |
| [cultural-calendar-test-checklist.md](cultural-calendar-test-checklist.md) | Checklista prije objave |

### Operativa

| Dokument | Sadržaj |
|----------|---------|
| [environment-variables.md](environment-variables.md) | Env varijable |
| [deployment-and-cron.md](deployment-and-cron.md) | Plesk, cron, Artisan komande |
| [stubs-and-future-modules.md](stubs-and-future-modules.md) | Nije implementirano / planirano |

### Korisnici (ne-tehnički)

| Dokument | Sadržaj |
|----------|---------|
| [../UPUTSTVO_ZENSKO_PREDUZETNISTVO.md](../UPUTSTVO_ZENSKO_PREDUZETNISTVO.md) | Uputstvo za podnosioce |

### Operativni zapisi (istorija deploya / incidenti)

Indeks: [README.md](README.md) — Plesk, MEGA setup, cleanup, code review izvještaji.

---

## Meta-dokumenti

| Fajl | Namjena |
|------|---------|
| [project-conventions.md](project-conventions.md) | Pravila održavanja dokumentacije |
| [../METHODOLOGY.md](../METHODOLOGY.md) | Metodologija dokumentacije Digital Kotora |
| [../reference/Digital-Kotor-Documentation-Standard.md](../reference/Digital-Kotor-Documentation-Standard.md) | DK-DS-001 — Documentation Standard v1 |
| [project-todo.md](project-todo.md) | Otvoreni zadaci |
| [project-done.md](project-done.md) | Završeno |
| [handoff-new-chat.md](handoff-new-chat.md) | Uputstvo za novog agenta |

---

## Sljedeći koraci (prioritet)

Vidi [project-todo.md](project-todo.md) za detaljan spisak. **Redoslijed tima:**

1. **e-Plaćanje** — trenutni razvojni prioritet. Aplikacioni kod se razvija lokalno; produkcioni deploy aplikacionog koda nije odobren.
2. **Konkurs za mlade u preduzetništvu** (`omladinsko`) — odložen za sada
3. **Tenderi** — stub / future module (namespace nije usvojen)
4. Uputstva za Predsjednika i članove komisije (dokumentacija)
5. Dogovor sa drugim administratorom o **feature branch** strategiji
6. Čišćenje `evaluator` / `/evaluations` **nakon** završetka tekućeg konkursa
7. Dopuniti `.env.example` sa `MEGA_*` i `NODE_BINARY` (kad se traži izmjena koda)
