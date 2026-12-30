<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;
use Tests\Support\PmIsolatedDatabase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Bootstrap the test application and stop before any database operation
     * if the configured database is not an isolated MySQL test database.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if (! $app->environment('testing')) {
            throw new RuntimeException('Testovi se mogu pokrenuti samo sa APP_ENV=testing.');
        }

        $connection = (string) $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if ($connection !== 'mysql') {
            throw new RuntimeException('Testovi moraju koristiti posebnu MySQL test bazu.');
        }

        $pmIsolated = defined('PM_ISOLATED_DATABASE')
            && in_array(PM_ISOLATED_DATABASE, ['opstinakotor_digital_pm_regression', 'opstinakotor_digital_pm_concurrency'], true);
        if ($pmIsolated) {
            $prefix = "database.connections.{$connection}.";
            if ($database !== PM_ISOLATED_DATABASE
                || $app['config']->get($prefix.'host') !== '127.0.0.1'
                || (string) $app['config']->get($prefix.'port') !== '3306'
                || $app['config']->get($prefix.'username') !== PM_ISOLATED_USERNAME
                || $app['config']->get($prefix.'url') || $app['config']->get($prefix.'unix_socket')) {
                throw new RuntimeException('Isolated PM database configuration mismatch.');
            }
            PmIsolatedDatabase::verifyPdo($app['db']->connection()->getPdo(), PM_ISOLATED_DATABASE, PM_ISOLATED_USERNAME);
        }
        if (! $pmIsolated && ! preg_match('/test(?:ing)?/i', $database)) {
            throw new RuntimeException(
                'Naziv testne MySQL baze mora sadržati "test" ili "testing".'
            );
        }

        return $app;
    }

    /** Exact database expected by the verified isolated harness, or the existing test setup. */
    protected function expectedTestDatabase(): string
    {
        return defined('PM_ISOLATED_DATABASE') ? PM_ISOLATED_DATABASE : 'opstinakotor_digital_testing';
    }

    protected function enableEpIdentityFlows(): void
    {
        config(['identity.ep_identity_flows' => true]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function editorEventCreatePayload(array $payload, \App\Models\User $editor): array
    {
        $payload['create_form_token'] = app(\App\Services\CulturalEventDomain\EditorEventCreateFormGuard::class)->issue($editor);
        $payload['editor_action'] = $payload['editor_action'] ?? 'draft';

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function moderatorEventCreatePayload(array $payload, \App\Models\User $moderator): array
    {
        $payload['create_form_token'] = app(\App\Services\CulturalEventDomain\ModeratorEventCreateFormGuard::class)->issue($moderator);
        $payload['moderator_action'] = $payload['moderator_action'] ?? 'draft';

        return $payload;
    }

    protected function occurrenceActionPayload(\App\Models\CulturalOccurrence $occurrence, array $extra = []): array
    {
        $fingerprint = \App\Services\CulturalEventDomain\OccurrenceLifecycleFingerprint::fromOccurrence($occurrence);

        return array_merge([
            'expected_status' => $fingerprint['status'],
            'expected_datum' => $fingerprint['datum'],
            'expected_vrijeme_od' => $fingerprint['vrijeme_od'],
            'expected_vrijeme_do' => $fingerprint['vrijeme_do'],
            'expected_cjelodnevno' => $fingerprint['cjelodnevno'],
            'expected_location_id' => $fingerprint['location_id'],
            'expected_location_manual_name' => $fingerprint['location_manual_name'],
            'expected_lifecycle_version' => $fingerprint['lifecycle_version'],
        ], $extra);
    }
}
