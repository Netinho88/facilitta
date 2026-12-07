<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        if (config('app.env') === 'testing') {
            $expectedDatabase = 'facilita_test_20261012';
            $expectedUsername = 'fac9c2_test';
            $expectedDatadir = realpath(base_path('storage/framework/testing/mariadb_facilita_test_20261013'));
            $connection = config('database.default');
            $connectionConfig = config('database.connections.'.$connection, []);

            if (
                $connection !== 'mysql'
                || ($connectionConfig['host'] ?? null) !== '127.0.0.1'
                || (string) ($connectionConfig['port'] ?? '') !== '3307'
                || ($connectionConfig['database'] ?? null) !== $expectedDatabase
                || ($connectionConfig['username'] ?? null) !== $expectedUsername
                || strcasecmp((string) ($connectionConfig['database'] ?? ''), 'facilitadb') === 0
                || !$expectedDatadir
            ) {
                throw new RuntimeException('Tests blocked: database configuration is not the authorized isolated test database.');
            }

            $connectionIdentity = DB::connection($connection)->selectOne(
                'SELECT DATABASE() AS selected_database, CURRENT_USER() AS authenticated_account, @@datadir AS datadir'
            );

            $actualDatadir = rtrim(str_replace('\\', '/', (string) ($connectionIdentity->datadir ?? '')), '/');
            $expectedDatadir = rtrim(str_replace('\\', '/', $expectedDatadir), '/');

            if (
                ($connectionIdentity->selected_database ?? null) !== $expectedDatabase
                || ($connectionIdentity->authenticated_account ?? null) !== $expectedUsername.'@127.0.0.1'
                || strcasecmp($actualDatadir, $expectedDatadir) !== 0
            ) {
                throw new RuntimeException('Tests blocked: the connected server is not the authorized isolated test instance.');
            }

            foreach (DB::connection($connection)->select('SHOW GRANTS') as $grantRow) {
                $grant = (string) current((array) $grantRow);
                if (
                    (preg_match('/ON\s+\*\.\*/i', $grant) && !preg_match('/^GRANT\s+USAGE\s+ON\s+\*\.\*/i', $grant))
                    || preg_match('/WITH GRANT OPTION/i', $grant)
                ) {
                    throw new RuntimeException('Tests blocked: the test account has privileges broader than the isolated schema.');
                }
            }
        }

        return $app;
    }
}
