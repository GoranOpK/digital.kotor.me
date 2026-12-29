<?php

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\FeaturedProposalService;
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
$entryId = (int) ($argv[2] ?? 0);
$actorId = (int) ($argv[3] ?? 0);
$extra = (string) ($argv[4] ?? '');

fwrite(STDOUT, "READY\n");
fflush(STDOUT);
if (trim((string) fgets(STDIN)) !== 'GO') {
    exit(2);
}
fwrite(STDOUT, "ATTEMPT\n");
fflush(STDOUT);

try {
    $actor = User::query()->findOrFail($actorId);
    $entry = CulturalEventEntry::query()->findOrFail($entryId);

    if ($action === 'publish') {
        app(EventLifecycle::class)->publishDirectly($entry, $actor, true, $extra === 'without');
        fwrite(STDOUT, "RESULT:ok:published\n");
    } elseif ($action === 'feature') {
        app(EventWriter::class)->updateContent($entry, $actor, ['featured' => true]);
        fwrite(STDOUT, "RESULT:ok:featured\n");
    } elseif ($action === 'accept') {
        app(FeaturedProposalService::class)->accept($entry, $actor);
        fwrite(STDOUT, "RESULT:ok:accepted\n");
    } elseif ($action === 'reject') {
        app(FeaturedProposalService::class)->reject($entry, $actor);
        fwrite(STDOUT, "RESULT:ok:rejected\n");
    } elseif ($action === 'cancel') {
        app(EventLifecycle::class)->cancel($entry, $actor, 'Konkurentno otkazivanje');
        fwrite(STDOUT, "RESULT:ok:cancelled\n");
    } else {
        fwrite(STDOUT, "RESULT:error:unknown-action\n");
        exit(1);
    }
} catch (CulturalEventDomainException $e) {
    fwrite(STDOUT, 'RESULT:rejected:'.$e->getMessage()."\n");
} catch (Throwable $e) {
    fwrite(STDOUT, 'RESULT:error:'.$e::class.':'.$e->getMessage()."\n");
    exit(1);
}
