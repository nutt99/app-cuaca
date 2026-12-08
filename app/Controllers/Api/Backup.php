<?php
namespace App\Controllers\Api;

use CodeIgniter\RESTful\ResourceController;

class Backup extends ResourceController
{
    public function index()
    {
        $files = glob(WRITEPATH . 'backups/db_cuaca_*.dump') ?: [];
        return $this->respond(array_map(fn($f) => [
            'file' => basename($f),
            'size' => filesize($f),
            'time' => date('c', filemtime($f)),
        ], $files));
    }

    public function create()
    {
        $service = new \App\Services\BackupService();
        try {
            $result = $service->run();
            return $this->respondCreated($result);
        } catch (\RuntimeException $e) {
            return $this->failServerError($e->getMessage());
        }
    }

    public function verify(string $name)
    {
        if (! preg_match('/^db_cuaca_\d{8}_\d{6}\.dump$/', $name)) {
            return $this->failValidationErrors('Nama file tidak valid');
        }

        $file = WRITEPATH . 'backups/' . $name;
        if (! is_file($file)) {
            return $this->failNotFound('File backup tidak ditemukan');
        }

        $shaFile = "$file.sha256";
        $sumok   = false;
        if (is_file($shaFile)) {
            $expectedHash = trim((string) file_get_contents($shaFile));
            $actualHash   = hash_file('sha256', $file);
            if ($expectedHash !== '' && $actualHash !== false) {
                $sumok = hash_equals($expectedHash, $actualHash);
            }
        }

        exec('docker exec -i postgres pg_restore -l < ' . escapeshellarg($file) . ' 2>&1', $out, $code);

        return $this->respond([
            'file'     => $name,
            'checksum' => $sumok,
            'readable' => $code === 0,
        ]);
    }
}