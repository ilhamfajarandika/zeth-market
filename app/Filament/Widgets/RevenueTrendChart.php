<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Pages\Dashboard;
use App\Models\Order;
use Carbon\CarbonPeriod;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Omzet harian dari order sukses (per `created_at`, sama dengan kartu "Omzet hari ini").
 */
class RevenueTrendChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Omzet harian';

    protected ?string $description = 'Total order sukses per hari';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $start = Dashboard::periodStart($this->pageFilters);

        $revenue = Order::query()
            ->where('status', OrderStatus::Success)
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) AS day, SUM(total) AS revenue')
            ->groupBy('day')
            ->pluck('revenue', 'day');

        $days = collect(CarbonPeriod::create($start, today()));

        return [
            'datasets' => [[
                'label' => 'Omzet',
                'data' => $days->map(fn ($day): int => (int) ($revenue[$day->toDateString()] ?? 0))->all(),
                'borderColor' => '#338ced',
                'backgroundColor' => '#338ced',
                'borderWidth' => 2,
                'pointRadius' => 0,
                'pointHitRadius' => 8,
                'tension' => 0.3,
            ]],
            'labels' => $days->map(fn ($day): string => $day->format('d/m'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): RawJs
    {
        return ChartFormat::rupiahOptions(axis: 'y');
    }
}
