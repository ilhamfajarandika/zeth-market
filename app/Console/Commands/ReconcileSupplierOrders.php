<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Jobs\HandleSupplierCallback;
use App\Models\Order;
use App\Services\Supplier\SupplierGateways;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('supplier:reconcile-orders')]
#[Description('Cek status order yang lama berstatus Diproses di supplier dan terapkan hasilnya (webhook mungkin tidak datang)')]
class ReconcileSupplierOrders extends Command
{
    /**
     * Order Diproses dianggap menggantung bila tidak berubah selama ini (sama dengan jadwal command).
     */
    private const STALE_MINUTES = 10;

    public function handle(): int
    {
        // Order yang sudah di-refund supplier tidak diubah HandleSupplierCallback, jadi tidak perlu dicek berulang.
        $orders = Order::query()
            ->where('status', OrderStatus::Processing)
            ->where(fn ($query) => $query->whereNull('supplier_status')->orWhere('supplier_status', '!=', 'refunded'))
            ->where('updated_at', '<=', now()->subMinutes(self::STALE_MINUTES))
            ->oldest('updated_at')
            ->get();

        $applied = 0;
        $unconfirmed = 0;
        $errors = 0;

        foreach ($orders as $order) {
            try {
                $transaction = SupplierGateways::forOrder($order)->check($order);

                if ($transaction === null) {
                    Log::warning('Supplier tidak mengonfirmasi transaksi order Diproses.', ['invoice' => $order->invoice]);
                    $unconfirmed++;

                    continue;
                }

                HandleSupplierCallback::dispatchSync([...$transaction, 'buyer_trx_id' => $order->invoice]);
                $applied++;
            } catch (Throwable $e) {
                // Satu order bermasalah (mis. supplier tak dikenal) tidak boleh menghentikan order lain.
                report($e);
                $errors++;
            }
        }

        $this->info("Order dicek: {$orders->count()}, status diterapkan: {$applied}, belum terkonfirmasi: {$unconfirmed}, galat: {$errors}.");

        return self::SUCCESS;
    }
}
