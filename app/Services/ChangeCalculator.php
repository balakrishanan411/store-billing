<?php

namespace App\Services;

use App\Support\Money;

class ChangeCalculator
{
    /**
     * Work out the balance to return and which notes/coins to hand over.
     * There are no paise coins, so the cash is rounded to the nearest rupee.
     */
    public function calculate(string $grandTotal, string $amountPaid): array
    {
        $balance = Money::toPaise($amountPaid) - Money::toPaise($grandTotal);
        $cash = (int) round($balance / 100);
        $remaining = $cash;
        $notes = [];

        foreach (config('store.denominations') as $value) {
            $count = intdiv($remaining, $value);

            if ($count > 0) {
                $notes[] = ['value' => $value, 'count' => $count];
                $remaining -= $count * $value;
            }
        }

        return [
            'balance' => Money::toRupees($balance),
            'cash_to_return' => $cash,
            'denominations' => $notes,
        ];
    }
}
