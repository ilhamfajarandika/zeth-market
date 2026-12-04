<?php

namespace App\Filament\Resources\GameAccounts\Tables;

use App\Enums\AccountStatus;
use App\Models\GameAccount;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class GameAccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('game'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('game.name')
                    ->label('Game')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Akun')
                    ->searchable(),
                TextColumn::make('price')
                    ->label('Harga jual')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),
                ToggleColumn::make('is_flash_sale')
                    ->label('Flash sale')
                    ->sortable(),
                TextColumn::make('public_info')
                    ->label('Info publik')
                    ->formatStateUsing(fn (GameAccount $record): ?string => $record->publicInfoText())
                    ->limit(40),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('sold_at')
                    ->label('Terjual')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('flash_sale')
                    ->label('Flash sale saja')
                    ->query(fn (Builder $query): Builder => $query->where('is_flash_sale', true))
                    ->toggle(),
                SelectFilter::make('status')
                    ->options(AccountStatus::class),
                SelectFilter::make('game_id')
                    ->label('Game')
                    ->relationship('game', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::flashSaleBulkAction(true),
                    self::flashSaleBulkAction(false),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Nyalakan atau matikan flash sale untuk item terpilih (P12). Harga tidak diubah.
     */
    private static function flashSaleBulkAction(bool $isOn): BulkAction
    {
        return BulkAction::make($isOn ? 'flashSaleOn' : 'flashSaleOff')
            ->label($isOn ? 'Nyalakan flash sale' : 'Matikan flash sale')
            ->icon($isOn ? Heroicon::OutlinedBolt : Heroicon::OutlinedBoltSlash)
            ->action(function (Collection $records) use ($isOn): void {
                $records->toQuery()->update(['is_flash_sale' => $isOn]);

                Notification::make()
                    ->title('Flash sale '.($isOn ? 'dinyalakan' : 'dimatikan')." untuk {$records->count()} item")
                    ->success()
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }
}
