<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApiKeyFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $apiKey     = $request->getHeaderLine('X-API-KEY');
        $authHeader = $request->getHeaderLine('Authorization');
        $bearer     = '';

        if (preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
            $bearer = trim($matches[1]);
        }

        $token      = $bearer !== '' ? $bearer : $apiKey;
        $adminToken = env('API_SECRET', 'admin-secret-token');
        $dosenToken = env('DOSEN_TOKEN', 'token-dosen');

        $path = trim($request->getUri()->getPath(), '/');
        $isBackup = str_contains($path, 'backups');

        if ($isBackup) {
            // Jika tidak ada token atau token tidak dikenali -> 401 Unauthorized
            if ($token === '' || ($token !== $adminToken && $token !== $dosenToken)) {
                return service('response')->setStatusCode(401)->setJSON([
                    'status'  => 'error',
                    'message' => 'API key tidak valid',
                ]);
            }

            // Jika menggunakan token dosen -> 403 Forbidden (Sesuai SS-7-5)
            if ($token === $dosenToken) {
                return service('response')->setStatusCode(403)->setJSON([
                    'status'  => 'error',
                    'message' => 'Forbidden: Role dosen tidak memiliki akses untuk fitur backup',
                ]);
            }
        } else {
            // Endpoint umum (lokasi, cuaca): harus cocok dengan API_SECRET
            if ($token === '' || $token !== $adminToken) {
                return service('response')->setStatusCode(401)->setJSON([
                    'status'  => 'error',
                    'message' => 'API key tidak valid',
                ]);
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}