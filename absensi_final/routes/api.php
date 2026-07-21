<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PresensiController;
use App\Http\Controllers\Api\IzinController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\KelasController;
use App\Models\Siswa;
use App\Models\User;
use App\Models\Presensi;
use App\Models\Izin;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Hash;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

// ===== PUBLIC =====
Route::post('/login', [AuthApiController::class, 'login']);
Route::post('/register/wali', [AuthApiController::class, 'registerWali']);
Route::post('/forgot-password', function(Request $r) {
    $r->validate(['email' => 'required|email']);
    $user = User::where('email', $r->email)->first();
    if (!$user) return response()->json(['success' => false, 'message' => 'Email tidak terdaftar.'], 404);
    return response()->json(['success' => true, 'message' => 'Link reset password (simulasi) berhasil dikirim.']);
});

// Servis file lampiran izin (fallback jika storage:link belum dibuat)
Route::get('/lampiran/{path}', function($path) {
    // 1. Coba dari storage/app/public/ (via Storage::disk('public'))
    $storagePath = storage_path('app/public/' . $path);
    if (file_exists($storagePath)) {
        $mime = mime_content_type($storagePath) ?: 'application/octet-stream';
        return response()->file($storagePath, ['Content-Type' => $mime]);
    }
    // 2. Coba dari public/storage/ (symlink)
    $publicStorage = public_path('storage/' . $path);
    if (file_exists($publicStorage)) {
        $mime = mime_content_type($publicStorage) ?: 'application/octet-stream';
        return response()->file($publicStorage, ['Content-Type' => $mime]);
    }
    // 3. Coba langsung dari public/
    $publicPath = public_path($path);
    if (file_exists($publicPath)) {
        $mime = mime_content_type($publicPath) ?: 'application/octet-stream';
        return response()->file($publicPath, ['Content-Type' => $mime]);
    }
    return response()->json(['error' => 'File tidak ditemukan', 'path' => $path], 404);
})->where('path', '.*');

// ===== PROTECTED (SANCTUM) =====
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn(Request $r) => $r->user());
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::post('/update-fcm-token', function (Request $request) {
        $request->validate(['fcm_token' => 'required']);
        $request->user()->update(['fcm_token' => $request->fcm_token]);
        return response()->json(['message' => 'FCM Token updated']);
    });

    // Edit Profil Sendiri (Semua Role)
    Route::post('/user/update', function (Request $r) {
        $user = $r->user();
        $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|min:8'
        ]);

        $data = ['name' => $r->name, 'email' => $r->email];
        if ($r->filled('password')) {
            $data['password'] = bcrypt($r->password);
        }
        $user->update($data);
        return response()->json(['success' => true, 'message' => 'Profil berhasil diperbarui', 'user' => $user]);
    });

    // ===== GURU & ADMIN COMMON =====
    Route::get('/kelas', [KelasController::class, 'index']);
    Route::get('/siswa', [KelasController::class, 'siswaByKelas']);
    Route::post('/presensi', [PresensiController::class, 'store']);
    Route::get('/presensi/hari-ini', [PresensiController::class, 'hariIni']);
    Route::post('/izin', [IzinController::class, 'store']);
    Route::post('/presensi/massal', [PresensiController::class, 'absenMassal']);
    Route::get('/pengajuan-izin', [IzinController::class, 'indexGuru']); // Menunggu konfirmasi
    Route::post('/pengajuan-izin/{id}/konfirmasi', [IzinController::class, 'konfirmasi']);

    // Export Rekap PDF (UTAMA UNTUK ANDROID)
    Route::get('/rekap/pdf', function(Request $r) {
        $tanggal = $r->tanggal ?? Carbon::today()->toDateString();
        $kelas = $r->kelas;
        $carbonDate = Carbon::parse($tanggal);
        $daysInMonth = $carbonDate->daysInMonth;

        $siswas = Siswa::where('status', 'Aktif')
            ->when($kelas, fn($q) => $q->where('kelas', $kelas))
            ->orderBy('nama')->get();

        $waliKelas = User::where('role', 'guru')
            ->whereHas('presensis', function($q) use ($kelas) {
                $q->whereHas('siswa', fn($sq) => $sq->where('kelas', $kelas));
            })->first();

        $dataRekap = [];
        $startDate = $carbonDate->copy()->startOfMonth();
        $endDate = $carbonDate->copy()->endOfMonth();

        foreach ($siswas as $siswa) {
            $presensiBulanIni = Presensi::where('siswa_id', $siswa->id)
                ->whereBetween('created_at', [$startDate->startOfDay(), $endDate->copy()->endOfMonth()->endOfDay()])
                ->get();
            $izinBulanIni = Izin::where('siswa_id', $siswa->id)
                ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
                ->where(function($q) {
                    $q->where('status_pengajuan', 'disetujui')
                      ->orWhereNull('status_pengajuan');
                })
                ->get();

            $absensi = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $curr = $carbonDate->copy()->day($d)->toDateString();
                $p = $presensiBulanIni->filter(fn($item) => Carbon::parse($item->created_at)->toDateString() == $curr)->first();
                $i = $izinBulanIni->filter(fn($item) => $item->tanggal->toDateString() == $curr)->first();
                if ($p) $absensi[$d] = 'H';
                elseif ($i) $absensi[$d] = ($i->jenis == 'Sakit' ? 'S' : 'I');
                else $absensi[$d] = (Carbon::parse($curr)->isPast() && !Carbon::parse($curr)->isToday() ? 'A' : '');
            }

            $dataRekap[] = [
                'siswa' => $siswa,
                'absensi' => $absensi,
                'total' => [
                    'H' => count(array_filter($absensi, fn($v) => $v == 'H')),
                    'S' => count(array_filter($absensi, fn($v) => $v == 'S')),
                    'I' => count(array_filter($absensi, fn($v) => $v == 'I')),
                    'A' => count(array_filter($absensi, fn($v) => $v == 'A')),
                ]
            ];
        }

        $pdf = Pdf::loadView('admin.rekap.pdf_grid', [
            'data' => $dataRekap,
            'tanggal' => $tanggal,
            'kelas' => $kelas,
            'daysInMonth' => $daysInMonth,
            'monthName' => $carbonDate->isoFormat('MMMM Y'),
            'waliKelas' => $waliKelas
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Rekap_Absen_'.$tanggal.'.pdf');
    });

    Route::get('/rekap/csv', function(Request $r) {
        return response()->json(['message' => 'Gunakan PDF untuk format terbaru'], 200);
    });

    // ===== ADMIN ONLY =====
    Route::middleware('can:isAdmin')->group(function() {
        Route::get('/admin/dashboard', function(Request $r) {
            $totalSiswa = Siswa::where('status','Aktif')->count();
            $hadirHariIni = Presensi::whereDate('created_at', Carbon::today())->count();
            $izinHariIni = Izin::where('tanggal', Carbon::today()->toDateString())->count();
            return response()->json(compact('totalSiswa','hadirHariIni','izinHariIni'));
        });

        Route::get('/admin/siswa', fn() => response()->json(['success' => true, 'data' => Siswa::with('parent')->orderBy('kelas')->get()]));
        Route::get('/admin/guru', fn() => response()->json(['success' => true, 'data' => User::where('role','guru')->get()]));
        Route::get('/admin/wali', fn() => response()->json(['success' => true, 'data' => User::where('role','ortu')->get()]));

        // Admin: Rekap
        Route::get('/admin/rekap', function(Request $r) {
            $tanggal = $r->tanggal ?? Carbon::today()->toDateString();
            $presensi = Presensi::with('siswa')->whereDate('created_at', $tanggal)->get();
            $izin = Izin::with('siswa')->where('tanggal', $tanggal)->get();

            // Tambahkan rekap per kelas
            $rekapPerKelas = collect(range(1, 6))->map(function ($i) use ($tanggal) {
                $total = Siswa::where('kelas', $i)->where('status', 'Aktif')->count();
                $hadir = Presensi::whereDate('created_at', $tanggal)
                    ->whereHas('siswa', fn($q) => $q->where('kelas', $i))->count();
                $izin = Izin::where('tanggal', $tanggal)
                    ->whereHas('siswa', fn($q) => $q->where('kelas', $i))->count();
                return [
                    'kelas' => $i,
                    'total' => $total,
                    'hadir' => $hadir,
                    'izin' => $izin,
                    'persen' => $total > 0 ? round(($hadir + $izin) / $total * 100) : 0
                ];
            })->filter(fn($r) => $r['total'] > 0)->values();

            return response()->json([
                'success' => true,
                'presensis' => $presensi,
                'izins' => $izin,
                'rekapPerKelas' => $rekapPerKelas
            ]);
        });

        // Admin: CRUD Guru
        Route::post('/admin/guru', function(Request $r) {
            $r->validate(['name' => 'required', 'email' => 'required|email|unique:users', 'password' => 'required|min:8']);
            User::create(['name' => $r->name, 'email' => $r->email, 'password' => bcrypt($r->password), 'role' => 'guru']);
            return response()->json(['success' => true, 'message' => 'Guru berhasil ditambahkan']);
        });

        Route::post('/admin/guru/{id}/update', function(Request $r, $id) {
            $guru = User::where('id', $id)->where('role', 'guru')->firstOrFail();
            $r->validate(['name' => 'required', 'email' => 'required|email|unique:users,email,' . $id, 'password' => 'nullable|min:8']);
            $data = ['name' => $r->name, 'email' => $r->email, 'nip' => $r->nip];
            if ($r->filled('password')) $data['password'] = bcrypt($r->password);
            $guru->update($data);
            return response()->json(['success' => true, 'message' => 'Akun guru berhasil diperbarui']);
        });

        Route::delete('/admin/guru/{id}', function($id) {
            $guru = User::where('id', $id)->where('role', 'guru')->firstOrFail();
            $guru->delete();
            return response()->json(['success' => true, 'message' => 'Guru dihapus']);
        });

        // Admin: CRUD Siswa
        Route::post('/admin/siswa', function(Request $r) {
            $r->validate(['nis' => 'required|unique:siswas', 'nama' => 'required', 'kelas' => 'required']);

            if (!file_exists(public_path('qrcodes'))) mkdir(public_path('qrcodes'), 0755, true);
            $qr = QrCode::size(300)->margin(0)->format('svg')->generate($r->nis);
            $filename = $r->nis . '.svg';
            file_put_contents(public_path('qrcodes/' . $filename), $qr);

            $parentId = null;
            if ($r->filled('email_wali')) {
                $parent = User::where('email', $r->email_wali)->first();
                if ($parent) $parentId = $parent->id;
            }

            Siswa::create([
                'nis' => $r->nis, 'nama' => $r->nama, 'kelas' => $r->kelas,
                'status' => 'Aktif', 'qr_path' => 'qrcodes/' . $filename,
                'parent_id' => $parentId
            ]);
            return response()->json(['success' => true, 'message' => 'Siswa ditambahkan']);
        });

        Route::post('/admin/siswa/{id}/status', function(Request $r, $id) {
            $r->validate(['status' => 'required']);
            Siswa::findOrFail($id)->update(['status' => $r->status]);
            return response()->json(['success' => true, 'message' => 'Status berhasil diubah']);
        });

        Route::post('/admin/siswa/{id}/wali', function(Request $r, $id) {
            $r->validate(['wali' => 'required']);
            $parent = User::where('role', 'ortu')->where(function($q) use ($r) {
                $q->where('email', $r->wali)->orWhere('name', $r->wali);
            })->first();
            if (!$parent) return response()->json(['success' => false, 'message' => 'Wali tidak ditemukan'], 404);
            Siswa::findOrFail($id)->update(['parent_id' => $parent->id]);
            return response()->json(['success' => true, 'message' => 'Wali dihubungkan']);
        });

        Route::post('/admin/siswa/import', function(Request $r) {
            $r->validate(['siswas' => 'required|array']);
            $berhasil = 0; $gagal = 0; $errors = [];
            foreach ($r->siswas as $s) {
                if (Siswa::where('nis', $s['nis'])->exists()) { $gagal++; $errors[] = "NIS {$s['nis']} duplikat"; continue; }

                $qr = QrCode::size(300)->margin(0)->format('svg')->generate($s['nis']);
                $filename = $s['nis'] . '.svg';
                if (!file_exists(public_path('qrcodes'))) mkdir(public_path('qrcodes'), 0755, true);
                file_put_contents(public_path('qrcodes/' . $filename), $qr);

                Siswa::create([
                    'nis' => $s['nis'], 'nama' => $s['nama'], 'kelas' => $s['kelas'],
                    'status' => 'Aktif', 'qr_path' => 'qrcodes/' . $filename
                ]);
                $berhasil++;
            }
            return response()->json(['success' => true, 'berhasil' => $berhasil, 'gagal' => $gagal, 'errors' => $errors]);
        });

        Route::post('/admin/siswa/naik-kelas', function() {
            Siswa::where('kelas', 6)->where('status', 'Aktif')->update(['status' => 'Lulus']);
            for ($i = 5; $i >= 1; $i--) Siswa::where('kelas', $i)->where('status', 'Aktif')->update(['kelas' => $i + 1]);
            return response()->json(['success' => true, 'message' => 'Naik kelas berhasil']);
        });

        Route::get('/admin/siswa/{id}/riwayat', function($id) {
            $presensi = Presensi::where('siswa_id', $id)->orderBy('created_at', 'desc')->get();
            $izin = Izin::where('siswa_id', $id)->orderBy('tanggal', 'desc')->get();
            return response()->json([
                'success' => true,
                'presensis' => $presensi,
                'izins' => $izin
            ]);
        });

        Route::get('/admin/siswa/{id}/qr', function($id) {
            $siswa = Siswa::findOrFail($id);
            $path = public_path($siswa->qr_path);
            if (!file_exists($path)) {
                $qr = QrCode::size(300)->margin(0)->format('svg')->generate($siswa->nis);
                file_put_contents($path, $qr);
            }
            return response()->file($path);
        });

        Route::get('/admin/rekap/pdf', function(Request $r) {
        $tanggal = $r->tanggal ?? Carbon::today()->toDateString();
        $kelas = $r->kelas;
        $carbonDate = Carbon::parse($tanggal);
        $daysInMonth = $carbonDate->daysInMonth;

        $siswas = Siswa::where('status', 'Aktif')
            ->when($kelas, fn($q) => $q->where('kelas', $kelas))
            ->orderBy('nama')->get();

        $waliKelas = $r->user();

        $dataRekap = [];
        $startDate = $carbonDate->copy()->startOfMonth();
        $endDate = $carbonDate->copy()->endOfMonth();

        foreach ($siswas as $siswa) {
            $presensiBulanIni = Presensi::where('siswa_id', $siswa->id)
                ->whereBetween('created_at', [$startDate->startOfDay(), $endDate->copy()->endOfMonth()->endOfDay()])
                ->get();
            $izinBulanIni = Izin::where('siswa_id', $siswa->id)
                ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
                ->where(function($q) {
                    $q->where('status_pengajuan', 'disetujui')
                      ->orWhereNull('status_pengajuan');
                })
                ->get();

            $absensi = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $curr = $carbonDate->copy()->day($d)->toDateString();
                $p = $presensiBulanIni->filter(fn($item) => Carbon::parse($item->created_at)->toDateString() == $curr)->first();
                $i = $izinBulanIni->filter(fn($item) => $item->tanggal->toDateString() == $curr)->first();
                if ($p) $absensi[$d] = 'H';
                elseif ($i) $absensi[$d] = ($i->jenis == 'Sakit' ? 'S' : 'I');
                else $absensi[$d] = (Carbon::parse($curr)->isPast() && !Carbon::parse($curr)->isToday() ? 'A' : '');
            }

            $dataRekap[] = [
                'siswa' => $siswa,
                'absensi' => $absensi,
                'total' => [
                    'H' => count(array_filter($absensi, fn($v) => $v == 'H')),
                    'S' => count(array_filter($absensi, fn($v) => $v == 'S')),
                    'I' => count(array_filter($absensi, fn($v) => $v == 'I')),
                    'A' => count(array_filter($absensi, fn($v) => $v == 'A')),
                ]
            ];
        }

        $pdf = Pdf::loadView('admin.rekap.pdf_grid', [
            'data' => $dataRekap,
            'tanggal' => $tanggal,
            'kelas' => $kelas,
            'daysInMonth' => $daysInMonth,
            'monthName' => $carbonDate->isoFormat('MMMM Y'),
            'waliKelas' => $waliKelas
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Rekap_Absen_'.$tanggal.'.pdf');
    });
    });

    // ===== WALI ONLY =====
    Route::get('/wali/home', [PresensiController::class, 'homeWali']);
    Route::get('/wali/riwayat', [PresensiController::class, 'riwayatAnak']);
    Route::post('/wali/ajukan-izin', [IzinController::class, 'ajukanWali']);
    Route::post('/wali/upload-bukti/{id}', [IzinController::class, 'uploadBukti']);

    // Route Baru: Download QR untuk Wali (aman & auto-generate)
    Route::get('/wali/siswa/{id}/qr', function(Request $r, $id) {
        $siswa = \App\Models\Siswa::where('id', $id)
            ->where('parent_id', $r->user()->id)
            ->first();

        if (!$siswa) return response()->json(['message' => 'Siswa tidak ditemukan atau bukan anak Anda'], 404);

        $path = public_path($siswa->qr_path);

        // Cek folder qrcodes
        if (!file_exists(public_path('qrcodes'))) {
            mkdir(public_path('qrcodes'), 0755, true);
        }

        // Auto-generate jika file fisik hilang
        if (!file_exists($path)) {
            $qr = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(300)->margin(0)->format('svg')->generate($siswa->nis);
            file_put_contents($path, $qr);
        }

        return response()->file($path);
    });
});
