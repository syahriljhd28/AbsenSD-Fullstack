<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
 /** @use HasFactory<UserFactory> */
 use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'nip',
        'password',
        'fcm_token',
        'role',
        'foto_path',
    ];

 protected $hidden = [
 'password',
 'remember_token',
 ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function presensis()
    {
        return $this->hasMany(Presensi::class, 'guru_id');
    }

    public function izins()
    {
        return $this->hasMany(Izin::class, 'guru_id');
    }

    public function children()
    {
        return $this->hasMany(Siswa::class, 'parent_id');
    }
}
