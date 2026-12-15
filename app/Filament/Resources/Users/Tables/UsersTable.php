<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('orders'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('email')
                    ->searchable(),
                TextColumn::make('whatsapp')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('role')
                    ->badge(),
                TextColumn::make('login_method')
                    ->label('Cara login')
                    ->state(fn (User $record): string => $record->loginMethodLabel())
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Google' ? 'info' : 'gray'),
                TextColumn::make('orders_count')
                    ->label('Pesanan')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('spent_today')
                    ->label('Belanja hari ini')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->default(0)
                    ->sortable(),
                TextColumn::make('spent_month')
                    ->label('Belanja bulan ini')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->default(0)
                    ->sortable(),
                TextColumn::make('spent_year')
                    ->label('Belanja tahun ini')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->default(0)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->options(collect(UserRole::cases())
                        ->reject(fn (UserRole $role): bool => $role === UserRole::Admin)
                        ->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->getLabel()])
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
