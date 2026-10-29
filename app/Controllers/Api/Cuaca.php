<?php

namespace App\Controllers\Api;

use App\Libraries\ApiClient;
use App\Models\{LokasiModel, CuacaModel};
use CodeIgniter\RESTful\ResourceController;

class Cuaca extends ResourceController
{
    protected $modelName = 'App\Models\CuacaModel';
    protected $format = 'json';

    // GET /api/cuaca/terbaru: cuaca terbaru tiap lokasi (Sesuai kode Anda yang sudah ada)
    public function index()
    {
        $db = \Config\Database::connect();
        $rows = $db->query("
            SELECT l.kota_id, l.nama, l.latitude, l.longitude, c.suhu, c.hujan, c.waktu
             FROM lokasi l
             JOIN cuaca c ON c.id = (SELECT MAX(id) FROM cuaca WHERE lokasi_id = l.id)
        ")->getResultArray();
                 
        return $this->respond($rows);
    }

    // POST /api/lokasi: (C -> B) terima kota, ambil cuaca Open-Meteo, kirim ke C
    public function terimaLokasi()
    {
        $input = $this->request->getJSON(true);
        $daftar = $input['lokasi'] ?? [];
        if (!$daftar) return $this->failValidationErrors('Daftar lokasi kosong');

        $lokModel = new LokasiModel();
        $cuacaModel = new CuacaModel();
        $terkirim = [];

        foreach (array_chunk($daftar, 50) as $kelompok) {
            $json = ApiClient::publik('https://api.open-meteo.com/v1/forecast', [
                'latitude' => implode(',', array_column($kelompok, 'latitude')),
                'longitude' => implode(',', array_column($kelompok, 'longitude')),
                'current' => 'temperature_2m,precipitation',
                'timezone' => 'Asia/Jakarta',
            ]);

            if (!$json) return $this->failServerError('Open-Meteo tidak bisa diakses');
            if (isset($json['current'])) $json = [$json];

            foreach ($kelompok as $i => $l) {
                $lok = $lokModel->where('kota_id', $l['kota_id'])->first();
                $lokId = $lok['id'] ?? $lokModel->insert([
                    'kota_id' => $l['kota_id'], 'nama' => $l['nama'],
                    'latitude' => $l['latitude'], 'longitude' => $l['longitude'],
                ]);
                $cur = $json[$i]['current'] ?? [];
                $row = [
                    'lokasi_id' => $lokId,
                    'suhu' => $cur['temperature_2m'] ?? null,
                    'hujan' => $cur['precipitation'] ?? null,
                    'waktu' => $cur['time'] ?? null,
                ];
                $cuacaModel->insert($row);
                $terkirim[] = ['kota_id' => $l['kota_id']] + $row;
            }
        }

        $balik = ApiClient::post(env('URL_APP_C') . '/api/cuaca-masuk', ['cuaca' => $terkirim]);
        return $this->respondCreated(['disimpan' => count($terkirim), 'respon_app_c' => $balik['body']]);
    }

    // --- TAMBAHAN UNTUK CRUD STANDAR ---

    // GET /api/cuaca/{id}
    public function show($id = null)
    {
        $data = $this->model->find($id); // $this->model merujuk ke CuacaModel karena $modelName sudah diset
        if ($data) {
            return $this->respond($data);
        }
        return $this->failNotFound('Data tidak ditemukan.');
    }

    // POST /api/cuaca (Manual insert)
    public function create()
    {
        $data = $this->request->getJSON(true);
        if (!$data) $data = $this->request->getPost();

        if ($this->model->insert($data)) {
            return $this->respondCreated(['id' => $this->model->getInsertID(), 'message' => 'Data cuaca berhasil ditambahkan.']);
        }
        return $this->failValidationErrors($this->model->errors());
    }

    // PUT/PATCH /api/cuaca/{id}
    public function update($id = null)
    {
        $data = $this->request->getJSON(true);
        if (!$data) $data = $this->request->getRawInput();

        if (!$this->model->find($id)) {
            return $this->failNotFound('Data tidak ditemukan.');
        }

        if ($this->model->update($id, $data)) {
            return $this->respond(['message' => 'Data cuaca berhasil diubah.']);
        }
        return $this->failValidationErrors($this->model->errors());
    }

    // DELETE /api/cuaca/{id}
    public function delete($id = null)
    {
        $data = $this->model->find($id);
        if ($data) {
            $this->model->delete($id);
            return $this->respondDeleted(['message' => 'Data cuaca berhasil dihapus.']);
        }
        return $this->failNotFound('Data tidak ditemukan.');
    }
}