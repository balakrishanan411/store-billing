<?php

namespace App\Services;

use App\Models\Order;
use Dompdf\Dompdf;

class InvoicePdf
{
    /** Returns the raw PDF bytes of the bill. */
    public function render(Order $order): string
    {
        $order->loadMissing('customer', 'items');

        $pdf = new Dompdf;
        $pdf->loadHtml(view('invoice', ['order' => $order])->render());
        $pdf->setPaper('A5');
        $pdf->render();

        return $pdf->output();
    }
}
