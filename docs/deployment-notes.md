# Catatan Deployment & Hardening Produksi — Amar Laundry

## 1. Rotasi Secret & File Environment
1. Salin `.env.production.example` menjadi `.env` di server produksi (**jangan pernah commit `.env` ke Git**).
2. Wajib rotasi `APP_KEY` baru karena file `.env` lama sempat ikut di arsip tugas (`src.zip`):
   ```bash
   php artisan key:generate --force

   ## 5. Checklist Performa Produksi (Minggu 11)
- [ ] Pastikan `php artisan migrate --force` sudah menjalankan migration index (`2026_12_23_000001_add_performance_indexes`).
- [ ] Pastikan `APP_ENV=production` dan `APP_DEBUG=false` agar `Model::preventLazyLoading` tidak memutus halaman user jika terjadi kasus tepi.
- [ ] Pastikan `mod_deflate` dan `mod_expires` aktif pada Apache/server untuk `public/.htaccess`.
- [ ] Pastikan `VolumeSeeder` **tidak** dijalankan di server produksi.