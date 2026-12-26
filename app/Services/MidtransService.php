<?php

namespace App\Services;

use App\Models\Transaksi;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public function snapUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function statusUrl(string $orderId): string
    {
        $base = $this->isProduction()
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        return "{$base}/v2/".rawurlencode($orderId).'/status';
    }

    public function buatSnapToken(Transaksi $transaksi): string
    {
        $serverKey = $this->serverKey();

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post($this->snapUrl(), [
                'transaction_details' => [
                    'order_id' => $transaksi->midtrans_order_id,
                    'gross_amount' => (int) $transaksi->total_bayar,
                ],
            ]);

        $token = $response->json('token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            $detail = $response->json('error_messages.0')
                ?? $response->json('status_message')
                ?? $response->json('error')
                ?? 'Gagal mendapatkan token pembayaran dari Midtrans.';

            throw new RuntimeException((string) $detail);
        }

        return $token;
    }

    public function cekStatus(string $orderId): array
    {
        $serverKey = $this->serverKey();

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get($this->statusUrl($orderId));

        $body = $response->json();
        if ($response->status() === 404 || (is_array($body) && (string) ($body['status_code'] ?? '') === '404')) {
            return [
                'status_code' => '404',
                'transaction_status' => 'not_found',
                'status_message' => is_array($body) ? (string) ($body['status_message'] ?? '') : '',
            ];
        }

        if (! $response->successful() || ! is_array($body)) {
            throw new RuntimeException('Gagal memeriksa status pembayaran ke Midtrans.');
        }

        return $body;
    }

    public function verifikasiSignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = (string) config('services.midtrans.server_key', '');
        if ($serverKey === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    private function serverKey(): string
    {
        $serverKey = (string) config('services.midtrans.server_key', '');
        if ($serverKey === '') {
            throw new RuntimeException('Konfigurasi MIDTRANS_SERVER_KEY belum diisi.');
        }

        return $serverKey;
    }
}
