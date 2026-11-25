# Panduan Audit & Penyesuaian Integrasi App B (Cuaca - CodeIgniter 4)

Dokumen ini adalah spesifikasi teknis untuk **coding agent** agar mengaudit dan menyesuaikan repositori `app-cuaca` (App B) supaya terintegrasi penuh dengan **App C (Wilayah)** dan **App A (Gempa)** sesuai arsitektur 3-API ($A \leftrightarrow C \leftrightarrow B$), **tanpa merusak fitur backup dan autentikasi dosen yang sudah ada**.

---

## 1. Aturan Wajib Sebelum Mengubah Kode (Guardrails)

1. **Audit dulu sebelum menimpa file.** Repositori ini sudah memiliki fitur tambahan di luar panduan dasar:
   - `app/Controllers/Api/Backup.php`
   - `app/Services/BackupService.php`
   - `app/Commands/BackupRun.php`
   - `backup.sh`, `verify.sh`, konfigurasi `backup.*`, dan `DOSEN_TOKEN` di `.env`
   - `app/Controllers/Api/Lokasi.php` & `app/Database/Seeds/CuacaLokasiSeeder.php`
2. **Jangan hapus atau merusak fitur backup dan `DOSEN_TOKEN`.** Semua perubahan pada `ApiKeyFilter.php`, `Routes.php`, dan `.env` wajib tetap menjaga endpoint `/api/backups*` berjalan normal.
3. **Database menggunakan PostgreSQL (`DBDriver = Postgre`).** Jangan gunakan tipe data `DOUBLE` (gunakan `FLOAT` untuk koordinat, suhu, dan hujan).
4. **Hati-hati karakter non-ASCII.** Header autentikasi wajib menggunakan ASCII standar `X-API-KEY` (bukan karakter Yunani seperti di salinan PDF).

---

## 2. Arsitektur & Kontrak Integrasi App B (Cuaca)

App B **hanya berkomunikasi langsung dengan App C (Wilayah)** dan API publik **Open-Meteo**. App B tidak menembak App A secara langsung.

| Aplikasi | Port Default | Database | Base URL Env |
| :--- | :--- | :--- | :--- |
| App A: Gempa | `8080` | `db_gempa` | `URL_APP_A` |
| **App B: Cuaca (Repo ini)** | **`8081`** | **`db_cuaca`** | **`URL_APP_B`** |
| App C: Wilayah (Pusat) | `8082` | `db_wilayah` | `URL_APP_C` |

### Alur Data App B
1. **C → B (`POST /api/lokasi`)**: App C mengirim daftar kota beserta `kota_id`, `nama`, `latitude`, `longitude`.
2. **B → Open-Meteo (`GET https://api.open-meteo.com/v1/forecast`)**: App B mengambil cuaca saat ini (`temperature_2m`, `precipitation`) secara batch maksimal **50 lokasi per request** (`array_chunk($daftar, 50)`), lalu menyimpan ke tabel `lokasi` dan `cuaca`.
3. **B → C (`POST {URL_APP_C}/api/cuaca-masuk`)**: Setelah menyimpan, App B langsung mengirim hasil cuaca ke App C dengan header `X-API-KEY`.
4. **Read (`GET /api/cuaca`)**: Mengembalikan data cuaca terbaru untuk setiap lokasi di `db_cuaca`.

---

## 3. Daftar Tugas Audit & Penyesuaian per File

### A. `.env` (Wajib Dirapikan)
Kondisi `.env` saat ini memiliki blok template terduplikasi, baris `database.default.password` yang korup/menyatu dengan komentar `session.driver`, konflik nilai `API_SECRET` serta `backup.pgpass`, dan belum memiliki `URL_APP_*`.

**Tindakan:**
- Bersihkan seluruh duplikasi dan baris korup pada `.env`.
- Pertahankan konfigurasi database PostgreSQL, `DOSEN_TOKEN`, dan seluruh key `backup.*` (cek path `.pgpass` yang aktif dan dipakai `BackupService.php`, misal `/home/azure/.pgpass` atau `/root/.pgpass`).
- Pastikan hanya ada **satu** definisi untuk setiap key berikut:

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8081/'

database.default.hostname = 127.0.0.1
database.default.database = db_cuaca
database.default.username = postgres
database.default.password = postgres
database.default.DBDriver = Postgre
database.default.port = 5432
database.default.charset = utf8

# Integrasi 3 App (samakan API_SECRET dengan App A & App C)
API_SECRET = kunci-rahasia-kelompok
URL_APP_A = http://localhost:8080
URL_APP_B = http://localhost:8081
URL_APP_C = http://localhost:8082

# Auth & Backup (pertahankan nilai yang sedang aktif di server)
DOSEN_TOKEN = token-dosen
backup.host = localhost
backup.user = r_backup
backup.db = db_cuaca
backup.pgpass = /home/azure/.pgpass
```

*(Catatan: jika `API_SECRET` saat ini memakai nilai tertentu seperti `test123`, biarkan sesuai kesepakatan tim atau catat ke user agar disamakan di App A dan App C.)*

---

### B. `app/Filters/ApiKeyFilter.php` & `app/Config/Filters.php`
**Tindakan:**
1. Periksa `app/Config/Filters.php`: pastikan alias `'apikey' => \App\Filters\ApiKeyFilter::class` sudah terdaftar dan CSRF tidak memblokir route `api/*`.
2. Periksa `app/Filters/ApiKeyFilter.php`:
   - Pastikan request ke `/api/lokasi` dan `/api/cuaca` memeriksa header `X-API-KEY` terhadap `env('API_SECRET')`.
   - Jika header tidak ada atau tidak cocok (dan tidak lolos aturan khusus `DOSEN_TOKEN` yang mungkin sudah ada di file ini), kembalikan HTTP **401** JSON:
     ```json
     {
       "status": "error",
       "message": "API key tidak valid"
     }
     ```
   - **Jangan hapus** logika otorisasi `DOSEN_TOKEN` jika file tersebut menggunakannya untuk endpoint `/api/backups*`. Pastikan `X-API-KEY` biasa dari App C tetap diizinkan mengakses `POST /api/lokasi` dan `GET /api/cuaca`.

---

### C. `app/Libraries/ApiClient.php`
**Tindakan:** Audit dan pastikan helper memiliki 3 method statis berikut dengan perilaku tahan error:

1. `ApiClient::post(string $url, array $data): array`
   - Mengirim `POST` dengan payload `'json' => $data`, `timeout => 20`, `http_errors => false`.
   - Wajib menyertakan header:
     ```php
     'X-API-KEY' => env('API_SECRET'),
     'Accept'    => 'application/json',
     ```
   - Mengembalikan `['code' => $statusCode, 'body' => json_decode($body, true)]`.
   - Jika gagal koneksi/timeout (misal App C mati), tangkap `\Throwable` dan kembalikan `code => 503` beserta body error JSON agar App B **tidak crash (HTTP 500)**.
2. `ApiClient::get(string $url, array $query = []): array`
   - Sama seperti `post`, menggunakan method `get` dan opsi `'query' => $query`.
3. `ApiClient::publik(string $url, array $query = []): ?array`
   - Untuk API publik (Open-Meteo) **tanpa** header `X-API-KEY`.
   - Mengembalikan `json_decode($res->getBody(), true)` jika status `200`, selain itu atau jika exception mengembalikan `null`.

---

### D. Skema Database & Model
Periksa file:
- `app/Database/Migrations/2026-10-15-131130_Createtablecuaca.php`
- `app/Models/LokasiModel.php`
- `app/Models/CuacaModel.php`

**Kontrak Tabel Wajib:**
1. Tabel `lokasi`:
   - `id`: `INT`, `unsigned => true`, `auto_increment => true`, Primary Key
   - `kota_id`: `INT`, `unsigned => true`, **Unique Key** (menyimpan ID asli dari tabel `kota` di App C)
   - `nama`: `VARCHAR(100)`
   - `latitude`: `FLOAT`
   - `longitude`: `FLOAT`
2. Tabel `cuaca`:
   - `id`: `INT`, `unsigned => true`, `auto_increment => true`, Primary Key
   - `lokasi_id`: `INT`, `unsigned => true` (referensi ke `lokasi.id`)
   - `suhu`: `FLOAT`, `null => true`
   - `hujan`: `FLOAT`, `null => true`
   - `waktu`: `VARCHAR(50)`, `null => true`
   - `created_at`: `DATETIME`, `null => true`

**Kontrak Model:**
- `LokasiModel`: `$table = 'lokasi'`, `$allowedFields = ['kota_id', 'nama', 'latitude', 'longitude']` (tanpa timestamps kecuali memang ada kolom timestamp di migration saat ini).
- `CuacaModel`: `$table = 'cuaca'`, `$allowedFields = ['lokasi_id', 'suhu', 'hujan', 'waktu']`, `$useTimestamps = true`, `$updatedField = ''`.

*(Catatan: Jika migration yang ada saat ini memakai nama kolom berbeda atau memiliki kolom tambahan untuk `CuacaLokasiSeeder.php` / `Lokasi.php`, cek ketergantungannya terlebih dahulu dan pastikan tabel memenuhi seluruh kolom di atas tanpa mematahkan query atau seeder.)*

---

### E. `app/Controllers/Api/Cuaca.php`
Audit method `terimaLokasi()` dan `index()` agar 100% sesuai kontrak payload dengan App C.

#### 1. `POST /api/lokasi` → `Cuaca::terimaLokasi()`
**Request JSON dari App C:**
```json
{
  "lokasi": [
    {
      "kota_id": 1,
      "nama": "KOTA MEDAN",
      "latitude": 3.5952,
      "longitude": 98.6722
    }
  ]
}
```

**Logika Wajib:**
1. Ambil `$daftar = $input['lokasi'] ?? []`. Jika kosong, kembalikan `failValidationErrors('Daftar lokasi kosong')` (HTTP 400).
2. Bagi `$daftar` per 50 item (`array_chunk($daftar, 50)`), lalu panggil Open-Meteo:
   - URL: `https://api.open-meteo.com/v1/forecast`
   - Query:
     - `latitude`: `implode(',', array_column($kelompok, 'latitude'))`
     - `longitude`: `implode(',', array_column($kelompok, 'longitude'))`
     - `current`: `'temperature_2m,precipitation'`
     - `timezone`: `'Asia/Jakarta'`
   - Jika `!$json`, kembalikan `failServerError('Open-Meteo tidak bisa diakses')`.
   - **Kasus 1 lokasi (kritis):** Jika hanya 1 koordinat, Open-Meteo mengembalikan objek tunggal bukan list. Normalisasikan dengan:
     ```php
     if (isset($json['current'])) {
         $json = [$json];
     }
     ```
3. Untuk setiap item `$kelompok as $i => $l`:
   - Cek `$lok = $lokModel->where('kota_id', $l['kota_id'])->first()`. Jika belum ada, insert ke tabel `lokasi` dan ambil `$lokId`. (Opsional: jika sudah ada dan koordinat berubah, boleh update, namun jangan sampai memicu duplicate unique key pada `kota_id`.)
   - Ambil `$cur = $json[$i]['current'] ?? []`.
   - Insert ke `cuaca`:
     ```php
     $row = [
         'lokasi_id' => $lokId,
         'suhu'      => $cur['temperature_2m'] ?? null,
         'hujan'     => $cur['precipitation'] ?? null,
         'waktu'     => $cur['time'] ?? null,
     ];
     $cuacaModel->insert($row);
     ```
   - Tambahkan ke array `$terkirim` **wajib menyertakan `kota_id` asli dari App C** (jangan tertukar dengan `lokasi_id` lokal):
     ```php
     $terkirim[] = ['kota_id' => $l['kota_id']] + $row;
     ```
4. **Kirim balik ke App C (`B → C`):**
   ```php
   $balik = ApiClient::post(env('URL_APP_C') . '/api/cuaca-masuk', [
       'cuaca' => $terkirim,
   ]);
   ```
   **Payload yang diterima App C (`POST /api/cuaca-masuk`):**
   ```json
   {
     "cuaca": [
       {
         "kota_id": 1,
         "lokasi_id": 1,
         "suhu": 30.2,
         "hujan": 0.0,
         "waktu": "2026-11-19T09:00"
       }
     ]
   }
   ```
5. Kembalikan HTTP `201 Created`:
   ```php
   return $this->respondCreated([
       'disimpan'     => count($terkirim),
       'respon_app_c' => $balik['body'],
   ]);
   ```

#### 2. `GET /api/cuaca` → `Cuaca::index()`
Harus mengembalikan JSON array cuaca terbaru untuk tiap lokasi di `db_cuaca` dengan field `kota_id`, `nama`, `latitude`, `longitude`, `suhu`, `hujan`, `waktu`:
```sql
SELECT l.kota_id, l.nama, l.latitude, l.longitude, c.suhu, c.hujan, c.waktu
FROM lokasi l
JOIN cuaca c ON c.id = (SELECT MAX(id) FROM cuaca WHERE lokasi_id = l.id)
```

---

### F. `app/Config/Routes.php`
Pastikan route berikut tetap aktif di dalam group `api` dengan namespace `App\Controllers\Api` dan filter `apikey`:
- `POST api/lokasi` → `Cuaca::terimaLokasi`
- `GET api/cuaca` → `Cuaca::index`
- Route backup yang sudah ada (`GET api/backups`, `POST api/backups`, `GET api/backups/(:segment)/verify`) **tetap dipertahankan**.

---

## 4. Checklist Verifikasi (Jalankan Setelah Penyesuaian)

Setelah melakukan penyesuaian, jalankan verifikasi berikut dan laporkan hasilnya:

1. **Cek daftar route:**
   ```bash
   php spark routes
   ```
   Pastikan `POST api/lokasi`, `GET api/cuaca`, dan seluruh route `api/backups*` terdaftar dengan filter `apikey`.
2. **Cek status migration & koneksi PostgreSQL:**
   ```bash
   php spark migrate:status
   ```
   Pastikan tabel `lokasi` dan `cuaca` sesuai skema di atas.
3. **Jalankan server di port 8081:**
   ```bash
   php spark serve --port 8081
   ```
   *(Gunakan `--host 0.0.0.0 --port 8081` jika akan diakses dari perangkat lain di jaringan lokal.)*
4. **Uji keamanan (harus `401`):**
   ```bash
   curl -i http://localhost:8081/api/cuaca
   ```
5. **Uji endpoint `POST /api/lokasi` (1 lokasi & batch 2 lokasi):**
   ```bash
   curl -i -X POST http://localhost:8081/api/lokasi \
     -H "Content-Type: application/json" \
     -H "X-API-KEY: <ISI_API_SECRET>" \
     -d '{"lokasi":[{"kota_id":1,"nama":"KOTA MEDAN","latitude":3.5952,"longitude":98.6722}]}'
   ```
   - Harus mengembalikan HTTP `201`, `disimpan: 1`.
   - Jika App C belum menyala, `respon_app_c` harus berisi pesan error koneksi yang rapi (tidak menyebabkan HTTP `500`).
6. **Uji endpoint `GET /api/cuaca`:**
   ```bash
   curl -i http://localhost:8081/api/cuaca -H "X-API-KEY: <ISI_API_SECRET>"
   ```
   - Harus mengembalikan HTTP `200` dengan array JSON berisi `kota_id`, `nama`, `latitude`, `longitude`, `suhu`, `hujan`, dan `waktu`.
7. **Uji regresi fitur backup:**
   - Pastikan `GET /api/backups` tetap berfungsi normal sesuai konfigurasi autentikasi sebelumnya.