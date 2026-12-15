<?php

namespace App\Services\Payment;

use App\Models\ApiLog;
use App\Models\Order;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Integrasi Duitku (API langsung): daftar metode bayar, buat transaksi (inquiry), cek status,
 * dan verifikasi callback. Tanpa library pihak ketiga.
 *
 * @see https://docs.duitku.com
 */
class DuitkuService
{
    public function baseUrl(): string
    {
        return config('services.duitku.sandbox')
            ? 'https://sandbox.duitku.com/webapi/api/merchant'
            : 'https://passport.duitku.com/webapi/api/merchant';
    }

    /**
     * Daftar metode pembayaran aktif untuk nominal tertentu: kode, nama, biaya (`totalFee`), dan gambar.
     * Opsional; kode bisa dipakai sebagai `paymentMethod` di createTransaction().
     */
    public function paymentMethods(int $amount): Response
    {
        $datetime = now()->format('Y-m-d H:i:s');

        $payload = [
            'merchantcode' => $this->merchantCode(),
            'amount' => $amount,
            'datetime' => $datetime,
            'signature' => hash_hmac('sha256', $this->merchantCode().$amount.$datetime, $this->apiKey()),
        ];

        return $this->send('/paymentmethod/getpaymentmethod', $payload, reference: null);
    }

    /**
     * Metode bayar aktif untuk nominal tertentu, siap tampil di storefront. Di-cache 10 menit per nominal
     * karena fee Duitku bergantung pada nominal. Kosong (dan tidak di-cache) jika Duitku gagal.
     *
     * @return list<array{code: string, name: string, group: string, iconUrl: ?string, fee: int}>
     */
    public function paymentChannels(int $amount): array
    {
        $key = "duitku.channels.{$amount}";

        if (Cache::has($key)) {
            return Cache::get($key);
        }

        $response = $this->paymentMethods($amount);

        if (! $response->successful() || $response->json('responseCode') !== '00') {
            Log::warning('Gagal memuat metode bayar Duitku.', ['amount' => $amount, 'status' => $response->status()]);

            return [];
        }

        $channels = collect($response->json('paymentFee') ?? [])
            ->filter(fn (mixed $method): bool => is_array($method) && filled($method['paymentMethod'] ?? null))
            ->map(fn (array $method): array => [
                'code' => (string) $method['paymentMethod'],
                'name' => (string) ($method['paymentName'] ?? $method['paymentMethod']),
                'group' => self::channelGroup((string) $method['paymentMethod']),
                'iconUrl' => $method['paymentImage'] ?? null,
                'fee' => (int) ceil((float) ($method['totalFee'] ?? 0)),
            ])
            ->values()
            ->all();

        Cache::put($key, $channels, 600);

        return $channels;
    }

    /**
     * Kelompok tampilan per kode metode Duitku; kode yang tidak dikenal masuk "Lainnya".
     */
    public static function channelGroup(string $code): string
    {
        return match (true) {
            in_array($code, ['SP', 'NQ', 'SQ', 'DQ', 'GQ'], true) => 'QRIS',
            in_array($code, ['BC', 'M2', 'VA', 'I1', 'B1', 'BT', 'A1', 'AG', 'NC', 'BR', 'S1', 'DM', 'BV'], true) => 'Virtual Account',
            in_array($code, ['OV', 'SA', 'LF', 'LA', 'DA', 'SL', 'OL', 'JP'], true) => 'E-Wallet',
            default => 'Lainnya',
        };
    }

    /**
     * QR (data URI SVG) dari `qrString` Duitku untuk order QRIS; null untuk metode lain atau jika kode kosong.
     */
    public static function qrisImage(Order $order): ?string
    {
        if (! self::hasQris($order)) {
            return null;
        }

        return (new QRCode)->render($order->payment_code);
    }

    /**
     * QR yang sama sebagai PNG biner untuk diunduh: galeri HP dan aplikasi e-wallet tidak membuka SVG.
     * Latar putih (tidak transparan) dengan quiet zone bawaan, 10 px per modul agar terbaca scanner.
     */
    public static function qrisPng(Order $order): ?string
    {
        if (! self::hasQris($order)) {
            return null;
        }

        return (new QRCode(new QROptions([
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'imageBase64' => false,
            'imageTransparent' => false,
            'scale' => 10,
        ])))->render($order->payment_code);
    }

    private static function hasQris(Order $order): bool
    {
        return filled($order->payment_code) && self::channelGroup((string) $order->payment_method) === 'QRIS';
    }

    /**
     * Buat transaksi untuk sebuah order. Nominal selalu dari `orders.total`. Respons sukses (`statusCode` `00`)
     * membawa `reference`, `paymentUrl`, dan `qrString` (metode QRIS) atau `vaNumber` (VA) untuk tampilan sendiri.
     */
    public function createTransaction(Order $order, string $method): Response
    {
        $amount = $order->total;
        $email = $order->email ?? 'noreply@example.com';

        $payload = [
            'merchantCode' => $this->merchantCode(),
            'paymentAmount' => $amount,
            'paymentMethod' => $method,
            'merchantOrderId' => $order->invoice,
            'productDetails' => $order->product_name,
            'additionalParam' => '',
            'merchantUserInfo' => '',
            'customerVaName' => 'Customer',
            'email' => $email,
            'phoneNumber' => $order->whatsapp,
            'itemDetails' => [[
                'name' => $order->product_name,
                'price' => $amount,
                'quantity' => 1,
            ]],
            'callbackUrl' => route('webhook.duitku'),
            'returnUrl' => route('invoice.show', $order),
            'signature' => $this->transactionSignature($order->invoice, $amount),
            'expiryPeriod' => $this->expiryPeriodInMinutes($order),
        ];

        return $this->send('/v2/inquiry', $payload, $order->invoice);
    }

    /**
     * Simpan data bayar dari respons createTransaction() ke order. Tidak mengubah apa pun jika Duitku menolak.
     */
    public function storePaymentDetails(Order $order, Response $response): bool
    {
        if (! $response->successful() || $response->json('statusCode') !== '00') {
            return false;
        }

        return $order->update([
            'payment_reference' => $response->json('reference'),
            'payment_url' => $response->json('paymentUrl'),
            'payment_code' => $response->json('qrString') ?? $response->json('vaNumber'),
        ]);
    }

    /**
     * Cek status transaksi berdasarkan invoice (`statusCode`: 00 sukses, 01 pending, 02 gagal/kedaluwarsa).
     */
    public function transactionStatus(string $invoice): Response
    {
        $payload = [
            'merchantCode' => $this->merchantCode(),
            'merchantOrderId' => $invoice,
            'signature' => hash_hmac('sha256', $this->merchantCode().$invoice, $this->apiKey()),
        ];

        return $this->send('/transactionStatus', $payload, $invoice);
    }

    public function transactionSignature(string $merchantOrderId, int $amount): string
    {
        return hash_hmac('sha256', $this->merchantCode().$merchantOrderId.$amount, $this->apiKey());
    }

    /**
     * Callback Duitku (form-urlencoded) membawa field `signature` =
     * HMAC-SHA256(merchantCode + amount + merchantOrderId, apiKey). Ditolak jika API key
     * belum dikonfigurasi atau merchantCode callback bukan milik kita.
     *
     * @param  array<string, mixed>  $payload
     */
    public function isValidCallbackSignature(array $payload): bool
    {
        $signature = $payload['signature'] ?? null;

        if (! is_string($signature) || $signature === '' || $this->apiKey() === '' || $this->merchantCode() === '') {
            return false;
        }

        $merchantCode = (string) ($payload['merchantCode'] ?? '');

        if (! hash_equals($this->merchantCode(), $merchantCode)) {
            return false;
        }

        $expected = hash_hmac('sha256', $merchantCode.($payload['amount'] ?? '').($payload['merchantOrderId'] ?? ''), $this->apiKey());

        return hash_equals($expected, strtolower($signature));
    }

    protected function expiryPeriodInMinutes(Order $order): int
    {
        if ($order->expired_at === null) {
            return 15;
        }

        return max(1, (int) ceil(now()->diffInMinutes($order->expired_at, absolute: false)));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function send(string $endpoint, array $payload, ?string $reference): Response
    {
        $client = $this->client();

        $response = $client->post($endpoint, $payload);

        ApiLog::create([
            'provider' => 'duitku',
            'direction' => 'outgoing',
            'reference' => $reference,
            'endpoint' => $endpoint,
            'request' => $this->withoutSignature($payload),
            'response' => $response->json(),
            'http_status' => $response->status(),
        ]);

        return $response;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function withoutSignature(array $payload): array
    {
        unset($payload['signature']);

        return $payload;
    }

    protected function merchantCode(): string
    {
        return (string) config('services.duitku.merchant_code');
    }

    protected function apiKey(): string
    {
        return (string) config('services.duitku.api_key');
    }

    protected function client(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->acceptJson()
            ->timeout(15)
            ->retry(2, 500, throw: false);
    }
}
