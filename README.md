# Courier Management API

REST API Laravel untuk mengelola master data kurir.

## Persyaratan dan instalasi

- PHP 8.3+
- Composer
- SQLite (default) atau database lain yang didukung Laravel

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Jika menjalankan di macOS/Linux, gunakan `cp .env.example .env` sebagai pengganti perintah `copy`.
Konfigurasi `.env.example` menggunakan SQLite; atur `DB_CONNECTION` dan kredensial terkait
jika ingin memakai database lain.

## Endpoint

Semua endpoint memiliki prefix `/api`.

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| GET | `/api/couriers` | Daftar kurir dengan pagination dan filter |
| POST | `/api/couriers` | Membuat kurir |
| GET | `/api/couriers/{id}` | Menampilkan seluruh data satu kurir |
| PUT/PATCH | `/api/couriers/{id}` | Memperbarui kurir |
| DELETE | `/api/couriers/{id}` | Menghapus kurir (204 No Content) |

### Filter dan pengurutan daftar

- `search`: pencarian semua kata pada nama; setiap kata harus cocok, urutan kata bebas.
  Contoh: `GET /api/couriers?search=budi+agung` mencocokkan `Budiono Hadi Agung`.
- `level`: satu atau beberapa level 1–5, dipisahkan koma. Contoh: `?level=2,3`.
- `sort`: `name` (default) atau `registered_at` untuk tanggal pendaftaran (`created_at`).
- `direction`: `asc` (default) atau `desc`.
- `per_page`: jumlah per halaman, default 15 dan maksimum 100.

Response daftar mengikuti format paginator Laravel, termasuk `data`, `links`, dan metadata
pagination. Input filter yang tidak valid mengembalikan HTTP 422.

### Data kurir

- `name`: wajib, teks maksimal 255 karakter.
- `level`: wajib saat membuat kurir, bilangan bulat 1–5.
- `phone`: opsional, teks maksimal 30 karakter dan unik.
- `email`: opsional, email valid dan unik.
- `vehicle_type`: opsional, teks maksimal 50 karakter.
- `license_plate`: opsional, teks maksimal 20 karakter.
- `is_active`: opsional, boolean; default `true`.

Pada update, hanya field yang dikirim akan diperbarui. Phone dan email harus tetap unik
di antara kurir lainnya.

## Pengujian

Test suite menggunakan SQLite in-memory dan mencakup CRUD, validasi, pencarian, filter,
pengurutan, serta pagination:

```bash
php artisan test
```
