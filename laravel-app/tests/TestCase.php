<?php

namespace Tests;

use App\Models\Langilea;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    private static bool $testDbReady = false;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'mariadb',
            'database.connections.mariadb.database' => 'erronka_galduak_test',
            'database.connections.mariadb.username' => 'root',
            'database.connections.mariadb.password' => 'rootpw',
            'galdutakoak.shared_data_path' => '/tmp/galdutakoak_test_shared',
            'galdutakoak.item_images_path' => '/tmp/galdutakoak_test_images',
            'galdutakoak.xsd_schema_path' => '/var/www/shared/xsd/artikuluak.xsd',
        ]);
        DB::purge('mariadb');

        if (! self::$testDbReady) {
            $this->bootstrapTestDatabase();
            self::$testDbReady = true;
        }

        $shared = (string) config('galdutakoak.shared_data_path');
        $images = (string) config('galdutakoak.item_images_path');
        if (! is_dir($shared.'/sinadurak')) {
            mkdir($shared.'/sinadurak', 0775, true);
        }
        if (! is_dir($images)) {
            mkdir($images, 0775, true);
        }
    }

    protected function bootstrapTestDatabase(): void
    {
        $files = [
            '/var/www/shared/db-init/01-schema.sql',
            '/var/www/shared/db-init/03-seed.sql',
            '/var/www/shared/db-init/04-trigger.sql',
            '/var/www/shared/db-init/05-procedures.sql',
        ];

        $combined = "SET NAMES utf8mb4;\n";
        foreach ($files as $idx => $file) {
            $sql = (string) file_get_contents($file);
            $sql = str_replace('erronka_galduak', 'erronka_galduak_test', $sql);
            if ($idx >= 2) {
                $combined .= "\nUSE erronka_galduak_test;\n";
            }
            $combined .= "\n".$sql."\n";
        }

        $tmpSql = '/tmp/init_erronka_test.sql';
        file_put_contents($tmpSql, $combined);

        $cmd = 'mariadb -h db -u root -prootpw < '.escapeshellarg($tmpSql).' 2>&1';
        exec($cmd, $output, $exitCode);
        if ($exitCode !== 0) {
            throw new \RuntimeException('Failed to bootstrap erronka_galduak_test: '.implode("\n", $output));
        }

        DB::purge('mariadb');
    }

    protected function actingAsRole(string $username): Langilea
    {
        $user = Langilea::with('rola')->where('erabiltzailea', $username)->firstOrFail();
        $this->actingAs($user);

        return $user;
    }
}
