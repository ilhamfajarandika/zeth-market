<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\OrderStatus;
use App\Jobs\SendTopupToSupplier;
use App\Models\Order;
use App\Services\Supplier\SupplierGateways;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Kirim ulang order `paid` yang tidak sampai ke supplier. Aman diulang: adapter supplier wajib idempotent per invoice.
 * Admin boleh memilih SKU pengganti untuk barang yang sama bila SKU asli ditolak supplier.
 */
class ResendToSupplierAction
{
    public static function make(): Action
    {
        return Action::make('resendToSupplier')
            ->label('Kirim ulang ke supplier')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->visible(fn (Order $record): bool => $record->status === OrderStatus::Paid)
            ->requiresConfirmation()
            ->modalHeading('Kirim ulang order ke supplier?')
            ->modalDescription('Order masuk antrean dan dikirim dengan nomor invoice yang sama, jadi supplier tidak memotong saldo dua kali. Jika pengiriman order ini sedang berjalan, permintaan ini diabaikan.')
            ->schema([
                Select::make('supplier_sku')
                    ->label('SKU pengganti (opsional)')
                    ->options(fn (Order $record): array => self::alternativeSkus($record))
                    ->placeholder(fn (Order $record): string => "Pakai SKU asli ({$record->supplier_sku})")
                    ->helperText('Hanya barang yang sama (nama dan tipe sama), aktif, dengan modal tidak melebihi harga order. Pakai bila supplier menolak SKU asli.')
                    ->hidden(fn (Order $record): bool => self::alternativeSkus($record) === []),
            ])
            ->action(function (Order $record, array $data): void {
                $sku = $data['supplier_sku'] ?? null;

                $order = DB::transaction(function () use ($record, $sku): ?Order {
                    $order = Order::query()->lockForUpdate()->find($record->id);

                    if ($order?->status !== OrderStatus::Paid) {
                        self::warn('Order tidak lagi berstatus Dibayar, tidak ada yang dikirim.');

                        return null;
                    }

                    if (filled($sku)) {
                        if (! array_key_exists($sku, SupplierGateways::forOrder($order)->alternativeSkus($order))) {
                            self::warn('SKU pengganti tidak valid, tidak ada yang dikirim.');

                            return null;
                        }

                        // SKU asli tetap tercatat di api_logs lewat payload tiap percobaan kirim.
                        Log::info('Admin mengganti SKU order sebelum kirim ulang.', [
                            'invoice' => $order->invoice,
                            'from' => $order->supplier_sku,
                            'to' => $sku,
                            'admin_id' => auth()->id(),
                        ]);
                        $order->update(['supplier_sku' => $sku]);
                    }

                    return $order;
                });

                if ($order === null) {
                    return;
                }

                SendTopupToSupplier::dispatch($order);

                Notification::make()
                    ->title('Masuk antrean pengiriman')
                    ->body('Jika pengiriman order ini sedang berjalan, permintaan ini diabaikan. Cek status beberapa saat lagi.')
                    ->success()
                    ->send();
            });
    }

    /**
     * Aksi massal selalu memakai SKU asli; penggantian SKU hanya lewat aksi per order.
     */
    public static function makeBulk(): BulkAction
    {
        return BulkAction::make('resendToSupplierBulk')
            ->label('Kirim ulang ke supplier')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                $paid = $records->filter(fn (Order $order): bool => $order->status === OrderStatus::Paid);
                $paid->each(fn (Order $order) => SendTopupToSupplier::dispatch($order));

                Notification::make()
                    ->title('Masuk antrean pengiriman')
                    ->body("{$paid->count()} order masuk antrean, {$records->count()} dipilih. Yang bukan berstatus Dibayar dilewati.")
                    ->success()
                    ->send();
            });
    }

    /**
     * @return array<string, string>
     */
    private static function alternativeSkus(Order $order): array
    {
        // Supplier tak dikenal tidak boleh membuat modal error; daftar kosong sudah cukup.
        return rescue(fn (): array => SupplierGateways::forOrder($order)->alternativeSkus($order), [], report: false);
    }

    private static function warn(string $message): void
    {
        Notification::make()->title('Tidak dikirim')->body($message)->warning()->send();
    }
}
