<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Izin extends Model {
 use HasFactory;

 protected $fillable = [
 'siswa_id', 'guru_id', 'jenis', 'keterangan', 'tanggal',
 'bukti_path', 'diajukan_oleh', 'status_pengajuan'
 ];

 protected $casts = ['tanggal' => 'date'];

 public function siswa() { return $this->belongsTo(Siswa::class); }
 public function guru() { return $this->belongsTo(User::class, 'guru_id'); }
}
