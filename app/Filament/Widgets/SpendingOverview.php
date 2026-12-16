<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonInterface;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

/**
 * Total belanja harian, bulanan, dan tahunan: semua order sukses (member dan tamu) per `created_at`,
 * definisi yang sama dengan kolom belanja di halaman Pelanggan.
 */
class SpendingOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        return [
            $this->spending('Belanja hari ini', today()),
            $this->spending('Belanja bulan ini', now()->startOfMonth()),
            $this->spending('Belanja tahun ini', now()->startOfYear()),
        ];
    }

    private function spending(string $label, CarbonInterface $since): Stat
    {
        $orders = Order::query()
            ->where('status', OrderStatus::Success)
            ->where('created_at', '>=', $since);

        return Stat::make($label, Number::currency((int) $orders->sum('total'), 'IDR', 'id', precision: 0))
            ->description($orders->count().' transaksi sukses');
    }
}
