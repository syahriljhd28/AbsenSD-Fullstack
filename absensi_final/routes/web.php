<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\Web\GuruWebController;
use App\Http\Controllers\Web\WaliWebController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// Root redirect sesuai role
Route::get('/', function () {
 if (!Auth::check()) return redirect()->route('login');
 return match(Auth::user()->role) {
 'admin' => redirect()->route('admin.dashboard'),
 'guru' => redirect()->route('guru.home'),
 'ortu' => redirect()->route('wali.home'),
 default => redirect()->route('login'),
 };
});

Route::get('/dashboard', function () {
 if (!Auth::check()) return redirect()->route('login');
 return match(Auth::user()->role) {
 'admin' => redirect()->route('admin.dashboard'),
 'guru' => redirect()->route('guru.home'),
 'ortu' => redirect()->route('wali.home'),
 default => redirect()->route('login'),
 };
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
 Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
 Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
 Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ===== ADMIN =====
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
 Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
 Route::get('/siswa', [AdminController::class, 'siswaIndex'])->name('siswa.index');
 Route::post('/siswa', [SiswaController::class, 'store'])->name('siswa.store');
 Route::patch('/siswa/{id}/status', [AdminController::class, 'editStatus'])->name('siswa.status');
 Route::patch('/siswa/{id}/wali', [AdminController::class, 'hubungWali'])->name('siswa.wali');
 Route::post('/siswa/naik-kelas', [SiswaController::class, 'naikKelas'])->name('siswa.naik-kelas');
 Route::post('/siswa/import-excel', [SiswaController::class, 'importExcel'])->name('siswa.import-excel');
 Route::post('/siswa/{id}/upload-foto', [SiswaController::class, 'uploadFoto'])->name('siswa.upload-foto');
 Route::get('/siswa/cetak/{id}', [SiswaController::class, 'cetakKartu'])->name('siswa.cetak');
 Route::get('/siswa/{id}/riwayat', [AdminController::class, 'riwayatSiswa'])->name('siswa.riwayat');
 Route::get('/guru', [GuruController::class, 'index'])->name('guru.index');
 Route::post('/guru', [GuruController::class, 'store'])->name('guru.store');
 Route::patch('/guru/{id}', [GuruController::class, 'update'])->name('guru.update');
 Route::post('/guru/{id}/upload-foto', [GuruController::class, 'uploadFoto'])->name('guru.upload-foto');
 Route::delete('/guru/{id}', [GuruController::class, 'destroy'])->name('guru.destroy');
 Route::get('/rekap', [AdminController::class, 'rekapIndex'])->name('rekap.index');
 Route::get('/rekap/pdf', [AdminController::class, 'rekapPdf'])->name('rekap.pdf');
 Route::get('/rekap/excel', [AdminController::class, 'rekapExcel'])->name('rekap.excel');
 Route::get('/rekap/csv', [AdminController::class, 'rekapCsv'])->name('rekap.csv');

 // Pengaturan Kepsek
 Route::post('/settings/kepsek', function(\Illuminate\Http\Request $request) {
     \DB::table('settings')->where('key', 'nama_kepsek')->update(['value' => $request->nama_kepsek]);
     \DB::table('settings')->where('key', 'nip_kepsek')->update(['value' => $request->nip_kepsek]);
     return redirect()->back()->with('success', 'Data Kepala Sekolah berhasil diperbarui');
 })->name('settings.update-kepsek');
});

// ===== GURU (Web) =====
Route::middleware(['auth', 'role:guru'])->prefix('guru')->name('guru.')->group(function () {
 Route::get('/home', [GuruWebController::class, 'home'])->name('home');
 Route::get('/scan', [GuruWebController::class, 'scan'])->name('scan');
 Route::get('/rekap', [GuruWebController::class, 'rekap'])->name('rekap');
 Route::get('/rekap/pdf-export', [GuruWebController::class, 'exportPdf'])->name('rekap.pdf-export');
 Route::get('/absen-manual', [GuruWebController::class, 'absenManual'])->name('absen-manual');
 Route::post('/absen-manual', [GuruWebController::class, 'simpanManual'])->name('absen-manual.simpan');
 Route::get('/persetujuan', [GuruWebController::class, 'persetujuan'])->name('persetujuan');
 Route::post('/persetujuan/{id}', [GuruWebController::class, 'konfirmasiIzin'])->name('persetujuan.konfirmasi');
});

// ===== WALI MURID (Web) =====
Route::middleware(['auth', 'role:ortu'])->prefix('wali')->name('wali.')->group(function () {
 Route::get('/home', [WaliWebController::class, 'home'])->name('home');
 Route::post('/profil/update', [WaliWebController::class, 'updateProfil'])->name('profil.update');
 Route::get('/riwayat/{siswa_id}', [WaliWebController::class, 'riwayat'])->name('riwayat');
 Route::get('/ajukan-izin/{siswa_id}', [WaliWebController::class, 'formAjukanIzin'])->name('ajukan-izin.form');
 Route::post('/ajukan-izin', [WaliWebController::class, 'ajukanIzin'])->name('ajukan-izin.simpan');
 Route::get('/siswa/{id}/cetak', [SiswaController::class, 'cetakKartu'])->name('siswa.cetak');
});

// Register wali murid via web
Route::get('/daftar-wali', [WaliWebController::class, 'showRegister'])->name('wali.register.form')->middleware('guest');
Route::post('/daftar-wali', [WaliWebController::class, 'register'])->name('wali.register')->middleware('guest');

// Download App Page
Route::get('/download-app', function () {
    return view('download');
})->name('download.app');

require __DIR__.'/auth.php';
