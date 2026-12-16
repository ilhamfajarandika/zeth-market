<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Services\Supplier\SupplierGateways;
use App\Services\Supplier\SupplierRejectedException;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Kirim order top up yang sudah dibayar ke supplier-nya (lihat SupplierGateway). Retry aman karena
 * adapter wajib idempotent per invoice (Melo: buyer_trx_id = invoice, tanpa debit ganda).
 */
class SendTopupToSupplier implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 120];

    /**
     * Kunci unik kedaluwarsa agar worker yang mati di tengah job tidak membuat kirim ulang admin diabaikan selamanya.
     */
    public int $uniqueFor = 900;

    public function __construct(public Order $order) {}

    public function uniqueId(): string
    {
        return (string) $this->order->id;
    }

    public function handle(): void
    {
        if ($this->order->refresh()->status !== OrderStatus::Paid) {
            return;
        }

        $gateway = SupplierGateways::forOrder($this->order);

        try {
            // Hasil kirim tidak diketahui (5xx/timeout): cek dulu apakah transaksi sudah ada sebelum mengirim ulang.
            $data = $gateway->send($this->order) ?? $gateway->check($this->order);
        } catch (SupplierRejectedException $e) {
            $this->order->update(['supplier_message' => $e->getMessage()]);
            $this->alertAdmins("Supplier menolak order {$this->order->invoice} ({$e->getMessage()}). Order tetap Dibayar, tangani manual.");

            return;
        }

        if ($data === null) {
            throw new RuntimeException("Supplier belum menerima order {$this->order->invoice}, dicoba ulang.");
        }

        DB::transaction(function () use ($data): void {
            $order = Order::query()->lockForUpdate()->findOrFail($this->order->id);

            // Webhook supplier bisa lebih dulu tiba dan sudah menyelesaikan order.
            if ($order->status === OrderStatus::Paid) {
                $order->update([
                    'status' => OrderStatus::Processing,
                    'supplier_reference' => $data['id'] ?? null,
                    'supplier_status' => $data['status'] ?? null,
                    'supplier_message' => null,
                ]);
            }
        });

        HandleSupplierCallback::dispatchSync([...$data, 'buyer_trx_id' => $this->order->invoice]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->alertAdmins("Order {$this->order->invoice} gagal dikirim ke supplier setelah {$this->tries} percobaan. Order tetap Dibayar, tangani manual.");
    }

    private function alertAdmins(string $body): void
    {
        Log::warning($body);

        Notification::make()->title('Pengiriman top up ke supplier bermasalah')->body($body)->danger()
            ->sendToDatabase(User::query()->where('role', UserRole::Admin)->get());
    }
}
