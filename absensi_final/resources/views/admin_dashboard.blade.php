<x-app-layout>
 <x-slot name="header">
 <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Dashboard Manajemen Siswa & Absensi</h2>
 </x-slot>

 <div class="py-8">
 <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">

 @if(session('success'))
 <div class="p-3 bg-green-100 text-green-700 rounded shadow-sm">{{ session('success') }}</div>
 @endif

 {{-- FORM TAMBAH SISWA --}}
 <div class="bg-white shadow-sm rounded-lg p-6">
 <div class="flex justify-between items-center mb-4">
 <h3 class="font-bold text-lg">Tambah Siswa Baru</h3>
 <form action="{{ route('admin.siswa.naik-kelas') }}" method="POST"
 onsubmit="return confirm('Proses kenaikan kelas massal untuk semua siswa aktif?')">
 @csrf
 <button class="bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold py-2 px-4 rounded">
 Proses Naik Kelas
 </button>
 </form>
 </div>

 <form action="{{ route('admin.siswa.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
 @csrf
 <div>
 <label class="block text-sm font-medium text-gray-700">NIS</label>
 <input type="text" name="nis" value="{{ old('nis') }}" placeholder="Contoh: 20260101"
 class="w-full border-gray-300 rounded-md shadow-sm text-sm" required>
 @error('nis') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
 </div>
 <div>
 <label class="block text-sm font-medium text-gray-700">Nama Lengkap</label>
 <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Nama Siswa"
 class="w-full border-gray-300 rounded-md shadow-sm text-sm" required>
 </div>
 <div>
 <label class="block text-sm font-medium text-gray-700">Kelas</label>
 <select name="kelas" class="w-full border-gray-300 rounded-md shadow-sm text-sm" required>
 <option value="">Pilih Kelas</option>
 @for($i=1; $i<=6; $i++)
 <option value="{{ $i }}" {{ old('kelas')==$i ? 'selected' : '' }}>Kelas {{ $i }}</option>
 @endfor
 </select>
 </div>
 <div>
 <label class="block text-sm font-medium text-gray-700">Wali Murid (opsional)</label>
 <select name="parent_id" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
 <option value="">-- Pilih Wali --</option>
 @foreach($walis as $w)
 <option value="{{ $w->id }}" {{ old('parent_id')==$w->id ? 'selected' : '' }}>
 {{ $w->name }} ({{ $w->email }})
 </option>
 @endforeach
 </select>
 </div>
 <div class="md:col-span-2 lg:col-span-4">
 <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">
 Simpan & Auto-Generate QR Code
 </button>
 </div>
 </form>
 </div>

 {{-- FILTER & REKAP --}}
 <div class="bg-white shadow-sm rounded-lg p-6">
 <div class="flex flex-wrap gap-3 items-end">
 <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-1 gap-2 min-w-[300px]">
 <input type="text" name="search" value="{{ request('search') }}"
 placeholder="Cari nama / NIS..." class="flex-1 border-gray-300 rounded-md shadow-sm text-sm">
 <select name="kelas" class="border-gray-300 rounded-md shadow-sm text-sm">
 <option value="">Semua Kelas</option>
 @for($i=1; $i<=6; $i++)
 <option value="{{ $i }}" {{ request('kelas')==$i ? 'selected' : '' }}>Kelas {{ $i }}</option>
 @endfor
 </select>
 <button type="submit" class="bg-gray-600 text-white px-4 py-2 rounded text-sm">Cari</button>
 </form>
 <a href="{{ route('admin.rekap.pdf', ['tanggal' => date('Y-m-d')]) }}" target="_blank"
 class="bg-red-500 hover:bg-red-600 text-white text-sm font-bold py-2 px-4 rounded whitespace-nowrap">
 Rekap PDF Hari Ini
 </a>
 </div>
 </div>

 {{-- DAFTAR SISWA --}}
 <div class="bg-white shadow-sm rounded-lg p-6">
 <h3 class="font-bold text-lg mb-4">Daftar Siswa ({{ $siswas->count() }} siswa)</h3>
 <div class="overflow-x-auto">
 <table class="w-full border-collapse text-sm">
 <thead class="bg-gray-50">
 <tr>
 <th class="border p-2 text-left">NIS</th>
 <th class="border p-2 text-left">Nama</th>
 <th class="border p-2 text-center">Kelas</th>
 <th class="border p-2 text-center">Status</th>
 <th class="border p-2 text-left">Wali Murid</th>
 <th class="border p-2 text-center">Aksi</th>
 </tr>
 </thead>
 <tbody class="divide-y divide-gray-200">
 @forelse($siswas as $s)
 <tr class="hover:bg-gray-50">
 <td class="border p-2 font-mono text-xs">{{ $s->nis }}</td>
 <td class="border p-2 font-medium">{{ $s->nama }}</td>
 <td class="border p-2 text-center">{{ $s->kelas }}</td>
 <td class="border p-2 text-center">
 <form action="{{ route('admin.siswa.status', $s->id) }}" method="POST" class="inline">
 @csrf @method('PATCH')
 <select name="status" onchange="this.form.submit()"
 class="text-xs border rounded px-1 py-0.5 {{ $s->status=='Aktif' ? 'text-green-700 bg-green-50' : ($s->status=='Lulus' ? 'text-blue-700 bg-blue-50' : 'text-red-700 bg-red-50') }}">
 @foreach(['Aktif','Lulus','Pindah','Tinggal'] as $opt)
 <option value="{{ $opt }}" {{ $s->status==$opt ? 'selected' : '' }}>{{ $opt }}</option>
 @endforeach
 </select>
 </form>
 </td>
 <td class="border p-2">
 {{-- Hubungkan / Ganti Wali Murid --}}
 <form action="{{ route('admin.siswa.wali', $s->id) }}" method="POST" class="flex gap-1 items-center">
 @csrf @method('PATCH')
 <select name="parent_id" onchange="this.form.submit()"
 class="text-xs border rounded px-1 py-0.5 flex-1 min-w-[120px]">
 <option value="">-- Tidak Ada --</option>
 @foreach($walis as $w)
 <option value="{{ $w->id }}" {{ $s->parent_id==$w->id ? 'selected' : '' }}>
 {{ $w->name }}
 </option>
 @endforeach
 </select>
 </form>
 </td>
 <td class="border p-2 text-center space-x-2 whitespace-nowrap">
 <a href="{{ route('admin.siswa.cetak', $s->id) }}" target="_blank"
 class="text-indigo-600 hover:underline font-bold text-xs">Cetak</a>
 <a href="{{ route('admin.siswa.riwayat', $s->id) }}"
 class="text-gray-600 hover:underline font-bold text-xs">Riwayat</a>
 </td>
 </tr>
 @empty
 <tr><td colspan="6" class="p-4 text-center text-gray-500">Belum ada data siswa.</td></tr>
 @endforelse
 </tbody>
 </table>
 </div>
 </div>

 </div>
 </div>
</x-app-layout>
