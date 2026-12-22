<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\InvoicePdf;
use Illuminate\Http\Response;

class InvoiceController extends Controller
{
    public function __invoke(Order $order, InvoicePdf $invoice): Response
    {
        return response($invoice->render($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$order->number}.pdf\"",
        ]);
    }
}
