<?php

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = (string) config('database.connections.mysql.database');
$host = (string) config('database.connections.mysql.host');
if (! $app->environment('testing') || $database !== 'opstinakotor_digital_testing' || $host !== '127.0.0.1') {
    fwrite(STDERR, "STOP unexpected database {$database} on {$host}\n");
    exit(2);
}

DB::statement('SET innodb_lock_wait_timeout = 20');

$action = $argv[1] ?? '';
fwrite(STDOUT, "READY\n");
fflush(STDOUT);
if (trim((string) fgets(STDIN)) !== 'GO') {
    exit(2);
}
fwrite(STDOUT, "ATTEMPT\n");
fflush(STDOUT);

try {
    match ($action) {
        'confirm' => app(OccurrenceGenerator::class)->confirm(
            CulturalEventEntry::query()->findOrFail((int) $argv[2]),
            json_decode((string) $argv[3], true, 512, JSON_THROW_ON_ERROR)
        ),
        'hold-status' => (function () use ($argv): void {
            DB::transaction(function () use ($argv): void {
                $entry = CulturalEventEntry::query()->whereKey((int) $argv[2])->lockForUpdate()->firstOrFail();
                $entry->status = (string) $argv[3];
                $entry->save();
                fwrite(STDOUT, "HELD\n");
                fflush(STDOUT);
                if (trim((string) fgets(STDIN)) !== 'RELEASE') {
                    throw new RuntimeException('Expected RELEASE');
                }
            });
        })(),
        'hold-period' => (function () use ($argv): void {
            DB::transaction(function () use ($argv): void {
                $manifestation = CulturalManifestation::query()->whereKey((int) $argv[2])->lockForUpdate()->firstOrFail();
                app(ManifestationWriter::class)->updateContent(
                    $manifestation,
                    User::query()->findOrFail((int) $argv[4]),
                    ['period_start' => (string) $manifestation->period_start->toDateString(), 'period_end' => (string) $argv[3]]
                );
                fwrite(STDOUT, "HELD\n");
                fflush(STDOUT);
                if (trim((string) fgets(STDIN)) !== 'RELEASE') {
                    throw new RuntimeException('Expected RELEASE');
                }
            });
        })(),
        default => throw new RuntimeException('Unknown action'),
    };
    fwrite(STDOUT, "RESULT:ok\n");
} catch (CulturalEventDomainException $e) {
    fwrite(STDOUT, 'RESULT:rejected:'.$e->getMessage()."\n");
} catch (Throwable $e) {
    fwrite(STDOUT, 'RESULT:error:'.$e::class.':'.$e->getMessage()."\n");
    exit(1);
}
