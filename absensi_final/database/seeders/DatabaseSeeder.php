<?php
namespace Database\Seeders;

use App\Models\User;
use App\Models\Siswa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DatabaseSeeder extends Seeder
{
 public function run(): void
 {
 // ===== AKUN ADMIN =====
 $admin = User::create([
 'name' => 'Admin Sekolah',
 'email' => 'admin@sekolah.com',
 'password' => Hash::make('password'),
 'role' => 'admin',
 ]);

 // ===== AKUN GURU =====
 $guru1 = User::create([
 'name' => 'Budi Santoso',
 'email' => 'guru@sekolah.com',
 'password' => Hash::make('password'),
 'role' => 'guru',
 ]);

 $guru2 = User::create([
 'name' => 'Siti Aminah',
 'email' => 'guru2@sekolah.com',
 'password' => Hash::make('password'),
 'role' => 'guru',
 ]);

 // ===== AKUN WALI MURID =====
 $wali1 = User::create([
 'name' => 'Bapak Andi',
 'email' => 'wali1@gmail.com',
 'password' => Hash::make('password'),
 'role' => 'ortu',
 ]);

 $wali2 = User::create([
 'name' => 'Ibu Sari',
 'email' => 'wali2@gmail.com',
 'password' => Hash::make('password'),
 'role' => 'ortu',
 ]);

 $wali3 = User::create([
 'name' => 'Bapak Reza',
 'email' => 'wali3@gmail.com',
 'password' => Hash::make('password'),
 'role' => 'ortu',
 ]);

 // ===== DATA SISWA =====
 if (!file_exists(public_path('qrcodes'))) {
 mkdir(public_path('qrcodes'), 0755, true);
 }

 $siswas = [
 // Kelas 1
 ['nis' => '20260101', 'nama' => 'Andi Pratama', 'kelas' => 1, 'parent_id' => $wali1->id],
 ['nis' => '20260102', 'nama' => 'Budi Kurniawan', 'kelas' => 1, 'parent_id' => $wali2->id],
 ['nis' => '20260103', 'nama' => 'Citra Dewi', 'kelas' => 1, 'parent_id' => $wali3->id],
 ['nis' => '20260104', 'nama' => 'Deni Saputra', 'kelas' => 1, 'parent_id' => null],
 ['nis' => '20260105', 'nama' => 'Eka Putri', 'kelas' => 1, 'parent_id' => null],
 // Kelas 2
 ['nis' => '20250201', 'nama' => 'Fajar Nugroho', 'kelas' => 2, 'parent_id' => null],
 ['nis' => '20250202', 'nama' => 'Gita Sari', 'kelas' => 2, 'parent_id' => null],
 ['nis' => '20250203', 'nama' => 'Hendra Wijaya', 'kelas' => 2, 'parent_id' => null],
 // Kelas 3
 ['nis' => '20240301', 'nama' => 'Indah Permata', 'kelas' => 3, 'parent_id' => null],
 ['nis' => '20240302', 'nama' => 'Joko Susilo', 'kelas' => 3, 'parent_id' => null],
 ['nis' => '20240303', 'nama' => 'Kartika Sari', 'kelas' => 3, 'parent_id' => null],
 // Kelas 4
 ['nis' => '20230401', 'nama' => 'Luki Andrian', 'kelas' => 4, 'parent_id' => null],
 ['nis' => '20230402', 'nama' => 'Maya Indraswari', 'kelas' => 4, 'parent_id' => null],
 // Kelas 5
 ['nis' => '20220501', 'nama' => 'Nando Pratama', 'kelas' => 5, 'parent_id' => null],
 ['nis' => '20220502', 'nama' => 'Okta Fitriani', 'kelas' => 5, 'parent_id' => null],
 // Kelas 6
 ['nis' => '20210601', 'nama' => 'Pandu Wicaksono', 'kelas' => 6, 'parent_id' => null],
 ['nis' => '20210602', 'nama' => 'Qori Amelia', 'kelas' => 6, 'parent_id' => null],
 ];

 foreach ($siswas as $data) {
 // Generate QR
 $qr = QrCode::size(300)->format('svg')->generate($data['nis']);
 file_put_contents(public_path('qrcodes/' . $data['nis'] . '.svg'), $qr);

 Siswa::create([
 'nis' => $data['nis'],
 'nama' => $data['nama'],
 'kelas' => $data['kelas'],
 'status' => 'Aktif',
 'qr_path' => 'qrcodes/' . $data['nis'] . '.svg',
 'parent_id' => $data['parent_id'],
 ]);
 }
 }
}
