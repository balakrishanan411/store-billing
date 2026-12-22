<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #17211f; }
    h1 { font-size: 17px; margin: 0 0 4px; }
    p { margin: 0 0 3px; }
    table { width: 100%; border-collapse: collapse; margin-top: 14px; }
    th { text-align: left; border-bottom: 1px solid #17211f; padding: 5px 3px; }
    td { border-bottom: 1px solid #d5dcd9; padding: 5px 3px; }
    .r { text-align: right; }
    .totals td { border: 0; }
    .grand td { font-weight: bold; font-size: 12px; border-top: 1px solid #17211f; }
</style>
</head>
<body>
    <h1>{{ config('app.name') }}</h1>
    <p>Bill {{ $order->number }}, {{ $order->created_at->format('d M Y, h:i A') }}</p>
    <p>{{ $order->customer->name }}, {{ $order->customer->email }}</p>

    <table>
        <tr><th>Product</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Tax</th><th class="r">Total</th></tr>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->product_name }}</td>
                <td class="r">{{ $item->quantity }}</td>
                <td class="r">₹{{ $item->unit_price }}</td>
                <td class="r">{{ (float) $item->tax_percentage }}%</td>
                <td class="r">₹{{ $item->line_total }}</td>
            </tr>
        @endforeach
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="r">₹{{ $order->subtotal }}</td></tr>
        <tr><td>Tax</td><td class="r">₹{{ $order->tax_total }}</td></tr>
        <tr class="grand"><td>Grand total</td><td class="r">₹{{ $order->grand_total }}</td></tr>
    </table>
</body>
</html>
