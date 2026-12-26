<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'pengguna';

    protected $fillable = ['nama', 'username', 'peran', 'password', 'aktif'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['aktif' => true];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif'    => 'boolean',
        ];
    }

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'pengguna_id');
    }

    public function riwayatStok()
    {
        return $this->hasMany(RiwayatStok::class, 'pengguna_id');
    }
}
