<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class GuruController extends Controller
{
 public function index()
 {
 $gurus = User::where('role', 'guru')->orderBy('name')->get();
 return view('admin.guru.index', compact('gurus'));
 }

 public function store(Request $request)
 {
 $request->validate([
 'name' => 'required|string|max:100',
 'email' => 'required|email|unique:users,email',
 'password' => 'required|min:8|confirmed',
 ]);

 User::create([
 'name' => $request->name,
 'email' => $request->email,
 'password' => Hash::make($request->password),
 'role' => 'guru',
 ]);

 return redirect()->route('admin.guru.index')
 ->with('success', 'Akun guru ' . $request->name . ' berhasil dibuat!');
 }

 public function update(Request $request, $id)
 {
     $guru = User::where('id', $id)->where('role', 'guru')->firstOrFail();

     $request->validate([
         'name' => 'required|string|max:100',
         'email' => 'required|email|unique:users,email,' . $id,
         'nip' => 'nullable|string|max:30',
         'password' => 'nullable|min:8|confirmed',
     ]);

     $data = [
         'name' => $request->name,
         'email' => $request->email,
         'nip' => $request->nip,
     ];

     if ($request->filled('password')) {
         $data['password'] = Hash::make($request->password);
     }

     $guru->update($data);

     return redirect()->route('admin.guru.index')
         ->with('success', 'Profil guru ' . $request->name . ' berhasil diperbarui!');
 }

 public function uploadFoto(Request $request, $id)
 {
    $request->validate([
        'foto' => 'required|image|mimes:jpg,jpeg,png|max:2048',
    ]);

    $guru = User::where('id', $id)->where('role', 'guru')->firstOrFail();

    // Hapus foto lama jika ada
    if ($guru->foto_path && file_exists(public_path('storage/' . $guru->foto_path))) {
        @unlink(public_path('storage/' . $guru->foto_path));
    }

    $path = $request->file('foto')->store('guru-foto', 'public');
    $guru->update(['foto_path' => $path]);

    return redirect()->back()->with('success', 'Foto ' . $guru->name . ' berhasil diperbarui!');
 }

 public function destroy($id)
 {
 $guru = User::where('id', $id)->where('role', 'guru')->firstOrFail();
 $name = $guru->name;
 $guru->delete();
 return redirect()->route('admin.guru.index')
 ->with('success', 'Akun guru ' . $name . ' berhasil dihapus.');
 }
}
