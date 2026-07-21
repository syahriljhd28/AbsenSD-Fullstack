# Ringkasan Perubahan

## Database
- Nama database diubah ke `db_absensd` (config/database.php dan .env)

## Android - Package Name
- Package lama: `com.absensi.guru`
- Package baru: `com.absensd.app`
- Semua file .kt, AndroidManifest.xml, dan build.gradle sudah diperbarui
- Nama aplikasi: **AbsenSD**

## Perbaikan Bug & Fitur

### Android
1. **RetrofitClient.getFileUrl** — Diperbaiki agar path `bukti_izin/namafile.jpg` menghasilkan URL yang benar menggunakan `/storage/` (bukan `/api/lampiran/`)
2. **HomeWaliActivity** — Ditambahkan tombol **Edit Profil Saya** di header, membuka dialog dengan field Nama, Email, dan Password baru
3. **dialog_edit_profil.xml** — Layout baru untuk dialog edit profil wali
4. **AbsenMassalAdapter** — Diperbaiki fitur "Lihat Berkas": tombol Lihat Berkas di dialog pengajuan wali hanya muncul jika ada buktiPath; tombol "Setuju & Catat" langsung mencatat izin sesuai jenis dari wali

### Laravel
5. **IzinController@indexGuru** — Status filter diperbaiki dari `'pending'` menjadi `'menunggu'` agar konsisten dengan data yang disimpan wali
6. **api.php — Admin Rekap PDF** — Route `admin/rekap/pdf` diperbaiki (sebelumnya pakai `Route::dispatch` yang tidak berfungsi, sekarang logika PDF langsung di dalam route)
7. **api.php — Lampiran** — Route `/lampiran/{path}` diperbaiki untuk mendukung path berlapis (`bukti_izin/xxx.jpg`) dengan fallback ke storage symlink dan public path, beserta MIME type yang benar
8. **WaliWebController@register** — Method register yang kosong diisi dengan logika lengkap (buat user + hubungkan anak via NIS jika ada)

## Catatan Deploy
- Jalankan `php artisan storage:link` agar file upload bisa diakses via `/storage/`
- Jalankan `php artisan migrate` setelah DB `db_absensd` dibuat
- Update `BASE_URL` di `RetrofitClient.kt` sesuai IP server
