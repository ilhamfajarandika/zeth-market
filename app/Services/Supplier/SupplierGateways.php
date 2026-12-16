<?php

namespace App\Services\Supplier;

use App\Models\Order;
use RuntimeException;

/**
 * Memilih adapter supplier dari snapshot `orders.supplier`, bukan dari `products.supplier` yang bisa diubah admin.
 * Adapter lama harus tetap terdaftar selama masih ada order non-final milik supplier itu.
 */
class SupplierGateways
{
    /**
     * @var array<string, class-string<SupplierGateway>>
     */
    private const GATEWAYS = [
        'melo' => MeloGateway::class,
    ];

    public static function forOrder(Order $order): SupplierGateway
    {
        $gateway = self::GATEWAYS[(string) $order->supplier] ?? null;

        if ($gateway === null) {
            throw new RuntimeException("Supplier order {$order->invoice} tidak dikenal: '{$order->supplier}'.");
        }

        return app($gateway);
    }
}
