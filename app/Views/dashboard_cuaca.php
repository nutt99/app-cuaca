<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuaca Wilayah Sumatera — Live Telemetry</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #060b19;
            background-image:
                radial-gradient(circle at 15% 15%, rgba(56, 189, 248, 0.16), transparent 38%),
                radial-gradient(circle at 85% 10%, rgba(99, 102, 241, 0.15), transparent 35%),
                radial-gradient(circle at 50% 95%, rgba(14, 165, 233, 0.10), transparent 45%);
            background-attachment: fixed;
        }
        .glass {
            background: rgba(15, 23, 42, 0.58);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .glass-card {
            background: linear-gradient(145deg, rgba(30, 41, 59, 0.55), rgba(15, 23, 42, 0.72));
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .glass-card:hover {
            transform: translateY(-2px);
            border-color: rgba(56, 189, 248, 0.35);
            box-shadow: 0 12px 30px -10px rgba(2, 132, 199, 0.25);
        }
        .hero-sky {
            background: linear-gradient(135deg, rgba(14, 116, 144, 0.45) 0%, rgba(30, 58, 138, 0.42) 55%, rgba(15, 23, 42, 0.85) 100%);
        }
        .hero-rain {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.85) 0%, rgba(12, 74, 110, 0.55) 55%, rgba(15, 23, 42, 0.9) 100%);
        }
    </style>
</head>
<body class="text-slate-100 min-h-screen antialiased selection:bg-sky-500/30 selection:text-sky-200">

    <!-- Floating Toast Notification -->
    <div id="toast-container" class="fixed top-5 right-5 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none"></div>

    <!-- Top Floating Navbar -->
    <header class="sticky top-0 z-30 border-b border-white/10 bg-slate-950/70 backdrop-blur-xl">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-400 to-indigo-600 flex items-center justify-center shadow-lg shadow-sky-500/25">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                    </svg>
                </div>
                <div class="flex items-center gap-2">
                    <span class="font-bold tracking-tight text-base sm:text-lg">AtmosSumatera</span>
                    <span class="hidden sm:inline-flex px-2 py-0.5 text-[10px] font-mono uppercase tracking-wider rounded-md bg-sky-500/15 text-sky-300 border border-sky-400/20">
                        App B · Live API
                    </span>
                </div>
            </div>

            <!-- Status Pills + Actions -->
            <div class="flex items-center gap-2">
                <div class="hidden md:flex items-center gap-2 mr-1">
                    <span id="badge-api-b" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-full bg-white/5 text-slate-400 border border-white/10">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Cuaca API
                    </span>
                    <span id="badge-app-c" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-full bg-white/5 text-slate-400 border border-white/10">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Wilayah App C
                    </span>
                </div>

                <button onclick="bukaModalLokasi()"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-xs sm:text-sm font-medium text-slate-200 transition">
                    <svg class="w-4 h-4 text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span class="hidden sm:inline">Uji Lokasi</span>
                </button>

                <button id="btn-sinkron" onclick="sinkronDariC()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-400 hover:to-blue-500 text-white font-semibold text-xs sm:text-sm shadow-lg shadow-sky-500/20 transition disabled:opacity-50">
                    <svg id="icon-sinkron" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>Sinkron C ↔ B</span>
                </button>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-8">

        <!-- HERO WEATHER SPOTLIGHT + SUMMARY METRICS -->
        <section id="hero-card" class="hero-sky glass rounded-3xl p-6 sm:p-8 relative overflow-hidden shadow-2xl">
            <div class="absolute -right-16 -top-16 w-72 h-72 rounded-full bg-sky-400/10 blur-3xl pointer-events-none"></div>
            <div class="absolute -left-16 -bottom-16 w-72 h-72 rounded-full bg-indigo-500/10 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <!-- Left: Featured City Weather -->
                <div class="lg:col-span-7 flex flex-col sm:flex-row items-start sm:items-center gap-6">
                    <div id="hero-icon" class="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-white/10 border border-white/15 flex items-center justify-center shrink-0 shadow-inner">
                        <!-- Dynamic SVG Icon -->
                    </div>
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-mono uppercase tracking-widest text-sky-300/90">Sorotan Wilayah</span>
                            <span id="hero-kondisi-badge" class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-white/10 text-slate-200">Memuat...</span>
                        </div>
                        <h1 id="hero-nama" class="text-2xl sm:text-4xl font-extrabold tracking-tight text-white">Memuat Data...</h1>
                        <div class="flex items-baseline gap-4 pt-1">
                            <span id="hero-suhu" class="text-5xl sm:text-6xl font-extrabold tracking-tighter text-white">--°</span>
                            <div class="text-xs sm:text-sm text-slate-300 space-y-0.5">
                                <p>Curah Hujan: <strong id="hero-hujan" class="text-sky-300 font-mono">- mm</strong></p>
                                <p>Koordinat: <a id="hero-koord" href="#" target="_blank" class="font-mono text-slate-300 hover:text-sky-300 underline decoration-white/30">-</a></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Regional Telemetry Pills -->
                <div class="lg:col-span-5 grid grid-cols-2 gap-3">
                    <div class="rounded-2xl bg-slate-950/45 border border-white/10 p-4">
                        <p class="text-[11px] uppercase tracking-wider text-slate-400">Wilayah Terpantau</p>
                        <p id="stat-total" class="text-2xl font-bold text-white mt-1">-</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Sinkron via Open-Meteo</p>
                    </div>
                    <div class="rounded-2xl bg-slate-950/45 border border-white/10 p-4">
                        <p class="text-[11px] uppercase tracking-wider text-slate-400">Suhu Rata-rata</p>
                        <p id="stat-suhu" class="text-2xl font-bold text-amber-300 mt-1">-</p>
                        <p id="stat-minmax" class="text-[11px] text-slate-400 mt-0.5">Min - · Max -</p>
                    </div>
                    <div class="rounded-2xl bg-slate-950/45 border border-white/10 p-4">
                        <p class="text-[11px] uppercase tracking-wider text-slate-400">Sedang Hujan</p>
                        <p id="stat-hujan" class="text-2xl font-bold text-sky-400 mt-1">-</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Presipitasi &gt; 0 mm</p>
                    </div>
                    <div class="rounded-2xl bg-slate-950/45 border border-white/10 p-4">
                        <p class="text-[11px] uppercase tracking-wider text-slate-400">Update Terakhir</p>
                        <p id="stat-waktu" class="text-sm font-mono font-semibold text-emerald-300 mt-2 truncate">-</p>
                        <p class="text-[11px] text-slate-400 mt-1">Zona WIB (Asia/Jakarta)</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- SEARCH-FIRST WEATHER LOCATIONS SECTION -->
        <section class="space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-white">Cari Prakiraan Kota Lain</h2>
                    <p class="text-xs text-slate-400">Ketik nama kota/kabupaten untuk menampilkan kartu cuaca · Sumber <code class="text-sky-300">GET /api/cuaca</code></p>
                </div>

                <!-- Controls: Filter Pills, Search with Clear Button, View Switcher -->
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex p-1 rounded-xl bg-white/5 border border-white/10 text-xs">
                        <button onclick="setFilterKondisi('all')" id="filter-all" class="px-3 py-1.5 rounded-lg font-semibold bg-sky-500 text-slate-950 transition">Semua</button>
                        <button onclick="setFilterKondisi('hujan')" id="filter-hujan" class="px-3 py-1.5 rounded-lg font-medium text-slate-300 hover:text-white transition">Hujan</button>
                        <button onclick="setFilterKondisi('cerah')" id="filter-cerah" class="px-3 py-1.5 rounded-lg font-medium text-slate-300 hover:text-white transition">Cerah</button>
                    </div>

                    <div class="relative flex-1 sm:flex-initial">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
                        </svg>
                        <input id="search-kota" type="text" placeholder="Cari nama kota..."
                            oninput="onSearchInput()"
                            class="w-full sm:w-56 pl-9 pr-8 py-2 rounded-xl bg-white/5 border border-white/10 text-xs sm:text-sm text-white placeholder-slate-400 focus:outline-none focus:border-sky-400">
                        <button id="btn-clear-search" onclick="resetPencarian()" title="Hapus pencarian"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white text-sm leading-none">
                            ✕
                        </button>
                    </div>

                    <div id="view-switcher-wrap" class="hidden inline-flex p-1 rounded-xl bg-white/5 border border-white/10">
                        <button onclick="setViewMode('grid')" id="btn-view-grid" title="Tampilan Kartu" class="p-1.5 rounded-lg bg-white/15 text-sky-300">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                        </button>
                        <button onclick="setViewMode('table')" id="btn-view-table" title="Tampilan Tabel" class="p-1.5 rounded-lg text-slate-400 hover:text-white">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                    </div>

                    <button onclick="muatCuaca()" title="Refresh Cuaca" class="p-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-slate-300 transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Action Bar saat daftar terbuka -->
            <div id="list-status-bar" class="hidden flex items-center justify-between text-xs text-slate-400 px-1">
                <span id="list-count-info">Menampilkan 0 wilayah</span>
                <button onclick="resetPencarian()" class="text-sky-400 hover:text-sky-300 font-medium">
                    Sembunyikan daftar kota
                </button>
            </div>

            <!-- Grid Cards / Search Prompt Container -->
            <div id="grid-cuaca" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4"></div>

            <!-- Table Container (Hidden by default) -->
            <div id="table-cuaca-wrap" class="hidden glass rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-white/5 text-slate-300 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3">ID</th>
                                <th class="px-4 py-3">Wilayah</th>
                                <th class="px-4 py-3">Koordinat</th>
                                <th class="px-4 py-3">Suhu</th>
                                <th class="px-4 py-3">Hujan</th>
                                <th class="px-4 py-3">Kondisi</th>
                                <th class="px-4 py-3">Waktu</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-cuaca" class="divide-y divide-white/5"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- APP C INTEGRATION FEED (GEMPA + KOTA TERDEKAT + CUACA) -->
        <section class="space-y-4 pt-2">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg sm:text-xl font-bold text-white">Radar Integrasi Gempa & Cuaca</h2>
                        <span class="px-2 py-0.5 text-[11px] font-mono rounded-md bg-rose-500/15 text-rose-300 border border-rose-500/20">App C Feed</span>
                    </div>
                    <p class="text-xs text-slate-400">Korelasi data gempa BMKG dengan kota terdekat & cuaca terkini dari <code class="text-sky-300">wilayahsumatera.duckdns.org</code></p>
                </div>
                <button onclick="muatRingkasanC()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-xs text-slate-200 transition">
                    <svg class="w-3.5 h-3.5 text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Refresh App C
                </button>
            </div>

            <div id="grid-ringkasan" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="glass rounded-2xl p-6 text-center text-sm text-slate-400 col-span-full">
                    Memuat data integrasi dari App C...
                </div>
            </div>
        </section>
    </main>

    <!-- MODAL UJI KIRIM LOKASI (POST /api/lokasi) -->
    <div id="modal-lokasi" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
        <div class="glass bg-slate-900/95 rounded-3xl max-w-lg w-full p-6 space-y-5 shadow-2xl border border-white/15">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-bold text-white">Uji Kirim Lokasi ke API</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Menembak <code class="text-sky-300">POST /api/lokasi</code> → Open-Meteo → Simpan → Teruskan ke App C</p>
                </div>
                <button onclick="tutupModalLokasi()" class="p-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-slate-400 hover:text-white">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Preset Chips -->
            <div class="space-y-1.5">
                <p class="text-[11px] uppercase tracking-wider text-slate-400">Isi Cepat Kota Sumatera:</p>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" onclick="isiPresetLokasi(1, 'KOTA MEDAN', 3.5952, 98.6722)" class="px-2.5 py-1 text-xs rounded-lg bg-sky-500/15 hover:bg-sky-500/25 text-sky-300 border border-sky-500/20">Medan</button>
                    <button type="button" onclick="isiPresetLokasi(2, 'KOTA BANDA ACEH', 5.5483, 95.3238)" class="px-2.5 py-1 text-xs rounded-lg bg-sky-500/15 hover:bg-sky-500/25 text-sky-300 border border-sky-500/20">Banda Aceh</button>
                    <button type="button" onclick="isiPresetLokasi(3, 'KOTA PADANG', -0.9471, 100.4172)" class="px-2.5 py-1 text-xs rounded-lg bg-sky-500/15 hover:bg-sky-500/25 text-sky-300 border border-sky-500/20">Padang</button>
                    <button type="button" onclick="isiPresetLokasi(4, 'KOTA PEKANBARU', 0.5071, 101.4478)" class="px-2.5 py-1 text-xs rounded-lg bg-sky-500/15 hover:bg-sky-500/25 text-sky-300 border border-sky-500/20">Pekanbaru</button>
                    <button type="button" onclick="isiPresetLokasi(5, 'KOTA PALEMBANG', -2.9761, 104.7754)" class="px-2.5 py-1 text-xs rounded-lg bg-sky-500/15 hover:bg-sky-500/25 text-sky-300 border border-sky-500/20">Palembang</button>
                </div>
            </div>

            <form onsubmit="kirimLokasiUji(event)" class="space-y-3">
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Kota ID</label>
                        <input id="f-kota-id" type="number" placeholder="1" required
                            class="w-full px-3 py-2 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-white focus:outline-none focus:border-sky-400">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs text-slate-400 mb-1">Nama Wilayah</label>
                        <input id="f-nama" type="text" placeholder="KOTA MEDAN" required
                            class="w-full px-3 py-2 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-white focus:outline-none focus:border-sky-400">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Latitude</label>
                        <input id="f-lat" type="number" step="any" placeholder="3.5952" required
                            class="w-full px-3 py-2 rounded-xl bg-slate-950/80 border border-white/10 text-sm font-mono text-white focus:outline-none focus:border-sky-400">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Longitude</label>
                        <input id="f-lon" type="number" step="any" placeholder="98.6722" required
                            class="w-full px-3 py-2 rounded-xl bg-slate-950/80 border border-white/10 text-sm font-mono text-white focus:outline-none focus:border-sky-400">
                    </div>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="tutupModalLokasi()" class="px-4 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-sm text-slate-300">Batal</button>
                    <button id="btn-kirim-lokasi" type="submit"
                        class="px-5 py-2 rounded-xl bg-gradient-to-r from-sky-500 to-indigo-600 hover:from-sky-400 hover:to-indigo-500 text-white font-semibold text-sm shadow-lg shadow-sky-500/20 disabled:opacity-50">
                        Kirim ke API
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let dataCuaca = [];
        let selectedKotaId = null;
        let filterKondisi = 'all';
        let viewMode = 'grid';
        let tampilSemuaKota = false;

        function apiHeaders() {
            return {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            };
        }

        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        }

        function weatherIconSvg(hujan, sizeClass = 'w-12 h-12') {
            if (hujan === null || hujan === undefined) {
                return `<svg class="${sizeClass} text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                </svg>`;
            }
            const h = Number(hujan);
            if (h > 0) {
                return `<svg class="${sizeClass} text-sky-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 16.2A4.5 4.5 0 0017.5 8h-1.8A7 7 0 104 14.9" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 19v2m4-4v4m4-2v2" />
                </svg>`;
            }
            return `<svg class="${sizeClass} text-amber-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <circle cx="12" cy="12" r="4" fill="currentColor" fill-opacity="0.25" />
                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
            </svg>`;
        }

        function tempColorClass(suhu) {
            if (suhu === null || suhu === undefined) return 'text-slate-300';
            const t = Number(suhu);
            if (t >= 32) return 'text-orange-400';
            if (t >= 27) return 'text-amber-300';
            return 'text-sky-300';
        }

        function tampilkanToast(pesan, tipe = 'ok') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            const styles = {
                ok:   'bg-slate-900/95 border-emerald-500/40 text-emerald-200',
                warn: 'bg-slate-900/95 border-amber-500/40 text-amber-200',
                err:  'bg-slate-900/95 border-rose-500/40 text-rose-200',
            };
            toast.className = `pointer-events-auto rounded-2xl px-4 py-3 text-xs sm:text-sm border shadow-2xl backdrop-blur-xl transition-all duration-300 ${styles[tipe] || styles.ok}`;
            toast.textContent = pesan;
            container.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-6px)';
                setTimeout(() => toast.remove(), 300);
            }, 4500);
        }

        function setBadge(id, label, status) {
            const el = document.getElementById(id);
            if (!el) return;
            const dot = {
                ok:   'bg-emerald-400 shadow-[0_0_8px_#34d399]',
                err:  'bg-rose-400 shadow-[0_0_8px_#fb7185]',
                wait: 'bg-amber-400 animate-pulse',
            };
            el.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${dot[status] || dot.wait}"></span> ${esc(label)}`;
        }

        function bukaModalLokasi() {
            const m = document.getElementById('modal-lokasi');
            m.classList.remove('hidden');
            m.classList.add('flex');
        }

        function tutupModalLokasi() {
            const m = document.getElementById('modal-lokasi');
            m.classList.add('hidden');
            m.classList.remove('flex');
        }

        function isiPresetLokasi(id, nama, lat, lon) {
            document.getElementById('f-kota-id').value = id;
            document.getElementById('f-nama').value = nama;
            document.getElementById('f-lat').value = lat;
            document.getElementById('f-lon').value = lon;
        }

        function onSearchInput() {
            const q = document.getElementById('search-kota').value.trim();
            document.getElementById('btn-clear-search').classList.toggle('hidden', q === '');
            renderCuaca();
        }

        function cariCepat(namaKota) {
            const input = document.getElementById('search-kota');
            input.value = namaKota;
            onSearchInput();
        }

        function bukaSemuaKota() {
            tampilSemuaKota = true;
            renderCuaca();
        }

        function resetPencarian() {
            document.getElementById('search-kota').value = '';
            document.getElementById('btn-clear-search').classList.add('hidden');
            tampilSemuaKota = false;
            setFilterKondisi('all');
        }

        function setFilterKondisi(val) {
            filterKondisi = val;
            ['all', 'hujan', 'cerah'].forEach(k => {
                const btn = document.getElementById('filter-' + k);
                btn.className = k === val
                    ? 'px-3 py-1.5 rounded-lg font-semibold bg-sky-500 text-slate-950 transition'
                    : 'px-3 py-1.5 rounded-lg font-medium text-slate-300 hover:text-white transition';
            });
            renderCuaca();
        }

        function setViewMode(mode) {
            viewMode = mode;
            const grid = document.getElementById('grid-cuaca');
            const tbl = document.getElementById('table-cuaca-wrap');
            const bGrid = document.getElementById('btn-view-grid');
            const bTbl = document.getElementById('btn-view-table');

            if (mode === 'grid') {
                grid.classList.remove('hidden');
                tbl.classList.add('hidden');
                bGrid.className = 'p-1.5 rounded-lg bg-white/15 text-sky-300';
                bTbl.className = 'p-1.5 rounded-lg text-slate-400 hover:text-white';
            } else {
                grid.classList.add('hidden');
                tbl.classList.remove('hidden');
                bTbl.className = 'p-1.5 rounded-lg bg-white/15 text-sky-300';
                bGrid.className = 'p-1.5 rounded-lg text-slate-400 hover:text-white';
            }
        }

        function pilihKotaHero(kotaId) {
            selectedKotaId = Number(kotaId);
            updateHero();
            renderCuaca();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function updateHero() {
            const heroCard = document.getElementById('hero-card');
            if (!dataCuaca.length) {
                document.getElementById('hero-nama').textContent = 'Belum Ada Data Kota';
                document.getElementById('hero-suhu').textContent = '--°';
                document.getElementById('hero-hujan').textContent = '- mm';
                document.getElementById('hero-koord').textContent = '-';
                document.getElementById('hero-kondisi-badge').textContent = 'Kosong';
                document.getElementById('hero-icon').innerHTML = weatherIconSvg(null, 'w-14 h-14');
                return;
            }

            let kota = dataCuaca.find(r => Number(r.kota_id) === Number(selectedKotaId));
            if (!kota) {
                kota = dataCuaca.find(r => String(r.nama || '').toUpperCase().includes('MEDAN')) || dataCuaca[0];
                selectedKotaId = Number(kota.kota_id);
            }

            const hujan = kota.hujan !== null && kota.hujan !== undefined ? Number(kota.hujan) : null;
            const isHujan = hujan !== null && hujan > 0;

            heroCard.classList.toggle('hero-rain', isHujan);
            heroCard.classList.toggle('hero-sky', !isHujan);

            document.getElementById('hero-icon').innerHTML = weatherIconSvg(hujan, 'w-14 h-14');
            document.getElementById('hero-nama').textContent = kota.nama || `Kota #${kota.kota_id}`;
            document.getElementById('hero-suhu').textContent = kota.suhu != null ? `${Number(kota.suhu).toFixed(1)}°` : '--°';
            document.getElementById('hero-hujan').textContent = hujan != null ? `${hujan} mm` : '- mm';

            const koordEl = document.getElementById('hero-koord');
            koordEl.textContent = `${Number(kota.latitude).toFixed(4)}, ${Number(kota.longitude).toFixed(4)}`;
            koordEl.href = `https://maps.google.com/?q=${encodeURIComponent(kota.latitude)},${encodeURIComponent(kota.longitude)}`;

            const badge = document.getElementById('hero-kondisi-badge');
            if (hujan === null) {
                badge.textContent = 'Data N/A';
                badge.className = 'px-2.5 py-0.5 text-xs font-medium rounded-full bg-white/10 text-slate-300';
            } else if (isHujan) {
                badge.textContent = 'Hujan Terdeteksi';
                badge.className = 'px-2.5 py-0.5 text-xs font-semibold rounded-full bg-sky-400/20 text-sky-200 border border-sky-300/30';
            } else {
                badge.textContent = 'Cerah / Berawan';
                badge.className = 'px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-400/20 text-amber-200 border border-amber-300/30';
            }
        }

        function updateStatistik(rows) {
            const suhuValid = rows.map(r => r.suhu).filter(v => v !== null && v !== undefined).map(Number);
            const rataSuhu = suhuValid.length ? (suhuValid.reduce((a, b) => a + b, 0) / suhuValid.length).toFixed(1) + ' °C' : '-';
            const minSuhu = suhuValid.length ? Math.min(...suhuValid).toFixed(1) + '°' : '-';
            const maxSuhu = suhuValid.length ? Math.max(...suhuValid).toFixed(1) + '°' : '-';
            const hujanCount = rows.filter(r => Number(r.hujan || 0) > 0).length;
            const waktuList = rows.map(r => r.waktu).filter(Boolean).sort();

            document.getElementById('stat-total').textContent = `${rows.length} Kota`;
            document.getElementById('stat-suhu').textContent = rataSuhu;
            document.getElementById('stat-minmax').textContent = `Min ${minSuhu} · Max ${maxSuhu}`;
            document.getElementById('stat-hujan').textContent = `${hujanCount} Kota`;
            document.getElementById('stat-waktu').textContent = waktuList.length ? waktuList[waktuList.length - 1].replace('T', ' ') : '-';
        }

        function renderCuaca() {
            const grid = document.getElementById('grid-cuaca');
            const tbody = document.getElementById('tbody-cuaca');
            const tblWrap = document.getElementById('table-cuaca-wrap');
            const statusBar = document.getElementById('list-status-bar');
            const viewSwitcher = document.getElementById('view-switcher-wrap');
            const q = document.getElementById('search-kota').value.trim().toLowerCase();

            // Sembunyikan daftar kota lain sebelum dicari / difilter / dibuka manual
            const belumDicari = q === '' && filterKondisi === 'all' && !tampilSemuaKota;
            if (belumDicari) {
                grid.classList.remove('hidden');
                tblWrap.classList.add('hidden');
                statusBar.classList.add('hidden');
                viewSwitcher.classList.add('hidden');

                if (dataCuaca.length === 0) {
                    grid.innerHTML = `<div class="col-span-full glass rounded-2xl p-8 text-center text-sm text-slate-400">
                        Belum ada data cuaca tersimpan. Klik <strong>Sinkron C ↔ B</strong> atau <strong>Uji Lokasi</strong> untuk memuat data.
                    </div>`;
                    return;
                }

                // Ambil hingga 5 contoh kota yang ada di dataCuaca sebagai chip pencarian cepat
                const contohKota = dataCuaca.slice(0, 5);
                const chipsHtml = contohKota.map(c => `
                    <button type="button" data-kota="${esc(c.nama)}" onclick="cariCepat(this.dataset.kota)"
                        class="px-3 py-1.5 text-xs rounded-xl bg-white/5 hover:bg-sky-500/20 text-slate-300 hover:text-sky-200 border border-white/10 hover:border-sky-400/30 transition">
                        ${esc(c.nama)}
                    </button>
                `).join('');

                grid.innerHTML = `
                    <div class="col-span-full glass rounded-2xl p-6 sm:p-8 flex flex-col items-center text-center space-y-4">
                        <div class="w-12 h-12 rounded-2xl bg-sky-500/15 border border-sky-400/25 flex items-center justify-center text-sky-300">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
                            </svg>
                        </div>
                        <div class="space-y-1 max-w-md">
                            <h3 class="text-base font-bold text-white">Daftar Kota Lain Disembunyikan</h3>
                            <p class="text-xs sm:text-sm text-slate-400">
                                Ketik nama wilayah di kolom pencarian di atas untuk melihat prakiraan dari <strong class="text-slate-200">${dataCuaca.length} wilayah</strong> yang tersedia.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                            ${chipsHtml}
                            <button type="button" onclick="bukaSemuaKota()"
                                class="px-3 py-1.5 text-xs font-semibold rounded-xl bg-sky-500/15 hover:bg-sky-500/25 text-sky-300 border border-sky-400/30 transition">
                                Tampilkan Semua (${dataCuaca.length})
                            </button>
                        </div>
                    </div>
                `;
                return;
            }

            // Jika sedang mencari / memfilter / membuka semua
            viewSwitcher.classList.remove('hidden');
            setViewMode(viewMode);

            const filtered = dataCuaca.filter(r => {
                const matchNama = String(r.nama || '').toLowerCase().includes(q);
                const hujan = Number(r.hujan || 0);
                if (filterKondisi === 'hujan') return matchNama && hujan > 0;
                if (filterKondisi === 'cerah') return matchNama && hujan <= 0;
                return matchNama;
            });

            statusBar.classList.remove('hidden');
            document.getElementById('list-count-info').textContent = `Menampilkan ${filtered.length} dari ${dataCuaca.length} wilayah`;

            if (filtered.length === 0) {
                grid.innerHTML = `<div class="col-span-full glass rounded-2xl p-8 text-center text-sm text-slate-400 space-y-2">
                    <p>Tidak ada wilayah yang cocok dengan pencarian <strong>"${esc(q)}"</strong>.</p>
                    <button onclick="resetPencarian()" class="text-xs text-sky-400 hover:underline">Reset pencarian</button>
                </div>`;
                tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Tidak ada data cuaca yang cocok.</td></tr>`;
                return;
            }

            grid.innerHTML = filtered.map(r => {
                const hujan = r.hujan !== null && r.hujan !== undefined ? Number(r.hujan) : null;
                const isSelected = Number(r.kota_id) === Number(selectedKotaId);
                const suhuNum = r.suhu !== null && r.suhu !== undefined ? Number(r.suhu) : null;
                const barPct = suhuNum !== null ? Math.min(100, Math.max(10, ((suhuNum - 18) / 20) * 100)) : 0;

                const badgeKondisi = hujan === null
                    ? '<span class="px-2 py-0.5 text-[11px] rounded-full bg-white/5 text-slate-400">N/A</span>'
                    : (hujan > 0
                        ? '<span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-sky-500/20 text-sky-300 border border-sky-400/20">Hujan</span>'
                        : '<span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-amber-500/15 text-amber-300 border border-amber-400/20">Cerah</span>');

                return `
                    <div onclick="pilihKotaHero(${Number(r.kota_id)})"
                        class="glass-card rounded-2xl p-4 cursor-pointer flex flex-col justify-between gap-4 ${isSelected ? 'ring-2 ring-sky-400/70 border-sky-400/40' : ''}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[11px] font-mono text-slate-400">#${esc(r.kota_id)}</span>
                                <h3 class="font-bold text-base text-white truncate mt-0.5" title="${esc(r.nama)}">${esc(r.nama)}</h3>
                            </div>
                            <div class="p-2 rounded-xl bg-white/5 shrink-0">
                                ${weatherIconSvg(hujan, 'w-7 h-7')}
                            </div>
                        </div>

                        <div class="flex items-end justify-between gap-2">
                            <div>
                                <p class="text-3xl font-extrabold tracking-tight ${tempColorClass(suhuNum)}">
                                    ${suhuNum !== null ? suhuNum.toFixed(1) + '°' : '--°'}
                                </p>
                                <p class="text-xs text-slate-400 font-mono mt-0.5">Hujan: ${hujan !== null ? hujan + ' mm' : '-'}</p>
                            </div>
                            ${badgeKondisi}
                        </div>

                        <div class="space-y-2 pt-1 border-t border-white/5">
                            <div class="w-full h-1.5 rounded-full bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-sky-400 via-amber-300 to-orange-500" style="width: ${barPct}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-slate-400 font-mono">
                                <span>${Number(r.latitude).toFixed(2)}, ${Number(r.longitude).toFixed(2)}</span>
                                <span>${esc((r.waktu || '-').split('T')[1] || r.waktu || '-')}</span>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            tbody.innerHTML = filtered.map(r => {
                const hujan = r.hujan !== null && r.hujan !== undefined ? Number(r.hujan) : null;
                return `
                    <tr onclick="pilihKotaHero(${Number(r.kota_id)})" class="hover:bg-white/5 cursor-pointer">
                        <td class="px-4 py-3 font-mono text-xs text-slate-400">#${esc(r.kota_id)}</td>
                        <td class="px-4 py-3 font-semibold text-white">${esc(r.nama)}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-400">${Number(r.latitude).toFixed(4)}, ${Number(r.longitude).toFixed(4)}</td>
                        <td class="px-4 py-3 font-bold ${tempColorClass(r.suhu)}">${r.suhu != null ? esc(r.suhu) + ' °C' : '-'}</td>
                        <td class="px-4 py-3 font-mono text-xs">${hujan != null ? esc(hujan) + ' mm' : '-'}</td>
                        <td class="px-4 py-3 text-xs">${hujan === null ? 'N/A' : (hujan > 0 ? 'Hujan' : 'Cerah / Berawan')}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-400">${esc(r.waktu || '-')}</td>
                    </tr>
                `;
            }).join('');
        }

        async function muatCuaca() {
            setBadge('badge-api-b', 'Cuaca API: Memuat...', 'wait');
            try {
                const res = await fetch('/api/cuaca', { headers: apiHeaders() });
                const body = await res.json();

                if (!res.ok) {
                    setBadge('badge-api-b', `Cuaca API: HTTP ${res.status}`, 'err');
                    tampilkanToast(`GET /api/cuaca gagal (${res.status}): ${body.message || 'Error'}`, 'err');
                    return;
                }

                dataCuaca = Array.isArray(body) ? body : [];
                setBadge('badge-api-b', `Cuaca API (${dataCuaca.length})`, 'ok');
                updateStatistik(dataCuaca);
                updateHero();
                renderCuaca();
            } catch (err) {
                setBadge('badge-api-b', 'Cuaca API: Offline', 'err');
                tampilkanToast('Kesalahan jaringan saat memanggil /api/cuaca.', 'err');
            }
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
                    const appCGagal = (body.status_app_c && body.status_app_c >= 400)
                        || body.respon_app_c?.status === 'error';

                    selectedKotaId = payload.lokasi[0].kota_id;
                    tutupModalLokasi();

                    if (appCGagal) {
                        const errC = body.respon_app_c?.message || `HTTP ${body.status_app_c || 'Error'}`;
                        tampilkanToast(`Tersimpan di App B, tapi gagal ke App C: ${errC}`, 'warn');
                    } else {
                        tampilkanToast(`Berhasil simpan & teruskan ${payload.lokasi[0].nama} ke App C!`, 'ok');
                    }
                    muatCuaca();
                    muatRingkasanC();
                } else {
                    tampilkanToast(`Gagal (${res.status}): ${body.message || JSON.stringify(body)}`, 'err');
                }
            } catch (err) {
                tampilkanToast('Gagal mengirim request ke /api/lokasi.', 'err');
            } finally {
                btn.disabled = false;
                btn.textContent = 'Kirim ke API';
            }
        }

        async function sinkronDariC() {
            const btn = document.getElementById('btn-sinkron');
            const icon = document.getElementById('icon-sinkron');
            btn.disabled = true;
            icon.classList.add('animate-spin');

            try {
                const res = await fetch('/proxy/sinkron-c', {
                    method: 'POST',
                    headers: apiHeaders(),
                });
                const body = await res.json();
                if (res.ok) {
                    tampilkanToast(`Sinkronisasi C ↔ B selesai! Kota diproses: ${body.dikirim ?? '-'}`, 'ok');
                    muatCuaca();
                    muatRingkasanC();
                } else {
                    tampilkanToast(`Sinkronisasi gagal (${res.status}): ${body.message || 'Cek koneksi App C'}`, 'err');
                }
            } catch (err) {
                tampilkanToast('Gagal menghubungi proxy sinkronisasi App C.', 'err');
            } finally {
                btn.disabled = false;
                icon.classList.remove('animate-spin');
            }
        }

        async function muatRingkasanC() {
            const container = document.getElementById('grid-ringkasan');
            setBadge('badge-app-c', 'App C: Memuat...', 'wait');

            try {
                const res = await fetch('/proxy/ringkasan-c', { headers: apiHeaders() });
                const rows = await res.json();

                if (!res.ok) {
                    setBadge('badge-app-c', `App C: HTTP ${res.status}`, 'err');
                    container.innerHTML = `<div class="col-span-full glass rounded-2xl p-6 text-center text-sm text-rose-300">${esc(rows.message || 'Tidak bisa mengambil ringkasan App C.')}</div>`;
                    return;
                }

                setBadge('badge-app-c', 'App C: Terhubung', 'ok');
                if (!Array.isArray(rows) || rows.length === 0) {
                    container.innerHTML = `<div class="col-span-full glass rounded-2xl p-6 text-center text-sm text-slate-400">Belum ada data ringkasan gempa di App C.</div>`;
                    return;
                }

                container.innerHTML = rows.map(r => {
                    const mag = Number(r.magnitudo || 0);
                    const magStyle = mag >= 5
                        ? 'bg-rose-500/20 text-rose-300 border-rose-500/40'
                        : 'bg-amber-500/20 text-amber-300 border-amber-500/30';
                    const dalamCakupan = r.status === 'dalam_cakupan';

                    return `
                        <div class="glass-card rounded-2xl p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-xl text-xs font-mono font-bold border ${magStyle}">
                                    M ${esc(r.magnitudo ?? '-')}
                                </span>
                                <span class="px-2 py-0.5 text-[11px] rounded-full ${dalamCakupan ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/25' : 'bg-white/5 text-slate-400'}">
                                    ${esc(r.status || '-')}
                                </span>
                            </div>

                            <div>
                                <p class="text-sm font-semibold text-white leading-snug">${esc(r.wilayah || '-')}</p>
                                <p class="text-[11px] font-mono text-slate-400 mt-1">${esc(r.waktu || '-')}</p>
                            </div>

                            <div class="pt-2.5 border-t border-white/10 flex items-center justify-between text-xs">
                                <div>
                                    <p class="text-slate-400 text-[11px]">Kota Terdekat</p>
                                    <p class="font-semibold text-slate-200">${r.kota ? esc(r.kota) : '-'} ${r.jarak_km != null ? `<span class="font-mono text-slate-400">(${esc(r.jarak_km)} km)</span>` : ''}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-slate-400 text-[11px]">Cuaca Kota</p>
                                    <p class="font-mono font-semibold text-sky-300">${r.suhu != null ? `${esc(r.suhu)}°C · ${esc(r.hujan ?? 0)}mm` : '-'}</p>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            } catch (err) {
                setBadge('badge-app-c', 'App C: Offline', 'err');
                container.innerHTML = `<div class="col-span-full glass rounded-2xl p-6 text-center text-sm text-slate-400">Gagal menghubungi App C.</div>`;
            }
        }

        function muatSemua() {
            muatCuaca();
            muatRingkasanC();
        }

        muatSemua();
    </script>
</body>
</html>