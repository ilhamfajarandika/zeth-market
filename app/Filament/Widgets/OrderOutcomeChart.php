<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Pages\Dashboard;
use App\Models\Order;
use Carbon\CarbonPeriod;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Jumlah order sukses vs gagal/kedaluwarsa per hari, untuk melihat tingkat kegagalan.
 */
class OrderOutcomeChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Transaksi harian';

    protected ?string $description = 'Order sukses dibanding gagal / kedaluwarsa (per tanggal order dibuat)';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $start = Dashboard::periodStart($this->pageFilters);
        $failed = [OrderStatus::Failed->value, OrderStatus::Expired->value];

        $rows = Order::query()
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) AS day')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS success', [OrderStatus::Success->value])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) AS failed', $failed)
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $days = collect(CarbonPeriod::create($start, today()));
        $series = fn (string $column): array => $days
            ->map(fn ($day): int => (int) ($rows[$day->toDateString()]->{$column} ?? 0))
            ->all();

        return [
            'datasets' => [
                ['label' => 'Sukses', 'data' => $series('success'), 'backgroundColor' => '#0aac23', 'borderRadius' => 4],
                ['label' => 'Gagal / kedaluwarsa', 'data' => $series('failed'), 'backgroundColor' => '#eb6263', 'borderRadius' => 4],
            ],
            'labels' => $days->map(fn ($day): string => $day->format('d/m'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'scales' => [
                'x' => ['stacked' => true],
                'y' => ['stacked' => true, 'beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
        ];
    }
}
