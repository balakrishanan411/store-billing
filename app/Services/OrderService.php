<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Jobs\SendOrderConfirmation;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Create an order and deduct stock. Either everything is saved or nothing is.
     *
     * @param  array{email:string, name?:?string, items:array, amount_paid?:mixed}  $data
     */
    public function create(array $data): Order
    {
        // The same product may be sent on two lines: add the quantities together.
        // Sorting by id makes every counter lock rows in the same order,
        // which avoids deadlocks.
        $quantities = collect($data['items'])
            ->groupBy('product_id')
            ->map(fn (Collection $lines) => (int) $lines->sum('quantity'))
            ->sortKeys();

        // "3" = try again if the database still reports a deadlock.
        $order = DB::transaction(function () use ($data, $quantities) {
            // SELECT ... FOR UPDATE: another counter that wants these products
            // waits here until this transaction finishes, then sees the new stock.
            $products = Product::whereIn('id', $quantities->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $this->ensureStock($products, $quantities);

            $lines = $this->buildLines($products, $quantities);
            $subtotal = $lines->sum('subtotal');
            $tax = $lines->sum('tax');

            $this->ensurePaidEnough($data['amount_paid'] ?? null, $subtotal + $tax);

            $customer = Customer::createOrFirst(
                ['email' => $data['email']],
                ['name' => $data['name'] ?? ''],
            );

            $order = Order::create([
                'customer_id' => $customer->id,
                'subtotal' => Money::toRupees($subtotal),
                'tax_total' => Money::toRupees($tax),
                'grand_total' => Money::toRupees($subtotal + $tax),
                'amount_paid' => $data['amount_paid'] ?? null,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'quantity' => $line['quantity'],
                    'product_name' => $line['product']->name,
                    'unit_price' => $line['product']->price,
                    'tax_percentage' => $line['product']->tax_percentage,
                    'line_subtotal' => Money::toRupees($line['subtotal']),
                    'line_tax' => Money::toRupees($line['tax']),
                    'line_total' => Money::toRupees($line['subtotal'] + $line['tax']),
                ]);

                $line['product']->decrement('stock', $line['quantity']);
            }

            return $order;
        }, 3);

        // Outside the transaction: a rolled-back order must never send an email.
        SendOrderConfirmation::dispatch($order);

        return $order->load('customer', 'items');
    }

    private function ensureStock(Collection $products, Collection $quantities): void
    {
        $shortages = $products
            ->filter(fn (Product $product) => $product->stock < $quantities[$product->id])
            ->map(fn (Product $product) => [
                'product_id' => $product->id,
                'name' => $product->name,
                'requested' => $quantities[$product->id],
                'available' => $product->stock,
            ])
            ->values()
            ->all();

        if ($shortages !== []) {
            throw new InsufficientStockException($shortages);
        }
    }

    private function buildLines(Collection $products, Collection $quantities): Collection
    {
        return $products->map(function (Product $product) use ($quantities) {
            $quantity = $quantities[$product->id];
            $subtotal = Money::toPaise($product->price) * $quantity;

            return [
                'product' => $product,
                'quantity' => $quantity,
                'subtotal' => $subtotal,
                'tax' => Money::tax($subtotal, $product->tax_percentage),
            ];
        });
    }

    private function ensurePaidEnough(mixed $amountPaid, int $grandTotal): void
    {
        if ($amountPaid !== null && Money::toPaise($amountPaid) < $grandTotal) {
            throw ValidationException::withMessages([
                'amount_paid' => 'The amount given is less than the grand total of ₹'.Money::toRupees($grandTotal).'.',
            ]);
        }
    }
}
