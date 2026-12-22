<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class InsufficientStockException extends Exception
{
    /** @param array<int, array{product_id:int, name:string, requested:int, available:int}> $shortages */
    public function __construct(public readonly array $shortages)
    {
        parent::__construct('Not enough stock for one or more products.');
    }

    /** Expected business error, so it is not written to the error log. */
    public function report(): bool
    {
        return true;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'shortages' => $this->shortages,
        ], 409);
    }
}
