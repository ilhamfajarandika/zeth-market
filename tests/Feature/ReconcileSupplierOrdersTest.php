<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ReconcileSupplierOrdersTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = 'https://melo.test/api/v1/h2h';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.melo.base_url' => self::BASE_URL,
            'services.melo.api_key' => 'test-api-key',
            'services.melo.secret_key' => 'test-secret-key',
        ]);

        User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function processingOrder(array $attributes = []): Order
    {
        return Order::factory()->paid()->create([
            'status' => OrderStatus::Processing,
            'supplier_reference' => 'trx-1',
            'supplier_status' => 'pending',
            ...$attributes,
        ]);
    }

    private function statusUrl(Order $order): string
    {
        return self::BASE_URL.'/transaction/'.$order->invoice;
    }

    public function test_stale_processing_order_is_completed_from_the_supplier_status(): void
    {
        $order = $this->processingOrder();
        Http::fake([$this->statusUrl($order) => Http::response(['data' => ['id' => 'trx-1', 'status' => 'success', 'serial_number' => 'SN-77']])]);
        $this->travel(11)->minutes();

        $this->artisan('supplier:reconcile-orders')->assertSuccessful();

        $order->refresh();
        $this->assertSame(OrderStatus::Success, $order->status);
        $this->assertSame('SN-77', $order->serial_number);
        Http::assertSentCount(1);
    }

    public function test_stale_processing_order_is_failed_when_the_supplier_failed_it(): void
    {
        $order = $this->processingOrder();
        Http::fake([$this->statusUrl($order) => Http::response(['data' => ['id' => 'trx-1', 'status' => 'failed', 'message' => 'Gagal di provider']])]);
        $this->travel(11)->minutes();

        $this->artisan('supplier:reconcile-orders')->assertSuccessful();

        $this->assertSame(OrderStatus::Failed, $order->fresh()->status);
    }

    public function test_pending_supplier_status_keeps_the_order_processing(): void
    {
        $order = $this->processingOrder();
        Http::fake([$this->statusUrl($order) => Http::response(['data' => ['id' => 'trx-1', 'status' => 'pending']])]);
        $this->travel(11)->minutes();

        $this->artisan('supplier:reconcile-orders')->assertSuccessful();

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }

    public function test_recently_updated_processing_order_is_not_checked(): void
    {
        $order = $this->processingOrder();
        Http::fake([$this->statusUrl($order) => Http::response(['data' => ['status' => 'success']])]);
        $this->travel(9)->minutes();

        $this->artisan('supplier:reconcile-orders')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }

    public function test_orders_that_are_not_processing_or_were_refunded_by_the_supplier_are_not_checked(): void
    {
        $paid = Order::factory()->paid()->create();
        $success = Order::factory()->create(['status' => OrderStatus::Success]);
        $refunded = $this->processingOrder(['supplier_status' => 'refunded']);
        Http::fake([self::BASE_URL.'/transaction/*' => Http::response(['data' => ['status' => 'success']])]);
        $this->travel(11)->minutes();

        $this->artisan('supplier:reconcile-orders')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(OrderStatus::Paid, $paid->fresh()->status);
        $this->assertSame(OrderStatus::Success, $success->fresh()->status);
        $this->assertSame(OrderStatus::Processing, $refunded->fresh()->status);
    }

    public function test_unconfirmed_supplier_answer_leaves_the_order_untouched_and_continues(): void
    {
        $unconfirmed = $this->processingOrder();
        $confirmed = $this->processingOrder();
        Http::fake([
            $this->statusUrl($unconfirmed) => Http::response(['message' => 'not found'], 404),
            $this->statusUrl($confirmed) => Http::response(['data' => ['id' => 'trx-2', 'status' => 'success', 'serial_number' => 'SN-2']]),
        ]);
        $this->travel(11)->minutes();

        $this->artisan('supplier:reconcile-orders')->assertSuccessful();

        $this->assertSame(OrderStatus::Processing, $unconfirmed->fresh()->status);
        $this->assertSame('pending', $unconfirmed->fresh()->supplier_status);
        $this->assertSame(OrderStatus::Success, $confirmed->fresh()->status);
    }

    public function test_order_with_an_unknown_supplier_is_reported_and_does_not_stop_the_others(): void
    {
        Exceptions::fake();
        $unknown = $this->processingOrder(['supplier' => 'digiflazz']);
        $known = $this->processingOrder();
        Http::fake([$this->statusUrl($known) => Http::response(['data' => ['id' => 'trx-2', 'status' => 'success', 'serial_number' => 'SN-2']])]);
        $this->travel(11)->minutes();

        $this->artisan('supplier:reconcile-orders')->assertSuccessful();

        Exceptions::assertReported(fn (RuntimeException $e): bool => str_contains($e->getMessage(), $unknown->invoice));
        $this->assertSame(OrderStatus::Processing, $unknown->fresh()->status);
        $this->assertSame(OrderStatus::Success, $known->fresh()->status);
    }

    public function test_reconcile_is_scheduled_every_ten_minutes_without_overlapping(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains($event->command, 'supplier:reconcile-orders'));

        $this->assertNotNull($event);
        $this->assertSame('*/10 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
