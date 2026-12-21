<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\MeloProduct;
use App\Models\Order;
use App\Models\Product;
use App\Services\Supplier\MeloGateway;
use App\Services\Supplier\SupplierRejectedException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MeloGatewayTest extends TestCase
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
            'services.melo.sandbox' => true,
        ]);
    }

    private function gateway(): MeloGateway
    {
        return app(MeloGateway::class);
    }

    // --- send() ------------------------------------------------------------

    public function test_send_returns_the_transaction_data_when_the_supplier_accepts_the_order(): void
    {
        Http::fake([self::BASE_URL.'/transaction' => Http::response(['data' => ['id' => 'trx-9', 'status' => 'pending']], 201)]);

        $data = $this->gateway()->send(Order::factory()->paid()->create());

        $this->assertSame(['id' => 'trx-9', 'status' => 'pending'], $data);
    }

    public function test_send_returns_null_when_the_supplier_answers_with_a_server_error(): void
    {
        Http::fake([self::BASE_URL.'/transaction' => Http::response(['message' => 'error'], 500)]);

        $this->assertNull($this->gateway()->send(Order::factory()->paid()->create()));
    }

    public function test_send_returns_null_when_the_connection_fails(): void
    {
        Http::fake([self::BASE_URL.'/transaction' => fn () => throw new ConnectionException('timeout')]);

        $this->assertNull($this->gateway()->send(Order::factory()->paid()->create()));
    }

    public function test_send_throws_with_the_supplier_message_when_the_order_is_rejected(): void
    {
        Http::fake([self::BASE_URL.'/transaction' => Http::response(['message' => 'Product unavailable'], 422)]);

        $this->expectException(SupplierRejectedException::class);
        $this->expectExceptionMessage('Product unavailable');

        $this->gateway()->send(Order::factory()->paid()->create());
    }

    public function test_send_throws_with_the_http_status_when_the_rejection_has_no_message(): void
    {
        Http::fake([self::BASE_URL.'/transaction' => Http::response([], 403)]);

        $this->expectException(SupplierRejectedException::class);
        $this->expectExceptionMessage('HTTP 403');

        $this->gateway()->send(Order::factory()->paid()->create());
    }

    // --- check() -----------------------------------------------------------

    public function test_check_returns_the_transaction_data_when_it_has_a_status(): void
    {
        $order = Order::factory()->paid()->create();
        Http::fake([self::BASE_URL.'/transaction/'.$order->invoice => Http::response(['data' => ['id' => 'trx-9', 'status' => 'success', 'serial_number' => 'SN-1']])]);

        $this->assertSame(['id' => 'trx-9', 'status' => 'success', 'serial_number' => 'SN-1'], $this->gateway()->check($order));
    }

    /**
     * @return array<string, array{0: int, 1: array<string, mixed>}>
     */
    public static function unconfirmedResponses(): array
    {
        return [
            'not found' => [404, ['message' => 'not found']],
            'server error' => [500, ['message' => 'error']],
            'rate limited' => [429, ['message' => 'too many requests']],
            'no status in body' => [200, ['data' => ['id' => 'trx-9']]],
            'no data in body' => [200, []],
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('unconfirmedResponses')]
    public function test_check_returns_null_when_the_supplier_does_not_confirm_a_transaction(int $status, array $body): void
    {
        $order = Order::factory()->paid()->create();
        Http::fake([self::BASE_URL.'/transaction/'.$order->invoice => Http::response($body, $status)]);

        $this->assertNull($this->gateway()->check($order));
    }

    public function test_check_returns_null_when_the_connection_fails(): void
    {
        $order = Order::factory()->paid()->create();
        Http::fake([self::BASE_URL.'/transaction/'.$order->invoice => fn () => throw new ConnectionException('timeout')]);

        $this->assertNull($this->gateway()->check($order));
    }

    // --- alternativeSkus() -------------------------------------------------

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function catalogItem(Game $game, string $sku, array $attributes = []): MeloProduct
    {
        return MeloProduct::factory()->for($game)->create([
            'sku_code' => $sku,
            'name' => '70 Diamonds',
            'type_name' => 'Diamonds',
            'price' => 8000,
            'status' => 'active',
            ...$attributes,
        ]);
    }

    private function orderForSku(Game $game, string $sku, int $price = 10000): Order
    {
        $product = Product::factory()->for($game)->create(['supplier_sku' => $sku]);

        return Order::factory()->paid()->create(['product_id' => $product->id, 'game_id' => $game->id, 'price' => $price]);
    }

    public function test_alternative_skus_list_only_active_skus_of_the_same_item_within_the_order_price_cheapest_first(): void
    {
        $game = Game::factory()->create();
        $this->catalogItem($game, 'ML-CURRENT', ['status' => 'out_of_stock']);
        $this->catalogItem($game, 'ML-B', ['price' => 8300]);
        $this->catalogItem($game, 'ML-C', ['price' => 8100]);
        $this->catalogItem($game, 'ML-EDGE', ['price' => 10000]);
        $this->catalogItem($game, 'ML-SPACED', ['name' => ' 70 diamonds ', 'type_name' => 'diamonds', 'price' => 9000]);
        $this->catalogItem($game, 'ML-OTHER-ITEM', ['name' => '86 Diamonds']);
        $this->catalogItem($game, 'ML-OTHER-TYPE', ['type_name' => 'Weekly Pass']);
        $this->catalogItem($game, 'ML-OUT-OF-STOCK', ['status' => 'out_of_stock']);
        $this->catalogItem($game, 'ML-TOO-EXPENSIVE', ['price' => 10001]);
        $this->catalogItem(Game::factory()->create(), 'ML-OTHER-GAME');

        $alternatives = $this->gateway()->alternativeSkus($this->orderForSku($game, 'ML-CURRENT'));

        $this->assertSame(['ML-C', 'ML-B', 'ML-SPACED', 'ML-EDGE'], array_keys($alternatives));
        $this->assertSame('ML-C · Rp 8.100', $alternatives['ML-C']);
    }

    public function test_alternative_skus_are_empty_when_the_current_sku_is_not_in_the_catalog(): void
    {
        $game = Game::factory()->create();
        $this->catalogItem($game, 'ML-B');

        $this->assertSame([], $this->gateway()->alternativeSkus($this->orderForSku($game, 'ML-GONE')));
    }

    public function test_items_without_a_type_only_match_other_items_without_a_type(): void
    {
        $game = Game::factory()->create();
        $this->catalogItem($game, 'ML-CURRENT', ['type_name' => null]);
        $this->catalogItem($game, 'ML-UNTYPED', ['type_name' => null]);
        $this->catalogItem($game, 'ML-TYPED', ['type_name' => 'Diamonds']);

        $alternatives = $this->gateway()->alternativeSkus($this->orderForSku($game, 'ML-CURRENT'));

        $this->assertSame(['ML-UNTYPED'], array_keys($alternatives));
    }
}
