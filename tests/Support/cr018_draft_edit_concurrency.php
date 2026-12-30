<?php

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\User;
use App\Services\CulturalEventDomain\DraftEventEditPersister;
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

$token = (string) ($argv[1] ?? '');
$userId = (int) ($argv[2] ?? 0);
$entryId = (int) ($argv[3] ?? 0);
$payload = json_decode((string) ($argv[4] ?? '{}'), true, 512, JSON_THROW_ON_ERROR);

fwrite(STDOUT, "READY\n");
fflush(STDOUT);
if (trim((string) fgets(STDIN)) !== 'GO') {
    exit(2);
}
fwrite(STDOUT, "ATTEMPT\n");
fflush(STDOUT);

try {
    $user = User::query()->findOrFail($userId);
    $entry = CulturalEventEntry::query()->findOrFail($entryId);
    $outcome = app(DraftEventEditPersister::class)->persist(
        $entry,
        $user,
        'moderator',
        $payload,
        null,
        false,
        true,
        false,
        false,
        $token,
    );

    fwrite(STDOUT, 'RESULT:ok:'.$outcome['entry']->id.':'.($outcome['replayed'] ? '1' : '0')."\n");
} catch (CulturalEventDomainException $e) {
    fwrite(STDOUT, 'RESULT:rejected:'.$e->getMessage()."\n");
} catch (Throwable $e) {
    fwrite(STDOUT, 'RESULT:error:'.$e::class.':'.$e->getMessage()."\n");
    exit(1);
}
