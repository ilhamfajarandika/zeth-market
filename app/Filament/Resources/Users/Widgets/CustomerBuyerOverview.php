<?php

namespace App\Filament\Resources\Users\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Jumlah pembeli unik per periode dibanding periode sebelumnya.
 * Pembeli = order sudah dibayar (Dibayar/Diproses/Sukses), dihitung per `paid_at`;
 * member dihitung per akun, guest per email.
 */
class CustomerBuyerOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $today = CarbonImmutable::today();
        $lastWeek = $today->startOfWeek(CarbonImmutable::MONDAY)->subWeek();
        $lastMonth = $today->startOfMonth()->subMonth();

        return [
            $this->compare('Pembeli hari ini', 'kemarin', $today, $today->addDay(), $today->subDay()),
            $this->compare('Pembeli minggu lalu', 'minggu sebelumnya', $lastWeek, $lastWeek->addWeek(), $lastWeek->subWeek()),
            $this->compare('Pembeli bulan lalu', 'bulan sebelumnya', $lastMonth, $lastMonth->addMonth(), $lastMonth->subMonth()),
        ];
    }

    /**
     * Periode sekarang [start, end) dibanding [previousStart, start).
     */
    private function compare(string $label, string $previousLabel, CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $previousStart): Stat
    {
        $current = $this->buyers($start, $end);
        $previous = $this->buyers($previousStart, $start);
        $diff = $current - $previous;

        $change = match (true) {
            $previous === 0 && $current === 0 => 'sama',
            $previous === 0 => 'baru',
            default => sprintf('%+d%%', round($diff / $previous * 100)),
        };

        return Stat::make($label, $current)
            ->description(ucfirst($previousLabel).": {$previous} ({$change})")
            ->descriptionIcon(match (true) {
                $diff > 0 => Heroicon::ArrowTrendingUp,
                $diff < 0 => Heroicon::ArrowTrendingDown,
                default => Heroicon::Minus,
            })
            ->color(match (true) {
                $diff > 0 => 'success',
                $diff < 0 => 'danger',
                default => 'gray',
            });
    }

    private function buyers(CarbonImmutable $from, CarbonImmutable $until): int
    {
        return (int) Order::query()
            ->whereIn('status', [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Success])
            ->where('paid_at', '>=', $from)
            ->where('paid_at', '<', $until)
            ->selectRaw('COUNT(DISTINCT user_id) + COUNT(DISTINCT CASE WHEN user_id IS NULL THEN email END) AS buyers')
            ->value('buyers');
    }
}
