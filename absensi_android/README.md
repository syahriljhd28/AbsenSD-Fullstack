# AbsensiSd — Android App (Guru & Wali Murid)

## Satu App, Dua Role
Aplikasi ini dipakai oleh DUA jenis pengguna:
- **Guru** → Login → Pilih Kelas → Scan QR siswa → Input Izin/Sakit → Lihat Rekap
- **Wali Murid** → Login → Lihat riwayat absen anak → Terima notifikasi FCM

Login otomatis mengarahkan ke halaman yang sesuai berdasarkan role.

## Akun Default (setelah seeder)
| Role | Email | Password |
|------|-------|----------|
| Guru | guru@sekolah.com | password |
| Wali | wali1@gmail.com | password |

## Alur Guru
1. Login → masuk PilihKelasActivity
2. Pilih kelas → tap Mulai Scan
3. Kamera aktif → arahkan ke kartu QR siswa
4. Konfirmasi hadir muncul (nama + status + jam)
5. FCM terkirim ke HP wali murid
6. Tap Izin/Sakit untuk input manual
7. Tap Rekap untuk lihat daftar hadir hari ini

## Alur Wali Murid
1. Login → masuk WaliActivity
2. Lihat riwayat kehadiran anak per hari
3. Terima push notification tiap kali anak scan absen

## Setup
1. Buka folder ini di Android Studio
2. Edit BASE_URL di `network/RetrofitClient.kt`:
   - Emulator: `http://10.0.2.2:8000/api/`
   - HP Fisik: `http://IP_WIFI_KOMPUTER:8000/api/`
3. Taruh `google-services.json` dari Firebase Console di folder `app/`
4. Sync Gradle → Run

## Struktur
```
ui/
  login/    → LoginActivity (Guru & Wali masuk sini)
  kelas/    → PilihKelasActivity
  scan/     → ScanActivity (CameraX + MLKit)
  rekap/    → RekapActivity
  wali/     → WaliActivity + WaliAdapter
network/    → ApiService, RetrofitClient
data/       → Models
utils/      → SessionManager, FirebaseService
```
