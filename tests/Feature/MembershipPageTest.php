<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MembershipPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['inertia.ssr.enabled' => false]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('member.index'))->assertRedirect(route('login'));
    }

    public function test_summary_only_counts_successful_orders_and_hides_rank(): void
    {
        $customer = User::factory()->create();

        Order::factory()->for($customer)->create(['status' => OrderStatus::Success, 'total' => 500_000]);
        Order::factory()->for($customer)->create(['status' => OrderStatus::Success, 'total' => 300_000]);
        Order::factory()->for($customer)->create(['status' => OrderStatus::Pending, 'total' => 5_000_000]);
        Order::factory()->for($customer)->create(['status' => OrderStatus::Failed, 'total' => 5_000_000]);

        $this->actingAs($customer)
            ->get(route('member.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->missing('tiers')
                ->missing('membership.currentTier')
                ->missing('membership.nextTier')
                ->missing('membership.progressPercent')
                ->where('membership.successOrders', 2)
                ->where('membership.lifetimeSpend', fn ($value): bool => is_string($value) && str_contains($value, '800.000')));
    }

    public function test_dashboard_shows_monthly_spend_for_current_month_only(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $customer = User::factory()->create();

        Order::factory()->for($customer)->create(['status' => OrderStatus::Success, 'total' => 100_000, 'created_at' => '2026-12-01 00:00:00']);
        Order::factory()->for($customer)->create(['status' => OrderStatus::Success, 'total' => 200_000, 'created_at' => '2026-11-30 23:59:59']);
        Order::factory()->for($customer)->create(['status' => OrderStatus::Pending, 'total' => 300_000, 'created_at' => '2026-12-10 12:00:00']);

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Member/Index')
                ->where('membership.monthLabel', 'Desember 2026')
                ->where('membership.monthlySpend', fn ($value): bool => is_string($value) && str_contains($value, '100.000'))
                ->where('membership.lifetimeSpend', fn ($value): bool => is_string($value) && str_contains($value, '300.000')));
    }

    /**
     * Rank belum tampil di halaman (ditunda ke update berikutnya), tapi logika tier tetap diuji lewat service.
     */
    public function test_tier_thresholds_for_next_update(): void
    {
        $membership = app(MembershipService::class);

        $this->assertSame('basic', $membership->currentTier(499_999)['key']);
        $this->assertSame('pro', $membership->nextTier(499_999)['key']);
        $this->assertSame(99, $membership->progressPercent(499_999));

        $this->assertSame('pro', $membership->currentTier(500_000)['key']);
        $this->assertSame(0, $membership->progressPercent(500_000));
        $this->assertSame(20, $membership->progressPercent(800_000));
        $this->assertSame(1_200_000, $membership->remainingToNext(800_000));

        $this->assertSame('elite', $membership->currentTier(2_000_000)['key']);
        $this->assertNull($membership->nextTier(2_000_000));
        $this->assertSame(100, $membership->progressPercent(2_000_000));
        $this->assertNull($membership->remainingToNext(2_000_000));
    }

    public function test_customer_only_sees_own_orders_with_explicit_props(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();

        $ownOrder = Order::factory()->for($customer)->create([
            'status' => OrderStatus::Success,
            'product_name' => '86 Diamonds',
            'supplier_reference' => 'SECRET-SUPPLIER-REF',
            'supplier_message' => 'Internal debug note',
        ]);

        Order::factory()->for($otherCustomer)->create(['product_name' => 'Order Orang Lain']);
        Order::factory()->create(['user_id' => null, 'product_name' => 'Order Guest']);

        $response = $this->actingAs($customer)
            ->get(route('member.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Member/Index')
                ->has('recentOrders', 1)
                ->where('recentOrders.0.invoice', $ownOrder->invoice)
                ->where('recentOrders.0.productName', '86 Diamonds')
                ->where('recentOrders.0.url', route('invoice.show', $ownOrder))
                ->has('recentOrders.0.gameThumbnailUrl')
                ->missing('recentOrders.0.supplier_reference')
                ->missing('recentOrders.0.supplier_message'));

        $response->assertDontSee('Order Orang Lain');
        $response->assertDontSee('Order Guest');
        $response->assertDontSee('SECRET-SUPPLIER-REF');
    }
}
