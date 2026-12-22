<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ReadEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_history_shows_only_that_customer_newest_first(): void
    {
        Queue::fake();
        $product = Product::factory()->create(['stock' => 50]);

        foreach (['a@example.com', 'b@example.com', 'a@example.com'] as $email) {
            $this->postJson('/api/orders', [
                'email' => $email, 'name' => 'Test',
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])->assertCreated();
        }

        $this->getJson('/api/customers/orders?email=A@example.com')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', 3)
            ->assertJsonPath('data.1.id', 1);
    }

    public function test_order_history_errors(): void
    {
        $this->getJson('/api/customers/orders?email=nobody@example.com')->assertNotFound();
        $this->getJson('/api/customers/orders')->assertUnprocessable();
    }

    public function test_customer_lookup(): void
    {
        Customer::factory()->create(['name' => 'Thomas', 'email' => 'thomas@example.com']);

        $this->getJson('/api/customers?email=thomas@example.com')->assertJsonPath('data.name', 'Thomas');
    }

    public function test_low_stock_uses_the_configured_or_requested_threshold(): void
    {
        config(['store.low_stock_threshold' => 10]);
        foreach ([2, 9, 10, 30] as $stock) {
            Product::factory()->create(['stock' => $stock]);
        }

        // "Below 10" does not include 10 itself.
        $this->getJson('/api/products/low-stock')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.stock', 2)
            ->assertJsonPath('meta.threshold', 10);

        $this->getJson('/api/products/low-stock?threshold=31')->assertJsonCount(4, 'data');
        $this->getJson('/api/products/low-stock?threshold=abc')->assertUnprocessable();
    }

    public function test_billing_page_opens(): void
    {
        $this->get('/')->assertOk()->assertSee('Generate bill');
    }
}
