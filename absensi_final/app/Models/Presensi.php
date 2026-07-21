<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Presensi extends Model {
 use HasFactory;

 protected $fillable = ['siswa_id', 'guru_id', 'status', 'keterangan'];

 public function siswa() {
 return $this->belongsTo(Siswa::class);
 }

 public function guru() {
 return $this->belongsTo(User::class, 'guru_id');
 }
}
