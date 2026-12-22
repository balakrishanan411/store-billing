<?php

namespace App\Console\Commands;

use App\Exceptions\InsufficientStockException;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Console\Command;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;

/**
 * Starts several real PHP processes ("counters") that buy the same product at
 * the same moment, and checks that stock is never oversold. Needs PostgreSQL or MySQL.
 */
class RaceTest extends Command
{
    protected $signature = 'store:race-test {--counters=10} {--stock=5} {--product= : internal} {--at= : internal}';

    protected $description = 'Prove that parallel billing counters cannot oversell a product';

    private const EMAIL = 'race-test@example.com';

    public function handle(OrderService $orders): int
    {
        if ($this->option('product')) {
            return $this->buyOne($orders);
        }

        if (! in_array(config('database.default'), ['pgsql', 'mysql', 'mariadb'], true)) {
            $this->error('This check needs PostgreSQL or MySQL, because SQLite has no row locks.');

            return self::FAILURE;
        }

        $counters = max(2, (int) $this->option('counters'));
        $stock = max(1, (int) $this->option('stock'));
        $product = Product::factory()->create(['name' => 'Race Test Item', 'stock' => $stock]);
        // Give every process time to start, then all buy at the same moment.
        $at = microtime(true) + 3;

        $this->info("{$counters} counters are each buying 1 unit. Stock is {$stock}.");

        $results = Process::pool(function (Pool $pool) use ($counters, $product, $at) {
            foreach (range(1, $counters) as $i) {
                $pool->as((string) $i)->path(base_path())->timeout(60)->command([
                    PHP_BINARY, 'artisan', 'store:race-test', "--product={$product->id}", "--at={$at}",
                ]);
            }
        })->start()->wait();

        $sold = $refused = $failed = 0;

        foreach (range(1, $counters) as $i) {
            $output = trim($results[(string) $i]->output());
            match ($output) {
                'SOLD' => $sold++,
                'OUT_OF_STOCK' => $refused++,
                default => $failed++,
            };
            $this->line("Counter {$i}: ".($output ?: 'ERROR'));
        }

        $left = $product->fresh()->stock;
        $this->line("Sold {$sold}, refused {$refused}, errors {$failed}, stock left {$left}");

        // Remove the test data again.
        Order::whereHas('items', fn ($q) => $q->where('product_id', $product->id))->get()->each->delete();
        Customer::where('email', self::EMAIL)->delete();
        $product->delete();

        $expected = min($counters, $stock);

        if ($sold === $expected && $left === $stock - $expected && $failed === 0) {
            $this->info('PASS: stock was not oversold.');

            return self::SUCCESS;
        }

        $this->error('FAIL');

        return self::FAILURE;
    }

    private function buyOne(OrderService $orders): int
    {
        Queue::fake();
        usleep((int) max(0, ((float) $this->option('at') - microtime(true)) * 1_000_000));

        try {
            $orders->create([
                'email' => self::EMAIL,
                'name' => 'Race Test',
                'items' => [['product_id' => (int) $this->option('product'), 'quantity' => 1]],
            ]);
            $this->line('SOLD');
        } catch (InsufficientStockException) {
            $this->line('OUT_OF_STOCK');
        }

        return self::SUCCESS;
    }
}
