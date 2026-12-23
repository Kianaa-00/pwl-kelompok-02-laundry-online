# Performance Log — Amar Laundry (Minggu 11)

- **Proyek:** Kelompok 02 – Amar Laundry (`pwl-kelompok-02-laundry-online`)
- **Stack:** PHP 8.5, Laravel `^13.17`, Sanctum `^4.0`, Blade + Tailwind CSS
- **Dataset Uji Lokal:** `VolumeSeeder` (`+20` pelanggan, `+500` pesanan)
- **Metode Ukur (Wajib Konsisten):**
  - Browser & mode yang sama (Chrome Incognito / normal)
  - DevTools → tab **Network** → centang **Disable cache**
  - Lakukan **3 kali reload**, ambil nilai **median** (nilai tengah)
  - Catat **TTFB/Total (ms)**, **Transfer Size (KB)**, dan **Query Count** dari header `Server-Timing` / `X-DB-Query-Count`

## 1. Tabel Baseline (Sebelum Optimasi — Tahap 3)

| Halaman / Endpoint | Run 1 (ms) | Run 2 (ms) | Run 3 (ms) | Median (ms) | Query Count | Transfer Size (KB) |
|---|---|---|---|---|---|---|
| `GET /admin/dashboard` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` |
| `GET /admin/datapesan` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` |
| `GET /lacak` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` |
| `GET /api/orders` (Sanctum) | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` | `[Isi lokal]` |

## 2. Log Perubahan Performa (`P-01`–`P-xx`)

| ID | Target | Perubahan (1 perubahan per langkah) | Sebelum (Median / Query) | Sesudah (Median / Query) | Selisih (%) | Bukti (`docs/evidence/perf/`) |
|---|---|---|---|---|---|---|
| P-01 | `GET /admin/datapesan` & `/api/orders` | Pagination Tailwind `paginate(15)` + API `per_page` cap (`max 100`) | `[Tahap 4]` | `[Tahap 4]` | `[%]` | `[screenshot]` |
| P-02 | `GET /admin/datapesan` & `/lacak` | `Model::preventLazyLoading` + eager loading `with([...])` (hapus N+1) | `[Tahap 4]` | `[Tahap 4]` | `[%]` | `[screenshot]` |
| P-03 | `GET /admin/dashboard` & `/admin/laporan` | Agregat level DB (`count()`, `withCount()`, `selectRaw`) | `[Tahap 4]` | `[Tahap 4]` | `[%]` | `[screenshot]` |
| P-04 | `orders` & `tracking_logs` | Index database berdasarkan hasil `EXPLAIN` | `[Tahap 5]` | `[Tahap 5]` | `[%]` | `[screenshot]` |
| P-05 | Dashboard stats & layanan aktif | `Cache::remember()` + invalidasi `saved`/`deleted` | `[Tahap 5]` | `[Tahap 5]` | `[%]` | `[screenshot]` |
| P-06 | Aset publik & gambar | `loading="lazy"` + kompresi/cache `public/.htaccess` | `[Tahap 5]` | `[Tahap 5]` | `[%]` | `[screenshot]` |