<?php

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalOccurrence;
use App\Models\User;
use App\Services\CulturalEventDomain\OccurrenceLifecycle;
use App\Services\CulturalEventDomain\OccurrenceLifecycleFingerprint;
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
        'postpone' => app(OccurrenceLifecycle::class)->postpone(
            CulturalOccurrence::query()->findOrFail((int) $argv[2]),
            $argv[5] ?? null,
            User::query()->findOrFail((int) $argv[3]),
            json_decode((string) $argv[4], true, 512, JSON_THROW_ON_ERROR)
        ),
        'postpone-with-termin' => app(OccurrenceLifecycle::class)->postponeWithNewTermin(
            CulturalOccurrence::query()->findOrFail((int) $argv[2]),
            json_decode((string) $argv[5], true, 512, JSON_THROW_ON_ERROR),
            $argv[6] ?? null,
            User::query()->findOrFail((int) $argv[3]),
            json_decode((string) $argv[4], true, 512, JSON_THROW_ON_ERROR)
        ),
        'resume' => app(OccurrenceLifecycle::class)->resumeWithNewTermin(
            CulturalOccurrence::query()->findOrFail((int) $argv[2]),
            json_decode((string) $argv[5], true, 512, JSON_THROW_ON_ERROR),
            User::query()->findOrFail((int) $argv[3]),
            json_decode((string) $argv[4], true, 512, JSON_THROW_ON_ERROR)
        ),
        'hold-row' => (function () use ($argv): void {
            DB::transaction(function () use ($argv): void {
                $occurrence = CulturalOccurrence::query()->whereKey((int) $argv[2])->firstOrFail();
                \App\Models\CulturalEventEntry::query()->whereKey($occurrence->event_entry_id)->lockForUpdate()->firstOrFail();
                $occurrence = CulturalOccurrence::query()->whereKey((int) $argv[2])->lockForUpdate()->firstOrFail();
                $occurrence->status = CulturalOccurrence::STATUS_POSTPONED;
                OccurrenceLifecycleFingerprint::bump($occurrence);
                $occurrence->save();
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
