<?php 

namespace App\Services;
use RuntimeException;

class BackupService
{
    private string $dir = WRITEPATH . 'backups/';

    public function run(): array
    {
        $file = $this->dir . 'db_cuaca_' . date('Ymd_His') . '.dump';
        
        $cmd = sprintf('docker exec -i -e PGPASSFILE=%s postgres pg_dump -h %s -U %s -Fc %s > %s 2>&1',
            escapeshellarg('/home/azure/.pgpass'),
            escapeshellarg(env('backup.host')),
            escapeshellarg(env('backup.user')),
            escapeshellarg(env('backup.db')),
            escapeshellarg($file)
        );

        exec($cmd, $out, $code);

        if ($code !== 0) {
            throw new RuntimeException(implode("\n", $out));
        }

        file_put_contents("$file.sha256", hash_file('sha256', $file));
        return ['file' => basename($file), 'size' => filesize($file)];
    }
}