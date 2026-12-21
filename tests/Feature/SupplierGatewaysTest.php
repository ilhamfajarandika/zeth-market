<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Jobs\SendTopupToSupplier;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Supplier\MeloGateway;
use App\Services\Supplier\SupplierGateway;
use App\Services\Supplier\SupplierGateways;
use App\Services\Supplier\SupplierRejectedException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Alur kirim, kirim ulang, dan cek status hanya boleh bicara lewat SupplierGateway. Test di sini memakai gateway
 * palsu tanpa Http::fake: TestCase memblokir request liar, jadi satu panggilan ke Melo akan menggagalkan test.
 */
class SupplierGatewaysTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /**
     * Pasang gateway palsu sebagai adapter supplier `melo` (satu-satunya yang terdaftar).
     *
     * @param  array<string, mixed>|null  $sendResult
     * @param  array<string, mixed>|null  $checkResult
     * @param  array<string, string>  $alternatives
     */
    private function fakeGateway(?array $sendResult = null, ?array $checkResult = null, array $alternatives = [], ?SupplierRejectedException $rejection = null): SupplierGateway
    {
        $gateway = new class($sendResult, $checkResult, $alternatives, $rejection) implements SupplierGateway
        {
            /** @var list<string> */
            public array $calls = [];

            /**
             * @param  array<string, mixed>|null  $sendResult
             * @param  array<string, mixed>|null  $checkResult
             * @param  array<string, string>  $alternatives
             */
            public function __construct(private ?array $sendResult, private ?array $checkResult, private array $alternatives, private ?SupplierRejectedException $rejection) {}

            public function send(Order $order): ?array
            {
                $this->calls[] = 'send:'.$order->invoice.':'.$order->supplier_sku;

                return $this->rejection === null ? $this->sendResult : throw $this->rejection;
            }

            public function check(Order $order): ?array
            {
                $this->calls[] = 'check:'.$order->invoice;

                return $this->checkResult;
            }

            public function alternativeSkus(Order $order): array
            {
                return $this->alternatives;
            }
        };

        app()->instance(MeloGateway::class, $gateway);

        return $gateway;
    }

    // --- Resolver ----------------------------------------------------------

    public function test_gateway_is_resolved_from_the_order_snapshot_not_from_the_current_product(): void
    {
        $order = Order::factory()->paid()->create();
        $order->product->update(['supplier' => 'other-supplier']);

        $this->assertInstanceOf(MeloGateway::class, SupplierGateways::forOrder($order->fresh()));
    }

    /**
     * @return array<string, array{0: string|null}>
     */
    public static function unresolvableSuppliers(): array
    {
        return [
            'missing' => [null],
            'retired supplier' => ['digiflazz'],
        ];
    }

    #[DataProvider('unresolvableSuppliers')]
    public function test_unknown_or_missing_supplier_throws_an_error_naming_the_invoice(?string $supplier): void
    {
        $order = Order::factory()->paid()->create(['supplier' => $supplier]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($order->invoice);

        SupplierGateways::forOrder($order);
    }

    // --- Pemakai kontrak ---------------------------------------------------

    public function test_send_job_moves_a_paid_order_to_processing_through_the_contract(): void
    {
        $gateway = $this->fakeGateway(sendResult: ['id' => 'x-1', 'status' => 'pending']);
        $order = Order::factory()->paid()->create();

        SendTopupToSupplier::dispatchSync($order);

        $order->refresh();
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertSame('x-1', $order->supplier_reference);
        $this->assertSame(["send:{$order->invoice}:{$order->supplier_sku}"], $gateway->calls);
    }

    public function test_send_job_checks_the_supplier_when_the_send_result_is_unknown(): void
    {
        $gateway = $this->fakeGateway(sendResult: null, checkResult: ['id' => 'x-1', 'status' => 'processing']);
        $order = Order::factory()->paid()->create();

        SendTopupToSupplier::dispatchSync($order);

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
        $this->assertSame(["send:{$order->invoice}:{$order->supplier_sku}", "check:{$order->invoice}"], $gateway->calls);
    }

    public function test_send_job_keeps_the_order_paid_and_alerts_admins_when_the_supplier_rejects_it(): void
    {
        $this->fakeGateway(rejection: new SupplierRejectedException('SKU kosong'));
        $order = Order::factory()->paid()->create();

        SendTopupToSupplier::dispatchSync($order);

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame('SKU kosong', $order->supplier_message);
        $this->assertSame('Pengiriman top up ke supplier bermasalah', $this->admin->notifications()->sole()->data['title']);
    }

    public function test_reconcile_command_applies_the_status_from_the_contract(): void
    {
        $this->fakeGateway(checkResult: ['id' => 'x-1', 'status' => 'success', 'serial_number' => 'SN-5']);
        $order = Order::factory()->paid()->create(['status' => OrderStatus::Processing, 'supplier_status' => 'pending']);
        $this->travel(11)->minutes();

        $this->artisan('supplier:reconcile-orders')->assertSuccessful();

        $order->refresh();
        $this->assertSame(OrderStatus::Success, $order->status);
        $this->assertSame('SN-5', $order->serial_number);
    }

    public function test_resend_action_offers_and_saves_the_alternatives_of_the_contract(): void
    {
        Queue::fake([SendTopupToSupplier::class]);
        $this->fakeGateway(alternatives: ['FAKE-2' => 'FAKE-2 · Rp 9.000']);
        $order = Order::factory()->paid()->create(['supplier_sku' => 'FAKE-1']);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('resendToSupplier', ['supplier_sku' => 'FAKE-2'])
            ->assertNotified('Masuk antrean pengiriman');

        $this->assertSame('FAKE-2', $order->fresh()->supplier_sku);
        Queue::assertPushed(SendTopupToSupplier::class, fn (SendTopupToSupplier $job): bool => $job->order->is($order));
    }

    public function test_order_keeps_its_own_sku_when_the_product_sku_changes_later(): void
    {
        $gateway = $this->fakeGateway(sendResult: ['id' => 'x-1', 'status' => 'pending']);
        $product = Product::factory()->create(['supplier_sku' => 'OLD-SKU']);
        $order = Order::factory()->paid()->for($product)->create();
        $product->update(['supplier_sku' => 'NEW-SKU']);

        SendTopupToSupplier::dispatchSync($order);

        $this->assertSame(["send:{$order->invoice}:OLD-SKU"], $gateway->calls);
    }
}
