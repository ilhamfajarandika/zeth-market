<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')
                    ->label('Nama'),
                TextEntry::make('email'),
                TextEntry::make('whatsapp')
                    ->placeholder('-'),
                TextEntry::make('role')
                    ->badge(),
                TextEntry::make('login_method')
                    ->label('Cara login')
                    ->state(fn (User $record): string => $record->loginMethodLabel())
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Google' ? 'info' : 'gray'),
                TextEntry::make('orders_count')
                    ->label('Jumlah pesanan')
                    ->state(fn (User $record): int => $record->orders()->count()),
                TextEntry::make('spent_today')
                    ->label('Belanja hari ini')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->default(0),
                TextEntry::make('spent_month')
                    ->label('Belanja bulan ini')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->default(0),
                TextEntry::make('spent_year')
                    ->label('Belanja tahun ini')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->default(0),
                TextEntry::make('created_at')
                    ->label('Terdaftar')
                    ->dateTime(),
                RepeatableEntry::make('orders')
                    ->label('Riwayat pesanan')
                    ->placeholder('Belum ada pesanan')
                    ->columns(6)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('invoice'),
                        TextEntry::make('product_name')
                            ->label('Produk'),
                        TextEntry::make('payment_method')
                            ->label('Metode bayar')
                            ->placeholder('-'),
                        TextEntry::make('fee')
                            ->label('Potongan (fee)')
                            ->money('IDR', locale: 'id', decimalPlaces: 0),
                        TextEntry::make('total')
                            ->money('IDR', locale: 'id', decimalPlaces: 0),
                        TextEntry::make('status')
                            ->badge(),
                    ]),
            ]);
    }
}
