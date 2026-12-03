<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderDeliveredMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $firstProductUrl;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing('items');
        $slug = $order->items->first()?->product_slug;
        $this->firstProductUrl = $slug ? url("/products/{$slug}#reviews") : url('/shop');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Delivered from Skardu — Thank You for Your Harvest Order ({$this->order->order_number})",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-delivered');
    }
}
