<?php

namespace App\Services\Supplier;

use App\Models\Order;

/**
 * Kontrak minimal antara alur order dan supplier. Kirim ulang, cek status, dan pergantian SKU hanya bicara
 * lewat kontrak ini, jadi mengganti supplier berarti menulis satu adapter baru (lihat SupplierGateways).
 *
 * Transaksi ternormalisasi memakai kunci yang sama dengan payload HandleSupplierCallback: `id`, `status`
 * (pending, processing, success, failed, refunded), `serial_number`, `message`, `error_code`.
 *
 * Syarat wajib: send() harus aman dipanggil ulang untuk invoice yang sama (tidak ada kirim ganda). Adapter
 * untuk supplier yang tidak idempotent wajib memanggil check() dulu di dalam send().
 */
interface SupplierGateway
{
    /**
     * Kirim order ke supplier.
     *
     * @return array<string, mixed>|null transaksi ternormalisasi, atau null bila hasilnya tidak diketahui (timeout/5xx)
     *
     * @throws SupplierRejectedException bila supplier menolak pasti (4xx)
     */
    public function send(Order $order): ?array;

    /**
     * Cek transaksi order di supplier.
     *
     * @return array<string, mixed>|null transaksi ternormalisasi (selalu berisi `status`), atau null bila tidak ada transaksi yang terkonfirmasi
     */
    public function check(Order $order): ?array;

    /**
     * SKU pengganti untuk barang yang sama dan boleh dipakai pada order ini.
     *
     * @return array<string, string> [sku => label], kosong bila tidak ada
     */
    public function alternativeSkus(Order $order): array;
}
