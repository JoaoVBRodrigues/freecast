<?php

// This process both verifies and performs the action; no separate preflight gap.
try {
    require __DIR__.'/../vendor/autoload.php';
    if (getenv('FREECAST_TEST_RUNTIME') !== '1' || getenv('APP_ENV') !== 'validation'
        || getenv('DB_CONNECTION') !== 'pgsql' || getenv('DB_DATABASE') !== 'freecast_test'
        || ! getenv('FREECAST_PRIVATE_ROOT')) {
        throw new RuntimeException('Explicit isolated environment is missing. No action performed.');
    }
    $app = require __DIR__.'/../bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    App\Support\TestEnvironmentGuard::assert();
    switch ($argv[1] ?? '') {
        case 'prepare':
            $exit = $kernel->call('migrate', ['--force' => true]);
            echo $kernel->output();
            if ($exit !== 0) { exit($exit); }
            App\Support\TestEnvironmentGuard::assert();
            $exit = $kernel->call('db:seed', ['--class' => Database\Seeders\TestFixtureSeeder::class, '--force' => true]);
            echo $kernel->output();
            exit($exit);
        case 'assert':
            echo "Isolation verified in PHP: PostgreSQL freecast_test, exclusive test storage, validation runtime.\n";
            break;
        case 'seed-restore-smoke':
            (require __DIR__.'/seed-restore-smoke-fixture.php')();
            echo "Synthetic campaign and PNG prepared in the isolated browser environment.\n";
            break;
        default:
            throw new RuntimeException('Unknown test action.');
    }
} catch (Throwable $exception) {
    // Laravel's console exception renderer may return exit code zero. Always
    // propagate bootstrap/guard/action failures to the native script caller.
    fwrite(STDERR, 'Isolated test action failed ('.$exception::class."). No subsequent action executed.\n");
    exit(1);
}
