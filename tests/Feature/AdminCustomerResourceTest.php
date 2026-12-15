<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCustomerResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_customer_pages(): void
    {
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($member)->get('/admin/users')->assertForbidden();
        $this->actingAs($member)->get("/admin/users/{$member->id}")->assertForbidden();
    }

    public function test_list_shows_customers_but_not_admins(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'member']);
        $this->actingAs($admin);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$customer])
            ->assertCanNotSeeTableRecords([$admin])
            ->assertActionDoesNotExist('create');
    }

    public function test_list_can_be_searched_and_shows_order_count(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $budi = User::factory()->create(['role' => 'member', 'name' => 'Budi Santoso']);
        $sari = User::factory()->create(['role' => 'member', 'name' => 'Sari Wulandari']);
        Order::factory()->count(2)->create(['user_id' => $budi->id]);

        Livewire::test(ListUsers::class)
            ->searchTable('Budi')
            ->assertCanSeeTableRecords([$budi])
            ->assertCanNotSeeTableRecords([$sari])
            ->assertTableColumnStateSet('orders_count', 2, $budi);
    }

    public function test_list_and_detail_show_daily_monthly_and_yearly_spending(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $this->actingAs(User::factory()->admin()->create());
        $budi = User::factory()->create(['role' => 'member']);
        $sari = User::factory()->create(['role' => 'member']);

        $this->spend($budi, 5000, '2026-12-15 08:00:00');
        $this->spend($budi, 7000, '2026-12-02 08:00:00');
        $this->spend($budi, 11000, '2026-03-01 08:00:00');
        $this->spend($budi, 99000, '2025-12-31 23:59:59');
        $this->spend($budi, 50000, '2026-12-15 09:00:00', OrderStatus::Failed);
        $this->spend($sari, 3000, '2026-12-15 09:00:00');

        Livewire::test(ListUsers::class)
            ->assertTableColumnStateSet('spent_today', 5000, $budi)
            ->assertTableColumnStateSet('spent_month', 12000, $budi)
            ->assertTableColumnStateSet('spent_year', 23000, $budi)
            ->sortTable('spent_year', 'desc')
            ->assertCanSeeTableRecords([$budi, $sari], inOrder: true);

        Livewire::test(ViewUser::class, ['record' => $budi->getKey()])->assertSee('23.000');
        Livewire::test(ViewUser::class, ['record' => $sari->getKey()])->assertSee('3.000');
    }

    public function test_customer_without_orders_shows_zero_spending(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $customer = User::factory()->create(['role' => 'member']);

        Livewire::test(ListUsers::class)
            ->assertTableColumnStateSet('spent_year', 0, $customer);
    }

    public function test_list_shows_login_method_column_per_customer(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $google = User::factory()->create(['role' => 'member', 'google_id' => 'google-123']);
        $form = User::factory()->create(['role' => 'member', 'google_id' => null]);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$google, $form])
            ->assertTableColumnStateSet('login_method', 'Google', $google)
            ->assertTableColumnStateSet('login_method', 'Email & password', $form);
    }

    public function test_customer_detail_shows_whether_login_is_google_or_email_password(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $google = User::factory()->create(['role' => 'member', 'google_id' => 'google-123']);
        $form = User::factory()->create(['role' => 'member', 'google_id' => null]);

        Livewire::test(ViewUser::class, ['record' => $google->getKey()])
            ->assertSee('Cara login')
            ->assertSee('Google')
            ->assertDontSee('Email & password');
        Livewire::test(ViewUser::class, ['record' => $form->getKey()])
            ->assertSee('Email &amp; password', false)
            ->assertDontSee('Google');
    }

    public function test_customer_detail_shows_payment_method_and_fee_per_order(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $customer = User::factory()->create(['role' => 'member']);
        Order::factory()->create(['user_id' => $customer->id, 'payment_method' => 'QRIS', 'fee' => 1234]);

        $this->get("/admin/users/{$customer->id}")
            ->assertOk()
            ->assertSee('QRIS')
            ->assertSee('1.234');
    }

    public function test_admin_record_cannot_be_viewed_and_customers_are_read_only(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'member']);
        $this->actingAs($admin);

        $this->get("/admin/users/{$admin->id}")->assertNotFound();
        $this->get("/admin/users/{$customer->id}")->assertOk();
        $this->get("/admin/users/{$customer->id}/edit")->assertNotFound();
        $this->get('/admin/users/create')->assertNotFound();

        Livewire::test(ViewUser::class, ['record' => $customer->getKey()])
            ->assertSee($customer->email)
            ->assertDontSee($customer->password);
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
