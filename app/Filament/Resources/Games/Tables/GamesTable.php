<?php

namespace App\Filament\Resources\Games\Tables;

use App\Filament\Resources\Games\Actions\SyncMeloProductsAction;
use App\Filament\Resources\Games\Schemas\GameForm;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GamesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category.name')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('slug')
                    ->searchable(),
                TextColumn::make('melo_brand_id')
                    ->label('Brand Melo')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('publisher')
                    ->searchable(),
                ImageColumn::make('thumbnail')
                    ->disk('public')
                    ->square()
                    ->imageHeight(40),
                TextColumn::make('banner')
                    ->searchable(),
                IconColumn::make('requires_zone_id')
                    ->boolean(),
                TextColumn::make('user_id_label')
                    ->searchable(),
                TextColumn::make('zone_id_label')
                    ->searchable(),
                TextColumn::make('user_id_regex')
                    ->label('Format User ID')
                    ->formatStateUsing(fn (?string $state): ?string => GameForm::describeIdPattern($state)),
                TextColumn::make('zone_id_regex')
                    ->label('Format Zone ID')
                    ->formatStateUsing(fn (?string $state): ?string => GameForm::describeIdPattern($state)),
                IconColumn::make('is_active')
                    ->boolean(),
                IconColumn::make('is_popular')
                    ->label('Trending')
                    ->boolean(),
                TextColumn::make('sort')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                SyncMeloProductsAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->missingBulkProcessingFailureNotificationMessage(fn (int $failureCount): string => "{$failureCount} game sudah punya pesanan sehingga tidak dihapus. Nonaktifkan lewat toggle \"Aktif\"."),
                ]),
            ]);
    }
}
