<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\LokasiModel;
use App\Models\CuacaModel;
use App\Libraries\ApiClient;

class CuacaLokasiSeeder extends Seeder
{
    public function run()
    {
        $lokasiModel = new LokasiModel();
        $cuacaModel = new CuacaModel();

        // 1. Data 32 Kota/Kabupaten di Indonesia beserta titik koordinatnya
        $dataLokasi = [
            ['kota_id' => 310, 'nama' => 'Medan', 'latitude' => 3.5952, 'longitude' => 98.6722],
            ['kota_id' => 311, 'nama' => 'Jakarta', 'latitude' => -6.2088, 'longitude' => 106.8456],
            ['kota_id' => 312, 'nama' => 'Surabaya', 'latitude' => -7.2504, 'longitude' => 112.7688],
            ['kota_id' => 313, 'nama' => 'Bandung', 'latitude' => -6.9147, 'longitude' => 107.6098],
            ['kota_id' => 314, 'nama' => 'Makassar', 'latitude' => -5.1476, 'longitude' => 119.4327],
            ['kota_id' => 315, 'nama' => 'Semarang', 'latitude' => -6.9667, 'longitude' => 110.4167],
            ['kota_id' => 316, 'nama' => 'Palembang', 'latitude' => -2.9833, 'longitude' => 104.7667],
            ['kota_id' => 317, 'nama' => 'Batam', 'latitude' => 1.1333, 'longitude' => 104.0500],
            ['kota_id' => 318, 'nama' => 'Pekanbaru', 'latitude' => 0.5333, 'longitude' => 101.4500],
            ['kota_id' => 319, 'nama' => 'Malang', 'latitude' => -7.9833, 'longitude' => 112.6333],
            ['kota_id' => 320, 'nama' => 'Padang', 'latitude' => -0.9500, 'longitude' => 100.3500],
            ['kota_id' => 321, 'nama' => 'Denpasar', 'latitude' => -8.6500, 'longitude' => 115.2167],
            ['kota_id' => 322, 'nama' => 'Samarinda', 'latitude' => -0.5000, 'longitude' => 117.1500],
            ['kota_id' => 323, 'nama' => 'Banjarmasin', 'latitude' => -3.3167, 'longitude' => 114.5833],
            ['kota_id' => 324, 'nama' => 'Jambi', 'latitude' => -1.6000, 'longitude' => 103.6167],
            ['kota_id' => 325, 'nama' => 'Balikpapan', 'latitude' => -1.2667, 'longitude' => 116.8333],
            ['kota_id' => 326, 'nama' => 'Surakarta', 'latitude' => -7.5667, 'longitude' => 110.8167],
            ['kota_id' => 327, 'nama' => 'Manado', 'latitude' => 1.4833, 'longitude' => 124.8333],
            ['kota_id' => 328, 'nama' => 'Kupang', 'latitude' => -10.1667, 'longitude' => 123.5833],
            ['kota_id' => 329, 'nama' => 'Jayapura', 'latitude' => -2.5333, 'longitude' => 140.7167],
            ['kota_id' => 330, 'nama' => 'Mataram', 'latitude' => -8.5833, 'longitude' => 116.1167],
            ['kota_id' => 331, 'nama' => 'Yogyakarta', 'latitude' => -7.8000, 'longitude' => 110.3667],
            ['kota_id' => 332, 'nama' => 'Ambon', 'latitude' => -3.7000, 'longitude' => 128.1833],
            ['kota_id' => 333, 'nama' => 'Bengkulu', 'latitude' => -3.8000, 'longitude' => 102.2667],
            ['kota_id' => 334, 'nama' => 'Kendari', 'latitude' => -3.9667, 'longitude' => 122.5833],
            ['kota_id' => 335, 'nama' => 'Palu', 'latitude' => -0.9000, 'longitude' => 119.8667],
            ['kota_id' => 336, 'nama' => 'Tarakan', 'latitude' => 3.3000, 'longitude' => 117.6333],
            ['kota_id' => 337, 'nama' => 'Banda Aceh', 'latitude' => 5.5500, 'longitude' => 95.3167],
            ['kota_id' => 338, 'nama' => 'Ternate', 'latitude' => 0.8000, 'longitude' => 127.4000],
            ['kota_id' => 339, 'nama' => 'Gorontalo', 'latitude' => 0.5333, 'longitude' => 123.0667],
            ['kota_id' => 340, 'nama' => 'Pontianak', 'latitude' => -0.0333, 'longitude' => 109.3333],
            ['kota_id' => 341, 'nama' => 'Palangka Raya', 'latitude' => -2.2000, 'longitude' => 113.9167],
        ];

        echo "Memulai proses Seeding untuk " . count($dataLokasi) . " kota...\n";

        // 2. Pecah per 50 array agar URL API tidak terlalu panjang (Chunking)
        foreach (array_chunk($dataLokasi, 50) as $kelompok) {
            $lats = implode(',', array_column($kelompok, 'latitude'));
            $lons = implode(',', array_column($kelompok, 'longitude'));

            // 3. Tarik data cuaca dari Open-Meteo
            $json = ApiClient::publik('https://api.open-meteo.com/v1/forecast', [
                'latitude'  => $lats,
                'longitude' => $lons,
                'current'   => 'temperature_2m,precipitation',
                'timezone'  => 'Asia/Jakarta',
            ]);

            if (!$json) {
                echo "Gagal mengambil data dari Open-Meteo. Lanjut ke proses berikutnya...\n";
                continue; // Lanjut ke chunking berikutnya jika error
            }

            // Jika respons dari Open Meteo hanya 1 lokasi, ubah ke multidimensi
            if (isset($json['current'])) {
                $json = [$json];
            }

            // 4. Masukkan data ke Database
            foreach ($kelompok as $i => $lok) {
                // Cek data di tabel lokasi, hindari duplikat
                $existing = $lokasiModel->where('kota_id', $lok['kota_id'])->first();
                $lokId = $existing['id'] ?? $lokasiModel->insert($lok);

                // Ambil current sesuai index
                $cur = $json[$i]['current'] ?? [];
                
                // Simpan history cuaca
                $cuacaModel->insert([
                    'lokasi_id' => $lokId,
                    'suhu'      => $cur['temperature_2m'] ?? null,
                    'hujan'     => $cur['precipitation'] ?? null,
                    'waktu'     => $cur['time'] ?? null,
                ]);
            }
        }

        echo "Seeding selesai! Data cuaca riil untuk " . count($dataLokasi) . " kota berhasil ditambahkan.\n";
    }
}