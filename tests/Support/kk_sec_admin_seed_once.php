<?php

use Database\Seeders\CompetitionAdminSeeder;
use Database\Seeders\KkAdministratorSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$connection = (string) config('database.default');
$database = (string) config("database.connections.{$connection}.database");

if (! app()->environment('testing') || $connection !== 'mysql' || $database !== 'opstinakotor_digital_testing') {
    fwrite(STDERR, "refused\n");
    exit(2);
}

$which = $argv[1] ?? '';
$class = match ($which) {
    'kk' => KkAdministratorSeeder::class,
    'competition' => CompetitionAdminSeeder::class,
    default => null,
};

if ($class === null) {
    fwrite(STDERR, "refused\n");
    exit(2);
}

$roles = $kernel->call('db:seed', ['--class' => RoleSeeder::class]);
$roleOutput = $kernel->output();
if ($roles !== 0) {
    fwrite(STDERR, $roleOutput);
    exit($roles);
}

$code = $kernel->call('db:seed', ['--class' => $class]);
fwrite(STDOUT, $roleOutput.$kernel->output());
exit($code);
