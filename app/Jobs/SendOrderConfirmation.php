<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\InvoicePdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Simulates the confirmation email: creates the PDF bill, saves it, and
 * writes the "sent" email to storage/logs/emails.log. No SMTP is used.
 */
class SendOrderConfirmation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(public Order $order) {}

    public function handle(InvoicePdf $invoice): void
    {
        $path = "invoices/{$this->order->number}.pdf";

        Storage::disk('local')->put($path, $invoice->render($this->order));

        Log::channel('emails')->info('Order confirmation email sent', [
            'to' => $this->order->customer->email,
            'subject' => "Your bill {$this->order->number}",
            'grand_total' => $this->order->grand_total,
            'attachment' => $path,
        ]);
    }
}
