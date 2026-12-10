<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminNewOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $adminOrderUrl;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing('items');
        $this->adminOrderUrl = url("/admin/orders/{$order->id}/edit");
    }

    public function envelope(): Envelope
    {
        $total = 'PKR ' . number_format((int) $this->order->total_pkr);

        return new Envelope(
            subject: "[New Order {$this->order->order_number}] {$total} — {$this->order->customer_name} ({$this->order->shipping_city})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-new-order',
        );
    }
}
