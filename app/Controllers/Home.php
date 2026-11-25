<?php

namespace App\Controllers;

use App\Libraries\ApiClient;

class Home extends BaseController
{
    public function index(): string
    {
        return view('dashboard_cuaca');
    }

    // POST /proxy/sinkron-c -> memicu App C mengirim daftar kota ke App B (C -> B -> C)
    public function sinkronAppC()
    {
        set_time_limit(0);

        $urlC = rtrim((string) env('URL_APP_C', ''), '/');
        if ($urlC === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'URL_APP_C belum diatur di file .env',
            ]);
        }

        $res = ApiClient::post($urlC . '/api/wilayah/kirim-ke-cuaca', []);
        return $this->response->setStatusCode($res['code'] ?: 500)->setJSON($res['body'] ?? [
            'status'  => 'error',
            'message' => 'Tidak ada respon dari App C',
        ]);
    }

    // GET /proxy/ringkasan-c -> mengambil data gabungan gempa + kota + cuaca dari App C
    public function ringkasanAppC()
    {
        $urlC = rtrim((string) env('URL_APP_C', ''), '/');
        if ($urlC === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'URL_APP_C belum diatur di file .env',
            ]);
        }

        $res = ApiClient::get($urlC . '/api/wilayah/ringkasan');
        return $this->response->setStatusCode($res['code'] ?: 500)->setJSON($res['body'] ?? []);
    }
}
