<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\OrderOutcomeChart;
use App\Filament\Widgets\PaymentMethodChart;
use App\Filament\Widgets\RevenueTrendChart;
use App\Filament\Widgets\SpendingOverview;
use App\Filament\Widgets\TopGamesChart;
use App\Models\Game;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Number;
use Livewire\Livewire;
use Tests\TestCase;

use function Livewire\invade;

class DashboardChartsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-09 10:00:00');
    }

    public function test_revenue_trend_fills_every_day_and_counts_only_success_in_period(): void
    {
        $this->order('2026-12-09 08:00:00', total: 10000);
        $this->order('2026-12-09 09:00:00', total: 5000);
        $this->order('2026-12-09 09:30:00', OrderStatus::Failed, total: 99000);
        $this->order('2026-12-03 00:00:00', total: 20000);
        $this->order('2026-12-02 23:59:59', total: 77000);

        $data = $this->data(RevenueTrendChart::class, ['period' => '7']);

        $this->assertCount(7, $data['labels']);
        $this->assertSame('03/12', $data['labels'][0]);
        $this->assertSame([20000, 0, 0, 0, 0, 0, 15000], $data['datasets'][0]['data']);
    }

    public function test_spending_overview_sums_success_orders_since_start_of_day_month_and_year(): void
    {
        $this->order('2026-12-09 08:00:00', total: 5000);
        $this->order('2026-12-01 00:00:00', total: 7000);
        $this->order('2026-01-01 00:00:00', total: 11000);
        $this->order('2025-12-31 23:59:59', total: 99000);
        $this->order('2026-12-09 09:00:00', OrderStatus::Failed, total: 50000);

        $stats = invade(new SpendingOverview)->getStats();
        $rupiah = fn (int $amount): string => Number::currency($amount, 'IDR', 'id', precision: 0);

        $this->assertSame($rupiah(5000), $stats[0]->getValue());
        $this->assertSame('1 transaksi sukses', $stats[0]->getDescription());
        $this->assertSame($rupiah(12000), $stats[1]->getValue());
        $this->assertSame($rupiah(23000), $stats[2]->getValue());
        $this->assertSame('3 transaksi sukses', $stats[2]->getDescription());
    }

    public function test_unknown_period_falls_back_to_default(): void
    {
        $data = $this->data(RevenueTrendChart::class, ['period' => '100000']);

        $this->assertCount(Dashboard::DEFAULT_PERIOD, $data['labels']);
    }

    public function test_order_outcome_splits_success_and_failed_per_day(): void
    {
        $this->order('2026-12-09 08:00:00');
        $this->order('2026-12-09 08:30:00', OrderStatus::Failed);
        $this->order('2026-12-09 08:45:00', OrderStatus::Expired);
        $this->order('2026-12-09 09:00:00', OrderStatus::Pending);
        $this->order('2026-12-08 09:00:00');

        $data = $this->data(OrderOutcomeChart::class, ['period' => '7']);

        $this->assertSame([0, 0, 0, 0, 0, 1, 1], $data['datasets'][0]['data']);
        $this->assertSame([0, 0, 0, 0, 0, 0, 2], $data['datasets'][1]['data']);
    }

    public function test_top_games_are_ranked_by_success_revenue(): void
    {
        $mlbb = Game::factory()->create(['name' => 'Mobile Legends']);
        $ff = Game::factory()->create(['name' => 'Free Fire']);
        $this->order('2026-12-09 08:00:00', total: 10000, game: $mlbb);
        $this->order('2026-12-09 08:00:00', total: 30000, game: $ff);
        $this->order('2026-12-09 08:00:00', OrderStatus::Failed, total: 90000, game: $mlbb);

        $data = $this->data(TopGamesChart::class);

        $this->assertSame(['Free Fire', 'Mobile Legends'], $data['labels']);
        $this->assertSame([30000, 10000], $data['datasets'][0]['data']);
    }

    public function test_payment_methods_group_revenue_and_label_missing_method(): void
    {
        $this->order('2026-12-09 08:00:00', total: 10000, method: 'QRIS');
        $this->order('2026-12-09 08:00:00', total: 15000, method: 'QRIS');
        $this->order('2026-12-09 08:00:00', total: 5000);

        $data = $this->data(PaymentMethodChart::class);

        $this->assertSame(['QRIS', 'Tidak diketahui'], $data['labels']);
        $this->assertSame([25000, 5000], $data['datasets'][0]['data']);
    }

    public function test_dashboard_shows_period_filter_and_charts(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(Dashboard::class)
            ->assertSee('Periode grafik')
            ->assertSeeLivewire(RevenueTrendChart::class)
            ->assertSeeLivewire(OrderOutcomeChart::class)
            ->assertSeeLivewire(TopGamesChart::class)
            ->assertSeeLivewire(PaymentMethodChart::class);
    }

    /**
     * @param  class-string<ChartWidget>  $widget
     * @param  array<string, mixed>|null  $filters
     * @return array<string, mixed>
     */
    private function data(string $widget, ?array $filters = null): array
    {
        $chart = new $widget;
        $chart->pageFilters = $filters;

        return invade($chart)->getData();
    }

    private function order(string $createdAt, OrderStatus $status = OrderStatus::Success, int $total = 1000, ?Game $game = null, ?string $method = null): Order
    {
        $product = Product::factory()->create($game ? ['game_id' => $game->id] : []);

        return Order::factory()->create([
            'product_id' => $product->id,
            'status' => $status,
            'total' => $total,
            'payment_method' => $method,
            'created_at' => $createdAt,
        ]);
    }
}
