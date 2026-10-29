<?php

namespace App\Controllers\Api;

use App\Models\LokasiModel;
use CodeIgniter\RESTful\ResourceController;

class Lokasi extends ResourceController
{
    protected $modelName = 'App\Models\LokasiModel';
    protected $format    = 'json';

    // GET /api/lokasi
    public function index()
    {
        return $this->respond($this->model->findAll());
    }

    // GET /api/lokasi/{id}
    public function show($id = null)
    {
        $data = $this->model->find($id);
        if ($data) {
            return $this->respond($data);
        }
        return $this->failNotFound('Data tidak ditemukan.');
    }

    // POST /api/lokasi
    public function create()
    {
        $data = $this->request->getJSON(true); // Pastikan menerima JSON
        if (!$data) {
            $data = $this->request->getPost(); // Fallback ke form data biasa
        }

        if ($this->model->insert($data)) {
            return $this->respondCreated(['id' => $this->model->getInsertID(), 'message' => 'Data berhasil ditambahkan.']);
        }
        return $this->failValidationErrors($this->model->errors());
    }

    // PUT/PATCH /api/lokasi/{id}
    public function update($id = null)
    {
        $data = $this->request->getJSON(true);
        if (!$data) {
             $data = $this->request->getRawInput();
        }

        if (!$this->model->find($id)) {
            return $this->failNotFound('Data tidak ditemukan.');
        }

        if ($this->model->update($id, $data)) {
            return $this->respond(['message' => 'Data berhasil diubah.']);
        }
        return $this->failValidationErrors($this->model->errors());
    }

    // DELETE /api/lokasi/{id}
    public function delete($id = null)
    {
        $data = $this->model->find($id);
        if ($data) {
            $this->model->delete($id);
            return $this->respondDeleted(['message' => 'Data berhasil dihapus.']);
        }
        return $this->failNotFound('Data tidak ditemukan.');
    }
}