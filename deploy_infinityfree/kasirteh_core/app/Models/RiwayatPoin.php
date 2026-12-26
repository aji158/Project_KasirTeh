<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatPoin extends Model
{
    use HasFactory;

    protected $table = 'riwayat_poin';

    protected $fillable = [
        'member_id',
        'transaksi_id',
        'jenis',
        'jumlah_poin',
        'poin_sebelum',
        'poin_sesudah',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_poin' => 'integer',
            'poin_sebelum' => 'integer',
            'poin_sesudah' => 'integer',
        ];
    }

    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }
}
