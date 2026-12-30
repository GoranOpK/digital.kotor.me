<?php

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalManifestation;
use App\Models\CulturalModeratorAuthorization;
use App\Models\User;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = (string) config('database.connections.mysql.database');
$host = (string) config('database.connections.mysql.host');
if (! $app->environment('testing') || $database !== 'opstinakotor_digital_testing' || $host !== '127.0.0.1'
    || DB::selectOne('select database() as d')->d !== 'opstinakotor_digital_testing') {
    fwrite(STDERR, "STOP unexpected database {$database} on {$host}\n");
    exit(2);
}

DB::statement('SET innodb_lock_wait_timeout = 20');

[, $action, $targetId, $eventId, $actorId, $organizerId] = $argv;
[$targetId, $eventId, $actorId, $organizerId] = array_map('intval', [$targetId, $eventId, $actorId, $organizerId]);

// Zapis se učitava prije čekanja, kao pri prethodnoj provjeri u kontroleru.
$actor = User::query()->findOrFail($actorId);
$target = $targetId > 0 ? CulturalManifestation::query()->findOrFail($targetId) : null;
$writer = app(ManifestationWriter::class);

fwrite(STDOUT, "READY\n");
fflush(STDOUT);
if (trim((string) fgets(STDIN)) !== 'GO') {
    exit(2);
}
fwrite(STDOUT, "ATTEMPT\n");
fflush(STDOUT);

try {
    match ($action) {
        'link' => $writer->linkEventAsModerator($target, $eventId, $actor, $organizerId),
        'unlink' => $writer->unlinkEventAsModerator($target, $eventId, $actor, $organizerId),
        'move' => $writer->moveEventAsModerator($target, $eventId, $actor, $organizerId),
        'create' => $writer->createDraftAsModerator($actor, [
            'naziv' => 'Konkurentna',
            'organizer_id' => $organizerId,
            'event_entry_ids' => [$eventId],
        ], $organizerId),
        'period' => $writer->updateContentAsModerator($target, $actor, [
            'naziv' => 'Konkurentna izmjena',
            'web_stranica' => 'https://example.com/konkurentno',
            'period_start' => now()->addDays(5)->toDateString(),
            'period_end' => now()->addDays(20)->toDateString(),
        ], $organizerId),
        'editor_link' => $writer->linkEvent($target, $eventId, $actor),
        'revoke' => CulturalModeratorAuthorization::query()
            ->where('user_id', $actorId)
            ->where('organizer_id', $organizerId)
            ->update(['status' => CulturalModeratorAuthorization::STATUS_REMOVED, 'removed_at' => now()]),
        default => throw new RuntimeException('Unknown action'),
    };
    fwrite(STDOUT, "RESULT:ok\n");
} catch (AuthorizationException) {
    fwrite(STDOUT, "RESULT:forbidden\n");
} catch (CulturalEventDomainException $e) {
    fwrite(STDOUT, 'RESULT:rejected:'.$e->getMessage()."\n");
} catch (Throwable $e) {
    fwrite(STDOUT, 'RESULT:error:'.$e::class.':'.$e->getMessage()."\n");
    exit(1);
}
