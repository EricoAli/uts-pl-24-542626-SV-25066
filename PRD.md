# PRD: Penyesuaian Stok Produk (Stock Adjustment)

## 1. Masalah
Pada sistem POS Kasir saat ini, perubahan stok produk hanya dapat dilakukan dengan menyunting data produk secara keseluruhan melalui form edit produk tanpa jejak riwayat transaksi stok maupun pengendalian batas koreksi stok keluar. Akibatnya, kesalahan pencatatan stok masuk/keluar sulit diaudit dan rentan terhadap pengurangan stok berlebih atau koreksi berulang yang tidak terkendali.

## 2. Pengguna
- **Kasir / Admin Operasional (Terautentikasi):** Pengguna yang sudah masuk melalui mekanisme autentikasi token Sanctum untuk mencatat penambahan stok (`in`), pengurangan/koreksi stok keluar (`out`), serta meninjau riwayat penyesuaian stok tiap produk.

## 3. Out of Scope
- Modul pembelian (*purchase order*) ke pemasok eksternal dan persetujuan berjenjang (*multi-level approval*).
- Penghapusan atau pengubahan riwayat penyesuaian stok yang sudah tercatat (*append-only audit trail*).
- Pelaporan ekspor PDF/Excel khusus mutasi stok bulanan.

## 4. Acceptance Criteria
1. **AC-1 (Aturan Bisnis Batas Harian & Anti-Negatif):** Setiap produk maksimal hanya dapat menerima **3 kali penyesuaian stok keluar (`type = 'out'`) per hari kalender**. Permintaan ke-4 pada hari yang sama untuk produk yang sama wajib ditolak dengan status `422 Unprocessable Entity`, demikian pula permintaan keluar yang melebihi stok tersedia saat ini.
2. **AC-2 (Integritas Data & Kode Referensi Unik):** Kolom `reference_code` wajib unik secara global di basis data dan `quantity` harus bernilai bilangan bulat minimal `1`. Pengiriman `reference_code` duplikat atau `quantity <= 0` wajib ditolak dengan status `422 Unprocessable Entity`.
3. **AC-3 (Pembaruan Atomik, Autentikasi, & Riwayat):** Pengguna terautentikasi (`auth:sanctum`) yang mengirim `POST /api/products/{product}/stock-adjustments` valid menerima status `201 Created`, kolom `products.stock` langsung terbarui secara atomik, dan riwayat dapat diambil melalui `GET /api/products/{product}/stock-adjustments` (`200 OK`), sedangkan permintaan tanpa token ditolak `401 Unauthorized`.
