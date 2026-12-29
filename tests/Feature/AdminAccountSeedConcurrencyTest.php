<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountSeedConcurrencyTest extends TestCase
{
    private const EMAIL = 'kk-sec-race@example.com';

    private const PASSWORD = 'kk-sec-race-pass';

    private const OLD_PASSWORD = 'kk-sec-race-old1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('testing', app()->environment());
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('opstinakotor_digital_testing', config('database.connections.mysql.database'));
    }

    public function test_parallel_seeds_create_one_account_and_do_not_overwrite_an_existing_one(): void
    {
        Artisan::call('migrate', ['--force' => true]);
        User::query()->where('email', self::EMAIL)->delete();

        try {
            $first = $this->runParallel('kk');
            $this->assertSame(1, User::query()->where('email', self::EMAIL)->count(), $first['output']);
            $this->assertStringNotContainsString(self::PASSWORD, $first['output']);
            $this->assertStringNotContainsString(self::EMAIL, $first['output']);
            $created = User::query()->where('email', self::EMAIL)->firstOrFail();
            $this->assertTrue(Hash::check(self::PASSWORD, $created->password));
            $this->assertSame('kk_admin', $created->role->name);

            $created->forceFill([
                'password' => Hash::make(self::OLD_PASSWORD),
                'activation_status' => 'deactivated',
            ])->save();
            $hash = $created->fresh()->password;
            $updatedAt = (string) $created->fresh()->getAttributes()['updated_at'];

            $second = $this->runParallel('kk');
            $after = $created->fresh();

            $this->assertSame(1, User::query()->where('email', self::EMAIL)->count(), $second['output']);
            $this->assertSame($hash, $after->password);
            $this->assertSame('deactivated', $after->activation_status);
            $this->assertSame($updatedAt, (string) $after->getAttributes()['updated_at']);
            $this->assertTrue(Hash::check(self::OLD_PASSWORD, $after->password));
            $this->assertStringNotContainsString(self::PASSWORD, $second['output']);
            $this->assertStringNotContainsString(self::OLD_PASSWORD, $second['output']);
            $this->assertStringNotContainsString(self::EMAIL, $second['output']);
        } finally {
            User::query()->where('email', self::EMAIL)->delete();
        }
    }

    /**
     * @return array{output: string, codes: list<int>}
     */
    private function runParallel(string $which): array
    {
        $env = [];
        foreach ($_SERVER as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $env[$key] = $value;
            }
        }
        $env['APP_ENV'] = 'testing';
        $env['KK_ADMIN_EMAIL'] = self::EMAIL;
        $env['KK_ADMIN_PASSWORD'] = self::PASSWORD;

        $processes = [];
        for ($i = 0; $i < 4; $i++) {
            $pipes = [];
            $process = proc_open(
                [PHP_BINARY, base_path('tests/Support/kk_sec_admin_seed_once.php'), $which],
                [
                    0 => ['pipe', 'r'],
                    1 => ['pipe', 'w'],
                    2 => ['pipe', 'w'],
                ],
                $pipes,
                base_path(),
                $env
            );
            $this->assertIsResource($process);
            fclose($pipes[0]);
            $processes[] = [$process, $pipes[1], $pipes[2]];
        }

        $output = '';
        $codes = [];
        foreach ($processes as [$process, $stdout, $stderr]) {
            $output .= stream_get_contents($stdout);
            $output .= stream_get_contents($stderr);
            fclose($stdout);
            fclose($stderr);
            $codes[] = proc_close($process);
        }

        $this->assertSame([0, 0, 0, 0], $codes, $output);

        return ['output' => $output, 'codes' => $codes];
    }
}
