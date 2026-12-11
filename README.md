# pws-24010110120 — Tugas 1 & 2 Pemrograman Web Service

REST API Wilayah: Province, City, dan District (Laravel 13).

## Identitas

- Nama: I Gede Deva Dharma
- NIM: 24010110120

## Penentuan Provinsi (Bagian A Soal)

Nomor provinsi = (dua digit terakhir NIM mod 38) + 1

- Dua digit terakhir NIM: **20**
- 20 mod 38 = **20**
- 20 + 1 = **21**
- Nomor 21 = **Kalimantan Tengah**, kode wilayah Kemendagri **62** (singkatan seeder: `KALTENG`)

## Cara Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env` (MariaDB, database `webservice-laravel`):

```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=webservice-laravel
DB_USERNAME=root
DB_PASSWORD=
```

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Server berjalan di `http://127.0.0.1:8000`. Semua request memakai header `Accept: application/json`.

## Endpoint

| Method | URL | Keterangan |
| --- | --- | --- |
| GET | /api/provinces | Daftar provinsi, paginasi 10 |
| GET | /api/provinces/{province} | Detail provinsi |
| POST | /api/provinces | Tambah provinsi |
| PUT / PATCH | /api/provinces/{province} | Ubah provinsi |
| DELETE | /api/provinces/{province} | Hapus provinsi (409 bila masih punya kota) |
| GET | /api/cities | Daftar kota, paginasi 10, urut code |
| GET | /api/provinces/{province}/cities | Daftar kota di satu provinsi |
| GET | /api/cities/{city} | Detail kota beserta province |
| POST | /api/cities | Tambah kota |
| PUT / PATCH | /api/cities/{city} | Ubah kota |
| DELETE | /api/cities/{city} | Hapus kota (409 bila masih punya kecamatan) |
| GET | /api/districts | Daftar kecamatan, paginasi 10, urut code |
| GET | /api/cities/{city}/districts | Daftar kecamatan di satu kota |
| GET | /api/districts/{district} | Detail kecamatan beserta city |
| POST | /api/districts | Tambah kecamatan |
| PUT / PATCH | /api/districts/{district} | Ubah kecamatan |
| DELETE | /api/districts/{district} | Hapus kecamatan |

## Data Seeder

- Province: NTB, NTT, KALTENG (Kalimantan Tengah).
- City (5, dari Kalimantan Tengah): Kota Palangka Raya (62.71), Kotawaringin Barat (62.01), Kotawaringin Timur (62.02), Kapuas (62.03), Barito Selatan (62.04).
- District (10, 2 kecamatan per kota): Pahandut (62.71.01), Jekan Raya (62.71.02), Arut Selatan (62.01.01), Kumai (62.01.02), Mentawa Baru Ketapang (62.02.01), Baamang (62.02.02), Selat (62.03.01), Kapuas Hilir (62.03.02), Dusun Selatan (62.04.01), Dusun Hilir (62.04.02).
