<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasFactory;

    public const RUPIAH_PER_POIN = 3000;

    protected $table = 'member';

    protected $fillable = ['nama', 'no_hp', 'poin', 'aktif'];

    protected $attributes = [
        'poin' => 0,
        'aktif' => true,
    ];

    protected function casts(): array
    {
        return [
            'poin' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    protected function noHp(): Attribute
    {
        return Attribute::make(
            set: fn (string $nilai): string => self::normalisasiNoHp($nilai),
        );
    }

    public static function normalisasiNoHp(string $noHp): string
    {
        $bersih = preg_replace('/[\s\-]+/', '', trim($noHp)) ?? '';

        if (str_starts_with($bersih, '+62')) {
            return '0'.substr($bersih, 3);
        }

        if (str_starts_with($bersih, '62') && strlen($bersih) >= 10) {
            return '0'.substr($bersih, 2);
        }

        return $bersih;
    }

    public static function hitungPoin(int $totalBayar): int
    {
        return intdiv(max(0, $totalBayar), self::RUPIAH_PER_POIN);
    }

    public function riwayatPoin()
    {
        return $this->hasMany(RiwayatPoin::class, 'member_id');
    }

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'member_id');
    }
}
