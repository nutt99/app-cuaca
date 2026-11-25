# Panduan Implementasi UI Dashboard App B (Cuaca) — 100% API-Driven

Dokumen ini adalah spesifikasi teknis untuk **coding agent** agar langsung membangun antarmuka web (dashboard) pada proyek CodeIgniter 4 `app-cuaca` (App B) yang **sepenuhnya berinteraksi lewat REST API** (tanpa query database langsung di controller tampilan atau view).

## 1. Aturan Wajib (Guardrails)

1. **Nol Query Database di Layer UI.** `app/Controllers/Home.php` dan `app/Views/dashboard_cuaca.php` **dilarang** memanggil `\Config\Database::connect()`, `CuacaModel`, atau `LokasiModel`. Seluruh data cuaca wajib diambil dari endpoint `GET /api/cuaca`.
2. **Jangan Hardcode Secret di Frontend.** Nilai `API_SECRET` maupun `DOSEN_TOKEN` **tidak boleh** ditulis langsung di HTML/JavaScript. UI menyediakan input `X-API-KEY` yang disimpan di `localStorage` browser dan dikirim pada header setiap request `fetch()`.
3. **Gunakan Proxy Server untuk Komunikasi ke App C.** Browser tidak menembak `URL_APP_C` secara langsung (menghindari masalah CORS dan ekspos alamat internal). Browser memanggil route `/proxy/*` di App B, lalu App B meneruskannya ke App C memakai `App\Libraries\ApiClient`.
4. **Jangan Rusak Fitur Existing.** Pertahankan seluruh endpoint `/api/lokasi`, `/api/cuaca`, `/api/backups`, `/api/backups/(:segment)/verify`, serta logika autentikasi `DOSEN_TOKEN` yang sudah ada.
5. **Audit `ApiKeyFilter.php` Terlebih Dahulu.** Sebelum selesai, pastikan filter `apikey` menerima header `X-API-KEY` (dengan nilai `API_SECRET`) untuk route `/proxy/sinkron-c` dan `/proxy/ringkasan-c`, tanpa mengganggu proteksi `/api/backups*`.

## 2. Arsitektur Interaksi UI ↔ API

| Fitur UI | Request dari Browser | Tujuan Akhir |
| :--- | :--- | :--- |
| Memuat halaman UI | `GET /` | `Home::index` (hanya render HTML/JS) |
| Menampilkan statistik & tabel cuaca | `GET /api/cuaca` (`X-API-KEY`) | `Api\Cuaca::index` |
| Form uji kirim lokasi | `POST /api/lokasi` (`X-API-KEY`) | `Api\Cuaca::terimaLokasi` → Open-Meteo → App C |
| Tombol sinkronisasi `C → B → C` | `POST /proxy/sinkron-c` (`X-API-KEY`) | `Home::sinkronAppC` → `POST {URL_APP_C}/api/wilayah/kirim-ke-cuaca` |
| Tabel ringkasan gabungan (Gempa + Kota + Cuaca) | `GET /proxy/ringkasan-c` (`X-API-KEY`) | `Home::ringkasanAppC` → `GET {URL_APP_C}/api/wilayah/ringkasan` |

## 3. Perubahan File yang Harus Dilakukan

### A. Perbarui `app/Config/Routes.php`

Tambahkan route `/` dan grup `/proxy` dengan filter `apikey`, sambil mempertahankan seluruh route di dalam grup `/api`:

```php
<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Halaman UI (hanya render view HTML + JS, tanpa akses DB)
$routes->get('/', 'Home::index');

// Proxy API ke App C (tetap diproteksi filter apikey)
$routes->group('proxy', ['filter' => 'apikey'], function ($routes) {
    $routes->post('sinkron-c', 'Home::sinkronAppC');
    $routes->get('ringkasan-c', 'Home::ringkasanAppC');
});

// Route API utama App B & Backup (tetap dipertahankan)
$routes->group('api', ['namespace' => 'App\Controllers\Api', 'filter' => 'apikey'], function ($routes) {
    $routes->post('lokasi', 'Cuaca::terimaLokasi');
    $routes->get('cuaca', 'Cuaca::index');

    $routes->get('backups', 'Backup::index');
    $routes->post('backups', 'Backup::create');
    $routes->get('backups/(:segment)/verify', 'Backup::verify/$1');
});
```

### B. Perbarui `app/Controllers/Home.php`

Ganti isi `app/Controllers/Home.php` agar tidak mengakses database dan hanya bertugas merender view serta menjadi proxy `ApiClient` ke App C:

```php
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
```

### C. Buat File View `app/Views/dashboard_cuaca.php`

Buat file baru `app/Views/dashboard_cuaca.php` dengan kode lengkap berikut (menggunakan Tailwind CSS via CDN dan Vanilla JS `fetch`):

```php
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>App B — Dashboard Cuaca (API Client)</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
    <div class="max-w-6xl mx-auto px-4 py-8 space-y-6">

        <!-- Header + Kontrol API Key -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-sky-500/20 text-sky-300 border border-sky-500/30">
                        App B · API Cuaca
                    </span>
                    <span id="badge-api-b" class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-slate-800 text-slate-400">
                        App B: Menunggu API Key
                    </span>
                    <span id="badge-app-c" class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-slate-800 text-slate-400">
                        App C: Menunggu API Key
                    </span>
                </div>
                <h1 class="text-2xl font-bold mt-2">Monitoring Cuaca Wilayah</h1>
                <p class="text-sm text-slate-400">Seluruh data dimuat melalui REST API (<code class="text-sky-300">/api/cuaca</code> &amp; App C)</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input id="input-apikey" type="password" placeholder="Masukkan X-API-KEY..."
                    class="w-48 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm focus:outline-none focus:border-sky-500">
                <button onclick="simpanApiKey()"
                    class="px-3.5 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-semibold text-sm transition">
                    Hubungkan
                </button>
                <button id="btn-sinkron" onclick="sinkronDariC()"
                    class="px-3.5 py-2 rounded-lg bg-sky-500 hover:bg-sky-400 text-slate-950 font-semibold text-sm transition disabled:opacity-50">
                    Sinkron (C → B → C)
                </button>
            </div>
        </div>

        <!-- Notifikasi API -->
        <div id="alert-box" class="hidden rounded-lg p-3 text-sm border"></div>

        <!-- Kartu Statistik (dihitung dari JSON GET /api/cuaca) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4">
                <p class="text-xs text-slate-400 uppercase tracking-wider">Total Lokasi</p>
                <p id="stat-total" class="text-2xl font-bold mt-1">-</p>
            </div>
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4">
                <p class="text-xs text-slate-400 uppercase tracking-wider">Suhu Rata-rata</p>
                <p id="stat-suhu" class="text-2xl font-bold mt-1 text-amber-400">-</p>
            </div>
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4">
                <p class="text-xs text-slate-400 uppercase tracking-wider">Sedang Hujan</p>
                <p id="stat-hujan" class="text-2xl font-bold mt-1 text-sky-400">-</p>
            </div>
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4">
                <p class="text-xs text-slate-400 uppercase tracking-wider">Update Terakhir</p>
                <p id="stat-waktu" class="text-sm font-semibold mt-2 text-slate-200 truncate">-</p>
            </div>
        </div>

        <!-- Tabel Cuaca dari GET /api/cuaca -->
        <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden">
            <div class="p-4 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-base">Data Cuaca Terbaru</h2>
                    <p class="text-xs text-slate-400">Endpoint: <code>GET /api/cuaca</code></p>
                </div>
                <div class="flex items-center gap-2">
                    <input id="search-kota" type="text" placeholder="Cari nama kota..."
                        oninput="renderTabelCuaca()"
                        class="w-full sm:w-56 px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-sm focus:outline-none focus:border-sky-500">
                    <button onclick="muatCuaca()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs">
                        Refresh
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-800/60 text-slate-300 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3">Kota ID</th>
                            <th class="px-4 py-3">Nama Wilayah</th>
                            <th class="px-4 py-3">Koordinat</th>
                            <th class="px-4 py-3">Suhu</th>
                            <th class="px-4 py-3">Curah Hujan</th>
                            <th class="px-4 py-3">Kondisi</th>
                            <th class="px-4 py-3">Waktu</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-cuaca" class="divide-y divide-slate-800">
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                                Masukkan <strong>X-API-KEY</strong> lalu klik <strong>Hubungkan</strong> untuk memuat data API.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Form Uji Cepat POST /api/lokasi -->
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-3">
            <div>
                <h2 class="font-semibold text-base">Uji Kirim Lokasi ke API</h2>
                <p class="text-xs text-slate-400">Menembak <code>POST /api/lokasi</code> (ambil Open-Meteo → simpan → teruskan ke App C)</p>
            </div>
            <form onsubmit="kirimLokasiUji(event)" class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                <input id="f-kota-id" type="number" placeholder="Kota ID (cth: 1)" required
                    class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm">
                <input id="f-nama" type="text" placeholder="Nama Kota (cth: KOTA MEDAN)" required
                    class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm">
                <input id="f-lat" type="number" step="any" placeholder="Latitude (cth: 3.5952)" required
                    class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm">
                <input id="f-lon" type="number" step="any" placeholder="Longitude (cth: 98.6722)" required
                    class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm">
                <button id="btn-kirim-lokasi" type="submit"
                    class="px-4 py-2 rounded-lg bg-indigo-500 hover:bg-indigo-400 text-white font-semibold text-sm transition disabled:opacity-50">
                    Kirim POST
                </button>
            </form>
        </div>

        <!-- Panel Ringkasan Integrasi dari App C -->
        <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden">
            <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                <div>
                    <h2 class="font-semibold text-base">Ringkasan Integrasi (App C)</h2>
                    <p class="text-xs text-slate-400">Endpoint: <code>GET /api/wilayah/ringkasan</code> (Gempa + Kota Terdekat + Cuaca)</p>
                </div>
                <button onclick="muatRingkasanC()" class="text-xs px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700">
                    Refresh App C
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-800/60 text-slate-300 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3">Waktu Gempa</th>
                            <th class="px-4 py-3">Wilayah BMKG</th>
                            <th class="px-4 py-3">Mag</th>
                            <th class="px-4 py-3">Kota Terdekat</th>
                            <th class="px-4 py-3">Jarak</th>
                            <th class="px-4 py-3">Cuaca Kota</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-ringkasan" class="divide-y divide-slate-800">
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-slate-400">Menunggu koneksi API...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const STORAGE_KEY = 'app_cuaca_api_key';
        let dataCuaca = [];

        function getApiKey() {
            return document.getElementById('input-apikey').value.trim();
        }

        function apiHeaders() {
            return {
                'X-API-KEY': getApiKey(),
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            };
        }

        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        }

        function tampilkanAlert(pesan, sukses = true) {
            const box = document.getElementById('alert-box');
            box.textContent = pesan;
            box.className = sukses
                ? 'rounded-lg p-3 text-sm border bg-emerald-500/10 border-emerald-500/30 text-emerald-300'
                : 'rounded-lg p-3 text-sm border bg-rose-500/10 border-rose-500/30 text-rose-300';
        }

        function setBadge(id, teks, status) {
            const el = document.getElementById(id);
            const warna = {
                ok:   'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30',
                err:  'bg-rose-500/20 text-rose-300 border border-rose-500/30',
                wait: 'bg-slate-800 text-slate-400',
            };
            el.textContent = teks;
            el.className = 'px-2.5 py-0.5 text-xs font-medium rounded-full ' + (warna[status] || warna.wait);
        }

        function simpanApiKey() {
            localStorage.setItem(STORAGE_KEY, getApiKey());
            muatSemua();
        }

        async function muatCuaca() {
            const tbody = document.getElementById('tbody-cuaca');
            setBadge('badge-api-b', 'App B: Memuat...', 'wait');

            try {
                const res = await fetch('/api/cuaca', { headers: apiHeaders() });
                const body = await res.json();

                if (!res.ok) {
                    setBadge('badge-api-b', `App B: HTTP ${res.status}`, 'err');
                    tampilkanAlert(`GET /api/cuaca ditolak (${res.status}): ${body.message || 'Unauthorized'}`, false);
                    tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-6 text-center text-rose-400">${esc(body.message || 'Gagal memuat API cuaca')}</td></tr>`;
                    resetStatistik();
                    return;
                }

                dataCuaca = Array.isArray(body) ? body : [];
                setBadge('badge-api-b', `App B: Terhubung (${dataCuaca.length} lokasi)`, 'ok');
                updateStatistik(dataCuaca);
                renderTabelCuaca();
            } catch (err) {
                setBadge('badge-api-b', 'App B: Gagal Terhubung', 'err');
                tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-6 text-center text-rose-400">Kesalahan jaringan saat memanggil /api/cuaca.</td></tr>';
            }
        }

        function resetStatistik() {
            document.getElementById('stat-total').textContent = '-';
            document.getElementById('stat-suhu').textContent = '-';
            document.getElementById('stat-hujan').textContent = '-';
            document.getElementById('stat-waktu').textContent = '-';
        }

        function updateStatistik(rows) {
            const suhuValid = rows.map(r => r.suhu).filter(v => v !== null && v !== undefined).map(Number);
            const rataSuhu = suhuValid.length ? (suhuValid.reduce((a, b) => a + b, 0) / suhuValid.length).toFixed(1) + ' °C' : '-';
            const hujanCount = rows.filter(r => Number(r.hujan || 0) > 0).length;
            const waktuList = rows.map(r => r.waktu).filter(Boolean).sort();

            document.getElementById('stat-total').textContent = rows.length;
            document.getElementById('stat-suhu').textContent = rataSuhu;
            document.getElementById('stat-hujan').textContent = `${hujanCount} kota`;
            document.getElementById('stat-waktu').textContent = waktuList.length ? waktuList[waktuList.length - 1] : '-';
        }

        function renderTabelCuaca() {
            const tbody = document.getElementById('tbody-cuaca');
            const q = document.getElementById('search-kota').value.trim().toLowerCase();
            const filtered = dataCuaca.filter(r => String(r.nama || '').toLowerCase().includes(q));

            if (filtered.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Tidak ada data cuaca yang cocok.</td></tr>';
                return;
            }

            tbody.innerHTML = filtered.map(r => {
                const hujan = r.hujan !== null && r.hujan !== undefined ? Number(r.hujan) : null;
                const badgeKondisi = hujan === null
                    ? '<span class="px-2 py-0.5 text-xs rounded-full bg-slate-800 text-slate-400">N/A</span>'
                    : (hujan > 0
                        ? '<span class="px-2 py-0.5 text-xs rounded-full bg-sky-500/20 text-sky-300">Hujan</span>'
                        : '<span class="px-2 py-0.5 text-xs rounded-full bg-emerald-500/20 text-emerald-300">Cerah / Berawan</span>');

                return `
                    <tr class="hover:bg-slate-800/40">
                        <td class="px-4 py-3 text-slate-400">#${esc(r.kota_id)}</td>
                        <td class="px-4 py-3 font-medium">${esc(r.nama)}</td>
                        <td class="px-4 py-3 text-xs text-slate-400">
                            <a href="https://maps.google.com/?q=${esc(r.latitude)},${esc(r.longitude)}" target="_blank" class="hover:text-sky-400 underline">
                                ${Number(r.latitude).toFixed(4)}, ${Number(r.longitude).toFixed(4)}
                            </a>
                        </td>
                        <td class="px-4 py-3 font-semibold text-amber-300">${r.suhu != null ? esc(r.suhu) + ' °C' : '-'}</td>
                        <td class="px-4 py-3">${hujan != null ? esc(hujan) + ' mm' : '-'}</td>
                        <td class="px-4 py-3">${badgeKondisi}</td>
                        <td class="px-4 py-3 text-xs text-slate-400">${esc(r.waktu || '-')}</td>
                    </tr>
                `;
            }).join('');
        }

        async function kirimLokasiUji(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-kirim-lokasi');
            btn.disabled = true;
            btn.textContent = 'Mengirim...';

            const payload = {
                lokasi: [{
                    kota_id: Number(document.getElementById('f-kota-id').value),
                    nama: document.getElementById('f-nama').value.trim(),
                    latitude: Number(document.getElementById('f-lat').value),
                    longitude: Number(document.getElementById('f-lon').value),
                }]
            };

            try {
                const res = await fetch('/api/lokasi', {
                    method: 'POST',
                    headers: apiHeaders(),
                    body: JSON.stringify(payload),
                });
                const body = await res.json();
                if (res.ok) {
                    tampilkanAlert(`POST /api/lokasi sukses! Disimpan: ${body.disimpan ?? 1} lokasi.`, true);
                    muatCuaca();
                    muatRingkasanC();
                } else {
                    tampilkanAlert(`POST /api/lokasi gagal (${res.status}): ${body.message || JSON.stringify(body)}`, false);
                }
            } catch (err) {
                tampilkanAlert('Gagal mengirim request ke /api/lokasi.', false);
            } finally {
                btn.disabled = false;
                btn.textContent = 'Kirim POST';
            }
        }

        async function sinkronDariC() {
            const btn = document.getElementById('btn-sinkron');
            btn.disabled = true;
            btn.textContent = 'Menyinkronkan...';

            try {
                const res = await fetch('/proxy/sinkron-c', {
                    method: 'POST',
                    headers: apiHeaders(),
                });
                const body = await res.json();
                if (res.ok) {
                    tampilkanAlert(`Sinkronisasi C → B → C sukses! Kota dikirim: ${body.dikirim ?? '-'}`, true);
                    muatCuaca();
                    muatRingkasanC();
                } else {
                    tampilkanAlert(`Sinkronisasi gagal (${res.status}): ${body.message || 'Cek koneksi App C'}`, false);
                }
            } catch (err) {
                tampilkanAlert('Gagal menghubungi proxy sinkronisasi App C.', false);
            } finally {
                btn.disabled = false;
                btn.textContent = 'Sinkron (C → B → C)';
            }
        }

        async function muatRingkasanC() {
            const tbody = document.getElementById('tbody-ringkasan');
            setBadge('badge-app-c', 'App C: Memuat...', 'wait');

            try {
                const res = await fetch('/proxy/ringkasan-c', { headers: apiHeaders() });
                const rows = await res.json();

                if (!res.ok) {
                    setBadge('badge-app-c', `App C: HTTP ${res.status}`, 'err');
                    tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">${esc(rows.message || 'Tidak bisa mengambil ringkasan App C.')}</td></tr>`;
                    return;
                }

                setBadge('badge-app-c', 'App C: Terhubung', 'ok');
                if (!Array.isArray(rows) || rows.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">Belum ada data gempa di App C.</td></tr>';
                    return;
                }

                tbody.innerHTML = rows.map(r => `
                    <tr class="hover:bg-slate-800/40">
                        <td class="px-4 py-3 text-xs text-slate-400">${esc(r.waktu || '-')}</td>
                        <td class="px-4 py-3">${esc(r.wilayah || '-')}</td>
                        <td class="px-4 py-3 font-semibold text-rose-400">M ${esc(r.magnitudo ?? '-')}</td>
                        <td class="px-4 py-3">${r.kota ? `${esc(r.kota)} (${esc(r.provinsi || '')})` : '-'}</td>
                        <td class="px-4 py-3">${r.jarak_km != null ? esc(r.jarak_km) + ' km' : '-'}</td>
                        <td class="px-4 py-3">${r.suhu != null ? `${esc(r.suhu)}°C · ${esc(r.hujan ?? 0)} mm` : '-'}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-xs rounded-full ${r.status === 'dalam_cakupan' ? 'bg-amber-500/20 text-amber-300' : 'bg-slate-800 text-slate-400'}">
                                ${esc(r.status || '-')}
                            </span>
                        </td>
                    </tr>
                `).join('');
            } catch (err) {
                setBadge('badge-app-c', 'App C: Offline', 'err');
                tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">Gagal menghubungi App C.</td></tr>';
            }
        }

        function muatSemua() {
            muatCuaca();
            muatRingkasanC();
        }

        const savedKey = localStorage.getItem(STORAGE_KEY);
        if (savedKey) {
            document.getElementById('input-apikey').value = savedKey;
            muatSemua();
        }
    </script>
</body>
</html>
```

### D. Audit Pendukung (Wajib Dicek Agent)

1. **`app/Filters/ApiKeyFilter.php`**:
   * Cek apakah filter ini melakukan pencocokan path tertentu (misalnya `str_starts_with($path, 'api/backups')`).
   * Pastikan request ke `proxy/sinkron-c` dan `proxy/ringkasan-c` dengan header `X-API-KEY: <API_SECRET>` diizinkan lolos, sementara request tanpa header atau dengan key salah tetap mengembalikan HTTP `401` JSON.
2. **`app/Controllers/Api/Cuaca.php`**:
   * Pastikan `terimaLokasi()` memiliki `set_time_limit(0);` di awal method agar tidak timeout saat menerima banyak kota dari App C.
3. **`.env`**:
   * Pastikan `URL_APP_C` sudah terisi alamat App C yang benar (tanpa duplikasi key) dan `API_SECRET` sama dengan App A serta App C.

## 4. Catatan Concurrency (Penting untuk Server Lokal)

Tombol **Sinkron (C → B → C)** memicu alur melingkar:
`App B (/proxy/sinkron-c)` → `App C (/api/wilayah/kirim-ke-cuaca)` → balik ke `App B (/api/lokasi)`.

* Jika dijalankan di **Nginx + PHP-FPM** atau **Apache**: langsung berjalan normal.
* Jika dijalankan lokal di Linux/macOS memakai `php spark serve`: **wajib** aktifkan multi-worker agar tidak *deadlock*:
  ```bash
  PHP_CLI_SERVER_WORKERS=4 php spark serve --port 8081
  ```

## 5. Checklist Verifikasi (Jalankan Setelah Selesai)

1. Cek daftar route:
   ```bash
   php spark routes
   ```
   Pastikan `GET /`, `POST proxy/sinkron-c`, `GET proxy/ringkasan-c`, `POST api/lokasi`, `GET api/cuaca`, dan seluruh route `api/backups*` terdaftar dengan benar.
2. Pastikan tidak ada pemanggilan database di `app/Controllers/Home.php` maupun `app/Views/dashboard_cuaca.php`.
3. Uji lewat `curl`:
   * `GET /` → mengembalikan HTTP `200` HTML.
   * `GET /proxy/ringkasan-c` tanpa `X-API-KEY` → mengembalikan HTTP `401`.
   * `GET /api/cuaca` dengan `X-API-KEY` valid → mengembalikan HTTP `200` JSON.
4. Uji lewat browser di `http://localhost:8081/` (atau URL deploy):
   * Masukkan API key salah → badge berubah merah (`HTTP 401`) dan muncul alert.
   * Masukkan `API_SECRET` valid → kartu statistik dan tabel cuaca terisi dari `GET /api/cuaca`.
   * Uji form `POST /api/lokasi` → muncul alert sukses dan tabel cuaca otomatis ter-refresh.
   * Uji tombol `Sinkron (C → B → C)` dan panel `Ringkasan Integrasi (App C)` (baik saat App C aktif maupun mati, pastikan UI tetap responsif dan tidak crash).