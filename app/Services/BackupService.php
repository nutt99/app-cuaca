<?php

namespace App\Services;

use RuntimeException;

class BackupService
{
    private string $dir = WRITEPATH . 'backups/';

    public function run(): array
    {
        if (! is_dir($this->dir)) {
            mkdir($this->dir, 0755, true);
        }

        $file   = $this->dir . 'db_cuaca_' . date('Ymd_His') . '.dump';
        $pgpass = env('backup.pgpass', '/root/.pgpass');
        $host   = env('backup.host', 'localhost');
        $user   = env('backup.user', 'r_backup');
        $db     = env('backup.db', 'db_cuaca');

        $cmd = sprintf(
            'docker exec -i -e PGPASSFILE=%s postgres pg_dump -h %s -U %s -Fc %s > %s 2>&1',
            escapeshellarg($pgpass),
            escapeshellarg($host),
            escapeshellarg($user),
            escapeshellarg($db),
            escapeshellarg($file)
        );

        exec($cmd, $out, $code);
        if ($code !== 0) {
            if (is_file($file)) {
                unlink($file);
            }
            throw new RuntimeException(implode("\n", $out));
        }

        if (! is_file($file) || filesize($file) === 0) {
            if (is_file($file)) unlink($file);
            throw new RuntimeException("Backup file is empty or invalid: $file");
        }

        $hash = hash_file('sha256', $file);
        if ($hash === false) {
            throw new RuntimeException("Failed to compute SHA256 hash for $file");
        }
        file_put_contents("$file.sha256", $hash);

        return [
            'file' => basename($file),
            'size' => filesize($file),
        ];
    }
}