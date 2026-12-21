<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Jobs\SendTopupToSupplier;
use App\Models\Game;
use App\Models\MeloProduct;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResendToSupplierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    /**
     * Order `paid` dengan SKU asli kosong di katalog dan satu SKU pengganti aktif untuk barang yang sama.
     *
     * @return array{0: Order, 1: MeloProduct}
     */
    private function paidOrderWithAlternative(): array
    {
        $game = Game::factory()->create();
        MeloProduct::factory()->for($game)->create(['sku_code' => 'ML-A', 'name' => '70 Diamonds', 'type_name' => 'Diamonds', 'price' => 8000, 'status' => 'out_of_stock']);
        $alternative = MeloProduct::factory()->for($game)->create(['sku_code' => 'ML-B', 'name' => '70 Diamonds', 'type_name' => 'Diamonds', 'price' => 8300, 'status' => 'active']);
        $product = Product::factory()->for($game)->create(['supplier_sku' => 'ML-A']);
        $order = Order::factory()->paid()->create(['product_id' => $product->id, 'game_id' => $game->id, 'price' => 10000]);

        return [$order, $alternative];
    }

    public function test_resend_queues_the_send_job_for_a_paid_order_and_keeps_its_sku(): void
    {
        Queue::fake([SendTopupToSupplier::class]);
        $order = Order::factory()->paid()->create();
        $originalSku = $order->supplier_sku;

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('resendToSupplier')
            ->assertNotified('Masuk antrean pengiriman');

        Queue::assertPushed(SendTopupToSupplier::class, fn (SendTopupToSupplier $job): bool => $job->order->is($order));
        $this->assertSame($originalSku, $order->fresh()->supplier_sku);
    }

    /**
     * @return array<string, array{0: OrderStatus}>
     */
    public static function statusesThatCannotBeResent(): array
    {
        return collect(OrderStatus::cases())
            ->reject(fn (OrderStatus $status): bool => $status === OrderStatus::Paid)
            ->mapWithKeys(fn (OrderStatus $status): array => [$status->value => [$status]])
            ->all();
    }

    #[DataProvider('statusesThatCannotBeResent')]
    public function test_resend_is_hidden_unless_the_order_is_paid(OrderStatus $status): void
    {
        $order = Order::factory()->create(['status' => $status]);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionHidden('resendToSupplier');
    }

    public function test_resend_with_a_listed_alternative_sku_saves_it_and_queues_the_job(): void
    {
        Queue::fake([SendTopupToSupplier::class]);
        [$order, $alternative] = $this->paidOrderWithAlternative();

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('resendToSupplier', ['supplier_sku' => $alternative->sku_code])
            ->assertNotified('Masuk antrean pengiriman');

        $this->assertSame('ML-B', $order->fresh()->supplier_sku);
        Queue::assertPushed(SendTopupToSupplier::class, fn (SendTopupToSupplier $job): bool => $job->order->is($order));
    }

    public function test_resend_rejects_a_sku_that_is_not_a_listed_alternative(): void
    {
        Queue::fake([SendTopupToSupplier::class]);
        [$order] = $this->paidOrderWithAlternative();
        MeloProduct::factory()->for($order->game)->create(['sku_code' => 'ML-OTHER', 'name' => '86 Diamonds', 'type_name' => 'Diamonds', 'price' => 9000]);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('resendToSupplier', ['supplier_sku' => 'ML-OTHER'])
            ->assertHasActionErrors(['supplier_sku']);

        $this->assertSame('ML-A', $order->fresh()->supplier_sku);
        Queue::assertNothingPushed();
    }

    public function test_sku_picker_is_only_shown_when_the_order_has_alternatives(): void
    {
        [$withAlternative] = $this->paidOrderWithAlternative();
        $withoutAlternative = Order::factory()->paid()->create();

        Livewire::test(ViewOrder::class, ['record' => $withAlternative->getRouteKey()])
            ->mountAction('resendToSupplier')
            ->assertSchemaComponentVisible('supplier_sku', 'mountedActionSchema0');

        Livewire::test(ViewOrder::class, ['record' => $withoutAlternative->getRouteKey()])
            ->mountAction('resendToSupplier')
            ->assertSchemaComponentHidden('supplier_sku', 'mountedActionSchema0');
    }

    public function test_resend_from_the_order_table_queues_the_send_job(): void
    {
        Queue::fake([SendTopupToSupplier::class]);
        $order = Order::factory()->paid()->create();

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('resendToSupplier')->table($order))
            ->assertNotified('Masuk antrean pengiriman');

        Queue::assertPushed(SendTopupToSupplier::class, fn (SendTopupToSupplier $job): bool => $job->order->is($order));
    }

    public function test_bulk_resend_queues_only_paid_orders(): void
    {
        Queue::fake([SendTopupToSupplier::class]);
        $paid = Order::factory()->paid()->count(2)->create();
        $success = Order::factory()->create(['status' => OrderStatus::Success]);

        Livewire::test(ListOrders::class)
            ->selectTableRecords([...$paid->modelKeys(), $success->getKey()])
            ->callAction(TestAction::make('resendToSupplierBulk')->table()->bulk())
            ->assertNotified('Masuk antrean pengiriman');

        Queue::assertPushed(SendTopupToSupplier::class, 2);
        Queue::assertNotPushed(SendTopupToSupplier::class, fn (SendTopupToSupplier $job): bool => $job->order->is($success));
    }

    public function test_order_table_can_be_filtered_by_status(): void
    {
        $paid = Order::factory()->paid()->create();
        $pending = Order::factory()->create();

        Livewire::test(ListOrders::class)
            ->filterTable('status', OrderStatus::Paid->value)
            ->assertCanSeeTableRecords([$paid])
            ->assertCanNotSeeTableRecords([$pending]);
    }
}
