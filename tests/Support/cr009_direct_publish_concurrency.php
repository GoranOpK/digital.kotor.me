<?php

use App\Exceptions\CulturalEventDomainException;
use App\Models\User;
use App\Services\CulturalEventDomain\EditorEventCreateFormGuard;
use App\Services\CulturalEventDomain\EventCoverBinder;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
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
$editorId = (int) ($argv[3] ?? 0);
$payload = json_decode((string) ($argv[4] ?? '{}'), true, 512, JSON_THROW_ON_ERROR);
$publish = ($argv[5] ?? '0') === '1';

fwrite(STDOUT, "READY\n");
fflush(STDOUT);
if (trim((string) fgets(STDIN)) !== 'GO') {
    exit(2);
}
fwrite(STDOUT, "ATTEMPT\n");
fflush(STDOUT);

try {
    $editor = User::query()->findOrFail($editorId);
    $outcome = app(EditorEventCreateFormGuard::class)->run(
        $token,
        $editor,
        function () use ($editor, $payload, $publish) {
            $entry = app(EventCoverBinder::class)->persistDirectEvent(
                $payload['event'],
                $editor,
                null,
                false,
                null,
                function (array $eventPayload) use ($editor, $payload, $publish) {
                    return DB::transaction(function () use ($editor, $eventPayload, $payload, $publish) {
                        $entry = app(EventWriter::class)->createDraft($editor, $eventPayload, false);
                        foreach ($payload['occurrences'] as $row) {
                            app(OccurrenceWriter::class)->create($entry, $row);
                        }
                        if ($publish) {
                            $entry = app(EventLifecycle::class)->publishDirectly($entry->fresh(), $editor, false);
                        }

                        return $entry->fresh();
                    });
                },
            );

            return [
                'entry_id' => (int) $entry->id,
                'published' => $publish,
            ];
        },
    );

    if (! $outcome['replayed']) {
        $entry = \App\Models\CulturalEventEntry::query()->findOrFail($outcome['entry_id']);
        app(EventWriter::class)->emitCreated($entry, $editor);
        if ($outcome['published']) {
            app(EventLifecycle::class)->emitPublished($entry, $editor);
        }
    }

    fwrite(STDOUT, 'RESULT:ok:'.$outcome['entry_id'].':'.($outcome['replayed'] ? '1' : '0')."\n");
} catch (CulturalEventDomainException $e) {
    fwrite(STDOUT, 'RESULT:rejected:'.$e->getMessage()."\n");
} catch (Throwable $e) {
    fwrite(STDOUT, 'RESULT:error:'.$e::class.':'.$e->getMessage()."\n");
    exit(1);
}
