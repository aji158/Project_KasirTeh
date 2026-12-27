<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasFactory;

    public const RUPIAH_PER_POIN = 3000;

    public const NILAI_TUKAR_POIN = 300;

    public const KELIPATAN_TUKAR_POIN = 10;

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

    public static function hitungPotonganPoin(int $poin): int
    {
        return max(0, $poin) * self::NILAI_TUKAR_POIN;
    }

    public static function maksPoinPotongan(int $saldo, int $tagihan): int
    {
        if ($saldo < self::KELIPATAN_TUKAR_POIN || $tagihan < self::hitungPotonganPoin(self::KELIPATAN_TUKAR_POIN)) {
            return 0;
        }

        $maksDariSaldo = intdiv($saldo, self::KELIPATAN_TUKAR_POIN) * self::KELIPATAN_TUKAR_POIN;
        $maksDariTagihan = intdiv($tagihan, self::hitungPotonganPoin(self::KELIPATAN_TUKAR_POIN)) * self::KELIPATAN_TUKAR_POIN;

        return min($maksDariSaldo, $maksDariTagihan);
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
