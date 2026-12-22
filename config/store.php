<?php

return [
    // Products with stock below this number are reported as low stock.
    // The API also accepts ?threshold= to override it per request.
    'low_stock_threshold' => (int) env('LOW_STOCK_THRESHOLD', 10),

    // Notes and coins available at the counter, in rupees, largest first.
    'denominations' => [500, 200, 100, 50, 20, 10, 5, 2, 1],
];
