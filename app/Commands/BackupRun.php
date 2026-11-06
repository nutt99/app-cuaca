<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\BackupService;

class BackupRun extends BaseCommand
{
    protected $group       = 'Backup';
    protected $name        = 'backup:run';
    protected $description = 'Menjalankan backup database db_cuaca via Docker.';

    public function run(array $params)
    {
        try {
            $service = new BackupService();
            $result  = $service->run();
            CLI::write("OK {$result['file']} ({$result['size']} bytes)", 'green');
        } catch (\Exception $e) {
            CLI::error("Gagal: " . $e->getMessage());
        }
    }
}