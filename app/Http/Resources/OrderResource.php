<?php

namespace App\Http\Resources;

use App\Services\ChangeCalculator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'created_at' => $this->created_at->toIso8601String(),
            'customer' => [
                'name' => $this->customer->name,
                'email' => $this->customer->email,
            ],
            'items' => $this->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_percentage' => $item->tax_percentage,
                'line_subtotal' => $item->line_subtotal,
                'line_tax' => $item->line_tax,
                'line_total' => $item->line_total,
            ]),
            'subtotal' => $this->subtotal,
            'tax_total' => $this->tax_total,
            'grand_total' => $this->grand_total,
            'amount_paid' => $this->amount_paid,
            'change' => $this->amount_paid === null
                ? null
                : app(ChangeCalculator::class)->calculate($this->grand_total, $this->amount_paid),
            'invoice_url' => route('orders.invoice', $this->id),
        ];
    }
}
