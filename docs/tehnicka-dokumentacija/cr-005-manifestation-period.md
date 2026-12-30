# CR-005 — Kombinovani period manifestacije

> **Važeći status (30.12.2026): Closed.** Integrisan kroz PR #112, deployovan na `f3545420` i produkcijski prihvaćen 30.12.2026. Tekst ispod sačuvan je kao istorijski zapis stanja prije prihvatanja. Rezultati testova ostaju nepromijenjeni, a neizvršene praktične provjere nijesu PASS. Detalji: [kk-production-close-20261230.md](kk-production-close-20261230.md).

**Istorijski status prije prihvatanja:** lokalno commitovano (`658bfc5`), In Progress, nije produkciono implementiran i nije formalno zatvoren CR.

Normativni opis je KK-BM-001 v1.1.0 (BM-MF-05, BM-MF-24–BM-MF-28), KK-FS-001 v1.1.0 (BR-096, BR-378) i KK-TS-005 v0.1.8. Ovaj dokument je operativna evidencija. Brojevi 77/77 i 17/17 odnose se na raniju provjeru samog CR-005. Kasnija puna kolekcija, 4150 PASS i 54 BASELINE FAIL, zapisana je u `cultural-calendar-test-checklist.md` i ne zamjenjuje ovu raniju evidenciju.

## Lokalna validacija

Tehnički testovi: 77/77 PASS, 376 assertions. MySQL konkurentni testovi: 4/4 PASS. Praktična poslovna validacija: 17/17 PASS. U punoj kolekciji ostaje 54 postojeća BASELINE FAIL testa; nova regresija CR-005 nije utvrđena. Produkcija nije dirana.

Ručni period čine nullable kolone `cultural_manifestations.period_start` i `period_end`. Oba prazna ostavljaju dosadašnji izvedeni period. Oba popunjena, uključujući jednake datume, čine ručni period. Jedan popunjen datum i završetak prije početka ne mogu da se sačuvaju. Ručni datumi se ne pomjeraju automatski.

Usklađenost gleda datume održavanja povezanih događaja u nacrtu, na odobrenju i objavljenih. Otkazana i odgođena održavanja ne ulaze u skup. Nacrt i vraćena manifestacija smiju da ostanu neusklađeni. Slanje, odobrenje i direktna objava ne prolaze dok neusklađenost postoji. Objavljena manifestacija ne prima izmjenu koja bi skup ostavila van para.

Jedini izvor provjere je `ManifestationPeriodConsistency`. Redoslijed brava je: manifestacija po rastućem `id`, prijedlog, događaj po rastućem `id`, održavanje po rastućem `id`.

Ručni završetak važi do `endOfDay` tog datuma u `APP_TIMEZONE`. Isti predikat koriste PHP kalkulator, javni filter otkazanih i `archiveIfEligible` nakon `lockForUpdate`. Javni SQL za natpis i sort koristi kalendarski datum ručnog para kada su obje kolone popunjene, inače postojeći MIN/MAX.

## Migracija

Nullable kolone, bez backfill-a. Postojeći redovi ostaju u automatskom režimu.

Budući deploy, kada bude posebno odobren: backup, migracija dok još radi prethodni kod, zatim jedan prekid na novi kod. Dva koda ne drže paralelno `moveEvent`, jer zaključavaju različitim redom.

## Rollback koda

Vratiti prethodnu verziju aplikacije dok kolone još postoje. Stari kod kolone ne čita i ne briše. Ručno uneseni periodi ostaju u tabeli.

Dok stari kod radi, arhiva opet gleda samo izvedeni kraj održavanja. Manifestacija čiji je ručni kraj u budućnosti, a izvedena održavanja u prošlosti, može biti arhivirana iako ručni period još traje. Zato se nakon rollback-a koda ne pušta cron arhive manifestacija dok se ne uradi forward-fix ili rollback šeme. Sadržaj događaja i ručni datumi se tim rollback-om ne brišu.

## Rollback šeme

Tek kada prethodni kod već radi. Prije `dropColumn` snimiti svaki red u kome `period_start` ili `period_end` nije null: `id`, oba datuma, `updated_at`. Snimak je van migracije. Tek onda drop. Bez snimka su ručni periodi nepovratni. Kasnije vraćanje kolona puni se iz snimka samo u redove koji i dalje postoje.

Rollback šeme nije izvršen. Produkcija nije dirana.
