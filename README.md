# AbsenSD - Sistem Presensi Siswa SD Berbasis QR Code

AbsenSD adalah solusi digital untuk manajemen presensi siswa di Sekolah Dasar. Proyek ini terdiri dari aplikasi Mobile (Android) untuk Guru, Wali Murid, dan Siswa, serta Backend (Web) sebagai pusat manajemen data dan API.

## 🚀 Fitur Utama
- **Presensi QR Code**: Mempercepat proses absensi di kelas.
- **Manajemen Izin**: Wali murid dapat mengirimkan bukti izin (sakit/keperluan) langsung dari aplikasi.
- **Rekap Otomatis**: Laporan presensi harian dan bulanan dalam format PDF/Excel.
- **Notifikasi Real-time**: Pemberitahuan ke wali murid saat siswa telah melakukan absensi.
- **Manajemen Profil**: Guru dan Wali Murid dapat memperbarui informasi akun secara mandiri.

## 🛠️ Teknologi yang Digunakan

### Mobile (Android)
- **Bahasa**: Kotlin
- **Networking**: Retrofit & OkHttp
- **Architecture**: MVVM (Model-View-ViewModel)
- **Scanning**: Google ML Kit Barcode Scanning
- **UI Components**: Material Design, ViewBinding

### Web Backend
- **Framework**: Laravel 10
- **Database**: MySQL
- **API**: RESTful API
- **Export**: Maatwebsite Excel & DomPDF

## 📂 Struktur Proyek
- `/absensi_android`: Source code aplikasi Android.
- `/absensi_final`: Source code backend Laravel.
- `PERUBAHAN.md`: Catatan pembaruan dan perbaikan bug terbaru.

## ⚙️ Cara Instalasi

### Backend (Laravel)
1. Masuk ke folder `absensi_final`.
2. Jalankan `composer install`.
3. Salin `.env.example` menjadi `.env` dan sesuaikan konfigurasi database.
4. Jalankan `php artisan migrate`.
5. Jalankan `php artisan storage:link` untuk akses file lampiran.
6. Jalankan `php artisan serve`.

### Mobile (Android)
1. Buka folder `absensi_android` menggunakan Android Studio.
2. Pastikan file `google-services.json` sudah tersedia di folder `app/` (jika menggunakan Firebase).
3. Sesuaikan `BASE_URL` di file `RetrofitClient.kt` dengan alamat IP server Anda.
4. Build dan jalankan aplikasi.

---
**Dibuat untuk tujuan Portofolio Magang dan Profesional.**
