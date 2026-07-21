<!DOCTYPE html>
<html lang="id">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <title>Sistem Absensi SD - Panel Admin</title>
 <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">

 <div class="max-w-7xl mx-auto">
 <h1 class="text-3xl font-bold text-gray-800 mb-8 text-center">Manajemen Data Siswa & QR Code</h1>

 <!-- Pesan Sukses -->
 @if(session('success'))
 <div class="bg-green-500 text-white p-4 rounded-lg shadow-md mb-6">
 {{ session('success') }}
 </div>
 @endif

 <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
 
 <!-- Kolom Kiri: Form Input & Kenaikan Kelas (1 Kolom) -->
 <div class="lg:col-span-1 space-y-8">
 <!-- Form Tambah Siswa -->
 <div class="bg-white p-6 rounded-lg shadow-md">
 <h2 class="text-xl font-semibold mb-4 text-blue-700 border-b pb-2">Tambah Siswa</h2>
 <form action="{{ route('admin.siswa.store') }}" method="POST">
 @csrf
 <div class="mb-4">
 <label class="block text-sm font-medium text-gray-700">NIS</label>
 <input type="text" name="nis" class="mt-1 block w-full border border-gray-300 rounded-md p-2 focus:ring-blue-500 focus:border-blue-500" required placeholder="Contoh: 2024001">
 </div>
 <div class="mb-4">
 <label class="block text-sm font-medium text-gray-700">Nama Lengkap</label>
 <input type="text" name="nama" class="mt-1 block w-full border border-gray-300 rounded-md p-2 focus:ring-blue-500 focus:border-blue-500" required>
 </div>
 <div class="mb-4">
 <label class="block text-sm font-medium text-gray-700">Kelas</label>
 <select name="kelas" class="mt-1 block w-full border border-gray-300 rounded-md p-2">
 @for($i=1; $i<=6; $i++)
 <option value="{{ $i }}">Kelas {{ $i }}</option>
 @endfor
 </select>
 </div>
 <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-md hover:bg-blue-700 transition font-semibold">
 Simpan & Generate QR
 </button>
 </form>
 </div>

 <!-- Manajemen Tahun Ajaran -->
 <div class="bg-white p-6 rounded-lg shadow-md border-t-4 border-red-500">
 <h2 class="text-xl font-semibold mb-2 text-red-600">Tahun Ajaran</h2>
 <p class="text-xs text-gray-500 mb-4">*Proses ini akan menaikkan kelas semua siswa secara otomatis.</p>
 <form action="{{ route('admin.siswa.naik-kelas') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menaikkan kelas semua siswa?')">
 @csrf
 <button type="submit" class="w-full bg-red-500 text-white py-2 rounded-md hover:bg-red-600 transition font-bold text-sm">
 PROSES NAIK KELAS
 </button>
 </form>
 </div>
 </div>

 <!-- Kolom Kanan: Tabel Daftar Siswa (3 Kolom) -->
 <div class="lg:col-span-3 bg-white p-6 rounded-lg shadow-md">
 <h2 class="text-xl font-semibold mb-4 text-gray-700 border-b pb-2">Daftar Siswa Aktif</h2>
 <div class="overflow-x-auto">
 <table class="min-w-full table-auto">
 <thead>
 <tr class="bg-gray-100 text-gray-600 uppercase text-xs leading-normal">
 <th class="py-3 px-4 text-left">NIS</th>
 <th class="py-3 px-4 text-left">Nama</th>
 <th class="py-3 px-4 text-center">Kelas</th>
 <th class="py-3 px-4 text-center">Status</th>
 <th class="py-3 px-4 text-center">QR Code</th>
 <th class="py-3 px-4 text-center">Aksi</th>
 </tr>
 </thead>
 <tbody class="text-gray-600 text-sm font-light">
 @php $siswas = \App\Models\Siswa::orderBy('kelas', 'asc')->get(); @endphp
 @foreach($siswas as $s)
 <tr class="border-b border-gray-200 hover:bg-gray-50">
 <td class="py-3 px-4 text-left font-medium">{{ $s->nis }}</td>
 <td class="py-3 px-4 text-left">{{ $s->nama }}</td>
 <td class="py-3 px-4 text-center font-bold">
 <span class="bg-blue-100 text-blue-800 py-1 px-3 rounded-full text-xs">Kelas {{ $s->kelas }}</span>
 </td>
 <td class="py-3 px-4 text-center">
 <span class="py-1 px-3 rounded-full text-xs {{ $s->status == 'Aktif' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">
 {{ $s->status }}
 </span>
 </td>
 <td class="py-3 px-4 text-center">
 @if($s->qr_path)
 <img src="{{ asset('storage/' . $s->qr_path) }}" alt="QR" class="w-12 h-12 mx-auto border p-1 rounded shadow-sm bg-white">
 @endif
 </td>
 <td class="py-3 px-4 text-center">
 <a href="{{ route('admin.siswa.cetak', $s->id) }}" target="_blank" 
 class="inline-flex items-center bg-blue-500 text-white px-4 py-1.5 rounded-md text-xs font-semibold hover:bg-blue-600 transition shadow-sm">
 <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
 </svg>
 CETAK KARTU
 </a>
 </td>
 </tr>
 @endforeach
 </tbody>
 </table>
 </div>
 </div>

 </div>
 </div>

</body>
</html>