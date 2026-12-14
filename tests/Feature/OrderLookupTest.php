<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_invoice_redirects_to_it_ignoring_case_and_spaces(): void
    {
        $order = Order::factory()->create();

        $this->post(route('cek-pesanan.find'), ['invoice' => '  '.strtolower($order->invoice).' '])
            ->assertRedirect(route('invoice.show', $order));
    }

    public function test_unknown_invoice_returns_to_the_form_with_an_error_instead_of_a_404(): void
    {
        $this->from(route('cek-pesanan'))
            ->post(route('cek-pesanan.find'), ['invoice' => 'INV-NGAWUR-123'])
            ->assertRedirect(route('cek-pesanan'))
            ->assertSessionHasErrors('invoice');
    }

    public function test_blank_invoice_is_reported_as_not_found(): void
    {
        $this->post(route('cek-pesanan.find'), [])->assertSessionHasErrors('invoice');
    }

    public function test_lookups_are_throttled_per_ip(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post(route('cek-pesanan.find'), ['invoice' => 'INV-NGAWUR-123']);
        }

        $this->post(route('cek-pesanan.find'), ['invoice' => 'INV-NGAWUR-123'])->assertTooManyRequests();
    }
}
