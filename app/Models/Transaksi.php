<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaksi extends Model
{
    use HasFactory;

    protected $table = 'transaksi';

    protected $fillable = [
        'nomor_invoice', 'midtrans_order_id', 'snap_token',
        'pengguna_id', 'promo_id', 'member_id', 'subtotal',
        'total_diskon', 'total_bayar', 'metode_pembayaran',
        'jumlah_dibayar', 'kembalian', 'status',
    ];

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function promo()
    {
        return $this->belongsTo(Promo::class, 'promo_id');
    }

    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function detail()
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id');
    }

    public function riwayatPoin()
    {
        return $this->hasMany(RiwayatPoin::class, 'transaksi_id');
    }
}
