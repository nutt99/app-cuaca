<?php

namespace App\Libraries;

class ApiClient
{
    private static function opsi(array $tambahan = []): array
    {
        return array_merge([
            'timeout'         => 60,
            'connect_timeout' => 10,
            'http_errors'     => false,
            'headers'         => [
                'X-API-KEY'    => env('API_SECRET'),
                'Accept'       => 'application/json',
                'Content-Type' => 'application/json',
            ]
        ], $tambahan);
    }

    private static function kirim(string $method, string $url, array $opsi): array
    {
        try {
            $res = \Config\Services::curlrequest()->request($method, $url, $opsi);
            return ['code' => $res->getStatusCode(), 'body' => json_decode($res->getBody(), true)];
        } catch (\Throwable $e) {
            return ['code' => 503, 'body' => [
                'status' => 'error',
                'message' => 'Tidak bisa menghubungi ' . $url . ' - ' . $e->getMessage(),
            ]];
        }
    }

    public static function get(string $url, array $query = []): array
    {
        return self::kirim('get', $url, self::opsi(['query' => $query]));
    }

    public static function post(string $url, array $data): array
    {
        return self::kirim('post', $url, self::opsi(['json' => $data]));
    }

    public static function publik(string $url, array $query = []): ?array
    {
        try {
            $res = \Config\Services::curlrequest()->get($url, [
                'timeout' => 20,
                'http_errors' => false,
                'query' => $query,
            ]);
            return $res->getStatusCode() == 200 ? json_decode($res->getBody(), true) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
