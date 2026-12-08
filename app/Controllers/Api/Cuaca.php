<?php
namespace App\Controllers\Api;

use App\Libraries\ApiClient;
use App\Models\{LokasiModel, CuacaModel};
use CodeIgniter\RESTful\ResourceController;

class Cuaca extends ResourceController
{
    protected $format = 'json';

    // POST /api/lokasi: (C -> B) terima kota, ambil cuaca Open-Meteo, kirim ke C
    public function terimaLokasi()
    {
        set_time_limit(0);

        $input  = $this->request->getJSON(true) ?: $this->request->getPost();
        $daftar = $input['lokasi'] ?? [];

        if (! is_array($daftar) || $daftar === []) {
            return $this->failValidationErrors('Daftar lokasi kosong atau format tidak valid');
        }

        foreach ($daftar as $i => $l) {
            if (
                ! is_array($l)
                || ! isset($l['kota_id'], $l['nama'], $l['latitude'], $l['longitude'])
                || ! is_numeric($l['kota_id'])
                || trim((string) $l['nama']) === ''
                || ! is_numeric($l['latitude'])
                || ! is_numeric($l['longitude'])
            ) {
                return $this->failValidationErrors("Item lokasi ke-{$i} tidak lengkap atau tipe datanya tidak valid");
            }
        }

        $lokModel   = new LokasiModel();
        $cuacaModel = new CuacaModel();
        $terkirim   = [];

        foreach (array_chunk($daftar, 50) as $kelompok) {
            $json = ApiClient::publik('https://api.open-meteo.com/v1/forecast', [
                'latitude'  => implode(',', array_column($kelompok, 'latitude')),
                'longitude' => implode(',', array_column($kelompok, 'longitude')),
                'current'   => 'temperature_2m,precipitation',
                'timezone'  => 'Asia/Jakarta',
            ]);

            if (! $json) {
                return $this->failServerError('Open-Meteo tidak bisa diakses');
            }
            if (isset($json['current'])) {
                $json = [$json];
            }

            foreach ($kelompok as $i => $l) {
                $lok = $lokModel->where('kota_id', (int) $l['kota_id'])->first();
                if ($lok) {
                    $lokId = (int) $lok['id'];
                    $lokModel->update($lokId, [
                        'nama'      => trim((string) $l['nama']),
                        'latitude'  => (float) $l['latitude'],
                        'longitude' => (float) $l['longitude'],
                    ]);
                } else {
                    $lokId = (int) $lokModel->insert([
                        'kota_id'   => (int) $l['kota_id'],
                        'nama'      => trim((string) $l['nama']),
                        'latitude'  => (float) $l['latitude'],
                        'longitude' => (float) $l['longitude'],
                    ]);
                }

                $cur = $json[$i]['current'] ?? [];
                $row = [
                    'lokasi_id' => $lokId,
                    'suhu'      => isset($cur['temperature_2m']) ? (float) $cur['temperature_2m'] : null,
                    'hujan'     => isset($cur['precipitation']) ? (float) $cur['precipitation'] : null,
                    'waktu'     => $cur['time'] ?? null,
                ];
                $cuacaModel->insert($row);
                $terkirim[] = ['kota_id' => (int) $l['kota_id']] + $row;
            }
        }

        $urlC = rtrim((string) env('URL_APP_C', ''), '/');
        if ($urlC !== '') {
            $balik = ApiClient::post($urlC . '/api/cuaca-masuk', ['cuaca' => $terkirim]);
        } else {
            $balik = [
                'code' => 400,
                'body' => [
                    'status'  => 'error',
                    'message' => 'URL_APP_C belum diatur di file .env',
                ],
            ];
        }

        return $this->respondCreated([
            'disimpan'     => count($terkirim),
            'status_app_c' => $balik['code'],
            'respon_app_c' => $balik['body'] ?? null,
        ]);
    }

    // GET /api/cuaca: cuaca terbaru tiap lokasi
    public function index()
    {
        $db   = \Config\Database::connect();
        $rows = $db->query("
            SELECT l.kota_id, l.nama, l.latitude, l.longitude, c.suhu, c.hujan, c.waktu 
            FROM lokasi l 
            JOIN cuaca c ON c.id = (SELECT MAX(id) FROM cuaca WHERE lokasi_id = l.id)
            ORDER BY l.kota_id ASC
        ")->getResultArray();

        $data = array_map(function ($r) {
            return [
                'kota_id'   => (int) $r['kota_id'],
                'nama'      => $r['nama'],
                'latitude'  => (float) $r['latitude'],
                'longitude' => (float) $r['longitude'],
                'suhu'      => $r['suhu'] !== null ? (float) $r['suhu'] : null,
                'hujan'     => $r['hujan'] !== null ? (float) $r['hujan'] : null,
                'waktu'     => $r['waktu'],
            ];
        }, $rows);

        return $this->respond($data);
    }
}