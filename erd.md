# ERD: Fitur Penyesuaian Stok Produk

## Diagram Relasi Entitas

```
users (1) ────────< (N) stock_adjustments (N) >──────── (1) products
```

- Satu `user` dapat mencatat banyak `stock_adjustments` (`users.id -> stock_adjustments.user_id`, `ON DELETE RESTRICT`).
- Satu `product` dapat memiliki banyak `stock_adjustments` (`products.id -> stock_adjustments.product_id`, `ON DELETE CASCADE`).

## Spesifikasi Tabel `stock_adjustments`

| Kolom | Tipe Data | Constraint Database | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY, AUTO_INCREMENT` | Identitas unik penyesuaian |
| `product_id` | `BIGINT UNSIGNED` | `NOT NULL, FOREIGN KEY -> products(id) ON DELETE CASCADE` | Produk terkait |
| `user_id` | `BIGINT UNSIGNED` | `NOT NULL, FOREIGN KEY -> users(id) ON DELETE RESTRICT` | Aktor pencatat |
| `type` | `ENUM('in', 'out')` | `NOT NULL` | Jenis mutasi stok |
| `quantity` | `INT UNSIGNED` | `NOT NULL` | Jumlah unit disesuaikan ($\ge 1$) |
| `reference_code` | `VARCHAR(50)` | `NOT NULL, UNIQUE` | Kode referensi unik mutasi |
| `reason` | `VARCHAR(255)` | `NOT NULL` | Alasan penyesuaian stok |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu pencatatan |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembaruan |
