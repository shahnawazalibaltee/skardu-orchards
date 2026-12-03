<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderDispatchedMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $trackingPageUrl;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing('items');
        $this->trackingPageUrl = url('/track-order?order=' . urlencode($order->order_number));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your SKARDU ORCHARDS Parcel Has Been Dispatched — {$this->order->order_number}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-dispatched');
    }
}
