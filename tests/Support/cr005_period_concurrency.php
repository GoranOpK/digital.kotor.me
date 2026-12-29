<?php

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventChangeProposal;
use App\Models\CulturalManifestation;
use App\Models\CulturalOccurrence;
use App\Models\User;
use App\Services\CulturalEventDomain\EventChangeProposalApplicator;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Services\CulturalManifestationDomain\ManifestationLifecycle;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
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
        'occurrence' => app(OccurrenceWriter::class)->update(
            CulturalOccurrence::query()->findOrFail((int) $argv[2]),
            ['datum' => (string) $argv[3], 'cjelodnevno' => true]
        ),
        'move' => app(ManifestationWriter::class)->moveEvent(
            CulturalManifestation::query()->findOrFail((int) $argv[3]),
            (int) $argv[2],
            User::query()->findOrFail((int) $argv[4])
        ),
        'approve' => app(EventChangeProposalApplicator::class)->approve(
            CulturalEventChangeProposal::query()->findOrFail((int) $argv[2]),
            User::query()->findOrFail((int) $argv[3])
        ),
        'archive' => app(ManifestationLifecycle::class)->archiveIfEligible(
            CulturalManifestation::query()->findOrFail((int) $argv[2])
        ),
        default => throw new RuntimeException('Unknown action'),
    };
    fwrite(STDOUT, "RESULT:ok\n");
} catch (CulturalEventDomainException $e) {
    fwrite(STDOUT, 'RESULT:rejected:'.$e->getMessage()."\n");
} catch (Throwable $e) {
    fwrite(STDOUT, 'RESULT:error:'.$e::class.':'.$e->getMessage()."\n");
    exit(1);
}
