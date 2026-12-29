<?php

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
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
$reason = trim((string) ($argv[4] ?? ''));
if ($reason === '') {
    $reason = 'Vrijeme održavanja događaja je isteklo.';
}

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
    $lifecycle = app(EventLifecycle::class);

    if ($action === 'approve') {
        $lifecycle->approve($entry, $actor);
        fwrite(STDOUT, "RESULT:ok:published\n");
    } elseif ($action === 'return') {
        $lifecycle->returnToDraft($entry, $actor, $reason);
        fwrite(STDOUT, "RESULT:ok:draft\n");
    } elseif ($action === 'reject') {
        $lifecycle->reject($entry, $actor, $reason);
        fwrite(STDOUT, "RESULT:ok:rejected\n");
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
