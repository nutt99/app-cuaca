<?php

namespace App\Controllers;

use App\Libraries\ApiClient;

class Home extends BaseController
{
    public function index(): string
    {
        session()->set('dashboard_ui', true);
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

        $res  = ApiClient::post($urlC . '/api/wilayah/kirim-ke-cuaca', []);
        $code = (int) ($res['code'] ?? 0);

        if ($code >= 500 || $code === 0) {
            return $this->response->setStatusCode(424)->setJSON([
                'status'  => 'error',
                'message' => "Server App C ({$urlC}) mengembalikan HTTP {$code}",
            ]);
        }

        return $this->response->setStatusCode($code)->setJSON($res['body'] ?? [
            'status'  => 'error',
            'message' => 'Respon App C tidak valid',
        ]);
    }

    public function ringkasanAppC()
    {
        $urlC = rtrim((string) env('URL_APP_C', ''), '/');
        if ($urlC === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'URL_APP_C belum diatur di file .env',
            ]);
        }

        $res  = ApiClient::get($urlC . '/api/wilayah/ringkasan');
        $code = (int) ($res['code'] ?? 0);

        if ($code >= 500 || $code === 0) {
            return $this->response->setStatusCode(424)->setJSON([
                'status'  => 'error',
                'message' => "Server App C ({$urlC}) mengembalikan HTTP {$code}",
            ]);
        }

        return $this->response->setStatusCode($code)->setJSON($res['body'] ?? []);
    }
}
