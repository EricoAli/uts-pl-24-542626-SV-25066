# Rencana Implementasi: Fitur Penyesuaian Stok (`stock_adjustments`)

Setiap langkah di bawah bersifat independen, dapat diverifikasi selesai/gagal secara terpisah, dan diwujudkan menjadi tepat **satu commit** secara berurutan:

1. **Langkah 1 — Dokumen Spesifikasi & Kontrak:** Menyusun `PRD.md`, `erd.md`, `openapi.yaml`, dan `plan.md` di akar repositori sebelum penulisan kode maupun migrasi.
2. **Langkah 2 — Skema Basis Data & Model Eloquent:** Membuat berkas migrasi `create_stock_adjustments_table` dengan *constraint* `foreignId`, `unique`, dan `unsignedInteger`, beserta model `StockAdjustment` dan relasi pada model `Product`.
3. **Langkah 3 — Pengujian TDD (Fase Merah):** Menulis `StockAdjustmentTest` yang menguji seluruh *acceptance criteria* (termasuk batas 3x penyesuaian keluar harian, anti-stok negatif, keunikan `reference_code`, dan otorisasi `401`) sebelum pengendali dan rute dibuat.
4. **Langkah 4 — Implementasi API Backend (Fase Hijau):** Mengimplementasikan `StockAdjustmentController` dengan transaksi atomik `DB::transaction` serta `lockForUpdate()` dan mendaftarkan rute pada `routes/api.php` hingga seluruh tes menjadi hijau tanpa mengubah berkas tes.
5. **Langkah 5 — Integrasi Frontend Vue & Verifikasi Compose:** Menambahkan layanan klien API pada `frontend/src/services/api.js` serta modal dan riwayat penyesuaian stok pada `frontend/src/views/ProductsView.vue`, lalu memverifikasinya berjalan melalui `docker compose`.
