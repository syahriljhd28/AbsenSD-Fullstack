<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthApiController extends Controller
{
 // Login untuk Android (Guru & Wali)
 public function login(Request $request)
 {
 $request->validate([
 'email' => 'required|email',
 'password' => 'required',
 ]);

 $user = User::where('email', $request->email)->first();

 if (!$user || !Hash::check($request->password, $user->password)) {
 return response()->json([
 'success' => false,
 'message' => 'Email atau password salah.',
 ], 401);
 }

 if (!in_array($user->role, ['guru', 'ortu', 'admin'])) {
 return response()->json(['message' => 'Akses ditolak.'], 403);
 }

 $user->tokens()->delete();
 $token = $user->createToken('android-' . $user->role)->plainTextToken;

 return response()->json([
 'success' => true,
 'token' => $token,
 'user' => [
 'id' => $user->id,
 'name' => $user->name,
 'email' => $user->email,
 'role' => $user->role,
 ],
 ]);
 }

 // Register KHUSUS wali murid dari Android
 public function registerWali(Request $request)
 {
 $request->validate([
 'name' => 'required|string|max:100',
 'email' => 'required|email|unique:users,email',
 'password' => 'required|min:8|confirmed',
 'nis_anak' => 'nullable|exists:siswas,nis'
 ]);

 $user = User::create([
 'name' => $request->name,
 'email' => $request->email,
 'password' => Hash::make($request->password),
 'role' => 'ortu', // Selalu ortu, tidak bisa pilih role lain
 ]);

 // Jika input NIS anak, otomatis konek
 if ($request->nis_anak) {
 \App\Models\Siswa::where('nis', $request->nis_anak)->update(['parent_id' => $user->id]);
 $msg = 'Akun wali murid berhasil dibuat dan terhubung dengan NIS ' . $request->nis_anak;
 } else {
 $msg = 'Akun wali murid berhasil dibuat. Hubungi admin sekolah untuk menghubungkan data anak.';
 }

 $token = $user->createToken('android-ortu')->plainTextToken;

 return response()->json([
 'success' => true,
 'message' => $msg,
 'token' => $token,
 'user' => [
 'id' => $user->id,
 'name' => $user->name,
 'email' => $user->email,
 'role' => $user->role,
 ],
 ], 201);
 }

 public function logout(Request $request)
 {
 $request->user()->currentAccessToken()->delete();
 return response()->json(['message' => 'Logout berhasil.']);
 }
}
