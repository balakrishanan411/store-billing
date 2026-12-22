<?php

namespace Tests\Unit;

use App\Services\ChangeCalculator;
use Tests\TestCase;

class ChangeCalculatorTest extends TestCase
{
    public function test_it_matches_the_example_in_the_brief(): void
    {
        $change = (new ChangeCalculator)->calculate('227.20', '250');

        $this->assertSame('22.80', $change['balance']);
        $this->assertSame(23, $change['cash_to_return']);
        $this->assertSame([
            ['value' => 20, 'count' => 1],
            ['value' => 2, 'count' => 1],
            ['value' => 1, 'count' => 1],
        ], $change['denominations']);
    }

    public function test_exact_payment_returns_nothing(): void
    {
        $change = (new ChangeCalculator)->calculate('100.00', '100');

        $this->assertSame('0.00', $change['balance']);
        $this->assertSame([], $change['denominations']);
    }
}
