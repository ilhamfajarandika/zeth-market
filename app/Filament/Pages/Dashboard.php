<?php

namespace App\Filament\Pages;

use Carbon\CarbonImmutable;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;

/**
 * Dashboard admin dengan satu filter periode untuk semua grafik analisa.
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public const PERIODS = [7 => '7 hari terakhir', 30 => '30 hari terakhir', 90 => '90 hari terakhir'];

    public const DEFAULT_PERIOD = 30;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('period')
                ->label('Periode grafik')
                ->options(self::PERIODS)
                ->default(self::DEFAULT_PERIOD)
                ->selectablePlaceholder(false),
        ]);
    }

    /**
     * Hari pertama periode (inklusif). Nilai filter datang dari URL, jadi di luar PERIODS jatuh ke default.
     *
     * @param  array<string, mixed>|null  $filters
     */
    public static function periodStart(?array $filters): CarbonImmutable
    {
        $days = (int) ($filters['period'] ?? self::DEFAULT_PERIOD);
        $days = array_key_exists($days, self::PERIODS) ? $days : self::DEFAULT_PERIOD;

        return CarbonImmutable::today()->subDays($days - 1);
    }
}
