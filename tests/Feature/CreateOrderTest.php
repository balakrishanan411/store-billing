<?php

namespace Tests\Feature;

use App\Jobs\SendOrderConfirmation;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreateOrderTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::factory()->create($attributes + ['price' => 50, 'tax_percentage' => 8, 'stock' => 10]);
    }

    private function order(array $items, array $extra = [])
    {
        return $this->postJson('/api/orders', $extra + [
            'email' => 'thomas@example.com',
            'name' => 'Thomas',
            'items' => $items,
        ]);
    }

    public function test_it_creates_an_order_with_totals_and_deducts_stock(): void
    {
        Queue::fake();
        $paste = $this->product();
        $biscuit = $this->product(['price' => 10, 'stock' => 20]);

        $this->order([
            ['product_id' => $paste->id, 'quantity' => 2],
            ['product_id' => $biscuit->id, 'quantity' => 5],
        ], ['amount_paid' => 200])
            ->assertCreated()
            ->assertJsonPath('data.subtotal', '150.00')
            ->assertJsonPath('data.tax_total', '12.00')
            ->assertJsonPath('data.grand_total', '162.00')
            ->assertJsonPath('data.items.0.line_total', '108.00')
            ->assertJsonPath('data.change.balance', '38.00');

        $this->assertSame(8, $paste->fresh()->stock);
        $this->assertSame(15, $biscuit->fresh()->stock);
        $this->assertDatabaseHas('customers', ['email' => 'thomas@example.com', 'name' => 'Thomas']);
        Queue::assertPushed(SendOrderConfirmation::class, 1);
    }

    public function test_insufficient_stock_saves_nothing_at_all(): void
    {
        Queue::fake();
        $enough = $this->product();
        $short = $this->product(['stock' => 1]);

        $this->order([
            ['product_id' => $enough->id, 'quantity' => 2],
            ['product_id' => $short->id, 'quantity' => 3],
        ])
            ->assertConflict()
            ->assertJsonPath('shortages.0.product_id', $short->id)
            ->assertJsonPath('shortages.0.requested', 3)
            ->assertJsonPath('shortages.0.available', 1);

        $this->assertSame(10, $enough->fresh()->stock);
        $this->assertSame(1, $short->fresh()->stock);
        $this->assertDatabaseEmpty('orders');
        $this->assertDatabaseEmpty('customers');
        Queue::assertNothingPushed();
    }

    public function test_the_last_units_can_be_sold(): void
    {
        $product = $this->product(['stock' => 3]);

        $this->order([['product_id' => $product->id, 'quantity' => 3]])->assertCreated();

        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_repeated_product_lines_are_added_before_the_stock_check(): void
    {
        $product = $this->product(['stock' => 5]);
        $line = ['product_id' => $product->id, 'quantity' => 3];

        $this->order([$line, $line])->assertConflict()->assertJsonPath('shortages.0.requested', 6);

        $product->update(['stock' => 6]);
        $this->order([$line, $line])->assertCreated()->assertJsonCount(1, 'data.items');
    }

    public function test_an_existing_customer_is_reused_and_needs_no_name(): void
    {
        $customer = Customer::factory()->create(['email' => 'thomas@example.com', 'name' => 'Thomas']);
        $product = $this->product();

        $this->order([['product_id' => $product->id, 'quantity' => 1]], ['email' => 'Thomas@Example.com', 'name' => null])
            ->assertCreated()
            ->assertJsonPath('data.customer.name', 'Thomas');

        $this->assertDatabaseCount('customers', 1);
        $this->assertSame($customer->id, Order::first()->customer_id);
    }

    public function test_a_new_customer_needs_a_name(): void
    {
        $product = $this->product();

        $this->order([['product_id' => $product->id, 'quantity' => 1]], ['name' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_invalid_lines_are_rejected(): void
    {
        $product = $this->product();

        $this->order([])->assertJsonValidationErrors('items');
        $this->order([['product_id' => $product->id, 'quantity' => 0]])->assertJsonValidationErrors('items.0.quantity');
        $this->order([['product_id' => 9999, 'quantity' => 1]])->assertJsonValidationErrors('items.0.product_id');
    }

    public function test_paying_less_than_the_total_is_rejected(): void
    {
        $product = $this->product();

        $this->order([['product_id' => $product->id, 'quantity' => 1]], ['amount_paid' => 53.99])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount_paid');

        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_old_bills_keep_the_price_at_the_time_of_sale(): void
    {
        $product = $this->product();
        $this->order([['product_id' => $product->id, 'quantity' => 1]])->assertCreated();

        $product->update(['price' => 999, 'name' => 'Renamed']);

        $this->getJson('/api/customers/orders?email=thomas@example.com')
            ->assertJsonPath('data.0.items.0.unit_price', '50.00')
            ->assertJsonPath('data.0.grand_total', '54.00');
    }

    public function test_the_job_saves_the_pdf_bill(): void
    {
        $product = $this->product();

        // The test queue is "sync", so the job runs immediately.
        $this->order([['product_id' => $product->id, 'quantity' => 1]])->assertCreated();

        $path = 'invoices/'.Order::first()->number.'.pdf';
        Storage::disk('local')->assertExists($path);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($path));
    }
}
