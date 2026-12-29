<?php

use App\Exceptions\CulturalEventDomainException;
use App\Models\User;
use App\Services\CulturalEventDomain\EventCoverBinder;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\FeaturedProposalService;
use App\Services\CulturalEventDomain\ModeratorEventCreateFormGuard;
use App\Services\CulturalEventDomain\OccurrenceWriter;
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
$token = (string) ($argv[2] ?? '');
$moderatorId = (int) ($argv[3] ?? 0);
$payload = json_decode((string) ($argv[4] ?? '{}'), true, 512, JSON_THROW_ON_ERROR);
$submit = ($argv[5] ?? '0') === '1';

fwrite(STDOUT, "READY\n");
fflush(STDOUT);
if (trim((string) fgets(STDIN)) !== 'GO') {
    exit(2);
}
fwrite(STDOUT, "ATTEMPT\n");
fflush(STDOUT);

try {
    $moderator = User::query()->findOrFail($moderatorId);
    $outcome = app(ModeratorEventCreateFormGuard::class)->run(
        $token,
        $moderator,
        function () use ($moderator, $payload, $submit) {
            $entry = app(EventCoverBinder::class)->persistDirectEvent(
                $payload['event'],
                $moderator,
                null,
                false,
                null,
                function (array $eventPayload) use ($moderator, $payload, $submit) {
                    return DB::transaction(function () use ($moderator, $eventPayload, $payload, $submit) {
                        $entry = app(EventWriter::class)->createDraft($moderator, $eventPayload, false);
                        foreach ($payload['occurrences'] as $row) {
                            app(OccurrenceWriter::class)->create($entry, $row);
                        }
                        if (! empty($payload['propose_featured'])) {
                            $entry = app(FeaturedProposalService::class)->propose($entry->fresh(), $moderator, true, false);
                        }
                        if ($submit) {
                            $entry = app(EventLifecycle::class)->submitForApproval($entry->fresh(), $moderator, false);
                        }

                        return $entry->fresh();
                    });
                },
            );

            return [
                'entry_id' => (int) $entry->id,
                'submitted' => $submit,
                'featured_proposed' => ! empty($payload['propose_featured']),
            ];
        },
    );

    if (! $outcome['replayed']) {
        $entry = \App\Models\CulturalEventEntry::query()->findOrFail($outcome['entry_id']);
        app(EventWriter::class)->emitCreated($entry, $moderator);
        if ($outcome['featured_proposed']) {
            app(FeaturedProposalService::class)->emitProposed($entry, $moderator, true);
        }
        if ($outcome['submitted']) {
            app(EventLifecycle::class)->emitSubmitted($entry, $moderator);
        }
    }

    fwrite(STDOUT, 'RESULT:ok:'.$outcome['entry_id'].':'.($outcome['replayed'] ? '1' : '0')."\n");
} catch (CulturalEventDomainException $e) {
    fwrite(STDOUT, 'RESULT:rejected:'.$e->getMessage()."\n");
} catch (Throwable $e) {
    fwrite(STDOUT, 'RESULT:error:'.$e::class.':'.$e->getMessage()."\n");
    exit(1);
}
