<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Widgets\CustomerBuyerOverview;
use App\Models\Order;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

use function Livewire\invade;

class CustomerBuyerOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_unique_paid_buyers_today_against_yesterday(): void
    {
        $this->travelTo('2026-12-09 10:00:00');
        $budi = User::factory()->create();
        $sari = User::factory()->create();

        $this->order('2026-12-09 08:00:00', user: $budi);
        $this->order('2026-12-09 09:00:00', user: $budi);
        $this->order('2026-12-09 09:30:00', email: 'tamu@example.com');
        $this->order('2026-12-09 09:45:00', OrderStatus::Failed, user: $sari);
        Order::factory()->create(['user_id' => $sari->id]);
        $this->order('2026-12-08 23:59:59', user: $sari);

        $today = $this->stats()[0];

        $this->assertSame(2, $today->getValue());
        $this->assertSame('Kemarin: 1 (+100%)', $today->getDescription());
        $this->assertSame('success', $today->getColor());
    }

    public function test_compares_last_full_week_and_month_with_the_period_before(): void
    {
        $this->travelTo('2026-12-09 10:00:00');

        // Minggu lalu = Sen 30 Nov s.d. Min 6 Des; sebelumnya = 23–29 Nov.
        $this->order('2026-12-06 23:59:59');
        $this->order('2026-12-07 00:00:00');
        $this->order('2026-11-29 12:00:00');
        $this->order('2026-11-24 12:00:00');

        // Bulan lalu = November (24, 29, 2 Nov) = 3; Oktober = 1.
        $this->order('2026-11-02 12:00:00');
        $this->order('2026-10-31 23:59:59');

        [, $week, $month] = $this->stats();

        $this->assertSame(1, $week->getValue());
        $this->assertSame('Minggu sebelumnya: 2 (-50%)', $week->getDescription());
        $this->assertSame('danger', $week->getColor());

        $this->assertSame(3, $month->getValue());
        $this->assertSame('Bulan sebelumnya: 1 (+200%)', $month->getDescription());
    }

    public function test_last_month_does_not_overflow_on_the_31st(): void
    {
        $this->travelTo('2027-03-31 10:00:00');
        $this->order('2027-02-28 12:00:00');
        $this->order('2027-03-01 00:00:00');

        $month = $this->stats()[2];

        $this->assertSame(1, $month->getValue());
        $this->assertSame('Bulan sebelumnya: 0 (baru)', $month->getDescription());
    }

    public function test_widget_is_shown_on_customer_list(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListUsers::class)->assertSeeLivewire(CustomerBuyerOverview::class);
        Livewire::test(CustomerBuyerOverview::class)
            ->assertSeeInOrder(['Pembeli hari ini', 'Pembeli minggu lalu', 'Pembeli bulan lalu']);
    }

    private function order(string $paidAt, OrderStatus $status = OrderStatus::Success, ?User $user = null, ?string $email = null): Order
    {
        return Order::factory()->create([
            'status' => $status,
            'paid_at' => $paidAt,
            'user_id' => $user?->id,
            'email' => $email ?? fake()->unique()->safeEmail(),
        ]);
    }

    /**
     * @return array<int, Stat>
     */
    private function stats(): array
    {
        return invade(new CustomerBuyerOverview)->getStats();
    }
}
