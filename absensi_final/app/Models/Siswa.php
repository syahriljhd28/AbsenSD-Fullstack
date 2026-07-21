<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
 use HasFactory;

 // Tambahkan baris ini untuk mengizinkan kolom diisi
    protected $fillable = [
        'nis',
        'nama',
        'jenis_kelamin',
        'kelas',
        'status',
        'qr_path',
        'foto_path',
        'parent_id'
    ];

 public function parent()
 {
 return $this->belongsTo(User::class, 'parent_id');
 }
}
