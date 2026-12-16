<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Pages\LeaderboardSettings;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Widgets\CustomerLeaderboard;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 10:00:00');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_default_ranks_customers_by_spending_this_month(): void
    {
        $budi = $this->customer(['name' => 'Budi']);
        $sari = $this->customer(['name' => 'Sari']);
        $tamu = $this->customer(['name' => 'Tanpa Belanja']);
        $gagal = $this->customer(['name' => 'Hanya Gagal']);
        $lama = $this->customer(['name' => 'Bulan Lalu']);

        $this->spend($budi, 5000, '2026-12-02 08:00:00');
        $this->spend($budi, 7000, '2026-12-15 08:00:00');
        $this->spend($sari, 20000, '2026-12-10 08:00:00');
        $this->spend($gagal, 90000, '2026-12-10 08:00:00', OrderStatus::Failed);
        $this->spend($lama, 90000, '2026-11-30 23:59:59');

        Livewire::test(CustomerLeaderboard::class)
            ->assertCanSeeTableRecords([$sari, $budi], inOrder: true)
            ->assertCanNotSeeTableRecords([$tamu, $gagal, $lama])
            ->assertTableColumnStateSet('spent_month', 20000, $sari);
    }

    public function test_admin_never_appears_on_the_leaderboard(): void
    {
        $admin = User::factory()->admin()->create();
        $this->spend($admin, 99000, '2026-12-10 08:00:00');

        Livewire::test(CustomerLeaderboard::class)->assertCanNotSeeTableRecords([$admin]);
    }

    public function test_period_and_limit_follow_the_settings(): void
    {
        $budi = $this->customer();
        $sari = $this->customer();
        $dewi = $this->customer();
        $this->spend($budi, 1000, '2026-12-15 08:00:00');
        $this->spend($sari, 9000, '2026-03-01 08:00:00');
        $this->spend($dewi, 2000, '2026-03-02 08:00:00');
        Setting::create(['key' => 'leaderboard_period', 'value' => 'year']);
        Setting::create(['key' => 'leaderboard_limit', 'value' => '5']);

        Livewire::test(CustomerLeaderboard::class)
            ->assertCanSeeTableRecords([$sari, $dewi, $budi], inOrder: true);

        Setting::where('key', 'leaderboard_period')->first()->update(['value' => 'today']);

        Livewire::test(CustomerLeaderboard::class)
            ->assertCanSeeTableRecords([$budi])
            ->assertCanNotSeeTableRecords([$sari, $dewi]);
    }

    public function test_only_the_selected_period_is_computed_in_sql(): void
    {
        $this->spend($this->customer(), 1000, '2026-12-10 08:00:00');

        foreach (['today', 'month', 'year'] as $period) {
            Setting::updateOrCreate(['key' => 'leaderboard_period'], ['value' => $period]);
            DB::flushQueryLog();
            DB::enableQueryLog();

            Livewire::test(CustomerLeaderboard::class);

            $sql = collect(DB::getQueryLog())->pluck('query')->implode(' ');
            $this->assertSame(1, substr_count($sql, 'sum("orders"."total")'), $period);
            $this->assertStringContainsString("as \"spent_{$period}\"", $sql);
        }
    }

    public function test_invalid_stored_settings_fall_back_to_defaults(): void
    {
        Setting::create(['key' => 'leaderboard_period', 'value' => 'decade']);
        Setting::create(['key' => 'leaderboard_limit', 'value' => '9999']);

        $this->assertSame(LeaderboardSettings::DEFAULT_PERIOD, LeaderboardSettings::period());
        $this->assertSame(LeaderboardSettings::DEFAULT_LIMIT, LeaderboardSettings::limit());
    }

    public function test_limit_caps_the_number_of_rows(): void
    {
        Setting::create(['key' => 'leaderboard_limit', 'value' => '5']);
        $customers = collect(range(1, 7))->map(fn (int $n): User => $this->customer());
        $customers->each(fn (User $user, int $n) => $this->spend($user, ($n + 1) * 1000, '2026-12-10 08:00:00'));

        Livewire::test(CustomerLeaderboard::class)
            ->assertCanSeeTableRecords($customers->reverse()->take(5)->values(), inOrder: true)
            ->assertCanNotSeeTableRecords($customers->take(2));
    }

    public function test_admin_can_save_leaderboard_settings(): void
    {
        Livewire::test(LeaderboardSettings::class)
            ->assertFormSet(['period' => 'month', 'limit' => 10])
            ->fillForm(['period' => 'year', 'limit' => 20])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('year', LeaderboardSettings::period());
        $this->assertSame(20, LeaderboardSettings::limit());
    }

    public function test_settings_reject_values_outside_the_options(): void
    {
        Livewire::test(LeaderboardSettings::class)
            ->fillForm(['period' => 'decade', 'limit' => 3])
            ->call('save')
            ->assertHasFormErrors(['period', 'limit']);
    }

    public function test_leaderboard_is_shown_on_customer_list(): void
    {
        Livewire::test(ListUsers::class)->assertSeeLivewire(CustomerLeaderboard::class);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function customer(array $attributes = []): User
    {
        return User::factory()->create(['role' => 'member', ...$attributes]);
    }

    private function spend(User $user, int $total, string $createdAt, OrderStatus $status = OrderStatus::Success): void
    {
        Order::factory()->create([
            'user_id' => $user->id,
            'status' => $status,
            'total' => $total,
            'created_at' => $createdAt,
        ]);
    }
}
