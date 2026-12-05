<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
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

    public function test_guest_can_view_membership_tiers_without_personal_data(): void
    {
        $this->get(route('member.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Member/Index')
                ->has('tiers', 3)
                ->where('tiers.0.key', 'basic')
                ->where('tiers.1.key', 'pro')
                ->where('tiers.2.key', 'elite')
                ->where('membership', null)
                ->has('recentOrders', 0));
    }

    public function test_level_only_counts_successful_orders(): void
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
                ->where('membership.currentTier.key', 'pro')
                ->where('membership.nextTier.key', 'elite')
                ->where('membership.successOrders', 2)
                ->where('membership.progressPercent', 20)
                ->where('membership.lifetimeSpend', fn ($value): bool => is_string($value) && str_contains($value, '800.000'))
                ->where('membership.remainingToNext', fn ($value): bool => is_string($value) && str_contains($value, '1.200.000')));
    }

    public function test_customer_stays_basic_below_pro_threshold(): void
    {
        $customer = User::factory()->create();
        Order::factory()->for($customer)->create(['status' => OrderStatus::Success, 'total' => 499_999]);

        $this->actingAs($customer)
            ->get(route('member.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('membership.currentTier.key', 'basic')
                ->where('membership.nextTier.key', 'pro')
                ->where('membership.progressPercent', 99));
    }

    public function test_customer_reaches_pro_at_exact_threshold(): void
    {
        $customer = User::factory()->create();
        Order::factory()->for($customer)->create(['status' => OrderStatus::Success, 'total' => 500_000]);

        $this->actingAs($customer)
            ->get(route('member.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('membership.currentTier.key', 'pro')
                ->where('membership.nextTier.key', 'elite')
                ->where('membership.progressPercent', 0));
    }

    public function test_elite_is_the_highest_tier(): void
    {
        $customer = User::factory()->create();
        Order::factory()->for($customer)->create(['status' => OrderStatus::Success, 'total' => 2_000_000]);

        $this->actingAs($customer)
            ->get(route('member.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('membership.currentTier.key', 'elite')
                ->where('membership.nextTier', null)
                ->where('membership.progressPercent', 100)
                ->where('membership.remainingToNext', null));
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
                ->missing('recentOrders.0.supplier_reference')
                ->missing('recentOrders.0.supplier_message'));

        $response->assertDontSee('Order Orang Lain');
        $response->assertDontSee('Order Guest');
        $response->assertDontSee('SECRET-SUPPLIER-REF');
    }
}
