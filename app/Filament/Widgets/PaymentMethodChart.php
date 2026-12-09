<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Pages\Dashboard;
use App\Models\Order;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Omzet order sukses per metode pembayaran dalam periode.
 */
class PaymentMethodChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    protected ?string $heading = 'Metode pembayaran';

    protected ?string $description = 'Omzet per metode bayar';

    protected ?string $maxHeight = '320px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $rows = Order::query()
            ->where('status', OrderStatus::Success)
            ->where('created_at', '>=', Dashboard::periodStart($this->pageFilters))
            ->selectRaw('payment_method, SUM(total) AS revenue')
            ->groupBy('payment_method')
            ->orderByDesc('revenue')
            ->get();

        return [
            'datasets' => [[
                'label' => 'Omzet',
                'data' => $rows->map(fn ($row): int => (int) $row->revenue)->all(),
                'backgroundColor' => '#338ced',
                'borderRadius' => 4,
            ]],
            'labels' => $rows->map(fn ($row): string => $row->payment_method ?? 'Tidak diketahui')->all(),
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
