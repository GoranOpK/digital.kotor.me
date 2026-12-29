# KK-SEC-001 — Administratorski seederi

**Datum:** 2026-12-18

**Grana:** `fix/kk-sec-001-admin-seeders`

**Osnova:** `c367cb51dfce2f28bfae2da2ebad4492d791073f`

**Status:** produkcijski prihvaćen 29.12.2026. Git istorija nije prepravljana.

**Dokumentaciona korekcija:** 2026-12-21. Iz istorijske checkliste uklonjeni su podrazumijevana lozinka i uputstvo za korišćenje administratorskih kredencijala. Vrijednost nije ponovljena.

**Integracija i produkcija:** KK-SEC-001 je spojen na `main` kroz PR #111. `origin/main` je `c1708509728bdf2d041741912fb1dc6f0c11c4c3`. Produkcijski deploy tog commita izvršen je 29.12.2026. Lokalni skup CR-005–CR-020 nije dio tog deploy-a.

## Utvrđeni propust

`KkAdministratorSeeder` i `CompetitionAdminSeeder` držali su fiksni email i lozinku u izvornom kodu, ispisivali su lozinku u konzolu i preko `updateOrCreate` mijenjali postojeći nalog: lozinku, ulogu, status i profil. `KkAdministratorSeeder` je bio u automatskom lancu `DatabaseSeeder`. `UserSeeder` je u istom lancu kreirao demo naloge sa poznatom lozinkom, bez ograničenja okruženja. `SuperAdminSeeder` nije imao taj propust i nije mijenjan.

Vrijednosti kredencijala se ovdje ne navode. Ostaju u Git istoriji do posebne odluke.

## Usvojena pravila

- Nema fiksnih administratorskih email adresa ni lozinki u seederima.
- Kredencijali dolaze iz `KK_ADMIN_EMAIL`, `KK_ADMIN_PASSWORD`, `COMPETITION_ADMIN_EMAIL` i `COMPETITION_ADMIN_PASSWORD`, preko `config/provisioning.php`.
- U `.env.example` su samo prazne vrijednosti.
- Email mora biti ispravan, lozinka ima najmanje 12 karaktera.
- Nedostajuća ili neispravna konfiguracija prekida rad prije upisa.
- Postojeći korisnik se ne mijenja: lozinka, uloga, status, ime, profil, verifikacija emaila i `updated_at` ostaju.
- Deaktivirani nalog ostaje deaktiviran.
- Novi administratorski nalog nastaje samo izričitim `--class`.
- Konzola, izuzetak i log ne smiju sadržati kredencijale.
- Istovremeno kreiranje istog emaila ostavlja jedan nalog i ne prepisuje postojećeg korisnika.
- `DatabaseSeeder` i `UserSeeder` rade samo u `local` i `testing`. Van toga staju prije upisa.
- Postojeći demo email se preskače.

## Tehničko rješenje

`DatabaseSeeder` zove samo `RoleSeeder` i `UserSeeder`, i to nakon provjere okruženja. `KkAdministratorSeeder` i `CompetitionAdminSeeder` prije upisa provjere konfiguraciju i rolu. Ako email već postoji, izlaze bez `save()`. Novi red nastaje kroz `forceCreate`. Jedinstveni email i ponovni pokušaj pri sudaru `1062` ili deadlocku `1213` sprečavaju drugi red i prepisivanje. Poruka greške ne prenosi SQL.

Deploy postupak nije mijenjan. I dalje je `migrate --force`, bez seeda.

## Inicijalizacija

Na ciljnom okruženju, u `.env`, postaviti prazne ključeve na stvarne vrijednosti koje nijesu u repozitorijumu. Zatim, izričito:

```text
php artisan db:seed --class=KkAdministratorSeeder
php artisan db:seed --class=CompetitionAdminSeeder
```

Ako je uključen `config:cache`, osvježiti ga prije i poslije. Poslije uspjeha ukloniti lozinke iz `.env` i ponovo napraviti keš. Običan `php artisan db:seed` ne stvara ove naloge.

## Testiranje

Okruženje: `APP_ENV=testing`, lokalni MySQL, baza `opstinakotor_digital_testing`. Produkciona baza nije korišćena.

Baseline na `c367cb51`, prije izmjena: 4194 testa, 49131 asercija, 8 grešaka, 24 neuspjeha, 23 preskočena. To je 32 neuspjela testa. Nisu isti skup kao ranijih 54 BASELINE FAIL na drugoj grani.

Namjenski testovi poslije sanacije: `AdminAccountProvisioningTest`, `AdminAccountSeedConcurrencyTest` i postojeći `SuperAdminProvisioningTest` — 21 test, 131 asercija, svi uspješni. Četiri paralelna procesa na testnoj MySQL bazi ostavila su jedan nalog i nijesu prepisala deaktivirani nalog.

Kompletan paket poslije sanacije: 4206 testova, 49230 asercija, 8 grešaka, 24 neuspjeha, 23 preskočena. Identitet svih 32 neuspjela testa isti je kao na baseline. Novih regresija nema. Dvanaest novih testova je u tom zbiru i prolazi.

## Četiri odvojene aktivnosti

1. Lokalna sanacija izvornog koda. Urađena. Spojena na `main` i produkcijski deployovana 29.12.2026. na `c1708509728bdf2d041741912fb1dc6f0c11c4c3`.
2. Promjena potencijalno izloženih produkcionih lozinki. Urađena 29.12.2026. za oba relevantna administratorska naloga, ID 22 i ID 13. Vrijednosti se ovdje ne navode.
3. Provjera da li na produkciji postoje demo nalozi. Urađena 29.12.2026. Demo nalozi nijesu pronađeni.
4. Sanacija Git istorije. Nije urađena. Kredencijali ostaju u starijim commitovima. Vlasnik je 29.12.2026 prihvatio da istorija nije prepravljana.

Vlasnik je 29.12.2026 potvrdio i ciljano poništavanje sesija i remember-me tokena ta dva naloga, te uspješnu ponovnu prijavu. KK-SEC-001 je produkcijski prihvaćen.

## Preostali rizici

- Istorija repozitorijuma i dalje sadrži stare vrijednosti. Git istorija nije prepravljana.
- Istorijska checklista kalendara više ne sadrži podrazumijevanu lozinku ni uputstvo da se koristi seeder default. Git istorija i dalje sadrži staru vrijednost.
- `RoleSeeder` i dalje može da uskladi nazive uloga, ali samo kada `DatabaseSeeder` radi u `local` ili `testing`.
- Slučajan `db:seed` na produkciji sada staje prije upisa. Izričiti `--class` i dalje može da kreira nalog ako email još ne postoji i konfiguracija je postavljena.
- Promjena lozinke sama po sebi ne poništava tuđe sesije ni remember-me tokene. Za ova dva naloga to je 29.12.2026 urađeno ciljano, van koda.
