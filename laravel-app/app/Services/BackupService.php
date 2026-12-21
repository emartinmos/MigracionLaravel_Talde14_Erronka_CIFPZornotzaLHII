<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PDO;

class BackupService
{
    private const TAULAK = [
        'ROLA',
        'LANGILEA',
        'KATEGORIA',
        'KOKALEKUA',
        'HARTZAILEA',
        'JABEA',
        'ERAKUNDEA',
        'ARTIKULUA',
        'AURKITZAILEA',
        'ERREKLAMAZIOA',
        'EMANALDIA',
        'MUGIMENDUA',
        'JAKINARAZPENA',
    ];

    /**
     * @return array{path: string, filename: string, timestamp: string}
     */
    public function eginBabesKopia(): array
    {
        $stamp = now()->format('Ymd_Hi');
        $displayDate = now()->format('d/m/Y H:i');
        $dir = rtrim((string) config('galdutakoak.shared_data_path'), '/\\');

        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = "backup_{$stamp}.sql";
        $path = $dir.DIRECTORY_SEPARATOR.$filename;

        $pdo = DB::connection()->getPdo();
        $dbName = DB::connection()->getDatabaseName();

        $out = [];
        $out[] = "-- Babes-kopia: {$stamp}";
        $out[] = "USE `{$dbName}`;";
        $out[] = 'SET FOREIGN_KEY_CHECKS=0;';
        $out[] = '';

        foreach (self::TAULAK as $taula) {
            $out[] = "-- {$taula}";
            $out[] = "DELETE FROM `{$taula}`;";

            $stmt = $pdo->query("SELECT * FROM `{$taula}`");
            if ($stmt !== false) {
                while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                    $values = [];
                    foreach ($row as $val) {
                        $values[] = $val === null ? 'NULL' : $pdo->quote((string) $val);
                    }
                    $out[] = "INSERT INTO `{$taula}` VALUES (".implode(', ', $values).');';
                }
            }
            $out[] = '';
        }

        $out[] = 'SET FOREIGN_KEY_CHECKS=1;';
        $out[] = '';

        file_put_contents($path, implode("\n", $out), LOCK_EX);
        $this->gordeAzkenKopiaData($displayDate);

        return [
            'path' => $path,
            'filename' => $filename,
            'timestamp' => $displayDate,
        ];
    }

    public function irakurriAzkenKopiaData(): string
    {
        $file = rtrim((string) config('galdutakoak.shared_data_path'), '/\\')
            .DIRECTORY_SEPARATOR
            .config('galdutakoak.last_backup_filename', 'azken_kopia.txt');

        if (is_file($file)) {
            $val = trim((string) file_get_contents($file));
            if ($val !== '') {
                return $val;
            }
        }

        return 'Ez dago azken kopiarik';
    }

    public function egiaztatuKonexioa(): bool
    {
        try {
            DB::connection()->getPdo();
            DB::selectOne('SELECT 1');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function gordeAzkenKopiaData(string $data): void
    {
        $file = rtrim((string) config('galdutakoak.shared_data_path'), '/\\')
            .DIRECTORY_SEPARATOR
            .config('galdutakoak.last_backup_filename', 'azken_kopia.txt');

        file_put_contents($file, $data, LOCK_EX);
    }
}
