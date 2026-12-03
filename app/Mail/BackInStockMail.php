<?php

namespace App\Mail;

use App\Models\ProductVariant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BackInStockMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $productUrl;

    public function __construct(public ProductVariant $variant)
    {
        $this->variant->loadMissing('product');
        $this->productUrl = url('/products/' . ($this->variant->product?->slug ?? ''));
    }

    public function envelope(): Envelope
    {
        $name = $this->variant->product?->name ?? 'Seasonal Harvest';
        return new Envelope(
            subject: "Back in Season: {$name} ({$this->variant->weight_label}) | SKARDU ORCHARDS",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.back-in-stock');
    }
}
