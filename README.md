# API Reservasi Ruangan Kampus

REST API untuk sistem reservasi ruangan kampus. Mahasiswa dapat mengajukan peminjaman ruangan, sedangkan petugas dan admin dapat melihat seluruh pengajuan lalu menyetujui atau menolaknya. Project ini murni backend API: tidak ada Blade view, frontend, atau aplikasi web.

- Framework: Laravel 13
- Autentikasi: Laravel Sanctum (Bearer token)
- Database: SQLite
- Testing: PHPUnit (`php artisan test` / `vendor/bin/phpunit`)
- Dokumentasi ringkas endpoint: [`docs/api.md`](docs/api.md)

## 1. Fitur Utama

- Registrasi akun mahasiswa, login, logout, dan profil pengguna.
- Token API Sanctum untuk seluruh endpoint privat.
- Role `ADMIN`, `PETUGAS`, dan `MAHASISWA`.
- CRUD ruangan (khusus admin).
- Pengajuan reservasi ruangan oleh pengguna terautentikasi.
- Daftar reservasi milik sendiri dan detail reservasi.
- Perubahan reservasi oleh pemilik selama status masih `PENDING`.
- Pembatalan reservasi oleh pemilik atau staf.
- Persetujuan dan penolakan reservasi oleh petugas/admin.
- Validasi jadwal, ketersediaan ruangan, dan bentrok jadwal.
- Response JSON konsisten dan HTTP status code yang sesuai.
- Unit test untuk logika konflik jadwal dan integration test untuk endpoint utama.

## 2. Teknologi yang Digunakan

| Teknologi | Keterangan |
| --- | --- |
| PHP 8.4 | Runtime aplikasi (minimum PHP 8.3) |
| Laravel 13.45 | Framework REST API |
| Laravel Sanctum 4.3 | Autentikasi token API |
| SQLite | Database utama, tanpa server terpisah |
| PHPUnit | Unit dan integration/feature test |
| Eloquent ORM | Model, relasi, factory, seeder |
| Form Request | Validasi request |
| API Resource | Transformasi response JSON |
| Middleware + Policy | Otorisasi berbasis role dan kepemilikan data |

## 3. Persyaratan Sistem

- PHP >= 8.3 dengan ekstensi `pdo_sqlite` dan `sqlite3`
- Composer 2
- Git (opsional, untuk push ke GitHub)
- Tidak memerlukan MySQL, Redis, Node.js, atau frontend build tool

Cek versi yang tersedia:

```bash
php -v
composer --version
php -m | grep -E 'sqlite|pdo'
```

## 4. Instalasi dari Awal

```bash
# 1. Masuk ke folder project
cd api-reservasi-ruangan-kampus

# 2. Install dependency PHP
composer install

# 3. Salin konfigurasi environment
cp .env.example .env

# 4. Generate application key
php artisan key:generate

# 5. Buat file database SQLite
touch database/database.sqlite

# 6. Jalankan migrasi dan seeder
php artisan migrate --seed
```

## 5. Perintah Database, Server, dan Test

```bash
# Membuat file database SQLite (jika belum ada)
touch database/database.sqlite

# Migrasi + seeder
php artisan migrate --seed

# Reset total database lalu isi ulang data awal
php artisan migrate:fresh --seed
# atau
composer run db:reset

# Menjalankan server development
php artisan serve
# API tersedia di http://127.0.0.1:8000/api

# Menjalankan seluruh test
php artisan test
# atau
vendor/bin/phpunit

# Menjalankan test tertentu
php artisan test --filter=ReservationTest
```

> File `.env` dan `database/database.sqlite` sudah masuk `.gitignore`, sehingga tidak ikut ter-commit.

## 6. Akun Seeder

| Role | Email | Password |
| --- | --- | --- |
| ADMIN | `admin@kampus.test` | `Admin123!` |
| PETUGAS | `petugas@kampus.test` | `Petugas123!` |
| MAHASISWA | `mahasiswa@kampus.test` | `Mahasiswa123!` |

Password disimpan dalam bentuk hash (`Hash::make`) melalui seeder dan cast `hashed` pada model `User`.

Data ruangan awal:

1. Ruang Rapat A — Gedung A Lantai 2 — kapasitas 20
2. Lab Komputer 1 — Gedung B Lantai 1 — kapasitas 40
3. Aula Kampus — Gedung Utama Lantai 1 — kapasitas 200

## 7. Struktur Folder

```text
app/
├── Enums/
│   ├── ReservationStatus.php
│   └── UserRole.php
├── Exceptions/
│   └── ConflictException.php
├── Http/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   ├── AuthController.php
│   │   │   ├── ReservationController.php
│   │   │   └── RoomController.php
│   │   └── Controller.php
│   ├── Middleware/
│   │   └── EnsureUserHasRole.php
│   ├── Requests/
│   │   ├── LoginRequest.php
│   │   ├── RegisterRequest.php
│   │   ├── StoreReservationRequest.php
│   │   ├── StoreRoomRequest.php
│   │   ├── UpdateReservationRequest.php
│   │   ├── UpdateReservationStatusRequest.php
│   │   └── UpdateRoomRequest.php
│   ├── Resources/
│   │   ├── ReservationResource.php
│   │   ├── RoomResource.php
│   │   └── UserResource.php
│   └── Responses/
│       └── ApiResponse.php
├── Models/
│   ├── Reservation.php
│   ├── Room.php
│   └── User.php
├── Policies/
│   ├── ReservationPolicy.php
│   └── RoomPolicy.php
└── Services/
    └── ReservationService.php
database/
├── database.sqlite
├── factories/
│   ├── ReservationFactory.php
│   ├── RoomFactory.php
│   └── UserFactory.php
├── migrations/
├── seeders/
│   ├── DatabaseSeeder.php
│   ├── RoomSeeder.php
│   └── UserSeeder.php
docs/
└── api.md
routes/
└── api.php
tests/
├── Feature/
│   ├── AuthTest.php
│   ├── ReservationTest.php
│   └── RoomTest.php
└── Unit/
    └── ReservationServiceTest.php
```

## 8. ERD

```mermaid
erDiagram
    USERS ||--o{ RESERVATIONS : "mengajukan"
    ROOMS ||--o{ RESERVATIONS : "direservasi"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "ADMIN, PETUGAS, MAHASISWA"
        timestamp created_at
        timestamp updated_at
    }

    ROOMS {
        bigint id PK
        string name
        string location
        integer capacity
        json facilities
        boolean is_available
        timestamp created_at
        timestamp updated_at
    }

    RESERVATIONS {
        bigint id PK
        bigint user_id FK
        bigint room_id FK
        string purpose
        datetime start_time
        datetime end_time
        enum status "PENDING, APPROVED, REJECTED, CANCELLED"
        text rejection_reason "nullable"
        timestamp created_at
        timestamp updated_at
    }
```

Relasi Eloquent:

- `User::reservations()`: `hasMany(Reservation::class)`
- `Room::reservations()`: `hasMany(Reservation::class)`
- `Reservation::user()`: `belongsTo(User::class)`
- `Reservation::room()`: `belongsTo(Room::class)`

## 9. Autentikasi Sanctum

1. `POST /api/register` membuat user baru dengan role `MAHASISWA`. Field `role` dari request diabaikan.
2. `POST /api/login` memverifikasi email dan password, lalu memanggil `$user->createToken('auth-token')->plainTextToken`.
3. Token disimpan Sanctum pada tabel `personal_access_tokens` dalam bentuk hash. Plain text token hanya dikembalikan sekali saat login.
4. Client mengirim token pada header:

```http
Authorization: Bearer 1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
Accept: application/json
```

5. Seluruh route privat memakai middleware `auth:sanctum`.
6. `POST /api/logout` menghapus token yang sedang dipakai melalui `currentAccessToken()->delete()`.
7. Model `User` menggunakan trait `Laravel\Sanctum\HasApiTokens`.

## 10. Otorisasi Berbasis Role

Otorisasi diterapkan berlapis:

- **Middleware role** `EnsureUserHasRole` (alias `role`) membatasi route berdasarkan role.
  - `role:ADMIN` untuk create/update/delete ruangan.
  - `role:PETUGAS,ADMIN` untuk daftar semua reservasi dan perubahan status.
- **Laravel Policy** memeriksa kepemilikan data dan status reservasi.
  - `ReservationPolicy::view` → pemilik atau staf.
  - `ReservationPolicy::update` → hanya pemilik dan status `PENDING`.
  - `ReservationPolicy::cancel` → pemilik/staf dan status masih dapat dibatalkan (`PENDING`/`APPROVED`).
  - `ReservationPolicy::updateStatus` → hanya staf.
  - `RoomPolicy::create/update/delete` → hanya admin.

Matriks akses:

| Aksi | ADMIN | PETUGAS | MAHASISWA |
| --- | :---: | :---: | :---: |
| Register/Login | publik | publik | publik |
| Logout/Me | ya | ya | ya |
| Lihat ruangan | ya | ya | ya |
| CRUD ruangan | ya | tidak | tidak |
| Buat reservasi | ya | ya | ya |
| Lihat reservasi sendiri | ya | ya | ya |
| Lihat reservasi orang lain | ya | ya | tidak |
| Lihat semua reservasi | ya | ya | tidak |
| Ubah reservasi sendiri (PENDING) | ya | ya | ya |
| Setujui/tolak reservasi | ya | ya | tidak |
| Batalkan reservasi sendiri | ya | ya | ya |

## 11. Validasi dan Algoritma Cek Bentrok

### Validasi utama

- `name`, `email`, `password` wajib; email valid dan unik; password minimal 8 karakter.
- Nama ruangan, lokasi, dan kapasitas wajib; kapasitas bilangan bulat positif (`min:1`).
- `purpose`, `start_time`, dan `end_time` wajib.
- `end_time` harus setelah `start_time` (`after:start_time`).
- Reservasi ditolak dengan **422** jika ruangan `is_available = false`.
- Reservasi ditolak dengan **409** jika jadwal bentrok.
- Perubahan reservasi ditolak dengan **409** jika status bukan `PENDING`.
- Perubahan status menjadi `REJECTED` wajib menyertakan `rejection_reason` (422 jika kosong).
- Hanya pemilik yang boleh mengubah reservasi miliknya (403 jika bukan pemilik).
- Error validasi dikembalikan dengan format `success: false`, `message: "Validasi gagal"`, dan objek `errors`.

### Algoritma bentrok jadwal

Dua interval dianggap bentrok jika:

```text
start_time_baru < end_time_lama
DAN
end_time_baru > start_time_lama
```

Query yang dijalankan `ReservationService::hasScheduleConflict()`:

```sql
SELECT EXISTS (
    SELECT 1 FROM reservations
    WHERE room_id = :room_id
      AND status IN ('PENDING', 'APPROVED')
      AND start_time < :new_end_time
      AND end_time > :new_start_time
      AND id <> :ignored_reservation_id
);
```

Catatan:

- `PENDING` dan `APPROVED` dianggap menempati jadwal.
- `REJECTED` dan `CANCELLED` tidak menghalangi reservasi baru.
- Jadwal yang bersambung (reservasi lama selesai 11:00, reservasi baru mulai 11:00) **tidak** dianggap bentrok.
- Saat update, ID reservasi yang sedang diubah dikecualikan agar tidak bentrok dengan dirinya sendiri.
- Operasi create/update/status dibungkus `DB::transaction()` dan menggunakan `lockForUpdate()` untuk mengurangi race condition.

## 12. Daftar Endpoint

Base URL: `http://127.0.0.1:8000/api`

| Method | Endpoint | Akses | Deskripsi |
| --- | --- | --- | --- |
| POST | `/register` | Publik | Registrasi user baru, role selalu `MAHASISWA` |
| POST | `/login` | Publik | Login dan dapatkan token Sanctum |
| POST | `/logout` | Semua role | Cabut token yang sedang aktif |
| GET | `/me` | Semua role | Profil user yang sedang login |
| GET | `/rooms` | Semua role | Daftar ruangan |
| GET | `/rooms/{room}` | Semua role | Detail ruangan |
| POST | `/rooms` | ADMIN | Buat ruangan |
| PUT | `/rooms/{room}` | ADMIN | Ubah ruangan |
| DELETE | `/rooms/{room}` | ADMIN | Hapus ruangan (ditolak 409 jika masih ada reservasi) |
| POST | `/reservations` | Semua role | Ajukan reservasi |
| GET | `/reservations/my` | Semua role | Reservasi milik sendiri |
| GET | `/reservations/{reservation}` | Pemilik / PETUGAS / ADMIN | Detail reservasi |
| PUT | `/reservations/{reservation}` | Pemilik (status PENDING) | Ubah reservasi |
| PATCH | `/reservations/{reservation}/cancel` | Pemilik / staf | Batalkan reservasi |
| GET | `/reservations` | PETUGAS / ADMIN | Semua reservasi |
| PATCH | `/reservations/{reservation}/status` | PETUGAS / ADMIN | Setujui atau tolak reservasi |

## 13. Contoh Request dan Response

### Register

```bash
curl -X POST http://127.0.0.1:8000/api/register \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Budi Santoso",
    "email": "budi@kampus.test",
    "password": "Password123!"
  }'
```

```json
{
  "success": true,
  "message": "Registrasi berhasil.",
  "data": {
    "id": 4,
    "name": "Budi Santoso",
    "email": "budi@kampus.test",
    "role": "MAHASISWA",
    "created_at": "2026-12-03T08:09:42.000000Z",
    "updated_at": "2026-12-03T08:09:42.000000Z"
  }
}
```

### Login

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"mahasiswa@kampus.test","password":"Mahasiswa123!"}'
```

```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "user": {
      "id": 3,
      "name": "Mahasiswa Kampus",
      "email": "mahasiswa@kampus.test",
      "role": "MAHASISWA"
    },
    "token": "1|contohTokenSanctum",
    "token_type": "Bearer"
  }
}
```

### Buat reservasi

```bash
curl -X POST http://127.0.0.1:8000/api/reservations \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer TOKEN_MAHASISWA" \
  -d '{
    "room_id": 1,
    "purpose": "Rapat organisasi mahasiswa",
    "start_time": "2027-02-01 09:00:00",
    "end_time": "2027-02-01 11:00:00"
  }'
```

```json
{
  "success": true,
  "message": "Reservasi berhasil diajukan.",
  "data": {
    "id": 1,
    "user_id": 3,
    "room_id": 1,
    "purpose": "Rapat organisasi mahasiswa",
    "start_time": "2027-02-01T09:00:00.000000Z",
    "end_time": "2027-02-01T11:00:00.000000Z",
    "status": "PENDING",
    "rejection_reason": null,
    "room": {
      "id": 1,
      "name": "Ruang Rapat A",
      "location": "Gedung A Lantai 2",
      "capacity": 20,
      "facilities": ["Proyektor", "AC", "Whiteboard", "Wi-Fi"],
      "is_available": true
    }
  }
}
```

### Jadwal bentrok (409)

```json
{
  "success": false,
  "message": "Ruangan sudah memiliki reservasi pada rentang waktu tersebut."
}
```

### Validasi gagal (422)

```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password field is required."]
  }
}
```

### Setujui reservasi (PETUGAS/ADMIN)

```bash
curl -X PATCH http://127.0.0.1:8000/api/reservations/1/status \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer TOKEN_PETUGAS" \
  -d '{"status":"APPROVED"}'
```

### Batalkan reservasi (pemilik)

```bash
curl -X PATCH http://127.0.0.1:8000/api/reservations/1/cancel \
  -H "Accept: application/json" \
  -H "Authorization: Bearer TOKEN_MAHASISWA"
```

### Tanpa token (401)

```json
{
  "success": false,
  "message": "Token tidak valid atau tidak ditemukan. Silakan login terlebih dahulu."
}
```

### Kode status yang digunakan

| Status | Penggunaan |
| --- | --- |
| 200 | Request berhasil (get/update/delete/cancel/status) |
| 201 | Resource berhasil dibuat (register, room, reservation) |
| 400 | Request tidak valid pada level HTTP |
| 401 | Token tidak ada/tidak valid, kredensial login salah |
| 403 | Role atau kepemilikan data tidak mengizinkan aksi |
| 404 | Endpoint atau data tidak ditemukan |
| 409 | Bentrok jadwal, status tidak dapat diubah, ruangan masih dipakai |
| 422 | Validasi gagal atau aturan bisnis input tidak terpenuhi |
| 500 | Kesalahan server |

## 14. Penjelasan Testing

Project menggunakan **PHPUnit** dengan class test biasa. Seluruh test dijalankan dengan database SQLite in-memory (`phpunit.xml`) dan `RefreshDatabase`, sehingga tidak mengotori database utama.

### Unit test — `tests/Unit/ReservationServiceTest.php`

1. `test_it_detects_conflicting_schedules`
   - Membuat reservasi lama 09:00–11:00.
   - Memastikan rentang 10:00–12:00 terdeteksi bentrok.
   - Memastikan rentang 11:00–13:00 tidak bentrok (jadwal bersambung).
2. `test_it_creates_a_reservation_when_the_schedule_does_not_conflict`
   - Memastikan `ReservationService::create()` berhasil membuat reservasi pada jadwal kosong dengan status `PENDING`.

### Integration/feature test

`tests/Feature/AuthTest.php`

1. Register berhasil dan role dipaksa `MAHASISWA` walau request mengirim `role: ADMIN`.
2. Login berhasil menghasilkan token Sanctum dan token dapat dipakai untuk `/api/me`.
3. Endpoint privat tanpa token mengembalikan **401**.

`tests/Feature/RoomTest.php`

4. Admin berhasil melakukan create, update, dan delete ruangan.
5. Mahasiswa tidak boleh membuat ruangan (**403**).
6. Kapasitas ruangan harus positif (**422**).

`tests/Feature/ReservationTest.php`

7. Mahasiswa berhasil membuat reservasi.
8. Reservasi dengan jadwal bentrok mengembalikan **409**.
9. Mahasiswa tidak dapat mengubah reservasi mahasiswa lain (**403**).
10. Petugas berhasil menyetujui reservasi.
11. Mahasiswa dapat membatalkan reservasi miliknya.
12. Penolakan tanpa `rejection_reason` mengembalikan **422**.
13. Reservasi pada ruangan yang tidak tersedia mengembalikan **422**.

Hasil terakhir:

```text
Tests: 17 passed (72 assertions)
```

## 15. Checklist Syarat Tugas

- [x] **Autentikasi** — register, login, logout, me, token Sanctum, endpoint privat dilindungi `auth:sanctum`.
- [x] **Otorisasi** — middleware `role` + Laravel Policy untuk ruangan dan reservasi.
- [x] **CRUD** — CRUD ruangan oleh admin dan siklus reservasi (create, read, update, cancel, approve/reject).
- [x] **Validasi** — Form Request, validasi lintas field, ketersediaan ruangan, dan konflik jadwal.
- [x] **Integration Testing** — pengujian endpoint auth, room, dan reservation.
- [x] **Unit Testing** — pengujian logika konflik jadwal dan pembuatan reservasi pada service.

## 16. Langkah Push ke GitHub Publik

```bash
# Dari folder project
git init
git add .
git commit -m "feat: REST API reservasi ruangan kampus"

# Pastikan .env dan database.sqlite tidak ikut
git status
git check-ignore .env database/database.sqlite

# Buat repository publik baru di GitHub, lalu:
git branch -M main
git remote add origin https://github.com/USERNAME/api-reservasi-ruangan-kampus.git
git push -u origin main
```

Sebelum push, pastikan repository tidak berisi `.env`, token, atau file database lokal. File `.env.example` aman untuk di-commit.
