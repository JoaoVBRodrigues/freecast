<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class PilotPreflight extends Command
{
    protected $signature = 'pilot:preflight {--test-database : Permit the isolated freecast_test database for browser validation}';

    protected $description = 'Check the isolated beta before starting a Quick Tunnel';

    public function handle(): int
    {
        $url = (string) config('app.url');
        $host = parse_url($url, PHP_URL_HOST);
        $pgsql = config('database.connections.pgsql');
        $database = (string) $pgsql['database'];
        $sessionConnection = config('session.connection') ?: config('database.default');
        $queueConnection = config('queue.connections.database.connection') ?: config('database.default');
        $cacheConnection = config('cache.stores.database.connection') ?: config('database.default');
        $cacheLockConnection = config('cache.stores.database.lock_connection') ?: $cacheConnection;
        $isTestDatabase = $this->option('test-database');

        $requirements = [
            ['Application environment must be production.', app()->environment('production')],
            ['APP_DEBUG must be false.', config('app.debug') === false],
            ['APP_URL must use HTTPS and include a host.', parse_url($url, PHP_URL_SCHEME) === 'https' && is_string($host) && $host !== ''],
            ['The default database connection must be PostgreSQL.', config('database.default') === 'pgsql'],
            ['PostgreSQL must use the isolated loopback service without a database URL override.',
                $pgsql['host'] === '127.0.0.1'
                && (int) $pgsql['port'] === ($isTestDatabase ? 5434 : 5436)
                && in_array($pgsql['url'], [null, ''], true)],
            ['PostgreSQL credentials must be configured.',
                is_string($pgsql['username']) && $pgsql['username'] !== ''
                && is_string($pgsql['password']) && $pgsql['password'] !== ''],
            ['The beta requires the dedicated PostgreSQL role.',
                $isTestDatabase || $pgsql['username'] === 'freecast_beta'],
            ['Beta sessions must use PostgreSQL.',
                $isTestDatabase || (config('session.driver') === 'database' && $sessionConnection === 'pgsql')],
            ['The queue must use the database driver.', config('queue.default') === 'database'],
            ['Database-backed queue and cache connections must use PostgreSQL.',
                ($queueConnection === 'pgsql')
                && (config('cache.default') !== 'database'
                    || ($cacheConnection === 'pgsql' && $cacheLockConnection === 'pgsql'))],
            ['The Reverb broadcaster must be enabled.', config('broadcasting.default') === 'reverb'],
            ['Beta cache must use the database.', $isTestDatabase || config('cache.default') === 'database'],
            ['The Reverb app ID, key, and secret must be configured.',
                is_string(config('broadcasting.connections.reverb.app_id'))
                && config('broadcasting.connections.reverb.app_id') !== ''
                && is_string(config('broadcasting.connections.reverb.key'))
                && config('broadcasting.connections.reverb.key') !== ''
                && is_string(config('broadcasting.connections.reverb.secret'))
                && config('broadcasting.connections.reverb.secret') !== ''],
            ['The beta requires its own Reverb credentials.',
                $isTestDatabase || (
                    config('broadcasting.connections.reverb.app_id') === 'freecast-beta'
                    && ! in_array(config('broadcasting.connections.reverb.key'), ['freecast-local-key', 'freecast-key'], true)
                    && ! in_array(config('broadcasting.connections.reverb.secret'), ['freecast-local-secret', 'freecast-secret'], true)
                )],
            ['Laravel must publish to Reverb over loopback HTTP on port 8082.',
                config('broadcasting.connections.reverb.options.host') === '127.0.0.1'
                && (int) config('broadcasting.connections.reverb.options.port') === 8082
                && config('broadcasting.connections.reverb.options.scheme') === 'http'],
            ['Reverb must listen only on loopback port 8082.',
                config('reverb.servers.reverb.host') === '127.0.0.1'
                && (int) config('reverb.servers.reverb.port') === 8082],
            ['The Reverb origin allowlist must contain only the configured HTTPS hostname.',
                is_string($host)
                && config('reverb.apps.apps.0.allowed_origins') === [$host]],
            ['The session cookie must be unique to the pilot and secure.',
                config('session.cookie') === 'freecast_pilot_session'
                && config('session.secure') === true
                && ($isTestDatabase || (config('session.http_only') === true && config('session.same_site') === 'lax'))
                && config('session.domain') === null],
            ['APP_KEY must be configured.', is_string(config('app.key')) && config('app.key') !== ''],
            ['The pilot requires its own database.', $database === ($isTestDatabase ? 'freecast_test' : 'freecast_beta')],
        ];

        foreach ($requirements as [$message, $passed]) {
            if (! $passed) {
                $this->error($message);

                return self::FAILURE;
            }
        }

        if ($isTestDatabase) {
            try {
                \App\Support\TestEnvironmentGuard::assert();
            } catch (\RuntimeException) {
                $this->error('Test pilot requires effective PostgreSQL freecast_test and exclusive test storage.');

                return self::FAILURE;
            }
        }

        if (! $isTestDatabase && ! $this->hasIsolatedBetaStorage()) {
            $this->error('Beta storage must be the writable storage/app/beta-private directory in the beta checkout.');

            return self::FAILURE;
        }

        try {
            app('encrypter');
            if (DB::connection()->selectOne('select current_database() as name')->name !== $database) {
                $this->error('Effective PostgreSQL database differs from the declared pilot database.');

                return self::FAILURE;
            }
            DB::connection($sessionConnection)->getPdo();
            DB::connection($queueConnection)->getPdo();
            if (config('cache.default') === 'database') {
                DB::connection($cacheConnection)->getPdo();
                DB::connection($cacheLockConnection)->getPdo();
            }
            $migrator = app('migrator');
            $paths = [...$migrator->paths(), database_path('migrations')];
            if (! $migrator->repositoryExists() || array_diff(array_keys($migrator->getMigrationFiles($paths)), $migrator->getRepository()->getRan())) {
                $this->error('Pilot database migrations are pending. Apply them on the intended database before starting the pilot.');

                return self::FAILURE;
            }

            $demoAccounts = User::query()
                ->whereIn('email', ['mestre@freecast.test', 'jogador@freecast.test', 'convidada@freecast.test'])
                ->get(['password']);
        } catch (Throwable) {
            $this->error('Pilot persistence or encryption could not be verified. Check configuration and connectivity locally.');

            return self::FAILURE;
        }

        if (! $isTestDatabase && $demoAccounts->isNotEmpty()) {
            $this->error('Reserved demonstration accounts are not allowed in the beta database.');

            return self::FAILURE;
        }

        foreach ($demoAccounts as $account) {
            if (Hash::check('Mesa2026!', $account->password)) {
                $this->error('A seeded demonstration account still accepts its bundled password. Change its password before exposing the application.');

                return self::FAILURE;
            }
        }

        $this->info("Pilot preflight passed for PostgreSQL database '{$database}'.");

        return self::SUCCESS;
    }

    private function hasIsolatedBetaStorage(): bool
    {
        $project = realpath(base_path());
        if ($project === false) {
            return false;
        }

        $expected = $project.DIRECTORY_SEPARATOR.implode(DIRECTORY_SEPARATOR, ['storage', 'app', 'beta-private']);
        $actual = realpath((string) config('filesystems.disks.local.root'));

        return $actual === $expected && is_dir($actual) && is_writable($actual);
    }
}
