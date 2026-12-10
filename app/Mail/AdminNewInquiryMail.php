<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminNewInquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $adminInquiryUrl;

    public function __construct(public Inquiry $inquiry)
    {
        $this->adminInquiryUrl = url("/admin/inquiries/{$inquiry->id}/edit");
    }

    public function envelope(): Envelope
    {
        $typeLabel = match ($this->inquiry->type) {
            'wholesale' => 'Wholesale / Trade Inquiry',
            'corporate_gift' => 'Corporate Gift Inquiry',
            default => 'Customer Contact Inquiry',
        };

        return new Envelope(
            subject: "[{$typeLabel}] {$this->inquiry->name}" . ($this->inquiry->organization ? " — {$this->inquiry->organization}" : ''),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-new-inquiry',
        );
    }
}
