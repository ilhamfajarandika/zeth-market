<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Pages\Dashboard;
use App\Models\Order;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * 10 game dengan omzet order sukses terbesar dalam periode.
 */
class TopGamesChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Game terlaris';

    protected ?string $description = '10 game dengan omzet terbesar';

    protected ?string $maxHeight = '320px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $rows = Order::query()
            ->join('games', 'games.id', '=', 'orders.game_id')
            ->where('orders.status', OrderStatus::Success)
            ->where('orders.created_at', '>=', Dashboard::periodStart($this->pageFilters))
            ->selectRaw('games.name AS name, SUM(orders.total) AS revenue')
            ->groupBy('games.id', 'games.name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        return [
            'datasets' => [[
                'label' => 'Omzet',
                'data' => $rows->map(fn ($row): int => (int) $row->revenue)->all(),
                'backgroundColor' => '#338ced',
                'borderRadius' => 4,
            ]],
            'labels' => $rows->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): RawJs
    {
        return ChartFormat::rupiahOptions(axis: 'x');
    }
}
