# Web Service Praktikum — Province, City, dan District

REST API Laravel 13 untuk data wilayah (Provinsi, Kota/Kabupaten, Kecamatan)
dengan validasi, autentikasi JWT, hak akses berbasis peran, pemulihan data
terhapus (restore), dan pencatatan log API.

- Nama: I Gede Deva Dharma
- NIM: 24010110120
- Mata kuliah: Pemrograman Web Service

## Perhitungan Nomor Provinsi (Tugas 1 & 2, Bagian A)

Rumus: nomor provinsi = (dua digit terakhir NIM mod 38) + 1

- Dua digit terakhir NIM 240101101**20** adalah 20
- 20 mod 38 = 20
- 20 + 1 = **21**
- Nomor 21 pada tabel adalah **Kalimantan Tengah** (kode Kemendagri 62)

Provinsi ini ditambahkan di `ProvinceSeeder` dengan kode singkatan `KALTENG`.
`CitySeeder` mengisinya dengan kota/kabupaten Kalimantan Tengah, dan
`DistrictSeeder` mengisi 2 kecamatan untuk setiap kota.

Kota/Kabupaten (kode Kemendagri):

| Kode | Nama |
|---|---|
| 62.01 | Kabupaten Kotawaringin Barat |
| 62.02 | Kabupaten Kotawaringin Timur |
| 62.03 | Kabupaten Kapuas |
| 62.04 | Kabupaten Barito Selatan |
| 62.71 | Kota Palangka Raya |

Kecamatan (2 per kota, total 10): Kumai & Arut Selatan (62.01),
Kota Besi & Cempaga (62.02), Selat & Kapuas Hilir (62.03),
Jenamas & Dusun Hilir (62.04), Pahandut & Bukit Batu (62.71).

## Cara Menjalankan

Kebutuhan: PHP ^8.3, Composer, MySQL (XAMPP), database `webservice-laravel`.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate:fresh --seed
php artisan serve
```

Lalu panggil API di `http://127.0.0.1:8000/api` dengan header
`Accept: application/json`.

## Akun Uji

| Email | Password | Role |
|---|---|---|
| admin@example.com | admin123 | admin |
| operator@example.com | operator123 | operator |
| user@example.com | user123 | user |

Login menghasilkan token JWT:

```http
POST /api/auth/login   {"email": "admin@example.com", "password": "admin123"}
→ 200 {"access_token": "...", "token_type": "bearer", "expires_in": 3600}
```

Kirim token pada header `Authorization: Bearer <token>` untuk request berikut.
Login yang gagal (password salah / email tidak terdaftar) membalas
`401 {"message": "Invalid credentials."}`.

## Hak Akses (Tugas 3)

| Endpoint | Tanpa token | user | operator | admin |
|---|---|---|---|---|
| GET semua endpoint provinces, cities, districts | 401 | 200 | 200 | 200 |
| POST, PUT, PATCH, DELETE /api/provinces | 401 | 403 | 403 | ✔ |
| POST, PUT, PATCH, DELETE /api/cities dan /api/districts | 401 | 403 | ✔ | ✔ |
| POST /api/cities/{id}/restore dan /api/districts/{id}/restore | 401 | 403 | 403 | ✔ |

Diatur dengan Gate di `AppServiceProvider` dan middleware `can:` di
`routes/api.php` (bukan `if` role di controller):

- `manage-provinces` — hanya admin
- `manage-regions` — admin dan operator
- `restore-regions` — hanya admin

`role` tidak ada di `#[Fillable]` model User, jadi tidak bisa diubah lewat
request. Akun dibuat oleh `UserSeeder` (dipanggil `DatabaseSeeder` setelah
`DistrictSeeder`).

## Endpoint

### Autentikasi

| Method | URL | Keterangan |
|---|---|---|
| POST | /api/auth/login | Login (maks. 5 kali/menit) |
| POST | /api/auth/refresh | Token baru (token lama masuk blacklist) |
| GET | /api/auth/me | Data user yang login |
| POST | /api/auth/logout | Logout (token masuk blacklist) |

### Province

`GET /api/provinces` (paginasi 10), `GET /api/provinces/{id}`,
`POST /api/provinces`, `PUT|PATCH /api/provinces/{id}`,
`DELETE /api/provinces/{id}` (204).
Validasi: `code` wajib, string maks 10, unik (unique + ignore saat update);
`name` wajib, string maks 50. PUT wajib lengkap, PATCH boleh sebagian.
Provinsi yang masih punya kota tidak boleh dihapus: `409 Province still has cities.`

### City — Tugas 1

| Method | URL | Status |
|---|---|---|
| GET | /api/cities | 200, paginasi 10, urut `code` |
| GET | /api/provinces/{province}/cities | 200 / 404 |
| GET | /api/cities/{city} | 200 (beserta `province`) / 404 |
| POST | /api/cities | 201 / 422 |
| PUT\|PATCH | /api/cities/{city} | 200 / 422 (PUT wajib lengkap, PATCH sebagian) |
| DELETE | /api/cities/{city} | 204 (soft delete); 409 jika masih punya kecamatan |

Validasi: `province_id` wajib integer dan harus ada di `provinces` yang belum
dihapus; `code` wajib string maks 10 unik; `name` wajib string maks 100.
Kota yang masih punya kecamatan tidak boleh dihapus:
`409 {"message": "City still has districts."}`.

### District — Tugas 2

| Method | URL | Status |
|---|---|---|
| GET | /api/districts | 200, paginasi 10, urut `code` |
| GET | /api/cities/{city}/districts | 200 / 404 |
| GET | /api/districts/{district} | 200 (beserta `city`) / 404 |
| POST | /api/districts | 201 / 422 |
| PUT\|PATCH | /api/districts/{district} | 200 / 422 (PUT wajib lengkap, PATCH sebagian) |
| DELETE | /api/districts/{district} | 204 (soft delete) |

Validasi sama seperti City, induknya `city_id` harus ada di `cities` yang
belum dihapus.

### Restore — Tugas 3

| Method | URL | Hasil |
|---|---|---|
| POST | /api/cities/{id}/restore | 200 data kota aktif kembali (khusus admin) |
| POST | /api/districts/{id}/restore | 200 data kecamatan aktif kembali (khusus admin) |

Penolakan: tanpa token 401; user/operator 403; ID tidak ada atau data masih
aktif 404 `Data not found.`; induk terhapus 409 (`Province is deleted.` /
`City is deleted.`).

Error lain di /api: data tidak ada `404 {"message": "Data not found."}`,
endpoint tidak ada `404 {"message": "Endpoint not found."}`, validasi gagal
`422` dengan `errors` per kolom.

#### Contoh restore berhasil (200, dari server lokal)

```http
POST /api/cities/7/restore   Authorization: Bearer <token admin>
```

```json
{
  "data": {
    "id": 7,
    "province_id": 3,
    "code": "99.99",
    "name": "Kota Uji",
    "province": {
      "id": 3,
      "code": "KALTENG",
      "name": "Kalimantan Tengah",
      "created_at": "2026-12-20T13:56:15.000000Z",
      "updated_at": "2026-12-20T13:56:15.000000Z"
    },
    "created_at": "2026-12-20T13:59:29.000000Z",
    "updated_at": "2026-12-20T13:59:29.000000Z"
  }
}
```

#### Contoh restore ditolak (409, dari server lokal)

Skenario: kota `88.01` ("Kota Uji", id 6) dihapus, lalu provinsinya dihapus.
Memulihkan kota itu ditolak karena induknya masih terhapus:

```http
POST /api/cities/6/restore   Authorization: Bearer <token admin>
→ 409
```

```json
{ "message": "Province is deleted." }
```

## Pencatatan Log API (Modul 12)

Setiap request ke `/api` tercatat satu baris JSON per request di
`storage/logs/api-YYYY-MM-DD.log` (channel `api`, driver `daily`, retensi
30 hari, `JsonFormatter`), lengkap dengan level (`INFO` untuk 2xx,
`WARNING` untuk 4xx, `ERROR` untuk 5xx), user, durasi, dan `request_id`.
Nilai sensitif (password, token, authorization, dll.) disamarkan menjadi
`[REDACTED]`. `request_id` yang sama dikirim ke klien pada header
`X-Request-Id`.

## Pengujian

```bash
php artisan test
```

Feature test di `tests/Feature/WebServiceTest.php` mencakup seeder, autentikasi
JWT, hak akses user/operator/admin, CRUD City & District, validasi 422,
PUT vs PATCH, penolakan hapus 409, restore 200/403/404/409, dan header
`X-Request-Id`. Test memakai database SQLite in-memory.
