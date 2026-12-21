<?php

namespace App\Services\Supplier;

use App\Models\MeloProduct;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;

/**
 * Adapter Melo untuk SupplierGateway. Melo idempotent per buyer_trx_id (= invoice): kirim ulang yang sama
 * mengembalikan transaksi yang ada tanpa debit ganda.
 */
class MeloGateway implements SupplierGateway
{
    public function __construct(private MeloService $melo) {}

    public function send(Order $order): ?array
    {
        try {
            $response = $this->melo->topup($order);
        } catch (ConnectionException) {
            return null;
        }

        if ($response->serverError()) {
            return null;
        }

        if ($response->clientError()) {
            throw new SupplierRejectedException($response->json('message') ?? "HTTP {$response->status()}");
        }

        return (array) $response->json('data');
    }

    public function check(Order $order): ?array
    {
        try {
            $response = $this->melo->status($order->invoice);
        } catch (ConnectionException) {
            return null;
        }

        $data = $response->successful() ? (array) $response->json('data') : [];

        return isset($data['status']) ? $data : null;
    }

    /**
     * Item katalog dengan nama dan tipe sama (barang yang sama), aktif, dan modalnya tidak melebihi harga order.
     */
    public function alternativeSkus(Order $order): array
    {
        $current = MeloProduct::query()->where('game_id', $order->game_id)->where('sku_code', $order->supplier_sku)->first();

        if ($current === null) {
            return [];
        }

        return MeloProduct::query()
            ->where('game_id', $order->game_id)
            ->where('status', 'active')
            ->where('sku_code', '!=', $current->sku_code)
            ->where('price', '<=', $order->price)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($current->name))])
            ->whereRaw("LOWER(TRIM(COALESCE(type_name, ''))) = ?", [mb_strtolower(trim((string) $current->type_name))])
            ->orderBy('price')
            ->orderBy('sku_code')
            ->get()
            ->mapWithKeys(fn (MeloProduct $item): array => [
                $item->sku_code => "{$item->sku_code} · Rp ".number_format($item->price, 0, ',', '.'),
            ])
            ->all();
    }
}
