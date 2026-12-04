# Dokumentasi API — Reservasi Ruangan Kampus

Base URL:

```text
http://127.0.0.1:8000/api
```

Seluruh response menggunakan JSON. Kirim header berikut pada setiap request:

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>   # untuk endpoint privat
```

## Format Response

Sukses:

```json
{
  "success": true,
  "message": "Pesan respons",
  "data": {}
}
```

Error validasi:

```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "field": ["Pesan error"]
  }
}
```

Error lainnya:

```json
{
  "success": false,
  "message": "Pesan error"
}
```

## Autentikasi

| Method | Endpoint | Akses | Body |
| --- | --- | --- | --- |
| POST | `/register` | Publik | `name`, `email`, `password` |
| POST | `/login` | Publik | `email`, `password` |
| POST | `/logout` | Bearer token | — |
| GET | `/me` | Bearer token | — |

- Register selalu membuat role `MAHASISWA`; field `role` diabaikan.
- Login mengembalikan `data.token` dan `data.token_type` (`Bearer`).
- Logout mencabut token yang sedang digunakan.

Contoh login:

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"mahasiswa@kampus.test","password":"Mahasiswa123!"}'
```

## Role

| Role | Kemampuan utama |
| --- | --- |
| `MAHASISWA` | Reservasi sendiri, lihat/ubah saat `PENDING`, batalkan |
| `PETUGAS` | Semua kemampuan mahasiswa + lihat semua reservasi + approve/reject |
| `ADMIN` | Semua kemampuan petugas + CRUD ruangan |

## Ruangan

| Method | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| GET | `/rooms` | Semua role | Daftar ruangan |
| GET | `/rooms/{room}` | Semua role | Detail ruangan |
| POST | `/rooms` | ADMIN | Buat ruangan |
| PUT | `/rooms/{room}` | ADMIN | Ubah ruangan |
| DELETE | `/rooms/{room}` | ADMIN | Hapus ruangan |

Body create/update ruangan:

```json
{
  "name": "Ruang Sidang",
  "location": "Gedung C Lantai 3",
  "capacity": 25,
  "facilities": ["Proyektor", "AC", "Whiteboard"],
  "is_available": true
}
```

Aturan:

- `name`, `location`, `capacity` wajib.
- `capacity` bilangan bulat minimal 1.
- `facilities` berupa array string (opsional).
- `is_available` boolean (opsional, default `true`).
- Delete mengembalikan **409** jika ruangan masih memiliki reservasi.

## Reservasi

| Method | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| POST | `/reservations` | Semua role | Ajukan reservasi |
| GET | `/reservations/my` | Semua role | Reservasi milik sendiri |
| GET | `/reservations/{reservation}` | Pemilik / PETUGAS / ADMIN | Detail reservasi |
| PUT | `/reservations/{reservation}` | Pemilik, status `PENDING` | Ubah reservasi |
| PATCH | `/reservations/{reservation}/cancel` | Pemilik / staf | Batalkan reservasi |
| GET | `/reservations` | PETUGAS / ADMIN | Semua reservasi |
| PATCH | `/reservations/{reservation}/status` | PETUGAS / ADMIN | Approve/reject |

Body create reservasi:

```json
{
  "room_id": 1,
  "purpose": "Rapat organisasi mahasiswa",
  "start_time": "2027-02-01 09:00:00",
  "end_time": "2027-02-01 11:00:00"
}
```

Body update reservasi (partial diperbolehkan):

```json
{
  "purpose": "Rapat divisi",
  "start_time": "2027-02-01 13:00:00",
  "end_time": "2027-02-01 15:00:00"
}
```

Approve:

```json
{ "status": "APPROVED" }
```

Reject (alasan wajib):

```json
{
  "status": "REJECTED",
  "rejection_reason": "Ruangan dipakai untuk kegiatan rektorat."
}
```

Aturan:

- `start_time` harus lebih awal dari `end_time`.
- Ruangan dengan `is_available = false` tidak dapat direservasi (**422**).
- Bentrok jadwal dengan reservasi `PENDING`/`APPROVED` pada ruangan yang sama menghasilkan **409**.
- Hanya pemilik yang boleh mengubah reservasi; status harus `PENDING` (**403/409**).
- Pembatalan mengubah status menjadi `CANCELLED`.
- Status akhir `REJECTED` wajib memiliki `rejection_reason` (**422**).
- Hanya reservasi `PENDING` yang dapat di-approve/reject.

## Algoritma Bentrok

```text
start_time_baru < end_time_lama
DAN
end_time_baru > start_time_lama
```

Query:

```sql
SELECT EXISTS (
    SELECT 1 FROM reservations
    WHERE room_id = :room_id
      AND status IN ('PENDING', 'APPROVED')
      AND start_time < :new_end_time
      AND end_time > :new_start_time
      AND id <> :ignored_id
);
```

Jadwal bersambung (contoh lama selesai 11:00, baru mulai 11:00) tidak dianggap bentrok.

## HTTP Status

| Status | Arti |
| --- | --- |
| 200 | Berhasil |
| 201 | Berhasil membuat data |
| 400 | Request tidak valid |
| 401 | Belum login / token tidak valid |
| 403 | Role atau kepemilikan tidak diizinkan |
| 404 | Data/endpoint tidak ditemukan |
| 409 | Bentrok jadwal / status tidak valid / ruangan masih dipakai |
| 422 | Validasi gagal atau aturan bisnis input gagal |
| 500 | Kesalahan server |

## Akun Demo

| Role | Email | Password |
| --- | --- | --- |
| ADMIN | `admin@kampus.test` | `Admin123!` |
| PETUGAS | `petugas@kampus.test` | `Petugas123!` |
| MAHASISWA | `mahasiswa@kampus.test` | `Mahasiswa123!` |

Reset database dan isi ulang data demo:

```bash
composer run db:reset
```
