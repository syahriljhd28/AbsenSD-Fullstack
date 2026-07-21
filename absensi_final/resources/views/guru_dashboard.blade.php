<x-app-layout>
 <x-slot name="header">
 <h2 class="font-semibold text-xl text-gray-800 leading-tight">
 {{ __('Dashboard Guru - Kelola Absensi') }}
 </h2>
 </x-slot>

 <div class="py-12">
 <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
 <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
 <div class="p-6 text-gray-900">
 <h3 class="font-bold text-lg mb-4">Daftar Kehadiran Hari Ini ({{ date('d M Y') }})</h3>
 
 <div class="overflow-x-auto">
 <table class="w-full border-collapse border border-gray-200">
 <thead class="bg-gray-50">
 <tr>
 <th class="border p-3 text-left">Jam Scan</th>
 <th class="border p-3 text-left">NIS</th>
 <th class="border p-3 text-left">Nama Siswa</th>
 <th class="border p-3 text-center">Kelas</th>
 <th class="border p-3 text-center">Status</th>
 </tr>
 </thead>
 <tbody>
 @forelse($presensis as $p)
 <tr>
 <td class="border p-3">{{ $p->created_at->format('H:i:s') }}</td>
 <td class="border p-3">{{ $p->siswa->nis }}</td>
 <td class="border p-3">{{ $p->siswa->nama }}</td>
 <td class="border p-3 text-center">{{ $p->siswa->kelas }}</td>
 <td class="border p-3 text-center">
 <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-bold">{{ $p->status }}</span>
 </td>
 </tr>
 @empty
 <tr>
 <td colspan="5" class="p-4 text-center text-gray-500">Belum ada siswa yang absen hari ini.</td>
 </tr>
 @endforelse
 </tbody>
 </table>
 </div>
 </div>
 </div>
 </div>
 </div>
</x-app-layout>