# Sistem Absensi QR Code — Laravel Backend

## Akun Default (setelah php artisan db:seed)
| Role  | Email              | Password |
|-------|--------------------|----------|
| Admin | admin@sekolah.com  | password |
| Guru  | guru@sekolah.com   | password |
| Guru2 | guru2@sekolah.com  | password |
| Wali1 | wali1@gmail.com    | password |
| Wali2 | wali2@gmail.com    | password |
| Wali3 | wali3@gmail.com    | password |

## Setup Cepat
```bash
composer install
cp .env.example .env
php artisan key:generate
# Edit .env: DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan migrate
php artisan db:seed
php artisan serve
```

## URL Penting
- Admin Dashboard : http://127.0.0.1:8000/admin/dashboard
- Login           : http://127.0.0.1:8000/login
- API Base        : http://127.0.0.1:8000/api/

## Firebase
Ganti `firebase_credentials.json` di root project dengan Service Account JSON dari Firebase Console kamu.

## Struktur API
| Method | Endpoint                    | Keterangan              |
|--------|-----------------------------|-------------------------|
| POST   | /api/login                  | Login guru & wali       |
| POST   | /api/logout                 | Logout                  |
| GET    | /api/kelas                  | Daftar kelas            |
| GET    | /api/siswa?kelas=1          | Siswa per kelas         |
| POST   | /api/presensi               | Scan QR absen           |
| GET    | /api/presensi/hari-ini      | Rekap hari ini          |
| POST   | /api/izin                   | Input izin/sakit        |
| GET    | /api/wali/riwayat           | Riwayat absen anak      |
| POST   | /api/update-fcm-token       | Update token FCM        |
