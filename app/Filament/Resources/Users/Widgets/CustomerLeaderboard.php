<?php

namespace App\Filament\Resources\Users\Widgets;

use App\Filament\Pages\LeaderboardSettings;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Pelanggan dengan total belanja terbesar. Periode dan jumlah baris diatur di
 * Pengaturan > Leaderboard; belanja dari `User::withSpending()` hanya untuk periode terpilih.
 * `groupBy` pada primary key hanya agar SQLite (test) menerima HAVING; di MySQL tidak mengubah hasil.
 */
class CustomerLeaderboard extends TableWidget
{
    public function table(Table $table): Table
    {
        $period = LeaderboardSettings::period();
        $spent = "spent_{$period}";

        return $table
            ->query(fn () => User::query()
                ->customers()
                ->withSpending([$period])
                ->groupBy('users.id')
                ->having($spent, '>', 0)
                ->orderByDesc($spent)
                ->orderBy('id')
                ->limit(LeaderboardSettings::limit()))
            ->heading('Leaderboard belanja: '.LeaderboardSettings::PERIODS[$period])
            ->description('Diatur di Pengaturan > Leaderboard')
            ->paginated(false)
            ->emptyStateHeading('Belum ada pembelian pada periode ini')
            ->columns([
                TextColumn::make('rank')
                    ->label('#')
                    ->rowIndex(),
                TextColumn::make('name')
                    ->label('Nama'),
                TextColumn::make('email'),
                TextColumn::make($spent)
                    ->label('Total belanja')
                    ->money('IDR', locale: 'id', decimalPlaces: 0),
            ]);
    }
}
